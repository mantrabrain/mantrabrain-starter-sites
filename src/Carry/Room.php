<?php
/**
 * A folder for one file on its way, in or out. Its name cannot be guessed, only the one who made it gets to it, and it is gone
 * after a day at the latest.
 *
 * @package Mantrio
 */

namespace Mantrio\Carry;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.WP.AlternativeFunctions -- Files of our own, in the folder for uploads.

/**
 * Room class.
 */
final class Room {

	const EVENT = 'mantrio_carry_tidy';

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( self::EVENT, array( __CLASS__, 'tidy' ) );
	}

	/**
	 * Beside those of imports, which the plugin takes along when it is deleted.
	 *
	 * @return string
	 */
	private static function base() {
		$uploads = wp_upload_dir( null, false );

		return empty( $uploads['error'] ) ? $uploads['basedir'] . '/mantrio/' : '';
	}

	/**
	 * @param string $key
	 * @return string With a slash at the end. Empty for a wrong key.
	 */
	public static function path( $key ) {
		$base = self::base();

		return $base && is_string( $key ) && preg_match( '/^[a-f0-9]{32}$/', $key ) ? $base . 'site-' . $key . '/' : '';
	}

	/**
	 * @param array $state
	 * @return string|\WP_Error Key.
	 */
	public static function make( $state ) {
		self::tidy();

		$key = bin2hex( random_bytes( 16 ) );
		$dir = self::path( $key );

		if ( ! $dir || ! wp_mkdir_p( $dir ) || false === file_put_contents( $dir . 'index.html', '' ) ) {
			return new \WP_Error( 'no_folder', __( 'The folder for uploads cannot be written.', 'mantrabrain-starter-sites' ), array( 'status' => 500 ) );
		}

		file_put_contents( $dir . '.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n" );

		if ( ! self::put( $key, $state + array( 'user' => get_current_user_id() ) ) ) {
			self::remove( $key );

			return new \WP_Error( 'no_folder', __( 'The folder for uploads cannot be written.', 'mantrabrain-starter-sites' ), array( 'status' => 500 ) );
		}
		if ( ! wp_next_scheduled( self::EVENT ) ) {
			wp_schedule_single_event( time() + DAY_IN_SECONDS + 60, self::EVENT );
		}

		return $key;
	}

	/**
	 * What is known about a file. Only for the one who made the folder.
	 *
	 * @param string $key
	 * @return array|\WP_Error
	 */
	public static function get( $key ) {
		$dir   = self::path( $key );
		$state = $dir && is_file( $dir . 'state.json' ) ? json_decode( (string) file_get_contents( $dir . 'state.json' ), true ) : null;

		return is_array( $state ) && get_current_user_id() && isset( $state['user'] ) && get_current_user_id() === $state['user']
			? $state
			: new \WP_Error( 'gone', __( 'This file is not here any more. Choose it again.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
	}

	/**
	 * @param string $key
	 * @param array  $state
	 * @return bool
	 */
	public static function put( $key, $state ) {
		$json = wp_json_encode( $state, JSON_INVALID_UTF8_SUBSTITUTE );
		$file = self::path( $key ) . 'state.json';

		// Whoever reads at this moment finds the old one or the new one, never half of it.
		return $json && is_dir( dirname( $file ) ) && strlen( $json ) === file_put_contents( $file . '.new', $json ) && rename( $file . '.new', $file );
	}

	/**
	 * Work on a file while no other request does.
	 *
	 * @param string   $key
	 * @param callable $work
	 * @return mixed Null when another request is at it.
	 */
	public static function alone( $key, $work ) {
		$lock = fopen( self::path( $key ) . 'lock', 'c' );

		if ( ! $lock || ! flock( $lock, LOCK_EX | LOCK_NB ) ) {
			if ( $lock ) {
				fclose( $lock );
			}

			return null;
		}

		try {
			return $work();
		} finally {
			flock( $lock, LOCK_UN );
			fclose( $lock );
		}
	}

	/**
	 * @param string $key
	 */
	public static function remove( $key ) {
		$dir = self::path( $key );

		if ( $dir ) {
			self::remove_dir( untrailingslashit( $dir ) );
		}
	}

	/**
	 * @param string $dir
	 */
	private static function remove_dir( $dir ) {
		if ( is_link( $dir ) || ! is_dir( $dir ) ) {
			return;
		}

		foreach ( array_diff( (array) scandir( $dir ), array( '.', '..' ) ) as $name ) {
			if ( is_dir( $dir . '/' . $name ) && ! is_link( $dir . '/' . $name ) ) {
				self::remove_dir( $dir . '/' . $name );
			} else {
				wp_delete_file( $dir . '/' . $name );
			}
		}

		@rmdir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- What cannot be deleted now goes the next time.
	}

	/**
	 * Remove what was left behind.
	 */
	public static function tidy() {
		$base = self::base();
		$left = 0;

		foreach ( $base ? (array) glob( $base . 'site-*', GLOB_ONLYDIR ) : array() as $dir ) {
			$file = $dir . '/state.json';

			if ( time() - (int) filemtime( is_file( $file ) ? $file : $dir ) > DAY_IN_SECONDS ) {
				$state = is_file( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null;

				// Somebody has closed the window while photos came in.
				if ( isset( $state['kind'] ) && 'in' === $state['kind'] && ! isset( $state['result'] ) ) {
					Open::sweep( substr( basename( $dir ), 5 ), $state );
				}
				self::remove_dir( $dir );
			} else {
				$left++;
			}
		}

		if ( $left && ! wp_next_scheduled( self::EVENT ) ) {
			wp_schedule_single_event( time() + DAY_IN_SECONDS + 60, self::EVENT );
		}
	}
}
