<?php
/**
 * Tabs on the page. They are details of WordPress that share a name, so that one closes when another opens.
 *
 * People copy a set, add a tab or take the first one away. So the name of each set, and which tab is open, are decided when
 * the page is drawn, and not when it is saved.
 *
 * @package Mantrio
 */

namespace Mantrio\Blocks;

defined( 'ABSPATH' ) || exit;

/**
 * Tabs class.
 */
final class Tabs {

	/**
	 * Sets drawn so far: number => how many of its tabs were drawn, and which one is open.
	 *
	 * @var array[]
	 */
	private static $sets = array();

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_filter( 'render_block_data', array( __CLASS__, 'number' ), 10, 3 );
		add_filter( 'render_block_core/details', array( __CLASS__, 'draw' ), 10, 2 );
	}

	/**
	 * @param mixed $block
	 * @return bool
	 */
	private static function is_set( $block ) {
		return is_array( $block ) && 'core/group' === $block['blockName'] && isset( $block['attrs']['className'] ) && is_string( $block['attrs']['className'] ) && preg_match( '/(?<!\S)mantrio-tabs(?!\S)/', $block['attrs']['className'] );
	}

	/**
	 * Give each set a number, and tell its tabs.
	 *
	 * @param array          $block
	 * @param array          $source
	 * @param \WP_Block|null $parent
	 * @return array
	 */
	public static function number( $block, $source = array(), $parent = null ) {
		if ( self::is_set( $block ) ) {
			$open = 0;
			$n    = 0;

			foreach ( $block['innerBlocks'] as $tab ) {
				if ( 'core/details' === $tab['blockName'] ) {
					if ( ! empty( $tab['attrs']['showContent'] ) ) {
						$open = $n;
						break;
					}
					$n++;
				}
			}

			self::$sets[]         = array( 0, $open );
			$block['attrs']['mantrioSet'] = count( self::$sets );
		} elseif ( 'core/details' === $block['blockName'] && $parent instanceof \WP_Block && isset( $parent->parsed_block['attrs']['mantrioSet'] ) ) {
			$block['attrs']['mantrioTab'] = $parent->parsed_block['attrs']['mantrioSet'];
		}

		return $block;
	}

	/**
	 * @param string $html
	 * @param array  $block
	 * @return string
	 */
	public static function draw( $html, $block ) {
		if ( empty( $block['attrs']['mantrioTab'] ) ) {
			return $html;
		}

		$set  = (int) $block['attrs']['mantrioTab'];
		$n    = self::$sets[ $set - 1 ][0]++;
		$tags = new \WP_HTML_Tag_Processor( $html );

		if ( $tags->next_tag( 'details' ) ) {
			$tags->set_attribute( 'name', 'mantrio-tabs-' . $set );
			$n === self::$sets[ $set - 1 ][1] ? $tags->set_attribute( 'open', true ) : $tags->remove_attribute( 'open' );
		}

		return $tags->get_updated_html();
	}
}
