<?php
/**
 * Requests for websites as files: save one, open one.
 *
 * @package Mantrio
 */

namespace Mantrio\Rest;

use Mantrio\Builder\Sites;
use Mantrio\Carry\Open;
use Mantrio\Carry\Save;
use Mantrio\Core\Access;

defined( 'ABSPATH' ) || exit;

/**
 * Files class.
 */
final class Files {

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'rest_api_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Path => method, function, who.
	 */
	public static function register() {
		$site  = '/sites/(?P<id>[a-z0-9]{6,20})/file';
		$file  = '/file/(?P<key>[a-f0-9]{32})';
		$build = array( Access::class, 'build' );
		// What is opened brings photos into the media library.
		$open = static function () {
			return Access::build() && current_user_can( 'upload_files' );
		};

		foreach ( array(
			array( 'GET', $site, 'outlook', $build ),
			array( 'POST', $site, 'save', $build ),
			array( 'POST', '/file', 'take', $open ),
			array( 'POST', $file, 'step', $open ),
			array( 'DELETE', $file, 'cancel', $open ),
		) as $route ) {
			register_rest_route(
				Api::SPACE,
				$route[1],
				array(
					'methods'             => $route[0],
					'callback'            => array( __CLASS__, $route[2] ),
					'permission_callback' => static function () use ( $route ) {
						return call_user_func( $route[3] )
							? true
							: new \WP_Error( 'rest_forbidden', __( 'Your account may not do this. Ask an administrator of the site.', 'mantrabrain-starter-sites' ), array( 'status' => rest_authorization_required_code() ) );
					},
				)
			);
		}
	}

	/**
	 * @param \WP_REST_Request $request
	 * @return array|\WP_Error
	 */
	private static function site( $request ) {
		$site = Sites::get( $request['id'] );

		return $site ? $site : new \WP_Error( 'no_site', __( 'This website is not here any more.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
	}

	/**
	 * What would be in the file.
	 */
	public static function outlook( $request ) {
		$site = self::site( $request );

		return is_wp_error( $site ) ? $site : rest_ensure_response( Save::outlook( $site ) );
	}

	public static function save( $request ) {
		$site = self::site( $request );

		return is_wp_error( $site ) ? $site : rest_ensure_response( Save::make( $site, (bool) $request['fonts'] ) );
	}

	/**
	 * One piece of a file.
	 */
	public static function take( $request ) {
		$files = $request->get_file_params();
		$file  = isset( $files['file'] ) && is_array( $files['file'] ) ? $files['file'] : array();

		if ( ! empty( $file['error'] ) || empty( $file['tmp_name'] ) || ! is_string( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			return new \WP_Error( 'no_file', __( 'The file did not arrive. Maybe it is larger than your server allows.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		}

		return rest_ensure_response( Open::take( is_string( $request['key'] ) ? $request['key'] : '', $file['tmp_name'], absint( $request['from'] ), absint( $request['size'] ) ) );
	}

	public static function step( $request ) {
		return rest_ensure_response( Open::step( $request['key'], (bool) $request['css'] ) );
	}

	public static function cancel( $request ) {
		$done = Open::cancel( $request['key'] );

		return is_wp_error( $done ) ? $done : rest_ensure_response( array( 'gone' => true ) );
	}
}
