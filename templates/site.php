<?php
/**
 * A page of a launched website, with its own header and footer and nothing of the theme.
 *
 * @package Blocklify
 */

use Blocklify\Builder\Frame;
use Blocklify\Builder\Preview;

defined( 'ABSPATH' ) || exit;

// The blocks come first, so that their styles are known in the head of the page.
if ( Preview::is_on() ) {
	$blocklify_ai_main = Preview::content();
} else {
	the_post();

	if ( post_password_required() ) {
		$blocklify_ai_main = '<div class="bk-wrap bk-read">' . get_the_password_form() . '</div>';
	} else {
		$blocklify_ai_main = str_replace( ']]>', ']]&gt;', apply_filters( 'the_content', get_the_content() ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Hook of WordPress.
	}
}

// A front page made of stories has no main title of its own.
if ( false === stripos( $blocklify_ai_main, '<h1' ) ) {
	$blocklify_ai_main = '<h1 class="screen-reader-text">' . esc_html( is_front_page() ? get_bloginfo( 'name', 'raw' ) : wp_strip_all_tags( get_the_title() ) ) . '</h1>' . $blocklify_ai_main;
}

Frame::open( 'bk-canvas', 'bk-canvas' );
echo $blocklify_ai_main; // phpcs:ignore WordPress.Security.EscapeOutput -- Rendered blocks.
Frame::close();
