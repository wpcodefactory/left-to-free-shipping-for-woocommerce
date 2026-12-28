<?php
/**
 * Amount Left for Free Shipping for WooCommerce - Admin view: Rules.
 *
 * Counting and hiding rules, a collapsed "More settings" card with every remaining option of the old settings tab (so
 * nothing becomes unreachable), and "Start over".
 *
 * @version 3.0.5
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
	__( 'Rules', 'amount-left-free-shipping-woocommerce' ),
	__( 'When to count and when to hide', 'amount-left-free-shipping-woocommerce' )
);

$alfs_methods = array();
if ( function_exists( 'WC' ) && WC()->shipping() ) {
	foreach ( WC()->shipping()->get_shipping_methods() as $alfs_id => $alfs_method ) {
		$alfs_methods[ $alfs_id ] = $alfs_method->get_method_title();
	}
}
$alfs_methods = $admin->method_choices( $alfs_methods );
?>
<div class="grid">
	<div class="stack">
		<?php
		$admin->form_open( 'rules' );

		Alg_WC_Left_To_Free_Shipping_Admin::card_open( __( 'The bar', 'amount-left-free-shipping-woocommerce' ), array( 'id' => 'alfs-rules-bar' ) );
		$admin->field( 'enabled', array(
			'label' => __( 'Show the bar in your store', 'amount-left-free-shipping-woocommerce' ),
			'hint'  => __( 'Off: nothing from this plugin shows to shoppers, in any place.', 'amount-left-free-shipping-woocommerce' ),
		) );
		Alg_WC_Left_To_Free_Shipping_Admin::card_close();

		Alg_WC_Left_To_Free_Shipping_Admin::card_open( __( 'What counts toward free shipping', 'amount-left-free-shipping-woocommerce' ), array( 'id' => 'alfs-rules-count' ) );
		$admin->field( 'cart_total_method', array(
			'label'   => __( 'Cart total to count', 'amount-left-free-shipping-woocommerce' ),
			'choices' => array(
				'get_displayed_subtotal'  => __( 'Subtotal as shoppers see it', 'amount-left-free-shipping-woocommerce' ),
				'get_cart_contents_total' => __( 'Products after discounts, without tax', 'amount-left-free-shipping-woocommerce' ),
				'get_total'               => __( 'Order total, with shipping and fees', 'amount-left-free-shipping-woocommerce' ),
			),
		) );
		$admin->field( 'include_discounts', array(
			'label' => __( 'Count the price after coupons', 'amount-left-free-shipping-woocommerce' ),
			'hint'  => __( 'Takes coupon discounts off the subtotal. Match your Free shipping method\'s coupon setting. The other two totals already have coupons taken off.', 'amount-left-free-shipping-woocommerce' ),
		) );
		$admin->field( 'exclude_shipping', array(
			'label' => __( 'Leave the shipping cost out', 'amount-left-free-shipping-woocommerce' ),
			'hint'  => __( 'Useful when counting the order total.', 'amount-left-free-shipping-woocommerce' ),
		) );
		$admin->field( 'exclude_shipping_taxes', array( 'label' => __( 'Also leave the shipping tax out', 'amount-left-free-shipping-woocommerce' ) ) );
		$admin->field( 'ignore_virtual_products', array(
			'label' => __( 'Do not count virtual products', 'amount-left-free-shipping-woocommerce' ),
			'hint'  => __( 'Gift cards and downloads do not count, for the bar and for the Free shipping method.', 'amount-left-free-shipping-woocommerce' ),
		) );
		$admin->field( 'alg_wc_left_to_free_check_cart_free_shipping', array(
			'label' => __( 'Treat shipping that costs nothing as free shipping', 'amount-left-free-shipping-woocommerce' ),
			'hint'  => __( 'Shows the "free shipping reached" text when the cart\'s shipping total is 0.', 'amount-left-free-shipping-woocommerce' ),
		) );
		$admin->field( 'check_free_shipping', array(
			'label' => __( 'Look for free shipping without a minimum too', 'amount-left-free-shipping-woocommerce' ),
			'hint'  => __( 'Shows the "free shipping reached" text when the zone also has a Free shipping method with no amount.', 'amount-left-free-shipping-woocommerce' ),
		) );
		$admin->field( 'set_shipping_country_automatically', array(
			'label' => __( 'Guess the country before an address is entered', 'amount-left-free-shipping-woocommerce' ),
			'hint'  => __( 'Uses your first shipping zone, so guests see an amount right away.', 'amount-left-free-shipping-woocommerce' ),
		) );
		Alg_WC_Left_To_Free_Shipping_Admin::card_close();

		Alg_WC_Left_To_Free_Shipping_Admin::card_open( __( 'Hide the bar', 'amount-left-free-shipping-woocommerce' ), array( 'id' => 'alfs-rules-hide' ) );
		$admin->field( 'min_cart_amount', array(
			'label'       => __( 'Until the cart total reaches', 'amount-left-free-shipping-woocommerce' ),
			'hint'        => __( 'Empty or 0: show from the first product.', 'amount-left-free-shipping-woocommerce' ),
			'placeholder' => '0',
			'width'       => '140px',
			'min'         => 0,
		) );
		$admin->field( 'check_virtual', array( 'label' => __( 'When the cart has only virtual products', 'amount-left-free-shipping-woocommerce' ) ) );
		$admin->field( 'alg_wc_left_to_free_hide_by_category', array(
			'label'       => __( 'When the cart has products from', 'amount-left-free-shipping-woocommerce' ),
			'placeholder' => __( 'Pick categories', 'amount-left-free-shipping-woocommerce' ),
			'control'     => 'multiselect',
		) );
		$admin->field( 'alg_wc_left_to_free_hide_by_category_check_children', array( 'label' => __( 'Include their sub-categories', 'amount-left-free-shipping-woocommerce' ) ) );
		$admin->field( 'hide_by_user_role', array(
			'label'       => __( 'For these customer roles', 'amount-left-free-shipping-woocommerce' ),
			'placeholder' => __( 'Pick roles', 'amount-left-free-shipping-woocommerce' ),
		) );
		$admin->field( 'hide_by_disabled_shipping_method', array(
			'label'       => __( 'When these shipping methods are switched off', 'amount-left-free-shipping-woocommerce' ),
			'hint'        => __( 'Nothing ticked: this rule is off.', 'amount-left-free-shipping-woocommerce' ),
			'choices'     => ( ! empty( $alfs_methods ) ? $alfs_methods : null ),
			'placeholder' => __( 'Pick shipping methods', 'amount-left-free-shipping-woocommerce' ),
		) );
		$admin->field( 'hide_by_disabled_shipping_method_operator', array(
			'label'   => __( 'Hide when', 'amount-left-free-shipping-woocommerce' ),
			'choices' => array(
				'or'  => __( 'At least one of them is off', 'amount-left-free-shipping-woocommerce' ),
				'and' => __( 'All of them are off', 'amount-left-free-shipping-woocommerce' ),
			),
		) );
		Alg_WC_Left_To_Free_Shipping_Admin::card_close();

		Alg_WC_Left_To_Free_Shipping_Admin::card_open( __( 'Shipping methods when free shipping is reached', 'amount-left-free-shipping-woocommerce' ), array( 'id' => 'alfs-rules-methods' ) );
		$admin->field( 'pick_free_shipping', array(
			'label' => __( 'Pick free shipping for the shopper', 'amount-left-free-shipping-woocommerce' ),
			'hint'  => __( 'When the cart reaches the free shipping amount of the zone, the cart and checkout switch to free shipping, as the bar says. Shoppers can still pick another method. Not used with your own amounts.', 'amount-left-free-shipping-woocommerce' ),
		) );
		$admin->field( 'hide_shipping_methods', array(
			'label' => __( 'Hide the other shipping methods', 'amount-left-free-shipping-woocommerce' ),
			'hint'  => __( 'Once the cart has free shipping, checkout offers only the methods you keep below.', 'amount-left-free-shipping-woocommerce' ),
		) );
		$admin->field( 'visible_shipping_methods_on_hide', array(
			'label'       => __( 'Keep these methods', 'amount-left-free-shipping-woocommerce' ),
			'hint'        => __( 'Keep Local pickup here so shoppers can still collect.', 'amount-left-free-shipping-woocommerce' ),
			'choices'     => ( ! empty( $alfs_methods ) ? $alfs_methods : null ),
			'placeholder' => __( 'Pick shipping methods', 'amount-left-free-shipping-woocommerce' ),
		) );
		Alg_WC_Left_To_Free_Shipping_Admin::card_close();

		// More settings: every remaining option of the old settings tab.
		$alfs_covered = array(
			// Where to show.
			'info_enabled_cart', 'info_position_cart', 'info_enabled_mini_cart', 'info_position_mini_cart', 'info_enabled_checkout',
			'info_position_checkout', 'info_enabled_product', 'info_position_product', 'info_enabled_add_to_cart',
			'info_position_add_to_cart', 'info_enabled_store_notice', 'info_position_store_notice', 'default_notice_enabled',
			'default_notice_type', 'default_notice_display_by_function',
			// Messages.
			'info_content_cart', 'info_content_mini_cart', 'info_content_checkout', 'info_content_store_notice',
			'info_content_add_to_cart', 'default_notice_content', 'info_content_almost', 'almost_percent', 'info_content_reached',
			'custom_empty_cart', 'info_content_empty_cart', 'info_content_no_free_shipping', 'info_content_coupon_needed',
			// Design.
			'progressbar_enabled', 'progressbar_foreground_color', 'progressbar_background_color', 'progressbar_height',
			'progressbar_animation_enabled', 'info_back_color_store_notice', 'info_text_color_store_notice',
			'info_font_size_store_notice', 'info_font_weight_store_notice', 'info_text_align_store_notice',
			'info_padding_store_notice', 'info_animate_store_notice', 'info_store_notice_hide', 'cart_custom_style_enabled',
			'cart_custom_color', 'cart_font_size', 'checkout_custom_style_enabled', 'checkout_custom_color', 'checkout_font_size',
			// Amounts.
			'mma_enabled', 'manual_min_amount', 'mma_roles_val', 'mma_roles', 'mma_currencies', 'mma_zones', 'mma_shipping_methods',
			'mma_shipping_classes', 'multiple_shipping_priority',
		);
		$alfs_covered = array_merge( $alfs_covered, $admin->rendered() );
		$alfs_groups  = array(
			'order'   => array(
				'title' => __( 'Order within a place', 'amount-left-free-shipping-woocommerce' ),
				'keys'  => array(
					'info_priority_cart'      => array( __( 'Order in the cart place', 'amount-left-free-shipping-woocommerce' ), __( 'When other content uses the same place, lower numbers show first. Usually 10.', 'amount-left-free-shipping-woocommerce' ) ),
					'info_priority_mini_cart' => array( __( 'Order in the mini cart place', 'amount-left-free-shipping-woocommerce' ), '' ),
					'info_priority_checkout'  => array( __( 'Order in the checkout place', 'amount-left-free-shipping-woocommerce' ), '' ),
				),
			),
			'tables'  => array(
				'title' => __( 'Places inside tables', 'amount-left-free-shipping-woocommerce' ),
				'keys'  => array(
					'cart_wrap_method'       => array( __( 'Wrap the cart text in a table row', 'amount-left-free-shipping-woocommerce' ), __( 'Needed for the places "In the totals".', 'amount-left-free-shipping-woocommerce' ) ),
					'cart_wrap_template'     => array( __( 'Cart table row', 'amount-left-free-shipping-woocommerce' ), __( 'HTML around the text; {content} is the text.', 'amount-left-free-shipping-woocommerce' ) ),
					'checkout_wrap_method'   => array( __( 'Wrap the checkout text in a table row', 'amount-left-free-shipping-woocommerce' ), __( 'Needed for the places "In the order summary".', 'amount-left-free-shipping-woocommerce' ) ),
					'checkout_wrap_template' => array( __( 'Checkout table row', 'amount-left-free-shipping-woocommerce' ), __( 'HTML around the text; {content} is the text.', 'amount-left-free-shipping-woocommerce' ) ),
				),
			),
			'notices' => array(
				'title' => __( 'Messages and the sticky bar', 'amount-left-free-shipping-woocommerce' ),
				'keys'  => array(
					'info_glue_add_to_cart'       => array( __( 'Between WooCommerce\'s message and the bar text', 'amount-left-free-shipping-woocommerce' ), __( 'HTML, for example a line break.', 'amount-left-free-shipping-woocommerce' ) ),
					'info_placement_store_notice' => array( __( 'Page part that prints the sticky bar', 'amount-left-free-shipping-woocommerce' ), __( 'Change only if your theme needs it. Usually wp_footer.', 'amount-left-free-shipping-woocommerce' ) ),
					'clear_notices'               => array( __( 'Clear other notices after "Added to cart"', 'amount-left-free-shipping-woocommerce' ), __( 'Turn on if shoppers see the same message twice.', 'amount-left-free-shipping-woocommerce' ) ),
				),
			),
			'live'    => array(
				'title' => __( 'Live refresh', 'amount-left-free-shipping-woocommerce' ),
				'keys'  => array(
					'ajax_enabled'               => array( __( 'Refresh the bar without reloading the page', 'amount-left-free-shipping-woocommerce' ), __( 'Updates the text when shoppers change the cart on pages that do not reload.', 'amount-left-free-shipping-woocommerce' ) ),
					'ajax_events'                => array( __( 'Extra page events that refresh the bar', 'amount-left-free-shipping-woocommerce' ), __( 'For developers: event names separated by spaces. Leave empty if unsure.', 'amount-left-free-shipping-woocommerce' ) ),
					'ajax_added_to_cart_no_ajax' => array( __( 'Refresh after "Added to cart" on a full page load', 'amount-left-free-shipping-woocommerce' ), __( 'Turn on if the sticky bar stays hidden on product pages after adding to the cart.', 'amount-left-free-shipping-woocommerce' ) ),
					'ajax_force_update'          => array( __( 'Refresh the bar on every page load', 'amount-left-free-shipping-woocommerce' ), __( 'Turn on if a page cache shows old amounts.', 'amount-left-free-shipping-woocommerce' ) ),
				),
			),
			'amounts' => array(
				'title' => __( 'Your own amounts: 0 and -1', 'amount-left-free-shipping-woocommerce' ),
				'keys'  => array(
					'sv_zero'                 => array( __( 'An amount of 0 or empty', 'amount-left-free-shipping-woocommerce' ), '', array(
						'ignore'        => __( 'Use the zone\'s free shipping amount', 'amount-left-free-shipping-woocommerce' ),
						'free_shipping' => __( 'Free shipping: show the "reached" text', 'amount-left-free-shipping-woocommerce' ),
					) ),
					'sv_minusone'             => array( __( 'An amount of -1', 'amount-left-free-shipping-woocommerce' ), '', array(
						'disable'          => __( 'Treat it like any other number', 'amount-left-free-shipping-woocommerce' ),
						'hide_amount_left' => __( 'Show no bar', 'amount-left-free-shipping-woocommerce' ),
					) ),
					'mma_compatibility_woocs' => array( __( 'Convert your own amounts with WooCommerce Currency Switcher (WOOCS)', 'amount-left-free-shipping-woocommerce' ), __( 'Amounts by currency stay as you typed them.', 'amount-left-free-shipping-woocommerce' ) ),
				),
			),
			'pw'      => array(
				'title' => __( 'PW WooCommerce Exclude Free Shipping', 'amount-left-free-shipping-woocommerce' ),
				'keys'  => array(
					'pwwcefs_disable_free_shipping_check'             => array( __( 'Hide the bar when the cart has excluded products', 'amount-left-free-shipping-woocommerce' ), '' ),
					'pwwcefs_disable_free_shipping_check_display_msg' => array( __( 'Show a note when the cart has excluded products', 'amount-left-free-shipping-woocommerce' ), '' ),
					/* translators: %s: Placeholder tag. */
					'comp_pwwcefs_disable_free_shipping_check_msg'    => array( __( 'Note text', 'amount-left-free-shipping-woocommerce' ), sprintf( __( '%s lists the products.', 'amount-left-free-shipping-woocommerce' ), '%pw_efs_products%' ) ),
				),
			),
		);
		$alfs_old_sections = array( '', 'cart', 'mini_cart', 'checkout', 'store_notice', 'add_to_cart', 'manual_min_amount', 'progress_bar', 'advanced', 'compatibility' );
		$alfs_known        = array();
		foreach ( $alfs_groups as $alfs_group ) {
			$alfs_known = array_merge( $alfs_known, array_keys( $alfs_group['keys'] ) );
		}
		$alfs_other = array();
		foreach ( $settings->get_fields() as $alfs_key => $alfs_field ) {
			if (
				in_array( $alfs_key, $alfs_covered, true ) || in_array( $alfs_key, $alfs_known, true ) || 0 === strpos( $alfs_key, 'design_' ) ||
				! in_array( $alfs_field['section'], $alfs_old_sections, true ) || 'amounts' === $alfs_field['type']
			) {
				continue;
			}
			$alfs_other[ $alfs_key ] = array( $alfs_field['title'], $alfs_field['desc'] );
		}
		if ( ! empty( $alfs_other ) ) {
			$alfs_groups['other'] = array(
				'title' => __( 'Other', 'amount-left-free-shipping-woocommerce' ),
				'keys'  => $alfs_other,
			);
		}

		Alg_WC_Left_To_Free_Shipping_Admin::card_open( __( 'More settings', 'amount-left-free-shipping-woocommerce' ), array(
			'id'        => 'alfs-rules-more',
			'collapsed' => true,
		) );
		echo '<p class="card-intro hint">' . esc_html__( 'Fine tuning for special themes and plugins. Most stores never need these.', 'amount-left-free-shipping-woocommerce' ) . '</p>';
		foreach ( $alfs_groups as $alfs_group ) {
			$alfs_present = array_filter( array_keys( $alfs_group['keys'] ), function ( $k ) use ( $admin, $settings ) {
				return ( $admin->has( $k ) || ( ! $settings->is_pro() && $settings->is_pro_only( $k ) ) );
			} );
			if ( empty( $alfs_present ) ) {
				continue;
			}
			echo '<h3 class="group-title">' . esc_html( $alfs_group['title'] ) . '</h3>';
			foreach ( $alfs_group['keys'] as $alfs_key => $alfs_def ) {
				if ( ! $admin->has( $alfs_key ) ) {
					if ( $settings->is_pro_only( $alfs_key ) && 0 !== strpos( $alfs_key, 'comp_' ) ) {
						$admin->pro_field( $alfs_def[0], $alfs_def[1] ); // Free: disabled, with a Pro badge.
					}
					continue;
				}
				$alfs_args = array(
					'label' => $alfs_def[0],
					'hint'  => $alfs_def[1],
				);
				if ( isset( $alfs_def[2] ) ) {
					$alfs_args['choices'] = $alfs_def[2];
				}
				if ( in_array( $alfs_key, array( 'cart_wrap_method', 'checkout_wrap_method' ), true ) ) {
					$alfs_args['choices'] = array(
						'smart'  => __( 'Only for places inside a table', 'amount-left-free-shipping-woocommerce' ),
						'ignore' => __( 'Never', 'amount-left-free-shipping-woocommerce' ),
						'force'  => __( 'Always', 'amount-left-free-shipping-woocommerce' ),
					);
				}
				if ( in_array( $alfs_key, array( 'info_priority_cart', 'info_priority_mini_cart', 'info_priority_checkout' ), true ) ) {
					$alfs_args['width'] = '120px';
					$alfs_args['step']  = 1;
				}
				$admin->field( $alfs_key, $alfs_args );
			}
		}
		Alg_WC_Left_To_Free_Shipping_Admin::card_close();

		$admin->form_close();
		?>
	</div>

	<div class="stack">
		<?php Alg_WC_Left_To_Free_Shipping_Admin::card_open( __( 'Start over', 'amount-left-free-shipping-woocommerce' ), array( 'id' => 'alfs-reset' ) ); ?>
		<form class="card-body alfs-reset-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-alfs-reset>
			<input type="hidden" name="action" value="alfs_reset">
			<?php wp_nonce_field( 'alfs_reset', 'alfs_reset_nonce' ); ?>
			<p class="small muted"><?php esc_html_e( 'Put every setting of the bar back to its default: places switch off, texts and colours go back to the first ones, your own amounts are removed. Your shipping zones and orders are not touched.', 'amount-left-free-shipping-woocommerce' ); ?></p>
			<label class="check-item alfs-nojs"><input type="checkbox" name="alfs_reset_confirm" value="1" required> <span><?php esc_html_e( 'Yes, reset every setting', 'amount-left-free-shipping-woocommerce' ); ?></span></label>
			<?php
			Alg_WC_Left_To_Free_Shipping_Admin::button( __( 'Reset all settings', 'amount-left-free-shipping-woocommerce' ), array(
				'kind' => 'danger',
				'type' => 'submit',
			) );
			?>
		</form>
		<?php Alg_WC_Left_To_Free_Shipping_Admin::card_close(); ?>
	</div>
