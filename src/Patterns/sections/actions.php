<?php
/**
 * Sections that lead to contact, news or the next step.
 *
 * @package Mantrio
 */

use Mantrio\Patterns\Blocks;
use Mantrio\Patterns\Fields as F;

defined( 'ABSPATH' ) || exit;

$contact = array(
	'phone'   => F::text( '{phone}' ),
	'email'   => F::text( '{email}' ),
	'address' => F::long( '{address}' ),
	'hours'   => F::long( '{hours}' ),
);

$ways = static function ( $d, $t ) {
	$names = \Mantrio\Patterns\Fields::labels();
	$list  = array();

	foreach ( array( 'phone', 'email', 'address', 'hours' ) as $way ) {
		if ( '' === $d[ $way ] ) {
			continue;
		}

		$value = $d[ $way ];
		$plain = trim( preg_replace( '/\{\{.*?\}\}/', '', wp_strip_all_tags( $value ) ) );

		if ( 'email' === $way && is_email( $plain ) ) {
			$value = '<a href="mailto:' . esc_attr( $plain ) . '">' . $value . '</a>';
		} elseif ( 'phone' === $way ) {
			$value = '<a href="tel:' . esc_attr( \Mantrio\Lists\Values::dial( $plain ) ) . '">' . $value . '</a>';
		} elseif ( 'hours' === $way ) {
			$value = \Mantrio\Patterns\Glue::days( $value );
		}

		$list[] = $t->text( esc_html( $names[ $way ] ), 's', false, '4px' ) . $t->text( $value, 'l', false, '0', 'heading' );
	}

	return $list;
};

$banner = array_merge( F::intro( '', 'Ready when you are', 'Tell us about your plans. We answer within one working day.' ), F::buttons( 'Get in touch', 'page:contact', '', '' ) );

