<?php
/**
 * One entry of a list.
 *
 * @package Mantrio
 */

use Mantrio\Lists\Entries;
use Mantrio\Lists\Lists;
use Mantrio\Lists\Page;
use Mantrio\Lists\Values;

defined( 'ABSPATH' ) || exit;

the_post();

if ( post_password_required() ) {
	echo '<div class="mantrio-one__in">' . get_the_password_form() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- Form of WordPress.
	return;
}

$mantrio_list  = Page::current();
$mantrio_item  = Entries::item( get_the_ID(), $mantrio_list );
$mantrio_back  = Lists::url( $mantrio_list );
$mantrio_price = '';
$mantrio_key   = '';
$mantrio_over  = Page::over( $mantrio_item, $mantrio_list );
$mantrio_tags  = array();

foreach ( $mantrio_list['fields'] as $mantrio_name => $mantrio_field ) {
	if ( 'price' === $mantrio_field['type'] && ! $mantrio_key ) {
		$mantrio_key   = $mantrio_name;
		$mantrio_price = Values::plain( $mantrio_item['values'][ $mantrio_name ], $mantrio_field, $mantrio_list );
	} elseif ( 'choice' === $mantrio_field['type'] && $mantrio_field['card'] && '' !== $mantrio_item['values'][ $mantrio_name ] ) {
		$mantrio_tags[] = $mantrio_item['values'][ $mantrio_name ];
	}
}

$mantrio_photos = Page::gallery( Page::photos( $mantrio_item, $mantrio_list ), $mantrio_item['title'] );
$mantrio_text   = trim( apply_filters( 'the_content', get_the_content() ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Hook of WordPress.
$mantrio_links  = $mantrio_over ? '' : Page::links( $mantrio_item, $mantrio_list );
$mantrio_ask    = $mantrio_over ? '' : Page::ask( $mantrio_item, $mantrio_list );
$mantrio_facts  = Page::facts( $mantrio_item, $mantrio_list, array( $mantrio_key ) );
$mantrio_aside  = $mantrio_links || $mantrio_ask;

// phpcs:disable WordPress.Security.EscapeOutput -- The pieces are escaped where they are made.
?>
<article <?php post_class( 'mantrio-one__in' ); ?>>
	<?php if ( $mantrio_back ) : ?>
		<p class="mantrio-one__path"><a href="<?php echo esc_url( $mantrio_back ); ?>"><?php echo \Mantrio\Design\Classes::svg( 'arrow-left', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput -- A drawing of ours. ?><?php echo esc_html( $mantrio_list['many'] ); ?></a></p>
	<?php endif; ?>
	<header class="mantrio-one__top">
		<div>
			<h1><?php echo esc_html( $mantrio_item['title'] ); ?></h1>
			<?php if ( $mantrio_tags || $mantrio_item['sample'] ) : ?>
				<p class="mantrio-one__tags"><?php echo $mantrio_item['sample'] ? '<span class="is-sample">' . esc_html__( 'Sample', 'mantrabrain-starter-sites' ) . '</span>' : ''; ?><?php echo $mantrio_tags ? '<span>' . implode( '</span><span>', array_map( 'esc_html', $mantrio_tags ) ) . '</span>' : ''; ?></p>
			<?php endif; ?>
		</div>
		<?php if ( $mantrio_price ) : ?>
			<p class="mantrio-one__price"><span class="mantrio-hide"><?php echo esc_html( $mantrio_list['fields'][ $mantrio_key ]['label'] ); ?>: </span><?php echo esc_html( $mantrio_price ); ?></p>
		<?php endif; ?>
	</header>
	<?php if ( $mantrio_over ) : ?>
		<?php /* translators: %s: date */ ?>
		<p class="mantrio-one__over"><?php echo esc_html( sprintf( __( 'This ended on %s.', 'mantrabrain-starter-sites' ), $mantrio_over ) ); ?></p>
	<?php endif; ?>
	<?php echo $mantrio_photos; ?>
	<div class="mantrio-one__body<?php echo $mantrio_aside ? ' has-aside' : ''; ?>">
		<div class="mantrio-one__main">
			<?php echo $mantrio_facts; ?>
			<?php if ( '' !== $mantrio_text ) : ?>
				<div class="mantrio-content"><?php echo $mantrio_text; ?></div>
			<?php endif; ?>
			<?php echo Page::texts( $mantrio_item, $mantrio_list ); ?>
		</div>
		<?php if ( $mantrio_aside ) : ?>
			<aside class="mantrio-one__aside">
				<?php echo $mantrio_links ? '<p class="mantrio-one__links">' . $mantrio_links . '</p>' : ''; ?>
				<?php echo $mantrio_ask; ?>
			</aside>
		<?php endif; ?>
	</div>
	<?php echo Page::similar( $mantrio_item, $mantrio_list ); ?>
</article>
