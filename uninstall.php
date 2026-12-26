<?php
/**
 * Runs when the plugin is deleted.
 *
 * What people made always stays: pages, posts, images, menus and entries of lists. The settings and the AI keys always go.
 * The studio (unlaunched websites, history, header and footer) and the messages of forms go only when the setting "Remove
 * all data with the plugin" is on, so that somebody who installs the plugin again finds them.
 *
 * @package Blocklify
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( ! function_exists( 'blocklify_ai_uninstall_site' ) ) {
	/**
	 * Delete options that start with something.
	 *
	 * @param string[] $starts
	 * @param string[] $but    Options that stay.
	 */
	function blocklify_ai_uninstall_options( $starts, $but = array() ) {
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
	function blocklify_ai_uninstall_folder( $dir ) {
		if ( is_link( $dir ) || ! is_dir( $dir ) ) {
			return;
		}

		foreach ( array_diff( (array) scandir( $dir ), array( '.', '..' ) ) as $name ) {
			$path = $dir . '/' . $name;

			if ( is_dir( $path ) && ! is_link( $path ) ) {
				blocklify_ai_uninstall_folder( $path );
			} else {
				wp_delete_file( $path );
			}
		}

		@rmdir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions -- A folder that is not empty stays.
	}

	/**
	 * Clean one site.
	 */
	function blocklify_ai_uninstall_site() {
		global $wpdb;

		$settings = get_option( 'blocklify_ai_settings' );
		$all      = is_array( $settings ) && ! empty( $settings['remove_data'] );
		$all      = $all || ( defined( 'MANTRABRAIN_STARTER_SITES_REMOVE_ALL_DATA' ) && true === MANTRABRAIN_STARTER_SITES_REMOVE_ALL_DATA );
		$uploads  = wp_upload_dir( null, false );

		wp_unschedule_hook( 'blocklify_ai_job_step' );
		wp_unschedule_hook( 'blocklify_ai_messages' );
		wp_unschedule_hook( 'blocklify_ai_when' );
		// Entries of lists stay. Their search tables are made again from them.
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}blocklify_ai_entries, {$wpdb->prefix}blocklify_ai_values" ); // phpcs:ignore WordPress.DB
		delete_option( 'blocklify_ai_lists_index' );
		wp_unschedule_hook( 'blocklify_ai_lists_rebuild' );

		foreach ( array( 'mantrabrain_get_theme_demo_configuration', 'mantrabrain_product_admin_notice', 'mantrabrain_product_admin_notice_statuses' ) as $name ) {
			delete_transient( $name );
		}
		blocklify_ai_uninstall_options( array( '_transient_blocklify_ai_', '_transient_timeout_blocklify_ai_' ) );

		if ( empty( $uploads['error'] ) ) {
			// Files of imports that were not finished.
			blocklify_ai_uninstall_folder( $uploads['basedir'] . '/blocklify-ai' );
		}

		if ( ! $all ) {
			// Messages stay, and with them the key of the files people sent.
			// Lists of starter sites fetched from outside start with blocklify_ai_sites_, the websites of the studio do not.
			blocklify_ai_uninstall_options( array( 'blocklify_ai_job', 'blocklify_ai_sites_' ) );

			foreach ( array( 'settings', 'keys', 'usage' ) as $name ) {
				delete_option( 'blocklify_ai_' . $name );
			}

			return;
		}

		// Messages hold personal data. The trash is no place for them.
		do {
			$ids = $wpdb->get_col( "SELECT ID FROM $wpdb->posts WHERE post_type = 'blocklify_message' LIMIT 200" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

			$gone = 0;

			foreach ( $ids as $id ) {
				$gone += wp_delete_post( (int) $id, true ) ? 1 : 0;
			}
		} while ( $gone );

		if ( empty( $uploads['error'] ) ) {
			foreach ( (array) glob( $uploads['basedir'] . '/blocklify-*', GLOB_ONLYDIR ) as $dir ) {
				blocklify_ai_uninstall_folder( $dir );
			}
		}

		// The entries of lists stay, so what the lists are stays with them.
		blocklify_ai_uninstall_options( array( 'blocklify_ai_', 'mantrabrain_starter_sites_' ), array( 'blocklify_ai_lists' ) );

		// Marks on pages and terms. What the pages show is not touched.
		foreach ( array( 'post', 'term' ) as $type ) {
			$table = 'post' === $type ? $wpdb->postmeta : $wpdb->termmeta;
			$keys  = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT meta_key FROM $table WHERE meta_key LIKE %s", $wpdb->esc_like( '_blocklify_ai_' ) . '%' ) ); // phpcs:ignore WordPress.DB

			foreach ( $keys as $key ) {
				delete_metadata( $type, 0, $key, '', true );
			}
		}

		delete_metadata( 'post', 0, '_wp_page_template', 'blocklify-canvas', true );
	}
}

if ( is_multisite() ) {
	$blocklify_ai_from = 0;

	do {
		$blocklify_ai_sites = get_sites( array( 'fields' => 'ids', 'number' => 100, 'offset' => $blocklify_ai_from, 'orderby' => 'id' ) );

		foreach ( $blocklify_ai_sites as $blocklify_ai_site ) {
			switch_to_blog( $blocklify_ai_site );
			blocklify_ai_uninstall_site();
			restore_current_blog();
		}

		$blocklify_ai_from += 100;
	} while ( $blocklify_ai_sites );
} else {
	blocklify_ai_uninstall_site();
}
