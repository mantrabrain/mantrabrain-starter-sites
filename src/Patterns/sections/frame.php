<?php
/**
 * Header and footer of a website. They are not part of a page, so they are plain HTML and need no block theme.
 *
 * They use the colours of the design tokens and work without a script: the menu on phones is a native popover.
 *
 * @package Blocklify
 */

use Blocklify\Shop\Cart;
use Blocklify\Builder\Frame;
use Blocklify\Builder\Photos;
use Blocklify\News\Stories;
use Blocklify\Patterns\Fields as F;
use Blocklify\Patterns\Library;

defined( 'ABSPATH' ) || exit;

$icon = static function ( $path, $size = 22 ) {
	return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
};

$link = static function ( $url, $text, $class = '' ) {
	return '' === $text ? '' : ( $url ? '<a' . ( $class ? ' class="' . $class . '"' : '' ) . ' href="' . esc_url( $url, array( 'http', 'https', 'mailto', 'tel' ) ) . '">' . $text . '</a>' : '<span' . ( $class ? ' class="' . $class . '"' : '' ) . '>' . $text . '</span>' );
};

// The text without the marks of the studio.
$plain = static function ( $text ) {
	return trim( html_entity_decode( preg_replace( '/\{\{.*?\}\}/', '', wp_strip_all_tags( $text ) ), ENT_QUOTES, 'UTF-8' ) );
};

$logo = static function ( $d, $c, $size = '' ) use ( $plain ) {
	$name = '' !== $d['name'] ? '<span>' . $d['name'] . '</span>' : '';

	if ( $d['logo'] ) {
		$image = '<img src="' . esc_url( $d['logo']['url'] ) . '" alt="' . ( $name ? '' : esc_attr( $d['logo']['alt'] ? $d['logo']['alt'] : $c['site'] ) ) . '">';
		$name  = $image . $name;
	}

	return $name ? '<a class="bk-logo' . ( $size ? ' is-' . $size : '' ) . '" href="' . esc_url( $c['home'] ) . '" rel="home">' . $name . '</a>' : '';
};

// One entry of the menu, and what opens below it. A visitor without a mouse gets a button for that.
$entry = static function ( $row, $deep ) use ( &$entry, $icon ) {
	$text = esc_html( $row['title'] );
	$name = $row['url'] ? '<a href="' . esc_url( $row['url'] ) . '"' . ( '' !== (string) $row['id'] ? ' data-bk-nav="' . esc_attr( $row['id'] ) . '"' : '' ) . ( $row['here'] ? ' aria-current="page"' : '' ) . '>' . $text . '</a>' : '';

	if ( $deep ) {
		$below = '';
		foreach ( $row['items'] as $item ) {
			$below .= $entry( $item, $deep + 1 );
		}

		return '<li' . ( $below ? ' class="bk-group"' : '' ) . '>' . ( $name ? $name : '<span>' . $text . '</span>' ) . ( ! empty( $row['note'] ) ? '<small>' . esc_html( $row['note'] ) . '</small>' : '' ) . ( $below ? '<ul>' . $below . '</ul>' : '' ) . '</li>';
	}

	if ( empty( $row['items'] ) ) {
		return '<li>' . ( $name ? $name : '<span class="bk-text">' . $text . '</span>' ) . '</li>';
	}

	$id    = 'bk-sub-' . $row['row'];
	$arrow = $icon( '<path d="m6 9 6 6 6-6"/>', 16 );
	$items = '';
	foreach ( $row['items'] as $item ) {
		$items .= $entry( $item, 1 );
	}

	$photo = $row['wide'] ? Photos::get( $row['photo'] ) : null;
	$promo = $photo ? '<img src="' . esc_url( $photo['url'] ) . '" alt="' . esc_attr( '' !== $row['promo'] ? '' : $photo['alt'] ) . '" loading="lazy">' . ( '' !== $row['promo'] ? '<strong>' . esc_html( $row['promo'] ) . '</strong>' : '' ) : '';
	$promo = $promo ? ( $row['url'] ? '<a class="bk-promo" href="' . esc_url( $row['url'] ) . '">' . $promo . '</a>' : '<div class="bk-promo">' . $promo . '</div>' ) : '';
	/* translators: %s: entry of a menu */
	$more = '<button type="button" class="bk-more' . ( $name ? '' : ' is-text' ) . '" popovertarget="' . esc_attr( $id ) . '"' . ( $name ? ' aria-label="' . esc_attr( sprintf( __( 'More below %s', 'blocklify-ai' ), $row['title'] ) ) . '"' : '' ) . '>' . ( $name ? '' : '<span>' . $text . '</span>' ) . $arrow . '</button>';

	return '<li class="bk-has' . ( $row['wide'] ? ' is-wide' : '' ) . '" data-bk-item="' . esc_attr( $row['row'] ) . '" style="anchor-name:--' . esc_attr( $id ) . '">' . $name . $more
		. '<div class="bk-sub" id="' . esc_attr( $id ) . '" popover style="position-anchor:--' . esc_attr( $id ) . '"><button type="button" class="bk-back" popovertarget="' . esc_attr( $id ) . '" popovertargetaction="hide">' . $icon( '<path d="m15 18-6-6 6-6"/>', 20 ) . esc_html__( 'Back', 'blocklify-ai' ) . '</button>'
		. '<p class="bk-here">' . ( $name ? $name : $text ) . '</p><div class="bk-panel"><ul>' . $items . '</ul>' . $promo . '</div></div></li>';
};

