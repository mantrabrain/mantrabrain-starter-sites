<?php
/**
 * Brings the look of a starter site: customizer settings, widgets, menus in their places and the front page.
 *
 * @package Blocklify
 */

namespace Blocklify\Import;

use Blocklify\Core\Text;

defined( 'ABSPATH' ) || exit;

/**
 * Setup class.
 */
final class Setup {

	/**
	 * Names of settings that hold the number of a category, and of a page.
	 */
	const TERM_KEY = '/(^|_)(category|categories|cat|term)(_id)?(_\d+)?$/';
	const PAGE_KEY = '/(^|_)(page|page_id|attachment_id|image_id)(_?\d+)?$/';

	/**
	 * Check the customizer file of a starter site.
	 *
	 * @param string $file Its content.
	 * @return array|\WP_Error
	 */
	public static function read_customizer( $file ) {
		$data = Importer::unserialize( trim( $file ) );

		if ( ! is_array( $data ) || ! isset( $data['mods'] ) || ! is_array( $data['mods'] ) ) {
			return new \WP_Error( 'bad_customizer', __( 'The design settings of this site could not be read.', 'mantrabrain-starter-sites' ) );
		}

		return $data;
	}

	/**
	 * Customizer settings.
	 *
	 * @param array    $data     From read_customizer().
	 * @param array    $site     Starter site.
	 * @param Importer $importer Knows the new ids and addresses.
	 * @param array    $parts    Chosen parts.
	 */
	public static function customizer( $data, $site, $importer, $parts ) {
		$config = $site['config'];
		$mods   = $data['mods'];
		$state  = $importer->state();

		// Leftovers of the export that would point to the wrong things here.
		unset( $mods[0], $mods['custom_css_post_id'], $mods['sidebars_widgets'] );

		if ( empty( $parts['identity'] ) ) {
			// The owner keeps the logo and the icon.
			unset( $mods['custom_logo'], $data['options']['site_icon'] );
		}

		$mods = $importer->rewrite_deep( $mods );
		$mods = self::fetch_images( $mods );

		if ( isset( $mods['custom_logo'] ) ) {
			$mods['custom_logo'] = $importer->map_ids( $mods['custom_logo'] );

			if ( ! $mods['custom_logo'] ) {
				unset( $mods['custom_logo'] );
			}
		}

		// The demo hides its title because it has a logo. Without one, the header would have no name at all.
		if ( isset( $mods['header_textcolor'] ) && 'blank' === $mods['header_textcolor'] && empty( $mods['custom_logo'] ) && ! get_theme_mod( 'custom_logo' ) ) {
			unset( $mods['header_textcolor'] );
		}

		$mods = self::new_ids( $mods, $state );
		$mods = self::by_name( $mods, isset( $config['customizer_data_update'] ) ? (array) $config['customizer_data_update'] : array() );

		if ( ! empty( $config['exact'] ) ) {
			$mods            = self::exact( $mods, $config['exact'] );
			$data['options'] = self::left_out( isset( $data['options'] ) ? (array) $data['options'] : array(), $config['exact'] );
			$data['options'] = array_merge( $data['options'], isset( $config['exact']['options'] ) ? (array) $config['exact']['options'] : array() );
		}

		// Menus: by id, then by the name in the file of the site.
		$places = array();

		if ( $parts['menus'] ) {
			foreach ( isset( $mods['nav_menu_locations'] ) ? (array) $mods['nav_menu_locations'] : array() as $place => $id ) {
				if ( isset( $state['terms'][ (int) $id ] ) ) {
					$places[ $place ] = $state['terms'][ (int) $id ];
				}
			}

			$named = isset( $config['customizer_data_update']['nav_menu_locations'] ) ? (array) $config['customizer_data_update']['nav_menu_locations'] : array();

			foreach ( $named as $place => $name ) {
				$menu = get_term_by( 'name', $name, 'nav_menu' );

				if ( $menu && empty( $places[ $place ] ) ) {
					$places[ $place ] = $menu->term_id;
				}
			}
		}

		$mods['nav_menu_locations'] = array_merge( get_nav_menu_locations(), $places );
		$data['mods']               = $mods;

		$data = apply_filters( 'mantrabrain_customizer_demo_import_settings', $data, $config, $site['slug'] );

		foreach ( $data['mods'] as $key => $value ) {
			set_theme_mod( $key, $value );
		}

		foreach ( self::new_ids( isset( $data['options'] ) ? (array) $data['options'] : array(), $state ) as $name => $value ) {
			if ( 'site_icon' === $name ) {
				$value = (int) $importer->map_ids( $value );
			}

			// Gutentor keeps the signs of post formats in one option since version 3.
			if ( 0 === strpos( $name, 'gutentor-pf-' ) && function_exists( 'gutentor_get_options' ) ) {
				$value = array_merge( (array) get_option( 'gutentor_settings_options', array() ), array( substr( $name, 9 ) => $value ) );
				$name  = 'gutentor_settings_options';
			}

			if ( self::may_set_option( $name ) && $value ) {
				Backup::add_option( $name );
				update_option( $name, $importer->rewrite_deep( $value ) );
			}
		}

		if ( ! empty( $data['wp_css'] ) ) {
			wp_update_custom_css_post( $importer->rewrite( $data['wp_css'] ) );
		}
	}

