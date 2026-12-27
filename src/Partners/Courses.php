<?php
/**
 * Courses of Sikshya.
 *
 * @package Blocklify
 */

namespace Blocklify\Partners;

defined( 'ABSPATH' ) || exit;

/**
 * Courses class.
 */
final class Courses {

	const NAME = 'Sikshya';
	const SLUG = 'sikshya';

	/**
	 * Types and groups of Sikshya since version 1.
	 */
	const TYPE  = 'sik_course';
	const GROUP = 'sikshya_course_category';

	/**
	 * @return bool
	 */
	public static function active() {
		return defined( 'SIKSHYA_VERSION' ) && version_compare( SIKSHYA_VERSION, '1.0', '>=' ) && function_exists( 'sikshya_frontend_page_url' );
	}

	/**
	 * @return string
	 */
	public static function url() {
		return (string) get_post_type_archive_link( self::TYPE );
	}

	/**
	 * @return string
	 */
	public static function account() {
		return Partners::ask(
			static function () {
				return (string) sikshya_frontend_page_url( 'account' );
			},
			''
		);
	}

	/**
	 * Pages with an address of their own that a shop may have too.
	 *
	 * @return string[]
	 */
	public static function places() {
		return Partners::ask(
			static function () {
				return array_map( 'sikshya_frontend_page_url', array( 'cart', 'checkout', 'account' ) );
			},
			array()
		);
	}

	/**
	 * @return bool
	 */
	public static function is_page() {
		$is_own = is_post_type_archive( self::TYPE ) || is_singular( array( self::TYPE, 'sik_lesson', 'sik_quiz', 'sik_assignment' ) ) || is_tax( array( self::GROUP, 'sikshya_course_tag' ) );

		return $is_own || Partners::ask(
			static function () {
				foreach ( array( 'account', 'cart', 'checkout', 'login', 'order' ) as $page ) {
					if ( \Sikshya\Frontend\Site\PublicPageUrls::isCurrentVirtualPage( $page ) ) {
						return true;
					}
				}

				return \Sikshya\Frontend\Site\PublicPageUrls::isCourseCategoryRootRequest();
			},
			false
		);
	}

	/**
	 * @return array total, items, choices, links.
	 */
	public static function for_screen() {
		$link  = admin_url( 'admin.php?page=sikshya&view=' );
		$query = new \WP_Query( array( 'post_type' => self::TYPE, 'post_status' => 'publish', 'posts_per_page' => 50 ) );
		$terms = get_terms( array( 'taxonomy' => self::GROUP, 'hide_empty' => false, 'number' => 200 ) );
		$items = array();

		foreach ( $query->posts as $post ) {
			$items[] = array(
				'id'    => $post->ID,
				'name'  => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
				'price' => self::price( $post->ID ),
				'image' => (string) get_the_post_thumbnail_url( $post, 'thumbnail' ),
				'edit'  => $link . 'add-course&course_id=' . $post->ID,
			);
		}

		return array(
			'settings' => $link . 'settings',
			'closed'   => self::is_open() ? '' : admin_url( 'options-general.php' ),
			'total'    => (int) $query->found_posts,
			'items'    => $items,
			'choices'  => array(
				'group' => array_map(
					static function ( $term ) {
						return array( 'id' => $term->term_id, 'name' => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ) );
					},
					is_array( $terms ) ? $terms : array()
				),
			),
			'links'    => array(
				array( 'title' => __( 'New course', 'mantrabrain-starter-sites' ), 'url' => $link . 'courses&create=1' ),
				array( 'title' => __( 'All courses', 'mantrabrain-starter-sites' ), 'url' => $link . 'courses' ),
				array( 'title' => __( 'Currency and payment', 'mantrabrain-starter-sites' ), 'url' => admin_url( 'admin.php?page=sikshya-setup' ) ),
			),
		);
	}

	/**
	 * Whether visitors may open an account. Sikshya asks the same question before it shows its form.
	 *
	 * @return bool
	 */
	public static function is_open() {
		return (bool) apply_filters( 'sikshya_registration_open', (bool) get_option( 'users_can_register' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Of Sikshya.
	}

	/**
	 * The newest course, for a section where none was chosen.
	 *
	 * @return int
	 */
	public static function newest() {
		$ids = get_posts( array( 'post_type' => self::TYPE, 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids' ) );

		return $ids ? (int) $ids[0] : 0;
	}

	/**
	 * @param int $id
	 * @return string
	 */
	private static function price( $id ) {
		return Partners::ask(
			static function () use ( $id ) {
				$price = sikshya_get_course_pricing( $id );

				return empty( $price['effective'] ) ? __( 'Free', 'mantrabrain-starter-sites' ) : html_entity_decode( sikshya_format_price_plain( (float) $price['effective'], (string) $price['currency'] ), ENT_QUOTES, 'UTF-8' );
			},
			''
		);
	}
}
