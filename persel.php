<?php
/**
 * Plugin Name:       Persel
 * Description:       Connect your WordPress site to Persel and add the customer support chat widget.
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Persel
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       persel
 * Domain Path:       /languages
 *
 * @package Persel
 */

defined( 'ABSPATH' ) || exit;

// Plugin version and path constants.
if ( ! defined( 'PERSEL_VERSION' ) ) {
	define( 'PERSEL_VERSION', '1.0.0' );
}
if ( ! defined( 'PERSEL_PLUGIN_FILE' ) ) {
	define( 'PERSEL_PLUGIN_FILE', __FILE__ );
}
if ( ! defined( 'PERSEL_PLUGIN_DIR' ) ) {
	define( 'PERSEL_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'PERSEL_PLUGIN_URL' ) ) {
	define( 'PERSEL_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}
if ( ! defined( 'PERSEL_PLUGIN_BASENAME' ) ) {
	define( 'PERSEL_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
}

if ( ! defined( 'PERSEL_DEFAULT_CLOUD_URL' ) ) {
	define( 'PERSEL_DEFAULT_CLOUD_URL', 'https://persel.vercel.app' );
}

// Load core classes.
require_once PERSEL_PLUGIN_DIR . 'includes/class-persel-connection.php';
require_once PERSEL_PLUGIN_DIR . 'includes/class-persel-admin.php';
require_once PERSEL_PLUGIN_DIR . 'includes/class-persel-widget.php';
require_once PERSEL_PLUGIN_DIR . 'includes/class-persel-privacy.php';
require_once PERSEL_PLUGIN_DIR . 'includes/class-persel.php';

/**
 * Register activation hook.
 *
 * Performs only minimal, non-blocking local initialization.
 * Contacts no remote server and creates no custom database tables.
 */
function persel_activate(): void {
	Persel::activate();
}
register_activation_hook( __FILE__, 'persel_activate' );

/**
 * Register deactivation hook.
 *
 * Stops widget injection and cleans temporary transients while preserving
 * local connection settings and cloud data.
 *
 * @param bool $network_deactivating Whether the plugin is being deactivated across the network.
 */
function persel_deactivate( bool $network_deactivating = false ): void {
	Persel::deactivate( $network_deactivating );
}
register_deactivation_hook( __FILE__, 'persel_deactivate' );

/**
 * Initialize and boot the plugin.
 */
function persel_init(): void {
	Persel::instance();
}
add_action( 'plugins_loaded', 'persel_init' );
