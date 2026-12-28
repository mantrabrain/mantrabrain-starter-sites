<?php
/**
 * Writes native block markup, the way the block editor saves it.
 *
 * @package Mantrio
 */

namespace Mantrio\Patterns;

defined( 'ABSPATH' ) || exit;

/**
 * Blocks class.
 */
final class Blocks {

	/**
	 * How the section that is drawn right now arranges its boxes: gap, cols, split, swap. Empty for the standard. "steps" are
	 * the room and the title of a section on a website with rhythm, see Design\Rhythm; there no row of boxes has a hole.
	 *
	 * @var array
	 */
	public static $rules = array();

	/**
	 * What the last section was made of: grid (boxes next to each other), split (share of the left side of two).
	 *
	 * @var array
	 */
	public static $seen = array();

	/**
	 * A block with its delimiters.
	 *
	 * @param string      $name  Without "core/".
	 * @param array       $attrs
	 * @param string|null $html  Null for blocks that save nothing.
	 * @return string
	 */
	public static function block( $name, $attrs = array(), $html = null ) {
		if ( isset( $attrs['style']['typography']['fontSize'] ) ) {
			$size = $attrs['style']['typography']['fontSize'];
			$attrs['style']['typography']['fontSize'] = self::steady( $size );

			// Some blocks bring HTML that was written by hand.
			$html = null === $html ? null : (string) preg_replace( '/^([^>]*[";]font-size:)' . preg_quote( $size, '/' ) . '(?=[;"])/', '${1}' . self::steady( $size ), $html );
		}

		$attrs = $attrs ? serialize_block_attributes( $attrs ) . ' ' : '';

		if ( null === $html ) {
			return "<!-- wp:$name $attrs/-->\n\n";
		}

		return "<!-- wp:$name $attrs-->\n$html\n<!-- /wp:$name -->\n\n";
	}

	/**
	 * In some themes WordPress makes each size in pixels smaller on phones, so that a text of 17 pixels has only 14 there. Ours
	 * are chosen for phones already, and WordPress leaves a size alone that stands in brackets.
	 *
	 * @param string $size
	 * @return string
	 */
	private static function steady( $size ) {
		return preg_match( '/^[\d.]+px$/', (string) $size ) ? "max($size)" : $size;
	}

	/**
	 * Inline style and classes that belong to the "style" attribute.
	 *
	 * @param array $style
	 * @return array css, classes.
	 */
	private static function style( $style ) {
		$css     = array();
		$classes = array();

		foreach ( array( 'padding', 'margin' ) as $box ) {
			foreach ( isset( $style['spacing'][ $box ] ) ? $style['spacing'][ $box ] : array() as $side => $value ) {
				$css[] = "$box-$side:$value";
			}
		}

		if ( isset( $style['border'] ) ) {
			foreach ( array( 'radius', 'width', 'color', 'style' ) as $prop ) {
				if ( isset( $style['border'][ $prop ] ) ) {
					$css[] = "border-$prop:" . $style['border'][ $prop ];
				}
			}
			foreach ( array( 'top', 'bottom', 'left' ) as $side ) {
				foreach ( isset( $style['border'][ $side ] ) ? $style['border'][ $side ] : array() as $prop => $value ) {
					$css[] = "border-$side-$prop:$value";
				}
			}
			if ( isset( $style['border']['color'] ) ) {
				$classes[] = 'has-border-color';
			}
		}

		if ( isset( $style['color']['text'] ) ) {
			$css[]     = 'color:' . $style['color']['text'];
			$classes[] = 'has-text-color';
		}
		if ( isset( $style['color']['background'] ) ) {
			$css[]     = 'background-color:' . $style['color']['background'];
			$classes[] = 'has-background';
		}
		if ( isset( $style['color']['gradient'] ) ) {
			$css[]     = 'background:' . $style['color']['gradient'];
			$classes[] = 'has-background';
		}
		if ( isset( $style['elements']['link'] ) ) {
			$classes[] = 'has-link-color';
		}
		if ( isset( $style['dimensions']['minHeight'] ) ) {
			$css[] = 'min-height:' . $style['dimensions']['minHeight'];
		}
		if ( isset( $style['shadow'] ) ) {
			$css[] = 'box-shadow:' . $style['shadow'];
		}

		$type = array(
			'fontSize'      => 'font-size',
			'fontStyle'     => 'font-style',
			'fontWeight'    => 'font-weight',
			'letterSpacing' => 'letter-spacing',
			'lineHeight'    => 'line-height',
			'textDecoration' => 'text-decoration',
			'textTransform' => 'text-transform',
		);
		foreach ( $type as $name => $prop ) {
			if ( isset( $style['typography'][ $name ] ) ) {
				$css[] = "$prop:" . ( 'fontSize' === $name ? self::steady( $style['typography'][ $name ] ) : $style['typography'][ $name ] );
			}
		}

		return array( implode( ';', $css ), $classes );
	}

	/**
	 * class="…" style="…".
	 *
	 * @param array  $classes
	 * @param string $css
	 * @return string
	 */
	private static function html_attrs( $classes, $css ) {
		$classes = array_filter( array_unique( $classes ) );

		return ( $classes ? ' class="' . esc_attr( implode( ' ', $classes ) ) . '"' : '' ) . ( $css ? ' style="' . esc_attr( $css ) . '"' : '' );
	}

	/**
	 * Classes for align and className.
	 *
	 * @param array $attrs
	 * @return array
	 */
	private static function common( $attrs ) {
		return array(
			isset( $attrs['align'] ) ? 'align' . $attrs['align'] : '',
			isset( $attrs['className'] ) ? $attrs['className'] : '',
		);
	}

