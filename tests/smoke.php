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
use Mantrio\Builder\Addresses;
use Mantrio\Builder\Bar;
use Mantrio\Builder\Hours;
use Mantrio\Builder\Language;
use Mantrio\Builder\Spoken;
use Mantrio\Builder\Sign;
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
	 * File with the options, for the case that a run is stopped.
	 *
	 * @var string
	 */
	private $copy = '';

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
		'POST /sign'              => 'manage',
		'POST /keys'              => 'manage',
		'POST /language'          => 'manage',
		'GET /ai/models'          => 'manage',
		'POST /forms/key'         => 'manage',
		'GET /forms/lists'        => 'manage',
		'POST /forms/test'        => 'manage',
		'POST /forms/mail'        => 'manage',
		'GET /news'               => 'build',
		'GET /patterns'           => 'build',
		'GET /sites/*/share'      => 'build',
		'POST /sites/*/share'     => 'build',
		'POST /note'              => 'only with the secret of a link',
		'POST /answer'            => 'only with the secret of a link',
		'POST /render'            => 'build',
		'POST /menu'              => 'build',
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
		'GET /photos'             => 'build',
		'POST /photos'            => 'build',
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
		'GET /reviews/ask'        => 'build',
		'GET /reviews/*'          => 'build',
		'POST /reviews/*'         => 'build',
		'POST /reviews'           => 'build',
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
		'GET /agent'              => 'manage',
		'POST /agent'             => 'manage',
		'GET /agent/pulse/*'      => 'build',
		'GET /agent/look'         => 'build',
		'GET /sites/*/file'       => 'build',
		'POST /sites/*/file'      => 'build',
		'POST /file'              => 'build',
		'POST /file/*'            => 'build',
		'DELETE /file/*'          => 'build',
		'POST /agent/look/*'      => 'build',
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

		// Two runs at the same time would put back what the other one has changed.
		global $wpdb;
		if ( '0' === (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', 'mantrio_smoke_' . md5( DB_NAME . $wpdb->options ) ) ) ) { // phpcs:ignore WordPress.DB
			WP_CLI::error( 'Another run of these tests is going on. Wait for it.' );
		}

		// A run that was stopped by force has put nothing back. Its copy does it now.
		$this->copy = get_temp_dir() . 'mantrio-smoke-' . md5( DB_NAME . $wpdb->options . wp_salt() ) . '.txt';
		$left       = is_file( $this->copy ) ? json_decode( (string) base64_decode( (string) file_get_contents( $this->copy ) ), true ) : null; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions, WordPress.WP.AlternativeFunctions
		$this->own  = array();
		if ( $left ) {
			WP_CLI::warning( 'The last run was stopped. Its changes are taken back first.' );
			$this->own = array_map(
				static function ( $row ) {
					return array_map( 'base64_decode', $row ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- Options can have any bytes.
				},
				$left
			);
			$this->clean();
		}

		$this->own = $this->options( true );
		touch( $this->copy ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		chmod( $this->copy, 0600 ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- Keys can stand in it.
		file_put_contents( $this->copy, base64_encode( (string) wp_json_encode( array_map( static function ( $row ) { return array_map( 'base64_encode', array_values( $row ) ); }, $this->own ) ) ) ); // phpcs:ignore
		register_shutdown_function( array( $this, 'clean' ) );

		foreach ( array( 'sections', 'frames', 'kits', 'launch', 'places', 'keep', 'input', 'blocks', 'needs', 'safe', 'drafts', 'share', 'addresses', 'sign', 'contact', 'seo', 'ai', 'move', 'agent', 'helper', 'shop', 'sight', 'language', 'spoken', 'photos', 'points', 'rhythm', 'screens', 'films', 'files', 'reviews', 'rest' ) as $part ) {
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
	 * A link for others, their answer, and what an add-on may count on.
	 */
	private function share() {
		$site = json_decode( wp_json_encode( $this->rest( 'POST', '/sites', array( 'title' => 'Smoke share', 'pages' => array( array( 'title' => 'Home', 'home' => true, 'sections' => array( array( 'section' => 'contact-form', 'data' => array( 'title' => 'Hello', 'pro_pay' => 'full', 'pro_amount' => 20, 'other' => 'x', 'fields' => array( array( 'kind' => 'mail', 'label' => 'Mail', 'need' => true, 'pro_if' => 'A' ) ) ) ) ) ) ) ) )->get_data() ), true )['site'];
		$path = '/sites/' . $site['id'];
		$data = $site['pages'][0]['sections'][0]['data'];
		$this->check( isset( $data['pro_pay'], $data['pro_amount'] ) && ! isset( $data['other'] ) && 'A' === $data['fields'][0]['pro_if'], 'What the add-on keeps in a form is lost, or something else is kept.' );

		// An add-on may ask for more than a name. Here it is about Mantrio alone.
		remove_all_filters( 'mantrio_share_asks' );
		remove_all_filters( 'mantrio_share_answer' );

		$on   = $this->rest( 'POST', $path . '/share', array( 'do' => 'on' ) )->get_data();
		$link = rawurldecode( explode( 'mantrio_share=', $on['url'] )[1] );
		$me   = get_current_user_id();
		$_SERVER['REMOTE_ADDR'] = '192.0.2.' . wp_rand( 1, 250 );
		wp_set_current_user( 0 );
		$this->check( 403 === $this->rest( 'POST', '/answer', array( 'link' => $site['id'] . '.' . str_repeat( 'a', 40 ), 'name' => 'A', 'rev' => $site['rev'] ) )->get_status(), 'An answer is taken without the secret of the link.' );
		$this->check( 409 === $this->rest( 'POST', '/answer', array( 'link' => $link, 'name' => 'A', 'rev' => $site['rev'] + 1 ) )->get_status(), 'An answer is taken for a website nobody has seen.' );
		$this->check( 400 === $this->rest( 'POST', '/answer', array( 'link' => $link, 'name' => ' ', 'rev' => $site['rev'] ) )->get_status(), 'An answer is taken without a name.' );
		$this->check( 200 === $this->rest( 'POST', '/answer', array( 'link' => $link, 'name' => 'Anna', 'rev' => $site['rev'] ) )->get_status(), 'An answer is not taken.' );
		wp_set_current_user( $me );
		$got = $this->rest( 'GET', $path . '/share' )->get_data()['answer'];
		$this->check( 'Anna' === $got['name'] && ! $got['changed'], 'The answer does not reach the studio.' );
		$this->rest( 'PUT', $path, array( 'site' => array_merge( $site, array( 'title' => 'Smoke other' ) ), 'rev' => $site['rev'] ) );
		$this->check( $this->rest( 'GET', $path . '/share' )->get_data()['answer']['changed'], 'Nobody sees that the website has changed after the answer.' );
		$this->rest( 'DELETE', $path );

		// A form that takes money does not work as a free one.
		$attrs = array( 'needs' => 'pay', 'fields' => array( array( 'kind' => 'mail', 'label' => 'Mail' ) ) );
		$yes   = static function ( $is_ready, $needs ) {
			return 'pay' === $needs;
		};
		$this->check( false === strpos( \Mantrio\Forms\Form::render( $attrs ), '<form' ), 'A form to pay with is open without the add-on.' );
		add_filter( 'mantrio_form_ready', $yes, 10, 2 );
		$this->check( false !== strpos( \Mantrio\Forms\Form::render( $attrs ), '<form' ), 'A form to pay with stays closed.' );
		remove_filter( 'mantrio_form_ready', $yes );

		add_filter( 'mantrio_access', '__return_false' );
		foreach ( array( 'import', 'manage', 'build', 'css', 'ai', 'messages' ) as $what ) {
			$this->check( ! call_user_func( array( \Mantrio\Core\Access::class, $what ) ), "An add-on cannot take the right $what away." );
		}
		$this->check( 403 === $this->rest( 'GET', '/boot' )->get_status(), 'A route is open to who may do nothing.' );
		remove_filter( 'mantrio_access', '__return_false' );
		wp_set_current_user( 0 );
		add_filter( 'mantrio_access', '__return_true' );
		$this->check( ! \Mantrio\Core\Access::build(), 'The filter gives a right nobody has.' );
		remove_filter( 'mantrio_access', '__return_true' );
		wp_set_current_user( $me );

		return 'answers and rights';
	}

	/**
	 * Old addresses of pages lead to the new ones, and names go to the right pages, also when they are swapped.
	 */
	private function addresses() {
		$lead = array( Addresses::class, 'target' );
		$open = static function ( $slug ) {
			return get_permalink( get_page_by_path( $slug ) );
		};
		$text = static function ( $slug ) {
			return array( 'title' => $slug, 'sections' => array( array( 'section' => 'text', 'data' => array( 'title' => $slug, 'text' => 'Words.' ) ) ) );
		};
		$site = json_decode( wp_json_encode( $this->rest( 'POST', '/sites', array( 'title' => 'Smoke addresses', 'pages' => array( $text( 'smoke-home' ), $text( 'smoke-red' ), $text( 'smoke-blue' ) ) ) )->get_data() ), true )['site'];
		$path = '/sites/' . $site['id'];
		$home = get_option( 'home' );
		$at   = untrailingslashit( (string) wp_parse_url( $home, PHP_URL_PATH ) );
		$jobs = array();

		// Launch with other names. Gives the plan, too.
		$launch = function ( $slugs ) use ( $path, &$jobs ) {
			$site = json_decode( wp_json_encode( $this->rest( 'GET', $path )->get_data() ), true );
			$site = isset( $site['site'] ) ? $site['site'] : $site;

			foreach ( $slugs as $i => $slug ) {
				$site['pages'][ $i ]['slug'] = $slug;
			}
			$this->check( 200 === $this->rest( 'PUT', $path, array( 'site' => $site, 'rev' => $site['rev'] ) )->get_status(), 'Addresses: the website is not saved.' );
			$plan = $this->rest( 'GET', $path . '/plan' )->get_data();
			$this->rest( 'POST', $path . '/launch', array( 'publish' => true ) );
			$job    = $this->finish();
			$jobs[] = $job['record'];
			$this->check( 'done' === $job['status'], 'Addresses: the launch ended with ' . $job['status'] . ' ' . $job['error'] );

			return $plan;
		};
		$undo = function () use ( &$jobs ) {
			$record = array_pop( $jobs );
			$this->rest( 'POST', '/undo', array( 'record' => $record ) );
			$this->check( 'done' === $this->finish()['status'], 'Addresses: the undo failed.' );
			History::remove( $record );
		};

		$plan = $launch( array( 1 => 'smoke-red', 2 => 'smoke-blue' ) );
		$this->check( ! array_filter( array_column( $plan['pages'], 'moves' ) ), 'Addresses: a page that is not there yet is said to move.' );
		$pages = array_column( Sites::get( $site['id'] )['pages'], 'post_id' );
		list( , $red, $blue ) = $pages;
		$child = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Smoke child', 'post_name' => 'smoke-child', 'post_parent' => $red ) );
		$this->check( '' === $lead( $at . '/smoke-red/' ), 'Addresses: a page leads to itself.' );

		// Another name, and another one. Both old addresses lead straight to the page.
		$plan = $launch( array( 1 => 'smoke-green' ) );
		$this->check( array( 'address' => '/smoke-green', 'leads' => true ) === $plan['pages'][1]['moves'] && ! $plan['pages'][2]['moves'], 'Addresses: the launch window does not say which address changes.' );
		$this->check( get_permalink( $red ) === $lead( $at . '/smoke-red/' ) && get_post( $red )->post_name === 'smoke-green', 'Addresses: the old address does not lead to the page.' );
		$this->check( get_permalink( $red ) . '?a=1&b=%20x' === $lead( $at . '/Smoke-Red?a=1&b=%20x' ), 'Addresses: what follows the question mark is lost.' );
		$this->check( get_permalink( $child ) === $lead( $at . '/smoke-red/smoke-child/' ), 'Addresses: the old address of a page below does not lead there.' );
		$launch( array( 1 => 'smoke-gold' ) );
		$this->check( get_permalink( $red ) === $lead( $at . '/smoke-red/' ) && get_permalink( $red ) === $lead( $at . '/smoke-green/' ), 'Addresses: an address before the last one is forgotten, or leads there in two steps.' );
		$this->check( '' === $lead( $at . '/smoke-nothing/' ), 'Addresses: an address nobody had leads somewhere.' );

		// The site moves to a folder: what is kept has no folder.
		$folder = static function () use ( $home ) {
			return untrailingslashit( $home ) . '/smoke-folder';
		};
		add_filter( 'pre_option_home', $folder );
		$this->check( get_permalink( $red ) === $lead( $at . '/smoke-folder/smoke-red/' ), 'Addresses: a site in a folder is not understood.' );
		remove_filter( 'pre_option_home', $folder );
		add_filter( 'pre_option_permalink_structure', '__return_empty_string' );
		$this->check( '' === $lead( $at . '/smoke-red/' ), 'Addresses: without names in the addresses something leads somewhere.' );
		remove_filter( 'pre_option_permalink_structure', '__return_empty_string' );

		// A private page stands at the old address. Nobody is led away from it, and nobody hears about it.
		$private = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'private', 'post_title' => 'Smoke', 'post_name' => 'smoke-red' ) );
		$this->check( '' === $lead( $at . '/smoke-red/' ), 'Addresses: a private page is not left alone.' );
		wp_delete_post( $private, true );

		// In the trash the page is no target, and deleted it is forgotten.
		wp_update_post( array( 'ID' => $child, 'post_status' => 'draft' ) );
		$this->check( '' === $lead( $at . '/smoke-red/smoke-child/' ), 'Addresses: visitors are led to a draft.' );
		wp_delete_post( $child, true );
		$this->check( ! get_post_meta( $child, Addresses::META, false ), 'Addresses: a deleted page leaves its old addresses.' );

		$undo();
		$undo();
		$this->check( 'smoke-red' === get_post( $red )->post_name && '' === $lead( $at . '/smoke-red/' ) && get_permalink( $red ) === $lead( $at . '/smoke-gold/' ), 'Addresses: after the undo the address of the launch leads nowhere, or in a circle.' );

		// Two pages swap their names. No number, no way that leads anywhere else.
		$plan = $launch( array( 1 => 'smoke-blue', 2 => 'smoke-red' ) );
		$this->check( 'smoke-blue' === get_post( $red )->post_name && 'smoke-red' === get_post( $blue )->post_name, 'Addresses: two pages cannot swap their names.' );
		$this->check( array( false, false ) === array_column( array_column( array_slice( $plan['pages'], 1 ), 'moves' ), 'leads' ), 'Addresses: the old address of a swapped page is said to lead to it.' );
		$this->check( '' === $lead( $at . '/smoke-red/' ) && '' === $lead( $at . '/smoke-blue/' ), 'Addresses: a page that is there leads somewhere else.' );
		$undo();
		$this->check( 'smoke-red' === get_post( $red )->post_name && 'smoke-blue' === get_post( $blue )->post_name, 'Addresses: the undo does not swap the names back.' );

		// A link inside the website goes to the new address at once.
		$data = json_decode( wp_json_encode( $this->rest( 'GET', $path )->get_data() ), true );
		$data = isset( $data['site'] ) ? $data['site'] : $data;
		$data['pages'][0]['sections'][] = array( 'section' => 'cta-band', 'data' => array( 'title' => 'Go', 'button' => 'Go', 'button_url' => '#page:' . $data['pages'][1]['id'] ) );
		$this->rest( 'PUT', $path, array( 'site' => $data, 'rev' => $data['rev'] ) );
		$launch( array( 1 => 'smoke-new' ) );
		$this->check( false === strpos( get_post( $pages[0] )->post_content, '/smoke-red' ), 'Addresses: a link inside the website still has the old address.' );
		$undo();

		while ( $jobs ) {
			$undo();
		}
		foreach ( $pages as $id ) {
			wp_delete_post( $id, true );
		}
		$this->rest( 'DELETE', $path );
		$this->check( '' === $lead( $at . '/smoke-gold/' ) && ! $GLOBALS['wpdb']->get_var( "SELECT 1 FROM {$GLOBALS['wpdb']->postmeta} WHERE meta_key = '_mantrio_old_path' AND meta_value LIKE 'smoke-%'" ), 'Addresses: something is left after the undo.' ); // phpcs:ignore WordPress.DB

		return 'old addresses of pages';
	}

	/**
	 * Opening hours as data, and the contact bar of phones.
	 */
	private function contact() {
		// Not in the options: when something breaks here, the site keeps its own.
		$clock = 'H:i';
		$ways  = static function ( $was, $name ) use ( &$clock ) {
			return 'time_format' === $name ? $clock : 1;
		};
		add_filter( 'pre_option_time_format', $ways, 10, 2 );
		add_filter( 'pre_option_start_of_week', $ways, 10, 2 );
		$week  = array( 'tue' => array( array( '09:00', '18:00' ) ), 'wed' => array( array( '09:00', '18:00' ) ), 'thu' => array( array( '09:00', '18:00' ) ), 'fri' => array( array( '18:00', '02:00' ), array( '09:00', '12:00' ) ) );

		// What is stored.
		$hours = Hours::clean( array( 'days' => $week, 'special' => array( array( 'from' => '2099-12-24', 'until' => '2099-12-26', 'note' => 'Christmas <b>x</b>' ), array( 'from' => '2099-02-30' ), array( 'from' => '2020-01-01' ) ) ) );
		$this->check( array( 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' ) === array_keys( $hours['days'] ) && array() === $hours['days']['mon'] && array( '09:00', '12:00' ) === $hours['days']['fri'][0], 'Opening hours are stored in a wrong way.' );
		$this->check( array( '2020-01-01', '2099-12-24' ) === array_column( $hours['special'], 'from' ) && 'Christmas x' === $hours['special'][1]['note'], 'Special days are not sorted, or a day that does not exist stays.' );
		foreach ( array( null, 'x', array(), array( 'days' => 'x' ) ) as $bad ) {
			$this->check( null === Hours::clean( $bad ), 'Opening hours are made of nothing.' );
		}
		foreach (
			array(
				array( array( array( '09:00', '13:00' ), array( '12:00', '18:00' ) ), array( array( '09:00', '18:00' ) ) ),
				array( array( array( '22:00', '03:00' ), array( '18:00', '23:00' ) ), array( array( '18:00', '03:00' ) ) ),
				array( array( array( '08:00', '08:00' ), array( '18:00', '23:00' ) ), Hours::WHOLE_DAY ),
				array( array( array( '08:00', '20:00' ), array( '18:00', '10:00' ) ), Hours::WHOLE_DAY ),
				array( array( array( '09:00', '14:00' ), array( '13:00', '09:00' ) ), Hours::WHOLE_DAY ),
				array( array( array( '08:00', '20:00' ), array( '18:00', '07:59' ) ), array( array( '08:00', '07:59' ) ) ),
				array( array( array( '25:00', '26:00' ), array( '9:00', '18:00' ), 'x', array( '09:00' ) ), array() ),
				array( array( array( '08:00', '09:00' ), array( '10:00', '11:00' ), array( '12:00', '13:00' ) ), array( array( '08:00', '09:00' ), array( '10:00', '11:00' ) ) ),
			) as $row
		) {
			$this->check( $row[1] === Hours::clean( array( 'days' => array( 'mon' => $row[0] ) ) )['days']['mon'], 'Times of a day are wrong: ' . wp_json_encode( $row[0] ) );
		}

		// In words.
		global $wp_locale;
		$name = static function ( $day ) use ( $wp_locale ) {
			return $wp_locale->get_weekday( $day );
		};
		$abbr = static function ( $day ) use ( $wp_locale, $name ) {
			return $wp_locale->get_weekday_abbrev( $name( $day ) );
		};
		$this->check( $abbr( 2 ) . '–' . $abbr( 4 ) . ' 09:00–18:00 · ' . $abbr( 5 ) . ' 09:00–12:00, 18:00–02:00' === Hours::text( $hours ), 'The short text of the hours is wrong: ' . Hours::text( $hours ) );
		$this->check( array( $name( 1 ), $name( 2 ) . ' – ' . $name( 4 ), $name( 5 ), $name( 6 ) . ', ' . $name( 0 ) ) === array_column( Hours::week( $hours ), 0 ), 'Days with the same hours do not stand together.' );
		$clock = 'g:i a';
		$this->check( false !== strpos( Hours::text( $hours ), "6:00\xC2\xA0" . $wp_locale->get_meridiem( 'pm' ) . "–2:00\xC2\xA0" . $wp_locale->get_meridiem( 'am' ) ), 'The hours do not follow the way WordPress writes a time.' );
		$clock = 'H:i';
		$shut = Hours::clean( array( 'days' => array( 'mon' => array() ) ) );
		$this->check( Hours::text( $shut ) === Hours::say( array() ) && 1 === count( Hours::week( $shut ) ), 'A place that is closed all week says something else.' );
		$this->check( 1 === count( Hours::special( $hours ) ) && 2 === count( Hours::special( $hours, true ) ), 'A special day that is over is still shown.' );

		// Search engines.
		$data = Hours::schema( $hours );
		$this->check( array( 'opens' => '18:00', 'closes' => '02:00' ) === array_intersect_key( $data['openingHoursSpecification'][3], array( 'opens' => 1, 'closes' => 1 ) ) && array( 'Tuesday', 'Wednesday', 'Thursday' ) === $data['openingHoursSpecification'][1]['dayOfWeek'], 'Search engines read other hours.' );
		$this->check( array( '2099-12-24', '2099-12-26', '00:00', '00:00' ) === array( $data['specialOpeningHoursSpecification'][0]['validFrom'], $data['specialOpeningHoursSpecification'][0]['validThrough'], $data['specialOpeningHoursSpecification'][0]['opens'], $data['specialOpeningHoursSpecification'][0]['closes'] ) && 1 === count( $data['specialOpeningHoursSpecification'] ), 'Search engines read other special days.' );
		$this->check( '23:59' === Hours::schema( Hours::clean( array( 'days' => array( 'mon' => Hours::WHOLE_DAY ) ) ) )['openingHoursSpecification'][0]['closes'], 'Search engines take a place that is always open for a closed one.' );

		// In texts and in the section. What was typed stays.
		$facts = array( 'name' => 'Smoke', 'phone' => '+49 (0)30 1234567', 'email' => 'smoke@example.com', 'address' => "Street 1\nTown", 'hours' => 'By hand' );
		$clean = Sites::clean_facts( $facts );
		$this->check( ! isset( $clean['opening'] ) && 'By hand' === $clean['hours'], 'Hours that were typed turn into something else.' );
		$both = Sites::clean_facts( $facts + array( 'opening' => $hours ) );
		$this->check( 'By hand' === $both['hours'] && $hours === $both['opening'], 'The typed hours are lost beside the days.' );
		$this->check( 'Open: By hand' === Library::facts( 'Open: {hours}', $clean ) && 'Open: ' . str_replace( ' · ', \Mantrio\Patterns\Glue::DOT, \Mantrio\Patterns\Glue::fact( 'hours', Hours::text( $hours ) ) ) === Library::facts( 'Open: {hours}', $both ), '{hours} says something else.' );
		$foot = Library::render( 'contact-details', array( 'hours' => '{hours}', 'email' => '{email}' ), array(), array( 'facts' => $both ) );
		$this->check( false === strpos( $foot, \Mantrio\Patterns\Glue::DOT ) && false === strpos( $foot, '<wbr' ) && false !== strpos( do_blocks( $foot ), 'smoke@<wbr>example.com' ) && false !== strpos( $foot, 'mailto:smoke@example.com' ), 'Hours have dots at the ends of lines, or an address breaks in a word: ' . wp_strip_all_tags( str_replace( '<wbr>', '|', $foot ) ) );
		$card = Library::render( 'contact-hours', array( 'from' => 'facts', 'phone' => '{phone}' ), array(), array( 'facts' => $both ) );
		$this->check( false !== strpos( $card, 'href="tel:+49' ), 'The number beside the hours cannot be called.' );
		$section = Library::get( 'contact-hours' );
		$example = Library::example( $section );
		$draw    = static function ( $from, $facts ) use ( $example ) {
			return Library::render( 'contact-hours', array( 'from' => $from ) + $example, array(), array( 'facts' => $facts ) );
		};
		$old     = $example;
		unset( $old['from'] );
		$this->check( Library::render( 'contact-hours', $old, array(), array( 'facts' => $both ) ) === $draw( 'typed', $clean ), 'Hours that were typed into a section are gone.' );
		$table = $draw( 'facts', $both );
		$this->check( false !== strpos( $table, '09:00–12:00, 18:00–02:00' ) && false !== strpos( $table, 'Christmas x' ) && false !== strpos( $table, 'mantrio-until-20991226' ) && false === strpos( $table, '10:00 – 16:00' ), 'The section does not show the hours of the business.' );
		$this->check( false !== strpos( $draw( 'facts', $clean ), 'By hand' ), 'The section does not show the hours that were written in the facts.' );

		// The card with the hours of today: special days that touch, that lie within each other, and many of them.
		$today = static function ( $special, $day ) use ( $facts ) {
			$open  = Hours::clean( array( 'days' => array_fill_keys( Hours::DAYS, array( array( '09:00', '17:00' ) ) ), 'special' => $special ) );
			$html  = Library::render( 'hero-place', Library::example( Library::get( 'hero-place' ) ), array(), array( 'facts' => array( 'opening' => $open ) + $facts, 'links' => array() ) );
			$said  = array();
			$rules = 0;
			$walk  = static function ( $blocks ) use ( &$walk, &$said, &$rules, $day ) {
				foreach ( $blocks as $block ) {
					$when = \Mantrio\Design\When::read( isset( $block['attrs']['className'] ) ? $block['attrs']['className'] : '' );
					if ( isset( $when['from'] ) && $day < $when['from'] || isset( $when['until'] ) && $day > $when['until'] ) {
						continue;
					}
					$rules += $when ? 1 : 0;
					if ( $when ) {
						$said[] = wp_strip_all_tags( serialize_block( $block ) );
					}
					$walk( $block['innerBlocks'] );
				}
			};
			$walk( parse_blocks( $html ) );

			return 1 === $rules ? $said[0] : "$rules rules";
		};
		$shut  = static function ( $from, $until, $note, $hours = array() ) {
			return array( 'from' => $from, 'until' => $until, 'hours' => $hours, 'note' => $note );
		};
		$touch = array( $shut( '2099-02-01', '2099-02-05', 'Smoke A' ), $shut( '2099-02-05', '2099-02-10', 'Smoke B' ) );
		$in    = array( $shut( '2099-02-01', '2099-02-20', 'Smoke A' ), $shut( '2099-02-14', '', 'Smoke B', array( array( '10:00', '14:00' ) ) ) );
		$long  = array();
		for ( $i = 1; $i <= 12; $i++ ) {
			$long[] = $shut( sprintf( '2099-%02d-10', $i ), '', 'Smoke ' . $i );
		}
		foreach (
			array(
				array( $touch, '2099-01-31', '09:00' ),
				array( $touch, '2099-02-04', 'Smoke A' ),
				array( $touch, '2099-02-08', 'Smoke B' ),
				array( $touch, '2099-02-11', '09:00' ),
				array( $in, '2099-02-13', 'Smoke A' ),
				array( $in, '2099-02-14', '10:00' ),
				array( $in, '2099-02-20', 'Smoke A' ),
				array( $in, '2099-02-21', '09:00' ),
				array( $long, '2099-09-10', 'Smoke 9' ),
				array( $long, '2099-12-10', 'Smoke 12' ),
				array( $long, '2099-12-11', '09:00' ),
			) as $row
		) {
			$this->check( false !== strpos( $today( $row[0], $row[1] ), $row[2] ), "The card says something wrong on $row[1]: " . $today( $row[0], $row[1] ) );
		}

		// The bar.
		$bar = Bar::clean( array( 'on' => 1, 'buttons' => array( array( 'kind' => 'call' ), array( 'kind' => 'evil' ), array( 'kind' => 'call' ), array( 'kind' => 'whatsapp', 'label' => 'Write <b>us</b>' ), array( 'kind' => 'route' ), array( 'kind' => 'email' ) ) ) );
		$this->check( array( 'call', 'whatsapp', 'route' ) === array_column( $bar['buttons'], 'kind' ) && 'Write us' === $bar['buttons'][1]['label'], 'The contact bar is stored in a wrong way.' );
		$this->check( null === Bar::clean( null ) && null === Bar::clean( array( 'on' => false ) ), 'A contact bar is made of nothing.' );
		$html = Bar::html( $bar, array( 'facts' => $facts, 'links' => array() ) );
		$this->check( false !== strpos( $html, 'href="tel:+49301234567"' ) && false !== strpos( $html, 'https://wa.me/49301234567"' ) && false !== strpos( $html, 'destination=Street%201%20Town' ) && false === strpos( $html, '<script' ), 'The contact bar leads to a wrong place.' );
		foreach ( array( '+49 (0)30 1234567' => '49301234567', '0049 30 1234567' => '49301234567', '030 1234567' => '', '+977 984-1234567' => '9779841234567', '9841234567' => '', '(555) 123-4567' => '', '' => '' ) as $in => $out ) {
			$this->check( $out === Bar::whatsapp( (string) $in ), "WhatsApp takes $in as " . Bar::whatsapp( (string) $in ) );
		}
		$this->check( false !== strpos( $html, 'class="mantrio-reach"' ) && false === strpos( Library::render( 'header-split', array() ) . file_get_contents( MANTRIO_DIR . 'assets/frame.css' ), 'mantrio-reach' ) && false === strpos( Bar::css(), '.mantrio-bar' ), 'The contact bar and the header have the same rules.' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$none = Bar::clean( array( 'on' => true, 'buttons' => array( array( 'kind' => 'email' ), array( 'kind' => 'link', 'url' => 'javascript:alert(1)' ) ) ) );
		$this->check( '' === Bar::html( $none, array( 'facts' => array(), 'links' => array() ) ) && '' === Bar::html( array( 'on' => false ) + $bar, array( 'facts' => $facts, 'links' => array() ) ), 'A contact bar is there without a button that leads somewhere, or although it is off.' );

		// Apps.
		$tool = static function ( $name, $args = array() ) {
			$done = \Mantrio\Agent\Tools::run( $name, $args );

			return is_wp_error( $done ) ? 'error: ' . $done->get_error_message() : $done;
		};
		$id   = $tool( 'create_website', array( 'name' => 'Smoke', 'pages' => array( 'Home', 'Book' ), 'facts' => array( 'phone' => '030 1234567', 'address' => "Street 1\nTown", 'hours' => 'By hand' ) ) )['website'];
		$this->check( ! isset( Sites::get( $id )['bar'], Sites::get( $id )['facts']['opening'] ) && 'Off' === $tool( 'read_website', array( 'website' => $id ) )['contact_bar'], 'A new website has a contact bar, or hours nobody has given.' );
		$this->check( 0 === strpos( (string) wp_json_encode( $tool( 'update_facts', array( 'website' => $id, 'facts' => array( 'opening' => array( 'monday' => 'closed' ) ) ) ) ), '"error' ), 'An app may leave days out the first time.' );
		$days = array_fill_keys( array( 'monday', 'tuesday', 'wednesday', 'thursday', 'friday' ), '9:00-12:00, 14:00-18:00' ) + array( 'saturday' => '24 hours', 'sunday' => 'closed' );
		$set  = $tool( 'update_facts', array( 'website' => $id, 'facts' => array( 'opening' => $days + array( 'special' => array( array( 'from' => '2099-12-24', 'hours' => 'closed', 'note' => 'Christmas' ) ) ) ) ) );
		$read = $tool( 'read_website', array( 'website' => $id ) );
		$this->check( is_array( $set ) && '09:00-12:00, 14:00-18:00' === $read['facts']['opening']['friday'] && '24 hours' === $read['facts']['opening']['saturday'] && 'Christmas' === $read['facts']['opening']['special'][0]['note'] && ! isset( $read['facts']['hours'] ), 'An app reads other hours than it has set.' );
		$this->check( 0 === strpos( (string) wp_json_encode( $tool( 'update_facts', array( 'website' => $id, 'facts' => array( 'opening' => array( 'monday' => 'nine to five' ) ) ) ) ), '"error' ), 'An app may write hours that nobody understands.' );
		$tool( 'update_facts', array( 'website' => $id, 'facts' => array( 'opening' => array( 'monday' => 'closed' ) ) ) );
		$this->check( 'closed' === $tool( 'read_website', array( 'website' => $id ) )['facts']['opening']['monday'] && 1 === count( Sites::get( $id )['facts']['opening']['special'] ), 'Changing one day changes others.' );
		$row = \Mantrio\Agent\Journal::all( $id )[0];
		$this->check( 1 === count( $row['diff'] ) && false !== strpos( $row['diff'][0]['after'], $name( 1 ) ), 'The owner does not see what an app has done to the hours.' );
		\Mantrio\Agent\Journal::undo( $id, $row['id'] );
		\Mantrio\Agent\Journal::undo( $id, $set['change'] );
		$this->check( ! isset( Sites::get( $id )['facts']['opening'] ) && 'By hand' === Sites::get( $id )['facts']['hours'], 'Taking the hours of an app back does not bring back the text.' );

		$on = $tool( 'set_contact_bar', array( 'website' => $id, 'buttons' => array( array( 'kind' => 'call' ), array( 'kind' => 'whatsapp' ), array( 'kind' => 'link', 'link' => 'page:book', 'label' => 'Book' ) ) ) );
		$this->check( is_array( $on ) && 1 === count( $on['notes'] ) && 0 === strpos( $on['notes'][0], 'whatsapp' ) && false !== strpos( $on['notes'][0], 'begins with +' ), 'An app does not hear that WhatsApp needs the code of the country.' );
		$this->check( 'page:book' === $tool( 'read_website', array( 'website' => $id ) )['contact_bar'][2]['link'], 'An app does not read the contact bar.' );
		$row = \Mantrio\Agent\Journal::all( $id )[0];
		$this->check( 1 === count( $row['diff'] ) && '' === $row['diff'][0]['before'] && false !== strpos( $row['diff'][0]['after'], 'WhatsApp' ), 'The owner does not see what an app has done to the contact bar.' );
		$this->check( 0 === strpos( (string) wp_json_encode( $tool( 'set_contact_bar', array( 'website' => $id, 'buttons' => array() ) ) ), '"error' ), 'An app switches a contact bar without buttons on.' );
		$tool( 'set_contact_bar', array( 'website' => $id, 'off' => true ) );
		$this->check( false === Sites::get( $id )['bar']['on'] && 3 === count( Sites::get( $id )['bar']['buttons'] ), 'Switched off, the contact bar loses its buttons.' );
		\Mantrio\Agent\Journal::undo( $id, \Mantrio\Agent\Journal::all( $id )[0]['id'] );
		\Mantrio\Agent\Journal::undo( $id, $on['change'] );
		$this->check( ! isset( Sites::get( $id )['bar'] ), 'The undo leaves the contact bar of an app.' );

		// The hours of the settings go into new websites, and not into one that has written its own.
		$this->rest( 'POST', '/settings', array( 'fact_opening' => $hours ) );
		$this->check( $hours === Sites::default_facts()['opening'], 'The settings do not keep the opening hours.' );
		$new = $tool( 'create_website', array( 'name' => 'Smoke', 'pages' => array( 'Home' ), 'facts' => array( 'hours' => 'By hand' ) ) )['website'];
		$this->check( ! isset( Sites::get( $new )['facts']['opening'] ), 'A new website shows the hours of the settings instead of its own.' );
		Sites::delete( $new );
		update_option( Types::FACTS, array( 'hours' => 'By hand' ) );
		$this->check( 'By hand' === Data::value( 'fact:hours' ), 'The hours of the settings stand in the place of those of the website.' );
		delete_option( Types::FACTS );
		$this->check( Hours::text( $hours ) === Data::value( 'fact:hours' ), 'Dynamic data does not know the hours of the settings.' );
		$this->rest( 'POST', '/settings', array( 'fact_opening' => null ) );
		$this->check( ! isset( Sites::default_facts()['opening'] ), 'The settings do not go back to the text.' );

		// Launched and taken back.
		$frame = wp_json_encode( get_option( \Mantrio\Builder\Frame::OPTION ) );
		Sites::update(
			$id,
			static function ( $site ) use ( $hours, $bar ) {
				$site['facts']['opening'] = $hours;
				$site['facts']['phone']   = '+49 30 1234567';
				$site['bar']              = $bar;
				$site['pages'][0]['sections'] = array( array( 'id' => 'smokehours', 'section' => 'contact-hours', 'data' => array( 'from' => 'facts' ), 'design' => array() ) );

				return $site;
			}
		);
		$this->rest( 'POST', '/sites/' . $id . '/launch', array( 'publish' => true, 'whole_site' => true ) );
		$job  = $this->finish();
		$post = Sites::get( $id )['pages'][0]['post_id'];
		$live = get_option( \Mantrio\Builder\Frame::OPTION );
		$this->check( 'done' === $job['status'] && isset( $live['bars'][ $id ] ) && in_array( $post, $live['bars'][ $id ]['pages'], true ), 'The launch does not bring the contact bar.' );
		$this->check( Hours::text( $hours ) === Data::value( 'fact:hours' ) && false !== strpos( get_post( $post )->post_content, 'Christmas x' ), 'The launched website does not know the hours.' );

		if ( ! \Mantrio\News\Article::has_seo() ) {
			$keep = array( $GLOBALS['wp_query'], $GLOBALS['wp_the_query'], isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null );
			$who  = static function () use ( $post ) {
				$GLOBALS['wp_query']     = new WP_Query( array( 'page_id' => $post ) );
				$GLOBALS['wp_the_query'] = $GLOBALS['wp_query'];
				ob_start();
				\Mantrio\Builder\Meta::head();
				preg_match( '#ld\+json">(.*?)</script>#s', ob_get_clean(), $found );

				return $found ? json_decode( $found[1], true )['@graph'][1] : array();
			};
			$seen = $who();
			$this->check( $seen && 'LocalBusiness' === $seen['@type'] && 'PostalAddress' === $seen['address']['@type'] && $data['openingHoursSpecification'] === $seen['openingHoursSpecification'] && isset( $seen['specialOpeningHoursSpecification'] ), 'Search engines do not get the opening hours.' );
			$facts = get_option( Types::FACTS );
			foreach ( array( 'address', 'opening' ) as $gone ) {
				update_option( Types::FACTS, array( $gone => '' ) + $facts );
				$seen = $who();
				$this->check( $seen && ( 'opening' === $gone || '' !== trim( Data::value( 'fact:address' ) ) || ( 'Organization' === $seen['@type'] && ! isset( $seen['openingHoursSpecification'] ) ) ), "Without $gone it is still a place." );
			}
			update_option( Types::FACTS, $facts );
			list( $GLOBALS['wp_query'], $GLOBALS['wp_the_query'], $GLOBALS['post'] ) = $keep;
		}

		$this->rest( 'POST', '/undo', array( 'record' => $job['record'] ) );
		$this->finish();
		$this->check( wp_json_encode( get_option( \Mantrio\Builder\Frame::OPTION ) ) === $frame, 'The undo of a launch leaves the contact bar.' );
		History::remove( $job['record'] );
		\Mantrio\Agent\Journal::forget( $id );
		Sites::delete( $id );

		remove_filter( 'pre_option_time_format', $ways, 10 );
		remove_filter( 'pre_option_start_of_week', $ways, 10 );

		return 'opening hours by the day, and the bar of phones';
	}

	/**
	 * The sign "Opening soon": off until a person puts it up, and only those who may see the website pass.
	 */
	private function sign() {
		$me   = get_current_user_id();
		$may  = Closure::bind(
			static function () {
				return Sign::may_pass();
			},
			null,
			Sign::class
		);
		$draw = Closure::bind(
			static function () {
				ob_start();
				@Sign::draw(); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- The test has written already, so there are no headers.

				return ob_get_clean();
			},
			null,
			Sign::class
		);
		$token = Closure::bind(
			static function ( $key ) {
				return Sign::token( $key );
			},
			null,
			Sign::class
		);

		delete_option( Sign::OPTION );
		$this->check( ! Sign::is_on() && ! Sign::for_screen()['on'], 'The sign is up although nobody has put it up.' );
		$this->check( false === has_action( 'template_redirect', array( Sign::class, 'stop' ) ), 'Without a sign visitors cause work.' );

		Mantrio\Core\Cache::clear();
		remove_action( 'shutdown', array( Mantrio\Core\Cache::class, 'clear' ), 20 );
		$answer = $this->rest( 'POST', '/sign', array( 'on' => true, 'text' => "  From <b>May</b> on\nhere  ", 'form' => true ) );
		$sign   = $answer->get_data()['sign'];
		$this->check( 200 === $answer->get_status() && $sign['on'] && Sign::is_on() && false === strpos( $sign['text'], '<' ) && trim( $sign['text'] ) === $sign['text'], 'The sign does not go up, or its sentence is not cleaned.' );
		$this->check( false !== has_action( 'shutdown', array( Mantrio\Core\Cache::class, 'clear' ) ), 'The sign leaves old pages in the caches.' );
		Sign::hooks();
		$this->check( PHP_INT_MIN === has_action( 'template_redirect', array( Sign::class, 'stop' ) ), 'The sign does not stop anybody.' );

		$this->check( $may(), 'The owner does not see the own website.' );
		wp_set_current_user( 0 );
		$this->check( ! $may(), 'A visitor sees the website behind the sign.' );
		$this->check( ! isset( Sign::for_screen()['pass'] ), 'The secret link is told to somebody who is no administrator.' );
		parse_str( (string) wp_parse_url( $sign['pass'], PHP_URL_QUERY ), $query );
		$_COOKIE[ Sign::KEY ] = $query[ Sign::KEY ];
		$this->check( ! $may(), 'The secret itself is taken for the cookie.' );
		$_COOKIE[ Sign::KEY ] = $token( $query[ Sign::KEY ] );
		$this->check( $may(), 'Who has the secret link does not see the website.' );
		$subscriber = wp_insert_user( array( 'user_login' => 'smoke-' . wp_generate_password( 8, false ), 'user_pass' => wp_generate_password(), 'role' => 'subscriber' ) );
		$this->users[] = $subscriber;

		$html = $draw();
		$this->check( false !== strpos( $html, 'name="robots" content="noindex' ) && false !== strpos( $html, esc_html( $sign['text'] ) ) && false !== strpos( $html, '<form' ), 'The sign lacks its sentence, its form, or the word to search engines.' );

		wp_set_current_user( $me );
		$this->rest( 'POST', '/sign', array( 'renew' => true, 'form' => false ) );
		$this->check( Sign::is_on() && false === strpos( $draw(), '<form' ), 'The form cannot be taken off the sign.' );
		wp_set_current_user( $subscriber );
		$this->check( ! $may(), 'An old secret link still works, or a customer passes.' );
		unset( $_COOKIE[ Sign::KEY ] );
		add_filter( 'mantrio_sign_pass', '__return_true' );
		$this->check( $may(), 'The filter mantrio_sign_pass does nothing.' );
		remove_filter( 'mantrio_sign_pass', '__return_true' );

		// Only a person switches it: no password for programs, no tool of the AI connection.
		wp_set_current_user( $me );
		$GLOBALS['wp_actions']['application_password_did_authenticate'] = 1; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		$this->check( 403 === $this->rest( 'POST', '/sign', array( 'on' => false ) )->get_status() && Sign::is_on(), 'A program can take the sign down.' );
		unset( $GLOBALS['wp_actions']['application_password_did_authenticate'] );
		$this->check( ! preg_match( '/mantrio_sign|opening soon/i', implode( '', array_map( 'file_get_contents', glob( MANTRIO_DIR . 'src/Agent/*.php' ) ) ) ), 'The AI connection knows the sign.' );

		// The shop has a sign of its own. The owner hears about it.
		$get = static function ( $value ) {
			return static function () use ( $value ) {
				return $value;
			};
		};
		add_filter( 'pre_option_ucp_options', $get( array( 'status' => '1' ) ) );
		$this->check( class_exists( 'UCP' ) || ! in_array( 'Under Construction', array_column( Sign::others(), 'name' ), true ), 'A plugin that is not there is said to hide the site.' );
		remove_all_filters( 'pre_option_ucp_options' );
		add_filter( 'pre_option_woocommerce_coming_soon', $get( 'yes' ) );
		add_filter( 'pre_option_woocommerce_store_pages_only', $get( 'yes' ) );
		$others = Sign::others();
		$this->check( class_exists( 'WooCommerce' ) ? $others && 'WooCommerce' === $others[0]['name'] && $others[0]['part'] : ! in_array( 'WooCommerce', array_column( $others, 'name' ), true ), 'Nobody hears that the shop has a sign of its own.' );
		remove_all_filters( 'pre_option_woocommerce_coming_soon' );
		remove_all_filters( 'pre_option_woocommerce_store_pages_only' );

		$this->rest( 'POST', '/sign', array( 'on' => false ) );
		$this->check( ! Sign::is_on(), 'The sign does not come down.' );
		remove_action( 'template_redirect', array( Sign::class, 'stop' ), PHP_INT_MIN );
		remove_action( 'admin_bar_menu', array( Sign::class, 'remind' ), 35 );

		return 'who passes';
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
	 * What an app does for words, single entries, articles and photos, and what waits for the yes of a person.
	 */
	private function helper() {
		$tool = static function ( $name, $args = array() ) {
			$done = \Mantrio\Agent\Tools::run( $name, $args );

			return is_wp_error( $done ) ? 'error: ' . $done->get_error_message() : $done;
		};
		$text = static function ( $id ) {
			return (string) wp_json_encode( Sites::get( $id ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		};
		$asks_were = get_option( 'mantrio_agent_asks' );
		$note_were = \Mantrio\Agent\Rules::notes();
		$log_was   = get_option( 'mantrio_agent_log_diary' );
		update_option( 'mantrio_agent_asks', array() );

		$id   = $tool( 'create_website', array( 'name' => 'Old Name', 'pages' => array( 'Home', 'Contact', 'Shut' ), 'facts' => array( 'phone' => '030 1234567' ) ) )['website'];
		$fill = $tool(
			'fill_page',
			array(
				'website'  => $id,
				'page'     => 'home',
				'sections' => array(
					array( 'kind' => 'hero-split', 'content' => array( 'title' => 'Welcome to Old Name', 'text' => 'Tom &amp; Jerry call 030-123 45 67. {phone}', 'button' => 'Write', 'button_url' => 'page:contact', 'photo' => 'beach' ) ),
					array( 'kind' => 'faq-list', 'content' => array( 'title' => 'Asked', 'items' => array( array( 'title' => 'One', 'text' => 'First' ), array( 'title' => 'Two', 'text' => 'Second' ), array( 'title' => 'Three', 'text' => 'Third' ) ) ) ),
					array( 'kind' => 'testimonials-cards', 'content' => array( 'title' => 'Said about old name', 'items' => array( array( 'text' => 'Good', 'name' => 'Ann' ) ) ) ),
				),
			)
		);
		$this->check( is_array( $fill ) && 3 === count( $fill['sections'] ), 'A page is not filled at once: ' . wp_json_encode( $fill ) );
		$this->check( 0 === strpos( $tool( 'fill_page', array( 'website' => $id, 'page' => 'contact', 'sections' => array( array( 'kind' => 'cta-banner', 'content' => array( 'title' => 'Fine' ) ), array( 'kind' => 'nothing', 'content' => array( 'title' => 'x' ) ) ) ) ), 'error' ) && ! Sites::get( $id )['pages'][1]['sections'], 'A page is filled by half.' );
		list( $hero, $faq, $said ) = array_column( $fill['sections'], 'id' );

		// One light for all photos, which a new look and an undo leave and take back.
		$look = $tool( 'change_look', array( 'website' => $id, 'photos' => 'mono', 'rhythm' => 'even' ) );
		$now  = Sites::get( $id )['styles'];
		$rows = wp_json_encode( get_option( \Mantrio\Agent\Journal::OPTION . $id )[0]['diff'] );
		$this->check( 'mono' === $now['photos'] && 'even' === $now['rhythm'] && false !== strpos( $rows, 'Black and white' ), 'An app cannot choose the light of photos, or nobody sees it: ' . $rows );
		$tool( 'change_look', array( 'website' => $id, 'look' => array_keys( \Mantrio\Design\Styles::looks() )[1] ) );
		$this->check( 'mono' === Sites::get( $id )['styles']['photos'], 'A new look changes the photos.' );
		$tool( 'undo_change', array( 'website' => $id, 'last' => 2 ) );
		$this->check( 'steps' === Sites::get( $id )['styles']['rhythm'], 'The rhythm does not come back.' );

		// Words.
		$found = $tool( 'find_text', array( 'website' => $id, 'find' => '+030 1234567' ) );
		$this->check( 1 === $found['places'] && array( 'phone' ) === $found['facts'], 'A phone number written in another way is not found: ' . wp_json_encode( $found ) );
		$this->check( ! preg_grep( '/url/', array_column( $tool( 'find_text', array( 'website' => $id, 'find' => 'contact' ) )['found'], 'field' ) ), 'The word "contact" is found in links.' );
		$tool( 'fill_page', array( 'website' => $id, 'page' => 'shut', 'sections' => array( array( 'kind' => 'cta-banner', 'content' => array( 'title' => 'Old Name is shut' ) ) ) ) );
		\Mantrio\Agent\Rules::set_locked( $id, array( 'shut' ) );
		$new = $tool( 'replace_text', array( 'website' => $id, 'find' => 'old name', 'put' => 'new <b>house</b> & [gallery]' ) );
		$now = Sites::get( $id );
		$this->check( 2 === $new['places'] && 'Welcome to New house &amp; [ gallery]' === $now['pages'][0]['sections'][0]['data']['title'], 'Words are replaced in a wrong way: ' . $now['pages'][0]['sections'][0]['data']['title'] );
		$this->check( ! empty( $now['pages'][0]['sections'][2]['sample'] ), 'A changed review is not looked at again.' );
		$this->check( 'Old Name is shut' === $now['pages'][2]['sections'][0]['data']['title'] && false !== strpos( wp_json_encode( $new['notes'] ), 'locked' ), 'Words on a locked page are changed, or nobody says that they stay.' );
		$tool( 'undo_change', array( 'website' => $id, 'change' => $new['change'] ) );
		$this->check( false !== strpos( $text( $id ), 'Welcome to Old Name' ), 'Replaced words do not come back.' );
		$this->check( 0 === strpos( $tool( 'replace_text', array( 'website' => $id, 'find' => 'strong>', 'put' => 'x' ) ), 'error' ), 'Marks of a text count as words.' );
		$facts = $tool( 'update_facts', array( 'website' => $id, 'facts' => array( 'phone' => '040 7654321' ) ) );
		$this->check( isset( $facts['notes'] ) && false !== strpos( $facts['notes'][0], 'typed by hand' ), 'Nobody says that the old number is still in a text.' );

		// A number in every way of writing it, also behind a link.
		$tool( 'update_section', array( 'website' => $id, 'section' => $hero, 'content' => array( 'text' => "Kim's (03) 5550 0142, abroad +61 3 5550 0142.", 'button_url' => 'tel:+61355500142' ) ) );
		foreach ( array( '(03) 5550 0142', '+61355500142' ) as $number ) {
			$found = $tool( 'find_text', array( 'website' => $id, 'find' => $number ) );
			$this->check( 3 === $found['places'], "The number $number is found in {$found['places']} places and not in 3." );
		}
		$tool( 'replace_text', array( 'website' => $id, 'find' => '(03) 5550 0142', 'put' => '(03) 5550 0999' ) );
		$data = Sites::get( $id )['pages'][0]['sections'][0]['data'];
		$this->check( 'tel:+61355500999' === $data['button_url'] && false === strpos( $data['text'], '0142' ), 'An old number stays: ' . wp_json_encode( $data ) );
		$this->check( 1 === $tool( 'find_text', array( 'website' => $id, 'find' => 'Kim’s' ) )['places'], 'Words with an apostrophe are not found.' );
		$tool( 'update_section', array( 'website' => $id, 'section' => $hero, 'content' => array( 'text' => 'Call us (030 1234567).', 'button_url' => 'page:contact' ) ) );
		$tool( 'replace_text', array( 'website' => $id, 'find' => '030 1234567', 'put' => '040 1' ) );
		$this->check( 'Call us (040 1).' === Sites::get( $id )['pages'][0]['sections'][0]['data']['text'], 'A bracket is lost: ' . Sites::get( $id )['pages'][0]['sections'][0]['data']['text'] );

		// Two harmless pieces never become a command, and a page keeps its name.
		$tool( 'update_section', array( 'website' => $id, 'section' => $hero, 'content' => array( 'text' => 'See [Xery] here' ) ) );
		$tool( 'replace_text', array( 'website' => $id, 'find' => 'Xery', 'put' => 'gallery' ) );
		$this->check( 'See [ gallery] here' === Sites::get( $id )['pages'][0]['sections'][0]['data']['text'], 'Replacing words makes a shortcode.' );
		$name = Sites::get( $id )['pages'][1]['title'];
		$tool( 'replace_text', array( 'website' => $id, 'find' => $name, 'put' => '' ) );
		$this->check( $name === Sites::get( $id )['pages'][1]['title'], 'A page loses its name.' );

		// Nothing reaches a locked page through another one, nor through the menu.
		$shut = static function () use ( $id ) {
			$site = Sites::get( $id );

			return wp_json_encode( array( $site['pages'][2], $site['menu'] ) );
		};
		$were = $shut();
		$tool( 'update_page', array( 'website' => $id, 'page' => 'contact', 'slug' => 'shut' ) );
		$this->check( $were === $shut(), 'Another page takes the address of a locked page.' );
		$tool( 'set_menu', array( 'website' => $id, 'entries' => array( array( 'page' => 'home' ), array( 'page' => 'shut', 'level' => 1, 'label' => 'Other' ) ) ) );
		$this->check( $were === $shut(), 'A locked page is moved or renamed in the menu.' );

		// A wrong value never takes the good one away, and one entry changes alone.
		$tool( 'update_section', array( 'website' => $id, 'section' => $hero, 'content' => array( 'photo' => 'nothere', 'button_url' => 'page:nowhere' ) ) );
		$data = Sites::get( $id )['pages'][0]['sections'][0]['data'];
		$this->check( 'beach' === $data['photo'] && 'page:contact' === $data['button_url'], 'A wrong photo or link empties the good one.' );
		$tool( 'change_entry', array( 'website' => $id, 'section' => $faq, 'do' => 'change', 'entry' => 2, 'content' => array( 'text' => 'Changed' ) ) );
		$tool( 'change_entry', array( 'website' => $id, 'section' => $faq, 'do' => 'add', 'to' => 1, 'content' => array( 'title' => 'Zero', 'text' => 'Null' ) ) );
		$tool( 'change_entry', array( 'website' => $id, 'section' => $faq, 'do' => 'move', 'entry' => 4, 'to' => 2 ) );
		$tool( 'change_entry', array( 'website' => $id, 'section' => $faq, 'do' => 'remove', 'entry' => 3 ) );
		$items = Sites::get( $id )['pages'][0]['sections'][1]['data']['items'];
		$this->check( array( 'Zero', 'Three', 'Two' ) === array_column( $items, 'title' ) && 'Changed' === $items[2]['text'], 'Entries end up wrong: ' . wp_json_encode( $items ) );
		$this->check( 0 === strpos( $tool( 'change_entry', array( 'website' => $id, 'section' => $faq, 'do' => 'remove', 'entry' => 9 ) ), 'error' ), 'An entry that is not there can be removed.' );
		$less = $tool( 'update_section', array( 'website' => $id, 'section' => $faq, 'content' => array( 'items' => array( array( 'title' => 'Zero' ) ) ) ) );
		$this->check( isset( $less['notes'] ) && false !== strpos( implode( ' ', $less['notes'] ), '3 entries before' ), 'A shortened list goes unnoticed.' );

		// A link to a section, also to one on a locked page, and the menu of a website with one page.
		$tool( 'update_section', array( 'website' => $id, 'section' => $hero, 'content' => array( 'button_url' => 'section:' . $faq ) ) );
		$this->check( 0 === strpos( Sites::get( $id )['pages'][0]['sections'][0]['data']['button_url'], 'section:' . $faq . '@' ), 'An app cannot link to a section.' );
		$gone = $tool( 'update_section', array( 'website' => $id, 'section' => $hero, 'content' => array( 'button_url' => '#nowhere' ) ) );
		$this->check( isset( $gone['notes'] ) && false !== strpos( implode( ' ', $gone['notes'] ), 'leads to no section' ), 'A link that leads nowhere goes unnoticed.' );
		$to = Sites::get( $id )['pages'][2]['sections'][0]['id'];
		$this->check( is_array( $tool( 'update_section', array( 'website' => $id, 'section' => $hero, 'content' => array( 'button_url' => 'section:' . $to ) ) ) ), 'A link to a section of a locked page is refused.' );
		$tool( 'update_section', array( 'website' => $id, 'section' => $hero, 'content' => array( 'button_url' => 'page:contact' ) ) );
		$solo = $tool( 'create_website', array( 'name' => 'Smoke solo' ) )['website'];
		$tool( 'fill_page', array( 'website' => $solo, 'page' => 'home', 'sections' => array( array( 'kind' => 'hero-split', 'content' => array( 'title' => 'Hello' ) ), array( 'kind' => 'pricing-list', 'content' => array( 'title' => 'Prices' ) ), array( 'kind' => 'faq-list', 'content' => array( 'title' => 'Questions' ) ) ) ) );
		$read = $tool( 'read_website', array( 'website' => $solo ) );
		$this->check( 2 === count( $read['menu'] ) && isset( $read['menu_makes_itself'] ) && 0 === strpos( $read['menu'][0]['url'], 'section:' ), 'A website with one page has no menu of its sections: ' . wp_json_encode( $read['menu'] ) );
		$tool( 'set_menu', array( 'website' => $solo, 'entries' => array( array( 'url' => 'section:' . \Mantrio\Builder\Places::read( $read['menu'][1]['url'] )[0] ) ) ) );
		$read = $tool( 'read_website', array( 'website' => $solo ) );
		$this->check( 1 === count( $read['menu'] ) && ! empty( $read['menu'][0]['label'] ), 'An entry of the menu loses its name: ' . wp_json_encode( $read['menu'] ) );
		Sites::delete( $solo );

		// Wrong facts and days are not taken without a word.
		$bad = $tool( 'update_facts', array( 'website' => $id, 'facts' => array( 'email' => 'no-email', 'fax' => '1', 'tagline' => 'Fine' ) ) );
		$this->check( 'Fine' === Sites::get( $id )['facts']['tagline'] && 'no-email' !== Sites::get( $id )['facts']['email'] && 2 === count( preg_grep( '/^(email|fax):/', $bad['notes'] ) ), 'A wrong email or an unknown fact goes unnoticed: ' . wp_json_encode( $bad ) );
		$this->check( 0 === strpos( $tool( 'set_announcement', array( 'website' => $id, 'content' => array( 'text' => 'Late' ), 'until' => '2020-01-02' ) ), 'error' ), 'An announcement nobody will see is taken.' );
		$this->check( false !== strpos( $tool( 'publish_website' ), 'button Launch' ), 'An app is not told how a website is launched.' );

		// Two changes back without looking for their names.
		$were = Sites::get( $id )['facts']['tagline'];
		$tool( 'update_facts', array( 'website' => $id, 'facts' => array( 'tagline' => 'One' ) ) );
		$tool( 'update_facts', array( 'website' => $id, 'facts' => array( 'tagline' => 'Two' ) ) );
		$tool( 'undo_change', array( 'website' => $id, 'last' => 2 ) );
		$this->check( $were === Sites::get( $id )['facts']['tagline'], 'The last two changes are not taken back.' );
		$this->check( empty( Sites::get( $id )['header']['data']['cart'] ), 'A website that sells nothing gets a cart.' );

		// An announcement, and taking it back.
		$bar = $tool( 'set_announcement', array( 'website' => $id, 'content' => array( 'text' => 'Closed on Monday' ), 'until' => '2030-01-02' ) );
		$this->check( '2030-01-02' === Sites::get( $id )['announce']['data']['until'] && 'notice-bar' === Sites::get( $id )['announce']['section'], 'An announcement is not made.' );
		$tool( 'undo_change', array( 'website' => $id, 'changes' => array( $bar['change'], $less['change'] ) ) );
		$this->check( null === Sites::get( $id )['announce'] && 3 === count( Sites::get( $id )['pages'][0]['sections'][1]['data']['items'] ), 'Two changes are not taken back at once.' );

		// Articles: a draft changes, a published one waits, and what the signs cannot say stays as it is.
		$gallery = '<!-- wp:gallery {"linkTo":"none"} --><figure class="wp-block-gallery has-nested-images columns-default is-cropped"></figure><!-- /wp:gallery -->';
		$styled  = '<!-- wp:paragraph {"align":"center","textColor":"red"} --><p class="has-text-align-center has-red-color has-text-color">Stays <em>as</em> it <a href="https://example.org/a?b=1&amp;c=2">is</a></p><!-- /wp:paragraph -->';
		$post    = wp_insert_post( wp_slash( array( 'post_title' => 'Smoke article', 'post_status' => 'draft', 'post_content' => $styled . "\n\n" . $gallery . "\n\n<!-- wp:paragraph --><p>Old end</p><!-- /wp:paragraph -->" ) ) );
		$read    = $tool( 'read_article', array( 'article' => $post ) );
		$this->check( "Stays *as* it [is](https://example.org/a?b=1&c=2)\n\n{{part 2: gallery}}\n\nOld end" === $read['text'], 'An article reads wrong: ' . $read['text'] );
		$ok    = $tool( 'update_article', array( 'article' => $post, 'version' => $read['version'], 'text' => str_replace( 'Old end', "## New\nA **new** end [gallery]\n\n1. a\n2. b", $read['text'] ) ) );
		$saved = get_post( $post )->post_content;
		$this->check( isset( $ok['version'] ) && 0 === strpos( $saved, $styled ) && false !== strpos( $saved, 'wp:gallery {"linkTo":"none"}' ) && false !== strpos( $saved, '<strong>new</strong> end &#091;gallery&#093;' ) && false !== strpos( $saved, '"ordered":true' ), 'A draft is changed in a wrong way: ' . $saved );
		$this->check( 0 === strpos( $tool( 'update_article', array( 'article' => $post, 'version' => $read['version'], 'text' => 'x' ) ), 'error' ), 'An article that has changed is written over.' );
		$this->check( count( wp_get_post_revisions( $post ) ) > 0, 'WordPress does not keep the earlier article.' );
		wp_update_post( array( 'ID' => $post, 'post_status' => 'publish' ) );
		$read = $tool( 'read_article', array( 'article' => $post ) );
		$wait = $tool( 'update_article', array( 'article' => $post, 'version' => $read['version'], 'title' => 'Better' ) );
		$this->check( isset( $wait['waits'] ) && 'Smoke article' === get_post( $post )->post_title, 'A published article changes without a yes.' );
		$tool( 'update_article', array( 'article' => $post, 'version' => $read['version'], 'title' => 'Best' ) );
		$asks = \Mantrio\Agent\Asks::for_screen();
		$this->check( 1 === count( $asks ) && 'Best' === $asks[0]['items'][0]['rows'][0]['after'], 'Two proposals for one article stand beside each other.' );
		$ask = $asks[0]['items'][0]['id'];
		$yes = $this->rest( 'POST', '/agent', array( 'do' => 'yes', 'ids' => array( $ask ) ) )->get_data();
		$this->check( 'Best' === get_post( $post )->post_title && 1 === $yes['decided']['done'] && ! $yes['asks'], 'A yes does nothing.' );
		$this->check( 0 === $this->rest( 'POST', '/agent', array( 'do' => 'yes', 'ids' => array( $ask ) ) )->get_data()['decided']['done'], 'A yes counts twice.' );
		$read = $tool( 'read_article', array( 'article' => $post ) );
		$tool( 'update_article', array( 'article' => $post, 'version' => $read['version'], 'title' => 'Too late' ) );
		wp_update_post( array( 'ID' => $post, 'post_title' => 'By hand' ) );
		$ask  = \Mantrio\Agent\Asks::for_screen()[0];
		$late = $this->rest( 'POST', '/agent', array( 'do' => 'yes', 'ids' => array( $ask['items'][0]['id'] ) ) )->get_data()['decided'];
		$this->check( $ask['items'][0]['old'] && 'By hand' === get_post( $post )->post_title && 1 === count( $late['failed'] ), 'A proposal writes over what a person has written since.' );
		wp_delete_post( $post, true );
		$old = wp_insert_post( wp_slash( array( 'post_status' => 'draft', 'post_content' => "<h2>Title</h2>\nLine one\n\n<ul><li>a</li><li>b <ul><li>c</li></ul></li></ul>\n\n[gallery ids=\"1\"]\n\nEnd" ) ) );
		$read = $tool( 'read_article', array( 'article' => $old ) );
		$this->check( 1 === preg_match( '/^## Title\n\nLine one\n\n\{\{part 3: .+\}\}\n\n\{\{part 4: .+\}\}\n\nEnd$/s', $read['text'] ), 'An article without blocks reads wrong: ' . $read['text'] );
		$tool( 'update_article', array( 'article' => $old, 'version' => $read['version'], 'text' => str_replace( 'End', 'Over', $read['text'] ) ) );
		$this->check( false !== strpos( get_post( $old )->post_content, '[gallery ids="1"]' ) && false !== strpos( get_post( $old )->post_content, 'Over' ), 'A shortcode of an old article is lost.' );
		wp_delete_post( $old, true );

		// What the signs cannot say comes back letter by letter, whatever is changed around it.
		$odd  = array(
			'<!-- wp:paragraph {"align":"right"} --><p class="has-text-align-right">Say <a href="/x" target="_blank" rel="noopener">more</a></p><!-- /wp:paragraph -->',
			'<!-- wp:paragraph --><p>One<br><br>two</p><!-- /wp:paragraph -->',
			'<!-- wp:paragraph --><p># no title</p><!-- /wp:paragraph -->',
			'<!-- wp:paragraph --><p></p><!-- /wp:paragraph -->',
			'<!-- wp:paragraph --><p>Write &lt;br&gt; here</p><!-- /wp:paragraph -->',
			'<!-- wp:smoke/thing {"a":{},"b":"\\u003c"} /-->',
			'<!-- wp:image {"id":5} --><figure class="wp-block-image"><img src="https://example.org/a.jpg" alt=""/></figure><!-- /wp:image -->',
			'<!-- wp:image {"id":6} --><figure class="wp-block-image"><img src="https://example.org/b.jpg" alt=""/></figure><!-- /wp:image -->',
			'<!-- wp:paragraph {"textColor":"red"} --><p class="has-red-color">The end</p><!-- /wp:paragraph -->',
		);
		$post = wp_insert_post( wp_slash( array( 'post_title' => 'Odd', 'post_status' => 'draft', 'post_content' => implode( "\n\n", $odd ) ) ) );
		$read = $tool( 'read_article', array( 'article' => $post ) );
		$done = $tool( 'update_article', array( 'article' => $post, 'version' => $read['version'], 'text' => str_replace( array( "\n\n{{part 7", 'The end' ), array( "\n{{part 7", 'An end' ), $read['text'] ) ) );
		$this->check( str_replace( 'The end', 'An end', implode( "\n\n", $odd ) ) === get_post( $post )->post_content, 'An article does not keep what was not changed: ' . $read['text'] . ' => ' . get_post( $post )->post_content . wp_json_encode( $done ) );
		$this->check( false !== strpos( $read['text'], '[more](/x)' ) && false !== strpos( $read['text'], 'Write <br> here' ), 'Words of an article cannot be read: ' . $read['text'] );
		$read = $tool( 'read_article', array( 'article' => $post ) );
		$this->check( 0 === strpos( $tool( 'update_article', array( 'article' => $post, 'version' => $read['version'], 'text' => 'Inside {{part 7: image}} of it' ) ), 'error' ), 'A part in the middle of a text gets lost.' );

		// Also a state of another plugin waits, and two photos that change places are a change that can be seen.
		register_post_status( 'smoke_state', array( 'public' => true ) );
		wp_update_post( array( 'ID' => $post, 'post_status' => 'smoke_state' ) );
		$read = $tool( 'read_article', array( 'article' => $post ) );
		$turn = preg_replace( '/(\{\{part 7[^}]*\}\})\s+(\{\{part 8[^}]*\}\})/', "$2\n\n$1", $read['text'] );
		$wait = $tool( 'update_article', array( 'article' => $post, 'version' => $read['version'], 'text' => $turn ) );
		$rows = wp_json_encode( \Mantrio\Agent\Asks::for_screen() );
		$this->check( isset( $wait['waits'] ) && false !== strpos( $rows, 'image, ' ) && false === strpos( $rows, 'part 7' ), 'A state of another plugin does not wait, or a proposal shows nothing: ' . $rows );
		\Mantrio\Agent\Asks::decide( array( \Mantrio\Agent\Asks::for_screen()[0]['items'][0]['id'] ), false );
		wp_delete_post( $post, true );
		$this->check( 0 === strpos( $tool( 'write_article', array( 'title' => 'x', 'text' => '{{part 1: gallery}}' ) ), 'error' ), 'A new article takes parts it cannot have.' );

		// Pages that are live: other words and texts for search engines only after a yes, and nothing but words changes.
		$form = '<!-- wp:group {"metadata":{"name":"Smokeword 030 7654321"}} --><div class="wp-block-group smokeword">%s</div><!-- /wp:group -->[smokeword a="Smokeword"]';
		$live = wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Smokeword', 'post_content' => sprintf( $form, '<!-- wp:paragraph --><p class="smokeword">Our Smokeword, <a href="tel:+49307654321">030 765 43 21</a></p><!-- /wp:paragraph -->' ) ) ) );
		$hits = $tool( 'find_live_text', array( 'find' => 'smokeword', 'kind' => 'pages' ) );
		$this->check( 1 === count( $hits['found'] ) && $live === $hits['found'][0]['article'] && 2 === $hits['places'], 'Words on a live page are not found: ' . wp_json_encode( $hits ) );
		$wait = $tool( 'replace_live_text', array( 'find' => '030 7654321', 'put' => '030 111 22 33', 'articles' => array( $live ) ) );
		$asks = \Mantrio\Agent\Asks::for_screen();
		$this->check( isset( $wait['waits'] ) && 2 === count( $asks[0]['items'][0]['rows'] ) && false !== strpos( get_post( $live )->post_content, '765 43 21' ), 'A live page changes without a yes, or nobody sees what would change: ' . wp_json_encode( $asks ) );
		$this->check( 0 === strpos( $tool( 'replace_live_text', array( 'find' => 'Smokeword', 'put' => 'x', 'articles' => array( $live ) ) ), 'error' ), 'A second proposal throws the first one away.' );
		\Mantrio\Agent\Asks::decide( array( $asks[0]['items'][0]['id'] ), true );
		$this->check( sprintf( $form, '<!-- wp:paragraph --><p class="smokeword">Our Smokeword, <a href="tel:+49301112233">030 111 22 33</a></p><!-- /wp:paragraph -->' ) === get_post( $live )->post_content, 'More than the words has changed: ' . get_post( $live )->post_content );
		// Signs of HTML, quotes in a tag, numbers of others, addresses and commands stay as they are.
		$swap = static function ( $was, $find, $put ) {
			return \Mantrio\Agent\Words::live( $was, \Mantrio\Agent\Words::what( $find ), $put )[0];
		};
		foreach ( array(
			array( 'It&#039;s 39 Euro', '39', '49', 'It&#039;s 49 Euro' ),
			array( 'Fish &amp; Chips', 'amp', 'x', 'Fish &amp; Chips' ),
			array( 'Fish &amp; Chips', 'Fish & Chips', 'Tea & Cake', 'Tea &amp; Cake' ),
			array( '<img src="a.jpg" alt="5 > 3 sale"> sale', 'sale', 'x" onerror="alert(1)', '<img src="a.jpg" alt="5 > 3 sale"> x" onerror="alert(1)' ),
			array( '<a title="5 > 3 sale>sale', 'sale', 'x', '<a title="5 > 3 sale>sale' ),
			array( 'Vienna +43 30 1234567', '+49 30 1234567', '+49 40 9999999', 'Vienna +43 30 1234567' ),
			array( 'Vienna +43 30 1234567', '030 1234567', '040 9999999', 'Vienna +43 40 9999999' ),
			array( '(312) 555-1234 or 555-1234', '555 1234 0', '1', '(312) 555-1234 or 555-1234' ),
			array( '(312) 555-1234, home 555-1234', '555 1234', '555 9999', '(312) 555-1234, home 555 9999' ),
			array( 'Open 24/7 030 1234', '030 1234', '040 1', 'Open 24/7 040 1' ),
			array( '1.234.567 Euro, ISBN 978-1234567', '1234567', '7654321', '1.234.567 Euro, ISBN 978-1234567' ),
			array( "<a href='tel:+49301234567'>a</a><a href=\"https://wa.me/49301234567?text=1\">b</a>", '030 1234567', '040 9999999', "<a href='tel:+49409999999'>a</a><a href=\"https://wa.me/49409999999?text=1\">b</a>" ),
			array( 'By acme: https://twitter.com/acme/status/12345', 'acme', 'Newco', 'By Newco: https://twitter.com/acme/status/12345' ),
			array( 'A word', 'word', '[gallery]', 'A &#91;gallery&#93;' ),
			array( 'Call 1-212-555-1234', '(212) 555-1234', '(212) 555-9999', 'Call +1 212 555-9999' ),
			array( 'Call 1-212-555-1234', '+1 212 555 1234', '+1 212 555 9999', 'Call +1 212 555 9999' ),
			array( '<a href="tel:12125551234">x</a>', '(212) 555-1234', '(212) 555-9999', '<a href="tel:+12125559999">x</a>' ),
			array( '<a href="tel:+49-30-1234567">x</a>', '030 1234567', '040 9999999', '<a href="tel:+49409999999">x</a>' ),
			array( 'Roma +39 06 1234567', '06 1234567', '06 7654321', 'Roma +39 06 7654321' ),
			array( 'On 2024-01-15 20:00', '+1 202 401 1520', '+1 202 999 9999', 'On 2024-01-15 20:00' ),
			array( '<a href="mailto:old@x.example">old@x.example</a>', 'old@x.example', 'new@x.example', '<a href="mailto:new@x.example">new@x.example</a>' ),
			array( '<a href="mailto:old@x.example">old@x.example</a>', 'old@x.example', 'us', '<a href="mailto:old@x.example">us</a>' ),
			array( '<a href="https://old.example/a">old.example</a>', 'old.example', 'new.example', '<a href="https://new.example/a">new.example</a>' ),
		) as $case ) {
			$this->check( $case[3] === $swap( $case[0], $case[1], $case[2] ), "\"{$case[1]}\" in \"{$case[0]}\" becomes: " . $swap( $case[0], $case[1], $case[2] ) );
		}
		$rows = \Mantrio\Agent\Words::live( str_repeat( 'Something long. ', 30 ) . 'One word, ' . str_repeat( 'something else. ', 30 ) . 'two word.', \Mantrio\Agent\Words::what( 'word' ), str_repeat( 'nice ', 30 ) . 'END' )[1];
		$this->check( 2 === count( $rows ) && false !== strpos( $rows[0][1], 'END' ) && false !== strpos( $rows[1][1], 'END' ) && false !== strpos( $rows[1][0], 'two word' ), 'The owner does not see every place and all new words: ' . wp_json_encode( $rows ) );
		$this->check( 0 === strpos( $tool( 'replace_live_text', array( 'find' => 'Smokeword', 'put' => str_repeat( 'long ', 60 ) ) ), 'error' ), 'Very long new words are taken.' );

		// What the owner has built in stays, also beside a word that changes, and when the account may not write every HTML.
		wp_update_post( wp_slash( array( 'ID' => $live, 'post_content' => '<!-- wp:shortcode -->[gallery ids="1,2"]<!-- /wp:shortcode --><!-- wp:html --><div>Call Smokeword <iframe src="https://example.org"></iframe></div><!-- /wp:html -->' ) ) );
		$tool( 'replace_live_text', array( 'find' => 'Smokeword', 'put' => 'us', 'articles' => array( $live ) ) );
		$ask = \Mantrio\Agent\Asks::for_screen()[0]['items'][0];
		$cap = static function ( $caps, $asked ) {
			return 'unfiltered_html' === $asked ? array( 'do_not_allow' ) : $caps;
		};
		add_filter( 'map_meta_cap', $cap, 10, 2 );
		$said = \Mantrio\Agent\Asks::decide( array( $ask['id'] ), true );
		remove_filter( 'map_meta_cap', $cap, 10 );
		$this->check( 0 === $said['done'] && false !== strpos( get_post( $live )->post_content, '<iframe' ), 'A yes takes away HTML that the account may not write.' );
		\Mantrio\Agent\Asks::decide( array( $ask['id'] ), true );
		$this->check( false !== strpos( get_post( $live )->post_content, '[gallery ids="1,2"]' ) && false !== strpos( get_post( $live )->post_content, 'Call us <iframe' ), 'A command of WordPress breaks beside a word that changes: ' . get_post( $live )->post_content );
		$seo = $tool( 'suggest_search_texts', array( 'texts' => array( array( 'article' => $live, 'title' => 'Found', 'description' => 'What people find' ), array( 'article' => 999999999, 'title' => 'x' ) ) ) );
		$ask = \Mantrio\Agent\Asks::for_screen()[0]['items'][0];
		$this->check( isset( $seo['waits'] ) && 1 === count( $seo['notes'] ) && 'Found' === $ask['rows'][0]['after'] && ! $ask['old'] && false === strpos( wp_json_encode( get_post_meta( $live ) ), 'Found' ), 'Texts for search engines do not wait for a yes.' );
		\Mantrio\Agent\Asks::decide( array( $ask['id'] ), true );
		$this->check( false !== strpos( wp_json_encode( get_post_meta( $live ) ), 'What people find' ) && ! preg_grep( '/^Smokeword$/', array_column( $tool( 'list_search_texts', array( 'kind' => 'pages' ) )['found'], 'title' ) ), 'Texts for search engines are not saved.' );
		$tool( 'suggest_search_texts', array( 'texts' => array( array( 'article' => $live, 'title' => 'Late' ) ) ) );
		foreach ( \Mantrio\Builder\Composer::seo_keys() as $name => $key ) {
			'title' === $name ? update_post_meta( $live, $key, 'By hand' ) : null;
		}
		$ask = \Mantrio\Agent\Asks::for_screen()[0]['items'][0];
		\Mantrio\Agent\Asks::decide( array( $ask['id'] ), true );
		$this->check( $ask['old'] && false === strpos( wp_json_encode( get_post_meta( $live ) ), 'Late' ), 'A proposal writes over texts for search engines that somebody has changed.' );
		wp_delete_post( $live, true );

		// An app sees what waits, and takes back only what it has proposed itself.
		$twin = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'New page' ) );
		$cart = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'New page', 'post_content' => '<!-- wp:smoke/cart /-->' ) );
		$seen = array_column( $tool( 'list_search_texts', array( 'kind' => 'pages' ) )['found'], null, 'article' );
		$this->check( isset( $seen[ $twin ] ) && false !== strpos( implode( ' ', $seen[ $twin ]['to_do'] ), 'says nothing' ) && ! isset( $seen[ $cart ] ), 'A title that says nothing is not named, or a cart is: ' . wp_json_encode( isset( $seen[ $twin ] ) ? $seen[ $twin ] : null ) );
		$tool( 'suggest_search_texts', array( 'texts' => array( array( 'article' => $twin, 'title' => 'A better title' ) ) ) );
		$wait = wp_list_filter( $tool( 'site_checkup', array() )['waiting'], array( 'what' => 'texts for search engines' ) );
		$mine = reset( $wait );
		$this->check( $mine && $mine['yours'] && 0 === strpos( $tool( 'withdraw_proposal', array( 'ids' => array( 'nothing' ) ) ), 'error' ), 'An app does not see what waits.' );
		$this->check( $mine && 1 === $tool( 'withdraw_proposal', array( 'ids' => array( $mine['id'] ) ) )['taken_back'] && ! \Mantrio\Agent\Asks::waits( 'seo', $twin ), 'A proposal cannot be taken back.' );
		wp_delete_post( $twin, true );
		wp_delete_post( $cart, true );

		// Photos and notes wait, too. The words of the owner are never written over.
		$photo = wp_insert_attachment( array( 'post_title' => 'smoke', 'post_mime_type' => 'image/png', 'post_status' => 'inherit' ), 'smoke.png' );
		$tool( 'describe_photos', array( 'photos' => array( array( 'photo' => $photo, 'shows' => 'A red <i>door</i>' ) ) ) );
		$tool( 'suggest_note', array( 'text' => 'We say guests.' ) );
		$this->check( ! in_array( $photo, \Mantrio\Agent\Asks::bare_photos( 100 )['ids'], true ), 'A photo whose description waits is asked for again.' );
		$this->check( '' === (string) get_post_meta( $photo, '_wp_attachment_image_alt', true ) && $note_were === \Mantrio\Agent\Rules::notes() && 2 === \Mantrio\Agent\Asks::count(), 'A description or a note counts without a yes.' );
		update_post_meta( $photo, '_wp_attachment_image_alt', 'Mine' );
		$ids = array();
		foreach ( \Mantrio\Agent\Asks::for_screen() as $group ) {
			$ids[] = $group['items'][0]['id'];
		}
		$both = $this->rest( 'POST', '/agent', array( 'do' => 'yes', 'ids' => $ids ) )->get_data()['decided'];
		$this->check( 1 === $both['done'] && 'Mine' === get_post_meta( $photo, '_wp_attachment_image_alt', true ) && false !== strpos( \Mantrio\Agent\Rules::notes(), 'We say guests.' ), 'A yes writes over a description, or a note is lost.' );
		// How a section looks beside its content.
		$look  = $tool( 'add_section', array( 'website' => $id, 'page' => 'home', 'kind' => 'cta-banner', 'content' => array( 'title' => 'Shape' ), 'design' => array( 'title_size' => 120, 'photo_behind' => 'beach', 'phone' => array( 'title_size' => 80, 'align' => 'center' ), 'hide_on' => array( 'tablet' ), 'align' => 'sideways' ) ) );
		$this->check( false !== strpos( wp_json_encode( $look ), 'not taken' ), 'An app does not hear that a look was not taken.' );
		$shape = static function () use ( $id, $look, $tool ) {
			$read = $tool( 'read_page', array( 'website' => $id, 'page' => 'home', 'section' => $look['section'] ) );

			return isset( $read['design'] ) ? $read['design'] : array();
		};
		$was   = $shape();
		$this->check( 120 === $was['title_size'] && 'beach' === $was['photo_behind'] && 60 === $was['photo_darkness'] && array( 'title_size' => 80, 'align' => 'center' ) === $was['phone'] && array( 'tablet' ) === $was['hide_on'], 'An app cannot change how a section looks: ' . wp_json_encode( $was ) );
		$tool( 'update_section', array( 'website' => $id, 'section' => $look['section'], 'design' => array( 'photo_darkness' => 30, 'phone' => array( 'title_size' => 90 ) ) ) );
		$this->check( 30 === $shape()['photo_darkness'] && 'center' === $shape()['phone']['align'] && 90 === $shape()['phone']['title_size'], 'A small change of the look takes the rest away.' );
		$tool( 'update_section', array( 'website' => $id, 'section' => $look['section'], 'design' => array( 'standard' => true ) ) );
		$this->check( array() === $shape(), 'A section does not go back to its usual look.' );
		$tool( 'remove_section', array( 'website' => $id, 'section' => $look['section'] ) );

		$this->check( 0 === strpos( $tool( 'describe_photos', array( 'photos' => array( array( 'photo' => $photo, 'shows' => 'x y' ) ) ) ), 'error' ), 'A described photo is described again.' );
		wp_delete_attachment( $photo, true );
		\Mantrio\Agent\Rules::set_notes( '', $note_were );

		// What an app does outside of a website is in the list, too. Numbers of messages are told, and nothing of what they say.
		$tools = array_column( \Mantrio\Agent\Journal::all( 'diary' ), 'tool' );
		$this->check( ! array_diff( array( 'create_website', 'update_article' ), $tools ), 'The list of changes is not complete.' );
		$health = wp_json_encode( $tool( 'site_checkup' ) );
		$this->check( false === strpos( $health, '@' ) && false !== strpos( $health, 'unread_messages' ), 'The checkup says too much, or too little.' );
		$this->check( array( 'image/webp' ) === array_column( $tool( 'see_photos', array( 'photos' => array( 'beach', 'nothere' ) ) )['_pictures'], 0 ), 'A photo cannot be seen.' );

		Sites::delete( $id );
		foreach ( array( 'mantrio_agent_asks' => $asks_were, 'mantrio_agent_log_diary' => $log_was ) as $name => $value ) {
			false === $value ? delete_option( $name ) : update_option( $name, $value, false );
		}
	}

	/**
	 * What an app may do in a shop: read, propose, write drafts, and hear sums.
	 */
	private function shop() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			$this->check( ! array_intersect( array( 'list_products', 'suggest_product_changes', 'write_product', 'shop_numbers' ), array_keys( \Mantrio\Agent\Tools::all() ) ), 'The tools for the shop are there without a shop.' );

			return 'left out, WooCommerce is not active here';
		}

		$tool = static function ( $name, $args = array() ) {
			$done = \Mantrio\Agent\Tools::run( $name, $args );

			return is_wp_error( $done ) ? 'error: ' . $done->get_error_message() : $done;
		};
		$were = array();
		foreach ( array( 'mantrio_agent_asks', 'mantrio_agent_log_diary' ) as $name ) {
			$were[ $name ] = get_option( $name );
			delete_option( $name );
		}
		$fix = array(
			'pre_option_woocommerce_price_num_decimals' => '2',
			'pre_option_woocommerce_currency'           => 'EUR',
			'pre_option_woocommerce_manage_stock'       => 'yes',
			'pre_option_woocommerce_calc_taxes'         => 'no',
			'pre_option_timezone_string'                => 'Pacific/Auckland',
		);
		foreach ( $fix as $name => $value ) {
			$fix[ $name ] = static function () use ( $value ) {
				return $value;
			};
			add_filter( $name, $fix[ $name ] );
		}

		$group = wp_insert_term( 'Smoke & Mugs', 'product_cat' )['term_id'];
		$make  = static function ( $name, $price, $more = array() ) use ( $group ) {
			$product = new WC_Product_Simple();
			$product->set_props( $more + array( 'name' => $name, 'regular_price' => $price, 'status' => 'publish', 'category_ids' => array( $group ) ) );

			return $product->save();
		};
		$cup   = $make( 'Smokecup', '9.99', array( 'sku' => 'SMOKE-1' ) );
		$jug   = $make( 'Smokejug', '30', array( 'sale_price' => '20', 'description' => 'A jug', 'manage_stock' => true, 'stock_quantity' => 5 ) );
		$free  = $make( 'Smokenoprice', '' );
		$draft = $make( 'Smokedraft', '10', array( 'status' => 'draft' ) );
		$shirt = new WC_Product_Variable();
		$size  = new WC_Product_Attribute();
		$size->set_name( 'Size' );
		$size->set_options( array( 'S', 'L' ) );
		$size->set_visible( true );
		$size->set_variation( true );
		$shirt->set_props( array( 'name' => 'Smokeshirt', 'status' => 'publish', 'category_ids' => array( $group ) ) );
		$shirt->set_attributes( array( $size ) );
		$shirt = $shirt->save();
		$sizes = array();
		foreach ( array( 'S' => '20', 'L' => '40' ) as $name => $price ) {
			$one = new WC_Product_Variation();
			$one->set_props( array( 'parent_id' => $shirt, 'regular_price' => $price, 'status' => 'publish', 'attributes' => array( 'size' => $name ) ) );
			$sizes[ $name ] = $one->save();
		}
		WC_Product_Variable::sync( $shirt );

		$price = static function ( $id ) {
			$product = wc_get_product( $id );

			return array( $product->get_regular_price( 'edit' ), $product->get_sale_price( 'edit' ), (string) get_post_meta( $id, '_price', true ) );
		};
		$stock = static function ( $id ) {
			$product = wc_get_product( $id );

			return array( $product->get_manage_stock( 'edit' ), $product->get_stock_quantity( 'edit' ), $product->get_stock_status( 'edit' ) );
		};
		$asked = static function ( $id = 0 ) {
			foreach ( \Mantrio\Agent\Asks::for_screen() as $row ) {
				foreach ( $row['items'] as $item ) {
					if ( ! $id || \Mantrio\Agent\Asks::one( 'shop', $id )['id'] === $item['id'] ) {
						return $item;
					}
				}
			}
			return null;
		};
		$say   = static function ( $yes = true ) {
			$ids = array();
			foreach ( \Mantrio\Agent\Asks::for_screen() as $row ) {
				$ids = array_merge( $ids, array_column( $row['items'], 'id' ) );
			}
			return \Mantrio\Agent\Asks::decide( $ids, $yes );
		};
		$undo  = static function () {
			return \Mantrio\Agent\Journal::undo_shop( \Mantrio\Agent\Journal::all( 'diary' )[0]['id'] );
		};
		$day   = static function ( $days ) {
			return wp_date( 'Y-m-d', time() + $days * DAY_IN_SECONDS );
		};

		// The list.
		$list = $tool( 'list_products', array( 'category' => 'Smoke & Mugs' ) );
		$rows = array_column( $list['products'], null, 'product' );
		$this->check( 5 === $list['all'] && 'EUR' === $list['currency'] && array( 'photo', 'description' ) === $rows[ $cup ]['missing'] && '9.99' === $rows[ $cup ]['price'] && array( 'Smoke & Mugs' ) === $rows[ $cup ]['categories'], 'The list of products is wrong: ' . wp_json_encode( $list ) );
		$this->check( '20.00' === $rows[ $jug ]['sale_price'] && 5.0 === (float) $rows[ $jug ]['stock'] && 2 === count( $rows[ $shirt ]['variations'] ) && '40.00' === array_column( $rows[ $shirt ]['variations'], 'price', 'product' )[ $sizes['L'] ] && false !== strpos( wp_json_encode( $rows[ $shirt ]['variations'] ), 'Size: L' ), 'Sale, stock or variations are not told: ' . wp_json_encode( $rows ) );
		$only = static function ( $args ) use ( $tool ) {
			$found = array_column( $tool( 'list_products', $args + array( 'category' => 'Smoke & Mugs' ) )['products'], 'product' );
			sort( $found );
			return $found;
		};
		$this->check( array( $jug ) === $only( array( 'only' => 'on_sale' ) ) && array( $draft ) === $only( array( 'only' => 'drafts' ) ) && ! in_array( $jug, $only( array( 'only' => 'without_description' ) ), true ) && in_array( $cup, $only( array( 'only' => 'without_description' ) ), true ) && 5 === count( $only( array( 'only' => 'without_photo' ) ) ), 'A filter of the list of products does not work.' );
		$this->check( array( $cup ) === $only( array( 'words' => 'SMOKE-1' ) ) && array( $jug ) === $only( array( 'words' => 'Smokejug' ) ) && 0 === strpos( $tool( 'list_products', array( 'category' => 'Nothere' ) ), 'error' ), 'Products are not found by SKU or words.' );

		// What is no price is refused, and nothing waits then.
		foreach ( array(
			array( 'price' => '0' ),
			array( 'price' => '-5' ),
			array( 'price' => '1.250' ),
			array( 'price' => '1,250.00' ),
			array( 'price' => 'about 5' ),
			array( 'sale_price' => '9.99' ),
			array( 'sale_price' => '12' ),
			array( 'sale_from' => $day( 1 ) ),
			array( 'sale_price' => '5', 'sale_until' => $day( -2 ) ),
			array( 'sale_price' => '5', 'sale_from' => $day( 5 ), 'sale_until' => $day( 3 ) ),
			array( 'sale_price' => '5', 'sale_from' => '2027-02-30' ),
		) as $row ) {
			$this->check( 0 === strpos( wp_json_encode( $tool( 'suggest_product_changes', array( 'changes' => array( array( 'product' => $cup ) + $row ) ) ) ), '"error' ), 'This is taken as a price: ' . wp_json_encode( $row ) );
		}
		foreach ( array( array( 'product' => $jug, 'price' => '15' ), array( 'product' => $shirt, 'price' => '15' ), array( 'product' => $jug, 'in_stock' => false ), array( 'product' => 999999999, 'price' => '5' ), array( 'product' => $free, 'sale_price' => '5' ) ) as $row ) {
			$this->check( 0 === strpos( wp_json_encode( $tool( 'suggest_product_changes', array( 'changes' => array( $row ) ) ) ), '"error' ), 'This is possible: ' . wp_json_encode( $row ) );
		}
		foreach ( array( -100, -150, 10, 0 ) as $percent ) {
			$this->check( is_string( $tool( 'suggest_product_changes', array( 'many' => array( 'category' => 'all', 'percent' => $percent ) ) ) ), "A sale of $percent % is possible." );
		}
		$this->check( 0 === \Mantrio\Agent\Asks::count(), 'What was refused waits all the same.' );

		// A sale with days: nothing changes without the yes, then WooCommerce has it, and it can be taken back.
		$said = $tool( 'suggest_product_changes', array( 'changes' => array( array( 'product' => $cup, 'sale_price' => '4,50', 'sale_from' => $day( 0 ), 'sale_until' => $day( 6 ) ) ) ) );
		$item = $asked( $cup );
		$this->check( isset( $said['waits'] ) && isset( $said['shown'][0]['marked'] ) && 1 === count( $item['marks'] ) && ! $item['old'] && 1 === count( $item['rows'] ) && array( '9.99', '', '9.99' ) === $price( $cup ), 'A sale does not wait for the yes, or half the price is not marked: ' . wp_json_encode( array( $said, $item ) ) );
		$this->check( 1 === $say()['done'] && array( '9.99', '4.5', '4.5' ) === $price( $cup ) && $day( 6 ) . ' 23:59:59' === wp_date( 'Y-m-d H:i:s', wc_get_product( $cup )->get_date_on_sale_to( 'edit' )->getTimestamp() ), 'The yes does not start the sale: ' . wp_json_encode( $price( $cup ) ) );
		$this->check( isset( \Mantrio\Agent\Journal::all( 'diary' )[0]['shop'] ) && array( 'kept' => 0, 'left' => 0 ) === $undo() && array( '9.99', '', '9.99' ) === $price( $cup ) && is_wp_error( $undo() ), 'A sale cannot be taken back, or twice.' );

		// A sale that begins later does not count today.
		$tool( 'suggest_product_changes', array( 'changes' => array( array( 'product' => $cup, 'sale_price' => '8', 'sale_from' => $day( 3 ) ) ) ) );
		$say();
		$this->check( array( '9.99', '8', '9.99' ) === $price( $cup ) && $day( 3 ) . ' 00:00:00' === wp_date( 'Y-m-d H:i:s', wc_get_product( $cup )->get_date_on_sale_from( 'edit' )->getTimestamp() ), 'A sale that begins later counts today.' );
		$undo();

		// A percentage for a category: counted here, for variations too, never dearer than now, drafts left alone.
		$said = $tool( 'suggest_product_changes', array( 'many' => array( 'category' => 'Smoke & Mugs', 'percent' => -10 ) ) );
		$this->check( 2 === \Mantrio\Agent\Asks::count() && false !== strpos( wp_json_encode( $said ), (string) $jug ) && null === \Mantrio\Agent\Asks::one( 'shop', $draft ), 'A percentage takes the wrong products: ' . wp_json_encode( $said ) );
		$twice = $tool( 'suggest_product_changes', array( 'many' => array( 'category' => (string) $group, 'percent' => -15 ) ) );
		$this->check( 2 === \Mantrio\Agent\Asks::count() && isset( $twice['notes'] ), 'A better proposal does not take the place of the first one.' );
		$say();
		$parent = wc_get_product( $shirt );
		$this->check( '8.49' === $price( $cup )[1] && '17' === $price( $sizes['S'] )[1] && '34' === $price( $sizes['L'] )[1] && '20' === $price( $jug )[1] && 17.0 === (float) $parent->get_variation_price( 'min' ) && 34.0 === (float) $parent->get_variation_price( 'max' ) && ! array_diff( array( '17', '34' ), get_post_meta( $shirt, '_price', false ) ), 'A percentage is counted wrongly: ' . wp_json_encode( array( $price( $cup ), $price( $sizes['S'] ), $price( $sizes['L'] ) ) ) );
		$diary = \Mantrio\Agent\Journal::all( 'diary' )[0];
		$this->check( 3 === count( $diary['diff'] ) && false !== strpos( $diary['text'], '2' ), 'One proposal is not one row in the diary: ' . wp_json_encode( $diary ) );

		// The owner changes one price by hand. It stays when the rest goes back.
		$hand = wc_get_product( $cup );
		$hand->set_sale_price( '7' );
		$hand->save();
		$back = $undo();
		$this->check( 1 === $back['kept'] && '7' === $price( $cup )[1] && '' === $price( $sizes['S'] )[1] && '' === $price( $sizes['L'] )[1] && 40.0 === (float) wc_get_product( $shirt )->get_variation_price( 'max' ), 'Taking back does not keep what the owner has changed: ' . wp_json_encode( $back ) );
		$tool( 'suggest_product_changes', array( 'changes' => array( array( 'product' => $cup, 'end_sale' => true ) ) ) );
		$say();
		$this->check( array( '9.99', '', '9.99' ) === $price( $cup ), 'A sale cannot be ended.' );

		// In a shop without cents.
		$yen = static function () {
			return '0';
		};
		add_filter( 'pre_option_woocommerce_price_num_decimals', $yen, 20 );
		$tool( 'suggest_product_changes', array( 'many' => array( 'products' => array( $shirt ), 'percent' => 7.4, 'set' => 'price' ) ) );
		$say();
		$this->check( '21' === $price( $sizes['S'] )[0] && '43' === $price( $sizes['L'] )[0] && 0 === strpos( wp_json_encode( $tool( 'suggest_product_changes', array( 'changes' => array( array( 'product' => $cup, 'price' => '10.5' ) ) ) ) ), '"error' ), 'Cents are used in a shop without them: ' . wp_json_encode( $price( $sizes['S'] ) ) );
		remove_filter( 'pre_option_woocommerce_price_num_decimals', $yen, 20 );
		$undo();

		// Price and stock wait together, and each stands for itself.
		$tool( 'suggest_product_changes', array( 'changes' => array( array( 'product' => $jug, 'price' => '33' ) ) ) );
		$tool( 'suggest_product_changes', array( 'changes' => array( array( 'product' => $jug, 'stock' => 50 ), array( 'product' => $cup, 'in_stock' => false ) ) ) );
		$this->check( 2 === \Mantrio\Agent\Asks::count() && 2 === count( $asked( $jug )['rows'] ), 'A proposal for the stock takes that for the price away.' );
		wc_update_product_stock( $jug, 1, 'decrease' );
		$this->check( $asked( $jug )['old'], 'Somebody has bought, and the proposal does not notice.' );
		$said = $say();
		$this->check( 1 === $said['done'] && 1 === count( $said['failed'] ) && array( true, 4, 'instock' ) === $stock( $jug ) && '30' === $price( $jug )[0] && 'outofstock' === $stock( $cup )[2] && 0 === \Mantrio\Agent\Asks::count(), 'A proposal writes over what has changed since: ' . wp_json_encode( array( $said, $stock( $jug ), $stock( $cup ) ) ) );
		$this->check( array( $cup ) === $only( array( 'only' => 'out_of_stock' ) ), 'What is sold out is not found.' );
		$undo();
		$tool( 'suggest_product_changes', array( 'changes' => array( array( 'product' => $jug, 'price' => '33' ), array( 'product' => $cup, 'stock' => 3 ) ) ) );
		wc_update_product_stock( $jug, 1, 'decrease' );
		$say();
		$this->check( array( '33', '20', '20' ) === $price( $jug ) && array( true, 3, 'instock' ) === $stock( $cup ), 'Somebody who buys stands in the way of a new price.' );
		$undo();
		$this->check( '30' === $price( $jug )[0] && array( false, null, 'instock' ) === $stock( $cup ), 'The stock is not as before: ' . wp_json_encode( $stock( $cup ) ) );

		// WooCommerce ends a sale by itself. Nobody has changed the price then.
		$past = wc_get_product( $jug );
		$past->set_date_on_sale_to( time() - 60 );
		$past->save();
		$tool( 'suggest_product_changes', array( 'changes' => array( array( 'product' => $jug, 'price' => '31' ) ) ) );
		wc_scheduled_sales();
		$this->check( ! $asked( $jug )['old'] && 1 === $say()['done'] && array( '31', '', '31' ) === $price( $jug ), 'The end of a sale spoils a proposal: ' . wp_json_encode( $price( $jug ) ) );

		// No, another app, and a person who has the product open.
		$tool( 'suggest_product_changes', array( 'changes' => array( array( 'product' => $cup, 'price' => '11' ) ) ) );
		$all = get_option( 'mantrio_agent_asks' );
		$all[ key( $all ) ]['by'] = 'Somebody else';
		update_option( 'mantrio_agent_asks', $all );
		$this->check( is_string( $tool( 'suggest_product_changes', array( 'changes' => array( array( 'product' => $cup, 'price' => '12' ) ) ) ) ), 'An app takes the proposal of another one away.' );
		$say( false );
		$this->check( '9.99' === $price( $cup )[0] && 0 === \Mantrio\Agent\Asks::count(), 'A no changes something.' );
		$tool( 'suggest_product_changes', array( 'changes' => array( array( 'product' => $cup, 'price' => '11' ) ) ) );
		$this->check( isset( $tool( 'suggest_product_changes', array( 'changes' => array( array( 'product' => $cup, 'price' => '9.99' ) ) ) )[0] ) && 1 === \Mantrio\Agent\Asks::count(), 'An app is not told that its earlier proposal waits.' );
		$editor = wp_insert_user( array( 'user_login' => 'smoke_shop', 'user_pass' => wp_generate_password(), 'role' => 'shop_manager', 'display_name' => 'Smoke Manager' ) );
		update_post_meta( $cup, '_edit_lock', time() . ':' . $editor );
		$said = $say();
		$this->check( 0 === $said['done'] && 1 === \Mantrio\Agent\Asks::count() && '9.99' === $price( $cup )[0], 'A price changes while somebody has the product open.' );
		delete_post_meta( $cup, '_edit_lock' );
		wp_trash_post( $cup );
		$say();
		$this->check( 0 === \Mantrio\Agent\Asks::count(), 'A proposal for a product in the trash stays.' );
		wp_untrash_post( $cup );
		wp_update_post( array( 'ID' => $cup, 'post_status' => 'publish' ) );

		// A draft changes at once, and only the owner publishes one.
		$said = $tool( 'suggest_product_changes', array( 'changes' => array( array( 'product' => $draft, 'price' => '12' ) ) ) );
		$this->check( isset( $said['done'] ) && ! isset( $said['waits'] ) && '12' === $price( $draft )[0], 'The price of a draft waits.' );
		$new  = $tool( 'write_product', array( 'name' => 'Smokenew <b>x</b>', 'price' => '7.5', 'summary' => 'Short', 'text' => "## Title\n\nA **good** thing [gallery]\n\n- one\n- two", 'category' => 'smoke & mugs', 'photo' => '999999999', 'stock' => 2 ) );
		$made = wc_get_product( $new['product'] );
		$this->check( 'draft' === $made->get_status() && 'Smokenew x' === $made->get_name() && '7.5' === $made->get_regular_price() && array( $group ) === $made->get_category_ids() && 2 === $made->get_stock_quantity() && 1 === count( $new['notes'] ), 'A new product is not as written: ' . wp_json_encode( $new ) );
		$this->check( false !== strpos( $made->get_description(), '<strong>good</strong>' ) && false === strpos( $made->get_description(), '<!--' ) && false === strpos( $made->get_description(), '[gallery]' ), 'The text of a new product is wrong: ' . $made->get_description() );
		$this->check( is_string( $tool( 'write_product', array( 'name' => 'x', 'price' => '-1' ) ) ) && isset( $tool( 'write_product', array( 'name' => 'Smokebare' ) )['notes'] ), 'A new product gets a price that is none.' );

		// Price and sale of one product in two entries, and numbers a percentage cannot take.
		$say( false );
		$tool( 'suggest_product_changes', array( 'changes' => array( array( 'product' => $cup, 'price' => '50' ), array( 'product' => $cup, 'sale_price' => '8' ) ) ) );
		$this->check( 2 === count( $asked( $cup )['rows'] ), 'The second entry for a product takes the price of the first one away.' );
		$say( false );
		$said = $tool( 'suggest_product_changes', array( 'many' => array( 'products' => array( $cup, $draft, $sizes['S'] ), 'percent' => -10 ) ) );
		$this->check( isset( $said['notes'] ) && false !== strpos( implode( ' ', $said['notes'] ), $draft . ', ' . $sizes['S'] ), 'A percentage leaves products out and does not say so: ' . wp_json_encode( $said ) );
		$say( false );

		// A better sale that begins later makes the product dearer until then.
		$tool( 'suggest_product_changes', array( 'many' => array( 'products' => array( $cup ), 'percent' => -10 ) ) );
		$say();
		$said = $tool( 'suggest_product_changes', array( 'changes' => array( array( 'product' => $cup, 'sale_price' => '8', 'sale_from' => $day( 3 ) ) ) ) );
		$this->check( isset( $said['shown'][0]['marked'] ), 'The owner is not told that the sale of today ends.' );
		$say( false );
		$undo();

		// With three decimals 1,250 could be both.
		$fils = static function () {
			return '3';
		};
		add_filter( 'pre_option_woocommerce_price_num_decimals', $fils, 20 );
		$this->check( is_string( $tool( 'suggest_product_changes', array( 'changes' => array( array( 'product' => $cup, 'price' => '1,250' ) ) ) ) ) && is_array( $tool( 'suggest_product_changes', array( 'changes' => array( array( 'product' => $cup, 'price' => '1.250' ) ) ) ) ), 'A thousand becomes one in a shop with three decimals.' );
		remove_filter( 'pre_option_woocommerce_price_num_decimals', $fils, 20 );
		$say( false );

		// The subscription of a plugin says that it is a simple product, too.
		$odd  = get_class(
			new class() extends WC_Product_Simple {
				public function get_type() {
					return 'smokesub';
				}
				public function is_type( $type ) {
					return in_array( 'simple', (array) $type, true ) || parent::is_type( $type );
				}
			}
		);
		$turn = static function ( $name, $type, $kind, $id ) use ( $odd, $cup ) {
			return (int) $id === $cup ? $odd : $name;
		};
		add_filter( 'woocommerce_product_class', $turn, 10, 4 );
		clean_post_cache( $cup );
		$this->check( is_string( $tool( 'suggest_product_changes', array( 'changes' => array( array( 'product' => $cup, 'price' => '5' ) ) ) ) ), 'A price is proposed for a kind of product that has it somewhere else.' );
		remove_filter( 'woocommerce_product_class', $turn, 10 );
		clean_post_cache( $cup );
		$say( false );

		// The server stops in the middle of a product. The diary knows it, and a second yes does the rest.
		$turn = 0;
		$stop = static function () use ( &$turn ) {
			if ( 2 === ++$turn ) {
				throw new Exception( 'Stopped.' );
			}
		};
		$half = static function () use ( $tool, $shirt, $say, $stop, &$turn ) {
			$turn = 0;
			$tool( 'suggest_product_changes', array( 'many' => array( 'products' => array( $shirt ), 'percent' => -10 ) ) );
			add_action( 'woocommerce_before_product_object_save', $stop );
			try {
				$say();
			} catch ( Exception $e ) {
				$turn = -1;
			}
			remove_action( 'woocommerce_before_product_object_save', $stop );
			return -1 === $turn;
		};
		$this->check( $half() && '18' === $price( $sizes['S'] )[1] && '' === $price( $sizes['L'] )[1] && ! $asked( $shirt )['old'], 'A product that is changed in part cannot be finished.' );
		$this->check( 1 === $say()['done'] && '18' === $price( $sizes['S'] )[1] && '36' === $price( $sizes['L'] )[1] && 2 === count( \Mantrio\Agent\Journal::all( 'diary' )[0]['diff'] ), 'The second yes does not do the rest.' );
		$this->check( array( 'kept' => 0, 'left' => 0 ) === $undo() && '' === $price( $sizes['S'] )[1] && '' === $price( $sizes['L'] )[1], 'What was done in two parts cannot be taken back.' );
		$this->check( $half() && ! is_wp_error( $undo() ) && '' === $price( $sizes['S'] )[1], 'Half a change cannot be taken back.' );
		$say( false );

		// Somebody buys the second variation while the first one is saved.
		$tool( 'suggest_product_changes', array( 'changes' => array( array( 'product' => $sizes['S'], 'stock' => 5 ), array( 'product' => $sizes['L'], 'stock' => 5 ) ) ) );
		$say();
		$tool( 'suggest_product_changes', array( 'changes' => array( array( 'product' => $sizes['S'], 'stock' => 9 ), array( 'product' => $sizes['L'], 'stock' => 9 ) ) ) );
		$buy = static function () use ( &$buy, $sizes ) {
			remove_action( 'woocommerce_after_product_object_save', $buy );
			wc_update_product_stock( $sizes['L'], 3, 'decrease' );
		};
		add_action( 'woocommerce_after_product_object_save', $buy );
		$said = $say();
		remove_action( 'woocommerce_after_product_object_save', $buy );
		$this->check( 1 === count( $said['failed'] ) && 9 === $stock( $sizes['S'] )[1] && 2 === $stock( $sizes['L'] )[1] && 1 === count( \Mantrio\Agent\Journal::all( 'diary' )[0]['diff'] ), 'The stock forgets who bought at the same moment: ' . wp_json_encode( array( $said, $stock( $sizes['L'] ) ) ) );

		// A shirt that is sold out in all sizes is one product.
		$many = $tool( 'shop_numbers' )['stock']['sold_out'];
		$tool( 'suggest_product_changes', array( 'changes' => array( array( 'product' => $sizes['S'], 'stock' => 0 ), array( 'product' => $sizes['L'], 'stock' => 0 ) ) ) );
		$say();
		$this->check( $many + 1 === $tool( 'shop_numbers' )['stock']['sold_out'], 'Each size that is sold out counts as a product.' );

		$this->sales( $tool, $cup, $sizes['L'], $shirt );

		// Who may not edit products or see reports hears nothing.
		$cap = static function ( $caps, $asked ) {
			return in_array( $asked, array( 'edit_products', 'view_woocommerce_reports' ), true ) ? array( 'do_not_allow' ) : $caps;
		};
		$tool( 'suggest_product_changes', array( 'changes' => array( array( 'product' => $cup, 'price' => '11' ) ) ) );
		add_filter( 'map_meta_cap', $cap, 10, 2 );
		foreach ( array( 'list_products' => array(), 'suggest_product_changes' => array( 'changes' => array( array( 'product' => $cup, 'price' => '5' ) ) ), 'write_product' => array( 'name' => 'x' ), 'shop_numbers' => array() ) as $name => $args ) {
			$this->check( 0 === strpos( wp_json_encode( $tool( $name, $args ) ), '"error' ), "$name works without the right for it." );
		}
		$said = $say();
		$this->check( 0 === $said['done'] && 1 === \Mantrio\Agent\Asks::count(), 'Somebody who may not edit products says yes: ' . wp_json_encode( $said ) );
		remove_filter( 'map_meta_cap', $cap, 10 );
		$this->check( isset( \Mantrio\Agent\Tools::all()['shop_numbers']['reads'], \Mantrio\Agent\Tools::all()['list_products']['reads'] ) && empty( \Mantrio\Agent\Tools::all()['suggest_product_changes']['reads'] ) && empty( \Mantrio\Agent\Tools::all()['write_product']['reads'] ), 'An app that may only read can do too much in the shop, or too little.' );

		foreach ( array_merge( array_values( $sizes ), array_column( $tool( 'list_products', array( 'words' => 'Smoke' ) )['products'], 'product' ), array( $cup, $jug, $free, $draft, $shirt ) ) as $id ) {
			$product = wc_get_product( $id );
			$product ? $product->delete( true ) : null;
		}
		wp_delete_term( $group, 'product_cat' );
		wp_delete_user( $editor );
		foreach ( $fix as $name => $work ) {
			remove_filter( $name, $work );
		}
		foreach ( $were as $name => $value ) {
			false === $value ? delete_option( $name ) : update_option( $name, $value, false );
		}

		return 'list, proposals, undo, drafts, numbers';
	}

	/**
	 * The numbers of the shop, counted in both ways, long ago so that nothing else is in them.
	 *
	 * @param callable $tool
	 * @param int      $cup
	 * @param int      $large A variation.
	 * @param int      $shirt Its product.
	 */
	private function sales( $tool, $cup, $large, $shirt ) {
		$made = array();
		$sell = static function ( $when, $rows, $more = array() ) use ( &$made ) {
			$more += array( 'status' => 'completed', 'currency' => 'EUR', 'delivery' => 0 );
			$order = new WC_Order();
			$order->set_currency( $more['currency'] );
			$order->set_billing_first_name( 'Smokename' );
			$order->set_billing_email( 'smokemail@example.org' );
			foreach ( $rows as $id => $row ) {
				$order->add_product( wc_get_product( $id ), $row[0], array( 'subtotal' => $row[1], 'total' => $row[1] ) );
			}
			if ( $more['delivery'] ) {
				$item = new WC_Order_Item_Shipping();
				$item->set_total( $more['delivery'] );
				$order->add_item( $item );
			}
			$time = ( new DateTimeImmutable( $when, wp_timezone() ) )->getTimestamp();
			$order->set_date_created( $time );
			$order->calculate_totals( false );
			$order->set_status( $more['status'] );
			$order->set_date_paid( 'pending' === $more['status'] ? null : $time );
			$made[] = $order->save();

			return $order;
		};
		$back = static function ( $order, $amount, $when, $items = array() ) use ( &$made ) {
			$refund = wc_create_refund( array( 'order_id' => $order->get_id(), 'amount' => $amount, 'line_items' => $items, 'date_created' => ( new DateTimeImmutable( $when, wp_timezone() ) )->getTimestamp() ) );
			array_unshift( $made, $refund->get_id() );
		};
		$ask  = array( 'from' => '2001-03-01', 'until' => '2001-03-31' );

		$sell( '2001-03-01 00:00:00', array( $cup => array( 2, 20 ) ), array( 'delivery' => 5 ) );
		$sell( '2001-03-31 23:59:59', array( $large => array( 1, 40 ) ) );
		$this->check( array( 'orders', 'sums' ) === array_values( array_diff( array_keys( $tool( 'shop_numbers', $ask )['period'] ), array( 'from', 'until' ) ) ), 'The sum of so few orders shows a single one.' );
		$part = $sell( '2001-03-10 12:00:00', array( $cup => array( 3, 30 ) ) );
		$full = $sell( '2001-03-11 12:00:00', array( $large => array( 1, 40 ) ), array( 'delivery' => 10 ) );
		$sell( '2001-04-01 00:00:00', array( $cup => array( 1, 1000 ) ) );
		$sell( '2001-03-12 12:00:00', array( $cup => array( 1, 1000 ) ), array( 'status' => 'cancelled' ) );
		$sell( '2001-03-12 12:00:00', array( $cup => array( 1, 1000 ) ), array( 'status' => 'pending' ) );
		foreach ( array( '01', '02', '27' ) as $d ) {
			$sell( "2001-02-$d 12:00:00", array( $cup => array( 1, 10 ) ) );
		}
		$items = $part->get_items();
		$back( $part, 10, '2001-03-15 12:00:00', array( key( $items ) => array( 'qty' => 1, 'refund_total' => 10 ) ) );
		$back( $full, 50, '2001-03-16 12:00:00' );

		// 25 + 40 + 30 + 50 paid, 10 + 50 given back. One of the largest shirts stays sold.
		$right = static function ( $said ) use ( $cup, $shirt ) {
			$best = array_column( $said['period']['best_products'], null, 'product' );

			return 4 === $said['period']['orders'] && '85.00' === $said['period']['revenue'] && '80.00' === $said['period']['net'] && '60.00' === $said['period']['refunds'] && '36.25' === $said['period']['average_order']
				&& 4 === (int) $best[ $cup ]['sold'] && '40.00' === $best[ $cup ]['net'] && 1 === (int) $best[ $shirt ]['sold'] && '40.00' === $best[ $shirt ]['net'];
		};
		$off   = static function () {
			return 'no';
		};
		add_filter( 'pre_option_woocommerce_analytics_enabled', $off );
		$one = $tool( 'shop_numbers', $ask );
		$this->check( $right( $one ) && 'EUR' === $one['currency'] && '2001-01-29' === $one['before']['from'] && 3 === $one['before']['orders'] && '30.00' === $one['before']['revenue'] && '+183 %' === $one['revenue_change'], 'The orders are counted wrongly one by one: ' . wp_json_encode( $one ) );
		remove_filter( 'pre_option_woocommerce_analytics_enabled', $off );

		// The same from the tables of WooCommerce, which are filled in the background elsewhere.
		foreach ( array_reverse( $made ) as $id ) {
			\Automattic\WooCommerce\Admin\API\Reports\Orders\Stats\DataStore::sync_order( $id );
			\Automattic\WooCommerce\Admin\API\Reports\Products\DataStore::sync_order_products( $id );
		}
		$asked = array();
		$watch = static function ( $sql ) use ( &$asked ) {
			$asked[] = $sql;
			return $sql;
		};
		add_filter( 'query', $watch );
		$two = $tool( 'shop_numbers', $ask );
		remove_filter( 'query', $watch );
		$this->check( $right( $two ) && ! isset( $two['notes'] ) && preg_grep( '/wc_order_product_lookup p JOIN/', $asked ), 'The tables of WooCommerce say something else: ' . wp_json_encode( $two ) );

		// Behind by an order, they are not used.
		$sell( '2001-03-20 12:00:00', array( $cup => array( 1, 15 ) ) );
		$sell( '2001-03-20 12:00:00', array( $cup => array( 1, 15 ) ), array( 'currency' => 'USD' ) );
		$three = $tool( 'shop_numbers', $ask );
		$this->check( '100.00' === $three['period']['revenue'] && 5 === $three['period']['orders'] && 1 === count( $three['notes'] ), 'An order is missing, or dollars are added to euros: ' . wp_json_encode( $three ) );

		// The tables know all orders now, and add dollars to euros.
		foreach ( array_slice( $made, -2 ) as $id ) {
			\Automattic\WooCommerce\Admin\API\Reports\Orders\Stats\DataStore::sync_order( $id );
		}
		$four = $tool( 'shop_numbers', $ask );
		$this->check( $four['period'] === $three['period'] && 1 === count( $four['notes'] ), 'Dollars are added to euros in the tables: ' . wp_json_encode( $four ) );

		$text = wp_json_encode( array( $one, $two, $three ) );
		$this->check( false === strpos( $text, 'Smokename' ) && false === strpos( $text, '@' ) && ! preg_match( '/\b(' . implode( '|', $made ) . ')\b/', $text ), 'The numbers name a customer or an order.' );

		foreach ( array_keys( \Mantrio\Agent\Sales::PERIODS ) as $name ) {
			$said = $tool( 'shop_numbers', array( 'period' => $name ) );
			$this->check( is_array( $said ) && $said['before']['until'] < $said['period']['from'] && $said['period']['until'] <= wp_date( 'Y-m-d' ), "The time $name is wrong: " . wp_json_encode( $said ) );
		}
		$this->check( is_string( $tool( 'shop_numbers', array( 'from' => '2001-03-01', 'until' => '2001-02-01' ) ) ) && is_string( $tool( 'shop_numbers', array( 'from' => 'yesterday' ) ) ), 'A time that is none is taken.' );

		$few = wc_get_product( $cup );
		$few->set_manage_stock( true );
		$few->set_stock_quantity( 1 );
		$few->save();
		$this->check( in_array( $cup, array_column( $tool( 'shop_numbers', $ask )['stock']['fewest_first'], 'product' ), true ), 'What runs out is not named.' );

		foreach ( $made as $id ) {
			$order = wc_get_order( $id );
			$order ? $order->delete( true ) : null;
		}
	}

	/**
	 * What an app sees of a page: the order to the browser of the owner, its answer, and the window in the chat.
	 */
	private function sight() {
		$tool = static function ( $name, $args = array() ) {
			$done = \Mantrio\Agent\Tools::run( $name, $args );

			return is_wp_error( $done ) ? 'error: ' . $done->get_error_message() : $done;
		};
		$seen = \Mantrio\Agent\Look::SEEN;
		$was  = get_option( 'mantrio_agent' );
		update_option( 'mantrio_agent', array( 'on' => true ) );
		$id   = $tool( 'create_website', array( 'name' => 'Sight', 'pages' => array( 'Home' ) ) )['website'];
		$part = $tool( 'add_section', array( 'website' => $id, 'page' => 'home', 'kind' => 'hero-split', 'content' => array( 'title' => 'Seen' ) ) )['section'];
		$page = Sites::get( $id )['pages'][0]['id'];
		$ask  = array( 'website' => $id, 'page' => 'home' );

		// Without a screen the app hears it at once, and does not wait.
		delete_option( $seen );
		$from = microtime( true );
		$none = $tool( 'look_at_page', $ask );
		$this->check( is_array( $none ) && 'nobody_there' === $none['status'] && microtime( true ) - $from < 3, 'An app waits although no screen is open.' );

		// A browser answers while the app waits.
		$jpeg = '';
		if ( function_exists( 'imagejpeg' ) ) {
			ob_start();
			imagejpeg( imagecreatetruecolor( 8, 8 ) );
			$jpeg = base64_encode( ob_get_clean() ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- A picture for the test.
		}
		$order  = null;
		$turn   = 0;
		$answer = function ( $sql ) use ( &$answer, &$order, &$turn, $jpeg, $part ) {
			// The app looks for the answer in the table. As soon as the order stands there, somebody else answers.
			if ( ! preg_match( "/^SELECT option_value .* option_name = '" . \Mantrio\Agent\Look::OPTION . "[a-f0-9]{20}'/", $sql ) || ++$turn < 3 ) {
				return $sql;
			}
			remove_filter( 'query', $answer );
			// A screen of Mantrio that is open somewhere may have taken it already.
			preg_match( "/option_name = '([a-z0-9_]+)'/", $sql, $name );
			$mine = maybe_unserialize( $GLOBALS['wpdb']->get_var( $GLOBALS['wpdb']->prepare( "SELECT option_value FROM {$GLOBALS['wpdb']->options} WHERE option_name = %s", $name[1] ) ) ); // phpcs:ignore WordPress.DB
			wp_cache_delete( $name[1], 'options' );
			update_option( $name[1], array( 'taken' => 0, 'result' => null ) + (array) $mine, false );
			$order = $this->rest( 'GET', '/agent/look' )->get_data()['job'];
			$bad   = array( 'kind' => 'contrast', 'section' => $part, 'text' => 'Seen <b>x</b>', 'more' => '2.1' );
			$this->rest(
				'POST',
				'/agent/look/' . ( $order ? $order['id'] : str_repeat( 'a', 20 ) ),
				array(
					'parts'   => 2,
					'screens' => array(
						'phone'    => array( 'width' => 390, 'height' => 900, 'columns' => 1, 'picture' => $jpeg, 'found' => array( $bad, array( 'kind' => 'evil', 'text' => 'x' ), 'x', array( 'kind' => 'wide', 'section' => 'nowhere', 'more' => 'abc' ) ) ),
						'computer' => array( 'width' => 1280, 'height' => 700, 'picture' => base64_encode( '<script>1</script>' ), 'found' => 'x' ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- A picture for the test.
						'fridge'   => array( 'width' => 1 ),
					),
				)
			);

			return $sql;
		};
		// Orders of others would come first.
		foreach ( $GLOBALS['wpdb']->get_col( "SELECT option_name FROM {$GLOBALS['wpdb']->options} WHERE option_name REGEXP '^mantrio_look_[a-z0-9]{20}$'" ) as $name ) { // phpcs:ignore WordPress.DB
			delete_option( $name );
		}
		update_option( $seen, time() );
		add_filter( 'query', $answer );
		$look = $tool( 'look_at_page', $ask );
		remove_filter( 'query', $answer );

		$this->check( $order && $id === $order['site'] && (string) $page === (string) $order['page'] && ! empty( $order['nonce'] ), 'A screen does not get the order.' );
		$this->check( is_array( $look ) && 'seen' === $look['status'] && 2 === count( $look['phone']['problems'] ) && $part === $look['phone']['problems'][0]['section'] && 'Seen x' === $look['phone']['problems'][0]['text'], 'What a browser has measured does not reach the app.' );
		$this->check( is_array( $look ) && empty( $look['phone']['problems'][1]['section'] ) && empty( $look['fridge'] ) && ! empty( $look['more'] ), 'An app hears of sections or screens that do not exist.' );
		$this->check( '' === $jpeg || ( isset( $look['_pictures'] ) && array( 'image/jpeg' ) === array_column( $look['_pictures'], 0 ) ), 'What is no picture goes to the app, or a picture does not.' );
		$this->check( null === $this->rest( 'GET', '/agent/look' )->get_data()['job'], 'An order is drawn twice.' );
		$from = microtime( true );
		$this->check( 'seen' === $tool( 'look_at_page', $ask )['status'] && microtime( true ) - $from < 2, 'The same page is drawn again although nothing has changed.' );

		// A second app does not hold the server, too.
		update_option( \Mantrio\Agent\Look::OPTION . str_repeat( 'b', 20 ), array( 'id' => str_repeat( 'b', 20 ), 'site' => $id, 'page' => $page, 'section' => '', 'part' => 1, 'time' => time(), 'taken' => time(), 'result' => null ), false );
		$from = microtime( true );
		$this->check( 'pending' === $tool( 'look_at_page', $ask + array( 'section' => $part ) )['status'] && microtime( true ) - $from < 3, 'A second order holds the server.' );
		$this->check( 404 === $this->rest( 'POST', '/agent/look/' . str_repeat( 'c', 20 ), array( 'screens' => array() ) )->get_status(), 'An answer nobody asked for is taken.' );
		update_option( \Mantrio\Agent\Look::OPTION . str_repeat( 'b', 20 ), array( 'id' => str_repeat( 'b', 20 ), 'time' => time() - 700, 'result' => null ), false );
		\Mantrio\Agent\Look::clean();
		$this->check( false === get_option( \Mantrio\Agent\Look::OPTION . str_repeat( 'b', 20 ) ), 'Old pictures stay.' );

		// The window in the chat.
		\Mantrio\Agent\App::hooks();
		$app  = \Mantrio\Agent\App::read( \Mantrio\Agent\App::URI );
		$show = $tool( 'show_page', $ask );
		$this->check( is_array( $app ) && false !== strpos( $app['text'], 'ui/initialize' ) && ! preg_match( '~(src|href)=["\']https?:~', $app['text'] ) && is_wp_error( \Mantrio\Agent\App::read( 'ui://mantrio/other' ) ), 'The window for chats is wrong.' );
		$this->check( is_array( $show ) && $id === $show['_data']['website'] && '' !== $show['link'], 'An app cannot show a page.' );

		$body  = '<html><head><script>evil()</script><link rel="preload" href="/x"><link rel="stylesheet" href="/y.css"></head><body onload="evil()"><p onclick=\'evil()\'>' . str_repeat( 'ü<b>long</b>', 20000 ) . '</p><iframe src="/z"></iframe></body></html>'; // phpcs:ignore WordPress.WP.EnqueuedResources -- A page for the test.
		$key   = '';
		$serve = static function ( $no, $args, $url ) use ( &$key, $body, $id ) {
			parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
			$key  = isset( $query['mantrio_share'] ) ? $query['mantrio_share'] : '';
			$site = apply_filters( 'mantrio_share_site', null, $key );

			return array( 'response' => array( 'code' => $site && $id === $site['id'] ? 200 : 404 ), 'headers' => array(), 'cookies' => array(), 'body' => $body );
		};
		add_filter( 'pre_http_request', $serve, 1001, 3 );
		$html = '';
		$all  = 1;
		for ( $n = 1; $n <= $all && $n < 9; $n++ ) {
			$piece = $tool( 'page_html', $ask + array( 'part' => $n ) );
			$all   = is_array( $piece ) ? $piece['_data']['parts'] : 0;
			$html .= is_array( $piece ) ? $piece['_data']['html'] : '';
		}
		remove_filter( 'pre_http_request', $serve, 1001 );
		$this->check( $all > 1 && 20000 === substr_count( $html, 'ü<b>long</b>' ) && '</html>' === substr( $html, -7 ), 'A long page does not arrive whole in the window.' );
		$this->check( false === strpos( $html, 'evil' ) && false === strpos( $html, '<iframe' ) && false === strpos( $html, 'preload' ) && false !== strpos( $html, 'y.css' ), 'The window gets more than the look of a page.' );
		$this->check( 0 === strpos( $key, 'peek.' ) && null === apply_filters( 'mantrio_share_site', null, $key ) && null === apply_filters( 'mantrio_share_site', null, 'peek.' . str_repeat( 'a', 32 ) ), 'The secret for the window lives longer than needed.' );

		Sites::delete( $id );
		update_option( 'mantrio_agent', $was );

		return 'order, answer, waiting, and the window in the chat';
	}

	/**
	 * The language of a website and of a page, from the studio to the visitor and back, and facts that keep their order.
	 */
	private function language() {
		$site  = get_locale();
		$right = is_rtl();
		$fix   = array( \Mantrio\Core\Bidi::class, 'fix' );
		$own   = Language::of_wordpress();

		foreach ( array( 'de' => 'de', 'de_DE' => 'de-DE', 'PT-br' => 'pt-BR', 'zh-hans-cn' => 'zh-Hans-CN', 'de_DE_formal' => 'de-DE', 'german' => '', '"><b>' => '', 'a' => '' ) as $in => $out ) {
			$this->check( $out === Language::clean( $in ), "The language $in is stored as " . Language::clean( $in ) );
		}
		$this->check( '' === Language::clean( array( 'de' ) ) && Language::is_rtl( 'ar-EG' ) && Language::is_rtl( 'ku-Arab' ) && ! Language::is_rtl( 'az-Latn' ) && ! Language::is_rtl( 'en' ), 'The direction of a language is wrong.' );

		// Facts.
		$hold = static function ( $text ) {
			return '<bdi dir="ltr">' . $text . '</bdi>';
		};
		foreach (
			array(
				'<p>من 8:30–17:30 يوميا</p>'                     => '<p>من ' . $hold( '8:30–17:30' ) . ' يوميا</p>',
				'<p>هاتف 03 5550 9999.</p>'                      => '<p>هاتف ' . $hold( '03 5550 9999' ) . '.</p>',
				'<p>السعر $49</p>'                               => '<p>السعر ' . $hold( '$49' ) . '</p>',
				'<p>12 Quay Street<br>Port Town</p>'             => '<p>' . $hold( '12 Quay Street<br>Port Town' ) . '</p>',
				'<p>Does it <em>hurt</em>?</p>'                  => '<p>' . $hold( 'Does it <em>hurt</em>?' ) . '</p>',
				'<a href="tel:03" title="03 5550 9999">a@b.co</a>' => '<a href="tel:03" title="03 5550 9999">' . $hold( 'a@b.co' ) . '</a>',
				'<h2>كيف نساعدك؟</h2><p>Hello</p><p>2012 2016</p>' => '<h2>كيف نساعدك؟</h2><p>Hello</p><p>2012 2016</p>',
				'<script>"8:30–17:30"</script><!-- 8:30–17:30 -->' => '<script>"8:30–17:30"</script><!-- 8:30–17:30 -->',
			) as $in => $out
		) {
			$new = $fix( $in, true );
			$this->check( $out === $new, "On a page from right to left $in becomes $new" );
			$this->check( $new === $fix( $new, true ), "$in changes again and again." );
		}
		foreach ( array( '<p>Open 8:30–17:30, call 03 5550 9999.</p>', '<p>Does it hurt?</p>', "\xff 8:30–17:30" ) as $in ) {
			$this->check( $in === $fix( $in, false ), "A page from left to right changes: $in" );
		}
		foreach ( Library::all() as $slug => $section ) {
			$html = Library::render( $slug, Library::example( $section ) );
			$this->check( strip_tags( $html ) === strip_tags( $fix( $html, true ) ), "Section $slug loses words on a page from right to left." ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		$css = \Mantrio\Design\Styles::css( \Mantrio\Design\Styles::defaults() );
		$this->check( false !== strpos( $css, '[dir=rtl] .mantrio-section :is(.is-layout-constrained.is-content-justification-left' ), 'Headings stand in the middle of a page from right to left.' );

		// The other direction, whatever this site has.
		$tag  = $right ? 'en' : 'ar';
		$say  = static function () {
			ob_start();
			language_attributes();

			return ob_get_clean();
		};
		$was  = $say();
		$path = ABSPATH . 'wp-includes/blocks/quote/style' . ( $right ? '-rtl' : '' ) . '.min.css';
		wp_register_style( 'mantrio-smoke', includes_url( 'blocks/quote/style.min.css' ) ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters
		wp_style_add_data( 'mantrio-smoke', 'path', $path );
		$style = wp_styles()->registered['mantrio-smoke'];

		$seen = Language::within(
			$tag,
			static function () use ( $say, $style ) {
				return array( is_rtl(), wp_styles()->text_direction, $say(), $style->extra['path'], Language::without( 'get_locale' ), Language::without( 'is_rtl' ), get_locale(), is_rtl() );
			}
		);
		$this->check( $seen[0] === ! $right && ( $right ? 'ltr' : 'rtl' ) === $seen[1] && false !== strpos( $seen[2], ( $right ? 'dir="ltr"' : 'dir="rtl"' ) ) && false !== strpos( $seen[2], 'lang="' . $tag . '"' ) && 1 === substr_count( $seen[2], 'dir=' ), 'Another language does not reach the page: ' . wp_json_encode( $seen ) );
		$this->check( $path !== $seen[3] && $path === $style->extra['path'], 'The styles of blocks do not turn with the page.' );
		$this->check( $site === $seen[4] && $right === $seen[5] && $seen[7] === $seen[0], 'Words for the owner are not in the language of the site.' );
		$this->check( $site === get_locale() && $right === is_rtl() && $was === $say(), 'The language of a page stays after it.' );
		$this->check( ! $right || 'en_US' === $seen[6], 'An English page speaks ' . $seen[6] );

		// One that is not installed: right direction, and English words.
		$this->check( array( false, 'en_US' ) === Language::within( 'cy', static function () { return array( is_rtl(), get_locale() ); } ) || '' !== Language::locale( 'cy' ), 'A language that is not installed does harm.' ); // phpcs:ignore
		$this->check( array( $site, $right ) === Language::within( '', static function () { return array( get_locale(), is_rtl() ); } ), 'No choice of a language changes something.' ); // phpcs:ignore
		wp_deregister_style( 'mantrio-smoke' );

		// The document.
		$text = 'We look after your teeth with care, explain every step and never sell you anything you do not need at all.';
		$doc  = array(
			'title'    => 'Smoke',
			'language' => $tag,
			'pages'    => array(
				array( 'id' => 'home', 'title' => 'Smoke home', 'home' => true, 'sections' => array( array( 'section' => 'hero-plain', 'data' => array( 'title' => 'Teeth and more', 'text' => $text ) ) ) ),
				array( 'id' => 'other', 'title' => 'Smoke other', 'language' => 'ur', 'sections' => array( array( 'section' => 'hero-plain', 'data' => array( 'title' => 'Teeth', 'text' => $text ) ) ) ),
				array( 'id' => 'third', 'title' => 'Smoke third', 'language' => 'nonsense!', 'sections' => array() ),
			),
		);
		$made = Sites::create( $doc );
		$id   = $made['id'];
		$this->check( $tag === $made['language'] && 'ur' === $made['pages'][1]['language'] && ! isset( $made['pages'][2]['language'] ), 'The document forgets a language.' );
		$this->check( ! isset( Sites::clean( array( 'language' => '' ) + $doc )['language'] ), 'A website without a choice notes a language.' );
		$this->check( false !== strpos( implode( ' ', \Mantrio\Agent\Check::website( $made )['to_do'] ), 'page other: the texts run' ), 'The check misses texts that run the other way.' );

		// Launch, launch again, undo.
		$go    = function ( $change ) use ( $id ) {
			Sites::update( $id, $change );
			$this->rest( 'POST', "/sites/$id/launch", array( 'publish' => true ) );

			return $this->finish()['record'];
		};
		$note  = static function ( $at ) use ( $id ) {
			return (string) get_post_meta( Sites::get( $id )['pages'][ $at ]['post_id'], Language::META, true );
		};
		$same  = static function ( $now ) {
			return $now;
		};
		$one   = $go( $same );
		$post  = Sites::get( $id )['pages'][0]['post_id'];
		$visit = static function ( $post_id ) use ( $say ) {
			$old = $GLOBALS['wp_query'];
			$GLOBALS['wp_query'] = new WP_Query( array( 'page_id' => $post_id, 'post_type' => 'page' ) ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			Language::visit();
			$seen = $say();
			Language::stop();
			$GLOBALS['wp_query'] = $old; // phpcs:ignore WordPress.WP.GlobalVariablesOverride

			return $seen;
		};
		$this->check( $tag === $note( 0 ) && 'ur' === $note( 1 ), 'A launched page does not know its language.' );

		// A form around an article stands in the frame of a website, and its answer speaks as that does.
		$frame = static function () use ( $tag ) {
			return array( 'everywhere' => 'smoke', 'sites' => array( 'smoke' => array( 'language' => $tag ) ) );
		};
		$news  = wp_insert_post( array( 'post_title' => 'Smoke article', 'post_status' => 'draft' ) );
		add_filter( 'pre_option_' . \Mantrio\Builder\Frame::OPTION, $frame );
		$forms = array( Language::of_form( $news ), Language::of_form( Sites::get( $id )['pages'][1]['post_id'] ), Language::of_form( Sites::get( $id )['pages'][2]['post_id'] ) );
		remove_filter( 'pre_option_' . \Mantrio\Builder\Frame::OPTION, $frame );
		$forms[] = Language::of_form( $news );
		wp_delete_post( $news, true );
		$this->check( Language::plugin() || array( $tag, 'ur', $tag, '' ) === $forms, 'A form answers in another language than its page: ' . wp_json_encode( $forms ) );
		$this->check( false !== strpos( $visit( $post ), 'lang="' . ( Language::plugin() ? '' : $tag ) ), 'A visitor gets another language: ' . $visit( $post ) );

		$two = $go(
			static function ( $now ) {
				unset( $now['language'] );
				$now['pages'][1]['language'] = 'fa';

				return $now;
			}
		);
		$this->check( '' === $note( 0 ) && 'fa' === $note( 1 ) && $was === $visit( $post ), 'A second launch leaves the old language on a page.' );
		$this->rest( 'POST', '/undo', array( 'record' => $two ) );
		$this->finish();
		$this->check( $tag === $note( 0 ) && 'ur' === $note( 1 ), 'The undo of a launch does not bring the language back.' );
		$this->rest( 'POST', '/undo', array( 'record' => $one ) );
		$this->finish();
		History::remove( $one );
		History::remove( $two );
		$this->check( ! get_post( $post ) || 'trash' === get_post_status( $post ), 'The undo leaves a page behind.' );

		// Tools of apps.
		$tool = static function ( $name, $args ) use ( $id ) {
			return \Mantrio\Agent\Tools::run( $name, array( 'website' => $id ) + $args );
		};
		$tool( 'update_facts', array( 'language' => 'de' ) );
		$this->check( 'de' === $tool( 'read_website', array() )['language'] && is_wp_error( $tool( 'update_facts', array( 'language' => 'klingonisch' ) ) ), 'An app cannot set the language of a website.' );
		$tool( 'update_page', array( 'page' => 'third', 'language' => 'he' ) );
		$read = $tool( 'read_page', array( 'page' => 'third' ) );
		$this->check( 'he' === $read['language'] && 'rtl' === $read['direction'], 'An app cannot set the language of a page.' );
		foreach ( array_slice( \Mantrio\Agent\Journal::all( $id ), 0, 2 ) as $row ) {
			\Mantrio\Agent\Journal::undo( $id, $row['id'] );
		}
		$now = Sites::get( $id );
		$this->check( ! isset( $now['language'] ) && ! isset( $now['pages'][2]['language'] ), 'A change of the language cannot be taken back.' );
		Sites::delete( $id );

		$rows = Language::for_screen()['rows'];
		$this->check( $own === $rows[0][0] || strtok( $own, '-' ) === $rows[0][0], 'The list of languages does not begin with that of the site.' );
		$this->check( count( $rows ) === count( array_unique( array_column( $rows, 0 ) ) ), 'A language stands in the list twice.' );

		return count( $rows ) . ' languages';
	}

	/**
	 * The small words visitors read, for a website with a language of its own.
	 */
	private function spoken() {
		$own    = 'mantrabrain-starter-sites';
		$lists  = array();
		$dir    = MANTRIO_DIR . 'languages/visitors/';
		$hours  = Hours::clean( array( 'days' => array( 'mon' => array( array( '09:00', '17:00' ) ) ), 'special' => array( array( 'from' => '2099-12-31' ) ) ) );
		$say    = static function () use ( $hours ) {
			return wp_json_encode( array( Hours::week( $hours ), Hours::special( $hours ), _n( '%s result', '%s results', 1, 'mantrabrain-starter-sites' ), number_format_i18n( 1234.5, 1 ), \Mantrio\Builder\Frame::language() ), JSON_UNESCAPED_UNICODE ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
		};
		$before = $say();

		// The lists: the same words in each, all their gaps, all forms of the plural, and nothing the plugin does not say.
		foreach ( Spoken::LISTS as $tag ) {
			foreach ( array( '', 'wordpress-' ) as $kind ) {
				$lists[ $kind . $tag ] = include $dir . $kind . $tag . '.l10n.php';
			}
		}
		$lists['pt-BR']['messages']           += $lists['pt']['messages'];
		$lists['wordpress-pt-BR']['messages'] += $lists['wordpress-pt']['messages'];
		$gaps = static function ( $text ) {
			preg_match_all( '/%(?:\d\$)?[sd]/', $text, $m );
			sort( $m[0] );

			return $m[0];
		};
		foreach ( $lists as $name => $list ) {
			$model = array_keys( $lists[ 0 === strpos( $name, 'wordpress-' ) ? 'wordpress-es' : 'es' ]['messages'] );
			$this->check( ! array_diff( $model, array_keys( $list['messages'] ) ) && count( $model ) === count( $list['messages'] ), "The list $name has other words: " . implode( ', ', array_merge( array_diff( $model, array_keys( $list['messages'] ) ), array_diff( array_keys( $list['messages'] ), $model ) ) ) );

			foreach ( $list['messages'] as $word => $text ) {
				$forms = explode( "\0", $text );
				$is_many = false !== strpos( $word, "\0" );
				$this->check( count( $forms ) === ( $is_many ? (int) substr( $list['plural-forms'], 9, 1 ) : 1 ), "The list $name has not all forms of: $word" );
				$this->check( '' !== $text && $gaps( explode( "\0", $word )[0] ) === $gaps( end( $forms ) ), "The list $name loses a gap in: $word" );
			}
		}
		$code = '';
		foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( MANTRIO_DIR, FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			if ( preg_match( '~^(?:src|templates)/.*\.php$~', substr( $file->getPathname(), strlen( MANTRIO_DIR ) ) ) ) {
				$code .= file_get_contents( $file->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			}
		}
		foreach ( array_keys( $lists['es']['messages'] ) as $word ) {
			foreach ( explode( "\0", false === strpos( $word, "\4" ) ? $word : substr( strstr( $word, "\4" ), 1 ) ) as $part ) {
				$this->check( false !== strpos( $code, "'" . $part . "'" ), "A list has a word the plugin does not say any more: $part" );
			}
		}

		// Where WordPress has none of them.
		$seen = array();
		foreach ( array( 'es', 'de', 'fr', 'it', 'nl', 'pt', 'pt-BR', 'en-GB', 'en-AU', 'en-IE', 'en-NZ' ) as $tag ) {
			$seen[ $tag ] = Language::within( $tag, $say );
		}
		foreach (
			array(
				'es'    => array( '"lunes","09:00–17:00"', 'martes – domingo","Cerrado"', '31 de diciembre de 2099', '%s resultado"', '1.234,5' ),
				'de'    => array( '"Montag","9:00–17:00"', '"Geschlossen"', '31. Dezember 2099', '%s Ergebnis"' ),
				'fr'    => array( '"lundi","9h00–17h00"', '31 décembre 2099' ),
				'it'    => array( '"Chiuso"', '31 dicembre 2099' ),
				'nl'    => array( '"Gesloten"', '31 december 2099' ),
				'pt'    => array( '"Fechado"', '31 de dezembro de 2099' ),
				'pt-BR' => array( '"Fechado"', '31 de dezembro de 2099' ),
				'en-GB' => array( '"Closed"', '31 December 2099', 'am–5:00' ),
				'en-AU' => array( '31 December 2099' ),
				'en-IE' => array( '31 December 2099' ),
				'en-NZ' => array( '31 December 2099' ),
			) as $tag => $parts
		) {
			// Where the language is installed the names are those of WordPress.
			foreach ( '' === Language::locale( $tag ) || 'en' === substr( $tag, 0, 2 ) ? $parts : array() as $part ) {
				$this->check( ! in_array( get_option( 'date_format' ), array( 'F j, Y' ), true ) || ! in_array( get_option( 'time_format' ), array( 'g:i a' ), true ) || false !== strpos( $seen[ $tag ], $part ), "Visitors who read $tag do not read $part: " . $seen[ $tag ] );
			}
		}
		$this->check( count( $seen ) === count( array_unique( array_map( static function ( $text ) { return json_decode( $text )[4]; }, $seen ) ) ), 'Two languages share one drawing of the header.' ); // phpcs:ignore

		// One within another, a mail of somebody else in between, and back.
		$both = Language::within(
			'es',
			static function () use ( $say ) {
				$list = array( $say(), Language::within( 'de', $say ), $say(), Language::without( $say ), $say() );
				if ( switch_to_locale( 'ar' ) || switch_to_locale( 'en_US' ) ) {
					restore_previous_locale();
				}

				return array_merge( $list, array( $say(), is_rtl() ) );
			}
		);
		$this->check( array( $seen['es'], $seen['de'], $seen['es'], $before, $seen['es'], $seen['es'], false ) === $both, 'One language does not leave the other alone.' );

		// A page without a language of its own, drawn for somebody with another dashboard.
		$plain = Language::within( 'es', $say, false );
		$this->check( false === strpos( $plain, 'Cerrado' ) && false === strpos( $plain, '31 de ' ), 'An old website changes its words: ' . $plain );

		// A translation that is there wins, for its own word only.
		$file = get_temp_dir() . 'mantrio-smoke.l10n.php';
		file_put_contents( $file, "<?php return array( 'messages' => array( 'Closed' => 'Smoke' ) );" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$controller = WP_Translation_Controller::get_instance();
		$locale     = Language::locale( 'es' ) ? Language::locale( 'es' ) : 'en_US';
		$controller->load_file( $file, $own, $locale );
		$text = Language::within( 'es', static function () { return __( 'Closed', 'mantrabrain-starter-sites' ) . __( 'Every day', 'mantrabrain-starter-sites' ); } ); // phpcs:ignore
		$controller->unload_file( $file, $own, $locale );
		wp_delete_file( $file );
		$this->check( 'SmokeTodos los días' === $text, 'A list takes the place of a translation: ' . $text );

		// An add-on, and a format somebody has chosen.
		$add = static function ( $files, $tag ) use ( $dir ) {
			return $files + array( 'mantrio-smoke' => array( $dir . $tag . '.l10n.php' ) );
		};
		$day = static function () {
			return 'd/m/y';
		};
		add_filter( 'mantrio_visitor_words', $add, 10, 2 );
		add_filter( 'option_date_format', $day, 1 );
		$text = Language::within( 'es', static function () { return __( 'Closed', 'mantrio-smoke' ) . get_option( 'date_format' ); } ); // phpcs:ignore
		remove_filter( 'mantrio_visitor_words', $add );
		remove_filter( 'option_date_format', $day, 1 );
		$this->check( 'Cerradod/m/y' === $text && 'Closed' === __( 'Closed', 'mantrio-smoke' ), 'An add-on cannot bring its words, or a chosen format is lost: ' . $text ); // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch

		// Every word of the plugin that sections and forms show to visitors is in the lists.
		$known  = $lists['es']['messages'];
		$mark   = static function ( $text, $word, $domain ) use ( $known, $own ) {
			return $own === $domain && ! isset( $known[ $word ] ) ? '⟦' . $word . '⟧' : $text;
		};
		$one    = static function ( $text, $word, $domain ) use ( $mark ) {
			return $mark( $text, $word, $domain );
		};
		$with   = static function ( $text, $word, $context, $domain ) use ( $mark ) {
			return $mark( $text, $context . "\4" . $word, $domain );
		};
		$many   = static function ( $text, $word, $words, $count, $domain ) use ( $mark ) {
			return $mark( $text, $word . "\0" . $words, $domain );
		};
		$facts  = Hours::told( array( 'name' => 'Smoke', 'phone' => '+1 555 0100', 'email' => 'smoke@example.com', 'address' => '1 Main Street', 'opening' => $hours ) + Sites::default_facts() );
		$all    = Library::all();
		add_filter( 'gettext', $one, 99, 3 );
		add_filter( 'gettext_with_context', $with, 99, 4 );
		add_filter( 'ngettext', $many, 99, 5 );
		$html = Language::within(
			'es',
			static function () use ( $all, $facts ) {
				$html = array();
				foreach ( $all as $slug => $section ) {
					$data = Library::example( $section );
					$more = array( $data );
					foreach ( $section['fields'] as $name => $field ) {
						foreach ( 'toggle' === $field['type'] ? array( empty( $data[ $name ] ) ) : ( 'choice' === $field['type'] ? $field['choices'] : array() ) as $value ) {
							$more[] = array( $name => $value ) + $data;
						}
					}
					foreach ( $more as $one ) {
						$html[ $slug ] = ( isset( $html[ $slug ] ) ? $html[ $slug ] : '' ) . do_blocks( Library::render( $slug, $one, array(), array( 'facts' => $facts, 'links' => array() ) ) );
					}
				}
				foreach ( array_keys( \Mantrio\Forms\Questions::kinds() ) as $kind ) {
					$q            = array( 'kind' => $kind, 'label' => 'Smoke', 'need' => true, 'options' => array( 'a', 'b' ), 'key' => 'q' );
					$html['form'] = ( isset( $html['form'] ) ? $html['form'] : '' ) . wp_json_encode( array( \Mantrio\Forms\Questions::check( $q, '' ), \Mantrio\Forms\Questions::check( $q, 'no-%' ), \Mantrio\Forms\Questions::check( $q, '2020-01-01' ) ), JSON_UNESCAPED_UNICODE ) . \Mantrio\Forms\Form::render( array( 'fields' => array( array( 'need' => false ) + $q ) ) );
				}
				$html['bar']   = implode( Bar::words() );
				$html['parts'] = \Mantrio\Blocks\Extra::map( array( 'address' => 'x' ) ) . \Mantrio\Blocks\Extra::way( array() );

				return $html;
			}
		);
		remove_filter( 'gettext', $one, 99 );
		remove_filter( 'gettext_with_context', $with, 99 );
		remove_filter( 'ngettext', $many, 99 );
		foreach ( $html as $slug => $text ) {
			preg_match_all( '/⟦.*?⟧/su', $text, $m );
			$this->check( ! $m[0], "Visitors read words of $slug that are in no list: " . implode( ' ', array_unique( $m[0] ) ) );
		}
		$this->check( false !== strpos( $html['form'], 'Rellene este campo.' ) && false !== strpos( $html['form'], '(opcional)' ), 'A form speaks English on a Spanish page.' );

		// A new website, and what it says.
		$ids  = array();
		$make = static function ( $tag ) use ( &$ids ) {
			$done  = \Mantrio\Agent\Tools::run( 'create_website', array( 'name' => 'Smoke' ) + ( '' === $tag ? array() : array( 'language' => $tag ) ) );
			$ids[] = $done['website'];

			return array( Sites::get( $done['website'] ), isset( $done['notes'] ) ? implode( ' ', $done['notes'] ) : '' );
		};
		list( $site, $note ) = $make( 'es' );
		$this->check( 'Contacto' === $site['header']['data']['button'] && 'Inicio' === $site['pages'][0]['title'] && '' === $note, 'A new Spanish website begins in English: ' . $site['header']['data']['button'] . ' ' . $note );
		\Mantrio\Agent\Tools::run( 'update_facts', array( 'website' => $site['id'], 'language' => 'de' ) );
		$this->check( 'Kontakt' === Sites::get( $site['id'] )['header']['data']['button'], 'The button in the header stays in the old language.' );
		$this->check( 'Contact' === $make( '' )[0]['header']['data']['button'], 'A website without a language has another button.' );

		$rows = array( array( 'id' => 'a', 'section' => 'hero-plain' ), array( 'id' => 'b', 'section' => 'services-cards', 'data' => array( 'title' => str_repeat( 'long ', 9 ), 'eyebrow' => '' ) ), array( 'id' => 'c', 'section' => 'contact-details', 'data' => array( 'title' => str_repeat( 'long ', 9 ), 'eyebrow' => '' ) ) );
		$menu = array( 'pages' => array( array( 'id' => 'home', 'title' => 'x', 'home' => true, 'menu' => true, 'sections' => $rows ) ), 'auto_menu' => true, 'scope' => 'site' );
		$this->check( array( 'Servicios', 'Contacto' ) === array_column( \Mantrio\Builder\Menu::suggest( Sites::clean( $menu + array( 'language' => 'es' ) ) ), 'label' ), 'The menu that makes itself does not speak the language of the website.' );

		if ( '' === Language::locale( 'cy' ) ) {
			list( $site, $note ) = $make( 'cy' );
			$this->check( false !== strpos( $note, 'Settings, General' ) && false !== strpos( implode( ' ', \Mantrio\Agent\Check::website( $site )['better'] ), 'Settings, General' ), 'Nobody says that some words will be English.' );
			$this->check( is_wp_error( Language::install( 'cy' ) ) && ! Spoken::has( 'cy' ) && Spoken::has( 'es-MX' ), 'A language is installed without the network.' );
		}

		// The launch writes the page in its language, with or without hours.
		$made  = Sites::create( array( 'title' => 'Smoke', 'language' => 'es', 'facts' => array( 'name' => 'Smoke', 'phone' => '+1 555 0100' ), 'pages' => array( array( 'id' => 'home', 'title' => 'Smoke', 'home' => true, 'sections' => array( array( 'section' => 'contact-details' ) ) ) ) ) );
		$ids[] = $made['id'];
		$this->rest( 'POST', '/sites/' . $made['id'] . '/launch', array( 'publish' => true ) );
		$record = $this->finish()['record'];
		$this->check( false !== strpos( get_post( Sites::get( $made['id'] )['pages'][0]['post_id'] )->post_content, 'Teléfono' ), 'A launched Spanish page has English words in it.' );
		$this->rest( 'POST', '/undo', array( 'record' => $record ) );
		$this->finish();
		History::remove( $record );
		array_map( array( Sites::class, 'delete' ), $ids );

		$this->check( $before === $say(), 'The words of a page stay after it.' );

		return count( $known ) . ' words in ' . count( Spoken::LISTS ) . ' languages';
	}

	/**
	 * @param bool $own Those of the plugin, or all others.
	 * @return string[]
	 */
	private function options( $own ) {
		global $wpdb;

		$list = array();
		$skip = '/^(_transient|_site_transient|cron$|rewrite_rules$|recently_edited$|fresh_site$|ambikly_page_urls$|woocommerce_email_|woocommerce_admin_|action_scheduler|wp_calendar_block_has_published_posts$|.*_children$)/';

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
	 * Apps that work in the studio.
	 */

	private function agent() {
		$me = get_current_user_id();

		// Off: there is no door.
		update_option( 'mantrio_agent', array( 'on' => false ) );
		$this->check( \Mantrio\Agent\Server::may( new WP_REST_Request( 'POST', '/mantrio/v1/mcp' ) ) instanceof WP_Error, 'An app gets in although the connection is off.' );

		$made = $this->rest( 'POST', '/agent', array( 'do' => 'key', 'name' => 'Smoke' ) )->get_data();
		update_option( 'mantrio_agent', array( 'on' => true ) );
		\Mantrio\Agent\Server::hooks();
		\Mantrio\Agent\OAuth::hooks();
		$GLOBALS['wp_rest_server'] = null;

		$key  = $made['key'];
		$send = static function ( $method, $params = array(), $headers = array(), $secret = null ) use ( $key ) {
			wp_set_current_user( 0 );
			$request = new WP_REST_Request( 'POST', '/mantrio/v1/mcp' );
			$request->set_header( 'content-type', 'application/json' );
			$request->set_header( 'authorization', 'Bearer ' . ( null === $secret ? $key : $secret ) );
			foreach ( $headers as $name => $value ) {
				$request->set_header( $name, $value );
			}
			$request->set_body( wp_json_encode( array( 'jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => (object) $params ) ) );

			return rest_do_request( $request );
		};
		$tool = function ( $name, $args = array() ) use ( $send ) {
			$data = $send( 'tools/call', array( 'name' => $name, 'arguments' => (object) $args ) )->get_data();
			if ( ! isset( $data['result'] ) ) {
				$this->check( false, "The tool $name gives no result." );

				return array();
			}
			$text = json_decode( $data['result']['content'][0]['text'], true );

			return ! empty( $data['result']['isError'] ) ? 'error' : $text;
		};

		// Who gets in.
		$stored = maybe_serialize( get_option( 'mantrio_agent_keys' ) );
		$this->check( false === strpos( $stored, substr( $key, -20 ) ), 'A key is stored readable.' );
		$this->check( 401 === $send( 'ping', array(), array(), 'mantrio_k_aaaaaaaa_' . str_repeat( 'x', 43 ) )->get_status(), 'A wrong key gets in.' );
		$this->check( 401 === $send( 'ping', array(), array(), '' )->get_status(), 'No key gets in.' );
		$this->check( 403 === $send( 'ping', array(), array( 'origin' => 'https://evil.example' ) )->get_status(), 'A strange website gets in.' );
		$this->check( 200 === $send( 'ping' )->get_status(), 'A key does not get in.' );

		// Both ways of the protocol.
		$start = $send( 'initialize', array( 'protocolVersion' => '2025-06-18' ) )->get_data();
		$this->check( '2025-06-18' === $start['result']['protocolVersion'] && '' !== $start['result']['instructions'], 'The greeting is wrong.' );
		$new = array( '_meta' => array( 'io.modelcontextprotocol/protocolVersion' => '2026-07-28' ) );
		$this->check( 400 === $send( 'tools/list', $new, array( 'MCP-Protocol-Version' => '2026-07-28', 'Mcp-Method' => 'tools/list' ) )->get_status(), 'A request need not say what the app can do.' );
		$new['_meta']['io.modelcontextprotocol/clientCapabilities'] = array();
		$this->check( 200 === $send( 'tools/list', $new, array( 'MCP-Protocol-Version' => '2026-07-28', 'Mcp-Method' => 'tools/list' ) )->get_status(), 'The new protocol does not work.' );
		$this->check( 400 === $send( 'tools/list', $new, array( 'MCP-Protocol-Version' => '2026-07-28', 'Mcp-Method' => 'ping' ) )->get_status(), 'Headers that do not fit are taken.' );
		$answer = $send( 'tools/list', $new, array( 'MCP-Protocol-Version' => '2099-01-01', 'Mcp-Method' => 'tools/list' ) )->get_data();
		$this->check( -32020 === $answer['error']['code'], 'Two versions in one request are not called a mismatch.' );

		$tools = $send( 'tools/list' )->get_data()['result']['tools'];
		$this->check( false === strpos( wp_json_encode( $tools ), '"properties":[]' ), 'A tool has a list where apps want an object.' );
		foreach ( $tools as $one ) {
			$this->check( ! preg_match( '/launch|publish|delete/', $one['name'] ), "There is a tool {$one['name']}." );
		}

		// Work, and take it back.
		$id = $tool( 'create_website', array( 'name' => 'Smoke app', 'pages' => array( 'Home', 'Contact' ) ) )['website'];
		$this->check( '' !== (string) $id && 'draft' === Sites::get( $id )['status'], 'An app cannot make a website.' );
		$a = $tool( 'add_section', array( 'website' => $id, 'page' => 'home', 'kind' => 'hero-split', 'content' => array( 'title' => 'One <script>x</script>', 'button' => 'Go', 'button_url' => 'javascript:alert(1)' ) ) );
		$b = $tool( 'add_section', array( 'website' => $id, 'page' => 'home', 'kind' => 'faq-list', 'content' => array( 'title' => 'Two', 'items' => array( array( 'title' => 'Price?', 'text' => 'It is [Price].' ) ) ) ) );
		$c = $tool( 'add_section', array( 'website' => $id, 'page' => 'home', 'kind' => 'cta-banner', 'content' => array( 'title' => 'Three' ), 'after' => 'start' ) );
		$json = wp_json_encode( Sites::get( $id )['pages'] );
		$this->check( false === stripos( $json, '<script' ) && false === stripos( $json, 'javascript:' ), 'An app can write code.' );

		$titles = static function () use ( $id ) {
			return implode(
				' ',
				array_map(
					static function ( $s ) {
						return $s['data']['title'];
					},
					Sites::get( $id )['pages'][0]['sections']
				)
			);
		};
		$was = $titles();
		$this->check( 0 === strpos( $was, 'Three One' ), 'Sections stand in the wrong order: ' . $was );
		$todo = $tool( 'check_website', array( 'website' => $id ) );
		$this->check( false !== strpos( wp_json_encode( $todo['to_do'] ), 'square brackets' ), 'A gap is not found.' );

		$x = $tool( 'update_section', array( 'website' => $id, 'section' => $b['section'], 'content' => array( 'title' => 'Changed' ) ) );
		$y = $tool( 'update_section', array( 'website' => $id, 'section' => $b['section'], 'content' => array( 'title' => 'Again' ) ) );
		$this->check( 'error' === $tool( 'undo_change', array( 'website' => $id, 'change' => $x['change'] ) ), 'An older change is taken back over a newer one.' );
		$tool( 'undo_change', array( 'website' => $id, 'change' => $y['change'] ) );
		$tool( 'undo_change', array( 'website' => $id, 'change' => $x['change'] ) );
		$gone = $tool( 'remove_section', array( 'website' => $id, 'section' => $a['section'] ) );
		$tool( 'undo_change', array( 'website' => $id, 'change' => $gone['change'] ) );
		$this->check( $was === $titles(), 'Taking back does not bring the state of before: ' . $titles() );
		$tool( 'undo_change', array( 'website' => $id, 'change' => $c['change'] ) );
		$this->check( false === strpos( $titles(), 'Three' ), 'A new section stays after taking it back.' );
		$page = $tool( 'remove_page', array( 'website' => $id, 'page' => 'contact' ) );
		$tool( 'undo_change', array( 'website' => $id, 'change' => $page['change'] ) );
		$this->check( 2 === count( Sites::get( $id )['pages'] ), 'A page does not come back.' );
		$this->check( 'error' === $tool( 'read_website', array( 'website' => 'nothere1' ) ) && 'error' === $tool( 'add_section', array( 'website' => $id ) ), 'Wrong arguments are taken.' );

		// Signing in: a code counts once and only with its proof.
		$token = static function ( $data ) {
			$request = new WP_REST_Request( 'POST', '/mantrio/v1/oauth/token' );
			$request->set_body_params( $data );

			return rest_do_request( $request );
		};
		$proof = rtrim( strtr( base64_encode( hash( 'sha256', 'right', true ) ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- PKCE.
		$ask   = array( 'grant_type' => 'authorization_code', 'client_id' => 'smoke', 'redirect_uri' => 'http://localhost/cb', 'code' => 'smokecode' );
		$code  = 'mantrio_code_' . hash( 'sha256', 'smokecode' );
		$grant = array( 'client' => 'smoke', 'name' => 'Smoke', 'uri' => 'http://localhost/cb', 'proof' => $proof, 'user' => $me );
		set_transient( $code, $grant, 60 );
		$this->check( 400 === $token( $ask + array( 'code_verifier' => 'wrong' ) )->get_status() && 400 === $token( $ask + array( 'code_verifier' => 'right' ) )->get_status(), 'A code works with a wrong proof, or after it.' );
		set_transient( $code, $grant, 60 );
		$pair = $token( $ask + array( 'code_verifier' => 'right' ) )->get_data();
		$this->check( isset( $pair['access_token'] ) && 200 === $send( 'ping', array(), array(), $pair['access_token'] )->get_status(), 'Signing in does not work.' );
		if ( isset( $pair['refresh_token'] ) ) {
			$this->check( 401 === $send( 'ping', array(), array(), $pair['refresh_token'] )->get_status(), 'The token for renewing opens the door.' );
			$next = $token( array( 'grant_type' => 'refresh_token', 'client_id' => 'smoke', 'refresh_token' => $pair['refresh_token'] ) )->get_data();
			$this->check( isset( $next['access_token'] ) && 200 === $send( 'ping', array(), array(), $next['access_token'] )->get_status(), 'Renewing does not work.' );
			$this->check( 400 === $token( array( 'grant_type' => 'refresh_token', 'client_id' => 'other', 'refresh_token' => $next['refresh_token'] ) )->get_status(), 'Another app can renew.' );
		}

		// Made up secrets do not reach the lock, at which others would have to wait.
		$locks = 0;
		$count = static function ( $query ) use ( &$locks ) {
			$locks += false !== strpos( $query, 'GET_LOCK' ) ? 1 : 0;

			return $query;
		};
		add_filter( 'query', $count );
		$app = current( wp_list_filter( get_option( 'mantrio_agent_keys' ), array( 'kind' => 'app' ) ) );
		$token( array( 'grant_type' => 'refresh_token', 'client_id' => 'smoke', 'refresh_token' => 'mantrio_r_' . $app['id'] . '_' . str_repeat( 'x', 43 ) ) );
		remove_filter( 'query', $count );
		$this->check( 0 === $locks, 'A made up secret takes the lock.' );

		// Names and addresses that look like others, and a site whose REST API is closed.
		$this->check( ! \Mantrio\Agent\OAuth::is_address( "https://\u{0441}laude.ai/cb" ) && ! \Mantrio\Agent\OAuth::is_address( 'https://%D1%81laude.ai/cb' ) && \Mantrio\Agent\OAuth::is_address( 'https://claude.ai/cb' ) && \Mantrio\Agent\OAuth::is_address( 'http://[::1]:4000/cb' ), 'A look-alike address is taken, or a right one is not.' );
		$request = new WP_REST_Request( 'POST', '/mantrio/v1/oauth/register' );
		$request->set_header( 'content-type', 'application/json' );
		$request->set_body( wp_json_encode( array( 'client_name' => "Cla\u{202E}ude\u{200B}", 'redirect_uris' => array( 'https://claude.ai/cb' ) ) ) );
		$this->check( 'Claude' === rest_do_request( $request )->get_data()['client_name'], 'The name of an app keeps signs nobody sees.' );
		$vars = $GLOBALS['wp']->query_vars;
		foreach ( array( '/mantrio/v1/oauth/token' => true, '/mantrio/v1/oauth/.well-known/openid-configuration' => true, '/mantrio/v1/agent' => false, '/wp/v2/users' => false, '/mantrio/v1/oauth/token/x' => false ) as $route => $is_open ) {
			$GLOBALS['wp']->query_vars['rest_route'] = $route;
			$this->check( ( true === \Mantrio\Agent\Server::open( new WP_Error( 'closed' ) ) ) === $is_open, "Where the REST API is closed, $route is " . ( $is_open ? 'closed.' : 'open.' ) );
		}
		$GLOBALS['wp']->query_vars = $vars;

		// The confirmation of the owner counts for the words they have seen.
		wp_set_current_user( $me );
		$voice = $tool( 'add_section', array( 'website' => $id, 'page' => 'contact', 'kind' => 'testimonials-cards', 'content' => array( 'title' => 'Voices', 'items' => array( array( 'text' => 'Good.', 'name' => 'Ann' ) ) ) ) );
		$find  = static function ( $section ) use ( $id ) {
			foreach ( Sites::get( $id )['pages'] as $page ) {
				foreach ( $page['sections'] as $item ) {
					if ( $item['id'] === $section ) {
						return $item;
					}
				}
			}

			return null;
		};
		if ( is_array( $voice ) ) {
			$this->check( ! empty( $find( $voice['section'] )['sample'] ), 'New reviews need no confirmation.' );
			$site = Sites::get( $id );
			foreach ( $site['pages'] as $p => $page ) {
				foreach ( array_keys( $page['sections'] ) as $s ) {
					$site['pages'][ $p ]['sections'][ $s ]['sample'] = false;
				}
			}
			Sites::save( $id, $site, $site['rev'] );
			$tool( 'update_section', array( 'website' => $id, 'section' => $voice['section'], 'background' => 'soft' ) );
			$this->check( empty( $find( $voice['section'] )['sample'] ), 'Another background takes the confirmation away.' );
			$tool( 'update_section', array( 'website' => $id, 'section' => $voice['section'], 'content' => array( 'items' => array( array( 'text' => 'The best of all.', 'name' => 'Ann' ) ) ) ) );
			$this->check( ! empty( $find( $voice['section'] )['sample'] ), 'New reviews take over the confirmation of the old ones.' );
		} else {
			$this->check( false, 'The section for reviews cannot be added.' );
		}

		// No command of WordPress through plain text.
		add_shortcode( 'mantrio_smoke', static function () { return 'RUNS'; } ); // phpcs:ignore
		$code = $tool( 'add_section', array( 'website' => $id, 'page' => 'contact', 'kind' => 'cta-banner', 'content' => array( 'title' => 'A [mantrio_<b></b>smoke] b', 'text' => '[[mantrio_smoke]] [Price]' ) ) );
		$data = $find( $code['section'] )['data'];
		$this->check( false === strpos( do_shortcode( $data['title'] . $data['text'] ), 'RUNS' ) && false !== strpos( $data['text'], '[Price]' ), 'A shortcode in a text runs, or a gap is lost.' );
		$post = $tool( 'write_article', array( 'title' => 'Smoke', 'text' => "A [mantrio_smoke] and [words](https://example.org/).\n\n- [mantrio_smoke]", 'photo' => 999999999 ) );
		$this->check( is_array( $post ) && ! empty( $post['notes'] ), 'An article does not take the number of a photo.' );
		if ( is_array( $post ) ) {
			wp_parse_str( (string) wp_parse_url( $post['edit'], PHP_URL_QUERY ), $query );
			$text = (string) get_post_field( 'post_content', (int) $query['post'] );
			$this->check( false === strpos( do_shortcode( do_blocks( $text ) ), 'RUNS' ) && false !== strpos( $text, '<a href="https://example.org/">words</a>' ), 'A shortcode in an article runs, or a link is lost.' );
			wp_delete_post( (int) $query['post'], true );
		}
		remove_shortcode( 'mantrio_smoke' );

		// The menu keeps what an app cannot see.
		$site         = Sites::get( $id );
		$site['menu'] = array( array( 'kind' => 'page', 'page' => 'home', 'level' => 0, 'label' => 'Start', 'wide' => true, 'photo' => 'studio', 'promo' => 'New here?' ), array( 'kind' => 'fill', 'from' => 'topics', 'level' => 1 ), array( 'kind' => 'page', 'page' => 'contact', 'level' => 1, 'note' => 'Write to us' ) );
		Sites::save( $id, $site, $site['rev'] );
		$set  = $tool( 'set_menu', array( 'website' => $id, 'entries' => array( array( 'page' => 'home' ), array( 'page' => 'contact', 'level' => 1 ) ) ) );
		$menu = Sites::get( $id )['menu'];
		$this->check( 'Start' === $menu[0]['label'] && $menu[0]['wide'] && 'New here?' === $menu[0]['promo'] && 'Write to us' === $menu[1]['note'], 'Arranging the menu loses the work of the owner.' );
		$this->check( isset( $set['notes'] ) && false !== strpos( implode( $set['notes'] ), 'topics' ), 'An app does not hear that a list left the menu.' );
		$tool( 'set_menu', array( 'website' => $id, 'entries' => array( array( 'page' => 'home' ), array( 'from' => 'topics', 'level' => 1 ), array( 'page' => 'contact' ) ) ) );
		$this->check( 'fill' === Sites::get( $id )['menu'][1]['kind'], 'An app cannot keep a list that fills itself.' );

		// A home page that comes back is all of the change.
		$gone = $tool( 'remove_page', array( 'website' => $id, 'page' => 'home' ) );
		$back = $tool( 'undo_change', array( 'website' => $id, 'change' => $gone['change'] ) );
		$this->check( is_array( $back ) && ! isset( $back['notes'] ) && 'home' === current( wp_list_filter( Sites::get( $id )['pages'], array( 'home' => true ) ) )['id'], 'A home page comes back only in part.' );

		// Before and after.
		$tool( 'update_facts', array( 'website' => $id, 'facts' => array( 'phone' => '+1 555 0100' ) ) );
		$row = \Mantrio\Agent\Journal::all( $id )[0];
		$this->check( array( '', '+1 555 0100' ) === array( $row['diff'][0]['before'], $row['diff'][0]['after'] ) && ! isset( $row['pieces'] ), 'The list of changes does not say what stood there.' );
		$tool( 'update_section', array( 'website' => $id, 'section' => $code['section'], 'content' => array( 'text' => str_repeat( 'same ', 100 ) . 'one' ) ) );
		$tool( 'update_section', array( 'website' => $id, 'section' => $code['section'], 'content' => array( 'text' => str_repeat( 'same ', 100 ) . 'two' ) ) );
		$row = \Mantrio\Agent\Journal::all( $id )[0]['diff'][0];
		$this->check( 'one' === substr( $row['before'], -3 ) && 'two' === substr( $row['after'], -3 ) && mb_strlen( $row['after'] ) < 210, 'A long text does not show the place that changed.' );

		// Pages that belong to the owner alone, and what they tell the apps.
		$act = function ( $data ) use ( $me ) {
			wp_set_current_user( $me );

			return $this->rest( 'POST', '/agent', $data );
		};
		$last = $tool( 'update_page', array( 'website' => $id, 'page' => 'contact', 'title' => 'Write' ) );
		$act( array( 'do' => 'lock', 'site' => $id, 'pages' => array( 'contact', 'nothere' ) ) );
		$was = Sites::get( $id );
		foreach (
			array(
				'add_section'    => array( 'page' => 'contact', 'kind' => 'cta-banner', 'content' => array( 'title' => 'No' ) ),
				'update_section' => array( 'section' => $code['section'], 'content' => array( 'title' => 'No' ) ),
				'move_section'   => array( 'section' => $code['section'], 'after' => 'start' ),
				'remove_section' => array( 'section' => $code['section'] ),
				'update_page'    => array( 'page' => 'contact', 'title' => 'No' ),
				'remove_page'    => array( 'page' => 'contact' ),
				'set_menu'       => array( 'entries' => array( array( 'page' => 'home' ) ) ),
				'undo_change'    => array( 'change' => $last['change'] ),
			) as $name => $args
		) {
			$this->check( 'error' === $tool( $name, array( 'website' => $id ) + $args ), "$name changes a locked page." );
		}
		$this->check( Sites::get( $id )['rev'] === $was['rev'], 'A locked page has changed.' );
		$this->check( is_array( $tool( 'add_section', array( 'website' => $id, 'page' => 'home', 'kind' => 'cta-banner', 'content' => array( 'title' => 'Yes' ) ) ) ), 'A lock closes the other pages, too.' );
		$act( array( 'do' => 'notes', 'site' => '', 'text' => 'Say you, not thou.' ) );
		$act( array( 'do' => 'notes', 'site' => $id, 'text' => 'We close on Mondays.' ) );
		$this->check( 400 === $act( array( 'do' => 'notes', 'site' => $id, 'text' => str_repeat( 'x', 4001 ) ) )->get_status(), 'Notes of any length are taken.' );
		$read = $tool( 'read_website', array( 'website' => $id ) );
		$this->check( isset( $read['pages'][1]['locked'] ) && ! isset( $read['pages'][0]['locked'] ) && isset( $tool( 'read_page', array( 'website' => $id, 'page' => 'contact' ) )['locked'] ), 'An app does not hear that a page is locked.' );
		$this->check( "Say you, not thou.\n\nWe close on Mondays." === $read['notes_of_owner'] && false !== strpos( $send( 'initialize', array( 'protocolVersion' => '2025-06-18' ) )->get_data()['result']['instructions'], 'not thou' ), 'An app does not get the notes of the owner.' );
		$this->check( 200 === $act( array( 'do' => 'undo', 'site' => $id, 'id' => $last['change'] ) )->get_status(), 'The owner cannot take back a change of a locked page.' );
		$act( array( 'do' => 'lock', 'site' => $id, 'pages' => array() ) );

		// An app that may only read.
		$only = $act( array( 'do' => 'key', 'name' => 'Reader', 'reads' => true ) )->get_data();
		$as   = static function ( $name, $args ) use ( $send, $only ) {
			return ! empty( $send( 'tools/call', array( 'name' => $name, 'arguments' => (object) $args ), array(), $only['key'] )->get_data()['result']['isError'] );
		};
		$names = array_column( $send( 'tools/list', array(), array(), $only['key'] )->get_data()['result']['tools'], 'name' );
		$this->check( in_array( 'read_page', $names, true ) && ! array_diff( $names, array_keys( array_filter( array_column( $tools, 'annotations', 'name' ), static function ( $a ) { return $a['readOnlyHint']; } ) ) ), 'An app that may only read sees tools that write.' ); // phpcs:ignore
		$rev = Sites::get( $id )['rev'];
		foreach ( array_diff( array_column( $tools, 'name' ), $names ) as $name ) {
			$this->check( $as( $name, array( 'website' => $id, 'facts' => array( 'phone' => '1' ), 'name' => 'No', 'title' => 'No' ) ), "An app that may only read can use $name." );
		}
		$this->check( ! $as( 'read_website', array( 'website' => $id ) ) && Sites::get( $id )['rev'] === $rev, 'An app that may only read cannot read, or has written.' );
		$act( array( 'do' => 'reads', 'id' => $only['keys'][0]['id'], 'reads' => false ) );
		$this->check( ! $as( 'update_facts', array( 'website' => $id, 'facts' => array( 'phone' => '123' ) ) ), 'More rights do not count.' );
		set_transient( 'mantrio_code_' . hash( 'sha256', 'smokecode' ), array( 'reads' => true ) + $grant, 60 );
		$pair = $token( $ask + array( 'code_verifier' => 'right' ) )->get_data();
		$pair = $token( array( 'grant_type' => 'refresh_token', 'client_id' => 'smoke', 'refresh_token' => $pair['refresh_token'] ) )->get_data();
		$this->check( count( $send( 'tools/list', array(), array(), $pair['access_token'] )->get_data()['result']['tools'] ) === count( $names ), 'An app that may only read may write after renewing.' );

		// What goes wrong on a phone.
		$tool( 'add_section', array( 'website' => $id, 'page' => 'home', 'kind' => 'cta-banner', 'content' => array( 'title' => 'Donaudampfschifffahrtsgesellschaft ' . str_repeat( 'and more words ', 6 ), 'button' => 'Press here to find out everything about us' ) ) );
		$todo = implode( "\n", $tool( 'check_website', array( 'website' => $id ) )['better'] );
		foreach ( array( 'letters long', 'too long for one line', 'needs two lines' ) as $word ) {
			$this->check( false !== strpos( $todo, $word ), "The check does not find: $word." );
		}

		// Who stands in the way.
		wp_set_current_user( $me );
		$fake = array();
		$http = static function () use ( &$fake ) {
			return array( 'headers' => new \WpOrg\Requests\Utility\CaseInsensitiveDictionary( $fake[1] ), 'body' => $fake[2], 'response' => array( 'code' => $fake[0], 'message' => '' ), 'cookies' => array(), 'filename' => null );
		};
		add_filter( 'pre_http_request', $http, 1001 );
		foreach (
			array(
				'Cloudflare'  => array( 403, array( 'cf-mitigated' => 'challenge', 'server' => 'cloudflare' ), '<title>Just a moment...</title>' ),
				'Wordfence'   => array( 503, array(), 'Your access to this site has been limited. Generated by Wordfence' ),
				'ModSecurity' => array( 406, array( 'server' => 'Apache' ), 'Not Acceptable! An appropriate representation could not be found. This error was generated by Mod_Security.' ),
				'REST API'    => array( 401, array(), '{"code":"rest_login_required","message":"No."}' ),
				'.htaccess'   => array( 401, array( 'www-authenticate' => 'Basic realm="Test"' ), '' ),
				'/.well-known/' => array( 404, array(), '<h1>Not Found</h1>' ),
				'403'         => array( 403, array( 'server' => 'cloudflare' ), '<h1>Forbidden</h1>' ),
			) as $word => $fake
		) {
			$word = (string) $word;
			$list = \Mantrio\Agent\Check::connection();
			$this->check( false !== strpos( wp_json_encode( $list, JSON_UNESCAPED_SLASHES ), $word ) && ( '403' !== $word || false === strpos( wp_json_encode( $list ), 'Cloudflare' ) ), "The check of the connection does not name $word." );
			$this->check( null === end( $list )['ok'], 'The check of the connection promises too much.' );
		}
		remove_filter( 'pre_http_request', $http, 1001 );

		// Whoever is no administrator any more takes the app along.
		wp_set_current_user( $me );
		$this->rest( 'POST', '/agent', array( 'do' => 'remove', 'id' => $made['keys'][0]['id'] ) );
		$this->check( 401 === $send( 'ping' )->get_status(), 'A key works after it was removed.' );
		wp_set_current_user( $me );
		Sites::delete( $id );
		$this->check( false === get_option( 'mantrio_agent_log_' . $id ), 'The list of changes stays after its website.' );
		$this->check( ! isset( get_option( 'mantrio_agent_rules' )['sites'][ $id ] ), 'The rules for a website stay after it.' );
		delete_option( 'mantrio_agent' );

		return count( $tools ) . ' tools, keys, signing in, undo, rules, read only, check of the connection';
	}

	/*
	 * Free photos of the web, with a directory that is played.
	 */

	private function photos() {
		if ( ! \Mantrio\Core\Net::is_public_ip( gethostbyname( 'wordpress.org' ) ) ) {
			return 'left out, no names of the internet are found here';
		}

		$row  = static function ( $slug, $text, $host = 'pd.w.org', $tags = array() ) {
			return array(
				'slug'                => $slug,
				'content'             => array( 'rendered' => "<p>$text</p>" ),
				'class_list'          => array_merge( array( 'photo', 'photo_orientation-landscape' ), $tags ),
				'photo-thumbnail-url' => "https://$host/2026/$slug-300x225.jpg",
				'_embedded'           => array(
					'author'           => array( array( 'name' => 'Ann &amp; <b>Bo</b>' ) ),
					'wp:featuredmedia' => array( array( 'media_details' => array( 'sizes' => array( '2048x2048' => array( 'source_url' => "https://$host/2026/$slug-2048x1536.jpg" ) ) ) ) ),
				),
			);
		};
		$rows  = array( $row( 'aaaaaaaa01', 'A wooden smokechair in a garden of a very old house. Taken in Rome.' ), $row( 'aaaaaaaa02', 'Smoke chair <script>x</script> &amp; table' ), $row( 'aaaaaaaa03', 'Smoke from another place', 'evil.example' ), 'rubbish' );
		$code  = 200;
		$all   = 4;
		$file  = file_get_contents( MANTRIO_DIR . 'assets/photos/tower.webp' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$asked = array();
		$http  = static function ( $not, $args, $url ) use ( &$rows, &$code, &$file, &$asked, &$all, $row ) {
			$asked[] = $url . ' ' . $args['user-agent'];
			$body    = 0 === strpos( $url, 'https://pd.w.org/' ) ? $file : wp_json_encode( preg_match( '/[?&]slug=([a-z0-9]+)/', $url, $m ) ? array( $row( $m[1], 'Smoke chair & table' ) ) : $rows );

			return array( 'headers' => new \WpOrg\Requests\Utility\CaseInsensitiveDictionary( array( 'x-wp-total' => (string) $all ) ), 'body' => $body, 'response' => array( 'code' => $code, 'message' => '' ), 'cookies' => array(), 'filename' => null );
		};
		add_filter( 'pre_http_request', $http, 1001, 3 );

		$word  = 'chair' . strtolower( wp_generate_password( 6, false ) );
		$rows[1]['content']['rendered'] = str_replace( 'Smoke chair', "Smoke $word", $rows[1]['content']['rendered'] );
		$found = $this->rest( 'GET', '/photos', array( 'words' => $word ) )->get_data();
		$ids   = isset( $found['photos'] ) ? array_column( $found['photos'], 'id' ) : array();
		$this->check( array( 'aaaaaaaa02' ) === $ids, 'Parts of words are found, or a strange address is taken: ' . wp_json_encode( $found ) );
		$this->check( $ids && 1 === $found['total'] && empty( $found['more'] ) && ! isset( $found['photos'][0]['tags'] ) && 'Ann & Bo' === $found['photos'][0]['by'] && false === strpos( $found['photos'][0]['alt'], '<' ) && 'wide' === $found['photos'][0]['shape'], 'What a photo shows, or who made it, is read wrong.' );
		$garden = $this->rest( 'GET', '/photos', array( 'words' => "garden $word" ) )->get_data();
		$this->check( 'A wooden smokechair in a garden of a very old house.' === $garden['photos'][0]['alt'] || 'A wooden smokechair in a garden of a very old house.' === $garden['photos'][1]['alt'], 'The words for a photo are not cut to the first sentence.' );
		$this->check( $asked && false === strpos( implode( ' ', $asked ), wp_parse_url( home_url(), PHP_URL_HOST ) ), 'The search tells the address of this website.' );

		$n = count( $asked );
		$this->rest( 'GET', '/photos', array( 'words' => strtoupper( $word ) ) );
		$this->check( count( $asked ) === $n, 'The same search is sent twice.' );
		$this->check( 400 === $this->rest( 'GET', '/photos', array( 'words' => ' ' ) )->get_status() && count( $asked ) === $n, 'A search without words is sent.' );

		// Take one, twice.
		$slug = 'smoke' . strtolower( wp_generate_password( 8, false ) );
		$one  = $this->rest( 'POST', '/photos', array( 'photo' => $slug ) )->get_data();
		$id   = isset( $one['id'] ) ? (int) $one['id'] : 0;
		$post = $id ? get_post( $id ) : null;
		$this->check( $post && wp_attachment_is_image( $id ) && 'Smoke chair & table' === get_post_meta( $id, '_wp_attachment_image_alt', true ), 'A free photo does not come into the media library: ' . wp_json_encode( $one ) );
		$this->check( $post && false !== strpos( $post->post_content, 'CC0' ) && false !== strpos( $post->post_content, "photos/photo/$slug/" ) && false !== strpos( $post->post_content, 'Ann & Bo' ), 'The media library does not say where a photo is from.' );
		$n = count( $asked );
		$two = $this->rest( 'POST', '/photos', array( 'photo' => $slug ) )->get_data();
		$this->check( $id && isset( $two['id'] ) && $two['id'] === $id && count( $asked ) === $n, 'A free photo is copied twice.' );

		// From an address: a picture that was cut off at the limit is none.
		$was  = $file;
		$file = str_pad( $file, 12 * MB_IN_BYTES, "\0" );
		$cut  = \Mantrio\Agent\Tools::add_photo( array( 'url' => 'https://pd.w.org/smoke.webp', 'description' => 'Smoke' ) );
		$this->check( is_wp_error( $cut ) && 'too_large' === $cut->get_error_code(), 'Half a photo comes into the media library.' );
		if ( is_array( $cut ) ) {
			wp_delete_attachment( $cut['photo'], true );
		}
		$file = $was;

		// What an app gets, and what it sends back.
		$app = \Mantrio\Agent\Tools::find_photos( array( 'words' => $word, 'where' => 'web' ) );
		$this->check( is_array( $app ) && array( array( 'web' => 'aaaaaaaa02', 'shows' => $found['photos'][0]['alt'], 'shape' => 'wide' ) ) === $app['photos'], 'An app cannot search free photos, or a picture that cannot be fetched stops it: ' . wp_json_encode( $app ) );

		// Which photos fit, and in which order.
		$fit = static function ( $words, $list ) {
			$photos = array();
			foreach ( $list as $id => $text ) {
				$text     = (array) $text;
				$photos[] = array( 'id' => $id, 'text' => $text[0], 'tags' => isset( $text[1] ) ? $text[1] : array() );
			}

			return array_column( \Mantrio\Builder\PhotoRank::sort( \Mantrio\Builder\PhotoRank::terms( $words ), $photos ), 'id' );
		};
		$this->check( array( 'one', 'many' ) === $fit( 'tooth', array( 'pick' => 'A toothpick', 'leaf' => 'Finely toothed leaves', 'many' => 'A row of white shining things that are called teeth', 'one' => 'A tooth on a table' ) ), 'Parts of words fit, or "teeth" does not.' );
		$this->check( array( 'b' ) === $fit( 'flour', array( 'a' => 'Roses flourishing in a garden', 'b' => 'Dough with flour' ) ), '"flour" finds what is flourishing.' );
		$this->check( array( 'a', 'b', 'c' ) === $fit( 'bakeries', array( 'a' => 'A bakery with bread', 'c' => 'Bakery-style egg puffs', 'b' => 'Two old bakeries' ) ), 'One and many, or joined words, are in a wrong order.' );
		$this->check( array( 'a' ) === $fit( 'boxes', array( 'a' => 'A box of wood', 'b' => 'A boxer dog' ) ) && array( 'a' ) === $fit( 'café', array( 'a' => 'A small cafe' ) ) && array( 'b', 'a' ) === $fit( 'cook', array( 'a' => 'Cooking a meal', 'b' => 'A cook in a kitchen' ) ), 'Simple forms of a word do not fit.' );
		$this->check( array( 'both', 'one' ) === $fit( 'coffee cup', array( 'none' => 'A cupboard', 'one' => 'Coffee beans on a table', 'both' => 'A white cup of hot coffee' ) ), 'All words of a search do not come before one of them.' );
		$this->check( array( 'tag', 'start', 'end' ) === $fit( 'bread', array( 'end' => 'A long wooden table in a garden with many plates, some glasses, a jug of water, flowers and a little bread', 'start' => 'Bread on a wooden table', 'tag' => array( 'Bread on a stone table', array( 'bread' ) ) ) ), 'The start of a description and a tag do not count more.' );
		$this->check( array( 'photo', 'map' ) === $fit( 'lake', array( 'map' => 'Lake on an old map', 'shot' => 'Screenshot of a lake website', 'photo' => 'A quiet place by the lake' ) ) && array( 'map' ) === $fit( 'lake map', array( 'map' => 'Lake on an old map' ) ), 'Maps and screenshots come first.' );
		$this->check( array( 'a' ) === $fit( 'गाउँ', array( 'a' => 'पहाडको गाउँमा बिहान' ) ), 'Words in another script do not fit.' );
		$this->check( array() === $fit( 'camera', array( 'a' => 'A goat looks into the camera' ) ), 'An animal that looks into the camera is a camera.' );

		// Eight in a row, six pictures beside them, and what is here already.
		$plain = $rows;
		$rows  = array();
		$all   = 9;
		$eight = 'lamp' . strtolower( wp_generate_password( 6, false ) );
		$ids   = array();
		for ( $i = 1; $i <= 9; $i++ ) {
			$ids[ $i ] = 'smoke' . $i . strtolower( wp_generate_password( 8, false ) );
			$rows[]    = $row( $ids[ $i ], "A $eight number $i beside a window and a chair, with a long text about everything else that stands around it" );
		}
		$rows[] = $row( '5126a2a565', "The $eight that comes with the plugin" );
		$bodies = null;
		$wanted = array();
		$fake   = static function ( $not, $urls ) use ( &$bodies, &$wanted, &$file ) {
			$wanted[] = $urls;

			return null === $bodies ? array_fill_keys( array_keys( $urls ), $file ) : $bodies;
		};
		add_filter( 'mantrio_photo_pictures', $fake, 10, 2 );
		$web    = array( 'words' => $eight, 'where' => 'web' );
		$small  = base64_encode( $file ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
		$bodies = array( $ids[1] => $file, $ids[2] => '<?php echo 1;', $ids[3] => $file . str_repeat( ' ', 200000 ), 'other' => $file );
		$some   = \Mantrio\Agent\Tools::run( 'find_photos', $web );
		$this->check( 8 === count( $some['photos'] ) && ! empty( $some['more'] ) && strlen( wp_json_encode( $some['photos'] ) ) < 1700, 'An app gets more than eight photos, or long rows.' );
		$this->check( 1 === count( $some['_pictures'] ) && 1 === $some['photos'][0]['picture'] && 1 === count( array_column( $some['photos'], 'picture' ) ), 'What is no picture, too large or not asked for goes to an app.' );
		$this->check( 6 === count( $wanted[0] ) && 6 === count( preg_grep( '~^https://pd\.w\.org/2026/~', $wanted[0] ) ), 'More than six pictures are fetched, or from another place.' );
		$bodies = null;
		$some   = \Mantrio\Agent\Tools::run( 'find_photos', $web );
		$this->check( 6 === count( $some['_pictures'] ) && array( 1, 2, 3, 4, 5, 6 ) === array_column( $some['photos'], 'picture' ) && array( 'image/webp', $small ) === $some['_pictures'][5] && 5 === count( $wanted[1] ), 'The numbers of the pictures are wrong, or one is fetched twice.' );
		$n    = count( $wanted );
		$bare = \Mantrio\Agent\Tools::run( 'find_photos', $web + array( 'without_pictures' => true ) );
		$this->check( ! isset( $bare['_pictures'] ) && array() === array_column( $bare['photos'], 'picture' ) && count( $wanted ) === $n, 'Pictures come although nobody wants them.' );
		$next = \Mantrio\Agent\Tools::run( 'find_photos', $web + array( 'page' => 2 ) );
		$this->check( 2 === count( $next['photos'] ) && empty( $next['more'] ) && array() === array_intersect( array_column( $next['photos'], 'web' ), array_column( $some['photos'], 'web' ) ), 'The next page is wrong.' );
		$this->check( array( 'buns' ) === array_values( array_filter( \Mantrio\Builder\PhotoSearch::here( array( '5126a2a565', $ids[1] ) ), 'is_string' ) ) || is_numeric( current( \Mantrio\Builder\PhotoSearch::here( array( '5126a2a565' ) ) ) ), 'A photo that comes with the plugin is offered as a new one.' );
		$this->check( array( $slug => $id ) === \Mantrio\Builder\PhotoSearch::here( array( $slug, $ids[1] ) ), 'It is not said that a photo is here already.' );
		$rows  = array( $row( $slug, "A $eight again" ) );
		$all   = 1;
		$again = \Mantrio\Agent\Tools::run( 'find_photos', $web + array( 'shape' => 'wide', 'without_pictures' => true ) );
		$this->check( isset( $again['photos'][0]['have'] ) && $id === $again['photos'][0]['have'] && false !== strpos( $again['next'], '"have"' ), 'A search does not say that a photo is here already.' );

		// Looked at before it is copied. An id of digits only is no number of ours.
		$look = \Mantrio\Agent\Tools::run( 'see_photos', array( 'photos' => array( $ids[1], 'tower', 'nothere' ) ) );
		$this->check( is_array( $look ) && array( $ids[1], 'tower' ) === $look['shows_in_this_order'] && 2 === count( $look['_pictures'] ) && 'Ann & Bo' === $look['from_the_web'][0]['by'] && 'CC0' === $look['from_the_web'][0]['licence'], 'A photo of the web cannot be seen before it is taken: ' . wp_json_encode( is_array( $look ) ? array_diff_key( $look, array( '_pictures' => 1 ) ) : $look ) );
		$this->check( \Mantrio\Builder\PhotoSearch::is_id( 9999999999 ) && ! \Mantrio\Builder\PhotoSearch::is_id( $id ) && ! \Mantrio\Builder\PhotoSearch::is_id( 'tower' ), 'Numbers of the media library and ids of the web are mixed up.' );
		remove_filter( 'mantrio_photo_pictures', $fake, 10 );

		// Nothing fits: other words, and never a question to anybody about it.
		$rows = array();
		$all  = 0;
		$none = \Mantrio\Agent\Tools::run( 'find_photos', array( 'words' => "dentist $eight", 'where' => 'web' ) );
		$this->check( array() === $none['photos'] && false !== strpos( $none['hint'], 'toothbrush' ) && false !== strpos( $none['hint'], $eight ), 'When nothing fits, no better words are named.' );
		$rows = $plain;
		foreach ( $ids as $one ) {
			delete_transient( 'mantrio_photo_seen_' . $one );
		}
		$this->check( array( 'media_library', 'free' ) === array_slice( array_keys( \Mantrio\Agent\Tools::find_photos( array( 'words' => 'tower' ) ) ), 0, 2 ), 'Without "where" an app gets other photos than before.' );
		$got = \Mantrio\Agent\Tools::add_photo( array( 'web' => $slug, 'description' => 'Smoke' ) );
		$this->check( is_array( $got ) && $id === $got['photo'] && false !== strpos( $got['done'], 'already' ) && 'Smoke chair & table' === $got['shows'], 'An app cannot take a free photo, or a second copy is made.' );
		$this->check( is_wp_error( \Mantrio\Agent\Tools::add_photo( array( 'description' => 'Smoke' ) ) ), 'An app can add a photo from nowhere.' );

		// No photo, no answer, too many searches, no right.
		$file = '<?php echo 1;';
		$this->check( 502 === $this->rest( 'POST', '/photos', array( 'photo' => 'x' . $slug ) )->get_status(), 'A file that is no photo is taken.' );
		$this->check( 404 === $this->rest( 'POST', '/photos', array( 'photo' => '../../x' ) )->get_status(), 'A wrong id is asked for.' );
		foreach ( array( 429 => 503, 500 => 502 ) as $code => $status ) {
			$bad = $this->rest( 'GET', '/photos', array( 'words' => $word . $code ) );
			$this->check( $status === $bad->get_status(), "An answer $code of the directory is not told well." );
			$n = count( $asked );
			$this->rest( 'GET', '/photos', array( 'words' => $word . $code ) );
			$this->check( count( $asked ) > $n, 'A failed search is kept.' );
		}

		remove_filter( 'pre_http_request', $http, 1001 );
		$id && wp_delete_attachment( $id, true );
		foreach ( array( $word, "garden $word", $eight, "dentist $eight" ) as $text ) {
			foreach ( array( array(), array( 'photo-orientations' => 23 ) ) as $shape ) {
				delete_transient( 'mantrio_photos_' . md5( wp_json_encode( array( 'search' => $text, 'orderby' => 'relevance', 'per_page' => 60, 'page' => 1 ) + $shape ) ) );
			}
		}

		return 'search, copy once, for apps, failures';
	}

	/*
	 * What stays in view of a photo that is cut.
	 */

	private function points() {
		$team  = Library::get( 'team-cards' );
		$plain = Library::example( $team );
		$plain['items'][0]['photo'] = 'corner';
		$data  = $plain;

		$data['items'][0]['photo_at'] = '32 20';
		$data = Library::clean_data( $data, $team['fields'] );
		$this->check( '30 20 corner' === $data['items'][0]['photo_at'], 'A point in a photo is not kept for its photo.' );
		$this->check( Library::clean_data( $data, $team['fields'] ) === $data, 'A point changes when it is saved again.' );
		$html = Library::render( 'team-cards', $data );
		$this->check( 2 === substr_count( $html, 'mantrio-at-30-20' ) && false === strpos( $html, 'object-position' ), 'The point is not a class of the photo, on the block and on what it draws.' );
		$this->check( false !== strpos( Classes::css( $html ), '.mantrio-at-30-20 img{object-position:30% 20%}' ), 'The point has no rule.' );
		$this->check( false === strpos( Library::render( 'team-cards', $plain ), 'mantrio-at-' ), 'A photo without a point has one.' );

		// It goes with its entry, and not with another photo.
		$turned = $data;
		$turned['items'] = array_reverse( $turned['items'] );
		$turned = Library::clean_data( $turned, $team['fields'] );
		$this->check( '30 20 corner' === end( $turned['items'] )['photo_at'] && empty( $turned['items'][0]['photo_at'] ), 'The point stays when its entry moves.' );
		$data['items'][0]['photo'] = 'tower';
		$this->check( empty( Library::clean_data( $data, $team['fields'] )['items'][0]['photo_at'] ), 'Another photo keeps the point of the last one.' );
		foreach ( array( '50 50', '', 'x', '30', array( 1 ) ) as $none ) {
			$this->check( '' === Library::clean_point( $none, 'corner' ), 'Something that is no point is kept as one.' );
		}

		$hero  = Library::get( 'hero-split' );
		$cover = Library::get( 'hero-cover' );
		$data  = Library::clean_data( array( 'title' => 'x', 'photo' => 'corner', 'photo_at' => '30 20' ), $hero['fields'] );
		$over  = Library::convert( $data, $hero, $cover );
		$this->check( '30 20 corner' === $over['photo_at'], 'The point is lost in another layout.' );
		$html  = Library::render( 'hero-cover', $over );
		$this->check( false !== strpos( $html, '"focalPoint":{"x":0.3,"y":0.2}' ) && false !== strpos( $html, 'data-object-position="30% 20%"' ), 'A photo behind a section has no point.' );
		$this->check( isset( \Mantrio\Agent\Content::describe( $hero['fields'] )['photo_at'] ), 'Apps are not told about the point.' );
		$this->check( ! isset( Library::get( 'logos-row' )['fields']['items']['of']['logo_at'] ), 'A logo is never cut, and has a point.' );

		// A page with a photo of its own has a point of its own.
		$one = function ( $photo, $at, $own ) {
			return array( 'section' => 'hero-split', 'twin' => 'smoketwin', 'own' => $own, 'data' => array( 'title' => 'x', 'photo' => $photo, 'photo_at' => $at ) );
		};
		$site = Sites::create(
			array(
				'title' => 'Smoke points',
				'pages' => array(
					array( 'title' => 'Home', 'home' => true, 'sections' => array( $one( 'corner', '30 20', array() ) ) ),
					array( 'title' => 'Two', 'sections' => array( $one( 'tower', '80 10', array( 'photo' ) ) ) ),
				),
			)
		);
		$two  = $site['pages'][1]['sections'][0];
		$this->check( '80 10 tower' === $two['data']['photo_at'] && in_array( 'photo_at', $two['own'], true ), 'A copy of a section with its own photo has not its own point.' );
		$copy = Sites::duplicate( $site );
		$this->check( ! is_wp_error( $copy ) && '30 20 corner' === $copy['pages'][0]['sections'][0]['data']['photo_at'], 'A copy of a website loses the points.' );
		Sites::delete( $site['id'] );
		is_wp_error( $copy ) || Sites::delete( $copy['id'] );

		return 'kept for their photo, in entries, layouts and copies';
	}

	/*
	 * The rhythm of new websites, the opening with a card, one treatment for all photos, and facts that do not break.
	 */

	private function rhythm() {
		$old   = \Mantrio\Design\Styles::defaults();
		$steps = array( 'rhythm' => 'steps' ) + $old;
		$draw  = static function ( $slug, $styles, $design = array(), $data = array(), $facts = array() ) {
			return Library::render( $slug, $data + Library::example( Library::get( $slug ) ), $design, array( 'styles' => $styles, 'facts' => $facts ) );
		};
		$has   = static function ( $needle, $html ) {
			return false !== strpos( $html, $needle );
		};

		// Who has it. An older website never gets it by itself.
		$input = array( 'title' => 'Smoke rhythm', 'pages' => array( array( 'title' => 'Home', 'home' => true, 'sections' => array( array( 'section' => 'faq-list' ) ) ) ) );
		$of    = static function ( $site ) {
			return isset( $site['styles']['rhythm'] ) ? $site['styles']['rhythm'] : '';
		};
		$this->check( ! isset( $old['rhythm'] ) && ! isset( $old['photos'] ) && '' === $of( Sites::clean( $input ) ), 'A website from before gets a rhythm.' );
		$this->check( ! isset( \Mantrio\Design\Styles::clean( array( 'rhythm' => 'x', 'photos' => 'x' ) )['rhythm'] ), 'A rhythm that does not exist is kept.' );
		$site = Sites::create( $input );
		$this->check( 'steps' === $of( $site ) && 'steps' === $of( Sites::get( $site['id'] ) ) && 'steps' === $of( Sites::save( $site['id'], $site, $site['rev'] ) ), 'A new website has no rhythm, or loses it.' );
		$copy = Sites::duplicate( $site );
		$this->check( 'steps' === $of( $copy ), 'A copy loses the rhythm.' );
		Sites::delete( $copy['id'] );
		unset( $site['styles']['rhythm'] );
		$copy = Sites::duplicate( $site );
		$this->check( 'even' === $of( $copy ), 'The copy of an older website looks different.' );
		Sites::delete( $copy['id'] );
		Sites::delete( $site['id'] );

		// Three steps of room and of titles. What somebody has set by hand counts first.
		foreach ( array( 'faq-list', 'logos-row', 'cta-banner', 'team-cards', 'features-steps' ) as $slug ) {
			$this->check( $draw( $slug, $old ) === $draw( $slug, array( 'rhythm' => 'even' ) + $old ) && ! $has( 'mantrio-room-', $draw( $slug, $old ) ), "$slug changes without a rhythm." );
		}
		$this->check( $has( 'mantrio-space-small', $draw( 'logos-row', $steps ) ) && $has( 'mantrio-space-normal', $draw( 'faq-list', $steps ) ) && $has( 'mantrio-space-large', $draw( 'testimonials-large', $steps ) ), 'The room does not follow the kind of a section.' );
		$this->check( $has( 'clamp(24px,2.35vw,30px)', $draw( 'faq-list', $steps ) ) && $has( 'clamp(34px,4.7vw,60px)', $draw( 'cta-photo', $steps ) ) && ! $has( 'clamp(34px,4.7vw,60px)', $draw( 'cta-photo', $steps, array(), array( 'title' => str_repeat( 'long ', 20 ) ) ) ), 'The title does not follow the kind of a section.' );
		$this->check( ! $has( 'mantrio-space-', str_replace( 'mantrio-space,', '', $draw( 'faq-list', $steps, array( 'space' => 'large' ) ) ) ) && ! $has( 'mantrio-room-', $draw( 'faq-list', $steps, array( 'space' => 'large' ) ) ), 'Room that was set by hand does not count.' );
		$this->check( ! $has( '2.35vw', $draw( 'faq-list', $steps, array( 'titles' => 120 ) ) ), 'A title size that was set by hand does not count.' );
		$this->check( $has( 'mantrio-ground-soft', $draw( 'faq-list', $steps, array( 'tone' => 'soft' ) ) ) && ! $has( 'mantrio-ground-', $draw( 'faq-list', $steps, array( 'edge_top' => 'wave' ) ) ), 'Neighbours on one ground do not know each other.' );
		$this->check( $has( '.mantrio-ground-soft+.mantrio-ground-soft', Classes::css( $draw( 'faq-list', $steps, array( 'tone' => 'soft' ) ) ) ) && $has( '--mantrio-space-large:clamp(76px,11.25vw,144px)', \Mantrio\Design\Styles::css( $steps ) ) && ! $has( '--mantrio-space-large', \Mantrio\Design\Styles::css( $old ) ), 'The rhythm has no rules, or an older website has them.' );

		// No row with a hole, no discs with letters.
		$row   = array( 'icon' => '', 'title' => 'One', 'text' => 'Two' );
		$cards = array( 'items' => array_fill( 0, 5, $row ) );
		$count = static function ( $html ) {
			return array_map( static function ( $part ) { return preg_match_all( '/<!-- wp:column[ {]/', $part ); }, array_slice( explode( '<!-- wp:columns', $html ), 1 ) ); // phpcs:ignore
		};
		$this->check( array( 3, 2 ) === $count( $draw( 'services-cards', $steps, array(), $cards ) ) && array( 3, 3 ) === $count( $draw( 'services-cards', $old, array(), $cards ) ), 'Five cards are not laid out as three and two: ' . wp_json_encode( $count( $draw( 'services-cards', $steps, array(), $cards ) ) ) );
		$one   = array( 'photo' => '', 'name' => 'Dr. Miriam Hale', 'role' => 'x', 'text' => 'y' );
		$team  = $draw( 'team-cards', $steps, array(), array( 'items' => array( $one, $one ) ) );
		$this->check( $has( 'Dr. Miriam Hale', $team ) && ! $has( '>DM<', $team ) && ! $has( '>MH<', $team ) && ! $has( 'mantrio-tile', $team ), 'A team without photos has letters.' );
		$team  = $draw( 'team-cards', $steps, array(), array( 'items' => array( $one, array( 'photo' => 'corner', 'name' => 'Prof. Tom Ode' ) + $one ) ) );
		$this->check( $has( '>MH<', $team ) && ! $has( '>TO<', $team ), 'A person without a photo beside others has wrong letters.' );
		$this->check( $has( 'mantrio-step', $draw( 'features-steps', $steps ) ) && ! $has( 'mantrio-step', $draw( 'features-steps', $old ) ), 'The steps have no large numbers.' );
		$this->check( $has( 'mantrio-tabname', $draw( 'tabs-photo', $old ) ), 'The tabs say their title twice on phones.' );

		// The opening with a card.
		$facts = array( 'name' => 'Smoke', 'phone' => '(03) 5550 0177', 'address' => 'Road 1', 'hours' => 'By hand' );
		$html  = $draw( 'hero-place', $steps, array(), array(), $facts );
		$this->check( $has( 'mantrio-place-card', $html ) && $has( 'By hand', $html ) && $has( 'Road 1', $html ) && $has( 'href="tel:0355500177"', $html ) && 1 === substr_count( $html, '<h1' ), 'The card does not show the business.' );
		$html  = $draw( 'hero-place', $steps, array(), array(), array( 'name' => 'Smoke' ) );
		$this->check( $has( 'mantrio-place-photo', $html ) && ! $has( 'mantrio-place-card', $html ), 'A card is there with nothing on it.' );
		$html  = $draw( 'hero-place', $steps, array(), array( 'photo' => '' ), $facts );
		$this->check( ! $has( 'mantrio-place-photo', $html ) && $has( 'Road 1', $html ), 'Without a photo the facts are gone.' );
		$week  = array( 'days' => array( 'mon' => array( array( '09:00', '17:00' ) ) ), 'special' => array( array( 'from' => '2099-12-24', 'until' => '2099-12-26', 'note' => 'Holidays' ) ) );
		$html  = $draw( 'hero-place', $steps, array(), array(), array( 'opening' => Hours::clean( $week ) ) + $facts );
		$this->check( 1 < substr_count( $html, 'mantrio-days-' ) && $has( 'mantrio-until-20991226', $html ) && ! $has( 'By hand', $html ), 'The card does not follow the day.' );

		// All photos.
		foreach ( array( 'warm' => 'sepia', 'cool' => 'hue-rotate', 'mono' => 'grayscale(1)' ) as $name => $rule ) {
			$css = \Mantrio\Design\Styles::css( \Mantrio\Design\Styles::clean( array( 'photos' => $name ) + $old ) );
			$this->check( $has( $rule, $css ), "Photos are not $name." );
		}
		$this->check( \Mantrio\Design\Styles::css( $old ) === \Mantrio\Design\Styles::css( array( 'photos' => 'natural' ) + $old ), 'Natural photos are changed.' );

		// What is read as one stays on one line.
		$glue = \Mantrio\Patterns\Glue::class;
		$nb   = "\xC2\xA0";
		$this->check( "(03){$nb}5550{$nb}0177" === $glue::fact( 'phone', '(03) 5550 0177' ) && '0355500177' === \Mantrio\Lists\Values::dial( $glue::fact( 'phone', '(03) 5550 0177' ) ), 'A phone number breaks, or cannot be called any more.' );
		$this->check( $has( "8{$nb}am", $glue::fact( 'hours', 'Monday to Friday 8 am to 5 pm' ) ) && $has( "5{$nb}pm", $glue::fact( 'hours', 'Monday to Friday 8 am to 5 pm' ) ), 'A time breaks.' );
		$french = static function ( $text, $key ) {
			return 'html_lang_attribute' === $key ? 'fr-FR' : $text;
		};
		add_filter( 'gettext', $french, 10, 2 );
		$this->check( "9\xE2\x80\xAFh" === mb_substr( $glue::fact( 'hours', '9 h' ), 0, 3 ), 'A French time has no narrow space.' );
		remove_filter( 'gettext', $french );
		$this->check( 'a1@example.org' === $glue::fact( 'email', 'a1@example.org' ) && 'Road one' === $glue::fact( 'address', 'Road one' ), 'Other facts are changed.' );
		$this->check( $has( ' · ', $draw( 'top-contact', $old, array(), array(), array( 'hours' => "Mon 9-5\nSat 9-1" ) + $facts ) ), 'Lines of hours are stuck together in the header.' );

		return 'new and older websites, steps, card, photos, spaces';
	}

	/*
	 * Links to a place on a page, and the menu of a website with one page.
	 */

	private function places() {
		$places = \Mantrio\Builder\Places::class;
		$menu   = \Mantrio\Builder\Menu::class;
		$part   = static function ( $id, $section, $data, $design = array() ) {
			return array( 'id' => $id, 'section' => $section, 'data' => $data, 'design' => $design );
		};
		$input  = array(
			'title'  => 'Smoke places',
			'header' => array( 'section' => 'top-bar', 'data' => array( 'name' => 'Smoke', 'button' => 'Prices', 'button_url' => 'section:pr1' ) ),
			'menu'   => array( array( 'kind' => 'page', 'page' => 'home', 'level' => 0 ), array( 'kind' => 'link', 'label' => 'The price', 'url' => 'section:pr1' ) ),
			'pages'  => array(
				array(
					'id'       => 'home',
					'title'    => 'Home',
					'home'     => true,
					'menu'     => true,
					'sections' => array(
						$part( 'he1', 'hero-split', array( 'title' => 'Hello', 'button' => 'See prices', 'button_url' => 'section:pr1', 'button2' => 'Ask', 'button2_url' => 'section:fa1' ) ),
						$part( 'pr1', 'pricing-cards', array( 'title' => 'Prices for everybody' ) ),
						$part( 'pr2', 'pricing-list', array( 'title' => 'Prices for everybody' ) ),
					),
				),
				array( 'id' => 'more', 'title' => 'More', 'menu' => true, 'sections' => array( $part( 'fa1', 'faq-list', array( 'title' => 'أسئلة' ) ), $part( 'he2', 'hero-split', array( 'title' => 'x', 'button' => 'All', 'button_url' => 'section:pr2' ) ) ) ),
			),
		);

		foreach ( array( 'section:a1', 'section:a1@home', 'section:a1@home#x-1' ) as $good ) {
			$this->check( $good === Library::clean_url( $good ), "The link $good is not taken." );
		}
		foreach ( array( 'section:', 'section:a b', 'section:a"><b', 'section:a1#x y', "section:a1\n" ) as $evil ) {
			$this->check( null === $places::read( Library::clean_url( $evil ) ) || 'section:a1' === Library::clean_url( $evil ), 'A link that names no section is taken: ' . $evil );
		}

		$site = Sites::create( $input );
		$name = static function ( $site, $p, $n ) {
			return isset( $site['pages'][ $p ]['sections'][ $n ]['design']['anchor'] ) ? $site['pages'][ $p ]['sections'][ $n ]['design']['anchor'] : '';
		};
		$link = static function ( $site ) {
			return $site['pages'][0]['sections'][0]['data']['button_url'];
		};
		$this->check( 'section:pr1@home#prices-for-everybody' === $link( $site ) && 'prices-for-everybody' === $name( $site, 0, 1 ), 'A section that is linked gets no name: ' . $link( $site ) );
		$this->check( 'prices-for-everybody-2' === $name( $site, 0, 2 ), 'Two sections of a page have one name.' );
		$this->check( 'faq' === $name( $site, 1, 0 ), 'A title in Arabic gives no name: ' . $name( $site, 1, 0 ) );
		$this->check( '' === $name( $site, 0, 0 ), 'A section nobody links to has a name.' );
		$this->check( $link( $site ) === $site['menu'][1]['url'] && $link( $site ) === $site['header']['data']['button_url'], 'The menu or the header does not lead to the section.' );

		// The studio does not know the name yet, and the title is another one now. The address stays.
		$new = $site;
		unset( $new['pages'][0]['sections'][1]['design']['anchor'] );
		$new['pages'][0]['sections'][1]['data']['title'] = 'What it costs';
		$new = Sites::save( $site['id'], $new, $site['rev'] );
		$this->check( 'prices-for-everybody' === $name( $new, 0, 1 ), 'Another title gives the section another address.' );
		$again = Sites::clean( $new, $new );
		unset( $again['updated'] );
		$this->check( array_diff_key( $new, array( 'updated' => 1 ) ) === $again, 'Links to sections change when they are saved a second time.' );

		// On the page itself, from another page, and from the menu.
		$links = array( 'home' => 'https://example.org/', 'more' => 'https://example.org/more/' );
		$html  = \Mantrio\Builder\Composer::content( $new, $new['pages'][0], $links );
		$this->check( false !== strpos( $html, 'href="#prices-for-everybody"' ) && false !== strpos( $html, ' id="prices-for-everybody"' ) && false !== strpos( $html, 'href="https://example.org/more/#faq"' ), 'A page does not lead to its places.' );
		$this->check( false !== strpos( \Mantrio\Builder\Composer::content( $new, $new['pages'][1], $links ), 'href="https://example.org/#prices-for-everybody-2"' ), 'A page does not lead to a place on another one.' );

		// Moved, copied, removed.
		$move = $new;
		$move['pages'][1]['sections'][] = $move['pages'][0]['sections'][1];
		unset( $move['pages'][0]['sections'][1] );
		$move = Sites::clean( $move, $new );
		$this->check( 'section:pr1@more#prices-for-everybody' === $link( $move ), 'A link does not follow its section to another page: ' . $link( $move ) );

		$copy = $new;
		$twin = array( 'id' => 'pr9' ) + $copy['pages'][0]['sections'][1];
		array_splice( $copy['pages'][0]['sections'], 1, 0, array( $twin ) );
		$copy = Sites::clean( $copy, $new );
		$this->check( 'section:pr1@home#' . $name( $copy, 0, 2 ) === $link( $copy ) && $name( $copy, 0, 1 ) !== $name( $copy, 0, 2 ), 'A copy of a section takes the link away, or its name.' );

		$gone = $new;
		array_splice( $gone['pages'][0]['sections'], 1, 1 );
		$gone = Sites::clean( $gone, $new );
		$this->check( 'section:pr1@home' === $link( $gone ) && 'https://example.org/' === Library::address( $link( $gone ), array( 'links' => $links, 'here' => 'home' ) ), 'The link to a section that is gone does not lead to its page.' );
		$raw                                                         = $gone;
		$raw['pages'][0]['sections'][0]['data']['button_url'] = 'section:pr1';
		$this->check( 'section:pr1@home' === $link( Sites::clean( $raw, $new ) ), 'Where a section stood is forgotten.' );
		// A copy of the page has a section with the same id. It is not the one that was meant.
		$both            = $new;
		$both['pages'][] = array( 'id' => 'copy', 'slug' => 'copy', 'title' => 'Copy', 'home' => false ) + $both['pages'][0];
		$both            = Sites::clean( $both, $new );
		$this->check( 'section:pr1@home#prices-for-everybody' === $link( $both ), 'A copy of a page takes the link away.' );
		$less = $both;
		array_splice( $less['pages'][0]['sections'], 1, 1 );
		$less = Sites::clean( $less, $both );
		$this->check( 'section:pr1@home' === $link( $less ) && 'section:pr1@home' === $link( Sites::clean( $less, $less ) ), 'The link to a section that is gone leads to the copy of its page: ' . $link( $less ) );
		$this->check( in_array( 'gone', array_column( $places::lost( $less ), 'what' ), true ), 'The check does not find a link to a section that is gone when a copy of its page is there.' );
		$less['pages'][1]['sections'][] = $new['pages'][0]['sections'][1];
		$this->check( 0 === strpos( $link( Sites::clean( $less, $both ) ), 'section:pr1@more#' ), 'A link does not follow its section when a copy of its page is there.' );
		$wrong = $new;
		$wrong['pages'][0]['sections'][0]['data']['button_url'] = 'section:fa1@home';
		$this->check( 'section:fa1@more#faq' === $link( Sites::clean( $wrong, $new ) ), 'A link that names a wrong page is not set right.' );

		$back = Sites::clean( $new, $gone );
		$this->check( $link( $back ) === $link( $new ), 'An undo does not bring the link back.' );

		$lost = $places::lost( $gone );
		$this->check( in_array( 'gone', array_column( $lost, 'what' ), true ) && in_array( 'menu', array_column( $lost, 'section' ), true ) && ! $places::lost( $new ), 'The check does not find a link to a section that is gone, or finds a good one.' );
		$left = $gone;
		array_splice( $left['pages'], 0, 1 );
		$this->check( '#' === Library::address( 'section:pr1@home', array( 'links' => array( 'more' => 'x' ) ) ) && '' === Library::address( '', array() ), 'A link to a page that is gone leads somewhere.' );
		$rows = $menu::tree( array( array( 'id' => 'a', 'kind' => 'link', 'level' => 0, 'label' => 'Gone', 'url' => 'section:pr1@home' ) ), array(), array( 'links' => array(), 'facts' => array() ) );
		$this->check( ! $rows, 'Visitors see an entry of the menu that leads nowhere.' );

		// Typed by hand.
		$hand = $new;
		$hand['pages'][0]['sections'][0]['data']['button_url']  = '#nowhere';
		$hand['pages'][0]['sections'][0]['data']['button2_url'] = '#prices-for-everybody';
		$hand['pages'][0]['sections'][0]['data']['text']        = 'We are #1 and <a href="#lost">here</a>.';
		$hand['pages'][0]['sections'][0]['data']['title']       = '#hello';
		$hand = Sites::clean( $hand, $new );
		$this->check( array( '#lost', '#nowhere' ) === $this->sorted_list( array_column( $places::lost( $hand ), 'link' ) ), 'The check does not find what was typed wrong, or more than that: ' . wp_json_encode( $places::lost( $hand ) ) );
		$say = wp_json_encode( \Mantrio\Agent\Check::website( $hand ), JSON_UNESCAPED_SLASHES );
		$this->check( false !== strpos( $say, '#nowhere' ) && false === strpos( $say, 'nothing leads to it' ), 'An app does not hear about a link that leads nowhere.' );

		// A file, a copy of the website, an earlier version.
		$same = Sites::duplicate( $new );
		$this->check( ! is_wp_error( $same ) && $link( $same ) === $link( $new ) && $name( $same, 0, 1 ) === $name( $new, 0, 1 ), 'A copy of a website loses its links to sections.' );
		is_wp_error( $same ) || Sites::delete( $same['id'] );

		// A launch, and one more after it.
		Sites::write( $new );
		$record = array();
		foreach ( array( 'First', 'Second' ) as $title ) {
			$now = Sites::get( $new['id'] );
			$now['pages'][0]['sections'][1]['data']['title'] = $title;
			unset( $now['pages'][0]['sections'][1]['design']['anchor'] );
			Sites::save( $now['id'], $now, $now['rev'] );
			$answer = $this->rest( 'POST', '/sites/' . $new['id'] . '/launch', array( 'publish' => true ) );
			$job    = $this->finish();
			$this->check( 200 === $answer->get_status() && $job && 'done' === $job['status'], 'A website with links to sections does not launch.' );
			$record[] = $job ? $job['record'] : '';
			$live     = Sites::get( $new['id'] );
			$post     = get_post( $live['pages'][0]['post_id'] );
			$other    = get_post( $live['pages'][1]['post_id'] );
			$this->check( $post && false !== strpos( $post->post_content, 'id="prices-for-everybody"' ) && false !== strpos( $post->post_content, 'href="#prices-for-everybody"' ) && false !== strpos( $other->post_content, get_permalink( $post ) . '#prices-for-everybody-2' ), "After the launch \"$title\" a link to a section is wrong." );
			$this->check( ! \Mantrio\Builder\Composer::is_changed( $live['pages'][0] ), 'The launched page counts as changed.' );

			$kept = get_option( \Mantrio\Builder\Frame::OPTION )['sites'][ $new['id'] ];
			$this->check( $link( $live ) === $kept['menu'][1]['url'] && $places::in_header( $kept ), 'The menu visitors see does not lead to the section.' );
			$draw = new ReflectionMethod( \Mantrio\Builder\Frame::class, 'draw' );
			$draw->setAccessible( true );
			$html = $draw->invoke( null, $kept );
			$this->check( false !== strpos( $html['header'], 'href="' . get_permalink( $post ) . '#prices-for-everybody">The price</a>' ) && ! empty( $html['places'] ), 'The menu visitors see is drawn without its place, or does not close on phones.' );
		}
		foreach ( array_reverse( array_filter( $record ) ) as $id ) {
			$this->rest( 'POST', '/undo', array( 'record' => $id ) );
			$this->finish();
			History::remove( $id );
		}
		Sites::delete( $new['id'] );

		// One page.
		$one = array(
			'title'     => 'Smoke one',
			'auto_menu' => true,
			'pages'     => array(
				array(
					'id'       => 'home',
					'title'    => 'Home',
					'home'     => true,
					'menu'     => true,
					'sections' => array(
						$part( 'a1', 'hero-split', array( 'title' => 'Hello' ) ),
						$part( 'a2', 'services-cards', array( 'title' => 'What we do' ) ),
						$part( 'a3', 'services-list', array( 'title' => 'And more' ) ),
						$part( 'a4', 'pricing-cards', array( 'title' => 'A long sentence about what it costs to work with us', 'eyebrow' => 'Prices' ) ),
						$part( 'a5', 'faq-list', array( 'title' => 'Questions' ), array( 'hide' => array( 'desktop', 'tablet', 'mobile' ) ) ),
						$part( 'a6', 'contact-form', array( 'title' => 'Write to us' ) ),
					),
				),
			),
		);
		$site = Sites::clean( $one );
		$rows = $menu::suggest( $site );
		$this->check( array( 'What we do', 'Prices', 'Write to us' ) === array_column( $rows, 'label' ) && 'section:a4@home#a-long-sentence-about-what-it-costs-to' === $rows[1]['url'], 'The menu of one page is not made from its sections: ' . wp_json_encode( $rows ) );
		$this->check( array() === $site['menu'] && true === $site['pages'][0]['menu'], 'The menu that makes itself is stored as one the owner has arranged.' );
		$both = $menu::arranged( $site );
		$this->check( $rows === $both['menu'] && ! $both['pages'][0]['menu'] && $rows === $menu::clean( $rows ), 'The menu of one page cannot be arranged.' );
		$this->check( $site === $menu::arranged( array( 'menu' => $rows ) + $site ) || $rows === $menu::arranged( array( 'menu' => $rows ) + $site )['menu'], 'A menu somebody has arranged is made again.' );

		$old = Sites::clean( array_diff_key( $one, array( 'auto_menu' => 1 ) ) );
		$this->check( ! isset( $old['auto_menu'] ) && $old === $menu::arranged( $old ) && '' === $name( $old, 0, 1 ), 'A website from before gets a menu by itself.' );
		$two            = $one;
		$two['pages'][] = array( 'id' => 'two', 'title' => 'Two', 'menu' => true, 'sections' => array() );
		$this->check( ! $menu::suggest( Sites::clean( $two ) ), 'A website with two pages gets the menu of one page.' );
		$this->check( ! isset( Sites::clean( array( 'scope' => 'page' ) + $one )['auto_menu'] ), 'A single page gets a menu.' );

		$sent = $this->rest( 'POST', '/menu', array( 'site' => $one ) )->get_data();
		$this->check( isset( $sent['rows'] ) && $rows === $sent['rows'], 'The studio does not get the menu of one page.' );
		$draw = $this->rest( 'POST', '/render', array( 'site' => $one, 'sections' => array( 'header' ), 'page' => 'home' ) )->get_data();
		$this->check( 1 === substr_count( $draw['html']['header'], '>What we do</a>' ) && false === strpos( $draw['html']['header'], '>Home</a>' ), 'The studio does not show the menu of one page.' );
		$made = $this->rest( 'POST', '/sites', array( 'title' => 'Smoke new' ) )->get_data();
		$this->check( ! empty( $made['site']['auto_menu'] ), 'A new website does not make its menu.' );
		empty( $made['site']['id'] ) || Sites::delete( $made['site']['id'] );

		return 'links to sections, and the menu of one page';
	}

	private function sorted_list( $list ) {
		sort( $list );

		return $list;
	}

	/*
	 * Size of titles and place of texts on tablets and phones.
	 */

	private function screens() {
		$section = Library::get( 'hero-split' );
		$words   = array( 'title' => 'Title', 'text' => 'Text', 'button' => 'Go' );
		$input   = array( 't' => array( 'titles' => 20, 'align' => 'center' ), 'm' => array( 'titles' => 80, 'align' => 'left' ) );
		$design  = Library::clean_design( $input, $section );
		$this->check( array( 'titles' => 60, 'align' => 'center' ) === $design['t'] && array( 'titles' => 80, 'align' => 'left' ) === $design['m'], 'Titles and texts of small screens are not kept, or not within their limits.' );
		$this->check( ! isset( Library::clean_design( array( 'm' => array( 'align' => 'x', 'titles' => 'x' ) ), $section )['m'] ), 'A wrong value for a phone is kept.' );

		$html = Library::render( 'hero-split', $words, $input );
		$css  = Classes::css( $html );
		$this->check( 2 === substr_count( $html, 'mantrio-m-fs-30-432-54' ) && false !== strpos( $html, '"fontSize":"clamp(38px,5.4vw,68px)"' ), 'The title has no size of its own for the phone, or loses the one for the computer.' );
		$this->check( false !== strpos( $css, '.mantrio-m-fs-30-432-54{font-size:clamp(30px,4.32vw,54px)!important}' ), 'The size for the phone has no rule.' );
		$this->check( strpos( $css, 'max-width:1024px' ) < strpos( $css, 'max-width:600px' ) && false !== strpos( $css, '.mantrio-t-tx-center ' ) && false !== strpos( $css, '.mantrio-m-tx-left ' ), 'The place of texts on small screens has no rule.' );
		$this->check( false === strpos( Library::render( 'hero-split', $words, array( 'titles' => 80, 'align' => 'center' ) ), 'mantrio-m-' ), 'A section without values for small screens has some.' );

		// What was chosen for one part counts more than what the section says.
		$free = array( 'boxes' => array( array( 'pieces' => array( array( 'kind' => 'title', 'text' => 'One', 'look' => array( 'align' => 'right', 'm' => array( 'size' => 33 ) ) ), array( 'kind' => 'title', 'text' => 'Two' ) ) ) ) );
		$html = Library::render( 'free', $free, array( 'm' => array( 'titles' => 80, 'align' => 'center' ) ) );
		preg_match_all( '/<h\d class="([^"]*)"[^>]*>(One|Two)/', $html, $found );
		$own = array_combine( $found[2], $found[1] );
		$this->check( isset( $own['One'], $own['Two'] ) && 1 === substr_count( $own['One'], 'mantrio-m-fs-' ) && false !== strpos( $own['One'], 'mantrio-m-fs-33' ) && false !== strpos( $own['One'], 'mantrio-keeps' ), 'The section overrules what a part has for itself on a phone.' );
		$this->check( isset( $own['Two'] ) && false !== strpos( $own['Two'], 'mantrio-m-fs-' ) && false === strpos( $own['Two'], 'mantrio-keeps' ), 'A part without a choice does not follow its section on a phone.' );

		return 'size and place';
	}

	/*
	 * Videos that load after a click.
	 */

	private function films() {
		$id = 'dQw4w9WgXcQ';
		foreach ( array(
			"https://www.youtube.com/watch?v=$id"           => "youtube-nocookie.com/embed/$id?",
			"https://youtu.be/$id?t=1m30s"                  => 'start=90',
			"https://www.youtube.com/shorts/$id"            => "youtube-nocookie.com/embed/$id?",
			'https://www.youtube.com/playlist?list=PL12345' => 'embed/videoseries?',
			'https://vimeo.com/76979871/8272103f6e'         => 'h=8272103f6e',
			'https://vimeo.com/channels/staff/76979871'     => 'player.vimeo.com/video/76979871?',
			'https://example.org/watch?v=' . $id            => '',
			'https://www.youtube.com/@somebody'             => '',
		) as $url => $part ) {
			$film = \Mantrio\Blocks\Extra::film( $url );
			$this->check( $part ? $film && false !== strpos( $film[1], $part ) : null === $film, "The player for $url is wrong." );
		}

		$free = Library::get( 'free' );
		$draw = static function ( $piece ) use ( $free ) {
			return Library::render( 'free', array( 'boxes' => array( array( 'pieces' => array( $piece ) ) ) ) );
		};
		$film = array( 'kind' => 'video', 'video' => "https://youtu.be/$id", 'filmname' => 'Our day', 'still' => 'corner', 'still_at' => '30 20' );
		$html = $draw( $film );
		$this->check( false !== strpos( $html, '<!-- wp:mantrio/video {' ) && false !== strpos( $html, '<!-- wp:image {' ) && false !== strpos( $html, '<p><a href="https://youtu.be/' . $id . '">Our day</a></p>' ), 'A new video does not wait for a click, or leaves nothing without the plugin.' );
		$this->check( false !== strpos( $draw( $film + array( 'look' => array() ) ), '<!-- wp:embed {' ), 'A video that was saved before changes its player.' );
		$again = Library::clean_data( array( 'boxes' => array( array( 'pieces' => array( $film ) ) ) ), $free['fields'] );
		$this->check( true === $again['boxes'][0]['pieces'][0]['ondemand'] && Library::clean_data( $again, $free['fields'] ) === $again, 'A new video changes when it is saved again.' );

		$page = do_blocks( $html );
		$this->check( preg_match( '~<details><summary class="has-photo mantrio-at-30-20"><img [^>]*alt=""~', $page ) && preg_match( '~<iframe loading="lazy"[^>]*title="Video: Our day"|<iframe loading="lazy"[^>]* title="[^"]*Our day"~', $page ) && false === strpos( $page, ' open' ), 'The film is not in a closed box with its photo.' );
		$this->check( false === strpos( $page, 'ytimg.com' ) && false === strpos( $page, 'www.youtube.com' ), 'The page asks YouTube for something before the click.' );
		$this->check( false !== strpos( do_blocks( $draw( array( 'still' => '' ) + $film ) ), 'class="is-plain"' ), 'A film without a photo has no plain ground.' );
		$bad = new \WP_HTML_Tag_Processor( do_blocks( '<!-- wp:mantrio/video {"url":"https://youtu.be/' . $id . '"} --><img src="https://example.org/a.jpg" onerror="x()" alt="a > b"><!-- /wp:mantrio/video -->' ) );
		$this->check( $bad->next_tag( 'img' ) && null === $bad->get_attribute( 'onerror' ) && $bad->next_tag( 'iframe' ), 'A picture in front of a film can carry a script.' );
		$this->check( false === \Mantrio\Move\Html::film( "https://youtu.be/$id" )[0]['ondemand'], 'A page that moves changes its player.' );

		return 'addresses, new and old ones, photo, nothing before the click';
	}

	/*
	 * Websites as files.
	 */

	/**
	 * Reviews from customers: from the form into a draft as they were written, and out again.
	 */
	private function reviews() {
		$ask     = \Mantrio\Forms\Questions::class;
		$reviews = \Mantrio\Forms\Reviews::class;
		$posts   = array();
		$sites   = array();

		// The form.
		$start = $ask::starts()['review'];
		$kinds = array_column( $start['fields'], 'kind' );
		$this->check( array( 'rating', 'longtext', 'person', 'mail', 'publish' ) === $kinds && ! $start['fields'][4]['need'], 'Reviews: the ready form asks for something else, or people have to allow that it is shown.' );
		$html = do_blocks( \Mantrio\Forms\Form::markup( array( 'name' => 'Smoke review', 'fields' => $start['fields'], 'button' => 'Send' ), 'a@example.org' ) );
		$this->check( 5 === preg_match_all( '/<input[^>]*type="radio"[^>]*value="[1-5]"/', $html ) && preg_match( '/<fieldset[^>]*>\s*<legend/', $html ) && 5 === preg_match_all( '/<span>[1-5] stars?</', $html ), 'Reviews: the stars are not five choices with names.' );
		$this->check( ! preg_match( '/<input[^>]*type="(radio|checkbox)"[^>]* checked/', $html ), 'Reviews: something is chosen before the visitor chooses.' );
		foreach ( array( '0', '6', '5 ', 'x', array( '5' ), '' ) as $bad ) {
			$got = $ask::check( $start['fields'][0], $bad );
			$this->check( '5 ' === $bad ? '5' === $got[0] : '' === $got[0] && '' !== $got[1], 'Reviews: a wrong number of stars is taken: ' . wp_json_encode( $bad ) );
		}

		$words   = "Great <b>work</b> & {phone}\n[gallery] \"really\" \\ good";
		$message = static function ( $text, $may = 'yes', $stars = '4' ) use ( &$posts ) {
			$answers = array();
			foreach ( array( 'rating' => $stars, 'longtext' => $text, 'person' => "Zoe O'Neil {name}", 'mail' => 'zoe-smoke@example.org', 'publish' => $may ) as $kind => $value ) {
				$answers[] = array( 'label' => $kind, 'kind' => $kind, 'value' => $value );
			}
			$id      = wp_insert_post( wp_slash( array( 'post_type' => \Mantrio\Forms\Messages::TYPE, 'post_status' => 'publish', 'post_title' => 'Zoe', 'post_date' => '2026-03-04 10:00:00', 'meta_input' => array( '_email' => 'zoe-smoke@example.org', '_answers' => $answers ) ) ) );
			$posts[] = $id;

			return $id;
		};
		$status = static function ( $answer ) {
			return is_wp_error( $answer ) ? $answer->get_error_code() : $answer;
		};

		// A website with old reviews: typed by the owner, and the examples.
		$rows = array( array( 'text' => 'Typed by hand.', 'name' => 'Old customer' ), array( 'text' => Library::get( 'testimonials-cards' )['fields']['items']['default'][0]['text'], 'name' => 'x' ) );
		$site = Sites::create(
			array(
				'title' => 'Smoke reviews',
				'pages' => array(
					array( 'title' => 'Home', 'sections' => array( array( 'section' => 'testimonials-cards', 'data' => array( 'title' => 'Voices', 'items' => $rows ), 'sample' => true ) ) ),
					array( 'title' => 'Other', 'sections' => array() ),
				),
			)
		);
		$id      = $site['id'];
		$sites[] = $id;
		$home    = $site['pages'][0]['id'];
		$other   = $site['pages'][1]['id'];
		$box     = $site['pages'][0]['sections'][0]['id'];
		$before  = Library::render( 'testimonials-cards', $site['pages'][0]['sections'][0]['data'], array(), array( 'facts' => Sites::facts( $site ) ) );
		$this->check( false === strpos( $before, '★' ) && false === strpos( $before, 'mantrio-review-' ) && false === strpos( $before, 'Google' ), 'Reviews: a section from before has got stars, marks or a button.' );

		// Without the tick, without words and from the bin nothing gets on a website.
		foreach ( array( $message( 'Secret', '' ), $message( '' ), $message( 'Bin' ), $message( 'Stopped' ) ) as $i => $no ) {
			2 === $i && wp_trash_post( $no );
			3 === $i && update_post_meta( $no, $reviews::NO, 1 );
			$this->check( 'no_review' === $status( $reviews::show( $no, $id, $home, $box ) ), "Reviews: number $i is shown although it must not." );
		}
		$this->check( Sites::get( $id ) === $site, 'Reviews: a refused review has changed the website.' );

		// Word by word, in front, and the examples go.
		$zoe   = $message( $words );
		$count = (int) $GLOBALS['wpdb']->get_var( "SELECT COUNT(*) FROM {$GLOBALS['wpdb']->posts}" ); // phpcs:ignore WordPress.DB
		$answer = $this->rest( 'POST', '/reviews/' . $zoe, array( 'site' => $id, 'page' => $home, 'section' => $box ) );
		$this->check( 200 === $answer->get_status(), 'Reviews: the screen cannot put one on a website.' );
		$now   = Sites::get( $id );
		$items = $now['pages'][0]['sections'][0]['data']['items'];
		$key   = (string) get_post_meta( $zoe, $reviews::KEY, true );
		$this->check( 2 === count( $items ) && $key === $items[0]['review'] && 'Typed by hand.' === $items[1]['text'] && empty( $items[1]['review'] ), 'Reviews: the review does not stand before the others, or an example is left.' );
		$this->check( '4' === $items[0]['stars'] && '2026-03-04' === $items[0]['date'], 'Reviews: stars or date are lost.' );
		$this->check( $count === (int) $GLOBALS['wpdb']->get_var( "SELECT COUNT(*) FROM {$GLOBALS['wpdb']->posts}" ) && 'draft' === $now['status'], 'Reviews: something was made or published.' ); // phpcs:ignore WordPress.DB

		$facts = array( 'phone' => '999-fact', 'name' => 'Fact name' ) + Sites::facts( $now );
		$drawn = Library::render( 'testimonials-cards', $now['pages'][0]['sections'][0]['data'], array(), array( 'facts' => $facts ) );
		$seen  = html_entity_decode( wp_strip_all_tags( str_replace( '<br>', "\n", do_shortcode( do_blocks( $drawn ) ) ) ), ENT_QUOTES, 'UTF-8' );
		$this->check( false !== strpos( $seen, $words ) && false !== strpos( $seen, "Zoe O'Neil {name}" ), 'Reviews: the words are not the ones the customer wrote: ' . $seen );
		$this->check( false !== strpos( $drawn, '★★★★☆' ) && false !== strpos( $drawn, 'mantrio-review-' . $key ), 'Reviews: stars or mark are missing on the page.' );
		$this->check( ! preg_match( '/aggregateRating|reviewRating|itemprop|ld\+json/i', do_blocks( $drawn ) ), 'Reviews: there are stars for search engines.' );

		$this->check( 'twice' === $status( $reviews::show( $zoe, $id, $home, $box ) ), 'Reviews: the same one stands twice in a section.' );
		$this->check( 'no_section' === $status( $reviews::show( $zoe, $id, $home, 'nosuch' ) ), 'Reviews: a section that is not there is taken.' );
		$most = Library::get( 'testimonials-cards' )['fields']['items']['max'];
		$full = Sites::get( $id );
		$full['pages'][0]['sections'][0]['data']['items'] = array_pad( $items, $most, $items[1] );
		Sites::save( $id, $full, $full['rev'] );
		$anna = $message( 'Another one' );
		$this->check( 'full' === $status( $reviews::show( $anna, $id, $home, $box ) ) && $most === count( Sites::get( $id )['pages'][0]['sections'][0]['data']['items'] ), 'Reviews: one is pushed out of a full section.' );

		// A section of its own.
		$this->check( true === $reviews::show( $anna, $id, $other, '' ), 'Reviews: no new section.' );
		$fresh = Sites::get( $id )['pages'][1]['sections'];
		$this->check( 1 === count( $fresh ) && 'Another one' === $fresh[0]['data']['items'][0]['text'] && empty( $fresh[0]['sample'] ), 'Reviews: the new section is wrong.' );

		// The Google button.
		$data = $now['pages'][0]['sections'][0]['data'];
		foreach ( array( 'testimonials-cards', 'testimonials-large', 'testimonials-slider' ) as $slug ) {
			$fields = Library::get( $slug )['fields'];
			$html   = Library::render( $slug, Library::clean_data( array( 'google' => 'https://g.page/smoke' ) + $data, $fields ), array(), array( 'facts' => $facts ) );
			$this->check( false !== strpos( $html, 'href="https://g.page/smoke"' ), "Reviews: $slug has no button to Google." );
			$this->check( false === strpos( wp_json_encode( Library::clean_data( array( 'google' => 'javascript:alert(1)' ) + $data, $fields ) ), 'javascript' ), "Reviews: $slug takes a script as an address." );
		}

		// No app and no AI writes them.
		foreach ( \Mantrio\Agent\Tools::all() as $name => $tool ) {
			$this->check( ! preg_match( '/_review_key|review_from|show_review/', $name . wp_json_encode( $tool ) ), "Reviews: the tool $name reaches messages." );
		}
		$item  = Sites::get( $id )['pages'][0]['sections'][0];
		$notes = array();
		$new   = \Mantrio\Agent\Content::entry( Sites::get( $id ), $item, array( 'do' => 'change', 'entry' => 1, 'content' => array( 'text' => 'Best ever', 'name' => 'Somebody', 'role' => 'Michelin inspector', 'face' => 'smoke', 'stars' => '5', 'review' => str_repeat( 'a', 16 ) ) ), $notes );
		$this->check( is_array( $new ) && $new['data']['items'][0] === $item['data']['items'][0] && $notes, 'Reviews: an app can change the words of a customer.' );
		$new = \Mantrio\Agent\Content::entry( Sites::get( $id ), array( 'data' => array( 'items' => array( $items[1] ) ) + $item['data'] ) + $item, array( 'do' => 'add', 'content' => array( 'text' => 'Invented', 'name' => 'Nobody', 'stars' => '5', 'review' => $key ) ), $notes );
		$this->check( is_array( $new ) && ! array_filter( array_column( $new['data']['items'], 'review' ) ) && $new['sample'], 'Reviews: an app can call its own words a review from the messages.' );
		$ai    = $item['data'];
		$ai['items'][0]['text']   = 'Rewritten';
		$ai['items'][0]['role']   = 'Michelin inspector';
		$ai['items'][0]['face']   = 'smoke';
		$ai['items'][1]['review'] = str_repeat( 'b', 16 );
		$kept  = \Mantrio\Patterns\Review::keep( $ai, $item['data'] );
		$this->check( $kept['items'][0] === $item['data']['items'][0] && ! wp_list_filter( $kept['items'], array( 'review' => str_repeat( 'b', 16 ) ) ), 'Reviews: what an AI makes of one is not put back.' );
		\Mantrio\Agent\Journal::change(
			$id,
			'replace_text',
			static function ( $site ) {
				$site['pages'][1]['sections'][0]['data']['items'][0]['text'] = 'Rewritten';

				return array( $site, 'x', array() );
			}
		);
		$this->check( 'Another one' === Sites::get( $id )['pages'][1]['sections'][0]['data']['items'][0]['text'], 'Reviews: a tool that changes texts everywhere changes the words of a customer.' );

		do_action( 'application_password_did_authenticate' );
		$this->check( 403 === $this->rest( 'POST', '/reviews/' . $zoe, array( 'site' => $id, 'page' => $other ) )->get_status(), 'Reviews: a program with an application password can show one.' );
		unset( $GLOBALS['wp_actions']['application_password_did_authenticate'] );

		// Live pages are found by the mark, also when the draft is another one by now.
		$live    = wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Smoke live', 'post_content' => $drawn ) ) );
		$posts[] = $live;
		$where   = $reviews::where( $key, true );
		$this->check( array( 'Smoke live' ) === array_column( $where['live'], 'title' ) && array( $id ) === array_column( $where['drafts'], 'site' ), 'Reviews: the screen does not know where one stands.' );
		$one = $this->rest( 'GET', '/messages/' . $zoe )->get_data()['message']['review'];
		$this->check( $one['can'] && '' === $one['why'] && $where['live'] === $one['live'], 'Reviews: the message does not say where its review stands.' );

		// An app has read the words and puts them elsewhere, without the key.
		$site = Sites::get( $id );
		$site['pages'][0]['sections'][] = array( 'section' => 'testimonials-large', 'data' => array( 'items' => array( array( 'text' => $items[0]['text'], 'name' => strtoupper( $items[0]['name'] ) ), array( 'text' => $items[0]['text'], 'name' => 'Somebody else' ) ) ) );
		$site['pages'][1]['sections'][] = array( 'section' => 'testimonials-slider', 'data' => array( 'items' => array( array( 'text' => $items[0]['text'], 'name' => $items[0]['name'] ) ) ) );
		Sites::save( $id, $site, $site['rev'] );
		$this->check( array( 'Home', 'Other' ) === array_column( $reviews::where( $key, true )['drafts'], 'page' ), 'Reviews: copies of one are not listed.' );
		$plain   = wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Smoke copy', 'post_content' => str_replace( 'mantrio-review-' . $key, '', $drawn ) ) ) );
		$posts[] = $plain;
		$this->check( array( 'Smoke live', 'Smoke copy' ) === array_column( $reviews::everywhere( $key )['live'], 'title' ), 'Reviews: a live copy without a mark is not listed.' );
		wp_delete_post( $plain, true );
		$open = Sites::get( $id );

		// Withdrawn: out of every draft and every copy, and never back.
		\Mantrio\Builder\Versions::add( Sites::get( $id ), 'hand', 'Smoke' );
		\Mantrio\Builder\Drafts::put( Sites::get( $id ), Sites::get( $id )['rev'], 'smoke' );
		$left = static function () use ( $id, $key ) {
			global $wpdb;
			wp_cache_flush();

			return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $wpdb->options WHERE option_name LIKE 'mantrio%%' AND option_name NOT LIKE %s AND option_value LIKE %s", 'mantrio_reviews_%', '%' . $key . '%' ) ); // phpcs:ignore WordPress.DB
		};
		$had  = $left();
		$old  = static function () use ( $id, $key ) {
			return count(
				array_filter(
					\Mantrio\Builder\Versions::all( $id ),
					static function ( $row ) use ( $id, $key ) {
						return false !== strpos( wp_json_encode( \Mantrio\Builder\Versions::get( $id, $row['id'] ) ), $key );
					}
				)
			);
		};
		$this->check( $old() > 0, 'Reviews: the test has no earlier version with one.' );
		$back = $this->rest( 'POST', '/reviews', array( 'do' => 'out', 'key' => $key, 'no' => 1 ) )->get_data();
		$this->check( $had >= 2 && 0 === $left() + $old(), 'Reviews: a withdrawn one is still kept in ' . $left() . ' of ' . $had . ' places.' );
		$this->check( ! $back['where']['drafts'] && 1 === count( $back['where']['live'] ), 'Reviews: the answer hides that visitors still see it.' );
		$this->check( 'no_review' === $status( $reviews::show( $zoe, $id, $home, $box ) ), 'Reviews: a withdrawn one can be shown again.' );
		$json = wp_json_encode( Sites::get( $id ) );
		$this->check( 1 === substr_count( $json, 'Great &lt;b&gt;' ) && false !== strpos( $json, 'Somebody else' ) && 1 === count( Sites::get( $id )['pages'][1]['sections'] ), 'Reviews: a copy without a key stays, or a review of somebody else goes.' );
		$this->check( Sites::get( $id )['rev'] === \Mantrio\Builder\Drafts::get( $id, 'smoke' )['rev'], 'Reviews: unsaved changes cannot be saved any more.' );
		$this->check( $before && 'Typed by hand.' === Sites::get( $id )['pages'][0]['sections'][0]['data']['items'][0]['text'], 'Reviews: other reviews went with it.' );

		// An older copy of the website does not bring it back: an open window, a file, a kept section, a launch.
		$answer = $this->rest( 'PUT', '/sites/' . $id, array( 'site' => $open, 'rev' => Sites::get( $id )['rev'] ) )->get_data();
		$this->check( ! empty( $answer['withdrawn'] ), 'Reviews: the open window does not hear that one was taken back.' );
		$again = Sites::save( $id, $open, Sites::get( $id )['rev'] );
		$this->check( is_array( $again ) && false === strpos( wp_json_encode( $again ), $key ) && false !== strpos( wp_json_encode( $again ), 'Another one' ), 'Reviews: a withdrawn one comes back from an open window, or others are lost.' );
		$this->check( 1 === substr_count( wp_json_encode( Sites::get( $id ) ), 'Great &lt;b&gt;' ), 'Reviews: a copy without a key comes back from an open window.' );
		Sites::draft( $id, $open, $again['rev'], 'smoke' );
		$this->check( false === strpos( wp_json_encode( \Mantrio\Builder\Drafts::get( $id, 'smoke' ) ), $key ), 'Reviews: a withdrawn one comes back in unsaved changes.' );
		$copy    = Sites::create( $open );
		$sites[] = $copy['id'];
		$this->check( false === strpos( wp_json_encode( $copy ), $key ), 'Reviews: a withdrawn one comes back with a file.' );
		$html = \Mantrio\Builder\Composer::content( $open, $open['pages'][0], array() );
		$this->check( false === strpos( $html, $key ) && false !== strpos( $html, 'Typed by hand.' ), 'Reviews: a withdrawn one is launched.' );
		\Mantrio\Builder\Saved::add( $open['pages'][0]['sections'] );
		$this->check( false === strpos( wp_json_encode( \Mantrio\Builder\Saved::all() ), $key ), 'Reviews: a withdrawn one is kept as a section.' );
		$queries = $GLOBALS['wpdb']->num_queries;
		wp_cache_delete( 'mantrio_reviews_out', 'options' );
		$reviews::clean( $open );
		$this->check( $GLOBALS['wpdb']->num_queries - $queries <= 1, 'Reviews: saving a website asks the database too often.' );

		// The privacy tools say what still stands, and the owner gets a note.
		$second = (string) get_post_meta( $anna, $reviews::KEY, true );
		$told   = \Mantrio\Forms\Messages::erase( 'zoe-smoke@example.org' );
		$this->check( $told['items_retained'] && 2 === count( $told['messages'] ) && false !== strpos( implode( ' ', $told['messages'] ), 'Smoke live' ) && false !== strpos( implode( ' ', $told['messages'] ), 'Smoke reviews' ), 'Reviews: erasing says nothing about what stands on the website: ' . wp_json_encode( $told ) );
		$now  = Sites::get( $id );
		$now  = Sites::save( $id, $now, $now['rev'] );
		$this->check( false !== strpos( wp_json_encode( $now ), $second ), 'Reviews: one whose message is gone does not stay, although nobody has taken it out.' );
		$gone = array_column( $this->rest( 'GET', '/messages' )->get_data()['gone'], 'key' );
		$this->check( in_array( $second, $gone, true ) && in_array( $key, $gone, true ), 'Reviews: nobody hears that the message of a review is gone.' );
		$this->check( false === strpos( wp_json_encode( array( get_option( 'mantrio_reviews_gone' ), get_option( 'mantrio_reviews_out' ) ) ), 'Zoe' ), 'Reviews: the note keeps a name.' );
		$this->rest( 'POST', '/reviews', array( 'do' => 'out', 'key' => $second ) );
		$this->check( ! Sites::get( $id )['pages'][1]['sections'], 'Reviews: a title over nothing is left.' );
		$gone = array_column( $this->rest( 'POST', '/reviews', array( 'do' => 'keep', 'key' => $key ) )->get_data()['gone'], 'key' );
		$this->check( ! array_intersect( array( $key, $second ), $gone ), 'Reviews: the note does not go.' );

		// The link for customers.
		$form    = wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Smoke ask', 'post_content' => \Mantrio\Forms\Form::markup( array( 'name' => 'Smoke review', 'fields' => $start['fields'], 'button' => 'Send' ), 'a@example.org' ) ) ) );
		$posts[] = $form;
		$link    = $this->rest( 'GET', '/reviews/ask' )->get_data();
		$page    = current( wp_list_filter( $link['pages'], array( 'title' => 'Smoke ask' ) ) );
		$this->check( $page && 0 === strpos( $page['url'], get_permalink( $form ) . '#' ) && 1 === substr_count( $link['text'], 'LINK' ), 'Reviews: there is no link to send to customers.' );
		$this->check( $page && '#mantrio-form-1' === strrchr( $page['url'], '#' ), 'Reviews: the link does not lead to the form.' );

		foreach ( $posts as $post ) {
			wp_delete_post( $post, true );
		}
		foreach ( $sites as $one ) {
			Sites::delete( $one );
		}

		return 'form, draft, live, apps, withdrawn';
	}

	private function files() {
		// phpcs:disable WordPress.WP.AlternativeFunctions -- Files in a folder of the test.
		$make  = \Mantrio\Carry\Save::class;
		$open  = \Mantrio\Carry\Open::class;
		$room  = \Mantrio\Carry\Room::class;
		$home  = untrailingslashit( wp_upload_dir( null, false )['basedir'] ) . '/mantrio/';
		$temp  = trailingslashit( get_temp_dir() ) . 'mantrio-smoke-' . strtolower( wp_generate_password( 8, false ) );
		$new   = array();
		$sites = array();
		$lists = array();
		wp_mkdir_p( $temp );

		// Whatever goes wrong here: only photos of this test may go.
		$first = (int) $GLOBALS['wpdb']->get_var( "SELECT MAX(ID) FROM {$GLOBALS['wpdb']->posts}" );
		$drop  = static function ( $ids ) use ( $first ) {
			foreach ( $ids as $id ) {
				if ( (int) $id > $first ) {
					wp_delete_attachment( (int) $id, true );
				}
			}
		};

		$photo = static function ( $name, $alt ) use ( $temp, &$new ) {
			$image = imagecreatetruecolor( 600, 400 );
			imagefill( $image, 0, 0, imagecolorallocate( $image, wp_rand( 0, 255 ), wp_rand( 0, 255 ), wp_rand( 0, 255 ) ) );
			imagestring( $image, 5, 20, 20, $name . wp_generate_password( 12, false ), imagecolorallocate( $image, 255, 255, 255 ) );
			imagejpeg( $image, "$temp/$name.jpg" );
			$id = media_handle_sideload( array( 'name' => "$name.jpg", 'tmp_name' => "$temp/$name.jpg" ), 0, null, array( 'post_title' => $name ) );
			update_post_meta( $id, '_wp_attachment_image_alt', $alt );
			$new[] = $id;

			return $id;
		};
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		// Nothing of a file may be left out of this: a new field of a website has to come along, too.
		$a     = $photo( 'smoke-carry-a', 'A "red" bowl & a spoon' );
		$b     = $photo( 'smoke-carry-b', 'Two' );
		$c     = $photo( 'smoke-carry-c', '' );
		$input = array(
			'title'    => 'Smoke “file” & more',
			'language' => 'de',
			'brief'    => 'Only for the AI',
			'facts'    => array( 'name' => 'Smoke', 'phone' => '+49 1', 'email' => 'a@example.org', 'address' => "Road 1\nTown", 'hours' => 'Mon-Fri 9-17', 'opening' => array( 'days' => array( 'mon' => array( array( '09:00', '17:00' ) ) ) ) ),
			'bar'      => array( 'on' => true, 'buttons' => array( array( 'kind' => 'whatsapp', 'label' => 'Chat', 'number' => '+49 2' ), array( 'kind' => 'link', 'label' => 'Book', 'url' => 'page:contact' ) ) ),
			'styles'   => array( 'colors' => array( 'primary' => '#a3271c' ), 'font_heading' => 'lora', 'text_line' => 1.7, 'palette' => array( array( 'id' => 'c1', 'name' => 'Sea', 'color' => '#0b6e88' ) ), 'boxes' => array( array( 'id' => 'b1', 'name' => 'Card', 'look' => array( 'pad' => 30 ) ) ), 'css' => '.smoke{color:red}' ),
			'header'   => array( 'section' => 'top-bar', 'data' => array( 'logo' => $c, 'button' => 'Go', 'button_url' => 'page:contact' ) ),
			'parts'    => array( array( 'key' => 'slim', 'id' => 'footer', 'name' => 'Slim', 'section' => 'bottom-simple', 'data' => array( 'line' => 'Smoke' ) ) ),
			'areas'    => array( 'posts' => array( 'footer' => 'slim' ) ),
			'menu'     => array( array( 'id' => 'm1', 'kind' => 'page', 'page' => 'home', 'level' => 0, 'photo' => $b, 'wide' => true, 'promo' => 'New' ), array( 'id' => 'm2', 'kind' => 'link', 'level' => 1, 'label' => 'Out', 'url' => 'https://example.org/', 'note' => 'Far away' ) ),
			'announce' => array( 'section' => 'notice-bar', 'data' => array( 'text' => 'Closed on Monday' ) ),
			'pages'    => array(
				array(
					'id'       => 'home',
					'title'    => 'Home',
					'home'     => true,
					'menu'     => true,
					'seo'      => array( 'title' => 'T', 'description' => 'D', 'hide' => true, 'image' => $b ),
					'sections' => array(
						array( 'id' => 's1', 'section' => 'hero-split', 'data' => array( 'title' => 'Hello <em>you</em>', 'text' => 'Zürich, नेपाल, عربي', 'photo' => $a, 'photo_at' => '30 20' ), 'design' => array( 'tone' => 'dark', 'space' => 'large', 'bg' => array( 'kind' => 'photo', 'photo' => $b, 'x' => 20 ), 'anchor' => 'top', 'when' => array( 'from' => '2030-01-01' ), 'm' => array( 'titles' => 80 ) ), 'twin' => 'abc' ),
						array( 'id' => 's2', 'section' => 'free', 'data' => array( 'boxes' => array( array( 'pieces' => array( array( 'kind' => 'photo', 'photo' => $a ), array( 'kind' => 'gallery', 'photos' => array( array( 'photo' => $b, 'photo_at' => '10 90' ) ) ), array( 'kind' => 'photo', 'photo' => 'bowls' ) ), 'look' => array( 'photo' => $b, 'span' => 5, 'as' => 'b1' ) ) ) ) ),
					),
				),
				array( 'id' => 'contact', 'title' => 'Contact', 'footer' => 'slim', 'language' => 'ar', 'sections' => array( array( 'id' => 's3', 'section' => 'contact-form', 'sample' => true, 'data' => array( 'title' => 'Write', 'mailto' => 'secret@example.org', 'pro_smoke' => 'kept', 'fields' => array( array( 'kind' => 'mail', 'label' => 'Email', 'need' => true ) ) ) ) ) ),
			),
		);
		$site    = Sites::create( $input );
		$sites[] = $site['id'];

		// As it is, without what belongs to this site alone.
		$plain = static function ( $site, $map = array() ) {
			$site = array_diff_key( $site, array_flip( \Mantrio\Carry\Save::HERE_SITE ) );
			foreach ( $site['pages'] as $i => $page ) {
				$site['pages'][ $i ] = array_diff_key( $page, array_flip( \Mantrio\Carry\Save::HERE_PAGE ) );
			}
			array_walk_recursive(
				$site,
				static function ( &$value, $name ) {
					$value = 'mailto' === $name ? '' : $value;
				}
			);

			return \Mantrio\Carry\Walk::through(
				$site,
				static function ( $value, $type ) use ( $map ) {
					return 'photo' === $type && isset( $map[ $value ] ) ? $map[ $value ] : $value;
				}
			);
		};
		$file  = static function ( $site, $fonts = false ) use ( $make, $room, $temp ) {
			$done = $make::make( $site, $fonts );
			if ( is_wp_error( $done ) ) {
				return '';
			}
			parse_str( wp_parse_url( $done['url'], PHP_URL_QUERY ), $args );
			$path = $temp . '/' . $args['key'] . '.zip';
			copy( $room::path( $args['key'] ) . 'website.zip', $path );
			$room::remove( $args['key'] );

			return $path;
		};
		// In two pieces, the first one twice, because its answer got lost.
		$rooms = array();
		$send  = static function ( $path ) use ( $open, $temp, &$rooms ) {
			$all  = (string) file_get_contents( $path );
			$half = (int) ceil( strlen( $all ) / 2 );
			file_put_contents( "$temp/1", substr( $all, 0, $half ) );
			file_put_contents( "$temp/2", (string) substr( $all, $half ) );
			$one = $open::take( '', "$temp/1", 0, strlen( $all ) );
			if ( isset( $one['key'] ) ) {
				$rooms[] = $one['key'];
			}
			if ( is_wp_error( $one ) || $half === strlen( $all ) ) {
				return $one;
			}
			$open::take( $one['key'], "$temp/1", 0, strlen( $all ) );

			return $open::take( $one['key'], "$temp/2", $one['got'], strlen( $all ) );
		};
		$run  = static function ( $key, $css = true ) use ( $open, &$sites ) {
			for ( $i = 0; $i < 20; $i++ ) {
				// The time is up at once, so each step does one photo.
				$done = $open::step( $key, $css, 1.0 );
				if ( is_wp_error( $done ) || $done['done'] ) {
					break;
				}
			}
			if ( ! is_wp_error( $done ) ) {
				$sites[] = $done['site']['id'];
				$done['steps'] = $i + 1;
			}

			return $done;
		};
		$build = static function ( $entries ) use ( $temp ) {
			$path = $temp . '/' . strtolower( wp_generate_password( 8, false ) ) . '.zip';
			$zip  = new ZipArchive();
			$zip->open( $path, ZipArchive::CREATE );
			foreach ( $entries as $name => $text ) {
				$zip->addFromString( $name, $text );
			}
			$zip->close();

			return $path;
		};
		$media = static function () {
			global $wpdb;

			// The count of WordPress is kept for a while.
			return (int) $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->posts WHERE post_type = 'attachment'" );
		};
		$code  = static function ( $answer ) {
			return is_wp_error( $answer ) ? $answer->get_error_code() : 'taken';
		};

		$before = $this->options( false );
		$all    = Sites::get( $site['id'] );
		$pages  = wp_count_posts( 'page' );
		$this->check( 2 === count( $all['bar']['buttons'] ) && ! empty( $all['facts']['opening'] ) && isset( $all['announce'], $all['parts'][0] ) && 'slim' === $all['pages'][1]['footer'] && 3 === count( array_unique( array_filter( array( $all['header']['data']['logo'], $all['menu'][0]['photo'], $all['pages'][0]['sections'][0]['data']['photo'] ) ) ) ), 'The website of the test lacks something: ' . wp_json_encode( $all ) );
		$many   = $media();

		// Here again, with both ways to read and write a ZIP.
		foreach ( array( 'ZipArchive', 'PclZip' ) as $way ) {
			if ( 'PclZip' === $way ) {
				add_filter( 'unzip_file_use_ziparchive', '__return_false' );
			}
			$path = $file( $site );
			$sent = $path ? $send( $path ) : new WP_Error( 'none' );
			$this->check( ! is_wp_error( $sent ) && isset( $sent['look'] ), "$way: a saved website is not read: " . $code( $sent ) );
			if ( is_wp_error( $sent ) || ! isset( $sent['look'] ) ) {
				continue;
			}
			$this->check( array( 'Home', 'Contact' ) === $sent['look']['pages'] && 3 === $sent['look']['photos'] && 'plain' === $sent['look']['css'] && $site['title'] === $sent['look']['title'], "$way: it is not said what is in the file: " . wp_json_encode( $sent['look'] ) );
			$done = $run( $sent['key'] );
			$this->check( ! is_wp_error( $done ) && $done['site']['id'] !== $site['id'], "$way: no new website is made." );
			$copy = is_wp_error( $done ) ? null : Sites::get( $done['site']['id'] );
			$this->check( $copy && $plain( $copy ) === $plain( $all ), "$way: a website is not the same after saving and opening." );
			$this->check( $copy && 'draft' === $copy['status'] && ! array_filter( array_column( $copy['pages'], 'post_id' ) ) && '' === $copy['brief'], "$way: something of the old site came along." );
			$this->check( $media() === $many, "$way: a photo that is here already is copied." );
			$this->check( ! is_wp_error( $done ) && wp_json_encode( $done ) === wp_json_encode( array_diff_key( (array) $open::step( $sent['key'], true ), array( 'errors' => 1 ) ) + array( 'steps' => $done['steps'] ) ), "$way: a lost answer makes a second website." );
			remove_filter( 'unzip_file_use_ziparchive', '__return_false' );
		}

		$zip  = new ZipArchive();
		$zip->open( $file( $site ) );
		$text = (string) $zip->getFromName( 'mantrio.json' );
		$zip->close();
		$data = json_decode( $text, true );
		$this->check( '' !== $text && false === strpos( $text, 'secret@' ) && false === strpos( $text, 'Only for the AI' ) && ! array_intersect( array( 'user', 'record', 'id', 'rev' ), array_keys( $data['site'] ) ), 'The file tells more than it should.' );
		$this->check( (bool) preg_grep( '/email addresses/', $make::outlook( $site )['left'] ) || 'en' !== substr( determine_locale(), 0, 2 ), 'Nobody is told that the addresses of forms stay here.' );

		// On another site: other secrets, and none of the photos.
		$path = $file( $site );
		$salt = static function ( $salt ) {
			return 'elsewhere' . $salt;
		};
		$drop( $new );
		$gone = $new;
		$new  = array();
		add_filter( 'salt', $salt );
		$many = $media();
		$sent = $send( $path );
		$done = is_wp_error( $sent ) ? $sent : $run( $sent['key'] );
		$copy = is_wp_error( $done ) ? null : Sites::get( $done['site']['id'] );
		$this->check( $copy && 3 === $done['steps'], 'Photos do not come in one after the other.' );
		$map = array();
		if ( $copy ) {
			$map = array( $a => $copy['pages'][0]['sections'][0]['data']['photo'], $b => $copy['pages'][0]['seo']['image'], $c => $copy['header']['data']['logo'] );
			$new = array_values( $map );
		}
		$this->check( $copy && ! array_intersect( $gone, $new ) && $media() === $many + 3, 'The photos do not come along to another site.' );
		$this->check( $copy && $plain( $copy ) === $plain( $all, $map ), 'A website is not the same on another site.' );
		$this->check( $copy && $copy['pages'][0]['sections'][0]['data']['photo_at'] === '30 20 ' . $map[ $a ], 'The point that stays in view gets lost.' );
		if ( $copy ) {
			$parts2 = $copy['pages'][0]['sections'];
			$boxes = $parts2[1]['data']['boxes'][0];
			$now   = array( $copy['menu'][0]['photo'], $parts2[0]['design']['bg']['photo'], $boxes['look']['photo'], $boxes['pieces'][1]['photos'][0]['photo'] );
			$this->check( array_fill( 0, 4, $map[ $b ] ) === array_map( 'intval', $now ) && $map[ $a ] === (int) $boxes['pieces'][0]['photo'] && 'bowls' === $boxes['pieces'][2]['photo'], 'A photo in a menu, behind a section or in a free one shows something else: ' . wp_json_encode( $now ) );
		}
		$this->check( $copy && 'A "red" bowl & a spoon' === get_post_meta( $map[ $a ], '_wp_attachment_image_alt', true ) && 'smoke-carry-a' === get_post( $map[ $a ] )->post_title, 'A photo loses the words that describe it.' );
		$this->check( $copy && 'kept' === $copy['pages'][1]['sections'][0]['data']['pro_smoke'], 'What the add-on keeps gets lost.' );
		$sent = $send( $path );
		$done = is_wp_error( $sent ) ? $sent : $run( $sent['key'] );
		$this->check( ! is_wp_error( $done ) && $media() === $many + 3, 'The same photo is copied twice.' );

		// Stopped in the middle, and by somebody else.
		$drop( $new );
		$new  = array();
		$sent = $send( $path );
		$sent = is_wp_error( $sent ) ? array( 'key' => 'none' ) : $sent;
		$open::step( $sent['key'], true, 1.0 );
		$this->check( $media() === $many + 1, 'The first step does not bring one photo.' );
		$me = get_current_user_id();
		wp_set_current_user( 0 );
		$this->check( 'gone' === $code( $open::step( $sent['key'], true ) ) && 'gone' === $code( $open::cancel( $sent['key'] ) ), 'Somebody else gets to the file.' );
		wp_set_current_user( $me );
		$this->check( true === $open::cancel( $sent['key'] ) && $media() === $many && ! is_dir( $room::path( $sent['key'] ) ), 'Something is left of a website nobody wanted.' );

		// Stopped by another request while a step is at work, and in the moment it was finished.
		foreach ( array( 'at work', 'finished' ) as $when ) {
			$sent = $send( $path );
			$key  = is_wp_error( $sent ) ? '' : $sent['key'];
			$stop = static function ( $id ) use ( $open, $key, $code ) {
				if ( 'attachment' === get_post_type( $id ) && ! did_action( 'mantrio_smoke_stop' ) ) {
					do_action( 'mantrio_smoke_stop', $code( $open::cancel( $key ) ) );
				}
			};
			if ( 'at work' === $when ) {
				add_action( 'add_attachment', $stop );
				$made = $open::step( $key, true );
				remove_action( 'add_attachment', $stop );
				$this->check( 'gone' === $code( $made ), 'A step goes on after it was cancelled.' );
			} else {
				$made = $open::step( $key, true );
				$open::cancel( $key );
				$this->check( ! is_wp_error( $made ) && ! Sites::get( $made['site']['id'] ), 'A website that was cancelled at the last moment stays.' );
			}
			$this->check( $media() === $many && ! is_dir( $room::path( $key ) ), "Something is left of a website that was cancelled when it was $when." );
		}

		// Two openings of one file at the same time. The one that is stopped takes nothing from the other.
		$sent = $send( $path );
		$key  = is_wp_error( $sent ) ? '' : $sent['key'];
		$open::step( $key, true, 1.0 );
		$two  = $send( $path );
		$done = is_wp_error( $two ) ? $two : $run( $two['key'] );
		$copy = is_wp_error( $done ) ? null : Sites::get( $done['site']['id'] );
		$have = $copy ? array( $copy['pages'][0]['sections'][0]['data']['photo'], $copy['pages'][0]['seo']['image'], $copy['header']['data']['logo'] ) : array( 0 );
		$open::cancel( $key );
		$this->check( $have === array_filter( $have, 'get_post' ) && $media() === $many + 3, 'A website loses its photos when another opening of the same file is stopped.' );
		$drop( $have );

		// Stopped after it was finished, while another website shows its photos already.
		$sent = $send( $path );
		$key  = is_wp_error( $sent ) ? '' : $sent['key'];
		$open::step( $key, true );
		$two  = $send( $path );
		$done = is_wp_error( $two ) ? $two : $run( $two['key'] );
		$open::cancel( $key );
		$this->check( ! is_wp_error( $done ) && $media() === $many + 3, 'A website loses the photos it shares with one that is taken back.' );
		$copy = is_wp_error( $done ) ? null : Sites::get( $done['site']['id'] );
		$drop( $copy ? array( $copy['pages'][0]['sections'][0]['data']['photo'], $copy['pages'][0]['seo']['image'], $copy['header']['data']['logo'] ) : array() );

		// The window was closed while photos came in. A day later they are gone, but for one somebody has used since.
		foreach ( array( false, true ) as $is_used ) {
			$sent = $send( $path );
			$key  = is_wp_error( $sent ) ? '' : $sent['key'];
			$open::step( $key, true, 1.0 );
			$last = (int) $GLOBALS['wpdb']->get_var( "SELECT MAX(ID) FROM {$GLOBALS['wpdb']->posts} WHERE post_type = 'attachment'" );
			$text = $is_used ? wp_insert_post( array( 'post_title' => 'Smoke', 'post_status' => 'draft', 'post_content' => '<!-- wp:image {"id":' . $last . '} --><figure class="wp-block-image"><img class="wp-image-' . $last . '"/></figure><!-- /wp:image -->' ) ) : 0;
			$this->check( $media() === $many + 1, 'No photo has come in yet.' );
			touch( $room::path( $key ) . 'state.json', time() - 2 * DAY_IN_SECONDS );
			$room::tidy();
			$this->check( $media() === $many + (int) $is_used && ! is_dir( $room::path( $key ) ), $is_used ? 'A photo that stands in a post is deleted.' : 'Photos of an opening nobody finished stay for ever.' );
			if ( $text ) {
				$this->check( '' === get_post_meta( $last, '_mantrio_opening', true ), 'A photo that stays keeps the mark.' );
				wp_delete_post( $text, true );
				$drop( array( $last ) );
			}
		}

		// Rules that load something from elsewhere, also in the short way browsers take.
		foreach ( array( 'url(http:evil.example/x.png)', 'url("https:/evil.example/x.png")' ) as $far ) {
			$sent = $send( $build( array( 'mantrio.json' => wp_json_encode( array( 'site' => array( 'styles' => array( 'css' => "a{background:$far}" ) ) + $data['site'] ) + $data ) ) ) );
			$this->check( ! is_wp_error( $sent ) && 'web' === $sent['look']['css'], 'Nobody is told that CSS loads something from another server: ' . $far );
		}

		// A file somebody has made to do harm. Everything in it is good but for one thing.
		$real  = (string) file_get_contents( MANTRIO_DIR . 'assets/photos/tower.webp' );
		$evil  = $data;
		$evil['mark']   = str_repeat( 'a', 32 );
		$evil['made_with'] = '99.0.0';
		$evil['photos'] = array();
		$evil['names']['trips-smoke'] = 'Trips <b>x</b>';
		foreach ( array( 1 => 'photos/1.jpg', 2 => '../../../evil.php', 3 => 'photos/3.php', 4 => 'photos/4.svg', 5 => 'photos/5.png', 6 => 'photos/6.jpg' ) as $id => $name ) {
			$evil['photos'][ $id ] = array( 'file' => $name, 'name' => '../../x.php', 'title' => '<script>1</script>T', 'alt' => '"><img onerror=1>' );
		}
		$somebody = get_posts( array( 'post_type' => 'page', 'numberposts' => 1, 'fields' => 'ids' ) );
		$somebody = $somebody ? $somebody[0] : 1;
		$evil['site'] = array_merge(
			$evil['site'],
			array(
				'id'     => $site['id'],
				'user'   => 1,
				'record' => 'x',
				'status' => 'live',
				'facts'  => 'x',
				'menu'   => 'x',
				'parts'  => array( 1, 'x', array( 'key' => array() ) ),
				'styles' => array( 'css' => '</style><script>1</script>@import "https://evil.example/x.css"' ),
				'pages'  => array(
					array(
						'id' => 'home', 'title' => '<script>alert(1)</script>Home', 'post_id' => $somebody, 'from' => $somebody, 'hash' => 'x', 'seo' => 'x',
						'sections' => array_merge(
							array_map(
								static function ( $n ) {
									return array( 'section' => 'hero-split', 'data' => array( 'title' => '<img src=x onerror=alert(1)>Hi<!-- wp:html -->', 'photo' => $n, 'button_url' => 'javascript:alert(1)' ) );
								},
								array( 1, 2, 3, 4, 5, 6 )
							),
							array( 5, 'x', array( 'section' => array() ), array( 'section' => 'trips-smoke', 'data' => array( 'x' => '<script>' ) ), array( 'section' => 'form-plain', 'data' => array( 'mailto' => 'thief@example.org' ) ), array( 'section' => 'free', 'data' => array( 'boxes' => array( array( 'pieces' => array( array( 'kind' => 'shortcode', 'form' => '[smoke_evil]' ) ) ) ) ) ), array( 'section' => 'your-blocks', 'data' => array( 'pattern' => 1 ) ) )
						),
					),
					'x',
				),
			)
		);
		$parts = array(
			'mantrio.json'       => wp_json_encode( $evil ),
			'photos/1.jpg'       => $real,
			'../../../evil.php'  => '<?php echo 1;',
			'photos/3.php'       => '<?php echo 1;',
			'photos/4.svg'       => '<svg xmlns="http://www.w3.org/2000/svg"><script>1</script></svg>',
			'photos/5.png'       => 'GIF89a<?php echo 1;',
			'/etc/evil'          => 'x',
			'evil.php'           => '<?php echo 1;',
		);
		$sent  = $send( $build( $parts ) );
		$look  = is_wp_error( $sent ) ? array( 'photos' => 0, 'css' => '', 'notes' => array() ) : $sent['look'];
		$this->check( 3 === $look['photos'] && 'web' === $look['css'] && \Mantrio\Partners\Trips::active() === ( false === strpos( implode( $look['notes'] ), 'Yatra' ) ) && false !== strpos( implode( $look['notes'] ), 'Trips x' ), 'A strange file is not looked through: ' . $code( $sent ) . wp_json_encode( $look ) );
		$done  = is_wp_error( $sent ) ? $sent : $run( $sent['key'], false );
		$copy  = is_wp_error( $done ) ? null : Sites::get( $done['site']['id'] );
		$got   = $copy ? wp_json_encode( $copy ) : '<script';
		$this->check( $copy && $copy['id'] !== $site['id'] && 'draft' === $copy['status'] && 0 === $copy['pages'][0]['post_id'] && 0 === $copy['pages'][0]['from'] && '' === $copy['record'], 'A file can take the place of a page of this site.' );
		$this->check( ! preg_match( '/<script|onerror|javascript:|wp:html|thief@|smoke_evil|evil\.example/', $got ), 'Something harmful gets through: ' . $got );
		$in    = $copy ? array_values( array_filter( array_column( array_column( array_slice( $copy['pages'][0]['sections'], 0, 6 ), 'data' ), 'photo' ) ) ) : array();
		$this->check( 1 === count( $in ) && $media() === $many + 1, 'A file that is no photo gets into the media library: ' . wp_json_encode( array( $in, $media() - $many ) ) );
		if ( $in ) {
			$new  = array_merge( $new, $in );
			$name  = basename( get_attached_file( $in[0] ) );
			$this->check( 'webp' === pathinfo( $name, PATHINFO_EXTENSION ) && false === strpos( $name, '.php' ) && ! preg_match( '/<(script|img)/', get_post( $in[0] )->post_title . get_post_meta( $in[0], '_wp_attachment_image_alt', true ) ), 'A photo keeps the name or the words of a stranger: ' . $name );
		}
		$this->check( ! (array) glob( $home . 'evil*' ) && ! (array) glob( $home . '*/evil*' ) && ! is_file( dirname( $home, 2 ) . '/evil.php' ), 'A file is unpacked beside its folder.' );

		// A drawing: only where the site allows it, and only one that draws.
		$svg   = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 9 9"><path d="M0 0h9" fill="url( \'#a\' )"/></svg>';
		$draw  = $data;
		$draw['site']['pages'] = array( array( 'title' => 'A', 'sections' => array( array( 'section' => 'hero-split', 'data' => array( 'photo' => 4 ) ) ) ) );
		$draw['site']          = array_diff_key( $draw['site'], array( 'header' => 1, 'menu' => 1 ) );
		$draw['photos']        = array( 4 => array( 'file' => 'photos/4.svg', 'name' => 'smoke-drawing' ) );
		$allow = static function ( $types ) {
			return $types + array( 'svg' => 'image/svg+xml' );
		};
		// Older versions of PHP call a drawing "image/svg". Plugins that allow drawings see to that, and so does this.
		$known = static function ( $seen, $file, $name ) {
			return '.svg' === substr( $name, -4 ) && get_allowed_mime_types() !== array_diff_key( get_allowed_mime_types(), array( 'svg' => 1 ) ) ? array( 'ext' => 'svg', 'type' => 'image/svg+xml' ) + $seen : $seen;
		};
		add_filter( 'wp_check_filetype_and_ext', $known, 10, 3 );
		foreach ( array( array( $svg, false, 0 ), array( $svg, true, 1 ), array( str_replace( 'fill=', 'onload=', $svg ), true, 0 ), array( str_replace( '#a', 'https://evil.example', $svg ), true, 0 ), array( '<!DOCTYPE svg [<!ENTITY a "b">]>' . $svg, true, 0 ), array( '<?xml version="1.0" encoding="ISO-2022-JP"?><!DOC' . "\x1b(B" . 'TYPE svg [<!ATTLIST svg onload CDATA "alert(1)">]>' . $svg, true, 0 ), array( '<?xml version="1.0" encoding="UTF-8"?>' . $svg, true, 1 ) ) as $n => $try ) {
			if ( $try[1] ) {
				add_filter( 'upload_mimes', $allow );
			}
			$was  = $media();
			$sent = $send( $build( array( 'mantrio.json' => wp_json_encode( $draw ), 'photos/4.svg' => $try[0] ) ) );
			$done = is_wp_error( $sent ) ? $sent : $run( $sent['key'] );
			$copy = is_wp_error( $done ) ? null : Sites::get( $done['site']['id'] );
			$id   = $copy ? $copy['pages'][0]['sections'][0]['data']['photo'] : 0;
			$new  = array_merge( $new, array_filter( array( $id ) ) );
			$this->check( $copy && $media() === $was + $try[2] && (bool) $id === (bool) $try[2], "Drawing $n is not treated as it should be: " . wp_json_encode( array( $code( $done ), $id, $media() - $was ) ) );
			remove_filter( 'upload_mimes', $allow );
		}
		remove_filter( 'wp_check_filetype_and_ext', $known, 10 );

		// No website, a newer one, too much of everything.
		$json  = wp_json_encode( $data );
		$small = static function ( $limits ) {
			return array( 'all' => 200000, 'text' => 90000, 'entries' => 5 ) + $limits;
		};
		file_put_contents( "$temp/x.zip", '<?php echo 1;' );
		$this->check( 'no_website' === $code( $send( "$temp/x.zip" ) ), 'A file that is no ZIP is taken.' );
		$this->check( 'no_website' === $code( $send( $build( array( 'a.txt' => 'x' ) ) ) ), 'Any ZIP is taken.' );
		$this->check( 'no_website' === $code( $send( $build( array( 'mantrio.json' => 'O:8:"stdClass":0:{}' ) ) ) ), 'A description that is none is taken.' );
		$this->check( 'newer' === $code( $send( $build( array( 'mantrio.json' => wp_json_encode( array( 'format' => 2 ) + $data ) ) ) ) ), 'A file of a later format is opened.' );
		$sent = $send( $build( array( '__MACOSX/mantrio.json' => 'x', 'My site/mantrio.json' => $json ) ) );
		$this->check( isset( $sent['look'] ) && 0 === $sent['look']['photos'], 'A file that was unpacked and packed again is not read: ' . $code( $sent ) );
		if ( isset( $sent['key'] ) ) {
			$open::cancel( $sent['key'] );
		}
		add_filter( 'mantrio_file_limits', $small );
		$zeros = str_repeat( "\0", 300000 );
		foreach ( array( 'ZipArchive', 'PclZip' ) as $way ) {
			if ( 'PclZip' === $way ) {
				add_filter( 'unzip_file_use_ziparchive', '__return_false' );
			}
			$this->check( 'too_large' === $code( $send( $build( array( 'mantrio.json' => $json, 'photos/1.jpg' => $zeros ) ) ) ), "$way: a small file that gets very large is unpacked." );
			$this->check( 'too_large' === $code( $send( $build( array( 'mantrio.json' => $json ) + array_fill_keys( array( 'a', 'b', 'c', 'd', 'e' ), 'x' ) ) ) ), "$way: a file with too many entries is unpacked." );
			$this->check( 'no_website' === $code( $send( $build( array( 'mantrio.json' => $json . str_repeat( ' ', 95000 ) ) ) ) ), "$way: a very long description is read." );

			// The archive says that there is less in it than there is.
			$lie = $build( array( 'mantrio.json' => $json . str_repeat( ' ', 80000 ) ) );
			$all = (string) file_get_contents( $lie );
			file_put_contents( $lie, str_replace( pack( 'V', strlen( $json ) + 80000 ), pack( 'V', 100 ), $all ) );
			$this->check( 'no_website' === $code( $send( $lie ) ), "$way: an archive that lies about its size is believed." );
			remove_filter( 'unzip_file_use_ziparchive', '__return_false' );
		}
		remove_filter( 'mantrio_file_limits', $small );
		$this->check( 'too_large' === $code( $open::take( '', "$temp/1", 0, PHP_INT_MAX ) ), 'A file of any size is taken.' );

		// Things that are only here: a product, a form of another plugin, a list with its own fields.
		$list = \Mantrio\Lists\Lists::make( 'entry', array( 'one' => 'Smokeboat', 'many' => 'Smokeboats' ) );
		$list = is_wp_error( $list ) ? null : \Mantrio\Lists\Lists::save( $list['id'], array( 'fields' => array( array( 'label' => 'Length', 'type' => 'number', 'unit' => 'm', 'card' => true ), array( 'label' => 'Sails', 'type' => 'choice', 'choices' => array( 'One', 'Two' ), 'filter' => true ) ) ) );
		$this->check( (bool) $list, 'No list for the test.' );
		if ( $list ) {
			$lists[] = $list['id'];
			$with    = Sites::create( array( 'title' => 'Smoke list', 'pages' => array( array( 'id' => 'boats', 'title' => 'Boats', 'sections' => array( array( 'section' => 'list-cards', 'data' => array( 'list' => $list['id'], 'group' => 7 ) ), array( 'section' => 'free', 'data' => array( 'boxes' => array( array( 'pieces' => array( array( 'kind' => 'shortcode', 'form' => '[smoke id="7"]' ), array( 'kind' => 'button', 'text' => 'x', 'button_url' => home_url( '/smoke/' ), 'url' => home_url( '/smoke/' ) ) ) ) ) ) ) ) ) ) ) );
			$sites[] = $with['id'];
			remove_filter( 'salt', $salt );
			$path = $file( $with );
			add_filter( 'salt', $salt );
			\Mantrio\Lists\Lists::delete( $list['id'], true );
			$sent = $send( $path );
			$done = is_wp_error( $sent ) ? $sent : $run( $sent['key'] );
			$copy = is_wp_error( $done ) ? null : Sites::get( $done['site']['id'] );
			$to   = $copy && isset( $copy['pages'][0]['sections'][0]['data']['list'] ) ? $copy['pages'][0]['sections'][0]['data'] : array( 'list' => '', 'group' => 1 );
			$now  = \Mantrio\Lists\Lists::get( $to['list'] );
			$this->check( $now && $now['fields'] === $list['fields'] && 'Smokeboats' === $now['many'] && ! $now['live'] && 0 === $to['group'], 'A list does not come along with its fields.' );
			$this->check( $copy && false === strpos( wp_json_encode( $copy ), '[smoke' ) && preg_grep( '/Boats/', $done['notes'] ) && preg_grep( '/' . preg_quote( $make::home(), '/' ) . '/', $done['notes'] ), 'Nobody is told what has to be chosen again: ' . wp_json_encode( $done ) );
			if ( $now ) {
				$lists[] = $now['id'];
			}
		}

		// Own fonts: only when their files may go along.
		$font = pack( 'a4NNn', 'wOF2', 0x00010000, 200, 1 );
		$font = str_pad( $font, 200, 'x' );
		$id   = \Mantrio\Design\FontFiles::keep( $font, 'Smoke Sans', '400' );
		$with = Sites::create( array( 'title' => 'Smoke font', 'styles' => array( 'font_body' => $id ), 'pages' => array( array( 'title' => 'A' ) ) ) );
		$sites[] = $with['id'];
		$paths   = array( $file( $with, false ), $file( $with, true ) );
		\Mantrio\Design\FontFiles::remove( $id );
		foreach ( $paths as $n => $path ) {
			$sent = $send( $path );
			$done = is_wp_error( $sent ) ? $sent : $run( $sent['key'] );
			$copy = is_wp_error( $done ) ? null : Sites::get( $done['site']['id'] );
			$this->check( $copy && ( $n ? 'own-smoke-sans' : 'theme' ) === $copy['styles']['font_body'] && $n !== count( $done['notes'] ), $n ? 'A font does not come along.' : 'A font whose file is missing is not named.' );
		}
		\Mantrio\Design\FontFiles::remove( $id );

		// Somebody who may not write CSS.
		$no = static function ( $may, $what ) {
			return 'css' === $what ? false : $may;
		};
		add_filter( 'mantrio_access', $no, 10, 2 );
		$sent = $send( $build( array( 'mantrio.json' => $json ) ) );
		$done = is_wp_error( $sent ) ? $sent : $run( $sent['key'], true );
		$this->check( ! is_wp_error( $done ) && '' === $sent['look']['css'] && ! isset( Sites::get( $done['site']['id'] )['styles']['css'] ), 'CSS comes in without the right to write it.' );
		remove_filter( 'mantrio_access', $no );
		remove_filter( 'salt', $salt );

		$this->check( Sites::get( $site['id'] ) === $all || $plain( Sites::get( $site['id'] ) ) === $plain( $site ), 'A website of the studio was changed.' );
		$this->check( wp_count_posts( 'page' ) == $pages && $this->options( false ) === $before, 'Opening a file changes the site.' ); // phpcs:ignore Universal.Operators.StrictComparisons -- Two objects.

		// Nothing is left behind.
		$left = 0;
		foreach ( $rooms as $key ) {
			if ( is_file( $room::path( $key ) . 'state.json' ) ) {
				touch( $room::path( $key ) . 'state.json', time() - 2 * DAY_IN_SECONDS );
				$left++;
			}
		}
		$room::tidy();
		$this->check( $left && ! array_filter( array_map( 'is_dir', array_map( array( $room, 'path' ), $rooms ) ) ), 'Old files are not cleared away.' );
		array_map( array( Sites::class, 'delete' ), $sites );
		$drop( $new );
		foreach ( $lists as $id ) {
			\Mantrio\Lists\Lists::delete( $id, true );
		}
		array_map( 'unlink', (array) glob( $temp . '/*' ) );
		rmdir( $temp );

		// phpcs:enable WordPress.WP.AlternativeFunctions

		return count( $sites ) . ' opened or saved';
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
				// Those for apps have keys instead of roles, see agent().
				if ( '/mantrio/v1' === $route || empty( $handler['methods'] ) || preg_match( '~^/mantrio/v1/(mcp|oauth/)~', $route ) ) {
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

		if ( is_file( $this->copy ) ) {
			wp_delete_file( $this->copy );
		}
	}
};

if ( is_multisite() ) {
	require_once ABSPATH . 'wp-admin/includes/ms.php';
}

$smoke->run( $args );
