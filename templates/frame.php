<?php
/**
 * Posts, archives, the search and plain pages in the design of the launched website.
 *
 * @package Mantrio
 */

use Mantrio\Builder\Frame;
use Mantrio\News\Article;

defined( 'ABSPATH' ) || exit;

Article::describe();
ob_start();

if ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) {
	echo '<div class="mantrio-wrap">';
	woocommerce_content();
	echo '</div>';
} elseif ( is_404() ) {
	?>
	<div class="mantrio-wrap mantrio-read mantrio-lost">
		<h1><?php esc_html_e( 'This page is not here', 'mantrabrain-starter-sites' ); ?></h1>
		<p><?php esc_html_e( 'It may have moved, or the address has a typing mistake.', 'mantrabrain-starter-sites' ); ?></p>
		<?php \Mantrio\News\Article::search(); ?>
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
		<article <?php post_class( 'mantrio-wrap' ); ?>>
			<?php if ( ! \Mantrio\Shop\Shop::is_product() ) : ?>
			<header class="<?php echo Frame::is_wide() ? 'mantrio-top' : 'mantrio-read mantrio-top'; ?>">
				<h1><?php the_title(); ?></h1>
			</header>
			<?php endif; ?>
			<?php
			if ( has_post_thumbnail() && ! post_password_required() ) {
				echo '<figure class="mantrio-lead">';
				the_post_thumbnail( 'large', array( 'loading' => false, 'fetchpriority' => 'high' ) );
				echo '</figure>';
			}
			?>
			<div class="<?php echo Frame::is_wide() ? 'mantrio-content is-wide' : 'mantrio-read mantrio-content'; ?>">
				<?php
				the_content();
				wp_link_pages( array( 'before' => '<nav class="mantrio-numbers">', 'after' => '</nav>' ) );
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

$mantrio_main = ob_get_clean();

// Cart, checkout and pages of other plugins have scripts that know their own elements.
$mantrio_main = is_singular( 'post' ) || is_home() || is_archive() && ! ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) ? Mantrio\Core\Bidi::fix( $mantrio_main ) : $mantrio_main;

Frame::open();
echo $mantrio_main; // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped above.
Frame::close();
