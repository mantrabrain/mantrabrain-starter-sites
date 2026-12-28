<?php
/**
 * Sections people keep to use them again, on every website of the studio.
 *
 * @package Mantrio
 */

namespace Mantrio\Builder;

use Mantrio\Core\Settings;
use Mantrio\Core\Text;
use Mantrio\Patterns\Library;

defined( 'ABSPATH' ) || exit;

/**
 * Saved class.
 */
final class Saved {

	const OPTION = 'mantrio_saved';
	const MOST   = 100;

	/**
	 * @return array[] Newest first: id, name, time, section, data, design.
	 */
	public static function all() {
		$list = get_option( self::OPTION );

		return is_array( $list ) ? $list : array();
	}

	/**
	 * Add sections, from the studio or from a file. Everything is checked as in a website.
	 *
	 * @param array[] $rows
	 * @return array added, unknown.
	 */
	public static function add( $rows ) {
		return Settings::alone(
			array( self::OPTION ),
			static function () use ( $rows ) {
				$list    = self::all();
				$new     = array();
				$unknown = 0;

				foreach ( array_slice( array_values( $rows ), 0, self::MOST ) as $row ) {
					$slug    = is_array( $row ) && isset( $row['section'] ) && is_string( $row['section'] ) ? sanitize_key( $row['section'] ) : '';
					$section = $slug ? Library::get( $slug ) : null;

					if ( ! $section || isset( $section['frame'] ) || ! empty( $section['site_editor'] ) ) {
						$unknown++;
						continue;
					}

					$name  = isset( $row['name'] ) && is_string( $row['name'] ) ? mb_substr( Text::line( $row['name'] ), 0, 80 ) : '';
					$new[] = array(
						'id'      => strtolower( wp_generate_password( 8, false ) ),
						'name'    => '' !== $name ? $name : $section['title'],
						'time'    => time(),
						'section' => $slug,
						'data'    => Library::clean_data( isset( $row['data'] ) ? $row['data'] : array(), $section['fields'] ),
						'design'  => Library::clean_design( isset( $row['design'] ) ? $row['design'] : array(), $section ),
						'sample'  => ! empty( $row['sample'] ),
					);
				}

				$new = array_slice( \Mantrio\Forms\Reviews::clean( $new ), 0, max( 0, self::MOST - count( $list ) ) );

				if ( $new ) {
					update_option( self::OPTION, array_merge( $new, $list ), false );
				}

				return array( 'added' => count( $new ), 'unknown' => $unknown );
			}
		);
	}

	/**
	 * @param string $id
	 * @param string $name
	 */
	public static function rename( $id, $name ) {
		return Settings::alone(
			array( self::OPTION ),
			static function () use ( $id, $name ) {
				$list = self::all();
				$name = mb_substr( Text::line( $name ), 0, 80 );

				foreach ( $list as $i => $row ) {
					if ( $row['id'] === $id && '' !== $name ) {
						$list[ $i ]['name'] = $name;
					}
				}

				update_option( self::OPTION, $list, false );
			}
		);
	}

	/**
	 * @param string $id
	 */
	public static function remove( $id ) {
		return Settings::alone(
			array( self::OPTION ),
			static function () use ( $id ) {
				update_option(
					self::OPTION,
					array_values(
						array_filter(
							self::all(),
							static function ( $row ) use ( $id ) {
								return $row['id'] !== $id;
							}
						)
					),
					false
				);
			}
		);
	}
}
