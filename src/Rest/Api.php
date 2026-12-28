<?php
/**
 * The REST interface of the screens. Every route checks who asks; WordPress checks the nonce.
 *
 * @package Mantrio
 */

namespace Mantrio\Rest;

use Mantrio\Admin\App;
use Mantrio\Ai\Assistant;
use Mantrio\Ai\Keys;
use Mantrio\Ai\Providers;
use Mantrio\Ai\Usage;
use Mantrio\Ai\Writer;
use Mantrio\Builder\Composer;
use Mantrio\Builder\Parts;
use Mantrio\Builder\Preview;
use Mantrio\Builder\Reader;
use Mantrio\Builder\Sites;
use Mantrio\Builder\Share;
use Mantrio\Builder\Versions;
use Mantrio\Builder\Drafts;
use Mantrio\Core\Access;
use Mantrio\Core\History;
use Mantrio\Core\Settings;
use Mantrio\Design\Styles;
use Mantrio\Import\Job;
use Mantrio\Import\Plugins;
use Mantrio\Import\Remote;
use Mantrio\Partners\Partners;
use Mantrio\Patterns\Library;
use Mantrio\Shop\Shop;
use Mantrio\Themes\Registry;

defined( 'ABSPATH' ) || exit;

/**
 * Api class.
 */
final class Api {

	const SPACE = 'mantrio/v1';

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'rest_api_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Path => method, function, who (a method of Access).
	 */
	public static function register() {
		$id     = '(?P<id>[a-z0-9]{6,20})';
		$routes = array(
			array( 'GET', '/boot', 'boot', 'build' ),
			array( 'GET', '/starter', 'starter', 'build' ),
			array( 'GET', '/starter/inspect', 'inspect', 'import' ),
			array( 'POST', '/plugins', 'plugins', 'import' ),
			array( 'GET', '/shop', 'shop', 'build' ),
			array( 'GET', '/news', 'news', 'build' ),
			array( 'POST', '/shop/products', 'shop_add', 'build' ),
			array( 'POST', '/shop/install', 'shop_install', 'manage' ),
			array( 'GET', '/partners', 'partners', 'build' ),
			array( 'POST', '/partners/(?P<kind>trips|courses)/install', 'partner_install', 'manage' ),
			array( 'POST', '/theme', 'theme', 'import' ),
			array( 'POST', '/import', 'import', 'import' ),
			array( 'GET', '/job', 'job', 'build' ),
			array( 'POST', '/job/(?P<do>advance|resume|cancel)', 'job_do', 'build' ),
			array( 'POST', '/undo', 'undo', 'build' ),
			array( 'GET', '/undo', 'outlook', 'build' ),
			array( 'DELETE', '/history', 'forget', 'import' ),
			array( 'POST', '/sites', 'site_create', 'build' ),
			array( 'GET', '/sites/' . $id, 'site_get', 'build' ),
			array( 'PUT', '/sites/' . $id, 'site_save', 'build' ),
			array( 'DELETE', '/sites/' . $id, 'site_delete', 'build' ),
			array( 'PUT', '/sites/' . $id . '/draft', 'draft_save', 'build' ),
			array( 'DELETE', '/sites/' . $id . '/draft', 'draft_drop', 'build' ),
			array( 'POST', '/sites/' . $id . '/copy', 'site_copy', 'build' ),
			array( 'GET', '/sites/' . $id . '/plan', 'site_plan', 'build' ),
			array( 'POST', '/sites/' . $id . '/launch', 'site_launch', 'build' ),
			array( 'GET', '/sites/' . $id . '/share', 'share_get', 'build' ),
			array( 'POST', '/sites/' . $id . '/share', 'share_act', 'build' ),
			array( 'POST', '/render', 'render', 'build' ),
			array( 'POST', '/menu', 'menu', 'build' ),
			array( 'POST', '/styles', 'styles', 'build' ),
			array( 'POST', '/convert', 'convert', 'build' ),
			array( 'GET', '/patterns', 'patterns', 'build' ),
			array( 'POST', '/blocks', 'blocks', 'build' ),
			array( 'POST', '/settings', 'settings', 'manage' ),
			array( 'POST', '/keys', 'keys', 'manage' ),
			array( 'POST', '/language', 'language', 'manage' ),
			array( 'GET', '/ai/models', 'ai_models', 'manage' ),
			array( 'POST', '/forms/key', 'form_key', 'manage' ),
			array( 'GET', '/forms/lists', 'form_lists', 'manage' ),
			array( 'POST', '/forms/test', 'form_test', 'manage' ),
			array( 'POST', '/forms/mail', 'form_mail', 'manage' ),
			array( 'POST', '/read', 'read', 'build' ),
			array( 'GET', '/move', 'move_pages', 'build' ),
			array( 'POST', '/move', 'move', 'build' ),
			array( 'POST', '/ai/assist', 'ai_assist', 'ai' ),
			array( 'POST', '/ai/plan', 'ai_plan', 'ai' ),
			array( 'POST', '/ai/page', 'ai_page', 'ai' ),
			array( 'POST', '/ai/text', 'ai_text', 'ai' ),
			array( 'POST', '/ai/section', 'ai_section', 'ai' ),
			array( 'POST', '/ai/seo', 'ai_seo', 'ai' ),
			array( 'POST', '/ai/styles', 'ai_styles', 'ai' ),
		);

		foreach ( $routes as $route ) {
			register_rest_route(
				self::SPACE,
				$route[1],
				array(
					'methods'             => $route[0],
					'callback'            => array( __CLASS__, $route[2] ),
					'permission_callback' => static function () use ( $route ) {
						return call_user_func( array( Access::class, $route[3] ) )
							? true
							: new \WP_Error( 'rest_forbidden', __( 'Your account may not do this. Ask an administrator of the site.', 'mantrabrain-starter-sites' ), array( 'status' => rest_authorization_required_code() ) );
					},
				)
			);
		}
	}

