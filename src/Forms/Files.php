<?php
/**
 * Files people send with a form.
 *
 * They are nobody's business but the owner's, and nobody knows what is in them. So a file never gets an address: it is
 * encrypted, has a random name without its ending, and only somebody who may read messages can download it. It never goes
 * to the media library, and it is deleted together with its message.
 *
 * @package Blocklify
 */

namespace Blocklify\Forms;

defined( 'ABSPATH' ) || exit;

/**
 * Files class.
 */
final class Files {

	const KEY    = 'blocklify_ai_files_key';
	const CIPHER = 'aes-256-gcm';

	/**
	 * What may be sent. Nothing a browser or a server would run.
	 *
	 * @return string[]
	 */
	public static function types() {
		return array(
			'pdf'  => 'application/pdf',
			'jpg'  => 'image/jpeg',
			'jpeg' => 'image/jpeg',
			'png'  => 'image/png',
			'webp' => 'image/webp',
			'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
			'odt'  => 'application/vnd.oasis.opendocument.text',
			'txt'  => 'text/plain',
		);
	}

	/**
	 * Whether this server can check and encrypt files. Otherwise forms do not offer the question.
	 *
	 * @return bool
	 */
	public static function works() {
		static $works = null;

		if ( null === $works ) {
			$works = function_exists( 'openssl_encrypt' ) && function_exists( 'finfo_open' ) && in_array( self::CIPHER, openssl_get_cipher_methods(), true );
		}

		return $works;
	}

	/**
	 * Largest file.
	 *
	 * @return int Bytes.
	 */
	public static function most() {
		/**
		 * Filters the largest size of one file in a form.
		 *
		 * @param int $bytes 5 MB.
		 */
		return (int) min( wp_max_upload_size(), (int) apply_filters( 'blocklify_ai_form_file_size', 5 * MB_IN_BYTES ) );
	}

