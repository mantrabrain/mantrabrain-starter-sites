<?php
/**
 * Forms without scripts: the block, and a safe way to send it.
 *
 * Mail from a web server gets lost easily. So every message is kept first (see Messages) and mailed second.
 * Without the plugin the block shows what is saved in it: a link to write an email.
 *
 * What a form asks and where it goes is never taken from the visitor. When a form is drawn, its definition is kept under
 * a fingerprint of itself, and the visitor only sends the signed fingerprint. So forms work in pages, popups and patterns,
 * and on pages a cache has kept for months.
 *
 * @package Mantrio
 */

namespace Mantrio\Forms;

use Mantrio\Builder\Language;
use Mantrio\Core\Text;
use Mantrio\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Form class.
 */
final class Form {

	const BLOCK  = 'mantrio/form';
	const TYPE   = 'mantrio-message';
	const ACTION = 'mantrio_form';
	const KNOWN  = 'mantrio_form_';

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'receive' ) );
		add_action( 'admin_post_nopriv_' . self::ACTION, array( __CLASS__, 'receive' ) );
		add_action( 'template_redirect', array( __CLASS__, 'fresh' ), 1 );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor' ) );
	}

	/**
	 * The block.
	 */
	public static function register() {
		wp_register_style( 'mantrio-form', false, array(), MANTRIO_VERSION );
		wp_add_inline_style( 'mantrio-form', self::css() );
		wp_register_script( 'mantrio-form-block', plugins_url( 'assets/form-block.js', MANTRIO_FILE ), array( 'wp-blocks', 'wp-element', 'wp-i18n', 'wp-block-editor', 'wp-components', 'wp-server-side-render', \Mantrio\Blocks\Group::SCRIPT ), MANTRIO_VERSION . '.' . filemtime( MANTRIO_DIR . 'assets/form-block.js' ), true );
		wp_set_script_translations( 'mantrio-form-block', 'mantrabrain-starter-sites', MANTRIO_DIR . 'languages' );

		// Without a list of fields it is the contact form of version 2.0: name, email, message.
		\Mantrio\Blocks\Group::block( 'form', array( 'icon' => 'email', 'render_callback' => array( __CLASS__, 'render' ) ) );
	}

	/**
	 * Kinds of questions and ready forms for the block editor.
	 */
	public static function editor() {
		$starts = array();

		foreach ( Questions::starts() as $slug => $start ) {
			$fields = array();
			foreach ( $start['fields'] as $row ) {
				$row['options'] = '' === $row['options'] ? array() : explode( '<br>', $row['options'] );
				$fields[]       = array_filter( $row );
			}
			$starts[] = array( 'name' => $slug, 'title' => $start['title'], 'description' => $start['text'], 'attributes' => array( 'fields' => $fields, 'button' => $start['button'], 'thanks' => $start['thanks'], 'formname' => $start['title'] ) );
		}

		wp_add_inline_script( 'mantrio-form-block', 'window.mantrioForm=' . wp_json_encode( array( 'kinds' => Questions::kinds(), 'starts' => $starts ), JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}

	/**
	 * What the block saves. The link is shown when the plugin is gone.
	 *
	 * @param array  $attrs Attributes of the block.
	 * @param string $email Address of the fallback link.
	 * @return string
	 */
	public static function markup( $attrs, $email = '' ) {
		$email = is_email( $email ) ? $email : '';
		$attrs = array_filter( array_merge( $attrs, array( 'email' => $email ) ) );
		$html  = $email ? '<p><a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a></p>' : '';

		return '<!-- wp:' . self::BLOCK . ' ' . ( $attrs ? serialize_block_attributes( $attrs ) . ' ' : '' ) . "-->\n" . $html . "\n<!-- /wp:" . self::BLOCK . " -->\n\n";
	}

	/**
	 * The form of a section.
	 *
	 * @param array  $d     Data of the section, ready to print.
	 * @param string $tone  Background it stands on.
	 * @param string $email Address of the fallback link.
	 * @param array  $more  More attributes.
	 * @return string
	 */
	public static function of_section( $d, $tone, $email = '', $more = array() ) {
		$plain = array( \Mantrio\Patterns\Library::class, 'plain' );

		$attrs = array_merge(
			array(
				'button'   => call_user_func( $plain, $d['button'] ),
				'thanks'   => self::bare( call_user_func( $plain, $d['thanks'] ) ),
				'fields'   => Questions::for_block( $d['fields'] ),
				'formname' => self::bare( call_user_func( $plain, $d['formname'] ) ),
				'mailto'   => self::bare( call_user_func( $plain, $d['mailto'] ) ),
				'subject'  => self::bare( call_user_func( $plain, $d['subject'] ) ),
				// In the studio, and when the page is gone, it is no address.
				'goto'     => 0 === strpos( $d['goto'], '#' ) ? '' : $d['goto'],
				'copy'     => (bool) $d['copy'],
				'news'     => ! empty( $d['news'] ),
				'tone'     => in_array( $tone, array( 'dark', 'brand' ), true ) ? $tone : '',
				// People are meant to pay with it. Without the add-on that takes the money it must not look as if they had.
				'needs'    => empty( $d['pro_pay'] ) || 'none' === $d['pro_pay'] ? '' : 'pay',
			),
			$more
		);

		/**
		 * Filters what the block of a form keeps.
		 *
		 * @param array $attrs
		 * @param array $d     Data of the section, ready to print.
		 */
		return self::markup( (array) apply_filters( 'mantrio_form_attributes', $attrs, $d ), $email );
	}

	/**
	 * A text without the marks of the studio.
	 *
	 * @param string $text
	 * @return string
	 */
	public static function bare( $text ) {
		return trim( preg_replace( '/\{\{.*?\}\}/', '', (string) $text ) );
	}

	/**
	 * @return string
	 */
	private static function css() {
		return '.mantrio-form{container-type:inline-size;margin:0;text-align:start;--f:var(--mantrio-primary,#1f5eff);--o:var(--mantrio-on-primary,#fff)}'
			. '.mantrio-form.is-dark{--f:#fff;--o:var(--mantrio-dark,#10131a)}.mantrio-form.is-brand{--f:var(--mantrio-on-primary,#fff);--o:var(--mantrio-primary,#1f5eff)}'
			. '.mantrio-form__grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px 16px}'
			. '.mantrio-form__grid>*{grid-column:1/-1;min-width:0}'
			. '@container (min-width:420px){.mantrio-form .mantrio-form__grid>.is-half{grid-column:auto}}'
			. '.mantrio-form p,.mantrio-form fieldset{margin:0;padding:0;border:0;min-width:0}'
			. '.mantrio-form label,.mantrio-form legend{display:block;margin:0 0 6px;padding:0;font-size:.95rem;font-weight:600;line-height:1.4;color:inherit}'
			. '.mantrio-form .mantrio-form__in{box-sizing:border-box;display:block;width:100%;max-width:none;min-height:50px;height:auto;margin:0;padding:12px 14px;border:1px solid color-mix(in srgb,currentColor 45%,transparent);border-radius:min(var(--mantrio-button-radius,10px),14px);background-color:transparent;color:inherit;font-family:inherit;font-size:1rem;line-height:1.4;box-shadow:none}'
			. '.mantrio-form textarea.mantrio-form__in{min-height:132px;resize:vertical}'
			. '.mantrio-form select.mantrio-form__in{appearance:none;padding-inline-end:42px;background:url("data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%23808080\' stroke-width=\'2.4\'%3E%3Cpath d=\'m6 9 6 6 6-6\'/%3E%3C/svg%3E") no-repeat right 13px center/18px}[dir=rtl] .mantrio-form select.mantrio-form__in{background-position:left 13px center}'
			. '.mantrio-form select option{background:#fff;color:#16181d}'
			. '.mantrio-form:is(.is-dark,.is-brand) :is(input,select){color-scheme:dark}'
			// The icon of the browser is black, also on a dark page.
			. '.mantrio-form ::-webkit-calendar-picker-indicator{width:20px;height:20px;padding:0;background:currentColor;opacity:.75;cursor:pointer;-webkit-mask:url("data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%23000\' stroke-width=\'1.8\' stroke-linecap=\'round\'%3E%3Cpath d=\'M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z\'/%3E%3C/svg%3E") center/18px 18px no-repeat;mask:url("data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%23000\' stroke-width=\'1.8\' stroke-linecap=\'round\'%3E%3Cpath d=\'M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z\'/%3E%3C/svg%3E") center/18px 18px no-repeat}'
			. '.mantrio-form [type=time]::-webkit-calendar-picker-indicator{-webkit-mask:url("data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%23000\' stroke-width=\'1.8\' stroke-linecap=\'round\'%3E%3Ccircle cx=\'12\' cy=\'12\' r=\'10\'/%3E%3Cpath d=\'M12 6v6l4 2\'/%3E%3C/svg%3E") center/18px 18px no-repeat;mask:url("data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%23000\' stroke-width=\'1.8\' stroke-linecap=\'round\'%3E%3Ccircle cx=\'12\' cy=\'12\' r=\'10\'/%3E%3Cpath d=\'M12 6v6l4 2\'/%3E%3C/svg%3E") center/18px 18px no-repeat}'
			. '.mantrio-form input[type=file].mantrio-form__in{padding:9px 10px}.mantrio-form ::file-selector-button{margin-inline-end:12px;padding:6px 12px;border:1px solid color-mix(in srgb,currentColor 45%,transparent);border-radius:6px;background:transparent;color:inherit;font:inherit;font-size:.9rem;cursor:pointer}'
			. '.mantrio-form .mantrio-form__in:focus{outline:2px solid var(--f);outline-offset:1px}'
			. '.mantrio-form .mantrio-form__pick{display:flex;align-items:flex-start;gap:10px;margin:0;padding:6px 0;font-weight:400;font-size:1rem;cursor:pointer}'
			. '.mantrio-form .mantrio-form__pick input{appearance:auto;flex:none;width:20px;height:20px;min-height:0;margin:.1em 0 0;padding:0;accent-color:var(--f)}'
			. '.mantrio-form .mantrio-form__pick input:focus-visible{outline:2px solid var(--f);outline-offset:2px}'
			// Stars: five radio buttons that lie over their drawings. Up to the chosen one they are full.
			. '.mantrio-form__stars{display:flex;margin-inline-start:-6px}.mantrio-form .mantrio-form__stars label{position:relative;display:grid;place-items:center;width:48px;height:48px;margin:0;border-radius:8px;cursor:pointer}'
			. '.mantrio-form .mantrio-form__stars input{position:absolute;inset:0;width:100%;height:100%;margin:0;opacity:0;cursor:pointer}.mantrio-form__stars svg{display:block;width:32px;height:32px;pointer-events:none}'
			. '.mantrio-form__stars span{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%);white-space:nowrap}'
			. '.mantrio-form__stars input:checked+svg{fill:var(--f);color:var(--f)}.mantrio-form__stars label:has(~label>:checked) svg{fill:var(--f);color:var(--f)}'
			. '@media(hover:hover){.mantrio-form__stars label:hover svg{stroke-width:2.6}}'
			. '.mantrio-form__stars label:focus-within{outline:2px solid var(--f);outline-offset:-2px}'
			. '.mantrio-form .mantrio-form__pick a,.mantrio-form__note a{color:inherit;text-decoration:underline}'
			. '.mantrio-form button{justify-self:start;min-height:48px;margin:0;padding:13px 26px;border:0;border-radius:var(--mantrio-button-radius,10px);background:var(--f);color:var(--o);font:inherit;font-weight:600;line-height:1.4;text-transform:none;letter-spacing:0;cursor:pointer}'
			. '.mantrio-form button:hover{filter:brightness(.92)}'
			. '.mantrio-form button:focus-visible{outline:2px solid currentColor;outline-offset:3px}.mantrio-form:is(.is-dark,.is-brand) button:focus-visible{outline-color:var(--f)}'
			. '.mantrio-form__note{font-size:.875rem;font-weight:400}.mantrio-form label+.mantrio-form__note,.mantrio-form legend+.mantrio-form__note{margin:-2px 0 8px;opacity:.85}'
			. '.mantrio-form .mantrio-form__bad{margin:6px 0 0;padding:5px 10px;border-radius:6px;background:#fbe9e6;color:#8c1f15;font-size:.9rem;font-weight:600}'
			. '.mantrio-form [aria-invalid=true]{border:2px solid #c0362c}'
			. '.mantrio-form .mantrio-form__error{padding:12px 14px;border-radius:8px;background:#fbe9e6;color:#8c1f15}.mantrio-form .mantrio-form__error a{color:inherit;text-decoration:underline}.mantrio-form__error ul{margin:6px 0 0;padding:0;padding-inline-start:20px}'
			. '.mantrio-form .mantrio-form__done{padding:20px;border-radius:var(--mantrio-radius,14px);background:#e0f1e9;color:#0b4a34;font-size:1.1rem}'
			. '.mantrio-form__trap{position:absolute!important;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}'
			. '@container (min-width:420px){.mantrio-form.is-inline .mantrio-form__grid{grid-template-columns:minmax(0,1fr) auto;align-items:end;gap:12px}.mantrio-form.is-inline .mantrio-form__grid>:is(.is-first,.mantrio-form__send){grid-column:auto}}'
			. '.mantrio-form__send{display:grid}'
			// Between other blocks, in themes that leave no room. Sections have their own.
			. ':where(.entry-content,.wp-block-post-content,.is-layout-constrained)>.mantrio-form.mantrio-form:where(:not(.mantrio-section *)){margin-block:24px}';
	}

	/*
	 * What a form is.
	 */

	/**
	 * Definition of a form: what it asks and what happens with the answers.
	 *
	 * @param array $attrs
	 * @return array
	 */
	private static function define( $attrs ) {
		if ( ! empty( $attrs['fields'] ) && is_array( $attrs['fields'] ) ) {
			$fields = Questions::clean( $attrs['fields'] );
		} else {
			// The keys are those pages in a cache still send.
			$fields = array();
			foreach ( Questions::old( array( 'askphone' => ! empty( $attrs['phone'] ) ) ) as $row ) {
				$names        = array( 'person' => 'name', 'mail' => 'email', 'tel' => 'phone', 'longtext' => 'message' );
				$row['key']   = $names[ $row['kind'] ];
				$row['label'] = wp_strip_all_tags( $row['label'] );
				$fields[]     = $row;
			}
			$fields = Questions::clean( $fields );
		}

		$text = static function ( $name, $most ) use ( $attrs ) {
			return isset( $attrs[ $name ] ) && is_string( $attrs[ $name ] ) ? mb_substr( Text::lines( self::bare( $attrs[ $name ] ) ), 0, $most ) : '';
		};

		$form = array(
			'name'    => Text::line( $text( 'formname', 100 ) ),
			'fields'  => $fields,
			'button'  => isset( $attrs['button'] ) && is_string( $attrs['button'] ) && '' !== $attrs['button'] ? $attrs['button'] : __( 'Send', 'mantrabrain-starter-sites' ),
			'thanks'  => $text( 'thanks', 1000 ),
			'mailto'  => Text::line( $text( 'mailto', 300 ) ),
			'subject' => Text::line( $text( 'subject', 200 ) ),
			'goto'    => esc_url_raw( $text( 'goto', 500 ), array( 'http', 'https' ) ),
			'copy'    => ! empty( $attrs['copy'] ),
		) + ( empty( $attrs['news'] ) ? array() : array( 'news' => true ) ) + ( empty( $attrs['needs'] ) || ! is_string( $attrs['needs'] ) ? array() : array( 'needs' => sanitize_key( $attrs['needs'] ) ) );

		/**
		 * Filters the definition of a form. It is kept on the server, and an answer is checked against it.
		 *
		 * @param array $form
		 * @param array $attrs What the block keeps.
		 */
		return (array) apply_filters( 'mantrio_form_definition', $form, $attrs );
	}

	/**
	 * Whether a form can do what it was made for. One that takes money needs an add-on which says that it can.
	 *
	 * @param array $form
	 * @return bool
	 */
	public static function is_ready( $form ) {
		/**
		 * Filters whether something a form needs is there.
		 *
		 * @param bool   $is_ready
		 * @param string $needs    For example pay.
		 * @param array  $form
		 */
		return empty( $form['needs'] ) || (bool) apply_filters( 'mantrio_form_ready', false, $form['needs'], $form );
	}

	/**
	 * What people see in place of a form that cannot work at the moment.
	 *
	 * @param array $form
	 * @return string
	 */
	private static function closed( $form ) {
		$to   = current( self::receivers( $form ) );
		$list = array();

		foreach ( $form['fields'] as $q ) {
			$list[] = self::bare( $q['label'] );
		}

		return '<p class="mantrio-form__error">' . esc_html__( 'This form is not available at the moment.', 'mantrabrain-starter-sites' ) . ' <a href="' . esc_url( 'mailto:' . $to . '?subject=' . rawurlencode( $form['name'] ) . '&body=' . rawurlencode( implode( ":\n", $list ) . ':' ) ) . '">' . esc_html__( 'Write us an email instead', 'mantrabrain-starter-sites' ) . '</a></p>';
	}

	/**
	 * Keep a definition, so that an answer can be checked against it. One small option for each form that ever stood on a
	 * page; the daily job takes away those nobody has seen for more than a year.
	 *
	 * @param array $form
	 * @return string Its fingerprint.
	 */
	private static function remember( $form ) {
		unset( $form['button'] );
		foreach ( $form['fields'] as $i => $q ) {
			$form['fields'][ $i ]['label']   = self::bare( $q['label'] );
			$form['fields'][ $i ]['options'] = array_map( array( __CLASS__, 'bare' ), $q['options'] );
			unset( $form['fields'][ $i ]['hint'], $form['fields'][ $i ]['half'] );
		}

		$id = substr( md5( (string) wp_json_encode( $form ) ), 0, 16 );

		// While somebody edits, every letter would make another one.
		if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return $id;
		}

		$known = get_option( self::KNOWN . $id );

		if ( ! is_array( $known ) || $known['seen'] < time() - MONTH_IN_SECONDS ) {
			update_option( self::KNOWN . $id, array( 'form' => $form, 'seen' => time() ), false );
		}

		return $id;
	}

	/**
	 * Take away definitions no page has shown for a long time.
	 */
	public static function tidy() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Once a day, only our own options.
		foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM $wpdb->options WHERE option_name LIKE %s LIMIT 500", $wpdb->esc_like( self::KNOWN ) . '%' ) ) as $name ) {
			$known = get_option( $name );

			if ( is_array( $known ) && isset( $known['seen'] ) && $known['seen'] < time() - 400 * DAY_IN_SECONDS ) {
				delete_option( $name );
			}
		}
	}

	/*
	 * On the page.
	 */

	/**
	 * The form. What a visitor has typed stands in it again after a mistake.
	 *
	 * @param array $attrs
	 * @return string
	 */
	public static function render( $attrs ) {
		return Text::still( self::draw( $attrs ) );
	}

	/**
	 * @param array $attrs
	 * @return string
	 */
	private static function draw( $attrs ) {
		static $count = 0;

		$n      = ++$count;
		$id     = 'mantrio-form-' . $n;
		$post   = is_singular() ? get_queried_object_id() : (int) get_the_ID();
		$state  = self::state( $n );
		$form   = self::define( $attrs );
		$tone   = isset( $attrs['tone'] ) && in_array( $attrs['tone'], array( 'dark', 'brand' ), true ) ? ' is-' . $attrs['tone'] : '';
		$inline = ! empty( $attrs['inline'] );
		$known  = self::remember( $form );
		// Who only corrects something is no robot, however fast it goes.
		$time   = isset( $state['time'] ) ? $state['time'] : time();
		$open   = '<%s class="mantrio-form' . $tone . ( $inline ? ' is-inline' : '' ) . '" id="' . esc_attr( $id ) . '"';

		if ( empty( $state['done'] ) && ! self::is_ready( $form ) ) {
			return sprintf( $open, 'div' ) . '>' . self::closed( $form ) . '</div>';
		}

		if ( ! empty( $state['done'] ) ) {
			$thanks = ! empty( $state['thanks'] ) ? $state['thanks'] : ( $form['thanks'] ? $form['thanks'] : __( 'Thank you. Your message has arrived, and we will answer soon.', 'mantrabrain-starter-sites' ) );

			return (string) apply_filters( 'mantrio_form_html', sprintf( $open, 'div' ) . '><p class="mantrio-form__done" role="status">' . nl2br( esc_html( $thanks ) ) . '</p></div>', $form, $id, $state );
		}

		$errors   = isset( $state['errors'] ) ? $state['errors'] : array();
		$rows     = '';
		$last     = '';
		$has_file = false;
		$agrees   = false;
		$policy   = get_the_privacy_policy_link();
		$is_look  = defined( 'REST_REQUEST' ) && REST_REQUEST && is_user_logged_in();
		$guard    = $is_look ? '' : Guard::box( (bool) $tone );
		$send     = '<div class="mantrio-form__send"><button type="submit">' . esc_html( $form['button'] ) . '</button></div>';
		// A page may say what the message is about.
		$about    = isset( $attrs['message'] ) && ! isset( $state['values'] ) ? (string) $attrs['message'] : '';

		foreach ( $form['fields'] as $i => $q ) {
			$value = isset( $state['values'][ $q['key'] ] ) ? $state['values'][ $q['key'] ] : '';

			if ( $about && 'longtext' === $q['kind'] ) {
				$value = $about;
				$about = '';
			}

			$html = self::question( $q, $id . '-' . $q['key'], $value, isset( $errors[ $q['key'] ] ) ? $errors[ $q['key'] ] : '', $policy, 0 === $i );

			/**
			 * Filters the HTML of one question.
			 *
			 * @param string $html
			 * @param array  $q
			 * @param array  $more  at (id), value, error, tone, look (only to look at, in an editor).
			 * @param array  $form
			 */
			$html = (string) apply_filters( 'mantrio_form_question', $html, $q, array( 'at' => $id . '-' . $q['key'], 'value' => $value, 'error' => isset( $errors[ $q['key'] ] ) ? $errors[ $q['key'] ] : '', 'look' => $is_look ), $form );

			$has_file = $has_file || 'file' === $q['kind'];
			$agrees   = $agrees || in_array( $q['kind'], array( 'consent', 'publish' ), true );

			// Next to a field stands only the button; what people agree to comes below.
			if ( $inline && $i ) {
				$last .= $html;
			} else {
				$rows .= $html;
			}
		}

		// Whoever is signed in could draw a form of their own through the REST API and have the site send its mail. Such a form is only to look at.
		$ticket  = $is_look ? '' : implode( '.', array( $known, $post, $n, $time, self::sign( $known, $post, $n, $time ) ) );

		$note = $policy && ! $agrees ? '<p class="mantrio-form__note">' . $policy . '</p>' : '';

		$html = sprintf( $open, 'form' ) . ' method="post" action="' . esc_url( add_query_arg( 'action', self::ACTION, admin_url( 'admin-post.php' ) ) ) . '"' . ( $has_file ? ' enctype="multipart/form-data"' : '' ) . '>'
			. '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '">'
			. '<input type="hidden" name="mantrio_form" value="' . esc_attr( $ticket ) . '">'
			. '<p class="mantrio-form__trap" aria-hidden="true"><label>' . esc_html__( 'Leave this empty', 'mantrabrain-starter-sites' ) . '<input type="text" name="mantrio_website" tabindex="-1" autocomplete="off"></label></p>'
			. '<div class="mantrio-form__grid">' . self::summary( $state, $form, $id ) . $rows . ( $inline ? $send . $last . $guard . $note : $guard . $note . $send ) . '</div></form>';

		/**
		 * Filters the HTML of a form, or of the thanks after it was sent ($state['done']).
		 *
		 * @param string $html
		 * @param array  $form
		 * @param string $id
		 * @param array  $state
		 */
		return (string) apply_filters( 'mantrio_form_html', $html, $form, $id, $state );
	}

	/**
	 * What is wrong, above the form, with a way to each place.
	 *
	 * @param array  $state
	 * @param array  $form
	 * @param string $id
	 * @return string
	 */
	private static function summary( $state, $form, $id ) {
		if ( ! empty( $state['error'] ) ) {
			return '<p class="mantrio-form__error" role="alert">' . esc_html( $state['error'] ) . '</p>';
		}

		if ( empty( $state['errors'] ) ) {
			return '';
		}

		$list = '';
		foreach ( $form['fields'] as $q ) {
			if ( isset( $state['errors'][ $q['key'] ] ) ) {
				$list .= '<li><a href="#' . esc_attr( $id . '-' . $q['key'] ) . '">' . esc_html( self::bare( $q['label'] ) ) . '</a></li>';
			}
		}

		$files = isset( $state['files'] ) && $state['files'] ? ' ' . __( 'You also have to choose your file again.', 'mantrabrain-starter-sites' ) : '';

		return '<div class="mantrio-form__error" role="alert">' . esc_html( __( 'It was not sent yet. Please look at this again:', 'mantrabrain-starter-sites' ) . $files ) . '<ul>' . $list . '</ul></div>';
	}

	/**
	 * One question.
	 *
	 * @param array  $q
	 * @param string $at     Id.
	 * @param mixed  $value  What was sent before.
	 * @param string $error
	 * @param string $policy Link to the privacy page.
	 * @param bool   $first
	 * @return string
	 */
	private static function question( $q, $at, $value, $error, $policy, $first ) {
		$kind  = $q['kind'];
		$name  = 'mantrio_' . $q['key'];
		$hint  = $q['hint'];
		$label = nl2br( esc_html( $q['label'] ), false );
		$spot  = preg_match( '/\{\{mantrio:([a-z0-9_.]+)\.label\}\}/', $q['label'], $m ) ? '<!--mantrio:' . $m[1] . '-->' : '';

		if ( 'file' === $kind ) {
			/* translators: %s: size, for example 5 MB */
			$hint .= ( $hint ? ' ' : '' ) . sprintf( __( 'PDF, photo, Word, OpenDocument or text, up to %s.', 'mantrabrain-starter-sites' ), size_format( Files::most() ) );
		}

		$tips   = trim( ( $hint ? $at . '-h ' : '' ) . ( $error ? $at . '-e' : '' ) );
		$state  = ( $q['need'] && 'checks' !== $kind ? ' required' : '' ) . ( $tips ? ' aria-describedby="' . esc_attr( $tips ) . '"' : '' ) . ( $error ? ' aria-invalid="true"' : '' );
		$extra  = $q['need'] ? '' : ' <span class="mantrio-form__note">' . esc_html__( '(optional)', 'mantrabrain-starter-sites' ) . '</span>';
		$hint   = $hint ? '<p class="mantrio-form__note" id="' . esc_attr( $at ) . '-h">' . esc_html( $hint ) . '</p>' : '';
		$bad    = $error ? '<p class="mantrio-form__bad" id="' . esc_attr( $at ) . '-e">' . esc_html( $error ) . '</p>' : '';
		$open   = '<div class="mantrio-form__q' . ( $q['half'] && ! in_array( $kind, array( 'longtext', 'consent', 'rating', 'publish' ), true ) ? ' is-half' : '' ) . ( $first ? ' is-first' : '' ) . '">';
		$text   = is_string( $value ) ? $value : '';
		$common = ' class="mantrio-form__in" id="' . esc_attr( $at ) . '" name="' . esc_attr( $name ) . '"';

		// Part of a free layout: the note stands before the element it means. In a section: inside of it.
		$open = $spot && substr_count( $m[1], '.' ) > 1 ? $spot . $open : $open . $spot;

		if ( 'consent' === $kind || 'publish' === $kind ) {
			return $open . '<label class="mantrio-form__pick"><input type="checkbox" id="' . esc_attr( $at ) . '" name="' . esc_attr( $name ) . '" value="yes"' . checked( $text, 'yes', false ) . $state . '><span>' . $label . $extra . '</span></label>'
				. ( $policy ? '<p class="mantrio-form__note" style="margin-inline-start:30px">' . $policy . '</p>' : '' ) . $bad . '</div>';
		}

		if ( 'rating' === $kind ) {
			$list = '';
			$star = \Mantrio\Design\Classes::svg( 'star', 32, 'none' );
			for ( $i = 1; $i < 6; $i++ ) {
				/* translators: %s: number */
				$words = sprintf( _n( '%s star', '%s stars', $i, 'mantrabrain-starter-sites' ), number_format_i18n( $i ) );
				$list .= '<label><input type="radio"' . ( 1 === $i ? ' id="' . esc_attr( $at ) . '"' : '' ) . ' name="' . esc_attr( $name ) . '" value="' . $i . '"' . checked( $text, (string) $i, false ) . ( $q['need'] ? ' required' : '' ) . '>' . $star . '<span>' . esc_html( $words ) . '</span></label>';
			}

			return $open . '<fieldset' . ( $tips ? ' aria-describedby="' . esc_attr( $tips ) . '"' : '' ) . '><legend>' . $label . $extra . '</legend>' . $hint . '<div class="mantrio-form__stars">' . $list . '</div></fieldset>' . $bad . '</div>';
		}

		if ( 'radio' === $kind || 'checks' === $kind ) {
			$list = '';
			foreach ( $q['options'] as $i => $option ) {
				$plain = self::bare( $option );
				$is_on = 'radio' === $kind ? $text === $plain : in_array( $plain, (array) $value, true );
				$list .= '<label class="mantrio-form__pick"><input type="' . ( 'radio' === $kind ? 'radio' : 'checkbox' ) . '"' . ( $i ? '' : ' id="' . esc_attr( $at ) . '"' ) . ' name="' . esc_attr( $name . ( 'checks' === $kind ? '[]' : '' ) ) . '" value="' . esc_attr( $plain ) . '"' . checked( $is_on, true, false ) . ( 'radio' === $kind && $q['need'] ? ' required' : '' ) . '><span>' . esc_html( $option ) . '</span></label>';
			}

			return $open . '<fieldset' . ( $tips ? ' aria-describedby="' . esc_attr( $tips ) . '"' : '' ) . '><legend>' . $label . $extra . '</legend>' . $hint . $list . '</fieldset>' . $bad . '</div>';
		}

		$types = array(
			'person' => array( 'text', ' autocomplete="name"' ),
			'mail'   => array( 'email', ' autocomplete="email"' ),
			'tel'    => array( 'tel', ' autocomplete="tel"' ),
			'amount' => array( 'number', ' min="0" step="any" inputmode="decimal"' ),
			'date'   => array( 'date', '' ),
			'coming' => array( 'date', ' min="' . esc_attr( wp_date( 'Y-m-d' ) ) . '"' ),
			'clock'  => array( 'time', '' ),
			'file'   => array( 'file', ' accept=".' . implode( ',.', array_keys( Files::types() ) ) . '"' ),
		);

		if ( 'longtext' === $kind ) {
			$field = '<textarea' . $common . ' rows="5" maxlength="5000"' . $state . '>' . esc_textarea( $text ) . '</textarea>';
		} elseif ( 'select' === $kind ) {
			$field = '<select' . $common . $state . '><option value="">' . esc_html__( 'Please choose', 'mantrabrain-starter-sites' ) . '</option>';
			foreach ( $q['options'] as $option ) {
				$plain  = self::bare( $option );
				$field .= '<option' . selected( $text, $plain, false ) . '>' . esc_html( $plain ) . '</option>';
			}
			$field .= '</select>';
		} else {
			list( $type, $more ) = isset( $types[ $kind ] ) ? $types[ $kind ] : array( 'text', '' );
			$field               = '<input' . $common . ' type="' . $type . '"' . ( 'file' === $type ? '' : ' value="' . esc_attr( $text ) . '"' . ( in_array( $type, array( 'text', 'email', 'tel' ), true ) ? ' maxlength="200"' : '' ) ) . $more . $state . '>';
		}

		return $open . '<label for="' . esc_attr( $at ) . '">' . $label . $extra . '</label>' . $hint . $field . $bad . '</div>';
	}

	/**
	 * @return string
	 */
	private static function sign( ...$parts ) {
		return substr( wp_hash( 'mantrio-form|' . implode( '|', $parts ) ), 0, 20 );
	}

	/**
	 * What happened to the form the visitor has just sent.
	 *
	 * @param int $n
	 * @return array
	 */
	private static function state( $n ) {
		// phpcs:ignore WordPress.Security.NonceVerification -- Only a name to look up.
		$key   = isset( $_GET['mantrio_form'] ) && is_string( $_GET['mantrio_form'] ) ? sanitize_key( wp_unslash( $_GET['mantrio_form'] ) ) : '';
		$state = $key ? get_transient( 'mantrio_sent_' . $key ) : null;

		return is_array( $state ) && $state['n'] === $n ? $state : array();
	}

	/**
	 * A page with an answer for one visitor belongs in no cache and in no search engine.
	 */
	public static function fresh() {
		// phpcs:ignore WordPress.Security.NonceVerification -- Only whether it is there.
		if ( ! isset( $_GET['mantrio_form'] ) ) {
			return;
		}

		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
	}

	/*
	 * Sending.
	 */

	/**
	 * Take a message. Forms on cached pages have no session, so the form is signed instead of carrying a nonce.
	 */
	public static function receive() {
		// phpcs:disable WordPress.Security.NonceVerification -- See above; the signature is checked here.
		if ( ! $_POST && ! empty( $_SERVER['CONTENT_LENGTH'] ) ) {
			/* translators: %s: size, for example 5 MB */
			wp_die( esc_html( sprintf( __( 'Your files are too large together. Go back and choose smaller ones, up to %s each.', 'mantrabrain-starter-sites' ), size_format( Files::most() ) ) ), '', array( 'response' => 413, 'back_link' => true ) );
		}

		$parts  = explode( '.', isset( $_POST['mantrio_form'] ) && is_string( $_POST['mantrio_form'] ) ? sanitize_text_field( wp_unslash( $_POST['mantrio_form'] ) ) : '' );
		$is_old = 4 === count( $parts );
		$known  = $is_old ? '' : sanitize_key( $parts[0] );
		$parts  = $is_old ? $parts : array_slice( $parts, 1 );
		$post   = isset( $parts[0] ) ? absint( $parts[0] ) : 0;
		$n      = isset( $parts[1] ) ? absint( $parts[1] ) : 0;
		$time   = isset( $parts[2] ) ? absint( $parts[2] ) : 0;
		$form   = null;

		if ( isset( $parts[3] ) && hash_equals( $is_old ? self::sign( $post, $n, $time ) : self::sign( $known, $post, $n, $time ), $parts[3] ) ) {
			$stored = $is_old ? null : get_option( self::KNOWN . $known );
			$form   = $is_old ? self::define( array( 'phone' => true ) ) : ( is_array( $stored ) ? $stored['form'] : null );
		}

		if ( ! $form ) {
			wp_die( esc_html__( 'This form is not valid any more. Go back, reload the page and try again.', 'mantrabrain-starter-sites' ), '', array( 'response' => 400, 'back_link' => true ) );
		}

		// What the visitor reads from here on is in the language of the page.
		Language::start( Language::of_form( $post ) );

		if ( ! self::is_ready( $form ) ) {
			wp_die( esc_html__( 'This form is not available at the moment.', 'mantrabrain-starter-sites' ), '', array( 'response' => 503, 'back_link' => true ) );
		}

		if ( ! self::may_try() ) {
			wp_die( esc_html__( 'There were too many tries from your address just now. Wait a few minutes and try again.', 'mantrabrain-starter-sites' ), '', array( 'response' => 429, 'back_link' => true ) );
		}

		// A page nobody has published yet sends no mail to addresses its writer chose.
		if ( $post && 'publish' !== get_post_status( $post ) ) {
			$form['mailto'] = '';
			$form['copy']   = false;
			$form['news']   = false;
		}

		$values = array();
		$errors = array();
		$files  = array();

		foreach ( $form['fields'] as $q ) {
			$key = $q['key'];

			/**
			 * Filters whether a question was asked at all, after the answers before it.
			 *
			 * @param bool  $asks
			 * @param array $q
			 * @param array $form
			 * @param array $values Answers so far, checked.
			 */
			if ( ! apply_filters( 'mantrio_form_asks', true, $q, $form, $values ) ) {
				$values[ $key ] = 'checks' === $q['kind'] ? array() : '';
				continue;
			}

			if ( 'file' === $q['kind'] ) {
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Checked in Files.
				list( $files[ $key ], $error ) = Files::check( isset( $_FILES[ 'mantrio_' . $key ] ) ? $_FILES[ 'mantrio_' . $key ] : null, $q['need'] );
			} else {
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Checked in Questions.
				list( $values[ $key ], $error ) = Questions::check( $q, isset( $_POST[ 'mantrio_' . $key ] ) ? wp_unslash( $_POST[ 'mantrio_' . $key ] ) : '' );

				/**
				 * Filters an answer after it was checked.
				 *
				 * @param array $checked Clean value, and what is wrong with it.
				 * @param array $q
				 * @param array $form
				 * @param array $values  Answers before it.
				 */
				list( $values[ $key ], $error ) = apply_filters( 'mantrio_form_answer', array( $values[ $key ], $error ), $q, $form, array_diff_key( $values, array( $key => 1 ) ) );
			}

			if ( $error ) {
				$errors[ $key ] = $error;
			}
		}

		$is_robot = ! empty( $_POST['mantrio_website'] );
		// phpcs:enable

		$state = array( 'n' => $n, 'done' => true );
		$error = '';
		// What is kept and mailed is for the owner.
		$take  = static function ( $files, $is_fast ) use ( $form, $values, $post ) {
			return Language::without(
				static function () use ( $form, $values, $files, $post, $is_fast ) {
					return Messages::take( $form, $values, $files, $post, $is_fast );
				}
			);
		};

		if ( ! $errors && ! $is_robot ) {
			if ( ! array_filter( $values ) && ! array_filter( $files ) ) {
				$error = __( 'The form is still empty.', 'mantrabrain-starter-sites' );
			} elseif ( ! Guard::is_person() ) {
				$error = __( 'We could not see whether you are a person. Wait until the box above the button is ticked, then send it again.', 'mantrabrain-starter-sites' );
			} elseif ( array_filter( $files ) && Files::is_full() ) {
				$error = __( 'This website cannot take files at the moment. Please send your message without them.', 'mantrabrain-starter-sites' );
			} elseif ( ! self::may_send( (bool) array_filter( $files ) ) ) {
				$error = __( 'You have sent several messages just now. Try again in a few minutes.', 'mantrabrain-starter-sites' );
			} elseif ( '' !== ( $refused = (string) apply_filters( 'mantrio_form_refuse', '', $form, $values, $post ) ) ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition, Squiz.PHP.DisallowMultipleAssignments -- The last question before it is kept: a reason, or nothing.
				$error = $refused;
			} elseif ( ! $take( $files, time() - $time < 2 ) ) {
				$error = __( 'Your message could not be kept. Please try again.', 'mantrabrain-starter-sites' );
			}
		} elseif ( $is_robot && array_filter( $values ) && self::may_send( false ) ) {
			// Some browsers fill in hidden fields on their own. So the message goes to the spam, and is not lost without a word.
			$take( array(), true );
		}

		// A robot that fills the hidden field gets the same thanks as everybody.
		if ( ! $is_robot && ( $error || $errors ) ) {
			$state = array( 'n' => $n, 'error' => $error, 'errors' => $errors, 'values' => $values, 'time' => $time, 'files' => array_filter( $files ) ? 1 : 0 );
		}

		if ( ! $is_robot && ! $error && ! $errors ) {
			/**
			 * Filters where people go after a message was kept, for example to pay.
			 *
			 * @param string $url
			 * @param int    $message 0 when it was taken for spam.
			 * @param array  $form
			 * @param array  $values
			 * @param array  $place   url (page of the form), n (number of the form on it).
			 */
			$next = (string) apply_filters( 'mantrio_form_next', '', Messages::$last, $form, $values, array( 'url' => self::back( $post ), 'n' => $n ) );

			if ( $next ) {
				wp_redirect( $next, 303 ); // phpcs:ignore WordPress.Security.SafeRedirect -- From a plugin and never from the visitor.
				exit;
			}
		}

		$goto = $form['goto'] && empty( $state['error'] ) && empty( $state['errors'] ) ? wp_validate_redirect( $form['goto'], '' ) : '';

		if ( $goto ) {
			wp_safe_redirect( $goto, 303 );
			exit;
		}

		wp_safe_redirect( self::tell( self::back( $post ), $n, $state ), 303 );
		exit;
	}

	/**
	 * Address of a page on which a form tells one visitor something.
	 *
	 * @param string $url
	 * @param int    $n     Number of the form on the page.
	 * @param array  $state done and thanks, or error.
	 * @return string
	 */
	public static function tell( $url, $n, $state ) {
		$key = strtolower( wp_generate_password( 20, false ) );
		set_transient( 'mantrio_sent_' . $key, array( 'n' => $n ) + $state, 10 * MINUTE_IN_SECONDS );

		return add_query_arg( 'mantrio_form', $key, $url ) . '#mantrio-form-' . $n;
	}

	/**
	 * The page the visitor came from.
	 *
	 * @param int $post
	 * @return string
	 */
	private static function back( $post ) {
		$from = wp_get_raw_referer();
		$from = $from ? wp_validate_redirect( $from, '' ) : '';

		if ( $from && 0 === strpos( set_url_scheme( $from ), set_url_scheme( home_url( '/' ) ) ) && false === strpos( $from, '/wp-admin/' ) ) {
			return remove_query_arg( 'mantrio_form', strtok( $from, '#' ) );
		}

		return $post && 'publish' === get_post_status( $post ) ? get_permalink( $post ) : home_url( '/' );
	}

	/**
	 * Five messages in ten minutes from one browser are enough, and thirty from one address on the network, which a whole
	 * office may share. Only hashes are kept, for that time.
	 *
	 * @param bool $has_files
	 * @return bool
	 */
	private static function may_send( $has_files ) {
		$from  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';

		/**
		 * Filters how many messages one browser may send in ten minutes.
		 *
		 * @param int $most
		 */
		$most   = max( 1, (int) apply_filters( 'mantrio_form_limit', 5 ) );
		$limits = array(
			array( 'mantrio_rate_' . substr( wp_hash( $from . '|' . $agent ), 0, 20 ), $most, 10 * MINUTE_IN_SECONDS ),
			array( 'mantrio_rate_' . substr( wp_hash( $from ), 0, 20 ), $most * 6, 10 * MINUTE_IN_SECONDS ),
		);

		if ( $has_files ) {
			// Nobody fills the disk through a form, and nobody uses up what all visitors have together.
			$limits[] = array( 'mantrio_rate_f' . substr( wp_hash( $from ), 0, 20 ), 10, HOUR_IN_SECONDS );
			$limits[] = array( 'mantrio_rate_files', 60, HOUR_IN_SECONDS );
		}

		return self::count( $limits );
	}

	/**
	 * Answers with mistakes are kept for some minutes, so that nobody has to type them again. Nobody fills the database that way.
	 *
	 * @return bool
	 */
	private static function may_try() {
		$from = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

		return self::count( array( array( 'mantrio_rate_t' . substr( wp_hash( $from ), 0, 20 ), 20 * max( 1, (int) apply_filters( 'mantrio_form_limit', 5 ) ), 10 * MINUTE_IN_SECONDS ) ) );
	}

	/**
	 * The first limit that is reached ends it: who is turned away does not count for the limits of everybody.
	 *
	 * @param array[] $limits Rows of name, most, seconds.
	 * @return bool Whether none of them is reached.
	 */
	private static function count( $limits ) {
		foreach ( $limits as $limit ) {
			$count = get_transient( $limit[0] );
			$count = is_array( $count ) && $count[1] > time() ? $count : array( 0, time() + $limit[2] );
			$is_ok = $count[0] < $limit[1];
			$count[0]++;
			set_transient( $limit[0], $count, max( 1, $count[1] - time() ) );

			if ( ! $is_ok ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Where the mail for a form goes.
	 *
	 * @param array $form
	 * @return string[]
	 */
	public static function receivers( $form ) {
		$list = array_slice( array_values( array_filter( preg_split( '/[\s,;<>‹›]+/u', isset( $form['mailto'] ) ? $form['mailto'] : '' ), 'is_email' ) ), 0, 10 );
		$own  = Settings::get( 'form_email' );

		return $list ? $list : array( is_email( $own ) ? $own : get_option( 'admin_email' ) );
	}
}
