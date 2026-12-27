<?php
/**
 * Reads the starter sites from the MantraBrain demo server.
 *
 * @package Blocklify
 */

namespace Blocklify\Import;

use Blocklify\Core\Settings;
use Blocklify\Themes\Registry;

defined( 'ABSPATH' ) || exit;

/**
 * Remote class.
 */
final class Remote {

	/**
	 * Whether the demo server gave no answer at all in this request.
	 *
	 * @var bool
	 */
	private static $is_down = false;

	/**
	 * Where the starter sites are kept.
	 *
	 * @return string With a slash at the end.
	 */
	public static function uri() {
		// phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- Data of the starter sites, no script or style. See the readme.
		return trailingslashit( apply_filters( 'mantrabrain_starter_sites_api_uri', 'https://raw.githubusercontent.com/mantrabrain/mantrabrain-demo-pack/master/' ) );
	}

	/**
	 * Read a JSON file.
	 *
	 * @param string $url
	 * @return array|\WP_Error
	 */
	private static function json( $url ) {
		$response = wp_safe_remote_get( $url, array( 'timeout' => 10 ) );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );

		if ( 200 !== $code ) {
			/* translators: %d: HTTP status code */
			return new \WP_Error( 404 === $code ? 'not_found' : 'bad_response', sprintf( __( 'The demo server answered with error %d.', 'mantrabrain-starter-sites' ), $code ) );
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		return is_array( $data ) ? $data : new \WP_Error( 'bad_json', __( 'The demo server sent something that could not be read.', 'mantrabrain-starter-sites' ) );
	}

	/**
	 * The list of a theme. Kept for a while; when the demo server cannot be reached, the last list is used.
	 *
	 * @param string $folder
	 * @param bool   $refresh
	 * @return array
	 */
	private static function catalogue( $folder, $refresh ) {
		$key   = 'blocklify_ai_sites_' . $folder;
		$saved = get_option( $key );
		$saved = is_array( $saved ) && isset( $saved['data'], $saved['time'], $saved['uri'] ) && self::uri() === $saved['uri'] ? $saved : null;
		$error = get_transient( 'blocklify_ai_sites_error' );

		if ( ! $refresh && $saved && time() - $saved['time'] < Settings::get( 'cache_hours' ) * HOUR_IN_SECONDS ) {
			return $saved['data'];
		}

		// After a failure, wait some minutes before the next try. The other lists are on the same server.
		if ( $error && ( ! $refresh || self::$is_down ) ) {
			return $saved ? $saved['data'] : array();
		}

		// Sites that need this version of the plugin are in a file of their own, so that older versions do not offer them.
		$base = self::uri() . $folder . '/' . $folder;
		$data = self::json( $base . '-v2.json' );

		if ( is_wp_error( $data ) && in_array( $data->get_error_code(), array( 'not_found', 'bad_json' ), true ) ) {
			$data = self::json( $base . '.json' );
		}

		if ( is_wp_error( $data ) ) {
			self::$is_down = 'http_request_failed' === $data->get_error_code();
			set_transient( 'blocklify_ai_sites_error', $data->get_error_message(), 5 * MINUTE_IN_SECONDS );

			return $saved ? $saved['data'] : array();
		}

		update_option(
			$key,
			array(
				'data' => $data,
				'time' => time(),
				'uri'  => self::uri(),
			),
			false
		);

		return $data;
	}

	/**
	 * Why the list could not be read the last time.
	 *
	 * @return string
	 */
	public static function last_error() {
		return (string) get_transient( 'blocklify_ai_sites_error' );
	}

	/**
	 * The starter sites of a theme.
	 *
	 * @param string $slug Theme.
	 * @param array  $theme What the registry knows about it.
	 * @param bool   $refresh
	 * @return array[]
	 */
	public static function sites( $slug, $theme, $refresh = false ) {
		$list  = self::catalogue( $theme['folder'], $refresh );
		$sites = array();

		foreach ( isset( $list['demos'] ) && is_array( $list['demos'] ) ? $list['demos'] : array() as $name => $demo ) {
			$name = sanitize_key( $name );

			if ( '' === $name || ! is_array( $demo ) ) {
				continue;
			}

			$exact = isset( $theme['exact'][ $name ] ) ? $theme['exact'][ $name ] : array();
			$exact = array_merge( $exact, isset( $demo['exact'] ) && is_array( $demo['exact'] ) ? $demo['exact'] : array() );

			$demo['exact'] = $exact;

			$uri  = self::uri() . $theme['folder'] . '/' . $name . '/';

			$plugins = isset( $demo['plugins_list'] ) && is_array( $demo['plugins_list'] ) ? $demo['plugins_list'] : array();
			$plugins = array_merge( isset( $theme['needs'][ $name ] ) ? $theme['needs'][ $name ] : array(), $plugins );
			$home    = isset( $list['homepage'] ) ? $list['homepage'] : ( isset( $theme['homepage'] ) ? $theme['homepage'] : '' );

			$sites[] = Registry::normalise(
				$name,
				array(
					'title'       => isset( $demo['title'] ) ? $demo['title'] : $name,
					'description' => isset( $demo['description'] ) ? $demo['description'] : '',
					'theme'       => isset( $exact['theme'] ) && isset( Registry::themes()[ $exact['theme'] ] ) ? $exact['theme'] : $slug,
					'language'    => isset( $exact['language'] ) && is_string( $exact['language'] ) && preg_match( '/^[a-z]{2,3}(_[A-Za-z0-9_]+)?$/', $exact['language'] ) ? $exact['language'] : '',
					'type'        => isset( $demo['type'] ) ? sanitize_key( $demo['type'] ) : ( isset( $theme['type'] ) ? $theme['type'] : 'business' ),
					'categories'  => array_values( array_diff( isset( $demo['category'] ) ? (array) $demo['category'] : array(), array( 'all' ) ) ),
					'builder'     => isset( $demo['pagebuilder'] ) ? (array) $demo['pagebuilder'] : array( 'default' ),
					'screenshot'  => $uri . ( isset( $demo['screenshot'] ) && is_string( $demo['screenshot'] ) ? $demo['screenshot'] : 'screenshot.png' ),
					'preview_url' => isset( $demo['preview'] ) && is_string( $demo['preview'] ) ? set_url_scheme( $demo['preview'], 'https' ) : '',
					'buy_url'     => $home,
					'pro'         => ! empty( $demo['isPro'] ),
					'plugins'     => (array) apply_filters( 'mantrabrain_starter_sites_demo_plugins', $plugins, $name ),
					'content'     => $uri . 'data/content.xml',
					'widgets'     => $uri . 'data/widgets.wie',
					'customizer'  => $uri . 'data/customizer.dat',
					'ambikly'     => isset( $plugins['ambikly'] ) ? $uri . 'data/ambikly.json' : '',
					'notice'      => isset( $demo['import_notice'] ) ? $demo['import_notice'] : '',
					'config'      => $demo,
				)
			);
		}

		return $sites;
	}
}
