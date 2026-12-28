<?php
/**
 * Colours and spaces of one section.
 *
 * Every value names a design token of the plugin and the plain value behind it: var(--mantrio-primary,#2563eb). So the global
 * styles change all sections at once, and the page still looks right when the plugin is gone.
 *
 * @package Mantrio
 */

namespace Mantrio\Patterns;

use Mantrio\Design\Palette;
use Mantrio\Design\Part;
use Mantrio\Design\Rhythm;
use Mantrio\Design\Section;
use Mantrio\Design\Styles;

defined( 'ABSPATH' ) || exit;

/**
 * Tone class.
 */
final class Tone {

	/**
	 * Name: light, soft, dark or brand.
	 *
	 * @var string
	 */
	public $name;

	/**
	 * Chosen design: tone, space, width, hide.
	 *
	 * @var array
	 */
	public $design;

	/**
	 * Role => colour.
	 *
	 * @var string[]
	 */
	public $color;

	/**
	 * @var array
	 */
	private $tokens;

	/**
	 * What Palette made of a background that is not one of the four tones.
	 *
	 * @var array
	 */
	private $paint = array();

	/**
	 * Own design of the one part that is drawn right now: size, color, align, below, t, m.
	 *
	 * @var array
	 */
	private $part = array();

	/**
	 * @param array $design
	 * @param array $styles Design tokens; those of the site when empty.
	 */
	public function __construct( $design, $styles = array() ) {
		$this->tokens = $styles ? array_merge( Styles::defaults(), $styles ) : Styles::get();
		$this->design = $design;
		$this->name   = $design['tone'];

		$c = array();
		foreach ( Styles::COLORS as $role ) {
			$c[ $role ] = 'var(--mantrio-' . $role . ',' . $this->tokens['colors'][ $role ] . ')';
		}

		// A pale main colour is fine for a button, but not for a small line of text.
		$plain  = $this->tokens['colors'];
		$accent = static function ( $ground ) use ( $plain, $c ) {
			return Styles::contrast( $plain['primary'], $plain[ $ground ] ) >= 4.5 ? $c['primary'] : $c['ink'];
		};

		// Lines and boxes on the main colour: light on a strong one, dark on a pale one.
		$veil = Styles::contrast( $plain['primary'], '#ffffff' ) < 3 ? array( '#0000000f', '#0000003d' ) : array( '#ffffff1f', '#ffffff47' );

		$roles = array(
			'light' => array( $c['base'], $c['ink'], $c['text'], $accent( 'base' ), $c['soft'], $c['line'], $c['primary'], $c['on-primary'] ),
			'soft'  => array( $c['soft'], $c['ink'], $c['text'], $accent( 'soft' ), $c['base'], $c['line'], $c['primary'], $c['on-primary'] ),
			'dark'  => array( $c['dark'], '#ffffff', '#ffffffc2', '#ffffff', '#ffffff12', '#ffffff29', '#ffffff', $c['dark'] ),
			'brand' => array( $c['primary'], $c['on-primary'], $c['on-primary'], $c['on-primary'], $veil[0], $veil[1], $c['on-primary'], $c['primary'] ),
		);

		$this->color = array_combine( array( 'background', 'heading', 'text', 'accent', 'card', 'line', 'button', 'on-button' ), $roles[ isset( $roles[ $this->name ] ) ? $this->name : 'light' ] );
	}

	/**
	 * Take the own background of the section, and colours that can be read on it.
	 *
	 * @param bool $is_cover The section stands on a photo of its content.
	 * @return Tone
	 */
	public function paint( $is_cover = false ) {
		$new = isset( $this->design['bg'] ) ? Palette::paint( $this->design, $this->tokens, $this->color, $is_cover ) : null;

		if ( $new ) {
			$this->color = array_merge( $this->color, $new['colors'] );
			$this->paint = $new['paint'];
		}

		return $this;
	}

