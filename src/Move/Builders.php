<?php
/**
 * Reads what page builders have stored and says it in one language: boxes in rows and columns, and parts in them.
 *
 * It reads the data and not the finished page. So it also works when the other builder is switched off already.
 *
 * A box is array( 'dir' => 'row' or 'col', 'width' => percent or 0, 'in' => boxes and parts, 'color', 'photo', 'center' ).
 * A part is what the free layout knows, see src/Patterns/sections/free.php.
 *
 * @package Mantrio
 */

namespace Mantrio\Move;

use Mantrio\Design\Classes;

defined( 'ABSPATH' ) || exit;

/**
 * Builders class.
 */
final class Builders {

	/**
	 * Names of the other builders' icons that are called something else here.
	 */
	const ICONS = array(
		'envelope'         => 'mail',
		'home'             => 'house',
		'map-marker'       => 'map-pin',
		'map-marker-alt'   => 'map-pin',
		'location-dot'     => 'map-pin',
		'shield-alt'       => 'shield-check',
		'phone-alt'        => 'phone',
		'mobile-alt'       => 'smartphone',
		'cog'              => 'settings',
		'cogs'             => 'settings',
		'gear'             => 'settings',
		'user-friends'     => 'users',
		'shipping-fast'    => 'truck',
		'chart-bar'        => 'chart-column',
		'chart-line'       => 'trending-up',
		'check-circle'     => 'circle-check',
		'circle-check'     => 'circle-check',
		'times'            => 'x',
		'comments'         => 'messages-square',
		'comment'          => 'message-square',
		'calendar-alt'     => 'calendar',
		'trophy'           => 'trophy',
		'medal'            => 'award',
		'money-bill'       => 'banknote',
		'dollar-sign'      => 'dollar-sign',
		'tools'            => 'wrench',
		'utensils'         => 'utensils',
		'paint-brush'      => 'paintbrush',
		'laptop-code'      => 'code',
		'hands-helping'    => 'handshake',
		'question-circle'  => 'circle-help',
		'info-circle'      => 'info',
		'thumbs-o-up'      => 'thumbs-up',
		'magic'            => 'sparkles',
		'seedling'         => 'sprout',
		'smile'            => 'smile',
		'life-ring'        => 'life-buoy',
		'globe-americas'   => 'globe',
		'bullhorn'         => 'megaphone',
		'graduation-cap'   => 'graduation-cap',
		'plane-departure'  => 'plane',
		'hourglass-half'   => 'hourglass',
	);

	/**
	 * Pages of builders that keep their data beside the page. Looks only at small marks.
	 *
	 * @param string $key   Another mark to look for.
	 * @param string $value
	 * @return string[] ID of the page => name of the builder.
	 */
	public static function found( $key = '', $value = '' ) {
		global $wpdb;

		$marks = $key ? array( $key => $value ) : array( '_elementor_edit_mode' => 'Elementor', '_fl_builder_enabled' => 'Beaver Builder', '_bricks_page_content_2' => 'Bricks' );
		$found = array();
		$sql   = implode( ',', array_fill( 0, count( $marks ), '%s' ) );
		// phpcs:ignore WordPress.DB -- One question for all pages, with as many placeholders as there are marks.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT m.post_id, m.meta_key, LEFT( m.meta_value, 40 ) AS mark FROM $wpdb->postmeta m JOIN $wpdb->posts p ON p.ID = m.post_id WHERE m.meta_key IN ( $sql ) AND m.meta_value <> '' AND p.post_type = 'page' AND p.post_status IN ( 'publish', 'draft', 'private' ) LIMIT 1000", array_keys( $marks ) ) );

		foreach ( $rows as $row ) {
			if ( ( ! $key || $row->mark === $value ) && ( '_fl_builder_enabled' !== $row->meta_key || '0' !== $row->mark ) ) {
				$found[ (int) $row->post_id ] = $marks[ $row->meta_key ];
			}
		}

		return $found;
	}

	/**
	 * A number as Elementor shows it.
	 *
	 * @param string $number
	 * @param string $mark
	 * @return string
	 */
	private static function thousands( $number, $mark ) {
		return (string) preg_replace( '/\B(?=(?:\d{3})+(?!\d))/', '' === $mark ? ',' : $mark, preg_replace( '/\.0+$/', '', $number ) );
	}

	/**
	 * Builders that keep their page in its text.
	 *
	 * @param string $text
	 * @return string
	 */
	public static function in_text( $text ) {
		if ( false !== strpos( $text, '[et_pb_section' ) || false !== strpos( $text, '<!-- wp:divi/' ) ) {
			return 'Divi';
		}

		return false !== strpos( $text, '[vc_row' ) ? 'WPBakery' : '';
	}

	/**
	 * What made a page.
	 *
	 * @param \WP_Post $post
	 * @return string Name of the builder, or nothing for blocks and plain text.
	 */
	public static function of( $post ) {
		if ( 'builder' === get_post_meta( $post->ID, '_elementor_edit_mode', true ) && get_post_meta( $post->ID, '_elementor_data', true ) ) {
			return 'Elementor';
		}
		if ( get_post_meta( $post->ID, '_fl_builder_enabled', true ) && get_post_meta( $post->ID, '_fl_builder_data', true ) ) {
			return 'Beaver Builder';
		}
		if ( is_array( get_post_meta( $post->ID, '_bricks_page_content_2', true ) ) && 'WordPress' !== get_post_meta( $post->ID, '_bricks_editor_mode', true ) ) {
			return 'Bricks';
		}

		return self::in_text( $post->post_content );
	}

	/**
	 * @param \WP_Post $post
	 * @return array[] Boxes, one for each section of the page.
	 */
	public static function read( $post ) {
		switch ( self::of( $post ) ) {
			case 'Elementor':
				$data = get_post_meta( $post->ID, '_elementor_data', true );
				$data = is_string( $data ) ? json_decode( $data, true ) : $data;

				return self::elementor( is_array( $data ) ? $data : array() );

			case 'Beaver Builder':
				return self::beaver( get_post_meta( $post->ID, '_fl_builder_data', true ) );

			case 'Bricks':
				return self::bricks( get_post_meta( $post->ID, '_bricks_page_content_2', true ) );

			case 'Divi':
				if ( false !== strpos( $post->post_content, '<!-- wp:divi/' ) ) {
					return self::divi5( parse_blocks( $post->post_content ) );
				}

				return self::codes( self::tree( $post->post_content, 'et_pb_' ) );

			case 'WPBakery':
				return self::codes( self::tree( $post->post_content, 'vc_' ) );
		}

		return self::blocks( parse_blocks( $post->post_content ), true );
	}

	/**
	 * @param array  $in
	 * @param string $dir
	 * @param array  $more
	 * @return array
	 */
	private static function box( $in, $dir = 'col', $more = array() ) {
		return array( 'dir' => $dir, 'in' => array_values( array_filter( $in ) ) ) + $more + array( 'width' => 0, 'color' => '', 'photo' => 0, 'center' => false );
	}

	/**
	 * @param string $name Like "fas fa-truck".
	 * @return string
	 */
	public static function icon( $name ) {
		$name = is_array( $name ) && isset( $name['value'] ) ? $name['value'] : ( is_array( $name ) && isset( $name['icon'] ) ? $name['icon'] : $name );
		$name = is_string( $name ) ? $name : '';
		$name = preg_match( '/(?:fa|ti|dashicons|ion|eicon)-([a-z0-9-]+)\s*$/', $name, $m ) ? $m[1] : '';
		$name = isset( self::ICONS[ $name ] ) ? self::ICONS[ $name ] : $name;

		foreach ( array( $name, preg_replace( '/-(alt|o|solid|line|outline)$/', '', $name ) ) as $try ) {
			if ( '' !== $try && Classes::has_icon( $try ) ) {
				return $try;
			}
		}

		return 'star';
	}

	/**
	 * @param string $name
	 * @param string $title
	 * @param string $text
	 * @return array[] An icon with a title and a text.
	 */
	private static function reason( $name, $title, $text ) {
		return array_merge(
			$name ? array( array( 'kind' => 'icon', 'icon' => self::icon( $name ) ) ) : array(),
			'' !== trim( $title ) ? array( Html::title( $title, 3 ) ) : array(),
			Html::pieces( $text )
		);
	}

	/**
	 * @param string $link
	 * @param string $text
	 * @return array[]
	 */
	private static function button( $text, $link ) {
		$text = is_scalar( $text ) ? trim( (string) $text ) : '';

		return '' === $text ? array() : array( Html::button( $text, self::url( $link ) ) );
	}

	/**
	 * @param mixed $link
	 * @return string
	 */
	private static function url( $link ) {
		$link = is_object( $link ) ? (array) $link : $link;
		$link = is_array( $link ) ? ( isset( $link['url'] ) ? $link['url'] : ( isset( $link['value'] ) ? $link['value'] : '' ) ) : $link;

		// WPBakery: url:https%3A%2F%2Fexample.com|title:Read.
		if ( is_string( $link ) && preg_match( '/^url:([^|]*)/', $link, $m ) ) {
			$link = rawurldecode( $m[1] );
		}

		return is_string( $link ) ? $link : '';
	}

