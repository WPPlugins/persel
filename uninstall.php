<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * Removes only local WordPress plugin settings and temporary transients.
 * Makes zero remote HTTP requests and leaves all Persel Cloud accounts untouched.
 *
 * @package Persel
 */

defined( 'ABSPATH' ) && defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/includes/class-persel-connection.php';

if ( ! function_exists( 'persel_uninstall_site' ) ) {
	/**
	 * Clean up site-level Persel options and transients.
	 */
	function persel_uninstall_site(): void {
		Persel_Connection::cancel_pairing();
		delete_option( Persel_Connection::OPTION_NAME );
	}
}

if ( is_multisite() ) {
	$persel_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $persel_site_ids as $persel_site_id ) {
		switch_to_blog( (int) $persel_site_id );
		persel_uninstall_site();
		restore_current_blog();
	}
} else {
	persel_uninstall_site();
}
