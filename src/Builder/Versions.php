<?php
/**
 * Earlier versions of a website of the studio.
 *
 * While people work, a version is kept every few minutes, and one before each launch. Old ones are thinned out: the last
 * hours in detail, after that one a day. Those with a name stay until somebody removes them. All are packed together in
 * one option that is only read when somebody asks for them.
 *
 * @package Mantrio
 */

namespace Mantrio\Builder;

use Mantrio\Core\Settings;
use Mantrio\Core\Text;

defined( 'ABSPATH' ) || exit;

/**
 * Versions class.
 */
final class Versions {

	const OPTION = 'mantrio_versions_';
	const EVERY  = 600;
	const AUTO   = 20;
	const NAMED  = 30;
	const LARGE  = 3000000;

	/**
	 * @param string $site_id
	 * @return array[] Newest first.
	 */
	private static function read( $site_id ) {
		$list = get_option( self::OPTION . $site_id );

		return is_array( $list ) ? $list : array();
	}

	/**
	 * What of a document makes the website. Two versions with the same content are one.
	 *
	 * @param array $site
	 * @return array
	 */
	private static function body( $site ) {
		return array_diff_key( $site, array_flip( array( 'rev', 'updated', 'status', 'record', 'launched', 'created', 'user' ) ) );
	}

	/**
	 * The list for the studio, without the documents.
	 *
	 * @param string $site_id
	 * @return array[]
	 */
	public static function all( $site_id ) {
		return array_map(
			static function ( $row ) {
				$user = get_userdata( $row['user'] );

				return array( 'id' => $row['id'], 'time' => $row['time'], 'kind' => $row['kind'], 'name' => $row['name'], 'user' => $user ? $user->display_name : '', 'pages' => $row['pages'], 'sections' => $row['sections'] );
			},
			self::read( $site_id )
		);
	}

