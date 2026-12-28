<?php
/**
 * Opens a website that was saved as a file. It becomes a new website in the studio; nothing that is here changes.
 *
 * The file comes from a stranger, whoever brings it. So it arrives in pieces of a size this server takes, is measured before
 * anything is unpacked, and only what the description names is taken out, under names of ours. A photo has to be one, whatever
 * it is called. The document goes through the same functions as one of the studio. Nothing is loaded from other servers.
 *
 * Photos take time, so they come in one after the other: a request works for some seconds, writes down where it is, and the
 * browser asks for the next.
 *
 * @package Mantrio
 */

namespace Mantrio\Carry;

use Mantrio\Builder\Sites;
use Mantrio\Core\Access;
use Mantrio\Core\Text;
use Mantrio\Design\FontFiles;
use Mantrio\Design\Styles;
use Mantrio\Import\Importer;
use Mantrio\Lists\Lists;
use Mantrio\Partners\Courses;
use Mantrio\Partners\Trips;
use Mantrio\Patterns\Library;
use Mantrio\Shop\Shop;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.WP.AlternativeFunctions -- Files in a folder of our own.

/**
 * Open class.
 */
final class Open {

	/**
	 * Pictures that may come in, and the ending they get.
	 */
	const TYPES = array(
		'image/jpeg'    => 'jpg',
		'image/png'     => 'png',
		'image/gif'     => 'gif',
		'image/webp'    => 'webp',
		'image/avif'    => 'avif',
		'image/svg+xml' => 'svg',
	);

	/**
	 * Points a photo may have. A small file can hold a picture that fills the whole memory.
	 */
	const LARGE = 60000000;

	/**
	 * Marks a photo until its website is there. The value is the key of the opening.
	 */
	const ON_ITS_WAY = '_mantrio_opening';

	/**
	 * Elements of a drawing that only draw.
	 */
	const DRAWN = array( 'svg', 'g', 'defs', 'symbol', 'title', 'desc', 'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon', 'text', 'tspan', 'textpath', 'lineargradient', 'radialgradient', 'stop', 'clippath', 'mask', 'pattern', 'marker', 'use', 'filter', 'fegaussianblur', 'feoffset', 'feblend', 'fecolormatrix', 'fecomposite', 'feflood', 'femerge', 'femergenode', 'metadata' );

	/**
	 * How much of a file the browser may send at once.
	 *
	 * @return int Bytes.
	 */
	public static function piece() {
		return (int) max( 65536, min( 4 * MB_IN_BYTES, 0.9 * wp_max_upload_size() ) );
	}

