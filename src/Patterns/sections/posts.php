<?php
/**
 * Entries of any kind on the site: articles, pages, products, events, whatever a plugin or a theme has added. They are lists
 * of WordPress itself, with the fields of the entries as normal texts.
 *
 * @package Mantrio
 */

use Mantrio\Blocks\Data;
use Mantrio\Patterns\Blocks;
use Mantrio\Patterns\Fields as F;
use Mantrio\Patterns\Library;

defined( 'ABSPATH' ) || exit;

$fields = static function ( $title, $count, $columns ) {
	return array_merge(
		F::intro( '', $title, '' ),
		array(
			'type'        => array( 'type' => 'entrytype', 'default' => 'post' ),
			'group'       => array( 'type' => 'entrygroup', 'default' => '' ),
			'sort'        => array( 'type' => 'choice', 'choices' => array( 'new', 'old', 'abc', 'byhand', 'chance' ), 'default' => 'new', 'list' => true ),
			'count'       => array( 'type' => 'amount', 'min' => 1, 'max' => 24, 'default' => $count ),
			'columns'     => array( 'type' => 'choice', 'choices' => array( 'col1', 'col2', 'col3', 'col4' ), 'default' => $columns ),
			'showphoto'   => array( 'type' => 'toggle', 'default' => true ),
			'showexcerpt' => array( 'type' => 'toggle', 'default' => true ),
			'showdate'    => array( 'type' => 'toggle', 'default' => false ),
			'values'      => F::items( array( 'key' => array( 'type' => 'entrykey', 'default' => '' ), 'before' => F::text(), 'after' => F::text() ), array(), 5 ),
			'read'        => array( 'name' => __( 'Link below each entry', 'mantrabrain-starter-sites' ) ) + F::text(),
			'pages'       => array( 'name' => __( 'Further entries', 'mantrabrain-starter-sites' ), 'type' => 'choice', 'choices' => array( 'nopages', 'numbers', 'older' ), 'default' => 'nopages' ),
			'button'      => F::text(),
			'button_url'  => F::url(),
		)
	);
};

/** WordPress would show articles where it does not know the type. */
$needs = static function ( $d ) {
	return array( 'type-' . $d['type'] );
};

/** Colour and size of a block that is filled for each entry. */
$look = static function ( $color, $size, $bottom, $more = array() ) {
	return array(
		'style' => array(
			'color'      => array( 'text' => $color ),
			'elements'   => array( 'link' => array( 'color' => array( 'text' => $color ) ) ),
			'spacing'    => array( 'margin' => array( 'top' => '0', 'bottom' => $bottom ) ),
			'typography' => array( 'fontSize' => $size ) + $more,
		),
	);
};

/** A field as a paragraph of WordPress that takes its text from the entry. */
$value = static function ( $row, $t ) use ( $look ) {
	$plain = static function ( $text ) {
		return preg_replace( '/\{\{.*?\}\}/', '', $text );
	};
	$args  = array( 'key' => strpos( $row['key'], ':' ) ? $row['key'] : 'field:' . $row['key'], 'before' => '' === $row['before'] ? '' : $plain( $row['before'] ) . ' ', 'after' => '' === $row['after'] ? '' : ' ' . $plain( $row['after'] ) );
	$attrs = array( 'metadata' => array( 'bindings' => array( 'content' => array( 'source' => Data::SOURCE, 'args' => array_filter( $args ) ) ) ) ) + $look( $t->color( 'text' ), '16px', '4px' );

	return Blocks::block( 'paragraph', $attrs, '<p class="has-text-color has-link-color" style="' . esc_attr( 'margin-top:0;margin-bottom:4px;color:' . $t->color( 'text' ) . ';font-size:16px' ) . '"></p>' );
};

$list = static function ( $d, $t, $columns, $entry, $class ) {
	$sort  = array( 'new' => array( 'date', 'desc' ), 'old' => array( 'date', 'asc' ), 'abc' => array( 'title', 'asc' ), 'byhand' => array( 'menu_order', 'asc' ), 'chance' => array( 'rand', 'desc' ) );
	$pages = 'nopages' === $d['pages'] || 'chance' === $d['sort'] ? '' : $d['pages'];
	$query = array( 'perPage' => (int) $d['count'], 'pages' => 0, 'offset' => 0, 'postType' => $d['type'], 'order' => $sort[ $d['sort'] ][1], 'orderBy' => $sort[ $d['sort'] ][0], 'author' => '', 'search' => '', 'exclude' => array(), 'sticky' => 'ignore', 'inherit' => false );

	if ( $d['group'] ) {
		list( $tax, $term ) = explode( ':', $d['group'] );
		$query['taxQuery']  = array( $tax => array( (int) $term ) );
	}

	$query['mantrio'] = array( 'quiet' => true ) + ( $pages ? array( 'pages' => true ) : array() );
	$id                 = 10 * ( abs( crc32( (string) wp_json_encode( array( $query, $class ) ) ) ) % 100000 ) + 3;
	$widths             = array( 1 => '', 2 => '19rem', 3 => '16rem', 4 => '13rem' );
	$template           = array(
		'style'  => array( 'spacing' => array( 'blockGap' => $columns > 1 || 'mantrio-cards' === $class ? '28px' : '0px' ) ),
		'layout' => $columns > 1 ? array( 'type' => 'grid', 'columnCount' => $columns, 'minimumColumnWidth' => $widths[ $columns ] ) : array( 'type' => 'default' ),
	);
	$more               = '';

	if ( $pages ) {
		$ink  = $t->color( 'heading' );
		$more = Blocks::block( 'query-pagination-previous', array( 'label' => __( 'Back', 'mantrabrain-starter-sites' ) ) )
			. ( 'numbers' === $pages ? Blocks::block( 'query-pagination-numbers' ) : '' )
			. Blocks::block( 'query-pagination-next', array( 'label' => __( 'More', 'mantrabrain-starter-sites' ) ) );
		$more = Blocks::block( 'query-pagination', array( 'style' => array( 'color' => array( 'text' => $ink ), 'elements' => array( 'link' => array( 'color' => array( 'text' => $ink ) ) ), 'spacing' => array( 'margin' => array( 'top' => 'clamp(32px,4vw,52px)' ) ), 'typography' => array( 'fontSize' => '16px' ) ), 'layout' => array( 'type' => 'flex', 'justifyContent' => 'center' ) ), trim( $more ) );
	}

	$none  = Blocks::block( 'query-no-results', array(), trim( Blocks::paragraph( esc_html__( 'There is nothing here yet.', 'mantrabrain-starter-sites' ) ) ) );
	$class = 'mantrio-stories mantrio-loop ' . $class . ( $columns > 1 ? ' mantrio-in-' . $columns : '' );

	return Blocks::block( 'query', array( 'queryId' => $id, 'query' => $query, 'className' => $class ), '<div class="wp-block-query ' . $class . '" id="stories-' . $id . '">' . trim( Blocks::block( 'post-template', $template, trim( $entry ) ) . $more . $none ) . '</div>' );
};

