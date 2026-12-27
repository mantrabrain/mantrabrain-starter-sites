<?php
/**
 * Remembers how the site was set up before a starter site changed it, and puts that back.
 *
 * Posts, pages and images are never touched by an import, so they need no copy.
 *
 * @package Blocklify
 */

namespace Blocklify\Import;

defined( 'ABSPATH' ) || exit;

/**
 * Backup class.
 */
final class Backup {
	const OPTION = 'blocklify_ai_backup';
	const EARLIER = 'blocklify_ai_backup_before_';

	/**
	 * @return array|null
	 */
	public static function get() {
		$backup = get_option( self::OPTION );

		return is_array( $backup ) && isset( $backup['options'] ) ? $backup : null;
	}

	/**
	 * Make the copy, right before an import or a launch changes the setup. The copy from before the last import waits
	 * until this one is taken back.
	 *
	 * @param string $record Import that is about to change the setup.
	 * @return bool
	 */
	public static function make( $record ) {
		global $wpdb;

		$backup = self::get();

		if ( $backup && $backup['record'] === $record ) {
			return true;
		}

		if ( $backup && ! \Blocklify\Core\Settings::put( self::EARLIER . $record, $backup ) ) {
			return false;
		}

		$names = array(
			'theme_mods_' . get_stylesheet(), 'sidebars_widgets', 'sticky_posts',
			'blogname', 'blogdescription', 'show_on_front', 'page_on_front', 'page_for_posts',
			'woocommerce_shop_page_id', 'woocommerce_cart_page_id', 'woocommerce_checkout_page_id', 'woocommerce_myaccount_page_id',
			'elementor_scheme_color', 'elementor_scheme_typography', 'elementor_scheme_color-picker',
			'ambikly_settings_pages', 'mantrabrain_starter_sites_activated_id', 'blocklify_ai_styles', 'blocklify_ai_frame', \Blocklify\News\Types::FACTS,
		);

		$names = array_merge( $names, $wpdb->get_col( "SELECT option_name FROM $wpdb->options WHERE option_name LIKE 'widget\_%'" ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$backup = array( 'time' => time(), 'record' => $record, 'stylesheet' => get_stylesheet(), 'options' => array(), 'menus' => array(), 'css' => wp_get_custom_css(), 'native' => null );

		$native = \Blocklify\Design\Styles::native_id();

		if ( $native ) {
			$backup['native'] = array( $native, get_post_field( 'post_content', $native ) );
		}

		foreach ( $names as $name ) {
			$backup['options'][ $name ] = self::read( $name );
		}

		if ( \Blocklify\Core\Settings::put( self::OPTION, $backup ) ) {
			return true;
		}

		delete_option( self::EARLIER . $record );

		return false;
	}

	/**
	 * An option as it is now; null when there is none.
	 *
	 * @param string $name
	 * @return array|null
	 */
	private static function read( $name ) {
		$value = get_option( $name, null );

		// The database knows only texts, but until the request ends a number may still be a number.
		return null === $value ? null : array( is_scalar( $value ) ? (string) $value : $value );
	}

	/**
	 * An import has failed. Until somebody ends it, days can pass: remember how it has left everything.
	 *
	 * @param string $record
	 */
	public static function note( $record ) {
		$backup = self::get();

		if ( ! $backup || $backup['record'] !== $record || ! empty( $backup['sealed'] ) ) {
			return;
		}

		$copy = $backup;
		$copy['mods'] = (array) get_option( 'theme_mods_' . $backup['stylesheet'], array() );
		$backup['failed'] = self::state( $copy );
		update_option( self::OPTION, $backup, false );
	}

	/**
	 * Whether the owner shows an image as icon or logo of the site, in a setting of the theme or in a widget.
	 *
	 * @param int $id
	 * @param string $file
	 * @param string $record Import that is taken back. What it has put there itself does not count.
	 * @return bool
	 */
	public static function shows( $id, $file, $record ) {
		// No import touches the icon.
		if ( (int) get_option( 'site_icon' ) === $id ) {
			return true;
		}

		$backup = self::get();

		// While a new import cleans up after an earlier one, the copy of the earlier one waits.
		if ( $backup && $backup['record'] !== $record ) {
			$backup = get_option( self::EARLIER . $backup['record'] );
		}

		$is_mine = is_array( $backup ) && isset( $backup['record'], $backup['options'] ) && $backup['record'] === $record;
		$owner = $is_mine ? ( isset( $backup['owner'] ) ? $backup['owner'] : self::compare( $backup ) ) : array();
		$plain = preg_replace( '/\.[^.]+$/', '', $file );
		$has = static function ( $value ) use ( $id, $plain ) {
			$text = (string) wp_json_encode( $value, JSON_UNESCAPED_SLASHES );

			return $value === $id || $value === (string) $id || false !== strpos( $text, $plain ) || preg_match( '/"attachment_id":"?' . $id . '\b/', $text );
		};

		foreach ( (array) get_option( 'theme_mods_' . get_stylesheet(), array() ) as $name => $value ) {
			$by_import = $is_mine && isset( $backup['mods'] ) && array_key_exists( $name, $backup['mods'] ) && ! in_array( $name, isset( $owner['mods'] ) ? $owner['mods'] : array(), true );

			// A number is only a photo where the name says so.
			if ( ! $by_import && $has( $value ) && ( ! is_numeric( $value ) || preg_match( '/logo|image|photo|icon|banner|background/', (string) $name ) ) ) {
				return true;
			}
		}

		foreach ( self::sidebars( get_option( 'sidebars_widgets', array() ) ) as $sidebar => $ids ) {
			foreach ( 'wp_inactive_widgets' === $sidebar ? array() : $ids as $name ) {
				if ( ( ! $is_mine || isset( $owner['widgets'][ $name ] ) ) && $has( self::widget( $name ) ) ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * The import or the launch is done: forget what it has not touched. What the owner changes there from now on is no part
	 * of it, and going back must not take it away.
	 *
	 * @param string $record
	 * @param bool $is_failed It failed some time ago; what is different since then is the work of the owner.
	 */
	public static function seal( $record, $is_failed = false ) {
		$backup = self::get();

		if ( ! $backup || $backup['record'] !== $record || ! empty( $backup['sealed'] ) ) {
			return;
		}

		global $wpdb;
		$mods = 'theme_mods_' . $backup['stylesheet'];

		// Widgets that only the starter site brought.
		foreach ( $wpdb->get_col( "SELECT option_name FROM $wpdb->options WHERE option_name LIKE 'widget\_%'" ) as $name ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( ! isset( $backup['options'][ $name ] ) ) {
				$backup['options'][ $name ] = null;
			}
		}

		// The design has many settings in one option.
		if ( array_key_exists( $mods, $backup['options'] ) ) {
			$was = $backup['options'][ $mods ] ? (array) $backup['options'][ $mods ][0] : array();
			$now = (array) get_option( $mods, array() );
			$backup['mods'] = array();

			foreach ( array_keys( $was + $now ) as $name ) {
				if ( ! array_key_exists( $name, $was ) ) {
					$backup['mods'][ $name ] = null;
				} elseif ( ! array_key_exists( $name, $now ) || maybe_serialize( $now[ $name ] ) !== maybe_serialize( $was[ $name ] ) ) {
					$backup['mods'][ $name ] = array( $was[ $name ] );
				}
			}

			// Goes with the extra CSS.
			unset( $backup['mods']['custom_css_post_id'], $backup['options'][ $mods ] );
		}

		$same = array();
		foreach ( $backup['options'] as $name => $value ) {
			if ( maybe_serialize( self::read( $name ) ) === maybe_serialize( $value ) ) {
				$same[] = $name;
			}
		}

		// When the page at the front is deleted, WordPress changes all of these on its own.
		$front = array( 'show_on_front', 'page_on_front', 'page_for_posts' );
		if ( array_diff( array_intersect( $front, array_keys( $backup['options'] ) ), $same ) ) {
			$same = array_diff( $same, $front );
		}

		$backup['options'] = array_diff_key( $backup['options'], array_flip( $same ) );

		if ( wp_get_custom_css( $backup['stylesheet'] ) === $backup['css'] ) {
			$backup['css'] = null;
		}
		if ( $backup['native'] && get_post_field( 'post_content', $backup['native'][0] ) === $backup['native'][1] ) {
			$backup['native'] = null;
		}

		$backup['sealed'] = true;
		$backup['after'] = self::state( $backup );

		if ( $is_failed && isset( $backup['failed'] ) ) {
			$was = $backup['failed'];
			$was['options'] = array_intersect_key( $was['options'], $backup['after']['options'] );
			// A setting that was not there then is new.
			$was['mods'] = array_intersect_key( $was['mods'], $backup['after']['mods'] ) + array_fill_keys( array_keys( $backup['after']['mods'] ), '' );
			$backup['after'] = $was;
		}
		unset( $backup['failed'] );
		update_option( self::OPTION, $backup, false );
	}

	/**
	 * Options that only this plugin writes. They always go back.
	 */
	const OWN = array( 'mantrabrain_starter_sites_activated_id', 'blocklify_ai_styles', 'blocklify_ai_frame', 'blocklify_ai_facts' );

	/**
	 * How everything looks now that a copy leads back from. What is different when it is taken back was changed by the owner.
	 *
	 * @param array $backup
	 * @return array options and mods as hashes, places of menus, sidebars, widgets, css, native.
	 */
	private static function state( $backup ) {
		$hash = static function ( $value ) {
			return md5( (string) maybe_serialize( $value ) );
		};
		$mods = (array) get_option( 'theme_mods_' . $backup['stylesheet'], array() );
		$state = array( 'options' => array(), 'mods' => array(), 'widgets' => array() );

		foreach ( array_keys( $backup['options'] ) as $name ) {
			if ( 0 !== strpos( $name, 'widget_' ) && 0 !== strpos( $name, 'theme_mods_' ) && 'sidebars_widgets' !== $name && ! in_array( $name, self::OWN, true ) ) {
				$state['options'][ $name ] = $hash( self::read( $name ) );
			}
		}

		foreach ( array_keys( isset( $backup['mods'] ) ? $backup['mods'] : array() ) as $name ) {
			$state['mods'][ $name ] = array_key_exists( $name, $mods ) ? $hash( $mods[ $name ] ) : '';
		}

		$state['places'] = isset( $mods['nav_menu_locations'] ) ? (array) $mods['nav_menu_locations'] : array();
		$state['sidebars'] = self::sidebars( get_option( 'sidebars_widgets', array() ) );

		foreach ( self::sidebars_ids( $state['sidebars'] ) as $id ) {
			$state['widgets'][ $id ] = $hash( self::widget( $id ) );
		}

		$state['css'] = $hash( wp_get_custom_css( $backup['stylesheet'] ) );
		$native = \Blocklify\Design\Styles::native_id();
		$state['native'] = $native ? $hash( get_post_field( 'post_content', $native ) ) : '';

		return $state;
	}

	/**
	 * @param mixed $sidebars
	 * @return array Only the lists of widgets.
	 */
	private static function sidebars( $sidebars ) {
		return array_filter( (array) $sidebars, 'is_array' );
	}

	/**
	 * @param array $sidebars
	 * @return string[]
	 */
	private static function sidebars_ids( $sidebars ) {
		return $sidebars ? array_merge( ...array_values( $sidebars ) ) : array();
	}

	/**
	 * What one widget says.
	 *
	 * @param string $id For example "text-3".
	 * @return array|null
	 */
	private static function widget( $id ) {
		if ( ! preg_match( '/^(.+)-(\d+)$/', (string) $id, $part ) ) {
			return null;
		}

		$all = get_option( 'widget_' . $part[1] );

		return is_array( $all ) && isset( $all[ (int) $part[2] ] ) ? array( $part[1], (int) $part[2], $all[ (int) $part[2] ] ) : null;
	}

	/**
	 * What the owner has changed since the import or the launch. Asked before anything is removed, because WordPress changes
	 * the front page and the menus on its own when their pages go.
	 *
	 * @param string $record
	 */
	public static function look( $record ) {
		$backup = self::get();

		if ( ! $backup || $backup['record'] !== $record || isset( $backup['owner'] ) ) {
			return;
		}

		$backup['owner'] = self::compare( $backup );
		update_option( self::OPTION, $backup, false );
	}

	/**
	 * @param array $backup
	 * @return array What differs from the time right after the import or the launch.
	 */
	private static function compare( $backup ) {
		if ( empty( $backup['after'] ) ) {
			return array();
		}

		$was = $backup['after'];
		$now = self::state( $backup );
		$owner = array( 'options' => array(), 'mods' => array(), 'places' => array(), 'widgets' => array(), 'css' => $now['css'] !== $was['css'], 'native' => $now['native'] !== $was['native'] );

		foreach ( array( 'options', 'mods' ) as $part ) {
			foreach ( $now[ $part ] as $name => $hash ) {
				if ( isset( $was[ $part ][ $name ] ) && $was[ $part ][ $name ] !== $hash ) {
					$owner[ $part ][] = $name;
				}
			}
		}

		foreach ( $now['places'] as $place => $menu ) {
			if ( $menu && ( ! isset( $was['places'][ $place ] ) || (int) $was['places'][ $place ] !== (int) $menu ) ) {
				$owner['places'][ $place ] = (int) $menu;
			}
		}

		// Widgets that are new or say something else.
		foreach ( $now['sidebars'] as $sidebar => $ids ) {
			foreach ( $ids as $id ) {
				$widget = self::widget( $id );

				if ( $widget && ( ! isset( $was['widgets'][ $id ] ) || $was['widgets'][ $id ] !== $now['widgets'][ $id ] ) ) {
					$owner['widgets'][ $id ] = array( $sidebar, $widget );
				}
			}
		}

		return $owner;
	}

	/**
	 * Take what the owner has changed out of a copy, so that going back leaves it alone.
	 *
	 * @param array $backup
	 * @return string[] What that is, in words.
	 */
	private static function spare( &$backup ) {
		if ( empty( $backup['owner'] ) ) {
			return array();
		}

		$owner = $backup['owner'];
		$said = array();
		$names = array(
			'blogname' => __( 'the title of the site', 'mantrabrain-starter-sites' ),
			'blogdescription' => __( 'the tagline', 'mantrabrain-starter-sites' ),
			'page_on_front' => __( 'the front page', 'mantrabrain-starter-sites' ),
			'show_on_front' => __( 'the front page', 'mantrabrain-starter-sites' ),
			'page_for_posts' => __( 'the page of the articles', 'mantrabrain-starter-sites' ),
			'sticky_posts' => __( 'the articles that stay on top', 'mantrabrain-starter-sites' ),
		);
		$front = array( 'show_on_front', 'page_on_front', 'page_for_posts' );

		// The page chosen for the front may have been one of those that are gone now.
		if ( array_intersect( $front, $owner['options'] ) && 'page' === get_option( 'show_on_front' ) && ! get_post( (int) get_option( 'page_on_front' ) ) ) {
			$owner['options'] = array_diff( $owner['options'], $front );
		} elseif ( array_intersect( array( 'show_on_front', 'page_on_front' ), $owner['options'] ) ) {
			$owner['options'] = array_unique( array_merge( $owner['options'], array( 'show_on_front', 'page_on_front' ) ) );
		}

		foreach ( $owner['options'] as $name ) {
			unset( $backup['options'][ $name ] );
			$said[] = isset( $names[ $name ] ) ? $names[ $name ] : __( 'settings of the shop', 'mantrabrain-starter-sites' );
		}

		$mods = array_diff( $owner['mods'], array( 'nav_menu_locations' ) );

		if ( $mods ) {
			$backup['mods'] = array_diff_key( $backup['mods'], array_flip( $mods ) );
			/* translators: %d: number of settings */
			$said[] = sprintf( _n( '%d setting of the theme', '%d settings of the theme', count( $mods ), 'mantrabrain-starter-sites' ), count( $mods ) );
		}

		$places = array_filter( $owner['places'], 'is_nav_menu' );

		if ( $places && isset( $backup['mods'] ) && array_key_exists( 'nav_menu_locations', $backup['mods'] ) ) {
			$backup['mods']['nav_menu_locations'] = array( $places + ( $backup['mods']['nav_menu_locations'] ? (array) $backup['mods']['nav_menu_locations'][0] : array() ) );
			$said[] = __( 'the menus you have put in place', 'mantrabrain-starter-sites' );
		}

		if ( $owner['css'] && null !== $backup['css'] ) {
			$backup['css'] = null;
			$said[] = __( 'the additional CSS', 'mantrabrain-starter-sites' );
		}

		if ( $owner['native'] && $backup['native'] ) {
			$backup['native'] = null;
			$said[] = __( 'the styles in the site editor', 'mantrabrain-starter-sites' );
		}

		if ( array_key_exists( 'sidebars_widgets', $backup['options'] ) ) {
			$sidebars = $backup['options']['sidebars_widgets'] ? (array) $backup['options']['sidebars_widgets'][0] : array();
			$there = self::sidebars_ids( self::sidebars( $sidebars ) );

			foreach ( $owner['widgets'] as $id => list($sidebar, $widget) ) {
				$option = 'widget_' . $widget[0];

				if ( array_key_exists( $option, $backup['options'] ) ) {
					$all = $backup['options'][ $option ] ? (array) $backup['options'][ $option ][0] : array( '_multiwidget' => 1 );
					$all[ $widget[1] ] = $widget[2];
					$backup['options'][ $option ] = array( $all );
				}
				if ( ! in_array( $id, $there, true ) ) {
					$sidebars[ $sidebar ] = isset( $sidebars[ $sidebar ] ) && is_array( $sidebars[ $sidebar ] ) ? $sidebars[ $sidebar ] : array();
					$sidebars[ $sidebar ][] = $id;
				}
			}

			$backup['options']['sidebars_widgets'] = array( $sidebars );

			if ( $owner['widgets'] ) {
				/* translators: %d: number of widgets */
				$said[] = sprintf( _n( '%d widget', '%d widgets', count( $owner['widgets'] ), 'mantrabrain-starter-sites' ), count( $owner['widgets'] ) );
			}
		}

		return array_values( array_unique( $said ) );
	}

	/**
	 * What the undo of an import or a launch leaves alone, because the owner has changed it.
	 *
	 * @param string $record
	 * @return string[]|null In words; null when the setup does not go back with it.
	 */
	public static function outlook( $record ) {
		$backup = self::get();

		if ( ! $backup || $backup['record'] !== $record ) {
			return null;
		}

		$backup['owner'] = isset( $backup['owner'] ) ? $backup['owner'] : self::compare( $backup );

		return self::spare( $backup );
	}

	/**
	 * The theme that has to be active before an import or a launch can be taken back.
	 *
	 * @param string $record
	 * @return string Folder of the theme, or nothing.
	 */
	public static function theme( $record ) {
		$backup = self::get();

		return $backup && $backup['record'] === $record && self::is_away( $backup ) && wp_get_theme( $backup['stylesheet'] )->exists() ? $backup['stylesheet'] : '';
	}

	/**
	 * Whether the newest copy belongs to this theme.
	 *
	 * @param string $theme
	 * @return bool
	 */
	public static function needs( $theme ) {
		$backup = self::get();

		return $backup && sanitize_key( $backup['stylesheet'] ) === $theme && self::is_away( $backup );
	}

	/**
	 * @param array $backup
	 * @return bool
	 */
	private static function is_away( $backup ) {
		return get_stylesheet() !== $backup['stylesheet'] && self::needs_theme( $backup );
	}

	/**
	 * What to say when the theme of that time is not active.
	 *
	 * @param string $theme
	 * @return \WP_Error
	 */
	public static function other_theme( $theme ) {
		/* translators: %s: name of a theme */
		return new \WP_Error( 'other_theme', sprintf( __( 'The earlier setup belongs to the theme %s. Activate that theme first. Nothing has been changed so far.', 'mantrabrain-starter-sites' ), wp_get_theme( $theme )->get( 'Name' ) ), array( 'status' => 409, 'theme' => $theme ) );
	}

	/**
	 * Whether going back needs the theme of that time.
	 *
	 * @param array $backup
	 * @return bool
	 */
	private static function needs_theme( $backup ) {
		return empty( $backup['sealed'] ) || ! empty( $backup['mods'] ) || null !== $backup['css'] || $backup['native']
			|| preg_grep( '/^(widget_|theme_mods_|sidebars_widgets$)/', array_keys( $backup['options'] ) );
	}

	/**
	 * Put single settings of the design back.
	 *
	 * @param array $mods All settings of a theme.
	 * @param array $was  name => array(value), or null when there was none.
	 * @return array
	 */
	private static function put_mods( $mods, $was ) {
		foreach ( $was as $name => $value ) {
			if ( null === $value ) {
				unset( $mods[ $name ] );
			} else {
				$mods[ $name ] = $value[0];
			}
		}

		return $mods;
	}

	/**
	 * An import in the row of copies is gone, but not by going back to its copy.
	 *
	 * When its content was removed, the next one leads back to the setup from before both. When it was only taken out of
	 * the history, its setup counts as the owner's from now on.
	 *
	 * @param string $record
	 * @param bool $was_removed
	 */
	public static function take_out( $record, $was_removed ) {
		$place = self::OPTION;
		$after_place = '';
		$after = null;
		$copy = self::get();

		while ( $copy && $copy['record'] !== $record ) {
			$after = $copy;
			$after_place = $place;
			$place = self::EARLIER . $copy['record'];
			$copy = get_option( $place );
			$copy = is_array( $copy ) && isset( $copy['record'], $copy['options'] ) ? $copy : null;
		}

		if ( ! $copy ) {
			return;
		}

		if ( $after && $was_removed ) {
			$options = $copy['options'];
			$css = $after['css'];

			if ( $copy['stylesheet'] !== $after['stylesheet'] ) {
				// Widgets and settings belong to another theme.
				foreach ( array_keys( $options ) as $name ) {
					if ( 0 === strpos( $name, 'widget_' ) || 0 === strpos( $name, 'theme_mods_' ) || 'sidebars_widgets' === $name ) {
						unset( $options[ $name ] );
					}
				}
			} else {
				$name = 'theme_mods_' . $copy['stylesheet'];
				$after['css'] = null === $copy['css'] ? $after['css'] : $copy['css'];
				$after['native'] = $copy['native'] ? $copy['native'] : $after['native'];

				if ( array_key_exists( $name, $options ) ) {
					unset( $after['mods'] );
				} elseif ( array_key_exists( $name, $after['options'] ) ) {
					$after['options'][ $name ] = array( self::put_mods( $after['options'][ $name ] ? (array) $after['options'][ $name ][0] : array(), isset( $copy['mods'] ) ? $copy['mods'] : array() ) );
				} else {
					$after['mods'] = ( isset( $copy['mods'] ) ? $copy['mods'] : array() ) + ( isset( $after['mods'] ) ? $after['mods'] : array() );
				}
			}

			// Only the first of the two has touched these, so what is by hand began after it.
			foreach ( isset( $copy['after'], $after['after'] ) ? array( 'sidebars_widgets' => array( 'sidebars', 'widgets' ), 'css' => array( 'css' ) ) : array() as $name => $parts ) {
				if ( 'css' === $name ? null === $css : ! array_key_exists( $name, $after['options'] ) ) {
					$after['after'] = array_intersect_key( $copy['after'], array_flip( $parts ) ) + $after['after'];
				}
			}

			$after['options'] = array_merge( $after['options'], $options );

			// What was changed by hand is found by comparing with the time after the first of the two that touched it.
			foreach ( isset( $copy['after'], $after['after'] ) ? array( 'options', 'mods' ) : array() as $part ) {
				$after['after'][ $part ] += $copy['after'][ $part ];
			}
			$after['menus'] = $copy['menus'] + $after['menus'];
			update_option( $after_place, $after, false );
		}

		// Close the gap in the row.
		$earlier = get_option( self::EARLIER . $record );
		delete_option( self::EARLIER . $record );

		if ( is_array( $earlier ) ) {
			update_option( $place, $earlier, false );
		} else {
			delete_option( $place );
		}
	}

	/**
	 * Add an option to the copy, before a starter site writes it.
	 *
	 * @param string $name
	 */
	public static function add_option( $name ) {
		$backup = self::get();

		if ( $backup && ! array_key_exists( $name, $backup['options'] ) ) {
			$backup['options'][ $name ] = self::read( $name );
			update_option( self::OPTION, $backup, false );
		}
	}

	/**
	 * Give a menu another name, so that a menu of the starter site can have it. The menu itself stays as it is.
	 *
	 * @param \WP_Term $menu
	 * @return string The new name.
	 */
	public static function set_menu_aside( $menu ) {
		$backup = self::get();
		$is_demo = get_term_meta( $menu->term_id, Content::META, true );

		/* translators: %s: name of a menu */
		$base = sprintf( __( '%s (before import)', 'mantrabrain-starter-sites' ), $menu->name );
		$name = $base;

		for ( $i = 2; get_term_by( 'name', $name, 'nav_menu' ); $i++ ) {
			$name = $base . ' ' . $i;
		}

		$done = wp_update_term( $menu->term_id, 'nav_menu', array( 'name' => wp_slash( $name ), 'slug' => sanitize_title( $name ) ) );

		if ( ! is_wp_error( $done ) && $backup && ! $is_demo && ! isset( $backup['menus'][ $menu->term_id ] ) ) {
			$backup['menus'][ $menu->term_id ] = array( 'name' => $menu->name, 'slug' => $menu->slug );
			update_option( self::OPTION, $backup, false );
		}

		return is_wp_error( $done ) ? $menu->name : $name;
	}

	/**
	 * Put everything back that the owner has not changed since.
	 *
	 * @return string[]|\WP_Error What stays, because the owner has changed it.
	 */
	public static function restore() {
		$backup = self::get();

		if ( ! $backup ) {
			return new \WP_Error( 'no_backup', __( 'There is no earlier setup to go back to.', 'mantrabrain-starter-sites' ) );
		}

		$theme = self::theme( $backup['record'] );

		if ( $theme ) {
			return self::other_theme( $theme );
		}

		$said = self::spare( $backup );

		if ( self::is_away( $backup ) ) {
			// The theme of that time is deleted. Its widgets and settings have no place to go back to.
			$backup['mods'] = array();
			$backup['css'] = null;
			$backup['native'] = null;
			$backup['sealed'] = true;
			$backup['options'] = array_diff_key( $backup['options'], array_flip( preg_grep( '/^(widget_|theme_mods_|sidebars_widgets$)/', array_keys( $backup['options'] ) ) ) );
		}

		// Widgets that only the starter site had.
		global $wpdb;
		foreach ( empty( $backup['sealed'] ) ? $wpdb->get_col( "SELECT option_name FROM $wpdb->options WHERE option_name LIKE 'widget\_%'" ) : array() as $name ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( ! isset( $backup['options'][ $name ] ) ) {
				$backup['options'][ $name ] = null;
			}
		}

		if ( ! empty( $backup['mods'] ) ) {
			$backup['options'][ 'theme_mods_' . $backup['stylesheet'] ] = array( self::put_mods( (array) get_option( 'theme_mods_' . $backup['stylesheet'], array() ), $backup['mods'] ) );
		}

		foreach ( $backup['options'] as $name => $value ) {
			if ( null === $value ) {
				delete_option( $name );
			} elseif ( in_array( $name, array( 'page_on_front', 'page_for_posts' ), true ) && $value[0] && ! get_post( $value[0] ) ) {
				update_option( $name, 0 );
			} else {
				update_option( $name, $value[0] );
			}
		}

		if ( null !== $backup['css'] && wp_get_custom_css() !== $backup['css'] ) {
			wp_update_custom_css_post( $backup['css'] );
		}

		if ( '' === $backup['css'] ) {
			// The setting of the theme says again that there is none, so ask for the post itself.
			foreach ( get_posts( array( 'post_type' => 'custom_css', 'post_status' => 'any', 'name' => sanitize_title( $backup['stylesheet'] ), 'numberposts' => 1 ) ) as $post ) {
				wp_delete_post( $post->ID, true );
			}
		}

		if ( ! empty( $backup['native'][0] ) && get_post( $backup['native'][0] ) ) {
			\Blocklify\Design\Styles::write_native( $backup['native'][0], $backup['native'][1] );
		}

		// Header and footer are drawn again: what they link to may have changed since the copy.
		\Blocklify\Builder\Frame::forget();
		\Blocklify\Builder\Announce::forget();

		foreach ( $backup['menus'] as $id => $menu ) {
			if ( is_nav_menu( $id ) && ! get_term_by( 'name', $menu['name'], 'nav_menu' ) ) {
				wp_update_term( $id, 'nav_menu', array( 'name' => wp_slash( $menu['name'] ), 'slug' => $menu['slug'] ) );
			}
		}

		self::take_out( $backup['record'], true );

		return $said;
	}
}
