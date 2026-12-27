<?php
/**
 * The screens in the admin area: one app with its own address for each screen.
 *
 * @package Blocklify
 */

namespace Blocklify\Admin;

use Blocklify\Ai\Providers;
use Blocklify\Ai\Usage;
use Blocklify\Ai\Writer;
use Blocklify\Builder\Photos;
use Blocklify\Builder\Sites;
use Blocklify\Core\Access;
use Blocklify\Core\History;
use Blocklify\Core\Settings;
use Blocklify\Design\Styles;
use Blocklify\Import\Job;
use Blocklify\Lists\Rest;
use Blocklify\Patterns\Fields;
use Blocklify\Patterns\Library;
use Blocklify\Shop\Shop;
use Blocklify\Themes\Registry;

defined( 'ABSPATH' ) || exit;

/**
 * App class.
 */
final class App {

	const SLUG = 'blocklify-ai';
	const OLD  = 'starter-sites';

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'welcome' ) );
		add_action( 'admin_notices', array( __CLASS__, 'renamed' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( BLOCKLIFY_AI_FILE ), array( __CLASS__, 'links' ) );
	}

	/**
	 * Menu entry, and the entry under Appearance that themes have linked to since version 1.
	 */
	public static function menu() {
		if ( ! Access::build() ) {
			return;
		}

		add_menu_page( 'Blocklify', 'Blocklify', 'edit_pages', self::SLUG, array( __CLASS__, 'screen' ), self::icon(), 58 );

		// The screens have addresses of their own behind the #.
		add_submenu_page( self::SLUG, 'Blocklify', __( 'Home', 'mantrabrain-starter-sites' ), 'edit_pages', self::SLUG, array( __CLASS__, 'screen' ), 0 );
		add_submenu_page( self::SLUG, '', __( 'My websites', 'mantrabrain-starter-sites' ), 'edit_pages', self::link( 'websites' ), '', 1 );
		add_submenu_page( self::SLUG, '', __( 'Starter sites', 'mantrabrain-starter-sites' ), 'edit_pages', self::link( 'sites' ), '', 2 );
		add_submenu_page( self::SLUG, '', __( 'History', 'mantrabrain-starter-sites' ), 'edit_pages', self::link( 'history' ), '', 10 );
		if ( Access::manage() ) {
			add_submenu_page( self::SLUG, '', __( 'Settings', 'mantrabrain-starter-sites' ), 'edit_pages', self::link( 'settings' ), '', 20 );
		}

		if ( Access::import() && apply_filters( 'mantrabrain_show_demo_importer_page', true ) ) {
			add_theme_page( __( 'Starter Sites', 'mantrabrain-starter-sites' ), __( 'Starter Sites', 'mantrabrain-starter-sites' ), 'switch_themes', self::OLD, array( __CLASS__, 'screen' ) );
		}
	}

	/**
	 * @param string $route
	 * @return string
	 */
	private static function link( $route ) {
		return 'admin.php?page=' . self::SLUG . '#/' . $route;
	}

	/**
	 * @return string
	 */
	private static function icon() {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="black" d="M4.2 2h8.3a3.5 3.5 0 0 1 3.5 3.5v0a3.5 3.5 0 0 1-3.5 3.5h-10a0.5 0.5 0 0 1-0.5-0.5v-4.3a2.2 2.2 0 0 1 2.2-2.2zM2.5 10h3a0.5 0.5 0 0 1 0.5 0.5v7a0.5 0.5 0 0 1-0.5 0.5h-1.3a2.2 2.2 0 0 1-2.2-2.2v-5.3a0.5 0.5 0 0 1 0.5-0.5zM7.5 10h6.5a4 4 0 0 1 4 4v0a4 4 0 0 1-4 4h-6.5a0.5 0.5 0 0 1-0.5-0.5v-7a0.5 0.5 0 0 1 0.5-0.5z"/></svg>';

		return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- An icon.
	}

	/**
	 * Open the app once after the plugin was activated by hand.
	 */
	public static function welcome() {
		if ( ! get_transient( 'blocklify_ai_welcome' ) ) {
			return;
		}

		delete_transient( 'blocklify_ai_welcome' );

		// phpcs:ignore WordPress.Security.NonceVerification -- Only looks where the user is.
		if ( wp_doing_ajax() || isset( $_GET['activate-multi'] ) || is_network_admin() || ! Access::build() || 'plugins.php' !== $GLOBALS['pagenow'] ) {
			return;
		}

		wp_safe_redirect( blocklify_ai_url() );
		exit;
	}

	/**
	 * After the update from 1.x the name in the menu is a new one. Say so once, on the two screens people come to.
	 */
	public static function renamed() {
		if ( ! get_option( 'blocklify_ai_renamed' ) || ! Access::build() || ! in_array( $GLOBALS['pagenow'], array( 'plugins.php', 'index.php' ), true ) ) {
			return;
		}

		echo '<div class="notice notice-info"><p><strong>' . esc_html( self::news() ) . '</strong> <a href="' . esc_url( blocklify_ai_url() ) . '">' . esc_html__( 'See what is new', 'mantrabrain-starter-sites' ) . '</a></p></div>';
	}

	/**
	 * @return string
	 */
	private static function news() {
		return __( 'MantraBrain Starter Sites is now called Blocklify. Your site has not changed.', 'mantrabrain-starter-sites' );
	}

	/**
	 * @param string[] $links
	 * @return string[]
	 */
	public static function links( $links ) {
		if ( Access::build() ) {
			array_unshift( $links, '<a href="' . esc_url( blocklify_ai_url() ) . '">' . esc_html__( 'Open', 'mantrabrain-starter-sites' ) . '</a>' );
		}
		if ( Access::manage() ) {
			$links[] = '<a href="' . esc_url( blocklify_ai_url( 'settings' ) ) . '">' . esc_html__( 'Settings', 'mantrabrain-starter-sites' ) . '</a>';
		}

		return $links;
	}

	/**
	 * The place the app fills.
	 */
	public static function screen() {
		echo '<div id="blocklify-ai"><noscript><p>' . esc_html__( 'Blocklify needs JavaScript. Switch it on in your browser and reload this page.', 'mantrabrain-starter-sites' ) . '</p></noscript></div>';
	}

	/**
	 * @param string $hook
	 */
	public static function enqueue( $hook ) {
		$is_old = 'appearance_page_' . self::OLD === $hook;

		if ( 'toplevel_page_' . self::SLUG !== $hook && ! $is_old ) {
			return;
		}

		// Notices of other plugins would stand in the middle of the app.
		remove_all_actions( 'admin_notices' );
		remove_all_actions( 'all_admin_notices' );

		wp_enqueue_media();
		wp_enqueue_style( 'blocklify-ai', plugins_url( 'assets/app.css', BLOCKLIFY_AI_FILE ), array(), self::version( 'assets/app.css' ) );
		wp_enqueue_script( 'blocklify-ai', plugins_url( 'assets/app.js', BLOCKLIFY_AI_FILE ), array( 'wp-element', 'wp-i18n', 'wp-api-fetch' ), self::version( 'assets/app.js' ), true );
		wp_set_script_translations( 'blocklify-ai', 'mantrabrain-starter-sites', BLOCKLIFY_AI_DIR . 'languages' );

		$data          = self::data();
		$data['route'] = $is_old ? 'sites' : '';
		wp_add_inline_script( 'blocklify-ai', 'window.blocklifyAi=' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}

	/**
	 * @param string $file
	 * @return string
	 */
	public static function version( $file ) {
		return BLOCKLIFY_AI_VERSION . '.' . filemtime( BLOCKLIFY_AI_DIR . $file );
	}

	/**
	 * Services for forms: newsletter and protection against spam. No keys.
	 *
	 * @return array
	 */
	public static function forms() {
		return array( 'news' => \Blocklify\Forms\Newsletter::for_screen(), 'guard' => \Blocklify\Forms\Guard::for_screen() );
	}

	/**
	 * What the AI part of the screens has to know. No keys.
	 *
	 * @return array
	 */
	public static function ai() {
		$active = Providers::active();

		return array(
			'ready'     => (bool) $active,
			'label'     => $active ? $active->label() : '',
			'model'     => $active ? Providers::model( $active ) : '',
			'usage'     => Usage::get(),
			'actions'   => Writer::text_actions(),
			'providers' => Access::manage() ? Providers::for_screen() : array(),
		);
	}

	/**
	 * A launch the present user has made.
	 *
	 * @param array $item Entry of the history.
	 * @return bool
	 */
	public static function is_own( $item ) {
		return get_current_user_id() && (int) $item['user'] === get_current_user_id() && in_array( $item['type'], array( 'kit', 'ai' ), true );
	}

	/**
	 * @return array[]
	 */
	public static function history() {
		$all = History::all();

		// Whoever may not change the whole site sees the launches they have made, and can take those back.
		if ( ! Access::import() ) {
			$all = array_values(
				array_filter(
					$all,
					static function ( $item ) {
						return self::is_own( $item );
					}
				)
			);
		}
		$ids = array();

		foreach ( $all as $item ) {
			$ids = array_merge( $ids, array_slice( (array) $item['pages'], 0, 12 ) );
		}
		if ( $ids ) {
			// All in one query instead of one for each page.
			$ids = array_unique( array_map( 'intval', $ids ) );
			_prime_post_caches( $ids, false, false );
			// Those that are gone by now would be asked for again and again.
			$ids = array_filter(
				$ids,
				static function ( $id ) {
					return false !== wp_cache_get( $id, 'posts' );
				}
			);
		}

		return array_map(
			static function ( $item ) use ( $ids ) {
				$user          = get_userdata( $item['user'] );
				$item['user']  = $user ? $user->display_name : '';
				$item['pages'] = array_values(
					array_filter(
						array_map(
							static function ( $id ) {
								return get_post( $id ) ? array( 'title' => get_the_title( $id ), 'edit' => get_edit_post_link( $id, 'raw' ), 'url' => get_permalink( $id ) ) : null;
							},
							array_intersect( array_slice( (array) $item['pages'], 0, 12 ), $ids )
						)
					)
				);

				return $item;
			},
			$all
		);
	}

	/**
	 * Everything the app starts with.
	 *
	 * @return array
	 */
	public static function data() {
		$theme = wp_get_theme();
		$looks = array();
		$news  = get_option( 'blocklify_ai_renamed' ) ? self::news() : '';

		if ( $news && ! wp_doing_ajax() && ! wp_is_serving_rest_request() ) {
			delete_option( 'blocklify_ai_renamed' );
		}

		foreach ( Styles::looks() as $id => $look ) {
			$styles  = Styles::clean( $look['styles'] );
			$looks[] = array( 'id' => $id, 'title' => $look['title'], 'styles' => $styles, 'css' => Styles::css( $styles ) );
		}

		$fonts = array();
		foreach ( Styles::fonts() as $id => $font ) {
			$fonts[] = array( 'id' => $id, 'title' => $font[0], 'stack' => $font[2], 'file' => $font[1] ? Styles::font_url( $font[1] ) : '', 'own' => isset( $font[3] ), 'files' => isset( $font[3] ) ? $font[3] : array() );
		}

		$categories = array();
		foreach ( Library::categories() as $slug => $category ) {
			$categories[] = array( 'slug' => $slug, 'title' => $category[0], 'text' => $category[1] );
		}

		$roles = array();
		$all   = array();
		foreach ( wp_roles()->roles as $slug => $role ) {
			$all[] = array( 'slug' => $slug, 'name' => translate_user_role( $role['name'] ) );
			if ( ! empty( $role['capabilities']['edit_pages'] ) ) {
				$roles[] = array( 'slug' => $slug, 'name' => translate_user_role( $role['name'] ) );
			}
		}

		$known = Registry::current();

		return array(
			'version'     => BLOCKLIFY_AI_VERSION,
			'wp'          => get_bloginfo( 'version' ),
			'most'        => array( 'pages' => \Blocklify\Builder\Sites::MOST_PAGES, 'sections' => \Blocklify\Builder\Sites::MOST_SECTIONS ),
			'can'         => array(
				'import' => Access::import(),
				'manage' => Access::manage(),
				'ai'     => Access::ai(),
				'plugins' => current_user_can( 'install_plugins' ),
				'upload' => current_user_can( 'upload_files' ),
				'css'    => Access::css(),
				'fonts'  => current_user_can( 'upload_files' ) && current_user_can( 'edit_theme_options' ),
			),
			'user'        => wp_get_current_user()->display_name,
			'theme'       => array(
				'name'  => $theme->get( 'Name' ),
				'slug'  => get_stylesheet(),
				'known' => (bool) $known,
				'block' => wp_is_block_theme(),
			),
			'renamed'     => $news,
			// Settings, Reading: search engines are asked to stay away from the whole site.
			'unseen'      => ! get_option( 'blog_public' ),
			'seo_plugin'  => \Blocklify\News\Article::has_seo(),
			'urls'        => array(
				'home'       => home_url( '/' ),
				'pages'      => admin_url( 'edit.php?post_type=page' ),
				'plugins'    => admin_url( 'plugins.php' ),
				'reading'    => admin_url( 'options-reading.php' ),
				'admin'      => admin_url(),
				'app'        => blocklify_ai_url(),
				'connectors' => admin_url( 'options-connectors.php' ),
				'help'       => 'https://wordpress.org/support/plugin/mantrabrain-starter-sites/',
				'assets'     => plugins_url( 'assets/', BLOCKLIFY_AI_FILE ),
				'preview'    => home_url( '/' ),
			),
			'nonce'       => wp_create_nonce( 'blocklify_preview' ),
			'settings'    => Access::manage() ? Settings::all() : array( 'admin_theme' => Settings::get( 'admin_theme' ) ),
			'admin_theme' => Settings::get( 'admin_theme' ),
			'page_status' => Settings::get( 'page_status' ),
			'import'      => array( 'identity' => Settings::get( 'import_identity' ), 'has_logo' => \Blocklify\Import\Setup::has_logo(), 'is_covered' => \Blocklify\Builder\Frame::covers_theme() ),
			'ai'          => self::ai(),
			'forms'       => Access::manage() ? self::forms() : null,
			'sites'       => Sites::for_screen(),
			'history'     => self::history(),
			'job'         => Job::status(),
			'facts'       => Sites::default_facts(),
			'fact_labels' => Library::fact_labels(),
			'fact_names'  => array(
				'name'    => __( 'Name', 'mantrabrain-starter-sites' ),
				'phone'   => __( 'Phone', 'mantrabrain-starter-sites' ),
				'email'   => __( 'Email', 'mantrabrain-starter-sites' ),
				'address' => __( 'Address', 'mantrabrain-starter-sites' ),
				'hours'   => __( 'Opening hours', 'mantrabrain-starter-sites' ),
			),
			'builders'    => \Blocklify\Move\Mover::builders(),
			'plugin_forms' => \Blocklify\Blocks\Others::choices( true ),
			'looks'       => $looks,
			'fonts'       => $fonts,
			'styles'      => Styles::get(),
			'sections'    => Library::for_screen(),
			'kinds'       => Fields::kinds() + \Blocklify\Forms\Questions::kinds(),
			'starts'      => \Blocklify\Forms\Questions::starts(),
			'messages'    => \Blocklify\Forms\Messages::for_screen(),
			'shop'        => Shop::for_screen(),
			'partners'    => \Blocklify\Partners\Partners::for_screen(),
			'news'        => \Blocklify\News\Stories::for_screen(),
			'lists'       => Rest::for_screen(),
			'categories'  => $categories,
			'areas'       => \Blocklify\Builder\Parts::areas(),
			'menu_fills'  => \Blocklify\Builder\Menu::for_screen(),
			'labels'      => Fields::labels(),
			'photos'      => Photos::for_screen(),
			'roles'       => $roles,
			'all_roles'   => $all,
			'visibility'  => version_compare( get_bloginfo( 'version' ), '7.0', '>=' ),
		);
	}
}
