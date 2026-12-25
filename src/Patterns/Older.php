<?php
/**
 * Two blocks were saved in another way before WordPress 6.8. Newer versions read both; older ones would call our blocks
 * damaged. So a page gets the form that the WordPress of this site writes itself.
 *
 * @package Blocklify
 */

namespace Blocklify\Patterns;

defined( 'ABSPATH' ) || exit;

/**
 * Older class.
 */
final class Older {

	/**
	 * @param string $html Blocks.
	 * @return string
	 */
	public static function adapt( $html ) {
		return version_compare( get_bloginfo( 'version' ), '6.8-alpha', '<' ) ? self::rewrite( $html ) : $html;
	}

	/**
	 * @param string $html
	 * @return string
	 */
	public static function rewrite( $html ) {
		// The letters of a button belonged to the box around the link.
		$html = preg_replace_callback(
			'~<div class="(wp-block-button(?: [^"]*)?)"><a class="([^"]*)"([^>]*?) style="([^"]*)"~',
			static function ( $m ) {
				$box  = array();
				$link = array();

				foreach ( explode( ';', $m[4] ) as $rule ) {
					if ( preg_match( '~^(font-|letter-spacing|line-height|text-)~', $rule ) ) {
						$box[] = $rule;
					} else {
						$link[] = $rule;
					}
				}

				$is_big = false !== strpos( ' ' . $m[2] . ' ', ' has-custom-font-size ' );

				return '<div class="' . $m[1] . ( $is_big ? ' has-custom-font-size' : '' ) . '"' . ( $box ? ' style="' . implode( ';', $box ) . '"' : '' ) . '>'
					. '<a class="' . trim( str_replace( ' has-custom-font-size ', ' ', ' ' . $m[2] . ' ' ) ) . '"' . $m[3] . ( $link ? ' style="' . implode( ';', $link ) . '"' : '' );
			},
			$html
		);

		// The colour over a photo stood before the photo.
		return preg_replace( '~(<img class="wp-block-cover__image-background[^>]*>)(<span aria-hidden="true" class="wp-block-cover__background[^>]*></span>)~', '$2$1', $html );
	}
}
