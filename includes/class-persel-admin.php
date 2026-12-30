<?php
/**
 * Admin interface and settings management for Persel.
 *
 * @package Persel
 */

defined( 'ABSPATH' ) || exit;

/**
 * Persel Admin UI class.
 */
class Persel_Admin {

	/**
	 * Register admin hooks.
	 */
	public static function init(): void {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_settings_assets' ) );
		add_action( 'admin_menu', array( __CLASS__, 'register_admin_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_admin_actions' ) );
		add_filter( 'plugin_action_links_' . PERSEL_PLUGIN_BASENAME, array( __CLASS__, 'add_plugin_action_links' ) );
	}

	/**
	 * Load presentation assets only on Settings > Persel.
	 *
	 * @param string $hook Current administration screen.
	 */
	public static function enqueue_settings_assets( string $hook ): void {
		if ( 'settings_page_persel' !== $hook ) {
			return;
		}

		wp_enqueue_style( 'persel-settings', PERSEL_PLUGIN_URL . 'admin/settings.css', array(), PERSEL_VERSION );
		wp_enqueue_script( 'persel-settings', PERSEL_PLUGIN_URL . 'admin/settings.js', array(), PERSEL_VERSION, true );
	}

	/**
	 * Register the plugin settings page under Settings -> Persel.
	 */
	public static function register_admin_menu(): void {
		add_options_page(
			__( 'Persel', 'persel' ),
			__( 'Persel', 'persel' ),
			'manage_options',
			'persel',
			array( __CLASS__, 'render_admin_page' )
		);
	}

