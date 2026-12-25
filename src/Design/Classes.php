<?php
/**
 * Rules for the classes that fine tuning puts on blocks: bk-m-pt-40, bk-edge-top-wave, bk-move-fade and the like.
 *
 * The name says everything, so a page only gets the rules of the classes it uses, and people who work in the block
 * editor can write such a class by hand.
 *
 * @package Blocklify
 */

namespace Blocklify\Design;

defined( 'ABSPATH' ) || exit;

/**
 * Classes class.
 */
final class Classes {

	/**
	 * Largest width of the screens. On a tablet a value also counts for the phone, unless that has its own.
	 */
	const SCREENS = array(
		't' => 1024,
		'm' => 600,
	);

	/**
	 * Shapes in a box of 100 by 10, as the top edge of a section. The lower edge shows them upside down.
	 */
	const SHAPES = array(
		'wave'   => 'M0 5C16 -1 32 -1 50 5S84 11 100 5V10H0Z',
		'curve'  => 'M0 10Q50 -10 100 10Z',
		'hollow' => 'M0 0Q50 20 100 0V10H0Z',
		'slant'  => 'M0 10L100 0V10Z',
		'slope'  => 'M0 0L100 10H0Z',
		'peak'   => 'M0 10L50 0L100 10Z',
	);

	/**
	 * CSS for the classes in some blocks.
	 *
	 * @param string $html
	 * @return string
	 */
	public static function css( $html ) {
		if ( false === strpos( $html, 'bk-' ) || ! preg_match_all( '/\bbk-(?:(?:t|m)-(?:pt|pb|fs|al|w|cols|flip)(?:-[a-z0-9]+)?|edge-[a-z0-9]+(?:-[a-z]+)?|move-[a-z]+|gap-[0-9]+|grid(?:-middle)?)\b/', $html, $found ) ) {
			return '';
		}

		$css     = '';
		$screens = array( 't' => '', 'm' => '' );
		$moves   = array();
		$has     = false;

		foreach ( array_unique( $found[0] ) as $class ) {
			$parts = explode( '-', $class );
			$value = isset( $parts[3] ) ? $parts[3] : '';

			if ( isset( $screens[ $parts[1] ] ) ) {
				$screens[ $parts[1] ] .= self::small( $class, $parts[2], $value );
			} elseif ( 'edge' === $parts[1] ) {
				$css .= self::edge( $class, $parts[2], $value );
				$has  = true;
			} elseif ( 'move' === $parts[1] ) {
				$moves[] = $parts[2];
			} elseif ( 'gap' === $parts[1] ) {
				// Some themes do not let blocks set the space between them.
				$css .= '.' . $class . '{gap:' . ( $parts[2] > 20 ? 'clamp(20px,4vw,' . (int) $parts[2] . 'px) clamp(14px,4vw,' . (int) $parts[2] . 'px)' : (int) $parts[2] . 'px' ) . '!important}';
			} elseif ( 'bk-grid' === $class ) {
				$css .= '.bk-grid>.wp-block-group>.wp-block-group:only-child{height:100%;box-sizing:border-box}';
			} elseif ( 'bk-grid-middle' === $class ) {
				$css .= '.bk-grid-middle{align-items:center}';
			}
		}

		if ( $has ) {
			// The shape is cut out of the section, which lies a little over its neighbour. So it fits every background.
			$css .= '[class*="bk-edge-"]{position:relative;z-index:1;--bk-full:linear-gradient(#000 0 0);-webkit-mask:var(--bk-mask);mask:var(--bk-mask);'
				. '--bk-mask:var(--bk-et,var(--bk-full)) top/100% calc(var(--bk-ht,0px) + 1px) no-repeat,var(--bk-eb,var(--bk-full)) bottom/100% calc(var(--bk-hb,0px) + 1px) no-repeat,var(--bk-full) 0 var(--bk-ht,0px)/100% calc(100% - var(--bk-ht,0px) - var(--bk-hb,0px)) no-repeat}';
		}

		foreach ( $screens as $name => $rules ) {
			$css .= $rules ? '@media (max-width:' . self::SCREENS[ $name ] . 'px){' . $rules . '}' : '';
		}

		return $css . self::moves( $moves );
	}

