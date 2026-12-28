<?php
/**
 * What an app has changed in a website of the studio, and how to take it back.
 *
 * Each change keeps the pieces as they were: one text of the business, the menu, a page, a section. Changes can be taken
 * back one by one and in any order. A piece somebody has changed again since stays as it is, and the undo says so.
 *
 * @package Mantrio
 */

namespace Mantrio\Agent;

use Mantrio\Builder\Sites;
use Mantrio\Core\Settings;
use Mantrio\Core\Text;
use Mantrio\Patterns\Review;

defined( 'ABSPATH' ) || exit;

/**
 * Journal class.
 */
final class Journal {

	const OPTION = 'mantrio_agent_log_';
	const MOST   = 100;
	const LARGE  = 1500000;
	const WHOLE  = array( 'title', 'type', 'brief', 'styles', 'frame', 'header', 'footer', 'menu', 'announce', 'parts', 'language', 'bar' );
	const DIARY  = 'diary';

	/** Prices shown for one change of the shop, and prices taken back in one request. */
	const LINES   = 60;
	const AT_ONCE = 40;

	/**
	 * @param string $site_id
	 * @return array[]
	 */
	private static function read( $site_id ) {
		$list = get_option( self::OPTION . $site_id );

		return is_array( $list ) ? $list : array();
	}

	/**
	 * Without the pieces.
	 *
	 * @param string $site_id
	 * @return array[] Newest first.
	 */
	public static function all( $site_id ) {
		return array_map(
			static function ( $row ) {
				return array_diff_key( $row, array( 'pieces' => 1 ) );
			},
			self::read( $site_id )
		);
	}

	/**
	 * Take out what still holds a review somebody wants gone. These changes cannot be taken back any more.
	 *
	 * @param string $site_id
	 * @param string $key     Key of the review, see Mantrio\Forms\Reviews.
	 * @param array  $prints  Its words and name, see Review::prints().
	 */
	public static function without( $site_id, $key, $prints = array() ) {
		Settings::alone(
			array( self::OPTION . $site_id ),
			static function () use ( $site_id, $key, $prints ) {
				$list = self::read( $site_id );
				$new  = array_values(
					array_filter(
						$list,
						static function ( $row ) use ( $key, $prints ) {
							return false === strpos( maybe_serialize( $row ), $key ) && ! in_array( $key, Review::found( $row, array( $key => $prints ) ), true );
						}
					)
				);

				if ( $new !== $list ) {
					Settings::put( self::OPTION . $site_id, $new );
				}
			}
		);
	}

	/**
	 * @param string $site_id
	 */
	public static function forget( $site_id ) {
		Rules::forget( $site_id );
		Asks::forget( $site_id );
		delete_option( self::OPTION . $site_id );
	}

	/**
	 * Write down what an app has done outside of a website of the studio, such as a photo or the draft of an article. Nothing
	 * of it can be taken back here; the address leads to the place where it can.
	 *
	 * @param string $tool
	 * @param string $text A sentence for the owner.
	 * @param string $url
	 * @param string $by   Name of the app, when it is not the one that asks.
	 */
	public static function note( $tool, $text, $url = '', $by = '' ) {
		Settings::alone(
			array( self::OPTION . self::DIARY ),
			static function () use ( $tool, $text, $url, $by ) {
				$row = array( 'id' => strtolower( wp_generate_password( 8, false ) ), 'time' => time(), 'tool' => $tool, 'text' => $text, 'by' => '' === $by ? Keys::name() : $by, 'user' => get_current_user_id(), 'undone' => 0, 'url' => (string) $url );

				Settings::put( self::OPTION . self::DIARY, array_slice( array_merge( array( $row ), self::read( self::DIARY ) ), 0, self::MOST ) );
			}
		);
	}

