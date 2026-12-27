<?php
/**
 * Page between the header and the footer of the theme, in the whole width of the window.
 *
 * @package Mantrio
 */

defined( 'ABSPATH' ) || exit;

if ( wp_is_block_theme() ) {
	// The blocks come first, so that their styles are known in the head of the page.
	ob_start();
	block_header_area();
	$mantrio_header = ob_get_clean();

	ob_start();
	block_footer_area();
	$mantrio_footer = ob_get_clean();

	if ( Mantrio\Builder\Preview::is_on() ) {
		$mantrio_main = Mantrio\Builder\Preview::content();
	} elseif ( post_password_required() ) {
		$mantrio_main = '<div class="mantrio-wrap mantrio-read">' . get_the_password_form() . '</div>';
	} else {
		$mantrio_main = apply_filters( 'the_content', get_post()->post_content );
	}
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
		<header class="wp-block-template-part"><?php echo $mantrio_header; // phpcs:ignore WordPress.Security.EscapeOutput -- Rendered blocks. ?></header>
		<main class="mantrio-canvas" id="mantrio-canvas"><?php echo $mantrio_main; // phpcs:ignore WordPress.Security.EscapeOutput -- Rendered blocks. ?></main>
		<footer class="wp-block-template-part"><?php echo $mantrio_footer; // phpcs:ignore WordPress.Security.EscapeOutput -- Rendered blocks. ?></footer>
	</div>
	<?php wp_footer(); ?>
</body>
</html>
	<?php
	return;
}

get_header();
?>
<div class="mantrio-canvas" id="mantrio-canvas">
	<?php
	if ( Mantrio\Builder\Preview::is_on() ) {
		echo Mantrio\Builder\Preview::content(); // phpcs:ignore WordPress.Security.EscapeOutput -- Rendered blocks.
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
