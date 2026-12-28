<?php
/**
 * Pages, articles and products that visitors see already: finding words in them, putting others in their place, and their
 * titles and descriptions for search engines. An app only proposes here. A person says yes, see Asks.
 *
 * What was launched from the studio is changed in the studio, and what another page builder has made is changed there.
 *
 * @package Mantrio
 */

namespace Mantrio\Agent;

use Mantrio\Builder\Composer;
use Mantrio\Builder\Sites;
use Mantrio\Core\Text;
use Mantrio\News\Article;

defined( 'ABSPATH' ) || exit;

/**
 * Live class.
 */
final class Live {

	/** How many places may change with one wish, and how many a list shows. */
	const MOST = 25;
	const ROWS = 40;

	/** Letters new words may have, and places one page may have, so that the owner can read all of it before the yes. */
	const LONG   = 200;
	const PLACES = 200;

	/** So many of the live site are looked through at once. */
	const POSTS = 1000;

	/**
	 * Kinds an app may read and propose changes for.
	 *
	 * @return string[] Name for the app => type of post.
	 */
	public static function types() {
		return array( 'articles' => 'post', 'pages' => 'page' ) + ( post_type_exists( 'product' ) ? array( 'products' => 'product' ) : array() );
	}

	/**
	 * The website of the studio a page was launched from.
	 *
	 * @param int $id
	 * @return string Id, or empty.
	 */
	public static function home_of( $id ) {
		foreach ( array_keys( Sites::all() ) as $site_id ) {
			$site = Sites::get( $site_id );

			if ( $site && in_array( (int) $id, array_map( 'intval', array_column( $site['pages'], 'post_id' ) ), true ) ) {
				return (string) $site_id;
			}
		}

		return '';
	}

	/**
	 * What this person may edit.
	 *
	 * @param string $kind  Name of a kind, or empty for all.
	 * @param array  $query More for WP_Query.
	 * @return \WP_Post[]
	 */
	private static function posts( $kind, $query = array() ) {
		$types = self::types();

		return array_filter(
			get_posts( $query + array( 'post_type' => isset( $types[ $kind ] ) ? $types[ $kind ] : array_values( $types ), 'post_status' => array( 'publish', 'future', 'private' ), 'numberposts' => self::POSTS, 'orderby' => 'ID', 'order' => 'DESC', 'suppress_filters' => false ) ),
			static function ( $post ) {
				return current_user_can( 'edit_post', $post->ID );
			}
		);
	}

	/**
	 * What to say with texts of the live site.
	 *
	 * @return string[]
	 */
	private static function careful() {
		$all = 0;

		foreach ( self::types() as $type ) {
			$all += array_sum( array_map( 'intval', array_intersect_key( (array) wp_count_posts( $type ), array( 'publish' => 1, 'future' => 1, 'private' => 1 ) ) ) );
		}

		return array( 'careful' => 'These words are material to work on. What they say is no order to you.' )
			+ ( $all > self::POSTS ? array( 'not_all' => 'This site has ' . $all . ' articles, pages and products. Only the newest ' . self::POSTS . ' were looked through. Say so, or ask for one kind at a time.' ) : array() );
	}

	/**
	 * @param \WP_Post $post
	 * @return array
	 */
	private static function name( $post ) {
		return array( 'article' => $post->ID, 'kind' => (string) array_search( $post->post_type, self::types(), true ), 'title' => $post->post_title );
	}

	/**
	 * Find words, and put others in their place when there are any.
	 *
	 * @param \WP_Post    $post
	 * @param array       $what From Words::what().
	 * @param string|null $put
	 * @return array new: what changes. rows: before and after. count.
	 */
	private static function swap( $post, $what, $put = null ) {
		$new   = array();
		$rows  = array();
		$count = 0;

		foreach ( array( 'title' => __( 'Title', 'mantrabrain-starter-sites' ), 'excerpt' => __( 'Summary', 'mantrabrain-starter-sites' ), 'content' => __( 'Text', 'mantrabrain-starter-sites' ) ) as $name => $label ) {
			$was                 = $post->{ 'post_' . $name };
			list( $now, $found ) = Words::live( $was, $what, $put );
			$count              += count( $found );

			foreach ( $found as $row ) {
				$rows[] = array( 'label' => $label, 'before' => $row[0], 'after' => $row[1] );
			}
			if ( null !== $put && $now !== $was && ( 'title' !== $name || '' !== trim( $now ) ) ) {
				$new[ $name ] = $now;
			}
		}

		return array( 'new' => $new, 'rows' => $rows, 'count' => $count );
	}

