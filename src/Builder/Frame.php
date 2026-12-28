<?php
/**
 * Header, footer and page of a website that does not need the theme.
 *
 * A launched website brings its own header and footer. Its pages then load nothing of the theme, and when the owner wants
 * it, posts, archives, the search and the shop follow. Everything is drawn once at the launch; a visit reads one option.
 *
 * @package Mantrio
 */

namespace Mantrio\Builder;

use Mantrio\Core\Bidi;
use Mantrio\Core\Settings;
use Mantrio\Partners\Partners;
use Mantrio\Shop\Cart;
use Mantrio\Design\Styles;
use Mantrio\Patterns\Library;
use Mantrio\Themes\Registry;

defined( 'ABSPATH' ) || exit;

/**
 * Frame class.
 */
final class Frame {

	const OPTION = 'mantrio_frame';
	const META   = '_mantrio_frame';

	/** Drawings kept for one website. */
	const LANGUAGES = 6;

	/** Place of the links to other languages. Where they lead is only known at the visit. */
	const LANGUAGE = '<!--mantrio:languages-->';

	const PARTS  = array(
		'header' => 'top-bar',
		'footer' => 'bottom-columns',
	);

	/**
	 * Whether this request already prints the own header.
	 *
	 * @var bool
	 */
	private static $is_open = false;

	/**
	 * Whether this page does without the theme.
	 *
	 * @var bool
	 */
	private static $has_left = false;

