<?php
/**
 * Fine tuning of one section: backgrounds, exact spaces, height, edges, movement, name for links.
 *
 * A document only keeps what differs from the standard. Everything here becomes attributes of native blocks. What blocks
 * cannot say (other values on small screens, shaped edges, movement) becomes a class with a readable name, and Classes
 * writes the few rules those classes need. Without the plugin a page keeps its colours, spaces, photos and heights.
 *
 * @package Mantrio
 */

namespace Mantrio\Design;

use Mantrio\Builder\Photos;
use Mantrio\Patterns\Blocks;

defined( 'ABSPATH' ) || exit;

/**
 * Section class.
 */
final class Section {

	const EDGES = array( 'wave', 'curve', 'hollow', 'slant', 'slope', 'peak' );
	const HOVERS = array( 'lift', 'glow', 'zoom' );
	const MOVES = array( 'none', 'rise', 'fade', 'left', 'right', 'zoom' );

	/**
	 * Numbers and their limits.
	 */
	const NUMBERS = array(
		'top'     => array( 0, 400 ),
		'bottom'  => array( 0, 400 ),
		'max'     => array( 480, 2400 ),
		'corners' => array( 1, 120 ),
		'cols'    => array( 1, 6 ),
		'split'   => array( 25, 75 ),
		'titles'  => array( 60, 170 ),
		'edge'    => array( 16, 200 ),
	);

	/**
	 * What differs from the standard, checked.
	 *
	 * @param array $input
	 * @return array Empty for a section as it was designed.
	 */
	public static function clean( $input ) {
		$clean = self::numbers( $input, array_keys( self::NUMBERS ) );

		foreach ( array(
			'at'          => array( 'top', 'bottom' ),
			'align'       => array( 'left', 'center' ),
			'edge_top'    => self::EDGES,
			'edge_bottom' => self::EDGES,
			'move'        => self::MOVES,
			'hover'       => self::HOVERS,
		) as $name => $values ) {
			if ( isset( $input[ $name ] ) && in_array( $input[ $name ], $values, true ) ) {
				$clean[ $name ] = $input[ $name ];
			}
		}

		foreach ( array( 'inset', 'swap' ) as $name ) {
			if ( ! empty( $input[ $name ] ) ) {
				$clean[ $name ] = true;
			}
		}

		if ( isset( $input['height'] ) && is_string( $input['height'] ) && preg_match( '/^(\d{1,4})(vh|px)$/', $input['height'], $m ) && $m[1] > 0 ) {
			$clean['height'] = min( (int) $m[1], 'vh' === $m[2] ? 100 : 1600 ) . $m[2];
		}

		foreach ( array( 't', 'm' ) as $screen ) {
			if ( isset( $input[ $screen ] ) && is_array( $input[ $screen ] ) ) {
				$own = self::numbers( $input[ $screen ], array( 'top', 'bottom', 'cols', 'titles' ) );
				if ( isset( $input[ $screen ]['align'] ) && in_array( $input[ $screen ]['align'], array( 'left', 'center' ), true ) ) {
					$own['align'] = $input[ $screen ]['align'];
				}
				if ( 'm' === $screen && ! empty( $input[ $screen ]['flip'] ) ) {
					$own['flip'] = true;
				}
				if ( $own ) {
					$clean[ $screen ] = $own;
				}
			}
		}

		$bg = isset( $input['bg'] ) ? self::clean_background( $input['bg'] ) : null;
		if ( $bg ) {
			$clean['bg'] = $bg;
		}

		$anchor = isset( $input['anchor'] ) && is_string( $input['anchor'] ) ? self::anchor( $input['anchor'] ) : '';
		if ( '' !== $anchor ) {
			$clean['anchor'] = $anchor;
		}

		$class = isset( $input['cls'] ) && is_string( $input['cls'] ) ? implode( ' ', array_slice( array_unique( array_filter( array_map( 'sanitize_html_class', preg_split( '/[\s.]+/', $input['cls'] ) ) ) ), 0, 8 ) ) : '';
		if ( '' !== $class ) {
			$clean['cls'] = substr( $class, 0, 200 );
		}

		$when = When::clean( isset( $input['when'] ) ? $input['when'] : null );
		if ( $when ) {
			$clean['when'] = $when;
		}

		return $clean;
	}

