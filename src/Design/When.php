<?php
/**
 * When a section is shown: from a day, until a day, on some days of the week, to people who are logged in or not, to people with
 * certain roles, or to visitors who come by a certain link.
 *
 * The rule stands in the class of the section, so it goes with it through the block editor, and somebody can also write it
 * there by hand. The server leaves the section out, so that it costs visitors nothing. Without the plugin it always shows.
 *
 * @package Mantrio
 */

namespace Mantrio\Design;

defined( 'ABSPATH' ) || exit;

/**
 * When class.
 */
final class When {

	const EVENT = 'mantrio_when';

	/**
	 * Hooks.
	 */
	public static function hooks() {
		// Late: WordPress has a filter of its own at 10 that always answers null and would undo the rule.
		add_filter( 'get_the_excerpt', array( __CLASS__, 'excerpt' ), 5, 2 );
		add_filter( 'pre_render_block', array( __CLASS__, 'leave_out' ), 99, 2 );
		add_action( 'save_post', array( __CLASS__, 'plan' ), 20, 2 );
		add_action( 'deleted_post', array( __CLASS__, 'forget' ) );

		// Since 7.0 WordPress can leave a block out on some screens. Before, the plugin does it from the same attribute.
		if ( version_compare( get_bloginfo( 'version' ), '7.0-alpha', '<' ) ) {
			add_filter( 'render_block', array( __CLASS__, 'on_screens' ), 9, 2 );
		}

		add_action( self::EVENT, array( __CLASS__, 'turn' ) );
	}

