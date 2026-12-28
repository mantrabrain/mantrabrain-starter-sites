<?php
/**
 * The menu of a website: its pages, and what people add: links, headings, lists that fill themselves. Entries can stand
 * below others, in a list that opens or in a wide area with columns.
 *
 * A website without an arrangement of its own shows its pages one after the other. A page that comes later stands at the
 * end, and one that is taken out of the menu goes from here, too.
 *
 * @package Mantrio
 */

namespace Mantrio\Builder;

use Mantrio\Core\Text;
use Mantrio\Design\Needs;
use Mantrio\News\Stories;
use Mantrio\Partners\Partners;
use Mantrio\Patterns\Library;
use Mantrio\Shop\Shop;

defined( 'ABSPATH' ) || exit;

/**
 * Menu class.
 */
final class Menu {

	const KINDS = array( 'page', 'link', 'title', 'fill' );

	/**
	 * Sections people look for in a menu, by their category, the most wanted first.
	 */
	const WANTED = array( 'services', 'shop', 'trips', 'courses', 'lists', 'pricing', 'portfolio', 'programme', 'contact', 'forms', 'about', 'faq', 'team', 'testimonials', 'blog', 'posts', 'features', 'tabs', 'free' );

	/** Entries of a menu that makes itself, and the letters of a name that fits into one. */
	const FEW   = 5;
	const SHORT = 26;

	/**
	 * Hooks. The names in a list that fills itself can change at any time.
	 */
	public static function hooks() {
		foreach ( array( 'created_term', 'edited_term', 'delete_term' ) as $hook ) {
			add_action( $hook, array( Frame::class, 'forget' ), 10, 0 );
		}
		add_filter( 'rest_request_after_callbacks', array( __CLASS__, 'shop_changed' ), 10, 3 );
	}

	/**
	 * Ambikly keeps its categories in tables of its own, and changes them through its REST API.
	 *
	 * @param mixed            $response
	 * @param array            $handler
	 * @param \WP_REST_Request $request
	 * @return mixed
	 */
	public static function shop_changed( $response, $handler, $request ) {
		if ( 'GET' !== $request->get_method() && 0 === strpos( $request->get_route(), '/ambikly/v1/categories' ) ) {
			Frame::forget();
		}

		return $response;
	}

	/*
	 * Document.
	 */

	/**
	 * Rows one after the other, each with its level: 0 stands in the header, 1 and 2 below it.
	 *
	 * @param mixed $input
	 * @return array[]
	 */
	public static function clean( $input ) {
		$rows = array();
		$ids  = array();
		$used = array();
		$last = -1;

		foreach ( array_slice( is_array( $input ) ? array_values( $input ) : array(), 0, 150 ) as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$text = static function ( $name, $most ) use ( $row ) {
				return isset( $row[ $name ] ) && is_scalar( $row[ $name ] ) ? mb_substr( Text::line( (string) $row[ $name ] ), 0, $most ) : '';
			};
			$id   = substr( preg_replace( '/[^a-z0-9]/', '', $text( 'id', 40 ) ), 0, 20 );
			$kind = $text( 'kind', 10 );
			$page = 'page' === $kind ? preg_replace( '/[^a-z0-9-]/', '', $text( 'page', 40 ) ) : '';

			// Every page stands in the menu once.
			if ( ! in_array( $kind, self::KINDS, true ) || 'page' === $kind && ( '' === $page || isset( $used[ $page ] ) ) || 'fill' === $kind && ! isset( self::names()[ $text( 'from', 20 ) ] ) ) {
				continue;
			}

			while ( '' === $id || isset( $ids[ $id ] ) ) {
				$id = strtolower( wp_generate_password( 6, false ) );
			}

			$level        = isset( $row['level'] ) && is_numeric( $row['level'] ) ? (int) $row['level'] : 0;
			$level        = max( 0, min( 2, $last + 1, $level ) );
			$last         = $level;
			$ids[ $id ]   = true;
			$used[ $page ] = true;

			$clean = array(
				'id'    => $id,
				'kind'  => $kind,
				'level' => $level,
				'label' => $text( 'label', 80 ),
			);

			if ( 'page' === $kind ) {
				$clean['page'] = $page;
			} elseif ( 'fill' === $kind ) {
				$clean['from'] = $text( 'from', 20 );
			} elseif ( 'link' === $kind ) {
				$clean['url'] = Library::clean_url( isset( $row['url'] ) ? $row['url'] : '' );
			}

			if ( $level ) {
				$clean['note'] = $text( 'note', 120 );
			} else {
				$photo          = isset( $row['photo'] ) ? $row['photo'] : '';
				$clean['wide']  = ! empty( $row['wide'] );
				$clean['photo'] = is_numeric( $photo ) ? absint( $photo ) : ( is_string( $photo ) && isset( Photos::all()[ $photo ] ) ? $photo : '' );
				$clean['promo'] = $text( 'promo', 120 );
			}

			$rows[] = $clean;
		}

		return $rows;
	}

