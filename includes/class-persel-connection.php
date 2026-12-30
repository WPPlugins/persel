<?php
/**
 * Handles WordPress-Persel connection state, PKCE S256 pairing, and lifecycle.
 *
 * @package Persel
 */

defined( 'ABSPATH' ) || exit;

/**
 * Persel Connection management class.
 */
class Persel_Connection {

	/**
	 * Option key used for storing persistent connection data.
	 */
	const OPTION_NAME = 'persel_connection';

	/**
	 * Retrieve the current local connection data.
	 *
	 * @return array<string, mixed> Connection record, or empty array if disconnected.
	 */
	public static function get_connection(): array {
		$raw = get_option( self::OPTION_NAME, array() );
		return is_array( $raw ) ? $raw : array();
	}

	/**
	 * Check whether the site is currently connected with a valid public widget ID.
	 *
	 * @return bool True if connected.
	 */
	public static function is_connected(): bool {
		return null !== self::get_public_id();
	}

	/**
	 * Retrieve the public widget ID if connected.
	 *
	 * @return string|null Public ID or null.
	 */
	public static function get_public_id(): ?string {
		$connection = self::get_connection();
		return isset( $connection['public_id'] ) && is_string( $connection['public_id'] ) && wp_is_uuid( $connection['public_id'] ) ? $connection['public_id'] : null;
	}

	/**
	 * Retrieve the connected account display label.
	 *
	 * @return string Account display label.
	 */
	public static function get_account_label(): string {
		$connection = self::get_connection();
		return isset( $connection['account_label'] ) && is_string( $connection['account_label'] ) ? $connection['account_label'] : '';
	}

