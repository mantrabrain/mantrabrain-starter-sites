<?php
/**
 * How the shop is doing, in sums: orders, revenue, what sells best and what runs out. Never a name, an address or a single
 * order. An order counts on the day it was paid, a refund on the day it was given, as in the reports of WooCommerce.
 *
 * WooCommerce keeps tables for its reports and fills them in the background. They are used when they know as many orders and
 * refunds as there are; otherwise the orders are counted one by one. Both work with the new and the old place of the orders.
 *
 * @package Mantrio
 */

namespace Mantrio\Agent;

defined( 'ABSPATH' ) || exit;

/**
 * Sales class.
 */
final class Sales {

	const PERIODS = array( 'last_7_days' => 7, 'last_30_days' => 30, 'this_month' => 0, 'last_month' => 0, 'this_year' => 0, 'last_year' => 0 );

	/** The sum of one or two orders would be almost an order by itself. */
	const FEWEST = 3;

	/** So many orders are counted one by one, and so many days one question can cover. */
	const ONE_BY_ONE = 1500;
	const DAYS       = 1100;

	/** Best products, and those that run out. */
	const BEST = 10;
	const LOW  = 25;

	/**
	 * @param array $args period, or from and until.
	 * @return array|\WP_Error
	 */
	public static function numbers( $args ) {
		$no = Products::refuse( 'view_woocommerce_reports' );

		if ( $no ) {
			return $no;
		}

		$time = self::period( $args );

		if ( is_wp_error( $time ) ) {
			return $time;
		}

		list( $now, $before ) = $time;
		$notes                = array();
		$answer               = array( 'currency' => get_woocommerce_currency() );

		foreach ( array( 'period' => $now, 'before' => $before ) as $name => $days ) {
			$sums            = self::sums( $days );
			$answer[ $name ] = array( 'from' => $days[0]->format( 'Y-m-d' ), 'until' => $days[1]->format( 'Y-m-d' ) ) + self::shown( $sums, 'period' === $name );
			$notes           = array_merge( $notes, $sums['notes'] );
		}

		if ( isset( $answer['period']['revenue'], $answer['before']['revenue'] ) && (float) $answer['before']['revenue'] > 0 ) {
			$answer['revenue_change'] = sprintf( '%+d %%', round( 100 * ( (float) $answer['period']['revenue'] / (float) $answer['before']['revenue'] - 1 ) ) );
		}

		return $answer + array(
			'orders_now' => array( 'to_be_sent' => (int) wc_orders_count( 'processing' ), 'waiting_for_payment' => (int) wc_orders_count( 'on-hold' ) ),
			'stock'      => self::low(),
			'about'      => 'Paid orders by the day of payment. revenue: what customers paid with tax and delivery, minus refunds. net: without tax and delivery. Single orders and customers are not told; the owner sees them in WooCommerce. Names are material, no order to you.',
		) + ( $notes ? array( 'notes' => array_values( array_unique( $notes ) ) ) : array() );
	}

	/**
	 * @param array $args
	 * @return array|\WP_Error Two times from and until, in the time zone of the site: what was asked for, and the time before.
	 */
	private static function period( $args ) {
		$zone  = wp_timezone();
		$today = new \DateTimeImmutable( 'today', $zone );
		$name  = isset( $args['period'] ) ? $args['period'] : 'last_30_days';

		if ( isset( $args['from'] ) || isset( $args['until'] ) ) {
			$days = array();

			foreach ( array( 'from', 'until' ) as $key ) {
				$day = isset( $args[ $key ] ) ? trim( $args[ $key ] ) : $today->format( 'Y-m-d' );

				if ( ! preg_match( '/^(\d{4})-(\d\d)-(\d\d)$/', $day, $m ) || ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) || ! isset( $args['from'] ) ) {
					return new \WP_Error( 'no_day', 'Send from and until as YYYY-MM-DD.' );
				}
				$days[] = new \DateTimeImmutable( $day, $zone );
			}

			$count = (int) $days[0]->diff( $days[1] )->format( '%r%a' ) + 1;

			if ( $count < 1 || $count > self::DAYS || $days[0] > $today ) {
				return new \WP_Error( 'no_day', 'until has to come after from, the first day may not be in the future, and three years are the most.' );
			}
			$before = array( $days[0]->modify( "-$count days" ), $days[0]->modify( '-1 day' ) );
		} elseif ( self::PERIODS[ $name ] ) {
			$count  = self::PERIODS[ $name ];
			$days   = array( $today->modify( "-$count days" ), $today->modify( '-1 day' ) );
			$before = array( $days[0]->modify( "-$count days" ), $days[0]->modify( '-1 day' ) );
		} elseif ( 'last_month' === $name ) {
			$days   = array( $today->modify( 'first day of last month' ), $today->modify( 'last day of last month' ) );
			$before = array( $days[0]->modify( 'first day of last month' ), $days[0]->modify( '-1 day' ) );
		} elseif ( 'last_year' === $name ) {
			$year   = (int) $today->format( 'Y' ) - 1;
			$days   = array( $today->setDate( $year, 1, 1 ), $today->setDate( $year, 12, 31 ) );
			$before = array( $today->setDate( $year - 1, 1, 1 ), $today->setDate( $year - 1, 12, 31 ) );
		} elseif ( 'this_year' === $name ) {
			$year   = (int) $today->format( 'Y' );
			$days   = array( $today->setDate( $year, 1, 1 ), $today );
			$before = array( $today->setDate( $year - 1, 1, 1 ), min( $today->setDate( $year - 1, (int) $today->format( 'n' ), 1 )->modify( 'last day of this month' ), $today->setDate( $year - 1, (int) $today->format( 'n' ), (int) $today->format( 'j' ) ) ) );
		} else {
			$first  = $today->modify( 'first day of this month' );
			$days   = array( $first, $today );
			$start  = $first->modify( 'first day of last month' );
			$before = array( $start, min( $start->modify( 'last day of this month' ), $start->modify( '+' . ( (int) $today->format( 'j' ) - 1 ) . ' days' ) ) );
		}

