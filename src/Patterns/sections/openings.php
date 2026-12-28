<?php
/**
 * Sections that open a page.
 *
 * @package Mantrio
 */

use Mantrio\Builder\Hours;
use Mantrio\Design\Section;
use Mantrio\Design\Styles;
use Mantrio\Design\When;
use Mantrio\Lists\Values;
use Mantrio\Patterns\Blocks;
use Mantrio\Patterns\Fields as F;
use Mantrio\Patterns\Library;

defined( 'ABSPATH' ) || exit;

$opening = static function ( $photo ) {
	return array_merge(
		F::intro( '{tagline}', 'Good work starts with a good conversation', 'Tell visitors in one or two sentences what you do, for whom, and what makes it worth their time.' ),
		F::buttons( 'Get in touch', 'page:contact', 'See what we do', 'page:services' ),
		$photo ? array( 'photo' => F::photo( $photo ) ) : array()
	);
};

// The hours of today, out of those of the week. Each row names its days and is only shown on them, so a page out of a cache
// never says something wrong. A special day takes the place of the normal hours.
$today = static function ( $opening, $t ) {
	$week  = Hours::week( $opening );
	$first = (int) get_option( 'start_of_week' );
	$days  = array( 0 => '' );
	$last  = null;

	// The same days in numbers, 1 for Monday: Hours puts days with the same hours that follow each other in one row.
	for ( $i = 0; $i < 7; $i++ ) {
		$day   = ( $first + $i + 6 ) % 7;
		$hours = $opening['days'][ Hours::DAYS[ $day ] ];
		if ( $i && $hours !== $last ) {
			$days[] = '';
		}
		$days[ count( $days ) - 1 ] .= ( $day + 1 );
		$last                        = $hours;
	}

	$say = static function ( $when, $hours, $class ) use ( $t ) {
		return Blocks::group(
			$t->title( esc_html( $hours ), 's', 3, false, '0' ) . $t->text( esc_html( $when ), 's' ),
			( $class ? array( 'className' => $class ) : array() ) + array( 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => '0' ) ) ) )
		);
	};

	$normal = '';
	foreach ( $week as $i => $row ) {
		$rule    = array( 'days' => str_split( $days[ $i ] ) );
		$normal .= 7 === strlen( $days[ $i ] ) ? $say( $row[0], $row[1], '' ) : ( Library::is_marked() && ! When::is_now( When::clean( $rule ) ) ? '' : $say( $row[0], $row[1], implode( ' ', When::classes( When::clean( $rule ) ) ) ) );
	}

	$html  = '';
	$start = '';
	$now   = wp_date( 'Y-m-d' );
	$add   = static function ( $from, $until, $inner ) use ( &$html, $now ) {
		$rule = array_filter( array( 'from' => $from, 'until' => $until ) );

		if ( Library::is_marked() ? When::is_now( $rule ) : '' === $until || $until >= $now ) {
			$html .= $rule && ! Library::is_marked() ? Blocks::group( $inner, array( 'className' => implode( ' ', When::classes( $rule ) ), 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => '0' ) ) ) ) ) : $inner;
		}
	};
	$move  = static function ( $day, $by ) {
		return gmdate( 'Y-m-d', (int) strtotime( "$day $by day UTC" ) );
	};

	// Where two special days cover the same day, the one that begins later counts: "open on the 24th" within "closed over Christmas".
	$spans = array();

	foreach ( Hours::special( $opening, true ) as $i => $row ) {
		$row['first'] = $opening['special'][ $i ]['from'];
		$rest         = array( $row );

		if ( $row['last'] < $now ) {
			continue;
		}
		foreach ( $spans as $was ) {
			if ( $was['last'] < $row['first'] || $was['first'] > $row['last'] ) {
				$rest[] = $was;
				continue;
			}
			if ( $was['first'] < $row['first'] ) {
				$rest[] = array( 'last' => $move( $row['first'], '-1' ) ) + $was;
			}
			if ( $was['last'] > $row['last'] ) {
				$rest[] = array( 'first' => $move( $row['last'], '+1' ) ) + $was;
			}
		}
		$spans = $rest;
	}
	usort(
		$spans,
		static function ( $a, $b ) {
			return strcmp( $a['first'], $b['first'] );
		}
	);

	foreach ( $spans as $row ) {
		if ( $start !== $row['first'] ) {
			$add( $start, $move( $row['first'], '-1' ), $normal );
		}
		$add( $row['first'], $row['last'], $say( '' === $row['note'] ? $row['days'] : $row['note'] . ', ' . $row['days'], $row['hours'], '' ) );
		$start = $move( $row['last'], '+1' );
	}
	$add( $start, '', $normal );

	return $html;
};

