<?php
/**
 * Colours by name, and texts that stay readable on every background.
 *
 * A colour is one of the roles (primary, soft, ...), one of the own colours of the website (c1, c2, ...), or a plain
 * value such as #ffcc00. The first two follow the look when it changes.
 *
 * @package Blocklify
 */

namespace Blocklify\Design;

defined( 'ABSPATH' ) || exit;

/**
 * Palette class.
 */
final class Palette {

	/**
	 * @param mixed $ref
	 * @return string Empty when it names no colour.
	 */
	public static function clean_ref( $ref ) {
		if ( ! is_string( $ref ) ) {
			return '';
		}

		return in_array( $ref, Styles::COLORS, true ) || preg_match( '/^c\d{1,2}$/', $ref ) ? $ref : self::six( sanitize_hex_color( $ref ) );
	}

	/**
	 * @param string|null $hex
	 * @return string #rrggbb
	 */
	private static function six( $hex ) {
		$hex = strtolower( (string) $hex );

		return 4 === strlen( $hex ) ? '#' . $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3] : $hex;
	}

	/**
	 * Plain value of a colour.
	 *
	 * @param string $ref
	 * @param array  $tokens Styles.
	 * @return string Empty for an own colour that was removed.
	 */
	public static function hex( $ref, $tokens ) {
		if ( isset( $tokens['colors'][ $ref ] ) ) {
			return self::six( $tokens['colors'][ $ref ] );
		}
		foreach ( isset( $tokens['palette'] ) ? $tokens['palette'] : array() as $own ) {
			if ( $own['id'] === $ref ) {
				return self::six( $own['color'] );
			}
		}

		return '#' === substr( $ref, 0, 1 ) ? self::six( $ref ) : '';
	}

	/**
	 * A colour as it stands in the page: its token with the plain value behind it.
	 *
	 * @param string $ref
	 * @param array  $tokens
	 * @return string
	 */
	public static function css( $ref, $tokens ) {
		$hex = self::hex( $ref, $tokens );

		return '' === $hex || '#' === $ref[0] ? $hex : 'var(--bk-' . $ref . ',' . $hex . ')';
	}

	/**
	 * One colour laid over another.
	 *
	 * @param string $over
	 * @param float  $alpha
	 * @param string $under
	 * @return string
	 */
	public static function mix( $over, $alpha, $under ) {
		$mix = '#';

		foreach ( array( 1, 3, 5 ) as $at ) {
			$mix .= sprintf( '%02x', (int) round( hexdec( substr( $over, $at, 2 ) ) * $alpha + hexdec( substr( $under, $at, 2 ) ) * ( 1 - $alpha ) ) );
		}

		return $mix;
	}

	/**
	 * The lowest contrast of a colour on some grounds.
	 *
	 * @param string   $color
	 * @param string[] $grounds
	 * @param float    $alpha
	 * @return float
	 */
	private static function lowest( $color, $grounds, $alpha = 1.0 ) {
		$low = 21.0;

		foreach ( $grounds as $ground ) {
			$low = min( $low, Styles::contrast( self::mix( $color, $alpha, $ground ), $ground ) );
		}

		return $low;
	}

	/**
	 * Colours for everything that stands on a background of its own. The same rules are in resources/app/colors.js, which
	 * warns people while they choose.
	 *
	 * @param string[] $grounds Plain colours a text may stand on.
	 * @param array    $tokens
	 * @param string   $ground  The background in the page, when it is one colour.
	 * @return string[] Role => colour.
	 */
	public static function on( $grounds, $tokens, $ground = '' ) {
		$css  = static function ( $ref ) use ( $tokens ) {
			return self::css( $ref, $tokens );
		};
		$best = 0;
		$head = '#ffffff';
		$hex  = '#ffffff';

		foreach ( array( $css( 'ink' ) => self::hex( 'ink', $tokens ), '#ffffff' => '#ffffff', '#111111' => '#111111', '#000000' => '#000000' ) as $value => $plain ) {
			$low = self::lowest( $plain, $grounds );
			if ( $low > $best ) {
				$best = $low;
				$head = $value;
				$hex  = $plain;
			}
			if ( $best >= 4.5 ) {
				break;
			}
		}

		$is_light = Styles::contrast( $hex, '#000000' ) > 10;
		$text     = $head;
		$card     = 'rgba(255,255,255,0.6)';

		if ( $is_light ) {
			$soft = '#ffffff' === $hex ? array( 'rgba(255,255,255,0.76)' => 0.76, 'rgba(255,255,255,0.88)' => 0.88 ) : array();
			foreach ( $soft as $value => $alpha ) {
				if ( self::lowest( '#ffffff', $grounds, $alpha ) >= 5 ) {
					$text = $value;
					break;
				}
			}
			$lighter = array_map(
				static function ( $x ) {
					return self::mix( '#ffffff', 0.08, $x );
				},
				$grounds
			);
			$card = self::lowest( $hex, $lighter ) >= 5 ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.16)';
		} elseif ( self::lowest( self::hex( 'text', $tokens ), $grounds ) >= 4.5 ) {
			$text = $css( 'text' );
		}

		$main   = self::hex( 'primary', $tokens );
		$shown  = self::lowest( $main, $grounds ) >= 3;
		$inside = $is_light ? '#111111' : '#ffffff';

		return array(
			'background' => $ground,
			'heading'    => $head,
			'text'       => $text,
			'accent'     => self::lowest( $main, $grounds ) >= 4.5 ? $css( 'primary' ) : $head,
			'card'       => $card,
			'line'       => $is_light ? 'rgba(255,255,255,0.24)' : 'rgba(0,0,0,0.14)',
			'button'     => $shown ? $css( 'primary' ) : $head,
			'on-button'  => $shown ? $css( 'on-primary' ) : $inside,
		);
	}

	/**
	 * Background of a section and the colours on it.
	 *
	 * @param array $d       Design.
	 * @param array $tokens
	 * @param array $color   Colours of the tone.
	 * @param bool  $is_cover The section stands on a photo of its content.
	 * @return array|null colors, paint. Nothing for a section in one of the four tones.
	 */
	public static function paint( $d, $tokens, $color, $is_cover = false ) {
		$bg = isset( $d['bg'] ) ? $d['bg'] : array( 'kind' => '' );

		if ( 'color' === $bg['kind'] ) {
			$hex = self::hex( $bg['color'], $tokens );

			return $hex ? array( 'colors' => self::on( array( $hex ), $tokens, self::css( $bg['color'], $tokens ) ), 'paint' => array() ) : null;
		}

		if ( 'gradient' === $bg['kind'] ) {
			$from = self::hex( $bg['from'], $tokens );
			$to   = self::hex( $bg['to'], $tokens );

			return $from && $to ? array(
				'colors' => self::on( array( $from, self::mix( $from, 0.5, $to ), $to ), $tokens, self::css( $bg['from'], $tokens ) ),
				'paint'  => array( 'gradient' => 'linear-gradient(' . $bg['angle'] . 'deg,' . self::css( $bg['from'], $tokens ) . ' 0%,' . self::css( $bg['to'], $tokens ) . ' 100%)' ),
			) : null;
		}

		$photo = 'photo' === $bg['kind'] && ! $is_cover ? \Blocklify\Builder\Photos::get( $bg['photo'] ) : null;

		if ( ! $photo && ( ! $is_cover || 'photo' !== $bg['kind'] ) ) {
			return null;
		}

		// The photo may be black in one place and white in another.
		$veil    = Section::veil( $bg, $d['tone'] );
		$overlay = self::hex( array( 'light' => 'base', 'soft' => 'soft', 'dark' => 'dark', 'brand' => 'primary' )[ $d['tone'] ], $tokens );
		$grounds = array( self::mix( $overlay, $veil / 100, '#ffffff' ), self::mix( $overlay, $veil / 100, '#000000' ) );

		return array(
			'colors' => self::on( $grounds, $tokens, $color['background'] ),
			'paint'  => array( 'photo' => $photo, 'veil' => $veil, 'overlay' => $color['background'], 'light' => Styles::contrast( $overlay, '#000000' ) > 10 ),
		);
	}
}
