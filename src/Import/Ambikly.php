<?php
/**
 * Puts the products of a starter site into Ambikly, through the REST API of Ambikly itself, so that its own checks count.
 *
 * What the shop already has stays: a category or a product with the same address in the shop is used as it is.
 *
 * @package Blocklify
 */

namespace Blocklify\Import;

use Blocklify\Builder\Sites;
use Blocklify\Shop\Shop;

defined( 'ABSPATH' ) || exit;

/**
 * Ambikly class.
 */
final class Ambikly {

	/**
	 * What a file may say about a product. The rest is left out.
	 */
	const FIELDS = array( 'name', 'slug', 'sku', 'type', 'sub_type', 'price', 'sale_price', 'description', 'short_description', 'manage_stock', 'stock_quantity', 'stock_status', 'status', 'featured', 'weight', 'length', 'width', 'height', 'external_url', 'button_text', 'meta_title', 'meta_description' );

	/**
	 * Settings of Ambikly that name a page.
	 */
	const PAGES = array( 'shop', 'cart', 'checkout', 'account', 'thank_you' );

	/**
	 * Whether Ambikly runs here.
	 *
	 * @return bool
	 */
	public static function is_on() {
		return shortcode_exists( 'ambikly_shop' );
	}

	/**
	 * Check a file.
	 *
	 * @param string $json
	 * @return array|\WP_Error url, items (rows of kind and data), pages.
	 */
	public static function read( $json ) {
		$data = json_decode( $json, true );

		if ( ! is_array( $data ) || ( empty( $data['products'] ) && empty( $data['categories'] ) && empty( $data['pages'] ) ) ) {
			return new \WP_Error( 'bad_products', __( 'The products of this site could not be read.', 'mantrabrain-starter-sites' ) );
		}

		$items = array();
		$rows  = static function ( $name ) use ( $data ) {
			return array_filter(
				isset( $data[ $name ] ) && is_array( $data[ $name ] ) ? $data[ $name ] : array(),
				static function ( $row ) {
					return is_array( $row ) && isset( $row['name'] ) && is_string( $row['name'] ) && '' !== trim( $row['name'] );
				}
			);
		};

		// A category comes after the one it belongs to.
		$wait = $rows( 'categories' );
		$seen = array();

		while ( $wait ) {
			$before = count( $wait );

			foreach ( $wait as $i => $row ) {
				$parent = isset( $row['parent'] ) && is_scalar( $row['parent'] ) ? sanitize_title( $row['parent'] ) : '';

				if ( ! $parent || isset( $seen[ $parent ] ) ) {
					$seen[ self::slug( $row ) ] = true;
					$items[]                    = array( 'category', array_merge( $row, array( 'parent' => $parent ) ) );
					unset( $wait[ $i ] );
				}
			}

			if ( count( $wait ) === $before ) {
				// The parent is not in the file.
				foreach ( $wait as $i => $row ) {
					$wait[ $i ]['parent'] = '';
				}
			}
		}

		foreach ( $rows( 'products' ) as $row ) {
			$items[] = array( 'product', $row );
		}

		return array(
			'url'   => isset( $data['url'] ) && is_string( $data['url'] ) ? untrailingslashit( esc_url_raw( $data['url'], array( 'http', 'https' ) ) ) : '',
			'items' => $items,
			'pages' => array_filter( array_intersect_key( isset( $data['pages'] ) && is_array( $data['pages'] ) ? $data['pages'] : array(), array_flip( self::PAGES ) ), 'is_string' ),
		);
	}

	/**
	 * @param array $row
	 * @return string
	 */
	private static function slug( $row ) {
		return sanitize_title( ! empty( $row['slug'] ) && is_scalar( $row['slug'] ) ? $row['slug'] : $row['name'] );
	}

