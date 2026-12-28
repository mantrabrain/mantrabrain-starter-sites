<?php
/**
 * The apps that are connected. An app holds a secret, and this site holds only a fingerprint of it.
 *
 * A secret opens nothing but the tools of this folder. It is no password of WordPress: the REST API, the admin area and
 * other plugins do not know it.
 *
 * @package Mantrio
 */

namespace Mantrio\Agent;

use Mantrio\Core\Access;
use Mantrio\Core\Settings;
use Mantrio\Core\Text;

defined( 'ABSPATH' ) || exit;

/**
 * Keys class.
 */
final class Keys {

	const OPTION = 'mantrio_agent_keys';
	const MOST   = 30;

	/** How long an app may work before it has to renew, how long it may stay away, and how long an old secret still counts. */
	const ACCESS = HOUR_IN_SECONDS;
	const IDLE   = 60 * DAY_IN_SECONDS;
	const GRACE  = 120;

	/**
	 * The app that asks in this request.
	 *
	 * @var array|null
	 */
	private static $now = null;

	/**
	 * @return array[]
	 */
	private static function all() {
		$all = get_option( self::OPTION );

		return is_array( $all ) ? $all : array();
	}

	/**
	 * @param callable $work Gets the list and gives it back, or an error.
	 * @return array[]|\WP_Error
	 */
	private static function change( $work ) {
		return Settings::alone(
			array( self::OPTION ),
			static function () use ( $work ) {
				$all = $work( self::all() );

				if ( is_wp_error( $all ) ) {
					return $all;
				}

				return Settings::put( self::OPTION, $all ) ? $all : Settings::not_stored();
			}
		);
	}

	/**
	 * @param string $secret
	 * @return string
	 */
	private static function hash( $secret ) {
		return hash( 'sha256', $secret );
	}

	/**
	 * @param string $kind k for a key, a for a pass, r for its renewal.
	 * @param string $id
	 * @return string
	 */
	private static function secret( $kind, $id ) {
		return 'mantrio_' . $kind . '_' . $id . '_' . wp_generate_password( 43, false );
	}

	/**
	 * @param mixed  $secret
	 * @param string $kinds
	 * @return string Id of the app, or nothing.
	 */
	private static function id_of( $secret, $kinds ) {
		return is_string( $secret ) && preg_match( '/^mantrio_[' . $kinds . ']_([a-z0-9]{8})_[A-Za-z0-9]{43}$/', $secret, $m ) ? $m[1] : '';
	}

	/**
	 * @param array  $all
	 * @param string $name
	 * @param string $kind
	 * @return array|\WP_Error
	 */
	private static function row( $all, $name, $kind ) {
		if ( count( $all ) >= self::MOST ) {
			return new \WP_Error( 'many_keys', __( 'So many apps are connected that there is no room for another one. Remove one you no longer use.', 'mantrabrain-starter-sites' ), array( 'status' => 409 ) );
		}

		do {
			$id = strtolower( wp_generate_password( 8, false ) );
		} while ( isset( $all[ $id ] ) );

		$name = mb_substr( Text::line( $name ), 0, 60 );

		return array( 'id' => $id, 'name' => '' === $name ? __( 'AI app', 'mantrabrain-starter-sites' ) : $name, 'kind' => $kind, 'user' => get_current_user_id(), 'made' => time(), 'used' => 0 );
	}

	/**
	 * A key for apps that cannot open a window to ask, such as Claude Code or Cursor.
	 *
	 * @param string $name
	 * @param bool   $reads Whether it may only read.
	 * @return string|\WP_Error The key. It is shown once.
	 */
	public static function make( $name, $reads = false ) {
		$key  = '';
		$done = self::change(
			static function ( $all ) use ( $name, $reads, &$key ) {
				$row = self::row( $all, $name, 'key' );

				if ( is_wp_error( $row ) ) {
					return $row;
				}

				$key               = self::secret( 'k', $row['id'] );
				$row['hash']       = self::hash( $key );
				$row['reads']      = (bool) $reads;
				$all[ $row['id'] ] = $row;

				return $all;
			}
		);

		return is_wp_error( $done ) ? $done : $key;
	}

