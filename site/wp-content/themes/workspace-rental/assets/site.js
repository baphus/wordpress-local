/**
 * Public site behaviour: keep the inquiry end date on or after the start date.
 */
( function () {
	'use strict';

	var preview = document.querySelector( '.ws-image-preview' );
	var previewImage = preview && preview.querySelector( '.ws-image-preview__image' );
	if ( preview && previewImage ) {
		document.querySelectorAll( '.ws-gallery__zoom' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				previewImage.src = button.dataset.fullImage;
				previewImage.alt = button.dataset.imageAlt;
				preview.showModal();
			} );
		} );
		preview.addEventListener( 'click', function ( event ) {
			if ( event.target === preview ) {
				preview.close();
			}
		} );
	}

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
