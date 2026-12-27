<?php
/**
 * Installs and activates the plugins a starter site needs.
 *
 * @package Blocklify
 */

namespace Blocklify\Import;

defined( 'ABSPATH' ) || exit;

/**
 * Plugins class.
 */
final class Plugins {
	/**
	 * The main file of an installed plugin.
	 *
	 * @param string $slug Its folder.
	 * @param string $file folder/file.php, where known.
	 * @return string Empty when it is not installed.
	 */
	private static function file( $slug, $file = '' ) {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$plugins = get_plugins();

		if ( $file && isset( $plugins[ $file ] ) ) {
			return $file;
		}

		foreach ( array_keys( $plugins ) as $name ) {
			if ( 0 === strpos( $name, $slug . '/' ) ) {
				return $name;
			}
		}

		return '';
	}

	/**
	 * The plugins of a starter site and how they stand here.
	 *
	 * @param array $plugins slug => array(name, slug as folder/file.php, required).
	 * @return array[] slug, name, required, status (active, installed or missing).
	 */
	public static function status( $plugins ) {
		$list = array();

		foreach ( (array) $plugins as $slug => $plugin ) {
			$slug = sanitize_key( $slug );
			$file = self::file( $slug, isset( $plugin['slug'] ) ? $plugin['slug'] : '' );

			$list[] = array(
				'slug' => $slug,
				'name' => isset( $plugin['name'] ) ? $plugin['name'] : $slug,
				'required' => ! isset( $plugin['required'] ) || $plugin['required'],
				'status' => ! $file ? 'missing' : ( is_plugin_active( $file ) ? 'active' : 'installed' ),
			);
		}

		return $list;
	}

	/**
	 * Install and activate one plugin from WordPress.org.
	 *
	 * @param string $slug
	 * @param string $file folder/file.php, where known.
	 * @return true|\WP_Error
	 */
	public static function enable( $slug, $file = '' ) {
		$installed = self::file( $slug, $file );

		if ( ! $installed ) {
			$done = self::install( $slug );

			if ( is_wp_error( $done ) ) {
				return $done;
			}

			wp_clean_plugins_cache( false );
			$installed = self::file( $slug, $file );
		}

		if ( ! $installed ) {
			return new \WP_Error( 'not_installed', __( 'The plugin could not be installed.', 'mantrabrain-starter-sites' ) );
		}

		if ( is_plugin_active( $installed ) ) {
			return true;
		}

		if ( ! current_user_can( 'activate_plugins' ) ) {
			return new \WP_Error( 'no_access', __( 'You are not allowed to activate plugins on this site.', 'mantrabrain-starter-sites' ) );
		}

		$done = activate_plugin( $installed );

		// Somebody is in the middle of making a website, so no setup screen should open over it. The plugins offer theirs
		// on their own pages, and the studio has a link to it.
		foreach ( array( '_wc_activation_redirect', 'ambikly_setup_redirect', 'yatra_setup_wizard_redirect' ) as $flag ) {
			delete_transient( $flag );
		}
		delete_option( 'sikshya_setup_redirect' );

		return is_wp_error( $done ) ? $done : true;
	}

	/**
	 * @param string $slug
	 * @return true|\WP_Error
	 */
	private static function install( $slug ) {
		if ( ! current_user_can( 'install_plugins' ) ) {
			return new \WP_Error( 'no_access', __( 'You are not allowed to install plugins on this site.', 'mantrabrain-starter-sites' ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		require_once ABSPATH . 'wp-admin/includes/plugin-install.php';

		if ( 'direct' !== get_filesystem_method() ) {
			return new \WP_Error( 'no_filesystem', __( 'Your server asks for FTP details before it installs plugins. Install this plugin on the Plugins screen, then come back.', 'mantrabrain-starter-sites' ) );
		}

		$api = plugins_api( 'plugin_information', array( 'slug' => $slug, 'fields' => array( 'sections' => false ) ) );

		if ( is_wp_error( $api ) ) {
			return $api;
		}

		$skin = new \WP_Ajax_Upgrader_Skin();
		$upgrader = new \Plugin_Upgrader( $skin );
		$done = $upgrader->install( $api->download_link );

		if ( is_wp_error( $done ) ) {
			return $done;
		}

		if ( is_wp_error( $skin->result ) ) {
			return $skin->result;
		}

		if ( $skin->get_errors()->get_error_code() ) {
			return new \WP_Error( 'install_failed', implode( ' ', (array) $skin->get_error_messages() ) );
		}

		return $done ? true : new \WP_Error( 'install_failed', __( 'The plugin could not be installed.', 'mantrabrain-starter-sites' ) );
	}
}
