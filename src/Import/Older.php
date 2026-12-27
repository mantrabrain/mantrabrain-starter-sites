<?php
/**
 * Some starter sites were made with earlier versions of Sikshya and Yatra, which kept courses and trips in another way.
 * This brings their courses and trips into the form the versions of today use.
 *
 * @package Blocklify
 */

namespace Blocklify\Import;

use Blocklify\Partners\Courses;
use Blocklify\Partners\Partners;
use Blocklify\Partners\Trips;

defined( 'ABSPATH' ) || exit;

/**
 * Older class.
 */
final class Older {

	/**
	 * Types and groups of Sikshya before version 1 => since version 1.
	 */
	const COURSE_NAMES = array(
		'sik_courses'         => 'sik_course',
		'sik_sections'        => 'sik_chapter',
		'sik_lessons'         => 'sik_lesson',
		'sik_course_category' => 'sikshya_course_category',
		'sik_course_tag'      => 'sikshya_course_tag',
	);

	/**
	 * Settings of a course and of a lesson, in the same way.
	 */
	const COURSE_META = array(
		'sikshya_course_regular_price'     => '_sikshya_price',
		'sikshya_course_discounted_price'  => '_sikshya_sale_price',
		'sikshya_course_duration'          => '_sikshya_duration',
		'sikshya_course_duration_time'     => '_sikshya_duration_unit',
		'sikshya_course_level'             => '_sikshya_difficulty',
		'sikshya_course_maximum_students'  => '_sikshya_max_students',
		'sikshya_course_video_source'      => '_sikshya_video_source',
		'sikshya_course_youtube_video_url' => '_sikshya_video_url',
		'sikshya_course_outcomes'          => '_sikshya_learning_outcomes',
		'sikshya_course_requirements'      => '_sikshya_target_audience',
		'sikshya_lesson_duration'          => '_sikshya_lesson_duration',
		'sikshya_lesson_duration_time'     => '_sikshya_lesson_duration_unit',
		'sikshya_is_preview_lesson'        => '_sikshya_is_free',
		'sikshya_lesson_video_source'      => '_sikshya_lesson_video_source',
		'sikshya_lesson_youtube_video_url' => '_sikshya_lesson_video_url',
		'sikshya_order_number'             => '_sikshya_order',
	);

	/**
	 * Settings Sikshya reads under two names.
	 */
	const COURSE_TWICE = array(
		'_sikshya_price'      => '_sikshya_course_price',
		'_sikshya_duration'   => '_sikshya_course_duration',
		'_sikshya_difficulty' => '_sikshya_course_level',
	);

	/**
	 * Groups of Yatra before version 3 => what keeps them since.
	 */
	const PLACES = array(
		'destination' => 'Destination',
		'activity'    => 'Activity',
	);

	/*
	 * Sikshya.
	 */