return array(
	'contact-details' => array(
		'title'       => __( 'Ways to reach you', 'mantrabrain-starter-sites' ),
		'category'    => 'contact',
		'description' => __( 'Phone, email, address and hours. They come from the facts of your site.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge( F::intro( 'Contact', 'Say hello', 'Call, write or simply come by.' ), $contact, array( 'form' => array( 'type' => 'shortcode', 'default' => '' ) ) ),
		'render'      => static function ( $d, $t ) use ( $ways ) {
			$list = $ways( $d, $t );

			if ( ! $d['form'] ) {
				return $t->section( $t->intro( $d ) . ( $list ? Blocks::grid( $list, min( 4, count( $list ) ) ) : '' ) );
			}

			$html = '';
			foreach ( $list as $way ) {
				$html .= Blocks::group( $way, array( 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => '22px' ) ) ) ) );
			}

			return $t->section(
				Blocks::columns(
					array(
						array( $t->eyebrow( $d['eyebrow'] ) . $t->title( $d['title'] ) . $t->text( $d['text'], 'l', false, '32px' ) . $html, array( 'width' => '44%' ) ),
						array( $t->card( Blocks::plugin( $d['form'] ), '30px' ), array( 'width' => '56%' ) ),
					)
				)
			);
		},
	),
	'contact-photo'   => array(
		'title'       => __( 'Contact next to a photo', 'mantrabrain-starter-sites' ),
		'category'    => 'contact',
		'description' => __( 'Your place on the photo, and how to find it.', 'mantrabrain-starter-sites' ),
		'tone'        => 'soft',
		'fields'      => array_merge( F::intro( 'Visit us', 'Find us here', '' ), $contact, F::buttons( 'Write to us', 'mailto:{email}' ), array( 'photo' => F::photo( 'studio' ) ) ),
		'render'      => static function ( $d, $t ) use ( $ways ) {
			$html = '';
			foreach ( $ways( $d, $t ) as $way ) {
				$html .= Blocks::group( $way, array( 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => '20px' ) ) ) ) );
			}

			return $t->section(
				Blocks::columns(
					array(
						array( Blocks::image( $d['photo'], '1/1', $t->radius() ), array( 'width' => '50%' ) ),
						array( $t->eyebrow( $d['eyebrow'] ) . $t->title( $d['title'] ) . $t->text( $d['text'], 'l', false, '24px' ) . $html . $t->buttons( $d['button_url'] ? $d : array(), false, '12px' ), array( 'width' => '50%', 'style' => array( 'spacing' => array( 'padding' => array( 'left' => 'clamp(0px,6vw - 48px,48px)' ) ) ) ) ),
					),
					array( 'vertical' => 'center' )
				)
			);
		},
	),
	'cta-banner'      => array(
		'title'       => __( 'Coloured band', 'mantrabrain-starter-sites' ),
		'category'    => 'cta',
		'description' => __( 'One sentence and one button, across the whole width.', 'mantrabrain-starter-sites' ),
		'tone'        => 'brand',
		'fields'      => $banner,
		'render'      => static function ( $d, $t ) {
			return $t->section( Blocks::group( $t->eyebrow( $d['eyebrow'], true ) . $t->title( $d['title'], 'l', 2, true ) . $t->text( $d['text'], 'l', true ) . $t->buttons( $d, true ), array( 'layout' => array( 'type' => 'constrained', 'contentSize' => '720px' ) ) ) );
		},
	),
	'cta-split'       => array(
		'title'       => __( 'Sentence left, button right', 'mantrabrain-starter-sites' ),
		'category'    => 'cta',
		'description' => __( 'A low band between two sections.', 'mantrabrain-starter-sites' ),
		'tone'        => 'dark',
		'fields'      => $banner,
		'render'      => static function ( $d, $t ) {
			return $t->section(
				Blocks::columns(
					array(
						array( $t->eyebrow( $d['eyebrow'] ) . $t->title( $d['title'], 'l', 2, false, '10px' ) . $t->text( $d['text'] ), array( 'width' => '64%' ) ),
						array( $t->buttons( $d, false, '0' ), array( 'width' => '36%', 'className' => 'mantrio-at-end' ) ),
					),
					array( 'vertical' => 'center' )
				)
			);
		},
	),
	'cta-photo'       => array(
		'title'       => __( 'Button on a photo', 'mantrabrain-starter-sites' ),
		'category'    => 'cta',
		'description' => __( 'A photo in a rounded frame with your invitation on it.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge( $banner, array( 'photo' => F::photo( 'table' ) ) ),
		'render'      => static function ( $d, $t ) {
			$dark  = new \Mantrio\Patterns\Tone( array_merge( $t->design, array( 'tone' => 'dark' ) ) );
			$words = $dark->eyebrow( $d['eyebrow'], true ) . $dark->title( $d['title'], 'l', 2, true ) . $dark->text( $d['text'], 'l', true ) . $dark->buttons( $d, true );

			if ( ! $d['photo'] ) {
				return $dark->section( $words );
			}

			return $t->section(
				Blocks::cover(
					$d['photo'],
					$words,
					array(
						'overlay' => $dark->color['background'],
						'dim'     => 60,
						'height'  => 440,
						'width'   => '680px',
						'radius'  => $t->radius(),
						'padding' => array( 'top' => '48px', 'bottom' => '48px', 'left' => '28px', 'right' => '28px' ),
					)
				)
			);
		},
	),
	'blog-latest'     => array(
		'title'       => __( 'Latest posts', 'mantrabrain-starter-sites' ),
		'category'    => 'blog',
		'description' => __( 'Your three newest posts. They change by themselves.', 'mantrabrain-starter-sites' ),
		'fields'      => F::intro( 'News', 'From our blog', '' ),
		'render'      => static function ( $d, $t ) {
			$query = array(
				'queryId' => 7,
				'query'   => array( 'perPage' => 3, 'pages' => 0, 'offset' => 0, 'postType' => 'post', 'order' => 'desc', 'orderBy' => 'date', 'author' => '', 'search' => '', 'exclude' => array(), 'sticky' => 'exclude', 'inherit' => false ),
			);
			$link  = array( 'elements' => array( 'link' => array( 'color' => array( 'text' => $t->color['heading'] ) ) ) );
			$post  = Blocks::block( 'post-featured-image', array( 'isLink' => true, 'aspectRatio' => '4/3', 'style' => array( 'border' => array( 'radius' => $t->radius() ), 'spacing' => array( 'margin' => array( 'bottom' => '16px' ) ) ) ) )
				. Blocks::block( 'post-date', array( 'style' => array( 'color' => array( 'text' => $t->color['text'] ), 'typography' => array( 'fontSize' => '14px' ) ) ) )
				. Blocks::block( 'post-title', array( 'level' => 3, 'isLink' => true, 'style' => array_merge( $link, array( 'color' => array( 'text' => $t->color['heading'] ), 'spacing' => array( 'margin' => array( 'top' => '6px', 'bottom' => '8px' ) ), 'typography' => array( 'fontSize' => '21px', 'lineHeight' => '1.35' ) ) ) ) )
				. Blocks::block( 'post-excerpt', array( 'excerptLength' => 18, 'style' => array( 'color' => array( 'text' => $t->color['text'] ), 'typography' => array( 'fontSize' => '16px' ) ) ) );
			$list  = Blocks::block( 'post-template', array( 'layout' => array( 'type' => 'grid', 'columnCount' => 3 ) ), $post );

			return $t->section( $t->intro( $d ) . Blocks::block( 'query', $query, '<div class="wp-block-query">' . trim( $list ) . '</div>' ) );
		},
	),
);
