<?php
/**
 * The settings, their defaults and their validation.
 *
 * @package Mantrio
 */

namespace Mantrio\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Settings class.
 */
final class Settings {

	const OPTION = 'mantrio_settings';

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
			'form_hook'         => array( 'address', '' ),
			'form_akismet'      => array( 'bool', false ),
			'turnstile_key'     => array( 'text', '' ),
			'news_service'      => array( 'choice', '', array( '', 'mailpoet', 'mailchimp', 'brevo', 'mailerlite' ) ),
			'news_list'         => array( 'text', '' ),
			// What is known about the business, until a website that was launched says more.
			'fact_phone'        => array( 'text', '' ),
			'fact_email'        => array( 'email', '' ),
			'fact_address'      => array( 'lines', '' ),
			'fact_hours'        => array( 'lines', '' ),
			'fact_opening'      => array( 'opening', null ),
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
	 * Store an option and make sure it is stored. The database may refuse it: it is full, the value is too large, or its
	 * tables are so old that they know no emoji.
	 *
	 * @param string $name
	 * @param mixed  $value
	 * @param bool   $autoload
	 * @return bool
	 */
	public static function put( $name, $value, $autoload = false ) {
		global $wpdb;

		$wpdb->last_error = '';
		$quiet            = $wpdb->suppress_errors();
		$done             = update_option( $name, $value, $autoload );

		// "Not changed" is false, too, but no error.
		if ( ! $done && $wpdb->last_error && 'utf8mb4' !== $wpdb->get_col_charset( $wpdb->options, 'option_value' ) ) {
			$wpdb->last_error = '';
			$done             = update_option(
				$name,
				map_deep(
					$value,
					static function ( $one ) {
						return is_string( $one ) ? wp_encode_emoji( $one ) : $one;
					}
				),
				$autoload
			);
		}
		$wpdb->suppress_errors( $quiet );

		return $done || ! $wpdb->last_error;
	}

	/**
	 * Do some work with a point in numbers. Before PHP 8 a number in a text looks as the language of the server wants it,
	 * and "1,5em" is no CSS.
	 *
	 * @param callable $work
	 * @return mixed
	 */
	public static function with_points( $work ) {
		$was = setlocale( LC_NUMERIC, 0 );
		setlocale( LC_NUMERIC, 'C' );

		try {
			return call_user_func( $work );
		} finally {
			setlocale( LC_NUMERIC, $was );
		}
	}

	/**
	 * @return bool
	 */
	public static function has_comma() {
		return PHP_VERSION_ID < 80000 && '1.5' !== (string) 1.5;
	}

	/**
	 * What to say when something could not be stored.
	 *
	 * @return \WP_Error
	 */
	public static function not_stored() {
		return new \WP_Error( 'not_stored', __( 'The database of your site did not take it. It may be full; ask your host. Keep this window open, so that nothing is lost.', 'mantrabrain-starter-sites' ), array( 'status' => 500 ) );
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

		$lock = 'mantrio_' . md5( DB_NAME . $wpdb->options );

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

			// In a network the address decides which servers this one talks to, so the owner of the network sets it.
			if ( 'ai_base_url' === $name && is_multisite() && ! is_super_admin() && untrailingslashit( (string) $input[ $name ] ) !== $all[ $name ] ) {
				$errors[ $name ] = __( 'Only an administrator of the network can set this address.', 'mantrabrain-starter-sites' );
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
			return new \WP_Error( 'mantrio_invalid', __( 'Some settings need another look.', 'mantrabrain-starter-sites' ), array( 'status' => 400, 'fields' => $errors ) );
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
					return new \WP_Error( 'range', sprintf( __( 'Enter a number from %1$d to %2$d.', 'mantrabrain-starter-sites' ), $field[2][0], $field[2][1] ) );
				}
				return (int) $value;

			case 'choice':
				return in_array( $value, $field[2], true ) ? $value : new \WP_Error( 'choice', __( 'Choose one of the options.', 'mantrabrain-starter-sites' ) );

			case 'key':
				return sanitize_key( $value );

			case 'url':
				$value = trim( (string) $value );
				if ( '' === $value ) {
					return '';
				}
				$url = esc_url_raw( $value, array( 'http', 'https' ) );
				return $url && wp_parse_url( $url, PHP_URL_HOST ) ? untrailingslashit( $url ) : new \WP_Error( 'url', __( 'Enter a full address that starts with https://', 'mantrabrain-starter-sites' ) );

			case 'address':
				// Taken as it is: a slash at the end can belong to it.
				$value = trim( (string) $value );
				$url   = esc_url_raw( $value, array( 'https', 'http' ) );
				return '' === $value || $url && wp_parse_url( $url, PHP_URL_HOST ) ? $url : new \WP_Error( 'url', __( 'Enter a full address that starts with https://', 'mantrabrain-starter-sites' ) );

			case 'email':
				$value = trim( (string) $value );
				return '' === $value || is_email( $value ) ? sanitize_email( $value ) : new \WP_Error( 'email', __( 'This is not an email address.', 'mantrabrain-starter-sites' ) );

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

			case 'opening':
				return \Mantrio\Builder\Hours::clean( $value );

			case 'lines':
				return mb_substr( Text::lines( $value ), 0, 300 );

			default:
				return Text::line( $value );
		}
	}
}
