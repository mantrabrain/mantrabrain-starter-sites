<?php
/**
 * What a form can ask: the kinds of questions, ready sets of them, and how an answer is checked.
 *
 * @package Mantrio
 */

namespace Mantrio\Forms;

use Mantrio\Core\Text;
use Mantrio\Patterns\Fields as F;
use Mantrio\Patterns\Library;

defined( 'ABSPATH' ) || exit;

/**
 * Questions class.
 */
final class Questions {

	const MOST = 20;

	/**
	 * Kinds that offer answers to choose from.
	 */
	const PICK = array( 'select', 'radio', 'checks' );

	/**
	 * Kinds of the add-on Mantrio Pro. They stay in the data while it is switched off, and are not shown.
	 */
	const KEEP = array( 'step', 'slot', 'total' );

	/**
	 * Names of the kinds. They share a list with the parts of the free layout, so no slug may be in both.
	 *
	 * @return string[]
	 */
	public static function kinds() {
		$kinds = array(
			'person'   => __( 'Name', 'mantrabrain-starter-sites' ),
			'mail'     => __( 'Email', 'mantrabrain-starter-sites' ),
			'tel'      => __( 'Phone', 'mantrabrain-starter-sites' ),
			'short'    => __( 'Short answer', 'mantrabrain-starter-sites' ),
			'longtext' => __( 'Long answer', 'mantrabrain-starter-sites' ),
			'select'   => __( 'Choose from a list', 'mantrabrain-starter-sites' ),
			'radio'    => __( 'Choose one', 'mantrabrain-starter-sites' ),
			'checks'   => __( 'Choose several', 'mantrabrain-starter-sites' ),
			'date'     => __( 'Date', 'mantrabrain-starter-sites' ),
			'coming'   => __( 'Date, from today on', 'mantrabrain-starter-sites' ),
			'clock'    => __( 'Time', 'mantrabrain-starter-sites' ),
			'amount'   => __( 'Number', 'mantrabrain-starter-sites' ),
			'consent'  => __( 'Yes, I agree', 'mantrabrain-starter-sites' ),
			'rating'   => __( 'Stars, one to five', 'mantrabrain-starter-sites' ),
			'publish'  => __( 'Yes, you may show it', 'mantrabrain-starter-sites' ),
			'file'     => __( 'File', 'mantrabrain-starter-sites' ),
		);

		if ( ! Files::works() ) {
			unset( $kinds['file'] );
		}

		/**
		 * Filters the kinds of questions. Whoever adds one draws it with mantrio_form_question and checks it with
		 * mantrio_form_answer.
		 *
		 * @param string[] $kinds slug => name.
		 */
		return (array) apply_filters( 'mantrio_question_kinds', $kinds );
	}

