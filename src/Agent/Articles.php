<?php
/**
 * Articles of the blog as an app reads and writes them: plain text with a few signs. "## " begins a title, "- " an entry of a
 * list, "1. " one with a number, "> " a quote. **bold**, *slanted* and [words](address) work.
 *
 * What these signs cannot say, such as a gallery or a table, stands in the text as {{part 3: gallery}} and is put back as it was.
 * Drafts change at once, and WordPress keeps the earlier version. What visitors see changes only after the yes of a person.
 *
 * @package Mantrio
 */

namespace Mantrio\Agent;

use Mantrio\Core\Text;

defined( 'ABSPATH' ) || exit;

/**
 * Articles class.
 */
final class Articles {

	/** States in which nobody but the authors sees an article. In all others, also those of other plugins, a person says yes. */
	const DRAFT = array( 'draft', 'pending', 'auto-draft' );

	/** Elements that are one piece of a text of the time before blocks. */
	const WHOLE = 'p|h[1-6]|ul|ol|dl|blockquote|pre|script|style|textarea|table|div|figure|section|article|aside|form|video|audio|iframe|details';

	/*
	 * From blocks to text.
	 */

	/**
	 * The pieces of an article, one after the other.
	 *
	 * @param string $content
	 * @return array[] raw: as it is stored. text: with signs, or null for what only stands in its place. name: what it is.
	 */
	private static function pieces( $content ) {
		$list = array();

		foreach ( has_blocks( $content ) ? self::cut( $content ) : array( array( false, $content ) ) as $row ) {
			list( $is_block, $raw ) = $row;

			if ( ! $is_block ) {
				$list = array_merge( $list, self::old( has_blocks( $content ) ? $raw : wpautop( $raw ) ) );
				continue;
			}

			$block = parse_blocks( $raw );
			$block = 1 === count( $block ) && null !== $block[0]['blockName'] ? $block[0] : null;
			$name  = $block ? preg_replace( '~^core/~', '', $block['blockName'] ) : 'block';
			$text  = $block ? self::sure( self::text( $block, $raw ), $raw ) : null;

			$list[] = array( 'raw' => $raw, 'text' => $text, 'name' => 'paragraph' === $name && '' === trim( wp_strip_all_tags( $raw ) ) && false === stripos( $raw, '<img' ) ? 'empty line' : $name );
		}

		return $list;
	}

	/**
	 * Cut an article between its outermost blocks. Every letter stays as it is stored, which parsing and putting together again
	 * would not promise.
	 *
	 * @param string $content
	 * @return array[] Whether it is a block, the source.
	 */
	private static function cut( $content ) {
		$list = array();
		$deep = 0;
		$from = 0;

		preg_match_all( '~<!--\s+(/)?wp:[a-z][a-z0-9_-]*(?:/[a-z][a-z0-9_-]*)?\s+(?:\{(?:(?:[^}]+|\}+(?=\})|(?!\}\s+/?-->).)*+)?\}\s+)?(/)?-->~s', $content, $marks, PREG_OFFSET_CAPTURE | PREG_SET_ORDER );

		foreach ( $marks as $mark ) {
			$at     = $mark[0][1];
			$end    = $at + strlen( $mark[0][0] );
			$closes = isset( $mark[1] ) && '/' === $mark[1][0];
			$alone  = isset( $mark[2] ) && '/' === $mark[2][0];

			if ( ! $deep && $closes ) {
				continue;
			}
			if ( ! $deep ) {
				$list[] = array( false, substr( $content, $from, $at - $from ) );
				$from   = $at;
			}

			$deep += $alone ? 0 : ( $closes ? -1 : 1 );

			if ( ! $deep ) {
				$list[] = array( true, substr( $content, $from, $end - $from ) );
				$from   = $end;
			}
		}

		$list[] = array( (bool) $deep, substr( $content, $from ) );

		return array_filter(
			$list,
			static function ( $row ) {
				return '' !== trim( $row[1] );
			}
		);
	}

	/**
	 * A text only counts when the same text comes out after it was written. Everything else keeps its place as a part.
	 *
	 * @param string|null $text
	 * @param string      $raw
	 * @return string|null
	 */
	private static function sure( $text, $raw ) {
		if ( null === $text || '' === $text || trim( $text ) !== $text || preg_match( '/\n\s*\n|\{\{/', $text ) ) {
			return null;
		}

		$html  = self::block( $text, self::links( $raw ) );
		$block = parse_blocks( $html );

		return self::text( $block[0], $html ) === $text ? $text : null;
	}

