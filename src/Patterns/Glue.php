<?php
/**
 * Keeps together what is read as one: a phone number, a time with its "am", a price with its sign. A narrow column would
 * otherwise put "8" at the end of a line and "am" at the start of the next one.
 *
 * It works on the facts of a business alone, with spaces that do not break, so it needs no mark and no style in the page.
 *
 * @package Mantrio
 */

namespace Mantrio\Patterns;

defined( 'ABSPATH' ) || exit;

/**
 * Glue class.
 */
final class Glue {

	const SPACE  = "\xC2\xA0";
	const NARROW = "\xE2\x80\xAF";

	/** Takes no room and only forbids to break the line. */
	const JOINER = "\xE2\x81\xA0";

	/** Between two days with their hours, when they come from the data. */
	const DOT = "\xC2\xA0· ";

	/** Letters of one day with its hours that stay on one line. */
	const SHORT = 22;

	/** What stands behind the number of a time. */
	const UNITS = '(?:[ap]\.?\s?m\b\.?|uhr\b|hrs?\b|h\b|Uhr\b|ص(?!\p{L})|م(?!\p{L})|ч\b)';

	/**
	 * Hours in a narrow place: a line for each day, without dots at the ends.
	 *
	 * @param string $html
	 * @return string
	 */
	public static function days( $html ) {
		return str_replace( self::DOT, '<br>', $html );
	}

	/**
	 * An email address may break behind its "@", and not in the middle of a word. Only on the way to a visitor: the page
	 * itself keeps the address as it was written, so it is found when somebody looks for it.
	 *
	 * @param string $html
	 * @return string
	 */
	public static function mail( $html ) {
		return false === stripos( $html, 'mailto:' ) ? $html : preg_replace( '/(<a\b[^>]*\bmailto:[^>]*>[^<>@]*@)(?=[^\s<>@]{6,}<\/a>)/i', '$1<wbr>', $html );
	}

	/**
	 * @param string $name  Name of the fact.
	 * @param string $text  As it was typed.
	 * @return string
	 */
	public static function fact( $name, $text ) {
		if ( in_array( $name, array( 'email', 'name', 'shop' ), true ) || ! preg_match( '/[0-9?!€]/u', $text ) ) {
			return $text;
		}

		$new = $text;

		if ( 'phone' === $name ) {
			// Two numbers with a word or a stroke between them may stand on two lines.
			$new = preg_replace( array( '/(?<=[0-9)])[ ](?=[0-9(])/u', '/(?<=[0-9)])-(?=[0-9(])/u' ), array( self::SPACE, '-' . self::JOINER ), $new );
		} elseif ( 'hours' === $name ) {
			$new = preg_replace(
				array(
					'/(?<=[0-9]) (?=' . self::UNITS . ')/iu',
					// 9 h 30.
					'/(?<=[0-9][ \x{00A0}]h|[0-9]h) (?=[0-9]{2}\b)/iu',
					// From one time to another.
					'/((?:[0-9]|[0-9][.\x{00A0}]?' . self::UNITS . ')) ([–—-]) (?=[0-9])/iu',
					'/(?<=[0-9\p{L}.])([–—-])(?=[0-9])/u',
				),
				array( self::SPACE, self::SPACE, '$1' . self::SPACE . '$2' . self::SPACE, '$1' . self::JOINER ),
				$new
			);

			// "Sat 9:00–13:00" as well, while it is short enough for a narrow column.
			$new = is_string( $new ) ? implode(
				' · ',
				array_map(
					static function ( $part ) {
						return mb_strlen( $part ) <= self::SHORT && ! preg_match( '/[\n,;]/', $part ) ? str_replace( ' ', self::SPACE, $part ) : $part;
					},
					explode( ' · ', $new )
				)
			) : $text;
		}

		// The French put a narrow space there, and it must not break.
		if ( is_string( $new ) && 0 === strpos( strtolower( (string) get_bloginfo( 'language' ) ), 'fr' ) ) {
			$new = preg_replace( array( '/(?<=[0-9])[ \x{00A0}](?=h\b)/u', '/(?<=[0-9])[ \x{00A0}]?(?=€)/u', '/(?<=\S)[ \x{00A0}](?=[?!])/u' ), self::NARROW, $new );
		}

		return is_string( $new ) ? $new : $text;
	}
}