	/**
	 * @param string $kind   Type of the field in the other form.
	 * @param string $label
	 * @param bool   $need
	 * @param string $options
	 * @return array|null
	 */
	private static function question( $kind, $label, $need, $options = '' ) {
		$kinds = array(
			'text' => 'short', 'input' => 'short', 'name' => 'person', 'email' => 'mail', 'textarea' => 'longtext', 'message' => 'longtext', 'tel' => 'tel', 'phone' => 'tel', 'url' => 'short',
			'select' => 'select', 'radio' => 'radio', 'checkbox' => 'checks', 'booleancheckbox' => 'consent', 'acceptance' => 'consent', 'date' => 'date', 'time' => 'clock', 'number' => 'amount', 'upload' => 'file',
		);

		if ( ! isset( $kinds[ $kind ] ) ) {
			return null;
		}

		$kind  = 'short' === $kinds[ $kind ] && preg_match( '/^\W*(your\s+|full\s+|first\s+|last\s+)?name\W*$/i', $label ) ? 'person' : $kinds[ $kind ];
		$label = '' !== trim( $label ) ? wp_strip_all_tags( $label ) : ( 'mail' === $kind ? __( 'Your email', 'mantrabrain-starter-sites' ) : __( 'Your message', 'mantrabrain-starter-sites' ) );

		return array( 'kind' => $kind, 'label' => $label, 'options' => $options, 'need' => (bool) $need );
	}

	/**
	 * @param array  $questions
	 * @param string $button
	 * @param string $thanks
	 * @param string $mailto
	 * @param string $name
	 * @return array[]
	 */
	private static function form( $questions, $button, $thanks = '', $mailto = '', $name = '' ) {
		$questions = array_values( array_filter( $questions ) );

		if ( ! $questions ) {
			return array();
		}

		return array(
			array(
				'kind'     => 'form',
				'fields'   => $questions,
				'button'   => trim( (string) $button ) ? wp_strip_all_tags( $button ) : __( 'Send', 'mantrabrain-starter-sites' ),
				'thanks'   => trim( (string) $thanks ) ? wp_strip_all_tags( $thanks ) : __( 'Thank you. Your message has arrived.', 'mantrabrain-starter-sites' ),
				'mailto'   => is_email( trim( (string) $mailto ) ) ? trim( $mailto ) : '',
				'formname' => trim( (string) $name ) ? wp_strip_all_tags( $name ) : __( 'Contact', 'mantrabrain-starter-sites' ),
				'email'    => '{email}',
			),
		);
	}

	/**
	 * A list of posts, as a section of its own.
	 *
	 * @param string $type
	 * @param int    $count
	 * @param int    $columns
	 * @return array[]
	 */
	private static function posts( $type = 'post', $count = 3, $columns = 3 ) {
		$type = post_type_exists( (string) $type ) && 'page' !== $type ? (string) $type : 'post';

		return array(
			array(
				'section' => 'posts-cards',
				'data'    => array( 'title' => '', 'type' => $type, 'count' => max( 1, min( 24, (int) $count ) ), 'columns' => 'col' . max( 1, min( 4, (int) $columns ) ) ),
			),
		);
	}

	/*
	 * Elementor.
	 */

	/**
	 * Values of Elementor 4 are wrapped: array( '$$type' => 'string', 'value' => 'Hello' ).
	 *
	 * @param mixed $value
	 * @return mixed
	 */
	private static function plain( $value ) {
		if ( ! is_array( $value ) ) {
			return $value;
		}
		if ( isset( $value['$$type'] ) ) {
			return self::plain( isset( $value['value'] ) ? $value['value'] : '' );
		}
		// Texts with marks in them: array( 'content' => ..., 'children' => ... ).
		if ( isset( $value['content'], $value['children'] ) ) {
			return self::plain( $value['content'] );
		}

		return array_map( array( __CLASS__, 'plain' ), $value );
	}

	/**
	 * @param array $list
	 * @param int   $depth
	 * @return array[]
	 */
	private static function elementor( $list, $depth = 0 ) {
		$out = array();

		foreach ( $depth < 12 ? $list : array() as $item ) {
			if ( ! is_array( $item ) || empty( $item['elType'] ) ) {
				continue;
			}

			$s    = isset( $item['settings'] ) && is_array( $item['settings'] ) ? self::plain( $item['settings'] ) : array();
			$type = $item['elType'];
			$name = isset( $item['widgetType'] ) ? $item['widgetType'] : '';

			if ( 'widget' === $type ) {
				if ( 'global' === $name && ! empty( $item['templateID'] ) ) {
					$data = json_decode( (string) get_post_meta( (int) $item['templateID'], '_elementor_data', true ), true );
					$out  = array_merge( $out, self::elementor( is_array( $data ) ? $data : array(), $depth + 1 ) );
					continue;
				}
				$out = array_merge( $out, self::widget( $name, $s, isset( $item['elements'] ) && is_array( $item['elements'] ) ? $item['elements'] : array(), $depth ) );
				continue;
			}

			$dir = 'section' === $type || ( isset( $s['container_type'] ) && 'grid' === $s['container_type'] ) || ( isset( $s['flex_direction'] ) && 0 === strpos( $s['flex_direction'], 'row' ) ) ? 'row' : 'col';

			// The boxes of Elementor 4 stand beside each other, unless their class says something else, which is kept elsewhere.
			if ( 'e-flexbox' === $type && ! empty( $item['elements'] ) && count( $item['elements'] ) > 1 && ! array_diff( array_column( $item['elements'], 'elType' ), array( 'e-flexbox', 'e-div-block' ) ) ) {
				$dir = 'row';
			}

			$width = 0;
			foreach ( array( '_inline_size', '_column_size' ) as $key ) {
				$width = $width ? $width : ( isset( $s[ $key ] ) && is_numeric( $s[ $key ] ) ? (float) $s[ $key ] : 0 );
			}
			if ( isset( $s['width']['size'] ) && is_numeric( $s['width']['size'] ) && ( ! isset( $s['width']['unit'] ) || '%' === $s['width']['unit'] ) ) {
				$width = (float) $s['width']['size'];
			}

			$ground = isset( $s['background_background'] ) ? $s['background_background'] : '';
			$out[]  = self::box(
				self::elementor( isset( $item['elements'] ) && is_array( $item['elements'] ) ? $item['elements'] : array(), $depth + 1 ),
				$dir,
				array(
					'width'  => $width,
					'color'  => in_array( $ground, array( 'classic', 'gradient' ), true ) ? self::kit_color( $s, 'background_color' ) : '',
					'photo'  => 'classic' === $ground && isset( $s['background_image'] ) && is_array( $s['background_image'] ) && ! empty( $s['background_image']['url'] ) ? Html::photo_id( $s['background_image']['url'], isset( $s['background_image']['id'] ) ? $s['background_image']['id'] : 0 ) : 0,
					'over'   => ! empty( $s['background_overlay_background'] ) ? self::kit_color( $s, 'background_overlay_color' ) : '',
					'veil'   => isset( $s['background_overlay_opacity']['size'] ) ? 100 * (float) $s['background_overlay_opacity']['size'] : 0,
					'center' => isset( $s['flex_align_items'] ) && 'center' === $s['flex_align_items'] && 'col' === $dir,
				)
			);
		}

		return $out;
	}

	/**
	 * A colour, also one of the kit.
	 *
	 * @param array  $s
	 * @param string $key
	 * @return string
	 */
	private static function kit_color( $s, $key ) {
		if ( ! empty( $s['__globals__'][ $key ] ) && preg_match( '/colors\?id=([\w-]+)/', $s['__globals__'][ $key ], $m ) ) {
			$kit = self::kit();

			return isset( $kit['colors'][ $m[1] ] ) ? $kit['colors'][ $m[1] ] : '';
		}

		return isset( $s[ $key ] ) && is_string( $s[ $key ] ) ? $s[ $key ] : '';
	}

	/**
	 * Colours and fonts of the whole site in Elementor.
	 *
	 * @return array colors: id => hex, fonts: id => name.
	 */
	public static function kit() {
		$kit   = get_post_meta( (int) get_option( 'elementor_active_kit' ), '_elementor_page_settings', true );
		$found = array( 'colors' => array(), 'fonts' => array() );

		foreach ( array( 'system_colors', 'custom_colors' ) as $list ) {
			foreach ( is_array( $kit ) && isset( $kit[ $list ] ) && is_array( $kit[ $list ] ) ? $kit[ $list ] : array() as $row ) {
				if ( isset( $row['_id'], $row['color'] ) ) {
					$found['colors'][ $row['_id'] ] = $row['color'];
				}
			}
		}
		foreach ( is_array( $kit ) && isset( $kit['system_typography'] ) && is_array( $kit['system_typography'] ) ? $kit['system_typography'] : array() as $row ) {
			if ( isset( $row['_id'] ) && ! empty( $row['typography_font_family'] ) ) {
				$found['fonts'][ $row['_id'] ] = $row['typography_font_family'];
			}
		}

		return $found;
	}

