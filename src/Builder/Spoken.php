<?php
/**
 * The small words visitors read, for a website or a page with a language of its own: "Closed", "(optional)", the names of the
 * days, what a form says about a mistake, and how a date and a time are written.
 *
 * WordPress brings them only when its language is installed, and those of this plugin only once somebody has translated them.
 * The lists in languages/visitors/ stand behind both: a word that has a translation already never comes from here.
 *
 * @package Mantrio
 */

namespace Mantrio\Builder;

defined( 'ABSPATH' ) || exit;

/**
 * Spoken class.
 */
final class Spoken {

	const DOMAIN = 'mantrabrain-starter-sites';

	/** Lists there are, by language. That of Brazil holds only what differs from Portugal. */
	const LISTS = array( 'ar', 'de', 'es', 'fr', 'it', 'nl', 'pt', 'pt-BR' );

	/** What a new WordPress writes. Nobody has chosen it. */
	const USUAL = array( 'F j, Y', 'g:i a' );

	/** English that writes the month first. */
	const MONTH_FIRST = array( 'en-US', 'en-CA', 'en-PH' );

	/** Date and time, as WordPress sets them where it is installed in the language. */
	const WRITTEN = array(
		'ar'    => array( 'j F، Y', 'g:i a' ),
		'de'    => array( 'j. F Y', 'G:i' ),
		'es'    => array( 'j \d\e F \d\e Y', 'H:i' ),
		'fr'    => array( 'j F Y', 'G\hi' ),
		'it'    => array( 'j F Y', 'G:i' ),
		'nl'    => array( 'j F Y', 'H:i' ),
		'pt'    => array( 'j \d\e F \d\e Y', 'H:i' ),
	);

	/** Others that WordPress has set in these languages, now or earlier. */
	const ALSO = array(
		'de' => array( 'H:i' ),
		'es' => array( 'j F, Y', 'G:i' ),
		'fr' => array( 'G \h i \m\i\n', 'H:i' ),
		'it' => array( 'H:i' ),
		'nl' => array( 'G:i' ),
		'pt' => array( 'j \d\e F, Y', 'G:i' ),
	);

	/**
	 * Files that stand behind the translations now: domain, file, locale.
	 *
	 * @var array[]
	 */
	private static $loaded = array();