	/**
	 * Error with a status, whatever it came with.
	 *
	 * @param \WP_Error $error
	 * @return \WP_Error
	 */
	private static function fail( $error ) {
		$data = $error->get_error_data();

		if ( ! is_array( $data ) || empty( $data['status'] ) ) {
			$error->add_data( array( 'status' => 500 ) );
		}

		return $error;
	}

	/**
	 * @param mixed $result
	 * @return mixed
	 */
	private static function answer( $result ) {
		return is_wp_error( $result ) ? self::fail( $result ) : rest_ensure_response( $result );
	}

	public static function boot() {
		return self::answer( App::data() );
	}

	/*
	 * Starter sites.
	 */

	public static function starter( $request ) {
		$sites = Registry::sites( (bool) $request['refresh'] );

		return self::answer(
			array(
				'sites' => array_values( array_map( array( Registry::class, 'for_screen' ), $sites ) ),
				'error' => Remote::last_error(),
			)
		);
	}

	public static function inspect( $request ) {
		$site = self::starter_site( $request );

		if ( is_wp_error( $site ) ) {
			return $site;
		}

		if ( $site['locked'] || ! $site['fits_theme'] ) {
			return self::answer( array( 'pages' => array(), 'counts' => array() ) );
		}

		return self::answer( Job::inspect( $site ) );
	}

