<?php
/**
 * The types of fields: how a value is checked, stored, and shown.
 *
 * Every value is plain post meta with the name mantrio_ and the key of the field, readable without this plugin.
 *
 * @package Mantrio
 */

namespace Mantrio\Lists;

use Mantrio\Core\Text;

defined( 'ABSPATH' ) || exit;

/**
 * Values class.
 */
final class Values {

	const PREFIX = 'mantrio_';

	/**
	 * Types people can choose from.
	 *
	 * @return string[]
	 */
	public static function types() {
		return array(
			'text'    => __( 'Short text', 'mantrabrain-starter-sites' ),
			'long'    => __( 'Longer text', 'mantrabrain-starter-sites' ),
			'number'  => __( 'Number', 'mantrabrain-starter-sites' ),
			'price'   => __( 'Price', 'mantrabrain-starter-sites' ),
			'date'    => __( 'Date', 'mantrabrain-starter-sites' ),
			'choice'  => __( 'Choice, one of a few', 'mantrabrain-starter-sites' ),
			'choices' => __( 'Choice, several', 'mantrabrain-starter-sites' ),
			'yes'     => __( 'Yes or no', 'mantrabrain-starter-sites' ),
			'place'   => __( 'Address or place', 'mantrabrain-starter-sites' ),
			'phone'   => __( 'Phone', 'mantrabrain-starter-sites' ),
			'email'   => __( 'Email', 'mantrabrain-starter-sites' ),
			'link'    => __( 'Link', 'mantrabrain-starter-sites' ),
			'photo'   => __( 'Photo', 'mantrabrain-starter-sites' ),
			'gallery' => __( 'Several photos', 'mantrabrain-starter-sites' ),
		);
	}

	/** Types that make sense on a card, and as a filter. */
	const ON_CARD = array( 'text', 'number', 'price', 'date', 'choice', 'choices', 'yes', 'place', 'phone', 'email' );
	const FILTERS = array( 'text', 'number', 'price', 'date', 'choice', 'choices', 'yes', 'place' );

	/**
	 * A value as it is stored. An empty string or an empty list means: not filled in.
	 *
	 * @param mixed $value
	 * @param array $field
	 * @return string|array
	 */
	public static function clean( $value, $field ) {
		$text = is_scalar( $value ) ? trim( (string) $value ) : '';

		switch ( $field['type'] ) {
			case 'long':
				return mb_substr( Text::lines( $text ), 0, 10000 );

			case 'number':
			case 'price':
				return self::number( $text );

			case 'date':
				return self::date( $text );

			case 'choice':
				return self::among( $text, $field['choices'] );

			case 'choices':
				$list = is_array( $value ) ? $value : ( '' === $text ? array() : preg_split( '/\s*[|;]\s*/', $text ) );

				// A comma may stand in the name of a choice, or between two of them.
				if ( ! is_array( $value ) && 1 === count( $list ) && '' === self::among( $list[0], $field['choices'] ) ) {
					$list = preg_split( '/\s*,\s*/', $list[0] );
				}

				$list = array_map(
					static function ( $one ) use ( $field ) {
						return is_scalar( $one ) ? self::among( trim( (string) $one ), $field['choices'] ) : '';
					},
					$list
				);

				return array_values( array_unique( array_filter( $list, 'strlen' ) ) );

			case 'yes':
				return in_array( strtolower( $text ), array( '', '0', 'no', 'false', 'n', strtolower( __( 'No', 'mantrabrain-starter-sites' ) ) ), true ) ? '' : '1';

			case 'link':
				$text = '' !== $text && ! preg_match( '~^[a-z][a-z0-9+.-]*:~i', $text ) && strpos( $text, '.' ) ? 'https://' . $text : $text;

				return esc_url_raw( $text, array( 'http', 'https' ) );

			case 'email':
				return is_email( $text ) ? sanitize_email( $text ) : '';

			case 'phone':
				return mb_substr( trim( preg_replace( '/[^\d+()\/\s.x-]/i', '', $text ) ), 0, 40 );

			case 'photo':
				return $text && wp_attachment_is_image( (int) $text ) ? (string) (int) $text : '';

			case 'gallery':
				$ids = is_array( $value ) ? $value : wp_parse_id_list( $text );
				$ids = array_filter( array_unique( array_map( 'absint', array_filter( $ids, 'is_scalar' ) ) ), 'wp_attachment_is_image' );

				return array_slice( array_values( $ids ), 0, 40 );

			default:
				return mb_substr( Text::line( $text ), 0, 300 );
		}
	}

