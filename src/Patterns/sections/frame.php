<?php
/**
 * Header and footer of a website. They are not part of a page, so they are plain HTML and need no block theme.
 *
 * They use the colours of the design tokens and work without a script: the menu on phones is a native popover.
 *
 * @package Mantrio
 */

use Mantrio\Shop\Cart;
use Mantrio\Builder\Frame;
use Mantrio\Builder\Photos;
use Mantrio\Forms\Form;
use Mantrio\News\Stories;
use Mantrio\Patterns\Fields as F;
use Mantrio\Patterns\Library;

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

	return $name ? '<a class="mantrio-logo' . ( $size ? ' is-' . $size : '' ) . '" href="' . esc_url( $c['home'] ) . '" rel="home">' . $name . '</a>' : '';
};

// One entry of the menu, and what opens below it. A visitor without a mouse gets a button for that.
$entry = static function ( $row, $deep ) use ( &$entry, $icon ) {
	$text = esc_html( $row['title'] );
	$name = $row['url'] ? '<a href="' . esc_url( $row['url'] ) . '"' . ( '' !== (string) $row['id'] ? ' data-mantrio-nav="' . esc_attr( $row['id'] ) . '"' : '' ) . ( $row['here'] ? ' aria-current="page"' : '' ) . '>' . $text . '</a>' : '';

	if ( $deep ) {
		$below = '';
		foreach ( $row['items'] as $item ) {
			$below .= $entry( $item, $deep + 1 );
		}

		return '<li' . ( $below ? ' class="mantrio-group"' : '' ) . '>' . ( $name ? $name : '<span>' . $text . '</span>' ) . ( ! empty( $row['note'] ) ? '<small>' . esc_html( $row['note'] ) . '</small>' : '' ) . ( $below ? '<ul>' . $below . '</ul>' : '' ) . '</li>';
	}

	if ( empty( $row['items'] ) ) {
		return '<li>' . ( $name ? $name : '<span class="mantrio-text">' . $text . '</span>' ) . '</li>';
	}

	$id    = 'mantrio-sub-' . $row['row'];
	$arrow = $icon( '<path d="m6 9 6 6 6-6"/>', 16 );
	$items = '';
	foreach ( $row['items'] as $item ) {
		$items .= $entry( $item, 1 );
	}

	$photo = $row['wide'] ? Photos::get( $row['photo'] ) : null;
	$promo = $photo ? '<img src="' . esc_url( $photo['url'] ) . '" alt="' . esc_attr( '' !== $row['promo'] ? '' : $photo['alt'] ) . '" loading="lazy">' . ( '' !== $row['promo'] ? '<strong>' . esc_html( $row['promo'] ) . '</strong>' : '' ) : '';
	$promo = $promo ? ( $row['url'] ? '<a class="mantrio-promo" href="' . esc_url( $row['url'] ) . '">' . $promo . '</a>' : '<div class="mantrio-promo">' . $promo . '</div>' ) : '';
	/* translators: %s: entry of a menu */
	$more = '<button type="button" class="mantrio-more' . ( $name ? '' : ' is-text' ) . '" popovertarget="' . esc_attr( $id ) . '"' . ( $name ? ' aria-label="' . esc_attr( sprintf( __( 'More below %s', 'mantrabrain-starter-sites' ), $row['title'] ) ) . '"' : '' ) . '>' . ( $name ? '' : '<span>' . $text . '</span>' ) . $arrow . '</button>';

	return '<li class="mantrio-has' . ( $row['wide'] ? ' is-wide' : '' ) . '" data-mantrio-item="' . esc_attr( $row['row'] ) . '" style="anchor-name:--' . esc_attr( $id ) . '">' . $name . $more
		. '<div class="mantrio-sub" id="' . esc_attr( $id ) . '" popover style="position-anchor:--' . esc_attr( $id ) . '"><button type="button" class="mantrio-back" popovertarget="' . esc_attr( $id ) . '" popovertargetaction="hide">' . $icon( '<path d="m15 18-6-6 6-6"/>', 20 ) . esc_html__( 'Back', 'mantrabrain-starter-sites' ) . '</button>'
		. '<p class="mantrio-here">' . ( $name ? $name : $text ) . '</p><div class="mantrio-panel"><ul>' . $items . '</ul>' . $promo . '</div></div></li>';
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
		foreach ( $is_flat ? ( $row['url'] ? array( array( 'items' => array() ) + $row ) : array_filter(
			$row['items'],
			static function ( $item ) {
				return $item['url'];
			}
		) ) : array( $row ) as $one ) {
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
		return '<a href="tel:' . esc_attr( \Mantrio\Lists\Values::dial( $text ) ) . '">' . $d[ $name ] . '</a>';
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

	return $html ? '<ul class="mantrio-social">' . $html . '</ul>' : '';
};

// Search, cart and account, each a round button.
$tool = static function ( $name, $c ) use ( $icon ) {
	if ( 'search' === $name ) {
		return '<button type="button" class="mantrio-icon" popovertarget="mantrio-search" aria-label="' . esc_attr__( 'Search', 'mantrabrain-starter-sites' ) . '">' . $icon( '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.9-3.9"/>' ) . '</button>'
			. '<form class="mantrio-search" id="mantrio-search" popover role="search" action="' . esc_url( home_url( '/' ) ) . '"><input type="search" name="s" autofocus required placeholder="' . esc_attr__( 'What are you looking for?', 'mantrabrain-starter-sites' ) . '" aria-label="' . esc_attr__( 'Search', 'mantrabrain-starter-sites' ) . '"><button class="mantrio-button">' . esc_html__( 'Search', 'mantrabrain-starter-sites' ) . '</button></form>';
	}

	if ( 'cart' === $name && $c['cart'] ) {
		// How many things are in it is only known at the visit.
		return Library::is_marked() ? Cart::link( $c['cart'], 2 ) : Cart::MARK;
	}

	return 'account' === $name && ! empty( $c['account'] ) ? '<a class="mantrio-icon" href="' . esc_url( $c['account'] ) . '" aria-label="' . esc_attr__( 'Your account', 'mantrabrain-starter-sites' ) . '">' . $icon( '<circle cx="12" cy="8" r="4"/><path d="M4.500 20.500c.8-3.700 3.800-6 7.500-6s6.700 2.300 7.500 6"/>' ) . '</a>' : '';
};

// The menu, which is a window on phones. What stands in $more shows only there.
$window = static function ( $list, $more ) use ( $icon ) {
	return '<nav class="mantrio-nav" id="mantrio-menu" popover aria-label="' . esc_attr__( 'Main menu', 'mantrabrain-starter-sites' ) . '"><button type="button" class="mantrio-close" popovertarget="mantrio-menu" popovertargetaction="hide" aria-label="' . esc_attr__( 'Close the menu', 'mantrabrain-starter-sites' ) . '">' . $icon( '<path d="M18 6 6 18M6 6l12 12"/>', 24 ) . '</button>' . $list . $more . '</nav>';
};

$burger = '<button type="button" class="mantrio-icon mantrio-burger" popovertarget="mantrio-menu" aria-label="' . esc_attr__( 'Menu', 'mantrabrain-starter-sites' ) . '">' . $icon( '<path d="M4 7h16M4 12h16M4 17h16"/>', 24 ) . '</button>';

$header = static function ( $layout ) use ( $link, $logo, $menu, $way, $plain, $tool, $window, $burger ) {
	return static function ( $d, $t, $c ) use ( $layout, $link, $logo, $menu, $way, $plain, $tool, $window, $burger ) {
		$note = '' !== $d['note'] ? '<div class="mantrio-note">' . $link( $d['note_url'], $d['note'] ) . '</div>' : '';
		$info = '';

		if ( 'contact' === $layout ) {
			// One thin line: what stands on several lines of the hours is written behind each other. The studio keeps the lines,
			// because people type in them there.
			$d['hours'] = Library::is_marked() ? $d['hours'] : implode( ' · ', array_filter( array_map( 'trim', explode( '<br>', $d['hours'] ) ), 'strlen' ) );

			$info = $way( $d, 'phone' ) . $way( $d, 'email' ) . $way( $d, 'hours' );
			$info = $info ? '<div class="mantrio-info"><div>' . $info . '</div></div>' : '';
		}

		$date = '';

		if ( 'news' === $layout ) {
			$date = ( $d['showtoday'] ? '<strong>' . ( Library::is_marked() ? Stories::today() : Stories::TODAY ) . '</strong>' : '' ) . ( '' !== $d['slogan'] ? '<span>' . $d['slogan'] . '</span>' : '' );
			$date = '<div class="mantrio-today">' . $date . '</div>';
		}

		$button = $link( $d['button_url'], $d['button'], 'mantrio-button' );
		$list   = $menu( $d, $c );
		$again  = '' !== $plain( $d['button'] ) ? $link( $d['button_url'], esc_html( $plain( $d['button'] ) ), 'mantrio-button' ) : '';
		$nav    = $list ? $window( $list, $again ) : '';
		$end    = '';

		foreach ( array( 'search', 'cart', 'account' ) as $name ) {
			$end .= ! empty( $d[ $name ] ) ? $tool( $name, $c ) : '';
		}

		$end .= $button . ( $nav ? $burger : '' );

		return '<header class="mantrio-head is-' . $layout . ' is-tone-' . $t->name . ' is-width-' . $t->design['width'] . ( ! empty( $d['over'] ) ? ' is-over' : '' ) . ( ! empty( $d['sticky'] ) ? ' is-sticky' : '' ) . '">' . $note . $info . '<div class="mantrio-bar">' . $date . $logo( $d, $c, $d['logosize'] ) . $nav . '<div class="mantrio-end">' . $end . '</div></div></header>';
	};
};

$toggle = static function ( $on ) {
	return array( 'type' => 'toggle', 'default' => $on );
};

$top = array(
	'name'       => F::text( '{name}' ),
	'logo'       => F::whole(),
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
	'over'       => $toggle( false ) + array( 'help' => __( 'Without a ground of its own, above the photo of the first section. Under Design, the dark colouring makes its words white. Pages that begin without a photo or a dark ground show it with its ground.', 'mantrabrain-starter-sites' ) ),
);

$bottom = array(
	'name'    => F::text( '{name}' ),
	'logo'    => F::whole(),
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

		return '<footer class="mantrio-foot is-' . $layout . ' is-tone-' . $t->name . ' is-width-' . $t->design['width'] . '"><div class="mantrio-foot__in">' . $inside( $d, $c, $t ) . ( $last ? '<div class="mantrio-last">' . $last . '</div>' : '' ) . '</div></footer>';
	};
};

