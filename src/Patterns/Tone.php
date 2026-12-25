<?php
/**
 * Colours and spaces of one section.
 *
 * Every value names a design token of the plugin and the plain value behind it: var(--bk-primary,#2563eb). So the global
 * styles change all sections at once, and the page still looks right when the plugin is gone.
 *
 * @package Blocklify
 */

namespace Blocklify\Patterns;

use Blocklify\Design\Styles;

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
	 * @param array $design
	 * @param array $styles Design tokens; those of the site when empty.
	 */
	public function __construct( $design, $styles = array() ) {
		$this->tokens = $styles ? array_merge( Styles::defaults(), $styles ) : Styles::get();
		$this->design = $design;
		$this->name   = $design['tone'];

		$c = array();
		foreach ( Styles::COLORS as $role ) {
			$c[ $role ] = 'var(--bk-' . $role . ',' . $this->tokens['colors'][ $role ] . ')';
		}

		// A pale main colour is fine for a button, but not for a small line of text.
		$plain  = $this->tokens['colors'];
		$accent = static function ( $ground ) use ( $plain, $c ) {
			return Styles::contrast( $plain['primary'], $plain[ $ground ] ) >= 3.5 ? $c['primary'] : $c['ink'];
		};

		$roles = array(
			'light' => array( $c['base'], $c['ink'], $c['text'], $accent( 'base' ), $c['soft'], $c['line'], $c['primary'], $c['on-primary'] ),
			'soft'  => array( $c['soft'], $c['ink'], $c['text'], $accent( 'soft' ), $c['base'], $c['line'], $c['primary'], $c['on-primary'] ),
			'dark'  => array( $c['dark'], '#ffffff', 'rgba(255,255,255,0.76)', '#ffffff', 'rgba(255,255,255,0.07)', 'rgba(255,255,255,0.16)', '#ffffff', $c['dark'] ),
			'brand' => array( $c['primary'], $c['on-primary'], $c['on-primary'], $c['on-primary'], 'rgba(255,255,255,0.12)', 'rgba(255,255,255,0.28)', $c['on-primary'], $c['primary'] ),
		);

		$this->color = array_combine( array( 'background', 'heading', 'text', 'accent', 'card', 'line', 'button', 'on-button' ), $roles[ isset( $roles[ $this->name ] ) ? $this->name : 'light' ] );
	}

	/**
	 * Space above and below a section.
	 *
	 * @return string
	 */
	public function space() {
		$sizes = array(
			'small'  => 'clamp(36px,5vw,64px)',
			'normal' => 'var(--bk-space,clamp(56px,8vw,104px))',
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
		$sizes = array(
			'narrow' => '760px',
			'normal' => 'var(--bk-width,1160px)',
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
				'className' => 'bk-section',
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

		return Blocks::group( $inner, $attrs );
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
				'center' => $center,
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
	 * @param string $size   xl, l, m or s.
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
		);
		list( $font, $line, $space ) = $sizes[ $size ];
		$type                        = array( 'fontSize' => $font, 'fontWeight' => 'var(--bk-heading-weight,700)', 'lineHeight' => $line );

		// Only the plain weights are known to the editor.
		$type['fontWeight'] = (string) $this->tokens['heading_weight'];

		if ( in_array( $size, array( 'xl', 'l' ), true ) ) {
			$type['letterSpacing'] = '-0.02em';
		}

		return Blocks::heading(
			$text,
			$level,
			array(
				'center' => $center,
				'style'  => array(
					'spacing'    => array( 'margin' => array( 'top' => '0', 'bottom' => $bottom ? $bottom : $space ) ),
					'color'      => array( 'text' => $this->color['heading'] ),
					'typography' => $type,
				),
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
			'typography' => array( 'fontSize' => $sizes[ $size ], 'lineHeight' => '1.65' ),
		);

		if ( false !== strpos( (string) $text, '<a ' ) ) {
			$style['elements'] = array( 'link' => array( 'color' => array( 'text' => $this->color[ 'text' === $color ? 'accent' : $color ] ) ) );
		}

		return Blocks::paragraph(
			$text,
			array(
				'center' => $center,
				'style'  => $style,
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
		$html = $this->eyebrow( $d['eyebrow'], $center ) . $this->title( $d['title'], 'l', 2, $center ) . $this->text( $d['text'], 'l', $center );

		if ( '' === $html ) {
			return '';
		}

		return Blocks::group(
			$html,
			array(
				'style'  => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => 'clamp(32px,4vw,56px)' ) ) ),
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
		$radius = 'var(--bk-button-radius,' . $this->tokens['button_radius'] . 'px)';
		$pad    = array( 'top' => '15px', 'bottom' => '15px', 'left' => '26px', 'right' => '26px' );
		$type   = array( 'fontSize' => '16px', 'fontWeight' => '600' );
		$first  = isset( $d['button'] ) ? Blocks::button(
			$d['button'],
			$d['button_url'],
			array(
				'border'     => array( 'radius' => $radius, 'width' => '1px', 'color' => $this->color['button'] ),
				'color'      => array( 'text' => $this->color['on-button'], 'background' => $this->color['button'] ),
				'spacing'    => array( 'padding' => $pad ),
				'typography' => $type,
			)
		) : '';
		$second = isset( $d['button2'] ) ? Blocks::button(
			$d['button2'],
			$d['button2_url'],
			array(
				'border'     => array( 'radius' => $radius, 'width' => '1px', 'color' => $this->color['line'] ),
				'color'      => array( 'text' => $this->color['heading'], 'background' => 'transparent' ),
				'spacing'    => array( 'padding' => $pad ),
				'typography' => $type,
			)
		) : '';

		return Blocks::buttons( $first . $second, $center, $top );
	}

	/**
	 * A box.
	 *
	 * @param string $inner
	 * @param string $padding
	 * @param array  $style   Changes to its style.
	 * @return string
	 */
	public function card( $inner, $padding = '30px', $style = array() ) {
		return Blocks::group(
			$inner,
			array(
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
		return 'var(--bk-radius,' . $this->tokens['radius'] . 'px)';
	}

	/**
	 * A short label in a rounded box: a number, or the initials of a person.
	 *
	 * @param string $text
	 * @return string
	 */
	public function badge( $text ) {
		return Blocks::row(
			Blocks::paragraph(
				$text,
				array(
					'style' => array(
						'spacing'    => array(
							'margin'  => array( 'top' => '0', 'bottom' => '0' ),
							'padding' => array( 'top' => '9px', 'bottom' => '9px', 'left' => '14px', 'right' => '14px' ),
						),
						'border'     => array( 'radius' => '10px' ),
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
				'style' => array(
					'spacing'    => array( 'margin' => array( 'top' => '16px', 'bottom' => '0' ) ),
					'elements'   => array( 'link' => array( 'color' => array( 'text' => $this->color['accent'] ) ) ),
					'typography' => array( 'fontSize' => '16px', 'fontWeight' => '600' ),
				),
			)
		);
	}
}
