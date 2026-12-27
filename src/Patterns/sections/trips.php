<?php
/**
 * Sections for tours. They show the trips of Yatra; dates, prices and bookings stay there.
 *
 * @package Mantrio
 */

use Mantrio\Design\Section;
use Mantrio\Partners\Partners;
use Mantrio\Partners\Trips;
use Mantrio\Patterns\Blocks;
use Mantrio\Patterns\Fields as F;

defined( 'ABSPATH' ) || exit;

$has   = static function () {
	return Partners::active( 'trips' );
};
$pick  = static function ( $from ) {
	return array( 'type' => 'pick', 'from' => 'trips.' . $from, 'default' => 0 );
};
$count = static function ( $many ) {
	return array( 'type' => 'choice', 'choices' => array( '3', '4', '6', '8', '9', '12' ), 'default' => $many );
};

/** Four in a row for 4, 8 and 12, otherwise three. */
$grid = static function ( $block, $d, $attrs = array() ) {
	$many = isset( $d['count'] ) ? (int) $d['count'] : 6;

	return Blocks::block( $block, array_merge( array( 'per_page' => $many, 'columns' => $many % 4 ? 3 : 4, 'show_pagination' => false, 'title' => '' ), $attrs ) );
};

$groups = static function ( $block, $title, $description, $intro, $tone = '' ) use ( $has, $count, $grid ) {
	return array(
		'title'       => $title,
		'category'    => 'trips',
		'description' => $description,
		'when'        => $has,
		'needs'       => array( 'trips', 'filled' ),
		'tone'        => $tone ? $tone : 'light',
		'fields'      => array_merge( $intro, array( 'count' => $count( '6' ) ) ),
		'render'      => static function ( $d, $t ) use ( $block, $grid ) {
			return $t->section( $t->intro( $d ) . $grid( $block, $d, array( 'hide_empty' => true, 'show_description' => false ) ) );
		},
	);
};