$pages = static function ( $c ) use ( $menu ) {
	$list = $menu( array(), $c, true );

	return $list ? '<nav aria-label="' . esc_attr__( 'Menu at the bottom', 'mantrabrain-starter-sites' ) . '">' . $list . '</nav>' : '';
};

/*
 * Header and footer that the owner arranges.
 */

$signs = array(
	'phone'   => '<path d="M22 16.920v3a2 2 0 0 1-2.180 2 19.800 19.800 0 0 1-8.630-3.070 19.500 19.500 0 0 1-6-6 19.800 19.800 0 0 1-3.070-8.670A2 2 0 0 1 4.110 2h3a2 2 0 0 1 2 1.720c.13.96.36 1.900.7 2.810a2 2 0 0 1-.45 2.110L8.090 9.910a16 16 0 0 0 6 6l1.270-1.270a2 2 0 0 1 2.110-.45c.91.34 1.850.57 2.810.7A2 2 0 0 1 22 16.920z"/>',
	'email'   => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.970 5.700a1.940 1.940 0 0 1-2.060 0L2 7"/>',
	'address' => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/>',
	'hours'   => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
);
$facts = array_keys( $signs );

// What a part can say. The kind is the first field, because it decides about the others.
$bits = static function ( $kinds, $more = array() ) use ( $toggle, $facts ) {
	return array(
		'kind'       => array( 'type' => 'kind', 'choices' => $kinds, 'default' => 'text' ),
		'text'       => F::text() + array( 'for' => array_merge( array( 'text', 'title' ), $facts ) ),
		'to'         => F::url() + array( 'for' => array( 'text' ), 'name' => __( 'Leads to', 'mantrabrain-starter-sites' ) ),
		'sign'       => $toggle( true ) + array( 'for' => $facts, 'name' => __( 'With an icon', 'mantrabrain-starter-sites' ) ),
		'button'     => F::text() + array( 'for' => array( 'button', 'form' ) ),
		'button_url' => F::url() + array( 'for' => array( 'button' ) ),
		'buttonlook' => array( 'type' => 'choice', 'choices' => array( 'strong', 'quiet' ), 'default' => 'strong', 'for' => array( 'button' ) ),
		'links'      => F::items( array( 'label' => F::text(), 'url' => F::url() ), array(), 10 ) + array( 'for' => array( 'links' ), 'name' => __( 'Links', 'mantrabrain-starter-sites' ) ),
		'networks'   => F::items( array( 'url' => F::url() ), array(), 8 ) + array( 'for' => array( 'social' ) ),
	) + $more;
};