	/**
	 * Go on until the time is up.
	 *
	 * @param array    $data   From read().
	 * @param array    $state  Kept between requests.
	 * @param bool     $images Whether images are wanted.
	 * @param float    $until  microtime.
	 * @param callable $save   Called before each item, so that a crash can be told from a pause.
	 * @return bool Whether everything is done.
	 */
	public static function run( $data, &$state, $images, $until, $save ) {
		$state = array_merge( array( 'at' => 0, 'tries' => 0, 'category' => array(), 'product' => array(), 'slugs' => array(), 'counts' => array(), 'notes' => array() ), $state );
		$total = count( $data['items'] );

		while ( $state['at'] < $total ) {
			list( $kind, $row ) = $data['items'][ $state['at'] ];

			if ( $state['tries'] > 1 ) {
				/* translators: %s: name of a post or an image */
				$state['notes'][] = sprintf( __( 'Left out "%s": the server stopped while importing it.', 'mantrabrain-starter-sites' ), $row['name'] );
			} else {
				$state['tries']++;

				if ( false === call_user_func( $save, $state ) ) {
					break;
				}

				self::item( $kind, $row, $data['url'], $state, $images );
			}

			$state['tries'] = 0;
			$state['at']++;

			if ( microtime( true ) > $until ) {
				break;
			}
		}

		return $state['at'] >= $total;
	}

	/**
	 * @param string $kind category or product.
	 * @param array  $row
	 * @param string $url  Address of the demo.
	 * @param array  $state
	 * @param bool   $images
	 */
	private static function item( $kind, $row, $url, &$state, $images ) {
		$path = 'category' === $kind ? '/categories' : '/products';
		$slug = self::slug( $row );
		$id   = self::find( $path, $row['name'], $slug );

		if ( $id ) {
			$state['counts']['existing'] = isset( $state['counts']['existing'] ) ? $state['counts']['existing'] + 1 : 1;
		} else {
			if ( isset( $row['sub_type'] ) && ! in_array( $row['sub_type'], array( '', 'simple', 'external' ), true ) ) {
				/* translators: %s: name of a product */
				$state['notes'][] = sprintf( __( '"%s" was left out, because it has variants. Add it in Ambikly.', 'mantrabrain-starter-sites' ), $row['name'] );
				return;
			}

			$image = static function ( $value ) use ( $images, &$state ) {
				$value = is_string( $value ) ? esc_url_raw( $value, array( 'http', 'https' ) ) : '';

				if ( ! $value || ! $images ) {
					return '';
				}

				$found = Importer::find_image( $value );
				$found = $found ? $found : Importer::fetch( $value );

				if ( is_wp_error( $found ) ) {
					/* translators: 1: name of an image, 2: error */
					$state['notes'][] = sprintf( __( 'Could not fetch the image "%1$s": %2$s', 'mantrabrain-starter-sites' ), wp_basename( $value ), $found->get_error_message() );

					$state['counts']['failed'] = isset( $state['counts']['failed'] ) ? $state['counts']['failed'] + 1 : 1;
					return '';
				}

				return (string) wp_get_attachment_url( $found );
			};

			$links = new Importer( array( 'url' => $url, 'terms' => array(), 'posts' => array() ), array(), array() );
			$new   = array_filter( array_intersect_key( $row, array_flip( 'category' === $kind ? array( 'name', 'description', 'sort_order', 'status', 'meta_title', 'meta_description' ) : self::FIELDS ) ), 'is_scalar' );
			$new   = array_merge( $links->rewrite_deep( $new ), array( 'slug' => $slug, 'image' => $image( isset( $row['image'] ) ? $row['image'] : '' ) ) );

			if ( 'category' === $kind ) {
				$new['parent_id'] = $row['parent'] && isset( $state['slugs'][ $row['parent'] ] ) ? $state['slugs'][ $row['parent'] ] : 0;
			} else {
				$group = isset( $row['category'] ) && is_scalar( $row['category'] ) ? sanitize_title( $row['category'] ) : '';
				$new  += array( 'manage_stock' => 0, 'stock_status' => 'instock' );

				$new['category_id'] = $group && isset( $state['slugs'][ $group ] ) ? $state['slugs'][ $group ] : 0;
				$new['gallery']     = array_values( array_filter( array_map( $image, array_slice( isset( $row['gallery'] ) && is_array( $row['gallery'] ) ? $row['gallery'] : array(), 0, 12 ) ) ) );
			}

			$made = Shop::ambikly( 'POST', $path, $new );
			$id   = ! is_wp_error( $made ) && isset( $made['data'] ) ? (int) ( (array) $made['data'] )['id'] : 0;

			if ( ! $id ) {
				/* translators: 1: title of a post, 2: error */
				$state['notes'][] = sprintf( __( 'Could not import "%1$s": %2$s', 'mantrabrain-starter-sites' ), $row['name'], is_wp_error( $made ) ? $made->get_error_message() : '' );
				return;
			}

			Extras::add( Content::record(), $kind, $id, self::look( $path, $id ) );

			$name                     = 'category' === $kind ? 'terms' : 'product';
			$state['counts'][ $name ] = isset( $state['counts'][ $name ] ) ? $state['counts'][ $name ] + 1 : 1;
		}

		if ( 'category' === $kind ) {
			$state['slugs'][ $slug ] = $id;
		}
		if ( ! empty( $row['id'] ) && is_numeric( $row['id'] ) ) {
			$state[ $kind ][ (int) $row['id'] ] = $id;
		}
	}