	/**
	 * @param \WP_REST_Request $request
	 * @return array|\WP_Error
	 */
	private static function starter_site( $request ) {
		$site = Registry::site( sanitize_text_field( $request['site'] ) );

		return $site ? $site : new \WP_Error( 'no_site', __( 'This starter site does not exist any more. Reload the list.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
	}

	/*
	 * Shop.
	 */

	/**
	 * Posts and categories, after someone wrote an article in another tab.
	 */
	public static function news() {
		return self::answer( array( 'news' => \Mantrio\News\Stories::for_screen() ) );
	}

	public static function shop() {
		return self::answer( array( 'shop' => Shop::for_screen(), 'facts' => Sites::default_facts(), 'sections' => Library::for_screen() ) );
	}

	public static function shop_add( $request ) {
		$done = Shop::add( (array) $request->get_json_params() );

		return is_wp_error( $done ) ? self::fail( $done ) : self::answer( array( 'shop' => Shop::for_screen() ) );
	}

	/**
	 * Ambikly, from WordPress.org. The studio asks for the shop again afterwards, when the plugin runs.
	 */
	public static function shop_install() {
		$done = Shop::install();

		return is_wp_error( $done ) ? self::fail( $done ) : self::answer( array() );
	}

	/**
	 * Trips and courses, after someone changed them in another tab.
	 */
	public static function partners() {
		return self::answer( array( 'partners' => Partners::for_screen(), 'sections' => Library::for_screen() ) );
	}

	public static function partner_install( $request ) {
		$done = Partners::install( $request['kind'] );

		return is_wp_error( $done ) ? self::fail( $done ) : self::answer( array() );
	}

	/**
	 * Install or activate one plugin. Only those a starter site names.
	 */
	public static function plugins( $request ) {
		$site = self::starter_site( $request );
		$slug = sanitize_key( $request['slug'] );

		if ( is_wp_error( $site ) ) {
			return $site;
		}
		if ( ! isset( $site['plugins'][ $slug ] ) ) {
			return new \WP_Error( 'no_plugin', __( 'This plugin does not belong to the starter site.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		}

		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		$done = Plugins::enable( $slug, isset( $site['plugins'][ $slug ]['slug'] ) ? $site['plugins'][ $slug ]['slug'] : '' );

		return is_wp_error( $done ) ? self::fail( $done ) : self::answer( array( 'plugins' => Plugins::status( $site['plugins'] ) ) );
	}

	/**
	 * Install and activate a theme of the list.
	 */
	public static function theme( $request ) {
		$slug   = sanitize_key( $request['slug'] );
		$themes = Registry::themes();

		// An undo may need the theme of that time, whatever it was. It has to be here already.
		if ( ! isset( $themes[ $slug ] ) && wp_get_theme( $slug )->exists() && \Mantrio\Import\Backup::needs( $slug ) ) {
			$themes[ $slug ] = true;
		}

		if ( ! isset( $themes[ $slug ] ) ) {
			return new \WP_Error( 'no_theme', __( 'This theme is not in the list.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		}

		// In a network its administrator says which themes a site may use.
		if ( wp_get_theme( $slug )->exists() && ! wp_get_theme( $slug )->is_allowed() ) {
			return new \WP_Error( 'no_access', __( 'This theme is not allowed on this site. Ask the administrator of the network.', 'mantrabrain-starter-sites' ), array( 'status' => 403 ) );
		}

		if ( ! wp_get_theme( $slug )->exists() ) {
			if ( ! current_user_can( 'install_themes' ) ) {
				return new \WP_Error( 'no_access', __( 'You are not allowed to install themes on this site.', 'mantrabrain-starter-sites' ), array( 'status' => 403 ) );
			}

			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/misc.php';
			require_once ABSPATH . 'wp-admin/includes/theme.php';
			require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

			if ( 'direct' !== get_filesystem_method() ) {
				return new \WP_Error( 'no_filesystem', __( 'Your server asks for FTP details before it installs themes. Install the theme on the Themes screen, then come back.', 'mantrabrain-starter-sites' ), array( 'status' => 500 ) );
			}

			$api = themes_api( 'theme_information', array( 'slug' => $slug, 'fields' => array( 'sections' => false ) ) );

			if ( is_wp_error( $api ) ) {
				return self::fail( $api );
			}

			$skin     = new \WP_Ajax_Upgrader_Skin();
			$upgrader = new \Theme_Upgrader( $skin );
			$done     = $upgrader->install( $api->download_link );

			if ( is_wp_error( $done ) || is_wp_error( $skin->result ) ) {
				return self::fail( is_wp_error( $done ) ? $done : $skin->result );
			}
			if ( ! $done || ! wp_get_theme( $slug )->exists() ) {
				return new \WP_Error( 'install_failed', __( 'The theme could not be installed.', 'mantrabrain-starter-sites' ), array( 'status' => 500 ) );
			}
		}

		$check = validate_theme_requirements( $slug );

		if ( is_wp_error( $check ) ) {
			return self::fail( $check );
		}

		// An undo of the demo can lead back to the theme of before. Changing the theme for an undo is no new beginning.
		if ( get_stylesheet() !== $slug && ! $request['undo'] ) {
			update_option(
				Job::THEME,
				array(
					'from' => get_stylesheet(),
					'to'   => $slug,
				),
				false
			);
		}

		switch_theme( $slug );

		return self::answer( array( 'theme' => $slug ) );
	}

	public static function import( $request ) {
		$site = self::starter_site( $request );

		if ( is_wp_error( $site ) ) {
			return $site;
		}
		if ( 'kit' === $site['kind'] ) {
			return new \WP_Error( 'is_kit', __( 'Open this website in the studio.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		}

		$done = Job::start( $site, (array) $request['parts'], array( 'clean' => (bool) $request['clean'] ) );

		return is_wp_error( $done ) ? self::fail( $done ) : self::job();
	}

	/**
	 * @param mixed $value
	 * @return string
	 */
	private static function string( $value ) {
		return is_scalar( $value ) ? (string) $value : '';
	}

	/*
	 * Jobs.
	 */

	public static function job() {
		return self::answer( array( 'job' => Job::status() ) );
	}

	public static function job_do( $request ) {
		$job = Job::get();

		// An import changes the whole site, so only those who may start one can go on with it.
		$is_own = $job && (int) $job['user'] === get_current_user_id();
		if ( $job && ! Access::import() && ( empty( $job['args']['project'] ) && ! ( $is_own && 'undo' === $job['type'] ) || ! $is_own && 'cancel' === $request['do'] ) ) {
			return self::not_allowed();
		}

		if ( 'advance' === $request['do'] ) {
			Job::advance();
		} else {
			$done = 'resume' === $request['do'] ? Job::resume() : Job::cancel();

			if ( is_wp_error( $done ) ) {
				return self::fail( $done );
			}
		}

		return self::job();
	}

	/**
	 * @return \WP_Error
	 */
	private static function not_allowed() {
		return new \WP_Error( 'rest_forbidden', __( 'Your account may not do this. Ask an administrator of the site.', 'mantrabrain-starter-sites' ), array( 'status' => 403 ) );
	}

	/**
	 * What an undo would do, before it is done.
	 *
	 * @param \WP_REST_Request $request
	 */
	public static function outlook( $request ) {
		$item = \Mantrio\Core\History::get( sanitize_key( (string) $request['record'] ) );

		if ( ! Access::import() && ( ! $item || ! App::is_own( $item ) ) ) {
			return self::not_allowed();
		}

		if ( ! $item ) {
			return new \WP_Error( 'no_undo', __( 'This import cannot be undone.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
		}

		return self::answer( Job::outlook( $item['id'] ) );
	}

	public static function undo( $request ) {
		$item = \Mantrio\Core\History::get( sanitize_key( $request['record'] ) );

		if ( ! Access::import() && ( ! $item || ! App::is_own( $item ) ) ) {
			return self::not_allowed();
		}

		$done = Job::undo( sanitize_key( $request['record'] ), (bool) $request['theme'] );

		return is_wp_error( $done ) ? self::fail( $done ) : self::job();
	}

	public static function forget( $request ) {
		History::remove( sanitize_key( $request['id'] ) );

		return self::answer( array( 'history' => App::history() ) );
	}

	/*
	 * Websites of the studio.
	 */

	/**
	 * @param \WP_REST_Request $request
	 * @return array|\WP_Error
	 */
	private static function site( $request ) {
		$site = Sites::get( $request['id'] );

		return $site ? $site : new \WP_Error( 'no_site', __( 'This website is not here any more.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
	}

	/**
	 * From a kit, from the AI, or empty.
	 */
	public static function site_create( $request ) {
		$input = (array) $request->get_json_params();
		$links = array_filter( array_map( 'esc_url_raw', array_filter( isset( $input['socials'] ) ? (array) $input['socials'] : array(), 'is_string' ) ) );

		if ( ! empty( $input['kit'] ) ) {
			$kit = Registry::site( sanitize_text_field( $input['kit'] ) );

			if ( ! $kit || 'kit' !== $kit['kind'] || $kit['locked'] ) {
				return new \WP_Error( 'no_site', __( 'This starter site does not exist any more. Reload the list.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
			}

			$site = Sites::from_kit( $kit, isset( $input['facts'] ) ? $input['facts'] : array(), isset( $input['styles'] ) ? $input['styles'] : array() );
			if ( ! Sites::write( $site ) ) {
				return self::fail( Settings::not_stored() );
			}
		} else {
			// The look may be that of the website visitors see, which can be an older one.
			unset( $input['id'] );
			if ( isset( $input['styles'] ) && is_array( $input['styles'] ) ) {
				unset( $input['styles']['rhythm'] );
			}
			$site = Sites::create( \Mantrio\News\Stories::dress( $input + array( 'auto_menu' => true ) ) );
			if ( is_wp_error( $site ) ) {
				return self::fail( $site );
			}
		}

		if ( $links ) {
			// Networks of the website somebody brings along.
			foreach ( array_slice( array_values( $links ), 0, 8 ) as $url ) {
				$site['footer']['data']['socials'][] = array( 'url' => $url );
			}
			Sites::write( $site );
		}

		return self::answer( array( 'site' => self::with_state( $site ) ) );
	}

	/**
	 * Tell the studio which pages were changed in the block editor.
	 *
	 * @param array $site
	 * @return array
	 */
	private static function with_state( $site ) {
		foreach ( $site['pages'] as $i => $page ) {
			$there                      = Composer::is_there( $page );
			$site['pages'][ $i ]['live'] = $there ? array(
				'status'  => get_post_status( $page['post_id'] ),
				'url'     => get_permalink( $page['post_id'] ),
				'edit'    => get_edit_post_link( $page['post_id'], 'raw' ),
				'changed' => Composer::is_changed( $page ),
			) : null;
		}

		$site['facts'] = (object) $site['facts'];

		return $site;
	}

	public static function site_get( $request ) {
		$site = self::site( $request );

		if ( is_wp_error( $site ) ) {
			return $site;
		}

		$draft = Drafts::get( $site['id'] );

		return self::answer(
			array(
				'site'  => self::with_state( $site ),
				'draft' => $draft ? array(
					'site'  => self::with_state( $draft['site'] ),
					'time'  => $draft['time'],
					'older' => $draft['rev'] !== (int) $site['rev'],
					'win'   => $draft['win'],
				) : null,
			)
		);
	}

	/**
	 * What is changed in the studio and not saved yet.
	 */
	public static function draft_save( $request ) {
		$input = (array) $request->get_json_params();
		$done  = Sites::draft( $request['id'], isset( $input['site'] ) ? (array) $input['site'] : array(), isset( $input['rev'] ) ? (int) $input['rev'] : -1, self::window( $request ) );

		return is_wp_error( $done ) ? self::fail( $done ) : self::answer( array( 'kept' => true ) );
	}

	/**
	 * The window of the studio that asks.
	 *
	 * @param \WP_REST_Request $request
	 * @return string
	 */
	private static function window( $request ) {
		return is_string( $request['win'] ) ? substr( sanitize_key( $request['win'] ), 0, 20 ) : '';
	}

	public static function draft_drop( $request ) {
		Drafts::drop( $request['id'], self::window( $request ) );

		return self::answer( array( 'kept' => false ) );
	}

	public static function site_save( $request ) {
		$input = (array) $request->get_json_params();
		$site  = Sites::save( $request['id'], isset( $input['site'] ) ? (array) $input['site'] : array(), isset( $input['rev'] ) ? (int) $input['rev'] : -1 );

		if ( ! is_wp_error( $site ) ) {
			Drafts::drop( $site['id'], self::window( $request ) );
		}

		return is_wp_error( $site ) ? self::fail( $site ) : self::answer( array( 'rev' => $site['rev'], 'updated' => $site['updated'], 'withdrawn' => \Mantrio\Forms\Reviews::clean( (array) $input['site'] ) !== (array) $input['site'] ) );
	}

	public static function site_delete( $request ) {
		Sites::delete( $request['id'] );

		return self::answer( array( 'sites' => Sites::for_screen() ) );
	}

	public static function site_copy( $request ) {
		$site = self::site( $request );

		if ( is_wp_error( $site ) ) {
			return $site;
		}

		$copy = Sites::duplicate( $site );

		if ( is_wp_error( $copy ) ) {
			return self::fail( $copy );
		}

		return self::answer( array( 'sites' => Sites::for_screen() ) );
	}

	/**
	 * The link for people without an account, and their notes.
	 */
	public static function share_get( $request ) {
		$site = self::site( $request );

		return is_wp_error( $site ) ? $site : self::answer( Share::for_screen( $site['id'] ) );
	}

	public static function share_act( $request ) {
		$site = self::site( $request );

		return is_wp_error( $site ) ? $site : self::answer( Share::act( $site['id'], (array) $request->get_json_params() ) );
	}

	public static function site_plan( $request ) {
		$site = self::site( $request );

		if ( is_wp_error( $site ) ) {
			return $site;
		}

		// To look at the plan is no reason to save.
		$window = self::window( $request );
		$draft  = $window ? Drafts::get( $site['id'], $window ) : null;

		return self::answer( Composer::plan( $draft ? $draft['site'] : $site ) );
	}

	public static function site_launch( $request ) {
		$site = self::site( $request );

		if ( is_wp_error( $site ) ) {
			return $site;
		}

		Versions::add( $site, 'launch' );

		$done = Job::start(
			array(
				'id'         => $site['id'],
				'slug'       => $site['id'],
				'kind'       => 'kit',
				'title'      => $site['title'],
				'pages'      => $site['pages'],
				'config'     => array(),
				'locked'     => false,
				'fits_theme' => true,
				'theme_name' => '',
			),
			array( 'pages' => true, 'media' => true ),
			array(
				'project'    => $site['id'],
				'type'       => 'ai' === $site['source'] ? 'ai' : 'kit',
				'publish'    => (bool) $request['publish'],
				'front'      => (bool) $request['front'],
				'menu'       => (bool) $request['menu'],
				'identity'   => (bool) $request['identity'],
				'whole_site' => (bool) $request['whole_site'],
				'samples'    => (bool) $request['samples'],
				'replace'    => (bool) $request['replace'],
				'overwrite'  => array_map( 'sanitize_key', (array) $request['overwrite'] ),
			)
		);

		return is_wp_error( $done ) ? self::fail( $done ) : self::job();
	}

	/**
	 * Sections as they look now, before anything is saved.
	 */
	public static function render( $request ) {
		$input = (array) $request->get_json_params();
		$site  = self::unsaved( $input );
		$want  = isset( $input['sections'] ) ? (array) $input['sections'] : array();
		$items = array();

		foreach ( $site['pages'] as $page ) {
			foreach ( $page['sections'] as $item ) {
				if ( in_array( $item['id'], $want, true ) ) {
					$items[] = $item;
				}
			}
		}
		foreach ( array_intersect( array( 'header', 'footer' ), $want ) as $which ) {
			$part    = Parts::of( $site, $which, isset( $input['page'] ) && is_string( $input['page'] ) ? $input['page'] : '' );
			$items[] = $part ? $part : array( 'id' => $which );
		}
		if ( in_array( 'announce', $want, true ) ) {
			$items[] = $site['announce'] ? $site['announce'] : array( 'id' => 'announce' );
		}
		if ( in_array( \Mantrio\Builder\Bar::PART, $want, true ) ) {
			$items[] = array( 'id' => \Mantrio\Builder\Bar::PART );
		}

		add_filter( 'should_load_separate_core_block_assets', '__return_false' );

		return self::answer( Preview::parts( $site, $items, isset( $input['page'] ) ? sanitize_text_field( $input['page'] ) : '' ) );
	}

	/**
	 * A document the studio sends along.
	 *
	 * @param array $input
	 * @return array
	 */
	private static function unsaved( $input ) {
		return Sites::clean( isset( $input['site'] ) ? (array) $input['site'] : array(), array( 'id' => 'unsaved00' ) );
	}

	/**
	 * The menu a website with one page gets by itself.
	 */
	public static function menu( $request ) {
		return self::answer( array( 'rows' => \Mantrio\Builder\Menu::suggest( self::unsaved( (array) $request->get_json_params() ) ) ) );
	}

	public static function styles( $request ) {
		$styles = Styles::clean( (array) $request['styles'] );

		return self::answer( array( 'styles' => $styles, 'css' => Styles::css( $styles ) ) );
	}

	public static function convert( $request ) {
		$from = Library::get( sanitize_key( $request['from'] ) );
		$to   = Library::get( sanitize_key( $request['to'] ) );

		if ( ! $from || ! $to ) {
			return new \WP_Error( 'no_section', __( 'This section does not exist.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
		}

		return self::answer( array( 'data' => Library::convert( Library::clean_data( (array) $request['data'], $from['fields'] ), $from, $to ) ) );
	}

	/**
	 * What people have made themselves in the block editor, for the section "Your own blocks".
	 */
	public static function patterns() {
		$list = array();

		foreach ( get_posts( array( 'post_type' => 'wp_block', 'numberposts' => 200, 'orderby' => 'title', 'order' => 'ASC' ) ) as $post ) {
			$list[] = array( 'id' => $post->ID, 'title' => $post->post_title ? $post->post_title : __( '(no title)', 'mantrabrain-starter-sites' ), 'edit' => (string) get_edit_post_link( $post->ID, 'raw' ) );
		}

		return self::answer( array( 'patterns' => $list, 'add' => current_user_can( 'publish_posts' ) ? admin_url( 'post-new.php?post_type=wp_block' ) : '' ) );
	}

	/**
	 * Blocks of a section, for the block editor.
	 */
	public static function blocks( $request ) {
		$section = Library::get( sanitize_key( $request['section'] ) );

		if ( ! $section ) {
			return new \WP_Error( 'no_section', __( 'This section does not exist.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
		}

		$data = is_array( $request['data'] ) ? Library::clean_data( $request['data'], $section['fields'] ) : Library::example( $section );

		return self::answer( array( 'blocks' => \Mantrio\Patterns\Older::adapt( Library::render( sanitize_key( $request['section'] ), $data, (array) $request['design'], array( 'facts' => Sites::default_facts() ) ) ) ) );
	}

	/*
	 * Settings.
	 */

	public static function settings( $request ) {
		$all = Settings::save( (array) $request->get_json_params() );

		return is_wp_error( $all ) ? $all : self::answer( array( 'settings' => $all, 'ai' => App::ai() ) );
	}

	public static function keys( $request ) {
		$provider = Providers::get( sanitize_key( $request['provider'] ) );

		if ( ! $provider ) {
			return new \WP_Error( 'no_provider', __( 'This AI provider does not exist.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
		}

		$done = Keys::set( sanitize_key( $request['provider'] ), sanitize_text_field( $request['key'] ) );

		return is_wp_error( $done ) ? $done : self::answer( array( 'ai' => App::ai() ) );
	}

	/**
	 * The key of a newsletter service or of the protection against spam.
	 */
	public static function form_key( $request ) {
		$service = sanitize_key( $request['service'] );
		$names   = array( 'turnstile' => 'turnstile' );

		foreach ( \Mantrio\Forms\Newsletter::for_screen() as $one ) {
			if ( ! $one['local'] ) {
				$names[ $one['id'] ] = 'news-' . $one['id'];
			}
		}

		if ( ! isset( $names[ $service ] ) ) {
			return new \WP_Error( 'no_service', __( 'This service is not known.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
		}

		$done = Keys::set( $names[ $service ], sanitize_text_field( $request['key'] ) );

		return is_wp_error( $done ) ? $done : self::answer( array( 'forms' => App::forms() ) );
	}

	/**
	 * The lists of a newsletter service, which also shows that the key works.
	 */
	public static function form_lists( $request ) {
		$lists = \Mantrio\Forms\Newsletter::lists( sanitize_key( $request['service'] ) );

		return is_wp_error( $lists ) ? $lists : self::answer( array( 'lists' => $lists ) );
	}

	/**
	 * Installs a language of WordPress, so that visitors read its words.
	 */
	public static function language( $request ) {
		$done = \Mantrio\Builder\Language::install( \Mantrio\Builder\Language::clean( $request['language'] ) );

		return is_wp_error( $done ) ? self::fail( $done ) : self::answer( array( 'installed' => true ) );
	}

	/**
	 * Sends a made up message to the address for other services.
	 */
	public static function form_test( $request ) {
		$url  = esc_url_raw( is_string( $request['url'] ) ? $request['url'] : '', array( 'https', 'http' ) );
		$done = $url ? \Mantrio\Forms\Hook::test( $url ) : new \WP_Error( 'url', __( 'Enter a full address that starts with https://', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );

		return is_wp_error( $done ) ? $done : self::answer( array( 'sent' => true ) );
	}

	/**
	 * A mail to the address that gets the messages.
	 */
	public static function form_mail() {
		$to = \Mantrio\Forms\Messages::test();

		return is_wp_error( $to ) ? self::fail( $to ) : self::answer( array( 'to' => $to ) );
	}

	/**
	 * The models, which also shows that the key works. It costs nothing.
	 */
	public static function ai_models( $request ) {
		$provider = Providers::get( sanitize_key( $request['provider'] ) );

		if ( ! $provider ) {
			return new \WP_Error( 'no_provider', __( 'This AI provider does not exist.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
		}

		$models = $provider->models();

		if ( is_wp_error( $models ) ) {
			return self::fail( $models );
		}

		$list = array();
		foreach ( $models as $id => $name ) {
			$list[] = array( 'id' => $id, 'name' => $name );
		}

		return self::answer( array( 'models' => $list ) );
	}

	/*
	 * AI.
	 */

	/**
	 * Answer together with the count of this month.
	 *
	 * @param string $name
	 * @param mixed  $result
	 * @return mixed
	 */
	private static function ai_answer( $name, $result ) {
		return is_wp_error( $result ) ? self::fail( $result ) : self::answer( array( $name => $result, 'usage' => Usage::get() ) );
	}

	public static function ai_plan( $request ) {
		return self::ai_answer( 'plan', Writer::plan( (array) $request['brief'], 'page' === $request['scope'] ? 'page' : 'site' ) );
	}

	public static function ai_page( $request ) {
		$pages = array();

		foreach ( array_slice( (array) $request['pages'], 0, 20 ) as $page ) {
			if ( is_array( $page ) && ! empty( $page['id'] ) && ! empty( $page['title'] ) ) {
				$pages[ sanitize_title( $page['id'] ) ] = array(
					'id'       => sanitize_title( $page['id'] ),
					'title'    => sanitize_text_field( $page['title'] ),
					'purpose'  => sanitize_text_field( isset( $page['purpose'] ) ? $page['purpose'] : '' ),
					'sections' => array_map( 'sanitize_key', isset( $page['sections'] ) ? (array) $page['sections'] : array() ),
				);
			}
		}

		$id = sanitize_title( sanitize_text_field( $request['page'] ) );

		if ( ! isset( $pages[ $id ] ) ) {
			return new \WP_Error( 'no_page', __( 'This page is not in the plan.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		}

		return self::ai_answer( 'page', Writer::page( (array) $request['brief'], $pages[ $id ], array_values( $pages ) ) );
	}

	public static function ai_text( $request ) {
		return self::ai_answer( 'text', Writer::text( self::string( $request['text'] ), sanitize_key( $request['action'] ), self::string( $request['wish'] ), self::string( $request['about'] ) ) );
	}

	public static function ai_section( $request ) {
		$input = (array) $request->get_json_params();
		$site  = self::unsaved( $input );
		$found = null;

		foreach ( $site['pages'] as $page ) {
			foreach ( $page['sections'] as $item ) {
				if ( isset( $input['section'] ) && $item['id'] === $input['section'] ) {
					$found = $item;
				}
			}
		}
		if ( isset( $input['section'] ) && in_array( $input['section'], array( 'header', 'footer', 'announce' ), true ) ) {
			$found = $site[ $input['section'] ];
		}

		if ( ! empty( $input['section'] ) && ! $found ) {
			return new \WP_Error( 'no_section', __( 'This section does not exist.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
		}

		return self::ai_answer( 'section', Writer::section( $site, isset( $input['wish'] ) ? (string) $input['wish'] : '', $found, isset( $input['kind'] ) ? sanitize_key( $input['kind'] ) : '' ) );
	}

	/**
	 * Steps for a wish about the whole website. The studio carries them out.
	 */
	public static function ai_assist( $request ) {
		$input = (array) $request->get_json_params();
		$talk  = array();

		foreach ( isset( $input['talk'] ) ? array_slice( (array) $input['talk'], -6 ) : array() as $round ) {
			if ( isset( $round['wish'], $round['say'] ) && is_string( $round['wish'] ) && is_string( $round['say'] ) ) {
				$talk[] = array( 'wish' => mb_substr( sanitize_textarea_field( $round['wish'] ), 0, 600 ), 'say' => mb_substr( sanitize_textarea_field( $round['say'] ), 0, 600 ) );
			}
		}

		return self::ai_answer( 'plan', Assistant::plan( self::unsaved( $input ), isset( $input['wish'] ) ? (string) $input['wish'] : '', array( 'page' => isset( $input['page'] ) ? (string) $input['page'] : '', 'section' => isset( $input['section'] ) ? (string) $input['section'] : '' ), $talk, ! empty( $input['review'] ) ) );
	}

	/**
	 * Pages of this site that can be brought into the studio.
	 */
	public static function move_pages() {
		return self::answer( array( 'pages' => \Mantrio\Move\Mover::pages(), 'most' => \Mantrio\Move\Mover::MOST ) );
	}

	public static function move( $request ) {
		$done = \Mantrio\Move\Mover::make( (array) $request['pages'], 'own' === $request['frame'] ? 'own' : 'theme' );

		if ( is_wp_error( $done ) ) {
			return self::fail( $done );
		}
		$done['site'] = self::with_state( $done['site'] );

		return self::answer( $done );
	}

	/**
	 * Facts and texts of a website somebody already has.
	 */
	public static function read( $request ) {
		return self::answer( Reader::read( sanitize_text_field( $request['url'] ) ) );
	}

	public static function ai_seo( $request ) {
		$input = (array) $request->get_json_params();
		$site  = self::unsaved( $input );

		foreach ( $site['pages'] as $page ) {
			if ( isset( $input['page'] ) && $page['id'] === $input['page'] ) {
				return self::ai_answer( 'seo', Writer::seo( $site, $page ) );
			}
		}

		return new \WP_Error( 'no_page', __( 'This page is not here any more.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
	}

	public static function ai_styles( $request ) {
		$input  = (array) $request->get_json_params();
		$styles = Writer::styles( self::unsaved( $input ), isset( $input['wish'] ) ? (string) $input['wish'] : '' );

		return is_wp_error( $styles ) ? self::fail( $styles ) : self::ai_answer( 'styles', array( 'styles' => $styles, 'css' => Styles::css( $styles ) ) );
	}
}
