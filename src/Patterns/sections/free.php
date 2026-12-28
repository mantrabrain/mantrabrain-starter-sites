<?php
/**
 * The free layout: boxes next to each other, and in each box whatever is needed, in any order.
 *
 * @package Mantrio
 */

use Mantrio\Blocks\Extra;
use Mantrio\Patterns\Blocks;
use Mantrio\Patterns\Fields as F;
use Mantrio\Patterns\Library;
use Mantrio\Patterns\Tone;

defined( 'ABSPATH' ) || exit;

$words = array( 'title', 'text', 'list', 'number', 'quote', 'answer', 'note', 'window', 'formwindow' );
$part  = array(
	'kind'       => array( 'type' => 'kind', 'choices' => array( 'text', 'title', 'photo', 'button', 'list', 'number', 'quote', 'form', 'video', 'sound', 'download', 'compare', 'icon', 'answer', 'gallery', 'note', 'stars', 'bar', 'table', 'social', 'countdown', 'map', 'share', 'way', 'window', 'formwindow', 'line', 'space', 'shortcode' ), 'default' => 'text' ),
	'question'   => F::text() + array( 'for' => array( 'answer' ) ),
	'opener'     => F::text() + array( 'for' => array( 'window', 'formwindow' ) ),
	'text'       => F::long() + array( 'for' => $words ),
	'stars'      => array( 'type' => 'choice', 'choices' => array( '5', '4', '3', '2', '1' ), 'default' => '5', 'for' => array( 'stars' ) ),
	'label'      => F::text() + array( 'for' => array( 'number', 'quote', 'note', 'stars', 'bar', 'countdown', 'share', 'sound', 'download', 'window', 'formwindow' ) ),
	'about'      => F::text() + array( 'for' => array( 'download' ), 'help' => __( 'For example: PDF, 2 MB.', 'mantrabrain-starter-sites' ) ),
	'sound'      => array( 'type' => 'address', 'media' => 'audio', 'default' => '', 'for' => array( 'sound' ) ),
	'file'       => array( 'type' => 'address', 'media' => 'any', 'default' => '', 'for' => array( 'download' ) ),
	'face'       => F::photo() + array( 'for' => array( 'quote' ) ),
	'percent'    => F::text() + array( 'for' => array( 'bar' ) ),
	'photos'     => F::items( array( 'photo' => F::photo() ), array(), 24 ) + array( 'for' => array( 'gallery' ) ),
	'across'     => array( 'type' => 'choice', 'choices' => array( 'col2', 'col3', 'col4' ), 'default' => 'col3', 'for' => array( 'gallery' ) ),
	'cells'      => F::long() + array( 'for' => array( 'table' ), 'help' => __( 'One row in each line, with | between the columns: Monday | 9 to 5', 'mantrabrain-starter-sites' ) ),
	'heads'      => array( 'type' => 'toggle', 'default' => true, 'for' => array( 'table' ) ),
	'networks'   => F::items( array( 'url' => F::url() ), array(), 12 ) + array( 'for' => array( 'social' ) ),
	'icon'       => array( 'type' => 'icon', 'default' => 'star', 'for' => array( 'icon', 'note' ) ),
	'iconlook'   => array( 'type' => 'choice', 'choices' => array( 'plain', 'disc' ), 'default' => 'plain', 'for' => array( 'icon' ) ),
	'day'        => array( 'type' => 'day', 'default' => '', 'for' => array( 'countdown' ) ),
	'clocktime'  => F::text() + array( 'for' => array( 'countdown' ), 'help' => __( 'For example 18:30. Empty is midnight.', 'mantrabrain-starter-sites' ) ),
	'finished'   => F::text() + array( 'for' => array( 'countdown' ) ),
	'place'      => F::text() + array( 'for' => array( 'map' ) ),
	'photo'      => F::photo() + array( 'for' => array( 'photo', 'compare' ) ),
	'onfirst'    => F::text() + array( 'for' => array( 'compare' ) ),
	'photo2'     => F::photo() + array( 'for' => array( 'compare' ) ),
	'onsecond'   => F::text() + array( 'for' => array( 'compare' ) ),
	'shape'      => array( 'type' => 'choice', 'choices' => array( 'wide', 'flat', 'square', 'tall', 'asitis' ), 'default' => 'wide', 'for' => array( 'photo', 'gallery', 'compare' ) ),
	'zoom'       => array( 'type' => 'toggle', 'default' => false, 'for' => array( 'photo', 'gallery' ) ),
	'button'     => F::text() + array( 'for' => array( 'button', 'form', 'formwindow', 'download' ) ),
	'button_url' => F::url() + array( 'for' => array( 'button' ) ),
	'buttonlook' => array( 'type' => 'choice', 'choices' => array( 'strong', 'quiet' ), 'default' => 'strong', 'for' => array( 'button' ) ),
	'full'       => array( 'type' => 'toggle', 'default' => false, 'for' => array( 'button' ) ),
	'video'      => array( 'type' => 'address', 'default' => '', 'for' => array( 'video' ) ),
	'ondemand'   => array(
		'type'    => 'toggle',
		'default' => true,
		'for'     => array( 'video' ),
		'help'    => __( 'For YouTube and Vimeo: nothing is sent there before a visitor starts the video, and the page opens faster.', 'mantrabrain-starter-sites' ),
		// Videos from before this choice keep their player. A part that was saved once has a look, a new one has none.
		'old'     => static function ( $d ) {
			return ! isset( $d['look'] );
		},
	),
	'filmname'   => F::text() + array( 'for' => array( 'video' ), 'if' => 'ondemand' ),
	'still'      => F::photo() + array( 'for' => array( 'video' ), 'if' => 'ondemand' ),
	'form'       => array( 'type' => 'shortcode', 'default' => '', 'for' => array( 'shortcode' ) ),
	'size'       => array( 'type' => 'choice', 'choices' => array( 'normal', 'small', 'large', 'huge' ), 'default' => 'normal', 'for' => array( 'title', 'text', 'space' ) ),
	'look'       => array( 'type' => 'look', 'default' => array() ),
);
$part += \Mantrio\Forms\Questions::fields( 'contact', array( 'form', 'formwindow' ) );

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
				'className' => trim( 'mantrio-size ' . $own ),
				'layout'    => array( 'type' => 'constrained', 'contentSize' => 'max(' . ( isset( $look['width'] ) ? $look['width'] : 100 ) . '%,120px)', 'justifyContent' => 'right' === $aside ? 'right' : ( $aside ? 'center' : 'left' ) ),
			)
		);
	};

	/** The sign of something that is still to be chosen; only the studio shows it. */
	$wait = static function ( $icon ) {
		return Blocks::group( Blocks::icon( $icon, 26 ), array( 'layout' => array( 'type' => 'flex', 'justifyContent' => 'center' ) ) ) . Blocks::space( 8 );
	};

	switch ( $p['kind'] ) {
		case 'title':
			$sizes = array( 'small' => 's', 'normal' => 'm', 'large' => 'l', 'huge' => 'xl' );

			return $t->title( $p['text'], $sizes[ $p['size'] ], in_array( $p['size'], array( 'large', 'huge' ), true ) || $is_first_title ? 2 : 3, $center );

		case 'text':
			$sizes = array( 'small' => 's', 'normal' => 'm', 'large' => 'l', 'huge' => 'l' );

			return $t->text( $p['text'], $sizes[ $p['size'] ], $center, $under );

		case 'photo':
			$shapes = array( 'wide' => '16/9', 'flat' => '4/3', 'square' => '1', 'tall' => '3/4', 'asitis' => '' );
			$html   = Blocks::image( $p['photo'], $shapes[ $p['shape'] ], $t->radius(), $p['zoom'] );

			return $html ? $narrow( $html ) . ( $gap ? Blocks::space( $gap ) : '' ) : '';

		case 'button':
			$html = $t->buttons( 'quiet' === $p['buttonlook'] ? array( 'button2' => $p['button'], 'button2_url' => $p['button_url'], 'full' => $p['full'] ) : $p, $center, '6px' );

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
			$html = $t->text( $p['text'], 'l', $center, '10px', 'heading' ) . $t->person( $p['face'], $t->small( $p['label'], 's', $center && ! $p['face'] ), true === $center );

			return $html ? Blocks::group( $html, array( 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => $under ) ) ) ) ) : '';

		case 'form':
			$html = Blocks::group( \Mantrio\Forms\Form::of_section( $p, $t->name, Library::plain( preg_replace( '/\{\{.*?\}\}/', '', $p['email'] ) ) ), array( 'style' => array( 'color' => array( 'text' => $t->color( 'heading' ) ) ) ) );

			return $is_last ? $html : $html . Blocks::space( 20 );

		case 'video':
			if ( $p['ondemand'] && Extra::film( $p['video'] ) ) {
				$name = trim( Library::plain( preg_replace( '/\{\{.*?\}\}/', '', $p['filmname'] ) ) );
				$html = Extra::markup( 'video', array( 'url' => $p['video'], 'title' => $name ), Blocks::image( $p['still'], '16/9', $t->radius() ) );

				return $narrow( Blocks::group( $html ) ) . ( $gap ? Blocks::space( $gap ) : '' );
			}
			$html = Library::is_marked() ? $t->card( $wait( 'play' ) . $t->text( esc_html( $p['video'] ? $p['video'] : __( 'Paste the address of a video in the panel.', 'mantrabrain-starter-sites' ) ), 's', true ), '20px', array( 'spacing' => array( 'padding' => array( 'top' => 'clamp(60px,13vw,170px)', 'bottom' => 'clamp(60px,13vw,170px)' ) ) ) ) : Blocks::video( $p['video'], $p['ondemand'] ? $p['still'] : null );

			return $html ? $narrow( $html ) . ( $gap ? Blocks::space( $gap ) : '' ) : '';

		case 'sound':
			$html = Blocks::sound( $p['sound'] );
			$html = Library::is_marked() && ( ! $html || false === strpos( $html, '<audio' ) ) ? $t->card( $wait( 'music' ) . $t->text( esc_html( $p['sound'] ? $p['sound'] : __( 'Choose the sound in the panel.', 'mantrabrain-starter-sites' ) ), 's', true, '0' ), '20px' ) : $html;

			return $html ? $narrow( ( $p['label'] ? $t->text( $p['label'], 'm', $center, '8px', 'heading' ) : '' ) . $html ) . ( $gap ? Blocks::space( $gap ) : '' ) : '';

		case 'download':
			if ( ! $p['file'] && ! Library::is_marked() ) {
				return '';
			}
			$t->part();
			$name = $p['label'] ? $p['label'] : esc_html( rawurldecode( wp_basename( (string) wp_parse_url( $p['file'], PHP_URL_PATH ) ) ) );
			$html = $t->text( $name, 'm', false, $p['about'] ? '2px' : '0', 'heading' ) . ( $p['about'] ? $t->text( $p['about'], 's', false, '0' ) : '' );
			$html = Blocks::row(
				Blocks::row(
					Blocks::group( Blocks::icon( 'file-down', 26 ), array( 'style' => array( 'color' => array( 'text' => $t->ink( 'accent' ) ) ) ) ) . Blocks::group( $html ),
					'left',
					array( 'nowrap' => true, 'vertical' => 'center', 'className' => 'mantrio-line', 'style' => array( 'spacing' => array( 'blockGap' => '16px' ) ) )
				) . $t->buttons( array( 'button' => $p['button'] ? $p['button'] : __( 'Download', 'mantrabrain-starter-sites' ), 'button_url' => $p['file'] ? $p['file'] : '#' ), false, '0' ),
				'space-between',
				array( 'nowrap' => true, 'vertical' => 'center', 'className' => 'mantrio-line', 'style' => array( 'spacing' => array( 'blockGap' => '16px' ) ) )
			);

			return Blocks::group( $t->card( $html, '20px' ), ( $own ? array( 'className' => $own ) : array() ) + array( 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => isset( $look['below'] ) || $is_last ? $under : '12px' ) ) ) ) );

		case 'compare':
			$t->part();
			$shapes = array( 'wide' => '16/9', 'flat' => '4/3', 'square' => '1', 'tall' => '3/4', 'asitis' => '' );
			$html   = Blocks::compare( array( array( $p['photo'], $p['onfirst'] ), array( $p['photo2'], $p['onsecond'] ) ), $shapes[ $p['shape'] ], $t->radius() );
			$html   = $html || ! Library::is_marked() ? $html : $t->text( __( 'Choose both photos in the panel.', 'mantrabrain-starter-sites' ), 's', $center );

			return $html ? $narrow( $html ) . ( $gap ? Blocks::space( $gap ) : '' ) : '';

		case 'icon':
			$size = isset( $look['size'] ) ? $look['size'] : ( 'disc' === $p['iconlook'] ? 56 : 40 );

			return Blocks::row(
				Blocks::icon( $p['icon'], $size, trim( ( 'disc' === $p['iconlook'] ? 'mantrio-pic-disc ' : '' ) . $own ) ),
				true === $aside ? 'center' : ( $aside ? 'right' : 'left' ),
				array( 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => $under ) ), 'color' => array( 'text' => $t->ink( 'accent' ) ) ) )
			);

		case 'answer':
			$t->part();

			return '' === $p['question'] ? '' : Blocks::details(
				$p['question'],
				$t->text( $p['text'], 'm', false, '0' ),
				array(
					'spacing'    => array( 'padding' => array( 'top' => '18px', 'bottom' => '18px' ), 'margin' => array( 'top' => '0', 'bottom' => '0' ) ),
					'border'     => array( 'bottom' => array( 'color' => $t->color( 'line' ), 'width' => '1px', 'style' => 'solid' ) ),
					'color'      => array( 'text' => $t->color( 'heading' ) ),
					'typography' => array( 'fontSize' => '18px', 'fontWeight' => '600' ),
				)
			);

		case 'gallery':
			$shapes = array( 'wide' => '16/9', 'flat' => '4/3', 'square' => '1', 'tall' => '3/4', 'asitis' => '' );
			$html   = Blocks::gallery( array_column( $p['photos'], 'photo' ), (int) substr( $p['across'], 3 ), $shapes[ $p['shape'] ], $t->radius(), $p['zoom'] );
			$html   = $html || ! Library::is_marked() ? $html : $t->text( __( 'Add photos in the panel.', 'mantrabrain-starter-sites' ), 's', $center );

			return $html ? $narrow( $html ) . ( $gap ? Blocks::space( $gap ) : '' ) : '';

		case 'note':
			$t->part();
			$html = $t->text( $p['label'], 'm', false, '2px', 'heading' ) . $t->text( $p['text'], 's', false, '0' );

			return $html ? Blocks::group(
				$t->card(
					Blocks::row(
						Blocks::group( Blocks::icon( $p['icon'], 24 ), array( 'style' => array( 'color' => array( 'text' => $t->ink( 'accent' ) ) ) ) ) . Blocks::group( $html ),
						'left',
						array( 'nowrap' => true, 'vertical' => 'top', 'className' => 'mantrio-line', 'style' => array( 'spacing' => array( 'blockGap' => '14px' ) ) )
					),
					'20px'
				),
				( $own ? array( 'className' => $own ) : array() ) + array( 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => $under ) ) ) )
			) : '';

		case 'stars':
			$html = Blocks::paragraph(
				str_repeat( '★', (int) $p['stars'] ) . str_repeat( '☆', 5 - (int) $p['stars'] ),
				( $own ? array( 'className' => $own ) : array() ) + array(
					'center' => $aside,
					'style'  => array(
						'spacing'    => array( 'margin' => array( 'top' => '0', 'bottom' => '2px' ) ),
						'color'      => array( 'text' => $t->ink( 'accent' ) ),
						'typography' => array( 'fontSize' => $t->size( '24px' ), 'letterSpacing' => '3px', 'lineHeight' => '1.3' ),
					),
				)
			);
			$t->part( array_diff_key( $look, array( 'size' => 1, 'color' => 1 ) ) );

			return Blocks::group( $html . $t->small( $p['label'], 's', $center ), array( 'className' => 'mantrio-rating', 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => $under ) ) ) ) );

		case 'bar':
			$t->part();
			$part  = max( 2, min( 100, (int) preg_replace( '/\D.*$/', '', ltrim( Library::plain( preg_replace( '/\{\{.*?\}\}/', '', $p['percent'] ) ) ) ) ) );
			$thick = static function ( $color, $inner, $more = array() ) {
				$pad = $inner ? '0' : '5px';

				return Blocks::group( $inner, $more + array( 'style' => array( 'spacing' => array( 'padding' => array( 'top' => $pad, 'bottom' => $pad ), 'margin' => array( 'top' => '0', 'bottom' => '0' ) ), 'border' => array( 'radius' => '99px' ), 'color' => array( 'background' => $color ) ) ) );
			};

			return Blocks::group(
				Blocks::row( $t->text( $p['label'], 's', false, '0', 'heading' ) . $t->text( $p['percent'], 's', false, '0' ), 'space-between', array( 'nowrap' => true, 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => '8px' ) ) ) ) )
				. $thick( $t->color( 'line' ), $thick( $t->color( 'accent' ), '' ), array( 'layout' => array( 'type' => 'constrained', 'contentSize' => $part . '%', 'justifyContent' => 'left' ) ) ),
				array( 'className' => trim( 'mantrio-level ' . $own ) ) + array( 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => $under ) ) ) )
			);

		case 'table':
			$rows = array();
			foreach ( explode( '<br>', preg_replace( '/\{\{mantrio:.*?\}\}|\{\{\/mantrio\}\}/', '', $p['cells'] ) ) as $line ) {
				if ( '' !== trim( $line ) ) {
					$rows[] = array_map( 'trim', array_slice( explode( '|', $line ), 0, 8 ) );
				}
			}
			$html = Blocks::table( $rows, $p['heads'], $t->ink( 'text' ) );
			$html = $html || ! Library::is_marked() ? $html : $t->text( __( 'Write the rows in the panel.', 'mantrabrain-starter-sites' ), 's', $center );

			return $html ? Blocks::group( $html, ( $own ? array( 'className' => $own ) : array() ) + array( 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => $under ) ) ) ) ) : '';

		case 'social':
			$html = Blocks::social( array_column( $p['networks'], 'url' ), $t->ink( 'heading' ), true === $aside ? 'center' : ( $aside ? 'right' : 'left' ) );
			$html = $html || ! Library::is_marked() ? $html : $t->text( __( 'Paste the addresses of your pages in the panel.', 'mantrabrain-starter-sites' ), 's', $center );

			return $html ? Blocks::group( $html, ( $own ? array( 'className' => $own ) : array() ) + array( 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => $under ) ) ) ) ) : '';

		case 'countdown':
		case 'map':
		case 'share':
			$t->part();
			$say  = static function ( $text ) {
				return trim( preg_replace( '/\{\{.*?\}\}/', '', $text ) );
			};
			$side = true === $aside ? 'center' : ( $aside ? 'right' : '' );
			$data = array( 'textAlign' => $side, 'label' => $say( $p['label'] ) );

			if ( 'countdown' === $p['kind'] ) {
				$data += array( 'day' => $p['day'], 'time' => $say( $p['clocktime'] ), 'done' => $say( $p['finished'] ), 'note' => Extra::note( $p['day'], Library::plain( $data['label'] ) ) );
			} elseif ( 'map' === $p['kind'] ) {
				$place = Library::plain( str_replace( '<br>', ' ', $say( $p['place'] ) ) );
				$data  = array( 'address' => $place, 'link' => $place ? Extra::map_url( $place ) : '' );
			}

			return Blocks::group( Extra::markup( $p['kind'], $data ), ( $own ? array( 'className' => $own ) : array() ) + array( 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => $under ) ), 'color' => array( 'text' => $t->ink( 'heading' ) ) ) ) );

		case 'way':
			$t->part();

			return Blocks::group( Blocks::block( 'mantrio/way', array_filter( array( 'textAlign' => true === $aside ? 'center' : ( $aside ? 'right' : '' ) ) ) ), ( $own ? array( 'className' => $own ) : array() ) + array( 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => $under ) ), 'color' => array( 'text' => $t->ink( 'text' ) ) ) ) );

		case 'window':
		case 'formwindow':
			$t->part();
			$words = $t->title( $p['label'], 's', 2, false, $p['text'] || 'formwindow' === $p['kind'] ? '10px' : '0' ) . $t->text( $p['text'], 'm', false, 'formwindow' === $p['kind'] ? '20px' : '0' );

			if ( 'formwindow' === $p['kind'] ) {
				$words .= Blocks::group( \Mantrio\Forms\Form::of_section( $p, $t->name, Library::plain( preg_replace( '/\{\{.*?\}\}/', '', $p['email'] ) ) ), array( 'style' => array( 'color' => array( 'text' => $t->color( 'heading' ) ) ) ) );
			}
			if ( '' === trim( $words ) || '' === trim( $p['opener'] ) ) {
				return '';
			}
			$html = Blocks::block( 'mantrio/window', array_filter( array( 'name' => trim( preg_replace( '/\{\{.*?\}\}/', '', Library::plain( $p['label'] ) ) ), 'shown' => Library::is_marked() ) ), trim( $t->buttons( array( 'button' => $p['opener'], 'button_url' => '#' ), $aside, '0' ) . $t->filled( $words, 'clamp(22px,4vw,36px)' ) ) );

			return $html . ( $gap ? Blocks::space( $gap ) : '' );

		case 'line':
			return Blocks::line( $t->color( 'line' ) );

		case 'space':
			$sizes = array( 'small' => 20, 'normal' => 44, 'large' => 88, 'huge' => 88 );

			return Blocks::space( $sizes[ $p['size'] ] );

		case 'shortcode':
			return $p['form'] ? Blocks::plugin( $p['form'] ) : ( Library::is_marked() ? $t->text( __( 'Choose the form in the panel.', 'mantrabrain-starter-sites' ), 's', $center, $under ) : '' );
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