	/**
	 * Text that people or an AI wrote: only simple inline marks may stay.
	 *
	 * @param string $text
	 * @return string
	 */
	public static function text( $text ) {
		$text = wp_kses(
			// WordPress keeps comments, but one of a block would take the page apart.
			preg_replace( '/<!--.*?(?:-->|$)/s', '', (string) $text ),
			array(
				'strong' => array(),
				'em'     => array(),
				'br'     => array(),
				'a'      => array( 'href' => true ),
			)
		);

		return str_replace( array( "\r\n", "\n" ), '<br>', trim( $text ) );
	}

	/**
	 * Shorten a text from text() without leaving half a tag, half a sign or an open link behind.
	 *
	 * @param string $text
	 * @param int    $most
	 * @return string
	 */
	public static function cut( $text, $most ) {
		if ( mb_strlen( $text ) > $most ) {
			$text = (string) preg_replace( '/(<[^>]*|&#?\w{0,8})$/', '', mb_substr( $text, 0, $most ) );
		}

		foreach ( array( 'strong', 'em', 'a' ) as $tag ) {
			if ( preg_match_all( "/<{$tag}[\s>]/", $text ) !== substr_count( $text, "</$tag>" ) ) {
				return wp_kses( $text, array( 'br' => array() ) );
			}
		}

		return $text;
	}

	/**
	 * @param string $inner
	 * @param array  $attrs
	 * @return string
	 */
	public static function group( $inner, $attrs = array() ) {
		$tag                   = isset( $attrs['tagName'] ) ? $attrs['tagName'] : 'div';
		list( $css, $classes ) = self::style( isset( $attrs['style'] ) ? $attrs['style'] : array() );
		$classes               = array_merge( array( 'wp-block-group' ), self::common( $attrs ), $classes );

		if ( ! isset( $attrs['layout'] ) ) {
			$attrs['layout'] = array( 'type' => 'default' );
		}

		$id = self::id( $attrs );

		return self::block( 'group', $attrs, "<$tag" . $id . self::html_attrs( $classes, $css ) . '>' . trim( $inner ) . "</$tag>" );
	}

	/**
	 * The name for links stands in the element, not in the attributes of the block.
	 *
	 * @param array $attrs
	 * @return string
	 */
	private static function id( &$attrs ) {
		$id = isset( $attrs['anchor'] ) ? ' id="' . esc_attr( $attrs['anchor'] ) . '"' : '';
		unset( $attrs['anchor'] );

		return $id;
	}

	/**
	 * A block that is one element with classes and styles.
	 *
	 * @param string   $name
	 * @param string   $tag
	 * @param string   $class   Class of the block.
	 * @param array    $attrs
	 * @param string[] $classes More classes.
	 * @param string   $more    More CSS.
	 * @param string   $html
	 * @return string
	 */
	public static function boxed( $name, $tag, $class, $attrs, $classes, $more, $html ) {
		list( $css, $own ) = self::style( isset( $attrs['style'] ) ? $attrs['style'] : array() );
		$id                = self::id( $attrs );

		return self::block( $name, $attrs, "<$tag" . $id . self::html_attrs( array_merge( array( $class ), self::common( $attrs ), $classes, $own ), $css . ( $css && $more ? ';' : '' ) . $more ) . '>' . $html . "</$tag>" );
	}

	/**
	 * Things next to each other, that wrap when there is no room.
	 *
	 * @param string $inner
	 * @param string $justify left, center, right or space-between.
	 * @param array  $attrs
	 * @return string
	 */
	public static function row( $inner, $justify = 'left', $attrs = array() ) {
		$attrs['layout'] = array(
			'type'           => 'flex',
			'flexWrap'       => isset( $attrs['nowrap'] ) ? 'nowrap' : 'wrap',
			'justifyContent' => $justify,
		);
		if ( isset( $attrs['vertical'] ) ) {
			$attrs['layout']['verticalAlignment'] = $attrs['vertical'];
		}
		unset( $attrs['nowrap'], $attrs['vertical'] );

		return self::group( $inner, $attrs );
	}

	/**
	 * @param string[] $columns Content of each column, or array( content, attributes ).
	 * @param array    $attrs   "vertical" puts the columns in the middle.
	 * @return string
	 */
	public static function columns( $columns, $attrs = array() ) {
		$vertical = isset( $attrs['vertical'] ) ? $attrs['vertical'] : '';
		unset( $attrs['vertical'] );

		if ( $vertical ) {
			$attrs['verticalAlignment'] = $vertical;
		}

		// Without a space of their own, columns stand as far from each other as the theme likes, in some of them not at all.
		if ( ! isset( $attrs['style']['spacing']['blockGap'] ) ) {
			$attrs['style']['spacing']['blockGap'] = array( 'top' => '32px', 'left' => '32px' );
		}

		$inner = '';
		$pair  = array_values( $columns );

		$is_fixed = ! empty( $attrs['fixed'] );
		unset( $attrs['fixed'] );

		if ( ! $is_fixed && 2 === count( $pair ) && isset( $pair[0][1]['width'], $pair[1][1]['width'] ) && is_array( $pair[0] ) && is_array( $pair[1] ) ) {
			self::$seen['split'] = (int) $pair[0][1]['width'];

			$columns = self::pair( $pair );
		}

		foreach ( $columns as $column ) {
			list( $content, $own ) = is_array( $column ) ? $column : array( $column, array() );

			if ( $vertical ) {
				$own['verticalAlignment'] = $vertical;
			}

			list( $css, $classes ) = self::style( isset( $own['style'] ) ? $own['style'] : array() );

			if ( isset( $own['width'] ) ) {
				$css .= ( $css ? ';' : '' ) . 'flex-basis:' . $own['width'];
			}

			$at      = isset( $own['verticalAlignment'] ) ? $own['verticalAlignment'] : '';
			$classes = array_merge( array( 'wp-block-column', $at ? "is-vertically-aligned-$at" : '' ), self::common( $own ), $classes );
			$inner  .= self::block( 'column', $own, '<div' . self::html_attrs( $classes, $css ) . '>' . trim( $content ) . '</div>' );
		}

		list( $css, $classes ) = self::style( isset( $attrs['style'] ) ? $attrs['style'] : array() );
		$classes               = array_merge( array( 'wp-block-columns', $vertical ? "are-vertically-aligned-$vertical" : '', isset( $attrs['isStackedOnMobile'] ) && ! $attrs['isStackedOnMobile'] ? 'is-not-stacked-on-mobile' : '' ), self::common( $attrs ), $classes );

		return self::block( 'columns', $attrs, '<div' . self::html_attrs( $classes, $css ) . '>' . trim( $inner ) . '</div>' );
	}

