<?php
/**
 * Amount Left for Free Shipping for WooCommerce - Admin view: Status (landing page).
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

$alfs_status  = alg_wc_left_to_free_shipping()->get_module( 'status' );
$alfs_summary = ( $alfs_status ? $alfs_status->summary() : array(
	'title' => __( 'Free Shipping Bar', 'amount-left-free-shipping-woocommerce' ),
	'lead'  => '',
	'live'  => 0,
) );
$alfs_zones   = ( $alfs_status ? (array) $alfs_status->zones() : array() );
$alfs_checks  = ( $alfs_status ? (array) $alfs_status->checks() : array() );
$alfs_places  = ( $alfs_status ? (array) $alfs_status->places() : array() );
$alfs_shop    = ( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ) );
$alfs_zones_url = admin_url( 'admin.php?page=wc-settings&tab=shipping' );

$admin->page_head(
	__( 'Free Shipping Bar', 'amount-left-free-shipping-woocommerce' ),
	$alfs_summary['title'],
	$alfs_summary['lead'],
	'',
	Alg_WC_Left_To_Free_Shipping_Admin::get_button( __( 'Open the shop', 'amount-left-free-shipping-woocommerce' ), array( 'href' => $alfs_shop, 'kind' => 'secondary' ) ) .
	Alg_WC_Left_To_Free_Shipping_Admin::get_button( __( 'Choose where it shows', 'amount-left-free-shipping-woocommerce' ), array( 'href' => $admin->url( 'places' ), 'kind' => 'primary' ) )
);
?>
<div class="grid">
	<div class="stack">
		<?php
		Alg_WC_Left_To_Free_Shipping_Admin::card_open( __( 'Free shipping per zone', 'amount-left-free-shipping-woocommerce' ), array(
			'id'      => 'alfs-zones',
			'actions' => Alg_WC_Left_To_Free_Shipping_Admin::get_button( __( 'Edit zones in WooCommerce', 'amount-left-free-shipping-woocommerce' ), array( 'href' => $alfs_zones_url, 'kind' => 'text', 'size' => 'sm' ) ),
		) );
		?>
		<?php if ( empty( $alfs_zones ) ) : ?>
			<div class="card-body"><p class="muted small"><?php esc_html_e( 'No shipping zones yet. Add one in WooCommerce with a Free shipping method and a minimum order amount.', 'amount-left-free-shipping-woocommerce' ); ?></p></div>
		<?php else : ?>
			<div class="table-wrap"><table class="table">
				<thead><tr>
					<th scope="col"><?php esc_html_e( 'Zone', 'amount-left-free-shipping-woocommerce' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Free from', 'amount-left-free-shipping-woocommerce' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Comes from', 'amount-left-free-shipping-woocommerce' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Bar', 'amount-left-free-shipping-woocommerce' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $alfs_zones as $alfs_zone ) : ?>
					<tr>
						<td><b><?php echo esc_html( $alfs_zone['name'] ); ?></b><?php if ( ! empty( $alfs_zone['locations'] ) ) : ?><div class="hint"><?php echo esc_html( $alfs_zone['locations'] ); ?></div><?php endif; ?></td>
						<td><?php echo ( '' !== $alfs_zone['amount_html'] ? wp_kses_post( $alfs_zone['amount_html'] ) : esc_html__( 'None', 'amount-left-free-shipping-woocommerce' ) ); ?></td>
						<td><?php echo esc_html( $alfs_zone['source_label'] ); ?></td>
						<td>
							<?php if ( ! empty( $alfs_zone['shows'] ) ) : ?>
								<?php echo Alg_WC_Left_To_Free_Shipping_Admin::chip( __( 'Shows', 'amount-left-free-shipping-woocommerce' ), 'ok' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in chip(). ?>
							<?php else : ?>
								<?php echo Alg_WC_Left_To_Free_Shipping_Admin::chip( __( 'Hidden', 'amount-left-free-shipping-woocommerce' ), 'neutral' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in chip(). ?>
								<?php if ( in_array( $alfs_zone['source'], array( 'none' ), true ) && $admin->has( 'info_content_no_free_shipping' ) && '' === (string) $settings->get( 'info_content_no_free_shipping' ) ) : ?>
									<div class="hint"><a href="<?php echo esc_url( $admin->url( 'messages' ) . '#alfs-no-free' ); ?>"><?php esc_html_e( 'or show a text', 'amount-left-free-shipping-woocommerce' ); ?></a></div>
								<?php endif; ?>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table></div>
		<?php endif; ?>
		<?php Alg_WC_Left_To_Free_Shipping_Admin::card_close(); ?>

		<?php
		$alfs_ok   = count( wp_list_filter( $alfs_checks, array( 'state' => 'ok' ) ) );
		$alfs_warn = count( wp_list_filter( $alfs_checks, array( 'state' => 'warn' ) ) );
		$alfs_chip = ( $alfs_warn ?
			/* translators: %d: Number of checks that need attention. */
			array( sprintf( _n( '%d to look at', '%d to look at', $alfs_warn, 'amount-left-free-shipping-woocommerce' ), $alfs_warn ), 'warn' ) :
			/* translators: %d: Number of checks that are fine. */
			array( sprintf( _n( '%d fine', '%d fine', $alfs_ok, 'amount-left-free-shipping-woocommerce' ), $alfs_ok ), 'ok' ) );
		Alg_WC_Left_To_Free_Shipping_Admin::card_open( __( 'Checks', 'amount-left-free-shipping-woocommerce' ), array(
			'id'   => 'alfs-checks',
			'chip' => $alfs_chip,
		) );
		$alfs_links = array(
			'places'   => array( $admin->url( 'places' ), __( 'Choose where it shows', 'amount-left-free-shipping-woocommerce' ) ),
			'messages' => array( $admin->url( 'messages' ), __( 'Change the text', 'amount-left-free-shipping-woocommerce' ) ),
			'rules'    => array( $admin->url( 'rules' ), __( 'Open Rules', 'amount-left-free-shipping-woocommerce' ) ),
			'amounts'  => array( $admin->url( 'amounts' ), __( 'Open Amounts', 'amount-left-free-shipping-woocommerce' ) ),
			'design'   => array( $admin->url( 'design' ), __( 'Open Design', 'amount-left-free-shipping-woocommerce' ) ),
			'wc-zones' => array( $alfs_zones_url, __( 'Open shipping zones', 'amount-left-free-shipping-woocommerce' ) ),
		);
		if ( empty( $alfs_checks ) ) {
			echo '<div class="card-body"><p class="muted small">' . esc_html__( 'Nothing to check.', 'amount-left-free-shipping-woocommerce' ) . '</p></div>';
		}
		foreach ( $alfs_checks as $alfs_check ) {
			$alfs_state = ( isset( $alfs_check['state'] ) ? $alfs_check['state'] : 'info' );
			$alfs_icon  = array(
				'ok'   => '&#10003;',
				'warn' => '!',
				'info' => 'i',
			);
			$alfs_said  = array(
				'ok'   => __( 'Fine:', 'amount-left-free-shipping-woocommerce' ),
				'warn' => __( 'Look at this:', 'amount-left-free-shipping-woocommerce' ),
				'info' => __( 'Good to know:', 'amount-left-free-shipping-woocommerce' ),
			);
			$alfs_state = ( isset( $alfs_icon[ $alfs_state ] ) ? $alfs_state : 'info' );
			echo '<div class="check"><span class="dot ' . esc_attr( $alfs_state ) . '" aria-hidden="true">' . $alfs_icon[ $alfs_state ] . '</span><div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed entities.
			echo '<b><span class="screen-reader-text">' . esc_html( $alfs_said[ $alfs_state ] ) . ' </span>' . esc_html( $alfs_check['title'] ) . '</b>';
			echo '<div class="hint">' . esc_html( $alfs_check['text'] );
			$alfs_link = ( isset( $alfs_check['link'] ) ? (string) $alfs_check['link'] : '' );
			if ( isset( $alfs_links[ $alfs_link ] ) ) {
				echo ' <a href="' . esc_url( $alfs_links[ $alfs_link ][0] ) . '">' . esc_html( ! empty( $alfs_check['link_text'] ) ? $alfs_check['link_text'] : $alfs_links[ $alfs_link ][1] ) . '</a>';
			} elseif ( 0 === strpos( $alfs_link, 'http' ) ) {
				echo ' <a href="' . esc_url( $alfs_link ) . '">' . esc_html( ! empty( $alfs_check['link_text'] ) ? $alfs_check['link_text'] : __( 'Open', 'amount-left-free-shipping-woocommerce' ) ) . '</a>';
			}
			echo '</div></div></div>';
		}
		Alg_WC_Left_To_Free_Shipping_Admin::card_close();

		/**
		 * Status page, left column, after Checks.
		 *
		 * @since 3.0.0
		 */
		do_action( 'alg_wc_alfs_admin_status_cards' );
		?>
	</div>

	<div class="stack">
		<?php
		$alfs_goal    = $admin->sample_goal();
		$alfs_default = alg_wc_left_to_free_shipping()->core->get_default_content();
		$alfs_text    = (string) $settings->get( 'info_content_cart' );
		$alfs_text    = ( '' !== $alfs_text ? $alfs_text : $alfs_default );
		$alfs_almost  = ( $admin->has( 'info_content_almost' ) ? (string) $settings->get( 'info_content_almost' ) : '' );
		$alfs_pct     = (float) ( $admin->has( 'almost_percent' ) ? $settings->get( 'almost_percent' ) : 20 );
		$alfs_samples = array(
			round( $alfs_goal * 0.6, 2 ),
			round( $alfs_goal * ( 1 - min( 0.5, max( 0.02, $alfs_pct / 200 ) ) ), 2 ),
			round( $alfs_goal * 1.2, 2 ),
		);
		$alfs_design  = alg_wc_left_to_free_shipping()->get_module( 'design' );
		$alfs_preset  = ( $admin->has( 'design_preset' ) ? (string) $settings->get( 'design_preset' ) : '' );
		$alfs_segs    = '<div class="seg seg-buttons" role="group" aria-label="' . esc_attr__( 'Sample cart total', 'amount-left-free-shipping-woocommerce' ) . '">';
		foreach ( $alfs_samples as $alfs_i => $alfs_total ) {
			$alfs_segs .= '<button type="button" class="' . ( 0 === $alfs_i ? 'on' : '' ) . '" aria-pressed="' . ( 0 === $alfs_i ? 'true' : 'false' ) . '" data-alfs-sample="' . esc_attr( $alfs_i ) . '">' .
				esc_html( wp_strip_all_tags( function_exists( 'wc_price' ) ? html_entity_decode( wc_price( $alfs_total ), ENT_QUOTES, 'UTF-8' ) : $alfs_total ) ) . '</button>';
		}
		$alfs_segs .= '</div>';
		Alg_WC_Left_To_Free_Shipping_Admin::card_open( __( 'Live preview', 'amount-left-free-shipping-woocommerce' ), array(
			'id'      => 'alfs-preview',
			'actions' => $alfs_segs,
		) );
		echo '<div class="card-body sf" style="' . esc_attr( $admin->preview_bar_style() ) . '">';
		foreach ( $alfs_samples as $alfs_i => $alfs_total ) {
			$alfs_left = $alfs_goal - $alfs_total;
			if ( $alfs_left <= 0 ) {
				$alfs_msg   = (string) $settings->get( 'info_content_reached' );
				$alfs_state = 'reached';
			} elseif ( '' !== $alfs_almost && $alfs_pct > 0 && $alfs_left <= $alfs_goal * $alfs_pct / 100 ) {
				$alfs_msg   = $alfs_almost;
				$alfs_state = 'progress';
			} else {
				$alfs_msg   = $alfs_text;
				$alfs_state = 'progress';
			}
			$alfs_html = $admin->render_message( $alfs_msg, $alfs_total, $alfs_goal );
			if ( '' !== $alfs_preset && $alfs_design && is_callable( array( $alfs_design, 'render_preview' ) ) ) {
				$alfs_html = call_user_func( array( $alfs_design, 'render_preview' ), $alfs_preset, array(
					'message' => $alfs_html,
					'percent' => min( 100, $alfs_total / max( 0.01, $alfs_goal ) * 100 ),
					'state'   => $alfs_state,
				) );
			}
			echo '<div class="preview-sample" data-alfs-sample-box="' . esc_attr( $alfs_i ) . '"' . ( 0 === $alfs_i ? '' : ' hidden' ) . '>';
			if ( '' === trim( wp_strip_all_tags( $alfs_html ) ) && false === strpos( $alfs_html, '<div' ) ) {
				echo '<p class="muted small">' . esc_html__( 'Nothing shows for this cart: the text is empty.', 'amount-left-free-shipping-woocommerce' ) . '</p>';
			} else {
				echo wp_kses_post( $alfs_html );
			}
			echo '</div>';
		}
		echo '</div>';
		$alfs_preset_label = $alfs_preset;
		if ( '' !== $alfs_preset && $alfs_design && method_exists( $alfs_design, 'get_presets' ) ) {
			$alfs_presets      = (array) call_user_func( array( get_class( $alfs_design ), 'get_presets' ) );
			$alfs_preset_label = ( isset( $alfs_presets[ $alfs_preset ] ) ? $alfs_presets[ $alfs_preset ] : $alfs_preset );
		}
		Alg_WC_Left_To_Free_Shipping_Admin::card_close(
			'<span class="hint">' . esc_html( ( '' !== $alfs_preset && $alfs_design ) ?
				/* translators: %s: Look name. */
				sprintf( __( 'Your cart text in the look "%s".', 'amount-left-free-shipping-woocommerce' ), $alfs_preset_label ) :
				__( 'Your cart text, as shoppers read it.', 'amount-left-free-shipping-woocommerce' ) ) . '</span>' .
			Alg_WC_Left_To_Free_Shipping_Admin::get_button( __( 'Change design', 'amount-left-free-shipping-woocommerce' ), array( 'href' => $admin->url( 'design' ), 'kind' => 'text', 'size' => 'sm' ) )
		);

		Alg_WC_Left_To_Free_Shipping_Admin::card_open( __( 'Where it shows', 'amount-left-free-shipping-woocommerce' ), array(
			'id'      => 'alfs-where',
			'actions' => Alg_WC_Left_To_Free_Shipping_Admin::get_button( __( 'Edit', 'amount-left-free-shipping-woocommerce' ), array( 'href' => $admin->url( 'places' ), 'kind' => 'text', 'size' => 'sm', 'attrs' => array( 'aria-label' => __( 'Edit where it shows', 'amount-left-free-shipping-woocommerce' ) ) ) ),
		) );
		foreach ( $alfs_places as $alfs_place => $alfs_row ) {
			$alfs_meta = $admin->position_label( $alfs_place );
			if ( 'wc_notice' === $alfs_place ) {
				$alfs_meta = __( 'WooCommerce notice on shop pages', 'amount-left-free-shipping-woocommerce' );
			} elseif ( 'widget' === $alfs_place ) {
				$alfs_meta = __( 'Added in Appearance, Widgets', 'amount-left-free-shipping-woocommerce' );
			}
			echo '<div class="row"><div><p class="row-title">' . esc_html( $alfs_row['label'] ) . '</p>' . ( '' !== $alfs_meta ? '<p class="row-meta">' . esc_html( $alfs_meta ) . '</p>' : '' ) . '</div>';
			echo Alg_WC_Left_To_Free_Shipping_Admin::chip( ! empty( $alfs_row['on'] ) ? __( 'On', 'amount-left-free-shipping-woocommerce' ) : __( 'Off', 'amount-left-free-shipping-woocommerce' ), ! empty( $alfs_row['on'] ) ? 'ok' : 'neutral' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in chip().
			echo '</div>';
		}
		Alg_WC_Left_To_Free_Shipping_Admin::card_close();

		if ( ! $settings->is_pro() ) {
			// Free: Pro reports as a disabled field in a Pro section.
			Alg_WC_Left_To_Free_Shipping_Admin::card_open( __( 'Reports', 'amount-left-free-shipping-woocommerce' ), array( 'id' => 'alfs-reports-pro', 'pro' => true ) );
			$admin->pro_field( __( 'Count carts and orders', 'amount-left-free-shipping-woocommerce' ), __( 'Carts that saw the bar, carts that crossed the goal, and order value before and after.', 'amount-left-free-shipping-woocommerce' ) );
			Alg_WC_Left_To_Free_Shipping_Admin::card_close();
		}
		?>
	</div>
</div>
