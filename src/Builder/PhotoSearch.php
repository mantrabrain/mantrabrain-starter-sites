<?php
/**
 * Searches free photos on the web, and copies a chosen one into the media library.
 *
 * The photos come from the WordPress Photo Directory: all CC0, looked through by people, without faces. Nobody promises that
 * its address stays, so whatever goes wrong there ends in a sentence that names the way on.
 *
 * @package Mantrio
 */

namespace Mantrio\Builder;

use Mantrio\Core\Net;
use Mantrio\Core\Text;
use Mantrio\Import\Importer;

defined( 'ABSPATH' ) || exit;

/**
 * PhotoSearch class.
 */
final class PhotoSearch {

	const API   = 'https://wordpress.org/photos/wp-json/wp/v2/photos';
	const PAGE  = 18;
	const FEW   = 8;      // For an app: it pays for every letter it reads.
	const SEEN  = 6;      // Small pictures in one answer.
	const POOL  = 60;     // Asked for at once, so that the good ones can be found among them.
	const LARGE = 15;     // MB.
	const SMALL = 200000; // Bytes of a small picture. They have about 20,000.

	/**
	 * Ids of the directory for the shapes.
	 */
	const SHAPES = array(
		'wide'   => 23,
		'tall'   => 24,
		'square' => 25,
	);