	/**
	 * Two sides, with the shares and the order somebody chose for this section.
	 *
	 * @param array[] $pair
	 * @return array[]
	 */
	private static function pair( $pair ) {
		if ( isset( self::$rules['split'] ) ) {
			$pair[0][1]['width'] = self::$rules['split'] . '%';
			$pair[1][1]['width'] = ( 100 - self::$rules['split'] ) . '%';
		}

		if ( ! empty( self::$rules['swap'] ) ) {
			$pair = array_reverse( $pair );

			foreach ( $pair as $i => $side ) {
				$room = isset( $side[1]['style']['spacing']['padding'] ) ? $side[1]['style']['spacing']['padding'] : array();
				$new  = array();
				foreach ( $room as $name => $value ) {
					$new[ 'left' === $name ? 'right' : ( 'right' === $name ? 'left' : $name ) ] = $value;
				}
				if ( $new ) {
					$pair[ $i ][1]['style']['spacing']['padding'] = $new;
				}
			}
		}

		return $pair;
	}

	/**
	 * Boxes that flow: as many next to each other as chosen and as there is room for. A native grid, so it also works on
	 * a phone without the plugin.
	 *
	 * @param string[] $items
	 * @param int      $per_row
	 * @param array    $attrs
	 * @return string
	 */
	private static function flow( $items, $per_row, $attrs ) {
		$gap   = isset( self::$rules['gap'] ) ? self::$rules['gap'] : 32;
		// One more than chosen never fits, also not with the narrow gap of themes that do not let blocks set one.
		$least = $per_row < 2 ? 0 : (int) min( floor( ( self::$rules['width'] + 8 ) / ( $per_row + 1 ) ) - 6, floor( ( self::$rules['width'] - ( $per_row - 1 ) * $gap ) / $per_row ) );
		$html  = '';

		foreach ( $items as $item ) {
			$html .= self::group( $item );
		}

		return self::group(
			$html,
			array(
				'className' => 'mantrio-grid mantrio-gap-' . $gap . ( isset( $attrs['vertical'] ) ? ' mantrio-grid-middle' : '' ),
				'style'     => array( 'spacing' => array( 'blockGap' => $gap . 'px' ) ),
				'layout'    => $per_row < 2 ? array( 'type' => 'grid', 'columnCount' => 1 ) : array( 'type' => 'grid', 'minimumColumnWidth' => max( 120, $least ) . 'px' ),
			)
		);
	}

	/**
	 * Boxes in rows of so many.
	 *
	 * @param string[] $items
	 * @param int      $per_row
	 * @param array    $attrs For each row. "as_set" keeps the number somebody has chosen for each row.
	 * @return string
	 */
	public static function grid( $items, $per_row, $attrs = array() ) {
		self::$seen['grid'] = max( $per_row, isset( self::$seen['grid'] ) ? self::$seen['grid'] : 0 );

		if ( isset( self::$rules['cols'] ) ) {
			return self::flow( $items, self::$rules['cols'] ? self::$rules['cols'] : $per_row, $attrs );
		}
		if ( isset( self::$rules['gap'] ) ) {
			$attrs['className']                     = 'mantrio-gap-' . self::$rules['gap'];
			$attrs['style']['spacing']['blockGap'] = array( 'top' => self::$rules['gap'] . 'px', 'left' => self::$rules['gap'] . 'px' );
		}

		$html   = '';
		$rows   = array_chunk( array_values( $items ), $per_row );
		$is_set = ! empty( $attrs['as_set'] );
		unset( $attrs['as_set'] );

		if ( isset( self::$rules['steps'] ) && ! $is_set ) {
			$rows = self::full_rows( array_values( $items ), $per_row );
			// Each of them is full.
			$per_row = 1;
		}

		foreach ( $rows as $i => $row ) {
			while ( count( $row ) < $per_row && count( $rows ) > 1 ) {
				$row[] = '';
			}

			$own = $attrs;

			if ( $i ) {
				$own['style']['spacing']['margin']['top'] = isset( self::$rules['gap'] ) ? self::$rules['gap'] . 'px' : 'var(--mantrio-gap,2em)';
			}

			$html .= self::columns( $row, $own );
		}

		return $html;
	}

	/**
	 * Rows without a hole: seven boxes for rows of three become three, two and two. Photos have their wide row first.
	 *
	 * @param string[] $items
	 * @param int      $per_row
	 * @return array[]
	 */
	private static function full_rows( $items, $per_row ) {
		if ( ! $items ) {
			return array();
		}

		$count = count( $items );
		$many  = max( 1, (int) ceil( $count / max( 1, $per_row ) ) );

		// Rows of two with one left over: three stand together.
		if ( 2 === $per_row && $count > 1 && $count % 2 ) {
			$many--;
		}

		$sizes = array();
		for ( $i = 0; $i < $many; $i++ ) {
			$sizes[] = (int) floor( $count / $many ) + ( $i < $count % $many ? 1 : 0 );
		}
		if ( 0 === strpos( ltrim( $items[0] ), '<!-- wp:image' ) ) {
			$sizes = array_reverse( $sizes );
		}

		$rows = array();
		foreach ( $sizes as $size ) {
			$rows[] = array_splice( $items, 0, $size );
		}

		return $rows;
	}

