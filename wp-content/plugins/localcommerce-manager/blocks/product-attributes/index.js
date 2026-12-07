( function ( plugins, element, components, coreData, editPost, i18n ) {
	'use strict';

	const el = element.createElement;
	const Fragment = element.Fragment;
	const __ = i18n.__;
	const PluginDocumentSettingPanel = editPost.PluginDocumentSettingPanel;
	const TextControl = components.TextControl;
	const SelectControl = components.SelectControl;
	const useEntityProp = coreData.useEntityProp;

	const fieldDefinitions = {
		origin: {
			key: '_lc_attr_origin',
			label: __( 'Origine / provenance', 'localcommerce-manager' ),
			help: __( 'Ex. : région, pays ou producteur.', 'localcommerce-manager' )
		},
		piece: {
			key: '_lc_attr_piece',
			label: __( 'Morceau / pièce', 'localcommerce-manager' ),
			help: __( 'Ex. : entrecôte, filet, rôti.', 'localcommerce-manager' )
		},
		race: {
			key: '_lc_attr_race',
			label: __( 'Race', 'localcommerce-manager' )
		},
		maturation: {
			key: '_lc_attr_maturation',
			label: __( 'Maturation', 'localcommerce-manager' )
		},
		flour: {
			key: '_lc_attr_flour',
			label: __( 'Farine / céréales', 'localcommerce-manager' )
		},
		allergens: {
			key: '_lc_attr_allergens',
			label: __( 'Allergènes', 'localcommerce-manager' )
		},
		weight: {
			key: '_lc_attr_weight',
			label: __( 'Poids / format', 'localcommerce-manager' )
		},
		ingredients: {
			key: '_lc_attr_ingredients',
			label: __( 'Ingrédients / composition', 'localcommerce-manager' )
		},
		variety: {
			key: '_lc_attr_variety',
			label: __( 'Variété', 'localcommerce-manager' )
		},
		colors: {
			key: '_lc_attr_colors',
			label: __( 'Couleurs', 'localcommerce-manager' )
		},
		season: {
			key: '_lc_attr_season',
			label: __( 'Saison', 'localcommerce-manager' )
		},
		brand: {
			key: '_lc_attr_brand',
			label: __( 'Marque', 'localcommerce-manager' )
		},
		material: {
			key: '_lc_attr_material',
			label: __( 'Matière / matériau', 'localcommerce-manager' )
		},
		size: {
			key: '_lc_attr_size',
			label: __( 'Taille / dimensions', 'localcommerce-manager' )
		},
		volume: {
			key: '_lc_attr_volume',
			label: __( 'Contenance', 'localcommerce-manager' )
		}
	};

	const fieldsByActivity = {
		boucherie: [ 'origin', 'piece', 'race', 'maturation', 'allergens' ],
		boulangerie: [ 'origin', 'flour', 'allergens', 'weight', 'ingredients' ],
		fleuriste: [ 'origin', 'variety', 'colors', 'season' ],
		epicerie: [ 'origin', 'ingredients', 'allergens', 'weight', 'brand' ],
		mode: [ 'brand', 'material', 'size' ],
		decoration: [ 'origin', 'brand', 'material', 'size' ],
		beaute: [ 'brand', 'ingredients', 'allergens', 'volume' ],
		artisanat: [ 'origin', 'material', 'size' ],
		services: [ 'brand', 'origin' ],
		autre: [ 'origin', 'brand', 'material', 'size' ]
	};

	function ProductAttributesPanel() {
		const config = window.LocalCommerceProductAttributes || {};
		const postType = config.postType || 'lc_product';
		const entityProps = useEntityProp( 'postType', postType, 'meta' );
		const meta = entityProps[ 0 ] || {};
		const setMeta = entityProps[ 1 ];
		const activity = config.activity || 'autre';
		const visibleFields = fieldsByActivity[ activity ] || fieldsByActivity.autre;

		function updateMeta( key, value ) {
			const nextMeta = Object.assign( {}, meta );
			nextMeta[ key ] = value;
			setMeta( nextMeta );
		}

		return el(
			PluginDocumentSettingPanel,
			{
				name: 'localcommerce-product-attributes',
				title: __( 'Informations métier', 'localcommerce-manager' ),
				className: 'localcommerce-product-attributes-editor'
			},
			el(
				Fragment,
				{},
				el( TextControl, {
					label: __( 'Prix affiché (€)', 'localcommerce-manager' ),
					type: 'number',
					min: 0,
					step: '0.01',
					value: undefined === meta._lc_product_price ? '' : meta._lc_product_price,
					onChange: function ( value ) {
						const parsed = Number( value );
						updateMeta( '_lc_product_price', Number.isFinite( parsed ) && parsed >= 0 ? parsed : 0 );
					}
				} ),
				el( SelectControl, {
					label: __( 'Affichage du prix', 'localcommerce-manager' ),
					value: meta._lc_product_price_mode || 'show',
					options: [
						{ label: __( 'Afficher le prix', 'localcommerce-manager' ), value: 'show' },
						{ label: __( 'Prix sur demande / non affiché', 'localcommerce-manager' ), value: 'hide' }
					],
					onChange: function ( value ) {
						updateMeta( '_lc_product_price_mode', value );
					}
				} ),
				el(
					'p',
					{ className: 'description' },
					__( 'Ces champs dépendent de l’activité déclarée dans Mon commerce. Ils apparaissent dans la fiche produit publique lorsqu’ils sont renseignés.', 'localcommerce-manager' )
				),
				visibleFields.map( function ( fieldName ) {
					const field = fieldDefinitions[ fieldName ];
					return el( TextControl, {
						key: field.key,
						label: field.label,
						help: field.help || '',
						value: meta[ field.key ] || '',
						onChange: function ( value ) {
							updateMeta( field.key, value );
						}
					} );
				} )
			)
		);
	}

	plugins.registerPlugin( 'localcommerce-product-attributes', {
		render: ProductAttributesPanel
	} );
} )( window.wp.plugins, window.wp.element, window.wp.components, window.wp.coreData, window.wp.editPost, window.wp.i18n );
