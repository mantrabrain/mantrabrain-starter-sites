<?php
/**
 * Turns HTML into parts of the free layout: titles, texts, lists, photos, buttons and so on.
 *
 * @package Mantrio
 */

namespace Mantrio\Move;

use Mantrio\Core\Text;
use Mantrio\Blocks\Others;
use Mantrio\Builder\Photos;
use Mantrio\Patterns\Blocks;

defined( 'ABSPATH' ) || exit;

/**
 * Html class.
 */
final class Html {

	/**
	 * Longest text of one part. A part holds 2000 characters.
	 */
	const MOST = 1700;

	/**
	 * What could not be taken over, name => number. Read and emptied by Mover.
	 *
	 * @var int[]
	 */
	public static $left = array();

	/**
	 * @param string $what
	 */
	public static function leave( $what ) {
		$what                = trim( Text::line( (string) $what ) );
		self::$left[ $what ] = isset( self::$left[ $what ] ) ? self::$left[ $what ] + 1 : 1;
	}

	/**
	 * Cut a text that is too long for its place, and say so.
	 *
	 * @param string $text
	 * @param int    $most
	 * @return string
	 */
	private static function shorten( $text, $most ) {
		if ( mb_strlen( $text ) > $most ) {
			self::leave( __( 'End of a very long text', 'mantrabrain-starter-sites' ) );
		}

		return Blocks::cut( $text, $most );
	}

	/**
	 * @param string $html
	 * @return array[]
	 */
	public static function pieces( $html ) {
		$html = trim( self::shortcodes( (string) $html ) );

		if ( '' === $html ) {
			return array();
		}

		if ( ! class_exists( 'DOMDocument' ) ) {
			return self::text( nl2br( wp_strip_all_tags( $html ) ) );
		}

		$html   = preg_replace( '/<!--.*?-->/s', '', $html );
		$html   = preg_match( '/<(p|div|h[1-6]|ul|ol|table|figure|blockquote|section|details)\b/i', $html ) ? $html : wpautop( $html );
		$doc    = new \DOMDocument();
		$before = libxml_use_internal_errors( true );
		$doc->loadHTML( '<?xml encoding="utf-8"?><body>' . $html . '</body>', LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR );
		libxml_clear_errors();
		libxml_use_internal_errors( $before );

		$body = $doc->getElementsByTagName( 'body' )->item( 0 );
		$list = array();
		$body && self::walk( $body, $list );

		return self::join( $list );
	}

	/**
	 * Shortcodes of forms become the form. Others are named, not written into a page.
	 *
	 * @param string $html
	 * @return string
	 */
	private static function shortcodes( $html ) {
		return (string) preg_replace_callback(
			'/\[(\/?)([a-z][\w-]*)((?:\s+[^\[\]]*)?)\]/i',
			static function ( $m ) {
				if ( ! shortcode_exists( $m[2] ) && ! preg_match( '/=["\']/', $m[3] ) ) {
					// Words in brackets, not a shortcode.
					return $m[0];
				}
				if ( '/' === $m[1] ) {
					return '';
				}

				$part = self::form( $m[2], $m[3] );
				if ( $part ) {
					return '<hr data-part="' . esc_attr( $part ) . '">';
				}
				if ( ! in_array( $m[2], array( 'caption', 'embed' ), true ) ) {
					self::leave( '[' . $m[2] . ']' );
				}

				return '';
			},
			$html
		);
	}

	/**
	 * @param string $tag
	 * @param string $rest
	 * @return string Like form:cf7:12, or nothing.
	 */
	private static function form( $tag, $rest ) {
		$attrs = shortcode_parse_atts( $rest );
		$id    = is_array( $attrs ) && isset( $attrs['id'] ) ? (string) $attrs['id'] : '';

		foreach ( Others::FORMS as $slug => $plugin ) {
			if ( $plugin[1] !== $tag ) {
				continue;
			}
			if ( 'cf7' === $slug && ! ctype_digit( $id ) && function_exists( 'wpcf7_get_contact_form_by_hash' ) ) {
				$form = wpcf7_get_contact_form_by_hash( $id );
				$id   = $form ? (string) $form->id() : '';
			}

			return Others::clean( "form:$slug:$id" );
		}

		return '';
	}