	/**
	 * Handle admin state-changing form actions and pairing callbacks.
	 */
	public static function handle_admin_actions(): void {
		if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Handle callback from Persel cloud.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- External callback parameters from cloud, validated via state transient in handle_callback().
		if (
			isset( $_GET['page'] ) &&
			'persel' === $_GET['page'] &&
			isset( $_GET['state'] ) &&
			( isset( $_GET['grant'] ) || isset( $_GET['code'] ) )
		) {
			$state = is_string( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
			$grant = '';
			if ( isset( $_GET['grant'] ) && is_string( $_GET['grant'] ) ) {
				$grant = sanitize_text_field( wp_unslash( $_GET['grant'] ) );
			} elseif ( isset( $_GET['code'] ) && is_string( $_GET['code'] ) ) {
				$grant = sanitize_text_field( wp_unslash( $_GET['code'] ) );
			}
			wp_safe_redirect( Persel_Connection::handle_callback( $state, $grant ) );
			exit;
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		// Handle form POST actions.
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce is verified per action in Persel_Connection::start_connection() and disconnect().
		if ( isset( $_POST['persel_action'] ) && is_string( $_POST['persel_action'] ) ) {
			$action = sanitize_key( wp_unslash( $_POST['persel_action'] ) );

			if ( 'connect' === $action ) {
				wp_safe_redirect( Persel_Connection::start_connection() );
				exit;
			} elseif ( 'disconnect' === $action ) {
				wp_safe_redirect( Persel_Connection::disconnect() );
				exit;
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}

	/**
	 * Add contextual action links to the Installed Plugins row.
	 *
	 * @param array<int|string, string> $links Existing action links.
	 * @return array<int|string, string> Modified action links.
	 */
	public static function add_plugin_action_links( array $links ): array {
		$admin_url = admin_url( 'admin.php?page=persel' );

		if ( Persel_Connection::is_connected() && ! Persel_Connection::is_domain_mismatched() ) {
			$persel_link = sprintf(
				'<a href="%s">%s</a>',
				esc_url( $admin_url ),
				esc_html__( 'Settings', 'persel' )
			);
		} else {
			$persel_link = sprintf(
				'<a href="%s" style="font-weight: 600;">%s</a>',
				esc_url( $admin_url ),
				esc_html__( 'Connect to Persel', 'persel' )
			);
		}

		array_unshift( $links, $persel_link );
		return $links;
	}

	/**
	 * Render user-friendly notices for errors and success messages.
	 */
	private static function render_notices(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only notice rendering from safe redirect query flags.
		$is_connected = Persel_Connection::is_connected();
		if ( $is_connected && isset( $_GET['connected'] ) && '1' === $_GET['connected'] ) {
			?>
			<div class="notice notice-success is-dismissible">
				<p><?php esc_html_e( 'Your site is now connected to Persel.', 'persel' ); ?></p>
			</div>
			<?php
		}

		if ( ! $is_connected && isset( $_GET['disconnected'] ) && '1' === $_GET['disconnected'] ) {
			?>
			<div class="notice notice-info is-dismissible">
				<p><?php esc_html_e( 'Disconnected from Persel.', 'persel' ); ?></p>
			</div>
			<?php
		}

		if ( isset( $_GET['persel_error'] ) && is_string( $_GET['persel_error'] ) ) {
			$error_code = sanitize_key( wp_unslash( $_GET['persel_error'] ) );
			$message    = esc_html__( 'Could not connect to Persel. Please try again.', 'persel' );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

			switch ( $error_code ) {
				case 'auth_expired':
				case 'grant_expired':
					$message = esc_html__( 'This connection request expired. Please try again.', 'persel' );
					break;
				case 'auth_denied':
					$message = esc_html__( 'The connection request was canceled.', 'persel' );
					break;
				case 'state_mismatch':
				case 'user_mismatch':
					$message = esc_html__( 'The security check failed. Start a new connection request.', 'persel' );
					break;
				case 'pkce_failed':
					$message = esc_html__( 'Persel could not verify this connection request. Please try again.', 'persel' );
					break;
				case 'setup_required':
					$message = esc_html__( 'Finish setting up your Persel account before connecting WordPress.', 'persel' );
					break;
				case 'account_mismatch':
					$message = esc_html__( 'This WordPress site can\'t be connected with the current Persel account.', 'persel' );
					break;
				case 'persel_unreachable':
					$message = esc_html__( 'Persel couldn\'t be reached. Try again.', 'persel' );
					break;
				case 'connection_not_saved':
					$message = esc_html__( 'WordPress could not save the Persel connection. Try connecting again.', 'persel' );
					break;
				case 'connection_not_removed':
					$message = esc_html__( 'WordPress could not remove the Persel connection. Try disconnecting again.', 'persel' );
					break;
				case 'invalid_exchange':
				case 'invalid_request':
					$message = esc_html__( 'Connection could not be completed. Try connecting again.', 'persel' );
					break;
			}

			?>
			<div class="notice notice-error is-dismissible persel-error" role="alert">
				<p><span class="dashicons dashicons-info-outline" aria-hidden="true"></span><?php echo esc_html( $message ); ?></p>
			</div>
			<?php
		}
	}

	/**
	 * Render the small, native Persel admin screen.
	 */
	public static function render_admin_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'persel' ), '', 403 );
		}

		$is_connected         = Persel_Connection::is_connected();
		$is_domain_mismatched = Persel_Connection::is_domain_mismatched();
		$account_label        = Persel_Connection::get_account_label();
		$cloud_url            = Persel_Connection::get_cloud_url();
		$dashboard_url        = $cloud_url . '/dashboard';

		?>
		<div class="wrap persel-admin-wrap">
			<section class="persel-settings" aria-labelledby="persel-heading">
				<header>
					<h1>
						<img src="<?php echo esc_url( PERSEL_PLUGIN_URL . 'admin/persel.png' ); ?>" width="38" height="38" alt="" />
						<?php esc_html_e( 'Persel', 'persel' ); ?>
					</h1>
					<?php if ( $is_domain_mismatched ) : ?>
						<strong class="persel-warning"><span class="dashicons dashicons-warning" aria-hidden="true"></span><?php esc_html_e( 'Widget paused', 'persel' ); ?></strong>
					<?php elseif ( $is_connected ) : ?>
						<strong class="persel-connected"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><?php esc_html_e( 'Connected', 'persel' ); ?></strong>
					<?php else : ?>
						<strong><span class="dashicons dashicons-admin-links" aria-hidden="true"></span><?php esc_html_e( 'Not connected', 'persel' ); ?></strong>
					<?php endif; ?>
				</header>
				<div class="persel-details">
					<hr class="wp-header-end" />
					<?php self::render_notices(); ?>
					<?php if ( $is_domain_mismatched ) : ?>
						<h2 id="persel-heading"><?php esc_html_e( 'Your site address changed', 'persel' ); ?></h2>
						<p><?php esc_html_e( 'Check the new address below. Reconnect this site to show the chat widget again.', 'persel' ); ?></p>
					<?php elseif ( $is_connected ) : ?>
						<h2 id="persel-heading"><?php esc_html_e( 'Connected to Persel', 'persel' ); ?></h2>
						<p><?php esc_html_e( 'Manage conversations and customize your chat widget in Persel.', 'persel' ); ?></p>
					<?php else : ?>
						<h2 id="persel-heading"><?php esc_html_e( 'Add chat to your website', 'persel' ); ?></h2>
						<p><?php esc_html_e( 'Sign in to the Persel account where you registered this site. No code or manual installation is required.', 'persel' ); ?></p>
					<?php endif; ?>
					<dl>
						<dt><span class="dashicons dashicons-admin-site-alt3" aria-hidden="true"></span><?php esc_html_e( 'Site address', 'persel' ); ?></dt>
						<dd><bdi><?php echo esc_html( home_url() ); ?></bdi></dd>
						<?php if ( $is_connected && ! $is_domain_mismatched && '' !== $account_label ) : ?>
							<dt><span class="dashicons dashicons-email" aria-hidden="true"></span><?php esc_html_e( 'Account', 'persel' ); ?></dt>
							<dd><bdi><?php echo esc_html( $account_label ); ?></bdi></dd>
						<?php endif; ?>
					</dl>
				</div>
				<div class="persel-actions">
					<?php if ( $is_connected && ! $is_domain_mismatched ) : ?>
						<a href="<?php echo esc_url( $dashboard_url ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary">
							<?php esc_html_e( 'Open Persel', 'persel' ); ?>
							<svg aria-hidden="true" width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12 12 4M4.5 4H12v7.5"/></svg>
							<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'persel' ); ?></span>
						</a>
					<?php endif; ?>
					<form method="post" data-progress="<?php echo esc_attr( __( 'Connecting…', 'persel' ) ); ?>" action="<?php echo esc_url( admin_url( 'admin.php?page=persel' ) ); ?>">
						<?php wp_nonce_field( 'persel_connect_action', 'persel_nonce' ); ?>
						<input type="hidden" name="persel_action" value="connect" />
						<?php if ( $is_domain_mismatched ) : ?>
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Reconnect Persel', 'persel' ); ?></button>
						<?php elseif ( $is_connected ) : ?>
							<button type="submit" class="button"><?php esc_html_e( 'Change account', 'persel' ); ?></button>
						<?php else : ?>
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Connect to Persel', 'persel' ); ?></button>
						<?php endif; ?>
					</form>
					<?php if ( $is_connected && ! $is_domain_mismatched ) : ?>
						<form method="post" data-progress="<?php echo esc_attr( __( 'Disconnecting…', 'persel' ) ); ?>" action="<?php echo esc_url( admin_url( 'admin.php?page=persel' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Disconnect this site from Persel? The plugin will stop loading the chat widget.', 'persel' ) ); ?>');">
							<?php wp_nonce_field( 'persel_disconnect_action', 'persel_nonce' ); ?>
							<input type="hidden" name="persel_action" value="disconnect" />
							<button type="submit" class="button-link button-link-delete"><?php esc_html_e( 'Disconnect', 'persel' ); ?></button>
						</form>
					<?php endif; ?>
					<span class="screen-reader-text" role="status"></span>
				</div>
			</section>
		</div>
		<?php
	}
}