	/**
	 * Turn the courses of an export into courses of today.
	 *
	 * @param array $data From Wxr::parse().
	 * @return array
	 */
	public static function courses( $data ) {
		if ( ! Courses::active() || post_type_exists( 'sik_courses' ) || ! in_array( 'sik_courses', array_column( $data['posts'], 'type' ), true ) ) {
			return $data;
		}

		$name = static function ( $old ) {
			return isset( self::COURSE_NAMES[ $old ] ) ? self::COURSE_NAMES[ $old ] : $old;
		};

		foreach ( $data['terms'] as $i => $term ) {
			$data['terms'][ $i ]['taxonomy'] = $name( $term['taxonomy'] );
		}

		// Who belongs to whom: chapter => course, course => chapters, chapter => lessons.
		$course   = array();
		$chapters = array();
		$lessons  = array();

		foreach ( $data['posts'] as $post ) {
			if ( 'sik_sections' === $post['type'] ) {
				$course[ $post['id'] ]                              = (int) self::meta( $post, 'course_id' );
				$chapters[ $course[ $post['id'] ] ][ $post['id'] ] = (int) self::meta( $post, 'section_order' );
			} elseif ( 'sik_lessons' === $post['type'] ) {
				$lessons[ (int) self::meta( $post, 'section_id' ) ][ $post['id'] ] = (int) self::meta( $post, 'sikshya_order_number' );
			}
		}

		$sorted = static function ( $list, $of ) {
			$found = isset( $list[ $of ] ) ? $list[ $of ] : array();
			asort( $found );

			return array_keys( $found );
		};

		foreach ( $data['posts'] as $i => $post ) {
			$type = $post['type'];
			$id   = $post['id'];
			$meta = array();

			foreach ( $post['terms'] as $k => $term ) {
				$post['terms'][ $k ][0] = $name( $term[0] );
			}

			foreach ( $post['meta'] as $row ) {
				if ( 'nav_menu_item' === $type && '_menu_item_object' === $row[0] ) {
					$row[1] = $name( $row[1] );
				}
				if ( ! isset( self::COURSE_NAMES[ $type ] ) ) {
					$meta[] = $row;
				} elseif ( isset( self::COURSE_META[ $row[0] ] ) ) {
					$new    = self::COURSE_META[ $row[0] ];
					$row[1] = '_sikshya_difficulty' === $new && 'all' === $row[1] ? 'beginner' : $row[1];
					$meta[] = array( $new, $row[1] );

					if ( isset( self::COURSE_TWICE[ $new ] ) ) {
						$meta[] = array( self::COURSE_TWICE[ $new ], $row[1] );
					}
				} elseif ( '_thumbnail_id' === $row[0] ) {
					$meta[] = $row;
				}
			}

			if ( 'sik_courses' === $type ) {
				$meta[] = array( '_sikshya_chapters', maybe_serialize( $sorted( $chapters, $id ) ) );
			} elseif ( 'sik_sections' === $type ) {
				$order          = $chapters[ $course[ $id ] ][ $id ];
				$post['parent'] = $course[ $id ];
				$post['order']  = $order;
				$meta[]         = array( '_sikshya_chapter_course_id', $course[ $id ] );
				$meta[]         = array( '_sikshya_chapter_order', $order );
				$meta[]         = array( '_sikshya_order', $order );
				$meta[]         = array( '_sikshya_contents', maybe_serialize( $sorted( $lessons, $id ) ) );
			} elseif ( 'sik_lessons' === $type ) {
				$chapter = (int) self::meta( $post, 'section_id' );
				$meta[]  = array( '_sikshya_chapter_id', $chapter );
				$meta[]  = array( '_sikshya_lesson_course', isset( $course[ $chapter ] ) ? $course[ $chapter ] : 0 );
			}

			$post['type']         = $name( $type );
			$post['meta']         = $meta;
			$data['posts'][ $i ] = $post;
		}

		return $data;
	}

	/**
	 * @param array  $post
	 * @param string $key
	 * @return string
	 */
	private static function meta( $post, $key ) {
		foreach ( $post['meta'] as $row ) {
			if ( $key === $row[0] ) {
				return (string) $row[1];
			}
		}

		return '';
	}

	/*
	 * Yatra.
	 */

	/**
	 * Whether this type or group of an export has to become something of Yatra 3.
	 *
	 * @param string $name
	 * @return bool
	 */
	public static function is_trip( $name ) {
		return ( 'tour' === $name || isset( self::PLACES[ $name ] ) ) && Trips::active() && ! post_type_exists( 'tour' ) && ! taxonomy_exists( $name );
	}

	/**
	 * @param string $name Trip, Destination or Activity.
	 * @return object
	 */
	private static function store( $name ) {
		$class = 'Yatra\Repositories\\' . $name . 'Repository';

		return new $class();
	}

	/**
	 * A destination or an activity.
	 *
	 * @param array $term From the export.
	 * @return array Its id, and whether it is new.
	 */
	public static function place( $term ) {
		$store = self::store( self::PLACES[ $term['taxonomy'] ] );
		$there = $store->findBySlug( $term['slug'] );

		if ( $there ) {
			return array( (int) $there->id, false );
		}

		$id = (int) $store->create(
			array(
				'type'        => $term['taxonomy'],
				'name'        => sanitize_text_field( $term['name'] ),
				'slug'        => sanitize_title( $term['slug'] ),
				'description' => wp_kses_post( $term['description'] ),
				'status'      => 'publish',
			)
		);

		Extras::add( Content::record(), $term['taxonomy'], $id, self::look( $term['taxonomy'], $id ) );

		return array( $id, true );
	}

	/**
	 * Its image, which is only known once the images are there.
	 *
	 * @param string $kind destination or activity.
	 * @param int    $id
	 * @param int    $image
	 */
	public static function place_image( $kind, $id, $image ) {
		Partners::ask(
			static function () use ( $kind, $id, $image ) {
				return self::store( self::PLACES[ $kind ] )->update(
					$id,
					array(
						'metadata' => wp_json_encode( array( 'featured_image' => $image ) ),
						'icon'     => maybe_serialize( array( 'type' => 'image', 'value' => $image ) ),
					)
				);
			},
			false
		);
	}