	/**
	 * @param string $name
	 * @param array  $s        Settings.
	 * @param array  $children Of a widget with boxes in it.
	 * @param int    $depth
	 * @return array[]
	 */
	private static function widget( $name, $s, $children, $depth ) {
		$get    = static function ( $key ) use ( $s ) {
			return isset( $s[ $key ] ) && is_scalar( $s[ $key ] ) ? (string) $s[ $key ] : '';
		};
		$rows   = static function ( $key ) use ( $s ) {
			return isset( $s[ $key ] ) && is_array( $s[ $key ] ) ? array_filter( $s[ $key ], 'is_array' ) : array();
		};
		$photo  = static function ( $value ) {
			$value = is_array( $value ) && isset( $value['src'] ) ? $value['src'] : $value;
			$made  = is_array( $value ) ? Html::photo( isset( $value['url'] ) ? $value['url'] : '', isset( $value['id'] ) ? $value['id'] : 0 ) : null;

			return $made ? array( $made ) : array();
		};
		$link   = isset( $s['link'] ) ? $s['link'] : '';
		$level  = 'h1' === $get( 'header_size' ) || 'h1' === $get( 'tag' ) ? 1 : (int) str_replace( 'h', '', $get( 'header_size' ) . $get( 'tag' ) );
		$level  = $level >= 1 && $level <= 6 ? $level : 2;
		$center = in_array( $get( 'align' ), array( 'center' ), true ) ? array( 'look' => array( 'align' => 'center' ) ) : array();

		switch ( $name ) {
			case 'heading':
			case 'e-heading':
			case 'theme-page-title':
				$title = 'theme-page-title' === $name ? get_the_title() : $get( 'title' );

				return '' === trim( $title ) ? array() : array( Html::title( $title, $level ) + $center );

			case 'text-editor':
				return array_map(
					static function ( $piece ) use ( $center ) {
						return $piece + $center;
					},
					Html::pieces( $get( 'editor' ) )
				);

			case 'e-paragraph':
				return Html::text( $get( 'paragraph' ) );

			case 'image':
			case 'e-image':
				$words = 'custom' === $get( 'caption_source' ) ? Html::text( $get( 'caption' ), 'small' ) : array();

				return array_merge( $photo( isset( $s['image'] ) ? $s['image'] : null ), $words );

			case 'button':
			case 'e-button':
				return array_map(
					static function ( $piece ) use ( $center ) {
						return $piece + $center;
					},
					self::button( $get( 'text' ), isset( $link['destination'] ) ? $link['destination'] : $link )
				);

			case 'icon':
				return array( array( 'kind' => 'icon', 'icon' => self::icon( isset( $s['selected_icon'] ) ? $s['selected_icon'] : $get( 'icon' ) ) ) );

			case 'icon-box':
				return self::reason( isset( $s['selected_icon'] ) ? $s['selected_icon'] : $get( 'icon' ), $get( 'title_text' ), $get( 'description_text' ) );

			case 'image-box':
				return array_merge( $photo( isset( $s['image'] ) ? $s['image'] : null ), self::reason( '', $get( 'title_text' ), $get( 'description_text' ) ) );

			case 'icon-list':
				$list = array();
				foreach ( $rows( 'icon_list' ) as $row ) {
					$text   = isset( $row['text'] ) ? (string) $row['text'] : '';
					$url    = Mover::link( self::url( isset( $row['link'] ) ? $row['link'] : '' ) );
					$list[] = $url && 0 !== strpos( $url, 'page:' ) && false === strpos( $text, '<a' ) ? '<a href="' . esc_url( $url ) . '">' . $text . '</a>' : $text;
				}

				return array_map(
					static function ( $text ) {
						return array( 'kind' => 'list', 'text' => $text );
					},
					Html::rows( array_filter( $list, 'strlen' ) )
				);

			case 'divider':
			case 'e-divider':
				return array( array( 'kind' => 'line' ) );

			case 'spacer':
				return array( array( 'kind' => 'space', 'size' => isset( $s['space']['size'] ) && $s['space']['size'] > 80 ? 'large' : ( isset( $s['space']['size'] ) && $s['space']['size'] < 30 ? 'small' : 'normal' ) ) );

			case 'video':
			case 'e-youtube':
				$file = isset( $s['hosted_url']['url'] ) ? $s['hosted_url']['url'] : ( isset( $s['external_url']['url'] ) ? $s['external_url']['url'] : '' );

				return Html::film( 'hosted' === $get( 'video_type' ) ? $file : ( 'vimeo' === $get( 'video_type' ) ? $get( 'vimeo_url' ) : $get( 'youtube_url' ) . $get( 'source' ) ) );

			case 'google_maps':
				return '' === $get( 'address' ) ? array() : array( array( 'kind' => 'map', 'place' => $get( 'address' ) ) );

			case 'accordion':
			case 'toggle':
			case 'tabs':
				return array_map(
					static function ( $row ) {
						return Html::answer( isset( $row['tab_title'] ) ? $row['tab_title'] : '', isset( $row['tab_content'] ) ? $row['tab_content'] : '' );
					},
					$rows( 'tabs' )
				);

			case 'nested-accordion':
			case 'nested-tabs':
				$list = array();
				foreach ( array_values( 'nested-tabs' === $name ? $rows( 'tabs' ) : $rows( 'items' ) ) as $i => $row ) {
					$words = '';
					foreach ( Mover::flat( self::elementor( isset( $children[ $i ] ) ? array( $children[ $i ] ) : array(), $depth + 1 ) ) as $piece ) {
						$words .= isset( $piece['text'] ) ? ( 'title' === $piece['kind'] ? '<p><strong>' . $piece['text'] . '</strong></p>' : '<p>' . str_replace( "\n", '<br>', $piece['text'] ) . '</p>' ) : '';
						if ( ! isset( $piece['text'] ) ) {
							Html::leave( __( 'Photo or button in a tab', 'mantrabrain-starter-sites' ) );
						}
					}
					$list[] = Html::answer( isset( $row['tab_title'] ) ? $row['tab_title'] : ( isset( $row['item_title'] ) ? $row['item_title'] : '' ), $words );
				}

				return $list;

			case 'testimonial':
				$who = implode( ', ', array_filter( array( $get( 'testimonial_name' ), $get( 'testimonial_job' ) ) ) );

				$face = $photo( isset( $s['testimonial_image'] ) ? $s['testimonial_image'] : null );

				return array( array( 'kind' => 'quote', 'text' => wp_strip_all_tags( $get( 'testimonial_content' ) ), 'label' => $who, 'face' => $face ? $face[0]['photo'] : 0 ) );

			case 'testimonial-carousel':
			case 'reviews':
				return array_map(
					static function ( $row ) {
						return array( 'kind' => 'quote', 'text' => wp_strip_all_tags( isset( $row['content'] ) ? $row['content'] : '' ), 'label' => implode( ', ', array_filter( array( isset( $row['name'] ) ? $row['name'] : '', isset( $row['title'] ) ? $row['title'] : '' ) ) ), 'face' => isset( $row['image']['url'] ) ? Html::photo_id( $row['image']['url'], isset( $row['image']['id'] ) ? $row['image']['id'] : 0 ) : 0 );
					},
					$rows( 'slides' )
				);

			case 'counter':
				return array( array( 'kind' => 'number', 'text' => $get( 'prefix' ) . ( ! isset( $s['thousand_separator'] ) || 'yes' === $s['thousand_separator'] ? self::thousands( $get( 'ending_number' ), $get( 'thousand_separator_char' ) ) : $get( 'ending_number' ) ) . $get( 'suffix' ), 'label' => $get( 'title' ) ) );

			case 'progress':
				return array( array( 'kind' => 'bar', 'label' => $get( 'title' ), 'percent' => ( isset( $s['percent']['size'] ) ? (int) $s['percent']['size'] : 50 ) . '%' ) );

			case 'star-rating':
			case 'rating':
				return array( array( 'kind' => 'stars', 'stars' => (string) max( 1, min( 5, (int) round( (float) ( $get( 'rating' ) ? $get( 'rating' ) : ( isset( $s['rating_value'] ) && is_scalar( $s['rating_value'] ) ? $s['rating_value'] : 5 ) ) ) ) ), 'label' => $get( 'title' ) ) );

			case 'image-gallery':
			case 'image-carousel':
			case 'gallery':
				$list = array();
				foreach ( array_merge( $rows( 'wp_gallery' ), $rows( 'carousel' ), $rows( 'gallery' ) ) as $row ) {
					$list[] = array( isset( $row['id'] ) ? $row['id'] : 0, isset( $row['url'] ) ? $row['url'] : '' );
				}

				return Html::gallery( $list, $get( 'gallery_columns' ) ? $get( 'gallery_columns' ) : 3 );

			case 'social-icons':
				$list = array();
				foreach ( $rows( 'social_icon_list' ) as $row ) {
					$url = self::url( isset( $row['link'] ) ? $row['link'] : '' );
					if ( preg_match( '#^(https?:)?//|^mailto:#', $url ) ) {
						$list[] = array( 'url' => $url );
					}
				}

				return $list ? array( array( 'kind' => 'social', 'networks' => $list ) ) : array();

			case 'alert':
				return array( array( 'kind' => 'note', 'icon' => 'info', 'label' => $get( 'alert_title' ), 'text' => wp_strip_all_tags( $get( 'alert_description' ) ) ) );

			case 'blockquote':
				return array( array( 'kind' => 'quote', 'text' => wp_strip_all_tags( $get( 'blockquote_content' ) ), 'label' => $get( 'author_name' ) ) );

			case 'html':
				return Html::pieces( $get( 'html' ) );

			case 'shortcode':
				return Html::pieces( $get( 'shortcode' ) );

			case 'call-to-action':
				return array_merge( $photo( isset( $s['bg_image'] ) ? $s['bg_image'] : null ), self::reason( '', $get( 'title' ), $get( 'description' ) ), self::button( $get( 'button' ), $link ) );

			case 'slides':
				$list = array();
				foreach ( $rows( 'slides' ) as $row ) {
					$list = array_merge( $list, self::reason( '', isset( $row['heading'] ) ? $row['heading'] : '', isset( $row['description'] ) ? $row['description'] : '' ), self::button( isset( $row['button_text'] ) ? $row['button_text'] : '', isset( $row['link'] ) ? $row['link'] : '' ) );
				}

				return $list;

			case 'price-table':
				$text = array();
				foreach ( $rows( 'features_list' ) as $row ) {
					$text[] = isset( $row['item_text'] ) ? wp_strip_all_tags( $row['item_text'] ) : '';
				}
				$signs = array( 'dollar' => '$', 'euro' => '€', 'pound' => '£', 'rupee' => '₨', 'indian_rupee' => '₹', 'yen' => '¥', 'custom' => $get( 'currency_symbol_custom' ) );
				$sign  = isset( $signs[ $get( 'currency_symbol' ) ] ) ? $signs[ $get( 'currency_symbol' ) ] : '';

				return array_merge(
					'' !== $get( 'heading' ) ? array( Html::title( $get( 'heading' ), 3 ) ) : array(),
					array( array( 'kind' => 'number', 'text' => $sign . $get( 'price' ), 'label' => trim( $get( 'period' ) . ' ' . $get( 'sub_heading' ) ) ) ),
					$text ? array( array( 'kind' => 'list', 'text' => implode( "\n", array_filter( $text ) ) ) ) : array(),
					self::button( $get( 'button_text' ), $link )
				);

			case 'price-list':
				$text = array();
				foreach ( $rows( 'price_list' ) as $row ) {
					$text[] = str_replace( '|', '/', wp_strip_all_tags( ( isset( $row['title'] ) ? $row['title'] : '' ) . ( ! empty( $row['item_description'] ) ? ', ' . $row['item_description'] : '' ) ) ) . ' | ' . ( isset( $row['price'] ) ? $row['price'] : '' );
				}

				return $text ? array( array( 'kind' => 'table', 'heads' => false, 'cells' => implode( "\n", $text ) ) ) : array();

			case 'countdown':
				$day = strtotime( $get( 'due_date' ) );

				return $day ? array( array( 'kind' => 'countdown', 'day' => gmdate( 'Y-m-d', $day ), 'clocktime' => gmdate( 'H:i', $day ) ) ) : array();

			case 'form':
				$list = array();
				foreach ( $rows( 'form_fields' ) as $row ) {
					$options = isset( $row['field_options'] ) ? implode(
						'<br>',
						array_map(
							static function ( $line ) {
								return trim( current( explode( '|', $line ) ) );
							},
							explode( "\n", (string) $row['field_options'] )
						)
					) : '';
					$label   = ! empty( $row['field_label'] ) ? $row['field_label'] : ( isset( $row['placeholder'] ) ? $row['placeholder'] : '' );
					$list[]  = self::question( isset( $row['field_type'] ) ? $row['field_type'] : 'text', (string) $label, ! empty( $row['required'] ), $options );
				}

				return self::form( $list, $get( 'button_text' ), $get( 'success_message' ), $get( 'email_to' ), $get( 'form_name' ) );

			case 'posts':
			case 'loop-grid':
			case 'archive-posts':
			case 'portfolio':
				$count = $get( 'classic_posts_per_page' ) ? $get( 'classic_posts_per_page' ) : ( $get( 'posts_per_page' ) ? $get( 'posts_per_page' ) : 6 );

				return self::posts( $get( 'posts_post_type' ), $count, $get( 'classic_columns' ) ? $get( 'classic_columns' ) : 3 );

			case 'menu-anchor':
			case 'nav-menu':
			case 'e-svg':
				return array();
		}

		// A widget of an add-on. What is called title, text, photo or button is most likely that.
		$found = array();
		foreach ( array( 'title' => '/(^|_)(title|heading)(_text)?$/', 'text' => '/(^|_)(description|desc|content|text|editor)$/', 'photo' => '/(^|_)(image|photo)$/', 'button' => '/(^|_)(button|btn)(_text)?$/' ) as $what => $words ) {
			foreach ( $s as $key => $value ) {
				if ( isset( $found[ $what ] ) || ! preg_match( $words, $key ) || preg_match( '/(typography|color|size|align|position|style|tag|show|enable)/', $key ) ) {
					continue;
				}
				if ( 'photo' === $what ? is_array( $value ) : ( is_string( $value ) && mb_strlen( $value ) > 1 && ! preg_match( '/^(yes|no|h[1-6]|center|left|right|default|none)$/', $value ) ) ) {
					$found[ $what ] = $value;
				}
			}
		}
		if ( ! array_intersect_key( $found, array( 'title' => 1, 'text' => 1, 'photo' => 1 ) ) ) {
			Html::leave( ucfirst( str_replace( array( '-', '_' ), ' ', $name ) ) );

			return array();
		}

		return array_merge(
			isset( $found['photo'] ) ? $photo( $found['photo'] ) : array(),
			self::reason( '', isset( $found['title'] ) ? $found['title'] : '', isset( $found['text'] ) ? $found['text'] : '' ),
			isset( $found['button'] ) ? self::button( $found['button'], $link ) : array()
		);
	}

