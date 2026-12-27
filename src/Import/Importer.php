<?php
/**
 * Makes the terms, images, posts and menus of an export file, a few at a time.
 *
 * What the site already has is never changed: an equal post is used as it is, and a store page that is already set up
 * stands in for the store page of the export.
 *
 * @package Blocklify
 */

namespace Blocklify\Import;

use Blocklify\Core\Settings;
use Blocklify\Shop\Shop;

defined( 'ABSPATH' ) || exit;

/**
 * Importer class.
 */
final class Importer {

	/**
	 * Types that belong to a theme or to the export itself.
	 */
	const SKIP = array( 'custom_css', 'customize_changeset', 'wp_global_styles', 'wp_template', 'wp_template_part', 'wp_font_family', 'wp_font_face', 'revision', 'oembed_cache', 'user_request', 'scheduled-action', 'shop_order', 'shop_order_refund' );

	/**
	 * Meta that holds ids: key => image, post or term. Lists of ids, separated by commas, work too.
	 */
	const ID_META = array(
		'_thumbnail_id'           => 'post',
		'_product_image_gallery'  => 'post',
		'_upsell_ids'             => 'post',
		'_crosssell_ids'          => 'post',
		'_children'               => 'post',
		'section_id'              => 'post',
		'course_id'               => 'post',
		'yatra_tour_meta_gallery' => 'post',
		'thumbnail_id'            => 'post',
		'activity_image_id'       => 'post',
		'destination_image_id'    => 'post',
		'_sikshya_chapters'          => 'post',
		'_sikshya_contents'          => 'post',
		'_sikshya_chapter_id'        => 'post',
		'_sikshya_chapter_course_id' => 'post',
		'_sikshya_lesson_course'     => 'post',
	);

	/**
	 * The export.
	 *
	 * @var array
	 */
	private $data;

	/**
	 * What was done so far; kept between requests.
	 *
	 * @var array
	 */
	private $state;

	/**
	 * Chosen parts.
	 *
	 * @var array
	 */
	private $parts;

	/**
	 * @param array $data  From Wxr::parse(), sorted by sort().
	 * @param array $state Earlier state.
	 * @param array $parts name => bool.
	 */
	public function __construct( $data, $state, $parts ) {
		$this->data  = $data;
		$this->parts = $parts;
		$this->state = array_merge(
			array(
				'at'      => 0,
				'tries'   => 0,
				'misses'  => 0,
				'terms'   => array(),
				'posts'   => array(),
				'urls'    => array(),
				'orphans' => array(),
				'items'   => array(),
				'places'  => array(),
				'later'   => array(),
				'counts'  => array(),
				'skipped' => array(),
				'notes'   => array(),
			),
			$state
		);
	}

	/**
	 * @return array
	 */
	public function state() {
		return $this->state;
	}

	/**
	 * Images first, so that posts can point to them; menus last, because they point to everything.
	 *
	 * @param array $data
	 * @return array
	 */
	public static function sort( $data ) {
		$rank = array(
			'attachment'        => 0,
			'wp_block'          => 1,
			// A page names its form by the number, so the form has to be there first.
			'wpcf7_contact_form' => 1,
			'product_variation' => 3,
			'wp_navigation'     => 4,
			'nav_menu_item'     => 5,
		);

		foreach ( $data['posts'] as $i => $post ) {
			$data['posts'][ $i ]['rank'] = array( isset( $rank[ $post['type'] ] ) ? $rank[ $post['type'] ] : 2, $i );
		}

		usort(
			$data['posts'],
			static function ( $a, $b ) {
				return $a['rank'] <=> $b['rank'];
			}
		);

		return $data;
	}

	/**
	 * The part a type belongs to.
	 *
	 * @param string $type
	 * @return string
	 */
	public static function part( $type ) {
		$parts = array(
			'attachment'    => 'media',
			'page'          => 'pages',
			'post'          => 'posts',
			'nav_menu_item' => 'menus',
		);

		return isset( $parts[ $type ] ) ? $parts[ $type ] : 'other';
	}

	/**
	 * How many steps there are.
	 *
	 * @return int
	 */
	public function total() {
		return count( $this->data['terms'] ) + count( $this->data['posts'] );
	}

