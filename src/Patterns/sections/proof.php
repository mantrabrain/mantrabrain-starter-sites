<?php
/**
 * Sections that build trust and answer questions.
 *
 * @package Mantrio
 */

use Mantrio\Patterns\Blocks;
use Mantrio\Patterns\Fields as F;
use Mantrio\Patterns\Review;

defined( 'ABSPATH' ) || exit;

$quote_fields = F::quote();
$quotes       = array(
	array( 'Replace this with the words of a real customer. Two or three sentences are enough.', 'Name of the customer', 'Company or place' ),
	array( 'The best reviews say what was better afterwards, not only that everything was fine.', 'Name of the customer', 'Company or place' ),
	array( 'Ask a customer you know well. Most people are happy to write a few lines.', 'Name of the customer', 'Company or place' ),
);

$questions = F::items(
	array( 'title' => F::text(), 'text' => F::long() ),
	array(
		array( 'How soon can you start?', 'Usually within two weeks. If it is urgent, call us and we will find a way.' ),
		array( 'What does it cost?', 'It depends on the size of the work. You always get a written offer first.' ),
		array( 'Where do you work?', 'Write here which places you serve, and whether you also work online.' ),
		array( 'Can I change something later?', 'Yes. Small changes are part of the job, and larger ones get a price first.' ),
	),
	16
);

$answers = static function ( $d, $t ) {
	$html = '';
	foreach ( $d['items'] as $item ) {
		if ( '' === $item['title'] ) {
			continue;
		}
		$html .= Blocks::details(
			$item['title'],
			$t->text( $item['text'], 'm', false, '0' ),
			array(
				'spacing'    => array( 'padding' => array( 'top' => '20px', 'bottom' => '20px' ), 'margin' => array( 'top' => '0', 'bottom' => '0' ) ),
				'border'     => array( 'bottom' => array( 'color' => $t->color['line'], 'width' => '1px', 'style' => 'solid' ) ),
				'color'      => array( 'text' => $t->color['heading'] ),
				'typography' => array( 'fontSize' => '18px', 'fontWeight' => '600' ),
			)
		);
	}

	return $html;
};

