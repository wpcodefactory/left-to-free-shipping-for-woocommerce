<?php
/**
 * Amount Left for Free Shipping for WooCommerce - Admin view: Amounts.
 *
 * Same data as 2.5.7: one amount for everyone (`manual_min_amount`) and amounts per combination of the picked groups,
 * stored in `mma_roles_val[ role|currencies:EUR|zones:z1 ]` (the key the engine builds for a shopper).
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
	__( 'Amounts', 'amount-left-free-shipping-woocommerce' ),
	__( 'Where the free shipping amount comes from', 'amount-left-free-shipping-woocommerce' ),
	__( 'By default the bar uses the minimum of each zone\'s Free shipping method, the same rule checkout uses. Set your own amounts here when free shipping comes from another method, or to differ by customer group.', 'amount-left-free-shipping-woocommerce' ),
	'alg_wc_alfs_admin_amounts_actions'
);

// Groups (types) in the engine's order; Pro-only groups are listed only in Pro.
$alfs_type_labels = array(
	'roles'            => __( 'Customer roles', 'amount-left-free-shipping-woocommerce' ),
	'currencies'       => __( 'Currencies', 'amount-left-free-shipping-woocommerce' ),
	'zones'            => __( 'Shipping zones', 'amount-left-free-shipping-woocommerce' ),
	'shipping_methods' => __( 'Shipping methods', 'amount-left-free-shipping-woocommerce' ),
	'shipping_classes' => __( 'Shipping classes', 'amount-left-free-shipping-woocommerce' ),
);
$alfs_types       = array();
$alfs_engine      = alg_wc_left_to_free_shipping()->core->get_manual_min_amount_types();
foreach ( array_keys( (array) $alfs_engine ) as $alfs_type ) {
	if ( $admin->has( 'mma_' . $alfs_type ) ) {
		$alfs_field = $settings->get_field( 'mma_' . $alfs_type );
		$alfs_choices = array();
		foreach ( (array) $alfs_field['choices'] as $alfs_k => $alfs_v ) {
			$alfs_choices[ (string) $alfs_k ] = wp_strip_all_tags( (string) $alfs_v );
		}
		if ( 'currencies' === $alfs_type ) {
			foreach ( $alfs_choices as $alfs_k => $alfs_v ) {
				$alfs_choices[ $alfs_k ] = $alfs_v . ' (' . $alfs_k . ')';
			}
		} elseif ( 'zones' === $alfs_type && class_exists( 'WC_Shipping_Zones' ) ) {
			// Zone names, as on the WooCommerce shipping screen (same keys z1, z2 and z0).
			foreach ( WC_Shipping_Zones::get_zones() as $alfs_zone ) {
				if ( isset( $alfs_choices[ 'z' . $alfs_zone['zone_id'] ] ) && '' !== (string) $alfs_zone['zone_name'] ) {
					$alfs_choices[ 'z' . $alfs_zone['zone_id'] ] = $alfs_zone['zone_name'];
				}
			}
			if ( isset( $alfs_choices['z0'] ) ) {
				$alfs_choices['z0'] = __( 'Everywhere else', 'amount-left-free-shipping-woocommerce' );
			}
		} elseif ( 'shipping_methods' === $alfs_type ) {
			$alfs_choices = $admin->method_choices( $alfs_choices );
		}
		$alfs_types[ $alfs_type ] = array(
			'label'    => ( isset( $alfs_type_labels[ $alfs_type ] ) ? $alfs_type_labels[ $alfs_type ] : $alfs_engine[ $alfs_type ] ),
			'choices'  => $alfs_choices,
			'selected' => array_values( array_map( 'strval', array_filter( (array) $settings->get( 'mma_' . $alfs_type ), 'is_scalar' ) ) ),
		);
	}
}
$alfs_amounts = get_option( $settings->option_name( 'mma_roles_val' ), array() );
$alfs_amounts = ( is_array( $alfs_amounts ) ? $alfs_amounts : array() );

// Rows: every combination of the picked groups (as in 2.5.7), then saved amounts no combination uses now.
$alfs_combos = array( array( 'key' => array(), 'label' => array() ) );
foreach ( $alfs_types as $alfs_type => $alfs_info ) {
	if ( empty( $alfs_info['selected'] ) ) {
		continue;
	}
	$alfs_next = array();
	foreach ( $alfs_combos as $alfs_combo ) {
		foreach ( $alfs_info['selected'] as $alfs_value ) {
			$alfs_next[] = array(
				'key'   => array_merge( $alfs_combo['key'], array( ( 'roles' === $alfs_type ? '' : $alfs_type . ':' ) . $alfs_value ) ),
				'label' => array_merge( $alfs_combo['label'], array( isset( $alfs_info['choices'][ $alfs_value ] ) ? $alfs_info['choices'][ $alfs_value ] : $alfs_value ) ),
			);
		}
	}
	$alfs_combos = $alfs_next;
}
$alfs_rows = array();
foreach ( $alfs_combos as $alfs_combo ) {
	if ( ! empty( $alfs_combo['key'] ) ) {
		$alfs_rows[ implode( '|', $alfs_combo['key'] ) ] = array( 'label' => implode( ', ', $alfs_combo['label'] ), 'used' => true );
	}
}
foreach ( $alfs_amounts as $alfs_sub => $alfs_amount ) {
	$alfs_sub = (string) $alfs_sub;
	if ( isset( $alfs_rows[ $alfs_sub ] ) || ! $settings->valid_sub_key( $alfs_sub ) ) {
		continue;
	}
	if ( ! $settings->is_pro() && preg_match( '/(^|\|)(shipping_methods|shipping_classes):/', $alfs_sub ) ) {
		continue; // Pro data stays stored, untouched.
	}
	$alfs_label = array();
	foreach ( explode( '|', $alfs_sub ) as $alfs_part ) {
		$alfs_bits = explode( ':', $alfs_part, 2 );
		$alfs_type = ( 2 === count( $alfs_bits ) ? $alfs_bits[0] : 'roles' );
		$alfs_val  = ( 2 === count( $alfs_bits ) ? $alfs_bits[1] : $alfs_bits[0] );
		$alfs_label[] = ( isset( $alfs_types[ $alfs_type ]['choices'][ $alfs_val ] ) ? $alfs_types[ $alfs_type ]['choices'][ $alfs_val ] : $alfs_val );
	}
	$alfs_rows[ $alfs_sub ] = array( 'label' => implode( ', ', $alfs_label ), 'used' => false );
}

$admin->form_open( 'amounts' );

Alg_WC_Left_To_Free_Shipping_Admin::card_open( __( 'Your own amounts', 'amount-left-free-shipping-woocommerce' ), array(
	'id'      => 'alfs-amounts',
	'actions' => Alg_WC_Left_To_Free_Shipping_Admin::get_button( __( 'Add an amount', 'amount-left-free-shipping-woocommerce' ), array( 'href' => '#alfs-groups', 'size' => 'sm' ) ),
) );
$admin->field( 'mma_enabled', array(
	'label' => __( 'Use your own amounts', 'amount-left-free-shipping-woocommerce' ),
	'hint'  => __( 'Off: the bar uses the minimum of each zone\'s Free shipping method only.', 'amount-left-free-shipping-woocommerce' ),
) );
$alfs_manual = $settings->get( 'manual_min_amount' );
?>
<div class="table-wrap"><table class="table amounts-table">
	<thead><tr>
		<th scope="col"><?php esc_html_e( 'For', 'amount-left-free-shipping-woocommerce' ); ?></th>
		<th scope="col"><?php esc_html_e( 'Amount', 'amount-left-free-shipping-woocommerce' ); ?></th>
		<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'amount-left-free-shipping-woocommerce' ); ?></span></th>
	</tr></thead>
	<tbody data-alfs-amount-rows>
		<tr>
			<td><b><?php esc_html_e( 'Everyone', 'amount-left-free-shipping-woocommerce' ); ?></b><div class="hint"><?php esc_html_e( 'Overrides the zones when set.', 'amount-left-free-shipping-woocommerce' ); ?></div></td>
			<td><?php
			$alfs_control = $admin->control( 'manual_min_amount', array(
				'value'       => ( is_numeric( $alfs_manual ) && 0.0 === (float) $alfs_manual ? '' : $alfs_manual ),
				'placeholder' => __( 'Use zones', 'amount-left-free-shipping-woocommerce' ),
				'aria_label'  => __( 'Amount for everyone', 'amount-left-free-shipping-woocommerce' ),
				'min'         => 0,
				'class'       => 'amount',
			) );
			echo $alfs_control; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in control().
			?></td>
			<td></td>
		</tr>
		<?php foreach ( $alfs_rows as $alfs_sub => $alfs_row ) : ?>
			<?php $alfs_key = 'mma_roles_val[' . $alfs_sub . ']'; ?>
			<tr data-alfs-amount-row="<?php echo esc_attr( $alfs_sub ); ?>">
				<td><?php echo esc_html( $alfs_row['label'] ); ?><?php if ( ! $alfs_row['used'] ) : ?><div class="hint"><?php esc_html_e( 'Not used now: one of its groups is not picked below', 'amount-left-free-shipping-woocommerce' ); ?></div><?php endif; ?></td>
				<td><?php
				$alfs_control = $admin->control( $alfs_key, array(
					'placeholder' => __( 'Use the amount above', 'amount-left-free-shipping-woocommerce' ),
					/* translators: %s: Customer group, for example "Customer, Euro (EUR)". */
					'aria_label'  => sprintf( __( 'Amount for %s', 'amount-left-free-shipping-woocommerce' ), $alfs_row['label'] ),
					'min'         => -1,
					'class'       => 'amount',
				) );
				echo $alfs_control; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in control().
				?></td>
				<td><?php if ( ! $alfs_row['used'] ) : ?>
					<?php
					Alg_WC_Left_To_Free_Shipping_Admin::button( __( 'Remove', 'amount-left-free-shipping-woocommerce' ), array(
						'kind'  => 'danger',
						'size'  => 'sm',
						'attrs' => array(
							'data-alfs-remove' => $alfs_key,
							/* translators: %s: Customer group. */
							'aria-label'       => sprintf( __( 'Remove the amount for %s', 'amount-left-free-shipping-woocommerce' ), $alfs_row['label'] ),
						),
					) );
					?>
				<?php endif; ?></td>
			</tr>
		<?php endforeach; ?>
	</tbody>
