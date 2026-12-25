<?php
/**
 * Sections for shops. They show the products of the shop plugin that is active and add no shop features of their own.
 *
 * @package Blocklify
 */

use Blocklify\Patterns\Blocks;
use Blocklify\Patterns\Fields as F;

defined( 'ABSPATH' ) || exit;

$has_woo     = static function () {
	return class_exists( 'WooCommerce' );
};
$has_ambikly = static function () {
	return ! class_exists( 'WooCommerce' ) && shortcode_exists( 'ambikly_shop' );
};
$has_shop    = static function () use ( $has_woo, $has_ambikly ) {
	return $has_woo() || $has_ambikly();
};
$offer       = array_merge( F::intro( 'New', 'A new season on the shelves', 'Fresh pieces for the table and the home.' ), F::buttons( 'Go to the shop', '{shop}' ) );

return array(
	'shop-new'        => array(
		'title'       => __( 'New products', 'blocklify-ai' ),
		'category'    => 'shop',
		'description' => __( 'The newest products of your WooCommerce shop.', 'blocklify-ai' ),
		'when'        => $has_woo,
		'fields'      => array_merge( F::intro( 'Shop', 'New in the shop', '' ), F::buttons( 'See all products', '{shop}' ) ),
		'render'      => static function ( $d, $t ) {
			return $t->section( $t->intro( $d ) . Blocks::shortcode( '[products limit="4" columns="4" orderby="date" order="DESC"]' ) . $t->buttons( $d, true, '24px' ) );
		},
	),
	'shop-popular'    => array(
		'title'       => __( 'Bestsellers', 'blocklify-ai' ),
		'category'    => 'shop',
		'description' => __( 'What customers buy most in your WooCommerce shop.', 'blocklify-ai' ),
		'when'        => $has_woo,
		'tone'        => 'soft',
		'fields'      => F::intro( 'Shop', 'What customers love', '' ),
		'render'      => static function ( $d, $t ) {
			return $t->section( $t->intro( $d ) . Blocks::shortcode( '[products limit="4" columns="4" best_selling="true"]' ) );
		},
	),
	'shop-sale'       => array(
		'title'       => __( 'On sale', 'blocklify-ai' ),
		'category'    => 'shop',
		'description' => __( 'Products of your WooCommerce shop with a lower price.', 'blocklify-ai' ),
		'when'        => $has_woo,
		'fields'      => F::intro( 'Sale', 'For a better price', '' ),
		'render'      => static function ( $d, $t ) {
			return $t->section( $t->intro( $d ) . Blocks::shortcode( '[products limit="4" columns="4" on_sale="true"]' ) );
		},
	),
	'shop-categories' => array(
		'title'       => __( 'Product categories', 'blocklify-ai' ),
		'category'    => 'shop',
		'description' => __( 'The categories of your WooCommerce shop with their photos.', 'blocklify-ai' ),
		'when'        => $has_woo,
		'fields'      => F::intro( 'Shop', 'Find it by category', '' ),
		'render'      => static function ( $d, $t ) {
			return $t->section( $t->intro( $d ) . Blocks::shortcode( '[product_categories number="4" columns="4" parent="0"]' ) );
		},
	),
	'shop-all'        => array(
		'title'       => __( 'Your products', 'blocklify-ai' ),
		'category'    => 'shop',
		'description' => __( 'The product list of your Ambikly shop.', 'blocklify-ai' ),
		'when'        => $has_ambikly,
		'fields'      => F::intro( 'Shop', 'Our products', '' ),
		'render'      => static function ( $d, $t ) {
			return $t->section( $t->intro( $d ) . Blocks::shortcode( '[ambikly_shop]' ) );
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
