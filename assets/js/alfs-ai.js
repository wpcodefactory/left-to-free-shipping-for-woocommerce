/**
 * Free Shipping Bar: AI on WPFactory AI credits (suggested amounts per zone, message drafts).
 *
 * Talks to the REST routes alfs/v1/ai/*. Nothing is sent until someone clicks an AI button. Message drafts go into
 * the Messages fields (found by their data-alfs-key) and are not saved until the merchant saves.
 *
 * @version 3.0.0
 * @since   3.0.0
 */
( function () {
	'use strict';

	var cfg = window.alfsAI || {};
	var t = cfg.i18n || {};
	if ( ! cfg.rest || ! window.fetch ) {
		return;
	}

	/* Helpers ---------------------------------------------------------------------------------------------------- */

	function fmt( str ) {
		var args = arguments;
		var i = 0;
		return String( str ).replace( /%(\d+\$)?[sd]/g, function ( m, pos ) {
			var n = pos ? parseInt( pos, 10 ) : ++i;
			return ( undefined !== args[ n ] ? args[ n ] : '' );
		} );
	}

	function el( tag, attrs, kids ) {
		var node = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( k ) {
			if ( 'text' === k ) {
				node.textContent = attrs[ k ];
			} else if ( 'className' === k ) {
				node.className = attrs[ k ];
			} else if ( null !== attrs[ k ] && undefined !== attrs[ k ] && false !== attrs[ k ] ) {
				node.setAttribute( k, true === attrs[ k ] ? '' : attrs[ k ] );
			}
		} );
		( kids || [] ).forEach( function ( kid ) {
			if ( kid ) {
				node.appendChild( 'string' === typeof kid ? document.createTextNode( kid ) : kid );
			}
		} );
		return node;
	}

	function url( path, query ) {
		var u = cfg.rest + path;
		if ( query ) {
			u += ( -1 === u.indexOf( '?' ) ? '?' : '&' ) + query;
		}
		return u;
	}

	function api( path, body, method, query ) {
		var opts = {
			method: method || 'POST',
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': cfg.nonce }
		};
		if ( body ) {
			opts.headers[ 'Content-Type' ] = 'application/json';
			opts.body = JSON.stringify( body );
		}
		return fetch( url( path, query ), opts ).then( function ( r ) {
			return r.json().catch( function () {
				return {};
			} ).then( function ( d ) {
				if ( ! r.ok ) {
					var e = new Error( d && d.message ? d.message : t.error );
					e.data = d || {};
					throw e;
				}
				return d;
			} );
		} );
	}

	function busy( btn, on, label ) {
		if ( ! btn ) {
			return;
		}
		if ( on ) {
			btn.disabled = true;
			btn.setAttribute( 'aria-busy', 'true' );
			btn._alfsLabel = btn.innerHTML;
			btn.textContent = '';
			btn.appendChild( el( 'span', { className: 'alfs-ai-spin', 'aria-hidden': 'true' } ) );
			btn.appendChild( document.createTextNode( label || t.asking ) );
		} else {
			btn.disabled = false;
			btn.removeAttribute( 'aria-busy' );
			if ( btn._alfsLabel ) {
				btn.innerHTML = btn._alfsLabel;
			}
		}
	}

	// A plain banner in the scope's live region: kind ok, warn or info; an optional link (Turn on AI, Buy credits)
	// or button (Undo).
	function note( scope, kind, message, action ) {
		var box = scope && scope.querySelector( '[data-alfs-ai-note]' );
		if ( ! box ) {
			return;
		}
		box.textContent = '';
		if ( ! message ) {
			return;
		}
		var banner = el( 'div', { className: 'banner banner-' + kind }, [ el( 'span', { text: message } ) ] );
		if ( action ) {
			banner.appendChild( action );
		}
		box.appendChild( banner );
	}

	function errorNote( scope, err ) {
		var d = ( err && err.data ) || {};
		var link = null;
		if ( d.link && d.label ) {
			link = el( 'a', { className: 'btn btn-secondary btn-sm', href: d.link, text: d.label } );
		}
		note( scope, 'warn', ( err && err.message ) || t.error, link );
	}

	// AI is not turned on: say so at once, without a request.
	function notReady( scope ) {
		if ( '1' === String( cfg.ready ) ) {
			return false;
		}
		var nr = cfg.notReady || {};
		var err = new Error( nr.message || t.error );
		err.data = nr;
		errorNote( scope, err );
		return true;
	}

	function updatePill( data ) {
		if ( ! data || ! data.balance_text ) {
			return;
		}
		document.querySelectorAll( '[data-alfs-ai-pill] a' ).forEach( function ( a ) {
			a.textContent = data.balance_text;
		} );
	}

	function chargedText( data ) {
		return ( data && data.credits_text ) ? ' ' + data.credits_text : '';
	}

	/* Layout: panels printed in a page head move below it ---------------------------------------------------- */

	document.querySelectorAll( '[data-alfs-ai-move]' ).forEach( function ( card ) {
		var head = card.closest( '.page-head' );
		if ( head && head.parentNode ) {
			head.parentNode.insertBefore( card, head.nextSibling );
		}
		if ( card.hasAttribute( 'data-alfs-ai-has-recent' ) ) {
			card.hidden = false;
		}
	} );

	/* Local numbers ---------------------------------------------------------------------------------------------- */

	function loadStats( scope, fresh ) {
		var body = scope && scope.querySelector( '[data-alfs-ai-stats]' );
		if ( ! body ) {
			return Promise.resolve();
		}
		body.setAttribute( 'aria-busy', 'true' );
		return api( 'ai/stats', null, 'GET', fresh ? 'fresh=1' : '' ).then( function ( d ) {
			body.innerHTML = d.html; // Built and escaped by the server.
			body.removeAttribute( 'aria-busy' );
			body.removeAttribute( 'data-alfs-ai-load' );
		} ).catch( function ( err ) {
			body.removeAttribute( 'aria-busy' );
			errorNote( scope, err );
		} );
	}

	document.querySelectorAll( '[data-alfs-ai-load]' ).forEach( function ( body ) {
		loadStats( body.closest( '[data-alfs-ai-scope]' ), false );
	} );

	function threshScopes() {
		return Array.prototype.slice.call( document.querySelectorAll( '[data-alfs-ai-scope="threshold"]' ) );
	}

	/* A1: suggested amounts -------------------------------------------------------------------------------------- */

	function recentItem( entry ) {
		return el( 'li', {}, [
			el( 'span', { text: entry.text } ),
			el( 'button', { type: 'button', className: 'btn btn-text btn-sm', 'data-alfs-ai-undo': entry.id, text: t.undo } )
		] );
	}

	function addRecent( entry ) {
		threshScopes().forEach( function ( scope ) {
			var box = scope.querySelector( '[data-alfs-ai-recent]' );
			if ( box ) {
				box.querySelector( 'ul' ).insertBefore( recentItem( entry ), box.querySelector( 'ul' ).firstChild );
				box.hidden = false;
			}
		} );
	}

	function removeRecent( id ) {
		document.querySelectorAll( '[data-alfs-ai-undo="' + id + '"]' ).forEach( function ( btn ) {
			var box = btn.closest( '[data-alfs-ai-recent]' );
			btn.closest( 'li' ).remove();
			if ( box && ! box.querySelector( 'li' ) ) {
				box.hidden = true;
			}
		} );
	}

	function resultRow( scope, z ) {
		var muted = ( 'suggested' !== z.state );
		var row = el( 'div', { className: 'alfs-ai-result' + ( muted ? ' is-muted' : '' ), 'data-zone': z.zone_id } );
		var head = el( 'div', { className: 'alfs-ai-result-head' }, [ el( 'b', { text: z.name } ) ] );
		if ( z.confidence_label ) {
			head.appendChild( el( 'span', { className: 'chip ' + ( 'high' === z.confidence ? 'chip-ok' : ( 'medium' === z.confidence ? 'chip-info' : 'chip-neutral' ) ), text: z.confidence_label } ) );
		}
		row.appendChild( head );
		if ( 'suggested' === z.state || 'same' === z.state ) {
			row.appendChild( el( 'p', { className: 'alfs-ai-amounts' }, [
				el( 'span', {}, [ t.now + ' ', el( 'b', { text: z.current_text } ) ] ),
				el( 'span', {}, [ t.suggested + ' ', el( 'b', { text: z.suggested_text } ) ] )
			] ) );
		}
		if ( 'same' === z.state ) {
			row.appendChild( el( 'p', { className: 'alfs-ai-same', text: t.same } ) );
		}
		if ( z.reason ) {
			row.appendChild( el( 'p', { text: z.reason } ) );
		}
		if ( z.expected ) {
			row.appendChild( el( 'p', { className: 'hint', text: z.expected } ) );
		}
		if ( 'suggested' === z.state && z.can_apply ) {
			var use = el( 'button', { type: 'button', className: 'btn btn-secondary btn-sm', text: t.use } );
			var keep = el( 'button', { type: 'button', className: 'btn btn-text btn-sm', text: t.keep } );
			use.addEventListener( 'click', function () {
				if ( ! window.confirm( fmt( t.confirm, z.name, z.current_text, z.suggested_text ) ) ) {
					return;
				}
				busy( use, true, t.use );
				keep.disabled = true;
				api( 'ai/threshold/apply', { zone_id: z.zone_id, amount: z.suggested } ).then( function ( d ) {
					var undo = el( 'button', { type: 'button', className: 'btn btn-secondary btn-sm', 'data-alfs-ai-undo': d.id, text: t.undo } );
					note( scope, 'ok', d.message, undo );
					addRecent( d );
					z.current = z.suggested;
					z.current_text = z.suggested_text;
					z.state = 'same';
					row.replaceWith( resultRow( scope, z ) );
					threshScopes().forEach( function ( s ) {
						loadStats( s, false );
					} );
				} ).catch( function ( err ) {
					busy( use, false );
					keep.disabled = false;
					errorNote( scope, err );
				} );
			} );
			keep.addEventListener( 'click', function () {
				row.remove();
				note( scope, 'info', t.kept );
			} );
			row.appendChild( el( 'div', { className: 'alfs-ai-actions' }, [ use, keep ] ) );
		}
		if ( z.apply_note ) {
			row.appendChild( el( 'p', { className: 'hint', text: z.apply_note } ) );
		}
		return row;
	}

	function renderSuggestions( scope, data ) {
		var out = scope.querySelector( '[data-alfs-ai-out]' );
		if ( ! out || ! data || ! data.zones ) {
			return;
		}
		out.textContent = '';
		data.zones.forEach( function ( z ) {
			out.appendChild( resultRow( scope, z ) );
		} );
		out.hidden = false;
		scope.hidden = false;
	}

	function scopeFor( btn ) {
		var scope = btn.closest( '[data-alfs-ai-scope="threshold"]' );
		return scope || document.querySelector( '.alfs-ai-moved[data-alfs-ai-scope="threshold"]' );
	}

	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( '[data-alfs-ai="threshold"]' );
		if ( btn ) {
			var scope = scopeFor( btn );
			if ( ! scope ) {
				return;
			}
			scope.hidden = false;
			note( scope, 'info', '' );
			if ( notReady( scope ) ) {
				return;
			}
			busy( btn, true, t.asking );
			api( 'ai/threshold', {} ).then( function ( d ) {
				busy( btn, false );
				renderSuggestions( scope, d );
				updatePill( d );
				note( scope, 'info', d.asked ? chargedText( d ).trim() : t.noAI );
				var out = scope.querySelector( '[data-alfs-ai-out]' );
				if ( out && out.scrollIntoView && ! scope.contains( btn ) ) {
					out.scrollIntoView( { behavior: 'smooth', block: 'nearest' } );
				}
			} ).catch( function ( err ) {
				busy( btn, false );
				errorNote( scope, err );
			} );
			return;
		}

		var undoBtn = e.target.closest( '[data-alfs-ai-undo]' );
		if ( undoBtn ) {
			var uscope = undoBtn.closest( '[data-alfs-ai-scope]' ) || threshScopes()[ 0 ];
			var id = undoBtn.getAttribute( 'data-alfs-ai-undo' );
			busy( undoBtn, true, t.undo );
			api( 'ai/threshold/undo', { id: id } ).then( function ( d ) {
				removeRecent( id );
				// Shown suggestions follow the amount that is back.
				if ( d.last && d.last.zones ) {
					threshScopes().forEach( function ( s ) {
						var o = s.querySelector( '[data-alfs-ai-out]' );
						if ( o && ! o.hidden ) {
							renderSuggestions( s, d.last );
						}
					} );
				}
				note( uscope, 'ok', d.message );
				threshScopes().forEach( function ( s ) {
					loadStats( s, false );
				} );
			} ).catch( function ( err ) {
				busy( undoBtn, false );
				errorNote( uscope, err );
			} );
			return;
		}

		var recount = e.target.closest( '[data-alfs-ai-recount]' );
		if ( recount ) {
			busy( recount, true, t.counting );
			loadStats( recount.closest( '[data-alfs-ai-scope]' ), true );
		}
	} );

	// The last suggestion (kept for a day) shows again after a reload, on the Status card only.
	if ( cfg.last && cfg.last.zones ) {
		threshScopes().forEach( function ( scope ) {
			if ( ! scope.classList.contains( 'alfs-ai-moved' ) ) {
				renderSuggestions( scope, cfg.last );
			}
		} );
	}

	/* A2: message drafts ----------------------------------------------------------------------------------------- */

	var panel = document.querySelector( '[data-alfs-ai-panel="messages"]' );

	function openPanel( btn, open ) {
		if ( ! panel ) {
			return;
		}
		panel.hidden = ! open;
		document.querySelectorAll( '[data-alfs-ai="messages"]' ).forEach( function ( b ) {
			b.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		} );
		if ( open ) {
			var first = panel.querySelector( 'input:checked' ) || panel.querySelector( 'input, a, button' );
			if ( first ) {
				first.focus();
			}
		} else if ( btn ) {
			btn.focus();
		}
	}

	// Fields of the Messages page for an option key (not this panel's own inputs).
	function fieldsFor( key ) {
		var list = document.querySelectorAll( 'textarea[data-alfs-key="' + key + '"], input[type="text"][data-alfs-key="' + key + '"], textarea[name="alg_wc_left_to_free_shipping_' + key + '"], input[type="text"][name="alg_wc_left_to_free_shipping_' + key + '"]' );
		return Array.prototype.filter.call( list, function ( f ) {
			return ! f.closest( '[data-alfs-ai-panel]' ) && ! f.hasAttribute( 'data-alfs-lang' );
		} );
	}

	function fillDrafts( lang, states ) {
		var count = 0;
		Object.keys( lang.drafts || {} ).forEach( function ( state ) {
			var keys = ( states[ state ] && states[ state ].keys ) || [];
			keys.forEach( function ( key ) {
				var fields = lang['default'] ? fieldsFor( key ) : [];
				// A field for this language (data-alfs-lang), when the page has one.
				document.querySelectorAll( '[data-alfs-key="' + key + '"][data-alfs-lang="' + lang.code + '"]' ).forEach( function ( f ) {
					fields.push( f );
				} );
				fields.forEach( function ( f ) {
					f.value = lang.drafts[ state ];
					f.classList.add( 'alfs-ai-draft' );
					f.setAttribute( 'title', t.draftNote );
					// Preview only: an "input" event, never "change", so nothing is saved until the merchant saves.
					f.dispatchEvent( new Event( 'input', { bubbles: true } ) );
					count++;
				} );
			} );
		} );
		return count;
	}

	function copyButton( text ) {
		var b = el( 'button', { type: 'button', className: 'btn btn-text btn-sm', text: t.copy } );
		b.addEventListener( 'click', function () {
			var done = function () {
				b.textContent = t.copied;
				setTimeout( function () {
					b.textContent = t.copy;
				}, 1500 );
			};
			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( text ).then( done );
			}
		} );
		return b;
	}

	function draftList( lang, states ) {
		var list = el( 'ul', { className: 'alfs-ai-drafts' } );
		Object.keys( lang.drafts || {} ).forEach( function ( state ) {
			list.appendChild( el( 'li', {}, [
				el( 'span', { className: 'label', text: states[ state ] ? states[ state ].label : state } ),
				el( 'span', { className: 'alfs-ai-draft-text', text: lang.drafts[ state ] } ),
				copyButton( lang.drafts[ state ] )
			] ) );
		} );
		return el( 'div', { className: 'alfs-ai-lang' }, [ el( 'h3', { className: 'label', text: lang.native || lang.name } ), list ] );
	}

	// The merchant typing in a field ends its draft mark.
	document.addEventListener( 'input', function ( e ) {
		if ( e.isTrusted && e.target.classList && e.target.classList.contains( 'alfs-ai-draft' ) ) {
			e.target.classList.remove( 'alfs-ai-draft' );
			e.target.removeAttribute( 'title' );
		}
	} );

	document.addEventListener( 'click', function ( e ) {
		var open = e.target.closest( '[data-alfs-ai="messages"]' );
		if ( open ) {
			openPanel( open, panel && panel.hidden );
			return;
		}
		if ( e.target.closest( '[data-alfs-ai-close]' ) ) {
			openPanel( document.querySelector( '[data-alfs-ai="messages"]' ), false );
			return;
		}
		var run = e.target.closest( '[data-alfs-ai-run="messages"]' );
		if ( ! run || ! panel ) {
			return;
		}
		var toneInput = panel.querySelector( 'input[name="alfs_ai_tone"]:checked' );
		var langs = Array.prototype.map.call( panel.querySelectorAll( 'input[name="alfs_ai_lang"]:checked' ), function ( i ) {
			return i.value;
		} );
		var out = panel.querySelector( '[data-alfs-ai-out]' );
		if ( ! langs.length ) {
			note( panel, 'warn', t.pickLanguage );
			return;
		}
		note( panel, 'info', '' );
		if ( notReady( panel ) ) {
			return;
		}
		busy( run, true, t.writing );
		api( 'ai/messages', { tone: toneInput ? toneInput.value : 'friendly', languages: langs } ).then( function ( d ) {
			busy( run, false );
			updatePill( d );
			out.textContent = '';
			var filled = 0;
			var problems = [];
			( d.languages || [] ).forEach( function ( lang ) {
				if ( lang.error ) {
					problems.push( ( lang.native || lang.name ) + ': ' + lang.error );
					return;
				}
				var n = fillDrafts( lang, d.states || {} );
				filled += n;
				if ( ! n ) {
					out.appendChild( draftList( lang, d.states || {} ) );
				}
			} );
			problems.forEach( function ( p ) {
				out.appendChild( el( 'div', { className: 'banner banner-warn', text: p } ) );
			} );
			out.hidden = ! out.firstChild;
			var msg = filled ? fmt( t.filled, filled ) : t.noFields;
			note( panel, problems.length && ! filled ? 'warn' : 'ok', msg + chargedText( d ) );
			var first = document.querySelector( '.alfs-ai-draft' );
			if ( first && first.scrollIntoView ) {
				first.scrollIntoView( { behavior: 'smooth', block: 'center' } );
			}
		} ).catch( function ( err ) {
			busy( run, false );
			errorNote( panel, err );
		} );
	} );
}() );