	/**
	 * The arrangement as it is now: without pages that are gone, and with those it does not know yet at the end.
	 *
	 * @param array[]  $rows
	 * @param string[] $pages IDs of the pages in the menu, in their order.
	 * @return array[]
	 */
	public static function rows( $rows, $pages ) {
		$known = array();
		$now   = array();
		$gone  = array();

		foreach ( $rows as $row ) {
			// What stood below something that is gone moves up in its place.
			while ( $gone && $row['level'] <= end( $gone ) ) {
				array_pop( $gone );
			}

			if ( 'page' === $row['kind'] ) {
				$known[ $row['page'] ] = true;
				if ( ! in_array( $row['page'], $pages, true ) ) {
					$gone[] = $row['level'];
					continue;
				}
			}

			$row['level'] -= count( $gone );
			$now[]         = $row;
		}

		foreach ( $pages as $page ) {
			if ( ! isset( $known[ $page ] ) ) {
				$now[] = array( 'id' => 'p' . $page, 'kind' => 'page', 'level' => 0, 'label' => '', 'page' => $page );
			}
		}

		return $now;
	}

	/*
	 * One page only.
	 */

	/**
	 * Whether the menu makes itself: the website has one page, which is in the menu, and nobody has arranged anything.
	 *
	 * @param array $site
	 * @return bool
	 */
	public static function is_auto( $site ) {
		return ! empty( $site['auto_menu'] ) && 'site' === $site['scope'] && 1 === count( $site['pages'] ) && ! empty( $site['pages'][0]['menu'] ) && empty( $site['menu'] );
	}

	/**
	 * The sections such a menu leads to, in the order of the page: not the opening, not twice the same kind.
	 *
	 * @param array $site
	 * @return array[] Place of the section on the page, and the section.
	 */
	public static function picks( $site ) {
		$found = array();

		foreach ( self::is_auto( $site ) ? $site['pages'][0]['sections'] : array() as $n => $item ) {
			$section = Library::get( $item['section'] );
			$kind    = $section ? $section['category'] : '';
			$rank    = array_search( $kind, self::WANTED, true );

			// Somebody who opens "Contact" does not look for the form elsewhere.
			$rank = 'forms' === $kind ? array_search( 'contact', self::WANTED, true ) : $rank;

			if ( ! $n || false === $rank || isset( $found[ $rank ] ) || ! empty( $item['design']['when'] ) || ( isset( $item['design']['hide'] ) && count( $item['design']['hide'] ) > 2 ) ) {
				continue;
			}

			$needs = isset( $section['needs'] ) ? ( is_callable( $section['needs'] ) ? call_user_func( $section['needs'], $item['data'] ) : $section['needs'] ) : array();
			if ( array_filter( (array) $needs, array( Needs::class, 'is_met' ) ) === (array) $needs ) {
				$found[ $rank ] = array( $n, $item );
			}
		}

		ksort( $found );
		$found = array_slice( $found, 0, self::FEW );
		usort(
			$found,
			static function ( $a, $b ) {
				return $a[0] <=> $b[0];
			}
		);

		// One entry alone is no menu.
		return count( $found ) > 1 ? $found : array();
	}

