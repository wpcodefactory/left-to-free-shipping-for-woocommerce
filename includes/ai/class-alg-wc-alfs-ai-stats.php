<?php
/**
 * Amount Left for Free Shipping for WooCommerce - AI: local order numbers.
 *
 * Free and without AI: for each shipping zone, the orders of the last 180 days with status processing or completed,
 * the products subtotal (median, 25th, 75th and 90th percentile), the share of orders already at or above the zone's
 * free shipping amount, the share within 20% below it, and the average shipping charged. Amounts only: no names,
 * emails, addresses or products leave this class. Works with HPOS and the legacy order tables (`wc_get_orders`).
 *
 * @version 3.0.0
 * @since   3.0.0
 * @author  WPFactory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Alg_WC_Left_To_Free_Shipping_AI_Stats' ) ) :

class Alg_WC_Left_To_Free_Shipping_AI_Stats {

	/**
	 * Days of orders counted.
	 */
	const DAYS = 180;

	/**
	 * Most orders counted per zone.
	 */
	const CAP = 5000;

	/**
	 * Order ids read per query.
	 */
	const BATCH = 200;

	/**
	 * Fewer orders than this: too little data for a suggestion.
	 */
	const MIN_ORDERS = 30;

	/**
	 * "Almost there": within this share below the amount.
	 */
	const ALMOST = 0.2;

	/**
	 * Cache (transient) name and lifetime.
	 */
	const TRANSIENT = 'alg_wc_alfs_ai_stats';
	const TTL       = 12 * HOUR_IN_SECONDS;

	/**
	 * Stores with more orders than this in the period count them in the background (REST) instead of on page load.
	 */
	const INLINE_LIMIT = 1500;

	/**
	 * Seconds spent counting at most; the numbers are then marked as partial.
	 */
	const TIME_LIMIT = 25;

	/**
	 * Zone ids by address, for one run.
	 *
	 * @var array
	 */
	protected $zone_ids = array();

	/**
	 * zones.
	 *
	 * The store's zones with their current free shipping amount, from the Status module.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return array Rows of `Alg_WC_Left_To_Free_Shipping_Status::zones()`.
	 */
	function zones() {
		$status = alg_wc_left_to_free_shipping()->get_module( 'status' );
		return ( $status && method_exists( $status, 'zones' ) ? (array) $status->zones() : array() );
	}

	/**
	 * signature.
	 *
	 * The cache is only valid for the same zones, amounts, currency and tax display.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   array $zones Zones.
	 *
	 * @return  string
	 */
	function signature( $zones ) {
		$parts = array( get_woocommerce_currency(), $this->incl_tax() ? 'incl' : 'excl' );
		foreach ( $zones as $z ) {
			$parts[] = $z['id'] . ':' . ( null === $z['amount'] ? '-' : wc_format_decimal( $z['amount'] ) );
		}
		return md5( implode( '|', $parts ) );
	}

	/**
	 * incl_tax.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  bool True when the cart shows prices with tax (amounts are then counted with tax, like the cart).
	 */
	function incl_tax() {
		return ( wc_tax_enabled() && 'incl' === get_option( 'woocommerce_tax_display_cart' ) );
	}

	/**
	 * cached.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  array|null The cached numbers when they still match the zones, else null.
	 */
	function cached() {
		$cache = get_transient( self::TRANSIENT );
		return ( is_array( $cache ) && isset( $cache['sig'] ) && $cache['sig'] === $this->signature( $this->zones() ) ? $cache : null );
	}

	/**
	 * get.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   bool $fresh Count again even when cached.
	 *
	 * @return  array See compute().
	 */
	function get( $fresh = false ) {
		$cache = ( $fresh ? null : $this->cached() );
		if ( null !== $cache ) {
			return $cache;
		}
		$zones = $this->zones();
		$stats = $this->compute( $zones );
		$stats['sig'] = $this->signature( $zones );
		set_transient( self::TRANSIENT, $stats, self::TTL );
		return $stats;
	}

	/**
	 * count_orders.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  int Orders in the period (all zones).
	 */
	function count_orders() {
		$result = wc_get_orders( array_merge( $this->query_args(), array(
			'limit'    => 1,
			'paginate' => true,
		) ) );
		return ( is_object( $result ) && isset( $result->total ) ? (int) $result->total : 0 );
	}

	/**
	 * can_count_now.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  bool True when the numbers are cached or the store is small enough to count them during page load.
	 */
	function can_count_now() {
		return ( null !== $this->cached() || $this->count_orders() <= self::INLINE_LIMIT );
	}

	/**
	 * query_args.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  array `wc_get_orders()` arguments: shop orders (no refunds) of the period, processing or completed.
	 */
	function query_args() {
		return array(
			'type'         => 'shop_order',
			'status'       => array( 'wc-processing', 'wc-completed' ),
			'date_created' => '>=' . ( time() - self::DAYS * DAY_IN_SECONDS ),
			'orderby'      => 'date',
			'order'        => 'DESC',
			'return'       => 'ids',
		);
	}

	/**
	 * zone_id.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   string $country  Country code.
	 * @param   string $state    State code.
	 * @param   string $postcode Postcode.
	 *
	 * @return  int Shipping zone id (0: everywhere else).
	 */
	function zone_id( $country, $state, $postcode ) {
		$key = strtoupper( $country . '|' . $state . '|' . $postcode );
		if ( ! isset( $this->zone_ids[ $key ] ) ) {
			$zone = WC_Shipping_Zones::get_zone_matching_package( array(
				'destination' => array(
					'country'  => $country,
					'state'    => $state,
					'postcode' => $postcode,
				),
			) );
			$this->zone_ids[ $key ] = ( $zone ? (int) $zone->get_id() : 0 );
		}
		return $this->zone_ids[ $key ];
	}

	/**
	 * compute.
	 *
	 * Reads the orders newest first in batches of ids, then each order's stored totals.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   array $zones Zones (see zones()).
	 *
	 * @return  array days, currency, incl_tax, computed_at, partial (bool), scanned, zones (rows, see row()).
	 */
	function compute( $zones ) {
		$currency = get_woocommerce_currency();
		$incl     = $this->incl_tax();
		$known    = array();
		foreach ( $zones as $z ) {
			$known[ (int) $z['id'] ] = $z;
		}
		$values   = array_fill_keys( array_keys( $known ), array() );
		$shipping = array_fill_keys( array_keys( $known ), array() );
		$start    = microtime( true );
		$partial  = false;
		$scanned  = 0;
		$page     = 1;
		do {
			$ids = wc_get_orders( array_merge( $this->query_args(), array(
				'limit' => self::BATCH,
				'paged' => $page,
			) ) );
			$ids = ( is_array( $ids ) ? $ids : array() );
			foreach ( $ids as $id ) {
				$order = wc_get_order( $id );
				if ( ! $order || ! is_a( $order, 'WC_Order' ) || $order->get_currency() !== $currency ) {
					continue;
				}
				$scanned++;
				$country = $order->get_shipping_country();
				if ( '' === (string) $country ) {
					if ( ! count( $order->get_shipping_methods() ) ) {
						continue; // Nothing shipped.
					}
					$country  = $order->get_billing_country();
					$state    = $order->get_billing_state();
					$postcode = $order->get_billing_postcode();
				} else {
					$state    = $order->get_shipping_state();
					$postcode = $order->get_shipping_postcode();
				}
				if ( '' === (string) $country ) {
					continue;
				}
				$zone = $this->zone_id( $country, $state, $postcode );
				if ( ! isset( $values[ $zone ] ) || count( $values[ $zone ] ) >= self::CAP ) {
					continue;
				}
				$subtotal = (float) $order->get_subtotal();
				$ship     = (float) $order->get_shipping_total();
				if ( $incl ) {
					$subtotal += (float) $order->get_cart_tax() + (float) $order->get_discount_tax();
					$ship     += (float) $order->get_shipping_tax();
				}
				$values[ $zone ][]   = round( $subtotal, 2 );
				$shipping[ $zone ][] = $ship;
			}
			$page++;
			$full = true;
			foreach ( $values as $list ) {
				if ( count( $list ) < self::CAP ) {
					$full = false;
					break;
				}
			}
			if ( microtime( true ) - $start > self::TIME_LIMIT ) {
				$partial = ( count( $ids ) === self::BATCH && ! $full );
				break;
			}
		} while ( count( $ids ) === self::BATCH && ! $full );

		$rows = array();
		foreach ( $known as $id => $z ) {
			$rows[] = $this->row( $z, $values[ $id ], $shipping[ $id ] );
		}
		return array(
			'days'        => self::DAYS,
			'currency'    => $currency,
			'incl_tax'    => $incl,
			'computed_at' => time(),
			'partial'     => $partial,
			'scanned'     => $scanned,
			'zones'       => $rows,
		);
	}

	/**
	 * row.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   array $zone     Zone row from the Status module.
	 * @param   array $values   Products subtotal of each order.
	 * @param   array $shipping Shipping charged on each order.
	 *
	 * @return  array zone_id, name, locations, amount (float|null), source, source_label, orders, p25, median, p75,
	 *                p90, avg_shipping, share_free, share_almost (0 to 1, null without an amount), almost_from,
	 *                enough (bool), candidates (list of amount, share_free, share_almost).
	 */
	function row( $zone, $values, $shipping ) {
		sort( $values, SORT_NUMERIC );
		$n      = count( $values );
		$amount = ( null !== $zone['amount'] && (float) $zone['amount'] > 0 ? (float) $zone['amount'] : null );
		$row    = array(
			'zone_id'      => (int) $zone['id'],
			'name'         => (string) $zone['name'],
			'locations'    => (string) $zone['locations'],
			'amount'       => $amount,
			'source'       => (string) $zone['source'],
			'source_label' => (string) $zone['source_label'],
			'orders'       => $n,
			'p25'          => ( $n ? $this->percentile( $values, 0.25 ) : null ),
			'median'       => ( $n ? $this->percentile( $values, 0.5 ) : null ),
			'p75'          => ( $n ? $this->percentile( $values, 0.75 ) : null ),
			'p90'          => ( $n ? $this->percentile( $values, 0.9 ) : null ),
			'avg_shipping' => ( $n ? round( array_sum( $shipping ) / $n, 2 ) : null ),
			'share_free'   => null,
			'share_almost' => null,
			'almost_from'  => ( null !== $amount ? round( $amount * ( 1 - self::ALMOST ), 2 ) : null ),
			'enough'       => ( $n >= self::MIN_ORDERS ),
			'candidates'   => array(),
		);
		if ( $n && null !== $amount ) {
			$row['share_free']   = $this->share_at_or_above( $values, $amount );
			$row['share_almost'] = $this->share_almost( $values, $amount );
		}
		if ( $row['enough'] ) {
			$row['candidates'] = $this->candidates( $values, $amount );
		}
		return $row;
	}

	/**
	 * percentile.
	 *
	 * Linear between the two nearest ranks (the same as PERCENTILE.INC in spreadsheets).
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   array $sorted Values, sorted.
	 * @param   float $p      0 to 1.
	 *
	 * @return  float
	 */
	function percentile( $sorted, $p ) {
		$n = count( $sorted );
		if ( 1 === $n ) {
			return (float) $sorted[0];
		}
		$h  = ( $n - 1 ) * $p;
		$lo = (int) floor( $h );
		$hi = min( $lo + 1, $n - 1 );
		return round( $sorted[ $lo ] + ( $h - $lo ) * ( $sorted[ $hi ] - $sorted[ $lo ] ), 2 );
	}

	/**
	 * share_at_or_above.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  float 0 to 1, rounded to 3 places.
	 */
	function share_at_or_above( $values, $amount ) {
		$count = 0;
		foreach ( $values as $v ) {
			if ( $v >= $amount ) {
				$count++;
			}
		}
		return ( count( $values ) ? round( $count / count( $values ), 3 ) : 0.0 );
	}

	/**
	 * share_almost.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  float 0 to 1: orders from 80% of the amount up to just under it.
	 */
	function share_almost( $values, $amount ) {
		$from  = $amount * ( 1 - self::ALMOST );
		$count = 0;
		foreach ( $values as $v ) {
			if ( $v >= $from && $v < $amount ) {
				$count++;
			}
		}
		return ( count( $values ) ? round( $count / count( $values ), 3 ) : 0.0 );
	}

	/**
	 * nice.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   float $amount Amount.
	 *
	 * @return  float A round amount near it (to 5 under 100, to 10 under 500, else to 50).
	 */
	function nice( $amount ) {
		$step = ( $amount < 100 ? 5 : ( $amount < 500 ? 10 : 50 ) );
		return max( $step, round( $amount / $step ) * $step );
	}

	/**
	 * candidates.
	 *
	 * Round amounts the AI may weigh, each with the shares it would give, so the AI never has to guess a number.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   array      $sorted Values, sorted.
	 * @param   float|null $amount Current amount.
	 *
	 * @return  array Rows: amount, share_free, share_almost.
	 */
	function candidates( $sorted, $amount ) {
		$list = array();
		foreach ( array( 0.5, 0.6, 0.7, 0.75, 0.8, 0.9 ) as $p ) {
			$list[] = $this->nice( $this->percentile( $sorted, $p ) );
		}
		if ( null !== $amount ) {
			foreach ( array( 0.8, 0.9, 1.1, 1.2 ) as $f ) {
				$list[] = $this->nice( $amount * $f );
			}
		}
		$list = array_values( array_unique( array_map( 'floatval', $list ) ) );
		sort( $list, SORT_NUMERIC );
		$rows = array();
		foreach ( $list as $a ) {
			$rows[] = array(
				'amount'       => $a,
				'share_free'   => $this->share_at_or_above( $sorted, $a ),
				'share_almost' => $this->share_almost( $sorted, $a ),
			);
		}
		return $rows;
	}

}

endif;

return new Alg_WC_Left_To_Free_Shipping_AI_Stats();
