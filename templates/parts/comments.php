<?php
/**
 * Comments in the design of the launched website.
 *
 * @package Mantrio
 */

defined( 'ABSPATH' ) || exit;

if ( post_password_required() ) {
	return;
}
?>
<section class="mantrio-read mantrio-comments" id="comments">
	<?php if ( have_comments() ) : ?>
		<h2>
			<?php
			/* translators: %s: number of comments */
			echo esc_html( sprintf( _n( '%s comment', '%s comments', (int) get_comments_number(), 'mantrabrain-starter-sites' ), number_format_i18n( get_comments_number() ) ) );
			?>
		</h2>
		<ol><?php wp_list_comments( array( 'style' => 'ol', 'short_ping' => true, 'avatar_size' => 40 ) ); ?></ol>
		<?php the_comments_pagination(); ?>
	<?php endif; ?>
	<?php comment_form(); ?>
</section>
