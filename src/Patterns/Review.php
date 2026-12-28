<?php
/**
 * What a customer has said, in a section: the stars, the day, and the mark by which a review from the messages is found
 * again on launched pages.
 *
 * Nothing here is written for search engines. They do not want stars of a business about itself.
 *
 * @package Mantrio
 */

namespace Mantrio\Patterns;

defined( 'ABSPATH' ) || exit;

/**
 * Review class.
 */
final class Review {

	/** Start of the class of a box with a review from the messages. The key of the message follows. */
	const MARK = 'mantrio-review-';

	/**
	 * Stars above the words. They are signs in the text, and the page draws them, see Extra::stars().
	 *
	 * @param array $item
	 * @param Tone  $t
	 * @param bool  $center
	 * @return string
	 */
	public static function stars( $item, $t, $center = false ) {
		$many = isset( $item['stars'] ) ? (int) $item['stars'] : 0;

		return $many ? Blocks::paragraph(
			str_repeat( '★', $many ) . str_repeat( '☆', 5 - $many ),
			array(
				'center' => $center,
				'style'  => array(
					'spacing'    => array( 'margin' => array( 'top' => '0', 'bottom' => '14px' ) ),
					'color'      => array( 'text' => $t->color( 'accent' ) ),
					'typography' => array( 'fontSize' => '19px', 'letterSpacing' => '2px', 'lineHeight' => '1.3' ),
				),
			)
		) : '';
	}

	/**
	 * @param array $item
	 * @param Tone  $t
	 * @param bool  $center
	 * @return string
	 */
	public static function date( $item, $t, $center = false ) {
		return empty( $item['date'] ) ? '' : $t->text( esc_html( (string) mysql2date( get_option( 'date_format' ), $item['date'] . ' 12:00:00' ) ), 's', $center );
	}

	/**
	 * Attributes of the box around a review.
	 *
	 * @param array $item
	 * @return array Empty for words that somebody has typed.
	 */
	public static function mark( $item ) {
		return empty( $item['review'] ) ? array() : array( 'className' => self::MARK . $item['review'] );
	}

	/**
	 * The button to the reviews on Google.
	 *
	 * @param array $d
	 * @param Tone  $t
	 * @param bool  $center
	 * @return string
	 */
	public static function google( $d, $t, $center = false ) {
		return empty( $d['google'] ) ? '' : $t->buttons( array( 'button2' => $d['googleword'] ? $d['googleword'] : esc_html__( 'Read our reviews on Google', 'mantrabrain-starter-sites' ), 'button2_url' => $d['google'] ), $center );
	}

	/**
	 * A visitor wrote these words. In them {phone} is no fact and [gallery] is no command.
	 *
	 * @param array $item
	 * @return array
	 */
	public static function still( $item ) {
		foreach ( empty( $item['review'] ) ? array() : array( 'text', 'name' ) as $name ) {
			$item[ $name ] = str_replace( array( '{', '[' ), array( '&#123;', '&#91;' ), $item[ $name ] );
		}

		return $item;
	}

	/**
	 * The words of a customer belong to the customer, and so does what stands beside them. Whatever an AI or an app has made of
	 * such an entry, all of it is put back, also a role or a photo; the owner adds those by hand. Nothing else can call itself a
	 * review from the messages.
	 *
	 * @param array $new Data of a section, or anything that holds some.
	 * @param array $old The same before the AI.
	 * @return array
	 */
	public static function keep( $new, $old ) {
		$known = self::all( $old );

		return self::walk(
			$new,
			static function ( $item ) use ( $known ) {
				if ( isset( $known[ $item['review'] ] ) ) {
					return $known[ $item['review'] ];
				}

				return \Mantrio\Forms\Reviews::is_known( $item['review'] ) ? $item : null;
			}
		);
	}

	/**
	 * Every review from the messages in a document or in a part of one.
	 *
	 * @param array $data
	 * @return array[] key => entry.
	 */
	public static function all( $data ) {
		$all = array();
		self::walk(
			$data,
			static function ( $item ) use ( &$all ) {
				$all[ $item['review'] ] = $item;

				return $item;
			}
		);

		return $all;
	}

