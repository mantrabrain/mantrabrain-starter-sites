<?php
/**
 * What an app writes into a section: which fields there are, and what of an answer is taken.
 *
 * An app never writes HTML or blocks. It fills fields, and each value is checked like the input of a person. What could not
 * be taken is said, so that the app can put it right.
 *
 * @package Mantrio
 */

namespace Mantrio\Agent;

use Mantrio\Ai\Writer;
use Mantrio\Builder\Photos;
use Mantrio\Builder\Sites;
use Mantrio\Design\Classes;
use Mantrio\Forms\Questions;
use Mantrio\Lists\Lists;
use Mantrio\Patterns\Library;
use Mantrio\Patterns\Review;

defined( 'ABSPATH' ) || exit;

/**
 * Content class.
 */
final class Content {

	/** Fields that need a choice only the studio offers. They keep what they have. */
	const STUDIO = array( 'pick', 'look', 'listorder', 'listfields', 'listcat', 'pattern', 'pages', 'entrytype', 'entrygroup', 'entrykey', 'category', 'product', 'shortcode' );

	/**
	 * Sections an app may add.
	 *
	 * @return array[]
	 */
	public static function kinds() {
		return Writer::sections();
	}

	/**
	 * Fields as a schema.
	 *
	 * @param array $fields
	 * @return array
	 */
	private static function schema( $fields ) {
		$schema = array();

		foreach ( $fields as $name => $field ) {
			if ( ( isset( $field['ai'] ) && ! $field['ai'] ) || in_array( $field['type'], self::STUDIO, true ) ) {
				continue;
			}

			switch ( $field['type'] ) {
				case 'items':
					$schema[ $name ] = array( 'type' => 'array', 'items' => array( 'type' => 'object', 'properties' => self::schema( $field['fields'] ) ) );
					break;
				case 'toggle':
					$schema[ $name ] = array( 'type' => 'boolean' );
					break;
				case 'choice':
					$schema[ $name ] = array( 'type' => 'string', 'enum' => array_map( 'strval', $field['choices'] ) );
					break;
				case 'kind':
					$schema[ $name ] = array( 'type' => 'string', 'enum' => array_values( array_diff( $field['choices'], array( 'shortcode' ), array_diff( Questions::KEEP, array_keys( Questions::kinds() ) ) ) ) );
					break;
				case 'list':
					$schema[ $name ] = array( 'type' => 'string', 'enum' => array_map( 'strval', array_keys( Lists::all() ) ) );
					break;
				case 'icon':
					$schema[ $name ] = array( 'type' => 'string', 'enum' => array_keys( Classes::icons() ) );
					break;
				default:
					$schema[ $name ] = array( 'type' => 'string' );
			}
		}

		return $schema;
	}

	/**
	 * The fields of a section in few words, for an app to read.
	 *
	 * @param array $fields
	 * @return array
	 */
	public static function describe( $fields ) {
		$text   = array();
		$schema = self::schema( $fields );

		foreach ( $schema as $name => $one ) {
			$field = $fields[ $name ];
			$about = isset( $field['about'] ) ? '. ' . $field['about'] : '';

			if ( 'items' === $field['type'] ) {
				$text[ $name ] = array( 'up to ' . ( isset( $field['max'] ) ? $field['max'] : 12 ) . ' of' => self::describe( $field['fields'] ) );
				continue;
			}

			$words = array( 'text' => 'one line', 'long' => 'text', 'url' => 'link', 'address' => 'https address', 'photo' => 'photo', 'icon' => 'icon', 'day' => 'YYYY-MM-DD', 'toggle' => 'true or false', 'term' => 'name of a category of posts, or empty for all' );

			if ( 'amount' === $field['type'] ) {
				$word = 'number from ' . $field['min'] . ' to ' . $field['max'];
			} elseif ( isset( $one['enum'] ) && 'icon' !== $field['type'] ) {
				$word = 'one of: ' . implode( ', ', $one['enum'] );
			} else {
				$word = isset( $words[ $field['type'] ] ) ? $words[ $field['type'] ] : 'text';
			}

			if ( 'spot' === $field['type'] ) {
				$word  = 'point, see rules';
				$about = '';
			} elseif ( 'eyebrow' === $name ) {
				$about = '. One to three words above the title, or empty';
			} elseif ( 'title' === $name && 'text' === $field['type'] && ! $about ) {
				$about = '. At most nine words';
			} elseif ( 'points' === $name || 'options' === $name ) {
				$about = $about ? $about : '. One in each line';
			}
			if ( isset( $field['for'] ) ) {
				$about .= '. Only for ' . implode( ', ', $field['for'] );
			}

			$text[ $name ] = $word . $about;
		}

		return $text;
	}

