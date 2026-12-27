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
		if ( \Blocklify\Core\Settings::has_comma() ) {
			return \Blocklify\Core\Settings::with_points(
				static function () use ( $html ) {
					return self::css( $html );
				}
			);
		}

		if ( false === strpos( $html, 'bk-' ) || ! preg_match_all( '/\bbk-(?:(?:t|m)-(?:pt|pb|fs|al|w|cols|flip|first)(?:-[a-z0-9]+)?|edge-[a-z0-9]+(?:-[a-z]+)?|move-[a-z]+|gap-[0-9]+|grid(?:-middle)?|mosaic-[0-9]+|span-[0-9]+|hover-[a-z]+|pic(?:-[a-z0-9-]+)?|whole|fill|ba|cells|cats|box|opens|order|gone-(?:mobile|tablet|desktop)|tabs-[0-9]+)(?![\w-])/', $html, $found ) ) {
			return '';
		}

		$css     = '';
		$screens = array( 't' => '', 'm' => '' );
		$moves   = array();
		$has     = false;

		foreach ( array_unique( $found[0] ) as $class ) {
			$parts = explode( '-', $class );
			$value = isset( $parts[3] ) ? $parts[3] : '';

			if ( 'pic' === $parts[1] ) {
				$css .= self::icon( (string) substr( $class, 7 ) );
			} elseif ( isset( $screens[ $parts[1] ] ) ) {
				$screens[ $parts[1] ] .= self::small( $class, $parts[2], $value );
			} elseif ( 'edge' === $parts[1] ) {
				$css .= self::edge( $class, $parts[2], $value );
				$has  = true;
			} elseif ( 'move' === $parts[1] ) {
				$moves[] = $parts[2];
			} elseif ( 'gap' === $parts[1] ) {
				// Some themes do not let blocks set the space between them.
				$css .= '.' . $class . '{gap:' . ( $parts[2] > 20 ? 'clamp(20px,4vw,' . (int) $parts[2] . 'px) clamp(14px,4vw,' . (int) $parts[2] . 'px)' : (int) $parts[2] . 'px' ) . '!important}';
			} elseif ( 'mosaic' === $parts[1] ) {
				$css .= self::mosaic( $class, (int) $parts[2] );
			} elseif ( 'span' === $parts[1] ) {
				$css .= '@media (min-width:782px){[class*="bk-mosaic-"]>.' . $class . '.' . $class . '{flex:0 0 calc((100% + var(--bk-g))*' . max( 1, min( 12, (int) $parts[2] ) ) . '/12 - var(--bk-g))!important}}';
			} elseif ( 'hover' === $parts[1] ) {
				$css .= self::hover( $class, $parts[2] );
			} elseif ( 'tabs' === $parts[1] ) {
				$css .= self::tabs( $class );
			} elseif ( 'gone' === $parts[1] ) {
				$sizes = array( 'mobile' => '(max-width:480px)', 'tablet' => '(min-width:480.02px) and (max-width:782px)', 'desktop' => '(min-width:782.02px)' );
				$css  .= '@media ' . $sizes[ $parts[2] ] . "{.$class.$class{display:none!important}}";
			} elseif ( 'bk-opens' === $class ) {
				// Some themes take the sign away that says "this opens".
				$css .= '.bk-opens.bk-opens>summary{display:flex;align-items:flex-start;justify-content:space-between;gap:20px;list-style:none;cursor:pointer}.bk-opens>summary::-webkit-details-marker{display:none}'
					. '.bk-opens.bk-opens>summary::after{content:"";flex:none;width:9px;height:9px;margin:.42em 4px 0;border:solid currentColor;border-width:0 2px 2px 0;transform:rotate(45deg);transition:transform .2s}.bk-opens.bk-opens[open]>summary::after{margin-top:.7em;transform:rotate(225deg)}'
					. '@media (prefers-reduced-motion:reduce){.bk-opens.bk-opens>summary::after{transition:none}}';
			} elseif ( 'bk-order' === $class ) {
				// The numbers are as wide as each other, so that the titles stand in one line.
				$css .= '.bk-order :is(.bk-order-step,.bk-order-step>.wp-block-group__inner-container){gap:20px}.bk-order .bk-order-step>:first-child:not(.wp-block-group__inner-container),.bk-order .bk-order-step>.wp-block-group__inner-container>:first-child{flex:0 0 1.6em;min-width:34px}.bk-order .bk-order-step :is(h2,h3,h4):first-child{margin-top:0}';
			} elseif ( 'bk-box' === $class ) {
				$css .= '.wp-block-column>.bk-box:only-child{height:100%;box-sizing:border-box}.bk-box>.wp-block-cover__inner-container{width:100%}';
			} elseif ( 'bk-cells' === $class ) {
				// Lines between the rows instead of a frame around every cell.
				$css .= '.bk-cells.bk-cells{margin:6px 0 0;overflow-x:auto}.bk-cells table{width:100%;margin:0;border:0;border-collapse:collapse;font-size:16px}.bk-cells.bk-cells :is(th,td){padding:13px 20px 13px 0;border:0;border-bottom:1px solid color-mix(in srgb,currentColor 20%,transparent);background:none;text-align:start;vertical-align:top}.bk-cells.bk-cells thead{border:0}.bk-cells.bk-cells th{font-size:14px;font-weight:600;border-bottom-color:currentColor}';
			} elseif ( 'bk-fill' === $class ) {
				$css .= '.bk-fill.bk-fill>.wp-block-button{flex:1 0 100%;width:100%}.bk-fill .wp-block-button__link{display:block;box-sizing:border-box;width:100%;text-align:center}';
			} elseif ( 'bk-ba' === $class ) {
				// The second photo lies on the first and is cut at the line. assets/compare.js moves the line.
				$css .= '.bk-ba.bk-ba{--bk-at:50%;position:relative;display:grid;grid-template-columns:minmax(0,1fr);gap:0;overflow:hidden;border-radius:var(--bk-radius,14px)}.bk-ba.bk-ba>*{grid-area:1/1;position:relative;width:100%;max-width:none;margin:0}.bk-ba figure.wp-block-image{margin:0}.bk-ba .wp-block-image img{display:block;width:100%;border-radius:0!important}.bk-ba>:nth-child(2){clip-path:inset(0 0 0 var(--bk-at))}'
					. '.bk-ba.bk-ba p{position:absolute;bottom:14px;left:14px;margin:0;padding:5px 13px;border-radius:99px;background:rgba(12,16,22,.74);color:#fff;font-weight:600;line-height:1.4}.bk-ba.bk-ba>:nth-child(2) p{left:auto;right:14px}'
					. '.bk-ba::before,.bk-ba::after{content:"";position:absolute;z-index:2;left:var(--bk-at);transform:translate(-50%,-50%);top:50%;pointer-events:none}.bk-ba::before{width:3px;height:100%;background:#fff}.bk-ba::after{width:44px;height:44px;border-radius:50%;background:#fff url("data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'24\' height=\'24\' fill=\'none\' stroke=\'%23111\' stroke-width=\'2\' stroke-linecap=\'round\' stroke-linejoin=\'round\'%3E%3Cpath d=\'m9 7-5 5 5 5M15 7l5 5-5 5\'/%3E%3C/svg%3E") center no-repeat;box-shadow:0 2px 14px rgba(0,0,0,.3)}'
					. '.bk-ba.bk-ba>input{z-index:3;height:100%;padding:0;opacity:0;direction:ltr;cursor:ew-resize;touch-action:pan-y}.bk-ba:has(input:focus-visible){outline:3px solid var(--bk-primary,currentColor);outline-offset:3px}'
					. '@media (forced-colors:active){.bk-ba::before,.bk-ba::after{forced-color-adjust:none;outline:1px solid #111}}@media (scripting:none){.bk-ba.bk-ba{display:flex;gap:14px}.bk-ba>:nth-child(2){clip-path:none}.bk-ba::before,.bk-ba::after{display:none}}';
			} elseif ( 'bk-cats' === $class ) {
				// Product categories of WooCommerce as pictures next to each other.
				$css .= '.bk-cats ul.wc-block-product-categories-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,200px),1fr));gap:28px;margin:0;padding:0;list-style:none}.bk-cats li.wc-block-product-categories-list-item{margin:0}.bk-cats li a{display:grid;gap:12px;color:var(--bk-ink,inherit);font-weight:600;text-decoration:none}.bk-cats li a:hover{text-decoration:underline;text-underline-offset:.14em}.bk-cats .wc-block-product-categories-list-item__image{display:block;width:100%;max-width:none;margin:0;border:0;padding:0}.bk-cats .wc-block-product-categories-list-item__image img{display:block;width:100%;aspect-ratio:1;object-fit:cover;border-radius:var(--bk-radius,14px)}';
			} elseif ( 'bk-whole' === $class ) {
				// The first button of the box is its link; its area reaches to the edges.
				$css .= '.bk-whole{position:relative}.bk-whole .wp-block-button:first-child .wp-block-button__link{position:static}.bk-whole .wp-block-button:first-child .wp-block-button__link::after{content:"";position:absolute;inset:0;z-index:1}';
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
	 * Icons of Lucide: name => what stands in the SVG. The large file is only read for a page that needs it.
	 *
	 * @param bool $rest The others instead of those that are used most.
	 * @return string[]
	 */
	public static function icons( $rest = false ) {
		static $icons = array();

		$file = $rest ? 'icons-more' : 'icons';

		if ( ! isset( $icons[ $file ] ) ) {
			$icons[ $file ] = require __DIR__ . "/$file.php";
		}

		return $icons[ $file ];
	}

	/**
	 * @param mixed $name
	 * @return bool
	 */
	public static function has_icon( $name ) {
		return is_string( $name ) && '' !== self::drawing( $name );
	}

	/**
	 * What stands in the SVG of an icon.
	 *
	 * @param string $name
	 * @return string
	 */
	public static function drawing( $name ) {
		$icons = self::icons();

		if ( ! isset( $icons[ $name ] ) ) {
			$icons = self::icons( true );
		}

		return isset( $icons[ $name ] ) ? $icons[ $name ] : '';
	}

	/**
	 * An icon to put into the page as it is, in the colour of the text.
	 *
	 * @param string $name
	 * @param int    $size
	 * @param string $fill
	 * @return string
	 */
	public static function svg( $name, $size = 20, $fill = 'none' ) {
		// The signs of lists and photos, so that the large file is not read for them.
		$signs = array(
			'arrow-left'  => '<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>',
			'arrow-right' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
			'x'           => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
		);

		return '<svg class="bk-sign is-' . $name . '" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="' . $fill . '" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ( isset( $signs[ $name ] ) ? $signs[ $name ] : self::drawing( $name ) ) . '</svg>';
	}

	/**
	 * An icon is a shape through which the colour of the text is seen. Only the icons of a page are sent with it.
	 *
	 * @param string $name Empty for what all of them share.
	 * @return string
	 */
	private static function icon( $name ) {
		if ( '' === $name ) {
			return '.bk-pic.bk-pic{display:grid;place-items:center;flex:none!important;width:auto!important;aspect-ratio:1;margin:0}.bk-pic::before{content:"";width:100%;height:100%;background:currentColor;-webkit-mask:var(--bk-i) center/contain no-repeat;mask:var(--bk-i) center/contain no-repeat}@media (forced-colors:active){.bk-pic::before{forced-color-adjust:none;background:CanvasText}}'
				. '.bk-line>*{margin-top:0;margin-bottom:0}.bk-line>:is(.wp-block-group:has(>.bk-pic),.wp-block-buttons){flex:none}.bk-line>.bk-line{flex:1;min-width:0}';
		}
		if ( 'disc' === $name ) {
			return '.bk-pic.bk-pic-disc{border-radius:min(var(--bk-radius,14px),24px);background:color-mix(in srgb,currentColor 13%,transparent)}.bk-pic.bk-pic-disc::before{width:50%;height:50%}';
		}

		$svg = self::drawing( $name );

		return $svg ? '.bk-pic-' . $name . '{--bk-i:url("data:image/svg+xml,' . rawurlencode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#000" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">' . $svg . '</svg>' ) . '")}' : '';
	}

	/**
	 * Rows with boxes of different width.
	 *
	 * @param string $class
	 * @param int    $gap
	 * @return string
	 */
	private static function mosaic( $class, $gap ) {
		$gap = min( 200, $gap );

		return ".$class.$class{--bk-g:" . ( $gap > 14 ? 'clamp(14px,' . round( $gap / 10, 1 ) . "vw,{$gap}px)" : $gap . 'px' ) . ";gap:var(--bk-g)!important}.$class+.$class{margin-top:var(--bk-g)!important}"
			. ".$class>.bk-stack{display:flex;flex-direction:column;gap:var(--bk-g)}.$class>.bk-stack>*{display:grid;flex:1 1 auto;margin:0!important}.$class>.bk-stack>*>.wp-block-group__inner-container{display:grid}.$class:has(+.$class){margin-bottom:0!important}"
			. "@media (max-width:781px){.$class.$class>.bk-m-half.bk-m-half{flex:0 0 calc(50% - var(--bk-g)/2 - .5px)!important}.$class.$class:not(:has(>*>.bk-box)){row-gap:max(var(--bk-g),32px)!important}}";
	}

	/**
	 * Details as tabs, where there is room for it and in browsers that can style their content on its own. It works for up to
	 * twelve tabs, whatever number the name says: people add tabs later.
	 *
	 * @param string $class
	 * @return string
	 */
	private static function tabs( $class ) {
		// Themes without theme.json get another box of WordPress inside each group.
		$class = '.' . $class;
		$at    = static function ( $c ) use ( $class ) {
			$s      = ":is($c,$c>.wp-block-group__inner-container)>";
			$places = '';

			foreach ( range( 1, 12 ) as $n ) {
				$places .= "{$s}details:nth-of-type($n)>summary{grid-column:$n}";
			}

			return "$c$class{display:grid;grid-template-columns:repeat(12,minmax(min-content,max-content)) 1fr;align-items:end}"
				. "$c>.wp-block-group__inner-container{display:contents}"
				. "$c::before{content:\"\";grid-area:1/1/2/-1;align-self:end;height:1px;background:color-mix(in srgb,currentColor 18%,transparent)}"
				. "{$s}details.wp-block-details{display:contents}"
				. "{$s}details>summary{grid-row:1;display:block!important;padding:14px 26px 16px 0;margin-inline-end:20px;list-style:none;border-bottom:3px solid transparent;cursor:pointer}"
				. "{$s}details>summary::-webkit-details-marker{display:none}{$s}details>summary::after{content:none!important}"
				. "{$s}details>summary{padding-inline:4px}{$s}details[open]>summary{border-bottom-color:var(--bk-primary,currentColor);pointer-events:none}{$s}details:not([open])>summary{opacity:.72}{$s}details>summary:hover{opacity:1}"
				. "{$s}details::details-content{grid-area:2/1/3/-1;align-self:start}{$s}details>:not(summary){margin-top:0!important;padding-top:28px}"
				. $places;
		};

		// In a column its width decides, everywhere else that of the window.
		return '@supports selector(::details-content){@media (min-width:782px){' . $at( "$class:not(.wp-block-column>*)" ) . '}'
			. ".wp-block-column:has(>$class){container:bk-col/inline-size}@container bk-col (min-width:460px){" . $at( ".wp-block-column>$class" ) . '}}';
	}

	/**
	 * What a card or a photo does under the pointer.
	 *
	 * @param string $class
	 * @param string $what
	 * @return string
	 */
	private static function hover( $class, $what ) {
		$cards = ".$class :is(.wp-block-column,.bk-stack>.wp-block-group,.bk-stack>.wp-block-group>.wp-block-group__inner-container,.bk-grid>.wp-block-group,.bk-grid>.wp-block-group>.wp-block-group__inner-container)>:is(.wp-block-group,.bk-box):is(.has-border-color,.has-background,.wp-block-cover):only-child";

		switch ( $what ) {
			case 'lift':
				$css = "$cards{transition:transform .25s,box-shadow .25s}$cards:hover{transform:translateY(-6px);box-shadow:0 2px 4px #1018280f,0 22px 44px -16px #10182842}";
				break;
			case 'glow':
				$css = "$cards{transition:box-shadow .25s}$cards:hover{box-shadow:0 0 0 2px var(--bk-primary,#1f5eff),0 14px 36px -14px var(--bk-primary,#1f5eff)}";
				break;
			case 'zoom':
				$css = ".$class :is(.wp-block-image,.bk-box.wp-block-cover){overflow:clip}.$class .wp-block-image{border-radius:var(--bk-radius,14px)}.$class :is(.wp-block-image img,.bk-box>.wp-block-cover__image-background){transition:transform .5s}.$class :is(.wp-block-image:hover img,.bk-box:hover>.wp-block-cover__image-background){transform:scale(1.05)}";
				break;
			default:
				return '';
		}

		return '@media (hover:hover) and (prefers-reduced-motion:no-preference){' . $css . '}';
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

		if ( 'first' === $what ) {
			return ".$class.$class{order:-1}";
		}

		if ( 'al' === $what ) {
			$sides = array( 'left' => 'flex-start', 'center' => 'center', 'right' => 'flex-end' );

			return isset( $sides[ $value ] ) ? ".$class{text-align:$value!important;justify-content:{$sides[ $value ]}!important}.$class.bk-size>*{margin-inline:" . array( 'left' => '0 auto', 'center' => 'auto', 'right' => 'auto 0' )[ $value ] . '!important}' : '';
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
