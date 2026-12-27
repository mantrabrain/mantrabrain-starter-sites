<?php
/**
 * The cart in the header: an icon with the number of things in it. No script on pages without products.
 *
 * @package Mantrio
 */

namespace Mantrio\Shop;

defined( 'ABSPATH' ) || exit;

/**
 * Cart class.
 */
final class Cart {

	/**
	 * Stands in the stored header, because the number differs from visitor to visitor.
	 */
	const MARK = '<!--mantrio:cart-->';

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_filter( 'woocommerce_add_to_cart_fragments', array( __CLASS__, 'fragments' ) );
		add_action( 'wp_footer', array( __CLASS__, 'follow' ), 30 );
	}

	/**
	 * @param string $html Header.
	 * @return string
	 */
	public static function fill( $html ) {
		return false === strpos( $html, self::MARK ) ? $html : str_replace( self::MARK, self::html(), $html );
	}

	/**
	 * @return string
	 */
	private static function html() {
		$url = \Mantrio\Builder\Frame::cart();

		// Where the script of Ambikly runs anyway, its cart opens at the side without leaving the page.
		// The header is drawn before the page, so the page is asked whether it shows products.
		$post = is_singular() ? get_queried_object() : null;
		$runs = wp_script_is( 'ambikly-storefront', 'enqueued' ) || ( $post instanceof \WP_Post && preg_match( '/(wp:|\[)ambikly/', $post->post_content ) );

		if ( 'ambikly' === Shop::active() && $runs ) {
			return do_blocks( '<!-- wp:ambikly/mini-cart {"showSubtotal":false} /-->' );
		}

		return $url ? self::link( $url, self::count() ) : '';
	}

	/**
	 * Things in the cart of this visitor. Nothing is started for people without a cart.
	 *
	 * @return int
	 */
	private static function count() {
		if ( 'woocommerce' === Shop::active() ) {
			return ! empty( $_COOKIE['woocommerce_items_in_cart'] ) && function_exists( 'WC' ) && WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;
		}

		try {
			$cart   = is_callable( array( 'Ambikly\Services\CartService', 'peek' ) ) ? \Ambikly\Services\CartService::peek() : null;
			$totals = $cart ? $cart->totals() : array();
			$count  = isset( $totals['total_quantity'] ) ? (int) $totals['total_quantity'] : 0;

			if ( $count && is_callable( array( 'Ambikly\Support\PageCache', 'markPrivate' ) ) ) {
				\Ambikly\Support\PageCache::markPrivate( 'mini-cart' );
			}

			return $count;
		} catch ( \Throwable $e ) {
			return 0;
		}
	}

	/**
	 * @param string $url
	 * @param int    $count
	 * @return string
	 */
	public static function link( $url, $count ) {
		/* translators: %d: number of things in the cart */
		$name = $count ? sprintf( _n( 'Cart, %d thing', 'Cart, %d things', $count, 'mantrabrain-starter-sites' ), $count ) : __( 'Cart', 'mantrabrain-starter-sites' );

		return '<a class="mantrio-icon mantrio-cart" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( $name ) . '"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>' . ( $count ? '<b>' . min( 99, $count ) . '</b>' : '' ) . '</a>';
	}

	/**
	 * The blocks of WooCommerce put things into the cart without its older scripts and without a new page.
	 */
	public static function follow() {
		if ( ! class_exists( 'WooCommerce' ) || ! wp_style_is( 'mantrio-frame', 'enqueued' ) && ! wp_style_is( 'mantrio-frame', 'done' ) ) {
			return;
		}

		$post = is_singular() ? get_queried_object() : null;

		if ( ! ( $post instanceof \WP_Post && false !== strpos( $post->post_content, 'wp:woocommerce/' ) ) && ! ( function_exists( 'is_woocommerce' ) && ( is_woocommerce() || is_cart() ) ) ) {
			return;
		}

		/* translators: %d: number of things in the cart */
		$words = array( 'url' => rest_url( 'wc/store/v1/cart' ), 'one' => __( 'Cart, %d thing', 'mantrabrain-starter-sites' ), 'many' => __( 'Cart, %d things', 'mantrabrain-starter-sites' ), 'none' => __( 'Cart', 'mantrabrain-starter-sites' ) );
		$code  = "(function(w){function go(){fetch(w.url,{credentials:'same-origin'}).then(function(r){return r.ok?r.json():null}).then(function(c){if(!c)return;var n=c.items_count||0;document.querySelectorAll('a.mantrio-cart').forEach(function(a){var b=a.querySelector('b');if(n&&!b){b=document.createElement('b');a.appendChild(b)}if(b){n?b.textContent=Math.min(99,n):b.remove()}a.setAttribute('aria-label',(n?n===1?w.one:w.many:w.none).replace('%d',n))})}).catch(function(){})}['wc-blocks_added_to_cart','wc-blocks_removed_from_cart'].forEach(function(e){document.body.addEventListener(e,go)})})(" . wp_json_encode( $words, JSON_HEX_TAG | JSON_HEX_AMP ) . ')';

		wp_print_inline_script_tag( $code );
	}

	/**
	 * WooCommerce changes the number after "Add to cart" without a new page.
	 *
	 * @param array $fragments
	 * @return array
	 */
	public static function fragments( $fragments ) {
		$fragments['a.mantrio-cart'] = self::link( wc_get_cart_url(), (int) WC()->cart->get_cart_contents_count() );

		return $fragments;
	}
}
