<?php
/**
 * How a section looks beside its content, in words for an app: size of titles, columns, a photo behind it, and what differs on
 * phones. The studio keeps the same values under Design.
 *
 * @package Mantrio
 */

namespace Mantrio\Agent;

use Mantrio\Builder\Photos;
use Mantrio\Design\Section;
use Mantrio\Patterns\Library;

defined( 'ABSPATH' ) || exit;

/**
 * Shape class.
 */
final class Shape {

	/** Words for apps, and the names in the document. */
	const NAMES = array(
		'title_size'       => 'titles',
		'columns'          => 'cols',
		'first_side'       => 'split',
		'other_side'       => 'swap',
		'edge_top'         => 'edge_top',
		'edge_bottom'      => 'edge_bottom',
		'movement'         => 'move',
		'cards_on_pointer' => 'hover',
		'height'           => 'height',
	);
	const SCREENS = array( 'phone' => 'm', 'tablet' => 't' );
	const HIDE    = array( 'phone' => 'mobile', 'tablet' => 'tablet', 'computer' => 'desktop' );

	/**
	 * @return array Schema.
	 */
	public static function schema() {
		$size  = array( 'type' => 'integer', 'minimum' => 60, 'maximum' => 170, 'description' => 'Size of titles in percent, 100 is usual' );
		$align = array( 'type' => 'string', 'enum' => array( 'start', 'center' ) );
		$cols  = array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 6 );
		$small = array( 'type' => 'object', 'properties' => array( 'title_size' => $size, 'align' => $align, 'columns' => $cols ) );
		$phone = $small;

		// An opening that fits a computer is often too high for a phone.
		$phone['properties']['space_top']    = array( 'type' => 'integer', 'minimum' => 0, 'maximum' => 200, 'description' => 'Pixels, about 56 is usual' );
		$phone['properties']['space_bottom'] = array( 'type' => 'integer', 'minimum' => 0, 'maximum' => 200 );
		$phone['properties']['other_order']  = array( 'type' => 'boolean', 'description' => 'Photo and words the other way round' );

