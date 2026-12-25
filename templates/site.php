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

Frame::open( 'bk-canvas', 'bk-canvas' );
echo $blocklify_ai_main; // phpcs:ignore WordPress.Security.EscapeOutput -- Rendered blocks.
Frame::close();
