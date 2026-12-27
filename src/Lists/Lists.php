<?php
/**
 * Lists: homes, jobs, places, events and whatever else people want to collect and show.
 *
 * A list is a name, an address and some fields. Its entries are posts of a type of their own, mantrio_ and the key of the
 * list, with their values in post meta. So the data belongs to the site; Lists::code() gives the few lines that keep the
 * entries and their pages without this plugin.
 *
 * A new list is only for the people who work on the site. Visitors see it after the launch of a website that shows it.
 *
 * @package Mantrio
 */

namespace Mantrio\Lists;

use Mantrio\Core\Settings;
use Mantrio\Core\Text;
use Mantrio\Builder\Sites;
use Mantrio\Shop\Shop;

defined( 'ABSPATH' ) || exit;

/**
 * Lists class.
 */
final class Lists {

	const OPTION = 'mantrio_lists';

	/** Lists the owner removed: id => name. Sections that name one stay empty instead of showing another list. */
	const GONE = 'mantrio_lists_gone';

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'init', array( __CLASS__, 'register' ), 5 );
		add_action( 'transition_post_status', array( __CLASS__, 'page_status' ), 10, 3 );
		add_action( 'deleted_post', array( __CLASS__, 'page_gone' ) );

		Block::hooks();
		Rest::hooks();
		add_action( 'enqueue_block_editor_assets', array( Editor::class, 'block' ) );

		if ( ! self::all() ) {
			return;
		}

		Index::hooks();
		Entries::hooks();
		Page::hooks();
		Editor::hooks();
	}

	/*
	 * Who may do what.
	 */

	/**
	 * Write and change entries.
	 *
	 * @return bool
	 */
	public static function can_edit() {
		return current_user_can( 'edit_pages' );
	}

	/**
	 * Make lists and change their names and fields.
	 *
	 * @return bool
	 */
	public static function can_change() {
		return current_user_can( 'manage_options' ) || current_user_can( 'edit_theme_options' );
	}

	/*
	 * Definitions.
	 */

	/**
	 * @return array[] id => list
	 */
	public static function all() {
		$all = get_option( self::OPTION );

		// This runs on every page. A damaged entry must not take the website down.
		return is_array( $all ) ? array_filter( $all, 'is_array' ) : array();
	}

	/**
	 * @param string $id
	 * @return array|null
	 */
	public static function get( $id ) {
		$all = self::all();

		return is_string( $id ) && isset( $all[ $id ] ) ? $all[ $id ] : null;
	}

	/**
	 * Whether the owner removed this list, and did not begin it again.
	 *
	 * @param string $id
	 * @return bool
	 */
	public static function is_gone( $id ) {
		return is_string( $id ) && '' !== $id && isset( self::gone()[ $id ] );
	}

	/**
	 * @return string[] id => name
	 */
	public static function gone() {
		return array_diff_key( array_filter( (array) get_option( self::GONE, array() ), 'is_string' ), self::all() );
	}

	/**
	 * Remember that the owner removed a list.
	 *
	 * @param array $list
	 */
	public static function mark_gone( $list ) {
		update_option( self::GONE, array_slice( array( $list['id'] => $list['many'] ) + self::gone(), 0, 50, true ), true );
	}

	/**
	 * A new website may have the lists again that were removed before.
	 *
	 * @param array $site
	 */
	public static function expect( $site ) {
		$gone = self::gone();
		$rest = $gone;

		foreach ( $gone ? $site['pages'] : array() as $page ) {
			foreach ( $page['sections'] as $item ) {
				if ( isset( $item['data']['list'] ) && is_string( $item['data']['list'] ) && Kinds::get( $item['data']['list'] ) ) {
					unset( $rest[ $item['data']['list'] ] );
				}
			}
		}
		if ( $rest !== $gone ) {
			update_option( self::GONE, $rest, true );
		}
	}

	/**
	 * The list a section names; the first one when it names none.
	 *
	 * @param string $id
	 * @return array|null
	 */
	public static function pick( $id ) {
		if ( '' === (string) $id ) {
			$all = self::all();

			return $all ? reset( $all ) : null;
		}

		return self::get( $id );
	}

	/**
	 * @param string $id
	 * @return string Post type.
	 */
	public static function type( $id ) {
		return 'mantrio_' . $id;
	}

	/**
	 * @param string $id
	 * @return string Taxonomy.
	 */
	public static function taxonomy( $id ) {
		return 'mantrio_' . $id . '_group';
	}

	/**
	 * @param string $type Post type.
	 * @return array|null
	 */
	public static function of_type( $type ) {
		return 0 === strpos( $type, 'mantrio_' ) ? self::get( substr( $type, strlen( 'mantrio_' ) ) ) : null;
	}

	/**
	 * A list as a kind describes it, before it is made.
	 *
	 * @param string $kind
	 * @return array|null
	 */
	public static function from_kind( $kind ) {
		$from = Kinds::get( $kind );

		if ( ! $from ) {
			return null;
		}

		$list = self::clean( array_merge( $from, array( 'kind' => $kind ) ) );

		$list['id']      = $kind;
		$list['virtual'] = true;

		return $list;
	}

	/**
	 * Check a definition. What only the plugin writes comes from the stored one.
	 *
	 * @param array $input
	 * @param array $old
	 * @return array
	 */
	public static function clean( $input, $old = array() ) {
		$input = array_merge( $old, is_array( $input ) ? $input : array() );
		$text  = static function ( $name, $most = 60 ) use ( $input ) {
			return isset( $input[ $name ] ) && is_scalar( $input[ $name ] ) ? mb_substr( Text::line( (string) $input[ $name ] ), 0, $most ) : '';
		};

		$many   = $text( 'many' ) ? $text( 'many' ) : __( 'Entries', 'mantrabrain-starter-sites' );
		$fields = array();

		foreach ( array_slice( isset( $input['fields'] ) ? (array) $input['fields'] : array(), 0, 40, true ) as $key => $field ) {
			if ( ! is_array( $field ) ) {
				continue;
			}

			$label = isset( $field['label'] ) && is_scalar( $field['label'] ) ? mb_substr( Text::line( (string) $field['label'] ), 0, 60 ) : '';
			$key   = isset( $field['key'] ) && is_string( $field['key'] ) ? $field['key'] : ( is_string( $key ) ? $key : '' );
			$known = isset( $old['fields'][ $key ] );

			if ( '' === $label ) {
				continue;
			}
			if ( ! $known && ( '' === $key || ! preg_match( '/^[a-z][a-z0-9_]{0,19}$/', $key ) || isset( $fields[ $key ] ) ) ) {
				$base = substr( trim( preg_replace( '/[^a-z0-9]+/', '_', strtolower( remove_accents( $label ) ) ), '_' ), 0, 16 );
				$base = preg_match( '/^[a-z]/', $base ) ? $base : 'field';
				// These names stand for something else in the address of a filtered list.
				$base = in_array( $base, array( 'q', 'cat', 'sort', 'page', 'list' ), true ) ? 'my_' . $base : $base;

				for ( $key = $base, $n = 2; isset( $fields[ $key ] ) || isset( $old['fields'][ $key ] ); $n++ ) {
					$key = $base . '_' . $n;
				}
			}

			// The type of a field stays: what is stored already would not fit another one.
			$type  = $known ? $old['fields'][ $key ]['type'] : ( isset( $field['type'] ) && is_string( $field['type'] ) && isset( Values::types()[ $field['type'] ] ) ? $field['type'] : 'text' );
			$clean = array(
				'label'  => $label,
				'type'   => $type,
				'card'   => ! empty( $field['card'] ) && in_array( $type, Values::ON_CARD, true ),
				'filter' => ! empty( $field['filter'] ) && in_array( $type, Values::FILTERS, true ),
			);

			if ( ! $known && in_array( $type, array( 'choice', 'choices' ), true ) && empty( $field['choices'] ) ) {
				// Nothing to choose from: a text says the same.
				$type          = 'text';
				$clean['type'] = $type;
			}
			if ( in_array( $type, array( 'choice', 'choices' ), true ) ) {
				$choices          = isset( $field['choices'] ) ? $field['choices'] : array();
				$choices          = is_array( $choices ) ? array_filter( $choices, 'is_scalar' ) : preg_split( '/\r?\n/', (string) $choices );
				$clean['choices'] = array();

				foreach ( array_slice( $choices, 0, 60 ) as $choice ) {
					// These signs separate choices in a file.
					$choice = mb_substr( trim( str_replace( array( '|', ';' ), ' ', Text::line( (string) $choice ) ) ), 0, 80 );

					if ( '' !== $choice && ! in_array( $choice, $clean['choices'], true ) ) {
						$clean['choices'][] = $choice;
					}
				}
			}
			if ( in_array( $type, array( 'number', 'price' ), true ) ) {
				$clean['unit'] = isset( $field['unit'] ) && is_scalar( $field['unit'] ) ? mb_substr( Text::line( (string) $field['unit'] ), 0, 20 ) : '';
			}

			$fields[ $key ] = $clean;
		}

		$over  = $text( 'over' );
		$over  = isset( $fields[ $over ] ) && 'date' === $fields[ $over ]['type'] ? $over : '';
		$order = $text( 'order' );
		$slug  = sanitize_title( $text( 'slug' ) ? $text( 'slug' ) : $many );
		$money = strtoupper( $text( 'currency' ) );

		return array(
			'id'       => isset( $old['id'] ) ? $old['id'] : '',
			'kind'     => isset( $old['kind'] ) ? $old['kind'] : ( Kinds::get( $text( 'kind' ) ) ? $text( 'kind' ) : 'entry' ),
			'one'      => $text( 'one' ) ? $text( 'one' ) : __( 'Entry', 'mantrabrain-starter-sites' ),
			'many'     => $many,
			'slug'     => $slug ? mb_substr( $slug, 0, 60 ) : 'list',
			'group'    => $text( 'group' ) ? $text( 'group' ) : __( 'Category', 'mantrabrain-starter-sites' ),
			'ask'      => $text( 'ask', 80 ),
			'photo'    => ! isset( $input['photo'] ) || $input['photo'],
			'over'     => $over,
			'order'    => in_array( $order, array( 'newest', 'byname', 'soonest' ), true ) ? $order : 'newest',
			'currency' => preg_match( '/^[A-Z]{3}$/', $money ) ? $money : self::currency(),
			'country'  => preg_match( '/^[A-Za-z]{2}$/', $text( 'country' ) ) ? strtoupper( $text( 'country' ) ) : '',
			'fields'   => $fields,
			'live'     => ! empty( $old['live'] ),
			'page'     => isset( $old['page'] ) ? $old['page'] : 0,
			'site'     => isset( $old['site'] ) ? $old['site'] : '',
			'made_by'  => isset( $old['made_by'] ) ? $old['made_by'] : '',
			'live_by'  => isset( $old['live_by'] ) ? $old['live_by'] : '',
		);
	}

	/**
	 * Currency of the shop, when there is one.
	 *
	 * @return string
	 */
	private static function currency() {
		$currency = '';

		if ( function_exists( 'get_woocommerce_currency' ) ) {
			$currency = get_woocommerce_currency();
		} elseif ( 'ambikly' === Shop::active() && is_callable( array( 'Ambikly\Support\Currency', 'active' ) ) ) {
			$currency = \Ambikly\Support\Currency::active();
		} else {
			// Another list may know it.
			$all      = self::all();
			$currency = $all ? end( $all )['currency'] : '';
		}

		return is_string( $currency ) && preg_match( '/^[A-Z]{3}$/', $currency ) ? $currency : 'USD';
	}

	/**
	 * Country of the shop. Nothing is guessed, because search engines take it for a fact.
	 *
	 * @return string
	 */
	private static function country() {
		return function_exists( 'WC' ) && WC()->countries ? (string) WC()->countries->get_base_country() : '';
	}

	/**
	 * @param array $list
	 */
	private static function write( $list ) {
		Settings::alone(
			array( self::OPTION ),
			static function () use ( $list ) {
				$all                = self::all();
				$all[ $list['id'] ] = $list;
				Settings::put( self::OPTION, $all, true );
			}
		);
	}

	/**
	 * Make a list.
	 *
	 * @param string $kind
	 * @param array  $names one, many, slug: what the owner calls it.
	 * @param string $record Launch that makes it.
	 * @return array|\WP_Error
	 */
	public static function make( $kind, $names = array(), $record = '' ) {
		$from = Kinds::get( $kind );

		if ( ! $from ) {
			return new \WP_Error( 'no_kind', __( 'This kind of list does not exist.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
		}
		if ( count( self::all() ) >= 20 ) {
			return new \WP_Error( 'too_many', __( 'Twenty lists are the most one site can have.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		}

		$names = array_filter( array_intersect_key( $names, array_flip( array( 'one', 'many' ) ) ) );
		$list  = self::clean( array_merge( $from, $names, array( 'kind' => $kind, 'country' => self::country() ) ) );
		$base  = $kind;

		if ( 'entry' === $kind && ! empty( $names['one'] ) ) {
			$own  = substr( preg_replace( '/[^a-z0-9]/', '', strtolower( remove_accents( $names['one'] ) ) ), 0, 9 );
			$base = $own ? $own : $base;
		}

		for ( $id = $base, $n = 2; self::get( $id ) || post_type_exists( self::type( $id ) ); $n++ ) {
			$id = $base . $n;
		}

		$list['id']      = $id;
		$list['slug']    = self::free_slug( $list['slug'], $id );
		$list['made_by'] = $record;

		$is_first = ! self::all();
		self::write( $list );

		if ( isset( get_option( self::GONE, array() )[ $id ] ) ) {
			// Without the ones that are there again.
			update_option( self::GONE, self::gone(), true );
		}

		if ( $is_first ) {
			// The rest of the plugin looks after lists only when there is one.
			Index::hooks();
			Entries::hooks();
		}

		Index::install();
		self::register_one( $list );

		foreach ( $from['groups'] as $name ) {
			wp_insert_term( $name, self::taxonomy( $id ) );
		}

		self::fresh_addresses();

		return $list;
	}

	/**
	 * An address no other list and no type of content has.
	 *
	 * @param string $slug
	 * @param string $id
	 * @return string
	 */
	private static function free_slug( $slug, $id ) {
		$taken = array();

		foreach ( self::all() as $list ) {
			if ( $list['id'] !== $id ) {
				$taken[] = $list['slug'];
			}
		}
		foreach ( get_post_types( array( 'publicly_queryable' => true ), 'objects' ) as $type ) {
			if ( self::type( $id ) !== $type->name && is_array( $type->rewrite ) && isset( $type->rewrite['slug'] ) ) {
				$taken[] = $type->rewrite['slug'];
			}
		}
		foreach ( get_taxonomies( array( 'publicly_queryable' => true ), 'objects' ) as $taxonomy ) {
			if ( is_array( $taxonomy->rewrite ) && isset( $taxonomy->rewrite['slug'] ) ) {
				$taken[] = $taxonomy->rewrite['slug'];
			}
		}

		$taken = array_merge( $taken, array( 'feed', 'page', 'author', 'search', 'comments', 'wp-admin', 'wp-content', 'wp-json' ) );

		for ( $new = $slug, $n = 2; in_array( $new, $taken, true ); $n++ ) {
			$new = $slug . '-' . $n;
		}

		return $new;
	}

	/**
	 * Change names and fields.
	 *
	 * @param string $id
	 * @param array  $input
	 * @return array|\WP_Error
	 */
	public static function save( $id, $input ) {
		$old = self::get( $id );

		if ( ! $old ) {
			return new \WP_Error( 'no_list', __( 'This list is not here any more.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
		}

		$list         = self::clean( $input, $old );
		$list['slug'] = self::free_slug( $list['slug'], $id );

		if ( isset( $input['live'] ) ) {
			$list['live']    = (bool) $input['live'];
			$list['live_by'] = '';
		}

		$renamed = self::rename_choices( $old, $list );
		self::write( $list );

		$facts = static function ( $one ) {
			return array(
				$one['over'], array_map(
					static function ( $field ) {
						return $field['type'];
					},
					$one['fields']
				),
			);
		};

		if ( $renamed || $facts( $old ) != $facts( $list ) ) { // phpcs:ignore Universal.Operators.StrictComparisons -- The order does not matter.
			Index::rebuild( $id );
		}
		if ( $old['slug'] !== $list['slug'] || $old['live'] !== $list['live'] ) {
			self::fresh_addresses();
		}

		return $list;
	}

	/**
	 * A choice with a new name takes its entries along.
	 *
	 * @param array $old
	 * @param array $new
	 * @return bool
	 */
	private static function rename_choices( $old, $new ) {
		global $wpdb;

		$is_changed = false;

		foreach ( $new['fields'] as $key => $field ) {
			if ( empty( $field['choices'] ) || empty( $old['fields'][ $key ]['choices'] ) ) {
				continue;
			}

			foreach ( self::new_names( $old['fields'][ $key ]['choices'], $field['choices'] ) as $name => $now ) {
				$name = (string) $name;

				$ids = $wpdb->get_col( $wpdb->prepare( "SELECT p.ID FROM $wpdb->posts p JOIN $wpdb->postmeta m ON m.post_id = p.ID AND m.meta_key = %s AND m.meta_value = %s WHERE p.post_type = %s", Values::PREFIX . $key, $name, self::type( $new['id'] ) ) ); // phpcs:ignore WordPress.DB

				foreach ( array_chunk( array_map( 'intval', $ids ), 500 ) as $some ) {
					$wpdb->query( $wpdb->prepare( "UPDATE $wpdb->postmeta SET meta_value = %s WHERE meta_key = %s AND meta_value = %s AND post_id IN (" . implode( ',', $some ) . ')', $now, Values::PREFIX . $key, $name ) ); // phpcs:ignore WordPress.DB
					array_map(
						static function ( $id ) {
							wp_cache_delete( $id, 'post_meta' );
						},
						$some
					);
				}

				$is_changed = true;
			}
		}

		return $is_changed;
	}

	/**
	 * Which choice got which new name.
	 *
	 * Choices that stay divide the list into parts. In a part with as many old names as new ones, they belong together
	 * in their order. Otherwise something was added or taken away, too, and only a similar name counts.
	 *
	 * @param string[] $before
	 * @param string[] $after
	 * @return string[] old => new
	 */
	private static function new_names( $before, $after ) {
		$names = array();
		$parts = static function ( $all, $other ) {
			$parts = array( '' => array() );
			$last  = '';

			foreach ( $all as $one ) {
				if ( in_array( $one, $other, true ) ) {
					$last           = 'k' . $one;
					$parts[ $last ] = array();
				} else {
					$parts[ $last ][] = $one;
				}
			}

			return $parts;
		};
		$new   = $parts( $after, $before );

		foreach ( $parts( $before, $after ) as $part => $gone ) {
			$come = isset( $new[ $part ] ) ? $new[ $part ] : array();

			if ( count( $come ) === count( $gone ) ) {
				$names += $gone ? array_combine( $gone, $come ) : array();
				continue;
			}

			foreach ( $gone as $one ) {
				$best = 60;
				$pick = null;

				foreach ( $come as $i => $text ) {
					similar_text( mb_strtolower( $one ), mb_strtolower( $text ), $same );

					if ( $same > $best ) {
						$best = $same;
						$pick = $i;
					}
				}
				if ( null !== $pick ) {
					$names[ $one ] = $come[ $pick ];
					unset( $come[ $pick ] );
				}
			}
		}

		return $names;
	}

	/**
	 * Take a list away.
	 *
	 * @param string $id
	 * @param bool   $entries Also delete its entries and categories.
	 */
	public static function delete( $id, $entries ) {
		$list = self::get( $id );

		if ( ! $list ) {
			return 0;
		}

		if ( $entries ) {
			$ids = get_posts( array( 'post_type' => self::type( $id ), 'post_status' => array_keys( get_post_stati() ), 'numberposts' => -1, 'fields' => 'ids' ) );

			// Thousands of entries take longer than one request may last.
			$until = microtime( true ) + 8;
			foreach ( $ids as $done => $post ) {
				if ( microtime( true ) > $until ) {
					return count( $ids ) - $done;
				}
				wp_delete_post( $post, true );
			}

			$terms = get_terms( array( 'taxonomy' => self::taxonomy( $id ), 'hide_empty' => false, 'fields' => 'ids' ) );

			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				wp_delete_term( $term, self::taxonomy( $id ) );
			}
		}

		Index::flush();
		Index::remove( $id );

		$all = self::all();
		unset( $all[ $id ] );
		update_option( self::OPTION, $all, true );

		// So that the name is free again at once.
		unregister_taxonomy( self::taxonomy( $id ) );
		unregister_post_type( self::type( $id ) );

		self::fresh_addresses();

		return 0;
	}

	/**
	 * WordPress works out its addresses again at the next visit, when all types are known.
	 */
	private static function fresh_addresses() {
		delete_option( 'rewrite_rules' );
	}

	/*
	 * WordPress.
	 */

	/**
	 * Tell WordPress about all lists.
	 */
	public static function register() {
		foreach ( self::all() as $list ) {
			self::register_one( $list );
		}
	}

	/**
	 * @param array $list
	 */
	public static function register_one( $list ) {
		$type  = self::type( $list['id'] );
		$group = self::taxonomy( $list['id'] );
		$one   = $list['one'];
		$many  = $list['many'];

		// Before the launch only people who look after them can read them, also through the REST interface.
		$is_known = $list['live'] || self::can_edit();

		register_taxonomy(
			$group,
			$type,
			array(
				'labels'             => array(
					'name'          => $list['group'],
					'singular_name' => $list['group'],
				),
				'hierarchical'       => true,
				'public'             => $list['live'],
				'publicly_queryable' => $list['live'],
				'show_ui'            => true,
				'show_admin_column'  => true,
				'show_in_rest'       => $is_known,
				'rewrite'            => array( 'slug' => $list['slug'] . '/' . sanitize_title( _x( 'category', 'part of an address', 'mantrabrain-starter-sites' ) ), 'with_front' => false ),
				'capabilities'       => array( 'manage_terms' => 'edit_others_pages', 'edit_terms' => 'edit_others_pages', 'delete_terms' => 'edit_others_pages', 'assign_terms' => 'edit_pages' ),
			)
		);

		register_post_type(
			$type,
			array(
				'labels'              => array(
					'name'                     => $many,
					'singular_name'            => $one,
					'add_new'                  => __( 'Add new', 'mantrabrain-starter-sites' ),
					/* translators: %s: what one entry of a list is called, for example Property */
					'add_new_item'             => sprintf( __( 'New: %s', 'mantrabrain-starter-sites' ), $one ),
					/* translators: %s: what one entry of a list is called, for example Property */
					'edit_item'                => sprintf( __( 'Edit: %s', 'mantrabrain-starter-sites' ), $one ),
					/* translators: %s: what one entry of a list is called, for example Property */
					'view_item'                => sprintf( __( 'View: %s', 'mantrabrain-starter-sites' ), $one ),
					'all_items'                => $many,
					'search_items'             => __( 'Search', 'mantrabrain-starter-sites' ),
					'not_found'                => __( 'Nothing here yet.', 'mantrabrain-starter-sites' ),
					'not_found_in_trash'       => __( 'Nothing in the trash.', 'mantrabrain-starter-sites' ),
					'featured_image'           => __( 'Main photo', 'mantrabrain-starter-sites' ),
					'set_featured_image'       => __( 'Choose the main photo', 'mantrabrain-starter-sites' ),
					'remove_featured_image'    => __( 'Remove the photo', 'mantrabrain-starter-sites' ),
					'use_featured_image'       => __( 'Use as main photo', 'mantrabrain-starter-sites' ),
				),
				'public'              => $list['live'],
				'publicly_queryable'  => $list['live'],
				'exclude_from_search' => ! $list['live'],
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_nav_menus'   => $list['live'],
				'show_in_rest'        => $is_known,
				'menu_position'       => 57,
				'menu_icon'           => self::menu_icon( $list['kind'] ),
				// A page of the website that shows the whole list takes the place of the archive.
				'has_archive'         => $list['live'] && ! $list['page'],
				'rewrite'             => array( 'slug' => $list['slug'], 'with_front' => false, 'feeds' => false ),
				'taxonomies'          => array( $group ),
				'supports'            => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions', 'custom-fields' ),
				'capability_type'     => 'page',
				'map_meta_cap'        => true,
				'delete_with_user'    => false,
				'template'            => array( array( 'core/paragraph', array( 'placeholder' => __( 'Describe it: what is special, what should people know?', 'mantrabrain-starter-sites' ) ) ) ),
			)
		);

		foreach ( $list['fields'] as $key => $field ) {
			register_post_meta( $type, Values::PREFIX . $key, Values::meta( $field ) );
		}

		// WordPress leaves the text of an entry with a password out, but not its facts.
		add_filter( 'rest_prepare_' . $type, array( __CLASS__, 'hide_facts' ), 10, 3 );

		register_post_meta(
			$type,
			Entries::STAR,
			array(
				'type' => 'string', 'single' => true, 'show_in_rest' => true, 'sanitize_callback' => static function ( $value ) {
					return $value ? '1' : '';
				}, 'auth_callback' => static function ( $ok, $key, $id ) {
					return current_user_can( 'edit_post', $id );
				},
			)
		);
	}

	/**
	 * @param \WP_REST_Response $response
	 * @param \WP_Post          $post
	 * @param \WP_REST_Request  $request
	 * @return \WP_REST_Response
	 */
	public static function hide_facts( $response, $post, $request ) {
		$data = $response->get_data();

		if ( '' === $post->post_password || empty( $data['meta'] ) || current_user_can( 'edit_post', $post->ID ) || ( is_string( $request['password'] ) && hash_equals( $post->post_password, $request['password'] ) ) ) {
			return $response;
		}

		$data['meta'] = array_filter(
			(array) $data['meta'],
			static function ( $key ) {
				return 0 !== strpos( $key, Values::PREFIX );
			},
			ARRAY_FILTER_USE_KEY
		);
		$response->set_data( $data );

		return $response;
	}

	/**
	 * Several lists stand below each other in the menu of WordPress.
	 *
	 * @param string $kind
	 * @return string
	 */
	private static function menu_icon( $kind ) {
		$icons = array( 'property' => 'admin-home', 'job' => 'businessperson', 'place' => 'location', 'event' => 'calendar-alt', 'car' => 'car', 'course' => 'welcome-learn-more', 'recipe' => 'food', 'person' => 'groups', 'project' => 'portfolio' );

		return 'dashicons-' . ( isset( $icons[ $kind ] ) ? $icons[ $kind ] : 'list-view' );
	}

	/**
	 * A choice about a list in a section of the studio, checked.
	 *
	 * @param string $type  list, listcat, listorder or listfields.
	 * @param mixed  $value
	 * @return mixed
	 */
	public static function clean_field( $type, $value ) {
		if ( 'listcat' === $type ) {
			return is_numeric( $value ) ? absint( $value ) : 0;
		}
		if ( 'listfields' === $type ) {
			return array_slice(
				array_values(
					array_unique(
						array_filter(
							(array) $value,
							static function ( $key ) {
								return is_string( $key ) && preg_match( '/^[a-z][a-z0-9_]{0,23}$/', $key );
							}
						)
					)
				),
				0,
				20
			);
		}

		$value = is_string( $value ) ? $value : '';

		if ( 'listorder' === $type ) {
			return preg_match( '/^(newest|byname|soonest|[a-z][a-z0-9_]{0,23}-(up|down))$/', $value ) ? $value : '';
		}

		return self::get( $value ) || Kinds::get( $value ) || self::is_gone( $value ) ? $value : '';
	}

	/**
	 * Addresses of lists during a launch, when their pages are not public yet.
	 *
	 * @var string[]
	 */
	private static $ahead = array();

	/**
	 * Tell where the lists will stand after the launch.
	 *
	 * @param array    $site
	 * @param string[] $links page => address.
	 */
	public static function look_ahead( $site, $links ) {
		foreach ( self::used_by( $site ) as $id => $page ) {
			$list = self::get( $id );

			if ( $list ) {
				self::$ahead[ $id ] = $page && isset( $links[ $page ] ) ? $links[ $page ] : self::url( array_merge( $list, array( 'live' => true ) ) );
			}
		}
	}

	/**
	 * Where the whole list stands.
	 *
	 * @param array $list
	 * @return string
	 */
	public static function url( $list ) {
		if ( isset( self::$ahead[ $list['id'] ] ) && empty( $list['virtual'] ) ) {
			return self::$ahead[ $list['id'] ];
		}
		if ( ! empty( $list['virtual'] ) || ! $list['live'] ) {
			return '';
		}
		if ( $list['page'] && 'publish' === get_post_status( $list['page'] ) ) {
			return (string) get_permalink( $list['page'] );
		}

		$url = get_post_type_archive_link( self::type( $list['id'] ) );

		// A page took its place, but only for the next request.
		return $url ? $url : ( get_option( 'permalink_structure' ) ? home_url( user_trailingslashit( '/' . $list['slug'] ) ) : add_query_arg( 'post_type', self::type( $list['id'] ), home_url( '/' ) ) );
	}

	/**
	 * @param string   $new
	 * @param string   $old
	 * @param \WP_Post $post
	 */
	public static function page_status( $new, $old, $post ) {
		if ( 'publish' === $old && 'publish' !== $new && 'page' === $post->post_type ) {
			self::page_gone( $post->ID );
		}
	}

	/**
	 * The page that showed a list is gone; the archive comes back.
	 *
	 * @param int $id
	 */
	public static function page_gone( $id ) {
		foreach ( self::all() as $list ) {
			if ( $list['page'] && (int) $id === $list['page'] ) {
				$list['page'] = 0;
				self::write( $list );
				self::fresh_addresses();
			}
		}
	}

	/*
	 * Launch.
	 */

	/**
	 * Lists that the pages of a website show.
	 *
	 * @param array $site
	 * @return array id => id of the page with the whole list, or nothing.
	 */
	public static function used_by( $site ) {
		$used = array();

		foreach ( $site['pages'] as $page ) {
			foreach ( $page['sections'] as $item ) {
				if ( 0 !== strpos( $item['section'], 'list-' ) || ! isset( $item['data']['list'] ) ) {
					continue;
				}

				$list = self::pick( $item['data']['list'] );
				$id   = $list ? $list['id'] : $item['data']['list'];

				if ( ! $list && ( ! Kinds::get( $id ) || self::is_gone( $id ) ) ) {
					continue;
				}

				$used += array( $id => '' );

				if ( '' === $used[ $id ] && in_array( $item['section'], array( 'list-search', 'list-filter' ), true ) && empty( $item['data']['group'] ) ) {
					$used[ $id ] = $page['id'];
				}
			}
		}

		return $used;
	}

	/**
	 * What the launch does with lists, for the last look before it.
	 *
	 * @param array $site
	 * @return array[] title, action, samples.
	 */
	public static function plan( $site ) {
		$rows = array();

		foreach ( self::used_by( $site ) as $id => $page ) {
			$list = self::get( $id );
			$rows[] = array(
				'id'      => $id,
				'title'   => $list ? $list['many'] : Kinds::get( $id )['many'],
				'action'  => ! $list ? ( self::can_change() ? 'new' : 'no' ) : ( $list['live'] ? 'live' : 'show' ),
				'samples' => $list ? Entries::count_samples( $id ) : count( Kinds::get( $id )['samples'] ),
			);
		}

		return $rows;
	}

	/**
	 * First step of a launch: make the lists that are only samples so far.
	 *
	 * @param array $site
	 * @param array $job
	 * @param float $until
	 * @return bool Whether everything is made.
	 */
	public static function launch( $site, &$job, $until ) {
		foreach ( array_keys( self::used_by( $site ) ) as $id ) {
			$list = self::get( $id );

			if ( ! $list ) {
				if ( ! user_can( $job['user'], 'edit_theme_options' ) && ! user_can( $job['user'], 'manage_options' ) ) {
					/* translators: %s: name of a list, for example Properties */
					$job['notes'][] = sprintf( __( 'The list "%s" was not made, because your account may not make lists.', 'mantrabrain-starter-sites' ), Kinds::get( $id )['many'] );
					continue;
				}

				$list = self::make( $id, array(), $job['record'] );

				if ( is_wp_error( $list ) ) {
					$job['notes'][] = $list->get_error_message();
					continue;
				}
			}

			// Only a list of this very launch gets samples.
			if ( $list['made_by'] === $job['record'] ) {
				while ( Entries::add_samples( $list, 1 ) ) {
					if ( microtime( true ) > $until ) {
						return false;
					}
				}
			}
		}

		return true;
	}

	/**
	 * Last step of a launch: visitors may see the lists now.
	 *
	 * @param array  $site
	 * @param string $record
	 */
	public static function settle( $site, $record ) {
		$pages = array_column( $site['pages'], 'post_id', 'id' );
		$dirty = false;

		foreach ( self::used_by( $site ) as $id => $page ) {
			$list = self::get( $id );
			$post = $page && ! empty( $pages[ $page ] ) && 'publish' === get_post_status( $pages[ $page ] ) ? (int) $pages[ $page ] : 0;
			$any  = array_filter(
				$pages,
				static function ( $one ) {
					return 'publish' === get_post_status( $one );
				}
			);

			if ( ! $list || ! $any ) {
				continue;
			}

			$new = array_merge( $list, array( 'live' => true, 'page' => $post ? $post : $list['page'], 'site' => $site['id'] ) );

			if ( ! $list['live'] ) {
				$new['live_by'] = $record;
			}
			if ( $new !== $list ) {
				self::write( $new );
				self::register_one( $new );
				$dirty = true;
			}
		}

		if ( $dirty ) {
			self::fresh_addresses();
		}
	}

	/**
	 * Take back what a launch did. Entries the owner wrote stay, and so does their list, hidden from visitors.
	 *
	 * @param string $record
	 */
	public static function undo( $record ) {
		foreach ( self::all() as $id => $list ) {
			if ( $list['made_by'] === $record && ! Entries::count_own( $id ) ) {
				self::delete( $id, true );
			} elseif ( $list['live_by'] === $record ) {
				self::write( array_merge( $list, array( 'live' => false, 'live_by' => '', 'page' => 0 ) ) );
				self::fresh_addresses();
			}
		}
	}

	/*
	 * Others.
	 */

	/**
	 * What the AI may know: names and fields, no more. It never writes entries.
	 *
	 * @return string
	 */
	public static function about() {
		$text = '';

		foreach ( self::all() as $id => $list ) {
			$text .= '- ' . $id . ': ' . $list['many'] . ' (' . (int) ( wp_count_posts( self::type( $id ) )->publish ) . '), with ' . implode( ', ', wp_list_pluck( $list['fields'], 'label' ) ) . "\n";
		}

		return $text ? "Lists of the website, written by the owner. Sections of the category lists show their entries. Never make up entries, and never write entries of a list into other sections:\n" . $text : '';
	}

	/**
	 * Code that keeps the entries, their pages and their fields when this plugin is gone.
	 *
	 * @param array $list
	 * @return string
	 */
	public static function code( $list ) {
		$quote = static function ( $text ) {
			return "'" . str_replace( array( '\\', "'" ), array( '\\\\', "\\'" ), $text ) . "'";
		};
		$name  = preg_replace( '/[^a-z0-9_]/', '_', $list['id'] );
		$type  = $quote( self::type( $list['id'] ) );
		$group = $quote( self::taxonomy( $list['id'] ) );
		$rows  = '';

		foreach ( $list['fields'] as $key => $field ) {
			$rows .= "\t\t" . $quote( Values::PREFIX . $key ) . ' => ' . $quote( $field['label'] ) . ",\n";
		}

		return "<?php\n/**\n * Plugin Name: " . str_replace( array( '*', '?>' ), '', $list['many'] ) . "\n * Description: Keeps the entries that were written with Mantrio, with their pages and facts.\n */\n\n"
			. "add_action( 'init', function () {\n"
			. "\tif ( post_type_exists( $type ) ) {\n\t\treturn;\n\t}\n"
			. "\tregister_taxonomy( $group, $type, array( 'label' => " . $quote( $list['group'] ) . ", 'hierarchical' => true, 'show_in_rest' => true, 'rewrite' => array( 'slug' => " . $quote( $list['slug'] . '/category' ) . ", 'with_front' => false ) ) );\n"
			. "\tregister_post_type( $type, array(\n\t\t'label' => " . $quote( $list['many'] ) . ",\n\t\t'public' => true,\n\t\t'has_archive' => true,\n\t\t'show_in_rest' => true,\n\t\t'capability_type' => 'page',\n\t\t'rewrite' => array( 'slug' => " . $quote( $list['slug'] ) . ", 'with_front' => false ),\n\t\t'supports' => array( 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields' ),\n\t) );\n}, 20 );\n\n"
			. "// The facts stand in a table below the text.\nadd_filter( 'the_content', function ( \$text ) {\n"
			. "\tif ( ! is_singular( $type ) || ! in_the_loop() || defined( 'MANTRIO_VERSION' ) ) {\n\t\treturn \$text;\n\t}\n"
			. "\t\$rows = '';\n\tforeach ( mantrio_{$name}_fields() as \$key => \$label ) {\n"
			. "\t\t\$value = array_filter( get_post_meta( get_the_ID(), \$key ), 'is_scalar' );\n"
			. "\t\tif ( \$value && '' !== implode( '', \$value ) ) {\n\t\t\t\$rows .= '<tr><th>' . esc_html( \$label ) . '</th><td>' . nl2br( esc_html( implode( ', ', \$value ) ) ) . '</td></tr>';\n\t\t}\n\t}\n"
			. "\treturn \$text . ( \$rows ? '<table>' . \$rows . '</table>' : '' );\n} );\n\n"
			. "function mantrio_{$name}_fields() {\n\treturn array(\n$rows\t);\n}\n";
	}
}
