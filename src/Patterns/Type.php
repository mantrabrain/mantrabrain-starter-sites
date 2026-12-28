<?php
/**
 * Makes all titles or all texts of a section larger or smaller.
 *
 * This happens after a section is drawn, so that every section takes part, also those of other plugins. The size stands
 * in the attributes of a block and once more in its element; both change together, or the editor would not know the block.
 *
 * @package Mantrio
 */

namespace Mantrio\Patterns;

defined( 'ABSPATH' ) || exit;

/**
 * Type class.
 */
final class Type {

	/**
	 * In front of a size that somebody has set by hand.
	 */
	const KEEP = '{{=}}';

	/**
	 * @param string $html   Blocks.
	 * @param array  $styles
	 * @param array  $design
	 * @return string
	 */
	public static function scale( $html, $styles, $design ) {
		$all    = $styles['title_scale'] / 100;
		$titles = $all * ( isset( $design['titles'] ) ? $design['titles'] : 100 ) / 100;
		$small  = array();
		$texts  = $styles['text_scale'] / 100;

		foreach ( array( 't', 'm' ) as $screen ) {
			if ( isset( $design[ $screen ]['titles'] ) ) {
				$small[ $screen ] = $all * $design[ $screen ]['titles'] / 100;
			}
		}

		if ( $small || 1.0 !== (float) $titles || 1.0 !== (float) $texts ) {
			$html = preg_replace_callback(
				'/<!-- wp:([a-z\/-]+) [^\n]*?"fontSize":"([^"{]+)"[^\n]*-->(?:\n<[^>]+>)?/',
				static function ( $m ) use ( $titles, $texts, $small ) {
					$is_title = in_array( $m[1], array( 'heading', 'post-title' ), true );
					$factor   = $is_title ? $titles : $texts;
					$html     = $m[0];

					// The size of buttons is a choice of its own.
					if ( 'button' !== $m[1] && 1.0 !== (float) $factor ) {
						$new  = self::size( $m[2], $factor );
						$html = str_replace( array( '"fontSize":"' . $m[2] . '"', 'font-size:' . $m[2] ), array( '"fontSize":"' . $new . '"', 'font-size:' . $new ), $html );
					}

					return $is_title && $small ? self::small( $html, $m[2], $small ) : $html;
				},
				$html
			);
		}

		return str_replace( self::KEEP, '', $html );
	}

	/**
	 * Other sizes for a title on a tablet and on a phone, as classes on the block and on its element.
	 *
	 * @param string  $html  The comment of the block and the tag after it.
	 * @param string  $size  As the section has it.
	 * @param float[] $small Screen => factor.
	 * @return string
	 */
	private static function small( $html, $size, $small ) {
		$classes = array();

		foreach ( $small as $screen => $factor ) {
			// What was chosen for this one title counts first. A size for the tablet is the one for the phone, too.
			if ( preg_match( 't' === $screen ? '/mantrio-t-fs-/' : '/mantrio-[tm]-fs-/', $html ) ) {
				continue;
			}

			$new = self::size( $size, $factor );

			if ( preg_match( '/^(?:max\()?(\d+)px\)?$/', $new, $m ) ) {
				$classes[] = "mantrio-$screen-fs-$m[1]";
			} elseif ( preg_match( '/^clamp\((\d+)px,\s*([\d.]+)vw,\s*(\d+)px\)$/', $new, $m ) ) {
				$classes[] = "mantrio-$screen-fs-$m[1]-" . (int) round( $m[2] * 100 ) . "-$m[3]";
			}
		}

		if ( ! $classes ) {
			return $html;
		}

		$classes = implode( ' ', $classes );
		$html    = false === strpos( $html, '"className":"' )
			? preg_replace( '/^(<!-- wp:[a-z\/-]+ \{)/', '$1"className":"' . $classes . '",', $html, 1 )
			: preg_replace( '/"className":"([^"]*)"/', '"className":"$1 ' . $classes . '"', $html, 1 );

		return preg_replace( '/(\n<[^>]*?\sclass="[^"]*)"/', '$1 ' . $classes . '"', $html, 1 );
	}

	/**
	 * Every number of a size times a factor. A title on a phone grows less than one on a computer.
	 *
	 * @param string $size
	 * @param float  $factor
	 * @return string
	 */
	private static function size( $size, $factor ) {
		$n = 0;

		return preg_replace_callback(
			'/(\d+(?:\.\d+)?)(px|vw|rem|em)/',
			static function ( $m ) use ( $factor, $size, &$n ) {
				$soft = 0 === $n++ && 0 === strpos( $size, 'clamp(' ) && $factor > 1 ? 1 + ( $factor - 1 ) * 0.4 : $factor;

				return round( $m[1] * $soft, 'px' === $m[2] ? 0 : 2 ) . $m[2];
			},
			$size
		);
	}
}