	/**
	 * Fields of a section that has a form.
	 *
	 * @param string   $start One of starts().
	 * @param string[] $for   Only for this kind of a part of the free layout.
	 * @param bool     $has_email The section shows an email address of its own.
	 * @return array[]
	 */
	public static function fields( $start = 'contact', $for = array(), $has_email = false ) {
		$starts  = self::starts();
		$start   = $starts[ $start ];
		$sending = array( 'group' => 'sending', 'ai' => false );
		$all     = array_keys( self::kinds() );
		$fields  = array(
			'fields'   => array(
				'type'    => 'items',
				'fields'  => array(
					// "file" stays allowed where the server cannot keep files, so that no question is lost; it is just not shown.
					'kind'    => array( 'type' => 'kind', 'choices' => array_values( array_unique( array_merge( $all, array( 'file' ), self::KEEP ) ) ), 'default' => 'short', 'change' => true, 'about' => 'person is the name of the sender, mail the email address, tel the phone number, short one line, longtext several lines, select one of many options, radio one of two to five options, checks any of the options, date any day such as a birthday, coming a day from today on such as a booking, clock a time of day, amount a number, consent a sentence people agree to with a tick, rating one to five stars, publish the permission to show this review on the website, also with a tick' ),
					'label'   => F::text() + array( 'name' => __( 'Question', 'mantrabrain-starter-sites' ), 'about' => 'One to six words. For consent and publish: the whole sentence, beginning with I agree or You may' ),
					'options' => F::long() + array( 'for' => self::PICK, 'about' => 'Only for select, radio and checks: the answers to choose from, one in each line. Otherwise empty' ),
					'hint'    => F::text() + array( 'for' => array_values( array_diff( $all, array( 'consent', 'publish' ) ) ), 'about' => 'Usually empty. A short hint when the question needs one' ),
					'need'    => array( 'type' => 'toggle', 'default' => false, 'ai' => true, 'about' => 'Whether the answer is needed. Only for what the business cannot do without' ),
					'half'    => array( 'type' => 'toggle', 'default' => false, 'ai' => true, 'for' => array_values( array_diff( $all, array( 'longtext', 'consent', 'rating', 'publish' ) ) ), 'about' => 'Two short questions that belong together stand next to each other' ),
				),
				'default' => $start['fields'],
				'max'     => self::MOST,
				'starts'  => true,
			),
			'button'   => F::text( $start['button'] ),
			'thanks'   => F::long( $start['thanks'] ),
			'formname' => F::text( $start['title'] ) + $sending + array( 'help' => __( 'Only you see it. Messages are sorted by it.', 'mantrabrain-starter-sites' ) ),
			'mailto'   => F::text() + $sending + array( 'help' => __( 'Empty: the address in the settings. Several are possible, with commas between them.', 'mantrabrain-starter-sites' ) ),
			'subject'  => F::text() + $sending + array( 'help' => __( 'Empty: the name of the form and of the sender.', 'mantrabrain-starter-sites' ) ),
			'goto'     => array( 'type' => 'url', 'default' => '', 'only' => 'pages' ) + $sending,
			'copy'     => array( 'type' => 'toggle', 'default' => false, 'help' => __( 'People get their answers by email. It needs a question for the email address.', 'mantrabrain-starter-sites' ) ) + $sending,
			'news'     => array( 'type' => 'toggle', 'default' => ! empty( $start['news'] ), 'help' => __( 'Choose the service under Settings, Forms. If the form asks "I agree", only who ticks it is added.', 'mantrabrain-starter-sites' ) ) + $sending,
		);

		// Only the contact form was there before people could choose the questions.
		if ( $has_email || $for ) {
			$fields['fields']['old'] = array( __CLASS__, 'old' );
		}
		if ( ! $has_email ) {
			$fields['email'] = F::text( '{email}' ) + array( 'hidden' => true, 'ai' => false, 'old' => array( __CLASS__, 'own_email' ) );
		}

		/**
		 * Filters the fields of one question.
		 *
		 * @param array[] $fields
		 */
		$fields['fields']['fields'] = (array) apply_filters( 'mantrio_question_fields', $fields['fields']['fields'] );

		/**
		 * Filters the fields of a form beside its questions.
		 *
		 * @param array[] $fields
		 */
		$fields = (array) apply_filters( 'mantrio_form_fields', $fields );

		foreach ( $for ? $fields : array() as $name => $field ) {
			$fields[ $name ]['for'] = $for;
		}

		return $fields;
	}

	/**
	 * The address behind the link people see if the plugin is ever removed.
	 *
	 * @return string
	 */
	public static function own_email() {
		return '{email}';
	}

	/**
	 * A question, short.
	 */
	private static function q( $kind, $label, $need = true, $half = false, $options = '', $hint = '' ) {
		return array( 'kind' => $kind, 'label' => $label, 'options' => $options, 'hint' => $hint, 'need' => $need, 'half' => $half );
	}

