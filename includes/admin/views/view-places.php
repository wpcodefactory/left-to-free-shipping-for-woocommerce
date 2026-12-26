<?php
/**
 * Amount Left for Free Shipping for WooCommerce - Admin view: Where to show.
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
	__( 'Where to show', 'amount-left-free-shipping-woocommerce' ),
	__( 'Pick the places shoppers see the bar', 'amount-left-free-shipping-woocommerce' ),
	__( 'Each change saves right away. The preview shows your own cart and checkout with a tag on every place the bar can go.', 'amount-left-free-shipping-woocommerce' )
);

/**
 * One place row: title, hint, a place picker (optional) and the On / Off switch.
 *
 * @param Alg_WC_Left_To_Free_Shipping_Admin $admin    Admin screen.
 * @param string                             $title    Title.
 * @param string                             $hint     Hint.
 * @param string                             $switch   Switch key.
 * @param string                             $position Position key or ''.
 * @param array                              $choices  Position choices.
 * @param string                             $control  Position control (select or seg).
 * @param string                             $block    Block name when the store uses that WooCommerce block (no place to pick then), or ''.
 */
$alfs_place_row = function ( $admin, $title, $hint, $switch, $position = '', $choices = array(), $control = 'select', $block = '' ) {
	if ( ! $admin->has( $switch ) ) {
		return;
	}
	$title_id = Alg_WC_Left_To_Free_Shipping_Admin::uid( 'alfs-place' );
	$controls = '';
	if ( '' !== $block ) {
		$controls .= Alg_WC_Left_To_Free_Shipping_Admin::chip( $block, 'info' );
	} elseif ( '' !== $position && $admin->has( $position ) ) {
		$controls .= $admin->control( $position, array(
			'control'    => $control,
			'choices'    => ( ! empty( $choices ) ? $choices : null ),
			/* translators: %s: Place name, for example "Cart". */
			'aria_label' => sprintf( __( 'Where in: %s', 'amount-left-free-shipping-woocommerce' ), $title ),
		) );
	}
	$controls .= $admin->control( $switch, array( 'labelledby' => $title_id, 'describedby' => ( '' !== $hint ? $title_id . '-h' : '' ) ) );
	$admin->row( $title, $hint, $controls, $title_id );
};

