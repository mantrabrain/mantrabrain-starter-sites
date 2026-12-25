<?php
/**
 * The global styles: colours, fonts, corners, spaces and widths of all sections.
 *
 * In a block theme they can also become the global styles of the site itself, so that every block follows them.
 *
 * @package Blocklify
 */

namespace Blocklify\Design;

use Blocklify\Builder\Canvas;

defined( 'ABSPATH' ) || exit;

/**
 * Styles class.
 */
final class Styles {

	const OPTION = 'blocklify_ai_styles';
	const COLORS = array( 'primary', 'on-primary', 'ink', 'text', 'base', 'soft', 'line', 'dark' );

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'enqueue_block_assets', array( __CLASS__, 'enqueue' ) );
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

		return array(
			'theme'             => array( __( 'As in the theme', 'blocklify-ai' ), '', '' ),
			'inter'             => array( 'Inter', 'inter', '"BK Inter",' . $sans ),
			'dm-sans'           => array( 'DM Sans', 'dm-sans', '"BK DM Sans",' . $sans ),
			'plus-jakarta-sans' => array( 'Plus Jakarta Sans', 'plus-jakarta-sans', '"BK Plus Jakarta Sans",' . $sans ),
			'space-grotesk'     => array( 'Space Grotesk', 'space-grotesk', '"BK Space Grotesk",' . $sans ),
			'fraunces'          => array( 'Fraunces', 'fraunces', '"BK Fraunces",' . $serif ),
			'lora'              => array( 'Lora', 'lora', '"BK Lora",' . $serif ),
			'system'            => array( __( 'Font of the device', 'blocklify-ai' ), '', $sans ),
		);
	}

	/**
	 * Looks: whole sets of styles that go together.
	 *
	 * @return array[]
	 */
	public static function looks() {
		$look = static function ( $title, $colors, $heading, $body, $weight, $radius, $button ) {
			return array(
				'title'  => $title,
				'styles' => array(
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
			'blocklify_ai_looks',
			array(
				'clear'   => $look( __( 'Clear', 'blocklify-ai' ), array( '#1f5eff', '#ffffff', '#10131a', '#4a5160', '#ffffff', '#f4f6fa', '#dfe3ea', '#10131a' ), 'plus-jakarta-sans', 'inter', 700, 14, 10 ),
				'garden'  => $look( __( 'Garden', 'blocklify-ai' ), array( '#1d6b4a', '#ffffff', '#14241c', '#4b5a52', '#ffffff', '#eff5f0', '#d5e1d8', '#123126' ), 'fraunces', 'dm-sans', 600, 18, 999 ),
				'kitchen' => $look( __( 'Kitchen', 'blocklify-ai' ), array( '#b3381e', '#ffffff', '#2a1712', '#65514a', '#ffffff', '#faf1ea', '#ecdccf', '#2a1712' ), 'fraunces', 'inter', 600, 6, 6 ),
				'studio'  => $look( __( 'Studio', 'blocklify-ai' ), array( '#111111', '#ffffff', '#111111', '#555555', '#ffffff', '#f3f3f1', '#deded9', '#111111' ), 'space-grotesk', 'inter', 600, 0, 0 ),
				'coast'   => $look( __( 'Coast', 'blocklify-ai' ), array( '#0b6e88', '#ffffff', '#0c2530', '#48606a', '#ffffff', '#edf6f8', '#cfe2e7', '#0c2f3c' ), 'dm-sans', 'dm-sans', 700, 22, 999 ),
				'sunny'   => $look( __( 'Sunny', 'blocklify-ai' ), array( '#ffc531', '#1c1a12', '#1c1a12', '#57533f', '#ffffff', '#fff8e3', '#efe4bf', '#1c1a12' ), 'space-grotesk', 'dm-sans', 700, 16, 12 ),
				'plum'    => $look( __( 'Plum', 'blocklify-ai' ), array( '#7a2e5d', '#ffffff', '#27131f', '#614c58', '#ffffff', '#f9f0f5', '#ead7e1', '#2f1526' ), 'lora', 'inter', 600, 10, 8 ),
				'paper'   => $look( __( 'Paper', 'blocklify-ai' ), array( '#a3271c', '#ffffff', '#16130f', '#4d4843', '#ffffff', '#f7f4ee', '#ddd8ce', '#16130f' ), 'lora', 'inter', 700, 2, 4 ),
				'night'   => $look( __( 'Night', 'blocklify-ai' ), array( '#8ee06a', '#0d1410', '#f4f7f5', '#a9b5ae', '#0d1410', '#151f19', '#2a372f', '#060a08' ), 'space-grotesk', 'inter', 600, 12, 8 ),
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
			$color = isset( $input['colors'][ $role ] ) ? sanitize_hex_color( $input['colors'][ $role ] ) : '';
			if ( $color ) {
				$styles['colors'][ $role ] = $color;
			}
		}

		// A button text that nobody can read is never what was meant.
		if ( self::contrast( $styles['colors']['primary'], $styles['colors']['on-primary'] ) < 3 ) {
			$styles['colors']['on-primary'] = self::contrast( $styles['colors']['primary'], '#ffffff' ) >= self::contrast( $styles['colors']['primary'], '#111111' ) ? '#ffffff' : '#111111';
		}

		foreach ( array( 'font_heading', 'font_body' ) as $name ) {
			if ( isset( $input[ $name ], $fonts[ $input[ $name ] ] ) ) {
				$styles[ $name ] = $input[ $name ];
			}
		}

		$numbers = array(
			'heading_weight' => array( 400, 800 ),
			'radius'         => array( 0, 40 ),
			'button_radius'  => array( 0, 999 ),
			'width'          => array( 760, 1600 ),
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

		$styles['motion']     = ! empty( $input['motion'] );
		$styles['whole_site'] = ! empty( $input['whole_site'] );

		return $styles;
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
		$fonts = self::fonts();
		$css   = '';
		$vars  = '';

		foreach ( array_unique( array( $styles['font_heading'], $styles['font_body'] ) ) as $name ) {
			$font = $fonts[ $name ];
			if ( $font[1] ) {
				$css .= '@font-face{font-family:"BK ' . $font[0] . '";src:url("' . esc_url( plugins_url( 'assets/fonts/' . $font[1] . '.woff2', BLOCKLIFY_AI_FILE ) ) . '") format("woff2");font-weight:100 900;font-style:normal;font-display:swap}';
			}
		}

		foreach ( $styles['colors'] as $role => $color ) {
			$vars .= '--bk-' . $role . ':' . $color . ';';
		}

		$spaces = array(
			'compact' => 'clamp(40px,5.5vw,72px)',
			'normal'  => 'clamp(56px,8vw,104px)',
			'airy'    => 'clamp(72px,10vw,136px)',
		);
		$vars  .= '--bk-radius:' . $styles['radius'] . 'px;--bk-button-radius:' . $styles['button_radius'] . 'px;--bk-width:' . $styles['width'] . 'px;--bk-space:' . $spaces[ $styles['space'] ] . ';';
		foreach ( array( 'font_body' => '--bk-font', 'font_heading' => '--bk-font-heading' ) as $name => $var ) {
			$vars .= $fonts[ $styles[ $name ] ][2] ? $var . ':' . $fonts[ $styles[ $name ] ][2] . ';' : '';
		}
		$vars  .= '--bk-weight:' . $styles['heading_weight'] . ';';
		$css   .= ':root{' . $vars . '}';
		$css   .= self::sections_css();
		$css   .= $styles['motion'] ? self::motion_css() : '';
		$body   = $fonts[ $styles['font_body'] ][2];
		$head   = $fonts[ $styles['font_heading'] ][2];

		// Themes name fonts for single elements, some with very strong rules. In the sections the chosen fonts win.
		if ( $body ) {
			$css .= ".bk-section :is(p,li,a,summary,label,input,textarea){font-family:$body!important}";
			$css .= $styles['whole_site'] ? "body,body p,body li,body input,body textarea,body button{font-family:$body}" : '';
		}
		if ( $head ) {
			$css .= ".bk-section :is(h1,h2,h3,h4),.bk-section :is(h1,h2,h3,h4) a{font-family:$head!important}";
			$css .= $styles['whole_site'] ? "body :is(h1,h2,h3,h4),body :is(h1,h2,h3,h4) a{font-family:$head}" : '';
		}

		return $css;
	}

	/**
	 * Sections rise a little as they scroll into view. The browser does it alone, without a script; one that cannot shows
	 * them as they are. The first section never moves, because it has to be there at once.
	 *
	 * @return string
	 */
	private static function motion_css() {
		return '@media screen and (prefers-reduced-motion:no-preference){@supports (animation-timeline:view()){'
			. ':is(.bk-section~.bk-section,.bk-slot~.bk-slot .bk-section)>*{animation:bk-rise linear both;animation-timeline:view();animation-range:entry 0% entry min(260px,85%)}'
			. '@keyframes bk-rise{from{opacity:0;transform:translateY(36px)}}}}';
	}

	/**
	 * Small corrections of what themes do to plain elements.
	 *
	 * @return string
	 */
	public static function sections_css() {
		return '.bk-section .wp-block-image{margin:0}'
			. '.bk-section .wp-block-image:is(.alignwide,.has-custom-border) img[style*="aspect-ratio"]{width:100%}'
			. '.bk-section .wp-block-column>.wp-block-group:only-child{height:100%;box-sizing:border-box}'
			. '.bk-section .wp-block-column>.wp-block-group:only-child>.wp-block-buttons:last-child{margin-bottom:0}'
			. '.bk-section .wp-block-columns{margin-left:0;margin-right:0}'
			. '.bk-section .wp-block-column{padding-left:0;padding-right:0}'
			. '.bk-section .wp-block-cover p{padding:0}'
			. '.bk-section summary{cursor:pointer}'
			. \Blocklify\News\Stories::css();
	}

	/**
	 * Load the style sheet, on the site and in the editor. Without saved styles the sections carry all they need.
	 */
	public static function enqueue() {
		$styles = apply_filters( 'blocklify_ai_current_styles', is_array( get_option( self::OPTION ) ) ? self::get() : null );

		if ( ! $styles && ! is_admin() && ! Canvas::is_canvas() ) {
			return;
		}

		wp_register_style( 'blocklify-ai-styles', false, array(), BLOCKLIFY_AI_VERSION );
		wp_enqueue_style( 'blocklify-ai-styles' );
		wp_add_inline_style( 'blocklify-ai-styles', $styles ? self::css( $styles ) : self::sections_css() );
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
			'primary' => __( 'Main colour', 'blocklify-ai' ),
			'ink'     => __( 'Titles', 'blocklify-ai' ),
			'text'    => __( 'Text', 'blocklify-ai' ),
			'base'    => __( 'Background', 'blocklify-ai' ),
			'soft'    => __( 'Soft background', 'blocklify-ai' ),
			'dark'    => __( 'Dark background', 'blocklify-ai' ),
		);
		$list  = array();

		foreach ( $names as $role => $name ) {
			$list[] = array(
				'slug'  => 'bk-' . $role,
				'name'  => $name,
				'color' => $styles['colors'][ $role ],
			);
		}

		foreach ( isset( $data['settings']['color']['palette']['custom'] ) ? $data['settings']['color']['palette']['custom'] : array() as $color ) {
			if ( 0 !== strpos( isset( $color['slug'] ) ? $color['slug'] : '', 'bk-' ) ) {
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
