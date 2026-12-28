<?php
/**
 * Amount Left for Free Shipping for WooCommerce - Extras.
 *
 * Mini cart, checkout, "added to cart" and shop notices, the sticky bar, live refresh, hide by category or role, and
 * virtual products. Pro features until 2.5.7, free since 3.0.0 (free vs Pro split approved 2026-11-25). Method bodies
 * are unchanged from 2.5.7 Pro so stores see the same output.
 *
 * @version 3.0.2
 * @since   3.0.0
 * @author  WPFactory
 */

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

if ( ! class_exists( 'Alg_WC_Left_To_Free_Shipping_Extras' ) ) :

class Alg_WC_Left_To_Free_Shipping_Extras {

	/**
	 * $core.
	 *
	 * @since 3.0.0
	 *
	 * @var Alg_WC_Left_To_Free_Shipping_Core
	 */
	public $core;

	/**
	 * Constructor.
	 *
	 * Same hooks, priorities and order as the 2.5.7 Pro class.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function __construct() {
		add_filter( 'alg_wc_left_to_free_shipping_core_loaded', array( $this, 'core_loaded' ) );

		// Hides notification by category.
		add_filter( 'alg_wc_get_left_to_free_shipping_validation', array( $this, 'hide_notification_by_category' ) );

		// Hides notification by user roles.
		add_filter( 'alg_wc_get_left_to_free_shipping_validation', array( $this, 'hide_notification_by_user_roles' ) );

		// Ignores virtual products.
		add_filter( 'alg_wc_left_to_free_shipping_cart_total', array( $this, 'ignore_virtual_products_from_cart_total' ) );
		add_filter( 'woocommerce_shipping_' . 'free_shipping' . '_is_available', array( $this, 'handle_free_shipping_availability_for_virtual_products' ), 10, 3 );

		// Progress bar animation.
		add_filter( 'alg_wc_left_to_free_shipping_css', array( $this, 'get_progressbar_css' ) );
	}

	/**
	 * handle_free_shipping_availability_for_virtual_products.
	 *
	 * @see WC_Shipping_Free_Shipping::is_available()
	 *
	 * @version 2.0.2
	 * @since   2.0.2
	 *
	 * @param $is_available
	 * @param $package
	 * @param $shipping
	 *
	 * @return bool
	 */
	function handle_free_shipping_availability_for_virtual_products( $is_available, $package, $shipping ) {
		if (
			'yes' === get_option( 'alg_wc_left_to_free_shipping_ignore_virtual_products', 'no' )
			&& remove_filter( 'woocommerce_shipping_' . 'free_shipping' . '_is_available', array( $this, 'handle_free_shipping_availability_for_virtual_products' ), 10 )
			&& in_array( $shipping->requires, array( 'min_amount', 'either', 'both' ) )
			&& is_array( $min_amount_data = $this->core->get_min_free_shipping_amount() )
		) {
			$has_coupon         = false;
			$has_met_min_amount = $this->core->get_cart_total() >= $min_amount_data['amount'];
			if ( in_array( $shipping->requires, array( 'either', 'both' ), true ) ) {
				$coupons = WC()->cart->get_coupons();
				if ( $coupons ) {
					foreach ( $coupons as $code => $coupon ) {
						if ( $coupon->is_valid() && $coupon->get_free_shipping() ) {
							$has_coupon = true;
							break;
						}
					}
				}
			}
			switch ( $shipping->requires ) {
				case 'min_amount':
					$is_available = $has_met_min_amount;
					break;
				case 'both':
					$is_available = $has_met_min_amount && $has_coupon;
					break;
				case 'either':
					$is_available = $has_met_min_amount || $has_coupon;
					break;
				default:
					$is_available = true;
					break;
			}
			add_filter( 'woocommerce_shipping_' . 'free_shipping' . '_is_available', array( $this, 'handle_free_shipping_availability_for_virtual_products' ), 10, 3 );
		}
		return $is_available;
	}

