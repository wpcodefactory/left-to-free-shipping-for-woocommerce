/**
 * Free Shipping Bar: sticky bar close button and phone placement (storefront, only with a look picked),
 * and the Design page fields (admin: save on change, live preview, contrast check).
 *
 * @version 3.0.0
 * @since   3.0.0
 */
( function () {
	'use strict';

	var CLOSED_KEY = 'alfs-bar-closed';
	var CHECKOUT_BUTTONS = '.wc-block-cart__submit-button, .wc-proceed-to-checkout a, .checkout-button, #place_order, ' +
		'.wc-block-components-checkout-place-order-button, .wc-block-mini-cart__footer-checkout';

	/**
	 * Session flag for the closed sticky bar (storage can be blocked: then the bar just shows again on the next page).
	 */
	function isClosed() {
		try {
			return '1' === window.sessionStorage.getItem( CLOSED_KEY );
		} catch ( e ) {
			return false;
		}
	}
	function rememberClosed() {
		try {
			window.sessionStorage.setItem( CLOSED_KEY, '1' );
		} catch ( e ) {}
	}

	/**
	 * Sticky bar: close button (hidden for the session), lifted above fixed buttons on phones (the Cart block's
	 * "Proceed to checkout", a theme's bottom menu), out of the way while it would cover a checkout button, and a
	 * spacer so the end of the page is never under it.
	 */
	function sticky( cfg ) {
		var bar = document.getElementById( 'alg-wc-alfs-store-notice' );
		if ( ! bar || bar.getAttribute( 'data-alfs-bar-ready' ) ) {
			return;
		}
		bar.setAttribute( 'data-alfs-bar-ready', '1' );
		if ( isClosed() ) {
			bar.classList.add( 'alfs-bar-closed' );
			return;
		}
		var bottom = ( 'top' !== cfg.position );
		var spacer = null;
		if ( bottom && document.body ) {
			spacer = document.createElement( 'div' );
			spacer.className = 'alfs-bar-spacer';
			spacer.setAttribute( 'aria-hidden', 'true' );
			document.body.appendChild( spacer );
		}

		var button = document.createElement( 'button' );
		button.type = 'button';
		button.className = 'alfs-bar-close';
		button.setAttribute( 'aria-label', cfg.close || 'Close' );
		button.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg>';
		button.addEventListener( 'click', function () {
			bar.classList.add( 'alfs-bar-closed' );
			rememberClosed();
			place();
		} );
		bar.appendChild( button );

		function visible() {
			return ! bar.classList.contains( 'alfs-bar-closed' ) && 'none' !== window.getComputedStyle( bar ).display;
		}

		// Height of fixed elements sitting on the bottom edge of the screen (the bar itself hidden while checking).
		function fixedBottom() {
			if ( ! document.elementsFromPoint ) {
				return 0;
			}
			var height = window.innerHeight;
			var lift   = 0;
			var before = bar.style.visibility;
			bar.style.visibility = 'hidden';
			var found = document.elementsFromPoint( window.innerWidth / 2, height - 2 );
			bar.style.visibility = before;
			for ( var i = 0; i < found.length; i++ ) {
				for ( var node = found[ i ]; node && node !== document.body && node !== document.documentElement; node = node.parentElement ) {
					if ( node === bar || node === spacer ) {
						break;
					}
					if ( 'fixed' === window.getComputedStyle( node ).position ) {
						var rect = node.getBoundingClientRect();
						if ( rect.bottom >= height - 2 && rect.height < height / 2 ) {
							lift = Math.max( lift, height - rect.top );
						}
						break;
					}
				}
			}
			return Math.round( lift );
		}

		// True when the bar sits over a checkout button (it then steps aside until the button scrolls away).
		function coversCheckout() {
			var b = bar.getBoundingClientRect();
			var buttons = document.querySelectorAll( CHECKOUT_BUTTONS );
			for ( var i = 0; i < buttons.length; i++ ) {
				if ( bar.contains( buttons[ i ] ) ) {
					continue;
				}
				var r = buttons[ i ].getBoundingClientRect();
				if ( r.width > 0 && r.height > 0 && r.top < b.bottom && r.bottom > b.top && r.left < b.right && r.right > b.left ) {
					return true;
				}
			}
			return false;
		}

		function place() {
			var lift  = 0;
			var space = 0;
			var shown = visible();
			if ( bottom && shown ) {
				if ( window.innerWidth <= 782 ) {
					lift = fixedBottom();
				}
				space = bar.offsetHeight + lift;
			}
			bar.style.setProperty( '--alfs-bar-lift', lift + 'px' );
			bar.classList.toggle( 'alfs-bar-lifted', lift > 0 );
			bar.classList.toggle( 'alfs-bar-yield', shown && coversCheckout() );
			if ( spacer ) {
				spacer.style.height = space + 'px';
			}
		}

		var queued = false;
		function schedule() {
			if ( queued ) {
				return;
			}
			queued = true;
			window.requestAnimationFrame( function () {
				queued = false;
				place();
			} );
		}
		window.addEventListener( 'resize', schedule );
		window.addEventListener( 'scroll', schedule, { passive: true } );
		window.addEventListener( 'load', schedule );
		[ 300, 1000, 2500 ].forEach( function ( ms ) {
			window.setTimeout( schedule, ms );
		} );
		// The live refresh replaces the text (height), and carts show or hide their own fixed buttons (classes).
		if ( window.MutationObserver ) {
			new window.MutationObserver( schedule ).observe( bar, { childList: true, subtree: true, characterData: true } );
			new window.MutationObserver( schedule ).observe( document.body, { childList: true, subtree: true, attributes: true, attributeFilter: [ 'class', 'hidden' ] } );
		}
		place();
	}

	/**
	 * Contrast ratio (WCAG) of two #RRGGBB colours.
	 */
	function luminance( hex ) {
		var c = [ 1, 3, 5 ].map( function ( i ) {
			var v = parseInt( hex.substr( i, 2 ), 16 ) / 255;
			return v <= 0.03928 ? v / 12.92 : Math.pow( ( v + 0.055 ) / 1.055, 2.4 );
		} );
		return 0.2126 * c[ 0 ] + 0.7152 * c[ 1 ] + 0.0722 * c[ 2 ];
	}
	function contrast( a, b ) {
		var l1 = luminance( a );
		var l2 = luminance( b );
		return ( Math.max( l1, l2 ) + 0.05 ) / ( Math.min( l1, l2 ) + 0.05 );
	}

	/**
	 * Design page fields: every change saves through the plugin's settings endpoint and shows "Saved".
	 * Without JavaScript the same fields post with the "Save design" button.
	 */
	function design( root, cfg ) {
		var i18n  = cfg.i18n || {};
		var api   = ( window.alfsAdmin && window.alfsAdmin.rest && window.alfsAdmin.nonce ) ? window.alfsAdmin : cfg;
		var toast = root.querySelector( '.alfs-design-toast' );
		var HEX   = /^#[0-9a-f]{6}$/i;
		var timer = null;
		root.classList.add( 'is-js' );

		function say( text, bad ) {
			if ( window.alfsAdmin && 'function' === typeof window.alfsAdmin.toast ) {
				window.alfsAdmin.toast( text, bad ); // The screen's own toast.
				return;
			}
			if ( ! toast ) {
				return;
			}
			toast.textContent = text;
			toast.hidden = false;
			window.clearTimeout( timer );
			timer = window.setTimeout( function () {
				toast.hidden = true;
			}, 2400 );
		}

		function save( key, value ) {
			return window.fetch( api.rest + 'settings', {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': api.nonce },
				body: JSON.stringify( { key: key, value: value } )
			} ).then( function ( response ) {
				if ( ! response.ok ) {
					throw new Error( String( response.status ) );
				}
				say( i18n.saved || 'Saved' );
			} ).catch( function () {
				say( i18n.failed || 'Could not save.', true );
			} );
		}

		function hexOf( key ) {
			var input = root.querySelector( 'input.alfs-design-hex[data-alfs-key="' + key + '"]' );
			return input ? input.value.trim() : '';
		}

		function updateHints() {
			root.querySelectorAll( '[data-alfs-contrast]' ).forEach( function ( hint ) {
				var fg = hexOf( hint.getAttribute( 'data-alfs-fg' ) );
				var bg = hexOf( hint.getAttribute( 'data-alfs-bg' ) );
				if ( ! HEX.test( fg ) || ! HEX.test( bg ) ) {
					return;
				}
				var isBar  = ( 'bar' === hint.getAttribute( 'data-alfs-contrast' ) );
				var ratio  = Math.floor( contrast( fg, bg ) * 10 ) / 10;
				var ok     = ratio >= ( isBar ? 3 : 4.5 );
				var number = ratio.toLocaleString( document.documentElement.lang || undefined, { minimumFractionDigits: 1, maximumFractionDigits: 1 } );
				var word   = isBar ? ( ok ? i18n.seen : i18n.unseen ) : ( ok ? i18n.easy : i18n.hard );
				hint.textContent = ( i18n.ratio || '%s to 1' ).replace( '%s', number ) + ': ' + word;
				hint.classList.toggle( 'is-bad', ! ok );
			} );
		}

		// Looks. Settings and previews of one look only follow the picked look ('' is Plain).
		function showLook( value ) {
			document.querySelectorAll( '[data-alfs-look-only]' ).forEach( function ( el ) {
				el.hidden = ( 'plain' === el.getAttribute( 'data-alfs-look-only' ) ) ? '' !== value : '' === value;
			} );
			document.querySelectorAll( '[data-alfs-look-show]' ).forEach( function ( el ) {
				el.hidden = el.getAttribute( 'data-alfs-look-show' ) !== value;
			} );
		}
		root.querySelectorAll( 'input[data-alfs-key="design_preset"]' ).forEach( function ( radio ) {
			radio.addEventListener( 'change', function () {
				root.querySelectorAll( '.alfs-design-preset' ).forEach( function ( card ) {
					card.classList.toggle( 'on', card.contains( radio ) );
				} );
				showLook( radio.value );
				save( 'design_preset', radio.value );
			} );
		} );

		// Colours: preview while typing, save when the field is left or Enter is pressed.
		root.querySelectorAll( 'input.alfs-design-hex' ).forEach( function ( input ) {
			var swatch = root.querySelector( '[data-alfs-swatch-for="' + input.id + '"]' );
			var saved  = input.value.toUpperCase();
			function apply( commit ) {
				var value = input.value.trim();
				if ( value && '#' !== value.charAt( 0 ) ) {
					value = '#' + value;
				}
				var ok = HEX.test( value );
				input.setAttribute( 'aria-invalid', ok ? 'false' : 'true' );
				if ( ! ok ) {
					if ( commit ) {
						say( i18n.invalid || '#0B4F86', true );
					}
					return;
				}
				value = value.toUpperCase();
				root.style.setProperty( input.getAttribute( 'data-alfs-var' ), value );
				document.querySelectorAll( '[data-alfs-look-preview]' ).forEach( function ( box ) {
					box.style.setProperty( input.getAttribute( 'data-alfs-var' ), value );
				} );
				if ( swatch ) {
					swatch.value = value.toLowerCase();
				}
				updateHints();
				if ( commit && value !== saved ) {
					input.value = value;
					saved = value;
					save( input.getAttribute( 'data-alfs-key' ), value );
				}
			}
			input.addEventListener( 'input', function () {
				apply( false );
			} );
			input.addEventListener( 'change', function () {
				apply( true );
			} );
			if ( swatch ) {
				swatch.addEventListener( 'input', function () {
					input.value = swatch.value.toUpperCase();
					apply( false );
				} );
				swatch.addEventListener( 'change', function () {
					input.value = swatch.value.toUpperCase();
					apply( true );
				} );
			}
		} );

		// Switches and selects.
		root.querySelectorAll( 'input[type="checkbox"][data-alfs-key]' ).forEach( function ( box ) {
			box.addEventListener( 'change', function () {
				var state = box.parentNode.querySelector( '.state' );
				if ( state ) {
					state.textContent = box.checked ? ( i18n.on || 'On' ) : ( i18n.off || 'Off' );
				}
				save( box.getAttribute( 'data-alfs-key' ), box.checked ? 'yes' : 'no' );
			} );
		} );
		root.querySelectorAll( 'select[data-alfs-key]' ).forEach( function ( select ) {
			select.addEventListener( 'change', function () {
				save( select.getAttribute( 'data-alfs-key' ), select.value );
			} );
		} );

		// With JavaScript every field saves by itself: Enter in a colour field saves it instead of posting the form.
		root.addEventListener( 'submit', function ( event ) {
			event.preventDefault();
			var active = document.activeElement;
			if ( active && active.classList && active.classList.contains( 'alfs-design-hex' ) ) {
				active.dispatchEvent( new window.Event( 'change' ) );
			}
		} );
	}

	function boot() {
		if ( window.alfsBar ) {
			sticky( window.alfsBar );
		}
		var root = document.querySelector( '[data-alfs-design]' );
		if ( root && window.alfsDesign && ! root.classList.contains( 'is-js' ) ) {
			design( root, window.alfsDesign );
		}
	}

	// The sticky bar is printed before this script: set it up at once (no flash of a closed bar), the rest on ready.
	if ( window.alfsBar && document.getElementById( 'alg-wc-alfs-store-notice' ) ) {
		sticky( window.alfsBar );
	}
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
}() );
