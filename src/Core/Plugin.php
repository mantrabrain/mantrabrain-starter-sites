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
			'cache'    => Cache::class,
			'admin'    => \Blocklify\Admin\App::class,
			'editor'   => \Blocklify\Admin\Editor::class,
			'import'   => \Blocklify\Import\Job::class,
			'patterns' => \Blocklify\Patterns\Library::class,
			'lists'    => \Blocklify\Lists\Lists::class,
			'forms'    => \Blocklify\Forms\Form::class,
			'messages' => \Blocklify\Forms\Messages::class,
			'news'     => \Blocklify\Forms\Newsletter::class,
			'hook'     => \Blocklify\Forms\Hook::class,
			'canvas'   => \Blocklify\Builder\Canvas::class,
			'frame'    => \Blocklify\Builder\Frame::class,
			'menu'     => \Blocklify\Builder\Menu::class,
			'announce' => \Blocklify\Builder\Announce::class,
			'preview'  => \Blocklify\Builder\Preview::class,
			'share'    => \Blocklify\Builder\Share::class,
			'design'   => \Blocklify\Design\Styles::class,
			'when'     => \Blocklify\Design\When::class,
			'needs'    => \Blocklify\Design\Needs::class,
			'cart'     => \Blocklify\Shop\Cart::class,
			'partners' => \Blocklify\Partners\Partners::class,
			'blocks'   => \Blocklify\Blocks\Group::class,
			'tabs'     => \Blocklify\Blocks\Tabs::class,
			'extra'    => \Blocklify\Blocks\Extra::class,
			'data'     => \Blocklify\Blocks\Data::class,
			'others'   => \Blocklify\Blocks\Others::class,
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
		add_filter( 'wpmu_drop_tables', array( \Blocklify\Lists\Index::class, 'drop' ), 10, 2 );
		add_filter( 'load_script_translation_file', array( $this, 'script_translations' ), 10, 3 );

		do_action( 'blocklify_ai_loaded' );
		do_action( 'mantrabrain_starter_sites_loaded' );
	}

	/**
	 * Translations. WordPress.org names its files after the folder of the plugin, which kept its earlier name, so WordPress
	 * would not find them for this text domain on its own.
	 */
	public function textdomain() {
		$file = WP_LANG_DIR . '/plugins/mantrabrain-starter-sites-' . determine_locale() . '.mo';

		if ( is_readable( $file ) ) {
			load_textdomain( 'blocklify-ai', $file );
		}

		load_plugin_textdomain( 'blocklify-ai', false, dirname( plugin_basename( BLOCKLIFY_AI_FILE ) ) . '/languages' );
	}

	/**
	 * The same for the texts of the scripts.
	 *
	 * @param string|false $file
	 * @param string       $handle
	 * @param string       $domain
	 * @return string|false
	 */
	public function script_translations( $file, $handle, $domain ) {
		if ( 'blocklify-ai' !== $domain || ! $file || is_readable( $file ) ) {
			return $file;
		}

		$other = WP_LANG_DIR . '/plugins/' . preg_replace( '/^blocklify-ai-/', 'mantrabrain-starter-sites-', basename( $file ) );

		return is_readable( $other ) ? $other : $file;
	}

	/**
	 * On activation.
	 */
	public static function activate() {
		if ( ! is_network_admin() ) {
			set_transient( 'blocklify_ai_welcome', 1, 30 );
		}

		// Days on which a page changes were taken off the calendar when the plugin was switched off.
		add_action( 'shutdown', array( \Blocklify\Design\When::class, 'plan_all' ) );
	}

	/**
	 * On deactivation: nothing may go on in the background.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( \Blocklify\Import\Job::CRON );
		wp_clear_scheduled_hook( \Blocklify\Forms\Messages::CRON );
		wp_unschedule_hook( \Blocklify\Design\When::EVENT );
		wp_unschedule_hook( \Blocklify\Forms\Newsletter::RETRY );
		wp_unschedule_hook( \Blocklify\Forms\Hook::RETRY );
		wp_clear_scheduled_hook( \Blocklify\Lists\Index::CRON );
	}
}