	/**
	 * Go on until the time is up.
	 *
	 * @param float    $until microtime.
	 * @param callable $save  Called before each item, so that a crash can be told from a pause. Gives false to stop.
	 * @return bool Whether everything is done.
	 */
	public function run( $until, $save ) {
		$terms = count( $this->data['terms'] );
		$total = $this->total();

		wp_defer_term_counting( true );

		while ( $this->state['at'] < $total ) {
			$at   = $this->state['at'];
			$item = $at < $terms ? $this->data['terms'][ $at ] : $this->data['posts'][ $at - $terms ];

			// The server stopped twice at this item: leave it out.
			if ( $this->state['tries'] > 1 ) {
				/* translators: %s: name of a post or an image */
				$this->note( sprintf( __( 'Left out "%s": the server stopped while importing it.', 'mantrabrain-starter-sites' ), isset( $item['title'] ) ? $item['title'] : $item['name'] ) );
			} else {
				$this->state['tries']++;

				if ( false === call_user_func( $save, $this->state ) ) {
					break;
				}

				try {
					if ( $at < $terms ) {
						$this->term( $item );
					} else {
						$this->post( $item );
					}
				} catch ( \Throwable $error ) {
					// A fault of another plugin at one post is no reason to give up the rest.
					/* translators: 1: title of a post, 2: error */
					$this->note( sprintf( __( 'Could not import "%1$s": %2$s', 'mantrabrain-starter-sites' ), isset( $item['title'] ) ? $item['title'] : $item['name'], $error->getMessage() ) );
				}
			}

			$this->state['tries'] = 0;
			$this->state['at']++;

			if ( microtime( true ) > $until ) {
				break;
			}
		}

		wp_defer_term_counting( false );

		return $this->state['at'] >= $total;
	}

	/**
	 * @param string $text
	 */
	private function note( $text ) {
		$this->state['notes'][] = $text;
	}

	/**
	 * @param string $what
	 */
	private function count( $what ) {
		$this->state['counts'][ $what ] = isset( $this->state['counts'][ $what ] ) ? $this->state['counts'][ $what ] + 1 : 1;
	}

	/*
	 * Terms.
	 */

	/**
	 * @param array $term
	 */
	private function term( $term ) {
		$taxonomy = $term['taxonomy'];

		if ( 'nav_menu' === $taxonomy ) {
			if ( $this->parts['menus'] ) {
				$this->menu( $term );
			}
			return;
		}

		if ( Older::is_trip( $taxonomy ) ) {
			$this->place( $term );
			return;
		}

		if ( 'wp_theme' === $taxonomy || ! $this->taxonomy( $taxonomy ) ) {
			return;
		}

		$parent = 0;

		if ( $term['parent'] && is_taxonomy_hierarchical( $taxonomy ) ) {
			$found  = get_term_by( 'slug', $term['parent'], $taxonomy );
			$parent = $found ? (int) $found->term_id : 0;
		}

		$id = $this->make_term( $taxonomy, $term['name'], $term['slug'], $parent, $term['description'] );

		if ( ! $id ) {
			return;
		}

		if ( $term['id'] ) {
			$this->state['terms'][ $term['id'] ] = $id;
		}

		if ( get_term_meta( $id, Content::META, true ) ) {
			foreach ( $term['meta'] as $row ) {
				if ( isset( self::ID_META[ $row[0] ] ) ) {
					$this->state['later'][] = array( 'term', $id, $row[0], $row[1] );
				} elseif ( 0 !== strpos( $row[0], 'product_count_' ) ) {
					add_term_meta( $id, wp_slash( $row[0] ), wp_slash( self::unserialize( $this->rewrite( $row[1] ) ) ) );
				}
			}
		}
	}

	/**
	 * A destination or an activity of Yatra.
	 *
	 * @param array $term
	 */
	private function place( $term ) {
		if ( ! $this->parts['other'] ) {
			return;
		}

		list( $id, $is_new ) = Older::place( $term );

		$this->state['places'][ $term['taxonomy'] ][ $term['slug'] ] = $id;

		if ( ! $is_new ) {
			return;
		}

		$this->count( 'terms' );

		foreach ( $term['meta'] as $row ) {
			if ( $term['taxonomy'] . '_image_id' === $row[0] ) {
				$this->state['later'][] = array( $term['taxonomy'], $id, $row[0], $row[1] );
			}
		}
	}

	/**
	 * A trip of Yatra.
	 *
	 * @param array $post
	 */
	private function trip( $post ) {
		$image = function ( $old ) {
			return isset( $this->state['posts'][ $old ] ) ? $this->state['posts'][ $old ] : 0;
		};

		list( , $is_new ) = Older::trip( $post, $this->state['places'], $image, array( $this, 'rewrite' ) );

		$this->count( $is_new ? 'trip' : 'existing' );
	}

	/**
	 * Find a term, or make it.
	 *
	 * @param string $taxonomy
	 * @param string $name
	 * @param string $slug
	 * @param int    $parent
	 * @param string $description
	 * @return int 0 when it cannot be made.
	 */
	private function make_term( $taxonomy, $name, $slug, $parent = 0, $description = '' ) {
		$found = term_exists( $slug, $taxonomy );

		if ( $found ) {
			return (int) $found['term_id'];
		}

		$made = wp_insert_term(
			wp_slash( $name ),
			$taxonomy,
			array(
				'slug'        => $slug,
				'parent'      => $parent,
				'description' => wp_slash( $description ),
			)
		);

		if ( is_wp_error( $made ) ) {
			return 'term_exists' === $made->get_error_code() ? (int) $made->get_error_data() : 0;
		}

		$this->count( 'terms' );

		return (int) $made['term_id'];
	}