	/**
	 * Colours for a box with a background of its own inside of the section.
	 *
	 * @param string     $ground One of the four tones, or a colour.
	 * @param array|null $photo  Background with a photo, as for a section. The tone is the colour over it.
	 * @return Tone
	 */
	public function box( $ground, $photo = null ) {
		$design = array_merge( $this->design, '' === $ground ? array() : ( in_array( $ground, array( 'light', 'soft', 'dark', 'brand' ), true ) ? array( 'tone' => $ground, 'bg' => null ) : array( 'bg' => array( 'kind' => 'color', 'color' => $ground ) ) ) );

		if ( $photo ) {
			$design = array_merge( $design, array( 'tone' => in_array( $ground, array( 'light', 'soft', 'brand' ), true ) ? $ground : 'dark', 'bg' => $photo ) );
		}

		return ( new self( array_filter( $design ), $this->tokens ) )->paint();
	}

	/**
	 * Draw the next pieces with a design of their own.
	 *
	 * @param array $look Empty for the standard.
	 */
	public function part( $look = array() ) {
		$this->part = $look;
	}

	/**
	 * Where a text stands: what was chosen for the part, for the section, or what the layout says.
	 *
	 * @param bool|string $center
	 * @return bool|string False, true or right.
	 */
	private function side( $center ) {
		$side = isset( $this->part['align'] ) ? $this->part['align'] : ( isset( $this->design['align'] ) ? $this->design['align'] : '' );

		return $side ? array( 'left' => false, 'center' => true, 'right' => 'right' )[ $side ] : $center;
	}

	/**
	 * Attributes of a text with the design of its part.
	 *
	 * @param array $attrs
	 * @return array
	 */
	private function tune( $attrs ) {
		$look  = $this->part;
		$class = $this->own_classes();

		if ( isset( $look['size'] ) ) {
			$size = $look['size'];
			// The mark keeps the size as it is when all others are made larger or smaller.
			$attrs['style']['typography']['fontSize'] = '{{=}}' . ( $size > 26 ? 'clamp(' . max( 22, round( $size * 0.6 ) ) . 'px,' . round( $size / 12.8, 2 ) . 'vw,' . $size . 'px)' : $size . 'px' );
		}
		if ( isset( $look['color'] ) ) {
			$color = isset( $this->color[ $look['color'] ] ) ? $this->color[ $look['color'] ] : Palette::css( $look['color'], $this->tokens );
			if ( $color ) {
				$attrs['style']['color']['text'] = $this->readable( $look['color'], $color );
			}
		}
		if ( isset( $look['below'] ) ) {
			$attrs['style']['spacing']['margin']['bottom'] = $look['below'] . 'px';
		}
		if ( $class ) {
			$attrs['className'] = $class;
		}

		return $attrs;
	}

	/**
	 * The main colour as a text on a dark box, or a pale one on white: moved towards the colour of the titles until people
	 * can read it. A colour somebody mixed stays as it is.
	 *
	 * @param string $ref   What was chosen.
	 * @param string $color The css of it.
	 * @return string
	 */
	private function readable( $ref, $color ) {
		if ( $this->paint || '#' === $ref[0] || isset( $this->color[ $ref ] ) ) {
			return $color;
		}

		$hex = array();
		foreach ( array( $color, $this->color['background'], $this->color['heading'] ) as $css ) {
			if ( ! preg_match( '/#[0-9a-f]{6}(?=\)?$)/i', $css, $found ) ) {
				return $color;
			}
			$hex[] = $found[0];
		}

		for ( $part = 1; $part > 0; $part -= 0.15 ) {
			$mix = Palette::mix( $hex[0], $part, $hex[2] );
			if ( Styles::contrast( $mix, $hex[1] ) >= 4.5 ) {
				return 1 === $part ? $color : $mix;
			}
		}

		return $this->color['heading'];
	}

	/**
	 * Colour of a text in the part that is drawn: its own, or that of the role.
	 *
	 * @param string $role
	 * @return string
	 */
	public function ink( $role ) {
		$tuned = $this->tune( array( 'style' => array( 'color' => array( 'text' => $this->color[ $role ] ) ) ) );

		return $tuned['style']['color']['text'];
	}

	/**
	 * Size of a text in the part that is drawn.
	 *
	 * @param string $size The standard.
	 * @return string
	 */
	public function size( $size ) {
		$tuned = $this->tune( array( 'style' => array( 'typography' => array( 'fontSize' => $size ) ) ) );

		return $tuned['style']['typography']['fontSize'];
	}