	/**
	 * Ready forms to start from.
	 *
	 * @return array[] slug => title, text, fields, button, thanks.
	 */
	public static function starts() {
		$starts = array(
			'contact'     => array(
				'title'  => __( 'Contact', 'mantrabrain-starter-sites' ),
				'text'   => __( 'Name, email and a message.', 'mantrabrain-starter-sites' ),
				'fields' => array( self::q( 'person', 'Your name' ), self::q( 'mail', 'Your email' ), self::q( 'longtext', 'Your message' ) ),
				'button' => 'Send message',
				'thanks' => 'Thank you. Your message has arrived, and we will answer soon.',
			),
			'appointment' => array(
				'title'  => __( 'Appointment or booking', 'mantrabrain-starter-sites' ),
				'text'   => __( 'People say what they need and when. You confirm it yourself.', 'mantrabrain-starter-sites' ),
				'fields' => array( self::q( 'person', 'Your name', true, true ), self::q( 'tel', 'Phone', true, true ), self::q( 'mail', 'Email' ), self::q( 'select', 'What is it about?', true, false, 'First visit<br>Follow-up<br>Something else' ), self::q( 'coming', 'Which day suits you?', true, true ), self::q( 'radio', 'What time of day?', false, true, 'Morning<br>Afternoon' ), self::q( 'longtext', 'Anything we should know?', false ) ),
				'button' => 'Ask for an appointment',
				'thanks' => 'Thank you. We will write to you to confirm the day and the time.',
			),
			'quote'       => array(
				'title'  => __( 'Quote', 'mantrabrain-starter-sites' ),
				'text'   => __( 'Everything you need to name a price.', 'mantrabrain-starter-sites' ),
				'fields' => array( self::q( 'person', 'Your name', true, true ), self::q( 'mail', 'Email', true, true ), self::q( 'checks', 'What do you need?', true, false, 'New work<br>Repair<br>Advice' ), self::q( 'longtext', 'Describe it in a few sentences' ), self::q( 'select', 'When should it start?', false, false, 'As soon as possible<br>In the next three months<br>Later' ), self::q( 'file', 'A photo or plan, if you have one', false ) ),
				'button' => 'Ask for a quote',
				'thanks' => 'Thank you. We will look at it and send you a price.',
			),
			'event'       => array(
				'title'  => __( 'Event sign-up', 'mantrabrain-starter-sites' ),
				'text'   => __( 'Who comes, and how many.', 'mantrabrain-starter-sites' ),
				'fields' => array( self::q( 'person', 'Your name', true, true ), self::q( 'mail', 'Email', true, true ), self::q( 'amount', 'How many people?', true, true ), self::q( 'tel', 'Phone', false, true ), self::q( 'longtext', 'Is there something you do not eat, or something you need?', false ) ),
				'button' => 'I am coming',
				'thanks' => 'Thank you. You are on the list, and we are looking forward to seeing you.',
			),
			'newsletter'  => array(
				'title'  => __( 'Newsletter', 'mantrabrain-starter-sites' ),
				'text'   => __( 'Collects email addresses for your news. You can download them as a list.', 'mantrabrain-starter-sites' ),
				'fields' => array( self::q( 'mail', 'Your email' ), self::q( 'consent', 'I agree to get news by email. I can stop it at any time.' ) ),
				'button' => 'Sign up',
				'thanks' => 'Thank you. You are on the list.',
			),
			'feedback'    => array(
				'title'  => __( 'Feedback', 'mantrabrain-starter-sites' ),
				'text'   => __( 'How was it? One click and a few words.', 'mantrabrain-starter-sites' ),
				'fields' => array( self::q( 'radio', 'How was it?', true, false, 'Very good<br>Good<br>Not so good' ), self::q( 'longtext', 'What should we keep, what should we change?', false ), self::q( 'person', 'Your name', false, true ), self::q( 'mail', 'Email, if you want an answer', false, true ) ),
				'button' => 'Send feedback',
				'thanks' => 'Thank you for taking the time. We read every answer.',
			),
			'review'      => array(
				'title'  => __( 'Ask for a review', 'mantrabrain-starter-sites' ),
				'text'   => __( 'Stars, a few words and a name. Whoever allows it can stand on your website.', 'mantrabrain-starter-sites' ),
				'fields' => array( self::q( 'rating', 'How many stars do you give us?', true, false, '', 'One star is poor, five stars are very good.' ), self::q( 'longtext', 'What was it like?' ), self::q( 'person', 'Your name', true, true, '', 'As others may read it, such as Anna K.' ), self::q( 'mail', 'Email', false, true, '', 'We never show it. With it we find your review again.' ), self::q( 'publish', 'You may show my words, my stars, my name and the date on your website. I can take this back at any time.', false ) ),
				'button' => 'Send my review',
				'thanks' => 'Thank you for taking the time. We read every review.',
			),
			'job'         => array(
				'title'  => __( 'Job application', 'mantrabrain-starter-sites' ),
				'text'   => __( 'With a CV as a file, kept private.', 'mantrabrain-starter-sites' ),
				'fields' => array( self::q( 'person', 'Your name', true, true ), self::q( 'mail', 'Email', true, true ), self::q( 'tel', 'Phone', false, true ), self::q( 'coming', 'When could you start?', false, true ), self::q( 'longtext', 'Why would you like to work with us?' ), self::q( 'file', 'Your CV', false ), self::q( 'consent', 'I agree that you keep my application until the job is filled.' ) ),
				'button' => 'Send application',
				'thanks' => 'Thank you. We read every application and will write to you.',
			),
		);

		if ( ! Files::works() ) {
			foreach ( $starts as $slug => $start ) {
				$starts[ $slug ]['fields'] = array_values( wp_list_filter( $start['fields'], array( 'kind' => 'file' ), 'NOT' ) );
			}
		}

		/**
		 * Filters the ready forms.
		 *
		 * @param array[] $starts slug => title, text, fields, button, thanks.
		 */
		return (array) apply_filters( 'mantrio_form_starts', $starts );
	}

