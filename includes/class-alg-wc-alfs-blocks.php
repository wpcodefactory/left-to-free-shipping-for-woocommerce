<?php
/**
 * Amount Left for Free Shipping for WooCommerce - Blocks.
 *
 * Shows the message inside the Cart block, the Checkout block and the Mini-Cart block (COMPAT IC3, approved
 * 2026-11-25). The message is rendered on the server by the same engine as the classic cart and handed to the blocks
 * through WooCommerce's Store API cart data, so it updates with every cart change without extra requests.
 *
 * @version 3.0.0
 * @since   3.0.0
 * @author  WPFactory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Alg_WC_Left_To_Free_Shipping_Blocks' ) ) :

class Alg_WC_Left_To_Free_Shipping_Blocks {

	/**
	 * Store API namespace.
	 */
	const NS = 'alg-wc-alfs';

	/**
	 * Constructor.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function __construct() {
		if ( 'yes' !== get_option( 'alg_wc_left_to_free_shipping_enabled', 'yes' ) ) {
			return;
		}
		add_action( 'woocommerce_blocks_loaded', array( $this, 'register_store_api_data' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'before_woocommerce_init', array( $this, 'declare_blocks_compatibility' ) );
	}

	/**
	 * declare_blocks_compatibility.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function declare_blocks_compatibility() {
		if ( ! class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			return;
		}
		$plugin = alg_wc_left_to_free_shipping();
		foreach ( array( $plugin->get_filesystem_path(), $plugin->get_free_version_filesystem_path() ) as $file ) {
			if ( ! empty( $file ) ) {
				\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', $file, true );
			}
		}
	}

	/**
	 * register_store_api_data.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function register_store_api_data() {
		if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
			return;
		}
		woocommerce_store_api_register_endpoint_data( array(
			'endpoint'        => \Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema::IDENTIFIER,
			'namespace'       => self::NS,
			'data_callback'   => array( $this, 'cart_data' ),
			'schema_callback' => array( $this, 'cart_schema' ),
			'schema_type'     => ARRAY_A,
		) );
	}

	/**
	 * places.
	 *
	 * Block places and the 2.5.7 options that switch them on.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return array place => array( enabled option, content option, location passed to the engine ).
	 */
	function places() {
		return array(
			'cart'      => array( 'alg_wc_left_to_free_shipping_info_enabled_cart', 'alg_wc_left_to_free_shipping_info_content_cart', 'cart' ),
			'checkout'  => array( 'alg_wc_left_to_free_shipping_info_enabled_checkout', 'alg_wc_left_to_free_shipping_info_content_checkout', 'checkout' ),
			'mini_cart' => array( 'alg_wc_left_to_free_shipping_info_enabled_mini_cart', 'alg_wc_left_to_free_shipping_info_content_mini_cart', 'mini_cart' ),
		);
	}

	/**
	 * cart_data.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return array place => message HTML ('' when the place is off or there is nothing to say).
	 */
	function cart_data() {
		$core = alg_wc_left_to_free_shipping()->core;
		$data = array();
		foreach ( $this->places() as $place => $opts ) {
			$data[ $place ] = '';
			if ( 'yes' !== get_option( $opts[0], 'no' ) || ! $core ) {
				continue;
			}
			$html = $core->get_left_to_free_shipping( array(
				'content'  => get_option( $opts[1], $core->get_default_content() ),
				'location' => $opts[2],
			) );
			$data[ $place ] = ( $html ? wp_kses_post( $html ) : '' );
		}
		return $data;
	}

	/**
	 * cart_schema.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function cart_schema() {
		$schema = array();
		foreach ( array_keys( $this->places() ) as $place ) {
			$schema[ $place ] = array(
				/* translators: %s: Place name (cart, checkout or mini_cart). */
				'description' => sprintf( __( 'Amount left for free shipping message for the %s block.', 'amount-left-free-shipping-woocommerce' ), $place ),
				'type'        => 'string',
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
			);
		}
		return $schema;
	}

	/**
	 * page_shows_message.
	 *
	 * True when a page already prints the message with the shortcode (COMPAT IC3 guard: never twice).
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   int $page_id Page id.
	 *
	 * @return  bool
	 */
	function page_shows_message( $page_id ) {
		$post = ( $page_id > 0 ? get_post( $page_id ) : null );
		if ( ! $post ) {
			return false;
		}
		return ( has_shortcode( $post->post_content, 'alg_wc_left_to_free_shipping' ) || has_shortcode( $post->post_content, 'alg_get_left_to_free_shipping' ) );
	}

	/**
	 * enqueue.
	 *
	 * Cart and checkout: a slot fill in the order summary (only on pages with those blocks). Mini-Cart: a small script
	 * on every page when the mini cart message is on and the theme uses the Mini-Cart block.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function enqueue() {
		$post_id      = get_queried_object_id();
		$cart_on      = ( 'yes' === get_option( 'alg_wc_left_to_free_shipping_info_enabled_cart', 'no' ) );
		$checkout_on  = ( 'yes' === get_option( 'alg_wc_left_to_free_shipping_info_enabled_checkout', 'no' ) );
		$mini_cart_on = ( 'yes' === get_option( 'alg_wc_left_to_free_shipping_info_enabled_mini_cart', 'no' ) );
		$has_cart     = ( $post_id && has_block( 'woocommerce/cart', $post_id ) );
		$has_checkout = ( $post_id && has_block( 'woocommerce/checkout', $post_id ) );
		$slot         = ( ( $has_cart && $cart_on ) || ( $has_checkout && $checkout_on ) );
		$mini         = ( $mini_cart_on && function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() );
		if ( ! $slot && ! $mini ) {
			return;
		}
		$deps = array( 'wp-element', 'wp-data' );
		if ( $slot && wp_script_is( 'wc-blocks-checkout', 'registered' ) ) {
			$deps[] = 'wp-plugins';
			$deps[] = 'wc-blocks-checkout';
		}
		$plugin = alg_wc_left_to_free_shipping();
		wp_enqueue_script( 'alg-wc-alfs-blocks', $plugin->plugin_url() . '/assets/js/alfs-blocks.js', $deps,
			$plugin->version . '.' . (int) @filemtime( $plugin->plugin_path() . '/assets/js/alfs-blocks.js' ), true ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- version only; a missing file must not warn.
		wp_localize_script( 'alg-wc-alfs-blocks', 'alfsBlocks', array(
			'ns'       => self::NS,
			'slot'     => $slot,
			'skipCart' => ( $has_cart && $this->page_shows_message( $post_id ) ),
			'miniCart' => $mini,
			'cartUrl'  => esc_url_raw( rest_url( 'wc/store/v1/cart' ) ),
			'label'    => __( 'Free shipping progress', 'amount-left-free-shipping-woocommerce' ),
		) );
		wp_add_inline_style( 'alg-wc-alfs-progress', '.alg-wc-alfs-block{margin:12px 0}.wc-block-mini-cart__footer .alg-wc-alfs-block{margin:0 0 12px}' );
	}

}

endif;

return new Alg_WC_Left_To_Free_Shipping_Blocks();
