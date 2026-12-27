<?php
/**
 * What somebody changed in the studio and has not saved yet. The website itself stays as it was; the preview shows the draft,
 * and whoever comes back after a closed window can go on with it.
 *
 * @package Blocklify
 */

namespace Blocklify\Builder;

use Blocklify\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Drafts class.
 */
final class Drafts {

	const OPTION = 'blocklify_ai_draft_';

	/**
	 * Each person has a draft of their own.
	 *
	 * @param string $id Website.
	 * @return array|null The document, when it was changed, and the revision it began with.
	 */
	public static function get( $id ) {
		$all  = get_option( self::OPTION . $id );
		$user = get_current_user_id();

		return is_array( $all ) && ! empty( $all[ $user ]['site']['pages'] ) ? $all[ $user ] : null;
	}

	/**
	 * @param array $site Checked document.
	 * @param int   $rev
	 * @return bool
	 */
	public static function put( $site, $rev ) {
		return self::change(
			$site['id'],
			array(
				'site' => $site,
				'rev'  => (int) $rev,
				'time' => time(),
			)
		);
	}

	/**
	 * After saving, or when it is thrown away.
	 *
	 * @param string $id
	 */
	public static function drop( $id ) {
		if ( self::get( $id ) ) {
			self::change( $id, null );
		}
	}

	/**
	 * Those of everybody, when the website goes.
	 *
	 * @param string $id
	 */
	public static function forget( $id ) {
		delete_option( self::OPTION . $id );
	}

	/**
	 * @param string     $id
	 * @param array|null $draft
	 * @return bool
	 */
	private static function change( $id, $draft ) {
		return Settings::alone(
			array( self::OPTION . $id ),
			static function () use ( $id, $draft ) {
				$all  = get_option( self::OPTION . $id );
				$all  = is_array( $all ) ? $all : array();
				$user = get_current_user_id();
				unset( $all[ $user ] );

				if ( $draft ) {
					$all[ $user ] = $draft;
				}
				if ( ! $all ) {
					return delete_option( self::OPTION . $id );
				}

				return Settings::put( self::OPTION . $id, $all );
			}
		);
	}
}
