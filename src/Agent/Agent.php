<?php
/**
 * Lets an AI app of the owner, such as Claude, ChatGPT or Cursor, work in the studio: plan pages, write them, change them.
 *
 * It is off until an administrator switches it on. An app works only on the websites in the studio, never on what visitors
 * see: there is no tool that launches, deletes a website, runs code or touches users and plugins. Each change is written
 * down and can be taken back. The app talks to this site directly, without a server of ours between them.
 *
 * @package Mantrio
 */

namespace Mantrio\Agent;

use Mantrio\Core\Access;
use Mantrio\Core\Settings;
use Mantrio\Builder\Sites;
use Mantrio\Rest\Api;

defined( 'ABSPATH' ) || exit;

/**
 * Agent class.
 */
final class Agent {

	const OPTION = 'mantrio_agent';

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'rest_api_init', array( __CLASS__, 'register' ) );
		add_action( 'deleted_user', array( Keys::class, 'forget_user' ) );

		if ( self::is_on() ) {
			Server::hooks();
			App::hooks();
			OAuth::hooks();
			Abilities::hooks();
		}
	}

	/**
	 * @return bool
	 */
	public static function is_on() {
		$data = get_option( self::OPTION );

		return is_array( $data ) && ! empty( $data['on'] );
	}

	/**
	 * Address an app is given.
	 *
	 * @return string
	 */
	public static function url() {
		return rest_url( Api::SPACE . '/mcp' );
	}

	/**
	 * Routes of the screens. Those for the apps are in Server and OAuth, and only there while this is on.
	 */
	public static function register() {
		$may = static function ( $right ) {
			return static function () use ( $right ) {
				return call_user_func( array( Access::class, $right ) )
					? true
					: new \WP_Error( 'rest_forbidden', __( 'Your account may not do this. Ask an administrator of the site.', 'mantrabrain-starter-sites' ), array( 'status' => rest_authorization_required_code() ) );
			};
		};

		register_rest_route( Api::SPACE, '/agent', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'for_screen' ), 'permission_callback' => $may( 'manage' ) ) );
		register_rest_route( Api::SPACE, '/agent', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'act' ), 'permission_callback' => $may( 'manage' ) ) );
		register_rest_route( Api::SPACE, '/agent/look', array( 'methods' => 'GET', 'callback' => array( Look::class, 'order' ), 'permission_callback' => $may( 'build' ) ) );
		register_rest_route( Api::SPACE, '/agent/look/(?P<id>[a-z0-9]{20})', array( 'methods' => 'POST', 'callback' => array( Look::class, 'take' ), 'permission_callback' => $may( 'build' ) ) );
		register_rest_route( Api::SPACE, '/agent/pulse/(?P<id>[a-z0-9]{6,20})', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'pulse' ), 'permission_callback' => $may( 'build' ) ) );
	}

	/**
	 * Everything the screen shows.
	 *
	 * @return array
	 */
	public static function for_screen() {
		$log = array();

		foreach ( Sites::all() as $id => $site ) {
			foreach ( Journal::all( $id ) as $row ) {
				$log[] = $row + array( 'site' => $id, 'title' => $site['title'] );
			}
		}

		foreach ( Journal::all( Journal::DIARY ) as $row ) {
			$log[] = $row + array( 'site' => '', 'title' => '' );
		}

		usort(
			$log,
			static function ( $a, $b ) {
				return $b['time'] <=> $a['time'];
			}
		);

		return array(
			'on'    => self::is_on(),
			'url'   => self::url(),
			'keys'  => Keys::for_screen(),
			'rules' => Rules::for_screen(),
			'asks'  => Asks::for_screen(),
			'log'   => array_slice( $log, 0, 60 ),
			'https' => 'https' === wp_parse_url( self::url(), PHP_URL_SCHEME ),
			'plain' => ! get_option( 'permalink_structure' ),
			'tools' => count( Tools::all() ),
		);
	}

	/**
	 * What an administrator does on the screen.
	 *
	 * @param \WP_REST_Request $request do: on, off, key, remove, reads, lock, notes, undo, yes, no or test.
	 * @return array|\WP_Error
	 */
	public static function act( $request ) {
		$more = array();

		switch ( (string) $request['do'] ) {
			case 'on':
			case 'off':
				if ( ! Settings::put( self::OPTION, array( 'on' => 'on' === $request['do'] ), true ) ) {
					return Settings::not_stored();
				}
				break;

			case 'key':
				$made = Keys::make( is_string( $request['name'] ) ? $request['name'] : '', ! empty( $request['reads'] ) );
				if ( is_wp_error( $made ) ) {
					return $made;
				}
				$more['key'] = $made;
				break;

			case 'remove':
				Keys::remove( sanitize_key( (string) $request['id'] ) );
				break;

			case 'reads':
				$done = Keys::set_reader( sanitize_key( (string) $request['id'] ), ! empty( $request['reads'] ) );
				if ( is_wp_error( $done ) ) {
					return $done;
				}
				break;

			case 'lock':
				$done = Rules::set_locked( sanitize_key( (string) $request['site'] ), $request['pages'] );
				if ( is_wp_error( $done ) ) {
					return $done;
				}
				break;

			case 'notes':
				$done = Rules::set_notes( sanitize_key( (string) $request['site'] ), $request['text'] );
				if ( is_wp_error( $done ) ) {
					return $done;
				}
				break;

			case 'undo':
				$id   = sanitize_key( (string) $request['id'] );
				$site = sanitize_key( (string) $request['site'] );
				// What belongs to no website is a change of the shop.
				$done = '' === $site ? Journal::undo_shop( $id ) : Journal::undo( $site, $id );
				if ( is_wp_error( $done ) ) {
					return $done;
				}
				$more['kept'] = $done['kept'];
				$more['left'] = isset( $done['left'] ) ? $done['left'] : 0;
				break;

			case 'yes':
			case 'no':
				$more['decided'] = Asks::decide( $request['ids'], 'yes' === $request['do'] );
				break;

			case 'test':
				$more['test'] = Check::connection();
				break;

			default:
				return new \WP_Error( 'unknown', __( 'Something went wrong. Try again.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		}

		return $more + self::for_screen();
	}

	/**
	 * A studio that is open asks now and then whether an app has changed the website.
	 *
	 * @param \WP_REST_Request $request
	 * @return array|\WP_Error
	 */
	public static function pulse( $request ) {
		$site = Sites::get( $request['id'] );
		$last = $site ? current( Journal::all( $site['id'] ) ) : null;

		return $site
			? array( 'on' => self::is_on(), 'rev' => (int) $site['rev'], 'last' => $last ? array( 'rev' => $last['rev'], 'text' => $last['text'], 'by' => $last['by'] ) : null )
			: new \WP_Error( 'no_site', __( 'This website is not here any more.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
	}
}
