/**
 * Amount Left for Free Shipping for WooCommerce - admin screen.
 *
 * Saves each setting on change through REST (alfs/v1/settings), shows a "Saved" toast, keeps previews live.
 * Only fields inside the screen's own forms (.alfs-form) save here; other modules save their own fields.
 *
 * @version 3.0.0
 * @since   3.0.0
 */
( function ( $ ) {
	'use strict';

	var cfg = window.alfsAdmin || {};
	var t = cfg.i18n || {};
	var app = document.getElementById( 'alfs-app' );
	if ( ! app ) {
		return;
	}
	app.classList.add( 'alfs-js' );

	// Phone: the tabs are one row to swipe; bring the open one into view.
	var tabs = app.querySelector( '.topbar .nav' );
	var openTab = tabs ? tabs.querySelector( 'a.on' ) : null;
	if ( openTab && tabs.scrollWidth > tabs.clientWidth ) {
		var tabsBox = tabs.getBoundingClientRect();
		var tabBox = openTab.getBoundingClientRect();
		tabs.scrollLeft += ( tabBox.left - tabsBox.left ) - ( tabsBox.width - tabBox.width ) / 2;
	}

	// ------------------------------------------------------------------------------------------------------------
	// Toast.
	// ------------------------------------------------------------------------------------------------------------
	var toastEl = document.getElementById( 'alfs-toast' );
	var toastTimer = null;
	function toast( text, bad ) {
		if ( ! toastEl ) {
			return;
		}
		toastEl.textContent = text;
		toastEl.classList.toggle( 'bad', !! bad );
		toastEl.setAttribute( 'role', bad ? 'alert' : 'status' );
		toastEl.hidden = false;
		clearTimeout( toastTimer );
		toastTimer = setTimeout( function () {
			toastEl.hidden = true;
		}, bad ? 6000 : 2200 );
	}

	// ------------------------------------------------------------------------------------------------------------
	// REST.
	// ------------------------------------------------------------------------------------------------------------
	function post( route, body ) {
		return fetch( ( cfg.rest || '' ) + route, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce || '' },
			body: JSON.stringify( body || {} )
		} ).then( function ( res ) {
			return res.json().catch( function () {
				return {};
			} ).then( function ( data ) {
				if ( ! res.ok ) {
					var err = new Error( ( data && data.message ) ? data.message : ( t.error || 'Error' ) );
					throw err;
				}
				return data;
			} );
		} );
	}

	function save( key, value ) {
		return post( 'settings', { key: key, value: value } );
	}

	// ------------------------------------------------------------------------------------------------------------
	// Field values and the "changed" state (native defaultValue / defaultChecked / defaultSelected).
	// ------------------------------------------------------------------------------------------------------------
	function valueOf( el ) {
		if ( el.hasAttribute( 'data-alfs-multi' ) ) {
			return Array.prototype.map.call( el.querySelectorAll( 'input[type=checkbox]:checked' ), function ( i ) {
				return i.value;
			} );
		}
		if ( el.hasAttribute( 'data-alfs-radio' ) ) {
			var c = el.querySelector( 'input:checked' );
			return c ? c.value : '';
		}
		if ( 'checkbox' === el.type ) {
			return el.checked ? 'yes' : 'no';
		}
		if ( 'SELECT' === el.tagName && el.multiple ) {
			return Array.prototype.map.call( el.selectedOptions || [], function ( o ) {
				return o.value;
			} );
		}
		return el.value;
	}

	function inputsOf( el ) {
		if ( el.hasAttribute( 'data-alfs-multi' ) || el.hasAttribute( 'data-alfs-radio' ) ) {
			return Array.prototype.slice.call( el.querySelectorAll( 'input' ) );
		}
		return [ el ];
	}

	function isDirty( el ) {
		return inputsOf( el ).some( function ( i ) {
			if ( 'checkbox' === i.type || 'radio' === i.type ) {
				return i.checked !== i.defaultChecked;
			}
			if ( 'SELECT' === i.tagName ) {
				return Array.prototype.some.call( i.options, function ( o ) {
					return o.selected !== o.defaultSelected;
				} );
			}
			if ( 'hidden' === i.type ) {
				return false;
			}
			return i.value !== i.defaultValue;
		} );
	}

	function commit( el, value ) {
		inputsOf( el ).forEach( function ( i ) {
			if ( 'checkbox' === i.type || 'radio' === i.type ) {
				i.defaultChecked = i.checked;
			} else if ( 'SELECT' === i.tagName ) {
				Array.prototype.forEach.call( i.options, function ( o ) {
					o.defaultSelected = o.selected;
				} );
			} else if ( 'hidden' !== i.type ) {
				if ( 'string' === typeof value && ( 'TEXTAREA' === i.tagName || 'INPUT' === i.tagName ) && i.value !== value && 'number' !== i.type ) {
					i.value = value; // Show what was stored (sanitized).
				}
				i.defaultValue = i.value;
			}
		} );
		el.removeAttribute( 'aria-invalid' );
	}

	function isOwn( el ) {
		return !! ( el && el.closest( '.alfs-form' ) );
	}

	function isPending( el ) {
		return undefined !== el.alfsPending && el.alfsPending === JSON.stringify( valueOf( el ) );
	}

	function saveField( el ) {
		var key = el.getAttribute( 'data-alfs-key' );
		el.alfsPending = JSON.stringify( valueOf( el ) ); // The same value is not sent twice while a save runs.
		// Saves of one field run one after the other, so an older text never lands after a newer one.
		var run = function () {
			var value = valueOf( el );
			return save( key, value ).then( function ( data ) {
				el.alfsPending = undefined;
				if ( JSON.stringify( valueOf( el ) ) === JSON.stringify( value ) ) {
					commit( el, data && 'value' in data ? data.value : undefined );
				}
				afterSave( key, data ? data.value : value, el );
				return data;
			}, function ( err ) {
				el.alfsPending = undefined;
				el.setAttribute( 'aria-invalid', 'true' );
				throw err;
			} );
		};
		var next = ( el.alfsChain || Promise.resolve() ).then( run, run );
		el.alfsChain = next.catch( function () {} );
		return next;
	}

	// ------------------------------------------------------------------------------------------------------------
	// Save on change.
	// ------------------------------------------------------------------------------------------------------------
	function onChange( e ) {
		var target = e.target;
		if ( ! target || target.classList.contains( 'swatch' ) ) {
			return;
		}
		var el = target.closest( '[data-alfs-key]' );
		if ( ! el || ! isOwn( el ) ) {
			return;
		}
		if ( 'checkbox' === el.type && 'switch' === el.getAttribute( 'role' ) ) {
			updateSwitch( el );
		}
		if ( ! isDirty( el ) || isPending( el ) ) {
			return;
		}
		saveField( el ).then( function () {
			toast( t.saved || 'Saved' );
		}, function ( err ) {
			toast( ( t.notSaved || 'Not saved' ) + ': ' + err.message, true );
		} );
	}
	if ( $ ) {
		$( app ).on( 'change', onChange ); // Also catches changes triggered by selectWoo.
	} else {
		app.addEventListener( 'change', onChange );
	}

	function updateSwitch( el ) {
		var label = el.closest( '.toggle' );
		var state = label ? label.querySelector( '.state' ) : null;
		if ( state ) {
			state.textContent = el.checked ? ( t.on || 'On' ) : ( t.off || 'Off' );
		}
	}

	// Enter in a text field saves the field instead of posting the whole form; "Save" buttons save every changed field.
	app.addEventListener( 'submit', function ( e ) {
		var form = e.target;
		if ( ! form.classList || ! form.classList.contains( 'alfs-form' ) ) {
			return;
		}
		e.preventDefault();
		saveAll( form );
	} );

	function saveAll( scope ) {
		var fields = Array.prototype.filter.call( scope.querySelectorAll( '[data-alfs-key]' ), function ( el ) {
			return isOwn( el ) && isDirty( el ) && ! isPending( el );
		} );
		if ( ! fields.length ) {
			var running = Array.prototype.some.call( scope.querySelectorAll( '[data-alfs-key]' ), isPending );
			if ( ! running ) {
				toast( t.nothing || 'Nothing to save' ); // A save already on its way shows its own toast.
			}
			return Promise.resolve();
		}
		var failed = null;
		var chain = Promise.resolve();
		fields.forEach( function ( el ) {
			chain = chain.then( function () {
				return saveField( el ).catch( function ( err ) {
					failed = failed || err;
				} );
			} );
		} );
		return chain.then( function () {
			if ( failed ) {
				toast( ( t.notSaved || 'Not saved' ) + ': ' + failed.message, true );
			} else {
				toast( t.saved || 'Saved' );
			}
		} );
	}

	// Public helpers for other modules (for example AI drafts placed into the message fields).
	cfg.save = save;
	cfg.saveAll = function ( scope ) {
		return saveAll( scope || app );
	};
	cfg.toast = toast;
	cfg.isDirty = isDirty;

	// ------------------------------------------------------------------------------------------------------------
	// After a save: keep previews and dependent parts in step.
	// ------------------------------------------------------------------------------------------------------------
	function afterSave( key ) {
		if ( /^mma_(roles|currencies|zones|shipping_methods|shipping_classes)$/.test( key ) ) {
			buildAmountRows();
		}
		if ( 'progressbar_enabled' === key ) {
			var on = 'yes' === valueOf( app.querySelector( '[data-alfs-key="progressbar_enabled"]' ) );
			toggleAll( '[data-alfs-pb]', on );
			toggleAll( '[data-alfs-pb-off]', ! on );
		}
		if ( 'almost_percent' === key ) {
			updateMessagePreviews();
		}
		app.dispatchEvent( new CustomEvent( 'alfs:saved', { detail: { key: key } } ) );
	}

	function toggleAll( selector, show ) {
		Array.prototype.forEach.call( app.querySelectorAll( selector ), function ( n ) {
			n.hidden = ! show;
		} );
	}

	// ------------------------------------------------------------------------------------------------------------
	// Message boxes: placeholders show as tags ("amount left") instead of codes. The textarea stays the saved field
	// and holds the codes; the box mirrors it. Without JavaScript the textarea shows as before.
	// ------------------------------------------------------------------------------------------------------------
	var TAGS = cfg.tags || {};
	var TAG_RE = /(%[a-z_]+%)/g;
	function tagNode( code ) {
		var span = document.createElement( 'span' );
		span.className = 'ph-tag';
		span.contentEditable = 'false';
		span.setAttribute( 'data-ph', code );
		span.title = code;
		span.textContent = TAGS[ code ];
		return span;
	}
	function tagFragment( text ) {
		var frag = document.createDocumentFragment();
		String( text ).split( TAG_RE ).forEach( function ( part ) {
			if ( '' === part ) {
				return;
			}
			frag.appendChild( Object.prototype.hasOwnProperty.call( TAGS, part ) ? tagNode( part ) : document.createTextNode( part ) );
		} );
		return frag;
	}
	function tagText( node ) {
		var out = '';
		Array.prototype.forEach.call( node.childNodes, function ( n ) {
			if ( 3 === n.nodeType ) {
				out += n.nodeValue;
			} else if ( 1 === n.nodeType ) {
				if ( n.hasAttribute( 'data-ph' ) ) {
					out += n.getAttribute( 'data-ph' );
				} else if ( 'BR' === n.nodeName ) {
					out += '\n';
				} else {
					var inner = tagText( n );
					if ( /^(DIV|P)$/.test( n.nodeName ) && out && ! /\n$/.test( out ) ) {
						out += '\n';
					}
					out += inner;
				}
			}
		} );
		return out;
	}
	function tagBox( area ) {
		var box = document.createElement( 'div' );
		var syncing = false;
		var focusValue = area.value;
		var range = null;
		box.className = 'ph-editor';
		box.contentEditable = 'true';
		box.spellcheck = true;
		box.setAttribute( 'role', 'textbox' );
		box.setAttribute( 'aria-multiline', 'true' );
		if ( document.getElementById( area.id + '-t' ) ) {
			box.setAttribute( 'aria-labelledby', area.id + '-t' );
		}
		if ( area.getAttribute( 'aria-describedby' ) ) {
			box.setAttribute( 'aria-describedby', area.getAttribute( 'aria-describedby' ) );
		}
		if ( area.placeholder ) {
			box.setAttribute( 'data-placeholder', area.placeholder );
		}
		function render() {
			box.textContent = '';
			box.appendChild( tagFragment( area.value ) );
			box.classList.toggle( 'alfs-ai-draft', area.classList.contains( 'alfs-ai-draft' ) );
		}
		function sync() {
			var value = tagText( box );
			if ( value === area.value ) {
				return;
			}
			syncing = true;
			area.value = value;
			area.dispatchEvent( new Event( 'input', { bubbles: true } ) ); // Previews.
			syncing = false;
		}
		function keepRange() {
			var sel = window.getSelection();
			if ( sel && sel.rangeCount && box.contains( sel.getRangeAt( 0 ).commonAncestorContainer ) ) {
				range = sel.getRangeAt( 0 ).cloneRange();
			}
		}
		function insertNodes( frag ) {
			var sel = window.getSelection();
			var r = ( sel && sel.rangeCount && box.contains( sel.getRangeAt( 0 ).commonAncestorContainer ) ) ? sel.getRangeAt( 0 ) : null;
			if ( ! r ) {
				r = document.createRange();
				r.selectNodeContents( box );
				r.collapse( false );
			}
			var last = frag.lastChild;
			r.deleteContents();
			r.insertNode( frag );
			if ( last ) {
				r.setStartAfter( last );
				r.collapse( true );
				sel.removeAllRanges();
				sel.addRange( r );
			}
			keepRange();
			sync();
		}
		box.insertTag = function ( code ) {
			var sel = window.getSelection();
			var inBox = sel.rangeCount && box.contains( sel.getRangeAt( 0 ).commonAncestorContainer );
			if ( document.activeElement !== box ) {
				box.focus();
			}
			if ( ! inBox && range && box.contains( range.commonAncestorContainer ) ) {
				sel.removeAllRanges();
				sel.addRange( range );
			}
			var at = ( sel.rangeCount && box.contains( sel.getRangeAt( 0 ).commonAncestorContainer ) ) ? sel.getRangeAt( 0 ) : null;
			var frag = document.createDocumentFragment();
			// A space before the tag when it would touch a word, as the old buttons did.
			var prev = at ? at.startContainer : box.lastChild;
			var prevText = '';
			if ( at && 3 === prev.nodeType ) {
				prevText = prev.nodeValue.slice( 0, at.startOffset );
			} else if ( ! at && prev ) {
				prevText = ( 3 === prev.nodeType ? prev.nodeValue : 'x' );
			}
			if ( /\S$/.test( prevText ) ) {
				frag.appendChild( document.createTextNode( ' ' ) );
			}
			frag.appendChild( TAGS[ code ] ? tagNode( code ) : document.createTextNode( code ) );
			insertNodes( frag );
			area.dispatchEvent( new Event( 'change', { bubbles: true } ) ); // Saves the text, as before.
			focusValue = area.value;
		};
		box.addEventListener( 'input', sync );
		box.addEventListener( 'keyup', keepRange );
		box.addEventListener( 'mouseup', keepRange );
		box.addEventListener( 'focus', function () {
			focusValue = area.value;
		} );
		box.addEventListener( 'blur', function () {
			keepRange();
			sync();
			if ( area.value !== focusValue ) {
				focusValue = area.value;
				area.dispatchEvent( new Event( 'change', { bubbles: true } ) ); // Saves when the box is left.
			}
			// Codes typed by hand become tags (only then, so a kept caret stays valid).
			var raw = false;
			Array.prototype.forEach.call( box.childNodes, function ( n ) {
				if ( 3 === n.nodeType ) {
					( n.nodeValue.match( TAG_RE ) || [] ).forEach( function ( code ) {
						raw = raw || Object.prototype.hasOwnProperty.call( TAGS, code );
					} );
				}
			} );
			if ( raw ) {
				render();
				range = null;
			}
		} );
		box.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' === e.key ) {
				e.preventDefault();
				document.execCommand( 'insertLineBreak' );
			}
		} );
		box.addEventListener( 'paste', function ( e ) {
			e.preventDefault();
			var text = ( e.clipboardData || window.clipboardData ).getData( 'text' ) || '';
			insertNodes( tagFragment( text ) );
		} );
		box.addEventListener( 'drop', function ( e ) {
			e.preventDefault();
		} );
		// Values set by other scripts (AI drafts, resets) show in the box.
		area.addEventListener( 'input', function () {
			if ( ! syncing ) {
				render();
			}
		} );
		var label = document.getElementById( area.id + '-t' );
		if ( label ) {
			label.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				box.focus();
			} );
		}
		render();
		area.hidden = true;
		area.parentNode.insertBefore( box, area.nextSibling );
		area.alfsTagBox = box;
	}
	// A click on "+ amount left" keeps the caret in the box.
	app.addEventListener( 'mousedown', function ( e ) {
		var b = e.target.closest ? e.target.closest( '[data-alfs-insert]' ) : null;
		var area = b ? document.getElementById( b.getAttribute( 'data-alfs-target' ) ) : null;
		if ( area && area.alfsTagBox ) {
			e.preventDefault();
		}
	} );
	if ( Object.keys( TAGS ).length && document.execCommand ) {
		var seenAreas = {};
		Array.prototype.forEach.call( app.querySelectorAll( '[data-alfs-insert][data-alfs-target]' ), function ( b ) {
			var id = b.getAttribute( 'data-alfs-target' );
			var area = document.getElementById( id );
			if ( area && 'TEXTAREA' === area.nodeName && ! seenAreas[ id ] ) {
				seenAreas[ id ] = true;
				tagBox( area );
			}
		} );
	}

	// ------------------------------------------------------------------------------------------------------------
	// Placeholder chips.
	// ------------------------------------------------------------------------------------------------------------
	app.addEventListener( 'click', function ( e ) {
		var chip = e.target.closest( '[data-alfs-insert]' );
		if ( chip ) {
			var area = document.getElementById( chip.getAttribute( 'data-alfs-target' ) );
			if ( area && area.alfsTagBox ) {
				area.alfsTagBox.insertTag( chip.getAttribute( 'data-alfs-insert' ) );
				return;
			}
			if ( area ) {
				var tag = chip.getAttribute( 'data-alfs-insert' );
				var start = typeof area.selectionStart === 'number' ? area.selectionStart : area.value.length;
				var end = typeof area.selectionEnd === 'number' ? area.selectionEnd : area.value.length;
				var before = area.value.slice( 0, start );
				var pad = before && ! /\s$/.test( before ) ? ' ' : '';
				area.value = before + pad + tag + area.value.slice( end );
				var caret = start + pad.length + tag.length;
				area.focus();
				area.setSelectionRange( caret, caret );
				area.dispatchEvent( new Event( 'input', { bubbles: true } ) );
				area.dispatchEvent( new Event( 'change', { bubbles: true } ) ); // Saves the text.
			}
			return;
		}

		var copy = e.target.closest( '[data-alfs-copy]' );
		if ( copy ) {
			var text = copy.getAttribute( 'data-alfs-copy' );
			var done = function () {
				toast( t.copied || 'Copied' );
			};
			if ( navigator.clipboard && window.isSecureContext ) {
				navigator.clipboard.writeText( text ).then( done, function () {
					toast( t.copyFailed || '', true );
				} );
			} else {
				var ta = document.createElement( 'textarea' );
				ta.value = text;
				ta.setAttribute( 'readonly', '' );
				ta.style.position = 'fixed';
				ta.style.opacity = '0';
				document.body.appendChild( ta );
				ta.select();
				try {
					document.execCommand( 'copy' );
					done();
				} catch ( err ) {
					toast( t.copyFailed || '', true );
				}
				document.body.removeChild( ta );
			}
			return;
		}

		var sample = e.target.closest( '[data-alfs-sample]' );
		if ( sample ) {
			var i = sample.getAttribute( 'data-alfs-sample' );
			Array.prototype.forEach.call( sample.parentNode.querySelectorAll( '[data-alfs-sample]' ), function ( b ) {
				var on = b === sample;
				b.classList.toggle( 'on', on );
				b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			} );
			Array.prototype.forEach.call( app.querySelectorAll( '[data-alfs-sample-box]' ), function ( box ) {
				box.hidden = box.getAttribute( 'data-alfs-sample-box' ) !== i;
			} );
			return;
		}

		var remove = e.target.closest( '[data-alfs-remove]' );
		if ( remove ) {
			var rkey = remove.getAttribute( 'data-alfs-remove' );
			post( 'settings', { key: rkey, value: null } ).then( function () {
				var row = remove.closest( 'tr' );
				if ( row ) {
					row.parentNode.removeChild( row );
				}
				var m = /^mma_roles_val\[(.*)\]$/.exec( rkey );
				if ( m && amountsData && amountsData.amounts ) {
					delete amountsData.amounts[ m[ 1 ] ];
				}
				toast( t.saved || 'Saved' );
			}, function ( err ) {
				toast( ( t.notSaved || 'Not saved' ) + ': ' + err.message, true );
			} );
		}
	} );

	// ------------------------------------------------------------------------------------------------------------
	// Colour fields: swatch and hex text stay in step.
	// ------------------------------------------------------------------------------------------------------------
	function fullHex( v ) {
		v = ( v || '' ).trim();
		var m = /^#([0-9a-f])([0-9a-f])([0-9a-f])$/i.exec( v );
		if ( m ) {
			return ( '#' + m[ 1 ] + m[ 1 ] + m[ 2 ] + m[ 2 ] + m[ 3 ] + m[ 3 ] ).toLowerCase();
		}
		return /^#[0-9a-f]{6}$/i.test( v ) ? v.toLowerCase() : '';
	}
	app.addEventListener( 'input', function ( e ) {
		var el = e.target;
		if ( el.classList.contains( 'swatch' ) && el.hasAttribute( 'data-alfs-swatch' ) ) {
			var text = document.getElementById( el.getAttribute( 'data-alfs-swatch' ) );
			if ( text ) {
				text.value = el.value;
				livePreview( text );
			}
			return;
		}
		if ( el.matches( '.color .input' ) ) {
			var hex = fullHex( el.value );
			var sw = el.parentNode.querySelector( '.swatch' );
			if ( hex && sw ) {
				sw.value = hex;
			}
		}
		livePreview( el );
	} );
	app.addEventListener( 'change', function ( e ) {
		var el = e.target;
		if ( el.classList.contains( 'swatch' ) && el.hasAttribute( 'data-alfs-swatch' ) ) {
			var text = document.getElementById( el.getAttribute( 'data-alfs-swatch' ) );
			if ( text ) {
				text.value = el.value;
				if ( $ ) {
					$( text ).trigger( 'change' );
				} else {
					text.dispatchEvent( new Event( 'change', { bubbles: true } ) );
				}
			}
		}
	} );
	// Make the swatch reachable by pointer only; keyboard users type the hex code (the swatch has tabindex -1).

	// ------------------------------------------------------------------------------------------------------------
	// Live previews.
	// ------------------------------------------------------------------------------------------------------------
	var price = cfg.price || {};
	function money( n ) {
		var d = parseInt( price.decimals, 10 );
		d = isNaN( d ) ? 2 : d;
		var neg = n < 0;
		var s = Math.abs( n ).toFixed( d ).split( '.' );
		s[ 0 ] = s[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, price.thou || '' );
		var num = s.join( price.dec || '.' );
		var out = ( price.format || '%1$s%2$s' ).replace( '%1$s', price.symbol || '' ).replace( '%2$s', num ).replace( /&nbsp;/g, ' ' );
		return ( neg ? '-' : '' ) + out;
	}
	function plain( html ) {
		var doc = new DOMParser().parseFromString( '<div>' + html + '</div>', 'text/html' );
		return doc.body.textContent || '';
	}
	function previewNode( text, total, goal, withBar ) {
		var left = Math.max( 0, goal - total );
		var parts = String( text ).split( '%progress_bar%' );
		var frag = document.createDocumentFragment();
		parts.forEach( function ( part, idx ) {
			var s = part
				.replace( /%amount_left_for_free_shipping_raw%/g, String( left ) )
				.replace( /%free_shipping_min_amount_raw%/g, String( goal ) )
				.replace( /%current_cart_total_raw%/g, String( total ) )
				.replace( /%amount_left_for_free_shipping%/g, money( left ) )
				.replace( /%free_shipping_min_amount%/g, money( goal ) )
				.replace( /%current_cart_total%/g, money( total ) );
			s = plain( s );
			if ( s ) {
				frag.appendChild( document.createTextNode( s ) );
			}
			if ( idx < parts.length - 1 && withBar && left > 0 && goal > 0 ) {
				var bar = document.createElement( 'div' );
				bar.className = 'alg-wc-alfs-progress';
				var fill = document.createElement( 'div' );
				fill.className = 'alg-wc-alfs-progress-bar';
				fill.style.width = Math.round( total / goal * 100 ) + '%';
				bar.appendChild( fill );
				frag.appendChild( bar );
			}
		} );
		return frag;
	}
	function fieldValue( key ) {
		var el = app.querySelector( '[data-alfs-key="' + key + '"]' );
		return el ? valueOf( el ) : null;
	}
	function updateMessagePreviews() {
		var box = app.querySelector( '[data-alfs-goal]' );
		if ( ! box ) {
			return;
		}
		var goal = parseFloat( box.getAttribute( 'data-alfs-goal' ) ) || 50;
		var bar = 'yes' === ( box.getAttribute( 'data-alfs-pb-state' ) || 'yes' );
		Array.prototype.forEach.call( box.querySelectorAll( '[data-alfs-preview]' ), function ( node ) {
			var key = node.getAttribute( 'data-alfs-preview' );
			var text = fieldValue( key );
			if ( 'info_content_almost' === key && ! text ) {
				text = fieldValue( 'info_content_cart' );
			}
			if ( null === text ) {
				return;
			}
			var total = parseFloat( node.getAttribute( 'data-alfs-total' ) ) || 0;
			node.textContent = '';
			node.appendChild( previewNode( text, total, goal, bar ) );
		} );
	}
	function contrast( a, b ) {
		function lum( hex ) {
			hex = fullHex( hex );
			if ( ! hex ) {
				return null;
			}
			var c = [ 1, 3, 5 ].map( function ( i ) {
				var v = parseInt( hex.substr( i, 2 ), 16 ) / 255;
				return v <= 0.03928 ? v / 12.92 : Math.pow( ( v + 0.055 ) / 1.055, 2.4 );
			} );
			return 0.2126 * c[ 0 ] + 0.7152 * c[ 1 ] + 0.0722 * c[ 2 ];
		}
		var l1 = lum( a );
		var l2 = lum( b );
		if ( null === l1 || null === l2 ) {
			return null;
		}
		return ( Math.max( l1, l2 ) + 0.05 ) / ( Math.min( l1, l2 ) + 0.05 );
	}
	function updateDesignPreview() {
		var box = app.querySelector( '[data-alfs-design-preview]' );
		if ( ! box ) {
			return;
		}
		var map = {
			progressbar_background_color: [ '--alfs-pb-bg', '' ],
			progressbar_foreground_color: [ '--alfs-pb-fg', '' ],
			progressbar_height: [ '--alfs-pb-h', 'px' ],
			info_back_color_store_notice: [ '--alfs-sn-bg', '' ],
			info_text_color_store_notice: [ '--alfs-sn-fg', '' ],
			info_font_size_store_notice: [ '--alfs-sn-size', 'px' ],
			info_font_weight_store_notice: [ '--alfs-sn-weight', '' ],
			info_text_align_store_notice: [ '--alfs-sn-align', '' ]
		};
		Object.keys( map ).forEach( function ( key ) {
			var v = fieldValue( key );
			if ( null === v || '' === v ) {
				return;
			}
			if ( /color/.test( key ) && ! fullHex( v ) ) {
				return;
			}
			box.style.setProperty( map[ key ][ 0 ], v + map[ key ][ 1 ] );
		} );
		var out = box.querySelector( '[data-alfs-contrast-out]' );
		var ratio = contrast( fieldValue( 'info_text_color_store_notice' ), fieldValue( 'info_back_color_store_notice' ) );
		if ( out && null !== ratio ) {
			var shown = ( Math.floor( ratio * 10 ) / 10 ).toFixed( 1 );
			out.textContent = ( ratio >= 4.5 ? ( t.contrastOk || '%s' ) : ( t.contrastLo || '%s' ) ).replace( '%s', shown );
			out.classList.toggle( 'warn-text', ratio < 4.5 );
		}
	}
	function livePreview( el ) {
		var key = el && el.getAttribute ? el.getAttribute( 'data-alfs-key' ) : '';
		if ( ! key ) {
			return;
		}
		if ( /^info_content_|^default_notice_content$/.test( key ) ) {
			updateMessagePreviews();
		}
		updateDesignPreview();
	}
	updateDesignPreview();

	// ------------------------------------------------------------------------------------------------------------
	// Amounts: rebuild the rows when groups change.
	// ------------------------------------------------------------------------------------------------------------
	var amountsData = null;
	var dataEl = document.getElementById( 'alfs-amounts-data' );
	if ( dataEl ) {
		try {
			amountsData = JSON.parse( dataEl.textContent );
		} catch ( err ) {
			amountsData = null;
		}
	}
	function buildAmountRows() {
		var body = app.querySelector( '[data-alfs-amount-rows]' );
		if ( ! body || ! amountsData ) {
			return;
		}
		// Keep typed values of rows on the page.
		Array.prototype.forEach.call( body.querySelectorAll( '[data-alfs-amount-row] input' ), function ( input ) {
			var m = /^mma_roles_val\[(.*)\]$/.exec( input.getAttribute( 'data-alfs-key' ) || '' );
			if ( m && input.defaultValue === input.value ) {
				amountsData.amounts[ m[ 1 ] ] = input.value;
			}
		} );
		var combos = [ { key: [], label: [] } ];
		Object.keys( amountsData.types ).forEach( function ( type ) {
			var field = fieldValue( 'mma_' + type );
			var selected = Array.isArray( field ) ? field : amountsData.types[ type ].selected;
			amountsData.types[ type ].selected = selected;
			if ( ! selected.length ) {
				return;
			}
			var next = [];
			combos.forEach( function ( c ) {
				selected.forEach( function ( v ) {
					next.push( {
						key: c.key.concat( [ ( 'roles' === type ? '' : type + ':' ) + v ] ),
						label: c.label.concat( [ amountsData.types[ type ].choices[ v ] || v ] )
					} );
				} );
			} );
			combos = next;
		} );
		var rows = [];
		var seen = {};
		combos.forEach( function ( c ) {
			if ( c.key.length ) {
				var k = c.key.join( '|' );
				seen[ k ] = true;
				rows.push( { sub: k, label: c.label.join( ', ' ), used: true } );
			}
		} );
		Object.keys( amountsData.amounts || {} ).forEach( function ( k ) {
			if ( seen[ k ] ) {
				return;
			}
			if ( ! amountsData.pro && /(^|\|)(shipping_methods|shipping_classes):/.test( k ) ) {
				return;
			}
			var label = k.split( '|' ).map( function ( part ) {
				var bits = part.split( ':' );
				var type = bits.length > 1 ? bits.shift() : 'roles';
				var val = bits.join( ':' );
				return ( amountsData.types[ type ] && amountsData.types[ type ].choices[ val ] ) || val;
			} ).join( ', ' );
			rows.push( { sub: k, label: label, used: false } );
		} );
		Array.prototype.forEach.call( body.querySelectorAll( '[data-alfs-amount-row]' ), function ( tr ) {
			tr.parentNode.removeChild( tr );
		} );
		rows.forEach( function ( r ) {
			var key = 'mma_roles_val[' + r.sub + ']';
			var tr = document.createElement( 'tr' );
			tr.setAttribute( 'data-alfs-amount-row', r.sub );
			var td1 = document.createElement( 'td' );
			td1.appendChild( document.createTextNode( r.label ) );
			if ( ! r.used ) {
				var hint = document.createElement( 'div' );
				hint.className = 'hint';
				hint.textContent = t.notUsed || '';
				td1.appendChild( hint );
			}
			var td2 = document.createElement( 'td' );
			var input = document.createElement( 'input' );
			input.type = 'number';
			input.className = 'input amount';
			input.step = 'any';
			input.min = '-1';
			input.name = 'alfs[mma_roles_val][' + r.sub + ']';
			input.setAttribute( 'data-alfs-key', key );
			input.placeholder = t.useAbove || '';
			input.setAttribute( 'aria-label', ( t.amountFor || '%s' ).replace( '%s', r.label ) );
			var v = amountsData.amounts[ r.sub ];
			input.value = ( undefined === v || null === v ) ? '' : String( v );
			input.defaultValue = input.value;
			td2.appendChild( input );
			var td3 = document.createElement( 'td' );
			if ( ! r.used ) {
				var btn = document.createElement( 'button' );
				btn.type = 'button';
				btn.className = 'btn btn-danger btn-sm';
				btn.setAttribute( 'data-alfs-remove', key );
				btn.textContent = t.remove || 'Remove';
				td3.appendChild( btn );
			}
			tr.appendChild( td1 );
			tr.appendChild( td2 );
			tr.appendChild( td3 );
			body.appendChild( tr );
		} );
	}
	// Remember values saved in the table, so a rebuild keeps them.
	app.addEventListener( 'change', function ( e ) {
		var key = e.target && e.target.getAttribute ? e.target.getAttribute( 'data-alfs-key' ) || '' : '';
		var m = /^mma_roles_val\[(.*)\]$/.exec( key );
		if ( m && amountsData ) {
			amountsData.amounts[ m[ 1 ] ] = e.target.value;
		}
	} );

	// ------------------------------------------------------------------------------------------------------------
	// Enhanced multi-selects (long lists).
	// ------------------------------------------------------------------------------------------------------------
	if ( $ && $.fn && ( $.fn.selectWoo || $.fn.select2 ) ) {
		$( app ).find( 'select[data-alfs-enhance]' ).each( function () {
			var $s = $( this );
			var fn = $.fn.selectWoo ? 'selectWoo' : 'select2';
			$s[ fn ]( {
				width: '100%',
				placeholder: $s.attr( 'data-placeholder' ) || '',
				allowClear: false,
				dropdownParent: $( app )
			} );
			// Give the enhanced box the name of the original field.
			var label = this.id ? document.querySelector( 'label[for="' + this.id + '"]' ) : null;
			var name = this.getAttribute( 'aria-label' ) || ( label ? label.textContent.trim() : '' );
			var named = function () {
				var $box = $s.next( '.select2' );
				$box.find( '.select2-selection' ).attr( 'aria-label', name );
				$box.find( '.select2-search__field' ).attr( 'aria-label', name );
			};
			if ( name ) {
				named();
				$s.on( 'change', function () {
					window.setTimeout( named, 0 ); // The search field is drawn again after each pick.
				} );
			}
		} );
	}

	// ------------------------------------------------------------------------------------------------------------
	// Reset with a confirm dialog.
	// ------------------------------------------------------------------------------------------------------------
	var resetForm = app.querySelector( '[data-alfs-reset]' );
	var dialog = document.getElementById( 'alfs-reset-dialog' );
	if ( resetForm && dialog && 'function' === typeof dialog.showModal ) {
		var box = resetForm.querySelector( 'input[name="alfs_reset_confirm"]' );
		if ( box ) {
			box.required = false;
		}
		var opener = null;
		resetForm.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			opener = document.activeElement;
			dialog.showModal();
			var cancel = dialog.querySelector( '[data-alfs-dialog-cancel]' );
			if ( cancel ) {
				cancel.focus();
			}
		} );
		dialog.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '[data-alfs-dialog-cancel]' ) ) {
				dialog.close();
			} else if ( e.target.closest( '[data-alfs-dialog-confirm]' ) ) {
				var btn = e.target.closest( '[data-alfs-dialog-confirm]' );
				btn.disabled = true;
				post( 'reset', {} ).then( function () {
					dialog.close();
					toast( t.resetDone || '' );
					window.setTimeout( function () {
						window.location.reload();
					}, 900 );
				}, function ( err ) {
					btn.disabled = false;
					dialog.close();
					toast( ( t.notSaved || 'Not saved' ) + ': ' + err.message, true );
				} );
			}
		} );
		dialog.addEventListener( 'close', function () {
			if ( opener && opener.focus ) {
				opener.focus();
			}
		} );
	}

	// ------------------------------------------------------------------------------------------------------------
	// Where to show: the store's own cart and checkout in a frame, with a tag on every place the bar can go.
	// The page in the frame reports the places it shows; a click on a tag picks that place here.
	// ------------------------------------------------------------------------------------------------------------
	var pv = app.querySelector( '[data-alfs-pv]' );
	if ( pv ) {
		var pvFrame = pv.querySelector( 'iframe' );
		var pvWrap = pv.querySelector( '.pv-wrap' );
		var pvStatus = pv.querySelector( '[data-alfs-pv-status]' );
		var pvNote = pv.querySelector( '[data-alfs-pv-note]' );
		var pvOpen = app.querySelector( '[data-alfs-pv-open]' );
		var pvRadio = pv.querySelector( 'input[name="alfs-pv-page"]:checked' );
		var pvPage = pvRadio ? pvRadio.value : ( pv.hasAttribute( 'data-src-cart' ) ? 'cart' : 'checkout' );
		var pvSeen = {};
		var pvTimer = null;
		var pvWidth = 1000;
		var pvSrc = function ( page ) {
			return pv.getAttribute( 'data-src-' + page ) || '';
		};
		var pvOrigin = function () {
			try {
				return new URL( pvSrc( pvPage ), window.location.href ).origin;
			} catch ( err ) {
				return window.location.origin;
			}
		};
		var pvT = function ( key, page ) {
			return t[ key + ( page ? ( 'cart' === page ? 'Cart' : 'Checkout' ) : '' ) ] || '';
		};
		var pvFit = function () {
			var s = Math.min( 1, pvWrap.clientWidth / pvWidth ) || 1;
			pvFrame.style.width = pvWidth + 'px';
			pvFrame.style.height = Math.ceil( pvWrap.clientHeight / s ) + 'px';
			pvFrame.style.transform = 'scale(' + s + ')';
		};
		var pvMark = function ( page ) {
			var sel = app.querySelector( 'select[data-alfs-key="info_position_' + page + '"]' );
			var warn = app.querySelector( '[data-alfs-pv-warn="' + page + '"]' );
			var list = pvSeen[ page ];
			var shown = {};
			if ( ! sel ) {
				return;
			}
			( list || [] ).forEach( function ( p ) {
				if ( p.shown ) {
					shown[ p.place ] = true;
				}
			} );
			var missing = function ( place ) {
				return !! list && ! shown[ place ] && 'woocommerce_cart_is_empty' !== place;
			};
			Array.prototype.forEach.call( sel.options, function ( o ) {
				if ( undefined === o.alfsLabel ) {
					o.alfsLabel = o.textContent;
				}
				o.textContent = missing( o.value ) ? o.alfsLabel + ' ' + pvT( 'pvMissing', page ) : o.alfsLabel;
			} );
			if ( warn ) {
				var sw = app.querySelector( '[data-alfs-key="info_enabled_' + page + '"]' );
				warn.textContent = pvT( 'pvWarn', page );
				warn.hidden = ! ( sw && sw.checked && missing( sel.value ) );
			}
		};
		var pvLoad = function ( page ) {
			var src = pvSrc( page );
			pvPage = page;
			pvStatus.hidden = false;
			pvStatus.textContent = pvT( 'pvLoading', page );
			pvNote.textContent = '';
			if ( pvOpen ) {
				pvOpen.href = src;
			}
			pvFit();
			pvFrame.src = src;
			window.clearTimeout( pvTimer );
			pvTimer = window.setTimeout( function () {
				pvStatus.textContent = pvT( 'pvBlocked' );
			}, 20000 );
		};
		window.addEventListener( 'message', function ( e ) {
			var d = e.data;
			if ( e.source !== pvFrame.contentWindow || e.origin !== pvOrigin() || ! d || 'object' !== typeof d ) {
				return;
			}
			if ( 'pick' === d.alfs && 'string' === typeof d.place ) {
				var sel = app.querySelector( 'select[data-alfs-key="info_position_' + pvPage + '"]' );
				if ( sel && sel.value !== d.place ) {
					sel.value = d.place;
					if ( sel.value === d.place ) {
						if ( $ ) {
							$( sel ).trigger( 'change' );
						} else {
							sel.dispatchEvent( new Event( 'change', { bubbles: true } ) );
						}
					}
				}
				return;
			}
			if ( 'places' !== d.alfs || ! Array.isArray( d.places ) ) {
				return;
			}
			window.clearTimeout( pvTimer );
			pvStatus.hidden = true;
			if ( d.empty ) {
				pvSeen[ pvPage ] = null;
				pvNote.textContent = pvT( 'pvEmpty' );
			} else if ( '1' === pv.getAttribute( 'data-block-' + pvPage ) || d.block ) {
				pvSeen[ pvPage ] = null;
				pvNote.textContent = pvT( 'pvBlock', pvPage );
			} else if ( d.page === pvPage ) {
				pvSeen[ pvPage ] = d.places;
				var some = d.places.some( function ( p ) {
					return p.shown;
				} );
				var all = d.places.every( function ( p ) {
					return p.shown;
				} );
				pvNote.textContent = some ? pvT( all ? 'pvTags' : 'pvTagsMissing' ) : pvT( 'pvNone' );
			}
			pvMark( pvPage );
		} );
		pv.addEventListener( 'change', function ( e ) {
			if ( 'alfs-pv-page' === e.target.name ) {
				pvLoad( e.target.value );
			}
		} );
		app.addEventListener( 'change', function ( e ) {
			var m = /^info_(position|enabled)_(cart|checkout)$/.exec( ( e.target && e.target.getAttribute && e.target.getAttribute( 'data-alfs-key' ) ) || '' );
			if ( m ) {
				pvMark( m[ 2 ] );
			}
		} );
		app.addEventListener( 'alfs:saved', function ( e ) {
			var m = /^info_(position|enabled|priority)_(cart|checkout)$/.exec( ( e.detail && e.detail.key ) || '' );
			if ( ! m || ! pvSrc( m[ 2 ] ) ) {
				return;
			}
			var radio = pv.querySelector( 'input[name="alfs-pv-page"][value="' + m[ 2 ] + '"]' );
			if ( radio ) {
				radio.checked = true;
			}
			pvLoad( m[ 2 ] );
		} );
		window.addEventListener( 'resize', pvFit );
		pvLoad( pvPage );
	}

	// Collapsed "More settings" opens when a link points into it.
	if ( window.location.hash ) {
		var target = document.getElementById( window.location.hash.slice( 1 ) );
		var details = target ? target.closest( 'details' ) : null;
		if ( details ) {
			details.open = true;
		}
	}
}( window.jQuery ) );
