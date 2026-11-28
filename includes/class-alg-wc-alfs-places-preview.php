<?php
/**
 * Amount Left for Free Shipping for WooCommerce - Places preview.
 *
 * The "Where to show" screen loads the store's own cart and checkout pages in a frame with a mark on every place the
 * bar can go. Only a signed-in shop manager with a valid preview link sees the marks; shoppers never do. When the
 * manager's cart is empty, one product is put in it for that page view only and taken out again before the page ends.
 *
 * @version 3.0.0
 * @since   3.0.0
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Left_To_Free_Shipping_Places_Preview' ) ) :

class Alg_WC_Left_To_Free_Shipping_Places_Preview {

	/**
	 * Query argument and nonce action of the preview link.
	 */
	const ARG = 'alfs_places_preview';

	/**
	 * Hooks inside table rows (they need a row around the mark): hook => number of columns.
	 *
	 * @var array
	 */
	protected $rows = array(
		'woocommerce_before_cart_contents'           => 6,
		'woocommerce_cart_contents'                  => 6,
		'woocommerce_after_cart_contents'            => 6,
		'woocommerce_cart_totals_before_shipping'    => 2,
		'woocommerce_cart_totals_after_shipping'     => 2,
		'woocommerce_cart_totals_before_order_total' => 2,
		'woocommerce_cart_totals_after_order_total'  => 2,
		'woocommerce_review_order_before_shipping'   => 2,
		'woocommerce_review_order_after_shipping'    => 2,
	);

	/**
	 * Token of the current request (empty when the preview is off).
	 *
	 * @var string
	 */
	protected $token = '';

	/**
	 * True when this request put a product in the empty cart.
	 *
	 * @var bool
	 */
	protected $sample = false;

	/**
	 * Constructor.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function __construct() {
		add_action( 'wp_loaded', array( $this, 'maybe_start' ), 20 );
	}

	/**
	 * url.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $page cart or checkout.
	 *
	 * @return string Preview link of the page, or '' when the store has no such page.
	 */
	public static function url( $page ) {
		$id   = ( function_exists( 'wc_get_page_id' ) ? wc_get_page_id( $page ) : 0 );
		$link = ( $id > 0 && 'publish' === get_post_status( $id ) ? get_permalink( $id ) : '' );
		return ( $link ? add_query_arg( self::ARG, wp_create_nonce( self::ARG ), $link ) : '' );
	}

	/**
	 * get_token.
	 *
	 * The page itself carries the token in its link; the cart and checkout refresh parts of the page with WooCommerce
	 * AJAX calls, which get the token from the page's script (or, as a fallback, from the page link they come from).
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return string
	 */
	protected function get_token() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- the value is the nonce, verified in maybe_start().
		if ( isset( $_GET[ self::ARG ] ) && is_string( $_GET[ self::ARG ] ) ) {
			return sanitize_key( wp_unslash( $_GET[ self::ARG ] ) );
		}
		if ( ! empty( $_GET['wc-ajax'] ) ) {
			$query = (string) wp_parse_url( (string) wp_get_raw_referer(), PHP_URL_QUERY );
			if ( '' !== $query ) {
				parse_str( $query, $args );
				if ( isset( $args[ self::ARG ] ) && is_string( $args[ self::ARG ] ) ) {
					return sanitize_key( $args[ self::ARG ] );
				}
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		return '';
	}

	/**
	 * maybe_start.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function maybe_start() {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}
		$token = $this->get_token();
		if ( '' === $token || ! current_user_can( 'manage_woocommerce' ) || ! wp_verify_nonce( $token, self::ARG ) ) {
			return;
		}
		$this->token = $token;
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		add_action( 'send_headers', 'nocache_headers' );
		add_filter( 'show_admin_bar', '__return_false' );
		add_action( 'wp', array( $this, 'maybe_add_sample' ), 100 );
		add_action( 'wp_head', array( $this, 'print_style' ), 100 );
		add_action( 'wp_footer', array( $this, 'print_script' ), 100 );
		$admin = ( class_exists( 'Alg_WC_Left_To_Free_Shipping_Admin' ) ? Alg_WC_Left_To_Free_Shipping_Admin::instance() : null );
		if ( ! $admin ) {
			return;
		}
		foreach ( array( 'cart', 'checkout' ) as $page ) {
			$saved    = (string) get_option( 'alg_wc_left_to_free_shipping_info_position_' . $page, ( 'cart' === $page ? 'woocommerce_after_cart_totals' : 'woocommerce_checkout_after_order_review' ) );
			$priority = (int) get_option( 'alg_wc_left_to_free_shipping_info_priority_' . $page, 10 );
			foreach ( $admin->position_choices( $page ) as $hook => $label ) {
				$on = ( $hook === $saved );
				add_action( $hook, function () use ( $hook, $label, $on ) {
					$this->print_mark( $hook, $label, $on );
				}, ( $on ? $priority : 10 ) );
			}
		}
	}

	/**
	 * maybe_add_sample.
	 *
	 * Cart and checkout pages show their places only with something in the cart. With an empty cart, one in-stock
	 * product goes in for this page view; it is taken out at the end of the request, so the cart stays empty.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function maybe_add_sample() {
		if ( ! function_exists( 'WC' ) || ! isset( WC()->cart ) || ! WC()->cart || ! WC()->cart->is_empty() ) {
			return;
		}
		$ids = wc_get_products( array(
			'status'       => 'publish',
			'type'         => array( 'simple' ),
			'stock_status' => 'instock',
			'virtual'      => false,
			'limit'        => 20,
			'orderby'      => 'date',
			'order'        => 'DESC',
			'return'       => 'ids',
		) );
		// The cheapest one, so the preview shows the usual "amount left" text rather than "free delivery".
		$pick  = 0;
		$price = 0;
		foreach ( (array) $ids as $id ) {
			$product = wc_get_product( $id );
			if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() || (float) $product->get_price() <= 0 ) {
				continue;
			}
			if ( ! $pick || (float) $product->get_price() < $price ) {
				$pick  = $id;
				$price = (float) $product->get_price();
			}
		}
		if ( $pick && WC()->cart->add_to_cart( $pick, 1 ) ) {
			$this->sample = true;
			add_action( 'shutdown', array( $this, 'remove_sample' ), -100 ); // Before WooCommerce saves the session.
		}
	}

	/**
	 * remove_sample.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function remove_sample() {
		if ( $this->sample && function_exists( 'WC' ) && isset( WC()->cart ) && WC()->cart ) {
			$this->sample = false;
			WC()->cart->empty_cart( true );
		}
	}

	/**
	 * print_mark.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $hook  Place (hook name).
	 * @param string $label Plain name of the place.
	 * @param bool   $on    True for the place saved now.
	 */
	function print_mark( $hook, $label, $on ) {
		$text = ( $on ?
			/* translators: %s: Place name, for example "Below the totals". */
			sprintf( __( 'The bar is here: %s', 'amount-left-free-shipping-woocommerce' ), $label ) :
			$label );
		$mark = '<span class="alfs-pm' . ( $on ? ' is-on' : '' ) . '" role="button" tabindex="0" data-alfs-place="' . esc_attr( $hook ) . '">' . esc_html( $text ) . '</span>';
		if ( isset( $this->rows[ $hook ] ) ) {
			$mark = '<tr class="alfs-pm-row"><td colspan="' . esc_attr( $this->rows[ $hook ] ) . '">' . $mark . '</td></tr>';
		}
		echo $mark; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
	}

	/**
	 * print_style.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function print_style() {
		echo '<style id="alfs-places-preview">' .
			'.alfs-pm{display:block;box-sizing:border-box;width:auto;max-width:100%;margin:8px 0;padding:10px 18px;border:3px dashed #6BBFFF;border-radius:999px;background:#EAF5FF;color:#0B4F86;' .
			'font:600 22px/1.3 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;letter-spacing:0;text-transform:none;text-align:left;cursor:pointer;white-space:normal}' .
			'.alfs-pm:hover,.alfs-pm:focus{background:#D4EBFF;outline:0}' .
			'.alfs-pm.is-on{background:#0B4F86;border-style:solid;border-color:#0B4F86;color:#FFFFFF}' .
			'.alfs-pm-row td{padding:4px 0!important;border:0!important;background:none!important}' .
			'</style>' . "\n";
	}

	/**
	 * print_script.
	 *
	 * Tells the settings screen which places are on this page and passes clicks on a mark to it. Links and forms of the
	 * page do nothing here, so the preview stays on this page.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function print_script() {
		$page  = ( function_exists( 'is_checkout' ) && is_checkout() ? 'checkout' : ( function_exists( 'is_cart' ) && is_cart() ? 'cart' : '' ) );
		$empty = ( function_exists( 'WC' ) && isset( WC()->cart ) && WC()->cart && WC()->cart->is_empty() );
		$js    = '(function(){' .
			'var token=' . wp_json_encode( $this->token ) . ',page=' . wp_json_encode( $page ) . ',empty=' . wp_json_encode( $empty ) . ',arg=' . wp_json_encode( self::ARG ) . ';' .
			'var to=location.origin;try{if(document.referrer){to=new URL(document.referrer).origin;}}catch(e){}' .
			'function send(d){if(window.parent&&window.parent!==window){d.alfs=d.alfs||"places";window.parent.postMessage(d,to);}}' .
			'if(window.jQuery&&jQuery.ajaxPrefilter){jQuery.ajaxPrefilter(function(o){if(o.url&&o.url.indexOf("wc-ajax=")>-1&&o.url.indexOf(arg+"=")<0){o.url+=(o.url.indexOf("?")>-1?"&":"?")+arg+"="+encodeURIComponent(token);}});}' .
			'function report(){var list=[].map.call(document.querySelectorAll(".alfs-pm"),function(el){return{place:el.getAttribute("data-alfs-place"),shown:el.getClientRects().length>0};});' .
			'send({alfs:"places",page:page,empty:empty,places:list,block:!!document.querySelector(".wp-block-woocommerce-cart,.wp-block-woocommerce-checkout")});}' .
			'document.addEventListener("click",function(e){var m=e.target.closest?e.target.closest(".alfs-pm"):null;if(m){e.preventDefault();send({alfs:"pick",page:page,place:m.getAttribute("data-alfs-place")});return;}' .
			'if(e.target.closest&&e.target.closest("a,button,input[type=submit]")){e.preventDefault();}},true);' .
			'document.addEventListener("keydown",function(e){var m=e.target.closest?e.target.closest(".alfs-pm"):null;if(m&&("Enter"===e.key||" "===e.key)){e.preventDefault();m.click();}},true);' .
			'document.addEventListener("submit",function(e){e.preventDefault();},true);' .
			'window.addEventListener("load",function(){report();var on=document.querySelector(".alfs-pm.is-on");if(on&&on.scrollIntoView){on.scrollIntoView({block:"center"});}setTimeout(report,1500);});' .
			'if(window.jQuery){jQuery(document.body).on("updated_checkout updated_cart_totals",report);}' .
			'})();';
		wp_print_inline_script_tag( $js, array( 'id' => 'alfs-places-preview-js' ) );
	}

}

endif;

return new Alg_WC_Left_To_Free_Shipping_Places_Preview();