	/**
	 * The rows of such a menu.
	 *
	 * @param array $site
	 * @return array[] Empty when the menu does not make itself.
	 */
	public static function suggest( $site ) {
		$picks = self::picks( $site );

		return $picks ? Language::draw(
			$site,
			null,
			static function () use ( $site, $picks ) {
				$rows = array();
				$page = $site['pages'][0];

				foreach ( $picks as $row ) {
					list( , $item ) = $row;

					$rows[] = array(
						'id'    => substr( 's' . str_replace( '-', '', $item['id'] ), 0, 20 ),
						'kind'  => 'link',
						'level' => 0,
						'label' => self::word( $item, Sites::facts( $site ) ),
						'url'   => 'section:' . $item['id'] . '@' . $page['id'] . ( empty( $item['design']['anchor'] ) ? '' : '#' . $item['design']['anchor'] ),
						'wide'  => false,
						'photo' => '',
						'promo' => '',
					);
				}

				return $rows;
			}
		) : array();
	}

	/**
	 * A website with the menu that makes itself in the place of its page. Others stay as they are.
	 *
	 * @param array $site
	 * @return array
	 */
	public static function arranged( $site ) {
		$rows = self::suggest( $site );

		if ( $rows ) {
			$site['menu']             = $rows;
			$site['pages'][0]['menu'] = false;
		}

		return $site;
	}

	/**
	 * A short name for a section: its title, the line above it, or what kind of section it is.
	 *
	 * @param array $item
	 * @param array $facts
	 * @return string
	 */
	private static function word( $item, $facts ) {
		$say   = static function ( $text ) use ( $facts ) {
			return trim( preg_replace( '/\s+/u', ' ', Library::plain( Library::facts( $text, $facts ) ) ), " .:!\t\n" );
		};
		$fits  = static function ( $text ) {
			return mb_strlen( $text ) > 1 && mb_strlen( $text ) <= self::SHORT;
		};
		$title = $say( Places::title( $item ) );
		$above = $say( isset( $item['data']['eyebrow'] ) && is_string( $item['data']['eyebrow'] ) ? $item['data']['eyebrow'] : '' );
		$first = trim( (string) preg_split( '/[,:;.!?،؛。،—–|]/u', $title )[0] );

		foreach ( array( $title, $above ) as $text ) {
			if ( $fits( $text ) ) {
				return $text;
			}
		}

		// The word of the plugin, when it says something and speaks the language of the website.
		$kind = Library::get( $item['section'] )['category'];
		$kind = Library::categories()[ 'forms' === $kind ? 'contact' : $kind ][0];
		if ( ! in_array( Library::get( $item['section'] )['category'], array( 'lists', 'posts', 'tabs', 'free' ), true ) && ( 0 === strpos( determine_locale(), 'en' ) || is_textdomain_loaded( 'mantrabrain-starter-sites' ) ) && Spoken::speaks() ) {
			return $kind;
		}

		return $fits( $first ) ? $first : ( '' === $title ? $kind : trim( preg_replace( '/\s+\S*$/u', '', mb_substr( $title, 0, self::SHORT ) ) ) . '…' );
	}

	/*
	 * Drawing.
	 */