$part = static function ( $p, $d, $c ) use ( $link, $logo, $way, $social, $tool, $icon, $signs ) {
	switch ( $p['kind'] ) {
		case 'logo':
			return $logo( $d, $c, 'normal' === $d['logosize'] ? '' : $d['logosize'] );

		case 'button':
			return $link( $p['button_url'], $p['button'], 'mantrio-button' . ( 'quiet' === $p['buttonlook'] ? ' is-quiet' : '' ) );

		case 'search':
		case 'cart':
		case 'account':
			return $tool( $p['kind'], $c );

		case 'text':
			return '' !== $p['text'] ? '<p class="mantrio-words">' . ( $p['to'] ? $link( $p['to'], $p['text'] ) : $p['text'] ) . '</p>' : '';

		case 'title':
			return '' !== $p['text'] ? '<h2 class="mantrio-cap is-' . $p['size'] . '">' . $p['text'] . '</h2>' : '';

		case 'phone':
		case 'email':
		case 'address':
		case 'hours':
			$html = $way( array( $p['kind'] => $p['text'] ), $p['kind'] );

			return $html ? '<p class="mantrio-fact">' . ( $p['sign'] ? $icon( $signs[ $p['kind'] ], 17 ) : '' ) . $html . '</p>' : '';

		case 'links':
			$html = '';
			foreach ( $p['links'] as $row ) {
				if ( '' !== $row['label'] && $row['url'] ) {
					$html .= '<li>' . $link( $row['url'], $row['label'] ) . '</li>';
				} elseif ( '' !== $row['label'] && Library::is_marked() ) {
					// Visitors see it as soon as it leads somewhere.
					$html .= '<li><span data-mantrio-nowhere title="' . esc_attr__( 'Visitors do not see this yet. Choose where it leads.', 'mantrabrain-starter-sites' ) . '">' . $row['label'] . '</span></li>';
				}
			}

			return $html ? '<ul class="mantrio-links">' . $html . '</ul>' : '';

		case 'social':
			return $social( array( 'socials' => $p['networks'] ) );

		case 'today':
			return '<p class="mantrio-words">' . ( Library::is_marked() ? Stories::today() : Stories::TODAY ) . '</p>';

		case 'language':
			return Library::is_marked() ? Frame::languages( true ) : Frame::LANGUAGE;

		case 'photo':
			return $p['photo'] ? '<img class="mantrio-shot" src="' . esc_url( $p['photo']['url'] ) . '" alt="' . esc_attr( $p['photo']['alt'] ) . '" loading="lazy">' : '';

		case 'line':
			return '<span class="mantrio-rule" aria-hidden="true"></span>';
	}

	return '';
};