	/**
	 * Settings that name a page or a category by its number, also those within a list of settings.
	 *
	 * @param array $values
	 * @param array $state Of the importer.
	 * @return array
	 */
	private static function new_ids( $values, $state ) {
		$new = array();

		foreach ( $values as $key => $value ) {
			if ( is_object( $value ) ) {
				$value = (object) self::new_ids( (array) $value, $state );
			} elseif ( is_array( $value ) && 'nav_menu_locations' !== $key ) {
				$value = preg_match( self::TERM_KEY, (string) $key ) && wp_is_numeric_array( $value ) ? self::ids( $value, $state['terms'] ) : self::new_ids( $value, $state );
			} elseif ( is_numeric( $value ) && $value > 0 && preg_match( self::TERM_KEY, (string) $key ) ) {
				$value = self::ids( $value, $state['terms'] );
			} elseif ( is_numeric( $value ) && $value > 0 && preg_match( self::PAGE_KEY, (string) $key ) && ! preg_match( '/per_page/', (string) $key ) ) {
				$value = self::ids( $value, $state['posts'] );
			} elseif ( preg_match( '/^(.+_category_color_|gutentor-cat-)(\d+)$/', (string) $key, $m ) && isset( $state['terms'][ (int) $m[2] ] ) ) {
				// The number is in the name. Written to a new list, because the new number of one may be the old number of another.
				$key = $m[1] . $state['terms'][ (int) $m[2] ];
			}

			$new[ $key ] = $value;
		}

		return $new;
	}

	/**
	 * @param mixed $value An id or a list of them.
	 * @param int[] $map   Old id => new id.
	 * @return mixed
	 */
	private static function ids( $value, $map ) {
		if ( is_array( $value ) ) {
			return array_map(
				static function ( $id ) use ( $map ) {
					return self::ids( $id, $map );
				},
				$value
			);
		}

		return is_numeric( $value ) && isset( $map[ (int) $value ] ) ? $map[ (int) $value ] : $value;
	}

