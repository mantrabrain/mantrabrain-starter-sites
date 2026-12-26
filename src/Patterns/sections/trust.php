<?php
/**
 * Partners, sliders, a history, a comparison and opening hours. Normal blocks: what moves is moved by CSS alone, and without
 * the plugin a slider is a grid.
 *
 * @package Blocklify
 */

use Blocklify\Patterns\Blocks;
use Blocklify\Patterns\Fields as F;

defined( 'ABSPATH' ) || exit;

$none = array( 'top' => '0', 'bottom' => '0' );

$logos = F::items(
	array( 'photo' => F::photo(), 'name' => F::text(), 'url' => F::url() ),
	array( array( '', 'Northwind', '' ), array( '', 'Bluebird & Co', '' ), array( '', 'Harbour', '' ), array( '', 'Oak Studio', '' ), array( '', 'Meridian', '' ), array( '', 'Lumen', '' ) ),
	16
);

// A picture of the logo, or the name as long as there is none.
$logo = static function ( $item, $t ) {
	if ( $item['photo'] ) {
		return Blocks::image( array_merge( $item['photo'], $item['photo']['alt'] ? array() : array( 'alt' => \Blocklify\Patterns\Library::plain( preg_replace( '/\{\{.*?\}\}/', '', $item['name'] ) ) ) ), '', '' );
	}

	return $t->title( $item['url'] && $item['name'] ? '<a href="' . esc_url( $item['url'] ) . '">' . $item['name'] . '</a>' : $item['name'], 's', 3, true, '0' );
};

$slides = static function ( $items, $wide = false ) {
	$html = '';
	foreach ( $items as $item ) {
		$html .= Blocks::group( $item );
	}

	return Blocks::group(
		$html,
		array(
			'className' => 'bk-slide' . ( $wide ? ' is-wide' : '' ),
			'style'     => array( 'spacing' => array( 'blockGap' => '24px' ) ),
			'layout'    => array( 'type' => 'grid', 'minimumColumnWidth' => $wide ? '420px' : '300px' ),
		)
	);
};

$steps = F::items(
	array( 'time' => F::text(), 'title' => F::text(), 'text' => F::long() ),
	array(
		array( '2012', 'It starts at a kitchen table', 'Two people, one idea and a borrowed printer.' ),
		array( '2016', 'The first own workshop', 'Room for six people and for work we could not take before.' ),
		array( '2021', 'A second place', 'Customers in the north no longer have to travel to us.' ),
		array( 'Today', 'A team of twenty', 'Still the same promise: we do what we say.' ),
	),
	12
);