$menu = static function ( $d, $c, $is_flat = false ) use ( $link, $entry ) {
	$list = '';

	// The categories stand after the front page, before the other pages.
	if ( ! empty( $d['menutopics'] ) ) {
		$topics = array();
		foreach ( array_slice( Stories::topics(), 0, 6 ) as $term ) {
			$topics[] = array( 'id' => 'topic-' . $term->term_id, 'title' => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ), 'url' => Stories::url( $term->term_id ), 'here' => false, 'items' => array() );
		}
		array_splice( $c['menu'], 1, 0, $topics );
	}

	foreach ( $c['menu'] as $row ) {
		// At the bottom of the page nothing opens. What stands below a heading takes its place there.
		foreach ( $is_flat ? ( $row['url'] ? array( array( 'items' => array() ) + $row ) : array_filter( $row['items'], static function ( $item ) {
			return $item['url'];
		} ) ) : array( $row ) as $one ) {
			$list .= $entry( $is_flat ? array( 'items' => array() ) + $one : $one, 0 );
		}
	}
	foreach ( isset( $d['links'] ) ? $d['links'] : array() as $row ) {
		$list .= '' !== $row['label'] && $row['url'] ? '<li>' . $link( $row['url'], $row['label'] ) . '</li>' : '';
	}

	return $list ? '<ul>' . $list . '</ul>' : '';
};

$way = static function ( $d, $name ) use ( $plain ) {
	if ( '' === $d[ $name ] ) {
		return '';
	}

	$text = $plain( $d[ $name ] );

	if ( 'phone' === $name ) {
		return '<a href="tel:' . esc_attr( \Blocklify\Lists\Values::dial( $text ) ) . '">' . $d[ $name ] . '</a>';
	}

	return 'email' === $name && is_email( $text ) ? '<a href="mailto:' . esc_attr( $text ) . '">' . $d[ $name ] . '</a>' : '<span>' . $d[ $name ] . '</span>';
};

$social = static function ( $d ) {
	$html = '';

	foreach ( $d['socials'] as $row ) {
		if ( ! $row['url'] ) {
			continue;
		}

		list( $name, $svg ) = Frame::social( $row['url'] );
		$html              .= '<li><a href="' . esc_url( $row['url'] ) . '" aria-label="' . esc_attr( $name ) . '">' . $svg . '</a></li>';
	}

	return $html ? '<ul class="bk-social">' . $html . '</ul>' : '';
};

