<?php
/**
 * Remembers what an import made outside of posts and categories: product attributes of WooCommerce, and products and
 * categories of Ambikly and trips of Yatra, which have tables of their own. So these can be taken back, too.
 *
 * @package Blocklify
 */

namespace Blocklify\Import;

defined( 'ABSPATH' ) || exit;

/**
 * Extras class.
 */
final class Extras {

	const OPTION = 'blocklify_ai_made_';

	/**
	 * @param string $record Import in the history.
	 * @return array[] Rows of kind, id, look.
	 */
	public static function get( $record ) {
		$list = $record ? get_option( self::OPTION . $record ) : null;

		return is_array( $list ) ? $list : array();
	}

	/**
	 * @param string $record
	 * @param string $kind attribute, product, category, trip, destination, activity, sample or locale (of a user).
	 * @param int    $id
	 * @param string $look What it looked like, to see later whether the owner has changed it.
	 */
	public static function add( $record, $kind, $id, $look = '' ) {
		if ( $record && $id ) {
			$list   = self::get( $record );
			$list[] = array( $kind, (int) $id, $look );
			update_option( self::OPTION . $record, $list, false );
		}
	}

	/**
	 * Take them back, the last first. What the owner has changed or sold stays.
	 *
	 * @param float  $until microtime at which to stop.
	 * @param array  $notes Counts: removed, kept, off.
	 * @param string $record
	 * @return bool Whether everything is done.
	 */
	public static function remove( $until, &$notes, $record ) {
		$list = self::get( $record );

		while ( $list ) {
			list( $kind, $id, $look ) = array_pop( $list );

			if ( 'attribute' === $kind ) {
				$done = self::remove_attribute( $id );
			} elseif ( 'locale' === $kind ) {
				$done = 'removed';

				if ( get_user_meta( $id, 'locale', true ) === $look ) {
					delete_user_meta( $id, 'locale' );
				}
			} elseif ( 'sample' === $kind ) {
				$done = Older::bring_sample_back( $id, $look );
			} elseif ( in_array( $kind, array( 'trip', 'destination', 'activity' ), true ) ) {
				$done = Older::remove( $kind, $id, $look );
			} else {
				$done = Ambikly::remove( $kind, $id, $look );
			}

			$notes[ $done ] = isset( $notes[ $done ] ) ? $notes[ $done ] + 1 : 1;

			if ( $list ) {
				update_option( self::OPTION . $record, $list, false );
			}
			if ( $list && microtime( true ) > $until ) {
				return false;
			}
		}

		delete_option( self::OPTION . $record );

		return true;
	}

	/**
	 * An attribute without values is of no use to anybody.
	 *
	 * @param int $id
	 * @return string
	 */
	private static function remove_attribute( $id ) {
		if ( ! function_exists( 'wc_delete_attribute' ) ) {
			return 'off';
		}

		$name = wc_attribute_taxonomy_name_by_id( $id );

		if ( ! $name ) {
			return 'removed';
		}

		$left = taxonomy_exists( $name ) ? get_terms( array( 'taxonomy' => $name, 'hide_empty' => false, 'fields' => 'ids', 'number' => 1 ) ) : array();

		if ( is_wp_error( $left ) || $left ) {
			return 'kept';
		}

		wc_delete_attribute( $id );

		return 'removed';
	}
}