	/**
	 * Take a piece of the file.
	 *
	 * @param string $key  Empty for the first one.
	 * @param string $file The piece on this server.
	 * @param int    $from Where it belongs.
	 * @param int    $size Of the whole file.
	 * @return array|\WP_Error key, got, and look when it is complete.
	 */
	public static function take( $key, $file, $from, $size ) {
		$most = Save::limits()['file'];

		if ( $size < 1 || $size > $most ) {
			/* translators: %s: size, for example 300 MB */
			return new \WP_Error( 'too_large', sprintf( __( 'This file is too large. Up to %s are possible.', 'mantrabrain-starter-sites' ), size_format( $most ) ), array( 'status' => 400 ) );
		}

		if ( '' === $key ) {
			$key = Room::make( array( 'kind' => 'in', 'size' => (int) $size ) );

			if ( is_wp_error( $key ) ) {
				return $key;
			}
		}

		$state = self::state( $key );

		if ( is_wp_error( $state ) ) {
			return $state;
		}

		$done = Room::alone(
			$key,
			static function () use ( $key, $file, $from, $state ) {
				$path = Room::path( $key ) . 'website.zip';
				clearstatcache( true, $path );
				$got = is_file( $path ) ? (int) filesize( $path ) : 0;

				// An answer can get lost on its way. Then the same piece comes again.
				if ( $from !== $got ) {
					return $got;
				}
				if ( $got + filesize( $file ) > $state['size'] ) {
					return new \WP_Error( 'too_large', __( 'The file did not arrive in one piece. Try again.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
				}

				$in   = fopen( $file, 'rb' );
				$out  = fopen( $path, 'ab' );
				$sent = $in && $out ? stream_copy_to_stream( $in, $out ) : false;

				if ( $in ) {
					fclose( $in );
				}
				if ( $out ) {
					fclose( $out );
				}

				return filesize( $file ) === $sent ? $got + $sent : new \WP_Error( 'no_folder', __( 'The file could not be written. Maybe there is no room left on your server.', 'mantrabrain-starter-sites' ), array( 'status' => 500 ) );
			}
		);

		if ( null === $done ) {
			return self::busy();
		}
		if ( is_wp_error( $done ) ) {
			Room::remove( $key );

			return $done;
		}

		$answer = array( 'key' => $key, 'got' => $done );

		if ( $done === $state['size'] ) {
			$look = self::look( $key, $state );

			if ( is_wp_error( $look ) ) {
				Room::remove( $key );

				return $look;
			}

			$answer['look'] = $look;
		}

		return $answer;
	}

	/**
	 * @param string $key
	 * @return array|\WP_Error
	 */
	private static function state( $key ) {
		$state = Room::get( $key );

		return is_wp_error( $state ) || 'in' === $state['kind'] ? $state : new \WP_Error( 'gone', __( 'This file is not here any more. Choose it again.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
	}

	/**
	 * @return \WP_Error
	 */
	private static function busy() {
		return new \WP_Error( 'busy', __( 'The server is still working on the last step. Try again in a moment.', 'mantrabrain-starter-sites' ), array( 'status' => 409 ) );
	}

	/**
	 * Read the description and say what is in the file.
	 *
	 * @param string $key
	 * @param array  $state
	 * @return array|\WP_Error
	 */
	private static function look( $key, $state ) {
		$dir    = Room::path( $key );
		$limits = Save::limits();
		$zip    = Zip::open( $dir . 'website.zip', $limits['entries'], $limits['all'] );
		$bad    = new \WP_Error( 'no_website', __( 'This is not a website saved with Mantrio. Choose the ZIP file as it was saved.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );

		if ( is_wp_error( $zip ) ) {
			return $zip;
		}

		$sizes = $zip->sizes();
		$base  = '';

		// Some computers unpack every ZIP. Packed again by hand, all of it lies in a folder.
		foreach ( isset( $sizes[ Save::ENTRY ] ) ? array() : array_keys( $sizes ) as $name ) {
			if ( preg_match( '~^(?!__MACOSX)([^/\\\\]{1,200}/)' . preg_quote( Save::ENTRY, '~' ) . '$~', (string) $name, $m ) ) {
				$base = $m[1];
				break;
			}
		}

		$done = $zip->extract( $base . Save::ENTRY, $dir . 'site.json', $limits['text'] );
		$zip->close();

		$data = $done ? self::read( $key ) : null;

		if ( ! $data ) {
			return $bad;
		}
		if ( $data['format'] > Save::FORMAT ) {
			return new \WP_Error( 'newer', __( 'This file was saved with a newer version of Mantrio. Update the plugin on this site, then open the file again.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		}

		// Only photos the pages show, and only those that are in the file.
		$photos = array();
		$bytes  = 0;
		$lost   = 0;
		$seen   = array();
		$pro    = false;

		Walk::through(
			$data['site'],
			static function ( $value, $type ) use ( &$photos, &$bytes, &$lost, &$seen, &$pro, $data, $sizes, $base, $limits ) {
				$id = 'photo' === $type && is_numeric( $value ) ? (int) $value : 0;

				if ( 'pro' === $type ) {
					$pro = $pro || $value;
				} elseif ( $id > 0 && ! isset( $seen[ $id ] ) ) {
					$seen[ $id ] = true;
					$row         = isset( $data['photos'][ $id ] ) && is_array( $data['photos'][ $id ] ) ? $data['photos'][ $id ] : array();
					$file        = isset( $row['file'] ) && is_string( $row['file'] ) && preg_match( '~^photos/\d{1,20}\.(' . implode( '|', self::TYPES ) . ')$~', $row['file'] ) ? $row['file'] : '';

					if ( $file && isset( $sizes[ $base . $file ] ) && $sizes[ $base . $file ] <= $limits['photo'] && count( $photos ) < $limits['photos'] ) {
						$bytes        += $sizes[ $base . $file ];
						$photos[ $id ] = array( 'file' => $file );
						foreach ( array( 'name' => 100, 'title' => 200, 'alt' => 500, 'caption' => 500, 'text' => 1000 ) as $name => $most ) {
							$photos[ $id ][ $name ] = isset( $row[ $name ] ) ? mb_substr( Text::line( $row[ $name ] ), 0, $most ) : '';
						}
					} else {
						$lost++;
					}
				}

				return $value;
			}
		);

		$state = array( 'base' => $base, 'photos' => $photos, 'lost' => $lost, 'map' => array(), 'made' => array(), 'tries' => array() ) + $state;

		if ( ! Room::put( $key, $state ) ) {
			return new \WP_Error( 'no_folder', __( 'The folder for uploads cannot be written.', 'mantrabrain-starter-sites' ), array( 'status' => 500 ) );
		}

		$css   = isset( $data['site']['styles']['css'] ) && is_string( $data['site']['styles']['css'] ) ? Styles::clean_css( $data['site']['styles']['css'] ) : '';
		$pages = array();
		foreach ( isset( $data['site']['pages'] ) && is_array( $data['site']['pages'] ) ? $data['site']['pages'] : array() as $page ) {
			$pages[] = isset( $page['title'] ) && is_array( $page ) ? mb_substr( Text::line( $page['title'] ), 0, 100 ) : '';
		}

		return array(
			'title'  => mb_substr( Text::line( isset( $data['site']['title'] ) ? $data['site']['title'] : '' ), 0, 200 ),
			'home'   => $data['home'],
			'made'   => $data['made'],
			'pages'  => array_slice( $pages, 0, Sites::MOST_PAGES ),
			'photos' => count( $photos ),
			'size'   => size_format( max( 1, $bytes ) ),
			'fonts'  => array_values( array_filter( wp_list_pluck( self::fonts( $data ), 'name' ) ) ),
			'lists'  => array_values( wp_list_pluck( self::lists( $data ), 'many' ) ),
			// Rules can fetch something from other servers. Whoever may write them decides.
			'css'    => '' !== $css && Access::css() ? ( preg_match( '~@import|//|https?:|\\\\~i', $css ) ? 'web' : 'plain' ) : '',
			'notes'  => self::beforehand( $data, $css, $pro ),
		);
	}

	/**
	 * What somebody should know before the file is opened.
	 *
	 * @param array  $data
	 * @param string $css
	 * @param bool   $pro  Something of Mantrio Pro is in it.
	 * @return string[]
	 */
	private static function beforehand( $data, $css, $pro ) {
		$notes = self::unknown( $data );

		if ( version_compare( $data['made_with'], MANTRIO_VERSION, '>' ) ) {
			$notes[] = __( 'The file was saved with a newer version of Mantrio. If you update the plugin here first, more of it may come along.', 'mantrabrain-starter-sites' );
		}
		if ( $pro && ! defined( 'MANTRIO_PRO_VERSION' ) ) {
			$notes[] = __( 'Some forms use settings of the add-on Mantrio Pro, which is not active here. The settings are kept, but do nothing without it.', 'mantrabrain-starter-sites' );
		}
		if ( '' !== $css && ! Access::css() ) {
			$notes[] = __( 'Its own CSS rules stay out, because your account may not write any.', 'mantrabrain-starter-sites' );
		}

		return $notes;
	}

	/**
	 * Sections that do not exist here.
	 *
	 * @param array $data
	 * @return string[]
	 */
	private static function unknown( $data ) {
		$plugins = array_filter(
			array(
				'trips'   => Trips::active() ? '' : 'Yatra',
				'courses' => Courses::active() ? '' : 'Sikshya',
				'shop'    => Shop::active() ? '' : 'Ambikly / WooCommerce',
			)
		);
		$missing = array();
		$notes   = array();

		foreach ( Walk::sections( $data['site'] ) as $row ) {
			$slug = $row['section'];

			if ( '' !== $slug && ! Library::get( $slug ) ) {
				$name = isset( $data['names'][ $slug ] ) ? mb_substr( Text::line( $data['names'][ $slug ] ), 0, 80 ) : '';
				$kind = strtok( $slug, '-' );

				$missing[ isset( $plugins[ $kind ] ) ? $plugins[ $kind ] : '' ][ $slug ] = '' === $name ? $slug : $name;
			}
		}

		foreach ( $missing as $plugin => $names ) {
			$list    = implode( ', ', array_slice( $names, 0, 8 ) );
			$notes[] = $plugin
				/* translators: 1: names of sections, 2: name of a plugin */
				? sprintf( __( 'These sections cannot come along, because the plugin %2$s is not active here: %1$s. Activate it first, then open the file again.', 'mantrabrain-starter-sites' ), $list, $plugin )
				/* translators: %s: names of sections */
				: sprintf( __( 'These sections cannot come along, because they are not known here: %s.', 'mantrabrain-starter-sites' ), $list );
		}

		return $notes;
	}

	/**
	 * The description, with everything in its place.
	 *
	 * @param string $key
	 * @return array|null
	 */
	private static function read( $key ) {
		$data = json_decode( (string) file_get_contents( Room::path( $key ) . 'site.json' ), true, 64 );

		if ( ! is_array( $data ) || ! isset( $data['mantrio'], $data['format'], $data['site'] ) || 'website' !== $data['mantrio'] || ! is_int( $data['format'] ) || $data['format'] < 1 || ! is_array( $data['site'] ) ) {
			return null;
		}

		foreach ( array( 'photos', 'fonts', 'lists', 'names' ) as $name ) {
			$data[ $name ] = isset( $data[ $name ] ) && is_array( $data[ $name ] ) ? $data[ $name ] : array();
		}
		foreach ( array( 'made_with', 'mark', 'first', 'home' ) as $name ) {
			$data[ $name ] = isset( $data[ $name ] ) && is_string( $data[ $name ] ) ? $data[ $name ] : '';
		}

		$data['home'] = preg_match( '#^[\w.:-]{1,200}(/[\w./%~-]{0,200})?$#u', $data['home'] ) ? $data['home'] : '';
		$data['made'] = isset( $data['made'] ) && is_int( $data['made'] ) && $data['made'] > 0 && $data['made'] < 99999999999 ? $data['made'] : 0;

		return $data;
	}

	/**
	 * @param array $data
	 * @return array[] Own fonts of the website, checked: name, files.
	 */
	private static function fonts( $data ) {
		$list = array();

		foreach ( array_slice( array_filter( $data['fonts'], 'is_array' ), 0, 2, true ) as $id => $font ) {
			$list[ $id ] = array(
				'name'  => isset( $font['name'] ) ? mb_substr( Text::line( $font['name'] ), 0, 60 ) : '',
				'files' => isset( $font['files'] ) && is_array( $font['files'] ) ? array_slice( array_filter( $font['files'], 'is_array' ), 0, 10 ) : array(),
			);
		}

		return $list;
	}

	/**
	 * @param array $data
	 * @return array[] Id in the file => what the list is, checked.
	 */
	private static function lists( $data ) {
		$list = array();

		foreach ( array_slice( array_filter( $data['lists'], 'is_array' ), 0, 20, true ) as $id => $one ) {
			if ( preg_match( '/^[a-z][a-z0-9_]{0,12}$/', (string) $id ) ) {
				$list[ $id ] = Lists::clean( array_intersect_key( $one, array_flip( Save::LIST_PARTS ) ) );
			}
		}

		return $list;
	}

	/**
	 * Work on it for some seconds.
	 *
	 * @param string $key
	 * @param bool   $css   Take its CSS along.
	 * @param float  $until Time to stop. Only for tests.
	 * @return array|\WP_Error done, at, of; and in the end site and notes.
	 */
	public static function step( $key, $css, $until = 0.0 ) {
		$state = self::state( $key );

		if ( is_wp_error( $state ) ) {
			return $state;
		}

		ignore_user_abort( true );
		$until = $until ? $until : microtime( true ) + 6;

		$done = Room::alone(
			$key,
			static function () use ( $key, $css, $until ) {
				$state = self::state( $key );

				if ( is_wp_error( $state ) ) {
					return $state;
				}
				if ( isset( $state['result'] ) ) {
					// The last answer got lost on its way.
					return $state['result'];
				}
				if ( ! isset( $state['photos'] ) ) {
					return new \WP_Error( 'gone', __( 'This file is not here any more. Choose it again.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
				}

				$all  = self::photos( $key, $state, $until );
				$done = $all && ! self::is_stopped( $key ) ? self::finish( $key, $state, $css ) : array( 'done' => false, 'at' => count( $state['map'] ), 'of' => count( $state['photos'] ) );

				// Cancelled in the meantime.
				if ( self::is_stopped( $key ) ) {
					self::drop( $key );

					return new \WP_Error( 'gone', __( 'This file is not here any more. Choose it again.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
				}

				return $done;
			}
		);

		return null === $done ? self::busy() : $done;
	}

	/**
	 * Leave it: what came in so far goes, too. A step that is at work stops after its photo and does the same.
	 *
	 * @param string $key
	 * @return true|\WP_Error
	 */
	public static function cancel( $key ) {
		$state = self::state( $key );

		if ( is_wp_error( $state ) ) {
			return $state;
		}

		file_put_contents( Room::path( $key ) . 'stop', '' );

		$done = Room::alone(
			$key,
			static function () use ( $key ) {
				self::drop( $key );

				return true;
			}
		);

		return null === $done ? self::busy() : $done;
	}

	/**
	 * @param string $key
	 * @return bool
	 */
	private static function is_stopped( $key ) {
		clearstatcache();

		return is_file( Room::path( $key ) . 'stop' );
	}

	/**
	 * Take back what came in with this file.
	 *
	 * @param string $key
	 */
	private static function drop( $key ) {
		$state = self::state( $key );

		if ( ! is_wp_error( $state ) ) {
			// It was finished in the same moment. A website somebody has worked on since stays, with its photos.
			$site = isset( $state['result'] ) ? Sites::get( $state['result']['site']['id'] ) : null;

			if ( $site && 0 === (int) $site['rev'] && 'draft' === $site['status'] ) {
				Sites::delete( $site['id'] );
				$site = null;
			}

			if ( ! $site ) {
				self::sweep( $key, $state );
			}
			foreach ( $site || ! isset( $state['lists'] ) ? array() : $state['lists'] as $id ) {
				Lists::delete( (string) $id, true );
			}
		}

		Room::remove( $key );
	}

	/**
	 * Delete the photos that came in for a website nobody has finished. One that is used by now stays.
	 *
	 * @param string $key
	 * @param array  $state
	 */
	public static function sweep( $key, $state ) {
		$ids = isset( $state['made'] ) && is_array( $state['made'] ) ? array_map( 'intval', $state['made'] ) : array();
		// Those of a step that broke off, too.
		$ids = array_filter( array_unique( array_merge( $ids, get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => self::ON_ITS_WAY, 'meta_value' => $key ) ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- Only when something was given up.

		foreach ( array_diff( $ids, self::used( $ids ) ) as $id ) {
			if ( 'attachment' === get_post_type( $id ) ) {
				wp_delete_attachment( $id, true );
			}
		}

		delete_metadata( 'post', 0, self::ON_ITS_WAY, $key, true );
	}

	/**
	 * Which of these photos stand somewhere on this site: in another website of the studio, in a page, as a thumbnail or logo.
	 * It looks for the bare number. In doubt a photo stays.
	 *
	 * @param int[] $ids
	 * @return int[]
	 */
	private static function used( $ids ) {
		global $wpdb;

		$ids  = array_map( 'intval', $ids );
		$used = array();

		foreach ( array_chunk( $ids, 100 ) as $some ) {
			$like = static function ( $column ) use ( $some ) {
				return "( $column LIKE '%" . implode( "%' OR $column LIKE '%", $some ) . "%' )";
			};

			// phpcs:disable WordPress.DB -- The numbers are whole ones, see above.
			$texts = array();
			foreach ( array(
				"SELECT post_content FROM $wpdb->posts WHERE post_type NOT IN ('revision', 'attachment') AND " . $like( 'post_content' ),
				"SELECT m.meta_value FROM $wpdb->postmeta m INNER JOIN $wpdb->posts p ON p.ID = m.post_id WHERE p.post_type NOT IN ('revision', 'attachment') AND " . $like( 'm.meta_value' ),
				"SELECT option_value FROM $wpdb->options WHERE ( option_name LIKE 'mantrio%' OR option_name LIKE 'theme_mods%' OR option_name LIKE 'widget%' OR option_name IN ('site_icon', 'site_logo') ) AND " . $like( 'option_value' ),
			) as $ask ) {
				$texts = array_merge( $texts, $wpdb->get_col( $ask ) );

				if ( '' !== $wpdb->last_error ) {
					// Nobody knows, so all of them stay.
					return $ids;
				}
			}
			// phpcs:enable WordPress.DB

			foreach ( $texts as $text ) {
				if ( preg_match_all( '/(?<!\d)(?:' . implode( '|', $some ) . ')(?!\d)/', $text, $m ) ) {
					$used += array_flip( $m[0] );
				}
			}
		}

		return array_keys( $used );
	}

	/*
	 * Photos.
	 */

	/**
	 * What kind of picture a file is, by what is in it.
	 *
	 * @param string $path
	 * @return string One of TYPES. Empty for anything else.
	 */
	public static function type( $path ) {
		$mime = (string) wp_get_image_mime( $path );

		if ( isset( self::TYPES[ $mime ] ) && 'image/svg+xml' !== $mime ) {
			return $mime;
		}

		return ! $mime && self::is_drawing( $path ) ? 'image/svg+xml' : '';
	}

	/**
	 * Whether a file is a drawing (SVG) that only draws: no script, no page inside, nothing from elsewhere.
	 *
	 * @param string $path
	 * @return bool
	 */
	private static function is_drawing( $path ) {
		// phpcs:disable WordPress.NamingConventions.ValidVariableName -- Names of PHP itself.
		$text = filesize( $path ) <= MB_IN_BYTES ? (string) file_get_contents( $path ) : '';

		if ( ! class_exists( 'DOMDocument' ) || ! preg_match( '/^(\xEF\xBB\xBF)?\s*(<\?xml|<!--|<svg)/', $text ) || preg_match( '/<!(DOCTYPE|ENTITY)|<\?(?!xml\s)/i', $text ) ) {
			return false;
		}

		$was  = libxml_use_internal_errors( true );
		$doc  = new \DOMDocument();
		$done = $doc->loadXML( $text, LIBXML_NONET );
		libxml_clear_errors();
		libxml_use_internal_errors( $was );

		if ( ! $done || 'svg' !== strtolower( $doc->documentElement->localName ) ) {
			return false;
		}
		// In some encodings the search above does not see a DOCTYPE, which can add an "onload" that is not in the document here.
		if ( $doc->doctype || ! in_array( strtolower( (string) $doc->encoding ), array( '', 'utf-8' ), true ) ) {
			return false;
		}

		foreach ( $doc->getElementsByTagName( '*' ) as $element ) {
			if ( ! in_array( strtolower( $element->localName ), self::DRAWN, true ) ) {
				return false;
			}
			foreach ( $element->attributes as $attribute ) {
				$name  = strtolower( $attribute->localName );
				$value = trim( $attribute->value );

				if ( 0 === strpos( $name, 'on' ) || 'href' === $name && 0 !== strpos( $value, '#' ) || preg_match( '/script:|expression\s*\(|@import|\\\\|url\((?!\s*["\']?#)/i', $value ) ) {
					return false;
				}
			}
		}
		// phpcs:enable WordPress.NamingConventions.ValidVariableName

		return true;
	}

	/**
	 * @param string $key
	 * @param array  $state
	 * @param float  $until
	 * @return bool Whether all of them are through.
	 */
	private static function photos( $key, &$state, $until ) {
		$dir = Room::path( $key );
		$zip = null;

		foreach ( $state['photos'] as $id => $row ) {
			if ( isset( $state['map'][ $id ] ) ) {
				continue;
			}
			if ( $zip && ( microtime( true ) > $until || self::is_stopped( $key ) ) ) {
				$zip->close();

				return false;
			}
			if ( ! $zip ) {
				$limits = Save::limits();
				$zip    = Zip::open( $dir . 'website.zip', $limits['entries'], $limits['all'] );

				if ( is_wp_error( $zip ) ) {
					$state['map'] += array_fill_keys( array_keys( $state['photos'] ), 0 );

					return true;
				}
			}

			// One that stops the server gets a second chance without its smaller sizes, and is left out then.
			$tries                 = isset( $state['tries'][ $id ] ) ? $state['tries'][ $id ] + 1 : 1;
			$state['tries'][ $id ] = $tries;
			Room::put( $key, $state );

			$new   = 0;
			$file  = $dir . 'photo';
			$fresh = false;

			if ( $tries < 3 && $zip->extract( $state['base'] . $row['file'], $file, Save::limits()['photo'] ) ) {
				$new = self::photo( $file, $row + array( 'id' => (int) $id, 'key' => $key ), $tries > 1, $fresh );
			}
			if ( is_file( $file ) ) {
				wp_delete_file( $file );
			}
			if ( $new && $fresh ) {
				$state['made'][] = $new;
			}

			$state['map'][ $id ] = $new;

			// Nobody would know of this photo any more.
			if ( ! Room::put( $key, $state ) && $new && $fresh ) {
				wp_delete_attachment( $new, true );
				$state['map'][ $id ] = 0;
			}
		}

		if ( $zip ) {
			$zip->close();
		}

		return true;
	}

	/**
	 * Bring one photo into the media library, unless it is there already.
	 *
	 * @param string $file
	 * @param array  $row   key of the opening, id in the file, name, title, alt, caption, text.
	 * @param bool   $plain Without smaller sizes.
	 * @param bool   $fresh Set when it is a new one.
	 * @return int 0 when it cannot come in.
	 */
	private static function photo( $file, $row, $plain, &$fresh ) {
		$type = self::type( $file );
		$hash = (string) md5_file( $file );

		// SVG only where the site allows it.
		if ( ! $type || ! in_array( $type, get_allowed_mime_types(), true ) ) {
			return 0;
		}

		$had = self::had( $hash, (int) filesize( $file ), $row['name'], $row['id'], $row['key'] );

		if ( $had ) {
			return $had;
		}

		if ( 'image/svg+xml' !== $type ) {
			$size = wp_getimagesize( $file );

			if ( ! $size || $size[0] < 1 || $size[1] < 1 || $size[0] * $size[1] > self::LARGE ) {
				return 0;
			}
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		if ( is_multisite() ) {
			require_once ABSPATH . 'wp-admin/includes/ms.php';

			// The network says how much room a site has.
			$check = check_upload_size( array( 'name' => 'photo', 'tmp_name' => $file, 'error' => '0' ) );

			if ( ! empty( $check['error'] ) ) {
				return 0;
			}
		}

		if ( $plain ) {
			add_filter( 'intermediate_image_sizes_advanced', '__return_empty_array', 99 );
			add_filter( 'big_image_size_threshold', '__return_false', 99 );
		}

		// The ending says what the file is, not what somebody has called it.
		$name = trim( (string) preg_replace( '/[.%]+/', '-', sanitize_file_name( $row['name'] ) ), '-' );
		$id   = media_handle_sideload(
			array( 'name' => ( '' === $name ? 'photo' : $name ) . '.' . self::TYPES[ $type ], 'tmp_name' => $file ),
			0,
			null,
			wp_slash( array( 'post_title' => '' === $row['title'] ? $row['name'] : $row['title'], 'post_excerpt' => $row['caption'], 'post_content' => $row['text'], 'meta_input' => array( self::ON_ITS_WAY => $row['key'] ) ) )
		);

		if ( $plain ) {
			remove_filter( 'intermediate_image_sizes_advanced', '__return_empty_array', 99 );
			remove_filter( 'big_image_size_threshold', '__return_false', 99 );
		}
		if ( is_wp_error( $id ) ) {
			return 0;
		}

		update_post_meta( $id, '_mantrio_url', 'file/' . $hash );
		if ( '' !== $row['alt'] ) {
			update_post_meta( $id, '_wp_attachment_image_alt', wp_slash( $row['alt'] ) );
		}

		$fresh = true;

		return (int) $id;
	}

	/**
	 * The same photo in the media library: one that came in with a file before, or one with the same content and the same
	 * number (the file is from this site) or name.
	 * To compare it with all others would take too long.
	 *
	 * @param string $hash
	 * @param int    $size
	 * @param string $name
	 * @param int    $was
	 * @param string $key  Of this opening.
	 * @return int
	 */
	private static function had( $hash, $size, $name, $was, $key ) {
		// Another website is still coming in with this one, and takes it back when somebody stops it.
		$is_taken = static function ( $id ) use ( $key ) {
			return ! in_array( get_post_meta( $id, self::ON_ITS_WAY, true ), array( '', $key ), true );
		};
		$found    = Importer::find_image( 'file/' . $hash );

		if ( $found && ! $is_taken( $found ) ) {
			$path = get_attached_file( $found );

			if ( $path && is_file( $path ) ) {
				return $found;
			}
		}

		$slug = sanitize_title( $name );
		$ids  = '' === $slug ? array() : get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_name__in' => array( $slug, $slug . '-2', $slug . '-3' ), 'numberposts' => 3, 'fields' => 'ids' ) );

		foreach ( array_merge( 'attachment' === get_post_type( $was ) ? array( $was ) : array(), $ids ) as $id ) {
			$path = get_attached_file( $id );

			if ( $path && ! $is_taken( $id ) && is_file( $path ) && filesize( $path ) === $size && md5_file( $path ) === $hash ) {
				return (int) $id;
			}
		}

		return 0;
	}

	/*
	 * The website.
	 */

	/**
	 * Everything is there: make the website.
	 *
	 * @param string $key
	 * @param array  $state
	 * @param bool   $css
	 * @return array|\WP_Error done, site, notes.
	 */
	private static function finish( $key, $state, $css ) {
		$data = self::read( $key );

		if ( ! $data ) {
			return new \WP_Error( 'gone', __( 'This file is not here any more. Choose it again.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
		}

		$is_own = hash_equals( Save::mark(), $data['mark'] );
		$notes  = self::unknown( $data );
		$site   = array_diff_key( $data['site'], array_flip( Save::HERE_SITE ) );

		// A page from a file must never take the place of one that is here, and no form may send its mails to a stranger.
		foreach ( isset( $site['pages'] ) && is_array( $site['pages'] ) ? $site['pages'] : array() as $i => $page ) {
			$site['pages'][ $i ] = is_array( $page ) ? array_diff_key( $page, array_flip( Save::HERE_PAGE ) ) : array();
		}
		array_walk_recursive(
			$site,
			static function ( &$value, $name ) {
				$value = 'mailto' === $name ? '' : $value;
			}
		);

		if ( ! $css && isset( $site['styles'] ) && is_array( $site['styles'] ) ) {
			unset( $site['styles']['css'] );
		}

		$site  = self::with_fonts( $key, $state['base'], $site, $data, $notes );
		$made  = array();
		$site  = self::with_lists( $site, $data, $is_own, $made, $notes );
		$asks  = array();
		$links = 0;

		if ( ! $is_own ) {
			$site = self::with_choices( $site, $asks );

			if ( isset( $site['facts']['shop'] ) && is_array( $site['facts'] ) && Save::is_at( $site['facts']['shop'], $data['home'] ) ) {
				$site['facts']['shop'] = '';
			}
		}

		// First checked, then with the photos of this site: a number that is not in the file must not show one of here.
		$map  = $state['map'];
		$site = Walk::through(
			Sites::clean( $site ),
			static function ( $value, $type ) use ( $map ) {
				return 'photo' === $type && is_numeric( $value ) ? ( empty( $map[ (int) $value ] ) ? '' : $map[ (int) $value ] ) : $value;
			}
		);

		// A website from an older file looks as it did where it comes from.
		$site['styles'] += array( 'rhythm' => 'even' );

		$site = Sites::create( array_diff_key( $site, array_flip( Save::HERE_SITE ) ) );

		if ( is_wp_error( $site ) ) {
			foreach ( $made as $id ) {
				Lists::delete( $id, true );
			}

			return $site;
		}

		if ( ! $is_own ) {
			array_walk_recursive(
				$site,
				static function ( $value ) use ( &$links, $data ) {
					$links += is_string( $value ) && Save::is_at( $value, $data['home'] ) ? 1 : 0;
				}
			);
		}

		$lost = $state['lost'] + count( $state['photos'] ) - count( array_filter( $map ) );
		if ( $lost ) {
			/* translators: %d: number */
			$notes[] = sprintf( _n( '%d photo could not come along. Choose another one in its place.', '%d photos could not come along. Choose others in their place.', $lost, 'mantrabrain-starter-sites' ), $lost );
		}
		foreach ( $asks as $text => $pages ) {
			$pages   = array_filter( array_keys( $pages ) );
			$notes[] = $pages ? $text . ' ' . sprintf( /* translators: %s: titles of pages */ __( 'You find this on: %s.', 'mantrabrain-starter-sites' ), implode( ', ', array_slice( $pages, 0, 8 ) ) ) : $text;
		}
		if ( $links ) {
			/* translators: 1: number, 2: address of a website */
			$notes[] = sprintf( _n( '%1$d link leads to %2$s. Look whether it is still right.', '%1$d links lead to %2$s. Look whether they are still right.', $links, 'mantrabrain-starter-sites' ), $links, $data['home'] );
		}
		if ( false !== strpos( (string) wp_json_encode( $site ), '"mailto":' ) ) {
			$notes[] = __( 'Forms send their mails to the address in the settings, until you write another one into them.', 'mantrabrain-starter-sites' );
		}

		$result = array( 'done' => true, 'site' => array( 'id' => $site['id'], 'title' => $site['title'], 'pages' => count( $site['pages'] ) ), 'notes' => array_values( array_unique( $notes ) ) );

		// From now on they are photos like all others.
		delete_metadata( 'post', 0, self::ON_ITS_WAY, $key, true );

		// The answer may get lost, so it stays for a day. The file itself is not needed any more.
		Room::put( $key, array( 'result' => $result, 'lists' => $made ) + array_intersect_key( $state, array( 'user' => 1, 'kind' => 1, 'size' => 1, 'made' => 1 ) ) );
		foreach ( array( 'website.zip', 'site.json' ) as $file ) {
			wp_delete_file( Room::path( $key ) . $file );
		}

		return $result;
	}

	/**
	 * Own fonts: those that are here already, or those from the file.
	 *
	 * @param string   $key
	 * @param string   $base
	 * @param array    $site
	 * @param array    $data
	 * @param string[] $notes
	 * @return array
	 */
	private static function with_fonts( $key, $base, $site, $data, &$notes ) {
		$limits = Save::limits();

		foreach ( self::fonts( $data ) as $id => $font ) {
			$new = FontFiles::id( $font['name'] );

			// One with this name may stand on other pages, so its files stay as they are.
			if ( $new && ! isset( FontFiles::all()[ $new ] ) && $font['files'] && current_user_can( 'upload_files' ) && current_user_can( 'edit_theme_options' ) ) {
				$zip  = Zip::open( Room::path( $key ) . 'website.zip', $limits['entries'], $limits['all'] );
				$file = Room::path( $key ) . 'font';

				foreach ( is_wp_error( $zip ) ? array() : $font['files'] as $one ) {
					$entry = isset( $one['file'] ) && is_string( $one['file'] ) && preg_match( '~^fonts/\d{1,6}\.woff2$~', $one['file'] ) ? $one['file'] : '';

					if ( $entry && $zip->extract( $base . $entry, $file, FontFiles::LARGE ) ) {
						FontFiles::keep( (string) file_get_contents( $file ), $font['name'], isset( $one['weight'] ) && is_scalar( $one['weight'] ) ? (string) $one['weight'] : 'all' );
						wp_delete_file( $file );
					}
				}
				if ( ! is_wp_error( $zip ) ) {
					$zip->close();
				}
			}

			$is_here = $new && isset( FontFiles::all()[ $new ] );

			foreach ( array( 'font_heading', 'font_body' ) as $name ) {
				if ( isset( $site['styles'][ $name ] ) && is_array( $site['styles'] ) && (string) $id === $site['styles'][ $name ] ) {
					$site['styles'][ $name ] = $is_here ? $new : 'theme';
				}
			}
			if ( ! $is_here && '' !== $font['name'] ) {
				/* translators: %s: name of a font */
				$notes[] = sprintf( __( 'The font "%s" did not come along, so the font of your theme takes its place. You can upload it in the studio under Design.', 'mantrabrain-starter-sites' ), $font['name'] );
			}
		}

		return $site;
	}

	/**
	 * Lists the website shows. One that is here stays as it is; one that is missing is made, without entries.
	 *
	 * @param array    $site
	 * @param array    $data
	 * @param bool     $is_own Whether the file is from this very site.
	 * @param string[] $made   Ids of new lists.
	 * @param string[] $notes
	 * @return array
	 */
	private static function with_lists( $site, $data, $is_own, &$made, &$notes ) {
		$map = array();

		foreach ( self::lists( $data ) as $id => $list ) {
			$here  = Lists::get( $id );
			$ready = Lists::from_kind( $id );
			$parts = array_flip( array_diff( Save::LIST_PARTS, array( 'currency', 'country', 'slug' ) ) );

			if ( $here && ( $is_own || $here['kind'] === $list['kind'] ) ) {
				$map[ $id ] = $id;

				if ( ! $is_own ) {
					/* translators: %s: name of a list, for example Properties */
					$notes[] = sprintf( __( 'There is a list "%s" on this site already. The website shows its entries.', 'mantrabrain-starter-sites' ), $here['many'] );
				}
				continue;
			}
			// The launch makes a list that is as it came.
			if ( ! $here && $ready && array_intersect_key( $ready, $parts ) == array_intersect_key( $list, $parts ) ) { // phpcs:ignore Universal.Operators.StrictComparisons -- The order does not matter.
				$map[ $id ] = $id;
				continue;
			}

			$new = Lists::can_change() ? Lists::make( $list['kind'], array( 'one' => $list['one'], 'many' => $list['many'] ) ) : null;

			if ( is_array( $new ) ) {
				// Fields nobody has filled in yet can still be others.
				$made[]     = $new['id'];
				$map[ $id ] = $new['id'];
				Lists::save( $new['id'], array_intersect_key( $list, array_flip( Save::LIST_PARTS ) ) );
				/* translators: %s: name of a list, for example Properties */
				$notes[] = sprintf( __( 'The list "%s" was made for this website. It has no entries yet, and visitors do not see it before the launch.', 'mantrabrain-starter-sites' ), $list['many'] );
			} else {
				$map[ $id ] = $ready ? $id : '';
				/* translators: %s: name of a list, for example Properties */
				$notes[] = sprintf( __( 'The list "%s" could not be made here with its fields.', 'mantrabrain-starter-sites' ), $list['many'] ) . ( is_wp_error( $new ) ? ' ' . $new->get_error_message() : '' );
			}
		}

		return Walk::through(
			$site,
			static function ( $value, $type ) use ( $map, $data, $is_own ) {
				if ( 'list' === $type && is_string( $value ) ) {
					$id = '' === $value && ! $is_own ? $data['first'] : $value;

					return isset( $map[ $id ] ) ? $map[ $id ] : $value;
				}
				if ( 'entrytype' === $type && is_string( $value ) && 0 === strpos( $value, 'mantrio_' ) ) {
					$id = substr( $value, 8 );

					return ! empty( $map[ $id ] ) ? Lists::type( $map[ $id ] ) : $value;
				}

				return $value;
			}
		);
	}

	/**
	 * Numbers of the other site mean something else here, so they are taken out.
	 *
	 * @param array   $site
	 * @param array[] $asks What has to be chosen again => titles of pages.
	 * @return array
	 */
	private static function with_choices( $site, &$asks ) {
		$texts = array(
			'product'    => __( 'Choose the products again: those of the other site are not here.', 'mantrabrain-starter-sites' ),
			'pick'       => __( 'Choose the trips and courses again: those of the other site are not here.', 'mantrabrain-starter-sites' ),
			'term'       => __( 'Choose the categories again: those of the other site are not here.', 'mantrabrain-starter-sites' ),
			'pattern'    => __( 'Choose the blocks from the block editor again: those of the other site are not here.', 'mantrabrain-starter-sites' ),
			'shortcode'  => __( 'Choose the forms of other plugins again: those of the other site are not here.', 'mantrabrain-starter-sites' ),
			/* translators: %s: name of a type of content, as it stands in the database */
			'entrytype'  => __( 'A section shows entries of the type "%s", which this site does not have.', 'mantrabrain-starter-sites' ),
		);
		$texts['category']   = $texts['term'];
		$texts['entrygroup'] = $texts['term'];
		$texts['listcat']    = $texts['term'];

		return Walk::through(
			$site,
			static function ( $value, $type, $page ) use ( $texts, &$asks ) {
				if ( ! isset( $texts[ $type ] ) || ! is_scalar( $value ) || ! $value ) {
					return $value;
				}

				$page = Text::line( $page );

				if ( 'entrytype' === $type ) {
					$name = \Mantrio\News\Types::clean( $value );

					if ( ! post_type_exists( $name ) ) {
						$asks[ sprintf( $texts[ $type ], $name ) ][ $page ] = true;
					}

					return $value;
				}
				// "The second largest category" is right everywhere.
				if ( 'term' === $type && ! is_numeric( $value ) ) {
					return $value;
				}

				$asks[ $texts[ $type ] ][ $page ] = true;

				return in_array( $type, array( 'shortcode', 'entrygroup' ), true ) ? '' : 0;
			}
		);
	}
}
