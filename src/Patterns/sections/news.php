<?php
/**
 * Sections made of posts, for news portals, magazines and blogs. They are lists of WordPress itself, so they change with
 * every new post and stay when the plugin goes.
 *
 * @package Mantrio
 */

use Mantrio\News\Stories;
use Mantrio\Patterns\Blocks;
use Mantrio\Patterns\Fields as F;
use Mantrio\Patterns\Library;

defined( 'ABSPATH' ) || exit;

$many = static function ( $choices, $default ) {
	return array( 'type' => 'choice', 'choices' => $choices, 'default' => $default );
};

$switch = static function ( $on ) {
	return array( 'type' => 'toggle', 'default' => $on );
};

$topic = array( 'type' => 'term', 'taxonomy' => 'category', 'default' => 0 );

/** The fields in the order in which people ask for them. "show" says what is on at the start. */
$fields = static function ( $title, $count, $show, $more = '', $extra = array() ) use ( $switch, $topic ) {
	$fields = array( 'title' => F::text( $title ), 'topic' => $topic, 'count' => $count ) + $extra + array( 'more' => F::text( $more ) );

	foreach ( array( 'showtopic', 'showdate', 'showauthor', 'showexcerpt' ) as $name ) {
		$fields[ $name ] = $switch( in_array( $name, $show, true ) );
	}

	return $fields + array( 'fresh' => $switch( true ) );
};

/** Colour and size of a dynamic block. */
$look = static function ( $color, $size, $more = array() ) {
	return array(
		'style' => array_replace_recursive(
			array(
				'color'      => array( 'text' => $color ),
				'elements'   => array( 'link' => array( 'color' => array( 'text' => $color ) ) ),
				'spacing'    => array( 'margin' => array( 'top' => '0', 'bottom' => '0' ) ),
				'typography' => array( 'fontSize' => $size ),
			),
			$more
		),
	);
};

/**
 * Things below each other. The spaces are margins of the things themselves, because classic themes know no block gap.
 *
 * @param array $parts Functions that get the space above and return a block, or nothing for what is turned off.
 */
$stack = static function ( $parts, $gap, $attrs = array() ) {
	$html = '';

	foreach ( array_filter( $parts ) as $part ) {
		$html .= $part( '' === $html ? '0' : $gap );
	}

	return Blocks::group( $html, array_replace_recursive( array( 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => '0' ) ) ) ), $attrs ) );
};

$photo = static function ( $t, $ratio, $size, $margin, $class = '' ) {
	return Blocks::block(
		'post-featured-image',
		array_filter(
			array(
				'isLink'      => true,
				'aspectRatio' => $ratio,
				'sizeSlug'    => $size,
				'className'   => $class,
				'style'       => array( 'border' => array( 'radius' => $t->radius() ), 'spacing' => array( 'margin' => $margin + array( 'top' => '0', 'bottom' => '0' ) ) ),
			)
		)
	);
};

/** Category, title, text, author and date of a story. */
$words = static function ( $d, $t, $size, $level, $excerpt = 0, $gap = '10px' ) use ( $look, $stack ) {
	$small = $t->color( 'text' );
	$piece = static function ( $name, $attrs, $style ) {
		return static function ( $top ) use ( $name, $attrs, $style ) {
			$style['style']['spacing']['margin']['top'] = $top;

			return Blocks::block( $name, $attrs + $style );
		};
	};
	$meta  = ( $d['showauthor'] ? Blocks::block( 'post-author-name', array( 'isLink' => true ) + $look( $t->color( 'heading' ), '14px', array( 'typography' => array( 'fontWeight' => '600' ), 'spacing' => array( 'margin' => array( 'right' => '6px' ) ) ) ) ) : '' )
		. ( $d['showdate'] ? Blocks::block( 'post-date', $look( $small, '14px' ) ) : '' );

	return $stack(
		array(
			$d['showtopic'] ? $piece( 'post-terms', array( 'term' => 'category' ), $look( $t->color( 'accent' ), '14px', array( 'typography' => array( 'fontWeight' => '600', 'lineHeight' => '1.4' ) ) ) ) : null,
			$piece( 'post-title', array( 'level' => $level, 'isLink' => true ), $look( $t->color( 'heading' ), $size, array( 'typography' => array( 'fontWeight' => 'var(--mantrio-weight,700)', 'lineHeight' => false !== strpos( $size, 'vw' ) ? '1.14' : '1.32', 'letterSpacing' => '-0.01em' ) ) ) ),
			$excerpt && $d['showexcerpt'] ? $piece( 'post-excerpt', array( 'excerptLength' => $excerpt ), $look( $small, $excerpt > 24 ? '18px' : '16px', array( 'typography' => array( 'lineHeight' => '1.6' ) ) ) ) : null,
			$meta ? static function ( $top ) use ( $meta ) {
				return Blocks::row( $meta, 'left', array( 'style' => array( 'spacing' => array( 'blockGap' => '8px', 'margin' => array( 'top' => $top, 'bottom' => '0' ) ) ) ) );
			} : null,
		),
		$gap
	);
};

