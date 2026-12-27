<?php
/**
 * Keeps the keys of the AI providers encrypted. They never leave the server.
 *
 * A key can also stand in wp-config.php, for example BLOCKLIFY_AI_KEY_ANTHROPIC.
 *
 * @package Blocklify
 */

namespace Blocklify\Ai;

defined( 'ABSPATH' ) || exit;

/**
 * Keys class.
 */
final class Keys {

	const OPTION = 'blocklify_ai_keys';
	const CIPHER = 'aes-256-gcm';

	/**
	 * @param string $id Provider.
	 * @return string
	 */
	private static function constant( $id ) {
		$name = 'BLOCKLIFY_AI_KEY_' . strtoupper( str_replace( '-', '_', $id ) );

		return defined( $name ) ? (string) constant( $name ) : '';
	}

	/**
	 * Whether the key stands in wp-config.php.
	 *
	 * @param string $id
	 * @return bool
	 */
	public static function is_fixed( $id ) {
		return '' !== self::constant( $id );
	}

	/**
	 * @param string $id
	 * @return string
	 */
	public static function get( $id ) {
		if ( self::is_fixed( $id ) ) {
			return self::constant( $id );
		}

		$keys = get_option( self::OPTION );

		return is_array( $keys ) && ! empty( $keys[ $id ] ) ? self::decrypt( $keys[ $id ] ) : '';
	}

	/**
	 * @param string $id
	 * @param string $key Empty to remove it.
	 * @return true|\WP_Error
	 */
	public static function set( $id, $key ) {
		$keys = get_option( self::OPTION );
		$keys = is_array( $keys ) ? $keys : array();
		$key  = trim( (string) $key );

		if ( '' === $key ) {
			unset( $keys[ $id ] );
		} else {
			if ( strlen( $key ) > 500 || preg_match( '/[\s\x00-\x1f]/', $key ) ) {
				return new \WP_Error( 'bad_key', __( 'This does not look like a key. Copy it once more, without spaces.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
			}

			$safe = self::encrypt( $key );

			if ( ! $safe ) {
				return new \WP_Error( 'no_openssl', __( 'This server cannot encrypt the key, so it was not saved. Put it into wp-config.php instead.', 'mantrabrain-starter-sites' ), array( 'status' => 500 ) );
			}

			$keys[ $id ] = $safe;
		}

		update_option( self::OPTION, $keys, false );

		return true;
	}

	/**
	 * Last letters of a key, to recognise it.
	 *
	 * @param string $id
	 * @return string
	 */
	public static function hint( $id ) {
		$key = self::get( $id );

		return '' === $key ? '' : '••••' . ( strlen( $key ) > 12 ? substr( $key, -4 ) : '' );
	}

	/**
	 * @return string
	 */
	private static function secret() {
		return hash( 'sha256', wp_salt( 'secure_auth' ) . 'blocklify-ai', true );
	}

	/**
	 * @param string $text
	 * @return string
	 */
	private static function encrypt( $text ) {
		if ( ! function_exists( 'openssl_encrypt' ) || ! in_array( self::CIPHER, openssl_get_cipher_methods(), true ) ) {
			return '';
		}

		$iv   = random_bytes( 12 );
		$tag  = '';
		$safe = openssl_encrypt( $text, self::CIPHER, self::secret(), OPENSSL_RAW_DATA, $iv, $tag );

		return false === $safe ? '' : base64_encode( $iv . $tag . $safe ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- Bytes for the database.
	}

	/**
	 * @param string $safe
	 * @return string Empty when the salts of the site have changed.
	 */
	private static function decrypt( $safe ) {
		$raw = base64_decode( (string) $safe, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- Bytes from the database.

		if ( ! $raw || strlen( $raw ) < 29 || ! function_exists( 'openssl_decrypt' ) ) {
			return '';
		}

		$text = openssl_decrypt( substr( $raw, 28 ), self::CIPHER, self::secret(), OPENSSL_RAW_DATA, substr( $raw, 0, 12 ), substr( $raw, 12, 16 ) );

		return false === $text ? '' : $text;
	}
}
