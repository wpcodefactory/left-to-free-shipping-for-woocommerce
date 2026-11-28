<?php
/**
 * Amount Left for Free Shipping for WooCommerce - Admin view: Design.
 *
 * Looks and their colours come from the design module (`alg_wc_alfs_admin_design_fields`); this page adds the settings
 * of the plain look (progress bar, sticky bar, text in the cart and at checkout) that stores have used so far.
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
	__( 'Design', 'amount-left-free-shipping-woocommerce' ),
	__( 'How the bar looks', 'amount-left-free-shipping-woocommerce' ),
	__( 'Pick a look; it takes your theme\'s font. Colours are checked for easy reading.', 'amount-left-free-shipping-woocommerce' )
);

$alfs_goal  = $admin->sample_goal();
$alfs_total = round( $alfs_goal * 0.6, 2 );
$alfs_msg   = str_replace( '%progress_bar%', '', (string) $settings->get( 'info_content_cart' ) );
// Some settings below belong to the Plain look only; they show when Plain is picked (the look picker switches them).
$alfs_look   = ( class_exists( 'Alg_WC_Left_To_Free_Shipping_Design' ) ? Alg_WC_Left_To_Free_Shipping_Design::get_preset() : '' );
$alfs_plain  = ( '' === $alfs_look );
$alfs_only   = function ( $look ) use ( $alfs_plain ) {
	return array(
		'row_attrs' => array( 'data-alfs-look-only' => $look ),
		'hidden'    => ( 'plain' === $look ? ! $alfs_plain : $alfs_plain ),
	);
};
$alfs_sticky = '--alfs-sn-bg:' . $settings->get( 'info_back_color_store_notice' ) . ';--alfs-sn-fg:' . $settings->get( 'info_text_color_store_notice' ) .
	';--alfs-sn-size:' . (int) $settings->get( 'info_font_size_store_notice' ) . 'px;--alfs-sn-weight:' . (int) $settings->get( 'info_font_weight_store_notice' ) .
	';--alfs-sn-align:' . $settings->get( 'info_text_align_store_notice' );
?>
<div class="grid">
	<div class="stack">
		<?php
		/**
		 * Design page: the look picker, its colours and other design fields of other modules.
		 *
		 * @since 3.0.0
		 */
		do_action( 'alg_wc_alfs_admin_design_fields' );

		$admin->form_open( 'design' );

		Alg_WC_Left_To_Free_Shipping_Admin::card_open( __( 'Progress bar', 'amount-left-free-shipping-woocommerce' ), array(
			'id'     => 'alfs-design-progress',
			'attrs'  => array( 'data-alfs-look-only' => 'plain' ),
			'hidden' => ! $alfs_plain,
		) );
		echo '<p class="card-intro hint">' . esc_html__( 'For the Plain look: the bar shows where a message has the "progress bar" tag.', 'amount-left-free-shipping-woocommerce' ) . '</p>';
		$admin->field( 'progressbar_enabled', array( 'label' => __( 'Show the progress bar', 'amount-left-free-shipping-woocommerce' ) ) );
		$admin->field( 'progressbar_foreground_color', array( 'label' => __( 'Bar colour', 'amount-left-free-shipping-woocommerce' ) ) );
		$admin->field( 'progressbar_background_color', array( 'label' => __( 'Track colour', 'amount-left-free-shipping-woocommerce' ) ) );
		$admin->field( 'progressbar_height', array(
			'label' => __( 'Height in pixels', 'amount-left-free-shipping-woocommerce' ),
			'width' => '120px',
			'min'   => 1,
			'step'  => 1,
		) );
		$admin->field( 'progressbar_animation_enabled', array( 'label' => __( 'Animate the bar', 'amount-left-free-shipping-woocommerce' ) ) );
		Alg_WC_Left_To_Free_Shipping_Admin::card_close();

		Alg_WC_Left_To_Free_Shipping_Admin::card_open( __( 'Sticky bar', 'amount-left-free-shipping-woocommerce' ), array( 'id' => 'alfs-design-sticky' ) );
		echo '<p class="card-intro hint" data-alfs-look-only="plain"' . ( $alfs_plain ? '' : ' hidden' ) . '>' . esc_html__( 'For the Plain look of the sticky bar.', 'amount-left-free-shipping-woocommerce' ) . '</p>';
		echo '<p class="card-intro hint" data-alfs-look-only="styled"' . ( $alfs_plain ? ' hidden' : '' ) . '>' . esc_html__( 'The look above sets the colours of the sticky bar. These settings apply to every look.', 'amount-left-free-shipping-woocommerce' ) . '</p>';
		$admin->field( 'info_back_color_store_notice', array( 'label' => __( 'Background', 'amount-left-free-shipping-woocommerce' ) ) + $alfs_only( 'plain' ) );
		$admin->field( 'info_text_color_store_notice', array( 'label' => __( 'Text colour', 'amount-left-free-shipping-woocommerce' ) ) + $alfs_only( 'plain' ) );
		$admin->field( 'info_font_size_store_notice', array(
			'label' => __( 'Text size in pixels', 'amount-left-free-shipping-woocommerce' ),
			'width' => '120px',
			'min'   => 1,
			'step'  => 1,
		) );
		$admin->field( 'info_font_weight_store_notice', array(
			'label'   => __( 'Text weight', 'amount-left-free-shipping-woocommerce' ),
			'control' => 'select',
			'choices' => array(
				'300' => __( 'Light', 'amount-left-free-shipping-woocommerce' ),
				'400' => __( 'Normal', 'amount-left-free-shipping-woocommerce' ),
				'500' => __( 'Medium', 'amount-left-free-shipping-woocommerce' ),
				'600' => __( 'Semi bold', 'amount-left-free-shipping-woocommerce' ),
				'700' => __( 'Bold', 'amount-left-free-shipping-woocommerce' ),
			),
			'custom_label' => __( 'Your own weight', 'amount-left-free-shipping-woocommerce' ),
		) + $alfs_only( 'plain' ) );
		$admin->field( 'info_text_align_store_notice', array(
			'label'   => __( 'Text alignment', 'amount-left-free-shipping-woocommerce' ),
			'choices' => array(
				'left'    => __( 'Left', 'amount-left-free-shipping-woocommerce' ),
				'center'  => __( 'Centre', 'amount-left-free-shipping-woocommerce' ),
				'right'   => __( 'Right', 'amount-left-free-shipping-woocommerce' ),
				'justify' => __( 'Full width', 'amount-left-free-shipping-woocommerce' ),
			),
		) + $alfs_only( 'plain' ) );
		$admin->field( 'info_padding_store_notice', array(
			'label' => __( 'Space around the text', 'amount-left-free-shipping-woocommerce' ),
			'hint'  => __( 'Top and bottom, then left and right, for example 16px 23px.', 'amount-left-free-shipping-woocommerce' ),
			'width' => '160px',
		) + $alfs_only( 'plain' ) );
		$admin->field( 'info_animate_store_notice', array( 'label' => __( 'Slide in when the page opens', 'amount-left-free-shipping-woocommerce' ) ) );
		$admin->field( 'info_store_notice_hide', array(
			'label' => __( 'Hide after (milliseconds)', 'amount-left-free-shipping-woocommerce' ),
			'hint'  => __( '0 keeps the sticky bar on screen. 5000 is five seconds.', 'amount-left-free-shipping-woocommerce' ),
			'width' => '140px',
			'min'   => 0,
			'step'  => 100,
		) );
		Alg_WC_Left_To_Free_Shipping_Admin::card_close();

		Alg_WC_Left_To_Free_Shipping_Admin::card_open( __( 'Text in the cart and at checkout', 'amount-left-free-shipping-woocommerce' ), array( 'id' => 'alfs-design-text' ) );
		echo '<p class="card-intro hint" data-alfs-look-only="plain"' . ( $alfs_plain ? '' : ' hidden' ) . '>' . esc_html__( 'Your own colour and size for the text in the classic cart and checkout.', 'amount-left-free-shipping-woocommerce' ) . '</p>';
		echo '<p class="card-intro hint" data-alfs-look-only="styled"' . ( $alfs_plain ? ' hidden' : '' ) . '>' . esc_html__( 'Your own text size in the classic cart and checkout. The look above sets the colours.', 'amount-left-free-shipping-woocommerce' ) . '</p>';
		$admin->field( 'cart_custom_style_enabled', array( 'label' => __( 'Own style in the cart', 'amount-left-free-shipping-woocommerce' ) ) );
		$admin->field( 'cart_custom_color', array( 'label' => __( 'Cart text colour', 'amount-left-free-shipping-woocommerce' ) ) + $alfs_only( 'plain' ) );
		$admin->field( 'cart_font_size', array(
			'label' => __( 'Cart text size in pixels', 'amount-left-free-shipping-woocommerce' ),
			'width' => '120px',
			'min'   => 1,
			'step'  => 1,
		) );
		$admin->field( 'checkout_custom_style_enabled', array( 'label' => __( 'Own style at checkout', 'amount-left-free-shipping-woocommerce' ) ) );
		$admin->field( 'checkout_custom_color', array( 'label' => __( 'Checkout text colour', 'amount-left-free-shipping-woocommerce' ) ) + $alfs_only( 'plain' ) );
		$admin->field( 'checkout_font_size', array(
			'label' => __( 'Checkout text size in pixels', 'amount-left-free-shipping-woocommerce' ),
			'width' => '120px',
			'min'   => 1,
			'step'  => 1,
		) );
		Alg_WC_Left_To_Free_Shipping_Admin::card_close();

		$admin->form_close();
		?>
	</div>

	<div class="stack">
		<?php
		Alg_WC_Left_To_Free_Shipping_Admin::card_open( __( 'Preview', 'amount-left-free-shipping-woocommerce' ), array( 'id' => 'alfs-design-preview' ) );

		// The chosen look (Line, Pill, Minimal, Text only): your cart text in it, and the sticky bar in it.
		$alfs_msg_html = $admin->render_message( $alfs_msg, $alfs_total, $alfs_goal );
		$alfs_percent  = ( $alfs_goal > 0 ? $alfs_total / $alfs_goal * 100 : 0 );
		$alfs_looks    = ( class_exists( 'Alg_WC_Left_To_Free_Shipping_Design' ) ? array_diff( array_keys( Alg_WC_Left_To_Free_Shipping_Design::get_presets() ), array( '' ) ) : array() );
		$alfs_sticky_html = $admin->render_message( str_replace( '%progress_bar%', '', (string) $settings->get( 'info_content_store_notice' ) ), $alfs_total, $alfs_goal );
		echo '<div class="card-body sf stack" data-alfs-look-only="styled" data-alfs-look-preview' . ( $alfs_plain ? ' hidden' : '' ) . '>';
		echo '<div class="cart-mock"><div class="cart-line"><span>' . esc_html__( 'Sample product', 'amount-left-free-shipping-woocommerce' ) . '</span><span>' . wp_kses_post( function_exists( 'wc_price' ) ? wc_price( $alfs_total ) : $alfs_total ) . '</span></div>';
		echo '<div class="cart-line"><span>' . esc_html__( 'Subtotal', 'amount-left-free-shipping-woocommerce' ) . '</span><span>' . wp_kses_post( function_exists( 'wc_price' ) ? wc_price( $alfs_total ) : $alfs_total ) . '</span></div>';
		foreach ( $alfs_looks as $alfs_key ) {
			echo '<div class="look-bar" data-alfs-look-show="' . esc_attr( $alfs_key ) . '"' . ( $alfs_key === $alfs_look ? '' : ' hidden' ) . '>' .
				wp_kses_post( Alg_WC_Left_To_Free_Shipping_Design::render_preview( $alfs_key, array( 'message' => $alfs_msg_html, 'percent' => $alfs_percent ) ) ) . '</div>';
		}
		echo '</div>';
		echo '<div class="eyebrow">' . esc_html__( 'Sticky bar', 'amount-left-free-shipping-woocommerce' ) . '</div>';
		echo '<div class="look-sticky" style="' . esc_attr( '--alfs-sn-size:' . (int) $settings->get( 'info_font_size_store_notice' ) . 'px' ) . '">';
		foreach ( $alfs_looks as $alfs_key ) {
			echo '<div data-alfs-look-show="' . esc_attr( $alfs_key ) . '"' . ( $alfs_key === $alfs_look ? '' : ' hidden' ) . '>' .
				wp_kses_post( Alg_WC_Left_To_Free_Shipping_Design::render_preview( $alfs_key, array( 'message' => $alfs_sticky_html, 'percent' => $alfs_percent, 'location' => 'store_notice' ) ) ) . '</div>';
		}
		echo '</div>';
		echo '<p class="hint">' . esc_html__( 'Your cart text and sticky bar text with a sample cart, in the colours of the Colours card.', 'amount-left-free-shipping-woocommerce' ) . '</p>';
		echo '</div>';

		// The Plain look: the plugin's earlier settings on this page.
		echo '<div class="card-body sf stack" data-alfs-design-preview data-alfs-look-only="plain" style="' . esc_attr( $admin->preview_bar_style() . ';' . $alfs_sticky ) . '"' . ( $alfs_plain ? '' : ' hidden' ) . '>';
		echo '<div class="cart-mock"><div class="cart-line"><span>' . esc_html__( 'Sample product', 'amount-left-free-shipping-woocommerce' ) . '</span><span>' . wp_kses_post( function_exists( 'wc_price' ) ? wc_price( $alfs_total ) : $alfs_total ) . '</span></div>';
		echo '<div class="cart-line"><span>' . esc_html__( 'Subtotal', 'amount-left-free-shipping-woocommerce' ) . '</span><span>' . wp_kses_post( function_exists( 'wc_price' ) ? wc_price( $alfs_total ) : $alfs_total ) . '</span></div>';
		$alfs_pb_on = ( 'yes' === $settings->get( 'progressbar_enabled' ) );
		echo '<div class="preview-text">' . wp_kses_post( $admin->render_message( $alfs_msg, $alfs_total, $alfs_goal ) ) . '</div>';
		echo '<div class="alg-wc-alfs-progress" data-alfs-pb' . ( $alfs_pb_on ? '' : ' hidden' ) . '><div class="alg-wc-alfs-progress-bar" style="width:' . esc_attr( (int) ( $alfs_total / max( 0.01, $alfs_goal ) * 100 ) ) . '%"></div></div></div>';
		echo '<p class="hint" data-alfs-pb-off' . ( $alfs_pb_on ? ' hidden' : '' ) . '>' . esc_html__( 'The progress bar is off, so shoppers see the text only.', 'amount-left-free-shipping-woocommerce' ) . '</p>';
		echo '<div class="eyebrow">' . esc_html__( 'Sticky bar', 'amount-left-free-shipping-woocommerce' ) . '</div>';
		echo '<div class="sticky-mock" data-alfs-sticky-preview>' . wp_kses_post( $admin->render_message( (string) $settings->get( 'info_content_store_notice' ), $alfs_total, $alfs_goal ) ) . '</div>';
		echo '<p class="hint" data-alfs-contrast-out aria-live="polite"></p>';
		echo '</div>';
		Alg_WC_Left_To_Free_Shipping_Admin::card_close();
		?>
	</div>
</div>
