<?php
/**
 * Public functions. Themes and plugins may call these; see docs/theme-integration.md.
 *
 * @package Blocklify
 */

defined( 'ABSPATH' ) || exit;

/**
 * Offer a starter site.
 *
 * @param string $slug Unique name of the site.
 * @param array  $args See docs/theme-integration.md.
 * @return bool
 */
function blocklify_ai_register_starter_site( $slug, $args ) {
	return Blocklify\Themes\Registry::add_site( $slug, $args );
}

/**
 * Tell Blocklify AI about a theme: its required and recommended plugins and its design defaults.
 *
 * @param string $stylesheet Folder of the theme.
 * @param array  $args See docs/theme-integration.md.
 * @return bool
 */
function blocklify_ai_register_theme( $stylesheet, $args ) {
	return Blocklify\Themes\Registry::add_theme( $stylesheet, $args );
}

/**
 * Add a section to the library, the builder and the AI generator.
 *
 * @param string $slug Unique name.
 * @param array  $args See docs/patterns.md.
 * @return bool
 */
function blocklify_ai_register_section( $slug, $args ) {
	return Blocklify\Patterns\Library::add( $slug, $args );
}

/**
 * Add an AI provider.
 *
 * @param string $id    Unique name.
 * @param string $class A class that extends Blocklify\Ai\Provider.
 * @return bool
 */
function blocklify_ai_register_ai_provider( $id, $class ) {
	return Blocklify\Ai\Providers::add( $id, $class );
}

/**
 * Address of a screen of the plugin.
 *
 * @param string $route For example "sites" or "settings/ai".
 * @return string
 */
function blocklify_ai_url( $route = '' ) {
	return admin_url( 'admin.php?page=blocklify-ai' ) . ( $route ? '#/' . $route : '' );
}

if ( ! function_exists( 'mb_starter_sites' ) ) {
	/**
	 * The plugin, under the name it had before version 2.0.
	 *
	 * @return Blocklify\Core\Plugin
	 */
	function mb_starter_sites() {
		return Blocklify\Core\Plugin::instance();
	}
}
