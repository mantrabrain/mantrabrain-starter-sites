<?php
/**
 * The shop plugin of the website, WooCommerce or Ambikly, as far as the studio needs it: is it ready, what is in it, and
 * a quick way to add a product. Everything else stays with the shop plugin.
 *
 * @package Blocklify
 */

namespace Blocklify\Shop;

use Blocklify\Core\Text;
use Blocklify\Builder\Photos;
use Blocklify\Import\Plugins;

defined( 'ABSPATH' ) || exit;

/**
 * Shop class.
 */
final class Shop {

	/**
	 * Ambikly is installed from WordPress.org when someone wants a shop and has none.
	 */
	const OFFERED = 'ambikly';

	/**
	 * @return string woocommerce, ambikly or nothing.
	 */
	public static function active() {
		if ( class_exists( 'WooCommerce' ) ) {
			return 'woocommerce';
		}

		return shortcode_exists( 'ambikly_shop' ) ? 'ambikly' : '';
	}

	/**
	 * For the studio.
	 *
	 * @return array
	 */
	public static function for_screen() {
		$plugin = self::active();

		if ( ! $plugin ) {
			return array(
				'plugin'      => '',
				'can_install' => current_user_can( 'install_plugins' ) && current_user_can( 'activate_plugins' ),
			);
		}

		$is_woo   = 'woocommerce' === $plugin;
		$products = self::products();

		return array(
			'plugin'     => $plugin,
			'name'       => $is_woo ? 'WooCommerce' : 'Ambikly',
			'can_add'    => self::can_add(),
			'products'   => $products['list'],
			'total'      => $products['total'],
			'categories' => self::categories(),
			'currency'   => self::currency(),
			'pages'      => self::pages(),
			'closed'     => $is_woo && 'yes' === get_option( 'woocommerce_coming_soon' ) && current_user_can( 'manage_woocommerce' ) ? admin_url( 'admin.php?page=wc-settings&tab=site-visibility' ) : '',
			'links'      => $is_woo ? array(
				'products' => admin_url( 'edit.php?post_type=product' ),
				'orders'   => admin_url( 'admin.php?page=wc-orders' ),
				'settings' => admin_url( 'admin.php?page=wc-settings&tab=checkout' ),
			) : array(
				'products' => admin_url( 'admin.php?page=ambikly&sub=products' ),
				'orders'   => admin_url( 'admin.php?page=ambikly&sub=orders' ),
				'settings' => admin_url( 'admin.php?page=ambikly&sub=settings' ),
			),
		);
	}

	/**
	 * @return bool
	 */
	private static function can_add() {
		return current_user_can( 'woocommerce' === self::active() ? 'publish_products' : 'manage_options' );
	}

