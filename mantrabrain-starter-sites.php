<?php
/**
 * Plugin Name: Mantrio – Website Builder, Page Builder & Templates
 * Plugin URI: https://wordpress.org/plugins/mantrabrain-starter-sites/
 * Description: Build your whole website in one studio, or import a theme demo that looks like the demo. Undo every launch and import. Any theme, normal blocks, all free.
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
 * @package Mantrio
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'MANTRIO_VERSION' ) ) {
	return;
}

define( 'MANTRIO_VERSION', '2.0.0' );
define( 'MANTRIO_FILE', __FILE__ );
define( 'MANTRIO_DIR', __DIR__ . '/' );
define( 'MANTRIO_MIN_PHP', '7.4' );
define( 'MANTRIO_MIN_WP', '6.5' );

// Names of the earlier versions, for themes and add-ons that check for them.
defined( 'MANTRABRAIN_STARTER_SITES_VERSION' ) || define( 'MANTRABRAIN_STARTER_SITES_VERSION', MANTRIO_VERSION );
defined( 'MANTRABRAIN_STARTER_SITES_PLUGIN_FILE' ) || define( 'MANTRABRAIN_STARTER_SITES_PLUGIN_FILE', __FILE__ );

if ( version_compare( PHP_VERSION, MANTRIO_MIN_PHP, '<' ) || version_compare( get_bloginfo( 'version' ), MANTRIO_MIN_WP, '<' ) ) {
	add_action( 'admin_notices', 'mantrio_requirements_notice' );

	return;
}

spl_autoload_register(
	static function ( $name ) {
		if ( 0 === strpos( $name, 'Mantrio\\' ) ) {
			$file = MANTRIO_DIR . 'src/' . str_replace( '\\', '/', substr( $name, strlen( 'Mantrio\\' ) ) ) . '.php';

			if ( is_file( $file ) ) {
				require $file;
			}
		}
	}
);

require MANTRIO_DIR . 'src/functions.php';

register_activation_hook( __FILE__, array( 'Mantrio\Core\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Mantrio\Core\Plugin', 'deactivate' ) );

Mantrio\Core\Plugin::instance()->boot();

/**
 * Says what the site needs before the plugin can work.
 */
function mantrio_requirements_notice() {
	if ( current_user_can( 'activate_plugins' ) ) {
		/* translators: 1: PHP version, 2: WordPress version */
		echo '<div class="notice notice-error"><p>' . esc_html( sprintf( __( 'Mantrio needs PHP %1$s and WordPress %2$s or newer. It is switched off until then.', 'mantrabrain-starter-sites' ), MANTRIO_MIN_PHP, MANTRIO_MIN_WP ) ) . '</p></div>';
	}
}
