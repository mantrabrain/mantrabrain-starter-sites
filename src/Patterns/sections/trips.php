<?php
/**
 * Sections for tours. They show the trips of Yatra; dates, prices and bookings stay there.
 *
 * @package Blocklify
 */

use Blocklify\Design\Section;
use Blocklify\Partners\Partners;
use Blocklify\Partners\Trips;
use Blocklify\Patterns\Blocks;
use Blocklify\Patterns\Fields as F;
use Blocklify\Patterns\Library;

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

/** What stands in the studio while there is nothing to show. Visitors see nothing. */
$none = static function ( $t ) {
	return Library::is_marked() ? $t->section( $t->text( __( 'There are no trips yet. Add the first one under Trips.', 'blocklify-ai' ), 'l', true ) ) : '';
};

/** Four in a row for 4, 8 and 12, otherwise three. */
$grid = static function ( $block, $d, $attrs = array() ) {
	$many = isset( $d['count'] ) ? (int) $d['count'] : 6;

	return Blocks::block( $block, array_merge( array( 'per_page' => $many, 'columns' => $many % 4 ? 3 : 4, 'show_pagination' => false, 'title' => '' ), $attrs ) );
};

/** The trip somebody chose, or the newest one. */
$trip = static function ( $d ) {
	if ( $d['trip'] ) {
		return (int) $d['trip'];
	}

	$found = Trips::newest( 1 )['trips'];

	return $found ? (int) $found[0]->id : 0;
};

$groups = static function ( $block, $title, $description, $intro, $tone = '' ) use ( $has, $count, $grid ) {
	return array(
		'title'       => $title,
		'category'    => 'trips',
		'description' => $description,
		'when'        => $has,
		'tone'        => $tone ? $tone : 'light',
		'fields'      => array_merge( $intro, array( 'count' => $count( '6' ) ) ),
		'render'      => static function ( $d, $t ) use ( $block, $grid ) {
			return $t->section( $t->intro( $d ) . $grid( $block, $d, array( 'hide_empty' => true, 'show_description' => false ) ) );
		},
	);
};

return array(
	'trips-opening'      => array(
		'title'       => __( 'Search for trips on a photo', 'blocklify-ai' ),
		'category'    => 'trips',
		'description' => __( 'A large photo with the title and the search of Yatra: where, what, when.', 'blocklify-ai' ),
		'when'        => $has,
		'tone'        => 'dark',
		'cover'       => true,
		'fields'      => array_merge( F::intro( '', 'Where would you like to wake up?', 'Small groups, local guides and dates you can book right now.' ), array( 'photo' => F::photo( 'ridge' ) ) ),
		'render'      => static function ( $d, $t ) {
			$words = $t->eyebrow( $d['eyebrow'], true ) . $t->title( $d['title'], 'xl', 1, true ) . $t->text( $d['text'], 'l', true ) . Blocks::block( 'yatra/trip-search', array( 'className' => 'bk-partner-search' ) );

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
					'className' => 'bk-section',
					'padding'   => array( 'top' => $t->space(), 'bottom' => $t->space(), 'left' => '24px', 'right' => '24px' ),
				)
			);
		},
	),
	'trips-new'          => array(
		'title'       => __( 'Trips', 'blocklify-ai' ),
		'category'    => 'trips',
		'description' => __( 'The newest trips, or those of one destination, activity or category.', 'blocklify-ai' ),
		'when'        => $has,
		'fields'      => array_merge( F::intro( 'Trips', 'Our next departures', '' ), array( 'destination' => $pick( 'destination' ), 'activity' => $pick( 'activity' ), 'tripgroup' => $pick( 'group' ), 'featured' => array( 'type' => 'toggle', 'default' => false ), 'count' => $count( '6' ) ), F::buttons( 'See all trips', '{trips}' ) ),
		'render'      => static function ( $d, $t ) use ( $grid, $none ) {
			if ( ! Trips::newest( 1 )['total'] ) {
				return $none( $t );
			}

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
		'title'       => __( 'Trips for a better price', 'blocklify-ai' ),
		'category'    => 'trips',
		'description' => __( 'Trips with a discount.', 'blocklify-ai' ),
		'when'        => $has,
		'tone'        => 'soft',
		'fields'      => array_merge( F::intro( 'Offers', 'Go now, pay less', '' ), array( 'count' => $count( '3' ) ) ),
		'render'      => static function ( $d, $t ) use ( $grid ) {
			return $t->section( $t->intro( $d ) . $grid( 'yatra/deals', $d ) );
		},
	),
	'trips-destinations' => $groups( 'yatra/destination', __( 'Destinations', 'blocklify-ai' ), __( 'Places with their photo and the number of trips.', 'blocklify-ai' ), F::intro( 'Destinations', 'Where do you want to go?', '' ) ),
	'trips-activities'   => $groups( 'yatra/activity', __( 'Activities', 'blocklify-ai' ), __( 'Walking, diving, cooking: what people do on a trip.', 'blocklify-ai' ), F::intro( 'Activities', 'What do you feel like doing?', '' ), 'soft' ),
	'trips-groups'       => $groups( 'yatra/trip-category', __( 'Kinds of trips', 'blocklify-ai' ), __( 'The categories of your trips.', 'blocklify-ai' ), F::intro( 'Ways to travel', 'Find the trip that suits you', '' ) ),
	'trips-search'       => array(
		'title'       => __( 'Search for trips', 'blocklify-ai' ),
		'category'    => 'trips',
		'description' => __( 'The search of Yatra in a quiet section.', 'blocklify-ai' ),
		'when'        => $has,
		'tone'        => 'soft',
		'fields'      => F::intro( '', 'Find your trip', '' ),
		'render'      => static function ( $d, $t ) {
			return $t->section( $t->intro( $d, true ) . Blocks::block( 'yatra/trip-search', array( 'className' => 'bk-partner-search' ) ) );
		},
	),
	'trips-one'          => array(
		'title'       => __( 'One trip with its booking', 'blocklify-ai' ),
		'category'    => 'trips',
		'description' => __( 'Photos, facts and days of one trip, and the card to book it. For a page about a single offer.', 'blocklify-ai' ),
		'when'        => $has,
		'fields'      => array_merge( F::intro( '', '', '' ), array( 'trip' => $pick( 'items' ), 'gallery' => array( 'type' => 'toggle', 'default' => true ), 'questions' => array( 'type' => 'toggle', 'default' => true ), 'reviews' => array( 'type' => 'toggle', 'default' => true ) ) ),
		'render'      => static function ( $d, $t ) use ( $trip, $none ) {
			$id = $trip( $d );

			if ( ! $id ) {
				return $none( $t );
			}

			$part = static function ( $name ) use ( $id ) {
				return Blocks::block( 'yatra/trip-' . $name, array( 'tripId' => $id ) );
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
