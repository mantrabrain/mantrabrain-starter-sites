<?php
/**
 * Sections that open a page.
 *
 * @package Mantrio
 */

use Mantrio\Design\Section;
use Mantrio\Patterns\Blocks;
use Mantrio\Patterns\Fields as F;

defined( 'ABSPATH' ) || exit;

$opening = static function ( $photo ) {
	return array_merge(
		F::intro( '{tagline}', 'Good work starts with a good conversation', 'Tell visitors in one or two sentences what you do, for whom, and what makes it worth their time.' ),
		F::buttons( 'Get in touch', 'page:contact', 'See what we do', 'page:services' ),
		$photo ? array( 'photo' => F::photo( $photo ) ) : array()
	);
};

return array(
	'hero-split'  => array(
		'title'       => __( 'Words and photo side by side', 'mantrabrain-starter-sites' ),
		'category'    => 'hero',
		'description' => __( 'Title, text and two buttons next to a tall photo.', 'mantrabrain-starter-sites' ),
		'fields'      => $opening( 'lounge' ),
		'render'      => static function ( $d, $t ) {
			return $t->section(
				Blocks::columns(
					array(
						array( $t->eyebrow( $d['eyebrow'] ) . $t->title( $d['title'], 'xl', 1 ) . $t->text( $d['text'], 'l' ) . $t->buttons( $d ), array( 'width' => '54%' ) ),
						array( Blocks::image( $d['photo'], '4/5', $t->radius() ), array( 'width' => '46%' ) ),
					),
					array( 'vertical' => 'center' )
				)
			);
		},
	),
	'hero-photos' => array(
		'title'       => __( 'Words and three photos', 'mantrabrain-starter-sites' ),
		'category'    => 'hero',
		'description' => __( 'One tall photo and two square ones next to the title. For a place, a kitchen or a shop with much to see.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge( $opening( 'corner' ), array( 'photo2' => F::photo( 'pots' ), 'photo3' => F::photo( 'vases' ) ) ),
		'render'      => static function ( $d, $t ) {
			$gap    = 'clamp(12px,1.6vw,22px)';
			$small  = array_values( array_filter( array( $d['photo2'], $d['photo3'] ) ) );
			$photos = '';

			foreach ( $small as $i => $photo ) {
				$photos .= Blocks::group( Blocks::image( $photo, '1/1', $t->radius() ), array( 'style' => array( 'spacing' => array( 'margin' => array( 'top' => $i ? $gap : '0', 'bottom' => '0' ) ) ) ) );
			}

			$tall = Blocks::image( $d['photo'], $small ? '3/4' : '4/5', $t->radius() );
			$side = $tall && $photos ? Blocks::columns( array( $tall, $photos ), array( 'vertical' => 'center', 'isStackedOnMobile' => false, 'className' => 'mantrio-mosaic' ) ) : $tall . $photos;

			return $t->section(
				Blocks::columns(
					array(
						array( $t->eyebrow( $d['eyebrow'] ) . $t->title( $d['title'], 'xl', 1 ) . $t->text( $d['text'], 'l' ) . $t->buttons( $d ), array( 'width' => '46%' ) ),
						array( $side, array( 'width' => '54%' ) ),
					),
					array( 'vertical' => 'center' )
				)
			);
		},
	),
	'hero-cover'  => array(
		'title'       => __( 'Words on a large photo', 'mantrabrain-starter-sites' ),
		'category'    => 'hero',
		'description' => __( 'A photo across the whole width, with the title on it.', 'mantrabrain-starter-sites' ),
		'tone'        => 'dark',
		'cover'       => true,
		'fields'      => $opening( 'studio' ),
		'render'      => static function ( $d, $t ) {
			$words = $t->eyebrow( $d['eyebrow'], true ) . $t->title( $d['title'], 'xl', 1, true ) . $t->text( $d['text'], 'l', true ) . $t->buttons( $d, true );

			if ( ! $d['photo'] ) {
				return $t->section( $words );
			}

			$light = in_array( $t->name, array( 'light', 'soft' ), true );

			return Section::on_photo(
				$t,
				$d['photo'],
				$words,
				array(
					'overlay'   => $t->color['background'],
					'dim'       => $light ? 80 : 60,
					'height'    => 'large' === $t->design['space'] ? 760 : ( 'small' === $t->design['space'] ? 460 : 620 ),
					'align'     => 'full',
					'width'     => '820px',
					'className' => 'mantrio-section',
					'padding'   => array( 'top' => $t->space(), 'bottom' => $t->space(), 'left' => '24px', 'right' => '24px' ),
				)
			);
		},
	),
	'hero-center' => array(
		'title'       => __( 'Large title, photo below', 'mantrabrain-starter-sites' ),
		'category'    => 'hero',
		'description' => __( 'Everything in the middle, with a wide photo under it.', 'mantrabrain-starter-sites' ),
		'fields'      => $opening( 'studio' ),
		'render'      => static function ( $d, $t ) {
			$words = Blocks::group(
				$t->eyebrow( $d['eyebrow'], true ) . $t->title( $d['title'], 'xl', 1, true ) . $t->text( $d['text'], 'l', true ) . $t->buttons( $d, true ),
				array(
					'style'  => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => 'clamp(36px,5vw,64px)' ) ) ),
					'layout' => array( 'type' => 'constrained', 'contentSize' => '820px' ),
				)
			);

			return $t->section( $words . Blocks::image( $d['photo'], '21/9', $t->radius() ) );
		},
	),
	'hero-plain'  => array(
		'title'       => __( 'Only words', 'mantrabrain-starter-sites' ),
		'category'    => 'hero',
		'description' => __( 'A short opening for inner pages.', 'mantrabrain-starter-sites' ),
		'tone'        => 'soft',
		'fields'      => array_merge( F::intro( '', 'About us', 'One friendly sentence about what people find on this page.' ), F::buttons( '', '' ) ),
		'render'      => static function ( $d, $t ) {
			return $t->section(
				Blocks::group(
					$t->eyebrow( $d['eyebrow'] ) . $t->title( $d['title'], 'xl', 1 ) . $t->text( $d['text'], 'l' ) . $t->buttons( $d ),
					array( 'layout' => array( 'type' => 'constrained', 'contentSize' => '780px', 'justifyContent' => 'left' ) )
				)
			);
		},
	),
	'hero-facts'  => array(
		'title'       => __( 'Title with key numbers', 'mantrabrain-starter-sites' ),
		'category'    => 'hero',
		'description' => __( 'Opening words and three numbers that build trust.', 'mantrabrain-starter-sites' ),
		'tone'        => 'dark',
		'fields'      => array_merge(
			$opening( '' ),
			array(
				'items' => F::items(
					array( 'number' => F::text(), 'label' => F::text() ),
					array( array( '12', 'years of experience' ), array( '240', 'finished projects' ), array( '98%', 'clients who come back' ) ),
					4
				),
			)
		),
		'render'      => static function ( $d, $t ) {
			$facts = array();
			foreach ( $d['items'] as $item ) {
				$facts[] = Blocks::group(
					$t->title( $item['number'], 'l', 3, false, '4px' ) . $t->text( $item['label'], 's' ),
					array( 'style' => array( 'spacing' => array( 'padding' => array( 'top' => '22px' ) ), 'border' => array( 'top' => array( 'color' => $t->color['line'], 'width' => '1px', 'style' => 'solid' ) ) ) )
				);
			}

			return $t->section(
				Blocks::group(
					$t->eyebrow( $d['eyebrow'] ) . $t->title( $d['title'], 'xl', 1 ) . $t->text( $d['text'], 'l' ) . $t->buttons( $d ),
					array(
						'style'  => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => 'clamp(40px,6vw,80px)' ) ) ),
						'layout' => array( 'type' => 'constrained', 'contentSize' => '820px', 'justifyContent' => 'left' ),
					)
				) . Blocks::grid( $facts, max( 1, count( $facts ) ) )
			);
		},
	),
);
