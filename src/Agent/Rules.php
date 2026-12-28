<?php
/**
 * What the owner tells the apps: pages they may not change, and notes on how to work.
 *
 * Only an administrator writes these, on the screen "Connect your AI". There is no tool for them, and there must be none.
 *
 * @package Mantrio
 */

namespace Mantrio\Agent;

use Mantrio\Builder\Menu;
use Mantrio\Builder\Sites;
use Mantrio\Core\Settings;
use Mantrio\Core\Text;

defined( 'ABSPATH' ) || exit;

/**
 * Rules class.
 */
final class Rules {

	const OPTION = 'mantrio_agent_rules';
	const LONG   = 4000;

	/**
	 * @return array notes: for all websites. sites: id => locked (ids of pages), notes.
	 */
	private static function all() {
		$all = get_option( self::OPTION );
		$all = is_array( $all ) ? $all : array();

		return array(
			'notes' => isset( $all['notes'] ) && is_string( $all['notes'] ) ? $all['notes'] : '',
			'sites' => isset( $all['sites'] ) && is_array( $all['sites'] ) ? $all['sites'] : array(),
		);
	}

	/**
	 * @param callable $work Gets the rules and gives them back.
	 * @return true|\WP_Error
	 */
	private static function change( $work ) {
		return Settings::alone(
			array( self::OPTION ),
			static function () use ( $work ) {
				$all          = $work( self::all() );
				$all['sites'] = array_filter(
					$all['sites'],
					static function ( $row ) {
						return ! empty( $row['locked'] ) || ( isset( $row['notes'] ) && '' !== $row['notes'] );
					}
				);

				return Settings::put( self::OPTION, $all ) ? true : Settings::not_stored();
			}
		);
	}

	/**
	 * @param string $site_id Empty for the notes that count for all websites.
	 * @return string
	 */
	public static function notes( $site_id = '' ) {
		$all = self::all();

		if ( '' === $site_id ) {
			return $all['notes'];
		}

		return isset( $all['sites'][ $site_id ]['notes'] ) ? $all['sites'][ $site_id ]['notes'] : '';
	}

	/**
	 * @param string $site_id
	 * @return string[] Ids of pages.
	 */
	public static function locked( $site_id ) {
		$all = self::all();

		return isset( $all['sites'][ $site_id ]['locked'] ) ? array_map( 'strval', $all['sites'][ $site_id ]['locked'] ) : array();
	}

	/**
	 * @param string $site_id Empty for all websites.
	 * @param mixed  $text
	 * @return true|\WP_Error
	 */
	public static function set_notes( $site_id, $text ) {
		$text = Text::lines( $text );

		if ( '' !== $site_id && ! Sites::get( $site_id ) ) {
			return self::no_site();
		}
		if ( mb_strlen( $text ) > self::LONG ) {
			/* translators: %d: number of letters */
			return new \WP_Error( 'too_long', sprintf( __( 'The notes can have up to %d letters. Shorten them a little.', 'mantrabrain-starter-sites' ), self::LONG ), array( 'status' => 400 ) );
		}

		return self::change(
			static function ( $all ) use ( $site_id, $text ) {
				if ( '' === $site_id ) {
					$all['notes'] = $text;
				} else {
					$all['sites'][ $site_id ]['notes'] = $text;
				}

				return $all;
			}
		);
	}

	/**
	 * @param string $site_id
	 * @param mixed  $pages   Ids of all pages that are locked from now on.
	 * @return true|\WP_Error
	 */
	public static function set_locked( $site_id, $pages ) {
		$site = Sites::get( $site_id );

		if ( ! $site ) {
			return self::no_site();
		}

		$pages = array_values( array_intersect( array_map( 'strval', array_column( $site['pages'], 'id' ) ), array_map( 'strval', array_filter( (array) $pages, 'is_scalar' ) ) ) );

		return self::change(
			static function ( $all ) use ( $site_id, $pages ) {
				$all['sites'][ $site_id ]['locked'] = $pages;

				return $all;
			}
		);
	}

