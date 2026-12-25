<?php
/**
 * The photos that come with the plugin, and those of the media library.
 *
 * @package Blocklify
 */

namespace Blocklify\Builder;

use Blocklify\Import\Importer;

defined( 'ABSPATH' ) || exit;

/**
 * Photos class.
 */
final class Photos {

	/**
	 * name => alt, width, height, photographer, page.
	 *
	 * @return array[]
	 */
	public static function all() {
		static $all = null;

		if ( null === $all ) {
			$all = require __DIR__ . '/photos-list.php';
		}

		return $all;
	}

	/**
	 * Address, text and id of a photo.
	 *
	 * @param string|int $photo Name of a photo of the plugin, or id of an image in the media library.
	 * @return array|null url, alt, id.
	 */
	public static function get( $photo ) {
		if ( is_numeric( $photo ) && $photo > 0 ) {
			$image = wp_get_attachment_image_src( (int) $photo, 'large' );

			return $image ? array(
				'id'  => (int) $photo,
				'url' => $image[0],
				'alt' => (string) get_post_meta( (int) $photo, '_wp_attachment_image_alt', true ),
			) : null;
		}

		$all = self::all();

		if ( ! is_string( $photo ) || ! isset( $all[ $photo ] ) ) {
			return null;
		}

		$id = self::attached( $photo );

		if ( $id ) {
			return self::get( $id );
		}

		return array(
			'id'  => 0,
			'url' => plugins_url( 'assets/photos/' . $photo . '.webp', BLOCKLIFY_AI_FILE ),
			'alt' => $all[ $photo ][0],
		);
	}

	/**
	 * The copy of a photo in the media library.
	 *
	 * @param string $name
	 * @return int
	 */
	private static function attached( $name ) {
		static $found = array();

		if ( empty( $found[ $name ] ) || 'attachment' !== get_post_type( $found[ $name ] ) ) {
			$found[ $name ] = Importer::find_image( 'blocklify-ai/' . $name );
		}

		return $found[ $name ];
	}

	/**
	 * Copy a photo of the plugin to the media library, once.
	 *
	 * @param string $name
	 * @return int|\WP_Error
	 */
	public static function attach( $name ) {
		$all = self::all();

		if ( ! isset( $all[ $name ] ) ) {
			return new \WP_Error( 'no_photo', __( 'There is no such photo.', 'blocklify-ai' ) );
		}

		$id = self::attached( $name );

		if ( $id ) {
			return $id;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$temp = wp_tempnam( $name . '.webp' );

		if ( ! $temp || ! copy( BLOCKLIFY_AI_DIR . 'assets/photos/' . $name . '.webp', $temp ) ) {
			return new \WP_Error( 'no_copy', __( 'The photo could not be copied.', 'blocklify-ai' ) );
		}

		$id = media_handle_sideload(
			array(
				'name'     => $name . '.webp',
				'tmp_name' => $temp,
			),
			0,
			null,
			array(
				'post_title'   => $all[ $name ][0],
				/* translators: %s: name of a photographer */
				'post_content' => sprintf( __( 'Photo by %s, CC0, from the WordPress Photo Directory.', 'blocklify-ai' ), $all[ $name ][3] ) . ' ' . $all[ $name ][4],
			)
		);

		if ( is_file( $temp ) ) {
			wp_delete_file( $temp );
		}

		if ( ! is_wp_error( $id ) ) {
			update_post_meta( $id, '_blocklify_ai_url', 'blocklify-ai/' . $name );
			update_post_meta( $id, '_wp_attachment_image_alt', $all[ $name ][0] );
		}

		return $id;
	}

	/**
	 * For the photo picker.
	 *
	 * @return array[]
	 */
	public static function for_screen() {
		$list = array();

		foreach ( self::all() as $name => $photo ) {
			$list[] = array(
				'name' => $name,
				'alt'  => $photo[0],
				'by'   => $photo[3],
				'url'  => plugins_url( 'assets/photos/' . $name . '.webp', BLOCKLIFY_AI_FILE ),
			);
		}

		return $list;
	}
}