	/**
	 * Check a file that was sent.
	 *
	 * @param array|null $file Entry of $_FILES.
	 * @param bool       $need
	 * @return array Entry with name, temp, size (or null), and what is wrong.
	 */
	public static function check( $file, $need ) {
		$code = is_array( $file ) && isset( $file['error'] ) && is_int( $file['error'] ) ? $file['error'] : UPLOAD_ERR_NO_FILE;

		if ( UPLOAD_ERR_NO_FILE === $code ) {
			return array( null, $need ? __( 'Choose a file.', 'mantrabrain-starter-sites' ) : '' );
		}

		/* translators: %s: size, for example 5 MB */
		$large = sprintf( __( 'This file is too large. The most is %s.', 'mantrabrain-starter-sites' ), size_format( self::most() ) );

		if ( in_array( $code, array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) ) {
			return array( null, $large );
		}

		if ( UPLOAD_ERR_OK !== $code || ! is_string( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			return array( null, __( 'The file did not arrive. Please try again.', 'mantrabrain-starter-sites' ) );
		}

		$size = (int) filesize( $file['tmp_name'] );

		if ( $size > self::most() ) {
			return array( null, $large );
		}

		$name = sanitize_file_name( wp_basename( (string) $file['name'] ) );
		$type = wp_check_filetype( $name, self::types() );

		if ( ! $size || ! $type['ext'] || ! self::is_really( $file['tmp_name'], $type['ext'] ) ) {
			return array( null, __( 'This kind of file is not possible here. Send a PDF, a photo (JPG, PNG, WebP), a Word or OpenDocument file, or a text.', 'mantrabrain-starter-sites' ) );
		}

		return array( array( 'name' => mb_substr( $name, -120 ), 'temp' => $file['tmp_name'], 'size' => $size ), '' );
	}

	/**
	 * Whether the content is what the ending says.
	 *
	 * @param string $path
	 * @param string $ext
	 * @return bool
	 */
	private static function is_really( $path, $ext ) {
		$info = finfo_open( FILEINFO_MIME_TYPE );
		$mime = $info ? (string) finfo_file( $info, $path ) : '';
		$type = self::types()[ $ext ];

		if ( in_array( $ext, array( 'docx', 'odt' ), true ) ) {
			// Some versions of the library only see the archive.
			return $mime === $type || 'application/zip' === $mime || 'application/octet-stream' === $mime && 'PK' === file_get_contents( $path, false, null, 0, 2 ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}

		return $mime === $type;
	}

	/**
	 * The folder. Its name cannot be guessed, and it is closed as well as a web server allows.
	 *
	 * @return string Empty when it cannot be made.
	 */
	private static function folder() {
		$secret = self::secret();
		$up     = wp_upload_dir( null, false );
		$path   = trailingslashit( $up['basedir'] ) . 'blocklify-messages-' . substr( hash( 'sha256', 'folder' . $secret ), 0, 24 );

		if ( ! $secret || ! empty( $up['error'] ) ) {
			return '';
		}

		if ( ! is_dir( $path ) ) {
			if ( ! wp_mkdir_p( $path ) ) {
				return '';
			}
			// phpcs:disable WordPress.WP.AlternativeFunctions -- Three small files of our own.
			file_put_contents( $path . '/.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n" );
			file_put_contents( $path . '/web.config', '<?xml version="1.0"?><configuration><system.webServer><authorization><deny users="*" /></authorization></system.webServer></configuration>' );
			file_put_contents( $path . '/index.php', "<?php\n// Silence is golden.\n" );
			// phpcs:enable
		}

		return $path;
	}

	/**
	 * Key of this site, made once. It is in the database, so the folder alone is worth nothing.
	 *
	 * @return string 32 bytes.
	 */
	private static function secret() {
		$key = get_option( self::KEY );

		if ( false === $key ) {
			// Of two files that are the first at one moment, both use the key that came first.
			add_option( self::KEY, bin2hex( random_bytes( 32 ) ), '', false );
			wp_cache_delete( self::KEY, 'options' );
			$key = get_option( self::KEY );
		}
		if ( ! is_string( $key ) || ! preg_match( '/^[0-9a-f]{64}$/', $key ) ) {
			// A damaged one opens nothing any more, but new files need one that works.
			$key = bin2hex( random_bytes( 32 ) );
			update_option( self::KEY, $key, false );
		}

		return (string) hex2bin( $key );
	}

	/**
	 * Whether the files of all messages together take as much room as they may.
	 *
	 * @return bool
	 */
	public static function is_full() {
		$folder = self::folder();
		$size   = 0;

		foreach ( $folder ? (array) glob( $folder . '/*.bin' ) : array() as $file ) {
			$size += (int) filesize( $file );
		}

		/**
		 * Filters how many megabytes the files of all messages may take together.
		 *
		 * @param int $most
		 */
		return $size > MB_IN_BYTES * max( 1, (int) apply_filters( 'blocklify_ai_form_files_mb', 2048 ) );
	}

	/**
	 * Keep a file that was checked.
	 *
	 * @param array $file From check().
	 * @return array|null name, size, file.
	 */
	public static function keep( $file ) {
		$folder = self::folder();
		$plain  = $folder ? file_get_contents( $file['temp'] ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions
		$tag    = '';

		if ( false === $plain ) {
			return null;
		}

		$iv    = random_bytes( 12 );
		$safe  = openssl_encrypt( $plain, self::CIPHER, self::secret(), OPENSSL_RAW_DATA, $iv, $tag );
		$name  = bin2hex( random_bytes( 20 ) );
		$bytes = false === $safe ? 0 : file_put_contents( $folder . '/' . $name . '.bin', $iv . $tag . $safe ); // phpcs:ignore WordPress.WP.AlternativeFunctions

		if ( ! $bytes || strlen( $safe ) + 28 !== $bytes ) {
			self::remove( array( 'file' => $name ) );

			return null;
		}

		return array( 'name' => $file['name'], 'size' => $file['size'], 'file' => $name );
	}

	/**
	 * @param array $kept
	 * @return string Empty when there is no such file.
	 */
	private static function path( $kept ) {
		$name = isset( $kept['file'] ) ? (string) $kept['file'] : '';

		return preg_match( '/^[a-f0-9]{40}$/', $name ) && self::folder() ? self::folder() . '/' . $name . '.bin' : '';
	}

	/**
	 * @param array $kept
	 */
	public static function remove( $kept ) {
		$path = self::path( $kept );

		if ( $path && is_file( $path ) ) {
			wp_delete_file( $path );
		}
	}

	/**
	 * Hand a file to the browser as a download, never to look at.
	 *
	 * @param array $kept
	 */
	public static function send( $kept ) {
		$path  = self::path( $kept );
		$raw   = $path && is_file( $path ) ? file_get_contents( $path ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions
		$plain = strlen( (string) $raw ) > 28 ? openssl_decrypt( substr( $raw, 28 ), self::CIPHER, self::secret(), OPENSSL_RAW_DATA, substr( $raw, 0, 12 ), substr( $raw, 12, 16 ) ) : false;

		if ( false === $plain ) {
			wp_die( esc_html__( 'This file is not here any more.', 'mantrabrain-starter-sites' ), '', array( 'response' => 404, 'back_link' => true ) );
		}

		while ( ob_get_level() ) {
			ob_end_clean();
		}

		nocache_headers();
		header( 'Content-Type: application/octet-stream' );
		header( 'X-Content-Type-Options: nosniff' );
		header( "Content-Security-Policy: default-src 'none'; sandbox" );
		header( 'Content-Disposition: attachment; filename="' . preg_replace( '/[^\w.-]/', '_', $kept['name'] ) . "\"; filename*=UTF-8''" . rawurlencode( $kept['name'] ) );
		header( 'Content-Length: ' . strlen( $plain ) );
		echo $plain; // phpcs:ignore WordPress.Security.EscapeOutput -- The file itself, as a download.
		exit;
	}
}
