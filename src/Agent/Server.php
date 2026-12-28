<?php
/**
 * Speaks MCP, the language in which AI apps use the tools of a program. One address, JSON over POST.
 *
 * It knows the way that begins with "initialize" and the one of 2026-07-28, in which every request stands for itself.
 * Nothing is kept between two requests.
 *
 * @package Mantrio
 */

namespace Mantrio\Agent;

use Mantrio\Rest\Api;

defined( 'ABSPATH' ) || exit;

/**
 * Server class.
 */
final class Server {

	const OLD   = array( '2025-11-25', '2025-06-18', '2025-03-26', '2024-11-05' );
	const NEW   = '2026-07-28';
	const META  = 'io.modelcontextprotocol/';
	const LARGE = 1000000;

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'rest_api_init', array( __CLASS__, 'register' ) );
		// Some plugins close the REST API for everybody who is not signed in. Whoever has a secret of ours is.
		add_filter( 'rest_authentication_errors', array( __CLASS__, 'open' ), PHP_INT_MAX );
		add_filter( 'rest_post_dispatch', array( __CLASS__, 'point' ), 10, 3 );
	}

	/**
	 * The one route. Being signed in to WordPress is not enough for it: a page elsewhere could use that.
	 */
	public static function register() {
		foreach ( array( 'POST' => 'answer', 'GET' => 'only_post', 'DELETE' => 'only_post' ) as $method => $function ) {
			register_rest_route( Api::SPACE, '/mcp', array( 'methods' => $method, 'callback' => array( __CLASS__, $function ), 'permission_callback' => array( __CLASS__, 'may' ) ) );
		}
	}

	/**
	 * The secret of a request. Some servers take the usual header away, so there is a second one.
	 *
	 * @param \WP_REST_Request|null $request
	 * @return string
	 */
	private static function secret( $request = null ) {
		$found = $request ? array( $request->get_header( 'authorization' ), $request->get_header( 'x_mantrio_key' ) ) : array();

		foreach ( array( 'HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION', 'HTTP_X_MANTRIO_KEY' ) as $name ) {
			$found[] = isset( $_SERVER[ $name ] ) ? sanitize_text_field( wp_unslash( $_SERVER[ $name ] ) ) : '';
		}

		foreach ( $found as $value ) {
			$value = trim( preg_replace( '/^Bearer\s+/i', '', (string) $value ) );

			if ( 0 === strpos( $value, 'mantrio_' ) ) {
				return $value;
			}
		}

		return '';
	}

	/**
	 * @param mixed $result
	 * @return mixed
	 */
	public static function open( $result ) {
		// The route WordPress is about to run, and not what stands somewhere in the address.
		$route = isset( $GLOBALS['wp']->query_vars['rest_route'] ) ? untrailingslashit( (string) $GLOBALS['wp']->query_vars['rest_route'] ) : '';

		if ( '/' . Api::SPACE . '/mcp' === $route && Keys::enter( self::secret() ) ) {
			return true;
		}

		// Signing in begins without a secret. These routes ask for no user and do not look at one.
		if ( is_wp_error( $result ) && in_array( $route, array_map( array( OAuth::class, 'route' ), OAuth::ROUTES ), true ) ) {
			wp_set_current_user( 0 );

			return true;
		}

		return $result;
	}

	/**
	 * @param \WP_REST_Request $request
	 * @return true|\WP_Error
	 */
	public static function may( $request ) {
		$origin = (string) $request->get_header( 'origin' );

		if ( '' !== $origin && ! self::is_friend( $origin ) ) {
			return new \WP_Error( 'mantrio_origin', 'Requests from this website are not accepted.', array( 'status' => 403 ) );
		}
		if ( ! Agent::is_on() || ! Keys::enter( self::secret( $request ) ) ) {
			return new \WP_Error( 'mantrio_key', 'This needs a connection. Sign in, or use a key from Mantrio, Connect your AI.', array( 'status' => 401 ) );
		}
		if ( ! Keys::may() ) {
			return new \WP_Error( 'mantrio_user', 'The person who has connected this app is no administrator any more.', array( 'status' => 403 ) );
		}

		return true;
	}

	/**
	 * @param string $origin
	 * @return bool
	 */
	private static function is_friend( $origin ) {
		$host = strtolower( (string) wp_parse_url( $origin, PHP_URL_HOST ) );

		/**
		 * Filters the hosts whose pages may talk to the tools from a browser. Apps that are no web page send no origin.
		 *
		 * @param string[] $hosts
		 */
		return in_array( $host, (array) apply_filters( 'mantrio_agent_origins', array( strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ), 'claude.ai', 'chatgpt.com', 'localhost', '127.0.0.1' ) ), true );
	}

	/**
	 * Tell an app that is not connected yet where it can ask.
	 *
	 * @param \WP_HTTP_Response $response
	 * @param \WP_REST_Server   $server
	 * @param \WP_REST_Request  $request
	 * @return \WP_HTTP_Response
	 */
	public static function point( $response, $server, $request ) {
		if ( '/' . Api::SPACE . '/mcp' === untrailingslashit( $request->get_route() ) ) {
			$response->header( 'Cache-Control', 'no-store' );

			if ( 401 === $response->get_status() ) {
				$response->header( 'WWW-Authenticate', 'Bearer resource_metadata="' . OAuth::resource_url() . '", scope="' . OAuth::SCOPE . '"' . ( self::secret( $request ) ? ', error="invalid_token"' : '' ) );
			}
		}

		return $response;
	}

	/**
	 * @return \WP_REST_Response
	 */
	public static function only_post() {
		return new \WP_REST_Response( array( 'message' => 'Send requests with POST.' ), 405, array( 'Allow' => 'POST' ) );
	}

	/*
	 * Requests.
	 */

	/**
	 * @param mixed  $id
	 * @param int    $code
	 * @param string $text
	 * @param int    $status
	 * @param array  $data
	 * @return \WP_REST_Response
	 */
	private static function fail( $id, $code, $text, $status = 200, $data = array() ) {
		return new \WP_REST_Response( array( 'jsonrpc' => '2.0', 'id' => $id, 'error' => array( 'code' => $code, 'message' => $text ) + ( $data ? array( 'data' => $data ) : array() ) ), $status );
	}

	/**
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response
	 */
	public static function answer( $request ) {
		$body = $request->get_body();
		$ask  = strlen( $body ) <= self::LARGE ? json_decode( $body, true ) : null;

		if ( ! is_array( $ask ) || ! isset( $ask['method'] ) || ! is_string( $ask['method'] ) ) {
			// An answer to a question we never asked, or several requests in one, which no app needs.
			return self::fail( null, -32600, 'Send one JSON-RPC request.', 400 );
		}

		$id     = isset( $ask['id'] ) && ( is_string( $ask['id'] ) || is_int( $ask['id'] ) ) ? $ask['id'] : null;
		$params = isset( $ask['params'] ) && is_array( $ask['params'] ) ? $ask['params'] : array();

		if ( null === $id ) {
			return new \WP_REST_Response( null, 202 );
		}

		$meta    = isset( $params['_meta'] ) && is_array( $params['_meta'] ) ? $params['_meta'] : array();
		$header  = (string) $request->get_header( 'mcp_protocol_version' );
		$version = isset( $meta[ self::META . 'protocolVersion' ] ) ? (string) $meta[ self::META . 'protocolVersion' ] : '';
		$is_new  = '' !== $version || 'server/discover' === $ask['method'] || ( '' !== $header && ! in_array( $header, self::OLD, true ) );

		if ( $is_new && 'initialize' !== $ask['method'] ) {
			$wrong = self::check( $request, $ask, $params, $header, $version, $id );

			if ( $wrong ) {
				return $wrong;
			}
		} else {
			$is_new = false;
		}

		$result = self::run( $ask['method'], $params, $is_new );

		if ( null === $result ) {
			return self::fail( $id, -32601, 'There is no such method: ' . sanitize_text_field( $ask['method'] ), $is_new ? 404 : 200 );
		}
		if ( is_wp_error( $result ) ) {
			return self::fail( $id, -32602, $result->get_error_message(), $is_new ? 400 : 200 );
		}
		if ( $is_new ) {
			$result = array( 'resultType' => 'complete' ) + $result;
		}

		return new \WP_REST_Response( array( 'jsonrpc' => '2.0', 'id' => $id, 'result' => $result ? $result : new \stdClass() ), 200 );
	}

	/**
	 * What the new way asks of each request.
	 *
	 * @param \WP_REST_Request $request
	 * @param array            $ask
	 * @param array            $params
	 * @param string           $header
	 * @param string           $version
	 * @param string|int       $id
	 * @return \WP_REST_Response|null
	 */
	private static function check( $request, $ask, $params, $header, $version, $id ) {
		$asked = '' !== $version ? $version : $header;

		// Two different versions in one request are a mistake of their own, whether or not one of them is known.
		if ( '' !== $version && '' !== $header && $header !== $version ) {
			return self::fail( $id, -32020, 'The header MCP-Protocol-Version has to say the same as _meta.', 400 );
		}
		if ( '' !== $asked && self::NEW !== $asked ) {
			return self::fail( $id, -32022, 'This version of the protocol is not known here.', 400, array( 'supported' => array_merge( array( self::NEW ), self::OLD ), 'requested' => $asked ) );
		}
		if ( '' === $version ) {
			return self::fail( $id, -32602, 'The request does not say its protocol version in _meta.', 400 );
		}
		if ( ! isset( $params['_meta'][ self::META . 'clientCapabilities' ] ) || ! is_array( $params['_meta'][ self::META . 'clientCapabilities' ] ) ) {
			return self::fail( $id, -32602, 'The request does not say in _meta what the app can do (clientCapabilities).', 400 );
		}

		$by   = 'resources/read' === $ask['method'] ? 'uri' : ( in_array( $ask['method'], array( 'tools/call', 'prompts/get' ), true ) ? 'name' : '' );
		$name = '' !== $by && isset( $params[ $by ] ) && is_string( $params[ $by ] ) ? $params[ $by ] : '';

		if ( $header !== $version || (string) $request->get_header( 'mcp_method' ) !== $ask['method'] || ( '' !== $name && (string) $request->get_header( 'mcp_name' ) !== $name ) ) {
			return self::fail( $id, -32020, 'The headers MCP-Protocol-Version, Mcp-Method and Mcp-Name have to say the same as the request.', 400 );
		}

		return null;
	}

	/**
	 * @param string $method
	 * @param array  $params
	 * @param bool   $is_new
	 * @return array|\WP_Error|null
	 */
	private static function run( $method, $params, $is_new ) {
		$info  = array( 'name' => 'mantrio', 'title' => 'Mantrio', 'version' => MANTRIO_VERSION );
		$can   = array( 'tools' => new \stdClass(), 'prompts' => new \stdClass(), 'resources' => new \stdClass(), 'extensions' => array( App::EXTENSION => new \stdClass() ) );
		$fresh = $is_new ? array( 'ttlMs' => 300000, 'cacheScope' => 'private' ) : array();

		switch ( $method ) {
			case 'initialize':
				$asked = isset( $params['protocolVersion'] ) ? $params['protocolVersion'] : '';

				return array( 'protocolVersion' => in_array( $asked, self::OLD, true ) ? $asked : self::OLD[0], 'capabilities' => $can, 'serverInfo' => $info, 'instructions' => Guide::start() );

			case 'server/discover':
				return array( 'supportedVersions' => array_merge( array( self::NEW ), self::OLD ), 'capabilities' => $can, 'instructions' => Guide::start(), '_meta' => array( self::META . 'serverInfo' => $info ) ) + $fresh;

			case 'ping':
				return $is_new ? null : array();

			case 'tools/list':
				return array( 'tools' => array_values( array_map( array( __CLASS__, 'tool' ), Tools::open(), array_keys( Tools::open() ) ) ) ) + $fresh;

			case 'tools/call':
				$name = isset( $params['name'] ) && is_string( $params['name'] ) ? $params['name'] : '';

				if ( ! isset( Tools::all()[ $name ] ) ) {
					return Tools::no_tool( $name );
				}

				Look::busy();

				$done = Tools::run( $name, isset( $params['arguments'] ) && is_array( $params['arguments'] ) ? $params['arguments'] : array() );
				$more = array();

				// Pictures go beside the text and not into it.
				if ( is_array( $done ) && isset( $done['_pictures'] ) ) {
					foreach ( $done['_pictures'] as $picture ) {
						$more[] = array( 'type' => 'image', 'mimeType' => $picture[0], 'data' => $picture[1] );
					}
					unset( $done['_pictures'] );
				}

				$data = is_array( $done ) && isset( $done['_data'] ) ? array( 'structuredContent' => $done['_data'] ) : array();
				if ( $data ) {
					unset( $done['_data'] );
				}

				$text = is_wp_error( $done ) ? $done->get_error_message() : (string) wp_json_encode( $done, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );

				return array( 'content' => array_merge( array( array( 'type' => 'text', 'text' => $text ) ), $more ), 'isError' => is_wp_error( $done ) ) + $data;

			case 'resources/list':
				return array( 'resources' => App::resources() ) + $fresh;

			case 'resources/templates/list':
				return array( 'resourceTemplates' => array() ) + $fresh;

			case 'resources/read':
				$found = App::read( isset( $params['uri'] ) && is_string( $params['uri'] ) ? $params['uri'] : '' );

				return is_wp_error( $found ) ? $found : array( 'contents' => array( $found ) ) + $fresh;

			case 'prompts/list':
				$list = array();
				foreach ( Guide::prompts() as $name => $prompt ) {
					$list[] = array( 'name' => $name, 'title' => $prompt[0], 'description' => $prompt[1] );
				}

				return array( 'prompts' => $list ) + $fresh;

			case 'prompts/get':
				$name = isset( $params['name'] ) && is_string( $params['name'] ) ? $params['name'] : '';
				$all  = Guide::prompts();

				return isset( $all[ $name ] )
					? array( 'description' => $all[ $name ][1], 'messages' => array( array( 'role' => 'user', 'content' => array( 'type' => 'text', 'text' => $all[ $name ][2] ) ) ) )
					: new \WP_Error( 'no_prompt', 'There is no prompt with this name.' );
		}

		return null;
	}

	/**
	 * @param array  $tool
	 * @param string $name
	 * @return array
	 */
	private static function tool( $tool, $name ) {
		return array(
			'name'        => $name,
			'title'       => $tool['title'],
			'description' => $tool['about'],
			'inputSchema' => Tools::schema( $tool ),
			'annotations' => array(
				'title'           => $tool['title'],
				'readOnlyHint'    => ! empty( $tool['reads'] ),
				'destructiveHint' => ! empty( $tool['removes'] ),
				'idempotentHint'  => ! empty( $tool['reads'] ),
				'openWorldHint'   => ! empty( $tool['web'] ),
			),
		) + ( empty( $tool['ui'] ) ? array() : array( '_meta' => array( 'ui' => $tool['ui'] ) ) );
	}
}