	/**
	 * Whether the taxonomy is there. Attributes of WooCommerce products are made when they are missing.
	 *
	 * @param string $taxonomy
	 * @return bool
	 */
	private function taxonomy( $taxonomy ) {
		if ( taxonomy_exists( $taxonomy ) ) {
			return true;
		}

		if ( 0 !== strpos( $taxonomy, 'pa_' ) || ! function_exists( 'wc_create_attribute' ) ) {
			return false;
		}

		$name = substr( $taxonomy, 3 );
		$made = wc_create_attribute( array( 'name' => ucwords( str_replace( '-', ' ', $name ) ), 'slug' => $name ) );

		if ( is_wp_error( $made ) ) {
			return false;
		}

		Extras::add( Content::record(), 'attribute', $made );

		// WooCommerce registers it itself from the next request on.
		register_taxonomy( $taxonomy, array( 'product' ), array( 'hierarchical' => true, 'show_ui' => false, 'query_var' => true, 'rewrite' => false ) );

		return true;
	}

	/**
	 * @param array $term
	 */
	private function menu( $term ) {
		$same = get_term_by( 'name', $term['name'], 'nav_menu' );

		if ( ! $same ) {
			$same = get_term_by( 'slug', $term['slug'], 'nav_menu' );
		}

		if ( $same && in_array( (int) $same->term_id, array_map( 'intval', $this->state['terms'] ), true ) ) {
			// The demo itself has two menus of this name. Nothing of the owner's is renamed.
			for ( $i = 2; get_term_by( 'name', $same->name . ' ' . $i, 'nav_menu' ); ) {
				++$i;
			}

			wp_update_term( $same->term_id, 'nav_menu', array( 'name' => wp_slash( $same->name . ' ' . $i ), 'slug' => sanitize_title( $same->name . ' ' . $i ) ) );
		} elseif ( $same ) {
			/* translators: 1: name of a menu, 2: its new name */
			$this->note( sprintf( __( 'Your menu "%1$s" is now called "%2$s".', 'mantrabrain-starter-sites' ), $same->name, Backup::set_menu_aside( $same ) ) );
		}

		$id = wp_create_nav_menu( wp_slash( $term['name'] ) );

		if ( ! is_wp_error( $id ) ) {
			$this->state['terms'][ $term['id'] ]        = (int) $id;
			$this->state['menus'][ $term['slug'] ]      = (int) $id;
			$this->count( 'menus' );
		}
	}

	/*
	 * Posts.
	 */

