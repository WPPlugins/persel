<?php
/**
 * Handles automatic frontend injection of the official Persel chat widget.
 *
 * @package Persel
 */

defined( 'ABSPATH' ) || exit;

/**
 * Persel Widget loader class.
 */
class Persel_Widget {

	/**
	 * Script handle for the Persel widget.
	 */
	const SCRIPT_HANDLE = 'persel-chat-widget';

	/**
	 * Check whether the Persel widget should load on the current request.
	 *
	 * Only loads on public frontend HTML requests when properly connected
	 * and the site domain matches the bound connection.
	 *
	 * @return bool True if widget should be enqueued.
	 */
	public static function should_load(): bool {
		if ( ! Persel_Connection::is_connected() ) {
			return false;
		}

		if ( Persel_Connection::is_domain_mismatched() ) {
			return false;
		}

		if ( is_admin() || is_feed() || is_trackback() || is_robots() ) {
			return false;
		}

		if ( function_exists( 'is_embed' ) && is_embed() ) {
			return false;
		}

		// WordPress login context.
		global $pagenow;
		if ( 'wp-login.php' === $pagenow || ( function_exists( 'did_action' ) && did_action( 'login_init' ) ) ) {
			return false;
		}

		// CLI context.
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return false;
		}

		// XML-RPC context.
		if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
			return false;
		}

		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return false;
		}

		if ( wp_doing_cron() || wp_doing_ajax() ) {
			return false;
		}

		/**
		 * Filter whether the Persel widget should load on the current request.
		 *
		 * Allows site developers or consent managers to conditionally disable
		 * widget loading without touching core plugin files.
		 *
		 * @param bool $should_load Whether to load the widget.
		 */
		return (bool) apply_filters( 'persel_should_load_widget', true );
	}

	/**
	 * Enqueue the official Persel widget script.
	 *
	 * Uses WordPress 6.3+ async script loading strategy with footer placement.
	 * Zero synchronous backend HTTP calls are performed during frontend rendering.
	 */
	public static function enqueue_widget(): void {
		if ( ! self::should_load() ) {
			return;
		}

		$cloud_url  = Persel_Connection::get_cloud_url();
		$loader_url = $cloud_url . '/widget-loader';

		wp_enqueue_script(
			self::SCRIPT_HANDLE,
			$loader_url,
			array(),
			PERSEL_VERSION,
			array(
				'strategy'  => 'async',
				'in_footer' => true,
			)
		);
	}

	/**
	 * Injects required widget attributes (data-site-id and id) into the script tag.
	 *
	 * Uses WordPress core WP_HTML_Tag_Processor (guaranteed in WordPress 6.3+ baseline)
	 * for safe, spec-compliant attribute injection. If tag processor cannot match the
	 * script element, returns the original tag unchanged (fail-safe).
	 *
	 * @param string $tag    The `<script>` tag for the enqueued script.
	 * @param string $handle The script's registered handle.
	 * @return string Modified script tag.
	 */
	public static function filter_script_loader_tag( string $tag, string $handle ): string {
		if ( self::SCRIPT_HANDLE !== $handle ) {
			return $tag;
		}

		$public_id = Persel_Connection::get_public_id();
		if ( empty( $public_id ) ) {
			return $tag;
		}

		if ( class_exists( 'WP_HTML_Tag_Processor' ) ) {
			$processor = new WP_HTML_Tag_Processor( $tag );
			if ( $processor->next_tag( array( 'tag_name' => 'script' ) ) ) {
				$processor->set_attribute( 'id', 'persel-chat-widget' );
				$processor->set_attribute( 'data-site-id', esc_attr( $public_id ) );
				return $processor->get_updated_html();
			}
		}

		return $tag;
	}
}
