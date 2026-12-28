<?php
/**
 * Puts the free photos of the web in an order that helps: what shows the thing itself first, and nothing that only has the
 * same letters in it.
 *
 * The directory finds parts of words: "tooth" in "toothpick", "hair" in "chair". Its descriptions begin with what stands in the
 * middle of the photo, so a word near the start counts more than one near the end.
 *
 * @package Mantrio
 */

namespace Mantrio\Builder;

defined( 'ABSPATH' ) || exit;

/**
 * PhotoRank class.
 */
final class PhotoRank {

	/**
	 * Words that say nothing about a photo.
	 */
	const SMALL = array( 'a', 'an', 'and', 'at', 'by', 'for', 'from', 'in', 'of', 'on', 'or', 'the', 'to', 'with', 'photo', 'photos', 'picture', 'pictures', 'image', 'images' );

	/**
	 * One and many, where an "s" is not enough.
	 */
	const PAIRS = array(
		'tooth'  => 'teeth',
		'foot'   => 'feet',
		'child'  => 'children',
		'person' => 'people',
		'man'    => 'men',
		'woman'  => 'women',
		'leaf'   => 'leaves',
		'loaf'   => 'loaves',
		'knife'  => 'knives',
		'shelf'  => 'shelves',
		'mouse'  => 'mice',
	);

	/**
	 * Never a photo for a website, unless somebody asks for it.
	 */
	const NEVER = 'screenshots?|scans?|scanned|qr code';

	/**
	 * Seldom one.
	 */
	const SELDOM = 'maps?|diagrams?|charts?|infographics?|posters?|logos?|illustrations?|drawings?|signboards?|billboards?|museum|sculptures?|statues?|skulls?|fossils?';

	/**
	 * Things the directory shows well, for trades it has little or nothing for. Looked at one by one in December 2026:
	 * "teeth" are those of crocodiles there.
	 */
	const THINGS = array(
		'dent.*|tooth|teeth|orthodont.*'               => array( 'toothbrush', 'plant' ),
		'plumb.*'                                      => array( 'bathroom', 'faucet' ),
		'electric.*'                                   => array( 'bulb' ),
		'hair.*|salons?|barbers?'                      => array( 'barber', 'mirror', 'scissors' ),
		'law|lawyers?|attorneys?|notary'               => array( 'book', 'desk', 'office' ),
		'account.*|tax|taxes|financ.*'                 => array( 'notebook', 'desk', 'office' ),
		'bak(er|ers|ery|eries|ing)'                    => array( 'bread', 'dough', 'cake' ),
		'carpent.*|joiners?|joinery'                   => array( 'tool' ),
		'yoga|pilates|massages?|spa|wellness|physio.*' => array( 'plant', 'forest', 'candle' ),
		'florists?|floristry'                          => array( 'bouquet', 'flower' ),
		'mechanics?'                                   => array( 'engine', 'car' ),
		'clean.*'                                      => array( 'bathroom', 'kitchen' ),
		'construct.*|builders?|roofers?'               => array( 'brick', 'house', 'ladder' ),
		'chefs?|catering|caterers?'                    => array( 'kitchen', 'plate' ),
		'vet|vets|veterinar.*'                         => array( 'dog', 'cat' ),
		'fitness|trainers?|workouts?'                  => array( 'gym' ),
		'realtors?|estates?'                           => array( 'house', 'kitchen' ),
		'business|teams?|agency|consult.*'             => array( 'office', 'desk', 'notebook' ),
	);

	/**
	 * The words of a search that count.
	 *
	 * @param string $words
	 * @return string[]
	 */
	public static function terms( $words ) {
		$all  = array_values( array_unique( preg_split( '/[^\p{L}\p{M}\p{N}]+/u', mb_strtolower( $words ), -1, PREG_SPLIT_NO_EMPTY ) ) );
		$good = array_values( array_diff( $all, self::SMALL ) );

		return array_slice( $good ? $good : $all, 0, 6 );
	}

	/**
	 * What to ask the directory for. As it finds parts of words, "flower" also finds "flowers", but not the other way round.
	 *
	 * @param string[] $terms
	 * @return string
	 */
	public static function query( $terms ) {
		return implode( ' ', array_map( array( __CLASS__, 'one' ), $terms ) );
	}

	/**
	 * The fitting ones, the best first.
	 *
	 * @param string[] $terms
	 * @param array[]  $photos With text and tags.
	 * @return array[]
	 */
	public static function sort( $terms, $photos ) {
		$rows = array();

		foreach ( array_values( $photos ) as $i => $photo ) {
			$points = self::points( $terms, $photo['text'], $photo['tags'] );

			if ( $points ) {
				$rows[] = array( $points[0], -$points[1], $i, $photo );
			}
		}

		// Fewer missing words, more points, the order of the directory.
		usort(
			$rows,
			static function ( $a, $b ) {
				return array( $a[0], $a[1], $a[2] ) <=> array( $b[0], $b[1], $b[2] );
			}
		);

		return array_column( $rows, 3 );
	}