	/**
	 * @param \DOMNode $node
	 * @param array[]  $list
	 */
	private static function walk( $node, &$list ) {
		$loose = '';

		foreach ( iterator_to_array( $node->childNodes ) as $child ) {
			if ( XML_TEXT_NODE === $child->nodeType ) {
				$loose .= esc_html( $child->textContent );
				continue;
			}
			if ( XML_ELEMENT_NODE !== $child->nodeType ) {
				continue;
			}

			$tag    = strtolower( $child->nodeName );
			$inline = in_array( $tag, array( 'span', 'strong', 'b', 'em', 'i', 'u', 'small', 'sup', 'sub', 'mark', 'code', 'br', 'a', 'font', 'abbr', 'time', 'label' ), true );

			if ( $inline && ! self::is_button( $child ) && ! $child->getElementsByTagName( 'img' )->length ) {
				$loose .= self::inner( $child, true );
				continue;
			}

			$list  = array_merge( $list, self::text( $loose ) );
			$loose = '';
			self::element( $tag, $child, $list );
		}

		$list = array_merge( $list, self::text( $loose ) );
	}

	/**
	 * @param string      $tag
	 * @param \DOMElement $el
	 * @param array[]     $list
	 */
	private static function element( $tag, $el, &$list ) {
		if ( preg_match( '/^h([1-6])$/', $tag, $m ) ) {
			$list[] = self::title( self::inner( $el ), (int) $m[1] );
			return;
		}

		switch ( $tag ) {
			case 'script':
			case 'style':
			case 'noscript':
			case 'template':
			case 'svg':
			case 'nav':
				return;

			case 'p':
				if ( $el->getElementsByTagName( 'img' )->length || $el->getElementsByTagName( 'iframe' )->length || $el->getElementsByTagName( 'hr' )->length || self::has_button( $el ) ) {
					self::walk( $el, $list );
				} else {
					$list = array_merge( $list, self::text( self::inner( $el ) ) );
				}
				return;

			case 'ul':
			case 'ol':
				$rows = array();
				foreach ( $el->getElementsByTagName( 'li' ) as $row ) {
					// Lists in a list come later in the same row of entries.
					$row = $row->cloneNode( true );
					foreach ( array( 'ul', 'ol' ) as $name ) {
						foreach ( iterator_to_array( $row->getElementsByTagName( $name ) ) as $under ) {
							$under->parentNode && $under->parentNode->removeChild( $under );
						}
					}
					$rows[] = trim( str_replace( '<br>', ' ', self::inner( $row ) ) );
				}
				foreach ( self::rows( array_filter( $rows, 'strlen' ) ) as $text ) {
					$list[] = array( 'kind' => 'list', 'text' => $text );
				}
				return;

			case 'blockquote':
				$cite = $el->getElementsByTagName( 'cite' )->item( 0 );
				$who  = $cite ? implode( ', ', array_filter( array_map( 'trim', preg_split( '/<br\s*\/?>|\n/i', self::inner( $cite ) ) ) ) ) : '';
				$who  = trim( wp_strip_all_tags( $who ) );
				$cite && $cite->parentNode->removeChild( $cite );
				$text = self::inner( $el );
				if ( '' !== trim( wp_strip_all_tags( $text ) ) ) {
					$list[] = array( 'kind' => 'quote', 'text' => self::shorten( $text, self::MOST ), 'label' => $who );
				}
				return;

			case 'img':
				$photo = self::photo( $el->getAttribute( 'src' ), preg_match( '/wp-image-(\d+)/', $el->getAttribute( 'class' ), $m ) ? $m[1] : 0, $el->getAttribute( 'alt' ) );
				if ( $photo ) {
					$list[] = $photo;
				}
				return;

			case 'figure':
				$photos = $el->getElementsByTagName( 'img' );
				if ( $photos->length > 1 ) {
					$ids = array();
					foreach ( $photos as $img ) {
						$ids[] = array( preg_match( '/wp-image-(\d+)/', $img->getAttribute( 'class' ), $m ) ? $m[1] : 0, $img->getAttribute( 'src' ) );
					}
					$list = array_merge( $list, self::gallery( $ids ) );
					return;
				}
				$words = $el->getElementsByTagName( 'figcaption' )->item( 0 );
				$words && $words->parentNode->removeChild( $words );
				self::walk( $el, $list );
				if ( $words && '' !== trim( $words->textContent ) ) {
					$list[] = array( 'kind' => 'text', 'text' => self::inner( $words ), 'size' => 'small' );
				}
				return;

			case 'a':
			case 'button':
				if ( $el->getElementsByTagName( 'img' )->length ) {
					self::walk( $el, $list );
				} elseif ( '' !== trim( $el->textContent ) ) {
					$list[] = self::button( $el->textContent, $el->getAttribute( 'href' ) );
				}
				return;

			case 'iframe':
			case 'video':
			case 'audio':
				$src = $el->getAttribute( 'src' );
				if ( ! $src && $el->getElementsByTagName( 'source' )->length ) {
					$src = $el->getElementsByTagName( 'source' )->item( 0 )->getAttribute( 'src' );
				}
				$list = array_merge( $list, self::film( $src ) );
				return;

			case 'table':
				$rows = array();
				foreach ( $el->getElementsByTagName( 'tr' ) as $row ) {
					$cells = array();
					foreach ( $row->childNodes as $cell ) {
						if ( in_array( strtolower( $cell->nodeName ), array( 'td', 'th' ), true ) ) {
							$cells[] = trim( preg_replace( '/[\s|]+/u', ' ', $cell->textContent ) );
						}
					}
					$rows[] = implode( ' | ', $cells );
				}
				$heads = $el->getElementsByTagName( 'th' )->length > 1;
				foreach ( self::rows( array_filter( $rows, 'strlen' ) ) as $i => $text ) {
					$list[] = array( 'kind' => 'table', 'cells' => $text, 'heads' => $heads && ! $i );
				}
				return;

			case 'details':
				$name = $el->getElementsByTagName( 'summary' )->item( 0 );
				$ask  = $name ? trim( $name->textContent ) : '';
				$name && $name->parentNode->removeChild( $name );
				$list[] = self::answer( $ask, self::html( $el ) );
				return;

			case 'hr':
				$part   = $el->getAttribute( 'data-part' );
				$list[] = $part ? array( 'kind' => 'shortcode', 'form' => $part ) : array( 'kind' => 'line' );
				return;

			case 'form':
				self::leave( __( 'Form', 'mantrabrain-starter-sites' ) );
				return;

			default:
				self::walk( $el, $list );
		}
	}

