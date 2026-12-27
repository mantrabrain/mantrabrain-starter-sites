<?php
/**
 * Help from outside against spam. Both are off until the owner switches them on; without them a hidden field, the time
 * somebody needs, limits and a list of words do the work.
 *
 * @package Blocklify
 */

namespace Blocklify\Forms;

use Blocklify\Ai\Keys;
use Blocklify\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Guard class.
 */
final class Guard {

	const SCRIPT = 'blocklify-ai-turnstile';

	/**
	 * @return array
	 */
	public static function for_screen() {
		return array(
			'turnstile' => Keys::hint( 'turnstile' ),
			'fixed'     => Keys::is_fixed( 'turnstile' ),
			'akismet'   => self::has_akismet(),
		);
	}

	/**
	 * @return bool
	 */
	private static function has_akismet() {
		return class_exists( '\Akismet' ) && is_callable( array( '\Akismet', 'get_api_key' ) ) && \Akismet::get_api_key();
	}

	/**
	 * @return string The public key, when Turnstile is set up.
	 */
	private static function key() {
		$key = (string) Settings::get( 'turnstile_key' );

		return $key && '' !== Keys::get( 'turnstile' ) ? $key : '';
	}

	/**
	 * The box of Turnstile for a form.
	 *
	 * @param bool $is_dark
	 * @return string
	 */
	public static function box( $is_dark ) {
		$key = self::key();

		if ( ! $key ) {
			return '';
		}

		wp_enqueue_script( self::SCRIPT, 'https://challenges.cloudflare.com/turnstile/v0/api.js', array(), null, array( 'strategy' => 'defer', 'in_footer' => true ) ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters -- Their address has no version.

		static $is_fitted = false;
		if ( ! $is_fitted ) {
			$is_fitted = true;
			// Their wide box needs 300 pixels. Small phones and narrow columns get the small one.
			wp_add_inline_script( self::SCRIPT, 'document.querySelectorAll(".cf-turnstile").forEach(function(e){if((e.offsetWidth||innerWidth-80)<300)e.dataset.size="compact"})', 'before' );
		}

		return '<div class="cf-turnstile" data-sitekey="' . esc_attr( $key ) . '" data-size="flexible" data-theme="' . ( $is_dark ? 'dark' : 'light' ) . '"></div>'
			. '<noscript><p class="bk-form__note">' . esc_html__( 'Please switch on JavaScript to send this form.', 'mantrabrain-starter-sites' ) . '</p></noscript>';
	}

	/**
	 * Whether Turnstile takes the sender for a person. When Cloudflare does not answer, nobody is turned away.
	 *
	 * @return bool
	 */
	public static function is_person() {
		if ( ! self::key() ) {
			return true;
		}

		// phpcs:ignore WordPress.Security.NonceVerification -- The answer of Turnstile itself is the proof.
		$token = isset( $_POST['cf-turnstile-response'] ) && is_string( $_POST['cf-turnstile-response'] ) ? sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ) ) : '';

		if ( '' === $token || strlen( $token ) > 2048 ) {
			return false;
		}

		$answer = wp_remote_post( 'https://challenges.cloudflare.com/turnstile/v0/siteverify', array( 'timeout' => 6, 'body' => array( 'secret' => Keys::get( 'turnstile' ), 'response' => $token ) ) );
		$data   = is_wp_error( $answer ) ? null : json_decode( wp_remote_retrieve_body( $answer ), true );

		if ( ! is_array( $data ) || ! isset( $data['success'] ) ) {
			return true;
		}

		// A wrong key is a mistake of the owner, not of the visitor.
		$codes = isset( $data['error-codes'] ) ? (array) $data['error-codes'] : array();

		return $data['success'] || array_intersect( $codes, array( 'missing-input-secret', 'invalid-input-secret', 'internal-error' ) );
	}

	/**
	 * What Akismet says about a message.
	 *
	 * @param array $who  name, email.
	 * @param string $text
	 * @param int   $post
	 * @return bool
	 */
	public static function is_spam( $who, $text, $post ) {
		if ( ! Settings::get( 'form_akismet' ) || ! self::has_akismet() ) {
			return false;
		}

		$server = static function ( $name ) {
			return isset( $_SERVER[ $name ] ) ? sanitize_text_field( wp_unslash( $_SERVER[ $name ] ) ) : '';
		};

		try {
			$answer = \Akismet::http_post(
				http_build_query(
					array(
						'blog'                 => home_url(),
						'user_ip'              => $server( 'REMOTE_ADDR' ),
						'user_agent'           => $server( 'HTTP_USER_AGENT' ),
						'referrer'             => $server( 'HTTP_REFERER' ),
						'permalink'            => $post ? get_permalink( $post ) : home_url( '/' ),
						'comment_type'         => 'contact-form',
						'comment_author'       => $who['name'],
						'comment_author_email' => $who['email'],
						'comment_content'      => $text,
						'blog_lang'            => get_locale(),
						'blog_charset'         => get_option( 'blog_charset' ),
					)
				),
				'comment-check'
			);
		} catch ( \Throwable $e ) {
			return false;
		}

		return is_array( $answer ) && isset( $answer[1] ) && 'true' === trim( (string) $answer[1] );
	}
}
