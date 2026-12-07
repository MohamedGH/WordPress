( function ( blocks, element, i18n ) {
	'use strict';

	const el = element.createElement;
	const __ = i18n.__;

	blocks.registerBlockType( 'localcommerce/contact-form', {
		edit: function () {
			return el(
				'div',
				{ className: 'localcommerce-contact-form-editor' },
				el( 'strong', {}, __( 'Formulaire de contact', 'localcommerce-manager' ) ),
				el(
					'p',
					{},
					__( 'Les visiteurs pourront transmettre leur nom, leurs coordonnées et leur message. Les demandes seront enregistrées dans Mon commerce → Demandes clients.', 'localcommerce-manager' )
				),
				el(
					'ul',
					{},
					el( 'li', {}, __( 'Nom et message obligatoires', 'localcommerce-manager' ) ),
					el( 'li', {}, __( 'E-mail ou téléphone requis', 'localcommerce-manager' ) ),
					el( 'li', {}, __( 'Notification à l’adresse du commerce', 'localcommerce-manager' ) )
				)
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp.blocks, window.wp.element, window.wp.i18n );
