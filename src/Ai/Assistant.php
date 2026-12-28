<?php
/**
 * Turns a wish such as "a page for catering, and everything a bit shorter" into steps the studio can carry out.
 *
 * The AI only names steps from a fixed list, each about something that exists. What does not fit is dropped here, so a
 * wrong answer can never break a website. The studio carries the steps out one by one, and one click takes them back.
 *
 * @package Mantrio
 */

namespace Mantrio\Ai;

use Mantrio\Core\Text;
use Mantrio\Builder\Frame;
use Mantrio\Builder\Sites;
use Mantrio\Design\Styles;
use Mantrio\Patterns\Library;

defined( 'ABSPATH' ) || exit;

/**
 * Assistant class.
 */
final class Assistant {

	const TONES = array( 'light', 'soft', 'dark', 'brand' );

	/**
	 * What the studio can do, as the AI reads it.
	 */
	const STEPS = array(
		'write'       => 'rewrite the texts of one section. section, wish',
		'write_all'   => 'the same change in every section, such as a translation or another tone. page (empty for the whole website), wish',
		'add'         => 'write a new section. page, kind, after (id of the section it follows, "start", or empty for the end), wish',
		'remove'      => 'take a section out. section',
		'move'        => 'move a section on its page. section, after (id of a section of the same page, or "start")',
		'layout'      => 'show the same content in another layout. section, kind (of the same category; for the header a kind of the category top, for the footer one of bottom)',
		'background'  => 'section, value: light, soft, dark or brand',
		'add_page'    => 'write a new page. value (title, one or two words), kinds (three to six sections in order, the first of the category hero), wish (what the page is for)',
		'rename_page' => 'page, value (new title)',
		'remove_page' => 'page',
		'menu'        => 'put a page in the menu or take it out. page, value: yes or no',
		'fact'        => 'a fact the owner has just told you. value (the fact), kind: name, tagline, phone, email, address or hours',
		'look'        => 'one of the ready looks. value (its name)',
		'colours'     => 'new colours and fonts for a mood or a colour. wish',
		'seo'         => 'title and description for search engines. page (empty for every page)',
	);

	/**
	 * Steps for a wish.
	 *
	 * @param array  $site
	 * @param string $wish
	 * @param array  $where page and section the owner looks at.
	 * @param array  $talk  Earlier rounds: wish, say.
	 * @param bool   $is_review Look for weak points instead of following a wish.
	 * @return array|\WP_Error say, steps.
	 */
	public static function plan( $site, $wish, $where, $talk = array(), $is_review = false ) {
		$wish = mb_substr( Text::lines( $wish ), 0, 2000 );

		if ( '' === $wish && ! $is_review ) {
			return new \WP_Error( 'no_wish', __( 'Say what should change.', 'mantrabrain-starter-sites' ), array( 'status' => 400 ) );
		}

		$kinds = array_merge( array( '' ), array_keys( self::kinds() ), array( 'name', 'tagline', 'phone', 'email', 'address', 'hours' ) );
		$text  = array( 'type' => 'string' );
		$list  = '';

		foreach ( self::STEPS as $name => $about ) {
			$list .= "- $name: $about\n";
		}

		$data = Writer::ask(
			"You help the owner of a website in a website builder. You answer with steps that the builder carries out.\n"
				. "Steps, with the fields each one uses; leave the other fields empty:\n" . $list
				. "- Use as few steps as the wish needs, at most twelve, and only ids and kinds that are listed. Do nothing the owner did not ask for.\n"
				. "- \"This\" and \"here\" mean the section the owner has selected, or else the page they look at.\n"
				. "- label says in the language of the owner what the step does, in at most twelve words, without ids.\n"
				. "- wish of a step is a complete order for a writer who does not see this conversation. Name the target language in it for a translation.\n"
				. "- say is one or two sentences to the owner. When the wish is a question, answer it there and give no steps. When something is not possible with the steps, say so there and do not pretend.\n"
				. ( $is_review
					? "Now you review the website: find the three to six weak points that cost this business the most visitors or customers, such as an unclear opening, missing answers, no way to act, repetition, samples or gaps in brackets. For each one give a step that improves it. In label say what is better afterwards. In say name the most important point.\n"
					: '' )
				. "\nKinds of sections:\n" . self::catalogue()
				. "\nLooks: " . implode( ', ', array_keys( Styles::looks() ) ),
			self::outline( $site, $where ) . self::talk( $talk ) . "\n" . ( $is_review ? 'Review the website.' . ( $wish ? ' The owner adds: ' . $wish : '' ) : 'Wish of the owner: ' . $wish ),
			array(
				'say'   => $text,
				'steps' => array(
					'type'  => 'array',
					'items' => array(
						'type'                 => 'object',
						'properties'           => array(
							'do'      => array( 'type' => 'string', 'enum' => array_keys( self::STEPS ) ),
							'label'   => $text,
							'page'    => array( 'type' => 'string', 'enum' => array_merge( array( '' ), array_column( $site['pages'], 'id' ) ) ),
							'section' => $text,
							'kind'    => array( 'type' => 'string', 'enum' => $kinds ),
							'kinds'   => array( 'type' => 'array', 'items' => array( 'type' => 'string', 'enum' => array_keys( Writer::sections() ) ) ),
							'after'   => $text,
							'value'   => $text,
							'wish'    => $text,
						),
						'required'             => array( 'do', 'label', 'page', 'section', 'kind', 'kinds', 'after', 'value', 'wish' ),
						'additionalProperties' => false,
					),
				),
			)
		);

		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$said  = $wish . "\n" . implode( "\n", array_column( $talk, 'wish' ) );
		$steps = array();
		$lost  = 0;

		foreach ( array_slice( $data['steps'], 0, 12 ) as $step ) {
			$clean = self::check( $step, $site, $said );

			if ( $clean ) {
				$steps[] = $clean;
			} else {
				$lost++;
			}
		}

		$say = mb_substr( Text::lines( $data['say'] ), 0, 2000 );

		if ( '' === $say && ! $steps ) {
			return new \WP_Error( 'ai_empty', __( 'The AI gave no usable answer. Nothing was changed. Try to say it in other words.', 'mantrabrain-starter-sites' ), array( 'status' => 502 ) );
		}

		return array(
			'say'   => $say,
			'steps' => $steps,
			'lost'  => $lost,
		);
	}