	/**
	 * Boxes that move sideways, without a script. The rules are in Styles::trust_css().
	 *
	 * @param array  $items HTML, or HTML and a class.
	 * @param string $size  '' for several side by side, "wide", or "one" at a time.
	 * @return string
	 */
	public static function slides( $items, $size = '' ) {
		$least = array( '' => '300px', 'wide' => '420px', 'one' => '600px' );

		return self::group(
			implode(
				'',
				array_map(
					static function ( $item ) {
						list( $html, $class ) = array_pad( (array) $item, 2, '' );

						return self::group( $html, $class ? array( 'className' => $class ) : array() );
					},
					$items
				)
			),
			array(
				'className' => 'mantrio-slide' . ( $size ? ' is-' . $size : '' ),
				'style'     => array( 'spacing' => array( 'blockGap' => '24px' ) ),
				'layout'    => array( 'type' => 'grid', 'minimumColumnWidth' => $least[ $size ] ),
			)
		);
	}

	/**
	 * Boxes of different width, in twelfths. Rows of native columns: without the plugin they keep their places, too.
	 *
	 * @param array[] $boxes   html, span, under (stands below the one before it), half (two in a row on a phone), class.
	 * @param array   $attrs   "vertical" for the columns.
	 * @return string
	 */
	public static function mosaic( $boxes, $attrs = array() ) {
		$gap  = isset( self::$rules['gap'] ) ? self::$rules['gap'] : 24;
		$rows = array();
		$full = 12;

		foreach ( $boxes as $box ) {
			if ( ! empty( $box['under'] ) && $rows ) {
				$row = count( $rows ) - 1;
				$rows[ $row ][ count( $rows[ $row ] ) - 1 ]['html'][] = $box;
				continue;
			}
			if ( $full + $box['span'] > 12 ) {
				$rows[] = array();
				$full   = 0;
			}
			$full                      += $box['span'];
			$rows[ count( $rows ) - 1 ][] = array( 'html' => array( $box ) ) + $box;
		}

		$html = '';

		foreach ( $rows as $i => $row ) {
			$columns = array();
			foreach ( $row as $box ) {
				$class = 'mantrio-span-' . $box['span'] . ( ! empty( $box['half'] ) ? ' mantrio-m-half' : '' );
				$inner = $box['html'][0]['html'];

				if ( count( $box['html'] ) > 1 ) {
					$class .= ' mantrio-stack';
					$inner  = implode(
						'',
						array_map(
							static function ( $part ) {
								// Which screens show it is up to each of them.
								return self::group( $part['html'], empty( $part['class'] ) ? array() : array( 'className' => $part['class'] ) );
							},
							$box['html']
						)
					);
				}
				if ( ! empty( $box['class'] ) ) {
					$class .= count( $box['html'] ) > 1 ? ( false === strpos( $box['class'], 'mantrio-m-first' ) ? '' : ' mantrio-m-first' ) : ' ' . $box['class'];
				}
				$columns[] = array( $inner, array( 'width' => round( $box['span'] / 0.12, 2 ) . '%', 'className' => $class ) );
			}

			$own                                = $attrs + array( 'fixed' => true, 'className' => 'mantrio-mosaic-' . $gap );
			$own['style']['spacing']['blockGap'] = array( 'top' => $gap . 'px', 'left' => $gap . 'px' );
			if ( $i ) {
				$own['style']['spacing']['margin']['top'] = $gap . 'px';
			}
			$html .= self::columns( $columns, $own );
		}

		return $html;
	}

	/**
	 * A small picture in the colour of its text. It is a decoration: without the plugin there is a little room instead.
	 *
	 * @param string $name
	 * @param int    $size
	 * @param string $class
	 * @return string
	 */
	public static function icon( $name, $size, $class = '' ) {
		$class = trim( 'mantrio-pic mantrio-pic-' . $name . ' ' . $class );

		return self::block( 'spacer', array( 'height' => $size . 'px', 'className' => $class ), '<div style="height:' . $size . 'px" aria-hidden="true" class="wp-block-spacer ' . $class . '"></div>' );
	}

	/**
	 * @param string $text
	 * @param int    $level
	 * @param array  $attrs "center" puts the text in the middle.
	 * @return string
	 */
	public static function heading( $text, $level = 2, $attrs = array() ) {
		$text = self::text( $text );

		if ( '' === $text ) {
			return '';
		}

		$center = ! empty( $attrs['center'] ) ? ( 'right' === $attrs['center'] ? 'right' : 'center' ) : '';
		unset( $attrs['center'] );

		if ( $center ) {
			$attrs['textAlign'] = $center;
		}
		if ( 2 !== $level ) {
			$attrs['level'] = $level;
		}

		list( $css, $classes ) = self::style( isset( $attrs['style'] ) ? $attrs['style'] : array() );
		$classes               = array_merge( array( 'wp-block-heading', $center ? 'has-text-align-' . $center : '' ), self::common( $attrs ), $classes );

		return self::block( 'heading', $attrs, "<h$level" . self::html_attrs( $classes, $css ) . ">$text</h$level>" );
	}

