<?php
/**
 * A link that shows a website of the studio to people without an account, and takes their notes.
 *
 * The link holds a long secret and ends by itself. Whoever has it sees the pages and the notes and nothing else.
 *
 * @package Mantrio
 */

namespace Mantrio\Builder;

use Mantrio\Core\Text;
use Mantrio\Core\Settings;
use Mantrio\Rest\Api;

defined( 'ABSPATH' ) || exit;

/**
 * Share class.
 */
final class Share {

	const OPTION = 'mantrio_share_';
	const DAYS   = array( 7, 30, 90 );
	const NOTES  = 200;

	/**
	 * The link of this request: id and key.
	 *
	 * @var string
	 */
	private static $link = '';

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'rest_api_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * The only routes for people without an account. The secret of the link is the permission.
	 */
	public static function register() {
		foreach ( array( '/note' => 'take', '/answer' => 'answer' ) as $path => $method ) {
			register_rest_route(
				Api::SPACE,
				$path,
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, $method ),
					'permission_callback' => static function ( $request ) {
						return self::site( $request['link'] ) ? true : self::gone();
					},
				)
			);
		}
	}

	/**
	 * @return \WP_Error
	 */
	private static function gone() {
		return new \WP_Error( 'share_gone', __( 'This link does not work any more. Ask for a new one.', 'mantrabrain-starter-sites' ), array( 'status' => 403 ) );
	}

	/**
	 * What is kept about the link of a website.
	 *
	 * @param string $id
	 * @return array
	 */
	private static function data( $id ) {
		$data = get_option( self::OPTION . $id );

		return array_merge( array( 'key' => '', 'until' => 0, 'days' => 30, 'mail' => 0, 'notes' => array(), 'answer' => null ), is_array( $data ) ? $data : array() );
	}

	/**
	 * Change it, one after the other: two people may write a note at the same time.
	 *
	 * @param string   $id
	 * @param callable $work Gets the data and gives it back, or an error.
	 * @return array|\WP_Error
	 */
	private static function change( $id, $work ) {
		return Settings::alone(
			array( self::OPTION . $id ),
			static function () use ( $id, $work ) {
				$data = $work( self::data( $id ) );

				if ( ! is_wp_error( $data ) ) {
					update_option( self::OPTION . $id, $data, false );
				}

				return $data;
			}
		);
	}

	/**
	 * The website a link shows.
	 *
	 * @param mixed $link
	 * @return array|null
	 */
	public static function site( $link ) {
		if ( ! is_string( $link ) || ! preg_match( '/^([a-z0-9]{6,20})\.([A-Za-z0-9]{40})$/', $link, $m ) ) {
			return null;
		}

		$data = self::data( $m[1] );

		return $data['key'] && hash_equals( $data['key'], $m[2] ) && $data['until'] > time() ? Sites::get( $m[1] ) : null;
	}

	/**
	 * Start to show a website. Ends the request when the link is wrong or too old.
	 *
	 * @param string $link
	 * @return array
	 */
	public static function open( $link ) {
		/**
		 * Filters the website a link shows: an add-on may have links of its own, for example to a version that was approved.
		 * They show the pages, without the bar for notes.
		 *
		 * @param array|null $site
		 * @param string     $link
		 */
		$other = apply_filters( 'mantrio_share_site', null, $link );
		$site  = is_array( $other ) ? $other : self::site( $link );

		if ( ! $site ) {
			nocache_headers();
			wp_die( esc_html( self::gone()->get_error_message() ), '', array( 'response' => 404 ) );
		}

		self::$link = $link;

		if ( ! headers_sent() ) {
			header( 'X-Robots-Tag: noindex, nofollow' );
			// The address holds the secret; other sites only learn the domain.
			header( 'Referrer-Policy: strict-origin-when-cross-origin' );
		}
		if ( ! is_array( $other ) ) {
			add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 99 );
		}

		return $site;
	}

	/**
	 * Address of a page of the present link, or nothing.
	 *
	 * @param string $page
	 * @return string
	 */
	public static function url( $page = '' ) {
		return self::$link ? self::address( self::$link, $page ) : '';
	}

	/**
	 * @param string $link
	 * @param string $page
	 * @return string
	 */
	private static function address( $link, $page = '' ) {
		return add_query_arg( array_filter( array( 'mantrio_share' => $link, 'mantrio_page' => $page ) ), home_url( '/' ) );
	}

	/**
	 * The bar with the pages and the notes.
	 */
	public static function enqueue() {
		$site  = Preview::document();
		$pages = array();

		foreach ( $site['pages'] as $page ) {
			$pages[] = array( 'id' => $page['id'], 'title' => $page['title'], 'url' => self::url( $page['id'] ) );
		}

		wp_enqueue_script( 'mantrio-share', plugins_url( 'assets/share.js', MANTRIO_FILE ), array(), MANTRIO_VERSION . '.' . filemtime( MANTRIO_DIR . 'assets/share.js' ), true );
		wp_add_inline_script(
			'mantrio-share',
			'var mantrioShare=' . wp_json_encode(
				array(
					'link'  => self::$link,
					'rest'  => rest_url( Api::SPACE . '/note' ),
					'name'  => Sites::facts( $site )['name'],
					'pages' => $pages,
					'here'  => Preview::page_id(),
					'good'  => rest_url( Api::SPACE . '/answer' ),
					'rev'   => (int) $site['rev'],
					'said'  => self::said( $site ),
					'asks'  => self::asks( $site ),
					/**
					 * Filters whose bar it is: name, logo (address of a picture), color and on, the colour of words on it.
					 *
					 * @param string[] $look
					 */
					'look'  => (object) apply_filters( 'mantrio_share_look', array() ),
					'notes' => array_values(
						array_map(
							array( __CLASS__, 'public_note' ),
							array_filter(
								self::data( $site['id'] )['notes'],
								static function ( $note ) {
									return ! $note['done'];
								}
							)
						)
					),
					'words' => array(
						'bar'     => __( 'Draft', 'mantrabrain-starter-sites' ),
						'pages'   => __( 'Page', 'mantrabrain-starter-sites' ),
						'write'   => __( 'Leave a note', 'mantrabrain-starter-sites' ),
						'title'   => __( 'Your note', 'mantrabrain-starter-sites' ),
						'hint'    => __( 'Click the part of the page you mean, or write about the whole page.', 'mantrabrain-starter-sites' ),
						'whole'   => __( 'About the whole page', 'mantrabrain-starter-sites' ),
						/* translators: %s: title of a section */
						'part'    => __( 'About: %s', 'mantrabrain-starter-sites' ),
						'part0'   => __( 'this part of the page', 'mantrabrain-starter-sites' ),
						'name'    => __( 'Your name', 'mantrabrain-starter-sites' ),
						'text'    => __( 'What should be different?', 'mantrabrain-starter-sites' ),
						'send'    => __( 'Send', 'mantrabrain-starter-sites' ),
						'close'   => __( 'Close', 'mantrabrain-starter-sites' ),
						'thanks'  => __( 'Thank you. The note has arrived.', 'mantrabrain-starter-sites' ),
						'failed'  => __( 'The note could not be sent. Try again in a moment.', 'mantrabrain-starter-sites' ),
						'notes'   => __( 'Notes on this page', 'mantrabrain-starter-sites' ),
						'seen'    => __( 'Everybody with this link can read the notes.', 'mantrabrain-starter-sites' ),
						'good'    => __( 'Looks good', 'mantrabrain-starter-sites' ),
						'yes'     => __( 'The website is fine like this', 'mantrabrain-starter-sites' ),
						'about'   => __( 'You mean the whole website as you see it now, with all its pages. Whoever makes it gets your answer at once. If something should be different, leave a note instead.', 'mantrabrain-starter-sites' ),
						'agree'   => __( 'Say that it is fine', 'mantrabrain-starter-sites' ),
						'agreed'  => __( 'Thank you. Your answer has arrived.', 'mantrabrain-starter-sites' ),
						'form'    => __( 'This is a draft. Forms work once the website is live.', 'mantrabrain-starter-sites' ),
					),
				),
				JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES
			) . ';',
			'before'
		);
	}

	/**
	 * @param array $note
	 * @return array
	 */
	private static function public_note( $note ) {
		return array_intersect_key( $note, array( 'id' => 1, 'page' => 1, 'section' => 1, 'name' => 1, 'text' => 1 ) );
	}

	/**
	 * Who has said that the website is fine, if it still is what they have seen.
	 *
	 * @param array $site
	 * @return string
	 */
	private static function said( $site ) {
		$answer = self::data( $site['id'] )['answer'];

		return $answer && $answer['rev'] === (int) $site['rev']
			/* translators: 1: name of a person, 2: date */
			? sprintf( __( '%1$s said on %2$s that the website is fine like this.', 'mantrabrain-starter-sites' ), $answer['name'], wp_date( get_option( 'date_format' ), $answer['time'] ) )
			: '';
	}

	/**
	 * What somebody is asked for beside the name.
	 *
	 * @param array $site
	 * @return array[]
	 */
	private static function asks( $site ) {
		/**
		 * Filters what somebody is asked for when they say that a website is fine: rows of id, label, type (text, email or
		 * check) and need. The answers come with mantrio_share_answer.
		 *
		 * @param array[] $asks
		 * @param array   $site
		 */
		return array_values( (array) apply_filters( 'mantrio_share_asks', array(), $site ) );
	}

	/**
	 * Not too much from one address on the network.
	 *
	 * @return true|\WP_Error
	 */
	private static function may_write() {
		$who   = 'mantrio_note_' . substr( wp_hash( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' ), 0, 20 );
		$times = (int) get_transient( $who );

		if ( $times >= 20 ) {
			return new \WP_Error( 'share_many', __( 'These are many notes in a short time. Go on in a few minutes.', 'mantrabrain-starter-sites' ), array( 'status' => 429 ) );
		}
		set_transient( $who, $times + 1, 10 * MINUTE_IN_SECONDS );

		return true;
	}

	/**
	 * Somebody with the link says that the website is fine.
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function answer( $request ) {
		$site = self::site( $request['link'] );
		$name = is_string( $request['name'] ) ? trim( mb_substr( Text::line( $request['name'] ), 0, 60 ) ) : '';

		if ( ! $site ) {
			return self::gone();
		}
		if ( '' === $name ) {
			return new \WP_Error( 'share_name', __( 'Write your name first.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		}
		// They mean what they have seen, and not what somebody has saved since.
		if ( (int) $request['rev'] !== (int) $site['rev'] ) {
			return new \WP_Error( 'share_changed', __( 'The website has changed since you opened it. Load the page again and take another look.', 'mantrabrain-starter-sites' ), array( 'status' => 409 ) );
		}

		$may = self::may_write();

		if ( is_wp_error( $may ) ) {
			return $may;
		}

		$more = array();
		foreach ( self::asks( $site ) as $ask ) {
			$value = isset( $request['more'][ $ask['id'] ] ) && is_scalar( $request['more'][ $ask['id'] ] ) ? trim( mb_substr( Text::line( (string) $request['more'][ $ask['id'] ] ), 0, 200 ) ) : '';

			if ( ! empty( $ask['need'] ) && ( '' === $value || ( 'email' === $ask['type'] && ! is_email( $value ) ) ) ) {
				/* translators: %s: what is asked for, for example Your email */
				return new \WP_Error( 'share_ask', sprintf( __( 'Please look at this again: %s', 'mantrabrain-starter-sites' ), $ask['label'] ), array( 'status' => 400 ) );
			}
			$more[ $ask['id'] ] = $value;
		}

		$answer = array( 'name' => $name, 'time' => time(), 'rev' => (int) $site['rev'] );
		$open   = count( wp_list_filter( self::data( $site['id'] )['notes'], array( 'done' => false ) ) );

		/**
		 * Filters the answer before it is kept. An error keeps it from being taken.
		 *
		 * @param array|\WP_Error $answer name, time, rev.
		 * @param array           $site   The website as it was seen.
		 * @param string[]        $more   What was asked for beside the name.
		 */
		$answer = apply_filters( 'mantrio_share_answer', $answer, $site, $more );

		if ( is_wp_error( $answer ) ) {
			return $answer;
		}

		$data = self::change(
			$site['id'],
			static function ( $data ) use ( $answer ) {
				$data['answer'] = $answer;

				return $data;
			}
		);

		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$user = $data['mail'] ? get_userdata( (int) $data['mail'] ) : null;

		if ( $user && user_can( $user, 'edit_pages' ) ) {
			wp_mail(
				$user->user_email,
				/* translators: 1: name of a person, 2: name of a website */
				sprintf( __( '%1$s says that "%2$s" is fine', 'mantrabrain-starter-sites' ), $name, $site['title'] ),
				/* translators: 1: name of a person, 2: name of a website */
				sprintf( __( '%1$s has looked at "%2$s" with your link and says that it is fine like this.', 'mantrabrain-starter-sites' ), $name, $site['title'] ) . "\n"
				/* translators: %d: number */
				. ( $open ? sprintf( _n( '%d note is still open.', '%d notes are still open.', $open, 'mantrabrain-starter-sites' ), $open ) . "\n" : '' )
				. "\n--\n" . mantrio_url( 'studio/' . $site['id'] )
			);
		}

		return rest_ensure_response( array( 'said' => self::said( $site ) ) );
	}

	/**
	 * A note from somebody with the link.
	 *
	 * @param \WP_REST_Request $request
	 * @return array|\WP_Error
	 */
	public static function take( $request ) {
		$site = self::site( $request['link'] );
		$text = is_string( $request['text'] ) ? trim( mb_substr( Text::lines( $request['text'] ), 0, 1500 ) ) : '';
		$name = is_string( $request['name'] ) ? trim( mb_substr( Text::line( $request['name'] ), 0, 60 ) ) : '';

		if ( ! $site ) {
			return self::gone();
		}
		if ( '' === $text ) {
			return new \WP_Error( 'share_empty', __( 'Write a few words first.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		}

		$may = self::may_write();

		if ( is_wp_error( $may ) ) {
			return $may;
		}

		$page = current( wp_list_filter( $site['pages'], array( 'id' => is_string( $request['page'] ) ? $request['page'] : '' ) ) );
		$page = $page ? $page : $site['pages'][0];
		$part = is_string( $request['section'] ) && ( in_array( $request['section'], array( 'header', 'footer' ), true ) || wp_list_filter( $page['sections'], array( 'id' => $request['section'] ) ) ) ? $request['section'] : '';
		$note = array( 'id' => strtolower( wp_generate_password( 10, false ) ), 'page' => $page['id'], 'section' => $part, 'name' => $name, 'text' => $text, 'time' => time(), 'done' => false );
		$data = self::change(
			$site['id'],
			static function ( $data ) use ( $note ) {
				// Done ones make room; open ones are never thrown away.
				while ( count( $data['notes'] ) >= self::NOTES ) {
					$done = wp_list_filter( $data['notes'], array( 'done' => true ) );

					if ( ! $done ) {
						return new \WP_Error( 'share_full', __( 'There is no room for more notes at the moment.', 'mantrabrain-starter-sites' ), array( 'status' => 409 ) );
					}
					unset( $data['notes'][ key( $done ) ] );
				}
				$data['notes'][] = $note;
				$data['notes']   = array_values( $data['notes'] );

				return $data;
			}
		);

		if ( is_wp_error( $data ) ) {
			return $data;
		}

		self::mail( $site, $note, (int) $data['mail'] );

		return rest_ensure_response( array( 'note' => self::public_note( $note ) ) );
	}

	/**
	 * Tell the person who made the link, once an hour at most.
	 *
	 * @param array $site
	 * @param array $note
	 * @param int   $user_id
	 */
	private static function mail( $site, $note, $user_id ) {
		$user = $user_id ? get_userdata( $user_id ) : null;

		if ( ! $user || ! user_can( $user, 'edit_pages' ) || get_transient( 'mantrio_told_' . $site['id'] ) ) {
			return;
		}
		set_transient( 'mantrio_told_' . $site['id'], 1, HOUR_IN_SECONDS );

		wp_mail(
			$user->user_email,
			/* translators: %s: name of a website */
			sprintf( __( 'A note about "%s"', 'mantrabrain-starter-sites' ), $site['title'] ),
			( $note['name'] ? $note['name'] . ":\n\n" : '' ) . $note['text'] . "\n\n--\n" . __( 'All notes are in the studio. For more notes within the next hour no mail is sent.', 'mantrabrain-starter-sites' ) . "\n" . mantrio_url( 'studio/' . $site['id'] )
		);
	}

	/**
	 * For the studio.
	 *
	 * @param string $id
	 * @return array
	 */
	public static function for_screen( $id ) {
		$data = self::data( $id );
		$on   = $data['key'] && $data['until'] > time();
		$site = $data['answer'] ? Sites::get( $id ) : null;

		return array(
			'on'    => $on,
			'url'   => $on ? self::address( $id . '.' . $data['key'] ) : '',
			'until' => $on ? wp_date( get_option( 'date_format' ), $data['until'] ) : '',
			'day'   => $on ? wp_date( 'Y-m-d', $data['until'] ) : '',
			'days'  => $data['days'],
			'mail'  => (bool) $data['mail'],
			'answer' => $site ? array(
				'name'    => $data['answer']['name'],
				'date'    => wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $data['answer']['time'] ),
				'changed' => $data['answer']['rev'] !== (int) $site['rev'],
			) : null,
			'notes' => array_map(
				static function ( $note ) {
					/* translators: %s: time such as "5 minutes" */
					return array( 'ago' => sprintf( __( '%s ago', 'mantrabrain-starter-sites' ), human_time_diff( $note['time'] ) ) ) + $note;
				},
				array_reverse( $data['notes'] )
			),
		);
	}

	/**
	 * What the studio does with the link and the notes.
	 *
	 * @param string $id
	 * @param array  $input do: on, renew, off, days, mail, done, open, remove or forget (the answer).
	 * @return array
	 */
	public static function act( $id, $input ) {
		$do   = isset( $input['do'] ) && is_string( $input['do'] ) ? $input['do'] : '';
		$note = isset( $input['note'] ) && is_string( $input['note'] ) ? $input['note'] : '';
		$days = isset( $input['days'] ) && in_array( (int) $input['days'], self::DAYS, true ) ? (int) $input['days'] : 0;

		self::change(
			$id,
			static function ( $data ) use ( $do, $note, $days, $input ) {
				$data['days'] = $days ? $days : $data['days'];

				switch ( $do ) {
					case 'on':
					case 'renew':
						$data['key']   = wp_generate_password( 40, false );
						$data['until'] = time() + $data['days'] * DAY_IN_SECONDS;
						$data['mail']  = 'on' === $do ? get_current_user_id() : $data['mail'];
						break;

					case 'days':
						$data['until'] = $data['key'] ? time() + $data['days'] * DAY_IN_SECONDS : 0;
						break;

					case 'off':
						$data['key']   = '';
						$data['until'] = 0;
						break;

					case 'mail':
						$data['mail'] = empty( $input['mail'] ) ? 0 : get_current_user_id();
						break;

					case 'done':
					case 'open':
						foreach ( $data['notes'] as $i => $row ) {
							$data['notes'][ $i ]['done'] = $row['id'] === $note ? 'done' === $do : $row['done'];
						}
						break;

					case 'forget':
						$data['answer'] = null;
						break;

					case 'remove':
						$data['notes'] = array_values( wp_list_filter( $data['notes'], array( 'id' => $note ), 'NOT' ) );
						break;
				}

				return $data;
			}
		);

		return self::for_screen( $id );
	}

	/**
	 * The website is gone, and with it the link and the notes.
	 *
	 * @param string $id
	 */
	public static function forget( $id ) {
		delete_option( self::OPTION . $id );
	}
}
