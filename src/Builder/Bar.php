<?php
/**
 * The contact bar: up to three buttons that stay at the bottom of a phone. Call, WhatsApp, directions, an email, or a link.
 *
 * It is part of the website document as "bar" and is not there until somebody switches it on. It goes live with the launch and
 * is taken back with it, next to the announcement in the option of the frame, and like that it also shows with the header of the
 * theme. It is made of links alone: no script, no request, no cookie. Where they lead stands in the facts.
 *
 * @package Mantrio
 */

namespace Mantrio\Builder;

use Mantrio\Core\Text;
use Mantrio\Design\Classes;
use Mantrio\Lists\Values;
use Mantrio\Patterns\Library;

defined( 'ABSPATH' ) || exit;

/**
 * Bar class.
 */
final class Bar {

	const PART = 'bar';
	const MOST = 3;

	/** Kind => icon. That of WhatsApp is no mark of the company, only a bubble. */
	const KINDS = array( 'call' => 'phone', 'whatsapp' => 'message-circle', 'route' => 'map-pin', 'email' => 'mail', 'link' => 'arrow-right' );

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 21 );
		add_action( 'wp_footer', array( __CLASS__, 'bottom' ), 4 );
	}

	/*
	 * Document.
	 */

	/**
	 * The bar of a website, checked.
	 *
	 * @param mixed $input
	 * @return array|null on, buttons: kind, label, and number for WhatsApp or url for a link. Null when there is none.
	 */
	public static function clean( $input ) {
		if ( ! is_array( $input ) ) {
			return null;
		}

		$buttons = array();

		foreach ( isset( $input['buttons'] ) && is_array( $input['buttons'] ) ? $input['buttons'] : array() as $row ) {
			$kind = is_array( $row ) && isset( $row['kind'] ) && is_string( $row['kind'] ) ? $row['kind'] : '';

			if ( ! isset( self::KINDS[ $kind ] ) || isset( $buttons[ $kind ] ) || count( $buttons ) >= self::MOST ) {
				continue;
			}

			$buttons[ $kind ] = array( 'kind' => $kind, 'label' => mb_substr( Text::line( isset( $row['label'] ) ? $row['label'] : '' ), 0, 24 ) );

			if ( 'whatsapp' === $kind ) {
				$buttons[ $kind ]['number'] = mb_substr( Text::line( isset( $row['number'] ) ? $row['number'] : '' ), 0, 40 );
			} elseif ( 'link' === $kind ) {
				$buttons[ $kind ]['url'] = Library::clean_url( isset( $row['url'] ) ? $row['url'] : '' );
			}
		}

		// Switched off it keeps its buttons for the next time.
		return $buttons || ! empty( $input['on'] ) ? array( 'on' => ! empty( $input['on'] ), 'buttons' => array_values( $buttons ) ) : null;
	}

	/**
	 * Words of the buttons, where nobody has written others.
	 *
	 * @return string[]
	 */
	public static function words() {
		return array(
			'call'     => __( 'Call', 'mantrabrain-starter-sites' ),
			'whatsapp' => 'WhatsApp',
			'route'    => __( 'Directions', 'mantrabrain-starter-sites' ),
			'email'    => __( 'Email', 'mantrabrain-starter-sites' ),
			'link'     => __( 'More', 'mantrabrain-starter-sites' ),
		);
	}

	/**
	 * Where a button leads.
	 *
	 * @param array $button
	 * @param array $context facts, links.
	 * @return string Empty when something is missing for it.
	 */
	public static function address( $button, $context ) {
		$fact = static function ( $name ) use ( $context ) {
			return isset( $context['facts'][ $name ] ) ? trim( (string) $context['facts'][ $name ] ) : '';
		};

		switch ( $button['kind'] ) {
			case 'call':
				$number = Values::dial( $fact( 'phone' ) );

				return '' === $number ? '' : 'tel:' . $number;

			case 'whatsapp':
				$number = self::whatsapp( '' === $button['number'] ? $fact( 'phone' ) : $button['number'] );

				return '' === $number ? '' : 'https://wa.me/' . $number;

			case 'route':
				$place = trim( (string) preg_replace( '/\s+/', ' ', $fact( 'address' ) ) );

				return '' === $place ? '' : 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $place );

			case 'email':
				$email = sanitize_email( $fact( 'email' ) );

				return '' === $email ? '' : 'mailto:' . $email;
		}

		$url = (string) Library::address( $button['url'], $context );

		// A page that is not public, or a fact that is missing.
		return in_array( $url, array( '#', 'tel:', 'mailto:' ), true ) ? '' : $url;
	}

	/**
	 * A number as WhatsApp wants it: with the code of the country, digits alone. "+49 (0)30 1" becomes 49301.
	 *
	 * @param string $text
	 * @return string Empty without + or 00 at the start: "9841234567" could be a number of another country, so the link would lead
	 *                to somebody else.
	 */
	public static function whatsapp( $text ) {
		return preg_match( '/^(?:\+|00)([1-9]\d{7,14})$/', Values::dial( $text ), $m ) ? $m[1] : '';
	}

	/**
	 * Buttons that visitors do not see, and why. For apps.
	 *
	 * @param array $site
	 * @return string[] Kind => reason.
	 */
	public static function missing( $site ) {
		$list    = array();
		$context = array( 'facts' => Sites::facts( $site ), 'links' => array() );
		$why     = array(
			'call'     => 'the fact "phone" is missing.',
			'whatsapp' => 'it needs a number that begins with + and the code of the country, such as +49 170 1234567. Ask the owner for the country, do not guess it.',
			'route'    => 'the fact "address" is missing.',
			'email'    => 'the fact "email" is missing.',
			'link'     => 'its link leads nowhere.',
		);

		foreach ( $site['pages'] as $page ) {
			$context['links'][ $page['id'] ]   = home_url( '/' . $page['slug'] . '/' );
			$context['links'][ $page['slug'] ] = home_url( '/' . $page['slug'] . '/' );
		}

		foreach ( empty( $site[ self::PART ]['on'] ) ? array() : $site[ self::PART ]['buttons'] as $button ) {
			if ( '' === self::address( $button, $context ) ) {
				$list[ $button['kind'] ] = $why[ $button['kind'] ];
			}
		}

		return $list;
	}

	/**
	 * For a list of changes.
	 *
	 * @param array|null $bar
	 * @return string
	 */
	public static function lines( $bar ) {
		if ( empty( $bar['on'] ) ) {
			return '';
		}

		$words = self::words();

		return implode(
			', ',
			array_map(
				static function ( $row ) use ( $words ) {
					$more = isset( $row['number'] ) ? $row['number'] : ( isset( $row['url'] ) ? $row['url'] : '' );

					return ( '' === $row['label'] ? $words[ $row['kind'] ] : $row['label'] ) . ( '' === $more ? '' : " ($more)" );
				},
				$bar['buttons']
			)
		);
	}

	/**
	 * Keep the bar for the visitors.
	 *
	 * @param array $site       Document, launched.
	 * @param bool  $everywhere Also on posts, archives and the shop.
	 */
	public static function save( $site, $everywhere ) {
		$all = get_option( Frame::OPTION );

		// Nobody has one, so the option stays as it is.
		if ( empty( $site[ self::PART ]['on'] ) && empty( $all['bars'] ) ) {
			return;
		}

		Frame::change(
			static function ( $all ) use ( $site, $everywhere ) {
				$list = isset( $all['bars'] ) ? $all['bars'] : array();

				unset( $list[ $site['id'] ] );

				foreach ( $list as $id => $row ) {
					if ( ! array_filter( $row['pages'], 'get_post' ) ) {
						unset( $list[ $id ] );
					} elseif ( $everywhere ) {
						// Only one website is everywhere.
						$list[ $id ]['everywhere'] = false;
					}
				}

				if ( ! empty( $site[ self::PART ]['on'] ) ) {
					$list[ $site['id'] ] = array(
						'bar'        => $site[ self::PART ],
						'facts'      => array_intersect_key( Sites::facts( $site ), array( 'phone' => 1, 'email' => 1, 'address' => 1, 'shop' => 1 ) ),
						'pages'      => array_filter( array_column( $site['pages'], 'post_id', 'id' ) ),
						'slugs'      => array_column( $site['pages'], 'slug', 'id' ),
						'everywhere' => (bool) $everywhere,
					);
				}

				$all['bars'] = $list;

				return $all;
			}
		);
	}

	/*
	 * Drawing.
	 */

	/**
	 * The buttons.
	 *
	 * @param array $bar
	 * @param array $context facts, links.
	 * @param bool  $is_all  For the studio: show those for which something is missing, too.
	 * @return string Empty when no button leads anywhere.
	 */
	public static function html( $bar, $context, $is_all = false ) {
		$words = self::words();
		$html  = '';

		foreach ( empty( $bar['on'] ) ? array() : $bar['buttons'] as $button ) {
			$url = self::address( $button, $context );

			if ( '' === $url && ! $is_all ) {
				continue;
			}

			$html .= '<a' . ( '' === $url ? ' class="is-missing" href="#"' : ' href="' . esc_url( $url, array( 'http', 'https', 'mailto', 'tel' ) ) . '"' ) . '>'
				. Classes::svg( self::KINDS[ $button['kind'] ], 22 )
				. '<span>' . esc_html( empty( $button['label'] ) ? $words[ $button['kind'] ] : $button['label'] ) . '</span></a>';
		}

		return '' === $html ? '' : '<nav class="mantrio-reach" aria-label="' . esc_attr__( 'Quick contact', 'mantrabrain-starter-sites' ) . '">' . $html . '</nav>';
	}

	/**
	 * Its rules.
	 *
	 * @return string
	 */
	public static function css() {
		return trim( preg_replace( array( '~/\*.*?\*/~s', '/\s*\n\s*/' ), '', file_get_contents( MANTRIO_DIR . 'assets/bar.css' ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}

	/*
	 * Visitors.
	 */

	/**
	 * The bar this request shows.
	 *
	 * @return string
	 */
	private static function now() {
		static $now = null;

		if ( null !== $now ) {
			return $now;
		}

		$now = '';
		$all = \Mantrio\Core\Settings::loaded( Frame::OPTION );

		if ( empty( $all['bars'] ) || Preview::is_on() || is_embed() || is_feed() ) {
			return '';
		}

		// Nothing comes between somebody and the till.
		if ( function_exists( 'is_checkout' ) && ( is_checkout() || is_cart() ) ) {
			return '';
		}

		$here  = is_page() ? get_queried_object_id() : 0;
		$found = null;

		foreach ( $all['bars'] as $row ) {
			if ( $here && in_array( $here, $row['pages'], true ) ) {
				$found = $row;
				break;
			}
			if ( ! empty( $row['everywhere'] ) ) {
				$found = $row;
			}
		}

		if ( ! $found ) {
			return '';
		}

		$links = array();

		foreach ( $found['pages'] as $id => $post ) {
			if ( 'publish' === get_post_status( $post ) ) {
				$links[ $id ] = get_permalink( $post );
				if ( isset( $found['slugs'][ $id ] ) ) {
					$links[ $found['slugs'][ $id ] ] = $links[ $id ];
				}
			}
		}

		$now = self::html( $found['bar'], array( 'facts' => $found['facts'], 'links' => $links ) );

		return $now;
	}

	/**
	 * Its few rules, printed into the head.
	 */
	public static function enqueue() {
		if ( '' === self::now() ) {
			return;
		}

		wp_register_style( 'mantrio-bar', false, array(), MANTRIO_VERSION );
		wp_enqueue_style( 'mantrio-bar' );
		wp_add_inline_style( 'mantrio-bar', self::css() );
	}

	/**
	 * After the footer. In the studio the bar brings its rules along, so that both come and go together.
	 */
	public static function bottom() {
		echo Preview::is_on() ? Preview::bar() : self::now(); // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped where it is drawn.
	}
}