return array(
	'trips-opening'      => array(
		'title'       => __( 'Search for trips on a photo', 'mantrabrain-starter-sites' ),
		'category'    => 'trips',
		'description' => __( 'A large photo with the title and the search of Yatra: where, what, when.', 'mantrabrain-starter-sites' ),
		'when'        => $has,
		'needs'       => array( 'trips' ),
		'tone'        => 'dark',
		'cover'       => true,
		'fields'      => array_merge( F::intro( '', 'Where would you like to wake up?', 'Small groups, local guides and dates you can book right now.' ), array( 'photo' => F::photo( 'ridge' ) ) ),
		'render'      => static function ( $d, $t ) {
			$words = $t->eyebrow( $d['eyebrow'], true ) . $t->title( $d['title'], 'xl', 1, true ) . $t->text( $d['text'], 'l', true ) . Blocks::block( 'yatra/trip-search', array( 'className' => 'mantrio-partner-search' ) );

			if ( ! $d['photo'] ) {
				return $t->section( $words );
			}

			return Section::on_photo(
				$t,
				$d['photo'],
				$words,
				array(
					'overlay'   => $t->color['background'],
					'dim'       => in_array( $t->name, array( 'light', 'soft' ), true ) ? 80 : 50,
					'height'    => 'large' === $t->design['space'] ? 780 : ( 'small' === $t->design['space'] ? 480 : 640 ),
					'align'     => 'full',
					'width'     => '1080px',
					'className' => 'mantrio-section',
					'padding'   => array( 'top' => $t->space(), 'bottom' => $t->space(), 'left' => '24px', 'right' => '24px' ),
				)
			);
		},
	),
	'trips-new'          => array(
		'title'       => __( 'Trips', 'mantrabrain-starter-sites' ),
		'category'    => 'trips',
		'description' => __( 'The newest trips, or those of one destination, activity or category.', 'mantrabrain-starter-sites' ),
		'when'        => $has,
		'needs'       => array( 'trips', 'filled' ),
		'fields'      => array_merge( F::intro( 'Trips', 'Our next departures', '' ), array( 'destination' => $pick( 'destination' ), 'activity' => $pick( 'activity' ), 'tripgroup' => $pick( 'group' ), 'featured' => array( 'type' => 'toggle', 'default' => false ), 'count' => $count( '6' ) ), F::buttons( 'See all trips', '{trips}' ) ),
		'render'      => static function ( $d, $t ) use ( $grid ) {
			$only = array_filter(
				array(
					'destinationIds'    => $d['destination'] ? array( $d['destination'] ) : array(),
					'activityIds'       => $d['activity'] ? array( $d['activity'] ) : array(),
					'categoryIds'       => $d['tripgroup'] ? array( $d['tripgroup'] ) : array(),
					'featured_priority' => $d['featured'] ? 'featured' : '',
				)
			);

			return $t->section( $t->intro( $d ) . $grid( 'yatra/tour', $d, $only ) . $t->buttons( $d, true, '32px' ) );
		},
	),
	'trips-deals'        => array(
		'title'       => __( 'Trips for a better price', 'mantrabrain-starter-sites' ),
		'category'    => 'trips',
		'description' => __( 'Trips with a discount.', 'mantrabrain-starter-sites' ),
		'when'        => $has,
		'needs'       => array( 'trips', 'filled' ),
		'tone'        => 'soft',
		'fields'      => array_merge( F::intro( 'Offers', 'Go now, pay less', '' ), array( 'count' => $count( '3' ) ) ),
		'render'      => static function ( $d, $t ) use ( $grid ) {
			return $t->section( $t->intro( $d ) . $grid( 'yatra/deals', $d ) );
		},
	),
	'trips-destinations' => $groups( 'yatra/destination', __( 'Destinations', 'mantrabrain-starter-sites' ), __( 'Places with their photo and the number of trips.', 'mantrabrain-starter-sites' ), F::intro( 'Destinations', 'Where do you want to go?', '' ) ),
	'trips-activities'   => $groups( 'yatra/activity', __( 'Activities', 'mantrabrain-starter-sites' ), __( 'Walking, diving, cooking: what people do on a trip.', 'mantrabrain-starter-sites' ), F::intro( 'Activities', 'What do you feel like doing?', '' ), 'soft' ),
	'trips-groups'       => $groups( 'yatra/trip-category', __( 'Kinds of trips', 'mantrabrain-starter-sites' ), __( 'The categories of your trips.', 'mantrabrain-starter-sites' ), F::intro( 'Ways to travel', 'Find the trip that suits you', '' ) ),
	'trips-search'       => array(
		'title'       => __( 'Search for trips', 'mantrabrain-starter-sites' ),
		'category'    => 'trips',
		'description' => __( 'The search of Yatra in a quiet section.', 'mantrabrain-starter-sites' ),
		'when'        => $has,
		'needs'       => array( 'trips' ),
		'tone'        => 'soft',
		'fields'      => F::intro( '', 'Find your trip', '' ),
		'render'      => static function ( $d, $t ) {
			return $t->section( $t->intro( $d, true ) . Blocks::block( 'yatra/trip-search', array( 'className' => 'mantrio-partner-search' ) ) );
		},
	),
	'trips-one'          => array(
		'title'       => __( 'One trip with its booking', 'mantrabrain-starter-sites' ),
		'category'    => 'trips',
		'description' => __( 'Photos, facts and days of one trip, and the card to book it. For a page about a single offer.', 'mantrabrain-starter-sites' ),
		'when'        => $has,
		'needs'       => array( 'trips' ),
		'fields'      => array_merge( F::intro( '', '', '' ), array( 'trip' => $pick( 'items' ), 'gallery' => array( 'type' => 'toggle', 'default' => true ), 'questions' => array( 'type' => 'toggle', 'default' => true ), 'reviews' => array( 'type' => 'toggle', 'default' => true ) ) ),
		'render'      => static function ( $d, $t ) {
			// Where none was chosen it is the newest one at the time of the visit.
			$trip = $d['trip'] ? array( 'tripId' => (int) $d['trip'] ) : array( 'tripId' => Trips::first(), 'className' => 'mantrio-newest' );
			$part = static function ( $name ) use ( $trip ) {
				return Blocks::block( 'yatra/trip-' . $name, $trip );
			};
			$days = $part( 'facts' ) . $part( 'itinerary' ) . $part( 'includes' ) . ( $d['questions'] ? $part( 'faq' ) : '' );

			return $t->section(
				$t->intro( $d ) . ( $d['gallery'] ? $part( 'gallery' ) : '' )
				. Blocks::columns( array( array( $days, array( 'width' => '64%' ) ), array( $part( 'booking' ), array( 'width' => '36%' ) ) ) )
				. ( $d['reviews'] ? $part( 'reviews' ) : '' )
			);
		},
	),
);
