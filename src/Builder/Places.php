<?php
/**
 * Links to a place on a page: to a section of the website, wherever it stands.
 *
 * People and apps write "section:ID". What is stored knows more: "section:ID@PAGE#NAME", so that whoever draws the link needs
 * neither the section nor its page. At every saving all of them are set right again: a section that has moved is found on its
 * new page, one that is linked gets a name for its address, and the link to one that is gone leads to the page it stood on.
 *
 * @package Mantrio
 */

namespace Mantrio\Builder;

use Mantrio\Design\Section;
use Mantrio\Patterns\Library;

defined( 'ABSPATH' ) || exit;

/**
 * Places class.
 */
final class Places {

	const LINK = '/^section:([a-z0-9-]{1,40})(?:@([a-z0-9-]{1,40}))?(?:#([a-z0-9-]{1,70}))?$/';

	/** Names that themes and WordPress give to parts of a page, and "top", which browsers know. */
	const TAKEN = array( 'top', 'content', 'main', 'primary', 'secondary', 'page', 'site', 'header', 'footer', 'masthead', 'colophon', 'comments', 'respond', 'wrapper', 'root', 'app' );

	/**
	 * Closes the menu of the phone when an entry leads to a place on the page that is open, because no new page comes. And an
	 * address with the mark of a campaign is still the same page.
	 */
	const SCRIPT = '(function(d,l){d.addEventListener("click",function(e){var a=e.target.closest&&e.target.closest(".mantrio-nav a[href*=\'#\']");if(!a||e.defaultPrevented||e.button||e.metaKey||e.ctrlKey||e.shiftKey||a.origin!==l.origin||a.pathname!==l.pathname||a.hash.length<2||!d.getElementById(decodeURIComponent(a.hash.slice(1))))return;var o=a.search!==l.search;if(o&&(a.search||!/^\?((utm_\w+|gclid|fbclid|msclkid)=[^&]*&?)+$/.test(l.search)))return;d.querySelectorAll(".mantrio-nav:popover-open,.mantrio-sub:popover-open").forEach(function(p){p.hidePopover()});if(o){e.preventDefault();l.hash=a.hash}})})(document,location)';

	/**
	 * The parts of such a link.
	 *
	 * @param mixed $url
	 * @return string[]|null id, page, name. The last two may be empty.
	 */
	public static function read( $url ) {
		return is_string( $url ) && 0 === strpos( $url, 'section:' ) && preg_match( self::LINK, $url, $m ) ? array( $m[1], isset( $m[2] ) ? $m[2] : '', isset( $m[3] ) ? $m[3] : '' ) : null;
	}

	/**
	 * Where such a link leads.
	 *
	 * @param string $url
	 * @param array  $context links, and here: the page it stands on, when that is known.
	 * @return string "#" when even the page is gone, as with a link to a page.
	 */
	public static function address( $url, $context ) {
		$link = self::read( $url );

		if ( ! $link || ! isset( $context['links'][ $link[1] ] ) ) {
			return '#';
		}

		// On the page itself without its address, so that nothing loads again.
		return ( '' !== $link[2] && isset( $context['here'] ) && $context['here'] === $link[1] ? '' : $context['links'][ $link[1] ] ) . ( '' === $link[2] ? '' : '#' . $link[2] );
	}

	/**
	 * The section a link means. Ids are unique on a page only, so the page of the link comes first, then the one it stands on.
	 *
	 * @param array  $site
	 * @param string $id
	 * @param string $page Id or address of the page the link names.
	 * @param string $here Page the link stands on.
	 * @return int[]|null Place of the page and of the section in it.
	 */
	public static function find( $site, $id, $page = '', $here = '' ) {
		$found = array();

		foreach ( $site['pages'] as $p => $row ) {
			foreach ( $row['sections'] as $n => $item ) {
				if ( (string) $item['id'] === $id ) {
					$found[ (string) $row['id'] === $page || $row['slug'] === $page ? 0 : ( (string) $row['id'] === $here ? 1 : 2 ) ][] = array( $p, $n );
				}
			}
		}
		ksort( $found );

		return $found ? current( $found )[0] : null;
	}

