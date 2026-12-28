<?php
/**
 * Goes through a website and shows everything in it that has a meaning only on the site it was made on: numbers of photos,
 * products and categories, names of lists, forms of other plugins.
 *
 * It follows the fields of the sections, so a new field of a known type comes along by itself.
 *
 * @package Mantrio
 */

namespace Mantrio\Carry;

use Mantrio\Patterns\Library;

defined( 'ABSPATH' ) || exit;

/**
 * Walk class.
 */
final class Walk {

	const TYPES = array( 'product', 'category', 'pick', 'term', 'entrytype', 'entrygroup', 'pattern', 'list', 'listcat', 'shortcode' );

	/**
	 * @param array    $site Document. It may come from a file, so nothing in it is taken for granted.
	 * @param callable $work Gets a value, its type (one of TYPES, photo or pro) and the title of the page. Returns the new value.
	 * @return array
	 */
	public static function through( $site, $work ) {
		foreach ( self::rows( $site, 'pages' ) as $i => $page ) {
			$title = isset( $page['title'] ) && is_string( $page['title'] ) ? $page['title'] : '';

			if ( isset( $page['seo']['image'] ) && is_array( $page['seo'] ) ) {
				$page['seo']['image'] = $work( $page['seo']['image'], 'photo', $title );
			}
			foreach ( self::rows( $page, 'sections' ) as $n => $item ) {
				$page['sections'][ $n ] = self::section( $item, $work, $title );
			}

			$site['pages'][ $i ] = $page;
		}

		foreach ( array( 'header', 'footer', 'announce' ) as $name ) {
			if ( isset( $site[ $name ] ) && is_array( $site[ $name ] ) ) {
				$site[ $name ] = self::section( $site[ $name ], $work, '' );
			}
		}
		foreach ( self::rows( $site, 'parts' ) as $i => $part ) {
			$site['parts'][ $i ] = self::section( $part, $work, '' );
		}
		foreach ( self::rows( $site, 'menu' ) as $i => $row ) {
			if ( isset( $row['photo'] ) ) {
				$site['menu'][ $i ]['photo'] = $work( $row['photo'], 'photo', '' );
			}
		}

		return $site;
	}

	/**
	 * Sections of a website with the title of their page.
	 *
	 * @param array $site
	 * @return array[] section, page.
	 */
	public static function sections( $site ) {
		$list = array();
		$add  = static function ( $item, $page ) use ( &$list ) {
			if ( isset( $item['section'] ) && is_string( $item['section'] ) ) {
				$list[] = array( 'section' => sanitize_key( $item['section'] ), 'page' => $page );
			}
		};

		foreach ( self::rows( $site, 'pages' ) as $page ) {
			foreach ( self::rows( $page, 'sections' ) as $item ) {
				$add( $item, isset( $page['title'] ) && is_string( $page['title'] ) ? $page['title'] : '' );
			}
		}
		foreach ( array( 'header', 'footer', 'announce' ) as $name ) {
			$add( isset( $site[ $name ] ) && is_array( $site[ $name ] ) ? $site[ $name ] : array(), '' );
		}
		foreach ( self::rows( $site, 'parts' ) as $part ) {
			$add( $part, '' );
		}

		return $list;
	}

	/**
	 * @param array  $from
	 * @param string $name
	 * @return array[]
	 */
	private static function rows( $from, $name ) {
		return isset( $from[ $name ] ) && is_array( $from[ $name ] ) ? array_filter( $from[ $name ], 'is_array' ) : array();
	}

	/**
	 * @param array    $item
	 * @param callable $work
	 * @param string   $page
	 * @return array
	 */
	private static function section( $item, $work, $page ) {
		$section = isset( $item['section'] ) && is_string( $item['section'] ) ? Library::get( sanitize_key( $item['section'] ) ) : null;

		if ( isset( $item['data'] ) && is_array( $item['data'] ) ) {
			$item['data'] = $section ? self::data( $item['data'], $section['fields'], $work, $page ) : self::loose( $item['data'], $work, $page );
		}
		if ( isset( $item['design']['bg']['photo'] ) && is_array( $item['design']['bg'] ) ) {
			$item['design']['bg']['photo'] = $work( $item['design']['bg']['photo'], 'photo', $page );
		}

		return $item;
	}

	/**
	 * @param array    $data
	 * @param array    $fields
	 * @param callable $work
	 * @param string   $page
	 * @return array
	 */
	private static function data( $data, $fields, $work, $page ) {
		foreach ( $fields as $name => $field ) {
			if ( ! isset( $data[ $name ] ) ) {
				continue;
			}

			if ( 'items' === $field['type'] ) {
				foreach ( self::rows( $data, $name ) as $i => $row ) {
					$data[ $name ][ $i ] = self::data( $row, $field['fields'], $work, $page );
				}
			} elseif ( 'look' === $field['type'] ) {
				if ( is_array( $data[ $name ] ) && isset( $data[ $name ]['photo'] ) ) {
					$data[ $name ]['photo'] = $work( $data[ $name ]['photo'], 'photo', $page );
				}
			} elseif ( 'photo' === $field['type'] ) {
				$old           = is_array( $data[ $name ] ) && isset( $data[ $name ]['id'] ) ? $data[ $name ]['id'] : $data[ $name ];
				$data[ $name ] = $work( $old, 'photo', $page );
				$point         = $name . '_at';

				// The point that stays in view names its photo, see Library::clean_point().
				if ( isset( $data[ $point ] ) && is_string( $data[ $point ] ) && is_scalar( $old ) && preg_match( '/^(\d{1,3} \d{1,3}) (\S+)$/', $data[ $point ], $m ) && (string) $old === $m[2] ) {
					$data[ $point ] = $data[ $name ] ? $m[1] . ' ' . $data[ $name ] : '';
				}
			} elseif ( in_array( $field['type'], self::TYPES, true ) ) {
				$data[ $name ] = $work( $data[ $name ], $field['type'], $page );
			}
		}

		// What an add-on keeps here while it is off, see Library::clean_data().
		foreach ( $data as $name => $value ) {
			if ( is_string( $name ) && ! isset( $fields[ $name ] ) && 0 === strpos( $name, 'pro_' ) ) {
				$data[ $name ] = $work( $value, 'pro', $page );
			}
		}

		return $data;
	}

	/**
	 * A section whose plugin is off: nobody knows its fields, but photos have the same names everywhere.
	 *
	 * @param array    $data
	 * @param callable $work
	 * @param string   $page
	 * @return array
	 */
	private static function loose( $data, $work, $page ) {
		foreach ( $data as $name => $value ) {
			if ( is_array( $value ) ) {
				$data[ $name ] = self::loose( $value, $work, $page );
			} elseif ( is_int( $value ) && preg_match( '/^(photo\d?|face|logo|still|image)$/', (string) $name ) ) {
				$data[ $name ] = $work( $value, 'photo', $page );
			}
		}

		return $data;
	}
}