	/**
	 * Whether the owner shows a logo of their own. The logo of a demo, or one that was deleted, does not count.
	 *
	 * @return bool
	 */
	public static function has_logo() {
		foreach ( array( get_theme_mod( 'custom_logo' ), get_option( 'site_logo' ) ) as $id ) {
			if ( $id && get_post( (int) $id ) && ! get_post_meta( (int) $id, Content::META, true ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * A starter site may set options of its theme and of its shop, and nothing else. A key for maps belongs to the demo.
	 *
	 * @param string $name
	 * @return bool
	 */
	private static function may_set_option( $name ) {
		$no = array( 'woocommerce_demo_store', 'woocommerce_demo_store_notice', 'woocommerce_terms_page_id', 'users_can_register', 'default_role', 'siteurl', 'home', 'admin_email', 'active_plugins', 'template', 'stylesheet', 'gutentor_map_api' );

		if ( in_array( $name, $no, true ) ) {
			return false;
		}

		$ok = array( 'site_icon', 'woocommerce_', 'gutentor', get_template(), str_replace( '-', '_', get_template() ) );

		foreach ( (array) apply_filters( 'blocklify_ai_import_options', $ok ) as $prefix ) {
			if ( $prefix && 0 === strpos( $name, $prefix ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * What the live demo has and its export has not.
	 *
	 * @param array $mods
	 * @param array $exact See Themes/mantrabrain.php.
	 * @return array
	 */
	private static function exact( $mods, $exact ) {
		$mods = array_merge( self::left_out( $mods, $exact ), isset( $exact['settings'] ) ? (array) $exact['settings'] : array() );

		foreach ( isset( $exact['terms'] ) ? (array) $exact['terms'] : array() as $key => $name ) {
			$term = get_term_by( 'name', (string) $name, 'category' );

			if ( $term ) {
				$mods[ $key ] = $term->term_id;
			}
		}

		foreach ( isset( $exact['term_colors'] ) ? (array) $exact['term_colors'] : array() as $start => $colors ) {
			foreach ( (array) $colors as $name => $color ) {
				$term = get_term_by( 'name', (string) $name, 'category' );

				if ( $term && sanitize_hex_color( $color ) ) {
					$mods[ $start . $term->term_id ] = $color;
				}
			}
		}

		return $mods;
	}

	/**
	 * @param array $values
	 * @param array $exact
	 * @return array
	 */
	private static function left_out( $values, $exact ) {
		foreach ( isset( $exact['leave_out'] ) ? (array) $exact['leave_out'] : array() as $start ) {
			foreach ( array_keys( $values ) as $key ) {
				if ( $start && 0 === strpos( (string) $key, (string) $start ) ) {
					unset( $values[ $key ] );
				}
			}
		}

		return $values;
	}

	/**
	 * Some demos are written in another language, from right to left. Without that language the theme lays them out wrongly.
	 * Those who work in the dashboard keep the language they have there now.
	 *
	 * @param string $locale
	 * @return string What to tell the owner.
	 */
	public static function language( $locale ) {
		if ( ! $locale || get_locale() === $locale ) {
			return '';
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/translation-install.php';

		if ( ! in_array( $locale, get_available_languages(), true ) && ( ! wp_can_install_language_pack() || ! wp_download_language_pack( $locale ) ) ) {
			return __( 'This demo is written in another language, and its language files could not be installed. Choose the language in Settings > General to get the same layout.', 'mantrabrain-starter-sites' );
		}

		$now = get_locale();

		foreach ( get_users( array( 'capability' => 'edit_posts', 'number' => 100, 'fields' => 'ID' ) ) as $id ) {
			if ( '' === (string) get_user_meta( $id, 'locale', true ) ) {
				update_user_meta( $id, 'locale', $now );
				Extras::add( Content::record(), 'locale', $id, $now );
			}
		}

		Backup::add_option( 'WPLANG' );
		update_option( 'WPLANG', $locale );

		return __( 'Your website now has the language and the reading direction of the demo. Your dashboard keeps its language. You can change both in Settings > General and in your profile.', 'mantrabrain-starter-sites' );
	}

	/**
	 * Pages and categories that the file of the site gives by name.
	 *
	 * @param array $values
	 * @param array $names
	 * @return array
	 */
	private static function by_name( $values, $names ) {
		foreach ( isset( $names['pages'] ) ? (array) $names['pages'] : array() as $key => $title ) {
			$page = self::page_by_title( $title );
			if ( $page && ! empty( $values[ $key ] ) ) {
				$values[ $key ] = $page->ID;
			}
		}

		foreach ( isset( $names['categories'] ) ? (array) $names['categories'] : array() as $taxonomy => $keys ) {
			foreach ( taxonomy_exists( $taxonomy ) ? (array) $keys : array() as $key => $name ) {
				$term = get_term_by( 'name', $name, $taxonomy );
				if ( $term && ! empty( $values[ $key ] ) ) {
					$values[ $key ] = $term->term_id;
				}
			}
		}

		return $values;
	}

	/**
	 * Copy images that only the settings use.
	 *
	 * @param array $values
	 * @return array
	 */
	private static function fetch_images( $values ) {
		$home = home_url();

		return map_deep(
			$values,
			static function ( $value ) use ( $home ) {
				if ( ! is_string( $value ) || ! preg_match( '~^https?://\S+/uploads/\S+\.(?:jpe?g|png|gif|webp)$~i', $value ) || 0 === strpos( $value, $home ) ) {
					return $value;
				}

				$id = Importer::find_image( $value );
				$id = $id ? $id : Importer::fetch( $value );

				return is_wp_error( $id ) ? $value : (string) wp_get_attachment_url( $id );
			}
		);
	}

	/**
	 * Find a page by its title. A page of an import comes before one the site already had.
	 *
	 * @param string $title
	 * @return \WP_Post|null
	 */
	public static function page_by_title( $title ) {
		global $wpdb;

		if ( '' === (string) $title ) {
			return null;
		}

		$id = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT p.ID FROM $wpdb->posts p LEFT JOIN $wpdb->postmeta m ON m.post_id = p.ID AND m.meta_key = %s
				WHERE p.post_type = 'page' AND p.post_status = 'publish' AND p.post_title = %s
				ORDER BY (m.meta_id IS NOT NULL) DESC, p.ID DESC LIMIT 1",
				Content::META,
				$title
			)
		);

		return $id ? get_post( $id ) : null;
	}

	/**
	 * Front page, blog page, and the name of the site when that was asked for.
	 *
	 * @param array $site
	 * @param array $parts
	 * @param string $about Tagline of the demo.
	 */
	public static function reading( $site, $parts, $about = '' ) {
		$options = isset( $site['config']['core_options'] ) ? (array) $site['config']['core_options'] : array();

		if ( $parts['pages'] ) {
			$front = isset( $options['page_on_front'] ) ? self::page_by_title( $options['page_on_front'] ) : null;
			$posts = isset( $options['page_for_posts'] ) ? self::page_by_title( $options['page_for_posts'] ) : null;

			if ( $front ) {
				update_option( 'page_on_front', $front->ID );
				update_option( 'show_on_front', 'page' );
			} elseif ( $parts['design'] ) {
				// The home page of this starter site is made by the theme itself.
				update_option( 'show_on_front', 'posts' );
			}

			if ( $posts ) {
				update_option( 'page_for_posts', $posts->ID );
			}
		}

		if ( $parts['identity'] ) {
			// "Just another WordPress site" says nothing.
			if ( $about && 'Just another WordPress site' !== $about ) {
				$options += array( 'blogdescription' => $about );
			}

			foreach ( array( 'blogname', 'blogdescription' ) as $name ) {
				if ( ! empty( $options[ $name ] ) ) {
					update_option( $name, Text::line( $options[ $name ] ) );
				}
			}
		}
	}

	/**
	 * Widgets. Those that are there now move to the inactive widgets.
	 *
	 * @param array    $data
	 * @param array    $site
	 * @param Importer $importer
	 * @return int How many were placed.
	 */
	public static function widgets( $data, $site, $importer ) {
		global $wp_registered_sidebars, $wp_registered_widget_controls;

		do_action( 'mantrabrain_widget_importer_before_widgets_import' );

		$known = array();
		foreach ( $wp_registered_widget_controls as $control ) {
			if ( ! empty( $control['id_base'] ) ) {
				$known[ $control['id_base'] ] = true;
			}
		}

		$config   = $site['config'];
		$sidebars = (array) get_option( 'sidebars_widgets', array() );
		$placed   = 0;

		foreach ( $data as $sidebar => $widgets ) {
			if ( 'wp_inactive_widgets' === $sidebar || ! isset( $wp_registered_sidebars[ $sidebar ] ) ) {
				continue;
			}

			$sidebars['wp_inactive_widgets'] = array_merge(
				isset( $sidebars['wp_inactive_widgets'] ) ? (array) $sidebars['wp_inactive_widgets'] : array(),
				isset( $sidebars[ $sidebar ] ) ? (array) $sidebars[ $sidebar ] : array()
			);
			$sidebars[ $sidebar ]            = array();

			foreach ( (array) $widgets as $name => $widget ) {
				if ( ! preg_match( '/^(.+)-(\d+)$/', $name, $m ) || ! isset( $known[ $m[1] ] ) || ! is_array( $widget ) ) {
					continue;
				}

				list( , $base, $number ) = $m;

				$widget = self::widget( $widget, $base, $number, $config, $importer );
				$widget = apply_filters( 'mantrabrain_widget_demo_import_settings', $widget, $base, $number, $config, $site['slug'] );
				$all    = get_option( 'widget_' . $base );
				$all    = is_array( $all ) ? $all : array();
				$next   = max( array_merge( array( 1 ), array_filter( array_keys( $all ), 'is_int' ) ) ) + 1;

				$all[ $next ]        = $widget;
				$all['_multiwidget'] = 1;

				update_option( 'widget_' . $base, $all );
				$sidebars[ $sidebar ][] = $base . '-' . $next;
				$placed++;
			}
		}

		wp_set_sidebars_widgets( $sidebars );

		do_action( 'mantrabrain_widget_importer_after_widgets_import' );

		return $placed;
	}

	/**
	 * New ids and addresses in the settings of a widget.
	 *
	 * @param array    $widget
	 * @param string   $base
	 * @param string   $number
	 * @param array    $config
	 * @param Importer $importer
	 * @return array
	 */
	private static function widget( $widget, $base, $number, $config, $importer ) {
		$state  = $importer->state();
		$widget = self::fetch_images( $importer->rewrite_deep( $widget ) );

		if ( 'block' === $base && isset( $widget['content'] ) && is_string( $widget['content'] ) ) {
			$widget['content'] = $importer->content( $widget['content'] );
		}

		if ( isset( $widget['nav_menu'] ) ) {
			$widget['nav_menu'] = self::ids( $widget['nav_menu'], $state['terms'] );
		}
		if ( isset( $widget['ids'] ) ) {
			// Pictures of a gallery.
			$widget['ids'] = is_array( $widget['ids'] ) ? $importer->map_ids( $widget['ids'] ) : self::ids( $widget['ids'], $state['posts'] );
		}

		$widget = self::new_ids( $widget, $state );

		$names = isset( $config['widgets_data_update'] ) ? (array) $config['widgets_data_update'] : array();

		foreach ( isset( $names['dropdown_pages'][ $base ][ $number ] ) ? $names['dropdown_pages'][ $base ][ $number ] : array() as $key => $title ) {
			$page = self::page_by_title( $title );
			if ( $page ) {
				$widget[ $key ] = $page->ID;
			}
		}

		foreach ( isset( $names['dropdown_categories'] ) ? (array) $names['dropdown_categories'] : array() as $taxonomy => $widgets ) {
			foreach ( taxonomy_exists( $taxonomy ) && isset( $widgets[ $base ][ $number ] ) ? $widgets[ $base ][ $number ] : array() as $key => $name ) {
				$term = get_term_by( 'name', $name, $taxonomy );
				if ( $term ) {
					$widget[ $key ] = $term->term_id;
				}
			}
		}

		return $widget;
	}
}