	/**
	 * Set all links to sections right. A website without them stays as it is.
	 *
	 * @param array $site Checked document.
	 * @param array $old  The stored one: it knows the names there were, and where a section stood.
	 * @return array
	 */
	public static function settle( $site, $old = array() ) {
		foreach ( Menu::picks( $site ) as $row ) {
			self::name( $site, 0, $row[0], $old );
		}

		$work = static function ( &$value, $here ) use ( &$site, $old ) {
			$link = self::read( $value );

			if ( ! $link ) {
				return;
			}

			$at = self::find( $site, $link[0], $link[1], $here );
			$at = $at && self::is_gone( $site, $old, $link, $site['pages'][ $at[0] ], $value ) ? self::moved( $site, $old, $link[0] ) : $at;

			if ( $at ) {
				$value = 'section:' . $link[0] . '@' . $site['pages'][ $at[0] ]['id'] . '#' . self::name( $site, $at[0], $at[1], $old );
				return;
			}

			$was   = '' === $link[1] && ! empty( $old['pages'] ) ? self::find( $old, $link[0], '', $here ) : null;
			$page  = $was ? (string) $old['pages'][ $was[0] ]['id'] : $link[1];
			$value = 'section:' . $link[0] . ( '' === $page ? '' : '@' . $page );
		};

		// The names go into the document while its links are read, so only the links are taken by reference.
		foreach ( array_keys( $site['pages'] ) as $p ) {
			foreach ( array_keys( $site['pages'][ $p ]['sections'] ) as $n ) {
				$data = $site['pages'][ $p ]['sections'][ $n ]['data'];
				if ( self::each( $data, $work, (string) $site['pages'][ $p ]['id'] ) ) {
					$site['pages'][ $p ]['sections'][ $n ]['data'] = $data;
				}
			}
		}
		foreach ( array( 'header', 'footer', 'announce', 'parts', 'menu', Bar::PART ) as $name ) {
			if ( ! empty( $site[ $name ] ) && is_array( $site[ $name ] ) ) {
				$data = $site[ $name ];
				if ( self::each( $data, $work, '' ) ) {
					$site[ $name ] = $data;
				}
			}
		}

		return $site;
	}

	/**
	 * Whether the section of a link was taken away from its page, and what was found is another one with the same id. A copy of a
	 * page has the ids of the first one.
	 *
	 * @param array    $site
	 * @param array    $old
	 * @param string[] $link  From read().
	 * @param array    $page  Where one was found.
	 * @param string   $value The link. One without a name was already gone when it was stored.
	 * @return bool
	 */
	private static function is_gone( $site, $old, $link, $page, $value ) {
		if ( '' === $link[1] || empty( $old['pages'] ) || in_array( $link[1], array( (string) $page['id'], $page['slug'] ), true ) || ! in_array( $link[1], array_merge( array_map( 'strval', array_column( $site['pages'], 'id' ) ), array_column( $site['pages'], 'slug' ) ), true ) ) {
			return false;
		}

		$was = self::find( $old, $link[0], $link[1] );
		$was = $was ? $old['pages'][ $was[0] ] : array( 'id' => '', 'slug' => '' );

		return in_array( $link[1], array( (string) $was['id'], $was['slug'] ), true ) || ( '' === $link[2] && false !== strpos( (string) wp_json_encode( $old ), '"' . $value . '"' ) );
	}

	/**
	 * A section on a page it did not stand on before.
	 *
	 * @param array  $site
	 * @param array  $old
	 * @param string $id
	 * @return int[]|null As from find().
	 */
	private static function moved( $site, $old, $id ) {
		$before = array();

		foreach ( $old['pages'] as $page ) {
			$before[ (string) $page['id'] ] = in_array( $id, array_map( 'strval', array_column( $page['sections'], 'id' ) ), true );
		}
		foreach ( $site['pages'] as $p => $page ) {
			$n = array_search( $id, array_map( 'strval', array_column( $page['sections'], 'id' ) ), true );

			if ( false !== $n && empty( $before[ (string) $page['id'] ] ) ) {
				return array( $p, $n );
			}
		}

		return null;
	}

