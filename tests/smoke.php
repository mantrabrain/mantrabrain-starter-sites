<?php
/**
 * Quick check of the whole plugin, without PHPUnit:
 *
 *     wp eval-file tests/smoke.php
 *     wp eval-file tests/smoke.php sections frames kits launch keep input blocks rest
 *
 * Exits with 1 when something is wrong. It launches every kit and undoes it, makes one user for each role and deletes
 * them, and puts its own options back. Use a test site all the same. Nothing goes over the network.
 *
 * @package Mantrio
 */

use Mantrio\Blocks\Data;
use Mantrio\Blocks\Group;
use Mantrio\Builder\Sites;
use Mantrio\Core\History;
use Mantrio\Design\Classes;
use Mantrio\Import\Content;
use Mantrio\Import\Job;
use Mantrio\News\Types;
use Mantrio\Patterns\Library;
use Mantrio\Themes\Registry;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit( 1 );
}

$smoke = new class() {

	/**
	 * What is wrong.
	 *
	 * @var string[]
	 */
	private $bad = array();

	/**
	 * Options of the plugin as they were.
	 *
	 * @var array
	 */
	private $own = array();

	/**
	 * Users made here.
	 *
	 * @var int[]
	 */
	private $users = array();

	/**
	 * Who may do what: route => right. A new route has to be added here.
	 */
	const RIGHTS = array(
		'GET /boot'               => 'build',
		'GET /starter'            => 'build',
		'GET /starter/inspect'    => 'import',
		'POST /plugins'           => 'import',
		'GET /shop'               => 'build',
		'POST /shop/products'     => 'build',
		'POST /shop/install'      => 'manage',
		'GET /partners'           => 'build',
		'POST /partners/*/install' => 'manage',
		'POST /theme'             => 'import',
		'POST /import'            => 'import',
		'GET /job'                => 'build',
		'POST /job/*'             => 'build',
		'POST /undo'              => 'build',
		'GET /undo'               => 'build',
		'GET /move'               => 'build',
		'POST /move'              => 'build',
		'DELETE /history'         => 'import',
		'POST /sites'             => 'build',
		'GET /sites/*'            => 'build',
		'PUT /sites/*'            => 'build',
		'DELETE /sites/*'         => 'build',
		'PUT /sites/*/draft'      => 'build',
		'DELETE /sites/*/draft'   => 'build',
		'POST /sites/*/copy'      => 'build',
		'GET /sites/*/plan'       => 'build',
		'POST /sites/*/launch'    => 'build',
		'POST /settings'          => 'manage',
		'POST /keys'              => 'manage',
		'GET /ai/models'          => 'manage',
		'POST /forms/key'         => 'manage',
		'GET /forms/lists'        => 'manage',
		'POST /forms/test'        => 'manage',
		'GET /news'               => 'build',
		'GET /patterns'           => 'build',
		'GET /sites/*/share'      => 'build',
		'POST /sites/*/share'     => 'build',
		'POST /note'              => 'only with the secret of a link',
		'POST /render'            => 'build',
		'POST /styles'            => 'build',
		'POST /convert'           => 'build',
		'POST /blocks'            => 'build',
		'POST /read'              => 'build',
		'GET /saved'              => 'build',
		'POST /saved'             => 'build',
		'PUT /saved/*'            => 'build',
		'DELETE /saved/*'         => 'build',
		'GET /sites/*/versions'   => 'build',
		'POST /sites/*/versions'  => 'build',
		'GET /sites/*/versions/*' => 'build',
		'PUT /sites/*/versions/*' => 'build',
		'DELETE /sites/*/versions/*' => 'build',
		'POST /fonts'             => 'manage',
		'DELETE /fonts/*'         => 'manage',
		'POST /ai/assist'         => 'ai',
		'POST /ai/plan'           => 'ai',
		'POST /ai/page'           => 'ai',
		'POST /ai/text'           => 'ai',
		'POST /ai/section'        => 'ai',
		'POST /ai/seo'            => 'ai',
		'POST /ai/styles'         => 'ai',
		// Messages need edit_others_pages, which editors have.
		'GET /messages'           => 'build',
		'GET /messages/*'         => 'build',
		'POST /messages'          => 'build',
		'GET /lists'              => 'build',
		'POST /lists'             => 'manage',
		'PUT /lists/*'            => 'manage',
		'DELETE /lists/*'         => 'manage',
		'POST /lists/*/samples'   => 'manage',
		'DELETE /lists/*/samples' => 'build',
		'GET /lists/*/code'       => 'manage',
		'GET /lists/*/entries'    => 'build',
		'POST /lists/*/entries'   => 'build',
		'GET /lists/*/entries/*'  => 'build',
		'DELETE /lists/*/entries/*' => 'build',
		'POST /lists/*/entries/*/restore' => 'build',
		'POST /lists/*/import'    => 'build',
		'DELETE /lists/*/import/*' => 'build',
	);

	public function run( $parts ) {
		set_error_handler( array( $this, 'notice' ) );
		add_filter(
			'pre_http_request',
			static function () {
				return new WP_Error( 'smoke', 'No network in a test.' );
			},
			1000
		);
		add_filter( 'pre_wp_mail', '__return_false', 1000 );

		$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
		wp_set_current_user( $admins ? (int) $admins[0] : 0 );

		$job = Job::status();
		if ( $job && in_array( $job['status'], array( 'running', 'failed' ), true ) ) {
			WP_CLI::error( 'An import or launch is going on. Finish it first.' );
		}

		$this->own = $this->options( true );
		register_shutdown_function( array( $this, 'clean' ) );

		foreach ( array( 'sections', 'frames', 'kits', 'launch', 'keep', 'input', 'blocks', 'needs', 'safe', 'drafts', 'seo', 'ai', 'move', 'rest' ) as $part ) {
			if ( ! $parts || in_array( $part, $parts, true ) ) {
				$before = count( $this->bad );
				$text   = $this->$part();
				WP_CLI::log( ( count( $this->bad ) === $before ? 'ok    ' : 'WRONG ' ) . $part . ': ' . $text );
			}
		}

		$this->clean();
		restore_error_handler();

		foreach ( array_unique( $this->bad ) as $text ) {
			WP_CLI::log( '  - ' . $text );
		}
		if ( $this->bad ) {
			WP_CLI::error( count( array_unique( $this->bad ) ) . ' things are wrong.' );
		}
		WP_CLI::success( 'All good.' );
	}

	private function check( $is_ok, $text ) {
		if ( ! $is_ok ) {
			$this->bad[] = $text;
		}
	}

	public function notice( $level, $text, $file, $line ) {
		if ( 0 === strpos( $file, MANTRIO_DIR ) || false !== strpos( $file, 'mantrabrain-starter-sites' ) ) {
			$this->bad[] = "PHP: $text (" . basename( $file ) . ":$line)";
		}

		return false;
	}

	/*
	 * Sections.
	 */

	private function sections() {
		$facts = array( 'name' => 'Smoke', 'tagline' => '', 'phone' => '1', 'email' => 'a@example.org', 'address' => 'Road 1', 'hours' => '9' );
		$count = 0;

		foreach ( Library::for_screen() as $row ) {
			foreach ( $row['presets'] ? $row['presets'] : array( $row ) as $start ) {
				// Those of the site editor and empty ones cannot have one.
				$this->check( ! empty( $start['thumb'] ) || $row['site_editor'] || $row['by_hand'] || 'blank' === ( isset( $start['slug'] ) ? $start['slug'] : '' ), "Section {$row['slug']} {$start['title']} has no picture in assets/sections." );
			}
		}

		foreach ( Library::all() as $slug => $section ) {
			$example = Library::example( $section );
			$this->check( Library::clean_data( $example, $section['fields'] ) === $example, "Section $slug: the examples are not valid values of its fields." );
			$this->check( isset( Library::categories()[ $section['category'] ] ), "Section $slug: the category {$section['category']} does not exist." );

			$starts = array( '' => $example );
			foreach ( isset( $section['presets'] ) ? $section['presets'] : array() as $name => $preset ) {
				$starts[ " ($name)" ] = Library::clean_data( $preset[2], $section['fields'], true );
			}

			foreach ( $starts as $name => $data ) {
				foreach ( array( 'light', 'soft', 'dark', 'brand' ) as $tone ) {
					$html = Library::render( $slug, $data, array( 'tone' => $tone ), array( 'facts' => $facts ) );
					$count++;

					// Some wait for the owner: a pattern to choose, a product to add.
					$this->check( '' !== trim( $html ) || ! empty( $section['by_hand'] ) || isset( $section['when'] ), "Section $slug$name draws nothing." );
					$this->check( substr_count( $html, '<!-- wp:' ) === substr_count( $html, '<!-- /wp:' ) + preg_match_all( '~<!-- wp:[^>]*/-->~', $html ), "Section $slug$name: a block is not closed." );

					if ( ! isset( $section['frame'] ) ) {
						$safe = wp_unslash( wp_filter_post_kses( wp_slash( $html ) ) );
						$this->check( $this->sorted( $safe ) === $this->sorted( $html ), "Section $slug$name ($tone) loses something when somebody without unfiltered_html saves it." );
					}
				}
			}
		}

		return $count . ' drawn';
	}

	/**
	 * The menu in levels, and which header stands where.
	 */
	private function frames() {
		// The preview gives WordPress the name of the website, and asks for it here.
		$name = static function () {
			return Sites::facts( array( 'title' => 'Smoke', 'facts' => array( 'name' => '', 'shop' => '' ) ) )['name'];
		};
		add_filter( 'pre_option_blogname', $name );
		$this->check( 'Smoke' === get_bloginfo( 'name' ), 'The name of a website is not the one of its preview.' );
		remove_filter( 'pre_option_blogname', $name );

		$long = str_repeat( 'x', 900 );
		$rows = \Mantrio\Builder\Menu::clean(
			array(
				array( 'id' => 'a', 'kind' => 'page', 'page' => 'one', 'level' => 7 ),
				array( 'id' => 'b', 'kind' => 'link', 'label' => '<script>x</script>B', 'url' => 'javascript:alert(1)', 'level' => 9 ),
				array( 'id' => 'c', 'kind' => 'page', 'page' => 'gone', 'level' => 0 ),
				array( 'id' => 'd', 'kind' => 'link', 'label' => $long, 'url' => 'https://example.com/', 'level' => 1 ),
				array( 'id' => 'e', 'kind' => 'evil' ),
				'nonsense',
			)
		);
		$this->check( 0 === $rows[0]['level'], 'Menu: the first entry has to stand at the top.' );
		$this->check( false === strpos( wp_json_encode( $rows ), 'javascript' ) && false === strpos( wp_json_encode( $rows ), '<script' ), 'Menu: a script came through.' );
		$this->check(
			! array_filter(
				$rows,
				static function ( $r ) {
					return $r['level'] > 2 || ! in_array( $r['kind'], array( 'page', 'link', 'title', 'fill' ), true );
				}
			),
			'Menu: an unknown kind or a level that is too deep.'
		);

		$now = array_values( \Mantrio\Builder\Menu::rows( $rows, array( 'one', 'two' ) ) );
		$this->check( ! wp_list_filter( $now, array( 'page' => 'gone' ) ), 'Menu: a page that is gone is still there.' );
		$this->check( (bool) wp_list_filter( $now, array( 'page' => 'two' ) ), 'Menu: a new page is missing.' );
		$lifted = current( wp_list_filter( $now, array( 'id' => 'd' ) ) );
		$this->check( $lifted && 0 === $lifted['level'], 'Menu: what stood below a page that is gone has to move up.' );

		$kit  = current( Registry::sites() );
		$site = Sites::from_kit( $kit, array( 'name' => 'Frames' ) );
		$this->check( array() === $site['parts'] && array() === $site['areas'] && array() === $site['menu'], 'Frames: a new website begins without versions.' );

		$quiet         = array( 'key' => 'quiet', 'name' => '<b>Quiet</b>', 'id' => 'header' ) + $site['header'];
		$site['parts'] = array( $quiet, $quiet, array( 'key' => 'none', 'id' => 'header' ), array( 'key' => 'odd', 'id' => 'sidebar' ), 7 );
		$site['areas'] = array( 'checkout' => array( 'header' => 'quiet', 'footer' => 'none' ), 'lost' => array( 'header' => 'missing' ), 'posts' => array( 'footer' => 'quiet' ), 'moon' => array( 'header' => 'none' ) );
		$site['pages'][0]['header'] = 'quiet';
		$site['pages'][0]['footer'] = 'none';
		$site  = Sites::clean( $site, $site );
		$first = $site['pages'][0]['id'];
		$of    = static function ( $which, $page, $area = '' ) use ( &$site ) {
			$part = \Mantrio\Builder\Parts::of( $site, $which, $page, $area );

			return $part ? ( isset( $part['key'] ) ? $part['key'] : 'standard' ) : 'none';
		};
		$this->check( 1 === count( $site['parts'] ) && 'Quiet' === $site['parts'][0]['name'], 'Frames: versions are not cleaned.' );
		$this->check( array( 'checkout' ) === array_keys( $site['areas'] ), 'Frames: rules for versions or areas that do not exist.' );
		$this->check( 'quiet' === $of( 'header', $first ) && 'none' === $of( 'footer', $first ), 'Frames: the choice of a page does not count.' );
		$this->check( 'quiet' === $of( 'header', '', 'checkout' ) && 'none' === $of( 'footer', '', 'checkout' ), 'Frames: the choice of an area does not count.' );
		$this->check( 'standard' === $of( 'header', '', 'shop' ) && 'standard' === $of( 'footer', '' ), 'Frames: the standard is missing.' );

		$site['parts'] = array();
		$site          = Sites::clean( $site, $site );
		$this->check( 'standard' === $of( 'header', $first ) && 'standard' === $of( 'header', '', 'checkout' ), 'Frames: a version that was removed is still used.' );

		// What people arrange themselves begins like the layout they had, and nothing in it can break the page.
		$filled = array( 'phone' => '1234', 'email' => 'a@example.org', 'address' => 'Way 1', 'hours' => 'Always', 'note' => 'News', 'button' => 'Go', 'button_url' => 'https://example.org/go', 'links' => array( array( 'label' => 'More', 'url' => 'https://example.org/more' ) ), 'search' => true, 'title' => 'Bye', 'text' => 'Words' );
		$menu   = array( array( 'id' => 7, 'row' => 'r7', 'title' => 'First page', 'url' => 'https://example.org/first', 'here' => false, 'wide' => false, 'items' => array() ) );
		$view   = array( 'frame' => \Mantrio\Builder\Frame::context( $menu, 'Smoke' ), 'facts' => array( 'name' => 'Smoke' ) );
		foreach ( Library::all() as $slug => $section ) {
			if ( ! isset( $section['layout'] ) ) {
				continue;
			}
			$to   = 'header' === $section['frame'] ? 'top-free' : 'bottom-free';
			$data = Library::clean_data( $filled, $section['fields'], true );
			$own  = Library::convert( $data, $section, Library::get( $to ) );
			$html = Library::render( $to, $own, array(), $view );
			$was  = Library::render( $slug, $data, array(), $view );

			foreach ( array( 'First page', 'Smoke', '1234', 'a@example.org', 'Way 1', 'News', 'More', 'mantrio-search', 'example.org/go', 'Bye', 'Words' ) as $word ) {
				$this->check( false === strpos( $was, $word ) || false !== strpos( $html, $word ), "$slug: when people arrange it themselves, $word is lost." );
			}
			$this->check( Library::clean_data( $own, Library::get( $to )['fields'] ) === $own, "$to from $slug changes when it is saved again." );
			$this->check( substr_count( $html, 'id="mantrio-menu"' ) === ( 'top-free' === $to ? 1 : 0 ) && 1 >= substr_count( $html, 'id="mantrio-search"' ), "$to from $slug has a menu or a search twice, or none." );
		}

		$odd  = Library::clean_data( array( 'rows' => array( 7, array( 'left' => array( array( 'kind' => 'evil', 'text' => '<script>x</script>' ), array( 'kind' => 'nav' ), array( 'kind' => 'nav' ), array( 'kind' => 'text', 'text' => 'x', 'to' => 'javascript:alert(1)' ) ), 'ground' => '"><b' ) ) ), Library::get( 'top-free' )['fields'] );
		$html = Library::render( 'top-free', $odd, array(), $view );
		$this->check( 1 === substr_count( $html, 'id="mantrio-menu"' ) && ! preg_match( '~<script|javascript:|is-tone-"~', $html ), 'A header people arrange lets something bad through.' );
		$this->check( '' === \Mantrio\Builder\Frame::languages() || 1 < substr_count( \Mantrio\Builder\Frame::languages(), '<li>' ), 'Links to one language only.' );

		return 'menu and versions of header and footer';
	}

	/**
	 * HTML with the attributes in order, because WordPress may change that when it cleans.
	 *
	 * @param string $html
	 * @return string
	 */
	private function sorted( $html ) {
		return preg_replace_callback(
			'~<([a-z0-9]+)\s([^>]*?)\s*/?>~',
			static function ( $m ) {
				preg_match_all( '~[a-z-]+(?:="[^"]*")?~', $m[2], $all );
				sort( $all[0] );

				return "<$m[1] " . implode( ' ', $all[0] ) . '>';
			},
			$html
		);
	}

	/*
	 * Kits.
	 */

	private function all_kits() {
		return array_filter(
			Registry::sites(),
			static function ( $site ) {
				return 'kit' === $site['kind'];
			}
		);
	}

	private function kits() {
		$pages = 0;

		foreach ( $this->all_kits() as $id => $kit ) {
			$site = Sites::from_kit( $kit, array( 'name' => 'Smoke' ) );

			foreach ( $kit['pages'] as $i => $page ) {
				$pages++;
				$has = isset( $site['pages'][ $i ] ) ? array_column( $site['pages'][ $i ]['sections'], 'section' ) : array();
				$gone = array_diff( array_column( $page['sections'], 'section' ), $has );

				// Sections for a shop, trips and courses are left out where the plugin for them is missing.
				$gone = array_filter(
					$gone,
					static function ( $slug ) {
						return ! preg_match( '~^(shop|trips|courses)~', $slug );
					}
				);
				$this->check( ! $gone, "Kit $id, page {$page['title']}: lost " . implode( ', ', $gone ) );
			}

			// People can write to the owner before a phone number or an email address is filled in.
			$this->check( (bool) preg_match( '~"section":"(contact-form|form-[a-z]+)"~', wp_json_encode( $site['pages'] ) ), "Kit $id has no form." );

			// Advice for the owner must not go online unnoticed.
			foreach ( $site['pages'] as $page ) {
				foreach ( $page['sections'] as $item ) {
					$advice = empty( $item['sample'] ) && preg_match( '~"(Write (how|what|who|why|a|one|here)|Say (here|what|who|how)|Mention |Keep it to|A second paragraph can|One friendly sentence)(?![^"]*\bWe )~', wp_json_encode( $item['data'] ) );
					$this->check( ! $advice, "Kit $id, page {$page['title']}, {$item['section']}: advice for the owner that no check would name" );
				}
			}

			$again = Sites::clean( $site, $site );
			unset( $site['updated'], $again['updated'] );
			$this->check( $again === $site, "Kit $id changes when it is saved a second time." );
		}

		return $pages . ' pages';
	}

	/*
	 * Launch and undo.
	 */

	private function launch() {
		$count = 0;

		foreach ( $this->all_kits() as $id => $kit ) {
			$site = Sites::from_kit( $kit, array( 'name' => 'Smoke' ) );
			Sites::write( $site );

			// Pages of the owner that have the same names already. No link of the new pages may lead to them.
			$taken = array();
			foreach ( $site['pages'] as $page ) {
				$post_id           = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Taken', 'post_name' => $page['slug'] ) );
				$taken[ $post_id ] = get_permalink( $post_id );
			}
			$before = $this->look();

			$answer = $this->rest( 'POST', '/sites/' . $site['id'] . '/launch', array( 'publish' => true, 'front' => true, 'menu' => true, 'identity' => true, 'whole_site' => true ) );
			$this->check( 200 === $answer->get_status(), "Kit $id does not launch: " . wp_json_encode( $answer->get_data() ) );
			$job = $this->finish();

			$this->check( false !== has_action( 'shutdown', array( Mantrio\Core\Cache::class, 'clear' ) ), "Kit $id: the launch leaves old pages in the cache." );
			$this->check( $job && 'done' === $job['status'], "Kit $id: the launch ended with " . ( $job ? $job['status'] . ' ' . $job['error'] : 'nothing' ) );
			$site = Sites::get( $site['id'] );

			foreach ( $site['pages'] as $page ) {
				$post = get_post( $page['post_id'] );
				$this->check( $post && 'publish' === $post->post_status && '' !== trim( $post->post_content ), "Kit $id: the page {$page['title']} is empty or not published." );

				foreach ( $post ? $taken : array() as $url ) {
					$this->check( ! preg_match( '~["\']' . preg_quote( $url, '~' ) . '[#"\']~', str_replace( '\\/', '/', $post->post_content ) ), "Kit $id: a link on the page {$page['title']} leads to an older page, $url" );
				}
			}

			$this->rest( 'POST', '/undo', array( 'record' => $job['record'] ) );
			$undo = $this->finish();
			$this->check( $undo && 'done' === $undo['status'], "Kit $id: the undo failed." );
			Sites::delete( $site['id'] );
			History::remove( $job['record'] );

			$after = $this->look();
			foreach ( $before as $what => $list ) {
				$new  = array_keys( array_diff_assoc( $after[ $what ], $list ) );
				$gone = array_keys( array_diff_key( $list, $after[ $what ] ) );
				$this->check( ! $new && ! $gone, "Kit $id: after the undo $what differ: " . implode( ', ', array_slice( array_merge( $new, $gone ), 0, 8 ) ) );
			}
			foreach ( array_keys( $taken ) as $post_id ) {
				wp_delete_post( $post_id, true );
			}
			$count++;
		}

		return $count . ' kits';
	}

	/**
	 * What the owner does after a launch survives its undo, and so does what somebody saves while it goes on.
	 */
	private function keep() {
		$kits = $this->all_kits();
		$site = Sites::from_kit( reset( $kits ), array( 'name' => 'Smoke' ) );
		$id   = $site['id'];
		$name = get_option( 'blogname' );
		$go   = function ( $title ) use ( $id ) {
			Sites::update(
				$id,
				static function ( $now ) use ( $title ) {
					$now['pages'][0]['title'] = $title;

					return $now;
				}
			);
			$this->rest( 'POST', "/sites/$id/launch", array( 'publish' => true ) );

			return $this->finish()['record'];
		};
		$undo = function ( $record ) {
			$photos = static function () use ( $record ) {
				return count( \Mantrio\Import\Content::ids( "p.post_type = 'attachment'", 0, $record ) );
			};
			$had    = $photos();
			$plan   = $this->rest( 'GET', '/undo', array( 'record' => $record ) )->get_data();
			$this->rest( 'POST', '/undo', array( 'record' => $record ) );
			$this->finish();
			$says = isset( $plan['gone']['attachment'] ) ? $plan['gone']['attachment'] : 0;
			$this->check( $had === $says + $plan['shared'], "An undo speaks of $says photos that go and {$plan['shared']} that stay, but there are $had." );
			$this->check( $photos() <= $plan['shared'], 'An undo deletes fewer photos than it says.' );
		};
		$did  = false;
		$save = static function ( $post_id, $post ) use ( $id, &$did ) {
			if ( ! $did && 'page' === $post->post_type ) {
				$did             = true;
				$other           = Sites::get( $id );
				$other['title']  = 'Saved meanwhile';
				Sites::save( $id, $other, $other['rev'] );
			}
		};

		Sites::write( $site );
		add_action( 'wp_insert_post', $save, 99, 2 );
		$one = $go( 'Smoke one' );
		remove_action( 'wp_insert_post', $save, 99 );
		$site = Sites::get( $id );
		$page = $site['pages'][0]['post_id'];
		$this->check( 'Saved meanwhile' === $site['title'] && $page && 'live' === $site['status'], 'A launch overwrites what somebody saves in the meantime.' );
		$this->check( 0 === $site['launched'], 'What was saved during a launch counts as launched.' );

		$two   = $go( 'Smoke two' );
		$three = $go( 'Smoke three' );
		$site  = Sites::get( $id );
		$this->check( $site['launched'] === $site['rev'], 'After a launch the studio says that something is not launched yet.' );
		$undo( $two );
		$this->check( 'Smoke three' === get_post( $page )->post_title, 'The undo of an older launch takes the newer one back.' );
		$undo( $three );
		$this->check( 'Smoke one' === get_post( $page )->post_title, 'The undo of a second launch does not lead back to the first.' );

		$four = $go( 'Smoke four' );
		$text = get_post( $page )->post_content . '<!-- wp:paragraph --><p>By hand</p><!-- /wp:paragraph -->';
		wp_update_post( wp_slash( array( 'ID' => $page, 'post_content' => $text ) ) );
		update_option( 'blogname', 'Smoke by hand' );
		$undo( $four );
		$this->check( get_post( $page )->post_content === $text, 'The undo of a launch takes away what somebody wrote on the page since.' );
		$this->check( 'Smoke by hand' === get_option( 'blogname' ), 'The undo of a launch takes away settings it never changed.' );
		update_option( 'blogname', $name );

		// What a visitor writes below a new page makes it one that stays.
		$new = wp_insert_post( array( 'post_type' => 'page', 'post_title' => 'Smoke', 'post_status' => 'publish', 'meta_input' => array( Content::META => 'smoke-record' ) ) );
		Content::seal( 'smoke-record' );
		$this->check( ! Content::is_changed( $new ), 'A new page counts as changed.' );
		wp_insert_comment( array( 'comment_post_ID' => $new, 'comment_content' => 'Smoke', 'comment_approved' => 0 ) );
		$this->check( Content::is_changed( $new ), 'An undo deletes a page with a comment.' );
		wp_delete_post( $new, true );

		$undo( $one );
		$this->check( (bool) get_post( $page ), 'The undo of the first launch deletes a page somebody has changed.' );
		wp_delete_post( $page, true );
		Sites::delete( $id );

		foreach ( array( $one, $two, $three, $four ) as $record ) {
			History::remove( $record );
		}

		$this->orders( $kits );
		$this->failed( $kits );

		return 'launches, changes by hand and undo';
	}

	/**
	 * A launch that stops on the way and waits: what the owner does until the undo stays.
	 *
	 * @param array[] $kits
	 */
	private function failed( $kits ) {
		$name  = get_option( 'blogname' );
		$site  = Sites::from_kit( reset( $kits ), array( 'name' => 'Smoke' ) );
		$pages = array();
		$stop  = static function ( $post_id, $post ) use ( &$pages ) {
			if ( 'page' === $post->post_type ) {
				$pages[ $post_id ] = 1;
				if ( 3 === count( $pages ) ) {
					throw new RuntimeException( 'Smoke' );
				}
			}
		};

		Sites::write( $site );
		add_action( 'wp_insert_post', $stop, 99, 2 );
		$this->rest( 'POST', '/sites/' . $site['id'] . '/launch', array( 'publish' => true, 'identity' => true ) );
		$job = $this->finish();
		remove_action( 'wp_insert_post', $stop, 99 );
		$this->check( 'failed' === $job['status'], 'A launch with an error ends with ' . $job['status'] );

		// Days later.
		$raw            = get_option( Mantrio\Import\Job::OPTION );
		$raw['updated'] = time() - 60;
		update_option( Mantrio\Import\Job::OPTION, $raw, false );
		list( $mine, $theirs ) = array_keys( $pages );
		$GLOBALS['wpdb']->update( $GLOBALS['wpdb']->posts, array( 'post_modified_gmt' => gmdate( 'Y-m-d H:i:s', time() - 90 ) ), array( 'ID' => $theirs ) ); // phpcs:ignore WordPress.DB
		clean_post_cache( $theirs );
		wp_update_post( array( 'ID' => $mine, 'post_title' => 'Smoke by hand' ) );
		update_option( 'blogname', 'Smoke by hand' );
		$icon = get_option( 'site_icon' );
		$photos = \Mantrio\Import\Content::ids( "p.post_type = 'attachment'", 1, $job['record'] );
		$photos && update_option( 'site_icon', $photos[0] );

		$plan = $this->rest( 'GET', '/undo', array( 'record' => $job['record'] ) )->get_data();
		$this->check( in_array( 'Smoke by hand', $plan['stay'], true ), 'Before the undo of a launch that failed, nobody says that a changed page stays.' );
		$this->rest( 'POST', '/undo', array( 'record' => $job['record'] ) );
		$this->finish();
		$this->check( get_post( $mine ) && ! get_post( $theirs ), 'The undo of a launch that failed deletes what somebody wrote since, or leaves the rest.' );
		$this->check( 'Smoke by hand' === get_option( 'blogname' ), 'The undo of a launch that failed takes back a title of the owner.' );
		$this->check( ! $photos || get_post( $photos[0] ), 'An undo deletes the icon of the site.' );

		update_option( 'site_icon', $icon );
		update_option( 'blogname', $name );
		wp_delete_post( $mine, true );
		$photos && wp_delete_post( $photos[0], true );
		Sites::delete( $site['id'] );
		History::remove( $job['record'] );
	}

	/**
	 * Two launches taken back, the older one first, leave nothing. Own widgets, facts and texts for search engines are right.
	 *
	 * @param array[] $kits
	 */
	private function orders( $kits ) {
		$text = get_option( 'widget_text', null );
		$bars = get_option( 'sidebars_widgets' );
		$old  = get_option( 'mantrio_facts', null );

		foreach ( array( true, false ) as $older_first ) {
			$look = $this->look();
			$site = Sites::from_kit( reset( $kits ), array( 'name' => 'Smoke' ) );
			$id   = $site['id'];
			$go   = function ( $phone ) use ( $id ) {
				Sites::update(
					$id,
					static function ( $now ) use ( $phone ) {
						$now['facts']['phone']                    = $phone;
						$now['pages'][0]['seo']['description'] = $phone;

						return $now;
					}
				);
				$this->rest( 'POST', "/sites/$id/launch", array( 'publish' => true, 'front' => true, 'whole_site' => true ) );

				return $this->finish()['record'];
			};
			$undo = function ( $record ) {
				// Another request reads numbers as texts.
				wp_cache_flush();
				$plan = $this->rest( 'GET', '/undo', array( 'record' => $record ) )->get_data();
				$this->rest( 'POST', '/undo', array( 'record' => $record ) );
				$job = $this->finish();
				$this->check( 'done' === $job['status'], 'An undo ends with ' . $job['error'] );
				$this->check( ! in_array( __( 'the front page', 'mantrabrain-starter-sites' ), $plan['own'], true ), 'An undo says that somebody changed the front page, and nobody did.' );

				return array( $plan, $job );
			};

			Sites::write( $site );
			$one  = $go( '111' );
			$page = Sites::get( $id )['pages'][0]['post_id'];
			$two  = $go( '222' );

			if ( $older_first ) {
				$undo( $one );
				$this->check( get_post( $page ) && 'publish' === get_post_status( $page ), 'The undo of the older launch removes a page of the newer one.' );
				$undo( $two );
			} else {
				// A widget of the owner.
				$all      = get_option( 'widget_text', array() );
				$all[987] = array( 'title' => 'Smoke', 'text' => 'Mine' );
				update_option( 'widget_text', $all );
				$undo( $two );
				$facts = get_option( 'mantrio_facts' );
				$this->check( isset( $facts['phone'] ) && '111' === $facts['phone'], 'The undo of a second launch does not bring back the facts.' );
				$this->check( '111' === get_post_meta( $page, \Mantrio\Builder\Canvas::SEO_DESCRIPTION, true ) || defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ), 'The undo of a second launch does not bring back the text for search engines.' );
				$undo( $one );
				$all = get_option( 'widget_text' );
				$this->check( isset( $all[987] ), 'The undo of a launch takes away a widget of the owner.' );
			}

			Sites::delete( $id );
			History::remove( $one );
			History::remove( $two );
			null === $text ? delete_option( 'widget_text' ) : update_option( 'widget_text', $text );
			update_option( 'sidebars_widgets', $bars );

			foreach ( $this->look() as $what => $list ) {
				$this->check( ! array_diff_key( $list, $look[ $what ] ), "Two launches and two undos leave $what: " . implode( ', ', array_slice( array_keys( array_diff_key( $list, $look[ $what ] ) ), 0, 6 ) ) );
			}
		}

		$this->check( get_option( 'mantrio_facts', null ) === $old, 'Undo leaves the facts of a launch.' );
	}

	/**
	 * Values of a wrong type, and texts that are too long.
	 */
	private function input() {
		$odd = array( array( 1 ) );

		foreach ( array(
			'/styles' => array( 'styles' => array( 'font_heading' => $odd, 'colors' => array( 'primary' => $odd ) ) ),
			'/render' => array( 'site' => array( 'title' => $odd, 'pages' => array( 'x', array( 'slug' => $odd, 'seo' => 'x', 'sections' => array( 'x', array( 'section' => $odd ) ) ) ) ), 'sections' => array( 'header' ) ),
		) as $path => $data ) {
			try {
				$this->check( 500 > $this->rest( 'POST', $path, $data )->get_status(), "$path does not stand wrong types." );
			} catch ( Throwable $error ) {
				$this->check( false, "$path does not stand wrong types: " . $error->getMessage() );
			}
		}

		$field = array( 't' => array( 'type' => 'text' ) );

		foreach ( array( '<a href="https://example.org/x">link</a>', '<strong>words that go on</strong>', '&amp;&amp;&amp;' ) as $end ) {
			foreach ( array( 280, 290, 297, 299 ) as $length ) {
				$text = Library::clean_data( array( 't' => str_repeat( 'a', $length ) . $end ), $field )['t'];
				$this->check( ! preg_match( '/<[^>]*$|&[a-z]*$/', $text ) && substr_count( $text, '<' ) % 2 === 0, "A text is cut inside of $end." );
			}
		}

		foreach ( array( 'Which table? <inside>' => 'Which table? ‹inside›', 'Me <me@example.org>' => 'Me ‹me@example.org›', '5 < 6 <3' => '5 < 6 <3', '<b>bold</b> <br/>x' => 'bold x', '<img src=x onerror=y>z<odd onclick=y>' => 'z', '<script>x</script>y<STYLE>z</STYLE>' => 'y', '<o:p>Word</o:p>' => 'Word' ) as $typed => $kept ) {
			$this->check( \Mantrio\Core\Text::line( $typed ) === $kept, "A typed text is not kept as it should be: $typed" );
		}
		foreach ( array( '<<x>script>alert(1)<</x>/script>', '<scr<b>ipt>', '<x<y>>', '<a<b' ) as $typed ) {
			$this->check( ! preg_match( '~<[a-z/!?]~i', \Mantrio\Core\Text::line( $typed ) ), "A typed text can open a tag: $typed" );
		}

		return 'wrong types and long texts';
	}

	/**
	 * Sections that wait for a first entry, and lists the owner removed.
	 */
	private function needs() {
		$lists = 'Mantrio\\Lists\\Lists';
		$gone  = get_option( 'mantrio_lists_gone', null );
		$list  = $lists::make( 'recipe', array( 'many' => 'Smoke' ) );

		if ( is_wp_error( $list ) ) {
			return $list->get_error_message();
		}

		$data = array( 'title' => 'Smoke title', 'list' => $list['id'] );
		$html = Library::render( 'list-search', $data );
		$draw = static function () use ( $html ) {
			\Mantrio\Design\Needs::forget();

			return do_blocks( $html );
		};

		$this->check( false !== strpos( $draw(), 'Smoke title' ), 'A section with a list is not drawn.' );
		$lists::delete( $list['id'], true );
		$lists::mark_gone( $list );
		$this->check( '' === trim( $draw() ), 'A section stays after its list was removed.' );
		$this->check( $list['id'] === $lists::clean_field( 'list', $list['id'] ), 'A section forgets which list was removed.' );
		$this->check( ! $lists::used_by( array( 'pages' => array( array( 'id' => 'a', 'sections' => array( array( 'section' => 'list-search', 'data' => $data ) ) ) ) ) ), 'The launch makes a removed list again.' );

		$again = $lists::make( 'recipe' );
		$this->check( ! $lists::is_gone( $again['id'] ) && false !== strpos( $draw(), 'Smoke title' ), 'A list that begins again does not come back.' );
		$lists::delete( $again['id'], true );

		$this->check( '' === trim( do_blocks( '<!-- wp:group {"className":"mantrio-needs-type-nothing"} --><div class="wp-block-group mantrio-needs-type-nothing">Smoke</div><!-- /wp:group -->' ) ), 'A section of a type that is not there is drawn.' );
		null === $gone ? delete_option( 'mantrio_lists_gone' ) : update_option( 'mantrio_lists_gone', $gone );
		$kinds = 0;

		foreach ( Library::all() as $slug => $section ) {
			$kinds += empty( $section['needs'] ) ? 0 : 1;
		}

		return "$kinds sections that wait for something";
	}

	/**
	 * What a visitor types stays words, hidden text stays hidden, and what the owner changed is no sample any more.
	 */
	private function safe() {
		// Settings of a demo: repaired when Git shortened its texts, refused when it holds an object of a class.
		$read = static function ( $text ) {
			// PHP grumbles about broken data although the plugin asks it not to; here that is what is tested.
			set_error_handler( '__return_true' ); // phpcs:ignore
			$data = \Mantrio\Import\Importer::unserialize( $text );
			restore_error_handler();

			return $data;
		};
		$this->check( array( 'a' => 'short' ) === $read( 'a:1:{s:1:"a";s:9:"short";}' ), 'Settings with wrong lengths are not repaired.' );
		$this->check( is_array( $read( 'a:1:{i:0;O:8:"stdClass":1:{s:1:"x";i:3;}}' ) ), 'A header image of a demo is refused.' );

		foreach ( array( 'a:1:{i:0;O:8:"WP_Theme":0:{}}', 'a:1:{i:0;O:8:"stdClass":1:{s:1:"x";O:4:"Evil":0:{}}}', 'O:8:"stdClass":0:{}', 'a:1:{i:0;O:8:"stdClass":1:{s:1:"x";s:9:"y";O:4:"Evil":0:{}}}' ) as $evil ) {
			$this->check( '' === $read( $evil ), 'An object comes in with an import: ' . $evil );
		}

		foreach ( array( 'about_page' => 1, 'contact_page1' => 1, 'image_id_2' => 1, 'homepage' => 0, 'page_width' => 0 ) as $key => $is ) {
			$this->check( $is === preg_match( \Mantrio\Import\Setup::PAGE_KEY, $key ), 'Setting with the number of a page: ' . $key );
		}

		// A booking for yesterday is no booking. A birthday is in the past.
		foreach ( array( 'coming' => false, 'date' => true ) as $kind => $is_fine ) {
			$ask = array( 'kind' => $kind, 'need' => true, 'options' => array() );
			$this->check( ( '' === \Mantrio\Forms\Questions::check( $ask, '2020-01-31' )[1] ) === $is_fine, "A question of the kind $kind takes a day of 2020 wrongly." );
			$this->check( '' === \Mantrio\Forms\Questions::check( $ask, wp_date( 'Y-m-d' ) )[1], "A question of the kind $kind refuses today." );
		}

		$still = \Mantrio\Core\Text::still( '<p title="[gallery]">[gallery]</p><script>var a=[1];</script>[x]' );
		$this->check( '<p title="&#091;gallery&#093;">&#091;gallery&#093;</p><script>var a=[1];</script>&#091;x&#093;' === $still, 'Words of a visitor can call a shortcode.' );

		$part = static function ( $class, $text ) {
			return '<!-- wp:group {"className":"' . $class . '"} --><div class="wp-block-group ' . $class . '"><!-- wp:paragraph --><p>' . $text . '</p><!-- /wp:paragraph --></div><!-- /wp:group -->';
		};
		// By role and by a word in the link; the class is all there is, so it has to come back as it went.
		$when = \Mantrio\Design\When::clean( array( 'who' => 'in', 'roles' => array( 'shop_manager', 'x"y', 'administrator' ), 'link' => 'Spring Mail<', 'from' => '2020-01-05' ) );
		$this->check( $when === \Mantrio\Design\When::read( implode( ' ', \Mantrio\Design\When::classes( $when ) ) ) && 'spring-mail' === $when['link'] && array( 'shop_manager', 'xy', 'administrator' ) === $when['roles'], 'The rule for a section gets lost in its class.' );
		$this->check( array() === \Mantrio\Design\When::clean( array( 'roles' => array( 'editor' ) ) ), 'A role without a login hides a section.' );
		$seen = static function ( $class ) use ( $part ) {
			return false !== strpos( do_blocks( $part( $class, 'Smoke seen' ) ), 'Smoke seen' );
		};
		$for  = isset( $_GET['for'] ) ? $_GET['for'] : null; // phpcs:ignore
		unset( $_GET['for'] );
		$this->check( $seen( 'mantrio-who-in mantrio-role-administrator' ) && ! $seen( 'mantrio-who-in mantrio-role-subscriber' ) && $seen( 'mantrio-who-in mantrio-role-subscriber mantrio-role-administrator' ), 'A section for a role is shown to the wrong people.' );
		$no = $seen( 'mantrio-link-mail' );
		$_GET['for'] = 'mail';
		$this->check( ! $no && $seen( 'mantrio-link-mail' ) && ! $seen( 'mantrio-link-other' ), 'A section for a link is shown to the wrong people.' );
		unset( $_GET['for'] );
		if ( null !== $for ) {
			$_GET['for'] = $for;
		}
		$html = \Mantrio\Design\When::for_all( $part( 'mantrio-link-mail', 'Smoke secret' ) . $part( 'mantrio-who-in', 'Smoke secret' ) . $part( 'mantrio-until-20200101', 'Smoke old' ) . $part( 'plain', 'Smoke open' ) );
		$this->check( false === strpos( $html, 'secret' ), 'Text for members stands in descriptions.' );
		$this->check( false === strpos( $html, 'Smoke old' ), 'Text whose time is over stands in descriptions.' );
		$this->check( false !== strpos( $html, 'Smoke open' ), 'Open text is missing in descriptions.' );

		$lists   = 'Mantrio\\Lists\\Lists';
		$entries = 'Mantrio\\Lists\\Entries';
		$gone    = get_option( 'mantrio_lists_gone', null );
		$list    = $lists::make( 'recipe', array( 'many' => 'Smoke' ) );

		if ( is_wp_error( $list ) ) {
			return $list->get_error_message();
		}

		$entries::add_samples( $list, 2 );
		$ids = get_posts( array( 'post_type' => $lists::type( $list['id'] ), 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => $entries::SAMPLE ) );
		$this->check( count( $ids ) > 1, 'A list gets no samples.' );

		if ( $ids ) {
			update_post_meta( $ids[0], 'mantrio_smoke', '12' );
			$this->check( ! metadata_exists( 'post', $ids[0], $entries::SAMPLE ), 'A sample with a price of the owner is still a sample, and would be removed.' );
			$entries::remove_samples( $list['id'] );
			$this->check( (bool) get_post( $ids[0] ), 'An entry the owner changed is removed with the samples.' );
		}

		$lists::delete( $list['id'], true );
		foreach ( $ids as $id ) {
			wp_delete_post( $id, true );
		}
		null === $gone ? delete_option( 'mantrio_lists_gone' ) : update_option( 'mantrio_lists_gone', $gone );

		return 'shortcodes, hidden text and samples';
	}

	/**
	 * Nothing is saved without the button, and what is not saved is not lost.
	 */
	private function drafts() {
		$ask  = function ( $method, $path, $data = array() ) {
			return json_decode( wp_json_encode( $this->rest( $method, $path, $data )->get_data() ), true );
		};
		$site = $ask( 'POST', '/sites', array( 'title' => 'Smoke saved', 'pages' => array( array( 'title' => 'Home', 'home' => true, 'sections' => array() ) ) ) )['site'];
		$path = '/sites/' . $site['id'];
		$new  = array_merge( $site, array( 'title' => 'Smoke draft' ) );
		$ask( 'PUT', $path . '/draft', array( 'site' => $new, 'rev' => $site['rev'] ) );
		$now = $ask( 'GET', $path );
		$this->check( 'Smoke saved' === $now['site']['title'] && $now['site']['rev'] === $site['rev'], 'What is not saved changes the website.' );
		$this->check( isset( $now['draft']['site']['title'] ) && 'Smoke draft' === $now['draft']['site']['title'], 'What is not saved is lost.' );

		$me = get_current_user_id();
		wp_set_current_user( 0 );
		$this->check( null === \Mantrio\Builder\Drafts::get( $site['id'] ), 'Somebody else gets the draft.' );
		wp_set_current_user( $me );

		$ask( 'PUT', $path, array( 'site' => $new, 'rev' => $site['rev'] ) );
		$now = $ask( 'GET', $path );
		$this->check( 'Smoke draft' === $now['site']['title'] && null === $now['draft'], 'A draft stays after saving.' );
		$ask( 'PUT', $path . '/draft', array( 'site' => $new, 'rev' => $site['rev'], 'win' => 'one' ) );
		$ask( 'PUT', $path, array( 'site' => $new, 'rev' => $now['site']['rev'], 'win' => 'two' ) );
		$now = $ask( 'GET', $path );
		$this->check( 'one' === $now['draft']['win'] && $now['draft']['older'], 'Saving in one window loses what is not saved in another.' );
		$ask( 'DELETE', $path );
		$this->check( false === get_option( 'mantrio_draft_' . $site['id'] ), 'A draft stays after its website.' );

		$stars = do_blocks( '<!-- wp:paragraph --><p>★★★☆☆</p><!-- /wp:paragraph -->' );
		$this->check( 5 === substr_count( $stars, '<svg' ) && false === strpos( $stars, '★' ) && false !== strpos( $stars, 'aria-label="3 ' ), 'Stars are not drawn.' );

		return 'saved only by the button';
	}

	/**
	 * What search engines read about a page, before and after it is hidden.
	 */
	private function seo() {
		$id   = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Smoke found', 'post_content' => '<!-- wp:paragraph --><p>A sentence that is long enough to describe this page to a search engine.</p><!-- /wp:paragraph -->' ) );
		$keep = array( $GLOBALS['wp_query'], $GLOBALS['wp_the_query'], isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null );
		update_post_meta( $id, '_wp_page_template', \Mantrio\Builder\Canvas::TEMPLATE );
		$head = static function () use ( $id ) {
			$GLOBALS['wp_query']     = new WP_Query( array( 'page_id' => $id ) );
			$GLOBALS['wp_the_query'] = $GLOBALS['wp_query'];
			ob_start();
			\Mantrio\Builder\Meta::head();
			wp_robots();

			return ob_get_clean();
		};
		$ids  = static function () {
			$args = apply_filters( 'wp_sitemaps_posts_query_args', array( 'post_type' => 'page', 'fields' => 'ids', 'posts_per_page' => -1 ), 'page' );

			return ( new WP_Query( $args ) )->posts;
		};

		if ( ! \Mantrio\News\Article::has_seo() ) {
			$html = $head();
			preg_match( '#ld\+json">(.*?)</script>#s', $html, $found );
			$data = $found ? json_decode( $found[1], true ) : array();
			$this->check( isset( $data['@graph'] ) && array( 'WebSite', 'Organization', 'WebPage', 'BreadcrumbList' ) === array_column( $data['@graph'], '@type' ), 'Search engines are not told what a page is.' );
			$this->check( false !== strpos( $html, 'name="description"' ) && false !== strpos( $html, 'og:title' ), 'A page has no description or no title for networks.' );
			$this->check( false === strpos( $html, 'noindex' ) || ! get_option( 'blog_public' ), 'A page that is not hidden is kept out of search results.' );
		}
		$this->check( in_array( $id, $ids(), true ), 'A page is missing in the sitemap.' );

		update_post_meta( $id, \Mantrio\Builder\Canvas::SEO_HIDE, '1' );
		$html = $head();
		$this->check( false !== strpos( $html, 'noindex' ) && false === strpos( $html, 'ld+json' ), 'A hidden page can be found.' );
		$this->check( ! in_array( $id, $ids(), true ), 'A hidden page is in the sitemap.' );

		wp_delete_post( $id, true );
		list( $GLOBALS['wp_query'], $GLOBALS['wp_the_query'], $GLOBALS['post'] ) = $keep;

		$way  = \Mantrio\Builder\Sites::clean( array( 'title' => 'Smoke', 'pages' => array( array( 'title' => 'Thanks', 'seo' => array( 'hide' => true, 'image' => 'no-such-photo' ) ) ) ) );
		$this->check( ! is_wp_error( $way ) && true === $way['pages'][0]['seo']['hide'] && '' === $way['pages'][0]['seo']['image'], 'The studio does not keep that a page is hidden.' );

		return 'found, hidden, and the way to a page';
	}

	/**
	 * A service of one's own that knows only some ways to ask for JSON.
	 */
	private function ai() {
		$asked = array();
		$knows = 'json_object';
		$reply = static function ( $was, $args ) use ( &$asked, &$knows ) {
			$body    = json_decode( $args['body'], true );
			$way     = isset( $body['response_format']['type'] ) ? $body['response_format']['type'] : 'none';
			$asked[] = $way;
			$is_ok   = $way === $knows;

			return array(
				'headers'  => array(),
				'cookies'  => array(),
				'response' => array( 'code' => $is_ok ? 200 : 400, 'message' => '' ),
				'body'     => $is_ok ? '{"choices":[{"message":{"content":"{}"}}]}' : '{"error":{"message":"response_format is not known"}}',
			);
		};
		$service = new \Mantrio\Ai\Providers\Compatible( 'custom' );
		$schema  = array( 'type' => 'object', 'properties' => array(), 'required' => array(), 'additionalProperties' => false );
		$ask     = static function ( $model ) use ( $service, $schema, &$asked ) {
			$asked  = array();
			$answer = $service->ask( 'Smoke', 'Smoke', $schema, $model );

			return ( is_wp_error( $answer ) ? 'error' : $answer['text'] ) . ' ' . implode( ' ', $asked );
		};
		add_filter( 'pre_http_request', $reply, 2000, 2 );

		$this->check( '{} json_schema json_object' === $ask( 'smoke-a' ), 'A service without JSON schemas is not asked again in another way.' );
		$this->check( '{} json_object' === $ask( 'smoke-a' ), 'What a service can do is not remembered.' );
		$knows = 'none';
		$this->check( '{} json_schema json_object none' === $ask( 'smoke-b' ), 'A service that knows no response_format gets no answer.' );
		$knows = 'nothing';
		$this->check( 'error json_schema json_object none' === $ask( 'smoke-c' ), 'A service that turns everything away does not end in an error.' );

		remove_filter( 'pre_http_request', $reply, 2000 );
		foreach ( array( 'smoke-a', 'smoke-b' ) as $model ) {
			delete_transient( 'mantrio_json_' . md5( untrailingslashit( (string) \Mantrio\Core\Settings::get( 'ai_base_url' ) ) . '|' . $model ) );
		}

		return 'three ways to ask for JSON';
	}

	/**
	 * Pages of other builders, each with a title, a text, a button and two columns.
	 */
	private function move() {
		$item = static function ( $type, $set, $in = array() ) {
			return array( 'id' => substr( md5( $type . wp_json_encode( $set ) . count( $in ) ), 0, 7 ), 'elType' => in_array( $type, array( 'container', 'section', 'column' ), true ) ? $type : 'widget', 'widgetType' => $type, 'settings' => $set, 'elements' => $in );
		};
		$node = static function ( $id, $type, $parent, $at, $set = array() ) {
			return (object) array( 'node' => $id, 'type' => $type, 'parent' => $parent, 'position' => $at, 'settings' => (object) $set );
		};
		$code = static function ( $p, $title, $text, $button ) {
			return "[{$p}row][{$p}column width=\"1/2\"]$title{$text}[/{$p}column][{$p}column width=\"1/2\"]{$button}[/{$p}column][/{$p}row]";
		};
		$all  = array(
			'Elementor'      => array( '', array( '_elementor_edit_mode' => 'builder', '_elementor_data' => wp_slash( wp_json_encode( array( $item( 'section', array(), array( $item( 'column', array( '_column_size' => 50 ), array( $item( 'heading', array( 'title' => 'Smoke title' ) ), $item( 'text-editor', array( 'editor' => '<p>Smoke text</p>' ) ) ) ), $item( 'column', array( '_column_size' => 50 ), array( $item( 'button', array( 'text' => 'Smoke button', 'link' => array( 'url' => 'https://example.com/' ) ) ) ) ) ) ) ) ) ) ) ),
			'Beaver Builder' => array( '', array( '_fl_builder_enabled' => 1, '_fl_builder_data' => array( 'r' => $node( 'r', 'row', null, 0 ), 'g' => $node( 'g', 'column-group', 'r', 0 ), 'c' => $node( 'c', 'column', 'g', 0, array( 'size' => 50 ) ), 'd' => $node( 'd', 'column', 'g', 1, array( 'size' => 50 ) ), 'h' => $node( 'h', 'module', 'c', 0, array( 'type' => 'heading', 'heading' => 'Smoke title', 'tag' => 'h2' ) ), 't' => $node( 't', 'module', 'c', 1, array( 'type' => 'rich-text', 'text' => '<p>Smoke text</p>' ) ), 'b' => $node( 'b', 'module', 'd', 0, array( 'type' => 'button', 'text' => 'Smoke button', 'link' => 'https://example.com/' ) ) ) ) ),
			'Bricks'         => array( '', array( '_bricks_page_content_2' => array( array( 'id' => 's', 'name' => 'section', 'parent' => 0, 'children' => array( 'h', 't', 'b' ), 'settings' => array() ), array( 'id' => 'h', 'name' => 'heading', 'parent' => 's', 'children' => array(), 'settings' => array( 'text' => 'Smoke title', 'tag' => 'h2' ) ), array( 'id' => 't', 'name' => 'text', 'parent' => 's', 'children' => array(), 'settings' => array( 'text' => '<p>Smoke text</p>' ) ), array( 'id' => 'b', 'name' => 'button', 'parent' => 's', 'children' => array(), 'settings' => array( 'text' => 'Smoke button', 'link' => array( 'type' => 'external', 'url' => 'https://example.com/' ) ) ) ) ) ),
			'Divi'           => array( '[et_pb_section]' . $code( 'et_pb_', '[et_pb_heading title="Smoke title"][/et_pb_heading]', '[et_pb_text]<p>Smoke text</p>[/et_pb_text]', '[et_pb_button button_text="Smoke button" button_url="https://example.com/"][/et_pb_button]' ) . '[/et_pb_section]', array() ),
			'WPBakery'       => array( $code( 'vc_', '[vc_custom_heading text="Smoke title"]', '[vc_column_text]<p>Smoke text</p>[/vc_column_text]', '[vc_btn title="Smoke button" link="url:https%3A%2F%2Fexample.com%2F"]' ), array() ),
			''               => array( '<!-- wp:heading --><h2>Smoke title</h2><!-- /wp:heading --><!-- wp:paragraph --><p>Smoke text</p><!-- /wp:paragraph --><!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link" href="https://example.com/">Smoke button</a></div><!-- /wp:button --></div><!-- /wp:buttons -->', array() ),
		);

		foreach ( $all as $name => $page ) {
			$id   = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'Smoke', 'post_content' => wp_slash( $page[0] ), 'meta_input' => $page[1] ) );
			$post = get_post( $id );
			$made = wp_json_encode( \Mantrio\Move\Mover::sections( \Mantrio\Move\Builders::read( $post ) ), JSON_UNESCAPED_SLASHES );

			$this->check( \Mantrio\Move\Builders::of( $post ) === $name, "A page of $name is not known." );
			foreach ( array( 'Smoke title', 'Smoke text', 'Smoke button', 'https://example.com/' ) as $text ) {
				$this->check( false !== strpos( $made, $text ), "Moving in from $name loses: $text" );
			}
			wp_delete_post( $id, true );
		}

		// Patterns of themes: words in groups in a quote, a photo of the theme behind an empty cover in a column, and a path that leads out of it.
		$dir  = get_stylesheet_directory() . '/smoke-photo.webp';
		$url  = get_stylesheet_directory_uri() . '/smoke-photo.webp';
		$is   = @copy( MANTRIO_DIR . 'assets/photos/tower.webp', $dir ); // phpcs:ignore
		$text = '<!-- wp:columns --><div><!-- wp:column --><div><!-- wp:cover {"url":"' . $url . '","customOverlayColor":"#666666"} --><div></div><!-- /wp:cover --></div><!-- /wp:column --><!-- wp:column --><div><!-- wp:quote --><blockquote><!-- wp:group --><div><!-- wp:paragraph --><p>Smoke words</p><!-- /wp:paragraph --></div><!-- /wp:group --><cite>Smoke name<br>Town</cite></blockquote><!-- /wp:quote --></div><!-- /wp:column --></div><!-- /wp:columns -->';
		$id   = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'Smoke', 'post_content' => wp_slash( $text ) ) );
		$made = wp_json_encode( \Mantrio\Move\Mover::sections( \Mantrio\Move\Builders::read( get_post( $id ) ) ) );
		$this->check( false !== strpos( $made, 'Smoke words' ) && false !== strpos( $made, 'Smoke name, Town' ), 'Moving a pattern loses the words of a quote.' );
		$photo = \Mantrio\Import\Importer::find_image( $url );
		if ( $is ) {
			$this->check( $photo && false !== strpos( $made, '"kind":"photo","photo":' . $photo ) && false === strpos( $made, '666666' ), 'Moving a pattern loses the photo of the theme.' );
			$this->check( \Mantrio\Builder\Photos::from_site( $url ) === $photo, 'A photo of the theme is copied twice.' );
			unlink( $dir ); // phpcs:ignore
		}
		foreach ( array( get_theme_root_uri() . '/../../wp-config.php', get_theme_root_uri() . '/%2e%2e/%2e%2e/wp-config.php', get_stylesheet_directory_uri() . '/style.css' ) as $bad ) {
			$this->check( 0 === \Mantrio\Builder\Photos::from_site( $bad ), "A file that is no photo of a theme was copied: $bad" );
		}
		$photo && wp_delete_attachment( $photo, true );
		wp_delete_post( $id, true );

		// A very long tag, as page builders write them.
		$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'Smoke', 'post_content' => '[et_pb_section ' . str_repeat( 'some_setting="a value of a setting" ', 3000 ) . '][et_pb_row][et_pb_column][et_pb_text]<p>Smoke text</p>[/et_pb_text][/et_pb_column][/et_pb_row][/et_pb_section]' ) );
		$this->check( false !== strpos( wp_json_encode( \Mantrio\Move\Mover::sections( \Mantrio\Move\Builders::read( get_post( $id ) ) ) ), 'Smoke text' ), 'A page with a very long tag is read as empty.' );
		wp_delete_post( $id, true );

		// The page of a launch that cannot be copied stays as it is, a private page stays private, and a live page is no draft.
		foreach ( array( 'full' => 'publish', 'private' => 'private', 'draft' => 'publish' ) as $what => $status ) {
			$id   = wp_insert_post( array( 'post_type' => 'page', 'post_status' => $status, 'post_title' => 'Smoke', 'post_content' => '<!-- wp:paragraph --><p>Smoke before</p><!-- /wp:paragraph -->' ) );
			$made = \Mantrio\Move\Mover::make( array( $id ), 'theme' );
			$site = Sites::get( $made['site']['id'] );

			if ( 'draft' === $what ) {
				// As a launch leaves it that was stopped on the way.
				$site['pages'][0]['post_id'] = $id;
				$site['pages'][0]['hash']    = '';
				Sites::write( $site );
			}

			$refuse = static function ( $sql ) {
				return false !== strpos( $sql, 'mantrio_before_' ) && preg_match( '/^\s*(INSERT|UPDATE)/i', $sql ) ? 'INSERT INTO there_is_no_such_table VALUES (1)' : $sql;
			};
			if ( 'full' === $what ) {
				add_filter( 'query', $refuse );
			}
			$this->rest( 'POST', '/sites/' . $site['id'] . '/launch', array( 'publish' => 'draft' !== $what, 'replace' => 'draft' !== $what ) );
			$job = $this->finish();
			remove_filter( 'query', $refuse );
			clean_post_cache( $id );
			$post = get_post( $id );

			$this->check( $status === $post->post_status, "Launch in place of a page ($what): it is {$post->post_status} now." );
			$this->check( 'private' === $what || false !== strpos( $post->post_content, 'wp:paragraph --><p>Smoke before' ), "Launch in place of a page ($what): its text is gone." );
			$this->check( ( 'full' === $what ? 'failed' : 'done' ) === $job['status'], "Launch in place of a page ($what): it ended with {$job['status']}." );

			if ( 'failed' === $job['status'] ) {
				Job::cancel();
			}
			$this->rest( 'POST', '/undo', array( 'record' => $job['record'] ) );
			$this->finish();
			History::remove( $job['record'] );
			Sites::delete( $site['id'] );
			wp_delete_post( $id, true );
		}

		return count( $all ) . ' ways a page can be built, 3 launches in place of a page';
	}

	/**
	 * Conditions, dynamic data, and the blocks in the editor.
	 *
	 * @return string
	 */
	private function blocks() {
		$photo = '<!-- wp:image --><figure class="wp-block-image"><img src="https://example.org/a.jpg" alt=""/></figure><!-- /wp:image -->';
		foreach ( array( '', 'one', 'both' ) as $n => $which ) {
			$html = do_blocks( '<!-- wp:group {"className":"mantrio-ba"} --><div class="wp-block-group mantrio-ba">' . str_repeat( $photo, $n ) . '</div><!-- /wp:group -->' );
			$this->check( substr_count( $html, '<img' ) === $n && ( 2 === $n ) === ( false !== strpos( $html, 'mantrio-ba' ) ) && ( $n || '' === trim( $html ) ), "Before and after is wrong with $n photos." );
		}

		// WordPress.org lists what these files say. A file without a script of the editor is left out there.
		foreach ( glob( MANTRIO_DIR . 'blocks/*/block.json' ) as $file ) {
			$about = wp_json_file_decode( $file, array( 'associative' => true ) );
			$name  = 'mantrio/' . basename( dirname( $file ) );
			$type  = \WP_Block_Type_Registry::get_instance()->get_registered( $name );
			$this->check( $type && isset( $about['name'], $about['title'], $about['description'], $about['editorScript'] ) && $about['name'] === $name && 0 === strpos( $about['icon'], '<svg ' ), "The block $name is not complete." );
			$this->check( $type && $type->render_callback && false === strpos( (string) $type->icon, '<' ), "The block $name is not registered well." );
		}
		foreach ( array_keys( \WP_Block_Type_Registry::get_instance()->get_all_registered() ) as $name ) {
			$this->check( 0 !== strpos( $name, 'mantrio/' ) || is_file( MANTRIO_DIR . 'blocks/' . substr( $name, 8 ) . '/block.json' ), "WordPress.org does not see the block $name." );
		}

		$box = static function ( $class ) {
			return do_blocks( '<!-- wp:group {"className":"' . $class . '"} --><div class="wp-block-group ' . $class . '">here</div><!-- /wp:group -->' );
		};
		$day = static function ( $days ) {
			return wp_date( 'Ymd', time() + $days * DAY_IN_SECONDS );
		};
		$was = get_current_user_id();

		wp_set_current_user( 0 );
		foreach ( array( 'mantrio-who-in' => false, 'mantrio-who-out' => true, 'mantrio-role-administrator' => false, 'mantrio-from-' . $day( 2 ) => false, 'mantrio-from-' . $day( 0 ) => true, 'mantrio-until-' . $day( -2 ) => false, 'mantrio-until-' . $day( 0 ) => true, 'mantrio-days-' . wp_date( 'N' ) => true, 'mantrio-days-' . ( 1 + (int) wp_date( 'N' ) % 7 ) => false, 'some-mantrio-who-in' => true ) as $class => $shown ) {
			$this->check( $shown === ( false !== strpos( $box( $class ), 'here' ) ), "The condition $class is not kept." );
		}
		wp_set_current_user( $was );
		$this->check( false !== strpos( $box( 'mantrio-who-in' ), 'here' ), 'People who are logged in do not see what is for them.' );

		// An entry that shows its own first words, and has no summary: it must not draw itself without end.
		foreach ( array( '<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"mantrio/data","args":{"key":"entry:excerpt"}}}}} --><p>n</p><!-- /wp:paragraph -->', '<!-- wp:paragraph --><p><span class="mantrio-data" data-mantrio-data="entry:excerpt">n</span></p><!-- /wp:paragraph -->' ) as $loop ) {
			$id              = wp_insert_post( array( 'post_title' => 'Smoke loop', 'post_status' => 'publish', 'post_content' => $loop . '<!-- wp:paragraph --><p>Smoke words</p><!-- /wp:paragraph -->' ) );
			$GLOBALS['post'] = get_post( $id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			setup_postdata( $GLOBALS['post'] );
			$this->check( 2 === substr_count( apply_filters( 'the_content', get_the_content() ), 'Smoke words' ), 'The first words of an entry are not shown in it.' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
			$this->check( false !== strpos( get_the_excerpt(), 'Smoke words' ), 'An entry that shows its first words has no summary.' );
			wp_reset_postdata();
			$GLOBALS['post'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			wp_delete_post( $id, true );
		}

		// What an author writes into the link of a window stays what it is.
		$html   = do_blocks( '<!-- wp:mantrio/window --><!-- wp:html --><a class="wp-block-button__link" title=\' href="\' rel="nofollow" data-x=\' onmouseover=alert(1) \'>Open</a><!-- /wp:html --><!-- wp:paragraph --><p>In</p><!-- /wp:paragraph --><!-- /wp:mantrio/window -->' );
		$button = new WP_HTML_Tag_Processor( $html );
		$this->check( $button->next_tag( 'button' ) && ! $button->get_attribute_names_with_prefix( 'on' ), 'The button of a window takes a script out of its link.' );

		// An entry with a password tells its facts only to who knows it.
		$post = new WP_Post( (object) array( 'ID' => 0, 'post_password' => 'pw' ) );
		foreach ( array( '' => false, 'pw' => true ) as $word => $shown ) {
			wp_set_current_user( 0 );
			$ask = new WP_REST_Request( 'GET', '/' );
			$ask->set_param( 'password', $word );
			$data = Mantrio\Lists\Lists::hide_facts( new WP_REST_Response( array( 'meta' => array( 'mantrio_price' => 1 ) ) ), $post, $ask )->get_data();
			$this->check( $shown === isset( $data['meta']['mantrio_price'] ), 'An entry with a password tells its facts to anybody, or to nobody.' );
		}
		wp_set_current_user( $was );

		// Fields of an entry: only those that somebody with the right to it has shown.
		$option = get_option( Types::OPTION );
		delete_option( Types::OPTION );
		$id   = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'A & B <i>c</i>', 'post_content' => 'x' ) );
		$bind = '<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"' . Data::SOURCE . '","args":{"key":"field:smoke_a","before":"Now: "}}}}} --><p></p><!-- /wp:paragraph --><!-- wp:paragraph --><p>Dear <span class="mantrio-data" data-mantrio-data="visitor:name" data-mantrio-other="friend">x</span> of <span class="mantrio-data" data-mantrio-data="site:year">1</span></p><!-- /wp:paragraph -->';
		add_post_meta( $id, 'smoke_a', '<b>5</b> > 4' );
		add_post_meta( $id, '_smoke_b', 'secret' );
		$GLOBALS['post'] = get_post( $id );
		wp_set_current_user( 0 );
		$this->check( false === strpos( do_blocks( $bind ), 'Now:' ), 'A field is shown that nobody has released.' );
		wp_set_current_user( $was );
		wp_update_post( wp_slash( array( 'ID' => $id, 'post_content' => $bind ) ) );
		$GLOBALS['post'] = get_post( $id );
		wp_set_current_user( 0 );
		$html = do_blocks( $bind );
		$this->check( false !== strpos( $html, 'Now: 5 &gt; 4' ) || false !== strpos( $html, 'Now: &lt;b&gt;5&lt;/b&gt; &gt; 4' ), 'A released field is not shown, or not escaped: ' . $html );
		$this->check( false !== strpos( $html, 'Dear friend of ' . wp_date( 'Y' ) ), 'A dynamic word is not filled in: ' . $html );
		$this->check( '' === Data::value( 'field:_smoke_b', $id ) && '' === Data::clean( 'user:pass' ), 'A private field can be read.' );
		wp_update_post( array( 'ID' => $id, 'post_password' => 'x' ) );
		$this->check( '' === Data::value( 'entry:excerpt', $id ), 'An entry with a password shows its text.' );
		wp_set_current_user( $was );
		wp_delete_post( $id, true );
		$option ? update_option( Types::OPTION, $option ) : delete_option( Types::OPTION );
		unset( $GLOBALS['post'] );

		// A window that a button opens, and one that comes back with an answer of its form.
		$box  = '<!-- wp:mantrio/window {"name":"Sizes"} --><!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#" target="_blank">All sizes</a></div><!-- /wp:button --></div><!-- /wp:buttons --><!-- wp:html -->%s<!-- /wp:html --><!-- /wp:mantrio/window -->';
		$html = do_blocks( sprintf( $box, '<p>inside</p>' ) );
		$this->check( preg_match( '~<button type="button" popovertarget="([^"]+)"[^>]*>All sizes</button>~', $html, $m ) && false !== strpos( $html, 'id="' . $m[1] . '" role="dialog" aria-label="Sizes" popover>' ) && 1 === substr_count( $html, 'inside' ) && false === strpos( $html, 'target="_blank"' ), 'The button opens no window: ' . $html );
		$this->check( false === strpos( do_blocks( sprintf( $box, '<p class="mantrio-form__done">Thanks</p>' ) ), ' popover>' ), 'The answer to a form stays in a closed window.' );
		$this->check( false !== strpos( do_blocks( '<!-- wp:mantrio/way /-->' ), 'aria-current="page"' ) || is_front_page(), 'The way to a page is empty.' );

		// What the editor offers.
		$ready = Group::ready();
		foreach ( $ready as $name => $row ) {
			$roots = array_filter(
				parse_blocks( trim( $row[3] ) ),
				static function ( $block ) {
					return $block['blockName'];
				}
			);
			$this->check( 1 === count( $roots ), "The ready block $name is not one block." );
			$this->check( isset( Group::ICONS[ $name ] ), "The ready block $name has no icon." );
		}
		foreach ( Group::ICONS as $name => $icon ) {
			$this->check( Classes::has_icon( $icon ), "The icon $icon of $name does not exist." );
		}
		foreach ( Library::all() as $slug => $section ) {
			$this->check( false === strpos( Library::render( $slug, Library::example( $section ) ), 'wp:shortcode' ), "The section $slug writes a shortcode into the page." );
		}

		return count( $ready ) . ' ready blocks, conditions and dynamic data';
	}

	private function finish() {
		$until = time() + 300;

		do {
			$this->rest( 'POST', '/job/advance' );
			$job = Job::status();
		} while ( $job && 'running' === $job['status'] && time() < $until );

		return $job;
	}

	/**
	 * The site as visitors and owners know it.
	 *
	 * @return array[]
	 */
	private function look() {
		global $wpdb;

		// phpcs:disable WordPress.DB
		$posts = $wpdb->get_results( "SELECT ID, MD5(CONCAT_WS('|',post_type,post_status,post_title,post_name,post_parent,menu_order,post_content)) h FROM $wpdb->posts WHERE post_status <> 'auto-draft' AND post_type <> 'revision'", OBJECT_K );
		$terms = $wpdb->get_results( "SELECT x.term_taxonomy_id, CONCAT_WS('|',t.name,t.slug,x.taxonomy,x.parent,x.count) h FROM $wpdb->terms t JOIN $wpdb->term_taxonomy x ON x.term_id = t.term_id", OBJECT_K );
		// phpcs:enable

		$files = array();
		$dir   = wp_upload_dir( null, false )['basedir'];
		if ( is_dir( $dir ) ) {
			foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) ) as $file ) {
				$files[ substr( $file, strlen( $dir ) ) ] = 1;
			}
		}

		return array( 'pages and posts' => wp_list_pluck( $posts, 'h' ), 'menus and terms' => wp_list_pluck( $terms, 'h' ), 'options' => $this->options( false ), 'files' => $files );
	}

	/**
	 * @param bool $own Those of the plugin, or all others.
	 * @return string[]
	 */
	private function options( $own ) {
		global $wpdb;

		$list = array();
		$skip = '/^(_transient|_site_transient|cron$|rewrite_rules$|recently_edited$|fresh_site$|ambikly_page_urls$|woocommerce_email_|action_scheduler|wp_calendar_block_has_published_posts$|.*_children$)/';

		foreach ( $wpdb->get_results( "SELECT option_name, option_value, autoload FROM $wpdb->options", ARRAY_N ) as $row ) { // phpcs:ignore WordPress.DB
			$is_own = 0 === strpos( $row[0], 'mantrio_' ) || 0 === strpos( $row[0], 'mantrabrain_starter_sites_' );

			if ( $own && $is_own ) {
				$list[ $row[0] ] = $row;
			} elseif ( ! $own && ! $is_own && ! preg_match( $skip, $row[0] ) ) {
				if ( 0 === strpos( $row[0], 'theme_mods_' ) ) {
					// WordPress notes there on its own that a theme has no extra CSS.
					$mods = (array) maybe_unserialize( $row[1] );
					unset( $mods['custom_css_post_id'] );
					$row[1] = serialize( $mods ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
					if ( ! $mods ) {
						continue;
					}
				}
				$list[ $row[0] ] = md5( $row[1] );
			}
		}

		return $list;
	}

	/*
	 * REST API.
	 */

	private function rest( $method = '', $path = '', $data = array() ) {
		if ( '' === $method ) {
			return $this->rights();
		}

		$request = new WP_REST_Request( $method, '/mantrio/v1' . $path );
		$request->set_header( 'content-type', 'application/json' );
		$request->set_body( wp_json_encode( (object) $data ) );

		return rest_do_request( $request );
	}

	private function rights() {
		$who  = array( 'administrator' => array( 'build', 'ai', 'import', 'manage' ), 'editor' => array( 'build', 'ai' ), 'author' => array(), 'subscriber' => array(), 'nobody' => array() );
		$ids  = array( 'nobody' => 0 );
		$now  = get_current_user_id();
		$seen = array();
		$rows = array();
		$roles = Mantrio\Core\Settings::get( 'roles_build' );

		// Whoever has changed the roles has changed the table.
		if ( array( 'administrator', 'editor' ) !== $roles || array( 'administrator', 'editor' ) !== Mantrio\Core\Settings::get( 'roles_ai' ) ) {
			return 'left out, because the roles in the settings were changed';
		}

		foreach ( array( 'administrator', 'editor', 'author', 'subscriber' ) as $role ) {
			$name = 'smoke-' . strtolower( wp_generate_password( 10, false ) );
			$id   = wp_insert_user( array( 'user_login' => $name, 'user_pass' => wp_generate_password( 30 ), 'user_email' => $name . '@example.org', 'role' => $role ) );

			if ( is_wp_error( $id ) ) {
				$this->bad[] = $id->get_error_message();

				return 'no users';
			}

			$ids[ $role ]  = $id;
			$this->users[] = $id;
		}

		foreach ( rest_get_server()->get_routes( 'mantrio/v1' ) as $route => $handlers ) {
			foreach ( $handlers as $handler ) {
				if ( '/mantrio/v1' === $route || empty( $handler['methods'] ) ) {
					continue;
				}

				$method = key( $handler['methods'] );
				$name   = $method . ' ' . preg_replace( '~\(\?P<.*?\)(?=/|$)~', '*', substr( $route, strlen( '/mantrio/v1' ) ) );
				$line   = str_pad( $name, 26 );
				$this->check( ! empty( $handler['permission_callback'] ), "$name has no check of rights." );

				foreach ( $who as $role => $rights ) {
					wp_set_current_user( $ids[ $role ] );
					$may   = ! empty( $handler['permission_callback'] ) && true === call_user_func( $handler['permission_callback'], new WP_REST_Request( $method, $route ) );
					$line .= ' ' . str_pad( $may ? 'yes' : '-', 13 );

					if ( isset( self::RIGHTS[ $name ] ) ) {
						$this->check( in_array( self::RIGHTS[ $name ], $rights, true ) === $may, "$name: wrong answer for $role." );
					} else {
						$this->check( false, "$name is missing in the table RIGHTS." );
					}
				}

				$rows[]        = $line;
				$seen[ $name ] = true;
			}
		}

		wp_set_current_user( $now );
		WP_CLI::log(
			str_pad( 'route', 26 ) . ' ' . implode(
				' ',
				array_map(
					static function ( $role ) {
						return str_pad( $role, 13 );
					},
					array_keys( $who )
				)
			)
		);
		array_map( array( 'WP_CLI', 'log' ), $rows );

		foreach ( array_diff_key( self::RIGHTS, $seen ) as $name => $right ) {
			$this->bad[] = "The route $name is gone.";
		}

		return count( $rows ) . ' routes';
	}

	/*
	 * Afterwards.
	 */

	/**
	 * Put the own options back and delete the users. Also when the test stops in the middle.
	 */
	public function clean() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/user.php';
		foreach ( $this->users as $id ) {
			is_multisite() ? wpmu_delete_user( $id ) : wp_delete_user( $id );
		}
		$this->users = array();

		// phpcs:disable WordPress.DB
		foreach ( array_diff_key( $this->options( true ), $this->own ) as $name => $row ) {
			delete_option( $name );
		}
		foreach ( $this->own as $name => $row ) {
			$wpdb->replace( $wpdb->options, array( 'option_name' => $row[0], 'option_value' => $row[1], 'autoload' => $row[2] ) );
		}
		// phpcs:enable
		wp_cache_flush();
		wp_clear_scheduled_hook( Job::CRON );
	}
};

if ( is_multisite() ) {
	require_once ABSPATH . 'wp-admin/includes/ms.php';
}

$smoke->run( $args );
