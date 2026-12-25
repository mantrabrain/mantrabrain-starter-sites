<?php
/**
 * The settings, their defaults and their validation.
 *
 * @package Blocklify
 */

namespace Blocklify\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Settings class.
 */
final class Settings {

	const OPTION = 'blocklify_ai_settings';

	/**
	 * Name => array( type, default, allowed values or limits ).
	 *
	 * @return array[]
	 */
	public static function schema() {
		return array(
			// General.
			'page_status'       => array( 'choice', 'publish', array( 'draft', 'publish' ) ),
			'canvas_default'    => array( 'bool', true ),
			'admin_theme'       => array( 'choice', 'light', array( 'light', 'dark', 'auto' ) ),
			'form_email'        => array( 'email', '' ),
			'form_days'         => array( 'int', 0, array( 0, 3650 ) ),
			// AI.
			'ai_provider'       => array( 'key', '' ),
			'ai_model'          => array( 'map', array() ),
			'ai_base_url'       => array( 'url', '' ),
			'ai_language'       => array( 'text', '' ),
			'ai_monthly_limit'  => array( 'int', 0, array( 0, 100000 ) ),
			'ai_editor'         => array( 'bool', true ),
			// Theme integrations.
			'show_other_themes' => array( 'bool', true ),
			'native_patterns'   => array( 'bool', true ),
			// Demo import.
			'import_identity'   => array( 'bool', false ),
			'import_clean'      => array( 'bool', true ),
			'import_timeout'    => array( 'int', 30, array( 5, 120 ) ),
			// Performance.
			'batch_seconds'     => array( 'int', 8, array( 2, 25 ) ),
			'background'        => array( 'bool', true ),
			'cache_hours'       => array( 'int', 24, array( 1, 168 ) ),
			// Permissions.
			'roles_build'       => array( 'roles', array( 'administrator', 'editor' ) ),
			'roles_ai'          => array( 'roles', array( 'administrator', 'editor' ) ),
			// History.
			'history_limit'     => array( 'int', 50, array( 5, 200 ) ),
			// Advanced.
			'remove_data'       => array( 'bool', false ),
			'debug_log'         => array( 'bool', false ),
		);
	}

	/**
	 * All settings.
	 *
	 * @return array
	 */
	public static function all() {
		$saved = get_option( self::OPTION );
		$saved = is_array( $saved ) ? $saved : array();
		$all   = array();

		foreach ( self::schema() as $name => $field ) {
			$all[ $name ] = array_key_exists( $name, $saved ) ? $saved[ $name ] : $field[1];
		}

		return $all;
	}

	/**
	 * An option that visitors need, and that is therefore loaded with the others. When it was never written, asking for it
	 * would cost a query on every page of the site.
	 *
	 * @param string $name
	 * @return mixed Null when there is none.
	 */
	public static function loaded( $name ) {
		$all = wp_load_alloptions();

		return isset( $all[ $name ] ) ? get_option( $name ) : null;
	}

	/**
	 * Read, change and write an option while no other request does the same. Two people may save at one moment, and a launch
	 * takes some seconds; without this, the one that is slower would write back what it had read at its start.
	 *
	 * @param string[] $names Options the work reads. It gets them fresh.
	 * @param callable $work
	 * @return mixed What the work returns.
	 */
	public static function alone( $names, $work ) {
		global $wpdb;
		static $depth = 0;

		$lock = 'blocklify_' . md5( DB_NAME . $wpdb->options );

		if ( ! $depth ) {
			// Where the database knows no locks, the work is done all the same.
			$quiet = $wpdb->suppress_errors();
			$wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 10)', $lock ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->suppress_errors( $quiet );
		}

		$depth++;
		array_map( array( __CLASS__, 'refresh' ), $names );