$alfs_block = array();
foreach ( array( 'cart', 'mini_cart', 'checkout' ) as $alfs_place ) {
	$alfs_block[ $alfs_place ] = $admin->uses_block( $alfs_place );
}
$alfs_pages = array();
if ( class_exists( 'Alg_WC_Left_To_Free_Shipping_Places_Preview' ) ) {
	foreach ( array(
		'cart'     => __( 'Cart', 'amount-left-free-shipping-woocommerce' ),
		'checkout' => __( 'Checkout', 'amount-left-free-shipping-woocommerce' ),
	) as $alfs_page => $alfs_label ) {
		$alfs_url = Alg_WC_Left_To_Free_Shipping_Places_Preview::url( $alfs_page );
		if ( '' !== $alfs_url ) {
			$alfs_pages[ $alfs_page ] = array( $alfs_label, $alfs_url );
		}
	}
}
?>
<div class="grid places-grid">
	<div class="stack">
		<?php
		$admin->form_open( 'places' );

		Alg_WC_Left_To_Free_Shipping_Admin::card_open( __( 'In the cart and at checkout', 'amount-left-free-shipping-woocommerce' ), array( 'id' => 'alfs-places-main' ) );
		$alfs_place_row( $admin, __( 'Cart', 'amount-left-free-shipping-woocommerce' ),
			( $alfs_block['cart'] ? __( 'Your cart page uses the Cart block: the bar shows in its order summary.', 'amount-left-free-shipping-woocommerce' ) : __( 'Pick a place here, or click a tag in the preview.', 'amount-left-free-shipping-woocommerce' ) ),
			'info_enabled_cart', 'info_position_cart', $admin->position_choice_groups( 'cart' ), 'select',
			( $alfs_block['cart'] ? __( 'Cart block', 'amount-left-free-shipping-woocommerce' ) : '' ) );
		echo '<p class="place-warn" data-alfs-pv-warn="cart" role="status" hidden></p>';
		$alfs_place_row( $admin, __( 'Mini cart', 'amount-left-free-shipping-woocommerce' ),
			( $alfs_block['mini_cart'] ? __( 'Your theme uses the Mini-Cart block: the bar shows at the bottom of the drawer, above the buttons.', 'amount-left-free-shipping-woocommerce' ) : __( 'The cart that opens from the header.', 'amount-left-free-shipping-woocommerce' ) ),
			'info_enabled_mini_cart', 'info_position_mini_cart', $admin->position_choice_groups( 'mini_cart' ), 'select',
			( $alfs_block['mini_cart'] ? __( 'Mini-Cart block', 'amount-left-free-shipping-woocommerce' ) : '' ) );
		$alfs_place_row( $admin, __( 'Checkout', 'amount-left-free-shipping-woocommerce' ),
			( $alfs_block['checkout'] ? __( 'Your checkout page uses the Checkout block: the bar shows in its order summary.', 'amount-left-free-shipping-woocommerce' ) : __( 'Pick a place here, or click a tag in the preview.', 'amount-left-free-shipping-woocommerce' ) ),
			'info_enabled_checkout', 'info_position_checkout', $admin->position_choice_groups( 'checkout' ), 'select',
			( $alfs_block['checkout'] ? __( 'Checkout block', 'amount-left-free-shipping-woocommerce' ) : '' ) );
		echo '<p class="place-warn" data-alfs-pv-warn="checkout" role="status" hidden></p>';
		if ( $admin->has( 'info_enabled_product' ) ) {
			$alfs_place_row( $admin, __( 'Product pages', 'amount-left-free-shipping-woocommerce' ), __( 'Next to the Add to cart button.', 'amount-left-free-shipping-woocommerce' ), 'info_enabled_product', 'info_position_product' );
		}
		$alfs_place_row( $admin, __( 'After "Added to cart"', 'amount-left-free-shipping-woocommerce' ), __( 'Adds one line to WooCommerce\'s "added to your cart" message.', 'amount-left-free-shipping-woocommerce' ), 'info_enabled_add_to_cart', 'info_position_add_to_cart', $admin->position_choices( 'add_to_cart' ) );
		Alg_WC_Left_To_Free_Shipping_Admin::card_close();

		Alg_WC_Left_To_Free_Shipping_Admin::card_open( __( 'On every page', 'amount-left-free-shipping-woocommerce' ), array( 'id' => 'alfs-places-site' ) );
		$alfs_place_row( $admin, __( 'Sticky bar', 'amount-left-free-shipping-woocommerce' ), __( 'A bar fixed to the top or bottom of every page.', 'amount-left-free-shipping-woocommerce' ), 'info_enabled_store_notice', 'info_position_store_notice', $admin->position_choices( 'store_notice' ), 'seg' );
		$alfs_place_row( $admin, __( 'Shop notice', 'amount-left-free-shipping-woocommerce' ), __( 'A WooCommerce notice at the top of shop pages.', 'amount-left-free-shipping-woocommerce' ), 'default_notice_enabled' );
		$admin->field( 'default_notice_type', array(
			'label'   => __( 'Shop notice style', 'amount-left-free-shipping-woocommerce' ),
			'hint'    => __( 'Uses your theme\'s look for WooCommerce messages.', 'amount-left-free-shipping-woocommerce' ),
			'choices' => array(
				'notice'  => __( 'Information', 'amount-left-free-shipping-woocommerce' ),
				'success' => __( 'Success', 'amount-left-free-shipping-woocommerce' ),
				'error'   => __( 'Error', 'amount-left-free-shipping-woocommerce' ),
			),
		) );
		$admin->field( 'default_notice_display_by_function', array(
			'label'   => __( 'Show the shop notice on', 'amount-left-free-shipping-woocommerce' ),
			'hint'    => __( 'Nothing ticked: every page.', 'amount-left-free-shipping-woocommerce' ),
			'control' => 'checks',
			'choices' => array(
				'is_shop'             => __( 'Shop page', 'amount-left-free-shipping-woocommerce' ),
				'is_product_category' => __( 'Category pages', 'amount-left-free-shipping-woocommerce' ),
				'is_product_tag'      => __( 'Tag pages', 'amount-left-free-shipping-woocommerce' ),
				'is_product'          => __( 'Product pages', 'amount-left-free-shipping-woocommerce' ),
				'is_cart'             => __( 'Cart', 'amount-left-free-shipping-woocommerce' ),
				'is_checkout'         => __( 'Checkout', 'amount-left-free-shipping-woocommerce' ),
				'is_account_page'     => __( 'My account', 'amount-left-free-shipping-woocommerce' ),
				'is_wc_endpoint_url'  => __( 'Order and account sub-pages', 'amount-left-free-shipping-woocommerce' ),
			),
		) );
		Alg_WC_Left_To_Free_Shipping_Admin::card_close();

		Alg_WC_Left_To_Free_Shipping_Admin::card_open( __( 'Anywhere else', 'amount-left-free-shipping-woocommerce' ), array( 'id' => 'alfs-places-else' ) );
		$alfs_code = '[alg_wc_left_to_free_shipping]';
		$admin->row(
			__( 'Shortcode', 'amount-left-free-shipping-woocommerce' ),
			__( 'Paste it into a page, a Shortcode block or a page builder. It shows your cart text.', 'amount-left-free-shipping-woocommerce' ),
			'<code class="ph code" id="alfs-shortcode">' . esc_html( $alfs_code ) . '</code>' .
			Alg_WC_Left_To_Free_Shipping_Admin::get_button( __( 'Copy', 'amount-left-free-shipping-woocommerce' ), array(
				'size'  => 'sm',
				'attrs' => array(
					'data-alfs-copy' => $alfs_code,
					'aria-label'     => __( 'Copy the shortcode', 'amount-left-free-shipping-woocommerce' ),
				),
			) )
		);
		$admin->row(
			__( 'Widget', 'amount-left-free-shipping-woocommerce' ),
			__( 'In Appearance, Widgets, add "Amount Left for Free Shipping" to a sidebar or footer.', 'amount-left-free-shipping-woocommerce' ),
			( current_theme_supports( 'widgets' ) ? Alg_WC_Left_To_Free_Shipping_Admin::get_button( __( 'Open widgets', 'amount-left-free-shipping-woocommerce' ), array( 'href' => admin_url( 'widgets.php' ), 'size' => 'sm' ) ) : '' )
		);
		/**
		 * Where to show page, after the built-in places (extra places of other modules).
		 *
		 * @since 3.0.0
		 */
		do_action( 'alg_wc_alfs_admin_places_fields', $admin );
		Alg_WC_Left_To_Free_Shipping_Admin::card_close();

		$admin->form_close();

		if ( ! $settings->is_pro() ) {
			// Free: Pro product picks as a disabled field in a Pro section.
			Alg_WC_Left_To_Free_Shipping_Admin::card_open( __( 'Product picks', 'amount-left-free-shipping-woocommerce' ), array( 'id' => 'alfs-places-picks-pro', 'pro' => true ) );
			$admin->pro_field( __( 'Show product picks', 'amount-left-free-shipping-woocommerce' ), __( '"Add one of these to get free shipping" under the bar in the cart, picked from your best sellers.', 'amount-left-free-shipping-woocommerce' ) );
			Alg_WC_Left_To_Free_Shipping_Admin::card_close();
		}
		?>
	</div>

	<?php if ( ! empty( $alfs_pages ) ) : ?>
	<div class="stack pv-side">
		<?php
		Alg_WC_Left_To_Free_Shipping_Admin::card_open( __( 'On your store', 'amount-left-free-shipping-woocommerce' ), array( 'id' => 'alfs-places-preview' ) );
		echo '<div class="card-body pv stack" data-alfs-pv';
		foreach ( $alfs_pages as $alfs_page => $alfs_data ) {
			echo ' data-src-' . esc_attr( $alfs_page ) . '="' . esc_url( $alfs_data[1] ) . '" data-block-' . esc_attr( $alfs_page ) . '="' . ( $alfs_block[ $alfs_page ] ? '1' : '0' ) . '"';
		}
		echo '>';
		if ( count( $alfs_pages ) > 1 ) {
			echo '<fieldset class="seg" aria-label="' . esc_attr__( 'Page to show', 'amount-left-free-shipping-woocommerce' ) . '">';
			$alfs_first = true;
			foreach ( $alfs_pages as $alfs_page => $alfs_data ) {
				echo '<label><input type="radio" name="alfs-pv-page" value="' . esc_attr( $alfs_page ) . '"' . checked( $alfs_first, true, false ) . '><span>' . esc_html( $alfs_data[0] ) . '</span></label>';
				$alfs_first = false;
			}
			echo '</fieldset>';
		}
		echo '<div class="pv-wrap"><iframe class="pv-frame" title="' . esc_attr__( 'Your store page with a tag on every place the bar can go', 'amount-left-free-shipping-woocommerce' ) . '"></iframe>' .
			'<div class="pv-status" data-alfs-pv-status role="status">' . esc_html__( 'Loading your cart page', 'amount-left-free-shipping-woocommerce' ) . '</div></div>';
		echo '<p class="hint pv-note" data-alfs-pv-note aria-live="polite"></p>';
		echo '</div>';
		$alfs_first_page = reset( $alfs_pages );
		Alg_WC_Left_To_Free_Shipping_Admin::card_close(
			'<span class="hint">' . esc_html__( 'Only you see the tags. With an empty cart, the preview puts one product from your shop in it and takes it out again.', 'amount-left-free-shipping-woocommerce' ) . '</span>' .
			Alg_WC_Left_To_Free_Shipping_Admin::get_button( __( 'Open full size', 'amount-left-free-shipping-woocommerce' ), array(
				'size'  => 'sm',
				'href'  => $alfs_first_page[1],
				'attrs' => array(
					'target'            => '_blank',
					'rel'               => 'noopener',
					'data-alfs-pv-open' => '1',
				),
			) )
		);
		?>
	</div>
	<?php endif; ?>
</div>
