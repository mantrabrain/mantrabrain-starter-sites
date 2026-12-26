<?php
/**
 * Small blocks that WordPress itself does not have: a countdown, a map, buttons to share a page, and its contents.
 *
 * They need no script to say what they say, and nothing is loaded from others before a visitor asks for it. Without the
 * plugin the countdown shows its day and the map a link.
 *
 * @package Blocklify
 */

namespace Blocklify\Blocks;

use Blocklify\Lists\Block as ListBlock;
use Blocklify\Patterns\Library;

defined( 'ABSPATH' ) || exit;

/**
 * Extra class.
 */
final class Extra {

	const STYLE  = 'blocklify-ai-extra';
	const SCRIPT = 'blocklify-ai-countdown';

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * The blocks. Their settings are in assets/blocks.js.
	 */
	public static function register() {
		wp_register_style( self::STYLE, false, array(), BLOCKLIFY_AI_VERSION );
		wp_add_inline_style( self::STYLE, ListBlock::read_css( 'extra.css' ) );
		wp_register_script( self::SCRIPT, plugins_url( 'assets/countdown.js', BLOCKLIFY_AI_FILE ), array(), BLOCKLIFY_AI_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );

		$text = array( 'type' => 'string', 'default' => '' );
		$own  = array( 'html' => false, 'align' => array( 'wide', 'full' ), 'color' => array( 'background' => false, 'text' => true ), 'spacing' => array( 'margin' => true ), 'typography' => array( 'fontSize' => true ) );

		foreach (
			array(
				'countdown' => array( __( 'Countdown', 'blocklify-ai' ), __( 'Days, hours and minutes until something begins or ends.', 'blocklify-ai' ), 'clock', array( 'day' => $text, 'time' => $text, 'label' => $text, 'done' => $text, 'note' => $text, 'textAlign' => $text ), array( 'timer', 'sale', 'offer', 'event' ) ),
				'map'       => array( __( 'Map', 'blocklify-ai' ), __( 'Shows where you are. The map is loaded when a visitor opens it, not before.', 'blocklify-ai' ), 'location-alt', array( 'address' => $text, 'zoom' => array( 'type' => 'number', 'default' => 15 ), 'height' => array( 'type' => 'number', 'default' => 380 ), 'link' => $text ), array( 'google', 'address', 'location' ) ),
				'share'     => array( __( 'Share this page', 'blocklify-ai' ), __( 'Plain links to share the page. Nobody is followed.', 'blocklify-ai' ), 'share', array( 'label' => $text, 'to' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'default' => array( 'facebook', 'x', 'whatsapp', 'email' ) ), 'textAlign' => $text ), array( 'social', 'facebook', 'whatsapp' ) ),
				'contents'  => array( __( 'Contents of the page', 'blocklify-ai' ), __( 'Links to the headings of a long page or article.', 'blocklify-ai' ), 'editor-ol', array( 'label' => $text, 'deep' => array( 'type' => 'boolean', 'default' => false ) ), array( 'toc', 'table of contents', 'jump' ) ),
			) as $name => $block
		) {
			register_block_type(
				'blocklify-ai/' . $name,
				array(
					'api_version'           => 3,
					'title'                 => $block[0],
					'description'           => $block[1],
					'icon'                  => $block[2],
					'category'              => Group::SLUG,
					'keywords'              => $block[4],
					'attributes'            => $block[3],
					'supports'              => $own,
					'style_handles'         => array( self::STYLE ),
					'editor_script_handles' => array( Group::SCRIPT ),
					'render_callback'       => array( __CLASS__, $name ),
				)
			);
		}