// The card on the photo: when it is open today, where it is, and the number to call.
$card = static function ( $d, $t ) use ( $today ) {
	$names = F::labels();
	$parts = array();

	if ( $d['today'] ) {
		$hours = $d['opening'] ? $today( $d['opening'], $t ) : $t->text( $d['any_time'], 'm', false, '0', 'heading' );
		if ( '' !== $hours ) {
			$parts[] = $t->text( $d['opening'] ? esc_html__( 'Today', 'mantrabrain-starter-sites' ) : esc_html( $names['hours'] ), 's', false, '3px' ) . $hours;
		}
	}
	if ( '' !== $d['address'] ) {
		$parts[] = $t->text( esc_html( $names['address'] ), 's', false, '3px' ) . $t->text( $d['address'], 'm', false, '0', 'heading' );
	}
	if ( '' !== $d['phone'] ) {
		$plain   = trim( preg_replace( '/\{\{.*?\}\}/', '', wp_strip_all_tags( $d['phone'] ) ) );
		$dial    = Values::dial( $plain );
		$parts[] = $t->text( esc_html( $names['phone'] ), 's', false, '3px' ) . $t->text( '' === $dial ? $d['phone'] : '<a href="tel:' . esc_attr( $dial ) . '">' . $d['phone'] . '</a>', 'm', false, '0', 'heading' );
	}

	$html = '';
	foreach ( $parts as $i => $part ) {
		$html .= Blocks::group( $part, $i ? array( 'style' => array( 'spacing' => array( 'padding' => array( 'top' => '16px' ), 'margin' => array( 'top' => '16px', 'bottom' => '0' ) ), 'border' => array( 'top' => array( 'color' => $t->color['line'], 'width' => '1px', 'style' => 'solid' ) ) ) ) : array( 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => '0' ) ) ) ) );
	}

	return $html;
};

