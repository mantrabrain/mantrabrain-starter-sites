<?php
/**
 * Lists in the WordPress editor: the fields of an entry, and the settings of the block.
 *
 * The fields are the same in the block editor, where they stand in the sidebar, and in the classic editor, where they
 * stand in a box below the text.
 *
 * @package Mantrio
 */

namespace Mantrio\Lists;

use Mantrio\Admin\App;

defined( 'ABSPATH' ) || exit;

/**
 * Editor class.
 */
final class Editor {

	const NONCE = 'mantrio_entry';

	/**
	 * Hooks.
	 */
	public static function hooks() {
		if ( ! is_admin() ) {
			return;
		}

		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'fields' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'box' ), 10, 1 );
		add_action( 'save_post', array( __CLASS__, 'save' ) );
		add_filter( 'display_post_states', array( __CLASS__, 'state' ), 10, 2 );

		foreach ( Lists::all() as $id => $list ) {
			$type = Lists::type( $id );

			add_filter( "manage_{$type}_posts_columns", array( __CLASS__, 'columns' ) );
			add_action( "manage_{$type}_posts_custom_column", array( __CLASS__, 'column' ), 10, 2 );
		}
	}

	/**
	 * What the block has to know about the lists.
	 */
	public static function block() {
		$lists = array();

		foreach ( Lists::all() as $id => $list ) {
			$terms  = get_terms( array( 'taxonomy' => Lists::taxonomy( $id ), 'hide_empty' => false, 'number' => 200 ) );
			$fields = array();

			foreach ( $list['fields'] as $key => $field ) {
				if ( in_array( $field['type'], Values::ON_CARD, true ) ) {
					$fields[] = array( 'key' => $key, 'label' => $field['label'], 'card' => $field['card'] );
				}
			}

			$lists[] = array(
				'id'     => $id,
				'many'   => $list['many'],
				'group'  => $list['group'],
				'groups' => array_map(
					static function ( $term ) {
						return array( 'id' => $term->term_id, 'name' => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ) );
					},
					is_array( $terms ) ? $terms : array()
				),
				'fields' => $fields,
				'orders' => (object) Block::orders( $list ),
				'url'    => Lists::url( $list ),
				'live'   => (bool) $list['live'],
			);
		}

		wp_add_inline_script( 'mantrio-list-block', 'window.mantrioLists=' . wp_json_encode( array( 'lists' => $lists, 'can' => \Mantrio\Core\Access::build() && Lists::can_change() ), JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}

	/**
	 * The fields on the screen of an entry.
	 *
	 * @param string $hook
	 */
	public static function fields( $hook ) {
		$screen = get_current_screen();
		$list   = in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && $screen ? Lists::of_type( $screen->post_type ) : null;

		if ( ! $list ) {
			return;
		}

		$needs  = array( 'wp-element', 'wp-i18n', 'wp-components' );
		$post   = get_post();
		$fields = array();
		$images = array();
		$values = Values::read( $post ? $post->ID : 0, $list['fields'] );

		foreach ( $list['fields'] as $key => $field ) {
			$fields[] = array( 'key' => $key ) + $field;

			if ( in_array( $field['type'], array( 'photo', 'gallery' ), true ) ) {
				foreach ( array_filter( (array) $values[ $key ] ) as $id ) {
					$images[ (int) $id ] = (string) wp_get_attachment_image_url( (int) $id, 'thumbnail' );
				}
			}
		}

		if ( $screen->is_block_editor() ) {
			$needs = array_merge( $needs, array( 'wp-plugins', version_compare( get_bloginfo( 'version' ), '6.6', '<' ) ? 'wp-edit-post' : 'wp-editor', 'wp-data', 'wp-core-data' ) );
		}

		wp_enqueue_media();
		wp_enqueue_style( 'wp-components' );
		wp_enqueue_script( 'mantrio-list-fields', plugins_url( 'assets/list-fields.js', MANTRIO_FILE ), $needs, App::version( 'assets/list-fields.js' ), true );
		wp_set_script_translations( 'mantrio-list-fields', 'mantrabrain-starter-sites', MANTRIO_DIR . 'languages' );
		wp_add_inline_script(
			'mantrio-list-fields',
			'window.mantrioEntry=' . wp_json_encode(
				array(
					'type'     => Lists::type( $list['id'] ),
					/* translators: %s: what one entry of a list is called, for example Property */
					'title'    => sprintf( __( '%s: facts', 'mantrabrain-starter-sites' ), $list['one'] ),
					'fields'   => $fields,
					'values'   => (object) $values,
					'images'   => (object) $images,
					'currency' => $list['currency'],
					'star'     => $post && get_post_meta( $post->ID, Entries::STAR, true ) ? '1' : '',
				),
				JSON_HEX_TAG | JSON_HEX_AMP
			) . ';',
			'before'
		);
	}

	/**
	 * The box in the classic editor.
	 *
	 * @param string $type
	 */
	public static function box( $type ) {
		$list = Lists::of_type( $type );

		if ( $list ) {
			remove_meta_box( 'postcustom', $type, 'normal' );
			add_meta_box(
				'mantrio-entry',
				$list['one'],
				static function () {
					wp_nonce_field( self::NONCE, 'mantrio_entry_nonce' );
					echo '<input type="hidden" name="mantrio_entry" id="mantrio-entry-values" value=""><div id="mantrio-entry-fields"></div>';
				},
				$type,
				'normal',
				'high',
				array( '__back_compat_meta_box' => true )
			);
		}
	}

	/**
	 * Save the box.
	 *
	 * @param int $id
	 */
	public static function save( $id ) {
		if ( ! isset( $_POST['mantrio_entry'], $_POST['mantrio_entry_nonce'] ) || ! is_string( $_POST['mantrio_entry'] ) || ! wp_verify_nonce( sanitize_key( $_POST['mantrio_entry_nonce'] ), self::NONCE ) || ! current_user_can( 'edit_post', $id ) || wp_is_post_revision( $id ) ) {
			return;
		}

		$list  = Lists::of_type( (string) get_post_type( $id ) );
		$input = json_decode( wp_unslash( $_POST['mantrio_entry'] ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Every value is checked by its field.

		// The box may be empty when its script did not run.
		if ( $list && is_array( $input ) && isset( $input['values'] ) && is_array( $input['values'] ) ) {
			Values::write( $id, $input['values'], $list['fields'] );
			empty( $input['star'] ) ? delete_post_meta( $id, Entries::STAR ) : update_post_meta( $id, Entries::STAR, '1' );
		}
	}

	/*
	 * The table of all entries.
	 */

	/**
	 * @param string[] $states
	 * @param \WP_Post $post
	 * @return string[]
	 */
	public static function state( $states, $post ) {
		if ( Lists::of_type( $post->post_type ) ) {
			if ( get_post_meta( $post->ID, Entries::SAMPLE, true ) ) {
				$states['mantrio_sample'] = __( 'Sample', 'mantrabrain-starter-sites' );
			}
			if ( get_post_meta( $post->ID, Entries::STAR, true ) ) {
				$states['mantrio_star'] = __( 'Recommended', 'mantrabrain-starter-sites' );
			}
		}

		return $states;
	}

	/**
	 * The first fields of the card.
	 *
	 * @param string[] $columns
	 * @return string[]
	 */
	public static function columns( $columns ) {
		$screen = get_current_screen();
		$list   = $screen ? Lists::of_type( $screen->post_type ) : null;
		$date   = isset( $columns['date'] ) ? array( 'date' => $columns['date'] ) : array();
		$new    = array();

		foreach ( $list ? $list['fields'] : array() as $key => $field ) {
			if ( $field['card'] && count( $new ) < 4 ) {
				$new[ 'mantrio_' . $key ] = esc_html( $field['label'] );
			}
		}

		return array_merge( array_diff_key( $columns, $date ), $new, $date );
	}

	/**
	 * @param string $name
	 * @param int    $id
	 */
	public static function column( $name, $id ) {
		$list = 0 === strpos( $name, 'mantrio_' ) ? Lists::of_type( (string) get_post_type( $id ) ) : null;
		$key  = substr( $name, strlen( 'mantrio_' ) );

		if ( $list && isset( $list['fields'][ $key ] ) ) {
			$field = $list['fields'][ $key ];
			echo esc_html( Values::plain( Values::read( $id, array( $key => $field ) )[ $key ], $field, $list ) );
		}
	}
}
