( function ( blocks, element, components, blockEditor, i18n ) {
	'use strict';

	const el = element.createElement;
	const Fragment = element.Fragment;
	const __ = i18n.__;
	const InspectorControls = blockEditor.InspectorControls;
	const PanelBody = components.PanelBody;
	const ToggleControl = components.ToggleControl;

	blocks.registerBlockType( 'localcommerce/business-info', {
		edit: function ( props ) {
			const attributes = props.attributes;
			const options = [
				[ 'showPhone', __( 'Téléphone', 'localcommerce-manager' ) ],
				[ 'showEmail', __( 'Adresse e-mail', 'localcommerce-manager' ) ],
				[ 'showAddress', __( 'Adresse du commerce', 'localcommerce-manager' ) ],
				[ 'showHours', __( 'Horaires d’ouverture', 'localcommerce-manager' ) ],
				[ 'showWhatsapp', __( 'Lien WhatsApp', 'localcommerce-manager' ) ]
			];

			return el(
				Fragment,
				{},
				el(
					InspectorControls,
					{},
					el(
						PanelBody,
						{ title: __( 'Informations à afficher', 'localcommerce-manager' ), initialOpen: true },
						options.map( function ( option ) {
							return el( ToggleControl, {
								key: option[ 0 ],
								label: option[ 1 ],
								checked: attributes[ option[ 0 ] ] !== false,
								onChange: function ( value ) {
									const next = {};
									next[ option[ 0 ] ] = value;
									props.setAttributes( next );
								}
							} );
						} )
					)
				),
				el(
					'div',
					{ className: 'localcommerce-business-info-editor' },
					el( 'strong', {}, __( 'Informations du commerce', 'localcommerce-manager' ) ),
					el(
						'p',
						{},
						__( 'Ce bloc affichera automatiquement les coordonnées renseignées dans Mon commerce → Mon établissement.', 'localcommerce-manager' )
					),
					el(
						'ul',
						{},
						options.filter( function ( option ) {
							return attributes[ option[ 0 ] ] !== false;
						} ).map( function ( option ) {
							return el( 'li', { key: option[ 0 ] }, option[ 1 ] );
						} )
					)
				)
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor, window.wp.i18n );
