<?php
/**
 * An entry or a whole list, between the header and footer of the launched website or of the theme.
 *
 * @package Mantrio
 */

use Mantrio\Builder\Frame;
use Mantrio\Lists\Page;

defined( 'ABSPATH' ) || exit;

// The content comes first, so that the styles of its blocks are known in the head of the page.
ob_start();
require __DIR__ . ( is_singular() ? '/list-entry.php' : '/list-archive.php' );
$mantrio_main = Mantrio\Core\Bidi::fix( ob_get_clean() );

if ( Frame::is_own() ) {
	Frame::open( 'mantrio-one', 'mantrio-one' );
	echo $mantrio_main; // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped in its file.
	Frame::close();
} elseif ( wp_is_block_theme() ) {
	ob_start();
	block_header_area();
	$mantrio_header = ob_get_clean();

	ob_start();
	block_footer_area();
	$mantrio_footer = ob_get_clean();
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
		<main class="mantrio-one" id="mantrio-one"><?php echo $mantrio_main; // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped in its file. ?></main>
		<footer class="wp-block-template-part"><?php echo $mantrio_footer; // phpcs:ignore WordPress.Security.EscapeOutput -- Rendered blocks. ?></footer>
	</div>
	<?php wp_footer(); ?>
</body>
</html>
	<?php
} else {
	ob_start();
	get_header();
	$mantrio_header = ob_get_clean();

	echo $mantrio_header; // phpcs:ignore WordPress.Security.EscapeOutput -- Header of the theme.
	echo '<div class="mantrio-one" id="mantrio-one">' . Page::one_title( $mantrio_main, $mantrio_header ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped in its file.
	get_footer();
}