$places = array( 'left', 'middle', 'right' );

$own_header = static function ( $d, $t, $c ) use ( $places, $part, $menu, $window, $burger ) {
	$rows  = array();
	$extra = '';
	$once  = array();
	$home  = -1;
	$main  = -1;

	foreach ( $d['rows'] as $r => $row ) {
		$zones = array();
		$stays = false;

		foreach ( $places as $place ) {
			$zones[ $place ] = '';

			foreach ( $row[ $place ] as $n => $p ) {
				$kind = $p['kind'];

				// Menu, search and cart have an address on the page, so there is one of each.
				if ( in_array( $kind, array( 'nav', 'search', 'cart' ), true ) ) {
					if ( isset( $once[ $kind ] ) ) {
						continue;
					}
					$once[ $kind ] = true;
				}

				$html = 'nav' === $kind ? '<!--menu-->' : $part( $p, $d, $c );
				if ( '' === $html ) {
					continue;
				}

				$phones = in_array( $kind, array( 'logo', 'nav', 'search', 'cart', 'account' ), true ) ? 'show' : $p['phones'];
				$spot   = Library::spot( "rows.$r.$place.$n" );

				if ( 'nav' === $kind ) {
					$main   = $r;
					$list   = $menu( array( 'menutopics' => $p['menutopics'] ), $c );
					$marked = $spot;
				} elseif ( 'inmenu' === $phones ) {
					$extra .= preg_replace( '/\{\{.*?\}\}/', '', $html );
				}
				if ( 'logo' === $kind && $home < 0 ) {
					$home = $r;
				}

				$stays            = $stays || 'nav' !== $kind && 'show' === $phones;
				$zones[ $place ] .= 'nav' === $kind ? $html : ( 'show' === $phones ? $spot . $html : '<div class="mantrio-wide">' . $spot . $html . '</div>' );
			}
		}

		$rows[ $r ] = array( $row, $zones, $stays && $row['phones'] );
	}

	// On phones the button for the menu stands beside the name.
	$nav  = $main >= 0 && ( $list || $extra ) ? $marked . $window( $list, $extra ? '<div class="mantrio-extra">' . $extra . '</div>' : '' ) : '';
	$home = $home < 0 || ! $rows[ $home ][0]['phones'] ? $main : $home;
	$html = '';

	foreach ( $rows as $r => $row ) {
		list( $look, $zones, $stays ) = $row;

		if ( $nav && $r === $home ) {
			$zones['right'] .= $burger;
			$stays           = true;
		}

		$inside = '';
		foreach ( $places as $place ) {
			$inside .= '' === $zones[ $place ] ? ( 'middle' === $place ? '' : '<div class="mantrio-zone"></div>' ) : '<div class="mantrio-zone is-' . $place . '">' . str_replace( '<!--menu-->', $nav, $zones[ $place ] ) . '</div>';
		}

		if ( '' === implode( '', $zones ) ) {
			// Only the studio shows a row that is still empty.
			if ( ! Library::is_marked() ) {
				continue;
			}
			$inside = '<div class="mantrio-zone is-empty">' . esc_html__( 'This row is still empty.', 'mantrabrain-starter-sites' ) . '</div>';
		}

		$html .= Library::spot( "rows.$r" ) . '<div class="mantrio-tier is-tone-' . $look['ground'] . ( $look['slim'] ? ' is-slim' : '' ) . ( $r === $main ? ' is-main' : '' ) . ( $stays ? '' : ( $nav && $r === $main ? ' is-only-menu' : ' mantrio-wide' ) ) . '"><div class="mantrio-tier__in' . ( '' === $zones['middle'] ? '' : ' has-middle' ) . '">' . $inside . '</div></div>';
	}

	// Over a photo the whole header goes along. In the studio a row alone cannot stay, because each section stands in a frame.
	$stays = 'menu' === $d['stays'] && ( $d['over'] || $main < 0 || 1 === count( $rows ) || Library::is_marked() ) ? 'whole' : $d['stays'];

	return '<header class="mantrio-head is-free is-tone-' . $t->name . ' is-width-' . $t->design['width'] . ( $d['over'] ? ' is-over' : '' ) . ( 'whole' === $stays ? ' is-sticky' : ( 'menu' === $stays ? ' is-sticky-row' : '' ) ) . '">' . $html . '</header>';
};

