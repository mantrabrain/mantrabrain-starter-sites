<?php
/**
 * A small index of all public entries, so that filters stay fast with many thousands of them.
 *
 * Post meta has no index on its values. Here every value people can filter or sort by has one. The tables hold nothing
 * that is not in the posts too: they can be thrown away and are built again.
 *
 * @package Blocklify
 */

namespace Blocklify\Lists;

use Blocklify\Design\When;

defined( 'ABSPATH' ) || exit;

/**
 * Index class.
 */
final class Index {

	const VERSION = '1';
	const OPTION  = 'blocklify_ai_lists_index';
	const CRON    = 'blocklify_ai_lists_rebuild';
	const NEVER   = 99991231;

	/**
	 * Posts that changed in this request.
	 *
	 * @var bool[]
	 */
	private static $dirty = array();

	/**
	 * Hooks.
	 */
	public static function hooks() {
		// After an update, or when the plugin comes back to a site with lists.
		add_action( 'init', array( __CLASS__, 'install' ), 20 );
		add_action( 'wp_after_insert_post', array( __CLASS__, 'touch' ), 10, 1 );
		add_action( 'transition_post_status', array( __CLASS__, 'status' ), 10, 3 );
		add_action( 'after_delete_post', array( __CLASS__, 'forget' ), 10, 2 );
		add_action( 'set_object_terms', array( __CLASS__, 'touch' ), 10, 1 );
		add_action( 'added_post_meta', array( __CLASS__, 'meta' ), 10, 3 );
		add_action( 'updated_post_meta', array( __CLASS__, 'meta' ), 10, 3 );
		add_action( 'deleted_post_meta', array( __CLASS__, 'meta' ), 10, 3 );
		add_action( 'edited_term', array( __CLASS__, 'term' ), 10, 3 );
		add_action( 'shutdown', array( __CLASS__, 'flush' ), 5 );
		add_action( self::CRON, array( __CLASS__, 'rebuild_some' ) );
	}

	/**
	 * @param string $name entries or values.
	 * @return string
	 */
	private static function table( $name ) {
		global $wpdb;

		return $wpdb->prefix . 'blocklify_ai_' . $name;
	}

	/*
	 * Tables.
	 */

	/**
	 * A site of a network is deleted.
	 *
	 * @param string[] $tables
	 * @param int      $site
	 * @return string[]
	 */
	public static function drop( $tables, $site ) {
		global $wpdb;

		foreach ( array( 'entries', 'values' ) as $name ) {
			$tables[] = $wpdb->get_blog_prefix( $site ) . 'blocklify_ai_' . $name;
		}

		return $tables;
	}

