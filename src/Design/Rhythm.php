<?php
/**
 * The rhythm of a page: a statement gets much room and a large title, a list of prices little room and a quiet one. So a page
 * is not a row of bands that are all as high as each other.
 *
 * Websites made since 2.1 have it, as "rhythm" in their styles. Older ones look as they always did until somebody switches it
 * on. What somebody has chosen for one section counts first.
 *
 * @package Mantrio
 */

namespace Mantrio\Design;

defined( 'ABSPATH' ) || exit;

/**
 * Rhythm class.
 */
final class Rhythm {

	/** Room above and below for each choice of the whole website, in the three steps. */
	const SPACES = array(
		'compact' => array( 'small' => 'clamp(32px,3.4vw,44px)', 'normal' => 'clamp(44px,5.6vw,72px)', 'large' => 'clamp(60px,8.75vw,112px)' ),
		'normal'  => array( 'small' => 'clamp(40px,4.4vw,56px)', 'normal' => 'clamp(56px,7.5vw,96px)', 'large' => 'clamp(76px,11.25vw,144px)' ),
		'airy'    => array( 'small' => 'clamp(48px,5.6vw,72px)', 'normal' => 'clamp(68px,9.4vw,120px)', 'large' => 'clamp(92px,13.75vw,176px)' ),
	);

	/** Size, line height and space below of a title that is not of the usual size. */
	const TITLES = array(
		'statement' => array( 'clamp(34px,4.7vw,60px)', '1.08', '20px' ),
		'quiet'     => array( 'clamp(24px,2.35vw,30px)', '1.22', '10px' ),
	);

	/** Letters of a title that still is a statement. A longer one would fill the screen. */
	const SHORT = 60;

	/** What differs from "normal" and "usual", for a section or for all of its category. */
	const SECTIONS = array(
		'logos-row'          => array( 'small', '' ),
		'numbers'            => array( 'small', 'quiet' ),
		'cta-split'          => array( 'small', '' ),
		'hero-plain'         => array( 'small', '' ),
		'news-line'          => array( 'small', 'quiet' ),
		'form-line'          => array( 'small', 'quiet' ),
		'shop-search'        => array( 'small', 'quiet' ),
		'courses-search'     => array( 'small', 'quiet' ),
		'trips-search'       => array( 'small', 'quiet' ),
		'list-search'        => array( 'small', 'quiet' ),
		'cta-banner'         => array( 'large', 'statement' ),
		'cta-photo'          => array( '', 'statement' ),
		'testimonials-large' => array( 'large', 'statement' ),
		'about-columns'      => array( 'large', '' ),
		'portfolio-feature'  => array( 'large', '' ),
		'hero-facts'         => array( 'large', '' ),
		'contact-hours'      => array( '', 'quiet' ),
		'timeline-row'       => array( '', 'quiet' ),
	);
	const CATEGORIES = array(
		'logos'     => array( '', 'quiet' ),
		'pricing'   => array( '', 'quiet' ),
		'faq'       => array( '', 'quiet' ),
		'blog'      => array( '', 'quiet' ),
		'posts'     => array( '', 'quiet' ),
		'lists'     => array( '', 'quiet' ),
		'programme' => array( '', 'quiet' ),
		'shop'      => array( '', 'quiet' ),
	);

	/**
	 * The steps of a section.
	 *
	 * @param string $slug
	 * @param array  $section Another plugin says it with "rhythm": space (small, normal, large) and title (statement, usual, quiet).
	 * @param array  $design
	 * @param array  $styles
	 * @return array|null Null for a website without rhythm.
	 */
	public static function of( $slug, $section, $design, $styles ) {
		if ( ! isset( $styles['rhythm'] ) || 'steps' !== $styles['rhythm'] || isset( $section['frame'] ) ) {
			return null;
		}

		list( $space, $title ) = self::steps( $slug, $section );

		return array(
			// Little or much room is a choice of a person.
			'space' => 'normal' === $design['space'] ? $space : '',
			// So is a size in percent, and it is meant of the usual one.
			'title' => isset( $design['titles'] ) ? '' : $title,
			'own'   => 'normal' !== $design['space'] || isset( $design['top'] ) || isset( $design['bottom'] ) || isset( $design['t']['top'] ) || isset( $design['t']['bottom'] ) || isset( $design['m']['top'] ) || isset( $design['m']['bottom'] ),
		);
	}