	/**
	 * @return \WP_Error
	 */
	private static function no_site() {
		return new \WP_Error( 'no_site', __( 'This website is not here any more.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
	}

	/**
	 * The website is deleted.
	 *
	 * @param string $site_id
	 */
	public static function forget( $site_id ) {
		if ( isset( self::all()['sites'][ $site_id ] ) ) {
			self::change(
				static function ( $all ) use ( $site_id ) {
					unset( $all['sites'][ $site_id ] );

					return $all;
				}
			);
		}
	}

	/**
	 * Whether an app would change a page that is locked.
	 *
	 * @param array $old
	 * @param array $new
	 * @return \WP_Error|null
	 */
	public static function broken( $old, $new ) {
		$locked = self::locked( $old['id'] );

		if ( ! $locked ) {
			return null;
		}

		// As it will be stored: another page with the same address, or a second home page, changes this one only there.
		$new    = Sites::clean( $new, $old );
		$old    = Sites::clean( $old, $old );
		$now    = array_column( $new['pages'], null, 'id' );
		$places = array( self::places( $old ), self::places( $new ) );

		foreach ( $old['pages'] as $page ) {
			$id = $page['id'];

			if ( in_array( (string) $id, $locked, true ) && ( ! isset( $now[ $id ] ) || self::face( $page ) !== self::face( $now[ $id ] ) || ( isset( $places[0][ $id ] ) ? $places[0][ $id ] : null ) !== ( isset( $places[1][ $id ] ) ? $places[1][ $id ] : null ) ) ) {
				return new \WP_Error( 'locked', "The owner has locked the page \"{$page['title']}\" ({$page['id']}) for AI, and this would change it: its sections, its title or address, or its place in the menu. Nothing was changed. Leave the page as it is and say so. Only the owner can unlock it, in WordPress under Mantrio, Connect your AI." );
			}
		}

		return null;
	}

	/**
	 * How the pages stand in the menu.
	 *
	 * @param array $site
	 * @return array[] Id of a page => its row without the id, and what it stands below.
	 */
	private static function places( $site ) {
		$list  = array();
		$above = array();
		$site  = Menu::arranged( $site );

		foreach ( Menu::rows( $site['menu'], array_map( 'strval', array_column( wp_list_filter( $site['pages'], array( 'menu' => true ) ), 'id' ) ) ) as $row ) {
			$above[ $row['level'] ] = isset( $row['page'] ) ? $row['page'] : $row['id'];

			if ( 'page' === $row['kind'] ) {
				$list[ $row['page'] ] = array( $row['level'] ? $above[ $row['level'] - 1 ] : '', array_filter( array_diff_key( $row, array( 'id' => 1 ) ) ) );
			}
		}

		return $list;
	}

	/**
	 * What belongs to the owner on a page. Which copies a section has elsewhere, and what a launch notes, does not count.
	 *
	 * @param array $page
	 * @return array
	 */
	private static function face( $page ) {
		$page['sections'] = array_map(
			static function ( $item ) {
				// A section gets a name when somebody links to it from elsewhere.
				unset( $item['design']['anchor'] );

				return array_diff_key( $item, array( 'twin' => 1, 'own' => 1 ) );
			},
			$page['sections']
		);

		return array_diff_key( $page, array( 'post_id' => 1, 'hash' => 1, 'from' => 1 ) );
	}

	/**
	 * For the screen.
	 *
	 * @return array notes, most, sites: id, title, notes, pages (id, title, locked).
	 */
	public static function for_screen() {
		$list = array();

		foreach ( array_keys( Sites::all() ) as $id ) {
			$site = Sites::get( $id );

			if ( ! $site ) {
				continue;
			}

			$locked = self::locked( (string) $id );
			$pages  = array();

			foreach ( $site['pages'] as $page ) {
				$pages[] = array( 'id' => $page['id'], 'title' => $page['title'], 'locked' => in_array( (string) $page['id'], $locked, true ) );
			}

			$list[] = array( 'id' => $site['id'], 'title' => $site['title'], 'notes' => self::notes( (string) $id ), 'pages' => $pages );
		}

		return array( 'notes' => self::notes(), 'most' => self::LONG, 'sites' => $list );
	}
}