	/*
	 * Beaver Builder.
	 */

	/**
	 * @param array $nodes
	 * @return array[]
	 */
	private static function beaver( $nodes ) {
		$under = array();

		foreach ( is_array( $nodes ) ? $nodes : array() as $id => $node ) {
			$node = (array) $node;
			if ( isset( $node['type'] ) ) {
				$under[ ! empty( $node['parent'] ) && isset( $nodes[ $node['parent'] ] ) ? $node['parent'] : '' ][ $id ] = $node;
			}
		}

		return self::beaver_under( $under, '', 0 );
	}

	/**
	 * @param array  $under parent => nodes.
	 * @param string $id
	 * @param int    $depth
	 * @return array[]
	 */
	private static function beaver_under( $under, $id, $depth ) {
		$list = isset( $under[ $id ] ) && $depth < 12 ? $under[ $id ] : array();
		$out  = array();

		uasort(
			$list,
			static function ( $a, $b ) {
				return ( isset( $a['position'] ) ? (int) $a['position'] : 0 ) <=> ( isset( $b['position'] ) ? (int) $b['position'] : 0 );
			}
		);

		foreach ( $list as $key => $node ) {
			$s = isset( $node['settings'] ) ? json_decode( (string) wp_json_encode( $node['settings'] ), true ) : array();
			$s = is_array( $s ) ? $s : array();

			if ( 'module' === $node['type'] && ( ! isset( $under[ $key ] ) || ! in_array( isset( $s['type'] ) ? $s['type'] : '', array( 'box' ), true ) ) ) {
				$out = array_merge( $out, self::beaver_module( isset( $s['type'] ) ? $s['type'] : '', $s ) );
				continue;
			}

			$kind  = isset( $s['bg_type'] ) ? $s['bg_type'] : '';
			$color = isset( $s['bg_color'] ) && is_string( $s['bg_color'] ) && in_array( $kind, array( 'color', 'photo' ), true ) ? $s['bg_color'] : '';
			$hex   = static function ( $value ) {
				return is_string( $value ) ? ( preg_match( '/^[0-9a-f]{6}$/i', $value ) ? '#' . $value : $value ) : '';
			};
			$over  = isset( $s['bg_overlay_type'] ) ? $s['bg_overlay_type'] : '';
			$over  = 'gradient' === $over && isset( $s['bg_overlay_gradient']['colors'][0] ) ? $s['bg_overlay_gradient']['colors'][0] : ( 'color' === $over && isset( $s['bg_overlay_color'] ) ? $s['bg_overlay_color'] : '' );
			$out[] = self::box(
				self::beaver_under( $under, $key, $depth + 1 ),
				'column-group' === $node['type'] ? 'row' : 'col',
				array(
					'width' => 'column' === $node['type'] && isset( $s['size'] ) ? (float) $s['size'] : 0,
					'color' => $hex( $color ),
					'over'  => $hex( $over ),
					'ink'   => isset( $s['text_color'] ) ? $hex( $s['text_color'] ) : '',
					'photo' => 'photo' === $kind && ! empty( $s['bg_image'] ) ? Html::photo_id( isset( $s['bg_image_src'] ) ? $s['bg_image_src'] : '', $s['bg_image'] ) : 0,
				)
			);
		}

		return $out;
	}