	/**
	 * Search. What the directory answers is kept for half a day.
	 *
	 * @param string $words
	 * @param int    $page
	 * @param string $shape One of SHAPES, or empty for all.
	 * @param int    $size  Photos on a page.
	 * @return array|\WP_Error photos, total, more.
	 */
	public static function search( $words, $page = 1, $shape = '', $size = self::PAGE ) {
		$terms = PhotoRank::terms( mb_substr( Text::line( $words ), 0, 80 ) );
		$page  = max( 1, min( 50, (int) $page ) );
		$until = $page * $size;
		$good  = array();
		$fresh = 0;
		$total = 0;
		$left  = true;

		if ( ! $terms ) {
			return new \WP_Error( 'no_words', __( 'Write what the photo should show.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		}

		// Much of what comes back has only the same letters in it. Three questions at most for one search.
		for ( $i = 1; $left && $fresh < 3 && count( $good ) <= $until; $i++ ) {
			$pool = self::pool( PhotoRank::query( $terms ), $shape, $i );

			if ( is_wp_error( $pool ) ) {
				if ( $good ) {
					break;
				}

				return $pool;
			}

			$fresh += $pool['fresh'] ? 1 : 0;
			$total  = max( $total, $pool['total'] );
			$left   = $pool['photos'] && $i * self::POOL < $total;
			$good   = array_merge( $good, PhotoRank::sort( $terms, $pool['photos'] ) );
		}

		$photos = array_slice( $good, $until - $size, $size );

		return array(
			'photos' => array_map(
				static function ( $photo ) {
					return array_diff_key( $photo, array( 'text' => 1, 'tags' => 1, 'file' => 1 ) );
				},
				$photos
			),
			'total'  => $left ? $total : count( $good ),
			'more'   => $page < 50 && ( count( $good ) > $until || ( $left && count( $photos ) === $size ) ),
		);
	}

	/**
	 * One answer of the directory, as it comes.
	 *
	 * @param string $query
	 * @param string $shape
	 * @param int    $page
	 * @return array|\WP_Error photos, total, fresh.
	 */
	private static function pool( $query, $shape, $page ) {
		$args = array( 'search' => $query, 'orderby' => 'relevance', 'per_page' => self::POOL, 'page' => $page );

		if ( isset( self::SHAPES[ $shape ] ) ) {
			$args['photo-orientations'] = self::SHAPES[ $shape ];
		}

		$name = 'mantrio_photos_' . md5( wp_json_encode( $args ) );
		$kept = get_transient( $name );

		if ( is_array( $kept ) ) {
			return $kept + array( 'fresh' => false );
		}

		$answer = self::ask( $args, 'author' );

		if ( is_wp_error( $answer ) ) {
			return $answer;
		}

		$pool = array(
			'photos' => array_values( array_filter( array_map( array( __CLASS__, 'photo' ), $answer['rows'] ), array( __CLASS__, 'has_thumb' ) ) ),
			'total'  => $answer['total'],
		);
		set_transient( $name, $pool, 12 * HOUR_IN_SECONDS );

		return $pool + array( 'fresh' => true );
	}

	/**
	 * Copy a photo into the media library, once.
	 *
	 * @param string $id  From search().
	 * @param string $alt What it shows. Empty for the words of the directory.
	 * @return int|\WP_Error
	 */
	public static function take( $id, $alt = '' ) {
		$gone = new \WP_Error( 'no_photo', __( 'This photo cannot be fetched at the moment. Take another one, or your own.', 'mantrabrain-starter-sites' ), array( 'status' => 502 ) );

		if ( ! current_user_can( 'upload_files' ) ) {
			return new \WP_Error( 'no_access', __( 'Your account may not add photos.', 'mantrabrain-starter-sites' ), array( 'status' => 403 ) );
		}
		if ( ! is_string( $id ) || ! preg_match( '/^[a-z0-9]{6,20}$/', $id ) ) {
			return new \WP_Error( 'no_photo', __( 'There is no such photo.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
		}

		$had = Importer::find_image( 'photo-directory/' . $id );

		if ( $had ) {
			return $had;
		}

		$answer = self::ask( array( 'slug' => $id ), 'author,wp:featuredmedia' );

		if ( is_wp_error( $answer ) ) {
			return $answer;
		}

		$photo = $answer['rows'] ? self::photo( $answer['rows'][0] ) : null;

		if ( ! $photo || $id !== $photo['id'] || ! $photo['file'] ) {
			return $gone;
		}

		$most = self::LARGE * MB_IN_BYTES;
		$file = Net::get( $photo['file'], array( 'timeout' => 25, 'limit_response_size' => $most, 'user-agent' => 'Mantrio' ) );

		if ( is_wp_error( $file ) || 200 !== (int) wp_remote_retrieve_response_code( $file ) || strlen( wp_remote_retrieve_body( $file ) ) >= $most ) {
			return $gone;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$types = array( 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp' );
		$temp  = wp_tempnam( 'photo' );
		$mime  = $temp && file_put_contents( $temp, wp_remote_retrieve_body( $file ) ) ? wp_get_image_mime( $temp ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions -- A file in the folder for them.

		if ( ! $mime || ! isset( $types[ $mime ] ) ) {
			if ( $temp ) {
				wp_delete_file( $temp );
			}

			return $gone;
		}

		$by   = '' === $photo['by'] ? self::author( $photo['page'] ) : $photo['by'];
		$alt  = Text::line( $alt );
		$alt  = '' === $alt ? $photo['alt'] : $alt;
		$name = sanitize_title( wp_trim_words( $photo['alt'], 6, '' ) );
		$new  = media_handle_sideload(
			array(
				'name'     => ( $name && false === strpos( $name, '%' ) ? $name : 'photo-' . $id ) . '.' . $types[ $mime ],
				'tmp_name' => $temp,
			),
			0,
			null,
			wp_slash(
				array(
					'post_title'   => $alt,
					'post_content' => ( '' === $by
						? __( 'CC0, from the WordPress Photo Directory.', 'mantrabrain-starter-sites' )
						/* translators: %s: name of a photographer */
						: sprintf( __( 'Photo by %s, CC0, from the WordPress Photo Directory.', 'mantrabrain-starter-sites' ), $by ) ) . ' ' . $photo['page'],
				)
			)
		);

		if ( is_file( $temp ) ) {
			wp_delete_file( $temp );
		}
		if ( is_wp_error( $new ) ) {
			return $new;
		}

		update_post_meta( $new, '_mantrio_url', 'photo-directory/' . $id );
		update_post_meta( $new, '_wp_attachment_image_alt', wp_slash( $alt ) );

		return $new;
	}

	/**
	 * Who took a photo, from its page. The directory often leaves the name out of its other answers.
	 *
	 * @param string $page
	 * @return string
	 */
	private static function author( $page ) {
		$answer = Net::get( $page, array( 'timeout' => 8, 'limit_response_size' => MB_IN_BYTES, 'user-agent' => 'Mantrio' ) );
		$html   = is_wp_error( $answer ) || 200 !== (int) wp_remote_retrieve_response_code( $answer ) ? '' : wp_remote_retrieve_body( $answer );

		return preg_match( '~/photos/author/[^">]*"[^>]*>([^<]{1,100})</a>~', $html, $m ) ? Text::line( html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ) ) : '';
	}

	/**
	 * Which of these photos are here already.
	 *
	 * @param string[] $ids
	 * @return array Id of the directory => number in the media library, or name of a photo that comes with the plugin.
	 */
	public static function here( $ids ) {
		$have = array();
		$keys = array();

		foreach ( Photos::all() as $name => $photo ) {
			$id = basename( $photo[4] );

			if ( in_array( $id, $ids, true ) ) {
				$have[ $id ] = $name;
			}
		}
		foreach ( $ids as $id ) {
			$keys[] = 'photo-directory/' . $id;
		}

		$posts = $keys ? get_posts(
			array(
				'post_type'     => 'attachment',
				'post_status'   => 'inherit',
				'numberposts'   => 100,
				'no_found_rows' => true,
				'meta_query'    => array( array( 'key' => '_mantrio_url', 'value' => $keys, 'compare' => 'IN' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery -- Only for a search.
			)
		) : array();

		foreach ( $posts as $post ) {
			$have[ basename( (string) get_post_meta( $post->ID, '_mantrio_url', true ) ) ] = $post->ID;
		}

		return $have;
	}

	/**
	 * Search for an app that works in the studio.
	 *
	 * @param array $args words, shape, page, without_pictures.
	 * @return array|\WP_Error
	 */
	public static function for_app( $args ) {
		if ( ! current_user_can( 'upload_files' ) ) {
			return new \WP_Error( 'no_access', 'This account may not add photos.' );
		}

		$words = isset( $args['words'] ) ? $args['words'] : '';
		$page  = isset( $args['page'] ) ? (int) $args['page'] : 1;
		$found = self::search( $words, $page, isset( $args['shape'] ) ? $args['shape'] : '', self::FEW );

		if ( is_wp_error( $found ) ) {
			return $found;
		}

		$other = PhotoRank::other_words( PhotoRank::terms( $words ) );
		$other = $other ? ' Other words to try: ' . implode( ', ', $other ) . '.' : '';

		if ( ! $found['photos'] ) {
			return array(
				'photos' => array(),
				'hint'   => $page > 1 ? 'There are no more.' : 'No photo shows this.' . ( $other ? $other : ' Use one English word for a thing: "bread", not "bakery owner".' ) . ' The directory has no faces and little for many trades; ask the owner for photos then.',
			);
		}

		$have = self::here( array_column( $found['photos'], 'id' ) );
		$seen = empty( $args['without_pictures'] ) ? self::pictures( array_slice( array_column( $found['photos'], 'thumb', 'id' ), 0, self::SEEN, true ) ) : array();
		$nth  = array_flip( array_map( 'strval', array_keys( $seen ) ) );
		$list = array();

		foreach ( $found['photos'] as $photo ) {
			$id     = $photo['id'];
			$list[] = ( isset( $nth[ $id ] ) ? array( 'picture' => $nth[ $id ] + 1 ) : array() )
				+ array( 'web' => $id, 'shows' => self::short( $photo['alt'], 100 ), 'shape' => $photo['shape'] )
				+ ( isset( $have[ $id ] ) ? array( 'have' => $have[ $id ] ) : array() );
		}

		return array( 'photos' => $list )
			+ ( $found['more'] ? array( 'more' => true ) : array() )
			+ array( 'next' => 'Send "web" to add_photo.' . ( $have ? ' "have" is in the library already: use that number or name.' : '' ) . ' No photo is better than a wrong one. People in them are not the staff or customers.' . ( count( $list ) < 4 && 1 === $page ? $other : '' ) )
			+ ( $seen ? array( '_pictures' => array_values( $seen ) ) : array() );
	}

	/**
	 * Whether this can only be the id of a photo of the directory. Some of these ids are all digits, like our own numbers.
	 *
	 * @param mixed $photo
	 * @return bool
	 */
	public static function is_id( $photo ) {
		$photo = is_scalar( $photo ) ? (string) $photo : '';

		return preg_match( '/^(?=.*\d)[a-z0-9]{6,20}$/', $photo ) && ! isset( Photos::all()[ $photo ] ) && ! ( ctype_digit( $photo ) && 'attachment' === get_post_type( (int) $photo ) );
	}

	/**
	 * A few photos of the directory to look at, before one is copied.
	 *
	 * @param string[] $ids
	 * @return array Id => shows, by, picture.
	 */
	public static function look( $ids ) {
		$ids    = array_values( array_unique( array_filter( array_map( 'strval', $ids ), array( __CLASS__, 'is_id' ) ) ) );
		$answer = $ids && current_user_can( 'upload_files' ) ? self::ask( array( 'slug' => implode( ',', $ids ), 'per_page' => count( $ids ) ), 'author' ) : null;
		$photos = array();

		foreach ( is_array( $answer ) ? $answer['rows'] : array() as $row ) {
			$photo = self::photo( $row );

			if ( $photo && in_array( $photo['id'], $ids, true ) ) {
				$photos[ $photo['id'] ] = $photo;
			}
		}

		$list = array();
		foreach ( self::pictures( array_combine( array_map( 'strval', array_keys( $photos ) ), array_column( $photos, 'thumb' ) ) ) as $id => $picture ) {
			$list[ $id ] = array( 'shows' => self::short( $photos[ $id ]['alt'], 100 ), 'by' => $photos[ $id ]['by'], 'picture' => $picture );
		}

		return $list;
	}

	/**
	 * Small pictures of photos of the directory, for an app to look at. Those that do not come at once are left out.
	 *
	 * @param string[] $thumbs Id => address.
	 * @return array[] Id => kind of picture, content. In the same order.
	 */
	private static function pictures( $thumbs ) {
		$list = array();
		$ask  = array();

		foreach ( array_filter( array_map( array( __CLASS__, 'address' ), $thumbs ) ) as $id => $url ) {
			$kept = get_transient( 'mantrio_photo_seen_' . $id );

			if ( is_array( $kept ) ) {
				$list[ $id ] = $kept;
			} else {
				$ask[ $id ] = $url;
			}
		}

		foreach ( $ask ? self::fetch( $ask ) : array() as $id => $body ) {
			$size = is_string( $body ) && strlen( $body ) < self::SMALL ? @getimagesizefromstring( $body ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors -- It complains about what is no picture.

			if ( isset( $ask[ $id ] ) && $size && $size[0] <= 2000 && $size[1] <= 2000 && in_array( $size['mime'], array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) {
				$list[ $id ] = array( $size['mime'], base64_encode( $body ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- The protocol sends pictures like this.
				set_transient( 'mantrio_photo_seen_' . $id, $list[ $id ], HOUR_IN_SECONDS );
			}
		}

		return array_replace( array_intersect_key( $thumbs, $list ), $list );
	}

	/**
	 * Fetch a few addresses at the same time. They are all of WordPress.org, see address(), and no redirect leads away from there.
	 *
	 * @param string[] $urls
	 * @return string[] Content, under the same keys.
	 */
	private static function fetch( $urls ) {
		/**
		 * Answers in place of the web. The filters of WordPress for requests do not see those that run at the same time.
		 *
		 * @param array|null $bodies Content of the pictures under the keys of the addresses.
		 * @param string[]   $urls
		 */
		$bodies = apply_filters( 'mantrio_photo_pictures', null, $urls );

		if ( is_array( $bodies ) ) {
			return $bodies;
		}

		$bodies = array();
		$proxy  = new \WP_HTTP_Proxy();

		if ( class_exists( '\WpOrg\Requests\Requests' ) && ! $proxy->is_enabled() && ! ( new \WP_Http() )->block_request( current( $urls ) ) ) {
			try {
				$answers = \WpOrg\Requests\Requests::request_multiple(
					array_map(
						static function ( $url ) {
							return array( 'url' => $url );
						},
						$urls
					),
					array( 'timeout' => 5, 'connect_timeout' => 3, 'follow_redirects' => false, 'max_bytes' => self::SMALL, 'useragent' => 'Mantrio', 'verify' => ABSPATH . WPINC . '/certificates/ca-bundle.crt' )
				);
			} catch ( \Exception $error ) {
				$answers = array();
			}

			foreach ( $answers as $id => $answer ) {
				if ( $answer instanceof \WpOrg\Requests\Response && 200 === (int) $answer->status_code ) {
					$bodies[ $id ] = $answer->body;
				}
			}

			return $bodies;
		}

		// One after the other, as long as it does not take too long.
		$until = microtime( true ) + 6;
		foreach ( $urls as $id => $url ) {
			$answer = microtime( true ) < $until ? Net::get( $url, array( 'timeout' => 3, 'limit_response_size' => self::SMALL, 'user-agent' => 'Mantrio' ) ) : null;

			if ( is_array( $answer ) && 200 === (int) wp_remote_retrieve_response_code( $answer ) ) {
				$bodies[ $id ] = wp_remote_retrieve_body( $answer );
			}
		}

		return $bodies;
	}

	/**
	 * Cut between two words.
	 *
	 * @param string $text
	 * @param int    $most
	 * @return string
	 */
	private static function short( $text, $most ) {
		return mb_strlen( $text ) > $most ? preg_replace( '/[\s,;:–-]+\S*$/u', '', mb_substr( $text, 0, $most ) ) . '…' : $text;
	}

	/**
	 * @param array  $args Of the address.
	 * @param string $with What to send along.
	 * @return array|\WP_Error rows, total.
	 */
	private static function ask( $args, $with ) {
		$answer = Net::get(
			add_query_arg( array_map( 'rawurlencode', array_map( 'strval', $args + array( '_embed' => $with, '_fields' => 'slug,content,class_list,photo-thumbnail-url,_links,_embedded' ) ) ), self::API ),
			// WordPress would tell the address of this website with its own name for itself.
			array( 'timeout' => 15, 'limit_response_size' => 3 * MB_IN_BYTES, 'user-agent' => 'Mantrio' )
		);
		$code   = is_wp_error( $answer ) ? 0 : (int) wp_remote_retrieve_response_code( $answer );
		$rows   = $code ? json_decode( wp_remote_retrieve_body( $answer ), true ) : null;

		// Behind the last page.
		if ( 400 === $code && isset( $rows['code'] ) && 'rest_post_invalid_page_number' === $rows['code'] ) {
			return array( 'rows' => array(), 'total' => 0 );
		}
		if ( 429 === $code ) {
			return new \WP_Error( 'busy', __( 'The free photos need a short rest after many searches. Try again later, or use a photo of your own.', 'mantrabrain-starter-sites' ), array( 'status' => 503 ) );
		}
		if ( 200 !== $code || ! is_array( $rows ) || array_values( $rows ) !== $rows ) {
			return new \WP_Error( 'no_answer', __( 'The free photos cannot be reached at the moment. Try again later, or use a photo of your own.', 'mantrabrain-starter-sites' ), array( 'status' => 502 ) );
		}

		return array( 'rows' => $rows, 'total' => (int) wp_remote_retrieve_header( $answer, 'x-wp-total' ) );
	}

	/**
	 * What we need of a photo of the directory. Everything in it comes from outside.
	 *
	 * @param mixed $row
	 * @return array|null id, alt, by, page, thumb, shape, text, tags, and file if the row came with the sizes.
	 */
	private static function photo( $row ) {
		$media = isset( $row['_embedded']['wp:featuredmedia'][0]['media_details'] ) ? $row['_embedded']['wp:featuredmedia'][0]['media_details'] : null;
		$sizes = isset( $media['sizes'] ) && is_array( $media['sizes'] ) ? $media['sizes'] : array();
		$id    = isset( $row['slug'] ) && is_string( $row['slug'] ) ? $row['slug'] : '';
		$thumb = self::address( isset( $row['photo-thumbnail-url'] ) ? $row['photo-thumbnail-url'] : '' );
		$file  = '';
		$tags  = array();
		$shape = 'wide';

		foreach ( array( '2048x2048', '1536x1536', 'full', 'large' ) as $size ) {
			$file = $file ? $file : self::address( isset( $sizes[ $size ]['source_url'] ) ? $sizes[ $size ]['source_url'] : '' );
		}

		if ( ! preg_match( '/^[a-z0-9]{6,20}$/', $id ) || ( ! $file && ! $thumb ) ) {
			return null;
		}

		foreach ( isset( $row['class_list'] ) && is_array( $row['class_list'] ) ? array_filter( $row['class_list'], 'is_string' ) : array() as $class ) {
			if ( 0 === strpos( $class, 'photo_tag-' ) ) {
				$tags[] = substr( $class, 10 );
			} elseif ( 'photo_orientation-portrait' === $class ) {
				$shape = 'tall';
			} elseif ( 'photo_orientation-square' === $class ) {
				$shape = 'square';
			}
		}

		$text = isset( $row['content']['rendered'] ) && is_string( $row['content']['rendered'] ) ? $row['content']['rendered'] : '';
		$text = Text::line( html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' ) );
		$by   = isset( $row['_embedded']['author'][0]['name'] ) ? $row['_embedded']['author'][0]['name'] : '';

		// The first sentence says what it shows; the next ones where and with what it was taken.
		$alt = preg_match( '/^.{25,}?[.!?](?=\s)/u', $text, $m ) ? $m[0] : $text;
		$alt = mb_strlen( $alt ) > 180 ? mb_substr( $alt, 0, 179 ) . '…' : $alt;

		return array(
			'id'    => $id,
			'alt'   => '' === $alt ? __( 'Photo', 'mantrabrain-starter-sites' ) : $alt,
			'by'    => Text::line( html_entity_decode( is_string( $by ) ? $by : '', ENT_QUOTES, 'UTF-8' ) ),
			'page'  => 'https://wordpress.org/photos/photo/' . $id . '/',
			'thumb' => $thumb,
			'shape' => $shape,
			'file'  => $file,
			'text'  => mb_substr( $text, 0, 600 ),
			'tags'  => array_slice( $tags, 0, 30 ),
		);
	}

	/**
	 * @param array|null $photo
	 * @return bool
	 */
	private static function has_thumb( $photo ) {
		return $photo && '' !== $photo['thumb'];
	}

	/**
	 * Only addresses of WordPress.org itself.
	 *
	 * @param mixed $url
	 * @return string
	 */
	private static function address( $url ) {
		$url = is_string( $url ) ? esc_url_raw( $url, array( 'https' ) ) : '';

		return preg_match( '~^https://([a-z0-9-]+\.)*w(ordpress)?\.org/~', $url ) ? $url : '';
	}
}
