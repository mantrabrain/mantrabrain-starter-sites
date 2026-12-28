<?php
/**
 * Says in a few short texts what a change has done to a website, for the owner to read: what stood there, what stands there now.
 *
 * @package Mantrio
 */

namespace Mantrio\Agent;

use Mantrio\Builder\Bar;
use Mantrio\Design\Styles;
use Mantrio\Patterns\Fields;
use Mantrio\Patterns\Library;

defined( 'ABSPATH' ) || exit;

/**
 * Diff class.
 */
final class Diff {

	const ROWS = 8;
	const LONG = 200;

	/**
	 * @param array $old
	 * @param array $new
	 * @return array rows: label, before, after. more: how many did not find room.
	 */
	public static function make( $old, $new ) {
		$rows = array();
		$add  = static function ( $label, $before, $after ) use ( &$rows ) {
			$before = trim( (string) $before );
			$after  = trim( (string) $after );

			if ( $before === $after ) {
				return;
			}

			list( $before, $after ) = self::cut( $before, $after );

			$row = array( 'label' => $label, 'before' => $before, 'after' => $after );

			// A section that stands on several pages changes on all of them. Once is enough.
			if ( ! in_array( $row, $rows, true ) ) {
				$rows[] = $row;
			}
		};

		$names = Fields::kinds() + Fields::labels();
		$add( __( 'Title', 'mantrabrain-starter-sites' ), $old['title'], $new['title'] );
		$add( __( 'Language', 'mantrabrain-starter-sites' ), \Mantrio\Builder\Language::label( $old ), \Mantrio\Builder\Language::label( $new ) );
		foreach ( array_diff_key( $new['facts'], array( 'opening' => 1 ) ) as $name => $value ) {
			$label = 'name' === $name ? __( 'Name', 'mantrabrain-starter-sites' ) : ( 'tagline' === $name ? __( 'In a few words', 'mantrabrain-starter-sites' ) : ( isset( $names[ $name ] ) ? $names[ $name ] : $name ) );
			$add( $label, isset( $old['facts'][ $name ] ) ? $old['facts'][ $name ] : '', $value );
		}

		$hours = static function ( $site ) {
			return \Mantrio\Builder\Hours::lines( isset( $site['facts']['opening'] ) ? $site['facts']['opening'] : null );
		};
		$add( __( 'Opening hours', 'mantrabrain-starter-sites' ), $hours( $old ), $hours( $new ) );
		$add( __( 'Contact bar on phones', 'mantrabrain-starter-sites' ), Bar::lines( isset( $old['bar'] ) ? $old['bar'] : null ), Bar::lines( isset( $new['bar'] ) ? $new['bar'] : null ) );

		self::styles( $old['styles'], $new['styles'], $add );
		self::section( $old['header'], $new['header'], $add );
		self::section( $old['footer'], $new['footer'], $add );
		self::section( isset( $old['announce'] ) ? $old['announce'] : null, isset( $new['announce'] ) ? $new['announce'] : null, $add );
		$add( __( 'Menu', 'mantrabrain-starter-sites' ), self::menu( $old ), self::menu( $new ) );

		$was = array_column( $old['pages'], null, 'id' );
		$is  = array_column( $new['pages'], null, 'id' );

		foreach ( $was + $is as $id => $page ) {
			$before = isset( $was[ $id ] ) ? $was[ $id ] : null;
			$after  = isset( $is[ $id ] ) ? $is[ $id ] : null;

			if ( ! $before || ! $after ) {
				$add( __( 'Page', 'mantrabrain-starter-sites' ), $before ? self::page( $before ) : '', $after ? self::page( $after ) : '' );
				continue;
			}

			$add( __( 'Title of the page', 'mantrabrain-starter-sites' ), $before['title'], $after['title'] );
			$add( __( 'Address', 'mantrabrain-starter-sites' ), '/' . $before['slug'] . '/', '/' . $after['slug'] . '/' );
			$add( __( 'Language', 'mantrabrain-starter-sites' ), \Mantrio\Builder\Language::label( $before ), \Mantrio\Builder\Language::label( $after ) );
			$add( __( 'Home page', 'mantrabrain-starter-sites' ), $before['home'] ? $before['title'] : '', $after['home'] ? $after['title'] : '' );
			$add( __( 'Title in search engines', 'mantrabrain-starter-sites' ), $before['seo']['title'], $after['seo']['title'] );
			$add( __( 'Description in search engines', 'mantrabrain-starter-sites' ), $before['seo']['description'], $after['seo']['description'] );

			$one = array_column( $before['sections'], null, 'id' );
			$two = array_column( $after['sections'], null, 'id' );

			foreach ( $one + $two as $key => $item ) {
				self::section( isset( $one[ $key ] ) ? $one[ $key ] : null, isset( $two[ $key ] ) ? $two[ $key ] : null, $add );
			}

			// Only when something has moved. What is new or gone has said so already.
			$stay = array_intersect_key( $one, $two );
			if ( array_keys( $stay ) !== array_keys( array_intersect_key( $two, $one ) ) ) {
				$add( __( 'Order', 'mantrabrain-starter-sites' ), self::order( $one ), self::order( $two ) );
			}
		}

		return array( 'rows' => array_slice( $rows, 0, self::ROWS ), 'more' => max( 0, count( $rows ) - self::ROWS ) );
	}

