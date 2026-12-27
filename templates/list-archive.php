<?php
/**
 * A whole list, or one of its categories.
 *
 * @package Mantrio
 */

use Mantrio\Lists\Block;
use Mantrio\Lists\Lists;
use Mantrio\Lists\Page;

defined( 'ABSPATH' ) || exit;

$mantrio_list = Page::current();
$mantrio_term = is_tax() ? get_queried_object() : null;
?>
<div class="mantrio-one__in">
	<header class="mantrio-one__top">
		<?php if ( $mantrio_term ) : ?>
			<p class="mantrio-one__path"><a href="<?php echo esc_url( Lists::url( $mantrio_list ) ); ?>"><?php echo esc_html( $mantrio_list['many'] ); ?></a></p>
		<?php endif; ?>
		<h1><?php echo esc_html( $mantrio_term ? html_entity_decode( $mantrio_term->name, ENT_QUOTES, 'UTF-8' ) : $mantrio_list['many'] ); ?></h1>
		<?php the_archive_description( '<div class="mantrio-one__about">', '</div>' ); ?>
	</header>
	<?php
	$mantrio_html = Block::render(
		array(
			'list'    => $mantrio_list['id'],
			'show'    => $mantrio_list['photo'] ? 'cards' : 'rows',
			'filters' => 'side',
			'columns' => 3,
			'count'   => 12,
			'order'   => '',
			'group'   => $mantrio_term ? $mantrio_term->term_id : 0,
			'star'    => false,
			'fields'  => array(),
			'tone'    => 'light',
		)
	);

	echo $mantrio_html; // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped where it is drawn.
	?>
</div>
