<?php
/**
 * Announcements: a bar, a card in the corner, or a window. Like header and footer they are no part of a page, so they are
 * plain HTML. How they open is in Builder/Announce.php.
 *
 * @package Mantrio
 */

use Mantrio\Forms\Form;
use Mantrio\Forms\Questions;
use Mantrio\Patterns\Fields as F;
use Mantrio\Patterns\Library;

defined( 'ABSPATH' ) || exit;

$words = array(
	'title'      => F::text( 'Something new' ),
	'text'       => F::long( 'Say in one or two sentences what is new, and what people should do now.' ),
	'button'     => F::text( 'Read more' ) + array( 'unless' => 'withform' ),
	'button_url' => F::url( 'page:contact' ) + array( 'unless' => 'withform' ),
);

$group = array( 'group' => 'showing', 'ai' => false );
$where = array(
	'pages' => array( 'type' => 'pages', 'default' => array() ) + $group,
	'from'  => array( 'type' => 'day', 'default' => '' ) + $group,
	'until' => array( 'type' => 'day', 'default' => '' ) + $group,
);
$again = array( 'type' => 'amount', 'default' => 7, 'min' => 1, 'max' => 365, 'unit' => __( 'days', 'mantrabrain-starter-sites' ) );
$opens = array(
	'when'    => array( 'type' => 'choice', 'choices' => array( 'wait', 'read', 'leave', 'click' ), 'default' => 'wait', 'list' => true ) + $group,
	'seconds' => array( 'type' => 'amount', 'default' => 8, 'min' => 3, 'max' => 120, 'if' => array( 'when', 'wait' ) ) + $group,
);

// Questions and settings of a form, only when there is one.
$form = array( 'withform' => array( 'type' => 'toggle', 'default' => false, 'help' => __( 'For example to sign up for news. It takes the place of the button.', 'mantrabrain-starter-sites' ) ) );
foreach ( Questions::fields( 'newsletter' ) as $name => $field ) {
	$form[ 'button' === $name ? 'send' : $name ] = $field + array( 'if' => 'withform' );
}

$plain = static function ( $text ) {
	return Library::plain( preg_replace( '/\{\{.*?\}\}/', '', $text ) );
};

/** Attributes the script reads. */
$data = static function ( $d, $more ) use ( $plain ) {
	$html = '';
	$more = array(
		// Something new is shown again, whatever was closed before.
		'id'    => 'mantrio-' . substr( md5( $plain( $d['title'] ) . '|' . $plain( $d['text'] ) ), 0, 10 ),
		'days'  => $d['days'],
		'until' => $d['until'] ? ( new DateTimeImmutable( $d['until'] . ' 23:59:59', wp_timezone() ) )->getTimestamp() : '',
	) + $more;

	foreach ( $more as $name => $value ) {
		$html .= '' === $value ? '' : ' data-' . $name . '="' . esc_attr( $value ) . '"';
	}

	return $html;
};

$cross = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>';

$link = static function ( $d ) {
	return '' === $d['button'] || '' === $d['button_url'] && ! Library::is_marked() ? '' : '<a class="mantrio-announce__go" href="' . esc_url( $d['button_url'] ? $d['button_url'] : '#', array( 'http', 'https', 'mailto', 'tel' ) ) . '">' . $d['button'] . '</a>';
};

$inside = static function ( $d, $t ) use ( $link, $plain ) {
	return ( $d['photo'] ? '<img class="mantrio-announce__photo" src="' . esc_url( $d['photo']['url'] ) . '" alt="' . esc_attr( $d['photo']['alt'] ) . '"' . ( isset( $d['photo']['at'] ) ? ' style="object-position:' . $d['photo']['at'][0] . '% ' . $d['photo']['at'][1] . '%"' : '' ) . ' loading="lazy">' : '' )
		. '<div class="mantrio-announce__in">'
		. ( '' !== $d['title'] ? '<h2 id="mantrio-announce-title" tabindex="-1" autofocus>' . $d['title'] . '</h2>' : '' )
		. ( '' !== $d['text'] ? '<p>' . $d['text'] . '</p>' : '' )
		. ( $d['withform'] ? Form::of_section( array( 'button' => $d['send'] ) + $d, $t->name, $plain( $d['email'] ) ) : $link( $d ) )
		. '</div>';
};

