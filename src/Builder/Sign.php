<?php
/**
 * "Opening soon": a sign visitors see in place of the website until the owner opens it.
 *
 * It has the look, the name and the logo of the website, a sentence of the owner, how to reach the business, and a form to
 * sign up if the owner wants one. Search engines get the answer 503: come again later, and forget nothing. Whoever may write
 * on the site sees the website itself. Only a person can switch the sign, on the screens; there is no tool for apps.
 *
 * Everything that is no page goes on: the sign comes at the moment WordPress is about to show one. REST API, admin,
 * sign-in, cron, forms and the addresses for AI apps have answered before that.
 *
 * @package Mantrio
 */

namespace Mantrio\Builder;

use Mantrio\Core\Access;
use Mantrio\Core\Settings;
use Mantrio\Core\Text;
use Mantrio\Design\Classes;
use Mantrio\Design\Styles;
use Mantrio\Forms\Form;
use Mantrio\Forms\Guard;
use Mantrio\News\Types;
use Mantrio\Rest\Api;

defined( 'ABSPATH' ) || exit;

/**
 * Sign class.
 */
final class Sign {

	const OPTION = 'mantrio_sign';

	/** In the address: the secret with which somebody passes. The cookie has the same name. */
	const KEY = 'mantrio_open';

	/** In the address: somebody of the studio wants to see the sign. */
	const LOOK = 'mantrio_sign';

	/**
	 * Hooks. While there is no sign, visitors cause nothing.
	 */
	public static function hooks() {
		add_action( 'rest_api_init', array( __CLASS__, 'register' ) );

		// phpcs:ignore WordPress.Security.NonceVerification -- Only whether it is there; who may see it is asked later.
		if ( isset( $_GET[ self::LOOK ] ) ) {
			add_action( 'template_redirect', array( __CLASS__, 'look' ), PHP_INT_MIN );
		}

		if ( self::is_on() ) {
			add_action( 'template_redirect', array( __CLASS__, 'stop' ), PHP_INT_MIN );
			add_action( 'admin_bar_menu', array( __CLASS__, 'remind' ), 35 );
		}
	}

	/*
	 * What is kept.
	 */

	/**
	 * @return array on, text, contact, form, key.
	 */
	private static function data() {
		$data = Settings::loaded( self::OPTION );

		return ( is_array( $data ) ? $data : array() ) + array( 'on' => false, 'text' => '', 'contact' => true, 'form' => false, 'key' => '' );
	}

	/**
	 * @return bool
	 */
	public static function is_on() {
		return (bool) self::data()['on'];
	}