	/**
	 * @param string $text
	 * @param array  $attrs "center" puts the text in the middle.
	 * @return string
	 */
	public static function paragraph( $text, $attrs = array() ) {
		$text = self::text( $text );

		if ( '' === $text ) {
			return '';
		}

		$center = ! empty( $attrs['center'] ) ? ( 'right' === $attrs['center'] ? 'right' : 'center' ) : '';
		unset( $attrs['center'] );

		list( $css, $classes ) = self::style( isset( $attrs['style'] ) ? $attrs['style'] : array() );
		$classes               = array_merge( array( $center ? 'has-text-align-' . $center : '', isset( $attrs['className'] ) ? $attrs['className'] : '' ), $classes );

		if ( $center ) {
			$attrs['align'] = $center;
		}

		return self::block( 'paragraph', $attrs, '<p' . self::html_attrs( $classes, $css ) . ">$text</p>" );
	}

	/**
	 * @param string[] $items
	 * @param array    $attrs
	 * @return string
	 */
	public static function items( $items, $attrs = array() ) {
		$html = '';

		foreach ( $items as $item ) {
			$html .= self::block( 'list-item', array(), '<li>' . self::text( $item ) . '</li>' );
		}

		list( $css, $classes ) = self::style( isset( $attrs['style'] ) ? $attrs['style'] : array() );

		return $html ? self::block( 'list', $attrs, '<ul' . self::html_attrs( array_merge( array( 'wp-block-list' ), self::common( $attrs ), $classes ), $css ) . '>' . trim( $html ) . '</ul>' ) : '';
	}

	/**
	 * One button.
	 *
	 * @param string $text
	 * @param string $url
	 * @param array  $style
	 * @return string
	 */
	public static function button( $text, $url, $style ) {
		$text = wp_strip_all_tags( (string) $text );

		if ( '' === trim( $text ) ) {
			return '';
		}

		list( $css, $classes ) = self::style( $style );
		$classes               = array_merge( array( 'wp-block-button__link' ), $classes, array( isset( $style['typography']['fontSize'] ) ? 'has-custom-font-size' : '', 'wp-element-button' ) );
		$url                   = esc_url( $url ? $url : '#' );

		return self::block( 'button', array( 'style' => $style ), '<div class="wp-block-button"><a' . self::html_attrs( $classes, '' ) . " href=\"$url\"" . ( $css ? ' style="' . esc_attr( $css ) . '"' : '' ) . '>' . $text . '</a></div>' );
	}

	/**
	 * @param string $inner Buttons.
	 * @param bool|string $center
	 * @param string $top   Space above.
	 * @param string $class
	 * @return string
	 */
	public static function buttons( $inner, $center = false, $top = '32px', $class = '' ) {
		if ( '' === $inner ) {
			return '';
		}

		$attrs = array( 'style' => array( 'spacing' => array( 'margin' => array( 'top' => $top ) ) ) );

		if ( $center ) {
			$attrs['layout'] = array(
				'type'           => 'flex',
				'justifyContent' => 'right' === $center ? 'right' : 'center',
			);
		}
		if ( $class ) {
			$attrs['className'] = $class;
		}

		return self::block( 'buttons', $attrs, '<div class="wp-block-buttons' . ( $class ? ' ' . esc_attr( $class ) : '' ) . '" style="margin-top:' . esc_attr( $top ) . '">' . trim( $inner ) . '</div>' );
	}

	/**
	 * @param array  $photo  url, alt, id.
	 * @param string $ratio  For example "4/3".
	 * @param string $radius
	 * @param bool   $zoom   WordPress shows it large after a click. Not in the studio, where a click chooses it.
	 * @return string
	 */
	public static function image( $photo, $ratio = '', $radius = 'var(--mantrio-radius,14px)', $zoom = false ) {
		if ( empty( $photo['url'] ) ) {
			return '';
		}

		$attrs = array();
		$css   = array();

		if ( ! empty( $photo['id'] ) ) {
			$attrs['id'] = (int) $photo['id'];
		}
		if ( $ratio ) {
			$attrs['aspectRatio'] = $ratio;
			$attrs['scale']       = 'cover';
		}

		// A photo as wide as the page needs more than the 1024 pixels of "large".
		$size = in_array( $ratio, array( '16/9', '21/9' ), true ) ? 'full' : 'large';

		$attrs['sizeSlug']        = $size;
		$attrs['linkDestination'] = 'none';

		if ( $zoom && ! Library::is_marked() ) {
			$attrs['lightbox'] = array( 'enabled' => true );
		}

		$at = self::at( $photo );

		if ( $at ) {
			$attrs['className'] = $at;
		}
		if ( $radius ) {
			$attrs['style'] = array( 'border' => array( 'radius' => $radius ) );
			$css[]          = "border-radius:$radius";
		}
		if ( $ratio ) {
			$css[] = "aspect-ratio:$ratio";
			$css[] = 'object-fit:cover';
		}

		return self::block(
			'image',
			$attrs,
			'<figure class="wp-block-image size-' . $size . ( $radius ? ' has-custom-border' : '' ) . ( $at ? ' ' . $at : '' ) . '"><img src="' . esc_url( $photo['url'] ) . '" alt="' . esc_attr( $photo['alt'] ) . '"' . ( ! empty( $photo['id'] ) ? ' class="wp-image-' . (int) $photo['id'] . '"' : '' ) . ( $css ? ' style="' . esc_attr( implode( ';', $css ) ) . '"' : '' ) . '/></figure>'
		);
	}

	/**
	 * The class for the point of a photo that stays in view. Classes writes its rule.
	 *
	 * @param array $photo
	 * @return string Empty for the middle.
	 */
	private static function at( $photo ) {
		return empty( $photo['at'] ) ? '' : 'mantrio-at-' . implode( '-', $photo['at'] );
	}

