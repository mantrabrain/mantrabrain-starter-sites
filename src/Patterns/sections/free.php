<?php
/**
 * The free layout: boxes next to each other, and in each box whatever is needed, in any order.
 *
 * @package Blocklify
 */

use Blocklify\Patterns\Blocks;
use Blocklify\Patterns\Fields as F;
use Blocklify\Patterns\Library;
use Blocklify\Patterns\Tone;

defined( 'ABSPATH' ) || exit;

$words = array( 'title', 'text', 'list', 'number', 'quote' );
$part  = array(
	'kind'       => array( 'type' => 'kind', 'choices' => array( 'text', 'title', 'photo', 'button', 'list', 'number', 'quote', 'form', 'video', 'line', 'space', 'shortcode' ), 'default' => 'text' ),
	'text'       => F::long() + array( 'for' => $words ),
	'label'      => F::text() + array( 'for' => array( 'number', 'quote' ) ),
	'photo'      => F::photo() + array( 'for' => array( 'photo' ) ),
	'shape'      => array( 'type' => 'choice', 'choices' => array( 'wide', 'flat', 'square', 'tall', 'asitis' ), 'default' => 'wide', 'for' => array( 'photo' ) ),
	'button'     => F::text() + array( 'for' => array( 'button', 'form' ) ),
	'button_url' => F::url() + array( 'for' => array( 'button' ) ),
	'video'      => array( 'type' => 'address', 'default' => '', 'for' => array( 'video' ) ),
	'form'       => array( 'type' => 'shortcode', 'default' => '', 'for' => array( 'shortcode' ) ),
	'size'       => array( 'type' => 'choice', 'choices' => array( 'normal', 'small', 'large' ), 'default' => 'normal', 'for' => array( 'title', 'text', 'space' ) ),
	'look'       => array( 'type' => 'look', 'default' => array() ),
);
$part += \Blocklify\Forms\Questions::fields( 'contact', array( 'form' ) );

/** One part of a box. */
$draw = static function ( $p, $t, $center, $is_last, $is_first_title ) {
	$look  = $p['look'];
	$under = isset( $look['below'] ) ? $look['below'] . 'px' : ( $is_last ? '0' : '18px' );
	$gap   = isset( $look['below'] ) ? $look['below'] : ( $is_last ? 0 : 20 );
	$own   = Tone::part_classes( $look );
	$aside = isset( $look['align'] ) ? array( 'left' => false, 'center' => true, 'right' => 'right' )[ $look['align'] ] : $center;

	/** A photo or a film that is not as wide as its box. */
	$narrow = static function ( $html ) use ( $look, $own, $aside ) {
		if ( '' === $html || ! isset( $look['width'] ) && '' === $own ) {
			return $html;
		}

		return Blocks::group(
			$html,
			array(
				'className' => trim( 'bk-size ' . $own ),
				'layout'    => array( 'type' => 'constrained', 'contentSize' => 'max(' . ( isset( $look['width'] ) ? $look['width'] : 100 ) . '%,120px)', 'justifyContent' => 'right' === $aside ? 'right' : ( $aside ? 'center' : 'left' ) ),
			)
		);
	};

	switch ( $p['kind'] ) {
		case 'title':
			$sizes = array( 'small' => 's', 'normal' => 'm', 'large' => 'l' );

			return $t->title( $p['text'], $sizes[ $p['size'] ], 'large' === $p['size'] || $is_first_title ? 2 : 3, $center );

		case 'text':
			$sizes = array( 'small' => 's', 'normal' => 'm', 'large' => 'l' );

			return $t->text( $p['text'], $sizes[ $p['size'] ], $center, $under );

		case 'photo':
			$shapes = array( 'wide' => '16/9', 'flat' => '4/3', 'square' => '1', 'tall' => '3/4', 'asitis' => '' );
			$html   = Blocks::image( $p['photo'], $shapes[ $p['shape'] ], $t->radius() );

			return $html ? $narrow( $html ) . ( $gap ? Blocks::space( $gap ) : '' ) : '';

		case 'button':
			$html = $t->buttons( $p, $center, '6px' );

			return $html && $gap ? $html . Blocks::space( $gap ) : $html;

		case 'list':
			return Blocks::items(
				Library::lines( $p['text'] ),
				( $own ? array( 'className' => $own ) : array() ) + array(
					'style' => array(
						'spacing'    => array( 'margin' => array( 'top' => '0', 'bottom' => $under ), 'padding' => array( 'left' => '20px' ) ),
						'color'      => array( 'text' => $t->ink( 'text' ) ),
						'typography' => array( 'fontSize' => $t->size( '17px' ), 'lineHeight' => '1.85' ),
					),
				)
			);

		case 'number':
			$html = Blocks::paragraph(
				$p['text'],
				( $own ? array( 'className' => $own ) : array() ) + array(
					'center' => $aside,
					'style'  => array(
						'spacing'    => array( 'margin' => array( 'top' => '0', 'bottom' => '4px' ) ),
						'color'      => array( 'text' => $t->ink( 'heading' ) ),
						'typography' => array( 'fontSize' => $t->size( 'clamp(36px,4.6vw,58px)' ), 'fontWeight' => '700', 'letterSpacing' => '-0.02em', 'lineHeight' => '1.1' ),
					),
				)
			) . $t->small( $p['label'], 'm', $center );

			return $html ? Blocks::group( $html, array( 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => $under ) ) ) ) ) : '';

		case 'quote':
			$html = $t->text( $p['text'], 'l', $center, '10px', 'heading' ) . $t->small( $p['label'], 's', $center );

			return $html ? Blocks::group( $html, array( 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => $under ) ) ) ) ) : '';

		case 'form':
			$html = Blocks::group( \Blocklify\Forms\Form::of_section( $p, $t->name, Library::plain( preg_replace( '/\{\{.*?\}\}/', '', $p['email'] ) ) ), array( 'style' => array( 'color' => array( 'text' => $t->color( 'heading' ) ) ) ) );

			return $is_last ? $html : $html . Blocks::space( 20 );

		case 'video':
			$html = Library::is_marked() ? $t->card( $t->text( '▶ ' . esc_html( $p['video'] ? $p['video'] : __( 'Paste the address of a video in the panel.', 'blocklify-ai' ) ), 's', true ), '20px', array( 'spacing' => array( 'padding' => array( 'top' => 'clamp(60px,13vw,170px)', 'bottom' => 'clamp(60px,13vw,170px)' ) ) ) ) : Blocks::video( $p['video'] );

			return $html ? $narrow( $html ) . ( $gap ? Blocks::space( $gap ) : '' ) : '';

		case 'line':
			return Blocks::line( $t->color( 'line' ) );

		case 'space':
			$sizes = array( 'small' => 20, 'normal' => 44, 'large' => 88 );

			return Blocks::space( $sizes[ $p['size'] ] );

		case 'shortcode':
			return $p['form'] ? Blocks::shortcode( $p['form'] ) : ( Library::is_marked() ? $t->text( __( 'Paste the shortcode in the panel.', 'blocklify-ai' ), 's', $center, $under ) : '' );
	}

	return '';
};

