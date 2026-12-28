<?php
/**
 * What search engines and networks read about a page: description, picture, name of the website.
 *
 * Only when no SEO plugin does it. Articles have their own, see News\Article.
 *
 * @package Mantrio
 */

namespace Mantrio\Builder;

use Mantrio\News\Article;

defined( 'ABSPATH' ) || exit;

/**
 * Meta class.
 */
final class Meta {

	/**
	 * Pages that search engines shall leave out, whichever plugin writes the head.
	 */
	public static function hooks() {
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
		add_filter( 'wpseo_robots', array( __CLASS__, 'robots_text' ) );
		add_filter( 'rank_math/frontend/robots', array( __CLASS__, 'robots_rank_math' ) );
		add_filter( 'aioseo_robots_meta', array( __CLASS__, 'robots_named' ) );
		add_filter( 'the_seo_framework_robots_meta_array', array( __CLASS__, 'robots_named' ) );
		add_filter( 'seopress_titles_robots_attrs', array( __CLASS__, 'robots_list' ) );

		add_filter( 'wp_sitemaps_posts_query_args', array( __CLASS__, 'sitemap' ), 10, 2 );
		add_filter( 'seopress_sitemaps_single_query', array( __CLASS__, 'sitemap' ), 10, 2 );
		foreach ( array( 'wpseo_exclude_from_sitemap_by_post_ids', 'rank_math/sitemap/posts_to_exclude', 'aioseo_sitemap_exclude_posts', 'the_seo_framework_sitemap_exclude_ids' ) as $name ) {
			add_filter( $name, array( __CLASS__, 'hidden' ) );
		}
	}

	/**
	 * @return bool
	 */
	private static function is_hidden() {
		return is_page() && ! Preview::is_on() && '1' === get_post_meta( get_queried_object_id(), Canvas::SEO_HIDE, true );
	}

	/**
	 * @param array $robots
	 * @return array
	 */
	public static function robots( $robots ) {
		if ( self::is_hidden() ) {
			unset( $robots['max-image-preview'] );
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}

		return $robots;
	}

	/**
	 * @param string $robots
	 * @return string
	 */
	public static function robots_text( $robots ) {
		return self::is_hidden() ? 'noindex, follow' : $robots;
	}

	/**
	 * @param array $robots
	 * @return array
	 */
	public static function robots_rank_math( $robots ) {
		return self::is_hidden() ? array( 'index' => 'noindex', 'follow' => 'follow' ) : $robots;
	}

	/**
	 * All in One SEO and The SEO Framework.
	 *
	 * @param array $robots
	 * @return array
	 */
	public static function robots_named( $robots ) {
		return self::is_hidden() ? array( 'noindex' => 'noindex' ) : $robots;
	}

	/**
	 * SEOPress.
	 *
	 * @param string[] $robots
	 * @return string[]
	 */
	public static function robots_list( $robots ) {
		return self::is_hidden() ? array( 'noindex', 'follow' ) : $robots;
	}

	/**
	 * The hidden pages, for the sitemaps of SEO plugins.
	 *
	 * @param int[]|string $ids
	 * @return int[]|string All in One SEO takes them as a text.
	 */
	public static function hidden( $ids ) {
		$own = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => 500, 'no_found_rows' => true, 'meta_key' => Canvas::SEO_HIDE, 'meta_value' => '1' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- Only in the sitemap.

		if ( is_string( $ids ) ) {
			return implode( ', ', array_filter( array_merge( array( trim( $ids, ', ' ) ), $own ) ) );
		}

		return array_merge( (array) $ids, $own );
	}

	/**
	 * @param array  $args
	 * @param string $type
	 * @return array
	 */
	public static function sitemap( $args, $type ) {
		if ( 'page' === $type ) {
			$args['meta_query']   = isset( $args['meta_query'] ) ? (array) $args['meta_query'] : array(); // phpcs:ignore WordPress.DB.SlowDBQuery -- Only in the sitemap.
			$args['meta_query'][] = array( 'key' => Canvas::SEO_HIDE, 'compare' => 'NOT EXISTS' );
		}

		return $args;
	}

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