$header = static function ( $layout ) use ( $icon, $link, $logo, $menu, $way, $plain ) {
	return static function ( $d, $t, $c ) use ( $layout, $icon, $link, $logo, $menu, $way, $plain ) {
		$note = '' !== $d['note'] ? '<div class="bk-note">' . $link( $d['note_url'], $d['note'] ) . '</div>' : '';
		$info = '';

		if ( 'contact' === $layout ) {
			$info = $way( $d, 'phone' ) . $way( $d, 'email' ) . $way( $d, 'hours' );
			$info = $info ? '<div class="bk-info"><div>' . $info . '</div></div>' : '';
		}

		$date = '';

		if ( 'news' === $layout ) {
			$date = ( $d['showtoday'] ? '<strong>' . ( Library::is_marked() ? Stories::today() : Stories::TODAY ) . '</strong>' : '' ) . ( '' !== $d['slogan'] ? '<span>' . $d['slogan'] . '</span>' : '' );
			$date = '<div class="bk-today">' . $date . '</div>';
		}

		$button = $link( $d['button_url'], $d['button'], 'bk-button' );
		$list   = $menu( $d, $c );
		$again  = '' !== $plain( $d['button'] ) ? $link( $d['button_url'], esc_html( $plain( $d['button'] ) ), 'bk-button' ) : '';
		$nav    = $list ? '<nav class="bk-nav" id="bk-menu" popover aria-label="' . esc_attr__( 'Main menu', 'blocklify-ai' ) . '"><button type="button" class="bk-close" popovertarget="bk-menu" popovertargetaction="hide" aria-label="' . esc_attr__( 'Close the menu', 'blocklify-ai' ) . '">' . $icon( '<path d="M18 6 6 18M6 6l12 12"/>', 24 ) . '</button>' . $list . $again . '</nav>' : '';
		$end    = '';

		if ( $d['search'] ) {
			$end .= '<button type="button" class="bk-icon" popovertarget="bk-search" aria-label="' . esc_attr__( 'Search', 'blocklify-ai' ) . '">' . $icon( '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.9-3.9"/>' ) . '</button>'
				. '<form class="bk-search" id="bk-search" popover role="search" action="' . esc_url( home_url( '/' ) ) . '"><input type="search" name="s" autofocus required placeholder="' . esc_attr__( 'What are you looking for?', 'blocklify-ai' ) . '" aria-label="' . esc_attr__( 'Search', 'blocklify-ai' ) . '"><button class="bk-button">' . esc_html__( 'Search', 'blocklify-ai' ) . '</button></form>';
		}
		if ( $d['cart'] && $c['cart'] ) {
			// How many things are in it is only known at the visit.
			$end .= Library::is_marked() ? Cart::link( $c['cart'], 2 ) : Cart::MARK;
		}

		if ( ! empty( $d['account'] ) && ! empty( $c['account'] ) ) {
			$end .= '<a class="bk-icon" href="' . esc_url( $c['account'] ) . '" aria-label="' . esc_attr__( 'Your account', 'blocklify-ai' ) . '">' . $icon( '<circle cx="12" cy="8" r="4"/><path d="M4.5 20.5c.8-3.700 3.800-6 7.500-6s6.700 2.300 7.500 6"/>' ) . '</a>';
		}

		$end .= $button . ( $nav ? '<button type="button" class="bk-icon bk-burger" popovertarget="bk-menu" aria-label="' . esc_attr__( 'Menu', 'blocklify-ai' ) . '">' . $icon( '<path d="M4 7h16M4 12h16M4 17h16"/>', 24 ) . '</button>' : '' );

		return '<header class="bk-head is-' . $layout . ' is-tone-' . $t->name . ' is-width-' . $t->design['width'] . ( ! empty( $d['over'] ) ? ' is-over' : '' ) . ( ! empty( $d['sticky'] ) ? ' is-sticky' : '' ) . '">' . $note . $info . '<div class="bk-bar">' . $date . $logo( $d, $c, $d['logosize'] ) . $nav . '<div class="bk-end">' . $end . '</div></div></header>';
	};
};

$toggle = static function ( $on ) {
	return array( 'type' => 'toggle', 'default' => $on );
};