$p     = static function ( $kind, $text = '', $more = array() ) {
	return array( 'kind' => $kind, 'text' => $text ) + $more;
};
$box   = static function ( ...$parts ) {
	return array( 'pieces' => $parts );
};
$words = static function ( $title, $text ) use ( $p, $box ) {
	return $box( $p( 'title', $title ), $p( 'text', $text ) );
};

return array(
	'free' => array(
		'title'       => __( 'Free layout', 'blocklify-ai' ),
		'category'    => 'free',
		'description' => __( 'Boxes next to each other. In each one: titles, texts, photos, videos, lists, numbers, quotes and buttons, in any order. Only for what no other section can show.', 'blocklify-ai' ),
		'fields'      => array_merge(
			F::intro( '', '', '' ),
			array(
				'boxes'   => F::items(
					array( 'pieces' => array( 'type' => 'items', 'fields' => $part, 'default' => array(), 'max' => 12 ), 'look' => array( 'type' => 'look', 'default' => array(), 'box' => true ) ),
					array(),
					12
				),
				'columns' => array( 'type' => 'choice', 'choices' => array( 'col1', 'col2', 'col3', 'col4', 'wideleft', 'wideright' ), 'default' => 'col2' ),
				'align'   => array( 'type' => 'choice', 'choices' => array( 'left', 'center' ), 'default' => 'left' ),
				'boxed'   => array( 'type' => 'toggle', 'default' => false ),
				'middle'  => array( 'type' => 'toggle', 'default' => false ),
			)
		),
		'presets'     => array(
			'blank'   => array( __( 'Two empty boxes', 'blocklify-ai' ), __( 'Start from nothing.', 'blocklify-ai' ), array( 'boxes' => array( $box(), $box() ) ) ),
			'video'   => array( __( 'Video with text', 'blocklify-ai' ), __( 'A film, and next to it what it is about.', 'blocklify-ai' ), array( 'columns' => 'wideleft', 'middle' => true, 'boxes' => array( $box( $p( 'video' ) ), $box( $p( 'title', 'See it for yourself', array( 'size' => 'large' ) ), $p( 'text', 'Two sentences about what people see in the film, and why it is worth two minutes.' ), $p( 'button', '', array( 'button' => 'Write to us', 'button_url' => 'page:contact' ) ) ) ) ) ),
			'mixed'   => array( __( 'Photos and texts', 'blocklify-ai' ), __( 'Three columns, each with a photo and more.', 'blocklify-ai' ), array( 'columns' => 'col3', 'boxes' => array( $box( $p( 'photo', '', array( 'photo' => 'corner', 'shape' => 'tall' ) ), $p( 'title', 'First' ), $p( 'text', 'Say in one or two sentences what this is.' ) ), $box( $p( 'title', 'Second' ), $p( 'text', 'The parts of a box can stand in any order.' ), $p( 'space', '', array( 'size' => 'small' ) ), $p( 'photo', '', array( 'photo' => 'pots', 'shape' => 'tall' ) ) ), $box( $p( 'photo', '', array( 'photo' => 'lounge', 'shape' => 'tall' ) ), $p( 'title', 'Third' ), $p( 'text', 'Add, move and remove whatever you like.' ) ) ) ) ),
			'cards'   => array( __( 'Cards with lists', 'blocklify-ai' ), __( 'Boxes with a border, a list and a button.', 'blocklify-ai' ), array( 'columns' => 'col3', 'boxed' => true, 'boxes' => array( $box( $p( 'title', 'Before' ), $p( 'list', "Tell us what you need\nPick a date\nGet a price" ), $p( 'button', '', array( 'button' => 'Ask now', 'button_url' => 'page:contact' ) ) ), $box( $p( 'title', 'On the day' ), $p( 'list', "We arrive on time\nYou choose what comes first\nQuestions are welcome" ) ), $box( $p( 'title', 'Afterwards' ), $p( 'list', "Everything in writing\nA call after one week\nHelp when you need it" ) ) ) ) ),
			'numbers' => array( __( 'Numbers and a quote', 'blocklify-ai' ), __( 'Figures on one side, a voice on the other.', 'blocklify-ai' ), array( 'columns' => 'wideright', 'middle' => true, 'boxes' => array( $box( $p( 'number', '12', array( 'label' => 'years of work' ) ), $p( 'line' ), $p( 'number', '300', array( 'label' => 'finished projects' ) ) ), $box( $p( 'quote', 'Put a sentence here that somebody really said about you.', array( 'label' => 'Name, place' ) ) ) ) ) ),
			'text'    => array( __( 'Long text', 'blocklify-ai' ), __( 'One narrow column, for terms, an article or a letter.', 'blocklify-ai' ), array( 'columns' => 'col1', 'boxes' => array( $box( $p( 'title', 'A heading' ), $p( 'text', 'Write as much as you like here. Add more headings and texts below.' ), $p( 'title', 'Another heading' ), $p( 'text', 'A text of its own under every heading makes long pages easy to read.' ) ) ) ), array( 'width' => 'narrow' ) ),
		),
		'render'      => static function ( $d, $t ) use ( $draw ) {
			$center = 'center' === $d['align'];
			$titled = '' !== $d['title'];
			$boxes  = array();

			foreach ( $d['boxes'] as $i => $box ) {
				$html = '';
				$last = count( $box['pieces'] ) - 1;
				$look = $box['look'];
				$own  = isset( $look['ground'] ) ? $t->box( $look['ground'] ) : $t;
				$side = isset( $look['align'] ) ? array( 'left' => false, 'center' => true, 'right' => 'right' )[ $look['align'] ] : $center;

				foreach ( $box['pieces'] as $n => $piece ) {
					$own->part( $piece['look'] );
					$html .= Library::spot( "boxes.$i.pieces.$n" ) . $draw( $piece, $own, $side, $n === $last, ! $titled );
				}
				$own->part();

				$html    = Library::spot( "boxes.$i" ) . $html;
				$boxes[] = isset( $look['ground'] ) ? $own->filled( $html, 'clamp(22px,2.6vw,34px)' ) : ( $d['boxed'] ? $t->card( $html, 'clamp(22px,2.6vw,34px)' ) : $html );
			}

			$attrs = $d['middle'] ? array( 'vertical' => 'center' ) : array();

			if ( in_array( $d['columns'], array( 'wideleft', 'wideright' ), true ) ) {
				$sizes = 'wideleft' === $d['columns'] ? array( '62%', '38%' ) : array( '38%', '62%' );
				$html  = '';

				foreach ( array_chunk( $boxes, 2 ) as $n => $row ) {
					$columns = array();
					foreach ( $row + array( '', '' ) as $side => $inner ) {
						$columns[] = array( $inner, array( 'width' => $sizes[ $side ] ) );
					}
					$html .= Blocks::columns( $columns, $attrs + ( $n ? array( 'style' => array( 'spacing' => array( 'margin' => array( 'top' => 'var(--bk-gap,2em)' ) ) ) ) : array() ) );
				}
			} else {
				$html = Blocks::grid( $boxes, (int) substr( $d['columns'], 3 ), $attrs );
			}

			return $t->section( $t->intro( $d, $center ) . $html );
		},
	),
);
