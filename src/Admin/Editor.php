<?php
/**
 * Blocklify inside the block editor: a panel with sections and AI help. Also the way back from a page to the studio.
 *
 * @package Blocklify
 */

namespace Blocklify\Admin;

use Blocklify\Builder\Sites;
use Blocklify\Core\Access;
use Blocklify\Core\Settings;
use Blocklify\Patterns\Library;

defined( 'ABSPATH' ) || exit;

/**
 * Editor class.
 */
final class Editor {

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'enqueue' ) );
		add_action( 'admin_bar_menu', array( __CLASS__, 'admin_bar' ), 81 );
		add_filter( 'page_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
	}

	/**
	 * Address of a page in the studio, if it was launched from there.
	 *
	 * @param int $post_id
	 * @return string
	 */
	public static function studio_url( $post_id ) {
		if ( ! $post_id || ! Access::build() || ! current_user_can( 'edit_post', $post_id ) ) {
			return '';
		}

		foreach ( Sites::all() as $id => $entry ) {
			if ( empty( $entry['posts'] ) || ! in_array( (int) $post_id, array_map( 'intval', $entry['posts'] ), true ) ) {
				continue;
			}

			$page = array_search( (int) $post_id, array_map( 'intval', $entry['posts'] ), true );

			return blocklify_ai_url( 'studio/' . $id . '/' . $page );
		}

		return '';
	}

	/**
	 * Next to "Edit Page", on the page itself.
	 *
	 * @param \WP_Admin_Bar $bar
	 */
	public static function admin_bar( $bar ) {
		$url = ! is_admin() && is_page() ? self::studio_url( get_queried_object_id() ) : '';

		if ( $url ) {
			$bar->add_node(
				array(
					'id'    => 'blocklify-ai',
					'title' => __( 'Edit in Studio', 'mantrabrain-starter-sites' ),
					'href'  => $url,
				)
			);
		}
	}

	/**
	 * In the list of pages.
	 *
	 * @param string[] $actions
	 * @param \WP_Post $post
	 * @return string[]
	 */
	public static function row_actions( $actions, $post ) {
		$url = 'trash' === $post->post_status ? '' : self::studio_url( $post->ID );

		if ( $url ) {
			$actions['blocklify_ai'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Edit in Studio', 'mantrabrain-starter-sites' ) . '</a>';
		}

		return $actions;
	}

	/**
	 * The panel. Only in the editor of posts and pages.
	 */
	public static function enqueue() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || 'post' !== $screen->base || ! Settings::get( 'ai_editor' ) || ! Access::build() ) {
			return;
		}

		$needs = array( 'wp-element', 'wp-i18n', 'wp-api-fetch', 'wp-plugins', 'wp-components', 'wp-data', 'wp-blocks', 'wp-block-editor', 'wp-editor' );

		// The sidebar moved from one package to the other in WordPress 6.6.
		if ( version_compare( get_bloginfo( 'version' ), '6.6', '<' ) ) {
			$needs[] = 'wp-edit-post';
		}

		wp_enqueue_script( 'blocklify-ai-editor', plugins_url( 'assets/editor.js', BLOCKLIFY_AI_FILE ), $needs, App::version( 'assets/editor.js' ), true );
		wp_set_script_translations( 'blocklify-ai-editor', 'mantrabrain-starter-sites', BLOCKLIFY_AI_DIR . 'languages' );
		wp_enqueue_style( 'blocklify-ai-editor', plugins_url( 'assets/editor.css', BLOCKLIFY_AI_FILE ), array( 'wp-components' ), App::version( 'assets/editor.css' ) );

		$categories = array();
		foreach ( Library::categories() as $slug => $category ) {
			$categories[] = array( 'slug' => $slug, 'title' => $category[0], 'text' => $category[1] );
		}

		$sections = array();
		foreach ( Library::for_screen() as $section ) {
			// The editor itself is a free layout.
			if ( $section['presets'] ) {
				continue;
			}
			unset( $section['fields'], $section['example'], $section['presets'] );
			$sections[] = $section;
		}

		$ai              = App::ai();
		$ai['providers'] = array();
		$data            = array(
			'can'        => array( 'ai' => Access::ai(), 'manage' => Access::manage() ),
			'ai'         => $ai,
			'facts'      => Sites::default_facts(),
			'sections'   => $sections,
			'categories' => $categories,
			'studio'     => self::studio_url( get_the_ID() ),
			'urls'       => array( 'app' => blocklify_ai_url(), 'ai' => blocklify_ai_url( 'settings/ai' ) ),
		);

		wp_add_inline_script( 'blocklify-ai-editor', 'window.blocklifyAi=' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}
}
