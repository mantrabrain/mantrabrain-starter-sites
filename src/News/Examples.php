<?php
/**
 * Made-up stories for a look at a starter website, before somebody has chosen it. A magazine without stories is an empty
 * page, and nobody can judge that.
 *
 * They only stand in the preview of a starter. The studio and the visitors see the posts of the site, and nothing is saved.
 *
 * @package Blocklify
 */

namespace Blocklify\News;

use Blocklify\Builder\Photos;

defined( 'ABSPATH' ) || exit;

/**
 * Examples class.
 */
final class Examples {

	const FIRST_POST  = 2147482000;
	const FIRST_TOPIC = 2147481000;
	const ENOUGH      = 8;

	/**
	 * Title, topic, photo.
	 */
	const ROWS = array(
		array( 'The city from above: a day with the people who clean the towers', 0, 'skyline' ),
		array( 'The library stays open until midnight', 1, 'library' ),
		array( 'Early risers: one morning in a small bakery', 2, 'buns' ),
		array( 'A walk over the green hills, step by step', 3, 'hills' ),
		array( 'What a quiet street does for a neighbourhood', 0, '' ),
		array( 'An old house gets its light back', 0, 'house' ),
		array( 'The potter who starts each bowl twice', 1, 'bowls' ),
		array( 'Three desks, one table: how a studio shares its room', 2, 'studio' ),
		array( 'Down to the waterfall and back before lunch', 3, 'waterfall' ),
		array( 'Lessons in the afternoon, by the pupils themselves', 0, 'classroom' ),
		array( 'White vases, and the patience behind them', 1, 'vases' ),
		array( 'A lunch menu with only three plates', 2, 'plate' ),
		array( 'The beach in winter belongs to the walkers', 3, 'beach' ),
		array( 'Who waters the plants on the stairs?', 0, 'pots' ),
		array( 'Reading aloud is back', 1, '' ),
		array( 'The market opens an hour earlier', 2, '' ),
		array( 'First snow on the high path', 3, 'peak' ),
		array( 'A tower with a garden on its roof', 0, 'tower' ),
		array( 'Songs without a stage', 1, '' ),
		array( 'Small shops, long evenings', 2, 'table' ),
		array( 'Mist, maps and a good pair of shoes', 3, 'ridge' ),
		array( 'The stairs behind the station are open again', 0, '' ),
		array( 'Two benches, one tree and a lot of patience', 0, 'corner' ),
		array( 'Working in the evening light', 2, 'desk' ),
		array( 'A shelf for books nobody wants to throw away', 1, 'library' ),
		array( 'What grows on a windowsill', 0, 'succulent' ),
		array( 'Yellow chairs, long meetings', 2, 'lounge' ),
		array( 'A cake that takes two days', 1, 'fruit' ),
		array( 'Where the path ends, the view begins', 3, '' ),
	);

	const TOPICS = array( 'Town', 'Culture', 'Business', 'Outdoors' );

	/**
	 * @var \WP_Term[]
	 */
	private static $topics = array();

	/**
	 * @var array[] Post and photo by id.
	 */
	private static $stories = array();

	/**
	 * Fill the preview, when the site has too few stories of its own.
	 */
	public static function start() {
		if ( Stories::count() >= self::ENOUGH ) {
			return;
		}

		foreach ( self::TOPICS as $i => $name ) {
			$id = self::FIRST_TOPIC + $i;

			self::$topics[ $i ] = new \WP_Term( (object) array( 'term_id' => $id, 'name' => $name, 'slug' => strtolower( $name ), 'term_group' => 0, 'term_taxonomy_id' => $id, 'taxonomy' => 'category', 'description' => '', 'parent' => 0, 'count' => count( array_keys( array_column( self::ROWS, 1 ), $i, true ) ), 'filter' => 'raw' ) );
			wp_cache_set( $id, (object) self::$topics[ $i ]->to_array(), 'terms' );
		}

		foreach ( self::ROWS as $i => $row ) {
			$id   = self::FIRST_POST + $i;
			$time = time() - 5 * HOUR_IN_SECONDS * ( $i + 1 );
			$post = (object) array(
				'ID'                => $id,
				'post_author'       => get_current_user_id(),
				'post_date'         => wp_date( 'Y-m-d H:i:s', $time ),
				'post_date_gmt'     => gmdate( 'Y-m-d H:i:s', $time ),
				'post_modified'     => wp_date( 'Y-m-d H:i:s', $time ),
				'post_modified_gmt' => gmdate( 'Y-m-d H:i:s', $time ),
				'post_title'        => $row[0],
				'post_name'         => 'example-' . $i,
				'post_content'      => '',
				'post_excerpt'      => 'An example. Here stand the first sentences of your own story, so that people know what it is about.',
				'post_status'       => 'publish',
				'post_type'         => 'post',
				'post_parent'       => 0,
				'post_password'     => '',
				'comment_status'    => 'closed',
				'ping_status'       => 'closed',
				'filter'            => 'raw',
			);

			self::$stories[ $id ] = array( 'post' => new \WP_Post( $post ), 'photo' => $row[2], 'topic' => self::FIRST_TOPIC + $row[1] );
			wp_cache_set( $id, $post, 'posts' );
			wp_cache_set( $id, array( self::FIRST_TOPIC + $row[1] ), 'category_relationships' );
			wp_cache_set( $id, array(), 'post_meta' );
		}

		add_action( 'shutdown', array( __CLASS__, 'forget' ) );
		add_filter( 'posts_pre_query', array( __CLASS__, 'query' ), 9, 2 );
		add_filter( 'has_post_thumbnail', array( __CLASS__, 'has_photo' ), 10, 2 );
		add_filter( 'post_thumbnail_html', array( __CLASS__, 'photo' ), 10, 5 );
	}