	/**
	 * Go through a document and change its reviews from the messages.
	 *
	 * @param array    $data
	 * @param callable $change Gets an entry and gives it back, or null to take it out.
	 * @return array
	 */
	public static function walk( $data, $change ) {
		$gone = false;

		foreach ( $data as $key => $value ) {
			if ( ! is_array( $value ) ) {
				continue;
			}

			if ( isset( $value['review'] ) && is_string( $value['review'] ) && '' !== $value['review'] ) {
				$value = $change( $value );
			} else {
				$value = self::walk( $value, $change );
			}

			if ( null === $value ) {
				unset( $data[ $key ] );
				$gone = true;
			} else {
				$data[ $key ] = $value;
			}
		}

		return $gone ? array_values( $data ) : $data;
	}

	/**
	 * Words and name as they are compared: no signs, no spaces, and not readable where they are kept.
	 *
	 * @param string $text As the document keeps it.
	 * @param string $name
	 * @return string[] Two hashes. Empty when the words are too short to say whose they are.
	 */
	public static function prints( $text, $name ) {
		$text = self::letters( $text );
		$name = self::letters( $name );

		return mb_strlen( $text ) < 12 || '' === $name ? array() : array( wp_hash( $text ), wp_hash( $name ) );
	}

	/**
	 * @param string $text
	 * @return string
	 */
	private static function letters( $text ) {
		return mb_strtolower( (string) preg_replace( '/[^\p{L}\p{N}]+/u', '', Library::plain( $text ) ) );
	}

	/**
	 * The hashes of an entry or of the texts of a section, to compare them with prints().
	 *
	 * @param array $entry
	 * @return bool[] hash => true.
	 */
	private static function hashes( $entry ) {
		static $made = array();

		$all = array();
		foreach ( $entry as $value ) {
			if ( ! is_string( $value ) || '' === $value ) {
				continue;
			}
			if ( ! isset( $made[ $value ] ) ) {
				$made[ $value ] = wp_hash( self::letters( $value ) );
			}
			$all[ $made[ $value ] ] = true;
		}

		return $all;
	}

	/**
	 * Which reviews an entry is: by its key, or by words and name when somebody has copied it.
	 *
	 * @param array   $entry
	 * @param array[] $prints key => list of prints().
	 * @return string[] Keys.
	 */
	private static function whose( $entry, $prints ) {
		if ( isset( $entry['review'] ) && is_string( $entry['review'] ) && '' !== $entry['review'] ) {
			return array( $entry['review'] );
		}

		$here = $prints ? self::hashes( $entry ) : array();
		$keys = array();

		foreach ( count( $here ) > 1 ? $prints : array() as $key => $list ) {
			foreach ( $list as $print ) {
				if ( isset( $print[1], $here[ $print[0] ], $here[ $print[1] ] ) ) {
					$keys[ $key ] = (string) $key;
				}
			}
		}

		return array_values( $keys );
	}

	/**
	 * Keys of all reviews in a document or a part of one, copies without a key included.
	 *
	 * @param array   $data
	 * @param array[] $prints key => list of prints().
	 * @return string[]
	 */
	public static function found( $data, $prints ) {
		$keys = self::whose( $data, $prints );

		foreach ( $data as $value ) {
			if ( is_array( $value ) ) {
				$keys = array_merge( $keys, self::found( $value, $prints ) );
			}
		}

		return array_values( array_unique( $keys ) );
	}

	/**
	 * Take reviews out, with the copies of them. A section that has nothing left goes, too: a title over nothing helps nobody.
	 *
	 * @param array   $data   A document or a part of one.
	 * @param array[] $prints key => list of prints(). The list can be empty.
	 * @return array
	 */
	public static function without( $data, $prints ) {
		$is_list = array_values( $data ) === $data;
		$gone    = false;

		foreach ( $data as $at => $value ) {
			if ( ! is_array( $value ) ) {
				continue;
			}

			$is_section = isset( $value['section'], $value['data'] ) && is_array( $value['data'] );
			$new        = self::without( $value, $prints );

			if ( $is_list && ( array_intersect( self::whose( $is_section ? $value['data'] : $value, $prints ), array_map( 'strval', array_keys( $prints ) ) ) || $is_section && $new !== $value && ! array_filter( array_filter( $new['data'], 'is_array' ) ) ) ) {
				unset( $data[ $at ] );
				$gone = true;
			} else {
				$data[ $at ] = $new;
			}
		}

		return $gone ? array_values( $data ) : $data;
	}
}
