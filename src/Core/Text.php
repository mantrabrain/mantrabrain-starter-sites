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
	 * Finished HTML in which no shortcode can run. WordPress looks for shortcodes after the blocks are drawn, so words a visitor
	 * has typed into a search or a form could call one.
	 *
	 * @param string $html
	 * @return string
	 */
	public static function still( $html ) {
		if ( false === strpos( $html, '[' ) ) {
			return $html;
		}

		$parts = preg_split( '~(<(script|style)\b.*?</\2\s*>)~is', $html, -1, PREG_SPLIT_DELIM_CAPTURE );

		if ( ! is_array( $parts ) ) {
			return str_replace( array( '[', ']' ), array( '&#091;', '&#093;' ), $html );
		}

		// Text, whole element, its name, text and so on.
		$out = '';
		foreach ( $parts as $i => $part ) {
			if ( 0 === $i % 3 ) {
				$out .= str_replace( array( '[', ']' ), array( '&#091;', '&#093;' ), $part );
			} elseif ( 1 === $i % 3 ) {
				$out .= $part;
			}
		}

		return $out;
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