	/**
	 * Folders of the theme while the own header or footer takes its place.
	 *
	 * @var array
	 */
	private static $folders = array();

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'init', array( __CLASS__, 'register_meta' ) );
		add_filter( 'template_include', array( __CLASS__, 'template' ), 100 ); // After Yatra and Sikshya, which name their templates at 99.
		add_filter( 'pre_render_block', array( __CLASS__, 'template_part' ), 10, 2 );
		add_filter( 'render_block_core/query-pagination-previous', array( __CLASS__, 'arrow' ) );
		add_filter( 'render_block_core/query-pagination-next', array( __CLASS__, 'arrow' ) );

		foreach ( array( 'save_post_page', 'deleted_post', 'permalink_structure_changed', 'edit_attachment', 'update_option_woocommerce_cart_page_id', 'update_option_ambikly_settings_pages', 'pll_save_post', 'wpml_translation_update' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'forget' ), 10, 0 );
		}
	}

	/**
	 * Only the launch writes it.
	 */
	public static function register_meta() {
		register_post_meta( 'page', self::META, array( 'type' => 'string', 'single' => true, 'show_in_rest' => false, 'auth_callback' => '__return_false' ) );
	}

	/*
	 * Document.
	 */

	/**
	 * Header or footer of a website, checked.
	 *
	 * @param string $which  header or footer.
	 * @param mixed  $input
	 * @param mixed  $stored What is stored; kept while the plugin of its layout is off.
	 * @return array
	 */
	public static function clean( $which, $input, $stored = null ) {
		$input   = is_array( $input ) ? $input : array();
		$slug    = isset( $input['section'] ) ? sanitize_key( $input['section'] ) : self::PARTS[ $which ];
		$section = Library::get( $slug );

		if ( ! $section || ! isset( $section['frame'] ) || $which !== $section['frame'] ) {
			if ( is_array( $stored ) && isset( $stored['section'] ) && $stored['section'] === $slug ) {
				return $stored;
			}

			$slug    = self::PARTS[ $which ];
			$section = Library::get( $slug );
			$input   = array();
		}

		return array(
			'id'      => $which,
			'section' => $slug,
			'data'    => Library::clean_data( isset( $input['data'] ) ? $input['data'] : array(), $section['fields'], ! isset( $input['data'] ) || ! empty( $input['fill'] ) ),
			'design'  => Library::clean_design( isset( $input['design'] ) ? $input['design'] : array(), $section ),
			'sample'  => false,
		);
	}

	/*
	 * Drawing.
	 */

	/**
	 * What header and footer have to know beside their own fields.
	 *
	 * @param array[] $menu Entries of Menu::tree().
	 * @param string  $name Name of the business.
	 * @param string  $home
	 * @return array
	 */
	public static function context( $menu, $name, $home = '' ) {
		return array(
			'menu' => $menu,
			'site' => $name,
			'home' => $home ? $home : home_url( '/' ),
			'cart' => self::cart(),
			'account' => Partners::account(),
		);
	}

	/**
	 * Cart of the shop plugin.
	 *
	 * @return string
	 */
	public static function cart() {
		$url = '';

		if ( function_exists( 'wc_get_cart_url' ) ) {
			$url = wc_get_cart_url();
		} else {
			$url = Sites::ambikly_page( 'cart' );
		}

		return (string) apply_filters( 'mantrio_cart_url', $url );
	}

	/**
	 * Name and icon of a network, by its address.
	 *
	 * @param string $url
	 * @return string[]
	 */
	public static function social( $url ) {
		$name = self::service( $url );
		$host = preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) );

		if ( ! function_exists( 'block_core_social_link_services' ) ) {
			return array( $host, '' );
		}

		$service = block_core_social_link_services( $name );
		$service = $service ? $service : block_core_social_link_services( 'chain' );

		return array( 'chain' === $name ? $host : $service['name'], $service['icon'] );
	}

	/**
	 * Name WordPress has for the network of an address.
	 *
	 * @param string $url
	 * @return string
	 */
	public static function service( $url ) {
		$host  = preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) );
		$names = array( 'facebook.com' => 'facebook', 'fb.com' => 'facebook', 'instagram.com' => 'instagram', 'x.com' => 'x', 'twitter.com' => 'x', 'linkedin.com' => 'linkedin', 'youtube.com' => 'youtube', 'youtu.be' => 'youtube', 'tiktok.com' => 'tiktok', 'wa.me' => 'whatsapp', 'whatsapp.com' => 'whatsapp', 't.me' => 'telegram', 'pinterest.com' => 'pinterest', 'github.com' => 'github', 'threads.net' => 'threads', 'threads.com' => 'threads', 'bsky.app' => 'bluesky', 'vimeo.com' => 'vimeo', 'behance.net' => 'behance', 'dribbble.com' => 'dribbble', 'medium.com' => 'medium', 'reddit.com' => 'reddit', 'snapchat.com' => 'snapchat', 'spotify.com' => 'spotify', 'soundcloud.com' => 'soundcloud', 'tripadvisor.com' => 'tripadvisor', 'yelp.com' => 'yelp', 'discord.gg' => 'discord', 'discord.com' => 'discord', 'mastodon.social' => 'mastodon', 'patreon.com' => 'patreon', 'twitch.tv' => 'twitch' );
		$name  = 'chain';

		foreach ( $names as $domain => $service ) {
			if ( $host === $domain || substr( $host, -strlen( $domain ) - 1 ) === '.' . $domain ) {
				$name = $service;
			}
		}

		return $name;
	}

	/**
	 * The page in the language of this visit, when Polylang or WPML knows one that is public.
	 *
	 * @param int $id
	 * @return int
	 */
	private static function translated( $id ) {
		$other = function_exists( 'pll_get_post' ) ? pll_get_post( $id ) : apply_filters( 'wpml_object_id', $id, 'page', true );

		return $other && (int) $other !== (int) $id && 'publish' === get_post_status( $other ) ? (int) $other : (int) $id;
	}

	/**
	 * Header and footer of a launched website.
	 *
	 * @param array $frame Entry of the option.
	 * @return array
	 */
	private static function draw( $frame ) {
		$menu  = array();
		$links = array();

		foreach ( $frame['pages'] as $page ) {
			if ( 'publish' !== get_post_status( $page['post_id'] ) ) {
				continue;
			}

			$post_id                = self::translated( $page['post_id'] );
			$url                    = get_permalink( $post_id );
			$links[ $page['id'] ]   = $url;
			$links[ $page['slug'] ] = $url;

			if ( $page['menu'] ) {
				// Titles changed in the block editor count, too.
				$menu[ $page['id'] ] = array( 'id' => $post_id, 'title' => html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' ), 'url' => $url, 'here' => false );
			}
		}

		$context = array( 'facts' => $frame['facts'], 'links' => $links, 'styles' => $frame['styles'] );
		$menu    = Menu::tree( isset( $frame['menu'] ) ? $frame['menu'] : array(), $menu, $context );
		$context['frame'] = self::context( $menu, $frame['facts']['name'], function_exists( 'pll_home_url' ) ? (string) pll_home_url() : '' );
		$html    = array();

		foreach ( array( 'header', 'footer' ) as $which ) {
			$html[ $which ] = Library::render( $frame[ $which ]['section'], $frame[ $which ]['data'], $frame[ $which ]['design'], $context );
		}
		foreach ( isset( $frame['parts'] ) ? $frame['parts'] : array() as $part ) {
			$html[ 'part-' . $part['key'] ] = Library::render( $part['section'], $part['data'], $part['design'], $context );
		}

		if ( Places::in_header( $frame ) ) {
			$html['places'] = true;
		}

		return $html;
	}

	/**
	 * Language of this visit. Some plugins for languages give each one its own home address, and two languages that are not
	 * installed have the same locale.
	 *
	 * @return string
	 */
	public static function language() {
		return get_locale() . ( Language::is_own() ? ' ' . Language::spoken() : '' ) . ' ' . md5( home_url( '/' ) );
	}

	/**
	 * What the drawn parts depend on beside their document.
	 *
	 * @return string
	 */
	private static function stamp() {
		return md5( implode( '|', array( MANTRIO_VERSION, get_option( 'home' ), get_option( 'permalink_structure' ), wp_date( 'Y' ), \Mantrio\Shop\Shop::active(), Partners::stamp(), Partners::account() ) ) );
	}

	/**
	 * Draw again at the next visit.
	 */
	public static function forget() {
		$all = get_option( self::OPTION );

		if ( is_array( $all ) && ! empty( $all['stamp'] ) ) {
			self::change(
				static function ( $now ) {
					$now['stamp'] = '';

					return $now;
				}
			);
		}
	}

	/**
	 * Change what visitors see. A visit that draws, and somebody who saves, may do so while a launch goes on.
	 *
	 * @param callable $change Gets the whole option as it is now and returns it.
	 */
	public static function change( $change ) {
		Settings::alone(
			array( self::OPTION ),
			static function () use ( $change ) {
				$all = get_option( self::OPTION );
				$all = is_array( $all ) ? $all : array();

				update_option( self::OPTION, call_user_func( $change, $all + array( 'everywhere' => '', 'sites' => array(), 'stamp' => '' ) ), true );
			}
		);
	}

	/**
	 * Keep header and footer of a website for the visitors.
	 *
	 * @param array     $site       Document, launched.
	 * @param bool|null $everywhere Also around posts, archives and the shop. Null leaves that as it is.
	 */
	public static function save( $site, $everywhere ) {
		foreach ( $site['pages'] as $page ) {
			if ( $page['post_id'] ) {
				update_post_meta( $page['post_id'], self::META, 'own' === $site['frame'] ? $site['id'] : 'theme' );
			}
		}

		self::change(
			static function ( $all ) use ( $site, $everywhere ) {
				return self::put( $all, $site, $everywhere );
			}
		);
	}

	/**
	 * Whether a website of the studio stands around the posts, the archives and the shop, in place of the theme.
	 *
	 * @return bool
	 */
	public static function covers_theme() {
		$all    = get_option( self::OPTION );
		$styles = get_option( \Mantrio\Design\Styles::OPTION );

		return ( is_array( $all ) && ( ! empty( $all['everywhere'] ) || array_filter( array_column( ( isset( $all['notices'] ) ? $all['notices'] : array() ) + ( isset( $all['bars'] ) ? $all['bars'] : array() ), 'everywhere' ) ) ) ) || ( is_array( $styles ) && ! empty( $styles['whole_site'] ) );
	}

	/**
	 * Give posts, archives and the shop back to the theme. The pages of the websites keep their own header and footer.
	 *
	 * @return bool Whether there was something to give back.
	 */
	public static function uncover_theme() {
		if ( ! self::covers_theme() ) {
			return false;
		}

		self::change(
			static function ( $all ) {
				$all['everywhere'] = '';
				$all['stamp']      = '';

				foreach ( isset( $all['notices'] ) ? $all['notices'] : array() as $id => $row ) {
					$all['notices'][ $id ]['everywhere'] = false;
				}
				foreach ( isset( $all['bars'] ) ? $all['bars'] : array() as $id => $row ) {
					$all['bars'][ $id ]['everywhere'] = false;
				}

				return $all;
			}
		);

		$styles = get_option( \Mantrio\Design\Styles::OPTION );

		if ( is_array( $styles ) && ! empty( $styles['whole_site'] ) ) {
			$styles['whole_site'] = false;
			update_option( \Mantrio\Design\Styles::OPTION, $styles, true );
		}

		return true;
	}

	/**
	 * @param array     $all
	 * @param array     $site
	 * @param bool|null $everywhere
	 * @return array
	 */
	private static function put( $all, $site, $everywhere ) {
		$now  = isset( $all['sites'][ $site['id'] ] ) ? $all['sites'][ $site['id'] ] : null;
		$site = Menu::arranged( $site );

		if ( 'own' === $site['frame'] ) {
			$all['sites'][ $site['id'] ] = array(
				'header' => $site['header'],
				'footer' => $site['footer'],
				'facts'  => Sites::facts( $site ),
				'styles' => $site['styles'],
				'type'   => $site['type'],
				'parts'  => isset( $site['parts'] ) ? $site['parts'] : array(),
				'areas'  => isset( $site['areas'] ) ? $site['areas'] : array(),
				'menu'   => isset( $site['menu'] ) ? $site['menu'] : array(),
				'articles' => \Mantrio\News\Article::clean( isset( $site['articles'] ) ? $site['articles'] : array() ),
				'pages'  => array_map(
					static function ( $page ) {
						return array_intersect_key( $page, array_flip( array( 'id', 'slug', 'menu', 'post_id', 'header', 'footer' ) ) );
					},
					$site['pages']
				),
			);

			// Articles and the shop within this header and footer speak its language, too.
			$all['sites'][ $site['id'] ] += empty( $site['language'] ) ? array() : array( 'language' => $site['language'] );

			if ( null === $everywhere && $all['everywhere'] === $site['id'] && $now ) {
				// The header and the footer of the whole site are no matter for somebody who only writes pages.
				unset( $all['sites'][ $site['id'] ]['language'] );
				$all['sites'][ $site['id'] ] = array_merge( $all['sites'][ $site['id'] ], array_intersect_key( $now, array_flip( array( 'header', 'footer', 'facts', 'styles', 'menu', 'parts', 'areas', 'language' ) ) ) );
			}
		} elseif ( null !== $everywhere || $all['everywhere'] !== $site['id'] ) {
			unset( $all['sites'][ $site['id'] ] );
		}

		if ( $everywhere && 'own' === $site['frame'] ) {
			$all['everywhere'] = $site['id'];
		} elseif ( null !== $everywhere && $all['everywhere'] === $site['id'] ) {
			$all['everywhere'] = '';
		}

		// Websites whose pages were all deleted. Every visit loads this option.
		foreach ( array_diff( array_keys( $all['sites'] ), array( $site['id'], $all['everywhere'] ) ) as $id ) {
			if ( ! array_filter( array_filter( array_column( $all['sites'][ $id ]['pages'], 'post_id' ) ), 'get_post' ) ) {
				unset( $all['sites'][ $id ], $all['notices'][ $id ], $all['bars'][ $id ] );
			}
		}

		$all['stamp'] = '';

		return $all;
	}

	/*
	 * Visitors.
	 */

	/**
	 * The website whose header and footer this request shows.
	 *
	 * @return string
	 */
	private static function site_id() {
		static $id = null;

		if ( null !== $id || ! did_action( 'wp' ) ) {
			return (string) $id;
		}

		$id  = '';
		$all = \Mantrio\Core\Settings::loaded( self::OPTION );

		if ( is_array( $all ) && $all['sites'] ) {
			$own = is_page() ? (string) get_post_meta( get_queried_object_id(), self::META, true ) : '';

			if ( isset( $all['sites'][ $own ] ) ) {
				$id = Canvas::is_canvas() ? $own : $all['everywhere'];
			} elseif ( 'theme' !== $own && isset( $all['sites'][ $all['everywhere'] ] ) ) {
				$id = $all['everywhere'];
			}

			// Entries of a list stand in the website that shows the list.
			$id = (string) apply_filters( 'mantrio_frame_site', $id, $all['sites'] );
		}

		return $id;
	}

	/**
	 * Something the launch has kept about the website of this request.
	 *
	 * @param string $name type or articles.
	 * @return mixed
	 */
	public static function about( $name ) {
		$site = Preview::document();

		if ( ! $site ) {
			$all  = get_option( self::OPTION );
			$id   = self::site_id();
			$site = $id && isset( $all['sites'][ $id ] ) ? $all['sites'][ $id ] : array();
		}

		return isset( $site[ $name ] ) ? $site[ $name ] : null;
	}

	/**
	 * Whether this request has the own header and footer.
	 *
	 * @return bool
	 */
	public static function is_own() {
		return Preview::is_on() ? Preview::is_own() : '' !== self::site_id();
	}

	/**
	 * @param string $which header or footer.
	 * @return string
	 */
	public static function html( $which ) {
		if ( Preview::is_on() ) {
			return Preview::part( $which );
		}

		$id  = self::site_id();
		$all = get_option( self::OPTION );

		if ( ! $id ) {
			return '';
		}

		// Each language has its own drawing, so that a visitor of another one does not make the first one draw again.
		$locale = self::language();
		$is_new = false;
		$is_old = empty( $all['stamp'] ) || self::stamp() !== $all['stamp'];

		if ( $is_old || ! isset( $all['sites'][ $id ]['html'][ $locale ] ) ) {
			foreach ( $all['sites'] as $key => $frame ) {
				$drawn                        = $is_old || ! isset( $frame['html'] ) ? array() : $frame['html'];
				$all['sites'][ $key ]['html'] = array( $locale => self::draw( $frame ) ) + $drawn;
			}
			$all['stamp'] = self::stamp();
			$is_new       = true;
		}

		// Every visit loads the option, so it holds only a few languages. Others are drawn when they are asked for.
		if ( $is_new && count( $all['sites'][ $id ]['html'] ) <= self::LANGUAGES ) {
			self::change(
				static function ( $now ) use ( $all ) {
					$plain = static function ( $sites ) {
						return array_map(
							static function ( $frame ) {
								unset( $frame['html'] );

								return $frame;
							},
							$sites
						);
					};

					// Another launch was faster: what was drawn here is old.
					return $plain( $now['sites'] ) === $plain( $all['sites'] ) ? array_merge( $now, array( 'sites' => $all['sites'], 'stamp' => $all['stamp'] ) ) : $now;
				}
			);
		}

		$here = is_page() ? get_queried_object_id() : 0;
		$page = false;
		foreach ( $here ? $all['sites'][ $id ]['pages'] : array() as $one ) {
			if ( $here === (int) $one['post_id'] || $here === self::translated( $one['post_id'] ) ) {
				$page = $one;
				break;
			}
		}
		// The pages of the website are no "other pages": without a choice of their own they take the standard.
		$key  = Parts::key( $all['sites'][ $id ], $which, $page ? $page['id'] : '', $page ? '' : Parts::area() );

		if ( Parts::NONE === $key ) {
			return '';
		}

		$name = $key && isset( $all['sites'][ $id ]['html'][ $locale ][ 'part-' . $key ] ) ? 'part-' . $key : $which;
		$html = isset( $all['sites'][ $id ]['html'][ $locale ][ $name ] ) ? $all['sites'][ $id ]['html'][ $locale ][ $name ] : '';

		if ( 'header' === $which && ! empty( $all['sites'][ $id ]['html'][ $locale ]['places'] ) ) {
			Places::close_menu();
		}

		$here = is_category() ? 'topic-' . get_queried_object_id() : $here;
		$html = $here ? str_replace( 'data-mantrio-nav="' . $here . '"', 'aria-current="page"', $html ) : $html;
		$link = $here ? get_permalink( $here ) : ( function_exists( 'is_shop' ) && is_shop() ? wc_get_page_permalink( 'shop' ) : '' );

		// Links beside the pages of the website, for example to the shop.
		$html = $link ? str_replace( '<li><a href="' . esc_url( $link ) . '">', '<li><a href="' . esc_url( $link ) . '" aria-current="page">', $html ) : $html;

		if ( false !== strpos( $html, self::LANGUAGE ) ) {
			$html = str_replace( self::LANGUAGE, self::languages(), $html );
		}

		$html = \Mantrio\Blocks\Data::fill( \Mantrio\News\Stories::fill( Cart::fill( $html ) ) );

		// A form in the footer is a block.
		return \Mantrio\Patterns\Glue::mail( Bidi::fix( false === strpos( $html, '<!-- wp:' ) ? $html : do_blocks( $html ) ) );
	}

	/**
	 * Links to this page in the other languages, from Polylang or WPML.
	 *
	 * @param bool $is_sample For the studio: show how it looks when there is no such plugin.
	 * @return string
	 */
	public static function languages( $is_sample = false ) {
		$rows = array();

		if ( function_exists( 'pll_the_languages' ) ) {
			foreach ( (array) pll_the_languages( array( 'raw' => 1, 'hide_if_empty' => 0 ) ) as $row ) {
				$rows[] = array( $row['slug'], $row['name'], $row['url'], ! empty( $row['current_lang'] ) );
			}
		} else {
			foreach ( (array) apply_filters( 'wpml_active_languages', array(), 'skip_missing=0' ) as $row ) {
				$rows[] = array( $row['language_code'], $row['native_name'], $row['url'], ! empty( $row['active'] ) );
			}
		}

		if ( count( $rows ) < 2 ) {
			if ( ! $is_sample ) {
				return '';
			}
			$rows = array( array( 'en', 'English', '#', true ), array( 'ne', 'नेपाली', '#', false ) );
		}

		$html = '';
		foreach ( $rows as $row ) {
			$html .= '<li><a href="' . esc_url( $row[2] ) . '" lang="' . esc_attr( $row[0] ) . '" hreflang="' . esc_attr( $row[0] ) . '" aria-label="' . esc_attr( $row[1] ) . '"' . ( $row[3] ? ' aria-current="true"' : '' ) . '>' . esc_html( strtoupper( substr( $row[0], 0, 2 ) ) ) . '</a></li>';
		}

		return '<ul class="mantrio-langs" aria-label="' . esc_attr__( 'Languages', 'mantrabrain-starter-sites' ) . '">' . $html . '</ul>';
	}

	/**
	 * Choose the template.
	 *
	 * @param string $template
	 * @return string
	 */
	public static function template( $template ) {
		if ( ! self::is_own() || is_embed() ) {
			return $template;
		}

		if ( Canvas::is_canvas() ) {
			self::leave_theme();

			return MANTRIO_DIR . 'templates/site.php';
		}

		$own = apply_filters( 'mantrio_frame_template', '' );

		if ( $own ) {
			self::leave_theme();

			return $own;
		}

		// A block theme draws the page, and only its header and footer change. Not so where a plugin such as Yatra or
		// Sikshya brings a page written in PHP: that asks for a header like in any other theme.
		if ( wp_is_block_theme() && ( 'template-canvas.php' === wp_basename( $template ) || self::is_theme_file( $template ) || false !== strpos( wp_normalize_path( $template ), '/wp-includes/' ) ) ) {
			add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_parts' ), 20 );
			add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_shop_colors' ), 20 );

			return $template;
		}

		// Someone chose a page template of the theme, or the theme has a front page of its own.
		if ( is_page_template() && self::is_theme_file( get_page_template() ) || is_front_page() && ! is_home() ) {
			return $template;
		}

		self::leave_theme();

		if ( self::is_theme_file( $template ) || false !== strpos( wp_normalize_path( $template ), '/wp-includes/theme-compat/' ) ) {
			return MANTRIO_DIR . 'templates/frame.php';
		}

		// A template of a plugin asks for the header of the theme, and gets this one.
		add_action( 'get_header', array( __CLASS__, 'replace_header' ), PHP_INT_MAX );
		add_action( 'get_footer', array( __CLASS__, 'replace_footer' ), PHP_INT_MAX );

		// With a block theme, some print the page themselves and ask only for the parts called header and footer.
		if ( wp_is_block_theme() ) {
			add_filter( 'pre_get_block_template', array( __CLASS__, 'plugin_part' ), 10, 3 );
			add_filter( 'body_class', array( __CLASS__, 'plugin_body' ) );
			add_action( 'wp_head', array( __CLASS__, 'preload' ), 2 );
		}

		return $template;
	}

	/**
	 * @param string[] $names
	 * @return string[]
	 */
	public static function plugin_body( $names ) {
		return self::$is_open ? $names : array_merge( $names, array( 'mantrio-own', 'mantrio-shell' ) );
	}

	/**
	 * The own header or footer in place of the one of a block theme.
	 *
	 * @param \WP_Block_Template|null $part
	 * @param string                  $id
	 * @param string                  $type
	 * @return \WP_Block_Template|null
	 */
	public static function plugin_part( $part, $id, $type ) {
		$name = substr( $id, (int) strpos( $id, '//' ) + 2 );

		if ( 'wp_template_part' !== $type || ! in_array( $name, array( 'header', 'footer' ), true ) ) {
			return $part;
		}

		$own          = new \WP_Block_Template();
		$own->id      = $id;
		$own->theme   = get_stylesheet();
		$own->slug    = $name;
		$own->type    = $type;
		$own->area    = $name;
		$own->status  = 'publish';
		$own->source  = 'plugin';
		$own->content = self::html( $name );

		return $own;
	}

	/**
	 * The arrows of WordPress are letters. In our design they are drawings like all others.
	 *
	 * @param string $html
	 * @return string
	 */
	public static function arrow( $html ) {
		if ( ! self::is_own() || ! preg_match( '/>[←→«»]</u', $html ) ) {
			return $html;
		}

		return (string) preg_replace_callback(
			'/>([←→«»])</u',
			static function ( $m ) {
				return '>' . str_replace( '<svg ', '<svg style="vertical-align:-.25em" ', \Mantrio\Design\Classes::svg( in_array( $m[1], array( '←', '«' ), true ) ? 'arrow-left' : 'arrow-right', 18 ) ) . '<';
			},
			$html
		);
	}

	/**
	 * Header and footer in a block theme.
	 *
	 * @param string|null $html
	 * @param array       $block
	 * @return string|null
	 */
	public static function template_part( $html, $block ) {
		if ( 'core/template-part' !== $block['blockName'] || null !== $html || is_admin() || ! did_action( 'wp' ) || ! self::is_own() || Canvas::is_canvas() ) {
			return $html;
		}

		$slug = isset( $block['attrs']['slug'] ) ? $block['attrs']['slug'] : '';
		$part = get_block_template( ( isset( $block['attrs']['theme'] ) ? $block['attrs']['theme'] : get_stylesheet() ) . '//' . $slug, 'wp_template_part' );
		$area = $part && isset( $part->area ) ? $part->area : '';

		if ( ! in_array( $area, array( 'header', 'footer' ), true ) ) {
			// A bar that the theme lets float over the page belongs to its frame too: the search of the default theme of WordPress 7.
			$look = isset( $block['attrs']['className'] ) ? (string) $block['attrs']['className'] : '';

			return false !== strpos( $look, 'is-style-sticky-bottom' ) ? '' : $html;
		}

		if ( ! wp_style_is( 'mantrio-frame', 'registered' ) ) {
			// Some plugins draw a page of their own before it is known which template there is: "coming soon" of WooCommerce.
			self::enqueue_parts();
		}

		return self::html( $area );
	}

	/**
	 * Let locate_template() find a header.php of the plugin, once.
	 */
	public static function replace_header() {
		self::swap_folders();
	}

	public static function replace_footer() {
		self::swap_folders();
	}

	private static function swap_folders() {
		global $wp_stylesheet_path, $wp_template_path;

		if ( ! isset( $wp_stylesheet_path ) || ! isset( $wp_template_path ) ) {
			wp_set_template_globals();
		}

		self::$folders      = array( $wp_stylesheet_path, $wp_template_path );
		$wp_stylesheet_path = MANTRIO_DIR . 'templates/parts'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride -- Put back in the file it finds.
		$wp_template_path   = $wp_stylesheet_path; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	}

	/**
	 * The file was found; the folders are those of the theme again.
	 */
	public static function swap_back() {
		global $wp_stylesheet_path, $wp_template_path;

		if ( self::$folders ) {
			list( $wp_stylesheet_path, $wp_template_path ) = self::$folders; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			self::$folders                                 = array();
		}
	}

	/*
	 * Without the theme.
	 */

	/**
	 * @param string $file
	 * @return bool
	 */
	private static function is_theme_file( $file ) {
		$file = wp_normalize_path( (string) $file );

		foreach ( array_unique( array( get_template_directory(), get_stylesheet_directory() ) ) as $folder ) {
			if ( 0 === strpos( $file, trailingslashit( wp_normalize_path( $folder ) ) ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * The page needs nothing of the theme: neither its style sheets and scripts, nor what it prints into the page.
	 *
	 * What a child theme adds stays, because there the owner puts things like the code of a statistics tool.
	 */
	private static function leave_theme() {
		global $wp_filter;

		self::$has_left = true;

		// WordPress wants to hear this earlier, but which page it is shows only now.
		$GLOBALS['_wp_theme_features']['title-tag'] = true; // phpcs:ignore WordPress.WP.GlobalVariablesOverride -- See above.
		add_theme_support( 'responsive-embeds' );
		$GLOBALS['content_width'] = 1160; // The column of the theme would make the photos small and blurred.
		add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );

		foreach ( $wp_filter as $hook => $callbacks ) {
			if ( in_array( $hook, array( 'wp_head', 'wp_footer', 'wp_body_open', 'wp_enqueue_scripts', 'wp_print_styles', 'wp_print_scripts', 'body_class', 'the_content', 'comment_form_defaults', 'excerpt_length', 'excerpt_more', 'get_search_form' ), true ) || 0 === strpos( $hook, 'woocommerce_' ) ) {
				self::remove_theme_callbacks( $hook, $callbacks );
			}
		}

		foreach ( array( 'wp_enqueue_scripts', 'wp_footer' ) as $hook ) {
			remove_action( $hook, 'wp_enqueue_global_styles', 'wp_footer' === $hook ? 1 : 10 );
			remove_action( $hook, 'wp_enqueue_classic_theme_styles' );
		}

		add_filter( 'woocommerce_locate_template', array( __CLASS__, 'shop_template' ), 99, 2 );
		add_filter( 'wc_get_template_part', array( __CLASS__, 'shop_template_part' ), 99, 3 );
		add_filter( 'wp_omit_loading_attr_threshold', array( __CLASS__, 'eager' ) );
		add_filter( 'get_the_terms', array( __CLASS__, 'real_topics' ), 10, 3 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 5 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'drop_theme_files' ), PHP_INT_MAX - 1 ); // Before others make bundles of what is left.
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'drop_theme_files' ), PHP_INT_MAX );
		remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
		add_action( 'wp_footer', array( __CLASS__, 'drop_theme_files' ), 0 );
	}

	/**
	 * Only the first photo loads at once. WordPress takes three, because it does not know how large they are.
	 *
	 * @return int
	 */
	public static function eager() {
		return 1;
	}

	/**
	 * A story nobody has sorted stands without a topic, not under Uncategorized.
	 *
	 * @param \WP_Term[]|\WP_Error $terms
	 * @param int                  $post_id
	 * @param string               $taxonomy
	 * @return \WP_Term[]|\WP_Error
	 */
	public static function real_topics( $terms, $post_id, $taxonomy ) {
		if ( 'category' !== $taxonomy || ! is_array( $terms ) ) {
			return $terms;
		}

		return array_values(
			array_filter(
				$terms,
				static function ( $term ) {
					return 'uncategorized' !== $term->slug;
				}
			)
		);
	}

	/**
	 * Whether a file belongs to the theme, also when the folder of the theme is only a link.
	 *
	 * @param string $file
	 * @return bool
	 */
	private static function is_in_theme( $file ) {
		static $folders = null;

		if ( null === $folders ) {
			$folders = array( get_template_directory(), get_stylesheet_directory() );
			$folders = array_unique( array_filter( array_merge( $folders, array_map( 'realpath', $folders ) ) ) );
		}

		foreach ( $folders as $folder ) {
			if ( 0 === strpos( $file, trailingslashit( wp_normalize_path( $folder ) ) ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * @param string   $hook
	 * @param \WP_Hook $callbacks
	 */
	private static function remove_theme_callbacks( $hook, $callbacks ) {
		foreach ( $callbacks->callbacks as $priority => $list ) {
			foreach ( $list as $item ) {
				$function = $item['function'];

				try {
					if ( is_string( $function ) && false !== strpos( $function, '::' ) ) {
						$function = explode( '::', $function );
					}
					if ( is_array( $function ) ) {
						$file = ( new \ReflectionClass( $function[0] ) )->getFileName();
					} elseif ( is_object( $function ) && ! $function instanceof \Closure ) {
						$file = ( new \ReflectionClass( $function ) )->getFileName();
					} else {
						$file = ( new \ReflectionFunction( $function ) )->getFileName();
					}
				} catch ( \ReflectionException $e ) {
					continue;
				}

				if ( $file && self::is_in_theme( wp_normalize_path( $file ) ) && apply_filters( 'mantrio_leave_theme', true, $hook, $item['function'] ) ) {
					remove_filter( $hook, $item['function'], $priority );
				}
			}
		}
	}

	/**
	 * Style sheets and scripts of the theme that something else asked for.
	 */
	public static function drop_theme_files() {
		$folders = array( get_template_directory_uri(), get_stylesheet_directory_uri(), 'https://fonts.googleapis.com' );
		$theme   = Registry::current();

		// A plugin that only makes the theme larger is part of the theme.
		foreach ( isset( $theme['companions'] ) ? (array) $theme['companions'] : array() as $name ) {
			$folders[] = plugins_url( $name );
		}

		foreach ( array( wp_styles(), wp_scripts() ) as $files ) {
			foreach ( $files->queue as $handle ) {
				$source = isset( $files->registered[ $handle ] ) ? (string) $files->registered[ $handle ]->src : '';

				foreach ( $folders as $folder ) {
					if ( 0 === strpos( set_url_scheme( $source ), set_url_scheme( trailingslashit( $folder ) ) ) ) {
						$files->dequeue( $handle );
					}
				}
			}
		}
	}

	/**
	 * Pages such as cart and checkout, which need more room than a text.
	 *
	 * @return bool
	 */
	public static function is_wide() {
		$post    = get_post();
		$is_wide = ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) )
			|| ( $post && is_page() && ( preg_match( '#\[ambikly_|<!-- wp:(?:ambikly|woocommerce)/#', $post->post_content ) || Partners::in_content( $post->post_content ) ) );

		return (bool) apply_filters( 'mantrio_wide_page', $is_wide, $post );
	}

	/**
	 * Templates of the shop as the shop plugin has them, not the versions of the theme.
	 *
	 * @param string $file
	 * @param string $name
	 * @return string
	 */
	public static function shop_template( $file, $name ) {
		$own = function_exists( 'WC' ) ? WC()->plugin_path() . '/templates/' . $name : '';

		return $own && self::is_theme_file( $file ) && file_exists( $own ) ? $own : $file;
	}

	/**
	 * @param string $file
	 * @param string $slug
	 * @param string $name
	 * @return string
	 */
	public static function shop_template_part( $file, $slug, $name ) {
		return self::shop_template( $file, $name ? "$slug-$name.php" : "$slug.php" );
	}

	/*
	 * Style sheets, printed into the page.
	 */

	/**
	 * For a page without the theme.
	 */
	public static function enqueue() {
		$is_canvas = Canvas::is_canvas();
		self::add_css( file_get_contents( MANTRIO_DIR . 'assets/page.css' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions

		if ( ! $is_canvas ) {
			self::add_css( file_get_contents( MANTRIO_DIR . 'assets/article.css' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}

		// A pale main colour is fine for a button, but nobody can read links in it.
		$colors = Styles::get()['colors'];
		if ( min( Styles::contrast( $colors['primary'], $colors['base'] ), Styles::contrast( $colors['primary'], $colors['soft'] ) ) < 4.5 ) {
			self::add_css( '.mantrio-own{--mantrio-link:var(--mantrio-ink,#10131a)}' );
		}

		if ( class_exists( 'WooCommerce' ) || shortcode_exists( 'ambikly_shop' ) ) {
			self::add_css( file_get_contents( MANTRIO_DIR . 'assets/cart.css' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions

			// A page of sections needs the rules of the shop only when it shows products. A synced pattern may do so.
			if ( ! $is_canvas || Preview::is_on() || preg_match( '#ambikly|woocommerce|\[product|wp:block #', (string) get_post_field( 'post_content', get_queried_object_id() ) ) ) {
				self::enqueue_shop_colors();
				self::add_css( file_get_contents( MANTRIO_DIR . 'assets/shop.css' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			}
		}

		// The same for trips and courses, which also have pages of their own.
		if ( Partners::stamp() && ( Preview::is_on() || Partners::is_page() || is_singular() && ( Partners::in_content( get_post_field( 'post_content', get_queried_object_id() ) ) || false !== strpos( (string) get_post_field( 'post_content', get_queried_object_id() ), 'wp:block ' ) ) ) ) {
			self::add_css( file_get_contents( MANTRIO_DIR . 'assets/partners.css' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		self::enqueue_parts();
	}

	/**
	 * For header and footer.
	 */
	public static function enqueue_parts() {
		self::add_css( file_get_contents( MANTRIO_DIR . 'assets/frame.css' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}

	/**
	 * For the pages of a shop.
	 */
	public static function enqueue_shop_colors() {
		if ( class_exists( 'WooCommerce' ) || shortcode_exists( 'ambikly_shop' ) ) {
			self::add_css( file_get_contents( MANTRIO_DIR . 'assets/shop-colors.css' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
	}

	/**
	 * @param string $css
	 */
	private static function add_css( $css ) {
		if ( ! wp_style_is( 'mantrio-frame', 'registered' ) ) {
			wp_register_style( 'mantrio-frame', false, array(), MANTRIO_VERSION );
			wp_enqueue_style( 'mantrio-frame' );

			if ( self::$has_left ) {
				// Colours and sizes blocks may name, without the styles a theme gives them.
				wp_add_inline_style( 'mantrio-frame', wp_get_global_stylesheet( array( 'variables', 'presets' ) ) );
			}
		}

		wp_add_inline_style( 'mantrio-frame', trim( preg_replace( array( '~/\*.*?\*/~s', '/\s*\n\s*/' ), '', $css ) ) );
	}

	/*
	 * The page.
	 */

	/**
	 * Everything before the content.
	 *
	 * @param string $class
	 * @param string $id
	 */
	public static function open( $class = 'mantrio-page', $id = 'mantrio-page' ) {
		if ( self::$is_open ) {
			return;
		}
		self::$is_open = true;

		$header = self::html( 'header' );

		// The content is drawn already, so what its blocks need can stand in the head and nothing moves later.
		add_action(
			'wp_enqueue_scripts',
			static function () {
				self::add_css( wp_style_engine_get_stylesheet_from_context( 'block-supports', array( 'prettify' => false ) ) );
			},
			30
		);
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
		<?php
		self::preload();
		wp_head();
		?>
</head>
<body <?php body_class( 'mantrio-own' ); ?>>
		<?php wp_body_open(); ?>
<a class="mantrio-skip" href="#<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Skip to content', 'mantrabrain-starter-sites' ); ?></a>
		<?php
		echo $header; // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped where it is drawn.
		echo '<main class="' . esc_attr( $class ) . '" id="' . esc_attr( $id ) . '" tabindex="-1">';
	}

	/**
	 * Comments in the design of the website.
	 */
	public static function comments() {
		add_filter(
			'comments_template',
			static function () {
				return MANTRIO_DIR . 'templates/parts/comments.php';
			},
			PHP_INT_MAX
		);
		comments_template();
	}

	/**
	 * Everything after it.
	 */
	public static function close() {
		echo '</main>' . self::html( 'footer' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped where it is drawn.
		wp_footer();
		echo "\n</body>\n</html>";
	}

	/**
	 * The font of the titles is needed for the first thing people see.
	 */
	public static function preload() {
		$styles = apply_filters( 'mantrio_current_styles', Styles::get() );
		$font   = Styles::fonts()[ $styles['font_heading'] ][1];

		if ( $font ) {
			echo '<link rel="preload" as="font" type="font/woff2" crossorigin href="' . esc_url( Styles::font_url( $font ) ) . '">' . "\n";
		}
	}
}
