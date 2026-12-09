( function ( blocks, element, components, blockEditor, i18n ) {
	'use strict';

	const el = element.createElement;
	const Fragment = element.Fragment;
	const __ = i18n.__;
	const InspectorControls = blockEditor.InspectorControls;
	const PanelBody = components.PanelBody;
	const RangeControl = components.RangeControl;
	const SelectControl = components.SelectControl;
	const ToggleControl = components.ToggleControl;

	blocks.registerBlockType( 'localcommerce/featured-products', {
		edit: function ( props ) {
			const attributes = props.attributes;
			const limit = attributes.limit || 12;
			const columns = attributes.columns || 3;
			const showSearch = attributes.showSearch !== false;
			const showCategoryFilter = attributes.showCategoryFilter !== false;
			const showSort = attributes.showSort !== false;

			return el(
				Fragment,
				{},
				el(
					InspectorControls,
					{},
					el(
						PanelBody,
						{ title: __( 'Présentation du catalogue', 'localcommerce-manager' ), initialOpen: true },
						el( RangeControl, {
							label: __( 'Produits par page', 'localcommerce-manager' ),
							help: __( 'Les résultats supplémentaires sont accessibles avec la pagination.', 'localcommerce-manager' ),
							value: limit,
							min: 1,
							max: 48,
							step: 1,
							onChange: function ( value ) {
								props.setAttributes( { limit: value || 12 } );
							}
						} ),
						el( SelectControl, {
							label: __( 'Colonnes sur grand écran', 'localcommerce-manager' ),
							value: String( columns ),
							options: [
								{ label: __( '2 colonnes', 'localcommerce-manager' ), value: '2' },
								{ label: __( '3 colonnes', 'localcommerce-manager' ), value: '3' },
								{ label: __( '4 colonnes', 'localcommerce-manager' ), value: '4' }
							],
							onChange: function ( value ) {
								props.setAttributes( { columns: parseInt( value, 10 ) || 3 } );
							}
						} )
					),
					el(
						PanelBody,
						{ title: __( 'Outils de navigation', 'localcommerce-manager' ), initialOpen: true },
						el( ToggleControl, {
							label: __( 'Afficher la recherche', 'localcommerce-manager' ),
							checked: showSearch,
							onChange: function ( value ) {
								props.setAttributes( { showSearch: value } );
							}
						} ),
						el( ToggleControl, {
							label: __( 'Afficher le filtre par catégorie', 'localcommerce-manager' ),
							checked: showCategoryFilter,
							onChange: function ( value ) {
								props.setAttributes( { showCategoryFilter: value } );
							}
						} ),
						el( ToggleControl, {
							label: __( 'Afficher le tri', 'localcommerce-manager' ),
							checked: showSort,
							onChange: function ( value ) {
								props.setAttributes( { showSort: value } );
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
						__( 'Le catalogue natif affiche les fiches publiées, sans panier ni paiement.', 'localcommerce-manager' )
					),
					el(
						'div',
						{ className: 'localcommerce-editor-preview__settings' },
						el( 'span', {}, __( 'Par page : ', 'localcommerce-manager' ) + limit ),
						el( 'span', {}, __( 'Colonnes : ', 'localcommerce-manager' ) + columns ),
						el( 'span', {}, showSearch ? __( 'Recherche activée', 'localcommerce-manager' ) : __( 'Recherche masquée', 'localcommerce-manager' ) ),
						el( 'span', {}, showCategoryFilter ? __( 'Catégories activées', 'localcommerce-manager' ) : __( 'Catégories masquées', 'localcommerce-manager' ) ),
						el( 'span', {}, showSort ? __( 'Tri activé', 'localcommerce-manager' ) : __( 'Tri masqué', 'localcommerce-manager' ) )
					)
				)
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor, window.wp.i18n );
