<?php
/**
 * The block that shows entries of a list, with search and filters. Everything works with plain links and a plain form,
 * so every result has an address of its own and nothing has to be loaded.
 *
 * Without the plugin the block shows what is saved in it: a link to the list.
 *
 * @package Mantrio
 */

namespace Mantrio\Lists;

use Mantrio\Builder\Preview;

defined( 'ABSPATH' ) || exit;

/**
 * Block class.
 */
final class Block {

	const BLOCK   = 'mantrio/list';
	const STYLE   = 'mantrio-lists';
	const LAYOUTS = array( 'cards', 'rows', 'table', 'lead', 'find' );

	/**
	 * Whether the studio is looking. It also shows samples of lists that are not made yet.
	 *
	 * @var bool
	 */
	private static $is_studio = false;

	/**
	 * Whether a list with filters was drawn; the address of the page can only mean one.
	 *
	 * @var bool
	 */
	private static $turns = array();

	/**
	 * Which of the filtered lists of the page is drawn now, from 1.
	 *
	 * @var int
	 */
	private static $turn = 1;

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_early' ), 25 );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
		add_filter( 'get_canonical_url', array( __CLASS__, 'canonical' ) );
	}

	/**
	 * The block.
	 */
	public static function register() {
		wp_register_script( 'mantrio-list-block', plugins_url( 'assets/list-block.js', MANTRIO_FILE ), array( 'wp-blocks', 'wp-element', 'wp-i18n', 'wp-block-editor', 'wp-components', 'wp-data', 'wp-api-fetch', 'wp-server-side-render', \Mantrio\Blocks\Group::SCRIPT ), MANTRIO_VERSION, true );
		wp_set_script_translations( 'mantrio-list-block', 'mantrabrain-starter-sites', MANTRIO_DIR . 'languages' );
		wp_register_style( self::STYLE, false, array(), MANTRIO_VERSION );

		if ( is_admin() ) {
			self::css();
		}

		register_block_type(
			self::BLOCK,
			array(
				'api_version'           => 3,
				'title'                 => __( 'List', 'mantrabrain-starter-sites' ),
				'category'              => \Mantrio\Blocks\Group::SLUG,
				'icon'                  => 'list-view',
				'description'           => __( 'Entries of a list of your website: homes, jobs, places and the like.', 'mantrabrain-starter-sites' ),
				'attributes'            => array(
					'list'     => array( 'type' => 'string', 'default' => '' ),
					'show'     => array( 'type' => 'string', 'default' => 'cards' ),
					'filters'  => array( 'type' => 'string', 'default' => '' ),
					'columns'  => array( 'type' => 'number', 'default' => 3 ),
					'count'    => array( 'type' => 'number', 'default' => 6 ),
					'order'    => array( 'type' => 'string', 'default' => '' ),
					'group'    => array( 'type' => 'number', 'default' => 0 ),
					'star'     => array( 'type' => 'boolean', 'default' => false ),
					'fields'   => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'default' => array() ),
					'tone'     => array( 'type' => 'string', 'default' => 'light' ),
					'link'     => array( 'type' => 'string', 'default' => '' ),
					'linkText' => array( 'type' => 'string', 'default' => '' ),
				),
				'supports'              => array( 'html' => false, 'align' => array( 'wide', 'full' ) ),
				'editor_script_handles' => array( 'mantrio-list-block' ),
				'editor_style_handles'  => array( self::STYLE ),
				'render_callback'       => array( __CLASS__, 'render' ),
			)
		);
	}

	/**
	 * What the block saves.
	 *
	 * @param array $attrs
	 * @return string
	 */
	public static function markup( $attrs ) {
		$attrs = array_filter( $attrs );
		$html  = ! empty( $attrs['link'] ) && ! empty( $attrs['linkText'] ) ? '<p><a href="' . esc_url( $attrs['link'] ) . '">' . esc_html( $attrs['linkText'] ) . '</a></p>' : '';

		return '<!-- wp:' . self::BLOCK . ' ' . serialize_block_attributes( $attrs ) . ( $html ? " -->\n$html\n<!-- /wp:" . self::BLOCK . " -->\n\n" : " /-->\n\n" );
	}

	/**
	 * The studio draws the next blocks.
	 */
	public static function in_studio() {
		self::$is_studio = true;
	}

	/*
	 * Style sheet.
	 */

	/**
	 * Read it once, when it is needed.
	 */
	private static function css() {
		static $is_done = false;

		if ( ! $is_done ) {
			$is_done = true;
			wp_add_inline_style( self::STYLE, self::read_css( 'lists.css' ) );
		}
	}

	/**
	 * @param string $file
	 * @return string
	 */
	public static function read_css( $file ) {
		return trim( preg_replace( array( '~/\*.*?\*/~s', '/\s*\n\s*/' ), '', file_get_contents( MANTRIO_DIR . 'assets/' . $file ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}

	/**
	 * Print the style sheet with this page.
	 */
	public static function enqueue() {
		self::css();
		wp_enqueue_style( self::STYLE );
	}

	/**
	 * A theme prints the head before the content, so look for a list first.
	 */
	public static function enqueue_early() {
		$post = is_singular() ? get_queried_object() : null;

		if ( Preview::is_on() || ( $post instanceof \WP_Post && has_block( self::BLOCK, $post ) ) ) {
			self::enqueue();
		}
	}

	/*
	 * What the visitor asks for.
	 */

	/**
	 * Whether the address asks for more than the plain list.
	 *
	 * @param bool $pages Also count the number of the page.
	 * @return bool
	 */
	private static function is_asked( $pages = false ) {
		foreach ( array_keys( $_GET ) as $name ) { // phpcs:ignore WordPress.Security.NonceVerification -- Only looks.
			if ( 0 === strpos( (string) $name, 'l_' ) && ( $pages || 'l_page' !== $name ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Search engines need the list and its entries, not every way to filter it.
	 *
	 * @param array $robots
	 * @return array
	 */
	public static function robots( $robots ) {
		if ( self::is_asked() && ! is_admin() ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
			unset( $robots['index'] );
		}

		return $robots;
	}

	/**
	 * The second page of a list is not a copy of the first.
	 *
	 * @param string $url
	 * @return string
	 */
	public static function canonical( $url ) {
		$page = isset( $_GET['l_page'] ) ? absint( $_GET['l_page'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification

		return $page > 1 && ! self::is_asked() ? add_query_arg( 'l_page', $page, $url ) : $url;
	}

	/**
	 * Read the address.
	 *
	 * @param array $list
	 * @param int   $fixed Category the owner chose; the visitor cannot choose another one.
	 * @return array words, group, where, sort, page, and the clean parameters as "query".
	 */
	private static function asked( $list, $fixed ) {
		// phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- A search; every value is checked here.
		$get   = static function ( $name ) {
			return isset( $_GET[ $name ] ) ? wp_unslash( $_GET[ $name ] ) : '';
		};
		// phpcs:enable
		$words = $get( 'l_q' );
		$words = is_string( $words ) ? mb_substr( sanitize_text_field( $words ), 0, 100 ) : '';
		$group = is_scalar( $get( 'l_cat' ) ) ? absint( $get( 'l_cat' ) ) : 0;
		$group = $group && ! $fixed && term_exists( $group, Lists::taxonomy( $list['id'] ) ) ? $group : 0;
		$sort  = is_string( $get( 'l_sort' ) ) ? $get( 'l_sort' ) : '';
		$sort  = isset( self::orders( $list )[ $sort ] ) ? $sort : '';
		$where = array();
		$query = array_filter( array( 'l_q' => $words, 'l_cat' => $group ) );

		foreach ( $list['fields'] as $key => $field ) {
			if ( ! $field['filter'] ) {
				continue;
			}

			if ( in_array( $field['type'], array( 'number', 'price', 'date' ), true ) ) {
				foreach ( array( 'min', 'max' ) as $end ) {
					$name  = 'l_' . $key . '_' . $end;
					$value = $get( $name );
					$value = is_string( $value ) ? Values::clean( $value, $field ) : '';

					if ( '' !== $value ) {
						$where[ $key ][ $end ] = (float) str_replace( 'date' === $field['type'] ? '-' : ' ', '', $value );
						$query[ $name ]        = $value;
					}
				}
			} elseif ( 'yes' === $field['type'] ) {
				if ( '1' === $get( 'l_' . $key ) ) {
					$where[ $key ]        = array( 'min' => 1 );
					$query[ 'l_' . $key ] = '1';
				}
			} else {
				$value = array_slice( array_filter( (array) $get( 'l_' . $key ), 'is_string' ), 0, 20 );
				$value = isset( $field['choices'] )
					? array_values( array_intersect( $field['choices'], $value ) )
					: array_slice( array_filter( array_map( 'sanitize_text_field', $value ), 'strlen' ), 0, 1 );

				if ( $value ) {
					$where[ $key ]        = array( 'choices' === $field['type'] ? 'all' : 'in' => $value );
					$query[ 'l_' . $key ] = $value;
				}
			}
		}

		return array(
			'words' => $words,
			'group' => $group,
			'where' => $where,
			'sort'  => $sort,
			'page'  => is_scalar( $get( 'l_page' ) ) ? max( 1, absint( $get( 'l_page' ) ) ) : 1,
			'query' => $query,
		);
	}

	/**
	 * Ways to sort a list.
	 *
	 * @param array $list
	 * @return string[]
	 */
	public static function orders( $list ) {
		$orders = array(
			'newest' => __( 'Newest first', 'mantrabrain-starter-sites' ),
			'byname' => __( 'By name', 'mantrabrain-starter-sites' ),
		);

		foreach ( $list['fields'] as $key => $field ) {
			if ( ! $field['filter'] && ! $field['card'] ) {
				continue;
			}

			if ( 'date' === $field['type'] ) {
				/* translators: %s: name of a date, for example Starts */
				$orders[ $key . '-up' ] = sprintf( __( '%s: soonest first', 'mantrabrain-starter-sites' ), $field['label'] );
			} elseif ( in_array( $field['type'], array( 'number', 'price' ), true ) ) {
				/* translators: %s: name of a number, for example Price */
				$orders[ $key . '-up' ] = sprintf( __( '%s: low to high', 'mantrabrain-starter-sites' ), $field['label'] );
				/* translators: %s: name of a number, for example Price */
				$orders[ $key . '-down' ] = sprintf( __( '%s: high to low', 'mantrabrain-starter-sites' ), $field['label'] );
			}
		}

		return $orders;
	}

	/**
	 * The order for Index::find().
	 *
	 * @param string $sort
	 * @param array  $list
	 * @return string
	 */
	private static function order( $sort, $list ) {
		$sort = $sort ? $sort : $list['order'];

		return preg_match( '/^(.+)-(up|down)$/', $sort, $m ) ? ( 'up' === $m[2] ? '+' : '-' ) . $m[1] : $sort;
	}

	/*
	 * Output.
	 */

	/**
	 * The block for visitors. The words they search for stand in it.
	 *
	 * @param array $attrs
	 * @return string
	 */
	public static function render( $attrs ) {
		return \Mantrio\Core\Text::still( self::draw( $attrs ) );
	}

	/**
	 * @param array $attrs
	 * @return string
	 */
	private static function draw( $attrs ) {
		$list       = Lists::pick( $attrs['list'] );
		$is_virtual = ! $list && self::$is_studio;
		$list       = $is_virtual ? Lists::from_kind( $attrs['list'] ? $attrs['list'] : 'property' ) : $list;

		if ( ! $list || ( ! $is_virtual && ! $list['live'] && ! Lists::can_edit() ) ) {
			return '';
		}

		self::enqueue();

		$show    = in_array( $attrs['show'], self::LAYOUTS, true ) ? $attrs['show'] : 'cards';
		$filters = in_array( $attrs['filters'], array( 'side', 'top' ), true ) && 'find' !== $show && 'lead' !== $show ? $attrs['filters'] : '';
		$fields  = array_values( array_intersect( (array) $attrs['fields'], array_keys( $list['fields'] ) ) );
		$fields  = $fields || array( '-' ) === $attrs['fields'] ? $fields : array_keys( array_filter( wp_list_pluck( $list['fields'], 'card' ) ) );
		$tone    = in_array( $attrs['tone'], array( 'light', 'soft', 'dark', 'brand' ), true ) ? $attrs['tone'] : 'light';
		$class   = 'mantrio-list is-tone-' . $tone . ( $filters ? ' has-' . $filters : '' );

		if ( ! empty( $attrs['align'] ) ) {
			$class .= ' align' . sanitize_html_class( $attrs['align'] );
		}
		if ( 'find' === $show ) {
			self::$turn = 1;

			return '<div class="' . esc_attr( $class ) . '">' . self::finder( $list, $is_virtual ) . '</div>';
		}

		// The address speaks to one list of the page.
		if ( $filters ) {
			// Some plugins draw a page more than once. The same list keeps its turn.
			$print                 = md5( (string) wp_json_encode( $attrs ) );
			self::$turns[ $print ] = isset( self::$turns[ $print ] ) ? self::$turns[ $print ] : count( self::$turns ) + 1;
			self::$turn            = self::$turns[ $print ];
		}

		$can_ask = $filters && ! $is_virtual && self::$turn === ( isset( $_GET['l_list'] ) && is_scalar( $_GET['l_list'] ) ? max( 1, absint( $_GET['l_list'] ) ) : 1 ); // phpcs:ignore WordPress.Security.NonceVerification -- A search.
		$asked   = $can_ask ? self::asked( $list, (int) $attrs['group'] ) : array( 'words' => '', 'group' => 0, 'where' => array(), 'sort' => '', 'page' => 1, 'query' => array() );
		$count   = max( 1, min( 60, (int) $attrs['count'] ) );

		if ( $is_virtual ) {
			$items = array_slice( Entries::virtual_items( $list ), 0, $count );
			$found = array( 'total' => count( $items ), 'pages' => 1, 'page' => 1 );
		} else {
			$sort  = $asked['sort'] ? $asked['sort'] : ( isset( self::orders( $list )[ $attrs['order'] ] ) || in_array( $attrs['order'], array( 'soonest', 'starfirst' ), true ) ? $attrs['order'] : '' );
			$found = Index::find(
				$list,
				array(
					'words' => $asked['words'],
					'group' => $asked['group'] ? $asked['group'] : (int) $attrs['group'],
					'where' => $asked['where'],
					'order' => self::order( $sort, $list ),
					'star'  => ! empty( $attrs['star'] ),
					'count' => $count,
					'page'  => $asked['page'],
					'total' => (bool) $filters,
				)
			);
			$items = Entries::items( $found['ids'], $list );
		}

		$html = self::entries( $items, $list, $show, $fields, (int) $attrs['columns'] );

		if ( ! $filters ) {
			if ( '' === $html ) {
				return self::$is_studio || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ? '<div class="' . esc_attr( $class ) . '"><p class="mantrio-list__none">' . esc_html( empty( $attrs['star'] ) ? __( 'This list has no entries yet. Add the first one under Lists.', 'mantrabrain-starter-sites' ) : __( 'No entry is recommended yet. Mark some with the star under Lists.', 'mantrabrain-starter-sites' ) ) . '</p></div>' : '';
			}

			return '<div class="' . esc_attr( $class ) . '">' . $html . '</div>';
		}

		$here = self::here( $list );

		return '<div class="' . esc_attr( $class ) . '" id="' . self::anchor() . '">'
			. self::form( $list, $asked, $filters, $here, $is_virtual, ! empty( $attrs['group'] ) )
			. '<div class="mantrio-list__main">' . self::head( $list, $asked, $found['total'], $here, (string) $attrs['order'] )
			. ( $html ? $html : self::nothing( $list, $asked, $here ) )
			. self::numbers( $found, $asked, $here ) . '</div></div>';
	}

	/**
	 * Address of the page the list stands on.
	 *
	 * @param array $list
	 * @return string
	 */
	private static function here( $list ) {
		if ( self::$is_studio || is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return '#';
		}
		if ( is_singular() ) {
			return (string) get_permalink( get_queried_object_id() );
		}
		if ( is_tax() ) {
			return (string) get_term_link( get_queried_object() );
		}

		$url = Lists::url( $list );

		return $url ? $url : home_url( '/' );
	}

	/**
	 * @param string $here
	 * @param array  $query
	 * @return string Not escaped.
	 */
	private static function address( $here, $query ) {
		$query += $query && self::$turn > 1 ? array( 'l_list' => self::$turn ) : array();

		return '#' === $here ? '#' : ( $query ? $here . ( strpos( $here, '?' ) ? '&' : '?' ) . http_build_query( $query, '', '&' ) : $here ) . '#' . self::anchor();
	}

	/**
	 * Where on the page the list is that is drawn now.
	 *
	 * @return string
	 */
	private static function anchor() {
		return 'mantrio-list' . ( self::$turn > 1 ? '-' . self::$turn : '' );
	}

	/*
	 * Entries.
	 */

	/**
	 * Entries in one of the layouts.
	 *
	 * @param array[]  $items
	 * @param array    $list
	 * @param string   $show
	 * @param string[] $fields
	 * @param int      $columns
	 * @return string
	 */
	public static function entries( $items, $list, $show, $fields, $columns = 3 ) {
		if ( ! $items ) {
			return '';
		}
		if ( 'table' === $show ) {
			return self::table( $items, $list, $fields );
		}

		// One photo in a row of cards without any looks like a mistake, and so does a card without one among others.
		$photos = $list['photo'] && array_filter(
			$items,
			static function ( $item ) {
				return $item['photo'] || $item['src'];
			}
		);
		$show   = 'lead' === $show && count( $items ) < 2 ? 'rows' : $show;
		$html   = '';

		foreach ( $items as $i => $item ) {
			$html .= self::card( $item, $list, $fields, $photos, 'cards' === $show || ( 'lead' === $show && ! $i ) );
		}

		return '<ul class="mantrio-entries is-' . esc_attr( $show . ( $photos ? '' : ' is-plain' ) ) . '"' . ( 'cards' === $show ? ' style="--n:' . max( 1, min( 4, $columns ) ) . '"' : '' ) . '>' . $html . '</ul>';
	}

	/**
	 * One entry.
	 *
	 * @param array    $item
	 * @param array    $list
	 * @param string[] $fields
	 * @param bool     $photos
	 * @param bool     $is_large
	 * @return string
	 */
	private static function card( $item, $list, $fields, $photos, $is_large ) {
		$badge = '';
		$price = '';
		$place = '';
		$facts = '';

		foreach ( $fields as $key ) {
			$field = $list['fields'][ $key ];
			$text  = Values::plain( $item['values'][ $key ], $field, $list );

			if ( '' === $text ) {
				continue;
			}
			if ( 'choice' === $field['type'] && '' === $badge && $photos && $is_large ) {
				$badge = '<span class="mantrio-entry__badge">' . esc_html( $text ) . '</span>';
			} elseif ( 'price' === $field['type'] && '' === $price ) {
				$price = '<p class="mantrio-entry__price"><span class="mantrio-hide">' . esc_html( $field['label'] ) . ': </span>' . esc_html( $text ) . '</p>';
			} elseif ( 'place' === $field['type'] && '' === $place ) {
				$place = '<p class="mantrio-entry__place"><svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M20 10c0 5-5.5 10.2-7.4 11.8a1 1 0 0 1-1.2 0C9.5 20.2 4 15 4 10a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>' . esc_html( $text ) . '</p>';
			} else {
				$facts .= '<li>' . self::fact( $text, $item['values'][ $key ], $field ) . '</li>';
			}
		}

		$photo = '';

		if ( $photos ) {
			$photo = '<div class="mantrio-entry__photo">' . self::photo( $item, $is_large ? '(max-width:600px) 100vw, 400px' : '240px', $is_large ? 'medium_large' : 'medium' ) . $badge . '</div>';
		}

		return '<li class="mantrio-entry' . ( $is_large ? ' is-large' : '' ) . '">' . $photo . '<div class="mantrio-entry__text">'
			. ( $item['group'] || $item['sample'] ? '<p class="mantrio-entry__group">' . ( $item['sample'] ? '<span class="mantrio-entry__sample">' . esc_html__( 'Sample', 'mantrabrain-starter-sites' ) . '</span> ' : '' ) . esc_html( $item['group'] ) . '</p>' : '' )
			. '<h3 class="mantrio-entry__title"><a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['title'] ) . '</a></h3>'
			. $place . ( $facts ? '<ul class="mantrio-entry__facts">' . $facts . '</ul>' : '' ) . $price . '</div></li>';
	}

	/**
	 * A fact that says by itself what it is.
	 *
	 * @param string $text
	 * @param mixed  $value
	 * @param array  $field
	 * @return string HTML.
	 */
	private static function fact( $text, $value, $field ) {
		if ( 'yes' === $field['type'] ) {
			return esc_html( $field['label'] );
		}

		$is_year  = 'number' === $field['type'] && $value >= 1900 && $value <= 2100;
		$is_clear = ! in_array( $field['type'], array( 'date', 'number', 'price' ), true ) || ! empty( $field['unit'] ) || $is_year;

		return '<span class="' . ( $is_clear ? 'mantrio-hide' : 'mantrio-entry__label' ) . '">' . esc_html( $field['label'] ) . ': </span>' . esc_html( $text );
	}

	/**
	 * @param array  $item
	 * @param string $sizes
	 * @param string $size
	 * @return string
	 */
	public static function photo( $item, $sizes, $size = 'medium_large' ) {
		if ( $item['photo'] ) {
			$html = wp_get_attachment_image( $item['photo'], $size, false, array( 'alt' => '', 'sizes' => $sizes ) );

			if ( $html ) {
				return $html;
			}
		}
		if ( $item['src'] ) {
			return '<img src="' . esc_url( $item['src'] ) . '" alt="" loading="lazy">';
		}

		return '<span class="mantrio-entry__blank" aria-hidden="true">' . esc_html( mb_strtoupper( mb_substr( trim( $item['title'] ), 0, 1 ) ) ) . '</span>';
	}

	/**
	 * @param array[]  $items
	 * @param array    $list
	 * @param string[] $fields
	 * @return string
	 */
	private static function table( $items, $list, $fields ) {
		// Columns nobody filled in only take room.
		$fields = array_filter(
			$fields,
			static function ( $key ) use ( $items ) {
				foreach ( $items as $item ) {
					if ( '' !== $item['values'][ $key ] && array() !== $item['values'][ $key ] ) {
						return true;
					}
				}

				return false;
			}
		);
		$head   = '<th scope="col">' . esc_html( $list['one'] ) . '</th>';
		$rows   = '';

		foreach ( $fields as $key ) {
			$head .= '<th scope="col" class="is-' . esc_attr( $list['fields'][ $key ]['type'] ) . '">' . esc_html( $list['fields'][ $key ]['label'] ) . '</th>';
		}
		foreach ( $items as $item ) {
			$rows .= '<tr><th scope="row"><a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['title'] ) . '</a>' . ( $item['sample'] ? ' <span class="mantrio-entry__sample">' . esc_html__( 'Sample', 'mantrabrain-starter-sites' ) . '</span>' : '' ) . '</th>';

			foreach ( $fields as $key ) {
				$field = $list['fields'][ $key ];
				$text  = Values::plain( $item['values'][ $key ], Values::beside_label( $field ), $list );
				$rows .= '<td class="is-' . esc_attr( $field['type'] ) . '"' . ( '' === $text ? ' data-empty' : '' ) . ' data-label="' . esc_attr( $field['label'] ) . '">' . esc_html( $text ) . '</td>';
			}

			$rows .= '</tr>';
		}

		return '<div class="mantrio-table"><table><thead><tr>' . $head . '</tr></thead><tbody>' . $rows . '</tbody></table></div>';
	}

	/*
	 * Search and filters.
	 */

	/**
	 * The form.
	 *
	 * @param array  $list
	 * @param array  $asked
	 * @param string $where side or top.
	 * @param string $here
	 * @param bool   $is_virtual
	 * @param bool   $is_group   The owner chose one category.
	 * @return string
	 */
	private static function form( $list, $asked, $where, $here, $is_virtual, $is_group ) {
		$ranges = $is_virtual ? array() : Index::ranges( $list );
		$parts  = array();
		$groups = $is_group ? array() : self::groups( $list, $is_virtual );

		if ( $groups ) {
			$parts[] = self::select( 'l_cat', $list['group'], $groups, $asked['group'] ? (string) $asked['group'] : '' );
		}

		foreach ( $list['fields'] as $key => $field ) {
			if ( ! $field['filter'] ) {
				continue;
			}

			$name = 'l_' . $key;
			$now  = isset( $asked['query'][ $name ] ) ? (array) $asked['query'][ $name ] : array();
			$some = isset( $ranges[ $key ] ) ? array_filter( $ranges[ $key ], 'strlen' ) : array();

			// A filter that changes nothing, because no entry has the field or all say the same, only takes room.
			if ( ! $is_virtual && 'date' !== $field['type'] && ! preg_grep( '/^' . $name . '(_min|_max)?$/', array_keys( $asked['query'] ) ) ) {
				if ( ! $some || ( in_array( $field['type'], array( 'number', 'price' ), true ) && $some[0] === $some[1] ) ) {
					continue;
				}
			}
			if ( ! $is_virtual && isset( $field['choices'] ) ) {
				$field['choices'] = array_values( array_intersect( $field['choices'], array_merge( $some, $now ) ) );
			}

			switch ( $field['type'] ) {
				case 'number':
				case 'price':
				case 'date':
					$parts[] = self::range( $name, $field, $asked['query'], isset( $ranges[ $key ] ) ? $ranges[ $key ] : array(), $list );
					break;

				case 'yes':
					$parts[] = '<div class="mantrio-filter is-checks"><label><input type="checkbox" name="' . esc_attr( $name ) . '" value="1"' . checked( (bool) $now, true, false ) . '> ' . esc_html( $field['label'] ) . '</label></div>';
					break;

				case 'choice':
				case 'choices':
					$parts[] = 'side' === $where && count( $field['choices'] ) < 9 || 'choices' === $field['type']
						? self::checks( $name, $field, $now )
						: self::select( $name . '[]', $field['label'], array_combine( $field['choices'], $field['choices'] ), $now ? $now[0] : '' );
					break;

				default:
					// What was typed freely is a choice when there are not too many of them.
					$known = isset( $ranges[ $key ] ) && is_array( $ranges[ $key ] ) ? array_filter( $ranges[ $key ], 'strlen' ) : array();

					if ( count( $known ) > 1 && count( $known ) <= 60 ) {
						$parts[] = self::select( $name, $field['label'], array_combine( $known, $known ), $now ? $now[0] : '' );
					}
			}
		}

		$words  = '<div class="mantrio-filter is-words"><label for="' . self::anchor() . '-q">' . esc_html__( 'Search', 'mantrabrain-starter-sites' ) . '</label><input type="search" id="' . self::anchor() . '-q" name="l_q" value="' . esc_attr( $asked['words'] ) . '" placeholder="' . esc_attr__( 'Name, place or word', 'mantrabrain-starter-sites' ) . '" maxlength="100"></div>';
		$button = '<button type="submit">' . esc_html__( 'Show', 'mantrabrain-starter-sites' ) . '</button>';
		$count  = count( array_diff_key( $asked['query'], array( 'l_q' => 1 ) ) );
		$label  = esc_html__( 'Filters', 'mantrabrain-starter-sites' ) . ( $count ? ' <b>' . $count . '</b>' : '' );
		$html   = '<form class="mantrio-list__form" role="search" method="get" action="' . esc_url( strtok( '#' === $here ? '#' : $here, '?' ) ) . '#' . self::anchor() . '" aria-label="' . esc_attr( $list['many'] ) . '">' . self::hidden( $here, $asked['sort'] );

		if ( 'top' === $where ) {
			$first = array_splice( $parts, 0, 2 );

			return $html . '<div class="mantrio-list__line">' . $words . implode( '', $first ) . $button . '</div>'
				. ( $parts ? '<details class="mantrio-list__more"><summary>' . $label . '</summary><div class="mantrio-list__parts">' . implode( '', $parts ) . '</div></details>' : '' ) . '</form>';
		}

		return $html . '<div class="mantrio-list__line">' . $words . '</div>'
			. ( $parts ? '<details class="mantrio-list__more"><summary>' . $label . '</summary><div class="mantrio-list__parts">' . implode( '', $parts ) . '</div></details>' : '' ) . $button . '</form>';
	}

	/**
	 * What the address had before the form is sent: the number of the page on sites with plain addresses.
	 *
	 * @param string $here
	 * @param string $sort
	 * @return string
	 */
	private static function hidden( $here, $sort = '' ) {
		$html = '';
		wp_parse_str( (string) wp_parse_url( $here, PHP_URL_QUERY ), $query );

		foreach ( array_filter( $query + array( 'l_sort' => $sort, 'l_list' => self::$turn > 1 ? (string) self::$turn : '' ), 'is_string' ) as $name => $value ) {
			$html .= '' !== $value ? '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">' : '';
		}

		return $html;
	}

	/**
	 * Categories with entries.
	 *
	 * @param array $list
	 * @param bool  $is_virtual
	 * @return string[]
	 */
	private static function groups( $list, $is_virtual ) {
		if ( $is_virtual ) {
			$names = Kinds::get( $list['kind'] )['groups'];

			return $names ? array_combine( $names, $names ) : array();
		}

		$terms = get_terms( array( 'taxonomy' => Lists::taxonomy( $list['id'] ), 'hide_empty' => true, 'number' => 200 ) );
		$names = array();

		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			$names[ (string) $term->term_id ] = html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' );
		}

		return $names;
	}

	/**
	 * @param string   $name
	 * @param string   $label
	 * @param string[] $options
	 * @param string   $now
	 * @return string
	 */
	private static function select( $name, $label, $options, $now ) {
		$id   = self::anchor() . '-' . sanitize_html_class( strtr( $name, '_[]', '-  ' ) );
		$html = '<option value="">' . esc_html__( 'All', 'mantrabrain-starter-sites' ) . '</option>';

		foreach ( $options as $value => $text ) {
			$html .= '<option value="' . esc_attr( $value ) . '"' . selected( (string) $value, $now, false ) . '>' . esc_html( $text ) . '</option>';
		}

		return '<div class="mantrio-filter"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">' . $html . '</select></div>';
	}

	/**
	 * @param string   $name
	 * @param array    $field
	 * @param string[] $now
	 * @return string
	 */
	private static function checks( $name, $field, $now ) {
		$html = '';

		foreach ( $field['choices'] as $choice ) {
			$html .= '<label><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $choice ) . '"' . checked( in_array( $choice, $now, true ), true, false ) . '> ' . esc_html( $choice ) . '</label>';
		}

		return '<fieldset class="mantrio-filter is-checks"><legend>' . esc_html( $field['label'] ) . '</legend>' . $html . '</fieldset>';
	}

	/**
	 * From and to.
	 *
	 * @param string $name
	 * @param array  $field
	 * @param array  $query
	 * @param array  $range Smallest and largest there is.
	 * @param array  $list
	 * @return string
	 */
	private static function range( $name, $field, $query, $range, $list ) {
		$is_date = 'date' === $field['type'];
		$unit    = 'price' === $field['type'] ? trim( isset( Values::currencies()[ $list['currency'] ] ) ? Values::currencies()[ $list['currency'] ][0] : $list['currency'] ) : ( isset( $field['unit'] ) ? $field['unit'] : '' );
		// "Bedrooms (bed)" says it twice.
		$unit    = '' !== $unit && false !== mb_stripos( $field['label'], $unit ) ? '' : $unit;
		$html    = '';

		foreach ( array( 'min' => __( 'from', 'mantrabrain-starter-sites' ), 'max' => __( 'to', 'mantrabrain-starter-sites' ) ) as $end => $word ) {
			$value = isset( $query[ $name . '_' . $end ] ) ? $query[ $name . '_' . $end ] : '';
			$hint  = isset( $range[ 'min' === $end ? 0 : 1 ] ) ? $range[ 'min' === $end ? 0 : 1 ] : '';
			$html .= '<input ' . ( $is_date ? 'type="date"' : 'type="text" inputmode="decimal" placeholder="' . esc_attr( trim( $word . ' ' . ( '' !== $hint ? Values::short( $hint ) : '' ) ) ) . '"' ) . ' name="' . esc_attr( $name . '_' . $end ) . '" value="' . esc_attr( $value ) . '" aria-label="' . esc_attr( $field['label'] . ' ' . $word ) . '">';
		}

		return '<fieldset class="mantrio-filter is-range"><legend>' . esc_html( $field['label'] . ( $unit ? ' (' . $unit . ')' : '' ) ) . '</legend>' . $html . '</fieldset>';
	}

	/**
	 * How many there are, what was asked for, and the order.
	 *
	 * @param array  $list
	 * @param array  $asked
	 * @param int    $total
	 * @param string $here
	 * @param string $order Order the owner chose.
	 * @return string
	 */
	private static function head( $list, $asked, $total, $here, $order ) {
		$query = $asked['query'] + array_filter( array( 'l_sort' => $asked['sort'] ) );
		$chips = '';
		$chip  = static function ( $text, $rest ) use ( $here ) {
			/* translators: %s: a filter, for example Garden */
			return '<li><a href="' . esc_url( self::address( $here, $rest ) ) . '" aria-label="' . esc_attr( sprintf( __( 'Remove: %s', 'mantrabrain-starter-sites' ), $text ) ) . '">' . esc_html( $text ) . \Mantrio\Design\Classes::svg( 'x', 15 ) . '</a></li>';
		};

		foreach ( $asked['query'] as $name => $value ) {
			$rest = array_diff_key( $query, array( $name => 1 ) );

			if ( 'l_q' === $name ) {
				$chips .= $chip( '"' . $value . '"', $rest );
			} elseif ( 'l_cat' === $name ) {
				$chips .= $chip( html_entity_decode( get_term( $value )->name, ENT_QUOTES, 'UTF-8' ), $rest );
			} elseif ( is_array( $value ) ) {
				foreach ( $value as $one ) {
					$others = array_values( array_diff( $value, array( $one ) ) );
					$chips .= $chip( $one, $others ? array_merge( $query, array( $name => $others ) ) : $rest );
				}
			} else {
				$is_end = preg_match( '/^l_(.+)_(min|max)$/', $name, $m ) && isset( $list['fields'][ $m[1] ] );
				$field  = Values::beside_label( $list['fields'][ $is_end ? $m[1] : substr( $name, 2 ) ] );
				$chips .= $chip( $is_end ? $field['label'] . ' ' . ( 'min' === $m[2] ? __( 'from', 'mantrabrain-starter-sites' ) : __( 'to', 'mantrabrain-starter-sites' ) ) . ' ' . Values::plain( $value, $field, $list ) : $field['label'], $rest );
			}
		}

		$orders = self::orders( $list );
		$now    = $asked['sort'] ? $asked['sort'] : ( isset( $orders[ $order ] ) ? $order : $list['order'] );
		$links  = '';

		if ( 'soonest' === $now ) {
			$dates = array_keys( wp_list_filter( $list['fields'], array( 'type' => 'date' ) ) );
			$now   = $dates ? $dates[0] . '-up' : 'newest';
		}
		foreach ( $orders as $key => $text ) {
			$links .= '<li><a href="' . esc_url( self::address( $here, array_merge( $asked['query'], array( 'l_sort' => $key ) ) ) ) . '"' . ( $key === $now ? ' aria-current="true"' : '' ) . '>' . esc_html( $text ) . '</a></li>';
		}

		/* translators: %s: a number */
		$sum = sprintf( _n( '%s result', '%s results', $total, 'mantrabrain-starter-sites' ), number_format_i18n( $total ) );

		return '<div class="mantrio-list__head"><h2 class="mantrio-list__sum">' . esc_html( $sum ) . '</h2>'
			. ( $total > 1 ? '<details class="mantrio-list__sort"><summary><span class="mantrio-hide">' . esc_html__( 'Order:', 'mantrabrain-starter-sites' ) . ' </span>' . esc_html( isset( $orders[ $now ] ) ? $orders[ $now ] : $orders['newest'] ) . '</summary><ul>' . $links . '</ul></details>' : '' )
			. ( $chips ? '<ul class="mantrio-list__chips" aria-label="' . esc_attr__( 'Chosen filters', 'mantrabrain-starter-sites' ) . '">' . $chips . '<li><a class="is-all" href="' . esc_url( self::address( $here, array() ) ) . '">' . esc_html__( 'Show all', 'mantrabrain-starter-sites' ) . '</a></li></ul>' : '' ) . '</div>';
	}

	/**
	 * @param array  $list
	 * @param array  $asked
	 * @param string $here
	 * @return string
	 */
	private static function nothing( $list, $asked, $here ) {
		return '<div class="mantrio-list__none">' . ( $asked['query']
			? '<p><strong>' . esc_html__( 'Nothing fits all of this.', 'mantrabrain-starter-sites' ) . '</strong> ' . esc_html__( 'Take away one of the filters, or look at everything.', 'mantrabrain-starter-sites' ) . '</p><p><a href="' . esc_url( self::address( $here, array() ) ) . '">' . esc_html__( 'Show all', 'mantrabrain-starter-sites' ) . '</a></p>'
			: '<p>' . esc_html__( 'There is nothing here at the moment.', 'mantrabrain-starter-sites' ) . '</p>' ) . '</div>';
	}

	/**
	 * Numbers of the pages.
	 *
	 * @param array  $found
	 * @param array  $asked
	 * @param string $here
	 * @return string
	 */
	private static function numbers( $found, $asked, $here ) {
		if ( $found['pages'] < 2 ) {
			return '';
		}

		$query = $asked['query'] + array_filter( array( 'l_sort' => $asked['sort'] ) );
		$now   = $found['page'];
		$last  = $found['pages'];
		$link  = static function ( $page, $text, $more = '' ) use ( $query, $here ) {
			return '<li><a href="' . esc_url( self::address( $here, $page > 1 ? $query + array( 'l_page' => $page ) : $query ) ) . '"' . $more . '>' . $text . '</a></li>';
		};
		$html  = $now > 1 ? $link( $now - 1, \Mantrio\Design\Classes::svg( 'arrow-left' ) . '<span class="mantrio-hide">' . esc_html__( 'Page before', 'mantrabrain-starter-sites' ) . '</span>', ' rel="prev"' ) : '';
		$shown = 0;

		for ( $page = 1; $page <= $last; $page++ ) {
			if ( 1 === $page || $last === $page || abs( $page - $now ) <= 1 ) {
				$html .= $shown && $page - $shown > 1 ? '<li aria-hidden="true">…</li>' : '';
				/* translators: %s: number of a page */
				$html .= $link( $page, number_format_i18n( $page ), ( $page === $now ? ' aria-current="page"' : '' ) . ' aria-label="' . esc_attr( sprintf( __( 'Page %s', 'mantrabrain-starter-sites' ), number_format_i18n( $page ) ) ) . '"' );
				$shown = $page;
			}
		}

		$html .= $now < $last ? $link( $now + 1, '<span class="mantrio-hide">' . esc_html__( 'Next page', 'mantrabrain-starter-sites' ) . '</span>' . \Mantrio\Design\Classes::svg( 'arrow-right' ), ' rel="next"' ) : '';

		return '<nav class="mantrio-list__pages" aria-label="' . esc_attr__( 'Pages', 'mantrabrain-starter-sites' ) . '"><ul>' . $html . '</ul></nav>';
	}

	/**
	 * A large search field that leads to the whole list.
	 *
	 * @param array $list
	 * @param bool  $is_virtual
	 * @return string
	 */
	private static function finder( $list, $is_virtual ) {
		$url    = self::$is_studio || ! Lists::url( $list ) ? '#' : Lists::url( $list );
		$groups = self::groups( $list, $is_virtual );
		$pills  = '';

		foreach ( array_slice( $groups, 0, 8, true ) as $id => $name ) {
			$pills .= '<li><a href="' . esc_url( self::address( $url, array( 'l_cat' => $id ) ) ) . '">' . esc_html( $name ) . '</a></li>';
		}

		return '<form class="mantrio-finder" role="search" method="get" action="' . esc_url( strtok( $url, '?' ) ) . '">' . self::hidden( $url )
			/* translators: %s: what a list contains, for example Properties */
			. '<label class="mantrio-hide" for="mantrio-find">' . esc_html( sprintf( __( 'Search: %s', 'mantrabrain-starter-sites' ), $list['many'] ) ) . '</label><input type="search" id="mantrio-find" name="l_q" placeholder="' . esc_attr__( 'Name, place or word', 'mantrabrain-starter-sites' ) . '" maxlength="100"><button type="submit">' . esc_html__( 'Search', 'mantrabrain-starter-sites' ) . '</button></form>'
			. ( count( $groups ) > 1 ? '<ul class="mantrio-pills" aria-label="' . esc_attr( $list['group'] ) . '">' . $pills . '</ul>' : '' );
	}
}