	/**
	 * @param string $name
	 * @param array  $s
	 * @return array[]
	 */
	private static function beaver_module( $name, $s ) {
		$get   = static function ( $key ) use ( $s ) {
			return isset( $s[ $key ] ) && is_scalar( $s[ $key ] ) ? (string) $s[ $key ] : '';
		};
		$rows  = static function ( $key ) use ( $s ) {
			return isset( $s[ $key ] ) && is_array( $s[ $key ] ) ? array_values( array_filter( $s[ $key ], 'is_array' ) ) : array();
		};
		$photo = static function () use ( $get ) {
			$made = $get( 'photo' ) || $get( 'photo_src' ) || $get( 'photo_url' ) ? Html::photo( $get( 'photo_src' ) . ( $get( 'photo_src' ) ? '' : $get( 'photo_url' ) ), $get( 'photo' ) ) : null;

			return $made ? array( $made ) : array();
		};
		$level = (int) str_replace( 'h', '', $get( 'tag' ) );

		switch ( $name ) {
			case 'heading':
				return '' === $get( 'heading' ) ? array() : array( Html::title( $get( 'heading' ), $level ? $level : 2 ) );
			case 'rich-text':
				return Html::pieces( $get( 'text' ) );
			case 'html':
				return Html::pieces( $get( 'html' ) );
			case 'photo':
				return $photo();
			case 'button':
				return self::button( $get( 'text' ), $get( 'link' ) );
			case 'button-group':
				$list = array();
				foreach ( $rows( 'items' ) as $row ) {
					$list = array_merge( $list, self::button( isset( $row['text'] ) ? $row['text'] : '', isset( $row['link'] ) ? $row['link'] : '' ) );
				}

				return $list;
			case 'icon':
				return self::reason( $get( 'icon' ), '', $get( 'text' ) );
			case 'separator':
				return array( array( 'kind' => 'line' ) );
			case 'callout':
				return array_merge( 'photo' === $get( 'image_type' ) ? $photo() : array(), self::reason( 'icon' === $get( 'image_type' ) ? $get( 'icon' ) : '', $get( 'title' ), $get( 'text' ) ), self::button( $get( 'cta_text' ), $get( 'link' ) ) );
			case 'cta':
				return array_merge( self::reason( '', $get( 'title' ), $get( 'text' ) ), self::button( $get( 'btn_text' ), $get( 'btn_link' ) ) );
			case 'accordion':
			case 'tabs':
				return array_map(
					static function ( $row ) {
						return Html::answer( isset( $row['label'] ) ? $row['label'] : '', isset( $row['content'] ) ? $row['content'] : '' );
					},
					$rows( 'items' )
				);
			case 'testimonials':
				return array_map(
					static function ( $row ) {
						return array( 'kind' => 'quote', 'text' => wp_strip_all_tags( isset( $row['testimonial'] ) ? $row['testimonial'] : '' ), 'label' => '' );
					},
					$rows( 'testimonials' )
				);
			case 'numbers':
				return array( array( 'kind' => 'number', 'text' => $get( 'number_prefix' ) . $get( 'number' ) . ( 'percent' === $get( 'number_type' ) ? '%' : $get( 'number_suffix' ) ), 'label' => trim( $get( 'before_number_text' ) . ' ' . $get( 'after_number_text' ) ) ) );
			case 'video':
				if ( 'embed' === $get( 'video_type' ) ) {
					return Html::film( preg_match( '#(?:src=["\']|^)(https?:)?(//[^"\'\s]+)#', trim( $get( 'embed_code' ) ), $m ) ? 'https:' . $m[2] : '' );
				}

				return Html::film( $get( 'video' ) ? (string) wp_get_attachment_url( (int) $get( 'video' ) ) : '' );
			case 'gallery':
			case 'slideshow':
				return Html::gallery(
					array_map(
						static function ( $id ) {
							return array( $id );
						},
						isset( $s['photos'] ) && is_array( $s['photos'] ) ? array_filter( $s['photos'], 'is_scalar' ) : array()
					)
				);
			case 'map':
				return '' === $get( 'address' ) ? array() : array( array( 'kind' => 'map', 'place' => $get( 'address' ) ) );
			case 'contact-form':
				$list = array();
				foreach ( array( 'name' => 'name', 'subject' => 'text', 'email' => 'email', 'phone' => 'tel', 'message' => 'textarea' ) as $field => $kind ) {
					if ( 'hide' !== $get( $field . '_toggle' ) ) {
						$label  = array( 'name' => __( 'Your name', 'mantrabrain-starter-sites' ), 'subject' => __( 'Subject', 'mantrabrain-starter-sites' ), 'email' => __( 'Your email', 'mantrabrain-starter-sites' ), 'phone' => __( 'Phone', 'mantrabrain-starter-sites' ), 'message' => __( 'Your message', 'mantrabrain-starter-sites' ) );
						$list[] = self::question( $kind, $label[ $field ], 'phone' !== $field );
					}
				}

				return self::form( $list, $get( 'btn_text' ), $get( 'success_message' ), $get( 'mailto_email' ) );
			case 'post-grid':
			case 'post-carousel':
			case 'post-slider':
				return self::posts( $get( 'post_type' ), $get( 'posts_per_page' ) ? $get( 'posts_per_page' ) : 6 );
			case 'widget':
			case 'sidebar':
			case 'menu':
			case '':
				break;
			default:
				$list = array_merge( $photo(), self::reason( '', $get( 'title' ) ? $get( 'title' ) : $get( 'heading' ), $get( 'text' ) ? $get( 'text' ) : $get( 'content' ) ) );
				if ( $list ) {
					return $list;
				}
		}

		Html::leave( ucfirst( str_replace( '-', ' ', $name ) ) );

		return array();
	}

	/*
	 * Bricks.
	 */

	/**
	 * @param array $list
	 * @return array[]
	 */
	private static function bricks( $list ) {
		$known = array();
		foreach ( $list as $item ) {
			if ( is_array( $item ) && isset( $item['id'], $item['name'] ) ) {
				$known[ $item['id'] ] = $item;
			}
		}

		$top = array_filter(
			$known,
			static function ( $item ) use ( $known ) {
				return empty( $item['parent'] ) || ! isset( $known[ $item['parent'] ] );
			}
		);

		return self::bricks_under( array_keys( $top ), $known, 0 );
	}

	/**
	 * @param string[] $ids
	 * @param array[]  $known
	 * @param int      $depth
	 * @return array[]
	 */
	private static function bricks_under( $ids, $known, $depth ) {
		$out = array();

		foreach ( $depth < 14 ? $ids : array() as $id ) {
			if ( ! isset( $known[ $id ] ) ) {
				continue;
			}

			$item  = $known[ $id ];
			$s     = isset( $item['settings'] ) && is_array( $item['settings'] ) ? $item['settings'] : array();
			$get   = static function ( $key ) use ( $s ) {
				return isset( $s[ $key ] ) && is_scalar( $s[ $key ] ) ? (string) $s[ $key ] : '';
			};
			$rows  = static function ( $key ) use ( $s ) {
				return isset( $s[ $key ] ) && is_array( $s[ $key ] ) ? array_values( array_filter( $s[ $key ], 'is_array' ) ) : array();
			};
			$value = static function ( $row, $key ) {
				return isset( $row[ $key ] ) && is_scalar( $row[ $key ] ) ? (string) $row[ $key ] : '';
			};
			$link  = isset( $s['link'] ) ? $s['link'] : '';

			switch ( $item['name'] ) {
				case 'section':
				case 'container':
				case 'block':
				case 'div':
					$color = isset( $s['_background']['color']['hex'] ) ? $s['_background']['color']['hex'] : '';
					$image = isset( $s['_background']['image'] ) && is_array( $s['_background']['image'] ) ? $s['_background']['image'] : array();
					$kids  = isset( $item['children'] ) && is_array( $item['children'] ) ? $item['children'] : array();
					$row   = 'row' === $get( '_direction' ) || 'grid' === $get( '_display' );
					$out[] = self::box( self::bricks_under( $kids, $known, $depth + 1 ), $row ? 'row' : 'col', array( 'width' => '%' === substr( $get( '_width' ), -1 ) ? (float) $get( '_width' ) : 0, 'color' => $color, 'photo' => $image ? Html::photo_id( isset( $image['url'] ) ? $image['url'] : '', isset( $image['id'] ) ? $image['id'] : 0 ) : 0 ) );
					break;
				case 'heading':
					$out[] = '' === $get( 'text' ) ? null : Html::title( $get( 'text' ), (int) str_replace( 'h', '', $get( 'tag' ) ? $get( 'tag' ) : 'h3' ) );
					break;
				case 'text':
				case 'text-basic':
				case 'text-link':
					$out = array_merge( $out, Html::pieces( $get( 'text' ) ) );
					break;
				case 'image':
					$image = isset( $s['image'] ) && is_array( $s['image'] ) ? $s['image'] : array();
					$out[] = $image ? Html::photo( isset( $image['url'] ) ? $image['url'] : '', isset( $image['id'] ) ? $image['id'] : 0 ) : null;
					break;
				case 'button':
					$out = array_merge( $out, self::button( $get( 'text' ), $link ) );
					break;
				case 'icon':
					$out[] = array( 'kind' => 'icon', 'icon' => self::icon( isset( $s['icon'] ) ? $s['icon'] : '' ) );
					break;
				case 'icon-box':
					$out = array_merge( $out, self::reason( isset( $s['icon'] ) ? $s['icon'] : 'star', '', $get( 'content' ) ) );
					break;
				case 'divider':
					$out[] = array( 'kind' => 'line' );
					break;
				case 'list':
					$text = array();
					foreach ( $rows( 'items' ) as $row ) {
						$text[] = $value( $row, 'title' ) . ( '' !== $value( $row, 'meta' ) ? ' ' . $value( $row, 'meta' ) : '' );
					}
					$out[] = $text ? array( 'kind' => 'list', 'text' => implode( "\n", $text ) ) : null;
					break;
				case 'accordion':
				case 'tabs':
					foreach ( array_merge( $rows( 'accordions' ), $rows( 'tabs' ) ) as $row ) {
						$out[] = Html::answer( $value( $row, 'title' ), $value( $row, 'content' ) );
					}
					break;
				case 'testimonials':
					foreach ( $rows( 'items' ) as $row ) {
						$out[] = array( 'kind' => 'quote', 'text' => wp_strip_all_tags( $value( $row, 'content' ) ), 'label' => trim( $value( $row, 'name' ) . ', ' . $value( $row, 'title' ), ', ' ), 'face' => isset( $row['image']['id'] ) ? Html::photo_id( isset( $row['image']['url'] ) ? $row['image']['url'] : '', $row['image']['id'] ) : 0 );
					}
					break;
				case 'counter':
					$out[] = array( 'kind' => 'number', 'text' => $get( 'prefix' ) . $get( 'countTo' ) . $get( 'suffix' ), 'label' => '' );
					break;
				case 'video':
					$out = array_merge( $out, Html::film( $get( 'ytId' ) ? 'https://youtu.be/' . $get( 'ytId' ) : ( $get( 'vimeoId' ) ? 'https://vimeo.com/' . $get( 'vimeoId' ) : $get( 'fileUrl' ) ) ) );
					break;
				case 'image-gallery':
				case 'carousel':
					$images = isset( $s['items']['images'] ) && is_array( $s['items']['images'] ) ? $s['items']['images'] : array();
					$out    = array_merge(
						$out,
						Html::gallery(
							array_map(
								static function ( $row ) {
									return array( isset( $row['id'] ) ? $row['id'] : 0, isset( $row['url'] ) ? $row['url'] : '' );
								},
								array_filter( $images, 'is_array' )
							)
						)
					);
					break;
				case 'form':
					$list = array();
					foreach ( $rows( 'fields' ) as $row ) {
						$label  = '' !== $value( $row, 'label' ) ? $value( $row, 'label' ) : $value( $row, 'placeholder' );
						$list[] = self::question( $value( $row, 'type' ), $label, ! empty( $row['required'] ), str_replace( "\n", '<br>', $value( $row, 'options' ) ) );
					}
					$out = array_merge( $out, self::form( $list, $get( 'submitButtonText' ), $get( 'successMessage' ), 'custom' === $get( 'emailTo' ) ? $get( 'emailToCustom' ) : '' ) );
					break;
				case 'shortcode':
					$out = array_merge( $out, Html::pieces( $get( 'shortcode' ) ) );
					break;
				case 'code':
					$out = array_merge( $out, Html::pieces( preg_replace( '/<\?.*?(\?>|$)/s', '', $get( 'code' ) ) ) );
					break;
				case 'posts':
					$out = array_merge( $out, self::posts( isset( $s['query']['post_type'][0] ) ? $s['query']['post_type'][0] : 'post', isset( $s['query']['posts_per_page'] ) ? $s['query']['posts_per_page'] : 6 ) );
					break;
				default:
					if ( ! empty( $item['children'] ) && is_array( $item['children'] ) ) {
						$out[] = self::box( self::bricks_under( $item['children'], $known, $depth + 1 ) );
					} else {
						Html::leave( ucfirst( str_replace( '-', ' ', $item['name'] ) ) );
					}
			}
		}

		return array_values( array_filter( $out ) );
	}

