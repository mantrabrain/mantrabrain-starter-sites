<?php
/**
 * Sections that show the entries of a list: homes, jobs, places and the like.
 *
 * As long as a list is only planned, the studio shows samples in it. The launch makes the list.
 *
 * @package Blocklify
 */

use Blocklify\Lists\Block;
use Blocklify\Lists\Lists;
use Blocklify\Patterns\Fields as F;
use Blocklify\Patterns\Library;

defined( 'ABSPATH' ) || exit;

$which  = array( 'list' => array( 'type' => 'list', 'default' => '' ) );
$group  = array( 'group' => array( 'type' => 'listcat', 'default' => 0 ) );
$fields = array( 'show' => array( 'type' => 'listfields', 'default' => array() ) );
$count  = static function ( $default ) {
	return array( 'count' => array( 'type' => 'choice', 'choices' => array( '3', '4', '6', '8', '9', '12', '18', '24' ), 'default' => $default ) );
};
$order  = array( 'order' => array( 'type' => 'listorder', 'default' => '' ) );
$button = static function ( $text ) {
	return array( 'button' => F::text( $text ) );
};

/** A list that was removed takes its sections with it. */
$needs = static function ( $d ) {
	$one = Lists::pick( $d['list'] );

	return $one ? array( 'list-' . $one['id'] ) : ( Lists::is_gone( $d['list'] ) ? array( 'list-' . $d['list'] ) : array() );
};

/** The block, and the button to the whole list below it. */
$list = static function ( $d, $t, $attrs, $center = false ) {
	if ( Library::is_draft() ) {
		Block::in_studio();
	}

	$one = Lists::pick( $d['list'] );
	$one = $one || ! Library::is_draft() || Lists::is_gone( $d['list'] ) ? $one : Lists::from_kind( $d['list'] ? $d['list'] : 'property' );

	if ( ! $one ) {
		return '';
	}

	$url  = Lists::url( $one );
	$html = Block::markup(
		array_merge(
			array(
				'list'     => $one['id'],
				'count'    => isset( $d['count'] ) ? (int) $d['count'] : 0,
				'group'    => isset( $d['group'] ) ? $d['group'] : 0,
				'order'    => isset( $d['order'] ) ? $d['order'] : '',
				'fields'   => isset( $d['show'] ) ? $d['show'] : array(),
				'tone'     => 'light' === $t->name ? '' : $t->name,
				'link'     => $url,
				'linkText' => $url ? $one['many'] : '',
			),
			$attrs
		)
	);

	return $html . ( ! empty( $d['button'] ) ? $t->buttons( array( 'button' => $d['button'], 'button_url' => $url ? $url : '#' ), $center, '40px' ) : '' );
};