		// Nobody shall find it, so there is nothing to explain.
		if ( ! self::is_hidden() ) {
			self::structure( $name, $text, $post, $title, $image );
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
	 * Who the website belongs to, what this page is, and where it stands.
	 *
	 * @param string      $name
	 * @param string      $text
	 * @param \WP_Post    $post
	 * @param string      $title
	 * @param array|false $image
	 */
	private static function structure( $name, $text, $post, $title, $image ) {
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

		// The facts that visitors read on the pages, too.
		foreach ( array( 'telephone' => 'phone', 'email' => 'email', 'address' => 'address' ) as $key => $fact ) {
			$value = Article::plain( \Mantrio\Blocks\Data::value( 'fact:' . $fact ) );

			if ( '' !== $value ) {
				$who[ $key ] = $value;
			}
		}

		// A place one can go to. Without a name, an address and hours that are kept day by day nobody has said that it is one.
		$facts = \Mantrio\News\Types::facts();

		if ( '' !== $name && isset( $who['address'] ) && ! empty( $facts['opening'] ) ) {
			$who['@type']   = 'LocalBusiness';
			$who['address'] = array( '@type' => 'PostalAddress', 'streetAddress' => $who['address'] );
			$who           += Hours::schema( $facts['opening'] );
		}

		$footer = Frame::about( 'footer' );
		$links  = isset( $footer['data']['socials'] ) ? array_filter( array_column( (array) $footer['data']['socials'], 'url' ), 'wp_http_validate_url' ) : array();

		if ( $links ) {
			$who['sameAs'] = array_values( array_unique( $links ) );
		}

		$url  = get_permalink( $post );
		$page = array(
			'@type'        => 'WebPage',
			'@id'          => $url . '#webpage',
			'url'          => $url,
			'name'         => $title,
			'description'  => $text,
			'isPartOf'     => array( '@id' => $home . '#website' ),
			'inLanguage'   => get_bloginfo( 'language' ),
			'dateModified' => get_post_modified_time( 'c', true, $post ),
		);

		if ( $image ) {
			$page['primaryImageOfPage'] = array( '@type' => 'ImageObject', 'url' => $image[0], 'width' => $image[1], 'height' => $image[2] );
		}
		if ( is_front_page() ) {
			$page['about'] = array( '@id' => $who['@id'] );
		} else {
			$page['breadcrumb'] = array( '@id' => $url . '#breadcrumb' );
		}

		$graph = array(
			array_filter(
				array(
					'@type'       => 'WebSite',
					'@id'         => $home . '#website',
					'name'        => $name,
					'url'         => $home,
					'description' => Article::plain( get_bloginfo( 'description', 'raw' ) ),
					'inLanguage'  => get_bloginfo( 'language' ),
					'publisher'   => array( '@id' => $who['@id'] ),
				)
			),
			$who,
			array_filter( $page ),
		);

		if ( ! is_front_page() ) {
			$way = array( array( $name, $home ) );

			foreach ( array_reverse( get_post_ancestors( $post ) ) as $above ) {
				$way[] = array( Article::plain( get_the_title( $above ) ), get_permalink( $above ) );
			}
			$graph[] = self::path( array_merge( $way, array( array( Article::plain( get_the_title( $post ) ), $url ) ) ), $url );
		}

		$graph = (array) apply_filters( 'mantrio_structured_data', $graph );

		if ( $graph ) {
			echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON with < and & as codes.
		}
	}

	/**
	 * The way to a page, as search results show it in place of the address.
	 *
	 * @param array[] $steps Name and address.
	 * @param string  $url
	 * @return array
	 */
	public static function path( $steps, $url ) {
		$items = array();

		foreach ( $steps as $i => $step ) {
			$items[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $step[0], 'item' => $step[1] );
		}

		return array( '@type' => 'BreadcrumbList', '@id' => $url . '#breadcrumb', 'itemListElement' => $items );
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

		preg_match_all( '#<p\b[^>]*>(.*?)</p>#s', \Mantrio\Design\When::for_all( $post->post_content ), $found );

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
	 * The one that was chosen for networks, the featured image, or the first photo of the media library in the page.
	 *
	 * @param \WP_Post $post
	 * @return array|false
	 */
	private static function image( $post ) {
		$id = (int) get_post_meta( $post->ID, Canvas::SEO_IMAGE, true );
		$id = $id && wp_attachment_is_image( $id ) ? $id : (int) get_post_thumbnail_id( $post );

		if ( ! $id && preg_match( '#<!-- wp:(?:image|cover|media-text) \{[^\n]*?"(?:id|mediaId)":(\d+)#', \Mantrio\Design\When::for_all( $post->post_content ), $found ) ) {
			$id = (int) $found[1];
		}

		return Article::photo( $id );
	}
}