$top = array(
	'name'       => F::text( '{name}' ),
	'logo'       => F::photo(),
	'logosize'   => array( 'type' => 'choice', 'choices' => array( 'normal', 'small', 'large' ), 'default' => 'normal' ),
	'button'     => F::text( 'Contact' ),
	'button_url' => F::url( 'page:contact' ),
	'links'      => F::items( array( 'label' => F::text(), 'url' => F::url() ), array(), 6 ),
	'note'       => F::text(),
	'note_url'   => F::url(),
	'sticky'     => $toggle( true ),
	'search'     => $toggle( false ),
	'cart'       => $toggle( true ),
	'account'    => $toggle( false ),
	'over'       => $toggle( false ) + array( 'help' => __( 'Without a ground of its own, above the photo of the first section. Under Design, the dark colouring makes its words white. Pages that begin without a photo or a dark ground show it with its ground.', 'blocklify-ai' ) ),
);

$bottom = array(
	'name'    => F::text( '{name}' ),
	'logo'    => F::photo(),
	'links'   => F::items( array( 'label' => F::text(), 'url' => F::url() ), array(), 8 ),
	'socials' => F::items( array( 'url' => F::url() ), array(), 8 ),
	'line'    => F::text( '{name}' ),
);

$ways = array(
	'phone'   => F::text( '{phone}' ),
	'email'   => F::text( '{email}' ),
	'address' => F::long( '{address}' ),
	'hours'   => F::long( '{hours}' ),
);

$footer = static function ( $layout, $inside ) use ( $link, $social ) {
	return static function ( $d, $t, $c ) use ( $layout, $inside, $link, $social ) {
		$extra = '';

		foreach ( $d['links'] as $row ) {
			$extra .= '' !== $row['label'] && $row['url'] ? '<li>' . $link( $row['url'], $row['label'] ) . '</li>' : '';
		}

		$line = '' !== $d['line'] ? '<p>© ' . wp_date( 'Y' ) . ' ' . $d['line'] . '</p>' : '';
		$last = $line . ( $extra ? '<ul>' . $extra . '</ul>' : '' ) . $social( $d );

		return '<footer class="bk-foot is-' . $layout . ' is-tone-' . $t->name . ' is-width-' . $t->design['width'] . '"><div class="bk-foot__in">' . $inside( $d, $c ) . ( $last ? '<div class="bk-last">' . $last . '</div>' : '' ) . '</div></footer>';
	};
};

$pages = static function ( $c ) use ( $menu ) {
	$list = $menu( array(), $c, true );

	return $list ? '<nav aria-label="' . esc_attr__( 'Menu at the bottom', 'blocklify-ai' ) . '">' . $list . '</nav>' : '';
};

