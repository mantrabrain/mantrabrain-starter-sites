<?php
/**
 * The language of a website of the studio, or of one of its pages, when it is not that of WordPress.
 *
 * A launched page carries it with it. A visit to it then has the language and the direction in its document, the style sheets
 * for that direction, and the words of WordPress and the plugins in that language, as far as it is installed; see Spoken for
 * those that are not. Without a choice nothing here does anything, the dashboard is never touched, and a plugin for languages
 * has the last word.
 *
 * @package Mantrio
 */

namespace Mantrio\Builder;

defined( 'ABSPATH' ) || exit;

/**
 * Language class.
 */
final class Language {

	const META = '_mantrio_language';

	/** Languages that run from right to left. */
	const RIGHT = array( 'ar', 'arc', 'ary', 'arz', 'azb', 'ckb', 'dv', 'fa', 'haz', 'he', 'nqo', 'pnb', 'ps', 'sd', 'skr', 'syr', 'ug', 'ur', 'yi' );

	/**
	 * Languages people often need: name in the language itself.
	 */
	const COMMON = array(
		'en'    => 'English',
		'ar'    => 'العربية',
		'bn'    => 'বাংলা',
		'bg'    => 'Български',
		'ca'    => 'Català',
		'cs'    => 'Čeština',
		'da'    => 'Dansk',
		'de'    => 'Deutsch',
		'el'    => 'Ελληνικά',
		'es'    => 'Español',
		'et'    => 'Eesti',
		'fa'    => 'فارسی',
		'fi'    => 'Suomi',
		'fr'    => 'Français',
		'he'    => 'עברית',
		'hi'    => 'हिन्दी',
		'hr'    => 'Hrvatski',
		'hu'    => 'Magyar',
		'id'    => 'Bahasa Indonesia',
		'it'    => 'Italiano',
		'ja'    => '日本語',
		'ko'    => '한국어',
		'lt'    => 'Lietuvių',
		'lv'    => 'Latviešu',
		'ms'    => 'Bahasa Melayu',
		'nb'    => 'Norsk bokmål',
		'ne'    => 'नेपाली',
		'nl'    => 'Nederlands',
		'pl'    => 'Polski',
		'pt'    => 'Português',
		'pt-BR' => 'Português do Brasil',
		'ro'    => 'Română',
		'ru'    => 'Русский',
		'sk'    => 'Slovenčina',
		'sl'    => 'Slovenščina',
		'sr'    => 'Српски',
		'sv'    => 'Svenska',
		'sw'    => 'Kiswahili',
		'ta'    => 'தமிழ்',
		'th'    => 'ไทย',
		'tr'    => 'Türkçe',
		'uk'    => 'Українська',
		'ur'    => 'اردو',
		'vi'    => 'Tiếng Việt',
		'zh-CN' => '简体中文',
		'zh-TW' => '繁體中文',
	);

	/**
	 * What this request has turned to, the last one at the end: tag, and what was there before.
	 *
	 * @var array[]
	 */
	private static $stack = array();

	/**
	 * Hooks.
	 */
	public static function hooks() {
		// Which page it is shows here for the first time, and nothing of it is drawn yet.
		add_action( 'wp', array( __CLASS__, 'visit' ), 20 );
		add_filter( 'language_attributes', array( __CLASS__, 'attributes' ), 20 );
		add_filter( 'bloginfo', array( __CLASS__, 'bloginfo' ), 20, 2 );
	}

	/*
	 * What is chosen.
	 */

	/**
	 * A language as it is stored: BCP 47, such as "de" or "pt-BR". WordPress writes "de_DE", which is understood, too.
	 *
	 * @param mixed $tag
	 * @return string Empty when it is none.
	 */
	public static function clean( $tag ) {
		$tag = is_string( $tag ) ? trim( str_replace( '_', '-', $tag ) ) : '';

		if ( ! preg_match( '/^([a-z]{2,3})(?:-([a-z]{4}))?(?:-([a-z]{2}|\d{3}))?(?:-(?:formal|informal|ao90|valencia))?$/i', $tag, $m ) ) {
			return '';
		}

		return strtolower( $m[1] ) . ( ! empty( $m[2] ) ? '-' . ucfirst( strtolower( $m[2] ) ) : '' ) . ( ! empty( $m[3] ) ? '-' . strtoupper( $m[3] ) : '' );
	}

