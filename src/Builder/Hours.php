<?php
/**
 * Opening hours as data: for each day of the week closed or up to two times, and special days with a note.
 *
 * They stand in the facts of a website as "opening". Without it the hours are the free text they always were. From the data
 * come a short text for {hours}, the rows of the section "Opening hours" and what search engines read. Nothing says "open
 * now": a page out of a cache would lie.
 *
 * @package Mantrio
 */

namespace Mantrio\Builder;

use Mantrio\Core\Text;

defined( 'ABSPATH' ) || exit;

/**
 * Hours class.
 */
final class Hours {

	/** As they are stored, in the order of ISO 8601. */
	const DAYS = array( 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' );

	/** As search engines and apps call them. */
	const NAMES = array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' );

	/** Special days that are kept. */
	const MOST = 40;

	/** From midnight to midnight. */
	const WHOLE_DAY = array( array( '00:00', '00:00' ) );

	/*
	 * What is stored.
	 */

	/**
	 * Opening hours, checked.
	 *
	 * @param mixed $input
	 * @return array|null days: seven lists of times (from, to), empty for closed. special: from, until, hours, note.
	 */
	public static function clean( $input ) {
		if ( ! is_array( $input ) || empty( $input['days'] ) || ! is_array( $input['days'] ) ) {
			return null;
		}

		$clean = array( 'days' => array(), 'special' => array() );

		foreach ( self::DAYS as $day ) {
			$clean['days'][ $day ] = self::times( isset( $input['days'][ $day ] ) ? $input['days'][ $day ] : array() );
		}

		foreach ( array_slice( isset( $input['special'] ) && is_array( $input['special'] ) ? $input['special'] : array(), 0, self::MOST ) as $row ) {
			$from = is_array( $row ) && isset( $row['from'] ) ? self::day( $row['from'] ) : '';

			if ( '' === $from ) {
				continue;
			}

			$until              = isset( $row['until'] ) ? self::day( $row['until'] ) : '';
			$clean['special'][] = array(
				'from'  => $from,
				'until' => $until > $from ? $until : '',
				'hours' => self::times( isset( $row['hours'] ) ? $row['hours'] : array() ),
				'note'  => mb_substr( Text::line( isset( $row['note'] ) ? $row['note'] : '' ), 0, 80 ),
			);
		}

		usort(
			$clean['special'],
			static function ( $a, $b ) {
				return strcmp( $a['from'], $b['from'] );
			}
		);

		return $clean;
	}

	/**
	 * @param mixed $value
	 * @return string YYYY-MM-DD, or nothing.
	 */
	private static function day( $value ) {
		return is_string( $value ) && preg_match( '/^(\d{4})-(\d\d)-(\d\d)$/', $value, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? $value : '';
	}

	/**
	 * The times of one day, the earliest first. Two that run into each other are one.
	 *
	 * @param mixed $list
	 * @return array[]
	 */
	private static function times( $list ) {
		$times = array();

		foreach ( is_array( $list ) ? $list : array() as $row ) {
			$row = is_array( $row ) ? array_values( $row ) : array();

			if ( 2 === count( $row ) && self::is_time( $row[0] ) && self::is_time( $row[1] ) ) {
				$times[] = $row;
			}
		}

		usort(
			$times,
			static function ( $a, $b ) {
				return strcmp( $a[0], $b[0] );
			}
		);

		$clean = array();

		foreach ( $times as $row ) {
			if ( $row[0] === $row[1] ) {
				// Around the clock, whatever stands beside it.
				return self::WHOLE_DAY;
			}

			$last = count( $clean ) - 1;

			if ( $last >= 0 && $row[0] <= self::end( $clean[ $last ] ) ) {
				$end = max( self::end( $row ), self::end( $clean[ $last ] ) );

				// Together they go once around the clock, or further.
				if ( $end >= self::end( array( $clean[ $last ][0], $clean[ $last ][0] ) ) ) {
					return self::WHOLE_DAY;
				}
				$clean[ $last ][1] = self::end( $row ) === $end ? $row[1] : $clean[ $last ][1];
			} else {
				$clean[] = $row;
			}
		}

		return array_slice( $clean, 0, 2 );
	}

	/**
	 * @param mixed $value
	 * @return bool
	 */
	private static function is_time( $value ) {
		return is_string( $value ) && 1 === preg_match( '/^(?:[01]\d|2[0-3]):[0-5]\d$/', $value );
	}

	/**
	 * End of a time, so that it can be compared: 02:00 of the next day is 26:00.
	 *
	 * @param string[] $row
	 * @return string
	 */
	private static function end( $row ) {
		return $row[1] > $row[0] ? $row[1] : sprintf( '%02d%s', (int) substr( $row[1], 0, 2 ) + 24, substr( $row[1], 2 ) );
	}

	/*
	 * In words, in the language and the way of writing times of this request.
	 */

	/**
	 * A time as WordPress is set to write it: 18:00 or 6:00 pm.
	 *
	 * @param string $time
	 * @return string
	 */
	private static function clock( $time ) {
		$format = trim( (string) get_option( 'time_format' ) );

		$text   = (string) wp_date( '' === $format ? 'H:i' : $format, (int) strtotime( "2001-01-01 $time UTC" ), new \DateTimeZone( 'UTC' ) );

		// "am" does not go into the next line alone.
		return str_replace( ' ', "\xC2\xA0", $text );
	}

	/**
	 * @param array[] $times
	 * @return string
	 */
	public static function say( $times ) {
		if ( ! $times ) {
			return __( 'Closed', 'mantrabrain-starter-sites' );
		}
		if ( self::WHOLE_DAY === $times ) {
			return __( 'Open 24 hours', 'mantrabrain-starter-sites' );
		}

		return implode(
			', ',
			array_map(
				static function ( $row ) {
					return self::clock( $row[0] ) . '–' . self::clock( $row[1] );
				},
				$times
			)
		);
	}

	/**
	 * Days that follow each other and have the same hours, beginning with the day the week of this site begins with.
	 *
	 * @param array $opening
	 * @return array[] days: numbers as in WordPress (0 is Sunday). hours.
	 */
	private static function groups( $opening ) {
		$start  = (int) get_option( 'start_of_week' );
		$groups = array();

		for ( $i = 0; $i < 7; $i++ ) {
			$day   = ( $start + $i ) % 7;
			$hours = $opening['days'][ self::DAYS[ ( $day + 6 ) % 7 ] ];
			$last  = count( $groups ) - 1;

			if ( $last >= 0 && $groups[ $last ]['hours'] === $hours ) {
				$groups[ $last ]['days'][] = $day;
			} else {
				$groups[] = array( 'days' => array( $day ), 'hours' => $hours );
			}
		}

		return $groups;
	}

	/**
	 * One line for {hours}: when it is open. A day that is not named is closed.
	 *
	 * @param array $opening
	 * @return string
	 */
	public static function text( $opening ) {
		global $wp_locale;

		$parts = array();

		foreach ( self::groups( $opening ) as $group ) {
			if ( ! $group['hours'] ) {
				continue;
			}

			$names = array_map(
				static function ( $day ) use ( $wp_locale ) {
					return $wp_locale->get_weekday_abbrev( $wp_locale->get_weekday( $day ) );
				},
				$group['days']
			);
			$count = count( $names );

			$parts[] = ( 7 === $count ? __( 'Every day', 'mantrabrain-starter-sites' ) : ( $count > 2 ? $names[0] . '–' . $names[ $count - 1 ] : implode( ', ', $names ) ) ) . ' ' . self::say( $group['hours'] );
		}

		return $parts ? implode( ' · ', $parts ) : __( 'Closed', 'mantrabrain-starter-sites' );
	}

	/**
	 * Rows of a table for the whole week.
	 *
	 * @param array $opening
	 * @return array[] Day or days, and hours.
	 */
	public static function week( $opening ) {
		global $wp_locale;

		$rows = array();

		foreach ( self::groups( $opening ) as $group ) {
			$names = array_map( array( $wp_locale, 'get_weekday' ), $group['days'] );
			$count = count( $names );

			if ( 7 === $count ) {
				$name = __( 'Every day', 'mantrabrain-starter-sites' );
			} elseif ( $count > 2 ) {
				$name = $names[0] . ' – ' . $names[ $count - 1 ];
			} else {
				$name = implode( ', ', $names );
			}

			$rows[] = array( $name, self::say( $group['hours'] ) );
		}

		return $rows;
	}

	/**
	 * Special days that are not over yet.
	 *
	 * @param array $opening
	 * @param bool  $is_all Those that are over, too.
	 * @return array[] days (in words), hours (in words), note, last (YYYY-MM-DD).
	 */
	public static function special( $opening, $is_all = false ) {
		$today = wp_date( 'Y-m-d' );
		$rows  = array();
		$date  = static function ( $day ) {
			return (string) wp_date( get_option( 'date_format' ), (int) strtotime( "$day UTC" ), new \DateTimeZone( 'UTC' ) );
		};

		foreach ( $opening['special'] as $row ) {
			$last = '' === $row['until'] ? $row['from'] : $row['until'];

			if ( $is_all || $last >= $today ) {
				$rows[] = array(
					'days'  => $date( $row['from'] ) . ( '' === $row['until'] ? '' : ' – ' . $date( $row['until'] ) ),
					'hours' => self::say( $row['hours'] ),
					'note'  => $row['note'],
					'last'  => $last,
				);
			}
		}

		return $rows;
	}

	/**
	 * All of it in lines, for a list of changes.
	 *
	 * @param mixed $opening
	 * @return string
	 */
	public static function lines( $opening ) {
		if ( ! is_array( $opening ) || empty( $opening['days'] ) ) {
			return '';
		}

		$lines = array();

		foreach ( self::week( $opening ) as $row ) {
			$lines[] = $row[0] . ': ' . $row[1];
		}
		foreach ( self::special( $opening, true ) as $row ) {
			$lines[] = $row['days'] . ': ' . $row['hours'] . ( '' === $row['note'] ? '' : ' (' . $row['note'] . ')' );
		}

		return implode( "\n", $lines );
	}

	/**
	 * Facts whose "hours" say what the data says.
	 *
	 * @param array $facts
	 * @return array
	 */
	public static function told( $facts ) {
		if ( ! empty( $facts['opening'] ) ) {
			$facts['hours'] = self::text( $facts['opening'] );
		}

		return $facts;
	}

	/**
	 * What the screens need to say the same.
	 *
	 * @return array
	 */
	public static function for_screen() {
		global $wp_locale;

		$days = array();

		foreach ( self::DAYS as $i => $key ) {
			$name         = $wp_locale->get_weekday( ( $i + 1 ) % 7 );
			$days[ $key ] = array( $name, $wp_locale->get_weekday_abbrev( $name ) );
		}

		// Twelve hours are only written with am and pm.
		$is_12 = 1 === preg_match( '/(?<!\\\\)[gh]/', (string) get_option( 'time_format' ) );

		return array(
			'days'  => $days,
			'first' => self::DAYS[ ( (int) get_option( 'start_of_week' ) + 6 ) % 7 ],
			'half'  => $is_12 ? array( $wp_locale->get_meridiem( 'am' ), $wp_locale->get_meridiem( 'pm' ) ) : null,
			'most'  => self::MOST,
		);
	}

	/*
	 * Search engines.
	 */

	/**
	 * The hours as schema.org wants them.
	 *
	 * @param array $opening
	 * @return array openingHoursSpecification and, when there are special days, specialOpeningHoursSpecification.
	 */
	public static function schema( $opening ) {
		$same = array();

		foreach ( self::DAYS as $i => $day ) {
			$key                    = (string) wp_json_encode( $opening['days'][ $day ] );
			$same[ $key ]['hours']  = $opening['days'][ $day ];
			$same[ $key ]['days'][] = self::NAMES[ $i ];
		}

		$week    = array();
		$special = array();

		foreach ( $same as $group ) {
			foreach ( self::for_engines( $group['hours'] ) as $times ) {
				$week[] = array( '@type' => 'OpeningHoursSpecification', 'dayOfWeek' => $group['days'] ) + $times;
			}
		}

		$today = wp_date( 'Y-m-d' );

		foreach ( $opening['special'] as $row ) {
			$last = '' === $row['until'] ? $row['from'] : $row['until'];

			foreach ( $last >= $today ? self::for_engines( $row['hours'] ) : array() as $times ) {
				$special[] = array( '@type' => 'OpeningHoursSpecification', 'validFrom' => $row['from'], 'validThrough' => $last ) + $times;
			}
		}

		return array( 'openingHoursSpecification' => $week ) + ( $special ? array( 'specialOpeningHoursSpecification' => $special ) : array() );
	}

	/**
	 * Google reads 00:00 to 00:00 as closed, and 00:00 to 23:59 as open all day.
	 *
	 * @param array[] $times
	 * @return array[]
	 */
	private static function for_engines( $times ) {
		if ( ! $times ) {
			return array( array( 'opens' => '00:00', 'closes' => '00:00' ) );
		}
		if ( self::WHOLE_DAY === $times ) {
			return array( array( 'opens' => '00:00', 'closes' => '23:59' ) );
		}

		return array_map(
			static function ( $row ) {
				// Until midnight. 00:00 would be a time of the next day, which some readers take for the same one.
				return array( 'opens' => $row[0], 'closes' => '00:00' === $row[1] ? '23:59' : $row[1] );
			},
			$times
		);
	}

	/*
	 * Apps.
	 */

	/**
	 * What an app sends: a text for each day, such as "09:00-12:00, 14:00-18:00", "closed" or "24 hours".
	 *
	 * @param mixed      $input Days by their English name, special, as_text.
	 * @param array|null $old   What is there now.
	 * @return array|null|\WP_Error Null to go back to the free text.
	 */
	public static function take( $input, $old ) {
		$wrong = static function ( $text ) {
			return new \WP_Error( 'bad_hours', $text, array( 'status' => 400 ) );
		};

		if ( ! is_array( $input ) ) {
			return $wrong( 'opening: send an object with the days.' );
		}
		if ( ! empty( $input['as_text'] ) ) {
			return null;
		}

		$new     = $old ? $old : array( 'days' => array(), 'special' => array() );
		$missing = array();

		foreach ( self::NAMES as $i => $name ) {
			$key = strtolower( $name );

			if ( isset( $input[ $key ] ) ) {
				$times = self::read( $input[ $key ] );

				if ( null === $times ) {
					return $wrong( "opening, $key: \"{$input[ $key ]}\" is not clear. Write \"closed\", \"24 hours\" or up to two times such as \"09:00-12:00, 14:00-18:00\", in 24 hours." );
				}
				$new['days'][ self::DAYS[ $i ] ] = $times;
			} elseif ( ! $old ) {
				$missing[] = $key;
			}
		}

		if ( $missing ) {
			return $wrong( 'opening: say something about each day the first time, "closed" as well. Missing: ' . implode( ', ', $missing ) . '. Ask the owner if you do not know.' );
		}

		if ( isset( $input['special'] ) && is_array( $input['special'] ) ) {
			$new['special'] = array();

			foreach ( $input['special'] as $n => $row ) {
				$row   = is_array( $row ) ? $row : array();
				$times = self::read( isset( $row['hours'] ) ? $row['hours'] : '' );
				$where = 'opening, special day ' . ( (int) $n + 1 );

				if ( null === $times ) {
					return $wrong( "$where: write the hours as \"closed\", \"24 hours\" or \"10:00-14:00\"." );
				}
				if ( empty( $row['from'] ) || '' === self::day( $row['from'] ) || ( ! empty( $row['until'] ) && '' === self::day( $row['until'] ) ) || ( ! empty( $row['until'] ) && $row['until'] < $row['from'] ) ) {
					return $wrong( "$where: write the days as YYYY-MM-DD, the first one not after the last one." );
				}
				$new['special'][] = array( 'hours' => $times ) + $row;
			}
			if ( count( $new['special'] ) > self::MOST ) {
				return $wrong( 'opening: at most ' . self::MOST . ' special days are kept. Take several days in a row as one, with from and until.' );
			}
		}

		return self::clean( $new );
	}

	/**
	 * @param mixed $text
	 * @return array[]|null Null when it is not clear.
	 */
	private static function read( $text ) {
		$text = is_string( $text ) ? strtolower( trim( $text ) ) : '';

		if ( 'closed' === $text ) {
			return array();
		}
		if ( in_array( $text, array( '24 hours', '24h', 'open 24 hours', '00:00-24:00' ), true ) ) {
			return self::WHOLE_DAY;
		}

		$times = array();

		foreach ( explode( ',', $text ) as $part ) {
			if ( ! preg_match( '/^\s*(\d{1,2}:\d\d)\s*(?:-|–|to)\s*(\d{1,2}:\d\d)\s*$/u', $part, $m ) ) {
				return null;
			}

			$row = array( str_pad( $m[1], 5, '0', STR_PAD_LEFT ), '24:00' === $m[2] ? '00:00' : str_pad( $m[2], 5, '0', STR_PAD_LEFT ) );

			if ( ! self::is_time( $row[0] ) || ! self::is_time( $row[1] ) || $row[0] === $row[1] ) {
				return null;
			}
			$times[] = $row;
		}

		$clean = self::times( $times );

		// Three times, or two that overlap: somebody has meant something else.
		return count( $clean ) === count( $times ) ? $clean : null;
	}

	/**
	 * The same form for reading.
	 *
	 * @param array $opening
	 * @return array
	 */
	public static function show( $opening ) {
		$say = static function ( $times ) {
			if ( ! $times ) {
				return 'closed';
			}

			return self::WHOLE_DAY === $times ? '24 hours' : implode(
				', ',
				array_map(
					static function ( $row ) {
						return $row[0] . '-' . $row[1];
					},
					$times
				)
			);
		};
		$all = array();

		foreach ( self::NAMES as $i => $name ) {
			$all[ strtolower( $name ) ] = $say( $opening['days'][ self::DAYS[ $i ] ] );
		}
		foreach ( $opening['special'] as $row ) {
			$all['special'][] = array_filter( array( 'from' => $row['from'], 'until' => $row['until'], 'hours' => $say( $row['hours'] ), 'note' => $row['note'] ), 'strlen' );
		}

		return $all;
	}
}
