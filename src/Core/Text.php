<?php
/**
 * Plain text people type. Unlike sanitize_text_field(), it keeps "20%de", "5 < 6" and "<3".
 *
 * What it returns can never open a tag: a "<" is followed by a letter, "/", "!" or "?" nowhere in it. It still has to be
 * escaped where it is printed, like every other text.
 *
 * @package Blocklify
 */

namespace Blocklify\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Text class.
 */
final class Text {

	/**
	 * One line.
	 *
	 * @param mixed $value
	 * @return string
	 */
	public static function line( $value ) {
		return trim( (string) preg_replace( '/[\r\n\t ]+/', ' ', self::bare( $value ) ) );
	}

	/**
	 * Several lines.
	 *
	 * @param mixed $value
	 * @return string
	 */
	public static function lines( $value ) {
		return trim( str_replace( array( "\r\n", "\r" ), "\n", self::bare( $value ) ) );
	}

	/**
	 * Without tags and without signs nobody can see.
	 *
	 * @param mixed $value
	 * @return string
	 */
	private static function bare( $value ) {
		$text = is_scalar( $value ) ? wp_check_invalid_utf8( (string) $value ) : '';
		$text = (string) preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text );

		if ( false !== strpos( $text, '<' ) ) {
			$text = (string) preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', $text );
			$text = (string) preg_replace( '~<[a-z/!?][^<>]*>~i', '', $text );
			$text = (string) preg_replace( '~<(?=[a-z/!?])~i', '< ', $text );
		}

		return $text;
	}
}