/** Title, text and fields of an entry. */
$words = static function ( $d, $t, $size ) use ( $look, $value ) {
	$html = $d['showdate'] ? Blocks::block( 'post-date', $look( $t->color( 'text' ), '14px', '6px' ) ) : '';
	$html .= Blocks::block( 'post-title', array( 'level' => '' === $d['title'] ? 2 : 3, 'isLink' => true ) + $look( $t->color( 'heading' ), $size, '8px', array( 'fontWeight' => 'var(--mantrio-weight,700)', 'lineHeight' => '1.32' ) ) );

	foreach ( $d['values'] as $row ) {
		$html .= $row['key'] ? $value( $row, $t ) : '';
	}

	$html .= $d['showexcerpt'] ? Blocks::block( 'post-excerpt', array( 'excerptLength' => 20 ) + $look( $t->color( 'text' ), '16px', '0', array( 'lineHeight' => '1.6' ) ) ) : '';
	$html .= '' !== $d['read'] ? Blocks::block( 'read-more', array( 'content' => Library::plain( preg_replace( '/\{\{.*?\}\}/', '', $d['read'] ) ) ) + $look( $t->color( 'accent' ), '16px', '0', array( 'fontWeight' => '600' ) ) ) : '';

	return $html;
};

$photo = static function ( $t, $ratio, $class = '' ) {
	return Blocks::block( 'post-featured-image', array_filter( array( 'isLink' => true, 'aspectRatio' => $ratio, 'sizeSlug' => 'medium_large', 'className' => $class, 'style' => array( 'border' => array( 'radius' => $t->radius() ), 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => $class ? '0' : '16px' ) ) ) ) ) );
};

return array(
	'posts-cards' => array(
		'title'       => __( 'Anything as cards', 'mantrabrain-starter-sites' ),
		'category'    => 'posts',
		'description' => __( 'Articles, products, events or whatever your plugins add, with a photo and the fields you choose.', 'mantrabrain-starter-sites' ),
		'needs'       => $needs,
		'fields'      => $fields( 'The latest from us', 6, 'col3' ),
		'render'      => static function ( $d, $t ) use ( $list, $words, $photo ) {
			$entry = Blocks::group( ( $d['showphoto'] ? $photo( $t, '3/2' ) : '' ) . $words( $d, $t, '21px' ), array( 'className' => 'mantrio-story', 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => '0' ) ) ) ) );

			return $t->section( $t->intro( $d ) . $list( $d, $t, (int) substr( $d['columns'], 3 ), $entry, 'mantrio-cards' ) . $t->buttons( $d, true ) );
		},
	),
	'posts-rows'  => array(
		'title'       => __( 'Anything as a list', 'mantrabrain-starter-sites' ),
		'category'    => 'posts',
		'description' => __( 'The compact version: small photos, titles and fields below each other.', 'mantrabrain-starter-sites' ),
		'needs'       => $needs,
		'fields'      => $fields( 'At a glance', 8, 'col1' ),
		'render'      => static function ( $d, $t ) use ( $list, $words, $photo ) {
			$entry = Blocks::row(
				Blocks::group( $words( $d, $t, '19px' ), array( 'className' => 'mantrio-words' ) ) . ( $d['showphoto'] ? $photo( $t, '1', 'mantrio-thumb' ) : '' ),
				'space-between',
				array( 'nowrap' => true, 'vertical' => 'top', 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => '18px' ), 'padding' => array( 'bottom' => '18px' ) ), 'border' => array( 'bottom' => array( 'color' => $t->color( 'line' ), 'width' => '1px', 'style' => 'solid' ) ) ) )
			);

			return $t->section( $t->intro( $d ) . $list( $d, $t, (int) substr( $d['columns'], 3 ), $entry, 'mantrio-rows' ) . $t->buttons( $d, false ) );
		},
	),
);
