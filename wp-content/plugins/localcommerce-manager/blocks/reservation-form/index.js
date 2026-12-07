( function ( blocks, element, i18n ) {
	'use strict';
	const el = element.createElement;
	const __ = i18n.__;

	blocks.registerBlockType( 'localcommerce/reservation-form', {
		edit: function () {
			return el(
				'div',
				{ className: 'localcommerce-reservation-form-editor' },
				el( 'strong', {}, __( 'Demande de réservation / retrait', 'localcommerce-manager' ) ),
				el( 'p', {}, __( 'Le visiteur choisira un produit du catalogue, une quantité, une date et une heure souhaitées.', 'localcommerce-manager' ) ),
				el( 'p', {}, __( 'La demande sera enregistrée dans Mon commerce → Demandes clients et notifiée au commerçant. Celui-ci devra confirmer manuellement la disponibilité et le créneau.', 'localcommerce-manager' ) )
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp.blocks, window.wp.element, window.wp.i18n );
