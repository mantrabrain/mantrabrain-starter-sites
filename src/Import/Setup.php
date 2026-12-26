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
	 * Check the customizer file of a starter site.
	 *
	 * @param string $file Its content.
	 * @return array|\WP_Error
	 */
	public static function read_customizer( $file ) {
		$data = Importer::unserialize( trim( $file ) );

		if ( ! is_array( $data ) || ! isset( $data['mods'] ) || ! is_array( $data['mods'] ) ) {
			return new \WP_Error( 'bad_customizer', __( 'The design settings of this site could not be read.', 'blocklify-ai' ) );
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

		foreach ( $mods as $key => $value ) {
			if ( 'custom_logo' === $key ) {
				$mods[ $key ] = $importer->map_ids( $value );
				if ( ! $mods[ $key ] ) {
					unset( $mods[ $key ] );
				}
			} elseif ( is_numeric( $value ) && $value > 0 && preg_match( '/_(category|cat|term)(_id)?$/', $key ) ) {
				$mods[ $key ] = isset( $state['terms'][ (int) $value ] ) ? $state['terms'][ (int) $value ] : $value;
			} elseif ( is_numeric( $value ) && $value > 0 && preg_match( '/_page(_id)?$/', $key ) ) {
				$mods[ $key ] = isset( $state['posts'][ (int) $value ] ) ? $state['posts'][ (int) $value ] : $value;
			} elseif ( preg_match( '/^(.+_category_color_)(\d+)$/', $key, $m ) && isset( $state['terms'][ (int) $m[2] ] ) ) {
				unset( $mods[ $key ] );
				$mods[ $m[1] . $state['terms'][ (int) $m[2] ] ] = $value;
			}
		}

		$mods = self::by_name( $mods, isset( $config['customizer_data_update'] ) ? (array) $config['customizer_data_update'] : array() );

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

		foreach ( isset( $data['options'] ) ? (array) $data['options'] : array() as $name => $value ) {
			if ( 'site_icon' === $name ) {
				$value = (int) $importer->map_ids( $value );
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
	 * A starter site may set options of its theme and of its shop, and nothing else.
	 *
	 * @param string $name
	 * @return bool
	 */
	private static function may_set_option( $name ) {
		$no = array( 'woocommerce_demo_store', 'woocommerce_demo_store_notice', 'woocommerce_terms_page_id', 'users_can_register', 'default_role', 'siteurl', 'home', 'admin_email', 'active_plugins', 'template', 'stylesheet' );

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
	 */
	public static function reading( $site, $parts ) {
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

		foreach ( $widget as $key => $value ) {
			if ( ! is_numeric( $value ) || $value < 1 ) {
				continue;
			}

			$kind = '';

			if ( 'nav_menu' === $key || preg_match( '/(^|_)(category|cat|term)(_id)?$/', $key ) ) {
				$kind = 'terms';
			} elseif ( preg_match( '/(^|_)(page|page_id|attachment_id|image_id)$/', $key ) ) {
				$kind = 'posts';
			}

			if ( $kind && isset( $state[ $kind ][ (int) $value ] ) ) {
				$widget[ $key ] = $state[ $kind ][ (int) $value ];
			}
		}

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
