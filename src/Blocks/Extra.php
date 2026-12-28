<?php
/**
 * Small blocks that WordPress itself does not have: a countdown, a map, buttons to share a page, its contents, the way to it,
 * and a window that a button opens.
 *
 * They need no script to say what they say, and nothing is loaded from others before a visitor asks for it. Without the
 * plugin the countdown shows its day, the map a link and the video its photo with a link.
 *
 * @package Mantrio
 */

namespace Mantrio\Blocks;

use Mantrio\Lists\Block as ListBlock;
use Mantrio\Patterns\Library;

defined( 'ABSPATH' ) || exit;

/**
 * Extra class.
 */
final class Extra {

	const STYLE  = 'mantrio-extra';
	const SCRIPT = 'mantrio-countdown';
	const COMPARE = 'mantrio-compare';

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_filter( 'render_block_core/group', array( __CLASS__, 'compare' ) );
		add_filter( 'render_block_core/paragraph', array( __CLASS__, 'stars' ) );
		add_filter( 'render_block_core/paragraph', array( \Mantrio\Patterns\Glue::class, 'mail' ) );
	}

	/**
	 * The blocks. Their settings are in assets/blocks.js.
	 */
	public static function register() {
		wp_register_style( self::STYLE, false, array(), MANTRIO_VERSION );
		wp_add_inline_style( self::STYLE, ListBlock::read_css( 'extra.css' ) );
		wp_register_script( self::SCRIPT, plugins_url( 'assets/countdown.js', MANTRIO_FILE ), array(), MANTRIO_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );

		Group::block(
			'countdown',
			array(
				'icon'            => 'clock',
				'example'         => array( 'attributes' => (object) array( 'day' => gmdate( 'Y-m-d', time() + 12 * DAY_IN_SECONDS ), 'label' => __( 'The sale ends in', 'mantrabrain-starter-sites' ) ) ),
				'render_callback' => array( __CLASS__, 'countdown' ),
			)
		);
		Group::block(
			'map',
			array(
				'icon'            => 'location-alt',
				'example'         => array( 'attributes' => (object) array( 'address' => __( '12 Main Street, your town', 'mantrabrain-starter-sites' ), 'height' => 260 ) ),
				'render_callback' => array( __CLASS__, 'map' ),
			)
		);
		Group::block(
			'video',
			array(
				'icon'            => 'video-alt3',
				'example'         => array( 'attributes' => (object) array( 'url' => 'https://vimeo.com/1', 'title' => __( 'How we work', 'mantrabrain-starter-sites' ) ) ),
				'render_callback' => array( __CLASS__, 'video' ),
			)
		);
		Group::block(
			'share',
			array(
				'icon'            => 'share',
				'example'         => array( 'attributes' => (object) array( 'label' => __( 'Share this page', 'mantrabrain-starter-sites' ) ) ),
				'render_callback' => array( __CLASS__, 'share' ),
			)
		);
		Group::block(
			'contents',
			array(
				'icon'            => 'editor-ol',
				'example'         => array( 'attributes' => (object) array( 'label' => __( 'On this page', 'mantrabrain-starter-sites' ) ) ),
				'render_callback' => array( __CLASS__, 'contents' ),
			)
		);
		Group::block(
			'way',
			array(
				'icon'            => 'arrow-right-alt',
				'example'         => array( 'attributes' => (object) array() ),
				'render_callback' => array( __CLASS__, 'way' ),
			)
		);
		// Its attribute "shown" is only for the studio, where people write what stands in the window.
		Group::block(
			'window',
			array(
				'icon'              => 'external',
				'skip_inner_blocks' => true,
				'render_callback'   => array( __CLASS__, 'window' ),
			)
		);

		add_filter( 'the_content', array( __CLASS__, 'places' ), 12 );
	}

	/**
	 * The script that moves the line between two photos, only where there are some.
	 *
	 * @param string $html
	 * @return string
	 */
	public static function compare( $html ) {
		if ( preg_match( '/^\s*<div[^>]*\sclass="[^"]*(?<![\w-])mantrio-ba(?![\w-])/', $html ) ) {
			$photos = preg_match_all( '/<img\b[^>]*\ssrc=["\'][^"\']/', $html );
			$here   = Library::is_marked() || ( defined( 'REST_REQUEST' ) && REST_REQUEST );

			// Without two photos there is nothing to compare: visitors see no line to pull, only the photo there is.
			if ( $photos < 2 && ! $here ) {
				return $photos ? preg_replace( '/(?<![\w-])mantrio-ba(?![\w-])/', '', $html, 1 ) : '';
			}

			wp_enqueue_script( self::COMPARE, plugins_url( 'assets/compare.js', MANTRIO_FILE ), array(), MANTRIO_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		}

		return $html;
	}

	/**
	 * Stars are signs in the text, so that they can be written and stay without the plugin. The page shows them as drawings.
	 *
	 * @param string $html
	 * @return string
	 */
	public static function stars( $html ) {
		if ( false === strpos( $html, '★' ) && false === strpos( $html, '☆' ) || ! preg_match( '~^(\s*<p[^>]*>)\s*(★{0,5})(☆{0,5})\s*(</p>\s*)$~u', $html, $m ) ) {
			return $html;
		}

		$full  = mb_substr_count( $m[2], '★' );
		$empty = mb_substr_count( $m[3], '☆' );
		$star  = static function ( $fill ) {
			return str_replace( '<svg ', '<svg style="display:inline-block;width:1.1em;height:1.1em;margin-inline-end:.12em;vertical-align:-.15em" ', \Mantrio\Design\Classes::svg( 'star', 20, $fill ) );
		};

		/* translators: 1: number of stars, 2: most there can be */
		$label = sprintf( __( '%1$d of %2$d stars', 'mantrabrain-starter-sites' ), $full, $full + $empty );

		return $m[1] . '<span role="img" aria-label="' . esc_attr( $label ) . '">' . str_repeat( $star( 'currentColor' ), $full ) . str_repeat( $star( 'none' ), $empty ) . '</span>' . $m[4];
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
		$attrs = \WP_Block_Supports::$block_to_render ? get_block_wrapper_attributes( $more ) : implode(
			' ',
			array_map(
				static function ( $name, $value ) {
					return $name . '="' . esc_attr( $value ) . '"';
				},
				array_keys( $more ),
				$more
			)
		);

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
			return $here ? self::wrap( '<p>' . esc_html__( 'Choose a day in the settings of the countdown.', 'mantrabrain-starter-sites' ) . '</p>', array( 'class' => 'mantrio-count' ) ) : '';
		}

		$left = $end->getTimestamp() - time();
		$done = '' !== $a['done'] ? '<p class="mantrio-count__done"' . ( $left > 0 ? ' hidden' : '' ) . '>' . wp_kses( $a['done'], 'data' ) . '</p>' : '';

		if ( $left <= 0 ) {
			return $done || ! $here ? ( $done ? self::wrap( $done, array( 'class' => 'mantrio-count' . self::side( $a ) ) ) : '' ) : self::wrap( '<p>' . esc_html__( 'This day is over, so visitors see nothing here.', 'mantrabrain-starter-sites' ) . '</p>', array( 'class' => 'mantrio-count' ) );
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
			( '' !== $a['label'] ? '<p class="mantrio-count__label">' . wp_kses( $a['label'], 'data' ) . '</p>' : '' ) . '<div class="mantrio-count__time" role="timer">' . trim( $html ) . '</div>' . $done,
			array( 'class' => 'mantrio-count' . ( 'boxes' === $a['look'] ? ' is-boxes' : '' ) . self::side( $a ), 'data-until' => $end->format( 'c' ) )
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
				return _n( 'day', 'days', $n, 'mantrabrain-starter-sites' );
			case 1:
				return _n( 'hour', 'hours', $n, 'mantrabrain-starter-sites' );
			case 2:
				return _n( 'minute', 'minutes', $n, 'mantrabrain-starter-sites' );
			default:
				return _n( 'second', 'seconds', $n, 'mantrabrain-starter-sites' );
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
			return Library::is_marked() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ? self::wrap( '<p>' . esc_html__( 'Write the address in the settings of the map.', 'mantrabrain-starter-sites' ) . '</p>', array( 'class' => 'mantrio-map' ) ) : '';
		}

		$src    = 'https://maps.google.com/maps?q=' . rawurlencode( $address ) . '&z=' . max( 3, min( 20, (int) $a['zoom'] ) ) . '&output=embed';
		$height = max( 180, min( 900, (int) $a['height'] ) );
		/* translators: %s: address */
		$title = sprintf( __( 'Map: %s', 'mantrabrain-starter-sites' ), $address );

		// A closed box loads no lazy frame. So no address of a visitor goes to Google before the click.
		return self::wrap(
			'<details style="--mantrio-high:' . $height . 'px"><summary><b>' . esc_html( $address ) . '</b><span class="is-shut">' . esc_html__( 'Show the map', 'mantrabrain-starter-sites' ) . '</span><span class="is-open">' . esc_html__( 'Hide the map', 'mantrabrain-starter-sites' ) . '</span><small>' . esc_html__( 'It is loaded from Google Maps.', 'mantrabrain-starter-sites' ) . '</small></summary><iframe loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="' . esc_attr( $title ) . '" src="' . esc_url( $src ) . '"></iframe></details>'
			. '<p><a href="' . esc_url( self::map_url( $address ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Get directions', 'mantrabrain-starter-sites' ) . '</a></p>',
			array( 'class' => 'mantrio-map' )
		);
	}

	/*
	 * Video.
	 */

	/**
	 * The player of YouTube or Vimeo for the address of a film, as people copy it from there.
	 *
	 * @param string $url
	 * @return string[]|null Name of the service, address of the player that starts at once.
	 */
	public static function film( $url ) {
		$url   = trim( (string) $url );
		$host  = preg_replace( '/^(?:www|m|music)\./', '', strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) );
		$path  = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
		$query = array();
		parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
		$query = array_filter( $query, 'is_string' );
		$parts = explode( '/', $path );

		if ( in_array( $host, array( 'youtube.com', 'youtube-nocookie.com', 'youtu.be' ), true ) ) {
			$id   = 'youtu.be' === $host ? $parts[0] : ( in_array( $parts[0], array( 'embed', 'shorts', 'live', 'v' ), true ) && isset( $parts[1] ) ? $parts[1] : ( isset( $query['v'] ) ? $query['v'] : '' ) );
			$list = isset( $query['list'] ) && preg_match( '/^[\w-]+$/', $query['list'] ) ? $query['list'] : '';

			if ( ! preg_match( '/^[\w-]{6,20}$/', $id ) || 'videoseries' === $id ) {
				if ( ! $list ) {
					return null;
				}
				$id = 'videoseries';
			}

			$when  = isset( $query['start'] ) ? $query['start'] : ( isset( $query['t'] ) ? $query['t'] : '' );
			$start = preg_match( '/^(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s?)?$/', $when, $m ) ? 3600 * (int) ( isset( $m[1] ) ? $m[1] : 0 ) + 60 * (int) ( isset( $m[2] ) ? $m[2] : 0 ) + (int) ( isset( $m[3] ) ? $m[3] : 0 ) : 0;

			// The address without cookies until the film plays.
			return array( 'YouTube', add_query_arg( array_filter( array( 'autoplay' => 1, 'rel' => '0', 'list' => $list, 'start' => $start ? $start : '' ), 'strlen' ), 'https://www.youtube-nocookie.com/embed/' . $id ) );
		}

		if ( in_array( $host, array( 'vimeo.com', 'player.vimeo.com' ), true ) && preg_match( '~^(?:video/|channels/[\w-]+/|groups/[\w-]+/videos/|(?:album|showcase)/\d+/video/)?(\d+)(?:/([0-9a-f]+))?$~', $path, $m ) ) {
			$hash = isset( $m[2] ) ? $m[2] : ( isset( $query['h'] ) && preg_match( '/^[0-9a-f]+$/', $query['h'] ) ? $query['h'] : '' );

			return array( 'Vimeo', add_query_arg( array_filter( array( 'autoplay' => 1, 'dnt' => 1, 'h' => $hash ) ), 'https://player.vimeo.com/video/' . $m[1] ) );
		}

		return null;
	}

	/**
	 * A film behind a photo, or behind a plain dark ground.
	 *
	 * @param array  $a
	 * @param string $content The photo as a block, and a link to the film for a page without the plugin.
	 * @return string
	 */
	public static function video( $a, $content = '' ) {
		$url   = isset( $a['url'] ) ? $a['url'] : '';
		$title = isset( $a['title'] ) ? trim( wp_strip_all_tags( $a['title'] ) ) : '';
		$film  = self::film( $url );
		$photo = '';

		if ( ! $url ) {
			return '';
		}

		// Read as a browser reads it, and written anew: what an author has put into the picture must not become something else here.
		$img = new \WP_HTML_Tag_Processor( $content );
		$src = $img->next_tag( 'img' ) ? $img->get_attribute( 'src' ) : '';
		if ( is_string( $src ) && '' !== $src ) {
			// The title of the film says what it is; the photo only stands behind it.
			$class = $img->get_attribute( 'class' );
			$photo = '<img src="' . esc_url( $src ) . '" alt=""' . ( is_string( $class ) && '' !== $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . '>';
		}

		if ( ! $film && preg_match( '/\.(mp4|webm|ogv|mov|m4v)$/i', (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) {
			return self::wrap( '<video controls preload="none"' . ( $photo ? ' poster="' . esc_url( $src ) . '"' : '' ) . ( $title ? ' aria-label="' . esc_attr( $title ) . '"' : '' ) . ' src="' . esc_url( $url ) . '"></video>', array( 'class' => 'mantrio-video' ) );
		}
		if ( ! $film || is_feed() ) {
			return $content;
		}

		$point = preg_match( '/\bmantrio-at-\d+-\d+\b/', $content, $m ) && $photo ? ' ' . $m[0] : '';

		/* translators: %s: title of a film */
		$name = $title ? sprintf( __( 'Video: %s', 'mantrabrain-starter-sites' ), $title ) : __( 'Video', 'mantrabrain-starter-sites' );
		/* translators: %s: YouTube or Vimeo */
		$from = sprintf( __( 'It is loaded from %s.', 'mantrabrain-starter-sites' ), $film[0] );

		// A closed box loads no lazy frame. So no address of a visitor goes to the service before the click, and no script is needed.
		return self::wrap(
			'<details><summary class="' . ( $photo ? 'has-photo' : 'is-plain' ) . $point . '">' . $photo
			. '<span class="mantrio-video__play">' . \Mantrio\Design\Classes::svg( 'play', 26, 'currentColor' ) . '</span>'
			. '<b>' . ( $title ? '<span class="mantrio-video__do">' . esc_html__( 'Play the video:', 'mantrabrain-starter-sites' ) . ' </span>' . esc_html( $title ) : esc_html__( 'Play the video', 'mantrabrain-starter-sites' ) ) . '</b><small>' . esc_html( $from ) . '</small></summary>'
			. '<iframe loading="lazy" allow="autoplay; fullscreen; picture-in-picture; encrypted-media" allowfullscreen referrerpolicy="strict-origin-when-cross-origin" title="' . esc_attr( $name ) . '" src="' . esc_url( $film[1] ) . '"></iframe></details>',
			array( 'class' => 'mantrio-video' )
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
			'email'     => array( __( 'Email', 'mantrabrain-starter-sites' ), 'mailto:?subject={title}&body={url}' ),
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

		return $html ? self::wrap( ( '' !== $a['label'] ? '<p>' . wp_kses( $a['label'], 'data' ) . '</p>' : '' ) . '<ul>' . $html . '</ul>', array( 'class' => 'mantrio-share' . ( $a['icons'] ? ' is-icons' : '' ) . self::side( $a ) ) ) : '';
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
		$label = '' !== $a['label'] ? wp_kses( $a['label'], 'data' ) : esc_html__( 'On this page', 'mantrabrain-starter-sites' );
		$deep  = $a['deep'] ? 3 : 2;
		$box   = static function ( $inner ) use ( $label ) {
			return self::wrap( '<p>' . $label . '</p>' . $inner, array( 'class' => 'mantrio-contents', 'aria-label' => wp_strip_all_tags( $label ) ), 'nav' );
		};

		// The block editor draws the real list itself; this is its picture in the list of blocks.
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return $box( '<ol><li>' . esc_html__( 'First heading', 'mantrabrain-starter-sites' ) . '</li><li>' . esc_html__( 'Second heading', 'mantrabrain-starter-sites' ) . '</li><li>' . esc_html__( 'Third heading', 'mantrabrain-starter-sites' ) . '</li></ol>' );
		}
		if ( doing_filter( 'the_content' ) ) {
			return $box( "<!--mantrio:contents-$deep-->" );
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
		if ( preg_match( '/<!--mantrio:contents-([23])-->/', $html, $m ) ) {
			list( $html, $list ) = self::headings( $html, (int) $m[1] );

			// A box without a list would only be in the way.
			return $list
				? preg_replace( '/<!--mantrio:contents-[23]-->/', strtr( $list, array( '\\' => '\\\\', '$' => '\\$' ) ), $html )
				: preg_replace( '~<nav\b[^>]*\bmantrio-contents\b[^>]*>(?:(?!</nav>).)*<!--mantrio:contents-[23]-->\s*</nav>~s', '', $html );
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
			$widgets = \Mantrio\Core\Settings::loaded( 'widget_block' );
			$is      = is_array( $widgets ) && false !== strpos( (string) wp_json_encode( array_column( array_filter( $widgets, 'is_array' ), 'content' ), JSON_UNESCAPED_SLASHES ), 'wp:mantrio/contents' );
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

	/*
	 * The way to a page.
	 */

	/**
	 * What stands above the page that is shown: name and address, the page itself without one.
	 *
	 * @return array[] Empty on the front page.
	 */
	public static function steps() {
		if ( is_front_page() ) {
			return array();
		}

		$steps = array( array( __( 'Home', 'mantrabrain-starter-sites' ), home_url( '/' ) ) );
		$blog  = (int) get_option( 'page_for_posts' );
		$news  = 'page' === get_option( 'show_on_front' ) && $blog && 'publish' === get_post_status( $blog ) ? array( array( get_the_title( $blog ), get_permalink( $blog ) ) ) : array();
		$terms = static function ( $term ) {
			$rows = array();

			foreach ( array_reverse( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) ) as $id ) {
				$above = get_term( $id, $term->taxonomy );
				$link  = $above instanceof \WP_Term ? get_term_link( $above ) : '';
				$rows  = is_string( $link ) && '' !== $link ? array_merge( $rows, array( array( $above->name, $link ) ) ) : $rows;
			}

			return $rows;
		};

		if ( is_singular() ) {
			$post = get_queried_object();

			if ( 'post' === $post->post_type ) {
				$steps  = array_merge( $steps, $news );
				$topics = get_the_category( $post->ID );

				if ( $topics ) {
					$steps   = array_merge( $steps, $terms( $topics[0] ) );
					$steps[] = array( $topics[0]->name, get_category_link( $topics[0] ) );
				}
			} elseif ( is_post_type_hierarchical( $post->post_type ) ) {
				foreach ( array_reverse( get_post_ancestors( $post ) ) as $id ) {
					$steps[] = array( get_the_title( $id ), get_permalink( $id ) );
				}
			} else {
				$list = \Mantrio\Lists\Lists::of_type( $post->post_type );
				$url  = $list ? \Mantrio\Lists\Lists::url( $list ) : get_post_type_archive_link( $post->post_type );
				$type = get_post_type_object( $post->post_type );

				if ( $url && $type ) {
					$steps[] = array( $list ? $list['many'] : $type->labels->name, $url );
				}
			}
			$steps[] = array( get_the_title( $post ), '' );
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$term    = get_queried_object();
			$steps   = array_merge( $steps, is_tax() ? array() : $news, $terms( $term ) );
			$steps[] = array( $term->name, '' );
		} elseif ( is_search() ) {
			$steps[] = array( __( 'Search', 'mantrabrain-starter-sites' ), '' );
		} elseif ( is_home() ) {
			$steps[] = array( $blog ? get_the_title( $blog ) : __( 'News', 'mantrabrain-starter-sites' ), '' );
		} elseif ( is_404() ) {
			$steps[] = array( __( 'Not found', 'mantrabrain-starter-sites' ), '' );
		} else {
			$steps[] = array( wp_strip_all_tags( is_post_type_archive() ? post_type_archive_title( '', false ) : get_the_archive_title() ), '' );
		}

		return $steps;
	}

	/**
	 * @param array $a
	 * @return string
	 */
	public static function way( $a ) {
		$here  = \Mantrio\Builder\Preview::is_on() || ( defined( 'REST_REQUEST' ) && REST_REQUEST );
		$steps = (array) apply_filters( 'mantrio_way', $here ? array( array( __( 'Home', 'mantrabrain-starter-sites' ), '#' ), array( __( 'This page', 'mantrabrain-starter-sites' ), '' ) ) : self::steps() );
		$html  = '';

		foreach ( $steps as $step ) {
			$name  = esc_html( wp_strip_all_tags( html_entity_decode( $step[0], ENT_QUOTES, 'UTF-8' ) ) );
			$html .= '<li>' . ( $step[1] ? '<a href="' . esc_url( $step[1] ) . '">' . $name . '</a>' : '<span aria-current="page">' . $name . '</span>' ) . '</li>';
		}

		return $html ? self::wrap( '<ol>' . $html . '</ol>', array( 'class' => 'mantrio-way' . self::side( (array) $a ), 'aria-label' => __( 'Way to this page', 'mantrabrain-starter-sites' ) ), 'nav' ) : '';
	}

	/*
	 * Window.
	 */

	/**
	 * The first block holds the button, the others stand in the window. The browser opens and closes it without a script,
	 * also with the Escape key and a click beside it. One that is too old shows what is inside below the button.
	 *
	 * @param array     $a
	 * @param string    $content Empty, as the inner blocks are drawn here.
	 * @param \WP_Block $block
	 * @return string
	 */
	public static function window( $a, $content, $block ) {
		$inner = array();

		foreach ( $block->inner_blocks as $one ) {
			$inner[] = $one->render();
		}

		$button = (string) array_shift( $inner );
		$inside = implode( '', $inner );

		if ( '' === trim( $inside ) || ! preg_match( '~<a\b[^>]*wp-block-button__link[^>]*>(.*?)</a>~s', $button, $m ) ) {
			return $button . $inside;
		}

		// Read as a browser reads it. What an author has written into the link must not become something else in the button.
		$tag = new \WP_HTML_Tag_Processor( substr( $m[0], 0, strpos( $m[0], '>' ) + 1 ) );

		if ( ! $tag->next_tag( 'a' ) ) {
			return $button . $inside;
		}

		$link = '';
		foreach ( array( 'class', 'style', 'id', 'title' ) as $name ) {
			$value = $tag->get_attribute( $name );
			$link .= is_string( $value ) && '' !== $value ? ' ' . $name . '="' . esc_attr( $value ) . '"' : '';
		}

		$name = ! empty( $a['name'] ) ? $a['name'] : trim( wp_strip_all_tags( $m[1] ) );

		if ( ! empty( $a['shown'] ) ) {
			return self::wrap( $button . '<div class="mantrio-window__in">' . $inside . '</div>', array( 'class' => 'mantrio-window is-shown' ) );
		}

		// After sending a form the page comes back with thanks or with what is missing. Nobody should have to look for it.
		$is_back = preg_match( '/mantrio-form__(?:done|error)"/', $inside );
		$id      = wp_unique_id( 'mantrio-window-' );
		$button  = str_replace( $m[0], '<button type="button" popovertarget="' . $id . '" aria-haspopup="dialog"' . $link . '>' . $m[1] . '</button>', $button );
		$close   = '<button type="button" class="mantrio-window__x" popovertarget="' . $id . '" popovertargetaction="hide" aria-label="' . esc_attr__( 'Close', 'mantrabrain-starter-sites' ) . '">' . \Mantrio\Design\Classes::svg( 'x', 22 ) . '</button>';

		return self::wrap(
			$button . '<div class="mantrio-window__in" id="' . $id . '" role="dialog" aria-label="' . esc_attr( $name ) . '"' . ( $is_back ? '' : ' popover' ) . '>' . ( $is_back ? '' : $close ) . $inside . '</div>',
			array( 'class' => 'mantrio-window' . ( $is_back ? ' is-shown' : '' ) )
		);
	}

	/**
	 * What a page saves for one of these blocks.
	 *
	 * @param string $name
	 * @param array  $attrs
	 * @param string $inner Blocks inside of it.
	 * @return string
	 */
	public static function markup( $name, $attrs, $inner = '' ) {
		$attrs = array_filter( $attrs );
		$html  = '';

		if ( 'countdown' === $name && ! empty( $attrs['note'] ) ) {
			$html = '<p>' . esc_html( $attrs['note'] ) . '</p>';
		} elseif ( 'map' === $name && ! empty( $attrs['link'] ) ) {
			$html = '<p><a href="' . esc_url( $attrs['link'] ) . '">' . esc_html( $attrs['address'] ) . '</a></p>';
		} elseif ( 'video' === $name && ! empty( $attrs['url'] ) ) {
			$html = ( $inner ? trim( $inner ) . "\n\n" : '' ) . '<p><a href="' . esc_url( $attrs['url'] ) . '">' . esc_html( empty( $attrs['title'] ) ? $attrs['url'] : $attrs['title'] ) . '</a></p>';
		}

		return '<!-- wp:mantrio/' . $name . ' ' . ( $attrs ? serialize_block_attributes( $attrs ) . ' ' : '' ) . ( $html ? "-->\n$html\n<!-- /wp:mantrio/$name -->\n\n" : "/-->\n\n" );
	}
}