	/**
	 * @param array    $data
	 * @param callable $work Gets a value by reference, and the page.
	 * @param string   $here
	 * @return bool Whether there was a link.
	 */
	private static function each( &$data, $work, $here ) {
		$has = false;

		array_walk_recursive(
			$data,
			static function ( &$value ) use ( $work, $here, &$has ) {
				if ( is_string( $value ) && 0 === strpos( $value, 'section:' ) ) {
					$has = true;
					$work( $value, $here );
				}
			}
		);

		return $has;
	}

	/**
	 * The name of a section in addresses. One that has none gets it from its title, and keeps it when the title changes.
	 *
	 * @param array $site
	 * @param int   $p    Place of the page.
	 * @param int   $n    Place of the section.
	 * @param array $old
	 * @return string
	 */
	private static function name( &$site, $p, $n, $old ) {
		$item = $site['pages'][ $p ]['sections'][ $n ];

		if ( ! empty( $item['design']['anchor'] ) ) {
			return $item['design']['anchor'];
		}

		$taken = array_fill_keys( self::TAKEN, true );
		foreach ( $site['pages'][ $p ]['sections'] as $other ) {
			$taken[ isset( $other['design']['anchor'] ) ? $other['design']['anchor'] : '' ] = true;
		}

		// The studio learns about the name only when it opens the website again, so what is stored has to remember it.
		$was  = empty( $old['pages'] ) ? null : self::find( $old, (string) $item['id'], (string) $site['pages'][ $p ]['id'] );
		$was  = $was ? $old['pages'][ $was[0] ]['sections'][ $was[1] ]['design'] : array();
		$name = isset( $was['anchor'] ) ? $was['anchor'] : '';

		if ( '' === $name || isset( $taken[ $name ] ) ) {
			$name = self::short( Section::anchor( preg_replace( '/\{[a-z_]+\}/', '', self::title( $item ) ) ) );

			if ( strlen( $name ) < 2 ) {
				// Words in letters an address cannot show: Arabic, Nepali, Chinese.
				$section = Library::get( $item['section'] );
				$name    = $section && ! empty( $section['category'] ) ? Section::anchor( $section['category'] ) : 'section';
			}
			for ( $i = 2, $base = $name; isset( $taken[ $name ] ); $i++ ) {
				$name = $base . '-' . $i;
			}
		}

		$site['pages'][ $p ]['sections'][ $n ]['design']['anchor'] = $name;

		return $name;
	}

	/**
	 * A long title makes an ugly address. It ends with a whole word.
	 *
	 * @param string $name
	 * @return string
	 */
	private static function short( $name ) {
		return strlen( $name ) > 40 && strrpos( substr( $name, 0, 41 ), '-' ) ? substr( $name, 0, strrpos( substr( $name, 0, 41 ), '-' ) ) : substr( $name, 0, 40 );
	}

	/**
	 * The title of a section, or the first one in its boxes.
	 *
	 * @param array $item
	 * @return string
	 */
	public static function title( $item ) {
		$title = isset( $item['data']['title'] ) && is_string( $item['data']['title'] ) ? Library::plain( $item['data']['title'] ) : '';

		foreach ( '' === $title && isset( $item['data']['boxes'] ) && is_array( $item['data']['boxes'] ) ? $item['data']['boxes'] : array() as $box ) {
			foreach ( isset( $box['pieces'] ) && is_array( $box['pieces'] ) ? $box['pieces'] : array() as $piece ) {
				if ( '' === $title && isset( $piece['kind'], $piece['text'] ) && 'title' === $piece['kind'] && is_string( $piece['text'] ) ) {
					$title = Library::plain( $piece['text'] );
				}
			}
		}

		return $title;
	}

	/**
	 * Whether the header of a website leads to such a place, so that its menu has to close.
	 *
	 * @param array $site Document, or what the launch has kept of it.
	 * @return bool
	 */
	public static function in_header( $site ) {
		return false !== strpos( (string) wp_json_encode( array_intersect_key( $site, array( 'header' => 1, 'parts' => 1, 'menu' => 1 ) ) ), '"section:' );
	}

