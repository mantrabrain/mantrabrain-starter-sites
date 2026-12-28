<?php
/**
 * Turns the document of a website into real pages, a menu and a front page.
 *
 * @package Mantrio
 */

namespace Mantrio\Builder;

use Mantrio\Core\History;
use Mantrio\Core\Settings;
use Mantrio\Design\Styles;
use Mantrio\Import\Backup;
use Mantrio\Import\Content;
use Mantrio\Lists\Lists;
use Mantrio\Move\Takeover;
use Mantrio\Patterns\Library;
use Mantrio\Patterns\Older;

defined( 'ABSPATH' ) || exit;

/**
 * Composer class.
 */
final class Composer {

	const BEFORE = 'mantrio_before_';
	const MAKING = '_mantrio_making';
	const FIELDS = array( 'post_title', 'post_name', 'post_content', 'post_status' );

	/**
	 * Names of all photos of the plugin that the pages use.
	 *
	 * @param array[] $pages
	 * @return string[]
	 */
	public static function photos( $pages ) {
		$names = array();

		foreach ( $pages as $page ) {
			foreach ( $page['sections'] as $item ) {
				$section = Library::get( $item['section'] );

				if ( isset( $item['design']['bg']['photo'] ) && is_string( $item['design']['bg']['photo'] ) && '' !== $item['design']['bg']['photo'] ) {
					$names[] = $item['design']['bg']['photo'];
				}

				if ( $section ) {
					self::collect( isset( $item['data'] ) ? $item['data'] : array(), $section['fields'], $names );
				}
			}
		}

		return array_values( array_unique( $names ) );
	}

	/**
	 * @param array    $data
	 * @param array    $fields
	 * @param string[] $names
	 */
	private static function collect( $data, $fields, &$names ) {
		foreach ( $fields as $name => $field ) {
			$value = isset( $data[ $name ] ) ? $data[ $name ] : '';

			if ( 'photo' === $field['type'] && is_string( $value ) && '' !== $value ) {
				$names[] = $value;
			} elseif ( 'items' === $field['type'] && is_array( $value ) ) {
				foreach ( $value as $item ) {
					self::collect( $item, $field['fields'], $names );
				}
			}
		}
	}

	/**
	 * Content of a page as native blocks.
	 *
	 * @param array $site  Document.
	 * @param array $page
	 * @param array $links page name => address.
	 * @return string
	 */
	public static function content( $site, $page, $links ) {
		$html = '';

		foreach ( \Mantrio\Forms\Reviews::clean( $page )['sections'] as $item ) {
			$html .= Library::render(
				$item['section'],
				$item['data'],
				$item['design'],
				array(
					'facts'  => Sites::facts( $site ),
					'links'  => $links,
					'styles' => $site['styles'],
					'here'   => (string) $page['id'],
				)
			);
		}

		// A page that starts without an opening, for example with a list, still has one main heading. A front page of a newspaper
		// has the name of the paper, which its template adds, and not that of a category.
		$first = isset( $page['sections'][0]['section'] ) ? $page['sections'][0]['section'] : '';

		if ( false === strpos( $html, '<h1' ) && ! ( 'own' === $site['frame'] && ! empty( $page['home'] ) && 0 === strpos( $first, 'news-' ) ) ) {
			$html = (string) preg_replace( '/<!-- wp:heading \{(?!\})((?:(?!-->).)*)\} -->(\s*)<h2\b(.*?)<\/h2>/s', '<!-- wp:heading {"level":1,$1} -->$2<h1$3</h1>', $html, 1 );
		}

		return trim( Older::adapt( $html ) );
	}

	/**
	 * Whether a launched page was changed in the block editor since.
	 *
	 * @param array $page
	 * @return bool
	 */
	public static function is_changed( $page ) {
		$post = $page['post_id'] ? get_post( $page['post_id'] ) : null;

		return $post && 'trash' !== $post->post_status && $page['hash'] && md5( $post->post_content ) !== $page['hash'];
	}

	/**
	 * @param array $page
	 * @return bool
	 */
	public static function is_there( $page ) {
		$post = $page['post_id'] ? get_post( $page['post_id'] ) : null;

		return $post && 'page' === $post->post_type && 'trash' !== $post->post_status;
	}