	/**
	 * Entries with those below them.
	 *
	 * @param array[] $rows    Stored rows.
	 * @param array[] $pages   ID of a page in the document => id, title, url, here.
	 * @param array   $context  facts and links, as for a section.
	 * @param bool    $is_draft Also entries that lead nowhere yet.
	 * @return array[] id, title, url, here, note, wide, photo, promo, row, items.
	 */
	public static function tree( $rows, $pages, $context, $is_draft = false ) {
		$top   = array();
		$stack = array();

		foreach ( self::rows( $rows, array_map( 'strval', array_keys( $pages ) ) ) as $row ) {
			$items = array();

			if ( 'page' === $row['kind'] ) {
				$items[] = array_merge( $pages[ $row['page'] ], '' !== $row['label'] ? array( 'title' => $row['label'] ) : array() );
			} elseif ( 'fill' === $row['kind'] ) {
				$items = self::fill( $row['from'] );
			} else {
				$url = isset( $row['url'] ) ? Library::address( $row['url'], $context ) : '';
				// A place whose page is gone or not public leads nowhere.
				$url = '#' === $url && Places::read( $row['url'] ) ? '' : $url;
				if ( '' !== $row['label'] ) {
					$items[] = array( 'id' => '', 'title' => $row['label'], 'url' => $url, 'here' => false );
				}
			}

			foreach ( $items as $n => $item ) {
				$item += array(
					'note'  => isset( $row['note'] ) ? $row['note'] : '',
					'wide'  => ! empty( $row['wide'] ),
					'photo' => ! empty( $row['photo'] ) ? $row['photo'] : '',
					'promo' => isset( $row['promo'] ) ? $row['promo'] : '',
					'row'   => $row['id'] . ( $n ? '-' . $n : '' ),
					'items' => array(),
				);

				if ( 'fill' === $row['kind'] ) {
					$item['note'] = '';
				}

				$stack = array_slice( $stack, 0, $row['level'], true );
				$level = count( $stack );

				unset( $place );
				$place = &$top;
				foreach ( $stack as $key ) {
					$place = &$place[ $key ]['items'];
				}
				$place[]         = $item;
				$stack[ $level ] = count( $place ) - 1;
			}
			unset( $place );
		}

		return $is_draft ? $top : self::prune( $top );
	}

	/**
	 * Without entries that lead nowhere and have nothing below them.
	 *
	 * @param array[] $items
	 * @return array[]
	 */
	private static function prune( $items ) {
		$left = array();

		foreach ( $items as $item ) {
			$item['items'] = self::prune( $item['items'] );

			if ( $item['items'] || '' !== $item['url'] ) {
				$left[] = $item;
			}
		}

		return $left;
	}

	/**
	 * Lists that fill themselves, as far as there is something for them on this site.
	 *
	 * @return string[]
	 */
	public static function names() {
		$all = array(
			'products'     => __( 'Categories of the shop', 'mantrabrain-starter-sites' ),
			'topics'       => __( 'Categories of the articles', 'mantrabrain-starter-sites' ),
			'destinations' => __( 'Destinations of the trips', 'mantrabrain-starter-sites' ),
			'activities'   => __( 'Activities of the trips', 'mantrabrain-starter-sites' ),
			'courses'      => __( 'Categories of the courses', 'mantrabrain-starter-sites' ),
		);

		return $all;
	}

	/**
	 * For the studio.
	 *
	 * @return array[] id, name, count.
	 */
	public static function for_screen() {
		$list = array();

		foreach ( self::names() as $id => $name ) {
			$count = count( self::fill( $id ) );
			if ( $count ) {
				$list[] = array( 'id' => $id, 'name' => $name, 'count' => $count );
			}
		}

		return $list;
	}