	/**
	 * Who may switch it: administrators, and only as people. A password for programs opens everything else they may do.
	 */
	public static function register() {
		register_rest_route(
			Api::SPACE,
			'/sign',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'act' ),
				'permission_callback' => static function () {
					return Access::manage() && ! did_action( 'application_password_did_authenticate' )
						? true
						: new \WP_Error( 'rest_forbidden', __( 'Your account may not do this. Ask an administrator of the site.', 'mantrabrain-starter-sites' ), array( 'status' => rest_authorization_required_code() ) );
				},
			)
		);
	}

	/**
	 * Change the sign.
	 *
	 * @param \WP_REST_Request $request Some of on, text, contact, form; renew for another secret link.
	 * @return array|\WP_Error
	 */
	public static function act( $request ) {
		$done = Settings::alone(
			array( self::OPTION ),
			static function () use ( $request ) {
				$data = self::data();

				foreach ( array( 'on', 'contact', 'form' ) as $name ) {
					if ( null !== $request[ $name ] ) {
						$data[ $name ] = (bool) $request[ $name ];
					}
				}
				if ( is_string( $request['text'] ) ) {
					$data['text'] = trim( mb_substr( Text::line( $request['text'] ), 0, 160 ) );
				}
				if ( '' === $data['key'] || $request['renew'] ) {
					$data['key'] = wp_generate_password( 32, false );
				}

				// Core\Cache listens to this option: saved pages go when the sign comes, and when it goes.
				return Settings::put( self::OPTION, $data, true );
			}
		);

		return $done ? array( 'sign' => self::for_screen() ) : Settings::not_stored();
	}

	/**
	 * @return array
	 */
	public static function for_screen() {
		$data = self::data();
		$all  = array(
			'on'     => (bool) $data['on'],
			'others' => self::others(),
		);

		return Access::manage() ? $all + array(
			'text'    => $data['text'],
			'usual'   => self::sentence( '' ),
			'contact' => (bool) $data['contact'],
			'form'    => (bool) $data['form'],
			'look'    => add_query_arg( self::LOOK, '1', home_url( '/' ) ),
			'pass'    => $data['key'] ? add_query_arg( self::KEY, $data['key'], home_url( '/' ) ) : '',
		) : $all;
	}

	/**
	 * Other plugins that hide the site from visitors at the moment.
	 *
	 * @return array[] name, url (where to switch it), part (only the shop).
	 */
	public static function others() {
		$list = array();
		$get  = static function ( $name ) {
			$value = get_option( $name );
			$value = is_string( $value ) ? json_decode( $value, true ) : $value;

			return is_array( $value ) ? $value : array();
		};

		if ( class_exists( 'WooCommerce' ) && 'yes' === get_option( 'woocommerce_coming_soon' ) ) {
			$list[] = array( 'name' => 'WooCommerce', 'url' => admin_url( 'admin.php?page=wc-settings&tab=site-visibility' ), 'part' => 'yes' === get_option( 'woocommerce_store_pages_only' ) );
		}
		if ( defined( 'SEEDPROD_VERSION' ) && array_filter( array_intersect_key( $get( 'seedprod_settings' ), array( 'enable_coming_soon_mode' => 1, 'enable_maintenance_mode' => 1 ) ) ) ) {
			$list[] = array( 'name' => 'SeedProd' );
		}
		if ( class_exists( 'UCP' ) && ! empty( $get( 'ucp_options' )['status'] ) ) {
			$list[] = array( 'name' => 'Under Construction' );
		}
		if ( class_exists( 'WP_Maintenance_Mode' ) && ! empty( $get( 'wpmm_settings' )['general']['status'] ) ) {
			$list[] = array( 'name' => 'LightStart' );
		}
		if ( class_exists( 'MTNC' ) && ! empty( $get( 'maintenance_options' )['state'] ) ) {
			$list[] = array( 'name' => 'Maintenance' );
		}
		if ( defined( 'ELEMENTOR_VERSION' ) && get_option( 'elementor_maintenance_mode_mode' ) && get_option( 'elementor_maintenance_mode_template_id' ) ) {
			$list[] = array( 'name' => 'Elementor' );
		}

		foreach ( $list as $i => $one ) {
			$list[ $i ] += array( 'url' => admin_url( 'plugins.php' ), 'part' => false );
		}

		return $list;
	}

	/*
	 * Visitors.
	 */

	/**
	 * Whether this request sees the website itself.
	 *
	 * @return bool
	 */
	private static function may_pass() {
		$is_open = current_user_can( 'edit_posts' )
			// A draft that is shown to others has its own secret, which was checked before.
			|| Preview::is_on()
			// Without robots.txt search engines take the whole site for broken.
			|| is_robots() || is_favicon()
			// Who signs up may read what happens with the address.
			|| is_privacy_policy()
			|| self::has_key();

		/**
		 * Filters whether a visitor sees the website although the sign "Opening soon" is on.
		 *
		 * @param bool $is_open
		 */
		return (bool) apply_filters( 'mantrio_sign_pass', $is_open );
	}

	/**
	 * @return bool
	 */
	private static function has_key() {
		$key = self::data()['key'];
		$has = isset( $_COOKIE[ self::KEY ] ) && is_string( $_COOKIE[ self::KEY ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::KEY ] ) ) : '';

		return '' !== $key && hash_equals( self::token( $key ), $has );
	}

	/**
	 * What the browser keeps: not the secret itself.
	 *
	 * @param string $key
	 * @return string
	 */
	private static function token( $key ) {
		return substr( wp_hash( 'mantrio-sign|' . $key ), 0, 32 );
	}

	/**
	 * Show the sign to whoever has to wait.
	 */
	public static function stop() {
		// phpcs:disable WordPress.Security.NonceVerification -- The secret in the address is the permission; nothing is changed on the site.
		$asked = isset( $_GET[ self::KEY ] ) && is_string( $_GET[ self::KEY ] ) ? sanitize_text_field( wp_unslash( $_GET[ self::KEY ] ) ) : '';
		$key   = self::data()['key'];

		if ( '' !== $asked && '' !== $key && hash_equals( $key, $asked ) ) {
			nocache_headers();
			header( 'X-Robots-Tag: noindex, nofollow' );
			header( 'Referrer-Policy: no-referrer' );
			setcookie(
				self::KEY,
				self::token( $key ),
				array(
					'expires'  => time() + MONTH_IN_SECONDS,
					'path'     => COOKIEPATH ? COOKIEPATH : '/',
					'domain'   => (string) COOKIE_DOMAIN,
					'secure'   => is_ssl(),
					'httponly' => true,
					'samesite' => 'Lax',
				)
			);
			wp_safe_redirect( remove_query_arg( self::KEY ), 302, 'Mantrio' );
			exit;
		}

		// What one of them sees must not be kept for all.
		self::keep_out_of_caches();

		if ( self::may_pass() ) {
			return;
		}

		// Messages of payment services, and pages with a secret of their own, answer in the course of this hook. What nobody has
		// answered at its end gets the sign, too.
		$is_later = isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'];

		foreach ( array( 'mantrio_receipt', 'mantrio_record', 'wc-ajax' ) as $name ) {
			$is_later = $is_later || ! empty( $_GET[ $name ] );
		}
		// phpcs:enable

		if ( $is_later ) {
			add_action( 'template_redirect', array( __CLASS__, 'show' ), PHP_INT_MAX );

			return;
		}

		self::show();
	}

	/**
	 * Somebody of the studio looks at the sign, also before it is on.
	 */
	public static function look() {
		if ( Access::build() ) {
			self::keep_out_of_caches();
			self::draw();
			exit;
		}
	}

	/**
	 * No plugin and no server on the way may keep this answer.
	 */
	private static function keep_out_of_caches() {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.VariableConstantNameFound -- A name that cache plugins read.
		}
		nocache_headers();
	}

	/**
	 * The answer to a visitor.
	 */
	public static function show() {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Compared only.
		$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '';

		if ( is_404() && false !== strpos( $path, '/.well-known/' ) ) {
			// Programs try several of these addresses. "Not here" sends them on to the next one, "closed" makes them give up.
			status_header( 404 );
			header( 'Content-Type: text/plain; charset=' . get_option( 'blog_charset' ) );
			exit;
		}

		status_header( 503 );
		header( 'Retry-After: ' . HOUR_IN_SECONDS );
		header( 'X-Robots-Tag: noindex, nofollow' );

		if ( is_feed() || get_query_var( 'sitemap' ) || get_query_var( 'sitemap-stylesheet' ) ) {
			// Programs read these, and they would stumble over a page.
			header( 'Content-Type: text/plain; charset=' . get_option( 'blog_charset' ) );
			echo esc_html( self::sentence( self::data()['text'] ) );
			exit;
		}

		self::draw();
		exit;
	}

	/**
	 * Look and facts of the website: of the one that is launched, or else of the one somebody works on.
	 *
	 * @return array styles, facts, logo (null, or url and alt).
	 */
	private static function source() {
		$all   = Settings::loaded( Frame::OPTION );
		$sites = is_array( $all ) && ! empty( $all['sites'] ) ? $all['sites'] : array();
		$front = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
		$site  = ! empty( $all['everywhere'] ) && isset( $sites[ $all['everywhere'] ] ) ? $sites[ $all['everywhere'] ] : null;

		foreach ( $site || ! $front ? array() : $sites as $one ) {
			if ( in_array( $front, array_map( 'intval', array_column( $one['pages'], 'post_id' ) ), true ) ) {
				$site = $one;
			}
		}

		if ( ! $site && null === Settings::loaded( Styles::OPTION ) ) {
			$all    = Sites::all();
			$live   = array_filter(
				$all,
				static function ( $row ) {
					return 'live' === $row['status'];
				}
			);
			$latest = key( $live ? $live : $all );
			$site   = $latest ? Sites::get( $latest ) : null;
			$site   = $site ? array( 'facts' => Sites::facts( $site ) ) + $site : null;
		}

		// The logo of the theme is made for the header of the theme. A white one could not be seen here, a name always can.
		$photo = $site && ! empty( $site['header']['data']['logo'] ) ? $site['header']['data']['logo'] : 0;

		return array(
			'styles' => $site ? Styles::clean( $site['styles'] ) : Styles::get(),
			'facts'  => $site ? array_filter( $site['facts'] ) + Sites::default_facts() : Types::facts(),
			'logo'   => $photo ? Photos::get( $photo ) : null,
		);
	}

	/**
	 * @param string $text Of the owner.
	 * @return string
	 */
	private static function sentence( $text ) {
		return '' !== $text ? $text : __( 'We are opening soon.', 'mantrabrain-starter-sites' );
	}

	/**
	 * How to reach the business.
	 *
	 * @param string[] $facts
	 * @return string
	 */
	private static function contact( $facts ) {
		$rows = '';

		foreach ( array( 'phone' => 'phone', 'email' => 'mail', 'address' => 'map-pin' ) as $name => $icon ) {
			$value = trim( (string) $facts[ $name ] );

			if ( '' === $value ) {
				continue;
			}

			$text = 'address' === $name ? esc_html( implode( ', ', array_filter( array_map( 'trim', explode( "\n", $value ) ) ) ) ) : '<bdi>' . esc_html( $value ) . '</bdi>';
			$url  = 'phone' === $name ? 'tel:' . preg_replace( '/[^0-9+]/', '', $value ) : ( 'email' === $name ? 'mailto:' . $value : '' );

			$rows .= '<li>' . Classes::svg( $icon, 18 ) . ( $url ? '<a href="' . esc_url( $url, array( 'tel', 'mailto' ) ) . '">' . $text . '</a>' : '<span>' . $text . '</span>' ) . '</li>';
		}

		return $rows ? '<ul class="sign-contact">' . $rows . '</ul>' : '';
	}

	/**
	 * A form that asks for an email address, like the one of the section "Newsletter".
	 *
	 * @return string
	 */
	private static function form() {
		return Form::render(
			array(
				'formname' => __( 'Opening soon', 'mantrabrain-starter-sites' ),
				'button'   => __( 'Tell me when you open', 'mantrabrain-starter-sites' ),
				'thanks'   => __( 'Thank you. We will write to you when we open.', 'mantrabrain-starter-sites' ),
				'news'     => true,
				'inline'   => true,
				'fields'   => array(
					array( 'kind' => 'mail', 'label' => __( 'Your email', 'mantrabrain-starter-sites' ), 'need' => true ),
					array( 'kind' => 'consent', 'label' => __( 'I agree to get news by email. I can stop it at any time.', 'mantrabrain-starter-sites' ), 'need' => true ),
				),
			)
		);
	}

	/**
	 * The page. It asks neither the theme nor other plugins for anything, so nothing of the website shows through.
	 */
	private static function draw() {
		$data = self::data();
		$from = self::source();
		$name = $from['facts']['name'];
		$text = self::sentence( $data['text'] );
		$form = $data['form'] ? self::form() : '';
		$css  = Styles::css( $from['styles'] ) . trim( preg_replace( '/\s*\n\s*/', '', file_get_contents( MANTRIO_DIR . 'assets/sign.css' ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$logo = $from['logo'] ? '<img src="' . esc_url( $from['logo']['url'] ) . '" alt="' . esc_attr( $name ) . '">' : esc_html( $name );
		$dark = Styles::contrast( $from['styles']['colors']['base'], '#ffffff' ) > Styles::contrast( $from['styles']['colors']['base'], '#000000' );

		header( 'Content-Type: text/html; charset=' . get_option( 'blog_charset' ) );
		header( 'X-Frame-Options: SAMEORIGIN' );
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<meta name="color-scheme" content="<?php echo $dark ? 'dark' : 'light'; ?>">
	<title><?php echo esc_html( $name . ' – ' . $text ); ?></title>
		<?php
		wp_site_icon();
		echo '<style>' . $css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput -- Made of checked values, see Styles::clean().

		if ( $form ) {
			wp_print_styles( 'mantrio-form' );
		}
		?>
</head>
<body>
<main class="sign">
	<p class="sign-name"><?php echo $logo; // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped above. ?></p>
	<h1><?php echo esc_html( $text ); ?></h1>
		<?php
		echo $form; // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped where it is drawn.
		echo $data['contact'] ? self::contact( $from['facts'] ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped where it is drawn.
		?>
</main>
		<?php
		if ( wp_script_is( Guard::SCRIPT ) ) {
			wp_print_scripts( Guard::SCRIPT );
		}
		?>
</body>
</html>
		<?php
	}

	/*
	 * The owner.
	 */

	/**
	 * A note in the bar of WordPress, on all pages, as long as the sign is on.
	 *
	 * @param \WP_Admin_Bar $bar
	 */
	public static function remind( $bar ) {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		$bar->add_node(
			array(
				'id'    => 'mantrio-sign',
				'title' => '<span style="display:inline-block;padding:0 10px;background:#f3c76b;color:#2a1c00;font-weight:600">' . esc_html__( 'Closed for visitors', 'mantrabrain-starter-sites' ) . '</span>',
				'href'  => Access::manage() ? mantrio_url( 'settings/sign' ) : ( Access::build() ? mantrio_url() : false ),
				'meta'  => array( 'title' => __( 'Visitors see the sign "Opening soon" and not your website.', 'mantrabrain-starter-sites' ) ),
			)
		);
	}
}