// The arrangement a ready header or footer has, so that nobody begins with an empty one.
$bit = static function ( $kind, $data = array() ) {
	return array( 'kind' => $kind ) + $data;
};

$fact = static function ( $d, $name, $sign ) use ( $bit ) {
	return isset( $d[ $name ] ) && '' !== $d[ $name ] ? array( $bit( $name, array( 'text' => $d[ $name ], 'sign' => $sign, 'phones' => 'show' ) ) ) : array();
};

$from_header = static function ( $d, $layout ) use ( $bit, $fact ) {
	$d   += array( 'note' => '', 'note_url' => '', 'button' => '', 'button_url' => '', 'links' => array(), 'sticky' => true );
	$row  = static function ( $left, $middle, $right, $more = array() ) {
		return $more + array( 'left' => $left, 'middle' => $middle, 'right' => $right, 'phones' => true, 'slim' => false, 'ground' => 'same' );
	};
	$logo = array( $bit( 'logo' ) );
	$nav  = array( $bit( 'nav', array( 'menutopics' => ! empty( $d['menutopics'] ) ) ) );
	$end  = array();

	if ( $d['links'] ) {
		$nav[] = $bit( 'links', array( 'links' => $d['links'], 'phones' => 'inmenu' ) );
	}
	foreach ( array( 'search', 'cart', 'account' ) as $name ) {
		if ( ! empty( $d[ $name ] ) ) {
			$end[] = $bit( $name );
		}
	}
	if ( '' !== $d['button'] ) {
		$end[] = $bit( 'button', array( 'button' => $d['button'], 'button_url' => $d['button_url'], 'phones' => 'inmenu' ) );
	}

	$rows = array();
	if ( '' !== $d['note'] ) {
		$rows[] = $row( array(), array( $bit( 'text', array( 'text' => $d['note'], 'to' => $d['note_url'], 'phones' => 'show' ) ) ), array(), array( 'slim' => true, 'ground' => 'brand' ) );
	}
	if ( 'contact' === $layout ) {
		$rows[] = $row( array_merge( $fact( $d, 'phone', true ), $fact( $d, 'email', true ) ), array(), $fact( $d, 'hours', true ), array( 'slim' => true, 'phones' => false ) );
	}

	if ( 'split' === $layout ) {
		$rows[] = $row( $nav, $logo, $end );
	} elseif ( 'center' === $layout ) {
		$rows[] = $row( array(), $logo, $end );
		$rows[] = $row( array(), $nav, array() );
	} elseif ( 'news' === $layout ) {
		$rows[] = $row( ! empty( $d['showtoday'] ) ? array( $bit( 'today', array( 'phones' => 'hide' ) ) ) : array(), $logo, $end );
		$rows[] = $row( array(), $nav, array(), array( 'slim' => true ) );
	} else {
		$rows[] = $row( $logo, array(), array_merge( $nav, $end ) );
	}

	return array( 'rows' => array_slice( $rows, 0, 4 ), 'stays' => $d['sticky'] && 'news' !== $layout ? 'whole' : 'no' );
};

$from_footer = static function ( $d, $layout ) use ( $bit, $fact ) {
	$column = static function ( $span, $parts, $align = 'left' ) {
		return array( 'span' => $span, 'align' => $align, 'parts' => $parts );
	};
	$text   = isset( $d['text'] ) && '' !== $d['text'] ? array( $bit( 'text', array( 'text' => $d['text'] ) ) ) : array();
	$ways   = static function ( ...$names ) use ( $d, $fact ) {
		$parts = array();
		foreach ( $names as $name ) {
			$parts = array_merge( $parts, $fact( $d, $name, false ) );
		}

		return $parts;
	};
	$logo   = array( $bit( 'logo' ) );
	$nav    = array( $bit( 'nav' ) );
	$flat   = array( $bit( 'nav', array( 'inline' => true ) ) );

	if ( 'simple' === $layout ) {
		$cols = array( $column( 's6', $logo ), $column( 's6', $flat, 'right' ) );
	} elseif ( 'center' === $layout ) {
		$cols = array( $column( 's12', array_merge( $logo, $text, $flat ), 'center' ) );
	} elseif ( 'big' === $layout ) {
		$cols = array( $column( 's8', array( $bit( 'title', array( 'text' => $d['title'], 'size' => 'large' ) ) ) ), $column( 's4', array( $bit( 'button', array( 'button' => $d['button'], 'button_url' => $d['button_url'] ) ) ), 'right' ), $column( 's6', $flat ), $column( 's6', $ways( 'phone', 'email', 'address', 'hours' ), 'right' ) );
	} else {
		$cols = array( $column( 's4', array_merge( $logo, $text ) ), $column( 's2', $nav ), $column( 's3', $ways( 'phone', 'email' ) ), $column( 's3', $ways( 'address', 'hours' ) ) );
	}

	return array( 'cols' => $cols );
};