/** Photo above, words below. */
$story = static function ( $image, $text, $attrs = array() ) {
	return Blocks::group( $image . $text, array_replace_recursive( array( 'className' => 'mantrio-story', 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => '0' ) ) ) ), $attrs ) );
};

$under = static function ( $t, $space ) {
	return array(
		'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => $space ), 'padding' => array( 'bottom' => $space ) ),
		'border'  => array( 'bottom' => array( 'color' => $t->color( 'line' ), 'width' => '1px', 'style' => 'solid' ) ),
	);
};

/** Words on the left and a small photo on the right, so that the words stand in one line with and without photos. */
$line = static function ( $d, $t, $size, $level, $excerpt = 0 ) use ( $words, $photo, $under ) {
	return Blocks::row(
		Blocks::group( $words( $d, $t, $size, $level, $excerpt, '6px' ), array( 'className' => 'mantrio-words' ) ) . $photo( $t, '1', 'medium', array( 'left' => '12px' ), 'mantrio-thumb' ),
		'space-between',
		array( 'nowrap' => true, 'vertical' => 'top', 'style' => $under( $t, '18px' ) )
	);
};

/** Number of a list, always the same for the same section. */
$number = static function ( $d, $part ) {
	unset( $d['title'], $d['more'] );

	return 10 * ( abs( crc32( (string) wp_json_encode( array( $d, $part ) ) ) ) % 100000 ) + 1;
};

