<?php
/**
 * The global styles: colours, fonts, corners, spaces and widths of all sections.
 *
 * In a block theme they can also become the global styles of the site itself, so that every block follows them.
 *
 * @package Mantrio
 */

namespace Mantrio\Design;

use Mantrio\Core\Text;
use Mantrio\Builder\Canvas;

defined( 'ABSPATH' ) || exit;

/**
 * Styles class.
 */
final class Styles {

	const OPTION = 'mantrio_styles';
	const COLORS = array( 'primary', 'on-primary', 'ink', 'text', 'base', 'soft', 'line', 'dark' );

	/**
	 * Tokens with a few values. The first one is the standard.
	 */
	const CHOICES = array(
		'title_case'   => array( 'normal', 'upper' ),
		'title_space'  => array( 'normal', 'tight', 'wide' ),
		'button_style' => array( 'solid', 'outline', 'underline' ),
		'button_size'  => array( 'normal', 'small', 'large' ),
		'card_style'   => array( 'line', 'shadow', 'flat' ),
		'link_style'   => array( 'line', 'plain', 'marker' ),
		'gap'          => array( 'normal', 'small', 'large' ),
	);

	/**
	 * Tokens that are only there when somebody, or the making of the website, has chosen them. Without a word about them
	 * everything looks as it did before they existed, which is what their first value means.
	 */
	const EXTRAS = array(
		'rhythm' => array( 'even', 'steps' ),
		'photos' => array( 'natural', 'warm', 'cool', 'mono' ),
	);

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_filter( 'render_block_core/group', array( __CLASS__, 'slider' ), 10, 2 );
		add_filter( 'render_block', array( __CLASS__, 'collect' ), 10, 2 );
		add_action( 'wp_footer', array( __CLASS__, 'late' ), 5 );
		add_action( 'enqueue_block_assets', array( __CLASS__, 'enqueue' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'only_used' ), 9 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'only_used' ), 11 );
	}

	/**
	 * Before WordPress 6.9, a theme that is not made of blocks gets the styles of all blocks on every page (at 10). Ours stay away
	 * where nothing needs them. A block that is drawn later, in a widget or a footer, still brings its own.
	 */
	public static function only_used() {
		static $before = array();

		if ( is_admin() || wp_should_load_separate_core_block_assets() || \Mantrio\Builder\Preview::is_on() ) {
			return;
		}

		$ours = array(
			'mantrio-form'                 => '/wp:mantrio\/form\b/',
			\Mantrio\Blocks\Extra::STYLE => '/wp:mantrio\/(?!form\b|list\b)/',
		);

		if ( doing_action( 'wp_enqueue_scripts' ) && ! did_action( 'enqueue_block_assets' ) ) {
			$before = array_filter( array_keys( $ours ), 'wp_style_is' );

			return;
		}

		$content = self::content();

		foreach ( $ours as $handle => $blocks ) {
			if ( ! in_array( $handle, $before, true ) && ! preg_match( $blocks, $content ) ) {
				wp_dequeue_style( $handle );
			}
		}
	}

	/**
	 * @return array
	 */
	public static function defaults() {
		return array(
			'colors'         => array(
				'primary'    => '#1f5eff',
				'on-primary' => '#ffffff',
				'ink'        => '#10131a',
				'text'       => '#4a5160',
				'base'       => '#ffffff',
				'soft'       => '#f4f6fa',
				'line'       => '#dfe3ea',
				'dark'       => '#10131a',
			),
			'font_heading'   => 'theme',
			'font_body'      => 'theme',
			'heading_weight' => 700,
			'radius'         => 14,
			'button_radius'  => 10,
			'space'          => 'normal',
			'width'          => 1160,
			'motion'         => false,
			'whole_site'     => false,
			'title_scale'    => 100,
			'title_line'     => 100,
			'title_case'     => 'normal',
			'title_space'    => 'normal',
			'text_scale'     => 100,
			'text_line'      => 1.65,
			'button_style'   => 'solid',
			'button_size'    => 'normal',
			'card_style'     => 'line',
			'link_style'     => 'line',
			'gap'            => 'normal',
		);
	}

	/**
	 * Fonts: name, file, stack. They come with the plugin; nothing is loaded from other servers.
	 *
	 * @return array[]
	 */
	public static function fonts() {
		$sans  = 'system-ui,-apple-system,"Segoe UI",Roboto,sans-serif';
		$serif = 'Georgia,"Times New Roman",serif';

		return FontFiles::fonts() + array(
			'theme'             => array( __( 'As in the theme', 'mantrabrain-starter-sites' ), '', '' ),
			'inter'             => array( 'Inter', 'inter', '"Mantrio Inter",' . $sans ),
			'dm-sans'           => array( 'DM Sans', 'dm-sans', '"Mantrio DM Sans",' . $sans ),
			'plus-jakarta-sans' => array( 'Plus Jakarta Sans', 'plus-jakarta-sans', '"Mantrio Plus Jakarta Sans",' . $sans ),
			'space-grotesk'     => array( 'Space Grotesk', 'space-grotesk', '"Mantrio Space Grotesk",' . $sans ),
			'fraunces'          => array( 'Fraunces', 'fraunces', '"Mantrio Fraunces",' . $serif ),
			'lora'              => array( 'Lora', 'lora', '"Mantrio Lora",' . $serif ),
			'system'            => array( __( 'Font of the device', 'mantrabrain-starter-sites' ), '', $sans ),
		);
	}

	/**
	 * Looks: whole sets of styles that go together.
	 *
	 * @return array[]
	 */
	public static function looks() {
		$look = static function ( $title, $colors, $heading, $body, $weight, $radius, $button, $more = array() ) {
			return array(
				'title'  => $title,
				'styles' => $more + array(
					'colors'         => array_combine( self::COLORS, $colors ),
					'font_heading'   => $heading,
					'font_body'      => $body,
					'heading_weight' => $weight,
					'radius'         => $radius,
					'button_radius'  => $button,
				),
			);
		};

		return (array) apply_filters(
			'mantrio_looks',
			array(
				'clear'   => $look( __( 'Clear', 'mantrabrain-starter-sites' ), array( '#1f5eff', '#ffffff', '#10131a', '#4a5160', '#ffffff', '#f4f6fa', '#dfe3ea', '#10131a' ), 'plus-jakarta-sans', 'inter', 700, 14, 10 ),
				'garden'  => $look( __( 'Garden', 'mantrabrain-starter-sites' ), array( '#1d6b4a', '#ffffff', '#14241c', '#4b5a52', '#ffffff', '#eff5f0', '#d5e1d8', '#123126' ), 'fraunces', 'dm-sans', 600, 18, 999 ),
				'kitchen' => $look( __( 'Kitchen', 'mantrabrain-starter-sites' ), array( '#b3381e', '#ffffff', '#2a1712', '#65514a', '#ffffff', '#faf1ea', '#ecdccf', '#2a1712' ), 'fraunces', 'inter', 600, 6, 6 ),
				'studio'  => $look( __( 'Studio', 'mantrabrain-starter-sites' ), array( '#111111', '#ffffff', '#111111', '#555555', '#ffffff', '#f3f3f1', '#deded9', '#111111' ), 'space-grotesk', 'inter', 600, 0, 0 ),
				'coast'   => $look( __( 'Coast', 'mantrabrain-starter-sites' ), array( '#0b6e88', '#ffffff', '#0c2530', '#48606a', '#ffffff', '#edf6f8', '#cfe2e7', '#0c2f3c' ), 'dm-sans', 'dm-sans', 700, 22, 999 ),
				'sunny'   => $look( __( 'Sunny', 'mantrabrain-starter-sites' ), array( '#ffc531', '#1c1a12', '#1c1a12', '#57533f', '#ffffff', '#fff8e3', '#efe4bf', '#1c1a12' ), 'space-grotesk', 'dm-sans', 700, 16, 12 ),
				'plum'    => $look( __( 'Plum', 'mantrabrain-starter-sites' ), array( '#7a2e5d', '#ffffff', '#27131f', '#614c58', '#ffffff', '#f9f0f5', '#ead7e1', '#2f1526' ), 'lora', 'inter', 600, 10, 8 ),
				'press'   => $look( __( 'Press', 'mantrabrain-starter-sites' ), array( '#a3271c', '#ffffff', '#16130f', '#4d4843', '#ffffff', '#f7f4ee', '#ddd8ce', '#16130f' ), 'lora', 'inter', 700, 2, 4 ),
				'night'   => $look( __( 'Night', 'mantrabrain-starter-sites' ), array( '#8ee06a', '#0d1410', '#f4f7f5', '#a9b5ae', '#0d1410', '#151f19', '#2a372f', '#060a08' ), 'space-grotesk', 'inter', 600, 12, 8 ),
				'paper'   => $look( __( 'Paper', 'mantrabrain-starter-sites' ), array( '#8a3b12', '#ffffff', '#1f1b16', '#574f45', '#fbf8f2', '#f3eee4', '#d9d0c0', '#26211b' ), 'lora', 'lora', 500, 0, 0, array( 'title_scale' => 112, 'text_scale' => 106, 'text_line' => 1.75, 'button_style' => 'underline', 'card_style' => 'flat' ) ),
				'poster'  => $look( __( 'Poster', 'mantrabrain-starter-sites' ), array( '#cf231b', '#ffffff', '#0a0a0a', '#3d3d3d', '#ffffff', '#f1f0ec', '#0a0a0a', '#0a0a0a' ), 'space-grotesk', 'space-grotesk', 700, 0, 0, array( 'title_scale' => 124, 'title_line' => 88, 'title_case' => 'upper', 'title_space' => 'tight', 'button_size' => 'large' ) ),
				'cloud'   => $look( __( 'Cloud', 'mantrabrain-starter-sites' ), array( '#5b45d6', '#ffffff', '#1d1838', '#565170', '#ffffff', '#f3f1fd', '#e2ddf7', '#1d1838' ), 'dm-sans', 'dm-sans', 600, 28, 999, array( 'card_style' => 'shadow', 'gap' => 'large', 'text_line' => 1.7 ) ),
			)
		);
	}

	/**
	 * Styles of the site.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION );

		return is_array( $saved ) ? self::clean( $saved ) : self::defaults();
	}

	/**
	 * Check styles.
	 *
	 * @param mixed $input
	 * @return array
	 */
	public static function clean( $input ) {
		$input  = is_array( $input ) ? $input : array();
		$styles = self::defaults();
		$fonts  = self::fonts();

		foreach ( self::COLORS as $role ) {
			$color = isset( $input['colors'][ $role ] ) && is_string( $input['colors'][ $role ] ) ? sanitize_hex_color( $input['colors'][ $role ] ) : '';
			if ( $color ) {
				$styles['colors'][ $role ] = $color;
			}
		}

		// A button text that nobody can read is never what was meant.
		if ( self::contrast( $styles['colors']['primary'], $styles['colors']['on-primary'] ) < 3 ) {
			$styles['colors']['on-primary'] = self::contrast( $styles['colors']['primary'], '#ffffff' ) >= self::contrast( $styles['colors']['primary'], '#111111' ) ? '#ffffff' : '#111111';
		}

		foreach ( array( 'font_heading', 'font_body' ) as $name ) {
			if ( isset( $input[ $name ] ) && is_string( $input[ $name ] ) && isset( $fonts[ $input[ $name ] ] ) ) {
				$styles[ $name ] = $input[ $name ];
			}
		}

		$numbers = array(
			'heading_weight' => array( 400, 800 ),
			'radius'         => array( 0, 40 ),
			'button_radius'  => array( 0, 999 ),
			'width'          => array( 760, 1600 ),
			'title_scale'    => array( 70, 160 ),
			'title_line'     => array( 75, 140 ),
			'text_scale'     => array( 85, 135 ),
		);
		foreach ( $numbers as $name => $range ) {
			if ( isset( $input[ $name ] ) && is_numeric( $input[ $name ] ) ) {
				$styles[ $name ] = (int) max( $range[0], min( $range[1], $input[ $name ] ) );
			}
		}
		$styles['heading_weight'] = (int) round( $styles['heading_weight'] / 100 ) * 100;

		if ( isset( $input['space'] ) && in_array( $input['space'], array( 'compact', 'normal', 'airy' ), true ) ) {
			$styles['space'] = $input['space'];
		}

		foreach ( self::CHOICES + self::EXTRAS as $name => $values ) {
			if ( isset( $input[ $name ] ) && in_array( $input[ $name ], $values, true ) ) {
				$styles[ $name ] = $input[ $name ];
			}
		}

		if ( isset( $input['text_line'] ) && is_numeric( $input['text_line'] ) ) {
			$styles['text_line'] = round( max( 1.2, min( 2.2, $input['text_line'] ) ), 2 );
		}

		// Colours beyond the roles, and rules of professionals. They are only there when somebody has made them.
		$palette = self::clean_palette( isset( $input['palette'] ) ? $input['palette'] : array() );
		$css     = isset( $input['css'] ) && is_string( $input['css'] ) ? self::clean_css( $input['css'] ) : '';
		if ( $palette ) {
			$styles['palette'] = $palette;
		}
		if ( '' !== $css ) {
			$styles['css'] = $css;
		}

		$boxes = self::clean_boxes( isset( $input['boxes'] ) ? $input['boxes'] : array() );
		if ( $boxes ) {
			$styles['boxes'] = $boxes;
		}

		$styles['motion']     = ! empty( $input['motion'] );
		$styles['whole_site'] = ! empty( $input['whole_site'] );

		return $styles;
	}

	/**
	 * @param mixed $input
	 * @return array[] id, name, color.
	 */
	private static function clean_palette( $input ) {
		$list = array();

		foreach ( is_array( $input ) ? $input : array() as $row ) {
			$id    = isset( $row['id'] ) && is_string( $row['id'] ) && preg_match( '/^c\d{1,2}$/', $row['id'] ) ? $row['id'] : '';
			$color = $id && isset( $row['color'] ) && is_string( $row['color'] ) ? sanitize_hex_color( $row['color'] ) : '';

			if ( $color && ! isset( $list[ $id ] ) && count( $list ) < 12 ) {
				$list[ $id ] = array( 'id' => $id, 'name' => mb_substr( Text::line( isset( $row['name'] ) && is_string( $row['name'] ) ? $row['name'] : '' ), 0, 40 ), 'color' => $color );
			}
		}

		return array_values( $list );
	}

	/**
	 * Looks of boxes with a name. A box that has one changes together with all others that have it.
	 *
	 * @param mixed $input
	 * @return array[] id, name, look.
	 */
	private static function clean_boxes( $input ) {
		$list = array();

		foreach ( is_array( $input ) ? $input : array() as $row ) {
			$id = isset( $row['id'] ) && is_string( $row['id'] ) && preg_match( '/^b\d{1,2}$/', $row['id'] ) ? $row['id'] : '';

			if ( $id && ! isset( $list[ $id ] ) && count( $list ) < 20 ) {
				$list[ $id ] = array(
					'id'   => $id,
					'name' => mb_substr( Text::line( isset( $row['name'] ) && is_string( $row['name'] ) ? $row['name'] : '' ), 0, 40 ),
					'look' => array_intersect_key( Part::clean( isset( $row['look'] ) ? $row['look'] : array() ), Part::NAMED ),
				);
			}
		}

		return array_values( $list );
	}

	/**
	 * CSS that cannot leave its style element: no "</" may stay, also not one that appears when another is taken away.
	 *
	 * @param string $css
	 * @return string
	 */
	public static function clean_css( $css ) {
		$css = str_replace( array( "\0", "\r" ), '', wp_check_invalid_utf8( $css ) );

		do {
			$before = $css;
			$css    = preg_replace( '/<(?=[\/!?])/', '', $css );
		} while ( $css !== $before );

		return trim( substr( $css, 0, 60000 ) );
	}

	/**
	 * Address of a font: one that comes with the plugin, or one somebody has uploaded.
	 *
	 * @param string $file
	 * @return string
	 */
	public static function font_url( $file ) {
		return false === strpos( $file, '/' ) ? plugins_url( 'assets/fonts/' . $file . '.woff2', MANTRIO_FILE ) : $file;
	}

	/**
	 * Contrast of two colours after WCAG.
	 *
	 * @param string $a
	 * @param string $b
	 * @return float
	 */
	public static function contrast( $a, $b ) {
		$light = static function ( $hex ) {
			$hex = ltrim( $hex, '#' );
			$hex = 3 === strlen( $hex ) ? $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2] : $hex;
			$sum = 0;
			foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $part ) {
				$c    = hexdec( substr( $hex, 2 * $i, 2 ) ) / 255;
				$sum += $part * ( $c <= 0.04045 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 ) );
			}
			return $sum;
		};

		$a = $light( $a );
		$b = $light( $b );

		return ( max( $a, $b ) + 0.05 ) / ( min( $a, $b ) + 0.05 );
	}

	/**
	 * Style sheet.
	 *
	 * @param array $styles
	 * @return string
	 */
	public static function css( $styles ) {
		if ( \Mantrio\Core\Settings::has_comma() ) {
			return \Mantrio\Core\Settings::with_points(
				static function () use ( $styles ) {
					return self::css( $styles );
				}
			);
		}

		$fonts = self::fonts();
		$css   = '';
		$vars  = '';

		foreach ( array_unique( array( $styles['font_heading'], $styles['font_body'] ) ) as $name ) {
			$font = $fonts[ $name ];
			if ( isset( $font[3] ) ) {
				$css .= FontFiles::css( $font );
			} elseif ( $font[1] ) {
				$css .= '@font-face{font-family:"Mantrio ' . $font[0] . '";src:url("' . esc_url( plugins_url( 'assets/fonts/' . $font[1] . '.woff2', MANTRIO_FILE ) ) . '") format("woff2");font-weight:100 900;font-style:normal;font-display:swap}';
			}
		}

		foreach ( $styles['colors'] as $role => $color ) {
			$vars .= '--mantrio-' . $role . ':' . $color . ';';
		}

		$spaces = array(
			'compact' => 'clamp(40px,5.5vw,72px)',
			'normal'  => 'clamp(56px,8vw,104px)',
			'airy'    => 'clamp(72px,10vw,136px)',
		);
		$vars  .= '--mantrio-radius:' . $styles['radius'] . 'px;--mantrio-button-radius:' . $styles['button_radius'] . 'px;--mantrio-width:' . $styles['width'] . 'px;--mantrio-space:' . $spaces[ $styles['space'] ] . ';' . Rhythm::vars( $styles );
		foreach ( array( 'font_body' => '--mantrio-font', 'font_heading' => '--mantrio-font-heading' ) as $name => $var ) {
			$vars .= $fonts[ $styles[ $name ] ][2] ? $var . ':' . $fonts[ $styles[ $name ] ][2] . ';' : '';
		}
		foreach ( isset( $styles['palette'] ) ? $styles['palette'] : array() as $own ) {
			$vars .= '--mantrio-' . $own['id'] . ':' . $own['color'] . ';';
		}
		$vars  .= '--mantrio-weight:' . $styles['heading_weight'] . ';';
		$css   .= ':root{' . $vars . '}';
		$css   .= self::sections_css();
		$css   .= $styles['motion'] ? self::motion_css() : '';
		$css   .= self::photos_css( isset( $styles['photos'] ) ? $styles['photos'] : '' );
		$body   = $fonts[ $styles['font_body'] ][2];
		$head   = $fonts[ $styles['font_heading'] ][2];

		// Themes name fonts for single elements, some with very strong rules. In the sections the chosen fonts win.
		if ( $body ) {
			$css .= ".mantrio-section :is(p,li,a,summary,label,input,textarea){font-family:$body!important}";
			// Thin letters and spaces between them were made for the font of the theme.
			$css .= '.mantrio-section{font-weight:400;letter-spacing:normal}';
			$css .= $styles['whole_site'] ? "body,body p,body li,body input,body textarea,body button{font-family:$body}" : '';
		}
		if ( $head ) {
			$css .= ".mantrio-section :is(h1,h2,h3,h4),.mantrio-section :is(h1,h2,h3,h4) a{font-family:$head!important}";
			$css .= $styles['whole_site'] ? "body :is(h1,h2,h3,h4),body :is(h1,h2,h3,h4) a{font-family:$head}" : '';
		}

		return $css . self::type_css( $styles ) . ( isset( $styles['css'] ) ? $styles['css'] : '' );
	}

	/**
	 * What the choices for titles, texts, buttons and links mean outside of the sections: posts, header and forms.
	 *
	 * @param array $styles
	 * @return string
	 */
	private static function type_css( $styles ) {
		$styles += self::defaults();
		$css     = '@media (forced-colors:active){.mantrio-section .wp-block-button__link{border:1px solid}}'
			// Some themes take the line away from buttons, or give one to every photo with round corners.
			. '.mantrio-section .wp-block-button__link.has-border-color{border-style:solid}.mantrio-section .has-custom-border img:where(:not([style*=border-width],[style*=border-top],[style*=border-bottom])){border-width:0}';

		if ( 100 !== $styles['title_scale'] ) {
			$f    = $styles['title_scale'] / 100;
			$css .= '.mantrio-own :is(.mantrio-page,.mantrio-content) :where(h1){font-size:calc(clamp(32px,4.6vw,52px)*' . $f . ')}.mantrio-own .mantrio-content :where(h2){font-size:calc(clamp(25px,3vw,34px)*' . $f . ')}';
		}
		if ( 'upper' === $styles['title_case'] ) {
			$css .= '.mantrio-own :where(h1,h2,h3),.mantrio-section .wp-block-post-title{text-transform:uppercase}';
		}
		if ( 'normal' !== $styles['title_space'] ) {
			$css .= '.mantrio-own :where(h1,h2){letter-spacing:' . ( 'tight' === $styles['title_space'] ? '-.045em' : '.05em' ) . '}';
		}
		if ( 100 !== $styles['text_scale'] || 1.65 !== (float) $styles['text_line'] ) {
			$css .= '.mantrio-content{font-size:' . round( 18 * $styles['text_scale'] / 100, 1 ) . 'px;line-height:' . $styles['text_line'] . '}';
		}

		if ( 'outline' === $styles['button_style'] ) {
			$css .= ':is(.mantrio-head,.mantrio-foot) .mantrio-bar .mantrio-button{background:none;color:var(--h);box-shadow:inset 0 0 0 2px var(--b)}';
		} elseif ( 'underline' === $styles['button_style'] ) {
			$css .= ':is(.mantrio-head,.mantrio-foot) .mantrio-bar .mantrio-button{background:none;color:var(--h);padding-inline:4px;text-decoration:underline;text-underline-offset:.35em}.mantrio-section .wp-block-button__link{text-underline-offset:.35em}';
		}

		if ( 'plain' === $styles['link_style'] ) {
			$css .= ':is(.mantrio-section,.mantrio-content) :is(p,li) a:not(:hover,:focus-visible){text-decoration:none}';
		} elseif ( 'marker' === $styles['link_style'] ) {
			$css .= ':is(.mantrio-section,.mantrio-content) :is(p,li) a{text-decoration:none;background:linear-gradient(color-mix(in srgb,currentColor 22%,transparent) 0 0) 0 92%/100% .38em no-repeat}:is(.mantrio-section,.mantrio-content) :is(p,li) a:hover{background-size:100% 100%}';
		}

		return $css;
	}

	/**
	 * One treatment for all photos, so that pictures of different places and cameras belong together. Only the browser does it:
	 * the files stay as they are. Logos, products and films keep their colours.
	 *
	 * @param string $look
	 * @return string Empty for photos as they are.
	 */
	private static function photos_css( $look ) {
		// Sepia, seen from the other side of the circle of colours, is a cool blue.
		$looks = array(
			'warm' => 'sepia(.24) saturate(1.12) hue-rotate(-8deg)',
			'cool' => 'hue-rotate(180deg) sepia(.34) hue-rotate(180deg) saturate(.95)',
			'mono' => 'grayscale(1) contrast(1.06)',
		);

		return isset( $looks[ $look ] )
			? ':is(.mantrio-section :is(.wp-block-image:not(.mantrio-logo *) img,.wp-block-cover__image-background,.wp-block-post-featured-image img,.wp-block-media-text__media img),.mantrio-content :is(.wp-block-image img,.wp-block-post-featured-image img),.mantrio-foot .mantrio-shot,.mantrio-promo img){filter:' . $looks[ $look ] . '}'
			: '';
	}

	/**
	 * Sections rise a little as they scroll into view. The browser does it alone, without a script; one that cannot shows
	 * them as they are. The first section never moves, because it has to be there at once.
	 *
	 * @return string
	 */
	private static function motion_css() {
		return '@media screen and (prefers-reduced-motion:no-preference){@supports (animation-timeline:view()){'
			. Classes::moving() . '{animation:mantrio-rise linear both;animation-timeline:view();animation-range:entry 0% entry min(260px,85%)}'
			. '@keyframes mantrio-rise{from{opacity:0;transform:translateY(36px)}}}}';
	}

	/**
	 * Small corrections of what themes do to plain elements.
	 *
	 * @return string
	 */
	public static function sections_css() {
		return '.mantrio-section .wp-block-image{margin:0}'
			. '.mantrio-section .wp-block-image:is(.alignwide,.has-custom-border):not(.is-resized) img[style*="aspect-ratio"]{width:100%}'
			. '.mantrio-section .wp-block-gallery.has-nested-images figure.wp-block-image{flex-grow:0}'
			. '.mantrio-section .wp-block-column>.wp-block-group:only-child{height:100%;box-sizing:border-box}'
			. '.mantrio-section .wp-block-column>.wp-block-group:only-child>.wp-block-buttons:last-child{margin-bottom:0}'
			. '.mantrio-section .wp-block-columns{margin-left:0;margin-right:0}'
			. '.mantrio-section .wp-block-column{padding-left:0;padding-right:0}'
			. '.mantrio-section .wp-block-cover p{padding:0}'
			. '.mantrio-section summary{cursor:pointer}'
			. \Mantrio\News\Stories::css()
			. self::rtl_css();
	}

	/**
	 * Where text runs from right to left. Blocks write "left" into the page, and WordPress puts a narrow box at that side with
	 * margins that do not turn around, so its heading would stand near the middle. Native blocks keep what they have saved;
	 * only these rules turn it. A page from left to right is not touched by any of them.
	 *
	 * @return string
	 */
	private static function rtl_css() {
		$all = ':where(:not(.alignleft):not(.alignright):not(.alignfull))';

		// In themes without a theme.json the box has one more element around its content.
		return "[dir=rtl] .mantrio-section :is(.is-layout-constrained.is-content-justification-left,.is-content-justification-left>[class*=__inner-container].is-layout-constrained)>$all{margin-left:auto!important;margin-right:0!important}"
			// The words of a part that was put to the right stand there already; its buttons and signs go with them.
			. '[dir=rtl] .mantrio-section :is(.wp-block-buttons,.wp-block-social-links).is-content-justification-right{justify-content:right}'
			. '[dir=rtl] .mantrio-section :is(ul,ol)[style*=padding-left]{padding-left:0!important;padding-right:20px!important}'
			. '[dir=rtl] .mantrio-section .wp-block-column[style*="padding-left:clamp("]{padding-left:0!important;padding-right:clamp(0px,6vw - 48px,48px)!important}'
			. '[dir=rtl] .mantrio-section .wp-block-column[style*="padding-right:clamp("]{padding-right:0!important;padding-left:clamp(0px,6vw - 48px,48px)!important}'
			// Numbers and addresses are written from left to right in every language.
			. '[dir=rtl] .mantrio-section a[href^="tel:"]{display:inline-block;direction:ltr}'
			. '[dir=rtl] .mantrio-form input:is([type=tel],[type=email],[type=url],[type=number]){direction:ltr;text-align:right}';
	}

	/**
	 * Logos, sliders, the line of a history and tables. The arrows of a slider are made by the browser, where it can; in
	 * others people swipe, scroll or use the keys. Only pages with such a section load it.
	 *
	 * @return string
	 */
	private static function trust_css() {
		// A picture does not know the colours of the page.
		$now = apply_filters( 'mantrio_current_styles', is_array( \Mantrio\Core\Settings::loaded( self::OPTION ) ) ? self::get() : null );
		$ink = isset( $now['colors']['ink'] ) ? $now['colors']['ink'] : '#10131a';

		// The arrow in this colour, and the same rule for a slider that begins at the right.
		$arrow = static function ( $path ) use ( $ink ) {
			return 'url("data:image/svg+xml,' . rawurlencode( '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="' . $ink . '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="' . $path . '"/></svg>' ) . '")';
		};
		$left  = $arrow( 'M19 12H5m7 7-7-7 7-7' );
		$right = $arrow( 'M5 12h14m-7-7 7 7-7 7' );
		$back  = esc_attr( _x( 'Back', 'slider', 'mantrabrain-starter-sites' ) );
		$next  = esc_attr( _x( 'Further', 'slider', 'mantrabrain-starter-sites' ) );

		return '.mantrio-section .mantrio-logo{display:flex;align-items:center;justify-content:center;min-height:48px;margin:0;text-align:center}'
			. '.mantrio-section .mantrio-logo img{width:auto;height:auto;max-width:170px;max-height:56px;object-fit:contain}'
			. '.mantrio-section .mantrio-logo-rows.wp-block-group{gap:20px}.mantrio-section .mantrio-logo-rows>*{margin:0}@media (max-width:781px){.mantrio-section .mantrio-logo-rows.wp-block-group{gap:12px;grid-template-columns:1fr 1fr}.mantrio-section .mantrio-logo-rows>.wp-block-group{padding:18px 10px!important}}.mantrio-section .mantrio-logos.wp-block-group{gap:18px clamp(28px,5vw,64px)}.mantrio-section .mantrio-logos .mantrio-logo{opacity:.82}'
			. '.mantrio-section .mantrio-slide.wp-block-group{display:grid;gap:24px;grid-auto-flow:column;grid-template-columns:none;grid-auto-columns:min(86%,370px);overflow-x:auto;overscroll-behavior-x:contain;scroll-snap-type:x mandatory;padding:4px 4px 22px;margin-inline:-4px;scrollbar-width:thin;scrollbar-color:color-mix(in srgb,currentColor 35%,transparent) transparent}'
			. '.mantrio-section .mantrio-slide.is-wide.wp-block-group{grid-auto-columns:min(88%,560px)}'
			. '.mantrio-section .mantrio-slide.is-one.wp-block-group{grid-auto-columns:100%}'
			. '.mantrio-section .mantrio-slide>*{scroll-snap-align:start;scroll-margin-inline:4px;margin:0}'
			. '.mantrio-section .mantrio-slide>*>:is(.wp-block-group,.wp-block-cover):only-child{height:100%;box-sizing:border-box}'
			. '@media (prefers-reduced-motion:no-preference){.mantrio-section .mantrio-slide{scroll-behavior:smooth}}'
			. '.mantrio-section .mantrio-slide:focus-visible{outline:2px solid var(--mantrio-primary,#1f5eff);outline-offset:3px}'
			// Without arrows the next one looks in at the edge.
			. '@supports not selector(::scroll-button(right)){.mantrio-section .mantrio-slide.wp-block-group{grid-auto-columns:min(86%,335px)}.mantrio-section .mantrio-slide.is-wide.wp-block-group{grid-auto-columns:min(86%,500px)}.mantrio-section .mantrio-slide.is-one.wp-block-group{grid-auto-columns:94%}}'
			. '@supports (anchor-name:--a) and selector(::scroll-button(right)){.mantrio-section .mantrio-slide{anchor-name:--mantrio-slide;anchor-scope:--mantrio-slide}'
			. '.mantrio-section .mantrio-slide::scroll-button(*){position:absolute;position-anchor:--mantrio-slide;top:calc(anchor(center) - 11px);translate:0 -50%;z-index:2;width:46px;height:46px;border:0;border-radius:50%;background:var(--mantrio-base,#fff);color:var(--mantrio-ink,#10131a);box-shadow:0 0 0 1px #1018281f,0 8px 24px -8px #10182847;font:400 20px/1 system-ui,sans-serif;cursor:pointer}'
			. ".mantrio-section .mantrio-slide::scroll-button(inline-start){content:$left/\"$back\";left:calc(anchor(left) - 12px)}"
			. ".mantrio-section .mantrio-slide::scroll-button(inline-end){content:$right/\"$next\";right:calc(anchor(right) - 12px)}"
			. "[dir=rtl] .mantrio-section .mantrio-slide::scroll-button(inline-start){content:$right/\"$back\";left:auto;right:calc(anchor(right) - 12px)}"
			. "[dir=rtl] .mantrio-section .mantrio-slide::scroll-button(inline-end){content:$left/\"$next\";right:auto;left:calc(anchor(left) - 12px)}"
			. '.mantrio-section .mantrio-slide::scroll-button(*):disabled{opacity:0;pointer-events:none}'
			. '.mantrio-section .mantrio-slide::scroll-button(*):focus-visible{outline:2px solid var(--mantrio-primary,#1f5eff);outline-offset:3px}}'
			. '.mantrio-section .mantrio-time{position:relative}.mantrio-section .mantrio-time::before{content:"";position:absolute;left:-8px;top:5px;width:14px;height:14px;box-sizing:border-box;border-radius:50%;background:var(--mantrio-primary,#1f5eff);border:3px solid var(--mantrio-base,#fff)}'
			. '[dir=rtl] .mantrio-section .mantrio-time{padding-left:0!important;padding-right:30px!important;border-left:0!important;border-right:2px solid color-mix(in srgb,currentColor 20%,transparent)}[dir=rtl] .mantrio-section .mantrio-time::before{left:auto;right:-8px}'
			. '.mantrio-section .mantrio-compare{overflow-x:auto;margin:0}.mantrio-section .mantrio-compare table{width:100%;border-collapse:collapse}'
			. '.mantrio-section .mantrio-compare :is(th,td){padding:16px 14px;border:0;border-bottom:1px solid color-mix(in srgb,currentColor 18%,transparent);text-align:center;overflow-wrap:anywhere}'
			. '.mantrio-section .mantrio-compare thead{border:0}.mantrio-section .mantrio-compare th{font-size:19px;font-weight:600}.mantrio-section .mantrio-compare td:first-child{text-align:start;font-weight:500}'
			. '@media (max-width:600px){.mantrio-section .mantrio-compare table{font-size:15px}.mantrio-section .mantrio-compare th{font-size:16px}.mantrio-section .mantrio-compare :is(th,td){padding:13px 6px}.mantrio-section .mantrio-compare :is(th,td):first-child{width:34%}}';
	}

	/**
	 * A slider can be reached and moved with the keys in every browser.
	 *
	 * @param string $html
	 * @param array  $block
	 * @return string
	 */
	public static function slider( $html, $block ) {
		if ( ! isset( $block['attrs']['className'] ) || ! preg_match( '/\bmantrio-slide\b/', (string) $block['attrs']['className'] ) ) {
			return $html;
		}

		$tags = new \WP_HTML_Tag_Processor( $html );

		if ( $tags->next_tag( array( 'class_name' => 'mantrio-slide' ) ) ) {
			$tags->set_attribute( 'tabindex', '0' );
			$tags->set_attribute( 'role', 'group' );
			$tags->set_attribute( 'aria-label', __( 'Slider: move with the arrow keys', 'mantrabrain-starter-sites' ) );
		}

		return $tags->get_updated_html();
	}

	/**
	 * Load the style sheet, on the site and in the editor. Without saved styles the sections carry all they need.
	 */
	public static function enqueue() {
		$styles = apply_filters( 'mantrio_current_styles', is_array( \Mantrio\Core\Settings::loaded( self::OPTION ) ) ? self::get() : null );

		$content = self::content();

		// Blocks of Mantrio on a site that has no design of Mantrio only bring what they need themselves.
		if ( ! $styles && ! is_admin() && ! Canvas::is_canvas() ) {
			$css = Classes::css( $content ) . ( preg_match( '/mantrio-slide\b/', $content ) ? self::trust_css() : '' );

			if ( $css ) {
				wp_register_style( 'mantrio-styles', false, array(), MANTRIO_VERSION );
				wp_enqueue_style( 'mantrio-styles' );
				wp_add_inline_style( 'mantrio-styles', $css );
			}
			self::is_given( $content );

			return;
		}

		wp_register_style( 'mantrio-styles', false, array(), MANTRIO_VERSION );
		wp_enqueue_style( 'mantrio-styles' );
		wp_add_inline_style( 'mantrio-styles', ( $styles ? self::css( $styles ) : self::sections_css() ) . Classes::css( $content ) . ( is_admin() || \Mantrio\Builder\Preview::is_on() || preg_match( '/mantrio-(?:slide|logo|time|compare)\b/', $content ) ? self::trust_css() : '' ) );
		self::is_given( $content );
	}

	/**
	 * Classes of Mantrio in the blocks drawn so far, and those whose rules are already on their way.
	 *
	 * @var bool[]
	 */
	private static $seen  = array();
	private static $given = array();

	/**
	 * Blocks also stand in patterns, widgets, templates and parts of them, and not only in the text of a page.
	 *
	 * @param string $html
	 * @param array  $block
	 * @return string
	 */
	public static function collect( $html, $block ) {
		$class = isset( $block['attrs']['className'] ) ? $block['attrs']['className'] : '';

		if ( is_string( $class ) && false !== strpos( $class, 'mantrio-' ) ) {
			foreach ( preg_split( '/\s+/', $class ) as $one ) {
				if ( 0 === strpos( $one, 'mantrio-' ) ) {
					self::$seen[ $one ] = true;
				}
			}
		}

		return $html;
	}

	/**
	 * The rules of these classes are on the page.
	 *
	 * @param string $html
	 */
	public static function is_given( $html ) {
		if ( preg_match_all( '/\bmantrio-[a-z0-9-]+/', $html, $m ) ) {
			self::$given += array_fill_keys( $m[0], true );
		}
	}

	/**
	 * Rules for blocks that were not known when the head of the page was written.
	 */
	public static function late() {
		$new = implode( ' ', array_keys( array_diff_key( self::$seen, self::$given ) ) );

		if ( '' === $new ) {
			return;
		}

		$css = Classes::css( $new ) . ( preg_match( '/\bmantrio-(?:slide|logo|time|compare)(?![\w-])/', $new ) ? self::trust_css() : '' );
		self::is_given( $new );

		if ( $css ) {
			echo '<style>' . $css . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- Our own rules; the names in them are letters, digits and hyphens.
		}
	}

	/**
	 * What this request shows or edits, to see which classes are in it.
	 *
	 * @return string
	 */
	private static function content() {
		$posts = is_admin() ? array( get_post() ) : ( isset( $GLOBALS['wp_query'] ) ? (array) $GLOBALS['wp_query']->posts : array() );
		$html  = '';

		foreach ( $posts as $post ) {
			$html .= $post instanceof \WP_Post ? self::with_patterns( $post->post_content ) : '';
		}
		if ( false !== strpos( $html, '"blockVisibility"' ) && has_filter( 'render_block', array( When::class, 'on_screens' ) ) ) {
			$html .= ' mantrio-gone-mobile mantrio-gone-tablet mantrio-gone-desktop';
		}

		if ( ! is_admin() ) {
			$widgets = \Mantrio\Core\Settings::loaded( 'widget_block' );

			foreach ( is_array( $widgets ) ? $widgets : array() as $widget ) {
				if ( is_array( $widget ) && isset( $widget['content'] ) && is_string( $widget['content'] ) && preg_match( '/mantrio-|wp:block /', $widget['content'] ) ) {
					$html .= self::with_patterns( $widget['content'] );
				}
			}

			// Themes made of blocks draw the page before its head.
			$html .= ' ' . implode( ' ', array_keys( array_diff_key( self::$seen, self::$given ) ) );
		}

		return $html;
	}

	/**
	 * A text with the synced patterns that stand in it.
	 *
	 * @param string $html
	 * @param int    $depth
	 * @return string
	 */
	private static function with_patterns( $html, $depth = 0 ) {
		if ( $depth < 3 && false !== strpos( $html, 'wp:block ' ) && preg_match_all( '/<!-- wp:block \{[^>]*"ref":(\d+)/', $html, $m ) ) {
			foreach ( array_slice( array_unique( $m[1] ), 0, 30 ) as $id ) {
				$pattern = get_post( (int) $id );
				$html   .= $pattern && 'wp_block' === $pattern->post_type ? self::with_patterns( $pattern->post_content, $depth + 1 ) : '';
			}
		}

		return $html;
	}

	/**
	 * Write the styles into the global styles of a block theme, as if they were set in the site editor.
	 *
	 * @param array $styles
	 */
	public static function to_site_editor( $styles ) {
		$id = self::native_id();

		if ( ! $id ) {
			return;
		}

		$data  = json_decode( (string) get_post_field( 'post_content', $id ), true );
		$data  = is_array( $data ) ? $data : array();
		$names = array(
			'primary' => __( 'Main colour', 'mantrabrain-starter-sites' ),
			'ink'     => __( 'Titles', 'mantrabrain-starter-sites' ),
			'text'    => __( 'Text', 'mantrabrain-starter-sites' ),
			'base'    => __( 'Background', 'mantrabrain-starter-sites' ),
			'soft'    => __( 'Soft background', 'mantrabrain-starter-sites' ),
			'dark'    => __( 'Dark background', 'mantrabrain-starter-sites' ),
		);
		$list  = array();

		foreach ( $names as $role => $name ) {
			$list[] = array(
				'slug'  => 'mantrio-' . $role,
				'name'  => $name,
				'color' => $styles['colors'][ $role ],
			);
		}

		foreach ( isset( $data['settings']['color']['palette']['custom'] ) ? $data['settings']['color']['palette']['custom'] : array() as $color ) {
			if ( 0 !== strpos( isset( $color['slug'] ) ? $color['slug'] : '', 'mantrio-' ) ) {
				$list[] = $color;
			}
		}

		$c     = $styles['colors'];
		$fonts = self::fonts();

		$data['settings']['color']['palette']['custom'] = $list;

		$new = array(
			'color'    => array( 'background' => $c['base'], 'text' => $c['text'] ),
			'elements' => array(
				'heading' => array( 'color' => array( 'text' => $c['ink'] ) ),
				'link'    => array( 'color' => array( 'text' => $c['primary'] ) ),
				'button'  => array(
					'color'  => array( 'background' => $c['primary'], 'text' => $c['on-primary'] ),
					'border' => array( 'radius' => $styles['button_radius'] . 'px' ),
				),
			),
		);

		// The width of the design, so that shop and articles stand in line with header and footer.
		$data['settings']['layout']['wideSize'] = $styles['width'] . 'px';

		// The fonts of the website that was launched before. A font somebody chose in the site editor stays.
		$is_ours = static function ( $font ) use ( $fonts ) {
			return is_string( $font ) && in_array( $font, array_filter( array_column( $fonts, 2 ) ), true );
		};

		if ( isset( $data['styles']['typography']['fontFamily'] ) && $is_ours( $data['styles']['typography']['fontFamily'] ) ) {
			unset( $data['styles']['typography']['fontFamily'] );
		}
		if ( isset( $data['styles']['elements']['heading']['typography']['fontFamily'] ) && $is_ours( $data['styles']['elements']['heading']['typography']['fontFamily'] ) ) {
			unset( $data['styles']['elements']['heading']['typography']['fontFamily'] );
		}

		if ( $fonts[ $styles['font_body'] ][2] ) {
			$new['typography']['fontFamily'] = $fonts[ $styles['font_body'] ][2];
		}
		if ( $fonts[ $styles['font_heading'] ][2] ) {
			$new['elements']['heading']['typography']['fontFamily'] = $fonts[ $styles['font_heading'] ][2];
		}

		$data['styles']                      = array_replace_recursive( isset( $data['styles'] ) ? $data['styles'] : array(), $new );
		$data['version']                     = isset( $data['version'] ) ? $data['version'] : \WP_Theme_JSON::LATEST_SCHEMA;
		$data['isGlobalStylesUserThemeJSON'] = true;

		self::write_native( $id, wp_json_encode( $data ) );
	}

	/**
	 * Post with the global styles of a block theme.
	 *
	 * @return int
	 */
	public static function native_id() {
		return wp_is_block_theme() && class_exists( 'WP_Theme_JSON_Resolver' ) ? (int) \WP_Theme_JSON_Resolver::get_user_global_styles_post_id() : 0;
	}

	/**
	 * @param int    $id
	 * @param string $json
	 */
	public static function write_native( $id, $json ) {
		wp_update_post(
			array(
				'ID'           => $id,
				'post_content' => wp_slash( $json ),
			)
		);
		wp_clean_theme_json_cache();
	}
}
