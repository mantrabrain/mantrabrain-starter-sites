<?php
/**
 * Shows a page of the studio inside the active theme, with its real header, menu and footer, without saving anything.
 *
 * @package Mantrio
 */

namespace Mantrio\Builder;

use Mantrio\Core\Access;
use Mantrio\Core\Bidi;
use Mantrio\Design\Classes;
use Mantrio\Patterns\Library;
use Mantrio\Themes\Registry;

defined( 'ABSPATH' ) || exit;

/**
 * Preview class.
 */
final class Preview {

	const POST_ID = 2147483000;
	const MENU_ID = 2147483001;

	/**
	 * @var array|null
	 */
	private static $site = null;

	/**
	 * @var array|null
	 */
	private static $page = null;

	/**
	 * Page the menu marks as the present one.
	 *
	 * @var string
	 */
	private static $here = '';

	/**
	 * What of the website is shown: nothing for a page of the document, or post or archive for a real one of the site.
	 *
	 * @var string
	 */
	private static $view = '';

	/**
	 * Whether it is shown like the finished page: no marks of the studio, and links that work.
	 *
	 * @var bool
	 */
	private static $plain = false;

	/**
	 * Hooks.
	 */
	public static function hooks() {
		// phpcs:ignore WordPress.Security.NonceVerification -- Checked in start().
		if ( ! is_admin() && ( isset( $_GET['mantrio_preview'] ) || isset( $_GET['mantrio_share'] ) ) ) {
			add_action( 'wp_loaded', array( __CLASS__, 'start' ) );
		}
	}

	/**
	 * Address of a preview.
	 *
	 * @param string $id   Website of the studio, or starter:… for a kit.
	 * @param string $page
	 * @param array  $args
	 * @return string
	 */
	public static function url( $id, $page = '', $args = array() ) {
		return add_query_arg(
			array_merge(
				array(
					'mantrio_preview' => rawurlencode( $id ),
					'mantrio_page'           => $page,
					'mantrio_nonce'          => wp_create_nonce( 'mantrio_preview' ),
				),
				$args
			),
			home_url( '/' )
		);
	}

	/**
	 * @return bool
	 */
	public static function is_on() {
		return null !== self::$site;
	}

	/**
	 * Whether the website brings its own header and footer.
	 *
	 * @return bool
	 */
	public static function is_own() {
		return self::is_on() && 'own' === self::$site['frame'];
	}

	/**
	 * @return string
	 */
	public static function view() {
		return self::$view;
	}

	/**
	 * @return string
	 */
	public static function page_id() {
		return self::$page ? self::$page['id'] : '';
	}

	/**
	 * Address of another page. In the studio only a mark: it opens the page in place of the link.
	 *
	 * @param string $page
	 * @return string
	 */
	private static function to( $page ) {
		if ( ! self::$plain ) {
			return '#mantrio-page:' . $page;
		}

		return Share::url( $page ) ? Share::url( $page ) : self::url( self::$site['id'], $page, array( 'mantrio_plain' => 1 ) + ( empty( $_GET['mantrio_draft'] ) ? array() : array( 'mantrio_draft' => 1 ) ) ); /* phpcs:ignore WordPress.Security.NonceVerification -- Checked in start(). */
	}

	/**
	 * @return array|null
	 */
	public static function document() {
		return self::$site;
	}

	/**
	 * Header or footer.
	 *
	 * @param string $which
	 * @return string
	 */
	public static function part( $which ) {
		$views = array( 'post' => 'posts', 'archive' => 'archives' );
		$item  = Parts::of( self::$site, $which, self::$here, isset( $views[ self::$view ] ) ? $views[ self::$view ] : '' );

		if ( self::$plain ) {
			$html = $item ? self::section( self::$site, $item ) : '';

			if ( 'header' === $which && Places::in_header( Menu::arranged( self::$site ) ) ) {
				Places::close_menu();
			}

			// The launch keeps the places of what changes with each visit, and so does this.
			return \Mantrio\News\Stories::fill( \Mantrio\Shop\Cart::fill( $html ) );
		}

		return $item ? self::section( self::$site, $item ) : self::gap( $which );
	}