	/**
	 * @param \DOMElement $el
	 * @return bool
	 */
	private static function is_button( $el ) {
		return in_array( strtolower( $el->nodeName ), array( 'a', 'button' ), true ) && preg_match( '/(^|[\s_-])(btn|button|cta)([\s_-]|$)/i', $el->getAttribute( 'class' ) );
	}

	/**
	 * @param \DOMElement $el
	 * @return bool
	 */
	private static function has_button( $el ) {
		foreach ( $el->getElementsByTagName( 'a' ) as $link ) {
			if ( self::is_button( $link ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * @param \DOMNode $node
	 * @return string
	 */
	private static function html( $node ) {
		$html = '';
		foreach ( $node->childNodes as $child ) {
			$html .= $node->ownerDocument->saveHTML( $child );
		}

		return $html;
	}

	/**
	 * Words of an element with what a text may have: bold, italic, links and line breaks.
	 *
	 * @param \DOMNode $node
	 * @param bool     $itself With the element.
	 * @return string
	 */
	private static function inner( $node, $itself = false ) {
		$html = $itself ? $node->ownerDocument->saveHTML( $node ) : self::html( $node );
		$html = preg_replace( array( '/<(\/?)b(?=[\s>])/i', '/<(\/?)i(?=[\s>])/i', '/<\/(p|div|li)>\s*(?=\S)/i', '/[ \t\r\n]+/' ), array( '<$1strong', '<$1em', '<br>', ' ' ), $html );
		$html = Blocks::text( str_replace( array( '<br/>', '<br />' ), '<br>', $html ) );

		// An icon of a font is an empty element.
		return trim( preg_replace( array( '/<(strong|em)>\s*<\/\1>/', '/(\s*<br>\s*)+$/', '/^(\s*<br>\s*)+/' ), '', $html ) );
	}

	/**
	 * @param string $html
	 * @param int    $level
	 * @return array
	 */
	public static function title( $html, $level = 2 ) {
		$text = trim( preg_replace( '/\s+/u', ' ', preg_replace( '/<br\s*\/?>/i', ' ', (string) $html ) ) );
		$text = self::shorten( Blocks::text( wp_kses( $text, array( 'em' => array(), 'strong' => array(), 'a' => array( 'href' => true ) ) ) ), 280 );

		return array( 'kind' => 'title', 'text' => $text, 'size' => 1 === $level ? 'huge' : ( $level < 3 ? 'large' : ( 3 === $level ? 'normal' : 'small' ) ) );
	}

	/**
	 * @param string $html
	 * @param string $size
	 * @return array[]
	 */
	public static function text( $html, $size = 'normal' ) {
		$html = trim( Blocks::text( trim( (string) $html ) ) );
		$list = array();

		if ( '' === trim( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ), " \t\n\r\0\x0B\u{a0}" ) ) {
			return $list;
		}

		while ( mb_strlen( $html ) > self::MOST ) {
			$part = mb_substr( $html, 0, self::MOST );
			$at   = max( (int) mb_strrpos( $part, '<br>' ), (int) mb_strrpos( $part, '. ' ) + 1 );
			$at   = $at > 200 ? $at : (int) mb_strrpos( $part, ' ' );
			$at   = $at > 200 ? $at : self::MOST;

			$list[] = array( 'kind' => 'text', 'text' => trim( Blocks::cut( mb_substr( $html, 0, $at ), self::MOST ) ), 'size' => $size );
			$html   = trim( preg_replace( '/^(\s*<br>\s*)+/', '', mb_substr( $html, $at ) ) );
		}

		$list[] = array( 'kind' => 'text', 'text' => Blocks::cut( $html, self::MOST ), 'size' => $size );

		return $list;
	}

	/**
	 * Lines, in as many parts as they need.
	 *
	 * @param string[] $rows
	 * @return string[]
	 */
	public static function rows( $rows ) {
		$parts = array();
		$now   = '';

		foreach ( $rows as $row ) {
			$row = self::shorten( str_replace( "\n", ' ', $row ), 900 );
			if ( '' !== $now && mb_strlen( $now . $row ) > self::MOST ) {
				$parts[] = $now;
				$now     = '';
			}
			$now .= ( '' === $now ? '' : "\n" ) . $row;
		}

		return '' === $now ? $parts : array_merge( $parts, array( $now ) );
	}

	/**
	 * @param string $text
	 * @param string $url
	 * @return array
	 */
	public static function button( $text, $url ) {
		return array( 'kind' => 'button', 'button' => mb_substr( trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $text ) ) ), 0, 120 ), 'button_url' => Mover::link( $url ) );
	}

