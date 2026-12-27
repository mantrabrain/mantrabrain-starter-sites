<?php
/**
 * Brings pages made with another builder, or with the block editor, into the studio.
 *
 * The pages on the site are only read. They change when the website is launched, and only if the person wants the new ones
 * in their place; see Takeover.
 *
 * @package Blocklify
 */

namespace Blocklify\Move;

use Blocklify\Builder\Canvas;
use Blocklify\Builder\Composer;
use Blocklify\Builder\Sites;
use Blocklify\Design\Styles;

defined( 'ABSPATH' ) || exit;

/**
 * Mover class.
 */
final class Mover {

	/**
	 * Pages at once.
	 */
	const MOST = 60;

	/**
	 * Address => id of a page that comes along.
	 *
	 * @var string[]
	 */
	private static $map = array();

	/**
	 * Which builders have made pages of this site, for the first screen.
	 *
	 * @return string[]
	 */
	public static function builders() {
		$names = array();

		foreach ( Builders::found() as $name ) {
			$names[ $name ] = $name;
		}

		return array_values( $names );
	}

	/**
	 * Pages that can be brought along.
	 *
	 * @return array[]
	 */
	public static function pages() {
		$front = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
		$ours  = array();
		$list  = array();

		foreach ( Sites::all() as $site ) {
			$ours += array_flip( array_map( 'intval', isset( $site['posts'] ) ? $site['posts'] : array() ) );
		}

		$made = Builders::found();
		$skip = Builders::found( '_wp_page_template', Canvas::TEMPLATE );

		// The data of a builder can be large, so it is not loaded for a list of names.
		foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => array( 'publish', 'draft', 'private' ), 'numberposts' => 300, 'orderby' => 'menu_order title', 'order' => 'ASC', 'update_post_meta_cache' => false, 'update_post_term_cache' => false ) ) as $post ) {
			if ( isset( $ours[ $post->ID ] ) || isset( $skip[ $post->ID ] ) || ! current_user_can( 'edit_post', $post->ID ) ) {
				continue;
			}

			$builder = isset( $made[ $post->ID ] ) ? $made[ $post->ID ] : Builders::in_text( $post->post_content );
			if ( '' === $builder && '' === trim( $post->post_content ) || self::is_working( $post ) ) {
				continue;
			}

			$list[] = array(
				'id'      => $post->ID,
				'title'   => '' !== $post->post_title ? html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ) : __( '(no title)', 'mantrabrain-starter-sites' ),
				'builder' => $builder ? $builder : __( 'WordPress', 'mantrabrain-starter-sites' ),
				'other'   => '' !== $builder,
				'status'  => $post->post_status,
				'locked'  => '' !== $post->post_password,
				'front'   => $post->ID === $front,
				'url'     => (string) get_permalink( $post ),
			);
		}

		usort(
			$list,
			static function ( $a, $b ) {
				return array( $b['front'], $b['other'] ) <=> array( $a['front'], $a['other'] );
			}
		);

		return $list;
	}

	/**
	 * Pages in which another plugin works, such as the cart. They stay with it.
	 *
	 * @param \WP_Post $post
	 * @return bool
	 */
	private static function is_working( $post ) {
		$ids = array( (int) get_option( 'page_for_posts' ) );

		if ( function_exists( 'wc_get_page_id' ) ) {
			foreach ( array( 'shop', 'cart', 'checkout', 'myaccount' ) as $name ) {
				$ids[] = (int) wc_get_page_id( $name );
			}
		}

		return in_array( $post->ID, $ids, true ) || preg_match( '/<!-- wp:(woocommerce\/(cart|checkout)|ambikly\/(shop|cart|checkout|account))|\[(ambikly_|yatra_|sikshya_|woocommerce_(cart|checkout|my_account))/', $post->post_content );
	}

	/**
	 * Make a website of the studio from pages of the site.
	 *
	 * @param int[]  $ids
	 * @param string $frame theme or own.
	 * @return array|\WP_Error site, report.
	 */
	public static function make( $ids, $frame ) {
		$posts = array();

		foreach ( array_slice( array_unique( array_map( 'absint', $ids ) ), 0, self::MOST ) as $id ) {
			$post = $id ? get_post( $id ) : null;
			if ( $post && 'page' === $post->post_type && 'trash' !== $post->post_status && current_user_can( 'edit_post', $id ) ) {
				$posts[] = $post;
			}
		}

		if ( ! $posts ) {
			return new \WP_Error( 'no_pages', __( 'Choose at least one page.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		}

		$front = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
		$names = array();
		$used  = array();

		foreach ( $posts as $post ) {
			$name = substr( preg_replace( '/[^a-z0-9-]/', '', sanitize_title( $post->post_name ? $post->post_name : $post->post_title ) ), 0, 34 );
			$name = $post->ID === $front ? 'home' : ( '' === $name ? 'page' . $post->ID : $name );
			for ( $i = 2, $base = $name; isset( $used[ $name ] ); $i++ ) {
				$name = $base . '-' . $i;
			}
			$used[ $name ]      = true;
			$names[ $post->ID ] = $name;
			self::$map[ self::path( (string) get_permalink( $post ) ) ] = $name;
		}

		$in_menu = self::in_menu();
		$pages   = array();
		$report  = array();
		$has_home = false;

		foreach ( $posts as $post ) {
			Html::$left = array();
			$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride -- Titles of the page that is read.
			$sections = self::sections( Builders::read( $post ) );
			$has_home = $has_home || $post->ID === $front;
			$pages[]  = array(
				'id'       => $names[ $post->ID ],
				'title'    => $post->post_title,
				'slug'     => $post->post_name,
				'home'     => $post->ID === $front,
				'menu'     => $in_menu ? in_array( $post->ID, $in_menu, true ) : count( $pages ) < 7,
				'from'     => $post->ID,
				'sections' => $sections,
			);
			$left     = array();
			foreach ( Html::$left as $what => $number ) {
				$left[] = $number > 1 ? "$what ($number)" : $what;
			}
			$report[] = array(
				'id'       => $names[ $post->ID ],
				'title'    => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
				'url'      => (string) get_permalink( $post ),
				'sections' => count( $sections ),
				'left'     => $left,
			);
		}
		unset( $GLOBALS['post'] );
		self::$map = array();

		$facts = Sites::default_facts();
		$all   = (string) wp_json_encode( $pages, JSON_UNESCAPED_SLASHES );
		if ( preg_match( '/mailto:([^"\\\\?\s]+@[^"\\\\?\s]+)/', $all, $m ) ) {
			$facts['email'] = sanitize_email( $m[1] );
		}
		if ( preg_match( '/tel:(\+?[\d().\s%-]{6,20})/', $all, $m ) ) {
			$facts['phone'] = rawurldecode( $m[1] );
		}

		$look = self::styles();
		$site = Sites::create(
			array(
				'title'  => $facts['name'],
				'scope'  => $has_home ? 'site' : 'page',
				'source' => 'move',
				'frame'  => 'own' === $frame && $has_home ? 'own' : 'theme',
				'facts'  => $facts,
				'styles' => $look['styles'],
				'pages'  => $pages,
			)
		);

		if ( is_wp_error( $site ) ) {
			return $site;
		}

		return array( 'site' => $site, 'report' => $report, 'fonts' => $look['fonts'] );
	}

	/**
	 * @param string $url
	 * @return string
	 */
	private static function path( $url ) {
		$parts = wp_parse_url( $url );

		return untrailingslashit( isset( $parts['path'] ) ? $parts['path'] : '/' ) . ( ! empty( $parts['query'] ) ? '?' . $parts['query'] : '' );
	}

	/**
	 * A link, which leads to a page of the website when that comes along.
	 *
	 * @param mixed $url
	 * @return string
	 */
	public static function link( $url ) {
		$url = is_string( $url ) ? trim( $url ) : '';

		if ( '' === $url || '#' === $url || preg_match( '/^\s*javascript:/i', $url ) ) {
			return '';
		}

		$host = wp_parse_url( $url, PHP_URL_HOST );

		if ( '#' !== $url[0] && ! preg_match( '/^(mailto|tel):/i', $url ) && ( ! $host || strtolower( $host ) === strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) ) {
			$url  = \WP_Http::make_absolute_url( $url, home_url( '/' ) );
			$path = self::path( $url );

			if ( isset( self::$map[ $path ] ) ) {
				$place = strtolower( (string) wp_parse_url( $url, PHP_URL_FRAGMENT ) );

				return 'page:' . self::$map[ $path ] . ( preg_match( '/^[a-z0-9-]+$/', $place ) ? '#' . $place : '' );
			}
		}

		return $url;
	}

	/**
	 * Pages in the main menu of a classic theme.
	 *
	 * @return int[]
	 */
	private static function in_menu() {
		$places = get_nav_menu_locations();
		$spot   = Composer::menu_spot();
		$items  = $spot && ! empty( $places[ $spot ] ) ? wp_get_nav_menu_items( $places[ $spot ] ) : array();
		$ids    = array();

		foreach ( is_array( $items ) ? $items : array() as $item ) {
			if ( 'page' === $item->object ) {
				$ids[] = (int) $item->object_id;
			}
		}

		return $ids;
	}

	/**
	 * Colours and fonts the site has now.
	 *
	 * @return array styles, fonts: names of fonts that are not here.
	 */
	private static function styles() {
		$styles = Styles::get();
		$kit    = Builders::kit();
		$c      = $kit['colors'];
		$hex    = static function ( $color ) {
			$color = is_string( $color ) ? sanitize_hex_color( substr( $color, 0, 7 ) ) : '';

			return $color ? $color : '';
		};
		$accent = '';
		$other  = array();

		// The colours Elementor comes with were chosen by nobody.
		if ( $c && ! ( isset( $c['primary'], $c['accent'] ) && '#6EC1E4' === strtoupper( $c['primary'] ) && '#61CE70' === strtoupper( $c['accent'] ) ) ) {
			$accent = isset( $c['accent'] ) ? $hex( $c['accent'] ) : '';
			foreach ( array( 'ink' => 'primary', 'text' => 'text' ) as $role => $name ) {
				$color = isset( $c[ $name ] ) ? $hex( $c[ $name ] ) : '';
				if ( $color && Styles::contrast( $color, '#ffffff' ) >= 4.5 ) {
					$styles['colors'][ $role ] = $color;
				}
			}
		} elseif ( ! $c ) {
			$divi   = get_option( 'et_divi' );
			$accent = is_array( $divi ) && isset( $divi['accent_color'] ) ? $hex( $divi['accent_color'] ) : '';
		}

		if ( $accent ) {
			$styles['colors']['primary']    = $accent;
			$styles['colors']['on-primary'] = Styles::contrast( $accent, '#ffffff' ) >= 3 ? '#ffffff' : '#111111';
		}

		foreach ( array( 'font_heading' => 'primary', 'font_body' => 'text' ) as $place => $name ) {
			$font = isset( $kit['fonts'][ $name ] ) ? $kit['fonts'][ $name ] : '';
			if ( '' === $font || in_array( $font, array( 'Roboto', 'Roboto Slab' ), true ) && ! $accent ) {
				continue;
			}
			$known = '';
			foreach ( Styles::fonts() as $id => $row ) {
				$known = strtolower( $row[0] ) === strtolower( $font ) ? $id : $known;
			}
			if ( $known ) {
				$styles[ $place ] = $known;
			} else {
				$other[ $font ] = $font;
			}
		}

		return array( 'styles' => $styles, 'fonts' => array_values( $other ) );
	}

	/*
	 * From boxes to sections.
	 */

	/**
	 * All parts in some boxes, one after the other.
	 *
	 * @param array[] $nodes
	 * @return array[]
	 */
	public static function flat( $nodes ) {
		$out = array();

		foreach ( $nodes as $node ) {
			if ( isset( $node['in'] ) ) {
				$face = self::face( $node );
				$last = count( $out ) - 1;
				$said = $last >= 0 && 'text' === $out[ $last ]['kind'] ? trim( wp_strip_all_tags( $out[ $last ]['text'] ) ) : '';
				if ( $face && ( mb_strlen( $said ) >= 40 || preg_match( '/^["“”„«‘]/u', $said ) ) ) {
					$out[ $last ] = array( 'kind' => 'quote', 'text' => wp_strip_all_tags( $out[ $last ]['text'] ) ) + $face;
					continue;
				}
				if ( $face ) {
					// A small photo stays small.
					$node['in'][0] = array( 'kind' => 'photo', 'photo' => $face['face'], 'shape' => 'asitis', 'look' => array( 'width' => 30 ) );
				}
				$out = array_merge( $out, self::flat( $node['in'] ) );
			} elseif ( isset( $node['kind'] ) ) {
				$out[] = $node;
			}
		}

		return $out;
	}

	/**
	 * A small photo with a name beside it, as below the words of a customer.
	 *
	 * @param array $box
	 * @return array face and label, or empty.
	 */
	private static function face( $box ) {
		if ( 'row' !== $box['dir'] || 2 !== count( $box['in'] ) || ! isset( $box['in'][0]['in'], $box['in'][1]['in'] ) || empty( $box['in'][0]['width'] ) || $box['in'][0]['width'] > 34 ) {
			return array();
		}

		$photo = self::flat( $box['in'][0]['in'] );
		$words = self::flat( $box['in'][1]['in'] );

		if ( 1 !== count( $photo ) || 'photo' !== $photo[0]['kind'] || ! $words || array_diff( array_column( $words, 'kind' ), array( 'text', 'title' ) ) ) {
			return array();
		}

		$label = implode( ', ', array_filter( array_map( 'trim', preg_split( '/<br\s*\/?>|\n/i', implode( "\n", array_column( $words, 'text' ) ) ) ) ) );
		$label = trim( wp_strip_all_tags( $label ) );

		// A linked title is a piece of news and not the name of a person.
		return mb_strlen( $label ) > 90 || in_array( 'title', array_column( $words, 'kind' ), true ) && false !== strpos( implode( '', array_column( $words, 'text' ) ), '<a ' ) ? array() : array( 'face' => $photo[0]['photo'], 'label' => $label );
	}

	/**
	 * @param array[] $nodes
	 * @return array[] Sections for the studio.
	 */
	public static function sections( $nodes ) {
		$out   = array();
		$loose = array();

		foreach ( $nodes as $node ) {
			if ( isset( $node['kind'] ) ) {
				$loose[] = $node;
				continue;
			}
			if ( $loose ) {
				$out   = array_merge( $out, self::section( array( 'in' => $loose, 'dir' => 'col', 'loose' => true ) ) );
				$loose = array();
			}
			$out = array_merge( $out, isset( $node['section'] ) ? array( $node ) : self::section( $node ) );
		}
		if ( $loose ) {
			$out = array_merge( $out, self::section( array( 'in' => $loose, 'dir' => 'col', 'loose' => true ) ) );
		}

		foreach ( array_slice( $out, Sites::MOST_SECTIONS ) as $ignored ) {
			Html::leave( __( 'Section at the end of a very long page', 'mantrabrain-starter-sites' ) );
		}

		return array_slice( $out, 0, Sites::MOST_SECTIONS );
	}

	/**
	 * @param array $box
	 * @return array[]
	 */
	private static function section( $box ) {
		$box = self::pictures( $box );

		// The ground often belongs to the only box in the section.
		$look = $box;
		while ( empty( $look['color'] ) && empty( $look['photo'] ) && isset( $look['in'] ) && 1 === count( $look['in'] ) && isset( $look['in'][0]['in'] ) ) {
			$look = $look['in'][0];
		}

		$design = self::ground( $look );
		$rows   = self::rows( $box );
		$out    = array();
		$some   = array();

		foreach ( $rows as $row ) {
			if ( isset( $row['section'] ) ) {
				// A title right above a list of posts is the title of that list.
				$over = $some && 1 === count( $some[ count( $some ) - 1 ] ) ? $some[ count( $some ) - 1 ][0]['pieces'] : array();
				if ( 1 === count( $over ) && 'title' === $over[0]['kind'] ) {
					$row['data']['title'] = $over[0]['text'];
					array_pop( $some );
				}
				$out    = array_merge( $out, self::free( $some, $design, ! empty( $box['loose'] ) ) );
				$some   = array();
				$out[]  = $row + array( 'design' => $design );
				continue;
			}
			$some[] = $row;
		}

		return array_merge( $out, self::free( $some, $design, ! empty( $box['loose'] ) ) );
	}

	/**
	 * @param array $box
	 * @return array Design of a section.
	 */
	private static function ground( $box ) {
		if ( ! empty( $box['photo'] ) ) {
			// The colour of the words says most about the ground, then the colour that lies over the photo.
			$ink  = isset( $box['ink'] ) ? self::hex( $box['ink'] ) : '';
			$over = isset( $box['over'] ) ? $box['over'] : '';
			$dark = $ink ? ! self::is_dark( $ink, false ) : self::is_dark( preg_replace( '/^(rgba\([^)]*,)[^,)]*\)$/', '${1}1)', $over ), true );
			$veil = ! empty( $box['veil'] ) ? $box['veil'] : ( preg_match( '/^rgba\(.*,\s*([\d.]+)\s*\)$/', $over, $m ) ? 100 * (float) $m[1] : 50 );

			return array( 'tone' => $dark ? 'dark' : 'light', 'bg' => array( 'kind' => 'photo', 'photo' => $box['photo'], 'veil' => (int) max( 40, min( 80, $veil ) ) ) );
		}

		$color = isset( $box['color'] ) ? self::hex( $box['color'] ) : '';

		if ( ! $color || in_array( strtolower( $color ), array( '#ffffff', '#fefefe' ), true ) ) {
			return array();
		}

		return array( 'tone' => self::is_dark( $color, false ) ? 'dark' : 'light', 'bg' => array( 'kind' => 'color', 'color' => $color ) );
	}

	/**
	 * @param mixed $color
	 * @return string Six digits, or nothing for what is hardly visible.
	 */
	private static function hex( $color ) {
		$color = is_string( $color ) ? trim( $color ) : '';

		if ( preg_match( '/^#([0-9a-f]{6})([0-9a-f]{2})?$/i', $color, $m ) ) {
			return isset( $m[2] ) && hexdec( $m[2] ) < 128 ? '' : '#' . $m[1];
		}
		if ( preg_match( '/^#([0-9a-f])([0-9a-f])([0-9a-f])$/i', $color, $m ) ) {
			return "#$m[1]$m[1]$m[2]$m[2]$m[3]$m[3]";
		}
		if ( preg_match( '/^rgba?\(\s*(\d+)[\s,]+(\d+)[\s,]+(\d+)(?:[\s,\/]+([\d.]+)(%?))?\s*\)$/', $color, $m ) ) {
			$clear = isset( $m[4] ) ? (float) $m[4] / ( ! empty( $m[5] ) ? 100 : 1 ) : 1;

			return $clear < 0.5 ? '' : sprintf( '#%02x%02x%02x', min( 255, $m[1] ), min( 255, $m[2] ), min( 255, $m[3] ) );
		}

		return '';
	}

	/**
	 * @param string $color
	 * @param bool   $else
	 * @return bool
	 */
	private static function is_dark( $color, $else ) {
		$color = self::hex( $color );

		return $color ? Styles::contrast( $color, '#ffffff' ) > Styles::contrast( $color, '#10131a' ) : $else;
	}

	/**
	 * Rows of columns. What has only one column is one row.
	 *
	 * @param array $box
	 * @return array[] Each a list of columns with their parts, or a section of its own.
	 */
	private static function rows( $box ) {
		$rows  = array();
		$parts = array();
		$flush = static function () use ( &$rows, &$parts ) {
			if ( $parts ) {
				$rows[] = array( array( 'width' => 0, 'pieces' => $parts ) );
				$parts  = array();
			}
		};

		$in = array_values( array_filter( $box['in'], array( __CLASS__, 'has_content' ) ) );

		if ( 'row' === $box['dir'] && count( $in ) > 1 ) {
			$small = array( 'button', 'icon', 'social' );

			// Two buttons next to each other are one thing.
			if ( ! array_diff(
				array_map(
					static function ( $node ) {
						return isset( $node['kind'] ) ? $node['kind'] : 'box';
					},
					$in
				),
				$small
			) ) {
				foreach ( $in as $i => $node ) {
					$parts[] = $i ? array( 'look' => array( 'beside' => true ) + ( isset( $node['look'] ) ? $node['look'] : array() ) ) + $node : $node;
				}
				$flush();

				return $rows;
			}

			$columns = array();
			foreach ( $in as $node ) {
				if ( isset( $node['section'] ) ) {
					$rows[] = $node;
					continue;
				}
				$node = self::unfold( $node );
				foreach ( isset( $node['in'] ) ? self::lists( $node['in'] ) : array() as $list ) {
					$rows[] = $list;
				}
				$pieces = isset( $node['in'] ) ? self::flat( array( $node ) ) : array( $node );
				if ( $pieces ) {
					$columns[] = array( 'width' => isset( $node['width'] ) ? $node['width'] : 0, 'pieces' => $pieces ) + array_intersect_key( isset( $node['kind'] ) ? array() : self::lift( $node ), array( 'color' => 1, 'photo' => 1, 'over' => 1, 'veil' => 1, 'ink' => 1 ) );
				}
			}
			if ( $columns ) {
				array_unshift( $rows, $columns );
			}

			return $rows;
		}

		foreach ( $in as $node ) {
			if ( isset( $node['kind'] ) ) {
				$parts[] = $node;
				continue;
			}
			if ( isset( $node['section'] ) ) {
				$flush();
				$rows[] = $node;
				continue;
			}

			$under = self::rows( $node );
			$own   = self::ground( $node );

			if ( 1 === count( $under ) && ! isset( $under[0]['section'] ) && 1 === count( $under[0] ) && ! $own ) {
				$parts = array_merge( $parts, $under[0][0]['pieces'] );
				continue;
			}
			$flush();
			if ( isset( $own['bg']['photo'] ) && count( $in ) > 1 && ! array_filter(
				$under,
				static function ( $row ) {
					return ! isset( $row['section'] ) && 1 === count( $row );
				}
			) ) {
				// No single box can carry this photo.
				$parts[] = self::picture( $own['bg']['photo'] );
				$flush();
			}
			foreach ( $under as $row ) {
				if ( $own && ! isset( $row['section'] ) && 1 === count( $row ) && count( $in ) > 1 ) {
					$row[0] += array_intersect_key( $node, array( 'color' => 1, 'photo' => 1, 'over' => 1, 'veil' => 1, 'ink' => 1 ) );
				}
				$rows[] = $row;
			}
		}
		$flush();

		return $rows;
	}

	/**
	 * A box with a photo behind it and nothing in it is a photo.
	 *
	 * @param array $node
	 * @return array
	 */
	private static function pictures( $node ) {
		if ( ! isset( $node['in'] ) ) {
			return $node;
		}
		foreach ( $node['in'] as $i => $one ) {
			if ( is_array( $one ) ) {
				$node['in'][ $i ] = self::pictures( $one );
			}
		}
		if ( ! empty( $node['photo'] ) && ! array_diff(
			array_map(
				static function ( $piece ) {
					return isset( $piece['kind'] ) ? $piece['kind'] : 'section';
				},
				self::flat( $node['in'] )
			),
			array( 'space', 'line' )
		) && ! self::lists( $node['in'] ) ) {
			$node['in'] = array( self::picture( $node['photo'] ) );
			unset( $node['photo'], $node['color'] );
		}

		return $node;
	}

	/**
	 * @param int $id
	 * @return array Part.
	 */
	private static function picture( $id ) {
		return array( 'kind' => 'photo', 'photo' => $id, 'shape' => 'asitis' );
	}

	/**
	 * Photos behind boxes deeper in a column, which has only one ground, stand above the words of their box.
	 *
	 * @param array $node
	 * @param bool  $is_under Below the box that gives the ground.
	 * @return array
	 */
	private static function unfold( $node, $is_under = false ) {
		if ( ! isset( $node['in'] ) ) {
			return $node;
		}

		$is_ground = ! $is_under && ( ! empty( $node['color'] ) || ! empty( $node['photo'] ) || 1 !== count( $node['in'] ) || ! isset( $node['in'][0]['in'] ) );

		foreach ( $node['in'] as $i => $one ) {
			if ( is_array( $one ) ) {
				$node['in'][ $i ] = self::unfold( $one, $is_under || $is_ground );
			}
		}
		if ( $is_under && ! empty( $node['photo'] ) ) {
			array_unshift( $node['in'], self::picture( $node['photo'] ) );
			unset( $node['photo'] );
		}

		return $node;
	}

	/**
	 * The box in a column that has the ground.
	 *
	 * @param array $node
	 * @return array
	 */
	private static function lift( $node ) {
		while ( empty( $node['color'] ) && empty( $node['photo'] ) && isset( $node['in'] ) && 1 === count( $node['in'] ) && isset( $node['in'][0]['in'] ) ) {
			$node = $node['in'][0];
		}

		return $node;
	}

	/**
	 * Lists of posts deep in a column. They become sections of their own.
	 *
	 * @param array[] $nodes
	 * @return array[]
	 */
	private static function lists( $nodes ) {
		$out = array();
		foreach ( $nodes as $node ) {
			if ( isset( $node['section'] ) ) {
				$out[] = $node;
			} elseif ( isset( $node['in'] ) ) {
				$out = array_merge( $out, self::lists( $node['in'] ) );
			}
		}

		return $out;
	}

	/**
	 * @param array $node
	 * @return bool
	 */
	private static function has_content( $node ) {
		if ( ! is_array( $node ) ) {
			return false;
		}
		if ( ! isset( $node['in'] ) ) {
			return true;
		}
		foreach ( $node['in'] as $one ) {
			if ( self::has_content( $one ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Widths in twelfths.
	 *
	 * @param array[] $row
	 * @return int[]
	 */
	private static function spans( $row ) {
		$count = count( $row );
		$known = array_filter( array_column( $row, 'width' ) );
		$same  = array( 1 => 12, 2 => 6, 3 => 4, 4 => 3, 6 => 4 );

		if ( ! $known || count( array_unique( array_map( 'intval', $known ) ) ) < 2 && count( $known ) === $count && isset( $same[ $count ] ) && $count < 5 ) {
			return 5 === $count ? array( 4, 4, 4, 6, 6 ) : array_fill( 0, $count, isset( $same[ $count ] ) ? $same[ $count ] : 3 );
		}

		$rest  = max( 0, 100 - array_sum( $known ) );
		$share = $count > count( $known ) ? max( 16, $rest / ( $count - count( $known ) ) ) : 0;
		$spans = array();
		foreach ( $row as $column ) {
			$spans[] = max( 2, min( 12, (int) round( ( $column['width'] ? $column['width'] : $share ) * 12 / 100 ) ) );
		}

		// Three thirds and the like are a little more or less than twelve.
		$sum = array_sum( $spans );
		if ( $sum > 9 && $sum < 15 && 12 !== $sum ) {
			$spans[ array_search( max( $spans ), $spans, true ) ] += 12 - $sum;
		}

		return $spans;
	}

	/**
	 * @param array[] $rows
	 * @param array   $design
	 * @param bool    $loose Plain text without a layout.
	 * @return array[] Sections with the free layout.
	 */
	private static function free( $rows, $design, $loose ) {
		if ( ! $rows ) {
			return array();
		}

		// Lines and gaps at the edges were only there to keep distance.
		foreach ( $rows as $r => $row ) {
			foreach ( $row as $c => $column ) {
				$pieces = $column['pieces'];
				while ( $pieces && in_array( $pieces[0]['kind'], array( 'space' ), true ) ) {
					array_shift( $pieces );
				}
				while ( $pieces && in_array( $pieces[ count( $pieces ) - 1 ]['kind'], array( 'space', 'line' ), true ) ) {
					array_pop( $pieces );
				}
				$rows[ $r ][ $c ]['pieces'] = $pieces;
			}
			$rows[ $r ] = array_values(
				array_filter(
					$rows[ $r ],
					static function ( $column ) {
						return (bool) $column['pieces'];
					}
				)
			);
		}
		$rows = array_values( array_filter( $rows ) );
		$data = array( 'title' => '', 'text' => '' );

		// A title with a text above columns belongs to all of them.
		if ( count( $rows ) > 1 && 1 === count( $rows[0] ) && empty( $rows[0][0]['color'] ) && empty( $rows[0][0]['photo'] ) ) {
			$kinds = array_column( $rows[0][0]['pieces'], 'kind' );
			if ( array( 'title' ) === $kinds || array( 'title', 'text' ) === $kinds ) {
				$first         = array_shift( $rows )[0]['pieces'];
				$data['title'] = $first[0]['text'];
				$data['text']  = isset( $first[1] ) ? $first[1]['text'] : '';
				if ( isset( $first[0]['look']['align'] ) && 'center' === $first[0]['look']['align'] ) {
					$data['align'] = 'center';
				}
			}
		}

		if ( ! $rows ) {
			return array();
		}

		$boxes  = array();
		$plain  = 1 === count( $rows );
		$middle = 0;
		$all    = 0;

		foreach ( $rows as $row ) {
			$spans = self::spans( $row );
			$plain = $plain && 1 === count( array_unique( $spans ) ) && in_array( $spans[0], array( 12, 6, 4, 3 ), true );

			foreach ( $row as $i => $column ) {
				$ground = self::ground( $column );
				$look   = array( 'span' => $spans[ $i ] );
				if ( isset( $ground['bg']['photo'] ) ) {
					$look += array( 'photo' => $ground['bg']['photo'], 'ground' => $ground['tone'], 'veil' => $ground['bg']['veil'] );
				} elseif ( $ground ) {
					$look += array( 'ground' => $ground['bg']['color'] );
				}
				foreach ( $column['pieces'] as $piece ) {
					if ( in_array( $piece['kind'], array( 'title', 'text', 'button' ), true ) ) {
						$all++;
						$middle += isset( $piece['look']['align'] ) && 'center' === $piece['look']['align'] ? 1 : 0;
					}
				}
				foreach ( array_chunk( self::tidy( $column['pieces'] ), 12 ) as $n => $some ) {
					$boxes[] = array( 'pieces' => $some, 'look' => $n ? array( 'under' => true ) + $look : $look );
				}
			}
		}

		if ( $all && $middle > $all / 2 ) {
			$data['align'] = 'center';
			foreach ( $boxes as $b => $box ) {
				foreach ( $box['pieces'] as $p => $piece ) {
					unset( $boxes[ $b ]['pieces'][ $p ]['look']['align'] );
				}
			}
		}

		$width = array();
		if ( $plain ) {
			$first = $boxes[0]['look']['span'];
			foreach ( $boxes as $b => $box ) {
				unset( $boxes[ $b ]['look']['span'], $boxes[ $b ]['look']['under'] );
			}
			$data['columns'] = 'col' . 12 / $first;
			$words           = strlen( wp_strip_all_tags( implode( '', array_filter( array_column( $boxes[0]['pieces'], 'text' ) ) ) ) );
			if ( 12 === $first && ( $loose || $words > 500 ) ) {
				$width = array( 'width' => 'narrow' );
			}
		}

		$out = array();
		foreach ( array_chunk( $boxes, 12 ) as $n => $some ) {
			$out[] = array(
				'section' => 'free',
				'data'    => ( $n ? array( 'title' => '', 'text' => '' ) : array() ) + $data + array( 'boxes' => $some, 'middle' => ! $loose && self::has_photo( $some ) ),
				'design'  => $design + $width,
			);
		}

		return $out;
	}

	/**
	 * A photo beside a short text: the text stands in the middle.
	 *
	 * @param array[] $boxes
	 * @return bool
	 */
	private static function has_photo( $boxes ) {
		return 2 === count( $boxes ) && in_array( array( 'photo' ), array( array_column( $boxes[0]['pieces'], 'kind' ), array_column( $boxes[1]['pieces'], 'kind' ) ), true );
	}

	/**
	 * Short lines that each have an icon above them are a list.
	 *
	 * @param array[] $pieces
	 * @return array[]
	 */
	private static function points( $pieces ) {
		$out   = array();
		$lines = array();
		$some  = array();
		$end   = static function () use ( &$out, &$lines, &$some ) {
			$out   = array_merge(
				$out,
				count( $lines ) > 1 ? array_map(
					static function ( $text ) {
						return array( 'kind' => 'list', 'text' => $text );
					},
					Html::rows( $lines )
				) : $some
			);
			$lines = array();
			$some  = array();
		};

		for ( $i = 0, $count = count( $pieces ); $i < $count; $i++ ) {
			$next = isset( $pieces[ $i + 1 ] ) ? $pieces[ $i + 1 ] : null;
			if ( 'icon' === $pieces[ $i ]['kind'] && $next && 'text' === $next['kind'] && false === stripos( $next['text'], '<br' ) && false === strpos( $next['text'], "\n" ) && mb_strlen( wp_strip_all_tags( $next['text'] ) ) < 140 ) {
				$lines[] = $next['text'];
				$some[]  = $pieces[ $i++ ];
				$some[]  = $next;
				continue;
			}
			$end();
			$out[] = $pieces[ $i ];
		}
		$end();

		return $out;
	}

	/**
	 * Two gaps after each other are one, and a gap before a title is there anyway.
	 *
	 * @param array[] $pieces
	 * @return array[]
	 */
	private static function tidy( $pieces ) {
		$out = array();
		foreach ( Html::join( self::points( $pieces ) ) as $piece ) {
			$last = $out ? $out[ count( $out ) - 1 ]['kind'] : '';
			if ( 'space' === $piece['kind'] && in_array( $last, array( 'space', 'line', '' ), true ) ) {
				continue;
			}
			$out[] = $piece;
		}

		return $out;
	}
}
