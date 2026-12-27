<?php
/**
 * Runs an import, or takes one back, in short steps.
 *
 * The screen asks for one step after the other. When the browser tab is closed, WP-Cron goes on with the job. Every step
 * can be repeated, so a server that stops in the middle does no harm.
 *
 * @package Mantrio
 */

namespace Mantrio\Import;

use Mantrio\Builder\Composer;
use Mantrio\Core\History;
use Mantrio\Core\Settings;
use Mantrio\Themes\Registry;

defined( 'ABSPATH' ) || exit;

/**
 * Job class.
 */
final class Job {

	const OPTION = 'mantrio_job';
	const LOCK   = 'mantrio_job_lock';
	const CRON   = 'mantrio_job_step';
	const THEME  = 'mantrio_theme_before';
	const STOP   = 'mantrio_job_stop';
	const MOST   = 50 * MB_IN_BYTES;

	/**
	 * Whether this request holds the lock.
	 *
	 * @var bool
	 */
	private static $is_mine = false;

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( self::CRON, array( __CLASS__, 'cron' ) );
	}

	/**
	 * Parts of a site that can be chosen.
	 *
	 * @return string[]
	 */
	public static function parts() {
		return array( 'pages', 'posts', 'other', 'media', 'menus', 'design', 'widgets', 'identity', 'language' );
	}

	/**
	 * Name of a step, as the screen shows it.
	 *
	 * @return string[]
	 */
	public static function steps() {
		return array(
			'download' => __( 'Fetching and checking the files', 'mantrabrain-starter-sites' ),
			'backup'   => __( 'Saving your current setup', 'mantrabrain-starter-sites' ),
			'clean'    => __( 'Removing the earlier demo content', 'mantrabrain-starter-sites' ),
			'shop'     => __( 'Adding the products', 'mantrabrain-starter-sites' ),
			'content'  => __( 'Importing content and images', 'mantrabrain-starter-sites' ),
			'connect'  => __( 'Connecting links and menus', 'mantrabrain-starter-sites' ),
			'design'   => __( 'Applying the design', 'mantrabrain-starter-sites' ),
			'widgets'  => __( 'Placing the widgets', 'mantrabrain-starter-sites' ),
			'photos'   => __( 'Adding the photos', 'mantrabrain-starter-sites' ),
			'pages'    => __( 'Making the pages', 'mantrabrain-starter-sites' ),
			'finish'   => __( 'Finishing', 'mantrabrain-starter-sites' ),
			'remove'   => __( 'Removing the imported content', 'mantrabrain-starter-sites' ),
			'restore'  => __( 'Bringing back your earlier setup', 'mantrabrain-starter-sites' ),
		);
	}

	/**
	 * @return array|null
	 */
	public static function get() {
		wp_cache_delete( self::OPTION, 'options' );
		$job = get_option( self::OPTION );

		return is_array( $job ) && isset( $job['id'] ) ? $job : null;
	}

	/**
	 * What the screen may know about the job.
	 *
	 * @return array|null
	 */
	public static function status() {
		$job = self::get();

		if ( ! $job ) {
			return null;
		}

		$names = self::steps();
		$steps = array();
		$at    = array_search( $job['step'], $job['steps'], true );

		foreach ( $job['steps'] as $i => $step ) {
			$steps[] = array(
				'name'  => $step,
				'label' => $names[ $step ],
				'state' => 'done' === $job['status'] || $i < $at ? 'done' : ( $i === $at ? $job['status'] : 'waiting' ),
			);
		}

		$part = $job['total'] ? min( 1, $job['done'] / $job['total'] ) : 0;

		return array(
			'id'       => $job['id'],
			'record'   => $job['record'],
			'type'     => $job['type'],
			'title'    => $job['title'],
			'status'   => $job['status'],
			'steps'    => $steps,
			'progress' => 'done' === $job['status'] ? 100 : (int) round( self::weight( $job['steps'], $at, $part ) ),
			'done'     => $job['done'],
			'total'    => $job['total'],
			'counts'   => $job['counts'],
			'notes'    => array_slice( $job['notes'], -50 ),
			'error'    => $job['error'],
			'result'   => $job['result'],
			'background' => (bool) Settings::get( 'background' ),
		);
	}

	/**
	 * Progress in percent: the long steps count for more.
	 *
	 * @param string[] $steps
	 * @param int      $at
	 * @param float    $part How much of the current step is done.
	 * @return float
	 */
	private static function weight( $steps, $at, $part ) {
		$long = array(
			'download' => 6,
			'shop'     => 25,
			'content'  => 70,
			'photos'   => 40,
			'pages'    => 30,
			'remove'   => 60,
		);
		$sum  = 0;
		$done = 0;

		foreach ( $steps as $i => $step ) {
			$weight = isset( $long[ $step ] ) ? $long[ $step ] : 5;
			$sum   += $weight;
			$done  += $i < $at ? $weight : ( $i === $at ? $weight * $part : 0 );
		}

		return $sum ? 100 * $done / $sum : 0;
	}

	/**
	 * Start an import.
	 *
	 * @param array $site  From the registry, or an AI site with "pages".
	 * @param array $parts name => bool.
	 * @param array $args  clean, type, project.
	 * @return true|\WP_Error
	 */
	public static function start( $site, $parts, $args = array() ) {
		$free = self::is_free();

		if ( is_wp_error( $free ) ) {
			return $free;
		}

		if ( ! empty( $site['locked'] ) ) {
			return new \WP_Error( 'locked', __( 'This site belongs to the Pro version of the theme.', 'mantrabrain-starter-sites' ), array( 'status' => 403 ) );
		}

		if ( ! $site['fits_theme'] ) {
			/* translators: %s: name of a theme */
			return new \WP_Error( 'theme', sprintf( __( 'Activate the theme %s first.', 'mantrabrain-starter-sites' ), $site['theme_name'] ), array( 'status' => 409 ) );
		}

		$kit   = 'kit' === $site['kind'];
		$clean = ! empty( $args['clean'] );

		if ( ! $kit && ! array_filter( array_intersect_key( (array) $parts, array_flip( self::parts() ) ) ) ) {
			return new \WP_Error( 'nothing', __( 'Choose at least one part to import.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		}

		$steps = $kit
			? array( 'backup', 'clean', 'photos', 'pages', 'finish' )
			: array( 'download', 'backup', 'clean', 'shop', 'content', 'connect', 'design', 'widgets', 'finish' );

		if ( ! $clean ) {
			$steps = array_values( array_diff( $steps, array( 'clean' ) ) );
		}
		if ( empty( $parts['widgets'] ) ) {
			$steps = array_values( array_diff( $steps, array( 'widgets' ) ) );
		}
		if ( empty( $parts['other'] ) || empty( $site['ambikly'] ) ) {
			$steps = array_values( array_diff( $steps, array( 'shop' ) ) );
		}

		$chosen = array();
		foreach ( self::parts() as $part ) {
			$chosen[ $part ] = ! empty( $parts[ $part ] );
		}

		// Two windows may ask at the same moment.
		if ( ! self::lock() || is_wp_error( self::is_free() ) ) {
			self::unlock();

			return self::busy();
		}

		$theme  = get_option( self::THEME );
		$record = History::add(
			array(
				'type'   => isset( $args['type'] ) ? $args['type'] : ( $kit ? 'kit' : 'import' ),
				'title'  => $site['title'],
				'source' => isset( $args['project'] ) ? $args['project'] : $site['id'],
				'before' => ! $kit && is_array( $theme ) && get_stylesheet() === $theme['to'] ? $theme['from'] : '',
			)
		);

		if ( ! $kit ) {
			delete_option( self::THEME );
		}

		self::save(
			self::blank(
				array(
					'type'    => 'import',
					'record'  => $record,
					'title'   => $site['title'],
					'site'    => $site,
					'parts'   => $chosen,
					'args'    => $args,
					'steps'   => $steps,
					'step'    => $steps[0],
				)
			)
		);
		self::unlock();

		return true;
	}

	/**
	 * What taking an import or a launch back would do. Nothing is changed.
	 *
	 * @param string $record Id in the history.
	 * @return array
	 */
	public static function outlook( $record ) {
		$job   = self::get();
		$since = $job && 'failed' === $job['status'] && $job['record'] === $record ? $job['updated'] : 0;
		$pages = Composer::outlook( $record );
		$gone  = array();
		$stay  = $pages['stay'];
		$until = microtime( true ) + 4;
		$later = '';
		$used  = 0;

		foreach ( array_keys( $pages['later'] ) as $id ) {
			$later .= get_post_field( 'post_content', $id );
		}

		foreach ( Content::ids( "p.post_type <> 'nav_menu_item'", 0, $record ) as $id ) {
			if ( isset( $pages['later'][ $id ] ) ) {
				continue;
			}

			$type = get_post_type( $id );

			if ( 'attachment' !== $type && ( Content::is_changed( $id ) || ( $since && Content::is_later( $id, $since ) ) ) ) {
				$stay[ $id ] = get_the_title( $id );
			} elseif ( 'attachment' === $type && microtime( true ) < $until && Content::is_used( $id, $record, $later ) ) {
				++$used;
			} else {
				$gone[ $type ] = isset( $gone[ $type ] ) ? $gone[ $type ] + 1 : 1;
			}
		}

		foreach ( Extras::get( $record ) as $row ) {
			if ( in_array( $row[0], array( 'sample', 'locale' ), true ) ) {
				continue;
			}

			$kind          = in_array( $row[0], array( 'product', 'trip' ), true ) ? $row[0] : 'terms';
			$gone[ $kind ] = isset( $gone[ $kind ] ) ? $gone[ $kind ] + 1 : 1;
		}

		// Entries of a list are called what the list is called.
		$names = array();
		foreach ( array_keys( $gone ) as $type ) {
			$object = get_post_type_object( $type );
			if ( $object ) {
				$names[ $type ] = $object->labels->name;
			}
		}

		$setup = Backup::outlook( $record );
		$theme = Backup::theme( $record );

		$before = self::theme_before( $record );

		return array(
			'gone'   => $gone,
			'names'  => $names,
			'back'   => array_values( $pages['back'] ),
			'stay'   => array_values( $stay ),
			'shared' => $used,
			'later'  => count( $pages['later'] ),
			'setup'  => null !== $setup,
			'own'    => $setup ? $setup : array(),
			'before' => $before ? array( 'slug' => $before, 'name' => wp_get_theme( $before )->get( 'Name' ) ) : null,
			'theme'  => $theme ? array( 'slug' => $theme, 'name' => wp_get_theme( $theme )->get( 'Name' ) ) : null,
		);
	}

	/**
	 * The theme from before the one that was installed for this demo.
	 *
	 * @param string $record Id in the history.
	 * @return string Folder, or nothing when there is no way back or somebody has chosen another theme since.
	 */
	private static function theme_before( $record ) {
		$item   = History::get( $record );
		$backup = Backup::get();

		// A later import has made the site what it is now. Its undo comes first.
		if ( ! $backup || $backup['record'] !== $record ) {
			return '';
		}

		$theme = $item && ! empty( $item['before'] ) ? wp_get_theme( $item['before'] ) : null;

		return $theme && $theme->exists() && $theme->is_allowed() && get_stylesheet() === $item['theme'] && current_user_can( 'switch_themes' ) ? $item['before'] : '';
	}

	/**
	 * Start to take an import back.
	 *
	 * @param string $record     Id in the history.
	 * @param bool   $with_theme Also go back to the theme from before.
	 * @return true|\WP_Error
	 */
	public static function undo( $record, $with_theme = false ) {
		$job = self::get();

		// An import that stopped on the way does not have to be ended first.
		if ( $job && 'failed' === $job['status'] && 'import' === $job['type'] && $job['record'] === $record ) {
			self::cancel();
		}

		$free = self::is_free();

		if ( is_wp_error( $free ) ) {
			return $free;
		}

		$item = History::get( $record );

		if ( ! $item || ! $item['undo'] ) {
			return new \WP_Error( 'no_undo', __( 'This import cannot be undone.', 'mantrabrain-starter-sites' ), array( 'status' => 409 ) );
		}

		if ( ! self::lock() || is_wp_error( self::is_free() ) ) {
			self::unlock();

			return self::busy();
		}

		$backup = Backup::get();
		$steps  = array( 'remove' );
		$theme  = Backup::theme( $record );

		if ( $theme ) {
			self::unlock();

			return Backup::other_theme( $theme );
		}

		// The setup only goes back when this import was the last one to change it. Editors take back only their own launches, and
		// the copy holds only what the launch itself has changed.
		if ( $backup && $backup['record'] === $record ) {
			$steps[] = 'restore';
		}

		$steps[] = 'finish';

		self::save(
			self::blank(
				array(
					'type'   => 'undo',
					'record' => $record,
					'title'  => $item['title'],
					'steps'  => $steps,
					'step'   => 'remove',
					'args'   => array( 'theme' => $with_theme ? self::theme_before( $record ) : '' ),
					'total'  => count( Content::ids( '1=1', 0, $record ) ) + count( Extras::get( $record ) ),
				)
			)
		);
		self::unlock();

		return true;
	}

	/**
	 * @param array $job
	 * @return array
	 */
	private static function blank( $job ) {
		return array_merge(
			array(
				'id'      => strtolower( wp_generate_password( 12, false ) ),
				'status'  => 'running',
				'user'    => get_current_user_id(),
				'site'    => array(),
				'parts'   => array(),
				'args'    => array(),
				'dir'     => '',
				'state'   => array(),
				'tries'   => 0,
				'done'    => 0,
				'total'   => 0,
				'counts'  => array(),
				'notes'   => array(),
				'error'   => '',
				'result'  => array(),
				'updated' => time(),
			),
			$job
		);
	}

	/**
	 * @return true|\WP_Error
	 */
	private static function is_free() {
		$job = self::get();

		if ( $job && in_array( $job['status'], array( 'running', 'failed' ), true ) ) {
			return self::busy();
		}

		return true;
	}

	/**
	 * @return \WP_Error
	 */
	private static function busy() {
		return new \WP_Error( 'busy', __( 'Another import or launch has not ended yet. Continue it or stop it first.', 'mantrabrain-starter-sites' ), array( 'status' => 409 ) );
	}

	/**
	 * @param array $job
	 */
	private static function save( $job ) {
		$job['updated'] = time();
		update_option( self::OPTION, $job, false );

		if ( 'running' === $job['status'] && Settings::get( 'background' ) && ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::CRON );
		}
	}

	/**
	 * Go on after a failure.
	 *
	 * @return true|\WP_Error
	 */
	public static function resume() {
		$job = self::get();

		if ( ! $job || 'failed' !== $job['status'] ) {
			return new \WP_Error( 'no_job', __( 'There is nothing to continue.', 'mantrabrain-starter-sites' ), array( 'status' => 409 ) );
		}

		Content::spare( $job['record'], $job['updated'] );

		$job['status'] = 'running';
		$job['tries']  = 0;
		$job['error']  = '';
		self::save( $job );
		History::update( $job['record'], array( 'status' => 'running' ) );

		return true;
	}

	/**
	 * Stop an import. What it made so far can be undone from the history.
	 *
	 * @return true|\WP_Error
	 */
	public static function cancel() {
		$job = self::get();

		if ( ! $job || ! in_array( $job['status'], array( 'running', 'failed' ), true ) ) {
			return new \WP_Error( 'no_job', __( 'There is nothing to stop.', 'mantrabrain-starter-sites' ), array( 'status' => 409 ) );
		}

		// The request that is at work now comes to the end of its file or page. It ends the job itself, if it is slower.
		update_option( self::STOP, $job['id'], false );

		for ( $i = 0; $i < 20 && ! self::lock(); $i++ ) {
			usleep( 500000 );
		}

		if ( self::$is_mine ) {
			$job = self::get();

			if ( $job && in_array( $job['status'], array( 'running', 'failed' ), true ) ) {
				self::end( $job );
			}

			self::unlock();
		}

		return true;
	}

	/**
	 * Somebody has stopped the job.
	 *
	 * @param array $job
	 */
	private static function end( $job ) {
		self::remove_dir( $job['dir'] );
		$made      = Content::ids( '1=1', 1, $job['record'] ) || Extras::get( $job['record'] );
		$is_failed = 'failed' === $job['status'];

		if ( $is_failed ) {
			Content::spare( $job['record'], $job['updated'] );
		}

		$job['status'] = 'cancelled';
		$job['dir']    = '';
		$job['state']  = array();
		self::save( $job );
		History::update(
			$job['record'],
			array(
				'status' => 'cancelled',
				'ended'  => time(),
				'undo'   => $made || 'download' !== $job['step'],
				'log'    => self::log( $job ),
			)
		);
		Content::seal( $job['record'] );
		Backup::seal( $job['record'], $is_failed );
		delete_option( self::STOP );
		wp_clear_scheduled_hook( self::CRON );
	}

	/**
	 * Goes on with a job that no screen is looking after.
	 */
	public static function cron() {
		$job = self::get();

		if ( ! $job || 'running' !== $job['status'] ) {
			return;
		}

		if ( time() - $job['updated'] > 40 ) {
			wp_set_current_user( $job['user'] );

			if ( ! \Mantrio\Core\Access::import() && ( empty( $job['args']['project'] ) || ! \Mantrio\Core\Access::build() ) ) {
				// Whoever began it is gone or may not do it any more. The screen lets others go on with it.
				return;
			}

			self::advance( 20 );
		}

		$job = self::get();

		if ( $job && 'running' === $job['status'] ) {
			wp_schedule_single_event( time() + 5, self::CRON );
		}
	}

	/**
	 * Only one request at a time. The lock of a request that died is free again after some minutes.
	 *
	 * @return bool
	 */
	private static function lock() {
		global $wpdb;

		if ( self::$is_mine ) {
			return true;
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$wpdb->query( $wpdb->prepare( "DELETE FROM $wpdb->options WHERE option_name = %s AND option_value < %d", self::LOCK, time() - 3 * MINUTE_IN_SECONDS ) );

		self::$is_mine = (bool) $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO $wpdb->options (option_name, option_value, autoload) VALUES (%s, %s, 'off')", self::LOCK, time() ) );
		// phpcs:enable

		if ( self::$is_mine ) {
			static $is_watched = false;

			// Out of memory or out of time: nobody should have to wait for the lock.
			if ( ! $is_watched ) {
				$is_watched = true;
				register_shutdown_function( array( __CLASS__, 'unlock' ) );
			}
		}

		return self::$is_mine;
	}

	/**
	 * A long piece of work goes on, so the lock is still needed.
	 */
	public static function still_here() {
		global $wpdb;

		if ( self::$is_mine ) {
			$wpdb->update( $wpdb->options, array( 'option_value' => time() ), array( 'option_name' => self::LOCK ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
	}

	/**
	 * Let the next request in.
	 */
	public static function unlock() {
		global $wpdb;

		if ( self::$is_mine ) {
			self::$is_mine = false;
			$wpdb->delete( $wpdb->options, array( 'option_name' => self::LOCK ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
	}

	/**
	 * Whether somebody wants to stop the job that is at work in this request.
	 *
	 * @param array $job
	 * @return bool
	 */
	private static function is_stopped( $job ) {
		global $wpdb;

		return $job['id'] === $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM $wpdb->options WHERE option_name = %s", self::STOP ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Work on the job for some seconds.
	 *
	 * @param int $seconds
	 */
	public static function advance( $seconds = 0 ) {
		if ( ! self::lock() ) {
			// Another request is at it; come back a little later.
			usleep( 700000 );
			return;
		}

		$job = self::get();

		if ( ! $job || 'running' !== $job['status'] ) {
			self::unlock();
			return;
		}

		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, Squiz.PHP.DiscouragedFunctions
		}
		wp_raise_memory_limit( 'admin' );
		require_once ABSPATH . 'wp-admin/includes/admin.php';

		$until = microtime( true ) + ( $seconds ? $seconds : (int) Settings::get( 'batch_seconds' ) );

		if ( 'import' === $job['type'] ) {
			Content::track( $job['record'] );
		}

		do {
			if ( self::is_stopped( $job ) ) {
				self::end( $job );
				break;
			}

			$step = $job['step'];

			if ( $job['tries'] >= 3 ) {
				/* translators: %s: name of a step */
				self::fail( $job, sprintf( __( 'The server stopped three times at this step: %s. Your host may have to allow more memory or time for PHP.', 'mantrabrain-starter-sites' ), self::steps()[ $step ] ) );
				break;
			}

			$job['tries']++;
			self::save( $job );

			try {
				$done = call_user_func_array( array( __CLASS__, 'step_' . $step ), array( &$job, $until ) );
			} catch ( \Throwable $error ) {
				$done = new \WP_Error( 'crash', $error->getMessage() );

				if ( Settings::get( 'debug_log' ) ) {
					error_log( 'Mantrio: ' . $error ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
				}
			}

			$job['tries'] = 0;

			if ( is_wp_error( $done ) ) {
				self::fail( $job, $done->get_error_message() );
				break;
			}

			if ( $done ) {
				$next = array_search( $step, $job['steps'], true ) + 1;

				if ( isset( $job['steps'][ $next ] ) ) {
					$job['step']  = $job['steps'][ $next ];
					$job['done']  = 0;
					$job['total'] = 0;
				} else {
					$job['status'] = 'done';
				}
			}

			self::save( $job );
			self::still_here();
		} while ( 'running' === $job['status'] && microtime( true ) < $until );

		Content::untrack();
		self::unlock();
	}

	/**
	 * @param array  $job
	 * @param string $message
	 */
	private static function fail( &$job, $message ) {
		$job['status'] = 'failed';
		$job['tries']  = 0;
		$job['error']  = $message;
		self::save( $job );
		Backup::note( $job['record'] );
		History::update(
			$job['record'],
			array(
				'status' => 'failed',
				'ended'  => time(),
				'log'    => self::log( $job ),
			)
		);
	}

	/**
	 * Lines for the history.
	 *
	 * @param array $job
	 * @return array[] kind, text.
	 */
	private static function log( $job ) {
		$log = array();

		foreach ( $job['notes'] as $note ) {
			$log[] = array( 'warning', $note );
		}

		if ( $job['error'] ) {
			$log[] = array( 'error', $job['error'] );
		}

		return array_slice( $log, -100 );
	}

	/*
	 * Files.
	 */

	/**
	 * Fetch and check the files of a starter site.
	 *
	 * @param string $url  An address, or a file of the active theme.
	 * @return string|\WP_Error
	 */
	private static function read( $url ) {
		if ( ! preg_match( '~^https?://~i', $url ) ) {
			$path = realpath( $url );
			$ok   = false;

			// Links in the path are followed first, so nothing outside of these folders can be read.
			foreach ( array( get_template_directory(), get_stylesheet_directory(), WP_PLUGIN_DIR ) as $dir ) {
				$dir = realpath( $dir );
				$ok  = $ok || ( $path && $dir && 0 === strpos( $path, $dir . DIRECTORY_SEPARATOR ) );
			}

			// phpcs:ignore WordPress.WP.AlternativeFunctions -- A local file.
			return $ok && is_readable( $path ) ? (string) file_get_contents( $path ) : new \WP_Error( 'not_found', __( 'A file of this site is missing.', 'mantrabrain-starter-sites' ) );
		}

		$response = wp_safe_remote_get(
			$url,
			array(
				'timeout'             => (int) Settings::get( 'import_timeout' ),
				'limit_response_size' => self::MOST,
			)
		);

		if ( is_wp_error( $response ) ) {
			/* translators: %s: error */
			return new \WP_Error( 'no_connection', sprintf( __( 'The demo server could not be reached: %s', 'mantrabrain-starter-sites' ), $response->get_error_message() ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );

		if ( 200 !== $code ) {
			/* translators: %d: HTTP status code */
			return new \WP_Error( 404 === $code ? 'not_found' : 'bad_response', sprintf( __( 'The demo server answered with error %d.', 'mantrabrain-starter-sites' ), $code ) );
		}

		$body = (string) wp_remote_retrieve_body( $response );

		return strlen( $body ) < self::MOST ? $body : new \WP_Error( 'too_large', __( 'A file of this site is too large to import.', 'mantrabrain-starter-sites' ) );
	}

	/**
	 * What is in a starter site, before it is imported.
	 *
	 * @param array $site
	 * @return array|\WP_Error pages, counts, missing.
	 */
	public static function inspect( $site ) {
		if ( 'kit' === $site['kind'] ) {
			return array(
				'pages'  => wp_list_pluck( $site['pages'], 'title' ),
				'counts' => array( 'pages' => count( $site['pages'] ) ),
			);
		}

		$key  = 'mantrio_in_' . md5( $site['content'] . '|' . ( empty( $site['ambikly'] ) ? '' : $site['ambikly'] ) );
		$info = get_transient( $key );

		if ( ! is_array( $info ) ) {
			$xml = self::read( $site['content'] );
			$all = is_wp_error( $xml ) ? $xml : Wxr::parse( $xml );

			if ( is_wp_error( $all ) ) {
				return $all;
			}

			$info = array(
				'pages'  => array(),
				'counts' => array(),
			);

			foreach ( $all['posts'] as $post ) {
				if ( in_array( $post['type'], Importer::SKIP, true ) ) {
					continue;
				}
				if ( 'page' === $post['type'] && 'publish' === $post['status'] ) {
					$info['pages'][] = $post['title'];
				}

				$part                    = Importer::part( $post['type'] );
				$info['counts'][ $part ] = isset( $info['counts'][ $part ] ) ? $info['counts'][ $part ] + 1 : 1;
			}

			// Products of Ambikly are in a file of their own. The import says so if that one cannot be read.
			$shop = empty( $site['ambikly'] ) ? '' : self::read( $site['ambikly'] );
			$shop = $shop && ! is_wp_error( $shop ) ? Ambikly::read( $shop ) : null;

			if ( is_array( $shop ) && $shop['items'] ) {
				$info['counts']['other'] = count( $shop['items'] ) + ( isset( $info['counts']['other'] ) ? $info['counts']['other'] : 0 );
			}

			set_transient( $key, $info, WEEK_IN_SECONDS );
		}

		return $info;
	}

	/**
	 * @param array  $job
	 * @param string $name
	 * @return array
	 */
	private static function file( $job, $name ) {
		$file = trailingslashit( $job['dir'] ) . $name . '.json';
		$data = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions

		return is_array( $data ) ? $data : array();
	}

	/**
	 * @param string $dir
	 */
	private static function remove_dir( $dir ) {
		if ( ! $dir || false === strpos( $dir, 'mantrio' ) || ! is_dir( $dir ) ) {
			return;
		}

		foreach ( (array) glob( trailingslashit( $dir ) . '*' ) as $file ) {
			wp_delete_file( $file );
		}

		@rmdir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
	}

	/*
	 * Steps. Each gives true when it is done, false to be called again, or an error.
	 */

	/**
	 * Everything is fetched and checked before anything on the site changes.
	 */
	private static function step_download( &$job, $until ) {
		$site    = $job['site'];
		$uploads = wp_upload_dir();
		$dir     = $uploads['basedir'] . '/mantrio/' . $job['id'] . strtolower( wp_generate_password( 12, false ) );

		if ( $uploads['error'] || ! wp_mkdir_p( $dir ) ) {
			return new \WP_Error( 'no_uploads', __( 'The uploads folder cannot be written to.', 'mantrabrain-starter-sites' ) );
		}

		self::remove_dir( $job['dir'] );
		$job['dir'] = $dir;

		$xml = self::read( $site['content'] );
		$all = is_wp_error( $xml ) ? $xml : Wxr::parse( $xml );

		if ( is_wp_error( $all ) ) {
			return $all;
		}

		$files = array( 'content' => Importer::sort( Older::courses( $all ) ) );

		if ( $job['parts']['design'] && $site['customizer'] ) {
			$design = self::read( $site['customizer'] );
			$design = is_wp_error( $design ) ? $design : Setup::read_customizer( $design );

			if ( ! is_wp_error( $design ) ) {
				$files['design'] = $design;
			} elseif ( 'not_found' === $design->get_error_code() ) {
				$job['notes'][] = __( 'This site has no file with design settings, so the design of your theme stays.', 'mantrabrain-starter-sites' );
			} else {
				return $design;
			}
		}

		if ( $job['parts']['widgets'] && $site['widgets'] ) {
			$widgets = self::read( $site['widgets'] );

			if ( is_wp_error( $widgets ) && 'not_found' !== $widgets->get_error_code() ) {
				return $widgets;
			}

			$widgets = is_wp_error( $widgets ) ? $widgets : json_decode( $widgets, true );

			if ( is_array( $widgets ) ) {
				$files['widgets'] = $widgets;
			} else {
				$job['notes'][] = __( 'This site has no readable widgets file, so no widgets were placed.', 'mantrabrain-starter-sites' );
			}
		}

		if ( $job['parts']['other'] && ! empty( $site['ambikly'] ) ) {
			$shop = self::read( $site['ambikly'] );
			$shop = is_wp_error( $shop ) ? $shop : Ambikly::read( $shop );

			if ( ! is_wp_error( $shop ) ) {
				$files['shop'] = $shop;
			} elseif ( 'not_found' === $shop->get_error_code() ) {
				$job['notes'][] = __( 'This site has no file with products, so none were added.', 'mantrabrain-starter-sites' );
			} else {
				return $shop;
			}
		}

		$files['index'] = array();

		foreach ( $files as $name => $data ) {
			$json = wp_json_encode( $data, JSON_INVALID_UTF8_SUBSTITUTE );

			if ( ! $json || false === file_put_contents( $dir . '/' . ( 'index' === $name ? 'index.html' : $name . '.json' ), 'index' === $name ? '' : $json ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
				return new \WP_Error( 'no_uploads', __( 'The uploads folder cannot be written to.', 'mantrabrain-starter-sites' ) );
			}
		}

		return true;
	}

	/**
	 * Keep a copy of the setup.
	 */
	private static function step_backup( &$job, $until ) {
		return Backup::make( $job['record'] ) ? true : new \WP_Error( 'no_backup', __( 'Your current setup could not be saved, so nothing was changed.', 'mantrabrain-starter-sites' ) );
	}

	/**
	 * Remove what earlier imports left, except what the owner has changed.
	 */
	private static function step_clean( &$job, $until ) {
		if ( ! $job['total'] ) {
			$job['total'] = max( 1, Content::count() );
		}

		$notes = isset( $job['state']['clean'] ) ? $job['state']['clean'] : array();
		$done  = true;

		foreach ( History::all() as $item ) {
			// Websites from the studio are the work of the owner, not demo content.
			if ( $item['id'] === $job['record'] || ! $item['undo'] || 'import' !== $item['type'] ) {
				continue;
			}

			if ( ! Content::remove( $until, $notes, $item['id'] ) ) {
				$done = false;
				break;
			}

			if ( ! Extras::remove( $until, $notes, $item['id'] ) ) {
				$done = false;
				break;
			}

			Backup::take_out( $item['id'], true );
			History::update( $item['id'], array( 'undo' => false, 'status' => 'replaced' ) );
		}

		$job['state']['clean'] = $notes;
		$job['done']           = array_sum( $notes );

		if ( $done ) {
			unset( $job['state']['clean'] );

			if ( ! empty( $notes['kept'] ) ) {
				/* translators: %d: number of posts and images */
				$job['notes'][] = sprintf( __( '%d items of the earlier demo stay, because you changed them or still use them.', 'mantrabrain-starter-sites' ), $notes['kept'] );
			}
		}

		return $done;
	}

	/**
	 * Products of Ambikly. They come before the pages, which may show them.
	 */
	private static function step_shop( &$job, $until ) {
		$data = self::file( $job, 'shop' );

		if ( ! $data || ! $data['items'] ) {
			return true;
		}

		if ( ! Ambikly::is_on() ) {
			$number = count( $data['items'] );
			/* translators: 1: number of items, 2: name of a plugin */
			$job['notes'][] = sprintf( _n( '%1$d item for %2$s was left out, because that plugin is not active.', '%1$d items for %2$s were left out, because that plugin is not active.', $number, 'mantrabrain-starter-sites' ), $number, 'Ambikly' );

			return true;
		}

		$state        = $job['state'];
		$job['total'] = count( $data['items'] );

		$done = Ambikly::run(
			$data,
			$state,
			$job['parts']['media'],
			$until,
			static function ( $now ) use ( &$job ) {
				$job['state'] = $now;
				$job['done']  = $now['at'];
				$job['tries'] = 0;
				self::save( $job );
				self::still_here();

				return ! self::is_stopped( $job );
			}
		);

		$job['state'] = $state;
		$job['done']  = $state['at'];

		if ( $done ) {
			// The next step has to know the new ids.
			$job['state'] = array(
				'shop'   => array( 'category' => $state['category'], 'product' => $state['product'] ),
				'counts' => $state['counts'],
				'notes'  => $state['notes'],
			);
		}

		return $done;
	}

	/**
	 * Terms, images, posts and menus.
	 */
	private static function step_content( &$job, $until ) {
		if ( ! isset( $job['state']['at'] ) ) {
			do_action( 'mantrabrain_ajax_before_demo_import' );
			do_action( 'mantrabrain_ajax_before_dummy_xml_import', $job['site']['config'], $job['site']['slug'] );
		}

		$data = self::file( $job, 'content' );

		if ( ! $data ) {
			return new \WP_Error( 'no_file', __( 'The downloaded files are gone. Undo this import and start again.', 'mantrabrain-starter-sites' ) );
		}

		$importer     = new Importer( $data, $job['state'], $job['parts'] );
		$job['total'] = $importer->total();

		$done = $importer->run(
			$until,
			static function ( $state ) use ( &$job ) {
				$job['state'] = $state;
				$job['done']  = $state['at'];
				$job['tries'] = 0;
				self::save( $job );
				self::still_here();

				return ! self::is_stopped( $job );
			}
		);

		$job['state']  = $importer->state();
		$job['done']   = $job['state']['at'];
		$job['counts'] = $job['state']['counts'] + $job['counts'];

		return $done;
	}

	/**
	 * Parents, images of categories, and the like.
	 */
	private static function step_connect( &$job, $until ) {
		$importer = new Importer( array( 'url' => '', 'terms' => array(), 'posts' => array() ), $job['state'], $job['parts'] );
		$importer->connect();

		$shop = self::file( $job, 'shop' );

		if ( ! empty( $shop['pages'] ) && $job['parts']['pages'] && Ambikly::is_on() ) {
			Backup::add_option( 'ambikly_settings_pages' );
			Ambikly::set_pages( $shop['pages'] );
		}

		$job['state'] = $importer->state();
		$job['notes'] = array_merge( $job['notes'], self::few( $job['state']['notes'] ) );

		if ( ! empty( $job['counts']['post'] ) ) {
			$sample = Older::set_sample_aside();

			if ( $sample ) {
				/* translators: %s: title of a post */
				$job['notes'][] = sprintf( __( 'The sample post "%s" of WordPress is a draft now, so that it does not stand between the posts of the demo.', 'mantrabrain-starter-sites' ), $sample );
			}
		}

		foreach ( $job['state']['skipped'] as $type => $number ) {
			$job['notes'][] = 'nav_menu_item' === $type
				/* translators: %d: number of menu entries */
				? sprintf( _n( '%d menu entry was left out, because its page was not imported.', '%d menu entries were left out, because their pages were not imported.', $number, 'mantrabrain-starter-sites' ), $number )
				/* translators: 1: number of items, 2: type of content, for example product */
				: sprintf( _n( '%1$d item of the type "%2$s" was left out, because no active plugin knows this type.', '%1$d items of the type "%2$s" were left out, because no active plugin knows this type.', $number, 'mantrabrain-starter-sites' ), $number, $type );
		}

		do_action( 'mantrabrain_ajax_dummy_xml_imported', $job['site']['config'], $job['site']['slug'] );

		return true;
	}

	/**
	 * Images that could not be fetched fill a page when a demo server is slow. Some of them are enough.
	 *
	 * @param string[] $notes
	 * @return string[]
	 */
	private static function few( $notes ) {
		/* translators: 1: name of an image, 2: error */
		$start  = strstr( __( 'Could not fetch the image "%1$s": %2$s', 'mantrabrain-starter-sites' ), '%1$s', true );
		$images = $start ? array_filter(
			$notes,
			static function ( $note ) use ( $start ) {
				return 0 === strpos( $note, $start );
			}
		) : array();

		if ( count( $images ) < 6 ) {
			return $notes;
		}

		$rest   = array_slice( $images, 3, null, true );
		$notes  = array_values( array_diff_key( $notes, $rest ) );
		/* translators: %d: number of images */
		$notes[] = sprintf( __( '%d more images could not be fetched. Undo this import and start it again later, or put photos of your own there.', 'mantrabrain-starter-sites' ), count( $rest ) );

		return $notes;
	}

	/**
	 * @param array $job
	 * @return Importer
	 */
	private static function importer( $job ) {
		$content = self::file( $job, 'content' );

		return new Importer( array( 'url' => isset( $content['url'] ) ? $content['url'] : '', 'terms' => array(), 'posts' => array() ), $job['state'], $job['parts'] );
	}

	/**
	 * Customizer and front page.
	 */
	private static function step_design( &$job, $until ) {
		$design = self::file( $job, 'design' );

		// Header, footer and fonts of a website from the studio would hide the design that is about to come.
		if ( $job['parts']['design'] && \Mantrio\Builder\Frame::uncover_theme() ) {
			$job['notes'][] = __( 'Posts and archives now have the header, the footer and the fonts of the theme, as in the demo. The website you made in the studio keeps its own on its pages. Undo brings everything back.', 'mantrabrain-starter-sites' );
		}

		if ( $job['parts']['design'] && $design ) {
			Setup::customizer( $design, $job['site'], self::importer( $job ), $job['parts'] );
		} elseif ( $job['parts']['menus'] ) {
			Setup::customizer( array( 'mods' => array() ), $job['site'], self::importer( $job ), $job['parts'] );
		}

		$content = self::file( $job, 'content' );
		Setup::reading( $job['site'], $job['parts'], isset( $content['about'] ) ? $content['about'] : '' );

		if ( ! empty( $job['parts']['language'] ) && ! empty( $job['site']['language'] ) ) {
			$job['notes'] = array_merge( $job['notes'], array_filter( array( Setup::language( $job['site']['language'] ) ) ) );
		}

		return true;
	}

	/**
	 * Widgets.
	 */
	private static function step_widgets( &$job, $until ) {
		$widgets = self::file( $job, 'widgets' );

		if ( $widgets ) {
			$job['counts']['widgets'] = Setup::widgets( $widgets, $job['site'], self::importer( $job ) );
		}

		return true;
	}

	/**
	 * Photos of a kit or of an AI site.
	 */
	private static function step_photos( &$job, $until ) {
		$photos       = Composer::photos( $job['site']['pages'] );
		$job['total'] = count( $photos );

		foreach ( $photos as $i => $photo ) {
			if ( $i < $job['done'] ) {
				continue;
			}

			$id = \Mantrio\Builder\Photos::attach( $photo );

			if ( is_wp_error( $id ) ) {
				/* translators: 1: name of a photo, 2: error */
				$job['notes'][] = sprintf( __( 'Could not add the photo "%1$s": %2$s', 'mantrabrain-starter-sites' ), $photo, $id->get_error_message() );
			} else {
				$job['counts']['attachment'] = isset( $job['counts']['attachment'] ) ? $job['counts']['attachment'] + 1 : 1;
			}

			$job['done'] = $i + 1;

			if ( microtime( true ) > $until ) {
				return $job['done'] >= $job['total'];
			}
		}

		return true;
	}

	/**
	 * Pages of a kit or of an AI site.
	 */
	private static function step_pages( &$job, $until ) {
		return Composer::make_pages( $job, $until );
	}

	/**
	 * Tidy up.
	 */
	private static function step_finish( &$job, $until ) {
		self::remove_dir( $job['dir'] );
		$job['dir']   = '';
		$job['state'] = array();

		if ( 'undo' === $job['type'] ) {
			Backup::take_out( $job['record'], true );

			if ( ! empty( $job['args']['theme'] ) && wp_get_theme( $job['args']['theme'] )->exists() ) {
				switch_theme( $job['args']['theme'] );
				/* translators: %s: name of a theme */
				$job['notes'][] = sprintf( __( 'Your site uses the theme %s again. The theme of the demo is still installed.', 'mantrabrain-starter-sites' ), wp_get_theme()->get( 'Name' ) );
			}

			History::update( $job['record'], array( 'status' => 'undone', 'undo' => false, 'ended' => time(), 'log' => self::log( $job ) ) );
			delete_option( 'rewrite_rules' );

			return true;
		}

		$site = $job['site'];

		if ( 'pack' === $site['kind'] ) {
			update_option( 'mantrabrain_starter_sites_activated_id', $site['slug'] );
			do_action( 'mantrabrain_ajax_demo_imported', $site['slug'], $site['config'] );

			if ( function_exists( 'wc_update_product_lookup_tables' ) && ! empty( $job['counts']['product'] ) ) {
				wc_update_product_lookup_tables();
			}
			if ( function_exists( 'wc_delete_product_transients' ) ) {
				wc_delete_product_transients();
			}
		}

		Content::seal( $job['record'] );
		Backup::seal( $job['record'] );

		$front = (int) get_option( 'page_on_front' );
		$pages = Content::ids( "p.post_type = 'page' AND p.post_status IN ('publish', 'draft')", 0, $job['record'] );

		// Photos that came along with products and texts count as well.
		$photos = count( Content::ids( "p.post_type = 'attachment'", 0, $job['record'] ) );

		if ( $photos ) {
			$job['counts']['attachment'] = $photos;
		}

		$is_front = 'page' === get_option( 'show_on_front' ) && in_array( $front, $pages, true );
		$link     = home_url( '/' );

		// A launch that does not take the front page shows its own home page, a draft as a preview.
		if ( ! $is_front && ! empty( $job['args']['project'] ) ) {
			$made = \Mantrio\Builder\Sites::get( $job['args']['project'] );

			foreach ( $made ? $made['pages'] : array() as $page ) {
				if ( $page['home'] && $page['post_id'] && get_post( $page['post_id'] ) ) {
					$is_front = (int) $page['post_id'] === $front && 'page' === get_option( 'show_on_front' );
					$link     = $is_front ? $link : ( 'publish' === get_post_status( $page['post_id'] ) ? get_permalink( $page['post_id'] ) : get_preview_post_link( $page['post_id'] ) );
				}
			}
		}

		$job['result'] = array(
			'url'       => $link,
			'front'     => $is_front ? $front : 0,
			'edit'      => $pages ? get_edit_post_link( in_array( $front, $pages, true ) ? $front : $pages[0], 'raw' ) : '',
			'customize' => current_user_can( 'customize' ) ? admin_url( wp_is_block_theme() ? 'site-editor.php' : 'customize.php' ) : '',
		);

		History::update(
			$job['record'],
			array(
				'status' => 'done',
				'ended'  => time(),
				'counts' => $job['counts'],
				'pages'  => $pages,
				'log'    => self::log( $job ),
			)
		);

		delete_option( 'rewrite_rules' );
		do_action( 'mantrio_imported', $site, $job['record'] );

		return true;
	}

	/**
	 * Undo: imported content.
	 */
	private static function step_remove( &$job, $until ) {
		if ( ! $job['state'] ) {
			if ( in_array( 'restore', $job['steps'], true ) ) {
				Backup::look( $job['record'] );
			}

			$pages               = Composer::outlook( $job['record'] );
			$later               = count( $pages['later'] );
			$entries             = "LEFT( p.post_type, 8 ) = 'mantrio_'";
			$before              = count( Content::ids( $entries, 0, $job['record'] ) );
			list( $kept, $back ) = Composer::undo( $job['record'] );

			// A list takes its entries along.
			$job['state']['removed'] = $before - count( Content::ids( $entries, 0, $job['record'] ) );

			if ( $back ) {
				$job['state']['back'] = $back;
			}

			if ( $later || $kept ) {
				$job['state']['stay'] = $later + $kept;
			}

			if ( $later ) {
				/* translators: %d: number of pages */
				$job['notes'][] = sprintf( _n( '%d page stays, because a later launch has changed it.', '%d pages stay, because a later launch has changed them.', $later, 'mantrabrain-starter-sites' ), $later );
			}

			if ( $kept ) {
				/* translators: %d: number of pages */
				$job['notes'][] = sprintf( _n( '%d page stays as it is, because somebody changed it after the launch.', '%d pages stay as they are, because somebody changed them after the launch.', $kept, 'mantrabrain-starter-sites' ), $kept );
			}
		}

		$notes = $job['state'];
		$done  = Content::remove( $until, $notes, $job['record'] ) && Extras::remove( $until, $notes, $job['record'] );

		$job['state']  = $notes;
		$job['counts'] = $notes;
		$job['done']   = array_sum( array_diff_key( $notes, array( 'stay' => 1 ) ) );

		if ( $done && $notes['kept'] ) {
			/* translators: %d: number of posts and images */
			$job['notes'][] = sprintf( _n( '%d item stays, because you changed it or still use it.', '%d items stay, because you changed them or still use them.', $notes['kept'], 'mantrabrain-starter-sites' ), $notes['kept'] );
		}
		if ( $done && ! empty( $notes['off'] ) ) {
			/* translators: %d: number of products */
			$job['notes'][] = sprintf( __( '%d products or attributes stay, because the shop plugin is switched off. Switch it on to delete them there.', 'mantrabrain-starter-sites' ), $notes['off'] );
		}

		return $done;
	}

	/**
	 * Undo: setup.
	 */
	private static function step_restore( &$job, $until ) {
		$said = Backup::restore();

		if ( is_wp_error( $said ) ) {
			return $said;
		}

		if ( $said ) {
			/* translators: %s: list, for example "2 widgets, the tagline" */
			$job['notes'][] = sprintf( __( 'You have changed these since then, so they stay as they are: %s.', 'mantrabrain-starter-sites' ), implode( ', ', $said ) );
		}

		return true;
	}
}