$name = static function ( $d ) {
	return '' !== $d['title'] ? ' aria-labelledby="mantrio-announce-title"' : ' aria-label="' . esc_attr__( 'Announcement', 'mantrabrain-starter-sites' ) . '"';
};

return array(
	'notice-bar'    => array(
		'title'       => __( 'Bar at the top', 'mantrabrain-starter-sites' ),
		'category'    => 'notice',
		'frame'       => 'announce',
		'tone'        => 'brand',
		'description' => __( 'One line above everything. Quiet, and always there.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge(
			$words,
			$where,
			array(
				'close' => array( 'type' => 'toggle', 'default' => true ) + $group,
				'days'  => $again + $group + array( 'if' => 'close' ),
			)
		),
		'render'      => static function ( $d, $t ) use ( $data, $cross, $link ) {
			$title = '' !== $d['title'] ? '<strong>' . $d['title'] . '</strong> ' : '';

			return '<aside id="mantrio-announce" class="mantrio-announce is-bar is-tone-' . $t->name . '" aria-label="' . esc_attr__( 'Announcement', 'mantrabrain-starter-sites' ) . '"' . $data( $d, array( 'bar' => 1 ) ) . '><div class="mantrio-announce__line"><p>' . $title . $d['text'] . '</p>' . $link( $d ) . '</div>'
				. ( $d['close'] ? '<button type="button" class="mantrio-announce__x" aria-label="' . esc_attr__( 'Close', 'mantrabrain-starter-sites' ) . '"' . ( Library::is_marked() ? '' : ' hidden' ) . '>' . $cross . '</button>' : '' ) . '</aside>';
		},
	),
	'notice-card'   => array(
		'title'       => __( 'Card in the corner', 'mantrabrain-starter-sites' ),
		'category'    => 'notice',
		'frame'       => 'announce',
		'description' => __( 'Comes up at the side. People can go on reading.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge( $words, array( 'photo' => F::photo() ), $form, $opens, $where, array( 'days' => $again + $group ) ),
		'render'      => static function ( $d, $t ) use ( $data, $cross, $inside, $name ) {
			// It does not take the cursor away from what people are doing.
			return '<section popover="manual" id="mantrio-announce" class="mantrio-announce is-card is-tone-' . $t->name . '"' . $name( $d ) . $data( $d, array( 'when' => $d['when'], 'wait' => $d['seconds'] ) ) . '>' . str_replace( ' tabindex="-1" autofocus', '', $inside( $d, $t ) )
				. '<button type="button" class="mantrio-announce__x" popovertarget="mantrio-announce" popovertargetaction="hide" aria-label="' . esc_attr__( 'Close', 'mantrabrain-starter-sites' ) . '">' . $cross . '</button></section>';
		},
	),
	'notice-window' => array(
		'title'       => __( 'Window', 'mantrabrain-starter-sites' ),
		'category'    => 'notice',
		'frame'       => 'announce',
		'description' => __( 'Stands in front of the page until people close it. For what really matters.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge( $words, array( 'photo' => F::photo( 'corner' ) ), $form, $opens, $where, array( 'days' => $again + $group ) ),
		'render'      => static function ( $d, $t ) use ( $data, $cross, $inside, $name ) {
			return '<dialog id="mantrio-announce" class="mantrio-announce is-window is-tone-' . $t->name . ( $d['photo'] ? ' has-photo' : '' ) . '"' . $name( $d ) . $data( $d, array( 'when' => $d['when'], 'wait' => $d['seconds'] ) ) . '><div class="mantrio-announce__box">' . $inside( $d, $t )
				. '<form method="dialog" class="mantrio-announce__close"><button class="mantrio-announce__x" aria-label="' . esc_attr__( 'Close', 'mantrabrain-starter-sites' ) . '">' . $cross . '</button></form></div></dialog>';
		},
	),
);
