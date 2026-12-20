/* Rival Price Watch: Self-check tab. Reads the shop's own product pages one at a time. */
( function () {
	'use strict';
	var cfg = window.rpwSelfcheck || {};
	var start = document.getElementById( 'rpw-sc-start' );
	if ( ! start ) {
		return;
	}
	var stop = document.getElementById( 'rpw-sc-stop' );
	var progress = document.getElementById( 'rpw-sc-progress' );
	var stopped = false;

	function post( data ) {
		var body = new URLSearchParams();
		body.append( 'nonce', cfg.nonce || '' );
		Object.keys( data ).forEach( function ( k ) {
			body.append( k, data[ k ] );
		} );
		return fetch( cfg.ajax, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( json ) {
				if ( ! json || ! json.success ) {
					throw new Error( ( json && json.data && json.data.message ) || cfg.failed );
				}
				return json.data;
			} );
	}

	function say( text ) {
		progress.textContent = text;
	}

	function format( tpl, a, b, c ) {
		return String( tpl ).replace( '%1$d', a ).replace( '%2$d', b ).replace( '%3$d', c );
	}

	function busy( on ) {
		start.disabled = on;
		stop.hidden = ! on;
	}

	function run( ids ) {
		var i = 0;
		var bad = 0;
		var incomplete = false;
		function next() {
			if ( stopped ) {
				busy( false );
				say( cfg.stopped );
				return;
			}
			if ( i >= ids.length ) {
				if ( incomplete ) {
					busy( false );
					say( cfg.failed );
					return;
				}
				say( cfg.done );
				window.location.reload();
				return;
			}
			var last = ! incomplete && i === ids.length - 1;
			post( { action: 'rpw_selfcheck_one', product: ids[ i ], last: last ? '1' : '' } )
				.then( function ( d ) {
					if ( 'error' === d.status || 'warn' === d.status ) {
						bad++;
					}
				} )
				.catch( function () {
					incomplete = true;
					bad++;
				} )
				.then( function () {
					i++;
					say( format( cfg.progress, i, ids.length, bad ) );
					next();
				} );
		}
		next();
	}

	start.addEventListener( 'click', function () {
		stopped = false;
		busy( true );
		say( cfg.starting );
		post( { action: 'rpw_selfcheck_ids' } )
			.then( function ( d ) {
				var ids = d.ids || [];
				if ( ! ids.length ) {
					busy( false );
					say( cfg.none );
					return;
				}
				run( ids );
			} )
			.catch( function ( e ) {
				busy( false );
				say( e.message || cfg.failed );
			} );
	} );

	stop.addEventListener( 'click', function () {
		stopped = true;
	} );

	document.addEventListener( 'click', function ( e ) {
		var again = e.target.closest( '.rpw-sc-again' );
		if ( ! again ) {
			return;
		}
		e.preventDefault();
		again.disabled = true;
		post( { action: 'rpw_selfcheck_one', product: again.getAttribute( 'data-product' ) } )
			.then( function () {
				window.location.reload();
			} )
			.catch( function ( err ) {
				again.disabled = false;
				say( err.message || cfg.failed );
			} );
	} );
} )();
