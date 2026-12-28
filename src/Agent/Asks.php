<?php
/**
 * What an app would like to change on the live site, and may not without the yes of a person: a published article, prices of
 * the shop, the descriptions of photos, a note for later. It waits on the screen "Connect your AI", with what stands there now beside it.
 *
 * A wish ends when the live text has changed in the meantime, and after thirty days.
 *
 * @package Mantrio
 */

namespace Mantrio\Agent;

use Mantrio\Builder\Sites;
use Mantrio\Core\Settings;
use Mantrio\Core\Text;

defined( 'ABSPATH' ) || exit;

/**
 * Asks class.
 */
final class Asks {

	const OPTION = 'mantrio_agent_asks';
	const MOST   = 100;
	const DAYS   = 30;
	const ROWS   = 1000;

	/** Wishes for the shop are short, and a sale has many of them. */
	const GOODS = 400;

	/**
	 * @return array[] Id => row, newest first.
	 */
	private static function all() {
		$all = get_option( self::OPTION );

		return array_filter(
			is_array( $all ) ? $all : array(),
			static function ( $row ) {
				return $row['time'] > time() - self::DAYS * DAY_IN_SECONDS;
			}
		);
	}

	/**
	 * @return int
	 */
	public static function count() {
		return count( self::all() );
	}

	/**
	 * @param array[] $rows kind, target, before, after, mark. All of them are one wish.
	 * @return true|\WP_Error
	 */
	public static function add( $rows ) {
		return Settings::alone(
			array( self::OPTION ),
			static function () use ( $rows ) {
				$all   = self::all();
				$group = strtolower( wp_generate_password( 8, false ) );
				$new   = array();

				foreach ( $rows as $row ) {
					// A later wish for the same thing takes the place of the earlier one. Notes stand beside each other.
					foreach ( 'note' === $row['kind'] ? array() : $all as $id => $old ) {
						if ( $old['kind'] === $row['kind'] && (string) $old['target'] === (string) $row['target'] ) {
							unset( $all[ $id ] );
						}
					}

					$id         = strtolower( wp_generate_password( 10, false ) );
					$new[ $id ] = array( 'id' => $id, 'group' => $group, 'time' => time(), 'by' => Keys::name(), 'user' => get_current_user_id() ) + $row;
				}

				$goods = array( 'kind' => 'shop' );

				if ( count( wp_list_filter( $new + $all, $goods, 'NOT' ) ) > self::MOST || count( wp_list_filter( $new + $all, $goods ) ) > self::GOODS ) {
					return new \WP_Error( 'many_asks', 'So many wishes wait for the owner already that there is no room for more. Ask them to look at them first, in WordPress under Mantrio, Connect your AI.' );
				}

				return Settings::put( self::OPTION, $new + $all ) ? true : Settings::not_stored();
			}
		);
	}

