<?php
/**
 * All sections: what they are for, which fields they have, and how they become native blocks.
 *
 * The studio, the AI generator and the pattern list of the block editor all use this one source.
 *
 * @package Mantrio
 */

namespace Mantrio\Patterns;

use Mantrio\Blocks\Data;
use Mantrio\Blocks\Others;
use Mantrio\Builder\Photos;
use Mantrio\Lists\Lists;
use Mantrio\Partners\Partners;
use Mantrio\Core\Settings;
use Mantrio\Design\Classes;
use Mantrio\Design\Part;
use Mantrio\Design\Rhythm;
use Mantrio\Design\Section;
use Mantrio\Design\Needs;
use Mantrio\Design\Styles;

defined( 'ABSPATH' ) || exit;

/**
 * Library class.
 */
final class Library {

	/**
	 * Added by themes and plugins.
	 *
	 * @var array[]
	 */
	private static $added = array();

	/**
	 * Marks fields in the output, so that the studio can edit them in place.
	 *
	 * @var bool
	 */
	private static $marked = false;

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'init', array( __CLASS__, 'register_patterns' ), 20 );
	}

	/**
	 * @param string $slug
	 * @param array  $args
	 * @return bool
	 */
	public static function add( $slug, $args ) {
		$slug = sanitize_key( $slug );

		if ( ! $slug || empty( $args['title'] ) || empty( $args['category'] ) || ! isset( $args['fields'], $args['render'] ) || ! is_callable( $args['render'] ) ) {
			_doing_it_wrong( __METHOD__, 'A section needs a title, a category, fields and a render function.', '2.0.0' );

			return false;
		}

		$args['fields']       = self::with_points( $args['fields'] );
		self::$added[ $slug ] = $args;

		return true;
	}

	/**
	 * What a section can do for the visitor. The names are what people look for, not names of patterns.
	 *
	 * @return array[] slug => label, question the section answers.
	 */
	public static function categories() {
		return array(
			'hero'         => array( __( 'Opening', 'mantrabrain-starter-sites' ), __( 'Welcome visitors and say what you do', 'mantrabrain-starter-sites' ) ),
			'about'        => array( __( 'About', 'mantrabrain-starter-sites' ), __( 'Tell your story', 'mantrabrain-starter-sites' ) ),
			'services'     => array( __( 'Services', 'mantrabrain-starter-sites' ), __( 'Show what you offer', 'mantrabrain-starter-sites' ) ),
			'features'     => array( __( 'Reasons', 'mantrabrain-starter-sites' ), __( 'Explain why you are a good choice', 'mantrabrain-starter-sites' ) ),
			'tabs'         => array( __( 'Tabs', 'mantrabrain-starter-sites' ), __( 'A lot of content in little space', 'mantrabrain-starter-sites' ) ),
			'portfolio'    => array( __( 'Work', 'mantrabrain-starter-sites' ), __( 'Show your work in photos', 'mantrabrain-starter-sites' ) ),
			'testimonials' => array( __( 'Reviews', 'mantrabrain-starter-sites' ), __( 'Let customers speak', 'mantrabrain-starter-sites' ) ),
			'logos'        => array( __( 'Partners', 'mantrabrain-starter-sites' ), __( 'Show who works with you', 'mantrabrain-starter-sites' ) ),
			'pricing'      => array( __( 'Prices', 'mantrabrain-starter-sites' ), __( 'Say what it costs', 'mantrabrain-starter-sites' ) ),
			'team'         => array( __( 'Team', 'mantrabrain-starter-sites' ), __( 'Introduce the people', 'mantrabrain-starter-sites' ) ),
			'programme'    => array( __( 'Programme', 'mantrabrain-starter-sites' ), __( 'Say what happens when', 'mantrabrain-starter-sites' ) ),
			'blog'         => array( __( 'News', 'mantrabrain-starter-sites' ), __( 'Show your latest articles', 'mantrabrain-starter-sites' ) ),
			'posts'        => array( __( 'From your site', 'mantrabrain-starter-sites' ), __( 'List anything: articles, products, events of your plugins', 'mantrabrain-starter-sites' ) ),
			'shop'         => array( __( 'Shop', 'mantrabrain-starter-sites' ), __( 'Sell products', 'mantrabrain-starter-sites' ) ),
			'trips'        => array( __( 'Trips', 'mantrabrain-starter-sites' ), __( 'Tours people can search and book', 'mantrabrain-starter-sites' ) ),
			'courses'      => array( __( 'Courses', 'mantrabrain-starter-sites' ), __( 'Lessons people can join', 'mantrabrain-starter-sites' ) ),
			'lists'        => array( __( 'Lists', 'mantrabrain-starter-sites' ), __( 'Homes, jobs, places: entries people can search', 'mantrabrain-starter-sites' ) ),
			'faq'          => array( __( 'Questions', 'mantrabrain-starter-sites' ), __( 'Answer common questions', 'mantrabrain-starter-sites' ) ),
			'contact'      => array( __( 'Contact', 'mantrabrain-starter-sites' ), __( 'Help people reach you', 'mantrabrain-starter-sites' ) ),
			'forms'        => array( __( 'Forms', 'mantrabrain-starter-sites' ), __( 'Take bookings, questions and sign-ups', 'mantrabrain-starter-sites' ) ),
			'cta'          => array( __( 'Next step', 'mantrabrain-starter-sites' ), __( 'Ask visitors to act', 'mantrabrain-starter-sites' ) ),
			'free'         => array( __( 'Free layout', 'mantrabrain-starter-sites' ), __( 'Put together what you like', 'mantrabrain-starter-sites' ) ),
			'more'         => array( __( 'Your own', 'mantrabrain-starter-sites' ), __( 'Anything the block editor can make', 'mantrabrain-starter-sites' ) ),
			'top'          => array( __( 'Header', 'mantrabrain-starter-sites' ), __( 'Name, menu and button at the top of every page', 'mantrabrain-starter-sites' ) ),
			'bottom'       => array( __( 'Footer', 'mantrabrain-starter-sites' ), __( 'The end of every page', 'mantrabrain-starter-sites' ) ),
			'notice'       => array( __( 'Announcement', 'mantrabrain-starter-sites' ), __( 'News in a bar, a card or a window', 'mantrabrain-starter-sites' ) ),
			'headers'      => array( __( 'Headers', 'mantrabrain-starter-sites' ), __( 'Top of the site, for block themes', 'mantrabrain-starter-sites' ) ),
			'footers'      => array( __( 'Footers', 'mantrabrain-starter-sites' ), __( 'Bottom of the site', 'mantrabrain-starter-sites' ) ),
		);
	}

	/**
	 * All sections that work on this site.
	 *
	 * @return array[]
	 */
	public static function all() {
		static $own = null;

		if ( null === $own ) {
			$own = array();
			foreach ( glob( __DIR__ . '/sections/*.php' ) as $file ) {
				$own = array_merge( $own, require $file );
			}
			foreach ( $own as $slug => $section ) {
				$own[ $slug ]['fields'] = self::with_points( $section['fields'] );
			}
		}

		$all = array_merge( $own, self::$added );

		foreach ( $all as $slug => $section ) {
			if ( isset( $section['when'] ) && ! call_user_func( $section['when'] ) ) {
				unset( $all[ $slug ] );
			}
		}

		return (array) apply_filters( 'mantrio_sections', $all );
	}

	/**
	 * @param string $slug
	 * @return array|null
	 */
	public static function get( $slug ) {
		$all = self::all();

		return isset( $all[ $slug ] ) ? $all[ $slug ] : null;
	}

	/*
	 * Data.
	 */

	/**
	 * Every photo that is cut gets a companion: the point of it that stays in view. It stands right behind the photo, also in
	 * the entries of a list, so it goes wherever the photo goes. A photo that is always shown whole says so with "whole".
	 *
	 * @param array $fields
	 * @return array
	 */
	private static function with_points( $fields ) {
		$new = array();

		foreach ( $fields as $name => $field ) {
			if ( 'items' === $field['type'] ) {
				$field['fields'] = self::with_points( $field['fields'] );
			}

			$new[ $name ] = $field;

			if ( 'photo' === $field['type'] && empty( $field['whole'] ) && ! isset( $fields[ $name . '_at' ] ) ) {
				$new[ $name . '_at' ] = array(
					'type'    => 'spot',
					'of'      => $name,
					'default' => '',
					'label'   => __( 'What stays in view of the photo', 'mantrabrain-starter-sites' ),
					'about'   => 'The point of this photo that stays in view where the photo is cut, such as a face: percent from the left and from the top, like "30 20". Leave it out for the middle. It is forgotten when the photo changes',
				) + array_intersect_key( $field, array( 'for' => 1, 'group' => 1 ) );
			}
		}

		return $new;
	}

	/**
	 * A point of a photo, checked. The photo it was chosen for stands behind it, so that it never counts for another one,
	 * whoever has changed the photo.
	 *
	 * @param mixed      $value Two numbers from 0 to 100, and the photo if it is known.
	 * @param int|string $photo The photo now.
	 * @return string For example "30 20 corner"; empty for the middle.
	 */
	public static function clean_point( $value, $photo ) {
		if ( ! $photo || ! is_string( $value ) || ! preg_match( '/^\s*(\d{1,3})%?[\s,]+(\d{1,3})%?(?:\s+(\S+))?\s*$/', $value, $m ) || ( isset( $m[3] ) && (string) $photo !== $m[3] ) ) {
			return '';
		}

		$x = 5 * (int) round( min( 100, (int) $m[1] ) / 5 );
		$y = 5 * (int) round( min( 100, (int) $m[2] ) / 5 );

		return 50 === $x && 50 === $y ? '' : "$x $y $photo";
	}

	/**
	 * Design of a section, checked.
	 *
	 * @param array $design
	 * @param array $section
	 * @return array
	 */
	public static function clean_design( $design, $section ) {
		$design  = is_array( $design ) ? $design : array();
		$choices = array(
			'tone'  => array( 'light', 'soft', 'dark', 'brand' ),
			'space' => array( 'normal', 'small', 'large' ),
			'width' => array( 'normal', 'narrow', 'wide' ),
		);
		$clean   = array();

		foreach ( $choices as $name => $values ) {
			$default        = 'tone' === $name && isset( $section['tone'] ) ? $section['tone'] : $values[0];
			$clean[ $name ] = isset( $design[ $name ] ) && in_array( $design[ $name ], $values, true ) ? $design[ $name ] : $default;
		}

		$clean['hide'] = array_values( array_intersect( array( 'mobile', 'tablet', 'desktop' ), isset( $design['hide'] ) ? (array) $design['hide'] : array() ) );

		// Fine tuning; only what somebody has changed.
		return isset( $section['frame'] ) ? $clean : $clean + Section::clean( $design );
	}

	/**
	 * Data of a section, checked: only known fields, only text, links and photos.
	 *
	 * @param array $data
	 * @param array $fields
	 * @param bool  $fill  Use the example text for what is missing.
	 * @return array
	 */
	public static function clean_data( $data, $fields, $fill = false ) {
		$data  = is_array( $data ) ? $data : array();
		$clean = array();

		foreach ( $fields as $name => $field ) {
			$is_set = array_key_exists( $name, $data );
			$value  = $is_set ? $data[ $name ] : ( $fill && isset( $field['default'] ) ? $field['default'] : null );

			// A field that came later knows what stood there before.
			if ( ! $is_set && $data && isset( $field['old'] ) ) {
				$value = call_user_func( $field['old'], $data );
			}

			// A part of the free layout keeps only what its kind can show. The kind is the first field.
			if ( isset( $field['for'], $clean['kind'] ) && ! in_array( $clean['kind'], $field['for'], true ) ) {
				$value = null;
			}

			switch ( $field['type'] ) {
				case 'items':
					$items = array();
					foreach ( array_slice( is_array( $value ) ? array_values( $value ) : array(), 0, isset( $field['max'] ) ? $field['max'] : 12 ) as $item ) {
						$items[] = self::clean_data( $item, $field['fields'] );
					}
					$clean[ $name ] = $items;
					break;

				case 'photo':
					$value          = is_array( $value ) && isset( $value['id'] ) ? $value['id'] : $value;
					$clean[ $name ] = is_numeric( $value ) ? absint( $value ) : ( is_string( $value ) && isset( Photos::all()[ $value ] ) ? $value : '' );
					break;

				case 'review':
					// The key of a message, only where an entry came from one.
					if ( is_string( $value ) && preg_match( '/^[a-z0-9]{16}$/', $value ) ) {
						$clean[ $name ] = $value;
					}
					break;

				case 'spot':
					// Only what somebody has chosen is kept, so that nothing else changes in a document.
					$value = self::clean_point( $value, isset( $clean[ $field['of'] ] ) ? $clean[ $field['of'] ] : '' );
					if ( '' !== $value ) {
						$clean[ $name ] = $value;
					}
					break;

				case 'url':
					$clean[ $name ] = self::clean_url( $value );
					break;

				case 'toggle':
					$clean[ $name ] = (bool) $value;
					break;

				case 'pattern':
					$clean[ $name ] = 'wp_block' === get_post_type( absint( $value ) ) ? absint( $value ) : 0;
					break;

				case 'address':
					$clean[ $name ] = esc_url_raw( is_string( $value ) ? trim( $value ) : '', array( 'http', 'https' ) );
					break;

				case 'product':
				case 'category':
				case 'pick':
					$clean[ $name ] = is_numeric( $value ) ? absint( $value ) : 0;
					break;

				case 'term':
					$clean[ $name ] = \Mantrio\News\Stories::clean( $value, $field['taxonomy'] );
					break;

				case 'entrytype':
					$clean[ $name ] = \Mantrio\News\Types::clean( $value );
					break;

				case 'entrygroup':
					$clean[ $name ] = \Mantrio\News\Types::clean_group( $value );
					break;

				case 'entrykey':
					$clean[ $name ] = is_string( $value ) && 0 === strpos( $value, 'entry:' ) ? Data::clean( $value ) : \Mantrio\News\Types::clean_key( $value );
					break;

				case 'amount':
					$clean[ $name ] = is_numeric( $value ) ? (int) max( $field['min'], min( $field['max'], $value ) ) : $field['default'];
					break;

				case 'day':
					$clean[ $name ] = is_string( $value ) && preg_match( '/^(\d{4})-(\d\d)-(\d\d)$/', $value, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? $value : '';
					break;

				case 'pages':
					$clean[ $name ] = array_values(
						array_unique(
							array_filter(
								array_slice( is_array( $value ) ? $value : array(), 0, 60 ),
								static function ( $id ) {
									return is_string( $id ) && preg_match( '/^[a-z0-9-]{1,40}$/', $id );
								}
							)
						)
					);
					break;

				case 'list':
				case 'listcat':
				case 'listorder':
				case 'listfields':
					$clean[ $name ] = Lists::clean_field( $field['type'], $value );
					break;

				case 'kind':
				case 'choice':
					$clean[ $name ] = in_array( $value, $field['choices'], true ) ? $value : ( isset( $field['default'] ) && in_array( $field['default'], $field['choices'], true ) ? $field['default'] : $field['choices'][0] );
					break;

				case 'look':
					$clean[ $name ] = Part::clean( $value );
					break;

				case 'shortcode':
					$value          = trim( wp_strip_all_tags( is_string( $value ) ? $value : '' ) );
					$clean[ $name ] = preg_match( '/^\[[^\[\]<>]+\]$/', $value ) ? $value : Others::clean( $value );
					break;

				case 'icon':
					$clean[ $name ] = Classes::has_icon( $value ) ? $value : $field['default'];
					break;

				default:
					$value          = is_scalar( $value ) ? Blocks::text( (string) $value ) : '';
					$clean[ $name ] = Blocks::cut( $value, isset( $field['most'] ) ? $field['most'] : ( 'long' === $field['type'] ? 2000 : 300 ) );
			}
		}

		// What the add-on Mantrio Pro keeps here is not lost while it is switched off.
		foreach ( $data as $name => $value ) {
			if ( is_string( $name ) && ! isset( $fields[ $name ] ) && preg_match( '/^pro_[a-z]{1,20}$/', $name ) && is_scalar( $value ) ) {
				$clean[ $name ] = is_string( $value ) ? Blocks::cut( Blocks::text( $value ), 2000 ) : $value;
			}
		}

		return $clean;
	}

	/**
	 * A link: an address, or page:… for a page of the same site, or section:… for a place on one.
	 *
	 * @param mixed $url
	 * @return string
	 */
	public static function clean_url( $url ) {
		$url = is_string( $url ) ? trim( $url ) : '';

		if ( preg_match( '/^page:[a-z0-9-]+(#[a-z0-9-]+)?$/', $url ) || preg_match( '/^\{[a-z_]+\}$/', $url ) || preg_match( '/^(mailto|tel):\{[a-z_]+\}$/', $url ) || \Mantrio\Builder\Places::read( $url ) ) {
			return $url;
		}

		return esc_url_raw( $url, array( 'http', 'https', 'mailto', 'tel' ) );
	}

	/**
	 * The examples of a section.
	 *
	 * @param array $section
	 * @return array
	 */
	public static function example( $section ) {
		return self::clean_data( array(), $section['fields'], true );
	}

	/**
	 * Move the content of one section to another layout.
	 *
	 * @param array $data
	 * @param array $from Section.
	 * @param array $to   Section.
	 * @return array
	 */
	public static function convert( $data, $from, $to ) {
		$new  = array();
		$used = array();

		foreach ( $to['fields'] as $name => $field ) {
			if ( isset( $data[ $name ], $from['fields'][ $name ] ) && $from['fields'][ $name ]['type'] === $field['type'] ) {
				$new[ $name ] = $data[ $name ];
				$used[]       = $name;
			}
		}

		// A layout that people arrange begins with the arrangement they had.
		if ( isset( $to['takes'], $from['layout'] ) ) {
			$new = call_user_func( $to['takes'], $data, $from['layout'] ) + $new;
		}

		// What has no field with the same name goes to the examples of the new layout.
		foreach ( $to['fields'] as $name => $field ) {
			if ( ! isset( $new[ $name ] ) || ( 'items' === $field['type'] && ! $new[ $name ] ) || ( 'photo' === $field['type'] && ! $new[ $name ] ) ) {
				$new[ $name ] = isset( $field['default'] ) ? $field['default'] : '';
			} elseif ( 'items' === $field['type'] ) {
				foreach ( $new[ $name ] as $i => $item ) {
					foreach ( $field['fields'] as $key => $sub ) {
						if ( 'photo' === $sub['type'] && empty( $item[ $key ] ) ) {
							$examples                    = array_values( array_filter( array_column( isset( $field['default'] ) ? $field['default'] : array(), $key ) ) );
							$new[ $name ][ $i ][ $key ] = $examples ? $examples[ $i % count( $examples ) ] : '';
						}
					}
				}
			}
		}

		return self::clean_data( $new, $to['fields'] );
	}

	/*
	 * Output.
	 */

	/**
	 * Native blocks of a section.
	 *
	 * @param string $slug
	 * @param array  $data
	 * @param array  $design
	 * @param array  $context facts, links, styles, mark.
	 * @return string Empty for an unknown section.
	 */
	public static function render( $slug, $data, $design = array(), $context = array() ) {
		if ( \Mantrio\Core\Settings::has_comma() ) {
			return \Mantrio\Core\Settings::with_points(
				static function () use ( $slug, $data, $design, $context ) {
					return self::render( $slug, $data, $design, $context );
				}
			);
		}

		$section = self::get( $slug );

		if ( ! $section ) {
			return empty( $context['mark'] ) ? '' : \Mantrio\Partners\Partners::missing( $slug );
		}

		self::$marked = ! empty( $context['mark'] );

		$design = self::clean_design( $design, $section );
		$needs  = isset( $section['needs'] ) ? ( is_callable( $section['needs'] ) ? call_user_func( $section['needs'], self::clean_data( $data, $section['fields'] ) ) : $section['needs'] ) : array();

		if ( $needs && ! self::$marked ) {
			$design['needs'] = $needs;
		}

		$styles = array_merge( Styles::defaults(), ! empty( $context['styles'] ) ? $context['styles'] : Styles::get() );
		$tone   = ( new Tone( $design, $styles ) )->paint( ! empty( $section['cover'] ) );

		Blocks::$rules = isset( $section['frame'] ) ? array() : self::rules( $design, $styles );
		$steps         = Rhythm::of( $slug, $section, $design, $styles );

		if ( $steps ) {
			Blocks::$rules['steps'] = $steps;
		}

		$data = self::prepare( self::clean_data( $data, $section['fields'] ), $section['fields'], $context );

		if ( ! empty( $section['opening'] ) ) {
			// The hours of the facts: day by day, or as the text that was typed there.
			$facts            = isset( $context['facts'] ) ? $context['facts'] : array();
			$data['opening']  = ! empty( $facts['opening'] ) ? $facts['opening'] : null;
			$data['any_time'] = self::facts( '{hours}', $facts );
		}

		foreach ( self::$marked ? $needs : array() as $word ) {
			// Nobody but the studio sees the note.
			if ( Needs::note( $word ) && ! Needs::is_met( $word ) ) {
				$html          = self::waiting( $word, $section, $data, $tone );
				self::$marked  = false;
				Blocks::$rules = array();

				return $html;
			}
		}

		$html = call_user_func( $section['render'], $data, $tone, isset( $context['frame'] ) ? $context['frame'] : array( 'menu' => array(), 'site' => '', 'home' => home_url( '/' ), 'cart' => '' ) );

		self::$marked  = false;
		Blocks::$rules = array();

		return isset( $section['frame'] ) ? $html : Type::scale( $html, $styles, $design );
	}

	/**
	 * A section whose first trip, course or product is still to come, as the studio draws it: its own words and photo, empty
	 * cards, and what to do. So a new website looks like one from the first minute.
	 *
	 * @param string $word    What is missing.
	 * @param array  $section
	 * @param array  $data    Prepared.
	 * @param Tone   $tone
	 * @return string
	 */
	private static function waiting( $word, $section, $data, $tone ) {
		$words = array();
		foreach ( array( 'eyebrow', 'title', 'text' ) as $name ) {
			$words[ $name ] = isset( $data[ $name ] ) && is_string( $data[ $name ] ) ? $data[ $name ] : '';
		}

		$is_cover = ! empty( $section['cover'] );
		$note     = Blocks::block( 'html', array(), '<p style="margin:28px auto 0;max-width:560px;padding:12px 18px;border:1px dashed currentColor;border-radius:10px;font-size:15px;line-height:1.5;text-align:center;opacity:.85">' . esc_html( Needs::note( $word ) ) . '</p>' );

		if ( $is_cover ) {
			$inner = $tone->eyebrow( $words['eyebrow'], true ) . $tone->title( $words['title'], 'xl', 1, true ) . $tone->text( $words['text'], 'l', true ) . $note;

			return empty( $data['photo'] ) ? $tone->section( $inner ) : \Mantrio\Design\Section::on_photo(
				$tone,
				$data['photo'],
				$inner,
				array(
					'overlay'   => $tone->color['background'],
					'dim'       => in_array( $tone->name, array( 'light', 'soft' ), true ) ? 80 : 50,
					'height'    => 560,
					'align'     => 'full',
					'width'     => '1080px',
					'className' => 'mantrio-section',
					'padding'   => array( 'top' => $tone->space(), 'bottom' => $tone->space(), 'left' => '24px', 'right' => '24px' ),
				)
			);
		}

		$cards = '';
		if ( in_array( $word, array( 'trips', 'courses', 'products' ), true ) || 0 === strpos( $word, 'type-' ) ) {
			$bar   = '<i style="display:block;height:%dpx;width:%d%%;margin-top:%dpx;border-radius:6px;background:currentColor;opacity:%s"></i>';
			$card  = '<div>' . sprintf( $bar, 190, 100, 0, '.08' ) . sprintf( $bar, 14, 62, 18, '.16' ) . sprintf( $bar, 10, 86, 12, '.09' ) . sprintf( $bar, 10, 40, 8, '.09' ) . '</div>';
			$cards = Blocks::block( 'html', array(), '<div aria-hidden="true" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr));gap:28px;color:' . esc_attr( $tone->ink( 'text' ) ) . '">' . str_repeat( $card, 3 ) . '</div>' );
		}

		return $tone->section( $tone->intro( $words ) . $cards . $note );
	}

	/**
	 * How the boxes of a section are arranged, when that is not the standard.
	 *
	 * @param array $design
	 * @param array $styles
	 * @return array
	 */
	private static function rules( $design, $styles ) {
		$rules = array_intersect_key( $design, array( 'cols' => 1, 'split' => 1, 'swap' => 1 ) );

		if ( ! isset( $rules['cols'] ) && ( isset( $design['t']['cols'] ) || isset( $design['m']['cols'] ) ) ) {
			$rules['cols'] = 0;
		}
		if ( 'normal' !== $styles['gap'] ) {
			$rules['gap'] = 'small' === $styles['gap'] ? 18 : 48;
		}
		if ( isset( $rules['cols'] ) ) {
			$widths         = array( 'narrow' => 760, 'wide' => 1360 );
			$rules['width'] = isset( $design['max'] ) ? $design['max'] : ( isset( $widths[ $design['width'] ] ) ? $widths[ $design['width'] ] : $styles['width'] );
		}

		return $rules;
	}

	/**
	 * What of a section can be arranged: grid, split, photo.
	 *
	 * @param string $slug
	 * @param array  $section
	 * @return array
	 */
	private static function traits( $slug, $section ) {
		if ( isset( $section['frame'] ) || ! empty( $section['by_hand'] ) ) {
			return array();
		}

		Blocks::$seen = array();
		self::render( $slug, isset( $section['presets'] ) ? self::clean_data( current( $section['presets'] )[2], $section['fields'], true ) : self::example( $section ) );

		return array_filter( Blocks::$seen + array( 'photo' => ! empty( $section['cover'] ) ) );
	}

	/**
	 * Whether the studio is looking.
	 *
	 * @return bool
	 */
	public static function is_marked() {
		return self::$marked;
	}

	/**
	 * Whether the website is not live yet: in the studio, or shown to somebody with a link. Samples of lists stand there.
	 *
	 * @return bool
	 */
	public static function is_draft() {
		return self::$marked || \Mantrio\Builder\Preview::is_on();
	}

	/**
	 * Tells the studio which entry the next element is. Visitors never get it.
	 *
	 * @param string $path
	 * @return string
	 */
	public static function spot( $path ) {
		return self::$marked ? "<!--mantrio:$path-->" : '';
	}

	/**
	 * Data for a section or a part of one, cleaned and ready to be drawn.
	 *
	 * @param array $data
	 * @param array $fields
	 * @return array
	 */
	public static function prepared( $data, $fields ) {
		return self::prepare( self::clean_data( $data, $fields ), $fields, array() );
	}

	/**
	 * Put in the facts, links and photos.
	 *
	 * @param array  $data
	 * @param array  $fields
	 * @param array  $context
	 * @param string $path
	 * @return array
	 */
	private static function prepare( $data, $fields, $context, $path = '' ) {
		$facts = isset( $context['facts'] ) ? $context['facts'] : array();

		foreach ( $fields as $name => $field ) {
			// It stands in the photo already.
			if ( 'spot' === $field['type'] || 'review' === $field['type'] ) {
				continue;
			}

			$value = $data[ $name ];
			$here  = $path . $name;

			switch ( $field['type'] ) {
				case 'items':
					foreach ( $value as $i => $item ) {
						$value[ $i ] = self::prepare( Review::still( $item ), $field['fields'], $context, $here . '.' . $i . '.' );
					}
					break;

				case 'photo':
					$value = Photos::get( $value );
					if ( $value && self::$marked ) {
						$value['url'] .= '#mantrio:' . $here;
					}
					if ( $value && ! empty( $data[ $name . '_at' ] ) ) {
						$value['at'] = array_map( 'intval', array_slice( explode( ' ', $data[ $name . '_at' ] ), 0, 2 ) );
					}
					break;

				case 'url':
					$value = self::address( $value, $context );
					break;

				case 'pattern':
					// The studio shows where the blocks will stand.
					$value = $value ? $value : ( self::$marked ? -1 : 0 );
					break;

				case 'address':
				case 'product':
				case 'category':
				case 'pick':
				case 'term':
				case 'entrytype':
				case 'entrygroup':
				case 'entrykey':
				case 'list':
				case 'listcat':
				case 'listorder':
				case 'listfields':
				case 'kind':
				case 'choice':
				case 'toggle':
				case 'shortcode':
				case 'icon':
				case 'amount':
				case 'day':
				case 'pages':
				case 'look':
					break;

				default:
					$text  = self::facts( $value, $facts );
					$value = self::$marked && '' !== $text ? '{{mantrio:' . $here . '}}' . $text . '{{/mantrio}}' : $text;
			}

			$data[ $name ] = $value;
		}

		return $data;
	}

	/**
	 * Replace {phone} and the like. A line with a missing fact is left out, but the studio shows where it would stand.
	 *
	 * @param string $text
	 * @param array  $facts
	 * @param bool   $is_url
	 * @return string
	 */
	public static function facts( $text, $facts, $is_url = false ) {
		$missing = false;
		$facts   = false !== strpos( $text, '{hours}' ) ? \Mantrio\Builder\Hours::told( $facts ) : $facts;
		$text    = preg_replace_callback(
			'/\{([a-z_]+)\}/',
			static function ( $m ) use ( $facts, $is_url, &$missing ) {
				$name = $m[1];
				$fact = isset( $facts[ $name ] ) && is_scalar( $facts[ $name ] ) ? (string) $facts[ $name ] : ( $is_url ? Partners::address( $name ) : '' );

				if ( $is_url ) {
					$missing = $missing || '' === $fact;

					return 'phone' === $name ? preg_replace( '/[^\d+]/', '', $fact ) : $fact;
				}

				if ( isset( Data::TOKENS[ $name ] ) ) {
					// Filled in when somebody reads the page.
					$now = Data::value( Data::TOKENS[ $name ] );

					return self::$marked ? '{{ba:' . $name . '}}' . esc_html( $now ) . '{{/bf}}' : Data::span( Data::TOKENS[ $name ], 'visitor' === $name ? '' : $now );
				}

				if ( '' === $fact ) {
					// They are for whoever works in the studio, and the studio knows them in that language.
					$examples = \Mantrio\Builder\Language::without( array( __CLASS__, 'fact_labels' ) );

					if ( ! self::$marked || ! isset( $examples[ $name ] ) ) {
						$missing = true;

						return '';
					}

					return '{{bm:' . $name . '}}' . esc_html( $examples[ $name ] ) . '{{/bf}}';
				}

				$is_auto = self::$marked && 'hours' === $name && ! empty( $facts['opening'] );
				// What people type into in the studio stays letter by letter as it is.
				$fact    = self::$marked && ! $is_auto ? $fact : Glue::fact( $name, $fact );
				// Days one behind the other. The dot never begins a line, and where there is little room each day gets its own: Glue::days().
				$fact    = 'hours' === $name && ! empty( $facts['opening'] ) ? str_replace( ' · ', Glue::DOT, $fact ) : $fact;
				$fact    = str_replace( "\n", '<br>', esc_html( str_replace( "\r", '', $fact ) ) );

				if ( $is_auto ) {
					// Made from the days, so nobody can type in it.
					return '{{ba:hours}}' . $fact . '{{/bf}}';
				}

				return self::$marked ? '{{bf:' . $name . '}}' . $fact . '{{/bf}}' : $fact;
			},
			$text
		);

		return $missing ? '' : $text;
	}

	/**
	 * What stands in the studio where a fact is still missing.
	 *
	 * @return string[]
	 */
	public static function fact_labels() {
		return array(
			'name'    => __( 'Your name', 'mantrabrain-starter-sites' ),
			'tagline' => __( 'What you do, in a few words', 'mantrabrain-starter-sites' ),
			'phone'   => __( 'Your phone number', 'mantrabrain-starter-sites' ),
			'email'   => __( 'Your email', 'mantrabrain-starter-sites' ),
			'address' => __( 'Your address', 'mantrabrain-starter-sites' ),
			'hours'   => __( 'Your opening hours', 'mantrabrain-starter-sites' ),
		);
	}

	/**
	 * Lines of a long field, each with its own mark.
	 *
	 * @param string $value
	 * @return string[]
	 */
	public static function lines( $value ) {
		$path = preg_match( '/^\{\{mantrio:([a-z0-9_.]+)\}\}(.*)\{\{\/mantrio\}\}$/s', $value, $m ) ? $m[1] : '';
		$out  = array();

		foreach ( explode( '<br>', $path ? $m[2] : $value ) as $i => $line ) {
			if ( '' !== trim( $line ) ) {
				$out[] = $path ? '{{mantrio:' . $path . '.' . $i . '}}' . trim( $line ) . '{{/mantrio}}' : trim( $line );
			}
		}

		return $out;
	}

	/**
	 * Where a link leads, with the facts and pages of the website put in.
	 *
	 * @param string $url
	 * @param array  $context facts, links.
	 * @return string
	 */
	public static function address( $url, $context ) {
		return self::link( self::facts( $url, isset( $context['facts'] ) ? $context['facts'] : array(), true ), $context );
	}

	/**
	 * @param string $url
	 * @param array  $context
	 * @return string
	 */
	private static function link( $url, $context ) {
		if ( 0 === strpos( $url, 'page:' ) ) {
			list( $name, $place ) = explode( '#', substr( $url, 5 ) . '#' );

			return isset( $context['links'][ $name ] ) ? $context['links'][ $name ] . ( $place ? '#' . $place : '' ) : '#';
		}
		if ( 0 === strpos( $url, 'section:' ) ) {
			return \Mantrio\Builder\Places::address( $url, $context );
		}

		return $url;
	}

	/**
	 * A text without tags, line by line.
	 *
	 * @param string $text
	 * @return string
	 */
	public static function plain( $text ) {
		return trim( str_replace( array( Glue::NARROW, Glue::JOINER ), array( ' ', '' ), html_entity_decode( wp_strip_all_tags( str_replace( '<br>', "\n", (string) $text ) ), ENT_QUOTES, 'UTF-8' ) ) );
	}

	/**
	 * Turn the marks into elements, after the blocks were rendered.
	 *
	 * @param string $html
	 * @return string
	 */
	public static function show_marks( $html ) {
		$html = preg_replace(
			array( '/\{\{mantrio:([a-z0-9_.]+)\}\}/', '/\{\{bf:([a-z]+)\}\}/', '/\{\{bm:([a-z]+)\}\}/', '/\{\{ba:([a-z]+)\}\}/' ),
			array( '<span data-mantrio-field="$1">', '<span data-mantrio-fact="$1">', '<span data-mantrio-fact="$1" data-mantrio-missing>', '<span data-mantrio-auto="$1" contenteditable="false">' ),
			$html
		);

		return str_replace( array( '{{/mantrio}}', '{{/bf}}' ), '</span>', $html );
	}

	/**
	 * For the studio.
	 *
	 * @return array[]
	 */
	public static function for_screen() {
		$list = array();

		foreach ( self::all() as $slug => $section ) {
			$thumb   = 'assets/sections/' . $slug . '.webp';
			$presets = array();

			foreach ( isset( $section['presets'] ) ? $section['presets'] : array() as $name => $preset ) {
				$picture   = 'assets/sections/' . $slug . '-' . $name . '.webp';
				$presets[] = array(
					'slug'        => $name,
					'title'       => $preset[0],
					'description' => $preset[1],
					'data'        => self::clean_data( $preset[2], $section['fields'], true ),
					'design'      => self::clean_design( isset( $preset[3] ) ? $preset[3] : array(), $section ),
					'thumb'       => file_exists( MANTRIO_DIR . $picture ) ? plugins_url( $picture, MANTRIO_FILE ) : '',
				);
			}

			$list[] = array(
				'slug'        => $slug,
				'title'       => $section['title'],
				'category'    => $section['category'],
				'description' => isset( $section['description'] ) ? $section['description'] : '',
				'fields'      => $section['fields'],
				'tone'        => isset( $section['tone'] ) ? $section['tone'] : 'light',
				'traits'      => (object) self::traits( $slug, $section ),
				'room'        => Rhythm::steps( $slug, $section )[0],
				'example'     => $presets ? $presets[0]['data'] : self::example( $section ),
				'presets'     => $presets,
				'by_hand'     => ! empty( $section['by_hand'] ),
				'frame'       => isset( $section['frame'] ) ? $section['frame'] : '',
				'site_editor' => ! empty( $section['site_editor'] ),
				'thumb'       => isset( $section['thumb'] ) ? $section['thumb'] : ( file_exists( MANTRIO_DIR . $thumb ) ? plugins_url( $thumb, MANTRIO_FILE ) : '' ),
			);
		}

		return $list;
	}

	/**
	 * The sections are also in the pattern list of the block editor.
	 */
	public static function register_patterns() {
		if ( ! ( is_admin() || self::is_rest() ) || ! Settings::get( 'native_patterns' ) ) {
			return;
		}

		foreach ( array_diff_key( self::categories(), array( 'top' => 1, 'bottom' => 1, 'notice' => 1, 'forms' => 1 ) ) as $slug => $category ) {
			register_block_pattern_category( 'mantrio-' . $slug, array( 'label' => 'Mantrio: ' . $category[0], 'description' => $category[1] ) );
		}

		$facts = \Mantrio\Builder\Sites::default_facts();

		foreach ( self::all() as $slug => $section ) {
			if ( ! empty( $section['by_hand'] ) || isset( $section['frame'] ) || isset( $section['presets'] ) || ( 'lists' === $section['category'] && ! Lists::all() ) ) {
				continue;
			}

			$pattern = array(
				'title'         => $section['title'],
				'description'   => isset( $section['description'] ) ? $section['description'] : '',
				'categories'    => array( 'mantrio-' . $section['category'] ),
				'keywords'      => array( 'mantrio', $section['category'] ),
				'viewportWidth' => 1300,
				'content'       => Older::adapt( self::render( $slug, self::example( $section ), array(), array( 'facts' => $facts ) ) ),
			);

			if ( ! empty( $section['site_editor'] ) ) {
				$pattern['blockTypes'] = array( 'core/template-part/' . ( 'headers' === $section['category'] ? 'header' : 'footer' ) );
			}

			register_block_pattern( 'mantrio/' . $slug, $pattern );
		}
	}

	/**
	 * Whether this is a request of the editor for the patterns.
	 *
	 * @return bool
	 */
	private static function is_rest() {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput, WordPress.Security.NonceVerification -- Only compared.
		return false !== strpos( ( isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '' ) . ( isset( $_GET['rest_route'] ) ? $_GET['rest_route'] : '' ), 'block-patterns' );
	}
}