</div>

<dialog class="alfs-dialog" id="alfs-reset-dialog" aria-labelledby="alfs-reset-dialog-title" aria-describedby="alfs-reset-text">
	<h2 id="alfs-reset-dialog-title" class="card-title"><?php esc_html_e( 'Reset all settings?', 'amount-left-free-shipping-woocommerce' ); ?></h2>
	<div id="alfs-reset-text">
		<p><?php esc_html_e( 'This cannot be undone. After the reset:', 'amount-left-free-shipping-woocommerce' ); ?></p>
		<ul>
			<li><?php esc_html_e( 'The bar shows in no place until you switch places on again.', 'amount-left-free-shipping-woocommerce' ); ?></li>
			<li><?php esc_html_e( 'Texts, colours and rules go back to their defaults.', 'amount-left-free-shipping-woocommerce' ); ?></li>
			<li><?php esc_html_e( 'Your own amounts are removed; the zones\' Free shipping minimums apply.', 'amount-left-free-shipping-woocommerce' ); ?></li>
		</ul>
	</div>
	<div class="dialog-actions">
		<?php
		Alg_WC_Left_To_Free_Shipping_Admin::button( __( 'Keep my settings', 'amount-left-free-shipping-woocommerce' ), array( 'attrs' => array( 'data-alfs-dialog-cancel' => '1' ) ) );
		Alg_WC_Left_To_Free_Shipping_Admin::button( __( 'Reset all settings', 'amount-left-free-shipping-woocommerce' ), array(
			'kind'  => 'danger',
			'attrs' => array( 'data-alfs-dialog-confirm' => '1' ),
		) );
		?>
	</div>
</dialog>