return array(
	'top-bar'        => array(
		'title'       => __( 'Everything in one line', 'blocklify-ai' ),
		'category'    => 'top',
		'frame'       => 'header',
		'description' => __( 'Name on the left, menu and button on the right.', 'blocklify-ai' ),
		'fields'      => $top,
		'render'      => $header( 'bar' ),
	),
	'top-split'      => array(
		'title'       => __( 'Name in the middle', 'blocklify-ai' ),
		'category'    => 'top',
		'frame'       => 'header',
		'description' => __( 'Menu on the left, button on the right.', 'blocklify-ai' ),
		'fields'      => $top,
		'render'      => $header( 'split' ),
	),
	'top-center'     => array(
		'title'       => __( 'Menu below the name', 'blocklify-ai' ),
		'category'    => 'top',
		'frame'       => 'header',
		'description' => __( 'Two quiet lines, for a name that should stand out.', 'blocklify-ai' ),
		'fields'      => $top,
		'render'      => $header( 'center' ),
	),
	'top-contact'    => array(
		'title'       => __( 'With phone and hours', 'blocklify-ai' ),
		'category'    => 'top',
		'frame'       => 'header',
		'description' => __( 'A thin line above says how to reach you.', 'blocklify-ai' ),
		'fields'      => array_merge( $top, array( 'phone' => $ways['phone'], 'email' => $ways['email'], 'hours' => $ways['hours'] ) ),
		'render'      => $header( 'contact' ),
	),
	'top-float'      => array(
		'title'       => __( 'Floating bar', 'blocklify-ai' ),
		'category'    => 'top',
		'frame'       => 'header',
		'description' => __( 'A rounded bar that stands above the page.', 'blocklify-ai' ),
		'fields'      => $top,
		'render'      => $header( 'float' ),
	),
	'top-news'       => array(
		'title'       => __( 'Front page of a newspaper', 'blocklify-ai' ),
		'category'    => 'top',
		'frame'       => 'header',
		'description' => __( 'The date, a large name in the middle, and your categories below it.', 'blocklify-ai' ),
		'fields'      => array_merge( array_diff_key( $top, array( 'sticky' => 1, 'over' => 1 ) ), array( 'button' => F::text( '' ), 'button_url' => F::url( '' ), 'search' => $toggle( true ), 'slogan' => F::text( '{tagline}' ), 'showtoday' => $toggle( true ), 'menutopics' => $toggle( true ) ) ),
		'render'      => $header( 'news' ),
	),
	'bottom-columns' => array(
		'title'       => __( 'Columns with contact', 'blocklify-ai' ),
		'category'    => 'bottom',
		'frame'       => 'footer',
		'tone'        => 'dark',
		'description' => __( 'What you do, the pages, and how to reach you.', 'blocklify-ai' ),
		'fields'      => array_merge( $bottom, array( 'text' => F::long( '{tagline}' ) ), $ways ),
		'render'      => $footer(
			'columns',
			static function ( $d, $c ) use ( $logo, $way, $pages ) {
				$html = '<div>' . $logo( $d, $c ) . ( '' !== $d['text'] ? '<p>' . $d['text'] . '</p>' : '' ) . '</div>' . $pages( $c );

				foreach ( array( array( 'phone', 'email' ), array( 'address', 'hours' ) ) as $names ) {
					$column = '';
					foreach ( $names as $name ) {
						$value   = $way( $d, $name );
						$column .= $value ? '<p>' . $value . '</p>' : '';
					}
					$html .= $column ? '<address>' . $column . '</address>' : '';
				}

				return '<div class="bk-columns">' . $html . '</div>';
			}
		),
	),
	'bottom-simple'  => array(
		'title'       => __( 'One line', 'blocklify-ai' ),
		'category'    => 'bottom',
		'frame'       => 'footer',
		'description' => __( 'Name on the left, pages on the right.', 'blocklify-ai' ),
		'fields'      => $bottom,
		'render'      => $footer(
			'simple',
			static function ( $d, $c ) use ( $logo, $pages ) {
				return '<div class="bk-row">' . $logo( $d, $c ) . $pages( $c ) . '</div>';
			}
		),
	),
	'bottom-center'  => array(
		'title'       => __( 'In the middle', 'blocklify-ai' ),
		'category'    => 'bottom',
		'frame'       => 'footer',
		'description' => __( 'Name, pages and networks below each other.', 'blocklify-ai' ),
		'tone'        => 'soft',
		'fields'      => array_merge( $bottom, array( 'text' => F::long( '{tagline}' ) ) ),
		'render'      => $footer(
			'center',
			static function ( $d, $c ) use ( $logo, $pages ) {
				return $logo( $d, $c ) . ( '' !== $d['text'] ? '<p>' . $d['text'] . '</p>' : '' ) . $pages( $c );
			}
		),
	),
	'bottom-big'     => array(
		'title'       => __( 'Large last word', 'blocklify-ai' ),
		'category'    => 'bottom',
		'frame'       => 'footer',
		'tone'        => 'dark',
		'description' => __( 'A large sentence and a button before the page ends.', 'blocklify-ai' ),
		'fields'      => array_merge( $bottom, array( 'title' => F::text( 'Shall we talk?' ), 'button' => F::text( 'Write to us' ), 'button_url' => F::url( 'page:contact' ) ), $ways ),
		'render'      => $footer(
			'big',
			static function ( $d, $c ) use ( $link, $way, $pages ) {
				$ways = '';
				foreach ( array( 'phone', 'email', 'address', 'hours' ) as $name ) {
					$value = $way( $d, $name );
					$ways .= $value ? '<p>' . $value . '</p>' : '';
				}

				return '<div class="bk-row">' . ( '' !== $d['title'] ? '<p class="bk-big">' . $d['title'] . '</p>' : '' ) . $link( $d['button_url'], $d['button'], 'bk-button' ) . '</div><div class="bk-row">' . $pages( $c ) . ( $ways ? '<address>' . $ways . '</address>' : '' ) . '</div>';
			}
		),
	),
);
