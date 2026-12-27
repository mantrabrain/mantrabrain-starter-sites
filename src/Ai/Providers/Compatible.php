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

	/**
	 * How the answer is asked for now.
	 *
	 * @var string
	 */
	private $way = 'json_schema';

	public function label() {
		return __( 'Other service (OpenAI-compatible)', 'mantrabrain-starter-sites' );
	}

	public function help() {
		return __( 'For gateways and for models on a server of your own. The address ends with /v1 in most cases. The key can stay empty if the service needs none.', 'mantrabrain-starter-sites' );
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

	/**
	 * Services know different ways to ask for JSON. The strictest comes first, because small models need it. What a service
	 * turns away is not tried again for a week.
	 */
	public function ask( $system, $prompt, $schema, $model ) {
		$ways   = array( 'json_schema', 'json_object', 'none' );
		$memory = 'blocklify_ai_json_' . md5( $this->url() . '|' . $model );
		$known  = get_transient( $memory );
		$known  = in_array( $known, $ways, true ) ? $known : 'json_schema';
		$answer = null;

		foreach ( array_unique( array_merge( array( $known ), $ways ) ) as $way ) {
			$this->way = $way;
			$answer    = parent::ask( $system, $prompt, $schema, $model );

			if ( ! is_wp_error( $answer ) ) {
				if ( $way !== $known ) {
					set_transient( $memory, $way, WEEK_IN_SECONDS );
				}
				break;
			}
			$data = $answer->get_error_data();
			if ( ! isset( $data['code'] ) || ! in_array( $data['code'], array( 400, 415, 422, 501 ), true ) ) {
				break;
			}
		}

		return $answer;
	}

	protected function format( $schema ) {
		return 'json_schema' === $this->way ? parent::format( $schema ) : ( 'none' === $this->way ? array() : array( 'type' => 'json_object' ) );
	}
}
