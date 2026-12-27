<?php
/**
 * Posts, archives, the search and plain pages in the design of the launched website.
 *
 * @package Blocklify
 */

use Blocklify\Builder\Frame;
use Blocklify\News\Article;

defined( 'ABSPATH' ) || exit;

Article::describe();
ob_start();

if ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) {
	echo '<div class="bk-wrap">';
	woocommerce_content();
	echo '</div>';
} elseif ( is_404() ) {
	?>
	<div class="bk-wrap bk-read bk-lost">
		<h1><?php esc_html_e( 'This page is not here', 'mantrabrain-starter-sites' ); ?></h1>
		<p><?php esc_html_e( 'It may have moved, or the address has a typing mistake.', 'mantrabrain-starter-sites' ); ?></p>
		<?php \Blocklify\News\Article::search(); ?>
		<p><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Go to the home page', 'mantrabrain-starter-sites' ); ?></a></p>
	</div>
	<?php
} elseif ( is_singular( 'post' ) ) {
	while ( have_posts() ) {
		the_post();
		require __DIR__ . '/parts/article.php';
	}
} elseif ( is_singular() ) {
	while ( have_posts() ) {
		the_post();
		?>
		<article <?php post_class( 'bk-wrap' ); ?>>
			<?php if ( ! \Blocklify\Shop\Shop::is_product() ) : ?>
			<header class="<?php echo Frame::is_wide() ? 'bk-top' : 'bk-read bk-top'; ?>">
				<h1><?php the_title(); ?></h1>
			</header>
			<?php endif; ?>
			<?php
			if ( has_post_thumbnail() && ! post_password_required() ) {
				echo '<figure class="bk-lead">';
				the_post_thumbnail( 'large', array( 'loading' => false, 'fetchpriority' => 'high' ) );
				echo '</figure>';
			}
			?>
			<div class="<?php echo Frame::is_wide() ? 'bk-content is-wide' : 'bk-read bk-content'; ?>">
				<?php
				the_content();
				wp_link_pages( array( 'before' => '<nav class="bk-numbers">', 'after' => '</nav>' ) );
				?>
			</div>
			<?php
			if ( comments_open() || get_comments_number() ) {
				Frame::comments();
			}
			?>
		</article>
		<?php
	}
} else {
	require __DIR__ . '/parts/stories.php';
}

$blocklify_ai_main = ob_get_clean();

Frame::open();
echo $blocklify_ai_main; // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped above.
Frame::close();
