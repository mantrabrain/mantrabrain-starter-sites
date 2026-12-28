<?php
/**
 * Finds words on all pages of a website of the studio, and puts others in their place.
 *
 * Marks of the text and facts such as {phone} are no words and stay. A phone number is found however it is written.
 *
 * @package Mantrio
 */

namespace Mantrio\Agent;

use Mantrio\Ai\Writer;
use Mantrio\Core\Text;
use Mantrio\Patterns\Library;

defined( 'ABSPATH' ) || exit;

/**
 * Words class.
 */
final class Words {

	const MOST = 60;

	/** From so many digits on, a number is the same one with every code of a country. */
	const SURE = 8;

	/** What may stand between the digits of a phone number. */
	const GAP = '[\s().\-/\x{00A0}\x{2010}-\x{2013}]*';

	/** A tag, also with a ">" inside of quotes. */
	const TAG = '<(?:[^>"\']|"[^"]*"|\'[^\']*\')*+>';

	/** Words that are an address, with or without what belongs in front. */
	const ADDRESS = '~^(?:(?:https?://|mailto:|tel:|www\.)[^\s"\'<>]*|[^\s"\'<>]*@[^\s"\'<>]*|[\w-]+(?:\.[\w-]+)+(?:/[^\s"\'<>]*)?)$~iD';

	/** An address on the internet. */
	const URL = 'https?://[^\s<>"\']+';

	/** Codes of countries with one and with two digits. All others have three. */
	const LANDS = '/^(1|7|2[07]|3[0-469]|4[013-9]|5[1-8]|6[0-6]|8[1246]|9[0-58]|\d{3})/';

	/**
	 * What to look for.
	 *
	 * @param string $find
	 * @param bool   $whole Only whole words.
	 * @param bool   $exact Only with the same capital letters.
	 * @return array|\WP_Error find, text, html (patterns), url, exact.
	 */
	public static function what( $find, $whole = false, $exact = false ) {
		$find = Text::line( $find );

		if ( mb_strlen( $find ) < 2 ) {
			return new \WP_Error( 'too_short', 'Look for at least two letters.' );
		}

		$digits = preg_replace( '/\D/', '', $find );
		$is_tel = strlen( $digits ) >= 7 && preg_match( '~^[+\d\s().\-/]+$~', $find );
		$make   = static function ( $words ) use ( $whole, $exact, $is_tel, $digits, $find ) {
			if ( $is_tel ) {
				// "030 1234567", "030-123 45 67" and "+49 30 1234567" are one number, but it may not be the middle of a longer one.
				list( $land, $rest ) = self::number( $digits, $find );
				$far = '' !== $land ? $land : ( strlen( $rest ) >= self::SURE ? '[1-9]\d{0,2}' : '' );
				$us  = 10 === strlen( $rest ) && in_array( $land, array( '', '1' ), true );

				if ( 'chat' === $words ) {
					return '~(?<!\d)(?:\+|00)?' . ( '' === $far ? '' : '(?:(?<land>' . $far . ')' . self::GAP . ')?' ) . '(?:\(?0\)?' . self::GAP . ')?' . implode( self::GAP, str_split( $rest ) ) . '(?!\d)~u';
				}

				return '~(?<![\d+])(?:' . ( '' === $far ? '' : '(?:\+|00)(?<land>' . $far . ')' . self::GAP . '(?:\(?0\)?' . self::GAP . ')?|' ) . ( $us ? '(?<one>1)[\s.\-(]+|' : '' ) . '\(?0' . self::GAP . '|\()?' . implode( self::GAP, str_split( $rest ) ) . '(?!\d)~u';
			}

			// A quote can be typed straight or curved, and be stored as it is or as a sign of HTML.
			$words = str_replace(
				array( '&amp;', ' ', "'", '’', '"' ),
				array( '&(?:amp;|\#0?38;|(?!\#?\w+;))', '(?:[\s\x{00A0}]|&nbsp;)+', '’', "(?:['’]|&#0?39;|&apos;|&#8217;|&rsquo;)", '(?:["“”„]|&quot;)' ),
				preg_quote( $words, '~' )
			);

			// "&#039;" is a sign and no number, and "&amp;" no word.
			return '~(?:' . ( $whole ? '(?<![\p{L}\p{M}\p{N}])' . $words . '(?![\p{L}\p{M}\p{N}])' : $words ) . ')|&(?:\#\d+|\#x[0-9a-fA-F]+|[a-zA-Z][a-zA-Z0-9]*);(*SKIP)(*F)~u' . ( $exact ? '' : 'i' );
		};

		return array(
			'find'  => $find,
			'text'  => $make( $find ),
			'html'  => $make( htmlspecialchars( $find, ENT_NOQUOTES, 'UTF-8' ) ),
			// Only an address is looked for in links, for "contact" can also be the name of a page.
			'url'   => $is_tel || preg_match( self::ADDRESS, $find ),
			'exact' => $exact || $is_tel,
			'tel'   => (bool) $is_tel,
			'chat'  => $is_tel ? $make( 'chat' ) : '',
			'long'  => $is_tel && strlen( self::number( $digits, $find )[1] ) >= self::SURE,
		);
	}

