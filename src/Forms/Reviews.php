<?php
/**
 * Reviews from customers: from a message into the draft of a website, exactly as they were written, and out again.
 *
 * A person decides each time, on the screens. There is no tool for apps, no AI writes or changes the words, and nothing here
 * goes live: that is what the launch does.
 *
 * A review keeps a random key with its message and with its entry in the section. The launched box has it as a class, so the
 * review is found on live pages, too, also when the draft has changed since.
 *
 * @package Mantrio
 */

namespace Mantrio\Forms;

use Mantrio\Builder\Drafts;
use Mantrio\Builder\Language;
use Mantrio\Builder\Saved;
use Mantrio\Builder\Sites;
use Mantrio\Builder\Versions;
use Mantrio\Core\Access;
use Mantrio\Core\Settings;
use Mantrio\Patterns\Library;
use Mantrio\Patterns\Review;
use Mantrio\Rest\Api;

defined( 'ABSPATH' ) || exit;

/**
 * Reviews class.
 */
final class Reviews {

	const KEY = '_review_key';
	const NO  = '_review_no';

	/** Keys of reviews whose message is gone, with the time. No names and no words. */
	const GONE = 'mantrio_reviews_gone';

	/** Keys of reviews that were taken back and must not return, with the time. No names and no words, only hashes. */
	const OUT = 'mantrio_reviews_out';

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'before_delete_post', array( __CLASS__, 'forgotten' ) );
	}

	/**
	 * Who may put a review on a website: people who read the messages and build pages, and only as people.
	 */
	public static function routes() {
		$may = static function () {
			return self::may()
				? true
				: new \WP_Error( 'rest_forbidden', __( 'Your account may not do this. Ask an administrator of the site.', 'mantrabrain-starter-sites' ), array( 'status' => rest_authorization_required_code() ) );
		};

		foreach ( array( array( 'GET', '/reviews/ask', 'rest_ask' ), array( 'GET', '/reviews/(?P<id>\d+)', 'rest_places' ), array( 'POST', '/reviews/(?P<id>\d+)', 'rest_show' ), array( 'POST', '/reviews', 'rest_do' ) ) as $route ) {
			register_rest_route( Api::SPACE, $route[1], array( 'methods' => $route[0], 'callback' => array( __CLASS__, $route[2] ), 'permission_callback' => $may ) );
		}
	}

	/**
	 * @return bool
	 */
	public static function may() {
		return Access::messages() && Access::build() && ! did_action( 'application_password_did_authenticate' );
	}

	/*
	 * What a message says.
	 */

	/**
	 * The review in a message.
	 *
	 * @param \WP_Post $post
	 * @return array|null text, name, stars, date, may (the box is ticked). Null when it is another kind of message.
	 */
	public static function of( $post ) {
		$answers = get_post_meta( $post->ID, '_answers', true );
		$found   = array( 'rating' => '', 'longtext' => '', 'person' => '' );
		$asked   = array();

		foreach ( is_array( $answers ) ? $answers : array() as $answer ) {
			if ( isset( $found[ $answer['kind'] ] ) && '' === $found[ $answer['kind'] ] && is_string( $answer['value'] ) ) {
				$found[ $answer['kind'] ] = $answer['value'];
			}
			if ( 'publish' === $answer['kind'] ) {
				$asked[] = 'yes' === $answer['value'];
			}
			$found['is'] = isset( $found['is'] ) || in_array( $answer['kind'], array( 'rating', 'publish' ), true ) ? true : null;
		}

		return empty( $found['is'] ) ? null : array(
			'text'  => $found['longtext'],
			'name'  => $found['person'],
			'stars' => preg_match( '/^[1-5]$/', $found['rating'] ) ? $found['rating'] : '',
			'date'  => get_the_date( 'Y-m-d', $post ),
			'may'   => $asked && ! in_array( false, $asked, true ),
		);
	}

	/**
	 * Why a message cannot stand on the website, for the owner.
	 *
	 * @param \WP_Post $post
	 * @param array    $review
	 * @return string Empty when it can.
	 */
	private static function why_not( $post, $review ) {
		if ( 'publish' !== $post->post_status ) {
			return __( 'Bring the message back first.', 'mantrabrain-starter-sites' );
		}
		if ( ! $review['may'] ) {
			return __( 'This person has not allowed you to show it. You can write to them and ask.', 'mantrabrain-starter-sites' );
		}
		if ( get_post_meta( $post->ID, self::NO, true ) ) {
			return __( 'This person does not want it shown any more.', 'mantrabrain-starter-sites' );
		}

		return '' === $review['text'] ? __( 'There are no words in it, only stars.', 'mantrabrain-starter-sites' ) : '';
	}

	/**
	 * Whether a key belongs to a message that may be shown.
	 *
	 * @param string $key
	 * @return bool
	 */
	public static function is_known( $key ) {
		$post = self::post_of( $key );

		return $post && ! get_post_meta( $post->ID, self::NO, true );
	}

	/**
	 * @param string $key
	 * @return \WP_Post|null
	 */
	private static function post_of( $key ) {
		$list = preg_match( '/^[a-z0-9]{16}$/', (string) $key ) ? get_posts( array( 'post_type' => Messages::TYPE, 'post_status' => array( 'publish', 'trash', Messages::SPAM ), 'numberposts' => 1, 'meta_key' => self::KEY, 'meta_value' => $key ) ) : array(); // phpcs:ignore WordPress.DB.SlowDBQuery -- One message, for the owner.

		return $list ? $list[0] : null;
	}

	/**
	 * What the screen shows with a message.
	 *
	 * @param \WP_Post $post
	 * @return array|null
	 */
	public static function for_screen( $post ) {
		$review = self::of( $post );

		return $review ? array( 'can' => self::may(), 'why' => self::why_not( $post, $review ), 'key' => (string) get_post_meta( $post->ID, self::KEY, true ) ) + self::everywhere( (string) get_post_meta( $post->ID, self::KEY, true ) ) : null;
	}

	/**
	 * A badge for the list of messages.
	 *
	 * @param int $id
	 * @return array[]
	 */
	public static function notes( $id ) {
		$where = self::where( (string) get_post_meta( $id, self::KEY, true ) );

		if ( $where['live'] ) {
			return array( array( 'kind' => 'good', 'text' => __( 'On your website', 'mantrabrain-starter-sites' ) ) );
		}

		return $where['drafts'] ? array( array( 'kind' => 'plain', 'text' => __( 'In the draft', 'mantrabrain-starter-sites' ) ) ) : array();
	}

	/*
	 * Where reviews stand.
	 */

	/**
	 * @param string $key
	 * @param bool   $again Look again, because something has changed in this request.
	 * @return array drafts: rows of site, title, page, name. live: rows of title, url, site (id of the website it belongs to), name.
	 */
	public static function where( $key, $again = false ) {
		static $all = null;

		if ( '' === $key ) {
			return array( 'drafts' => array(), 'live' => array() );
		}
		if ( null === $all || $again ) {
			$all = self::look();
		}

		return isset( $all[ $key ] ) ? $all[ $key ] : array( 'drafts' => array(), 'live' => array() );
	}

	/**
	 * Look through all websites of the studio and all public pages.
	 *
	 * @return array[] key => drafts, live.
	 */
	private static function look() {
		global $wpdb;

		$all  = array();
		$none = array( 'drafts' => array(), 'live' => array() );
		$from = array();

		$prints = self::prints();

		foreach ( Sites::all() as $id => $row ) {
			$site = Sites::get( $id );

			foreach ( $site ? $site['pages'] : array() as $page ) {
				if ( $page['post_id'] ) {
					$from[ $page['post_id'] ] = array( $site['id'], $site['title'] );
				}
				$keyed = Review::all( $page['sections'] );

				// Somebody may have copied one, so that it has no key.
				foreach ( Review::found( $page['sections'], $prints ) as $key ) {
					$all[ $key ]             = isset( $all[ $key ] ) ? $all[ $key ] : $none;
					$all[ $key ]['drafts'][] = array( 'site' => $site['id'], 'title' => $site['title'], 'page' => $page['title'], 'name' => isset( $keyed[ $key ] ) ? Library::plain( $keyed[ $key ]['name'] ) : '' );
				}
			}
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- A screen of the owner, always fresh.
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_content FROM $wpdb->posts WHERE post_status IN ( 'publish', 'private', 'future' ) AND post_type NOT IN ( 'revision', %s ) AND post_content LIKE %s LIMIT 500", Messages::TYPE, '%' . $wpdb->esc_like( Review::MARK ) . '%' ) ) as $post ) {
			preg_match_all( '/' . Review::MARK . '([a-z0-9]{16})\b/', $post->post_content, $m );

			foreach ( array_unique( $m[1] ) as $key ) {
				$all[ $key ]           = isset( $all[ $key ] ) ? $all[ $key ] : $none;
				$all[ $key ]['live'][] = self::live( $post->ID, $from );
			}
		}

		return $all;
	}

	/**
	 * Words and names of all reviews that are or were on a website, not readable.
	 *
	 * @return array[] key => list of Review::prints().
	 */
	private static function prints() {
		$all = self::prints_in( self::listed( self::GONE ) + self::listed( self::OUT ) );
		$add = static function ( $key, $text, $name ) use ( &$all ) {
			$print       = Review::prints( $text, $name );
			$all[ $key ] = isset( $all[ $key ] ) ? $all[ $key ] : array();

			if ( $print && ! in_array( $print, $all[ $key ], true ) ) {
				$all[ $key ][] = $print;
			}
		};

		foreach ( get_posts( array( 'post_type' => Messages::TYPE, 'post_status' => array( 'publish', 'trash', Messages::SPAM ), 'numberposts' => 500, 'meta_key' => self::KEY ) ) as $post ) { // phpcs:ignore WordPress.DB.SlowDBQuery -- A screen of the owner.
			$review = self::of( $post );
			$review && $add( get_post_meta( $post->ID, self::KEY, true ), self::html( $review['text'] ), self::html( $review['name'] ) );
		}

		// The owner may have shortened one, and the copy is of that.
		foreach ( array_keys( Sites::all() ) as $id ) {
			$site = Sites::get( $id );
			foreach ( $site ? Review::all( $site['pages'] ) : array() as $key => $item ) {
				$add( $key, $item['text'], $item['name'] );
			}
		}

		return $all;
	}

	/**
	 * @param array[] $list Rows of GONE or OUT.
	 * @return array[] key => list of Review::prints().
	 */
	private static function prints_in( $list ) {
		return array_map(
			static function ( $row ) {
				return $row['prints'];
			},
			$list
		);
	}

	/**
	 * where(), and also live pages with a copy that has no key. That is one more search, so only for a single review.
	 *
	 * @param string $key
	 * @param bool   $again
	 * @return array
	 */
	public static function everywhere( $key, $again = false ) {
		global $wpdb;

		$where  = self::where( $key, $again );
		$post   = self::post_of( $key );
		$review = $post ? self::of( $post ) : null;

		if ( ! $review ) {
			return $where;
		}

		// The longest piece without signs that a page may write in another way.
		$pieces = preg_split( '/[^\p{L}\p{N} ,.]+/u', $review['text'] );
		usort(
			$pieces,
			static function ( $a, $b ) {
				return strlen( $b ) - strlen( $a );
			}
		);
		if ( mb_strlen( trim( $pieces[0] ) ) < 4 || ! Review::prints( self::html( $review['text'] ), self::html( $review['name'] ) ) ) {
			return $where;
		}

		$bare = static function ( $text ) {
			return mb_strtolower( (string) preg_replace( '/[^\p{L}\p{N}]+/u', '', $text ) );
		};
		$text = $bare( $review['text'] );
		$name = $bare( $review['name'] );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- A screen of the owner, always fresh.
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_content FROM $wpdb->posts WHERE post_status IN ( 'publish', 'private', 'future' ) AND post_type NOT IN ( 'revision', %s ) AND post_content LIKE %s LIMIT 100", Messages::TYPE, '%' . $wpdb->esc_like( trim( $pieces[0] ) ) . '%' ) ) as $row ) {
			$page = $bare( Library::plain( $row->post_content ) );
			$url  = (string) get_permalink( $row->ID );

			if ( '' !== $name && false !== strpos( $page, $text ) && false !== strpos( $page, $name ) && ! in_array( $url, array_column( $where['live'], 'url' ), true ) ) {
				$where['live'][] = self::live( $row->ID, self::sites_of() );
			}
		}

		return $where;
	}

	/**
	 * @return array[] page of WordPress => id and title of its website.
	 */
	private static function sites_of() {
		$from = array();

		foreach ( Sites::all() as $id => $row ) {
			foreach ( isset( $row['posts'] ) ? $row['posts'] : array() as $post ) {
				$from[ $post ] = array( $id, $row['title'] );
			}
		}

		return $from;
	}

	/**
	 * @param int     $id
	 * @param array[] $from See sites_of().
	 * @return array
	 */
	private static function live( $id, $from ) {
		return array(
			'title' => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
			'url'   => (string) get_permalink( $id ),
			'edit'  => (string) get_edit_post_link( $id, 'raw' ),
			'site'  => isset( $from[ $id ] ) ? $from[ $id ][0] : '',
			'name'  => isset( $from[ $id ] ) ? $from[ $id ][1] : '',
		);
	}

	/**
	 * Where a review stands, in one sentence for the tools of WordPress.
	 *
	 * @param array $where
	 * @return string Empty when it stands nowhere.
	 */
	public static function told( $where ) {
		$text = array();

		if ( $where['live'] ) {
			/* translators: %s: titles of pages */
			$text[] = sprintf( __( 'Visitors still see this review on: %s.', 'mantrabrain-starter-sites' ), implode( ', ', array_unique( array_column( $where['live'], 'title' ) ) ) );
		}
		if ( $where['drafts'] ) {
			/* translators: %s: names of websites */
			$text[] = sprintf( __( 'This review is still in the draft of: %s.', 'mantrabrain-starter-sites' ), implode( ', ', array_unique( array_column( $where['drafts'], 'title' ) ) ) );
		}
		if ( $text ) {
			$text[] = __( 'Take it out under Mantrio, Messages, and launch again.', 'mantrabrain-starter-sites' );
		}

		return implode( ' ', $text );
	}

	/*
	 * Onto the website.
	 */

	/**
	 * Put a review into the draft of a website.
	 *
	 * @param int    $id      Message.
	 * @param string $site_id
	 * @param string $page_id
	 * @param string $section Id of a section with reviews; empty for a new one at the end of the page.
	 * @return true|\WP_Error
	 */
	public static function show( $id, $site_id, $page_id, $section = '' ) {
		$post   = get_post( $id );
		$review = $post && Messages::TYPE === $post->post_type ? self::of( $post ) : null;
		$why    = $review ? self::why_not( $post, $review ) : __( 'This message is not here any more.', 'mantrabrain-starter-sites' );

		if ( $why ) {
			return new \WP_Error( 'no_review', $why, array( 'status' => 400 ) );
		}

		$key = (string) get_post_meta( $id, self::KEY, true );
		if ( '' === $key ) {
			$key = strtolower( wp_generate_password( 16, false ) );
			update_post_meta( $id, self::KEY, $key );
		}

		$entry = array( 'text' => self::html( $review['text'] ), 'name' => self::html( $review['name'] ), 'stars' => $review['stars'], 'date' => $review['date'], 'review' => $key );
		$done  = self::change(
			$site_id,
			static function ( $site ) use ( $page_id, $section, $entry ) {
				foreach ( $site['pages'] as $p => $page ) {
					if ( $page['id'] !== $page_id ) {
						continue;
					}
					if ( '' === $section ) {
						$site['pages'][ $p ]['sections'][] = self::fresh( $site, $page, $entry );

						return $site;
					}
					foreach ( $page['sections'] as $s => $item ) {
						if ( $item['id'] === $section && self::takes( $item ) ) {
							$new = self::added( $item, $entry );

							if ( is_wp_error( $new ) ) {
								return $new;
							}
							$site['pages'][ $p ]['sections'][ $s ] = $new;

							return $site;
						}
					}
				}

				return new \WP_Error( 'no_section', __( 'This section is not there any more. Choose another one.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
			}
		);

		return is_wp_error( $done ) ? $done : true;
	}

	/**
	 * What a visitor wrote, as the document keeps texts. Nothing in it is a command.
	 *
	 * @param string $text
	 * @return string
	 */
	private static function html( $text ) {
		return str_replace( "\n", '<br>', htmlspecialchars( trim( str_replace( array( "\r\n", "\r" ), "\n", $text ) ), ENT_NOQUOTES, 'UTF-8' ) );
	}

	/**
	 * Whether a section has room for reviews from the messages.
	 *
	 * @param array $item
	 * @return bool
	 */
	private static function takes( $item ) {
		$section = Library::get( $item['section'] );

		return $section && isset( $section['fields']['items']['fields']['review'] );
	}

	/**
	 * Entries without the examples nobody has replaced.
	 *
	 * @param array $item
	 * @return array[]
	 */
	private static function rows( $item ) {
		$examples = array_column( Library::get( $item['section'] )['fields']['items']['default'], 'text' );

		return array_values(
			array_filter(
				$item['data']['items'],
				static function ( $row ) use ( $examples ) {
					return ! empty( $row['review'] ) || ! in_array( Library::plain( $row['text'] ), $examples, true );
				}
			)
		);
	}

	/**
	 * A section with one more review, the newest first.
	 *
	 * @param array $item
	 * @param array $entry
	 * @return array|\WP_Error
	 */
	private static function added( $item, $entry ) {
		$rows = self::rows( $item );

		if ( in_array( $entry['review'], array_column( $rows, 'review' ), true ) ) {
			return new \WP_Error( 'twice', __( 'This review stands in that section already.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		}
		if ( count( $rows ) >= Library::get( $item['section'] )['fields']['items']['max'] ) {
			return new \WP_Error( 'full', __( 'This section is full. Take one out in the studio, or choose another section.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		}

		// What the owner has typed next to examples still has to be looked at.
		$item['sample']        = ! empty( $item['sample'] ) && count( array_filter( array_column( $rows, 'review' ) ) ) < count( $rows );
		$item['data']['items'] = array_merge( array( $entry ), $rows );

		return $item;
	}

	/**
	 * A new section with one review.
	 *
	 * @param array $site
	 * @param array $page
	 * @param array $entry
	 * @return array
	 */
	private static function fresh( $site, $page, $entry ) {
		$title = Language::draw(
			$site,
			$page,
			static function () {
				return __( 'What our customers say', 'mantrabrain-starter-sites' );
			}
		);

		return array( 'section' => 'testimonials-cards', 'data' => array( 'title' => esc_html( $title ), 'items' => array( $entry ) ), 'sample' => false );
	}

	/**
	 * Change the stored draft of a website. Copies of a section on other pages follow, as in the studio.
	 *
	 * @param string   $site_id
	 * @param callable $work    Gets the document and gives it back, or an error.
	 * @return array|\WP_Error The document before and after.
	 */
	private static function change( $site_id, $work ) {
		return Settings::alone(
			array( Sites::ITEM . $site_id, Versions::OPTION . $site_id, Drafts::OPTION . $site_id ),
			static function () use ( $site_id, $work ) {
				$old = Sites::get( $site_id );

				if ( ! $old ) {
					return new \WP_Error( 'no_site', __( 'This website is not here any more.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
				}

				$new = $work( $old );
				$new = is_wp_error( $new ) || $new === $old ? $new : Sites::save( $site_id, \Mantrio\Agent\Content::follow( $old, $new ), $old['rev'] );

				return is_wp_error( $new ) ? $new : array( $old, $new );
			}
		);
	}

	/*
	 * Off the website.
	 */

	/**
	 * Drop what customers have taken back, on every way into a website and before a launch. One option is read for it.
	 *
	 * @param array $data A website, a page or a list of sections.
	 * @return array
	 */
	public static function clean( $data ) {
		$out = self::listed( self::OUT );

		return $out ? Review::without( $data, self::prints_in( $out ) ) : $data;
	}

	/**
	 * Take a review out of every draft, with copies that an app or somebody else has made of it.
	 *
	 * @param string $key
	 * @param bool   $wipe Also out of what is kept beside them: unsaved changes, earlier versions, kept sections, and what
	 *                     apps have done. And it cannot come back with an older copy.
	 * @return true|\WP_Error
	 */
	public static function take_out( $key, $wipe = false ) {
		if ( ! preg_match( '/^[a-z0-9]{16}$/', $key ) ) {
			return new \WP_Error( 'no_review', __( 'This review is not there any more.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
		}

		$all    = self::prints();
		$prints = array( $key => isset( $all[ $key ] ) ? $all[ $key ] : array() );
		$out    = static function ( $data ) use ( $prints ) {
			return Review::without( $data, $prints );
		};

		// First of all, so that whoever saves an older copy right now does not bring it back.
		if ( $wipe ) {
			self::note( self::OUT, $key, $prints[ $key ], 2000 );
		}

		foreach ( array_keys( Sites::all() ) as $id ) {
			$done = self::change( $id, $out );

			if ( is_wp_error( $done ) ) {
				return $done;
			}
			Drafts::rewrite( $id, $out, $done[0]['rev'], $done[1]['rev'] );

			if ( $wipe ) {
				Versions::rewrite( $id, $out );
				\Mantrio\Agent\Journal::without( $id, $key, $prints[ $key ] );
			}
		}

		if ( $wipe ) {
			Settings::alone(
				array( Saved::OPTION ),
				static function () use ( $out ) {
					$list = Saved::all();
					$new  = $out( $list );

					if ( $new !== $list ) {
						update_option( Saved::OPTION, $new, false );
					}
				}
			);
		}

		self::where( $key, true );

		return true;
	}

	/**
	 * A message is deleted for good, by hand, by the tools of WordPress or because its time is over. If its review still
	 * stands somewhere, the owner has to know.
	 *
	 * @param int $id
	 */
	public static function forgotten( $id ) {
		$key = Messages::TYPE === get_post_type( $id ) ? (string) get_post_meta( $id, self::KEY, true ) : '';

		if ( '' === $key || ! array_filter( self::where( $key, true ) ) ) {
			return;
		}

		$all = self::prints();
		self::note( self::GONE, $key, isset( $all[ $key ] ) ? $all[ $key ] : array(), 500 );
	}

	/**
	 * @param string  $option GONE or OUT.
	 * @param string  $key
	 * @param array[] $prints
	 * @param int     $most
	 */
	private static function note( $option, $key, $prints, $most ) {
		Settings::alone(
			array( $option ),
			static function () use ( $option, $key, $prints, $most ) {
				update_option( $option, array_slice( array( $key => array( 'time' => time(), 'prints' => $prints ) ) + self::listed( $option ), 0, $most, true ), false );
			}
		);
	}

	/**
	 * @param string $option GONE or OUT.
	 * @return array[] key => time, prints.
	 */
	private static function listed( $option ) {
		$list = get_option( $option );

		return is_array( $list ) ? array_filter( $list, 'is_array' ) : array();
	}

	/**
	 * Reviews without a message that still stand somewhere, for the screen.
	 *
	 * @return array[] key, drafts, live.
	 */
	public static function gone() {
		$list = array();

		foreach ( self::may() ? array_keys( self::listed( self::GONE ) ) : array() as $key ) {
			$where = self::where( (string) $key );

			if ( array_filter( $where ) ) {
				$list[] = array( 'key' => (string) $key ) + $where;
			}
		}

		return $list;
	}

	/**
	 * Once a day: what stands nowhere for a month needs no note.
	 */
	public static function tidy() {
		$list = self::listed( self::GONE );
		$new  = array();

		foreach ( $list as $key => $row ) {
			if ( $row['time'] > time() - MONTH_IN_SECONDS || array_filter( self::where( (string) $key ) ) ) {
				$new[ $key ] = $row;
			}
		}

		if ( $new !== $list ) {
			$new ? update_option( self::GONE, $new, false ) : delete_option( self::GONE );
		}
	}

	/*
	 * The screen.
	 */

	/**
	 * Websites, pages and sections a review can go to.
	 */
	public static function rest_places( $request ) {
		$list = array();

		foreach ( array_keys( Sites::all() ) as $id ) {
			$site = Sites::get( $id );

			if ( ! $site ) {
				continue;
			}

			$pages    = array();
			$sections = array();

			foreach ( $site['pages'] as $page ) {
				$pages[] = array( 'id' => $page['id'], 'title' => $page['title'] );

				foreach ( $page['sections'] as $item ) {
					if ( self::takes( $item ) ) {
						$rows       = self::rows( $item );
						$title      = isset( $item['data']['title'] ) ? Library::plain( $item['data']['title'] ) : '';
						$sections[] = array(
							'id'    => $item['id'],
							'page'  => $page['id'],
							'title' => $page['title'] . ': ' . ( '' !== $title ? $title : Library::get( $item['section'] )['title'] ),
							'count' => count( $rows ),
							'most'  => Library::get( $item['section'] )['fields']['items']['max'],
						);
					}
				}
			}

			$list[] = array( 'id' => $site['id'], 'title' => $site['title'], 'pages' => $pages, 'sections' => $sections, 'unsaved' => (bool) get_option( Drafts::OPTION . $site['id'] ) );
		}

		return rest_ensure_response( array( 'websites' => $list ) );
	}

	/**
	 * Put a review into a draft.
	 */
	public static function rest_show( $request ) {
		$done = self::show( (int) $request['id'], sanitize_key( (string) $request['site'] ), sanitize_key( (string) $request['page'] ), sanitize_key( (string) $request['section'] ) );

		return is_wp_error( $done ) ? $done : rest_ensure_response( array( 'sites' => Sites::for_screen() ) );
	}

	/**
	 * out: take a review out of all drafts; with "no" the person does not want it shown any more. keep: the owner knows that
	 * the message is gone, and the review stays.
	 */
	public static function rest_do( $request ) {
		$key  = sanitize_key( (string) $request['key'] );
		$post = self::post_of( $key );
		$done = true;

		if ( 'keep' === $request['do'] ) {
			Settings::alone(
				array( self::GONE ),
				static function () use ( $key ) {
					update_option( self::GONE, array_diff_key( self::listed( self::GONE ), array( $key => 1 ) ), false );
				}
			);
		} elseif ( 'out' === $request['do'] ) {
			$no = $post && ! empty( $request['no'] );

			if ( $no ) {
				update_post_meta( $post->ID, self::NO, 1 );
			}
			$done = self::take_out( $key, $no || ! $post );
		}

		return is_wp_error( $done ) ? $done : rest_ensure_response( array( 'where' => self::everywhere( $key, true ), 'gone' => self::gone(), 'sites' => Sites::for_screen() ) );
	}

	/**
	 * Live pages with a form that asks for stars, for the link to customers, and websites where one waits for the launch.
	 */
	public static function rest_ask() {
		global $wpdb;

		$pages = array();
		$types = array_values( get_post_types( array( 'public' => true ) ) );

		// phpcs:ignore WordPress.DB -- A screen of the owner. The placeholders are as many as there are types.
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_content FROM $wpdb->posts WHERE post_status = 'publish' AND post_password = '' AND post_type IN (" . implode( ',', array_fill( 0, count( $types ), '%s' ) ) . ') AND post_content LIKE %s ORDER BY ID DESC LIMIT 20', array_merge( $types, array( '%' . $wpdb->esc_like( '"kind":"rating"' ) . '%' ) ) ) ) as $post ) {
			// Which form of the page it is, so that the link leads right to it. If it does not, the page opens at its top.
			$n       = substr_count( substr( $post->post_content, 0, (int) strpos( $post->post_content, '"kind":"rating"' ) ), '<!-- wp:' . Form::BLOCK . ' ' );
			$pages[] = array( 'title' => html_entity_decode( get_the_title( $post->ID ), ENT_QUOTES, 'UTF-8' ), 'url' => get_permalink( $post->ID ) . '#mantrio-form-' . max( 1, $n ) );
		}

		$waiting = array();
		foreach ( $pages ? array() : array_keys( Sites::all() ) as $id ) {
			$site = Sites::get( $id );

			if ( $site && false !== strpos( (string) wp_json_encode( $site['pages'] ), '"kind":"rating"' ) ) {
				$waiting[] = array( 'id' => $site['id'], 'title' => $site['title'] );
			}
		}

		return rest_ensure_response(
			array(
				'pages'   => $pages,
				'waiting' => $waiting,
				/* translators: 1: name of the business, 2: the word LINK, which is replaced by an address. Keep the empty lines. */
				'text'    => sprintf( __( "Hello,\n\nthank you for choosing %1\$s. Would you tell us in a few words how it was? It takes a minute and helps others to decide.\n\n%2\$s\n\nThank you!", 'mantrabrain-starter-sites' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), 'LINK' ),
			)
		);
	}
}