/** A list of posts. $o: count, columns, gap, topic, offset, class, pinned, after, quiet, pages. */
$list = static function ( $d, $inner, $o ) use ( $number ) {
	$topic = isset( $o['topic'] ) ? $o['topic'] : Stories::resolve( $d['topic'] );
	$own   = array_filter(
		array(
			'fresh'  => ! empty( $d['fresh'] ),
			'pinned' => ! empty( $o['pinned'] ),
			'after'  => isset( $o['after'] ) ? $o['after'] : 0,
			'quiet'  => ! empty( $o['quiet'] ),
			'pages'  => ! empty( $o['pages'] ),
			'fill'   => ! empty( $o['fill'] ),
		)
	);
	$id    = isset( $o['id'] ) ? $o['id'] : $number( $d, $o['class'] . $topic . '-' . ( isset( $o['offset'] ) ? $o['offset'] : 0 ) );
	$query = array( 'perPage' => (int) $o['count'], 'pages' => 0, 'offset' => isset( $o['offset'] ) ? $o['offset'] : 0, 'postType' => 'post', 'order' => 'desc', 'orderBy' => 'date', 'author' => '', 'search' => '', 'exclude' => array(), 'sticky' => 'ignore', 'inherit' => false );

	if ( $topic ) {
		$query['taxQuery'] = array( 'category' => array( $topic ) );
	}

	$query['mantrio'] = $own ? $own : array( 'plain' => true );
	$columns            = isset( $o['columns'] ) ? (int) $o['columns'] : 1;
	$widths             = array( 2 => '19rem', 3 => '16rem', 4 => '13rem' );
	$width              = isset( $o['width'] ) ? $o['width'] : ( isset( $widths[ $columns ] ) ? $widths[ $columns ] : '' );
	$template           = array(
		'style'  => array( 'spacing' => array( 'blockGap' => isset( $o['gap'] ) ? $o['gap'] : '0px' ) ),
		'layout' => $columns > 1 ? array( 'type' => 'grid', 'columnCount' => $columns, 'minimumColumnWidth' => $width ) : array( 'type' => 'default' ),
	);
	$name               = 'stories-' . $id;
	$class              = 'mantrio-stories ' . $o['class'] . ( $columns > 1 ? ' mantrio-in-' . $columns : '' );
	$pages              = '';

	if ( ! empty( $o['pages'] ) ) {
		$pages = Blocks::block( 'query-pagination-previous', array( 'label' => __( 'Newer', 'mantrabrain-starter-sites' ) ) )
			. ( 'numbers' === $o['pages'] ? Blocks::block( 'query-pagination-numbers' ) : '' )
			. Blocks::block( 'query-pagination-next', array( 'label' => __( 'Older stories', 'mantrabrain-starter-sites' ) ) );
		$pages = Blocks::block( 'query-pagination', array( 'style' => array( 'color' => array( 'text' => $o['ink'] ), 'elements' => array( 'link' => array( 'color' => array( 'text' => $o['ink'] ) ) ), 'spacing' => array( 'margin' => array( 'top' => 'clamp(32px,4vw,52px)' ) ), 'typography' => array( 'fontSize' => '16px' ) ), 'layout' => array( 'type' => 'flex', 'justifyContent' => 'center' ) ), trim( $pages ) );
	}

	// Of two lists in a section only the first one may say that there is nothing.
	$none = isset( $o['after'] ) || ! empty( $o['quiet'] ) ? '' : Blocks::block( 'query-no-results', array(), trim( Blocks::paragraph( esc_html__( 'There are no stories here yet.', 'mantrabrain-starter-sites' ) ) ) );

	return Blocks::block( 'query', array( 'queryId' => $id, 'query' => $query, 'className' => $class ), '<div class="wp-block-query ' . $class . '" id="' . $name . '">' . trim( Blocks::block( 'post-template', $template, trim( $inner ) ) . $pages . $none ) . '</div>' );
};

/** Title of a section, and the way to all of its stories. */
$head = static function ( $d, $t ) {
	$topic = Stories::resolve( $d['topic'] );
	$url   = Stories::url( $topic );
	$title = $d['title'];

	if ( '' === $title && $topic ) {
		$title = esc_html( get_term_field( 'name', $topic, 'category', 'raw' ) );
	}

	$more  = '' !== $d['more'] && $url ? Blocks::paragraph(
		'<a href="' . esc_url( $url ) . '">' . $d['more'] . '</a>',
		array(
			'style' => array(
				'spacing'    => array( 'margin' => array( 'top' => '0', 'bottom' => '0' ) ),
				'elements'   => array( 'link' => array( 'color' => array( 'text' => $t->color( 'accent' ) ) ) ),
				'typography' => array( 'fontSize' => '15px', 'fontWeight' => '600' ),
			),
		)
	) : '';
	$title = $t->title( $title && $topic && $url ? '<a href="' . esc_url( $url ) . '">' . $title . '</a>' : $title, 'm', 2, false, '0px' );

	if ( '' === $title . $more ) {
		return '';
	}

	return Blocks::row(
		$title . $more,
		'space-between',
		array(
			'vertical'  => 'center',
			'className' => 'mantrio-storyhead',
			'style'     => array(
				'spacing'  => array( 'padding' => array( 'top' => '14px' ), 'margin' => array( 'top' => '0', 'bottom' => '26px' ), 'blockGap' => '6px 24px' ),
				'elements' => array( 'link' => array( 'color' => array( 'text' => $t->color( 'heading' ) ) ) ),
				'border'   => array( 'top' => array( 'color' => $t->color( 'heading' ), 'width' => '2px', 'style' => 'solid' ) ),
			),
		)
	);
};