	/**
	 * An app the owner has just allowed: its first pass, and what it renews it with.
	 *
	 * @param array $grant client, name, user, reads.
	 * @return array|\WP_Error access, refresh.
	 */
	public static function grant( $grant ) {
		$pair = array();
		$done = self::change(
			static function ( $all ) use ( $grant, &$pair ) {
				// The same app of the same person takes the place of its earlier connection.
				foreach ( $all as $id => $row ) {
					if ( 'app' === $row['kind'] && $row['client'] === $grant['client'] && (int) $row['user'] === (int) $grant['user'] ) {
						unset( $all[ $id ] );
					}
				}

				$row = self::row( $all, $grant['name'], 'app' );

				if ( is_wp_error( $row ) ) {
					return $row;
				}

				$row['user']       = (int) $grant['user'];
				$row['client']     = $grant['client'];
				$row['reads']      = ! empty( $grant['reads'] );
				$row['access']     = array();
				$row['refresh']    = array();
				$row['spent']      = array();
				$pair              = self::pair( $row );
				$all[ $row['id'] ] = $row;

				return $all;
			}
		);

		return is_wp_error( $done ) ? $done : $pair;
	}

	/**
	 * New secrets for an app. Those of before count a little longer, for an answer that got lost on its way.
	 *
	 * @param array $row
	 * @return string[]
	 */
	private static function pair( &$row ) {
		$now  = time();
		$pair = array( 'access' => self::secret( 'a', $row['id'] ), 'refresh' => self::secret( 'r', $row['id'] ) );
		$live = static function ( $until ) use ( $now ) {
			return $until > $now;
		};

		$row['access']                                 = array_slice( array_filter( $row['access'], $live ), -4, null, true );
		$row['refresh']                                = array_slice( array_filter( $row['refresh'], $live ), -4, null, true );
		$row['access'][ self::hash( $pair['access'] ) ]   = $now + self::ACCESS;
		$row['refresh'][ self::hash( $pair['refresh'] ) ] = $now + self::IDLE;

		return $pair;
	}

	/**
	 * Renew. A secret that was used long ago and comes again was stolen, or its thief has used it: the connection ends.
	 *
	 * @param mixed  $secret
	 * @param string $client
	 * @return array|null access, refresh.
	 */
	public static function renew( $secret, $client ) {
		$id   = self::id_of( $secret, 'r' );
		$pair = null;

		// Whoever sends made up secrets does not get as far as the lock, at which others would have to wait for them.
		if ( ! $id || ! self::is_renewal( self::all(), $id, $secret, $client ) ) {
			return null;
		}

		$done = self::change(
			static function ( $all ) use ( $id, $secret, $client, &$pair ) {
				if ( ! self::is_renewal( $all, $id, $secret, $client ) ) {
					return $all;
				}

				$row  = $all[ $id ];
				$hash = self::hash( $secret );

				if ( isset( $row['refresh'][ $hash ] ) && $row['refresh'][ $hash ] > time() ) {
					$row['refresh'][ $hash ] = min( $row['refresh'][ $hash ], time() + self::GRACE );
					$row['spent']            = array_slice( array_merge( array_diff( $row['spent'], array( $hash ) ), array( $hash ) ), -20 );
					$pair                    = self::pair( $row );
					$all[ $id ]              = $row;
				} elseif ( in_array( $hash, $row['spent'], true ) ) {
					unset( $all[ $id ] );
				}

				return $all;
			}
		);

		return is_wp_error( $done ) ? null : $pair;
	}

	/**
	 * Whether a secret has ever been one to renew this connection with.
	 *
	 * @param array[] $all
	 * @param string  $id
	 * @param string  $secret
	 * @param string  $client
	 * @return bool
	 */
	private static function is_renewal( $all, $id, $secret, $client ) {
		$row  = isset( $all[ $id ] ) ? $all[ $id ] : null;
		$hash = self::hash( $secret );

		return $row && 'app' === $row['kind'] && $row['client'] === $client && ( isset( $row['refresh'][ $hash ] ) || in_array( $hash, $row['spent'], true ) );
	}

