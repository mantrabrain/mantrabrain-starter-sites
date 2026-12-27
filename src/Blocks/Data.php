<?php
/**
 * Dynamic data: values that WordPress fills in when a page is read. Facts about the business, the date, what an entry says
 * about itself, its own fields, and the name of who is logged in.
 *
 * They stand in two places. A whole text, link or picture is bound with the block bindings of WordPress. A word inside a
 * sentence is a span with the name of the value; without the plugin the word stays that was there last.
 *
 * @package Blocklify
 */

namespace Blocklify\Blocks;

use Blocklify\Core\Access;
use Blocklify\News\Types;
use Blocklify\Patterns\Library;

defined( 'ABSPATH' ) || exit;

/**
 * Data class.
 */
final class Data {

	const SOURCE = 'blocklify-ai/data';
	const WORD   = 'data-bk-data=';

	/**
	 * Words the studio knows as {year} and the like.
	 */
	const TOKENS = array( 'year' => 'site:year', 'today' => 'site:today', 'visitor' => 'visitor:name' );

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'post_updated', array( __CLASS__, 'allow' ), 10, 3 );
		add_action( 'save_post', array( __CLASS__, 'allow_new' ), 10, 3 );
		add_filter( 'render_block', array( __CLASS__, 'words' ), 9, 2 );
		add_filter( 'render_block', array( __CLASS__, 'without_empty' ), 10, 2 );
	}

	/**
	 * The source for bindings.
	 */
	public static function register() {
		register_block_bindings_source(
			self::SOURCE,
			array( 'label' => __( 'Dynamic data', 'mantrabrain-starter-sites' ), 'get_value_callback' => array( __CLASS__, 'bound' ), 'uses_context' => array( 'postId', 'postType' ) )
		);
	}

	/**
	 * Everything that can be chosen: value, label, group, what it is (text, url or image).
	 *
	 * @return array[]
	 */
	public static function choices() {
		$entry    = __( 'This page or entry', 'mantrabrain-starter-sites' );
		$business = __( 'Your business', 'mantrabrain-starter-sites' );
		$site     = __( 'Date and visitor', 'mantrabrain-starter-sites' );
		$names    = Library::fact_labels();
		$list     = array();

		foreach ( array( 'name', 'tagline', 'phone', 'email', 'address', 'hours' ) as $fact ) {
			$list[] = array( 'fact:' . $fact, $names[ $fact ], $business, 'text' );
		}

		return array_merge(
			$list,
			array(
				array( 'fact:call', __( 'Link that calls you', 'mantrabrain-starter-sites' ), $business, 'url' ),
				array( 'fact:write', __( 'Link that writes you an email', 'mantrabrain-starter-sites' ), $business, 'url' ),
				array( 'entry:title', __( 'Title', 'mantrabrain-starter-sites' ), $entry, 'text' ),
				array( 'entry:excerpt', __( 'Short text', 'mantrabrain-starter-sites' ), $entry, 'text' ),
				array( 'entry:date', __( 'Date', 'mantrabrain-starter-sites' ), $entry, 'text' ),
				array( 'entry:changed', __( 'Last changed', 'mantrabrain-starter-sites' ), $entry, 'text' ),
				array( 'entry:author', __( 'Author', 'mantrabrain-starter-sites' ), $entry, 'text' ),
				array( 'entry:groups', __( 'Categories', 'mantrabrain-starter-sites' ), $entry, 'text' ),
				array( 'entry:reading', __( 'Minutes to read', 'mantrabrain-starter-sites' ), $entry, 'text' ),
				array( 'entry:link', __( 'Link to the entry', 'mantrabrain-starter-sites' ), $entry, 'url' ),
				array( 'entry:photo', __( 'Photo of the entry', 'mantrabrain-starter-sites' ), $entry, 'image' ),
				array( 'entry:price', __( 'Price of the product', 'mantrabrain-starter-sites' ), $entry, 'text' ),
				array( 'entry:stock', __( 'Whether the product is in stock', 'mantrabrain-starter-sites' ), $entry, 'text' ),
				array( 'entry:sku', __( 'Number of the product (SKU)', 'mantrabrain-starter-sites' ), $entry, 'text' ),
				array( 'site:year', __( 'This year', 'mantrabrain-starter-sites' ), $site, 'text' ),
				array( 'site:today', __( 'Today', 'mantrabrain-starter-sites' ), $site, 'text' ),
				array( 'visitor:name', __( 'Name of who is logged in', 'mantrabrain-starter-sites' ), $site, 'text' ),
			)
		);
	}

	/**
	 * @param mixed $key
	 * @return string
	 */
	public static function clean( $key ) {
		if ( ! is_string( $key ) || ! strpos( $key, ':' ) ) {
			return '';
		}

		list( $group, $name ) = explode( ':', $key, 2 );

		if ( 'field' === $group ) {
			return Types::clean_key( $name ) ? $key : '';
		}

		$known = array(
			'fact'    => array( 'name', 'tagline', 'phone', 'email', 'address', 'hours', 'call', 'write' ),
			'entry'   => array( 'title', 'excerpt', 'date', 'changed', 'author', 'groups', 'reading', 'link', 'photo', 'price', 'stock', 'sku' ),
			'site'    => array( 'year', 'today' ),
			'visitor' => array( 'name' ),
		);

		return isset( $known[ $group ] ) && in_array( $name, $known[ $group ], true ) ? $key : '';
	}

	/**
	 * What a value says now, without HTML.
	 *
	 * @param string $key
	 * @param int    $id Entry.
	 * @return string
	 */
	public static function value( $key, $id = 0 ) {
		$key = self::clean( $key );

		if ( ! $key ) {
			return '';
		}

		list( $group, $name ) = explode( ':', $key, 2 );

		switch ( $group ) {
			case 'fact':
				$facts = Types::facts();
				$from  = array( 'call' => 'phone', 'write' => 'email' );
				$fact  = isset( $from[ $name ] ) ? $from[ $name ] : $name;
				$text  = isset( $facts[ $fact ] ) ? trim( (string) $facts[ $fact ] ) : '';

				if ( '' !== $text && 'call' === $name ) {
					return 'tel:' . \Blocklify\Lists\Values::dial( $text );
				}

				return '' !== $text && 'write' === $name ? 'mailto:' . sanitize_email( $text ) : $text;

			case 'site':
				return (string) wp_date( 'year' === $name ? 'Y' : get_option( 'date_format' ) );

			case 'visitor':
				$user = wp_get_current_user();

				// People choose this name themselves, so it must not be able to call a shortcode.
				return $user->exists() ? strtr( (string) ( $user->first_name ? $user->first_name : $user->display_name ), '[]', '()' ) : '';
		}

		$post = $id ? get_post( $id ) : null;

		if ( ! $post || post_password_required( $post ) || ( ! is_post_publicly_viewable( $post ) && ! current_user_can( 'read_post', $post->ID ) ) ) {
			return '';
		}

		return 'field' === $group ? Types::field( $name, $post->ID ) : self::entry( $name, $post );
	}

	/**
	 * @param string   $name
	 * @param \WP_Post $post
	 * @return string
	 */
	private static function entry( $name, $post ) {
		switch ( $name ) {
			case 'title':
				return self::plain( get_the_title( $post ) );
			case 'excerpt':
				return self::plain( $post->post_excerpt ? $post->post_excerpt : self::opening( $post ) );
			case 'date':
				return (string) get_the_date( '', $post );
			case 'changed':
				return (string) get_the_modified_date( '', $post );
			case 'author':
				return (string) get_the_author_meta( 'display_name', (int) $post->post_author );
			case 'link':
				return (string) get_permalink( $post );
			case 'photo':
				return (string) get_the_post_thumbnail_url( $post, 'large' );
			case 'reading':
				$words = preg_match_all( '/[\p{L}\p{M}\p{N}]+/u', wp_strip_all_tags( $post->post_content ) );

				return (string) max( 1, (int) round( $words / 220 ) );
			case 'price':
			case 'stock':
			case 'sku':
				return self::product( $name, $post );
			case 'groups':
				foreach ( get_object_taxonomies( $post->post_type, 'objects' ) as $tax ) {
					if ( $tax->public && $tax->hierarchical ) {
						$terms = get_the_terms( $post, $tax->name );

						return is_array( $terms ) ? self::plain( implode( ', ', wp_list_pluck( $terms, 'name' ) ) ) : '';
					}
				}
		}

		return '';
	}

	/**
	 * The first words of an entry. WordPress draws its paragraphs for this, and one of them may be the very one that asks for
	 * the first words; that one stays empty.
	 *
	 * @param \WP_Post $post
	 * @return string
	 */
	private static function opening( $post ) {
		static $busy = array();

		if ( isset( $busy[ $post->ID ] ) ) {
			return '';
		}

		$busy[ $post->ID ] = true;
		$text              = wp_trim_words( excerpt_remove_blocks( strip_shortcodes( $post->post_content ) ), 30, ' …' );
		unset( $busy[ $post->ID ] );

		return $text;
	}

	/**
	 * What WooCommerce knows about a product, written the way the shop writes it.
	 *
	 * @param string   $name
	 * @param \WP_Post $post
	 * @return string
	 */
	private static function product( $name, $post ) {
		$product = 'product' === $post->post_type && function_exists( 'wc_get_product' ) ? wc_get_product( $post ) : null;

		if ( ! $product ) {
			return '';
		}
		if ( 'sku' === $name ) {
			return (string) $product->get_sku();
		}
		if ( 'price' === $name ) {
			// Without the old price and the words for screen readers.
			return self::plain( $product->is_type( 'variable' ) || $product->is_type( 'grouped' ) ? preg_replace( '/<span class="screen-reader-text">.*?<\/span>/s', '', $product->get_price_html() ) : ( '' === $product->get_price() ? '' : wc_price( wc_get_price_to_display( $product ) ) . $product->get_price_suffix() ) );
		}

		$text = wc_get_stock_html( $product );

		return $text ? self::plain( $text ) : ( $product->is_in_stock() ? __( 'In stock', 'mantrabrain-starter-sites' ) : __( 'Out of stock', 'mantrabrain-starter-sites' ) );
	}

	/**
	 * @param string $text
	 * @return string
	 */
	private static function plain( $text ) {
		return trim( html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' ) );
	}

	/**
	 * For the bindings of WordPress.
	 *
	 * @param array     $args  key, before, after, other (what stands there when there is no value).
	 * @param \WP_Block $block
	 * @param string    $name  Attribute.
	 * @return string|null
	 */
	public static function bound( $args, $block, $name = 'content' ) {
		$key   = self::clean( isset( $args['key'] ) ? $args['key'] : '' );
		$value = self::value( $key, isset( $block->context['postId'] ) ? (int) $block->context['postId'] : (int) get_the_ID() );

		if ( 'url' === $name ) {
			return '' === $value ? '' : esc_url_raw( $value );
		}
		if ( ! in_array( $name, array( 'content', 'text' ), true ) ) {
			return $value;
		}

		$say = static function ( $part ) use ( $args ) {
			return isset( $args[ $part ] ) && is_string( $args[ $part ] ) ? wp_kses( $args[ $part ], 'data' ) : '';
		};

		return '' === $value ? $say( 'other' ) : $say( 'before' ) . nl2br( esc_html( $value ), false ) . $say( 'after' );
	}

	/**
	 * A word inside a sentence.
	 *
	 * @param string $key
	 * @param string $now
	 * @return string
	 */
	public static function span( $key, $now ) {
		return '<span class="bk-data" ' . self::WORD . '"' . esc_attr( $key ) . '">' . esc_html( $now ) . '</span>';
	}

	/**
	 * Fill the words, in the block they stand in.
	 *
	 * @param string $html
	 * @param array  $block
	 * @return string
	 */
	public static function words( $html, $block ) {
		if ( empty( $block['innerHTML'] ) || false === strpos( $block['innerHTML'], self::WORD ) ) {
			return $html;
		}

		return self::fill( $html );
	}

	/**
	 * Fill the words in finished HTML. Header, footer and announcement are drawn once and kept.
	 *
	 * @param string $html
	 * @return string
	 */
	public static function fill( $html ) {
		if ( false === strpos( $html, self::WORD ) ) {
			return $html;
		}

		return (string) preg_replace_callback(
			'/(\s*)<span\b([^>]*\s' . self::WORD . '"([^"]+)"[^>]*)>(.*?)<\/span>/s',
			static function ( $m ) {
				$key   = html_entity_decode( $m[3], ENT_QUOTES, 'UTF-8' );
				$value = self::value( $key, (int) get_the_ID() );

				if ( '' === $value ) {
					// "Hello, how are you" needs no space before the comma when there is no name.
					return preg_match( '/\sdata-bk-other="([^"]*)"/', $m[2], $other ) && '' !== $other[1] ? $m[1] . $other[1] : '';
				}

				return $m[1] . nl2br( esc_html( $value ), false );
			},
			$html
		);
	}

	/**
	 * An entry without this value shows no empty line, no broken picture and no button to nowhere.
	 *
	 * @param string $html
	 * @param array  $block
	 * @return string
	 */
	public static function without_empty( $html, $block ) {
		$binds = isset( $block['attrs']['metadata']['bindings'] ) ? (array) $block['attrs']['metadata']['bindings'] : array();
		$ours  = array();

		foreach ( $binds as $name => $row ) {
			if ( isset( $row['source'] ) && self::SOURCE === $row['source'] ) {
				$ours[ $name ] = true;
			}
		}

		if ( ! $ours ) {
			return $html;
		}
		if ( ( isset( $ours['content'] ) || isset( $ours['text'] ) ) && '' === trim( wp_strip_all_tags( $html ) ) ) {
			return '';
		}
		if ( isset( $ours['url'] ) ) {
			$tag = new \WP_HTML_Tag_Processor( $html );

			if ( ! $tag->next_tag( 'core/image' === $block['blockName'] ? 'img' : 'a' ) || ! $tag->get_attribute( 'core/image' === $block['blockName'] ? 'src' : 'href' ) ) {
				return '';
			}

			// The photo of an entry brings its description along.
			if ( 'core/image' === $block['blockName'] && 'entry:photo' === ( isset( $binds['url']['args']['key'] ) ? $binds['url']['args']['key'] : '' ) && ! $tag->get_attribute( 'alt' ) ) {
				$alt = get_post_meta( (int) get_post_thumbnail_id( (int) get_the_ID() ), '_wp_attachment_image_alt', true );

				if ( is_string( $alt ) && '' !== $alt ) {
					$tag->set_attribute( 'alt', $alt );
					return $tag->get_updated_html();
				}
			}

			return $html;
		}

		return $html;
	}

	/**
	 * Somebody who may build websites has chosen these fields for visitors. Everybody else who writes on this site cannot
	 * show what others have kept in the fields of an entry. Only what this person has added counts: whoever publishes the post
	 * of somebody else has not chosen the fields that stand in it.
	 *
	 * @param int           $id
	 * @param \WP_Post      $post
	 * @param \WP_Post|null $before As it was before.
	 */
	public static function allow( $id, $post = null, $before = null ) {
		if ( ! $post instanceof \WP_Post || false === strpos( $post->post_content, 'field:' ) || ! Access::build() || ! current_user_can( 'edit_others_posts' ) ) {
			return;
		}

		$found = self::fields_in( $post->post_content );

		if ( $before instanceof \WP_Post ) {
			$found = array_diff( $found, self::fields_in( $before->post_content ) );
		}

		$known = (array) get_option( Types::OPTION, array() );
		$all   = array_values( array_unique( array_merge( $known, $found ) ) );

		if ( count( $all ) > count( $known ) ) {
			update_option( Types::OPTION, $all );
		}
	}

	/**
	 * @param int      $id
	 * @param \WP_Post $post
	 * @param bool     $update
	 */
	public static function allow_new( $id, $post, $update ) {
		// WordPress keeps the last version of the post of somebody else as a new entry, too.
		if ( ! $update && 'revision' !== $post->post_type ) {
			self::allow( $id, $post );
		}
	}

	/**
	 * Custom fields that stand in a text.
	 *
	 * @param string $text
	 * @return string[]
	 */
	private static function fields_in( $text ) {
		if ( false === strpos( $text, 'field:' ) ) {
			return array();
		}

		$found = array();
		$walk  = static function ( $blocks ) use ( &$walk, &$found ) {
			foreach ( $blocks as $block ) {
				foreach ( isset( $block['attrs']['metadata']['bindings'] ) ? (array) $block['attrs']['metadata']['bindings'] : array() as $row ) {
					if ( isset( $row['source'], $row['args']['key'] ) && self::SOURCE === $row['source'] ) {
						$found[] = $row['args']['key'];
					}
				}
				if ( preg_match_all( '/\s' . self::WORD . '"([^"]+)"/', $block['innerHTML'], $m ) ) {
					$found = array_merge(
						$found,
						array_map(
							static function ( $key ) {
								return html_entity_decode( $key, ENT_QUOTES, 'UTF-8' );
							},
							$m[1]
						)
					);
				}
				$walk( $block['innerBlocks'] );
			}
		};
		$walk( parse_blocks( $text ) );

		$fields = array();

		foreach ( $found as $key ) {
			if ( is_string( $key ) && 0 === strpos( $key, 'field:' ) && self::clean( $key ) ) {
				$fields[] = substr( $key, 6 );
			}
		}

		return array_unique( $fields );
	}
}