/** In the studio, while there is nothing to show: where the stories will stand. Visitors never see it. */
$waiting = static function ( $d, $t, $columns, $topics = array() ) {
	if ( ! Library::is_marked() ) {
		return '';
	}

	$topics = $topics ? $topics : array( Stories::resolve( $d['topic'] ) );

	foreach ( $topics as $topic ) {
		if ( Stories::count( $topic ) ) {
			return '';
		}
	}

	$name = $topics[0] ? get_term_field( 'name', $topics[0], 'category', 'raw' ) : '';
	$note = $name && Stories::count()
		/* translators: %s: name of a category */
		? sprintf( __( 'No story in "%s" yet. The newest ones will stand here by themselves.', 'mantrabrain-starter-sites' ), $name )
		: __( 'Your stories will stand here by themselves, the newest first. You have not published one yet.', 'mantrabrain-starter-sites' );
	$bar  = static function ( $width, $height ) {
		return '<i style="display:block;width:' . $width . ';height:' . $height . 'px;margin-top:12px;border-radius:4px;background:currentColor;opacity:.13"></i>';
	};

	if ( ! $columns ) {
		return '<p style="margin:0;font-size:15px;color:' . esc_attr( $t->color( 'text' ) ) . '">' . esc_html( $note ) . '</p>';
	}

	return '<div style="color:' . esc_attr( $t->color( 'text' ) ) . '"><p style="margin:0 0 22px;font-size:16px">' . esc_html( $note ) . '</p><div aria-hidden="true" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:28px">'
		. str_repeat( '<div><i style="display:block;aspect-ratio:3/2;border-radius:' . esc_attr( $t->radius() ) . ';background:currentColor;opacity:.09"></i>' . $bar( '92%', 16 ) . $bar( '64%', 16 ) . $bar( '38%', 9 ) . '</div>', $columns ) . '</div></div>';
};

$pages  = array( 'name' => __( 'Older stories', 'mantrabrain-starter-sites' ) ) + $many( array( 'nopages', 'numbers', 'older' ), 'numbers' );
$column = array( 'count' => $many( array( '3', '4', '5', '6' ), '4' ) );