		return array(
			'type'        => 'object',
			'description' => 'Fine tuning, only where it helps. What you leave out stays',
			'properties'  => array(
				'title_size'       => $size,
				'align'            => $align,
				'width'            => array( 'type' => 'string', 'enum' => array( 'normal', 'narrow', 'wide' ) ),
				'columns'          => $cols + array( 'description' => 'Boxes next to each other on a computer' ),
				'first_side'       => array( 'type' => 'integer', 'minimum' => 25, 'maximum' => 75, 'description' => 'Two columns: percent of the first one' ),
				'other_side'       => array( 'type' => 'boolean', 'description' => 'Two columns: the photo on the other side' ),
				'photo_behind'     => array( 'type' => 'string', 'description' => 'Photo behind the whole section, from find_photos. "" takes it away. The words need the background dark or brand' ),
				'photo_darkness'   => array( 'type' => 'integer', 'minimum' => 0, 'maximum' => 90, 'description' => 'How strongly the photo behind is covered, so that words can be read, usually 60' ),
				'height'           => array( 'type' => 'string', 'description' => 'At least so high: 80vh or 600px' ),
				'edge_top'         => array( 'type' => 'string', 'enum' => Section::EDGES, 'description' => 'Shaped upper edge. At most one or two on a page' ),
				'edge_bottom'      => array( 'type' => 'string', 'enum' => Section::EDGES ),
				'movement'         => array( 'type' => 'string', 'enum' => Section::MOVES, 'description' => 'How it comes into view' ),
				'cards_on_pointer' => array( 'type' => 'string', 'enum' => Section::HOVERS ),
				'phone'            => $phone,
				'tablet'           => $small,
				'hide_on'          => array( 'type' => 'array', 'items' => array( 'type' => 'string', 'enum' => array_keys( self::HIDE ) ) ),
				'standard'         => array( 'type' => 'boolean', 'description' => 'true: first take back all fine tuning' ),
			),
		);
	}

	/**
	 * @param array $item Section of the document.
	 * @param mixed $wish
	 * @return array Section.
	 */
	public static function apply( $item, $wish ) {
		$section = Library::get( $item['section'] );

		if ( ! is_array( $wish ) || ! $wish || ! $section || isset( $section['frame'] ) ) {
			return $item;
		}

		$design = $item['design'];
		$wish   = self::valid( $wish );

		if ( ! empty( $wish['standard'] ) ) {
			// Its place in an address and the conditions of the owner are no looks.
			$design = array_intersect_key( $design, array_flip( array( 'tone', 'space', 'anchor', 'cls', 'when' ) ) );
		}
		foreach ( self::NAMES as $name => $own ) {
			if ( isset( $wish[ $name ] ) ) {
				$design[ $own ] = $wish[ $name ];
			}
		}
		if ( isset( $wish['align'] ) ) {
			$design['align'] = 'start' === $wish['align'] ? 'left' : 'center';
		}
		if ( isset( $wish['width'] ) ) {
			$design['width'] = $wish['width'];
		}

		foreach ( self::SCREENS as $name => $own ) {
			foreach ( isset( $wish[ $name ] ) && is_array( $wish[ $name ] ) ? $wish[ $name ] : array() as $what => $value ) {
				$to = array( 'title_size' => 'titles', 'align' => 'align', 'columns' => 'cols', 'other_order' => 'flip', 'space_top' => 'top', 'space_bottom' => 'bottom' );
				if ( isset( $to[ $what ] ) ) {
					$design[ $own ][ $to[ $what ] ] = 'align' === $what ? ( 'start' === $value ? 'left' : 'center' ) : $value;
				}
			}
		}

		if ( isset( $wish['hide_on'] ) ) {
			$design['hide'] = array_values( array_intersect_key( self::HIDE, array_flip( $wish['hide_on'] ) ) );
		}

		if ( isset( $wish['photo_behind'] ) && '' === $wish['photo_behind'] ) {
			unset( $design['bg'] );
		} elseif ( isset( $wish['photo_behind'] ) ) {
			$design['bg'] = array( 'kind' => 'photo', 'photo' => $wish['photo_behind'], 'veil' => 60 );
		}
		if ( isset( $wish['photo_darkness'], $design['bg']['kind'] ) && 'photo' === $design['bg']['kind'] ) {
			$design['bg']['veil'] = $wish['photo_darkness'];
		}

		$item['design'] = Library::clean_design( $design, $section );

		return $item;
	}

	/**
	 * Only what fits. In a list of sections the tool itself has not looked at it.
	 *
	 * @param array $wish
	 * @return array
	 */
	private static function valid( $wish ) {
		$known = self::schema()['properties'];
		$valid = array();

		foreach ( array_intersect_key( $wish, $known ) as $name => $value ) {
			if ( ! is_wp_error( rest_validate_value_from_schema( $value, $known[ $name ], $name ) ) ) {
				$valid[ $name ] = rest_sanitize_value_from_schema( $value, $known[ $name ], $name );
			}
		}

		return $valid;
	}

	/**
	 * What could not be taken, in words.
	 *
	 * @param mixed $wish
	 * @return string[]
	 */
	public static function doubts( $wish ) {
		$left = is_array( $wish ) ? array_keys( array_diff_key( $wish, self::valid( $wish ) ) ) : array();
		$left = $left ? array( 'design: not taken, because the value does not fit: ' . implode( ', ', array_map( 'sanitize_key', $left ) ) . '. The values stand in update_section.' ) : array();
		$wish = is_array( $wish ) ? self::valid( $wish ) : array();

		return array_merge( $left, self::no_photo( $wish ) );
	}

	/**
	 * @param array $wish
	 * @return string[]
	 */
	private static function no_photo( $wish ) {
		$photo = isset( $wish['photo_behind'] ) ? (string) $wish['photo_behind'] : '';

		return '' === $photo || isset( Photos::all()[ $photo ] ) || ( is_numeric( $photo ) && wp_attachment_is_image( (int) $photo ) ) ? array() : array( "photo_behind: there is no photo \"$photo\". Look at find_photos." );
	}

	/**
	 * @param array $design
	 * @return array Empty for a section as it was designed.
	 */
	public static function show( $design ) {
		$out = array();

		foreach ( self::NAMES as $name => $own ) {
			if ( isset( $design[ $own ] ) ) {
				$out[ $name ] = $design[ $own ];
			}
		}
		if ( isset( $design['align'] ) ) {
			$out['align'] = 'left' === $design['align'] ? 'start' : 'center';
		}
		if ( isset( $design['width'] ) && 'normal' !== $design['width'] ) {
			$out['width'] = $design['width'];
		}
		if ( isset( $design['bg']['kind'] ) && 'photo' === $design['bg']['kind'] ) {
			$out['photo_behind']   = (string) $design['bg']['photo'];
			$out['photo_darkness'] = isset( $design['bg']['veil'] ) ? $design['bg']['veil'] : 0;
		}

		foreach ( self::SCREENS as $name => $own ) {
			$one = isset( $design[ $own ] ) ? $design[ $own ] : array();
			foreach ( array( 'title_size' => 'titles', 'align' => 'align', 'columns' => 'cols', 'other_order' => 'flip', 'space_top' => 'top', 'space_bottom' => 'bottom' ) as $what => $from ) {
				if ( isset( $one[ $from ] ) ) {
					$out[ $name ][ $what ] = 'align' === $what ? ( 'left' === $one[ $from ] ? 'start' : 'center' ) : $one[ $from ];
				}
			}
		}
		if ( ! empty( $design['hide'] ) ) {
			$out['hide_on'] = array_keys( array_intersect( self::HIDE, $design['hide'] ) );
		}

		return $out;
	}
}