	/**
	 * The questions of a contact form from before people could choose them.
	 *
	 * @param array $data
	 * @return array[]
	 */
	public static function old( $data ) {
		$list = array( self::q( 'person', __( 'Your name', 'mantrabrain-starter-sites' ) ), self::q( 'mail', __( 'Your email', 'mantrabrain-starter-sites' ) ) );

		if ( ! empty( $data['askphone'] ) ) {
			$list[] = self::q( 'tel', __( 'Your phone number', 'mantrabrain-starter-sites' ), false );
		}

		$list[] = self::q( 'longtext', __( 'Your message', 'mantrabrain-starter-sites' ) );

		return $list;
	}

	/*
	 * In a page.
	 */

	/**
	 * Questions of a section as the block keeps them: plain texts, no empty entries.
	 *
	 * @param array[] $list Entries of a section, ready to print.
	 * @return array[]
	 */
	public static function for_block( $list ) {
		$out = array();

		foreach ( $list as $row ) {
			$out[] = array_filter(
				/**
				 * Filters a question of a section as the block keeps it.
				 *
				 * @param array $question
				 * @param array $row      Data of the section, ready to print.
				 */
				(array) apply_filters(
					'mantrio_question_saved',
					array(
						'kind'    => $row['kind'],
						'label'   => Library::plain( $row['label'] ),
						'options' => in_array( $row['kind'], self::PICK, true ) ? array_map( array( Library::class, 'plain' ), Library::lines( $row['options'] ) ) : array(),
						'hint'    => Library::plain( $row['hint'] ),
						'need'    => (bool) $row['need'],
						'half'    => (bool) $row['half'],
					),
					$row
				)
			);
		}

		return $out;
	}

	/**
	 * Questions of a block, checked. Anybody who may write a page may write this list.
	 *
	 * @param mixed $list
	 * @return array[]
	 */
	public static function clean( $list ) {
		$kinds = self::kinds();
		$out   = array();

		foreach ( array_slice( is_array( $list ) ? array_values( $list ) : array(), 0, self::MOST ) as $i => $row ) {
			$kind = is_array( $row ) && isset( $row['kind'] ) && is_string( $row['kind'] ) ? $row['kind'] : '';

			if ( ! isset( $kinds[ $kind ] ) ) {
				continue;
			}

			$options = array();
			foreach ( in_array( $kind, self::PICK, true ) && isset( $row['options'] ) && is_array( $row['options'] ) ? $row['options'] : array() as $option ) {
				$option = is_scalar( $option ) ? trim( Text::line( $option ) ) : '';
				if ( '' !== $option ) {
					$options[] = mb_substr( $option, 0, 200 );
				}
			}

			$clean = array(
				'key'     => isset( $row['key'] ) ? sanitize_key( $row['key'] ) : 'q' . $i,
				'kind'    => $kind,
				'label'   => isset( $row['label'] ) && is_scalar( $row['label'] ) && '' !== trim( $row['label'] ) ? mb_substr( Text::lines( $row['label'] ), 0, 500 ) : $kinds[ $kind ],
				'options' => array_slice( array_values( array_unique( $options ) ), 0, 60 ),
				'hint'    => isset( $row['hint'] ) && is_scalar( $row['hint'] ) ? mb_substr( Text::line( $row['hint'] ), 0, 300 ) : '',
				'need'    => ! empty( $row['need'] ),
				'half'    => ! empty( $row['half'] ),
			);

			/**
			 * Filters a question of a block after it was checked. $row is what somebody may have typed.
			 *
			 * @param array $clean
			 * @param array $row
			 */
			$out[] = (array) apply_filters( 'mantrio_question_clean', $clean, $row );
		}

		return $out;
	}

	/*
	 * Answers.
	 */

