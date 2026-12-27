<?php
/**
 * Design of one part of a free layout, or of one box. Like that of a section, it only keeps what was changed.
 *
 * @package Blocklify
 */

namespace Blocklify\Design;

use Blocklify\Builder\Photos;

defined( 'ABSPATH' ) || exit;

/**
 * Part class.
 */
final class Part {

	/**
	 * Numbers of a box and their limits.
	 */
	const BOX = array(
		'span'  => array( 2, 12 ),
		'pad'   => array( 0, 120 ),
		'round' => array( 0, 120 ),
		'high'  => array( 60, 1000 ),
		'veil'  => array( 0, 90 ),
		'x'     => array( 0, 100 ),
		'y'     => array( 0, 100 ),
	);

	/**
	 * What belongs to a look with a name, see Styles::clean_boxes(). The rest is the place of one box.
	 */
	const NAMED = array(
		'ground' => 1,
		'line'   => 1,
		'shade'  => 1,
		'pad'    => 1,
		'round'  => 1,
	);

	const CHOICES = array(
		'line'  => array( 'none', 'thin', 'thick' ),
		'shade' => array( 'none', 'soft', 'strong' ),
		'at'    => array( 'top', 'middle', 'bottom' ),
	);

	/**
	 * @param mixed $input
	 * @return array
	 */
	public static function clean( $input ) {
		$input = is_array( $input ) ? $input : array();
		$clean = self::values( $input );

		if ( isset( $input['below'] ) && is_numeric( $input['below'] ) ) {
			$clean['below'] = (int) max( 0, min( 160, $input['below'] ) );
		}

		// Colours of the section by name, or any other colour.
		if ( isset( $input['color'] ) ) {
			$color = in_array( $input['color'], array( 'heading', 'text', 'accent' ), true ) ? $input['color'] : Palette::clean_ref( $input['color'] );
			if ( $color ) {
				$clean['color'] = $color;
			}
		}

		// Only boxes have one.
		if ( isset( $input['ground'] ) ) {
			$ground = in_array( $input['ground'], array( 'light', 'soft', 'dark', 'brand' ), true ) ? $input['ground'] : Palette::clean_ref( $input['ground'] );
			if ( $ground ) {
				$clean['ground'] = $ground;
			}
		}

		// How wide a box is, in twelfths of the row, and how it looks.
		foreach ( self::BOX as $name => $limits ) {
			if ( isset( $input[ $name ] ) && is_numeric( $input[ $name ] ) ) {
				$clean[ $name ] = (int) max( $limits[0], min( $limits[1], $input[ $name ] ) );
			}
		}
		foreach ( self::CHOICES as $name => $values ) {
			if ( isset( $input[ $name ] ) && in_array( $input[ $name ], $values, true ) ) {
				$clean[ $name ] = $input[ $name ];
			}
		}
		if ( isset( $input['hide'] ) && is_array( $input['hide'] ) ) {
			$hide = array_values( array_intersect( array( 'mobile', 'tablet', 'desktop' ), $input['hide'] ) );
			if ( $hide ) {
				$clean['hide'] = $hide;
			}
		}
		foreach ( array( 'under', 'half', 'whole', 'beside', 'first' ) as $name ) {
			if ( ! empty( $input[ $name ] ) ) {
				$clean[ $name ] = true;
			}
		}
		if ( ! empty( $input['photo'] ) && ( is_numeric( $input['photo'] ) || is_string( $input['photo'] ) && isset( Photos::all()[ $input['photo'] ] ) ) ) {
			$clean['photo'] = is_numeric( $input['photo'] ) ? absint( $input['photo'] ) : $input['photo'];
		}

		if ( isset( $input['as'] ) && is_string( $input['as'] ) && preg_match( '/^b\d{1,2}$/', $input['as'] ) ) {
			$clean['as'] = $input['as'];
		}

		foreach ( array( 't', 'm' ) as $screen ) {
			$own = isset( $input[ $screen ] ) && is_array( $input[ $screen ] ) ? self::values( $input[ $screen ] ) : array();
			if ( $own ) {
				$clean[ $screen ] = $own;
			}
		}

		return $clean;
	}

	/**
	 * What can be different on each screen.
	 *
	 * @param array $input
	 * @return array
	 */
	private static function values( $input ) {
		$clean = array();

		if ( isset( $input['size'] ) && is_numeric( $input['size'] ) ) {
			$clean['size'] = (int) max( 11, min( 200, $input['size'] ) );
		}
		if ( isset( $input['align'] ) && in_array( $input['align'], array( 'left', 'center', 'right' ), true ) ) {
			$clean['align'] = $input['align'];
		}
		if ( isset( $input['width'] ) && is_numeric( $input['width'] ) ) {
			$clean['width'] = (int) max( 10, min( 100, $input['width'] ) );
		}

		return $clean;
	}
}