	/**
	 * @param string $question
	 * @param string $html
	 * @return array
	 */
	public static function answer( $question, $html ) {
		$words = array();

		foreach ( self::pieces( $html ) as $piece ) {
			if ( 'photo' === $piece['kind'] ) {
				self::leave( __( 'Photo in an answer', 'mantrabrain-starter-sites' ) );
			}
			$words[] = isset( $piece['text'] ) ? ( 'list' === $piece['kind'] ? '• ' . str_replace( array( "\n", '<br>' ), "\n• ", $piece['text'] ) : $piece['text'] ) : ( isset( $piece['button'] ) && $piece['button_url'] && 0 !== strpos( $piece['button_url'], 'page:' ) ? '<a href="' . esc_url( $piece['button_url'] ) . '">' . esc_html( $piece['button'] ) . '</a>' : '' );
		}

		return array( 'kind' => 'answer', 'question' => mb_substr( trim( wp_strip_all_tags( (string) $question ) ), 0, 280 ), 'text' => self::shorten( implode( "\n", array_filter( $words ) ), 1900 ) );
	}

	/**
	 * A photo of the media library.
	 *
	 * @param string $url
	 * @param int    $id
	 * @return array|null
	 */
	public static function photo( $url, $id = 0, $alt = '' ) {
		$id = self::photo_id( $url, $id, $alt );

		return $id ? array( 'kind' => 'photo', 'photo' => $id, 'shape' => 'asitis' ) : null;
	}

