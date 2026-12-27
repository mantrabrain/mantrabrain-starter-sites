<?php
/**
 * Plain text people type. Unlike sanitize_text_field(), it keeps "20%de", "5 < 6", "<3" and "<inside>".
 *
 * What it returns can never open a tag: a "<" is followed by a letter, "/", "!" or "?" nowhere in it. It still has to be
 * escaped where it is printed, like every other text.
 *
 * @package Mantrio
 */

namespace Mantrio\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Text class.
 */
final class Text {

	/**
	 * Names of elements, of HTML and those often pasted with it.
	 */
	const TAGS = '~^(a|abbr|acronym|address|applet|area|article|aside|audio|b|base|basefont|bdi|bdo|big|blink|blockquote|body|br|button|canvas|caption|center|cite|code|col|colgroup|data|datalist|dd|del|details|dfn|dialog|dir|div|dl|dt|em|embed|fieldset|figcaption|figure|font|footer|form|frame|frameset|h[1-6]|head|header|hgroup|hr|html|i|iframe|image|img|input|ins|kbd|label|legend|li|link|main|map|mark|marquee|math|menu|menuitem|meta|meter|nav|nobr|noframes|noscript|object|ol|optgroup|option|output|p|param|picture|plaintext|pre|progress|q|rp|rt|ruby|s|samp|script|search|section|select|slot|small|source|span|strike|strong|style|sub|summary|sup|svg|g|path|rect|circle|line|polygon|polyline|ellipse|defs|use|symbol|table|tbody|td|template|textarea|tfoot|th|thead|time|title|tr|track|tt|u|ul|var|video|wbr|xml|xmp|[a-z]+:[a-z]+)$~i';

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
			// "<inside>" and "<me@example.org>" are words and no tags. They stay, with signs that cannot open one.
			$text = (string) preg_replace_callback(
				'~<([a-z][^\s<>/]*)([^<>=]*)>~i',
				static function ( $m ) {
					return preg_match( self::TAGS, $m[1] ) ? $m[0] : '‹' . $m[1] . $m[2] . '›';
				},
				$text
			);
			$text = (string) preg_replace( '~<[a-z/!?][^<>]*>~i', '', $text );
			$text = (string) preg_replace( '~<(?=[a-z/!?])~i', '< ', $text );
		}

		return $text;
	}
}