	/**
	 * A trip.
	 *
	 * @param array    $post   From the export.
	 * @param array    $places destination and activity: slug => id.
	 * @param callable $image  Gives the new id for the old one, or 0.
	 * @param callable $text   Gives a text with its new links.
	 * @return array Its id, and whether it is new.
	 */
	public static function trip( $post, $places, $image, $text ) {
		$store = self::store( 'Trip' );
		$slug  = sanitize_title( $post['name'] ? $post['name'] : $post['title'] );
		$there = $store->findBySlug( $slug );

		if ( $there ) {
			return array( (int) $there->id, false );
		}

		$get    = static function ( $key ) use ( $post ) {
			return self::meta( $post, $key );
		};
		$rows   = static function ( $key ) use ( $get ) {
			$value = Importer::unserialize( $get( $key ) );

			return is_array( $value ) ? $value : array();
		};
		$price  = (float) $get( 'yatra_tour_meta_regular_price' );
		$sale   = (float) $get( 'yatra_tour_meta_sales_price' );
		$sale   = $sale > 0 && $sale < $price ? $sale : null;
		$days   = max( 1, (int) $get( 'yatra_tour_meta_tour_duration_days' ) );
		$nights = max( 0, (int) $get( 'yatra_tour_meta_tour_duration_nights' ) );
		$group  = (int) $get( 'yatra_tour_meta_group_size' );
		$about  = wpautop( wp_kses_post( $text( trim( $post['content'] ) ? $post['content'] : $get( 'overview_description' ) ) ) );
		$lists  = array();

		foreach ( array( 'includes', 'excludes' ) as $side ) {
			$list = wp_kses_post( $text( $get( 'cost_info_price_' . $side . '_description' ) ) );

			if ( trim( $list ) ) {
				$lists[] = '<h3>' . esc_html( $get( 'cost_info_price_' . $side . '_title' ) ) . '</h3>' . $list;
			}
		}

		$chosen = array( 'destination' => array(), 'activity' => array() );
		foreach ( $post['terms'] as $term ) {
			if ( isset( $places[ $term[0] ][ $term[1] ] ) ) {
				$chosen[ $term[0] ][] = $places[ $term[0] ][ $term[1] ];
			}
		}

		$photos = array();
		foreach ( array_map( 'intval', explode( ',', $get( 'yatra_tour_meta_gallery' ) ) ) as $old ) {
			$url = $image( $old ) ? wp_get_attachment_url( $image( $old ) ) : '';
			if ( $url ) {
				$photos[] = $url;
			}
		}

		$faqs = array();
		$faq  = $rows( 'faq_repeator' );
		foreach ( isset( $faq['faq_heading'] ) ? (array) $faq['faq_heading'] : array() as $i => $question ) {
			if ( ! empty( $faq['faq_description'][ $i ] ) ) {
				$faqs[] = array( 'question' => $question, 'answer' => $faq['faq_description'][ $i ] );
			}
		}

		$id = (int) $store->createWithRelations(
			array(
				'title'             => sanitize_text_field( $post['title'] ),
				'slug'              => $slug,
				'description'       => $about . implode( '', $lists ),
				'short_description' => sanitize_text_field( $post['excerpt'] ),
				'trip_details'      => $about . implode( '', $lists ),
				'trip_type'         => $days < 2 && ! $nights ? 'single_day' : 'multi_day',
				'duration_days'     => $days,
				'duration_nights'   => $nights,
				'min_travelers'     => max( 1, (int) $get( 'yatra_tour_minimum_pax' ) ),
				'max_travelers'     => $group > 0 ? $group : 10,
				'original_price'    => $price,
				'sale_price'        => $sale,
				'discounted_price'  => $sale,
				'featured_image'    => $image( (int) $get( '_thumbnail_id' ) ) ? $image( (int) $get( '_thumbnail_id' ) ) : null,
				'is_featured'       => $get( 'yatra_tour_meta_tour_featured' ) ? 1 : 0,
				'status'            => 'publish' === $post['status'] ? 'publish' : 'draft',
				'created_by'        => get_current_user_id(),
				'updated_by'        => get_current_user_id(),
			),
			array(
				'destinations'   => $chosen['destination'],
				'activities'     => $chosen['activity'],
				'gallery_images' => $photos,
				'faqs'           => $faqs,
			)
		);

		// Yatra writes the time of now, and with it the order of the demo gets lost.
		$store->update( $id, array( 'created_at' => $post['date'] ) );

		Extras::add( Content::record(), 'trip', $id, self::look( 'trip', $id ) );

		$plan = $rows( 'itinerary_repeator' );
		$book = self::store( 'Itinerary' );

		foreach ( isset( $plan['itinerary_heading'] ) ? (array) $plan['itinerary_heading'] : array() as $i => $title ) {
			$title = trim( (string) preg_replace( '/^.*\{index\}\W*/u', '', (string) $title ) );
			$more  = isset( $plan['itinerary_description'][ $i ] ) ? wp_kses_post( $text( $plan['itinerary_description'][ $i ] ) ) : '';

			if ( $title ) {
				$book->getOrCreateDay( $id, $i + 1, sanitize_text_field( $title ), $more );
			}
		}

		return array( $id, true );
	}