	/**
	 * A small round photo of a person.
	 *
	 * @param array $photo url, alt, id.
	 * @return string
	 */
	public static function face( $photo ) {
		$id    = empty( $photo['id'] ) ? 0 : (int) $photo['id'];
		$at    = self::at( $photo );
		// The smallest copy is cut to a square around the middle already.
		$size  = $at ? 'medium' : 'thumbnail';
		$small = $id ? wp_get_attachment_image_url( $id, $size ) : '';
		// The studio finds the photo by what stands behind its address.
		$url   = $small ? $small . strstr( $photo['url'], '#' ) : $photo['url'];
		$css   = 'border-radius:999px;aspect-ratio:1;object-fit:cover;width:52px';

		return self::block(
			'image',
			array_filter( array( 'id' => $id, 'className' => $at ) ) + array(
				'width'           => '52px',
				'aspectRatio'     => '1',
				'scale'           => 'cover',
				'sizeSlug'        => $size,
				'linkDestination' => 'none',
				'style'           => array( 'border' => array( 'radius' => '999px' ) ),
			),
			'<figure class="wp-block-image size-' . $size . ' is-resized has-custom-border' . ( $at ? ' ' . $at : '' ) . '"><img src="' . esc_url( $url ) . '" alt="' . esc_attr( $photo['alt'] ) . '"' . ( $id ? ' class="wp-image-' . $id . '"' : '' ) . ' style="' . $css . '"/></figure>'
		);
	}

	/**
	 * Photos in the gallery of WordPress.
	 *
	 * @param array[] $photos
	 * @param int     $columns
	 * @param string  $ratio
	 * @param string  $radius
	 * @param bool    $zoom
	 * @return string
	 */
	public static function gallery( $photos, $columns, $ratio, $radius, $zoom = false ) {
		$html = '';
		foreach ( $photos as $photo ) {
			$html .= self::image( $photo, $ratio, $radius, $zoom );
		}

		return $html ? self::block( 'gallery', array( 'columns' => $columns, 'linkTo' => 'none' ), '<figure class="wp-block-gallery has-nested-images columns-' . $columns . ' is-cropped">' . trim( $html ) . '</figure>' ) : '';
	}

	/**
	 * @param array[] $rows  Texts, cell by cell.
	 * @param bool    $heads The first row is the heading.
	 * @param string  $color
	 * @return string
	 */
	public static function table( $rows, $heads, $color ) {
		if ( ! $rows ) {
			return '';
		}

		$width = max( array_map( 'count', $rows ) );
		$draw  = static function ( $rows, $tag ) use ( $width ) {
			$html = '';
			foreach ( $rows as $row ) {
				$html .= '<tr>';
				foreach ( array_pad( $row, $width, '' ) as $cell ) {
					$html .= "<$tag>" . self::text( $cell ) . "</$tag>";
				}
				$html .= '</tr>';
			}

			return $html;
		};
		$head  = $heads && count( $rows ) > 1 ? array_splice( $rows, 0, 1 ) : array();

		list( $css, $classes ) = self::style( array( 'color' => array( 'text' => $color ) ) );

		return self::block(
			'table',
			array( 'hasFixedLayout' => false, 'className' => 'mantrio-cells', 'style' => array( 'color' => array( 'text' => $color ) ) ),
			'<figure class="wp-block-table mantrio-cells"><table' . self::html_attrs( $classes, $css ) . '>' . ( $head ? '<thead>' . $draw( $head, 'th' ) . '</thead>' : '' ) . '<tbody>' . $draw( $rows, 'td' ) . '</tbody></table></figure>'
		);
	}

	/**
	 * Signs of networks, in one colour.
	 *
	 * @param string[] $urls
	 * @param string   $color
	 * @param string   $justify
	 * @return string
	 */
	public static function social( $urls, $color, $justify ) {
		$html = '';
		foreach ( array_filter( $urls ) as $url ) {
			$html .= self::block( 'social-link', array( 'url' => $url, 'service' => \Mantrio\Builder\Frame::service( $url ) ) );
		}

		return $html ? self::block(
			'social-links',
			array( 'customIconColor' => $color, 'iconColorValue' => $color, 'className' => 'is-style-logos-only', 'layout' => array( 'type' => 'flex', 'justifyContent' => $justify ) ),
			'<ul class="wp-block-social-links has-icon-color is-style-logos-only">' . trim( $html ) . '</ul>'
		) : '';
	}

	/**
	 * Content on a photo.
	 *
	 * @param array  $photo
	 * @param string $inner
	 * @param array  $attrs overlay, dim, height, align, width, radius, padding.
	 * @return string
	 */
	public static function cover( $photo, $inner, $attrs ) {
		$own = array( 'url' => esc_url_raw( $photo['url'] ) );

		if ( ! empty( $photo['id'] ) ) {
			$own['id'] = (int) $photo['id'];
		}

		$own['dimRatio']           = $attrs['dim'];
		$own['customOverlayColor'] = $attrs['overlay'];
		$own['isUserOverlayColor'] = true;
		$focus                     = empty( $photo['at'] ) ? '' : $photo['at'][0] . '% ' . $photo['at'][1] . '%';
		if ( $focus ) {
			$own['focalPoint'] = array( 'x' => $photo['at'][0] / 100, 'y' => $photo['at'][1] / 100 );
		}
		$own['minHeight'] = $attrs['height'];
		$own['isDark']    = true;
		$style            = array();

		if ( isset( $attrs['align'] ) ) {
			$own['align'] = $attrs['align'];
		}
		if ( isset( $attrs['className'] ) ) {
			$own['className'] = $attrs['className'];
		}
		if ( isset( $attrs['padding'] ) ) {
			$style['spacing']['padding'] = $attrs['padding'];
		}
		if ( isset( $attrs['radius'] ) ) {
			$style['border']['radius'] = $attrs['radius'];
		}
		if ( $style ) {
			$own['style'] = $style;
		}

		$own['layout'] = array( 'type' => 'constrained' );

		if ( isset( $attrs['width'] ) ) {
			$own['layout']['contentSize'] = $attrs['width'];
		}

		// Dark is the default and is not written down.
		unset( $own['isDark'] );

		list( $css, $classes ) = self::style( $style );
		$classes               = array_merge( array( 'wp-block-cover' ), self::common( $own ), $classes );
		$css                  .= ( $css ? ';' : '' ) . 'min-height:' . $attrs['height'] . 'px';

		return self::block(
			'cover',
			$own,
			'<div' . self::html_attrs( $classes, $css ) . '><img class="wp-block-cover__image-background' . ( ! empty( $photo['id'] ) ? ' wp-image-' . (int) $photo['id'] : '' ) . '" alt="" src="' . esc_url( $photo['url'] ) . '"' . ( $focus ? ' style="object-position:' . $focus . '"' : '' ) . ' data-object-fit="cover"' . ( $focus ? ' data-object-position="' . $focus . '"' : '' ) . '/><span aria-hidden="true" class="wp-block-cover__background has-background-dim-' . $attrs['dim'] . ' has-background-dim" style="background-color:' . esc_attr( $attrs['overlay'] ) . '"></span><div class="wp-block-cover__inner-container">' . trim( $inner ) . '</div></div>'
		);
	}