	/**
	 * A step that can be carried out, or nothing.
	 *
	 * @param array  $step
	 * @param array  $site
	 * @param string $said Everything the owner wrote.
	 * @return array|null
	 */
	private static function check( $step, $site, $said ) {
		$clean = array();

		foreach ( array( 'do', 'label', 'page', 'section', 'kind', 'after', 'value', 'wish' ) as $name ) {
			$clean[ $name ] = isset( $step[ $name ] ) && is_string( $step[ $name ] ) ? trim( mb_substr( Text::lines( $step[ $name ] ), 0, 2000 ) ) : '';
		}

		$sections = Writer::sections();
		$pages    = array_column( $site['pages'], null, 'id' );
		$found    = null;
		$home     = '';

		foreach ( $site['pages'] as $page ) {
			foreach ( $page['sections'] as $item ) {
				if ( $item['id'] === $clean['section'] ) {
					$found = $item;
					$home  = $page['id'];
				}
			}
		}

		$is_frame = 'own' === $site['frame'] && isset( Frame::PARTS[ $clean['section'] ] );
		if ( $is_frame ) {
			$found = $site[ $clean['section'] ];
		}

		$clean['kinds'] = array_values( array_intersect( array_unique( array_filter( isset( $step['kinds'] ) ? (array) $step['kinds'] : array(), 'is_string' ) ), array_keys( $sections ) ) );
		$clean['label'] = mb_substr( '' !== $clean['label'] ? $clean['label'] : $clean['do'], 0, 200 );
		$clean['value'] = mb_substr( $clean['value'], 0, 'fact' === $clean['do'] ? 300 : 80 );
		$is_page        = isset( $pages[ $clean['page'] ] );
		$around         = $home ? $home : $clean['page'];
		$has_after      = in_array( $clean['after'], array( '', 'start' ), true ) || ( isset( $pages[ $around ] ) && in_array( $clean['after'], array_column( $pages[ $around ]['sections'], 'id' ), true ) );
		$is_ok          = false;

		switch ( $clean['do'] ) {
			case 'write':
				$is_ok = $found && $clean['wish'] && Library::get( $found['section'] );
				break;
			case 'write_all':
				$is_ok = $clean['wish'] && ( $is_page || '' === $clean['page'] );
				break;
			case 'add':
				$is_ok          = $is_page && isset( $sections[ $clean['kind'] ] ) && $clean['wish'];
				$clean['after'] = $has_after ? $clean['after'] : '';
				break;
			case 'remove':
				$is_ok = $found && ! $is_frame;
				break;
			case 'move':
				$is_ok = $found && ! $is_frame && $has_after && '' !== $clean['after'] && $clean['after'] !== $clean['section'];
				break;
			case 'layout':
				$from  = $found ? Library::get( $found['section'] ) : null;
				$to    = Library::get( $clean['kind'] );
				$is_ok = $from && $to && $from['category'] === $to['category'] && $found['section'] !== $clean['kind'];
				break;
			case 'background':
				$is_ok = $found && in_array( $clean['value'], self::TONES, true );
				break;
			case 'add_page':
				$is_ok = '' !== $clean['value'] && $clean['kinds'] && $clean['wish'];
				break;
			case 'rename_page':
				$is_ok = $is_page && '' !== $clean['value'];
				break;
			case 'remove_page':
				$is_ok = $is_page && count( $pages ) > 1;
				break;
			case 'menu':
				$is_ok = $is_page && in_array( $clean['value'], array( 'yes', 'no' ), true );
				break;
			case 'fact':
				$is_ok = in_array( $clean['kind'], Sites::FACTS, true ) && 'shop' !== $clean['kind'] && '' !== $clean['value'] && self::was_said( $clean['kind'], $clean['value'], $said );
				break;
			case 'look':
				$is_ok = isset( Styles::looks()[ $clean['value'] ] );
				break;
			case 'colours':
				$is_ok = '' !== $clean['wish'];
				break;
			case 'seo':
				$is_ok = $is_page || '' === $clean['page'];
				break;
		}

		return $is_ok ? $clean : null;
	}

