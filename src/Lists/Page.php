<?php
/**
 * The page of an entry, and the page of a whole list where the website has none of its own.
 *
 * Both work in the header and footer of a launched website and in those of the theme. A theme that brings a template for
 * a list, or an owner who made one in the site editor, goes first.
 *
 * @package Mantrio
 */

namespace Mantrio\Lists;

use Mantrio\Builder\Frame;
use Mantrio\Builder\Preview;
use Mantrio\Forms\Form;

defined( 'ABSPATH' ) || exit;

/**
 * Page class.
 */
final class Page {

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_filter( 'mantrio_frame_site', array( __CLASS__, 'site' ), 10, 2 );
		add_filter( 'mantrio_frame_template', array( __CLASS__, 'own_template' ) );
		add_filter( 'template_include', array( __CLASS__, 'template' ), 96 );
		add_action( 'pre_get_posts', array( __CLASS__, 'query' ) );
		add_action( 'template_redirect', array( __CLASS__, 'redirect' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 25 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
		add_action( 'wp_head', array( __CLASS__, 'head' ), 2 );
		add_filter( 'get_the_archive_title', array( __CLASS__, 'archive_title' ) );
	}

	/**
	 * "Jobs", not "Archives: Jobs", where a theme prints the title.
	 *
	 * @param string $title
	 * @return string
	 */
	public static function archive_title( $title ) {
		$list = is_post_type_archive() || is_tax() ? self::current() : null;

		return $list ? esc_html( is_tax() ? html_entity_decode( single_term_title( '', false ), ENT_QUOTES, 'UTF-8' ) : $list['many'] ) : $title;
	}

	/**
	 * The list this request is about.
	 *
	 * @return array|null
	 */
	public static function current() {
		if ( ! did_action( 'wp' ) || Preview::is_on() ) {
			return null;
		}
		if ( is_singular() ) {
			return Lists::of_type( (string) get_post_type( get_queried_object_id() ) );
		}
		if ( is_post_type_archive() ) {
			$type = get_query_var( 'post_type' );

			return Lists::of_type( (string) ( is_array( $type ) ? reset( $type ) : $type ) );
		}

		$term = is_tax() ? get_queried_object() : null;

		return $term instanceof \WP_Term && preg_match( '/^(mantrio_.+)_group$/', $term->taxonomy, $m ) ? Lists::of_type( $m[1] ) : null;
	}

	/*
	 * Template.
	 */

	/**
	 * Entries stand in the website that shows their list, also when the rest of the site keeps its theme.
	 *
	 * @param string  $id
	 * @param array[] $sites
	 * @return string
	 */
	public static function site( $id, $sites ) {
		$list = '' === $id ? self::current() : null;

		return $list && isset( $sites[ $list['site'] ] ) ? $list['site'] : $id;
	}

	/**
	 * @param string $file
	 * @return string
	 */
	public static function own_template( $file ) {
		return self::current() ? MANTRIO_DIR . 'templates/list.php' : $file;
	}

	/**
	 * @param string $template
	 * @return string
	 */
	public static function template( $template ) {
		$list = is_embed() || Frame::is_own() ? null : self::current();

		if ( ! $list ) {
			return $template;
		}

		// A template that was made just for this list goes first.
		$name = isset( $GLOBALS['_wp_current_template_id'] ) && wp_is_block_theme() ? (string) $GLOBALS['_wp_current_template_id'] : wp_basename( $template );

		return false !== strpos( $name, Lists::type( $list['id'] ) ) ? $template : MANTRIO_DIR . 'templates/list.php';
	}

	/**
	 * Many themes print the title in their header. Then it does not stand below a second time.
	 *
	 * @param string $main
	 * @param string $header What the theme printed.
	 * @return string
	 */
	public static function one_title( $main, $header ) {
		if ( ! preg_match( '/<h1>(.*?)<\/h1>/s', $main, $title ) ) {
			return $main;
		}

		$body  = (string) strstr( $header, '<body' );
		$plain = static function ( $text ) {
			return trim( preg_replace( '/\s+/', ' ', wptexturize( html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' ) ) ) );
		};

		preg_match_all( '/<(h[1-6]|div|p|span)\b([^>]*)>((?:(?!<\/?(?:div|p|h[1-6])\b).)*)<\/\1>/s', $body, $found, PREG_SET_ORDER );

		foreach ( $found as $one ) {
			$is_heading = 'h' === $one[1][0];

			if ( ( $is_heading || false !== strpos( $one[2], 'title' ) ) && '' !== $plain( $title[1] ) && false !== mb_stripos( $plain( $one[3] ), $plain( $title[1] ) ) ) {
				return str_replace( $title[0], 'h1' === $one[1] ? '' : '<h1 class="mantrio-hide">' . $title[1] . '</h1>', $main );
			}
		}

		return $main;
	}

	/**
	 * The list asks for its entries itself.
	 *
	 * @param \WP_Query $query
	 */
	public static function query( $query ) {
		if ( is_admin() || ! $query->is_main_query() || $query->is_singular() || $query->is_feed() ) {
			return;
		}

		foreach ( array_keys( Lists::all() ) as $id ) {
			if ( $query->is_post_type_archive( Lists::type( $id ) ) || $query->is_tax( Lists::taxonomy( $id ) ) ) {
				$query->set( 'posts_per_page', 1 );
				$query->set( 'update_post_meta_cache', false );
				$query->set( 'update_post_term_cache', false );
			}
		}
	}

	/**
	 * Pages of the list have addresses of their own.
	 */
	public static function redirect() {
		// A form sends its empty fields along. Without them the address is short enough to pass on.
		$empty = array();
		foreach ( $_GET as $name => $value ) { // phpcs:ignore WordPress.Security -- Only looks whether there is something.
			if ( 0 === strpos( (string) $name, 'l_' ) && ( '' === $value || ( is_array( $value ) && ! array_filter( $value, 'is_array' ) && ! array_filter( $value, 'strlen' ) ) ) ) {
				$empty[] = $name;
			}
		}
		if ( $empty && isset( $_SERVER['REQUEST_URI'], $_SERVER['REQUEST_METHOD'] ) && 'GET' === $_SERVER['REQUEST_METHOD'] ) {
			wp_safe_redirect( remove_query_arg( $empty, esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) ), 302 );
			exit;
		}

		if ( is_404() ) {
			// The address in front of every entry leads to the page that shows them all.
			$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH ), '/' );
			$home = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
			$path = '' !== $home && 0 === strpos( $path, $home . '/' ) ? substr( $path, strlen( $home ) + 1 ) : $path;

			foreach ( Lists::all() as $list ) {
				if ( $list['live'] && $list['page'] && $path === $list['slug'] && Lists::url( $list ) ) {
					wp_safe_redirect( Lists::url( $list ), 302 );
					exit;
				}
			}
		}

		$list = is_paged() && ! is_feed() ? self::current() : null;

		if ( $list ) {
			wp_safe_redirect( is_tax() ? get_term_link( get_queried_object() ) : Lists::url( $list ), 301 );
			exit;
		}
	}

	/**
	 * @param string[] $classes
	 * @return string[]
	 */
	public static function body_class( $classes ) {
		if ( self::current() ) {
			$classes[] = 'mantrio-list-page';
		}

		return $classes;
	}

	/**
	 * Style sheets.
	 */
	public static function enqueue() {
		if ( ! self::current() ) {
			return;
		}

		Block::enqueue();
		wp_enqueue_style( 'mantrio-form' );
		$css = Block::read_css( 'list-entry.css' );

		if ( Frame::is_own() ) {
			// A block theme gives these to its own pages only.
			$css = ( wp_is_block_theme() ? wp_get_global_stylesheet( array( 'variables', 'presets' ) ) : '' ) . $css;
		} else {
			$css .= '.mantrio-list-page{overflow-x:clip}.mantrio-list-page .mantrio-one{width:100vw;max-width:none;margin:0 calc(50% - 50vw);clear:both;float:none;flex:none}'
				. '.mantrio-list-page :has(.mantrio-one):not(body):not(#page):not(.site):not(.wp-site-blocks){padding-top:0!important;padding-bottom:0!important;margin-top:0!important;margin-bottom:0!important}';
		}

		wp_add_inline_style( Block::STYLE, $css );
	}

	/*
	 * Search engines.
	 */

	/**
	 * Samples are nobody's business but the owner's.
	 *
	 * @param array $robots
	 * @return array
	 */
	public static function robots( $robots ) {
		if ( is_singular() && self::current() && get_post_meta( get_queried_object_id(), Entries::SAMPLE, true ) ) {
			$robots['noindex'] = true;
		}

		return $robots;
	}

	/**
	 * Description and facts of an entry.
	 */
	public static function head() {
		$list = is_singular() ? self::current() : null;

		if ( ! $list || post_password_required( get_queried_object_id() ) ) {
			return;
		}

		$post = get_queried_object();
		$text = self::summary( $post, $list );

		if ( $text && ! \Mantrio\News\Article::has_seo() ) {
			echo '<meta name="description" content="' . esc_attr( $text ) . '">' . "\n";
		}
		if ( ! \Mantrio\News\Article::has_seo() ) {
			\Mantrio\Builder\Meta::tags( \Mantrio\News\Article::plain( get_the_title( $post ) ), $text, get_permalink( $post ), \Mantrio\News\Article::photo( (int) get_post_thumbnail_id( $post ) ) );
		}

		$data = Schema::of( Entries::item( $post->ID, $list ), $list, $post );
		$back = Lists::url( $list );

		if ( $back && ! \Mantrio\News\Article::has_seo() ) {
			$url = get_permalink( $post );
			$way = array(
				array( \Mantrio\News\Article::plain( get_bloginfo( 'name', 'raw' ) ), home_url( '/' ) ),
				array( $list['many'], $back ),
				array( \Mantrio\News\Article::plain( get_the_title( $post ) ), $url ),
			);
			echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org' ) + \Mantrio\Builder\Meta::path( $way, $url ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON.
		}
		if ( $data ) {
			echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON.
		}
	}

	/**
	 * @param \WP_Post $post
	 * @param array    $list
	 * @return string
	 */
	private static function summary( $post, $list ) {
		$text = '' !== $post->post_excerpt ? $post->post_excerpt : excerpt_remove_blocks( strip_shortcodes( $post->post_content ) );
		$text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( str_replace( '<', ' <', $text ) ) ) );