	/**
	 * @param string $path
	 * @param string $name
	 * @param string $slug
	 * @return int
	 */
	private static function find( $path, $name, $slug ) {
		$found = Shop::ambikly( 'GET', $path, array( 'search' => $name, 'per_page' => 100 ) );

		foreach ( is_wp_error( $found ) || ! isset( $found['data'] ) ? array() : (array) $found['data'] as $row ) {
			$row = (array) $row;

			if ( isset( $row['slug'], $row['id'] ) && $row['slug'] === $slug ) {
				return (int) $row['id'];
			}
		}

		return 0;
	}

	/**
	 * What a product or a category looks like. The stock does not count, because an order changes it.
	 *
	 * @param string $path
	 * @param int    $id
	 * @return string Empty when it is not there.
	 */
	private static function look( $path, $id ) {
		$row = Shop::ambikly( 'GET', $path . '/' . $id );

		if ( is_wp_error( $row ) || empty( $row['data'] ) ) {
			return '';
		}

		$row  = (array) $row['data'];
		$look = array();

		foreach ( array( 'name', 'slug', 'description', 'short_description', 'price', 'sale_price', 'image', 'status' ) as $name ) {
			$look[] = isset( $row[ $name ] ) && is_scalar( $row[ $name ] ) ? (string) $row[ $name ] : '';
		}

		return md5( implode( '|', $look ) );
	}

	/**
	 * Take one back.
	 *
	 * @param string $kind category or product.
	 * @param int    $id
	 * @param string $look
	 * @return string removed, kept or off.
	 */
	public static function remove( $kind, $id, $look ) {
		if ( ! self::is_on() ) {
			return 'off';
		}

		$path = 'category' === $kind ? '/categories' : '/products';
		$now  = self::look( $path, $id );

		if ( ! $now ) {
			return 'removed';
		}
		if ( $look && $now !== $look ) {
			return 'kept';
		}

		if ( 'product' === $kind ) {
			$usage = Shop::ambikly( 'GET', $path . '/' . $id . '/usage' );

			if ( ! is_wp_error( $usage ) && ! empty( $usage['data']['order_count'] ) ) {
				return 'kept';
			}
		} else {
			// Products the owner has put into it would lose their category.
			$inside = Shop::ambikly( 'GET', '/products', array( 'category_id' => $id, 'per_page' => 1 ) );

			if ( is_wp_error( $inside ) || ! empty( $inside['data'] ) ) {
				return 'kept';
			}
		}

		return is_wp_error( Shop::ambikly( 'DELETE', $path . '/' . $id, array( 'force' => true ) ) ) ? 'kept' : 'removed';
	}

	/**
	 * Tell Ambikly which page is the shop, the cart and so on, where it has none yet.
	 *
	 * @param string[] $pages Name in Ambikly => title or address of the page.
	 */
	public static function set_pages( $pages ) {
		$new = array();

		foreach ( $pages as $name => $title ) {
			$page = Sites::ambikly_page( $name ) ? null : Setup::page_by_title( $title );
			$page = $page || Sites::ambikly_page( $name ) ? $page : get_page_by_path( sanitize_title( $title ) );

			if ( $page ) {
				$new[ $name ] = $page->post_name;
			}
		}

		if ( $new ) {
			Shop::ambikly( 'POST', '/settings/pages', $new );
		}
	}
}
