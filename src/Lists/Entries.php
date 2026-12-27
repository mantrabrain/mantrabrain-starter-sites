<?php
/**
 * The entries of a list: reading, writing, samples, and files with many of them.
 *
 * @package Blocklify
 */

namespace Blocklify\Lists;

use Blocklify\Core\Text;
use Blocklify\Builder\Photos;
use Blocklify\Import\Importer;

defined( 'ABSPATH' ) || exit;

/**
 * Entries class.
 */
final class Entries {

	/** Recommended by the owner. */
	const STAR = '_blocklify_ai_star';

	/** Number of the sample, as long as nobody has changed it. */
	const SAMPLE = '_blocklify_ai_sample';

	/** Import from a file, so that it can be taken back. */
	const BATCH = '_blocklify_ai_batch';

	const EXPORT = 'blocklify_ai_list_export';

	/**
	 * Whether the plugin itself is writing.
	 *
	 * @var bool
	 */
	private static $is_busy = false;

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'admin_post_' . self::EXPORT, array( __CLASS__, 'export' ) );
		add_action( 'post_updated', array( __CLASS__, 'own' ), 10, 3 );
		foreach ( array( 'added', 'updated', 'deleted' ) as $what ) {
			add_action( $what . '_post_meta', array( __CLASS__, 'own_fact' ), 10, 3 );
		}
		add_action( 'set_object_terms', array( __CLASS__, 'own_group' ), 10, 6 );
	}

	/**
	 * Whoever changes a sample makes it an entry of their own.
	 *
	 * @param int           $id
	 * @param \WP_Post|null $now
	 * @param \WP_Post|null $before
	 */
	public static function own( $id, $now = null, $before = null ) {
		// To hide it, to remove it and to bring it back does not make it anybody's own.
		$is_same = $now && $before && $now->post_title === $before->post_title && $now->post_content === $before->post_content && $now->post_excerpt === $before->post_excerpt;

		if ( ! self::$is_busy && ! $is_same && Lists::of_type( (string) get_post_type( $id ) ) ) {
			delete_post_meta( $id, self::SAMPLE );
		}
	}

	/**
	 * A price or a photo changed in the block editor counts as well.
	 *
	 * @param int|int[] $rows
	 * @param int       $id
	 * @param string    $name
	 */
	public static function own_fact( $rows, $id, $name ) {
		if ( '_thumbnail_id' === $name || self::STAR === $name || 0 === strpos( $name, 'bk_' ) ) {
			self::own( (int) $id );
		}
	}

	/**
	 * @param int    $id
	 * @param array  $terms
	 * @param int[]  $now
	 * @param string $taxonomy
	 * @param bool   $append
	 * @param int[]  $before
	 */
	public static function own_group( $id, $terms, $now, $taxonomy, $append, $before ) {
		sort( $now );
		sort( $before );

		if ( array_map( 'intval', $now ) !== array_map( 'intval', $before ) ) {
			self::own( (int) $id );
		}
	}

	/*
	 * Reading.
	 */

	/**
	 * Entries for the page, in the order of the ids.
	 *
	 * @param int[] $ids
	 * @param array $list
	 * @return array[]
	 */
	public static function items( $ids, $list ) {
		if ( ! $ids ) {
			return array();
		}

		_prime_post_caches( $ids, true, true );

		$photos = array_filter(
			array_map(
				static function ( $id ) {
					return (int) get_post_meta( $id, '_thumbnail_id', true );
				},
				$ids
			)
		);

		if ( $photos ) {
			_prime_post_caches( $photos, false, true );
		}

		return array_values(
			array_filter(
				array_map(
					static function ( $id ) use ( $list ) {
						return self::item( $id, $list );
					},
					$ids
				)
			)
		);
	}

	/**
	 * One entry.
	 *
	 * @param int   $id
	 * @param array $list
	 * @return array|null
	 */
	public static function item( $id, $list ) {
		$post = get_post( $id );

		if ( ! $post || Lists::type( $list['id'] ) !== $post->post_type ) {
			return null;
		}

		$terms = get_the_terms( $post, Lists::taxonomy( $list['id'] ) );
		$photo = (int) get_post_meta( $id, '_thumbnail_id', true );

		return array(
			'id'     => $id,
			'title'  => '' !== $post->post_title ? $post->post_title : __( '(no name)', 'mantrabrain-starter-sites' ),
			'url'    => (string) get_permalink( $post ),
			'photo'  => $photo,
			'src'    => '',
			'groups' => is_array( $terms ) ? $terms : array(),
			'group'  => is_array( $terms ) && $terms ? html_entity_decode( $terms[0]->name, ENT_QUOTES, 'UTF-8' ) : '',
			'values' => Values::read( $id, $list['fields'] ),
			'star'   => (bool) get_post_meta( $id, self::STAR, true ),
			'sample' => (bool) get_post_meta( $id, self::SAMPLE, true ),
		);
	}

	/**
	 * The samples of a list that is not made yet.
	 *
	 * @param array $list
	 * @return array[]
	 */
	public static function virtual_items( $list ) {
		$items = array();

		foreach ( Kinds::samples( $list['kind'] ) as $sample ) {
			$photo = $sample['photo'] ? Photos::get( $sample['photo'] ) : null;
			$empty = array_map(
				static function ( $field ) {
					return in_array( $field['type'], array( 'choices', 'gallery' ), true ) ? array() : '';
				},
				$list['fields']
			);

			unset( $sample['values']['photos'] );

			$items[] = array(
				'id'     => 0,
				'title'  => $sample['title'],
				'url'    => '#',
				'photo'  => 0,
				'src'    => $photo ? $photo['url'] : '',
				'groups' => array(),
				'group'  => $sample['group'],
				'values' => array_merge( $empty, $sample['values'] ),
				'star'   => false,
				'sample' => true,
			);
		}

		return $items;
	}

	/**
	 * A short row for the studio.
	 *
	 * @param int   $id
	 * @param array $list
	 * @return array
	 */
	public static function row( $id, $list ) {
		$item  = self::item( $id, $list );
		$facts = array();

		foreach ( $list['fields'] as $key => $field ) {
			$text = $field['card'] ? Values::plain( $item['values'][ $key ], $field, $list ) : '';

			if ( '' !== $text && 'yes' !== $field['type'] ) {
				$facts[] = $text;
			}
		}

		return array(
			'id'     => $id,
			'title'  => $item['title'],
			'image'  => $item['photo'] ? (string) wp_get_attachment_image_url( $item['photo'], 'thumbnail' ) : '',
			'facts'  => implode( ' · ', array_slice( $facts, 0, 3 ) ),
			'sample' => $item['sample'],
			'star'   => $item['star'],
			'status' => get_post_status( $id ),
		);
	}

	/**
	 * Entries for the studio, also drafts.
	 *
	 * @param array  $list
	 * @param string $find
	 * @param int    $page
	 * @param int    $count
	 * @return array rows, total.
	 */
	public static function rows( $list, $find = '', $page = 1, $count = 20 ) {
		global $wpdb;

		$in    = '' === $find ? array() : $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT m.post_id FROM $wpdb->postmeta m JOIN $wpdb->posts p ON p.ID = m.post_id WHERE p.post_type = %s AND m.meta_key LIKE %s AND m.meta_value LIKE %s LIMIT 200", Lists::type( $list['id'] ), $wpdb->esc_like( Values::PREFIX ) . '%', '%' . $wpdb->esc_like( $find ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Only while somebody searches in the studio.
		$or    = static function ( $sql ) use ( $in, $wpdb ) {
			// What is found in a field counts as well as what is found in the text.
			return $in && '' !== trim( $sql ) ? " AND ( $wpdb->posts.ID IN (" . implode( ',', array_map( 'intval', $in ) ) . ') OR ( 1=1 ' . $sql . ' ) )' : $sql;
		};
		add_filter( 'posts_search', $or, 99 );

		$query = new \WP_Query(
			array(
				'post_type'      => Lists::type( $list['id'] ),
				'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
				's'              => $find,
				'posts_per_page' => $count,
				'paged'          => max( 1, $page ),
				'orderby'        => array( 'date' => 'DESC', 'ID' => 'DESC' ),
			)
		);
		remove_filter( 'posts_search', $or, 99 );
		$rows  = array();

		foreach ( $query->posts as $post ) {
			$rows[] = self::row( $post->ID, $list );
		}

		return array( 'rows' => $rows, 'total' => (int) $query->found_posts );
	}

	/**
	 * Everything the form of the studio needs.
	 *
	 * @param int   $id
	 * @param array $list
	 * @return array|null
	 */
	public static function form( $id, $list ) {
		$item = self::item( $id, $list );
		$post = get_post( $id );

		if ( ! $item ) {
			return null;
		}

		$text  = self::to_plain( $post->post_content );
		$group = $item['groups'] ? $item['groups'][0]->term_id : 0;
		$ids   = $item['photo'] ? array( $item['photo'] ) : array();

		foreach ( $list['fields'] as $key => $field ) {
			if ( in_array( $field['type'], array( 'photo', 'gallery' ), true ) ) {
				$ids = array_merge( $ids, (array) $item['values'][ $key ] );
			}
		}

		$images = array();
		foreach ( array_filter( array_unique( array_map( 'intval', $ids ) ) ) as $image ) {
			$images[ $image ] = (string) wp_get_attachment_image_url( $image, 'medium' );
		}

		return array(
			'id'      => $id,
			'title'   => $post->post_title,
			'photo'   => $item['photo'] ? $item['photo'] : '',
			'group'   => $group,
			'text'    => null === $text ? '' : $text,
			'is_rich' => null === $text,
			'values'  => (object) $item['values'],
			'star'    => $item['star'],
			'sample'  => $item['sample'],
			'visible' => 'publish' === $post->post_status,
			'images'  => (object) $images,
			'edit'    => (string) get_edit_post_link( $id, 'raw' ),
			'url'     => $list['live'] && 'publish' === $post->post_status ? $item['url'] : '',
		);
	}

	/**
	 * The description as plain text, when it is no more than paragraphs.
	 *
	 * @param string $content
	 * @return string|null Null when the block editor made more of it.
	 */
	private static function to_plain( $content ) {
		$text = array();

		foreach ( parse_blocks( $content ) as $block ) {
			if ( null === $block['blockName'] && '' === trim( $block['innerHTML'] ) ) {
				continue;
			}
			if ( 'core/paragraph' !== $block['blockName'] || ! empty( $block['attrs'] ) || ! preg_match( '~^\s*<p>(.*)</p>\s*$~s', $block['innerHTML'], $m ) || preg_match( '/<(?!br\s*\/?>)/', $m[1] ) ) {
				return null;
			}
			$text[] = html_entity_decode( preg_replace( '/<br\s*\/?>/', "\n", $m[1] ), ENT_QUOTES, 'UTF-8' );
		}

		return implode( "\n\n", $text );
	}

	/**
	 * What a file says about a text of the block editor.
	 *
	 * @param string $content
	 * @return string
	 */
	private static function words( $content ) {
		return trim( wp_strip_all_tags( $content ) );
	}

	/**
	 * @param string $text
	 * @return string
	 */
	private static function to_blocks( $text ) {
		$html = '';

		foreach ( preg_split( '/\n\s*\n/', str_replace( "\r", '', trim( $text ) ) ) as $part ) {
			if ( '' !== trim( $part ) ) {
				$html .= "<!-- wp:paragraph -->\n<p>" . str_replace( "\n", '<br>', esc_html( trim( $part ) ) ) . "</p>\n<!-- /wp:paragraph -->\n\n";
			}
		}

		return trim( $html );
	}

	/**
	 * @param string $id List.
	 * @return int
	 */
	public static function count_samples( $id ) {
		return self::count( $id, true );
	}

	/**
	 * Entries the owner wrote.
	 *
	 * @param string $id List.
	 * @return int
	 */
	public static function count_own( $id ) {
		return self::count( $id, false );
	}

	/**
	 * @param string $id
	 * @param bool   $samples
	 * @return int
	 */
	private static function count( $id, $samples ) {
		global $wpdb;

		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $wpdb->posts p LEFT JOIN $wpdb->postmeta m ON m.post_id = p.ID AND m.meta_key = %s WHERE p.post_type = %s AND p.post_status <> 'auto-draft' AND m.meta_id IS " . ( $samples ? 'NOT NULL' : 'NULL' ), self::SAMPLE, Lists::type( $id ) ) ); // phpcs:ignore WordPress.DB
	}

	/*
	 * Writing.
	 */

	/**
	 * Write an entry.
	 *
	 * @param array $list
	 * @param array $input id, title, photo, group, text, values, star, visible. What is missing stays as it is.
	 * @return int|\WP_Error
	 */
	public static function save( $list, $input ) {
		$type = Lists::type( $list['id'] );
		$id   = isset( $input['id'] ) ? absint( $input['id'] ) : 0;
		$post = $id ? get_post( $id ) : null;

		if ( $id && ( ! $post || $type !== $post->post_type ) ) {
			return new \WP_Error( 'no_entry', __( 'This entry is not here any more.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
		}
		if ( $id ? ! current_user_can( 'edit_post', $id ) : ! Lists::can_edit() ) {
			return new \WP_Error( 'no_access', __( 'You are not allowed to change this entry.', 'mantrabrain-starter-sites' ), array( 'status' => 403 ) );
		}

		$facts = static function () use ( $id, $list ) {
			$post  = get_post( $id );
			$terms = get_the_terms( $id, Lists::taxonomy( $list['id'] ) );

			return array( $post->post_title, $post->post_content, get_post_thumbnail_id( $id ), is_array( $terms ) ? wp_list_pluck( $terms, 'term_id' ) : array(), Values::read( $id, $list['fields'] ) );
		};
		$is_sample = $id && get_post_meta( $id, self::SAMPLE, true );
		$before    = $is_sample ? $facts() : null;

		$data = array( 'post_type' => $type );

		if ( isset( $input['title'] ) ) {
			$data['post_title'] = mb_substr( Text::line( $input['title'] ), 0, 200 );
		}
		if ( ( ! $id || isset( $input['title'] ) ) && ( ! isset( $data['post_title'] ) || '' === $data['post_title'] ) ) {
			return new \WP_Error( 'no_name', __( 'Give it a name.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		}
		if ( isset( $input['text'] ) && is_string( $input['text'] ) ) {
			$data['post_content'] = self::to_blocks( mb_substr( Text::lines( $input['text'] ), 0, 20000 ) );
		}
		if ( isset( $input['visible'] ) || ! $id ) {
			$is_visible = ! isset( $input['visible'] ) || $input['visible'];

			// What is scheduled, private or waiting for a look is hidden already and stays what it is.
			if ( $is_visible || ! $post || 'publish' === $post->post_status ) {
				$data['post_status'] = ! $is_visible ? 'draft' : ( current_user_can( 'publish_pages' ) ? 'publish' : 'pending' );
			}
		}

		if ( $id ) {
			$done = wp_update_post( wp_slash( array( 'ID' => $id ) + $data ), true );
		} else {
			$done = wp_insert_post( wp_slash( $data ), true );
		}

		if ( is_wp_error( $done ) ) {
			return $done;
		}

		$id = (int) $done;

		if ( isset( $input['values'] ) && is_array( $input['values'] ) ) {
			Values::write( $id, $input['values'], $list['fields'] );
		}
		if ( isset( $input['star'] ) ) {
			$input['star'] ? update_post_meta( $id, self::STAR, '1' ) : delete_post_meta( $id, self::STAR );
		}
		if ( array_key_exists( 'photo', $input ) ) {
			$photo = self::photo( $input['photo'] );
			$photo ? set_post_thumbnail( $id, $photo ) : delete_post_thumbnail( $id );
		}
		if ( array_key_exists( 'group', $input ) ) {
			self::set_group( $id, $input['group'], $list );
		}
		if ( ! self::$is_busy && $is_sample && $facts() !== $before ) {
			delete_post_meta( $id, self::SAMPLE );
		}

		return $id;
	}

	/**
	 * A photo of the media library, or a copy there of one that comes with the plugin.
	 *
	 * @param mixed $photo
	 * @return int
	 */
	private static function photo( $photo ) {
		if ( is_numeric( $photo ) ) {
			return wp_attachment_is_image( (int) $photo ) ? (int) $photo : 0;
		}
		if ( is_string( $photo ) && isset( Photos::all()[ $photo ] ) ) {
			$id = Photos::attach( $photo );

			return is_wp_error( $id ) ? 0 : (int) $id;
		}

		return 0;
	}

	/**
	 * @param int        $id
	 * @param int|string $group Id, or the name of a category that may be new.
	 * @param array      $list
	 */
	private static function set_group( $id, $group, $list ) {
		$taxonomy = Lists::taxonomy( $list['id'] );
		$term     = 0;

		if ( is_int( $group ) ) {
			$term = term_exists( $group, $taxonomy ) ? $group : 0;
		} elseif ( is_string( $group ) && '' !== trim( $group ) ) {
			$name  = mb_substr( Text::line( $group ), 0, 100 );
			$found = term_exists( $name, $taxonomy );

			if ( ! $found && current_user_can( 'edit_others_pages' ) ) {
				$found = wp_insert_term( wp_slash( $name ), $taxonomy );
			}

			$term = is_array( $found ) ? (int) $found['term_id'] : 0;
		}

		// The form and the file show the first category. When it is the same as before, the others stay, too.
		$now = get_the_terms( $id, $taxonomy );

		if ( ! $term || ! is_array( $now ) || $now[0]->term_id !== $term ) {
			wp_set_object_terms( $id, $term ? array( $term ) : array(), $taxonomy );
		}
	}

	/*
	 * Samples.
	 */

	/**
	 * Add the next samples of a list.
	 *
	 * @param array $list
	 * @param int   $count How many at most.
	 * @return int How many are still missing.
	 */
	public static function add_samples( $list, $count = 1 ) {
		global $wpdb;

		$samples = Kinds::samples( $list['kind'] );
		$there   = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT m.meta_value FROM $wpdb->postmeta m JOIN $wpdb->posts p ON p.ID = m.post_id WHERE m.meta_key = %s AND p.post_type = %s", self::SAMPLE, Lists::type( $list['id'] ) ) ) ); // phpcs:ignore WordPress.DB
		$left    = array_diff(
			array_keys( $samples ),
			array_map(
				static function ( $n ) {
					return $n - 1;
				},
				$there
			)
		);
		$time    = time();

		self::$is_busy = true;

		foreach ( array_slice( array_values( $left ), 0, $count ) as $n ) {
			$sample = $samples[ $n ];

			foreach ( $list['fields'] as $key => $field ) {
				if ( 'gallery' === $field['type'] && ! empty( $sample['values'][ $key ] ) ) {
					$sample['values'][ $key ] = array_filter( array_map( array( __CLASS__, 'photo' ), $sample['values'][ $key ] ) );
				}
			}

			// The first sample is the newest.
			$id = wp_insert_post(
				wp_slash(
					array(
						'post_type'    => Lists::type( $list['id'] ),
						'post_status'  => 'publish',
						'post_title'   => $sample['title'],
						'post_content' => self::to_blocks( $sample['text'] ),
						'post_date'    => wp_date( 'Y-m-d H:i:s', $time - 60 - $n * MINUTE_IN_SECONDS ),
						'meta_input'   => array( self::SAMPLE => $n + 1 ),
					)
				)
			);

			if ( $id && ! is_wp_error( $id ) ) {
				Values::write( $id, $sample['values'], $list['fields'] );

				if ( $sample['photo'] ) {
					$photo = self::photo( $sample['photo'] );
					$photo && set_post_thumbnail( $id, $photo );
				}
				if ( $sample['group'] ) {
					self::set_group( $id, $sample['group'], $list );
				}
			}
		}

		self::$is_busy = false;

		return max( 0, count( $left ) - $count );
	}

	/**
	 * Remove all samples nobody has changed.
	 *
	 * @param string $id List.
	 * @return int
	 */
	public static function remove_samples( $id ) {
		$ids = get_posts( array( 'post_type' => Lists::type( $id ), 'post_status' => 'any', 'numberposts' => 100, 'fields' => 'ids', 'meta_key' => self::SAMPLE ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- A rare request.

		foreach ( $ids as $post ) {
			wp_delete_post( $post, true );
		}

		return count( $ids );
	}

	/*
	 * Files.
	 */

	/**
	 * Take in some rows of a file. The screen has read the file and sends a few rows at a time.
	 *
	 * @param array   $list
	 * @param array[] $rows   title, text, group, photo (address), id, and values by field.
	 * @param string  $batch  Name of the import.
	 * @param bool    $photos Fetch photos.
	 * @return array added, changed, notes.
	 */
	public static function import( $list, $rows, $batch, $photos ) {
		$result = array( 'added' => 0, 'changed' => 0, 'notes' => array() );
		$type   = Lists::type( $list['id'] );
		$until  = microtime( true ) + 25;

		wp_defer_term_counting( true );

		foreach ( array_slice( $rows, 0, 50 ) as $row ) {
			$row   = is_array( $row ) ? $row : array();
			$line  = isset( $row['line'] ) ? absint( $row['line'] ) : 0;
			$input = array( 'values' => array() );
			$old   = isset( $row['id'] ) ? absint( $row['id'] ) : 0;

			foreach ( array( 'title', 'text' ) as $name ) {
				if ( isset( $row[ $name ] ) && is_string( $row[ $name ] ) ) {
					$input[ $name ] = self::from_cell( $row[ $name ] );
				}
			}

			if ( $old && get_post_type( $old ) === $type && current_user_can( 'edit_post', $old ) ) {
				$input['id'] = $old;
				$now         = get_post_field( 'post_content', $old, 'raw' );

				// The file has only the words of what was made in the block editor. When nobody changed them there, the rest stays.
				if ( isset( $input['text'] ) && null === self::to_plain( $now ) && preg_split( '/\s+/', trim( $input['text'] ) ) === preg_split( '/\s+/', self::words( $now ) ) ) {
					unset( $input['text'] );
				}
			}
			if ( empty( $input['id'] ) && ( ! isset( $input['title'] ) || '' === trim( $input['title'] ) ) ) {
				/* translators: %d: number of a line in a file */
				$result['notes'][] = sprintf( __( 'Line %d has no name and was left out.', 'mantrabrain-starter-sites' ), $line );
				continue;
			}

			foreach ( isset( $row['values'] ) && is_array( $row['values'] ) ? $row['values'] : array() as $key => $value ) {
				if ( ! isset( $list['fields'][ $key ] ) || ! is_string( $value ) || in_array( $list['fields'][ $key ]['type'], array( 'photo', 'gallery' ), true ) ) {
					continue;
				}

				$value                   = self::from_cell( $value );
				$input['values'][ $key ] = $value;
				$clean                   = Values::clean( $value, $list['fields'][ $key ] );

				if ( '' !== trim( $value ) && ( '' === $clean || array() === $clean ) && 'yes' !== $list['fields'][ $key ]['type'] ) {
					/* translators: 1: number of a line in a file, 2: name of a field, 3: what stands there */
					$result['notes'][] = sprintf( __( 'Line %1$d: "%3$s" does not fit the field "%2$s" and was left out.', 'mantrabrain-starter-sites' ), $line, $list['fields'][ $key ]['label'], mb_substr( $value, 0, 40 ) );
				} elseif ( 'date' === $list['fields'][ $key ]['type'] && Values::is_unclear( $value ) && empty( $result['date'] ) ) {
					/* translators: 1: a date in a file, 2: the same date in words */
					$result['date'] = sprintf( __( 'Dates such as %1$s were read as %2$s. If that is wrong, take the import back and write them as 2027-12-31 in the file.', 'mantrabrain-starter-sites' ), $value, wp_date( 'j F Y', strtotime( $clean . ' 12:00:00 UTC' ), new \DateTimeZone( 'UTC' ) ) );
				}
			}

			if ( isset( $row['group'] ) && is_string( $row['group'] ) ) {
				$input['group'] = self::from_cell( $row['group'] );
			}

			if ( $photos && ! empty( $row['photo'] ) && is_string( $row['photo'] ) ) {
				$photo = microtime( true ) < $until ? self::fetch( trim( $row['photo'] ) ) : new \WP_Error( 'late', __( 'the server had no time left', 'mantrabrain-starter-sites' ) );

				if ( is_wp_error( $photo ) ) {
					/* translators: 1: number of a line in a file, 2: reason */
					$result['notes'][] = sprintf( __( 'Line %1$d: the photo could not be fetched (%2$s).', 'mantrabrain-starter-sites' ), $line, $photo->get_error_message() );
				} else {
					$input['photo'] = $photo;
				}
			}

			$id = self::save( $list, $input );

			if ( is_wp_error( $id ) ) {
				/* translators: 1: number of a line in a file, 2: reason */
				$result['notes'][] = sprintf( __( 'Line %1$d: %2$s', 'mantrabrain-starter-sites' ), $line, $id->get_error_message() );
			} elseif ( empty( $input['id'] ) ) {
				update_post_meta( $id, self::BATCH, $batch );
				$result['added']++;
			} else {
				$result['changed']++;
			}
		}

		wp_defer_term_counting( false );

		return $result;
	}

	/**
	 * Take an import back: what it added goes away again.
	 *
	 * @param array  $list
	 * @param string $batch
	 * @return int|\WP_Error How many are left.
	 */
	public static function undo_import( $list, $batch ) {
		$query = array( 'post_type' => Lists::type( $list['id'] ), 'post_status' => 'any', 'fields' => 'ids', 'meta_key' => self::BATCH, 'meta_value' => $batch ); // phpcs:ignore WordPress.DB.SlowDBQuery -- A rare request.

		$gone = 0;

		foreach ( get_posts( $query + array( 'numberposts' => 50 ) ) as $id ) {
			if ( current_user_can( 'delete_post', $id ) ) {
				$gone += wp_delete_post( $id, true ) ? 1 : 0;
			}
		}

		$left = count( get_posts( $query + array( 'numberposts' => 1 ) ) );

		// The screen asks again until nothing is left.
		return $left && ! $gone ? new \WP_Error( 'no_access', __( 'You are not allowed to remove these entries.', 'mantrabrain-starter-sites' ), array( 'status' => 403 ) ) : $left;
	}

	/**
	 * Fetch a photo into the media library, once for each address.
	 *
	 * @param string $url
	 * @return int|\WP_Error
	 */
	private static function fetch( $url ) {
		if ( ! current_user_can( 'upload_files' ) ) {
			return new \WP_Error( 'no_access', __( 'your account may not upload files', 'mantrabrain-starter-sites' ) );
		}

		// A photo of the own media library, as an exported file has it, is there already.
		$own = attachment_url_to_postid( set_url_scheme( $url, wp_parse_url( home_url(), PHP_URL_SCHEME ) ) );

		if ( $own && wp_attachment_is_image( $own ) ) {
			return $own;
		}
		// Only public addresses: nothing inside the network of the server.
		if ( ! wp_http_validate_url( $url ) ) {
			return new \WP_Error( 'no_address', __( 'this is no public web address', 'mantrabrain-starter-sites' ) );
		}

		$known = Importer::find_image( $url );

		if ( $known ) {
			return (int) $known;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$temp  = wp_tempnam( 'blocklify-photo' );
		$reply = \Blocklify\Core\Net::get( $url, array( 'timeout' => 10, 'stream' => true, 'filename' => $temp, 'limit_response_size' => 12 * MB_IN_BYTES ) );

		if ( is_wp_error( $reply ) || 200 !== (int) wp_remote_retrieve_response_code( $reply ) ) {
			wp_delete_file( $temp );

			return is_wp_error( $reply ) ? $reply : new \WP_Error( 'no_photo', __( 'there is no photo at this address', 'mantrabrain-starter-sites' ) );
		}

		// What it is decides the file itself, not its name.
		$types = array( 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'image/avif' => 'avif' );
		$mime  = (string) wp_get_image_mime( $temp );

		if ( ! isset( $types[ $mime ] ) ) {
			wp_delete_file( $temp );

			return new \WP_Error( 'no_photo', __( 'this file is no photo', 'mantrabrain-starter-sites' ) );
		}

		$name = sanitize_file_name( pathinfo( (string) wp_parse_url( $url, PHP_URL_PATH ), PATHINFO_FILENAME ) );
		$id   = media_handle_sideload( array( 'name' => ( $name ? $name : 'photo' ) . '.' . $types[ $mime ], 'tmp_name' => $temp ), 0 );

		if ( is_file( $temp ) ) {
			wp_delete_file( $temp );
		}
		if ( ! is_wp_error( $id ) ) {
			update_post_meta( $id, '_blocklify_ai_url', Importer::url_key( $url ) );
		}

		return $id;
	}

	/**
	 * A cell that begins like a formula would be run by a spreadsheet, so the file has a sign before it.
	 *
	 * @param string $text
	 * @return string
	 */
	private static function to_cell( $text ) {
		$text = (string) $text;

		return preg_match( '/^[=+\-@\t\r\n]/', $text ) && ! is_numeric( $text ) ? "'" . $text : $text;
	}

	/**
	 * @param string $text
	 * @return string
	 */
	private static function from_cell( $text ) {
		return preg_match( "/^'[=+\-@\t\r\n]/", $text ) ? substr( $text, 1 ) : $text;
	}

	/**
	 * @param string $id List.
	 * @return string
	 */
	public static function export_url( $id ) {
		return add_query_arg( array( 'action' => self::EXPORT, 'list' => $id, '_wpnonce' => wp_create_nonce( self::EXPORT . $id ) ), admin_url( 'admin-post.php' ) );
	}

	/**
	 * All entries as a file for a spreadsheet. It can be changed there and taken in again.
	 */
	public static function export() {
		$id   = isset( $_GET['list'] ) ? sanitize_key( $_GET['list'] ) : '';
		$list = Lists::get( $id );

		if ( ! $list || ! Lists::can_edit() || ! check_admin_referer( self::EXPORT . $id ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'mantrabrain-starter-sites' ), '', array( 'response' => 403 ) );
		}

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $list['slug'] . '-' . wp_date( 'Y-m-d' ) . '.csv"' );

		$out  = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$head = array( 'ID', __( 'Name', 'mantrabrain-starter-sites' ), $list['group'], __( 'Description', 'mantrabrain-starter-sites' ), __( 'Photo', 'mantrabrain-starter-sites' ) );
		$last = 0;

		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- So that Excel reads accents.
		fputcsv( $out, array_map( array( __CLASS__, 'to_cell' ), array_merge( $head, array_values( wp_list_pluck( $list['fields'], 'label' ) ) ) ), ',', '"', '' );

		global $wpdb;

		while ( $ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM $wpdb->posts WHERE post_type = %s AND post_status IN ('publish','draft','pending','future','private') AND ID > %d ORDER BY ID LIMIT 200", Lists::type( $id ), $last ) ) ) { // phpcs:ignore WordPress.DB, Generic.CodeAnalysis.AssignmentInCondition, Squiz.PHP.DisallowMultipleAssignments
			$ids = array_map( 'intval', $ids );

			foreach ( self::items( $ids, $list ) as $item ) {
				$text = self::to_plain( get_post_field( 'post_content', $item['id'], 'raw' ) );
				$row  = array(
					$item['id'],
					$item['title'],
					$item['group'],
					null === $text ? self::words( get_post_field( 'post_content', $item['id'], 'raw' ) ) : $text,
					$item['photo'] ? wp_get_attachment_url( $item['photo'] ) : '',
				);

				foreach ( $list['fields'] as $key => $field ) {
					$value = $item['values'][ $key ];

					if ( in_array( $field['type'], array( 'photo', 'gallery' ), true ) ) {
						$value = implode( ' ', array_filter( array_map( 'wp_get_attachment_url', array_map( 'intval', array_filter( (array) $value ) ) ) ) );
					} elseif ( 'yes' === $field['type'] ) {
						$value = $value ? __( 'Yes', 'mantrabrain-starter-sites' ) : '';
					}

					$row[] = is_array( $value ) ? implode( ' | ', $value ) : $value;
				}

				fputcsv( $out, array_map( array( __CLASS__, 'to_cell' ), $row ), ',', '"', '' );
			}

			$last = end( $ids );

			// Thousands of entries do not all fit in the memory.
			if ( function_exists( 'wp_cache_flush_runtime' ) ) {
				wp_cache_flush_runtime();
			}
			flush();
		}

		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}
}
