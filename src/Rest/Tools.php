<?php
/**
 * Requests of the tools in the studio: kept sections, earlier versions, own fonts, free photos.
 *
 * @package Mantrio
 */

namespace Mantrio\Rest;

use Mantrio\Builder\Photos;
use Mantrio\Builder\PhotoSearch;
use Mantrio\Builder\Saved;
use Mantrio\Builder\Sites;
use Mantrio\Builder\Versions;
use Mantrio\Core\Access;
use Mantrio\Design\FontFiles;
use Mantrio\Design\Styles;

defined( 'ABSPATH' ) || exit;

/**
 * Tools class.
 */
final class Tools {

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
		$site  = '/sites/(?P<id>[a-z0-9]{6,20})/versions';
		$one   = '/(?P<item>[a-z0-9-]{4,80})';
		$build = array( Access::class, 'build' );
		$fonts = static function () {
			return Access::build() && current_user_can( 'upload_files' ) && current_user_can( 'edit_theme_options' );
		};
		$photo = static function () {
			return Access::build() && current_user_can( 'upload_files' );
		};

		foreach ( array(
			array( 'GET', '/saved', 'saved', $build ),
			array( 'POST', '/saved', 'saved_add', $build ),
			array( 'PUT', '/saved' . $one, 'saved_rename', $build ),
			array( 'DELETE', '/saved' . $one, 'saved_remove', $build ),
			array( 'GET', $site, 'versions', $build ),
			array( 'POST', $site, 'version_add', $build ),
			array( 'GET', $site . $one, 'version', $build ),
			array( 'PUT', $site . $one, 'version_rename', $build ),
			array( 'DELETE', $site . $one, 'version_remove', $build ),
			array( 'POST', '/fonts', 'font_add', $fonts ),
			array( 'DELETE', '/fonts' . $one, 'font_remove', $fonts ),
			array( 'GET', '/photos', 'photo_search', $photo ),
			array( 'POST', '/photos', 'photo_take', $photo ),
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
	 * @param mixed $value
	 * @return string
	 */
	private static function word( $value ) {
		return is_scalar( $value ) ? (string) $value : '';
	}

	/*
	 * Kept sections.
	 */

	public static function saved() {
		return rest_ensure_response( array( 'saved' => Saved::all(), 'most' => Saved::MOST ) );
	}

	public static function saved_add( $request ) {
		$input = (array) $request->get_json_params();
		$done  = Saved::add( isset( $input['sections'] ) ? (array) $input['sections'] : array() );

		if ( ! $done['added'] ) {
			return new \WP_Error(
				'none',
				$done['unknown'] ? __( 'No section in this file fits this site. Maybe they need a plugin that is not active here.', 'mantrabrain-starter-sites' ) : ( count( Saved::all() ) >= Saved::MOST ? __( 'There is no more room. Remove a kept section first.', 'mantrabrain-starter-sites' ) : __( 'There is no section in this file.', 'mantrabrain-starter-sites' ) ),
				array( 'status' => 400 )
			);
		}

		return rest_ensure_response( $done + array( 'saved' => Saved::all() ) );
	}

	public static function saved_rename( $request ) {
		Saved::rename( $request['item'], self::word( $request['name'] ) );

		return self::saved();
	}

	public static function saved_remove( $request ) {
		Saved::remove( $request['item'] );

		return self::saved();
	}

	/*
	 * Earlier versions.
	 */

	public static function versions( $request ) {
		return rest_ensure_response( array( 'versions' => Versions::all( $request['id'] ) ) );
	}

	public static function version( $request ) {
		$doc = Versions::get( $request['id'], $request['item'] );

		if ( ! $doc ) {
			return new \WP_Error( 'no_version', __( 'This version is not here any more.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
		}

		$doc['facts'] = (object) $doc['facts'];

		return rest_ensure_response( array( 'site' => $doc ) );
	}

	/**
	 * Keep the website as it is saved now, with a name.
	 */
	public static function version_add( $request ) {
		$site = Sites::get( $request['id'] );

		if ( ! $site ) {
			return new \WP_Error( 'no_site', __( 'This website is not here any more.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
		}

		$name = sanitize_text_field( self::word( $request['name'] ) );
		Versions::add( $site, $name ? 'named' : 'auto', $name );

		return self::versions( $request );
	}

	public static function version_rename( $request ) {
		Versions::rename( $request['id'], $request['item'], self::word( $request['name'] ) );

		return self::versions( $request );
	}

	public static function version_remove( $request ) {
		Versions::remove( $request['id'], $request['item'] );

		return self::versions( $request );
	}

	/*
	 * Own fonts.
	 */

	/**
	 * @return array[]
	 */
	private static function font_list() {
		$fonts = array();

		foreach ( Styles::fonts() as $id => $font ) {
			$fonts[] = array( 'id' => $id, 'title' => $font[0], 'stack' => $font[2], 'file' => $font[1] ? Styles::font_url( $font[1] ) : '', 'own' => isset( $font[3] ), 'files' => isset( $font[3] ) ? $font[3] : array() );
		}

		return $fonts;
	}

	public static function font_add( $request ) {
		$files = $request->get_file_params();
		$id    = FontFiles::add( isset( $files['file'] ) ? $files['file'] : null, self::word( $request['name'] ), self::word( $request['weight'] ) );

		return is_wp_error( $id ) ? $id : rest_ensure_response( array( 'id' => $id, 'fonts' => self::font_list() ) );
	}

	public static function font_remove( $request ) {
		FontFiles::remove( $request['item'] );

		return rest_ensure_response( array( 'fonts' => self::font_list() ) );
	}

	/*
	 * Free photos of the web.
	 */

	public static function photo_search( $request ) {
		return rest_ensure_response( PhotoSearch::search( self::word( $request['words'] ), (int) self::word( $request['page'] ) ) );
	}

	/**
	 * Copy one into the media library.
	 */
	public static function photo_take( $request ) {
		$id = PhotoSearch::take( self::word( $request['photo'] ) );

		return is_wp_error( $id ) ? $id : rest_ensure_response( Photos::get( $id ) );
	}
}
