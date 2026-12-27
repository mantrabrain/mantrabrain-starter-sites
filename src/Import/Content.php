<?php
/**
 * Knows which posts, images, menus and terms came from a starter site, and can remove them again.
 *
 * @package Mantrio
 */

namespace Mantrio\Import;

defined( 'ABSPATH' ) || exit;

/**
 * Content class.
 */
final class Content {
	/**
	 * Id of the import in the history, on everything it made.
	 */
	const META = '_mantrio_import';

	/**
	 * What a post looked like when the import ended. Another value now means that the owner changed it.
	 */
	const SEAL = '_mantrio_seal';

	/**
	 * Import that is running in this request.
	 *
	 * @var string
	 */
	private static $record = '';

	/**
	 * Mark everything that is made from here on.
	 *
	 * @param string $record Id in the history.
	 */
	public static function track( $record ) {
		self::$record = $record;

		add_action( 'wp_insert_post', array( __CLASS__, 'post_made' ), 10, 3 );
		add_action( 'add_attachment', array( __CLASS__, 'attachment_made' ) );
		add_action( 'created_term', array( __CLASS__, 'term_made' ) );
	}

	/**
	 * Import that is running in this request.
	 *
	 * @return string Empty when there is none.
	 */
	public static function record() {
		return self::$record;
	}

	/**
	 * Stop marking.
	 */
	public static function untrack() {
		remove_action( 'wp_insert_post', array( __CLASS__, 'post_made' ), 10 );
		remove_action( 'add_attachment', array( __CLASS__, 'attachment_made' ) );
		remove_action( 'created_term', array( __CLASS__, 'term_made' ) );
		self::$record = '';
	}

	public static function post_made( $post_id, $post, $update ) {
		// The extra CSS of the theme comes and goes with the copy of the settings.
		if ( ! $update && ! in_array( $post->post_type, array( 'revision', 'custom_css' ), true ) ) {
			update_post_meta( $post_id, self::META, self::$record );
		}
	}

	public static function attachment_made( $post_id ) {
		update_post_meta( $post_id, self::META, self::$record );
	}

	public static function term_made( $term_id ) {
		update_term_meta( $term_id, self::META, self::$record );
	}

	/**
	 * What the post looks like, and what visitors have written below it.
	 *
	 * @param object $post
	 * @return string
	 */
	private static function look( $post ) {
		$comments = get_comments( array( 'post_id' => $post->ID, 'count' => true, 'status' => 'all', 'type__not_in' => array( 'order_note' ) ) );

		return md5( $post->post_title . '|' . $post->post_content . '|' . $post->post_modified . ( $comments ? '|' . $comments : '' ) );
	}

	/**
	 * Remember how the imported posts look, at the end of an import.
	 *
	 * @param string $record
	 */
	public static function seal( $record ) {
		foreach ( self::ids( "p.post_type <> 'attachment'", 0, $record ) as $id ) {
			$post = get_post( $id );

			if ( $post && ! get_post_meta( $id, self::SEAL, true ) ) {
				update_post_meta( $id, self::SEAL, self::look( $post ) );
			}
		}
	}

	/**
	 * An import has failed and waited. What somebody has written on its pages since is theirs, and never goes with it.
	 *
	 * @param string $record
	 * @param int $since When it failed.
	 */
	public static function spare( $record, $since ) {
		foreach ( self::ids( "p.post_type NOT IN ('attachment', 'nav_menu_item')", 0, $record ) as $id ) {
			if ( self::is_later( $id, $since ) ) {
				update_post_meta( $id, self::SEAL, 'changed' );
			}
		}
	}

	/**
	 * @param int $id
	 * @param int $since
	 * @return bool
	 */
	public static function is_later( $id, $since ) {
		return strtotime( get_post_field( 'post_modified_gmt', $id, 'raw' ) . ' +0000' ) > $since;
	}

	/**
	 * Whether a post still looks as its import has left it.
	 *
	 * @param int $id
	 * @return bool
	 */
	public static function is_untouched( $id ) {
		$seal = get_post_meta( $id, self::SEAL, true );

		return $seal && self::look( get_post( $id ) ) === $seal;
	}