	/**
	 * Whether digits that look like the number are a part of something else: the number of another country or another town,
	 * the number of a book, or an amount of money.
	 *
	 * @param string $before What stands in front.
	 * @param string $own    The digits as they stand there.
	 * @param array  $what
	 * @return bool
	 */
	private static function is_other( $before, $own, $what ) {
		$before = mb_substr( $before, -24 );

		if ( preg_match( '~(?:\+|(?<!\d)00)\d{1,3}' . self::GAP . '$~u', $before ) ) {
			return true;
		}
		if ( preg_match( '~^\d{1,3}(?:\.\d{3})+$~', $own ) && ! preg_match( '~^\d{1,3}(?:\.\d{3})+$~', $what['find'] ) ) {
			return true;
		}

		if ( preg_match( '~^\d{4}-\d{2}-\d{2}(?!\d)~', $own ) ) {
			return true;
		}

		// "24/7 030 12345" has two numbers, and "(312) 555 1234" has one.
		return ! $what['long'] && preg_match( '~\d(' . self::GAP . ')$~u', $before, $m ) && ! ( preg_match( '~^\(?[0+]~', $own ) && preg_match( '~\s~u', $m[1] ) );
	}

	/**
	 * A new number the way the old one was written: with the code of the country when that had one.
	 *
	 * @param string $put
	 * @param string $land
	 * @return string
	 */
	private static function abroad( $put, $land ) {
		$dial = self::dial( $put, $land );

		return '' === $land || '' === $dial || preg_match( '/^\s*\(?(\+|00)/', $put ) ? $put : '+' . $land . ' ' . ltrim( preg_replace( '/^\s*\((\d+)\)/', '$1', $put ), '39' === $land ? ' ' : '0 ' );
	}

	/**
	 * A phone number without what changes from one way of writing to the other.
	 *
	 * @param string $digits
	 * @param string $as     As it is written.
	 * @return string[] Code of the country or empty, the rest without the 0 in front.
	 */
	private static function number( $digits, $as ) {
		$far = preg_match( '/^\s*\(?(\+\s*|00)[1-9]/', $as );

		if ( ! $far ) {
			return array( '', ltrim( $digits, '0' ) );
		}

		$digits = ltrim( $digits, '0' );
		$land   = preg_match( self::LANDS, $digits, $m ) ? $m[1] : '';

		// "+49 (0)30".
		return array( $land, preg_match( '/\(0\)/', $as ) ? preg_replace( '/^0/', '', substr( $digits, strlen( $land ) ) ) : substr( $digits, strlen( $land ) ) );
	}

	/**
	 * A phone number for a link.
	 *
	 * @param string $put
	 * @param string $land Code of the country the earlier one had.
	 * @return string Empty when it is none.
	 */
	private static function dial( $put, $land ) {
		$digits = preg_replace( '/\D/', '', $put );

		if ( strlen( $digits ) < 5 || ! preg_match( '~^[+\d\s().\-/\x{00A0}]+$~u', $put ) ) {
			return '';
		}

		list( $own, $rest ) = self::number( $digits, $put );

		// Italy keeps the 0 behind its code.
		return '' === $own && '' === $land ? $digits : '+' . ( '' === $own ? $land : $own ) . ( '' === $own && '39' === $land ? $digits : $rest );
	}

