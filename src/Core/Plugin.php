<?php
/**
 * Starts the modules.
 *
 * @package Blocklify
 */

namespace Blocklify\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin class.
 */
final class Plugin {

	/**
	 * Version, public since the first releases.
	 *
	 * @var string
	 */
	public $version = BLOCKLIFY_AI_VERSION;

	/**
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Every module hooks itself in. Nothing of it runs for visitors except design styles and the page template.
	 */
	public function boot() {
		$modules = array(
			'upgrade'  => Upgrade::class,
			'admin'    => \Blocklify\Admin\App::class,
			'editor'   => \Blocklify\Admin\Editor::class,
			'import'   => \Blocklify\Import\Job::class,
			'patterns' => \Blocklify\Patterns\Library::class,
			'forms'    => \Blocklify\Forms\Form::class,
			'messages' => \Blocklify\Forms\Messages::class,
			'canvas'   => \Blocklify\Builder\Canvas::class,
			'frame'    => \Blocklify\Builder\Frame::class,
			'announce' => \Blocklify\Builder\Announce::class,
			'preview'  => \Blocklify\Builder\Preview::class,
			'design'   => \Blocklify\Design\Styles::class,
			'cart'     => \Blocklify\Shop\Cart::class,
			'stories'  => \Blocklify\News\Stories::class,
			'rest'     => \Blocklify\Rest\Api::class,
			'tools'    => \Blocklify\Rest\Tools::class,
		);

		/**
		 * Filters the modules, each a class with a static hooks() method.
		 *
		 * @param string[] $modules
		 */
		foreach ( (array) apply_filters( 'blocklify_ai_modules', $modules ) as $module ) {
			if ( is_callable( array( $module, 'hooks' ) ) ) {
				call_user_func( array( $module, 'hooks' ) );
			}
		}

		add_action( 'init', array( $this, 'textdomain' ), 1 );

		do_action( 'blocklify_ai_loaded' );
		do_action( 'mantrabrain_starter_sites_loaded' );
	}

	/**
	 * Translations that come with the plugin. Those from WordPress.org load on their own.
	 */
	public function textdomain() {
		load_plugin_textdomain( 'blocklify-ai', false, dirname( plugin_basename( BLOCKLIFY_AI_FILE ) ) . '/languages' );
	}

	/**
	 * On activation.
	 */
	public static function activate() {
		if ( ! is_network_admin() ) {
			set_transient( 'blocklify_ai_welcome', 1, 30 );
		}
	}

	/**
	 * On deactivation: nothing may go on in the background.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( \Blocklify\Import\Job::CRON );
		wp_clear_scheduled_hook( \Blocklify\Forms\Messages::CRON );
	}
}
