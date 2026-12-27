<?php
/**
 * Articles and lists of articles on a website that does not need the theme: what they show, and what search engines and
 * networks read about them.
 *
 * @package Mantrio
 */

namespace Mantrio\News;

use Mantrio\Builder\Frame;

defined( 'ABSPATH' ) || exit;

/**
 * Article class.
 */
final class Article {

	const WIDTHS = array( 'normal', 'narrow', 'wide' );
	const SHOW   = array( 'author', 'share', 'related', 'comments' );

	/**
	 * Settings of the studio, checked. Everything is on until someone turns it off.
	 *
	 * @param mixed $input
	 * @return array
	 */
	public static function clean( $input ) {
		$input = is_array( $input ) ? $input : array();
		$clean = array( 'width' => isset( $input['width'] ) && in_array( $input['width'], self::WIDTHS, true ) ? $input['width'] : 'normal' );

		foreach ( self::SHOW as $name ) {
			$clean[ $name ] = ! isset( $input[ $name ] ) || (bool) $input[ $name ];
		}

		return $clean;
	}

	/**
	 * Settings of the website this request belongs to.
	 *
	 * @return array
	 */
	public static function settings() {
		return self::clean( Frame::about( 'articles' ) );
	}

	/**
	 * For the look at an article in the studio: the newest one with a photo, or its category.
	 *
	 * @return array Query.
	 */
	public static function example() {
		// phpcs:ignore WordPress.Security.NonceVerification -- The preview has checked it.
		$is_archive = isset( $_GET['mantrio_view'] ) && 'archive' === $_GET['mantrio_view'];
		$topics     = $is_archive ? Stories::topics() : array();

		if ( $topics ) {
			return array( 'cat' => $topics[0]->term_id );
		}
		if ( $is_archive ) {
			return array( 'post_type' => 'post' );
		}

		$ask   = array( 'numberposts' => 1, 'fields' => 'ids', 'has_password' => false );
		$found = get_posts( $ask + array( 'meta_key' => '_thumbnail_id' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- Only in the studio.
		$found = $found ? $found : get_posts( $ask );

		return array( 'p' => $found ? $found[0] : 0 );
	}

	/*
	 * Pieces of the templates.
	 */

	/**
	 * Minutes to read a text. Languages without spaces are counted by letters.
	 *
	 * @param string $content
	 * @return int
	 */
	public static function minutes( $content ) {
		$text    = trim( wp_strip_all_tags( strip_shortcodes( $content ) ) );
		$words   = '' === $text ? 0 : count( (array) preg_split( '/\s+/u', $text ) );
		$letters = mb_strlen( $text );

		return (int) max( 1, round( $words && $letters / $words > 14 ? $letters / 480 : $words / 220 ) );
	}

	/**
	 * Search field of our own pages. The one of the theme comes without the styles it needs.
	 */
	public static function search() {
		echo '<form class="mantrio-find" role="search" method="get" action="' . esc_url( home_url( '/' ) ) . '">'
			. '<input type="search" name="s" value="' . esc_attr( get_search_query( false ) ) . '" aria-label="' . esc_attr__( 'Search', 'mantrabrain-starter-sites' ) . '">'
			. '<button type="submit">' . esc_html__( 'Search', 'mantrabrain-starter-sites' ) . '</button></form>';
	}

	/**
	 * A few sentences about the current page or article.
	 *
	 * @param int $words At most.
	 * @return string
	 */
	private static function summary( $words ) {
		if ( post_password_required() ) {
			return '';
		}

		// Pages begin with titles and buttons. Their first real sentence says more.
		if ( ! has_excerpt() && 'page' === get_post_type() ) {
			preg_match_all( '#<p\b[^>]*>(.*?)</p>#s', \Mantrio\Design\When::for_all( get_the_content() ), $found );

			foreach ( $found[1] as $text ) {
				$text = trim( wp_strip_all_tags( strip_shortcodes( $text ) ) );

				if ( strlen( $text ) > 50 ) {
					return wp_trim_words( $text, $words );
				}
			}

			return '';
		}

		return wp_trim_words( get_the_excerpt(), $words );
	}

	/**
	 * Author, date and time to read.
	 *
	 * @param bool $is_large With the picture of the author and the time to read.
	 */
	public static function byline( $is_large = false ) {
		$settings = self::settings();
		$author   = (int) get_the_author_meta( 'ID' );

		echo '<div class="mantrio-by' . ( $is_large ? ' is-large' : '' ) . '">';

		if ( $is_large && $settings['author'] && $author && get_option( 'show_avatars' ) ) {
			echo get_avatar( $author, 44, '', '', array( 'class' => 'mantrio-by__photo' ) );
		}

		echo '<div>';

		if ( $settings['author'] && $author ) {
			echo '<a class="mantrio-by__name" rel="author" href="' . esc_url( get_author_posts_url( $author ) ) . '">' . esc_html( get_the_author() ) . '</a>';
		}

		echo '<span><time datetime="' . esc_attr( get_the_date( 'c' ) ) . '">' . esc_html( get_the_date() ) . '</time></span>';

		if ( $is_large ) {
			// A corrected comma a minute later is no news.
			if ( get_post_modified_time( 'U', true ) - get_post_time( 'U', true ) > DAY_IN_SECONDS ) {
				/* translators: %s: date */
				echo '<span>' . esc_html( sprintf( __( 'Updated %s', 'mantrabrain-starter-sites' ), get_the_modified_date() ) ) . '</span>';
			}

			$minutes = self::minutes( get_the_content() );
			/* translators: %d: number of minutes */
			echo '<span>' . esc_html( sprintf( _n( '%d minute to read', '%d minutes to read', $minutes, 'mantrabrain-starter-sites' ), $minutes ) ) . '</span>';
		}

		echo '</div></div>';
	}

	/**
	 * Categories of a post as links.
	 *
	 * @param int $most
	 */
	public static function topics( $most = 1 ) {
		$terms = get_the_category();
		$terms = array_filter(
			$terms,
			static function ( $term ) {
				return 'uncategorized' !== $term->slug;
			}
		);

		if ( ! $terms ) {
			return;
		}

		echo '<p class="mantrio-topic">';
		foreach ( array_slice( $terms, 0, $most ) as $term ) {
			echo '<a href="' . esc_url( get_category_link( $term ) ) . '" rel="category tag">' . esc_html( $term->name ) . '</a> ';
		}
		echo '</p>';
	}

	/**
	 * Links to share an article. Plain links: nobody is followed around, and nothing is loaded for them.
	 */
	public static function share() {
		$url   = rawurlencode( get_permalink() );
		$title = rawurlencode( html_entity_decode( get_the_title(), ENT_QUOTES, 'UTF-8' ) );
		$ways  = array(
			'https://www.facebook.com/sharer/sharer.php?u=' . $url,
			'https://x.com/intent/post?url=' . $url . '&text=' . $title,
			'https://wa.me/?text=' . $title . '%20' . $url,
			'https://www.linkedin.com/sharing/share-offsite/?url=' . $url,
		);

		echo '<ul class="mantrio-share" aria-label="' . esc_attr__( 'Share this article', 'mantrabrain-starter-sites' ) . '"><li class="mantrio-share__label" aria-hidden="true">' . esc_html__( 'Share', 'mantrabrain-starter-sites' ) . '</li>';

		foreach ( (array) apply_filters( 'mantrio_share_links', $ways, get_the_ID() ) as $way ) {
			list( $name, $svg ) = Frame::social( $way );
			/* translators: %s: name of a network */
			echo '<li><a href="' . esc_url( $way ) . '" rel="nofollow noopener" target="_blank" aria-label="' . esc_attr( sprintf( __( 'Share on %s, in a new tab', 'mantrabrain-starter-sites' ), $name ) ) . '">' . $svg . '</a></li>'; // phpcs:ignore WordPress.Security.EscapeOutput -- Icon of WordPress.
		}

		echo '<li><a href="' . esc_url( 'mailto:?subject=' . $title . '&body=' . $url ) . '" aria-label="' . esc_attr__( 'Send by email', 'mantrabrain-starter-sites' ) . '"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16v12H4z"/><path d="m4 7 8 6 8-6"/></svg></a></li></ul>';
	}

	/**
	 * Other articles of the same category, the newest first.
	 *
	 * @return \WP_Query|null
	 */
	public static function related() {
		$topics = wp_get_post_categories( get_the_ID() );

		$query = new \WP_Query(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'posts_per_page'      => 3,
				'post__not_in'        => array( get_the_ID() ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams
				'category__in'        => $topics,
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			)
		);

		if ( ! $query->have_posts() ) {
			return null;
		}

		update_post_thumbnail_cache( $query );

		return $query;
	}

	/**
	 * How many cards stand next to each other, so that no row ends with a hole.
	 *
	 * @param int $count
	 * @return int
	 */
	public static function columns( $count ) {
		return $count % 3 && 0 === $count % 2 ? 2 : 3;
	}

	/**
	 * A story in a list.
	 *
	 * @param string $kind  card, lead or row.
	 * @param int    $level Of the title.
	 */
	public static function story( $kind = 'card', $level = 2 ) {
		$tag   = 'h' . $level;
		$sizes = array( 'card' => 'medium_large', 'lead' => 'large', 'row' => 'medium' );
		$image = has_post_thumbnail() && ! post_password_required() ? get_the_post_thumbnail( null, $sizes[ $kind ], 'lead' === $kind ? array( 'loading' => false, 'fetchpriority' => 'high', 'alt' => '' ) : array( 'alt' => '' ) ) : '';

		echo '<article class="' . esc_attr( implode( ' ', get_post_class( 'mantrio-post is-' . $kind . ( $image ? '' : ' is-plain' ) ) ) ) . '">';
		echo $image ? '<a class="mantrio-post__photo" href="' . esc_url( get_permalink() ) . '" tabindex="-1" aria-hidden="true">' . $image . '</a>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- Made by WordPress.
		echo '<div class="mantrio-post__words">';

		if ( ! is_category() && 'post' === get_post_type() ) {
			self::topics();
		} elseif ( is_search() && 'post' !== get_post_type() ) {
			$type = get_post_type_object( get_post_type() );
			echo $type ? '<p class="mantrio-topic">' . esc_html( $type->labels->singular_name ) . '</p>' : '';
		}

		$title = get_the_title();
		echo '<' . $tag . '><a href="' . esc_url( get_permalink() ) . '">' . ( '' !== $title ? $title : esc_html__( '(no title)', 'mantrabrain-starter-sites' ) ) . '</a></' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- Title as WordPress prints it.
		$text = self::summary( 'lead' === $kind ? 40 : 22 );
		echo '' !== $text ? '<p class="mantrio-post__text">' . esc_html( $text ) . '</p>' : '';

		if ( 'post' === get_post_type() ) {
			self::byline();
		}

		echo '</div></article>';
	}

	/*
	 * For search engines and networks.
	 */

	/**
	 * Whether a plugin for search engines does this already.
	 *
	 * @return bool
	 */
	public static function has_seo() {
		$found = defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' );

		return (bool) apply_filters( 'mantrio_has_seo_plugin', $found );
	}

	/**
	 * Print it into the head of this page.
	 */
	public static function describe() {
		if ( ! self::has_seo() ) {
			add_action( 'wp_head', array( __CLASS__, 'head' ), 2 );
		}
	}

	/**
	 * Description, data for networks, structured data.
	 */
	public static function head() {
		$graph = array();
		$crumb = array( array( self::plain( get_bloginfo( 'name', 'raw' ) ), home_url( '/' ) ) );
		$text  = '';

		if ( is_singular( 'post' ) ) {
			$post   = get_queried_object();
			$locked = '' !== $post->post_password;
			$text   = $locked ? '' : self::plain( $post->post_excerpt ? $post->post_excerpt : wp_trim_words( strip_shortcodes( \Mantrio\Design\When::for_all( $post->post_content ) ), 30, ' …' ) );
			$title  = self::plain( get_the_title( $post ) );
			$url    = get_permalink( $post );
			$image  = $locked ? false : self::photo( (int) get_post_thumbnail_id( $post ) );
			$topics = array_values(
				array_filter(
					get_the_category( $post->ID ),
					static function ( $term ) {
						return 'uncategorized' !== $term->slug;
					}
				)
			);
			$types  = array( 'magazine' => 'NewsArticle', 'blog' => 'BlogPosting' );
			$type   = Frame::about( 'type' );
			$data   = array(
				'@type'            => isset( $types[ $type ] ) ? $types[ $type ] : 'Article',
				'headline'         => $title,
				'mainEntityOfPage' => $url,
				'datePublished'    => get_the_date( 'c', $post ),
				'dateModified'     => get_the_modified_date( 'c', $post ),
				'author'           => array( '@type' => 'Person', 'name' => get_the_author_meta( 'display_name', $post->post_author ), 'url' => get_author_posts_url( $post->post_author ) ),
				'publisher'        => array( '@type' => 'Organization', 'name' => self::plain( get_bloginfo( 'name', 'raw' ) ), 'url' => home_url( '/' ) ),
			);
			$logo   = self::logo();

			if ( $logo ) {
				$data['publisher']['logo'] = array( '@type' => 'ImageObject', 'url' => $logo );
			}
			if ( $text ) {
				$data['description'] = $text;
			}
			if ( $image ) {
				$data['image'] = array( $image[0] );
			}
			if ( $topics ) {
				$data['articleSection'] = $topics[0]->name;
				$crumb[]                = array( $topics[0]->name, get_category_link( $topics[0] ) );
			}

			$crumb[] = array( $title, $url );
			$graph[] = $data;
			$tags    = array( 'og:type' => 'article', 'og:title' => $title, 'og:url' => $url, 'og:site_name' => self::plain( get_bloginfo( 'name', 'raw' ) ), 'og:description' => $text, 'article:published_time' => $data['datePublished'], 'article:modified_time' => $data['dateModified'] );

			if ( $image ) {
				$tags += array( 'og:image' => $image[0], 'og:image:width' => $image[1], 'og:image:height' => $image[2] );
			}

			foreach ( array_filter( $tags ) as $name => $value ) {
				echo '<meta property="' . esc_attr( $name ) . '" content="' . esc_attr( $value ) . '">' . "\n";
			}

			echo '<meta name="twitter:card" content="' . ( $image ? 'summary_large_image' : 'summary' ) . '">' . "\n";
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$term    = get_queried_object();
			$text    = self::plain( $term->description );
			$url     = get_term_link( $term );
			$crumb[] = array( $term->name, is_string( $url ) ? $url : '' );
		} elseif ( is_author() ) {
			$text    = self::plain( get_the_author_meta( 'description', get_queried_object_id() ) );
			$crumb[] = array( get_the_author_meta( 'display_name', get_queried_object_id() ), get_author_posts_url( get_queried_object_id() ) );
		}

		if ( $text ) {
			echo '<meta name="description" content="' . esc_attr( wp_html_excerpt( $text, 160, ' …' ) ) . '">' . "\n";
		}

		if ( count( $crumb ) > 1 ) {
			$list = array();
			foreach ( $crumb as $i => $row ) {
				$list[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $row[0], 'item' => $row[1] );
			}
			$graph[] = array( '@type' => 'BreadcrumbList', 'itemListElement' => $list );
		}

		$graph = (array) apply_filters( 'mantrio_structured_data', $graph );

		if ( $graph ) {
			echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON with < and & as codes.
		}
	}

	/**
	 * A photo with its real size. WordPress would give the size it has in the column of the theme.
	 *
	 * @param int $id
	 * @return array|false Address, width, height.
	 */
	public static function photo( $id ) {
		$size = $id ? image_get_intermediate_size( $id, 'large' ) : false;

		return $size && ! empty( $size['url'] ) ? array( $size['url'], $size['width'], $size['height'] ) : ( $id ? wp_get_attachment_image_src( $id, 'full' ) : false );
	}

	/**
	 * @param string $text
	 * @return string
	 */
	public static function plain( $text ) {
		return trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' ) ) );
	}

	/**
	 * Logo in the header, or the icon of the site.
	 *
	 * @return string
	 */
	public static function logo() {
		$header = Frame::about( 'header' );
		$photo  = isset( $header['data']['logo'] ) ? \Mantrio\Builder\Photos::get( $header['data']['logo'] ) : null;

		return $photo ? $photo['url'] : (string) get_site_icon_url( 512 );
	}

	/*
	 * Three drafts to begin with, only when someone asks for them at the launch.
	 */

	/**
	 * They are part of the launch, so its undo removes those that nobody has changed.
	 *
	 * @param int $author
	 * @return int Number of drafts.
	 */
	public static function samples( $author ) {
		if ( Stories::count() || get_posts( array( 'numberposts' => 1, 'post_status' => array( 'publish', 'draft', 'pending', 'future' ), 'meta_key' => '_mantrio_sample', 'fields' => 'ids' ) ) ) { // phpcs:ignore WordPress.DB.SlowDBQuery -- Once, at a launch.
			return 0;
		}

		$paragraph = static function ( $text ) {
			return "<!-- wp:paragraph -->\n<p>" . esc_html( $text ) . "</p>\n<!-- /wp:paragraph -->\n\n";
		};
		$heading   = static function ( $text ) {
			return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . esc_html( $text ) . "</h2>\n<!-- /wp:heading -->\n\n";
		};
		$rows      = array(
			array(
				__( 'Sample: how to write a news story', 'mantrabrain-starter-sites' ),
				__( 'This is the summary. It stands below the title and in lists. Write it under "Excerpt".', 'mantrabrain-starter-sites' ),
				$paragraph( __( 'The first paragraph says who did what, where and when. Someone who stops reading here should know the most important thing.', 'mantrabrain-starter-sites' ) ) . $heading( __( 'Then the details', 'mantrabrain-starter-sites' ) ) . $paragraph( __( 'Go on with how and why. Say where you know it from. Short paragraphs are easier to read on a phone.', 'mantrabrain-starter-sites' ) ) . $paragraph( __( 'Replace this text with your story, choose a category, and publish it.', 'mantrabrain-starter-sites' ) ),
				'library',
			),
			array(
				__( 'Sample: a story with photos', 'mantrabrain-starter-sites' ),
				__( 'The featured image stands above the article and in every list. Its caption comes from the media library.', 'mantrabrain-starter-sites' ),
				$paragraph( __( 'Choose a photo that shows what happened, at least 1200 pixels wide. Write below it who and what it shows, and who took it.', 'mantrabrain-starter-sites' ) ) . $paragraph( __( 'Replace this text with your story, choose a category, and publish it.', 'mantrabrain-starter-sites' ) ),
				'hills',
			),
			array(
				__( 'Sample: a short note without a photo', 'mantrabrain-starter-sites' ),
				'',
				$paragraph( __( 'Not every story needs a photo. The lists show it with a larger title instead.', 'mantrabrain-starter-sites' ) ) . $paragraph( __( 'Replace this text with your story, choose a category, and publish it.', 'mantrabrain-starter-sites' ) ),
				'',
			),
		);
		$made      = 0;

		foreach ( $rows as $row ) {
			$id = wp_insert_post( wp_slash( array( 'post_type' => 'post', 'post_status' => 'draft', 'post_author' => $author, 'post_title' => $row[0], 'post_excerpt' => $row[1], 'post_content' => $row[2] ) ) );

			if ( ! $id || is_wp_error( $id ) ) {
				continue;
			}

			update_post_meta( $id, '_mantrio_sample', 1 );
			$photo = $row[3] ? \Mantrio\Builder\Photos::attach( $row[3] ) : 0;

			if ( $photo && ! is_wp_error( $photo ) ) {
				set_post_thumbnail( $id, $photo );
			}

			$made++;
		}

		return $made;
	}
}
