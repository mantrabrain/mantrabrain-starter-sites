<?php
/**
 * The cart in the header: an icon with the number of things in it. No script on pages without products.
 *
 * @package Blocklify
 */

namespace Blocklify\Shop;

defined( 'ABSPATH' ) || exit;

/**
 * Cart class.
 */
final class Cart {

	/**
	 * Stands in the stored header, because the number differs from visitor to visitor.
	 */
	const MARK = '<!--bk:cart-->';

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_filter( 'woocommerce_add_to_cart_fragments', array( __CLASS__, 'fragments' ) );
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
		$url = \Blocklify\Builder\Frame::cart();

		// Where the script of Ambikly runs anyway, its cart opens at the side without leaving the page.
		if ( 'ambikly' === Shop::active() && wp_script_is( 'ambikly-storefront', 'enqueued' ) ) {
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
		$name = $count ? sprintf( _n( 'Cart, %d thing', 'Cart, %d things', $count, 'blocklify-ai' ), $count ) : __( 'Cart', 'blocklify-ai' );

		return '<a class="bk-icon bk-cart" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( $name ) . '"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8h12l1.2 12H4.8L6 8Z"/><path d="M9 8V6.5a3 3 0 0 1 6 0V8"/></svg>' . ( $count ? '<b>' . min( 99, $count ) . '</b>' : '' ) . '</a>';
	}

	/**
	 * WooCommerce changes the number after "Add to cart" without a new page.
	 *
	 * @param array $fragments
	 * @return array
	 */
	public static function fragments( $fragments ) {
		$fragments['a.bk-cart'] = self::link( wc_get_cart_url(), (int) WC()->cart->get_cart_contents_count() );

		return $fragments;
	}
}
