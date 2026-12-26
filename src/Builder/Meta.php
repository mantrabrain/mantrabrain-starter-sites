<?php
/**
 * What search engines and networks read about a page: description, picture, name of the website.
 *
 * Only when no SEO plugin does it. Articles have their own, see News\Article.
 *
 * @package Blocklify
 */

namespace Blocklify\Builder;

use Blocklify\News\Article;

defined( 'ABSPATH' ) || exit;

/**
 * Meta class.
 */
final class Meta {

	/**
	 * Print it into the head.
	 */
	public static function head() {
		if ( ! is_page() || Preview::is_on() || Article::has_seo() ) {
			return;
		}

		$post    = get_queried_object();
		$is_open = '' === $post->post_password;
		$text    = Article::plain( get_post_meta( $post->ID, Canvas::SEO_DESCRIPTION, true ) );

		if ( '' === $text && $is_open && Canvas::is_canvas() ) {
			$text = self::text( $post );
		}

		if ( '' !== $text ) {
			echo '<meta name="description" content="' . esc_attr( wp_html_excerpt( $text, 200, ' …' ) ) . '">' . "\n";
		}

		// Pages of others, such as the cart, may bring their own.
		if ( ! Canvas::is_canvas() ) {
			return;
		}

		$name  = Article::plain( get_bloginfo( 'name', 'raw' ) );
		$title = Article::plain( get_post_meta( $post->ID, Canvas::SEO_TITLE, true ) );
		$image = $is_open ? self::image( $post ) : false;

		if ( '' === $title ) {
			$title = is_front_page() ? $name : Article::plain( get_the_title( $post ) );
		}

		self::tags( $title, $text, get_permalink( $post ), $image );

		if ( is_front_page() ) {
			self::structure( $name, $text );
		}
	}

	/**
	 * What networks show when somebody shares the page.
	 *
	 * @param string      $title
	 * @param string      $text
	 * @param string      $url
	 * @param array|false $image Address, width, height.
	 */
	public static function tags( $title, $text, $url, $image ) {
		$tags = array(
			'og:type'        => 'website',
			'og:title'       => $title,
			'og:description' => $text,
			'og:url'         => $url,
			'og:site_name'   => Article::plain( get_bloginfo( 'name', 'raw' ) ),
		);

		if ( $image ) {
			$tags += array(
				'og:image'        => $image[0],
				'og:image:width'  => $image[1],
				'og:image:height' => $image[2],
			);
		}

		foreach ( array_filter( $tags ) as $property => $value ) {
			echo '<meta property="' . esc_attr( $property ) . '" content="' . esc_attr( $value ) . '">' . "\n";
		}

		echo '<meta name="twitter:card" content="' . ( $image ? 'summary_large_image' : 'summary' ) . '">' . "\n";
	}

	/**
	 * Who the website belongs to.
	 *
	 * @param string $name
	 * @param string $text
	 */
	private static function structure( $name, $text ) {
		$home = home_url( '/' );
		$logo = Article::logo();
		$who  = array(
			'@type' => 'Organization',
			'@id'   => $home . '#organization',
			'name'  => $name,
			'url'   => $home,
		);

		if ( $logo ) {
			$who['logo'] = $logo;
		}

		$graph = array(
			array_filter(
				array(
					'@type'       => 'WebSite',
					'@id'         => $home . '#website',
					'name'        => $name,
					'url'         => $home,
					'description' => $text,
					'inLanguage'  => get_bloginfo( 'language' ),
					'publisher'   => array( '@id' => $who['@id'] ),
				)
			),
			$who,
		);
		$graph = (array) apply_filters( 'blocklify_ai_structured_data', $graph );

		if ( $graph ) {
			echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON with < and & as codes.
		}
	}

	/**
	 * The first sentences of the page, or the tagline.
	 *
	 * @param \WP_Post $post
	 * @return string
	 */
	private static function text( $post ) {
		if ( '' !== $post->post_excerpt ) {
			return Article::plain( $post->post_excerpt );
		}

		preg_match_all( '#<p\b[^>]*>(.*?)</p>#s', \Blocklify\Design\When::for_all( $post->post_content ), $found );

		foreach ( $found[1] as $text ) {
			$text = Article::plain( $text );

			// Shorter ones are labels and facts.
			if ( strlen( $text ) >= 50 ) {
				return $text;
			}
		}

		return Article::plain( get_bloginfo( 'description', 'raw' ) );
	}

	/**
	 * Featured image, or the first photo of the media library in the page.
	 *
	 * @param \WP_Post $post
	 * @return array|false
	 */
	private static function image( $post ) {
		$id = (int) get_post_thumbnail_id( $post );

		if ( ! $id && preg_match( '#<!-- wp:(?:image|cover|media-text) \{[^\n]*?"(?:id|mediaId)":(\d+)#', \Blocklify\Design\When::for_all( $post->post_content ), $found ) ) {
			$id = (int) $found[1];
		}

		return Article::photo( $id );
	}
}
