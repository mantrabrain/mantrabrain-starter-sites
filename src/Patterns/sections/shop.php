<?php
/**
 * Sections for shops. They show the products of the shop plugin that is active, WooCommerce or Ambikly, and add no shop
 * features of their own.
 *
 * @package Blocklify
 */

use Blocklify\Blocks\Extra;
use Blocklify\Patterns\Blocks;
use Blocklify\Patterns\Fields as F;
use Blocklify\Patterns\Library;
use Blocklify\Shop\Shop;

defined( 'ABSPATH' ) || exit;

$has_shop    = static function () {
	return '' !== Shop::active();
};
$has_ambikly = static function () {
	return 'ambikly' === Shop::active();
};
$count       = array( 'type' => 'choice', 'choices' => array( '3', '4', '6', '8', '12' ), 'default' => '4' );
$category    = array( 'type' => 'category', 'default' => 0 );
$offer       = array_merge( F::intro( 'New', 'A new season on the shelves', 'Fresh pieces for the table and the home.' ), F::buttons( 'Go to the shop', '{shop}' ) );

/** A list of products, as the block of WooCommerce or of Ambikly. */
$products = static function ( $d, $woo, $ambikly = array() ) {
	$many    = isset( $d['count'] ) ? (int) $d['count'] : 4;
	$columns = $many % 4 ? 3 : 4;
	$group   = isset( $d['category'] ) ? (int) $d['category'] : 0;

	if ( 'ambikly' === Shop::active() ) {
		// In a group of its own the grid is as wide as the section, whatever width it would take itself.
		return Blocks::group( Blocks::block( 'ambikly/product-grid', array_merge( array( 'columns' => $columns, 'perPage' => $many ), $group ? array( 'category' => $group ) : array(), $ambikly ) ) );
	}

	$term = $group ? get_term( $group, 'product_cat' ) : null;

	return Blocks::products( $many, $columns, array_filter( array( 'taxQuery' => $term instanceof WP_Term ? array( 'product_cat' => array( $term->term_id ) ) : array() ) ) + $woo );
};