	/**
	 * A question that opens its answer.
	 *
	 * @param string $question
	 * @param string $inner
	 * @param array  $style
	 * @return string
	 */
	public static function details( $question, $inner, $style ) {
		list( $css, $classes ) = self::style( $style );

		return self::block( 'details', array( 'className' => 'mantrio-opens', 'style' => $style ), '<details' . self::html_attrs( array_merge( array( 'wp-block-details', 'mantrio-opens' ), $classes ), $css ) . '><summary>' . self::text( $question ) . '</summary>' . trim( $inner ) . '</details>' );
	}

	/**
	 * Tabs: details that know each other, so that one closes when another opens.
	 *
	 * @param array[] $tabs Title, blocks.
	 * @param Tone    $t
	 * @return string
	 */
	public static function tabs( $tabs, $t ) {
		$html  = '';
		$type  = \WP_Block_Type_Registry::get_instance()->get_registered( 'core/details' );
		$knows = $type && isset( $type->attributes['name'] );
		$tabs  = array_values(
			array_filter(
				$tabs,
				static function ( $tab ) {
					return '' !== $tab[0];
				}
			)
		);
		// The same name on every drawing, and another one for every set.
		$name  = 'tabs-' . substr( md5( wp_json_encode( $tabs ) ), 0, 6 );
		$style = array(
			'spacing'    => array( 'padding' => array( 'top' => '16px', 'bottom' => '16px' ), 'margin' => array( 'top' => '0', 'bottom' => '0' ) ),
			'border'     => array( 'bottom' => array( 'color' => $t->color( 'line' ), 'width' => '1px', 'style' => 'solid' ) ),
			'color'      => array( 'text' => $t->color( 'heading' ) ),
			'typography' => array( 'fontSize' => '18px', 'fontWeight' => '600' ),
		);
		list( $css, $classes ) = self::style( $style );

		foreach ( $tabs as $i => $tab ) {
			$attrs = ( $i ? array() : array( 'showContent' => true ) ) + array( 'className' => 'mantrio-opens', 'style' => $style );
			$html .= self::block( 'details', $attrs, '<details' . self::html_attrs( array_merge( array( 'wp-block-details', 'mantrio-opens' ), $classes ), $css ) . ( $knows ? ' name="' . $name . '"' : '' ) . ( $i ? '' : ' open' ) . '><summary>' . self::text( $tab[0] ) . '</summary>' . trim( self::group( $tab[1], array( 'style' => array( 'typography' => array( 'fontWeight' => '400' ) ) ) ) ) . '</details>' );
		}

		return $html ? self::group( $html, $knows ? array( 'className' => 'mantrio-tabs mantrio-tabs-' . count( $tabs ) ) : array() ) : '';
	}

	/**
	 * Room between two things.
	 *
	 * @param int $height
	 * @return string
	 */
	public static function space( $height ) {
		$height = (int) $height . 'px';

		return self::block( 'spacer', array( 'height' => $height ), '<div style="height:' . $height . '" aria-hidden="true" class="wp-block-spacer"></div>' );
	}

	/**
	 * A thin line.
	 *
	 * @param string $color
	 * @return string
	 */
	public static function line( $color ) {
		$style = array(
			'color'   => array( 'background' => $color ),
			'spacing' => array( 'margin' => array( 'top' => '22px', 'bottom' => '22px' ) ),
		);

		return self::block( 'separator', array( 'className' => 'is-style-wide', 'style' => $style ), '<hr class="wp-block-separator has-text-color has-alpha-channel-opacity has-background is-style-wide" style="margin-top:22px;margin-bottom:22px;background-color:' . esc_attr( $color ) . ';color:' . esc_attr( $color ) . '"/>' );
	}

