<?php
/**
 * What an entry is, in the words of schema.org, for search engines.
 *
 * Only the ready-made kinds are described, only with what the owner filled in, and only when everything a type needs is
 * there. Half a description does more harm than none. Samples are never described.
 *
 * @package Blocklify
 */

namespace Blocklify\Lists;

defined( 'ABSPATH' ) || exit;

/**
 * Schema class.
 */
final class Schema {

	/**
	 * @param array    $item
	 * @param array    $list
	 * @param \WP_Post $post
	 * @return array Empty when there is nothing sound to say.
	 */
	public static function of( $item, $list, $post ) {
		$method = array( __CLASS__, 'is_' . $list['kind'] );

		if ( ! $item || $item['sample'] || ! method_exists( __CLASS__, $method[1] ) ) {
			return array();
		}

		// The owner may have changed the fields of the kind.
		$get  = static function ( $key ) use ( $item ) {
			return isset( $item['values'][ $key ] ) ? $item['values'][ $key ] : '';
		};
		$data = self::{$method[1]}( $get, $list, $item );

		if ( $data ) {
			$text  = trim( wp_strip_all_tags( strip_shortcodes( excerpt_remove_blocks( $post->post_content ) ) ) );
			$photo = $item['photo'] ? wp_get_attachment_image_url( $item['photo'], 'full' ) : '';
			$data  = array( '@context' => 'https://schema.org' ) + $data + array( 'url' => $item['url'] ) + array_filter( array( 'description' => $text, 'image' => $photo ) );

			if ( ( 'JobPosting' === $data['@type'] || 'Course' === $data['@type'] ) && '' === $text || 'Recipe' === $data['@type'] && ! $photo ) {
				$data = array();
			}
			if ( $data && 'JobPosting' === $data['@type'] ) {
				$data['datePosted'] = get_the_date( 'Y-m-d', $post );
				unset( $data['image'] );
			}
		}

		/**
		 * Filters the description of an entry for search engines. An empty array leaves it out.
		 *
		 * @param array    $data
		 * @param \WP_Post $post
		 * @param array    $list
		 */
		return (array) apply_filters( 'blocklify_ai_list_schema', $data, $post, $list );
	}

	/**
	 * Position of a choice among those the kind came with, whatever its name is now.
	 *
	 * @param array  $list
	 * @param string $key
	 * @param string $value
	 * @return int
	 */
	private static function position( $list, $key, $value ) {
		$at = isset( $list['fields'][ $key ]['choices'] ) ? array_search( $value, $list['fields'][ $key ]['choices'], true ) : false;

		return false === $at ? -1 : $at;
	}

	private static function is_property( $get, $list, $item ) {
		return array( '@type' => 'RealEstateListing', 'name' => $item['title'], 'datePosted' => get_the_date( 'Y-m-d', $item['id'] ) );
	}

	private static function is_job( $get, $list, $item ) {
		// Search engines ask for the country, and an address cannot be guessed.
		if ( ! $get( 'company' ) || ! $get( 'place' ) || ! $list['country'] || Page::over( $item, $list ) ) {
			return array();
		}

		$types = array( 'FULL_TIME', 'PART_TIME', 'TEMPORARY', 'INTERN' );
		$at    = self::position( $list, 'work', $get( 'work' ) );
		$data  = array(
			'@type'              => 'JobPosting',
			'title'              => $item['title'],
			'hiringOrganization' => array( '@type' => 'Organization', 'name' => $get( 'company' ) ),
			'jobLocation'        => array( '@type' => 'Place', 'address' => array( '@type' => 'PostalAddress', 'addressLocality' => $get( 'place' ), 'addressCountry' => $list['country'] ) ),
		);

		if ( $get( 'until' ) ) {
			$data['validThrough'] = $get( 'until' );
		}
		if ( isset( $types[ $at ] ) && 4 === count( $list['fields']['work']['choices'] ) ) {
			$data['employmentType'] = $types[ $at ];
		}

		return $data;
	}

	private static function is_event( $get, $list, $item ) {
		if ( ! $get( 'date' ) || ! $get( 'place' ) ) {
			return array();
		}

		$data = array(
			'@type'     => 'Event',
			'name'      => $item['title'],
			'startDate' => $get( 'date' ),
			'location'  => array( '@type' => 'Place', 'name' => $get( 'place' ), 'address' => $get( 'place' ) ),
		);

		if ( preg_match( '/^(\d{1,2}):(\d{2})\b/', $get( 'time' ), $m ) && $m[1] < 24 && $m[2] < 60 && ! preg_match( '/pm/i', $get( 'time' ) ) ) {
			$data['startDate'] = wp_date( 'c', ( new \DateTimeImmutable( $get( 'date' ) . sprintf( ' %02d:%02d', $m[1], $m[2] ), wp_timezone() ) )->getTimestamp() );
		}
		if ( $get( 'ends' ) ) {
			$data['endDate'] = $get( 'ends' );
		}
		if ( $get( 'tickets' ) && '' !== $get( 'price' ) ) {
			$data['offers'] = array( '@type' => 'Offer', 'url' => $get( 'tickets' ), 'price' => $get( 'price' ), 'priceCurrency' => $list['currency'] );
		}

		return $data;
	}

	private static function is_place( $get, $list, $item ) {
		return $get( 'address' ) ? array( '@type' => 'LocalBusiness', 'name' => $item['title'], 'address' => $get( 'address' ) ) + array_filter( array( 'telephone' => $get( 'phone' ), 'sameAs' => $get( 'website' ) ) ) : array();
	}

	private static function is_car( $get, $list, $item ) {
		return '' !== $get( 'price' ) && $get( 'make' ) ? array_filter(
			array(
				'@type'            => 'Car',
				'name'             => $item['title'],
				'brand'            => array( '@type' => 'Brand', 'name' => $get( 'make' ) ),
				'vehicleModelDate' => $get( 'year' ),
				'fuelType'         => $get( 'fuel' ),
				'offers'           => array( '@type' => 'Offer', 'price' => $get( 'price' ), 'priceCurrency' => $list['currency'], 'url' => $item['url'] ),
			)
		) : array();
	}

	private static function is_course( $get, $list, $item ) {
		return array( '@type' => 'Course', 'name' => $item['title'], 'provider' => array( '@type' => 'Organization', 'name' => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), 'url' => home_url( '/' ) ) );
	}

	private static function is_recipe( $get, $list, $item ) {
		if ( ! $get( 'ingredients' ) || ! $get( 'steps' ) ) {
			return array();
		}

		return array(
			'@type'              => 'Recipe',
			'name'               => $item['title'],
			'recipeIngredient'   => Page::lines( $get( 'ingredients' ) ),
			'recipeInstructions' => array_map(
				static function ( $step ) {
					return array( '@type' => 'HowToStep', 'text' => $step );
				},
				Page::lines( $get( 'steps' ) )
			),
		) + array_filter( array( 'totalTime' => $get( 'minutes' ) ? 'PT' . (int) $get( 'minutes' ) . 'M' : '', 'recipeYield' => $get( 'serves' ), 'recipeCategory' => $item['group'] ) );
	}
}
