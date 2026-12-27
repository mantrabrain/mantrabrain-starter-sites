<?php
/**
 * The blocks of Blocklify in the block editor, in one group of their own.
 *
 * Most of them are ready arrangements of WordPress blocks (variations): tabs, a price, a note, a slider. They can be changed
 * like every other block and stay when the plugin goes. Only what WordPress cannot do itself is a block of its own: lists,
 * forms, countdown, map, share and contents.
 *
 * @package Blocklify
 */

namespace Blocklify\Blocks;

use Blocklify\Design\Classes;
use Blocklify\Design\Styles;
use Blocklify\News\Types;
use Blocklify\Patterns\Blocks;
use Blocklify\Patterns\Library;
use Blocklify\Patterns\Older;
use Blocklify\Patterns\Tone;

defined( 'ABSPATH' ) || exit;

/**
 * Group class.
 */
final class Group {

	const SLUG   = 'blocklify';
	const SCRIPT = 'blocklify-ai-blocks';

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
			array( 'slug' => self::SLUG, 'title' => 'Blocklify', 'icon' => null ),
			array( 'slug' => self::SLUG . '-data', 'title' => 'Blocklify: ' . __( 'dynamic data', 'blocklify-ai' ), 'icon' => null )
		);

		return $all;
	}

	/**
	 * The script. Its data follow when an editor opens.
	 */
	public static function register() {
		wp_register_script( self::SCRIPT, plugins_url( 'assets/blocks.js', BLOCKLIFY_AI_FILE ), array( 'wp-blocks', 'wp-element', 'wp-i18n', 'wp-block-editor', 'wp-components', 'wp-data', 'wp-hooks', 'wp-compose', 'wp-rich-text', 'wp-escape-html', 'wp-date', 'wp-core-data', 'wp-server-side-render' ), BLOCKLIFY_AI_VERSION, true );
		wp_set_script_translations( self::SCRIPT, 'blocklify-ai', BLOCKLIFY_AI_DIR . 'languages' );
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
		$text  = __( 'Write something here.', 'blocklify-ai' );
		$title = __( 'A title', 'blocklify-ai' );
		$go    = array( 'button' => __( 'Read more', 'blocklify-ai' ), 'button_url' => '#' );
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
			'section'  => array( __( 'Section', 'blocklify-ai' ), __( 'A part of the page over the full width, with its content in the middle. It can be shown only on some days.', 'blocklify-ai' ), 'container row wrapper', $t->section( $t->title( $title ) . $t->text( $text, 'l' ) ) ),
			'hero'     => array( __( 'Opening (hero)', 'blocklify-ai' ), __( 'Large title, text and buttons at the top of a page.', 'blocklify-ai' ), 'hero banner', $t->section( $t->title( __( 'Say what you do in one line', 'blocklify-ai' ), 'xl', 1, true ) . $t->text( $text, 'l', true ) . $t->buttons( $go + array( 'button2' => __( 'Contact', 'blocklify-ai' ), 'button2_url' => '#' ), true ) ) ),
			'cards'    => array( __( 'Three cards', 'blocklify-ai' ), __( 'Boxes next to each other, each with an icon, a title and a text.', 'blocklify-ai' ), 'grid features boxes services', $three( $part( 'icon', array( 'icon' => 'sparkles', 'iconlook' => 'disc' ) ) . Blocks::space( 14 ) . $t->title( $title, 's', 3 ) . $t->text( $text ) ) ),
			'iconbox'  => array( __( 'Icon with a text', 'blocklify-ai' ), __( 'An icon, a title and a sentence.', 'blocklify-ai' ), 'feature icon box', Blocks::group( $part( 'icon', array( 'icon' => 'star' ) ) . Blocks::space( 12 ) . $t->title( $title, 's', 3 ) . $t->text( $text ) ) ),
			'icon'     => array( __( 'Icon (1,500+)', 'blocklify-ai' ), __( 'More than 1,500 icons to choose from, in the colour of the text around it.', 'blocklify-ai' ), 'symbol picture', $part( 'icon', array( 'icon' => 'heart' ) ) ),
			'tabs'     => array( __( 'Tabs in a row', 'blocklify-ai' ), __( 'Several texts in one place. On a phone they open below each other.', 'blocklify-ai' ), 'tab switch', Blocks::tabs( array( array( __( 'First tab', 'blocklify-ai' ), $t->text( $text ) ), array( __( 'Second tab', 'blocklify-ai' ), $t->text( $text ) ), array( __( 'Third tab', 'blocklify-ai' ), $t->text( $text ) ) ), $t ) ),
			'answers'  => array( __( 'Questions and answers', 'blocklify-ai' ), __( 'Answers that open with a click.', 'blocklify-ai' ), 'faq accordion toggle', Blocks::group( str_repeat( $part( 'answer', array( 'question' => __( 'A question people ask', 'blocklify-ai' ), 'text' => __( 'The answer in two or three sentences.', 'blocklify-ai' ) ) ), 3 ) ) ),
			'slider'   => array( __( 'Slider', 'blocklify-ai' ), __( 'Boxes that move sideways, without a script.', 'blocklify-ai' ), 'carousel slideshow', $t->section( Blocks::group( str_repeat( $slide( $box( $t->title( $title, 's', 3 ) . $t->text( $text ) ) ), 5 ), array( 'className' => 'bk-slide', 'layout' => array( 'type' => 'grid', 'minimumColumnWidth' => '18rem' ) ) ) ) ),
			'price'    => array( __( 'Price', 'blocklify-ai' ), __( 'A card with a price, what is included and a button.', 'blocklify-ai' ), 'pricing table plan', $box( $t->title( __( 'Name of the offer', 'blocklify-ai' ), 's', 3 ) . $part( 'number', array( 'text' => '100', 'label' => __( 'per month', 'blocklify-ai' ) ) ) . Blocks::space( 14 ) . $part( 'list', array( 'text' => __( 'First point<br>Second point<br>Third point', 'blocklify-ai' ) ) ) . $t->buttons( $go, false, '22px' ) ) ),
			'number'   => array( __( 'Large number', 'blocklify-ai' ), __( 'A number and what it means.', 'blocklify-ai' ), 'counter statistic fact', $part( 'number', array( 'text' => '100', 'label' => __( 'What the number means', 'blocklify-ai' ) ) ) ),
			'bar'      => array( __( 'Progress bar', 'blocklify-ai' ), __( 'Draws a share of a hundred as a bar.', 'blocklify-ai' ), 'progress skill percent', $part( 'bar', array( 'label' => __( 'What this share means', 'blocklify-ai' ), 'percent' => '60%' ) ) ),
			'stars'    => array( __( 'Stars', 'blocklify-ai' ), __( 'A rating, and where it comes from.', 'blocklify-ai' ), 'rating review', $part( 'stars', array( 'stars' => '5', 'label' => __( 'Your real rating, and where it stands', 'blocklify-ai' ) ) ) ),
			'review'   => array( __( 'Review', 'blocklify-ai' ), __( 'What a customer said, with the name.', 'blocklify-ai' ), 'testimonial quote', $box( $part( 'quote', array( 'text' => __( 'What somebody said about you.', 'blocklify-ai' ), 'label' => __( 'Name, place', 'blocklify-ai' ) ) ) ) ),
			'note'     => array( __( 'Note', 'blocklify-ai' ), __( 'A box for what people must not miss.', 'blocklify-ai' ), 'alert notice callout info box', $part( 'note', array( 'icon' => 'lightbulb', 'label' => __( 'Good to know', 'blocklify-ai' ), 'text' => $text ) ) ),
			'action'   => array( __( 'Next step', 'blocklify-ai' ), __( 'A box that asks visitors to act.', 'blocklify-ai' ), 'cta call to action', $box( $t->title( __( 'Shall we talk?', 'blocklify-ai' ), 'm', 2, true ) . $t->text( $text, 'm', true ) . $t->buttons( $go, true, '22px' ) ) ),
			'person'   => array( __( 'Person', 'blocklify-ai' ), __( 'Name, role and a few words about somebody in the team.', 'blocklify-ai' ), 'team member profile', $box( $part( 'icon', array( 'icon' => 'user', 'iconlook' => 'disc' ) ) . Blocks::space( 14 ) . $t->title( __( 'Name', 'blocklify-ai' ), 's', 3 ) . $t->text( __( 'What this person does', 'blocklify-ai' ) ) ) ),
			'steps'    => array( __( 'Steps', 'blocklify-ai' ), __( 'What happens one after the other.', 'blocklify-ai' ), 'timeline process history', Blocks::group( implode( '', array_map( static function ( $n ) use ( $t, $title, $text ) {
				return Blocks::row( Blocks::group( $t->text( (string) $n, 'l', false, '0', 'heading' ) ) . Blocks::group( $t->title( $title, 's', 3 ) . $t->text( $text, 'm', false, '18px' ) ), 'left', array( 'className' => 'bk-order-step', 'nowrap' => true, 'vertical' => 'top', 'style' => array( 'spacing' => array( 'blockGap' => '20px' ) ) ) );
			}, array( 1, 2, 3 ) ) ), array( 'className' => 'bk-order' ) ) ),
			'table'    => array( __( 'Table with lines', 'blocklify-ai' ), __( 'Rows with thin lines between them. It scrolls on a phone.', 'blocklify-ai' ), 'compare prices hours', $part( 'table', array( 'heads' => true, 'cells' => __( 'What | When | Price<br>First | Monday | 20<br>Second | Tuesday | 30', 'blocklify-ai' ) ) ) ),
		);

		$photo = '<!-- wp:image -->' . "\n" . '<figure class="wp-block-image"><img alt=""/></figure>' . "\n" . '<!-- /wp:image -->' . "\n\n";
		$film  = Blocks::group( '<!-- wp:embed {"providerNameSlug":"youtube","responsive":true} /-->' . "\n\n" . $t->title( $title, 's', 3 ) . $t->text( $text ) );
		$all  += array(
			'download' => array( __( 'File to download', 'blocklify-ai' ), __( 'Name, kind and size of a file, with a button.', 'blocklify-ai' ), 'pdf attachment brochure form', $part( 'download', array( 'label' => __( 'Name of the file', 'blocklify-ai' ), 'about' => 'PDF', 'file' => home_url( '/' ) ) ) ),
			'compare'  => array( __( 'Before and after', 'blocklify-ai' ), __( 'Two photos on top of each other, with a line to pull. In the editor they stand side by side.', 'blocklify-ai' ), 'image comparison slider renovation', Blocks::row( Blocks::group( $photo . Blocks::paragraph( __( 'Before', 'blocklify-ai' ) ) ) . Blocks::group( $photo . Blocks::paragraph( __( 'After', 'blocklify-ai' ) ) ), 'left', array( 'nowrap' => true, 'vertical' => 'top', 'className' => 'bk-ba' ) ) ),
			'videos'   => array( __( 'Three videos', 'blocklify-ai' ), __( 'Films next to each other, each with a title.', 'blocklify-ai' ), 'youtube vimeo film playlist', Blocks::columns( array( $film, $film, $film ) ) ),
			'links'    => array( __( 'Page of links', 'blocklify-ai' ), __( 'Wide buttons below each other, for the link in your profile.', 'blocklify-ai' ), 'bio linktree instagram', Blocks::group( str_repeat( $t->buttons( array( 'full' => true ) + $go, true, '12px' ), 4 ) ) ),
		);

		// Lists of entries and single values come as they stand in a section, without the section.
		$list = self::inside( Library::render( 'posts-cards', Library::example( Library::get( 'posts-cards' ) ) ), 'core/query' );
		if ( $list ) {
			$all['posts'] = array( __( 'Entries of any kind', 'blocklify-ai' ), __( 'Articles, products, events: choose the kind in the settings of the block.', 'blocklify-ai' ), 'loop query posts dynamic', $list );
		}

		return (array) apply_filters( 'blocklify_ai_ready_blocks', $all );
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
			'window.blocklifyAiBlocks=' . wp_json_encode(
				array(
					'ready'    => $ready,
					'drawn'    => array_map( array( Classes::class, 'drawing' ), self::ICONS ),
					'icons'    => add_query_arg( 'ver', BLOCKLIFY_AI_VERSION, plugins_url( 'assets/icons.json', BLOCKLIFY_AI_FILE ) ),
					'data'     => Data::choices(),
					'now'      => (object) array_filter( $now ),
					'here'     => (object) array_filter( $here ),
					'post'     => $post ? $post->ID : 0,
					'facts'    => \Blocklify\Core\Access::manage() ? admin_url( 'admin.php?page=blocklify-ai#/settings/business' ) : '',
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
		return '.bk-data{background:color-mix(in srgb,#0f7a55 14%,transparent);box-shadow:0 1px 0 #0f7a55;border-radius:3px 3px 0 0}'
			. '.bk-level .block-list-appender,.bk-level .block-editor-button-block-appender{display:none!important}.bk-level .wp-block-group .wp-block-group:empty,.bk-level [data-block] [data-block]{min-height:0}'
			. ':is(.wp-block-group,.wp-block-column,.wp-block-group__inner-container)>.wp-block-spacer[data-block]{margin-top:0;margin-bottom:0}'
			. '[data-bk-when]{outline:1px dashed #0f7a5599;outline-offset:3px}[data-bk-when]::after{content:attr(data-bk-when);position:absolute;inset-block-start:0;inset-inline-end:0;z-index:2;width:auto!important;height:auto!important;padding:3px 9px;background:#0f7a55;color:#fff;font:500 12px/1.5 system-ui,sans-serif;pointer-events:none}'
			. '.bk-share a,.bk-contents a{pointer-events:none}';
	}

	/**
	 * The rules of every class the blocks can get, inside the editor. Pages only get those they use.
	 */
	public static function styles() {
		if ( ! is_admin() ) {
			return;
		}

		$names = 'bk-pic bk-pic-disc bk-line bk-cells bk-box bk-whole bk-opens bk-order ' . implode( ' ', array_map( static function ( $n ) {
			return 'bk-tabs-' . $n;
		}, range( 1, 8 ) ) );

		wp_register_style( self::SCRIPT, false, array(), BLOCKLIFY_AI_VERSION );
		wp_enqueue_style( self::SCRIPT );
		wp_add_inline_style( self::SCRIPT, Classes::css( $names ) . self::editor_css() );
	}
}