	/**
	 * A number however people write it: 1,250.50 or 1.250,50 or $ 1 250. Two digits after the point are kept, so three
	 * digits after a single sign can only be thousands.
	 *
	 * @param string $text
	 * @return string
	 */
	public static function number( $text ) {
		// "250 m2" is 250, not 2502.
		$text = preg_replace( '/(\d\s*(?:km|cm|mm|m|ft|in|yd))[23]\b/i', '$1', $text );

		// "500k" and "3 or 4" say something else than their digits.
		if ( preg_match( '/\d\s*(k|tsd|thousand|lakhs?|lacs?|crores?|cr|mn|mio|million|bn|billion)\b/i', $text ) || preg_match( '~\d\s*[^\d\s.,\'’-][^\d]*\d~u', $text ) ) {
			return '';
		}

		if ( \Mantrio\Core\Settings::has_comma() ) {
			return \Mantrio\Core\Settings::with_points(
				static function () use ( $text ) {
					return self::number( $text );
				}
			);
		}

		$text = preg_replace( '/[^\d.,-]/u', '', $text );
		$dot  = strrpos( $text, '.' );
		$coma = strrpos( $text, ',' );

		if ( false !== $dot && false !== $coma ) {
			// The last one is the decimal point.
			$text = $dot > $coma ? str_replace( ',', '', $text ) : str_replace( ',', '.', str_replace( '.', '', $text ) );
		} elseif ( false !== $dot || false !== $coma ) {
			$sign = false !== $dot ? '.' : ',';
			// Three digits after it, or more than one of them: it groups thousands.
			$text = substr_count( $text, $sign ) > 1 || ( preg_match( '/^-?[1-9]\d{0,2}[.,]\d{3}$/', $text ) ) ? str_replace( $sign, '', $text ) : str_replace( ',', '.', $text );
		}

		return preg_match( '/^-?\d{1,14}(\.\d+)?$/', $text ) ? (string) ( 0 + round( (float) $text, 2 ) ) : '';
	}

	/**
	 * @param string $text
	 * @return string Y-m-d
	 */
	private static function date( $text ) {
		if ( preg_match( '/^(\d{4})-(\d{1,2})-(\d{1,2})/', $text, $m ) ) {
			return checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? sprintf( '%04d-%02d-%02d', $m[1], $m[2], $m[3] ) : '';
		}
		if ( preg_match( '/^(\d{1,2})\.\s*(\d{1,2})\.\s*(\d{4})$/', $text, $m ) ) {
			return checkdate( (int) $m[2], (int) $m[1], (int) $m[3] ) ? sprintf( '%04d-%02d-%02d', $m[3], $m[2], $m[1] ) : '';
		}

		if ( preg_match( '~^(\d{1,2})/(\d{1,2})/(\d{4}|\d{2})$~', $text, $m ) ) {
			$is_day = (int) $m[1] > 12 || ( (int) $m[2] <= 12 && self::day_first() );
			$day    = (int) $m[ $is_day ? 1 : 2 ];
			$month  = (int) $m[ $is_day ? 2 : 1 ];
			$year   = (int) $m[3] + ( strlen( $m[3] ) < 3 ? 2000 : 0 );

			return checkdate( $month, $day, $year ) ? sprintf( '%04d-%02d-%02d', $year, $month, $day ) : '';
		}

		// Without a day there is no date: "2027", "soon".
		$time = preg_match( '/^\d{1,7}$|^\D*$/', $text ) ? false : strtotime( $text );

		return $time ? gmdate( 'Y-m-d', $time ) : '';
	}