	/**
	 * What a section gets from its kind.
	 *
	 * @param string $slug
	 * @param array  $section
	 * @return string[] Room, and title (empty for the usual one).
	 */
	public static function steps( $slug, $section ) {
		if ( isset( $section['rhythm'] ) ) {
			$steps = array_values( (array) $section['rhythm'] );
		} elseif ( isset( self::SECTIONS[ $slug ] ) ) {
			$steps = self::SECTIONS[ $slug ];
		} else {
			$steps = isset( self::CATEGORIES[ $section['category'] ] ) ? self::CATEGORIES[ $section['category'] ] : array();
		}

		return array(
			isset( $steps[0], self::SPACES['normal'][ $steps[0] ] ) ? $steps[0] : 'normal',
			isset( $steps[1], self::TITLES[ $steps[1] ] ) ? $steps[1] : '',
		);
	}

	/**
	 * Room above and below, as a value of its own when the plugin is gone.
	 *
	 * @param string $step   small, normal or large.
	 * @param array  $styles
	 * @return string
	 */
	public static function space( $step, $styles ) {
		return 'var(--mantrio-space-' . $step . ',' . self::SPACES[ isset( self::SPACES[ $styles['space'] ] ) ? $styles['space'] : 'normal' ][ $step ] . ')';
	}

	/**
	 * Size, line height and space below of a title.
	 *
	 * @param string $step
	 * @param string $text
	 * @return array|null Null for the usual one.
	 */
	public static function title( $step, $text ) {
		if ( 'statement' === $step && mb_strlen( trim( (string) preg_replace( '/\{\{.*?\}\}/', '', html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' ) ) ) ) > self::SHORT ) {
			return null;
		}

		return isset( self::TITLES[ $step ] ) ? self::TITLES[ $step ] : null;
	}

	/**
	 * Classes that let two neighbours on the same ground share their room. Empty where somebody has set the room, or where the
	 * ground has an end of its own.
	 *
	 * @param array $steps  From of().
	 * @param array $design
	 * @return string
	 */
	public static function classes( $steps, $design ) {
		if ( ! $steps || $steps['own'] || array_intersect_key( $design, array( 'edge_top' => 1, 'edge_bottom' => 1, 'corners' => 1, 'inset' => 1, 'height' => 1 ) ) ) {
			return '';
		}

		$ground = $design['tone'];

		if ( isset( $design['bg'] ) ) {
			if ( 'color' !== $design['bg']['kind'] ) {
				return '';
			}
			$ground = 'x' . preg_replace( '/[^a-z0-9]/', '', strtolower( $design['bg']['color'] ) );
		}

		return ' mantrio-room-' . $steps['space'] . ' mantrio-ground-' . $ground;
	}

	/**
	 * Variables for a website with rhythm.
	 *
	 * @param array $styles
	 * @return string
	 */
	public static function vars( $styles ) {
		if ( ! isset( $styles['rhythm'] ) || 'steps' !== $styles['rhythm'] ) {
			return '';
		}

		$css = '';
		foreach ( self::SPACES[ $styles['space'] ] as $step => $value ) {
			$css .= '--mantrio-space-' . $step . ':' . $value . ';';
		}

		return $css;
	}

	/**
	 * Rules for one of the classes.
	 *
	 * @param string $class
	 * @param string $what  room or ground.
	 * @param string $value
	 * @return string
	 */
	public static function css( $class, $what, $value ) {
		if ( 'room' === $what ) {
			return isset( self::SPACES['normal'][ $value ] ) ? ".$class{--mantrio-room:" . self::space( $value, array( 'space' => 'normal' ) ) . '}' : '';
		}

		// Each of two neighbours gives half. The draft has a style sheet or a frame between them.
		$half = 'calc(var(--mantrio-room)*.5)!important';
		$css  = ":is(.$class+.$class,.$class+style+.$class){padding-top:$half}.$class:has(+.$class,+style+.$class){padding-bottom:$half}"
			. ".mantrio-slot:has(>.$class)+.mantrio-slot>.$class{padding-top:$half}.mantrio-slot:has(+.mantrio-slot>.$class)>.$class{padding-bottom:$half}";

		// A dark end of the page and a dark footer would be one block.
		if ( 'dark' === $value ) {
			$css .= ":is(body:has(.$class:last-child,:not(.mantrio-slot)>.$class+style:last-child),.mantrio-slot:has(>.$class)+.mantrio-slot) .mantrio-foot.is-tone-dark{border-top:1px solid var(--l)}";
		}

		return $css;
	}
}