	/**
	 * Whether something of a proposal for this product stands in the diary and was not taken back.
	 *
	 * @param string     $group Proposal.
	 * @param int|string $target
	 * @return bool
	 */
	public static function has_begun( $group, $target ) {
		foreach ( self::read( self::DIARY ) as $row ) {
			if ( self::group( $row ) === $group ) {
				return in_array( (int) $target, array_map( 'intval', array_column( $row['pieces'], 'target' ) ), true );
			}
		}

		return false;
	}

	/**
	 * @param array $row
	 * @return string Proposal this change of the shop belongs to, while nothing of it was taken back.
	 */
	private static function group( $row ) {
		return empty( $row['shop'] ) || $row['undone'] || isset( $row['back'] ) ? '' : $row['shop'];
	}

	/**
	 * Write down what changes in the shop after a yes. All of one proposal is one row, also when it comes in parts. A product
	 * that stands there already takes the place of its earlier piece.
	 *
	 * @param string $group Proposal.
	 * @param array  $piece target, before, after, see Products. Without after nothing of it was changed in the end.
	 * @param string $by    Name of the app, when it is not the one that asks.
	 */
	public static function shop( $group, $piece, $by = '' ) {
		Settings::alone(
			array( self::OPTION . self::DIARY ),
			static function () use ( $group, $piece, $by ) {
				$list = self::read( self::DIARY );
				$at   = array_search( $group, array_map( array( __CLASS__, 'group' ), $list ), true );
				$row  = false === $at
					? array( 'id' => strtolower( wp_generate_password( 8, false ) ), 'tool' => 'suggest_product_changes', 'by' => '' === $by ? Keys::name() : $by, 'user' => get_current_user_id(), 'undone' => 0, 'shop' => $group, 'diff' => array(), 'more' => 0, 'pieces' => array() )
					: $list[ $at ];

				if ( false !== $at ) {
					array_splice( $list, $at, 1 );
				}

				$target = (int) $piece['target'];
				$size   = count( $row['diff'] ) + $row['more'];

				foreach ( $row['pieces'] as $i => $old ) {
					if ( (int) $old['target'] === $target ) {
						$size -= count( Products::lines( $old ) );
						unset( $row['pieces'][ $i ] );
					}
				}

				$row['pieces'] = array_values( $row['pieces'] );
				$row['diff']   = array_values( wp_list_filter( $row['diff'], array( 'of' => $target ), 'NOT' ) );

				if ( $piece['after'] ) {
					$row['pieces'][] = array_intersect_key( $piece, array( 'target' => 1, 'before' => 1, 'after' => 1 ) );
				} elseif ( ! $row['pieces'] ) {
					self::keep( $list );
					return;
				}

				$target = (int) end( $row['pieces'] )['target'];
				$name   = html_entity_decode( get_the_title( $target ), ENT_QUOTES, 'UTF-8' );

				foreach ( $piece['after'] ? Products::lines( $piece ) : array() as $line ) {
					$row['diff'][] = array( 'label' => $name . ': ' . $line['label'], 'of' => $target ) + $line;
					$size++;
				}

				$row['time'] = time();
				$row['diff'] = array_slice( $row['diff'], 0, self::LINES );
				$row['more'] = max( 0, $size - count( $row['diff'] ) );
				$count       = count( $row['pieces'] );
				$row['url']  = 1 === $count ? (string) get_edit_post_link( $target, 'raw' ) : admin_url( 'edit.php?post_type=product' );
				$row['text'] = 1 === $count
					/* translators: %s: name of a product */
					? sprintf( __( 'Changed "%s" in the shop', 'mantrabrain-starter-sites' ), $name )
					/* translators: %d: number of products */
					: sprintf( _n( 'Changed %d product in the shop', 'Changed %d products in the shop', $count, 'mantrabrain-starter-sites' ), $count );

				self::keep( array_merge( array( $row ), $list ) );
			}
		);
	}