	/**
	 * A rule for a small screen.
	 *
	 * @param string $class
	 * @param string $what
	 * @param string $value
	 * @return string
	 */
	private static function small( $class, $what, $value ) {
		if ( 'flip' === $what ) {
			// The two sides stand below each other there; the second one comes first.
			return ".$class .wp-block-columns{flex-wrap:wrap-reverse!important}";
		}

		if ( 'al' === $what ) {
			$sides = array( 'left' => 'flex-start', 'center' => 'center', 'right' => 'flex-end' );

			return isset( $sides[ $value ] ) ? ".$class{text-align:$value!important;justify-content:{$sides[ $value ]}!important}" . ".$class.bk-size>*{margin-inline:" . array( 'left' => '0 auto', 'center' => 'auto', 'right' => 'auto 0' )[ $value ] . '!important}' : '';
		}

		$value = min( 400, (int) $value );

		switch ( $what ) {
			case 'pt':
				return ".$class{padding-top:{$value}px!important}";
			case 'pb':
				return ".$class{padding-bottom:{$value}px!important}";
			case 'fs':
				return $value ? ".$class{font-size:{$value}px!important}" : '';
			case 'w':
				return ".$class.bk-size>*{max-width:" . min( 100, $value ) . '%!important}';
			case 'cols':
				return ".$class .bk-grid{grid-template-columns:repeat(" . max( 1, min( 6, $value ) ) . ',minmax(0,1fr))!important}';
		}

		return '';
	}

	/**
	 * @param string $class
	 * @param string $side  top, bottom, or how high the shape is.
	 * @param string $shape
	 * @return string
	 */
	private static function edge( $class, $side, $shape ) {
		if ( is_numeric( $side ) ) {
			$size = max( 16, min( 200, (int) $side ) );

			return ".$class{--bk-edge:clamp(" . round( $size * 0.45 ) . 'px,' . round( $size / 12.8, 2 ) . "vw,{$size}px)}";
		}

		if ( ! isset( self::SHAPES[ $shape ] ) || ! in_array( $side, array( 'top', 'bottom' ), true ) ) {
			return '';
		}

		$path = '%3Cpath d=\'' . self::SHAPES[ $shape ] . '\'' . ( 'bottom' === $side ? ' transform=\'matrix(1 0 0 -1 0 10)\'' : '' ) . '/%3E';
		$url  = 'url("data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 100 10\' preserveAspectRatio=\'none\'%3E' . $path . '%3C/svg%3E")';
		$s    = 'top' === $side ? 't' : 'b';

		return ".$class{--bk-e$s:$url;--bk-h$s:var(--bk-edge,48px);margin-$side:calc(var(--bk-edge,48px)*-1)!important}";
	}

	/**
	 * What moves when a section comes into view: its content, not the photo behind it. The first section of a page never
	 * moves, because it has to be there at once.
	 *
	 * @param string $class For example .bk-move-fade, or nothing for all sections.
	 * @return string
	 */
	public static function moving( $class = '' ) {
		return ':is(.bk-section~.bk-section' . $class . ',.bk-slot~.bk-slot .bk-section' . $class . ')>:not(.wp-block-cover__image-background,.wp-block-cover__background)';
	}

	/**
	 * Movement without a script. A browser that does not know it shows everything as it is.
	 *
	 * @param string[] $names
	 * @return string
	 */
	private static function moves( $names ) {
		$from = array(
			'rise'  => 'opacity:0;transform:translateY(36px)',
			'fade'  => 'opacity:0',
			'left'  => 'opacity:0;transform:translateX(-48px)',
			'right' => 'opacity:0;transform:translateX(48px)',
			'zoom'  => 'opacity:0;transform:scale(.94)',
		);
		$css  = '';

		foreach ( $names as $name ) {
			if ( 'none' === $name ) {
				$css .= self::moving( '.bk-move-none' ) . '{animation:none!important}';
			} elseif ( isset( $from[ $name ] ) ) {
				$css .= self::moving( '.bk-move-' . $name ) . "{animation:bk-$name linear both!important;animation-timeline:view()!important;animation-range:entry 0% entry min(260px,85%)!important}@keyframes bk-$name{from{" . $from[ $name ] . '}}' . ( in_array( $name, array( 'left', 'right' ), true ) ? ".bk-move-$name{overflow-x:clip}" : '' );
			}
		}

		return $css ? '@media screen and (prefers-reduced-motion:no-preference){@supports (animation-timeline:view()){' . $css . '}}' : '';
	}
}