		try {
			return call_user_func( $work );
		} finally {
			$depth--;

			if ( ! $depth ) {
				$quiet = $wpdb->suppress_errors();
				$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->suppress_errors( $quiet );
			}
		}
	}

	/**
	 * Ask the database for an option again.
	 *
	 * @param string $name
	 */
	private static function refresh( $name ) {
		global $wpdb;

		$all  = wp_load_alloptions();
		$none = wp_cache_get( 'notoptions', 'options' );

		wp_cache_delete( $name, 'options' );

		if ( is_array( $none ) && isset( $none[ $name ] ) ) {
			unset( $none[ $name ] );
			wp_cache_set( 'notoptions', $none, 'options' );
		}
		if ( isset( $all[ $name ] ) ) {
			$now = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM $wpdb->options WHERE option_name = %s", $name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

			if ( null === $now ) {
				unset( $all[ $name ] );
			} else {
				$all[ $name ] = $now;
			}
			wp_cache_set( 'alloptions', $all, 'options' );
		}
	}

	/**
	 * One setting.
	 *
	 * @param string $name
	 * @return mixed
	 */
	public static function get( $name ) {
		$all = self::all();

		return isset( $all[ $name ] ) ? $all[ $name ] : null;
	}

	/**
	 * Save some settings.
	 *
	 * @param array $input Unchecked values.
	 * @return array|\WP_Error All settings, or what is wrong with the input.
	 */
	public static function save( $input ) {
		$all    = self::all();
		$errors = array();

		foreach ( self::schema() as $name => $field ) {
			if ( ! array_key_exists( $name, $input ) ) {
				continue;
			}

			$value = self::clean( $input[ $name ], $field );

			if ( is_wp_error( $value ) ) {
				$errors[ $name ] = $value->get_error_message();
			} else {
				$all[ $name ] = $value;
			}
		}

		if ( $errors ) {
			return new \WP_Error( 'blocklify_ai_invalid', __( 'Some settings need another look.', 'blocklify-ai' ), array( 'status' => 400, 'fields' => $errors ) );
		}

		update_option( self::OPTION, $all, false );

		return $all;
	}

	/**
	 * Check one value.
	 *
	 * @param mixed $value
	 * @param array $field
	 * @return mixed|\WP_Error
	 */
	private static function clean( $value, $field ) {
		switch ( $field[0] ) {
			case 'bool':
				return (bool) $value;

			case 'int':
				if ( ! is_numeric( $value ) || $value < $field[2][0] || $value > $field[2][1] ) {
					/* translators: 1: smallest number, 2: largest number */
					return new \WP_Error( 'range', sprintf( __( 'Enter a number from %1$d to %2$d.', 'blocklify-ai' ), $field[2][0], $field[2][1] ) );
				}
				return (int) $value;

			case 'choice':
				return in_array( $value, $field[2], true ) ? $value : new \WP_Error( 'choice', __( 'Choose one of the options.', 'blocklify-ai' ) );

			case 'key':
				return sanitize_key( $value );

			case 'url':
				$value = trim( (string) $value );
				if ( '' === $value ) {
					return '';
				}
				$url = esc_url_raw( $value, array( 'http', 'https' ) );
				return $url && wp_parse_url( $url, PHP_URL_HOST ) ? untrailingslashit( $url ) : new \WP_Error( 'url', __( 'Enter a full address that starts with https://', 'blocklify-ai' ) );

			case 'email':
				$value = trim( (string) $value );
				return '' === $value || is_email( $value ) ? sanitize_email( $value ) : new \WP_Error( 'email', __( 'This is not an email address.', 'blocklify-ai' ) );

			case 'map':
				$map = array();
				foreach ( is_array( $value ) ? $value : array() as $key => $item ) {
					$map[ sanitize_key( $key ) ] = preg_replace( '~[^A-Za-z0-9._:/@-]~', '', (string) $item );
				}
				return $map;

			case 'roles':
				$roles = array_values( array_intersect( array_map( 'sanitize_key', (array) $value ), array_keys( wp_roles()->roles ) ) );
				// The administrator cannot be locked out.
				return array_values( array_unique( array_merge( array( 'administrator' ), $roles ) ) );

			default:
				return sanitize_text_field( $value );
		}
	}
}
