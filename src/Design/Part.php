<?php
/**
 * Design of one part of a free layout, or of one box. Like that of a section, it only keeps what was changed.
 *
 * @package Blocklify
 */

namespace Blocklify\Design;

defined( 'ABSPATH' ) || exit;

/**
 * Part class.
 */
final class Part {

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