	/**
	 * Links as they are stored, with what the signs cannot say, such as another window.
	 *
	 * @param string $html
	 * @return string[] Address => opening tag.
	 */
	private static function links( $html ) {
		$list = array();

		preg_match_all( '~<a\s(?:[^>"]|"[^"]*")*?\bhref="([^"]*)"(?:[^>"]|"[^"]*")*>~i', $html, $found, PREG_SET_ORDER );

		foreach ( $found as $m ) {
			$list += array( html_entity_decode( $m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) => $m[0] );
		}

		return $list;
	}

	/**
	 * A text of the time before blocks.
	 *
	 * @param string $html
	 * @return array[]
	 */
	private static function old( $html ) {
		if ( '' === trim( $html ) ) {
			return array();
		}

		$list = array();
		$html = trim( $html );

		while ( '' !== $html ) {
			$end = strlen( $html );

			if ( preg_match( '~^<(' . self::WHOLE . ')\b[^>]*>~i', $html, $m ) ) {
				// To the end of this element, over others of the same name inside it.
				$deep = 0;
				preg_match_all( '~<(/?)' . $m[1] . '\b[^>]*>~i', $html, $tags, PREG_OFFSET_CAPTURE | PREG_SET_ORDER );
				foreach ( $tags as $tag ) {
					$deep += '' === $tag[1][0] ? 1 : -1;
					if ( ! $deep ) {
						$end = $tag[0][1] + strlen( $tag[0][0] );
						break;
					}
				}
			} elseif ( preg_match( '~\n\s*(?=<(?:' . self::WHOLE . ')\b)~i', $html, $m, PREG_OFFSET_CAPTURE ) && $m[0][1] ) {
				$end = $m[0][1];
			}

			$raw    = trim( substr( $html, 0, $end ) );
			$html   = trim( substr( $html, $end ) );
			$list[] = array( 'raw' => $raw, 'text' => self::sure( self::of_html( $raw ), $raw ), 'name' => 'old text' );
		}

		return $list;
	}

	/**
	 * @param array  $block
	 * @param string $raw
	 * @return string|null
	 */
	private static function text( $block, $raw ) {
		$html = trim( (string) preg_replace( '~<!--.*?-->~s', '', $raw ) );

		switch ( $block['blockName'] ) {
			case 'core/paragraph':
			case 'core/list':
			case 'core/quote':
				return self::of_html( $html );

			case 'core/heading':
				return isset( $block['attrs']['level'] ) && $block['attrs']['level'] > 4 ? null : self::of_html( $html );
		}

		return null;
	}

	/**
	 * @param string $html One element.
	 * @return string|null Nothing when the signs cannot say it all.
	 */
	private static function of_html( $html ) {
		$html = trim( $html );

		if ( ! preg_match( '~^<(p|h[1-4]|ul|ol|blockquote)\b[^>]*>(.*)</\1>$~is', $html, $m ) ) {
			return null;
		}

		$tag  = strtolower( $m[1] );
		$body = trim( $m[2] );

		if ( 'p' === $tag ) {
			$line = self::line( $body );

			// Signs at the beginning of a line would make something else of it.
			return null === $line || preg_match( '/^\s*(#{1,6}\s|>|[-*]\s|\d{1,3}[.)]\s)/m', $line ) ? null : $line;
		}
		if ( 'h' === $tag[0] ) {
			$line = self::line( $body );

			return null === $line || false !== strpos( $line, "\n" ) ? null : str_repeat( '#', max( 2, (int) $tag[1] ) ) . ' ' . $line;
		}

		$rows = array();

		if ( 'blockquote' === $tag ) {
			if ( ! preg_match_all( '~\s*<p\b[^>]*>(.*?)</p>\s*~is', $body, $found ) || '' !== trim( preg_replace( '~<p\b[^>]*>.*?</p>~is', '', $body ) ) || count( $found[1] ) > 1 ) {
				return null;
			}
			$line = self::line( $found[1][0] );

			return null === $line ? null : '> ' . str_replace( "\n", "\n> ", $line );
		}

		// A list in a list has no sign.
		if ( preg_match( '~<(ul|ol)\b~i', $body ) || ! preg_match_all( '~<li\b[^>]*>(.*?)</li>~is', $body, $found ) || '' !== trim( preg_replace( '~<li\b[^>]*>.*?</li>~is', '', $body ) ) || preg_match( '~<ol\b[^>]*\b(start|reversed)\b~i', $html ) ) {
			return null;
		}
		foreach ( $found[1] as $i => $row ) {
			$line = self::line( preg_replace( '~^\s*<p\b[^>]*>(.*)</p>\s*$~is', '$1', $row ) );
			if ( null === $line || false !== strpos( $line, "\n" ) ) {
				return null;
			}
			$rows[] = ( 'ol' === $tag ? ( $i + 1 ) . '. ' : '- ' ) . $line;
		}

		return implode( "\n", $rows );
	}