	/**
	 * The buttons at the bottom of phones, with their rules.
	 *
	 * @return string
	 */
	public static function bar() {
		return self::buttons( self::$site );
	}

	/**
	 * @param array $site
	 * @return string
	 */
	private static function buttons( $site ) {
		$html = Bar::html( isset( $site[ Bar::PART ] ) ? $site[ Bar::PART ] : null, array( 'facts' => Sites::facts( $site ), 'links' => self::links( $site ) ), ! self::$plain );
		$html = '' === $html ? '' : '<style>' . Bar::css() . '</style>' . $html;

		return self::$plain ? $html : '<div class="mantrio-slot" data-mantrio-section="' . Bar::PART . '" data-mantrio-hide="">' . $html . '</div>';
	}

	/**
	 * The place of a part that is not there yet.
	 *
	 * @param string $which
	 * @return string
	 */
	private static function gap( $which ) {
		return '<div class="mantrio-slot" data-mantrio-section="' . esc_attr( $which ) . '" data-mantrio-hide=""></div>';
	}

	/**
	 * Read what to show and prepare the page.
	 */
	public static function start() {
		// phpcs:ignore WordPress.Security.NonceVerification -- The link has a secret of its own.
		$share = isset( $_GET['mantrio_share'] ) ? sanitize_text_field( wp_unslash( $_GET['mantrio_share'] ) ) : '';

		if ( '' !== $share ) {
			self::$plain = true;
			self::show( Share::open( $share ) );

			return;
		}

		$nonce = isset( $_GET['mantrio_nonce'] ) ? sanitize_key( $_GET['mantrio_nonce'] ) : '';

		if ( ! Access::build() || ! wp_verify_nonce( $nonce, 'mantrio_preview' ) ) {
			wp_die( esc_html__( 'This preview has expired. Reload the studio.', 'mantrabrain-starter-sites' ), '', array( 'response' => 403 ) );
		}

		$id = isset( $_GET['mantrio_preview'] ) ? sanitize_text_field( wp_unslash( $_GET['mantrio_preview'] ) ) : '';

		if ( 0 === strpos( $id, 'starter:' ) ) {
			$kit  = Registry::site( substr( $id, 8 ) );
			$site = $kit && 'kit' === $kit['kind'] ? Sites::from_kit( $kit, self::sample_facts( $kit ) ) : null;

			if ( $site ) {
				\Mantrio\News\Examples::start();
			}
		} else {
			$site    = Sites::get( $id );
			$window  = isset( $_GET['mantrio_draft'] ) ? sanitize_key( $_GET['mantrio_draft'] ) : '';
			$draft   = $site && $window ? Drafts::get( $id, $window ) : null;
			$site    = $draft ? $draft['site'] : $site;
			$version = isset( $_GET['mantrio_version'] ) ? sanitize_key( $_GET['mantrio_version'] ) : '';

			// A look at an earlier version.
			if ( $site && $version ) {
				$site = Versions::get( $id, $version );
			}
		}

		if ( ! $site ) {
			wp_die( esc_html__( 'This website is not here any more.', 'mantrabrain-starter-sites' ), '', array( 'response' => 404 ) );
		}

		self::$plain = ! empty( $_GET['mantrio_plain'] ) && 0 !== strpos( $id, 'starter:' );
		self::show( $site, isset( $_GET['mantrio_view'] ) ? sanitize_key( $_GET['mantrio_view'] ) : '' );
	}

