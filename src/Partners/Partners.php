<?php
/**
 * Plugins whose content the sections can show, beside the shop: trips of Yatra and courses of Sikshya.
 *
 * A partner stays the owner of its content, prices, bookings and orders. Here is only what the studio needs to know: is
 * it there, what is in it, where are its pages, and how do its blocks get the look of the website.
 *
 * @package Blocklify
 */

namespace Blocklify\Partners;

use Blocklify\Builder\Preview;
use Blocklify\Import\Plugins;
use Blocklify\Shop\Shop;

defined( 'ABSPATH' ) || exit;

/**
 * Partners class.
 */
final class Partners {

	/**
	 * Kind of content => class. The kind is also the name of the address, as in {trips}.
	 */
	const ALL = array(
		'trips'   => Trips::class,
		'courses' => Courses::class,
	);

	/**
	 * Until its setup is done, Yatra sends every screen of the dashboard there, and with them messages of forms, downloads and
	 * the block editor. The setup waits on the pages of Yatra.
	 */
	public static function hooks() {
		add_filter(
			'yatra_enable_setup_wizard',
			static function ( $on ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only which screen it is.
				return $on && ( ! is_admin() || ( isset( $_GET['page'] ) && is_string( $_GET['page'] ) && 0 === strpos( sanitize_key( wp_unslash( $_GET['page'] ) ), 'yatra' ) ) );
			}
		);

		add_filter(
			'body_class',
			static function ( $names ) {
				return self::is_page() ? array_merge( $names, array( 'bk-partner' ) ) : $names;
			}
		);

		// Yatra takes its files back where it finds none of its blocks in the page, and in the preview it cannot look.
		add_filter(
			'yatra_load_frontend_assets',
			static function ( $on ) {
				return $on || Preview::is_on();
			}
		);
	}

	/**
	 * Whether the plugin for this kind runs.
	 *
	 * @param string $kind trips or courses.
	 * @return bool
	 */
	public static function active( $kind ) {
		return isset( self::ALL[ $kind ] ) && call_user_func( array( self::ALL[ $kind ], 'active' ) );
	}

	/**
	 * What changes when a plugin comes or goes.
	 *
	 * @return string
	 */
	public static function stamp() {
		return implode( ',', array_filter( array_keys( self::ALL ), array( __CLASS__, 'active' ) ) );
	}

	/**
	 * An address a button may name: {trips}, {courses} or {account}.
	 *
	 * @param string $name
	 * @return string Empty when there is none.
	 */
	public static function address( $name ) {
		if ( 'account' === $name ) {
			return self::account();
		}

		return self::active( $name ) ? (string) call_user_func( array( self::ALL[ $name ], 'url' ) ) : '';
	}

	/**
	 * Where visitors sign in and find their orders, bookings or lessons.
	 *
	 * @return string
	 */
	public static function account() {
		$url = '';

		if ( 'woocommerce' === Shop::active() ) {
			$url = (string) wc_get_page_permalink( 'myaccount' );
		} elseif ( 'ambikly' === Shop::active() ) {
			$url = \Blocklify\Builder\Sites::ambikly_page( 'account' );
		}

		foreach ( self::ALL as $kind => $class ) {
			$url = $url || ! self::active( $kind ) ? $url : (string) call_user_func( array( $class, 'account' ) );
		}

		return (string) apply_filters( 'blocklify_ai_account_url', $url );
	}

	/**
	 * For the studio.
	 *
	 * @return array[]
	 */
	public static function for_screen() {
		$list = array();

		foreach ( self::ALL as $kind => $class ) {
			$list[ $kind ] = array(
				'name'        => $class::NAME,
				'active'      => self::active( $kind ),
				'can_install' => current_user_can( 'install_plugins' ) && current_user_can( 'activate_plugins' ),
			);

			if ( $list[ $kind ]['active'] ) {
				$list[ $kind ] += call_user_func( array( $class, 'for_screen' ) );
				$list[ $kind ]['clash'] = self::clash( call_user_func( array( $class, 'places' ) ) );
			}
		}

		return $list;
	}

