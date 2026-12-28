<?php
/**
 * The websites people work on in the studio. A website is one document: facts, styles, pages and their sections.
 *
 * Nothing in here touches the live site; that is what the launch does.
 *
 * @package Mantrio
 */

namespace Mantrio\Builder;

use Mantrio\Core\Text;
use Mantrio\Core\Access;
use Mantrio\Core\Settings;
use Mantrio\Design\Styles;
use Mantrio\Patterns\Library;

defined( 'ABSPATH' ) || exit;

/**
 * Sites class.
 */
final class Sites {

	const INDEX = 'mantrio_sites';
	const ITEM  = 'mantrio_site_';
	const FACTS = array( 'name', 'tagline', 'phone', 'email', 'address', 'hours', 'shop' );

	/**
	 * Pages of a website, and sections of a page.
	 */
	const MOST_PAGES    = 120;
	const MOST_SECTIONS = 60;

	/**
	 * Short entries, newest first.
	 *
	 * @return array[]
	 */
	public static function all() {
		$list = get_option( self::INDEX );
		$list = is_array( $list ) ? $list : array();

		uasort(
			$list,
			static function ( $a, $b ) {
				return $b['updated'] <=> $a['updated'];
			}
		);

		return $list;
	}

	/**
	 * @param string $id
	 * @return array|null
	 */
	public static function get( $id ) {
		$site = preg_match( '/^[a-z0-9]{6,20}$/', (string) $id ) ? get_option( self::ITEM . $id ) : null;

		// Websites from before there were headers.
		return is_array( $site ) ? self::upgrade( isset( $site['header'], $site['footer'] ) ? $site : self::clean( $site, $site ) ) : null;
	}

	/**
	 * What came later: announcements, and forms with questions of their own.
	 *
	 * @param array $site
	 * @return array
	 */
	private static function upgrade( $site ) {
		$site += array( 'announce' => null, 'menu' => array(), 'parts' => array(), 'areas' => array() );

		foreach ( $site['pages'] as $i => $page ) {
			foreach ( $page['sections'] as $n => $item ) {
				if ( 'contact-form' === $item['section'] && ! isset( $item['data']['fields'] ) ) {
					$site['pages'][ $i ]['sections'][ $n ]['data'] = Library::clean_data( $item['data'], Library::get( 'contact-form' )['fields'] );
				}
			}
		}

		return $site;
	}

	/**
	 * What is known about the business from WordPress itself.
	 *
	 * @return string[]
	 */
	public static function default_facts() {
		return array(
			'name'    => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'tagline' => wp_specialchars_decode( get_bloginfo( 'description' ), ENT_QUOTES ),
			'phone'   => (string) Settings::get( 'fact_phone' ),
			'email'   => (string) Settings::get( 'fact_email' ),
			'address' => (string) Settings::get( 'fact_address' ),
			'hours'   => (string) Settings::get( 'fact_hours' ),
			'shop'    => self::shop(),
		) + ( Settings::get( 'fact_opening' ) ? array( 'opening' => Settings::get( 'fact_opening' ) ) : array() );
	}

