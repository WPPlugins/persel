<?php
/**
 * Privacy policy suggested content provider.
 *
 * @package Persel
 */

defined( 'ABSPATH' ) || exit;

/**
 * Persel Privacy class.
 */
class Persel_Privacy {

	/**
	 * Register privacy policy content hooks.
	 */
	public static function init(): void {
		add_action( 'admin_init', array( __CLASS__, 'add_privacy_policy_content' ) );
	}

	/**
	 * Add suggested privacy policy content for the Persel chat service.
	 */
	public static function add_privacy_policy_content(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$content = sprintf(
			'<h2>%s</h2>' .
			'<p>%s</p>' .
			'<p>%s</p>' .
			'<ul>' .
			'<li>%s</li>' .
			'<li>%s</li>' .
			'<li>%s</li>' .
			'<li>%s</li>' .
			'<li>%s</li>' .
			'</ul>' .
			'<p>%s</p>' .
			'<p>%s</p>',
			esc_html__( 'Persel website chat', 'persel' ),
			esc_html__( 'This site uses Persel (https://persel.vercel.app) for customer support and website chat.', 'persel' ),
			esc_html__( 'To load the widget and respond to messages, Persel processes the following information:', 'persel' ),
			esc_html__( 'Standard network information, such as IP address, browser User-Agent, and referrer information permitted by the browser, when a public page requests the widget loader and settings.', 'persel' ),
			esc_html__( 'A pseudonymous session ID stored in your browser’s localStorage (__perselChatWidgetSession__) to keep your conversation available across pages. It expires after seven days of inactivity. The chat widget sets no tracking cookies.', 'persel' ),
			esc_html__( 'A site-specific chat credential that may be stored in the visitor’s browser to restore access to the conversation.', 'persel' ),
			esc_html__( 'Chat messages and product inquiries submitted by the visitor.', 'persel' ),
			esc_html__( 'The origin and path of the current page and referring page, without query strings or fragments, to give context to your messages.', 'persel' ),
			esc_html__( 'The widget sends data to Persel Cloud over HTTPS. Persel uses hosting and AI model providers to process messages and generate replies.', 'persel' ),
			esc_html__( 'For details, see the Persel Privacy Policy at https://persel.vercel.app/privacy.', 'persel' )
		);

		wp_add_privacy_policy_content(
			__( 'Persel', 'persel' ),
			wp_kses_post( wpautop( $content, false ) )
		);
	}
}
