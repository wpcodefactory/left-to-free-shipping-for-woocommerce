<?php
/**
 * Amount Left for Free Shipping for WooCommerce - AI: suggest a free shipping amount per zone (A1).
 *
 * One AI call per click for all zones with enough orders, from the local numbers only. The merchant sees the current
 * and the suggested amount per zone with the reason, and "Use this amount" writes the minimum of that zone's
 * WooCommerce Free shipping method (after a confirm in the browser). Every change is logged with the old value and can
 * be undone for 30 days.
 *
 * @version 3.0.0
 * @since   3.0.0
 * @author  WPFactory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Alg_WC_Left_To_Free_Shipping_AI_Threshold' ) ) :

class Alg_WC_Left_To_Free_Shipping_AI_Threshold {

	/**
	 * Model, output tokens at most, task name in usage.
	 */
	const MODEL      = 'claude-sonnet-5-5';
	const MAX_TOKENS = 900;
	const TASK       = 'threshold-advisor';

	/**
	 * Change log option (new option, not autoloaded).
	 */
	const LOG = 'alg_wc_left_to_free_shipping_ai_threshold_log';

	/**
	 * The last suggestion, kept for a day so it survives a reload.
	 */
	const LAST = 'alg_wc_alfs_ai_threshold_last';

	/**
	 * Days a change can be undone.
	 */
	const UNDO_DAYS = 30;

	/**
	 * The AI module.
	 *
	 * @var Alg_WC_Left_To_Free_Shipping_AI
	 */
	protected $ai;

	/**
	 * Constructor.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   Alg_WC_Left_To_Free_Shipping_AI $ai The AI module.
	 */
	function __construct( $ai ) {
		$this->ai = $ai;
	}

	/**
	 * money.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   float|null $amount Amount.
	 *
	 * @return  string Plain text price, for example "€49.00".
	 */
	static function money( $amount ) {
		return ( null === $amount ? '' : html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES, 'UTF-8' ) );
	}

	/**
	 * system_prompt.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  string
	 */
	function system_prompt() {
		return 'You advise a WooCommerce store owner on the free shipping amount (the order value from which shipping is free) for each shipping zone. ' .
			'Use only the numbers given by the user. Never invent numbers, sales results, conversion rates or promises; when you mention a share, take it from the candidate amounts or zone numbers given. ' .
			'Prefer a round amount from the candidate list. A good amount is a little above the typical order, so that many shoppers add a small item to reach it, without making shipping feel expensive. ' .
			'If a zone has fewer than ' . Alg_WC_Left_To_Free_Shipping_AI_Stats::MIN_ORDERS . ' orders, say there is too little data, suggest keeping the current amount (suggested_amount = the current amount, or null when it has none) and set confidence to "low". ' .
			'Write reason (at most 2 short sentences) and expected (1 short sentence, for example "About 1 in 5 orders would need a small top-up.") in ' . $this->ai->user_language() . ', in plain words for a shop owner, without dashes or markdown. ' .
			'Answer with JSON only, no other text: {"zones":[{"zone_id":1,"suggested_amount":55,"reason":"...","expected":"...","confidence":"low|medium|high"}]}, one item per zone given.';
	}

	/**
	 * prompt.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   array $zones Zone rows with enough orders (see Alg_WC_Left_To_Free_Shipping_AI_Stats::row()).
	 * @param   array $stats All numbers.
	 *
	 * @return  string Numbers only: no customer data.
	 */
	function prompt( $zones, $stats ) {
		$data = array(
			'currency'          => $stats['currency'],
			'period_days'       => $stats['days'],
			'amounts_with_tax'  => (bool) $stats['incl_tax'],
			'order_value'       => 'products subtotal of orders with status processing or completed',
			'almost_there_band' => 'from 80% of the amount up to just under it',
			'zones'             => array(),
		);
		foreach ( $zones as $z ) {
			$data['zones'][] = array(
				'zone_id'                   => $z['zone_id'],
				'zone'                      => $z['name'],
				'current_amount'            => $z['amount'],
				'current_amount_note'       => ( null === $z['amount'] ? 'this zone has no free shipping amount today' : $z['source_label'] ),
				'orders'                    => $z['orders'],
				'order_value_25th'          => $z['p25'],
				'order_value_median'        => $z['median'],
				'order_value_75th'          => $z['p75'],
				'order_value_90th'          => $z['p90'],
				'average_shipping_charged'  => $z['avg_shipping'],
				'share_at_or_above_current' => $z['share_free'],
				'share_almost_there_now'    => $z['share_almost'],
				'candidate_amounts'         => $z['candidates'],
			);
		}
		return "Numbers from the store's own orders:\n" . wp_json_encode( $data );
	}

	/**
	 * suggest.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  array|WP_Error zones (see result_row()), credits, balance, pill.
	 */
	function suggest() {
		$stats = $this->ai->stats->get();
		$ask   = array();
		foreach ( $stats['zones'] as $z ) {
			if ( $z['enough'] ) {
				$ask[] = $z;
			}
		}
		$answers = array();
		$charged = null;
		if ( ! empty( $ask ) ) {
			$r = $this->ai->complete( $this->system_prompt(), $this->prompt( $ask, $stats ), self::TASK, self::MODEL, self::MAX_TOKENS );
			if ( is_wp_error( $r ) ) {
				return $r;
			}
			$answers = $this->parse( $r['text'], $ask );
			if ( is_wp_error( $answers ) ) {
				return $this->ai->reject( $r, $answers );
			}
			$charged = $r;
		}
		$rows = array();
		foreach ( $stats['zones'] as $z ) {
			$rows[] = $this->result_row( $z, isset( $answers[ $z['zone_id'] ] ) ? $answers[ $z['zone_id'] ] : null );
		}
		$out = array(
			'zones'     => $rows,
			'asked'     => count( $ask ),
			'time'      => time(),
		);
		set_transient( self::LAST, $out, DAY_IN_SECONDS );
		return array_merge( $out, $this->ai->charge_info( $charged ) );
	}

	/**
	 * parse.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   string $text The AI answer.
	 * @param   array  $ask  Zones asked about.
	 *
	 * @return  array|WP_Error zone_id => suggested_amount (float|null), reason, expected, confidence.
	 */
	function parse( $text, $ask ) {
		$json = $this->ai->decode_json( $text );
		if ( ! is_array( $json ) || ! isset( $json['zones'] ) || ! is_array( $json['zones'] ) ) {
			return new WP_Error( 'alfs_ai_bad_answer', 'no zones' );
		}
		$asked = array();
		foreach ( $ask as $z ) {
			$asked[ $z['zone_id'] ] = $z;
		}
		$out = array();
		foreach ( $json['zones'] as $item ) {
			if ( ! is_array( $item ) || ! isset( $item['zone_id'] ) || ! isset( $asked[ (int) $item['zone_id'] ] ) ) {
				continue;
			}
			$z      = $asked[ (int) $item['zone_id'] ];
			$amount = ( isset( $item['suggested_amount'] ) && is_numeric( $item['suggested_amount'] ) ? round( (float) $item['suggested_amount'], 2 ) : null );
			$top    = max( (float) $z['p90'], (float) $z['amount'] ) * 3;
			if ( null !== $amount && ( $amount <= 0 || $amount > $top ) ) {
				continue; // Not a believable amount for these orders.
			}
			$reason   = $this->ai->clean_text( isset( $item['reason'] ) ? $item['reason'] : '' );
			$expected = $this->ai->clean_text( isset( $item['expected'] ) ? $item['expected'] : '' );
			if ( '' === $reason ) {
				continue;
			}
			$confidence = ( isset( $item['confidence'] ) && in_array( $item['confidence'], array( 'low', 'medium', 'high' ), true ) ? $item['confidence'] : 'low' );
			$out[ (int) $z['zone_id'] ] = array(
				'suggested_amount' => $amount,
				'reason'           => $reason,
				'expected'         => $expected,
				'confidence'       => $confidence,
			);
		}
		return ( empty( $out ) ? new WP_Error( 'alfs_ai_bad_answer', 'no usable zone' ) : $out );
	}

	/**
	 * result_row.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   array      $z      Zone numbers.
	 * @param   array|null $answer The AI's suggestion for it.
	 *
	 * @return  array zone_id, name, current, current_text, suggested, suggested_text, reason, expected, confidence,
	 *                confidence_label, state (suggested, same, little_data, no_answer), can_apply, apply_note.
	 */
	function result_row( $z, $answer ) {
		$row = array(
			'zone_id'          => $z['zone_id'],
			'name'             => $z['name'],
			'current'          => $z['amount'],
			'current_text'     => ( null === $z['amount'] ? __( 'None', 'amount-left-free-shipping-woocommerce' ) : self::money( $z['amount'] ) ),
			'suggested'        => null,
			'suggested_text'   => '',
			'reason'           => '',
			'expected'         => '',
			'confidence'       => '',
			'confidence_label' => '',
			'state'            => 'no_answer',
			'can_apply'        => false,
			'apply_note'       => '',
		);
		if ( ! $z['enough'] ) {
			$row['state']  = 'little_data';
			$row['reason'] = sprintf(
				/* translators: 1: Number of orders, 2: Number of days, 3: Minimum number of orders. */
				_n( 'Too little data: %1$s order in the last %2$s days. A suggestion needs at least %3$s, so keep your current amount for now.',
					'Too little data: %1$s orders in the last %2$s days. A suggestion needs at least %3$s, so keep your current amount for now.',
					$z['orders'], 'amount-left-free-shipping-woocommerce' ),
				number_format_i18n( $z['orders'] ), number_format_i18n( Alg_WC_Left_To_Free_Shipping_AI_Stats::DAYS ), number_format_i18n( Alg_WC_Left_To_Free_Shipping_AI_Stats::MIN_ORDERS )
			);
			return $row;
		}
		if ( null === $answer ) {
			$row['reason'] = __( 'The AI gave no suggestion for this zone.', 'amount-left-free-shipping-woocommerce' );
			return $row;
		}
		$labels = array(
			'low'    => __( 'Low confidence', 'amount-left-free-shipping-woocommerce' ),
			'medium' => __( 'Medium confidence', 'amount-left-free-shipping-woocommerce' ),
			'high'   => __( 'High confidence', 'amount-left-free-shipping-woocommerce' ),
		);
		$row['suggested']        = $answer['suggested_amount'];
		$row['suggested_text']   = ( null === $answer['suggested_amount'] ? __( 'None', 'amount-left-free-shipping-woocommerce' ) : self::money( $answer['suggested_amount'] ) );
		$row['reason']           = $answer['reason'];
		$row['expected']         = $answer['expected'];
		$row['confidence']       = $answer['confidence'];
		$row['confidence_label'] = $labels[ $answer['confidence'] ];
		$same                    = ( null === $answer['suggested_amount'] || ( null !== $z['amount'] && abs( $answer['suggested_amount'] - $z['amount'] ) < 0.005 ) );
		$row['state']            = ( $same ? 'same' : 'suggested' );
		if ( ! $same ) {
			$method = $this->free_shipping_method( $z['zone_id'] );
			if ( is_wp_error( $method ) ) {
				$row['apply_note'] = $method->get_error_message();
			} else {
				$row['can_apply'] = true;
				if ( 'manual' === $z['source'] ) {
					$row['apply_note'] = __( 'Your own amount for everyone still decides what the bar shows. This changes only the WooCommerce Free shipping minimum of this zone.', 'amount-left-free-shipping-woocommerce' );
				}
			}
		}
		return $row;
	}

	/**
	 * last.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  array|null The last suggestion (one day).
	 */
	function last() {
		$last = get_transient( self::LAST );
		return ( is_array( $last ) ? $last : null );
	}

	/**
	 * update_last.
	 *
	 * Keeps the kept suggestion in step with an applied or undone amount, so a reload shows the right state.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   int   $zone_id Zone id.
	 * @param   float $amount  Amount the zone uses now (0: none).
	 */
	function update_last( $zone_id, $amount ) {
		$last = $this->last();
		if ( null === $last || empty( $last['zones'] ) ) {
			return;
		}
		foreach ( $last['zones'] as $i => $row ) {
			if ( (int) $row['zone_id'] !== (int) $zone_id || 'little_data' === $row['state'] || 'no_answer' === $row['state'] ) {
				continue;
			}
			$row['current']      = ( $amount > 0 ? (float) $amount : null );
			$row['current_text'] = ( $amount > 0 ? self::money( $amount ) : __( 'None', 'amount-left-free-shipping-woocommerce' ) );
			$same                = ( null === $row['suggested'] || ( null !== $row['current'] && abs( $row['suggested'] - $row['current'] ) < 0.005 ) );
			$row['state']        = ( $same ? 'same' : 'suggested' );
			$last['zones'][ $i ] = $row;
		}
		set_transient( self::LAST, $last, DAY_IN_SECONDS );
	}

	/**
	 * free_shipping_method.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   int $zone_id Zone id.
	 *
	 * @return  WC_Shipping_Free_Shipping|WP_Error The zone's enabled Free shipping method that uses a minimum amount.
	 */
	function free_shipping_method( $zone_id ) {
		$zone = WC_Shipping_Zones::get_zone( (int) $zone_id );
		if ( ! $zone ) {
			return new WP_Error( 'alfs_ai_no_zone', __( 'This shipping zone no longer exists.', 'amount-left-free-shipping-woocommerce' ) );
		}
		foreach ( $zone->get_shipping_methods( true ) as $method ) {
			if ( $method instanceof WC_Shipping_Free_Shipping ) {
				if ( ! in_array( $method->get_option( 'requires' ), array( 'min_amount', 'either', 'both' ), true ) ) {
					return new WP_Error( 'alfs_ai_no_minimum', __( 'The Free shipping method of this zone does not use a minimum order amount. Set one in WooCommerce shipping zones first.', 'amount-left-free-shipping-woocommerce' ) );
				}
				return $method;
			}
		}
		return new WP_Error( 'alfs_ai_no_method', __( 'This zone has no Free shipping method. Add one in WooCommerce shipping zones to use an amount.', 'amount-left-free-shipping-woocommerce' ) );
	}

	/**
	 * write_min_amount.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   WC_Shipping_Free_Shipping $method Method.
	 * @param   string                    $value  New minimum.
	 */
	function write_min_amount( $method, $value ) {
		$key      = $method->get_instance_option_key();
		$settings = get_option( $key, null );
		if ( ! is_array( $settings ) ) {
			$settings = (array) $method->instance_settings;
		}
		$settings['min_amount'] = $value;
		update_option( $key, $settings );
		WC_Cache_Helper::get_transient_version( 'shipping', true );
	}

	/**
	 * apply.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   int   $zone_id Zone id.
	 * @param   float $amount  New amount.
	 *
	 * @return  array|WP_Error Log entry plus a message.
	 */
	function apply( $zone_id, $amount ) {
		$amount = (float) $amount;
		if ( $amount <= 0 || $amount > 1000000 ) {
			return new WP_Error( 'alfs_ai_bad_amount', __( 'Please use an amount above zero.', 'amount-left-free-shipping-woocommerce' ), array( 'status' => 400 ) );
		}
		$method = $this->free_shipping_method( $zone_id );
		if ( is_wp_error( $method ) ) {
			$method->add_data( array( 'status' => 400 ) );
			return $method;
		}
		$zone  = WC_Shipping_Zones::get_zone( (int) $zone_id );
		$name  = ( 0 === (int) $zone_id ? __( 'Everywhere else', 'amount-left-free-shipping-woocommerce' ) : $zone->get_zone_name() );
		$old   = (string) $method->get_option( 'min_amount' );
		$new   = wc_format_decimal( $amount, wc_get_price_decimals() );
		$this->write_min_amount( $method, $new );
		$entry = array(
			'id'          => strtolower( wp_generate_password( 10, false, false ) ),
			'zone_id'     => (int) $zone_id,
			'zone_name'   => $name,
			'instance_id' => (int) $method->get_instance_id(),
			'old'         => $old,
			'new'         => $new,
			'time'        => time(),
			'user'        => get_current_user_id(),
			'undone'      => 0,
		);
		$log = $this->log();
		array_unshift( $log, $entry );
		update_option( self::LOG, array_slice( $log, 0, 20 ), false );
		$this->update_last( $zone_id, (float) $new );
		return $this->entry_for_screen( $entry ) + array(
			'message' => sprintf(
				/* translators: 1: Shipping zone name, 2: Amount. */
				__( 'Saved. Free shipping in %1$s now starts at %2$s.', 'amount-left-free-shipping-woocommerce' ),
				$name, self::money( (float) $new )
			),
		);
	}

	/**
	 * undo.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   string $id Log entry id.
	 *
	 * @return  array|WP_Error message.
	 */
	function undo( $id ) {
		$log = $this->log();
		foreach ( $log as $i => $entry ) {
			if ( $entry['id'] !== $id ) {
				continue;
			}
			if ( ! empty( $entry['undone'] ) ) {
				return new WP_Error( 'alfs_ai_undone', __( 'This change was already undone.', 'amount-left-free-shipping-woocommerce' ), array( 'status' => 409 ) );
			}
			$method = WC_Shipping_Zones::get_shipping_method( $entry['instance_id'] );
			if ( ! $method || ! ( $method instanceof WC_Shipping_Free_Shipping ) ) {
				return new WP_Error( 'alfs_ai_no_method', __( 'The Free shipping method of this zone was removed, so there is nothing to undo.', 'amount-left-free-shipping-woocommerce' ), array( 'status' => 409 ) );
			}
			if ( wc_format_decimal( $method->get_option( 'min_amount' ) ) !== wc_format_decimal( $entry['new'] ) ) {
				return new WP_Error( 'alfs_ai_changed', __( 'The amount was changed again after this, so Undo would overwrite that change. Change it in WooCommerce shipping zones instead.', 'amount-left-free-shipping-woocommerce' ), array( 'status' => 409 ) );
			}
			$this->write_min_amount( $method, $entry['old'] );
			$log[ $i ]['undone'] = time();
			update_option( self::LOG, $log, false );
			$this->update_last( $entry['zone_id'], (float) $entry['old'] );
			return array(
				'id'      => $entry['id'],
				'last'    => $this->last(),
				'message' => ( '' === $entry['old'] ?
					/* translators: %s: Shipping zone name. */
					sprintf( __( 'Undone. %s has no minimum amount again.', 'amount-left-free-shipping-woocommerce' ), $entry['zone_name'] ) :
					/* translators: 1: Shipping zone name, 2: Amount. */
					sprintf( __( 'Undone. Free shipping in %1$s starts at %2$s again.', 'amount-left-free-shipping-woocommerce' ), $entry['zone_name'], self::money( (float) $entry['old'] ) ) ),
			);
		}
		return new WP_Error( 'alfs_ai_no_change', __( 'This change can no longer be undone.', 'amount-left-free-shipping-woocommerce' ), array( 'status' => 404 ) );
	}

	/**
	 * log.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  array Entries of the last 30 days, newest first.
	 */
	function log() {
		$log   = get_option( self::LOG, array() );
		$since = time() - self::UNDO_DAYS * DAY_IN_SECONDS;
		return array_values( array_filter( is_array( $log ) ? $log : array(), function ( $e ) use ( $since ) {
			return ( is_array( $e ) && isset( $e['id'], $e['time'] ) && $e['time'] >= $since );
		} ) );
	}

	/**
	 * recent.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  array Changes that can still be undone, for the screen.
	 */
	function recent() {
		$out = array();
		foreach ( $this->log() as $entry ) {
			if ( empty( $entry['undone'] ) ) {
				$out[] = $this->entry_for_screen( $entry );
			}
		}
		return array_slice( $out, 0, 5 );
	}

	/**
	 * entry_for_screen.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   array $entry Log entry.
	 *
	 * @return  array id, zone_id, text.
	 */
	function entry_for_screen( $entry ) {
		return array(
			'id'      => $entry['id'],
			'zone_id' => $entry['zone_id'],
			'text'    => sprintf(
				/* translators: 1: Date, 2: Shipping zone name, 3: Old amount, 4: New amount. */
				__( '%1$s: %2$s from %3$s to %4$s', 'amount-left-free-shipping-woocommerce' ),
				date_i18n( get_option( 'date_format' ), $entry['time'] ),
				$entry['zone_name'],
				( '' === $entry['old'] ? __( 'no minimum', 'amount-left-free-shipping-woocommerce' ) : self::money( (float) $entry['old'] ) ),
				self::money( (float) $entry['new'] )
			),
		);
	}

}

endif;
