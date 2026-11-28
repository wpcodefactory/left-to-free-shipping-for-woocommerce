<?php
/**
 * Amount Left for Free Shipping for WooCommerce - Admin REST routes.
 *
 * `POST alfs/v1/settings` saves one setting, `POST alfs/v1/reset` puts every setting back to its default. Both need
 * the `manage_woocommerce` capability and the `wp_rest` nonce (sent as the X-WP-Nonce header).
 *
 * @version 3.0.0
 * @since   3.0.0
 * @author  WPFactory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Alg_WC_Left_To_Free_Shipping_Admin_Rest' ) ) :

class Alg_WC_Left_To_Free_Shipping_Admin_Rest {

	/**
	 * REST namespace.
	 */
	const NS = 'alfs/v1';

	/**
	 * Settings store.
	 *
	 * @var Alg_WC_Left_To_Free_Shipping_Admin_Settings
	 */
	protected $settings;

	/**
	 * Constructor.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param Alg_WC_Left_To_Free_Shipping_Admin_Settings $settings Settings store.
	 */
	function __construct( $settings ) {
		$this->settings = $settings;
	}

	/**
	 * register_routes.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function register_routes() {
		register_rest_route( self::NS, '/settings', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'save_setting' ),
			'permission_callback' => array( $this, 'can_manage' ),
			'args'                => array(
				'key'   => array(
					'type'     => 'string',
					'required' => true,
				),
				'value' => array(
					'required' => false,
				),
			),
		) );
		register_rest_route( self::NS, '/reset', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'reset' ),
			'permission_callback' => array( $this, 'can_manage' ),
		) );
	}

	/**
	 * can_manage.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return bool
	 */
	function can_manage() {
		return current_user_can( 'manage_woocommerce' );
	}

	/**
	 * save_setting.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	function save_setting( $request ) {
		$key    = (string) $request->get_param( 'key' );
		$params = $request->get_json_params();
		$value  = ( is_array( $params ) && array_key_exists( 'value', $params ) ? $params['value'] : $request->get_param( 'value' ) );
		$saved  = $this->settings->save( $key, $value );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		return rest_ensure_response( array(
			'ok'    => true,
			'key'   => $key,
			'value' => $saved,
		) );
	}

	/**
	 * reset.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return WP_REST_Response
	 */
	function reset() {
		return rest_ensure_response( array(
			'ok'      => true,
			'deleted' => $this->settings->reset_all(),
		) );
	}

}

endif;