return array(
	'shop-new'        => array(
		'title'       => __( 'New products', 'mantrabrain-starter-sites' ),
		'category'    => 'shop',
		'description' => __( 'The newest products of your shop, or of one category.', 'mantrabrain-starter-sites' ),
		'when'        => $has_shop,
		'needs'       => array( 'products', 'filled' ),
		'fields'      => array_merge( F::intro( 'Shop', 'New in the shop', '' ), array( 'category' => $category, 'count' => $count ), F::buttons( 'See all products', '{shop}' ) ),
		'render'      => static function ( $d, $t ) use ( $products ) {
			return $t->section( $t->intro( $d ) . $products( $d, array() ) . $t->buttons( $d, true, '32px' ) );
		},
	),
	'shop-popular'    => array(
		'title'       => __( 'Products you recommend', 'mantrabrain-starter-sites' ),
		'category'    => 'shop',
		'description' => __( 'The bestsellers of WooCommerce, or the products marked as featured in Ambikly.', 'mantrabrain-starter-sites' ),
		'when'        => $has_shop,
		'needs'       => array( 'products', 'filled' ),
		'tone'        => 'soft',
		'fields'      => array_merge( F::intro( 'Shop', 'What customers love', '' ), array( 'count' => $count ) ),
		'render'      => static function ( $d, $t ) use ( $products ) {
			return $t->section( $t->intro( $d ) . $products( $d, array( 'orderBy' => 'popularity' ), array( 'featured' => true ) ) );
		},
	),
	'shop-sale'       => array(
		'title'       => __( 'On sale', 'mantrabrain-starter-sites' ),
		'category'    => 'shop',
		'description' => __( 'Products of your shop with a lower price.', 'mantrabrain-starter-sites' ),
		'when'        => $has_shop,
		'needs'       => array( 'products', 'filled' ),
		'fields'      => array_merge( F::intro( 'Sale', 'For a better price', '' ), array( 'count' => $count ) ),
		'render'      => static function ( $d, $t ) use ( $products ) {
			return $t->section( $t->intro( $d ) . $products( $d, array( 'woocommerceOnSale' => true ), array( 'onSale' => true ) ) );
		},
	),
	'shop-row'        => array(
		'title'       => __( 'Products to swipe through', 'mantrabrain-starter-sites' ),
		'category'    => 'shop',
		'description' => __( 'One row of products that moves sideways.', 'mantrabrain-starter-sites' ),
		'when'        => $has_ambikly,
		'needs'       => array( 'products', 'filled' ),
		'fields'      => array_merge( F::intro( 'Shop', 'Have a look around', '' ), array( 'category' => $category, 'count' => array( 'default' => '8' ) + $count ), F::buttons( 'See all products', '{shop}' ) ),
		'render'      => static function ( $d, $t ) use ( $products ) {
			return $t->section( $t->intro( $d ) . $products( $d, array(), array( 'columns' => 4, 'layout' => 'carousel' ) ) . $t->buttons( $d, true, '32px' ) );
		},
	),
	'shop-product'    => array(
		'title'       => __( 'One product, large', 'mantrabrain-starter-sites' ),
		'category'    => 'shop',
		'description' => __( 'A single product with its photo, price and the button for the cart.', 'mantrabrain-starter-sites' ),
		'when'        => $has_ambikly,
		'needs'       => array( 'products' ),
		'tone'        => 'soft',
		'fields'      => array_merge( F::intro( '', '', '' ), array( 'product' => array( 'type' => 'product', 'default' => 0 ), 'photoside' => array( 'type' => 'choice', 'choices' => array( 'left', 'right' ), 'default' => 'left' ) ) ),
		'render'      => static function ( $d, $t ) {
			// Where none was chosen it is the newest one at the time of the visit.
			$product = $d['product'] ? array( 'productId' => $d['product'] ) : array( 'productId' => Shop::newest(), 'className' => 'bk-newest' );

			return $t->section( $t->intro( $d ) . Blocks::block( 'ambikly/featured-product', $product + array( 'mediaPosition' => $d['photoside'] ) ) );
		},
	),
	'shop-categories' => array(
		'title'       => __( 'Product categories', 'mantrabrain-starter-sites' ),
		'category'    => 'shop',
		'description' => __( 'The categories of your shop with their photos.', 'mantrabrain-starter-sites' ),
		'when'        => $has_shop,
		'needs'       => array( 'products', 'filled' ),
		'fields'      => F::intro( 'Shop', 'Find it by category', '' ),
		'render'      => static function ( $d, $t ) {
			return $t->section( $t->intro( $d ) . ( 'ambikly' === Shop::active() ? Blocks::group( Blocks::block( 'ambikly/category-grid', array( 'count' => 8, 'columns' => 4 ) ) ) : Blocks::group( Blocks::block( 'woocommerce/product-categories', array( 'hasCount' => false, 'hasImage' => true, 'isHierarchical' => false ) ), array( 'className' => 'bk-cats' ) ) ) );
		},
	),
	'shop-search'     => array(
		'title'       => __( 'Search for products', 'mantrabrain-starter-sites' ),
		'category'    => 'shop',
		'description' => __( 'A large search field for the shop.', 'mantrabrain-starter-sites' ),
		'when'        => $has_ambikly,
		'needs'       => array( 'products' ),
		'tone'        => 'soft',
		'fields'      => F::intro( '', 'What are you looking for?', '' ),
		'render'      => static function ( $d, $t ) {
			return $t->section( $t->intro( $d, true ) . Blocks::group( Blocks::block( 'ambikly/product-search' ), array( 'layout' => array( 'type' => 'constrained', 'contentSize' => '620px' ) ) ) );
		},
	),
	'shop-all'        => array(
		'title'       => __( 'The whole shop', 'mantrabrain-starter-sites' ),
		'category'    => 'shop',
		'description' => __( 'All products of your Ambikly shop, with search, filters and pages.', 'mantrabrain-starter-sites' ),
		'when'        => $has_ambikly,
		'needs'       => array( 'products' ),
		'fields'      => F::intro( 'Shop', 'Our products', '' ),
		'render'      => static function ( $d, $t ) {
			return $t->section( $t->intro( $d ) . Blocks::block( 'ambikly/shop' ) );
		},
	),
	'shop-countdown'  => array(
		'title'       => __( 'Sale that ends', 'mantrabrain-starter-sites' ),
		'category'    => 'shop',
		'description' => __( 'A clock counts down to the end of the sale, above the reduced products.', 'mantrabrain-starter-sites' ),
		'when'        => $has_shop,
		'needs'       => array( 'products', 'filled' ),
		'tone'        => 'soft',
		'fields'      => array_merge( F::intro( 'Sale', 'Only for a few days', '' ), array( 'ends' => array( 'type' => 'day', 'default' => '' ), 'count' => $count ) ),
		'render'      => static function ( $d, $t ) use ( $products ) {
			$clock = '';

			if ( $d['ends'] ) {
				$clock = Blocks::group( Extra::markup( 'countdown', array( 'day' => gmdate( 'Y-m-d', strtotime( $d['ends'] . ' +1 day' ) ), 'note' => Extra::note( $d['ends'] ) ) ), array( 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => '32px' ) ), 'color' => array( 'text' => $t->ink( 'heading' ) ) ) ) );
			} elseif ( Library::is_marked() ) {
				$clock = $t->text( __( 'Choose the last day of the sale, and the clock stands here.', 'mantrabrain-starter-sites' ) );
			}

			return $t->section( $t->intro( $d ) . $clock . $products( $d, array( 'woocommerceOnSale' => true ), array( 'onSale' => true ) ) );
		},
	),
	'shop-recent'     => array(
		'title'       => __( 'Seen before', 'mantrabrain-starter-sites' ),
		'category'    => 'shop',
		'description' => __( 'What a visitor looked at last. It shows only when there is something. From Ambikly Pro.', 'mantrabrain-starter-sites' ),
		'when'        => static function () use ( $has_ambikly ) {
			return $has_ambikly() && shortcode_exists( 'ambikly_recently_viewed' );
		},
		'fields'      => array(),
		'render'      => static function ( $d, $t ) {
			$note = Library::is_marked() ? $t->text( __( 'The last products a visitor looked at stand here. Who has seen none does not see this section.', 'mantrabrain-starter-sites' ) ) : '';

			return $t->section( $note . Blocks::maybe( 'ambikly:recent' ) );
		},
	),
	'shop-offer'      => array(
		'title'       => __( 'Offer with a photo', 'mantrabrain-starter-sites' ),
		'category'    => 'shop',
		'description' => __( 'A banner that leads to the shop.', 'mantrabrain-starter-sites' ),
		'when'        => $has_shop,
		'needs'       => array( 'shop' ),
		'tone'        => 'soft',
		'fields'      => array_merge( $offer, array( 'photo' => F::photo( 'bowls' ) ) ),
		'render'      => static function ( $d, $t ) {
			return $t->section(
				Blocks::columns(
					array(
						array( $t->eyebrow( $d['eyebrow'] ) . $t->title( $d['title'] ) . $t->text( $d['text'], 'l' ) . $t->buttons( $d ), array( 'width' => '45%' ) ),
						array( Blocks::image( $d['photo'], '4/3', $t->radius() ), array( 'width' => '55%' ) ),
					),
					array( 'vertical' => 'center' )
				)
			);
		},
	),
);