		return mb_strlen( $text ) > 158 ? preg_replace( '/\s+\S*$/u', '', mb_substr( $text, 0, 156 ) ) . '…' : $text;
	}

	/*
	 * Pieces of the page of an entry.
	 */

	/**
	 * All photos, the main one first.
	 *
	 * @param array $item
	 * @param array $list
	 * @return int[]
	 */
	public static function photos( $item, $list ) {
		$ids = $item['photo'] ? array( $item['photo'] ) : array();

		foreach ( $list['fields'] as $key => $field ) {
			if ( in_array( $field['type'], array( 'photo', 'gallery' ), true ) ) {
				$ids = array_merge( $ids, array_map( 'intval', array_filter( (array) $item['values'][ $key ] ) ) );
			}
		}

		$ids = array_values( array_unique( $ids ) );
		_prime_post_caches( $ids, false, true );

		return array_values( array_filter( $ids, 'wp_attachment_is_image' ) );
	}

	/**
	 * The photos, each one large at an address of its own. Works with links alone.
	 *
	 * @param int[]  $ids
	 * @param string $title
	 * @return string
	 */
	public static function gallery( $ids, $title ) {
		if ( ! $ids ) {
			return '';
		}

		$count = count( $ids );
		$shown = $count > 4 ? 5 : ( $count > 2 ? 3 : $count );
		$small = '';
		$large = '';

		foreach ( $ids as $i => $id ) {
			$n   = $i + 1;
			$alt = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
			/* translators: 1: number of a photo, 2: number of all photos */
			$name = sprintf( __( 'Photo %1$d of %2$d', 'mantrabrain-starter-sites' ), $n, $count );

			if ( $i < $shown ) {
				$small .= '<a href="#photo-' . $n . '" aria-label="' . esc_attr( $name . ( $alt ? ': ' . $alt : '' ) ) . '">'
					. wp_get_attachment_image( $id, $i ? 'medium_large' : 'large', false, array( 'alt' => '', 'sizes' => $i ? '(max-width:700px) 34vw, 300px' : '(max-width:700px) 100vw, 780px' ) + ( $i ? array() : array( 'loading' => false, 'fetchpriority' => 'high' ) ) )
					. ( $shown === $n && $count > $shown ? '<span class="mantrio-photos__more">' . esc_html( sprintf( /* translators: %d: number of photos */ __( 'All %d photos', 'mantrabrain-starter-sites' ), $count ) ) . '</span>' : '' ) . '</a>';
			}

			$large .= '<figure class="mantrio-photo" id="photo-' . $n . '">' . wp_get_attachment_image( $id, 'full', false, array( 'alt' => $alt ? $alt : $title, 'loading' => 'lazy', 'sizes' => '100vw' ) )
				. '<figcaption>' . esc_html( $name ) . '</figcaption>'
				. ( $n > 1 ? '<a class="is-before" href="#photo-' . $i . '">' . \Mantrio\Design\Classes::svg( 'arrow-left', 24 ) . '<span class="mantrio-hide">' . esc_html__( 'Photo before', 'mantrabrain-starter-sites' ) . '</span></a>' : '' )
				. ( $n < $count ? '<a class="is-next" href="#photo-' . ( $n + 1 ) . '">' . \Mantrio\Design\Classes::svg( 'arrow-right', 24 ) . '<span class="mantrio-hide">' . esc_html__( 'Next photo', 'mantrabrain-starter-sites' ) . '</span></a>' : '' )
				. '<a class="is-close" href="#photos">' . \Mantrio\Design\Classes::svg( 'x', 24 ) . '<span class="mantrio-hide">' . esc_html__( 'Close', 'mantrabrain-starter-sites' ) . '</span></a></figure>';
		}

		return '<div class="mantrio-photos is-' . $shown . '" id="photos">' . $small . '</div>' . $large;
	}

	/**
	 * The facts, as a list of names and values.
	 *
	 * @param array    $item
	 * @param array    $list
	 * @param string[] $not  Fields that stand elsewhere.
	 * @return string
	 */
	public static function facts( $item, $list, $not = array() ) {
		$html = $item['group'] ? '<div><dt>' . esc_html( $list['group'] ) . '</dt><dd>' . implode(
			', ',
			array_map(
				static function ( $term ) {
					$url = get_term_link( $term );

					return is_wp_error( $url ) ? esc_html( $term->name ) : '<a href="' . esc_url( $url ) . '">' . esc_html( html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ) ) . '</a>';
				},
				$item['groups']
			)
		) . '</dd></div>' : '';

		foreach ( $list['fields'] as $key => $field ) {
			if ( in_array( $field['type'], array( 'photo', 'gallery', 'long', 'link' ), true ) || in_array( $key, $not, true ) ) {
				continue;
			}

			$value = Values::html( $item['values'][ $key ], Values::beside_label( $field ), $list );

			if ( '' !== $value ) {
				$html .= '<div><dt>' . esc_html( $field['label'] ) . '</dt><dd>' . $value . ( 'place' === $field['type'] ? ' <a class="mantrio-map" href="' . esc_url( 'https://www.openstreetmap.org/search?query=' . rawurlencode( $item['values'][ $key ] ) ) . '" rel="noopener nofollow">' . esc_html__( 'Map', 'mantrabrain-starter-sites' ) . '</a>' : '' ) . '</dd></div>';
			}
		}

		return $html ? '<dl class="mantrio-facts">' . $html . '</dl>' : '';
	}

	/**
	 * Longer texts, each with its title. Lines of a recipe are a list.
	 *
	 * @param array $item
	 * @param array $list
	 * @return string
	 */
	public static function texts( $item, $list ) {
		$html = '';

		foreach ( $list['fields'] as $key => $field ) {
			$value = 'long' === $field['type'] ? $item['values'][ $key ] : '';

			if ( '' === $value ) {
				continue;
			}

			$tag   = 'recipe' === $list['kind'] && in_array( $key, array( 'ingredients', 'steps' ), true ) ? ( 'steps' === $key ? 'ol' : 'ul' ) : '';
			$html .= '<section class="mantrio-one__more"><h2>' . esc_html( $field['label'] ) . '</h2>'
				. ( $tag ? "<$tag><li>" . implode( '</li><li>', array_map( 'esc_html', self::lines( $value ) ) ) . "</li></$tag>" : '<p>' . nl2br( esc_html( $value ) ) . '</p>' ) . '</section>';
		}

		return $html;
	}

	/**
	 * @param string $text
	 * @return string[]
	 */
	public static function lines( $text ) {
		return array_values( array_filter( array_map( 'trim', explode( "\n", $text ) ), 'strlen' ) );
	}

	/**
	 * Links of an entry as buttons: apply, tickets, website.
	 *
	 * @param array $item
	 * @param array $list
	 * @return string
	 */
	public static function links( $item, $list ) {
		$html = '';

		foreach ( $list['fields'] as $key => $field ) {
			if ( 'link' === $field['type'] && '' !== $item['values'][ $key ] ) {
				$html .= '<a class="mantrio-one__link" href="' . esc_url( $item['values'][ $key ] ) . '" rel="noopener">' . esc_html( $field['label'] ) . '</a>';
			}
		}

		return $html;
	}

	/**
	 * The contact form, which already says what it is about.
	 *
	 * @param array $item
	 * @param array $list
	 * @return string
	 */
	public static function ask( $item, $list ) {
		if ( '' === $list['ask'] ) {
			return '';
		}

		return '<section class="mantrio-ask" aria-labelledby="mantrio-ask"><h2 id="mantrio-ask">' . esc_html( $list['ask'] ) . '</h2>' . Form::render(
			array(
				'button'  => '',
				'thanks'  => '',
				'phone'   => true,
				'email'   => '',
				/* translators: %s: name of an entry, for example of a house */
				'message' => sprintf( __( 'Hello, I have a question about "%s".', 'mantrabrain-starter-sites' ), $item['title'] ) . "\n\n",
			)
		) . '</section>';
	}

	/**
	 * Entries of the same category; when there are none, the newest.
	 *
	 * @param array $item
	 * @param array $list
	 * @return string
	 */
	public static function similar( $item, $list ) {
		$args = array( 'not' => $item['id'], 'count' => 3, 'order' => 'newest' );
		$ids  = $item['groups'] ? Index::find( $list, $args + array( 'group' => $item['groups'][0]->term_id ) )['ids'] : array();

		if ( count( $ids ) < 3 ) {
			$ids = array_slice( array_unique( array_merge( $ids, Index::find( $list, $args )['ids'] ) ), 0, 3 );
		}
		if ( ! $ids ) {
			return '';
		}

		$fields = array_keys( array_filter( wp_list_pluck( $list['fields'], 'card' ) ) );
		$url    = Lists::url( $list );

		return '<section class="mantrio-one__similar"><div class="mantrio-one__row"><h2>' . esc_html( __( 'See also', 'mantrabrain-starter-sites' ) ) . '</h2>' . ( $url ? '<a href="' . esc_url( $url ) . '">' . esc_html__( 'See all', 'mantrabrain-starter-sites' ) . '</a>' : '' ) . '</div><div class="mantrio-list">'
			. Block::entries( Entries::items( $ids, $list ), $list, $list['photo'] ? 'cards' : 'rows', $fields, 3 ) . '</div></section>';
	}

	/**
	 * Whether the entry is over, and since when.
	 *
	 * @param array $item
	 * @param array $list
	 * @return string Date, or nothing.
	 */
	public static function over( $item, $list ) {
		if ( ! $list['over'] ) {
			return '';
		}

		$date = $item['values'][ $list['over'] ];

		foreach ( '' === $date ? $list['fields'] : array() as $key => $field ) {
			if ( 'date' === $field['type'] && '' !== $item['values'][ $key ] ) {
				$date = $item['values'][ $key ];
				break;
			}
		}

		return '' !== $date && $date < wp_date( 'Y-m-d' ) ? Values::plain( $date, array( 'type' => 'date' ), $list ) : '';
	}
}
