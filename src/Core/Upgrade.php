<?php
/**
 * Takes over the data of MantraBrain Starter Sites 1.x.
 *
 * @package Blocklify
 */

namespace Blocklify\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Upgrade class.
 */
final class Upgrade {

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'admin_init', array( __CLASS__, 'run' ), 5 );
	}

	/**
	 * Runs once for each version.
	 */
	public static function run() {
		$from = get_option( 'blocklify_ai_version', '' );

		if ( BLOCKLIFY_AI_VERSION === $from ) {
			return;
		}

		// The very old names, from before the first rebrand.
		foreach ( array( 'mantrabrain_demo_imported_id' => 'mantrabrain_starter_sites_activated_id' ) as $old => $new ) {
			$value = get_option( $old );

			if ( $value ) {
				update_option( $new, $value );
				delete_option( $old );
			}
		}

		if ( ! $from ) {
			$imported = (string) get_option( 'mantrabrain_starter_sites_activated_id', '' );

			if ( $imported || get_transient( 'mantrabrain_get_theme_demo_configuration' ) || get_option( '_transient_mantrabrain_product_admin_notice' ) || get_option( '_transient_mantrabrain_product_admin_notice_statuses' ) ) {
				update_option( 'blocklify_ai_renamed', 1, true );
			}

			// A site imported with 1.x stays in the list, without undo: 1.x kept no copy of the earlier setup.
			if ( $imported ) {
				History::add(
					array(
						'type'   => 'import',
						'title'  => ucwords( str_replace( '-', ' ', $imported ) ),
						'source' => $imported,
						'theme'  => get_option( 'template' ),
						'status' => 'done',
						'undo'   => false,
						'old'    => true,
						'log'    => array( array( 'info', __( 'The earlier version kept no copy of your setup, so this import cannot be undone.', 'mantrabrain-starter-sites' ) ) ),
					)
				);
			}

			delete_option( 'mantrabrain_starter_sites_reset_notice' );
			delete_transient( 'mantrabrain_get_theme_demo_configuration' );
		}

		update_option( 'blocklify_ai_version', BLOCKLIFY_AI_VERSION );
	}
}
