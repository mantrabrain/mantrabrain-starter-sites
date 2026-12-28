<?php
/**
 * What somebody changed in the studio and has not saved yet. The website itself stays as it was; the preview shows the draft,
 * and whoever comes back after a closed window can go on with it.
 *
 * @package Mantrio
 */

namespace Mantrio\Builder;

use Mantrio\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Drafts class.
 */
final class Drafts {

	const OPTION = 'mantrio_draft_';
	const MOST   = 4;

	/**
	 * Each window of a person has a draft of its own, so that saving in one does not lose what stands in the other.
	 *
	 * @param string $id Website.
	 * @param string $win Window. Without it the newest one counts.
	 * @return array|null The document, when it was changed, the revision it began with, and the window.
	 */
	public static function get( $id, $win = '' ) {
		$mine = self::mine( get_option( self::OPTION . $id ) );

		if ( '' !== $win ) {
			return isset( $mine[ $win ] ) ? $mine[ $win ] : null;
		}

		return $mine ? reset( $mine ) : null;
	}

	/**
	 * Drafts of the person who asks.
	 *
	 * @param mixed $all
	 * @return array[] window => draft, newest first.
	 */
	private static function mine( $all ) {
		$user = get_current_user_id();
		$mine = is_array( $all ) && isset( $all[ $user ] ) && is_array( $all[ $user ] ) ? $all[ $user ] : array();
		$mine = array_filter(
			$mine,
			static function ( $draft ) {
				return is_array( $draft ) && ! empty( $draft['site']['pages'] );
			}
		);

		uasort(
			$mine,
			static function ( $a, $b ) {
				return $b['time'] - $a['time'];
			}
		);

		return $mine;
	}

	/**
	 * @param array $site Checked document.
	 * @param int    $rev
	 * @param string $win Window.
	 * @return bool
	 */
	public static function put( $site, $rev, $win = '' ) {
		return self::change(
			$site['id'],
			$win,
			array(
				'site' => $site,
				'rev'  => (int) $rev,
				'time' => time(),
				'win'  => $win,
			)
		);
	}

	/**
	 * After saving, or when it is thrown away.
	 *
	 * @param string $id
	 * @param string $win Window.
	 */
	public static function drop( $id, $win = '' ) {
		if ( self::get( $id, $win ) ) {
			self::change( $id, $win, null );
		}
	}

	/**
	 * Change what everybody has not saved yet, after the same was changed in the website itself.
	 *
	 * @param string   $id
	 * @param callable $change Gets a document and gives it back.
	 * @param int      $from   Drafts that began with this revision of the website
	 * @param int      $to     go on with this one.
	 */
	public static function rewrite( $id, $change, $from, $to ) {
		Settings::alone(
			array( self::OPTION . $id ),
			static function () use ( $id, $change, $from, $to ) {
				$old = get_option( self::OPTION . $id );
				$all = is_array( $old ) ? $old : array();

				foreach ( $all as $user => $mine ) {
					foreach ( is_array( $mine ) ? $mine : array() as $win => $draft ) {
						if ( is_array( $draft ) && ! empty( $draft['site']['pages'] ) ) {
							$all[ $user ][ $win ]['site'] = $change( $draft['site'] );
							$all[ $user ][ $win ]['rev']  = (int) $draft['rev'] === (int) $from ? (int) $to : $draft['rev'];
						}
					}
				}

				if ( $all && $all !== $old ) {
					Settings::put( self::OPTION . $id, $all );
				}
			}
		);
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
	 * @param string     $win
	 * @param array|null $draft
	 * @return bool
	 */
	private static function change( $id, $win, $draft ) {
		return Settings::alone(
			array( self::OPTION . $id ),
			static function () use ( $id, $win, $draft ) {
				$all  = get_option( self::OPTION . $id );
				$all  = is_array( $all ) ? $all : array();
				$user = get_current_user_id();
				$mine = self::mine( $all );
				$win  = '' === $win && ! $draft ? (string) key( $mine ) : $win;
				unset( $mine[ $win ], $all[ $user ] );

				if ( $draft ) {
					// The newest first. Who leaves many windows open keeps the last ones.
					$mine = array_slice( array( $win => $draft ) + $mine, 0, self::MOST, true );
				}
				if ( $mine ) {
					$all[ $user ] = $mine;
				}
				if ( ! $all ) {
					return delete_option( self::OPTION . $id );
				}

				return Settings::put( self::OPTION . $id, $all );
			}
		);
	}
}
