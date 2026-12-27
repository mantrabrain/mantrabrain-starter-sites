<?php
/**
 * What every AI provider has to offer. Extend this class to add one; see docs/ai-providers.md.
 *
 * @package Blocklify
 */

namespace Blocklify\Ai;

use Blocklify\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Provider class.
 */
abstract class Provider {

	/**
	 * Name for people.
	 *
	 * @return string
	 */
	abstract public function label();

	/**
	 * Models the account can use, from the provider itself.
	 *
	 * @return string[]|\WP_Error id => name.
	 */
	abstract public function models();

	/**
	 * Ask for an answer that follows a JSON schema.
	 *
	 * @param string $system Instructions.
	 * @param string $prompt
	 * @param array  $schema JSON schema; every object names all its properties as required.
	 * @param string $model
	 * @return array|\WP_Error text (JSON), in, out (tokens).
	 */
	abstract public function ask( $system, $prompt, $schema, $model );

	/**
	 * Model used until the owner chooses one.
	 *
	 * @return string
	 */
	public function default_model() {
		return '';
	}

	/**
	 * @return bool
	 */
	public function needs_key() {
		return true;
	}

	/**
	 * @return bool
	 */
	public function needs_url() {
		return false;
	}

	/**
	 * Where to get a key.
	 *
	 * @return string
	 */
	public function key_url() {
		return '';
	}

	/**
	 * Sentence for the settings.
	 *
	 * @return string
	 */
	public function help() {
		return '';
	}

	/**
	 * Whether it can be offered on this site.
	 *
	 * @return bool
	 */
	public function is_available() {
		return true;
	}

	/**
	 * @return string
	 */
	protected function key() {
		return Keys::get( Providers::id_of( $this ) );
	}

	/**
	 * Send a request and read the JSON answer. Errors come back in words the owner can act on.
	 *
	 * @param string     $method
	 * @param string     $url
	 * @param string[]   $headers
	 * @param array|null $body
	 * @return array|\WP_Error
	 */
	protected function request( $method, $url, $headers, $body = null ) {
		$args = array(
			'method'      => $method,
			'timeout'     => $body ? 170 : 20,
			'redirection' => 0,
			'headers'     => array_merge( array( 'content-type' => 'application/json' ), $headers ),
		);

		if ( $body ) {
			$args['body'] = wp_json_encode( $body );
		}

		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			if ( preg_match( '/timed? ?out/i', $response->get_error_message() ) ) {
				/* translators: %s: name of an AI provider */
				return new \WP_Error( 'ai_timeout', sprintf( __( '%s took too long to answer. Try again, ask for less at once, or choose a faster model in the settings.', 'mantrabrain-starter-sites' ), $this->label() ), array( 'status' => 504 ) );
			}

			/* translators: 1: name of an AI provider, 2: error */
			return new \WP_Error( 'ai_connection', sprintf( __( '%1$s could not be reached: %2$s', 'mantrabrain-starter-sites' ), $this->label(), $response->get_error_message() ), array( 'status' => 502 ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $code >= 200 && $code < 300 && is_array( $data ) ) {
			return $data;
		}

		if ( $code >= 200 && $code < 300 ) {
			/* translators: %s: name of an AI provider */
			return new \WP_Error( 'ai_provider', sprintf( __( '%s gave an answer that is not from an AI service. Check the address in the settings.', 'mantrabrain-starter-sites' ), $this->label() ), array( 'status' => 502 ) );
		}

		$said = '';
		foreach ( array( array( 'error', 'message' ), array( 0, 'error', 'message' ), array( 'message' ), array( 'error' ) ) as $path ) {
			$value = _wp_array_get( is_array( $data ) ? $data : array(), $path );
			if ( is_string( $value ) && '' !== $value ) {
				$said = mb_substr( sanitize_text_field( $value ), 0, 300 );
				break;
			}
		}

		// Some services repeat the key they were sent.
		$key  = $this->needs_key() || $this->needs_url() ? $this->key() : '';
		$said = $key ? str_replace( $key, '••••', $said ) : $said;
		$name = $this->label();

		switch ( $code ) {
			case 401:
			case 403:
				/* translators: %s: name of an AI provider */
				$text = sprintf( __( '%s does not accept the key, or the key may not use this model. An administrator can change both in the settings.', 'mantrabrain-starter-sites' ), $name );
				break;
			case 402:
				/* translators: %s: name of an AI provider */
				$text = sprintf( __( 'Your account at %s has no credit left. Add some there, then try again.', 'mantrabrain-starter-sites' ), $name );
				break;
			case 404:
				/* translators: %s: name of an AI provider */
				$text = sprintf( __( '%s does not know this model or address. Choose another model in the settings.', 'mantrabrain-starter-sites' ), $name );
				break;
			case 429:
				// Seconds, or the time when to come back.
				$wait = (string) wp_remote_retrieve_header( $response, 'retry-after' );
				$wait = is_numeric( $wait ) ? (int) ceil( (float) $wait ) : ( $wait ? max( 0, (int) strtotime( $wait ) - time() ) : 0 );
				$text = $wait
					/* translators: 1: name of an AI provider, 2: seconds */
					? sprintf( __( '%1$s asks for a pause. Try again in %2$d seconds.', 'mantrabrain-starter-sites' ), $name, $wait )
					/* translators: %s: name of an AI provider */
					: sprintf( __( '%s has reached a limit for your account. Wait a little, or check the limits of your account.', 'mantrabrain-starter-sites' ), $name );

				return new \WP_Error( 'ai_rate_limit', trim( $text . ' ' . $said ), array( 'status' => 429, 'retry_after' => $wait ) );
			case 500:
			case 502:
			case 503:
			case 504:
			case 529:
				/* translators: %s: name of an AI provider */
				$text = sprintf( __( '%s is overloaded or has a fault right now. Try again in a minute.', 'mantrabrain-starter-sites' ), $name );
				break;
			default:
				/* translators: 1: name of an AI provider, 2: HTTP status code */
				$text = sprintf( __( '%1$s answered with error %2$d.', 'mantrabrain-starter-sites' ), $name, $code );
		}

		return new \WP_Error( 'ai_provider', trim( $text . ' ' . $said ), array( 'status' => 502, 'code' => $code ) );
	}

	/**
	 * @param string $reason
	 * @return \WP_Error
	 */
	protected function stopped( $reason ) {
		if ( 'length' === $reason ) {
			return new \WP_Error( 'ai_too_long', __( 'The answer became too long and was cut off. Ask for less at once.', 'mantrabrain-starter-sites' ), array( 'status' => 502 ) );
		}
		if ( 'refusal' === $reason ) {
			return new \WP_Error( 'ai_refusal', __( 'The AI declined this request. Try to say it in other words.', 'mantrabrain-starter-sites' ), array( 'status' => 422 ) );
		}

		return new \WP_Error( 'ai_empty', __( 'The AI gave no usable answer. Try again.', 'mantrabrain-starter-sites' ), array( 'status' => 502 ) );
	}

	/**
	 * Own address of the provider, from the settings.
	 *
	 * @return string
	 */
	protected function base_url() {
		return untrailingslashit( (string) Settings::get( 'ai_base_url' ) );
	}
}