	/**
	 * Whether 03/04 is the third of April here. The website says it with the way it writes dates.
	 *
	 * @return bool
	 */
	public static function day_first() {
		$format = (string) get_option( 'date_format' );
		$day    = strcspn( $format, 'dj' );
		$month  = strcspn( $format, 'mnFM' );

		return $month < $day ? false : ( $month > $day ? true : 'en_US' !== get_locale() );
	}

	/**
	 * Whether a date can be read in two ways.
	 *
	 * @param string $text
	 * @return bool
	 */
	public static function is_unclear( $text ) {
		return (bool) ( preg_match( '~^(\d{1,2})/(\d{1,2})/(\d{4}|\d{2})$~', trim( $text ), $m ) && $m[1] <= 12 && $m[2] <= 12 && (int) $m[1] !== (int) $m[2] );
	}

	/**
	 * What was typed and does not fit its field, to say so before anything gets lost.
	 *
	 * @param mixed $input
	 * @param array $fields
	 * @return string[] key => what to do
	 */
	public static function doubts( $input, $fields ) {
		$notes = array();
		$words = array(
			'number' => __( 'Write a number, such as 3 or 2.5.', 'mantrabrain-starter-sites' ),
			'price'  => __( 'Write the full number, such as 500000. The currency stands there by itself.', 'mantrabrain-starter-sites' ),
			'date'   => __( 'Choose a date.', 'mantrabrain-starter-sites' ),
			'email'  => __( 'This is no full email address.', 'mantrabrain-starter-sites' ),
			'link'   => __( 'This is no web address. It looks like https://example.com.', 'mantrabrain-starter-sites' ),
			'phone'  => __( 'There is no phone number in it.', 'mantrabrain-starter-sites' ),
		);

		foreach ( $fields as $key => $field ) {
			$text = is_array( $input ) && isset( $input[ $key ], $words[ $field['type'] ] ) && is_scalar( $input[ $key ] ) ? trim( (string) $input[ $key ] ) : '';

			if ( '' === $text ) {
				continue;
			}

			$value = self::clean( $text, $field );

			if ( '' === $value || ( 'phone' === $field['type'] && ! preg_match( '/\d{2}/', $value ) ) ) {
				$notes[ $key ] = $words[ $field['type'] ];
			}
		}

		return $notes;
	}

	/**
	 * A phone number as it is dialled: without the (0) that only counts inside a country, and without the extension.
	 *
	 * @param string $text
	 * @return string
	 */
	public static function dial( $text ) {
		// The spaces of a fact do not break, see Patterns\Glue.
		$text = str_replace( array( "\xC2\xA0", "\xE2\x80\xAF" ), ' ', (string) $text );
		$text = preg_replace( array( '/^(\s*(?:\+|00)[\d\s.-]*)\(0\)/', '/\s*(?:ext\.?|extension|x|#)\s*\d.*$/i' ), array( '$1', '' ), (string) $text );

		return preg_replace( '/[^\d+]/', '', $text );
	}

	/**
	 * @param string   $text
	 * @param string[] $choices
	 * @return string
	 */
	private static function among( $text, $choices ) {
		foreach ( (array) $choices as $choice ) {
			if ( mb_strtolower( $choice ) === mb_strtolower( $text ) ) {
				return $choice;
			}
		}

		return '';
	}

	/*
	 * Storage.
	 */

	/**
	 * @param int   $id
	 * @param array $fields
	 * @return array key => value
	 */
	public static function read( $id, $fields ) {
		$values = array();

		foreach ( $fields as $key => $field ) {
			$value          = get_post_meta( $id, self::PREFIX . $key, 'choices' !== $field['type'] );
			$values[ $key ] = in_array( $field['type'], array( 'choices', 'gallery' ), true ) ? array_values( (array) ( $value ? $value : array() ) ) : (string) ( is_scalar( $value ) ? $value : '' );
		}

		return $values;
	}

