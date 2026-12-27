<?php
/**
 * The blocks of Mantrio in the block editor, in one group of their own.
 *
 * Most of them are ready arrangements of WordPress blocks (variations): tabs, a price, a note, a slider. They can be changed
 * like every other block and stay when the plugin goes. Only what WordPress cannot do itself is a block of its own: lists,
 * forms, countdown, map, share and contents.
 *
 * @package Mantrio
 */

namespace Mantrio\Blocks;

use Mantrio\Design\Classes;
use Mantrio\Design\Styles;
use Mantrio\News\Types;
use Mantrio\Patterns\Blocks;
use Mantrio\Patterns\Library;
use Mantrio\Patterns\Older;
use Mantrio\Patterns\Tone;

defined( 'ABSPATH' ) || exit;

/**
 * Group class.
 */
final class Group {

	const SLUG   = 'mantrio';
	const SCRIPT = 'mantrio-blocks';

	/**
	 * The icon of each block, from Lucide.
	 */
	const ICONS = array(
		'section'   => 'rectangle-horizontal',
		'hero'      => 'panel-top',
		'cards'     => 'columns-3',
		'iconbox'   => 'badge-check',
		'icon'      => 'smile',
		'tabs'      => 'app-window',
		'answers'   => 'circle-help',
		'slider'    => 'gallery-horizontal',
		'price'     => 'tag',
		'number'    => 'hash',
		'bar'       => 'chart-bar',
		'stars'     => 'star',
		'review'    => 'quote',
		'note'      => 'info',
		'action'    => 'megaphone',
		'person'    => 'user',
		'steps'     => 'list-ordered',
		'table'     => 'table',
		'download'  => 'file-down',
		'compare'   => 'square-split-horizontal',
		'videos'    => 'circle-play',
		'links'     => 'link',
		'posts'     => 'layout-grid',
		'list'      => 'list',
		'form'      => 'mail',
		'countdown' => 'timer',
		'map'       => 'map-pin',
		'share'     => 'share-2',
		'contents'  => 'table-of-contents',
		'way'       => 'chevrons-right',
		'window'    => 'app-window-mac',
		'plugin'    => 'plug',
		'text'      => 'database',
		'photo'     => 'image',
		'data'      => 'database',
	);

