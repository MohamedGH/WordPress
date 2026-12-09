( function () {
	'use strict';

	let dialog;

	function getDialog() {
		if ( dialog ) {
			return dialog;
		}

		dialog = document.createElement( 'dialog' );
		dialog.className = 'localcommerce-gallery-lightbox';
		dialog.setAttribute( 'aria-label', 'Aperçu de la photo du produit' );

		const closeButton = document.createElement( 'button' );
		closeButton.type = 'button';
		closeButton.className = 'localcommerce-gallery-lightbox__close';
		closeButton.setAttribute( 'aria-label', 'Fermer la photo' );
		closeButton.textContent = '×';
		closeButton.addEventListener( 'click', function () {
			dialog.close();
		} );

		const image = document.createElement( 'img' );
		image.className = 'localcommerce-gallery-lightbox__image';
		image.alt = '';

		dialog.appendChild( closeButton );
		dialog.appendChild( image );
		dialog.addEventListener( 'click', function ( event ) {
			if ( event.target === dialog ) {
				dialog.close();
			}
		} );

		document.body.appendChild( dialog );
		return dialog;
	}

	document.addEventListener( 'click', function ( event ) {
		const link = event.target.closest( 'a[data-lc-gallery-image]' );
		if ( ! link || 'undefined' === typeof HTMLDialogElement || ! ( 'showModal' in HTMLDialogElement.prototype ) ) {
			return;
		}

		event.preventDefault();
		const viewer = getDialog();
		const image = viewer.querySelector( 'img' );
		const source = link.querySelector( 'img' );
		image.src = link.href;
		image.alt = source ? source.alt : '';
		viewer.showModal();
		viewer.querySelector( 'button' ).focus();
	} );
} )();
