<?php
/**
 * Who may do what.
 *
 * @package Blocklify
 */

namespace Blocklify\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Access class.
 */
final class Access {

	/**
	 * Import a starter site or undo it: this changes the whole site.
	 *
	 * @return bool
	 */
	public static function import() {
		return current_user_can( 'switch_themes' ) && current_user_can( 'import' ) && current_user_can( 'edit_theme_options' );
	}

	/**
	 * Change the settings and the AI keys.
	 *
	 * @return bool
	 */
	public static function manage() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Build pages.
	 *
	 * @return bool
	 */
	public static function build() {
		return current_user_can( 'edit_pages' ) && self::has_role( 'roles_build' );
	}

	/**
	 * Write CSS for the whole website. Editors may not: it can change every page.
	 *
	 * @return bool
	 */
	public static function css() {
		return current_user_can( 'edit_css' ) && current_user_can( 'edit_theme_options' );
	}

	/**
	 * Use the AI, which costs the owner money.
	 *
	 * @return bool
	 */
	public static function ai() {
		return current_user_can( 'edit_pages' ) && self::has_role( 'roles_ai' );
	}

	/**
	 * @param string $setting
	 * @return bool
	 */
	private static function has_role( $setting ) {
		$user = wp_get_current_user();

		return is_super_admin( $user->ID ) || array_intersect( (array) Settings::get( $setting ), (array) $user->roles );
	}
}
