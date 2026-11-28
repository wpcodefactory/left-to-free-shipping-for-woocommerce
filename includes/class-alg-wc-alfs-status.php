<?php
/**
 * Amount Left for Free Shipping for WooCommerce - Status.
 *
 * What the Status screen shows: the free shipping amount per shipping zone, where the bar is switched on, and plain
 * checks for setups that keep the bar hidden. Read only: nothing here changes settings.
 *
 * @version 3.0.0
 * @since   3.0.0
 * @author  WPFactory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Alg_WC_Left_To_Free_Shipping_Status' ) ) :

class Alg_WC_Left_To_Free_Shipping_Status {

	/**
	 * Option prefix.
	 */
	const P = 'alg_wc_left_to_free_shipping_';

	/**
	 * zones.
	 *
	 * One row per WooCommerce shipping zone plus "Everywhere else" (zone 0).
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return array Rows: id, name, locations, amount (float or null), amount_html, source (free_shipping, coupon_only,
	 *               manual, none, no_methods), source_label, shows (bool), method_title.
	 */
	function zones() {
		if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
			return array();
		}
		$rows   = array();
		$zones  = WC_Shipping_Zones::get_zones();
		$zone0  = new WC_Shipping_Zone( 0 );
		$manual = (float) get_option( self::P . 'manual_min_amount', 0 );
		$use_manual = ( 'yes' === get_option( self::P . 'mma_enabled', 'yes' ) && $manual > 0 );
		$all    = array();
		foreach ( $zones as $z ) {
			$all[] = array(
				'id'        => (int) $z['zone_id'],
				'name'      => $z['zone_name'],
				'locations' => wp_strip_all_tags( $z['formatted_zone_location'] ),
				'methods'   => $z['shipping_methods'],
			);
		}
		$all[] = array(
			'id'        => 0,
			'name'      => __( 'Everywhere else', 'amount-left-free-shipping-woocommerce' ),
			'locations' => __( 'Places not covered by your other zones', 'amount-left-free-shipping-woocommerce' ),
			'methods'   => $zone0->get_shipping_methods(),
		);
		foreach ( $all as $z ) {
			$row = array(
				'id'           => $z['id'],
				'name'         => $z['name'],
				'locations'    => $z['locations'],
				'amount'       => null,
				'amount_html'  => '',
				'source'       => 'none',
				'source_label' => '',
				'shows'        => false,
				'method_title' => '',
			);
			$enabled = array_filter( (array) $z['methods'], function ( $m ) {
				return ( is_object( $m ) && 'yes' === $m->enabled );
			} );
			$free = null;
			foreach ( $enabled as $m ) {
				if ( $m instanceof WC_Shipping_Free_Shipping ) {
					$free = $m;
					break;
				}
			}
			if ( $use_manual ) {
				$row['amount']       = $manual;
				$row['source']       = 'manual';
				$row['source_label'] = __( 'Your own amount', 'amount-left-free-shipping-woocommerce' );
				$row['shows']        = true;
			} elseif ( $free && in_array( $free->requires, array( 'min_amount', 'either', 'both' ), true ) && (float) $free->min_amount > 0 ) {
				$row['amount']       = (float) $free->min_amount;
				$row['source']       = 'free_shipping';
				$row['source_label'] = ( 'both' === $free->requires ?
					__( 'Free shipping method, with a coupon', 'amount-left-free-shipping-woocommerce' ) :
					__( 'Free shipping method', 'amount-left-free-shipping-woocommerce' ) );
				$row['shows']        = true;
				$row['method_title'] = $free->get_title();
			} elseif ( $free && 'coupon' === $free->requires ) {
				$row['source']       = 'coupon_only';
				$row['source_label'] = __( 'Free shipping only with a coupon', 'amount-left-free-shipping-woocommerce' );
			} elseif ( $free ) {
				$row['amount']       = 0.0;
				$row['source']       = 'free_shipping';
				$row['source_label'] = __( 'Free shipping on every order', 'amount-left-free-shipping-woocommerce' );
				$row['shows']        = true;
			} elseif ( empty( $enabled ) ) {
				$row['source']       = 'no_methods';
				$row['source_label'] = __( 'No shipping methods', 'amount-left-free-shipping-woocommerce' );
			} else {
				$row['source_label'] = __( 'No free shipping in this zone', 'amount-left-free-shipping-woocommerce' );
			}
			if ( null !== $row['amount'] ) {
				$row['amount_html'] = ( $row['amount'] > 0 ? wc_price( $row['amount'] ) : __( 'Every order', 'amount-left-free-shipping-woocommerce' ) );
			}
			$rows[] = $row;
		}
		return $rows;
	}

	/**
	 * places.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return array key => array( label, on (bool), where ).
	 */
	function places() {
		$on = function ( $key ) {
			return ( 'yes' === get_option( Alg_WC_Left_To_Free_Shipping_Status::P . $key, 'no' ) );
		};
		$places = array(
			'cart'         => array( 'label' => __( 'Cart', 'amount-left-free-shipping-woocommerce' ), 'on' => $on( 'info_enabled_cart' ) ),
			'mini_cart'    => array( 'label' => __( 'Mini cart', 'amount-left-free-shipping-woocommerce' ), 'on' => $on( 'info_enabled_mini_cart' ) ),
			'checkout'     => array( 'label' => __( 'Checkout', 'amount-left-free-shipping-woocommerce' ), 'on' => $on( 'info_enabled_checkout' ) ),
			'add_to_cart'  => array( 'label' => __( 'After "Added to cart"', 'amount-left-free-shipping-woocommerce' ), 'on' => $on( 'info_enabled_add_to_cart' ) ),
			'store_notice' => array( 'label' => __( 'Sticky bar', 'amount-left-free-shipping-woocommerce' ), 'on' => $on( 'info_enabled_store_notice' ) ),
			'wc_notice'    => array( 'label' => __( 'Shop notice', 'amount-left-free-shipping-woocommerce' ), 'on' => $on( 'default_notice_enabled' ) ),
			'widget'       => array( 'label' => __( 'Widget', 'amount-left-free-shipping-woocommerce' ), 'on' => (bool) is_active_widget( false, false, 'alg_wc_widget_left_to_free_shipping' ) ),
		);
		return apply_filters( 'alg_wc_alfs_status_places', $places );
	}

	/**
	 * checks.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return array Rows: state (ok, warn, info), title, text, link (URL or ''), link_text.
	 */
	function checks() {
		$checks = array();
		if ( 'yes' !== get_option( self::P . 'enabled', 'yes' ) ) {
			$checks[] = $this->check( 'warn', __( 'The bar is switched off.', 'amount-left-free-shipping-woocommerce' ),
				__( 'Turn it on in Rules to show it again.', 'amount-left-free-shipping-woocommerce' ) );
		}
		$live = array_filter( wp_list_pluck( $this->places(), 'on' ) );
		if ( empty( $live ) ) {
			$checks[] = $this->check( 'warn', __( 'The bar is not shown anywhere yet.', 'amount-left-free-shipping-woocommerce' ),
				__( 'Pick at least one place, for example the cart.', 'amount-left-free-shipping-woocommerce' ), 'places' );
		}
		$cart_id = function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'cart' ) : 0;
		$co_id   = function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'checkout' ) : 0;
		$blocks  = ( $cart_id > 0 && has_block( 'woocommerce/cart', $cart_id ) ) || ( $co_id > 0 && has_block( 'woocommerce/checkout', $co_id ) );
		if ( $blocks ) {
			$checks[] = $this->check( 'ok', __( 'Your cart and checkout use WooCommerce blocks.', 'amount-left-free-shipping-woocommerce' ),
				__( 'The bar shows inside them. Nothing to do.', 'amount-left-free-shipping-woocommerce' ) );
		} elseif ( $cart_id > 0 ) {
			$checks[] = $this->check( 'ok', __( 'Your cart uses the classic cart page.', 'amount-left-free-shipping-woocommerce' ),
				__( 'The bar shows in it. Nothing to do.', 'amount-left-free-shipping-woocommerce' ) );
		}
		if ( 'yes' === get_option( 'woocommerce_shipping_cost_requires_address', 'no' ) ) {
			$checks[] = $this->check( 'warn', __( 'Shipping costs show only after an address is entered.', 'amount-left-free-shipping-woocommerce' ),
				__( 'Guests see the goal of your store country until they enter an address.', 'amount-left-free-shipping-woocommerce' ) );
		} else {
			$checks[] = $this->check( 'ok', __( 'Shipping costs show before an address is entered.', 'amount-left-free-shipping-woocommerce' ),
				__( 'Guests see the goal of your store country until they enter an address.', 'amount-left-free-shipping-woocommerce' ) );
		}
		foreach ( $this->zones() as $z ) {
			if ( 'coupon_only' === $z['source'] ) {
				/* translators: %s: Shipping zone name. */
				$checks[] = $this->check( 'warn', sprintf( __( 'In "%s" free shipping needs a coupon.', 'amount-left-free-shipping-woocommerce' ), $z['name'] ),
					__( 'There is no amount to count down to, so the bar stays hidden there.', 'amount-left-free-shipping-woocommerce' ), 'wc-zones' );
			}
		}
		$coupons = get_posts( array(
			'post_type'      => 'shop_coupon',
			'post_status'    => 'publish',
			'posts_per_page' => 3,
			'fields'         => 'ids',
			'meta_key'       => 'free_shipping', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- admin screen only, 3 rows.
			'meta_value'     => 'yes', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- admin screen only, 3 rows.
		) );
		if ( ! empty( $coupons ) ) {
			$codes = array_map( 'wc_format_coupon_code', array_map( 'get_the_title', $coupons ) );
			$checks[] = $this->check( 'info',
				/* translators: %s: Coupon codes. */
				sprintf( _n( 'The coupon %s gives free shipping.', 'The coupons %s give free shipping.', count( $codes ), 'amount-left-free-shipping-woocommerce' ), '"' . implode( '", "', $codes ) . '"' ),
				__( 'When one is applied the bar shows your "free shipping reached" text.', 'amount-left-free-shipping-woocommerce' ), 'messages' );
		}
		return apply_filters( 'alg_wc_alfs_status_checks', $checks );
	}

	/**
	 * summary.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return array title, lead, live (int).
	 */
	function summary() {
		$live  = array_keys( array_filter( wp_list_pluck( $this->places(), 'on' ) ) );
		$count = count( $live );
		if ( 'yes' !== get_option( self::P . 'enabled', 'yes' ) ) {
			$title = __( 'Your bar is switched off', 'amount-left-free-shipping-woocommerce' );
		} elseif ( 0 === $count ) {
			$title = __( 'Your bar is ready, pick where it shows', 'amount-left-free-shipping-woocommerce' );
		} else {
			/* translators: %d: Number of places. */
			$title = sprintf( _n( 'Your bar is live in %d place', 'Your bar is live in %d places', $count, 'amount-left-free-shipping-woocommerce' ), $count );
		}
		$shows = wp_list_pluck( array_filter( $this->zones(), function ( $z ) {
			return $z['shows'];
		} ), 'name' );
		$lead = ( empty( $shows ) ?
			__( 'None of your shipping zones has free shipping yet, so shoppers see no bar.', 'amount-left-free-shipping-woocommerce' ) :
			/* translators: %s: Zone names. */
			sprintf( __( 'Shoppers in %s see how much more they need for free shipping.', 'amount-left-free-shipping-woocommerce' ), wp_sprintf_l( '%l', array_values( $shows ) ) ) );
		return array( 'title' => $title, 'lead' => $lead, 'live' => $count );
	}

	/**
	 * check.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	protected function check( $state, $title, $text, $link = '' ) {
		return array( 'state' => $state, 'title' => $title, 'text' => $text, 'link' => $link );
	}

}

endif;

return new Alg_WC_Left_To_Free_Shipping_Status();
