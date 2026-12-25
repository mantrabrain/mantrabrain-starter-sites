<?php
/**
 * A whole list, or one of its categories.
 *
 * @package Blocklify
 */

use Blocklify\Lists\Block;
use Blocklify\Lists\Lists;
use Blocklify\Lists\Page;

defined( 'ABSPATH' ) || exit;

$blocklify_ai_list = Page::current();
$blocklify_ai_term = is_tax() ? get_queried_object() : null;
?>
<div class="bk-one__in">
	<header class="bk-one__top">
		<?php if ( $blocklify_ai_term ) : ?>
			<p class="bk-one__path"><a href="<?php echo esc_url( Lists::url( $blocklify_ai_list ) ); ?>"><?php echo esc_html( $blocklify_ai_list['many'] ); ?></a></p>
		<?php endif; ?>
		<h1><?php echo esc_html( $blocklify_ai_term ? html_entity_decode( $blocklify_ai_term->name, ENT_QUOTES, 'UTF-8' ) : $blocklify_ai_list['many'] ); ?></h1>
		<?php the_archive_description( '<div class="bk-one__about">', '</div>' ); ?>
	</header>
	<?php
	$blocklify_ai_html = Block::render(
		array(
			'list'    => $blocklify_ai_list['id'],
			'show'    => $blocklify_ai_list['photo'] ? 'cards' : 'rows',
			'filters' => 'side',
			'columns' => 3,
			'count'   => 12,
			'order'   => '',
			'group'   => $blocklify_ai_term ? $blocklify_ai_term->term_id : 0,
			'star'    => false,
			'fields'  => array(),
			'tone'    => 'light',
		)
	);

	echo $blocklify_ai_html; // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped where it is drawn.
	?>
</div>