	/**
	 * Long texts begin shortly before the place where they differ.
	 *
	 * @param string $before
	 * @param string $after
	 * @return string[]
	 */
	private static function cut( $before, $after ) {
		$from = 0;

		if ( max( mb_strlen( $before ), mb_strlen( $after ) ) > self::LONG && '' !== $before && '' !== $after ) {
			$same = strspn( $before ^ $after, "\0" );
			$from = max( 0, mb_strlen( mb_strcut( $before, 0, $same, 'UTF-8' ) ) - 40 );
		}

		return array_map(
			static function ( $text ) use ( $from ) {
				$part = mb_substr( $text, $from, self::LONG );

				return ( $from && '' !== $part ? '…' : '' ) . $part . ( mb_strlen( $text ) > $from + self::LONG ? '…' : '' );
			},
			array( $before, $after )
		);
	}

	/**
	 * @param array[] $items
	 * @return string
	 */
	private static function order( $items ) {
		return implode( ', ', array_map( array( Content::class, 'name' ), $items ) );
	}

	/**
	 * @param array $page
	 * @return string
	 */
	private static function page( $page ) {
		return $page['title'] . ( $page['sections'] ? ': ' . self::order( $page['sections'] ) : '' );
	}

	/**
	 * @param array $site
	 * @return string
	 */
	private static function menu( $site ) {
		$site  = \Mantrio\Builder\Menu::arranged( $site );
		$pages = array_column( $site['pages'], 'title', 'id' );
		$lists = \Mantrio\Builder\Menu::names();
		$names = array();

		foreach ( \Mantrio\Builder\Menu::rows( $site['menu'], array_map( 'strval', array_column( wp_list_filter( $site['pages'], array( 'menu' => true ) ), 'id' ) ) ) as $row ) {
			if ( 'fill' === $row['kind'] ) {
				$names[] = isset( $lists[ $row['from'] ] ) ? $lists[ $row['from'] ] : $row['from'];
			} else {
				$names[] = '' !== $row['label'] || 'page' !== $row['kind'] ? $row['label'] : $pages[ $row['page'] ];
			}
		}

		return implode( ', ', array_filter( $names, 'strlen' ) );
	}

	/**
	 * @param array    $old
	 * @param array    $new
	 * @param callable $add
	 */
	private static function styles( $old, $new, $add ) {
		$fonts = Styles::fonts();
		$font  = static function ( $id ) use ( $fonts ) {
			return isset( $fonts[ $id ] ) ? $fonts[ $id ][0] : (string) $id;
		};
		$other = array_keys( array_diff_assoc( $new['colors'], $old['colors'] ) );

		$add( __( 'Colours', 'mantrabrain-starter-sites' ), implode( ', ', array_intersect_key( $old['colors'], array_flip( $other ) ) ), implode( ', ', array_intersect_key( $new['colors'], array_flip( $other ) ) ) );
		$add( __( 'Font of titles', 'mantrabrain-starter-sites' ), $font( $old['font_heading'] ), $font( $new['font_heading'] ) );
		$add( __( 'Font of texts', 'mantrabrain-starter-sites' ), $font( $old['font_body'] ), $font( $new['font_body'] ) );
		$add( __( 'Corners', 'mantrabrain-starter-sites' ), $old['radius'] . ' px', $new['radius'] . ' px' );

		$names = array(
			'photos' => array( __( 'Photos', 'mantrabrain-starter-sites' ), array( 'natural' => __( 'As they are', 'mantrabrain-starter-sites' ), 'warm' => __( 'Warm', 'mantrabrain-starter-sites' ), 'cool' => __( 'Cool', 'mantrabrain-starter-sites' ), 'mono' => __( 'Black and white', 'mantrabrain-starter-sites' ) ) ),
			'rhythm' => array( __( 'Room between sections', 'mantrabrain-starter-sites' ), array( 'even' => __( 'The same everywhere', 'mantrabrain-starter-sites' ), 'steps' => __( 'Follows the kind of section', 'mantrabrain-starter-sites' ) ) ),
		);

		foreach ( $names as $name => $row ) {
			$was = isset( $old[ $name ] ) ? $old[ $name ] : Styles::EXTRAS[ $name ][0];
			$now = isset( $new[ $name ] ) ? $new[ $name ] : Styles::EXTRAS[ $name ][0];

			if ( isset( $row[1][ $was ], $row[1][ $now ] ) ) {
				$add( $row[0], $row[1][ $was ], $row[1][ $now ] );
			}
		}
	}

