<?php
/**
 * The themes and the starter sites the plugin knows. Themes add their own here.
 *
 * @package Blocklify
 */

namespace Blocklify\Themes;

use Blocklify\Core\Settings;
use Blocklify\Import\Plugins;
use Blocklify\Import\Remote;

defined( 'ABSPATH' ) || exit;

/**
 * Registry class.
 */
final class Registry {

	/**
	 * Added by themes and plugins.
	 *
	 * @var array[]
	 */
	private static $themes = array();

	/**
	 * Added by themes and plugins.
	 *
	 * @var array[]
	 */
	private static $sites = array();

	/**
	 * @param string $stylesheet
	 * @param array  $args
	 * @return bool
	 */
	public static function add_theme( $stylesheet, $args ) {
		$stylesheet = sanitize_key( $stylesheet );

		if ( ! $stylesheet || ! is_array( $args ) ) {
			return false;
		}

		self::$themes[ $stylesheet ] = $args;

		return true;
	}

	/**
	 * @param string $slug
	 * @param array  $args
	 * @return bool
	 */
	public static function add_site( $slug, $args ) {
		$slug = sanitize_key( $slug );

		if ( ! $slug || empty( $args['title'] ) || ( empty( $args['content'] ) && empty( $args['pages'] ) ) ) {
			_doing_it_wrong( __METHOD__, 'A starter site needs a title, and content (a WXR file) or pages.', '2.0.0' );

			return false;
		}

		self::$sites[ $slug ] = $args;

		return true;
	}

	/**
	 * All themes: folder => name, folder, homepage, type, needs, parent, plugins, styles.
	 *
	 * @return array[]
	 */
	public static function themes() {
		static $own = null;

		if ( null === $own ) {
			$own = require __DIR__ . '/mantrabrain.php';
		}

		$themes = array_merge( $own, self::$themes );

		// The filters of 1.x: folder => name, and folder => folder on the demo server.
		$names   = (array) apply_filters(
			'mantrabrain_starter_sites_supported_themes',
			array_map(
				static function ( $theme ) {
					return isset( $theme['name'] ) ? $theme['name'] : '';
				},
				$themes
			)
		);
		$folders = (array) apply_filters(
			'mantrabrain_starter_sites_demo_directory_mapping',
			array_filter(
				array_map(
					static function ( $theme ) {
						return isset( $theme['folder'] ) ? $theme['folder'] : '';
					},
					$themes
				)
			)
		);

		$themes = array_intersect_key( $themes, $names );

		foreach ( $names as $slug => $name ) {
			$themes[ $slug ]['name']   = $name ? $name : $slug;
			$themes[ $slug ]['folder'] = isset( $folders[ $slug ] ) ? sanitize_file_name( $folders[ $slug ] ) : '';
		}

		return (array) apply_filters( 'blocklify_ai_themes', $themes );
	}

	/**
	 * What is known about the active theme.
	 *
	 * @return array|null
	 */
	public static function current() {
		$themes = self::themes();

		foreach ( array( get_stylesheet(), get_template() ) as $slug ) {
			if ( isset( $themes[ $slug ] ) && empty( $themes[ $slug ]['child_of'] ) ) {
				return array_merge( array( 'slug' => $slug ), $themes[ $slug ] );
			}
		}

		return null;
	}

	/**
	 * Every starter site: those of the active theme first, then sites for any theme, then the other themes.
	 *
	 * @param bool $refresh Ask the demo server again.
	 * @return array[] id => site.
	 */
	public static function sites( $refresh = false ) {
		$sites   = array();
		$themes  = self::themes();
		$current = self::current();
		$order   = $themes;

		if ( $current ) {
			$order = array( $current['slug'] => $themes[ $current['slug'] ] ) + $themes;
		}

		$folders = array();

		foreach ( $order as $slug => $theme ) {
			$is_current = $current && $slug === $current['slug'];

			// A Pro theme shares the folder of its free theme.
			if ( ! $theme['folder'] || isset( $folders[ $theme['folder'] ] ) || ( ! $is_current && ! empty( $theme['parent'] ) ) ) {
				continue;
			}

			if ( ! $is_current && ! Settings::get( 'show_other_themes' ) ) {
				continue;
			}

			if ( ! $is_current && isset( $theme['on_org'] ) && ! $theme['on_org'] && ! wp_get_theme( $slug )->exists() ) {
				continue;
			}

			$folders[ $theme['folder'] ] = true;

			foreach ( Remote::sites( $slug, $theme, $refresh ) as $site ) {
				$sites[ $site['id'] ] = $site;
			}
		}

		$own = array();

		foreach ( array_merge( require BLOCKLIFY_AI_DIR . 'src/Builder/kits.php', self::$sites ) as $slug => $args ) {
			$site               = self::normalise( $slug, $args );
			$own[ $site['id'] ] = $site;
		}

		$sites = array_merge( $own, $sites );

		uasort(
			$sites,
			static function ( $a, $b ) {
				return $a['rank'] <=> $b['rank'];
			}
		);

		return (array) apply_filters( 'blocklify_ai_starter_sites', $sites );
	}

	/**
	 * @param string $id
	 * @return array|null
	 */
	public static function site( $id ) {
		$sites = self::sites();

		return isset( $sites[ $id ] ) ? $sites[ $id ] : null;
	}