	/**
	 * Language of a page of a document: its own, or that of the website.
	 *
	 * @param array      $site
	 * @param array|null $page
	 * @return string Empty for that of WordPress.
	 */
	public static function of( $site, $page = null ) {
		return ! empty( $page['language'] ) ? $page['language'] : ( ! empty( $site['language'] ) ? $site['language'] : '' );
	}

	/**
	 * Language to draw a page in. Somebody whose dashboard speaks another language than the site still sees and launches the
	 * words visitors read, such as the days of the week.
	 *
	 * @param array      $site
	 * @param array|null $page
	 * @return string Empty when this request speaks it already.
	 */
	public static function drawn( $site, $page = null ) {
		$tag = self::of( $site, $page );

		return '' === $tag && ! self::$stack && determine_locale() !== get_locale() ? self::of_wordpress() : $tag;
	}

	/**
	 * Draw something of a page in the words its visitors read.
	 *
	 * @param array      $site
	 * @param array|null $page
	 * @param callable   $work
	 * @return mixed
	 */
	public static function draw( $site, $page, $work ) {
		// Without a language of its own a page says what it always said, whoever launches it.
		return self::within( self::drawn( $site, $page ), $work, '' !== self::of( $site, $page ) );
	}

	/**
	 * The language this request speaks: that of the page, or that of WordPress.
	 *
	 * @return string
	 */
	public static function spoken() {
		$row = end( self::$stack );

		return $row ? $row['tag'] : self::of_wordpress();
	}

	/**
	 * Whether this request draws something that has a language of its own.
	 *
	 * @return bool
	 */
	public static function is_own() {
		$row = end( self::$stack );

		return $row && $row['is_own'];
	}

	/**
	 * Choose the language of a website or of a page of it.
	 *
	 * @param array  $thing Document, or one page of it.
	 * @param string $tag   Empty for the standard.
	 * @return array|\WP_Error
	 */
	public static function set( $thing, $tag ) {
		$new = self::clean( $tag );

		if ( '' === $new && '' !== trim( (string) $tag ) ) {
			return new \WP_Error( 'no_language', "\"$tag\" is no language. Send a short code such as en, de or pt-BR, or an empty text for the standard.", array( 'status' => 400 ) );
		}

		unset( $thing['language'] );

		return '' === $new ? $thing : array( 'language' => $new ) + $thing;
	}

	/**
	 * For a list of changes.
	 *
	 * @param array $thing Document, or one page of it.
	 * @return string
	 */
	public static function label( $thing ) {
		return empty( $thing['language'] ) ? __( 'Standard', 'mantrabrain-starter-sites' ) : self::name( $thing['language'] );
	}

	/**
	 * What an app reads about the language of a website or a page.
	 *
	 * @param array      $site
	 * @param array|null $page
	 * @return array
	 */
	public static function shown( $site, $page = null ) {
		$tag = self::of( $site, $page );

		return array(
			'language'  => $tag ? $tag : self::of_wordpress() . ' (that of WordPress)',
			'direction' => ( $tag ? self::is_rtl( $tag ) : self::is_rtl( self::of_wordpress() ) ) ? 'rtl' : 'ltr',
		);
	}

	/**
	 * Pages whose texts run the other way than the page does. Then a full stop stands at the wrong end of each sentence, and
	 * the whole layout is mirrored.
	 *
	 * @param array $site
	 * @return string[] For an app.
	 */
	public static function doubts( $site ) {
		$found = array();

		foreach ( $site['pages'] as $page ) {
			$words = '';
			array_walk_recursive(
				$page['sections'],
				static function ( $value, $key ) use ( &$words ) {
					// Texts, and no ids, addresses or names of colours.
					$words .= is_string( $value ) && ! is_int( $key ) && preg_match( '/\s/', $value ) ? ' ' . wp_strip_all_tags( $value ) : '';
				}
			);

			$right = (int) preg_match_all( '/(?=\p{L})[' . \Mantrio\Core\Bidi::RIGHT . ']/u', $words );
			$left  = (int) preg_match_all( '/\p{L}/u', $words ) - $right;
			$shown = self::shown( $site, $page );

			// A few foreign names say nothing.
			if ( $right + $left > 60 && ( 'rtl' === $shown['direction'] ? $left > 4 * $right : $right > 4 * $left ) ) {
				$found[ $shown['language'] ][] = $page['id'];
			}
		}

		$list = array();
		foreach ( $found as $language => $pages ) {
			$is_all = count( $pages ) === count( $site['pages'] );
			$list[] = ( $is_all ? 'The website' : 'page ' . implode( ', ', $pages ) ) . ": the texts run in the other direction than the language, which is $language. " . ( $is_all ? 'Set the language of the texts with update_facts.' : 'Set the language of the texts with update_page.' );
		}

		return $list;
	}