	/**
	 * Ask the REST API of Ambikly, with its own checks of what the user may do.
	 *
	 * @param string $method
	 * @param string $path
	 * @param array  $data
	 * @return array|\WP_Error
	 */
	public static function ambikly( $method, $path, $data = array() ) {
		$request = new \WP_REST_Request( $method, '/ambikly/v1' . $path );

		if ( 'GET' === $method ) {
			$request->set_query_params( $data );
		} else {
			$request->set_header( 'Content-Type', 'application/json' );
			$request->set_body( wp_json_encode( $data ) );
		}

		$response = rest_do_request( $request );
		$answer   = $response->get_data();

		if ( $response->is_error() ) {
			return $response->as_error();
		}
		if ( ! is_array( $answer ) || empty( $answer['success'] ) ) {
			return new \WP_Error( 'shop_failed', is_array( $answer ) && ! empty( $answer['message'] ) ? Text::line( $answer['message'] ) : __( 'The shop did not accept this.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		}

		return $answer;
	}

	/**
	 * The newest products.
	 *
	 * @return array total, list of id, name, price, image, edit.
	 */
	private static function products() {
		$list  = array();
		$total = 0;

		if ( 'woocommerce' === self::active() ) {
			$found = wc_get_products( array( 'limit' => 50, 'status' => 'publish', 'orderby' => 'date', 'order' => 'DESC', 'paginate' => true ) );
			$total = (int) $found->total;

			foreach ( $found->products as $product ) {
				$list[] = array(
					'id'    => $product->get_id(),
					'name'  => $product->get_name(),
					'price' => wp_strip_all_tags( html_entity_decode( wc_price( (float) $product->get_price() ), ENT_QUOTES, 'UTF-8' ) ),
					'image' => (string) wp_get_attachment_image_url( (int) $product->get_image_id(), 'thumbnail' ),
					'edit'  => (string) get_edit_post_link( $product->get_id(), 'raw' ),
				);
			}

			return compact( 'total', 'list' );
		}

		$answer = self::ambikly( 'GET', '/products', array( 'per_page' => 50, 'status' => 'published', 'orderby' => 'created_at', 'order' => 'DESC' ) );

		if ( is_wp_error( $answer ) ) {
			return compact( 'total', 'list' );
		}

		foreach ( (array) $answer['data'] as $row ) {
			$row   = (array) $row;
			$price = ! empty( $row['sale_price'] ) ? $row['sale_price'] : $row['price'];

			$list[] = array(
				'id'    => (int) $row['id'],
				'name'  => (string) $row['name'],
				'price' => self::money( $price ),
				'image' => esc_url_raw( (string) $row['image'] ),
				'edit'  => admin_url( 'admin.php?page=ambikly&sub=products&action=edit&id=' . (int) $row['id'] ),
			);
		}

		$total = isset( $answer['total'] ) ? (int) $answer['total'] : count( $list );

		return compact( 'total', 'list' );
	}

	/**
	 * @param float $price
	 * @return string
	 */
	private static function money( $price ) {
		if ( is_callable( array( 'Ambikly\Support\Money', 'format' ) ) && is_callable( array( 'Ambikly\Support\Currency', 'active' ) ) ) {
			return html_entity_decode( wp_strip_all_tags( \Ambikly\Support\Money::format( (float) $price, \Ambikly\Support\Currency::active() ) ), ENT_QUOTES, 'UTF-8' );
		}

		return number_format_i18n( (float) $price, 2 );
	}

	/**
	 * @return string For example USD.
	 */
	private static function currency() {
		if ( 'woocommerce' === self::active() ) {
			return get_woocommerce_currency();
		}

		return is_callable( array( 'Ambikly\Support\Currency', 'active' ) ) && is_string( \Ambikly\Support\Currency::active() ) ? \Ambikly\Support\Currency::active() : '';
	}

	/**
	 * @return array[] id, name.
	 */
	public static function categories() {
		$list = array();

		if ( 'woocommerce' === self::active() ) {
			$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'number' => 100 ) );

			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				$list[] = array( 'id' => $term->term_id, 'name' => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ) );
			}
		} elseif ( self::active() ) {
			$answer = self::ambikly( 'GET', '/categories', array( 'per_page' => 100 ) );

			foreach ( is_wp_error( $answer ) ? array() : (array) $answer['data'] as $row ) {
				$row    = (array) $row;
				$list[] = array( 'id' => (int) $row['id'], 'name' => (string) $row['name'] );
			}
		}

