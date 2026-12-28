<?php
/**
 * Connects apps that open a window and ask, such as Claude and ChatGPT: OAuth 2.1 with PKCE, for this site alone.
 *
 * An app says who it is in a signed text we hand back to it, so nothing is stored until an administrator has agreed. Only
 * then there is a connection, and it can be ended at any time.
 *
 * @package Mantrio
 */

namespace Mantrio\Agent;

use Mantrio\Core\Net;
use Mantrio\Core\Text;
use Mantrio\Rest\Api;
use Mantrio\Shop\Shop;

defined( 'ABSPATH' ) || exit;

/**
 * OAuth class.
 */
final class OAuth {

	const CODE  = 'mantrio_code_';
	const PAGE  = 'mantrio-connect';
	const SCOPE = 'studio';

	/** What stands behind mantrio/v1/oauth/. */
	const ROUTES = array( 'resource', '.well-known/openid-configuration', '.well-known/oauth-authorization-server', 'register', 'token', 'revoke' );

	/** Programs on a computer that take the answer at an address of their own kind. */
	const SCHEMES = array( 'cursor', 'vscode', 'vscode-insiders', 'windsurf', 'claude', 'zed' );

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'rest_api_init', array( __CLASS__, 'register' ) );
		add_action( 'wp_loaded', array( __CLASS__, 'pages' ) );
	}

	/*
	 * Addresses.
	 */

	/**
	 * @return string
	 */
	public static function issuer() {
		return untrailingslashit( rest_url( Api::SPACE . '/oauth' ) );
	}

	/**
	 * @param string $name One of ROUTES.
	 * @return string
	 */
	public static function route( $name ) {
		return '/' . Api::SPACE . '/oauth/' . $name;
	}

	/**
	 * Where people agree.
	 *
	 * @return string
	 */
	public static function page_url() {
		return get_option( 'permalink_structure' ) ? home_url( '/' . self::PAGE . '/' ) : add_query_arg( self::PAGE, '1', home_url( '/' ) );
	}

	/**
	 * What an app reads to find everything else.
	 *
	 * @return string
	 */
	public static function resource_url() {
		return rest_url( Api::SPACE . '/oauth/resource' );
	}

	/**
	 * @return array
	 */
	public static function resource() {
		return array(
			'resource'                 => Agent::url(),
			'authorization_servers'    => array( self::issuer() ),
			'scopes_supported'         => array( self::SCOPE ),
			'bearer_methods_supported' => array( 'header' ),
			'resource_name'            => 'Mantrio, ' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		);
	}

	/**
	 * @return array
	 */
	public static function server() {
		return array(
			'issuer'                                => self::issuer(),
			'authorization_endpoint'                => self::page_url(),
			'token_endpoint'                        => rest_url( Api::SPACE . '/oauth/token' ),
			'registration_endpoint'                 => rest_url( Api::SPACE . '/oauth/register' ),
			'revocation_endpoint'                   => rest_url( Api::SPACE . '/oauth/revoke' ),
			'response_types_supported'              => array( 'code' ),
			'response_modes_supported'              => array( 'query' ),
			'grant_types_supported'                 => array( 'authorization_code', 'refresh_token' ),
			'code_challenge_methods_supported'      => array( 'S256' ),
			'token_endpoint_auth_methods_supported' => array( 'none' ),
			'revocation_endpoint_auth_methods_supported' => array( 'none' ),
			// The second word is for apps that ask for it to stay signed in. Everybody gets a key that can be renewed.
			'scopes_supported'                      => array( self::SCOPE, 'offline_access' ),
			'authorization_response_iss_parameter_supported' => true,
			'client_id_metadata_document_supported' => true,
		);
	}

	/*
	 * Routes.
	 */

	/**
	 * They are open to everybody, because an app has nothing to show yet. What it gets there is worth nothing before an
	 * administrator has agreed.
	 */
	public static function register() {
		$routes = array(
			array( 'GET', '/oauth/resource', 'get_resource' ),
			array( 'GET', '/oauth/.well-known/openid-configuration', 'get_server' ),
			array( 'GET', '/oauth/.well-known/oauth-authorization-server', 'get_server' ),
			array( 'POST', '/oauth/register', 'post_register' ),
			array( 'POST', '/oauth/token', 'post_token' ),
			array( 'POST', '/oauth/revoke', 'post_revoke' ),
		);

		foreach ( $routes as $route ) {
			register_rest_route( Api::SPACE, $route[1], array( 'methods' => $route[0], 'callback' => array( __CLASS__, $route[2] ), 'permission_callback' => array( Agent::class, 'is_on' ) ) );
		}
	}

	/**
	 * @param array $data
	 * @param int   $status
	 * @return \WP_REST_Response
	 */
	private static function answer( $data, $status = 200 ) {
		return new \WP_REST_Response( $data, $status, array( 'Cache-Control' => 'no-store', 'Pragma' => 'no-cache' ) );
	}

	/**
	 * @param string $code
	 * @param string $text
	 * @param int    $status
	 * @return \WP_REST_Response
	 */
	private static function refuse( $code, $text, $status = 400 ) {
		return self::answer( array( 'error' => $code, 'error_description' => $text ), $status );
	}

	public static function get_resource() {
		return self::answer( self::resource() );
	}

	public static function get_server() {
		return self::answer( self::server() );
	}

	/**
	 * An app introduces itself. It gets back what it said, signed. We keep nothing.
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response
	 */
	public static function post_register( $request ) {
		$input = (array) $request->get_json_params();
		$name  = self::name( isset( $input['client_name'] ) ? $input['client_name'] : '' );
		$uris  = isset( $input['redirect_uris'] ) && is_array( $input['redirect_uris'] ) ? array_values( $input['redirect_uris'] ) : array();

		if ( ! $uris || count( $uris ) > 6 || count( array_filter( $uris, array( __CLASS__, 'is_address' ) ) ) !== count( $uris ) ) {
			return self::refuse( 'invalid_redirect_uri', 'Send one to six redirect_uris: https, http on this computer, or the scheme of a known app.' );
		}

		return self::answer(
			array(
				'client_id'                  => self::sign( array( 'n' => $name, 'u' => $uris ) ),
				'client_id_issued_at'        => time(),
				'client_name'                => $name,
				'redirect_uris'              => $uris,
				'grant_types'                => array( 'authorization_code', 'refresh_token' ),
				'response_types'             => array( 'code' ),
				'token_endpoint_auth_method' => 'none',
				'scope'                      => self::SCOPE,
			),
			201
		);
	}

	/**
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response
	 */
	public static function post_token( $request ) {
		$client = self::text( $request['client_id'] );

		if ( 'refresh_token' === $request['grant_type'] ) {
			$pair = Keys::renew( $request['refresh_token'], $client );

			return $pair ? self::pass( $pair ) : self::refuse( 'invalid_grant', 'The connection has ended. Connect again.' );
		}

		if ( 'authorization_code' !== $request['grant_type'] ) {
			return self::refuse( 'unsupported_grant_type', 'Use authorization_code or refresh_token.' );
		}

		$code  = self::text( $request['code'] );
		$name  = self::CODE . hash( 'sha256', $code );
		$grant = '' !== $code ? get_transient( $name ) : null;

		// It counts once, also when what comes with it is wrong. Of two at the same moment only one deletes it.
		if ( ! is_array( $grant ) || ! delete_transient( $name ) ) {
			return self::refuse( 'invalid_grant', 'This code is not valid any more.' );
		}

		$proof = rtrim( strtr( base64_encode( hash( 'sha256', self::text( $request['code_verifier'] ), true ) ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- PKCE.

		if ( $grant['client'] !== $client || $grant['uri'] !== self::text( $request['redirect_uri'] ) || ! hash_equals( $grant['proof'], $proof ) || ( $request['resource'] && ! self::is_ours( $request['resource'] ) ) ) {
			return self::refuse( 'invalid_grant', 'The code belongs to another request.' );
		}

		$pair = Keys::grant( $grant );

		return is_wp_error( $pair ) ? self::refuse( 'invalid_grant', $pair->get_error_message() ) : self::pass( $pair );
	}

	/**
	 * @param string[] $pair
	 * @return \WP_REST_Response
	 */
	private static function pass( $pair ) {
		return self::answer(
			array(
				'access_token'  => $pair['access'],
				'token_type'    => 'Bearer',
				'expires_in'    => Keys::ACCESS,
				'refresh_token' => $pair['refresh'],
				'scope'         => self::SCOPE,
			)
		);
	}

	/**
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response
	 */
	public static function post_revoke( $request ) {
		Keys::revoke( $request['token'], self::text( $request['client_id'] ) );

		return self::answer( new \stdClass() );
	}

	/*
	 * Who an app is.
	 */

	/**
	 * @param mixed $value
	 * @return string
	 */
	private static function text( $value ) {
		return is_string( $value ) ? $value : '';
	}

	/**
	 * A name as an app gives it to itself, without signs nobody sees. Some of them turn the direction of what follows.
	 *
	 * @param mixed $value
	 * @return string
	 */
	private static function name( $value ) {
		return mb_substr( trim( (string) preg_replace( '/[\p{Cc}\p{Cf}\p{Co}\p{Zl}\p{Zp}\x{115F}\x{1160}\x{3164}\x{FFA0}]+/u', '', Text::line( $value ) ) ), 0, 60 );
	}

	/**
	 * @param array $data
	 * @return string
	 */
	private static function sign( $data ) {
		$text = rtrim( strtr( base64_encode( (string) wp_json_encode( $data ) ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- Fits into an address.

		return $text . '.' . substr( hash_hmac( 'sha256', $text, wp_salt( 'auth' ) . 'mantrio-client' ), 0, 40 );
	}

	/**
	 * What an app has said about itself: in the text we signed, or in a file at its own address.
	 *
	 * @param string $id
	 * @return array|null name, uris, host.
	 */
	private static function client( $id ) {
		if ( 0 === strpos( $id, 'https://' ) ) {
			return self::client_file( $id );
		}

		$parts = explode( '.', $id );
		$data  = 2 === count( $parts ) ? json_decode( (string) base64_decode( strtr( $parts[0], '-_', '+/' ) ), true ) : null; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- From sign().

		return is_array( $data ) && isset( $data['n'], $data['u'] ) && hash_equals( self::sign( $data ), $id ) ? array( 'name' => $data['n'], 'uris' => $data['u'], 'host' => '' ) : null;
	}

	/**
	 * @param string $url
	 * @return array|null
	 */
	private static function client_file( $url ) {
		$name  = 'mantrio_client_' . md5( $url );
		$known = get_transient( $name );

		if ( is_array( $known ) ) {
			return $known;
		}

		$parts  = wp_parse_url( $url );
		$answer = ! empty( $parts['host'] ) && self::is_host( $parts['host'] ) && ! empty( $parts['path'] ) && '/' !== $parts['path'] && empty( $parts['fragment'] ) && empty( $parts['user'] ) ? Net::get( $url, array( 'timeout' => 6, 'limit_response_size' => 20000, 'headers' => array( 'Accept' => 'application/json' ) ) ) : null;
		$data   = $answer && ! is_wp_error( $answer ) && 200 === (int) wp_remote_retrieve_response_code( $answer ) ? json_decode( wp_remote_retrieve_body( $answer ), true ) : null;

		if ( ! is_array( $data ) || ! isset( $data['client_id'], $data['redirect_uris'] ) || $data['client_id'] !== $url || ! is_array( $data['redirect_uris'] ) ) {
			return null;
		}

		$client = array(
			'name' => self::name( isset( $data['client_name'] ) ? $data['client_name'] : $parts['host'] ),
			'uris' => array_values( array_filter( $data['redirect_uris'], array( __CLASS__, 'is_address' ) ) ),
			'host' => $parts['host'],
		);
		set_transient( $name, $client, HOUR_IN_SECONDS );

		return $client;
	}

	/**
	 * An address an answer may go to.
	 *
	 * @param mixed $url
	 * @return bool
	 */
	public static function is_address( $url ) {
		if ( ! is_string( $url ) || strlen( $url ) > 400 || preg_match( '/[\s<>"\\\\#]/', $url ) ) {
			return false;
		}

		$parts  = wp_parse_url( $url );
		$scheme = isset( $parts['scheme'] ) ? strtolower( $parts['scheme'] ) : '';

		if ( isset( $parts['user'] ) || empty( $parts['host'] ) || ! self::is_host( $parts['host'] ) ) {
			return false;
		}

		return 'https' === $scheme || ( 'http' === $scheme && self::is_here( $parts['host'] ) ) || in_array( $scheme, self::SCHEMES, true );
	}

	/**
	 * Only plain letters. A name in Cyrillic letters can look like claude.ai and lead elsewhere; written as xn-- it shows.
	 *
	 * @param string $host
	 * @return bool
	 */
	private static function is_host( $host ) {
		return (bool) preg_match( '/^[a-z0-9.\-\[\]:]+$/iD', $host );
	}

	/**
	 * @param string $host
	 * @return bool The computer of the person.
	 */
	private static function is_here( $host ) {
		return in_array( strtolower( $host ), array( 'localhost', '127.0.0.1', '[::1]' ), true );
	}

	/**
	 * A program on a computer takes any free port, everything else has to be the same.
	 *
	 * @param string   $url
	 * @param string[] $uris
	 * @return bool
	 */
	private static function is_known( $url, $uris ) {
		if ( in_array( $url, $uris, true ) ) {
			return true;
		}

		$strip = static function ( $uri ) {
			$parts = wp_parse_url( $uri );

			return isset( $parts['scheme'], $parts['host'] ) && 'http' === $parts['scheme'] && self::is_here( $parts['host'] )
				? $parts['host'] . ( isset( $parts['path'] ) ? $parts['path'] : '' ) . '?' . ( isset( $parts['query'] ) ? $parts['query'] : '' )
				: null;
		};
		$mine  = self::is_address( $url ) ? $strip( $url ) : null;

		return null !== $mine && in_array( $mine, array_map( $strip, $uris ), true );
	}

	/**
	 * @param mixed $url
	 * @return bool Whether an app means the tools of this site.
	 */
	private static function is_ours( $url ) {
		return is_string( $url ) && untrailingslashit( $url ) === untrailingslashit( Agent::url() );
	}

	/*
	 * Pages outside the REST API.
	 */

	/**
	 * The files at the root of the site that apps look for, and the page where people agree.
	 */
	public static function pages() {
		$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '';
		$of   = static function ( $url ) {
			return untrailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) );
		};

		if ( false !== strpos( $path, '/.well-known/' ) ) {
			$files = array(
				'/.well-known/oauth-protected-resource' . $of( Agent::url() )  => 'resource',
				'/.well-known/oauth-authorization-server' . $of( self::issuer() ) => 'server',
				'/.well-known/openid-configuration' . $of( self::issuer() )    => 'server',
			);

			if ( isset( $files[ untrailingslashit( $path ) ] ) ) {
				header( 'Access-Control-Allow-Origin: *' );
				header( 'Cache-Control: no-store' );
				wp_send_json( call_user_func( array( __CLASS__, $files[ untrailingslashit( $path ) ] ) ), 200, JSON_UNESCAPED_SLASHES );
			}

			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification -- Only looks which page is asked for.
		if ( get_option( 'permalink_structure' ) ? untrailingslashit( $path ) === $of( self::page_url() ) : isset( $_GET[ self::PAGE ] ) ) {
			self::page();
			exit;
		}
	}

	/**
	 * Ask the administrator.
	 */
	private static function page() {
		nocache_headers();
		header( 'X-Frame-Options: DENY' );
		header( "Content-Security-Policy: frame-ancestors 'none'" );
		header( 'Referrer-Policy: no-referrer' );

		// phpcs:disable WordPress.Security.NonceVerification -- Each value is checked below, and the answer has a nonce.
		$ask = array();
		foreach ( array( 'client_id', 'redirect_uri', 'response_type', 'code_challenge', 'code_challenge_method', 'state', 'resource' ) as $name ) {
			$ask[ $name ] = isset( $_GET[ $name ] ) && is_string( $_GET[ $name ] ) ? wp_check_invalid_utf8( wp_unslash( $_GET[ $name ] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Compared with what is known, and escaped where it is shown.
		}
		// phpcs:enable

		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( wp_login_url( add_query_arg( array_map( 'rawurlencode', array_filter( $ask ) ), self::page_url() ) ) );
			exit;
		}
		if ( ! Keys::may() ) {
			self::show( __( 'Ask an administrator', 'mantrabrain-starter-sites' ), '<p>' . esc_html__( 'Only an administrator of this site can connect an app. Sign in with such an account and start again in the app.', 'mantrabrain-starter-sites' ) . '</p>', 403 );
		}

		$client = self::client( $ask['client_id'] );

		// Never send anybody to an address the app has not named before.
		if ( ! $client || ! self::is_address( $ask['redirect_uri'] ) || ! self::is_known( $ask['redirect_uri'], $client['uris'] ) ) {
			self::show( __( 'This app cannot be connected', 'mantrabrain-starter-sites' ), '<p>' . esc_html__( 'It did not say correctly who it is. Remove the connection in the app and add it again.', 'mantrabrain-starter-sites' ) . '</p>', 400 );
		}
		// Whatever is wrong is said here. Without a yes of the person nobody is sent on, or this page could be used to lead
		// people from a site they trust to any other.
		if ( 'code' !== $ask['response_type'] || 'S256' !== $ask['code_challenge_method'] || ! preg_match( '/^[A-Za-z0-9_-]{43}$/', $ask['code_challenge'] ) ) {
			self::show( __( 'This app cannot be connected', 'mantrabrain-starter-sites' ), '<p>' . esc_html__( 'It does not sign in the safe way this site asks for. Look for a newer version of the app.', 'mantrabrain-starter-sites' ) . '</p><p class="where"><code dir="ltr">response_type=code, code_challenge_method=S256</code></p>', 400 );
		}
		if ( '' !== $ask['resource'] && ! self::is_ours( $ask['resource'] ) ) {
			self::show( __( 'This app cannot be connected', 'mantrabrain-starter-sites' ), '<p>' . esc_html__( 'It asks for the address of another site. Copy the address from Mantrio, Connect your AI, and add the connection again.', 'mantrabrain-starter-sites' ) . '</p>', 400 );
		}

		if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] ) {
			check_admin_referer( 'mantrio_connect_' . md5( $ask['client_id'] . $ask['redirect_uri'] . $ask['code_challenge'] ) );

			if ( empty( $_POST['allow'] ) ) {
				self::back( $ask, array( 'error' => 'access_denied' ) );
			}

			$reads = isset( $_POST['may'] ) && 'read' === $_POST['may'];
			$code  = wp_generate_password( 48, false );
			set_transient(
				self::CODE . hash( 'sha256', $code ),
				array( 'client' => $ask['client_id'], 'name' => $client['name'], 'uri' => $ask['redirect_uri'], 'proof' => $ask['code_challenge'], 'user' => get_current_user_id(), 'reads' => $reads ),
				5 * MINUTE_IN_SECONDS
			);
			self::back( $ask, array( 'code' => $code ) );
		}

		$host = (string) wp_parse_url( $ask['redirect_uri'], PHP_URL_HOST );
		$name = '' !== $client['name'] ? $client['name'] : $host;
		$list = static function ( $class, $rows ) {
			return '<ul class="' . $class . '"><li>' . implode( '</li><li>', array_map( 'esc_html', array_filter( $rows ) ) ) . '</li></ul>';
		};
		$only = Keys::was_reader( $ask['client_id'] );
		$may  = static function ( $value, $is_on, $title, $text ) {
			return '<label class="may"><input type="radio" name="may" value="' . esc_attr( $value ) . '"' . ( $is_on ? ' checked' : '' ) . '><span><strong>' . esc_html( $title ) . '</strong>' . esc_html( $text ) . '</span></label>';
		};

		self::show(
			/* translators: %s: name of an app such as Claude */
			sprintf( __( 'Let %s work in your studio?', 'mantrabrain-starter-sites' ), $name ),
			/* translators: 1: name of the website, 2: name of a person */
			'<p>' . esc_html( sprintf( __( 'On %1$s, in the name of %2$s.', 'mantrabrain-starter-sites' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), wp_get_current_user()->display_name ) ) . '</p>'
			. ( '' !== $client['name'] ? '<p>' . esc_html__( 'The app has chosen this name itself.', 'mantrabrain-starter-sites' ) . '</p>' : '' )
			. '<h2>' . esc_html__( 'It can see', 'mantrabrain-starter-sites' ) . '</h2>'
			. $list( 'yes', array( __( 'The websites in the studio, with facts such as your phone number, and the notes of your guests', 'mantrabrain-starter-sites' ), __( 'The pages and products of your live site, also private ones and those with a password', 'mantrabrain-starter-sites' ), __( 'The photos in your media library', 'mantrabrain-starter-sites' ), __( 'The articles of your blog, also drafts and private ones', 'mantrabrain-starter-sites' ), __( 'For a checkup: which plugins and themes need an update, and how many messages are unread', 'mantrabrain-starter-sites' ), 'woocommerce' === Shop::active() ? __( 'Sums of your shop, such as revenue and best products, but no single order and no customer', 'mantrabrain-starter-sites' ) : '' ) )
			. '<form method="post">' . wp_nonce_field( 'mantrio_connect_' . md5( $ask['client_id'] . $ask['redirect_uri'] . $ask['code_challenge'] ), '_wpnonce', false, false )
			. '<fieldset><legend>' . esc_html__( 'What may it do?', 'mantrabrain-starter-sites' ) . '</legend>'
			. $may( 'write', ! $only, __( 'Prepare drafts', 'mantrabrain-starter-sites' ), __( 'Build and change websites in the studio, add photos, write drafts of articles and products, propose changes to what is live, and make a link that shows a draft to others.', 'mantrabrain-starter-sites' ) )
			. $may( 'read', $only, __( 'Only read', 'mantrabrain-starter-sites' ), __( 'Look at everything above and give advice. It changes nothing.', 'mantrabrain-starter-sites' ) )
			. '</fieldset>'
			. '<h2>' . esc_html__( 'It can never', 'mantrabrain-starter-sites' ) . '</h2>'
			. $list( 'no', array( __( 'Launch or publish anything. You do that yourself', 'mantrabrain-starter-sites' ), __( 'Delete a website, or touch users, plugins, settings, customers and orders', 'mantrabrain-starter-sites' ), __( 'Read the messages people sent you', 'mantrabrain-starter-sites' ) ) )
			. '<p class="where">' . ( self::is_here( $host )
				? esc_html__( 'The app runs on this computer. Agree only if you have just started this yourself.', 'mantrabrain-starter-sites' )
				/* translators: %s: address such as claude.ai */
				: sprintf( esc_html__( 'You go back to %s afterwards. Agree only if you have just started this there yourself.', 'mantrabrain-starter-sites' ), '<strong>' . esc_html( $host ) . '</strong>' ) ) . '</p>'
			. '<div class="act"><button name="allow" value="1">' . esc_html__( 'Allow', 'mantrabrain-starter-sites' ) . '</button><button name="allow" value="" class="plain">' . esc_html__( 'Cancel', 'mantrabrain-starter-sites' ) . '</button></div></form>'
		);
	}

	/**
	 * Back to the app.
	 *
	 * @param string[] $ask
	 * @param string[] $say
	 */
	private static function back( $ask, $say ) {
		$say['iss'] = self::issuer();

		if ( '' !== $ask['state'] ) {
			$say['state'] = $ask['state'];
		}

		// Not wp_redirect(): it takes signs out that belong to the state. The address was checked, and the rest is encoded.
		header( 'Location: ' . $ask['redirect_uri'] . ( false === strpos( $ask['redirect_uri'], '?' ) ? '?' : '&' ) . http_build_query( $say, '', '&', PHP_QUERY_RFC3986 ), true, 302 );
		exit;
	}

	/**
	 * @param string $title
	 * @param string $html
	 * @param int    $status
	 */
	private static function show( $title, $html, $status = 200 ) {
		status_header( $status );
		header( 'Content-Type: text/html; charset=utf-8' );
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<title><?php echo esc_html( $title ); ?></title>
<style>
:root{color-scheme:light dark;--ground:#f4f6f5;--card:#fff;--ink:#17201c;--soft:#55625b;--line:#dbe2de;--accent:#0f7a55;--on:#fff;--bad:#a5341f}
@media(prefers-color-scheme:dark){:root{--ground:#101613;--card:#18201c;--ink:#eef3f0;--soft:#a5b2ab;--line:#2c3832;--accent:#5fcb9f;--on:#0b1410;--bad:#ff9c86}}
*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:var(--ground);color:var(--ink);font:400 16px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
main{width:100%;max-width:480px;padding:32px;background:var(--card);border:1px solid var(--line);border-radius:16px}
h1{margin:0 0 8px;font-size:24px;line-height:1.25}h2{margin:24px 0 8px;font-size:14px;font-weight:600}p{margin:0;color:var(--soft)}
ul{margin:0;padding:0;list-style:none}li{position:relative;padding:4px 0;padding-inline-start:28px}li::before{position:absolute;inset-inline-start:4px;font-weight:700}.yes li::before{content:"✓";color:var(--accent)}.no li::before{content:"×";color:var(--bad)}
.where{margin-top:24px;padding-top:16px;border-top:1px solid var(--line);font-size:14px}.where strong{color:var(--ink)}@media(max-width:400px){body{padding:12px}main{padding:20px}}
fieldset{margin:24px 0 0;padding:0;border:0}legend{padding:0 0 8px;font-size:14px;font-weight:600}.may{display:flex;gap:12px;padding:12px;border:1px solid var(--line);border-radius:10px;cursor:pointer}.may+.may{margin-top:8px}.may:has(:checked){border-color:var(--accent)}.may input{flex:none;width:18px;height:18px;margin:3px 0 0;accent-color:var(--accent)}.may strong{display:block}.may span{font-size:14px;color:var(--soft)}.may strong{font-size:16px;color:var(--ink)}.may input:focus-visible{outline:3px solid var(--accent);outline-offset:2px}
.act{display:flex;flex-wrap:wrap;gap:12px;margin-top:20px}h1,p,li{overflow-wrap:anywhere}button{min-height:44px;padding:0 24px;border:1px solid var(--accent);border-radius:8px;background:var(--accent);color:var(--on);font:inherit;font-weight:600;cursor:pointer}.plain{background:none;border-color:var(--line);color:var(--ink)}button:focus-visible{outline:3px solid var(--accent);outline-offset:2px}
</style>
</head>
<body><main><h1><?php echo esc_html( $title ); ?></h1><?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped by page(). ?></main></body>
</html>
		<?php
		exit;
	}
}