return array(
	'logos-row'           => array(
		'title'       => __( 'Logos in a row', 'blocklify-ai' ),
		'category'    => 'logos',
		'description' => __( 'Customers, partners or the press, as a quiet line.', 'blocklify-ai' ),
		'tone'        => 'soft',
		'fields'      => array( 'title' => F::text( 'Good company: they work with us' ), 'items' => $logos ),
		'render'      => static function ( $d, $t ) use ( $logo ) {
			$html = '';
			foreach ( $d['items'] as $item ) {
				$html .= Blocks::group( $logo( $item, $t ), array( 'className' => 'bk-logo' ) );
			}

			return $t->section( $t->text( $d['title'], 'm', true, '28px' ) . Blocks::row( $html, 'center', array( 'className' => 'bk-logos', 'style' => array( 'spacing' => array( 'blockGap' => 'clamp(28px,5vw,64px)' ) ) ) ) );
		},
	),
	'logos-cards'         => array(
		'title'       => __( 'Logos in boxes', 'blocklify-ai' ),
		'category'    => 'logos',
		'description' => __( 'Each partner in a box of the same size, with a title above.', 'blocklify-ai' ),
		'fields'      => array_merge( F::intro( 'Partners', 'People we like to work with', '' ), array( 'items' => $logos ) ),
		'render'      => static function ( $d, $t ) use ( $logo ) {
			$cards = array();
			foreach ( $d['items'] as $item ) {
				$cards[] = $t->card( Blocks::group( $logo( $item, $t ), array( 'className' => 'bk-logo' ) ), '28px' );
			}

			return $t->section( $t->intro( $d, true ) . Blocks::group( implode( '', $cards ), array( 'className' => 'bk-logo-rows', 'layout' => array( 'type' => 'grid', 'minimumColumnWidth' => 0 === count( $cards ) % 4 ? '240px' : '300px' ) ) ) );
		},
	),
	'testimonials-slider' => array(
		'title'       => __( 'Reviews to swipe through', 'blocklify-ai' ),
		'category'    => 'testimonials',
		'description' => __( 'Room for many reviews in one row.', 'blocklify-ai' ),
		'fields'      => array_merge(
			F::intro( 'Reviews', 'In the words of our customers', '' ),
			array(
				'items' => F::items(
					array( 'text' => F::long(), 'name' => F::text(), 'role' => F::text(), 'face' => F::photo() ),
					array_fill( 0, 5, array( 'Replace this with the words of a real customer. Two or three sentences are enough.', 'Name of the customer', 'Company or place' ) ),
					20
				),
			)
		),
		'render'      => static function ( $d, $t ) use ( $slides ) {
			$cards = array();
			foreach ( $d['items'] as $item ) {
				$cards[] = $t->card( $t->text( $item['text'], 'm', false, '22px', 'heading' ) . $t->person( $item['face'], $t->title( $item['name'], 's', 3, false, '0' ) . $t->text( $item['role'], 's' ) ), '30px' );
			}

			return $t->section( $t->intro( $d ) . $slides( $cards ) );
		},
	),
	'portfolio-slider'    => array(
		'title'       => __( 'Photos to swipe through', 'blocklify-ai' ),
		'category'    => 'portfolio',
		'description' => __( 'Large photos in one row, each with a title.', 'blocklify-ai' ),
		'fields'      => array_merge(
			F::intro( 'Our work', 'A look around', '' ),
			array(
				'items' => F::items(
					array( 'photo' => F::photo(), 'title' => F::text(), 'text' => F::text() ),
					array( array( 'house', 'House by the park', 'Interior' ), array( 'corner', 'Sunny corner', 'Interior' ), array( 'studio', 'Shared studio', 'Workspace' ), array( 'tower', 'North tower', 'Facade' ) ),
					24
				),
			)
		),
		'render'      => static function ( $d, $t ) use ( $slides ) {
			$boxes = array();
			foreach ( $d['items'] as $item ) {
				$boxes[] = Blocks::image( $item['photo'], '4/3', $t->radius() ) . Blocks::group( $t->title( $item['title'], 's', 3, false, '2px' ) . $t->text( $item['text'], 's' ), array( 'style' => array( 'spacing' => array( 'padding' => array( 'top' => '14px' ) ) ) ) );
			}

			return $t->section( $t->intro( $d ) . $slides( $boxes, true ) );
		},
	),
	'timeline'            => array(
		'title'       => __( 'Your history, step by step', 'blocklify-ai' ),
		'category'    => 'about',
		'description' => __( 'Years or steps along a line, with a title beside them.', 'blocklify-ai' ),
		'fields'      => array_merge( F::intro( 'Our story', 'How we got here', 'Every business has a history. A few honest lines say more than a long text.' ), array( 'items' => $steps ) ),
		'render'      => static function ( $d, $t ) use ( $none ) {
			$html = '';
			$last = count( $d['items'] ) - 1;
			foreach ( $d['items'] as $i => $item ) {
				$html .= Blocks::group(
					$t->eyebrow( $item['time'] ) . $t->title( $item['title'], 's', 3, false, '6px' ) . $t->text( $item['text'] ),
					array(
						'className' => 'bk-time',
						'style'     => array(
							'spacing' => array( 'padding' => array( 'bottom' => $i === $last ? '0' : '36px', 'left' => '30px' ), 'margin' => $none ),
							'border'  => array( 'left' => array( 'color' => $t->color['line'], 'width' => '2px', 'style' => 'solid' ) ),
						),
					)
				);
			}

			return $t->section(
				Blocks::columns(
					array(
						array( $t->eyebrow( $d['eyebrow'] ) . $t->title( $d['title'] ) . $t->text( $d['text'], 'l' ), array( 'width' => '42%' ) ),
						array( $html, array( 'width' => '58%' ) ),
					)
				)
			);
		},
	),
	'timeline-row'        => array(
		'title'       => __( 'Your history from left to right', 'blocklify-ai' ),
		'category'    => 'about',
		'description' => __( 'Up to four steps next to each other below a line.', 'blocklify-ai' ),
		'tone'        => 'soft',
		'fields'      => array_merge( F::intro( 'Our story', 'How we got here', '' ), array( 'items' => $steps ) ),
		'render'      => static function ( $d, $t ) {
			$boxes = array();
			foreach ( $d['items'] as $item ) {
				$boxes[] = Blocks::group(
					$t->title( $item['time'], 'l', 3, false, '10px' ) . $t->title( $item['title'], 's', 4, false, '6px' ) . $t->text( $item['text'] ),
					array(
						'style' => array(
							'spacing' => array( 'padding' => array( 'top' => '22px' ) ),
							'border'  => array( 'top' => array( 'color' => $t->color['accent'], 'width' => '3px', 'style' => 'solid' ) ),
						),
					)
				);
			}

			return $t->section( $t->intro( $d ) . Blocks::grid( $boxes, max( 1, min( 4, count( $boxes ) ) ) ) );
		},
	),
	'pricing-compare'     => array(
		'title'       => __( 'Compare in a table', 'blocklify-ai' ),
		'category'    => 'pricing',
		'description' => __( 'Two or three offers, line by line. Leave the last name empty for two.', 'blocklify-ai' ),
		'fields'      => array_merge(
			F::intro( 'Compare', 'What is in which offer', '' ),
			array(
				'first'  => F::text( 'Start' ),
				'second' => F::text( 'Grow' ),
				'third'  => F::text( 'Scale' ),
				'items'  => F::items(
					array( 'title' => F::text(), 'one' => F::text(), 'two' => F::text(), 'three' => F::text() ),
					array( array( 'Price a month', '$49', '$99', '$199' ), array( 'Projects', '1', '5', 'No limit' ), array( 'Help by email', 'Yes', 'Yes', 'Yes' ), array( 'Help by phone', 'No', 'Yes', 'Yes' ), array( 'Workshops', 'No', 'No', 'Yes' ) ),
					40
				),
			),
			F::buttons( 'Ask for an offer', 'page:contact' )
		),
		'render'      => static function ( $d, $t ) {
			$names = array_filter( array( 'one' => $d['first'], 'two' => $d['second'], 'three' => $d['third'] ), 'strlen' );
			$cell  = static function ( $text, $tag = 'td' ) {
				return "<$tag>" . Blocks::text( $text ) . "</$tag>";
			};
			$head  = $cell( '', 'th' );
			$body  = '';

			foreach ( $names as $name ) {
				$head .= $cell( $name, 'th' );
			}
			foreach ( $d['items'] as $item ) {
				$body .= '<tr>' . $cell( $item['title'] );
				foreach ( $names as $key => $name ) {
					$body .= $cell( $item[ $key ] );
				}
				$body .= '</tr>';
			}

			$color = $t->color['heading'];
			$table = Blocks::block(
				'table',
				array( 'className' => 'bk-compare', 'style' => array( 'color' => array( 'text' => $color ), 'typography' => array( 'fontSize' => '17px' ) ) ),
				'<figure class="wp-block-table bk-compare" style="font-size:17px"><table class="has-text-color has-fixed-layout" style="color:' . esc_attr( $color ) . '"><thead><tr>' . $head . '</tr></thead><tbody>' . $body . '</tbody></table></figure>'
			);

			return $t->section( $t->intro( $d, true ) . $table . $t->buttons( $d, true, '36px' ) );
		},
	),
	'contact-hours'       => array(
		'title'       => __( 'Opening hours', 'blocklify-ai' ),
		'category'    => 'contact',
		'description' => __( 'Day by day, next to your address and a button to call.', 'blocklify-ai' ),
		'tone'        => 'soft',
		'fields'      => array_merge(
			F::intro( 'Opening hours', 'When you find us here', '' ),
			array(
				'items'   => F::items(
					array( 'day' => F::text(), 'time' => F::text() ),
					array( array( 'Monday', 'Closed' ), array( 'Tuesday to Friday', '9:00 – 18:00' ), array( 'Saturday', '10:00 – 16:00' ), array( 'Sunday', 'Closed' ) ),
					14
				),
				'name'    => F::text( '{name}' ),
				'address' => F::long( '{address}' ),
				'phone'   => F::text( '{phone}' ),
			),
			F::buttons( 'Call us', 'tel:{phone}', 'Write to us', 'mailto:{email}' )
		),
		'render'      => static function ( $d, $t ) use ( $none ) {
			$rows = '';
			foreach ( $d['items'] as $item ) {
				$rows .= Blocks::row(
					$t->text( $item['day'], 'm', false, '0', 'heading' ) . $t->text( $item['time'] ),
					'space-between',
					array(
						'nowrap' => true,
						'style'  => array( 'spacing' => array( 'padding' => array( 'top' => '15px', 'bottom' => '15px' ), 'margin' => $none ), 'border' => array( 'bottom' => array( 'color' => $t->color['line'], 'width' => '1px', 'style' => 'solid' ) ) ),
					)
				);
			}

			$d['button']  = $d['button_url'] && 'tel:' !== $d['button_url'] ? $d['button'] : '';
			$d['button2'] = $d['button2_url'] && 'mailto:' !== $d['button2_url'] ? $d['button2'] : '';

			return $t->section(
				Blocks::columns(
					array(
						array( $t->eyebrow( $d['eyebrow'] ) . $t->title( $d['title'] ) . $t->text( $d['text'], 'l', false, '20px' ) . $rows, array( 'width' => '56%' ) ),
						array( $t->card( $t->title( $d['name'], 's', 3, false, '10px' ) . $t->text( $d['address'], 'm', false, '10px' ) . $t->text( $d['phone'] ) . $t->buttons( $d, false, '24px' ), '34px' ), array( 'width' => '44%' ) ),
					),
					array( 'vertical' => 'center' )
				)
			);
		},
	),
);