	/**
	 * Whether something is proposed for this already.
	 *
	 * @param string $kind
	 * @param int    $target
	 * @return bool
	 */
	public static function waits( $kind, $target ) {
		foreach ( self::all() as $row ) {
			if ( $row['kind'] === $kind && (string) $row['target'] === (string) $target ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * What is proposed for something already.
	 *
	 * @param string $kind
	 * @param int    $target
	 * @return array|null The row, and yours: whether the app that asks has proposed it.
	 */
	public static function one( $kind, $target ) {
		foreach ( self::all() as $row ) {
			if ( $row['kind'] === $kind && (string) $row['target'] === (string) $target ) {
				return $row + array( 'yours' => self::is_own( $row ) );
			}
		}

		return null;
	}

	/**
	 * What waits, for an app.
	 *
	 * @return array[] id, what, about, since, yours.
	 */
	public static function waiting() {
		$names = array( 'article' => 'other words', 'seo' => 'texts for search engines', 'alt' => 'description of a photo', 'note' => 'a note for all apps', 'shop' => 'price or stock' );
		$list  = array();

		foreach ( array_slice( self::all(), 0, 40 ) as $row ) {
			$list[] = array(
				'id'    => $row['id'],
				'what'  => $names[ $row['kind'] ],
				'about' => 'note' === $row['kind'] ? self::words( $row['after'] ) : get_the_title( (int) $row['target'] ),
				'since' => wp_date( 'Y-m-d', $row['time'] ),
				'yours' => self::is_own( $row ),
			);
		}

		return $list;
	}

	/**
	 * Take back what the same app has proposed.
	 *
	 * @param array $args ids.
	 * @return array|\WP_Error
	 */
	public static function withdraw( $args ) {
		return Settings::alone(
			array( self::OPTION ),
			static function () use ( $args ) {
				$all  = self::all();
				$gone = 0;
				$left = array();

				foreach ( array_unique( array_map( 'strval', $args['ids'] ) ) as $id ) {
					if ( isset( $all[ $id ] ) && self::is_own( $all[ $id ] ) ) {
						unset( $all[ $id ] );
						$gone++;
					} else {
						$left[] = $id;
					}
				}

				if ( ! $gone ) {
					return new \WP_Error( 'not_yours', 'Nothing with these ids waits that you have proposed. The owner decides about the rest.' );
				}
				if ( ! Settings::put( self::OPTION, $all ) ) {
					return Settings::not_stored();
				}

				return array( 'taken_back' => $gone ) + ( $left ? array( 'left' => $left ) : array() );
			}
		);
	}

	/**
	 * @param array $row
	 * @return bool
	 */
	private static function is_own( $row ) {
		return Keys::name() === $row['by'] && get_current_user_id() === (int) $row['user'];
	}

	/**
	 * What to tell the app.
	 *
	 * @param string $what
	 * @return array
	 */
	public static function said( $what ) {
		return array( 'waits' => $what . ' Nothing has changed yet. The owner says yes or no in WordPress, under Mantrio, Connect your AI. Tell them so.', 'where' => mantrio_url( 'connect' ) );
	}

	/**
	 * Say yes or no.
	 *
	 * @param mixed $ids
	 * @param bool  $yes
	 * @return array done, failed: sentences.
	 */
	public static function decide( $ids, $yes ) {
		return Settings::alone(
			array( self::OPTION, Rules::OPTION, 'mantrio_agent_log_diary' ),
			static function () use ( $ids, $yes ) {
				$all    = self::all();
				$done   = 0;
				$failed = array();

				foreach ( array_filter( (array) $ids, 'is_string' ) as $id ) {
					if ( ! isset( $all[ $id ] ) ) {
						$failed['gone'] = __( 'Somebody has decided this already.', 'mantrabrain-starter-sites' );
						continue;
					}

					$row    = $all[ $id ];
					$result = $yes ? self::apply( $row ) : true;

					if ( is_wp_error( $result ) ) {
						$failed[ $result->get_error_code() ] = $result->get_error_message();

						// What cannot be done any more goes. Everything else stays, for another person or another time.
						if ( ! in_array( $result->get_error_code(), array( 'gone', 'changed' ), true ) ) {
							continue;
						}
					} else {
						$done++;
					}
					unset( $all[ $id ] );

					// Many products take their time. Should the server stop in between, the list is right all the same.
					if ( 'shop' === $row['kind'] ) {
						Settings::put( self::OPTION, $all );
					}
				}

				Settings::put( self::OPTION, $all );

				return array( 'done' => $done, 'failed' => array_values( $failed ) );
			}
		);
	}

	/**
	 * @param array $row
	 * @return true|\WP_Error
	 */
	private static function apply( $row ) {
		$no = new \WP_Error( 'no_access', __( 'Your account may not do this. Ask an administrator of the site.', 'mantrabrain-starter-sites' ) );

		switch ( $row['kind'] ) {
			case 'article':
				$post = get_post( (int) $row['target'] );

				if ( ! $post || 'trash' === $post->post_status ) {
					return new \WP_Error( 'gone', __( 'This article is not here any more.', 'mantrabrain-starter-sites' ) );
				}
				if ( ! current_user_can( 'edit_post', $post->ID ) ) {
					return $no;
				}
				if ( Articles::version( $post ) !== $row['mark'] ) {
					return new \WP_Error( 'changed', __( 'The article was changed in the meantime, so the proposal does not fit any more. Ask the app for a new one.', 'mantrabrain-starter-sites' ) );
				}

				$who = Articles::open_by( $post->ID );

				if ( '' !== $who ) {
					/* translators: %s: name of a person */
					return new \WP_Error( 'open', sprintf( __( '%s has this article open right now. Say yes once they have closed it.', 'mantrabrain-starter-sites' ), $who ) );
				}

				$done = Articles::save( $post->ID, $row['after'] );

				if ( ! is_wp_error( $done ) ) {
					/* translators: %s: title of an article */
					Journal::note( 'update_article', sprintf( __( 'Changed "%s"', 'mantrabrain-starter-sites' ), get_the_title( $post->ID ) ), get_edit_post_link( $post->ID, 'raw' ), $row['by'] );
				}

				return $done;

			case 'seo':
				$id = (int) $row['target'];

				if ( ! get_post( $id ) ) {
					return new \WP_Error( 'gone', __( 'This page is not here any more.', 'mantrabrain-starter-sites' ) );
				}
				if ( ! current_user_can( 'edit_post', $id ) ) {
					return $no;
				}
				if ( ! Live::fits( $row ) ) {
					return new \WP_Error( 'changed', __( 'These texts were changed in the meantime, so the proposal does not fit any more. Ask the app for a new one.', 'mantrabrain-starter-sites' ) );
				}

				Live::save_seo( $row );
				$was = implode( ' / ', array_filter( array_map( 'strval', $row['before'] ) ) );
				/* translators: %s: title of a page */
				$text = sprintf( __( 'Changed the texts for search engines of "%s".', 'mantrabrain-starter-sites' ), get_the_title( $id ) );
				/* translators: %s: earlier text */
				$text .= '' === $was ? '' : ' ' . sprintf( __( 'Before: %s', 'mantrabrain-starter-sites' ), $was );
				Journal::note( 'suggest_search_texts', $text, get_edit_post_link( $id, 'raw' ), $row['by'] );

				return true;

			case 'alt':
				$id = (int) $row['target'];

				if ( ! wp_attachment_is_image( $id ) ) {
					return new \WP_Error( 'gone', __( 'This photo is not here any more.', 'mantrabrain-starter-sites' ) );
				}
				if ( ! current_user_can( 'edit_post', $id ) ) {
					return $no;
				}
				if ( '' !== trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) ) {
					return new \WP_Error( 'changed', __( 'Somebody has described this photo in the meantime. Their words stay.', 'mantrabrain-starter-sites' ) );
				}

				update_post_meta( $id, '_wp_attachment_image_alt', wp_slash( $row['after'] ) );
				/* translators: %s: name of a photo */
				Journal::note( 'describe_photos', sprintf( __( 'Described the photo "%s"', 'mantrabrain-starter-sites' ), get_the_title( $id ) ), get_edit_post_link( $id, 'raw' ), $row['by'] );

				return true;

			case 'shop':
				return Products::apply( $row, $row['group'], $row['by'] );

			case 'note':
				$was = Rules::notes( $row['target'] );

				return Rules::set_notes( $row['target'], ( '' === $was ? '' : $was . "\n" ) . $row['after'] );
		}

		return $no;
	}

	/**
	 * For the screen: wishes that belong together stand together.
	 *
	 * @return array[] group, kind, by, time, title, link, items: id, label, photo, rows (label, before, after), old. For the shop also
	 *                 marks: what to look at twice, and size: how many prices.
	 */
	public static function for_screen() {
		$groups = array();

		foreach ( self::all() as $row ) {
			$key = $row['group'];

			if ( ! isset( $groups[ $key ] ) ) {
				$groups[ $key ] = array( 'group' => $key, 'kind' => $row['kind'], 'by' => $row['by'], 'time' => $row['time'], 'title' => '', 'link' => '', 'items' => array() );
			}

			$item = array( 'id' => $row['id'], 'label' => '', 'photo' => '', 'rows' => array(), 'more' => 0, 'old' => false );

			if ( 'article' === $row['kind'] ) {
				$post                    = get_post( (int) $row['target'] );
				$item['old']             = ! $post || Articles::version( $post ) !== $row['mark'];
				$item['rows']            = self::differ( $row );
				$item['more']            = max( 0, count( $item['rows'] ) - self::ROWS );
				$item['rows']            = array_slice( $item['rows'], 0, self::ROWS );
				$groups[ $key ]['title'] = $post ? $post->post_title : '';
				$groups[ $key ]['link']  = $post ? (string) get_permalink( $post ) : '';
				$item['label']           = $post ? $post->post_title : '';
			} elseif ( 'seo' === $row['kind'] ) {
				$item['old']   = ! Live::fits( $row );
				$item['label'] = get_the_title( (int) $row['target'] );

				foreach ( array( 'title' => __( 'Title for search engines', 'mantrabrain-starter-sites' ), 'description' => __( 'Description for search engines', 'mantrabrain-starter-sites' ) ) as $name => $label ) {
					if ( isset( $row['after'][ $name ] ) ) {
						$item['rows'][] = array( 'label' => $label, 'before' => $row['before'][ $name ], 'after' => $row['after'][ $name ] );
					}
				}
			} elseif ( 'alt' === $row['kind'] ) {
				$item['label'] = get_the_title( (int) $row['target'] );
				$item['photo'] = (string) wp_get_attachment_image_url( (int) $row['target'], 'thumbnail' );
				$item['rows']  = array( array( 'label' => '', 'before' => '', 'after' => $row['after'] ) );
			} elseif ( 'shop' === $row['kind'] ) {
				$item['old']             = ! Products::fits( $row );
				$item['label']           = html_entity_decode( get_the_title( (int) $row['target'] ), ENT_QUOTES, 'UTF-8' );
				$item['photo']           = (string) get_the_post_thumbnail_url( (int) $row['target'], 'thumbnail' );
				$item['rows']            = Products::lines( $row );
				$item['marks']           = Products::marks( $row );
				$item['size']            = count( $row['after'] );
				$groups[ $key ]['title'] = $item['label'];
				$groups[ $key ]['link']  = (string) get_permalink( (int) $row['target'] );
			} else {
				$site                    = '' === $row['target'] ? null : Sites::get( $row['target'] );
				$groups[ $key ]['title'] = $site ? $site['title'] : '';
				$item['rows']            = array( array( 'label' => '', 'before' => '', 'after' => $row['after'] ) );
			}

			$groups[ $key ]['items'][] = $item;
		}

		return array_values( $groups );
	}

	/**
	 * What of an article would change, paragraph by paragraph.
	 *
	 * @param array $row
	 * @return array[]
	 */
	private static function differ( $row ) {
		if ( isset( $row['said'] ) ) {
			return $row['said'];
		}

		$rows  = array();
		$names = array( 'title' => __( 'Title', 'mantrabrain-starter-sites' ), 'excerpt' => __( 'Summary', 'mantrabrain-starter-sites' ) );

		foreach ( $names as $name => $label ) {
			if ( isset( $row['after'][ $name ] ) && $row['after'][ $name ] !== $row['before'][ $name ] ) {
				$rows[] = array( 'label' => $label, 'before' => $row['before'][ $name ], 'after' => $row['after'][ $name ] );
			}
		}
		if ( ! isset( $row['after']['content'] ) ) {
			return $rows;
		}

		if ( ! class_exists( 'Text_Diff', false ) ) {
			require ABSPATH . WPINC . '/wp-diff.php';
		}

		$diff = new \Text_Diff( 'native', array( Articles::rows( $row['before']['content'] ), Articles::rows( $row['after']['content'] ) ) );

		foreach ( $diff->getDiff() as $edit ) {
			if ( ! $edit instanceof \Text_Diff_Op_copy ) {
				$rows[] = array( 'label' => __( 'Text', 'mantrabrain-starter-sites' ), 'before' => $edit->orig ? Articles::shown( $edit->orig ) : '', 'after' => $edit->final ? Articles::shown( $edit->final ) : '' );
			}
		}

		return $rows;
	}

	/**
	 * A website is deleted: notes for it are of no use.
	 *
	 * @param string $site_id
	 */
	public static function forget( $site_id ) {
		if ( ! wp_list_filter( self::all(), array( 'kind' => 'note', 'target' => $site_id ) ) ) {
			return;
		}

		Settings::alone(
			array( self::OPTION ),
			static function () use ( $site_id ) {
				Settings::put( self::OPTION, wp_list_filter( self::all(), array( 'kind' => 'note', 'target' => $site_id ), 'NOT' ) );
			}
		);
	}

	/**
	 * Photos in the media library without a description, and without one that waits for a yes.
	 *
	 * @param int $most
	 * @return array ids, all (how many there are).
	 */
	public static function bare_photos( $most ) {
		$wait  = array_map( 'intval', array_column( wp_list_filter( self::all(), array( 'kind' => 'alt' ) ), 'target' ) );
		$query = new \WP_Query(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => array( 'image/jpeg', 'image/png', 'image/webp', 'image/avif', 'image/gif' ),
				'posts_per_page' => $most,
				'post__not_in'   => $wait, // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams -- A hundred at most.
				'fields'         => 'ids',
				'orderby'        => 'date',
				'order'          => 'DESC',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery -- Only when an app asks for it.
					'relation' => 'OR',
					array( 'key' => '_wp_attachment_image_alt', 'compare' => 'NOT EXISTS' ),
					array( 'key' => '_wp_attachment_image_alt', 'value' => '' ),
				),
			)
		);

		return array( 'ids' => array_map( 'intval', $query->posts ), 'all' => (int) $query->found_posts );
	}

