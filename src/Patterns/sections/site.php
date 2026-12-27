<?php
/**
 * Headers for block themes, and footers.
 *
 * @package Blocklify
 */

use Blocklify\Patterns\Blocks;
use Blocklify\Patterns\Fields as F;

defined( 'ABSPATH' ) || exit;

$bar = static function ( $inner, $t, $justify ) {
	return $t->section( Blocks::row( $inner, $justify, array( 'vertical' => 'center' ) ), array( 'tagName' => 'div', 'style' => array( 'spacing' => array( 'padding' => array( 'top' => '18px', 'bottom' => '18px', 'left' => '24px', 'right' => '24px' ), 'margin' => array( 'top' => '0', 'bottom' => '0' ) ), 'color' => array( 'background' => $t->color['background'], 'text' => $t->color['heading'] ), 'elements' => array( 'link' => array( 'color' => array( 'text' => $t->color['heading'] ) ) ) ) ) );
};

return array(
	'header-bar'     => array(
		'title'       => __( 'Name left, menu right', 'mantrabrain-starter-sites' ),
		'category'    => 'headers',
		'description' => __( 'A simple header for block themes.', 'mantrabrain-starter-sites' ),
		'site_editor' => true,
		'fields'      => F::buttons( 'Contact', 'page:contact' ),
		'render'      => static function ( $d, $t ) use ( $bar ) {
			return $bar( Blocks::block( 'site-title', array( 'level' => 0 ) ) . Blocks::row( Blocks::block( 'navigation', array() ) . $t->buttons( $d, false, '0' ), 'right', array( 'vertical' => 'center' ) ), $t, 'space-between' );
		},
	),
	'header-center'  => array(
		'title'       => __( 'Name and menu in the middle', 'mantrabrain-starter-sites' ),
		'category'    => 'headers',
		'description' => __( 'A centred header for block themes.', 'mantrabrain-starter-sites' ),
		'site_editor' => true,
		'fields'      => array(),
		'render'      => static function ( $d, $t ) use ( $bar ) {
			return $bar( Blocks::block( 'site-title', array( 'level' => 0 ) ), $t, 'center' ) . $bar( Blocks::block( 'navigation', array( 'layout' => array( 'type' => 'flex', 'justifyContent' => 'center' ) ) ), $t, 'center' );
		},
	),
	'footer-columns' => array(
		'title'       => __( 'Footer with contact', 'mantrabrain-starter-sites' ),
		'category'    => 'footers',
		'description' => __( 'Name, a sentence, and how to reach you.', 'mantrabrain-starter-sites' ),
		'tone'        => 'dark',
		'site_editor' => true,
		'fields'      => array( 'title' => F::text( '{name}' ), 'text' => F::long( '{tagline}' ), 'phone' => F::text( '{phone}' ), 'email' => F::text( '{email}' ), 'address' => F::long( '{address}' ), 'hours' => F::long( '{hours}' ) ),
		'render'      => static function ( $d, $t ) {
			return $t->section(
				Blocks::columns(
					array(
						array( $t->title( $d['title'], 'm', 2 ) . $t->text( $d['text'] ), array( 'width' => '46%' ) ),
						array( $t->text( $d['phone'], 'm', false, '6px' ) . $t->text( $d['email'] ), array( 'width' => '27%' ) ),
						array( $t->text( $d['address'], 'm', false, '6px' ) . $t->text( $d['hours'] ), array( 'width' => '27%' ) ),
					)
				)
			);
		},
	),
	'footer-simple'  => array(
		'title'       => __( 'Footer in one line', 'mantrabrain-starter-sites' ),
		'category'    => 'footers',
		'description' => __( 'Only a line in the middle.', 'mantrabrain-starter-sites' ),
		'site_editor' => true,
		'fields'      => array( 'text' => F::long( '© {name}' ) ),
		'render'      => static function ( $d, $t ) {
			return $t->section( $t->text( $d['text'], 's', true ), array( 'tagName' => 'div' ) );
		},
	),
);