	/**
	 * @param array $post
	 */
	private function post( $post ) {
		$type = $post['type'];
		$part = self::part( $type );

		if ( in_array( $type, self::SKIP, true ) || 'auto-draft' === $post['status'] || empty( $this->parts[ $part ] ) ) {
			return;
		}

		if ( 'attachment' === $type ) {
			$this->attachment( $post );
			return;
		}

		if ( 'nav_menu_item' === $type ) {
			$this->menu_item( $post );
			return;
		}

		if ( Older::is_trip( $type ) ) {
			$this->trip( $post );
			return;
		}

		if ( ! post_type_exists( $type ) ) {
			$this->state['skipped'][ $type ] = isset( $this->state['skipped'][ $type ] ) ? $this->state['skipped'][ $type ] + 1 : 1;
			return;
		}

		$same = 'page' === $type ? $this->store_page( $post ) : 0;

		if ( ! $same ) {
			$same = post_exists( wp_slash( $post['title'] ), '', $post['date'], $type );
			$same = $same && 'trash' !== get_post_status( $same ) ? $same : 0;

			// The server stopped in the middle of this post: it has no categories and settings yet. Make it again.
			if ( $same && Content::record() && ! in_array( (int) $same, $this->state['posts'], true ) && get_post_meta( $same, Content::META, true ) === Content::record() ) {
				wp_delete_post( $same, true );
				$same = 0;
			}
		}

		if ( $same ) {
			$this->state['posts'][ $post['id'] ] = (int) $same;
			$this->count( 'existing' );
			return;
		}

		$parent = 0;

		if ( $post['parent'] ) {
			$parent = isset( $this->state['posts'][ $post['parent'] ] ) ? $this->state['posts'][ $post['parent'] ] : 0;
		}

		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'      => $type,
					'post_title'     => $post['title'],
					'post_content'   => $this->content( $post['content'] ),
					'post_excerpt'   => $this->rewrite( $post['excerpt'] ),
					'post_status'    => $post['status'],
					'post_name'      => $post['name'],
					'post_date'      => $post['date'],
					'post_date_gmt'  => $post['date_gmt'],
					'comment_status' => $post['comment'],
					'ping_status'    => $post['ping'],
					'post_parent'    => $parent,
					'menu_order'     => $post['order'],
					'post_password'  => $post['password'],
					'post_author'    => get_current_user_id(),
				)
			),
			true
		);

		if ( is_wp_error( $id ) ) {
			/* translators: 1: title of a post, 2: error */
			$this->note( sprintf( __( 'Could not import "%1$s": %2$s', 'mantrabrain-starter-sites' ), $post['title'], $id->get_error_message() ) );
			return;
		}

		$this->state['posts'][ $post['id'] ] = (int) $id;
		$this->count( $type );

		if ( $post['parent'] && ! $parent ) {
			$this->state['orphans'][ $id ] = $post['parent'];
		}

		if ( $post['sticky'] ) {
			stick_post( $id );
		}

		$this->post_terms( $id, $post['terms'] );
		$this->post_meta( $id, $post['meta'] );
		$this->comments( $id, $post['comments'] );
	}

	/**
	 * The page this site already uses as shop, cart, checkout or account page.
	 *
	 * @param array $post
	 * @return int
	 */
	private function store_page( $post ) {
		$name = str_replace( '-', '', $post['name'] );

		if ( 'ambikly' === Shop::active() ) {
			$names = array( 'shop' => 'shop', 'cart' => 'cart', 'checkout' => 'checkout', 'account' => 'account', 'myaccount' => 'account', 'thankyou' => 'thank_you', 'orderreceived' => 'thank_you' );
			$url   = isset( $names[ $name ] ) ? \Blocklify\Builder\Sites::ambikly_page( $names[ $name ] ) : '';

			return $url ? url_to_postid( $url ) : 0;
		}

		if ( function_exists( 'wc_get_page_id' ) && in_array( $name, array( 'shop', 'cart', 'checkout', 'myaccount' ), true ) ) {
			$id = (int) wc_get_page_id( $name );

			return $id > 0 && 'publish' === get_post_status( $id ) ? $id : 0;
		}

		return 0;
	}

	/**
	 * @param int   $id
	 * @param array $terms
	 */
	private function post_terms( $id, $terms ) {
		$set = array();

		foreach ( $terms as $term ) {
			list( $taxonomy, $slug, $name ) = $term;

			if ( ! $this->taxonomy( $taxonomy ) ) {
				continue;
			}

			$term_id = $this->make_term( $taxonomy, $name, $slug );

			if ( $term_id ) {
				$set[ $taxonomy ][] = $term_id;
			}
		}

		foreach ( $set as $taxonomy => $ids ) {
			wp_set_post_terms( $id, $ids, $taxonomy );
		}
	}

	/**
	 * @param int   $id
	 * @param array $rows
	 */
	private function post_meta( $id, $rows ) {
		foreach ( $rows as $row ) {
			list( $key, $value ) = $row;

			if ( in_array( $key, array( '_edit_lock', '_edit_last', '_wp_old_slug', '_wp_old_date', '_wp_attached_file', '_wp_attachment_metadata', '_wp_page_template_old', Content::META, Content::SEAL ), true ) ) {
				continue;
			}

			$key = (string) apply_filters( 'import_post_meta_key', $key, $id, array() );

			if ( ! $key ) {
				continue;
			}

			if ( isset( self::ID_META[ $key ] ) ) {
				$this->state['later'][] = array( 'post', $id, $key, $value );
				continue;
			}

			add_post_meta( $id, wp_slash( $key ), wp_slash( $this->rewrite_deep( self::unserialize( $value ) ) ) );
		}
	}

	/**
	 * @param int   $id
	 * @param array $comments
	 */
	private function comments( $id, $comments ) {
		$map = array();

		foreach ( $comments as $comment ) {
			if ( ! $comment['ok'] || ! in_array( $comment['type'], array( '', 'comment', 'review' ), true ) ) {
				continue;
			}

			$new = wp_insert_comment(
				wp_slash(
					array(
						'comment_post_ID'  => $id,
						'comment_author'   => $comment['author'],
						'comment_content'  => wp_kses_post( $comment['content'] ),
						'comment_date'     => $comment['date'],
						'comment_parent'   => isset( $map[ $comment['parent'] ] ) ? $map[ $comment['parent'] ] : 0,
						'comment_type'     => $comment['type'] ? $comment['type'] : 'comment',
						'comment_approved' => 1,
					)
				)
			);

			if ( $new ) {
				$map[ $comment['id'] ] = $new;

				foreach ( $comment['meta'] as $row ) {
					if ( 'rating' === $row[0] ) {
						add_comment_meta( $new, 'rating', (int) $row[1] );
					}
				}
			}
		}
	}

	/*
	 * Images.
	 */

	/**
	 * @param array $post
	 */
	private function attachment( $post ) {
		$url  = $post['file'] ? $post['file'] : $post['guid'];
		$done = self::find_image( $url );

		if ( ! $done ) {
			$is_again = $this->state['tries'] > 1;

			if ( $is_again ) {
				// The first try ended while the smaller sizes were made. Do without them.
				self::remove_half_images();
				add_filter( 'intermediate_image_sizes_advanced', '__return_empty_array', 99 );
				add_filter( 'big_image_size_threshold', '__return_false', 99 );
			}

			$done = self::fetch( $url, $post );

			// A short break in the connection should not cost a photo. When nothing comes at all, waiting twice each time helps nobody.
			if ( is_wp_error( $done ) && self::may_pass( $done ) && $this->state['misses'] < 3 ) {
				sleep( 2 );
				$done = self::fetch( $url, $post );
			}

			$this->state['misses'] = is_wp_error( $done ) && self::may_pass( $done ) ? $this->state['misses'] + 1 : 0;

			if ( $is_again ) {
				remove_filter( 'intermediate_image_sizes_advanced', '__return_empty_array', 99 );
				remove_filter( 'big_image_size_threshold', '__return_false', 99 );
			}

			if ( is_wp_error( $done ) ) {
				/* translators: 1: name of an image, 2: error */
				$this->note( sprintf( __( 'Could not fetch the image "%1$s": %2$s', 'mantrabrain-starter-sites' ), wp_basename( $url ), $done->get_error_message() ) );
				$this->count( 'failed' );
				return;
			}

			foreach ( $post['meta'] as $row ) {
				if ( '_wp_attachment_image_alt' === $row[0] ) {
					update_post_meta( $done, '_wp_attachment_image_alt', wp_slash( sanitize_text_field( $row[1] ) ) );
				}
			}

			$this->count( 'attachment' );
		} else {
			$this->count( 'existing' );
		}

		$this->state['posts'][ $post['id'] ]            = (int) $done;
		$this->state['urls'][ self::url_key( $url ) ] = (int) $done;
	}

	/**
	 * Whether the same request may work a moment later.
	 *
	 * @param \WP_Error $error
	 * @return bool
	 */
	private static function may_pass( $error ) {
		$data = $error->get_error_data();
		$code = is_array( $data ) && isset( $data['code'] ) ? (int) $data['code'] : 0;

		return 'no_answer' === $error->get_error_code() || 429 === $code || $code >= 500;
	}

	/**
	 * Images of this import that never got as far as knowing where they come from.
	 */
	private static function remove_half_images() {
		foreach ( Content::record() ? Content::ids( "p.post_type = 'attachment'", 0, Content::record() ) : array() as $id ) {
			if ( ! get_post_meta( $id, '_blocklify_ai_url', true ) ) {
				wp_delete_attachment( $id, true );
			}
		}
	}

	/**
	 * An address without what may differ between two copies of it.
	 *
	 * @param string $url
	 * @return string
	 */
	public static function url_key( $url ) {
		return preg_replace( '~^https?://|[?#].*$~i', '', $url );
	}

	/**
	 * An image that was fetched from this address before.
	 *
	 * @param string $url
	 * @return int
	 */
	public static function find_image( $url ) {
		$found = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'meta_key'       => '_blocklify_ai_url', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => self::url_key( $url ), // phpcs:ignore WordPress.DB.SlowDBQuery
				'fields'         => 'ids',
				'posts_per_page' => 1,
				'no_found_rows'  => true,
			)
		);

		return $found ? (int) $found[0] : 0;
	}

	/**
	 * Copy an image to the media library.
	 *
	 * @param string $url
	 * @param array  $post Title, content, excerpt and date, where known.
	 * @return int|\WP_Error
	 */
	public static function fetch( $url, $post = array() ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$name = sanitize_file_name( rawurldecode( wp_basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) );
		$type = wp_check_filetype( $name );

		if ( ! $type['type'] ) {
			return new \WP_Error( 'type', __( 'This type of file is not allowed on your site.', 'mantrabrain-starter-sites' ) );
		}

		Job::still_here();
		$file = download_url( $url, (int) Settings::get( 'import_timeout' ) );

		if ( is_wp_error( $file ) ) {
			// "cURL error 28: Operation timed out after 10001 milliseconds" helps nobody.
			return 'http_request_failed' === $file->get_error_code() ? new \WP_Error( 'no_answer', __( 'The server did not answer.', 'mantrabrain-starter-sites' ), $file->get_error_message() ) : $file;
		}

		$id = media_handle_sideload(
			array(
				'name'     => $name,
				'tmp_name' => $file,
			),
			0,
			null,
			wp_slash(
				array_filter(
					array(
						'post_title'   => isset( $post['title'] ) ? $post['title'] : '',
						'post_content' => isset( $post['content'] ) ? $post['content'] : '',
						'post_excerpt' => isset( $post['excerpt'] ) ? $post['excerpt'] : '',
						'post_date'    => isset( $post['date'] ) ? $post['date'] : '',
					)
				)
			)
		);

		if ( is_file( $file ) ) {
			wp_delete_file( $file );
		}

		if ( ! is_wp_error( $id ) ) {
			update_post_meta( $id, '_blocklify_ai_url', wp_slash( self::url_key( $url ) ) );
		}

		return $id;
	}

	/*
	 * Menus.
	 */

	/**
	 * @param array $post
	 */
	private function menu_item( $post ) {
		$menu = 0;

		foreach ( $post['terms'] as $term ) {
			if ( 'nav_menu' === $term[0] && isset( $this->state['menus'][ $term[1] ] ) ) {
				$menu = $this->state['menus'][ $term[1] ];
			}
		}

		if ( ! $menu || 'draft' === $post['status'] ) {
			return;
		}

		$meta = array();
		foreach ( $post['meta'] as $row ) {
			$meta[ $row[0] ] = $row[1];
		}

		$get    = static function ( $name ) use ( $meta ) {
			return isset( $meta[ '_menu_item_' . $name ] ) ? $meta[ '_menu_item_' . $name ] : '';
		};
		$type   = $get( 'type' );
		$object = (int) $get( 'object_id' );
		$url    = $get( 'url' );

		if ( 'taxonomy' === $type && isset( $this->state['terms'][ $object ] ) ) {
			$object = $this->state['terms'][ $object ];
		} elseif ( 'post_type' === $type && isset( $this->state['posts'][ $object ] ) ) {
			$object = $this->state['posts'][ $object ];
		} elseif ( 'custom' === $type || 'post_type_archive' === $type ) {
			$object = 0;
			$url    = $this->rewrite( $url );
		} else {
			// It points to something that was not imported.
			$this->state['skipped']['nav_menu_item'] = isset( $this->state['skipped']['nav_menu_item'] ) ? $this->state['skipped']['nav_menu_item'] + 1 : 1;
			return;
		}

		$parent  = (int) $get( 'menu_item_parent' );
		$classes = self::unserialize( $get( 'classes' ) );

		$id = wp_update_nav_menu_item(
			$menu,
			0,
			wp_slash(
				array(
					'menu-item-object-id'   => $object,
					'menu-item-object'      => $get( 'object' ),
					'menu-item-parent-id'   => isset( $this->state['items'][ $parent ] ) ? $this->state['items'][ $parent ] : 0,
					'menu-item-position'    => $post['order'],
					'menu-item-type'        => $type,
					'menu-item-title'       => $post['title'],
					'menu-item-url'         => $url,
					'menu-item-description' => $post['content'],
					'menu-item-attr-title'  => $post['excerpt'],
					'menu-item-target'      => $get( 'target' ),
					'menu-item-classes'     => is_array( $classes ) ? implode( ' ', array_filter( $classes, 'is_string' ) ) : '',
					'menu-item-xfn'         => $get( 'xfn' ),
					'menu-item-status'      => 'publish',
				)
			)
		);

		if ( ! is_wp_error( $id ) ) {
			$this->state['items'][ $post['id'] ] = (int) $id;
			$this->count( 'nav_menu_item' );

			if ( $parent && ! isset( $this->state['items'][ $parent ] ) ) {
				$this->state['orphans'][ $id ] = $parent;
			}
		}
	}

	/*
	 * Links.
	 */

	/**
	 * Connect what points to something that was made later.
	 */
	public function connect() {
		foreach ( $this->state['orphans'] as $child => $parent ) {
			if ( isset( $this->state['items'][ $parent ] ) ) {
				update_post_meta( $child, '_menu_item_menu_item_parent', (string) $this->state['items'][ $parent ] );
			} elseif ( isset( $this->state['posts'][ $parent ] ) ) {
				wp_update_post( array( 'ID' => $child, 'post_parent' => $this->state['posts'][ $parent ] ) );
			}
		}

		foreach ( $this->state['later'] as $row ) {
			list( $where, $id, $key, $value ) = $row;

			$value = $this->map_ids( self::unserialize( $value ) );

			if ( $value && 'post' !== $where && 'term' !== $where ) {
				Older::place_image( $where, $id, (int) $value );
			} elseif ( $value ) {
				update_metadata( $where, $id, $key, wp_slash( $value ) );
			}
		}

		$this->state['orphans'] = array();
		$this->state['later']   = array();
	}

	/**
	 * New ids for old ones; what was not imported is left out.
	 *
	 * @param mixed  $value An id, a list with commas, or an array.
	 * @param string $kind  posts or terms.
	 * @return mixed
	 */
	public function map_ids( $value, $kind = 'posts' ) {
		$map = $this->state[ $kind ];

		if ( is_array( $value ) ) {
			return array_values(
				array_filter(
					array_map(
						static function ( $id ) use ( $map ) {
							return is_scalar( $id ) && isset( $map[ (int) $id ] ) ? $map[ (int) $id ] : 0;
						},
						$value
					)
				)
			);
		}

		if ( ! preg_match( '/^[\d,\s]+$/', (string) $value ) ) {
			return $value;
		}

		$ids = array();
		foreach ( explode( ',', $value ) as $id ) {
			if ( isset( $map[ (int) $id ] ) ) {
				$ids[] = $map[ (int) $id ];
			}
		}

		return implode( ',', $ids );
	}

	/**
	 * Content of a post with its new links and ids.
	 *
	 * @param string $text
	 * @return string
	 */
	public function content( $text ) {
		$text  = $this->rewrite( $text );
		$posts = $this->state['posts'];
		$new   = static function ( $m ) use ( $posts ) {
			return $m[1] . ( isset( $posts[ (int) $m[2] ] ) ? $posts[ (int) $m[2] ] : $m[2] );
		};

		$text = preg_replace_callback( '/(\bwp-image-|\battachment_)(\d+)/', $new, $text );

		// Ids in the settings of the image blocks and of synced patterns.
		$text = preg_replace_callback(
			'~<!-- wp:(?:image|cover|media-text|file|video|audio|gallery|block)\s+\{.*?\}\s+/?-->~s',
			function ( $m ) use ( $new ) {
				$block = preg_replace_callback( '/("(?:id|mediaId|ref)":)(\d+)/', $new, $m[0] );

				return preg_replace_callback(
					'/("ids":\[)([\d,]+)/',
					function ( $m ) {
						return $m[1] . $this->map_ids( $m[2] );
					},
					$block
				);
			},
			$text
		);

		$text = self::map_blocks( $text, 'navigation(?:-link|-submenu)?', array( 'id' => $posts, 'ref' => $posts ) );

		if ( isset( $this->state['shop'] ) ) {
			$shop = $this->state['shop'];
			$text = self::map_blocks( $text, 'ambikly/[a-z-]+', array( 'category' => $shop['category'], 'productId' => $shop['product'], 'product' => $shop['product'] ) );
			$text = preg_replace_callback(
				'~(<!-- wp:ambikly/[a-z-]+\s+\{[^}]*"ids":")([\d,\s]+)~',
				static function ( $m ) use ( $shop ) {
					$new = array();

					// Without the ones that were left out: their numbers may belong to other products here.
					foreach ( array_map( 'intval', explode( ',', $m[2] ) ) as $id ) {
						if ( isset( $shop['product'][ $id ] ) ) {
							$new[] = $shop['product'][ $id ];
						}
					}

					return $m[1] . implode( ',', $new );
				},
				$text
			);
		}

		$text = preg_replace_callback( '/(\[contact-form-7\b[^\]]*?\bid=["\']?)(\d+)(?![\w])/', $new, $text );

		return preg_replace_callback(
			'/(\[gallery[^\]]*\bids=["\'])([\d,\s]+)/',
			function ( $m ) {
				return $m[1] . $this->map_ids( $m[2] );
			},
			$text
		);
	}

	/**
	 * New ids in the settings of certain blocks.
	 *
	 * @param string  $text
	 * @param string  $names Pattern for the names of the blocks.
	 * @param array[] $maps  Setting => old id => new id.
	 * @return string
	 */
	private static function map_blocks( $text, $names, $maps ) {
		return preg_replace_callback(
			'~<!-- wp:' . $names . '\s+\{.*?\}\s+/?-->~s',
			static function ( $m ) use ( $maps ) {
				if ( false !== strpos( $m[0], '"kind":"taxonomy"' ) ) {
					return $m[0];
				}

				return preg_replace_callback(
					'/"(' . implode( '|', array_keys( $maps ) ) . ')":(\d+)/',
					static function ( $n ) use ( $maps ) {
						return '"' . $n[1] . '":' . ( isset( $maps[ $n[1] ][ (int) $n[2] ] ) ? $maps[ $n[1] ][ (int) $n[2] ] : $n[2] );
					},
					$m[0]
				);
			},
			$text
		);
	}

	/**
	 * Links to the demo become links to this site.
	 *
	 * @param string $text
	 * @return string
	 */
	public function rewrite( $text ) {
		if ( ! is_string( $text ) || false === strpos( $text, 'http' ) ) {
			return $text;
		}

		// Images, also in JSON, where the slashes are escaped.
		$text = preg_replace_callback(
			'~https?:(\\\\?/)\1[^\s"\'<>()\\\\]+(?:\\\\/[^\s"\'<>()\\\\]+)*~i',
			function ( $m ) {
				$escaped = '/' !== $m[1];
				$url     = $escaped ? str_replace( '\/', '/', $m[0] ) : $m[0];

				if ( false === strpos( $url, '/uploads/' ) ) {
					return $m[0];
				}

				$new = $this->image_url( $url );

				return $new ? ( $escaped ? str_replace( '/', '\/', $new ) : $new ) : $m[0];
			},
			$text
		);

		$host = self::url_key( $this->data['url'] );

		if ( ! $host ) {
			return $text;
		}

		// The shop is filtered by the number of a category, which is another one here.
		if ( ! empty( $this->state['shop']['category'] ) ) {
			$groups = $this->state['shop']['category'];
			$text   = preg_replace_callback(
				'~(https?:(?:\\\\?/){2}' . str_replace( '/', '\\\\?/', preg_quote( $host, '~' ) ) . '[^\s"\'<>]*?(?:\?|&|&amp;|&#038;)category=)(\d+)~i',
				static function ( $m ) use ( $groups ) {
					return $m[1] . ( isset( $groups[ (int) $m[2] ] ) ? $groups[ (int) $m[2] ] : $m[2] );
				},
				$text
			);
		}

		$home = untrailingslashit( home_url() );

		foreach ( array( '/', '\/' ) as $slash ) {
			$from = str_replace( '/', $slash, '//' . $host );
			$text = preg_replace(
				'~https?:' . preg_quote( $from, '~' ) . '(?!' . preg_quote( $slash . 'wp-content', '~' ) . ')(?=[/\\\\"\'?#\s<&]|$)~i',
				str_replace( '\\', '\\\\', str_replace( '/', $slash, $home ) ),
				$text
			);
		}

		return $text;
	}

	/**
	 * @param mixed $value
	 * @return mixed
	 */
	public function rewrite_deep( $value ) {
		return map_deep( $value, array( $this, 'rewrite' ) );
	}

	/**
	 * Where an image of the demo is on this site.
	 *
	 * @param string $url
	 * @return string Empty when it was not imported.
	 */
	private function image_url( $url ) {
		$key  = self::url_key( $url );
		$urls = $this->state['urls'];

		if ( isset( $urls[ $key ] ) ) {
			return (string) wp_get_attachment_url( $urls[ $key ] );
		}

		// A smaller size of an image, for example photo-300x200.jpg.
		if ( ! preg_match( '/-(\d+)x(\d+)(\.\w+)$/', $key, $size ) ) {
			return '';
		}

		$base = substr( $key, 0, -strlen( $size[0] ) );

		foreach ( array( $base . $size[3], $base . '-scaled' . $size[3] ) as $full ) {
			if ( isset( $urls[ $full ] ) ) {
				$image = wp_get_attachment_image_src( $urls[ $full ], array( (int) $size[1], (int) $size[2] ) );

				return $image ? $image[0] : (string) wp_get_attachment_url( $urls[ $full ] );
			}
		}

		return '';
	}

	/**
	 * Unserialize data of another site, without ever making objects from it.
	 *
	 * @param mixed $value
	 * @return mixed The data, or the value as it was when it holds an object.
	 */
	public static function unserialize( $value ) {
		if ( ! is_string( $value ) || ! is_serialized( $value ) ) {
			return $value;
		}

		// A plain list with names, as WordPress keeps the header image, can do nothing by itself. Every other object can.
		$plain = array( 'allowed_classes' => array( 'stdClass' ) );
		$data  = @unserialize( trim( $value ), $plain ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions, WordPress.PHP.NoSilencedErrors

		if ( false === $data && 'b:0;' !== trim( $value ) ) {
			$data = @unserialize( self::mend( trim( $value ) ), $plain ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions, WordPress.PHP.NoSilencedErrors

			if ( false === $data ) {
				return '';
			}
		}

		return is_object( $data ) || self::has_object( $data ) ? '' : $data;
	}

	/**
	 * Whether there is an object of a class somewhere in it, however deep.
	 *
	 * @param mixed $data
	 * @return bool
	 */
	private static function has_object( $data ) {
		if ( is_object( $data ) && 'stdClass' !== get_class( $data ) ) {
			return true;
		}

		foreach ( is_array( $data ) || is_object( $data ) ? (array) $data : array() as $item ) {
			if ( ( is_array( $item ) || is_object( $item ) ) && self::has_object( $item ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Right lengths of the texts in serialized data. A file whose line ends were changed on the way, for example by Git, has
	 * texts that are shorter than they say, and PHP refuses all of it.
	 *
	 * @param string $value
	 * @return string
	 */
	private static function mend( $value ) {
		$mended = preg_replace_callback(
			'/\bs:\d+:"(.*?)";(?=[}]|[abdis]:|[NO][;:]|$)/s',
			static function ( $m ) {
				return 's:' . strlen( $m[1] ) . ':"' . $m[1] . '";';
			},
			$value
		);

		return is_string( $mended ) ? $mended : $value;
	}
}
