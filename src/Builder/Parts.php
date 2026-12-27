<?php
/**
 * Which header and which footer stand where.
 *
 * A website has one header and one footer for all its pages. Beside them there can be versions with a name. Each page, and
 * each area of the site such as the shop or the articles, takes the standard one, a version, or none at all.
 *
 * @package Blocklify
 */

namespace Blocklify\Builder;

use Blocklify\Core\Text;
use Blocklify\Partners\Courses;
use Blocklify\Partners\Partners;
use Blocklify\Partners\Trips;
use Blocklify\Shop\Shop;

defined( 'ABSPATH' ) || exit;

/**
 * Parts class.
 */
final class Parts {

	const NONE = 'none';

	/**
	 * Areas of the site beside the pages of the website, as far as this site has them.
	 *
	 * @return string[]
	 */
	public static function areas() {
		return array_filter(
			array(
				'posts'    => __( 'Articles', 'mantrabrain-starter-sites' ),
				'archives' => __( 'Blog, categories and search', 'mantrabrain-starter-sites' ),
				'shop'     => Shop::active() ? __( 'Shop and products', 'mantrabrain-starter-sites' ) : '',
				'checkout' => Shop::active() ? __( 'Cart, checkout and account', 'mantrabrain-starter-sites' ) : '',
				'trips'    => Partners::active( 'trips' ) ? __( 'Trips and booking', 'mantrabrain-starter-sites' ) : '',
				'courses'  => Partners::active( 'courses' ) ? __( 'Courses and lessons', 'mantrabrain-starter-sites' ) : '',
				'entries'  => __( 'Entries of your lists', 'mantrabrain-starter-sites' ),
				'pages'    => __( 'Other pages of WordPress', 'mantrabrain-starter-sites' ),
				'lost'     => __( 'Page not found', 'mantrabrain-starter-sites' ),
			)
		);
	}

	/**
	 * Versions with a name.
	 *
	 * @param mixed   $input
	 * @param array[] $stored
	 * @return array[]
	 */
	public static function clean( $input, $stored = array() ) {
		$parts  = array();
		$before = array_column( is_array( $stored ) ? $stored : array(), null, 'key' );

		foreach ( array_slice( is_array( $input ) ? array_values( $input ) : array(), 0, 20 ) as $row ) {
			$key   = is_array( $row ) && isset( $row['key'] ) && is_string( $row['key'] ) ? substr( preg_replace( '/[^a-z0-9]/', '', $row['key'] ), 0, 20 ) : '';
			$which = is_array( $row ) && isset( $row['id'] ) && is_string( $row['id'] ) ? $row['id'] : '';

			if ( '' === $key || self::NONE === $key || isset( $parts[ $key ] ) || ! isset( Frame::PARTS[ $which ] ) ) {
				continue;
			}

			$name          = isset( $row['name'] ) && is_scalar( $row['name'] ) ? mb_substr( Text::line( (string) $row['name'] ), 0, 60 ) : '';
			$parts[ $key ] = array(
				'key'  => $key,
				'name' => '' === $name ? __( 'Version', 'mantrabrain-starter-sites' ) : $name,
			) + Frame::clean( $which, $row, isset( $before[ $key ] ) ? $before[ $key ] : null );
		}

		return array_values( $parts );
	}

	/**
	 * What a page or an area takes: nothing written for the standard, none, or the key of a version.
	 *
	 * @param mixed   $input
	 * @param array[] $parts
	 * @return string[] header, footer.
	 */
	public static function choice( $input, $parts ) {
		$choice = array();

		foreach ( array_keys( Frame::PARTS ) as $which ) {
			$value            = is_array( $input ) && isset( $input[ $which ] ) && is_string( $input[ $which ] ) ? $input[ $which ] : '';
			$choice[ $which ] = self::NONE === $value || wp_list_filter( $parts, array( 'key' => $value, 'id' => $which ) ) ? $value : '';
		}

		return $choice;
	}

	/**
	 * @param mixed   $input
	 * @param array[] $parts
	 * @return array[] Area => choice, only where something differs.
	 */
	public static function rules( $input, $parts ) {
		$rules = array();

		// Those of a plugin that is off stay for the day it comes back.
		foreach ( array( 'posts', 'archives', 'shop', 'checkout', 'trips', 'courses', 'entries', 'pages', 'lost' ) as $area ) {
			$choice = self::choice( is_array( $input ) && isset( $input[ $area ] ) ? $input[ $area ] : null, $parts );
			if ( array_filter( $choice ) ) {
				$rules[ $area ] = $choice;
			}
		}

		return $rules;
	}

	/**
	 * The header or footer for one place.
	 *
	 * @param array  $site
	 * @param string $which header or footer.
	 * @param string $page  ID of a page of the website, or nothing.
	 * @param string $area
	 * @return array|null Nothing when none should stand there.
	 */
	public static function of( $site, $which, $page, $area = '' ) {
		$key = self::key( $site, $which, $page, $area );

		if ( self::NONE === $key ) {
			return null;
		}

		$part = $key ? current( wp_list_filter( $site['parts'], array( 'key' => $key ) ) ) : false;

		return $part ? $part : $site[ $which ];
	}

	/**
	 * @param array  $site
	 * @param string $which
	 * @param string $page
	 * @param string $area
	 * @return string Key of a version, none, or nothing for the standard.
	 */
	public static function key( $site, $which, $page, $area = '' ) {
		$row = $page ? current( wp_list_filter( $site['pages'], array( 'id' => $page ) ) ) : false;
		$key = $row && ! empty( $row[ $which ] ) ? $row[ $which ] : '';

		return '' === $key && $area && ! empty( $site['areas'][ $area ][ $which ] ) ? $site['areas'][ $area ][ $which ] : $key;
	}

	/**
	 * Area of the present request.
	 *
	 * @return string
	 */
	public static function area() {
		$here = is_page() ? get_queried_object_id() : 0;
		$at   = static function ( $names ) use ( $here ) {
			foreach ( $here ? $names : array() as $name ) {
				$url = Sites::ambikly_page( $name );
				if ( $url && get_permalink( $here ) === $url ) {
					return true;
				}
			}

			return false;
		};

		if ( is_404() ) {
			$area = 'lost';
		} elseif ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) || $at( array( 'cart', 'checkout', 'account', 'thank_you' ) ) ) {
			$area = 'checkout';
		} elseif ( Shop::active() && ( Shop::is_product() || function_exists( 'is_woocommerce' ) && is_woocommerce() || $at( array( 'shop' ) ) ) ) {
			$area = 'shop';
		} elseif ( Partners::active( 'trips' ) && Trips::is_page() ) {
			$area = 'trips';
		} elseif ( Partners::active( 'courses' ) && Courses::is_page() ) {
			$area = 'courses';
		} elseif ( is_singular( 'post' ) ) {
			$area = 'posts';
		} elseif ( is_page() ) {
			$area = 'pages';
		} elseif ( is_singular() ) {
			$area = 'entries';
		} else {
			$area = 'archives';
		}

		/**
		 * Filters the area that decides about header and footer.
		 *
		 * @param string $area
		 */
		return (string) apply_filters( 'blocklify_ai_area', $area );
	}
}
