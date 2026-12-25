<?php
/**
 * Any service that speaks the same language as OpenAI: a gateway, or a model on a server of your own.
 *
 * @package Blocklify
 */

namespace Blocklify\Ai\Providers;

defined( 'ABSPATH' ) || exit;

/**
 * Compatible class.
 */
final class Compatible extends OpenAi {

	public function label() {
		return __( 'Other service (OpenAI-compatible)', 'blocklify-ai' );
	}

	public function help() {
		return __( 'For gateways and for models on a server of your own. The address ends with /v1 in most cases. The key can stay empty if the service needs none.', 'blocklify-ai' );
	}

	public function key_url() {
		return '';
	}

	public function needs_key() {
		return false;
	}

	public function needs_url() {
		return true;
	}

	protected function url() {
		return $this->base_url();
	}

	protected function format( $schema ) {
		return array( 'type' => 'json_object' );
	}
}
