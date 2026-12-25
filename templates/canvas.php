<?php
/**
 * Page between the header and the footer of the theme, in the whole width of the window.
 *
 * @package Blocklify
 */

defined( 'ABSPATH' ) || exit;

if ( wp_is_block_theme() ) {
	// The blocks come first, so that their styles are known in the head of the page.
	ob_start();
	block_header_area();
	$blocklify_ai_header = ob_get_clean();

	ob_start();
	block_footer_area();
	$blocklify_ai_footer = ob_get_clean();
	$blocklify_ai_main   = Blocklify\Builder\Preview::is_on() ? Blocklify\Builder\Preview::content() : apply_filters( 'the_content', get_post()->post_content );
	?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
	<?php wp_body_open(); ?>
	<div class="wp-site-blocks">
		<header class="wp-block-template-part"><?php echo $blocklify_ai_header; // phpcs:ignore WordPress.Security.EscapeOutput -- Rendered blocks. ?></header>
		<main class="bk-canvas" id="bk-canvas"><?php echo $blocklify_ai_main; // phpcs:ignore WordPress.Security.EscapeOutput -- Rendered blocks. ?></main>
		<footer class="wp-block-template-part"><?php echo $blocklify_ai_footer; // phpcs:ignore WordPress.Security.EscapeOutput -- Rendered blocks. ?></footer>
	</div>
	<?php wp_footer(); ?>
</body>
</html>
	<?php
	return;
}

get_header();
?>
<div class="bk-canvas" id="bk-canvas">
	<?php
	if ( Blocklify\Builder\Preview::is_on() ) {
		echo Blocklify\Builder\Preview::content(); // phpcs:ignore WordPress.Security.EscapeOutput -- Rendered blocks.
	} else {
		while ( have_posts() ) {
			the_post();
			the_content();
		}
	}
	?>
</div>
<?php
get_footer();
