<?php
/**
 * Lets a page use the whole width between the header and the footer of the theme.
 *
 * Without the plugin WordPress falls back to the page template of the theme; the content stays as it is.
 *
 * @package Mantrio
 */

namespace Mantrio\Builder;

use Mantrio\Core\Bidi;
use Mantrio\Core\Settings;
use Mantrio\Themes\Registry;

defined( 'ABSPATH' ) || exit;

/**
 * Canvas class.
 */
final class Canvas {

	const TEMPLATE        = 'mantrio-canvas';
	const SEO_TITLE       = '_mantrio_seo_title';
	const SEO_DESCRIPTION = '_mantrio_seo_description';
	const SEO_HIDE        = '_mantrio_seo_hide';
	const SEO_IMAGE       = '_mantrio_seo_image';

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_filter( 'theme_page_templates', array( __CLASS__, 'add_template' ) );
		add_filter( 'template_include', array( __CLASS__, 'template' ), 90 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 );
		add_filter( 'the_content', array( __CLASS__, 'in_order' ), 999 );
		add_filter( 'pre_get_document_title', array( __CLASS__, 'title' ), 5 );
		add_action( 'wp_head', array( Meta::class, 'head' ), 1 );
		Meta::hooks();

		// OceanWP writes the title of the page above it once more.
		add_filter(
			'ocean_display_page_header',
			static function ( $is_shown ) {
				return $is_shown && ! self::is_canvas();
			}
		);
		add_filter( 'render_block_core/post-content', array( __CLASS__, 'in_a_list' ), 10, 3 );
	}

	/**
	 * Hours, phone numbers and the like keep their order next to Arabic and Hebrew.
	 *
	 * @param string $html
	 * @return string
	 */
	public static function in_order( $html ) {
		return ! is_feed() && self::is_canvas() ? Bidi::fix( $html ) : $html;
	}

	/**
	 * Some block themes print whole posts in the results of a search. A whole page of sections, with its forms, is a short
	 * text there.
	 *
	 * @param string    $html
	 * @param array     $block
	 * @param \WP_Block $instance
	 * @return string
	 */
	public static function in_a_list( $html, $block, $instance ) {
		$id = isset( $instance->context['postId'] ) ? (int) $instance->context['postId'] : 0;

		if ( ! $id || ! is_search() || self::TEMPLATE !== get_page_template_slug( $id ) ) {
			return $html;
		}

		return '<div class="wp-block-post-excerpt"><p class="wp-block-post-excerpt__excerpt">' . esc_html( wp_strip_all_tags( get_the_excerpt( $id ) ) ) . '</p></div>';
	}

	/**
	 * Block themes take it as a template that can be edited like any other.
	 */
	public static function register() {
		if ( ! function_exists( 'register_block_template' ) || ! wp_is_block_theme() ) {
			return;
		}

		// WordPress lists templates of plugins by name, and then looks for the first one under number 0.
		add_filter( 'get_block_templates', 'array_values' );

		register_block_template(
			'mantrio//' . self::TEMPLATE,
			array(
				'title'       => __( 'Mantrio: whole width', 'mantrabrain-starter-sites' ),
				'description' => __( 'Header, the page without its title, footer.', 'mantrabrain-starter-sites' ),
				'post_types'  => array( 'page' ),
				'content'     => '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' . "\n"
					. '<!-- wp:group {"tagName":"main","style":{"spacing":{"margin":{"top":"0","bottom":"0"}}},"layout":{"type":"default"}} --><main class="wp-block-group" style="margin-top:0;margin-bottom:0"><!-- wp:post-content {"align":"full","layout":{"type":"constrained"}} /--></main><!-- /wp:group -->' . "\n"
					. '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->',
			)
		);
	}

	/**
	 * @param string[] $templates
	 * @return string[]
	 */
	public static function add_template( $templates ) {
		if ( ! wp_is_block_theme() || ! function_exists( 'register_block_template' ) ) {
			$templates[ self::TEMPLATE ] = __( 'Mantrio: whole width', 'mantrabrain-starter-sites' );
		}

		return $templates;
	}

	/**
	 * Give a new page the template.
	 *
	 * @param int $post_id
	 */
	public static function apply( $post_id ) {
		if ( Settings::get( 'canvas_default' ) ) {
			update_post_meta( $post_id, '_wp_page_template', self::TEMPLATE );
		}
	}

	/**
	 * @return bool
	 */
	public static function is_canvas() {
		return ( is_page() && self::TEMPLATE === get_page_template_slug( get_queried_object_id() ) ) || ( Preview::is_on() && ! Preview::view() );
	}

	/**
	 * @param string $template
	 * @return string
	 */
	public static function template( $template ) {
		if ( ! self::is_canvas() || Frame::is_own() ) {
			return $template;
		}

		// A registered template of a block theme does its own work.
		if ( ! Preview::is_on() && wp_is_block_theme() && function_exists( 'register_block_template' ) ) {
			return $template;
		}

		self::no_theme_title();

		return MANTRIO_DIR . 'templates/canvas.php';
	}

	/**
	 * A theme may print the title of the page in its header, where a template cannot leave it out.
	 */
	private static function no_theme_title() {
		global $wp_filter;

		$theme = Registry::current();

		foreach ( isset( $theme['title_actions'] ) ? (array) $theme['title_actions'] : array() as $hook => $name ) {
			if ( empty( $wp_filter[ $hook ] ) ) {
				continue;
			}

			foreach ( $wp_filter[ $hook ]->callbacks as $priority => $list ) {
				foreach ( $list as $item ) {
					$function = is_array( $item['function'] ) ? $item['function'][1] : $item['function'];

					if ( $function === $name ) {
						remove_action( $hook, $item['function'], $priority );
					}
				}
			}
		}
	}

	/**
	 * @param string[] $classes
	 * @return string[]
	 */
	public static function body_class( $classes ) {
		if ( self::is_canvas() ) {
			$classes[] = 'mantrio-canvas-page';
		}

		return $classes;
	}

	/**
	 * The few rules the page needs.
	 */
	public static function enqueue() {
		if ( ! self::is_canvas() || Frame::is_own() ) {
			return;
		}

		wp_register_style( 'mantrio-canvas', false, array(), MANTRIO_VERSION );
		wp_enqueue_style( 'mantrio-canvas' );
		wp_add_inline_style( 'mantrio-canvas', self::css() );
	}

	/**
	 * Themes put the content in a box; the canvas steps out of it, whatever the box looks like.
	 *
	 * @return string
	 */
	private static function css() {
		$theme = Registry::current();
		$title = isset( $theme['title_selector'] ) ? preg_replace( '/[^\w .#>-]/', '', $theme['title_selector'] ) : '';

		return ( $title ? '.mantrio-canvas-page ' . $title . '{display:none}' : '' )
			. '.mantrio-canvas-page{overflow-x:clip}'
			. '.mantrio-canvas{box-sizing:border-box;clear:both;float:none;flex:none;width:100vw;max-width:none;margin:0 calc(50% - 50vw);padding:0}'
			. '.mantrio-canvas-page .mantrio-section{margin-top:0;margin-bottom:0;box-sizing:border-box}'
			. '.mantrio-canvas-page :has(.mantrio-canvas):not(body):not(#page):not(.site):not(.wp-site-blocks){padding-top:0!important;padding-bottom:0!important;margin-top:0!important;margin-bottom:0!important}';
	}

	/**
	 * @param string $title
	 * @return string
	 */
	public static function title( $title ) {
		$own = is_page() && ! Preview::is_on() ? get_post_meta( get_queried_object_id(), self::SEO_TITLE, true ) : '';

		return $own ? esc_html( $own ) : $title;
	}
}