		add_filter( 'the_content', array( __CLASS__, 'places' ), 12 );
	}

	/**
	 * The box around a block, with what the editor has set for it.
	 *
	 * @param string $html
	 * @param array  $more Attributes.
	 * @param string $tag
	 * @return string
	 */
	private static function wrap( $html, $more, $tag = 'div' ) {
		// The studio draws these without a block around them.
		$attrs = \WP_Block_Supports::$block_to_render ? get_block_wrapper_attributes( $more ) : implode( ' ', array_map( static function ( $name, $value ) {
			return $name . '="' . esc_attr( $value ) . '"';
		}, array_keys( $more ), $more ) );

		return "<$tag $attrs>$html</$tag>";
	}

	/**
	 * @param array $a
	 * @return string
	 */
	private static function side( $a ) {
		return isset( $a['textAlign'] ) && in_array( $a['textAlign'], array( 'left', 'center', 'right' ), true ) ? ' has-text-align-' . $a['textAlign'] : '';
	}

	/*
	 * Countdown.
	 */

	/**
	 * What somebody without the plugin reads.
	 *
	 * @param string $day
	 * @param string $label
	 * @return string
	 */
	public static function note( $day, $label = '' ) {
		$time = $day ? strtotime( $day . ' 12:00:00 UTC' ) : false;

		return trim( $label . ( $time ? ' ' . wp_date( get_option( 'date_format' ), $time, new \DateTimeZone( 'UTC' ) ) : '' ) );
	}

	/**
	 * @param array $a
	 * @return string
	 */
	public static function countdown( $a ) {
		$a    = (array) $a + array( 'day' => '', 'time' => '', 'label' => '', 'done' => '' );
		$end  = preg_match( '/^\d{4}-\d\d-\d\d$/', $a['day'] ) ? date_create_immutable( $a['day'] . ' ' . ( preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $a['time'] ) ? $a['time'] : '00:00' ), wp_timezone() ) : false;
		$here = Library::is_marked() || ( defined( 'REST_REQUEST' ) && REST_REQUEST );

		if ( ! $end ) {
			return $here ? self::wrap( '<p>' . esc_html__( 'Choose a day in the panel.', 'blocklify-ai' ) . '</p>', array( 'class' => 'bk-count' ) ) : '';
		}

		$left = $end->getTimestamp() - time();
		$done = '' !== $a['done'] ? '<p class="bk-count__done"' . ( $left > 0 ? ' hidden' : '' ) . '>' . wp_kses( $a['done'], 'data' ) . '</p>' : '';

		if ( $left <= 0 ) {
			return $done || ! $here ? ( $done ? self::wrap( $done, array( 'class' => 'bk-count' . self::side( $a ) ) ) : '' ) : self::wrap( '<p>' . esc_html__( 'This day is over, so visitors see nothing here.', 'blocklify-ai' ) . '</p>', array( 'class' => 'bk-count' ) );
		}

		wp_enqueue_script( self::SCRIPT );

		$parts = array(
			array( floor( $left / DAY_IN_SECONDS ), __( 'days', 'blocklify-ai' ) ),
			array( floor( $left / HOUR_IN_SECONDS ) % 24, __( 'hours', 'blocklify-ai' ) ),
			array( floor( $left / MINUTE_IN_SECONDS ) % 60, __( 'minutes', 'blocklify-ai' ) ),
		);
		$html  = '';

		foreach ( $parts as $part ) {
			$html .= '<span><b>' . (int) $part[0] . '</b> <small>' . esc_html( $part[1] ) . '</small></span> ';
		}

		return self::wrap(
			( '' !== $a['label'] ? '<p class="bk-count__label">' . wp_kses( $a['label'], 'data' ) . '</p>' : '' ) . '<div class="bk-count__time" role="timer">' . trim( $html ) . '</div>' . $done,
			array( 'class' => 'bk-count' . self::side( $a ), 'data-until' => $end->format( 'c' ) )
		);
	}

	/*
	 * Map.
	 */

	/**
	 * @param string $address
	 * @return string
	 */
	public static function map_url( $address ) {
		return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( str_replace( '<br>', ' ', $address ) ) ) ) );
	}

	/**
	 * @param array $a
	 * @return string
	 */
	public static function map( $a ) {
		$a       = (array) $a + array( 'address' => '', 'zoom' => 15, 'height' => 380 );
		$address = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( str_replace( array( '<br>', "\n" ), ' ', $a['address'] ) ) ) );

		if ( '' === $address ) {
			return Library::is_marked() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ? self::wrap( '<p>' . esc_html__( 'Write the address in the panel.', 'blocklify-ai' ) . '</p>', array( 'class' => 'bk-map' ) ) : '';
		}

		$src    = 'https://maps.google.com/maps?q=' . rawurlencode( $address ) . '&z=' . max( 3, min( 20, (int) $a['zoom'] ) ) . '&output=embed';
		$height = max( 180, min( 900, (int) $a['height'] ) );
		/* translators: %s: address */
		$title = sprintf( __( 'Map: %s', 'blocklify-ai' ), $address );

		// A closed box loads no lazy frame. So no address of a visitor goes to Google before the click.
		return self::wrap(
			'<details style="--bk-high:' . $height . 'px"><summary><b>' . esc_html( $address ) . '</b><span>' . esc_html__( 'Show the map', 'blocklify-ai' ) . '</span><small>' . esc_html__( 'It is loaded from Google Maps.', 'blocklify-ai' ) . '</small></summary><iframe loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="' . esc_attr( $title ) . '" src="' . esc_url( $src ) . '"></iframe></details>'
			. '<p><a href="' . esc_url( self::map_url( $address ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Plan the way there', 'blocklify-ai' ) . '</a></p>',
			array( 'class' => 'bk-map' )
		);
	}

	/*
	 * Share.
	 */

	/**
	 * @return array[] name, address with {url} and {title}.
	 */
	public static function networks() {
		return array(
			'facebook'  => array( 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u={url}' ),
			'x'         => array( 'X', 'https://x.com/intent/post?url={url}&text={title}' ),
			'linkedin'  => array( 'LinkedIn', 'https://www.linkedin.com/sharing/share-offsite/?url={url}' ),
			'whatsapp'  => array( 'WhatsApp', 'https://wa.me/?text={title}%20{url}' ),
			'telegram'  => array( 'Telegram', 'https://t.me/share/url?url={url}&text={title}' ),
			'pinterest' => array( 'Pinterest', 'https://www.pinterest.com/pin/create/button/?url={url}&description={title}' ),
			'reddit'    => array( 'Reddit', 'https://www.reddit.com/submit?url={url}&title={title}' ),
			'email'     => array( __( 'Email', 'blocklify-ai' ), 'mailto:?subject={title}&body={url}' ),
		);
	}

	/**
	 * @param array $a
	 * @return string
	 */
	public static function share( $a ) {
		$a     = (array) $a + array( 'label' => '', 'to' => array( 'facebook', 'x', 'whatsapp', 'email' ) );
		$post  = get_queried_object() instanceof \WP_Post ? get_queried_object() : get_post();
		$url   = $post ? get_permalink( $post ) : home_url( '/' );
		$title = $post ? wp_strip_all_tags( get_the_title( $post ) ) : get_bloginfo( 'name' );
		$html  = '';

		foreach ( array_intersect_key( self::networks(), array_flip( array_filter( (array) $a['to'], 'is_string' ) ) ) as $id => $row ) {
			$to    = str_replace( array( '{url}', '{title}' ), array( rawurlencode( $url ), rawurlencode( html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ) ) ), $row[1] );
			$html .= '<li><a href="' . esc_url( $to, array( 'https', 'mailto' ) ) . '"' . ( 'email' === $id ? '' : ' target="_blank" rel="noopener nofollow"' ) . '>' . esc_html( $row[0] ) . '</a></li>';
		}

		return $html ? self::wrap( ( '' !== $a['label'] ? '<p>' . wp_kses( $a['label'], 'data' ) . '</p>' : '' ) . '<ul>' . $html . '</ul>', array( 'class' => 'bk-share' . self::side( $a ) ) ) : '';
	}

	/*
	 * Contents of a page.
	 */

	/**
	 * Only a mark: the headings are known when the whole page is drawn.
	 *
	 * @param array $a
	 * @return string
	 */
	public static function contents( $a ) {
		$a     = (array) $a + array( 'label' => '', 'deep' => false );
		$label = '' !== $a['label'] ? wp_kses( $a['label'], 'data' ) : esc_html__( 'On this page', 'blocklify-ai' );

		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return self::wrap( '<p>' . $label . '</p><ol><li>' . esc_html__( 'The headings of the page stand here.', 'blocklify-ai' ) . '</li></ol>', array( 'class' => 'bk-contents' ) );
		}

		return self::wrap( '<p>' . $label . '</p><!--bk:contents-' . ( $a['deep'] ? 3 : 2 ) . '-->', array( 'class' => 'bk-contents', 'aria-label' => wp_strip_all_tags( $label ) ), 'nav' );
	}

	/**
	 * Fill the contents, and give the headings names to jump to.
	 *
	 * @param string $html
	 * @return string
	 */
	public static function places( $html ) {
		if ( false === strpos( $html, '<!--bk:contents-' ) || ! preg_match( '/<!--bk:contents-([23])-->/', $html, $m ) ) {
			return $html;
		}

		$list = '';
		$used = array();
		$html = preg_replace_callback(
			'~<h([23])\b([^>]*)>(.*?)</h\1>~s',
			static function ( $h ) use ( &$list, &$used, $m ) {
				$text = trim( wp_strip_all_tags( $h[3] ) );

				if ( '' === $text || $h[1] > $m[1] ) {
					return $h[0];
				}

				if ( preg_match( '/\sid="([^"]+)"/', $h[2], $id ) ) {
					$name = $id[1];
				} else {
					$base = sanitize_title( $text );
					$base = $base ? $base : 'part';
					$name = $base;
					for ( $i = 2; isset( $used[ $name ] ); $i++ ) {
						$name = $base . '-' . $i;
					}
					$h[2] .= ' id="' . esc_attr( $name ) . '"';
				}
				$used[ $name ] = true;
				$list         .= '<li' . ( '3' === $h[1] ? ' class="is-inner"' : '' ) . '><a href="#' . esc_attr( $name ) . '">' . esc_html( html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) ) . '</a></li>';

				return "<h$h[1]$h[2]>$h[3]</h$h[1]>";
			},
			$html
		);

		return preg_replace( '/<!--bk:contents-[23]-->/', $list ? '<ol>' . str_replace( array( '\\', '$' ), array( '\\\\', '\\$' ), $list ) . '</ol>' : '', $html );
	}

	/**
	 * What a page saves for one of these blocks.
	 *
	 * @param string $name
	 * @param array  $attrs
	 * @return string
	 */
	public static function markup( $name, $attrs ) {
		$attrs = array_filter( $attrs );
		$html  = '';

		if ( 'countdown' === $name && ! empty( $attrs['note'] ) ) {
			$html = '<p>' . esc_html( $attrs['note'] ) . '</p>';
		} elseif ( 'map' === $name && ! empty( $attrs['link'] ) ) {
			$html = '<p><a href="' . esc_url( $attrs['link'] ) . '">' . esc_html( $attrs['address'] ) . '</a></p>';
		}

		return '<!-- wp:blocklify-ai/' . $name . ' ' . ( $attrs ? serialize_block_attributes( $attrs ) . ' ' : '' ) . ( $html ? "-->\n$html\n<!-- /wp:blocklify-ai/$name -->\n\n" : "/-->\n\n" );
	}
}