	/**
	 * Print the script once, at the end of the page.
	 */
	public static function close_menu() {
		if ( ! has_action( 'wp_footer', array( __CLASS__, 'script' ) ) ) {
			add_action( 'wp_footer', array( __CLASS__, 'script' ), 30 );
		}
	}

	public static function script() {
		wp_print_inline_script_tag( self::SCRIPT );
	}

	/**
	 * Links that name a place there is not. For whoever checks a website before the launch.
	 *
	 * @param array $site
	 * @return array[] what (gone or unknown), link, page (id, empty for what stands on every page), section (id).
	 */
	public static function lost( $site ) {
		$list  = array();
		$ids   = array();
		$drawn = static function ( $p ) use ( $site, &$ids ) {
			if ( ! array_key_exists( $p, $ids ) ) {
				// Null for a page with something of others on it: nobody knows which names that brings.
				$html      = Composer::content( $site, $site['pages'][ $p ], array() );
				$ids[ $p ] = preg_match( '/<!-- wp:(?:block|shortcode|html|pattern)\b/', $html ) ? null : ( preg_match_all( '/\s(?:id|name)="([^"]+)"/', $html, $m ) ? array_flip( $m[1] ) : array() );
			}

			return $ids[ $p ];
		};
		$look  = static function ( $item, $p ) use ( $site, $drawn, &$list ) {
			$here = null === $p ? '' : (string) $site['pages'][ $p ]['id'];
			$add  = static function ( $what, $link ) use ( &$list, $here, $item ) {
				$list[] = array( 'what' => $what, 'link' => $link, 'page' => $here, 'section' => isset( $item['id'] ) ? (string) $item['id'] : '' );
			};

			array_walk_recursive(
				$item,
				static function ( $value, $field ) use ( $site, $drawn, $p, $here, $add ) {
					$link = self::read( $value );

					if ( $link ) {
						$at = self::find( $site, $link[0], $link[1], $here );

						// One without a name was not found when it was stored; another page may have a section with the same id.
						if ( ! $at || ( '' === $link[2] && ! in_array( $link[1], array( '', (string) $site['pages'][ $at[0] ]['id'], $site['pages'][ $at[0] ]['slug'] ), true ) ) ) {
							$add( 'gone', $value );
						}
						return;
					}
					if ( ! is_string( $value ) || false === strpos( $value, '#' ) || ! preg_match_all( preg_match( '/(?:^|_)url$|^(?:go)?to$/', (string) $field ) ? '/^#([^\s#]+)$/' : '/\shref=["\']#([^"\']+)["\']/', $value, $m, PREG_SET_ORDER ) ) {
						return;
					}

					foreach ( $m as $row ) {
						$name = rawurldecode( html_entity_decode( $row[1], ENT_QUOTES, 'UTF-8' ) );

						// Browsers know "top", and parts of the plugin are not in the content.
						if ( 'top' === strtolower( $name ) || 0 === strpos( $name, 'mantrio-' ) ) {
							continue;
						}

						$is_there = false;
						foreach ( null === $p ? array_keys( $site['pages'] ) : array( $p ) as $one ) {
							$is_there = $is_there || null === $drawn( $one ) || isset( $drawn( $one )[ $name ] );
						}
						$is_there || $add( 'unknown', '#' . $name );
					}
				}
			);
		};

		foreach ( $site['pages'] as $p => $page ) {
			foreach ( $page['sections'] as $item ) {
				$look( array( 'id' => $item['id'], 'data' => $item['data'] ), $p );
			}
		}
		foreach ( 'own' === $site['frame'] ? array_merge( array( $site['header'], $site['footer'] ), isset( $site['parts'] ) ? $site['parts'] : array() ) : array() as $item ) {
			$look( array( 'id' => isset( $item['id'] ) ? $item['id'] : '', 'data' => $item['data'] ), null );
		}
		foreach ( array( 'announce', 'menu', Bar::PART ) as $name ) {
			if ( ! empty( $site[ $name ] ) ) {
				$look( array( 'id' => $name, 'data' => 'announce' === $name ? $site[ $name ]['data'] : $site[ $name ] ), null );
			}
		}

		return $list;
	}
}
