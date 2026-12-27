<?php
/**
 * Counts what the AI is used for, and keeps to the limits.
 *
 * @package Blocklify
 */

namespace Blocklify\Ai;

use Blocklify\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Usage class.
 */
final class Usage {

	const OPTION     = 'blocklify_ai_usage';
	const PER_MINUTE = 60;

	/**
	 * Of this month.
	 *
	 * @return array month, requests, in, out, limit.
	 */
	public static function get() {
		$usage = get_option( self::OPTION );
		$month = wp_date( 'Y-m' );

		if ( ! is_array( $usage ) || $usage['month'] !== $month ) {
			$usage = array( 'month' => $month, 'requests' => 0, 'in' => 0, 'out' => 0 );
		}

		$usage['limit'] = (int) Settings::get( 'ai_monthly_limit' );

		return $usage;
	}

	/**
	 * Whether another request may go out. Counts it.
	 *
	 * @return true|\WP_Error
	 */
	public static function begin() {
		$usage = self::get();

		if ( $usage['limit'] && $usage['requests'] >= $usage['limit'] ) {
			/* translators: %d: number of requests */
			return new \WP_Error( 'ai_monthly_limit', sprintf( __( 'The limit of %d AI requests for this month is reached. An administrator can raise it in the settings.', 'mantrabrain-starter-sites' ), $usage['limit'] ), array( 'status' => 429 ) );
		}

		$key  = 'blocklify_ai_rate_' . get_current_user_id();
		$sent = array_filter(
			(array) get_transient( $key ),
			static function ( $time ) {
				return $time && $time > time() - MINUTE_IN_SECONDS;
			}
		);

		if ( count( $sent ) >= self::PER_MINUTE ) {
			$wait = MINUTE_IN_SECONDS - ( time() - min( $sent ) );

			/* translators: %d: seconds */
			return new \WP_Error( 'ai_rate_limit', sprintf( __( 'That was a lot at once. Try again in %d seconds.', 'mantrabrain-starter-sites' ), $wait ), array( 'status' => 429, 'retry_after' => $wait ) );
		}

		$sent[] = time();
		set_transient( $key, array_values( $sent ), MINUTE_IN_SECONDS );
		$usage['requests']++;
		update_option( self::OPTION, $usage, false );

		return true;
	}

	/**
	 * Add the tokens of an answer.
	 *
	 * @param int $in
	 * @param int $out
	 */
	public static function add( $in, $out ) {
		wp_cache_delete( self::OPTION, 'options' );
		$usage         = self::get();
		$usage['in']  += $in;
		$usage['out'] += $out;
		update_option( self::OPTION, $usage, false );
	}
}