	/**
	 * Resolve the trusted Persel cloud origin URL.
	 *
	 * Defaults to https://persel.vercel.app, but allows developer override via
	 * PERSEL_CLOUD_URL constant or the 'persel_cloud_url' filter for local testing.
	 *
	 * @return string Normalized cloud URL.
	 */
	public static function get_cloud_url(): string {
		$url = PERSEL_DEFAULT_CLOUD_URL;

		if ( defined( 'PERSEL_CLOUD_URL' ) && is_string( PERSEL_CLOUD_URL ) && '' !== PERSEL_CLOUD_URL ) {
			$url = PERSEL_CLOUD_URL;
		}

		/**
		 * Filter the Persel cloud service URL.
		 *
		 * @param string $url Cloud service URL.
		 */
		$filtered_url = apply_filters( 'persel_cloud_url', $url );
		$clean_url    = untrailingslashit( trim( $filtered_url ) );
		$parts        = wp_parse_url( $clean_url );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) || array_intersect( array( 'user', 'pass', 'path', 'query', 'fragment' ), array_keys( $parts ) ) ) {
			return PERSEL_DEFAULT_CLOUD_URL;
		}
		return 'https' === ( $parts['scheme'] ?? '' ) || self::is_local_cloud( $clean_url ) ? $clean_url : PERSEL_DEFAULT_CLOUD_URL;
	}

	/**
	 * Check whether an HTTP origin is an explicit local development override.
	 *
	 * @param string $url Candidate origin.
	 * @return bool Whether local HTTP is permitted.
	 */
	private static function is_local_cloud( string $url ): bool {
		return in_array( wp_get_environment_type(), array( 'local', 'development' ), true ) &&
			'http' === wp_parse_url( $url, PHP_URL_SCHEME ) &&
			in_array( wp_parse_url( $url, PHP_URL_HOST ), array( 'localhost', '127.0.0.1', 'host.docker.internal' ), true );
	}

	/**
	 * Normalize a URL for RFC 3986 deterministic comparison and site binding.
	 *
	 * Converts hostnames to lowercase canonical ASCII/Punycode representations,
	 * handles default ports, duplicate slashes, and trailing slashes.
	 * Does not strip www or fold distinct subdomains or paths.
	 *
	 * @param string $url URL to normalize.
	 * @return string Normalized URL.
	 */
	public static function normalize_url( string $url ): string {
		$trimmed = trim( $url );
		if ( '' === $trimmed ) {
			return '';
		}

		if ( ! preg_match( '#^[a-zA-Z][a-zA-Z\d+.-]*://#', $trimmed ) ) {
			$trimmed = 'https://' . $trimmed;
		}

		$parts = wp_parse_url( $trimmed );
		if ( false === $parts || empty( $parts['host'] ) ) {
			return $trimmed;
		}

		$scheme = isset( $parts['scheme'] ) ? strtolower( $parts['scheme'] ) : 'https';
		$host   = rtrim( strtolower( $parts['host'] ), '.' );

		// Convert to canonical ASCII/Punycode if intl is available.
		if ( function_exists( 'idn_to_ascii' ) ) {
			$converted = idn_to_ascii( $host, 0, INTL_IDNA_VARIANT_UTS46 );
			if ( false !== $converted && '' !== $converted ) {
				$host = strtolower( $converted );
			}
		}

		$port = '';
		if ( isset( $parts['port'] ) ) {
			$port_num = (int) $parts['port'];
			if ( ! ( ( 'http' === $scheme && 80 === $port_num ) || ( 'https' === $scheme && 443 === $port_num ) ) ) {
				$port = ':' . $port_num;
			}
		}

		$path = isset( $parts['path'] ) ? $parts['path'] : '';
		$path = preg_replace( '#/+#', '/', $path );
		if ( null === $path ) {
			$path = '';
		}
		if ( strlen( $path ) > 1 && substr( $path, -1 ) === '/' ) {
			$path = substr( $path, 0, -1 );
		}
		if ( '/' === $path ) {
			$path = '';
		}

		return $scheme . '://' . $host . $port . $path;
	}

	/**
	 * Check whether the current site home_url differs from the bound home_url.
	 *
	 * Protects cloned or moved WordPress environments from silently inheriting
	 * previous production widget connections without relying on HTTP_HOST.
	 *
	 * @return bool True if connected but current URL does not match bound URL.
	 */
	public static function is_domain_mismatched(): bool {
		if ( ! self::is_connected() ) {
			return false;
		}

		$connection = self::get_connection();
		$bound_url  = isset( $connection['bound_home_url'] ) ? (string) $connection['bound_home_url'] : '';

		if ( '' === $bound_url ) {
			return true;
		}

		$current_normalized = self::normalize_url( home_url() );
		return $current_normalized !== $bound_url;
	}

	/**
	 * Generate a cryptographically random authorization state.
	 *
	 * @return string Random hex string.
	 */
	public static function generate_state(): string {
		try {
			return bin2hex( random_bytes( 16 ) );
		} catch ( Exception $e ) {
			return wp_generate_password( 32, false );
		}
	}

	/**
	 * Generate an RFC 7636 PKCE code verifier (43-128 chars base64url).
	 *
	 * @return string Code verifier.
	 */
	public static function generate_code_verifier(): string {
		try {
			$random = random_bytes( 32 );
		} catch ( Exception $e ) {
			$random = wp_generate_password( 32, true, true );
		}
		return rtrim( strtr( base64_encode( $random ), '+/', '-_' ), '=' );
	}

	/**
	 * Compute the RFC 7636 S256 code challenge for a given verifier.
	 *
	 * @param string $verifier PKCE code verifier.
	 * @return string Base64url encoded SHA-256 hash.
	 */
	public static function compute_code_challenge( string $verifier ): string {
		$hash = hash( 'sha256', $verifier, true );
		return rtrim( strtr( base64_encode( $hash ), '+/', '-_' ), '=' );
	}

	/** Transient pointing to the latest pairing attempt for this site. */
	const PENDING_STATE = 'persel_pending_pairing';

	/**
	 * Create the connection record if needed, with a revision unique to this installation.
	 *
	 * @return void
	 */
	public static function initialize(): void {
		if ( false === get_option( self::OPTION_NAME ) ) {
			add_option( self::OPTION_NAME, array( 'revision' => self::generate_state() ), '', true );
		}
	}

	/**
	 * Start a pairing attempt and return the authorization URL.
	 *
	 * @return string Redirect destination.
	 */
	public static function start_connection(): string {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to connect Persel.', 'persel' ), '', 403 );
		}
		check_admin_referer( 'persel_connect_action', 'persel_nonce' );

		self::initialize();
		$connection = get_option( self::OPTION_NAME );
		if ( ! is_array( $connection ) ) {
			return self::error_url( 'connection_not_saved' );
		}

		$state        = self::generate_state();
		$verifier     = self::generate_code_verifier();
		$callback_url = admin_url( 'admin.php?page=persel' );
		$home_url     = home_url();
		$cloud_url    = self::get_cloud_url();
		$context      = array(
			'user_id'       => get_current_user_id(),
			'code_verifier' => $verifier,
			'home_url'      => $home_url,
			'callback_url'  => $callback_url,
			'cloud_url'     => $cloud_url,
			'revision'      => $connection['revision'] ?? '',
		);
		$previous     = get_transient( self::PENDING_STATE );
		$ttl          = 15 * MINUTE_IN_SECONDS;

		if ( ! set_transient( 'persel_auth_' . $state, $context, $ttl ) ) {
			return self::error_url( 'connection_not_saved' );
		}
		if ( ! set_transient( self::PENDING_STATE, $state, $ttl ) ) {
			delete_transient( 'persel_auth_' . $state );
			return self::error_url( 'connection_not_saved' );
		}
		if ( is_string( $previous ) ) {
			delete_transient( 'persel_auth_' . $previous );
		}

		$cloud_host = (string) wp_parse_url( $cloud_url, PHP_URL_HOST );
		add_filter(
			'allowed_redirect_hosts',
			static function ( array $hosts ) use ( $cloud_host ): array {
				$hosts[] = $cloud_host;
				return $hosts;
			}
		);

		return add_query_arg(
			array(
				'client_id'             => 'wordpress',
				'response_type'         => 'code',
				'redirect_uri'          => rawurlencode( $callback_url ),
				'state'                 => $state,
				'code_challenge'        => self::compute_code_challenge( $verifier ),
				'code_challenge_method' => 'S256',
				'home_url'              => rawurlencode( $home_url ),
			),
			$cloud_url . '/integrations/wordpress/authorize'
		);
	}

	/**
	 * Exchange a pairing grant and return the settings page destination.
	 *
	 * @param string $state Attempt identifier returned by Persel.
	 * @param string $grant Short-lived pairing grant.
	 * @return string Redirect destination.
	 */
	public static function handle_callback( string $state, string $grant ): string {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'persel' ), '', 403 );
		}
		if ( ! preg_match( '/^[a-zA-Z0-9_-]{16,64}$/D', $state ) || '' === $grant || strlen( $grant ) > 2048 ) {
			return self::error_url( 'invalid_request' );
		}
		if ( get_transient( self::PENDING_STATE ) !== $state ) {
			return self::error_url( 'auth_expired' );
		}

		$transient_key = 'persel_auth_' . $state;
		$context       = get_transient( $transient_key );
		$connection    = get_option( self::OPTION_NAME );
		if ( ! is_array( $context ) || ! is_array( $connection ) ) {
			return self::error_url( 'auth_expired' );
		}

		$cloud_url = self::get_cloud_url();
		if ( get_current_user_id() !== $context['user_id'] ||
			$cloud_url !== $context['cloud_url'] ||
			( $connection['revision'] ?? '' ) !== $context['revision'] ||
			self::normalize_url( home_url() ) !== self::normalize_url( $context['home_url'] )
		) {
			return self::error_url( 'state_mismatch' );
		}

		$body = wp_json_encode(
			array(
				'grant'         => $grant,
				'code_verifier' => $context['code_verifier'],
				'redirect_uri'  => $context['callback_url'],
				'home_url'      => $context['home_url'],
			)
		);
		if ( false === $body ) {
			return self::error_url( 'invalid_exchange' );
		}

		$exchange_url = $cloud_url . '/api/v1/integrations/wordpress/exchange';
		$is_local     = self::is_local_cloud( $cloud_url );
		$local_host   = static function ( bool $external, string $host, string $url ) use ( $exchange_url ): bool {
			return $external || $url === $exchange_url;
		};
		if ( $is_local ) {
			add_filter( 'http_request_host_is_external', $local_host, 10, 3 );
		}
		try {
			$response = wp_safe_remote_post(
				$exchange_url,
				array(
					'timeout'             => 15,
					'sslverify'           => true,
					'redirection'         => 0,
					'limit_response_size' => 8192,
					'headers'             => array(
						'Content-Type' => 'application/json',
						'Accept'       => 'application/json',
					),
					'body'                => $body,
				)
			);
		} finally {
			if ( $is_local ) {
				remove_filter( 'http_request_host_is_external', $local_host, 10 );
			}
		}

		if ( is_wp_error( $response ) ) {
			return self::error_url( 'persel_unreachable' );
		}
		$status = wp_remote_retrieve_response_code( $response );
		$data   = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( 200 !== $status || ! is_array( $data ) || ! isset( $data['public_id'] ) ||
			! is_string( $data['public_id'] ) || ! wp_is_uuid( $data['public_id'] )
		) {
			if ( $status >= 400 && $status < 500 ) {
				delete_transient( $transient_key );
			}
			$error = is_array( $data ) && isset( $data['error'] ) && is_string( $data['error'] ) ? sanitize_key( $data['error'] ) : 'invalid_exchange';
			return self::error_url( $error );
		}

		if ( get_transient( self::PENDING_STATE ) !== $state || false === get_transient( $transient_key ) ) {
			return self::error_url( 'auth_expired' );
		}

		$saved = self::replace_connection(
			$connection,
			array(
				'public_id'      => $data['public_id'],
				'account_label'  => isset( $data['account_label'] ) && is_string( $data['account_label'] ) ? sanitize_text_field( $data['account_label'] ) : '',
				'bound_home_url' => self::normalize_url( $context['home_url'] ),
				'revision'       => $state,
			)
		);
		delete_transient( $transient_key );
		return $saved ? admin_url( 'admin.php?page=persel&connected=1' ) : self::error_url( 'connection_not_saved' );
	}

	/**
	 * Save only over the record the callback started with. A concurrent disconnect
	 * deletes that row, and a different successful callback replaces its revision.
	 *
	 * @param array<string, mixed> $previous Original connection.
	 * @param array<string, mixed> $next     Replacement connection.
	 * @return bool Whether exactly one row was updated.
	 */
	private static function replace_connection( array $previous, array $next ): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Options API has no conditional write. Invalidate its caches after the update.
		$updated = $wpdb->update(
			$wpdb->options,
			array( 'option_value' => maybe_serialize( $next ) ),
			array(
				'option_name'  => self::OPTION_NAME,
				'option_value' => maybe_serialize( $previous ),
			)
		);
		if ( 1 === $updated ) {
			wp_cache_delete( self::OPTION_NAME, 'options' );
			wp_cache_delete( 'alloptions', 'options' );
			return true;
		}
		return false;
	}

	/**
	 * Cancel the current attempt through the Transients API, including object caches.
	 *
	 * @return void
	 */
	public static function cancel_pairing(): void {
		$state = get_transient( self::PENDING_STATE );
		delete_transient( self::PENDING_STATE );
		if ( is_string( $state ) ) {
			delete_transient( 'persel_auth_' . $state );
		}
	}

	/**
	 * Remove the local connection and cancel pending pairing.
	 *
	 * @return string Redirect destination.
	 */
	public static function disconnect(): string {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'persel' ), '', 403 );
		}
		check_admin_referer( 'persel_disconnect_action', 'persel_nonce' );

		self::cancel_pairing();
		if ( ! delete_option( self::OPTION_NAME ) && false !== get_option( self::OPTION_NAME ) ) {
			return self::error_url( 'connection_not_removed' );
		}
		return admin_url( 'admin.php?page=persel&disconnected=1' );
	}

	/**
	 * Build a settings redirect for a pairing error.
	 *
	 * @param string $error Error code.
	 * @return string Redirect destination.
	 */
	private static function error_url( string $error ): string {
		return add_query_arg( 'persel_error', $error, admin_url( 'admin.php?page=persel' ) );
	}
}