	/**
	 * Name and place of a person below their words, with a small round photo if there is one.
	 *
	 * @param array|null $face
	 * @param string     $words
	 * @param bool       $center
	 * @return string
	 */
	public function person( $face, $words, $center = false ) {
		if ( empty( $face['url'] ) || '' === $words ) {
			return $words;
		}

		return Blocks::row( Blocks::face( $face ) . Blocks::group( $words ), $center ? 'center' : 'left', array( 'nowrap' => true, 'vertical' => 'center', 'style' => array( 'spacing' => array( 'blockGap' => '14px' ) ) ) );
	}

	/**
	 * The small text that goes with a larger one: it stands where that stands, but keeps its own size and colour.
	 *
	 * @param string $text
	 * @param string $size
	 * @param bool   $center
	 * @return string
	 */
	public function small( $text, $size, $center = false ) {
		$look       = $this->part;
		$this->part = array_filter(
			array(
				'align' => isset( $look['align'] ) ? $look['align'] : null,
				't'     => isset( $look['t']['align'] ) ? array( 'align' => $look['t']['align'] ) : null,
				'm'     => isset( $look['m']['align'] ) ? array( 'align' => $look['m']['align'] ) : null,
			)
		);
		$html       = $this->text( $text, $size, $center );
		$this->part = $look;

		return $html;
	}

	/**
	 * A box with the background of this tone, made with box().
	 *
	 * @param string $inner
	 * @param string $padding
	 * @return string
	 */
	public function filled( $inner, $padding ) {
		return $this->card( $inner, $padding, array( 'border' => array( 'color' => 'transparent' ), 'color' => array( 'background' => $this->color['background'] ) ) );
	}

	/**
	 * The look of a box, together with the one of the website that it goes by.
	 *
	 * @param array $look
	 * @return array
	 */
	public function named( $look ) {
		foreach ( isset( $look['as'], $this->tokens['boxes'] ) ? $this->tokens['boxes'] : array() as $row ) {
			if ( $row['id'] === $look['as'] ) {
				return $row['look'] + array_diff_key( $look, Part::NAMED );
			}
		}

		return $look;
	}

	/**
	 * A box of the free layout with everything that was chosen for it.
	 *
	 * @param string $inner
	 * @param array  $look  See Part.
	 * @param bool   $is_own Its colours were made with box().
	 * @param string $spot  Note for the studio, right inside of the box.
	 * @return string
	 */
	public function shaped( $inner, $look, $is_own, $spot = '' ) {
		$pad   = isset( $look['pad'] ) ? Section::fluid( $look['pad'] ) : 'clamp(22px,2.6vw,34px)';
		$at    = isset( $look['at'] ) ? $look['at'] : '';
		$class = 'mantrio-box' . ( isset( $look['whole'] ) ? ' mantrio-whole' : '' );
		$style = array();

		if ( isset( $look['round'] ) ) {
			$style['border']['radius'] = $look['round'] . 'px';
		}
		if ( isset( $look['line'] ) ) {
			$style['border']['width'] = array( 'none' => '0px', 'thin' => '1px', 'thick' => '2px' )[ $look['line'] ];
			$style['border']['color'] = $this->color[ 'thick' === $look['line'] ? 'accent' : 'line' ];
		} elseif ( $is_own ) {
			$style['border']['color'] = 'transparent';
		}
		if ( isset( $look['shade'] ) && 'none' !== $look['shade'] ) {
			$style['shadow'] = 'strong' === $look['shade'] ? '0 2px 4px #10182814,0 28px 60px -16px #10182859' : '0 1px 2px #1018280f,0 14px 36px -12px #1018282e';
		}
		if ( $is_own ) {
			$style['color']['background'] = $this->color['background'];
		}

		if ( ! empty( $this->paint['photo'] ) ) {
			$bg = $this->design['bg'];

			return Section::cover(
				$this->paint['photo'],
				$spot . $inner,
				array(
					'tagName'   => 'div',
					'className' => $class,
					'style'     => array(
						'spacing' => array( 'padding' => array( 'top' => $pad, 'bottom' => $pad, 'left' => $pad, 'right' => $pad ) ),
						'border'  => array( 'radius' => isset( $look['round'] ) ? $look['round'] . 'px' : $this->radius() ),
					) + array_intersect_key( $style, array( 'shadow' => 1 ) ),
					'layout'    => array( 'type' => 'default' ),
				),
				array_filter( array( 'bg' => $bg, 'height' => ( isset( $look['high'] ) ? $look['high'] : 280 ) . 'px', 'at' => 'middle' === $at ? '' : $at ) ),
				$this->paint
			);
		}

		$attrs = array( 'className' => $class );

		if ( isset( $look['high'] ) ) {
			$style['dimensions']['minHeight'] = $look['high'] . 'px';
		}
		if ( $at && 'top' !== $at ) {
			$inner           = Blocks::group( $inner );
			$attrs['layout'] = array( 'type' => 'flex', 'orientation' => 'vertical', 'justifyContent' => 'stretch', 'verticalAlignment' => 'middle' === $at ? 'center' : 'bottom', 'flexWrap' => 'nowrap' );
		}

		return $this->card( $spot . $inner, $pad, $style, $attrs );
	}

