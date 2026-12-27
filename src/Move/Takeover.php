<?php
/**
 * Puts a new page in the place of the old one it was made from. The address, comments, place in the menu and what search
 * plugins know about the page stay, because it is the same page with new content.
 *
 * The other builder keeps its data on the page. It is only told not to draw it any more, and the undo gives it back.
 *
 * @package Blocklify
 */

namespace Blocklify\Move;

use Blocklify\Builder\Canvas;

defined( 'ABSPATH' ) || exit;

/**
 * Takeover class.
 */
final class Takeover {

	/**
	 * Marks with which builders draw a page instead of its content.
	 */
	const MARKS = array( '_elementor_edit_mode', '_fl_builder_enabled', '_et_pb_use_builder', '_et_pb_use_divi_5', '_wpb_vc_js_status', '_bricks_editor_mode', '_wp_page_template' );

	/**
	 * The old page of a page of the studio, as long as it can be replaced.
	 *
	 * @param array $page
	 * @return \WP_Post|null
	 */
	public static function old( $page ) {
		$post = ! empty( $page['from'] ) ? get_post( $page['from'] ) : null;

		return $post && 'page' === $post->post_type && 'trash' !== $post->post_status ? $post : null;
	}

	/**
	 * Whether the launch takes the place of the old page now.
	 *
	 * @param array $page
	 * @return bool
	 */
	public static function is_next( $page ) {
		return ! empty( $page['from'] ) && (int) $page['post_id'] === (int) $page['from'] && '' === $page['hash'];
	}

	/**
	 * @param int $id
	 * @return array Marks as they are, name => values.
	 */
	public static function marks( $id ) {
		$found = array();

		foreach ( self::MARKS as $key ) {
			$found[ $key ] = get_post_meta( $id, $key, false );
		}

		return $found;
	}

	/**
	 * @param int $id
	 */
	public static function begin( $id ) {
		foreach ( self::MARKS as $key ) {
			if ( '_wp_page_template' === $key ) {
				continue;
			}
			if ( '_bricks_editor_mode' === $key && metadata_exists( 'post', $id, '_bricks_page_content_2' ) ) {
				update_post_meta( $id, $key, 'WordPress' );
			} else {
				delete_post_meta( $id, $key );
			}
		}

		delete_post_meta( $id, '_wp_page_template' );
		Canvas::apply( $id );
	}

	/**
	 * @param int   $id
	 * @param array $marks
	 */
	public static function back( $id, $marks ) {
		foreach ( self::MARKS as $key ) {
			if ( ! isset( $marks[ $key ] ) ) {
				continue;
			}
			delete_post_meta( $id, $key );
			foreach ( (array) $marks[ $key ] as $value ) {
				add_post_meta( $id, $key, wp_slash( $value ) );
			}
		}
	}
}