	/**
	 * A whole earlier document.
	 *
	 * @param string $site_id
	 * @param string $id
	 * @return array|null
	 */
	public static function get( $site_id, $id ) {
		$now = Sites::get( $site_id );

		foreach ( $now ? self::read( $site_id ) : array() as $row ) {
			if ( $row['id'] === $id ) {
				$json = base64_decode( $row['doc'], true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- Packed by pack().
				$json = $json ? gzuncompress( $json ) : false;
				$doc  = $json ? json_decode( $json, true ) : null;

				return is_array( $doc ) ? Sites::clean( $doc, $now ) : null;
			}
		}

		return null;
	}

	/**
	 * Called at every saving with what was there before: keep it when the last version is some time ago.
	 *
	 * @param array $old
	 * @param array $site What replaces it.
	 */
	public static function keep( $old, $site ) {
		$list = self::read( $old['id'] );

		if ( $list && time() - $list[0]['time'] < self::EVERY || md5( wp_json_encode( self::body( $old ) ) ) === md5( wp_json_encode( self::body( $site ) ) ) ) {
			return;
		}

		self::add( $old, 'auto' );
	}

	/**
	 * @param array  $site
	 * @param string $kind auto, launch or named.
	 * @param string $name
	 * @return bool False when this is the newest version already.
	 */
	public static function add( $site, $kind, $name = '' ) {
		return Settings::alone(
			array( self::OPTION . $site['id'] ),
			static function () use ( $site, $kind, $name ) {
				$list = self::read( $site['id'] );
				$json = wp_json_encode( self::body( $site ) );
				$hash = md5( (string) $json );

				if ( ! $json || $list && $list[0]['hash'] === $hash && 'named' !== $kind ) {
					return false;
				}

				$sections = 0;
				foreach ( $site['pages'] as $page ) {
					$sections += count( $page['sections'] );
				}

				array_unshift(
					$list,
					array(
						'id'       => strtolower( wp_generate_password( 8, false ) ),
						'time'     => time(),
						'kind'     => $kind,
						'name'     => mb_substr( Text::line( $name ), 0, 80 ),
						'user'     => get_current_user_id(),
						'pages'    => count( $site['pages'] ),
						'sections' => $sections,
						'hash'     => $hash,
						'doc'      => base64_encode( gzcompress( $json, 6 ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- An option holds text.
					)
				);

				return Settings::put( self::OPTION . $site['id'], self::thin( $list ) );
			}
		);
	}

	/**
	 * @param string $site_id
	 * @param string $id
	 * @param string $name Empty takes the name away.
	 */
	public static function rename( $site_id, $id, $name ) {
		return Settings::alone(
			array( self::OPTION . $site_id ),
			static function () use ( $site_id, $id, $name ) {
				$list = self::read( $site_id );

				foreach ( $list as $i => $row ) {
					if ( $row['id'] === $id ) {
						$list[ $i ]['name'] = mb_substr( Text::line( $name ), 0, 80 );
					}
				}

				update_option( self::OPTION . $site_id, $list, false );
			}
		);
	}

	/**
	 * @param string $site_id
	 * @param string $id
	 */
	public static function remove( $site_id, $id ) {
		return Settings::alone(
			array( self::OPTION . $site_id ),
			static function () use ( $site_id, $id ) {
				update_option(
					self::OPTION . $site_id,
					array_values(
						array_filter(
							self::read( $site_id ),
							static function ( $row ) use ( $id ) {
								return $row['id'] !== $id;
							}
						)
					),
					false
				);
			}
		);
	}

	/**
	 * Change all earlier versions, when something must not be kept in them either.
	 *
	 * @param string   $site_id
	 * @param callable $change  Gets a document and gives it back.
	 */
	public static function rewrite( $site_id, $change ) {
		Settings::alone(
			array( self::OPTION . $site_id ),
			static function () use ( $site_id, $change ) {
				$list = self::read( $site_id );
				$new  = $list;

				foreach ( $list as $i => $row ) {
					$json = base64_decode( $row['doc'], true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- Packed by add().
					$json = $json ? gzuncompress( $json ) : false;
					$doc  = $json ? json_decode( $json, true ) : null;
					$then = is_array( $doc ) && ! empty( $doc['pages'] ) ? $change( $doc ) : $doc;

					if ( $then !== $doc ) {
						$json                  = (string) wp_json_encode( $then );
						$new[ $i ]['hash']     = md5( $json );
						$new[ $i ]['doc']      = base64_encode( gzcompress( $json, 6 ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- An option holds text.
						$new[ $i ]['sections'] = array_sum( array_map( 'count', array_column( $then['pages'], 'sections' ) ) );
					}
				}

				if ( $new !== $list ) {
					Settings::put( self::OPTION . $site_id, $new );
				}
			}
		);
	}

	/**
	 * @param string $site_id
	 */
	public static function forget( $site_id ) {
		delete_option( self::OPTION . $site_id );
	}

	/**
	 * Keep the list small.
	 *
	 * @param array[] $list Newest first.
	 * @return array[]
	 */
	private static function thin( $list ) {
		$keep  = array();
		$days  = array();
		$count = array( 'auto' => 0, 'named' => 0 );
		$size  = 0;

		foreach ( $list as $i => $row ) {
			$named = '' !== $row['name'];
			$which = $named ? 'named' : 'auto';
			$day   = gmdate( 'Y-m-d', $row['time'] );

			// Older than eight hours: one for each day is enough.
			if ( ! $named && time() - $row['time'] > 8 * HOUR_IN_SECONDS ) {
				if ( isset( $days[ $day ] ) ) {
					continue;
				}
				$days[ $day ] = true;
			}

			$size += strlen( $row['doc'] );

			if ( $i && ( $count[ $which ] >= ( $named ? self::NAMED : self::AUTO ) || $size > self::LARGE ) ) {
				continue;
			}

			$count[ $which ]++;
			$keep[] = $row;
		}

		return $keep;
	}
}
