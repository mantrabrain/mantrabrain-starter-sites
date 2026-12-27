<?php
/**
 * Parts that other plugins only offer as a shortcode, as one block: their forms, and lists of the Pro versions of our
 * partners. People choose them by name. No shortcode is written into a page.
 *
 * @package Blocklify
 */

namespace Blocklify\Blocks;

defined( 'ABSPATH' ) || exit;

/**
 * Others class.
 */
final class Others {

	const NAME = 'blocklify-ai/plugin';

	/**
	 * Form plugins: name, tag, type of entry in which they keep their forms (empty where they have tables).
	 */
	const FORMS = array(
		'cf7'        => array( 'Contact Form 7', 'contact-form-7', 'wpcf7_contact_form' ),
		'wpforms'    => array( 'WPForms', 'wpforms', 'wpforms' ),
		'forminator' => array( 'Forminator', 'forminator_form', 'forminator_forms' ),
		'sureforms'  => array( 'SureForms', 'sureforms', 'sureforms_form' ),
		'gravity'    => array( 'Gravity Forms', 'gravityform', '' ),
		'fluent'     => array( 'Fluent Forms', 'fluentform', '' ),
		'ninja'      => array( 'Ninja Forms', 'ninja_form', '' ),
	);

	/**
	 * Parts without a choice: tag and what follows it.
	 */
	const PARTS = array(
		'ambikly:recent'      => array( 'ambikly_recently_viewed', '' ),
		'sikshya:levels'      => array( 'sikshya_membership_levels', '' ),
		'sikshya:leaderboard' => array( 'sikshya_leaderboard', ' limit="10"' ),
	);

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * The block. Its settings are in assets/blocks.js.
	 */
	public static function register() {
		register_block_type(
			self::NAME,
			array(
				'api_version'           => 3,
				'title'                 => __( 'From another plugin', 'mantrabrain-starter-sites' ),
				'description'           => __( 'A form or a list that another plugin has made. Choose it by its name.', 'mantrabrain-starter-sites' ),
				'icon'                  => 'admin-plugins',
				'category'              => Group::SLUG,
				'keywords'              => array( 'form', 'contact form 7', 'wpforms' ),
				'attributes'            => array( 'part' => array( 'type' => 'string', 'default' => '' ) ),
				'supports'              => array( 'html' => false, 'className' => false, 'customClassName' => false ),
				'editor_script_handles' => array( Group::SCRIPT ),
				'render_callback'       => array( __CLASS__, 'draw' ),
			)
		);
	}

	/**
	 * @param mixed $value
	 * @return string
	 */
	public static function clean( $value ) {
		return is_string( $value ) && ( isset( self::PARTS[ $value ] ) || ( preg_match( '/^form:([a-z0-9]+):[1-9]\d{0,9}$/', $value, $m ) && isset( self::FORMS[ $m[1] ] ) ) ) ? $value : '';
	}

	/**
	 * What can be chosen on this site.
	 *
	 * @param bool $forms Only forms.
	 * @return array[] value, label.
	 */
	public static function choices( $forms = false ) {
		$list = array();

		foreach ( self::FORMS as $id => $plugin ) {
			if ( ! shortcode_exists( $plugin[1] ) ) {
				continue;
			}
			foreach ( self::forms( $id, $plugin[2] ) as $form => $name ) {
				$list[] = array( 'value' => "form:$id:" . (int) $form, 'label' => $plugin[0] . ': ' . ( '' !== trim( $name ) ? html_entity_decode( wp_strip_all_tags( $name ), ENT_QUOTES, 'UTF-8' ) : '#' . (int) $form ) );
			}
		}

		$names = array(
			'ambikly:recent'      => __( 'Ambikly Pro: products seen before', 'mantrabrain-starter-sites' ),
			'sikshya:levels'      => __( 'Sikshya Pro: memberships', 'mantrabrain-starter-sites' ),
			'sikshya:leaderboard' => __( 'Sikshya Pro: leaderboard', 'mantrabrain-starter-sites' ),
		);

		foreach ( $forms ? array() : self::PARTS as $id => $part ) {
			if ( shortcode_exists( $part[0] ) ) {
				$list[] = array( 'value' => $id, 'label' => $names[ $id ] );
			}
		}

		return $list;
	}

	/**
	 * @param string $id
	 * @param string $type
	 * @return string[]
	 */
	private static function forms( $id, $type ) {
		$list = array();

		if ( $type ) {
			foreach ( get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'numberposts' => 100, 'orderby' => 'title', 'order' => 'ASC' ) ) as $post ) {
				$list[ $post->ID ] = $post->post_title;
			}

			return $list;
		}

		// Plugins of others may change; a list that cannot be read must not stop the editor.
		try {
			if ( 'gravity' === $id && class_exists( 'GFAPI' ) ) {
				foreach ( (array) \GFAPI::get_forms() as $form ) {
					$list[ $form['id'] ] = (string) $form['title'];
				}
			} elseif ( 'fluent' === $id && class_exists( 'FluentForm\App\Models\Form' ) ) {
				foreach ( \FluentForm\App\Models\Form::select( array( 'id', 'title' ) )->limit( 100 )->get() as $form ) {
					$list[ $form->id ] = (string) $form->title;
				}
			} elseif ( 'ninja' === $id && function_exists( 'Ninja_Forms' ) ) {
				foreach ( (array) Ninja_Forms()->form()->get_forms() as $form ) {
					$list[ $form->get_id() ] = (string) $form->get_setting( 'title' );
				}
			}
		} catch ( \Throwable $e ) {
			return array();
		}

		return $list;
	}

	/**
	 * Plugins with tables of their own answer for themselves.
	 *
	 * @param string $id
	 * @param int    $form
	 * @return bool
	 */
	private static function is_there( $id, $form ) {
		$type = self::FORMS[ $id ][2];

		return ! $type || ( $type === get_post_type( $form ) && 'trash' !== get_post_status( $form ) );
	}

	/**
	 * @param array $a part.
	 * @return string
	 */
	public static function draw( $a ) {
		$part = self::clean( isset( $a['part'] ) ? $a['part'] : '' );

		if ( ! $part ) {
			return '';
		}

		if ( isset( self::PARTS[ $part ] ) ) {
			list( $tag, $more ) = self::PARTS[ $part ];
		} else {
			$bits = explode( ':', $part );
			$tag  = self::FORMS[ $bits[1] ][1];
			$more = ' id="' . (int) $bits[2] . '"' . ( 'gravity' === $bits[1] ? ' title="false" description="false" ajax="true"' : '' );
		}

		// A form somebody has deleted shows visitors nothing, and not the error of its plugin.
		if ( ! shortcode_exists( $tag ) || ( isset( $bits ) && ! self::is_there( $bits[1], (int) $bits[2] ) ) ) {
			return '';
		}

		return trim( do_shortcode( "[$tag$more]" ) );
	}
}
