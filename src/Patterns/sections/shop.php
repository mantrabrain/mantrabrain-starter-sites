<?php
/**
 * Sections for shops. They show the products of the shop plugin that is active, WooCommerce or Ambikly, and add no shop
 * features of their own.
 *
 * @package Blocklify
 */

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

/** A list of products: the shortcode of WooCommerce, or the block of Ambikly. */
$products = static function ( $d, $woo, $ambikly = array() ) {
	$many    = isset( $d['count'] ) ? (int) $d['count'] : 4;
	$columns = $many % 4 ? 3 : 4;
	$group   = isset( $d['category'] ) ? (int) $d['category'] : 0;

	if ( 'ambikly' === Shop::active() ) {
		return Blocks::block( 'ambikly/product-grid', array_merge( array( 'columns' => $columns, 'perPage' => $many ), $group ? array( 'category' => $group ) : array(), $ambikly ) );
	}

	$term = $group ? get_term( $group, 'product_cat' ) : null;

	return Blocks::shortcode( '[products limit="' . $many . '" columns="' . $columns . '"' . ( $term instanceof WP_Term ? ' category="' . sanitize_title( $term->slug ) . '"' : '' ) . ' ' . $woo . ']' );
};

return array(
	'shop-new'        => array(
		'title'       => __( 'New products', 'blocklify-ai' ),
		'category'    => 'shop',
		'description' => __( 'The newest products of your shop, or of one category.', 'blocklify-ai' ),
		'when'        => $has_shop,
		'fields'      => array_merge( F::intro( 'Shop', 'New in the shop', '' ), array( 'category' => $category, 'count' => $count ), F::buttons( 'See all products', '{shop}' ) ),
		'render'      => static function ( $d, $t ) use ( $products ) {
			return $t->section( $t->intro( $d ) . $products( $d, 'orderby="date" order="DESC"' ) . $t->buttons( $d, true, '32px' ) );
		},
	),
	'shop-popular'    => array(
		'title'       => __( 'Products you recommend', 'blocklify-ai' ),
		'category'    => 'shop',
		'description' => __( 'The bestsellers of WooCommerce, or the products marked as featured in Ambikly.', 'blocklify-ai' ),
		'when'        => $has_shop,
		'tone'        => 'soft',
		'fields'      => array_merge( F::intro( 'Shop', 'What customers love', '' ), array( 'count' => $count ) ),
		'render'      => static function ( $d, $t ) use ( $products ) {
			return $t->section( $t->intro( $d ) . $products( $d, 'best_selling="true"', array( 'featured' => true ) ) );
		},
	),
	'shop-sale'       => array(
		'title'       => __( 'On sale', 'blocklify-ai' ),
		'category'    => 'shop',
		'description' => __( 'Products of your shop with a lower price.', 'blocklify-ai' ),
		'when'        => $has_shop,
		'fields'      => array_merge( F::intro( 'Sale', 'For a better price', '' ), array( 'count' => $count ) ),
		'render'      => static function ( $d, $t ) use ( $products ) {
			return $t->section( $t->intro( $d ) . $products( $d, 'on_sale="true"', array( 'onSale' => true ) ) );
		},
	),
	'shop-row'        => array(
		'title'       => __( 'Products to swipe through', 'blocklify-ai' ),
		'category'    => 'shop',
		'description' => __( 'One row of products that moves sideways.', 'blocklify-ai' ),
		'when'        => $has_ambikly,
		'fields'      => array_merge( F::intro( 'Shop', 'Have a look around', '' ), array( 'category' => $category, 'count' => array( 'default' => '8' ) + $count ), F::buttons( 'See all products', '{shop}' ) ),
		'render'      => static function ( $d, $t ) use ( $products ) {
			return $t->section( $t->intro( $d ) . $products( $d, '', array( 'columns' => 4, 'layout' => 'carousel' ) ) . $t->buttons( $d, true, '32px' ) );
		},
	),
	'shop-product'    => array(
		'title'       => __( 'One product, large', 'blocklify-ai' ),
		'category'    => 'shop',
		'description' => __( 'A single product with its photo, price and the button for the cart.', 'blocklify-ai' ),
		'when'        => $has_ambikly,
		'tone'        => 'soft',
		'fields'      => array_merge( F::intro( '', '', '' ), array( 'product' => array( 'type' => 'product', 'default' => 0 ), 'photoside' => array( 'type' => 'choice', 'choices' => array( 'left', 'right' ), 'default' => 'left' ) ) ),
		'render'      => static function ( $d, $t ) {
			$id = $d['product'] ? $d['product'] : Shop::newest();

			if ( ! $id ) {
				return Library::is_marked() ? $t->section( $t->text( __( 'Your shop has no products yet. Add the first one under Shop.', 'blocklify-ai' ), 'l', true ) ) : '';
			}

			return $t->section( $t->intro( $d ) . Blocks::block( 'ambikly/featured-product', array( 'productId' => $id, 'mediaPosition' => $d['photoside'] ) ) );
		},
	),
	'shop-categories' => array(
		'title'       => __( 'Product categories', 'blocklify-ai' ),
		'category'    => 'shop',
		'description' => __( 'The categories of your shop with their photos.', 'blocklify-ai' ),
		'when'        => $has_shop,
		'fields'      => F::intro( 'Shop', 'Find it by category', '' ),
		'render'      => static function ( $d, $t ) {
			return $t->section( $t->intro( $d ) . ( 'ambikly' === Shop::active() ? Blocks::block( 'ambikly/category-grid', array( 'count' => 8, 'columns' => 4 ) ) : Blocks::shortcode( '[product_categories number="4" columns="4" parent="0"]' ) ) );
		},
	),
	'shop-search'     => array(
		'title'       => __( 'Search for products', 'blocklify-ai' ),
		'category'    => 'shop',
		'description' => __( 'A large search field for the shop.', 'blocklify-ai' ),
		'when'        => $has_ambikly,
		'tone'        => 'soft',
		'fields'      => F::intro( '', 'What are you looking for?', '' ),
		'render'      => static function ( $d, $t ) {
			return $t->section( $t->intro( $d, true ) . Blocks::group( Blocks::block( 'ambikly/product-search' ), array( 'layout' => array( 'type' => 'constrained', 'contentSize' => '620px' ) ) ) );
		},
	),
	'shop-all'        => array(
		'title'       => __( 'The whole shop', 'blocklify-ai' ),
		'category'    => 'shop',
		'description' => __( 'All products of your Ambikly shop, with search, filters and pages.', 'blocklify-ai' ),
		'when'        => $has_ambikly,
		'fields'      => F::intro( 'Shop', 'Our products', '' ),
		'render'      => static function ( $d, $t ) {
			return $t->section( $t->intro( $d ) . Blocks::shortcode( '[ambikly_shop]' ) );
		},
	),
	'shop-countdown'  => array(
		'title'       => __( 'Sale that ends', 'blocklify-ai' ),
		'category'    => 'shop',
		'description' => __( 'A clock counts down to the end of the sale, above the reduced products. From Ambikly Pro.', 'blocklify-ai' ),
		'when'        => static function () use ( $has_ambikly ) {
			return $has_ambikly() && shortcode_exists( 'ambikly_flash_sale' );
		},
		'tone'        => 'soft',
		'fields'      => array_merge( F::intro( 'Sale', 'Only for a few days', '' ), array( 'ends' => array( 'type' => 'day', 'default' => '' ), 'count' => $count ) ),
		'render'      => static function ( $d, $t ) use ( $products ) {
			$clock = '';

			if ( $d['ends'] ) {
				$clock = Blocks::shortcode( '[ambikly_flash_sale ends="' . $d['ends'] . ' 23:59:59"]' );
			} elseif ( Library::is_marked() ) {
				$clock = $t->text( __( 'Choose the last day of the sale, and the clock stands here.', 'blocklify-ai' ) );
			}

			return $t->section( $t->intro( $d ) . $clock . $products( $d, '', array( 'onSale' => true ) ) );
		},
	),
	'shop-recent'     => array(
		'title'       => __( 'Seen before', 'blocklify-ai' ),
		'category'    => 'shop',
		'description' => __( 'What a visitor looked at last. It shows only when there is something. From Ambikly Pro.', 'blocklify-ai' ),
		'when'        => static function () use ( $has_ambikly ) {
			return $has_ambikly() && shortcode_exists( 'ambikly_recently_viewed' );
		},
		'fields'      => array(),
		'render'      => static function ( $d, $t ) {
			$note = Library::is_marked() ? $t->text( __( 'The last products a visitor looked at stand here. Who has seen none does not see this section.', 'blocklify-ai' ) ) : '';

			return $t->section( $note . Blocks::maybe( '[ambikly_recently_viewed]' ) );
		},
	),
	'shop-offer'      => array(
		'title'       => __( 'Offer with a photo', 'blocklify-ai' ),
		'category'    => 'shop',
		'description' => __( 'A banner that leads to the shop.', 'blocklify-ai' ),
		'when'        => $has_shop,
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