$own_footer = static function ( $d, $c, $t ) use ( $part, $menu ) {
	$html = '';

	foreach ( $d['cols'] as $i => $col ) {
		$inside = '';

		foreach ( $col['parts'] as $n => $p ) {
			if ( 'nav' === $p['kind'] ) {
				$list = $menu( array(), $c, true );
				$one  = $list ? '<nav' . ( $p['inline'] ? ' class="is-inline"' : '' ) . ' aria-label="' . esc_attr__( 'Menu at the bottom', 'mantrabrain-starter-sites' ) . '">' . $list . '</nav>' : '';
			} elseif ( 'form' === $p['kind'] ) {
				$one = '<div class="mantrio-ask">' . Form::of_section( $p, $t->name, Library::plain( preg_replace( '/\{\{.*?\}\}/', '', $p['email'] ) ) ) . '</div>';
			} else {
				$one = $part( $p, $d, $c );
				$one = 'hours' === $p['kind'] ? \Mantrio\Patterns\Glue::days( $one ) : $one;
				$one = 'links' === $p['kind'] && $p['inline'] ? str_replace( 'class="mantrio-links"', 'class="mantrio-links is-inline"', $one ) : $one;
			}

			$inside .= $one ? Library::spot( "cols.$i.parts.$n" ) . $one : '';
		}

		if ( '' === $inside && Library::is_marked() ) {
			$inside = '<p class="mantrio-zone is-empty">' . esc_html__( 'This column is still empty.', 'mantrabrain-starter-sites' ) . '</p>';
		}
		$html .= Library::spot( "cols.$i" ) . '<div class="mantrio-col is-' . $col['span'] . ' is-' . $col['align'] . '">' . $inside . '</div>';
	}

	return '<div class="mantrio-cols">' . $html . '</div>';
};

$phones = array( 'phones' => array( 'type' => 'choice', 'choices' => array( 'show', 'inmenu', 'hide' ), 'default' => 'show', 'for' => array_merge( array( 'text', 'button', 'links', 'social', 'today', 'language', 'line' ), $facts ), 'name' => __( 'On phones', 'mantrabrain-starter-sites' ), 'names' => array( 'show' => __( 'Show', 'mantrabrain-starter-sites' ), 'inmenu' => __( 'In the menu', 'mantrabrain-starter-sites' ), 'hide' => __( 'Leave out', 'mantrabrain-starter-sites' ) ) ) );
$zone   = array( 'zone' => true, 'once' => array( 'logo', 'nav', 'search', 'cart', 'account', 'today', 'language' ) );
$above  = $bits( array( 'logo', 'nav', 'button', 'links', 'search', 'cart', 'account', 'text', 'phone', 'email', 'address', 'hours', 'social', 'language', 'today', 'line' ), array( 'menutopics' => $toggle( false ) + array( 'for' => array( 'nav' ) ) ) + $phones );
$below  = $bits(
	array( 'logo', 'nav', 'links', 'title', 'text', 'phone', 'email', 'address', 'hours', 'social', 'button', 'form', 'photo', 'line' ),
	array(
		'size'   => array( 'type' => 'choice', 'choices' => array( 'normal', 'small', 'large' ), 'default' => 'normal', 'for' => array( 'title' ) ),
		'inline' => $toggle( false ) + array( 'for' => array( 'nav', 'links' ), 'name' => __( 'Beside each other', 'mantrabrain-starter-sites' ) ),
		'photo'  => F::whole() + array( 'for' => array( 'photo' ) ),
	) + \Mantrio\Forms\Questions::fields( 'newsletter', array( 'form' ) )
);
$places_of = array(
	'left'   => F::items( $above, array(), 8 ) + $zone + array( 'name' => __( 'Left', 'mantrabrain-starter-sites' ) ),
	'middle' => F::items( $above, array(), 8 ) + $zone + array( 'name' => __( 'Middle', 'mantrabrain-starter-sites' ) ),
	'right'  => F::items( $above, array(), 8 ) + $zone + array( 'name' => __( 'Right', 'mantrabrain-starter-sites' ) ),
);
$row_look  = array(
	'ground' => array( 'type' => 'choice', 'choices' => array( 'same', 'light', 'soft', 'dark', 'brand' ), 'default' => 'same', 'name' => __( 'Background', 'mantrabrain-starter-sites' ), 'names' => array( 'same' => __( 'Like the header', 'mantrabrain-starter-sites' ), 'light' => __( 'Light', 'mantrabrain-starter-sites' ), 'soft' => __( 'Soft', 'mantrabrain-starter-sites' ), 'dark' => __( 'Dark', 'mantrabrain-starter-sites' ), 'brand' => __( 'Accent', 'mantrabrain-starter-sites' ) ) ),
	'slim'   => $toggle( false ) + array( 'name' => __( 'A thin row with small words', 'mantrabrain-starter-sites' ) ),
	'phones' => $toggle( true ) + array( 'name' => __( 'Also on phones', 'mantrabrain-starter-sites' ) ),
);
$spans     = array( 's2' => __( 'A sixth', 'mantrabrain-starter-sites' ), 's3' => __( 'A quarter', 'mantrabrain-starter-sites' ), 's4' => __( 'A third', 'mantrabrain-starter-sites' ), 's6' => __( 'Half', 'mantrabrain-starter-sites' ), 's8' => __( 'Two thirds', 'mantrabrain-starter-sites' ), 's12' => __( 'Whole width', 'mantrabrain-starter-sites' ) );

