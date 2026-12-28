<?php
/**
 * Runs when the plugin is deleted.
 *
 * What people made always stays: pages, posts, images, menus and entries of lists. The settings and the AI keys always go.
 * The studio (unlaunched websites, history, header and footer) and the messages of forms go only when the setting "Remove
 * all data with the plugin" is on, so that somebody who installs the plugin again finds them.
 *
 * @package Mantrio
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( ! function_exists( 'mantrio_uninstall_site' ) ) {
	/**
	 * Delete options that start with something.
	 *
	 * @param string[] $starts
	 * @param string[] $but    Options that stay.
	 */
	function mantrio_uninstall_options( $starts, $but = array() ) {
		global $wpdb;

		foreach ( $starts as $start ) {
			$names = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM $wpdb->options WHERE option_name LIKE %s", $wpdb->esc_like( $start ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

			foreach ( array_diff( $names, $but ) as $name ) {
				delete_option( $name );
			}
		}
	}

	/**
	 * Delete a folder in the uploads.
	 *
	 * @param string $dir
	 */
	function mantrio_uninstall_folder( $dir ) {
		if ( is_link( $dir ) || ! is_dir( $dir ) ) {
			return;
		}

		foreach ( array_diff( (array) scandir( $dir ), array( '.', '..' ) ) as $name ) {
			$path = $dir . '/' . $name;

			if ( is_dir( $path ) && ! is_link( $path ) ) {
				mantrio_uninstall_folder( $path );
			} else {
				wp_delete_file( $path );
			}
		}

		@rmdir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions -- A folder that is not empty stays.
	}

	/**
	 * Clean one site.
	 */
	function mantrio_uninstall_site() {
		global $wpdb;

		$settings = get_option( 'mantrio_settings' );
		$all      = is_array( $settings ) && ! empty( $settings['remove_data'] );
		$all      = $all || ( defined( 'MANTRABRAIN_STARTER_SITES_REMOVE_ALL_DATA' ) && true === MANTRABRAIN_STARTER_SITES_REMOVE_ALL_DATA );
		$uploads  = wp_upload_dir( null, false );

		wp_unschedule_hook( 'mantrio_job_step' );
		wp_unschedule_hook( 'mantrio_messages' );
		wp_unschedule_hook( 'mantrio_when' );
		wp_unschedule_hook( 'mantrio_carry_tidy' );
		// Entries of lists stay. Their search tables are made again from them.
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}mantrio_entries, {$wpdb->prefix}mantrio_values" ); // phpcs:ignore WordPress.DB
		delete_option( 'mantrio_lists_index' );
		wp_unschedule_hook( 'mantrio_lists_rebuild' );

		foreach ( array( 'mantrabrain_get_theme_demo_configuration', 'mantrabrain_product_admin_notice', 'mantrabrain_product_admin_notice_statuses' ) as $name ) {
			delete_transient( $name );
		}
		mantrio_uninstall_options( array( '_transient_mantrio_', '_transient_timeout_mantrio_' ) );

		if ( empty( $uploads['error'] ) ) {
			// Files of imports that were not finished, and of websites on their way in or out.
			mantrio_uninstall_folder( $uploads['basedir'] . '/mantrio' );
		}

		if ( ! $all ) {
			// Messages stay, and with them the key of the files people sent.
			// Lists of starter sites fetched from outside start with mantrio_sites_, the websites of the studio do not.
			mantrio_uninstall_options( array( 'mantrio_job', 'mantrio_sites_', 'mantrio_look_' ) );

			foreach ( array( 'settings', 'keys', 'usage', 'agent', 'agent_keys', 'agent_rules', 'agent_asks', 'agent_log_diary', 'sign' ) as $name ) {
				delete_option( 'mantrio_' . $name );
			}

			// Without the plugin nobody follows the old addresses of pages.
			delete_metadata( 'post', 0, '_mantrio_old_path', '', true );

			return;
		}

		// Messages hold personal data. The trash is no place for them.
		do {
			$ids = $wpdb->get_col( "SELECT ID FROM $wpdb->posts WHERE post_type = 'mantrio-message' LIMIT 200" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

			$gone = 0;

			foreach ( $ids as $id ) {
				$gone += wp_delete_post( (int) $id, true ) ? 1 : 0;
			}
		} while ( $gone );

		if ( empty( $uploads['error'] ) ) {
			foreach ( (array) glob( $uploads['basedir'] . '/mantrio-*', GLOB_ONLYDIR ) as $dir ) {
				mantrio_uninstall_folder( $dir );
			}
		}

		// The entries of lists stay, so what the lists are stays with them.
		mantrio_uninstall_options( array( 'mantrio_', 'mantrabrain_starter_sites_' ), array( 'mantrio_lists' ) );

		// Marks on pages and terms. What the pages show is not touched.
		foreach ( array( 'post', 'term' ) as $type ) {
			$table = 'post' === $type ? $wpdb->postmeta : $wpdb->termmeta;
			$keys  = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT meta_key FROM $table WHERE meta_key LIKE %s", $wpdb->esc_like( '_mantrio_' ) . '%' ) ); // phpcs:ignore WordPress.DB

			// The stars of an entry belong to the entry, and that stays.
			foreach ( array_diff( $keys, array( '_mantrio_star' ) ) as $key ) {
				delete_metadata( $type, 0, $key, '', true );
			}
		}

		delete_metadata( 'post', 0, '_wp_page_template', 'mantrio-canvas', true );
	}
}

if ( is_multisite() ) {
	$mantrio_from = 0;

	do {
		$mantrio_sites = get_sites( array( 'fields' => 'ids', 'number' => 100, 'offset' => $mantrio_from, 'orderby' => 'id' ) );

		foreach ( $mantrio_sites as $mantrio_site ) {
			switch_to_blog( $mantrio_site );
			mantrio_uninstall_site();
			restore_current_blog();
		}

		$mantrio_from += 100;
	} while ( $mantrio_sites );
} else {
	mantrio_uninstall_site();
}
