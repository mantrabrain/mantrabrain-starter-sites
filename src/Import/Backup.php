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
	 * Make the copy, right before an import or a launch changes the setup. The copy from before the last import waits
	 * until this one is taken back.
	 *
	 * @param string $record Import that is about to change the setup.
	 * @return bool
	 */
	public static function make($record) {
		global $wpdb;

		$backup = self::get();

		if ($backup && $backup['record'] === $record) {
			return true;
		}

		if ($backup) {
			update_option(self::EARLIER . $record, $backup, false);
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
	 * The import or the launch is done: forget what it has not touched. What the owner changes there from now on is no part
	 * of it, and going back must not take it away.
	 *
	 * @param string $record
	 */
	public static function seal($record) {
		$backup = self::get();

		if (!$backup || $backup['record'] !== $record || !empty($backup['sealed'])) {
			return;
		}

		global $wpdb;
		$mods = 'theme_mods_' . $backup['stylesheet'];

		// Widgets that only the starter site brought.
		foreach ($wpdb->get_col("SELECT option_name FROM $wpdb->options WHERE option_name LIKE 'widget\_%'") as $name) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if (!isset($backup['options'][$name])) {
				$backup['options'][$name] = null;
			}
		}

		// The design has many settings in one option.
		if (array_key_exists($mods, $backup['options'])) {
			$was = $backup['options'][$mods] ? (array) $backup['options'][$mods][0] : array();
			$now = (array) get_option($mods, array());
			$backup['mods'] = array();

			foreach (array_keys($was + $now) as $name) {
				if (!array_key_exists($name, $was)) {
					$backup['mods'][$name] = null;
				} elseif (!array_key_exists($name, $now) || maybe_serialize($now[$name]) !== maybe_serialize($was[$name])) {
					$backup['mods'][$name] = array($was[$name]);
				}
			}

			// Goes with the extra CSS.
			unset($backup['mods']['custom_css_post_id'], $backup['options'][$mods]);
		}

		$same = array();
		foreach ($backup['options'] as $name => $value) {
			if (maybe_serialize(self::read($name)) === maybe_serialize($value)) {
				$same[] = $name;
			}
		}

		// When the page at the front is deleted, WordPress changes all of these on its own.
		$front = array('show_on_front', 'page_on_front', 'page_for_posts');
		if (array_diff(array_intersect($front, array_keys($backup['options'])), $same)) {
			$same = array_diff($same, $front);
		}

		$backup['options'] = array_diff_key($backup['options'], array_flip($same));

		if (wp_get_custom_css($backup['stylesheet']) === $backup['css']) {
			$backup['css'] = null;
		}
		if ($backup['native'] && get_post_field('post_content', $backup['native'][0]) === $backup['native'][1]) {
			$backup['native'] = null;
		}

		$backup['sealed'] = true;
		update_option(self::OPTION, $backup, false);
	}

	/**
	 * Whether going back needs the theme of that time.
	 *
	 * @param array $backup
	 * @return bool
	 */
	private static function needs_theme($backup) {
		return empty($backup['sealed']) || !empty($backup['mods']) || null !== $backup['css'] || $backup['native']
			|| preg_grep('/^(widget_|theme_mods_|sidebars_widgets$)/', array_keys($backup['options']));
	}

	/**
	 * Put single settings of the design back.
	 *
	 * @param array $mods All settings of a theme.
	 * @param array $was  name => array(value), or null when there was none.
	 * @return array
	 */
	private static function put_mods($mods, $was) {
		foreach ($was as $name => $value) {
			if (null === $value) {
				unset($mods[$name]);
			} else {
				$mods[$name] = $value[0];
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
	public static function take_out($record, $was_removed) {
		$place = self::OPTION;
		$after_place = '';
		$after = null;
		$copy = self::get();

		while ($copy && $copy['record'] !== $record) {
			$after = $copy;
			$after_place = $place;
			$place = self::EARLIER . $copy['record'];
			$copy = get_option($place);
			$copy = is_array($copy) && isset($copy['record'], $copy['options']) ? $copy : null;
		}

		if (!$copy) {
			return;
		}

		if ($after && $was_removed) {
			$options = $copy['options'];

			if ($copy['stylesheet'] !== $after['stylesheet']) {
				// Widgets and settings belong to another theme.
				foreach (array_keys($options) as $name) {
					if (0 === strpos($name, 'widget_') || 0 === strpos($name, 'theme_mods_') || 'sidebars_widgets' === $name) {
						unset($options[$name]);
					}
				}
			} else {
				$name = 'theme_mods_' . $copy['stylesheet'];
				$after['css'] = null === $copy['css'] ? $after['css'] : $copy['css'];
				$after['native'] = $copy['native'] ? $copy['native'] : $after['native'];

				if (array_key_exists($name, $options)) {
					unset($after['mods']);
				} elseif (array_key_exists($name, $after['options'])) {
					$after['options'][$name] = array(self::put_mods($after['options'][$name] ? (array) $after['options'][$name][0] : array(), isset($copy['mods']) ? $copy['mods'] : array()));
				} else {
					$after['mods'] = (isset($copy['mods']) ? $copy['mods'] : array()) + (isset($after['mods']) ? $after['mods'] : array());
				}
			}

			$after['options'] = array_merge($after['options'], $options);
			$after['menus'] = $copy['menus'] + $after['menus'];
			update_option($after_place, $after, false);
		}

		// Close the gap in the row.
		$earlier = get_option(self::EARLIER . $record);
		delete_option(self::EARLIER . $record);

		if (is_array($earlier)) {
			update_option($place, $earlier, false);
		} else {
			delete_option($place);
		}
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

		if (get_stylesheet() !== $backup['stylesheet'] && self::needs_theme($backup)) {
			/* translators: %s: name of a theme */
			return new \WP_Error('other_theme', sprintf(__('The earlier setup belongs to the theme %s. Activate that theme first.', 'blocklify-ai'), wp_get_theme($backup['stylesheet'])->get('Name')));
		}

		// Widgets that only the starter site had.
		global $wpdb;
		foreach (empty($backup['sealed']) ? $wpdb->get_col("SELECT option_name FROM $wpdb->options WHERE option_name LIKE 'widget\_%'") : array() as $name) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if (!isset($backup['options'][$name])) {
				$backup['options'][$name] = null;
			}
		}

		if (!empty($backup['mods'])) {
			$backup['options']['theme_mods_' . $backup['stylesheet']] = array(self::put_mods((array) get_option('theme_mods_' . $backup['stylesheet'], array()), $backup['mods']));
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

		if (null !== $backup['css'] && wp_get_custom_css() !== $backup['css']) {
			wp_update_custom_css_post($backup['css']);
		}

		if ('' === $backup['css']) {
			// The setting of the theme says again that there is none, so ask for the post itself.
			foreach (get_posts(array('post_type' => 'custom_css', 'post_status' => 'any', 'name' => sanitize_title($backup['stylesheet']), 'numberposts' => 1)) as $post) {
				wp_delete_post($post->ID, true);
			}
		}

		if (!empty($backup['native'][0]) && get_post($backup['native'][0])) {
			\Blocklify\Design\Styles::write_native($backup['native'][0], $backup['native'][1]);
		}

		// Header and footer are drawn again: what they link to may have changed since the copy.
		\Blocklify\Builder\Frame::forget();
		\Blocklify\Builder\Announce::forget();

		foreach ($backup['menus'] as $id => $menu) {
			if (is_nav_menu($id) && !get_term_by('name', $menu['name'], 'nav_menu')) {
				wp_update_term($id, 'nav_menu', array('name' => wp_slash($menu['name']), 'slug' => $menu['slug']));
			}
		}

		self::take_out($backup['record'], true);

		return true;
	}
}