	/**
	 * Content of a section as an app may see it.
	 *
	 * @param array $item
	 * @return array
	 */
	public static function show( $item ) {
		$section = Library::get( $item['section'] );
		$line    = array( 'id' => $item['id'], 'kind' => $item['section'], 'background' => $item['design']['tone'], 'space' => $item['design']['space'] );

		$shape = Shape::show( $item['design'] );
		if ( $shape ) {
			$line['design'] = $shape;
		}
		if ( ! empty( $item['sample'] ) ) {
			$line['owner_confirms'] = true;
		}
		if ( ! empty( $item['twin'] ) ) {
			$line['same_section_on_several_pages'] = true;
		}
		if ( ! $section ) {
			return $line + array( 'note' => 'The plugin this section needs is switched off. Leave it as it is.' );
		}

		$line['content'] = self::known( $item['data'], self::schema( $section['fields'] ) );

		return $line;
	}

	/**
	 * Only what an app can write, too, and nothing empty.
	 *
	 * @param array $data
	 * @param array $schema
	 * @return array|\stdClass
	 */
	private static function known( $data, $schema ) {
		$list = array();

		foreach ( $schema as $name => $one ) {
			if ( ! isset( $data[ $name ] ) || '' === $data[ $name ] || array() === $data[ $name ] ) {
				continue;
			}

			$list[ $name ] = 'array' === $one['type']
				? array_map(
					static function ( $entry ) use ( $one ) {
						return self::known( $entry, $one['items']['properties'] );
					},
					$data[ $name ]
				)
				: ( is_string( $data[ $name ] ) ? str_replace( '<br>', "\n", $data[ $name ] ) : $data[ $name ] );
		}

		return $list ? $list : new \stdClass();
	}

	/**
	 * What a section is called.
	 *
	 * @param array $item
	 * @return string
	 */
	public static function name( $item ) {
		$title   = '';
		$section = Library::get( $item['section'] );

		if ( ! empty( $item['data']['title'] ) && is_string( $item['data']['title'] ) ) {
			$title = trim( Library::plain( $item['data']['title'] ) );
		}

		return mb_substr( '' !== $title ? $title : ( $section ? $section['title'] : $item['section'] ), 0, 60 );
	}

	/**
	 * A section with what an app has written.
	 *
	 * @param array      $site
	 * @param string     $slug
	 * @param mixed      $content
	 * @param array|null $item    The section until now. What the app leaves out stays.
	 * @param string[]   $notes   What could not be taken.
	 * @return array Section for the document.
	 */
	public static function take( $site, $slug, $content, $item, &$notes ) {
		$section = Library::get( $slug );
		$content = is_array( $content ) ? $content : array();
		$fit     = Writer::fit( $content, array( 'type' => 'object', 'properties' => self::schema( $section['fields'] ) ) );
		$fit     = is_array( $fit ) ? $fit : array();
		self::missing( $content, $fit, '', $notes );
		$fit = self::screen( $fit, $section['fields'], $site, '', $notes );

		$data = $item ? self::carry( $fit, $item['data'], $section['fields'] ) : self::begin( $fit, $section['fields'] );
		$data = self::mend( $data, $section['fields'], $site, '', $notes );

		foreach ( $item ? $section['fields'] : array() as $name => $field ) {
			if ( 'items' === $field['type'] && isset( $fit[ $name ], $item['data'][ $name ] ) && count( $data[ $name ] ) < count( $item['data'][ $name ] ) ) {
				$notes[] = "$name: there were " . count( $item['data'][ $name ] ) . ' entries before, now there are ' . count( $data[ $name ] ) . '. A list is sent whole. If you wanted to change only some of them, use undo_change, then change_entry.';
			}
		}

		return self::finish( $site, $slug, $section, $data, $item, $fit, $notes );
	}

