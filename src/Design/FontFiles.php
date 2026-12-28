<?php
/**
 * Fonts people bring along. They are stored in the uploads of this site, so visitors load nothing from other servers.
 *
 * @package Mantrio
 */

namespace Mantrio\Design;

defined( 'ABSPATH' ) || exit;

/**
 * FontFiles class.
 */
final class FontFiles {

	const OPTION = 'mantrio_fonts';
	const FOLDER = 'mantrio-fonts';
	const LARGE  = 1572864;

	/**
	 * id => name, files.
	 *
	 * @return array[]
	 */
	public static function all() {
		$all = get_option( self::OPTION );

		return is_array( $all ) ? $all : array();
	}

	/**
	 * In the form of Styles::fonts(), with the files as a fourth part.
	 *
	 * @return array[]
	 */
	public static function fonts() {
		$list = array();
		$home = null;

		foreach ( self::all() as $id => $font ) {
			$home  = null === $home ? wp_get_upload_dir()['baseurl'] . '/' . self::FOLDER . '/' : $home;
			$files = array();
			foreach ( $font['files'] as $file ) {
				$files[] = array( 'url' => set_url_scheme( $home . $file['file'] ), 'weight' => $file['weight'] );
			}
			$list[ $id ] = array( $font['name'], $files ? $files[0]['url'] : '', '"Mantrio ' . $font['name'] . '",system-ui,-apple-system,"Segoe UI",Roboto,sans-serif', $files );
		}

		return $list;
	}

	/**
	 * @param array $font Of fonts().
	 * @return string
	 */
	public static function css( $font ) {
		$css = '';

		foreach ( $font[3] as $file ) {
			$css .= '@font-face{font-family:"Mantrio ' . $font[0] . '";src:url("' . esc_url( $file['url'] ) . '") format("woff2");font-weight:' . ( 'all' === $file['weight'] ? '100 900' : (int) $file['weight'] ) . ';font-style:normal;font-display:swap}';
		}

		return $css;
	}

	/**
	 * Keep an uploaded file.
	 *
	 * @param array  $file   Of the request: tmp_name, error, size.
	 * @param string $name   Name of the font.
	 * @param string $weight all, or 100 to 900.
	 * @return string|\WP_Error Id of the font.
	 */
	public static function add( $file, $name, $weight ) {
		if ( ! self::id( $name ) ) {
			return new \WP_Error( 'no_name', __( 'Give the font a name.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		}
		if ( ! is_array( $file ) || ! empty( $file['error'] ) || empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			return new \WP_Error( 'no_file', __( 'The file did not arrive. Maybe it is larger than your server allows.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		}

		$data = filesize( $file['tmp_name'] ) <= self::LARGE ? (string) file_get_contents( $file['tmp_name'] ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions -- A file of this request.

		if ( null === $data ) {
			return new \WP_Error( 'large', __( 'This file is larger than 1.5 MB. Visitors would wait for it on every page. Look for a smaller version of the font.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		}

		return self::keep( $data, $name, $weight );
	}

	/**
	 * Id of a font with this name.
	 *
	 * @param string $name
	 * @return string Empty when it is no name.
	 */
	public static function id( $name ) {
		$name = self::name( $name );
		$slug = sanitize_title( $name );
		// A name in another script has no plain letters for a file name.
		$id = preg_match( '/^[a-z0-9_-]+$/', $slug ) ? str_replace( '_', '-', $slug ) : ( '' === $slug ? '' : substr( md5( $slug ), 0, 10 ) );

		return '' === $id || strlen( $name ) > 60 ? '' : 'own-' . $id;
	}

	/**
	 * @param string $name
	 * @return string
	 */
	private static function name( $name ) {
		return trim( (string) preg_replace( '/[^\p{L}\p{N} _-]+/u', '', sanitize_text_field( $name ) ) );
	}

	/**
	 * Check a font and store it.
	 *
	 * @param string $data   What is in the file.
	 * @param string $name   Name of the font.
	 * @param string $weight all, or 100 to 900.
	 * @return string|\WP_Error Id of the font.
	 */
	public static function keep( $data, $name, $weight ) {
		$id   = self::id( $name );
		$name = self::name( $name );

		if ( ! $id ) {
			return new \WP_Error( 'no_name', __( 'Give the font a name.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		}
		if ( ! self::is_woff2( $data ) ) {
			return new \WP_Error( 'no_font', __( 'This is not a font in the WOFF2 format. Most font shops offer it as "Webfont".', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		}

		$all    = self::all();
		$weight = in_array( (string) $weight, array( '100', '200', '300', '400', '500', '600', '700', '800', '900' ), true ) ? (string) $weight : 'all';

		if ( ! isset( $all[ $id ] ) && count( $all ) >= 20 ) {
			return new \WP_Error( 'many', __( 'There is room for 20 fonts. Remove one first.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		}

		$folder = self::folder();

		if ( ! $folder || ! wp_mkdir_p( $folder ) ) {
			return new \WP_Error( 'no_folder', __( 'The folder for uploads cannot be written.', 'mantrabrain-starter-sites' ), array( 'status' => 500 ) );
		}

		// The name of the file is ours, never that of the upload.
		$target = $id . '-' . $weight . '-' . substr( md5( $data ), 0, 8 ) . '.woff2';

		if ( false === file_put_contents( $folder . $target, $data ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions -- As above, into the uploads.
			return new \WP_Error( 'no_folder', __( 'The folder for uploads cannot be written.', 'mantrabrain-starter-sites' ), array( 'status' => 500 ) );
		}
		chmod( $folder . $target, 0644 ); // phpcs:ignore WordPress.WP.AlternativeFunctions

		$files = isset( $all[ $id ] ) ? $all[ $id ]['files'] : array();
		foreach ( $files as $i => $old ) {
			if ( $old['weight'] === $weight ) {
				if ( $old['file'] !== $target ) {
					wp_delete_file( $folder . $old['file'] );
				}
				unset( $files[ $i ] );
			}
		}
		$files[]    = array( 'file' => $target, 'weight' => $weight );
		$all[ $id ] = array( 'name' => $name, 'files' => array_values( $files ) );
		update_option( self::OPTION, $all, true );

		return $id;
	}

	/**
	 * @param string $id
	 */
	public static function remove( $id ) {
		$all = self::all();

		if ( isset( $all[ $id ] ) ) {
			foreach ( $all[ $id ]['files'] as $file ) {
				wp_delete_file( self::folder() . $file['file'] );
			}
			unset( $all[ $id ] );
			update_option( self::OPTION, $all, true );
		}
	}

	/**
	 * @return string
	 */
	private static function folder() {
		$uploads = wp_get_upload_dir();

		return empty( $uploads['error'] ) ? $uploads['basedir'] . '/' . self::FOLDER . '/' : '';
	}

	/**
	 * The head of the file has to be that of a WOFF2 font, and its own length has to be right.
	 *
	 * @param string $data
	 * @return bool
	 */
	private static function is_woff2( $data ) {
		if ( strlen( $data ) < 100 || 0 !== strpos( $data, 'wOF2' ) ) {
			return false;
		}

		$head = unpack( 'Nflavor/Nlength/ntables', substr( $data, 4, 10 ) );

		return in_array( $head['flavor'], array( 0x00010000, 0x4F54544F ), true ) && strlen( $data ) === $head['length'] && $head['tables'] > 0 && $head['tables'] < 100;
	}
}
