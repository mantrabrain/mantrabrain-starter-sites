<?php
/**
 * Tabs: several texts in one place. They are the normal "Details" blocks of WordPress. The browser makes tabs of them where
 * it can; on small screens, in older browsers and without the plugin they open below each other.
 *
 * @package Mantrio
 */

use Mantrio\Patterns\Blocks;
use Mantrio\Patterns\Fields as F;
use Mantrio\Patterns\Library;

defined( 'ABSPATH' ) || exit;

$points = static function ( $text, $t ) {
	return Blocks::items(
		Library::lines( $text ),
		array( 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => '0' ), 'padding' => array( 'left' => '20px' ) ), 'color' => array( 'text' => $t->color( 'text' ) ), 'typography' => array( 'fontSize' => '17px', 'lineHeight' => '1.85' ) ) )
	);
};

return array(
	'tabs-text'  => array(
		'title'       => __( 'Tabs', 'mantrabrain-starter-sites' ),
		'category'    => 'tabs',
		'description' => __( 'Several texts in one place. Visitors choose what they read.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge(
			F::intro( '', 'Everything you want to know', 'Choose what matters to you.' ),
			array(
				'items' => F::items(
					array( 'title' => F::text(), 'text' => F::long(), 'points' => F::long(), 'button' => F::text(), 'button_url' => F::url() ),
					array(
						array( 'How it works', 'Say in two or three sentences what happens after somebody has written to you.', "First step\nSecond step\nThird step", '', '' ),
						array( 'What you get', 'Name what is part of it, as plainly as you would on the phone.', "First thing\nSecond thing\nThird thing", 'Ask for an offer', 'page:contact' ),
						array( 'Who it is for', 'Describe the people you like to work for. Whoever finds themselves here stays.', '', '', '' ),
					),
					6
				),
			)
		),
		'render'      => static function ( $d, $t ) use ( $points ) {
			$tabs = array();

			foreach ( $d['items'] as $item ) {
				$tabs[] = array( $item['title'], $t->text( $item['text'], 'm', false, '16px' ) . $points( $item['points'], $t ) . $t->buttons( $item, false, '20px' ) );
			}

			return $t->section( $t->intro( $d ) . Blocks::tabs( $tabs, $t ) );
		},
	),
	'tabs-photo' => array(
		'title'       => __( 'Tabs with photos', 'mantrabrain-starter-sites' ),
		'category'    => 'tabs',
		'description' => __( 'Each tab has a photo beside its text. Good for services, rooms or products.', 'mantrabrain-starter-sites' ),
		'tone'        => 'soft',
		'fields'      => array_merge(
			F::intro( '', 'What we do', '' ),
			array(
				'items' => F::items(
					array( 'title' => F::text(), 'text' => F::long(), 'photo' => F::photo(), 'button' => F::text(), 'button_url' => F::url() ),
					array(
						array( 'First service', 'Say who it is for, and what is better afterwards.', 'studio', 'Read more', 'page:contact' ),
						array( 'Second service', 'One example says more than three promises.', 'corner', 'Read more', 'page:contact' ),
						array( 'Third service', 'Tell people what they do not have to worry about.', 'library', 'Read more', 'page:contact' ),
					),
					6
				),
			)
		),
		'render'      => static function ( $d, $t ) {
			$tabs = array();

			foreach ( $d['items'] as $item ) {
				// Tabs show the title above their text. Below each other the question that opens has said it already.
				$title  = str_replace( array( '<!-- wp:heading {', 'class="wp-block-heading' ), array( '<!-- wp:heading {"className":"mantrio-tabname",', 'class="wp-block-heading mantrio-tabname' ), $t->title( $item['title'], 'm', 3 ) );
				$words  = $title . $t->text( $item['text'], 'l' ) . $t->buttons( $item, false, '22px' );
				$photo  = Blocks::image( $item['photo'], '4/3', $t->radius() );
				$tabs[] = array( $item['title'], $photo ? Blocks::columns( array( $words, $photo ), array( 'vertical' => 'center' ) ) : $words );
			}

			return $t->section( $t->intro( $d ) . Blocks::tabs( $tabs, $t ) );
		},
	),
);