	/**
	 * @param string $from
	 * @return array[] id, title, url, here.
	 */
	private static function fill( $from ) {
		$items = array();
		$add   = static function ( $id, $title, $url ) use ( &$items ) {
			if ( '' !== $title && is_string( $url ) && '' !== $url ) {
				$items[] = array( 'id' => $id, 'title' => $title, 'url' => $url, 'here' => false );
			}
		};

		if ( 'topics' === $from ) {
			foreach ( Stories::topics() as $term ) {
				$add( 'topic-' . $term->term_id, html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ), Stories::url( $term->term_id ) );
			}
		} elseif ( 'products' === $from && Shop::active() ) {
			$shop = 'ambikly' === Shop::active() ? Sites::ambikly_page( 'shop' ) : '';

			foreach ( 'ambikly' === Shop::active() ? self::shelves() : Shop::categories() as $row ) {
				$add( '', $row['name'], 'woocommerce' === Shop::active() ? get_term_link( (int) $row['id'], 'product_cat' ) : ( $shop ? add_query_arg( 'category', $row['id'], $shop ) : '' ) );
			}
		} elseif ( in_array( $from, array( 'destinations', 'activities' ), true ) && Partners::active( 'trips' ) ) {
			$link = 'destinations' === $from ? 'yatra_get_destination_permalink' : 'yatra_get_activity_permalink';

			foreach ( function_exists( $link ) ? \Mantrio\Partners\Trips::groups( 'destinations' === $from ? 'Destination' : 'Activity' ) : array() as $row ) {
				$add( '', $row['name'], $link( $row['id'] ) );
			}
		} elseif ( 'courses' === $from && Partners::active( 'courses' ) ) {
			$terms = get_terms( array( 'taxonomy' => \Mantrio\Partners\Courses::GROUP, 'hide_empty' => true, 'number' => 50 ) );

			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				$add( '', html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ), get_term_link( $term ) );
			}
		}

		return array_slice( $items, 0, 24 );
	}

	/**
	 * Categories of Ambikly. Its API tells them only to people who run the shop, so they are read as its own blocks do.
	 *
	 * @return array[] id, name.
	 */
	private static function shelves() {
		global $wpdb;

		$old  = $wpdb->suppress_errors();
		$rows = $wpdb->get_results( "SELECT id, name FROM {$wpdb->prefix}ambikly_categories WHERE status = 'published' AND ( parent_id IS NULL OR parent_id = 0 ) ORDER BY sort_order ASC, name ASC LIMIT 24", ARRAY_A ); // phpcs:ignore WordPress.DB
		$wpdb->suppress_errors( $old );

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * The entries one after the other, for the menus of themes.
	 *
	 * @param array[] $items
	 * @param int     $parent Place of the entry above, -1 for none.
	 * @param array[] $list
	 * @return array[] Entry with parent.
	 */
	public static function flat( $items, $parent = -1, $list = array() ) {
		foreach ( $items as $item ) {
			$list[] = array( 'parent' => $parent ) + $item;
			$list   = self::flat( $item['items'], count( $list ) - 1, $list );
		}

		return $list;
	}

	/**
	 * Blocks for the navigation of a block theme.
	 *
	 * @param array[] $items
	 * @param bool    $is_top
	 * @return array[]
	 */
	public static function blocks( $items, $is_top = true ) {
		$blocks = array();

		foreach ( $items as $item ) {
			$attrs = array( 'label' => esc_html( $item['title'] ), 'url' => '' === $item['url'] ? '#' : $item['url'] );
			$attrs = ! empty( $item['post'] ) ? array( 'label' => $attrs['label'], 'type' => 'page', 'id' => (int) $item['post'], 'url' => $attrs['url'], 'kind' => 'post-type' ) : $attrs + array( 'kind' => 'custom' );

			if ( '' !== $item['note'] ) {
				$attrs['description'] = $item['note'];
			}

			$inner    = self::blocks( $item['items'], false );
			$blocks[] = array(
				'blockName'    => $inner ? 'core/navigation-submenu' : 'core/navigation-link',
				'attrs'        => $attrs + ( $is_top ? array( 'isTopLevelLink' => true ) : array() ),
				'innerBlocks'  => $inner,
				'innerHTML'    => '',
				'innerContent' => array_fill( 0, count( $inner ), null ),
			);
		}

		return $blocks;
	}
}