	/**
	 * The post is back as its import has left it, only later.
	 *
	 * @param int $id
	 */
	public static function seal_again( $id ) {
		update_post_meta( $id, self::SEAL, self::look( get_post( $id ) ) );
	}

	/**
	 * Imported posts.
	 *
	 * @param string $where A fixed condition, no user input.
	 * @param int $limit 0 for all.
	 * @param string $record Of one import only.
	 * @return int[]
	 */
	public static function ids( $where = '1=1', $limit = 0, $record = '' ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery -- $where is one of the fixed conditions in this class.
		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT p.ID FROM $wpdb->posts p JOIN $wpdb->postmeta m ON m.post_id = p.ID AND m.meta_key = %s AND (%s = '' OR m.meta_value = %s) WHERE $where ORDER BY p.ID" . ( $limit ? ' LIMIT ' . (int) $limit : '' ), self::META, $record, $record ) ) );
	}

	/**
	 * How much imported content is on this site.
	 *
	 * @return int
	 */
	public static function count() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT post_id) FROM $wpdb->postmeta WHERE meta_key = %s", self::META ) );
	}

	/**
	 * Remove imported content, as much as fits in the time.
	 *
	 * Posts and pages the owner has changed since stay, and so do images still in use.
	 *
	 * @param float $until microtime at which to stop.
	 * @param array $notes Counts: removed, kept.
	 * @param string $record Of one import only.
	 * @return bool Whether everything is done.
	 */
	public static function remove( $until, &$notes, $record = '' ) {
		$notes = array_merge( array( 'removed' => 0, 'kept' => 0 ), $notes );

		// Posts first: whether an image is still in use depends on what is left.
		foreach ( array( "p.post_type <> 'attachment'", "p.post_type = 'attachment'" ) as $where ) {
			for ( $ids = self::ids( $where, 20, $record ); $ids; $ids = self::ids( $where, 20, $record ) ) {
				foreach ( $ids as $id ) {
					$user = self::is_changed( $id ) ? 0 : self::image_user( $id, $record );
					$other = $user ? get_post_meta( $user, self::META, true ) : '';

					if ( $other ) {
						// Another launch shows this image, too. It goes when that one is taken back.
						update_post_meta( $id, self::META, $other );
						$notes['shared'] = isset( $notes['shared'] ) ? $notes['shared'] + 1 : 1;
					} elseif ( null !== $user ) {
						// From now on it is the owner's.
						delete_post_meta( $id, self::META );
						delete_post_meta( $id, self::SEAL );
						$notes['kept']++;
					} else {
						if ( ! wp_delete_post( $id, true ) ) {
							delete_post_meta( $id, self::META );
						}
						$notes['removed']++;
					}

					if ( microtime( true ) > $until ) {
						return false;
					}
				}
			}
		}

		self::remove_terms( $record );

		return true;
	}

	/**
	 * @param int $id
	 * @return bool
	 */
	public static function is_changed( $id ) {
		$seal = get_post_meta( $id, self::SEAL, true );
		$post = get_post( $id );

		return $seal && $post && 'nav_menu_item' !== $post->post_type && self::look( $post ) !== $seal;
	}

	/**
	 * Whether an undo leaves this image, because something shows it that stays.
	 *
	 * @param int $id
	 * @param string $record Import that would be taken back.
	 * @param string $later Content of its pages that belong to a later launch by now.
	 * @return bool
	 */
	public static function is_used( $id, $record, $later = '' ) {
		$file = preg_replace( '/\.[^.]+$/', '', (string) get_post_meta( $id, '_wp_attached_file', true ) );

		return $file && false !== strpos( $later, $file ) || null !== self::image_user( $id, $record );
	}

	/**
	 * Something that will stay and shows this image.
	 *
	 * @param int $id
	 * @param string $record Import that is taken back. What other imports have made stays, and with it their images.
	 * @return int|null Post; 0 when it is something else, such as the icon of the site.
	 */
	private static function image_user( $id, $record ) {
		global $wpdb;

		$file = 'attachment' === get_post_type( $id ) ? get_post_meta( $id, '_wp_attached_file', true ) : '';

		if ( ! $file ) {
			return null;
		}

		if ( Backup::shows( $id, $file, $record ) ) {
			return 0;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- A category or a brand of the owner.
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT m.term_id FROM $wpdb->termmeta m WHERE m.meta_key IN ('thumbnail_id', 'image_id', 'image') AND m.meta_value = %s AND NOT EXISTS (SELECT 1 FROM $wpdb->termmeta t WHERE t.term_id = m.term_id AND t.meta_key = %s) LIMIT 1", (string) $id, self::META ) ) ) {
			return 0;
		}

		// A size of 210 in a list is not the photo with the number 210.
		$others = array();
		$photos = array();
		foreach ( \Mantrio\Lists\Lists::all() as $list ) {
			foreach ( $list['fields'] as $key => $field ) {
				if ( in_array( $field['type'], array( 'photo', 'gallery' ), true ) ) {
					$photos[] = 'mantrio_' . $key;
				} else {
					$others[] = 'mantrio_' . $key;
				}
			}
		}
		$others = implode( ',', array_diff( $others, $photos ) );

		$plain = preg_replace( '/\.[^.]+$/', '', $file );
		$like = '%' . $wpdb->esc_like( $plain ) . '%';
		// Page builders keep their pages beside the post, some of them as JSON.
		$json = '%' . $wpdb->esc_like( str_replace( '/', '\\/', $plain ) ) . '%';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$found = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT p.ID FROM $wpdb->posts p LEFT JOIN $wpdb->postmeta m ON m.post_id = p.ID AND m.meta_key = '_thumbnail_id' AND m.meta_value = %s
			WHERE p.post_type NOT IN ('attachment', 'revision') AND p.post_status NOT IN ('trash', 'auto-draft') AND (p.post_content LIKE %s OR m.meta_id IS NOT NULL
				OR EXISTS (SELECT 1 FROM $wpdb->postmeta g WHERE g.post_id = p.ID AND ((g.meta_key = '_product_image_gallery' AND FIND_IN_SET(%s, g.meta_value)) OR g.meta_value LIKE %s OR g.meta_value LIKE %s OR (g.meta_key LIKE %s AND NOT FIND_IN_SET(g.meta_key, %s) AND (g.meta_value = %s OR g.meta_value LIKE %s)))))
			AND NOT EXISTS (SELECT 1 FROM $wpdb->postmeta t WHERE t.post_id = p.ID AND t.meta_key = %s AND (%s = '' OR t.meta_value = %s)) ORDER BY EXISTS (SELECT 1 FROM $wpdb->postmeta x WHERE x.post_id = p.ID AND x.meta_key = %s) LIMIT 1",
				(string) $id,
				$like,
				(string) $id,
				$like,
				$json,
				$wpdb->esc_like( 'mantrio_' ) . '%',
				$others,
				(string) $id,
				'%i:' . (int) $id . ';%',
				self::META,
				$record,
				$record,
				self::META
			)
		);
		// phpcs:enable

		return $found ? (int) $found : null;
	}

	/**
	 * Remove the imported categories, tags and menus that nothing uses any more.
	 *
	 * @param string $record
	 */
	private static function remove_terms( $record ) {
		global $wpdb;

		// Children first, so that a parent is free when its turn comes.
		$terms = $wpdb->get_results( $wpdb->prepare( "SELECT t.term_id, t.taxonomy FROM $wpdb->term_taxonomy t JOIN $wpdb->termmeta m ON m.term_id = t.term_id AND m.meta_key = %s AND (%s = '' OR m.meta_value = %s) ORDER BY t.parent DESC, t.term_id DESC", self::META, $record, $record ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		foreach ( $terms as $term ) {
			$id = (int) $term->term_id;

			if ( ! taxonomy_exists( $term->taxonomy ) ) {
				continue;
			}

			$objects = get_objects_in_term( $id, $term->taxonomy );
			$children = is_taxonomy_hierarchical( $term->taxonomy ) ? get_term_children( $id, $term->taxonomy ) : array();

			if ( ( $objects && ! is_wp_error( $objects ) ) || ( $children && ! is_wp_error( $children ) ) || (int) get_option( 'default_' . $term->taxonomy ) === $id ) {
				delete_term_meta( $id, self::META );
				continue;
			}

			if ( 'nav_menu' === $term->taxonomy ) {
				wp_delete_nav_menu( $id );
			} else {
				wp_delete_term( $id, $term->taxonomy );
			}
		}
	}
}
