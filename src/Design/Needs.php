<?php
/**
 * What a section cannot be without: a plugin that is switched on, a first trip, course or product, a list that was not removed.
 *
 * It stands in the class of the section and is asked for at each visit. So a section launched too early appears with its first
 * entry, and goes when the plugin behind it is switched off, without another launch. The studio always shows it, with a note.
 *
 * @package Blocklify
 */

namespace Blocklify\Design;

use Blocklify\Lists\Lists;
use Blocklify\Partners\Courses;
use Blocklify\Partners\Partners;
use Blocklify\Partners\Trips;
use Blocklify\Shop\Shop;

defined( 'ABSPATH' ) || exit;

/**
 * Needs class.
 */
final class Needs {

	/**
	 * Answers of this request.
	 *
	 * @var bool[]
	 */
	private static $known = array();

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_filter( 'pre_render_block', array( __CLASS__, 'leave_out' ), 98, 2 );
		add_filter( 'render_block', array( __CLASS__, 'is_filled' ), 9, 2 );
		add_filter( 'render_block_data', array( __CLASS__, 'newest' ) );
	}

	/**
	 * @param string $word Such as trips, products or list-job.
	 * @return string
	 */
	public static function name( $word ) {
		return 'bk-needs-' . $word;
	}

	/**
	 * @param string $word
	 * @return bool
	 */
	public static function is_met( $word ) {
		if ( ! isset( self::$known[ $word ] ) ) {
			self::$known[ $word ] = (bool) Partners::ask(
				static function () use ( $word ) {
					return self::ask( $word );
				},
				true
			);
		}

		return self::$known[ $word ];
	}

	/**
	 * Something was made in this request.
	 */
	public static function forget() {
		self::$known = array();
	}

	/**
	 * @param string $word
	 * @return bool
	 */
	private static function ask( $word ) {
		if ( 0 === strpos( $word, 'type-' ) ) {
			return post_type_exists( substr( $word, 5 ) );
		}
		if ( 0 === strpos( $word, 'list-' ) ) {
			return (bool) Lists::get( substr( $word, 5 ) );
		}

		$trips = static function () {
			return Partners::active( 'trips' ) && Trips::newest( 1 )['total'];
		};

		switch ( $word ) {
			case 'yatra':
				return Partners::active( 'trips' );
			case 'trips':
				return $trips();
			case 'courses':
				return Partners::active( 'courses' ) && Courses::newest();
			case 'join':
				return Partners::active( 'courses' ) && Courses::is_open();
			case 'shop':
				return '' !== Shop::active();
			case 'products':
				return Shop::has();
			case 'posts':
				return (bool) wp_count_posts()->publish;
		}

		return true;
	}

	/**
	 * What the studio says in place of a section that has nothing to show.
	 *
	 * @param string $word
	 * @return string Empty when the section says it itself.
	 */
	public static function note( $word ) {
		$notes = array(
			'trips'    => __( 'There are no trips yet. Add the first one under Trips, and this section appears by itself.', 'blocklify-ai' ),
			'courses'  => __( 'There are no courses yet. Add the first one under Courses, and this section appears by itself.', 'blocklify-ai' ),
			'join'     => __( 'Nobody can open an account now, so visitors do not see this section. Switch on "Anyone can register" in the settings of WordPress.', 'blocklify-ai' ),
			'products' => __( 'Your shop has no products yet. Add the first one under Shop, and this section appears by itself.', 'blocklify-ai' ),
		);

		if ( isset( $notes[ $word ] ) ) {
			return $notes[ $word ];
		}
		if ( 0 === strpos( $word, 'type-' ) ) {
			return __( 'The plugin that brings these entries is switched off. Visitors do not see this section until it is back.', 'blocklify-ai' );
		}

		return 0 === strpos( $word, 'list-' ) ? __( 'This list was removed. Choose another one on the left, or remove the section.', 'blocklify-ai' ) : '';
	}

	/**
	 * Before a section is drawn.
	 *
	 * @param string|null $html
	 * @param array       $block
	 * @return string|null
	 */
	public static function leave_out( $html, $block ) {
		$class = isset( $block['attrs']['className'] ) ? $block['attrs']['className'] : '';

		if ( null !== $html || ! is_string( $class ) || ! preg_match_all( '/(?<!\S)bk-needs-([a-z0-9_-]+)(?!\S)/', $class, $all ) ) {
			return $html;
		}

		foreach ( $all[1] as $word ) {
			if ( ! self::is_met( $word ) ) {
				return '';
			}
		}

		return $html;
	}

	/**
	 * Some lists are only known to be empty once they are drawn: trips with a lower price, categories without products.
	 *
	 * @param string $html
	 * @param array  $block
	 * @return string
	 */
	public static function is_filled( $html, $block ) {
		$class = isset( $block['attrs']['className'] ) ? $block['attrs']['className'] : '';

		if ( ! is_string( $class ) || ! preg_match( '/(?<!\S)bk-needs-filled(?!\S)/', $class ) ) {
			return $html;
		}

		$is_empty = preg_match( '/class="(?:yatra-[a-z]+-empty|ambikly-(?:shop|category-grid)__empty|sikshya-[a-z-]*empty)/', $html )
			|| ( false !== strpos( $html, 'wp-block-woocommerce-product-collection' ) && false === strpos( $html, 'wc-block-product' ) )
			|| ( false !== strpos( $html, 'bk-cats' ) && false === strpos( $html, '<li' ) );

		if ( ! $is_empty ) {
			return $html;
		}
		if ( ! \Blocklify\Builder\Preview::is_on() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return '';
		}

		$end = strrpos( $html, '</section>' );
		$end = false === $end ? strrpos( $html, '</div>' ) : $end;

		return substr( $html, 0, $end ) . '<p style="text-align:center">' . esc_html__( 'There is nothing to show here now, so visitors do not see this section. It appears by itself when there is.', 'blocklify-ai' ) . '</p>' . substr( $html, $end );
	}

	/**
	 * "The newest trip" is the one that is the newest at the visit, not at the launch.
	 *
	 * @param array $block
	 * @return array
	 */
	public static function newest( $block ) {
		$class = isset( $block['attrs']['className'] ) ? $block['attrs']['className'] : '';

		if ( ! is_string( $class ) || ! preg_match( '/(?<!\S)bk-newest(?!\S)/', $class ) ) {
			return $block;
		}

		if ( 0 === strpos( (string) $block['blockName'], 'yatra/' ) && Partners::active( 'trips' ) ) {
			$block['attrs']['tripId'] = Trips::first();
		} elseif ( 'sikshya/course-grid' === $block['blockName'] && Partners::active( 'courses' ) ) {
			$block['attrs']['includeIds'] = array( Courses::newest() );
		} elseif ( 'ambikly/featured-product' === $block['blockName'] ) {
			$block['attrs']['productId'] = Shop::newest();
		}

		return $block;
	}
}