return array(
	'testimonials-cards' => array(
		'title'       => __( 'Several reviews', 'mantrabrain-starter-sites' ),
		'category'    => 'testimonials',
		'description' => __( 'Three customers next to each other.', 'mantrabrain-starter-sites' ),
		'tone'        => 'soft',
		'fields'      => array_merge( F::intro( 'Reviews', 'What our customers say', '' ), array( 'items' => F::items( $quote_fields, $quotes, 9 ) ), F::google() ),
		'render'      => static function ( $d, $t ) {
			$cards = array();
			foreach ( $d['items'] as $item ) {
				$cards[] = $t->card( Review::stars( $item, $t ) . $t->text( $item['text'], 'm', false, '22px', 'heading' ) . $t->person( $item['face'], $t->title( $item['name'], 's', 3, false, '0' ) . $t->text( $item['role'], 's' ) . Review::date( $item, $t ) ), '30px', array(), Review::mark( $item ) );
			}

			return $t->section( $t->intro( $d ) . Blocks::grid( $cards, 2 === count( $cards ) || 4 === count( $cards ) ? 2 : 3 ) . Review::google( $d, $t ) );
		},
	),
	'testimonials-large' => array(
		'title'       => __( 'One large review', 'mantrabrain-starter-sites' ),
		'category'    => 'testimonials',
		'description' => __( 'A single strong sentence of a customer.', 'mantrabrain-starter-sites' ),
		'tone'        => 'dark',
		'fields'      => array( 'items' => F::items( $quote_fields, array_slice( $quotes, 0, 1 ), 3 ) ) + F::google(),
		'render'      => static function ( $d, $t ) {
			$html = '';
			foreach ( $d['items'] as $at => $item ) {
				// Quotes from before stars were there stay as they were launched.
				$gap   = $at && ( ! empty( $item['stars'] ) || ! empty( $item['date'] ) ) ? array( 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '56px' ) ) ) ) : array();
				$html .= Blocks::group(
					Review::stars( $item, $t, true ) . $t->title( $item['text'], 'l', 2, true, '26px' ) . $t->person( $item['face'], $t->text( $item['name'], 'm', ! $item['face'], '0', 'heading' ) . $t->text( $item['role'], 's', ! $item['face'] ) . Review::date( $item, $t, ! $item['face'] ), true ),
					Review::mark( $item ) + $gap + array( 'layout' => array( 'type' => 'constrained', 'contentSize' => '860px' ) )
				);
			}

			return $t->section( $html . Review::google( $d, $t, true ) );
		},
	),
	'numbers'            => array(
		'title'       => __( 'Numbers', 'mantrabrain-starter-sites' ),
		'category'    => 'features',
		'description' => __( 'A row of figures that show your experience.', 'mantrabrain-starter-sites' ),
		'tone'        => 'brand',
		'fields'      => array(
			'title' => F::text( '' ),
			'items' => F::items( array( 'number' => F::text(), 'label' => F::text() ), array( array( '12', 'years of experience' ), array( '240', 'finished projects' ), array( '35', 'partners' ), array( '4.9', 'average rating' ) ), 6 ),
		),
		'render'      => static function ( $d, $t ) {
			$boxes = array();
			foreach ( $d['items'] as $item ) {
				$boxes[] = $t->title( $item['number'], 'xl', 3, true, '4px' ) . $t->text( $item['label'], 'm', true );
			}

			return $t->section( $t->title( $d['title'], 'l', 2, true, '40px' ) . Blocks::grid( $boxes, max( 1, min( 4, count( $boxes ) ) ) ) );
		},
	),
	'pricing-cards'      => array(
		'title'       => __( 'Offers side by side', 'mantrabrain-starter-sites' ),
		'category'    => 'pricing',
		'description' => __( 'Up to four offers with a price and what is included.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge(
			F::intro( 'Prices', 'Simple, clear prices', 'No small print. Choose what fits today and change it later.' ),
			array(
				'items' => F::items(
					array( 'title' => F::text(), 'price' => F::text(), 'period' => F::text(), 'text' => F::text(), 'points' => F::long(), 'button' => F::text(), 'url' => F::url() ),
					array(
						array( 'Start', '$49', 'a month', 'For a small beginning', "One project\nHelp by email\nMonthly report", 'Choose Start', 'page:contact' ),
						array( 'Grow', '$99', 'a month', 'What most people take', "Five projects\nHelp by email and phone\nWeekly report", 'Choose Grow', 'page:contact' ),
						array( 'Scale', '$199', 'a month', 'For larger teams', "Any number of projects\nA contact person of your own\nWorkshops", 'Choose Scale', 'page:contact' ),
					),
					4
				),
			)
		),
		'render'      => static function ( $d, $t ) {
			$cards = array();
			foreach ( $d['items'] as $i => $item ) {
				$main    = 1 === $i && count( $d['items'] ) > 2;
				$points  = \Mantrio\Patterns\Library::lines( $item['points'] );
				$cards[] = $t->card(
					$t->title( $item['title'], 's', 3, false, '4px' ) . $t->text( $item['text'], 's', false, '18px' ) . $t->title( $item['price'], 'l', 4, false, '0' ) . $t->text( $item['period'], 's', false, '20px' )
					. Blocks::items( $points, array( 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => '0' ), 'padding' => array( 'left' => '18px' ) ), 'color' => array( 'text' => $t->color['text'] ), 'typography' => array( 'fontSize' => '16px', 'lineHeight' => '1.9' ) ) ) )
					. $t->buttons( $main ? array( 'button' => $item['button'], 'button_url' => $item['url'] ) : array( 'button2' => $item['button'], 'button2_url' => $item['url'] ), false, '26px' ),
					'32px',
					$main ? array( 'border' => array( 'width' => '2px', 'color' => $t->color['accent'] ) ) : array()
				);
			}

			return $t->section( $t->intro( $d, true ) . Blocks::grid( $cards, max( 1, min( 4, count( $cards ) ) ) ) );
		},
	),
	'pricing-list'       => array(
		'title'       => __( 'Price list or menu', 'mantrabrain-starter-sites' ),
		'category'    => 'pricing',
		'description' => __( 'Rows with a name and a price: for a menu, a salon or a workshop.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge(
			F::intro( 'Menu', 'What we serve today', '' ),
			array(
				'items' => F::items(
					array( 'title' => F::text(), 'text' => F::text(), 'price' => F::text() ),
					array( array( 'Soup of the day', 'With fresh bread', '$8' ), array( 'House curry', 'Coconut, lime and herbs', '$16' ), array( 'Oven vegetables', 'With lentils and yoghurt', '$14' ), array( 'Fruit tart', 'Changes with the season', '$7' ) ),
					30
				),
			)
		),
		'render'      => static function ( $d, $t ) {
			$rows = array();
			foreach ( $d['items'] as $item ) {
				$rows[] = Blocks::row(
					Blocks::group( $t->title( $item['title'], 's', 3, false, '2px' ) . $t->text( $item['text'], 's' ) ) . $t->title( $item['price'], 's', 4, false, '0' ),
					'space-between',
					array(
						'nowrap' => true,
						'style'  => array( 'spacing' => array( 'padding' => array( 'top' => '16px', 'bottom' => '16px' ), 'margin' => array( 'top' => '0', 'bottom' => '0' ) ), 'border' => array( 'bottom' => array( 'color' => $t->color['line'], 'width' => '1px', 'style' => 'solid' ) ) ),
					)
				);
			}

			$half = (int) ceil( count( $rows ) / 2 );
			$list = count( $rows ) > 3 ? Blocks::columns( array( implode( '', array_slice( $rows, 0, $half ) ), implode( '', array_slice( $rows, $half ) ) ), array( 'className' => 'mantrio-near is-list' ) ) : implode( '', $rows );

			return $t->section( $t->intro( $d ) . $list );
		},
	),
	'faq-list'           => array(
		'title'       => __( 'Questions in one column', 'mantrabrain-starter-sites' ),
		'category'    => 'faq',
		'description' => __( 'Each question opens its answer.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge( F::intro( 'Questions', 'Good to know', '' ), array( 'items' => $questions ) ),
		'render'      => static function ( $d, $t ) use ( $answers ) {
			return $t->section( Blocks::group( $t->intro( $d, true ) . $answers( $d, $t ), array( 'layout' => array( 'type' => 'constrained', 'contentSize' => '760px' ) ) ) );
		},
	),
	'faq-split'          => array(
		'title'       => __( 'Title left, questions right', 'mantrabrain-starter-sites' ),
		'category'    => 'faq',
		'description' => __( 'With room for a sentence and a button.', 'mantrabrain-starter-sites' ),
		'tone'        => 'soft',
		'fields'      => array_merge( F::intro( 'Questions', 'Something still open?', 'Here is what people ask us most often. If your question is not in the list, write to us.' ), F::buttons( 'Ask us', 'page:contact' ), array( 'items' => $questions ) ),
		'render'      => static function ( $d, $t ) use ( $answers ) {
			return $t->section(
				Blocks::columns(
					array(
						array( $t->eyebrow( $d['eyebrow'] ) . $t->title( $d['title'] ) . $t->text( $d['text'], 'l' ) . $t->buttons( $d ), array( 'width' => '40%' ) ),
						array( $answers( $d, $t ), array( 'width' => '60%' ) ),
					)
				)
			);
		},
	),
);
