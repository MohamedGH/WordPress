( function ( blocks, element, i18n ) {
	'use strict';

	const el = element.createElement;
	const __ = i18n.__;

	function makeEdit( title, description, details ) {
		return function () {
			return el(
				'div',
				{ className: 'localcommerce-product-detail-editor-preview' },
				el( 'strong', {}, title ),
				el( 'p', {}, description ),
				el( 'small', {}, details )
			);
		};
	}

	function register( name, title, icon, description, details ) {
		blocks.registerBlockType( name, {
			edit: makeEdit( title, description, details ),
			save: function () { return null; },
			title: title,
			icon: icon,
			category: 'widgets',
			supports: { html: false, align: [ 'wide', 'full' ] }
		} );
	}

	register(
		'localcommerce/product-overview',
		__( 'Prix et informations métier', 'localcommerce-manager' ),
		'list-view',
		__( 'Affiche le prix et les caractéristiques métier renseignés dans le panneau du produit.', 'localcommerce-manager' ),
		__( 'Le bloc reprend automatiquement les informations du produit consulté.', 'localcommerce-manager' )
	);
	register(
		'localcommerce/product-gallery',
		__( 'Galerie photos du produit', 'localcommerce-manager' ),
		'format-gallery',
		__( 'Affiche l’image principale et les photos choisies dans Informations et photos produit.', 'localcommerce-manager' ),
		__( 'Les images sont administrées dans le panneau latéral du produit.', 'localcommerce-manager' )
	);
	register(
		'localcommerce/related-products',
		__( 'Produits similaires', 'localcommerce-manager' ),
		'grid-view',
		__( 'Affiche jusqu’à trois produits publiés appartenant aux mêmes catégories.', 'localcommerce-manager' ),
		__( 'Le bloc est automatiquement filtré selon le produit consulté.', 'localcommerce-manager' )
	);
	register(
		'localcommerce/product-contact',
		__( 'Contact à propos du produit', 'localcommerce-manager' ),
		'businessperson',
		__( 'Propose les moyens de contact du commerce et reprend le produit dans la demande.', 'localcommerce-manager' ),
		__( 'Le formulaire de contact préremplit son objet et conserve le produit concerné dans le suivi des demandes.', 'localcommerce-manager' )
	);
} )( window.wp.blocks, window.wp.element, window.wp.i18n );
