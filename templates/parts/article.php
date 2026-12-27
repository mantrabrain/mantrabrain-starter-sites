<?php
/**
 * An article.
 *
 * @package Blocklify
 */

use Blocklify\Builder\Frame;
use Blocklify\News\Article;

defined( 'ABSPATH' ) || exit;

$blocklify_ai_show = Article::settings();
$blocklify_ai_open = ! post_password_required();
?>
<article <?php post_class( 'bk-wrap bk-article is-' . $blocklify_ai_show['width'] ); ?>>
	<header class="bk-read bk-top">
		<?php Article::topics( 3 ); ?>
		<h1><?php the_title(); ?></h1>
		<?php if ( has_excerpt() && $blocklify_ai_open ) : ?>
			<p class="bk-summary"><?php echo wp_kses( get_the_excerpt(), array( 'em' => array(), 'strong' => array() ) ); ?></p>
		<?php endif; ?>
		<div class="bk-bylines">
			<?php
			Article::byline( true );
			if ( $blocklify_ai_show['share'] && $blocklify_ai_open ) {
				Article::share();
			}
			?>
		</div>
	</header>
	<?php
	if ( has_post_thumbnail() && $blocklify_ai_open ) {
		$blocklify_ai_note = get_the_post_thumbnail_caption();
		echo '<figure class="bk-lead">';
		the_post_thumbnail( 'large', array( 'loading' => false, 'fetchpriority' => 'high', 'sizes' => '(max-width:1100px) 100vw, 1060px' ) );
		echo $blocklify_ai_note ? '<figcaption>' . wp_kses_post( $blocklify_ai_note ) . '</figcaption>' : '';
		echo '</figure>';
	}
	?>
	<div class="bk-read bk-content">
		<?php
		the_content();
		wp_link_pages( array( 'before' => '<nav class="bk-numbers" aria-label="' . esc_attr__( 'Parts of this article', 'mantrabrain-starter-sites' ) . '">', 'after' => '</nav>' ) );
		?>
	</div>
	<footer class="bk-read">
		<?php
		the_tags( '<p class="bk-tags">', ' ', '</p>' );

		if ( $blocklify_ai_show['author'] && get_the_author_meta( 'description' ) ) :
			?>
			<aside class="bk-author">
				<?php echo get_option( 'show_avatars' ) ? get_avatar( get_the_author_meta( 'ID' ), 72 ) : ''; ?>
				<div>
					<p class="bk-author__name"><?php the_author(); ?></p>
					<p><?php echo wp_kses_post( get_the_author_meta( 'description' ) ); ?></p>
					<p><a href="<?php echo esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ); ?>"><?php esc_html_e( 'All articles by this author', 'mantrabrain-starter-sites' ); ?></a></p>
				</div>
			</aside>
		<?php endif; ?>
	</footer>
	<?php
	if ( $blocklify_ai_show['comments'] && ( comments_open() || get_comments_number() ) ) {
		Frame::comments();
	}

	$blocklify_ai_more = $blocklify_ai_show['related'] ? Article::related() : null;

	if ( $blocklify_ai_more ) {
		echo '<section class="bk-related"><h2>' . esc_html__( 'More to read', 'mantrabrain-starter-sites' ) . '</h2><div class="bk-posts is-' . (int) Article::columns( $blocklify_ai_more->post_count ) . '">';
		while ( $blocklify_ai_more->have_posts() ) {
			$blocklify_ai_more->the_post();
			Article::story( 'card', 3 );
		}
		echo '</div></section>';
		wp_reset_postdata();
	}
	?>
</article>
