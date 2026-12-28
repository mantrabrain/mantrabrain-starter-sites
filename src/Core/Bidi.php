<?php
/**
 * Keeps facts readable next to a writing that runs the other way. In an Arabic text a browser would show "8:30–17:30" as
 * "17:30–8:30" and "03 5550 9999" as "9999 5550 03", and the full stop of an English sentence would stand in front of it.
 *
 * It works on finished HTML, right before it is sent: nothing of it is stored in blocks, and no attribute is touched. A page
 * from left to right without such words leaves here as it came.
 *
 * @package Mantrio
 */

namespace Mantrio\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Bidi class.
 */
final class Bidi {

	/** Hebrew, Arabic and the others that run from right to left. */
	const RIGHT = '\x{0590}-\x{08FF}\x{FB1D}-\x{FDFF}\x{FE70}-\x{FEFC}';

	/** What stands inside of a tag after its name. */
	const INSIDE = '(?:[^<>"\']|"[^"]*"|\'[^\']*\')*+';

	/**
	 * Mark what has to keep its order.
	 *
	 * @param string    $html
	 * @param bool|null $is_rtl Direction of the page; null for that of this request.
	 * @return string
	 */
	public static function fix( $html, $is_rtl = null ) {
		$html   = (string) $html;
		$is_rtl = null === $is_rtl ? is_rtl() : $is_rtl;

		if ( '' === $html || ! $is_rtl && ! self::has_right( $html ) ) {
			return $html;
		}

		// A page that is too much for one of these patterns stays as it is.
		$new = $is_rtl ? self::texts( $html ) : $html;
		$new = preg_replace_callback(
			'~<!--.*?-->|<(script|style|textarea|svg|select|title|bdi|bdo|noscript|template|code|pre|iframe|math)\b' . self::INSIDE . '>.*?</\1\s*>|<' . self::INSIDE . '>|[^<]+~su',
			static function ( $m ) use ( $is_rtl ) {
				return '<' === $m[0][0] || ! preg_match( '/[0-9@]/', $m[0] ) || ! $is_rtl && ! self::has_right( $m[0] ) ? $m[0] : self::facts( $m[0] );
			},
			$new
		);

		return is_string( $new ) ? $new : $html;
	}

	/**
	 * @param string $text
	 * @return bool
	 */
	public static function has_right( $text ) {
		return 1 === preg_match( '/[' . self::RIGHT . ']/u', $text );
	}

	/**
	 * A heading, a paragraph or a button on a page from right to left whose words all run from left to right. It keeps its
	 * place and its alignment; only the order inside is its own.
	 *
	 * A paragraph with both writings is left to the browser: it often begins with a foreign name, so its first letter says
	 * nothing about the sentence.
	 *
	 * @param string $html
	 * @return string
	 */
	private static function texts( $html ) {
		$more  = '(?:[^<]++|</?(?:strong|em|b|i|a|span|mark|small|sup|sub|s|u)\b' . self::INSIDE . '>|<br\s*/?>)*+';
		$plain = '(?:[^<]++|<br\s*/?>)*+';

		$new = preg_replace_callback(
			'~(<(p|h[1-6]|li|figcaption|t[dh]|d[td]|cite)\b' . self::INSIDE . '>)(' . $more . ')(</\2>)|(<(a|button|div|span|address|summary|label)\b' . self::INSIDE . '>)(' . $plain . ')(</\6>)~iu',
			static function ( $m ) {
				list( $open, $inner, $close ) = isset( $m[5] ) ? array( $m[5], $m[7], $m[8] ) : array( $m[1], $m[3], $m[4] );

				$text = trim( html_entity_decode( wp_strip_all_tags( $inner ), ENT_QUOTES, 'UTF-8' ) );

				// Words alone are in order already. Digits and signs are what moves.
				return ! preg_match( '/\p{L}/u', $text ) || self::has_right( $text ) || ! preg_match( '/[0-9]|^[^\p{L}]|[^\p{L}\p{M}]$/u', $text )
					? $m[0]
					: $open . '<bdi dir="ltr">' . $inner . '</bdi>' . $close;
			},
			$html
		);

		return is_string( $new ) ? $new : $html;
	}

	/**
	 * Hours, phone numbers, emails, prices and addresses in a text without tags.
	 *
	 * @param string $text
	 * @return string
	 */
	private static function facts( $text ) {
		static $pattern = null;

		if ( null === $pattern ) {
			$gap    = '[\s\x{00A0}\x{202F}\x{2060}]?';
			$money  = '[$€£¥₹₨₪﷼]';
			$dash   = '(?:–|—|-|−|×|x|&#8211;|&#8212;|&ndash;|&mdash;|&#215;)';
			$number = "(?:$money$gap)?[0-9][0-9.,:]*(?<![.,:])(?:$gap(?:$money|%|[ap]\\.?m\\b\\.?))?";
			$digits = '[ \x{00A0}\x{2060}.\/()+-]*[0-9]';
			$years  = '(?:19|20)[0-9]{2}(?:[ ,]+(?:19|20)[0-9]{2})+(?![0-9])';

			$pattern = '~(?<![0-9A-Za-z&#.,:])(?:'
				// An email.
				. '[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(?:\.[A-Za-z0-9-]+)+'
				// From one to another: hours, prices, sizes, dates.
				. "|$number(?:$gap$dash$gap$number)+(?![0-9A-Za-z])"
				// A phone number, but not a row of years.
				. "|(?!$years)(?:(?=[+(0])(?=(?:$digits){6})|(?=(?:$digits){7}))[+(]{0,2}[0-9](?:[ \\x{00A0}\\x{2060}.\\/()-]*[0-9])*"
				// A sign that belongs to its number.
				. "|$money$gap(?:[0-9][0-9.,]*(?<![.,]))|[+−-]?[0-9][0-9.,]*(?<![.,])(?:$gap(?:$money|%)|\\+|{$gap}[A-Z]{3}\\b)|[0-9]{1,2}:[0-9]{2}$gap(?:[ap]\\.?m\\b\\.?)"
				// The number of a house and its street.
				. "|[0-9]+[A-Za-z]?,? [A-Z][A-Za-z.'’-]*(?: [A-Za-z0-9][A-Za-z0-9.'’-]*)*(?<![.])"
				. ')~u';
		}

		$new = preg_replace( $pattern, '<bdi dir="ltr">$0</bdi>', $text );

		return is_string( $new ) ? $new : $text;
	}
}
