<?php
/**
 * Starts the modules.
 *
 * @package Mantrio
 */

namespace Mantrio\Core;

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
	public $version = MANTRIO_VERSION;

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
			'admin'    => \Mantrio\Admin\App::class,
			'editor'   => \Mantrio\Admin\Editor::class,
			'import'   => \Mantrio\Import\Job::class,
			'patterns' => \Mantrio\Patterns\Library::class,
			'lists'    => \Mantrio\Lists\Lists::class,
			'forms'    => \Mantrio\Forms\Form::class,
			'messages' => \Mantrio\Forms\Messages::class,
			'reviews'  => \Mantrio\Forms\Reviews::class,
			'news'     => \Mantrio\Forms\Newsletter::class,
			'hook'     => \Mantrio\Forms\Hook::class,
			'canvas'   => \Mantrio\Builder\Canvas::class,
			'frame'    => \Mantrio\Builder\Frame::class,
			'menu'     => \Mantrio\Builder\Menu::class,
			'announce' => \Mantrio\Builder\Announce::class,
			'bar'      => \Mantrio\Builder\Bar::class,
			'language' => \Mantrio\Builder\Language::class,
			'spoken'   => \Mantrio\Builder\Spoken::class,
			'preview'  => \Mantrio\Builder\Preview::class,
			'share'    => \Mantrio\Builder\Share::class,
			'save'     => \Mantrio\Carry\Save::class,
			'room'     => \Mantrio\Carry\Room::class,
			'address'  => \Mantrio\Builder\Addresses::class,
			'sign'     => \Mantrio\Builder\Sign::class,
			'design'   => \Mantrio\Design\Styles::class,
			'when'     => \Mantrio\Design\When::class,
			'needs'    => \Mantrio\Design\Needs::class,
			'cart'     => \Mantrio\Shop\Cart::class,
			'partners' => \Mantrio\Partners\Partners::class,
			'blocks'   => \Mantrio\Blocks\Group::class,
			'tabs'     => \Mantrio\Blocks\Tabs::class,
			'extra'    => \Mantrio\Blocks\Extra::class,
			'data'     => \Mantrio\Blocks\Data::class,
			'others'   => \Mantrio\Blocks\Others::class,
			'stories'  => \Mantrio\News\Stories::class,
			'rest'     => \Mantrio\Rest\Api::class,
			'tools'    => \Mantrio\Rest\Tools::class,
			'files'    => \Mantrio\Rest\Files::class,
			'agent'    => \Mantrio\Agent\Agent::class,
		);

		/**
		 * Filters the modules, each a class with a static hooks() method.
		 *
		 * @param string[] $modules
		 */
		foreach ( (array) apply_filters( 'mantrio_modules', $modules ) as $module ) {
			if ( is_callable( array( $module, 'hooks' ) ) ) {
				call_user_func( array( $module, 'hooks' ) );
			}
		}

		add_filter( 'wpmu_drop_tables', array( \Mantrio\Lists\Index::class, 'drop' ), 10, 2 );

		do_action( 'mantrio_loaded' );
		do_action( 'mantrabrain_starter_sites_loaded' );
	}

	/**
	 * On activation.
	 */
	public static function activate() {
		if ( ! is_network_admin() ) {
			set_transient( 'mantrio_welcome', 1, 30 );
		}

		// Days on which a page changes were taken off the calendar when the plugin was switched off.
		add_action( 'shutdown', array( \Mantrio\Design\When::class, 'plan_all' ) );
	}

	/**
	 * On deactivation: nothing may go on in the background.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( \Mantrio\Import\Job::CRON );
		wp_clear_scheduled_hook( \Mantrio\Forms\Messages::CRON );
		wp_unschedule_hook( \Mantrio\Design\When::EVENT );
		wp_unschedule_hook( \Mantrio\Carry\Room::EVENT );
		wp_unschedule_hook( \Mantrio\Forms\Newsletter::RETRY );
		wp_unschedule_hook( \Mantrio\Forms\Hook::RETRY );
		wp_clear_scheduled_hook( \Mantrio\Lists\Index::CRON );
	}
}
