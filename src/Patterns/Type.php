<?php
/**
 * Makes all titles or all texts of a section larger or smaller.
 *
 * This happens after a section is drawn, so that every section takes part, also those of other plugins. The size stands
 * in the attributes of a block and once more in its element; both change together, or the editor would not know the block.
 *
 * @package Blocklify
 */

namespace Blocklify\Patterns;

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
		$titles = $styles['title_scale'] / 100 * ( isset( $design['titles'] ) ? $design['titles'] : 100 ) / 100;
		$texts  = $styles['text_scale'] / 100;

		if ( 1.0 !== (float) $titles || 1.0 !== (float) $texts ) {
			$html = preg_replace_callback(
				'/<!-- wp:([a-z\/-]+) [^\n]*?"fontSize":"([^"{]+)"[^\n]*-->(?:\n<[^>]+>)?/',
				static function ( $m ) use ( $titles, $texts ) {
					$factor = in_array( $m[1], array( 'heading', 'post-title' ), true ) ? $titles : $texts;

					// The size of buttons is a choice of its own.
					if ( 'button' === $m[1] || 1.0 === (float) $factor ) {
						return $m[0];
					}

					$new = self::size( $m[2], $factor );

					return str_replace( array( '"fontSize":"' . $m[2] . '"', 'font-size:' . $m[2] ), array( '"fontSize":"' . $new . '"', 'font-size:' . $new ), $m[0] );
				},
				$html
			);
		}

		return str_replace( self::KEEP, '', $html );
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
