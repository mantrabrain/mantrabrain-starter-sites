<?php
/**
 * The posts of the site inside the sections for news, magazines and blogs.
 *
 * The sections are lists of WordPress itself (core/query). This class only helps them: no story stands twice on a page, a
 * pinned story comes first, and the database is asked less. Without the plugin the lists go on working.
 *
 * @package Mantrio
 */

namespace Mantrio\News;

use Mantrio\Builder\Frame;
use Mantrio\Builder\Preview;
use Mantrio\Patterns\Library;

defined( 'ABSPATH' ) || exit;

/**
 * Stories class.
 */
final class Stories {

	/**
	 * Stands in the header until the visit, because the header is drawn long before.
	 */
	const TODAY   = '<!--mantrio:today-->';
	const NOTHING = '<!--mantrio:nothing-->';

	/**
	 * Posts this page has shown so far.
	 *
	 * @var int[]
	 */
	private static $shown = array();

	/**
	 * What was shown before a list began, by list. The page numbers of a list ask again and have to get the same answer.
	 *
	 * @var array[]
	 */
	private static $before = array();

	/**
	 * Posts each list has shown.
	 *
	 * @var array[]
	 */
	private static $lists = array();

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_filter( 'query_loop_block_query_vars', array( __CLASS__, 'query' ), 10, 2 );
		add_action( 'the_post', array( __CLASS__, 'seen' ), 10, 2 );
		add_filter( 'render_block_core/query', array( __CLASS__, 'nothing' ), 10, 2 );
		add_filter( 'render_block_core/group', array( __CLASS__, 'without_nothing' ), 10, 2 );
		add_filter( 'render_block_core/query-pagination', array( __CLASS__, 'stay' ), 10, 3 );
		add_action( 'edited_category', array( Frame::class, 'forget' ), 10, 0 );
		add_action( 'delete_category', array( Frame::class, 'forget' ), 10, 0 );
		add_action( 'edited_term_taxonomy', array( __CLASS__, 'counted' ), 10, 2 );
	}

	/*
	 * Categories.
	 */

	/**
	 * Categories with posts, the largest first. The one for posts without a category only counts when it is alone.
	 *
	 * @return \WP_Term[]
	 */
	public static function topics() {
		if ( Examples::topics() ) {
			return Examples::topics();
		}

		$terms = get_terms( array( 'taxonomy' => 'category', 'orderby' => 'count', 'order' => 'DESC', 'hide_empty' => true, 'number' => 50 ) );
		$terms = is_array( $terms ) ? $terms : array();
		$named = array_filter(
			$terms,
			static function ( $term ) {
				return (int) get_option( 'default_category' ) !== $term->term_id || 'uncategorized' !== $term->slug;
			}
		);

		return array_values( $named ? $named : $terms );
	}

	/**
	 * A field for a category holds an ID, 0 for all, or top:1 for the largest one, which starter sites use.
	 *
	 * @param mixed  $value
	 * @param string $taxonomy
	 * @return int|string
	 */
	public static function clean( $value, $taxonomy = 'category' ) {
		if ( is_string( $value ) && preg_match( '/^top:[1-9]$/', $value ) ) {
			return $value;
		}

		if ( is_numeric( $value ) ) {
			return $value > 0 && ( ! taxonomy_exists( $taxonomy ) || term_exists( (int) $value, $taxonomy ) ) ? (int) $value : 0;
		}

		// The AI knows the names of the categories, not their numbers.
		$term = is_string( $value ) && '' !== $value && taxonomy_exists( $taxonomy ) ? get_term_by( 'name', $value, $taxonomy ) : null;

		return $term ? $term->term_id : 0;
	}

	/**
	 * @param int|string $value Checked by clean().
	 * @return int
	 */
	public static function resolve( $value ) {
		if ( ! is_string( $value ) ) {
			return (int) $value;
		}

		$topics = self::topics();
		$i      = (int) substr( $value, 4 ) - 1;

		return isset( $topics[ $i ] ) ? $topics[ $i ]->term_id : 0;
	}

	/**
	 * Number of public posts, of a category or of all.
	 *
	 * @param int $topic
	 * @return int
	 */
	public static function count( $topic = 0 ) {
		if ( Examples::topics() ) {
			return Examples::count( $topic );
		}

		if ( ! $topic ) {
			return (int) wp_count_posts()->publish;
		}

		$count = 0;

		foreach ( array_merge( array( $topic ), (array) get_term_children( $topic, 'category' ) ) as $id ) {
			$term   = get_term( $id, 'category' );
			$count += $term instanceof \WP_Term ? $term->count : 0;
		}

		return $count;
	}

	/**
	 * Where all stories of a category stand, or all stories there are.
	 *
	 * @param int $topic
	 * @return string
	 */
	public static function url( $topic ) {
		if ( $topic ) {
			$url = get_term_link( $topic, 'category' );

			return is_string( $url ) ? $url : '';
		}

		$page = (int) get_option( 'page_for_posts' );

		return $page && 'page' === get_option( 'show_on_front' ) && 'publish' === get_post_status( $page ) ? (string) get_permalink( $page ) : '';
	}

	/**
	 * For the studio.
	 *
	 * @return array
	 */
	public static function for_screen() {
		$topics = array();

		foreach ( get_terms( array( 'taxonomy' => 'category', 'orderby' => 'name', 'hide_empty' => false, 'number' => 200 ) ) as $term ) {
			$topics[] = array( 'id' => $term->term_id, 'name' => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ), 'count' => $term->count );
		}

		return array(
			'types'  => Types::for_screen(),
			'total'  => self::count(),
			'topics' => $topics,
			'top'    => array_slice( wp_list_pluck( self::topics(), 'term_id' ), 0, 9 ),
			'add'    => current_user_can( 'edit_posts' ) ? admin_url( 'post-new.php' ) : '',
			'all'    => current_user_can( 'edit_posts' ) ? admin_url( 'edit.php' ) : '',
		);
	}

	/**
	 * Names of the categories, for the AI to choose from.
	 *
	 * @return string[]
	 */
	public static function names() {
		return array_slice( wp_list_pluck( self::topics(), 'name' ), 0, 30 );
	}

	/*
	 * Lists.
	 */

	/**
	 * What a list of a news section asks for. Lists that others have made stay as they are.
	 *
	 * @param array     $args
	 * @param \WP_Block $block
	 * @return array
	 */
	public static function query( $args, $block ) {
		$query = isset( $block->context['query']['mantrio'] ) ? (array) $block->context['query']['mantrio'] : null;

		if ( null === $query ) {
			return $args;
		}

		$id = isset( $block->context['queryId'] ) ? (int) $block->context['queryId'] : 0;

		// WordPress shows articles in place of a type it does not know, for example products while the shop is switched off.
		if ( isset( $block->context['query']['postType'] ) && is_string( $block->context['query']['postType'] ) && ! post_type_exists( $block->context['query']['postType'] ) ) {
			return array_merge( $args, array( 'post__in' => array( 0 ) ) ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams
		}

		if ( ! isset( self::$before[ $id ] ) ) {
			self::$before[ $id ] = self::$shown;
		}

		$args['ignore_sticky_posts'] = true;
		$args['no_found_rows']       = empty( $query['pages'] );

		self::fetch();

		// A category stands for what is in its own categories, too. Named by their row, WordPress does not look them up again.
		foreach ( isset( $args['tax_query'] ) ? $args['tax_query'] : array() as $i => $row ) {
			if ( ! is_array( $row ) || ! isset( $row['terms'], $row['taxonomy'] ) || 'category' !== $row['taxonomy'] ) {
				continue;
			}

			$rows = array();

			foreach ( (array) $row['terms'] as $topic ) {
				foreach ( array_merge( array( $topic ), (array) get_term_children( (int) $topic, 'category' ) ) as $id_of ) {
					$term   = get_term( (int) $id_of, 'category' );
					$rows[] = $term instanceof \WP_Term ? $term->term_taxonomy_id : 0;
				}
			}

			$args['tax_query'][ $i ] = array( 'taxonomy' => 'category', 'field' => 'term_taxonomy_id', 'terms' => $rows, 'include_children' => false ); // phpcs:ignore WordPress.DB.SlowDBQuery -- The query of the block.
		}

		if ( ! empty( $query['quiet'] ) ) {
			return $args;
		}

		$args['mantrio_stories'] = $id;

		$topic = isset( $block->context['query']['taxQuery']['category'][0] ) ? (int) $block->context['query']['taxQuery']['category'][0] : 0;
		$leave = empty( $query['fresh'] ) ? array() : self::$before[ $id ];

		// Better a story twice than an empty column.
		if ( $leave && ! empty( $query['fill'] ) && self::is_used_up( $topic, $leave ) ) {
			$leave = array();
		}

		// The rest of a section goes on after its first story, whichever that was.
		if ( ! empty( $query['after'] ) && ! empty( self::$lists[ (int) $query['after'] ] ) ) {
			$leave         += self::$lists[ (int) $query['after'] ];
			$args['offset'] = max( 0, $args['offset'] - 1 );
		}

		$args['post__not_in'] = array_merge( $args['post__not_in'], array_values( $leave ) ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams

		if ( ! empty( $query['pinned'] ) ) {
			$pinned = self::pinned( $args );
			$pinned = $pinned ? $pinned : self::with_photo( $args );
			$args   = $pinned ? array_merge( $args, array( 'post__in' => array( $pinned ), 'post__not_in' => array() ) ) : $args; // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams
		}

		return $args;
	}

	/**
	 * A front page has many lists, and WordPress would ask for articles, photos and categories again for each.
	 * Getting the newest ones in one go saves about half of the questions to the database.
	 */
	private static function fetch() {
		static $is_done = false;

		if ( $is_done || ! is_singular() ) {
			return;
		}

		$is_done = true;
		$post    = get_queried_object();
		$lists   = $post instanceof \WP_Post ? substr_count( $post->post_content, '"mantrio":{' ) : 0;

		if ( $lists > 2 ) {
			update_post_thumbnail_cache( new \WP_Query( array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => min( 40, 5 * $lists ), 'ignore_sticky_posts' => true, 'no_found_rows' => true ) ) );
		}
	}

	/**
	 * Whether all stories of a category were shown already.
	 *
	 * @param int   $topic Its id, 0 for all.
	 * @param int[] $shown
	 * @return bool
	 */
	private static function is_used_up( $topic, $shown ) {
		$topics = $topic ? array_merge( array( $topic ), (array) get_term_children( $topic, 'category' ) ) : array();
		$here   = array_filter(
			$shown,
			static function ( $id ) use ( $topics ) {
				return ! $topics || in_category( $topics, $id );
			}
		);

		return count( $here ) >= self::count( $topic );
	}

	/**
	 * A list that has nothing left, because everything stands further up.
	 *
	 * @param string $html
	 * @param array  $block
	 * @return string
	 */
	public static function nothing( $html, $block ) {
		$id = isset( $block['attrs']['queryId'] ) ? (int) $block['attrs']['queryId'] : 0;

		if ( empty( $block['attrs']['query']['mantrio']['fresh'] ) || ! empty( $block['attrs']['query']['mantrio']['after'] ) || empty( self::$before[ $id ] ) || false !== strpos( $html, '<li' ) ) {
			return $html;
		}

		return self::NOTHING;
	}

	/**
	 * Its section goes away for visitors. The studio says why.
	 *
	 * @param string $html
	 * @param array  $block
	 * @return string
	 */
	public static function without_nothing( $html, $block ) {
		if ( false === strpos( $html, self::NOTHING ) || ! isset( $block['attrs']['className'] ) || ! preg_match( '/(?<!\S)mantrio-section(?!\S)/', (string) $block['attrs']['className'] ) ) {
			return $html;
		}

		if ( ! Preview::is_on() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return '';
		}

		return str_replace( self::NOTHING, '<p>' . esc_html__( 'All these stories stand further up already, so visitors do not see this section until there are more. You can change that on the left.', 'mantrabrain-starter-sites' ) . '</p>', $html );
	}

	/**
	 * The newest post marked as "Stick to the top of the blog" that fits.
	 *
	 * @param array $args
	 * @return int
	 */
	private static function pinned( $args ) {
		$sticky = array_diff( array_map( 'intval', (array) get_option( 'sticky_posts' ) ), $args['post__not_in'] );

		if ( ! $sticky ) {
			return 0;
		}

		$found = get_posts( array_merge( $args, array( 'post__in' => $sticky, 'post__not_in' => array(), 'offset' => 0, 'posts_per_page' => 1, 'fields' => 'ids', 'mantrio_stories' => null ) ) ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams

		return $found ? (int) $found[0] : 0;
	}

	/**
	 * The large place is made for a photo. When the newest story has none, the next one that has takes it, and the newest
	 * stands first in the list beside it.
	 *
	 * @param array $args
	 * @return int 0 when the newest may stand there, or none of the last ones has a photo.
	 */
	private static function with_photo( $args ) {
		$found = get_posts( array_merge( $args, array( 'offset' => 0, 'posts_per_page' => 8, 'mantrio_stories' => null ) ) );

		foreach ( $found as $post ) {
			if ( has_post_thumbnail( $post ) ) {
				return $post->ID;
			}
		}

		return 0;
	}

	/**
	 * Remember what the lists show.
	 *
	 * @param \WP_Post  $post
	 * @param \WP_Query $query
	 */
	public static function seen( $post, $query = null ) {
		if ( $query instanceof \WP_Query && null !== $query->get( 'mantrio_stories', null ) ) {
			self::$shown[ $post->ID ] = $post->ID;

			self::$lists[ $query->get( 'mantrio_stories' ) ][ $post->ID ] = $post->ID;
		}
	}

	/**
	 * Page numbers come back to the list and not to the top of the page.
	 *
	 * @param string    $html
	 * @param array     $parsed
	 * @param \WP_Block $block
	 * @return string
	 */
	public static function stay( $html, $parsed, $block = null ) {
		if ( ! $block || empty( $block->context['query']['mantrio']['pages'] ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
			return $html;
		}

		$tags = new \WP_HTML_Tag_Processor( $html );

		while ( $tags->next_tag( 'a' ) ) {
			$tags->set_attribute( 'href', strtok( (string) $tags->get_attribute( 'href' ), '#' ) . '#stories-' . (int) $block->context['queryId'] );
		}

		return $tags->get_updated_html();
	}

	/**
	 * A section that is drawn alone in the studio has to know what stands above it.
	 *
	 * @param callable $draw Draws a section.
	 * @param array    $site
	 * @param array    $item
	 * @param string   $here Page.
	 */
	public static function warm( $draw, $site, $item, $here ) {
		static $done = array();

		$done[ $item['id'] ] = true;

		if ( empty( $item['data']['fresh'] ) ) {
			return;
		}

		foreach ( $site['pages'] as $page ) {
			if ( $page['id'] !== $here ) {
				continue;
			}

			foreach ( $page['sections'] as $row ) {
				if ( $row['id'] === $item['id'] ) {
					return;
				}
				if ( ! isset( $done[ $row['id'] ] ) && 0 === strpos( $row['section'], 'news-' ) ) {
					$done[ $row['id'] ] = true;
					call_user_func( $draw, $site, $row, false );
				}
			}
		}
	}

	/**
	 * The categories in the menu of a header follow the number of their posts.
	 *
	 * @param int    $id
	 * @param string $taxonomy
	 */
	public static function counted( $id, $taxonomy = '' ) {
		if ( 'category' === $taxonomy ) {
			Frame::forget();
		}
	}

	/*
	 * Small things.
	 */

	/**
	 * @param string $html Header.
	 * @return string
	 */
	public static function fill( $html ) {
		return false === strpos( $html, self::TODAY ) ? $html : str_replace( self::TODAY, self::today(), $html );
	}

	/**
	 * @return string
	 */
	public static function today() {
		/* translators: date in the header of a newspaper, see https://www.php.net/manual/datetime.format.php */
		return '<time datetime="' . esc_attr( wp_date( 'Y-m-d' ) ) . '">' . esc_html( wp_date( __( 'l, F j, Y', 'mantrabrain-starter-sites' ) ) ) . '</time>';
	}

	/**
	 * A website the AI has planned gets the header of a newspaper when its front page is one.
	 *
	 * @param array $input
	 * @return array
	 */
	public static function dress( $input ) {
		$first = isset( $input['pages'][0]['sections'] ) && is_array( $input['pages'][0]['sections'] ) ? $input['pages'][0]['sections'] : array();
		$news  = array_filter(
			$first,
			static function ( $item ) {
				return isset( $item['section'] ) && is_string( $item['section'] ) && 0 === strpos( $item['section'], 'news-' );
			}
		);

		if ( ! empty( $input['header'] ) || count( $news ) < 3 || ! Library::get( 'top-news' ) ) {
			return $input;
		}

		$input['type']   = 'magazine';
		$input['header'] = array( 'section' => 'top-news', 'data' => array(), 'fill' => true );

		return $input;
	}

	/**
	 * What the blocks cannot say themselves: the first story of a column is large, and stories without a photo look as if it
	 * had to be so. Without these rules the lists are plainer, but complete.
	 *
	 * @return string
	 */
	public static function css() {
		return '.mantrio-stories .wp-block-post-template{margin-block:0}.mantrio-loop .wp-block-post-template{margin-inline:0;padding:0}.mantrio-loop.mantrio-cards .wp-block-post.wp-block-post:not(:has(.wp-block-post-featured-image)){border:1px solid color-mix(in srgb,currentColor 18%,transparent);border-radius:var(--mantrio-radius,14px);background:none}'
			. '.mantrio-stories .wp-block-post{min-width:0}'
			. '.mantrio-storyhead a{text-decoration:none!important}.mantrio-storyhead a:hover{text-decoration:underline!important}'
			. '.mantrio-section .wp-block-columns:has(.mantrio-stories){gap:36px clamp(28px,4vw,52px);margin-bottom:0}.mantrio-section .wp-block-columns:has(.mantrio-line){gap:8px 24px}'
			// One story alone needs no empty column beside it.
			. '.mantrio-section .wp-block-column:has(>.mantrio-stories):not(:has(.wp-block-post)){display:none}'
			. '.mantrio-stories :is(.wp-block-post-title,.wp-block-post-author-name,.wp-block-post-terms) a{text-decoration:none}'
			. '.mantrio-stories :is(.wp-block-post-title,.wp-block-post-author-name,.wp-block-post-terms) a:hover{text-decoration:underline;text-decoration-thickness:.07em;text-underline-offset:.14em}'
			. '.mantrio-stories .wp-block-post-title{overflow-wrap:break-word;text-wrap:pretty}'
			. '.mantrio-stories .wp-block-post-excerpt p{margin:0}'
			. '.mantrio-stories .mantrio-thumb{flex:0 0 clamp(84px,26%,128px);margin:0}[dir=rtl] .mantrio-stories .mantrio-thumb{margin:0 12px 0 0!important}'
			. '.mantrio-stories .mantrio-words{flex:1 1 0;min-width:0}'
			. '.mantrio-cards .wp-block-post-template{gap:clamp(34px,4vw,48px) clamp(20px,2.6vw,32px)}.mantrio-cards.is-small .wp-block-post-template{gap:28px 24px;--mantrio-gap:24px}'
			// WordPress counts columns with a gap that classic themes do not have.
			. '.mantrio-stories[class*=mantrio-in-] .wp-block-post-template{grid-template-columns:repeat(auto-fill,minmax(max(min(var(--mantrio-min,16rem),100%),calc((100% - (var(--mantrio-n) - 1)*var(--mantrio-gap,52px))/var(--mantrio-n))),1fr))}'
			. '.mantrio-cards{--mantrio-gap:32px}.mantrio-line{--mantrio-gap:28px}.mantrio-in-2{--mantrio-n:2;--mantrio-min:19rem}.mantrio-in-3{--mantrio-n:3}.mantrio-in-4{--mantrio-n:4;--mantrio-min:13rem}.is-small.mantrio-in-2{--mantrio-min:11rem}'
			. '.mantrio-rows .wp-block-post-template.is-layout-grid{gap:0 clamp(24px,4vw,52px)}.mantrio-rows[class*=mantrio-in-] .wp-block-post{display:grid}.mantrio-line .wp-block-post-template{gap:12px 28px}'
			. ':is(.mantrio-journal,.mantrio-column,.mantrio-rows:not([class*=mantrio-in-])) .wp-block-post:last-child>*{margin-bottom:0!important;padding-bottom:0!important;border-bottom:0!important}'
			// An odd one at the end fills its row.
			. '@media (min-width:782px){.mantrio-cards.is-small .wp-block-post:last-child:nth-child(odd){grid-column:1/-1}.mantrio-cards.is-small .wp-block-post:last-child:nth-child(odd):not(:only-child) :is(.mantrio-story:not(:has(>.wp-block-group__inner-container)),.mantrio-story>.wp-block-group__inner-container){display:flex;gap:24px}.mantrio-cards.is-small .wp-block-post:last-child:nth-child(odd):not(:only-child) :is(.wp-block-post-featured-image,.wp-block-post-featured-image+*){flex:1 1 0;margin-bottom:0!important}}'
			// First story of a column.
			. '.mantrio-column .wp-block-post:not(:first-child) .wp-block-post-featured-image{display:none}'
			. '.mantrio-column .wp-block-post:first-child .wp-block-post-title{font-size:21px!important;line-height:1.28!important}'
			// Without a photo.
			. '.mantrio-cards .wp-block-post:not(:has(.wp-block-post-featured-image)){box-sizing:border-box;padding:22px 24px 26px;border-top:3px solid currentColor;background:color-mix(in srgb,currentColor 6%,transparent)}'
			. '.mantrio-cards .wp-block-post:not(:has(.wp-block-post-featured-image)) .wp-block-post-title{font-size:clamp(23px,2.1vw,27px)!important;line-height:1.24!important}'
			. '.mantrio-first:not(:has(.wp-block-post-featured-image)) .wp-block-post-title{font-size:clamp(34px,4.6vw,60px)!important;line-height:1.08!important}'
			// None of them has a photo: no empty place beside the list, but one below the other.
			. '.mantrio-section .wp-block-columns:has(.mantrio-first .wp-block-post:not(:has(.wp-block-post-featured-image))){display:block}'
			. '.wp-block-columns:has(.mantrio-first .wp-block-post:not(:has(.wp-block-post-featured-image)))>.wp-block-column+.wp-block-column{margin-top:clamp(28px,3.4vw,44px);--mantrio-n:4}'
			. '.wp-block-columns:has(.mantrio-first .wp-block-post:not(:has(.wp-block-post-featured-image))) .mantrio-rows .wp-block-post-template{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,17rem),1fr));gap:0 clamp(24px,4vw,52px)}'
			// One line of headlines, to swipe on small screens.
			. '.mantrio-line .wp-block-post-title{display:-webkit-box;overflow:hidden;-webkit-box-orient:vertical;-webkit-line-clamp:2}'
			. '@media (max-width:781px){.mantrio-line .wp-block-post-template{display:flex!important;flex-wrap:nowrap;overflow-x:auto;scroll-snap-type:x proximity;scrollbar-width:none;margin-inline-end:-24px;padding-inline-end:24px}.mantrio-line .wp-block-post{flex:0 0 min(74%,300px);scroll-snap-align:start}}'
			. '.mantrio-stories .wp-block-query-pagination{gap:6px}'
			. '.mantrio-stories .wp-block-query-pagination :is(a,.page-numbers){display:inline-grid;place-items:center;min-width:44px;min-height:44px;padding:0 12px;box-sizing:border-box;border-radius:min(var(--mantrio-button-radius,10px),22px);text-decoration:none}'
			. '.mantrio-stories .wp-block-query-pagination a:hover{text-decoration:underline}'
			. '.mantrio-stories .wp-block-query-pagination .current{outline:1px solid currentColor;font-weight:700}'
			. '.mantrio-stories .wp-block-query-pagination .dots{min-width:0;padding:0 4px}';
	}
}
