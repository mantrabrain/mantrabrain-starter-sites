<?php
/**
 * The announcement of a website: a bar at the top, a card in the corner, or a window.
 *
 * It is part of the website document like the header, goes live with the launch and is taken back with it. It is kept next
 * to header and footer in the option of the frame, but it does not need them: it also shows with the header of the theme.
 *
 * This is the only place where the plugin gives visitors a script: a few lines in the page itself, and only when there is
 * a card or a window, or a bar that can be closed. Nothing opens on arrival, nothing is loaded, and no cookie is set; the
 * browser of the visitor remembers for itself what was closed.
 *
 * @package Mantrio
 */

namespace Mantrio\Builder;

use Mantrio\Patterns\Library;

defined( 'ABSPATH' ) || exit;

/**
 * Announce class.
 */
final class Announce {

	const PART = 'announce';
	const ID   = 'mantrio-announce';

	/**
	 * The only script for visitors: 1.3 kB, 0.7 kB on its way, no dependency.
	 *
	 * k writes down that it was closed, v opens it, z tells that it was closed lately. Once a second it looks whether the moment
	 * has come, and waits while the visitor is writing or something else is open. A link to #mantrio-announce always opens it, and an
	 * answer to the form inside opens it again after sending.
	 */
	const SCRIPT = '(function(d,e,o,h,s,z,i){e=d.getElementById("mantrio-announce");o=e.dataset;h=o.when;s=0;if(!o.bar&&!e.close&&!e.showPopover)return;function k(){try{localStorage[o.id]=Date.now()}catch(x){}}function v(){clearInterval(i);e.matches(":modal,:popover-open")||(e.close?e.showModal():e.showPopover())}function on(t,n,f){t.addEventListener(n,f)}try{z=Date.now()-localStorage[o.id]<o.days*864e5}catch(x){}if(o.until<Date.now()/1e3||o.bar&&z)return e.remove();if(o.bar){z=e.lastChild;z.hidden=0;z.onclick=function(){k();e.remove()};return}if(h=="leave"){h="read";matchMedia("(hover:hover)").matches&&(h="-",on(d.documentElement,"mouseleave",function(c){c.clientY<1&&(h="")}))}z||h=="click"||(i=setInterval(function(){s++;(h=="wait"?s>=o.wait:h?h=="read"&&s>4&&(scrollY+innerHeight)*2>d.body.scrollHeight:1)&&!d.querySelector(":modal,:popover-open")&&!/^(IN|TEXTA|SEL)/.test(d.activeElement.tagName)&&v()},1e3));on(d,"click",function(c,a){a=c.target;if(a==e)return e.close&&e.close();a=a.closest("a");a&&(a.hash=="#mantrio-announce"?(c.preventDefault(),v()):e.contains(a)&&k())});on(d,"keydown",function(c){c.key=="Escape"&&!e.close&&e.hidePopover()});e.onsubmit=e.onclose=k;on(e,"toggle",function(c){c.newState=="closed"&&k()});e.querySelector(".mantrio-form__done,.mantrio-form__error")&&v()})(document)';

