<?php
/**
 * Amount Left for Free Shipping for WooCommerce - Core Class.
 *
 * @version 2.5.6
 * @since   1.0.0
 * @author  WPFactory
 */

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

if ( ! class_exists( 'Alg_WC_Left_To_Free_Shipping_Core' ) ) :

class Alg_WC_Left_To_Free_Shipping_Core {

	/**
	 * Rates WooCommerce is calculating right now (while `hide_shipping_methods()` runs), else null.
	 *
	 * @since 3.0.5
	 *
	 * @var array|null
	 */
	protected $rates_in_progress = null;

	/**
	 * Constructor.
	 *
	 * @version 2.5.6
	 * @since   1.0.0
	 * @todo    [maybe] move shortcodes inside `alg_wc_left_to_free_shipping_enabled` (or maybe remove `alg_wc_left_to_free_shipping_enabled` completely?)
	 */
	function __construct() {
		add_filter( 'alg_wc_alfs_settings_keys', array( $this, 'settings_keys' ) );
		if ( 'yes' === get_option( 'alg_wc_left_to_free_shipping_enabled', 'yes' ) ) {
			// Cart
			if ( 'yes' === get_option( 'alg_wc_left_to_free_shipping_info_enabled_cart', 'no' ) ) {
				add_action(
					get_option( 'alg_wc_left_to_free_shipping_info_position_cart', 'woocommerce_after_cart_totals' ),
					array( $this, 'show_left_to_free_shipping_info_cart' ),
					get_option( 'alg_wc_left_to_free_shipping_info_priority_cart', 10 )
				);
			}
			// Shortcodes
			add_shortcode( 'alg_get_left_to_free_shipping',          array( $this, 'get_left_to_free_shipping_shortcode' ) ); // deprecated
			add_shortcode( 'alg_wc_left_to_free_shipping',           array( $this, 'get_left_to_free_shipping_shortcode' ) );
			add_shortcode( 'alg_wc_left_to_free_shipping_translate', array( $this, 'translate_shortcode' ) );
			add_action( 'woocommerce_add_to_cart_validation', array( $this, 'clear_notices' ), 1 );
			// Core loaded
			do_action( 'alg_wc_left_to_free_shipping_core_loaded', $this );
			// Min amount extra options
			add_filter( 'alg_wc_left_to_free_shipping_manual_min_amount_available_types', array( $this, 'get_user_role_available_on_min_amount' ), 9, 2 );
			add_filter( 'alg_wc_left_to_free_shipping_manual_min_amount_available_types', array( $this, 'get_currency_available_on_min_amount' ), 10, 2 );
			add_filter( 'alg_wc_left_to_free_shipping_manual_min_amount_available_types', array( $this, 'get_shipping_zone_available_on_min_amount' ), 11, 2 );
			// Manual amount - Minus 1
			add_filter( 'alg_wc_get_left_to_free_shipping_validation', array( $this, 'handle_manual_min_amount_special_value_minus_one' ), 10, 2 );
			// Hide shipping methods
			add_filter( 'woocommerce_package_rates', array( $this, 'hide_shipping_methods' ), 10, 1 );
			// Free shipping reached: pick it for the shopper.
			if ( 'yes' === get_option( 'alg_wc_left_to_free_shipping_pick_free_shipping', 'yes' ) ) {
				add_filter( 'woocommerce_shipping_chosen_method', array( $this, 'pick_free_shipping' ), 20, 3 );
			}
			// Hide by disabled shipping methods.
			add_filter( 'alg_wc_get_left_to_free_shipping_validation', array( $this, 'hide_notification_by_disabled_shipping_method' ) );

			add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		}
	}

