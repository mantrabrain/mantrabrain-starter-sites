<?php
/**
 * One entry of a list.
 *
 * @package Blocklify
 */

use Blocklify\Lists\Entries;
use Blocklify\Lists\Lists;
use Blocklify\Lists\Page;
use Blocklify\Lists\Values;

defined( 'ABSPATH' ) || exit;

the_post();

if ( post_password_required() ) {
	echo '<div class="bk-one__in">' . get_the_password_form() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- Form of WordPress.
	return;
}

$blocklify_ai_list  = Page::current();
$blocklify_ai_item  = Entries::item( get_the_ID(), $blocklify_ai_list );
$blocklify_ai_back  = Lists::url( $blocklify_ai_list );
$blocklify_ai_price = '';
$blocklify_ai_key   = '';
$blocklify_ai_over  = Page::over( $blocklify_ai_item, $blocklify_ai_list );
$blocklify_ai_tags  = array();

foreach ( $blocklify_ai_list['fields'] as $blocklify_ai_name => $blocklify_ai_field ) {
	if ( 'price' === $blocklify_ai_field['type'] && ! $blocklify_ai_key ) {
		$blocklify_ai_key   = $blocklify_ai_name;
		$blocklify_ai_price = Values::plain( $blocklify_ai_item['values'][ $blocklify_ai_name ], $blocklify_ai_field, $blocklify_ai_list );
	} elseif ( 'choice' === $blocklify_ai_field['type'] && $blocklify_ai_field['card'] && '' !== $blocklify_ai_item['values'][ $blocklify_ai_name ] ) {
		$blocklify_ai_tags[] = $blocklify_ai_item['values'][ $blocklify_ai_name ];
	}
}

$blocklify_ai_photos = Page::gallery( Page::photos( $blocklify_ai_item, $blocklify_ai_list ), $blocklify_ai_item['title'] );
$blocklify_ai_text   = trim( apply_filters( 'the_content', get_the_content() ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Hook of WordPress.
$blocklify_ai_links  = $blocklify_ai_over ? '' : Page::links( $blocklify_ai_item, $blocklify_ai_list );
$blocklify_ai_ask    = $blocklify_ai_over ? '' : Page::ask( $blocklify_ai_item, $blocklify_ai_list );
$blocklify_ai_facts  = Page::facts( $blocklify_ai_item, $blocklify_ai_list, array( $blocklify_ai_key ) );
$blocklify_ai_aside  = $blocklify_ai_links || $blocklify_ai_ask;

// phpcs:disable WordPress.Security.EscapeOutput -- The pieces are escaped where they are made.
?>
<article <?php post_class( 'bk-one__in' ); ?>>
	<?php if ( $blocklify_ai_back ) : ?>
		<p class="bk-one__path"><a href="<?php echo esc_url( $blocklify_ai_back ); ?>"><?php echo \Blocklify\Design\Classes::svg( 'arrow-left', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput -- A drawing of ours. ?><?php echo esc_html( $blocklify_ai_list['many'] ); ?></a></p>
	<?php endif; ?>
	<header class="bk-one__top">
		<div>
			<h1><?php echo esc_html( $blocklify_ai_item['title'] ); ?></h1>
			<?php if ( $blocklify_ai_tags || $blocklify_ai_item['sample'] ) : ?>
				<p class="bk-one__tags"><?php echo $blocklify_ai_item['sample'] ? '<span class="is-sample">' . esc_html__( 'Sample', 'mantrabrain-starter-sites' ) . '</span>' : ''; ?><?php echo $blocklify_ai_tags ? '<span>' . implode( '</span><span>', array_map( 'esc_html', $blocklify_ai_tags ) ) . '</span>' : ''; ?></p>
			<?php endif; ?>
		</div>
		<?php if ( $blocklify_ai_price ) : ?>
			<p class="bk-one__price"><span class="bk-hide"><?php echo esc_html( $blocklify_ai_list['fields'][ $blocklify_ai_key ]['label'] ); ?>: </span><?php echo esc_html( $blocklify_ai_price ); ?></p>
		<?php endif; ?>
	</header>
	<?php if ( $blocklify_ai_over ) : ?>
		<?php /* translators: %s: date */ ?>
		<p class="bk-one__over"><?php echo esc_html( sprintf( __( 'This ended on %s.', 'mantrabrain-starter-sites' ), $blocklify_ai_over ) ); ?></p>
	<?php endif; ?>
	<?php echo $blocklify_ai_photos; ?>
	<div class="bk-one__body<?php echo $blocklify_ai_aside ? ' has-aside' : ''; ?>">
		<div class="bk-one__main">
			<?php echo $blocklify_ai_facts; ?>
			<?php if ( '' !== $blocklify_ai_text ) : ?>
				<div class="bk-content"><?php echo $blocklify_ai_text; ?></div>
			<?php endif; ?>
			<?php echo Page::texts( $blocklify_ai_item, $blocklify_ai_list ); ?>
		</div>
		<?php if ( $blocklify_ai_aside ) : ?>
			<aside class="bk-one__aside">
				<?php echo $blocklify_ai_links ? '<p class="bk-one__links">' . $blocklify_ai_links . '</p>' : ''; ?>
				<?php echo $blocklify_ai_ask; ?>
			</aside>
		<?php endif; ?>
	</div>
	<?php echo Page::similar( $blocklify_ai_item, $blocklify_ai_list ); ?>
</article>
