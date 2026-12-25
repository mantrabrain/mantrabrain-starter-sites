<?php
/**
 * Posts, archives, the search and plain pages in the design of the launched website.
 *
 * @package Blocklify
 */

use Blocklify\Builder\Frame;

defined( 'ABSPATH' ) || exit;

ob_start();

if ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) {
	echo '<div class="bk-wrap">';
	woocommerce_content();
	echo '</div>';
} elseif ( is_404() ) {
	?>
	<div class="bk-wrap bk-read bk-lost">
		<h1><?php esc_html_e( 'This page is not here', 'blocklify-ai' ); ?></h1>
		<p><?php esc_html_e( 'It may have moved, or the address has a typing mistake.', 'blocklify-ai' ); ?></p>
		<?php get_search_form(); ?>
		<p><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Go to the home page', 'blocklify-ai' ); ?></a></p>
	</div>
	<?php
} elseif ( is_singular() ) {
	while ( have_posts() ) {
		the_post();
		?>
		<article <?php post_class( 'bk-wrap' ); ?>>
			<?php if ( ! \Blocklify\Shop\Shop::is_product() ) : ?>
			<header class="<?php echo Frame::is_wide() ? 'bk-top' : 'bk-read bk-top'; ?>">
				<?php if ( is_single() && 'post' === get_post_type() ) : ?>
					<p class="bk-meta"><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time><?php the_category( ', ' ); ?></p>
				<?php endif; ?>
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
			<?php if ( is_single() ) : ?>
				<footer class="bk-read">
					<?php
					the_tags( '<p class="bk-tags">', ' ', '</p>' );
					the_post_navigation( array( 'prev_text' => '<small>' . esc_html__( 'Before', 'blocklify-ai' ) . '</small>%title', 'next_text' => '<small>' . esc_html__( 'Next', 'blocklify-ai' ) . '</small>%title' ) );
					?>
				</footer>
			<?php endif; ?>
			<?php
			if ( comments_open() || get_comments_number() ) {
				add_filter(
					'comments_template',
					static function () {
						return BLOCKLIFY_AI_DIR . 'templates/parts/comments.php';
					},
					PHP_INT_MAX
				);
				comments_template();
			}
			?>
		</article>
		<?php
	}
} else {
	?>
	<div class="bk-wrap">
		<header class="bk-top">
			<h1>
				<?php
				if ( is_search() ) {
					/* translators: %s: searched words */
					echo esc_html( sprintf( __( 'Results for "%s"', 'blocklify-ai' ), get_search_query( false ) ) );
				} elseif ( is_home() ) {
					echo esc_html( get_option( 'page_for_posts' ) ? get_the_title( get_option( 'page_for_posts' ) ) : __( 'News', 'blocklify-ai' ) );
				} else {
					echo wp_kses_post( get_the_archive_title() );
				}
				?>
			</h1>
			<?php
			the_archive_description( '<div class="bk-about">', '</div>' );
			if ( is_search() ) {
				get_search_form();
			}
			?>
		</header>
		<?php if ( have_posts() ) : ?>
			<div class="bk-posts">
				<?php
				while ( have_posts() ) {
					the_post();
					?>
					<article <?php post_class( 'bk-post' ); ?>>
						<?php if ( has_post_thumbnail() ) : ?>
							<a href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php the_post_thumbnail( 'medium_large' ); ?></a>
						<?php endif; ?>
						<?php if ( 'post' === get_post_type() ) : ?>
							<p class="bk-meta"><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time></p>
						<?php endif; ?>
						<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
						<p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 26 ) ); ?></p>
					</article>
					<?php
				}
				?>
			</div>
			<?php the_posts_pagination( array( 'mid_size' => 1, 'prev_text' => __( 'Newer', 'blocklify-ai' ), 'next_text' => __( 'Older', 'blocklify-ai' ) ) ); ?>
		<?php else : ?>
			<p><?php echo esc_html( is_search() ? __( 'Nothing was found. Try another word.', 'blocklify-ai' ) : __( 'There is nothing here yet.', 'blocklify-ai' ) ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}

$blocklify_ai_main = ob_get_clean();

Frame::open();
echo $blocklify_ai_main; // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped above.
Frame::close();