	/**
	 * Small words visitors would read in English, because nobody has them in the language of a page.
	 *
	 * @param array $site
	 * @return string[] For an app, with what the owner can do.
	 */
	public static function missing( $site ) {
		$found = array();
		$list  = array();

		foreach ( self::plugin() ? array() : array_merge( array( $site ), $site['pages'] ) as $thing ) {
			$tag = empty( $thing['language'] ) ? '' : $thing['language'];

			if ( '' !== $tag && ! Spoken::has( $tag ) ) {
				$found[ $tag ] = true;
			}
		}

		foreach ( array_keys( $found ) as $tag ) {
			$name   = self::name( $tag ) . " ($tag)";
			$list[] = '' === self::locale( $tag )
				? "The language $name is not installed in this WordPress. Until it is, visitors read some small words in English: the names of days and months, \"Closed\", \"(optional)\" and what a form says. Tell the owner how to change that: in the studio the check-up has a button for it. Or in WordPress under Settings, General: choose the language as Site Language, save, then choose their own again and save. Nothing is installed by itself."
				: "Mantrio has no words in $name yet, so visitors read some small ones in English, such as \"Closed\", \"(optional)\" and what a form says about a mistake. Days and dates are right. Write the button and the thanks of a form yourself, and tell the owner about the rest.";
		}

		return $list;
	}