	/**
	 * Add, change, move or remove one entry of a list, and leave the others as they are.
	 *
	 * @param array    $site
	 * @param array    $item
	 * @param array    $wish  do, list, entry (counted from 1), content, to.
	 * @param string[] $notes
	 * @return array|\WP_Error Section for the document.
	 */
	public static function entry( $site, $item, $wish, &$notes ) {
		$section = Library::get( $item['section'] );
		$schema  = self::schema( $section['fields'] );
		$lists   = array_keys( wp_list_filter( $schema, array( 'type' => 'array' ) ) );
		$list    = isset( $wish['list'] ) && '' !== $wish['list'] ? $wish['list'] : ( 1 === count( $lists ) ? $lists[0] : '' );

		if ( ! $lists ) {
			return new \WP_Error( 'no_list', 'This section has no list. Use update_section.' );
		}
		if ( ! in_array( $list, $lists, true ) ) {
			return new \WP_Error( 'no_list', 'Say which list. There are: ' . implode( ', ', $lists ) . '.' );
		}

		$field = $section['fields'][ $list ];
		$rows  = isset( $item['data'][ $list ] ) ? array_values( $item['data'][ $list ] ) : array();
		$most  = isset( $field['max'] ) ? $field['max'] : 12;
		$do    = $wish['do'];
		$at    = isset( $wish['entry'] ) ? (int) $wish['entry'] - 1 : -1;
		$to    = isset( $wish['to'] ) ? max( 0, (int) $wish['to'] - 1 ) : count( $rows );

		if ( 'add' !== $do && ! isset( $rows[ $at ] ) ) {
			return new \WP_Error( 'no_entry', 'There is no such entry. "' . $list . '" has ' . count( $rows ) . ', and the first is number 1.' );
		}

		if ( 'remove' === $do ) {
			array_splice( $rows, $at, 1 );
		} elseif ( 'move' === $do ) {
			$row = array_splice( $rows, $at, 1 );
			array_splice( $rows, $to, 0, $row );
		} else {
			$sent = isset( $wish['content'] ) && is_array( $wish['content'] ) ? $wish['content'] : array();
			$new  = Writer::fit( $sent, $schema[ $list ]['items'] );
			$new  = is_array( $new ) ? $new : array();
			self::missing( $sent, $new, "$list.", $notes );
			$new = self::screen( $new, $field['fields'], $site, "$list.", $notes );

			if ( ! $new ) {
				return new \WP_Error( 'no_content', 'Nothing of the content fits this list. Look at describe_sections.' );
			}
			if ( 'add' === $do ) {
				if ( count( $rows ) >= $most ) {
					return new \WP_Error( 'full', "\"$list\" has room for $most entries, and it is full." );
				}
				array_splice( $rows, $to, 0, array( self::begin( $new, $field['fields'] ) ) );
			} else {
				$rows[ $at ] = self::carry( $new, $rows[ $at ], $field['fields'] );
			}
		}

		$data          = $item['data'];
		$data[ $list ] = $rows;

		return self::finish( $site, $item['section'], $section, $data, $item, array(), $notes );
	}

	/**
	 * What every section goes through at the end.
	 *
	 * @param array      $site
	 * @param string     $slug
	 * @param array      $section
	 * @param array      $data
	 * @param array|null $item
	 * @param array      $fit     What the app has sent.
	 * @param string[]   $notes
	 * @return array
	 */
	private static function finish( $site, $slug, $section, $data, $item, $fit, &$notes ) {

		// Where a phone number or an address belongs, only the fact itself stands. It is written once, for all pages.
		foreach ( $section['fields'] as $name => $field ) {
			if ( isset( $fit[ $name ], $field['default'] ) && is_string( $field['default'] ) && preg_match( '/^\{(phone|email|address|hours)\}$/', $field['default'], $m ) && '' !== $data[ $name ] && false === strpos( $data[ $name ], '{' ) ) {
				if ( trim( $data[ $name ] ) !== $site['facts'][ $m[1] ] ) {
					$notes[] = "$name: this place shows the fact {" . $m[1] . '}. Change it with update_facts.';
				}
				$data[ $name ] = $item && isset( $item['data'][ $name ] ) ? $item['data'][ $name ] : $field['default'];
			}
		}

		$clean  = Library::clean_data( $data, $section['fields'] );
		$own    = $item ? Review::keep( $clean, $item['data'] ) : $clean;

		if ( $own !== $clean ) {
			$clean   = $own;
			$notes[] = 'items: a customer has sent some of these reviews with a form. They stay as they are, and get no role and no photo from you. You can move them or take them out.';
		}

		$claims = in_array( $section['category'], Writer::SAMPLE, true );
		$sample = $item ? ! empty( $item['sample'] ) && ( $claims || self::is_partly( $item['data'], $fit, $section['fields'] ) ) : $claims;

		// The owner has confirmed other words than these.
		if ( $item && $claims && self::texts( $clean, $section['fields'] ) !== self::texts( Library::clean_data( $item['data'], $section['fields'] ), $section['fields'] ) ) {
			$sample = true;
		}

		$new = array(
			'section' => $slug,
			'data'    => $clean,
			'design'  => $item ? $item['design'] : Library::clean_design( array(), $section ),
			// Reviews, prices and people have to be looked at by the owner.
			'sample'  => $sample || Writer::has_gap( $clean ),
		);

		return $item ? array_merge( $item, $new ) : $new;
	}

