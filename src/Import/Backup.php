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
		$backup = get_option(self::OPTION);

		return is_array($backup) && isset($backup['options']) ? $backup : null;
	}

	/**
	 * Make the copy. A copy from before an earlier import is kept: it is the owner's own site.
	 *
	 * A launch of an own website is different: taking it back leads to the site right before it. So it gets a copy of
	 * its own, and the earlier copy waits.
	 *
	 * @param string $record Import that is about to change the setup.
	 * @param bool $is_launch
	 * @return bool
	 */
	public static function make($record, $is_launch = false) {
		global $wpdb;

		$backup = self::get();

		if ($backup && $backup['record'] === $record) {
			return true;
		}

		if ($backup && $is_launch) {
			update_option(self::EARLIER . $record, $backup, false);
		} elseif ($backup && $backup['stylesheet'] === get_stylesheet()) {
			$backup['record'] = $record;
			update_option(self::OPTION, $backup, false);

			return true;
		}

		$names = array(
			'theme_mods_' . get_stylesheet(), 'sidebars_widgets', 'sticky_posts',
			'blogname', 'blogdescription', 'show_on_front', 'page_on_front', 'page_for_posts',
			'woocommerce_shop_page_id', 'woocommerce_cart_page_id', 'woocommerce_checkout_page_id', 'woocommerce_myaccount_page_id',
			'elementor_scheme_color', 'elementor_scheme_typography', 'elementor_scheme_color-picker',
			'ambikly_settings_pages', 'mantrabrain_starter_sites_activated_id', 'blocklify_ai_styles', 'blocklify_ai_frame',
		);

		$names = array_merge($names, $wpdb->get_col("SELECT option_name FROM $wpdb->options WHERE option_name LIKE 'widget\_%'")); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$backup = array('time' => time(), 'record' => $record, 'stylesheet' => get_stylesheet(), 'options' => array(), 'menus' => array(), 'css' => wp_get_custom_css(), 'native' => null);

		$native = \Blocklify\Design\Styles::native_id();

		if ($native) {
			$backup['native'] = array($native, get_post_field('post_content', $native));
		}

		foreach ($names as $name) {
			$backup['options'][$name] = self::read($name);
		}

		update_option(self::OPTION, $backup, false);

		return (bool) self::get();
	}

	/**
	 * An option as it is now; null when there is none.
	 *
	 * @param string $name
	 * @return array|null
	 */
	private static function read($name) {
		$value = get_option($name, null);

		return null === $value ? null : array($value);
	}

	/**
	 * Add an option to the copy, before a starter site writes it.
	 *
	 * @param string $name
	 */
	public static function add_option($name) {
		$backup = self::get();

		if ($backup && !array_key_exists($name, $backup['options'])) {
			$backup['options'][$name] = self::read($name);
			update_option(self::OPTION, $backup, false);
		}
	}

	/**
	 * Give a menu another name, so that a menu of the starter site can have it. The menu itself stays as it is.
	 *
	 * @param \WP_Term $menu
	 */
	public static function set_menu_aside($menu) {
		$backup = self::get();
		$is_demo = get_term_meta($menu->term_id, Content::META, true);

		/* translators: %s: name of a menu */
		$name = $base = sprintf(__('%s (before import)', 'blocklify-ai'), $menu->name);

		for ($i = 2; get_term_by('name', $name, 'nav_menu'); $i++) {
			$name = $base . ' ' . $i;
		}

		$done = wp_update_term($menu->term_id, 'nav_menu', array('name' => wp_slash($name), 'slug' => sanitize_title($name)));

		if (!is_wp_error($done) && $backup && !$is_demo && !isset($backup['menus'][$menu->term_id])) {
			$backup['menus'][$menu->term_id] = array('name' => $menu->name, 'slug' => $menu->slug);
			update_option(self::OPTION, $backup, false);
		}
	}

	/**
	 * Put everything back.
	 *
	 * @return true|\WP_Error
	 */
	public static function restore() {
		$backup = self::get();

		if (!$backup) {
			return new \WP_Error('no_backup', __('There is no earlier setup to go back to.', 'blocklify-ai'));
		}

		if (get_stylesheet() !== $backup['stylesheet']) {
			/* translators: %s: name of a theme */
			return new \WP_Error('other_theme', sprintf(__('The earlier setup belongs to the theme %s. Activate that theme first.', 'blocklify-ai'), wp_get_theme($backup['stylesheet'])->get('Name')));
		}

		// Widgets that only the starter site had.
		global $wpdb;
		foreach ($wpdb->get_col("SELECT option_name FROM $wpdb->options WHERE option_name LIKE 'widget\_%'") as $name) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if (!isset($backup['options'][$name])) {
				$backup['options'][$name] = null;
			}
		}

		foreach ($backup['options'] as $name => $value) {
			if (null === $value) {
				delete_option($name);
			} elseif (in_array($name, array('page_on_front', 'page_for_posts'), true) && $value[0] && !get_post($value[0])) {
				update_option($name, 0);
			} else {
				update_option($name, $value[0]);
			}
		}

		if (wp_get_custom_css() !== $backup['css']) {
			wp_update_custom_css_post($backup['css']);
		}

		if (!empty($backup['native'][0]) && get_post($backup['native'][0])) {
			\Blocklify\Design\Styles::write_native($backup['native'][0], $backup['native'][1]);
		}

		foreach ($backup['menus'] as $id => $menu) {
			if (is_nav_menu($id) && !get_term_by('name', $menu['name'], 'nav_menu')) {
				wp_update_term($id, 'nav_menu', array('name' => wp_slash($menu['name']), 'slug' => $menu['slug']));
			}
		}

		$earlier = get_option(self::EARLIER . $backup['record']);
		delete_option(self::EARLIER . $backup['record']);

		if (is_array($earlier)) {
			update_option(self::OPTION, $earlier, false);
		} else {
			delete_option(self::OPTION);
		}

		return true;
	}
}
