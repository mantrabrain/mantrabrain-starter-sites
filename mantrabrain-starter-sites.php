<?php
/**
 * Plugin Name: Blocklify
 * Plugin URI: https://wordpress.org/plugins/mantrabrain-starter-sites/
 * Description: Build a whole website visually, or import a theme demo that looks like the demo. Undo every launch and import. Any theme, normal blocks, all free.
 * Version: 2.0.0
 * Author: MantraBrain
 * Author URI: https://mantrabrain.com
 * License: GPLv3 or later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: mantrabrain-starter-sites
 * Domain Path: /languages/
 * Requires at least: 6.5
 * Requires PHP: 7.4
 *
 * The folder and the main file keep the name of MantraBrain Starter Sites, the earlier name of this plugin, so that
 * existing sites get the update and themes that recommend the plugin still find it.
 *
 * @package Blocklify
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'BLOCKLIFY_AI_VERSION' ) ) {
	return;
}

define( 'BLOCKLIFY_AI_VERSION', '2.0.0' );
define( 'BLOCKLIFY_AI_FILE', __FILE__ );
define( 'BLOCKLIFY_AI_DIR', __DIR__ . '/' );
define( 'BLOCKLIFY_AI_MIN_PHP', '7.4' );
define( 'BLOCKLIFY_AI_MIN_WP', '6.5' );

// Names of the earlier versions, for themes and add-ons that check for them.
defined( 'MANTRABRAIN_STARTER_SITES_VERSION' ) || define( 'MANTRABRAIN_STARTER_SITES_VERSION', BLOCKLIFY_AI_VERSION );
defined( 'MANTRABRAIN_STARTER_SITES_PLUGIN_FILE' ) || define( 'MANTRABRAIN_STARTER_SITES_PLUGIN_FILE', __FILE__ );

if ( version_compare( PHP_VERSION, BLOCKLIFY_AI_MIN_PHP, '<' ) || version_compare( get_bloginfo( 'version' ), BLOCKLIFY_AI_MIN_WP, '<' ) ) {
	add_action( 'admin_notices', 'blocklify_ai_requirements_notice' );

	return;
}

spl_autoload_register(
	static function ( $name ) {
		if ( 0 === strpos( $name, 'Blocklify\\' ) ) {
			$file = BLOCKLIFY_AI_DIR . 'src/' . str_replace( '\\', '/', substr( $name, 10 ) ) . '.php';

			if ( is_file( $file ) ) {
				require $file;
			}
		}
	}
);

require BLOCKLIFY_AI_DIR . 'src/functions.php';

register_activation_hook( __FILE__, array( 'Blocklify\Core\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Blocklify\Core\Plugin', 'deactivate' ) );

Blocklify\Core\Plugin::instance()->boot();

/**
 * Says what the site needs before the plugin can work.
 */
function blocklify_ai_requirements_notice() {
	if ( current_user_can( 'activate_plugins' ) ) {
		/* translators: 1: PHP version, 2: WordPress version */
		echo '<div class="notice notice-error"><p>' . esc_html( sprintf( __( 'Blocklify needs PHP %1$s and WordPress %2$s or newer. It is switched off until then.', 'mantrabrain-starter-sites' ), BLOCKLIFY_AI_MIN_PHP, BLOCKLIFY_AI_MIN_WP ) ) . '</p></div>';
	}
}
