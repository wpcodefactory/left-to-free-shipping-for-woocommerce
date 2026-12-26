<?php
/**
 * Amount Left for Free Shipping for WooCommerce - Admin view: Messages.
 *
 * @version 3.0.4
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
	__( 'Messages', 'amount-left-free-shipping-woocommerce' ),
	__( 'What the bar says', 'amount-left-free-shipping-woocommerce' ),
	__( 'Click a tag to add an amount. Texts save when you leave the field. Leave a text empty to show nothing in that case.', 'amount-left-free-shipping-woocommerce' ),
	'alg_wc_alfs_admin_messages_actions'
);

$alfs_goal = $admin->sample_goal();
$alfs_text = array(
	'full'  => true,
	'chips' => true,
	'rows'  => 2,
);
?>
<div class="grid">
	<div class="stack">
		<?php
		$admin->form_open( 'messages' );

		Alg_WC_Left_To_Free_Shipping_Admin::card_open( __( 'Below the goal', 'amount-left-free-shipping-woocommerce' ), array( 'id' => 'alfs-msg-below' ) );
		echo '<p class="card-intro hint">' . esc_html__( 'The text in each place while the cart is under the free shipping amount.', 'amount-left-free-shipping-woocommerce' ) . '</p>';
		$admin->field( 'info_content_cart', array_merge( $alfs_text, array( 'label' => __( 'Cart', 'amount-left-free-shipping-woocommerce' ) ) ) );
		$admin->field( 'info_content_mini_cart', array_merge( $alfs_text, array( 'label' => __( 'Mini cart', 'amount-left-free-shipping-woocommerce' ) ) ) );
		$admin->field( 'info_content_checkout', array_merge( $alfs_text, array( 'label' => __( 'Checkout', 'amount-left-free-shipping-woocommerce' ) ) ) );
		$admin->field( 'info_content_store_notice', array_merge( $alfs_text, array( 'label' => __( 'Sticky bar', 'amount-left-free-shipping-woocommerce' ) ) ) );
		$admin->field( 'info_content_add_to_cart', array_merge( $alfs_text, array( 'label' => __( 'After "Added to cart"', 'amount-left-free-shipping-woocommerce' ) ) ) );
		$admin->field( 'default_notice_content', array_merge( $alfs_text, array( 'label' => __( 'Shop notice', 'amount-left-free-shipping-woocommerce' ) ) ) );
		Alg_WC_Left_To_Free_Shipping_Admin::card_close();

		Alg_WC_Left_To_Free_Shipping_Admin::card_open( __( 'Other moments', 'amount-left-free-shipping-woocommerce' ), array( 'id' => 'alfs-msg-other' ) );
		if ( $admin->has( 'info_content_almost' ) ) {
			$alfs_pct = (string) $settings->get( 'almost_percent' );
			$admin->field( 'info_content_almost', array_merge( $alfs_text, array(
				/* translators: %s: Percent. */
				'label'       => sprintf( __( 'Almost there (within %s%% of the goal)', 'amount-left-free-shipping-woocommerce' ), $alfs_pct ),
				'hint'        => __( 'Empty: the text of the place is used.', 'amount-left-free-shipping-woocommerce' ),
				/* translators: %s: Placeholder tag for the amount left. */
				'placeholder' => sprintf( __( 'For example: Only %s to go for free shipping!', 'amount-left-free-shipping-woocommerce' ), '%amount_left_for_free_shipping%' ),
			) ) );
			$admin->field( 'almost_percent', array(
				'label' => __( 'Almost there starts within', 'amount-left-free-shipping-woocommerce' ),
				'hint'  => __( 'Percent of the free shipping amount.', 'amount-left-free-shipping-woocommerce' ),
				'width' => '120px',
				'min'   => 1,
				'step'  => 1,
			) );
		}
		$admin->field( 'info_content_reached', array_merge( $alfs_text, array(
			'label' => __( 'Free shipping reached', 'amount-left-free-shipping-woocommerce' ),
			'chips' => false,
		) ) );
		$admin->field( 'custom_empty_cart', array(
			'label' => __( 'Own text when the cart is empty', 'amount-left-free-shipping-woocommerce' ),
			'hint'  => __( 'Off: the text of the place is used.', 'amount-left-free-shipping-woocommerce' ),
		) );
		$admin->field( 'info_content_empty_cart', array_merge( $alfs_text, array(
			'label'       => __( 'Empty cart', 'amount-left-free-shipping-woocommerce' ),
			/* translators: %s: Placeholder tag for the free shipping amount. */
			'placeholder' => sprintf( __( 'For example: Free shipping on orders over %s', 'amount-left-free-shipping-woocommerce' ), '%free_shipping_min_amount%' ),
		) ) );
		if ( $admin->has( 'info_content_no_free_shipping' ) ) {
			echo '<div id="alfs-no-free"></div>';
			$admin->field( 'info_content_no_free_shipping', array_merge( $alfs_text, array(
				'label'       => __( 'No free shipping to the shopper\'s country', 'amount-left-free-shipping-woocommerce' ),
				'hint'        => __( 'For shoppers whose shipping zone has nothing free.', 'amount-left-free-shipping-woocommerce' ),
				'placeholder' => __( 'Leave empty to hide the bar', 'amount-left-free-shipping-woocommerce' ),
				'chips'       => false,
			) ) );
		}
		// Only for stores with a Free shipping method that needs "a coupon and a minimum amount" (or a text saved before).
		$alfs_needs_coupon = ( false !== get_option( 'alg_wc_left_to_free_shipping_info_content_coupon_needed', false ) );
		if ( ! $alfs_needs_coupon && class_exists( 'WC_Shipping_Zones' ) ) {
			$alfs_zones   = WC_Shipping_Zones::get_zones();
			$alfs_zones[] = array( 'shipping_methods' => WC_Shipping_Zones::get_zone( 0 )->get_shipping_methods( true ) );
			foreach ( $alfs_zones as $alfs_zone ) {
				foreach ( ( isset( $alfs_zone['shipping_methods'] ) ? $alfs_zone['shipping_methods'] : array() ) as $alfs_method ) {
					if ( 'free_shipping' === $alfs_method->id && 'yes' === $alfs_method->enabled && 'both' === $alfs_method->requires ) {
						$alfs_needs_coupon = true;
						break 2;
					}
				}
			}
		}
		if ( $alfs_needs_coupon && $admin->has( 'info_content_coupon_needed' ) ) {
			$admin->field( 'info_content_coupon_needed', array_merge( $alfs_text, array(
				'label'       => __( 'Free shipping needs a coupon too', 'amount-left-free-shipping-woocommerce' ),
				'hint'        => __( 'For shoppers who reached the amount but have not applied a free shipping coupon yet.', 'amount-left-free-shipping-woocommerce' ),
				'placeholder' => __( 'Leave empty to hide the bar', 'amount-left-free-shipping-woocommerce' ),
				'chips'       => false,
			) ) );
		}
		Alg_WC_Left_To_Free_Shipping_Admin::card_close();

		// Save bar for both cards: it stays in view while the page scrolls.
		$alfs_save_bar = '<span class="hint">' . esc_html__( 'Texts may use HTML and shortcodes. With WPML or Polylang, translate them there.', 'amount-left-free-shipping-woocommerce' ) . '</span>' .
			Alg_WC_Left_To_Free_Shipping_Admin::get_button( __( 'Save messages', 'amount-left-free-shipping-woocommerce' ), array(
				'kind'  => 'primary',
				'size'  => 'sm',
				'type'  => 'submit',
				'attrs' => array( 'data-alfs-save-all' => '1' ),
			) );
		echo '<div class="card-foot save-bar">' . $alfs_save_bar . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_button() escapes.

		$admin->form_close();

		if ( ! $settings->is_pro() ) {
			// Free: Pro goals as disabled fields in a Pro section.
			Alg_WC_Left_To_Free_Shipping_Admin::card_open( __( 'Goals after free shipping', 'amount-left-free-shipping-woocommerce' ), array( 'id' => 'alfs-msg-goals-pro', 'pro' => true ) );
			$admin->pro_field( __( 'Free gift at a higher total', 'amount-left-free-shipping-woocommerce' ), __( 'Added to the cart automatically once the total gets there.', 'amount-left-free-shipping-woocommerce' ) );
			$admin->pro_field( __( 'Discount at a higher total', 'amount-left-free-shipping-woocommerce' ), __( 'For example 10% off, on the same bar after free shipping.', 'amount-left-free-shipping-woocommerce' ) );
			Alg_WC_Left_To_Free_Shipping_Admin::card_close();
		}
		?>
	</div>

	<div class="stack">
		<?php
		Alg_WC_Left_To_Free_Shipping_Admin::card_open( __( 'Preview', 'amount-left-free-shipping-woocommerce' ), array( 'id' => 'alfs-msg-preview' ) );
		$alfs_total  = round( $alfs_goal * 0.6, 2 );
		$alfs_close  = round( $alfs_goal * 0.92, 2 );
		$alfs_cases  = array(
			array( 'info_content_cart', $alfs_total, __( 'Cart below the goal', 'amount-left-free-shipping-woocommerce' ) ),
			array( 'info_content_almost', $alfs_close, __( 'Almost there', 'amount-left-free-shipping-woocommerce' ) ),
			array( 'info_content_reached', $alfs_goal, __( 'Free shipping reached', 'amount-left-free-shipping-woocommerce' ) ),
		);
		echo '<div class="card-body sf stack" style="' . esc_attr( $admin->preview_bar_style() ) . '" data-alfs-goal="' . esc_attr( $alfs_goal ) . '" data-alfs-pb-state="' . esc_attr( 'yes' === $settings->get( 'progressbar_enabled' ) ? 'yes' : 'no' ) . '">';
		foreach ( $alfs_cases as $alfs_case ) {
			if ( ! $admin->has( $alfs_case[0] ) ) {
				continue;
			}
			$alfs_msg = (string) $settings->get( $alfs_case[0] );
			if ( 'info_content_almost' === $alfs_case[0] && '' === $alfs_msg ) {
				$alfs_msg = (string) $settings->get( 'info_content_cart' );
			}
			echo '<div class="preview-case"><div class="eyebrow">' . esc_html( $alfs_case[2] ) . '</div>';
			echo '<div class="fsb' . ( 'info_content_reached' === $alfs_case[0] ? ' reached' : '' ) . '" data-alfs-preview="' . esc_attr( $alfs_case[0] ) . '" data-alfs-total="' . esc_attr( $alfs_case[1] ) . '">';
			echo wp_kses_post( $admin->render_message( $alfs_msg, $alfs_case[1], $alfs_goal ) );
			echo '</div></div>';
		}
		echo '</div>';
		Alg_WC_Left_To_Free_Shipping_Admin::card_close(
			'<span class="hint">' . sprintf(
				/* translators: %s: Free shipping amount. */
				esc_html__( 'Sample cart with free shipping from %s.', 'amount-left-free-shipping-woocommerce' ),
				( function_exists( 'wc_price' ) ? wp_kses_post( wc_price( $alfs_goal ) ) : esc_html( $alfs_goal ) )
			) . '</span>'
		);
		?>
	</div>
</div>
