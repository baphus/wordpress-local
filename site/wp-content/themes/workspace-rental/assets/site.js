/**
 * Public site behaviour: keep the inquiry end date on or after the start date.
 */
( function () {
	'use strict';

	var start = document.getElementById( 'inq-start' );
	var end = document.getElementById( 'inq-end' );
	if ( ! start || ! end ) {
		return;
	}

	start.addEventListener( 'change', function () {
		if ( ! start.value ) {
			return;
		}
		end.min = start.value;
		if ( end.value && end.value < start.value ) {
			end.value = start.value;
		}
	} );
}() );