	/**
	 * Take the place of the page of this request.
	 *
	 * @param array  $site
	 * @param string $view
	 */
	private static function show( $site, $view = '' ) {
		// phpcs:ignore WordPress.Security.NonceVerification -- Checked in start().
		$want = isset( $_GET['mantrio_page'] ) ? sanitize_key( $_GET['mantrio_page'] ) : '';
		$page = $site['pages'][0];

		foreach ( $site['pages'] as $row ) {
			if ( $row['id'] === $want || ( ! $want && $row['home'] ) ) {
				$page = $row;
				break;
			}
		}

		self::$site = $site;
		self::$page = $page;
		self::$here = $page['id'];

		// Words, direction and style sheets as after the launch.
		Language::start( Language::of( $site, 'post' === $view || 'archive' === $view ? null : $page ) );

		// The launch writes sample articles where there are none.
		if ( self::$plain && ! \Mantrio\News\Stories::count() ) {
			\Mantrio\News\Examples::start();
		}

		// Plugins that put files together or delay scripts leave the draft alone: it changes all the time.
		foreach ( array( 'DONOTCACHEPAGE', 'DONOTMINIFY', 'DONOTROCKETOPTIMIZE' ) as $name ) {
			if ( ! defined( $name ) ) {
				define( $name, true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.VariableConstantNameFound -- Names that cache plugins read.
			}
		}
		add_filter( 'autoptimize_filter_noptimize', '__return_true' );
		do_action( 'litespeed_disable_all', 'preview of a draft' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- A hook of LiteSpeed Cache.
		nocache_headers();
		add_action( 'template_redirect', array( __CLASS__, 'let_in' ), 0 );
		add_action( 'template_include', array( __CLASS__, 'let_in' ), 999 );

		add_filter( 'show_admin_bar', '__return_false' );
		add_filter( 'redirect_canonical', '__return_false' );
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
		add_filter( 'mantrio_current_styles', array( __CLASS__, 'styles' ) );
		add_filter( 'pre_option_blogname', array( __CLASS__, 'name' ) );
		add_filter( 'pre_option_blogdescription', array( __CLASS__, 'tagline' ) );

		// An article or a category as they are, in the design that is not launched yet.
		if ( in_array( $view, array( 'post', 'archive' ), true ) ) {
			self::$view = $view;
			self::$here = '';
			add_filter( 'request', array( \Mantrio\News\Article::class, 'example' ) );

			return;
		}

		$post = self::post();
		wp_cache_set( self::POST_ID, $post, 'posts' );
		add_action(
			'shutdown',
			static function () {
				wp_cache_delete( self::POST_ID, 'posts' );
			}
		);

		add_filter( 'should_load_separate_core_block_assets', '__return_false' );
		add_filter( 'should_load_block_assets_on_demand', '__return_false' );
		// A section for the shop may come later, when the page is long there.
		add_action(
			'wp_enqueue_scripts',
			static function () {
				foreach ( array( 'ambikly-storefront', 'woocommerce-general', 'woocommerce-layout', 'woocommerce-smallscreen', 'wc-blocks-style' ) as $handle ) {
					wp_enqueue_style( $handle );
				}
			},
			50
		);
		add_action( 'parse_query', array( __CLASS__, 'query' ) );
		add_filter( 'posts_pre_query', array( __CLASS__, 'posts' ), 10, 2 );
		add_filter( 'theme_mod_nav_menu_locations', array( __CLASS__, 'locations' ) );
		add_filter( 'wp_get_nav_menu_object', array( __CLASS__, 'menu' ), 10, 2 );
		add_filter( 'wp_get_nav_menu_items', array( __CLASS__, 'menu_items' ), 10, 2 );
		add_filter( 'render_block_data', array( __CLASS__, 'navigation' ), 10, 2 );
		if ( ! self::$plain ) {
			// What is typed in the page goes back as it stands there.
			remove_filter( 'render_block_core/paragraph', array( \Mantrio\Patterns\Glue::class, 'mail' ) );
		}
		add_filter( 'pre_option_show_on_front', array( __CLASS__, 'show_on_front' ) );
		add_filter( 'pre_option_page_on_front', array( __CLASS__, 'page_on_front' ) );
		add_filter( 'pre_option_page_for_posts', '__return_zero' );
	}

	/**
	 * Security plugins forbid that a page is shown inside of another. The studio of the same site may do it: everybody else
	 * stays outside, and all other pages keep their rules.
	 *
	 * @param string $template
	 * @return string
	 */
	public static function let_in( $template = '' ) {
		if ( headers_sent() ) {
			return $template;
		}

		$has = false;
		foreach ( headers_list() as $header ) {
			list( $name, $value ) = explode( ':', $header, 2 ) + array( '', '' );

			if ( 'content-security-policy' === strtolower( trim( $name ) ) && false !== stripos( $value, 'frame-ancestors' ) ) {
				header( trim( $name ) . ': ' . trim( preg_replace( '/frame-ancestors[^;,]*/i', "frame-ancestors 'self'", $value ) ) );
				$has = true;
			}
		}
		// Browsers follow this one before X-Frame-Options, which the server itself may add later.
		if ( ! $has ) {
			header( "Content-Security-Policy: frame-ancestors 'self'", false );
		}
		header( 'X-Frame-Options: SAMEORIGIN' );

		return $template;
	}

	/**
	 * A look at a starter shows a finished website, not the places where facts are missing.
	 *
	 * @param array $kit
	 * @return array
	 */
	private static function sample_facts( $kit ) {
		return array(
			'name'    => get_bloginfo( 'name' ),
			'tagline' => isset( $kit['line'] ) && is_string( $kit['line'] ) ? $kit['line'] : '',
			'phone'   => '+1 555 0100',
			'email'   => 'hello@example.com',
			'address' => "12 Main Street\nExample Town",
			'hours'   => __( 'Monday to Friday, 9 to 17', 'mantrabrain-starter-sites' ),
		);
	}

	/**
	 * Only the main query shows the page.
	 *
	 * @param \WP_Query $query
	 */
	public static function query( $query ) {
		if ( ! $query->is_main_query() ) {
			return;
		}

		$query->init_query_flags();
		$query->is_page           = true;
		$query->is_singular       = true;
		$query->queried_object    = self::post();
		$query->queried_object_id = self::POST_ID;
		$query->set( 'page_id', self::POST_ID );
	}

	/**
	 * @param array|null $posts
	 * @param \WP_Query  $query
	 * @return array|null
	 */
	public static function posts( $posts, $query ) {
		if ( ! $query->is_main_query() ) {
			return $posts;
		}

		$query->found_posts   = 1;
		$query->max_num_pages = 1;

		return array( self::post() );
	}

	/**
	 * A page that is not in the database.
	 *
	 * @return \WP_Post
	 */
	private static function post() {
		static $post = null;

		if ( null === $post ) {
			$now  = current_time( 'mysql' );
			$post = new \WP_Post(
				(object) array(
					'ID'                => self::POST_ID,
					'post_author'       => get_current_user_id(),
					'post_date'         => $now,
					'post_date_gmt'     => $now,
					'post_modified'     => $now,
					'post_modified_gmt' => $now,
					'post_title'        => self::$page['title'],
					'post_name'         => self::$page['slug'],
					'post_content'      => '',
					'post_status'       => 'publish',
					'post_type'         => 'page',
					'comment_status'    => 'closed',
					'ping_status'       => 'closed',
					'filter'            => 'raw',
				)
			);
		}

		return $post;
	}

	/**
	 * @return array
	 */
	public static function styles() {
		return array_merge( self::$site['styles'], array( 'whole_site' => ! empty( self::$site['styles']['whole_site'] ) ) );
	}

	/**
	 * @return string|false
	 */
	public static function name() {
		return esc_html( Sites::facts( self::$site )['name'] );
	}

	/**
	 * @param mixed $value
	 * @return mixed
	 */
	public static function tagline( $value ) {
		return '' !== self::$site['facts']['tagline'] ? esc_html( self::$site['facts']['tagline'] ) : $value;
	}

	/**
	 * @param mixed $value
	 * @return mixed
	 */
	public static function show_on_front( $value ) {
		return self::$page['home'] ? 'page' : $value;
	}

	/**
	 * @param mixed $value
	 * @return mixed
	 */
	public static function page_on_front( $value ) {
		return self::$page['home'] ? self::POST_ID : $value;
	}

	/*
	 * Menu of the website, in the look of the theme.
	 */

	/**
	 * @param mixed $locations
	 * @return array
	 */
	public static function locations( $locations ) {
		$locations = is_array( $locations ) ? $locations : array();
		$spot      = Composer::menu_spot();

		if ( $spot && 'site' === self::$site['scope'] ) {
			$locations[ $spot ] = self::MENU_ID;
		}

		return $locations;
	}

	/**
	 * @param mixed $object
	 * @param mixed $menu
	 * @return mixed
	 */
	public static function menu( $object, $menu ) {
		if ( self::MENU_ID !== ( is_object( $menu ) ? (int) $menu->term_id : (int) $menu ) ) {
			return $object;
		}

		return new \WP_Term(
			(object) array(
				'term_id'          => self::MENU_ID,
				'name'             => self::$site['title'],
				'slug'             => 'mantrio-preview',
				'term_group'       => 0,
				'term_taxonomy_id' => self::MENU_ID,
				'taxonomy'         => 'nav_menu',
				'description'      => '',
				'parent'           => 0,
				'count'            => count( self::$site['pages'] ),
			)
		);
	}

	/**
	 * @param array  $items
	 * @param object $menu
	 * @return array
	 */
	public static function menu_items( $items, $menu ) {
		if ( self::MENU_ID !== (int) $menu->term_id ) {
			return $items;
		}

		$items = array();

		foreach ( Menu::flat( self::tree( self::$site ) ) as $i => $item ) {
			$is_here = $item['id'] === self::$page['id'];
			$items[] = new \WP_Post(
				(object) array(
					'ID'               => self::MENU_ID + 1 + $i,
					'db_id'            => self::MENU_ID + 1 + $i,
					'menu_item_parent' => $item['parent'] < 0 ? '0' : (string) ( self::MENU_ID + 1 + $item['parent'] ),
					'post_parent'      => 0,
					'object_id'        => (string) ( $is_here ? self::POST_ID : self::MENU_ID + 1 + $i ),
					'object'           => 'custom',
					'type'             => 'custom',
					'type_label'       => '',
					'title'            => $item['title'],
					'url'              => '' === $item['url'] ? '#' : $item['url'],
					'target'           => '',
					'attr_title'       => '',
					'description'      => $item['note'],
					'classes'          => array_values( array_filter( array( $is_here ? 'current-menu-item' : '', $item['items'] ? 'menu-item-has-children' : '' ) ) ),
					'xfn'              => '',
					'menu_order'       => $i + 1,
					'post_type'        => 'nav_menu_item',
					'post_status'      => 'publish',
					'post_title'       => $item['title'],
					'post_content'     => '',
					'post_excerpt'     => '',
					'filter'           => 'raw',
				)
			);
		}

		return $items;
	}

	/**
	 * The menu of a block theme, when its header shows the newest menu.
	 *
	 * @param array $block
	 * @param array $source
	 * @return array
	 */
	public static function navigation( $block, $source ) {
		if ( 'core/navigation' !== $block['blockName'] || ! empty( $block['attrs']['ref'] ) || 'site' !== self::$site['scope'] || ! empty( $source['innerBlocks'] ) ) {
			return $block;
		}

		$block['innerBlocks']  = Menu::blocks( self::tree( self::$site ) );
		$block['innerContent'] = array_fill( 0, count( $block['innerBlocks'] ), null );

		return $block;
	}

	/*
	 * Sections.
	 */

	/**
	 * The menu with addresses of the preview.
	 *
	 * @param array $site
	 * @return array[]
	 */
	private static function tree( $site ) {
		$site  = Menu::arranged( $site );
		$pages = array();

		foreach ( $site['pages'] as $page ) {
			if ( $page['menu'] ) {
				$pages[ $page['id'] ] = array( 'id' => $page['id'], 'title' => $page['title'], 'url' => self::to( $page['id'] ), 'here' => $page['id'] === self::$here );
			}
		}

		return Menu::tree( isset( $site['menu'] ) ? $site['menu'] : array(), $pages, array( 'facts' => Sites::facts( $site ), 'links' => self::links( $site ) ), ! self::$plain );
	}

	/**
	 * Links between the pages; the studio opens the page in place of a link.
	 *
	 * @param array $site
	 * @return string[]
	 */
	private static function links( $site ) {
		$links = array();

		foreach ( $site['pages'] as $page ) {
			$links[ $page['id'] ]   = self::to( $page['id'] );
			$links[ $page['slug'] ] = $links[ $page['id'] ];
		}

		return $links;
	}

	/**
	 * One section, with the marks the studio needs.
	 *
	 * @param array $site
	 * @param array $item
	 * @param bool  $mark
	 * @return string
	 */
	public static function section( $site, $item, $mark = true ) {
		$mark   = $mark && ! self::$plain;
		$design = isset( $item['design'] ) ? $item['design'] : array();
		$hidden = isset( $design['hide'] ) ? $design['hide'] : array();

		// The studio shows everything, and says what visitors do not see.
		if ( ! self::$plain ) {
			$design['hide'] = array();
			unset( $design['when'] );
		}

		$menu = isset( Frame::PARTS[ $item['id'] ] ) ? self::tree( $site ) : array();

		$home = current( wp_list_filter( $site['pages'], array( 'home' => true ) ) );
		$html = Library::render(
			$item['section'],
			$item['data'],
			$design,
			array(
				'facts'  => Sites::facts( $site ),
				'links'  => self::links( $site ),
				'styles' => $site['styles'],
				'mark'   => $mark,
				'here'   => self::$plain ? (string) self::$here : null,
				'frame'  => Frame::context( $menu, Sites::facts( $site )['name'], $home ? self::to( $home['id'] ) : '' ),
			)
		);

		$css = Classes::css( $html );
		\Mantrio\Design\Styles::is_given( $html );

		if ( self::$plain ) {
			// Nothing around it, so that it looks exactly as after the launch. The note says which section follows.
			return '<!--mantrio-part:' . esc_html( $item['id'] ) . '-->' . \Mantrio\Patterns\Glue::mail( Bidi::fix( do_shortcode( do_blocks( $html ) ) ) ) . ( $css ? '<style>' . $css . '</style>' : '' );
		}

		return '<div class="mantrio-slot" data-mantrio-section="' . esc_attr( $item['id'] ) . '" data-mantrio-hide="' . esc_attr( implode( ' ', $hidden ) ) . '">' . Bidi::fix( Library::show_marks( do_shortcode( do_blocks( $html ) ) ) ) . ( $css ? '<style>' . $css . '</style>' : '' ) . '</div>';
	}

	/**
	 * The page.
	 *
	 * @return string
	 */
	public static function content() {
		$html = '';

		foreach ( self::$page['sections'] as $item ) {
			$html .= self::section( self::$site, $item );
		}

		return $html;
	}

	/**
	 * Sections for the studio, after a change.
	 *
	 * @param array   $site
	 * @param array[] $items
	 * @param string  $here  Page they stand on.
	 * @return array html by id, css.
	 */
	public static function parts( $site, $items, $here = '' ) {
		$page = current( wp_list_filter( $site['pages'], array( 'id' => $here ) ) );

		return Language::draw(
			$site,
			$page ? $page : null,
			static function () use ( $site, $items, $here ) {
				return self::draw( $site, $items, $here );
			}
		);
	}

	/**
	 * @param array   $site
	 * @param array[] $items
	 * @param string  $here
	 * @return array
	 */
	private static function draw( $site, $items, $here ) {
		self::$here = $here;
		$html       = array();

		foreach ( $items as $item ) {
			if ( Bar::PART === $item['id'] ) {
				$html[ Bar::PART ] = self::buttons( $site );
				continue;
			}
			if ( isset( $item['section'] ) ) {
				\Mantrio\News\Stories::warm( array( __CLASS__, 'section' ), $site, $item, $here );
			}
			$html[ $item['id'] ] = isset( $item['section'] ) ? self::section( $site, $item ) : self::gap( $item['id'] );
		}

		$css = function_exists( 'wp_style_engine_get_stylesheet_from_context' ) ? wp_style_engine_get_stylesheet_from_context( 'block-supports', array( 'prettify' => false ) ) : '';

		// Older versions of WordPress only count the names of layouts, and would start again with 1.
		$tag = 'wp-container-r' . wp_rand( 1000, 999999 ) . '-';

		foreach ( $html as $id => $part ) {
			$html[ $id ] = str_replace( 'wp-container-', $tag, $part );
		}

		return array(
			'html' => $html,
			'css'  => str_replace( 'wp-container-', $tag, $css ),
		);
	}
}
