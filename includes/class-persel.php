<?php
/**
 * Main plugin coordinator class.
 *
 * @package Persel
 */

defined( 'ABSPATH' ) || exit;

/**
 * Persel main coordinator.
 */
class Persel {

	/**
	 * Singleton instance.
	 *
	 * @var Persel|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return Persel
	 */
	public static function instance(): Persel {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor. Registers core hooks and delegates to components.
	 */
	private function __construct() {
		// Initialize admin and privacy components.
		if ( is_admin() ) {
			Persel_Admin::init();
			Persel_Privacy::init();
		}

		// Frontend widget loading hooks.
		add_action( 'wp_enqueue_scripts', array( 'Persel_Widget', 'enqueue_widget' ) );
		add_filter( 'script_loader_tag', array( 'Persel_Widget', 'filter_script_loader_tag' ), 10, 2 );
	}

	/**
	 * Idempotent activation routine.
	 * Contacts zero remote servers and creates zero custom tables.
	 */
	public static function activate(): void {
		Persel_Connection::initialize();
	}

	/**
	 * Deactivation routine.
	 * Preserves local connection options and cleans up temporary transients.
	 *
	 * @param bool $network_deactivating Whether the plugin is being deactivated across the network.
	 */
	public static function deactivate( bool $network_deactivating = false ): void {
		if ( ! $network_deactivating || ! is_multisite() ) {
			Persel_Connection::cancel_pairing();
			return;
		}

		$batch_size = 100;
		$offset     = 0;
		do {
			$site_ids = get_sites(
				array(
					'network_id' => get_current_network_id(),
					'fields'     => 'ids',
					'number'     => $batch_size,
					'offset'     => $offset,
					'orderby'    => 'id',
					'order'      => 'ASC',
				)
			);

			foreach ( $site_ids as $site_id ) {
				switch_to_blog( (int) $site_id );
				try {
					Persel_Connection::cancel_pairing();
				} finally {
					restore_current_blog();
				}
			}
			$offset += $batch_size;
		} while ( count( $site_ids ) === $batch_size );
	}
}