	/**
	 * A bar needs only the part that closes it: 0.3 kB.
	 */
	const BAR = '(function(e,o,b,z){o=e.dataset;b=e.lastChild;try{z=Date.now()-localStorage[o.id]<o.days*864e5}catch(x){}if(z||o.until<Date.now()/1e3)return e.remove();b.hidden=0;b.onclick=function(){try{localStorage[o.id]=Date.now()}catch(x){}e.remove()}})(document.getElementById("mantrio-announce"))';

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 21 );
		add_action( 'wp_body_open', array( __CLASS__, 'top' ), 1 );
		add_action( 'wp_footer', array( __CLASS__, 'bottom' ), 5 );

		foreach ( array( 'save_post_page', 'deleted_post', 'permalink_structure_changed', 'edit_attachment' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'forget' ), 10, 0 );
		}
	}

	/*
	 * Document.
	 */

	/**
	 * Announcement of a website, checked.
	 *
	 * @param mixed $input
	 * @param mixed $stored Kept while the plugin of its layout is off.
	 * @return array|null Null for none.
	 */
	public static function clean( $input, $stored = null ) {
		if ( ! is_array( $input ) || empty( $input['section'] ) || ! is_string( $input['section'] ) ) {
			return null;
		}

		$slug    = sanitize_key( $input['section'] );
		$section = Library::get( $slug );

		if ( ! $section || ! isset( $section['frame'] ) || self::PART !== $section['frame'] ) {
			return is_array( $stored ) && $stored['section'] === $slug ? $stored : null;
		}

		return array(
			'id'      => self::PART,
			'section' => $slug,
			'data'    => Library::clean_data( isset( $input['data'] ) ? $input['data'] : array(), $section['fields'], ! isset( $input['data'] ) || ! empty( $input['fill'] ) ),
			'design'  => Library::clean_design( isset( $input['design'] ) ? $input['design'] : array(), $section ),
			'sample'  => ! empty( $input['sample'] ),
		);
	}

	/**
	 * Keep the announcement for the visitors.
	 *
	 * @param array $site       Document, launched.
	 * @param bool  $everywhere Also on posts, archives and the shop.
	 */
	public static function save( $site, $everywhere ) {
		Frame::change(
			static function ( $all ) use ( $site, $everywhere ) {
				return self::put( $all, $site, $everywhere );
			}
		);
	}

	/**
	 * @param array $all
	 * @param array $site
	 * @param bool  $everywhere
	 * @return array
	 */
	private static function put( $all, $site, $everywhere ) {
		$list = isset( $all['notices'] ) ? $all['notices'] : array();

		unset( $list[ $site['id'] ] );

		if ( $everywhere ) {
			// Only one website is everywhere.
			foreach ( $list as $id => $row ) {
				$list[ $id ]['everywhere'] = false;
			}
		}

		if ( ! empty( $site[ self::PART ] ) ) {
			$list[ $site['id'] ] = array(
				'item'       => $site[ self::PART ],
				'facts'      => Sites::facts( $site ),
				'styles'     => $site['styles'],
				'pages'      => array_filter( array_column( $site['pages'], 'post_id', 'id' ) ),
				'slugs'      => array_column( $site['pages'], 'slug', 'id' ),
				'everywhere' => (bool) $everywhere,
			);
		}

		$all['notices'] = $list;

		return $all;
	}

	/**
	 * Draw again at the next visit.
	 */
	public static function forget() {
		$all = get_option( Frame::OPTION );

		if ( ! is_array( $all ) || empty( $all['notices'] ) ) {
			return;
		}

		if ( ! array_filter( array_column( $all['notices'], 'html' ) ) ) {
			return;
		}

		Frame::change(
			static function ( $now ) {
				foreach ( isset( $now['notices'] ) ? $now['notices'] : array() as $id => $row ) {
					unset( $now['notices'][ $id ]['html'] );
				}

				return $now;
			}
		);
	}

	/*
	 * Visitors.
	 */

	/**
	 * The announcement this request shows.
	 *
	 * @return array|null html (with the form as a block), is_bar, script.
	 */
	private static function now() {
		static $now = false;

		if ( false !== $now ) {
			return $now;
		}

		$now = null;
		$all = get_option( Frame::OPTION );

		if ( empty( $all['notices'] ) || Preview::is_on() || is_embed() || is_feed() ) {
			return null;
		}

		$here  = is_page() ? get_queried_object_id() : 0;
		$found = '';

		foreach ( $all['notices'] as $id => $row ) {
			if ( $here && in_array( $here, $row['pages'], true ) ) {
				$found = $id;
				break;
			}
			if ( ! empty( $row['everywhere'] ) ) {
				$found = $id;
			}
		}

		if ( '' === $found || ! self::is_time( $all['notices'][ $found ], $here ) ) {
			return null;
		}

		$row    = $all['notices'][ $found ];
		$is_bar = 'notice-bar' === $row['item']['section'];

		// Nothing comes between somebody and the till.
		if ( ! $is_bar && function_exists( 'is_checkout' ) && ( is_checkout() || is_cart() ) ) {
			return null;
		}

		$stamp = md5( MANTRIO_VERSION . get_option( 'home' ) . get_option( 'permalink_structure' ) );
		$locale = Frame::language();
		$is_old = ! isset( $row['html'], $row['stamp'] ) || $row['stamp'] !== $stamp || ! is_array( $row['html'] );

		if ( $is_old || ! isset( $row['html'][ $locale ] ) ) {
			$row['html']  = array( $locale => self::draw( $row ) ) + ( $is_old ? array() : $row['html'] );
			$row['stamp'] = $stamp;

			$old = array_diff_key( $row, array( 'html' => 1, 'stamp' => 1 ) );

			count( $row['html'] ) <= Frame::LANGUAGES && Frame::change(
				static function ( $now ) use ( $found, $row, $old ) {
					// Another launch was faster: what was drawn here is old.
					if ( isset( $now['notices'][ $found ] ) && array_diff_key( $now['notices'][ $found ], array( 'html' => 1, 'stamp' => 1 ) ) === $old ) {
						$now['notices'][ $found ] = $row;
					}

					return $now;
				}
			);
		}

		$now = array(
			'html'   => \Mantrio\Blocks\Data::fill( $row['html'][ $locale ] ),
			'is_bar' => $is_bar,
			'script' => ! $is_bar || ! empty( $row['item']['data']['close'] ),
		);

		return $now;
	}

	/**
	 * @param array $row
	 * @param int   $here Page, or 0.
	 * @return bool
	 */
	private static function is_time( $row, $here ) {
		$data  = $row['item']['data'];
		$today = wp_date( 'Y-m-d' );

		if ( ( ! empty( $data['from'] ) && $today < $data['from'] ) || ( ! empty( $data['until'] ) && $today > $data['until'] ) ) {
			return false;
		}

		return empty( $data['pages'] ) || in_array( array_search( $here, $row['pages'], true ), $data['pages'], true );
	}

	/**
	 * @param array $row
	 * @return string
	 */
	private static function draw( $row ) {
		$links = array();

		foreach ( $row['pages'] as $id => $post ) {
			if ( 'publish' === get_post_status( $post ) ) {
				$links[ $id ] = get_permalink( $post );
				if ( isset( $row['slugs'][ $id ] ) ) {
					$links[ $row['slugs'][ $id ] ] = $links[ $id ];
				}
			}
		}

		return Library::render( $row['item']['section'], $row['item']['data'], $row['item']['design'], array( 'facts' => $row['facts'], 'links' => $links, 'styles' => $row['styles'] ) );
	}

	/**
	 * @return string
	 */
	private static function script() {
		return wp_get_inline_script_tag( self::SCRIPT );
	}

	/**
	 * Its few rules, printed into the head.
	 */
	public static function enqueue() {
		if ( ! Preview::is_on() && ! self::now() ) {
			return;
		}

		wp_register_style( 'mantrio-announce', false, array(), MANTRIO_VERSION );
		wp_enqueue_style( 'mantrio-announce' );
		wp_add_inline_style( 'mantrio-announce', trim( preg_replace( array( '~/\*.*?\*/~s', '/\s*\n\s*/' ), '', file_get_contents( MANTRIO_DIR . 'assets/notice.css' ) ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}

	/**
	 * The bar, as the first thing in the page. In the studio everything stands here.
	 */
	public static function top() {
		if ( Preview::is_on() ) {
			$html = Preview::part( self::PART );
			// The studio opens it itself; a preview in its own window behaves like the real page, again and again.
			echo $html . ( false !== strpos( $html, 'mantrio-announce' ) ? wp_get_inline_script_tag( 'if(self===top){document.getElementById("mantrio-announce").dataset.days=0;' . self::SCRIPT . '}' ) : '' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped where it is drawn.
			return;
		}

		$now = self::now();

		if ( $now && $now['is_bar'] ) {
			echo $now['html'] . ( $now['script'] ? wp_get_inline_script_tag( self::BAR ) : '' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped where it is drawn.
		}
	}

	/**
	 * Card and window, as the last thing.
	 */
	public static function bottom() {
		$now = Preview::is_on() ? null : self::now();

		if ( $now && ! $now['is_bar'] ) {
			// The form inside is drawn for each visit.
			echo do_blocks( $now['html'] ) . self::script(); // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped where it is drawn.
		}
	}
}