return array(
	'news-lead'    => array(
		'title'       => __( 'Large story with a list', 'mantrabrain-starter-sites' ),
		'category'    => 'blog',
		'description' => __( 'The newest story with a photo large, the next ones beside it. A post you pin in WordPress comes first.', 'mantrabrain-starter-sites' ),
		'needs'       => array( 'posts' ),
		'fields'      => $fields( '', $many( array( '4', '5', '6', '7' ), '6' ), array( 'showtopic', 'showdate', 'showauthor', 'showexcerpt' ) ),
		'render'      => static function ( $d, $t ) use ( $head, $waiting, $list, $photo, $words, $line, $story, $number ) {
			$empty = $waiting( $d, $t, 3 );

			if ( $empty ) {
				return $t->section( $head( $d, $t ) . $empty );
			}

			$level = '' !== $head( $d, $t ) ? 3 : 2;
			$first = $number( $d, 'lead' );
			$large = $list( $d, $story( $photo( $t, '3/2', 'large', array( 'bottom' => '18px' ) ), $words( $d, $t, 'clamp(28px,3.4vw,44px)', $level, 34, '12px' ) ), array( 'id' => $first, 'count' => 1, 'class' => 'mantrio-first', 'pinned' => true ) );
			$small = $list( array( 'showauthor' => false, 'showexcerpt' => false ) + $d, $line( array( 'showauthor' => false ) + $d, $t, '18px', $level ), array( 'count' => (int) $d['count'] - 1, 'offset' => 1, 'class' => 'mantrio-rows', 'after' => $first ) );

			return $t->section( $head( $d, $t ) . Blocks::columns( array( array( $large, array( 'width' => '62%' ) ), array( $small, array( 'width' => '38%' ) ) ), array( 'style' => array( 'spacing' => array( 'blockGap' => array( 'top' => '32px', 'left' => 'clamp(28px,4vw,52px)' ) ) ) ) ) );
		},
	),
	'news-topic'   => array(
		'title'       => __( 'One category', 'mantrabrain-starter-sites' ),
		'category'    => 'blog',
		'description' => __( 'One large story and four small ones, all from the same category.', 'mantrabrain-starter-sites' ),
		'needs'       => array( 'posts' ),
		'fields'      => $fields( '', $many( array( '3', '5' ), '5' ), array( 'showdate', 'showexcerpt' ), 'See all' ),
		'render'      => static function ( $d, $t ) use ( $head, $waiting, $list, $photo, $words, $story, $number ) {
			$empty = $waiting( $d, $t, 3 );

			if ( $empty ) {
				return $t->section( $head( $d, $t ) . $empty );
			}

			$level = '' !== $head( $d, $t ) ? 3 : 2;
			$first = $number( $d, 'topic' );
			$small = array( 'showauthor' => false, 'showexcerpt' => false ) + $d;
			$left  = $list( $d, $story( $photo( $t, '16/10', 'large', array( 'bottom' => '16px' ) ), $words( $d, $t, 'clamp(24px,2.5vw,32px)', $level, 24, '10px' ) ), array( 'id' => $first, 'count' => 1, 'class' => 'mantrio-first', 'pinned' => true ) );
			$right = $list( $d, $story( $photo( $t, '16/10', 'medium_large', array( 'bottom' => '12px' ) ), $words( $small, $t, '18px', $level, 0, '6px' ) ), array( 'count' => (int) $d['count'] - 1, 'offset' => 1, 'columns' => (int) $d['count'] > 3 ? 2 : 1, 'width' => '11rem', 'gap' => '28px 24px', 'class' => 'mantrio-cards is-small', 'after' => $first ) );

			return $t->section( $head( $d, $t ) . Blocks::columns( array( $left, $right ), array( 'style' => array( 'spacing' => array( 'blockGap' => array( 'top' => '32px', 'left' => 'clamp(28px,4vw,52px)' ) ) ) ) ) );
		},
	),
	'news-columns' => array(
		'title'       => __( 'Categories side by side', 'mantrabrain-starter-sites' ),
		'category'    => 'blog',
		'description' => __( 'Two to four categories, each with its newest stories below each other.', 'mantrabrain-starter-sites' ),
		'needs'       => array( 'posts' ),
		'fields'      => array(
			'title'     => F::text( '' ),
			'topics'    => F::items( array( 'topic' => $topic ), array( array( 'top:1' ), array( 'top:2' ), array( 'top:3' ) ), 4 ),
			'count'     => $column['count'],
			'showtopic' => $switch( true ),
			'showdate'  => $switch( true ),
			'fresh'     => $switch( true ),
		),
		'render'      => static function ( $d, $t ) use ( $waiting, $list, $photo, $words, $story, $under ) {
			$topics = array();

			foreach ( $d['topics'] as $i => $row ) {
				$topics[ $i ] = Stories::resolve( $row['topic'] );
			}

			// A starter asks for the second or third largest category. Where there are fewer, no column repeats the newest stories.
			$there  = array_filter(
				$topics,
				static function ( $id, $i ) use ( $d ) {
					return $id || ! is_string( $d['topics'][ $i ]['topic'] );
				},
				ARRAY_FILTER_USE_BOTH
			);
			$topics = $there ? $there : array_slice( $topics, 0, 1, true );

			$title = $t->title( $d['title'], 'l', 2, false, '28px' );
			$empty = $topics ? $waiting( $d, $t, count( $topics ), array_values( $topics ) ) : '';

			if ( $empty || ! $topics ) {
				return $t->section( $title . $empty );
			}

			$level   = '' !== $title ? 3 : 2;
			$plain   = array( 'showtopic' => false, 'showauthor' => false, 'showexcerpt' => false ) + $d;
			$columns = array();

			foreach ( $topics as $i => $topic ) {
				$name = $topic ? get_term_field( 'name', $topic, 'category', 'raw' ) : __( 'Latest', 'mantrabrain-starter-sites' );
				$url  = Stories::url( $topic );
				$top  = $d['showtopic'] ? $t->title( $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $name ) . '</a>' : esc_html( $name ), 's', $level, false, '0px' ) : '';
				$post = $story( $photo( $t, '3/2', 'medium_large', array( 'bottom' => '14px' ) ), $words( $plain, $t, '17px', $top ? $level + 1 : $level, 0, '6px' ), array( 'style' => $under( $t, '16px' ) ) );

				$columns[] = Library::spot( 'topics.' . $i ) . Blocks::group(
					( $top ? Blocks::group( $top, array( 'className' => 'mantrio-storyhead', 'style' => array( 'spacing' => array( 'padding' => array( 'top' => '12px' ), 'margin' => array( 'top' => '0', 'bottom' => '18px' ) ), 'elements' => array( 'link' => array( 'color' => array( 'text' => $t->color( 'heading' ) ) ) ), 'border' => array( 'top' => array( 'color' => $t->color( 'heading' ), 'width' => '2px', 'style' => 'solid' ) ) ) ) ) : '' )
					. $list( $plain, $post, array( 'topic' => $topic, 'count' => $d['count'], 'gap' => '0px', 'class' => 'mantrio-column', 'fill' => (bool) $there, 'offset' => 0, 'id' => null === $topic ? 0 : 10 * ( abs( crc32( wp_json_encode( array( $plain, $i ) ) ) ) % 100000 ) + 2 + $i ) )
				);
			}

			return $t->section( $title . Blocks::columns( $columns, array( 'style' => array( 'spacing' => array( 'blockGap' => array( 'top' => '40px', 'left' => 'clamp(24px,3vw,40px)' ) ) ) ) ) );
		},
	),
	'news-list'    => array(
		'title'       => __( 'Short list', 'mantrabrain-starter-sites' ),
		'category'    => 'blog',
		'description' => __( 'Many stories in little space, with small photos.', 'mantrabrain-starter-sites' ),
		'needs'       => array( 'posts' ),
		'fields'      => $fields( 'More stories', $many( array( '4', '6', '8', '10', '12' ), '6' ), array( 'showtopic', 'showdate' ), 'See all', array( 'columns' => $many( array( 'col1', 'col2', 'col3' ), 'col2' ) ) ),
		'render'      => static function ( $d, $t ) use ( $head, $waiting, $list, $line ) {
			$top     = $head( $d, $t );
			$empty   = $waiting( $d, $t, 3 );
			$columns = (int) substr( $d['columns'], 3 );

			return $t->section( $top . ( $empty ? $empty : $list( $d, $line( $d, $t, '18px', '' !== $top ? 3 : 2, 18 ), array( 'count' => $d['count'], 'columns' => $columns, 'gap' => '0px clamp(24px,4vw,52px)', 'class' => 'mantrio-rows' ) ) ) );
		},
	),
	'news-line'    => array(
		'title'       => __( 'Line of headlines', 'mantrabrain-starter-sites' ),
		'category'    => 'blog',
		'description' => __( 'A thin band with the newest headlines, for the top of the front page.', 'mantrabrain-starter-sites' ),
		'needs'       => array( 'posts' ),
		'tone'        => 'soft',
		'fields'      => array( 'title' => F::text( 'Just in' ), 'topic' => $topic, 'count' => $many( array( '3', '4' ), '4' ), 'showdate' => $switch( true ) ),
		'render'      => static function ( $d, $t ) use ( $list, $words, $waiting ) {
			$empty = $waiting( $d, $t, 0 );
			$plain = array( 'showtopic' => false, 'showauthor' => false, 'showexcerpt' => false, 'fresh' => false ) + $d;
			$label = '' !== $d['title'] ? Blocks::paragraph( $d['title'], array( 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => '0' ) ), 'color' => array( 'text' => $t->color( 'accent' ) ), 'typography' => array( 'fontSize' => '15px', 'fontWeight' => '700' ) ) ) ) : '';
			$news  = $empty ? $empty : $list( $plain, $words( $plain, $t, '15px', 0, 0, '3px' ), array( 'count' => $d['count'], 'columns' => (int) $d['count'], 'gap' => '12px 28px', 'class' => 'mantrio-line', 'quiet' => true ) );
			$pad   = array( 'top' => '18px', 'bottom' => '18px', 'left' => '24px', 'right' => '24px' );

			return $t->section(
				$label ? Blocks::columns( array( array( $label, array( 'width' => '11%' ) ), array( $news, array( 'width' => '89%' ) ) ), array( 'style' => array( 'spacing' => array( 'blockGap' => array( 'top' => '8px', 'left' => '24px' ) ) ) ) ) : $news,
				array( 'style' => array( 'spacing' => array( 'padding' => $pad, 'margin' => array( 'top' => '0', 'bottom' => '0' ) ), 'color' => array( 'background' => $t->color( 'background' ) ) ) )
			);
		},
	),
	'news-grid'    => array(
		'title'       => __( 'All stories in a grid', 'mantrabrain-starter-sites' ),
		'category'    => 'blog',
		'description' => __( 'Cards with photos, and page numbers to go further back.', 'mantrabrain-starter-sites' ),
		'needs'       => array( 'posts' ),
		'fields'      => $fields( 'Latest stories', $many( array( '3', '4', '6', '8', '9', '12' ), '6' ), array( 'showtopic', 'showdate', 'showexcerpt' ), '', array( 'columns' => $many( array( 'col2', 'col3', 'col4' ), 'col3' ), 'pages' => $pages ) ),
		'render'      => static function ( $d, $t ) use ( $head, $waiting, $list, $photo, $words, $story ) {
			$top     = $head( $d, $t );
			$columns = (int) substr( $d['columns'], 3 );
			$empty   = $waiting( $d, $t, $columns );
			$post    = $story( $photo( $t, '3/2', 'medium_large', array( 'bottom' => '16px' ) ), $words( $d, $t, 4 === $columns ? '19px' : '21px', '' !== $top ? 3 : 2, 18 ) );

			return $t->section( $top . ( $empty ? $empty : $list( $d, $post, array( 'count' => $d['count'], 'columns' => $columns, 'gap' => 'clamp(32px,4vw,48px) clamp(20px,2.6vw,32px)', 'class' => 'mantrio-cards', 'pages' => 'nopages' === $d['pages'] ? '' : $d['pages'], 'ink' => $t->color( 'heading' ) ) ) ) );
		},
	),
	'news-journal' => array(
		'title'       => __( 'One story after the other', 'mantrabrain-starter-sites' ),
		'category'    => 'blog',
		'description' => __( 'Large photos and a few sentences, like a diary. Good for a personal blog.', 'mantrabrain-starter-sites' ),
		'needs'       => array( 'posts' ),
		'fields'      => $fields( '', $many( array( '3', '5', '8' ), '5' ), array( 'showdate', 'showexcerpt' ), '', array( 'pages' => array( 'default' => 'older' ) + $pages ) ),
		'render'      => static function ( $d, $t ) use ( $head, $waiting, $list, $photo, $words, $story ) {
			$top   = $head( $d, $t );
			$empty = $waiting( $d, $t, 1 );
			$post  = $story( $photo( $t, '16/9', 'large', array( 'bottom' => '22px' ) ), $words( $d, $t, 'clamp(26px,3vw,36px)', '' !== $top ? 3 : 2, 45, '12px' ), array( 'style' => array( 'spacing' => array( 'margin' => array( 'bottom' => 'clamp(48px,6vw,80px)' ) ) ) ) );
			$inner = $top . ( $empty ? $empty : $list( $d, $post, array( 'count' => $d['count'], 'gap' => '0px', 'class' => 'mantrio-journal', 'pages' => 'nopages' === $d['pages'] ? '' : $d['pages'], 'ink' => $t->color( 'heading' ) ) ) );

			return $t->section( Blocks::group( $inner, array( 'layout' => array( 'type' => 'constrained', 'contentSize' => '760px' ) ) ) );
		},
	),
);