</table></div>
<?php
Alg_WC_Left_To_Free_Shipping_Admin::card_close( '<span class="hint">' . esc_html__( 'A shopper gets the row that matches every group they are in. Empty: the amount for everyone, or the zone\'s free shipping. Type -1 to show no bar for a group.', 'amount-left-free-shipping-woocommerce' ) . '</span>' );

Alg_WC_Left_To_Free_Shipping_Admin::card_open( __( 'Amounts by group', 'amount-left-free-shipping-woocommerce' ), array( 'id' => 'alfs-groups' ) );
echo '<p class="card-intro hint">' . esc_html__( 'Pick the groups that need their own amount. Each combination gets a line in the table above.', 'amount-left-free-shipping-woocommerce' ) . '</p>';
foreach ( $alfs_types as $alfs_type => $alfs_info ) {
	$admin->field( 'mma_' . $alfs_type, array(
		'label'       => $alfs_info['label'],
		'choices'     => $alfs_info['choices'],
		'placeholder' => __( 'None', 'amount-left-free-shipping-woocommerce' ),
		'class'       => 'alfs-group',
	) );
}
// Free: the Pro groups as disabled fields with the Pro note (nothing read or saved).
$admin->pro_field( __( 'Shipping methods', 'amount-left-free-shipping-woocommerce' ), __( 'A different amount for each shipping method.', 'amount-left-free-shipping-woocommerce' ), 'select', array( __( 'None', 'amount-left-free-shipping-woocommerce' ) ) );
$admin->pro_field( __( 'Shipping classes', 'amount-left-free-shipping-woocommerce' ), __( 'For example a higher amount when the cart has bulky items.', 'amount-left-free-shipping-woocommerce' ), 'select', array( __( 'None', 'amount-left-free-shipping-woocommerce' ) ) );
$admin->pro_field( __( 'Cart with several shipping classes', 'amount-left-free-shipping-woocommerce' ), '', 'select', array( __( 'Use the highest amount', 'amount-left-free-shipping-woocommerce' ), __( 'Use the lowest amount', 'amount-left-free-shipping-woocommerce' ) ) );
if ( $settings->is_pro() ) {
	$admin->field( 'multiple_shipping_priority', array(
		'label'   => __( 'Cart with several shipping classes', 'amount-left-free-shipping-woocommerce' ),
		'choices' => array(
			'highest' => __( 'Use the highest amount', 'amount-left-free-shipping-woocommerce' ),
			'lowest'  => __( 'Use the lowest amount', 'amount-left-free-shipping-woocommerce' ),
		),
	) );
}
Alg_WC_Left_To_Free_Shipping_Admin::card_close();

$admin->form_close();
?>
<script type="application/json" id="alfs-amounts-data"><?php echo wp_json_encode( array( 'types' => $alfs_types, 'amounts' => (object) $alfs_amounts, 'pro' => $settings->is_pro() ), JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>
