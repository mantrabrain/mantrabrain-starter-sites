<?php
/**
 * Looks at a website the way the studio does before a launch, for an app that cannot see it, and at the connection itself.
 *
 * @package Mantrio
 */

namespace Mantrio\Agent;

use Mantrio\Ai\Writer;
use Mantrio\Builder\Bar;
use Mantrio\Builder\Places;
use Mantrio\Builder\Sites;
use Mantrio\Core\Net;
use Mantrio\Design\Styles;
use Mantrio\Patterns\Library;

defined( 'ABSPATH' ) || exit;

/**
 * Check class.
 */
final class Check {

	/**
	 * @param array $site
	 * @return array to_do: has to be done before a launch. better: makes the website better.
	 */
	public static function website( $site ) {
		$must   = array();
		$better = array();
		$facts  = Sites::facts( $site );
		$linked = array();
		$reach  = '' !== $facts['phone'] || '' !== $facts['email'];
		$titles = array();
		$used   = array();
		$all    = array_merge( $site['pages'], 'own' === $site['frame'] ? array( array( 'id' => '', 'title' => 'header and footer', 'sections' => array( $site['header'], $site['footer'] ) ) ) : array() );

		foreach ( $all as $page ) {
			$name = '' === $page['id'] ? $page['title'] : 'page ' . $page['id'];

			if ( ! $page['sections'] ) {
				$must[] = "$name: there is nothing on it yet.";
				continue;
			}

			foreach ( $page['sections'] as $item ) {
				$where   = $name . ', section ' . $item['id'] . ' (' . $item['section'] . ')';
				$section = Library::get( $item['section'] );

				if ( ! $section ) {
					$must[] = "$where: the plugin it needs is switched off, so visitors do not see it.";
					continue;
				}
				if ( Writer::has_gap( $item['data'] ) ) {
					$must[] = "$where: there is a gap in square brackets. Ask the owner what belongs there.";
				} elseif ( ! empty( $item['sample'] ) ) {
					$must[] = in_array( $section['category'], Writer::SAMPLE, true )
						? "$where: reviews, prices or people. The owner has to confirm in the studio that they are true."
						: "$where: some of it is still sample text.";
				}
				if ( 'contact-hours' === $item['section'] ) {
					if ( 'facts' === ( isset( $item['data']['from'] ) ? $item['data']['from'] : '' ) ) {
						if ( '' === $facts['hours'] ) {
							$must['fact-hours'] = 'The fact "hours" is shown on the website, but nobody has given it. Ask the owner, then use update_facts with opening.';
						}
					} elseif ( ! empty( $facts['opening'] ) ) {
						$better[] = "$where: the hours are typed there by hand, although the facts have them day by day. Set \"from\" to \"facts\", then they are kept in one place.";
					}
				}
				if ( 'forms' === $section['category'] || 'contact-form' === $item['section'] ) {
					$reach = true;
				}

				if ( isset( $section['fields']['photo'] ) && empty( $item['data']['photo'] ) ) {
					$better[] = "$where: the place for the photo is empty. Look at find_photos, or take a layout without one.";
				}

				self::walk(
					$item['data'],
					$section['fields'],
					static function ( $value, $field ) use ( $site, $facts, $where, $page, &$must, &$linked, &$used ) {
						if ( 'photo' === $field['type'] && $value ) {
							$used[ (string) $value ][] = $where;
						}
						if ( 'url' === $field['type'] && is_string( $value ) && preg_match( '/^page:([a-z0-9-]+)/', $value, $m ) ) {
							$to = array_filter(
								$site['pages'],
								static function ( $row ) use ( $m ) {
									return $row['id'] === $m[1] || $row['slug'] === $m[1];
								}
							);
							if ( ! $to ) {
								$must[] = "$where: a link leads to the page \"{$m[1]}\", which does not exist.";
							} elseif ( current( $to )['id'] !== $page['id'] ) {
								$linked[ current( $to )['id'] ] = true;
							}
						}
						if ( 'url' === $field['type'] && Places::read( $value ) && Places::read( $value )[1] !== (string) $page['id'] ) {
							$linked[ Places::read( $value )[1] ] = true;
						}
						foreach ( is_string( $value ) && preg_match_all( '/\{(phone|email|address|hours)\}/', $value, $m ) ? $m[1] : array() as $fact ) {
							if ( '' === $facts[ $fact ] ) {
								$must[ 'fact-' . $fact ] = "The fact \"$fact\" is shown on the website, but nobody has given it. Ask the owner, then use update_facts.";
							}
						}
					}
				);
			}

			if ( '' === $page['id'] ) {
				continue;
			}

			$better = array_merge( $better, self::design( $page, $name ), self::phone( $page, $name ) );

			if ( '' === trim( $page['seo']['description'] ) ) {
				$better[] = "$name: no description for search engines. Write one with update_page.";
			}
			if ( mb_strlen( $page['seo']['title'] ) > 60 || mb_strlen( $page['seo']['description'] ) > 160 ) {
				$better[] = "$name: title or description for search engines is so long that it is cut off.";
			}

			$title = mb_strtolower( trim( '' !== $page['seo']['title'] ? $page['seo']['title'] : $page['title'] ) );
			if ( isset( $titles[ $title ] ) ) {
				$better[] = "$name: search engines see the same title as on the page {$titles[ $title ]}.";
			}
			$titles[ $title ] = $page['id'];
		}

		foreach ( Bar::missing( $site ) as $kind => $why ) {
			$must[] = "The contact bar has the button \"$kind\", which visitors do not see: $why";
		}
		foreach ( Places::lost( $site ) as $row ) {
			$where  = ( '' === $row['page'] ? 'what stands on every page' : 'page ' . $row['page'] ) . ( '' === $row['section'] ? '' : ', section ' . $row['section'] );
			$must[] = 'gone' === $row['what']
				? "$where: the link \"{$row['link']}\" leads to a section that is gone, so visitors come to the top of its page at best. Lead it to another section or page."
				: "$where: the link \"{$row['link']}\" leads to a place that does not exist. Write section:ID with the id of a section, as read_page shows it.";
		}
		if ( ! $reach ) {
			$must[] = 'Nobody can reach the business: there is no phone number, no email and no form.';
		}
		foreach ( 'site' === $site['scope'] ? $site['pages'] : array() as $page ) {
			if ( ! $page['home'] && ! $page['menu'] && ! isset( $linked[ $page['id'] ] ) ) {
				$better[] = "page {$page['id']}: nothing leads to it, neither the menu nor a link.";
			}
		}
		foreach ( $used as $photo => $places ) {
			if ( count( $places ) > 2 ) {
				$better[] = "The photo $photo stands in " . count( $places ) . ' places. Take others for some of them.';
			}
			if ( is_numeric( $photo ) && '' === trim( (string) get_post_meta( (int) $photo, '_wp_attachment_image_alt', true ) ) ) {
				$better[] = "The photo $photo has no description for people who cannot see it. The owner can write one in the media library.";
			}
		}

		if ( self::asks_people( $all ) && '' === get_privacy_policy_url() ) {
			$must['privacy'] = 'A form asks for personal data, and this site has no privacy page. The owner makes one in WordPress under Settings, Privacy. Do not write a legal text yourself.';
		}

		$better = array_merge( $better, self::claims( $site ), self::cart( $site ) );
		$must   = array_merge( $must, \Mantrio\Builder\Language::doubts( $site ) );
		$better = array_merge( \Mantrio\Builder\Language::missing( $site ), $better );

		if ( preg_match( '/^Just another .*site$/i', $facts['tagline'] ) || __( 'Just another WordPress site' ) === $facts['tagline'] ) { // phpcs:ignore WordPress.WP.I18n.MissingArgDomain -- Words of WordPress itself.
			$must['tagline'] = 'The fact "tagline" is still the sentence every new WordPress site has. Ask the owner what the business does, then use update_facts.';
		}

		if ( Styles::defaults()['colors'] === $site['styles']['colors'] ) {
			$better[] = 'The website still has the colours it begins with, like many others. Choose a look that fits the business with list_looks and change_look.';
		}

		$better = array_merge( $better, self::colors( $site['styles']['colors'] ) );

		return array(
			'to_do'  => array_slice( array_values( $must ), 0, 60 ),
			'better' => array_slice( array_values( array_unique( $better ) ), 0, 40 ),
			'read'   => 'Read your own texts once more. Is each claim from the owner, also small ones such as "for years", "experienced" or "all kinds"? Does each photo show something of this business? Take out what is not.',
			'next'   => $must || $better ? 'Do what you can. Ask the owner for what only they know, all questions at once.' : 'Nothing found. The owner can look at it in the studio and launch it there.',
		);
	}