	/**
	 * Name of a place on a page, as it stands in an address.
	 *
	 * @param string $text
	 * @return string
	 */
	public static function anchor( $text ) {
		return substr( trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( remove_accents( $text ) ) ), '-' ), 0, 60 );
	}

	/**
	 * @param array    $input
	 * @param string[] $names
	 * @return int[]
	 */
	private static function numbers( $input, $names ) {
		$clean = array();

		foreach ( $names as $name ) {
			if ( isset( $input[ $name ] ) && is_numeric( $input[ $name ] ) ) {
				$clean[ $name ] = (int) max( self::NUMBERS[ $name ][0], min( self::NUMBERS[ $name ][1], $input[ $name ] ) );
			}
		}

		return $clean;
	}

	/**
	 * @param mixed $bg
	 * @return array|null
	 */
	private static function clean_background( $bg ) {
		if ( ! is_array( $bg ) || empty( $bg['kind'] ) ) {
			return null;
		}

		$number = static function ( $name, $default, $min, $max ) use ( $bg ) {
			return isset( $bg[ $name ] ) && is_numeric( $bg[ $name ] ) ? (int) max( $min, min( $max, $bg[ $name ] ) ) : $default;
		};

		switch ( $bg['kind'] ) {
			case 'color':
				$color = Palette::clean_ref( isset( $bg['color'] ) ? $bg['color'] : '' );

				return $color ? array( 'kind' => 'color', 'color' => $color ) : null;

			case 'gradient':
				$from = Palette::clean_ref( isset( $bg['from'] ) ? $bg['from'] : '' );
				$to   = Palette::clean_ref( isset( $bg['to'] ) ? $bg['to'] : '' );

				return $from && $to ? array( 'kind' => 'gradient', 'from' => $from, 'to' => $to, 'angle' => $number( 'angle', 135, 0, 360 ) ) : null;

			case 'photo':
				$photo = isset( $bg['photo'] ) ? $bg['photo'] : '';
				$photo = is_numeric( $photo ) ? absint( $photo ) : ( is_string( $photo ) && isset( Photos::all()[ $photo ] ) ? $photo : '' );
				$clean = array( 'kind' => 'photo', 'photo' => $photo ? $photo : '', 'x' => $number( 'x', 50, 0, 100 ), 'y' => $number( 'y', 50, 0, 100 ) );
				$veil  = $number( 'veil', -1, 0, 90 );

				if ( $veil >= 0 ) {
					$clean['veil'] = (int) round( $veil / 10 ) * 10;
				}

				return $clean;
		}

		return null;
	}

	/**
	 * A space that is exact on a computer and gets smaller with the screen.
	 *
	 * @param int $value
	 * @return string
	 */
	public static function fluid( $value ) {
		return $value <= 24 ? $value . 'px' : 'clamp(' . round( $value * 0.55 ) . 'px,' . round( $value / 12.8, 2 ) . 'vw,' . $value . 'px)';
	}

	/**
	 * How strong the colour over a photo is.
	 *
	 * @param array  $bg
	 * @param string $tone
	 * @return int
	 */
	public static function veil( $bg, $tone ) {
		return isset( $bg['veil'] ) ? $bg['veil'] : ( in_array( $tone, array( 'light', 'soft' ), true ) ? 80 : 60 );
	}

	/**
	 * Whether anything of this design changes the blocks of a section.
	 *
	 * @param array $d
	 * @return bool
	 */
	public static function is_tuned( $d ) {
		return (bool) array_diff_key( $d, array_flip( array( 'tone', 'space', 'width', 'hide', 'cols', 'split', 'swap', 'titles' ) ) );
	}

	/**
	 * Classes of a section.
	 *
	 * @param array $d
	 * @return string
	 */
	private static function classes( $d ) {
		$classes = array();

		foreach ( array( 'top', 'bottom' ) as $side ) {
			if ( isset( $d[ 'edge_' . $side ] ) ) {
				$classes[] = 'mantrio-edge-' . $side . '-' . $d[ 'edge_' . $side ];
			}
		}
		if ( $classes ) {
			$classes[] = 'mantrio-edge-' . ( isset( $d['edge'] ) ? $d['edge'] : 64 );
		}
		foreach ( array( 't', 'm' ) as $screen ) {
			// The size of titles depends on each title, so Type puts it on them.
			foreach ( array( 'top' => 'pt', 'bottom' => 'pb', 'cols' => 'cols', 'align' => 'tx' ) as $name => $short ) {
				if ( isset( $d[ $screen ][ $name ] ) ) {
					$classes[] = "mantrio-$screen-$short-" . $d[ $screen ][ $name ];
				}
			}
		}
		if ( isset( $d['m']['flip'] ) ) {
			$classes[] = 'mantrio-m-flip';
		}
		if ( isset( $d['move'] ) ) {
			$classes[] = 'mantrio-move-' . $d['move'];
		}
		if ( isset( $d['hover'] ) ) {
			$classes[] = 'mantrio-hover-' . $d['hover'];
		}
		if ( isset( $d['cls'] ) ) {
			$classes[] = $d['cls'];
		}
		if ( isset( $d['when'] ) ) {
			$classes = array_merge( $classes, When::classes( $d['when'] ) );
		}
		if ( isset( $d['needs'] ) ) {
			$classes = array_merge( $classes, array_map( array( Needs::class, 'name' ), $d['needs'] ) );
		}

		return implode( ' ', $classes );
	}

	/**
	 * Put the fine tuning on a section.
	 *
	 * @param string $inner Blocks in the section.
	 * @param array  $attrs Attributes of its group.
	 * @param array  $d     Design.
	 * @param array  $paint What Palette made of the background: gradient, photo, veil, light.
	 * @return string
	 */
	public static function wrap( $inner, $attrs, $d, $paint = array() ) {
		$class = self::classes( $d );
		$style = isset( $attrs['style'] ) ? $attrs['style'] : array();

		if ( $class ) {
			$attrs['className'] = trim( ( isset( $attrs['className'] ) ? $attrs['className'] : '' ) . ' ' . $class );
		}
		if ( isset( $d['anchor'] ) ) {
			$attrs['anchor'] = $d['anchor'];
		}
		foreach ( array( 'top', 'bottom' ) as $side ) {
			if ( isset( $d[ $side ] ) ) {
				$style['spacing']['padding'][ $side ] = self::fluid( $d[ $side ] );
			}
		}
		if ( isset( $d['corners'] ) ) {
			$style['border']['radius'] = $d['corners'] . 'px';
		}
		if ( isset( $d['inset'] ) ) {
			$room                       = 'clamp(10px,2vw,24px)';
			$style['spacing']['margin'] = array( 'top' => $room, 'bottom' => $room, 'left' => $room, 'right' => $room );
		}
		if ( isset( $d['align'] ) ) {
			$inner = self::align( $inner, $d['align'] );
		}

		if ( ! empty( $paint['photo'] ) ) {
			unset( $style['color'] );
			$attrs['style'] = $style;

			return self::cover( $paint['photo'], $inner, $attrs, $d, $paint );
		}

		if ( ! empty( $paint['gradient'] ) ) {
			$style['color'] = array( 'gradient' => $paint['gradient'] );
		}

		if ( isset( $d['height'] ) ) {
			// The group fills the height and puts its one child at the top, in the middle or at the bottom.
			$inner                            = Blocks::group( $inner, array( 'layout' => $attrs['layout'] ) );
			$style['dimensions']['minHeight'] = $d['height'];
			$attrs['layout']                  = array(
				'type'              => 'flex',
				'orientation'       => 'vertical',
				'justifyContent'    => 'stretch',
				'verticalAlignment' => isset( $d['at'] ) ? $d['at'] : 'center',
				'flexWrap'          => 'nowrap',
			);
		}

		$attrs['style'] = $style;

		return Blocks::group( $inner, $attrs );
	}

	/**
	 * Move the text groups of a section to the left or to the middle, too. Their texts have the attribute already.
	 *
	 * @param string $html
	 * @param string $align
	 * @return string
	 */
	private static function align( $html, $align ) {
		return 'center' === $align
			? preg_replace( '/("layout":\{"type":"constrained","contentSize":"[^"]+"),"justifyContent":"left"\}/', '$1}', $html )
			: preg_replace( '/("layout":\{"type":"constrained","contentSize":"[^"]+")\}/', '$1,"justifyContent":"left"}', $html );
	}

	/**
	 * A section on a photo, as the block editor saves a cover.
	 *
	 * @param array  $photo url, id.
	 * @param string $inner
	 * @param array  $attrs className, align, anchor, style, layout, metadata, minHeight.
	 * @param array  $d
	 * @param array  $paint
	 * @return string
	 */
	public static function cover( $photo, $inner, $attrs, $d, $paint ) {
		$bg      = isset( $d['bg'] ) ? $d['bg'] : array();
		$height  = isset( $d['height'] ) ? $d['height'] : ( isset( $attrs['minHeight'] ) ? $attrs['minHeight'] . 'px' : '1px' );
		$veil    = $paint['veil'];
		// What was chosen beside the photo itself counts first.
		$x       = isset( $photo['at'] ) ? $photo['at'][0] : ( isset( $bg['x'] ) ? $bg['x'] : 50 );
		$y       = isset( $photo['at'] ) ? $photo['at'][1] : ( isset( $bg['y'] ) ? $bg['y'] : 50 );
		$classes = array();
		$tag     = isset( $attrs['tagName'] ) ? $attrs['tagName'] : 'section';
		$own     = array( 'url' => esc_url_raw( $photo['url'] ) );
		$focus   = '';

		if ( ! empty( $photo['id'] ) ) {
			$own['id'] = (int) $photo['id'];
		}

		$own['dimRatio']           = $veil;
		$own['customOverlayColor'] = $paint['overlay'];
		$own['isUserOverlayColor'] = true;

		if ( 50 !== $x || 50 !== $y ) {
			$own['focalPoint'] = array( 'x' => $x / 100, 'y' => $y / 100 );
			$focus             = "$x% $y%";
		}

		$own['minHeight'] = (int) $height;
		if ( 'vh' === substr( $height, -2 ) ) {
			$own['minHeightUnit'] = 'vh';
		}
		if ( isset( $d['at'] ) ) {
			$own['contentPosition'] = $d['at'] . ' center';
			$classes[]              = 'has-custom-content-position is-position-' . $d['at'] . '-center';
		}
		if ( ! empty( $paint['light'] ) ) {
			$own['isDark'] = false;
			$classes[]     = 'is-light';
		}

		if ( 'div' !== $tag ) {
			$own['tagName'] = $tag;
		}
		foreach ( array( 'align', 'className', 'anchor', 'style', 'layout', 'metadata' ) as $name ) {
			if ( isset( $attrs[ $name ] ) ) {
				$own[ $name ] = $attrs[ $name ];
			}
		}

		$alpha = '<span aria-hidden="true" class="wp-block-cover__background ' . ( 50 === $veil ? '' : 'has-background-dim-' . $veil . ' ' ) . 'has-background-dim" style="background-color:' . esc_attr( $paint['overlay'] ) . '"></span>';
		$image = '<img class="wp-block-cover__image-background' . ( ! empty( $photo['id'] ) ? ' wp-image-' . (int) $photo['id'] : '' ) . '" alt="" src="' . esc_url( $photo['url'] ) . '"' . ( $focus ? ' style="object-position:' . $focus . '"' : '' ) . ' data-object-fit="cover"' . ( $focus ? ' data-object-position="' . $focus . '"' : '' ) . '/>';

		return Blocks::boxed( 'cover', $tag, 'wp-block-cover', $own, $classes, 'min-height:' . $height, $image . $alpha . '<div class="wp-block-cover__inner-container">' . trim( $inner ) . '</div>' );
	}

	/**
	 * A section that always stands on a photo of its content. It stays as it is until somebody tunes it.
	 *
	 * @param \Mantrio\Patterns\Tone $t
	 * @param array                    $photo
	 * @param string                   $inner
	 * @param array                    $attrs As for Blocks::cover().
	 * @return string
	 */
	public static function on_photo( $t, $photo, $inner, $attrs ) {
		$d = $t->design;

		if ( ! self::is_tuned( $d ) ) {
			return Blocks::cover( $photo, $inner, $attrs );
		}

		$layout = array( 'type' => 'constrained', 'contentSize' => isset( $d['max'] ) ? $d['max'] . 'px' : $attrs['width'] );

		if ( isset( $d['align'] ) && 'left' === $d['align'] ) {
			// The words start where the content of the other sections starts.
			$inner  = Blocks::group( $inner, array( 'layout' => $layout + array( 'justifyContent' => 'left' ) ) );
			$layout = array( 'type' => 'constrained', 'contentSize' => $t->width() );
			unset( $d['align'] );
		}

		$own = array(
			'align'     => 'full',
			'className' => $attrs['className'],
			'style'     => array( 'spacing' => array( 'padding' => $attrs['padding'] ) ),
			'layout'    => $layout,
		);

		$veil  = self::veil( isset( $d['bg'] ) ? $d['bg'] : array(), $t->name );
		$paint = array( 'photo' => $photo, 'veil' => isset( $d['bg']['veil'] ) ? $veil : $attrs['dim'], 'overlay' => $attrs['overlay'], 'light' => in_array( $t->name, array( 'light', 'soft' ), true ) );

		$own['minHeight'] = $attrs['height'];

		return self::wrap( $inner, $own, $d, $paint );
	}
}