	/**
	 * Registers one of our blocks. Its name, texts, attributes and files are in blocks/<name>/block.json, which WordPress.org
	 * reads as well to list the blocks of the plugin. The drawing in there is for that list; the editor gets its own from
	 * assets/blocks.js, so WordPress is given a plain name of an icon.
	 *
	 * @param string $name
	 * @param array  $more
	 */
	public static function block( $name, $more ) {
		register_block_type( MANTRIO_DIR . 'blocks/' . $name, $more );
	}

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_filter( 'block_categories_all', array( __CLASS__, 'category' ) );
		add_action( 'init', array( __CLASS__, 'register' ), 9 );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'data' ), 5 );
		add_action( 'enqueue_block_assets', array( __CLASS__, 'styles' ), 20 );
	}

	/**
	 * First in the list, so that nobody has to look for it.
	 *
	 * @param array[] $all
	 * @return array[]
	 */
	public static function category( $all ) {
		array_unshift(
			$all,
			array( 'slug' => self::SLUG, 'title' => 'Mantrio', 'icon' => null ),
			array( 'slug' => self::SLUG . '-data', 'title' => 'Mantrio: ' . __( 'dynamic data', 'mantrabrain-starter-sites' ), 'icon' => null )
		);

		return $all;
	}

	/**
	 * The script. Its data follow when an editor opens.
	 */
	public static function register() {
		wp_register_script( self::SCRIPT, plugins_url( 'assets/blocks.js', MANTRIO_FILE ), array( 'wp-blocks', 'wp-element', 'wp-i18n', 'wp-block-editor', 'wp-components', 'wp-data', 'wp-hooks', 'wp-compose', 'wp-rich-text', 'wp-escape-html', 'wp-date', 'wp-core-data', 'wp-server-side-render' ), MANTRIO_VERSION, true );
		wp_set_script_translations( self::SCRIPT, 'mantrabrain-starter-sites', MANTRIO_DIR . 'languages' );
	}

	/**
	 * Ready arrangements: title, what it is for, words to find it, HTML of the blocks.
	 *
	 * @return array[]
	 */
	public static function ready() {
		$free = Library::get( 'free' );
		$t    = new Tone( Library::clean_design( array(), $free ), Styles::get() );
		$part = static function ( $kind, $data = array() ) use ( $free, $t ) {
			$fields = $free['fields']['boxes']['fields']['pieces']['fields'];

			return call_user_func( $free['part'], Library::prepared( array( 'kind' => $kind ) + $data, $fields ), $t, false, true, false );
		};
		$text  = __( 'Write something here.', 'mantrabrain-starter-sites' );
		$title = __( 'A title', 'mantrabrain-starter-sites' );
		$go    = array( 'button' => __( 'Read more', 'mantrabrain-starter-sites' ), 'button_url' => '#' );
		$box   = static function ( $inner, $class = '' ) use ( $t ) {
			return $t->card( $inner, '30px', array(), $class ? array( 'className' => $class ) : array() );
		};
		$three = static function ( $one ) use ( $box ) {
			return Blocks::columns( array( $box( $one ), $box( $one ), $box( $one ) ) );
		};
		$slide = static function ( $inner ) {
			return Blocks::group( $inner );
		};

		$all = array(
			'section'  => array( __( 'Section', 'mantrabrain-starter-sites' ), __( 'A part of the page over the full width, with its content in the middle. It can be shown only on some days.', 'mantrabrain-starter-sites' ), 'container row wrapper', $t->section( $t->title( $title ) . $t->text( $text, 'l' ) ) ),
			'hero'     => array( __( 'Opening (hero)', 'mantrabrain-starter-sites' ), __( 'Large title, text and buttons at the top of a page.', 'mantrabrain-starter-sites' ), 'hero banner', $t->section( $t->title( __( 'Say what you do in one line', 'mantrabrain-starter-sites' ), 'xl', 1, true ) . $t->text( $text, 'l', true ) . $t->buttons( $go + array( 'button2' => __( 'Contact', 'mantrabrain-starter-sites' ), 'button2_url' => '#' ), true ) ) ),
			'cards'    => array( __( 'Three cards', 'mantrabrain-starter-sites' ), __( 'Boxes next to each other, each with an icon, a title and a text.', 'mantrabrain-starter-sites' ), 'grid features boxes services', $three( $part( 'icon', array( 'icon' => 'sparkles', 'iconlook' => 'disc' ) ) . Blocks::space( 14 ) . $t->title( $title, 's', 3 ) . $t->text( $text ) ) ),
			'iconbox'  => array( __( 'Icon with a text', 'mantrabrain-starter-sites' ), __( 'An icon, a title and a sentence.', 'mantrabrain-starter-sites' ), 'feature icon box', Blocks::group( $part( 'icon', array( 'icon' => 'star' ) ) . Blocks::space( 12 ) . $t->title( $title, 's', 3 ) . $t->text( $text ) ) ),
			'icon'     => array( __( 'Icon (1,500+)', 'mantrabrain-starter-sites' ), __( 'More than 1,500 icons to choose from, in the colour of the text around it.', 'mantrabrain-starter-sites' ), 'symbol picture', $part( 'icon', array( 'icon' => 'heart' ) ) ),
			'tabs'     => array( __( 'Tabs in a row', 'mantrabrain-starter-sites' ), __( 'Several texts in one place. On a phone they open below each other.', 'mantrabrain-starter-sites' ), 'tab switch', Blocks::tabs( array( array( __( 'First tab', 'mantrabrain-starter-sites' ), $t->text( $text ) ), array( __( 'Second tab', 'mantrabrain-starter-sites' ), $t->text( $text ) ), array( __( 'Third tab', 'mantrabrain-starter-sites' ), $t->text( $text ) ) ), $t ) ),
			'answers'  => array( __( 'Questions and answers', 'mantrabrain-starter-sites' ), __( 'Answers that open with a click.', 'mantrabrain-starter-sites' ), 'faq accordion toggle', Blocks::group( str_repeat( $part( 'answer', array( 'question' => __( 'A question people ask', 'mantrabrain-starter-sites' ), 'text' => __( 'The answer in two or three sentences.', 'mantrabrain-starter-sites' ) ) ), 3 ) ) ),
			'slider'   => array( __( 'Slider', 'mantrabrain-starter-sites' ), __( 'Boxes that move sideways, without a script.', 'mantrabrain-starter-sites' ), 'carousel slideshow', $t->section( Blocks::group( str_repeat( $slide( $box( $t->title( $title, 's', 3 ) . $t->text( $text ) ) ), 5 ), array( 'className' => 'mantrio-slide', 'layout' => array( 'type' => 'grid', 'minimumColumnWidth' => '18rem' ) ) ) ) ),
			'price'    => array( __( 'Price', 'mantrabrain-starter-sites' ), __( 'A card with a price, what is included and a button.', 'mantrabrain-starter-sites' ), 'pricing table plan', $box( $t->title( __( 'Name of the offer', 'mantrabrain-starter-sites' ), 's', 3 ) . $part( 'number', array( 'text' => '100', 'label' => __( 'per month', 'mantrabrain-starter-sites' ) ) ) . Blocks::space( 14 ) . $part( 'list', array( 'text' => __( 'First point<br>Second point<br>Third point', 'mantrabrain-starter-sites' ) ) ) . $t->buttons( $go, false, '22px' ) ) ),
			'number'   => array( __( 'Large number', 'mantrabrain-starter-sites' ), __( 'A number and what it means.', 'mantrabrain-starter-sites' ), 'counter statistic fact', $part( 'number', array( 'text' => '100', 'label' => __( 'What the number means', 'mantrabrain-starter-sites' ) ) ) ),
			'bar'      => array( __( 'Progress bar', 'mantrabrain-starter-sites' ), __( 'Draws a share of a hundred as a bar.', 'mantrabrain-starter-sites' ), 'progress skill percent', $part( 'bar', array( 'label' => __( 'What this share means', 'mantrabrain-starter-sites' ), 'percent' => '60%' ) ) ),
			'stars'    => array( __( 'Stars', 'mantrabrain-starter-sites' ), __( 'A rating, and where it comes from.', 'mantrabrain-starter-sites' ), 'rating review', $part( 'stars', array( 'stars' => '5', 'label' => __( 'Your real rating, and where it stands', 'mantrabrain-starter-sites' ) ) ) ),
			'review'   => array( __( 'Review', 'mantrabrain-starter-sites' ), __( 'What a customer said, with the name.', 'mantrabrain-starter-sites' ), 'testimonial quote', $box( $part( 'quote', array( 'text' => __( 'What somebody said about you.', 'mantrabrain-starter-sites' ), 'label' => __( 'Name, place', 'mantrabrain-starter-sites' ) ) ) ) ),
			'note'     => array( __( 'Note', 'mantrabrain-starter-sites' ), __( 'A box for what people must not miss.', 'mantrabrain-starter-sites' ), 'alert notice callout info box', $part( 'note', array( 'icon' => 'lightbulb', 'label' => __( 'Good to know', 'mantrabrain-starter-sites' ), 'text' => $text ) ) ),
			'action'   => array( __( 'Next step', 'mantrabrain-starter-sites' ), __( 'A box that asks visitors to act.', 'mantrabrain-starter-sites' ), 'cta call to action', $box( $t->title( __( 'Shall we talk?', 'mantrabrain-starter-sites' ), 'm', 2, true ) . $t->text( $text, 'm', true ) . $t->buttons( $go, true, '22px' ) ) ),
			'person'   => array( __( 'Person', 'mantrabrain-starter-sites' ), __( 'Name, role and a few words about somebody in the team.', 'mantrabrain-starter-sites' ), 'team member profile', $box( $part( 'icon', array( 'icon' => 'user', 'iconlook' => 'disc' ) ) . Blocks::space( 14 ) . $t->title( __( 'Name', 'mantrabrain-starter-sites' ), 's', 3 ) . $t->text( __( 'What this person does', 'mantrabrain-starter-sites' ) ) ) ),
			'steps'    => array(
				__( 'Steps', 'mantrabrain-starter-sites' ), __( 'What happens one after the other.', 'mantrabrain-starter-sites' ), 'timeline process history', Blocks::group(
					implode(
						'',
						array_map(
							static function ( $n ) use ( $t, $title, $text ) {
								return Blocks::row( Blocks::group( $t->text( (string) $n, 'l', false, '0', 'heading' ) ) . Blocks::group( $t->title( $title, 's', 3 ) . $t->text( $text, 'm', false, '18px' ) ), 'left', array( 'className' => 'mantrio-order-step', 'nowrap' => true, 'vertical' => 'top', 'style' => array( 'spacing' => array( 'blockGap' => '20px' ) ) ) );
							},
							array( 1, 2, 3 )
						)
					),
					array( 'className' => 'mantrio-order' )
				),
			),
			'table'    => array( __( 'Table with lines', 'mantrabrain-starter-sites' ), __( 'Rows with thin lines between them. It scrolls on a phone.', 'mantrabrain-starter-sites' ), 'compare prices hours', $part( 'table', array( 'heads' => true, 'cells' => __( 'What | When | Price<br>First | Monday | 20<br>Second | Tuesday | 30', 'mantrabrain-starter-sites' ) ) ) ),
		);

		$photo = '<!-- wp:image -->' . "\n" . '<figure class="wp-block-image"><img alt=""/></figure>' . "\n" . '<!-- /wp:image -->' . "\n\n";
		$film  = Blocks::group( '<!-- wp:embed {"providerNameSlug":"youtube","responsive":true} /-->' . "\n\n" . $t->title( $title, 's', 3 ) . $t->text( $text ) );
		$all  += array(
			'download' => array( __( 'File to download', 'mantrabrain-starter-sites' ), __( 'Name, kind and size of a file, with a button.', 'mantrabrain-starter-sites' ), 'pdf attachment brochure form', $part( 'download', array( 'label' => __( 'Name of the file', 'mantrabrain-starter-sites' ), 'about' => 'PDF', 'file' => home_url( '/' ) ) ) ),
			'compare'  => array( __( 'Before and after', 'mantrabrain-starter-sites' ), __( 'Two photos on top of each other, with a line to pull. In the editor they stand side by side.', 'mantrabrain-starter-sites' ), 'image comparison slider renovation', Blocks::row( Blocks::group( $photo . Blocks::paragraph( __( 'Before', 'mantrabrain-starter-sites' ) ) ) . Blocks::group( $photo . Blocks::paragraph( __( 'After', 'mantrabrain-starter-sites' ) ) ), 'left', array( 'nowrap' => true, 'vertical' => 'top', 'className' => 'mantrio-ba' ) ) ),
			'videos'   => array( __( 'Three videos', 'mantrabrain-starter-sites' ), __( 'Films next to each other, each with a title.', 'mantrabrain-starter-sites' ), 'youtube vimeo film playlist', Blocks::columns( array( $film, $film, $film ) ) ),
			'links'    => array( __( 'Page of links', 'mantrabrain-starter-sites' ), __( 'Wide buttons below each other, for the link in your profile.', 'mantrabrain-starter-sites' ), 'bio linktree instagram', Blocks::group( str_repeat( $t->buttons( array( 'full' => true ) + $go, true, '12px' ), 4 ) ) ),
		);

		// Lists of entries and single values come as they stand in a section, without the section.
		$list = self::inside( Library::render( 'posts-cards', Library::example( Library::get( 'posts-cards' ) ) ), 'core/query' );
		if ( $list ) {
			$all['posts'] = array( __( 'Entries of any kind', 'mantrabrain-starter-sites' ), __( 'Articles, products, events: choose the kind in the settings of the block.', 'mantrabrain-starter-sites' ), 'loop query posts dynamic', $list );
		}

		return (array) apply_filters( 'mantrio_ready_blocks', $all );
	}

	/**
	 * The first block with this name.
	 *
	 * @param string $html
	 * @param string $name
	 * @return string
	 */
	private static function inside( $html, $name ) {
		$walk = static function ( $blocks ) use ( &$walk, $name ) {
			foreach ( $blocks as $block ) {
				if ( $name === $block['blockName'] ) {
					return serialize_block( $block );
				}
				$found = $walk( $block['innerBlocks'] );
				if ( $found ) {
					return $found;
				}
			}

			return '';
		};

		return $walk( parse_blocks( $html ) );
	}

	/**
	 * What the script needs, only where blocks are edited.
	 */
	public static function data() {
		$ready = array();

		foreach ( self::ready() as $slug => $row ) {
			$ready[] = array( 'name' => $slug, 'title' => $row[0], 'text' => $row[1], 'words' => explode( ' ', $row[2] ), 'html' => Older::adapt( $row[3] ) );
		}

		$fields = array();
		foreach ( current_user_can( 'edit_others_posts' ) ? Types::for_screen() : array() as $type ) {
			foreach ( $type['fields'] as $field ) {
				$fields[ $field['key'] ] = $field['key'];
			}
		}

		$now  = array();
		$here = array();
		$post = get_post();
		foreach ( Data::choices() as $row ) {
			if ( 0 !== strpos( $row[0], 'entry:' ) ) {
				$now[ $row[0] ] = Data::value( $row[0] );
			} elseif ( $post ) {
				$here[ $row[0] ] = Data::value( $row[0], $post->ID );
			}
		}
		foreach ( $post ? $fields : array() as $key ) {
			$here[ 'field:' . $key ] = Data::value( 'field:' . $key, $post->ID );
		}

		$networks = array();
		foreach ( Extra::networks() as $id => $row ) {
			$networks[] = array( 'value' => $id, 'label' => $row[0] );
		}

		wp_enqueue_script( self::SCRIPT );
		wp_add_inline_script(
			self::SCRIPT,
			'window.mantrioBlocks=' . wp_json_encode(
				array(
					'ready'    => $ready,
					'drawn'    => array_map( array( Classes::class, 'drawing' ), self::ICONS ),
					'icons'    => add_query_arg( 'ver', MANTRIO_VERSION, plugins_url( 'assets/icons.json', MANTRIO_FILE ) ),
					'data'     => Data::choices(),
					'now'      => (object) array_filter( $now ),
					'here'     => (object) array_filter( $here ),
					'post'     => $post ? $post->ID : 0,
					'facts'    => \Mantrio\Core\Access::manage() ? admin_url( 'admin.php?page=mantrio#/settings/business' ) : '',
					'parts'    => Others::choices(),
					'fields'   => array_values( $fields ),
					'networks' => $networks,
				),
				JSON_HEX_TAG | JSON_HEX_AMP
			) . ';',
			'before'
		);
	}

	/**
	 * What only the editor needs: dynamic words can be told from others, blocks with a time carry a note, and small things
	 * stand as they do on the page.
	 *
	 * @return string
	 */
	private static function editor_css() {
		return '.mantrio-data{background:color-mix(in srgb,#0f7a55 14%,transparent);box-shadow:0 1px 0 #0f7a55;border-radius:3px 3px 0 0}'
			. '.mantrio-level .block-list-appender,.mantrio-level .block-editor-button-block-appender{display:none!important}.mantrio-level .wp-block-group .wp-block-group:empty,.mantrio-level [data-block] [data-block]{min-height:0}'
			. ':is(.wp-block-group,.wp-block-column,.wp-block-group__inner-container)>.wp-block-spacer[data-block]{margin-top:0;margin-bottom:0}'
			. '[data-mantrio-when]{outline:1px dashed #0f7a5599;outline-offset:3px}[data-mantrio-when]::after{content:attr(data-mantrio-when);position:absolute;inset-block-start:0;inset-inline-end:0;z-index:2;width:auto!important;height:auto!important;padding:3px 9px;background:#0f7a55;color:#fff;font:500 12px/1.5 system-ui,sans-serif;pointer-events:none}'
			. '.mantrio-share a,.mantrio-contents a{pointer-events:none}';
	}

	/**
	 * The rules of every class the blocks can get, inside the editor. Pages only get those they use.
	 */
	public static function styles() {
		if ( ! is_admin() ) {
			return;
		}

		$names = 'mantrio-pic mantrio-pic-disc mantrio-line mantrio-cells mantrio-box mantrio-whole mantrio-opens mantrio-order ' . implode(
			' ',
			array_map(
				static function ( $n ) {
					return 'mantrio-tabs-' . $n;
				},
				range( 1, 8 )
			)
		);

		wp_register_style( self::SCRIPT, false, array(), MANTRIO_VERSION );
		wp_enqueue_style( self::SCRIPT );
		wp_add_inline_style( self::SCRIPT, Classes::css( $names ) . self::editor_css() );
	}
}
