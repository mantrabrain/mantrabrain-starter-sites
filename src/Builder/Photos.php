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
			return new \WP_Error( 'no_photo', __( 'There is no such photo.', 'mantrabrain-starter-sites' ) );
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
			return new \WP_Error( 'no_copy', __( 'The photo could not be copied.', 'mantrabrain-starter-sites' ) );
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
				'post_content' => sprintf( __( 'Photo by %s, CC0, from the WordPress Photo Directory.', 'mantrabrain-starter-sites' ), $all[ $name ][3] ) . ' ' . $all[ $name ][4],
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
	 * Copy a picture that lies in a theme or beside the media library into the media library, once.
	 *
	 * @param string $url
	 * @param string $alt
	 * @return int 0 when the address does not lead to a picture of this website.
	 */
	public static function from_site( $url, $alt = '' ) {
		static $until = 0;

		$until = $until ? $until : microtime( true ) + 20;
		$path  = '';
		$url   = (string) strtok( $url, '?#' );
		$dirs  = wp_get_upload_dir();

		foreach ( array( get_theme_root_uri() => get_theme_root(), $dirs['baseurl'] => $dirs['basedir'] ) as $address => $folder ) {
			$address = trailingslashit( set_url_scheme( $address, wp_parse_url( $url, PHP_URL_SCHEME ) ) );

			if ( 0 === strpos( $url, $address ) ) {
				$file = realpath( $folder . '/' . rawurldecode( substr( $url, strlen( $address ) ) ) );
				$root = realpath( $folder );
				$path = $file && $root && 0 === strpos( $file, trailingslashit( $root ) ) && is_file( $file ) ? $file : '';
				break;
			}
		}

		if ( '' === $path || ! current_user_can( 'upload_files' ) || ! in_array( wp_get_image_mime( $path ), array( 'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/avif' ), true ) ) {
			return 0;
		}

		$id = Importer::find_image( $url );

		if ( $id || microtime( true ) > $until ) {
			return (int) $id;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$temp = wp_tempnam( basename( $path ) );

		if ( ! $temp || ! copy( $path, $temp ) ) {
			return 0;
		}

		$id = media_handle_sideload( array( 'name' => basename( $path ), 'tmp_name' => $temp ), 0 );

		if ( is_file( $temp ) ) {
			wp_delete_file( $temp );
		}
		if ( is_wp_error( $id ) ) {
			return 0;
		}

		update_post_meta( $id, '_blocklify_ai_url', wp_slash( Importer::url_key( $url ) ) );
		if ( '' !== $alt ) {
			update_post_meta( $id, '_wp_attachment_image_alt', wp_slash( sanitize_text_field( $alt ) ) );
		}

		return (int) $id;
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
