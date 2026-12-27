<?php
/**
 * Reads addresses that somebody typed in, and only from the public internet.
 *
 * WordPress refuses private networks, but not every special one, and it does not look again where a name leads when the
 * request really goes out. Here the address is checked once, and the request goes to exactly that address.
 *
 * @package Blocklify
 */

namespace Blocklify\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Net class.
 */
final class Net {

	/**
	 * Fetch an address. Redirects are followed one by one, each checked like the first.
	 *
	 * @param string $url
	 * @param array  $args Of wp_remote_get().
	 * @return array|\WP_Error
	 */
	public static function get( $url, $args = array() ) {
		$until = microtime( true ) + ( isset( $args['timeout'] ) ? $args['timeout'] : 10 );

		for ( $i = 0; $i < 5; $i++ ) {
			$ip = self::address( $url );

			if ( is_wp_error( $ip ) ) {
				return $ip;
			}

			$pin = static function ( $handle ) use ( $url, $ip ) {
				$host = (string) wp_parse_url( $url, PHP_URL_HOST );
				$port = (int) wp_parse_url( $url, PHP_URL_PORT );
				$port = $port ? $port : ( 'http' === wp_parse_url( $url, PHP_URL_SCHEME ) ? 80 : 443 );

				// phpcs:ignore WordPress.WP.AlternativeFunctions -- The handle belongs to WordPress.
				curl_setopt( $handle, CURLOPT_RESOLVE, array( $host . ':' . $port . ':' . $ip ) );
			};

			if ( $ip ) {
				add_action( 'http_api_curl', $pin );
			}

			$answer = wp_safe_remote_get( $url, array_merge( $args, array( 'redirection' => 0, 'timeout' => max( 1, $until - microtime( true ) ) ) ) );
			remove_action( 'http_api_curl', $pin );

			if ( is_wp_error( $answer ) ) {
				return $answer;
			}

			$next = wp_remote_retrieve_header( $answer, 'location' );
			$next = is_array( $next ) ? end( $next ) : $next;

			if ( ! $next || ! in_array( (int) wp_remote_retrieve_response_code( $answer ), array( 301, 302, 303, 307, 308 ), true ) ) {
				$answer['final_url'] = $url;

				return $answer;
			}

			$url = \WP_Http::make_absolute_url( $next, $url );
		}

		return new \WP_Error( 'too_many_redirects', __( 'The address leads from one page to the next without an end.', 'mantrabrain-starter-sites' ) );
	}

	/**
	 * Where a name leads.
	 *
	 * @param string $url
	 * @return string|\WP_Error IPv4 address, or nothing for the own site.
	 */
	private static function address( $url ) {
		$bad  = new \WP_Error( 'not_public', __( 'This is not an address of a public website.', 'mantrabrain-starter-sites' ) );
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );

		if ( ! wp_http_validate_url( $url ) || '' === $host ) {
			return $bad;
		}

		if ( strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) === $host ) {
			return '';
		}

		$ip = filter_var( $host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ? $host : gethostbyname( $host );

		return self::is_public_ip( $ip ) ? $ip : $bad;
	}

	/**
	 * @param string $ip
	 * @return bool
	 */
	public static function is_public_ip( $ip ) {
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
			return false;
		}

		$parts = array_map( 'intval', explode( '.', $ip ) );

		// Networks of providers, of tests and for many receivers at once.
		return ! ( ( 100 === $parts[0] && $parts[1] >= 64 && $parts[1] <= 127 ) || ( 198 === $parts[0] && in_array( $parts[1], array( 18, 19 ), true ) ) || ( 192 === $parts[0] && 0 === $parts[1] && 0 === $parts[2] ) || $parts[0] >= 224 );
	}
}
