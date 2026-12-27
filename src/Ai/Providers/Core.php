<?php
/**
 * The AI client of WordPress itself (7.0 and newer), with the provider chosen under Settings > Connectors.
 *
 * @package Blocklify
 */

namespace Blocklify\Ai\Providers;

use Blocklify\Ai\Provider;

defined( 'ABSPATH' ) || exit;

/**
 * Core class.
 */
final class Core extends Provider {

	public function label() {
		return __( 'WordPress connectors', 'mantrabrain-starter-sites' );
	}

	public function help() {
		return $this->works()
			? __( 'Uses the AI service that is connected to this WordPress under Settings > Connectors. No key is needed here.', 'mantrabrain-starter-sites' )
			: __( 'No AI service that can write text is connected to this WordPress yet. Connect one under Settings > Connectors.', 'mantrabrain-starter-sites' );
	}

	public function key_url() {
		return admin_url( 'options-connectors.php' );
	}

	public function needs_key() {
		return false;
	}

	public function is_available() {
		return function_exists( 'wp_ai_client_prompt' ) && function_exists( 'wp_supports_ai' ) && wp_supports_ai();
	}

	/**
	 * @return bool
	 */
	public function works() {
		static $works = null;

		if ( null === $works ) {
			try {
				$works = $this->is_available() && true === wp_ai_client_prompt( 'Hello' )->is_supported_for_text_generation();
			} catch ( \Throwable $error ) {
				$works = false;
			}
		}

		return $works;
	}

	public function models() {
		return $this->works() ? array() : new \WP_Error( 'ai_not_connected', $this->help(), array( 'status' => 409 ) );
	}

	public function ask( $system, $prompt, $schema, $model ) {
		if ( ! $this->works() ) {
			return $this->models();
		}

		try {
			$result = wp_ai_client_prompt( $prompt )->using_system_instruction( $system )->using_max_tokens( 16000 )->as_json_response( $schema )->generate_text_result();

			if ( is_wp_error( $result ) ) {
				return new \WP_Error( 'ai_provider', $result->get_error_message(), array( 'status' => 502 ) );
			}

			$usage = $result->getTokenUsage();

			return array(
				'text' => $result->toText(),
				'in'   => $usage->getPromptTokens(),
				'out'  => $usage->getCompletionTokens(),
			);
		} catch ( \Throwable $error ) {
			return new \WP_Error( 'ai_provider', $error->getMessage(), array( 'status' => 502 ) );
		}
	}
}