	/**
	 * Language they are for, that of WordPress, and the locale this request had then.
	 *
	 * @var string[]
	 */
	private static $now = array( '', '', '' );

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_filter( 'option_date_format', array( __CLASS__, 'date' ) );
		add_filter( 'option_time_format', array( __CLASS__, 'time' ) );
		// Somebody else has turned to another language and back, for example for a mail.
		add_action( 'change_locale', array( __CLASS__, 'again' ), 20 );
	}

	/*
	 * What there is.
	 */

	/**
	 * Lists for a language, the closest first.
	 *
	 * @param string $tag
	 * @return string[]
	 */
	private static function lists( $tag ) {
		$main  = strtok( $tag, '-' );
		$lists = 'en' === $main ? array( self::is_day_first( $tag ) ? 'en-GB' : '' ) : array( $tag, $main );

		// "pt" alone is that of Portugal.
		return array_values( array_intersect( array_unique( $lists ), array_merge( self::LISTS, array( 'en-GB' ) ) ) );
	}

	/**
	 * Whether visitors read the words of this plugin in a language: from a list, or from a translation that is installed.
	 *
	 * @param string $tag
	 * @return bool
	 */
	public static function has( $tag ) {
		if ( 'en' === strtok( $tag, '-' ) || self::lists( $tag ) ) {
			return true;
		}

		$locale = Language::locale( $tag );
		$file   = WP_LANG_DIR . '/plugins/' . self::DOMAIN . '-' . $locale;

		return '' !== $locale && ( is_file( $file . '.l10n.php' ) || is_file( $file . '.mo' ) );
	}

	/**
	 * Whether the words of this request are in the language of the website. Without a language of its own they are what they
	 * always were.
	 *
	 * @return bool
	 */
	public static function speaks() {
		return '' === self::$now[0] || self::has( self::$now[0] );
	}

	/**
	 * Files for a language.
	 *
	 * @param string $tag
	 * @return array[] Domain => files.
	 */
	private static function files( $tag ) {
		$files = array();

		foreach ( self::lists( $tag ) as $list ) {
			$files[ self::DOMAIN ][] = MANTRIO_DIR . 'languages/visitors/' . $list . '.l10n.php';

			// The days and months, where WordPress does not have the language.
			if ( 'en-GB' !== $list && '' === Language::locale( $tag ) ) {
				$files['default'][] = MANTRIO_DIR . 'languages/visitors/wordpress-' . $list . '.l10n.php';
			}
		}

		/**
		 * Filters the lists of words visitors read in the language of a website, for add-ons that show words of their own.
		 * They have the format .l10n.php of WordPress and stand behind an installed translation.
		 *
		 * @param array[] $files Text domain => paths, the first one that knows a word gives it.
		 * @param string  $tag   Language of the page, such as "de" or "pt-BR".
		 */
		return (array) apply_filters( 'mantrio_visitor_words', $files, $tag );
	}

	/*
	 * Turning.
	 */

	/**
	 * The words of a language from now on.
	 *
	 * @param string $tag  Empty for none.
	 * @param string $base Language of WordPress.
	 */
	public static function turn( $tag, $base ) {
		global $l10n;

		$controller = \WP_Translation_Controller::get_instance();
		$had_days   = in_array( 'default', array_column( self::$loaded, 0 ), true );

		foreach ( self::$loaded as $row ) {
			$controller->unload_file( $row[1], $row[0], $row[2] );

			// As if it had never been asked for.
			if ( ! $controller->is_textdomain_loaded( $row[0], $row[2] ) ) {
				unset( $l10n[ $row[0] ] );
			}
		}

		self::$loaded = array();
		self::$now    = array( $tag, $base, $controller->get_locale() );

		if ( '' !== $tag ) {
			$locale = $controller->get_locale();

			foreach ( self::files( $tag ) as $domain => $files ) {
				// An installed translation first, so that it wins.
				get_translations_for_domain( $domain );

				foreach ( (array) $files as $file ) {
					if ( is_string( $file ) && '.l10n.php' === substr( $file, -9 ) && is_file( $file ) && $controller->load_file( $file, $domain, $locale ) ) {
						self::$loaded[] = array( $domain, $file, $locale );
					}
				}
			}
			self::connect();
		}

		if ( $had_days || in_array( 'default', array_column( self::$loaded, 0 ), true ) ) {
			$GLOBALS['wp_locale'] = new \WP_Locale(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride -- As WordPress does when it changes the language.
		}
	}

	/**
	 * WordPress does not ask for translations of something it has found none for.
	 */
	private static function connect() {
		global $l10n;

		foreach ( array_unique( array_column( self::$loaded, 0 ) ) as $domain ) {
			if ( ! isset( $l10n[ $domain ] ) || $l10n[ $domain ] instanceof \NOOP_Translations ) {
				// It is a reference to one that all domains share.
				unset( $l10n[ $domain ] );
				$l10n[ $domain ] = new \WP_Translations( \WP_Translation_Controller::get_instance(), $domain ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride -- As in load_textdomain().
			}
		}
	}

	/**
	 * After a turn of somebody else.
	 *
	 * @param string $locale
	 */
	public static function again( $locale ) {
		if ( ! self::$loaded || self::$loaded[0][2] !== $locale ) {
			return;
		}

		self::connect();

		if ( in_array( 'default', array_column( self::$loaded, 0 ), true ) ) {
			$is_rtl               = is_rtl();
			$GLOBALS['wp_locale'] = new \WP_Locale(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride

			$GLOBALS['wp_locale']->text_direction = $is_rtl ? 'rtl' : 'ltr';
		}
	}

	/*
	 * Dates and times.
	 */

	/**
	 * Whether English of a country writes the day before the month.
	 *
	 * @param string $tag
	 * @return bool
	 */
	private static function is_day_first( $tag ) {
		return 0 === strpos( $tag, 'en-' ) && ! in_array( $tag, self::MONTH_FIRST, true );
	}

	/**
	 * @param mixed $format
	 * @return mixed
	 */
	public static function date( $format ) {
		return self::format( $format, 0 );
	}

	/**
	 * @param mixed $format
	 * @return mixed
	 */
	public static function time( $format ) {
		return self::format( $format, 1 );
	}

	/**
	 * How the language of the page writes it. A format that somebody has chosen stays.
	 *
	 * @param mixed $format
	 * @param int   $which  0 date, 1 time.
	 * @return mixed
	 */
	private static function format( $format, $which ) {
		list( $tag, $base, $locale ) = self::$now;

		// Somebody else may write in another language in between.
		if ( '' === $tag || ! is_string( $format ) || \WP_Translation_Controller::get_instance()->get_locale() !== $locale ) {
			return $format;
		}

		$main  = strtok( $tag, '-' );
		$home  = strtok( $base, '-' );
		$usual = array_merge( isset( self::WRITTEN[ $home ] ) ? array( self::WRITTEN[ $home ][ $which ] ) : array(), isset( self::ALSO[ $home ] ) ? self::ALSO[ $home ] : array() );
		$is_us = self::USUAL[ $which ] === $format;

		if ( ! $is_us && ( $main === $home || ! in_array( $format, $usual, true ) ) ) {
			return $format;
		}
		if ( isset( self::WRITTEN[ $main ] ) ) {
			return self::WRITTEN[ $main ][ $which ];
		}
		if ( 'en' !== $main || $which ) {
			return $format;
		}

		// Next to "31. December" of a German WordPress, English without a country has the day first, too.
		return in_array( $tag, self::MONTH_FIRST, true ) ? self::USUAL[0] : ( self::is_day_first( $tag ) || ! $is_us ? 'j F Y' : $format );
	}
}
