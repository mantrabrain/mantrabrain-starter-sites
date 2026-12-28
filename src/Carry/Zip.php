<?php
/**
 * Reads and writes ZIP files, with PHP's own class or with the one of WordPress where that is missing.
 *
 * What is read here comes from strangers. Nothing is unpacked under a name of the archive: whoever reads asks for one entry
 * and says where it goes and how large it may be. What is written counts, not what the archive says about itself.
 *
 * @package Mantrio
 */

namespace Mantrio\Carry;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.WP.AlternativeFunctions -- Large files go through in small pieces.

/**
 * Zip class.
 */
final class Zip {

	/**
	 * @var string
	 */
	private $path;

	/**
	 * @var \ZipArchive|null
	 */
	private $zip = null;

	/**
	 * Name => place in the archive and size.
	 *
	 * @var array[]
	 */
	private $entries = array();

	/**
	 * @param string $path
	 */
	private function __construct( $path ) {
		$this->path = $path;
	}

	/**
	 * Whether PHP's own class is there. The filter is that of WordPress.
	 *
	 * @return bool
	 */
	private static function has_class() {
		return class_exists( 'ZipArchive', false ) && apply_filters( 'unzip_file_use_ziparchive', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Of WordPress.
	}

	/**
	 * The class of WordPress. It stops the whole request when zlib is missing, so that is asked first.
	 *
	 * @param string $path
	 * @return \PclZip|null
	 */
	private static function pcl( $path ) {
		if ( ! function_exists( 'gzopen' ) ) {
			return null;
		}
		if ( ! defined( 'PCLZIP_TEMPORARY_DIR' ) ) {
			// It would write into the folder WordPress is in.
			define( 'PCLZIP_TEMPORARY_DIR', get_temp_dir() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Of that class.
		}

		require_once ABSPATH . 'wp-admin/includes/class-pclzip.php';

		return new \PclZip( $path );
	}

	/**
	 * @return \WP_Error
	 */
	private static function no_zip() {
		return new \WP_Error( 'no_zip', __( 'Your server cannot work with ZIP files. Ask your host to switch on the PHP extension "zip".', 'mantrabrain-starter-sites' ), array( 'status' => 500 ) );
	}

	/**
	 * Look into an archive.
	 *
	 * @param string $path
	 * @param int    $most Entries it may have.
	 * @param int    $size Bytes they may have together.
	 * @return Zip|\WP_Error
	 */
	public static function open( $path, $most, $size ) {
		$me  = new self( $path );
		$bad = new \WP_Error( 'no_website', __( 'This is not a website saved with Mantrio. Choose the ZIP file as it was saved.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		$big = new \WP_Error( 'too_large', __( 'There is more in this file than a website can have, so it was not opened.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		$sum = 0;

		if ( ! is_file( $path ) || "PK\x03\x04" !== file_get_contents( $path, false, null, 0, 4 ) ) {
			return $bad;
		}

		if ( self::has_class() ) {
			$me->zip = new \ZipArchive();

			if ( true !== $me->zip->open( $path ) ) {
				$me->zip = null;

				return $bad;
			}
			if ( $me->zip->numFiles > $most ) {
				return $big;
			}

			$rows = array();
			for ( $i = 0; $i < $me->zip->numFiles; $i++ ) {
				$row    = $me->zip->statIndex( $i );
				$rows[] = $row ? array( 'name' => $row['name'], 'size' => $row['size'], 'packed' => $row['comp_size'], 'at' => $i ) : array( 'name' => '', 'size' => 0, 'packed' => 0, 'at' => $i );
			}
		} else {
			$pcl = self::pcl( $path );

			if ( ! $pcl ) {
				return self::no_zip();
			}

			$list = $pcl->listContent();

			if ( ! is_array( $list ) ) {
				return $bad;
			}
			if ( count( $list ) > $most ) {
				return $big;
			}

			$rows = array();
			foreach ( $list as $row ) {
				$rows[] = array( 'name' => (string) $row['stored_filename'], 'size' => $row['size'], 'packed' => $row['compressed_size'], 'at' => $row['index'] );
			}
		}

		$whole = filesize( $path );

		foreach ( $rows as $row ) {
			$sum += $row['size'];

			if ( $row['size'] < 0 || $row['packed'] < 0 || $row['packed'] > $whole || $sum > $size ) {
				return $big;
			}
			// Of two with one name the first counts.
			if ( '' !== $row['name'] && ! isset( $me->entries[ $row['name'] ] ) ) {
				$me->entries[ $row['name'] ] = $row;
			}
		}

		return $me;
	}

	/**
	 * Names and sizes.
	 *
	 * @return int[]
	 */
	public function sizes() {
		return array_column( $this->entries, 'size', 'name' );
	}

	/**
	 * Unpack one entry into a file of ours.
	 *
	 * @param string $name
	 * @param string $target
	 * @param int    $most   Bytes.
	 * @return bool False when it is not there, larger than it may be, or damaged. Nothing is left behind then.
	 */
	public function extract( $name, $target, $most ) {
		$row = isset( $this->entries[ $name ] ) ? $this->entries[ $name ] : null;

		if ( ! $row || $row['size'] > $most ) {
			return false;
		}

		$done = $this->zip ? $this->from_class( $row, $target ) : $this->from_pcl( $row, $target );

		if ( ! $done && is_file( $target ) ) {
			wp_delete_file( $target );
		}

		return $done;
	}

	/**
	 * @param array  $row
	 * @param string $target
	 * @return bool
	 */
	private function from_class( $row, $target ) {
		$in  = method_exists( $this->zip, 'getStreamIndex' ) ? $this->zip->getStreamIndex( $row['at'] ) : $this->zip->getStream( $row['name'] );
		$out = $in ? fopen( $target, 'wb' ) : false;
		$got = 0;

		if ( ! $out ) {
			if ( $in ) {
				fclose( $in );
			}

			return false;
		}

		// An archive can lie about the size of what is in it. It gets no byte more than it said.
		while ( $got <= $row['size'] && ! feof( $in ) ) {
			$piece = fread( $in, 65536 );

			if ( false === $piece || '' === $piece ) {
				break;
			}

			$got += strlen( $piece );

			if ( $got <= $row['size'] && strlen( $piece ) !== fwrite( $out, $piece ) ) {
				$got = -1;
				break;
			}
		}

		fclose( $in );
		fclose( $out );

		return $got === $row['size'];
	}

	/**
	 * @param array  $row
	 * @param string $target
	 * @return bool
	 */
	private function from_pcl( $row, $target ) {
		$name = basename( $row['name'] );

		// It writes under the name in the archive, though without its folders. A strange one is never asked for.
		if ( ! preg_match( '/^[a-z0-9][a-z0-9._-]*$/', $name ) ) {
			return false;
		}

		$pcl = self::pcl( $this->path );
		$dir = dirname( $target ) . '/p' . strtolower( wp_generate_password( 12, false ) );

		if ( ! $pcl || ! wp_mkdir_p( $dir ) ) {
			return false;
		}

		// With a file in between it stops at the size it was told. Without one it would unpack all of it into the memory.
		$list = $pcl->extract(
			PCLZIP_OPT_BY_INDEX,
			array( $row['at'] ),
			PCLZIP_OPT_PATH,
			$dir,
			PCLZIP_OPT_REMOVE_ALL_PATH,
			PCLZIP_OPT_TEMP_FILE_ON
		);
		$file = $dir . '/' . $name;
		$done = is_array( $list ) && is_file( $file ) && ! is_link( $file ) && filesize( $file ) === (int) $row['size'] && rename( $file, $target );

		if ( is_file( $file ) ) {
			wp_delete_file( $file );
		}
		@rmdir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors

		return $done;
	}

	/**
	 * Close the file, so that it can be deleted on every system.
	 */
	public function close() {
		if ( $this->zip ) {
			$this->zip->close();
			$this->zip = null;
		}
		$this->entries = array();
	}

	/**
	 * Write an archive.
	 *
	 * @param string   $path
	 * @param string[] $texts Name => what is in it.
	 * @param string[] $files Name => file on this server. Photos and fonts are packed already.
	 * @return true|\WP_Error
	 */
	public static function write( $path, $texts, $files ) {
		$failed = new \WP_Error( 'no_file', __( 'The file could not be written. Maybe there is no room left on your server.', 'mantrabrain-starter-sites' ), array( 'status' => 500 ) );

		if ( self::has_class() ) {
			$zip = new \ZipArchive();

			if ( true !== $zip->open( $path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE ) ) {
				return $failed;
			}

			$done = true;
			foreach ( $texts as $name => $text ) {
				$done = $done && $zip->addFromString( $name, $text );
			}
			foreach ( $files as $name => $file ) {
				$done = $done && $zip->addFile( $file, $name );
				$zip->setCompressionName( $name, \ZipArchive::CM_STORE );
			}

			return $zip->close() && $done && is_file( $path ) ? true : $failed;
		}

		$pcl  = self::pcl( $path );
		$rows = array();

		if ( ! $pcl ) {
			return self::no_zip();
		}

		foreach ( $texts as $name => $text ) {
			$rows[] = array( PCLZIP_ATT_FILE_NAME => $name, PCLZIP_ATT_FILE_CONTENT => $text );
		}
		foreach ( $files as $name => $file ) {
			$rows[] = array( PCLZIP_ATT_FILE_NAME => $file, PCLZIP_ATT_FILE_NEW_FULL_NAME => $name );
		}

		return $pcl->create( $rows, PCLZIP_OPT_NO_COMPRESSION ) && is_file( $path ) ? true : $failed;
	}
}