	/**
	 * Whoever sends a secret that counts works as the person who has connected the app, in this request.
	 *
	 * @param mixed $secret
	 * @return bool
	 */
	public static function enter( $secret ) {
		$id  = self::id_of( $secret, 'ka' );
		$all = $id ? self::all() : array();
		$row = isset( $all[ $id ] ) ? $all[ $id ] : null;
		$is  = false;

		if ( $row && 'key' === $row['kind'] ) {
			$is = hash_equals( $row['hash'], self::hash( $secret ) );
		} elseif ( $row ) {
			$hash = self::hash( $secret );
			$is   = isset( $row['access'][ $hash ] ) && $row['access'][ $hash ] > time();
		}

		if ( ! $is || ! get_userdata( $row['user'] ) ) {
			return false;
		}

		self::$now = $row;
		wp_set_current_user( $row['user'] );

		// Once in five minutes is exact enough.
		if ( time() - $row['used'] > 300 ) {
			self::change(
				static function ( $all ) use ( $id ) {
					if ( isset( $all[ $id ] ) ) {
						$all[ $id ]['used'] = time();
					}

					return $all;
				}
			);
		}

		return true;
	}

	/**
	 * Name of the app that asks.
	 *
	 * @return string
	 */
	public static function name() {
		return self::$now ? self::$now['name'] : __( 'WordPress', 'mantrabrain-starter-sites' );
	}

	/**
	 * Whether the app that asks may only read. Software of WordPress itself, which comes without a key, is no app of ours.
	 *
	 * @return bool
	 */
	public static function is_reader() {
		return self::$now && ! empty( self::$now['reads'] );
	}

	/**
	 * Whether an app was allowed only to read when the same person connected it before.
	 *
	 * @param string $client
	 * @return bool
	 */
	public static function was_reader( $client ) {
		foreach ( self::all() as $row ) {
			if ( 'app' === $row['kind'] && $row['client'] === $client && get_current_user_id() === (int) $row['user'] ) {
				return ! empty( $row['reads'] );
			}
		}

		return false;
	}

	/**
	 * @param string $id
	 * @param bool   $reads
	 * @return true|\WP_Error
	 */
	public static function set_reader( $id, $reads ) {
		$done = self::change(
			static function ( $all ) use ( $id, $reads ) {
				if ( ! isset( $all[ $id ] ) ) {
					return new \WP_Error( 'no_key', __( 'This app is not connected any more.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
				}

				$all[ $id ]['reads'] = (bool) $reads;

				return $all;
			}
		);

		return is_wp_error( $done ) ? $done : true;
	}

	/**
	 * Whether the person behind the request may still have an app work for them.
	 *
	 * @return bool
	 */
	public static function may() {
		return Access::manage() && Access::build();
	}

	/**
	 * @param string $id
	 */
	public static function remove( $id ) {
		self::change(
			static function ( $all ) use ( $id ) {
				unset( $all[ $id ] );

				return $all;
			}
		);
	}

	/**
	 * @param mixed  $secret
	 * @param string $client
	 */
	public static function revoke( $secret, $client ) {
		$id  = self::id_of( $secret, 'ar' );
		$all = $id ? self::all() : array();

		if ( isset( $all[ $id ]['client'] ) && $all[ $id ]['client'] === $client && ( isset( $all[ $id ]['access'][ self::hash( $secret ) ] ) || isset( $all[ $id ]['refresh'][ self::hash( $secret ) ] ) ) ) {
			self::remove( $id );
		}
	}

	/**
	 * The apps of a person who is gone go, too.
	 *
	 * @param int $user_id
	 */
	public static function forget_user( $user_id ) {
		if ( ! wp_list_filter( self::all(), array( 'user' => (int) $user_id ) ) ) {
			return;
		}

		self::change(
			static function ( $all ) use ( $user_id ) {
				return wp_list_filter( $all, array( 'user' => (int) $user_id ), 'NOT' );
			}
		);
	}

	/**
	 * Without anything secret.
	 *
	 * @return array[] Newest first.
	 */
	public static function for_screen() {
		return array_map(
			static function ( $row ) {
				$user = get_userdata( $row['user'] );

				return array( 'id' => $row['id'], 'name' => $row['name'], 'kind' => $row['kind'], 'user' => $user ? $user->display_name : '', 'made' => $row['made'], 'used' => $row['used'], 'reads' => ! empty( $row['reads'] ) );
			},
			array_reverse( array_values( self::all() ) )
		);
	}
}
