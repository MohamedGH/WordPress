( function ( plugins, element, components, coreData, editPost, i18n ) {
	'use strict';

	const el = element.createElement;
	const Fragment = element.Fragment;
	const __ = i18n.__;
	const PluginDocumentSettingPanel = editPost.PluginDocumentSettingPanel;
	const TextControl = components.TextControl;
	const SelectControl = components.SelectControl;
	const useEntityProp = coreData.useEntityProp;

	function OfferDetailsPanel() {
		const entityProps = useEntityProp( 'postType', 'lc_offer', 'meta' );
		const meta = entityProps[ 0 ] || {};
		const setMeta = entityProps[ 1 ];

		function updateMeta( key, value ) {
			const nextMeta = Object.assign( {}, meta );
			nextMeta[ key ] = value;
			setMeta( nextMeta );
		}

		function updateNumber( key, value ) {
			if ( '' === value ) {
				updateMeta( key, 0 );
				return;
			}

			const parsed = Number( value );
			updateMeta( key, Number.isFinite( parsed ) && parsed >= 0 ? parsed : 0 );
		}

		return el(
			PluginDocumentSettingPanel,
			{
				name: 'localcommerce-offer-details',
				title: __( 'Détails de l’offre', 'localcommerce-manager' ),
				className: 'localcommerce-offer-details'
			},
			el(
				Fragment,
				{},
				el( SelectControl, {
					label: __( 'Nature de l’offre', 'localcommerce-manager' ),
					value: meta._lc_offer_kind || 'commercial',
					options: [
						{ label: __( 'Promotion commerciale', 'localcommerce-manager' ), value: 'commercial' },
						{ label: __( 'Anti-gaspillage / invendus', 'localcommerce-manager' ), value: 'anti_waste' }
					],
					onChange: function ( value ) {
						updateMeta( '_lc_offer_kind', value );
					}
				} ),
				el( TextControl, {
					label: __( 'Prix initial (€)', 'localcommerce-manager' ),
					type: 'number',
					min: 0,
					step: '0.01',
					value: undefined === meta._lc_price_original ? '' : meta._lc_price_original,
					onChange: function ( value ) {
						updateNumber( '_lc_price_original', value );
					}
				} ),
				el( TextControl, {
					label: __( 'Prix proposé (€)', 'localcommerce-manager' ),
					type: 'number',
					min: 0,
					step: '0.01',
					value: undefined === meta._lc_price_offer ? '' : meta._lc_price_offer,
					onChange: function ( value ) {
						updateNumber( '_lc_price_offer', value );
					}
				} ),
				el( TextControl, {
					label: __( 'Quantité disponible', 'localcommerce-manager' ),
					type: 'number',
					min: 0,
					step: '1',
					value: undefined === meta._lc_quantity_available ? '' : meta._lc_quantity_available,
					onChange: function ( value ) {
						updateNumber( '_lc_quantity_available', value );
					}
				} ),
				el( TextControl, {
					label: __( 'Disponible à partir du', 'localcommerce-manager' ),
					type: 'datetime-local',
					value: meta._lc_available_from || '',
					onChange: function ( value ) {
						updateMeta( '_lc_available_from', value );
					}
				} ),
				el( TextControl, {
					label: __( 'Disponible jusqu’au', 'localcommerce-manager' ),
					type: 'datetime-local',
					value: meta._lc_available_until || '',
					onChange: function ( value ) {
						updateMeta( '_lc_available_until', value );
					}
				} ),
				el(
					'p',
					{ className: 'description' },
					__( 'Renseignez des quantités et des périodes exactes. La publication ne contrôle pas automatiquement les dates limites réglementaires des produits alimentaires.', 'localcommerce-manager' )
				)
			)
		);
	}

	plugins.registerPlugin( 'localcommerce-offer-details', {
		render: OfferDetailsPanel
	} );
} )( window.wp.plugins, window.wp.element, window.wp.components, window.wp.coreData, window.wp.editPost, window.wp.i18n );
