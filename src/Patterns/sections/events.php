<?php
/**
 * What happens when: programmes, timetables, dates.
 *
 * @package Blocklify
 */

use Blocklify\Patterns\Blocks;
use Blocklify\Patterns\Fields as F;

defined( 'ABSPATH' ) || exit;

$fields = array(
	'time'   => F::text(),
	'title'  => F::text(),
	'text'   => F::long(),
	'button' => F::text(),
	'url'    => F::url(),
);
$rows   = array(
	array( '9:00', 'Doors open', 'Coffee, tea and time to say hello.', '', '' ),
	array( '10:00', 'Welcome', 'What the day is about and who is here.', '', '' ),
	array( '12:30', 'Lunch together', 'Tell us before if there is something you do not eat.', '', '' ),
	array( '14:00', 'Workshops', 'Three small groups. You choose on the day.', '', '' ),
);

return array(
	'programme-list'  => array(
		'title'       => __( 'Programme in rows', 'mantrabrain-starter-sites' ),
		'category'    => 'programme',
		'description' => __( 'Time on the left, what happens on the right. For an event, a timetable or tour dates.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge( F::intro( 'Programme', 'What happens when', '' ), array( 'items' => F::items( $fields, $rows, 24 ) ) ),
		'render'      => static function ( $d, $t ) {
			$html = '';

			foreach ( $d['items'] as $item ) {
				$html .= Blocks::columns(
					array(
						array( $t->title( $item['time'], 'm', 3, false, '0' ), array( 'width' => '24%' ) ),
						array( $t->title( $item['title'], 's', 4, false, '4px' ) . $t->text( $item['text'] ) . $t->link( $item['button'], $item['url'] ), array( 'width' => '76%' ) ),
					),
					array(
						'className' => 'bk-near',
						'style'     => array(
							'spacing' => array( 'padding' => array( 'top' => '24px', 'bottom' => '24px' ), 'margin' => array( 'top' => '0', 'bottom' => '0' ) ),
							'border'  => array( 'top' => array( 'color' => $t->color( 'line' ), 'width' => '1px', 'style' => 'solid' ) ),
						),
					)
				);
			}

			return $t->section( $t->intro( $d ) . $html );
		},
	),
	'programme-cards' => array(
		'title'       => __( 'Dates in boxes', 'mantrabrain-starter-sites' ),
		'category'    => 'programme',
		'description' => __( 'A box for each date, with room for a button to join.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge( F::intro( 'Dates', 'Come along', '' ), array( 'items' => F::items( $fields, array( array( 'First Monday of the month', 'Open evening', 'For everybody who wants to have a look first.', 'Tell us you are coming', 'page:contact' ), array( 'Every Thursday', 'Regular meeting', 'New faces are always welcome.', '', '' ), array( 'In spring', 'Day out', 'A whole day together, with something to eat.', '', '' ) ), 12 ) ) ),
		'render'      => static function ( $d, $t ) {
			$cards = array();

			foreach ( $d['items'] as $item ) {
				$cards[] = $t->card( $t->eyebrow( $item['time'] ) . $t->title( $item['title'], 'm', 3 ) . $t->text( $item['text'] ) . $t->link( $item['button'], $item['url'] ) );
			}

			return $t->section( $t->intro( $d ) . Blocks::grid( $cards, in_array( count( $cards ), array( 2, 4 ), true ) ? 2 : 3 ) );
		},
	),
	'portfolio-wall'  => array(
		'title'       => __( 'Wall of photos', 'mantrabrain-starter-sites' ),
		'category'    => 'portfolio',
		'description' => __( 'Many photos close together, without words. For a gallery.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge(
			F::intro( '', 'A look around', '' ),
			array(
				'items' => F::items(
					array( 'photo' => F::photo() ),
					array( array( 'corner' ), array( 'vases' ), array( 'lounge' ), array( 'pots' ), array( 'studio' ), array( 'succulent' ), array( 'house' ), array( 'library' ) ),
					24
				),
			)
		),
		'render'      => static function ( $d, $t ) {
			// Three columns filled in turn; photos of different height give the wall its rhythm.
			$columns = array( '', '', '' );
			$shapes  = array( '3/4', '1', '4/3', '1', '4/3', '3/4', '4/3', '3/4', '1' );

			foreach ( $d['items'] as $i => $item ) {
				$photo = Blocks::image( $item['photo'], $shapes[ $i % 9 ], $t->radius() );
				if ( $photo ) {
					$columns[ $i % 3 ] .= ( $columns[ $i % 3 ] ? Blocks::space( 20 ) : '' ) . $photo;
				}
			}

			return $t->section( $t->intro( $d ) . Blocks::columns( $columns ) );
		},
	),
);
