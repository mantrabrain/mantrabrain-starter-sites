<?php
/**
 * The messages people have sent with forms: kept, mailed, listed, exported, and deleted when their time is over.
 *
 * @package Blocklify
 */

namespace Blocklify\Forms;

use Blocklify\Core\Settings;
use Blocklify\Rest\Api;

defined( 'ABSPATH' ) || exit;

/**
 * Messages class.
 */
final class Messages {

	const TYPE = 'blocklify_message';
	const SPAM = 'blocklify-spam';
	const CRON = 'blocklify_ai_messages';
	const PAGE = 30;

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 11 );
		add_action( 'admin_init', array( __CLASS__, 'policy' ) );
		add_action( 'admin_post_blocklify_ai_file', array( __CLASS__, 'file' ) );
		add_action( 'admin_post_blocklify_ai_csv', array( __CLASS__, 'csv' ) );
		add_action( 'before_delete_post', array( __CLASS__, 'forget_files' ) );
		add_action( self::CRON, array( __CLASS__, 'tidy' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporters' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'erasers' ) );
	}

	/**
	 * Where messages are kept. They have a screen of their own, so WordPress shows none.
	 */
	public static function register() {
		register_post_type(
			self::TYPE,
			array(
				'label'               => __( 'Messages', 'mantrabrain-starter-sites' ),
				'public'              => false,
				'show_ui'             => false,
				'exclude_from_search' => true,
				'can_export'          => false,
				'supports'            => false,
				'capability_type'     => 'page',
				'capabilities'        => array( 'create_posts' => 'do_not_allow', 'edit_posts' => 'edit_others_pages' ),
				'map_meta_cap'        => true,
			)
		);
		register_post_status( self::SPAM, array( 'label' => __( 'Spam', 'mantrabrain-starter-sites' ), 'internal' => true ) );

		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON );
		}
	}

	/**
	 * Messages hold personal data, so whoever only writes own pages does not see them.
	 *
	 * @return bool
	 */
	public static function may_read() {
		return current_user_can( 'edit_others_pages' );
	}

	/*
	 * Taking a message.
	 */

	/**
	 * Keep a message, then mail it.
	 *
	 * @param array $form    Definition.
	 * @param array $values  key => answer, checked.
	 * @param array $files   key => file or null, checked.
	 * @param int   $post    Page of the form.
	 * @param bool  $is_fast Answered faster than people type.
	 * @return bool
	 */
	public static function take( $form, $values, $files, $post, $is_fast ) {
		$answers = array();
		$who     = array( 'person' => '', 'mail' => '', 'tel' => '', 'short' => '', 'longtext' => '' );

		foreach ( $form['fields'] as $q ) {
			$value     = isset( $values[ $q['key'] ] ) ? $values[ $q['key'] ] : '';
			$file      = isset( $files[ $q['key'] ] ) ? $files[ $q['key'] ] : null;
			$answers[] = array( 'label' => $q['label'], 'kind' => $q['kind'], 'value' => $file ? $file['name'] : $value ) + ( $file ? array( 'file' => $file ) : array() );

			if ( isset( $who[ $q['kind'] ] ) && '' === $who[ $q['kind'] ] ) {
				$who[ $q['kind'] ] = $value;
			}
		}

		$text = self::as_text( $answers );
		$sum  = 'blocklify_ai_same_' . md5( $post . $form['name'] . $text . wp_json_encode( wp_list_pluck( array_filter( $files ), 'size' ) ) );

		// Pressed twice: it is here already.
		if ( get_transient( $sum ) ) {
			return true;
		}

		$name = $who['person'] ? $who['person'] : ( $who['mail'] ? $who['mail'] : ( $who['short'] ? $who['short'] : ( $who['tel'] ? $who['tel'] : __( 'Someone', 'mantrabrain-starter-sites' ) ) ) );
		$old  = array( 'name' => $who['person'], 'email' => $who['mail'], 'phone' => $who['tel'], 'message' => $who['longtext'] ? $who['longtext'] : $text );

		/**
		 * Filters whether a message is spam. Spam is kept apart for 30 days, and nobody gets a mail about it.
		 *
		 * @param bool  $is_spam
		 * @param array $values  name, email, phone, message.
		 * @param array $answers Rows of label, kind, value.
		 */
		$is_spam = (bool) apply_filters( 'blocklify_ai_form_is_spam', $is_fast || self::looks_like_spam( $old, $text ) || Guard::is_spam( $old, $text, $post ), $old, $answers );

		foreach ( $answers as $i => $answer ) {
			if ( isset( $answer['file'] ) ) {
				$kept = Files::keep( $answer['file'] );

				if ( ! $kept ) {
					self::remove_files( $answers );

					return false;
				}
				$answers[ $i ]['file'] = $kept;
			}
		}

		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => self::TYPE,
					'post_status'  => $is_spam ? self::SPAM : 'publish',
					'post_title'   => $name,
					'post_content' => $text,
					'post_author'  => 0,
					'meta_input'   => array(
						'_email'   => $who['mail'],
						'_phone'   => $who['tel'],
						'_page'    => $post,
						'_form'    => $form['name'],
						'_answers' => $answers,
						'_blocklify_unread'  => 1,
					),
				)
			)
		);

		if ( ! $id || is_wp_error( $id ) ) {
			self::remove_files( $answers );

			return false;
		}

		set_transient( $sum, 1, 10 * MINUTE_IN_SECONDS );

		if ( $is_spam ) {
			return true;
		}

		self::mail( $id, $form, $answers, $name, $who['mail'], $post );

		do_action( 'blocklify_ai_form_received', $id, $old );

		Newsletter::take( $id, $form, (bool) wp_list_filter( $answers, array( 'kind' => 'consent' ) ), self::has_agreed( $answers ) );
		Hook::send( $id );

		/**
		 * Fires when somebody has sent a form, after it was kept and mailed. The place to hand an address to a newsletter
		 * plugin:
		 *
		 *     add_action( 'blocklify_ai_form_sent', function ( $message ) {
		 *         if ( 'Newsletter' === $message['form'] && $message['agreed'] ) {
		 *             my_newsletter_add( $message['email'], $message['name'] );
		 *         }
		 *     } );
		 *
		 * @param array $message id, form (its name), page (id), name, email, phone, agreed (every "Yes, I agree" of the form
		 *                       is ticked, and there is one), answers (rows of label, kind, value).
		 */
		do_action(
			'blocklify_ai_form_sent',
			array(
				'id'      => $id,
				'form'    => $form['name'],
				'page'    => $post,
				'name'    => $who['person'],
				'email'   => $who['mail'],
				'phone'   => $who['tel'],
				'agreed'  => self::has_agreed( $answers ),
				'answers' => array_map(
					static function ( $answer ) {
						unset( $answer['file'] );
						return $answer;
					},
					$answers
				),
			)
		);

		return true;
	}

	/**
	 * @param array[] $answers
	 * @return bool
	 */
	private static function has_agreed( $answers ) {
		$asked = wp_list_filter( $answers, array( 'kind' => 'consent' ) );

		return $asked && count( $asked ) === count( array_filter( wp_list_pluck( $asked, 'value' ) ) );
	}

	/**
	 * Without a service on the outside: words the owner does not want in comments either, and what only advertising does.
	 *
	 * @param string[] $who
	 * @param string   $text
	 * @return bool
	 */
	private static function looks_like_spam( $who, $text ) {
		if ( preg_match( '~https?://|www\.|\[url|<a\s~i', $who['name'] . $who['phone'] ) || preg_match( '~\[url[=\]]|<a\s+href~i', $text ) || preg_match_all( '~https?://~i', $text ) > 3 ) {
			return true;
		}

		return wp_check_comment_disallowed_list( $who['name'], $who['email'], '', $text, '', '' );
	}

	/**
	 * @param array[] $answers
	 * @return string
	 */
	private static function as_text( $answers ) {
		$text = '';

		foreach ( $answers as $answer ) {
			$value = Questions::show( $answer['kind'], $answer['value'] );
			$text .= '' === $value ? '' : $answer['label'] . ( preg_match( '/[?:!.]$/u', $answer['label'] ) ? '' : ':' ) . ( 'longtext' === $answer['kind'] ? "\n" : ' ' ) . $value . "\n" . ( 'longtext' === $answer['kind'] ? "\n" : '' );
		}

		return trim( $text );
	}

	/**
	 * @param int     $id
	 * @param array   $form
	 * @param array[] $answers
	 * @param string  $name
	 * @param string  $email
	 * @param int     $post
	 */
	private static function mail( $id, $form, $answers, $name, $email, $post ) {
		$site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$text  = self::as_text( $answers );
		$files = array_filter( array_column( $answers, 'file' ) );
		$body  = $text . "\n\n--\n"
			/* translators: %s: address of a page */
			. sprintf( __( 'Sent from %s', 'mantrabrain-starter-sites' ), $post && 'publish' === get_post_status( $post ) ? get_permalink( $post ) : home_url( '/' ) )
			. "\n" . ( $files ? __( 'The files are kept safely with the message:', 'mantrabrain-starter-sites' ) . "\n" : '' ) . blocklify_ai_url( 'messages/' . $id );
		$title = ! empty( $form['subject'] ) ? $form['subject'] : (
			$form['name']
				/* translators: 1: name of the site, 2: name of the form, 3: name of the sender */
				? sprintf( __( '[%1$s] %2$s: %3$s', 'mantrabrain-starter-sites' ), $site, $form['name'], $name )
				/* translators: 1: name of the site, 2: name of the sender */
				: sprintf( __( '[%1$s] Message from %2$s', 'mantrabrain-starter-sites' ), $site, $name )
		);

		$sent = wp_mail( Form::receivers( $form ), $title, $body, $email ? array( 'Reply-To: ' . $email ) : array() );
		update_post_meta( $id, '_mailed', $sent ? 'yes' : 'no' );

		if ( ! empty( $form['copy'] ) && $email ) {
			// Nobody can use the form to send links to other people.
			$own = preg_replace( '~(?:https?://|www\.)\S+~i', __( '(link)', 'mantrabrain-starter-sites' ), $text );
			/* translators: %s: name of the site */
			wp_mail( $email, sprintf( __( 'Your message to %s', 'mantrabrain-starter-sites' ), $site ), ( $form['thanks'] ? $form['thanks'] : __( 'Thank you. Your message has arrived, and we will answer soon.', 'mantrabrain-starter-sites' ) ) . "\n\n" . __( 'This is what you sent us:', 'mantrabrain-starter-sites' ) . "\n\n" . $own . "\n\n--\n" . $site . "\n" . home_url( '/' ) );
		}
	}

	/*
	 * Files.
	 */

	/**
	 * @param array[] $answers
	 */
	private static function remove_files( $answers ) {
		foreach ( is_array( $answers ) ? $answers : array() as $answer ) {
			if ( ! empty( $answer['file']['file'] ) ) {
				Files::remove( $answer['file'] );
			}
		}
	}

	/**
	 * A message goes, and its files go with it.
	 *
	 * @param int $id
	 */
	public static function forget_files( $id ) {
		if ( self::TYPE === get_post_type( $id ) ) {
			self::remove_files( get_post_meta( $id, '_answers', true ) );
		}
	}

	/**
	 * Download of one file.
	 */
	public static function file() {
		$id = isset( $_GET['message'] ) ? absint( $_GET['message'] ) : 0;
		$n  = isset( $_GET['n'] ) ? absint( $_GET['n'] ) : 0;

		if ( ! self::may_read() || ! check_admin_referer( 'blocklify_ai_messages' ) ) {
			wp_die( esc_html__( 'Your account may not do this. Ask an administrator of the site.', 'mantrabrain-starter-sites' ), '', array( 'response' => 403 ) );
		}

		$answers = self::TYPE === get_post_type( $id ) ? get_post_meta( $id, '_answers', true ) : array();
		Files::send( isset( $answers[ $n ]['file'] ) ? $answers[ $n ]['file'] : array( 'name' => '' ) );
	}

	/*
	 * The screen.
	 */

	/**
	 * In the menu, with the number of new ones.
	 */
	public static function menu() {
		if ( ! self::may_read() ) {
			return;
		}

		$new = self::unread();
		add_submenu_page( 'blocklify-ai', '', __( 'Messages', 'mantrabrain-starter-sites' ) . ( $new ? ' <span class="awaiting-mod"><span aria-hidden="true">' . number_format_i18n( $new ) . '</span><span class="screen-reader-text">' . esc_html( sprintf( /* translators: %s: number */ _n( '%s new message', '%s new messages', $new, 'mantrabrain-starter-sites' ), number_format_i18n( $new ) ) ) . '</span></span>' : '' ), 'edit_others_pages', 'admin.php?page=blocklify-ai#/messages', '', 3 );
	}

	/**
	 * What the screen starts with.
	 *
	 * @return array|null Null for whoever may not read messages.
	 */
	public static function for_screen() {
		return self::may_read() ? array(
			'unread' => self::unread(),
			'csv'    => add_query_arg( array( 'action' => 'blocklify_ai_csv', '_wpnonce' => wp_create_nonce( 'blocklify_ai_messages' ) ), admin_url( 'admin-post.php' ) ),
			'policy' => (bool) get_privacy_policy_url(),
			'mail'   => is_email( Settings::get( 'form_email' ) ) ? Settings::get( 'form_email' ) : get_option( 'admin_email' ),
		) : null;
	}

	/**
	 * How many nobody has read.
	 *
	 * @return int
	 */
	public static function unread() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One count over an index.
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $wpdb->posts p JOIN $wpdb->postmeta m ON m.post_id = p.ID AND m.meta_key = '_blocklify_unread' WHERE p.post_type = %s AND p.post_status = 'publish'", self::TYPE ) );
	}

	/**
	 * Routes of the screen.
	 */
	public static function routes() {
		$routes = array(
			array( 'GET', '/messages', 'rest_list' ),
			array( 'GET', '/messages/(?P<id>\d+)', 'rest_one' ),
			array( 'POST', '/messages', 'rest_do' ),
		);

		foreach ( $routes as $route ) {
			register_rest_route(
				Api::SPACE,
				$route[1],
				array(
					'methods'             => $route[0],
					'callback'            => array( __CLASS__, $route[2] ),
					'permission_callback' => array( __CLASS__, 'may_read' ),
				)
			);
		}
	}

	/**
	 * Query for the present filter.
	 *
	 * @param array $input find, form, state.
	 * @param array $more
	 * @return array
	 */
	private static function query( $input, $more = array() ) {
		$state = isset( $input['state'] ) ? $input['state'] : '';
		$args  = array(
			'post_type'              => self::TYPE,
			'post_status'            => 'spam' === $state ? self::SPAM : ( 'trash' === $state ? 'trash' : 'publish' ),
			'posts_per_page'         => self::PAGE,
			'orderby'                => array( 'date' => 'DESC', 'ID' => 'DESC' ),
			'update_post_term_cache' => false,
			'meta_query'             => array(), // phpcs:ignore WordPress.DB.SlowDBQuery -- A screen of the owner.
		);

		if ( isset( $input['find'] ) && is_string( $input['find'] ) && '' !== trim( $input['find'] ) ) {
			$args['s'] = sanitize_text_field( $input['find'] );
		}
		if ( 'unread' === $state ) {
			$args['meta_query'][] = array( 'key' => '_blocklify_unread', 'compare' => 'EXISTS' );
		}
		if ( isset( $input['form'] ) && is_string( $input['form'] ) && '' !== $input['form'] ) {
			// Messages from before forms had names are those without one.
			$args['meta_query'][] = '-' === $input['form'] ? array( 'relation' => 'OR', array( 'key' => '_form', 'compare' => 'NOT EXISTS' ), array( 'key' => '_form', 'value' => '' ) ) : array( 'key' => '_form', 'value' => sanitize_text_field( $input['form'] ) );
		}

		return array_merge( $args, $more );
	}

	/**
	 * WordPress keeps titles with "&amp;" in place of "&".
	 *
	 * @param \WP_Post $post
	 * @return string
	 */
	private static function name( $post ) {
		return html_entity_decode( $post->post_title, ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * A message for the list.
	 *
	 * @param \WP_Post $post
	 * @return array
	 */
	private static function row( $post ) {
		$page = (int) get_post_meta( $post->ID, '_page', true );

		return array(
			'id'      => $post->ID,
			'name'    => self::name( $post ),
			'email'   => (string) get_post_meta( $post->ID, '_email', true ),
			'phone'   => (string) get_post_meta( $post->ID, '_phone', true ),
			'form'    => (string) get_post_meta( $post->ID, '_form', true ),
			'time'    => (int) get_post_time( 'U', true, $post ),
			'date'    => get_the_date( '', $post ) . ', ' . get_the_time( '', $post ),
			'text'    => self::excerpt( $post ),
			'unread'  => (bool) get_post_meta( $post->ID, '_blocklify_unread', true ),
			'mailed'  => 'no' !== get_post_meta( $post->ID, '_mailed', true ),
			'news'    => (string) get_post_meta( $post->ID, '_news', true ),
			'hook'    => (string) get_post_meta( $post->ID, '_hook', true ),
			'state'   => self::SPAM === $post->post_status ? 'spam' : ( 'trash' === $post->post_status ? 'trash' : '' ),
			'page'    => $page && 'publish' === get_post_status( $page ) ? array( 'title' => html_entity_decode( get_the_title( $page ), ENT_QUOTES, 'UTF-8' ), 'url' => get_permalink( $page ) ) : null,
		);
	}

	/**
	 * What the message says, without what stands in the list anyway.
	 *
	 * @param \WP_Post $post
	 * @return string
	 */
	private static function excerpt( $post ) {
		$parts = array();

		foreach ( self::answers( $post ) as $answer ) {
			if ( ! in_array( $answer['kind'], array( 'person', 'mail', 'tel', 'consent' ), true ) && '' !== $answer['value'] ) {
				$parts[] = $answer['value'];
			}
		}

		return wp_trim_words( implode( ' · ', $parts ), 22, ' …' );
	}

	/**
	 * Answers as people read them.
	 *
	 * @param \WP_Post $post
	 * @return array[]
	 */
	private static function answers( $post ) {
		$list = get_post_meta( $post->ID, '_answers', true );

		if ( ! is_array( $list ) ) {
			// A message of version 2.0.0.
			$list = array(
				array( 'label' => __( 'Name', 'mantrabrain-starter-sites' ), 'kind' => 'person', 'value' => self::name( $post ) ),
				array( 'label' => __( 'Email', 'mantrabrain-starter-sites' ), 'kind' => 'mail', 'value' => (string) get_post_meta( $post->ID, '_email', true ) ),
				array( 'label' => __( 'Phone', 'mantrabrain-starter-sites' ), 'kind' => 'tel', 'value' => (string) get_post_meta( $post->ID, '_phone', true ) ),
				array( 'label' => __( 'Message', 'mantrabrain-starter-sites' ), 'kind' => 'longtext', 'value' => $post->post_content ),
			);
		}

		$out = array();

		foreach ( $list as $i => $answer ) {
			$out[] = array( 'label' => $answer['label'], 'kind' => $answer['kind'], 'value' => Questions::show( $answer['kind'], $answer['value'] ) )
				+ ( isset( $answer['file']['file'] ) ? array( 'size' => size_format( $answer['file']['size'] ), 'url' => add_query_arg( array( 'action' => 'blocklify_ai_file', 'message' => $post->ID, 'n' => $i, '_wpnonce' => wp_create_nonce( 'blocklify_ai_messages' ) ), admin_url( 'admin-post.php' ) ) ) : array() );
		}

		return $out;
	}

	public static function rest_list( $request ) {
		$query = new \WP_Query( self::query( $request->get_params(), array( 'paged' => max( 1, (int) $request['page'] ) ) ) );

		return rest_ensure_response( array_merge( array( 'items' => array_map( array( __CLASS__, 'row' ), $query->posts ), 'total' => (int) $query->found_posts, 'pages' => (int) $query->max_num_pages ), self::numbers() ) );
	}

	/**
	 * Forms and numbers for the filters.
	 *
	 * @return array
	 */
	private static function numbers() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- A screen of the owner, always fresh.
		$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT COALESCE( m.meta_value, '' ) AS form, COUNT(*) AS many FROM $wpdb->posts p LEFT JOIN $wpdb->postmeta m ON m.post_id = p.ID AND m.meta_key = '_form' WHERE p.post_type = %s AND p.post_status = 'publish' GROUP BY form ORDER BY many DESC LIMIT 100", self::TYPE ) );
		$counts = wp_count_posts( self::TYPE );
		$forms  = array();

		foreach ( $rows as $row ) {
			$forms[] = array( 'id' => '' === $row->form ? '-' : $row->form, 'name' => '' === $row->form ? __( 'Contact form', 'mantrabrain-starter-sites' ) : $row->form, 'count' => (int) $row->many );
		}

		return array(
			'forms'  => $forms,
			'unread' => self::unread(),
			'spam'   => isset( $counts->{self::SPAM} ) ? (int) $counts->{self::SPAM} : 0,
			'trash'  => isset( $counts->trash ) ? (int) $counts->trash : 0,
			'all'    => isset( $counts->publish ) ? (int) $counts->publish : 0,
			'days'   => (int) Settings::get( 'form_days' ),
		);
	}

	/**
	 * One message. Looking at it makes it read.
	 */
	public static function rest_one( $request ) {
		$post = get_post( (int) $request['id'] );

		if ( ! $post || self::TYPE !== $post->post_type ) {
			return new \WP_Error( 'no_message', __( 'This message is not here any more.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
		}

		delete_post_meta( $post->ID, '_blocklify_unread' );

		return rest_ensure_response( array( 'message' => array_merge( self::row( $post ), array( 'answers' => self::answers( $post ) ) ), 'unread' => self::unread() ) );
	}

	/**
	 * Something to do with messages: read, unread, trash, restore, spam, delete, or empty (spam or trash).
	 */
	public static function rest_do( $request ) {
		$do  = sanitize_key( (string) $request['do'] );
		$ids = array_slice( array_map( 'absint', (array) $request['ids'] ), 0, 200 );

		if ( 'readall' === $do ) {
			delete_post_meta_by_key( '_blocklify_unread' );
		}
		if ( 'empty' === $do ) {
			$ids = get_posts( self::query( array( 'state' => 'spam' === $request['state'] ? 'spam' : 'trash' ), array( 'posts_per_page' => 500, 'fields' => 'ids' ) ) );
			$do  = 'delete';
		}

		foreach ( $ids as $id ) {
			if ( self::TYPE !== get_post_type( $id ) ) {
				continue;
			}

			switch ( $do ) {
				case 'read':
					delete_post_meta( $id, '_blocklify_unread' );
					break;
				case 'unread':
					update_post_meta( $id, '_blocklify_unread', 1 );
					break;
				case 'trash':
				case 'spam':
				case 'restore':
					self::move( $id, $do );
					break;
				case 'delete':
					// Only what was put aside before.
					if ( 'publish' !== get_post_status( $id ) ) {
						wp_delete_post( $id, true );
					}
					break;
			}
		}

		return rest_ensure_response( self::numbers() );
	}

	/**
	 * Put aside or bring back. The trash of WordPress may be switched off, and it empties at once then; this one does not.
	 *
	 * @param int    $id
	 * @param string $where trash, spam or restore.
	 */
	private static function move( $id, $where ) {
		if ( 'trash' === $where ) {
			update_post_meta( $id, '_was', get_post_status( $id ) );
			update_post_meta( $id, '_put_aside', time() );
		}

		$status = 'trash' === $where ? 'trash' : ( 'spam' === $where ? self::SPAM : 'publish' );

		if ( 'restore' === $where && 'trash' === get_post_status( $id ) && self::SPAM === get_post_meta( $id, '_was', true ) ) {
			$status = self::SPAM;
		}

		wp_update_post( array( 'ID' => $id, 'post_status' => $status ) );
	}

	/*
	 * As a table.
	 */

	/**
	 * Download the messages of the present filter for a spreadsheet: one column for each question.
	 */
	public static function csv() {
		if ( ! self::may_read() || ! check_admin_referer( 'blocklify_ai_messages' ) ) {
			wp_die( esc_html__( 'Your account may not do this. Ask an administrator of the site.', 'mantrabrain-starter-sites' ), '', array( 'response' => 403 ) );
		}

		$input = array();
		foreach ( array( 'find', 'form', 'state' ) as $name ) {
			$input[ $name ] = isset( $_GET[ $name ] ) && is_string( $_GET[ $name ] ) ? sanitize_text_field( wp_unslash( $_GET[ $name ] ) ) : '';
		}

		$ids     = get_posts( self::query( $input, array( 'posts_per_page' => -1, 'fields' => 'ids', 'suppress_filters' => false ) ) );
		$head    = array( __( 'Date', 'mantrabrain-starter-sites' ), __( 'Form', 'mantrabrain-starter-sites' ), __( 'Page', 'mantrabrain-starter-sites' ) );
		$columns = array();
		$rows    = array();

		foreach ( array_chunk( $ids, 200 ) as $some ) {
			update_meta_cache( 'post', $some );

			foreach ( $some as $id ) {
				$post  = get_post( $id );
				$page  = (int) get_post_meta( $id, '_page', true );
				$cells = array();

				foreach ( self::answers( $post ) as $answer ) {
					// The same question twice in one form gets two columns.
					for ( $label = $answer['label'], $i = 2; isset( $cells[ $label ] ); $i++ ) {
						$label = $answer['label'] . ' ' . $i;
					}
					$columns[ $label ] = true;
					$cells[ $label ]   = $answer['value'];
				}

				$rows[] = array( array( get_the_date( 'Y-m-d', $post ) . ' ' . get_the_time( 'H:i', $post ), (string) get_post_meta( $id, '_form', true ), $page ? html_entity_decode( get_the_title( $page ), ENT_QUOTES, 'UTF-8' ) : '' ), $cells );
				clean_post_cache( $id );
			}
		}

		while ( ob_get_level() ) {
			ob_end_clean();
		}

		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( ( $input['form'] && '-' !== $input['form'] ? remove_accents( $input['form'] ) : 'messages' ) . '-' . wp_date( 'Y-m-d' ) ) . '.csv"' );

		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- The answer itself.
		echo "\xEF\xBB\xBF"; // So that Excel reads the letters right.
		fputcsv( $out, array_map( array( __CLASS__, 'cell' ), array_merge( $head, array_map( 'strval', array_keys( $columns ) ) ) ), ',', '"', '' );

		foreach ( $rows as $row ) {
			$line = $row[0];
			foreach ( array_keys( $columns ) as $label ) {
				$line[] = isset( $row[1][ $label ] ) ? $row[1][ $label ] : '';
			}
			fputcsv( $out, array_map( array( __CLASS__, 'cell' ), $line ), ',', '"', '' );
		}

		exit;
	}

	/**
	 * A cell that a spreadsheet cannot take for a formula.
	 *
	 * @param string $value
	 * @return string
	 */
	public static function cell( $value ) {
		$value = (string) $value;

		// Phone numbers begin with a plus and are harmless.
		return preg_match( '/^[\s]*[=+\-@\t\r|%]/', $value ) && ! preg_match( '/^\+\d[\d ]{3,20}$/', $value ) ? "'" . $value : $value;
	}

	/*
	 * Privacy.
	 */

	/**
	 * Once a day: delete what is older than the owner wants, old spam, and what was deleted 30 days ago.
	 */
	public static function tidy() {
		$days  = (int) Settings::get( 'form_days' );
		$month = gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS );
		$tasks = array(
			array( 'post_status' => self::SPAM, 'date_query' => array( array( 'column' => 'post_date_gmt', 'before' => $month ) ) ),
			array( 'post_status' => 'trash', 'meta_query' => array( array( 'key' => '_put_aside', 'value' => time() - 30 * DAY_IN_SECONDS, 'compare' => '<', 'type' => 'NUMERIC' ) ) ), // phpcs:ignore WordPress.DB.SlowDBQuery -- Once a day in the background.
		);

		if ( $days > 0 ) {
			$tasks[] = array( 'post_status' => array( 'publish', 'trash', self::SPAM ), 'date_query' => array( array( 'column' => 'post_date_gmt', 'before' => gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) ) ) );
		}

		foreach ( $tasks as $task ) {
			foreach ( get_posts( array_merge( array( 'post_type' => self::TYPE, 'numberposts' => 500, 'fields' => 'ids' ), $task ) ) as $id ) {
				wp_delete_post( $id, true );
			}
		}

		Form::tidy();
	}

	/**
	 * Services that get something from a form, for the privacy policy.
	 *
	 * @return string
	 */
	private static function services() {
		$news = Newsletter::services();
		$id   = Settings::get( 'news_service' );
		$text = '';

		if ( $id && 'mailpoet' !== $id && isset( $news[ $id ] ) ) {
			/* translators: %s: name of a service */
			$text .= sprintf( __( 'When you sign up for our newsletter with a form, your email address and your name go to %s, which sends it for us.', 'mantrabrain-starter-sites' ), $news[ $id ]['name'] ) . ' ';
		}
		if ( Settings::get( 'form_hook' ) ) {
			$host = (string) wp_parse_url( (string) Settings::get( 'form_hook' ), PHP_URL_HOST );
			/* translators: %s: name of a server */
			$text .= sprintf( __( 'What you send also goes to %s, a service we work with.', 'mantrabrain-starter-sites' ), $host ) . ' ';
		}
		if ( Settings::get( 'form_akismet' ) ) {
			$text .= __( 'To keep spam out, your message, your name, your email address, your address on the network (IP) and the name of your browser are checked by Akismet.', 'mantrabrain-starter-sites' ) . ' ';
		}
		if ( Settings::get( 'turnstile_key' ) ) {
			$text .= __( 'To keep robots out, pages with a form load Cloudflare Turnstile, which gets your address on the network (IP) and facts about your browser.', 'mantrabrain-starter-sites' ) . ' ';
		}

		return $text;
	}

	/**
	 * A text for the privacy page, offered by WordPress.
	 */
	public static function policy() {
		if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
			$days = (int) Settings::get( 'form_days' );
			wp_add_privacy_policy_content(
				'Blocklify',
				'<p>' . esc_html__( 'When you send us a form, we keep what you have written and the files you have added on this website, and get it by email, to answer you. We do not store your address on the network (IP).', 'mantrabrain-starter-sites' ) . ' '
				. esc_html( self::services() )
				/* translators: %d: number of days */
				. esc_html( $days ? sprintf( __( 'After %d days it is deleted here by itself.', 'mantrabrain-starter-sites' ), $days ) : __( 'We delete it when it is no longer needed.', 'mantrabrain-starter-sites' ) ) . '</p>'
			);
		}
	}

	public static function exporters( $list ) {
		$list['blocklify-ai'] = array( 'exporter_friendly_name' => __( 'Messages from forms', 'mantrabrain-starter-sites' ), 'callback' => array( __CLASS__, 'export' ) );

		return $list;
	}

	public static function erasers( $list ) {
		$list['blocklify-ai'] = array( 'eraser_friendly_name' => __( 'Messages from forms', 'mantrabrain-starter-sites' ), 'callback' => array( __CLASS__, 'erase' ) );

		return $list;
	}

	/**
	 * @param string $email
	 * @param int    $page
	 * @return \WP_Post[]
	 */
	private static function of( $email, $page = 1 ) {
		return get_posts( array( 'post_type' => self::TYPE, 'post_status' => array( 'publish', 'trash', self::SPAM ), 'numberposts' => 100, 'paged' => $page, 'orderby' => 'ID', 'order' => 'ASC', 'meta_key' => '_email', 'meta_value' => $email ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- A rare request of an administrator.
	}

	public static function export( $email, $page = 1 ) {
		$data = array();
		$list = self::of( $email, max( 1, (int) $page ) );

		foreach ( $list as $post ) {
			$rows = array( array( 'name' => __( 'Date', 'mantrabrain-starter-sites' ), 'value' => get_the_date( '', $post ) . ' ' . get_the_time( '', $post ) ) );
			foreach ( self::answers( $post ) as $answer ) {
				$rows[] = array( 'name' => $answer['label'], 'value' => nl2br( esc_html( $answer['value'] ) ) );
			}
			$data[] = array( 'group_id' => 'blocklify-messages', 'group_label' => __( 'Messages from forms', 'mantrabrain-starter-sites' ), 'item_id' => 'message-' . $post->ID, 'data' => $rows );
		}

		return array( 'data' => $data, 'done' => count( $list ) < 100 );
	}

	public static function erase( $email ) {
		$list = self::of( $email );

		foreach ( $list as $post ) {
			wp_delete_post( $post->ID, true );
		}

		return array( 'items_removed' => count( $list ), 'items_retained' => false, 'messages' => array(), 'done' => count( $list ) < 100 );
	}
}