	/*
	 * Divi 4 and WPBakery keep their pages as shortcodes in each other.
	 */

	/**
	 * @param string $text
	 * @param string $prefix
	 * @return array[] name, attrs, in, text.
	 */
	private static function tree( $text, $prefix ) {
		$root  = array( 'name' => '', 'attrs' => array(), 'in' => array(), 'text' => '' );
		$stack = array( $root );
		$parts = preg_split( '/(\[\/?' . $prefix . '[\w-]+(?:\s(?:[^\]"\']++|"[^"]*+"|\'[^\']*+\')*+)?\])/', $text, -1, PREG_SPLIT_DELIM_CAPTURE );
		$parts = is_array( $parts ) ? $parts : array( $text );

		foreach ( $parts as $part ) {
			$last = count( $stack ) - 1;

			if ( ! preg_match( '/^\[(\/?)(' . $prefix . '[\w-]+)(.*)\]$/s', $part, $m ) ) {
				$stack[ $last ]['text'] .= $part;
				continue;
			}

			if ( '' === $m[1] ) {
				$attrs   = shortcode_parse_atts( rtrim( $m[3], '/ ' ) );
				$is_open = '/' !== substr( rtrim( $m[3] ), -1 ) && false !== strpos( $text, '[/' . $m[2] . ']' );
				$node    = array( 'name' => $m[2], 'attrs' => is_array( $attrs ) ? $attrs : array(), 'in' => array(), 'text' => '' );

				if ( $is_open ) {
					$stack[] = $node;
				} else {
					$stack[ $last ]['in'][] = $node;
				}
				continue;
			}

			// Close everything up to the one that is meant. One without an end does not take the rest with it.
			$names = array_column( $stack, 'name' );
			if ( in_array( $m[2], array_slice( $names, 1 ), true ) ) {
				do {
					$node                                   = array_pop( $stack );
					$stack[ count( $stack ) - 1 ]['in'][] = $node;
				} while ( $node['name'] !== $m[2] );
			}
		}

		while ( count( $stack ) > 1 ) {
			$node                                   = array_pop( $stack );
			$stack[ count( $stack ) - 1 ]['in'][] = $node;
		}

		if ( ! $stack[0]['in'] ) {
			$stack[0]['in'][] = array( 'name' => $prefix . 'text', 'attrs' => array(), 'in' => array(), 'text' => $stack[0]['text'] );
		}

		return $stack[0]['in'];
	}