	/**
	 * Classes of the part that is drawn. One with a place of its own keeps it where the section has another on small screens.
	 *
	 * @return string
	 */
	private function own_classes() {
		$keeps = isset( $this->part['align'] ) && ( isset( $this->design['t']['align'] ) || isset( $this->design['m']['align'] ) );

		return trim( self::part_classes( $this->part ) . ( $keeps ? ' mantrio-keeps' : '' ) );
	}

	/**
	 * Classes for other values on tablets and phones.
	 *
	 * @param array $look
	 * @return string
	 */
	public static function part_classes( $look ) {
		$classes = array();

		foreach ( array( 't', 'm' ) as $screen ) {
			foreach ( array( 'size' => 'fs', 'align' => 'al', 'width' => 'w' ) as $name => $short ) {
				if ( isset( $look[ $screen ][ $name ] ) ) {
					$classes[] = "mantrio-$screen-$short-" . $look[ $screen ][ $name ];
				}
			}
		}

		foreach ( isset( $look['hide'] ) ? $look['hide'] : array() as $screen ) {
			$classes[] = 'mantrio-gone-' . $screen;
		}

		return implode( ' ', $classes );
	}

	/**
	 * Space above and below a section.
	 *
	 * @return string
	 */
	public function space() {
		if ( ! empty( Blocks::$rules['steps']['space'] ) ) {
			return Rhythm::space( Blocks::$rules['steps']['space'], $this->tokens );
		}

		$sizes = array(
			'small'  => 'clamp(36px,5vw,64px)',
			'normal' => 'var(--mantrio-space,clamp(56px,8vw,104px))',
			'large'  => 'clamp(80px,11vw,152px)',
		);

		return $sizes[ isset( $sizes[ $this->design['space'] ] ) ? $this->design['space'] : 'normal' ];
	}

	/**
	 * Width of the content.
	 *
	 * @return string
	 */
	public function width() {
		if ( isset( $this->design['max'] ) ) {
			return $this->design['max'] . 'px';
		}

		$sizes = array(
			'narrow' => '760px',
			'normal' => 'var(--mantrio-width,1160px)',
			'wide'   => '1360px',
		);

		return $sizes[ isset( $sizes[ $this->design['width'] ] ) ? $this->design['width'] : 'normal' ];
	}

	/*
	 * Pieces that all sections share.
	 */

	/**
	 * The section around everything.
	 *
	 * @param string $inner
	 * @param array  $attrs
	 * @return string
	 */
	public function section( $inner, $attrs = array() ) {
		$space = $this->space();
		$attrs = array_merge(
			array(
				'tagName'   => 'section',
				'align'     => 'full',
				'className' => 'mantrio-section' . Rhythm::classes( isset( Blocks::$rules['steps'] ) ? Blocks::$rules['steps'] : null, $this->design ),
				'style'     => array(
					'spacing' => array(
						'padding' => array( 'top' => $space, 'bottom' => $space, 'left' => '24px', 'right' => '24px' ),
						'margin'  => array( 'top' => '0', 'bottom' => '0' ),
					),
					'color'   => array( 'background' => $this->color['background'] ),
				),
				'layout'    => array(
					'type'        => 'constrained',
					'contentSize' => $this->width(),
				),
			),
			$attrs
		);

		$hide = array_intersect( isset( $this->design['hide'] ) ? (array) $this->design['hide'] : array(), array( 'mobile', 'tablet', 'desktop' ) );

		// Part of WordPress since 7.0; the plugin adds nothing of its own.
		if ( $hide ) {
			$attrs['metadata'] = array( 'blockVisibility' => array( 'viewport' => array_fill_keys( array_values( $hide ), false ) ) );
		}

		return Section::is_tuned( $this->design ) ? Section::wrap( $inner, $attrs, $this->design, $this->paint ) : Blocks::group( $inner, $attrs );
	}