	/**
	 * Check one answer.
	 *
	 * @param array $q     Question.
	 * @param mixed $value As it was sent, without slashes.
	 * @return array Clean value (a string, or strings), and what is wrong with it.
	 */
	public static function check( $q, $value ) {
		$kind  = $q['kind'];
		$error = '';

		if ( 'checks' === $kind ) {
			$value = array_values( array_intersect( $q['options'], array_map( array( Text::class, 'line' ), array_filter( (array) $value, 'is_string' ) ) ) );

			return array( $value, $q['need'] && $q['options'] && ! $value ? __( 'Choose at least one.', 'mantrabrain-starter-sites' ) : '' );
		}

		$value = is_string( $value ) ? $value : '';
		$value = 'longtext' === $kind ? mb_substr( Text::lines( $value ), 0, 5000 ) : mb_substr( Text::line( $value ), 0, 200 );

		if ( 'consent' === $kind || 'publish' === $kind ) {
			$value = $value ? 'yes' : '';

			return array( $value, $q['need'] && ! $value ? __( 'Please tick this box, or we cannot take your message.', 'mantrabrain-starter-sites' ) : '' );
		}

		if ( 'rating' === $kind ) {
			$value = in_array( $value, array( '1', '2', '3', '4', '5' ), true ) ? $value : '';

			return array( $value, $q['need'] && ! $value ? __( 'Choose one to five stars.', 'mantrabrain-starter-sites' ) : '' );
		}

		if ( '' === $value ) {
			if ( $q['need'] && ( ! in_array( $kind, self::PICK, true ) || $q['options'] ) ) {
				$error = in_array( $kind, self::PICK, true ) ? __( 'Choose one of the answers.', 'mantrabrain-starter-sites' ) : __( 'Please fill this in.', 'mantrabrain-starter-sites' );
			}

			return array( '', $error );
		}

		switch ( $kind ) {
			case 'mail':
				$error = is_email( $value ) ? '' : __( 'This email address does not look right. Please check it.', 'mantrabrain-starter-sites' );
				break;

			case 'tel':
				$error = preg_match( '~^[\d\s()+./x#*-]{4,40}$~i', $value ) && preg_match_all( '/\d/', $value ) >= 4 ? '' : __( 'Write the number with digits, for example +1 555 0100.', 'mantrabrain-starter-sites' );
				break;

			case 'amount':
				$error = is_numeric( str_replace( ',', '.', $value ) ) ? '' : __( 'Write a number.', 'mantrabrain-starter-sites' );
				break;

			case 'date':
			case 'coming':
				$error = preg_match( '/^(\d{4})-(\d\d)-(\d\d)$/', $value, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? '' : __( 'Write the date like this: 2027-03-31.', 'mantrabrain-starter-sites' );

				// Where the visitor is, it may still be the day before.
				if ( '' === $error && 'coming' === $kind && $value < wp_date( 'Y-m-d', time() - DAY_IN_SECONDS ) ) {
					$error = __( 'This day is over. Choose today or a later day.', 'mantrabrain-starter-sites' );
				}
				break;

			case 'clock':
				$error = preg_match( '/^([01]?\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $value ) ? '' : __( 'Write the time like this: 14:30.', 'mantrabrain-starter-sites' );
				break;

			case 'select':
			case 'radio':
				$value = in_array( $value, $q['options'], true ) ? $value : '';
				$error = '' === $value ? __( 'Choose one of the answers.', 'mantrabrain-starter-sites' ) : '';
				break;
		}

		return array( $value, $error );
	}

	/**
	 * An answer as people read it.
	 *
	 * @param string $kind
	 * @param mixed  $value
	 * @return string
	 */
	public static function show( $kind, $value ) {
		if ( is_array( $value ) ) {
			return implode( ', ', array_filter( $value, 'is_scalar' ) );
		}

		if ( 'rating' === $kind ) {
			/* translators: 1: number of stars, 2: most there can be */
			return $value ? sprintf( __( '%1$d of %2$d stars', 'mantrabrain-starter-sites' ), $value, 5 ) : '';
		}

		if ( 'consent' === $kind || 'publish' === $kind ) {
			return $value ? __( 'Yes', 'mantrabrain-starter-sites' ) : __( 'No', 'mantrabrain-starter-sites' );
		}

		if ( in_array( $kind, array( 'date', 'coming' ), true ) && preg_match( '/^\d{4}-\d\d-\d\d$/', $value ) ) {
			return (string) mysql2date( get_option( 'date_format' ), $value . ' 12:00:00' );
		}

		return (string) $value;
	}
}
