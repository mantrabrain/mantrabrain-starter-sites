<?php
/**
 * Claude, over the Messages API.
 *
 * @package Blocklify
 */

namespace Blocklify\Ai\Providers;

use Blocklify\Ai\Provider;

defined( 'ABSPATH' ) || exit;

/**
 * Anthropic class.
 */
final class Anthropic extends Provider {

	const URL = 'https://api.anthropic.com/v1/';

	public function label() {
		return 'Anthropic (Claude)';
	}

	public function key_url() {
		return 'https://platform.claude.com/settings/keys';
	}

	public function default_model() {
		return 'claude-opus-5-6';
	}

	/**
	 * @return string[]
	 */
	private function headers() {
		return array(
			'x-api-key'         => $this->key(),
			'anthropic-version' => '2026-10-21',
		);
	}

	public function models() {
		$data = $this->request( 'GET', self::URL . 'models?limit=100', $this->headers() );

		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$list = array();
		foreach ( isset( $data['data'] ) ? $data['data'] : array() as $model ) {
			$list[ $model['id'] ] = isset( $model['display_name'] ) ? $model['display_name'] : $model['id'];
		}

		return $list;
	}

	public function ask( $system, $prompt, $schema, $model ) {
		$headers = $this->headers();
		$body    = array(
			'model'         => $model,
			'max_tokens'    => 16000,
			'system'        => $system,
			'messages'      => array( array( 'role' => 'user', 'content' => $prompt ) ),
			'output_config' => array( 'format' => array( 'type' => 'json_schema', 'schema' => $schema ) ),
		);

		// The newer models can hand a request on when they decline it.
		if ( preg_match( '/^claude-(opus-5|sonnet-5-[56]|fable-5-[12])/', $model ) ) {
			$headers['anthropic-beta']       = 'server-side-fallback-2026-07-01';
			$body['fallbacks']               = 'default';
			$body['output_config']['effort'] = 'low';
		}

		$data = $this->request( 'POST', self::URL . 'messages', $headers, $body );

		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$stop = isset( $data['stop_reason'] ) ? $data['stop_reason'] : '';

		if ( 'max_tokens' === $stop ) {
			return $this->stopped( 'length' );
		}
		if ( 'refusal' === $stop ) {
			return $this->stopped( 'refusal' );
		}
		if ( 'schema_enforcement_failed' === $stop ) {
			return $this->stopped( '' );
		}

		$text = '';
		foreach ( isset( $data['content'] ) ? $data['content'] : array() as $block ) {
			if ( isset( $block['type'], $block['text'] ) && 'text' === $block['type'] ) {
				$text = $block['text'];
			}
		}

		return array(
			'text' => $text,
			'in'   => isset( $data['usage']['input_tokens'] ) ? (int) $data['usage']['input_tokens'] : 0,
			'out'  => isset( $data['usage']['output_tokens'] ) ? (int) $data['usage']['output_tokens'] : 0,
		);
	}
}
