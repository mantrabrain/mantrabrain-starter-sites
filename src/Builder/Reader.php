<?php
/**
 * Reads the website somebody already has, made with whatever, so that they need not type everything again.
 *
 * No AI is needed: facts come from links and from the data that sites keep for search engines. What was found is shown
 * before it is used.
 *
 * @package Blocklify
 */

namespace Blocklify\Builder;

use Blocklify\Core\Net;

defined( 'ABSPATH' ) || exit;

/**
 * Reader class.
 */
final class Reader {

	/**
	 * @param string $url
	 * @return array|\WP_Error facts, socials, text, pages.
	 */
	public static function read( $url ) {
		$url = trim( (string) $url );
		$url = preg_match( '#^https?://#i', $url ) ? $url : 'https://' . $url;
		$url = esc_url_raw( $url, array( 'http', 'https' ) );

		if ( ! wp_http_validate_url( $url ) ) {
			return new \WP_Error( 'bad_address', __( 'This is not an address of a public website.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		}

		$until = microtime( true ) + 25;
		$first = self::fetch( $url, 15 );

		if ( is_wp_error( $first ) ) {
			return $first;
		}

		$found = array(
			'facts'   => array_fill_keys( array( 'name', 'tagline', 'phone', 'email', 'address', 'hours' ), '' ),
			'socials' => array(),
			'text'    => '',
			'pages'   => array(),
		);
		$more  = self::page( $first, $url, $found );

		foreach ( array_slice( $more, 0, 4 ) as $next ) {
			if ( microtime( true ) > $until ) {
				break;
			}

			$html = self::fetch( $next, 8 );

			if ( ! is_wp_error( $html ) ) {
				self::page( $html, $next, $found );
			}
		}

		$found['text']    = mb_substr( trim( $found['text'] ), 0, 12000 );
		$found['socials'] = array_slice( array_values( $found['socials'] ), 0, 8 );
		$found['facts']   = Sites::clean_facts( $found['facts'] );
		unset( $found['facts']['shop'] );

		return $found;
	}

	/**
	 * @param string $url     Afterwards the address the page really has.
	 * @param int    $timeout
	 * @return string|\WP_Error
	 */
	private static function fetch( &$url, $timeout ) {
		$answer = Net::get(
			$url,
			array(
				'timeout'             => $timeout,
				'limit_response_size' => 2 * MB_IN_BYTES,
				'user-agent'          => 'Mozilla/5.0 (compatible; Blocklify)',
				'headers'             => array( 'accept' => 'text/html' ),
			)
		);

		if ( is_wp_error( $answer ) ) {
			/* translators: %s: error */
			return new \WP_Error( 'not_reached', sprintf( __( 'The website could not be reached: %s', 'mantrabrain-starter-sites' ), $answer->get_error_message() ), array( 'status' => 502 ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $answer );

		if ( 200 !== $code || false === strpos( (string) wp_remote_retrieve_header( $answer, 'content-type' ), 'html' ) ) {
			/* translators: %d: HTTP status code */
			return new \WP_Error( 'not_reached', sprintf( __( 'The website did not give a page to read (answer %d). Some sites keep programs out; then copy the text by hand.', 'mantrabrain-starter-sites' ), $code ), array( 'status' => 502 ) );
		}

		$url = $answer['final_url'];

		return wp_remote_retrieve_body( $answer );
	}

	/**
	 * Take what is useful from one page.
	 *
	 * @param string $html
	 * @param string $url
	 * @param array  $found
	 * @return string[] Pages worth reading, too.
	 */
	private static function page( $html, $url, &$found ) {
		if ( ! class_exists( 'DOMDocument' ) ) {
			return array();
		}

		$doc    = new \DOMDocument();
		$before = libxml_use_internal_errors( true );
		$doc->loadHTML( '<?xml encoding="utf-8"?>' . $html, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR );
		libxml_clear_errors();
		libxml_use_internal_errors( $before );

		$path  = new \DOMXPath( $doc );
		$facts = &$found['facts'];
		$put   = static function ( $name, $value ) use ( &$facts ) {
			$value = is_scalar( $value ) ? trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $value ) ) ) : '';
			if ( '' === $facts[ $name ] && '' !== $value ) {
				$facts[ $name ] = $value;
			}
		};

		// Data for search engines.
		foreach ( $path->query( '//script[@type="application/ld+json"]' ) as $node ) {
			$data = json_decode( $node->textContent, true );
			if ( is_array( $data ) ) {
				self::structured( $data, $put, $found['socials'] );
			}
		}

		$meta = static function ( $key ) use ( $path ) {
			$node = $path->query( '//meta[@property="' . $key . '" or @name="' . $key . '"]/@content' )->item( 0 );

			return $node ? $node->nodeValue : '';
		};
		$put( 'name', $meta( 'og:site_name' ) );

		$title = $path->query( '//title' )->item( 0 );
		$title = $title ? preg_split( '/\s+[|–—-]\s+/u', trim( $title->textContent ) ) : array();
		$put( 'name', $title ? end( $title ) : '' );

		$tagline = $meta( 'description' );
		if ( $tagline && mb_strlen( $tagline ) < 90 ) {
			$put( 'tagline', $tagline );
		}

		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		$more = array();

		foreach ( $path->query( '//a[@href]' ) as $node ) {
			$href = trim( $node->getAttribute( 'href' ) );

			if ( 0 === stripos( $href, 'tel:' ) ) {
				$put( 'phone', preg_match( '/\d.*\d/', $node->textContent ) && mb_strlen( trim( $node->textContent ) ) < 25 ? $node->textContent : rawurldecode( substr( $href, 4 ) ) );
			} elseif ( 0 === stripos( $href, 'mailto:' ) ) {
				$mail = rawurldecode( current( explode( '?', substr( $href, 7 ) ) ) );
				$put( 'email', is_email( $mail ) ? $mail : '' );
			} elseif ( preg_match( '#^https?://#i', $href ) && self::is_profile( $href ) ) {
				$found['socials'][ untrailingslashit( $href ) ] = esc_url_raw( $href );
			} elseif ( preg_match( '/about|service|contact|product|price|pricing|menu|offer|work|faq/i', $href ) && ! preg_match( '/\.(pdf|jpe?g|png|webp|zip)|#|\?|cart|account/i', $href ) ) {
				$full = \WP_Http::make_absolute_url( $href, $url );
				if ( strtolower( (string) wp_parse_url( $full, PHP_URL_HOST ) ) === $host && untrailingslashit( $full ) !== untrailingslashit( $url ) ) {
					$more[ untrailingslashit( $full ) ] = $full;
				}
			}
		}

		$node = $path->query( '//address' )->item( 0 );
		if ( $node && mb_strlen( trim( $node->textContent ) ) < 200 ) {
			$put( 'address', preg_replace( '/\S+@\S+|\+?[\d\s().-]{9,}/', '', $node->textContent ) );
		}

		// The words of the page, without its frame.
		foreach ( iterator_to_array( $path->query( '//script|//style|//noscript|//nav|//header|//footer|//form|//svg|//template|//iframe' ) ) as $node ) {
			if ( $node->parentNode ) {
				$node->parentNode->removeChild( $node );
			}
		}

		$lines = array();
		foreach ( $path->query( '//h1|//h2|//h3|//p|//li|//blockquote' ) as $node ) {
			$line = trim( preg_replace( '/\s+/u', ' ', $node->textContent ) );
			if ( mb_strlen( $line ) > 2 && mb_strlen( $line ) < 1500 && ! isset( $lines[ $line ] ) && false === strpos( $found['text'], $line ) ) {
				$lines[ $line ] = ( 'h' === $node->nodeName[0] ? '# ' : '' ) . $line;
			}
		}

		if ( $lines ) {
			$name             = $title ? $title[0] : $url;
			$found['pages'][] = mb_substr( sanitize_text_field( $name ), 0, 80 );
			$found['text']   .= "\n\n== " . sanitize_text_field( $name ) . " ==\n" . mb_substr( implode( "\n", $lines ), 0, 4000 );
		}

		return array_values( $more );
	}

	/**
	 * schema.org.
	 *
	 * @param array    $data
	 * @param callable $put
	 * @param string[] $socials
	 * @param int      $depth
	 */
	private static function structured( $data, $put, &$socials, $depth = 0 ) {
		if ( $depth > 4 ) {
			return;
		}

		$type = isset( $data['@type'] ) ? implode( ' ', array_filter( (array) $data['@type'], 'is_string' ) ) : '';

		if ( $type && ( isset( $data['telephone'] ) || isset( $data['address'] ) || preg_match( '/Organization|Business|Store|Restaurant|WebSite/', $type ) ) ) {
			$put( 'name', isset( $data['name'] ) ? $data['name'] : '' );
			$put( 'phone', isset( $data['telephone'] ) ? $data['telephone'] : '' );
			$put( 'email', isset( $data['email'] ) && is_string( $data['email'] ) ? str_replace( 'mailto:', '', $data['email'] ) : '' );

			$address = isset( $data['address'] ) ? $data['address'] : '';
			if ( is_array( $address ) ) {
				$address = isset( $address[0] ) ? $address[0] : $address;
				$address = is_array( $address ) ? implode( ', ', array_filter( array_intersect_key( $address, array_flip( array( 'streetAddress', 'postalCode', 'addressLocality' ) ) ), 'is_scalar' ) ) : $address;
			}
			$put( 'address', $address );

			$hours = isset( $data['openingHours'] ) ? $data['openingHours'] : '';
			$put( 'hours', is_array( $hours ) ? implode( ', ', array_filter( $hours, 'is_string' ) ) : $hours );

			foreach ( isset( $data['sameAs'] ) ? (array) $data['sameAs'] : array() as $link ) {
				if ( is_string( $link ) && self::is_profile( $link ) ) {
					$socials[ untrailingslashit( $link ) ] = esc_url_raw( $link );
				}
			}
		}

		foreach ( $data as $value ) {
			if ( is_array( $value ) ) {
				self::structured( $value, $put, $socials, $depth + 1 );
			}
		}
	}

	/**
	 * A page of a network, not a button to share something.
	 *
	 * @param string $url
	 * @return bool
	 */
	private static function is_profile( $url ) {
		$host = (string) wp_parse_url( $url, PHP_URL_HOST );
		$path = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );

		return '' !== $path && ! preg_match( '/share|intent|sharer|\bp\b|watch|status/', $path ) && preg_replace( '/^www\./', '', $host ) !== Frame::social( $url )[0];
	}
}
