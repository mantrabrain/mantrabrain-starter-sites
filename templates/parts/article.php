<?php
/**
 * An article.
 *
 * @package Mantrio
 */

use Mantrio\Builder\Frame;
use Mantrio\News\Article;

defined( 'ABSPATH' ) || exit;

$mantrio_show = Article::settings();
$mantrio_open = ! post_password_required();
?>
<article <?php post_class( 'mantrio-wrap mantrio-article is-' . $mantrio_show['width'] ); ?>>
	<header class="mantrio-read mantrio-top">
		<?php Article::topics( 3 ); ?>
		<h1><?php the_title(); ?></h1>
		<?php if ( has_excerpt() && $mantrio_open ) : ?>
			<p class="mantrio-summary"><?php echo wp_kses( get_the_excerpt(), array( 'em' => array(), 'strong' => array() ) ); ?></p>
		<?php endif; ?>
		<div class="mantrio-bylines">
			<?php
			Article::byline( true );
			if ( $mantrio_show['share'] && $mantrio_open ) {
				Article::share();
			}
			?>
		</div>
	</header>
	<?php
	if ( has_post_thumbnail() && $mantrio_open ) {
		$mantrio_note = get_the_post_thumbnail_caption();
		echo '<figure class="mantrio-lead">';
		the_post_thumbnail( 'large', array( 'loading' => false, 'fetchpriority' => 'high', 'sizes' => '(max-width:1100px) 100vw, 1060px' ) );
		echo $mantrio_note ? '<figcaption>' . wp_kses_post( $mantrio_note ) . '</figcaption>' : '';
		echo '</figure>';
	}
	?>
	<div class="mantrio-read mantrio-content">
		<?php
		the_content();
		wp_link_pages( array( 'before' => '<nav class="mantrio-numbers" aria-label="' . esc_attr__( 'Parts of this article', 'mantrabrain-starter-sites' ) . '">', 'after' => '</nav>' ) );
		?>
	</div>
	<footer class="mantrio-read">
		<?php
		the_tags( '<p class="mantrio-tags">', ' ', '</p>' );

		if ( $mantrio_show['author'] && get_the_author_meta( 'description' ) ) :
			?>
			<aside class="mantrio-author">
				<?php echo get_option( 'show_avatars' ) ? get_avatar( get_the_author_meta( 'ID' ), 72 ) : ''; ?>
				<div>
					<p class="mantrio-author__name"><?php the_author(); ?></p>
					<p><?php echo wp_kses_post( get_the_author_meta( 'description' ) ); ?></p>
					<p><a href="<?php echo esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ); ?>"><?php esc_html_e( 'All articles by this author', 'mantrabrain-starter-sites' ); ?></a></p>
				</div>
			</aside>
		<?php endif; ?>
	</footer>
	<?php
	if ( $mantrio_show['comments'] && ( comments_open() || get_comments_number() ) ) {
		Frame::comments();
	}

	$mantrio_more = $mantrio_show['related'] ? Article::related() : null;

	if ( $mantrio_more ) {
		echo '<section class="mantrio-related"><h2>' . esc_html__( 'More to read', 'mantrabrain-starter-sites' ) . '</h2><div class="mantrio-posts is-' . (int) Article::columns( $mantrio_more->post_count ) . '">';
		while ( $mantrio_more->have_posts() ) {
			$mantrio_more->the_post();
			Article::story( 'card', 3 );
		}
		echo '</div></section>';
		wp_reset_postdata();
	}
	?>
</article>