	/**
	 * Small line above a title.
	 *
	 * @param string $text
	 * @param bool   $center
	 * @return string
	 */
	public function eyebrow( $text, $center = false ) {
		return Blocks::paragraph(
			$text,
			array(
				'center' => $this->side( $center ),
				'style'  => array(
					'spacing'    => array( 'margin' => array( 'top' => '0', 'bottom' => '14px' ) ),
					'color'      => array( 'text' => $this->color['accent'] ),
					'typography' => array( 'fontSize' => '14px', 'fontWeight' => '600', 'letterSpacing' => '0.02em' ),
				),
			)
		);
	}

	/**
	 * @param string $text
	 * @param string $size   xl, l, m or s. "place" stands beside a wide photo, "name" is a person in a list.
	 * @param int    $level
	 * @param bool   $center
	 * @param string $bottom Space below.
	 * @return string
	 */
	public function title( $text, $size = 'l', $level = 2, $center = false, $bottom = '' ) {
		$sizes = array(
			'xl' => array( 'clamp(38px,5.4vw,68px)', '1.05', '22px' ),
			'l'  => array( 'clamp(29px,3.6vw,44px)', '1.14', '16px' ),
			'm'  => array( 'clamp(22px,2.4vw,28px)', '1.25', '12px' ),
			's'  => array( '20px', '1.35', '8px' ),
			'place' => array( 'clamp(36px,4vw,58px)', '1.07', '20px' ),
			'name'  => array( 'clamp(25px,2.7vw,34px)', '1.18', '4px' ),
		);

		// The title of a section is loud or quiet, depending on what the section is for.
		if ( 'l' === $size && 2 === $level && ! empty( Blocks::$rules['steps']['title'] ) ) {
			$step          = Rhythm::title( Blocks::$rules['steps']['title'], (string) $text );
			$sizes['l']  = $step ? $step : $sizes['l'];
		}

		list( $font, $line, $space ) = $sizes[ $size ];
		$type                        = array( 'fontSize' => $font, 'fontWeight' => 'var(--mantrio-heading-weight,700)', 'lineHeight' => $line );

		// Only the plain weights are known to the editor.
		$type['fontWeight'] = (string) $this->tokens['heading_weight'];

		if ( in_array( $size, array( 'xl', 'l', 'place', 'name' ), true ) ) {
			$type['letterSpacing'] = '-0.02em';
		}
		if ( 100 !== $this->tokens['title_line'] ) {
			$type['lineHeight'] = (string) round( (float) $line * $this->tokens['title_line'] / 100, 2 );
		}
		if ( 'normal' !== $this->tokens['title_space'] ) {
			$type['letterSpacing'] = 'tight' === $this->tokens['title_space'] ? '-0.045em' : '0.05em';
		}
		if ( 'upper' === $this->tokens['title_case'] ) {
			$type['textTransform'] = 'uppercase';
		}

		return Blocks::heading(
			$text,
			$level,
			$this->tune(
				array(
					'center' => $this->side( $center ),
					'style'  => array(
						'spacing'    => array( 'margin' => array( 'top' => '0', 'bottom' => $bottom ? $bottom : $space ) ),
						'color'      => array( 'text' => $this->color['heading'] ),
						'typography' => $type,
					),
				)
			)
		);
	}

	/**
	 * @param string $text
	 * @param string $size   l, m or s.
	 * @param bool   $center
	 * @param string $bottom
	 * @param string $color  Role.
	 * @return string
	 */
	public function text( $text, $size = 'm', $center = false, $bottom = '0', $color = 'text' ) {
		$sizes = array(
			'l' => 'clamp(17px,1.5vw,20px)',
			'm' => '17px',
			's' => '15px',
		);

		$style = array(
			'spacing'    => array( 'margin' => array( 'top' => '0', 'bottom' => $bottom ) ),
			'color'      => array( 'text' => $this->color[ $color ] ),
			'typography' => array( 'fontSize' => $sizes[ $size ], 'lineHeight' => (string) $this->tokens['text_line'] ),
		);

		if ( false !== strpos( (string) $text, '<a ' ) ) {
			$style['elements'] = array( 'link' => array( 'color' => array( 'text' => $this->color[ 'text' === $color ? 'accent' : $color ] ) ) );
		}

		return Blocks::paragraph(
			$text,
			$this->tune(
				array(
					'center' => $this->side( $center ),
					'style'  => $style,
				)
			)
		);
	}

