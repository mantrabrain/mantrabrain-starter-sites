<?php
/**
 * Gemini, over the Generative Language API.
 *
 * @package Blocklify
 */

namespace Blocklify\Ai\Providers;

use Blocklify\Ai\Provider;

defined( 'ABSPATH' ) || exit;

/**
 * Google class.
 */
final class Google extends Provider {

	const URL = 'https://generativelanguage.googleapis.com/v1beta/';

	public function label() {
		return 'Google (Gemini)';
	}

	public function key_url() {
		return 'https://aistudio.google.com/apikey';
	}

	public function models() {
		$data = $this->request( 'GET', self::URL . 'models?pageSize=200', array( 'x-goog-api-key' => $this->key() ) );

		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$list = array();
		foreach ( isset( $data['models'] ) ? $data['models'] : array() as $model ) {
			$id = preg_replace( '~^models/~', '', $model['name'] );

			if ( in_array( 'generateContent', isset( $model['supportedGenerationMethods'] ) ? $model['supportedGenerationMethods'] : array(), true ) && ! preg_match( '/tts|image|embed|audio/i', $id ) ) {
				$list[ $id ] = isset( $model['displayName'] ) ? $model['displayName'] : $id;
			}
		}

		return $list;
	}

	public function ask( $system, $prompt, $schema, $model ) {
		$data = $this->request(
			'POST',
			self::URL . 'models/' . rawurlencode( $model ) . ':generateContent',
			array( 'x-goog-api-key' => $this->key() ),
			array(
				'systemInstruction' => array( 'parts' => array( array( 'text' => $system . "\n\nAnswer with one JSON object that follows this JSON schema:\n" . wp_json_encode( $schema ) ) ) ),
				'contents'          => array( array( 'role' => 'user', 'parts' => array( array( 'text' => $prompt ) ) ) ),
				'generationConfig'  => array( 'responseMimeType' => 'application/json' ),
			)
		);

		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$answer = isset( $data['candidates'][0] ) ? $data['candidates'][0] : array();
		$stop   = isset( $answer['finishReason'] ) ? $answer['finishReason'] : '';

		if ( ! empty( $data['promptFeedback']['blockReason'] ) || in_array( $stop, array( 'SAFETY', 'PROHIBITED_CONTENT', 'BLOCKLIST', 'RECITATION' ), true ) ) {
			return $this->stopped( 'refusal' );
		}
		if ( 'MAX_TOKENS' === $stop ) {
			return $this->stopped( 'length' );
		}

		$text = '';
		foreach ( isset( $answer['content']['parts'] ) ? $answer['content']['parts'] : array() as $part ) {
			$text .= isset( $part['text'] ) && empty( $part['thought'] ) ? $part['text'] : '';
		}

		return array(
			'text' => $text,
			'in'   => isset( $data['usageMetadata']['promptTokenCount'] ) ? (int) $data['usageMetadata']['promptTokenCount'] : 0,
			'out'  => isset( $data['usageMetadata']['candidatesTokenCount'] ) ? (int) $data['usageMetadata']['candidatesTokenCount'] : 0,
		);
	}
}