	/**
	 * What the launch will do, for the last look before it.
	 *
	 * @param array $site
	 * @return array
	 */
	public static function plan( $site ) {
		$pages = array();
		$moves = self::moves( $site );

		foreach ( $site['pages'] as $page ) {
			$there   = self::is_there( $page );
			$old     = ! $there || Takeover::is_next( $page ) ? Takeover::old( $page ) : null;
			$pages[] = array(
				'id'     => $page['id'],
				'title'  => $page['title'],
				'action' => $old && current_user_can( 'edit_post', $old->ID ) ? 'replace' : ( ! $there ? 'new' : ( self::is_changed( $page ) ? 'changed' : 'update' ) ),
				// The page is a draft or lives beside the old one, which visitors still see.
				'beside' => $there && ! $old && Takeover::old( $page ) && (int) $page['post_id'] !== (int) $page['from'] && 'publish' === get_post_status( $page['from'] ),
				'edit'   => $there ? get_edit_post_link( $page['post_id'], 'raw' ) : '',
				'url'    => $there ? get_permalink( $page['post_id'] ) : '',
				// Its new address, and whether the old one will lead there.
				'moves'  => $there && isset( $moves[ $page['post_id'] ] ) ? $moves[ $page['post_id'] ] : null,
			);
		}

		$front = (int) get_option( 'page_on_front' );

		return array(
			'pages'       => $pages,
			'lists'       => Lists::plan( $site ),
			'can_front'   => current_user_can( 'manage_options' ),
			'mail'        => \Mantrio\Forms\Messages::may_read() ? \Mantrio\Forms\Form::receivers( array() )[0] : '',
			'can_menu'    => current_user_can( 'edit_theme_options' ),
			'can_publish' => current_user_can( 'publish_pages' ),
			'front_same'  => self::is_front( $site, $front ),
			'named'       => $site['facts']['name'] === wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES ),
			'front_now'   => 'page' === get_option( 'show_on_front' ) && $front ? get_the_title( $front ) : __( 'Your latest posts', 'mantrabrain-starter-sites' ),
			'menu_spot'   => self::menu_spot_label(),
			'block_theme' => wp_is_block_theme(),
			'menu_fixed'  => wp_is_block_theme() && self::has_fixed_navigation(),
			'relaunch'    => 'live' === $site['status'],
		);
	}

	/**
	 * Public pages whose address the launch would change.
	 *
	 * @param array $site
	 * @return array[] Id => address (without the site) and leads.
	 */
	private static function moves( $site ) {
		$wished = array();
		$taken  = array();
		$moves  = array();

		foreach ( $site['pages'] as $page ) {
			if ( ! self::is_there( $page ) ) {
				$taken[] = '0/' . $page['slug'];
			} elseif ( '' !== $page['hash'] && current_user_can( 'edit_post', $page['post_id'] ) ) {
				$wished[ $page['post_id'] ] = self::name_of( $page, get_post( $page['post_id'] ) );
			}
		}

		$names = Addresses::names( $wished );

		foreach ( $names as $id => $name ) {
			$taken[] = get_post( $id )->post_parent . '/' . $name;
		}

		foreach ( $names as $id => $name ) {
			$old = Addresses::of( $id );

			if ( '' !== $old && ( 'page' !== get_option( 'show_on_front' ) || (int) get_option( 'page_on_front' ) !== $id ) ) {
				$post         = get_post( $id );
				$moves[ $id ] = array(
					'address' => '/' . rawurldecode( ltrim( dirname( $old ) . '/', './' ) . $name ),
					'leads'   => ! in_array( $post->post_parent . '/' . $post->post_name, $taken, true ),
				);
			}
		}

		return $moves;
	}

	/**
	 * The name in the address of a page that is there already.
	 *
	 * @param array    $page
	 * @param \WP_Post $post
	 * @return string
	 */
	private static function name_of( $page, $post ) {
		// A page in the place of an old one keeps its address. And two pages below different ones may share a name; the studio has
		// given one of them a number.
		return Takeover::is_next( $page ) || ( ! empty( $page['from'] ) && preg_match( '/^' . preg_quote( $post->post_name, '/' ) . '-\d+$/', $page['slug'] ) ) ? $post->post_name : $page['slug'];
	}

	/**
	 * Give the pages their new addresses before anything links to them. All at once, so that two can swap their names.
	 *
	 * @param array    $site
	 * @param array    $job
	 * @param string[] $overwrite
	 * @return \WP_Error|null
	 */
	private static function rename( $site, $job, $overwrite ) {
		$wished = array();

		foreach ( $site['pages'] as $page ) {
			// The rest is as in make_pages(): new pages have their name, and what may not be touched stays.
			if ( '' !== $page['hash'] && self::is_there( $page ) && user_can( $job['user'], 'edit_post', $page['post_id'] ) && ( ! self::is_changed( $page ) || in_array( $page['id'], $overwrite, true ) ) ) {
				$wished[ $page['post_id'] ] = self::name_of( $page, get_post( $page['post_id'] ) );
			}
		}

		$names = Addresses::names( $wished );

		foreach ( $site['pages'] as $page ) {
			if ( isset( $names[ $page['post_id'] ] ) && ! self::remember( $job['record'], get_post( $page['post_id'] ), $page['hash'] ) ) {
				return self::no_copy();
			}
		}

		return $names ? Addresses::rename( $names ) : null;
	}

	/**
	 * Without a copy there is no way back, so the page is not touched.
	 *
	 * @return \WP_Error
	 */
	private static function no_copy() {
		return new \WP_Error( 'no_copy', __( 'The database of your site did not take the copy of a page, so the launch stopped before changing that page. The database may be full; ask your host.', 'mantrabrain-starter-sites' ) );
	}

	/**
	 * Whether the home page is, or takes the place of, the page that is the front page already.
	 *
	 * @param array $site
	 * @param int   $front
	 * @return bool
	 */
	private static function is_front( $site, $front ) {
		if ( ! $front || 'page' !== get_option( 'show_on_front' ) ) {
			return false;
		}

		foreach ( $site['pages'] as $page ) {
			if ( ! empty( $page['home'] ) ) {
				$old = self::is_there( $page ) ? null : Takeover::old( $page );

				return $front === (int) ( $old ? $old->ID : $page['post_id'] );
			}
		}

		return false;
	}

	/**
	 * Step of the job: make or update the pages, then the menu and the front page.
	 *
	 * First all pages are made empty, so that every link between them has an address.
	 *
	 * @param array $job
	 * @param float $until
	 * @return bool|\WP_Error
	 */
	public static function make_pages( &$job, $until ) {
		$args = $job['args'];
		$site = Sites::get( isset( $args['project'] ) ? $args['project'] : '' );

		if ( ! $site ) {
			return new \WP_Error( 'no_site', __( 'This website is not here any more.', 'mantrabrain-starter-sites' ) );
		}

		$record       = $job['record'];
		$status       = ! empty( $args['publish'] ) && user_can( $job['user'], 'publish_pages' ) ? 'publish' : 'draft';
		$overwrite    = isset( $args['overwrite'] ) ? (array) $args['overwrite'] : array();
		$job['total'] = 2 * count( $site['pages'] ) + 1;
		$state        = array_merge( array( 'made' => 0, 'filled' => 0, 'rev' => (int) $site['rev'] ), $job['state'] );

		// Whoever may not change the design of the site leaves it as it is, also when it is used everywhere.
		$may_design = user_can( $job['user'], 'edit_theme_options' );
		$now        = get_option( Styles::OPTION );
		$is_shared  = is_array( $now ) && ! empty( $now['whole_site'] );
		$everywhere = $may_design && ! empty( $args['whole_site'] );

		if ( 0 === $state['made'] ) {
			if ( $may_design || ! $is_shared ) {
				// Undo has to know the styles from before, and new pages need the new ones.
				update_option( Styles::OPTION, array_merge( $site['styles'], array( 'whole_site' => $everywhere ) ), true );
			} elseif ( Styles::clean( $now ) !== Styles::clean( array_merge( $site['styles'], array( 'whole_site' => true ) ) ) ) {
				$job['notes'][] = __( 'The colors and fonts of the whole site stay as they are. An administrator can change them with a launch.', 'mantrabrain-starter-sites' );
			}
		}

		// Lists that are only samples so far, before the pages that show them.
		if ( ! Lists::launch( $site, $job, $until ) ) {
			return false;
		}

		// Pages brought from another builder: only a public page takes the place of the old one.
		$replace = 'publish' === $status && ! empty( $args['replace'] );

		for ( ; $state['made'] < count( $site['pages'] ); $state['made']++ ) {
			$page = $site['pages'][ $state['made'] ];
			$old  = $replace && ! self::is_there( $page ) ? Takeover::old( $page ) : null;

			if ( $old && user_can( $job['user'], 'edit_post', $old->ID ) ) {
				$page['post_id']                 = $old->ID;
				$page['hash']                    = '';
				$site['pages'][ $state['made'] ] = $page;
				self::note( $site['id'], $page['id'], array( 'post_id' => $old->ID, 'hash' => '' ) );
			}

			if ( ! $replace && Takeover::is_next( $page ) ) {
				// A launch that was stopped wanted to take the place of the old page. This one leaves it alone.
				$page['post_id'] = 0;
			}

			if ( ! self::is_there( $page ) ) {
				// The server may die right after a page is made. The next step finds it by this mark, and does not make a second one.
				$mark = $record . ':' . $page['id'];
				$half = get_posts( array( 'post_type' => 'page', 'post_status' => 'draft', 'posts_per_page' => 1, 'fields' => 'ids', 'no_found_rows' => true, 'meta_key' => self::MAKING, 'meta_value' => $mark ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
				$id   = $half ? $half[0] : wp_insert_post(
					wp_slash(
						array(
							'post_type'   => 'page',
							'post_title'  => $page['title'],
							'post_name'   => $page['slug'],
							'post_status' => 'draft',
							'post_author' => $job['user'],
							'meta_input'  => array( self::MAKING => $mark ),
						)
					),
					true
				);

				if ( is_wp_error( $id ) ) {
					return $id;
				}

				// A draft has no address of its own yet; the slug makes sure the links are right from the start.
				Canvas::apply( $id );
				$site['pages'][ $state['made'] ]['post_id'] = $id;
				$site['pages'][ $state['made'] ]['hash']    = '';
				$job['counts']['page']                      = isset( $job['counts']['page'] ) ? $job['counts']['page'] + 1 : 1;
				self::note( $site['id'], $page['id'], array( 'post_id' => $id, 'hash' => '' ) );
				delete_post_meta( $id, self::MAKING );
			}

			$job['done']  = $state['made'] + 1;
			$job['state'] = array_merge( $state, array( 'made' => $state['made'] + 1 ) );

			if ( microtime( true ) > $until ) {
				return false;
			}
		}

		$error = self::rename( $site, $job, $overwrite );

		if ( $error ) {
			return $error;
		}

		$front = ! empty( $args['front'] ) && user_can( $job['user'], 'manage_options' );
		$links = self::links( $site, $front, 'publish' === $status );
		Lists::look_ahead( $site, $links );

		for ( ; $state['filled'] < count( $site['pages'] ); $state['filled']++ ) {
			$i    = $state['filled'];
			$page = $site['pages'][ $i ];
			$post = $page['post_id'] ? get_post( $page['post_id'] ) : null;
			$take = $post && Takeover::is_next( $page );
			$new  = '' === $page['hash'] && ! $take;

			if ( ! $post ) {
				// Somebody has added it in the studio, or deleted it on the site, while this launch was going on.
				/* translators: %s: title of a page */
				$job['notes'][] = sprintf( __( '"%s" was left out. Launch again to add it.', 'mantrabrain-starter-sites' ), $page['title'] );
			} elseif ( ! user_can( $job['user'], 'edit_post', $post->ID ) ) {
				/* translators: %s: title of a page */
				$job['notes'][] = sprintf( __( '"%s" stays as it is, because your account may not change this page.', 'mantrabrain-starter-sites' ), $page['title'] );
			} elseif ( ! $new && self::is_changed( $page ) && ! in_array( $page['id'], $overwrite, true ) ) {
				/* translators: %s: title of a page */
				$job['notes'][] = sprintf( __( '"%s" was changed in the block editor and stays as it is there.', 'mantrabrain-starter-sites' ), $page['title'] );
			} else {
				if ( ! $new && ! self::remember( $record, $post, $page['hash'], $take ? Takeover::marks( $post->ID ) : array() ) ) {
					return self::no_copy();
				}
				if ( $take ) {
					Takeover::begin( $post->ID );
				}

				// A page for some people only stays that, unless it is to be the front page. The same goes for one made from it.
				$model      = $new && ! empty( $page['from'] ) ? get_post( $page['from'] ) : null;
				$model      = $model ? $model : $post;
				$is_private = 'private' === $model->post_status && ! ( $front && ! empty( $page['home'] ) );
				$password   = $front && ! empty( $page['home'] ) ? $post->post_password : $model->post_password;

				if ( $is_private && 'publish' === $status ) {
					/* translators: %s: title of a page */
					$job['notes'][] = sprintf( __( '"%s" stays private, as it was. You can make it public in the list of pages.', 'mantrabrain-starter-sites' ), $page['title'] );
				}

				// The names of the days are written into the page, and the French have a narrow space before some signs. Without
				// them, and without a language of its own, nothing here depends on a language.
				$tag     = Language::of( $site, $page );
				$content = Language::within(
					'' === $tag && empty( $site['facts']['opening'] ) && false === strpos( ' ' . Language::drawn( $site, $page ) . ' ' . get_bloginfo( 'language' ), ' fr' ) ? '' : Language::drawn( $site, $page ),
					static function () use ( $site, $page, $links ) {
						return self::content( $site, $page, $links );
					},
					'' !== $tag
				);
				$done    = wp_update_post(
					wp_slash(
						array(
							'ID'           => $post->ID,
							'post_title'   => $page['title'],
							'post_name'    => self::name_of( $page, $post ),
							'post_content' => $content,
							// A page that is live already does not go back to a draft.
							'post_status'   => $is_private && 'draft' !== $status ? 'private' : ( in_array( $post->post_status, array( 'publish', 'private' ), true ) ? $post->post_status : $status ),
							'post_password' => $is_private ? '' : $password,
						)
					),
					true
				);

				if ( is_wp_error( $done ) ) {
					return $done;
				}

				// The language lives with the page like these, and goes back with them when the launch is undone.
				self::seo( $post->ID, array( 'language' => Language::of( $site, $page ) ) + $page['seo'], $new );
				$after = get_post( $post->ID );
				if ( ! $new ) {
					self::remember_after( $record, $after );
				}
				$site['pages'][ $i ]['hash'] = md5( $after->post_content );
				$job['counts']['updated']    = isset( $job['counts']['updated'] ) ? $job['counts']['updated'] + ( $new ? 0 : 1 ) : ( $new ? 0 : 1 );
				self::note( $site['id'], $page['id'], array( 'hash' => $site['pages'][ $i ]['hash'] ) );
			}

			$job['done']  = count( $site['pages'] ) + $i + 1;
			$job['state'] = array_merge( $state, array( 'made' => $state['made'], 'filled' => $i + 1 ) );

			if ( microtime( true ) > $until ) {
				return false;
			}
		}

		if ( $front ) {
			foreach ( $site['pages'] as $page ) {
				if ( $page['home'] && 'publish' === get_post_status( $page['post_id'] ) ) {
					update_option( 'show_on_front', 'page' );
					update_option( 'page_on_front', $page['post_id'] );
				}
			}
		}

		if ( ! empty( $args['menu'] ) && 'own' !== $site['frame'] && user_can( $job['user'], 'edit_theme_options' ) ) {
			$note = self::menu( $site, $links );

			if ( $note ) {
				$job['notes'][] = $note;
			}
		}

		if ( 'site' === $site['scope'] && user_can( $job['user'], 'edit_theme_options' ) ) {
			update_option( \Mantrio\News\Types::FACTS, Sites::facts( $site ) );
		}

		if ( ! empty( $args['identity'] ) && user_can( $job['user'], 'manage_options' ) ) {
			$facts = Sites::facts( $site );
			update_option( 'blogname', $facts['name'] );
			if ( '' !== $facts['tagline'] ) {
				update_option( 'blogdescription', $facts['tagline'] );
			}
		}

		if ( $everywhere ) {
			Styles::to_site_editor( array_merge( $site['styles'], array( 'whole_site' => true ) ) );
		}

		Lists::settle( $site, $record );

		if ( ! empty( $args['samples'] ) && user_can( $job['user'], 'edit_posts' ) ) {
			$samples = \Mantrio\News\Article::samples( $job['user'] );

			if ( $samples ) {
				/* translators: %d: number of drafts */
				$job['notes'][] = sprintf( __( '%d sample articles are waiting as drafts under Posts.', 'mantrabrain-starter-sites' ), $samples );
			}
		}

		Frame::save( $site, $may_design ? $everywhere : null );

		// The announcement can stand on the whole site, so it is a matter of those who design it.
		if ( $may_design ) {
			Announce::save( $site, $everywhere );
			Bar::save( $site, $everywhere );
		}

		// Only what the launch knows better. The rest may have been saved in the studio in the meantime.
		Sites::update(
			$site['id'],
			static function ( $now ) use ( $record, $may_design, $everywhere, $is_shared, $state ) {
				$now['styles']['whole_site'] = $may_design ? $everywhere : $is_shared;
				$now['status']               = 'live';
				$now['record']               = $record;
				$is_same                     = (int) $now['rev'] === (int) $state['rev'];
				$now['rev']++;
				$now['launched'] = $is_same ? (int) $now['rev'] : 0;

				return $now;
			}
		);

		return true;
	}

	/**
	 * Write down which post a page of a website has become.
	 *
	 * @param string $site_id
	 * @param string $page_id
	 * @param array  $facts   post_id, hash.
	 */
	private static function note( $site_id, $page_id, $facts ) {
		Sites::update(
			$site_id,
			static function ( $site ) use ( $page_id, $facts ) {
				foreach ( $site['pages'] as $i => $page ) {
					if ( $page['id'] === $page_id ) {
						$site['pages'][ $i ] = array_merge( $page, $facts );
					}
				}

				return $site;
			}
		);
	}

	/**
	 * Addresses of the pages.
	 *
	 * @param array $site
	 * @param bool  $front  Whether the home page becomes the front page.
	 * @param bool  $public
	 * @return string[]
	 */
	private static function links( $site, $front, $public ) {
		$links = array();

		foreach ( $site['pages'] as $page ) {
			$post = get_post( $page['post_id'] );

			if ( ! $post ) {
				continue;
			}

			if ( $page['home'] && $front && $public ) {
				$url = home_url( '/' );
			} elseif ( 'publish' === $post->post_status || get_option( 'permalink_structure' ) ) {
				// The address the page has once it is published.
				$copy              = clone $post;
				$copy->post_status = 'publish';
				$copy->filter      = 'sample';
				$url               = get_permalink( $copy );

				// WordPress keeps the name of a draft as it was asked for. It gets a number when it is published, if another page
				// has this name already; without it the link would lead to that other page.
				if ( 'publish' !== $post->post_status ) {
					$name = $post->post_name ? $post->post_name : $page['slug'];
					$url  = preg_replace( '~/' . preg_quote( $name, '~' ) . '(/?)$~', '/' . wp_unique_post_slug( $name, $post->ID, 'publish', 'page', $post->post_parent ) . '$1', $url );
				}
			} else {
				$url = add_query_arg( 'page_id', $post->ID, home_url( '/' ) );
			}

			$links[ $page['id'] ]   = $url;
			$links[ $page['slug'] ] = $url;
		}

		return $links;
	}

	/**
	 * Where the site keeps title and description for search engines.
	 *
	 * @return string[]
	 */
	public static function seo_keys() {
		$own = array( 'hide' => Canvas::SEO_HIDE, 'image' => Canvas::SEO_IMAGE, 'language' => Language::META );

		if ( defined( 'WPSEO_VERSION' ) ) {
			return array( 'title' => '_yoast_wpseo_title', 'description' => '_yoast_wpseo_metadesc' ) + $own;
		}
		if ( defined( 'RANK_MATH_VERSION' ) ) {
			return array( 'title' => 'rank_math_title', 'description' => 'rank_math_description' ) + $own;
		}

		if ( defined( 'SEOPRESS_VERSION' ) ) {
			return array( 'title' => '_seopress_titles_title', 'description' => '_seopress_titles_desc' ) + $own;
		}
		if ( defined( 'THE_SEO_FRAMEWORK_VERSION' ) ) {
			return array( 'title' => '_genesis_title', 'description' => '_genesis_description' ) + $own;
		}

		return array( 'title' => Canvas::SEO_TITLE, 'description' => Canvas::SEO_DESCRIPTION ) + $own;
	}

	/**
	 * Title and description of a page for search engines, by the name of their field.
	 *
	 * @param int $id
	 * @return string[]
	 */
	private static function seo_of( $id ) {
		$all = array();

		foreach ( self::seo_keys() as $key ) {
			$all[ $key ] = (string) get_post_meta( $id, $key, true );
		}

		return $all;
	}

	/**
	 * Title and description for search engines, where the site keeps them, and the language of the page.
	 *
	 * @param int   $post_id
	 * @param array $seo
	 * @param bool  $new
	 */
	private static function seo( $post_id, $seo, $new ) {
		if ( ! empty( $seo['image'] ) && ! is_numeric( $seo['image'] ) ) {
			$photo        = Photos::attach( $seo['image'] );
			$seo['image'] = is_wp_error( $photo ) ? '' : $photo;
		}
		$seo['hide'] = empty( $seo['hide'] ) ? '' : '1';

		foreach ( self::seo_keys() as $name => $key ) {
			$value = isset( $seo[ $name ] ) ? (string) $seo[ $name ] : '';

			if ( '' !== $value ) {
				update_post_meta( $post_id, $key, wp_slash( $value ) );
			} elseif ( ! $new && 0 === strpos( $key, '_mantrio' ) ) {
				delete_post_meta( $post_id, $key );
			}
		}
	}

	/*
	 * Undo of updates.
	 */

	/**
	 * Keep a page as it was before a relaunch changes it.
	 *
	 * @param string   $record
	 * @param \WP_Post $post
	 * @param string   $hash  Of the content of the last launch.
	 * @param array    $marks Of another builder, whose page this was.
	 * @return bool Whether there is a copy.
	 */
	private static function remember( $record, $post, $hash, $marks = array() ) {
		$before = get_option( self::BEFORE . $record );
		$before = is_array( $before ) ? $before : array();

		if ( isset( $before[ $post->ID ] ) ) {
			return true;
		}

		$before[ $post->ID ] = array_intersect_key( (array) $post, array_flip( self::FIELDS ) ) + array(
			'hash'   => $hash,
			'sealed' => Content::is_untouched( $post->ID ),
			'seo'    => self::seo_of( $post->ID ),
		) + ( $marks ? array( 'marks' => $marks ) : array() );

		return Settings::put( self::BEFORE . $record, $before );
	}

	/**
	 * Keep how the launch left the page. What is different when it is undone was changed by the owner.
	 *
	 * @param string   $record
	 * @param \WP_Post $post
	 */
	private static function remember_after( $record, $post ) {
		$before = get_option( self::BEFORE . $record );

		if ( isset( $before[ $post->ID ] ) ) {
			$before[ $post->ID ]['seen']  = self::seo_of( $post->ID );
			$before[ $post->ID ]['after'] = self::prints( $post );
			update_option( self::BEFORE . $record, $before, false );
		}
	}

	/**
	 * What a page says, in short, to see later whether it has changed.
	 *
	 * @param \WP_Post $post
	 * @return string[]
	 */
	private static function prints( $post ) {
		return array_map( 'md5', array_intersect_key( (array) $post, array_flip( self::FIELDS ) ) );
	}

	/**
	 * What the undo of a launch would do to pages.
	 *
	 * @param string $record
	 * @return array back and stay, titles of pages; later, ids of pages a later launch has changed.
	 */
	public static function outlook( $record ) {
		$before = get_option( self::BEFORE . $record );
		$all    = array( 'back' => array(), 'stay' => array(), 'later' => array() );

		foreach ( Content::ids( "p.post_type = 'page'", 0, $record ) as $id ) {
			if ( self::later( $record, $id ) ) {
				$all['later'][ $id ] = get_the_title( $id );
			}
		}

		foreach ( is_array( $before ) ? $before : array() as $id => $was ) {
			$post = get_post( $id );

			if ( ! $post ) {
				continue;
			}

			$print = self::prints( $post );
			$part  = self::later( $record, $id ) ? 'later' : ( isset( $was['after'] ) && $was['after']['post_content'] !== $print['post_content'] ? 'stay' : 'back' );

			$all[ $part ][ $id ] = get_the_title( $id );
		}

		return $all;
	}

	/**
	 * The next launch after this one that has changed the same page.
	 *
	 * @param string $record
	 * @param int    $id
	 * @return array Its id and what it remembers of all pages; empty when there is none.
	 */
	private static function later( $record, $id ) {
		$later = array();

		// Newest first, so the last one is the next after this.
		foreach ( History::all() as $item ) {
			if ( $item['id'] === $record ) {
				break;
			}

			$before = get_option( self::BEFORE . $item['id'] );

			if ( isset( $before[ $id ] ) ) {
				$later = array( $item['id'], $before );
			}
		}

		return $later;
	}

	/**
	 * Pages this launch has made and a later one has changed. They belong to the later one from now on: its undo removes
	 * them, as there was no such page before both.
	 *
	 * @param string $record
	 */
	private static function pass_on( $record ) {
		foreach ( Content::ids( "p.post_type = 'page'", 0, $record ) as $id ) {
			$later = self::later( $record, $id );

			if ( ! $later ) {
				continue;
			}

			list( $next, $before ) = $later;

			$was = $before[ $id ];

			if ( empty( $was['sealed'] ) && md5( $was['post_content'] ) !== $was['hash'] ) {
				// Between the two somebody wrote on the page. It is the owner's, and the later undo brings those words back.
				delete_post_meta( $id, Content::META );
				delete_post_meta( $id, Content::SEAL );
				continue;
			}

			if ( isset( $was['after'] ) && ! array_diff_assoc( $was['after'], self::prints( get_post( $id ) ) ) ) {
				Content::seal_again( $id );
			}

			update_post_meta( $id, Content::META, $next );
			unset( $before[ $id ] );
			update_option( self::BEFORE . $next, $before, false );
		}
	}

	/**
	 * A later launch has changed the same page. It keeps its result, and its own undo now leads back to the time before both.
	 *
	 * @param string $record
	 * @param int    $id
	 * @param array  $was  The page before this launch.
	 * @return bool Whether there is one.
	 */
	private static function hand_on( $record, $id, $was ) {
		$later = self::later( $record, $id );

		if ( ! $later ) {
			return false;
		}

		list( $next, $before ) = $later;

		// Changes by hand between the two launches are the owner's.
		if ( empty( $was['after'] ) || md5( $before[ $id ]['post_content'] ) === $was['after']['post_content'] ) {
			$before[ $id ] = array_intersect_key( $before[ $id ], array( 'after' => 1, 'seen' => 1 ) ) + $was;
			update_option( self::BEFORE . $next, $before, false );
		}

		return true;
	}

	/**
	 * Give pages the names from before a launch, all at once like the launch. The rest of them follows in undo().
	 *
	 * @param string $record
	 * @param array  $before What the launch remembers.
	 * @return int[] Pages the undo is about to remove. Until then they stand in nobody's way.
	 */
	private static function rename_back( $record, $before ) {
		$names   = array();
		$leaving = array();

		foreach ( $before as $id => $was ) {
			$post = get_post( $id );

			if ( ! $post || $post->post_name === $was['post_name'] || self::later( $record, $id ) ) {
				continue;
			}

			// A page somebody has written on stays with its address, and so does an address somebody has changed.
			if ( ! isset( $was['after'] ) || ( md5( $post->post_content ) === $was['after']['post_content'] && md5( $post->post_name ) === $was['after']['post_name'] ) ) {
				$names[ $id ] = $was['post_name'];
			}
		}

		foreach ( Content::ids( "p.post_type = 'page'", 0, $record ) as $id ) {
			if ( ! Content::is_changed( $id ) ) {
				$leaving[] = $id;
			}
		}

		Addresses::rename( $names, $leaving );

		return $leaving;
	}

	/**
	 * Take back what a launch changed on pages that were there before. What the owner has changed since stays.
	 *
	 * @param string $record
	 * @return int Number of pages that stay, because somebody changed them.
	 */
	public static function undo( $record ) {
		$before = get_option( self::BEFORE . $record );
		$before = is_array( $before ) ? $before : array();
		$hashes = array();
		$given  = array();
		$kept   = 0;
		$back   = 0;

		self::pass_on( $record );
		$leaving = self::rename_back( $record, $before );

		foreach ( $before as $id => $was ) {
			$post = get_post( $id );

			if ( ! $post || self::hand_on( $record, $id, $was ) ) {
				continue;
			}

			$fields = array_intersect_key( $was, array_flip( self::FIELDS ) );

			foreach ( isset( $was['after'] ) ? $was['after'] : array() as $name => $hash ) {
				if ( md5( $post->$name ) !== $hash ) {
					unset( $fields[ $name ] );
				}
			}

			if ( ! isset( $fields['post_content'] ) ) {
				$kept++;
				continue;
			}

			Addresses::with_free(
				$leaving,
				static function () use ( $id, $fields ) {
					wp_update_post( wp_slash( array( 'ID' => $id ) + $fields ) );
				}
			);
			$back++;

			foreach ( isset( $was['seo'], $was['seen'] ) ? array_intersect_assoc( $was['seen'], self::seo_of( $id ) ) : array() as $key => $same ) {
				if ( '' === (string) $was['seo'][ $key ] ) {
					delete_post_meta( $id, $key );
				} else {
					update_post_meta( $id, $key, wp_slash( $was['seo'][ $key ] ) );
				}
			}

			if ( isset( $was['marks'] ) ) {
				// The page belongs to the other builder again, and the website of the studio is as before its launch.
				Takeover::back( $id, $was['marks'] );
				$given[ $id ] = true;
				continue;
			}

			// Changes by hand that the launch was allowed to replace are back, and the next launch has to ask again.
			$hashes[ $id ] = ! empty( $was['hash'] ) ? $was['hash'] : md5( get_post( $id )->post_content );

			if ( ! empty( $was['sealed'] ) ) {
				Content::seal_again( $id );
			}
		}

		delete_option( self::BEFORE . $record );
		Lists::undo( $record );

		// The website stays in the studio and can be launched again.
		foreach ( array_keys( Sites::all() ) as $site_id ) {
			$site  = Sites::get( $site_id );
			$dirty = $site && $site['record'] === $record;
			$pages = array();

			foreach ( $site ? $site['pages'] : array() as $page ) {
				if ( isset( $given[ $page['post_id'] ] ) ) {
					$pages[ $page['id'] ] = array( 'post_id' => 0, 'hash' => '' );
				} elseif ( isset( $hashes[ $page['post_id'] ] ) ) {
					$pages[ $page['id'] ] = array( 'hash' => $hashes[ $page['post_id'] ] );
				} elseif ( $page['post_id'] && ( ! get_post( $page['post_id'] ) || get_post_meta( $page['post_id'], Content::META, true ) === $record ) ) {
					$pages[ $page['id'] ] = array( 'post_id' => 0, 'hash' => '' );
				}
			}

			if ( ! $dirty && ! $pages ) {
				continue;
			}

			Sites::update(
				$site_id,
				static function ( $now ) use ( $pages, $record ) {
					foreach ( $now['pages'] as $i => $page ) {
						if ( isset( $pages[ $page['id'] ] ) ) {
							$now['pages'][ $i ] = array_merge( $page, $pages[ $page['id'] ] );
						}
					}

					$now['status'] = array_filter( wp_list_pluck( $now['pages'], 'post_id' ) ) ? 'live' : 'draft';
					$now['record'] = $record === $now['record'] ? '' : $now['record'];
					$now['rev']++;
					$now['launched'] = 0;

					return $now;
				}
			);
		}

		return array( $kept, $back );
	}

	/*
	 * Menu.
	 */

	/**
	 * The place of the main menu in a classic theme.
	 *
	 * @return string
	 */
	public static function menu_spot() {
		$places = get_registered_nav_menus();
		$best   = '';
		$score  = 0;

		foreach ( $places as $slug => $label ) {
			$text   = strtolower( $slug . ' ' . $label );
			$points = 1;

			foreach ( array( 'primary' => 9, 'main' => 8, 'menu-1' => 7, 'header' => 5, 'navigation' => 2, 'top' => 1, 'social' => -9, 'footer' => -9, 'mobile' => -3, 'secondary' => -5, 'categor' => -4, 'right' => -1 ) as $word => $value ) {
				$points += false !== strpos( $text, $word ) ? $value : 0;
			}

			if ( $points > $score ) {
				$best  = $slug;
				$score = $points;
			}
		}

		return (string) apply_filters( 'mantrio_menu_location', $best );
	}

	/**
	 * @return string
	 */
	private static function menu_spot_label() {
		$places = get_registered_nav_menus();
		$spot   = self::menu_spot();

		return isset( $places[ $spot ] ) ? $places[ $spot ] : '';
	}

	/**
	 * Whether the header of a block theme names one certain menu, which a new menu would not replace.
	 *
	 * @return bool
	 */
	private static function has_fixed_navigation() {
		foreach ( get_block_templates( array( 'area' => 'header' ), 'wp_template_part' ) as $part ) {
			if ( preg_match( '/<!-- wp:navigation [^>]*"ref":\d+/', $part->content ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Make the menu.
	 *
	 * @param array    $site
	 * @param string[] $links
	 * @return string Note for the user, or nothing.
	 */
	private static function menu( $site, $links ) {
		$pages = array();
		$auto  = Menu::is_auto( $site ) && 'publish' === get_post_status( $site['pages'][0]['post_id'] );
		$site  = Menu::arranged( $site );

		foreach ( $site['pages'] as $page ) {
			if ( $page['menu'] && $page['post_id'] && 'publish' === get_post_status( $page['post_id'] ) ) {
				$pages[ $page['id'] ] = array(
					'id'    => $page['id'],
					'title' => $page['title'],
					'url'   => isset( $links[ $page['id'] ] ) ? $links[ $page['id'] ] : get_permalink( $page['post_id'] ),
					'here'  => false,
					'post'  => $page['post_id'],
				);
			}
		}

		if ( ! $pages && ! $auto ) {
			return __( 'No menu was made, because no page of it is published yet.', 'mantrabrain-starter-sites' );
		}

		$tree = Menu::tree( isset( $site['menu'] ) ? $site['menu'] : array(), $pages, array( 'facts' => Sites::facts( $site ), 'links' => $links ) );

		if ( wp_is_block_theme() ) {
			wp_insert_post(
				wp_slash(
					array(
						'post_type'    => 'wp_navigation',
						'post_status'  => 'publish',
						'post_title'   => $site['title'],
						'post_content' => serialize_blocks( Menu::blocks( $tree ) ),
					)
				)
			);

			return self::has_fixed_navigation() ? __( 'The header of your theme shows a certain menu. Choose the new menu there in the site editor.', 'mantrabrain-starter-sites' ) : '';
		}

		$spot = self::menu_spot();

		if ( ! $spot ) {
			return __( 'Your theme has no place for a menu, so none was made.', 'mantrabrain-starter-sites' );
		}

		$old = get_term_by( 'name', $site['title'], 'nav_menu' );

		if ( $old ) {
			Backup::set_menu_aside( $old );
		}

		$menu = wp_create_nav_menu( wp_slash( $site['title'] ) );

		if ( is_wp_error( $menu ) ) {
			return $menu->get_error_message();
		}

		$made = array();

		foreach ( Menu::flat( $tree ) as $i => $item ) {
			$made[ $i ] = wp_update_nav_menu_item(
				$menu,
				0,
				array(
					'menu-item-title'       => wp_slash( $item['title'] ),
					'menu-item-description' => wp_slash( $item['note'] ),
					'menu-item-parent-id'   => $item['parent'] >= 0 && is_int( $made[ $item['parent'] ] ) ? $made[ $item['parent'] ] : 0,
					'menu-item-status'      => 'publish',
					'menu-item-position'    => $i + 1,
				) + ( ! empty( $item['post'] ) ? array(
					'menu-item-object'    => 'page',
					'menu-item-object-id' => $item['post'],
					'menu-item-type'      => 'post_type',
				) : array(
					'menu-item-type' => 'custom',
					'menu-item-url'  => '' === $item['url'] ? '#' : $item['url'],
				) )
			);
		}

		$locations          = get_theme_mod( 'nav_menu_locations' );
		$locations          = is_array( $locations ) ? $locations : array();
		$locations[ $spot ] = $menu;
		set_theme_mod( 'nav_menu_locations', $locations );

		return '';
	}
}
