<?php
/**
 * A page of a launched website, with its own header and footer and nothing of the theme.
 *
 * @package Mantrio
 */

use Mantrio\Builder\Frame;
use Mantrio\Builder\Preview;

defined( 'ABSPATH' ) || exit;

// The blocks come first, so that their styles are known in the head of the page.
if ( Preview::is_on() ) {
	$mantrio_main = Preview::content();
} else {
	the_post();

	if ( post_password_required() ) {
		$mantrio_main = '<div class="mantrio-wrap mantrio-read">' . get_the_password_form() . '</div>';
	} else {
		$mantrio_main = str_replace( ']]>', ']]&gt;', apply_filters( 'the_content', get_the_content() ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Hook of WordPress.
	}
}

// A front page made of stories has no main title of its own.
if ( false === stripos( $mantrio_main, '<h1' ) ) {
	$mantrio_main = '<h1 class="screen-reader-text">' . esc_html( is_front_page() ? get_bloginfo( 'name', 'raw' ) : wp_strip_all_tags( get_the_title() ) ) . '</h1>' . $mantrio_main;
}

Frame::open( 'mantrio-canvas', 'mantrio-canvas' );
echo $mantrio_main; // phpcs:ignore WordPress.Security.EscapeOutput -- Rendered blocks.
Frame::close();