		return $list;
	}

	/**
	 * The pages a shop cannot do without.
	 *
	 * @return array[] name, title, url; url is empty when the page is missing.
	 */
	private static function pages() {
		$names = array(
			'shop'     => __( 'Shop', 'mantrabrain-starter-sites' ),
			'cart'     => __( 'Cart', 'mantrabrain-starter-sites' ),
			'checkout' => __( 'Checkout', 'mantrabrain-starter-sites' ),
			'account'  => __( 'Account', 'mantrabrain-starter-sites' ),
		);
		$pages = array();

		foreach ( $names as $name => $title ) {
			if ( 'woocommerce' === self::active() ) {
				$id  = wc_get_page_id( 'account' === $name ? 'myaccount' : $name );
				$url = $id > 0 && 'publish' === get_post_status( $id ) ? (string) get_permalink( $id ) : '';
			} else {
				$url = \Blocklify\Builder\Sites::ambikly_page( $name );
			}

			$pages[] = compact( 'name', 'title', 'url' );
		}

		return $pages;
	}

	/**
	 * Whether the shop page shows one product of Ambikly, which brings its own title.
	 *
	 * @return bool
	 */
	public static function is_product() {
		return ! empty( $_GET['ambikly_product'] ) && 'ambikly' === self::active() && is_page() && ( has_block( 'ambikly/shop', get_queried_object() ) || has_shortcode( get_queried_object()->post_content, 'ambikly_shop' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only asks which page this is.
	}

	/**
	 * Whether there is a product to show.
	 *
	 * @return bool
	 */
	public static function has() {
		return 'woocommerce' === self::active() ? (bool) wp_count_posts( 'product' )->publish : (bool) self::newest();
	}

	/**
	 * The newest product, for a section where none was chosen.
	 *
	 * @return int
	 */
	public static function newest() {
		static $id = null;

		if ( null === $id ) {
			$id = 0;

			if ( 'ambikly' === self::active() && class_exists( 'Ambikly\Repositories\ProductRepository' ) ) {
				$found = ( new \Ambikly\Repositories\ProductRepository() )->paginate( array( 'per_page' => 1, 'page' => 1, 'status' => 'published', 'orderby' => 'created_at', 'order' => 'DESC' ) );
				$first = isset( $found['data'][0] ) ? (array) $found['data'][0] : array();
				$id    = isset( $first['id'] ) ? (int) $first['id'] : 0;
			}
		}

		return $id;
	}

	/**
	 * Put a product into the shop.
	 *
	 * @param array $input name, price, text, photo, category.
	 * @return true|\WP_Error
	 */
	public static function add( $input ) {
		$input = array_filter( $input, 'is_scalar' );
		$name  = isset( $input['name'] ) ? mb_substr( Text::line( (string) $input['name'] ), 0, 200 ) : '';
		$text  = isset( $input['text'] ) ? mb_substr( Text::lines( (string) $input['text'] ), 0, 1000 ) : '';
		$price = isset( $input['price'] ) ? str_replace( ',', '.', trim( (string) $input['price'] ) ) : '';
		$group = isset( $input['category'] ) ? absint( $input['category'] ) : 0;
		$photo = isset( $input['photo'] ) ? $input['photo'] : '';

		if ( ! self::can_add() ) {
			return new \WP_Error( 'no_access', __( 'You are not allowed to add products.', 'mantrabrain-starter-sites' ), array( 'status' => 403 ) );
		}
		if ( '' === $name ) {
			return new \WP_Error( 'no_name', __( 'Give the product a name.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		}
		if ( ! preg_match( '/^\d{1,9}(\.\d{1,3})?$/', $price ) ) {
			return new \WP_Error( 'no_price', __( 'Write the price as a number, for example 24.50.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		}

		$image = is_numeric( $photo ) && wp_attachment_is_image( (int) $photo ) ? (int) $photo : 0;

		if ( ! $image && is_string( $photo ) && isset( Photos::all()[ $photo ] ) ) {
			// Shop plugins need a photo in the media library.
			$image = Photos::attach( $photo );
			$image = is_wp_error( $image ) ? 0 : (int) $image;
		}

		if ( 'woocommerce' === self::active() ) {
			$product = new \WC_Product_Simple();
			$product->set_name( $name );
			$product->set_regular_price( $price );
			$product->set_short_description( $text );
			$product->set_status( 'publish' );
			if ( $image ) {
				$product->set_image_id( $image );
			}
			if ( $group ) {
				$product->set_category_ids( array( $group ) );
			}

			return $product->save() ? true : new \WP_Error( 'shop_failed', __( 'The shop did not accept this.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		}

		$done = self::ambikly(
			'POST',
			'/products',
			array(
				'name'              => $name,
				'type'              => 'simple',
				'price'             => (float) $price,
				'short_description' => $text,
				'status'            => 'published',
				'manage_stock'      => 0,
				'stock_status'      => 'instock',
			) + ( $image ? array( 'image' => wp_get_attachment_url( $image ) ) : array() ) + ( $group ? array( 'category_id' => $group ) : array() )
		);

		return is_wp_error( $done ) ? $done : true;
	}

	/**
	 * Install and activate Ambikly from WordPress.org.
	 *
	 * @return true|\WP_Error
	 */
	public static function install() {
		if ( self::active() ) {
			return true;
		}

		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		return Plugins::enable( self::OFFERED );
	}

	/**
	 * What the AI may know about the shop.
	 *
	 * @return string
	 */
	public static function about() {
		if ( ! self::active() ) {
			return '';
		}

		$products = array_slice( wp_list_pluck( self::products()['list'], 'name' ), 0, 25 );
		$groups   = array_slice( wp_list_pluck( self::categories(), 'name' ), 0, 15 );

		return ( $products ? 'Products in the shop: ' . implode( ', ', $products ) . "\n" : "The shop has no products yet.\n" ) . ( $groups ? 'Categories: ' . implode( ', ', $groups ) . "\n" : '' );
	}
}