	/**
	 * get_custom_css.
	 *
	 * @version 2.5.6
	 * @since   2.5.6
	 *
	 * @return string
	 */
	function get_custom_css() {
		$css = '';
		if ( 'yes' === get_option( 'alg_wc_left_to_free_shipping_progressbar_enabled', 'no' ) ) {
			$progressbar_background = get_option( 'alg_wc_left_to_free_shipping_progressbar_background_color', '#f0f0f0' );
			$progressbar_foreground = get_option( 'alg_wc_left_to_free_shipping_progressbar_foreground_color', '#007bff' );
			$progressbar_height     = get_option( 'alg_wc_left_to_free_shipping_progressbar_height', '20' );
			$css = '.alg-wc-alfs-progress-bar {
				height: ' . esc_attr( $progressbar_height ) . 'px;
				background-color: ' . esc_attr( $progressbar_foreground ) . ';
			}

			.alg-wc-alfs-progress {
				background-color: ' . esc_attr( $progressbar_background ) . ';
			}';
		}
		return apply_filters( 'alg_wc_left_to_free_shipping_css', $css );
	}

	/**
	 * enqueue_scripts.
	 *
	 * @version 2.5.6
	 * @since   2.3.4
	 */
	function enqueue_scripts() {
		alg_wc_left_to_free_shipping_enqueue_style( 'alg-wc-alfs-progress',
			alg_wc_left_to_free_shipping()->plugin_url() . '/includes/css/alg-wc-alfs-progress.css',
			array(),
			alg_wc_left_to_free_shipping()->version
		);
		if ( ! empty( $css = $this->get_custom_css() ) ) {
			wp_add_inline_style( 'alg-wc-alfs-progress', $css );
		}
	}

	/**
	 * hide_notification_by_disabled_shipping_method.
	 *
	 * @version 3.0.5
	 * @since   2.2.3
	 *
	 * @param $validation
	 *
	 * @return bool
	 */
	function hide_notification_by_disabled_shipping_method( $validation ) {
		if ( ! $validation ) {
			return $validation; // Another rule already hides the bar.
		}
		if (
			! empty( $shipping_methods = get_option( 'alg_wc_left_to_free_shipping_hide_by_disabled_shipping_method', array( 'free_shipping' ) ) ) &&
			! empty( $shipping_packages = WC()->cart->get_shipping_packages() ) &&
			! empty( $shipping_zone = wc_get_shipping_zone( reset( $shipping_packages ) ) ) &&
			! empty( $zone_id = $shipping_zone->get_id() ) &&
			! empty( $delivery_zones = WC_Shipping_Zones::get_zones() ) &&
			isset( $delivery_zones[ $zone_id ] ) &&
			isset( $delivery_zones[ $zone_id ]['shipping_methods'] ) &&
			! empty( $methods_from_zone = $delivery_zones[ $zone_id ]['shipping_methods'] ) &&
			! empty( $disabled_methods_from_zone = wp_list_pluck( wp_list_filter( $methods_from_zone, array( 'enabled' => 'no' ) ), 'id' ) )
		) {
			$operator   = get_option( 'alg_wc_left_to_free_shipping_hide_by_disabled_shipping_method_operator', 'or' );
			$intersect  = array_intersect( $shipping_methods, $disabled_methods_from_zone );
			$validation = ! ( count( $intersect ) > 0 );
			if ( 'and' === $operator ) {
				$validation = ! ( count( $intersect ) === count( $shipping_methods ) );
			}
		}
		return $validation;
	}

	/**
	 * settings_keys.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   array $keys Key (without prefix) => array( type, default, choices ).
	 *
	 * @return  array
	 */
	function settings_keys( $keys ) {
		$keys = ( is_array( $keys ) ? $keys : array() );
		$keys['pick_free_shipping'] = array( 'type' => 'yesno', 'default' => 'yes' );
		return $keys;
	}

	/**
	 * uses_own_amounts.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return bool True when the store set its own free shipping amounts (Amounts page) instead of the zones' ones.
	 */
	protected function uses_own_amounts() {
		if ( 'yes' !== get_option( 'alg_wc_left_to_free_shipping_mma_enabled', 'yes' ) ) {
			return false;
		}
		if ( (float) get_option( 'alg_wc_left_to_free_shipping_manual_min_amount', 0 ) > 0 ) {
			return true;
		}
		foreach ( (array) get_option( 'alg_wc_left_to_free_shipping_mma_roles_val', array() ) as $amount ) {
			if ( is_scalar( $amount ) && '' !== trim( (string) $amount ) && 0 != (float) $amount ) { // phpcs:ignore Universal.Operators.StrictComparisons
				return true;
			}
		}
		return false;
	}

	/**
	 * pick_free_shipping.
	 *
	 * WooCommerce picks the shipping method for the shopper whenever the list of methods changes, and takes the first
	 * method of the zone (free shipping only for a free shipping coupon). So a cart that reaches free shipping kept the
	 * paid method while the bar said "You have free delivery!". This picks free shipping in that moment. A method the
	 * shopper picks afterwards stays, because WooCommerce asks again only when the list changes.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   string $default       Rate id WooCommerce would pick.
	 * @param   array  $rates         Available rates (rate id => WC_Shipping_Rate).
	 * @param   string $chosen_method Rate id picked before (may be gone).
	 *
	 * @return  string
	 */
	function pick_free_shipping( $default, $rates, $chosen_method = '' ) {
		if ( ! is_array( $rates ) || empty( $rates ) || $this->uses_own_amounts() ) {
			return $default; // With your own amounts the bar does not follow the zone's Free shipping: nothing changes.
		}
		if ( isset( $rates[ $default ] ) && is_a( $rates[ $default ], 'WC_Shipping_Rate' ) && 'free_shipping' === $rates[ $default ]->get_method_id() ) {
			return $default;
		}
		foreach ( $rates as $rate_id => $rate ) {
			if ( is_a( $rate, 'WC_Shipping_Rate' ) && 'free_shipping' === $rate->get_method_id() ) {
				return (string) $rate_id;
			}
		}
		return $default;
	}

	/**
	 * Hide shipping methods when free shipping is available.
	 *
	 * @version 3.0.5
	 * @since   2.1.7
	 *
	 * @param $packages
	 *
	 * @return mixed
	 */
	function hide_shipping_methods( $packages ) {
		if ( 'yes' !== get_option( 'alg_wc_left_to_free_shipping_hide_shipping_methods', 'no' ) ) {
			return $packages;
		}
		$this->rates_in_progress = ( is_array( $packages ) ? $packages : null );
		$text                    = $this->get_left_to_free_shipping( array(
			'min_cart_amount'    => 0,
			'is_ajax_response'   => false,
			'free_delivery_text' => 'free-shipping-reached',
		) );
		$this->rates_in_progress = null;
		if (
			'free-shipping-reached' === $text &&
			! empty( $free_shipping_package = array_filter( $packages, function ( WC_Shipping_Rate $shipping_rate ) {
				$visible_shipping_methods_ids = get_option( 'alg_wc_left_to_free_shipping_visible_shipping_methods_on_hide', alg_wc_left_to_free_shipping_get_visible_shipping_methods_on_hide_default() );
				if ( ! empty( $visible_shipping_methods_ids ) ) {
					if ( is_array( $visible_shipping_methods_ids ) ) {
						return in_array( $shipping_rate->get_method_id(), $visible_shipping_methods_ids );
					} elseif ( is_string( $visible_shipping_methods_ids ) ) {
						return $shipping_rate->get_method_id() === $visible_shipping_methods_ids;
					}
				}
			} ) )
		) {
			$packages = $free_shipping_package;
		}
		return $packages;
	}

	/**
	 * handle_manual_min_amount_special_value_minus_one.
	 *
	 * @version 3.0.5
	 * @since   2.1.1
	 *
	 * @param $validation
	 * @param $args
	 *
	 * @return bool
	 */
	function handle_manual_min_amount_special_value_minus_one( $validation, $args ) {
		if ( 'hide_amount_left' === get_option( 'alg_wc_left_to_free_shipping_sv_minusone', 'hide_amount_left' ) ) {
			$min_free_shipping_amount = (float) $args['min_free_shipping_amount'];
			if ( - 1 == $min_free_shipping_amount ) {
				$validation = false;
			}
		}
		return $validation;
	}

	/**
	 * clear_notices.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 *
	 * @param $passed
	 *
	 * @return boolean
	 */
	function clear_notices( $passed ) {
		if ( $passed && 'yes' === get_option( 'alg_wc_left_to_free_shipping_clear_notices', 'no' ) ) {
			wc_clear_notices();
		}
		return $passed;
	}

	/**
	 * add_to_log.
	 *
	 * @version 1.7.0
	 * @since   1.7.0
	 */
	function add_to_log( $message ) {
		if ( function_exists( 'wc_get_logger' ) && ( $log = wc_get_logger() ) ) {
			$log->log( 'info', $message, array( 'source' => 'alg-wc-alfs' ) );
		}
	}

	/*
	 * get_left_to_free_shipping_shortcode.
	 *
	 * @version 2.2.1
	 * @since   1.0.0
	 */
	function get_left_to_free_shipping_shortcode( $atts, $content ) {
		if ( ! alg_wc_left_to_free_shipping_is_admin() ) {
			$atts = shortcode_atts( array(
				'content'                  => '',
				'template'                 => '{content}',
				'multiply_by'              => 1,
				'min_free_shipping_amount' => 0,
				'free_delivery_text'       => false,
				'min_cart_amount'          => get_option( 'alg_wc_left_to_free_shipping_min_cart_amount', 0 )
			), $atts, 'alg_wc_left_to_free_shipping' );
			return $this->get_left_to_free_shipping( $atts );
		} else {
			return '';
		}
	}

	/**
	 * translate_shortcode.
	 *
	 * @version 2.4.7
	 * @since   1.3.0
	 */
	function translate_shortcode( $atts, $content = '' ) {
		// E.g.: `[alg_wc_left_to_free_shipping_translate lang="DE" lang_text="%amount_left_for_free_shipping% für kostenlosen Versand" not_lang_text="%amount_left_for_free_shipping% left for free shipping"]`
		if (
			isset( $atts['lang_text'] ) &&
			isset( $atts['not_lang_text'] ) &&
			! empty( $atts['lang'] ) ) {

			return (
				! defined( 'ICL_LANGUAGE_CODE' ) ||
				! in_array(
					strtolower( ICL_LANGUAGE_CODE ),
					array_map( 'trim', explode( ',', strtolower( $atts['lang'] ) ) )
				)
			) ? wp_kses_post( $atts['not_lang_text'] ) : wp_kses_post( $atts['lang_text'] );
		}

		// E.g.: `[alg_wc_left_to_free_shipping_translate lang="DE"]%amount_left_for_free_shipping% für kostenlosen Versand[/alg_wc_left_to_free_shipping_translate][alg_wc_left_to_free_shipping_translate not_lang="DE"]%amount_left_for_free_shipping% left for free shipping[/alg_wc_left_to_free_shipping_translate]`
		return (
			(
				! empty( $atts['lang'] ) &&
				(
					! defined( 'ICL_LANGUAGE_CODE' ) ||
					! in_array(
						strtolower( ICL_LANGUAGE_CODE ),
						array_map( 'trim', explode( ',', strtolower( $atts['lang'] ) ) )
					)
				)
			) ||
			(
				! empty( $atts['not_lang'] ) &&
				defined( 'ICL_LANGUAGE_CODE' ) &&
				in_array(
					strtolower( ICL_LANGUAGE_CODE ),
					array_map( 'trim', explode( ',', strtolower( $atts['not_lang'] ) ) )
				)
			)
		) ? '' : wp_kses_post( $content );
	}

	/**
	 * show_left_to_free_shipping_info_cart.
	 *
	 * @version 2.5.5
	 * @since   1.0.0
	 */
	function show_left_to_free_shipping_info_cart() {
		$args             = array( 'content' => get_option( 'alg_wc_left_to_free_shipping_info_content_cart', $this->get_default_content() ) );
		$args['location'] = 'cart';
		$wrap_template    = get_option( 'alg_wc_left_to_free_shipping_cart_wrap_template', '<tr><th></th><td>{content}</td></tr>' );
		if (
			'smart' === ( $wrap_method = get_option( 'alg_wc_left_to_free_shipping_cart_wrap_method', 'ignore' ) )
			&& in_array( current_filter(), array(
				'woocommerce_cart_totals_before_shipping',
				'woocommerce_cart_totals_after_shipping',
				'woocommerce_cart_totals_before_order_total',
				'woocommerce_cart_totals_after_order_total'
			) ) ) {
			$args['template'] = $wrap_template;
		} elseif ( 'force' === $wrap_method ) {
			$args['template'] = $wrap_template;
		}
		$result = $this->get_left_to_free_shipping( $args );
		if ( $result ) {
			echo wp_kses_post( $result );
		}
	}

	/*
	 * get_cart_total.
	 *
	 * @version 3.0.5
	 * @since   1.4.0
	 * @see     `WC_Shipping_Free_Shipping::is_available()` (/woocommerce/includes/shipping/free-shipping/class-wc-shipping-free-shipping.php)
	 */
	function get_cart_total() {
		if ( ! function_exists( 'WC' ) || ! isset( WC()->cart ) ) {
			return 0;
		}
		$cart_total_params   = array(
			'get_displayed_subtotal'  => array(),
			'get_cart_contents_total' => array(),
			'get_total'               => array( 'raw' ),
		);
		$cart_total_function = get_option( 'alg_wc_left_to_free_shipping_cart_total_method', 'get_displayed_subtotal' );
		if ( ! isset( $cart_total_params[ $cart_total_function ] ) ) {
			$cart_total_function = 'get_displayed_subtotal';
		}
		$total = (float) call_user_func_array( array( WC()->cart, $cart_total_function ), $cart_total_params[ $cart_total_function ] );
		// Only the displayed subtotal still has the coupon discounts in it; the other two totals are already without them.
		if ( 'get_displayed_subtotal' === $cart_total_function && 'yes' === get_option( 'alg_wc_left_to_free_shipping_include_discounts', 'yes' ) ) {
			if ( WC()->cart->display_prices_including_tax() ) {
				$total = round( $total - (float)( WC()->cart->get_discount_total() + WC()->cart->get_discount_tax() ), wc_get_price_decimals() );
			} else {
				$total = round( $total - (float)WC()->cart->get_discount_total(), wc_get_price_decimals() );
			}
		}
		if ( 'yes' === get_option( 'alg_wc_left_to_free_shipping_exclude_shipping', 'no' ) ) {
			$shipping_taxes = 'yes' === get_option( 'alg_wc_left_to_free_shipping_exclude_shipping_taxes', 'yes' ) ? WC()->cart->get_shipping_tax() : 0;
			$total = round( $total - (float)( WC()->cart->get_shipping_total() + $shipping_taxes ), wc_get_price_decimals() );
		}
		return apply_filters( 'alg_wc_left_to_free_shipping_cart_total', $total );
	}

	/**
	 * is_cart_virtual.
	 *
	 * @version 1.8.0
	 * @since   1.6.0
	 */
	function is_cart_virtual() {
		if ( 'yes' === get_option( 'alg_wc_left_to_free_shipping_check_virtual', 'no' ) ) {
			if ( function_exists( 'WC' ) && isset( WC()->cart ) && ! WC()->cart->is_empty() ) {
				foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
					if ( $cart_item['data'] instanceof WC_Product ) {
						if ( ! $cart_item['data']->is_virtual() ) {
							return false;
						}
					}
				}
				return true;
			}
		}
		return false;
	}

	/**
	 * is_equal.
	 *
	 * @version 1.8.0
	 * @since   1.4.2
	 * @todo    [maybe] better epsilon value
	 */
	function is_equal( $float1, $float2 ) {
		$epsilon = ( defined( 'PHP_FLOAT_EPSILON' ) ? PHP_FLOAT_EPSILON : 0.000000001 );
		return ( abs( $float1 - $float2 ) < $epsilon );
	}

	/**
	 * get_default_content.
	 *
	 * @version 2.5.5
	 * @since   1.6.0
	 */
	function get_default_content() {
		/* translators: %s: Placeholder for the amount left for free shipping. */
		return sprintf( __( '%s left for free shipping', 'amount-left-free-shipping-woocommerce' ), '%amount_left_for_free_shipping%' );
	}

	/**
	 * get_default_coupon_needed_content.
	 *
	 * Shown when the cart reaches the amount of a Free shipping method that needs "a coupon and a minimum amount" and no
	 * free shipping coupon is applied yet.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return string
	 */
	function get_default_coupon_needed_content() {
		return __( 'Add your free shipping coupon to get free delivery.', 'amount-left-free-shipping-woocommerce' );
	}

	/*
	 * get_manual_min_amount_types.
	 *
	 * @version 2.2.7
	 * @since   1.9.0
	 */
	function get_manual_min_amount_types() {
		$types = array(
			'roles'            => __( 'User roles', 'amount-left-free-shipping-woocommerce' ),
			'currencies'       => __( 'Currencies', 'amount-left-free-shipping-woocommerce' ),
			'zones'            => __( 'Shipping zones', 'amount-left-free-shipping-woocommerce' ),
			'shipping_methods' => __( 'Shipping methods', 'amount-left-free-shipping-woocommerce' ),
			'shipping_classes' => __( 'Shipping classes', 'amount-left-free-shipping-woocommerce' ),
		);

		return apply_filters( 'alg_wc_left_to_free_shipping_amount_types', $types );
	}

	/**
	 * get_user_role_available_on_min_amount.
	 *
	 * @version 2.0.7
	 * @since   2.0.7
	 *
	 * @param $id_array
	 * @param $args
	 *
	 * @return array
	 */
	function get_user_role_available_on_min_amount( $id_array, $args ) {
		$types = $args['types'];
		if ( isset( $types['roles'] ) ) {
			$user          = ( function_exists( 'wp_get_current_user' ) ? wp_get_current_user() : false );
			$current_roles = ( ! empty( $user->roles ) ? $user->roles : array( 'guest' ) );
			foreach ( $current_roles as $current_role ) {
				if ( '' == $current_role ) {
					$current_role = 'guest';
				}
				if ( in_array( $current_role, $types['roles'] ) ) {
					$id_array[] = $current_role;
				}
			}
		}
		return $id_array;
	}

	/**
	 * get_currency_available_on_min_amount.
	 *
	 * @version 2.0.7
	 * @since   2.0.7
	 *
	 * @param $id_array
	 * @param $args
	 *
	 * @return array
	 */
	function get_currency_available_on_min_amount( $id_array, $args ) {
		$types = $args['types'];
		if ( isset( $types['currencies'] ) ) {
			$current_currency = get_woocommerce_currency();
			if ( in_array( $current_currency, $types['currencies'] ) ) {
				$id_array[] = 'currencies:' . $current_currency;
			}
		}
		return $id_array;
	}

	/**
	 * get_shipping_zone_available_on_min_amount.
	 *
	 * @version 2.0.7
	 * @since   2.0.7
	 *
	 * @param $id_array
	 * @param $args
	 *
	 * @return array
	 */
	function get_shipping_zone_available_on_min_amount( $id_array, $args ) {
		$types = $args['types'];
		if ( isset( $types['zones'] ) ) {
			if ( function_exists( 'WC' ) && ( $wc_cart = WC()->cart ) ) {
				$packages = $wc_cart->get_shipping_packages();
				foreach ( $packages as $package ) {
					$shipping_zone = WC_Shipping_Zones::get_zone_matching_package( $package );
					$current_zone  = 'z' . $shipping_zone->get_id();
					if ( in_array( $current_zone, $types['zones'] ) ) {
						$id_array[] = 'zones:' . $current_zone;
					}
				}
			}
		}
		return $id_array;
	}

	/*
	 * get_manual_min_amount.
	 *
	 * @version 2.5.6
	 * @since   1.9.0
	 * @todo    [maybe] pre-check `function_exists( 'WC' ) && ( $wc_cart = WC()->cart )`
	 */
	function get_manual_min_amount() {
		if ( 'yes' !== get_option( 'alg_wc_left_to_free_shipping_mma_enabled', 'yes' ) ) {
			return false;
		}
		$general_manual_min_amount = get_option( 'alg_wc_left_to_free_shipping_manual_min_amount', 0 );
		// Extra options
		$amounts = get_option( 'alg_wc_left_to_free_shipping_mma_roles_val', array() );
		if ( ! empty( $amounts ) ) {
			$types = array();
			foreach ( $this->get_manual_min_amount_types() as $type => $title ) {
				$values = get_option( "alg_wc_left_to_free_shipping_mma_{$type}", array() );
				if ( ! empty( $values ) ) {
					$types[ $type ] = $values;
				}
			}
			if ( ! empty( $types ) ) {
				$id = apply_filters( 'alg_wc_left_to_free_shipping_manual_min_amount_available_types', array(), array( 'types' => $types ) );

				// Pro: resolves the min amount for extra types (e.g. cart shipping classes).
				$manual_min_amount_data = apply_filters( 'alg_wc_left_to_free_shipping_manual_min_amount_resolve', false, array(
					'id'             => $id,
					'amounts'        => $amounts,
					'general_amount' => $general_manual_min_amount,
				) );
				if ( false !== $manual_min_amount_data ) {
					return $manual_min_amount_data;
				}

				$id     = array_filter( $id, 'is_string' );
				$_id    = implode( '|', $id );
				$amount = isset( $amounts[ $_id ] ) ? $amounts[ $_id ] : $general_manual_min_amount;
				if ( ! empty( $_id ) && isset( $amounts[ $_id ] ) ) {
					return apply_filters( 'alg_wc_left_to_free_shipping_manual_min_amount', array( 'amount' => $amount, 'is_available' => false ), array(
						'id'      => $_id,
						'amounts' => $amounts,
					) );
				}
			}
		}

		// General manual min amount
		return apply_filters( 'alg_wc_left_to_free_shipping_manual_min_amount', array( 'amount' => $general_manual_min_amount, 'is_available' => false ), array( 'amounts' => $amounts ) );
	}

	/*
	 * get_min_free_shipping_amount.
	 *
	 * @version 3.0.5
	 * @since   1.4.0
	 * @todo    [next] `either`: should check for coupon (e.g. coupon not applied: "Or a coupon";            coupon applied: "You have free delivery!")
	 * @todo    [next] `both`:   should check for coupon (e.g. coupon not applied: "You also need a coupon"; coupon applied: "You have free delivery!")
	 * @todo    [maybe] split into smaller functions
	 * @todo    [maybe] Flat rate + zero rate (both by shipping class or no class)
	 */
	function get_min_free_shipping_amount() {
		$is_available           = false;
		$get_amount_manually    = true;
		$manual_min_amount_data = $this->get_manual_min_amount();
		if (
			false === $manual_min_amount_data ||
			(
				empty( $manual_min_amount_data['amount'] ) &&
				'ignore' === get_option( 'alg_wc_left_to_free_shipping_sv_zero', 'ignore' )
			)
		) {
			$get_amount_manually = false;
		}
		if ( $get_amount_manually ) {
			return $manual_min_amount_data;
		}
		// Sets shipping country automatically, if empty.
		if (
			( empty( $shipping_country = WC()->customer->get_shipping_country() ) || 'default' === $shipping_country ) &&
			'yes' === get_option( 'alg_wc_left_to_free_shipping_set_shipping_country_automatically', 'no' ) &&
			! empty( $delivery_zones = WC_Shipping_Zones::get_zones() )
		) {
			$first_zone      = reset( $delivery_zones );
			$first_zone_code = $first_zone['zone_locations'][0]->code;
			WC()->customer->set_shipping_country( $first_zone_code );
		}
		// Automatic min amount
		$min_free_shipping_amount = 0;
		$current_wc_version       = get_option( 'woocommerce_version', null );
		$free_shipping            = version_compare( $current_wc_version, '2.6.0', '<' ) ? new WC_Shipping_Legacy_Free_Shipping() : new WC_Shipping_Free_Shipping();
		if ( $free_shipping->is_enabled() && in_array( $free_shipping->requires, array( 'min_amount', 'either', 'both' ) ) ) {
			$min_free_shipping_amount = $free_shipping->min_amount;
		}
		$do_check_for_available_free_shipping = ( 'yes' === get_option( 'alg_wc_left_to_free_shipping_check_free_shipping', 'no' ) );
		$found_free_shipping_method           = ( 0 != $min_free_shipping_amount );
		$checked_zone_methods                 = false;
		$free_shipping_requires               = '';
		$found_coupon_only                    = false;
		$found_free_for_all                   = false;
		if (
			0 == $min_free_shipping_amount &&
			function_exists( 'WC' ) && ( $wc_shipping = WC()->shipping ) && ( $wc_cart = WC()->cart ) &&
			$wc_shipping->enabled &&
			( $packages = $wc_cart->get_shipping_packages() )
		) {
			$shipping_methods     = $wc_shipping->load_shipping_methods( $packages[0] );
			$checked_zone_methods = true;
			foreach ( $shipping_methods as $shipping_method ) {
				if (
					'yes' === $shipping_method->enabled && 0 != $shipping_method->instance_id &&
					$shipping_method instanceof WC_Shipping_Free_Shipping
				) {
					$found_free_shipping_method = true;
					if ( in_array( $shipping_method->requires, array( 'min_amount', 'either', 'both' ) ) ) {
						if ( $shipping_method->is_available( $packages[0] ) ) {
							$is_available = true;
						}
						$min_free_shipping_amount = $shipping_method->min_amount;
						$free_shipping_requires   = $shipping_method->requires;
						if ( ! $do_check_for_available_free_shipping ) {
							break;
						}
					} elseif ( 'coupon' === $shipping_method->requires && ! $this->has_free_shipping_coupon() ) {
						$found_coupon_only = true; // Not free until the shopper applies the coupon.
					} else {
						$found_free_for_all = true;
						if ( $do_check_for_available_free_shipping ) {
							$is_available             = true;
							$min_free_shipping_amount = 0;
							break;
						}
					}
				}
			}
		}
		$result = array( 'amount' => $min_free_shipping_amount, 'is_available' => $is_available );
		if ( $checked_zone_methods && ! $found_free_shipping_method && ! $this->has_other_free_shipping() ) {
			$result['no_free_shipping'] = true; // COMPAT IC2: nothing free for this shopper, so never say "free delivery".
		}
		if ( 'both' === $free_shipping_requires && ! $is_available && ! $this->has_other_free_shipping() ) {
			$result['needs_coupon'] = true; // COMPAT IC6: free shipping needs a coupon and the amount; the amount alone is not "free delivery".
		}
		if ( $found_coupon_only && ! $found_free_for_all && ! $is_available && 0 == $min_free_shipping_amount && ! $this->has_other_free_shipping() ) {
			$result['coupon_only'] = true; // COMPAT IC8: free shipping only with a coupon, and none is applied: no amount to count to and nothing free yet.
		}
		return $result;
	}

	/**
	 * has_free_shipping_coupon.
	 *
	 * @version 3.0.5
	 * @since   3.0.5
	 *
	 * @return bool True when a coupon that grants free shipping is applied.
	 */
	function has_free_shipping_coupon() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return false;
		}
		foreach ( WC()->cart->get_coupons() as $coupon ) {
			if ( $coupon->get_free_shipping() ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * has_other_free_shipping.
	 *
	 * Free shipping that does not come from a Free shipping method: a 0-cost rate of another method (table rate,
	 * Flexible Shipping and similar, but never local pickup) or an applied coupon that grants free shipping.
	 *
	 * @version 3.0.5
	 * @since   3.0.0
	 *
	 * @return bool
	 */
	function has_other_free_shipping() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return true; // Unknown: keep the 2.5.7 behaviour.
		}
		if ( $this->has_free_shipping_coupon() ) {
			return true;
		}
		$packages = ( null !== $this->rates_in_progress ? array( array( 'rates' => $this->rates_in_progress ) ) : WC()->shipping()->get_packages() );
		if ( empty( $packages ) ) {
			$packages = $this->get_last_packages();
		}
		if ( empty( $packages ) ) {
			return $this->may_zone_have_other_free_shipping(); // Nothing calculated for this cart yet.
		}
		foreach ( $packages as $package ) {
			foreach ( ( isset( $package['rates'] ) && is_array( $package['rates'] ) ? $package['rates'] : array() ) as $rate ) {
				if (
					$rate instanceof WC_Shipping_Rate &&
					! in_array( $rate->get_method_id(), array( 'local_pickup', 'pickup_location', 'legacy_local_pickup' ), true ) &&
					0 == (float) $rate->get_cost()
				) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * get_last_packages.
	 *
	 * Outside the cart and the checkout WooCommerce does not load the shipping rates. It keeps the ones of this cart in the
	 * session, from the last time the cart changed.
	 *
	 * @version 3.0.5
	 * @since   3.0.5
	 *
	 * @return array Packages with their rates, empty when there are none.
	 */
	protected function get_last_packages() {
		$packages = array();
		if ( ! WC()->session || WC()->cart->is_empty() ) {
			return $packages;
		}
		foreach ( array_keys( WC()->cart->get_shipping_packages() ) as $key ) {
			$stored = WC()->session->get( 'shipping_for_package_' . $key );
			if ( is_array( $stored ) && isset( $stored['rates'] ) && is_array( $stored['rates'] ) ) {
				$packages[ $key ] = array( 'rates' => $stored['rates'] );
			}
		}
		return $packages;
	}

	/**
	 * may_zone_have_other_free_shipping.
	 *
	 * Used before any rate is calculated (for example an empty cart). Free shipping methods, local pickup and a Flat rate with
	 * a cost give nothing free; a Flat rate of 0 does, and methods of other plugins might.
	 *
	 * @version 3.0.5
	 * @since   3.0.5
	 *
	 * @return bool
	 */
	protected function may_zone_have_other_free_shipping() {
		$packages = WC()->cart->get_shipping_packages();
		if ( empty( $packages ) ) {
			return true;
		}
		foreach ( WC()->shipping()->load_shipping_methods( reset( $packages ) ) as $method ) {
			if (
				'yes' !== $method->enabled ||
				( $method->supports( 'shipping-zones' ) && ! $method->instance_id ) ||
				$method instanceof WC_Shipping_Free_Shipping ||
				in_array( $method->id, array( 'local_pickup', 'pickup_location', 'legacy_local_pickup' ), true )
			) {
				continue;
			}
			if ( 'flat_rate' === $method->id ) {
				$cost = str_replace( ',', '.', trim( (string) $method->get_option( 'cost' ) ) );
				if ( '' !== $cost && ( ! is_numeric( $cost ) || 0 != (float) $cost ) ) {
					continue;
				}
			}
			return true;
		}
		return false;
	}

	/**
	 * are_there_available_shipping_methods.
	 *
	 * @version 1.9.6
	 * @since   1.9.6
	 *
	 * @return bool
	 */
	function are_there_available_shipping_methods() {
		$rates    = array();
		$packages = WC()->shipping()->get_packages();
		foreach ( $packages as $i => $package ) {
			if ( ! empty( $package['rates'] ) ) {
				$rates[] = $package['rates'];
			}
		}
		return count( $rates ) > 0 ? true : false;
	}

	/**
	 * check_cart_free_shipping.
	 *
	 * @version 1.9.6
	 * @since   1.9.6
	 *
	 * @return bool
	 */
	function check_cart_free_shipping() {
		if (
			'yes' == get_option( 'alg_wc_left_to_free_check_cart_free_shipping', 'no' )
			&& WC()->cart
			&& WC()->cart->get_shipping_total() == 0
			&& $this->are_there_available_shipping_methods()
		) {
			return true;
		}
		return false;
	}

	/*
	 * get_left_to_free_shipping.
	 *
	 * @version 3.0.5
	 * @since   1.0.0
	 * @return  string
	 * @todo    [next] `$empty_cart_text` as function optional param (similar as `$free_delivery_text`)
	 * @todo    [maybe] add `notice_type` param (i.e. `cart`, `mini-cart`, `checkout`, `store-notice` etc.)
	 */
	function get_left_to_free_shipping( $args = null ) {
		$args = wp_parse_args( $args, array(
			'content'                       => '',
			'content_wrapper'               => '', // Example: <span class="alg_wc_left_to_free_shipping">{content}</span>
			'multiply_by'                   => 1,
			'location'                      => '',
			'min_free_shipping_amount'      => 0,
			'free_delivery_text'            => false,
			'template'                      => '{content}',
			'is_ajax_response'              => false,
			'min_cart_amount'               => get_option( 'alg_wc_left_to_free_shipping_min_cart_amount', 0 )
		) );
		$own_min_amount = $args['min_free_shipping_amount'];
		$args = apply_filters( 'alg_wc_get_left_to_free_shipping_args', $args );
		$args['own_min_free_shipping_amount'] = $own_min_amount; // As asked for (shortcode or function), so the live refresh keeps it.
		$min_free_shipping_amount_data = array( 'amount' => $args['min_free_shipping_amount'], 'is_available' => false ); // AUDIT M2: set when a minimum is passed in.
		if ( 0 == $args['min_free_shipping_amount'] ) {
			$min_free_shipping_amount_data = $this->get_min_free_shipping_amount();
			$args['min_free_shipping_amount']      = (float) $min_free_shipping_amount_data['amount'];
		}
		$min_free_shipping_amount = (float) $args['min_free_shipping_amount'];
		if (
			apply_filters( 'alg_wc_get_left_to_free_shipping_validation', true, $args )
			&& ! $this->is_cart_virtual()
			&& (
				empty( $min_cart_amount = $args['min_cart_amount'] )
				|| ( (float) $min_cart_amount > 0 && (float) $this->get_cart_total() > (float) $min_cart_amount )
			)
		) {
			$total = (float) $this->get_cart_total();
			// Placeholders
			$amount_left_for_free_shipping = ( $min_free_shipping_amount - $total ) * $args['multiply_by'];
			$free_shipping_min_amount      = ( $min_free_shipping_amount )          * $args['multiply_by'];
			$current_cart_total            = ( $total )                             * $args['multiply_by'];

			// put $amount_left_for_free_shipping to $args
			$args['amount_left_for_free_shipping'] = $amount_left_for_free_shipping;
			$args['current_cart_total'] = $current_cart_total;

			// Progress bar.
			$progress_bar_html = '';
			$part = $args['current_cart_total'];
			$whole = $args['min_free_shipping_amount'];

			$progressbar_enabled = get_option( 'alg_wc_left_to_free_shipping_progressbar_enabled', 'no' );

			if ( $progressbar_enabled == 'yes' && $args['min_free_shipping_amount'] > 0 && $args['amount_left_for_free_shipping'] > 0) {
				$percentage = ( $part / $whole ) * 100;
				$percentage = (int) $percentage;
				$progress_bar_html = '<div class="alg-wc-alfs-progress">
										<div class="alg-wc-alfs-progress-bar alg-wc-alfs-progress-bar-striped" style="width: ' . $percentage . '%;"></div>
									  </div>';
			}

			$placeholders = array(
				'%amount_left_for_free_shipping%'     => wc_price( $amount_left_for_free_shipping ),
				'%free_shipping_min_amount%'          => wc_price( $free_shipping_min_amount ),
				'%current_cart_total%'                => wc_price( $current_cart_total ),
				'%amount_left_for_free_shipping_raw%' => $amount_left_for_free_shipping,
				'%free_shipping_min_amount_raw%'      => $free_shipping_min_amount,
				'%current_cart_total_raw%'            => $current_cart_total,
				'%progress_bar%'            		  => $progress_bar_html,
			);

			// Content
			if ( ! empty( $min_free_shipping_amount_data['coupon_only'] ) && ! $this->check_cart_free_shipping() ) {
				return null; // COMPAT IC8: free shipping needs a coupon that is not applied yet.
			} elseif ( ! empty( $min_free_shipping_amount_data['no_free_shipping'] ) ) {
				// COMPAT IC2: the shopper's zone has nothing free. Show the merchant's text for this case, or nothing.
				$result = wp_kses_post( (string) get_option( 'alg_wc_left_to_free_shipping_info_content_no_free_shipping', '' ) );
				if ( '' === $result ) {
					return null;
				}
			} elseif (
				! empty( $min_free_shipping_amount_data['needs_coupon'] ) &&
				( $total > $min_free_shipping_amount || $this->is_equal( $total, $min_free_shipping_amount ) ) &&
				! $this->check_cart_free_shipping()
			) {
				// COMPAT IC6: the amount is reached but free shipping also needs a coupon. Ask for it, never say "free delivery".
				$result = wp_kses_post( (string) get_option( 'alg_wc_left_to_free_shipping_info_content_coupon_needed', $this->get_default_coupon_needed_content() ) );
				if ( '' === $result ) {
					return null;
				}
				$args['state'] = 'none';
			} elseif (
				$min_free_shipping_amount_data['is_available']
				|| $total > $min_free_shipping_amount
				|| $this->is_equal( $total, $min_free_shipping_amount )
				|| $this->check_cart_free_shipping()
			) {
				if ( false === $args['free_delivery_text'] ) {
					$args['free_delivery_text'] = get_option( 'alg_wc_left_to_free_shipping_info_content_reached',
						__( 'You have free delivery!', 'amount-left-free-shipping-woocommerce' ) );
				}
				$result = wp_kses_post( $args['free_delivery_text'] );
			} else {
				if (
					'yes' === get_option( 'alg_wc_left_to_free_shipping_custom_empty_cart', 'no' ) &&
					function_exists( 'WC' ) && isset( WC()->cart ) && WC()->cart->is_empty()
				) {
					$result = get_option( 'alg_wc_left_to_free_shipping_info_content_empty_cart', '' );
				} else {
					if ( '' == $args['content'] ) {
						$args['content'] = $this->get_default_content();
					}
					// "Almost there" text (new in 3.0.0, empty by default: no change for existing stores).
					$almost_content = (string) get_option( 'alg_wc_left_to_free_shipping_info_content_almost', '' );
					$almost_percent = (float) get_option( 'alg_wc_left_to_free_shipping_almost_percent', 20 );
					if (
						'' !== $almost_content && $min_free_shipping_amount > 0 && $almost_percent > 0 &&
						( $min_free_shipping_amount - $total ) <= $min_free_shipping_amount * $almost_percent / 100
					) {
						$args['content'] = $almost_content;
					}
					$result = wp_kses_post( $args['content'] );
				}
			}
			if ( '' === $result ) {
				return null;
			}
			// Add content wrapper.
			if (
				! empty( $args['content_wrapper'] ) &&
				'{content}' !== $args['content_wrapper'] &&
				false !== strpos( $args['content_wrapper'], '{content}' )
			) {
				$result = str_replace( '{content}', $result, $args['content_wrapper'] );
			}
			// Result.
			$result = str_replace( array_keys( $placeholders ), $placeholders, $result );
			$result = do_shortcode( $result );
			$args['original_result'] = $result;
			$result =  str_replace( '{content}', $result, $args['template'] );

			// Result
			return apply_filters( 'alg_wc_get_left_to_free_shipping', wp_kses_post( $result ), $args );
		}
	}

	/*
	 * get_default_ajax_events.
	 *
	 * @version 2.2.4
	 * @since   1.9.1
	 * @todo    [next] [maybe] add `wc_fragments_loaded updated_shipping_method applied_coupon removed_coupon wc_fragments_refreshed`
	 */
	function get_default_ajax_events() {
		return array(
			'updated_cart_totals',
			'added_to_cart',
			'removed_from_cart',
			'wc_fragment_refresh',
			'updated_checkout',
			'wc_cart_emptied',
			'updated_shipping_method',
			'alg_wc_alfs_wc_cart_checkout_updated_totals'
		);
	}

}

endif;

return new Alg_WC_Left_To_Free_Shipping_Core();