	/**
	 * @param string $url
	 * @param int    $id
	 * @param string $alt Description, for a picture that has to be copied.
	 * @return int
	 */
	public static function photo_id( $url, $id = 0, $alt = '' ) {
		$id = absint( is_scalar( $id ) ? $id : 0 );

		if ( $id && wp_attachment_is_image( $id ) ) {
			return $id;
		}

		$url = is_string( $url ) ? trim( $url ) : '';

		if ( '' === $url || preg_match( '/placeholder|^data:/', $url ) ) {
			return 0;
		}

		$url = set_url_scheme( \WP_Http::make_absolute_url( $url, home_url( '/' ) ), wp_parse_url( home_url(), PHP_URL_SCHEME ) );
		$id  = attachment_url_to_postid( $url );
		$id  = $id ? $id : attachment_url_to_postid( preg_replace( '/-\d+x\d+(?=\.\w{3,4}$)/', '', $url ) );
		$id  = $id ? $id : Photos::from_site( $url, $alt );

		if ( ! $id ) {
			self::leave( __( 'Photo that is not in your media library', 'mantrabrain-starter-sites' ) );
		}

		return (int) $id;
	}

	/**
	 * @param array[] $photos id, address.
	 * @param int     $across
	 * @return array[]
	 */
	public static function gallery( $photos, $across = 3 ) {
		$list = array();

		foreach ( $photos as $photo ) {
			$id = self::photo_id( isset( $photo[1] ) ? $photo[1] : '', $photo[0] );
			if ( $id ) {
				$list[] = array( 'photo' => $id );
			}
		}

		$parts = array();
		foreach ( array_chunk( $list, 24 ) as $some ) {
			$parts[] = array( 'kind' => 'gallery', 'photos' => $some, 'across' => 'col' . ( in_array( count( $some ), array( 2, 4 ), true ) ? count( $some ) : max( 2, min( 4, (int) $across ) ) ), 'shape' => 'square' );
		}

		return $parts;
	}

	/**
	 * A video, or a map that somebody put in as a frame.
	 *
	 * @param string $src
	 * @return array[]
	 */
	public static function film( $src ) {
		$src = trim( html_entity_decode( (string) $src ) );
		$src = 0 === strpos( $src, '//' ) ? 'https:' . $src : $src;

		if ( preg_match( '#(?:youtube(?:-nocookie)?\.com/(?:embed/|watch\?(?:.*&)?v=|shorts/)|youtu\.be/)([\w-]{6,})#', $src, $m ) && 'videoseries' !== $m[1] ) {
			// A page that moves keeps the player it had.
			return array( array( 'kind' => 'video', 'video' => 'https://www.youtube.com/watch?v=' . $m[1], 'ondemand' => false ) );
		}
		if ( preg_match( '#vimeo\.com/(?:video/)?(\d+)#', $src, $m ) ) {
			return array( array( 'kind' => 'video', 'video' => 'https://vimeo.com/' . $m[1], 'ondemand' => false ) );
		}
		if ( preg_match( '#google\.[a-z.]+/maps|maps\.google\.#', $src ) ) {
			parse_str( (string) wp_parse_url( $src, PHP_URL_QUERY ), $query );
			if ( ! empty( $query['q'] ) && is_string( $query['q'] ) ) {
				return array( array( 'kind' => 'map', 'place' => Text::line( $query['q'] ) ) );
			}
			self::leave( __( 'Map', 'mantrabrain-starter-sites' ) );
			return array();
		}
		if ( preg_match( '#^https?://.+\.(mp4|webm|ogv|m4v|mov|mp3|ogg|wav|m4a)(\?|$)#i', $src ) ) {
			return array( array( 'kind' => 'video', 'video' => $src ) );
		}
		if ( '' !== $src && 'about:blank' !== $src ) {
			self::leave( __( 'Frame of another website', 'mantrabrain-starter-sites' ) );
		}

		return array();
	}

	/**
	 * Short texts below each other become one part, as people write them.
	 *
	 * @param array[] $list
	 * @return array[]
	 */
	public static function join( $list ) {
		$out = array();

		foreach ( $list as $piece ) {
			$last = count( $out ) - 1;

			if ( $last >= 0 && 'text' === $piece['kind'] && 'text' === $out[ $last ]['kind'] && $piece['size'] === $out[ $last ]['size'] && mb_strlen( $piece['text'] . $out[ $last ]['text'] ) < self::MOST ) {
				$out[ $last ]['text'] .= '<br><br>' . $piece['text'];
			} elseif ( ! in_array( $piece['kind'], array( 'title', 'text', 'list' ), true ) || '' !== trim( $piece['text'] ) ) {
				$out[] = $piece;
			}
		}

		return $out;
	}
}