	/**
	 * A site may keep its cache between two visits.
	 */
	public static function forget() {
		foreach ( array_keys( self::$stories ) as $id ) {
			wp_cache_delete( $id, 'posts' );
			wp_cache_delete( $id, 'category_relationships' );
			wp_cache_delete( $id, 'post_meta' );
		}
		foreach ( self::$topics as $term ) {
			wp_cache_delete( $term->term_id, 'terms' );
		}
	}

	/**
	 * @return \WP_Term[] None when the site has enough stories.
	 */
	public static function topics() {
		return self::$topics;
	}

	/**
	 * @param int $topic 0 for all.
	 * @return int
	 */
	public static function count( $topic = 0 ) {
		return $topic ? count( wp_list_filter( self::$stories, array( 'topic' => $topic ) ) ) : count( self::$stories );
	}

	/**
	 * The answer to a list of posts.
	 *
	 * @param array|null $posts
	 * @param \WP_Query  $query
	 * @return array|null
	 */
	public static function query( $posts, $query ) {
		if ( $query->is_main_query() || 'post' !== $query->get( 'post_type' ) ) {
			return $posts;
		}

		$topics = array();
		foreach ( (array) $query->get( 'tax_query' ) as $row ) {
			$topics = is_array( $row ) && isset( $row['terms'] ) ? array_merge( $topics, array_map( 'intval', (array) $row['terms'] ) ) : $topics;
		}

		$only  = array_filter( array_map( 'intval', (array) $query->get( 'post__in' ) ) );
		$not   = array_map( 'intval', (array) $query->get( 'post__not_in' ) );
		$found = array();

		foreach ( self::$stories as $id => $row ) {
			if ( ( ! $topics || in_array( $row['topic'], $topics, true ) ) && ( ! $only || in_array( $id, $only, true ) ) && ! in_array( $id, $not, true ) ) {
				$found[] = $row['post'];
			}
		}

		$count                = max( 1, (int) $query->get( 'posts_per_page' ) );
		$query->found_posts   = count( $found );
		$query->max_num_pages = (int) ceil( count( $found ) / $count );
		$found                = array_slice( $found, (int) $query->get( 'offset' ), $count );

		return 'ids' === $query->get( 'fields' ) ? wp_list_pluck( $found, 'ID' ) : $found;
	}

	/**
	 * @param bool              $has
	 * @param int|\WP_Post|null $post
	 * @return bool
	 */
	public static function has_photo( $has, $post = null ) {
		$post = get_post( $post );

		return $post && isset( self::$stories[ $post->ID ] ) ? '' !== self::$stories[ $post->ID ]['photo'] : $has;
	}

	/**
	 * @param string       $html
	 * @param int          $id
	 * @param int          $thumbnail
	 * @param string|int[] $size
	 * @param string|array $attr
	 * @return string
	 */
	public static function photo( $html, $id, $thumbnail = 0, $size = '', $attr = array() ) {
		$photo = isset( self::$stories[ $id ] ) && self::$stories[ $id ]['photo'] ? Photos::get( self::$stories[ $id ]['photo'] ) : null;

		if ( ! $photo ) {
			return $html;
		}

		$style = is_array( $attr ) && isset( $attr['style'] ) ? $attr['style'] : '';

		return '<img src="' . esc_url( $photo['url'] ) . '" alt="" loading="lazy"' . ( $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . '>';
	}
}