	/**
	 * @param array[] $nodes
	 * @return array[]
	 */
	private static function codes( $nodes ) {
		$out = array();

		foreach ( $nodes as $node ) {
			$s     = $node['attrs'];
			$name  = $node['name'];
			$get   = static function ( $key ) use ( $s ) {
				return isset( $s[ $key ] ) ? str_replace( array( '%22', '%91', '%93', '``' ), array( '"', '[', ']', '"' ), (string) $s[ $key ] ) : '';
			};
			$photo = static function ( $url, $id = 0 ) {
				return $url || $id ? array_filter( array( Html::photo( $url, $id ) ) ) : array();
			};

			switch ( $name ) {
				case 'et_pb_section':
				case 'vc_section':
				case 'et_pb_column':
				case 'et_pb_column_inner':
				case 'vc_column':
				case 'vc_column_inner':
				case 'et_pb_row':
				case 'et_pb_row_inner':
				case 'vc_row':
				case 'vc_row_inner':
					$size  = $get( 'type' ) ? $get( 'type' ) : $get( 'width' );
					$width = preg_match( '#^(\d+)[_/](\d+)$#', $size, $m ) && $m[2] > 0 ? 100 * $m[1] / $m[2] : 0;
					$css   = $get( 'css' );
					$color = $get( 'background_color' );
					$color = $color ? $color : ( preg_match( '/background(?:-color)?:\s*(#[0-9a-f]{6})/i', $css, $m ) ? $m[1] : '' );
					$image = $get( 'background_image' );
					$image = $image ? $image : ( preg_match( '/background(?:-image)?:[^;]*url\(([^)?]+)/', $css, $m ) ? $m[1] : '' );
					$out[] = self::box(
						array_merge( '' !== trim( $node['text'] ) ? Html::pieces( $node['text'] ) : array(), self::codes( $node['in'] ) ),
						false !== strpos( $name, '_row' ) ? 'row' : 'col',
						array( 'width' => $width, 'color' => $color, 'photo' => $image ? Html::photo_id( trim( $image, '"\' ' ) ) : 0 )
					);
					break;

				case 'et_pb_text':
				case 'vc_column_text':
				case 'et_pb_code':
				case 'et_pb_fullwidth_code':
					$out = array_merge( $out, Html::pieces( $node['text'] ) );
					break;

				case 'vc_raw_html':
					$out = array_merge( $out, Html::pieces( rawurldecode( (string) base64_decode( wp_strip_all_tags( $node['text'] ) ) ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- That is how WPBakery keeps HTML. It is read as text and cleaned.
					break;

				case 'et_pb_heading':
					$out[] = Html::title( $get( 'title' ), (int) str_replace( 'h', '', $get( 'title_level' ) ? $get( 'title_level' ) : 'h2' ) );
					break;

				case 'vc_custom_heading':
					$out[] = Html::title( $get( 'text' ), preg_match( '/tag:h([1-6])/', $get( 'font_container' ), $m ) ? (int) $m[1] : 2 );
					break;

				case 'et_pb_image':
				case 'et_pb_fullwidth_image':
					$out = array_merge( $out, $photo( $get( 'src' ) ) );
					break;

				case 'vc_single_image':
					$out = array_merge( $out, $photo( $get( 'custom_src' ), $get( 'image' ) ) );
					break;

				case 'et_pb_button':
					$out = array_merge( $out, self::button( $get( 'button_text' ), $get( 'button_url' ) ) );
					break;

				case 'vc_btn':
				case 'vc_button2':
					$out = array_merge( $out, self::button( $get( 'title' ), $get( 'link' ) ) );
					break;

				case 'et_pb_blurb':
					// Divi writes its icons as signs of its own font; their names are not known.
					$out = array_merge( $out, 'on' === $get( 'use_icon' ) ? array( array( 'kind' => 'icon', 'icon' => 'star' ) ) : $photo( $get( 'image' ) ), self::reason( '', $get( 'title' ), $node['text'] ) );
					break;

				case 'vc_icon':
					$out[] = array( 'kind' => 'icon', 'icon' => self::icon( $get( 'icon_fontawesome' ) ) );
					break;

				case 'et_pb_cta':
				case 'et_pb_slide':
				case 'vc_cta':
					$title = $get( 'title' ) . $get( 'heading' ) . $get( 'h2' );
					$out   = array_merge( $out, self::reason( '', $title, $node['text'] ), self::button( $get( 'button_text' ) ? $get( 'button_text' ) : $get( 'btn_title' ), $get( 'button_url' ) . $get( 'button_link' ) . $get( 'btn_link' ) ) );
					break;

				case 'et_pb_fullwidth_header':
					$out = array_merge( $out, '' !== $get( 'title' ) ? array( Html::title( $get( 'title' ), 1 ) ) : array(), Html::text( $get( 'subhead' ) ), Html::pieces( $node['text'] ), self::button( $get( 'button_one_text' ), $get( 'button_one_url' ) ), self::button( $get( 'button_two_text' ), $get( 'button_two_url' ) ), $photo( $get( 'header_image_url' ) ) );
					break;

				case 'et_pb_toggle':
				case 'et_pb_accordion_item':
				case 'et_pb_tab':
				case 'vc_toggle':
				case 'vc_tta_section':
					$words = $node['text'];
					foreach ( Mover::flat( self::codes( $node['in'] ) ) as $piece ) {
						$words .= isset( $piece['text'] ) ? '<p>' . str_replace( "\n", '<br>', $piece['text'] ) . '</p>' : '';
					}
					$out[] = Html::answer( $get( 'title' ), $words );
					break;

				case 'et_pb_testimonial':
					$out[] = array( 'kind' => 'quote', 'text' => wp_strip_all_tags( $node['text'] ), 'label' => implode( ', ', array_filter( array( $get( 'author' ), $get( 'job_title' ), $get( 'company_name' ) ) ) ), 'face' => $get( 'portrait_url' ) ? Html::photo_id( $get( 'portrait_url' ) ) : 0 );
					break;

				case 'et_pb_number_counter':
				case 'et_pb_circle_counter':
					$out[] = array( 'kind' => 'number', 'text' => $get( 'number' ) . ( 'off' === $get( 'percent_sign' ) ? '' : '%' ), 'label' => $get( 'title' ) );
					break;

				case 'et_pb_counter':
					$out[] = array( 'kind' => 'bar', 'label' => wp_strip_all_tags( $node['text'] ), 'percent' => rtrim( $get( 'percent' ), '%' ) . '%' );
					break;

				case 'et_pb_video':
				case 'vc_video':
					$out = array_merge( $out, Html::film( $get( 'src' ) . $get( 'link' ) ) );
					break;

				case 'et_pb_gallery':
				case 'vc_gallery':
				case 'vc_images_carousel':
					$out = array_merge(
						$out,
						Html::gallery(
							array_map(
								static function ( $id ) {
									return array( $id );
								},
								array_filter( explode( ',', $get( 'gallery_ids' ) . $get( 'images' ) ) )
							)
						)
					);
					break;

				case 'et_pb_divider':
				case 'vc_separator':
					$out[] = 'off' === $get( 'show_divider' ) ? null : array( 'kind' => 'line' );
					break;

				case 'vc_text_separator':
					$out[] = Html::title( $get( 'title' ), 3 );
					break;

				case 'vc_empty_space':
					$out[] = array( 'kind' => 'space', 'size' => 'small' );
					break;

				case 'et_pb_map':
					$out[] = '' === $get( 'address' ) ? null : array( 'kind' => 'map', 'place' => $get( 'address' ) );
					break;

				case 'et_pb_social_media_follow':
					$list = array();
					foreach ( $node['in'] as $row ) {
						if ( ! empty( $row['attrs']['url'] ) && preg_match( '#^https?://#', $row['attrs']['url'] ) ) {
							$list[] = array( 'url' => $row['attrs']['url'] );
						}
					}
					$out[] = $list ? array( 'kind' => 'social', 'networks' => $list ) : null;
					break;

				case 'et_pb_team_member':
					$out = array_merge( $out, $photo( $get( 'image_url' ) ), self::reason( '', $get( 'name' ), '' ), Html::text( $get( 'position' ), 'small' ), Html::pieces( $node['text'] ) );
					break;

				case 'et_pb_pricing_table':
					$text  = trim( preg_replace( '/^\s*[+-]\s*/m', '', wp_strip_all_tags( $node['text'] ) ) );
					$out[] = self::box( array_merge( self::reason( '', $get( 'title' ), $get( 'subtitle' ) ), array( array( 'kind' => 'number', 'text' => $get( 'currency' ) . $get( 'sum' ), 'label' => $get( 'per' ) ) ), '' !== $text ? array( array( 'kind' => 'list', 'text' => $text ) ) : array(), self::button( $get( 'button_text' ), $get( 'button_url' ) ) ) );
					break;

				case 'et_pb_pricing_tables':
					$out[] = self::box( self::codes( $node['in'] ), 'row' );
					break;

				case 'et_pb_contact_form':
					$list = array();
					foreach ( $node['in'] as $row ) {
						$a      = $row['attrs'];
						$list[] = self::question( isset( $a['field_type'] ) ? $a['field_type'] : 'input', isset( $a['field_title'] ) ? $a['field_title'] : '', ! isset( $a['required_mark'] ) || 'off' !== $a['required_mark'] );
					}
					$out = array_merge( $out, self::form( $list, $get( 'submit_button_text' ), $get( 'success_message' ), $get( 'email' ), $get( 'title' ) ) );
					break;

				case 'et_pb_blog':
				case 'vc_basic_grid':
				case 'et_pb_portfolio':
					$out = array_merge( $out, self::posts( $get( 'post_type' ), $get( 'posts_number' ) . $get( 'max_items' ) ? (int) ( $get( 'posts_number' ) . $get( 'max_items' ) ) : 6 ) );
					break;

				case 'et_pb_accordion':
				case 'et_pb_tabs':
				case 'et_pb_counters':
				case 'et_pb_slider':
				case 'et_pb_fullwidth_slider':
				case 'vc_tta_accordion':
				case 'vc_tta_tabs':
				case 'vc_tta_tour':
					$out = array_merge( $out, self::codes( $node['in'] ) );
					break;

				default:
					$list = array_merge( '' !== trim( $node['text'] ) || '' !== $get( 'title' ) ? self::reason( '', $get( 'title' ), $node['text'] ) : array(), self::codes( $node['in'] ) );
					if ( ! $list ) {
						Html::leave( ucfirst( str_replace( array( 'et_pb_', 'vc_', '_' ), array( '', '', ' ' ), $name ) ) );
					}
					$out = array_merge( $out, $list );
			}
		}

		return array_values( array_filter( $out ) );
	}

	/*
	 * Divi 5 has blocks whose values lie deep: content.innerContent.desktop.value.
	 */

	/**
	 * @param array[] $blocks
	 * @return array[]
	 */
	private static function divi5( $blocks ) {
		$out = array();

		foreach ( $blocks as $block ) {
			$name = (string) $block['blockName'];

			if ( '' === $name ) {
				continue;
			}

			$a     = $block['attrs'];
			$value = static function ( $element ) use ( $a ) {
				$found = isset( $a[ $element ]['innerContent']['desktop']['value'] ) ? $a[ $element ]['innerContent']['desktop']['value'] : '';

				return $found;
			};
			$words = static function ( $element, $key = 'text' ) use ( $value ) {
				$found = $value( $element );
				$found = is_array( $found ) ? ( isset( $found[ $key ] ) ? $found[ $key ] : '' ) : $found;

				return is_scalar( $found ) ? (string) $found : '';
			};
			$kind  = str_replace( 'divi/', '', $name );
			$kids  = $block['innerBlocks'];

			switch ( $kind ) {
				case 'placeholder':
					$out = array_merge( $out, self::divi5( $kids ) );
					break;
				case 'section':
				case 'row':
				case 'row-inner':
				case 'column':
				case 'column-inner':
				case 'group':
					$ground = isset( $a['module']['decoration']['background']['desktop']['value'] ) && is_array( $a['module']['decoration']['background']['desktop']['value'] ) ? $a['module']['decoration']['background']['desktop']['value'] : array();
					$size   = isset( $a['module']['advanced']['type']['desktop']['value'] ) ? (string) $a['module']['advanced']['type']['desktop']['value'] : '';
					$out[]  = self::box(
						self::divi5( $kids ),
						0 === strpos( $kind, 'row' ) ? 'row' : 'col',
						array(
							'width' => preg_match( '/^(\d+)_(\d+)$/', $size, $m ) && $m[2] > 0 ? 100 * $m[1] / $m[2] : 0,
							'color' => isset( $ground['color'] ) && is_string( $ground['color'] ) ? $ground['color'] : '',
							'photo' => ! empty( $ground['image']['url'] ) ? Html::photo_id( $ground['image']['url'] ) : 0,
						)
					);
					break;
				case 'heading':
					$out[] = Html::title( $words( 'title' ), 2 );
					break;
				case 'image':
					$out[] = Html::photo( $words( 'image', 'src' ), $words( 'image', 'id' ) );
					break;
				case 'button':
					$out = array_merge( $out, self::button( $words( 'button', 'text' ), $words( 'button', 'linkUrl' ) ) );
					break;
				case 'divider':
					$out[] = array( 'kind' => 'line' );
					break;
				case 'video':
					$out = array_merge( $out, Html::film( $words( 'video', 'src' ) ) );
					break;
				case 'accordion-item':
				case 'toggle':
				case 'tab':
					$out[] = Html::answer( $words( 'title' ), $words( 'content' ) );
					break;
				default:
					$list = array_merge( Html::photo_id( $words( 'imageIcon', 'src' ) ) ? array( Html::photo( $words( 'imageIcon', 'src' ) ) ) : array(), self::reason( '', $words( 'title' ), $words( 'content' ) ), self::button( $words( 'button', 'text' ), $words( 'button', 'linkUrl' ) ), self::divi5( $kids ) );
					if ( ! $list ) {
						Html::leave( ucfirst( str_replace( '-', ' ', $kind ) ) );
					}
					$out = array_merge( $out, $list );
			}
		}

		return array_values( array_filter( $out ) );
	}

	/*
	 * The block editor, with the blocks of other plugins.
	 */

	/**
	 * @param array[] $blocks
	 * @param bool    $is_top
	 * @return array[]
	 */
	private static function blocks( $blocks, $is_top = false ) {
		$out   = array();
		$loose = array();
		$flush = static function () use ( &$out, &$loose ) {
			if ( $loose ) {
				$out[] = self::box( $loose, 'col', array( 'loose' => true ) );
				$loose = array();
			}
		};

		foreach ( $blocks as $block ) {
			$found = self::block( $block );

			if ( ! $is_top ) {
				$out = array_merge( $out, $found );
				continue;
			}

			foreach ( $found as $one ) {
				if ( isset( $one['in'] ) || isset( $one['section'] ) ) {
					$flush();
					$out[] = $one;
				} else {
					$loose[] = $one;
				}
			}
		}
		$flush();

		return $out;
	}

	/**
	 * @param array $block
	 * @return array[]
	 */
	private static function block( $block ) {
		$name = (string) $block['blockName'];
		$a    = $block['attrs'];
		$html = $block['innerHTML'];
		$kids = $block['innerBlocks'];

		if ( '' === $name ) {
			return Html::pieces( $html );
		}

		switch ( $name ) {
			case 'core/block':
				$post = ! empty( $a['ref'] ) ? get_post( (int) $a['ref'] ) : null;

				return $post && 'wp_block' === $post->post_type ? self::blocks( parse_blocks( str_replace( 'wp:block {"ref":' . $post->ID, 'wp:none {"ref":0', $post->post_content ) ) ) : array();

			case 'core/cover':
				$color = isset( $a['customOverlayColor'] ) ? $a['customOverlayColor'] : self::preset( isset( $a['overlayColor'] ) ? $a['overlayColor'] : '' );

				return array( self::box( self::blocks( $kids ), 'col', array( 'color' => $color, 'photo' => ! empty( $a['url'] ) ? Html::photo_id( $a['url'], isset( $a['id'] ) ? $a['id'] : 0 ) : 0, 'center' => true ) ) );

			case 'core/media-text':
				$photo = Html::photo( isset( $a['mediaLink'] ) ? $a['mediaLink'] : ( preg_match( '/<img[^>]+src="([^"]+)"/', $html, $m ) ? $m[1] : '' ), isset( $a['mediaId'] ) ? $a['mediaId'] : 0 );
				$sides = array( self::box( array( $photo ), 'col', array( 'width' => isset( $a['mediaWidth'] ) ? (float) $a['mediaWidth'] : 50 ) ), self::box( self::blocks( $kids ), 'col', array( 'width' => 100 - ( isset( $a['mediaWidth'] ) ? (float) $a['mediaWidth'] : 50 ) ) ) );

				return array( self::box( isset( $a['mediaPosition'] ) && 'right' === $a['mediaPosition'] ? array_reverse( $sides ) : $sides, 'row' ) );

			case 'core/heading':
				return '' === trim( wp_strip_all_tags( $html ) ) ? array() : array( Html::title( $html, isset( $a['level'] ) ? (int) $a['level'] : 2 ) );

			case 'core/gallery':
				$list = array();
				foreach ( $kids as $kid ) {
					$list[] = array( isset( $kid['attrs']['id'] ) ? $kid['attrs']['id'] : 0, preg_match( '/<img[^>]+src="([^"]+)"/', $kid['innerHTML'], $m ) ? $m[1] : '' );
				}

				return $kids ? Html::gallery( $list, isset( $a['columns'] ) ? $a['columns'] : 3 ) : Html::pieces( $html );

			case 'core/list':
				$rows = array();
				$walk = static function ( $items ) use ( &$walk, &$rows ) {
					foreach ( $items as $item ) {
						if ( 'core/list-item' === $item['blockName'] ) {
							$rows[] = trim( strip_tags( current( preg_split( '/<(ul|ol)\b/', $item['innerHTML'] ) ), '<a><strong><em>' ) );
						}
						$walk( $item['innerBlocks'] );
					}
				};
				$walk( $kids );

				return $kids ? array_map(
					static function ( $text ) {
						return array( 'kind' => 'list', 'text' => $text );
					},
					Html::rows( array_filter( $rows, 'strlen' ) )
				) : Html::pieces( $html );

			case 'core/buttons':
				return self::blocks( $kids );

			case 'core/button':
			case 'kadence/singlebtn':
			case 'uagb/buttons-child':
				$text = isset( $a['text'] ) ? $a['text'] : ( isset( $a['label'] ) ? $a['label'] : $html );

				return self::button( wp_strip_all_tags( $text ), isset( $a['link'] ) ? $a['link'] : ( preg_match( '/href="([^"]*)"/', $html, $m ) ? html_entity_decode( $m[1] ) : '' ) );

			case 'core/embed':
				$film = Html::film( isset( $a['url'] ) ? $a['url'] : '' );

				return $film ? $film : ( ! empty( $a['url'] ) ? array( array( 'kind' => 'video', 'video' => $a['url'] ) ) : array() );

			case 'mantrio/video':
				return empty( $a['url'] ) ? array() : array( array( 'kind' => 'video', 'video' => $a['url'], 'ondemand' => true, 'filmname' => isset( $a['title'] ) ? $a['title'] : '', 'still' => isset( $kids[0]['attrs']['id'] ) ? (int) $kids[0]['attrs']['id'] : '' ) );

			case 'core/spacer':
				return array( array( 'kind' => 'space', 'size' => isset( $a['height'] ) && (int) $a['height'] < 40 ? 'small' : 'normal' ) );

			case 'core/details':
				$words = '';
				foreach ( Mover::flat( self::blocks( $kids ) ) as $piece ) {
					$words .= isset( $piece['text'] ) ? '<p>' . str_replace( "\n", '<br>', $piece['text'] ) . '</p>' : '';
				}

				return array( Html::answer( preg_match( '#<summary[^>]*>(.*?)</summary>#s', $html, $m ) ? $m[1] : '', $words ) );

			case 'core/quote':
			case 'core/pullquote':
				$words  = '';
				$photos = array();
				$walk   = static function ( $list ) use ( &$walk, &$words, &$photos ) {
					foreach ( $list as $one ) {
						if ( 'core/image' === $one['blockName'] ) {
							$photos = array_merge( $photos, Html::pieces( $one['innerHTML'] ) );
						} else {
							$words .= $one['innerBlocks'] ? '' : $one['innerHTML'];
							$walk( $one['innerBlocks'] );
						}
					}
				};
				$walk( $kids );

				return array_merge( $photos, Html::pieces( '<blockquote>' . $words . strip_tags( $html, '<p><cite><br><strong><em>' ) . '</blockquote>' ) );

			case 'core/social-links':
				$list = array();
				foreach ( $kids as $kid ) {
					if ( ! empty( $kid['attrs']['url'] ) ) {
						$list[] = array( 'url' => $kid['attrs']['url'] );
					}
				}

				return $list ? array( array( 'kind' => 'social', 'networks' => $list ) ) : array();

			case 'core/latest-posts':
				return self::posts( 'post', isset( $a['postsToShow'] ) ? $a['postsToShow'] : 5 );

			case 'core/query':
				return self::posts( isset( $a['query']['postType'] ) ? $a['query']['postType'] : 'post', isset( $a['query']['perPage'] ) ? $a['query']['perPage'] : 6 );

			case 'core/shortcode':
			case 'core/html':
			case 'core/freeform':
				return Html::pieces( $html );

			case 'contact-form-7/contact-form-selector':
				return ! empty( $a['id'] ) ? array( array( 'kind' => 'shortcode', 'form' => 'form:cf7:' . (int) $a['id'] ) ) : array();

			case 'wpforms/form-selector':
				return ! empty( $a['formId'] ) ? array( array( 'kind' => 'shortcode', 'form' => 'form:wpforms:' . (int) $a['formId'] ) ) : array();
		}

		if ( $kids ) {
			$type  = isset( $a['layout']['type'] ) ? $a['layout']['type'] : '';
			$row   = preg_match( '#/(columns|rowlayout|row|grid|advanced-columns)$#', $name ) || ( 'uagb/container' === $name && isset( $a['directionDesktop'] ) && 0 === strpos( $a['directionDesktop'], 'row' ) ) || ( 'core/group' === $name && ( 'grid' === $type || ( 'flex' === $type && ( ! isset( $a['layout']['orientation'] ) || 'vertical' !== $a['layout']['orientation'] ) ) ) );
			$color = isset( $a['style']['color']['background'] ) ? $a['style']['color']['background'] : self::preset( isset( $a['backgroundColor'] ) ? $a['backgroundColor'] : '' );
			$width = isset( $a['width'] ) && is_scalar( $a['width'] ) && ( is_numeric( $a['width'] ) || '%' === substr( (string) $a['width'], -1 ) ) ? (float) $a['width'] : 0;

			return array( self::box( self::blocks( $kids ), $row ? 'row' : 'col', array( 'width' => $width, 'color' => is_string( $color ) ? $color : '' ) ) );
		}

		$left = Html::$left;
		$list = Html::pieces( $html );

		if ( ! $list && Html::$left === $left && \WP_Block_Type_Registry::get_instance()->get_registered( $name ) ) {
			// Drawn only when the page is shown.
			Html::leave( ucfirst( str_replace( array( '-', '_' ), ' ', (string) preg_replace( '#^.*/#', '', $name ) ) ) );
		}

		return $list;
	}

	/**
	 * Colour of the theme by its name.
	 *
	 * @param string $slug
	 * @return string
	 */
	private static function preset( $slug ) {
		if ( '' === $slug || ! function_exists( 'wp_get_global_settings' ) ) {
			return '';
		}

		foreach ( (array) wp_get_global_settings( array( 'color', 'palette' ) ) as $list ) {
			foreach ( is_array( $list ) ? $list : array() as $color ) {
				if ( isset( $color['slug'], $color['color'] ) && $color['slug'] === $slug ) {
					return $color['color'];
				}
			}
		}

		return '';
	}
}
