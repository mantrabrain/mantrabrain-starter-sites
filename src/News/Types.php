<?php
/**
 * Everything on the site that has entries: articles, products, events, recipes, whatever a theme or a plugin has made.
 * Sections list them with the blocks of WordPress itself, together with fields somebody has filled in for them.
 *
 * @package Mantrio
 */

namespace Mantrio\News;

use Mantrio\Core\Access;

defined( 'ABSPATH' ) || exit;

/**
 * Types class.
 */
final class Types {

	const OPTION = 'mantrio_shown_fields';
	const FACTS  = 'mantrio_facts';

	/**
	 * Post types visitors can open.
	 *
	 * @return \WP_Post_Type[]
	 */
	public static function all() {
		$all = get_post_types( array( 'public' => true ), 'objects' );
		unset( $all['attachment'] );

		return array_filter( $all, 'is_post_type_viewable' );
	}

	/**
	 * @param mixed $value
	 * @return string
	 */
	public static function clean( $value ) {
		return is_string( $value ) && preg_match( '/^[a-z0-9_-]{1,20}$/', $value ) ? $value : 'post';
	}

	/**
	 * A group such as genre:12.
	 *
	 * @param mixed $value
	 * @return string
	 */
	public static function clean_group( $value ) {
		return is_string( $value ) && preg_match( '/^[a-z0-9_-]{1,32}:[1-9]\d{0,9}$/', $value ) ? $value : '';
	}

	/**
	 * Names that begin with an underscore are private in WordPress.
	 *
	 * @param mixed $value
	 * @return string
	 */
	public static function clean_key( $value ) {
		return is_string( $value ) && preg_match( '/^[A-Za-z0-9][\w .:-]{0,99}$/', $value ) && ! is_protected_meta( $value, 'post' ) ? $value : '';
	}

	/**
	 * For the studio: what there is, how it is grouped, and which fields it has.
	 *
	 * @return array[]
	 */
	public static function for_screen() {
		$list = array();

		foreach ( self::all() as $type ) {
			$groups = array();

			foreach ( get_object_taxonomies( $type->name, 'objects' ) as $tax ) {
				if ( ! $tax->public || 'post_format' === $tax->name ) {
					continue;
				}
				$terms = get_terms( array( 'taxonomy' => $tax->name, 'hide_empty' => false, 'number' => 200 ) );
				foreach ( is_array( $terms ) ? $terms : array() as $term ) {
					$groups[] = array( 'id' => $tax->name . ':' . $term->term_id, 'name' => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ), 'of' => $tax->labels->name );
				}
			}

			$list[] = array(
				'id'     => $type->name,
				'name'   => $type->labels->name,
				'count'  => (int) wp_count_posts( $type->name )->publish,
				'add'    => current_user_can( $type->cap->create_posts ) && $type->show_ui ? admin_url( 'post-new.php?post_type=' . $type->name ) : '',
				'groups' => $groups,
				'fields' => self::keys( $type->name ),
			);
		}

		return $list;
	}

	/**
	 * Fields that entries of a type have, with an example.
	 *
	 * @param string $type
	 * @return array[]
	 */
	private static function keys( $type ) {
		global $wpdb;

		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT m.meta_key AS name, MAX(LEFT(m.meta_value, 60)) AS sample FROM $wpdb->postmeta m JOIN (SELECT ID FROM $wpdb->posts WHERE post_type = %s AND post_status = 'publish' ORDER BY ID DESC LIMIT 60) p ON p.ID = m.post_id WHERE m.meta_key NOT LIKE %s GROUP BY m.meta_key ORDER BY m.meta_key LIMIT 60", $type, '\_%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Only while somebody works in the studio.
		$list = array();

		foreach ( (array) $rows as $row ) {
			if ( self::clean_key( $row->name ) ) {
				$list[] = array( 'key' => $row->name, 'sample' => is_serialized( $row->sample ) || 0 === strpos( $row->sample, 'a:' ) ? '' : mb_substr( wp_strip_all_tags( $row->sample ), 0, 40 ) );
			}
		}

		return $list;
	}

	/*
	 * Fields on the page.
	 */

	/**
	 * What stands in a field, when visitors may see it: see Blocks\Data::allow().
	 *
	 * @param string $key
	 * @param int    $id
	 * @return string
	 */
	public static function field( $key, $id ) {
		$key = self::clean_key( $key );

		if ( ! $key || ( ! in_array( $key, (array) get_option( self::OPTION, array() ), true ) && ! ( Access::build() && current_user_can( 'edit_others_posts' ) ) ) ) {
			return '';
		}

		// Advanced Custom Fields knows how a value is meant to look.
		$value = function_exists( 'get_field' ) ? get_field( $key, $id ) : null;

		return self::words( null === $value || false === $value ? get_post_meta( $id, $key, true ) : $value );
	}

	/**
	 * @param mixed $value
	 * @return string Without HTML.
	 */
	private static function words( $value ) {
		if ( is_array( $value ) ) {
			$value = isset( $value['label'] ) ? $value['label'] : ( isset( $value['title'] ) ? $value['title'] : implode( ', ', array_filter( array_map( array( __CLASS__, 'words' ), array_values( $value ) ) ) ) );
		} elseif ( $value instanceof \WP_Post ) {
			$value = $value->post_title;
		} elseif ( $value instanceof \WP_Term ) {
			$value = $value->name;
		}

		return is_scalar( $value ) && ! is_bool( $value ) ? wp_html_excerpt( html_entity_decode( (string) $value, ENT_QUOTES, 'UTF-8' ), 300, '…' ) : '';
	}

	/*
	 * Facts.
	 */

	/**
	 * What the last launch said about the business.
	 *
	 * @return string[]
	 */
	public static function facts() {
		$facts = get_option( self::FACTS );
		$facts = is_array( $facts ) ? array_filter( $facts ) : array();
		$more  = \Mantrio\Builder\Sites::default_facts();

		if ( isset( $facts['hours'] ) ) {
			// The website has hours of its own.
			unset( $more['opening'] );
		}

		return \Mantrio\Builder\Hours::told( $facts + $more );
	}
}