return array(
	'list-search'   => array(
		'title'       => __( 'Whole list with search and filters', 'mantrabrain-starter-sites' ),
		'category'    => 'lists',
		'description' => __( 'Everything in one place. People search, filter and sort, and can send each other the result.', 'mantrabrain-starter-sites' ),
		'needs'       => $needs,
		'fields'      => array_merge( F::intro( '', 'Find what fits you', '' ), $which, array( 'layout' => array( 'type' => 'choice', 'choices' => array( 'cards', 'rows', 'table' ), 'default' => 'cards' ) ), $count( '12' ), $order, $fields ),
		'render'      => static function ( $d, $t ) use ( $list ) {
			return $t->section( $t->intro( $d ) . $list( $d, $t, array( 'filters' => 'side', 'show' => $d['layout'], 'columns' => 'cards' === $d['layout'] ? 3 : 0 ) ) );
		},
	),
	'list-filter'   => array(
		'title'       => __( 'Whole list, filters above it', 'mantrabrain-starter-sites' ),
		'category'    => 'lists',
		'description' => __( 'The same, with the search in one line above the entries.', 'mantrabrain-starter-sites' ),
		'needs'       => $needs,
		'fields'      => array_merge( F::intro( '', 'Have a look around', '' ), $which, array( 'layout' => array( 'type' => 'choice', 'choices' => array( 'cards', 'rows', 'table' ), 'default' => 'rows' ) ), $count( '12' ), $order, $fields ),
		'render'      => static function ( $d, $t ) use ( $list ) {
			return $t->section( $t->intro( $d ) . $list( $d, $t, array( 'filters' => 'top', 'show' => $d['layout'], 'columns' => 'cards' === $d['layout'] ? 3 : 0 ) ) );
		},
	),
	'list-cards'    => array(
		'title'       => __( 'Entries as cards', 'mantrabrain-starter-sites' ),
		'category'    => 'lists',
		'description' => __( 'The newest entries of a list, or of one category, with photo.', 'mantrabrain-starter-sites' ),
		'needs'       => $needs,
		'fields'      => array_merge( F::intro( 'New', 'Fresh in our list', '' ), $which, $group, $count( '6' ), $order, $fields, $button( 'See all' ) ),
		'render'      => static function ( $d, $t ) use ( $list ) {
			return $t->section( $t->intro( $d ) . $list( $d, $t, array( 'show' => 'cards', 'columns' => (int) $d['count'] % 3 ? 4 : 3 ), true ) );
		},
	),
	'list-featured' => array(
		'title'       => __( 'Entries you recommend', 'mantrabrain-starter-sites' ),
		'category'    => 'lists',
		'description' => __( 'One large and the others beside it. Only entries with a star, or the newest ones.', 'mantrabrain-starter-sites' ),
		'tone'        => 'soft',
		'needs'       => $needs,
		'fields'      => array_merge( F::intro( 'Recommended', 'Worth a closer look', '' ), $which, array( 'star' => array( 'type' => 'toggle', 'default' => false ) ), $group, $count( '4' ), $fields, $button( 'See all' ) ),
		'render'      => static function ( $d, $t ) use ( $list ) {
			return $t->section( $t->intro( $d ) . $list( $d, $t, array( 'show' => 'lead', 'star' => $d['star'], 'order' => $d['star'] ? '' : 'starfirst' ) ) );
		},
	),
	'list-rows'     => array(
		'title'       => __( 'Entries as rows', 'mantrabrain-starter-sites' ),
		'category'    => 'lists',
		'description' => __( 'One below the other: good for jobs, dates and everything with more text than photo.', 'mantrabrain-starter-sites' ),
		'needs'       => $needs,
		'fields'      => array_merge( F::intro( '', 'What is there right now', '' ), array( 'list' => array( 'type' => 'list', 'default' => 'job' ) ), $group, $count( '6' ), $order, $fields, $button( 'See all' ) ),
		'render'      => static function ( $d, $t ) use ( $list ) {
			return $t->section( $t->intro( $d ) . $list( $d, $t, array( 'show' => 'rows' ) ) );
		},
	),
	'list-table'    => array(
		'title'       => __( 'Entries as a table', 'mantrabrain-starter-sites' ),
		'category'    => 'lists',
		'description' => __( 'All facts side by side, easy to compare. On a phone every entry becomes a small card.', 'mantrabrain-starter-sites' ),
		'needs'       => $needs,
		'fields'      => array_merge( F::intro( '', 'Side by side', '' ), $which, $group, $count( '8' ), $order, $fields, $button( 'See all' ) ),
		'render'      => static function ( $d, $t ) use ( $list ) {
			return $t->section( $t->intro( $d ) . $list( $d, $t, array( 'show' => 'table' ) ) );
		},
	),
	'list-find'     => array(
		'title'       => __( 'Large search field', 'mantrabrain-starter-sites' ),
		'category'    => 'lists',
		'description' => __( 'For the top of a page. It leads to the whole list, with the categories below it.', 'mantrabrain-starter-sites' ),
		'tone'        => 'soft',
		'needs'       => $needs,
		'fields'      => array_merge( F::intro( '', 'What are you looking for?', '' ), $which ),
		'render'      => static function ( $d, $t ) use ( $list ) {
			return $t->section( $t->intro( $d, true ) . $list( $d, $t, array( 'show' => 'find', 'count' => 0 ), true ) );
		},
	),
);
