<?php
/**
 * Sends each new message to an address of the owner, for services such as Zapier, Make or n8n.
 *
 * @package Blocklify
 */

namespace Blocklify\Forms;

use Blocklify\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Hook class.
 */
final class Hook {

	const RETRY = 'blocklify_ai_hook';
	const TRIES = 3;

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( self::RETRY, array( __CLASS__, 'send' ) );
	}

	/**
	 * One try for a message. An address that does not answer is asked again later.
	 *
	 * @param int $id Message.
	 */
	public static function send( $id ) {
		$url  = (string) Settings::get( 'form_hook' );
		$post = get_post( $id );

		if ( ! $url || ! $post || Messages::TYPE !== $post->post_type || 'publish' !== $post->post_status || 'yes' === get_post_meta( $id, '_hook', true ) ) {
			return;
		}

		$answers = array();
		foreach ( (array) get_post_meta( $id, '_answers', true ) as $answer ) {
			// Files stay here; only their names go.
			$answers[] = array( 'question' => (string) $answer['label'], 'answer' => is_array( $answer['value'] ) ? implode( ', ', $answer['value'] ) : (string) $answer['value'] );
		}

		$page  = (int) get_post_meta( $id, '_page', true );
		$email = (string) get_post_meta( $id, '_email', true );
		$done  = self::post(
			$url,
			array(
				'event'   => 'form',
				'id'      => (int) $id,
				'form'    => (string) get_post_meta( $id, '_form', true ),
				'page'    => $page ? (string) get_permalink( $page ) : '',
				'time'    => get_post_time( 'c', true, $post ),
				'name'    => $post->post_title === $email ? '' : $post->post_title,
				'email'   => $email,
				'phone'   => (string) get_post_meta( $id, '_phone', true ),
				'answers' => $answers,
			)
		);
		$tries = (int) get_post_meta( $id, '_hook_tries', true ) + 1;

		update_post_meta( $id, '_hook', is_wp_error( $done ) ? wp_slash( $done->get_error_message() ) : 'yes' );
		update_post_meta( $id, '_hook_tries', $tries );

		if ( is_wp_error( $done ) && $tries < self::TRIES ) {
			wp_schedule_single_event( time() + $tries * 10 * MINUTE_IN_SECONDS, self::RETRY, array( $id ) );
		}
	}

	/**
	 * A made up message, so that the owner can set up the other side.
	 *
	 * @param string $url
	 * @return true|\WP_Error
	 */
	public static function test( $url ) {
		return self::post(
			$url,
			array(
				'event'   => 'test',
				'id'      => 0,
				'form'    => 'Contact',
				'page'    => home_url( '/' ),
				'time'    => gmdate( 'c' ),
				'name'    => 'Asha Example',
				'email'   => 'asha@example.org',
				'phone'   => '+1 555 0100',
				'answers' => array( array( 'question' => 'Your name', 'answer' => 'Asha Example' ), array( 'question' => 'Your message', 'answer' => 'This is a test.' ) ),
			)
		);
	}

	/**
	 * @param string $url
	 * @param array  $data
	 * @return true|\WP_Error
	 */
	private static function post( $url, $data ) {
		$answer = wp_safe_remote_post(
			$url,
			array(
				'timeout'     => 6,
				'redirection' => 0,
				'headers'     => array( 'Content-Type' => 'application/json' ),
				'body'        => wp_json_encode( $data ),
			)
		);

		if ( is_wp_error( $answer ) ) {
			return new \WP_Error( 'no_answer', $answer->get_error_message(), array( 'status' => 502 ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $answer );

		/* translators: %d: number of an error */
		return $code >= 200 && $code < 300 ? true : new \WP_Error( 'refused', sprintf( __( 'The address answers with error %d.', 'mantrabrain-starter-sites' ), $code ), array( 'status' => 502 ) );
	}
}