	/**
	 * @param array|null $old
	 * @param array|null $new
	 * @param callable   $add
	 */
	private static function section( $old, $new, $add ) {
		if ( $old === $new ) {
			return;
		}
		if ( ! $old || ! $new ) {
			$add( __( 'Section', 'mantrabrain-starter-sites' ), $old ? self::words( $old ) : '', $new ? self::words( $new ) : '' );

			return;
		}

		$from   = Library::get( $old['section'] );
		$to     = Library::get( $new['section'] );
		$labels = Fields::labels();
		$tones  = array( 'light' => __( 'Light', 'mantrabrain-starter-sites' ), 'soft' => __( 'Soft', 'mantrabrain-starter-sites' ), 'dark' => __( 'Dark', 'mantrabrain-starter-sites' ), 'brand' => __( 'Main colour', 'mantrabrain-starter-sites' ) );

		if ( ! $from || ! $to ) {
			return;
		}
		if ( $from !== $to ) {
			$add( __( 'Layout', 'mantrabrain-starter-sites' ), $from['title'], $to['title'] );
		}

		foreach ( $to['fields'] + $from['fields'] as $name => $field ) {
			$before = isset( $from['fields'][ $name ], $old['data'][ $name ] ) ? self::say( $old['data'][ $name ], $from['fields'][ $name ] ) : array();
			$after  = isset( $to['fields'][ $name ], $new['data'][ $name ] ) ? self::say( $new['data'][ $name ], $to['fields'][ $name ] ) : array();

			// Of a list only the entries between the first and the last one that differ.
			while ( $before && $after && end( $before ) === end( $after ) ) {
				array_pop( $before );
				array_pop( $after );
			}
			while ( $before && $after && reset( $before ) === reset( $after ) ) {
				array_shift( $before );
				array_shift( $after );
			}

			$add( isset( $labels[ $name ] ) ? $labels[ $name ] : ( isset( $field['label'] ) ? $field['label'] : ( isset( $field['name'] ) ? $field['name'] : __( 'Setting', 'mantrabrain-starter-sites' ) ) ), implode( "\n", $before ), implode( "\n", $after ) );
		}

		$add( __( 'Design', 'mantrabrain-starter-sites' ), self::shape( $old ), self::shape( $new ) );

		foreach ( array( 'tone' => __( 'Background', 'mantrabrain-starter-sites' ), 'space' => __( 'Space', 'mantrabrain-starter-sites' ) ) as $name => $label ) {
			$words = 'tone' === $name ? $tones : $labels;
			$is    = array();
			foreach ( array( $old, $new ) as $item ) {
				$value = isset( $item['design'][ $name ] ) ? $item['design'][ $name ] : '';
				$is[]  = isset( $words[ $value ] ) ? $words[ $value ] : $value;
			}
			$add( $label, $is[0], $is[1] );
		}
	}

