<?php
/**
 * A form, and a place for everything the library does not have.
 *
 * @package Blocklify
 */

use Blocklify\Patterns\Blocks;
use Blocklify\Patterns\Fields as F;

defined( 'ABSPATH' ) || exit;

$ways = array(
	'phone'   => F::text( '{phone}' ),
	'email'   => F::text( '{email}' ),
	'address' => F::long( '{address}' ),
	'hours'   => F::long( '{hours}' ),
);

return array(
	'contact-form' => array(
		'title'       => __( 'Contact form', 'blocklify-ai' ),
		'category'    => 'contact',
		'description' => __( 'Visitors write to you here. You get a mail, and every message is kept under Messages.', 'blocklify-ai' ),
		'fields'      => array_merge(
			F::intro( 'Contact', 'Write to us', 'Tell us what you need. We answer within one working day.' ),
			array(
				'button'   => F::text( 'Send message' ),
				'thanks'   => F::long( 'Thank you. Your message has arrived, and we will answer soon.' ),
				'askphone' => array( 'type' => 'toggle', 'default' => false ),
			),
			$ways
		),
		'render'      => static function ( $d, $t ) {
			$names = F::labels();
			$plain = static function ( $text ) {
				return trim( html_entity_decode( preg_replace( '/\{\{.*?\}\}/', '', wp_strip_all_tags( $text ) ), ENT_QUOTES, 'UTF-8' ) );
			};
			$left  = $t->eyebrow( $d['eyebrow'] ) . $t->title( $d['title'] ) . $t->text( $d['text'], 'l', false, '32px' );
			$email = $plain( $d['email'] );

			foreach ( array( 'phone', 'email', 'address', 'hours' ) as $way ) {
				if ( '' === $d[ $way ] ) {
					continue;
				}

				$value = $d[ $way ];
				if ( 'email' === $way && is_email( $email ) ) {
					$value = '<a href="mailto:' . esc_attr( $email ) . '">' . $value . '</a>';
				} elseif ( 'phone' === $way ) {
					$value = '<a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $plain( $value ) ) ) . '">' . $value . '</a>';
				}

				$left .= Blocks::group( $t->text( esc_html( $names[ $way ] ), 's', false, '4px' ) . $t->text( $value, 'l', false, '0', 'heading' ), array( 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => '22px' ) ) ) ) );
			}

			return $t->section(
				Blocks::columns(
					array(
						array( $left, array( 'width' => '44%' ) ),
						array( $t->card( \Blocklify\Forms\Form::markup( $plain( $d['button'] ), $plain( $d['thanks'] ), $d['askphone'], is_email( $email ) ? $email : '' ), 'clamp(20px,3vw,32px)', array( 'color' => array( 'text' => $t->color( 'heading' ) ) ) ), array( 'width' => '56%' ) ),
					)
				)
			);
		},
	),
	'own-blocks'   => array(
		'title'       => __( 'Your own blocks', 'blocklify-ai' ),
		'category'    => 'more',
		'description' => __( 'Any block of WordPress or of a plugin: a video, a map, a slider, a booking form. You make it in the block editor, and it stands here.', 'blocklify-ai' ),
		'by_hand'     => true,
		'fields'      => array( 'pattern' => array( 'type' => 'pattern', 'default' => 0 ) ),
		'render'      => static function ( $d, $t ) {
			if ( $d['pattern'] > 0 ) {
				return $t->section( Blocks::block( 'block', array( 'ref' => $d['pattern'] ) ) );
			}

			return $d['pattern'] < 0 ? $t->section( $t->text( __( 'Choose what stands here in the panel on the right.', 'blocklify-ai' ), 'l', true ) ) : '';
		},
	),
);