	/**
	 * Give every site the same fields.
	 *
	 * @param string $slug
	 * @param array  $args
	 * @return array
	 */
	public static function normalise( $slug, $args ) {
		$site = array_merge(
			array(
				'slug'        => $slug,
				'title'       => $slug,
				'description' => '',
				'theme'       => '',
				'language'    => '',
				'type'        => 'business',
				'categories'  => array(),
				'builder'     => array( 'blocks' ),
				'screenshot'  => '',
				'preview_url' => '',
				'buy_url'     => '',
				'pro'         => false,
				'plugins'     => array(),
				'content'     => '',
				'widgets'     => '',
				'customizer'  => '',
				'ambikly'     => '',
				'front_page'  => '',
				'posts_page'  => '',
				'menus'       => array(),
				'pages'       => array(),
				'styles'      => array(),
				'config'      => array(),
				'notice'      => '',
			),
			$args
		);

		// What comes from a file or from another plugin is checked before it reaches a screen.
		foreach ( array( 'title', 'description', 'theme', 'language', 'type', 'content', 'widgets', 'customizer', 'ambikly', 'notice' ) as $name ) {
			$site[ $name ] = is_scalar( $site[ $name ] ) ? (string) $site[ $name ] : '';
		}
		foreach ( array( 'screenshot', 'preview_url', 'buy_url' ) as $name ) {
			$site[ $name ] = is_string( $site[ $name ] ) ? esc_url_raw( $site[ $name ], array( 'http', 'https' ) ) : '';
		}
		foreach ( array( 'categories', 'builder' ) as $name ) {
			$site[ $name ] = array_values( array_filter( (array) $site[ $name ], 'is_string' ) );
		}
		foreach ( array( 'plugins', 'pages', 'styles', 'config', 'menus' ) as $name ) {
			$site[ $name ] = is_array( $site[ $name ] ) ? $site[ $name ] : array();
		}

		// Short forms of what the files of the demo server call core_options and customizer_data_update.
		foreach ( array( 'front_page' => 'page_on_front', 'posts_page' => 'page_for_posts' ) as $name => $option ) {
			if ( $site[ $name ] ) {
				$site['config']['core_options'][ $option ] = $site[ $name ];
			}
		}
		if ( $site['menus'] ) {
			$site['config']['customizer_data_update']['nav_menu_locations'] = $site['menus'];
		}

		// Products need their shop.
		if ( $site['ambikly'] && ! isset( $site['plugins']['ambikly'] ) ) {
			$site['plugins']['ambikly'] = array( 'name' => 'Ambikly', 'slug' => 'ambikly/ambikly.php' );
		}

		$themes   = self::themes();
		$template = get_template();

		$site['id']         = ( $site['theme'] ? $site['theme'] : 'any' ) . ':' . $slug;
		$site['kind']       = $site['pages'] ? 'kit' : 'pack';
		$site['theme_name'] = isset( $themes[ $site['theme'] ] ) ? $themes[ $site['theme'] ]['name'] : $site['theme'];

		// A Pro theme takes the sites of its free theme.
		$fits               = ! $site['theme'] || in_array( $site['theme'], array( $template, get_stylesheet() ), true );
		$fits               = $fits || ( isset( $themes[ $template ]['folder'], $themes[ $site['theme'] ]['folder'] ) && $themes[ $template ]['folder'] && $themes[ $template ]['folder'] === $themes[ $site['theme'] ]['folder'] );

		// The demo of a child theme looks right only in that one.
		if ( ! empty( $themes[ $site['theme'] ]['child_of'] ) ) {
			$fits = get_stylesheet() === $site['theme'];
		}

		$site['fits_theme'] = $fits;

		$has_pro        = $fits && apply_filters( 'mantrabrain_starter_sites_pro_demo_import', false !== strpos( $template, '-pro' ) );
		$site['locked'] = $site['pro'] && ! $has_pro;
		$site['rank']   = $site['theme'] ? ( $fits ? 0 : 2 ) : 1;

		return $site;
	}

	/**
	 * @param string $locale For example ar or de_DE.
	 * @return string Its name in the language of the reader, where PHP knows it.
	 */
	private static function language_name( $locale ) {
		$name = class_exists( 'Locale' ) ? (string) \Locale::getDisplayLanguage( $locale, get_user_locale() ) : '';

		return $name && $name !== $locale ? $name : ( 'ar' === $locale ? __( 'Arabic', 'mantrabrain-starter-sites' ) : $locale );
	}

	/**
	 * What the screens may know about a site.
	 *
	 * @param array $site
	 * @return array
	 */
	public static function for_screen( $site ) {
		$fields = array( 'id', 'slug', 'kind', 'title', 'description', 'theme', 'theme_name', 'type', 'categories', 'builder', 'screenshot', 'preview_url', 'buy_url', 'pro', 'locked', 'fits_theme', 'notice', 'look' );
		$data   = array_intersect_key( $site, array_flip( $fields ) );

		$data['plugins']  = Plugins::status( $site['plugins'] );
		$data['imported'] = $site['slug'] === get_option( 'mantrabrain_starter_sites_activated_id' ) && $site['fits_theme'];

		if ( $site['theme'] ) {
			$theme                 = wp_get_theme( $site['theme'] );
			$data['theme_status']  = $site['fits_theme'] ? 'active' : ( $theme->exists() ? 'installed' : 'missing' );
		} else {
			$data['theme_status'] = 'active';
		}

		$data['language'] = $site['language'] && get_locale() !== $site['language'] ? self::language_name( $site['language'] ) : '';

		if ( 'kit' === $site['kind'] ) {
			$data['pages'] = wp_list_pluck( $site['pages'], 'title' );
		}

		return $data;
	}
}
