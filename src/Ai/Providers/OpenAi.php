<?php
/**
 * OpenAI, over the Chat Completions API.
 *
 * @package Blocklify
 */

namespace Blocklify\Ai\Providers;

use Blocklify\Ai\Provider;

defined( 'ABSPATH' ) || exit;

/**
 * OpenAi class.
 */
class OpenAi extends Provider {

	public function label() {
		return 'OpenAI';
	}

	public function key_url() {
		return 'https://platform.openai.com/api-keys';
	}

	/**
	 * @return string
	 */
	protected function url() {
		return 'https://api.openai.com/v1';
	}

	/**
	 * How to ask for JSON.
	 *
	 * @param array $schema
	 * @return array
	 */
	protected function format( $schema ) {
		return array(
			'type'        => 'json_schema',
			'json_schema' => array(
				'name'   => 'answer',
				'strict' => true,
				'schema' => $schema,
			),
		);
	}

	/**
	 * @return string[]
	 */
	protected function headers() {
		$key = $this->key();

		return $key ? array( 'authorization' => 'Bearer ' . $key ) : array();
	}

	public function models() {
		$data = $this->request( 'GET', $this->url() . '/models', $this->headers() );

		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$list = array();
		foreach ( isset( $data['data'] ) ? $data['data'] : array() as $model ) {
			// Models for speech, pictures and search vectors cannot write a page.
			if ( ! empty( $model['id'] ) && is_string( $model['id'] ) && ! preg_match( '/embed|whisper|tts|audio|realtime|image|dall|moderation|transcribe|sora|davinci|babbage/i', $model['id'] ) ) {
				$list[ $model['id'] ] = $model['id'];
			}
		}
		ksort( $list );

		return $list;
	}

	public function ask( $system, $prompt, $schema, $model ) {
		$data = $this->request(
			'POST',
			$this->url() . '/chat/completions',
			$this->headers(),
			array_filter(
				array(
					'model'           => $model,
					'messages'        => array(
						array( 'role' => 'system', 'content' => $system . "\n\nAnswer with one JSON object that follows this JSON schema:\n" . wp_json_encode( $schema ) ),
						array( 'role' => 'user', 'content' => $prompt ),
					),
					'response_format' => $this->format( $schema ),
				)
			)
		);

		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$choice = isset( $data['choices'][0] ) ? $data['choices'][0] : array();

		if ( ! empty( $choice['message']['refusal'] ) || ( isset( $choice['finish_reason'] ) && 'content_filter' === $choice['finish_reason'] ) ) {
			return $this->stopped( 'refusal' );
		}
		if ( isset( $choice['finish_reason'] ) && 'length' === $choice['finish_reason'] ) {
			return $this->stopped( 'length' );
		}

		return array(
			'text' => isset( $choice['message']['content'] ) && is_string( $choice['message']['content'] ) ? $choice['message']['content'] : '',
			'in'   => isset( $data['usage']['prompt_tokens'] ) ? (int) $data['usage']['prompt_tokens'] : 0,
			'out'  => isset( $data['usage']['completion_tokens'] ) ? (int) $data['usage']['completion_tokens'] : 0,
		);
	}
}
