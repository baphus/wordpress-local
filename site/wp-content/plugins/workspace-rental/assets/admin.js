/**
 * Staff dashboard behaviour: confirm destructive actions and suggest the
 * reservation amount from the workspace rate and date range.
 */
( function () {
	'use strict';

	// Confirm buttons marked with data-confirm before their form submits.
	document.querySelectorAll( '.wr-admin form' ).forEach( function ( form ) {
		form.addEventListener( 'submit', function ( event ) {
			var button = event.submitter || form.querySelector( 'button[type="submit"]' );
			var message = button ? button.getAttribute( 'data-confirm' ) : null;
			if ( message && ! window.confirm( message ) ) {
				event.preventDefault();
			}
		} );
	} );

	var form = document.querySelector( '[data-reservation-form]' );
	if ( ! form || typeof window.wrAdmin === 'undefined' ) {
		return;
	}

	var workspaceEl = form.querySelector( '#wr-workspace' );
	var typeEl = form.querySelector( '#wr-type' );
	var startEl = form.querySelector( '#wr-start' );
	var endEl = form.querySelector( '#wr-end' );
	var amountEl = form.querySelector( '#wr-amount' );
	var hintEl = form.querySelector( '#wr-rate-hint' );

	if ( ! workspaceEl || ! typeEl || ! startEl || ! endEl || ! amountEl || ! hintEl ) {
		return;
	}

	// Editing an existing reservation starts "touched" so a custom quote is never overwritten.
	var touched = amountEl.value.trim() !== '';

	function parseDate( value ) {
		if ( ! /^\d{4}-\d{2}-\d{2}$/.test( value ) ) {
			return null;
		}
		var parts = value.split( '-' ).map( Number );
		var date = new Date( parts[ 0 ], parts[ 1 ] - 1, parts[ 2 ] );
		return isNaN( date.getTime() ) ? null : date;
	}

	// Mirrors WR_Reservations::units(): inclusive days, whole months with a minimum of 1.
	function units( type, start, end ) {
		if ( type === 'day' ) {
			return Math.round( ( end - start ) / 86400000 ) + 1;
		}
		var months = ( end.getFullYear() - start.getFullYear() ) * 12 + ( end.getMonth() - start.getMonth() );
		if ( end.getDate() < start.getDate() ) {
			months -= 1;
		}
		return Math.max( 1, months );
	}

	function formatMoney( value ) {
		return ( window.wrAdmin.currency || '' ) + value.toLocaleString( 'en-US', { maximumFractionDigits: 2 } );
	}

	function update() {
		var workspace = window.wrAdmin.workspaces[ workspaceEl.value ] || null;
		var type = typeEl.value;
		var rate = 0;

		if ( workspace ) {
			var rates = [];
			if ( workspace.day > 0 ) {
				rates.push( formatMoney( workspace.day ) + ' / day' );
			}
			if ( workspace.month > 0 ) {
				rates.push( formatMoney( workspace.month ) + ' / month' );
			}
			rate = type === 'day' ? workspace.day : workspace.month;
			hintEl.textContent = rates.join( ' · ' ) + ( rate > 0 ? '' : ' — no ' + ( type === 'day' ? 'daily' : 'monthly' ) + ' rate set for this workspace' );
			hintEl.classList.toggle( 'is-error', rate <= 0 );
		} else {
			hintEl.textContent = '';
			hintEl.classList.remove( 'is-error' );
		}

		if ( ! touched ) {
			var start = parseDate( startEl.value );
			var end = parseDate( endEl.value );
			if ( rate > 0 && start && end && end >= start ) {
				var amount = Math.round( rate * units( type, start, end ) * 100 ) / 100;
				amountEl.value = String( amount );
			} else {
				amountEl.value = '';
			}
		}
	}

	// Keep the end date on or after the start date.
	startEl.addEventListener( 'change', function () {
		if ( startEl.value ) {
			endEl.min = startEl.value;
			if ( endEl.value && endEl.value < startEl.value ) {
				endEl.value = startEl.value;
			}
		}
		update();
	} );

	[ workspaceEl, typeEl, endEl ].forEach( function ( el ) {
		el.addEventListener( 'change', update );
	} );

	amountEl.addEventListener( 'input', function () {
		touched = amountEl.value.trim() !== '';
	} );

	update();
}() );