return array(
	'hero-split'  => array(
		'title'       => __( 'Words and photo side by side', 'mantrabrain-starter-sites' ),
		'category'    => 'hero',
		'description' => __( 'Title, text and two buttons next to a tall photo.', 'mantrabrain-starter-sites' ),
		'fields'      => $opening( 'lounge' ),
		'render'      => static function ( $d, $t ) {
			return $t->section(
				Blocks::columns(
					array(
						array( $t->eyebrow( $d['eyebrow'] ) . $t->title( $d['title'], 'xl', 1 ) . $t->text( $d['text'], 'l' ) . $t->buttons( $d ), array( 'width' => '54%' ) ),
						array( Blocks::image( $d['photo'], '4/5', $t->radius() ), array( 'width' => '46%' ) ),
					),
					array( 'vertical' => 'center' )
				)
			);
		},
	),
	'hero-photos' => array(
		'title'       => __( 'Words and three photos', 'mantrabrain-starter-sites' ),
		'category'    => 'hero',
		'description' => __( 'One tall photo and two square ones next to the title. For a place, a kitchen or a shop with much to see.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge( $opening( 'corner' ), array( 'photo2' => F::photo( 'pots' ), 'photo3' => F::photo( 'vases' ) ) ),
		'render'      => static function ( $d, $t ) {
			$gap    = 'clamp(12px,1.6vw,22px)';
			$small  = array_values( array_filter( array( $d['photo2'], $d['photo3'] ) ) );
			$photos = '';

			foreach ( $small as $i => $photo ) {
				$photos .= Blocks::group( Blocks::image( $photo, '1/1', $t->radius() ), array( 'style' => array( 'spacing' => array( 'margin' => array( 'top' => $i ? $gap : '0', 'bottom' => '0' ) ) ) ) );
			}

			$tall = Blocks::image( $d['photo'], $small ? '3/4' : '4/5', $t->radius() );
			$side = $tall && $photos ? Blocks::columns( array( $tall, $photos ), array( 'vertical' => 'center', 'isStackedOnMobile' => false, 'className' => 'mantrio-mosaic' ) ) : $tall . $photos;

			return $t->section(
				Blocks::columns(
					array(
						array( $t->eyebrow( $d['eyebrow'] ) . $t->title( $d['title'], 'xl', 1 ) . $t->text( $d['text'], 'l' ) . $t->buttons( $d ), array( 'width' => '46%' ) ),
						array( $side, array( 'width' => '54%' ) ),
					),
					array( 'vertical' => 'center' )
				)
			);
		},
	),
	'hero-place'  => array(
		'title'       => __( 'Photo to the edge, with your hours', 'mantrabrain-starter-sites' ),
		'category'    => 'hero',
		'description' => __( 'For a place people come to: a photo up to the edge of the screen, and on it a card with the hours of today, your address and your phone.', 'mantrabrain-starter-sites' ),
		'opening'     => true,
		'fields'      => array_merge(
			F::intro( '{tagline}', 'Come in, we are open', 'One or two sentences about your place and what people find here.' ),
			F::buttons( 'Plan your visit', 'page:contact', '', '' ),
			array(
				'photo'   => F::photo( 'corner' ),
				'today'   => array( 'type' => 'toggle', 'default' => true, 'name' => __( 'Your hours on the card', 'mantrabrain-starter-sites' ), 'help' => __( 'They come from your business. With hours for each day, only those of today are shown.', 'mantrabrain-starter-sites' ) ),
				'address' => F::long( '{address}' ),
				'phone'   => F::text( '{phone}' ),
			)
		),
		'render'      => static function ( $d, $t ) use ( $card ) {
			$words = $t->eyebrow( $d['eyebrow'] ) . $t->title( $d['title'], 'place', 1 ) . $t->text( $d['text'], 'l' ) . $t->buttons( $d );
			$facts = $t->box( 'light' );
			// On a dark website no shadow is seen, so the card is a little lighter there and has a line.
			$night = preg_match( '/#[0-9a-f]{6}(?=\)?$)/i', $facts->color['background'], $m ) && Styles::contrast( $m[0], '#ffffff' ) > 7;
			$facts = $night ? $t->box( 'soft' ) : $facts;
			$look  = array(
				'border' => array( 'color' => $night ? $facts->color['line'] : 'transparent' ),
				'color'  => array( 'background' => $facts->color['background'] ),
				'shadow' => '0 1px 2px #1018280f,0 14px 36px -12px #1018282e',
			);
			$facts = array( $facts, $card( $d, $facts ) );

			if ( ! $d['photo'] ) {
				if ( '' === $facts[1] ) {
					return $t->section( Blocks::group( $words, array( 'layout' => array( 'type' => 'constrained', 'contentSize' => '820px', 'justifyContent' => 'left' ) ) ) );
				}

				$aside = 'light' === $t->name ? $t->card( $card( $d, $t ), '28px' ) : $facts[0]->filled( $facts[1], '28px' );

				return $t->section( Blocks::columns( array( array( $words, array( 'width' => '62%' ) ), array( $aside, array( 'width' => '38%' ) ) ), array( 'vertical' => 'center' ) ) );
			}

			$space = $t->space();
			$wide  = $t->width();
			$none  = array( 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0' );
			$pad   = array( 'top' => $space, 'right' => 'clamp(28px,6.5vw,88px)', 'bottom' => $space, 'left' => 'max(24px,calc(50% - var(--mantrio-width,1160px)/2))' );

			return $t->section(
				Blocks::columns(
					array(
						array( $words, array( 'width' => '42%', 'className' => 'mantrio-place-words', 'verticalAlignment' => 'center', 'style' => array( 'spacing' => array( 'padding' => $pad ) ) ) ),
						array( Blocks::image( $d['photo'], '4/3', '' ) . ( '' === $facts[1] ? '' : $facts[0]->card( $facts[1], '24px', $look, array( 'className' => 'mantrio-place-card' ) ) ), array( 'width' => '58%', 'className' => 'mantrio-place-photo' ) ),
					),
					array( 'className' => 'mantrio-place-in', 'style' => array( 'spacing' => array( 'blockGap' => array( 'top' => '0', 'left' => '0' ), 'margin' => array( 'top' => '0', 'bottom' => '0' ) ) ) )
				),
				array(
					'className' => 'mantrio-section mantrio-place' . ( preg_match( '/^(\d+)px$/', $wide, $m ) ? ' mantrio-place-' . $m[1] : '' ),
					'style'     => array(
						'spacing' => array( 'padding' => $none, 'margin' => array( 'top' => '0', 'bottom' => '0' ) ),
						'color'   => array( 'background' => $t->color['background'] ),
					),
					'layout'    => array( 'type' => 'default' ),
				)
			);
		},
	),
	'hero-cover'  => array(
		'title'       => __( 'Words on a large photo', 'mantrabrain-starter-sites' ),
		'category'    => 'hero',
		'description' => __( 'A photo across the whole width, with the title on it.', 'mantrabrain-starter-sites' ),
		'tone'        => 'dark',
		'cover'       => true,
		'fields'      => $opening( 'studio' ),
		'render'      => static function ( $d, $t ) {
			$words = $t->eyebrow( $d['eyebrow'], true ) . $t->title( $d['title'], 'xl', 1, true ) . $t->text( $d['text'], 'l', true ) . $t->buttons( $d, true );

			if ( ! $d['photo'] ) {
				return $t->section( $words );
			}

			$light = in_array( $t->name, array( 'light', 'soft' ), true );

			return Section::on_photo(
				$t,
				$d['photo'],
				$words,
				array(
					'overlay'   => $t->color['background'],
					'dim'       => $light ? 80 : 60,
					'height'    => 'large' === $t->design['space'] ? 760 : ( 'small' === $t->design['space'] ? 460 : 620 ),
					'align'     => 'full',
					'width'     => '820px',
					'className' => 'mantrio-section',
					'padding'   => array( 'top' => $t->space(), 'bottom' => $t->space(), 'left' => '24px', 'right' => '24px' ),
				)
			);
		},
	),
	'hero-center' => array(
		'title'       => __( 'Large title, photo below', 'mantrabrain-starter-sites' ),
		'category'    => 'hero',
		'description' => __( 'Everything in the middle, with a wide photo under it.', 'mantrabrain-starter-sites' ),
		'fields'      => $opening( 'studio' ),
		'render'      => static function ( $d, $t ) {
			$words = Blocks::group(
				$t->eyebrow( $d['eyebrow'], true ) . $t->title( $d['title'], 'xl', 1, true ) . $t->text( $d['text'], 'l', true ) . $t->buttons( $d, true ),
				array(
					'style'  => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => 'clamp(36px,5vw,64px)' ) ) ),
					'layout' => array( 'type' => 'constrained', 'contentSize' => '820px' ),
				)
			);

			return $t->section( $words . Blocks::image( $d['photo'], '21/9', $t->radius() ) );
		},
	),
	'hero-plain'  => array(
		'title'       => __( 'Only words', 'mantrabrain-starter-sites' ),
		'category'    => 'hero',
		'description' => __( 'A short opening for inner pages.', 'mantrabrain-starter-sites' ),
		'tone'        => 'soft',
		'fields'      => array_merge( F::intro( '', 'About us', 'One friendly sentence about what people find on this page.' ), F::buttons( '', '' ) ),
		'render'      => static function ( $d, $t ) {
			return $t->section(
				Blocks::group(
					$t->eyebrow( $d['eyebrow'] ) . $t->title( $d['title'], 'xl', 1 ) . $t->text( $d['text'], 'l' ) . $t->buttons( $d ),
					array( 'layout' => array( 'type' => 'constrained', 'contentSize' => '780px', 'justifyContent' => 'left' ) )
				)
			);
		},
	),
	'hero-facts'  => array(
		'title'       => __( 'Title with key numbers', 'mantrabrain-starter-sites' ),
		'category'    => 'hero',
		'description' => __( 'Opening words and three numbers that build trust.', 'mantrabrain-starter-sites' ),
		'tone'        => 'dark',
		'fields'      => array_merge(
			$opening( '' ),
			array(
				'items' => F::items(
					array( 'number' => F::text(), 'label' => F::text() ),
					array( array( '12', 'years of experience' ), array( '240', 'finished projects' ), array( '98%', 'clients who come back' ) ),
					4
				),
			)
		),
		'render'      => static function ( $d, $t ) {
			$facts = array();
			foreach ( $d['items'] as $item ) {
				$facts[] = Blocks::group(
					$t->title( $item['number'], 'l', 3, false, '4px' ) . $t->text( $item['label'], 's' ),
					array( 'style' => array( 'spacing' => array( 'padding' => array( 'top' => '22px' ) ), 'border' => array( 'top' => array( 'color' => $t->color['line'], 'width' => '1px', 'style' => 'solid' ) ) ) )
				);
			}

			return $t->section(
				Blocks::group(
					$t->eyebrow( $d['eyebrow'] ) . $t->title( $d['title'], 'xl', 1 ) . $t->text( $d['text'], 'l' ) . $t->buttons( $d ),
					array(
						'style'  => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => 'clamp(40px,6vw,80px)' ) ) ),
						'layout' => array( 'type' => 'constrained', 'contentSize' => '820px', 'justifyContent' => 'left' ),
					)
				) . Blocks::grid( $facts, max( 1, count( $facts ) ) )
			);
		},
	),
);
