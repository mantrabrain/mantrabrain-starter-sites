<?php
/**
 * The MantraBrain themes. Data only: every other part of the plugin reads the registry.
 *
 * "folder" is the folder of the theme on the demo server. "needs" are the plugins without which the products,
 * courses, tours or forms of a site cannot be imported, for sites whose own file does not name them.
 *
 * "on_org" is false for themes that are not on WordPress.org: their sites are only shown when the theme is installed.
 *
 * "title_actions" are the actions with which the theme prints a title or breadcrumbs above the content: hook => function.
 * "title_selector" is for themes that do it without an action of its own.
 * They are left out on pages in the whole width, which have a title of their own.
 *
 * @package Blocklify
 */

defined( 'ABSPATH' ) || exit;

$known = array(
	'woocommerce'    => array( 'name' => 'WooCommerce', 'slug' => 'woocommerce/woocommerce.php' ),
	'ambikly'        => array( 'name' => 'Ambikly', 'slug' => 'ambikly/ambikly.php' ),
	'sikshya'        => array( 'name' => 'Sikshya LMS', 'slug' => 'sikshya/sikshya.php' ),
	'yatra'          => array( 'name' => 'Yatra', 'slug' => 'yatra/yatra.php' ),
	'contact-form-7' => array( 'name' => 'Contact Form 7', 'slug' => 'contact-form-7/wp-contact-form-7.php' ),
);

$plugins = static function ( $slugs ) use ( $known ) {
	return array_intersect_key( $known, array_flip( $slugs ) );
};

return array(
	'agency-ecommerce'  => array(
		'name'     => 'Agency Ecommerce',
		'folder'   => 'agency-ecommerce',
		'homepage' => 'https://mantrabrain.com/downloads/agency-ecommerce-wordpress-woocommerce-theme/',
		'type'     => 'store',
		'companions'    => array( 'agency-ecommerce-addons' ),
		'title_actions' => array( 'agency_ecommerce_main_content' => 'agency_ecommerce_breadcrumb' ),
		'needs'    => array(
			'agency-ecommerce-free' => $plugins( array( 'woocommerce' ) ),
			'agency-ecommerce-pro'  => $plugins( array( 'woocommerce' ) ),
		),
	),
	'magazinenp'        => array(
		'name'     => 'MagazineNP',
		'folder'   => 'magazinenp',
		'homepage' => 'https://mantrabrain.com/downloads/magazinenp-wordpress-theme/',
		'type'     => 'magazine',
		'needs'    => array(
			'magazinenp-gutentor-1' => $plugins( array( 'contact-form-7' ) ),
			'magazinenp-gutentor-2' => $plugins( array( 'contact-form-7' ) ),
		),
	),
	'pragyan'           => array(
		'name'     => 'Pragyan',
		'folder'   => 'pragyan',
		'homepage' => 'https://mantrabrain.com/downloads/pragyan-wordpress-theme/',
		'title_selector' => '.pragyan-page-header',
		'type'     => 'education',
		'needs'    => array(
			'pragyan-free' => $plugins( array( 'sikshya' ) ),
			'pragyan-pro'  => $plugins( array( 'sikshya' ) ),
		),
	),
	'resa'              => array(
		'name'     => 'Resa',
		'folder'   => 'resa',
		'homepage' => 'https://wpyatra.com/best-wordpress-travel-theme/',
		'type'     => 'travel',
		'needs'    => array( 'resa-free' => $plugins( array( 'yatra' ) ) ),
	),
	'mantranews'        => array(
		'name'     => 'Mantranews',
		'folder'   => 'mantranews',
		'homepage' => 'https://mantrabrain.com/downloads/mantranews-wordpress-news-theme/',
		'on_org'   => false,
		'type'     => 'magazine',
	),
	'mantranews-pro'    => array(
		'name'     => 'Mantranews Pro',
		'folder'   => 'mantranews',
		'homepage' => 'https://mantrabrain.com/downloads/mantranews-wordpress-news-theme/',
		'on_org'   => false,
		'type'     => 'magazine',
		'parent'   => 'mantranews',
	),
	'november-zero'     => array(
		'name'     => 'November Zero',
		'folder'   => 'november-zero',
		'homepage' => 'https://mantrabrain.com/downloads/november-zero/',
		'on_org'   => false,
		'type'     => 'business',
		'needs'    => array(
			'november-zero-free' => $plugins( array( 'contact-form-7' ) ),
			'november-zero-pro'  => $plugins( array( 'contact-form-7' ) ),
		),
	),
	'november-zero-pro' => array(
		'name'     => 'November Zero Pro',
		'folder'   => 'november-zero',
		'homepage' => 'https://mantrabrain.com/downloads/november-zero/',
		'on_org'   => false,
		'type'     => 'business',
		'parent'   => 'november-zero',
	),
);