	/**
	 * Swap words in one text.
	 *
	 * @param string      $value
	 * @param array       $what From what().
	 * @param string|null $put  Nothing to count only.
	 * @param bool        $html Whether the text has marks such as <strong>.
	 * @return array Text, how many.
	 */
	private static function swap( $value, $what, $put, $html ) {
		$count = 0;
		$mark  = isset( $what['mark'] ) ? $what['mark'] : array( '', '' );
		$parts = preg_split( $html ? '~(' . self::TAG . '|<[^>]+>|\{[a-z_]+\}' . ( $what['url'] && ! $what['tel'] ? '' : '|' . self::URL ) . ')~i' : '/(\{[a-z_]+\})/', $value, -1, PREG_SPLIT_DELIM_CAPTURE );
		$first = '/^\p{Lu}/u';
		$dials = $what['tel'] && preg_match( '~^\s*(?:(tel|sms):|https?://(?:wa\.me|api\.whatsapp\.com)/)~i', $value, $m ) ? ( empty( $m[1] ) ? 'chat' : 'tel' ) : '';

		foreach ( is_array( $parts ) ? $parts : array() as $i => $part ) {
			if ( $i % 2 || '' === $part ) {
				continue;
			}

			$new = preg_replace_callback(
				'' !== $dials ? $what['chat'] : ( $html ? $what['html'] : $what['text'] ),
				static function ( $m ) use ( $what, $put, $html, $first, $dials, $part, $mark, &$count ) {
					$at = $m[0][1];
					$m  = array_map(
						static function ( $one ) {
							return is_array( $one ) ? $one[0] : $one;
						},
						$m
					);

					if ( $what['tel'] && self::is_other( substr( $part, 0, $at ), $m[0], $what ) ) {
						return $m[0];
					}
					$count++;
					$m['land'] = ! empty( $m['one'] ) ? '1' : ( isset( $m['land'] ) ? $m['land'] : '' );

					if ( null === $put ) {
						return $mark[0] . $m[0] . $mark[1];
					}
					if ( '' !== $dials ) {
						$new = self::dial( $put, $m['land'] );

						return '' === $new ? $m[0] : ( 'chat' === $dials ? ltrim( $new, '+' ) : $new );
					}

					// "Home" becomes "House", also when "house" was asked for.
					$own = ! $what['exact'] && preg_match( $first, $m[0] ) && ! preg_match( $first, $what['find'] ) ? mb_strtoupper( mb_substr( $put, 0, 1 ) ) . mb_substr( $put, 1 ) : $put;

					// "(030 1234567)": the bracket belongs to the sentence when it closes behind the number.
					$own = $what['tel'] ? self::abroad( $own, $m['land'] ) : $own;
					$own = $what['tel'] && substr_count( $m[0], '(' ) > substr_count( $m[0], ')' ) ? '(' . $own : $own;
					$own = $html ? htmlspecialchars( $own, ENT_NOQUOTES, 'UTF-8' ) : $own;

					// On a live page, new words are words, and no command of WordPress.
					return $mark[0] . ( empty( $what['live'] ) ? $own : str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), $own ) ) . $mark[1];
				},
				$part,
				-1,
				$many,
				PREG_OFFSET_CAPTURE
			);