	/**
	 * @param mixed $input
	 * @return array Empty when it is always shown.
	 */
	public static function clean( $input ) {
		$clean = array();

		if ( ! is_array( $input ) ) {
			return $clean;
		}

		foreach ( array( 'from', 'until' ) as $name ) {
			if ( isset( $input[ $name ] ) && is_string( $input[ $name ] ) && preg_match( '/^(\d{4})-(\d\d)-(\d\d)$/', $input[ $name ], $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
				$clean[ $name ] = $input[ $name ];
			}
		}

		// The days as in PHP: 1 is Monday, 7 is Sunday. All of them is no rule.
		$days = array_values( array_intersect( range( 1, 7 ), array_map( 'intval', isset( $input['days'] ) && is_array( $input['days'] ) ? array_filter( $input['days'], 'is_scalar' ) : array() ) ) );
		if ( $days && count( $days ) < 7 ) {
			$clean['days'] = $days;
		}

		if ( isset( $input['who'] ) && in_array( $input['who'], array( 'in', 'out' ), true ) ) {
			$clean['who'] = $input['who'];
		}

		$words = static function ( $list ) {
			return array_slice(
				array_values(
					array_unique(
						array_filter(
							array_map(
								static function ( $word ) {
									return is_scalar( $word ) ? substr( preg_replace( '/[^a-z0-9_-]/', '', strtolower( (string) $word ) ), 0, 40 ) : '';
								},
								(array) $list
							),
							'strlen'
						)
					)
				),
				0,
				20
			);
		};

		// A role is only asked for of somebody who is logged in.
		$roles = isset( $clean['who'] ) && 'in' === $clean['who'] && isset( $input['roles'] ) ? $words( $input['roles'] ) : array();
		if ( $roles ) {
			$clean['roles'] = $roles;
		}

		$link = isset( $input['link'] ) && is_string( $input['link'] ) ? $words( preg_replace( '/\s+/', '-', trim( $input['link'] ) ) ) : array();
		if ( $link ) {
			$clean['link'] = $link[0];
		}

		return $clean;
	}

	/**
	 * @param array $when Checked.
	 * @return string[]
	 */
	public static function classes( $when ) {
		$classes = array();

		foreach ( array( 'from', 'until' ) as $name ) {
			if ( isset( $when[ $name ] ) ) {
				$classes[] = 'mantrio-' . $name . '-' . str_replace( '-', '', $when[ $name ] );
			}
		}
		if ( isset( $when['days'] ) ) {
			$classes[] = 'mantrio-days-' . implode( '', $when['days'] );
		}
		if ( isset( $when['who'] ) ) {
			$classes[] = 'mantrio-who-' . $when['who'];
		}
		foreach ( isset( $when['roles'] ) ? $when['roles'] : array() as $role ) {
			$classes[] = 'mantrio-role-' . $role;
		}
		if ( isset( $when['link'] ) ) {
			$classes[] = 'mantrio-link-' . $when['link'];
		}

		return $classes;
	}

	/**
	 * The rule in a class, as classes() writes it.
	 *
	 * @param string $class
	 * @return array
	 */
	public static function read( $class ) {
		$when = array();

		if ( ! is_string( $class ) || ! preg_match_all( '/(?<!\S)mantrio-(from|until|days|who|role|link)-(\d{1,8}|in|out|(?<=role-|link-)[a-z0-9_-]{1,40})(?!\S)/', $class, $all, PREG_SET_ORDER ) ) {
			return $when;
		}

		foreach ( $all as $m ) {
			if ( 'days' === $m[1] ) {
				$when['days'] = str_split( $m[2] );
			} elseif ( 'who' === $m[1] ) {
				$when['who'] = $m[2];
			} elseif ( 'role' === $m[1] ) {
				$when['roles'][] = $m[2];
			} elseif ( 'link' === $m[1] ) {
				$when['link'] = $m[2];
			} elseif ( ! ctype_digit( $m[2] ) ) {
				continue;
			} else {
				$when[ $m[1] ] = preg_replace( '/^(\d{4})(\d\d)(\d\d)$/', '$1-$2-$3', $m[2] );
			}
		}

		// A role without "logged in", written by hand: it means to hide something, so it does.
		if ( isset( $when['roles'] ) && ! isset( $when['who'] ) ) {
			$when['who'] = 'in';
		}

		return self::clean( $when );
	}

	/**
	 * Whether it is shown now, by the clock of the site.
	 *
	 * @param array $when
	 * @return bool
	 */
	public static function is_now( $when ) {
		$today = wp_date( 'Y-m-d' );

		return ! ( isset( $when['from'] ) && $today < $when['from'] )
			&& ! ( isset( $when['until'] ) && $today > $when['until'] )
			&& ! ( isset( $when['days'] ) && ! in_array( (int) wp_date( 'N' ), $when['days'], true ) )
			&& ! ( isset( $when['who'] ) && ( 'in' === $when['who'] ) !== is_user_logged_in() )
			&& ! ( isset( $when['roles'] ) && ! array_intersect( $when['roles'], wp_get_current_user()->roles ) )
			&& ! ( isset( $when['link'] ) && self::came_by() !== $when['link'] );
	}

	/**
	 * The word in the link somebody came by: ?for=newsletter.
	 *
	 * @return string
	 */
	private static function came_by() {
		return isset( $_GET['for'] ) && is_string( $_GET['for'] ) ? sanitize_key( wp_unslash( $_GET['for'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- It only chooses what is shown.
	}

	/**
	 * @param string $html
	 * @param array  $block
	 * @return string
	 */
	public static function on_screens( $html, $block ) {
		$screens = isset( $block['attrs']['metadata']['blockVisibility']['viewport'] ) ? $block['attrs']['metadata']['blockVisibility']['viewport'] : null;

		if ( ! is_array( $screens ) || '' === trim( $html ) ) {
			return $html;
		}

		$tags = new \WP_HTML_Tag_Processor( $html );

		if ( $tags->next_tag() ) {
			foreach ( array( 'mobile', 'tablet', 'desktop' ) as $screen ) {
				if ( isset( $screens[ $screen ] ) && false === $screens[ $screen ] ) {
					$tags->add_class( 'mantrio-gone-' . $screen );
					Styles::collect( '', array( 'attrs' => array( 'className' => 'mantrio-gone-' . $screen ) ) );
				}
			}
		}

		return $tags->get_updated_html();
	}

	/**
	 * Before a section is drawn, so that what nobody sees asks the database nothing.
	 *
	 * @param string|null $html
	 * @param array       $block
	 * @return string|null
	 */
	public static function leave_out( $html, $block ) {
		$class = isset( $block['attrs']['className'] ) ? $block['attrs']['className'] : '';

		if ( ! is_string( $class ) || false === strpos( $class, 'mantrio-' ) ) {
			return $html;
		}

		$when = self::read( $class );

		return $when && ! self::is_now( $when ) ? '' : $html;
	}

	/**
	 * The automatic excerpt of a page has only what everybody sees.
	 *
	 * @param string        $text
	 * @param \WP_Post|null $post
	 * @return string
	 */
	public static function excerpt( $text, $post = null ) {
		$post = get_post( $post );

		if ( '' !== $text || ! $post || ! preg_match( '/mantrio-(?:from|until|days|who|role|link|needs)-/', $post->post_content ) || post_password_required( $post ) ) {
			return $text;
		}

		$text = excerpt_remove_blocks( strip_shortcodes( self::for_all( $post->post_content ) ) );
		$text = preg_replace( '~</(?:h[1-6]|p|li|div)>~', ' $0', $text );
		$text = preg_replace( '~\s+(<span[^>]*></span>)?,~', ',', $text );

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- The settings of the theme for every excerpt.
		return wp_trim_words( $text, (int) apply_filters( 'excerpt_length', 55 ), apply_filters( 'excerpt_more', ' [&hellip;]' ) );
	}

	/**
	 * The blocks of a page that everybody sees today. Search engines and networks are told about nothing else.
	 *
	 * @param string $content
	 * @return string
	 */
	public static function for_all( $content ) {
		if ( ! preg_match( '/mantrio-(?:from|until|days|who|role|link|needs)-/', $content ) ) {
			return $content;
		}

		$walk = static function ( $blocks ) use ( &$walk ) {
			foreach ( $blocks as $i => $block ) {
				$when = self::read( isset( $block['attrs']['className'] ) ? $block['attrs']['className'] : '' );

				if ( isset( $when['who'] ) || isset( $when['link'] ) || ( $when && ! self::is_now( $when ) ) || '' === Needs::leave_out( null, $block ) ) {
					$blocks[ $i ] = array( 'blockName' => null, 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array( '' ) );
				} elseif ( $block['innerBlocks'] ) {
					$blocks[ $i ]['innerBlocks'] = $walk( $block['innerBlocks'] );
				}
			}

			return $blocks;
		};

		return serialize_blocks( $walk( parse_blocks( $content ) ) );
	}

	/*
	 * Page caches keep a page as it was. On the day it changes WordPress tells them that the page is a new one.
	 */

	/**
	 * @param int      $id
	 * @param \WP_Post $post
	 */
	public static function plan( $id, $post = null ) {
		if ( ! $post instanceof \WP_Post || 'revision' === $post->post_type ) {
			return;
		}

		wp_clear_scheduled_hook( self::EVENT, array( (int) $id ) );

		$next = 'publish' === $post->post_status ? self::next( $post->post_content ) : 0;

		if ( $next ) {
			wp_schedule_single_event( $next, self::EVENT, array( (int) $id ) );
		}
	}

	/**
	 * A page that is gone needs no day.
	 *
	 * @param int $id
	 */
	public static function forget( $id ) {
		wp_clear_scheduled_hook( self::EVENT, array( (int) $id ) );
	}

	/**
	 * Plan it for all pages.
	 */
	public static function plan_all() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		foreach ( $wpdb->get_col( "SELECT ID FROM $wpdb->posts WHERE post_status = 'publish' AND post_type NOT IN ('revision', 'attachment') AND post_content REGEXP 'mantrio-(from|until|days)-[0-9]' LIMIT 500" ) as $id ) {
			self::plan( (int) $id, get_post( $id ) );
		}
	}

	/**
	 * The next midnight at which the page may look different.
	 *
	 * @param string $content
	 * @return int 0 for never.
	 */
	public static function next( $content ) {
		if ( ! preg_match_all( '/mantrio-(from|until|days)-(\d{1,8})(?!\d)/', $content, $all, PREG_SET_ORDER ) ) {
			return 0;
		}

		$zone  = wp_timezone();
		$today = new \DateTimeImmutable( 'today', $zone );
		$found = array();

		foreach ( $all as $m ) {
			if ( 'days' === $m[1] ) {
				$found[] = $today->modify( '+1 day' )->getTimestamp();
				continue;
			}

			$day = \DateTimeImmutable::createFromFormat( '!Ymd', $m[2], $zone );
			$day = $day && 'until' === $m[1] ? $day->modify( '+1 day' ) : $day;

			if ( $day && $day > $today ) {
				$found[] = $day->getTimestamp();
			}
		}

		return $found ? min( $found ) + 5 : 0;
	}

	/**
	 * @param int $id
	 */
	public static function turn( $id ) {
		$post = get_post( $id );

		if ( $post ) {
			clean_post_cache( $post );
			\Mantrio\Core\Cache::later();
			self::plan( $post->ID, $post );
		}
	}
}