	/**
	 * Get a language from WordPress.org, as Settings, General does. Only when an administrator has asked for it.
	 *
	 * @param string $tag
	 * @return true|\WP_Error
	 */
	public static function install( $tag ) {
		if ( '' !== $tag && '' !== self::locale( $tag ) ) {
			return true;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/translation-install.php';

		// Where a language is spoken in several countries and the site has not said which.
		$usual  = array( 'fa' => 'fa_IR', 'bn' => 'bn_BD', 'ta' => 'ta_IN' );
		$main   = strtok( $tag, '-' );
		$near   = '';
		$locale = '';

		foreach ( '' !== $tag && current_user_can( 'install_languages' ) && wp_can_install_language_pack() ? array_keys( wp_get_available_translations() ) : array() as $one ) {
			// Variants such as de_DE_formal are for those who choose them.
			if ( substr_count( $one, '_' ) > 1 ) {
				continue;
			}
			if ( self::clean( $one ) === $tag ) {
				$locale = $one;
				break;
			}
			if ( strtok( self::clean( $one ), '-' ) === $main && 'zh' !== $main && ( '' === $near || $main . '_' . strtoupper( $main ) === $one || isset( $usual[ $main ] ) && $usual[ $main ] === $one ) ) {
				$near = $one;
			}
		}

		$locale = '' === $locale ? $near : $locale;

		return '' !== $locale && wp_download_language_pack( $locale ) ? true : new \WP_Error( 'no_language', __( 'The language could not be installed. Choose it once in Settings > General and save, then go back to your own.', 'mantrabrain-starter-sites' ), array( 'status' => 500 ) );
	}

	/**
	 * The button in the header of a new website says "Contact" in the language of the website, as long as nobody has written
	 * something else there.
	 *
	 * @param array  $site
	 * @param string $before Language it had until now.
	 * @return array
	 */
	public static function greet( $site, $before = '' ) {
		$say = static function ( $tag ) {
			return '' === $tag ? 'Contact' : self::within(
				$tag,
				static function () {
					return Spoken::speaks() ? __( 'Contact', 'mantrabrain-starter-sites' ) : 'Contact';
				}
			);
		};
		$tag = self::of( $site );
		$now = isset( $site['header']['data']['button'] ) ? $site['header']['data']['button'] : '';

		if ( $tag !== $before && in_array( $now, array( 'Contact', $say( $before ) ), true ) ) {
			$site['header']['data']['button'] = $say( $tag );
		}

		return $site;
	}

	/**
	 * @param string $tag
	 * @return bool
	 */
	public static function is_rtl( $tag ) {
		$parts = explode( '-', $tag );

		if ( isset( $parts[1] ) && 4 === strlen( $parts[1] ) ) {
			return in_array( $parts[1], array( 'Arab', 'Hebr', 'Thaa', 'Syrc', 'Nkoo', 'Adlm', 'Rohg' ), true );
		}

		return in_array( $parts[0], self::RIGHT, true );
	}

	/**
	 * The language of WordPress, as it is stored here.
	 *
	 * @return string
	 */
	public static function of_wordpress() {
		$tag = self::clean( self::base() );

		return $tag ? $tag : 'en';
	}

	/**
	 * Locale of WordPress without a switch of this class.
	 *
	 * @return string
	 */
	private static function base() {
		return self::$stack ? self::$stack[0]['locale'] : get_locale();
	}

	/**
	 * The installed language of WordPress that fits.
	 *
	 * @param string $tag
	 * @return string Empty when its words are not installed.
	 */
	public static function locale( $tag ) {
		$near = '';

		// That of the site first: whoever writes "German" on a site in formal German means that.
		foreach ( array_unique( array_merge( array( self::base(), 'en_US' ), get_available_languages() ) ) as $locale ) {
			$one = self::clean( $locale );

			if ( $one === $tag ) {
				return $locale;
			}
			if ( '' === $near && strtok( $one, '-' ) === strtok( $tag, '-' ) ) {
				$near = $locale;
			}
		}

		// Portuguese of Brazil is close enough to that of Portugal; simple and traditional Chinese are not.
		return 0 === strpos( $tag, 'zh' ) ? '' : $near;
	}

	/**
	 * Name of a language in itself.
	 *
	 * @param string $tag
	 * @return string
	 */
	public static function name( $tag ) {
		if ( isset( self::COMMON[ $tag ] ) ) {
			return self::COMMON[ $tag ];
		}

		// Only what WordPress has kept of its own list. It is not asked for here.
		foreach ( (array) get_site_transient( 'available_translations' ) as $locale => $row ) {
			if ( is_array( $row ) && ! empty( $row['native_name'] ) && self::clean( $locale ) === $tag ) {
				return $row['native_name'];
			}
		}

		$name = class_exists( 'Locale' ) ? (string) \Locale::getDisplayName( $tag, $tag ) : '';
		$main = strtok( $tag, '-' );

		return $name && $name !== $tag ? $name : ( isset( self::COMMON[ $main ] ) ? self::COMMON[ $main ] . ' (' . $tag . ')' : $tag );
	}

	/**
	 * For the studio: the installed languages first.
	 *
	 * @return array Name of that of WordPress, by (plugin for languages), may (install one), rows of tag, name, whether its words are there, and
	 *               whether visitors read the words of this plugin in it.
	 */
	public static function for_screen() {
		$rows = array();

		foreach ( array_merge( array( get_locale(), 'en_US' ), get_available_languages() ) as $locale ) {
			$tag = self::clean( $locale );
			// "de" says all there is to say about de_DE.
			$tag = isset( self::COMMON[ $tag ] ) || ! isset( self::COMMON[ strtok( $tag, '-' ) ] ) || 'zh' === strtok( $tag, '-' ) || in_array( $locale, array( 'en_GB', 'en_AU', 'en_CA', 'en_NZ', 'en_ZA' ), true ) ? $tag : strtok( $tag, '-' );

			if ( $tag ) {
				$rows[ $tag ] = array( $tag, self::name( $tag ), true, Spoken::has( $tag ) );
			}
		}
		foreach ( self::COMMON as $tag => $name ) {
			$rows += array( $tag => array( $tag, $name, '' !== self::locale( $tag ), Spoken::has( $tag ) ) );
		}

		return array( 'wordpress' => self::name( self::of_wordpress() ), 'by' => self::plugin(), 'may' => current_user_can( 'install_languages' ), 'rows' => array_values( $rows ) );
	}

	/*
	 * Plugins for languages.
	 */

	/**
	 * A plugin that gives the pages of this site their language.
	 *
	 * @return string Its name, or nothing.
	 */
	public static function plugin() {
		if ( function_exists( 'pll_get_post_language' ) ) {
			return 'Polylang';
		}
		if ( defined( 'ICL_SITEPRESS_VERSION' ) ) {
			return 'WPML';
		}
		if ( class_exists( 'TRP_Translate_Press', false ) ) {
			return 'TranslatePress';
		}

		return defined( 'WEGLOT_VERSION' ) ? 'Weglot' : '';
	}

	/**
	 * Whether such a plugin has given this page a language.
	 *
	 * @param int $post_id 0 for anything that is no page.
	 * @return bool
	 */
	private static function is_managed( $post_id ) {
		$plugin = self::plugin();

		// These two know a language for every address.
		if ( ! $plugin || ! $post_id || ! in_array( $plugin, array( 'Polylang', 'WPML' ), true ) ) {
			return '' !== $plugin;
		}
		if ( 'Polylang' === $plugin ) {
			return (bool) pll_get_post_language( $post_id );
		}

		$details = apply_filters( 'wpml_post_language_details', null, $post_id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- A hook of WPML.

		return is_array( $details ) && ! empty( $details['language_code'] );
	}

	/**
	 * Language of a launched page.
	 *
	 * @param int $post_id
	 * @return string
	 */
	public static function of_post( $post_id ) {
		return $post_id && ! self::is_managed( $post_id ) ? self::clean( get_post_meta( $post_id, self::META, true ) ) : '';
	}

	/**
	 * Language of the place where a form stands. Around articles, the shop and entries of lists that is the website whose
	 * header and footer they have, as for the visit itself.
	 *
	 * @param int $post_id
	 * @return string
	 */
	public static function of_form( $post_id ) {
		$tag = self::of_post( $post_id );

		if ( '' === $tag && 'page' !== get_post_type( $post_id ) && ! self::is_managed( $post_id ) ) {
			$all = get_option( Frame::OPTION );
			$id  = isset( $all['everywhere'] ) ? $all['everywhere'] : '';
			$tag = self::clean( isset( $all['sites'][ $id ]['language'] ) ? $all['sites'][ $id ]['language'] : '' );
		}

		return $tag;
	}

	/**
	 * Language of this visit.
	 *
	 * @return string
	 */
	private static function of_visit() {
		$id  = is_singular() ? (int) get_queried_object_id() : 0;
		$tag = $id ? self::of_post( $id ) : '';

		// Articles, the shop and entries of lists stand in the header and footer of a website, and speak its language.
		if ( '' === $tag && ! is_page() && ! self::is_managed( $id ) && Frame::is_own() ) {
			$tag = self::clean( Frame::about( 'language' ) );
		}

		/**
		 * Filters the language of a page visitors open: a code such as "de", or nothing for that of WordPress.
		 *
		 * @param string $tag
		 * @param int    $id  Page, or 0.
		 */
		return self::clean( apply_filters( 'mantrio_page_language', $tag, $id ) );
	}

	/*
	 * Turning.
	 */

	/**
	 * A visitor opens a page.
	 */
	public static function visit() {
		// The studio and links to drafts say it earlier. Lists in the dashboard come through here, too.
		if ( is_admin() || is_feed() || wp_doing_cron() || self::$stack || Preview::is_on() ) {
			return;
		}

		self::start( self::of_visit() );
	}

	/**
	 * Turn this request to a language.
	 *
	 * @param string $tag    Nothing happens when it is empty.
	 * @param bool   $is_own Whether the page has this language of its own. If so, its small words and dates speak it, too.
	 */
	public static function start( $tag, $is_own = true ) {
		if ( '' === $tag ) {
			return;
		}

		// Without its words those of WordPress are English, as far as Spoken has no others.
		$locale = self::locale( $tag );
		$row    = array( 'tag' => $tag, 'locale' => get_locale(), 'rtl' => is_rtl(), 'is_switched' => false, 'is_own' => $is_own );

		Spoken::turn( '', '' );

		$row['is_switched'] = switch_to_locale( $locale ? $locale : 'en_US' );
		self::$stack[]      = $row;
		self::speak();
		self::turn( self::is_rtl( $tag ) );
	}

	/**
	 * Back to what was before.
	 */
	public static function stop() {
		$row = array_pop( self::$stack );

		if ( $row ) {
			Spoken::turn( '', '' );
			if ( $row['is_switched'] ) {
				restore_previous_locale();
			}
			self::speak();
			self::turn( $row['rtl'] );
		}
	}

	/**
	 * The small words of the language this request has turned to.
	 */
	private static function speak() {
		$row = end( self::$stack );

		if ( $row && $row['is_own'] ) {
			Spoken::turn( $row['tag'], self::of_wordpress() );
		}
	}

	/**
	 * Do something in a language.
	 *
	 * @param string   $tag    Nothing changes when it is empty.
	 * @param callable $work
	 * @param bool     $is_own Whether the page has this language of its own, see start().
	 * @return mixed
	 */
	public static function within( $tag, $work, $is_own = true ) {
		if ( '' === $tag ) {
			return $work();
		}

		self::start( $tag, $is_own );

		try {
			return $work();
		} finally {
			self::stop();
		}
	}

	/**
	 * Do something in the language of the site, although this request speaks another one: words for the owner.
	 *
	 * @param callable $work
	 * @return mixed
	 */
	public static function without( $work ) {
		$rows = self::$stack;

		while ( self::$stack ) {
			self::stop();
		}

		try {
			return $work();
		} finally {
			foreach ( $rows as $row ) {
				self::start( $row['tag'], $row['is_own'] );
			}
		}
	}

	/**
	 * Direction of what is drawn from now on, and of the style sheets that are known already.
	 *
	 * @param bool $is_rtl
	 */
	private static function turn( $is_rtl ) {
		global $wp_locale, $wp_styles, $wp_scripts;

		$name = $is_rtl ? 'rtl' : 'ltr';

		if ( $wp_locale instanceof \WP_Locale ) {
			$wp_locale->text_direction = $name;
		}

		if ( $wp_styles instanceof \WP_Styles && $name !== $wp_styles->text_direction ) {
			$wp_styles->text_direction = $name;

			foreach ( $wp_styles->registered as $style ) {
				self::turn_style( $style, $is_rtl );
			}
		}

		// Scripts ask wp.i18n.isRTL().
		if ( $wp_scripts instanceof \WP_Scripts && ! empty( $wp_scripts->registered['wp-i18n']->extra['after'] ) ) {
			$wp_scripts->registered['wp-i18n']->extra['after'] = preg_replace( "/(text direction\\\\u0004ltr': \\[ ')(?:rtl|ltr)/", '${1}' . $name, $wp_scripts->registered['wp-i18n']->extra['after'] );
		}
	}

	/**
	 * Blocks look for their file for the other direction only once, when they are registered. WordPress prints small files
	 * into the page from there.
	 *
	 * @param \_WP_Dependency $style
	 * @param bool            $is_rtl
	 */
	private static function turn_style( $style, $is_rtl ) {
		$path = isset( $style->extra['path'] ) && is_string( $style->extra['path'] ) ? $style->extra['path'] : '';

		if ( ! preg_match( '/^(.*?)(-rtl)?(\.min)?\.css$/', $path, $m ) || $is_rtl === ! empty( $m[2] ) ) {
			return;
		}

		$min = isset( $m[3] ) ? $m[3] : '';
		$new = $m[1] . ( $is_rtl ? '-rtl' : '' ) . $min . '.css';

		if ( ! file_exists( $new ) ) {
			return;
		}

		$style->extra['path'] = $new;

		if ( $is_rtl && empty( $style->extra['rtl'] ) ) {
			$style->extra['rtl']    = 'replace';
			$style->extra['suffix'] = $min;
		}
	}

	/**
	 * lang and dir of the document.
	 *
	 * @param string $html
	 * @return string
	 */
	public static function attributes( $html ) {
		$row = end( self::$stack );

		if ( ! $row ) {
			return $html;
		}

		$html = trim( (string) preg_replace( '/\s*\bdir="[^"]*"/', '', $html ) );

		return 'dir="' . ( self::is_rtl( $row['tag'] ) ? 'rtl' : 'ltr' ) . '" ' . preg_replace( '/\blang="[^"]*"/', 'lang="' . esc_attr( $row['tag'] ) . '"', $html );
	}

	/**
	 * Others read the language of the page here, for example for search engines.
	 *
	 * @param mixed  $value
	 * @param string $show
	 * @return mixed
	 */
	public static function bloginfo( $value, $show ) {
		$row = 'language' === $show ? end( self::$stack ) : null;

		return $row ? $row['tag'] : $value;
	}
}