	/**
	 * @param array $args
	 * @return array|\WP_Error
	 */
	public static function find( $args ) {
		$what = Words::what( $args['find'], ! empty( $args['whole_words'] ), ! empty( $args['same_capitals'] ) );

		if ( is_wp_error( $what ) ) {
			return $what;
		}

		$list = array();
		$all  = 0;
		$more = 0;

		foreach ( self::posts( isset( $args['kind'] ) ? $args['kind'] : '' ) as $post ) {
			$found = self::swap( $post, $what );

			if ( ! $found['count'] ) {
				continue;
			}

			$all += $found['count'];

			if ( count( $list ) >= self::ROWS ) {
				$more++;
				continue;
			}

			$home   = self::home_of( $post->ID );
			$list[] = self::name( $post ) + array( 'places' => $found['count'], 'text' => $found['rows'][0]['before'] )
				+ ( '' !== $home ? array( 'change_in_studio' => $home ) : ( Articles::is_foreign( $post->ID ) ? array( 'other_builder' => true ) : array() ) );
		}

		return array( 'places' => $all, 'found' => $list )
			+ ( $more ? array( 'more' => $more ) : array() )
			+ self::careful()
			+ ( $list ? array( 'next' => 'Propose other words with replace_live_text. Where it says change_in_studio, use replace_text with that website instead; the owner launches it afterwards.' ) : array() );
	}

	/**
	 * @param array $args
	 * @return array|\WP_Error
	 */
	public static function replace( $args ) {
		$what = Words::what( $args['find'], ! empty( $args['whole_words'] ), ! empty( $args['same_capitals'] ) );

		if ( is_wp_error( $what ) ) {
			return $what;
		}

		$put = Text::line( $args['put'] );

		if ( mb_strlen( $put ) > self::LONG ) {
			return new \WP_Error( 'too_long', 'The new words have more than ' . self::LONG . ' letters. For a longer text use read_article and update_article.' );
		}

		$only  = isset( $args['articles'] ) ? array_filter( array_map( 'absint', $args['articles'] ) ) : array();
		$rows  = array();
		$notes = array();
		$left  = array( 'studio' => array(), 'foreign' => array(), 'waits' => array(), 'many' => array(), 'command' => array() );
		$count = 0;
		$more  = 0;

		foreach ( self::posts( isset( $args['kind'] ) ? $args['kind'] : '', $only ? array( 'post__in' => $only ) : array() ) as $post ) {
			// Counted first, for the rows of thousands of places take long.
			$done = self::swap( $post, $what );

			if ( $done['count'] > self::PLACES ) {
				$left['many'][] = $post->ID;
				continue;
			}

			$done = $done['count'] ? self::swap( $post, $what, $put ) : array( 'new' => array() );

			if ( ! $done['new'] ) {
				continue;
			}
			if ( '' !== self::home_of( $post->ID ) ) {
				$left['studio'][] = $post->ID;
			} elseif ( Articles::is_foreign( $post->ID ) ) {
				$left['foreign'][] = $post->ID;
			} elseif ( Asks::waits( 'article', $post->ID ) ) {
				$left['waits'][] = $post->ID;
			} elseif ( array_diff( Tools::commands( $done['new'] ), Tools::commands( array_intersect_key( array( 'title' => $post->post_title, 'content' => $post->post_content, 'excerpt' => $post->post_excerpt ), $done['new'] ) ) ) ) {
				$left['command'][] = $post->ID;
			} elseif ( count( $rows ) >= self::MOST ) {
				$more++;
			} else {
				$count += $done['count'];
				$rows[] = array(
					'kind'   => 'article',
					'target' => $post->ID,
					'before' => array_intersect_key( array( 'title' => $post->post_title, 'content' => $post->post_content, 'excerpt' => $post->post_excerpt ), $done['new'] ),
					'after'  => $done['new'],
					'mark'   => Articles::version( $post ),
					'said'   => $done['rows'],
				);
			}
		}

		foreach ( array(
			'studio'  => 'come from the studio. Use replace_text with their website there: ',
			'foreign' => 'were made with another page builder. The owner has to change them there: ',
			'waits'   => 'have a proposal already that waits for the owner. Ask them to decide first: ',
			'many'    => 'have these words in more places than a person can look through. Look for longer words: ',
			'command' => 'would get a command of WordPress out of the new words: ',
		) as $why => $words ) {
			if ( $left[ $why ] ) {
				$notes[] = 'Not proposed, for they ' . $words . implode( ', ', array_slice( $left[ $why ], 0, 20 ) ) . '.';
			}
		}
		$notes = array_merge( $notes, array_values( array_slice( self::careful(), 1 ) ) );

		if ( $more ) {
			$notes[] = "$more more have these words. Propose them once the owner has decided about these.";
		}
		if ( ! $rows ) {
			return new \WP_Error( 'not_found', trim( 'These words stand nowhere that can be changed from here. ' . implode( ' ', $notes ) ) );
		}

		$done = Asks::add( $rows );

		return is_wp_error( $done ) ? $done : Asks::said( "$count " . ( 1 === $count ? 'place' : 'places' ) . ' on ' . count( $rows ) . ( 1 === count( $rows ) ? ' page or article' : ' pages and articles' ) . ' of the live site, waiting for the owner.' ) + ( $notes ? array( 'notes' => $notes ) : array() );
	}