	/**
	 * Eyebrow, title and text at the start of a section.
	 *
	 * @param array $d
	 * @param bool  $center
	 * @return string
	 */
	public function intro( $d, $center = false ) {
		$center = $this->side( $center );
		$html   = $this->eyebrow( $d['eyebrow'], $center ) . $this->title( $d['title'], 'l', 2, $center ) . $this->text( $d['text'], 'l', $center );

		if ( '' === $html ) {
			return '';
		}

		return Blocks::group(
			$html,
			array(
				'style'  => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => isset( Blocks::$rules['steps'] ) && 'quiet' === Blocks::$rules['steps']['title'] ? 'clamp(24px,2.8vw,38px)' : 'clamp(32px,4vw,56px)' ) ) ),
				'layout' => $center ? array( 'type' => 'constrained', 'contentSize' => '720px' ) : array( 'type' => 'constrained', 'contentSize' => '720px', 'justifyContent' => 'left' ),
			)
		);
	}

	/**
	 * Main and second button.
	 *
	 * @param array  $d
	 * @param bool   $center
	 * @param string $top
	 * @return string
	 */
	public function buttons( $d, $center = false, $top = '32px' ) {
		$radius = 'var(--mantrio-button-radius,' . $this->tokens['button_radius'] . 'px)';
		$sizes  = array( 'small' => array( '11px', '20px', '15px' ), 'normal' => array( '15px', '26px', '16px' ), 'large' => array( '19px', '36px', '18px' ) );
		$look   = $this->tokens['button_style'];
		list( $tall, $wide, $font ) = $sizes[ $this->tokens['button_size'] ];
		$pad    = array( 'top' => $tall, 'bottom' => $tall, 'left' => $wide, 'right' => $wide );
		$type   = array( 'fontSize' => $font, 'fontWeight' => '600' );
		// On a photo or a dark ground the quiet line of the cards is not enough for a button.
		$line   = array( 'border' => '#ffffff' === $this->color['heading'] || ! empty( $this->paint['photo'] ) && empty( $this->paint['light'] ) ? '#ffffff80' : $this->color['line'], 'text' => $this->color['heading'], 'back' => 'transparent' );
		$full   = array( 'border' => $this->color['button'], 'text' => $this->color['on-button'], 'back' => $this->color['button'] );
		$thick  = '1px';

		if ( 'outline' === $look ) {
			$full  = array( 'border' => $this->color['button'] ) + $line;
			$line  = array( 'border' => 'transparent' ) + $line;
			$thick = '2px';
		} elseif ( 'underline' === $look ) {
			// Only a line under the words, so they start where the text above them starts.
			$full = array( 'border' => 'transparent' ) + $line;
			$line = $full;
			$pad  = array( 'top' => '8px', 'bottom' => '8px', 'left' => '0', 'right' => '20px' );
			$type['textDecoration'] = 'underline';
		}

		$draw   = static function ( $text, $url, $c ) use ( $radius, $pad, $type, $thick ) {
			return Blocks::button(
				$text,
				$url,
				array(
					'border'     => array( 'radius' => $radius, 'width' => $thick, 'color' => $c['border'] ),
					'color'      => array( 'text' => $c['text'], 'background' => $c['back'] ),
					'spacing'    => array( 'padding' => $pad ),
					'typography' => $type,
				)
			);
		};
		$first  = isset( $d['button'] ) ? $draw( $d['button'], $d['button_url'], $full ) : '';
		$second = isset( $d['button2'] ) ? $draw( $d['button2'], $d['button2_url'], $line ) : '';

		return Blocks::buttons( $first . $second, $this->side( $center ), $top, trim( $this->own_classes() . ( empty( $d['full'] ) ? '' : ' mantrio-fill' ) ) );
	}

	/**
	 * A box.
	 *
	 * @param string $inner
	 * @param string $padding
	 * @param array  $style   Changes to its style.
	 * @param array  $attrs   More for the block.
	 * @return string
	 */
	public function card( $inner, $padding = '30px', $style = array(), $attrs = array() ) {
		$kind = $this->tokens['card_style'];

		if ( 'line' !== $kind ) {
			// A shadow needs a lighter box, and "flat" only a colour.
			$own   = 'shadow' === $kind
				? array( 'border' => array( 'width' => '0px' ), 'shadow' => '0 1px 2px #1018280f,0 14px 36px -12px #1018282e' ) + ( ! $this->paint && 'light' === $this->name && ! isset( $this->design['bg'] ) ? array( 'color' => array( 'background' => $this->color['background'] ) ) : array() )
				: array( 'border' => array( 'width' => '0px' ) );
			$style = array_replace_recursive( $own, $style );
		}

		return Blocks::group(
			$inner,
			$attrs + array(
				'style' => array_replace_recursive(
					array(
						'spacing' => array(
							'padding' => array( 'top' => $padding, 'bottom' => $padding, 'left' => $padding, 'right' => $padding ),
							'margin'  => array( 'top' => '0', 'bottom' => '0' ),
						),
						'border'  => array( 'radius' => $this->radius(), 'width' => '1px', 'color' => $this->color['line'] ),
						'color'   => array( 'background' => $this->color['card'] ),
					),
					$style
				),
			)
		);
	}

	/**
	 * A colour of this tone.
	 *
	 * @param string $role background, heading, text, accent, card, line, button or on-button.
	 * @return string
	 */
	public function color( $role ) {
		return $this->color[ $role ];
	}

	/**
	 * @return string
	 */
	public function radius() {
		return 'var(--mantrio-radius,' . $this->tokens['radius'] . 'px)';
	}

	/**
	 * A short label in a rounded box: a number, or the initials of a person.
	 *
	 * @param string $text
	 * @param bool   $is_round In a circle, where the photo of a person could stand.
	 * @return string
	 */
	public function badge( $text, $is_round = false ) {
		return Blocks::row(
			Blocks::paragraph(
				$text,
				array(
					'style' => array(
						'spacing'    => array(
							'margin'  => array( 'top' => '0', 'bottom' => '0' ),
							'padding' => $is_round ? array( 'top' => '17px', 'bottom' => '17px', 'left' => '16px', 'right' => '16px' ) : array( 'top' => '9px', 'bottom' => '9px', 'left' => '14px', 'right' => '14px' ),
						),
						'border'     => array( 'radius' => $is_round ? '99px' : '10px' ),
						'color'      => array( 'text' => $this->color['on-button'], 'background' => $this->color['button'] ),
						'typography' => array( 'fontSize' => '15px', 'fontWeight' => '700', 'lineHeight' => '1.3' ),
					),
				)
			),
			'left',
			array( 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => '18px' ) ) ) )
		);
	}

	/**
	 * A large thin number with a line that leads to the next step. Without the plugin the number stands alone.
	 *
	 * @param int $number
	 * @return string
	 */
	public function step( $number ) {
		return Blocks::group(
			Blocks::paragraph(
				(string) $number,
				array(
					'style' => array(
						'spacing'    => array( 'margin' => array( 'top' => '0', 'bottom' => '0' ) ),
						'color'      => array( 'text' => $this->color['accent'] ),
						'typography' => array( 'fontSize' => 'clamp(46px,5vw,68px)', 'fontWeight' => '300', 'lineHeight' => '1' ),
					),
				)
			),
			array(
				'className' => 'mantrio-step',
				'style'     => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => '18px' ) ), 'color' => array( 'text' => $this->color['line'] ) ),
			)
		);
	}

	/**
	 * A link in the text colour of the section.
	 *
	 * @param string $text
	 * @param string $url
	 * @return string
	 */
	public function link( $text, $url ) {
		if ( '' === trim( (string) $text ) ) {
			return '';
		}

		return Blocks::paragraph(
			'<a href="' . esc_url( $url ? $url : '#' ) . '">' . $text . '</a>',
			array(
				'center' => $this->side( false ),
				'style' => array(
					'spacing'    => array( 'margin' => array( 'top' => '16px', 'bottom' => '0' ) ),
					'elements'   => array( 'link' => array( 'color' => array( 'text' => $this->color['accent'] ) ) ),
					'typography' => array( 'fontSize' => '16px', 'fontWeight' => '600' ),
				),
			)
		);
	}
}
