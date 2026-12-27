<?php
/**
 * Lists of articles: the blog, a category, a tag, an author, a month, and what the search has found.
 *
 * @package Mantrio
 */

use Mantrio\News\Article;

defined( 'ABSPATH' ) || exit;

$mantrio_count = (int) $GLOBALS['wp_query']->post_count;
$mantrio_kinds = array(
	array( is_category(), __( 'Category', 'mantrabrain-starter-sites' ) ),
	array( is_tag(), __( 'Tag', 'mantrabrain-starter-sites' ) ),
	array( is_author(), __( 'Author', 'mantrabrain-starter-sites' ) ),
	array( is_date(), __( 'Archive', 'mantrabrain-starter-sites' ) ),
);
$mantrio_kind  = '';

foreach ( $mantrio_kinds as $mantrio_row ) {
	$mantrio_kind = $mantrio_row[0] ? $mantrio_row[1] : $mantrio_kind;
}

add_filter( 'get_the_archive_title_prefix', '__return_empty_string' );
?>
<div class="mantrio-wrap">
	<header class="mantrio-top mantrio-listhead">
		<?php if ( is_author() && get_option( 'show_avatars' ) ) : ?>
			<?php echo get_avatar( get_queried_object_id(), 88 ); ?>
		<?php endif; ?>
		<div>
			<?php echo $mantrio_kind ? '<p class="mantrio-kind">' . esc_html( $mantrio_kind ) . '</p>' : ''; ?>
			<h1>
				<?php
				if ( is_search() ) {
					/* translators: %s: searched words */
					echo esc_html( sprintf( __( 'Results for "%s"', 'mantrabrain-starter-sites' ), get_search_query( false ) ) );
				} elseif ( is_home() ) {
					echo esc_html( get_option( 'page_for_posts' ) && 'page' === get_option( 'show_on_front' ) ? wp_strip_all_tags( get_the_title( get_option( 'page_for_posts' ) ) ) : __( 'News', 'mantrabrain-starter-sites' ) );
				} else {
					echo wp_kses_post( get_the_archive_title() );
				}
				?>
			</h1>
			<?php
			if ( ! is_paged() ) {
				the_archive_description( '<div class="mantrio-about">', '</div>' );
			}
			if ( is_search() ) {
				Article::search();
				if ( have_posts() ) {
					$mantrio_found = (int) $GLOBALS['wp_query']->found_posts;
					/* translators: %s: number of results */
					echo '<p class="mantrio-kind">' . esc_html( sprintf( _n( '%s result', '%s results', $mantrio_found, 'mantrabrain-starter-sites' ), number_format_i18n( $mantrio_found ) ) ) . '</p>';
				}
			}
			?>
		</div>
	</header>
	<?php
	if ( ! have_posts() ) {
		echo '<p>' . esc_html( is_search() ? __( 'Nothing was found. Try another word.', 'mantrabrain-starter-sites' ) : __( 'There is nothing here yet.', 'mantrabrain-starter-sites' ) ) . '</p>';
	} elseif ( is_search() ) {
		echo '<div class="mantrio-results">';
		while ( have_posts() ) {
			the_post();
			Article::story( 'row' );
		}
		echo '</div>';
	} else {
		// With only a few articles, a large first one would look lonely.
		if ( ! is_paged() && $mantrio_count > 3 ) {
			the_post();
			Article::story( 'lead' );
			$mantrio_count--;
		}

		echo '<div class="mantrio-posts is-' . (int) Article::columns( $mantrio_count ) . '">';
		while ( have_posts() ) {
			the_post();
			Article::story();
		}
		echo '</div>';
	}

	the_posts_pagination( array( 'mid_size' => 1, 'prev_text' => __( 'Newer', 'mantrabrain-starter-sites' ), 'next_text' => __( 'Older', 'mantrabrain-starter-sites' ) ) );
	?>
</div>
