<?php
/**
 * A contact form without scripts: a block, a safe way to send it, and a list of the messages in the admin area.
 *
 * Mail from a web server gets lost easily. So every message is kept first and mailed second.
 * Without the plugin the block shows what is saved in it: a link to write an email.
 *
 * @package Blocklify
 */

namespace Blocklify\Forms;

use Blocklify\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Form class.
 */
final class Form {

	const BLOCK  = 'blocklify-ai/form';
	const TYPE   = 'blocklify_message';
	const ACTION = 'blocklify_ai_form';

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'receive' ) );
		add_action( 'admin_post_nopriv_' . self::ACTION, array( __CLASS__, 'receive' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporters' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'erasers' ) );

		if ( is_admin() ) {
			add_filter( 'manage_' . self::TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
			add_action( 'manage_' . self::TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
			add_action( 'add_meta_boxes_' . self::TYPE, array( __CLASS__, 'box' ) );
			add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		}
	}

	/**
	 * The block, and the place where messages are kept.
	 */
	public static function register() {
		register_post_type(
			self::TYPE,
			array(
				'labels'              => array(
					'name'               => __( 'Messages', 'blocklify-ai' ),
					'singular_name'      => __( 'Message', 'blocklify-ai' ),
					'edit_item'          => __( 'Message', 'blocklify-ai' ),
					'search_items'       => __( 'Search messages', 'blocklify-ai' ),
					'not_found'          => __( 'No messages yet. They appear here when someone uses a form of your site.', 'blocklify-ai' ),
					'not_found_in_trash' => __( 'No messages in the trash.', 'blocklify-ai' ),
				),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => 'blocklify-ai',
				'show_in_admin_bar'   => false,
				'exclude_from_search' => true,
				'supports'            => false,
				'capability_type'     => 'page',
				'capabilities'        => array( 'create_posts' => 'do_not_allow', 'edit_posts' => 'edit_others_pages' ),
				'map_meta_cap'        => true,
			)
		);

		wp_register_style( 'blocklify-ai-form', false, array(), BLOCKLIFY_AI_VERSION );
		wp_add_inline_style( 'blocklify-ai-form', self::css() );
		wp_register_script( 'blocklify-ai-form-block', plugins_url( 'assets/form-block.js', BLOCKLIFY_AI_FILE ), array( 'wp-blocks', 'wp-element', 'wp-i18n', 'wp-block-editor', 'wp-components', 'wp-server-side-render' ), BLOCKLIFY_AI_VERSION, true );
		wp_set_script_translations( 'blocklify-ai-form-block', 'blocklify-ai', BLOCKLIFY_AI_DIR . 'languages' );

		register_block_type(
			self::BLOCK,
			array(
				'api_version'           => 3,
				'title'                 => __( 'Contact form', 'blocklify-ai' ),
				'category'              => 'widgets',
				'icon'                  => 'email',
				'description'           => __( 'Name, email and message. Works without scripts.', 'blocklify-ai' ),
				'attributes'            => array(
					'button' => array( 'type' => 'string', 'default' => '' ),
					'thanks' => array( 'type' => 'string', 'default' => '' ),
					'phone'  => array( 'type' => 'boolean', 'default' => false ),
					'email'  => array( 'type' => 'string', 'default' => '' ),
				),
				'supports'              => array( 'html' => false, 'multiple' => true ),
				'style_handles'         => array( 'blocklify-ai-form' ),
				'editor_script_handles' => array( 'blocklify-ai-form-block' ),
				'render_callback'       => array( __CLASS__, 'render' ),
			)
		);
	}

	/**
	 * What the block saves. It is shown when the plugin is gone.
	 *
	 * @param string $button
	 * @param string $thanks
	 * @param bool   $phone
	 * @param string $email Address of the fallback link.
	 * @return string
	 */
	public static function markup( $button, $thanks, $phone, $email ) {
		$attrs = array_filter( array( 'button' => $button, 'thanks' => $thanks, 'phone' => $phone, 'email' => $email ) );
		$html  = $email ? '<p><a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a></p>' : '';

		return '<!-- wp:' . self::BLOCK . ' ' . ( $attrs ? serialize_block_attributes( $attrs ) . ' ' : '' ) . "-->\n" . $html . "\n<!-- /wp:" . self::BLOCK . " -->\n\n";
	}

	/**
	 * @return string
	 */
	private static function css() {
		return '.bk-form{display:grid;gap:16px;margin:0;text-align:start}'
			. '.bk-form p{margin:0}'
			. '.bk-form label{display:block;margin:0 0 6px;font-size:.95rem;font-weight:600;color:inherit}'
			. '.bk-form .bk-form__in{box-sizing:border-box;display:block;width:100%;max-width:none;min-height:48px;height:auto;margin:0;padding:12px 14px;border:1px solid color-mix(in srgb,currentColor 45%,transparent);border-radius:min(var(--bk-button-radius,10px),14px);background:transparent;color:inherit;font-size:1rem;line-height:1.4;box-shadow:none}'
			. '.bk-form textarea.bk-form__in{min-height:132px;resize:vertical}'
			. '.bk-form .bk-form__in:focus{outline:2px solid var(--bk-primary,currentColor);outline-offset:1px}'
			. '.bk-form button{justify-self:start;min-height:48px;margin:0;padding:13px 26px;border:0;border-radius:var(--bk-button-radius,10px);background:var(--bk-primary,#1f5eff);color:var(--bk-on-primary,#fff);font:inherit;font-weight:600;line-height:1.4;text-transform:none;letter-spacing:0;cursor:pointer}'
			. '.bk-form button:hover{filter:brightness(.92)}'
			. '.bk-form button:focus-visible{outline:2px solid currentColor;outline-offset:3px}'
			. '.bk-form__note{font-size:.875rem}'
			. '.bk-form__error{padding:12px 14px;border-radius:8px;background:#fbe9e6;color:#8c1f15}'
			. '.bk-form__done{padding:20px;border-radius:var(--bk-radius,14px);background:#e0f1e9;color:#0b4a34;font-size:1.1rem}'
			. '.bk-form__trap{position:absolute!important;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}';
	}

	/**
	 * The form.
	 *
	 * @param array $attrs
	 * @return string
	 */
	public static function render( $attrs ) {
		static $count = 0;

		$n     = ++$count;
		$id    = 'bk-form-' . $n;
		$post  = get_the_ID() ? get_the_ID() : get_queried_object_id();
		$state = self::state( $n );

		if ( ! empty( $state['done'] ) ) {
			$thanks = $attrs['thanks'] ? $attrs['thanks'] : __( 'Thank you. Your message has arrived, and we will answer soon.', 'blocklify-ai' );

			return '<div class="bk-form" id="' . esc_attr( $id ) . '"><p class="bk-form__done" role="status">' . esc_html( $thanks ) . '</p></div>';
		}

		$value  = static function ( $name ) use ( $state ) {
			return isset( $state['values'][ $name ] ) ? $state['values'][ $name ] : '';
		};
		$input  = static function ( $name, $label, $type, $auto, $need = true ) use ( $id, $value ) {
			$at = $id . '-' . $name;

			return '<p><label for="' . esc_attr( $at ) . '">' . esc_html( $label ) . ( $need ? '' : ' <span class="bk-form__note">' . esc_html__( '(optional)', 'blocklify-ai' ) . '</span>' ) . '</label>'
				. ( 'textarea' === $type
					? '<textarea class="bk-form__in" id="' . esc_attr( $at ) . '" name="bk_' . esc_attr( $name ) . '" rows="5" maxlength="5000" required>' . esc_textarea( $value( $name ) ) . '</textarea>'
					: '<input class="bk-form__in" id="' . esc_attr( $at ) . '" type="' . esc_attr( $type ) . '" name="bk_' . esc_attr( $name ) . '" value="' . esc_attr( $value( $name ) ) . '" maxlength="200" autocomplete="' . esc_attr( $auto ) . '"' . ( $need ? ' required' : '' ) . '>' )
				. '</p>';
		};
		$time    = time();
		$policy  = get_the_privacy_policy_link( '<p class="bk-form__note">', '</p>' );

		return '<form class="bk-form" id="' . esc_attr( $id ) . '" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">'
			. ( ! empty( $state['error'] ) ? '<p class="bk-form__error" role="alert">' . esc_html( $state['error'] ) . '</p>' : '' )
			. '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '">'
			. '<input type="hidden" name="bk_form" value="' . esc_attr( $post . '.' . $n . '.' . $time . '.' . self::sign( $post, $n, $time ) ) . '">'
			. '<p class="bk-form__trap" aria-hidden="true"><label>' . esc_html__( 'Leave this empty', 'blocklify-ai' ) . '<input type="text" name="bk_website" tabindex="-1" autocomplete="off"></label></p>'
			. $input( 'name', __( 'Your name', 'blocklify-ai' ), 'text', 'name' )
			. $input( 'email', __( 'Your email', 'blocklify-ai' ), 'email', 'email' )
			. ( $attrs['phone'] ? $input( 'phone', __( 'Your phone number', 'blocklify-ai' ), 'tel', 'tel', false ) : '' )
			. $input( 'message', __( 'Your message', 'blocklify-ai' ), 'textarea', '' )
			. $policy
			. '<button type="submit">' . esc_html( $attrs['button'] ? $attrs['button'] : __( 'Send', 'blocklify-ai' ) ) . '</button></form>';
	}

	/**
	 * @return string
	 */
	private static function sign( $post, $n, $time ) {
		return substr( wp_hash( 'blocklify-form|' . $post . '|' . $n . '|' . $time ), 0, 20 );
	}

	/**
	 * What happened to the form the visitor has just sent.
	 *
	 * @param int $n
	 * @return array
	 */
	private static function state( $n ) {
		// phpcs:ignore WordPress.Security.NonceVerification -- Only a name to look up.
		$key   = isset( $_GET['bk_form'] ) ? sanitize_key( wp_unslash( $_GET['bk_form'] ) ) : '';
		$state = $key ? get_transient( 'blocklify_ai_form_' . $key ) : null;

		return is_array( $state ) && $state['n'] === $n ? $state : array();
	}

	/**
	 * Take a message. Forms on cached pages have no session, so the form is signed instead of carrying a nonce.
	 */
	public static function receive() {
		// phpcs:disable WordPress.Security.NonceVerification -- See above; the signature is checked here.
		$parts = explode( '.', isset( $_POST['bk_form'] ) ? sanitize_text_field( wp_unslash( $_POST['bk_form'] ) ) : '' );
		$post  = isset( $parts[0] ) ? absint( $parts[0] ) : 0;
		$n     = isset( $parts[1] ) ? absint( $parts[1] ) : 0;
		$time  = isset( $parts[2] ) ? absint( $parts[2] ) : 0;

		if ( 4 !== count( $parts ) || ! hash_equals( self::sign( $post, $n, $time ), $parts[3] ) ) {
			wp_die( esc_html__( 'This form is not valid any more. Go back, reload the page and try again.', 'blocklify-ai' ), '', array( 'response' => 400, 'back_link' => true ) );
		}

		$text   = static function ( $name, $most ) {
			return isset( $_POST[ 'bk_' . $name ] ) && is_string( $_POST[ 'bk_' . $name ] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST[ 'bk_' . $name ] ) ), 0, $most ) : '';
		};
		$values = array(
			'name'    => $text( 'name', 200 ),
			'email'   => $text( 'email', 200 ),
			'phone'   => $text( 'phone', 60 ),
			'message' => isset( $_POST['bk_message'] ) && is_string( $_POST['bk_message'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['bk_message'] ) ), 0, 5000 ) : '',
		);
		// A robot fills the hidden field, or answers in no time. It gets the same thanks as everybody.
		$is_spam = ! empty( $_POST['bk_website'] ) || time() - $time < 2;
		// phpcs:enable

		$state = array( 'n' => $n, 'done' => true );
		$error = '';

		if ( '' === $values['name'] || '' === $values['message'] ) {
			$error = __( 'Fill in your name and your message.', 'blocklify-ai' );
		} elseif ( ! is_email( $values['email'] ) ) {
			$error = __( 'This email address does not look right. Please check it.', 'blocklify-ai' );
		} elseif ( ! $is_spam && ! self::may_send() ) {
			$error = __( 'You have sent several messages just now. Try again in a few minutes.', 'blocklify-ai' );
		}

		/**
		 * Filters whether a message is spam. Spam is not kept.
		 *
		 * @param bool  $is_spam
		 * @param array $values name, email, phone, message.
		 */
		if ( ! $error && ! apply_filters( 'blocklify_ai_form_is_spam', $is_spam, $values ) && ! self::keep( $values, $post ) ) {
			$error = __( 'Your message could not be kept. Please try again.', 'blocklify-ai' );
		}

		if ( $error ) {
			$state = array( 'n' => $n, 'error' => $error, 'values' => $values );
		}

		$key = strtolower( wp_generate_password( 20, false ) );
		set_transient( 'blocklify_ai_form_' . $key, $state, 10 * MINUTE_IN_SECONDS );

		$back = $post && 'publish' === get_post_status( $post ) ? get_permalink( $post ) : home_url( '/' );
		wp_safe_redirect( add_query_arg( 'bk_form', $key, $back ) . '#bk-form-' . $n, 303 );
		exit;
	}

	/**
	 * Five messages in ten minutes from one address on the network are enough. Only a hash of it is kept, for that time.
	 *
	 * @return bool
	 */
	private static function may_send() {
		$from  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key   = 'blocklify_ai_sent_' . substr( wp_hash( $from ), 0, 20 );
		$count = (int) get_transient( $key );
		set_transient( $key, $count + 1, 10 * MINUTE_IN_SECONDS );

		return $count < 5;
	}

	/**
	 * Keep the message, then mail it.
	 *
	 * @param string[] $values
	 * @param int      $post
	 * @return bool
	 */
	private static function keep( $values, $post ) {
		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => self::TYPE,
					'post_status'  => 'publish',
					'post_title'   => $values['name'],
					'post_content' => $values['message'],
					'post_author'  => 0,
					'meta_input'   => array( '_email' => $values['email'], '_phone' => $values['phone'], '_page' => $post ),
				)
			)
		);

		if ( ! $id || is_wp_error( $id ) ) {
			return false;
		}

		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$to   = Settings::get( 'form_email' );
		$body = $values['message'] . "\n\n--\n" . $values['name'] . "\n" . $values['email'] . ( $values['phone'] ? "\n" . $values['phone'] : '' )
			/* translators: %s: address of a page */
			. "\n\n" . sprintf( __( 'Sent from %s', 'blocklify-ai' ), $post ? get_permalink( $post ) : home_url( '/' ) );

		$sent = wp_mail(
			is_email( $to ) ? $to : get_option( 'admin_email' ),
			/* translators: 1: name of the site, 2: name of the sender */
			sprintf( __( '[%1$s] Message from %2$s', 'blocklify-ai' ), $site, $values['name'] ),
			$body,
			array( 'Reply-To: ' . $values['email'] )
		);
		update_post_meta( $id, '_mailed', $sent ? 'yes' : 'no' );

		do_action( 'blocklify_ai_form_received', $id, $values );

		return true;
	}

	/*
	 * The list of messages.
	 */

	/**
	 * @return string[]
	 */
	public static function columns() {
		return array(
			'cb'      => '<input type="checkbox">',
			'title'   => __( 'From', 'blocklify-ai' ),
			'message' => __( 'Message', 'blocklify-ai' ),
			'answer'  => __( 'Answer to', 'blocklify-ai' ),
			'date'    => __( 'Date', 'blocklify-ai' ),
		);
	}

	/**
	 * @param string $name
	 * @param int    $id
	 */
	public static function column( $name, $id ) {
		if ( 'message' === $name ) {
			echo esc_html( wp_trim_words( get_post_field( 'post_content', $id ), 24 ) );
			if ( 'no' === get_post_meta( $id, '_mailed', true ) ) {
				echo '<br><strong>' . esc_html__( 'The mail could not be sent. The message is only here.', 'blocklify-ai' ) . '</strong>';
			}
		} elseif ( 'answer' === $name ) {
			self::contact( $id );
		}
	}

	/**
	 * @param int $id
	 */
	private static function contact( $id ) {
		$email = get_post_meta( $id, '_email', true );
		$phone = get_post_meta( $id, '_phone', true );

		echo '<a href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a>';
		if ( $phone ) {
			echo '<br><a href="' . esc_url( 'tel:' . preg_replace( '/[^\d+]/', '', $phone ) ) . '">' . esc_html( $phone ) . '</a>';
		}
	}

	/**
	 * @param string[] $actions
	 * @param \WP_Post $post
	 * @return string[]
	 */
	public static function row_actions( $actions, $post ) {
		if ( self::TYPE === $post->post_type ) {
			unset( $actions['inline hide-if-no-js'] );
			if ( isset( $actions['edit'] ) ) {
				$actions['edit'] = '<a href="' . esc_url( get_edit_post_link( $post->ID ) ) . '">' . esc_html__( 'Read', 'blocklify-ai' ) . '</a>';
			}
		}

		return $actions;
	}

	/**
	 * One message.
	 */
	public static function box() {
		remove_meta_box( 'submitdiv', self::TYPE, 'side' );
		remove_meta_box( 'slugdiv', self::TYPE, 'normal' );
		add_meta_box(
			'blocklify-message',
			__( 'Message', 'blocklify-ai' ),
			static function ( $post ) {
				$page = (int) get_post_meta( $post->ID, '_page', true );

				echo '<h2 style="padding:0;font-size:1.3em">' . esc_html( $post->post_title ) . '</h2><p>';
				self::contact( $post->ID );
				echo '</p><div style="max-width:70ch;font-size:15px;line-height:1.6">' . wp_kses_post( wpautop( esc_html( $post->post_content ) ) ) . '</div><p>' . esc_html( get_the_date( '', $post ) . ' ' . get_the_time( '', $post ) );
				if ( $page && get_post( $page ) ) {
					echo ' · <a href="' . esc_url( get_permalink( $page ) ) . '">' . esc_html( get_the_title( $page ) ) . '</a>';
				}
				echo '</p><p><a class="button button-primary" href="' . esc_url( 'mailto:' . get_post_meta( $post->ID, '_email', true ) ) . '">' . esc_html__( 'Answer by email', 'blocklify-ai' ) . '</a> <a class="button" href="' . esc_url( get_delete_post_link( $post->ID ) ) . '">' . esc_html__( 'Move to trash', 'blocklify-ai' ) . '</a></p>';
			},
			self::TYPE,
			'normal'
		);
	}

	/*
	 * Privacy tools of WordPress.
	 */

	public static function exporters( $list ) {
		$list['blocklify-ai'] = array( 'exporter_friendly_name' => __( 'Messages from forms', 'blocklify-ai' ), 'callback' => array( __CLASS__, 'export' ) );

		return $list;
	}

	public static function erasers( $list ) {
		$list['blocklify-ai'] = array( 'eraser_friendly_name' => __( 'Messages from forms', 'blocklify-ai' ), 'callback' => array( __CLASS__, 'erase' ) );

		return $list;
	}

	/**
	 * @param string $email
	 * @return \WP_Post[]
	 */
	private static function of( $email ) {
		return get_posts( array( 'post_type' => self::TYPE, 'post_status' => array( 'publish', 'trash' ), 'numberposts' => 100, 'meta_key' => '_email', 'meta_value' => $email ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- A rare request of an administrator.
	}

	public static function export( $email, $page = 1 ) {
		$data = array();

		foreach ( 1 === (int) $page ? self::of( $email ) : array() as $post ) {
			$data[] = array(
				'group_id'    => 'blocklify-messages',
				'group_label' => __( 'Messages from forms', 'blocklify-ai' ),
				'item_id'     => 'message-' . $post->ID,
				'data'        => array(
					array( 'name' => __( 'Name', 'blocklify-ai' ), 'value' => $post->post_title ),
					array( 'name' => __( 'Email', 'blocklify-ai' ), 'value' => $email ),
					array( 'name' => __( 'Phone', 'blocklify-ai' ), 'value' => get_post_meta( $post->ID, '_phone', true ) ),
					array( 'name' => __( 'Message', 'blocklify-ai' ), 'value' => $post->post_content ),
				),
			);
		}

		return array( 'data' => $data, 'done' => true );
	}

	public static function erase( $email ) {
		$list = self::of( $email );

		foreach ( $list as $post ) {
			wp_delete_post( $post->ID, true );
		}

		return array( 'items_removed' => count( $list ), 'items_retained' => false, 'messages' => array(), 'done' => count( $list ) < 100 );
	}
}
