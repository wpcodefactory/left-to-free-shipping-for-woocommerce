<?php
/**
 * Amount Left for Free Shipping for WooCommerce - Admin view: What Pro adds (free only).
 *
 * Information and one link. Pro settings also show in their screens as disabled fields with the Pro note.
 *
 * @version 3.0.0
 * @since   3.0.0
 * @author  WPFactory
 *
 * @var Alg_WC_Left_To_Free_Shipping_Admin          $admin    Admin screen.
 * @var Alg_WC_Left_To_Free_Shipping_Admin_Settings $settings Settings store.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$admin->page_head(
	__( 'What Pro adds', 'amount-left-free-shipping-woocommerce' ),
	__( 'Everything in free stays free', 'amount-left-free-shipping-woocommerce' ),
	__( 'Pro adds goals, product picks and reports for stores that want more from the bar.', 'amount-left-free-shipping-woocommerce' ),
	'',
	Alg_WC_Left_To_Free_Shipping_Admin::get_button( __( 'See Pro', 'amount-left-free-shipping-woocommerce' ), array(
		'kind'  => 'primary',
		'href'  => 'https://wpfactory.com/item/amount-left-free-shipping-woocommerce/',
		'attrs' => array(
			'target' => '_blank',
			'rel'    => 'noopener',
		),
	) )
);

$alfs_rows = array(
	array( __( 'Goals after free shipping', 'amount-left-free-shipping-woocommerce' ), __( 'A free gift or a discount at higher totals, on the same bar.', 'amount-left-free-shipping-woocommerce' ) ),
	array( __( 'Products that close the gap', 'amount-left-free-shipping-woocommerce' ), __( '"Add this to get free shipping", picked from your best sellers.', 'amount-left-free-shipping-woocommerce' ) ),
	array( __( 'Reports', 'amount-left-free-shipping-woocommerce' ), __( 'Carts that saw the bar, carts that crossed the goal, and order value before and after.', 'amount-left-free-shipping-woocommerce' ) ),
	array( __( 'Amounts by shipping method and shipping class', 'amount-left-free-shipping-woocommerce' ), __( 'For example a higher amount when the cart has bulky items.', 'amount-left-free-shipping-woocommerce' ) ),
	array( __( 'Currency switchers', 'amount-left-free-shipping-woocommerce' ), __( 'Your own amounts converted by WooCommerce Currency Switcher (WOOCS).', 'amount-left-free-shipping-woocommerce' ) ),
	array( __( 'PW WooCommerce Exclude Free Shipping', 'amount-left-free-shipping-woocommerce' ), __( 'The bar follows products that plugin excludes from free shipping.', 'amount-left-free-shipping-woocommerce' ) ),
);

Alg_WC_Left_To_Free_Shipping_Admin::card_open( __( 'In Pro', 'amount-left-free-shipping-woocommerce' ), array( 'id' => 'alfs-pro-list' ) );
foreach ( $alfs_rows as $alfs_row ) {
	echo '<div class="row"><div><p class="row-title">' . esc_html( $alfs_row[0] ) . '</p><p class="row-meta">' . esc_html( $alfs_row[1] ) . '</p></div></div>';
}
Alg_WC_Left_To_Free_Shipping_Admin::card_close( '<span class="hint">' . esc_html__( 'Free keeps every place, message, look, amount and rule you see in this screen.', 'amount-left-free-shipping-woocommerce' ) . '</span>' );