	/**
	 * A video: a file, or a page of YouTube, Vimeo and the like, which WordPress turns into a player.
	 *
	 * @param string     $url
	 * @param array|null $still Photo in front of a file.
	 * @return string
	 */
	public static function video( $url, $still = null ) {
		if ( ! $url ) {
			return '';
		}
		if ( preg_match( '/\.(mp3|m4a|ogg|oga|wav|flac|aac|opus)$/i', (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) {
			return self::sound( $url );
		}
		if ( preg_match( '/\.(mp4|webm|ogv|mov|m4v)$/i', (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) {
			return self::block( 'video', array(), '<figure class="wp-block-video"><video controls' . ( empty( $still['url'] ) ? '' : ' poster="' . esc_url( $still['url'] ) . '"' ) . ' src="' . esc_url( $url ) . '"></video></figure>' );
		}

		$host  = preg_replace( '/^(www|m|open|player)\./', '', strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) );
		$known = array( 'youtube.com' => 'youtube', 'youtu.be' => 'youtube', 'vimeo.com' => 'vimeo', 'dailymotion.com' => 'dailymotion', 'spotify.com' => 'spotify', 'soundcloud.com' => 'soundcloud' );
		$name  = isset( $known[ $host ] ) ? $known[ $host ] : '';
		$film  = in_array( $name, array( 'youtube', 'vimeo', 'dailymotion' ), true );
		$attrs = array( 'url' => esc_url_raw( $url ) );
		$class = 'wp-block-embed';

		if ( $name ) {
			$attrs += array( 'type' => $film ? 'video' : 'rich', 'providerNameSlug' => $name, 'responsive' => true );
			$class .= ' is-type-' . $attrs['type'] . " is-provider-$name wp-block-embed-$name";
		}
		if ( $film ) {
			$attrs['className'] = 'wp-embed-aspect-16-9 wp-has-aspect-ratio';
			$class             .= ' ' . $attrs['className'];
		}

		return self::block( 'embed', $attrs, '<figure class="' . $class . '"><div class="wp-block-embed__wrapper">' . "\n" . esc_url( $url ) . "\n" . '</div></figure>' );
	}

	/**
	 * A sound: a file, or a page of Spotify, SoundCloud and the like.
	 *
	 * @param string $url
	 * @return string
	 */
	public static function sound( $url ) {
		if ( $url && preg_match( '/\.(mp3|m4a|ogg|oga|wav|flac|aac|opus)$/i', (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) {
			return self::block( 'audio', array(), '<figure class="wp-block-audio"><audio controls src="' . esc_url( $url ) . '"></audio></figure>' );
		}

		return self::video( $url );
	}

	/**
	 * Two photos on top of each other with a line to pull. Without a script, and without the plugin, they stand side by side.
	 *
	 * @param array[] $pairs  Twice a photo (url, alt, id) and what is written on it.
	 * @param string  $ratio
	 * @param string  $radius
	 * @return string
	 */
	public static function compare( $pairs, $ratio, $radius ) {
		$html = '';

		foreach ( $pairs as $pair ) {
			$photo = self::image( $pair[0], $ratio, $radius );

			if ( ! $photo ) {
				return '';
			}
			$html .= self::group( $photo . ( '' !== $pair[1] ? self::paragraph( $pair[1], array( 'style' => array( 'typography' => array( 'fontSize' => '14px' ) ) ) ) : '' ) );
		}

		return self::row( $html, 'left', array( 'nowrap' => true, 'vertical' => 'top', 'className' => 'mantrio-ba', 'style' => array( 'spacing' => array( 'blockGap' => '14px' ) ) ) );
	}

	/**
	 * A part of another plugin, chosen by its name. Older drafts still hold a shortcode somebody has pasted.
	 *
	 * @param string $part
	 * @return string
	 */
	public static function plugin( $part ) {
		return 0 === strpos( $part, '[' ) ? self::block( 'shortcode', array(), $part ) : self::block( 'mantrio/plugin', array( 'part' => $part ) );
	}

	/**
	 * A part that may have nothing to say, for one visitor or for all. The section is hidden then.
	 *
	 * @param string $part
	 * @return string
	 */
	public static function maybe( $part ) {
		return self::group( self::plugin( $part ), array( 'className' => 'mantrio-maybe' ) );
	}

	/**
	 * Products of WooCommerce, with its own block.
	 *
	 * @param int   $many
	 * @param int   $columns
	 * @param array $query What differs from the newest products.
	 * @return string
	 */
	public static function products( $many, $columns, $query = array() ) {
		$query += array( 'perPage' => (int) $many, 'pages' => 1, 'offset' => 0, 'postType' => 'product', 'order' => 'desc', 'orderBy' => 'date', 'search' => '', 'exclude' => array(), 'inherit' => false, 'taxQuery' => array(), 'isProductCollectionBlock' => true, 'featured' => false, 'woocommerceOnSale' => false, 'woocommerceStockStatus' => array( 'instock', 'outofstock', 'onbackorder' ), 'woocommerceAttributes' => array(), 'woocommerceHandPickedProducts' => array(), 'filterable' => false );
		$inner  = self::block( 'woocommerce/product-image', array( 'imageSizing' => 'thumbnail', 'showSaleBadge' => false ), trim( self::block( 'woocommerce/product-sale-badge', array( 'align' => 'right' ) ) ) )
			. self::block( 'post-title', array( 'level' => 3, 'isLink' => true, 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '14px', 'bottom' => '4px' ) ), 'typography' => array( 'fontSize' => '18px' ) ), '__woocommerceNamespace' => 'woocommerce/product-title' ) )
			. self::block( 'woocommerce/product-price' )
			. self::block( 'woocommerce/product-button' );
		$attrs  = array( 'queryId' => abs( crc32( (string) wp_json_encode( $query ) ) ) % 1000000, 'query' => $query, 'tagName' => 'div', 'displayLayout' => array( 'type' => 'flex', 'columns' => (int) $columns, 'shrinkColumns' => true ), 'dimensions' => array( 'widthType' => 'fill' ), 'queryContextIncludes' => array( 'collection' ) );

		return self::block( 'woocommerce/product-collection', $attrs, '<div class="wp-block-woocommerce-product-collection">' . trim( self::block( 'woocommerce/product-template', array(), trim( $inner ) ) ) . '</div>' );
	}
}