	/**
	 * ignore_virtual_products_from_cart_total.
	 *
	 * @version 2.0.2
	 * @since   2.0.2
	 *
	 * @param $total
	 *
	 * @return mixed
	 */
	function ignore_virtual_products_from_cart_total( $total ) {
		if ( 'yes' === get_option( 'alg_wc_left_to_free_shipping_ignore_virtual_products', 'no' ) ) {
			foreach ( WC()->cart->get_cart() as $cart_item ) {
				if ( $cart_item['data']->is_virtual() ) {
					$total -= $cart_item['line_total'];
				}
			}
		}
		return $total;
	}

	/**
	 * categories_in_cart.
	 *
	 * @version 1.9.6
	 * @since   1.9.6
	 *
	 * @param $categories
	 * @param null $args
	 *
	 * @return bool
	 */
	function categories_in_cart( $categories, $args = null ) {
		$in_cart = false;
		$args    = wp_parse_args( $args, array(
			'check_children' => 'yes' === get_option( 'alg_wc_left_to_free_hide_by_category_check_children', 'no' )
		) );
		if ( $args['check_children'] ) {
			$original_categories = $categories;
			foreach ( $original_categories as $cat_id ) {
				$children_cats = get_term_children( $cat_id, 'product_cat' );
				$categories    = array_merge( $categories, $children_cats );
			}
		}
		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			if ( has_term( $categories, 'product_cat', $cart_item['product_id'] ) ) {
				$in_cart = true;
				break;
			}
		}
		return $in_cart;
	}

	/**
	 * hide_notification_by_category.
	 *
	 * @version 1.9.6
	 * @since   1.9.6
	 *
	 * @param $validation
	 *
	 * @return bool
	 */
	function hide_notification_by_category( $validation ) {
		if (
			empty( $categories = get_option( 'alg_wc_left_to_free_hide_by_category', array() ) )
			|| ! $this->categories_in_cart( $categories )
		) {
			return $validation;
		}
		$validation = false;
		return $validation;
	}

	/**
	 * hide_notification_by_user_roles.
	 *
	 * @version 2.0.5
	 * @since   2.0.5
	 *
	 * @param $validation
	 *
	 * @return bool
	 */
	function hide_notification_by_user_roles( $validation ) {
		global $current_user;
		$user_roles = get_option( 'alg_wc_left_to_free_shipping_hide_by_user_role', array() );
		$user = $current_user->roles;
		$user = array_shift($user);
		if (
			 in_array( $user, $user_roles, true ) || ( in_array( 'guest', $user_roles, true ) && !is_user_logged_in() )		 
		) {
			$validation = false;
			return $validation;
		}
		return $validation;
	}

	/**
	 * core_loaded.
	 *
	 * @version 2.5.6
	 * @since   1.4.3
	 */
	function core_loaded( $core ) {
		$this->core = $core;
		if ( 'yes' === get_option( 'alg_wc_left_to_free_shipping_enabled', 'yes' ) ) {
			// Mini-cart
			if ( 'yes' === get_option( 'alg_wc_left_to_free_shipping_info_enabled_mini_cart', 'no' ) ) {
				add_action(
					get_option( 'alg_wc_left_to_free_shipping_info_position_mini_cart', 'woocommerce_after_mini_cart' ),
					array( $this, 'show_left_to_free_shipping_info_mini_cart' ),
					get_option( 'alg_wc_left_to_free_shipping_info_priority_mini_cart', 10 )
				);
			}
			// Checkout
			if ( 'yes' === get_option( 'alg_wc_left_to_free_shipping_info_enabled_checkout', 'no' ) ) {
				add_action(
					get_option( 'alg_wc_left_to_free_shipping_info_position_checkout', 'woocommerce_checkout_after_order_review' ),
					array( $this, 'show_left_to_free_shipping_info_checkout' ),
					get_option( 'alg_wc_left_to_free_shipping_info_priority_checkout', 10 )
				);
			}
			// "Add to cart" notice
			if ( 'yes' === get_option( 'alg_wc_left_to_free_shipping_info_enabled_add_to_cart', 'no' ) ) {
				add_filter( 'wc_add_to_cart_message_html', array( $this, 'add_to_cart_notice' ), 10, 3 );
			}
			// AJAX
			if ( 'yes' === get_option( 'alg_wc_left_to_free_shipping_ajax_enabled', 'no' ) ) {
				add_filter( 'alg_wc_get_left_to_free_shipping',                      array( $this, 'alg_wc_get_left_to_free_shipping_ajax' ), 10, 2 );
				add_action( 'wp_ajax_'        . 'alg_wc_left_to_free_shipping_ajax', array( $this, 'alg_wc_left_to_free_shipping_ajax' ) );
				add_action( 'wp_ajax_nopriv_' . 'alg_wc_left_to_free_shipping_ajax', array( $this, 'alg_wc_left_to_free_shipping_ajax' ) );
			}
			add_filter( 'shortcode_atts_alg_wc_left_to_free_shipping', array( $this, 'add_ajax_parameter_to_the_free_shipping_shortcode' ) );

			// Trigger custom added_to_cart event on single product page
			add_action( 'woocommerce_add_to_cart', array( $this, 'trigger_custom_added_to_cart_event_without_ajax' ) );
			add_filter( 'alg_wc_left_to_free_shipping_ajax_events', array( $this, 'add_custom_added_to_cart_as_additional_event' ) );
			// Default WooCommerce notice.
			if ( 'yes' === get_option( 'alg_wc_left_to_free_shipping_default_notice_enabled', 'no' ) ) {
				add_action( 'wp', array( $this, 'create_default_notice' ) );
			}
			// Store notice
			if ( 'yes' === get_option( 'alg_wc_left_to_free_shipping_info_enabled_store_notice', 'no' ) ) {
				add_action( get_option( 'alg_wc_left_to_free_shipping_info_placement_store_notice', 'wp_footer' ), array( $this, 'add_site_wide_store_notice' ) );
				add_action( 'wp_footer', array( $this, 'add_site_wide_store_notice_style' ) );
			}
			// Enqueue scripts
			add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
			// Custom style for specific locations.
			add_filter( 'alg_wc_get_left_to_free_shipping_args', array( $this, 'add_custom_style_for_specific_locations' ), 30 );
		}
	}

	/**
	 * get_inline_style_from_location.
	 *
	 * @version 2.1.5
	 * @since   2.1.5
	 *
	 * @param $location
	 *
	 * @return null|string|string[]
	 */
	function get_inline_style_from_location( $location ) {
		$color          = get_option( "alg_wc_left_to_free_shipping_{$location}_custom_color", '#000000' );
		$size           = get_option( "alg_wc_left_to_free_shipping_{$location}_font_size", '16' );
		$inline_style = '
			color:' . esc_attr( $color ) . ';
			font-size:' . esc_attr( $size ) . 'px;
		';
		$inline_style = preg_replace( '/\s+/m', ' ', trim( $inline_style ) );
		return $inline_style;
	}

	/**
	 * add_content_wrapper_on_custom_style.
	 *
	 * @version 2.1.5
	 * @since   2.1.5
	 *
	 * @param $args
	 *
	 * @return mixed
	 */
	function add_custom_style_for_specific_locations( $args ) {
		$custom_style_locations = array( 'cart', 'checkout' );
		if (
			in_array( $args['location'], $custom_style_locations ) &&
			'yes' === get_option( 'alg_wc_left_to_free_shipping_' . $args['location'] . '_custom_style_enabled', 'no' )
		) {
			$args['content_wrapper'] = '<span class="alg-wc-left-to-free-shipping ' . esc_attr( $args['location'] ) . '" style="' . $this->get_inline_style_from_location( $args['location'] ) . '">{content}</span>';
		}
		return $args;
	}

	/**
	 * add_custom_added_to_cart_as_additional_event.
	 *
	 * @version 1.9.2
	 * @since   1.9.2
	 *
	 * @param $value
	 *
	 * @return string
	 */
	function add_custom_added_to_cart_as_additional_event( $value ) {
		if ( 'yes' !== get_option( 'alg_wc_left_to_free_shipping_ajax_added_to_cart_no_ajax', 'no' ) ) {
			return $value;
		}
		$value .= 'alg_wc_alfs_added_to_cart';
		return $value;
	}

	/**
	 * trigger_custom_added_to_cart_event_without_ajax.
	 *
	 * @see https://stackoverflow.com/a/64689107/1193038
	 *
	 * @version 1.9.2
	 * @since   1.9.2
	 */
	function trigger_custom_added_to_cart_event_without_ajax() {
		if ( 'yes' !== get_option( 'alg_wc_left_to_free_shipping_ajax_added_to_cart_no_ajax', 'no' ) ) {
			return;
		}
		add_action( 'wp_footer', function () {
			?>
			<script>
				jQuery(function ($) {
					$(document.body).trigger('alg_wc_alfs_added_to_cart');
				});
			</script>
			<?php
		} );
	}

	/**
	 * get_ajax_element.
	 *
	 * @version 3.0.5
	 * @since   1.6.0
	 */
	function get_ajax_element( $result, $args ) {
		$args = wp_parse_args( $args, array(
			'content'                  => '',
			'multiply_by'              => 1,
			'min_free_shipping_amount' => 0,
			'free_delivery_text'       => false,
			'template'                 => '{content}',
			'original_result'          => '',
			'location'                 => ''
		) );
		$data = array(
			'content'            => $args['content'],
			'multiply_by'        => $args['multiply_by'],
			'free_delivery_text' => $args['free_delivery_text'],
			'location'           => $args['location'],
			'nonce'              => wp_create_nonce( 'alg-wc-alfs' ),
		);
		// Amounts set in the shortcode or function itself. Added only when set, so other messages keep the same data.
		if ( isset( $args['own_min_free_shipping_amount'] ) && is_numeric( $args['own_min_free_shipping_amount'] ) && 0 != $args['own_min_free_shipping_amount'] ) {
			$data['min_free_shipping_amount'] = (string) $args['own_min_free_shipping_amount'];
		}
		if (
			isset( $args['min_cart_amount'] ) && is_scalar( $args['min_cart_amount'] ) &&
			(string) $args['min_cart_amount'] !== (string) get_option( 'alg_wc_left_to_free_shipping_min_cart_amount', 0 )
		) {
			$data['min_cart_amount'] = (string) $args['min_cart_amount'];
		}
		$data['sig'] = $this->get_ajax_data_signature( $data );

		$result_before = '<span class="alg_wc_left_to_free_shipping_ajax" data-alg-wc-alfs="' . esc_html( wp_json_encode( $data ) ) . '">';
		$result_after = '</span>';
		if ( empty( $args['original_result'] ) ) {
			$result = $result_before . $result . $result_after;
		} else {
			$result = str_replace( '{content}', $result_before . $args['original_result'] . $result_after, $args['template'] );
		}
		return $result;
	}

	/**
	 * get_ajax_data_signature.
	 *
	 * Signs the message settings printed in the page, so the AJAX refresh only renders what the store rendered.
	 * Values are compared as the browser sends them back (strings, `false` as "false").
	 * The amounts are signed only when present, so data from pages cached before 3.0.5 stays valid.
	 *
	 * @version 3.0.5
	 * @since   2.5.8
	 *
	 * @param   array $data Message data (`content`, `multiply_by`, `free_delivery_text`, `location`, and when set
	 *                      `min_free_shipping_amount`, `min_cart_amount`).
	 *
	 * @return  string|null
	 */
	function get_ajax_data_signature( $data ) {
		$parts = array();
		foreach ( array( 'content', 'multiply_by', 'free_delivery_text', 'location' ) as $key ) {
			$value = ( isset( $data[ $key ] ) ? $data[ $key ] : '' );
			if ( is_bool( $value ) ) {
				$value = ( $value ? 'true' : 'false' );
			} elseif ( ! is_scalar( $value ) ) {
				return null;
			}
			$parts[] = (string) $value;
		}
		foreach ( array( 'min_free_shipping_amount', 'min_cart_amount' ) as $key ) {
			if ( isset( $data[ $key ] ) ) {
				if ( ! is_scalar( $data[ $key ] ) ) {
					return null;
				}
				$parts[ $key ] = (string) $data[ $key ];
			}
		}
		return wp_hash( wp_json_encode( $parts ), 'nonce' );
	}

	/**
	 * alg_wc_get_left_to_free_shipping_ajax.
	 *
	 * @version 2.2.6
	 * @since   1.6.0
	 */
	function alg_wc_get_left_to_free_shipping_ajax( $result, $args ) {
		return ( isset( $args['is_ajax_response'] ) && true === filter_var( $args['is_ajax_response'], FILTER_VALIDATE_BOOLEAN ) ? $this->get_ajax_element( $result, $args ) : $result );
	}

	/**
	 * add_ajax_parameter_to_the_free_shipping_shortcode.
	 *
	 * @version 2.4.1
	 * @since   2.4.0
	 *
	 * @param $args
	 *
	 * @return mixed
	 */
	function add_ajax_parameter_to_the_free_shipping_shortcode( $args ) {
		if ( 'yes' === get_option( 'alg_wc_left_to_free_shipping_ajax_enabled', 'no' ) ) {
			$args['is_ajax_response'] = true;
		}

		return $args;
	}

	/**
	 * show_left_to_free_shipping_info_checkout.
	 *
	 * @version 2.5.5
	 * @since   1.0.0
	 */
	function show_left_to_free_shipping_info_checkout() {
		$args             = array( 'content' => get_option( 'alg_wc_left_to_free_shipping_info_content_checkout', $this->core->get_default_content() ) );
		$args['location'] = 'checkout';
		$wrap_template    = get_option( 'alg_wc_left_to_free_shipping_checkout_wrap_template', '<tr><th></th><td>{content}</td></tr>' );
		if (
			'smart' === ( $wrap_method = get_option( 'alg_wc_left_to_free_shipping_checkout_wrap_method', 'ignore' ) )
			&& in_array( current_filter(), array(
				'woocommerce_review_order_before_shipping',
				'woocommerce_review_order_after_shipping'
			) ) ) {
			$args['template'] = $wrap_template;
		} elseif ( 'force' === $wrap_method ) {
			$args['template'] = $wrap_template;
		}
		$result = $this->core->get_left_to_free_shipping( $args );
		if ( $result ) {
			echo wp_kses_post( $result );
		}
	}

	/**
	 * show_left_to_free_shipping_info_mini_cart.
	 *
	 * @version 2.5.5
	 * @since   1.0.0
	 */
	function show_left_to_free_shipping_info_mini_cart() {
		$result = $this->core->get_left_to_free_shipping( array(
			'content'  => get_option( 'alg_wc_left_to_free_shipping_info_content_mini_cart', $this->core->get_default_content() ),
			'location' => 'mini_cart',
		) );
		if ( $result ) {
			echo wp_kses_post( $result );
		}
	}

	/**
	 * add_site_wide_store_notice.
	 *
	 * @version 2.5.5
	 * @since   2.0.4
	 * @todo    [next] icon (e.g. FontAwesome)
	 * @todo    [next] customizable padding etc.
	 * @todo    [next] 'Dismiss' button (check `woocommerce-store-notice__dismiss-link`)
	 * @todo    [maybe] move style to a separate css file
	 * @todo    [maybe] option to use standard `woocommerce-store-notice demo_store` class
	 */
	function add_site_wide_store_notice() {
		if ( ! alg_wc_left_to_free_shipping_is_admin() ) {
			$content = get_option( 'alg_wc_left_to_free_shipping_info_content_store_notice', $this->core->get_default_content() );
			$result  = $this->core->get_left_to_free_shipping( array(
				'content'  => $content,
				'location' => 'store_notice'
			) );
			$style = $result === null ? 'display:none' : '';
			if ( 'yes' === get_option( 'alg_wc_left_to_free_shipping_ajax_enabled', 'no' ) ) {
				$result = $this->get_ajax_element( $result, array(
					'content'  => $content,
					'location' => 'store_notice'
				) );
			}
			if ( ! empty( $result ) ) {
				echo '<span class="alg-wc-alfs-store-notice" id="alg-wc-alfs-store-notice" style="' . esc_attr( $style ) . '">' . wp_kses_post( $result ) . '</span>';
			}
		}
	}

	/**
	 * add_site_wide_store_notice_style.
	 *
	 * @version 2.5.5
	 * @since   1.6.0
	 */
	function add_site_wide_store_notice_style() {
		if ( ! alg_wc_left_to_free_shipping_is_admin() ) {
			$background_color = get_option( 'alg_wc_left_to_free_shipping_info_back_color_store_notice', '#3d9cd2' );
			$text_color       = get_option( 'alg_wc_left_to_free_shipping_info_text_color_store_notice', '#fff' );
			$text_align       = get_option( 'alg_wc_left_to_free_shipping_info_text_align_store_notice', 'left' );
			$display          = 'block';
			$position         = get_option( 'alg_wc_left_to_free_shipping_info_position_store_notice', 'bottom' );
			$top              = ( 'bottom' === $position ? 'auto' : ( function_exists( 'is_admin_bar_showing' ) && is_admin_bar_showing() ? '32px' : '0' ) );
			$bottom           = ( 'bottom' === $position ? '0' : 'auto' );
			$extra_style      = ( 'bottom' === $position ? '' : '.site-header { margin-top: 3em; }' );
			$animate          = 'yes' === get_option( 'alg_wc_left_to_free_shipping_info_animate_store_notice', 'no' );
			$animation_time   = $this->get_site_wide_notice_animation_time() / 1000;
			$top_original     = 'auto' == $top || ! $animate ? $top : ( intval( $top ) - 50 ) . 'px';
			$bottom_original  = 'auto' == $bottom || ! $animate ? $bottom : ( intval( $bottom ) - 50 ) . 'px';
			$opacity          = $animate ? 0 : 1;
			$font_size        = get_option( 'alg_wc_left_to_free_shipping_info_font_size_store_notice', '16' );
			$font_weight      = get_option( 'alg_wc_left_to_free_shipping_info_font_weight_store_notice', 400 );
			$padding          = get_option( 'alg_wc_left_to_free_shipping_info_padding_store_notice', '16px 23px' );
			$style            = ".alg-wc-alfs-store-notice {		
				display: {$display};
				position: fixed;
				top: {$top_original};
				bottom: {$bottom_original};
				left: 0;
				right: 0;
				width: 100%;
				margin: 0;
				padding: {$padding};
				font-size:" . esc_attr( $font_size ) . "px;
				text-align: {$text_align};
				box-shadow: 0 1px 1em rgba(0, 0, 0, 0.2);
				background-color: {$background_color};
				color: {$text_color};
				z-index: 99998;
				opacity: {$opacity};
				-webkit-transition: all {$animation_time}s ease-in-out;  
	            transition: all {$animation_time}s ease-in-out;      
	            font-weight: {$font_weight}      
			}";
			if ( $animate ) {
				$style .= ".alg-wc-alfs-store-notice.animation{
					top: {$top};
					bottom: {$bottom};
					opacity:1
				}";
			}
			echo '<style type="text/css">' . esc_html( $style ) . esc_html( $extra_style ) . '</style>';
		}
	}

	/**
	 * alg_wc_left_to_free_shipping_ajax.
	 *
	 * @version 3.0.5
	 * @since   1.5.0
	 */
	function alg_wc_left_to_free_shipping_ajax() {
		$nonce = ( isset( $_POST['data-alg-wc-alfs']['nonce'] ) ? wp_unslash( $_POST['data-alg-wc-alfs']['nonce'] ) : '' );
		if (
			! is_string( $nonce ) ||
			! wp_verify_nonce( sanitize_text_field( $nonce ), 'alg-wc-alfs' )
		) {
			echo '';
			die();
		}
		// The message settings must be exactly the ones the page was built with (signed in `get_ajax_element()`),
		// so a visitor cannot send their own text or shortcodes.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- compared with the signature as sent, then sanitized below.
		$raw       = ( is_array( $_POST['data-alg-wc-alfs'] ) ? wp_unslash( $_POST['data-alg-wc-alfs'] ) : array() );
		$signature = $this->get_ajax_data_signature( $raw );
		if (
			! isset( $raw['sig'], $raw['content'], $raw['multiply_by'], $raw['free_delivery_text'], $raw['location'] ) ||
			! is_string( $raw['sig'] ) ||
			'' === $raw['sig'] ||
			! is_string( $signature ) ||
			! hash_equals( $signature, $raw['sig'] )
		) {
			echo '';
			die();
		}
		$data = map_deep( $raw, 'wp_kses_post' );
		$data['free_delivery_text'] = ( 'false' === $data['free_delivery_text'] ? false : $data['free_delivery_text'] );
		$args                       = array(
			'content'                  => $data['content'],
			'multiply_by'              => ( is_numeric( $data['multiply_by'] ) ? $data['multiply_by'] : 1 ),
			'min_free_shipping_amount' => ( isset( $data['min_free_shipping_amount'] ) && is_numeric( $data['min_free_shipping_amount'] ) ? $data['min_free_shipping_amount'] : 0 ),
			'free_delivery_text'       => $data['free_delivery_text'],
			'location'                 => $data['location'],
			'is_ajax_response'         => true,
		);
		if ( isset( $data['min_cart_amount'] ) ) {
			$args['min_cart_amount'] = $data['min_cart_amount'];
		}
		$res                        = $this->core->get_left_to_free_shipping( $args );
		echo wp_kses_post( null === $res ? '{{{ALG_WC_ALFS_HIDE}}}' : $res );
		die();
	}

	/**
	 * enqueue_scripts.
	 *
	 * @version 2.4.8
	 * @since   1.5.0
	 */
	function enqueue_scripts() {
		if (
			'yes' !== get_option( 'alg_wc_left_to_free_shipping_ajax_enabled', 'no' ) &&
			'yes' !== get_option( 'alg_wc_left_to_free_shipping_info_enabled_store_notice', 'no' )
		) {
			return;
		}
		// Enqueue.
		alg_wc_left_to_free_shipping_enqueue_script( 'alg-wc-left-to-free-shipping',
			alg_wc_left_to_free_shipping()->plugin_url() . '/includes/js/alg-wc-alfs.js',
			array( 'jquery' ),
			alg_wc_left_to_free_shipping()->version,
			true
		);
		// Get events.
		$events       = alg_wc_left_to_free_shipping()->core->get_default_ajax_events();
		$extra_events = get_option( 'alg_wc_left_to_free_shipping_ajax_events', '' );
		$extra_events = ! empty( $extra_events_filter = apply_filters( 'alg_wc_left_to_free_shipping_ajax_events', '' ) ) ? $extra_events . ' ' . $extra_events_filter : $extra_events;
		if ( ! empty( $extra_events ) ) {
			$extra_events = array_map( 'trim', explode( ' ', $extra_events ) );
			$events       = array_unique( array_merge( $events, $extra_events ) );
		}
		$events = implode( ' ', $events );
		// Localize.
		wp_localize_script( 'alg-wc-left-to-free-shipping',
			'alg_wc_alfs_object', array(
				'ajax_url'                       => admin_url( 'admin-ajax.php' ),
				'ajax_enabled'                   => 'yes' === get_option( 'alg_wc_left_to_free_shipping_ajax_enabled', 'no' ),
				'events'                         => $events,
				'force_update'                   => 'yes' === get_option( 'alg_wc_left_to_free_shipping_ajax_force_update', 'no' ),
				'store_notice_hide_ms'           => get_option( 'alg_wc_left_to_free_shipping_info_store_notice_hide', 0 ),
				'store_notice_animation_time_ms' => $this->get_site_wide_notice_animation_time()
			)
		);
	}

	/**
	 * @version 2.0.4
	 * @since   2.0.4
	 *
	 * @return int
	 */
	function get_site_wide_notice_animation_time() {
		if ( 'yes' === get_option( 'alg_wc_left_to_free_shipping_info_animate_store_notice', 'no' ) ) {
			return intval( apply_filters( 'alg_wc_left_to_free_shipping_wide_notice_animation_time', 300 ) );
		} else {
			return 0;
		}
	}

	/**
	 * add_to_cart_notice.
	 *
	 * @version 2.1.5
	 * @since   1.4.3
	 * @todo    [maybe] optionally as a separate notice (maybe `woocommerce_add_to_cart` instead of `wc_add_to_cart_message_html`?)
	 */
	function add_to_cart_notice( $message, $products, $show_qty ) {
		$position = get_option( 'alg_wc_left_to_free_shipping_info_position_add_to_cart', 'after' );
		$glue     = get_option( 'alg_wc_left_to_free_shipping_info_glue_add_to_cart', '<br>' );
		$content  = get_option( 'alg_wc_left_to_free_shipping_info_content_add_to_cart', $this->core->get_default_content() );
		$notice   = $this->core->get_left_to_free_shipping( array(
			'content'  => $content,
			'location' => 'add_to_cart_notice'
		) );
		return ( 'after' === $position ? $message . $glue . $notice : $notice . $glue . $message );
	}

	/**
	 * can_display_default_notice_by_function.
	 *
	 * @version 2.5.6
	 * @since   1.9.6
	 *
	 * @param $functions
	 *
	 * @return bool
	 */
	function can_display_default_notice_by_function( $functions ) {
		$allowed_functions = array(
			'is_shop',
			'is_product_category',
			'is_product_tag',
			'is_product',
			'is_cart',
			'is_checkout',
			'is_account_page',
			'is_wc_endpoint_url',
		);
		foreach ( $functions as $function ) {
			if ( in_array( $function, $allowed_functions, true ) && function_exists( $function ) && call_user_func( $function ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * create_default_notice.
	 *
	 * @version 2.5.6
	 * @since   1.9.6
	 */
	function create_default_notice() {
		if (
			'no' === get_option( 'alg_wc_left_to_free_shipping_default_notice_enabled', 'no' )
			|| is_admin()
			|| wp_doing_ajax()
			||
			(
				! empty( $functions = get_option( 'alg_wc_left_to_free_shipping_default_notice_display_by_function', '' ) )
				&& ! $this->can_display_default_notice_by_function( $functions )
			)
		) {
			return;
		}
		$message = $this->core->get_left_to_free_shipping( array(
			'content'          => get_option( 'alg_wc_left_to_free_shipping_default_notice_content', $this->core->get_default_content() ),
			'location'         => 'wc_notice',
			'is_ajax_response' => true
		) );
		wc_add_notice( $message, get_option( 'alg_wc_left_to_free_shipping_default_notice_type', 'notice' ) );
	}

	/**
	 * get_progressbar_css.
	 *
	 * @version 2.5.6
	 * @since   2.5.6
	 *
	 * @param $css
	 *
	 * @return string
	 */
	function get_progressbar_css( $css ) {
		if (
			'yes' !== get_option( 'alg_wc_left_to_free_shipping_progressbar_enabled', 'no' ) ||
			'yes' !== get_option( 'alg_wc_left_to_free_shipping_progressbar_animation_enabled', 'no' )
		) {
			return $css;
		}
		return $css . '

			.alg-wc-alfs-progress-bar {
				animation: progress-bar-stripes 3s linear infinite;
			}

			.alg-wc-alfs-progress-bar:after {
				animation: progress-bar-animate-shine 2s ease-out infinite;
				background: #fff;
				border-radius: 3px;
				bottom: 0;
				content: "";
				left: 0;
				opacity: 0;
				position: absolute;
				right: 0;
				top: 0;
			}

			@-webkit-keyframes progress-bar-stripes {
				to { background-position: 40px 0; }
				from { background-position: 0 0; }
			}
			@keyframes progress-bar-stripes {
				to { background-position: 40px 0; }
				from { background-position: 0 0; }
			}
			@keyframes progress-bar-animate-shine {
				0% { opacity: 0; width: 0; }
				50% { opacity: .5; }
				to { opacity: 0; width: 100%; }
			}
			@-webkit-keyframes progress-bar-animate-shine {
				0% { opacity: 0; width: 0; }
				50% { opacity: .5; }
				to { opacity: 0; width: 100%; }
			}
		';
	}

}

endif;

return new Alg_WC_Left_To_Free_Shipping_Extras();
