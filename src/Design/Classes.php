<?php
/**
 * Rules for the classes that fine tuning puts on blocks: mantrio-m-pt-40, mantrio-edge-top-wave, mantrio-move-fade and the like.
 *
 * The name says everything, so a page only gets the rules of the classes it uses, and people who work in the block
 * editor can write such a class by hand.
 *
 * @package Mantrio
 */

namespace Mantrio\Design;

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
		if ( \Mantrio\Core\Settings::has_comma() ) {
			return \Mantrio\Core\Settings::with_points(
				static function () use ( $html ) {
					return self::css( $html );
				}
			);
		}

		if ( false === strpos( $html, 'mantrio-' ) || ! preg_match_all( '/\bmantrio-(?:(?:t|m)-fs-[0-9]+-[0-9]+-[0-9]+|(?:t|m)-(?:pt|pb|fs|al|tx|w|cols|flip|first)(?:-[a-z0-9]+)?|edge-[a-z0-9]+(?:-[a-z]+)?|move-[a-z]+|at-[0-9]+-[0-9]+|gap-[0-9]+|grid(?:-middle)?|mosaic-[0-9]+|span-[0-9]+|hover-[a-z]+|pic(?:-[a-z0-9-]+)?|whole|fill|ba|cells|cats|box|opens|order|story|gone-(?:mobile|tablet|desktop)|tabs-[0-9]+|room-[a-z]+|ground-[a-z0-9]+|place(?:-[0-9]+)?|step|tile)(?![\w-])/', $html, $found ) ) {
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
				$css .= self::icon( (string) substr( $class, strlen( 'mantrio-pic-' ) ) );
			} elseif ( isset( $screens[ $parts[1] ] ) ) {
				$screens[ $parts[1] ] .= self::small( $class, $parts[2], $value );
			} elseif ( 'edge' === $parts[1] ) {
				$css .= self::edge( $class, $parts[2], $value );
				$has  = true;
			} elseif ( 'move' === $parts[1] ) {
				$moves[] = $parts[2];
			} elseif ( 'at' === $parts[1] ) {
				// The same point in both directions of writing: a photo is not turned round.
				$css .= ".$class img{object-position:" . min( 100, (int) $parts[2] ) . '% ' . min( 100, (int) $parts[3] ) . '%}';
			} elseif ( 'gap' === $parts[1] ) {
				// Some themes do not let blocks set the space between them.
				$css .= '.' . $class . '{gap:' . ( $parts[2] > 20 ? 'clamp(20px,4vw,' . (int) $parts[2] . 'px) clamp(14px,4vw,' . (int) $parts[2] . 'px)' : (int) $parts[2] . 'px' ) . '!important}';
			} elseif ( 'mosaic' === $parts[1] ) {
				$css .= self::mosaic( $class, (int) $parts[2] );
			} elseif ( 'span' === $parts[1] ) {
				$css .= '@media (min-width:782px){[class*="mantrio-mosaic-"]>.' . $class . '.' . $class . '{flex:0 0 calc((100% + var(--mantrio-g))*' . max( 1, min( 12, (int) $parts[2] ) ) . '/12 - var(--mantrio-g))!important}}';
			} elseif ( 'hover' === $parts[1] ) {
				$css .= self::hover( $class, $parts[2] );
			} elseif ( 'room' === $parts[1] || 'ground' === $parts[1] ) {
				$css .= Rhythm::css( $class, $parts[1], $parts[2] );
			} elseif ( 'place' === $parts[1] ) {
				$css .= isset( $parts[2] ) ? ".$class{--mantrio-width:" . (int) $parts[2] . 'px}' : self::place();
			} elseif ( 'mantrio-step' === $class ) {
				// A line leads from each number to the next one, over the space between the columns.
				$css .= '.mantrio-step.mantrio-step{display:flex;align-items:center;gap:20px}.mantrio-step>.wp-block-group__inner-container{display:contents}.mantrio-step.mantrio-step p{flex:none;margin:0;font-family:var(--mantrio-font-heading,inherit)!important;font-variant-numeric:lining-nums}.mantrio-step::after{content:"";flex:1;height:1px;background:currentColor}.wp-block-column:last-child>.mantrio-step::after,.mantrio-grid>:last-child>.mantrio-step::after{content:none}'
					. '@media (min-width:782px){.wp-block-column>.mantrio-step::after{margin-inline-end:-12px}}';
			} elseif ( 'mantrio-tile' === $class ) {
				// Where the photo of a person is missing between others: a quiet ground of the same size.
				$css .= '.mantrio-tile.mantrio-tile{display:grid;place-items:center;aspect-ratio:1;min-height:0!important}.mantrio-tile.is-flat{aspect-ratio:4/3}.mantrio-tile>.wp-block-group__inner-container{display:contents}';
			} elseif ( 'tabs' === $parts[1] ) {
				$css .= self::tabs( $class );
			} elseif ( 'gone' === $parts[1] ) {
				$sizes = array( 'mobile' => '(max-width:480px)', 'tablet' => '(min-width:480.02px) and (max-width:782px)', 'desktop' => '(min-width:782.02px)' );
				$css  .= '@media ' . $sizes[ $parts[2] ] . "{.$class.$class{display:none!important}}";
			} elseif ( 'mantrio-opens' === $class ) {
				// Some themes take the sign away that says "this opens".
				$css .= '.mantrio-opens.mantrio-opens>summary{display:flex;align-items:flex-start;justify-content:space-between;gap:20px;list-style:none;cursor:pointer}.mantrio-opens>summary::-webkit-details-marker{display:none}'
					. '.mantrio-opens.mantrio-opens>summary::after{content:"";flex:none;width:9px;height:9px;margin:.42em 4px 0;border:solid currentColor;border-width:0 2px 2px 0;transform:rotate(45deg);transition:transform .2s}.mantrio-opens.mantrio-opens[open]>summary::after{margin-top:.7em;transform:rotate(225deg)}'
					. '@media (prefers-reduced-motion:reduce){.mantrio-opens.mantrio-opens>summary::after{transition:none}}';
			} elseif ( 'mantrio-order' === $class ) {
				// The numbers are as wide as each other, so that the titles stand in one line.
				$css .= '.mantrio-order :is(.mantrio-order-step,.mantrio-order-step>.wp-block-group__inner-container){gap:20px}.mantrio-order .mantrio-order-step>:first-child:not(.wp-block-group__inner-container),.mantrio-order .mantrio-order-step>.wp-block-group__inner-container>:first-child{flex:0 0 1.6em;min-width:34px}.mantrio-order .mantrio-order-step :is(h2,h3,h4):first-child{margin-top:0}';
			} elseif ( 'mantrio-story' === $class ) {
				// Many themes draw a line under every article, also under a small card in a list, by its id.
				$css .= '.wp-block-post-template>.wp-block-post:has(>.mantrio-story){margin-bottom:0!important;padding-bottom:0!important;border-bottom:0!important}';
			} elseif ( 'mantrio-box' === $class ) {
				$css .= '.wp-block-column>.mantrio-box:only-child{height:100%;box-sizing:border-box}.mantrio-box>.wp-block-cover__inner-container{width:100%}';
			} elseif ( 'mantrio-cells' === $class ) {
				// Lines between the rows instead of a frame around every cell.
				$css .= '.mantrio-cells.mantrio-cells{margin:6px 0 0;overflow-x:auto}.mantrio-cells table{width:100%;margin:0;border:0;border-collapse:collapse;font-size:16px}.mantrio-cells.mantrio-cells :is(th,td){padding:13px 20px 13px 0;border:0;border-bottom:1px solid color-mix(in srgb,currentColor 20%,transparent);background:none;text-align:start;vertical-align:top}[dir=rtl] .mantrio-cells.mantrio-cells :is(th,td){padding:13px 0 13px 20px}.mantrio-cells.mantrio-cells thead{border:0}.mantrio-cells.mantrio-cells th{font-size:14px;font-weight:600;border-bottom-color:currentColor}';
			} elseif ( 'mantrio-fill' === $class ) {
				$css .= '.mantrio-fill.mantrio-fill>.wp-block-button{flex:1 0 100%;width:100%}.mantrio-fill .wp-block-button__link{display:block;box-sizing:border-box;width:100%;text-align:center}';
			} elseif ( 'mantrio-ba' === $class ) {
				// The second photo lies on the first and is cut at the line. assets/compare.js moves the line.
				$css .= '.mantrio-ba.mantrio-ba{--mantrio-at:50%;position:relative;display:grid;grid-template-columns:minmax(0,1fr);gap:0;overflow:hidden;border-radius:var(--mantrio-radius,14px)}.mantrio-ba.mantrio-ba>*{grid-area:1/1;position:relative;width:100%;max-width:none;margin:0}.mantrio-ba figure.wp-block-image{margin:0}.mantrio-ba .wp-block-image img{display:block;width:100%;border-radius:0!important}.mantrio-ba>:nth-child(2){clip-path:inset(0 0 0 var(--mantrio-at))}'
					. '.mantrio-ba.mantrio-ba p{position:absolute;bottom:14px;left:14px;margin:0;padding:5px 13px;border-radius:99px;background:rgba(12,16,22,.74);color:#fff;font-weight:600;line-height:1.4}.mantrio-ba.mantrio-ba>:nth-child(2) p{left:auto;right:14px}'
					. '.mantrio-ba::before,.mantrio-ba::after{content:"";position:absolute;z-index:2;left:var(--mantrio-at);transform:translate(-50%,-50%);top:50%;pointer-events:none}.mantrio-ba::before{width:3px;height:100%;background:#fff}.mantrio-ba::after{width:44px;height:44px;border-radius:50%;background:#fff url("data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'24\' height=\'24\' fill=\'none\' stroke=\'%23111\' stroke-width=\'2\' stroke-linecap=\'round\' stroke-linejoin=\'round\'%3E%3Cpath d=\'m9 7-5 5 5 5M15 7l5 5-5 5\'/%3E%3C/svg%3E") center no-repeat;box-shadow:0 2px 14px rgba(0,0,0,.3)}'
					. '.mantrio-ba.mantrio-ba>input{z-index:3;height:100%;padding:0;opacity:0;direction:ltr;cursor:ew-resize;touch-action:pan-y}.mantrio-ba:has(input:focus-visible){outline:3px solid var(--mantrio-primary,currentColor);outline-offset:3px}'
					. '@media (forced-colors:active){.mantrio-ba::before,.mantrio-ba::after{forced-color-adjust:none;outline:1px solid #111}}@media (scripting:none){.mantrio-ba.mantrio-ba{display:flex;gap:14px}.mantrio-ba>:nth-child(2){clip-path:none}.mantrio-ba::before,.mantrio-ba::after{display:none}}';
			} elseif ( 'mantrio-cats' === $class ) {
				// Product categories of WooCommerce as pictures next to each other.
				$css .= '.mantrio-cats ul.wc-block-product-categories-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,200px),1fr));gap:28px;margin:0;padding:0;list-style:none}.mantrio-cats li.wc-block-product-categories-list-item{margin:0}.mantrio-cats li a{display:grid;gap:12px;color:var(--mantrio-ink,inherit);font-weight:600;text-decoration:none}.mantrio-cats li a:hover{text-decoration:underline;text-underline-offset:.14em}.mantrio-cats .wc-block-product-categories-list-item__image{display:block;width:100%;max-width:none;margin:0;border:0;padding:0}.mantrio-cats .wc-block-product-categories-list-item__image img{display:block;width:100%;aspect-ratio:1;object-fit:cover;border-radius:var(--mantrio-radius,14px)}';
			} elseif ( 'mantrio-whole' === $class ) {
				// The first button of the box is its link; its area reaches to the edges.
				$css .= '.mantrio-whole{position:relative}.mantrio-whole .wp-block-button:first-child .wp-block-button__link{position:static}.mantrio-whole .wp-block-button:first-child .wp-block-button__link::after{content:"";position:absolute;inset:0;z-index:1}';
			} elseif ( 'mantrio-grid' === $class ) {
				$css .= '.mantrio-grid>.wp-block-group>.wp-block-group:only-child{height:100%;box-sizing:border-box}';
			} elseif ( 'mantrio-grid-middle' === $class ) {
				$css .= '.mantrio-grid-middle{align-items:center}';
			}
		}

		if ( $has ) {
			// The shape is cut out of the section, which lies a little over its neighbour. So it fits every background.
			$css .= '[class*="mantrio-edge-"]{position:relative;z-index:1;--mantrio-full:linear-gradient(#000 0 0);-webkit-mask:var(--mantrio-mask);mask:var(--mantrio-mask);'
				. '--mantrio-mask:var(--mantrio-et,var(--mantrio-full)) top/100% calc(var(--mantrio-ht,0px) + 1px) no-repeat,var(--mantrio-eb,var(--mantrio-full)) bottom/100% calc(var(--mantrio-hb,0px) + 1px) no-repeat,var(--mantrio-full) 0 var(--mantrio-ht,0px)/100% calc(100% - var(--mantrio-ht,0px) - var(--mantrio-hb,0px)) no-repeat}';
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

		return '<svg class="mantrio-sign is-' . $name . '" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="' . $fill . '" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ( isset( $signs[ $name ] ) ? $signs[ $name ] : self::drawing( $name ) ) . '</svg>';
	}

	/**
	 * An icon is a shape through which the colour of the text is seen. Only the icons of a page are sent with it.
	 *
	 * @param string $name Empty for what all of them share.
	 * @return string
	 */
	private static function icon( $name ) {
		if ( '' === $name ) {
			return '.mantrio-pic.mantrio-pic{display:grid;place-items:center;flex:none!important;width:auto!important;aspect-ratio:1;margin:0}.mantrio-pic::before{content:"";width:100%;height:100%;background:currentColor;-webkit-mask:var(--mantrio-i) center/contain no-repeat;mask:var(--mantrio-i) center/contain no-repeat}@media (forced-colors:active){.mantrio-pic::before{forced-color-adjust:none;background:CanvasText}}'
				. '.mantrio-line>*{margin-top:0;margin-bottom:0}.mantrio-line>:is(.wp-block-group:has(>.mantrio-pic),.wp-block-buttons){flex:none}.mantrio-line>.mantrio-line{flex:1;min-width:0}';
		}
		if ( 'disc' === $name ) {
			return '.mantrio-pic.mantrio-pic-disc{border-radius:min(var(--mantrio-radius,14px),24px);background:color-mix(in srgb,currentColor 13%,transparent)}.mantrio-pic.mantrio-pic-disc::before{width:50%;height:50%}';
		}

		$svg = self::drawing( $name );

		return $svg ? '.mantrio-pic-' . $name . '{--mantrio-i:url("data:image/svg+xml,' . rawurlencode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#000" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">' . $svg . '</svg>' ) . '")}' : '';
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

		return ".$class.$class{--mantrio-g:" . ( $gap > 14 ? 'clamp(14px,' . round( $gap / 10, 1 ) . "vw,{$gap}px)" : $gap . 'px' ) . ";gap:var(--mantrio-g)!important}.$class+.$class{margin-top:var(--mantrio-g)!important}"
			. ".$class>.mantrio-stack{display:flex;flex-direction:column;gap:var(--mantrio-g)}.$class>.mantrio-stack>*{display:grid;flex:1 1 auto;margin:0!important}.$class>.mantrio-stack>*>.wp-block-group__inner-container{display:grid}.$class:has(+.$class){margin-bottom:0!important}"
			. "@media (max-width:781px){.$class.$class>.mantrio-m-half.mantrio-m-half{flex:0 0 calc(50% - var(--mantrio-g)/2 - .5px)!important}.$class.$class:not(:has(>*>.mantrio-box)){row-gap:max(var(--mantrio-g),32px)!important}}";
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
				. "{$s}details>summary{padding-inline:4px}{$s}details[open]>summary{border-bottom-color:var(--mantrio-primary,currentColor);pointer-events:none}{$s}details:not([open])>summary{opacity:.72}{$s}details>summary:hover{opacity:1}"
				// The title of a tab in its own text: only here, where the text stands far from the tab.
				. "$c .mantrio-tabname.mantrio-tabname{display:block}"
				. "{$s}details::details-content{grid-area:2/1/3/-1;align-self:start}{$s}details>:not(summary){margin-top:0!important;padding-top:28px}"
				. $places;
		};

		// In a column its width decides, everywhere else that of the window.
		return "$class .mantrio-tabname{display:none}" . '@supports selector(::details-content){@media (min-width:782px){' . $at( "$class:not(.wp-block-column>*)" ) . '}'
			. ".wp-block-column:has(>$class){container:mantrio-col/inline-size}@container mantrio-col (min-width:460px){" . $at( ".wp-block-column>$class" ) . '}}';
	}

	/**
	 * An opening whose photo reaches the edge of the screen, with a card on its corner. On a phone the photo stands below the
	 * words and the card on its lower edge.
	 *
	 * @return string
	 */
	private static function place() {
		$edge  = 'max(24px,calc(50% - var(--mantrio-width,1160px)/2))';
		$near  = 'clamp(28px,6.5vw,88px)';
		// Stronger than the rules of Styles for columns on a page from right to left.
		$words = '.mantrio-place-words.mantrio-place-words.mantrio-place-words.mantrio-place-words.mantrio-place-words';
		$side  = '.mantrio-place .mantrio-place-photo';
		$card  = '.mantrio-place .mantrio-place-card.mantrio-place-card';

		return '.mantrio-place>.mantrio-place-in.mantrio-place-in,.mantrio-place>*>.mantrio-place-in.mantrio-place-in{gap:0!important;max-width:none!important;margin:0!important}'
			. "$side .wp-block-image img{border-radius:0!important}$card{position:relative;z-index:1;box-sizing:border-box}"
			. '@media (min-width:782px){'
			. "{$words}{padding-inline:$edge $near!important}.mantrio-place .mantrio-place-photo~{$words}{padding-inline:$near $edge!important}"
			. "$side{position:relative;display:flex;flex-direction:column;justify-content:flex-end;min-height:clamp(480px,47vw,720px)}$side>.wp-block-group__inner-container{display:contents}"
			. "$side>.wp-block-image{position:absolute;inset:0;margin:0}$side>.wp-block-image img{width:100%;height:100%;aspect-ratio:auto!important;object-fit:cover}"
			. "$card{width:min(340px,calc(100% - 20px));margin:0!important;margin-block:120px clamp(24px,3.4vw,48px)!important;margin-inline-start:calc(-1*clamp(18px,3.75vw,48px))!important}"
			. '.mantrio-place .mantrio-place-photo:not(:last-child) .mantrio-place-card{align-self:flex-end;margin-inline:auto calc(-1*clamp(18px,3.75vw,48px))!important}}'
			// On a phone the words, the photo and the card should come soon after each other.
			. "@media (max-width:781px){{$side}>.wp-block-image img{width:100%;aspect-ratio:4/3!important;object-fit:cover}{$words}{order:-1;padding-inline:24px!important;padding-bottom:36px!important}$card{margin:-56px 20px 0!important}.mantrio-place:has(.mantrio-place-card){padding-bottom:20px!important}}";
	}

	/**
	 * What a card or a photo does under the pointer.
	 *
	 * @param string $class
	 * @param string $what
	 * @return string
	 */
	private static function hover( $class, $what ) {
		$cards = ".$class :is(.wp-block-column,.mantrio-stack>.wp-block-group,.mantrio-stack>.wp-block-group>.wp-block-group__inner-container,.mantrio-grid>.wp-block-group,.mantrio-grid>.wp-block-group>.wp-block-group__inner-container)>:is(.wp-block-group,.mantrio-box):is(.has-border-color,.has-background,.wp-block-cover):only-child";

		switch ( $what ) {
			case 'lift':
				$css = "$cards{transition:transform .25s,box-shadow .25s}$cards:hover{transform:translateY(-6px);box-shadow:0 2px 4px #1018280f,0 22px 44px -16px #10182842}";
				break;
			case 'glow':
				$css = "$cards{transition:box-shadow .25s}$cards:hover{box-shadow:0 0 0 2px var(--mantrio-primary,#1f5eff),0 14px 36px -14px var(--mantrio-primary,#1f5eff)}";
				break;
			case 'zoom':
				$css = ".$class :is(.wp-block-image,.mantrio-box.wp-block-cover){overflow:clip}.$class .wp-block-image{border-radius:var(--mantrio-radius,14px)}.$class :is(.wp-block-image img,.mantrio-box>.wp-block-cover__image-background){transition:transform .5s}.$class :is(.wp-block-image:hover img,.mantrio-box:hover>.wp-block-cover__image-background){transform:scale(1.05)}";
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

			return isset( $sides[ $value ] ) ? ".$class{text-align:$value!important;justify-content:{$sides[ $value ]}!important}.$class.mantrio-size>*{margin-inline:" . array( 'left' => '0 auto', 'center' => 'auto', 'right' => 'auto 0' )[ $value ] . '!important}' . ( 'center' === $value ? '' : "[dir=rtl] .$class{justify-content:$value!important}[dir=rtl] .$class.mantrio-size>*{margin-inline:" . ( 'left' === $value ? 'auto 0' : '0 auto' ) . '!important}' ) : '';
		}

		if ( 'tx' === $what ) {
			return in_array( $value, array( 'left', 'center' ), true ) ? self::texts( $class, 'center' === $value ) : '';
		}

		if ( 'fs' === $what && preg_match( '/-fs-(\d+)-(\d+)-(\d+)$/', $class, $m ) ) {
			// Smallest, hundredths of the width of the screen, largest.
			return ".$class{font-size:clamp(" . min( 400, (int) $m[1] ) . 'px,' . min( 5000, (int) $m[2] ) / 100 . 'vw,' . min( 400, (int) $m[3] ) . 'px)!important}';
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
				return ".$class.mantrio-size>*{max-width:" . min( 100, $value ) . '%!important}';
			case 'cols':
				return ".$class .mantrio-grid{grid-template-columns:repeat(" . max( 1, min( 6, $value ) ) . ',minmax(0,1fr))!important}';
		}

		return '';
	}

	/**
	 * All texts and buttons of a section at the start or in the middle on a small screen. A part with a place of its own
	 * keeps that.
	 *
	 * @param string $class
	 * @param bool   $is_center
	 * @return string
	 */
	private static function texts( $class, $is_center ) {
		$text   = ".$class :is(.wp-block-heading,.wp-block-post-title,p[class*=\"has-\"])";
		$button = ".$class .wp-block-buttons";
		$draw   = static function ( $which ) use ( $text, $button, $is_center ) {
			return "$text$which{text-align:" . ( $is_center ? 'center' : 'start' ) . "!important}$button$which{justify-content:" . ( $is_center ? 'center' : 'flex-start' ) . '!important}';
		};
		$css    = $draw( ':not([class*="-al-"],.mantrio-keeps)' )
			// Groups that hold the lines short stand there, too. The one that only gives the section its height does not count.
			. ".$class .wp-block-group.is-layout-constrained:not(.$class.is-layout-flex>*)>:not(.alignleft,.alignright,.alignfull){margin-inline:" . ( $is_center ? 'auto' : '0 auto' ) . '!important}';

		// On a tablet also the parts that only have a place of their own for the phone.
		return 0 === strpos( $class, 'mantrio-t-' ) ? $css . '@media (min-width:' . self::SCREENS['m'] . '.02px){' . $draw( '[class*="-m-al-"]:not([class*="-t-al-"],.mantrio-keeps)' ) . '}' : $css;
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

			return ".$class{--mantrio-edge:clamp(" . round( $size * 0.45 ) . 'px,' . round( $size / 12.8, 2 ) . "vw,{$size}px)}";
		}

		if ( ! isset( self::SHAPES[ $shape ] ) || ! in_array( $side, array( 'top', 'bottom' ), true ) ) {
			return '';
		}

		$path = '%3Cpath d=\'' . self::SHAPES[ $shape ] . '\'' . ( 'bottom' === $side ? ' transform=\'matrix(1 0 0 -1 0 10)\'' : '' ) . '/%3E';
		$url  = 'url("data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 100 10\' preserveAspectRatio=\'none\'%3E' . $path . '%3C/svg%3E")';
		$s    = 'top' === $side ? 't' : 'b';

		return ".$class{--mantrio-e$s:$url;--mantrio-h$s:var(--mantrio-edge,48px);margin-$side:calc(var(--mantrio-edge,48px)*-1)!important}";
	}

	/**
	 * What moves when a section comes into view: its content, not the photo behind it. The first section of a page never
	 * moves, because it has to be there at once.
	 *
	 * @param string $class For example .mantrio-move-fade, or nothing for all sections.
	 * @return string
	 */
	public static function moving( $class = '' ) {
		return ':is(.mantrio-section~.mantrio-section' . $class . ',.mantrio-slot~.mantrio-slot .mantrio-section' . $class . ')>:not(.wp-block-cover__image-background,.wp-block-cover__background)';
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
				$css .= self::moving( '.mantrio-move-none' ) . '{animation:none!important}';
			} elseif ( isset( $from[ $name ] ) ) {
				$css .= self::moving( '.mantrio-move-' . $name ) . "{animation:mantrio-$name linear both!important;animation-timeline:view()!important;animation-range:entry 0% entry min(260px,85%)!important}@keyframes mantrio-$name{from{" . $from[ $name ] . '}}' . ( in_array( $name, array( 'left', 'right' ), true ) ? ".mantrio-move-$name{overflow-x:clip}" : '' );
			}
		}

		return $css ? '@media screen and (prefers-reduced-motion:no-preference){@supports (animation-timeline:view()){' . $css . '}}' : '';
	}
}