	/**
	 * @param int   $id
	 * @param array $input  Only the fields that are in it change.
	 * @param array $fields
	 */
	public static function write( $id, $input, $fields ) {
		foreach ( $fields as $key => $field ) {
			if ( ! array_key_exists( $key, $input ) ) {
				continue;
			}

			$name  = self::PREFIX . $key;
			$value = self::clean( $input[ $key ], $field );

			if ( 'choices' === $field['type'] ) {
				if ( get_post_meta( $id, $name, false ) !== $value ) {
					delete_post_meta( $id, $name );
					foreach ( $value as $one ) {
						add_post_meta( $id, $name, wp_slash( $one ) );
					}
				}
			} elseif ( '' === $value || array() === $value ) {
				delete_post_meta( $id, $name );
			} else {
				update_post_meta( $id, $name, wp_slash( $value ) );
			}
		}
	}

	/**
	 * Arguments for register_post_meta().
	 *
	 * @param array $field
	 * @return array
	 */
	public static function meta( $field ) {
		$args = array(
			'type'              => 'string',
			'description'       => $field['label'],
			'single'            => 'choices' !== $field['type'],
			'show_in_rest'      => true,
			'sanitize_callback' => static function ( $value ) use ( $field ) {
				// A list of choices is stored one by one.
				$clean = self::clean( $value, $field );

				return 'choices' === $field['type'] ? (string) reset( $clean ) : $clean;
			},
			'auth_callback'     => static function ( $ok, $key, $id ) {
				return current_user_can( 'edit_post', $id );
			},
		);

		if ( 'gallery' === $field['type'] ) {
			$args['type']         = 'array';
			$args['show_in_rest'] = array( 'schema' => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ) ) );
		}

		return $args;
	}

	/*
	 * Output.
	 */

	/**
	 * Signs of currencies, and whether they stand after the number.
	 *
	 * @return array[]
	 */
	public static function currencies() {
		return array(
			'USD' => array( '$' ),
			'EUR' => array( '€', in_array( strtok( \Mantrio\Builder\Language::spoken(), '-' ), array( 'de', 'fr', 'es', 'it', 'pt', 'pl', 'cs', 'fi', 'el', 'sk', 'sl', 'hr' ), true ) ),
			'GBP' => array( '£' ),
			'INR' => array( '₹' ),
			'NPR' => array( 'Rs. ' ),
			'AUD' => array( 'A$' ),
			'CAD' => array( 'C$' ),
			'NZD' => array( 'NZ$' ),
			'CHF' => array( 'CHF ' ),
			'JPY' => array( '¥' ),
			'CNY' => array( 'CN¥' ),
			'KRW' => array( '₩' ),
			'SGD' => array( 'S$' ),
			'HKD' => array( 'HK$' ),
			'AED' => array( 'AED ' ),
			'SAR' => array( 'SAR ' ),
			'PKR' => array( 'Rs ' ),
			'BDT' => array( '৳' ),
			'LKR' => array( 'Rs ' ),
			'THB' => array( '฿' ),
			'IDR' => array( 'Rp ' ),
			'MYR' => array( 'RM ' ),
			'PHP' => array( '₱' ),
			'VND' => array( '₫', true ),
			'ZAR' => array( 'R ' ),
			'NGN' => array( '₦' ),
			'KES' => array( 'KSh ' ),
			'EGP' => array( 'E£' ),
			'TRY' => array( '₺' ),
			'ILS' => array( '₪' ),
			'BRL' => array( 'R$ ' ),
			'MXN' => array( 'MX$' ),
			'SEK' => array( 'kr', true ),
			'NOK' => array( 'kr', true ),
			'DKK' => array( 'kr', true ),
			'PLN' => array( 'zł', true ),
			'CZK' => array( 'Kč', true ),
			'HUF' => array( 'Ft', true ),
			'RON' => array( 'lei', true ),
			'UAH' => array( '₴', true ),
		);
	}

	/**
	 * @param string|float $number
	 * @param string       $currency
	 * @return string Plain text.
	 */
	public static function money( $number, $currency ) {
		$all    = self::currencies();
		$number = (float) $number;
		$text   = number_format_i18n( $number, floor( $number ) === $number ? 0 : 2 );
		$sign   = isset( $all[ $currency ] ) ? $all[ $currency ] : array( $currency . ' ' );

		return empty( $sign[1] ) ? $sign[0] . $text : $text . "\u{a0}" . $sign[0];
	}

	/**
	 * A number with its unit. Years and small numbers have no sign for thousands.
	 *
	 * @param string $number
	 * @param array  $field
	 * @return string Plain text.
	 */
	private static function amount( $number, $field ) {
		$value = (float) $number;
		$parts = explode( '.', $number );
		$text  = abs( $value ) >= 10000 || isset( $parts[1] ) ? number_format_i18n( $value, isset( $parts[1] ) ? strlen( $parts[1] ) : 0 ) : $number;

		return $text . ( ! empty( $field['unit'] ) ? "\u{a0}" . $field['unit'] : '' );
	}

	/**
	 * The field without a unit its label says already: "Bedrooms: 4", not "Bedrooms: 4 bed".
	 *
	 * @param array $field
	 * @return array
	 */
	public static function beside_label( $field ) {
		if ( 'number' === $field['type'] && ! empty( $field['unit'] ) && false !== mb_stripos( $field['label'], $field['unit'] ) ) {
			$field['unit'] = '';
		}

		return $field;
	}

	/**
	 * A number as a hint in a small field.
	 *
	 * @param string $number
	 * @return string
	 */
	public static function short( $number ) {
		$value = (float) $number;

		return number_format_i18n( $value, floor( $value ) === $value ? 0 : 2 );
	}

	/**
	 * A value as plain text.
	 *
	 * @param mixed $value
	 * @param array $field
	 * @param array $list
	 * @return string
	 */
	public static function plain( $value, $field, $list ) {
		if ( '' === $value || array() === $value ) {
			return '';
		}

		switch ( $field['type'] ) {
			case 'number':
				return self::amount( (string) $value, $field );
			case 'price':
				return self::money( $value, $list['currency'] ) . ( ! empty( $field['unit'] ) ? ' ' . $field['unit'] : '' );
			case 'date':
				return wp_date( get_option( 'date_format' ), strtotime( $value . ' 12:00:00 UTC' ), new \DateTimeZone( 'UTC' ) );
			case 'choices':
				return implode( ', ', $value );
			case 'yes':
				return __( 'Yes', 'mantrabrain-starter-sites' );
			case 'photo':
			case 'gallery':
				return '';
			default:
				return (string) $value;
		}
	}

	/**
	 * A value for the page of an entry.
	 *
	 * @param mixed $value
	 * @param array $field
	 * @param array $list
	 * @return string HTML.
	 */
	public static function html( $value, $field, $list ) {
		$text = esc_html( self::plain( $value, $field, $list ) );

		if ( '' === $text ) {
			return '';
		}

		switch ( $field['type'] ) {
			case 'long':
				return nl2br( $text );
			case 'link':
				$host = preg_replace( '/^www\./', '', (string) wp_parse_url( $value, PHP_URL_HOST ) );

				return '<a href="' . esc_url( $value ) . '" rel="noopener">' . esc_html( $host ? $host : $value ) . '</a>';
			case 'email':
				return '<a href="' . esc_url( 'mailto:' . antispambot( $value ) ) . '">' . esc_html( antispambot( $value ) ) . '</a>';
			case 'phone':
				return '<a href="' . esc_url( 'tel:' . self::dial( $value ) ) . '">' . $text . '</a>';
			case 'date':
				return '<time datetime="' . esc_attr( $value ) . '">' . $text . '</time>';
			default:
				return $text;
		}
	}
}
