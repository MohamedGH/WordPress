( function ( blocks, element, components, blockEditor, i18n ) {
	'use strict';

	const el = element.createElement;
	const Fragment = element.Fragment;
	const __ = i18n.__;
	const InspectorControls = blockEditor.InspectorControls;
	const PanelBody = components.PanelBody;
	const RangeControl = components.RangeControl;

	blocks.registerBlockType( 'localcommerce/featured-products', {
		edit: function ( props ) {
			const limit = props.attributes.limit || 6;

			return el(
				Fragment,
				{},
				el(
					InspectorControls,
					{},
					el(
						PanelBody,
						{ title: __( 'Paramètres du catalogue', 'localcommerce-manager' ) },
						el( RangeControl, {
							label: __( 'Nombre de produits', 'localcommerce-manager' ),
							value: limit,
							min: 1,
							max: 12,
							onChange: function ( value ) {
								props.setAttributes( { limit: value } );
							}
						} )
					)
				),
				el(
					'div',
					{ className: 'localcommerce-editor-preview' },
					el( 'strong', {}, __( 'Produits du commerce', 'localcommerce-manager' ) ),
					el(
						'p',
						{},
						__( 'Les produits publiés dans le catalogue LocalCommerce seront affichés ici sur le site. Aucun panier ni paiement n’est nécessaire.', 'localcommerce-manager' )
					),
					el(
						'small',
						{},
						__( 'Nombre de produits : ', 'localcommerce-manager' ) + limit
					)
				)
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor, window.wp.i18n );