	/**
	 * Fine tuning in words, as an app hears it.
	 *
	 * @param array $item
	 * @return string
	 */
	private static function shape( $item ) {
		$words = array(
			'title_size'       => __( 'Size of titles', 'mantrabrain-starter-sites' ),
			'columns'          => __( 'Boxes next to each other', 'mantrabrain-starter-sites' ),
			'first_side'       => __( 'Share of the first side', 'mantrabrain-starter-sites' ),
			'other_side'       => __( 'Sides changed', 'mantrabrain-starter-sites' ),
			'edge_top'         => __( 'Upper edge', 'mantrabrain-starter-sites' ),
			'edge_bottom'      => __( 'Lower edge', 'mantrabrain-starter-sites' ),
			'movement'         => __( 'Movement', 'mantrabrain-starter-sites' ),
			'cards_on_pointer' => __( 'When the pointer is on it', 'mantrabrain-starter-sites' ),
			'height'           => __( 'Height', 'mantrabrain-starter-sites' ),
			'align'            => __( 'Texts stand', 'mantrabrain-starter-sites' ),
			'width'            => __( 'Width', 'mantrabrain-starter-sites' ),
			'photo_behind'     => __( 'Photo behind it', 'mantrabrain-starter-sites' ),
			'photo_darkness'   => __( 'Darkness of the photo', 'mantrabrain-starter-sites' ),
			'phone'            => __( 'On phones', 'mantrabrain-starter-sites' ),
			'tablet'           => __( 'On tablets', 'mantrabrain-starter-sites' ),
			'hide_on'          => __( 'Hidden on', 'mantrabrain-starter-sites' ),
			'other_order'      => __( 'Other order', 'mantrabrain-starter-sites' ),
		);
		$tell  = static function ( $shape ) use ( $words, &$tell ) {
			$out = array();
			foreach ( $shape as $name => $value ) {
				$text  = is_array( $value ) ? ( 'hide_on' === $name ? implode( ', ', $value ) : '(' . $tell( $value ) . ')' ) : ( true === $value ? __( 'Yes', 'mantrabrain-starter-sites' ) : (string) $value );
				$out[] = ( isset( $words[ $name ] ) ? $words[ $name ] : $name ) . ': ' . $text;
			}

			return implode( ', ', $out );
		};

		return $tell( Shape::show( $item['design'] ) );
	}

	/**
	 * A value in words.
	 *
	 * @param mixed $value
	 * @param array $field
	 * @return string[] One for each entry of a list, otherwise one.
	 */
	private static function say( $value, $field ) {
		// An add-on can bring the words for the values of its fields.
		if ( is_string( $value ) && isset( $field['says'][ $value ] ) ) {
			return array( $field['says'][ $value ] );
		}

		switch ( $field['type'] ) {
			case 'items':
				$list = array();
				foreach ( is_array( $value ) ? $value : array() as $entry ) {
					$words = array();
					foreach ( $field['fields'] as $name => $one ) {
						if ( isset( $entry[ $name ] ) && ( ! isset( $one['for'], $entry['kind'] ) || in_array( $entry['kind'], $one['for'], true ) ) && in_array( $one['type'], array( 'text', 'long', 'items', 'url', 'photo', 'spot' ), true ) ) {
							$words = array_merge( $words, self::say( $entry[ $name ], $one ) );
						}
					}
					$list[] = implode( ' · ', array_filter( $words, 'strlen' ) );
				}

				return $list;

			case 'photo':
				/* translators: %s: name of a photo */
				return $value ? array( sprintf( __( 'Photo: %s', 'mantrabrain-starter-sites' ), is_numeric( $value ) ? ( get_the_title( (int) $value ) ? get_the_title( (int) $value ) : $value ) : $value ) ) : array();

			case 'spot':
				$at = explode( ' ', (string) $value );

				/* translators: 1 and 2: numbers, percent from the left and from the top of a photo */
				return isset( $at[1] ) ? array( sprintf( __( '%1$d%% from the left, %2$d%% from the top', 'mantrabrain-starter-sites' ), $at[0], $at[1] ) ) : array();

			case 'toggle':
				return array( $value ? __( 'Yes', 'mantrabrain-starter-sites' ) : __( 'No', 'mantrabrain-starter-sites' ) );

			case 'choice':
				$labels = Fields::labels();

				return array( isset( $labels[ $value ] ) ? $labels[ $value ] : (string) $value );
		}

		return is_scalar( $value ) ? array( Library::plain( (string) $value ) ) : array();
	}

	/**
	 * All words of a section.
	 *
	 * @param array $item
	 * @return string
	 */
	private static function words( $item ) {
		$section = Library::get( $item['section'] );
		$words   = array();

		foreach ( $section ? $section['fields'] : array() as $name => $field ) {
			if ( isset( $item['data'][ $name ] ) && in_array( $field['type'], array( 'text', 'long', 'items' ), true ) ) {
				$words = array_merge( $words, self::say( $item['data'][ $name ], $field ) );
			}
		}

		$text = implode( "\n", array_filter( $words, 'strlen' ) );

		return '' !== $text ? $text : ( $section ? $section['title'] : $item['section'] );
	}
}