$look  = static function ( $box, $look ) {
	return $box + array( 'look' => $look );
};
$tile  = static function ( $title, $photo, $span ) use ( $p, $box, $look ) {
	return $look( $box( $p( 'title', $title ), $p( 'button', '', array( 'button' => 'Have a look', 'button_url' => 'page:contact' ) ) ), array( 'span' => $span, 'photo' => $photo, 'ground' => 'dark', 'high' => 340, 'at' => 'bottom', 'whole' => true ) );
};

return array(
	'free' => array(
		// One part alone, for the blocks of the editor.
		'part'        => $draw,
		'title'       => __( 'Free layout', 'mantrabrain-starter-sites' ),
		'category'    => 'free',
		'description' => __( 'Boxes next to each other. In each one: titles, texts, photos, galleries, videos, sound, files to download, two photos to compare, lists, tables, icons, notes, stars, bars, questions, numbers, quotes, networks and buttons, in any order. Only for what no other section can show.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge(
			F::intro( '', '', '' ),
			array(
				'boxes'   => F::items(
					array( 'pieces' => array( 'type' => 'items', 'fields' => $part, 'default' => array(), 'max' => 12 ), 'look' => array( 'type' => 'look', 'default' => array(), 'box' => true ) ),
					array(),
					12
				),
				'columns' => array( 'type' => 'choice', 'choices' => array( 'col1', 'col2', 'col3', 'col4', 'wideleft', 'wideright', 'swipe', 'swipeone' ), 'default' => 'col2' ),
				'align'   => array( 'type' => 'choice', 'choices' => array( 'left', 'center' ), 'default' => 'left' ),
				'boxed'   => array( 'type' => 'toggle', 'default' => false ),
				'middle'  => array( 'type' => 'toggle', 'default' => false ),
			)
		),
		'presets'     => array(
			'blank'   => array( __( 'Two empty boxes', 'mantrabrain-starter-sites' ), __( 'Start from nothing.', 'mantrabrain-starter-sites' ), array( 'boxes' => array( $box(), $box() ) ) ),
			'video'   => array( __( 'Video with text', 'mantrabrain-starter-sites' ), __( 'A film, and next to it what it is about.', 'mantrabrain-starter-sites' ), array( 'columns' => 'wideleft', 'middle' => true, 'boxes' => array( $box( $p( 'video' ) ), $box( $p( 'title', 'See it for yourself', array( 'size' => 'large' ) ), $p( 'text', 'Two sentences about what people see in the film, and why it is worth two minutes.' ), $p( 'button', '', array( 'button' => 'Write to us', 'button_url' => 'page:contact' ) ) ) ) ) ),
			'mixed'   => array( __( 'Photos and texts', 'mantrabrain-starter-sites' ), __( 'Three columns, each with a photo and more.', 'mantrabrain-starter-sites' ), array( 'columns' => 'col3', 'boxes' => array( $box( $p( 'photo', '', array( 'photo' => 'corner', 'shape' => 'tall' ) ), $p( 'title', 'First' ), $p( 'text', 'Say in one or two sentences what this is.' ) ), $box( $p( 'title', 'Second' ), $p( 'text', 'The parts of a box can stand in any order.' ), $p( 'space', '', array( 'size' => 'small' ) ), $p( 'photo', '', array( 'photo' => 'pots', 'shape' => 'tall' ) ) ), $box( $p( 'photo', '', array( 'photo' => 'lounge', 'shape' => 'tall' ) ), $p( 'title', 'Third' ), $p( 'text', 'Add, move and remove whatever you like.' ) ) ) ) ),
			'cards'   => array( __( 'Cards with lists', 'mantrabrain-starter-sites' ), __( 'Boxes with a border, a list and a button.', 'mantrabrain-starter-sites' ), array( 'columns' => 'col3', 'boxed' => true, 'boxes' => array( $box( $p( 'title', 'Before' ), $p( 'list', "Tell us what you need\nPick a date\nGet a price" ), $p( 'button', '', array( 'button' => 'Ask now', 'button_url' => 'page:contact' ) ) ), $box( $p( 'title', 'On the day' ), $p( 'list', "We arrive on time\nYou choose what comes first\nQuestions are welcome" ) ), $box( $p( 'title', 'Afterwards' ), $p( 'list', "Everything in writing\nA call after one week\nHelp when you need it" ) ) ) ) ),
			'numbers' => array( __( 'Numbers and a quote', 'mantrabrain-starter-sites' ), __( 'Figures on one side, a voice on the other.', 'mantrabrain-starter-sites' ), array( 'columns' => 'wideright', 'middle' => true, 'boxes' => array( $box( $p( 'number', '12', array( 'label' => 'years of work' ) ), $p( 'line' ), $p( 'number', '300', array( 'label' => 'finished projects' ) ) ), $box( $p( 'quote', 'Put a sentence here that somebody really said about you.', array( 'label' => 'Name, place' ) ) ) ) ) ),
			'bento'   => array(
				__( 'Boxes of every size', 'mantrabrain-starter-sites' ),
				__( 'A large photo, small boxes beside and below it. Pull their edges to change the widths.', 'mantrabrain-starter-sites' ),
				array(
					'boxes' => array(
						$look( $box( $p( 'title', 'The most important thing first', array( 'size' => 'large' ) ), $p( 'text', 'One sentence that makes people want to know more.' ), $p( 'button', '', array( 'button' => 'Read more', 'button_url' => 'page:contact' ) ) ), array( 'span' => 7, 'photo' => 'tower', 'ground' => 'dark', 'high' => 440, 'at' => 'bottom' ) ),
						$look( $box( $p( 'number', '98%', array( 'label' => 'of our customers come back' ) ) ), array( 'span' => 5, 'ground' => 'brand', 'at' => 'middle' ) ),
						$look( $box( $p( 'icon', '', array( 'icon' => 'shield-check', 'iconlook' => 'disc' ) ), $p( 'title', 'Safe with us' ), $p( 'text', 'Say what people do not have to worry about.' ) ), array( 'under' => true, 'ground' => 'soft' ) ),
						$look( $box( $p( 'icon', '', array( 'icon' => 'clock' ) ), $p( 'title', 'On time' ), $p( 'text', 'A short promise that you keep.' ) ), array( 'span' => 4, 'line' => 'thin' ) ),
						$look( $box( $p( 'icon', '', array( 'icon' => 'heart' ) ), $p( 'title', 'Made with care' ), $p( 'text', 'What makes your work different.' ) ), array( 'span' => 4, 'line' => 'thin' ) ),
						$look( $box( $p( 'icon', '', array( 'icon' => 'map-pin' ) ), $p( 'title', 'Close to you' ), $p( 'text', 'Where people find you, and when.' ) ), array( 'span' => 4, 'line' => 'thin' ) ),
					),
				),
				array( 'hover' => 'lift' ),
			),
			'slides'  => array(
				__( 'Slider with photos', 'mantrabrain-starter-sites' ),
				__( 'One large photo after the other, with a title and a button on each. Any part can stand in it.', 'mantrabrain-starter-sites' ),
				array(
					'columns' => 'swipeone', 'boxes' => array_map(
						static function ( $slide ) use ( $p, $box, $look ) {
							return $look( $box( $p( 'title', $slide[0], array( 'size' => 'huge' ) ), $p( 'text', $slide[1], array( 'size' => 'large' ) ), $p( 'button', '', array( 'button' => 'Have a look', 'button_url' => 'page:contact' ) ) ), array( 'photo' => $slide[2], 'ground' => 'dark', 'high' => 520, 'at' => 'bottom' ) );
						},
						array( array( 'What you are proud of', 'One sentence that makes people want to see more.', 'lounge' ), array( 'Something new', 'Say what it is, and for whom.', 'studio' ), array( 'A place to come to', 'Where you are, and when you are there.', 'corner' ) )
					),
				),
			),
			'tiles'   => array(
				__( 'Photos with words on them', 'mantrabrain-starter-sites' ),
				__( 'Each photo is a link. Good for areas, rooms or subjects.', 'mantrabrain-starter-sites' ),
				array( 'boxes' => array( $tile( 'First subject', 'lounge', 5 ), $tile( 'Second subject', 'corner', 7 ), $tile( 'Third subject', 'pots', 7 ), $tile( 'Fourth subject', 'library', 5 ) ) ),
				array( 'hover' => 'zoom' ),
			),
			'icons'   => array(
				__( 'Small pictures and texts', 'mantrabrain-starter-sites' ),
				__( 'Three reasons, each with an icon.', 'mantrabrain-starter-sites' ),
				array( 'columns' => 'col3', 'boxes' => array( $box( $p( 'icon', '', array( 'icon' => 'sparkles', 'iconlook' => 'disc' ) ), $p( 'title', 'First reason' ), $p( 'text', 'Say in one or two sentences what people get.' ) ), $box( $p( 'icon', '', array( 'icon' => 'users', 'iconlook' => 'disc' ) ), $p( 'title', 'Second reason' ), $p( 'text', 'Write it as you would say it to a customer.' ) ), $box( $p( 'icon', '', array( 'icon' => 'leaf', 'iconlook' => 'disc' ) ), $p( 'title', 'Third reason' ), $p( 'text', 'Three reasons are enough. More are not read.' ) ) ) ),
			),
			'answers' => array(
				__( 'Photo with questions', 'mantrabrain-starter-sites' ),
				__( 'A photo, and beside it answers that open with a click.', 'mantrabrain-starter-sites' ),
				array( 'columns' => 'col2', 'middle' => true, 'boxes' => array( $box( $p( 'photo', '', array( 'photo' => 'studio', 'shape' => 'flat' ) ) ), $box( $p( 'title', 'Before you ask', array( 'size' => 'large' ) ), $p( 'answer', 'Answer in two or three sentences.', array( 'question' => 'How do we begin?' ) ), $p( 'answer', 'Say it plainly, with a number if you can.', array( 'question' => 'What does it cost?' ) ), $p( 'answer', 'Name the usual time.', array( 'question' => 'How long does it take?' ) ) ) ) ),
			),
			'gallery' => array(
				__( 'Photos with a few words', 'mantrabrain-starter-sites' ),
				__( 'A small gallery, and beside it what it shows.', 'mantrabrain-starter-sites' ),
				array( 'columns' => 'wideright', 'middle' => true, 'boxes' => array( $box( $p( 'title', 'A look around', array( 'size' => 'large' ) ), $p( 'text', 'Two sentences about what people see in the photos.' ), $p( 'button', '', array( 'button' => 'Come and see', 'button_url' => 'page:contact' ) ) ), $box( $p( 'gallery', '', array( 'across' => 'col3', 'shape' => 'square', 'photos' => array( array( 'photo' => 'lounge' ), array( 'photo' => 'corner' ), array( 'photo' => 'pots' ), array( 'photo' => 'library' ), array( 'photo' => 'studio' ), array( 'photo' => 'tower' ) ) ) ) ) ) ),
			),
			'table'   => array(
				__( 'Table with a note', 'mantrabrain-starter-sites' ),
				__( 'Rows and columns, such as sizes, times or prices.', 'mantrabrain-starter-sites' ),
				array( 'columns' => 'wideleft', 'boxes' => array( $box( $p( 'title', 'At a glance', array( 'size' => 'large' ) ), $p( 'table', '', array( 'heads' => true, 'cells' => "What | How long | Price\nFirst talk | 30 minutes | Free\nHalf a day | 4 hours | On request\nFull day | 8 hours | On request" ) ) ), $box( $p( 'note', 'What people should know before they decide.', array( 'label' => 'Good to know', 'icon' => 'lightbulb' ) ), $p( 'stars', '', array( 'stars' => '5', 'label' => 'Your real rating, and where it stands' ) ) ) ) ),
			),
			'bars'    => array(
				__( 'Text with bars', 'mantrabrain-starter-sites' ),
				__( 'Shares and progress, drawn as bars.', 'mantrabrain-starter-sites' ),
				array( 'columns' => 'col2', 'middle' => true, 'boxes' => array( $box( $p( 'title', 'Where your money goes', array( 'size' => 'large' ) ), $p( 'text', 'Say in two sentences what the numbers mean.' ) ), $box( $p( 'bar', '', array( 'label' => 'First share', 'percent' => '60%' ) ), $p( 'bar', '', array( 'label' => 'Second share', 'percent' => '30%' ) ), $p( 'bar', '', array( 'label' => 'Third share', 'percent' => '10%' ) ) ) ) ),
			),
			'videos'  => array(
				__( 'Several videos', 'mantrabrain-starter-sites' ),
				__( 'Films next to each other, each with a title.', 'mantrabrain-starter-sites' ),
				array( 'columns' => 'col3', 'boxes' => array( $box( $p( 'video' ), $p( 'title', 'First film' ), $p( 'text', 'What people see in it.' ) ), $box( $p( 'video' ), $p( 'title', 'Second film' ), $p( 'text', 'What people see in it.' ) ), $box( $p( 'video' ), $p( 'title', 'Third film' ), $p( 'text', 'What people see in it.' ) ) ) ),
			),
			'sound'   => array(
				__( 'Episodes to listen to', 'mantrabrain-starter-sites' ),
				__( 'For a podcast, music or a talk.', 'mantrabrain-starter-sites' ),
				array( 'title' => 'Listen', 'columns' => 'col1', 'boxed' => true, 'boxes' => array( $box( $p( 'title', 'Name of the newest episode' ), $p( 'text', 'One or two sentences about what you talk about.' ), $p( 'sound' ) ), $box( $p( 'title', 'The one before' ), $p( 'text', 'One or two sentences about what you talk about.' ), $p( 'sound' ) ) ) ),
			),
			'files'   => array(
				__( 'Files to download', 'mantrabrain-starter-sites' ),
				__( 'Brochures, forms, menus, notices.', 'mantrabrain-starter-sites' ),
				array( 'columns' => 'wideright', 'boxes' => array( $box( $p( 'title', 'Files', array( 'size' => 'large' ) ), $p( 'text', 'Everything to print or to keep.' ) ), $box( $p( 'download', '', array( 'label' => 'Application form', 'about' => 'PDF' ) ), $p( 'download', '', array( 'label' => 'Prices', 'about' => 'PDF' ) ), $p( 'download', '', array( 'label' => 'Rules of the house', 'about' => 'PDF' ) ) ) ) ),
			),
			'compare' => array(
				__( 'Before and after', 'mantrabrain-starter-sites' ),
				__( 'Two photos on top of each other, with a line to pull.', 'mantrabrain-starter-sites' ),
				array( 'columns' => 'wideleft', 'middle' => true, 'boxes' => array( $box( $p( 'compare', '', array( 'photo' => 'corner', 'photo2' => 'lounge', 'onfirst' => 'Before', 'onsecond' => 'After', 'shape' => 'flat' ) ) ), $box( $p( 'title', 'See the difference', array( 'size' => 'large' ) ), $p( 'text', 'Say what was done, and how long it took. Use two photos taken from the same place.' ), $p( 'button', '', array( 'button' => 'Ask for yours', 'button_url' => 'page:contact' ) ) ) ) ),
			),
			'goal'    => array(
				__( 'Donations with a goal', 'mantrabrain-starter-sites' ),
				__( 'What the money is for, how far you are, and a button to give.', 'mantrabrain-starter-sites' ),
				array( 'columns' => 'col2', 'middle' => true, 'boxes' => array( $box( $p( 'photo', '', array( 'photo' => 'studio', 'shape' => 'flat' ) ) ), $box( $p( 'title', 'Help us reach our goal', array( 'size' => 'large' ) ), $p( 'text', 'Say in two sentences what the money pays for, and who gets help.' ), $p( 'bar', '', array( 'label' => 'Sum so far, and the sum you need', 'percent' => '40%' ) ), $p( 'list', 'What a small gift pays for<br>What a larger gift pays for<br>What a gift every month pays for' ), $p( 'button', '', array( 'button' => 'Give now', 'button_url' => 'page:contact' ) ) ) ) ),
			),
			'countdown' => array(
				__( 'Countdown to a day', 'mantrabrain-starter-sites' ),
				__( 'For an opening, an event or a wedding.', 'mantrabrain-starter-sites' ),
				array( 'columns' => 'col1', 'align' => 'center', 'boxes' => array( $box( $p( 'title', 'We open soon', array( 'size' => 'large' ) ), $p( 'text', 'Say what begins on this day, and why people should be there.' ), $p( 'countdown', '', array( 'day' => gmdate( 'Y-m-d', time() + 30 * DAY_IN_SECONDS ), 'finished' => 'We are open' ) ), $p( 'button', '', array( 'button' => 'Tell me when it starts', 'button_url' => 'page:contact' ) ) ) ) ),
			),
			'window'  => array(
				__( 'Window with a form', 'mantrabrain-starter-sites' ),
				__( 'A few words and a button. The form opens over the page.', 'mantrabrain-starter-sites' ),
				array( 'columns' => 'col1', 'align' => 'center', 'boxes' => array( $box( $p( 'title', 'Ask us anything', array( 'size' => 'large' ) ), $p( 'text', 'Say what people can write to you about, and how fast you answer.' ), $p( 'formwindow', '', array( 'opener' => 'Write to us', 'label' => 'What can we do for you?' ) ) ) ) ),
			),
			'links'   => array(
				__( 'Page of links', 'mantrabrain-starter-sites' ),
				__( 'One address for your profile on Instagram, TikTok or YouTube.', 'mantrabrain-starter-sites' ),
				array( 'columns' => 'col1', 'align' => 'center', 'boxes' => array( $box( $p( 'title', 'Your name', array( 'size' => 'large' ) ), $p( 'text', 'What you do, in one line.' ), $p( 'button', '', array( 'button' => 'Write to me', 'button_url' => 'page:contact', 'full' => true ) ), $p( 'button', '', array( 'button' => 'My newest work', 'button_url' => 'page:home', 'full' => true ) ), $p( 'button', '', array( 'button' => 'About me', 'button_url' => 'page:about', 'full' => true ) ), $p( 'space', '', array( 'size' => 'small' ) ), $p( 'social', '', array( 'networks' => array( array( 'url' => 'https://instagram.com/' ), array( 'url' => 'https://youtube.com/' ) ) ) ) ) ) ),
				array( 'max' => 480 ),
			),
			'text'    => array( __( 'Long text', 'mantrabrain-starter-sites' ), __( 'One narrow column, for terms, an article or a letter.', 'mantrabrain-starter-sites' ), array( 'columns' => 'col1', 'boxes' => array( $box( $p( 'title', 'A heading' ), $p( 'text', 'Write as much as you like here. Add more headings and texts below.' ), $p( 'title', 'Another heading' ), $p( 'text', 'A text of its own under every heading makes long pages easy to read.' ) ) ) ), array( 'width' => 'narrow' ) ),
		),
		'render'      => static function ( $d, $t ) use ( $draw ) {
			$center = 'center' === $d['align'];
			$titled = '' !== $d['title'];
			$widths = array( 'col1' => array( 12 ), 'col2' => array( 6 ), 'col3' => array( 4 ), 'col4' => array( 3 ), 'wideleft' => array( 8, 4 ), 'wideright' => array( 4, 8 ) );
			$swipe  = in_array( $d['columns'], array( 'swipe', 'swipeone' ), true );
			$widths = $swipe ? array( 12 ) : $widths[ $d['columns'] ];
			$places = array();
			$own    = false;
			$turn   = 0;

			foreach ( $d['boxes'] as $i => $box ) {
				$look    = $t->named( $box['look'] );
				$photo   = isset( $look['photo'] ) ? array_intersect_key( $look, array( 'veil' => 1 ) ) + array( 'kind' => 'photo', 'photo' => $look['photo'], 'x' => isset( $look['x'] ) ? $look['x'] : 50, 'y' => isset( $look['y'] ) ? $look['y'] : 50 ) : null;
				$has_own = isset( $look['ground'] ) || $photo;
				$tone    = $has_own ? $t->box( isset( $look['ground'] ) ? $look['ground'] : '', $photo ) : $t;
				$side    = isset( $look['align'] ) ? array( 'left' => false, 'center' => true, 'right' => 'right' )[ $look['align'] ] : $center;
				$spot    = Library::spot( "boxes.$i" );
				$parts   = array();

				foreach ( $box['pieces'] as $n => $piece ) {
					// What stands beside another part ends the line with it.
					$next = isset( $box['pieces'][ $n + 1 ]['look']['beside'] );
					$tone->part( $piece['look'] );
					$html = $draw( $piece, $tone, $side, $n === count( $box['pieces'] ) - 1 || $next || isset( $piece['look']['beside'] ), ! $titled );
					$html = $html ? Library::spot( "boxes.$i.pieces.$n" ) . $html : '';

					if ( isset( $piece['look']['beside'] ) && $parts ) {
						$parts[ count( $parts ) - 1 ][] = $html;
					} else {
						$parts[] = array( $html );
					}
				}
				$tone->part();

				$html = '';
				foreach ( $parts as $n => $line ) {
					$line  = array_filter( $line );
					$html .= count( $line ) < 2 ? implode( '', $line ) : Blocks::row( implode( '', $line ), true === $side ? 'center' : ( $side ? 'right' : 'left' ), array( 'nowrap' => true, 'vertical' => 'center', 'className' => 'mantrio-line', 'style' => array( 'spacing' => array( 'blockGap' => '16px', 'margin' => array( 'top' => '0', 'bottom' => $n === count( $parts ) - 1 ? '0' : '18px' ) ) ) ) );
				}

				$is_box   = $d['boxed'] || $has_own || isset( $look['line'] ) || isset( $look['shade'] );
				$is_under = isset( $look['under'] ) && $places;
				$class    = trim( Tone::part_classes( array_intersect_key( $look, array( 'hide' => 1 ) ) ) . ( isset( $look['first'] ) ? ' mantrio-m-first' : '' ) );
				$own      = $own || isset( $look['span'] ) || $is_under || $class;
				$places[] = array(
					'html'  => $is_box ? $tone->shaped( $html, $look, $has_own, $spot ) : $spot . $html,
					'span'  => isset( $look['span'] ) ? $look['span'] : $widths[ $turn % count( $widths ) ],
					'under' => $is_under,
					'half'  => isset( $look['half'] ),
					'class' => $class,
				);
				$turn    += $is_under ? 0 : 1;
			}
			$boxes = array_column( $places, 'html' );

			if ( $swipe ) {
				// What stands below another box stays below it, in the same step.
				$steps = array();
				foreach ( $places as $place ) {
					if ( $place['under'] ) {
						$steps[ count( $steps ) - 1 ][0] .= Blocks::space( 24 ) . $place['html'];
					} else {
						$steps[] = array( $place['html'], $place['class'] );
					}
				}

				return $t->section( $t->intro( $d, $center ) . Blocks::slides( $steps, 'swipeone' === $d['columns'] ? 'one' : '' ) );
			}

			$attrs = $d['middle'] ? array( 'vertical' => 'center' ) : array();

			if ( $own ) {
				$html = Blocks::mosaic( $places, $attrs );
			} elseif ( in_array( $d['columns'], array( 'wideleft', 'wideright' ), true ) ) {
				$sizes = 'wideleft' === $d['columns'] ? array( '62%', '38%' ) : array( '38%', '62%' );
				$html  = '';

				foreach ( array_chunk( $boxes, 2 ) as $n => $row ) {
					$columns = array();
					foreach ( $row + array( '', '' ) as $side => $inner ) {
						$columns[] = array( $inner, array( 'width' => $sizes[ $side ] ) );
					}
					$html .= Blocks::columns( $columns, $attrs + ( $n ? array( 'style' => array( 'spacing' => array( 'margin' => array( 'top' => 'var(--mantrio-gap,2em)' ) ) ) ) : array() ) );
				}
			} else {
				$html = Blocks::grid( $boxes, (int) substr( $d['columns'], 3 ), $attrs + array( 'as_set' => true ) );
			}

			return $t->section( $t->intro( $d, $center ) . $html );
		},
	),
);
