<?php
/**
 * Amount Left for Free Shipping for WooCommerce - Functions.
 *
 * @version 2.5.5
 * @since   1.0.0
 * @author  WPFactory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
} // Exit if accessed directly

if ( ! function_exists( 'alg_wc_get_left_to_free_shipping' ) ) {
	/*
	 * alg_wc_get_left_to_free_shipping.
	 *
	 * @version 2.5.5
	 * @since   1.3.0
	 */
	function alg_wc_get_left_to_free_shipping( $args = null ) {
		// Handle deprecated function params
		if ( ! is_array( $args ) ) {
			$new_params        = array();
			$deprecated_params = array(
				'content',
				'multiply_by',
				'min_free_shipping_amount',
				'free_delivery_text',
				'is_ajax_response',
			);
			for ( $i = 0; $i < func_num_args(); $i ++ ) {
				if ( ! empty( $param = func_get_arg( $i ) ) && ! is_array( $param ) ) {
					/* translators: %s: Example of how to pass the parameter to the function. */
					wc_deprecated_argument( '"' . $deprecated_params[ $i ] . '"', '1.9.4', sprintf( __( 'Please pass it as a key of the first parameter like %s', 'amount-left-free-shipping-woocommerce' ), "<code>alg_wc_get_left_to_free_shipping( array('{$deprecated_params[$i]}' => '') )</code>" ) );
					$new_params[ $deprecated_params[ $i ] ] = $param;
				}
			}
			$args = $new_params;
		}
		// Call real function
		if ( function_exists( 'alg_wc_left_to_free_shipping' ) ) {
			return alg_wc_left_to_free_shipping()->core->get_left_to_free_shipping( $args );
		}
	}
}

if ( ! function_exists( 'alg_wc_left_to_free_shipping_is_admin' ) ) {
	/*
	 * alg_wc_left_to_free_shipping_is_admin.
	 *
	 * @version 2.2.1
	 * @since   2.2.1
	 */
	function alg_wc_left_to_free_shipping_is_admin( $args = null ) {
		return ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) );
	}
}

if ( ! function_exists( 'alg_wc_alfs_is_pro' ) ) {
	/**
	 * alg_wc_alfs_is_pro.
	 *
	 * True when the Pro plugin runs. Free code uses it to show the real Pro screens and fields only in Pro (free shows disabled previews).
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return bool
	 */
	function alg_wc_alfs_is_pro() {
		return ( function_exists( 'alg_wc_left_to_free_shipping' ) &&
			'left-to-free-shipping-for-woocommerce-pro.php' === basename( (string) alg_wc_left_to_free_shipping()->get_filesystem_path() ) );
	}
}

if ( ! function_exists( 'alg_wc_alfs_option' ) ) {
	/**
	 * alg_wc_alfs_option.
	 *
	 * Reads `alg_wc_left_to_free_shipping_{key}`.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   string $key     Option key without the prefix.
	 * @param   mixed  $default Default value.
	 *
	 * @return  mixed
	 */
	function alg_wc_alfs_option( $key, $default = false ) {
		return get_option( 'alg_wc_left_to_free_shipping_' . $key, $default );
	}
}

if ( ! function_exists( 'alg_wc_left_to_free_shipping_get_visible_shipping_methods_on_hide_default' ) ) {
	/**
	 * Default value from the option id "alg_wc_left_to_free_shipping_visible_shipping_methods_on_hide".
	 *
	 * @version 2.4.2
	 * @since   2.4.2
	 *
	 * @return array
	 */
	function alg_wc_left_to_free_shipping_get_visible_shipping_methods_on_hide_default() {
		$option        = get_option( 'alg_wc_left_to_free_shipping_hide_shipping_methods_free_shipping_method', array( 'free_shipping' ) );
		$default_value = array( 'free_shipping' );
		if ( ! empty( $option ) ) {
			$default_value = is_string( $option ) ? array( $option ) : $option;
		}

		return $default_value;
	}
}

if ( ! function_exists( 'alg_wc_left_to_free_shipping_enqueue_script' ) ) {
	/**
	 * alg_wc_left_to_free_shipping_enqueue_script.
	 *
	 * @version 2.4.8
	 * @since   2.4.8
	 */
	function alg_wc_left_to_free_shipping_enqueue_script( $handle, $src = '', $deps = array(), $ver = false, $args = array() ) {
		if ( ! defined( 'SCRIPT_DEBUG' ) || ! SCRIPT_DEBUG ) {
			$src = str_replace( '.js', '.min.js', $src );
		}

		wp_enqueue_script( $handle, $src, $deps, $ver, $args );
	}
}

if ( ! function_exists( 'alg_wc_left_to_free_shipping_enqueue_style' ) ) {
	/**
	 * alg_wc_left_to_free_shipping_enqueue_style.
	 *
	 * @version 2.4.8
	 * @since   2.4.8
	 */
	function alg_wc_left_to_free_shipping_enqueue_style( $handle, $src = '', $deps = array(), $ver = false, $media = 'all' ) {
		if ( ! defined( 'SCRIPT_DEBUG' ) || ! SCRIPT_DEBUG ) {
			$src = str_replace( '.css', '.min.css', $src );
		}

		wp_enqueue_style( $handle, $src, $deps, $ver, $media );
	}
}