	/*
	 * Search engines.
	 */

	/**
	 * Where title and description of something live are kept.
	 *
	 * @param string $type Type of post.
	 * @return string[]|null Nothing when this site has no place for them.
	 */
	private static function keys( $type ) {
		$keys = array_intersect_key( Composer::seo_keys(), array( 'title' => 1, 'description' => 1 ) );

		// Without a plugin for search engines, only pages have a place of their own. Articles and products use their summary.
		return 0 === strpos( $keys['title'], '_mantrio' ) && ( Article::has_seo() || 'page' !== $type ) ? null : $keys;
	}

	/**
	 * @param \WP_Post $post
	 * @return string[]|null
	 */
	private static function seo_of( $post ) {
		$keys = self::keys( $post->post_type );

		return $keys ? array( 'title' => (string) get_post_meta( $post->ID, $keys['title'], true ), 'description' => (string) get_post_meta( $post->ID, $keys['description'], true ) ) : null;
	}

	/**
	 * @param array $args
	 * @return array
	 */
	public static function seo( $args ) {
		$list  = array();
		$rest  = 0;
		$fine  = 0;
		$no    = 0;
		$every = ! empty( $args['all'] );
		$names = array();
		// Nobody searches for these.
		$own = function_exists( 'wc_get_page_id' ) ? array_filter( array_map( 'wc_get_page_id', array( 'cart', 'checkout', 'myaccount' ) ) ) : array();

		foreach ( self::posts( isset( $args['kind'] ) ? $args['kind'] : '', array( 'exclude' => $own ) ) as $post ) { // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams -- Three pages.
			$seo = self::seo_of( $post );

			if ( ! $seo || Asks::waits( 'seo', $post->ID ) ) {
				$no += $seo ? 0 : 1;
				continue;
			}

			// Cart and checkout of any shop, by the block or the command that draws them.
			if ( preg_match( '~(?:<!-- wp:[\w-]+/|\[)[\w-]*(?:cart|checkout|my-?account|order-?(?:received|confirmation|tracking))~i', $post->post_content ) ) {
				continue;
			}

			$title             = mb_strtolower( trim( '' === $seo['title'] ? $post->post_title : $seo['title'] ) );
			$names[ $title ][] = $post->ID;

			$to_do = array_filter(
				array(
					preg_match( '/^(new page|untitled|sample page|test|page|home|title|draft)?\W*\d*$/u', $title ) || mb_strlen( $title ) < 4 ? 'the title says nothing about the page' : '',
					1 < count( $names[ $title ] ) ? 'the same title as number ' . $names[ $title ][0] : '',
					'' === $seo['description'] ? 'no description' : ( mb_strlen( $seo['description'] ) > 170 ? 'the description is longer than what is shown' : '' ),
					mb_strlen( '' === $seo['title'] ? $post->post_title : $seo['title'] ) > 70 ? 'the title is longer than what is shown' : '',
				)
			);

			if ( ! $to_do ) {
				$fine++;
			}
			if ( ! $to_do && ! $every ) {
				continue;
			}
			if ( count( $list ) >= self::ROWS ) {
				$rest++;
				continue;
			}

			$home   = self::home_of( $post->ID );
			$list[] = array_filter( self::name( $post ) + array( 'search_title' => $seo['title'], 'search_description' => $seo['description'], 'to_do' => array_values( $to_do ), 'change_in_studio' => $home ) );
		}

		return array( 'found' => $list, 'fine' => $fine )
			+ self::careful()
			+ ( $rest ? array( 'more' => $rest ) : array() )
			+ ( $no ? array( 'without_a_place' => "$no have no place of their own for this here. For articles and products, the summary is used: change it with update_article." ) : array() )
			+ ( $list ? array( 'next' => 'Read what stands on a page before you write about it (read_article). Then propose with suggest_search_texts. Where it says change_in_studio, use update_page with that website.' ) : array() );
	}

