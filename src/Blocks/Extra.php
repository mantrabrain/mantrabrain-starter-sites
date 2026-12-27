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
	const COMPARE = 'blocklify-ai-compare';

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_filter( 'render_block_core/group', array( __CLASS__, 'compare' ) );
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

		// What the list of blocks shows of them.
		$examples = array(
			'countdown' => array( 'day' => gmdate( 'Y-m-d', time() + 12 * DAY_IN_SECONDS ), 'label' => __( 'The sale ends in', 'blocklify-ai' ) ),
			'map'       => array( 'address' => __( '12 Main Street, your town', 'blocklify-ai' ), 'height' => 260 ),
			'share'     => array( 'label' => __( 'Share this page', 'blocklify-ai' ) ),
			'contents'  => array( 'label' => __( 'On this page', 'blocklify-ai' ) ),
		);

		foreach (
			array(
				'countdown' => array( __( 'Countdown', 'blocklify-ai' ), __( 'Days, hours and minutes until something begins or ends.', 'blocklify-ai' ), 'clock', array( 'day' => $text, 'time' => $text, 'label' => $text, 'done' => $text, 'note' => $text, 'look' => $text, 'seconds' => array( 'type' => 'boolean', 'default' => false ), 'textAlign' => $text ), array( 'timer', 'sale', 'offer', 'event' ) ),
				'map'       => array( __( 'Map', 'blocklify-ai' ), __( 'Shows where you are. The map is loaded when a visitor opens it, not before.', 'blocklify-ai' ), 'location-alt', array( 'address' => $text, 'zoom' => array( 'type' => 'number', 'default' => 15 ), 'height' => array( 'type' => 'number', 'default' => 380 ), 'link' => $text ), array( 'google', 'address', 'location' ) ),
				'share'     => array( __( 'Share this page', 'blocklify-ai' ), __( 'Plain links to share the page. Nobody is followed.', 'blocklify-ai' ), 'share', array( 'label' => $text, 'to' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'default' => array( 'facebook', 'x', 'whatsapp', 'email' ) ), 'icons' => array( 'type' => 'boolean', 'default' => false ), 'textAlign' => $text ), array( 'social', 'facebook', 'whatsapp' ) ),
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
					'example'               => array( 'attributes' => (object) $examples[ $name ] ),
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
	 * The script that moves the line between two photos, only where there are some.
	 *
	 * @param string $html
	 * @return string
	 */
	public static function compare( $html ) {
		if ( preg_match( '/^\s*<div[^>]*\sclass="[^"]*(?<![\w-])bk-ba(?![\w-])/', $html ) ) {
			wp_enqueue_script( self::COMPARE, plugins_url( 'assets/compare.js', BLOCKLIFY_AI_FILE ), array(), BLOCKLIFY_AI_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		}

		return $html;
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
		$a    = (array) $a + array( 'day' => '', 'time' => '', 'label' => '', 'done' => '', 'look' => '', 'seconds' => false );
		$end  = preg_match( '/^\d{4}-\d\d-\d\d$/', $a['day'] ) ? date_create_immutable( $a['day'] . ' ' . ( preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $a['time'] ) ? $a['time'] : '00:00' ), wp_timezone() ) : false;
		$here = Library::is_marked() || ( defined( 'REST_REQUEST' ) && REST_REQUEST );

		if ( ! $end ) {
			return $here ? self::wrap( '<p>' . esc_html__( 'Choose a day in the settings of the countdown.', 'blocklify-ai' ) . '</p>', array( 'class' => 'bk-count' ) ) : '';
		}

		$left = $end->getTimestamp() - time();
		$done = '' !== $a['done'] ? '<p class="bk-count__done"' . ( $left > 0 ? ' hidden' : '' ) . '>' . wp_kses( $a['done'], 'data' ) . '</p>' : '';

		if ( $left <= 0 ) {
			return $done || ! $here ? ( $done ? self::wrap( $done, array( 'class' => 'bk-count' . self::side( $a ) ) ) : '' ) : self::wrap( '<p>' . esc_html__( 'This day is over, so visitors see nothing here.', 'blocklify-ai' ) . '</p>', array( 'class' => 'bk-count' ) );
		}

		wp_enqueue_script( self::SCRIPT );

		$parts = array( floor( $left / DAY_IN_SECONDS ), floor( $left / HOUR_IN_SECONDS ) % 24, floor( $left / MINUTE_IN_SECONDS ) % 60 );

		if ( $a['seconds'] ) {
			$parts[] = $left % 60;
		}

		$html  = '';

		foreach ( $parts as $i => $n ) {
			$html .= '<span><b>' . (int) $n . '</b> <small>' . esc_html( self::unit( $i, (int) $n ) ) . '</small></span> ';
		}

		return self::wrap(
			( '' !== $a['label'] ? '<p class="bk-count__label">' . wp_kses( $a['label'], 'data' ) . '</p>' : '' ) . '<div class="bk-count__time" role="timer">' . trim( $html ) . '</div>' . $done,
			array( 'class' => 'bk-count' . ( 'boxes' === $a['look'] ? ' is-boxes' : '' ) . self::side( $a ), 'data-until' => $end->format( 'c' ) )
		);
	}

	/**
	 * What stands below a number.
	 *
	 * @param int $i 0 days, 1 hours, 2 minutes, 3 seconds.
	 * @param int $n
	 * @return string
	 */
	private static function unit( $i, $n ) {
		switch ( $i ) {
			case 0:
				return _n( 'day', 'days', $n, 'blocklify-ai' );
			case 1:
				return _n( 'hour', 'hours', $n, 'blocklify-ai' );
			case 2:
				return _n( 'minute', 'minutes', $n, 'blocklify-ai' );
			default:
				return _n( 'second', 'seconds', $n, 'blocklify-ai' );
		}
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
			return Library::is_marked() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ? self::wrap( '<p>' . esc_html__( 'Write the address in the settings of the map.', 'blocklify-ai' ) . '</p>', array( 'class' => 'bk-map' ) ) : '';
		}

		$src    = 'https://maps.google.com/maps?q=' . rawurlencode( $address ) . '&z=' . max( 3, min( 20, (int) $a['zoom'] ) ) . '&output=embed';
		$height = max( 180, min( 900, (int) $a['height'] ) );
		/* translators: %s: address */
		$title = sprintf( __( 'Map: %s', 'blocklify-ai' ), $address );

		// A closed box loads no lazy frame. So no address of a visitor goes to Google before the click.
		return self::wrap(
			'<details style="--bk-high:' . $height . 'px"><summary><b>' . esc_html( $address ) . '</b><span class="is-shut">' . esc_html__( 'Show the map', 'blocklify-ai' ) . '</span><span class="is-open">' . esc_html__( 'Hide the map', 'blocklify-ai' ) . '</span><small>' . esc_html__( 'It is loaded from Google Maps.', 'blocklify-ai' ) . '</small></summary><iframe loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="' . esc_attr( $title ) . '" src="' . esc_url( $src ) . '"></iframe></details>'
			. '<p><a href="' . esc_url( self::map_url( $address ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Get directions', 'blocklify-ai' ) . '</a></p>',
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
		$a     = (array) $a + array( 'label' => '', 'to' => array( 'facebook', 'x', 'whatsapp', 'email' ), 'icons' => false );
		$post  = get_queried_object() instanceof \WP_Post ? get_queried_object() : get_post();
		$url   = $post ? get_permalink( $post ) : home_url( '/' );
		$title = $post ? wp_strip_all_tags( get_the_title( $post ) ) : get_bloginfo( 'name' );
		$html  = '';

		foreach ( array_intersect_key( self::networks(), array_flip( array_filter( (array) $a['to'], 'is_string' ) ) ) as $id => $row ) {
			$to    = str_replace( array( '{url}', '{title}' ), array( rawurlencode( $url ), rawurlencode( html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ) ) ), $row[1] );
			$html .= '<li><a href="' . esc_url( $to, array( 'https', 'mailto' ) ) . '"' . ( 'email' === $id ? '' : ' target="_blank" rel="noopener nofollow"' ) . ( $a['icons'] ? ' aria-label="' . esc_attr( $row[0] ) . '" title="' . esc_attr( $row[0] ) . '">' . self::sign( $id ) : '>' . esc_html( $row[0] ) ) . '</a></li>';
		}

		return $html ? self::wrap( ( '' !== $a['label'] ? '<p>' . wp_kses( $a['label'], 'data' ) . '</p>' : '' ) . '<ul>' . $html . '</ul>', array( 'class' => 'bk-share' . ( $a['icons'] ? ' is-icons' : '' ) . self::side( $a ) ) ) : '';
	}

	/**
	 * The sign of a network, from the social icons of WordPress.
	 *
	 * @param string $id
	 * @return string
	 */
	private static function sign( $id ) {
		if ( ! function_exists( 'block_core_social_link_get_icon' ) ) {
			return '';
		}

		return str_replace( '<svg ', '<svg fill="currentColor" ', (string) block_core_social_link_get_icon( 'email' === $id ? 'mail' : $id ) );
	}

	/*
	 * Contents of a page.
	 */

	/**
	 * The headings are known when the text of the page is drawn. Inside of it stands only a mark until then.
	 *
	 * @param array $a
	 * @return string
	 */
	public static function contents( $a ) {
		$a     = (array) $a + array( 'label' => '', 'deep' => false );
		$label = '' !== $a['label'] ? wp_kses( $a['label'], 'data' ) : esc_html__( 'On this page', 'blocklify-ai' );
		$deep  = $a['deep'] ? 3 : 2;
		$box   = static function ( $inner ) use ( $label ) {
			return self::wrap( '<p>' . $label . '</p>' . $inner, array( 'class' => 'bk-contents', 'aria-label' => wp_strip_all_tags( $label ) ), 'nav' );
		};

		// The block editor draws the real list itself; this is its picture in the list of blocks.
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return $box( '<ol><li>' . esc_html__( 'First heading', 'blocklify-ai' ) . '</li><li>' . esc_html__( 'Second heading', 'blocklify-ai' ) . '</li><li>' . esc_html__( 'Third heading', 'blocklify-ai' ) . '</li></ol>' );
		}
		if ( doing_filter( 'the_content' ) ) {
			return $box( "<!--bk:contents-$deep-->" );
		}

		// In a template, a part of it or a widget: about the page that is shown.
		$post = is_singular() ? get_queried_object() : null;

		if ( ! $post instanceof \WP_Post || post_password_required( $post ) || self::$is_reading ) {
			return '';
		}

		self::$is_reading = true;
		$html             = do_blocks( $post->post_content );
		self::$is_reading = false;
		self::$names      = true;
		$list             = self::headings( $html, $deep )[1];

		return $list ? $box( $list ) : '';
	}

	/**
	 * Whether the headings of the page need names although no contents stand in its text.
	 *
	 * @var bool
	 */
	private static $names      = false;
	private static $is_reading = false;

	/**
	 * Fill the contents, and give the headings names to jump to.
	 *
	 * @param string $html
	 * @return string
	 */
	public static function places( $html ) {
		if ( preg_match( '/<!--bk:contents-([23])-->/', $html, $m ) ) {
			list( $html, $list ) = self::headings( $html, (int) $m[1] );

			// A box without a list would only be in the way.
			return $list
				? preg_replace( '/<!--bk:contents-[23]-->/', strtr( $list, array( '\\' => '\\\\', '$' => '\\$' ) ), $html )
				: preg_replace( '~<nav\b[^>]*\bbk-contents\b[^>]*>(?:(?!</nav>).)*<!--bk:contents-[23]-->\s*</nav>~s', '', $html );
		}

		return ( self::$names || self::is_in_widget() ) && is_singular() && get_the_ID() === get_queried_object_id() ? self::headings( $html, 3 )[0] : $html;
	}

	/**
	 * A widget may be drawn after the text whose headings it names.
	 *
	 * @return bool
	 */
	private static function is_in_widget() {
		static $is = null;

		if ( null === $is ) {
			$widgets = \Blocklify\Core\Settings::loaded( 'widget_block' );
			$is      = is_array( $widgets ) && false !== strpos( (string) wp_json_encode( array_column( array_filter( $widgets, 'is_array' ), 'content' ), JSON_UNESCAPED_SLASHES ), 'wp:blocklify-ai/contents' );
		}

		return $is;
	}

	/**
	 * Names for the headings, and the list of them.
	 *
	 * @param string $html
	 * @param int    $deep 2 or 3.
	 * @return string[] HTML, list.
	 */
	private static function headings( $html, $deep ) {
		$list = array();
		$used = array();
		$html = (string) preg_replace_callback(
			'~<h([23])\b([^>]*)>(.*?)</h\1>~s',
			static function ( $h ) use ( &$list, &$used, $deep ) {
				$text = trim( wp_strip_all_tags( $h[3] ) );

				if ( '' === $text ) {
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

				if ( $h[1] <= $deep ) {
					$link = '<a href="#' . esc_attr( $name ) . '">' . esc_html( html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) ) . '</a>';

					if ( '3' === $h[1] && $list ) {
						$list[ count( $list ) - 1 ][1] .= "<li>$link</li>";
					} else {
						$list[] = array( $link, '' );
					}
				}

				return "<h$h[1]$h[2]>$h[3]</h$h[1]>";
			},
			$html
		);
		$rows = '';

		foreach ( $list as $row ) {
			$rows .= '<li>' . $row[0] . ( $row[1] ? '<ul>' . $row[1] . '</ul>' : '' ) . '</li>';
		}

		return array( $html, $rows ? "<ol>$rows</ol>" : '' );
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
