<?php
/**
 * Old addresses of pages lead to the new ones.
 *
 * WordPress remembers old names of posts, but not of pages. When a launch or its undo gives a public page another address,
 * the old one is kept with the page. Only when nothing is found at an address (404) somebody looks there. So a real page
 * always wins, other visits cost nothing, and as the way always leads to where the page is now, there are no chains.
 *
 * @package Mantrio
 */

namespace Mantrio\Builder;

use Mantrio\Core\Cache;

defined( 'ABSPATH' ) || exit;

/**
 * Addresses class.
 */
final class Addresses {

	/** An address the page had before, one row for each. */
	const META = '_mantrio_old_path';

	/**
	 * Pages whose name is no obstacle: they get another one in a moment, or go away.
	 *
	 * @var int[]
	 */
	private static $leaving = array();

	/**
	 * Hooks.
	 */
	public static function hooks() {
		// Before WordPress guesses a page with a similar name.
		add_action( 'template_redirect', array( __CLASS__, 'lead' ), 9 );
	}

	/**
	 * Whether the addresses of pages have names at all.
	 *
	 * @return bool
	 */
	private static function has_names() {
		return (bool) get_option( 'permalink_structure' );
	}

	/**
	 * An address in the form in which it is kept: without the address of the site, so that it survives a move, and with
	 * codes for all letters that are not plain. For the database some of those would be the same as others.
	 *
	 * @param string $url
	 * @return string
	 */
	private static function plain( $url ) {
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		$home = untrailingslashit( (string) wp_parse_url( get_option( 'home' ), PHP_URL_PATH ) );
		$path = '' !== $home && 0 === strpos( $path . '/', $home . '/' ) ? substr( $path, strlen( $home ) ) : $path;

		return strtolower( implode( '/', array_map( 'rawurlencode', explode( '/', mb_strtolower( trim( rawurldecode( $path ), '/' ), 'UTF-8' ) ) ) ) );
	}

	/**
	 * Where a public page stands. For the front page it is the address it would have as any other page.
	 *
	 * @param int $id
	 * @return string Nothing when visitors cannot see it.
	 */
	public static function of( $id ) {
		return self::has_names() && 'publish' === get_post_status( $id ) ? self::plain( _get_page_link( $id ) ) : '';
	}

	/**
	 * Public pages below a page. Their addresses begin with its name.
	 *
	 * @param int $id
	 * @return int[]
	 */
	private static function below( $id ) {
		$pages = self::has_names() ? get_pages( array( 'child_of' => $id, 'post_status' => 'publish' ) ) : array();

		return $pages ? wp_list_pluck( $pages, 'ID' ) : array();
	}

	/**
	 * While something is done, the names of some pages are free for others: two pages can swap their names, and one can have
	 * its name back from a page that is about to be removed.
	 *
	 * @param int[]    $leaving
	 * @param callable $work
	 * @return mixed What the work returns.
	 */
	public static function with_free( $leaving, $work ) {
		$before        = self::$leaving;
		self::$leaving = array_merge( $before, array_map( 'intval', $leaving ) );
		add_filter( 'pre_wp_unique_post_slug', array( __CLASS__, 'free' ), 10, 6 );

		try {
			return call_user_func( $work );
		} finally {
			self::$leaving = $before;

			if ( ! $before ) {
				remove_filter( 'pre_wp_unique_post_slug', array( __CLASS__, 'free' ), 10 );
			}
		}
	}