	/**
	 * Addresses that the shop has as well. Only one of the two pages can open there, so a cart or an account gets lost.
	 *
	 * @param string[] $urls Of a partner.
	 * @return string[] Such as /cart/.
	 */
	private static function clash( $urls ) {
		$shop = array();

		foreach ( 'ambikly' === Shop::active() ? array( 'cart', 'checkout', 'account' ) : array() as $page ) {
			$shop[] = \Blocklify\Builder\Sites::ambikly_page( $page );
		}
		foreach ( 'woocommerce' === Shop::active() ? array( 'cart', 'checkout', 'myaccount' ) : array() as $page ) {
			$shop[] = (string) wc_get_page_permalink( $page );
		}

		$path = static function ( $url ) {
			return trailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) );
		};
		$home = $path( home_url( '/' ) );

		return array_values( array_diff( array_unique( array_intersect( array_map( $path, array_filter( $urls ) ), array_map( $path, array_filter( $shop ) ) ) ), array( $home, '/' ) ) );
	}

	/**
	 * Install and activate one from WordPress.org.
	 *
	 * @param string $kind
	 * @return true|\WP_Error
	 */
	public static function install( $kind ) {
		if ( ! isset( self::ALL[ $kind ] ) ) {
			return new \WP_Error( 'unknown', __( 'This plugin is not known.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
		}

		if ( self::active( $kind ) ) {
			return true;
		}

		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		return Plugins::enable( constant( self::ALL[ $kind ] . '::SLUG' ) );
	}

	/**
	 * What the AI may know about them.
	 *
	 * @return string
	 */
	public static function about() {
		$text = '';

		foreach ( array_keys( self::ALL ) as $kind ) {
			if ( self::active( $kind ) ) {
				$names = array_slice( wp_list_pluck( call_user_func( array( self::ALL[ $kind ], 'for_screen' ) )['items'], 'name' ), 0, 25 );
				$text .= $names ? ucfirst( $kind ) . ' on this website: ' . implode( ', ', $names ) . "\n" : 'There are no ' . $kind . " yet.\n";
			}
		}

		return $text;
	}

	/**
	 * Pages the partners draw themselves need the whole width.
	 *
	 * @param string $content Of a page.
	 * @return bool
	 */
	public static function in_content( $content ) {
		return (bool) preg_match( '#\[(?:yatra|sikshya)_|<!-- wp:(?:yatra|sikshya)/#', (string) $content );
	}

	/**
	 * Whether the visitor is on a page that a partner draws.
	 *
	 * @return bool
	 */
	public static function is_page() {
		foreach ( array_keys( self::ALL ) as $kind ) {
			if ( self::active( $kind ) && call_user_func( array( self::ALL[ $kind ], 'is_page' ) ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * In the studio, where a section stands whose plugin is switched off.
	 *
	 * @param string $slug
	 * @return string
	 */
	public static function missing( $slug ) {
		$names = array( 'trips' => 'Yatra', 'courses' => 'Sikshya', 'shop' => 'Ambikly' );
		$kind  = strtok( $slug, '-' );
		/* translators: %s: name of a plugin */
		$text = isset( $names[ $kind ] ) ? sprintf( __( 'This section needs the plugin %s, which is switched off. Visitors do not see it until it is back.', 'mantrabrain-starter-sites' ), 'shop' === $kind ? 'Ambikly / WooCommerce' : $names[ $kind ] ) : __( 'This section belongs to a plugin or theme that is switched off. Visitors do not see it until it is back.', 'mantrabrain-starter-sites' );

		return '<div style="padding:48px 24px;text-align:center;background:repeating-linear-gradient(45deg,#f4f4f5 0 12px,#ececee 12px 24px);color:#3f3f46;font:16px/1.6 system-ui,sans-serif">' . esc_html( $text ) . '</div>';
	}

	/**
	 * Run something of a partner. Its classes may change, and the studio must open all the same.
	 *
	 * @param callable $work
	 * @param mixed    $else
	 * @return mixed
	 */
	public static function ask( $work, $else ) {
		try {
			return $work();
		} catch ( \Throwable $e ) {
			if ( \Blocklify\Core\Settings::get( 'debug_log' ) ) {
				error_log( 'Blocklify: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions -- Switched on in the settings.
			}

			return $else;
		}
	}
}