	/**
	 * Save the diary. When it gets large, the oldest changes of the shop stay in the list and can no longer be taken back.
	 *
	 * @param array[] $list
	 */
	private static function keep( $list ) {
		$list = array_slice( $list, 0, self::MOST );

		for ( $i = count( $list ) - 1; $i > 0 && strlen( maybe_serialize( $list ) ) > self::LARGE; $i-- ) {
			unset( $list[ $i ]['pieces'], $list[ $i ]['shop'] );
		}

		Settings::put( self::OPTION . self::DIARY, $list );
	}

	/**
	 * Take a change of the shop back, as many products as fit into one request.
	 *
	 * @param string $id
	 * @return array|\WP_Error kept: how many prices stay because somebody has changed them since. left: products that wait for the next call.
	 */
	public static function undo_shop( $id ) {
		return Settings::alone(
			array( self::OPTION . self::DIARY ),
			static function () use ( $id ) {
				$list = self::read( self::DIARY );
				$at   = array_search( $id, array_column( $list, 'id' ), true );
				$row  = false === $at ? array() : $list[ $at ];

				if ( empty( $row['shop'] ) ) {
					return new \WP_Error( 'no_change', __( 'This change is not known any more.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
				}
				if ( $row['undone'] ) {
					return new \WP_Error( 'undone', __( 'This change was taken back already.', 'mantrabrain-starter-sites' ), array( 'status' => 409 ) );
				}

				$row += array( 'at' => 0, 'back' => 0, 'kept' => 0 );
				$size = 0;
				$no   = null;

				while ( $row['at'] < count( $row['pieces'] ) && $size < self::AT_ONCE ) {
					$piece = $row['pieces'][ $row['at'] ];
					$done  = Products::back( $piece );

					if ( is_wp_error( $done ) ) {
						$no = $done;
						break;
					}

					$row['back'] += $done['back'];
					$row['kept'] += $done['kept'];
					$row['at']++;
					$size += count( $piece['after'] );

					$list[ $at ] = $row;
					self::keep( $list );
				}
				if ( $no ) {
					$no->add_data( array( 'status' => 409 ) );

					return $no;
				}

				$left = count( $row['pieces'] ) - $row['at'];

				if ( ! $left && ! $row['back'] ) {
					// Nothing was put back, so this did not happen.
					$list[ $at ] = array_diff_key( $row, array( 'at' => 1, 'back' => 1, 'kept' => 1 ) );
					self::keep( $list );

					return new \WP_Error( 'overtaken', __( 'This was changed again later. Take the later change back first, or change it by hand.', 'mantrabrain-starter-sites' ), array( 'status' => 409 ) );
				}
				if ( ! $left ) {
					$list[ $at ] = array( 'undone' => time(), 'pieces' => array() ) + $row;
					self::keep( $list );
				}

				return array( 'kept' => $row['kept'], 'left' => $left );
			}
		);
	}

	/**
	 * Change a website and write down what was there.
	 *
	 * @param string   $site_id
	 * @param string   $tool
	 * @param callable $work    Gets the document by reference, changes it, and gives back a sentence for the owner or an error.
	 * @return array|\WP_Error site, change (id), text.
	 */
	public static function change( $site_id, $tool, $work ) {
		return Settings::alone(
			array( Sites::ITEM . $site_id, self::OPTION . $site_id, \Mantrio\Builder\Versions::OPTION . $site_id, Rules::OPTION ),
			static function () use ( $site_id, $tool, $work ) {
				$old = Sites::get( $site_id );

				if ( ! $old ) {
					return new \WP_Error( 'no_site', __( 'This website is not here any more.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
				}

				$new  = $old;
				$text = $work( $new );

				if ( is_wp_error( $text ) ) {
					return $text;
				}

				$new    = Review::keep( self::still( $old, Content::follow( $old, $new ) ), $old );
				$locked = Rules::broken( $old, $new );

				if ( $locked ) {
					return $locked;
				}

				$site = Sites::save( $site_id, $new, $old['rev'] );

				if ( is_wp_error( $site ) ) {
					return $site;
				}

				$pieces = self::pieces( $old, $site );
				$diff   = $pieces ? Diff::make( $old, $site ) : array( 'rows' => array(), 'more' => 0 );
				$row    = array(
					'id'     => strtolower( wp_generate_password( 8, false ) ),
					'time'   => time(),
					'rev'    => $site['rev'],
					'tool'   => $tool,
					'text'   => $text,
					'by'     => Keys::name(),
					'user'   => get_current_user_id(),
					'undone' => 0,
					'diff'   => $diff['rows'],
					'more'   => $diff['more'],
					'pieces' => $pieces,
				);

				if ( $pieces ) {
					$list = array_slice( array_merge( array( $row ), self::read( $site_id ) ), 0, self::MOST );

					// The oldest go first when the pieces are large.
					while ( count( $list ) > 1 && strlen( maybe_serialize( $list ) ) > self::LARGE ) {
						array_pop( $list );
					}
					Settings::put( self::OPTION . $site_id, $list );

					/**
					 * After an app has changed a website of the studio.
					 *
					 * @param array $site
					 * @param array $row  id, tool, text, by, user, diff (label, before, after).
					 */
					do_action( 'mantrio_agent_changed', $site, array_diff_key( $row, array( 'pieces' => 1 ) ) );
				}

				return array( 'site' => $site, 'change' => $pieces ? $row['id'] : '', 'text' => $text );
			}
		);
	}

	/**
	 * Put together from two harmless pieces, a text can be a command of WordPress. What was there before stays as it was.
	 *
	 * @param array $old
	 * @param array $new
	 * @return array
	 */
	private static function still( $old, $new ) {
		$were = array();
		$own  = array();

		array_walk_recursive(
			$old,
			static function ( $value ) use ( &$were, &$own ) {
				if ( is_string( $value ) && false !== strpos( $value, '[' ) ) {
					$were[ $value ] = true;
					$own            = array_merge( $own, Tools::commands( $value ) );
				}
			}
		);
		array_walk_recursive(
			$new,
			static function ( &$value ) use ( $were, &$own ) {
				// A command the owner has written goes on working when only a word beside it changes.
				if ( is_string( $value ) && ! isset( $were[ $value ] ) && array_diff( array_merge( Tools::commands( $value ), Tools::commands( Text::lines( $value ) ) ), $own ) ) {
					$value = Tools::still( $value );
				}
			}
		);

		return $new;
	}

	/**
	 * A section gets a name by itself when somebody links to it. That is no change of the section.
	 *
	 * @param mixed $value Section, or a whole page from body().
	 * @return mixed
	 */
	private static function nameless( $value ) {
		if ( isset( $value['design'] ) && is_array( $value['design'] ) ) {
			unset( $value['design']['anchor'] );
		} elseif ( isset( $value[1] ) && is_array( $value[1] ) ) {
			$value[1] = array_map( array( __CLASS__, 'nameless' ), $value[1] );
		}

		return $value;
	}

	/**
	 * @param mixed $value
	 * @return string
	 */
	private static function mark( $value ) {
		$value = is_array( $value ) ? self::nameless( $value ) : $value;

		return null === $value ? '' : md5( (string) wp_json_encode( $value ) );
	}

	/**
	 * A page without its sections and without what only the launch writes.
	 *
	 * @param array $page
	 * @return array
	 */
	private static function head( $page ) {
		return array_diff_key( $page, array_flip( array( 'sections', 'post_id', 'hash', 'from' ) ) );
	}

	/**
	 * A whole page, to see whether it is still the same.
	 *
	 * @param array $page
	 * @return array
	 */
	private static function body( $page ) {
		return array( self::head( $page ), $page['sections'] );
	}

	/**
	 * What differs. Of what was there the value is kept, of what is there now only a mark.
	 *
	 * @param array $old
	 * @param array $new
	 * @return array[]
	 */
	private static function pieces( $old, $new ) {
		$list = array();
		$add  = static function ( $what, $before, $after, $more = array() ) use ( &$list ) {
			if ( self::mark( $before ) !== self::mark( $after ) ) {
				$list[] = array( 'what' => $what, 'before' => $before, 'after' => self::mark( $after ) ) + $more;
			}
		};

		foreach ( self::WHOLE as $name ) {
			$add( $name, isset( $old[ $name ] ) ? $old[ $name ] : null, isset( $new[ $name ] ) ? $new[ $name ] : null );
		}
		foreach ( array_keys( $new['facts'] + $old['facts'] ) as $name ) {
			$add( 'fact', isset( $old['facts'][ $name ] ) ? $old['facts'][ $name ] : '', isset( $new['facts'][ $name ] ) ? $new['facts'][ $name ] : '', array( 'name' => $name ) );
		}

		$was = array_column( $old['pages'], null, 'id' );
		$is  = array_column( $new['pages'], null, 'id' );

		foreach ( array_diff_key( $was, $is ) as $id => $page ) {
			$add( 'page', $page, null, array( 'page' => (string) $id, 'at' => array_search( $id, array_keys( $was ), true ) ) );
		}
		foreach ( $is as $id => $page ) {
			$id = (string) $id;

			if ( ! isset( $was[ $id ] ) ) {
				$add( 'page', null, self::body( $page ), array( 'page' => $id ) );
				continue;
			}

			$add( 'head', self::head( $was[ $id ] ), self::head( $page ), array( 'page' => $id ) );

			$before = array_column( $was[ $id ]['sections'], null, 'id' );
			$after  = array_column( $page['sections'], null, 'id' );

			foreach ( $before + $after as $key => $item ) {
				$add( 'section', isset( $before[ $key ] ) ? $before[ $key ] : null, isset( $after[ $key ] ) ? $after[ $key ] : null, array( 'page' => $id, 'id' => (string) $key ) );
			}

			self::order( $list, $id, array_keys( $before ), array_keys( $after ) );
		}

		self::order( $list, '', array_keys( $was ), array_keys( $is ) );

		return $list;
	}

	/**
	 * Note the order when it has changed. It comes first, so that what comes back finds its place.
	 *
	 * @param array[] $list
	 * @param string  $page   Empty for the pages themselves.
	 * @param array   $before
	 * @param array   $after
	 */
	private static function order( &$list, $page, $before, $after ) {
		$before = array_map( 'strval', $before );
		$after  = array_map( 'strval', $after );

		if ( $before !== $after ) {
			array_unshift( $list, array( 'what' => 'order', 'page' => $page, 'before' => $before, 'after' => $after ) );
		}
	}

	/**
	 * Take a change back.
	 *
	 * @param string $site_id
	 * @param string $id
	 * @param bool   $by_app An app may not change a locked page in this way either. The owner may.
	 * @return array|\WP_Error site, kept: how many pieces stay because somebody has changed them since.
	 */
	public static function undo( $site_id, $id, $by_app = false ) {
		return Settings::alone(
			array( Sites::ITEM . $site_id, self::OPTION . $site_id, \Mantrio\Builder\Versions::OPTION . $site_id, Rules::OPTION ),
			static function () use ( $site_id, $id, $by_app ) {
				$site = Sites::get( $site_id );
				$list = self::read( $site_id );
				$at   = array_search( $id, array_column( $list, 'id' ), true );

				if ( ! $site || false === $at ) {
					return new \WP_Error( 'no_change', __( 'This change is not known any more. Earlier versions of the website are in the studio.', 'mantrabrain-starter-sites' ), array( 'status' => 404 ) );
				}
				if ( $list[ $at ]['undone'] ) {
					return new \WP_Error( 'undone', __( 'This change was taken back already.', 'mantrabrain-starter-sites' ), array( 'status' => 409 ) );
				}

				$was   = $site;
				$kept  = 0;
				$moved = array();
				$back  = array();

				foreach ( $list[ $at ]['pieces'] as $piece ) {
					if ( 'order' === $piece['what'] ) {
						$moved[] = $piece;
					} elseif ( ! self::restore( $site, $piece, $back ) ) {
						$kept++;
					}
				}
				foreach ( $moved as $piece ) {
					self::arrange( $site, $piece );
				}

				if ( $site === $was && ( $kept || $moved ) ) {
					return new \WP_Error( 'overtaken', __( 'This was changed again later. Take the later change back first, or change it by hand.', 'mantrabrain-starter-sites' ), array( 'status' => 409 ) );
				}
				if ( ! $site['pages'] ) {
					return new \WP_Error( 'last_page', __( 'A website needs a page.', 'mantrabrain-starter-sites' ), array( 'status' => 409 ) );
				}

				$locked = $by_app ? Rules::broken( $was, $site ) : null;

				if ( $locked ) {
					return $locked;
				}

				// Somebody may have put it back by hand already. Then there is nothing to save.
				$done = $site === $was ? $site : Sites::save( $site_id, $site, $site['rev'] );

				if ( is_wp_error( $done ) ) {
					return $done;
				}
				if ( $back ) {
					self::reconnect( $site_id, $back );
					$done = Sites::get( $site_id );
				}

				$list[ $at ]['undone'] = time();
				Settings::put( self::OPTION . $site_id, $list );

				return array( 'site' => $done, 'kept' => $kept );
			}
		);
	}

	/**
	 * Put one piece back, when it is still as the app has left it. When it is as before already, that is fine, too: a page
	 * that comes back as the home page takes that from another one, whose piece then has nothing left to do.
	 *
	 * @param array   $site
	 * @param array   $piece
	 * @param array[] $back  Pages that come back.
	 * @return bool
	 */
	private static function restore( &$site, $piece, &$back ) {
		$what  = $piece['what'];
		$pages = array_map( 'strval', array_column( $site['pages'], 'id' ) );
		$p     = isset( $piece['page'] ) ? array_search( $piece['page'], $pages, true ) : false;

		if ( in_array( $what, self::WHOLE, true ) ) {
			$same = self::is_same( isset( $site[ $what ] ) ? $site[ $what ] : null, $piece );
			if ( $same ) {
				$site[ $what ] = $piece['before'];
			}

			return $same;
		}

		if ( 'fact' === $what ) {
			$same = self::is_same( isset( $site['facts'][ $piece['name'] ] ) ? $site['facts'][ $piece['name'] ] : '', $piece );
			if ( $same ) {
				$site['facts'][ $piece['name'] ] = $piece['before'];
			}

			return $same;
		}

		if ( 'page' === $what && $piece['before'] ) {
			if ( false !== $p ) {
				return self::mark( self::body( $site['pages'][ $p ] ) ) === self::mark( self::body( $piece['before'] ) );
			}
			if ( $piece['before']['home'] ) {
				foreach ( array_keys( $site['pages'] ) as $i ) {
					$site['pages'][ $i ]['home'] = false;
				}
			}
			array_splice( $site['pages'], $piece['at'], 0, array( $piece['before'] ) );
			$back[] = $piece['before'];

			return true;
		}

		if ( false === $p ) {
			// A page the app has added, and that is gone already.
			return 'page' === $what;
		}

		if ( 'page' === $what ) {
			$same = self::mark( self::body( $site['pages'][ $p ] ) ) === $piece['after'];
			if ( $same ) {
				array_splice( $site['pages'], $p, 1 );
			}

			return $same;
		}

		if ( 'head' === $what ) {
			$same = self::is_same( self::head( $site['pages'][ $p ] ), $piece );
			if ( $same ) {
				// The language only stands there when a page has one of its own.
				$site['pages'][ $p ] = array_merge( array_diff_key( $site['pages'][ $p ], array( 'language' => 1 ) ), $piece['before'] );
			}

			return $same;
		}

		// A section.
		$s   = array_search( $piece['id'], array_map( 'strval', array_column( $site['pages'][ $p ]['sections'], 'id' ) ), true );
		$now = false === $s ? null : $site['pages'][ $p ]['sections'][ $s ];

		if ( self::mark( $now ) !== $piece['after'] ) {
			return self::mark( $now ) === self::mark( $piece['before'] );
		}
		if ( ! $piece['before'] ) {
			array_splice( $site['pages'][ $p ]['sections'], $s, 1 );
		} elseif ( null === $now ) {
			$site['pages'][ $p ]['sections'][] = $piece['before'];
		} else {
			$site['pages'][ $p ]['sections'][ $s ] = $piece['before'];
		}

		return true;
	}

	/**
	 * Whether a value is as the app has left it, or as it was before.
	 *
	 * @param mixed $value
	 * @param array $piece
	 * @return bool
	 */
	private static function is_same( $value, $piece ) {
		return in_array( self::mark( $value ), array( $piece['after'], self::mark( $piece['before'] ) ), true );
	}

	/**
	 * The order of before. What came later stays behind its neighbour.
	 *
	 * @param array $site
	 * @param array $piece
	 */
	private static function arrange( &$site, $piece ) {
		if ( '' === $piece['page'] ) {
			$site['pages'] = self::sort( $site['pages'], $piece );

			return;
		}

		foreach ( $site['pages'] as $p => $page ) {
			if ( (string) $page['id'] === $piece['page'] ) {
				$site['pages'][ $p ]['sections'] = self::sort( $page['sections'], $piece );
			}
		}
	}

	/**
	 * @param array[] $rows
	 * @param array   $piece before, after: ids.
	 * @return array[]
	 */
	private static function sort( $rows, $piece ) {
		$now    = array_map( 'strval', array_column( $rows, 'id' ) );
		$stayed = array_values( array_intersect( $piece['after'], $piece['before'], $now ) );

		// Somebody has moved things since. Then only what comes back finds its place.
		$moved = array_values( array_intersect( $now, $stayed ) ) !== $stayed;
		$rows  = array_combine( $now, $rows );
		$ids   = $now;

		if ( ! $moved ) {
			$known = array_values( array_intersect( $piece['before'], $now ) );
			$i     = 0;

			foreach ( $ids as $n => $id ) {
				if ( in_array( $id, $piece['before'], true ) ) {
					$ids[ $n ] = $known[ $i++ ];
				}
			}
		} else {
			foreach ( array_diff( $piece['before'], $piece['after'] ) as $id ) {
				if ( ! in_array( $id, $ids, true ) ) {
					continue;
				}

				$ids    = array_values( array_diff( $ids, array( $id ) ) );
				$before = array_reverse( array_slice( $piece['before'], 0, array_search( $id, $piece['before'], true ) ) );
				$place  = 0;

				foreach ( $before as $other ) {
					$there = array_search( $other, $ids, true );
					if ( false !== $there ) {
						$place = $there + 1;
						break;
					}
				}
				array_splice( $ids, $place, 0, array( $id ) );
			}
		}

		return array_map(
			static function ( $id ) use ( $rows ) {
				return $rows[ $id ];
			},
			$ids
		);
	}

	/**
	 * A page that comes back belongs to its page on the live site again, so that the next launch does not make a second one.
	 *
	 * @param string  $site_id
	 * @param array[] $pages
	 */
	private static function reconnect( $site_id, $pages ) {
		Sites::update(
			$site_id,
			static function ( $site ) use ( $pages ) {
				$taken = array_filter( array_column( $site['pages'], 'post_id' ) );

				foreach ( $pages as $page ) {
					foreach ( $site['pages'] as $i => $row ) {
						if ( $row['id'] === $page['id'] && ! empty( $page['post_id'] ) && ! $row['post_id'] && ! in_array( $page['post_id'], $taken, true ) && get_post( $page['post_id'] ) ) {
							$site['pages'][ $i ]['post_id'] = $page['post_id'];
							$site['pages'][ $i ]['hash']    = $page['hash'];
							$site['pages'][ $i ]['from']    = $page['from'];
						}
					}
				}

				return $site;
			}
		);
	}
}
