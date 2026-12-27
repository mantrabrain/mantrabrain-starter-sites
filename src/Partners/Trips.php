<?php
/**
 * Trips of Yatra.
 *
 * @package Blocklify
 */

namespace Blocklify\Partners;

defined( 'ABSPATH' ) || exit;

/**
 * Trips class.
 */
final class Trips {

	const NAME = 'Yatra';
	const SLUG = 'yatra';

	/**
	 * Yatra since version 3, which brought its blocks.
	 *
	 * @return bool
	 */
	public static function active() {
		return defined( 'YATRA_VERSION' ) && version_compare( YATRA_VERSION, '3.0', '>=' ) && function_exists( 'yatra_get_trip_listing_url' );
	}

	/**
	 * @return string
	 */
	public static function url() {
		return (string) yatra_get_trip_listing_url();
	}

	/**
	 * @return string
	 */
	public static function account() {
		return Partners::ask(
			static function () {
				$base = sanitize_title( \Yatra\Services\SettingsService::getAccountBase() );

				return get_option( 'permalink_structure' ) ? home_url( user_trailingslashit( '/' . $base ) ) : add_query_arg( 'yatra_page', $base, home_url( '/' ) );
			},
			''
		);
	}

	/**
	 * Pages with an address of their own that a shop may have too.
	 *
	 * @return string[]
	 */
	public static function places() {
		return array( self::account() );
	}

	/**
	 * @return bool
	 */
	public static function is_page() {
		return Partners::ask(
			static function () {
				return \Yatra\Core\Routing\PageContext::instance()->hasTemplate();
			},
			false
		);
	}

	/**
	 * @return array total, items, choices, links.
	 */
	public static function for_screen() {
		$link  = admin_url( 'admin.php?page=yatra&subpage=' );
		$found = self::newest( 50 );
		$items = array();

		foreach ( $found['trips'] as $trip ) {
			$items[] = Partners::ask(
				static function () use ( $trip, $link ) {
					return array(
						'id'    => (int) $trip->id,
						'name'  => html_entity_decode( (string) $trip->title, ENT_QUOTES, 'UTF-8' ),
						'price' => self::price( $trip ),
						'image' => self::image( $trip ),
						'edit'  => $link . 'trips&action=edit&id=' . (int) $trip->id,
					);
				},
				null
			);
		}

		return array(
			'settings' => $link . 'settings',
			'total'    => $found['total'],
			'items'    => array_values( array_filter( $items ) ),
			'choices'  => array(
				'destination' => self::groups( 'Destination' ),
				'activity'    => self::groups( 'Activity' ),
				'group'       => self::groups( 'TripCategory' ),
			),
			'links'    => array(
				array( 'title' => __( 'New trip', 'mantrabrain-starter-sites' ), 'url' => $link . 'trips&action=create' ),
				array( 'title' => __( 'All trips', 'mantrabrain-starter-sites' ), 'url' => $link . 'trips' ),
				array( 'title' => __( 'Bookings', 'mantrabrain-starter-sites' ), 'url' => $link . 'bookings' ),
				array( 'title' => __( 'Currency and payment', 'mantrabrain-starter-sites' ), 'url' => admin_url( 'admin.php?page=yatra-setup' ) ),
			),
		);
	}

	/**
	 * The newest published trips.
	 *
	 * @param int $many
	 * @return array total, trips.
	 */
	public static function newest( $many ) {
		return Partners::ask(
			static function () use ( $many ) {
				$found = \Yatra\Services\BlockDataService::getTripListingForShortcode( array( 'per_page' => $many, 'order' => 'desc' ) );

				return array( 'total' => (int) $found['total_found'], 'trips' => (array) $found['trips'] );
			},
			array( 'total' => 0, 'trips' => array() )
		);
	}

	/**
	 * The newest one.
	 *
	 * @return int
	 */
	public static function first() {
		$found = self::newest( 1 )['trips'];

		return $found ? (int) $found[0]->id : 0;
	}

	/**
	 * Destinations, activities or categories.
	 *
	 * @param string $name Of the repository.
	 * @return array[] id, name.
	 */
	public static function groups( $name ) {
		return Partners::ask(
			static function () use ( $name ) {
				$class = 'Yatra\Repositories\\' . $name . 'Repository';
				$list  = array();

				foreach ( ( new $class() )->getPublished( array( 'limit' => 200 ) ) as $row ) {
					$list[] = array( 'id' => (int) $row->id, 'name' => html_entity_decode( (string) $row->name, ENT_QUOTES, 'UTF-8' ) );
				}

				return $list;
			},
			array()
		);
	}

	/**
	 * @param object $trip
	 * @return string
	 */
	private static function price( $trip ) {
		$price = 0;

		foreach ( array( 'sale_price', 'discounted_price', 'original_price' ) as $name ) {
			if ( ! $price && isset( $trip->$name ) && is_numeric( $trip->$name ) ) {
				$price = (float) $trip->$name;
			}
		}

		return $price ? html_entity_decode( wp_strip_all_tags( (string) yatra_format_price( $price ) ), ENT_QUOTES, 'UTF-8' ) : '';
	}

	/**
	 * @param object $trip
	 * @return string
	 */
	private static function image( $trip ) {
		$image = isset( $trip->featured_image ) ? $trip->featured_image : '';

		return is_numeric( $image ) ? (string) wp_get_attachment_image_url( (int) $image, 'thumbnail' ) : ( is_string( $image ) ? esc_url_raw( $image ) : '' );
	}
}
