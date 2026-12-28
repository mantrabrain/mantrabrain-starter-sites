<?php
/**
 * The same tools as Abilities of WordPress 6.9 and later, for everything that uses those: the MCP Adapter, and assistants
 * of other plugins. They are there only while the owner has switched the connection on.
 *
 * @package Mantrio
 */

namespace Mantrio\Agent;

defined( 'ABSPATH' ) || exit;

/**
 * Abilities class.
 */
final class Abilities {

	const GROUP = 'mantrio-studio';

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'group' ) );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * The group they stand in.
	 */
	public static function group() {
		wp_register_ability_category( self::GROUP, array( 'label' => 'Mantrio', 'description' => __( 'Build and change websites in the studio. Nothing goes live.', 'mantrabrain-starter-sites' ) ) );
	}

	/**
	 * One ability for each tool.
	 */
	public static function register() {
		foreach ( Tools::all() as $name => $tool ) {
			// Only for the window inside of a chat, see App.
			if ( ! empty( $tool['ui'] ) ) {
				continue;
			}

			$schema = array( 'type' => 'object' );

			if ( ! empty( $tool['takes'] ) ) {
				$schema['properties'] = $tool['takes'];
			}
			if ( ! empty( $tool['needs'] ) ) {
				$schema['required'] = $tool['needs'];
			} else {
				$schema['default'] = array();
			}

			wp_register_ability(
				'mantrio/' . str_replace( '_', '-', $name ),
				array(
					'label'               => $tool['title'],
					'description'         => $tool['about'],
					'category'            => self::GROUP,
					'input_schema'        => $schema,
					'output_schema'       => array( 'type' => 'object' ),
					'execute_callback'    => static function ( $input = array() ) use ( $name ) {
						$done = Tools::run( $name, is_array( $input ) ? $input : array() );

						// The names and numbers are enough here, there is no place for pictures.
						return is_array( $done ) ? array_diff_key( $done, array( '_pictures' => 1, '_data' => 1 ) ) : $done;
					},
					'permission_callback' => array( Keys::class, 'may' ),
					'meta'                => array(
						'annotations'  => array( 'readonly' => ! empty( $tool['reads'] ), 'destructive' => ! empty( $tool['removes'] ), 'idempotent' => ! empty( $tool['reads'] ) ),
						'show_in_rest' => false,
						'mcp'          => array( 'public' => true, 'type' => 'tool' ),
					),
				)
			);
		}
	}
}