	/**
	 * How well a photo fits.
	 *
	 * @param string[] $terms
	 * @param string   $text
	 * @param string[] $tags
	 * @return array|null Number of words that are missing, points. Nothing if it has nothing to do with them.
	 */
	private static function points( $terms, $text, $tags ) {
		// "A goat looks into the camera" shows no camera.
		$text  = preg_replace( '~\b(at|to|into|towards?|for|from|facing)( the| a)? camera\b~u', '', self::plain( $text ) );
		$first = preg_match( '/^.{25,}?[.!?](?=\s)/u', $text, $m ) ? $m[0] : $text;
		$asked = implode( ' ', $terms );
		$lost  = 0;
		$sum   = 0;

		if ( preg_match( '~\b(' . self::NEVER . ')\b~u', $first ) && ! preg_match( '~\b(' . self::NEVER . ')\b~u', $asked ) ) {
			return null;
		}

		foreach ( $terms as $term ) {
			$most = 0;

			foreach ( self::patterns( $term ) as $share => $pattern ) {
				if ( preg_match( $pattern, $text, $m, PREG_OFFSET_CAPTURE ) ) {
					$at   = $m[0][1];
					$n    = count( preg_split( '/\s+/u', substr( $text, 0, $at ), -1, PREG_SPLIT_NO_EMPTY ) );
					$most = max( $most, ( $n < 8 ? 7 - $n / 8 : ( $at >= strlen( $first ) ? 1 : ( $n < 16 ? 4 : 2 ) ) ) * $share / 100 );
				}
			}
			foreach ( $tags as $tag ) {
				if ( preg_match( self::patterns( $term )[100], str_replace( '-', ' ', $tag ), $m ) ) {
					$most += $m[0] === $tag ? 3 : 1;
					break;
				}
			}

			$lost += $most ? 0 : 1;
			$sum  += $most;
		}

		if ( count( $terms ) === $lost ) {
			return null;
		}
		if ( isset( $terms[1] ) && false !== strpos( $text, self::plain( $asked ) ) ) {
			$sum += 3;
		}
		if ( preg_match( '~\b(' . self::SELDOM . ')\b~u', $first ) && ! preg_match( '~\b(' . self::SELDOM . ')\b~u', $asked ) ) {
			$sum -= 6;
		}

		// "bakery tokyo japan": who writes so little rarely took much care with the photo.
		if ( count( preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY ) ) < 5 ) {
			$sum -= 2;
		}

		return array( $lost, $sum );
	}

	/**
	 * How a word may stand in a text: as itself, one or many, in full; joined to another one or as something that is done
	 * ("cooking" for "cook") for half.
	 *
	 * @param string $term
	 * @return string[] Hundredths => pattern.
	 */
	private static function patterns( $term ) {
		static $kept = array();

		if ( isset( $kept[ $term ] ) ) {
			return $kept[ $term ];
		}

		$word = self::plain( $term );

		// Not every script puts spaces between words, and some join small words to the next one.
		if ( ! preg_match( '/^[a-z0-9]+$/', $word ) ) {
			$kept[ $term ] = array( 100 => '~' . preg_quote( $word, '~' ) . '~u' );

			return $kept[ $term ];
		}

		$one   = self::one( $word );
		$forms = array( $word, $one, $one . 's', $one . 'es' );
		$pair  = array_search( $word, self::PAIRS, true );

		if ( isset( self::PAIRS[ $word ] ) || $pair ) {
			$forms[] = $pair ? $pair : self::PAIRS[ $word ];
		}
		if ( preg_match( '/[^aeiou]y$/', $one ) ) {
			$forms[] = substr( $one, 0, -1 ) . 'ies';
		}
		if ( preg_match( '/.ies$/', $word ) ) {
			$forms[] = substr( $word, 0, -3 ) . 'y';
		}

		$forms = implode( '|', array_unique( $forms ) );
		$stem  = preg_replace( '/e$/', '', $one );

		$kept[ $term ] = array(
			100 => "~(?<![\p{L}\p{M}\p{N}-])(?:$forms)(?![\p{L}\p{M}\p{N}]|-\p{L})~u",
			50  => "~(?<![\p{L}\p{M}\p{N}])(?:$forms" . ( strlen( $one ) > 3 ? "|{$stem}ings?" : '' ) . ')(?![\p{L}\p{M}\p{N}])~u',
		);

		return $kept[ $term ];
	}

	/**
	 * One of a thing: "boxes" to "box", "houses" to "house".
	 *
	 * @param string $word
	 * @return string
	 */
	private static function one( $word ) {
		if ( strlen( $word ) < 4 || ! preg_match( '/^[a-z].*[^siu]s$/', $word ) ) {
			return $word;
		}

		return preg_replace( '/(?<=x|ch|sh|ss)es$|s$/', '', $word, 1 );
	}

	/**
	 * Small letters without accents.
	 *
	 * @param string $text
	 * @return string
	 */
	private static function plain( $text ) {
		return mb_strtolower( remove_accents( $text ) );
	}

	/**
	 * Other words that find something. Of a trade its things, and each other word of the search alone.
	 *
	 * @param string[] $terms
	 * @return string[] Five at most.
	 */
	public static function other_words( $terms ) {
		$list = array();
		$rest = array();

		foreach ( $terms as $term ) {
			$things = array();
			foreach ( self::THINGS as $trade => $all ) {
				$things = preg_match( "~^(?:$trade)$~u", $term ) ? $all : $things;
			}
			$list = array_merge( $list, $things );
			$rest = $things ? $rest : array_merge( $rest, array( $term ) );
		}

		// One word finds more than two.
		$list = array_merge( array_diff( $list, $terms ), isset( $terms[1] ) ? $rest : array() );

		return array_slice( array_values( array_unique( $list ) ), 0, 5 );
	}
}