return array(
	'top-bar'        => array(
		'title'       => __( 'Everything in one line', 'mantrabrain-starter-sites' ),
		'category'    => 'top',
		'frame'       => 'header',
		'description' => __( 'Name on the left, menu and button on the right.', 'mantrabrain-starter-sites' ),
		'fields'      => $top,
		'render'      => $header( 'bar' ),
		'layout'      => 'bar',
	),
	'top-split'      => array(
		'title'       => __( 'Name in the middle', 'mantrabrain-starter-sites' ),
		'category'    => 'top',
		'frame'       => 'header',
		'description' => __( 'Menu on the left, button on the right.', 'mantrabrain-starter-sites' ),
		'fields'      => $top,
		'render'      => $header( 'split' ),
		'layout'      => 'split',
	),
	'top-center'     => array(
		'title'       => __( 'Menu below the name', 'mantrabrain-starter-sites' ),
		'category'    => 'top',
		'frame'       => 'header',
		'description' => __( 'Two quiet lines, for a name that should stand out.', 'mantrabrain-starter-sites' ),
		'fields'      => $top,
		'render'      => $header( 'center' ),
		'layout'      => 'center',
	),
	'top-contact'    => array(
		'title'       => __( 'With phone and hours', 'mantrabrain-starter-sites' ),
		'category'    => 'top',
		'frame'       => 'header',
		'description' => __( 'A thin line above says how to reach you.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge( $top, array( 'phone' => $ways['phone'], 'email' => $ways['email'], 'hours' => $ways['hours'] ) ),
		'render'      => $header( 'contact' ),
		'layout'      => 'contact',
	),
	'top-float'      => array(
		'title'       => __( 'Floating bar', 'mantrabrain-starter-sites' ),
		'category'    => 'top',
		'frame'       => 'header',
		'description' => __( 'A rounded bar that stands above the page.', 'mantrabrain-starter-sites' ),
		'fields'      => $top,
		'render'      => $header( 'float' ),
		'layout'      => 'float',
	),
	'top-news'       => array(
		'title'       => __( 'Front page of a newspaper', 'mantrabrain-starter-sites' ),
		'category'    => 'top',
		'frame'       => 'header',
		'description' => __( 'The date, a large name in the middle, and your categories below it.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge( array_diff_key( $top, array( 'sticky' => 1, 'over' => 1 ) ), array( 'button' => F::text( '' ), 'button_url' => F::url( '' ), 'search' => $toggle( true ), 'slogan' => F::text( '{tagline}' ), 'showtoday' => $toggle( true ), 'menutopics' => $toggle( true ) ) ),
		'render'      => $header( 'news' ),
		'layout'      => 'news',
	),
	'top-free'       => array(
		'title'       => __( 'Arrange it yourself', 'mantrabrain-starter-sites' ),
		'category'    => 'top',
		'frame'       => 'header',
		'description' => __( 'Up to four rows, with whatever you like on the left, in the middle and on the right.', 'mantrabrain-starter-sites' ),
		'fields'      => array(
			'rows'     => array( 'type' => 'items', 'max' => 4, 'arrange' => 'rows', 'name' => __( 'What stands where', 'mantrabrain-starter-sites' ), 'fields' => $row_look + $places_of, 'default' => $from_header( array( 'button' => 'Contact', 'button_url' => 'page:contact', 'cart' => true ), 'bar' )['rows'] ),
			'name'     => $top['name'],
			'logo'     => $top['logo'],
			'logosize' => $top['logosize'],
			'stays'    => array( 'type' => 'choice', 'choices' => array( 'whole', 'menu', 'no' ), 'default' => 'whole', 'name' => __( 'Stays in view while people scroll', 'mantrabrain-starter-sites' ), 'names' => array( 'whole' => __( 'All of it', 'mantrabrain-starter-sites' ), 'menu' => __( 'The row with the menu', 'mantrabrain-starter-sites' ), 'no' => __( 'Nothing', 'mantrabrain-starter-sites' ) ) ),
			'over'     => $top['over'],
		),
		'takes'       => $from_header,
		'render'      => $own_header,
	),
	'bottom-columns' => array(
		'title'       => __( 'Columns with contact', 'mantrabrain-starter-sites' ),
		'layout'      => 'columns',
		'category'    => 'bottom',
		'frame'       => 'footer',
		'tone'        => 'dark',
		'description' => __( 'What you do, the pages, and how to reach you.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge( $bottom, array( 'text' => F::long( '{tagline}' ) ), $ways ),
		'render'      => $footer(
			'columns',
			static function ( $d, $c ) use ( $logo, $way, $pages ) {
				$html = '<div>' . $logo( $d, $c ) . ( '' !== $d['text'] ? '<p>' . $d['text'] . '</p>' : '' ) . '</div>' . $pages( $c );

				foreach ( array( array( 'phone', 'email' ), array( 'address', 'hours' ) ) as $names ) {
					$column = '';
					foreach ( $names as $name ) {
						$value   = \Mantrio\Patterns\Glue::days( $way( $d, $name ) );
						$column .= $value ? '<p>' . $value . '</p>' : '';
					}
					$html .= $column ? '<address>' . $column . '</address>' : '';
				}

				return '<div class="mantrio-columns">' . $html . '</div>';
			}
		),
	),
	'bottom-simple'  => array(
		'title'       => __( 'One line', 'mantrabrain-starter-sites' ),
		'layout'      => 'simple',
		'category'    => 'bottom',
		'frame'       => 'footer',
		'description' => __( 'Name on the left, pages on the right.', 'mantrabrain-starter-sites' ),
		'fields'      => $bottom,
		'render'      => $footer(
			'simple',
			static function ( $d, $c ) use ( $logo, $pages ) {
				return '<div class="mantrio-row">' . $logo( $d, $c ) . $pages( $c ) . '</div>';
			}
		),
	),
	'bottom-center'  => array(
		'title'       => __( 'In the middle', 'mantrabrain-starter-sites' ),
		'layout'      => 'center',
		'category'    => 'bottom',
		'frame'       => 'footer',
		'description' => __( 'Name, pages and networks below each other.', 'mantrabrain-starter-sites' ),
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
		'title'       => __( 'Large last word', 'mantrabrain-starter-sites' ),
		'layout'      => 'big',
		'category'    => 'bottom',
		'frame'       => 'footer',
		'tone'        => 'dark',
		'description' => __( 'A large sentence and a button before the page ends.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge( $bottom, array( 'title' => F::text( 'Shall we talk?' ), 'button' => F::text( 'Write to us' ), 'button_url' => F::url( 'page:contact' ) ), $ways ),
		'render'      => $footer(
			'big',
			static function ( $d, $c ) use ( $link, $way, $pages ) {
				$ways = '';
				foreach ( array( 'phone', 'email', 'address', 'hours' ) as $name ) {
					$value = $way( $d, $name );
					$ways .= $value ? '<p>' . $value . '</p>' : '';
				}

				return '<div class="mantrio-row">' . ( '' !== $d['title'] ? '<p class="mantrio-big">' . $d['title'] . '</p>' : '' ) . $link( $d['button_url'], $d['button'], 'mantrio-button' ) . '</div><div class="mantrio-row">' . $pages( $c ) . ( $ways ? '<address>' . $ways . '</address>' : '' ) . '</div>';
			}
		),
	),
	'bottom-free'    => array(
		'title'       => __( 'Arrange it yourself', 'mantrabrain-starter-sites' ),
		'category'    => 'bottom',
		'frame'       => 'footer',
		'tone'        => 'dark',
		'description' => __( 'Columns of any width, with menus, links, contact, a form for news, photos and more.', 'mantrabrain-starter-sites' ),
		'fields'      => array(
			'cols' => array(
				'type'    => 'items',
				'max'     => 12,
				'arrange' => 'cols',
				'name'    => __( 'What stands where', 'mantrabrain-starter-sites' ),
				'fields'  => array(
					'span'  => array( 'type' => 'choice', 'choices' => array_keys( $spans ), 'default' => 's3', 'name' => __( 'Width', 'mantrabrain-starter-sites' ), 'names' => $spans ),
					'align' => array( 'type' => 'choice', 'choices' => array( 'left', 'center', 'right' ), 'default' => 'left' ),
					'parts' => F::items( $below, array(), 12 ) + array( 'zone' => true, 'once' => array( 'logo' ) ),
				),
				'default' => $from_footer( array( 'text' => '{tagline}', 'phone' => '{phone}', 'email' => '{email}', 'address' => '{address}', 'hours' => '{hours}' ), 'columns' )['cols'],
			),
		) + $bottom + array( 'logosize' => $top['logosize'] ),
		'takes'       => $from_footer,
		'render'      => $footer( 'free', $own_footer ),
	),
);