	/**
	 * A phone number, an email or a number in an address the owner never wrote is an invention.
	 *
	 * @param string $kind
	 * @param string $value
	 * @param string $said
	 * @return bool
	 */
	private static function was_said( $kind, $value, $said ) {
		if ( 'phone' === $kind ) {
			$digits = preg_replace( '/\D/', '', $value );

			return strlen( $digits ) > 3 && false !== strpos( preg_replace( '/\D/', '', $said ), $digits );
		}

		if ( 'address' === $kind ) {
			preg_match_all( '/\d+/', $value, $numbers );

			foreach ( $numbers[0] as $number ) {
				if ( ! preg_match( '/(?<!\d)' . $number . '(?!\d)/', $said ) ) {
					return false;
				}
			}
		}

		return 'email' !== $kind || false !== stripos( $said, $value );
	}

	/**
	 * Sections the AI may add, and the layouts of header and footer.
	 *
	 * @return array[]
	 */
	private static function kinds() {
		return Writer::sections() + array_filter(
			Library::all(),
			static function ( $section ) {
				return isset( $section['frame'] );
			}
		);
	}

	/**
	 * @return string
	 */
	private static function catalogue() {
		$text = '';

		foreach ( self::kinds() as $slug => $section ) {
			$text .= "- $slug (" . $section['category'] . '): ' . ( isset( $section['description'] ) ? $section['description'] : $section['title'] ) . "\n";
		}

		return $text;
	}

	/**
	 * The website as it is now.
	 *
	 * @param array $site
	 * @param array $where
	 * @return string
	 */
	private static function outline( $site, $where ) {
		$facts = Sites::facts( $site );
		$text  = Writer::about( $site ) . "\nFacts:\n";
		$parts = array();
		$size  = 0;

		foreach ( array( 'name', 'tagline', 'phone', 'email', 'address', 'hours' ) as $name ) {
			$text .= "- $name: " . ( '' !== $facts[ $name ] ? $facts[ $name ] : '(missing)' ) . "\n";
		}

		if ( ! empty( $facts['opening'] ) ) {
			$text .= "The hours are kept day by day under Business. You cannot change them. Tell the owner to do it there.\n";
		}

		$text .= 'Colours: ' . wp_json_encode( $site['styles']['colors'] ) . "\n\nThe website:\n";

		foreach ( $site['pages'] as $page ) {
			$parts[] = 'Page id=' . $page['id'] . ' "' . $page['title'] . '"' . ( $page['home'] ? ' (home page)' : '' ) . ( $page['menu'] ? '' : ' (not in the menu)' );

			foreach ( $page['sections'] as $item ) {
				$parts[] = self::line( $item );
			}
		}

		if ( 'own' === $site['frame'] ) {
			$parts[] = "On every page:\n" . self::line( $site['header'] ) . "\n" . self::line( $site['footer'] );
		}

		foreach ( $parts as $part ) {
			$size += strlen( $part );
			$text .= ( $size > 40000 ? mb_substr( $part, 0, 160 ) : $part ) . "\n";
		}

		$text .= "\nThe owner looks at the page " . ( isset( $where['page'] ) ? Text::line( $where['page'] ) : '' ) . ( ! empty( $where['section'] ) ? ' and has selected the section ' . Text::line( $where['section'] ) : ', and no section is selected' ) . ".\n";

		return $text;
	}

	/**
	 * @param array $item
	 * @return string
	 */
	private static function line( $item ) {
		$section = Library::get( $item['section'] );
		$data    = $section ? Writer::for_ai( $item['data'], $section['fields'] ) : array();

		return '  Section id=' . $item['id'] . ' ' . $item['section'] . ' (' . $item['design']['tone'] . ( $item['sample'] ? ', still sample text' : '' ) . '): ' . mb_substr( (string) wp_json_encode( array_filter( $data ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ), 0, 900 );
	}

	/**
	 * @param array $talk
	 * @return string
	 */
	private static function talk( $talk ) {
		$text = '';

		foreach ( array_slice( $talk, -6 ) as $round ) {
			$text .= 'Owner: ' . $round['wish'] . "\nYou: " . $round['say'] . "\n";
		}

		return $text ? "\nEarlier in this conversation (already done):\n" . $text : '';
	}
}