	/**
	 * @param string|null $said   What another plugin has decided.
	 * @param string      $slug
	 * @param int         $id
	 * @param string      $status
	 * @param string      $type
	 * @param int         $parent
	 * @return string|null
	 */
	public static function free( $said, $slug, $id, $status, $type, $parent ) {
		global $wpdb;

		if ( null !== $said || 'page' !== $type ) {
			return $said;
		}

		$types = array_merge( array_values( get_post_types( array( 'hierarchical' => true ) ) ), array( 'attachment' ) );
		// phpcs:ignore WordPress.DB -- The same question WordPress asks here; the placeholders are made for the types.
		$has = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM $wpdb->posts WHERE post_name = %s AND ID <> %d AND post_parent = %d AND post_type IN (" . implode( ',', array_fill( 0, count( $types ), '%s' ) ) . ')', array_merge( array( $slug, $id, $parent ), $types ) ) ) );

		return $has && ! array_diff( $has, self::$leaving ) ? $slug : null;
	}

	/**
	 * The names pages would really get. A name that belongs to somebody else gets a number.
	 *
	 * @param string[] $wished Id => name.
	 * @return string[] Only of those that change.
	 */
	public static function names( $wished ) {
		do {
			$count = count( $wished );
			$names = self::with_free(
				array_keys( $wished ),
				static function () use ( $wished ) {
					$names = array();

					foreach ( $wished as $id => $name ) {
						$post         = get_post( $id );
						$names[ $id ] = wp_unique_post_slug( $name, $id, $post->post_status, $post->post_type, $post->post_parent );
					}

					return $names;
				}
			);

			foreach ( $names as $id => $name ) {
				if ( get_post( $id )->post_name === $name ) {
					// It stays, so its name is not free for others.
					unset( $wished[ $id ], $names[ $id ] );
				}
			}
		} while ( count( $wished ) !== $count );

		return $names;
	}

	/**
	 * Give pages other names, all at once, and keep their old addresses.
	 *
	 * @param string[] $names   Id => name.
	 * @param int[]    $leaving Other pages that are about to go away.
	 * @return \WP_Error|null
	 */
	public static function rename( $names, $leaving = array() ) {
		$was   = array();
		$error = null;

		foreach ( $names as $id => $name ) {
			foreach ( array_merge( array( $id ), self::below( $id ) ) as $one ) {
				$was[ $one ] = self::of( $one );
			}
		}

		self::with_free(
			array_merge( array_keys( $names ), $leaving ),
			static function () use ( $names, &$error ) {
				foreach ( $names as $id => $name ) {
					$done  = wp_update_post( wp_slash( array( 'ID' => $id, 'post_name' => $name ) ), true );
					$error = $error ? $error : ( is_wp_error( $done ) ? $done : null );
				}
			}
		);

		foreach ( $was as $id => $path ) {
			self::keep( $id, $path );
		}

		return $error;
	}

	/**
	 * Remember where a page was, if it is somewhere else now.
	 *
	 * @param int    $id
	 * @param string $path
	 */
	private static function keep( $id, $path ) {
		$now = self::plain( _get_page_link( $id ) );

		if ( '' === $path || $path === $now || ! self::has_names() ) {
			return;
		}

		// It leads to the page that had it last. And where the page is now is no old address any more.
		delete_metadata( 'post', 0, self::META, wp_slash( $path ), true );
		delete_post_meta( $id, self::META, wp_slash( $now ) );
		add_post_meta( $id, self::META, wp_slash( $path ) );
		Cache::later();
	}

	/**
	 * The public page that was at an address before.
	 *
	 * @param string $path
	 * @return int
	 */
	public static function find( $path ) {
		global $wpdb;

		if ( '' === $path || strlen( $path ) > 2000 ) {
			return 0;
		}

		// phpcs:ignore WordPress.DB -- Only for an address at which there is nothing.
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT m.post_id FROM $wpdb->postmeta m JOIN $wpdb->posts p ON p.ID = m.post_id AND p.post_type = 'page' AND p.post_status = 'publish' WHERE m.meta_key = %s AND m.meta_value = %s ORDER BY m.meta_id LIMIT 1", self::META, $path ) );
	}

	/**
	 * Where a visitor has to go who has found nothing.
	 *
	 * @param string $request What stands in the address bar, without the name of the site.
	 * @return string Nothing when there is no such page.
	 */
	public static function target( $request ) {
		$path = self::has_names() ? self::plain( strtok( $request, '?' ) ) : '';
		$id   = self::find( $path );

		if ( ! $id ) {
			return '';
		}

		// The page that is there wins. A private one is not found on purpose.
		$there = get_page_by_path( $path );

		if ( $there && in_array( $there->post_status, array( 'publish', 'private' ), true ) ) {
			return '';
		}

		$url = (string) get_permalink( $id );

		if ( '' === $url || self::plain( $url ) === $path ) {
			return '';
		}

		$query = (string) wp_parse_url( $request, PHP_URL_QUERY );

		return $url . ( '' === $query ? '' : ( false === strpos( $url, '?' ) ? '?' : '&' ) . $query );
	}

	/**
	 * Lead a visitor from an old address to the new one.
	 */
	public static function lead() {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Compared as a whole; wp_safe_redirect() cleans what is sent on.
		$request = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$method  = isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : 'GET'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Compared only.

		if ( ! is_404() || ! in_array( $method, array( 'GET', 'HEAD' ), true ) ) {
			return;
		}

		$url = self::target( $request );

		if ( $url ) {
			// Browsers keep such an answer for good. After an undo the two answers would send them round in a circle.
			nocache_headers();
			wp_safe_redirect( $url, 301, 'Mantrio' );
			exit;
		}
	}
}
