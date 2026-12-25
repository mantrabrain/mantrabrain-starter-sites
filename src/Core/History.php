<?php
/**
 * Remembers every import and every generated site, with its log.
 *
 * @package Blocklify
 */

namespace Blocklify\Core;

defined( 'ABSPATH' ) || exit;

/**
 * History class.
 */
final class History {

	const OPTION = 'blocklify_ai_history';

	/**
	 * Newest first.
	 *
	 * @return array[]
	 */
	public static function all() {
		$list = get_option( self::OPTION );

		return is_array( $list ) ? $list : array();
	}

	/**
	 * @param string $id
	 * @return array|null
	 */
	public static function get( $id ) {
		foreach ( self::all() as $item ) {
			if ( $item['id'] === $id ) {
				return $item;
			}
		}

		return null;
	}

	/**
	 * Add an entry.
	 *
	 * @param array $item type (import, kit, ai), title, source, theme, status, undo, log.
	 * @return string Its id.
	 */
	public static function add( $item ) {
		$item = array_merge(
			array(
				'id'      => strtolower( wp_generate_password( 10, false ) ),
				'type'    => 'import',
				'title'   => '',
				'source'  => '',
				'theme'   => get_stylesheet(),
				'status'  => 'running',
				'user'    => get_current_user_id(),
				'started' => time(),
				'ended'   => 0,
				'counts'  => array(),
				'pages'   => array(),
				'undo'    => true,
				'log'     => array(),
			),
			$item
		);

		$list = self::all();
		array_unshift( $list, $item );
		self::write( $list );

		return $item['id'];
	}

	/**
	 * Change an entry.
	 *
	 * @param string $id
	 * @param array  $changes
	 */
	public static function update( $id, $changes ) {
		$list = self::all();

		foreach ( $list as $i => $item ) {
			if ( $item['id'] === $id ) {
				$list[ $i ] = array_merge( $item, $changes );
				self::write( $list );
				return;
			}
		}
	}

	/**
	 * Take entries out of the list. What they made stays on the site.
	 *
	 * @param string $id Empty for all that are not running.
	 */
	public static function remove( $id = '' ) {
		self::write(
			array_filter(
				self::all(),
				static function ( $item ) use ( $id ) {
					return $id ? $item['id'] !== $id : 'running' === $item['status'];
				}
			)
		);
	}

	/**
	 * @param array[] $list
	 */
	private static function write( $list ) {
		$list  = array_values( $list );
		$limit = (int) Settings::get( 'history_limit' );

		// What only served to undo an entry goes with it.
		foreach ( array_diff( wp_list_pluck( self::all(), 'id' ), wp_list_pluck( array_slice( $list, 0, $limit ), 'id' ) ) as $id ) {
			delete_option( \Blocklify\Builder\Composer::BEFORE . $id );
			delete_option( \Blocklify\Import\Extras::OPTION . $id );
			\Blocklify\Import\Backup::take_out( $id, false );
		}

		update_option( self::OPTION, array_slice( $list, 0, $limit ), false );
	}
}
