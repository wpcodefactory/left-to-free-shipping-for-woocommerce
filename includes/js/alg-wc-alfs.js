/**
 * Amount Left for Free Shipping for WooCommerce - JS.
 *
 * @version 3.0.5
 * @since   1.5.0
 * @author  WPFactory
 */

if (0 != alg_wc_alfs_object.store_notice_hide_ms) {
	var alg_wc_alfs_store_notice_timeout_handle = false;
	var alg_wc_alfs_store_notice_animation_timeout = false;
}

jQuery(function () {
	/**
	 * observe.
	 *
	 * @see https://www.javascripttutorial.net/javascript-dom/javascript-mutationobserver/.
	 *
	 * @version 2.2.4
	 * @since   2.2.4
	 *
	 * @param args
	 */
	function observe(args) {
		args = {
			selector: args.selector || '',
			disconnect: args.disconnect || false,
			observerArgs: args.observerArgs || {},
			callback: args.callback || function () {
			},
		};
		return new Promise((resolve) => {
			if (args.disconnect && document.querySelector(args.selector)) {
				return args.callback(document.querySelector(args.selector));
			}
			const observer = new MutationObserver(() => {
				const element = document.querySelector(args.selector);
				if (element) {
					args.callback(element);
					if (args.disconnect) {
						observer.disconnect();
					}
				}
			});
			observer.observe(document.body, args.observerArgs);
		});
	}

	/**
	 * get_left_to_free_shipping_closing_and_animation.
	 *
	 * @version 3.0.5
	 * @since   2.1.5
	 */
	function get_left_to_free_shipping_closing_and_animation() {
		if ('' === jQuery('#alg-wc-alfs-store-notice').text().trim()) {
			return; // Nothing to say: do not show an empty sticky bar.
		}
		if (0 != alg_wc_alfs_object.store_notice_hide_ms) {
			if (alg_wc_alfs_store_notice_timeout_handle) {
				clearTimeout(alg_wc_alfs_store_notice_timeout_handle);
			}
			if (alg_wc_alfs_store_notice_animation_timeout) {
				clearTimeout(alg_wc_alfs_store_notice_animation_timeout);
			}
			alg_wc_alfs_store_notice_animation_timeout = setTimeout(function () {
				jQuery('#alg-wc-alfs-store-notice').removeClass('animation');
			}, parseInt(alg_wc_alfs_object.store_notice_hide_ms) + parseInt(alg_wc_alfs_object.store_notice_animation_time_ms));
			alg_wc_alfs_store_notice_timeout_handle = setTimeout(function () {
				jQuery('#alg-wc-alfs-store-notice').hide();
			}, parseInt(alg_wc_alfs_object.store_notice_hide_ms) + parseInt(alg_wc_alfs_object.store_notice_animation_time_ms * 2));
		}
		jQuery('#alg-wc-alfs-store-notice').show();
		jQuery('#alg-wc-alfs-store-notice').addClass('animation');
	}

	/**
	 * get_left_to_free_shipping_ajax.
	 *
	 * @version 3.0.5
	 * @since   1.5.0
	 * @todo    [maybe] `dataType: "html"`?
	 */
	function get_left_to_free_shipping_ajax() {
		jQuery("span.alg_wc_left_to_free_shipping_ajax").each(function () {
			var data = {
				'action': 'alg_wc_left_to_free_shipping_ajax',
				'data-alg-wc-alfs': jQuery.parseJSON(jQuery(this).attr('data-alg-wc-alfs')),
			};
			jQuery.ajax({
				type: "POST",
				url: alg_wc_alfs_object.ajax_url,
				data: data,
				context: this,
				success: function (response) {
					if ('' != response) {
						// Only the sticky bar's own message shows or hides the sticky bar.
						var in_store_notice = jQuery(this).closest('#alg-wc-alfs-store-notice').length > 0;
						if ('{{{ALG_WC_ALFS_HIDE}}}' === response) {
							jQuery(this).html('');
							if (in_store_notice) {
								jQuery('#alg-wc-alfs-store-notice').hide();
							}
						} else {
							jQuery(this).html(response);
							if (in_store_notice) {
								get_left_to_free_shipping_closing_and_animation();
							}
						}
					}
				},
			});
		});
	}

	// Call ajax function.
	if (alg_wc_alfs_object.ajax_enabled) {
		jQuery(document.body).on(alg_wc_alfs_object.events.toString(), get_left_to_free_shipping_ajax);
		if (alg_wc_alfs_object.force_update) {
			jQuery(document).ready(function () {
				get_left_to_free_shipping_ajax();
			})
		}
	}

	// Call closing and animation.
	get_left_to_free_shipping_closing_and_animation();

	// Observe for content changes in WooCommerce cart/checkout block total.
	observe({
		selector: '.wc-block-components-totals-item__value',
		disconnect: false,
		observerArgs: {
			characterData: true,
			childList: false,
			subtree: true,
		},
		callback: function () {
			var event = new CustomEvent('alg_wc_alfs_wc_cart_checkout_updated_totals');
			document.body.dispatchEvent(event);
		}
	});
});