			$parts[ $i ] = null === $new ? $part : $new;
		}

		return array( is_array( $parts ) ? implode( '', $parts ) : $value, $count );
	}

	/**
	 * Words in the stored text of a page that is live, with everything WordPress has around them. Blocks, tags, scripts and
	 * shortcodes stay as they are; only the number behind a link to call, and an address behind a link, change with what people read.
	 *
	 * @param string      $value
	 * @param array       $what
	 * @param string|null $put
	 * @return array Text, places: the words in their sentence before and after, every one of them.
	 */
	public static function live( $value, $what, $put = null ) {
		// Behind a tag that never ends, nobody can say what is text: it stays as it is up to the next block.
		$parts = preg_split( '~(<!--.*?-->|<(?:script|style|textarea)\b.*?</(?:script|style|textarea)\s*>|' . str_replace( '<(?:', '<[a-z/!](?:', self::TAG ) . '|<[a-z/!].*?(?=<!--|$)|\[/?[a-z][^\]]*\])~is', $value, -1, PREG_SPLIT_DELIM_CAPTURE );
		$found = array();
		$what += array( 'live' => true );

		foreach ( is_array( $parts ) ? $parts : array() as $i => $part ) {
			if ( $i % 2 ) {
				// New words that are no address stay out of links.
				$fits = null === $put || $what['tel'] || ( preg_match( self::ADDRESS, $put ) && ( false === strpos( $what['find'], '@' ) ) === ( false === strpos( $put, '@' ) ) );

				if ( $what['url'] && $fits && preg_match( '~^(<a\b[^>]*\bhref\s*=\s*(["\']))(' . ( $what['tel'] ? '(?:tel:|sms:|https?://(?:wa\.me|api\.whatsapp\.com)/)' : '' ) . '(?:(?!\2).)*)(\2.*)$~is', $part, $m ) ) {
					list( $new, $count ) = self::swap( $m[3], $what, $put, false );

					if ( $count && $new !== $m[3] ) {
						$found[]     = array( $m[3], $new );
						$parts[ $i ] = $m[1] . $new . $m[4];
					} elseif ( $count ) {
						$found[] = array( $m[3], $m[3] );
					}
				}
				continue;
			}

			list( $new, $count ) = self::swap( $part, $what, $put, true );

			if ( $count ) {
				$found       = array_merge( $found, null === $put ? array_fill( 0, $count, array( self::around( $part, $what, true ), '' ) ) : self::pairs( $part, $what, $put ) );
				$parts[ $i ] = $new;
			}
		}

		return array( is_array( $parts ) ? implode( '', $parts ) : $value, $found );
	}

	/**
	 * Each place in a text before and after, for the eyes of a person. The new words always stand there in full.
	 *
	 * @param string $part
	 * @param array  $what
	 * @param string $put
	 * @return array[]
	 */
	private static function pairs( $part, $what, $put ) {
		// Two signs that no text has.
		$what['mark'] = array( "\u{FDD0}", "\u{FDD1}" );
		$plain        = static function ( $html ) {
			return trim( preg_replace( '/\s+/u', ' ', Library::plain( $html ) ) );
		};
		$was          = $plain( self::swap( $part, $what, null, true )[0] );
		$now          = $plain( self::swap( $part, $what, $put, true )[0] );
		$a            = preg_split( '/[\x{FDD0}\x{FDD1}]/u', $was );
		$b            = preg_split( '/[\x{FDD0}\x{FDD1}]/u', $now );
		$whole        = array( implode( '', (array) $a ), implode( '', (array) $b ) );

		if ( mb_strlen( $whole[0] ) <= 240 || count( $a ) < 3 || count( $a ) !== count( $b ) ) {
			return array( $whole );
		}

		$rows = array();
		$cut  = static function ( $list, $i ) {
			$left  = implode( '', array_slice( $list, 0, $i ) );
			$right = implode( '', array_slice( $list, $i + 1 ) );

			return ( mb_strlen( $left ) > 50 ? '…' . mb_substr( $left, -50 ) : $left ) . $list[ $i ] . ( mb_strlen( $right ) > 70 ? mb_substr( $right, 0, 70 ) . '…' : $right );
		};

		for ( $i = 1; $i < count( $a ); $i += 2 ) { // phpcs:ignore Generic.CodeAnalysis.ForLoopWithTestFunctionCall, Squiz.PHP.DisallowSizeFunctionsInLoops
			$rows[] = array( $cut( $a, $i ), $cut( $b, $i ) );
		}

		return $rows;
	}

	/**
	 * The words in their sentence.
	 *
	 * @param string $value
	 * @param array  $what
	 * @param bool   $html
	 * @return string
	 */
	private static function around( $value, $what, $html ) {
		$text = trim( preg_replace( '/\s+/u', ' ', $html ? Library::plain( $value ) : $value ) );

		if ( mb_strlen( $text ) <= 120 || ! preg_match( $what['text'], $text, $m, PREG_OFFSET_CAPTURE ) ) {
			return mb_substr( $text, 0, 120 ) . ( mb_strlen( $text ) > 120 ? '…' : '' );
		}

		$from = max( 0, mb_strlen( substr( $text, 0, $m[0][1] ) ) - 40 );

		return ( $from ? '…' : '' ) . mb_substr( $text, $from, 120 ) . ( mb_strlen( $text ) > $from + 120 ? '…' : '' );
	}

	/**
	 * Pages on which nothing may change, with those that share a section with them.
	 *
	 * @param array $site
	 * @return array pages: ids. twins: names of the sections that stand on a locked page, too.
	 */
	private static function closed( $site ) {
		$locked = Rules::locked( $site['id'] );
		$twins  = array();

		foreach ( $site['pages'] as $page ) {
			foreach ( in_array( (string) $page['id'], $locked, true ) ? $page['sections'] : array() as $item ) {
				if ( ! empty( $item['twin'] ) ) {
					$twins[] = $item['twin'];
				}
			}
		}

		return array( 'pages' => $locked, 'twins' => $twins );
	}

	/**
	 * Look through a whole website.
	 *
	 * @param array       $site Changed in place when there is something to put.
	 * @param array       $what
	 * @param string|null $put
	 * @param string      $only Id of a page, or empty for all.
	 * @return array hits: page, section, field, text. count. locked: how many stand on locked pages. bare: names that would be empty.
	 */
	public static function walk( &$site, $what, $put = null, $only = '' ) {
		$hits   = array();
		$count  = 0;
		$locked = 0;
		$bare   = 0;
		$closed = self::closed( $site );

		$one = static function ( &$value, $html, $is_closed, $where ) use ( $what, $put, &$hits, &$count, &$locked, &$bare ) {
			if ( ! is_string( $value ) || '' === $value ) {
				return 0;
			}

			list( $new, $found ) = self::swap( $value, $what, $is_closed ? null : $put, $html );

			if ( ! $found ) {
				return 0;
			}
			// A page without a name would get one that nobody has chosen.
			if ( null !== $put && ! $is_closed && '' === trim( $new ) && isset( $where['field'] ) && 'title of the page' === $where['field'] ) {
				$bare++;

				return 0;
			}
			if ( $is_closed ) {
				$locked += $found;
			}
			if ( ! $is_closed || null === $put ) {
				$count += $found;
				$hits[] = $where + array( 'text' => self::around( $value, $what, $html ) ) + ( $is_closed ? array( 'locked' => true ) : array() );
			}
			$value = $new;

			return $is_closed ? 0 : $found;
		};

		$item = static function ( &$item, $is_closed, $where ) use ( $one, $what, $put ) {
			$section = is_array( $item ) && isset( $item['section'] ) ? Library::get( $item['section'] ) : null;

			if ( ! $section ) {
				return;
			}

			$was   = $item['data'];
			$found = self::fields( $item['data'], $section['fields'], $one, $is_closed, $where + array( 'section' => $item['id'] ), $what['url'] );

			// What a customer said, a price or a name has to be looked at by the owner again.
			if ( $found && null !== $put && $was !== $item['data'] && in_array( $section['category'], Writer::SAMPLE, true ) ) {
				$item['sample'] = true;
			}
		};

		foreach ( $site['pages'] as $p => $page ) {
			if ( '' !== $only && $only !== (string) $page['id'] ) {
				continue;
			}

			$is_closed = in_array( (string) $page['id'], $closed['pages'], true );
			$where     = array( 'page' => $page['id'] );

			$one( $site['pages'][ $p ]['title'], false, $is_closed, $where + array( 'field' => 'title of the page' ) );
			$one( $site['pages'][ $p ]['seo']['title'], false, $is_closed, $where + array( 'field' => 'title for search engines' ) );
			$one( $site['pages'][ $p ]['seo']['description'], false, $is_closed, $where + array( 'field' => 'description for search engines' ) );

			foreach ( array_keys( $page['sections'] ) as $s ) {
				$twin = isset( $page['sections'][ $s ]['twin'] ) ? $page['sections'][ $s ]['twin'] : '';
				$item( $site['pages'][ $p ]['sections'][ $s ], $is_closed || ( '' !== $twin && in_array( $twin, $closed['twins'], true ) ), $where );
			}
		}

		if ( '' === $only ) {
			foreach ( array( 'header', 'footer', 'announce' ) as $part ) {
				if ( ! empty( $site[ $part ] ) && ( 'announce' === $part || 'own' === $site['frame'] ) ) {
					$item( $site[ $part ], false, array( 'part' => 'announce' === $part ? 'announcement' : $part ) );
				}
			}
			foreach ( isset( $site['parts'] ) ? array_keys( $site['parts'] ) : array() as $i ) {
				$item( $site['parts'][ $i ], false, array( 'part' => $site['parts'][ $i ]['name'] ) );
			}
			foreach ( array_keys( $site['menu'] ) as $i ) {
				foreach ( array( 'label', 'note', 'promo' ) as $name ) {
					if ( isset( $site['menu'][ $i ][ $name ] ) ) {
						$one( $site['menu'][ $i ][ $name ], false, isset( $site['menu'][ $i ]['page'] ) && in_array( (string) $site['menu'][ $i ]['page'], $closed['pages'], true ), array( 'part' => 'menu', 'field' => $name ) );
					}
				}
			}
		}

		return array( 'hits' => $hits, 'count' => $count, 'locked' => $locked, 'bare' => $bare );
	}

	/**
	 * @param array    $data
	 * @param array    $fields
	 * @param callable $one
	 * @param bool     $is_closed
	 * @param array    $where
	 * @param bool     $links     Whether links are looked through as well.
	 * @param string   $path
	 * @return int How many were found and may change.
	 */
	private static function fields( &$data, $fields, $one, $is_closed, $where, $links, $path = '' ) {
		$count = 0;

		foreach ( $fields as $name => $field ) {
			if ( empty( $data[ $name ] ) || ( isset( $field['for'], $data['kind'] ) && ! in_array( $data['kind'], $field['for'], true ) ) ) {
				continue;
			}

			if ( 'items' === $field['type'] ) {
				foreach ( array_keys( $data[ $name ] ) as $i ) {
					$count += self::fields( $data[ $name ][ $i ], $field['fields'], $one, $is_closed, $where, $links, $path . $name . '.' . ( $i + 1 ) . '.' );
				}
			} elseif ( in_array( $field['type'], array( 'text', 'long' ), true ) || ( $links && in_array( $field['type'], array( 'url', 'address' ), true ) ) ) {
				$was    = $data[ $name ];
				$is_url = in_array( $field['type'], array( 'url', 'address' ), true );
				$found  = $one( $data[ $name ], ! $is_url, $is_closed, $where + array( 'field' => $path . $name ) );

				if ( $is_url && $found && $was !== $data[ $name ] ) {
					$new           = Library::clean_url( str_replace( ' ', '', $data[ $name ] ) );
					$data[ $name ] = '' === $new ? $was : $new;
				}
				$count += $found;
			}
		}

		return $count;
	}

	/**
	 * Facts in which the words stand. They are changed at their one place.
	 *
	 * @param array $site
	 * @param array $what
	 * @return string[] Names.
	 */
	public static function facts( $site, $what ) {
		$names = array();

		foreach ( $site['facts'] as $name => $value ) {
			if ( is_string( $value ) && 'shop' !== $name && ! ( 'hours' === $name && ! empty( $site['facts']['opening'] ) ) && preg_match( $what['text'], $value ) ) {
				$names[] = $name;
			}
		}

		return $names;
	}

	/**
	 * Places where an old fact was typed by hand, after the fact has changed.
	 *
	 * @param array $site
	 * @param array $old  Facts of before.
	 * @return string[]
	 */
	public static function left( $site, $old ) {
		$notes = array();

		foreach ( array( 'phone', 'email', 'address', 'name' ) as $name ) {
			$was = isset( $old[ $name ] ) ? trim( (string) $old[ $name ] ) : '';

			if ( '' === $was || $was === trim( (string) $site['facts'][ $name ] ) || mb_strlen( $was ) < 4 ) {
				continue;
			}

			$what = self::what( strtok( $was, "\n" ), true );
			$copy = $site;
			$find = is_wp_error( $what ) ? null : self::walk( $copy, $what );

			if ( $find && $find['count'] ) {
				$notes[] = "$name: \"{$what['find']}\" is also typed by hand in {$find['count']} " . ( 1 === $find['count'] ? 'place' : 'places' ) . '. Look with find_text, and put it right with replace_text.';
			}
		}

		return $notes;
	}
}
