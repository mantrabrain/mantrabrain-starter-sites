<?php
/**
 * Keeps saved pages of cache plugins true.
 *
 * @package Blocklify
 */

namespace Blocklify\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Cache plugins forget a page when that page is saved. A new menu, colour, announcement or entry of a list changes many pages
 * that nobody saved, so visitors would go on seeing the old ones. This tells the cache plugin, once, at the end of the request.
 */
final class Cache {

	/** Options that visitors see on many pages. */
	const SEEN = array( 'blocklify_ai_frame', 'blocklify_ai_styles', 'blocklify_ai_facts', 'blocklify_ai_fonts', 'blocklify_ai_lists', 'blocklify_ai_shown_fields', 'show_on_front', 'page_on_front' );

	/** @var array<int,bool> Sites of the network whose cache is to go. */
	private static $sites = array();

	/**
	 * Hooks.
	 */
	public static function hooks() {
		foreach ( self::SEEN as $name ) {
			add_action( "add_option_$name", array( __CLASS__, 'later' ), 10, 0 );
			add_action( "update_option_$name", array( __CLASS__, 'changed' ), 10, 2 );
			add_action( "delete_option_$name", array( __CLASS__, 'later' ), 10, 0 );
		}

		add_action( 'transition_post_status', array( __CLASS__, 'entry' ), 10, 3 );
	}

	/**
	 * Header and footer are drawn once for each language. To keep one more drawing changes nothing for visitors.
	 *
	 * @param mixed $old
	 * @param mixed $new
	 */
	public static function changed( $old, $new ) {
		$plain = static function ( $value ) {
			foreach ( array( 'sites', 'notices' ) as $group ) {
				foreach ( is_array( $value ) && isset( $value[ $group ] ) && is_array( $value[ $group ] ) ? $value[ $group ] : array() as $id => $row ) {
					unset( $value[ $group ][ $id ]['html'] );
				}
			}

			return $value;
		};

		if ( $plain( $old ) !== $plain( $new ) ) {
			self::later();
		}
	}

	/**
	 * An entry of a list is on every page that shows the list.
	 *
	 * @param string   $new
	 * @param string   $old
	 * @param \WP_Post $post
	 */
	public static function entry( $new, $old, $post ) {
		if ( 0 === strpos( $post->post_type, 'bk_' ) && in_array( 'publish', array( $new, $old ), true ) ) {
			self::later();
		}
	}

	/**
	 * Clear at the end of the request, when everything is written.
	 */
	public static function later() {
		if ( ! self::$sites ) {
			add_action( 'shutdown', array( __CLASS__, 'clear' ), 20 );
		}

		self::$sites[ get_current_blog_id() ] = true;
	}

	/**
	 * Tell the cache plugins that are there.
	 */
	public static function clear() {
		// Another website of the network has other plugins, and those are not loaded here.
		$here        = isset( self::$sites[ get_current_blog_id() ] );
		self::$sites = array();

		if ( ! $here ) {
			return;
		}

		try {
			foreach ( array( 'rocket_clean_domain', 'w3tc_flush_posts', 'sg_cachepress_purge_everything', 'wpo_cache_flush', 'wpfc_clear_all_cache' ) as $function ) {
				if ( function_exists( $function ) ) {
					$function();
				}
			}

			if ( function_exists( 'wp_cache_clear_cache' ) ) {
				wp_cache_clear_cache( is_multisite() ? get_current_blog_id() : 0 );
			}

			// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Hooks of the cache plugins.
			foreach ( array( 'litespeed_purge_all', 'cache_enabler_clear_site_cache', 'wphb_clear_page_cache', 'breeze_clear_all_cache', 'rt_nginx_helper_purge_all' ) as $hook ) {
				if ( has_action( $hook ) ) {
					do_action( $hook );
				}
			}
			// phpcs:enable
		} catch ( \Throwable $error ) {
			// A cache plugin in trouble must not turn a saved website into an error.
			unset( $error );
		}

		/**
		 * Something changed that visitors see on many pages: the place for the cache of a host.
		 */
		do_action( 'blocklify_ai_clear_cache' );
	}
}