	/**
	 * Words with their signs.
	 *
	 * @param string $html
	 * @return string|null
	 */
	private static function line( $html ) {
		$html = trim( (string) preg_replace( '/[\r\n\t ]+/', ' ', $html ) );

		// A command of a plugin stays what it is. So does a text that has our signs as words.
		if ( preg_match( '/\[|\]|\*|\{\{/', $html ) ) {
			return null;
		}

		$html = (string) preg_replace( '~\s*<br\s*/?>\s*~i', "\n", $html );
		$html = (string) preg_replace( '~<(strong|b)>(\S(?:.*?\S)?)</\1>~is', '**$2**', $html );
		$html = (string) preg_replace( '~<(em|i)>(\S(?:.*?\S)?)</\1>~is', '*$2*', $html );
		$html = (string) preg_replace_callback(
			'~<a\s(?:[^>"]|"[^"]*")*?\bhref="((?:https?://|mailto:|tel:|/|#)[^"\s()]*)"(?:[^>"]|"[^"]*")*>([^<]+)</a>~i',
			static function ( $m ) {
				return '[' . $m[2] . '](' . $m[1] . ')';
			},
			$html
		);

		if ( false !== strpos( $html, '<' ) ) {
			return null;
		}

		return html_entity_decode( $html, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}

	/**
	 * What stands in an article, one row for each piece, to compare two of them. Parts are known by what they are and not by
	 * their number.
	 *
	 * @param string $content
	 * @return string[] For people behind self::shown().
	 */
	public static function rows( $content ) {
		return array_map(
			static function ( $piece ) {
				if ( null !== $piece['text'] ) {
					return $piece['text'];
				}

				$file = preg_match( '~\bsrc="[^"]*?([^"/?]+)(?:\?[^"]*)?"~i', $piece['raw'], $m ) ? ', ' . $m[1] : '';

				return '{' . $piece['name'] . $file . self::hint( $piece['raw'] ) . "\x02" . md5( $piece['raw'] ) . '}';
			},
			self::pieces( $content )
		);
	}

	/**
	 * @param string[] $rows
	 * @return string
	 */
	public static function shown( $rows ) {
		return (string) preg_replace( '/\x02[0-9a-f]{32}/', '', implode( "\n\n", $rows ) );
	}

	/**
	 * @param \WP_Post $post
	 * @return string
	 */
	public static function read( $post ) {
		$text = array();

		foreach ( self::pieces( $post->post_content ) as $i => $piece ) {
			$text[] = null === $piece['text'] ? '{{part ' . ( $i + 1 ) . ': ' . $piece['name'] . self::hint( $piece['raw'] ) . '}}' : $piece['text'];
		}

		return implode( "\n\n", $text );
	}

	/**
	 * The first words of a piece that stays.
	 *
	 * @param string $raw
	 * @return string
	 */
	private static function hint( $raw ) {
		$words = trim( str_replace( array( '{', '}' ), '', preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $raw ), ENT_QUOTES, 'UTF-8' ) ) ) );

		return '' === $words ? '' : ', "' . mb_substr( $words, 0, 60 ) . ( mb_strlen( $words ) > 60 ? '…' : '' ) . '"';
	}

	/*
	 * From text to blocks.
	 */

	/**
	 * @param string   $text
	 * @param string   $was   The article until now. What has not changed is taken from it as it is.
	 * @param string[] $notes
	 * @return string|\WP_Error
	 */
	public static function write( $text, $was = '', &$notes = array() ) {
		$known = '' === $was ? array() : self::pieces( $was );
		$links = self::links( $was );
		$same  = array();
		$used  = array();
		$parts = array();

		foreach ( $known as $i => $piece ) {
			if ( null !== $piece['text'] ) {
				$same[ $piece['text'] ][] = $i;
			}
		}

		// Two line breaks end a piece. A title needs none after it, and a part none around it.
		$text = str_replace( array( "\r\n", "\r" ), "\n", $text );
		$text = (string) preg_replace( '/^[ \t]*(\{\{\s*part\s+\d+\b[^\n]*\}\})[ \t]*$/m', "\n\n$1\n\n", $text );
		$text = (string) preg_replace( '/^(#{1,4}\s.+)\n(?!\n)/m', "$1\n\n", $text );

		if ( preg_match( '~</?(?:p|br|strong|em|b|i|a|h[1-6]|ul|ol|li|div|span|img|figure)\b[^<>]*>~i', $text, $m ) && false === strpos( self::shown( array_filter( array_column( $known, 'text' ) ) ), $m[0] ) ) {
			$notes[] = "\"{$m[0]}\" stands in the text as words, for HTML is not read here. Use the signs instead.";
		}

		// What is there already, by its number. The rest is new text.
		foreach ( preg_split( '/\n\s*\n/', $text ) as $part ) {
			$part = trim( $part );

			if ( '' === $part ) {
				continue;
			}
			if ( preg_match( '/^\{\{\s*part\s+(\d+)\b.*\}\}$/su', $part, $m ) ) {
				$i = (int) $m[1] - 1;

				if ( ! isset( $known[ $i ] ) ) {
					return new \WP_Error( 'no_part', "There is no part {$m[1]} in this article. Read it again with read_article." );
				}
				if ( isset( $used[ $i ] ) ) {
					return new \WP_Error( 'part_twice', "The part {$m[1]} stands twice in the text. Leave it once." );
				}

				$used[ $i ] = true;
				$parts[]    = $i;
				continue;
			}
			if ( preg_match( '/\{\{\s*part\s+\d+/', $part ) ) {
				return new \WP_Error( 'part_inside', 'A {{part}} has to stand alone, with an empty line before and after it. Nothing was changed.' );
			}
			if ( ! empty( $same[ $part ] ) ) {
				$i          = array_shift( $same[ $part ] );
				$used[ $i ] = true;
				$parts[]    = $i;
				continue;
			}

			$parts[] = $part;
		}

		$html = array();
		$last = -1;

		foreach ( $parts as $part ) {
			if ( is_int( $part ) ) {
				$html[] = $known[ $part ]['raw'];
				$last   = $part;
				continue;
			}

			$new = self::block( $part, $links );

			// Another wording in the place of an earlier one keeps its colour and where it stands.
			if ( isset( $known[ $last + 1 ] ) && ! isset( $used[ $last + 1 ] ) && null !== $known[ $last + 1 ]['text'] ) {
				$last++;
				$used[ $last ] = true;
				$kept          = self::redress( $known[ $last ]['raw'], $new );

				if ( null !== $kept ) {
					$new = $kept;
				} elseif ( preg_match( '~<!-- wp:[a-z/-]+ \{(?!"(?:level":\d|ordered":true)\})~', $known[ $last ]['raw'] ) ) {
					$notes[] = 'The part that began with "' . mb_substr( $known[ $last ]['text'], 0, 40 ) . '" had a look of its own, such as a colour. The new text has the usual one.';
				}
			}

			$html[] = $new;
		}

		foreach ( $known as $i => $piece ) {
			if ( null === $piece['text'] && ! isset( $used[ $i ] ) ) {
				$notes[] = 'Left out of the article: part ' . ( $i + 1 ) . ' (' . $piece['name'] . '). If this was not meant, send the text again with it.';
			}
		}

		return implode( "\n\n", $html );
	}

	/**
	 * New words in the element of the earlier ones, for paragraphs and titles.
	 *
	 * @param string $was
	 * @param string $new
	 * @return string|null Nothing when they are not of one kind.
	 */
	private static function redress( $was, $new ) {
		$form = '~^((?:<!--.*?-->\s*)?<(p|h[1-6])\b[^>]*>)(.*)(</\2>\s*(?:<!--.*?-->)?)$~s';

		return preg_match( $form, trim( $was ), $a ) && preg_match( $form, $new, $b ) && $a[2] === $b[2] ? $a[1] . $b[3] . $a[4] : null;
	}

	/**
	 * @param string   $words
	 * @param string[] $links Links as they were, see links().
	 * @return string HTML of one line, or of several.
	 */
	private static function inline( $words, $links ) {
		// Not esc_html(): it takes "&lt;" for finished, although somebody wrote about it.
		$html = htmlspecialchars( trim( (string) preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', wp_check_invalid_utf8( $words ) ) ), ENT_NOQUOTES, 'UTF-8' );
		$html = preg_replace( '/\*\*(\S(?:.*?\S)?)\*\*/s', '<strong>$1</strong>', $html );
		$html = preg_replace( '/(?<![\w*])\*(\S(?:[^*]*?\S)?)\*(?![\w*])/', '<em>$1</em>', $html );
		$html = preg_replace_callback(
			'~\[([^\]]+)\]\(((?:https?://|mailto:|tel:|/|#)[^\s)]*)\)~',
			static function ( $m ) use ( $links ) {
				$url = htmlspecialchars_decode( $m[2], ENT_NOQUOTES );

				return ( isset( $links[ $url ] ) ? $links[ $url ] : '<a href="' . esc_url( $url ) . '">' ) . $m[1] . '</a>';
			},
			$html
		);

		// What is left in square brackets is for people to read and no command for WordPress. Links that were there stay as they are.
		$html = preg_split( '/(<[^>]+>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
		foreach ( array_keys( $html ) as $i ) {
			$html[ $i ] = $i % 2 ? $html[ $i ] : str_replace( array( '[', ']', "\n" ), array( '&#091;', '&#093;', '<br>' ), $html[ $i ] );
		}

		return implode( '', $html );
	}

	/**
	 * @param string   $part  Text without an empty line in it.
	 * @param string[] $links
	 * @return string
	 */
	private static function block( $part, $links = array() ) {
		if ( preg_match( '/^(#{1,4})\s+(.+)$/s', $part, $m ) ) {
			$level = max( 2, strlen( $m[1] ) );

			return '<!-- wp:heading' . ( 2 === $level ? '' : ' {"level":' . $level . '}' ) . " -->\n<h$level class=\"wp-block-heading\">" . self::inline( $m[2], $links ) . "</h$level>\n<!-- /wp:heading -->";
		}

		$rows = explode( "\n", $part );

		foreach ( array( 'ul' => '/^\s*[-*]\s+/', 'ol' => '/^\s*\d{1,3}[.)]\s+/' ) as $tag => $sign ) {
			if ( count( preg_grep( $sign, $rows ) ) === count( $rows ) && ( 'ul' === $tag || count( $rows ) > 1 ) ) {
				$items = '';
				foreach ( $rows as $row ) {
					$items .= "<!-- wp:list-item -->\n<li>" . self::inline( preg_replace( $sign, '', $row ), $links ) . "</li>\n<!-- /wp:list-item -->\n";
				}

				return '<!-- wp:list' . ( 'ol' === $tag ? ' {"ordered":true}' : '' ) . " -->\n<$tag class=\"wp-block-list\">" . $items . "</$tag>\n<!-- /wp:list -->";
			}
		}

		if ( 0 === strpos( $part, '>' ) ) {
			return "<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\"><!-- wp:paragraph -->\n<p>" . self::inline( preg_replace( '/^>\s?/m', '', $part ), $links ) . "</p>\n<!-- /wp:paragraph --></blockquote>\n<!-- /wp:quote -->";
		}

		return "<!-- wp:paragraph -->\n<p>" . self::inline( $part, $links ) . "</p>\n<!-- /wp:paragraph -->";
	}

	/*
	 * Articles of the site.
	 */

	/**
	 * @param \WP_Post $post
	 * @return string Another one after each change of what an app can change.
	 */
	public static function version( $post ) {
		return substr( md5( $post->post_status . "\n" . $post->post_title . "\n" . $post->post_excerpt . "\n" . $post->post_content ), 0, 12 );
	}

	/**
	 * @param string $words
	 * @param string $state published, draft or empty for all.
	 * @param string $type  Type of post.
	 * @return array[]
	 */
	public static function find( $words, $state, $type = 'post' ) {
		$list   = array();
		$states = array( 'published' => array( 'publish', 'future', 'private' ), 'draft' => array( 'draft', 'pending' ) );

		foreach ( get_posts( array( 'post_type' => $type, 'post_status' => isset( $states[ $state ] ) ? $states[ $state ] : array_merge( ...array_values( $states ) ), 'numberposts' => 40, 's' => $words, 'suppress_filters' => false, 'orderby' => 'modified' ) ) as $post ) {
			if ( current_user_can( 'edit_post', $post->ID ) ) {
				$list[] = array( 'article' => $post->ID, 'title' => $post->post_title, 'state' => $post->post_status, 'changed' => mysql2date( 'Y-m-d', $post->post_modified, false ), 'words' => count( preg_split( '/\s+/u', wp_strip_all_tags( $post->post_content ), -1, PREG_SPLIT_NO_EMPTY ) ) );
			}
		}

		return $list;
	}

	/**
	 * An article the person may edit.
	 *
	 * @param int $id
	 * @return \WP_Post|\WP_Error
	 */
	public static function get( $id ) {
		$post = get_post( $id );

		if ( ! $post || ! in_array( $post->post_type, Live::types(), true ) || 'trash' === $post->post_status || ! current_user_can( 'edit_post', $post->ID ) ) {
			return new \WP_Error( 'no_article', 'There is no article with this number. Look at list_articles.' );
		}

		return $post;
	}

	/**
	 * Whether somebody else has made the article with a page builder, whose text is not in the usual place.
	 *
	 * @param int $id
	 * @return bool
	 */
	public static function is_foreign( $id ) {
		return 'builder' === get_post_meta( $id, '_elementor_edit_mode', true ) || get_post_meta( $id, '_bricks_page_content_2', true ) || 'on' === get_post_meta( $id, '_et_pb_use_builder', true ) || get_post_meta( $id, '_fl_builder_enabled', true );
	}

	/**
	 * Save title, text and summary.
	 *
	 * @param int      $id
	 * @param string[] $new title, content, excerpt, as they are stored.
	 * @return true|\WP_Error
	 */
	public static function save( $id, $new ) {
		$row = array( 'ID' => $id );

		foreach ( array( 'title', 'content', 'excerpt' ) as $name ) {
			if ( isset( $new[ $name ] ) ) {
				$row[ 'post_' . $name ] = $new[ $name ];
			}
		}

		$post = get_post( $id );
		$lost = $post && isset( $new['content'] ) ? self::lost( $post->post_content, $new['content'] ) : '';

		if ( '' !== $lost ) {
			/* translators: %s: part of an article, such as "html" */
			return new \WP_Error( 'no_access', sprintf( __( 'Your account may not save a part of this article (%s), and WordPress would take it away. An administrator can do this.', 'mantrabrain-starter-sites' ), $lost ) );
		}

		// WordPress keeps what was there before, also when nobody has saved this article with it yet.
		if ( $post && ! wp_get_post_revisions( $id, array( 'numberposts' => 1 ) ) ) {
			wp_save_post_revision( $id );
		}

		$done = wp_update_post( wp_slash( $row ), true );

		return is_wp_error( $done ) ? $done : true;
	}

	/**
	 * What WordPress would take out of the pieces that stay, because this account may not write every HTML.
	 *
	 * @param string $was
	 * @param string $new
	 * @return string Its name, or empty.
	 */
	private static function lost( $was, $new ) {
		if ( current_user_can( 'unfiltered_html' ) ) {
			return '';
		}

		// Only what is gone counts, and not how a tag is written.
		$bare = static function ( $html ) {
			return preg_replace( '~[\s;/"\'\\\\]+~', '', html_entity_decode( strtolower( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		};

		// Also in a piece in which a word has changed: a tag that was there may not go with it.
		$tags = static function ( $html ) use ( $bare ) {
			preg_match_all( '~' . Words::TAG . '~', preg_replace( '~<!--.*?-->~s', '', $html ), $m );

			return array_map( $bare, $m[0] );
		};
		$gone = array_intersect( array_diff( $tags( $new ), $tags( wp_unslash( wp_filter_post_kses( wp_slash( $new ) ) ) ) ), $tags( $was ) );

		if ( $gone ) {
			preg_match_all( '~' . Words::TAG . '~', preg_replace( '~<!--.*?-->~s', '', $new ), $m );

			return (string) preg_replace( '~^<([a-z0-9]+).*~is', '$1', $m[0][ key( $gone ) ] );
		}

		foreach ( self::pieces( $was ) as $piece ) {
			if ( false !== strpos( $new, $piece['raw'] ) && $bare( wp_unslash( wp_filter_post_kses( wp_slash( $piece['raw'] ) ) ) ) !== $bare( $piece['raw'] ) ) {
				return $piece['name'];
			}
		}

		return '';
	}

	/**
	 * Name of the person who has the article open at the moment.
	 *
	 * @param int $id
	 * @return string
	 */
	public static function open_by( $id ) {
		require_once ABSPATH . 'wp-admin/includes/post.php';

		$user = wp_check_post_lock( $id );
		$user = $user ? get_userdata( $user ) : null;

		return $user ? $user->display_name : '';
	}
}
