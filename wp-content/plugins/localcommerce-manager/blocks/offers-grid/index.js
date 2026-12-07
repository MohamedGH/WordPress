( function ( blocks, element, components, blockEditor, i18n ) {
	'use strict';

	const el = element.createElement;
	const Fragment = element.Fragment;
	const __ = i18n.__;
	const InspectorControls = blockEditor.InspectorControls;
	const PanelBody = components.PanelBody;
	const RangeControl = components.RangeControl;
	const SelectControl = components.SelectControl;

	blocks.registerBlockType( 'localcommerce/offers-grid', {
		edit: function ( props ) {
			const limit = props.attributes.limit || 6;
			const offerKind = props.attributes.offerKind || 'all';

			return el(
				Fragment,
				{},
				el(
					InspectorControls,
					{},
					el(
						PanelBody,
						{ title: __( 'Paramètres des offres', 'localcommerce-manager' ), initialOpen: true },
						el( RangeControl, {
							label: __( 'Nombre maximum d’offres', 'localcommerce-manager' ),
							value: limit,
							min: 1,
							max: 12,
							onChange: function ( value ) {
								props.setAttributes( { limit: value } );
							}
						} ),
						el( SelectControl, {
							label: __( 'Type d’offre', 'localcommerce-manager' ),
							value: offerKind,
							options: [
								{ label: __( 'Toutes les offres', 'localcommerce-manager' ), value: 'all' },
								{ label: __( 'Promotions commerciales', 'localcommerce-manager' ), value: 'commercial' },
								{ label: __( 'Offres anti-gaspillage', 'localcommerce-manager' ), value: 'anti_waste' }
							],
							onChange: function ( value ) {
								props.setAttributes( { offerKind: value } );
							}
						} )
					)
				),
				el(
					'div',
					{ className: 'localcommerce-offers-grid-editor' },
					el( 'strong', {}, __( 'Offres du commerce', 'localcommerce-manager' ) ),
					el(
						'p',
						{},
						__( 'Les offres publiées, disponibles et dans leur période de validité apparaîtront ici sur le site.', 'localcommerce-manager' )
					),
					el(
						'small',
						{},
						__( 'Maximum : ', 'localcommerce-manager' ) + limit + ' · ' + offerKind
					)
				)
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor, window.wp.i18n );