	/**
	 * A small copy of a photo for an app to look at.
	 *
	 * @param int|string $photo Number, or the name of a free photo.
	 * @return string[]|null Kind of picture, content.
	 */
	public static function picture( $photo ) {
		if ( is_numeric( $photo ) ) {
			$file = current_user_can( 'read_post', (int) $photo ) ? (string) get_attached_file( (int) $photo ) : '';
			$data = wp_get_attachment_metadata( (int) $photo );

			foreach ( array( 'medium', 'medium_large', 'thumbnail', 'large' ) as $size ) {
				if ( $file && ! empty( $data['sizes'][ $size ]['file'] ) && is_file( dirname( $file ) . '/' . basename( $data['sizes'][ $size ]['file'] ) ) ) {
					$file = dirname( $file ) . '/' . basename( $data['sizes'][ $size ]['file'] );
					break;
				}
			}
		} else {
			$file = isset( \Mantrio\Builder\Photos::all()[ $photo ] ) ? MANTRIO_DIR . 'assets/photos/' . $photo . '.webp' : '';
		}

		$type = $file && is_file( $file ) && filesize( $file ) < 250000 ? wp_get_image_mime( $file ) : '';

		return in_array( $type, array( 'image/jpeg', 'image/png', 'image/webp', 'image/gif' ), true )
			? array( $type, base64_encode( (string) file_get_contents( $file ) ) ) // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions, WordPress.WP.AlternativeFunctions -- The protocol sends pictures like this.
			: null;
	}

	/**
	 * @param mixed $text
	 * @return string
	 */
	public static function words( $text ) {
		return mb_substr( Text::line( $text ), 0, 300 );
	}
}
