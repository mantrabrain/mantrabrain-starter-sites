<?php
/**
 * Hands the address of somebody who signed up to the newsletter the owner has chosen.
 *
 * Only for forms where the owner has switched it on, and never when the form asks for an agreement that was not given.
 * The message itself is kept first, so an address is never lost when the service does not answer.
 *
 * @package Blocklify
 */

namespace Blocklify\Forms;

use Blocklify\Ai\Keys;
use Blocklify\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Newsletter class.
 */
final class Newsletter {

	const RETRY = 'blocklify_ai_newsletter';
	const TRIES = 3;

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( self::RETRY, array( __CLASS__, 'again' ) );
	}

	/**
	 * @return array[] id => name, key_url.
	 */
	public static function services() {
		return array(
			'mailpoet'   => array( 'name' => 'MailPoet', 'key_url' => '' ),
			'mailchimp'  => array( 'name' => 'Mailchimp', 'key_url' => 'https://admin.mailchimp.com/account/api/' ),
			'brevo'      => array( 'name' => 'Brevo', 'key_url' => 'https://app.brevo.com/settings/keys/api' ),
			'mailerlite' => array( 'name' => 'MailerLite', 'key_url' => 'https://dashboard.mailerlite.com/integrations/api' ),
		);
	}

	/**
	 * @return array[]
	 */
	public static function for_screen() {
		$list = array();

		foreach ( self::services() as $id => $service ) {
			$list[] = $service + array(
				'id'    => $id,
				'local' => 'mailpoet' === $id,
				'here'  => 'mailpoet' !== $id || class_exists( '\MailPoet\API\API' ),
				'key'   => 'mailpoet' === $id ? '' : Keys::hint( 'news-' . $id ),
				'fixed' => 'mailpoet' !== $id && Keys::is_fixed( 'news-' . $id ),
			);
		}

		return $list;
	}

	/**
	 * Lists or groups of a service. Asking for them also shows that the key works.
	 *
	 * @param string $id
	 * @return array[]|\WP_Error Rows of id, name.
	 */
	public static function lists( $id ) {
		$rows = array();

		if ( 'mailpoet' === $id ) {
			if ( ! class_exists( '\MailPoet\API\API' ) ) {
				return new \WP_Error( 'no_mailpoet', __( 'The plugin MailPoet is not active on this site.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
			}
			try {
				$rows = \MailPoet\API\API::MP( 'v1' )->getLists();
			} catch ( \Throwable $e ) {
				return new \WP_Error( 'mailpoet', $e->getMessage(), array( 'status' => 502 ) );
			}
		} else {
			$paths  = array( 'mailchimp' => array( 'lists?count=200&fields=lists.id,lists.name', 'lists' ), 'brevo' => array( 'contacts/lists?limit=50', 'lists' ), 'mailerlite' => array( 'groups?limit=200', 'data' ) );
			$answer = isset( $paths[ $id ] ) ? self::ask( $id, 'GET', $paths[ $id ][0] ) : new \WP_Error( 'no_service', __( 'This service is not known.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );

			if ( is_wp_error( $answer ) ) {
				return $answer;
			}
			$rows = isset( $answer[ $paths[ $id ][1] ] ) && is_array( $answer[ $paths[ $id ][1] ] ) ? $answer[ $paths[ $id ][1] ] : array();
		}

		$list = array();
		foreach ( $rows as $row ) {
			if ( is_array( $row ) && isset( $row['id'], $row['name'] ) ) {
				$list[] = array( 'id' => (string) $row['id'], 'name' => sanitize_text_field( $row['name'] ) );
			}
		}

		return $list;
	}

	/**
	 * After a message was kept.
	 *
	 * @param int   $id     Message.
	 * @param array $form   Definition.
	 * @param bool  $asked  Whether the form asks for an agreement.
	 * @param bool  $agreed Whether it was given.
	 */
	public static function take( $id, $form, $asked, $agreed ) {
		if ( empty( $form['news'] ) || ! Settings::get( 'news_service' ) || ( $asked && ! $agreed ) || ! is_email( get_post_meta( $id, '_email', true ) ) ) {
			return;
		}

		self::again( $id );
	}

	/**
	 * One try. A service that does not answer is asked again later.
	 *
	 * @param int $id Message.
	 */
	public static function again( $id ) {
		$post  = get_post( $id );
		$email = $post && Form::TYPE === $post->post_type && 'publish' === $post->post_status ? (string) get_post_meta( $id, '_email', true ) : '';

		// Deleted or put into spam in the meantime.
		if ( ! $email || 'yes' === get_post_meta( $id, '_news', true ) ) {
			return;
		}

		$name  = $post->post_title === $email ? '' : $post->post_title;
		$done  = self::add( (string) Settings::get( 'news_service' ), (string) Settings::get( 'news_list' ), $email, $name );
		$tries = (int) get_post_meta( $id, '_news_tries', true ) + 1;

		update_post_meta( $id, '_news', is_wp_error( $done ) ? wp_slash( $done->get_error_message() ) : 'yes' );
		update_post_meta( $id, '_news_tries', $tries );

		if ( is_wp_error( $done ) && $tries < self::TRIES ) {
			wp_schedule_single_event( time() + $tries * 10 * MINUTE_IN_SECONDS, self::RETRY, array( $id ) );
		}
	}

	/**
	 * @param string $id    Service.
	 * @param string $list
	 * @param string $email
	 * @param string $name
	 * @return true|\WP_Error
	 */
	public static function add( $id, $list, $email, $name ) {
		if ( 'mailpoet' === $id ) {
			return self::mailpoet( $list, $email, $name );
		}

		if ( 'mailchimp' === $id ) {
			if ( ! preg_match( '/^[a-z0-9]+$/i', $list ) ) {
				return self::no_list();
			}
			// "pending": Mailchimp asks people by mail whether it was them. Who has left the list before is not put back.
			$body = array( 'email_address' => $email, 'status_if_new' => 'pending' );
			$done = self::ask( $id, 'PUT', 'lists/' . $list . '/members/' . md5( strtolower( $email ) ), $name ? $body + array( 'merge_fields' => array( 'FNAME' => $name ) ) : $body );
		} elseif ( 'brevo' === $id ) {
			if ( ! ctype_digit( $list ) ) {
				return self::no_list();
			}
			$body = array( 'email' => $email, 'listIds' => array( (int) $list ), 'updateEnabled' => true );
			$done = self::ask( $id, 'POST', 'contacts', $name ? $body + array( 'attributes' => array( 'FIRSTNAME' => $name ) ) : $body );
		} elseif ( 'mailerlite' === $id ) {
			$body = array( 'email' => $email ) + ( ctype_digit( $list ) ? array( 'groups' => array( $list ) ) : array() );
			$done = self::ask( $id, 'POST', 'subscribers', $name ? $body + array( 'fields' => array( 'name' => $name ) ) : $body );
		} else {
			return new \WP_Error( 'no_service', __( 'This service is not known.', 'mantrabrain-starter-sites' ) );
		}

		return is_wp_error( $done ) ? $done : true;
	}

	/**
	 * @return \WP_Error
	 */
	private static function no_list() {
		return new \WP_Error( 'no_list', __( 'No list is chosen under Settings, Forms.', 'mantrabrain-starter-sites' ) );
	}

	/**
	 * MailPoet sends its own mail to confirm, if that is switched on there.
	 */
	private static function mailpoet( $list, $email, $name ) {
		if ( ! class_exists( '\MailPoet\API\API' ) ) {
			return new \WP_Error( 'no_mailpoet', __( 'The plugin MailPoet is not active on this site.', 'mantrabrain-starter-sites' ) );
		}
		if ( ! ctype_digit( $list ) ) {
			return self::no_list();
		}

		try {
			$api = \MailPoet\API\API::MP( 'v1' );
			try {
				$known = $api->getSubscriber( $email );
			} catch ( \Throwable $e ) {
				$known = null;
			}

			if ( $known ) {
				$api->subscribeToLists( $known['id'], array( (int) $list ) );
			} else {
				$api->addSubscriber( array( 'email' => $email, 'first_name' => $name ), array( (int) $list ) );
			}
		} catch ( \Throwable $e ) {
			return new \WP_Error( 'mailpoet', $e->getMessage() );
		}

		return true;
	}

	/**
	 * Ask a service.
	 *
	 * @param string $id
	 * @param string $method
	 * @param string $path
	 * @param array  $body
	 * @return array|\WP_Error
	 */
	private static function ask( $id, $method, $path, $body = array() ) {
		$key  = Keys::get( 'news-' . $id );
		$name = self::services()[ $id ]['name'];

		if ( '' === $key ) {
			/* translators: %s: name of a service */
			return new \WP_Error( 'no_key', sprintf( __( 'The key of %s is missing.', 'mantrabrain-starter-sites' ), $name ), array( 'status' => 400 ) );
		}

		if ( 'mailchimp' === $id ) {
			// The end of the key says which of their servers has the account.
			if ( ! preg_match( '/-([a-z]{2,4}\d{1,3})$/', $key, $m ) ) {
				return new \WP_Error( 'bad_key', __( 'A key of Mailchimp ends with a dash and the name of a server, such as -us21. Copy it once more.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
			}
			$url  = 'https://' . $m[1] . '.api.mailchimp.com/3.0/';
			$head = array( 'Authorization' => 'Basic ' . base64_encode( 'blocklify:' . $key ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- As HTTP wants it.
		} elseif ( 'brevo' === $id ) {
			$url  = 'https://api.brevo.com/v3/';
			$head = array( 'api-key' => $key );
		} else {
			$url  = 'https://connect.mailerlite.com/api/';
			$head = array( 'Authorization' => 'Bearer ' . $key );
		}

		$answer = wp_remote_request(
			$url . $path,
			array(
				'method'      => $method,
				'timeout'     => 6,
				'redirection' => 0,
				'headers'     => $head + array( 'Accept' => 'application/json', 'Content-Type' => 'application/json' ),
				'body'        => $body ? wp_json_encode( $body ) : null,
			)
		);

		if ( is_wp_error( $answer ) ) {
			return new \WP_Error( 'no_answer', $name . ': ' . $answer->get_error_message(), array( 'status' => 502 ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $answer );
		$data = json_decode( wp_remote_retrieve_body( $answer ), true );
		$data = is_array( $data ) ? $data : array();

		if ( $code < 200 || $code > 299 ) {
			$said = isset( $data['detail'] ) ? $data['detail'] : ( isset( $data['message'] ) ? $data['message'] : '' );
			$said = is_string( $said ) ? mb_substr( sanitize_text_field( $said ), 0, 200 ) : '';

			/* translators: 1: name of a service, 2: number of an error, 3: what the service says */
			return new \WP_Error( 'refused', in_array( $code, array( 401, 403 ), true ) ? sprintf( __( '%s does not accept the key.', 'mantrabrain-starter-sites' ), $name ) : trim( sprintf( __( '%1$s answers with error %2$d. %3$s', 'mantrabrain-starter-sites' ), $name, $code, $said ) ), array( 'status' => 502 ) );
		}

		return $data;
	}
}