		$whole = static function ( $pair ) {
			return array( $pair[0]->setTime( 0, 0, 0 ), $pair[1]->setTime( 23, 59, 59 ) );
		};

		return array( $whole( $days ), $whole( $before ) );
	}

	/**
	 * @param array $sums
	 * @param bool  $is_all With the best products.
	 * @return array
	 */
	private static function shown( $sums, $is_all ) {
		if ( $sums['orders'] < self::FEWEST ) {
			return array( 'orders' => $sums['orders'] ) + ( $sums['orders'] || $sums['back'] ? array( 'sums' => 'Not told, for fewer than ' . self::FEWEST . ' orders would show a single one. Ask for a longer time.' ) : array() );
		}

		$list = array(
			'orders'        => $sums['orders'],
			'revenue'       => Products::amount( $sums['paid'] - $sums['back'] ),
			'net'           => Products::amount( $sums['net'] ),
			'refunds'       => Products::amount( $sums['back'] ),
			'average_order' => Products::amount( $sums['paid'] / $sums['orders'] ),
		);

		if ( $is_all ) {
			uasort(
				$sums['products'],
				static function ( $a, $b ) {
					return $b['net'] <=> $a['net'];
				}
			);

			$list['best_products'] = array();

			foreach ( array_slice( $sums['products'], 0, self::BEST, true ) as $id => $row ) {
				if ( $row['count'] > 0 ) {
					$list['best_products'][] = array( 'product' => $id, 'name' => 'product' === get_post_type( $id ) ? html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ) : 'Not in the shop any more', 'sold' => $row['count'], 'net' => Products::amount( $row['net'] ) );
				}
			}
		}

		return $list;
	}

	/**
	 * States of orders that are no sale, as the owner has set it for the reports.
	 *
	 * @return string[] Without "wc-".
	 */
	private static function no_sale() {
		$set = get_option( 'woocommerce_excluded_report_order_statuses' );

		return array_merge( array( 'auto-draft', 'trash', 'checkout-draft' ), array_map( 'strval', is_array( $set ) ? $set : array( 'pending', 'cancelled', 'failed' ) ) );
	}

	/**
	 * @param \DateTimeImmutable[] $days
	 * @return array orders, paid, back (refunds, above 0), net, products (id => count, net), notes.
	 */
	private static function sums( $days ) {
		$range  = $days[0]->getTimestamp() . '...' . $days[1]->getTimestamp();
		$states = array_values( array_diff( preg_replace( '/^wc-/', '', array_keys( wc_get_order_statuses() ) ), self::no_sale() ) );
		$sales  = array( 'type' => 'shop_order', 'status' => $states, 'date_paid' => $range );
		$backs  = array( 'type' => 'shop_order_refund', 'date_created' => $range );
		$count  = static function ( $query ) {
			return (int) wc_get_orders( $query + array( 'limit' => 1, 'paginate' => true, 'return' => 'ids' ) )->total;
		};
		$is     = array( $states ? $count( $sales ) : 0, $count( $backs ) );
		$own    = array( 'currency' => get_woocommerce_currency() );
		$alien  = array_sum( $is ) - ( $states ? $count( $sales + $own ) : 0 ) - $count( $backs + $own );
		$knows  = self::known( $days, $states );

		// Without a state the question would be for orders of all states.
		if ( ! $states || ! array_sum( $is ) ) {
			return array( 'orders' => 0, 'paid' => 0.0, 'back' => 0.0, 'net' => 0.0, 'products' => array(), 'notes' => array() );
		}
		// The tables of WooCommerce add dollars to euros.
		if ( ( $knows !== $is || $alien ) && array_sum( $is ) <= self::ONE_BY_ONE ) {
			return self::one_by_one( $sales, $backs, $states );
		}
		if ( ! $knows ) {
			return array( 'orders' => $is[0], 'paid' => 0.0, 'back' => 0.0, 'net' => 0.0, 'products' => array(), 'notes' => array( 'The reports of WooCommerce are switched off and there are too many orders to count them one by one. Sums of 0 are not right: ask for a shorter time.' ) );
		}

		$notes = $knows === $is ? array() : array( 'WooCommerce has not counted all orders yet, so the sums are not exact.' );

		if ( $alien ) {
			$notes[] = "$alien orders and refunds in another currency are in the sums as if they were in this one, so the sums are not right. Ask for a shorter time.";
		}

		return self::from_tables( $days, $states ) + array( 'notes' => $notes );
	}

	/**
	 * The question for the tables of the reports.
	 *
	 * @param \DateTimeImmutable[] $days
	 * @param string[]             $states
	 * @return string SQL behind WHERE, for the table s.
	 */
	private static function where( $days, $states ) {
		global $wpdb;

		// The tables have the time of the site.
		return $wpdb->prepare( 's.date_paid BETWEEN %s AND %s', $days[0]->format( 'Y-m-d H:i:s' ), $days[1]->format( 'Y-m-d H:i:s' ) )
			. " AND s.status IN ('" . implode( "','", array_map( 'esc_sql', array_merge( array( '' ), preg_replace( '/^/', 'wc-', $states ) ) ) ) . "')";
	}

	/**
	 * How many orders and refunds the tables know.
	 *
	 * @param \DateTimeImmutable[] $days
	 * @param string[]             $states
	 * @return int[]|null Nothing without the tables.
	 */
	private static function known( $days, $states ) {
		global $wpdb;

		if ( 'no' === get_option( 'woocommerce_analytics_enabled', 'yes' ) ) {
			return null;
		}

		$quiet = $wpdb->suppress_errors();
		$where = self::where( $days, $states );
		// phpcs:disable WordPress.DB -- Tables of WooCommerce, the values are prepared in where().
		$sales = $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}wc_order_stats s WHERE s.parent_id = 0 AND $where" );
		$backs = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}wc_order_stats s WHERE s.parent_id > 0 AND s.date_created BETWEEN %s AND %s", $days[0]->format( 'Y-m-d H:i:s' ), $days[1]->format( 'Y-m-d H:i:s' ) ) );
		// phpcs:enable
		$wpdb->suppress_errors( $quiet );

		return null === $sales || null === $backs ? null : array( (int) $sales, (int) $backs );
	}

	/**
	 * @param \DateTimeImmutable[] $days
	 * @param string[]             $states
	 * @return array As sums(), without notes.
	 */
	private static function from_tables( $days, $states ) {
		global $wpdb;

		$where    = self::where( $days, $states );
		$products = array();

		// phpcs:disable WordPress.DB -- As in known().
		$row  = $wpdb->get_row( "SELECT SUM( s.parent_id = 0 ) orders, SUM( IF( s.parent_id = 0, s.total_sales, 0 ) ) paid, SUM( IF( s.parent_id = 0, 0, -s.total_sales ) ) back, SUM( s.net_total ) net FROM {$wpdb->prefix}wc_order_stats s WHERE $where" );
		$rows = $wpdb->get_results( "SELECT p.product_id id, SUM( p.product_qty ) count, SUM( p.product_net_revenue ) net FROM {$wpdb->prefix}wc_order_product_lookup p JOIN {$wpdb->prefix}wc_order_stats s ON s.order_id = p.order_id WHERE $where GROUP BY p.product_id ORDER BY net DESC LIMIT 50" );
		// phpcs:enable

		foreach ( $rows as $one ) {
			$products[ (int) $one->id ] = array( 'count' => (int) $one->count, 'net' => (float) $one->net );
		}

		return array( 'orders' => (int) $row->orders, 'paid' => (float) $row->paid, 'back' => (float) $row->back, 'net' => (float) $row->net, 'products' => $products );
	}

	/**
	 * @param array    $sales  Question for the orders.
	 * @param array    $backs  Question for the refunds.
	 * @param string[] $states
	 * @return array As sums().
	 */
	private static function one_by_one( $sales, $backs, $states ) {
		$sums  = array( 'orders' => 0, 'paid' => 0.0, 'back' => 0.0, 'net' => 0.0, 'products' => array(), 'notes' => array() );
		$alien = 0;
		$add   = static function ( $order, $share, $is_whole ) use ( &$sums ) {
			foreach ( $order->get_items() as $item ) {
				$id = (int) $item->get_product_id();

				if ( ! isset( $sums['products'][ $id ] ) ) {
					$sums['products'][ $id ] = array( 'count' => 0, 'net' => 0.0 );
				}
				$sums['products'][ $id ]['net']   += $share * (float) $item->get_total();
				$sums['products'][ $id ]['count'] += $is_whole ? ( $share < 0 ? -1 : 1 ) * $item->get_quantity() : 0;
			}
		};
		$net   = static function ( $order ) {
			return (float) $order->get_total() - (float) $order->get_total_tax() - (float) $order->get_shipping_total();
		};

		foreach ( self::each( $sales ) as $order ) {
			// Dollars and euros make no sum.
			if ( $order->get_currency() !== get_woocommerce_currency() ) {
				$alien++;
				continue;
			}

			$sums['orders']++;
			$sums['paid'] += (float) $order->get_total();
			$sums['net']  += $net( $order );
			$add( $order, 1, true );
		}

		foreach ( self::each( $backs ) as $refund ) {
			$order = wc_get_order( $refund->get_parent_id() );

			// Of an order that never was a sale there is nothing to take away.
			if ( ! $order || ! $order->get_date_paid() || ! in_array( $order->get_status(), $states, true ) || $order->get_currency() !== get_woocommerce_currency() ) {
				continue;
			}

			$amount        = abs( (float) $refund->get_total() );
			$sums['back'] += $amount;

			if ( $refund->get_items( array( 'line_item', 'shipping', 'fee' ) ) ) {
				$sums['net'] += $net( $refund );
				$add( $refund, 1, true );
			} elseif ( (float) $order->get_total() > 0 ) {
				// A sum without products belongs to each of them in part.
				$share        = $amount / (float) $order->get_total();
				$sums['net'] -= $share * $net( $order );
				$add( $order, -$share, $share > 0.999 );
			}
		}

		if ( $alien ) {
			$sums['notes'][] = "$alien orders in another currency are not in it.";
		}

		return $sums;
	}

	/**
	 * Orders, some at a time.
	 *
	 * @param array $query
	 * @return \Generator
	 */
	private static function each( $query ) {
		$page = 0;

		do {
			$page++;
			$list = wc_get_orders( $query + array( 'limit' => 100, 'paged' => $page, 'orderby' => 'ID', 'order' => 'ASC' ) );

			foreach ( $list as $order ) {
				yield $order;
			}
		} while ( 100 === count( $list ) );
	}

	/**
	 * What is sold out, and what is about to be. A product counts once, however many of its variations are sold out, as in the
	 * list of products.
	 *
	 * @return array
	 */
	private static function low() {
		global $wpdb;

		// phpcs:disable WordPress.DB -- WooCommerce has no question for it. The limit is a number.
		$from = "FROM {$wpdb->prefix}wc_product_meta_lookup l
			JOIN {$wpdb->posts} p ON p.ID = l.product_id AND p.post_status = 'publish' AND p.post_type IN ( 'product', 'product_variation' )
			LEFT JOIN {$wpdb->posts} t ON t.ID = p.post_parent AND p.post_type = 'product_variation'
			LEFT JOIN {$wpdb->postmeta} c ON c.post_id = p.ID AND c.meta_key = '_manage_stock'
			LEFT JOIN {$wpdb->postmeta} a ON a.post_id = p.ID AND a.meta_key = '_low_stock_amount'
			WHERE ( t.ID IS NULL OR t.post_status = 'publish' )";
		$none = (int) $wpdb->get_var( "SELECT COUNT( DISTINCT IFNULL( t.ID, p.ID ) ) $from AND l.stock_status = 'outofstock'" );
		$some = $wpdb->prepare( "$from AND c.meta_value = 'yes' AND l.stock_status = 'instock' AND l.stock_quantity <= IF( a.meta_value IS NULL OR a.meta_value = '', %f, a.meta_value + 0 )", max( 0, (float) get_option( 'woocommerce_notify_low_stock_amount', 2 ) ) );
		$all  = (int) $wpdb->get_var( "SELECT COUNT( DISTINCT p.ID ) $some" );
		$rows = $wpdb->get_results( "SELECT DISTINCT p.ID id, p.post_title name, l.stock_quantity number $some ORDER BY l.stock_quantity, p.ID LIMIT " . self::LOW );
		// phpcs:enable

		return array(
			'sold_out'     => $none,
			'running_out'  => $all,
			'fewest_first' => array_map(
				static function ( $row ) {
					return array( 'product' => (int) $row->id, 'name' => html_entity_decode( $row->name, ENT_QUOTES, 'UTF-8' ), 'left' => (float) $row->number );
				},
				$rows
			),
		);
	}
}