	/**
	 * Whether visitors can send something.
	 *
	 * @param array[] $pages
	 * @return bool
	 */
	private static function asks_people( $pages ) {
		foreach ( $pages as $page ) {
			foreach ( $page['sections'] as $item ) {
				$section = Library::get( $item['section'] );

				if ( 'contact-form' === $item['section'] || ( $section && 'forms' === $section['category'] ) ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Sentences that promise something. Whoever writes for others invents them easily, and the owner has to stand by them.
	 *
	 * @param array $site
	 * @return string[]
	 */
	private static function claims( $site ) {
		$found = array();

		foreach ( $site['pages'] as $page ) {
			foreach ( $page['sections'] as $item ) {
				$section = Library::get( $item['section'] );

				if ( ! $section || count( $found ) >= 8 ) {
					continue;
				}

				self::texts(
					$item['data'],
					$section['fields'],
					static function ( $text ) use ( $item, $page, &$found ) {
						foreach ( preg_split( '/(?<=[.!?])\s+|\n/u', $text ) as $line ) {
							if ( preg_match( '/\d+\s*%|\b(guarantee[ds]?|award|certified|licen[cs]ed|insured|no\.? ?1|number one|the best|cheapest|lowest price|since (19|20)\d\d|years of|money back|free of charge|for free|within \d+|24\/7|garantiert|kostenlos|gratis|garantizado|garanti)\b/iu', $line ) && ! preg_match( '/^\s*\W?[^.!]*\?\s*$/u', $line ) ) {
								$found[] = "page {$page['id']}, section {$item['id']}: \"" . mb_substr( trim( $line ), 0, 110 ) . '"';
							}
						}
					}
				);
			}
		}

		return $found ? array( 'These sentences promise something. Ask the owner whether each is true, or take it out: ' . implode( '; ', array_slice( $found, 0, 8 ) ) . '.' ) : array();
	}

	/**
	 * A shop is on the site, but this website does not sell.
	 *
	 * @param array $site
	 * @return string[]
	 */
	private static function cart( $site ) {
		if ( 'own' !== $site['frame'] || empty( $site['header']['data']['cart'] ) || ! \Mantrio\Builder\Frame::cart() ) {
			return array();
		}

		if ( Content::sells( $site ) ) {
			return array();
		}

		return array( 'The header shows the cart of the shop, but no page of this website sells anything. If it is no shop, switch it off: update_section with the section of the header and cart false.' );
	}

	/**
	 * What makes a page look as if nobody had thought about it.
	 *
	 * @param array  $page
	 * @param string $name
	 * @return string[]
	 */
	private static function design( $page, $name ) {
		$say   = array();
		$kinds = array_column( $page['sections'], 'section' );
		$tones = array();
		$first = Library::get( $kinds[0] );
		$last  = Library::get( end( $kinds ) );
		$run   = 1;

		foreach ( $page['sections'] as $i => $item ) {
			$tones[] = $item['design']['tone'];

			if ( $i && $kinds[ $i - 1 ] === $item['section'] ) {
				$say[] = "$name: two sections \"{$item['section']}\" stand below each other. Take another layout for one, or put them together.";
			}

			// Two light ones flow into each other, but two coloured ones look like one very long section.
			if ( $i && 'light' !== $item['design']['tone'] && $tones[ $i - 1 ] === $item['design']['tone'] ) {
				$say[] = "$name, section {$item['id']}: it has the same background ({$item['design']['tone']}) as the one above, so both look like one block. Give one of them another background.";
			}

			$run = $i && $tones[ $i - 1 ] === $tones[ $i ] ? $run + 1 : 1;
			if ( 4 === $run ) {
				$say[] = "$name: four sections with the same background in a row. Give one of them another background.";
			}
		}

		if ( $first && ! in_array( $first['category'], array( 'hero', 'blog', 'shop', 'trips', 'courses' ), true ) && $page['home'] ) {
			$say[] = "$name: a home page begins better with an opening (purpose hero).";
		}
		if ( $last && count( $kinds ) > 3 && ! in_array( $last['category'], array( 'cta', 'contact', 'forms', 'faq', 'shop', 'trips', 'courses', 'blog', 'lists' ), true ) ) {
			$say[] = "$name: it ends without a next step. Close with a section of the purpose cta or contact.";
		}
		if ( count( $kinds ) > 11 ) {
			$say[] = "$name: with " . count( $kinds ) . ' sections it is very long. Few people read that far.';
		}

		return $say;
	}

	/**
	 * What goes wrong on a phone, as far as the content tells. How it looks there only a person can see.
	 *
	 * @param array  $page
	 * @param string $name
	 * @return string[]
	 */
	private static function phone( $page, $name ) {
		$say = array();

		foreach ( $page['sections'] as $item ) {
			$section = Library::get( $item['section'] );

			if ( ! $section || ( isset( $item['design']['hide'] ) && in_array( 'mobile', $item['design']['hide'], true ) ) ) {
				continue;
			}

			$where = $name . ', section ' . $item['id'] . ' (' . $item['section'] . '), on a phone';
			$count = array( 'buttons' => 0 );

			if ( isset( $item['data']['title'] ) && is_string( $item['data']['title'] ) && mb_strlen( Library::plain( $item['data']['title'] ) ) > 70 ) {
				$say[] = "$where: the title is " . mb_strlen( Library::plain( $item['data']['title'] ) ) . ' letters long and fills most of the screen. Say it in at most 60.';
			}
			if ( isset( $item['design']['m']['cols'] ) && $item['design']['m']['cols'] > 2 ) {
				$say[] = "$where: {$item['design']['m']['cols']} columns stand next to each other, too narrow to read. The owner can set one or two in the studio.";
			}

			self::texts(
				$item['data'],
				$section['fields'],
				static function ( $text, $field, $data ) use ( $where, &$say, &$count ) {
					$is_title = 'title' === $field || ( 'text' === $field && isset( $data['kind'] ) && 'title' === $data['kind'] );

					if ( 0 === strpos( $field, 'button' ) && ( ! isset( $data['kind'] ) || 'button' === $data['kind'] ) ) {
						$count['buttons']++;

						if ( mb_strlen( $text ) > 28 ) {
							$say[] = "$where: the button \"$text\" needs two lines. Two to four words are enough.";
						}
					}
					if ( 'cells' === $field && isset( $data['kind'] ) && 'table' === $data['kind'] ) {
						$columns = 1;
						foreach ( explode( "\n", $text ) as $row ) {
							$columns = max( $columns, 1 + substr_count( $row, '|' ) );
						}
						if ( $columns > 3 ) {
							$say[] = "$where: a table with $columns columns has to be moved sideways. Three columns fit, or take a list.";
						}
					}

					$word = self::long_word( $text );
					if ( mb_strlen( $word ) > ( $is_title ? 20 : 34 ) ) {
						$say[] = "$where: \"" . mb_substr( $word, 0, 60 ) . '" is too long for one line' . ( $is_title ? ' of a title' : '' ) . ' and breaks in the middle. Take a shorter word, or put a hyphen into it.';
					}
				}
			);

			// Prices have a button each, and so do cards. Many in one place without a list are too many.
			$lists = array_filter( $item['data'], 'is_array' );
			$most  = 'free' === $section['category'] ? 4 : 3;
			if ( $count['buttons'] > $most && ( 'free' === $section['category'] || ! $lists ) ) {
				$say[] = "$where: {$count['buttons']} buttons stand below each other. Keep the one or two that matter.";
			}

			foreach ( $section['fields'] as $list => $field ) {
				if ( 'items' !== $field['type'] || empty( $item['data'][ $list ] ) ) {
					continue;
				}

				$rows = $item['data'][ $list ];

				if ( count( $rows ) > 8 && in_array( $section['category'], array( 'services', 'features', 'testimonials', 'team', 'pricing' ), true ) ) {
					$say[] = "$where: " . count( $rows ) . ' entries stand below each other. Six are enough, or divide them into two pages.';
				}
				if ( isset( $field['fields']['photo'] ) && ! isset( $field['fields']['kind'] ) ) {
					$empty = array();
					foreach ( array_values( $rows ) as $i => $row ) {
						if ( empty( $row['photo'] ) ) {
							$empty[] = $i + 1;
						}
					}
					if ( $empty && count( $empty ) < count( $rows ) ) {
						$say[] = $name . ', section ' . $item['id'] . ' (' . $item['section'] . '): some entries have a photo, number ' . implode( ', ', $empty ) . ' not. Give all of them one, or none.';
					}
				}
			}
		}

		return $say;
	}

	/**
	 * Each text of a section, with the name of its field and what stands beside it.
	 *
	 * @param array    $data
	 * @param array    $fields
	 * @param callable $work
	 */
	private static function texts( $data, $fields, $work ) {
		foreach ( $fields as $name => $field ) {
			if ( empty( $data[ $name ] ) || ( isset( $field['for'], $data['kind'] ) && ! in_array( $data['kind'], $field['for'], true ) ) ) {
				continue;
			}
			if ( 'items' === $field['type'] ) {
				foreach ( $data[ $name ] as $entry ) {
					self::texts( $entry, $field['fields'], $work );
				}
			} elseif ( in_array( $field['type'], array( 'text', 'long' ), true ) && is_string( $data[ $name ] ) ) {
				$work( Library::plain( $data[ $name ] ), $name, $data );
			}
		}
	}

	/**
	 * The longest word that cannot break. Addresses do not count, nor do languages that write without spaces.
	 *
	 * @param string $text
	 * @return string
	 */
	private static function long_word( $text ) {
		$long = '';

		foreach ( preg_split( '~[\s\-/|\x{2010}-\x{2015}\x{00AD}\x{200B}]+~u', $text ) as $word ) {
			if ( mb_strlen( $word ) > mb_strlen( $long ) && ! preg_match( '/[@{}]|\.\w|www|[\p{Han}\p{Hiragana}\p{Katakana}\p{Thai}\p{Lao}\p{Khmer}\p{Myanmar}\p{Tibetan}]/u', $word ) ) {
				$long = $word;
			}
		}

		return $long;
	}

	/**
	 * Colours that are hard to read on each other.
	 *
	 * @param string[] $colors
	 * @return string[]
	 */
	public static function colors( $colors ) {
		$say = array();

		foreach ( array( array( 'text', 'base', 4.5 ), array( 'text', 'soft', 4.5 ), array( 'ink', 'base', 3 ), array( 'on-primary', 'primary', 4.5 ) ) as $pair ) {
			$is = Styles::contrast( $colors[ $pair[0] ], $colors[ $pair[1] ] );

			if ( $is < $pair[2] ) {
				$say[] = "The colour {$pair[0]} is hard to read on {$pair[1]}: contrast " . round( $is, 1 ) . ", needed {$pair[2]}.";
			}
		}

		return $say;
	}

	/**
	 * Each value of a section with its field.
	 *
	 * @param array    $data
	 * @param array    $fields
	 * @param callable $work
	 */
	private static function walk( $data, $fields, $work ) {
		foreach ( $fields as $name => $field ) {
			if ( ! isset( $data[ $name ] ) || ( isset( $field['for'], $data['kind'] ) && ! in_array( $data['kind'], $field['for'], true ) ) ) {
				continue;
			}
			if ( 'items' === $field['type'] ) {
				foreach ( $data[ $name ] as $entry ) {
					self::walk( $entry, $field['fields'], $work );
				}
			} else {
				$work( $data[ $name ], $field );
			}
		}
	}

	/*
	 * The connection.
	 */

	/**
	 * Whether an app can reach this site. The site asks itself, first without a key and then with a wrong one, and looks at
	 * everything an app needs to sign in.
	 *
	 * @return array[] ok (true, false or null when nobody can say), text, step (what the owner can do) or nothing.
	 */
	public static function connection() {
		$url  = Agent::url();
		$host = (string) wp_parse_url( $url, PHP_URL_HOST );
		$ip   = filter_var( $host, FILTER_VALIDATE_IP ) ? $host : gethostbyname( $host );
		$list = array();
		$is_s = 'https' === wp_parse_url( $url, PHP_URL_SCHEME );
		$say  = static function ( $ok, $text, $step = '' ) use ( &$list ) {
			$list[] = array( 'ok' => $ok, 'text' => $text, 'step' => $step );
		};

		if ( Net::is_public_ip( $ip ) ) {
			$say( true, __( 'The site has a public address.', 'mantrabrain-starter-sites' ) );
		} else {
			$say( false, __( 'This site runs on your computer or in a private network. Claude and ChatGPT in the browser cannot reach it.', 'mantrabrain-starter-sites' ), __( 'Use a program on the same computer, such as Claude Code or Cursor. Or do this on the site your visitors see.', 'mantrabrain-starter-sites' ) );
		}
		if ( $is_s ) {
			$say( true, __( 'The connection is encrypted (https).', 'mantrabrain-starter-sites' ) );
		} else {
			$say( false, __( 'The site has no https. Claude and ChatGPT need it, and without it others in your network could read the key.', 'mantrabrain-starter-sites' ), __( 'Ask your host for a certificate. Most give one free of charge. Then write https into both addresses under Settings, General.', 'mantrabrain-starter-sites' ) );
		}

		if ( ! Agent::is_on() ) {
			return $list;
		}

		$ping   = (string) wp_json_encode( array( 'jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping' ) );
		$answer = self::ask( $url, $ping, array(), $is_s );

		if ( is_wp_error( $answer ) && $is_s && preg_match( '/ssl|certificate/i', $answer->get_error_message() ) ) {
			$say( false, __( 'The certificate of the site is not accepted. Apps refuse such a connection.', 'mantrabrain-starter-sites' ), __( 'Ask your host to renew or repair the certificate, with all its parts.', 'mantrabrain-starter-sites' ) );
			$answer = self::ask( $url, $ping );
		}
		if ( is_wp_error( $answer ) ) {
			$say( null, __( 'The site could not call itself, so the rest cannot be checked from here. That alone does not stop an app.', 'mantrabrain-starter-sites' ), __( 'Try to connect an app. If it does not work, ask your host whether the site may send requests to its own address.', 'mantrabrain-starter-sites' ) );

			return $list;
		}

		$names = static function ( $answer ) {
			return (string) self::header( $answer, 'www-authenticate' );
		};

		if ( 401 === (int) wp_remote_retrieve_response_code( $answer ) && false !== strpos( $names( $answer ), 'resource_metadata' ) ) {
			$say( true, __( 'The address for the app answers.', 'mantrabrain-starter-sites' ) );

			// The key is wrong on purpose. When it arrives, the answer says so.
			$answer = self::ask( $url, $ping, array( 'Authorization' => 'Bearer mantrio_k_test0000_' . str_repeat( 'x', 43 ) ) );
			if ( ! is_wp_error( $answer ) && false !== strpos( $names( $answer ), 'invalid_token' ) ) {
				$say( true, __( 'Keys arrive at WordPress.', 'mantrabrain-starter-sites' ) );
			} else {
				$say( false, __( 'Your server takes the key out of the request.', 'mantrabrain-starter-sites' ), __( 'Ask your host to pass on the header "Authorization". Until then Claude Code and Cursor work with the header "X-Mantrio-Key" and the key alone.', 'mantrabrain-starter-sites' ) );
			}
		} else {
			self::blame( $answer, __( 'The address for the app is blocked.', 'mantrabrain-starter-sites' ), $say );
		}

		self::signing_in( $say );

		$say( null, __( 'The site has asked itself. A firewall in front of it can still treat Claude or ChatGPT in another way, and that does not show from here. Only a try with the app does.', 'mantrabrain-starter-sites' ) );

		return $list;
	}

	/**
	 * What an app needs so that a person can say yes: the files that describe the way, the routes, and the page.
	 *
	 * @param callable $say
	 */
	private static function signing_in( $say ) {
		$until = time() + 25;
		$base  = OAuth::issuer();
		$bad   = null;

		// Address, what is sent, and a word that only our answer has. Nothing is made: what is sent is not enough for it.
		$routes = array(
			array( OAuth::resource_url(), null, 'authorization_servers' ),
			array( $base . '/.well-known/oauth-authorization-server', null, 'token_endpoint' ),
			array( $base . '/register', '{}', 'invalid_redirect_uri' ),
			array( $base . '/token', '{}', 'unsupported_grant_type' ),
		);

		foreach ( $routes as $route ) {
			if ( time() > $until ) {
				$say( null, __( 'The site answers very slowly, so the check ended early.', 'mantrabrain-starter-sites' ), __( 'Try it again later.', 'mantrabrain-starter-sites' ) );

				return;
			}

			$answer = self::ask( $route[0], $route[1] );

			if ( is_wp_error( $answer ) || ! self::has( $answer, $route[2] ) ) {
				$bad = $answer;
				break;
			}
		}

		if ( null === $bad ) {
			$say( true, __( 'Apps can sign in: the addresses for that answer.', 'mantrabrain-starter-sites' ) );
		} else {
			self::blame( $bad, __( 'Apps cannot sign in: an address they need for that is blocked. A key still works, for example in Claude Code.', 'mantrabrain-starter-sites' ), $say );
		}

		// The page on which a person says yes. Nobody is signed in here, so it leads to the sign-in of WordPress.
		$answer = self::ask( OAuth::page_url(), null );
		if ( is_wp_error( $answer ) || ! in_array( (int) wp_remote_retrieve_response_code( $answer ), array( 301, 302, 303, 307 ), true ) ) {
			self::blame( $answer, __( 'The page on which you allow an app does not open.', 'mantrabrain-starter-sites' ), $say );
		} else {
			$say( true, __( 'The page on which you allow an app opens.', 'mantrabrain-starter-sites' ) );
		}

		// Some apps also look at the root of the site. The first answer has told them where to look, so most do without.
		$root  = home_url();
		$parts = wp_parse_url( $root );
		$root  = $parts['scheme'] . '://' . $parts['host'] . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );
		$files = array(
			'/.well-known/oauth-protected-resource' . wp_parse_url( Agent::url(), PHP_URL_PATH ) => 'authorization_servers',
			'/.well-known/oauth-authorization-server' . wp_parse_url( $base, PHP_URL_PATH ) => 'token_endpoint',
		);

		foreach ( $files as $path => $word ) {
			$answer = self::ask( $root . $path, null );

			if ( is_wp_error( $answer ) || ! self::has( $answer, $word ) ) {
				/* translators: %s: /.well-known/ */
				$say( null, sprintf( __( 'Addresses that begin with %s do not reach WordPress. Often the host keeps them for itself. Most apps find their way without them.', 'mantrabrain-starter-sites' ), '/.well-known/' ), sprintf( /* translators: %s: /.well-known/oauth- */ __( 'Only if an app cannot sign in: ask your host to pass addresses that begin with %s on to WordPress.', 'mantrabrain-starter-sites' ), '/.well-known/oauth-' ) );

				return;
			}
		}

		$say( true, __( 'Apps that look at the root of the site find the way, too.', 'mantrabrain-starter-sites' ) );
	}

	/**
	 * @param string      $url
	 * @param string|null $body    Nothing for GET.
	 * @param string[]    $headers
	 * @param bool        $strict  Whether the certificate has to be right.
	 * @return array|\WP_Error
	 */
	private static function ask( $url, $body = null, $headers = array(), $strict = false ) {
		return wp_remote_request(
			$url,
			array(
				'method'      => null === $body ? 'GET' : 'POST',
				'timeout'     => 8,
				'redirection' => 0,
				'sslverify'   => $strict || apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Of WordPress.
				'headers'     => $headers + array( 'Accept' => 'application/json, text/event-stream' ) + ( null === $body ? array() : array( 'Content-Type' => 'application/json' ) ),
				'body'        => $body,
			)
		);
	}

	/**
	 * @param array  $answer
	 * @param string $name
	 * @return string
	 */
	private static function header( $answer, $name ) {
		$value = wp_remote_retrieve_header( $answer, $name );

		return is_array( $value ) ? implode( ', ', $value ) : (string) $value;
	}

	/**
	 * @param array  $answer
	 * @param string $word
	 * @return bool Whether it is JSON with this word in it, and so from us.
	 */
	private static function has( $answer, $word ) {
		$body = wp_remote_retrieve_body( $answer );

		return is_array( json_decode( $body, true ) ) && false !== strpos( $body, '"' . $word . '"' );
	}

	/**
	 * Name what most likely stands in the way, and one thing to do about it.
	 *
	 * @param array|\WP_Error $answer
	 * @param string          $text
	 * @param callable        $say
	 */
	private static function blame( $answer, $text, $say ) {
		list( $why, $step ) = self::cause( $answer );

		$say( false, $text . ' ' . $why, $step );
	}

	/**
	 * @param array|\WP_Error $answer
	 * @return string[] What it is, what to do.
	 */
	private static function cause( $answer ) {
		if ( is_wp_error( $answer ) ) {
			return array( __( 'It gave no answer in time.', 'mantrabrain-starter-sites' ), __( 'Check it again in a minute. If it stays like this, ask your host.', 'mantrabrain-starter-sites' ) );
		}

		$code   = (int) wp_remote_retrieve_response_code( $answer );
		$body   = substr( (string) wp_remote_retrieve_body( $answer ), 0, 60000 );
		$json   = json_decode( $body, true );
		$server = self::header( $answer, 'server' );
		$paths  = '/wp-json/' . \Mantrio\Rest\Api::SPACE . '/';
		$has    = static function ( $words ) use ( $body ) {
			return (bool) preg_match( '/' . $words . '/i', $body );
		};

		if ( self::header( $answer, 'cf-mitigated' ) || ( $code >= 400 && $has( 'cf-error-details|cf-chl|challenge-platform|Attention Required! \| Cloudflare|Just a moment\.\.\.' ) ) ) {
			/* translators: %s: address such as /wp-json/mantrio/v1/ */
			return array( __( 'It looks like the protection of Cloudflare.', 'mantrabrain-starter-sites' ), sprintf( __( 'In Cloudflare, open Security and make a rule that skips the checks for addresses that contain %s', 'mantrabrain-starter-sites' ), $paths ) );
		}
		if ( 401 === $code && preg_match( '/^\s*(basic|digest)/i', self::header( $answer, 'www-authenticate' ) ) ) {
			return array( __( 'The whole site asks for a password.', 'mantrabrain-starter-sites' ), __( 'Your host or a file called .htaccess has set it, often on test sites. Take the password away, or connect an app to the site without one.', 'mantrabrain-starter-sites' ) );
		}
		if ( $has( 'wordfence' ) ) {
			return array( __( 'It looks like the plugin Wordfence.', 'mantrabrain-starter-sites' ), __( 'In WordPress, open Wordfence, Firewall, set it to learning mode, check here again, and set it back.', 'mantrabrain-starter-sites' ) );
		}
		if ( $code >= 400 && ( self::header( $answer, 'x-sucuri-id' ) || false !== stripos( $server, 'sucuri' ) ) && $has( 'sucuri' ) ) {
			/* translators: %s: address such as /wp-json/mantrio/v1/ */
			return array( __( 'It looks like the firewall of Sucuri.', 'mantrabrain-starter-sites' ), sprintf( __( 'In Sucuri, open the settings of the firewall and allow the address %s', 'mantrabrain-starter-sites' ), $paths ) );
		}
		if ( $code >= 400 && ( 406 === $code || $has( 'mod_security|modsecurity|imunify360' ) || false !== stripos( $server, 'imunify360' ) ) ) {
			/* translators: %s: address such as /wp-json/mantrio/v1/ */
			return array( __( 'It looks like a firewall of your host (ModSecurity or the like).', 'mantrabrain-starter-sites' ), sprintf( __( 'Write to your host: "Please make an exception in ModSecurity for %s"', 'mantrabrain-starter-sites' ), $paths ) );
		}
		if ( is_array( $json ) && isset( $json['code'] ) && in_array( $code, array( 401, 403 ), true ) ) {
			return array( __( 'A plugin on this site closes the REST API of WordPress to visitors.', 'mantrabrain-starter-sites' ), __( 'Look in your security plugins for a setting called REST API, and allow it, or at least "mantrio".', 'mantrabrain-starter-sites' ) );
		}
		if ( 404 === $code ) {
			return array( __( 'WordPress does not find it (404).', 'mantrabrain-starter-sites' ), __( 'Open Settings, Permalinks, press Save, and check again. If it stays like this, a security plugin or your host hides the address.', 'mantrabrain-starter-sites' ) );
		}
		if ( $code >= 300 && $code < 400 ) {
			/* translators: %s: address */
			return array( sprintf( __( 'It leads to another address: %s', 'mantrabrain-starter-sites' ), esc_url_raw( self::header( $answer, 'location' ) ) ), __( 'Under Settings, General, write both addresses exactly as your visitors see them, with or without www.', 'mantrabrain-starter-sites' ) );
		}
		if ( 503 === $code ) {
			return array( __( 'The site is closed at the moment (503), for example for maintenance.', 'mantrabrain-starter-sites' ), __( 'Switch off the plugin that shows "Maintenance" or "Coming soon", or wait until an update is done.', 'mantrabrain-starter-sites' ) );
		}
		if ( $code >= 500 ) {
			/* translators: %d: number such as 500 */
			return array( sprintf( __( 'The server stops with an error (%d).', 'mantrabrain-starter-sites' ), $code ), __( 'Ask your host for the last entry of the error log.', 'mantrabrain-starter-sites' ) );
		}
		if ( 200 === $code ) {
			return array( __( 'Another page answers in its place.', 'mantrabrain-starter-sites' ), __( 'Look for a plugin that shows "Coming soon" or keeps copies of pages, and leave addresses with /wp-json/ and /mantrio-connect/ out there.', 'mantrabrain-starter-sites' ) );
		}

		return array(
			/* translators: %d: number such as 403 */
			sprintf( __( 'The answer is %d, without a sign who sends it. Often it is a security plugin or a firewall of the host.', 'mantrabrain-starter-sites' ), $code ),
			/* translators: %s: address such as /wp-json/mantrio/v1/ */
			sprintf( __( 'Switch off your security plugin for a minute and check again. If nothing changes, ask your host to allow %s', 'mantrabrain-starter-sites' ), $paths ),
		);
	}
}
