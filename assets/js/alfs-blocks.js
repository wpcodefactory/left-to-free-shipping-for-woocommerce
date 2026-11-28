/**
 * Amount Left for Free Shipping for WooCommerce: message inside the Cart, Checkout and Mini-Cart blocks.
 *
 * The HTML comes from the server (Store API cart data, key `extensions['alg-wc-alfs']`), already escaped there.
 * Cart and Checkout: a fill for the order summary slot, re-rendered by WooCommerce on every cart change.
 * Mini-Cart: placed above the drawer buttons when the drawer opens, refreshed on cart events.
 *
 * @version 3.0.0
 * @since   3.0.0
 */
( function () {
	var cfg = window.alfsBlocks || {};
	var NS = cfg.ns || 'alg-wc-alfs';

	function pick( extensions, place ) {
		var data = extensions && extensions[ NS ];
		return ( data && 'string' === typeof data[ place ] ) ? data[ place ] : '';
	}

	function widgetOnPage() {
		return !! document.querySelector( '.alg_wc_widget_left_to_free_shipping' );
	}

	// Cart and Checkout blocks.
	if ( cfg.slot && window.wp && wp.plugins && window.wc && wc.blocksCheckout && wc.blocksCheckout.ExperimentalOrderMeta ) {
		var el = wp.element.createElement;
		var Fill = wc.blocksCheckout.ExperimentalOrderMeta;
		var Message = function ( props ) {
			var isCheckout = ( 'woocommerce/checkout' === props.context );
			if ( ! isCheckout && ( cfg.skipCart || widgetOnPage() ) ) {
				return null; // The page already shows the message (shortcode or widget): never twice.
			}
			var html = pick( props.extensions, isCheckout ? 'checkout' : 'cart' );
			if ( ! html ) {
				return null;
			}
			return el( 'div', {
				className: 'alg-wc-alfs-block alg-wc-alfs-block--' + ( isCheckout ? 'checkout' : 'cart' ),
				role: 'status',
				'aria-live': 'polite',
				dangerouslySetInnerHTML: { __html: html }
			} );
		};
		wp.plugins.registerPlugin( 'alg-wc-alfs', {
			scope: 'woocommerce-checkout',
			render: function () {
				return el( Fill, null, el( Message, null ) );
			}
		} );
	}

	// Mini-Cart block (block themes).
	if ( cfg.miniCart && window.fetch ) {
		var latest = null;
		var busy = false;

		function paint() {
			var footers = document.querySelectorAll( '.wc-block-mini-cart__footer' );
			for ( var i = 0; i < footers.length; i++ ) {
				var box = footers[ i ].querySelector( '.alg-wc-alfs-block--mini-cart' );
				if ( ! latest ) {
					if ( box ) {
						box.parentNode.removeChild( box );
					}
					continue;
				}
				if ( ! box ) {
					box = document.createElement( 'div' );
					box.className = 'alg-wc-alfs-block alg-wc-alfs-block--mini-cart';
					box.setAttribute( 'role', 'status' );
					box.setAttribute( 'aria-live', 'polite' );
					footers[ i ].insertBefore( box, footers[ i ].firstChild );
				}
				// Compare with what we wrote last, never with innerHTML: the browser serializes entities differently,
				// so an innerHTML check would always differ and rewrite the box on every mutation (endless loop).
				if ( box.getAttribute( 'data-alfs-html' ) !== latest ) {
					box.setAttribute( 'data-alfs-html', latest );
					box.innerHTML = latest;
				}
			}
		}

		function refresh() {
			if ( busy ) {
				return;
			}
			busy = true;
			fetch( cfg.cartUrl, { credentials: 'same-origin', headers: { Accept: 'application/json' } } )
				.then( function ( r ) { return r.ok ? r.json() : null; } )
				.then( function ( cart ) {
					latest = cart ? ( pick( cart.extensions, 'mini_cart' ) || null ) : null;
					paint();
				} )
				.catch( function () {} )
				.then( function () { busy = false; } );
		}

		document.body.addEventListener( 'wc-blocks_added_to_cart', refresh );
		document.body.addEventListener( 'wc-blocks_removed_from_cart', refresh );
		if ( window.jQuery ) {
			jQuery( document.body ).on( 'added_to_cart removed_from_cart updated_cart_totals', refresh );
		}
		new MutationObserver( function ( mutations ) {
			for ( var m = 0; m < mutations.length; m++ ) {
				var t = mutations[ m ].target;
				if ( t && t.closest && t.closest( '.alg-wc-alfs-block--mini-cart' ) ) {
					return; // Our own write.
				}
			}
			if ( document.querySelector( '.wc-block-mini-cart__footer' ) ) {
				if ( null === latest ) {
					refresh();
				} else {
					paint();
				}
			}
		} ).observe( document.body, { childList: true, subtree: true } );
	}
}() );
