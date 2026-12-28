<?php
/**
 * Saves a website of the studio as one file: a ZIP with a description and the photos it uses.
 *
 * What belongs to this site and not to the website stays here: messages, keys, links for guests and their notes, earlier
 * versions, who works on it, and where forms send their mails.
 *
 * @package Mantrio
 */

namespace Mantrio\Carry;

use Mantrio\Core\Text;
use Mantrio\Design\FontFiles;
use Mantrio\Design\Styles;
use Mantrio\Lists\Lists;
use Mantrio\Patterns\Library;

defined( 'ABSPATH' ) || exit;

/**
 * Save class.
 */
final class Save {

	const DOWNLOAD = 'mantrio_site_file';

	/**
	 * How the description is built. A version of Mantrio that knows only smaller numbers does not open the file.
	 */
	const FORMAT = 1;

	const ENTRY = 'mantrio.json';

	/**
	 * Only for this site: numbers of its pages, its history, and what somebody told the AI.
	 */
	const HERE_SITE = array( 'id', 'rev', 'status', 'record', 'launched', 'source', 'brief', 'created', 'updated', 'user' );
	const HERE_PAGE = array( 'post_id', 'hash', 'from', 'live' );

	/**
	 * What a list is, without its entries and without what this site has made of it.
	 */
	const LIST_PARTS = array( 'kind', 'one', 'many', 'slug', 'group', 'ask', 'photo', 'over', 'order', 'currency', 'country', 'fields' );

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'admin_post_' . self::DOWNLOAD, array( __CLASS__, 'download' ) );
	}

	/**
	 * How much one file may hold. The same for saving and for opening.
	 *
	 * @return int[] file, all, photo, text in bytes; photos and entries in number.
	 */
	public static function limits() {
		/**
		 * Filters how much a saved website may hold.
		 *
		 * @param int[] $limits
		 */
		return (array) apply_filters(
			'mantrio_file_limits',
			array(
				'file'    => 300 * MB_IN_BYTES,
				'all'     => 400 * MB_IN_BYTES,
				'photo'   => 30 * MB_IN_BYTES,
				'text'    => 10 * MB_IN_BYTES,
				'photos'  => 1500,
				'entries' => 4000,
			)
		);
	}

	/**
	 * Tells whether a file was made on this very site. Then numbers of products and the like are still right.
	 *
	 * @return string
	 */
	public static function mark() {
		return substr( wp_hash( 'mantrio-file' ), 0, 32 );
	}

	/**
	 * Address of this site as people say it.
	 *
	 * @return string
	 */
	public static function home() {
		return untrailingslashit( preg_replace( '~^https?://~i', '', home_url( '/' ) ) );
	}

	/**
	 * Whether a value is an address of a site, or a text with a link to it.
	 *
	 * @param string $value
	 * @param string $home  From home().
	 * @return bool
	 */
	public static function is_at( $value, $home ) {
		return '' !== $home && is_string( $value ) && false !== stripos( $value, $home ) && 1 === preg_match( '~(^|["\'])https?://' . preg_quote( $home, '~' ) . '([/?#"\']|$)~i', $value );
	}

	/**
	 * What will be in the file and what not, before it is made.
	 *
	 * @param array $site
	 * @return array
	 */
	public static function outlook( $site ) {
		$pack = self::pack( $site, true );

		return array(
			'title'  => $site['title'],
			'pages'  => count( $site['pages'] ),
			'photos' => count( $pack['data']['photos'] ),
			'size'   => size_format( $pack['size'] ),
			'fonts'  => array_values( wp_list_pluck( $pack['data']['fonts'], 'name' ) ),
			'lists'  => array_values( wp_list_pluck( $pack['data']['lists'], 'many' ) ),
			'left'   => $pack['left'],
		);
	}

	/**
	 * Make the file.
	 *
	 * @param array $site
	 * @param bool  $fonts Take the files of own fonts along.
	 * @return array|\WP_Error url, name, size.
	 */
	public static function make( $site, $fonts ) {
		$pack = self::pack( $site, $fonts );
		$json = wp_json_encode( $pack['data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_INVALID_UTF8_SUBSTITUTE );

		if ( ! $json || strlen( $json ) > self::limits()['text'] ) {
			return new \WP_Error( 'too_large', __( 'This website is too large for one file.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		}

		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, Squiz.PHP.DiscouragedFunctions -- Some hosts do not allow it.
		}

		$name = sanitize_file_name( Text::line( $site['title'] ) );
		$name = ( '' === $name ? 'website' : mb_substr( $name, 0, 60 ) ) . '-' . wp_date( 'Y-m-d' ) . '.zip';
		$key  = Room::make( array( 'kind' => 'out', 'name' => $name ) );

		if ( is_wp_error( $key ) ) {
			return $key;
		}

		$path = Room::path( $key ) . 'website.zip';
		$done = Zip::write( $path, array( self::ENTRY => $json ), $pack['files'] );

		if ( is_wp_error( $done ) ) {
			Room::remove( $key );

			return $done;
		}

		return array(
			'url'  => add_query_arg( array( 'action' => self::DOWNLOAD, 'key' => $key, '_wpnonce' => wp_create_nonce( self::DOWNLOAD . $key ) ), admin_url( 'admin-post.php' ) ),
			'name' => $name,
			'size' => size_format( filesize( $path ) ),
		);
	}

	/**
	 * Hand the file over.
	 */
	public static function download() {
		$key   = isset( $_GET['key'] ) ? sanitize_key( $_GET['key'] ) : '';
		$state = check_admin_referer( self::DOWNLOAD . $key ) ? Room::get( $key ) : null;
		$path  = Room::path( $key ) . 'website.zip';

		if ( ! is_array( $state ) || ! \Mantrio\Core\Access::build() || 'out' !== $state['kind'] || ! is_file( $path ) ) {
			wp_die( esc_html__( 'This file is not here any more. Save the website again.', 'mantrabrain-starter-sites' ), '', array( 'response' => 404, 'back_link' => true ) );
		}

		// Whatever wrote into the answer so far would damage the file.
		while ( ob_get_level() && ob_end_clean() ) {
			continue;
		}

		nocache_headers();
		header( 'Content-Type: application/zip' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Length: ' . filesize( $path ) );
		header( 'Content-Disposition: attachment; filename="website-' . wp_date( 'Y-m-d' ) . '.zip"; filename*=UTF-8\'\'' . rawurlencode( $state['name'] ) );

		$in = fopen( $path, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		while ( $in && ! feof( $in ) && ! connection_aborted() ) {
			echo fread( $in, 262144 ); // phpcs:ignore WordPress.WP.AlternativeFunctions, WordPress.Security.EscapeOutput -- A ZIP file.
			flush();
		}

		// Whoever stopped it can press the button again.
		if ( ! connection_aborted() ) {
			Room::remove( $key );
		}
		exit;
	}

	/**
	 * Put together what goes into the file.
	 *
	 * @param array $site
	 * @param bool  $fonts
	 * @return array data, files as name => path, size, left as sentences.
	 */
	private static function pack( $site, $fonts ) {
		$limits = self::limits();
		$home   = self::home();
		$photos = array();
		$files  = array();
		$used   = array();
		$lists  = array();
		$size   = 0;
		$lost   = 0;
		$links  = 0;
		$mails  = 0;
		$first  = '';

		$site = array_diff_key( $site, array_flip( self::HERE_SITE ) );
		foreach ( $site['pages'] as $i => $page ) {
			$site['pages'][ $i ] = array_diff_key( $page, array_flip( self::HERE_PAGE ) );
		}

		// Texts say where something stands on this site, and forms where mails go.
		array_walk_recursive(
			$site,
			static function ( &$value, $name ) use ( &$links, &$mails, $home ) {
				if ( 'mailto' === $name && is_string( $value ) && '' !== $value ) {
					$value = '';
					$mails++;
				} elseif ( is_string( $value ) && self::is_at( $value, $home ) ) {
					$links++;
				}
			}
		);

		// The other site has a shop of its own, or none.
		$links -= ! empty( $site['facts']['shop'] ) && self::is_at( $site['facts']['shop'], $home ) ? 1 : 0;

		$site = Walk::through(
			$site,
			static function ( $value, $type ) use ( &$photos, &$files, &$used, &$lists, &$size, &$lost, &$first, $limits ) {
				if ( 'photo' === $type ) {
					$id = is_numeric( $value ) ? (int) $value : 0;

					if ( $id > 0 && ! isset( $photos[ $id ] ) && ! isset( $used[ 'photo' . $id ] ) ) {
						$used[ 'photo' . $id ] = true;
						$photo                 = count( $photos ) < $limits['photos'] ? self::photo( $id, $limits ) : null;

						if ( $photo && $size + $photo['size'] <= $limits['all'] - $limits['text'] ) {
							$size                           += $photo['size'];
							$files[ $photo['row']['file'] ] = $photo['path'];
							$photos[ $id ]                  = $photo['row'];
						} else {
							$lost++;
						}
					}
				} elseif ( 'list' === $type || 'entrytype' === $type && is_string( $value ) && 0 === strpos( $value, 'mantrio_' ) ) {
					$list = 'list' === $type ? Lists::pick( is_string( $value ) ? $value : '' ) : Lists::get( substr( $value, 8 ) );

					if ( $list && empty( $list['virtual'] ) ) {
						$lists[ $list['id'] ] = array_intersect_key( $list, array_flip( self::LIST_PARTS ) );
						$first                = '' === $value ? $list['id'] : $first;
					}
				} elseif ( $value && 'pro' !== $type ) {
					$used[ $type ] = true;
				}

				return $value;
			}
		);

		$own = array();
		$all = FontFiles::all();
		foreach ( array( 'font_heading', 'font_body' ) as $name ) {
			$id = isset( $site['styles'][ $name ] ) ? $site['styles'][ $name ] : '';

			if ( ! isset( $all[ $id ] ) || isset( $own[ $id ] ) ) {
				continue;
			}

			$own[ $id ] = array( 'name' => $all[ $id ]['name'], 'files' => array() );

			foreach ( $fonts ? $all[ $id ]['files'] : array() as $file ) {
				$path = wp_get_upload_dir()['basedir'] . '/' . FontFiles::FOLDER . '/' . $file['file'];

				if ( is_file( $path ) ) {
					$entry                 = 'fonts/' . count( $files ) . '.woff2';
					$files[ $entry ]       = $path;
					$size                 += filesize( $path );
					$own[ $id ]['files'][] = array( 'file' => $entry, 'weight' => $file['weight'] );
				}
			}
		}

		$names = array();
		foreach ( Walk::sections( $site ) as $row ) {
			$section                  = Library::get( $row['section'] );
			$names[ $row['section'] ] = $section ? $section['title'] : $row['section'];
		}

		$data = array(
			'mantrio'   => 'website',
			'format'    => self::FORMAT,
			'made_with' => MANTRIO_VERSION,
			'made'      => time(),
			'home'      => $home,
			'mark'      => self::mark(),
			'site'      => $site,
			'photos'    => $photos,
			'fonts'     => $own,
			'lists'     => $lists,
			'first'     => $first,
			'names'     => $names,
		);

		return array( 'data' => $data, 'files' => $files, 'size' => $size + strlen( (string) wp_json_encode( $site ) ), 'left' => self::left( $used, $lists, $lost, $links, $mails ) );
	}

	/**
	 * A photo of the media library.
	 *
	 * @param int   $id
	 * @param int[] $limits
	 * @return array|null row, path, size.
	 */
	private static function photo( $id, $limits ) {
		$post = get_post( $id );
		$path = $post && 'attachment' === $post->post_type ? get_attached_file( $id ) : '';
		$type = $path && is_file( $path ) ? Open::type( $path ) : '';
		$size = $type ? (int) filesize( $path ) : 0;

		if ( ! $type || ! $size || $size > $limits['photo'] ) {
			return null;
		}

		return array(
			'path' => $path,
			'size' => $size,
			'row'  => array(
				'file'    => 'photos/' . $id . '.' . Open::TYPES[ $type ],
				// WordPress adds "-scaled" to the smaller copy it makes of a very large photo.
				'name'    => preg_replace( '/-scaled$/', '', pathinfo( $path, PATHINFO_FILENAME ) ),
				'title'   => $post->post_title,
				'alt'     => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
				'caption' => $post->post_excerpt,
				'text'    => $post->post_content,
			),
		);
	}

	/**
	 * What does not come along, in sentences.
	 *
	 * @param bool[]  $used  Types of values the website uses.
	 * @param array[] $lists
	 * @param int     $lost  Photos.
	 * @param int     $links To this site.
	 * @param int     $mails Forms with an address of their own.
	 * @return string[]
	 */
	private static function left( $used, $lists, $lost, $links, $mails ) {
		$left = array( __( 'Messages, links for guests and their notes, earlier versions and keys.', 'mantrabrain-starter-sites' ) );

		if ( $lost ) {
			/* translators: %d: number */
			$left[] = sprintf( _n( '%d photo: its file is not on this server, or it is too large.', '%d photos: their files are not on this server, or they are too large.', $lost, 'mantrabrain-starter-sites' ), $lost );
		}
		if ( $lists ) {
			/* translators: %s: names of lists, for example Properties */
			$left[] = sprintf( __( 'The entries of your lists (%s). Their names and fields come along.', 'mantrabrain-starter-sites' ), implode( ', ', wp_list_pluck( $lists, 'many' ) ) );
		}
		if ( array_intersect_key( $used, array_flip( array( 'product', 'category', 'pick', 'term', 'entrytype', 'entrygroup' ) ) ) ) {
			$left[] = __( 'Products, posts, trips and courses. Their sections come along and show those of the other site.', 'mantrabrain-starter-sites' );
		}
		if ( array_intersect_key( $used, array( 'pattern' => 1, 'shortcode' => 1 ) ) ) {
			$left[] = __( 'Forms of other plugins and blocks from the block editor. You choose them again on the other site.', 'mantrabrain-starter-sites' );
		}
		if ( $mails ) {
			$left[] = __( 'The email addresses your forms send to. You enter them again on the other site.', 'mantrabrain-starter-sites' );
		}
		if ( $links ) {
			$left[] = __( 'What stands behind links to this site, such as files to download. These links still lead here.', 'mantrabrain-starter-sites' );
		}

		return $left;
	}
}