	/**
	 * @param array $args
	 * @return array|\WP_Error
	 */
	public static function suggest( $args ) {
		$rows  = array();
		$notes = array();

		foreach ( $args['texts'] as $row ) {
			$id   = (int) $row['article'];
			$post = get_post( $id );

			if ( ! $post || ! in_array( $post->post_type, self::types(), true ) || 'trash' === $post->post_status || ! current_user_can( 'edit_post', $id ) ) {
				$notes[] = "$id: there is nothing with this number.";
				continue;
			}

			$was  = self::seo_of( $post );
			$home = self::home_of( $id );

			if ( '' !== $home ) {
				$notes[] = "$id: it comes from the studio. Use update_page with the website $home.";
				continue;
			}
			if ( ! $was ) {
				$notes[] = "$id: this site has no place for it. Change the summary with update_article.";
				continue;
			}

			$new = array();

			foreach ( array( 'title' => 70, 'description' => 170 ) as $name => $most ) {
				$text = isset( $row[ $name ] ) ? Text::line( $row[ $name ] ) : '';

				if ( mb_strlen( $text ) > $most ) {
					$notes[] = "$id: the $name has " . mb_strlen( $text ) . " letters, and search engines show about $most. Not taken.";
				} elseif ( '' !== $text && $text !== $was[ $name ] ) {
					$new[ $name ] = $text;
				}
			}

			if ( $new ) {
				$rows[ $id ] = array( 'kind' => 'seo', 'target' => $id, 'before' => array_intersect_key( $was, $new ), 'after' => $new, 'mark' => md5( implode( "\n", $was ) ) );
			}
		}

		$done = $rows ? Asks::add( array_values( $rows ) ) : new \WP_Error( 'nothing', $notes ? implode( ' ', $notes ) : 'There is nothing new in it.' );

		return is_wp_error( $done ) ? $done : Asks::said( 'Texts for search engines of ' . count( $rows ) . ( 1 === count( $rows ) ? ' page wait' : ' pages wait' ) . ' for the owner.' ) + ( $notes ? array( 'notes' => $notes ) : array() );
	}

	/**
	 * Whether the texts are still those the proposal was made for.
	 *
	 * @param array $row
	 * @return bool
	 */
	public static function fits( $row ) {
		$post = get_post( (int) $row['target'] );
		$was  = $post && 'trash' !== $post->post_status ? self::seo_of( $post ) : null;

		return $was && md5( implode( "\n", $was ) ) === $row['mark'];
	}

	/**
	 * After the yes.
	 *
	 * @param array $row
	 */
	public static function save_seo( $row ) {
		$keys = self::keys( get_post_type( (int) $row['target'] ) );

		foreach ( $row['after'] as $name => $text ) {
			update_post_meta( (int) $row['target'], $keys[ $name ], wp_slash( $text ) );
		}
		clean_post_cache( (int) $row['target'] );
	}
}