	/**
	 * Everything in a section that claims something: its words and its photos.
	 *
	 * @param array $data
	 * @param array $fields
	 * @return array
	 */
	private static function texts( $data, $fields ) {
		$list = array();

		foreach ( $fields as $name => $field ) {
			if ( ! isset( $data[ $name ] ) ) {
				continue;
			}
			if ( 'items' === $field['type'] ) {
				foreach ( $data[ $name ] as $entry ) {
					$list[ $name ][] = self::texts( $entry, $field['fields'] );
				}
			} elseif ( in_array( $field['type'], array( 'text', 'long' ), true ) || ( 'photo' === $field['type'] && $data[ $name ] ) || 'stars' === $name ) {
				$list[ $name ] = (string) $data[ $name ];
			}
		}

		return $list;
	}

	/**
	 * Whether some of the example texts are still there after an app has written.
	 *
	 * @param array $was
	 * @param array $new
	 * @param array $fields
	 * @return bool
	 */
	private static function is_partly( $was, $new, $fields ) {
		foreach ( self::schema( $fields ) as $name => $one ) {
			$is_text = in_array( $fields[ $name ]['type'], array( 'text', 'long', 'items' ), true ) && ! empty( $was[ $name ] );

			if ( $is_text && ! isset( $new[ $name ] ) && ! ( is_string( $was[ $name ] ) && preg_match( '/^\{\w+\}$/', $was[ $name ] ) ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * A new section begins empty. Only what is no text begins as in the example.
	 *
	 * @param array $data
	 * @param array $fields
	 * @return array
	 */
	private static function begin( $data, $fields ) {
		foreach ( $fields as $name => $field ) {
			if ( isset( $data[ $name ] ) || ! isset( $field['default'] ) ) {
				continue;
			}

			$is_text = in_array( $field['type'], array( 'text', 'long', 'url', 'items', 'photo' ), true );

			if ( 'formname' === $name ) {
				$data[ $name ] = ! empty( $data['title'] ) ? $data['title'] : $field['default'];
			} elseif ( ! $is_text || ( isset( $field['ai'] ) && ! $field['ai'] ) || ( is_string( $field['default'] ) && preg_match( '/^\{\w+\}$/', $field['default'] ) ) ) {
				$data[ $name ] = $field['default'];
			}
		}

		return $data;
	}

	/**
	 * What the app has left out stays as it was, also inside the entries of a list: each one finds its earlier self by its
	 * words.
	 *
	 * @param array $new
	 * @param array $old
	 * @param array $fields
	 * @return array
	 */
	private static function carry( $new, $old, $fields ) {
		foreach ( $fields as $name => $field ) {
			if ( ! isset( $old[ $name ] ) ) {
				continue;
			}

			if ( ! isset( $new[ $name ] ) ) {
				$new[ $name ] = $old[ $name ];
			} elseif ( 'items' === $field['type'] ) {
				$pairs = Writer::pairs( $new[ $name ], $old[ $name ], $field['fields'] );

				foreach ( $new[ $name ] as $i => $entry ) {
					$was = isset( $pairs[ $i ] ) ? $old[ $name ][ $pairs[ $i ] ] : null;

					if ( $was && ( ! isset( $entry['kind'], $was['kind'] ) || $entry['kind'] === $was['kind'] ) ) {
						$new[ $name ][ $i ] = self::carry( $entry, $was, $field['fields'] );
					}
				}
			}
		}

		return $new;
	}

	/**
	 * Take wrong links and photos out of what an app has sent, so that the good ones of before stay.
	 *
	 * @param array    $fit
	 * @param array    $fields
	 * @param array    $site
	 * @param string   $path
	 * @param string[] $notes
	 * @return array
	 */
	private static function screen( $fit, $fields, $site, $path, &$notes ) {
		foreach ( $fit as $name => $value ) {
			$type = $fields[ $name ]['type'];

			if ( 'items' === $type ) {
				foreach ( $value as $i => $entry ) {
					$fit[ $name ][ $i ] = self::screen( $entry, $fields[ $name ]['fields'], $site, "$path$name.$i.", $notes );
				}
			} elseif ( 'url' === $type && '' !== trim( $value ) && '' === self::link( $value, $site ) ) {
				unset( $fit[ $name ] );
				$notes[] = "$path$name: \"$value\" leads nowhere, so it was not taken. Use page:ID of an existing page or a full address.";
			} elseif ( 'photo' === $type && $value && ! self::is_photo( $value ) ) {
				unset( $fit[ $name ] );
				$notes[] = "$path$name: there is no photo \"$value\", so it was not taken. Take a name or a number from find_photos.";
			}
		}

		return $fit;
	}

	/**
	 * Links and photos that lead nowhere.
	 *
	 * @param array    $data
	 * @param array    $fields
	 * @param array    $site
	 * @param string   $path
	 * @param string[] $notes
	 * @return array
	 */
	private static function mend( $data, $fields, $site, $path, &$notes ) {
		foreach ( $fields as $name => $field ) {
			if ( ! isset( $data[ $name ] ) ) {
				continue;
			}

			$value = $data[ $name ];

			if ( 'items' === $field['type'] ) {
				$most = isset( $field['max'] ) ? $field['max'] : 12;

				if ( count( $value ) > $most ) {
					$notes[] = "$path$name: only $most entries fit, the others were left out.";
				}
				foreach ( $value as $i => $entry ) {
					$data[ $name ][ $i ] = self::mend( is_array( $entry ) ? $entry : array(), $field['fields'], $site, "$path$name.$i.", $notes );
				}
			} elseif ( 'url' === $field['type'] && is_string( $value ) && '' !== $value ) {
				$data[ $name ] = self::link( $value, $site );

				if ( '' === $data[ $name ] ) {
					$notes[] = "$path$name: \"$value\" leads nowhere, so it was left empty. Use page:ID of an existing page or a full address.";
				}
			} elseif ( 'photo' === $field['type'] && $value && ! self::is_photo( $value ) ) {
				$data[ $name ] = '';
				$notes[]       = "$path$name: there is no photo \"$value\". Take a name or a number from find_photos.";
			}
		}

		return $data;
	}

	/**
	 * @param mixed $photo
	 * @return bool
	 */
	public static function is_photo( $photo ) {
		return is_numeric( $photo ) ? wp_attachment_is_image( (int) $photo ) : is_string( $photo ) && isset( Photos::all()[ $photo ] );
	}

	/**
	 * @param string $url
	 * @param array  $site
	 * @return string Empty when it leads nowhere.
	 */
	public static function link( $url, $site ) {
		$url   = trim( $url );
		$known = array_merge( array_column( $site['pages'], 'id' ), array_column( $site['pages'], 'slug' ) );
		$name  = preg_replace( '/^page:|#.*$/', '', $url );

		// "contact" and "/contact/" mean the page of this website.
		if ( ! preg_match( '/^page:/', $url ) && in_array( trim( $name, '/' ), $known, true ) ) {
			$name = trim( $name, '/' );
			$url  = 'page:' . $name . ( false !== strpos( $url, '#' ) ? strstr( $url, '#' ) : '' );
		}
		if ( 0 === strpos( $url, 'page:' ) ) {
			return in_array( $name, $known, true ) ? Library::clean_url( $url ) : '';
		}

		if ( 0 === strpos( $url, 'section:' ) ) {
			// The section may come with the same call. Tools::answer() names links that lead nowhere in the end.
			return \Mantrio\Builder\Places::read( $url ) ? Library::clean_url( $url ) : '';
		}

		return preg_match( '~^(https?://|mailto:|tel:|/|#|\{)~i', $url ) ? Library::clean_url( $url ) : '';
	}

	/**
	 * Say what an app has sent that has no place.
	 *
	 * @param mixed    $sent
	 * @param mixed    $fit
	 * @param string   $path
	 * @param string[] $notes
	 */
	private static function missing( $sent, $fit, $path, &$notes ) {
		foreach ( is_array( $sent ) ? $sent : array() as $name => $value ) {
			if ( null === $value ) {
				continue;
			}
			if ( ! is_array( $fit ) || ! array_key_exists( $name, $fit ) ) {
				if ( count( $notes ) < 20 ) {
					$notes[] = $path . $name . ': not taken. Look at describe_sections for the fields and their values.';
				}
			} elseif ( is_array( $value ) ) {
				self::missing( $value, $fit[ $name ], $path . $name . '.', $notes );
			}
		}
	}

	/**
	 * Whether a website has a section of a shop.
	 *
	 * @param array $site
	 * @return bool
	 */
	public static function sells( $site ) {
		foreach ( $site['pages'] as $page ) {
			foreach ( $page['sections'] as $item ) {
				$section = Library::get( $item['section'] );

				if ( $section && 'shop' === $section['category'] ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Copies of a section on several pages stay the same, as in the studio: what changed in one goes to the others.
	 *
	 * @param array $old
	 * @param array $new
	 * @return array
	 */
	public static function follow( $old, $new ) {
		// The first section of a shop brings the cart into the header, as in the studio.
		if ( isset( $new['header']['data']['cart'] ) && ! $new['header']['data']['cart'] && $new['header'] === $old['header'] && ! self::sells( $old ) && self::sells( $new ) ) {
			$new['header']['data']['cart'] = true;
		}

		$groups = array();
		$before = array();

		foreach ( $old['pages'] as $page ) {
			foreach ( $page['sections'] as $item ) {
				if ( ! empty( $item['twin'] ) ) {
					$before[ $page['id'] . '/' . $item['id'] ] = $item;
				}
			}
		}
		foreach ( $new['pages'] as $p => $page ) {
			foreach ( $page['sections'] as $s => $item ) {
				if ( ! empty( $item['twin'] ) ) {
					$groups[ $item['twin'] ][] = array( $p, $s );
				}
			}
		}

		foreach ( $groups as $twin => $places ) {
			if ( count( $places ) < 2 ) {
				// The last one is a normal section again.
				unset( $new['pages'][ $places[0][0] ]['sections'][ $places[0][1] ]['twin'], $new['pages'][ $places[0][0] ]['sections'][ $places[0][1] ]['own'] );
				continue;
			}

			$from = null;

			foreach ( $places as $place ) {
				$item = $new['pages'][ $place[0] ]['sections'][ $place[1] ];
				$key  = $new['pages'][ $place[0] ]['id'] . '/' . $item['id'];

				if ( isset( $before[ $key ] ) && $before[ $key ]['twin'] === $twin && self::face( $before[ $key ] ) !== self::face( $item ) ) {
					$from = $place;
					break;
				}
			}

			foreach ( $from ? $places : array() as $place ) {
				if ( $place === $from ) {
					continue;
				}

				$source = $new['pages'][ $from[0] ]['sections'][ $from[1] ];
				$item   = $new['pages'][ $place[0] ]['sections'][ $place[1] ];
				$keep   = array_intersect_key( $item['data'], array_flip( array_merge( isset( $item['own'] ) ? $item['own'] : array(), isset( $source['own'] ) ? $source['own'] : array() ) ) );
				$fields = Library::get( $source['section'] );
				$place_name = isset( $item['design']['anchor'] ) ? array( 'anchor' => $item['design']['anchor'] ) : array();

				$item['section'] = $source['section'];
				$item['data']    = array_merge( $source['data'], $fields ? array_intersect_key( $keep, $fields['fields'] ) : array() );
				$item['design']  = $place_name + array_diff_key( $source['design'], array( 'anchor' => 1 ) );
				$item['sample']  = $source['sample'];

				$new['pages'][ $place[0] ]['sections'][ $place[1] ] = $item;
			}
		}

		return $new;
	}

	/**
	 * @param array $item
	 * @return array What copies have in common.
	 */
	private static function face( $item ) {
		$own = isset( $item['own'] ) ? $item['own'] : array();

		return array( $item['section'], array_diff_key( $item['data'], array_flip( $own ) ), array_diff_key( $item['design'], array( 'anchor' => 1 ) ), $item['sample'], $own );
	}
}