	/**
	 * What a trip or a place looks like, without what bookings and visits change.
	 *
	 * @param string $kind
	 * @param int    $id
	 * @return string Empty when it is not there.
	 */
	private static function look( $kind, $id ) {
		$row = self::store( 'trip' === $kind ? 'Trip' : self::PLACES[ $kind ] )->find( $id );

		if ( ! $row ) {
			return '';
		}

		$look = array();
		foreach ( array( 'title', 'name', 'slug', 'description', 'original_price', 'sale_price', 'status' ) as $name ) {
			$look[] = isset( $row->$name ) ? (string) $row->$name : '';
		}

		return md5( implode( '|', $look ) );
	}

	/**
	 * Take one back.
	 *
	 * @param string $kind trip, destination or activity.
	 * @param int    $id
	 * @param string $look
	 * @return string removed, kept or off.
	 */
	public static function remove( $kind, $id, $look ) {
		if ( ! Trips::active() ) {
			return 'off';
		}

		return Partners::ask(
			static function () use ( $kind, $id, $look ) {
				$now  = self::look( $kind, $id );
				$trip = self::store( 'Trip' );

				if ( ! $now ) {
					return 'removed';
				}
				if ( $look && $now !== $look ) {
					return 'kept';
				}

				if ( 'trip' === $kind ) {
					// Booked trips belong to their travellers, cancelled ones too.
					$booked = $trip->getBookingsCountMap( array( $id ), array( '-' ) );

					if ( ! empty( $booked[ $id ] ) ) {
						return 'kept';
					}

					// Yatra leaves these rows behind.
					$trip->saveDestinations( $id, array() );
					$trip->saveActivities( $id, array() );
					$trip->saveGalleryImages( $id, array() );
					$trip->saveFaqs( $id, array() );
					self::remove_days( $id );

					return $trip->delete( $id ) ? 'removed' : 'kept';
				}

				$store = self::store( self::PLACES[ $kind ] );

				return $store->getTripCount( $id ) || ! $store->delete( $id ) ? 'kept' : 'removed';
			},
			'kept'
		);
	}

	/**
	 * @param int $trip
	 */
	private static function remove_days( $trip ) {
		global $wpdb;

		$wpdb->delete( \Yatra\Database\Tables\TripItineraryDaysTable::getTableName(), array( 'trip_id' => $trip ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Yatra has no function for this.
	}

	/*
	 * WordPress.
	 */

	/**
	 * The post "Hello world!" of a new WordPress is newer than all posts of a demo, so it would stand first everywhere,
	 * without a picture. It becomes a draft, unless the owner has written in it.
	 *
	 * @return string Its title, when it was put aside.
	 */
	public static function set_sample_aside() {
		$post = get_post( 1 );

		if ( ! $post || 'post' !== $post->post_type || 'publish' !== $post->post_status || $post->post_date !== $post->post_modified || Content::record() === get_post_meta( 1, Content::META, true ) ) {
			return '';
		}

		wp_update_post( array( 'ID' => 1, 'post_status' => 'draft' ) );
		Extras::add( Content::record(), 'sample', 1, get_post( 1 )->post_modified );

		return $post->post_title;
	}

	/**
	 * @param int    $id
	 * @param string $look When it was put aside.
	 * @return string
	 */
	public static function bring_sample_back( $id, $look ) {
		$post = get_post( $id );

		if ( $post && 'draft' === $post->post_status && $post->post_modified === $look ) {
			wp_update_post( array( 'ID' => $id, 'post_status' => 'publish', 'post_date' => $post->post_date, 'post_date_gmt' => get_gmt_from_date( $post->post_date ) ) );

			global $wpdb;
			// As it was: never changed since WordPress made it.
			$wpdb->update( $wpdb->posts, array( 'post_modified' => $post->post_date, 'post_modified_gmt' => get_gmt_from_date( $post->post_date ) ), array( 'ID' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- wp_update_post() always writes the time of now.
			clean_post_cache( $id );
		}

		return 'removed';
	}
}