	/**
	 * Make the tables, once there is a list.
	 */
	public static function install() {
		global $wpdb;

		$state = get_option( self::OPTION );

		if ( is_array( $state ) && self::VERSION === $state['version'] ) {
			return;
		}

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();

		dbDelta(
			'CREATE TABLE ' . self::table( 'entries' ) . " (
			post_id bigint(20) unsigned NOT NULL,
			list varchar(16) NOT NULL,
			day datetime NOT NULL,
			title varchar(100) NOT NULL,
			star tinyint(1) NOT NULL DEFAULT 0,
			until int(8) unsigned NOT NULL DEFAULT 99991231,
			words text NOT NULL,
			PRIMARY KEY  (post_id),
			KEY by_day (list,day),
			KEY by_title (list,title)
			) $charset;"
		);
		dbDelta(
			'CREATE TABLE ' . self::table( 'values' ) . " (
			post_id bigint(20) unsigned NOT NULL,
			field varchar(24) NOT NULL,
			n smallint(5) unsigned NOT NULL DEFAULT 0,
			list varchar(16) NOT NULL,
			num decimal(20,2) DEFAULT NULL,
			val varchar(100) NOT NULL DEFAULT '',
			PRIMARY KEY  (post_id,field,n),
			KEY by_num (list,field,num,post_id),
			KEY by_val (list,field,val,post_id)
			) $charset;"
		);

		update_option( self::OPTION, array( 'version' => self::VERSION, 'todo' => array() ), true );

		// Entries from an earlier time of this plugin.
		foreach ( array_keys( Lists::all() ) as $id ) {
			self::rebuild( $id );
		}
	}

	/**
	 * Remove the tables. The entries stay.
	 */
	public static function uninstall() {
		global $wpdb;

		foreach ( array( 'entries', 'values' ) as $name ) {
			$wpdb->query( 'DROP TABLE IF EXISTS ' . self::table( $name ) ); // phpcs:ignore WordPress.DB
		}

		delete_option( self::OPTION );
	}

	/*
	 * Keeping it right.
	 */

	/**
	 * @param int $id
	 */
	public static function touch( $id ) {
		if ( Lists::of_type( (string) get_post_type( $id ) ) ) {
			self::$dirty[ (int) $id ] = true;
		}
	}

	/**
	 * @param string   $new
	 * @param string   $old
	 * @param \WP_Post $post
	 */
	public static function status( $new, $old, $post ) {
		if ( $new !== $old ) {
			self::touch( $post->ID );
		}
	}

	/**
	 * @param int      $id
	 * @param \WP_Post $post
	 */
	public static function forget( $id, $post ) {
		if ( $post && Lists::of_type( $post->post_type ) ) {
			self::$dirty[ (int) $id ] = true;
		}
	}

	/**
	 * @param mixed  $meta_id
	 * @param int    $id
	 * @param string $key
	 */
	public static function meta( $meta_id, $id, $key ) {
		if ( 0 === strpos( $key, Values::PREFIX ) || Entries::STAR === $key ) {
			self::touch( $id );
		}
	}

	/**
	 * A category has a new name.
	 *
	 * @param int    $term
	 * @param int    $tt
	 * @param string $taxonomy
	 */
	public static function term( $term, $tt, $taxonomy ) {
		foreach ( Lists::all() as $id => $list ) {
			if ( Lists::taxonomy( $id ) === $taxonomy ) {
				self::rebuild( $id );
			}
		}
	}

	/**
	 * Write what changed, before the next question or at the end of the request.
	 */
	public static function flush() {
		if ( ! self::$dirty || ! get_option( self::OPTION ) ) {
			return;
		}

		$ids         = array_keys( self::$dirty );
		self::$dirty = array();

		foreach ( array_chunk( $ids, 100 ) as $some ) {
			self::write( $some );
		}
	}

	/**
	 * Write entries, all at once.
	 *
	 * @param int[] $ids
	 */
	private static function write( $ids ) {
		global $wpdb;

		$in = implode( ',', array_map( 'intval', $ids ) );

		_prime_post_caches( $ids, true, true );

		$entries = array();
		$values  = array();

		foreach ( $ids as $id ) {
			$post = get_post( $id );
			$list = $post ? Lists::of_type( $post->post_type ) : null;

			if ( ! $list || 'publish' !== $post->post_status || '' !== $post->post_password ) {
				continue;
			}

			$fields = $list['fields'];
			$data   = Values::read( $id, $fields );
			$words  = array( $post->post_title );
			$until  = self::NEVER;

			foreach ( $fields as $key => $field ) {
				$value = $data[ $key ];

				if ( '' === $value || array() === $value ) {
					continue;
				}

				switch ( $field['type'] ) {
					case 'number':
					case 'price':
						$values[] = $wpdb->prepare( '(%d,%s,0,%s,%f,%s)', $id, $key, $list['id'], $value, '' );
						break;
					case 'date':
						$values[] = $wpdb->prepare( '(%d,%s,0,%s,%d,%s)', $id, $key, $list['id'], str_replace( '-', '', $value ), '' );
						break;
					case 'yes':
						$values[] = $wpdb->prepare( '(%d,%s,0,%s,1,%s)', $id, $key, $list['id'], '1' );
						break;
					case 'text':
					case 'place':
					case 'choice':
						$values[] = $wpdb->prepare( '(%d,%s,0,%s,NULL,%s)', $id, $key, $list['id'], mb_substr( $value, 0, 100 ) );
						$words[]  = $value;
						break;
					case 'choices':
						foreach ( $value as $n => $one ) {
							$values[] = $wpdb->prepare( '(%d,%s,%d,%s,NULL,%s)', $id, $key, $n, $list['id'], mb_substr( $one, 0, 100 ) );
							$words[]  = $one;
						}
						break;
					case 'long':
						$words[] = $value;
				}
			}

			if ( $list['over'] ) {
				// An event of one day has no last day of its own.
				$over = ! empty( $data[ $list['over'] ] ) ? $data[ $list['over'] ] : '';

				foreach ( $over ? array() : $fields as $key => $field ) {
					if ( 'date' === $field['type'] && '' !== $data[ $key ] ) {
						$over = $data[ $key ];
						break;
					}
				}

				$until = $over ? (int) str_replace( '-', '', $over ) : self::NEVER;
			}

			$terms = get_the_terms( $id, Lists::taxonomy( $list['id'] ) );

			foreach ( is_array( $terms ) ? $terms : array() as $n => $term ) {
				$values[] = $wpdb->prepare( '(%d,%s,%d,%s,%d,%s)', $id, '_group', $n, $list['id'], $term->term_id, '' );
				$words[]  = $term->name;
			}

			// Only what everybody may see: a search must not find words that are for people who are logged in.
			$words[]   = mb_substr( wp_strip_all_tags( strip_shortcodes( excerpt_remove_blocks( When::for_all( $post->post_content ) ) ) ), 0, 4000 );
			$entries[] = $wpdb->prepare(
				'(%d,%s,%s,%s,%d,%d,%s)',
				$id,
				$list['id'],
				$post->post_date,
				mb_substr( $post->post_title, 0, 100 ),
				get_post_meta( $id, Entries::STAR, true ) ? 1 : 0,
				$until,
				mb_substr( implode( ' ', $words ), 0, 12000 )
			);
		}

		// phpcs:disable WordPress.DB -- Own tables; every value was prepared above.
		$wpdb->query( 'DELETE FROM ' . self::table( 'entries' ) . " WHERE post_id IN ($in)" );
		$wpdb->query( 'DELETE FROM ' . self::table( 'values' ) . " WHERE post_id IN ($in)" );

		if ( $entries ) {
			$wpdb->query( 'REPLACE INTO ' . self::table( 'entries' ) . ' (post_id,list,day,title,star,until,words) VALUES ' . implode( ',', $entries ) );
		}
		if ( $values ) {
			$wpdb->query( 'REPLACE INTO ' . self::table( 'values' ) . ' (post_id,field,n,list,num,val) VALUES ' . implode( ',', $values ) );
		}
		// phpcs:enable
	}

	/**
	 * Build the index of a list again: now as far as the time allows, then in the background.
	 *
	 * @param string $id
	 */
	public static function rebuild( $id ) {
		$state = get_option( self::OPTION );

		if ( ! is_array( $state ) ) {
			return;
		}

		$state['todo'][ $id ] = 0;
		update_option( self::OPTION, $state, true );
		self::rebuild_some( 4 );
	}

	/**
	 * @param int $seconds
	 */
	public static function rebuild_some( $seconds = 15 ) {
		global $wpdb;

		$state = get_option( self::OPTION );
		$until = microtime( true ) + ( $seconds ? (int) $seconds : 15 );

		foreach ( is_array( $state ) ? $state['todo'] : array() as $id => $last ) {
			$type = Lists::type( $id );

			while ( $ids = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM $wpdb->posts WHERE post_type = %s AND ID > %d ORDER BY ID LIMIT 100", $type, $last ) ) ) ) { // phpcs:ignore WordPress.DB, Generic.CodeAnalysis.AssignmentInCondition, Squiz.PHP.DisallowMultipleAssignments
				self::write( $ids );
				$last = end( $ids );

				if ( microtime( true ) > $until ) {
					$state['todo'][ $id ] = $last;
					update_option( self::OPTION, $state, true );

					if ( ! wp_next_scheduled( self::CRON ) ) {
						wp_schedule_single_event( time() + 5, self::CRON );
					}

					return;
				}
			}

			unset( $state['todo'][ $id ] );
			update_option( self::OPTION, $state, true );
		}
	}

	/**
	 * A list is gone.
	 *
	 * @param string $id
	 */
	public static function remove( $id ) {
		global $wpdb;

		if ( get_option( self::OPTION ) ) {
			$wpdb->delete( self::table( 'entries' ), array( 'list' => $id ) ); // phpcs:ignore WordPress.DB
			$wpdb->delete( self::table( 'values' ), array( 'list' => $id ) ); // phpcs:ignore WordPress.DB
		}
	}

	/*
	 * Asking.
	 */

	/**
	 * Entries of a list.
	 *
	 * @param array $list
	 * @param array $args {
	 *     @type string $words   Searched words.
	 *     @type int    $group   Category.
	 *     @type array  $where   key => array( min, max ) or array( in => values ) or array( all => values ).
	 *     @type string $order   newest, byname, soonest, or the key of a field with + or - before it.
	 *     @type bool   $star    Only recommended ones.
	 *     @type bool   $past    Also those that are over.
	 *     @type int    $not     Leave this one out.
	 *     @type int    $count   How many.
	 *     @type int    $page    From 1.
	 *     @type bool   $total   Count all of them.
	 * }
	 * @return array ids, total, pages, page.
	 */
	public static function find( $list, $args ) {
		global $wpdb;

		$none = array( 'ids' => array(), 'total' => 0, 'pages' => 0, 'page' => 1 );

		if ( ! get_option( self::OPTION ) ) {
			return $none;
		}

		self::flush();

		$values = self::table( 'values' );
		$where  = array( $wpdb->prepare( 'e.list = %s', $list['id'] ) );
		$join   = '';
		$some   = static function ( $key, $condition ) use ( $values, $list, $wpdb ) {
			return "e.post_id IN (SELECT v.post_id FROM $values v WHERE " . $wpdb->prepare( 'v.list = %s AND v.field = %s', $list['id'], $key ) . " AND $condition)";
		};

		if ( $list['over'] && empty( $args['past'] ) ) {
			$where[] = $wpdb->prepare( 'e.until >= %d', wp_date( 'Ymd' ) );
		}
		if ( ! empty( $args['star'] ) ) {
			$where[] = 'e.star = 1';
		}
		if ( ! empty( $args['not'] ) ) {
			$where[] = $wpdb->prepare( 'e.post_id <> %d', $args['not'] );
		}
		if ( ! empty( $args['group'] ) ) {
			$groups  = array_merge( array( (int) $args['group'] ), array_map( 'intval', (array) get_term_children( (int) $args['group'], Lists::taxonomy( $list['id'] ) ) ) );
			$where[] = $some( '_group', 'v.num IN (' . implode( ',', $groups ) . ')' );
		}

		foreach ( array_slice( array_filter( preg_split( '/\s+/u', isset( $args['words'] ) ? $args['words'] : '' ) ), 0, 6 ) as $word ) {
			$where[] = $wpdb->prepare( 'e.words LIKE %s', '%' . $wpdb->esc_like( $word ) . '%' );
		}

		foreach ( isset( $args['where'] ) ? $args['where'] : array() as $key => $test ) {
			if ( isset( $test['in'] ) ) {
				$where[] = $some(
					$key,
					'v.val IN (' . implode(
						',',
						array_map(
							static function ( $one ) use ( $wpdb ) {
								return $wpdb->prepare( '%s', $one );
							},
							$test['in']
						)
					) . ')'
				);
			} elseif ( isset( $test['all'] ) ) {
				foreach ( $test['all'] as $one ) {
					$where[] = $some( $key, $wpdb->prepare( 'v.val = %s', $one ) );
				}
			} else {
				$range = array();
				if ( isset( $test['min'] ) ) {
					$range[] = $wpdb->prepare( 'v.num >= %f', $test['min'] );
				}
				if ( isset( $test['max'] ) ) {
					$range[] = $wpdb->prepare( 'v.num <= %f', $test['max'] );
				}
				if ( $range ) {
					$where[] = $some( $key, implode( ' AND ', $range ) );
				}
			}
		}

		$order = isset( $args['order'] ) ? $args['order'] : 'newest';
		$by    = 'e.day DESC, e.post_id DESC';

		if ( 'soonest' === $order ) {
			$dates = array_keys( wp_list_filter( $list['fields'], array( 'type' => 'date' ) ) );
			$order = $dates ? '+' . $dates[0] : 'newest';
		}
		if ( 'byname' === $order ) {
			$by = 'e.title, e.post_id';
		} elseif ( 'starfirst' === $order ) {
			$by = 'e.star DESC, e.day DESC, e.post_id DESC';
		} elseif ( preg_match( '/^([+-])([a-z0-9_]+)$/', $order, $m ) && isset( $list['fields'][ $m[2] ] ) ) {
			// Entries without this value come last.
			$join = " LEFT JOIN $values s ON s.post_id = e.post_id AND " . $wpdb->prepare( 's.field = %s', $m[2] ) . ' AND s.n = 0';
			$by   = 's.num IS NULL, s.num ' . ( '-' === $m[1] ? 'DESC' : 'ASC' ) . ', e.post_id DESC';
		}

		$count = max( 1, min( 100, isset( $args['count'] ) ? (int) $args['count'] : 12 ) );
		$page  = max( 1, isset( $args['page'] ) ? (int) $args['page'] : 1 );
		$from  = 'FROM ' . self::table( 'entries' ) . ' e';
		$where = ' WHERE ' . implode( ' AND ', $where );
		$total = 0;

		// phpcs:disable WordPress.DB -- Own tables; every value was prepared above.
		if ( ! empty( $args['total'] ) ) {
			$total = (int) $wpdb->get_var( "SELECT COUNT(*) $from$where" );

			if ( ! $total ) {
				return $none;
			}

			$page = min( $page, (int) ceil( $total / $count ) );
		}

		$ids = array_map( 'intval', $wpdb->get_col( "SELECT e.post_id $from$join$where ORDER BY $by LIMIT " . ( ( $page - 1 ) * $count ) . ",$count" ) );
		// phpcs:enable

		return array(
			'ids'   => $ids,
			'total' => $total ? $total : count( $ids ),
			'pages' => $total ? (int) ceil( $total / $count ) : 1,
			'page'  => $page,
		);
	}

	/**
	 * Smallest and largest number of the fields people can filter by, and the texts that occur.
	 *
	 * @param array $list
	 * @return array key => array( min, max ) or list of texts.
	 */
	public static function ranges( $list ) {
		global $wpdb;

		$numbers = array();
		$ranges  = array();

		if ( ! get_option( self::OPTION ) ) {
			return $ranges;
		}

		foreach ( $list['fields'] as $key => $field ) {
			if ( empty( $field['filter'] ) ) {
				continue;
			}
			if ( in_array( $field['type'], array( 'number', 'price' ), true ) ) {
				$numbers[] = $key;
			} elseif ( in_array( $field['type'], array( 'text', 'place', 'choice', 'choices', 'yes' ), true ) ) {
				$ranges[ $key ] = $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT val FROM ' . self::table( 'values' ) . ' WHERE list = %s AND field = %s ORDER BY val LIMIT 61', $list['id'], $key ) ); // phpcs:ignore WordPress.DB
			}
		}

		if ( $numbers ) {
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT field, MIN(num) low, MAX(num) high FROM ' . self::table( 'values' ) . ' WHERE list = %s AND field IN (' . implode( ',', array_fill( 0, count( $numbers ), '%s' ) ) . ') GROUP BY field', array_merge( array( $list['id'] ), $numbers ) ) ); // phpcs:ignore WordPress.DB

			foreach ( $rows as $row ) {
				$ranges[ $row->field ] = array( (string) ( 0 + $row->low ), (string) ( 0 + $row->high ) );
			}
		}

		return $ranges;
	}
}
