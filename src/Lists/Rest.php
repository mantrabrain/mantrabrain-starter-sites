<?php
/**
 * What the studio asks and says about lists.
 *
 * @package Blocklify
 */

namespace Blocklify\Lists;

use Blocklify\Core\Text;
use Blocklify\Core\Access;
use Blocklify\Rest\Api;

defined( 'ABSPATH' ) || exit;

/**
 * Rest class.
 */
final class Rest {

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'rest_api_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Path => method, function, who (a method of Lists).
	 */
	public static function register() {
		$id     = '/lists/(?P<list>[a-z0-9]{1,14})';
		$entry  = $id . '/entries/(?P<id>\d+)';
		$routes = array(
			array( 'GET', '/lists', 'all', 'can_edit' ),
			array( 'POST', '/lists', 'make', 'can_change' ),
			array( 'PUT', $id, 'save', 'can_change' ),
			array( 'DELETE', $id, 'delete', 'can_change' ),
			array( 'POST', $id . '/samples', 'add_samples', 'can_change' ),
			array( 'DELETE', $id . '/samples', 'remove_samples', 'can_edit' ),
			array( 'GET', $id . '/code', 'code', 'can_change' ),
			array( 'GET', $id . '/entries', 'entries', 'can_edit' ),
			array( 'POST', $id . '/entries', 'write', 'can_edit' ),
			array( 'GET', $entry, 'read', 'can_edit' ),
			array( 'DELETE', $entry, 'trash', 'can_edit' ),
			array( 'POST', $entry . '/restore', 'restore', 'can_edit' ),
			array( 'POST', $id . '/import', 'import', 'can_edit' ),
			array( 'DELETE', $id . '/import/(?P<batch>[a-z0-9]{8,20})', 'undo_import', 'can_edit' ),
		);

		foreach ( $routes as $route ) {
			register_rest_route(
				Api::SPACE,
				$route[1],
				array(
					'methods'             => $route[0],
					'callback'            => static function ( $request ) use ( $route ) {
						$list = null;

						if ( isset( $request['list'] ) ) {
							$list = Lists::get( $request['list'] );

							if ( ! $list ) {
								return new \WP_Error( 'no_list', __( 'This list is not here any more.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
							}
						}

						$done = call_user_func( array( __CLASS__, $route[2] ), $request, $list );

						return is_wp_error( $done ) ? $done : rest_ensure_response( $done );
					},
					'permission_callback' => static function () use ( $route ) {
						return Access::build() && call_user_func( array( Lists::class, $route[3] ) )
							? true
							: new \WP_Error( 'rest_forbidden', __( 'Your account may not do this. Ask an administrator of the site.', 'mantrabrain-starter-sites' ), array( 'status' => rest_authorization_required_code() ) );
					},
				)
			);
		}
	}

	/**
	 * Everything the studio knows about lists.
	 *
	 * @return array
	 */
	public static function for_screen() {
		$lists = array();
		$kinds = array();
		$types = array();
		$money = array();

		foreach ( Lists::all() as $list ) {
			$lists[] = self::one( $list );
		}
		foreach ( Kinds::all() as $id => $kind ) {
			$list    = Lists::from_kind( $id );
			$kinds[] = array(
				'id'      => $id,
				'title'   => $kind['title'],
				'text'    => $kind['text'],
				'icon'    => $kind['icon'],
				'one'     => $kind['one'],
				'many'    => $kind['many'],
				'group'   => $kind['group'],
				'photo'   => $list['photo'],
				'fields'  => self::fields( $list ),
				'orders'  => (object) Block::orders( $list ),
				'samples' => count( $kind['samples'] ),
			);
		}
		foreach ( Values::types() as $type => $label ) {
			$types[] = array( 'id' => $type, 'label' => $label, 'card' => in_array( $type, Values::ON_CARD, true ), 'filter' => in_array( $type, Values::FILTERS, true ) );
		}
		foreach ( Values::currencies() as $code => $sign ) {
			$money[] = array( 'id' => $code, 'sign' => trim( $sign[0] ) );
		}

		return array(
			'can_change' => Lists::can_change(),
			'can_edit'   => Lists::can_edit(),
			'lists'      => $lists,
			'gone'       => (object) Lists::gone(),
			'kinds'      => $kinds,
			'types'      => $types,
			'currencies' => $money,
		);
	}

	/**
	 * Fields in their order; an object would lose it.
	 *
	 * @param array $list
	 * @return array[]
	 */
	private static function fields( $list ) {
		$fields = array();

		foreach ( $list['fields'] as $key => $field ) {
			$fields[] = array( 'key' => $key ) + $field;
		}

		return $fields;
	}

	/**
	 * @param array $list
	 * @return array
	 */
	private static function one( $list ) {
		$id    = $list['id'];
		$terms = get_terms( array( 'taxonomy' => Lists::taxonomy( $id ), 'hide_empty' => false, 'number' => 200 ) );
		$count = Entries::count_samples( $id );

		unset( $list['made_by'], $list['live_by'] );

		return array_merge(
			$list,
			array(
				'icon'    => Kinds::get( $list['kind'] )['icon'],
				'fields'  => self::fields( $list ),
				'orders'  => (object) Block::orders( $list ),
				'groups'  => array_map(
					static function ( $term ) {
						return array( 'id' => $term->term_id, 'name' => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ) );
					},
					is_array( $terms ) ? $terms : array()
				),
				'total'   => $count + Entries::count_own( $id ),
				'samples' => $count,
				'url'     => Lists::url( $list ),
				'table'   => admin_url( 'edit.php?post_type=' . Lists::type( $id ) ),
				'terms'   => admin_url( 'edit-tags.php?taxonomy=' . Lists::taxonomy( $id ) . '&post_type=' . Lists::type( $id ) ),
				'export'  => Entries::export_url( $id ),
			)
		);
	}

	/*
	 * Lists.
	 */

	public static function all() {
		return self::for_screen();
	}

	public static function make( $request ) {
		$text = static function ( $name ) use ( $request ) {
			return is_string( $request[ $name ] ) ? Text::line( $request[ $name ] ) : '';
		};
		$list = Lists::make( sanitize_key( $request['kind'] ), array( 'one' => $text( 'one' ), 'many' => $text( 'many' ) ) );

		return is_wp_error( $list ) ? $list : self::one( $list );
	}

	public static function save( $request, $list ) {
		$new = Lists::save( $list['id'], (array) $request->get_json_params() );

		return is_wp_error( $new ) ? $new : self::one( $new );
	}

	public static function delete( $request, $list ) {
		$left = Lists::delete( $list['id'], (bool) $request['entries'] );

		if ( ! $left ) {
			Lists::mark_gone( $list );
		}

		return array_merge( (array) self::for_screen(), array( 'left' => $left ) );
	}

	public static function add_samples( $request, $list ) {
		$left = Entries::add_samples( $list, 1 );

		return array( 'left' => $left, 'list' => self::one( $list ) );
	}

	public static function remove_samples( $request, $list ) {
		Entries::remove_samples( $list['id'] );

		return self::one( $list );
	}

	public static function code( $request, $list ) {
		return array( 'code' => Lists::code( $list ) );
	}

	/*
	 * Entries.
	 */

	public static function entries( $request, $list ) {
		$find = is_string( $request['find'] ) ? mb_substr( Text::line( $request['find'] ), 0, 100 ) : '';

		return Entries::rows( $list, $find, absint( $request['page'] ) );
	}

	public static function read( $request, $list ) {
		$form = current_user_can( 'edit_post', (int) $request['id'] ) ? Entries::form( (int) $request['id'], $list ) : null;

		return $form ? $form : new \WP_Error( 'no_entry', __( 'This entry is not here any more.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
	}

	public static function write( $request, $list ) {
		$input = (array) $request->get_json_params();
		$notes = Values::doubts( isset( $input['values'] ) ? $input['values'] : array(), $list['fields'] );

		if ( $notes ) {
			return new \WP_Error( 'unclear', __( 'Something does not fit its field yet. Nothing was saved.', 'mantrabrain-starter-sites' ), array( 'status' => 400, 'fields' => $notes ) );
		}

		$id = Entries::save( $list, $input );

		return is_wp_error( $id ) ? $id : array( 'row' => Entries::row( $id, $list ), 'list' => self::one( $list ) );
	}

	public static function trash( $request, $list ) {
		$id = (int) $request['id'];

		if ( Lists::type( $list['id'] ) !== get_post_type( $id ) || ! current_user_can( 'delete_post', $id ) ) {
			return new \WP_Error( 'no_access', __( 'You are not allowed to remove this entry.', 'mantrabrain-starter-sites' ), array( 'status' => 403 ) );
		}

		// Without a trash on this site the entry could not come back.
		$can_restore = defined( 'EMPTY_TRASH_DAYS' ) && EMPTY_TRASH_DAYS;
		wp_trash_post( $id );

		return array( 'can_restore' => $can_restore, 'list' => self::one( $list ) );
	}

	public static function restore( $request, $list ) {
		$id = (int) $request['id'];

		if ( Lists::type( $list['id'] ) !== get_post_type( $id ) || ! current_user_can( 'delete_post', $id ) ) {
			return new \WP_Error( 'no_access', __( 'You are not allowed to change this entry.', 'mantrabrain-starter-sites' ), array( 'status' => 403 ) );
		}

		$old = get_post_meta( $id, '_wp_trash_meta_status', true );
		wp_untrash_post( $id );

		// WordPress makes a draft of it.
		if ( 'publish' === $old && current_user_can( 'publish_post', $id ) ) {
			wp_publish_post( $id );
		}

		return self::one( $list );
	}

	public static function import( $request, $list ) {
		$batch = is_string( $request['batch'] ) && preg_match( '/^[a-z0-9]{8,20}$/', $request['batch'] ) ? $request['batch'] : '';

		if ( ! $batch || ! is_array( $request['rows'] ) ) {
			return new \WP_Error( 'no_rows', __( 'There is nothing in this file.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		}

		$done = Entries::import( $list, $request['rows'], $batch, (bool) $request['photos'] );

		return $done + array( 'list' => self::one( $list ) );
	}

	public static function undo_import( $request, $list ) {
		$left = Entries::undo_import( $list, $request['batch'] );

		return is_wp_error( $left ) ? $left : array( 'left' => $left, 'list' => self::one( $list ) );
	}
}