	/**
	 * Address of the shop.
	 *
	 * @return string
	 */
	private static function shop() {
		return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'shop' ) : self::ambikly_page( 'shop' );
	}

	/**
	 * Address of a page of Ambikly, which keeps an ID or a slug.
	 *
	 * @param string $name shop or cart.
	 * @return string
	 */
	public static function ambikly_page( $name ) {
		$pages = shortcode_exists( 'ambikly_shop' ) ? get_option( 'ambikly_settings_pages' ) : null;
		$value = is_array( $pages ) && ! empty( $pages[ $name ] ) ? $pages[ $name ] : '';
		$page  = $value ? ( is_numeric( $value ) ? get_post( (int) $value ) : get_page_by_path( (string) $value ) ) : null;

		return $page && 'publish' === $page->post_status ? (string) get_permalink( $page ) : '';
	}

	/**
	 * @param mixed $input
	 * @return string[]
	 */
	public static function clean_facts( $input ) {
		$facts = array();

		foreach ( self::FACTS as $name ) {
			$value = is_array( $input ) && isset( $input[ $name ] ) && is_scalar( $input[ $name ] ) ? (string) $input[ $name ] : '';

			if ( 'shop' === $name ) {
				$facts[ $name ] = esc_url_raw( $value, array( 'http', 'https' ) );
			} else {
				$facts[ $name ] = mb_substr( in_array( $name, array( 'address', 'hours' ), true ) ? Text::lines( $value ) : Text::line( $value ), 0, 300 );
			}
		}

		// Only once somebody has set the hours day by day. The free text stays beside it, for the way back.
		$opening = Hours::clean( is_array( $input ) && isset( $input['opening'] ) ? $input['opening'] : null );

		return $facts + ( $opening ? array( 'opening' => $opening ) : array() );
	}

	/**
	 * Facts as they stand in a text. A missing one shows nothing on the live site.
	 *
	 * @param array $site
	 * @return string[]
	 */
	public static function facts( $site ) {
		$facts = $site['facts'];

		if ( '' === $facts['name'] ) {
			$facts['name'] = $site['title'];
		}
		if ( empty( $facts['shop'] ) ) {
			// The shop may be younger than the website.
			// Not from default_facts(): the preview asks this for the name of the site.
			$facts['shop'] = self::shop();
		}

		return Hours::told( $facts );
	}

	/**
	 * Nothing is cut off silently: whoever sends more than there is room for is told.
	 *
	 * @param array $input
	 * @return \WP_Error|null
	 */
	private static function too_many( $input ) {
		$pages = isset( $input['pages'] ) && is_array( $input['pages'] ) ? $input['pages'] : array();

		if ( count( $pages ) > self::MOST_PAGES ) {
			/* translators: %d: number */
			return new \WP_Error( 'too_many', sprintf( __( 'A website in the studio can have up to %d pages.', 'mantrabrain-starter-sites' ), self::MOST_PAGES ), array( 'status' => 400 ) );
		}

		foreach ( $pages as $page ) {
			if ( isset( $page['sections'] ) && is_array( $page['sections'] ) && count( $page['sections'] ) > self::MOST_SECTIONS ) {
				/* translators: %d: number */
				return new \WP_Error( 'too_many', sprintf( __( 'A page can have up to %d sections.', 'mantrabrain-starter-sites' ), self::MOST_SECTIONS ), array( 'status' => 400 ) );
			}
		}

		return null;
	}

	/**
	 * Check a whole document. Unknown sections stay as they are stored, so that nothing is lost while a plugin is off.
	 *
	 * @param array $input
	 * @param array $old   The stored document.
	 * @return array
	 */
	public static function clean( $input, $old = array() ) {
		$site = array(
			'id'      => isset( $old['id'] ) ? $old['id'] : strtolower( wp_generate_password( 10, false ) ),
			'rev'     => isset( $old['rev'] ) ? $old['rev'] : 0,
			'title'   => Text::line( isset( $input['title'] ) ? $input['title'] : '' ),
			'scope'   => isset( $input['scope'] ) && 'page' === $input['scope'] ? 'page' : 'site',
			'type'    => sanitize_text_field( isset( $input['type'] ) ? $input['type'] : '' ),
			'facts'   => self::clean_facts( isset( $input['facts'] ) ? $input['facts'] : array() ),
			'styles'  => Styles::clean( isset( $input['styles'] ) ? $input['styles'] : array() ),
			'frame'   => isset( $input['frame'] ) ? ( 'theme' === $input['frame'] ? 'theme' : 'own' ) : 'own',
			'header'  => Frame::clean( 'header', isset( $input['header'] ) ? $input['header'] : null, isset( $old['header'] ) ? $old['header'] : null ),
			'footer'  => Frame::clean( 'footer', isset( $input['footer'] ) ? $input['footer'] : null, isset( $old['footer'] ) ? $old['footer'] : null ),
			'articles' => \Mantrio\News\Article::clean( isset( $input['articles'] ) ? $input['articles'] : array() ),
			'announce' => Announce::clean( isset( $input['announce'] ) ? $input['announce'] : null, isset( $old['announce'] ) ? $old['announce'] : null ),
			'parts'   => Parts::clean( isset( $input['parts'] ) ? $input['parts'] : array(), isset( $old['parts'] ) ? $old['parts'] : array() ),
			'areas'   => array(),
			'menu'    => Menu::clean( isset( $input['menu'] ) ? $input['menu'] : array() ),
			'pages'   => array(),
			'status'  => isset( $old['status'] ) ? $old['status'] : 'draft',
			'record'  => isset( $old['record'] ) ? $old['record'] : '',
			// Revision that visitors see. 0 when the studio is ahead of it.
			'launched' => isset( $old['launched'] ) ? (int) $old['launched'] : 0,
			'source'  => isset( $old['source'] ) ? $old['source'] : ( isset( $input['source'] ) ? sanitize_text_field( $input['source'] ) : '' ),
			'brief'   => Text::lines( isset( $input['brief'] ) ? $input['brief'] : '' ),
			'created' => isset( $old['created'] ) ? $old['created'] : time(),
			'updated' => time(),
			'user'    => isset( $old['user'] ) ? $old['user'] : get_current_user_id(),
		);

		// Only when it is not that of WordPress.
		$language = Language::clean( isset( $input['language'] ) ? $input['language'] : '' );
		$site    += $language ? array( 'language' => $language ) : array();

		// The buttons at the bottom of phones, once somebody has asked for them.
		$bar   = Bar::clean( isset( $input[ Bar::PART ] ) ? $input[ Bar::PART ] : null );
		$site += $bar ? array( Bar::PART => $bar ) : array();

		// With one page only, the menu leads to its sections by itself. Websites from before do not have this.
		$site += ! empty( $input['auto_menu'] ) && 'site' === $site['scope'] ? array( 'auto_menu' => true ) : array();

		if ( '' === $site['title'] ) {
			$site['title'] = $site['facts']['name'] ? $site['facts']['name'] : __( 'My website', 'mantrabrain-starter-sites' );
		}

		$site['areas'] = Parts::rules( isset( $input['areas'] ) ? $input['areas'] : array(), $site['parts'] );

		$before = array();
		foreach ( isset( $old['pages'] ) ? $old['pages'] : array() as $page ) {
			$before[ $page['id'] ] = $page;
		}

		$ids   = array();
		$slugs = array();
		$home  = false;

		foreach ( array_slice( isset( $input['pages'] ) && is_array( $input['pages'] ) ? $input['pages'] : array(), 0, self::MOST_PAGES ) as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$id    = self::clean_id( isset( $row['id'] ) ? $row['id'] : '', $ids );
			$title = Text::line( isset( $row['title'] ) ? $row['title'] : '' );
			$title = '' === $title ? __( 'New page', 'mantrabrain-starter-sites' ) : $title;
			$slug  = sanitize_title( ! empty( $row['slug'] ) && is_string( $row['slug'] ) ? $row['slug'] : $title );
			$slug  = $slug ? $slug : $id;
			for ( $i = 2, $base = $slug; isset( $slugs[ $slug ] ); $i++ ) {
				$slug = $base . '-' . $i;
			}
			$slugs[ $slug ] = true;

			$stored = isset( $before[ $id ] ) ? $before[ $id ] : array();
			$page   = array(
				'id'       => $id,
				'title'    => $title,
				'slug'     => $slug,
				'home'     => ! $home && ! empty( $row['home'] ),
				'menu'     => ! empty( $row['menu'] ),
				'seo'      => array(
					'title'       => mb_substr( Text::line( isset( $row['seo']['title'] ) ? $row['seo']['title'] : '' ), 0, 200 ),
					'description' => mb_substr( Text::line( isset( $row['seo']['description'] ) ? $row['seo']['description'] : '' ), 0, 400 ),
					'hide'        => ! empty( $row['seo']['hide'] ),
					'image'       => self::share_photo( isset( $row['seo']['image'] ) ? $row['seo']['image'] : '' ),
				),
				'sections' => array(),
				// Only the launch writes these.
				'post_id'  => isset( $stored['post_id'] ) ? $stored['post_id'] : 0,
				'hash'     => isset( $stored['hash'] ) ? $stored['hash'] : '',
				// The page of this site it was made from, see src/Move.
				'from'     => isset( $stored['from'] ) ? $stored['from'] : ( isset( $row['from'] ) && ! $stored ? absint( $row['from'] ) : 0 ),
			) + Parts::choice( $row, $site['parts'] );
			$home   = $home || $page['home'];
			$known  = array();
			$own    = Language::clean( isset( $row['language'] ) ? $row['language'] : '' );
			$page  += $own ? array( 'language' => $own ) : array();

			foreach ( array_slice( isset( $row['sections'] ) && is_array( $row['sections'] ) ? $row['sections'] : array(), 0, self::MOST_SECTIONS ) as $item ) {
				$slug    = isset( $item['section'] ) ? sanitize_key( $item['section'] ) : '';
				$section = Library::get( $slug );

				if ( ! $section ) {
					foreach ( isset( $stored['sections'] ) ? $stored['sections'] : array() as $was ) {
						if ( isset( $item['id'] ) && $was['id'] === $item['id'] ) {
							$page['sections'][] = $was;
						}
					}
					continue;
				}

				$new = array(
					'id'      => self::clean_id( isset( $item['id'] ) ? $item['id'] : '', $known ),
					'section' => $slug,
					'data'    => Library::clean_data( isset( $item['data'] ) ? $item['data'] : array(), $section['fields'], ! isset( $item['data'] ) || ! empty( $item['fill'] ) ),
					'design'  => Library::clean_design( isset( $item['design'] ) ? $item['design'] : array(), $section ),
					'sample'  => ! empty( $item['sample'] ),
				);

				// One section on several pages. The studio keeps them the same, except for the fields a page has for itself.
				if ( ! empty( $item['twin'] ) && is_string( $item['twin'] ) && preg_match( '/^[a-z0-9]{1,40}$/', $item['twin'] ) ) {
					$new['twin'] = $item['twin'];
					$own         = array_values( array_intersect( array_keys( $section['fields'] ), isset( $item['own'] ) && is_array( $item['own'] ) ? array_filter( $item['own'], 'is_string' ) : array() ) );

					// A photo of its own has its own point that stays in view, too.
					$own = array_values(
						array_filter(
							array_keys( $section['fields'] ),
							static function ( $name ) use ( $own, $section ) {
								$field = $section['fields'][ $name ];

								return in_array( 'spot' === $field['type'] ? $field['of'] : $name, $own, true );
							}
						)
					);

					if ( $own ) {
						$new['own'] = $own;
					}
				}

				$page['sections'][] = $new;
			}

			// Two places with one name on a page: the first one keeps it.
			$places = array();
			foreach ( $page['sections'] as $i => $item ) {
				$place = isset( $item['design']['anchor'] ) ? $item['design']['anchor'] : '';
				if ( '' !== $place && isset( $places[ $place ] ) ) {
					unset( $page['sections'][ $i ]['design']['anchor'] );
				}
				$places[ $place ] = true;
			}

			$site['pages'][] = $page;
		}

		if ( ! $site['pages'] ) {
			$site['pages'][] = array( 'id' => 'home', 'title' => __( 'Home', 'mantrabrain-starter-sites' ), 'slug' => 'home', 'home' => true, 'menu' => true, 'seo' => array( 'title' => '', 'description' => '' ), 'sections' => array(), 'post_id' => 0, 'hash' => '' );
		} elseif ( ! $home && 'site' === $site['scope'] ) {
			$site['pages'][0]['home'] = true;
		}

		// The button of a new header needs a place to go.
		if ( empty( $input['header'] ) && ! array_intersect( array( 'contact' ), array_merge( array_column( $site['pages'], 'id' ), array_column( $site['pages'], 'slug' ) ) ) ) {
			$site['header']['data']['button_url'] = 'mailto:{email}';
		}

		// An older copy, from an open window or a file, may still hold what a customer has taken back.
		return Places::settle( \Mantrio\Forms\Reviews::clean( $site ), $old );
	}

	/**
	 * @param mixed $id
	 * @param array $used
	 * @return string
	 */
	private static function clean_id( $id, &$used ) {
		$id = is_string( $id ) ? substr( preg_replace( '/[^a-z0-9-]/', '', $id ), 0, 40 ) : '';

		while ( '' === $id || isset( $used[ $id ] ) ) {
			$id = strtolower( wp_generate_password( 8, false ) );
		}
		$used[ $id ] = true;

		return $id;
	}

	/**
	 * Start a website.
	 *
	 * @param array $input
	 * @return array|\WP_Error
	 */
	public static function create( $input ) {
		$many = self::too_many( $input );

		if ( $many ) {
			return $many;
		}

		// New websites have a rhythm, see Design\Rhythm. Whoever stores a copy of an older one says that it has none.
		$input['styles'] = ( isset( $input['styles'] ) && is_array( $input['styles'] ) ? $input['styles'] : array() ) + array( 'rhythm' => 'steps' );

		$site = self::keep_css( self::clean( $input ), array() );

		// Whoever brings a header along has chosen its words.
		if ( empty( $input['header'] ) ) {
			$site = Language::greet( $site );
		}

		if ( ! self::write( $site ) ) {
			return Settings::not_stored();
		}

		\Mantrio\Lists\Lists::expect( $site );

		return $site;
	}

	/**
	 * Save changes from the studio.
	 *
	 * @param string $id
	 * @param array  $input
	 * @param int    $rev Revision the changes are based on.
	 * @return array|\WP_Error
	 */
	public static function save( $id, $input, $rev ) {
		return Settings::alone(
			array( self::ITEM . $id, Versions::OPTION . $id ),
			static function () use ( $id, $input, $rev ) {
				return self::save_alone( $id, $input, $rev );
			}
		);
	}

	/**
	 * Picture that networks show, from the media library or of the plugin.
	 *
	 * @param mixed $photo
	 * @return int|string
	 */
	private static function share_photo( $photo ) {
		if ( is_numeric( $photo ) ) {
			return absint( $photo ) ? absint( $photo ) : '';
		}

		return is_string( $photo ) && isset( Photos::all()[ $photo ] ) ? $photo : '';
	}

	/**
	 * Keep changes that are not saved yet beside the website.
	 *
	 * @param string $id
	 * @param array  $input
	 * @param int    $rev
	 * @return true|\WP_Error
	 */
	public static function draft( $id, $input, $rev, $win = '' ) {
		$old  = self::get( $id );
		$many = self::too_many( $input );

		if ( ! $old || $many ) {
			return $many ? $many : new \WP_Error( 'no_site', __( 'This website is not here any more.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
		}

		return Drafts::put( self::keep_css( self::clean( $input, $old ), $old ), $rev, $win ) ? true : Settings::not_stored();
	}

	/**
	 * Change what is stored of a website right now, for a launch that began with an earlier state of it.
	 *
	 * @param string   $id
	 * @param callable $change Gets the document and returns it.
	 */
	public static function update( $id, $change ) {
		Settings::alone(
			array( self::ITEM . $id ),
			static function () use ( $id, $change ) {
				$site = self::get( $id );

				// Somebody may have deleted it in the meantime.
				if ( $site ) {
					self::write( call_user_func( $change, $site ) );
				}
			}
		);
	}

	/**
	 * @param string $id
	 * @param array  $input
	 * @param int    $rev
	 * @return array|\WP_Error
	 */
	private static function save_alone( $id, $input, $rev ) {
		$old = self::get( $id );

		if ( ! $old ) {
			return new \WP_Error( 'no_site', __( 'This website is not here any more.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
		}

		if ( (int) $rev !== (int) $old['rev'] ) {
			return new \WP_Error( 'conflict', __( 'This website was changed in another window.', 'mantrabrain-starter-sites' ), array( 'status' => 409, 'rev' => $old['rev'] ) );
		}

		$many = self::too_many( $input );

		if ( $many ) {
			return $many;
		}

		$site = self::keep_css( self::clean( $input, $old ), $old );
		Versions::keep( $old, $site );
		$site['rev']++;

		return self::write( $site ) ? $site : Settings::not_stored();
	}

	/**
	 * Only people who may change the CSS of the site change that of a website. Others keep what is there.
	 *
	 * @param array $site
	 * @param array $old
	 * @return array
	 */
	private static function keep_css( $site, $old ) {
		if ( ! Access::css() ) {
			unset( $site['styles']['css'] );
			if ( isset( $old['styles']['css'] ) ) {
				$site['styles']['css'] = $old['styles']['css'];
			}
		}

		return $site;
	}

	/**
	 * Store a document and its short entry.
	 *
	 * @param array $site
	 * @return bool Whether the database has taken it.
	 */
	public static function write( $site ) {
		if ( ! Settings::put( self::ITEM . $site['id'], $site ) ) {
			return false;
		}

		$live = array_filter( wp_list_pluck( $site['pages'], 'post_id' ) );
		$item = array(
			'id'      => $site['id'],
			'title'   => $site['title'],
			'scope'   => $site['scope'],
			'type'    => $site['type'],
			'status'  => $site['status'],
			'pages'   => count( $site['pages'] ),
			'live'    => count( $live ),
			'posts'   => array_filter( array_column( $site['pages'], 'post_id', 'id' ) ),
			'colors'  => array( $site['styles']['colors']['primary'], $site['styles']['colors']['ink'], $site['styles']['colors']['soft'] ),
			'updated' => $site['updated'],
			'record'  => $site['record'],
		);

		Settings::alone(
			array( self::INDEX ),
			static function () use ( $item ) {
				update_option( self::INDEX, array( $item['id'] => $item ) + self::all(), false );
			}
		);

		return true;
	}

	/**
	 * For the screens, which also say whether visitors can see it.
	 *
	 * @return array[]
	 */
	public static function for_screen() {
		$list = self::all();
		$ids  = array();

		foreach ( $list as $item ) {
			$ids = array_merge( $ids, isset( $item['posts'] ) ? array_values( (array) $item['posts'] ) : array() );
		}
		if ( $ids ) {
			_prime_post_caches( $ids, false, false );
		}

		foreach ( $list as $id => $item ) {
			$list[ $id ]['public'] = in_array( 'publish', array_map( 'get_post_status', isset( $item['posts'] ) ? (array) $item['posts'] : array() ), true );
		}

		return array_values( $list );
	}

	/**
	 * Remove a website from the studio. Launched pages stay.
	 *
	 * @param string $id
	 */
	public static function delete( $id ) {
		Settings::alone(
			array( self::INDEX, self::ITEM . $id ),
			static function () use ( $id ) {
				$list = self::all();

				if ( isset( $list[ $id ] ) ) {
					unset( $list[ $id ] );
					update_option( self::INDEX, $list, false );
					delete_option( self::ITEM . $id );
					Versions::forget( $id );
					Drafts::forget( $id );
					Share::forget( $id );
					\Mantrio\Agent\Journal::forget( $id );
				}
			}
		);
	}

	/**
	 * @param array $site
	 * @return array
	 */
	public static function duplicate( $site ) {
		/* translators: %s: name of a website */
		$site['title']   = sprintf( __( '%s (copy)', 'mantrabrain-starter-sites' ), $site['title'] );
		$site['styles'] += array( 'rhythm' => 'even' );

		return self::create( $site );
	}

	/**
	 * Document made from a kit.
	 *
	 * @param array $kit    From the registry.
	 * @param array $facts
	 * @param array $styles Empty for those of the kit.
	 * @return array Not stored yet.
	 */
	public static function from_kit( $kit, $facts = array(), $styles = array() ) {
		$facts = self::clean_facts( $facts );

		if ( is_array( $styles ) && ! Access::css() ) {
			unset( $styles['css'] );
		}

		if ( ! $facts['shop'] ) {
			$facts['shop'] = self::default_facts()['shop'];
		}

		$site = self::clean(
			array(
				'title'  => $facts['name'] ? $facts['name'] : $kit['title'],
				'scope'  => isset( $kit['scope'] ) ? $kit['scope'] : 'site',
				'type'   => $kit['type'],
				'source' => $kit['id'],
				'facts'  => $facts,
				'styles' => array( 'rhythm' => 'steps' ) + (array) ( $styles ? $styles : $kit['styles'] ),
				'frame'  => isset( $kit['frame'] ) ? $kit['frame'] : 'own',
				'header' => isset( $kit['header'] ) ? $kit['header'] : null,
				'footer' => isset( $kit['footer'] ) ? $kit['footer'] : null,
				'auto_menu' => true,
				'pages'  => array_map(
					static function ( $page ) {
						foreach ( $page['sections'] as $i => $item ) {
							$page['sections'][ $i ]['fill'] = true;
						}
						return $page;
					},
					$kit['pages']
				),
			)
		);

		$all = (string) wp_json_encode( $site['pages'] );

		if ( isset( $site['header']['data']['cart'] ) && false === strpos( $all, '"section":"shop-' ) && false === strpos( $all, '{shop}' ) && false === strpos( (string) wp_json_encode( $site['header'] ), '{shop}' ) ) {
			// A newspaper has no cart, even when there is a shop plugin on the site. The first shop section switches it on.
			$site['header']['data']['cart'] = false;
		}

		return self::mend_links( $site );
	}

	/**
	 * The examples of a section may point to a page this website does not have. "Contact" then leads to the page with the
	 * contact section, and other links go away with their button.
	 *
	 * @param array $site
	 * @return array
	 */
	private static function mend_links( $site ) {
		$known   = array_merge( wp_list_pluck( $site['pages'], 'id' ), wp_list_pluck( $site['pages'], 'slug' ) );
		$contact = '';

		foreach ( $site['pages'] as $page ) {
			foreach ( $page['sections'] as $item ) {
				if ( 0 === strpos( $item['section'], 'contact' ) && ( ! $contact || ! $page['home'] ) ) {
					// On the front page itself a link to the page would lead nowhere.
					$contact = $page['home'] && 'site' === $site['scope'] ? 'section:' . $item['id'] . '@' . $page['id'] : 'page:' . $page['id'];
				}
			}
		}

		array_walk_recursive(
			$site,
			static function ( &$value ) use ( $known, $contact ) {
				if ( is_string( $value ) && preg_match( '/^page:([\w-]+)$/', $value, $m ) && ! in_array( $m[1], $known, true ) ) {
					$value = 'contact' === $m[1] ? $contact : '';
				}
			}
		);

		return Places::settle( $site );
	}
}
