<?php
/**
 * Bibliothèque de démonstrations métiers LocalCommerce.
 *
 * @package LocalCommerce_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Installe des jeux de démonstration indépendants du profil réel du commerce.
 */
final class LocalCommerce_Demos {

	/**
	 * Instance unique.
	 *
	 * @var LocalCommerce_Demos|null
	 */
	private static $instance = null;

	/**
	 * Retourne l'instance.
	 *
	 * @return LocalCommerce_Demos
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Enregistre l'écran et les actions d'import/suppression.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'register_menu' ), 10 );
		add_action( 'admin_post_lc_install_demos', array( $this, 'handle_install' ) );
		add_action( 'admin_post_lc_delete_demos', array( $this, 'handle_delete' ) );
	}

	/**
	 * Définitions des six démonstrations.
	 *
	 * @return array
	 */
	public function get_demo_definitions() {
		return array(
			'boucherie' => array(
				'title'       => 'Boucherie artisanale',
				'shop_name'   => 'L’Atelier du Boucher',
				'eyebrow'     => 'BOUCHERIE · CHARCUTERIE',
				'headline'    => 'Le goût des bonnes pièces, le conseil en plus.',
				'lead'        => 'Une sélection de viandes, des préparations maison et des conseils de votre artisan boucher.',
				'description' => 'Une boucherie de quartier qui met à l’honneur les viandes de qualité, la traçabilité et les préparations artisanales.',
				'promise'     => array(
					'Une sélection rigoureuse des morceaux et des élevages.',
					'Des conseils de cuisson et de préparation adaptés à chaque pièce.',
					'Des préparations bouchères réalisées avec soin.',
				),
				'accent'      => '#642f2b',
				'soft'        => '#f5e9e5',
				'icon'        => '🥩',
				'image'       => 'https://images.unsplash.com/photo-1607623814075-e51df1bdc82f?auto=format&fit=crop&w=1400&q=85',
				'categories'  => array( 'Bœuf', 'Volaille', 'Charcuterie' ),
				'products'    => array(
					array(
						'slug' => 'entrecote-maturee', 'title' => 'Entrecôte maturée', 'category' => 'Bœuf',
						'excerpt' => 'Une pièce généreuse, tendre et savoureuse, maturée pour révéler ses arômes.',
						'content' => 'Notre entrecôte est sélectionnée pour son équilibre entre tendreté et goût. Demandez conseil pour la cuisson qui vous convient.',
						'price' => 29.90, 'unit' => 'kg', 'origin' => 'Élevages sélectionnés en France', 'piece' => 'Entrecôte', 'race' => 'Race à viande', 'maturation' => '21 jours', 'allergens' => '',
						'image' => 'https://images.unsplash.com/photo-1607623814075-e51df1bdc82f?auto=format&fit=crop&w=1400&q=85', 'image_alt' => 'Pièce de viande rouge présentée sur une planche',
					),
					array(
						'slug' => 'cote-de-boeuf', 'title' => 'Côte de bœuf à partager', 'category' => 'Bœuf',
						'excerpt' => 'Une belle pièce conviviale à préparer au barbecue ou au four.',
						'content' => 'Une côte choisie pour les repas à partager. Nous vous indiquons le poids et le temps de cuisson adaptés à votre table.',
						'price' => 34.90, 'unit' => 'kg', 'origin' => 'France', 'piece' => 'Côte avec os', 'race' => 'Limousine', 'maturation' => '15 jours', 'allergens' => '',
						'image' => 'https://images.unsplash.com/photo-1544025162-d76694265947?auto=format&fit=crop&w=1400&q=85', 'image_alt' => 'Côte de bœuf grillée',
					),
					array(
						'slug' => 'filet-poulet-fermier', 'title' => 'Filet de poulet fermier', 'category' => 'Volaille',
						'excerpt' => 'Un filet moelleux, idéal pour les repas du quotidien.',
						'content' => 'Une volaille sélectionnée auprès de filières françaises. Le filet se cuisine simplement à la poêle ou au four.',
						'price' => 18.90, 'unit' => 'kg', 'origin' => 'Filière française', 'piece' => 'Filet', 'race' => '', 'maturation' => '', 'allergens' => '',
						'image' => 'https://images.unsplash.com/photo-1604503468506-a8da13d82791?auto=format&fit=crop&w=1400&q=85', 'image_alt' => 'Filet de poulet cuisiné',
					),
					array(
						'slug' => 'saucisse-aux-herbes', 'title' => 'Saucisse artisanale aux herbes', 'category' => 'Charcuterie',
						'excerpt' => 'Une recette maison aux herbes, parfaite à griller ou à poêler.',
						'content' => 'Préparée dans notre atelier avec un assaisonnement équilibré. À cuire doucement pour préserver son moelleux.',
						'price' => 14.90, 'unit' => 'kg', 'origin' => 'Préparée dans notre atelier', 'piece' => 'Saucisse fraîche', 'race' => '', 'maturation' => '', 'allergens' => 'Vérifier la composition selon la recette',
						'image' => 'https://images.unsplash.com/photo-1607623814075-e51df1bdc82f?auto=format&fit=crop&w=1400&q=85', 'image_alt' => 'Préparation de boucherie artisanale',
					),
				),
				'offers' => array(
					array( 'slug' => 'panier-grillades', 'title' => 'Panier grillades à partager', 'excerpt' => 'Une sélection conviviale pour vos repas au barbecue.', 'kind' => 'commercial', 'original' => 23.00, 'price' => 19.90, 'quantity' => 10 ),
				),
			),
			'boulangerie' => array(
				'title'       => 'Boulangerie & pâtisserie',
				'shop_name'   => 'Le Fournil du Quartier',
				'eyebrow'     => 'BOULANGERIE · PÂTISSERIE',
				'headline'    => 'Du bon pain, pétri avec patience et cuit chaque matin.',
				'lead'        => 'Pains au levain, viennoiseries pur beurre et douceurs de saison préparés dans notre fournil.',
				'description' => 'Un fournil de proximité consacré au pain au levain, aux viennoiseries et à la pâtisserie artisanale.',
				'promise'     => array(
					'Des fournées quotidiennes et des recettes maîtrisées.',
					'Des farines choisies et des fermentations respectueuses du produit.',
					'Des douceurs préparées pour les petits et grands moments.',
				),
				'accent'      => '#80512e',
				'soft'        => '#f6eddf',
				'icon'        => '🥖',
				'image'       => 'https://images.unsplash.com/photo-1509440159596-0249088772ff?auto=format&fit=crop&w=1400&q=85',
				'categories'  => array( 'Pains', 'Viennoiseries', 'Pâtisseries' ),
				'products'    => array(
					array(
						'slug' => 'pain-campagne-levain', 'title' => 'Pain de campagne au levain', 'category' => 'Pains',
						'excerpt' => 'Une mie généreuse, une croûte dorée et une fermentation lente.',
						'content' => 'Un pain de caractère préparé au levain naturel. Idéal pour accompagner les repas et les tartines.',
						'price' => 5.20, 'unit' => 'kg', 'origin' => 'Farines françaises', 'flour' => 'Blé T80 et seigle', 'weight' => 'Environ 750 g', 'ingredients' => 'Farine, eau, levain, sel', 'allergens' => 'Gluten',
						'image' => 'https://images.unsplash.com/photo-1509440159596-0249088772ff?auto=format&fit=crop&w=1400&q=85', 'image_alt' => 'Pain de campagne à croûte dorée',
					),
					array(
						'slug' => 'baguette-tradition', 'title' => 'Baguette tradition', 'category' => 'Pains',
						'excerpt' => 'Une baguette croustillante, façonnée et cuite au fournil.',
						'content' => 'La baguette du quotidien, avec une croûte fine et une mie alvéolée.',
						'price' => 1.30, 'unit' => 'unit', 'origin' => 'Farine française', 'flour' => 'Blé T65', 'weight' => 'Environ 250 g', 'ingredients' => 'Farine, eau, levain, sel, levure', 'allergens' => 'Gluten',
						'image' => 'https://images.unsplash.com/photo-1598373182133-52452f7691ef?auto=format&fit=crop&w=1400&q=85', 'image_alt' => 'Baguettes de tradition',
					),
					array(
						'slug' => 'croissant-pur-beurre', 'title' => 'Croissant pur beurre', 'category' => 'Viennoiseries',
						'excerpt' => 'Un feuilletage doré et une texture délicatement beurrée.',
						'content' => 'Un croissant façonné au fournil et cuit chaque matin. À savourer encore tiède.',
						'price' => 1.35, 'unit' => 'unit', 'origin' => 'Préparé au fournil', 'flour' => 'Farine de blé', 'weight' => 'Environ 65 g', 'ingredients' => 'Farine, beurre, lait, sucre, œufs, levure', 'allergens' => 'Gluten, lait, œufs',
						'image' => 'https://images.unsplash.com/photo-1555507036-ab1f4038808a?auto=format&fit=crop&w=1400&q=85', 'image_alt' => 'Croissants pur beurre',
					),
					array(
						'slug' => 'tarte-citron', 'title' => 'Tartelette citron meringuée', 'category' => 'Pâtisseries',
						'excerpt' => 'L’équilibre entre une crème citron acidulée et une meringue légère.',
						'content' => 'Une pâte croustillante, une crème citron et une meringue légèrement dorée.',
						'price' => 3.80, 'unit' => 'unit', 'origin' => 'Préparée au fournil', 'flour' => 'Farine de blé', 'weight' => 'Format individuel', 'ingredients' => 'Farine, beurre, citron, œufs, sucre', 'allergens' => 'Gluten, lait, œufs',
						'image' => 'https://images.unsplash.com/photo-1519915028121-7d3463d20b13?auto=format&fit=crop&w=1400&q=85', 'image_alt' => 'Tartelette au citron',
					),
				),
				'offers' => array(
					array( 'slug' => 'lot-viennoiseries', 'title' => 'Lot de 4 viennoiseries', 'excerpt' => 'Un assortiment de fin de journée à prix doux.', 'kind' => 'anti_waste', 'original' => 5.40, 'price' => 3.80, 'quantity' => 12 ),
				),
			),
			'fleuriste' => array(
				'title'       => 'Fleuriste & compositions',
				'shop_name'   => 'La Maison des Fleurs',
				'eyebrow'     => 'FLEURS · BOUQUETS · PLANTES',
				'headline'    => 'Des fleurs pour faire durer les belles attentions.',
				'lead'        => 'Bouquets de saison, plantes et compositions florales préparés avec sensibilité.',
				'description' => 'Un atelier floral de quartier qui compose des bouquets, sélectionne des plantes et accompagne toutes vos occasions.',
				'promise'     => array(
					'Des fleurs sélectionnées selon les arrivages et les saisons.',
					'Des bouquets composés à la main dans notre atelier.',
					'Des conseils simples pour faire durer vos fleurs et plantes.',
				),
				'accent'      => '#5d5547',
				'soft'        => '#f2eee8',
				'icon'        => '💐',
				'image'       => 'https://images.unsplash.com/photo-1490750967868-88aa4486c946?auto=format&fit=crop&w=1400&q=85',
				'categories'  => array( 'Bouquets', 'Fleurs à la tige', 'Plantes' ),
				'products'    => array(
					array(
						'slug' => 'bouquet-champetre', 'title' => 'Bouquet champêtre de saison', 'category' => 'Bouquets',
						'excerpt' => 'Une composition généreuse aux fleurs et feuillages de saison.',
						'content' => 'Chaque bouquet est composé à la main. Les variétés et nuances peuvent évoluer selon les arrivages.',
						'price' => 32.00, 'unit' => 'unit', 'origin' => 'Fleurs françaises et européennes selon saison', 'variety' => 'Fleurs champêtres et feuillages', 'colors' => 'Nuances douces et naturelles', 'season' => 'Selon arrivage',
						'image' => 'https://images.unsplash.com/photo-1490750967868-88aa4486c946?auto=format&fit=crop&w=1400&q=85', 'image_alt' => 'Bouquet de fleurs de saison',
					),
					array(
						'slug' => 'roses-rouges', 'title' => 'Rose rouge à la tige', 'category' => 'Fleurs à la tige',
						'excerpt' => 'Une rose élégante, à offrir seule ou dans une composition.',
						'content' => 'Choisissez le nombre de tiges souhaité. La longueur et la variété dépendent des arrivages.',
						'price' => 4.50, 'unit' => 'unit', 'origin' => 'Selon arrivage', 'variety' => 'Rose à grandes fleurs', 'colors' => 'Rouge', 'season' => 'Toute l’année selon arrivage',
						'image' => 'https://images.unsplash.com/photo-1518895949257-7621c3c786d7?auto=format&fit=crop&w=1400&q=85', 'image_alt' => 'Rose rouge',
					),
					array(
						'slug' => 'orchidee-phalaenopsis', 'title' => 'Orchidée phalaenopsis', 'category' => 'Plantes',
						'excerpt' => 'Une plante fleurie pour apporter une touche délicate à votre intérieur.',
						'content' => 'Une orchidée facile à intégrer dans un intérieur lumineux. Nos conseils d’entretien sont disponibles en boutique.',
						'price' => 28.90, 'unit' => 'unit', 'origin' => 'Horticulture spécialisée', 'variety' => 'Phalaenopsis', 'colors' => 'Blanc ou rose selon arrivage', 'season' => 'Toute l’année',
						'image' => 'https://images.unsplash.com/photo-1566907225472-514a3b6a1e42?auto=format&fit=crop&w=1400&q=85', 'image_alt' => 'Orchidée en pot',
					),
					array(
						'slug' => 'composition-fleurs-sechees', 'title' => 'Composition de fleurs séchées', 'category' => 'Bouquets',
						'excerpt' => 'Une création décorative qui traverse les saisons.',
						'content' => 'Composition réalisée à l’atelier avec des fleurs séchées et stabilisées. Chaque pièce est légèrement différente.',
						'price' => 39.90, 'unit' => 'unit', 'origin' => 'Assemblage dans notre atelier', 'variety' => 'Fleurs séchées et graminées', 'colors' => 'Naturel, beige et terracotta', 'season' => 'Toute l’année',
						'image' => 'https://images.unsplash.com/photo-1525310072745-f49212b5ac6d?auto=format&fit=crop&w=1400&q=85', 'image_alt' => 'Composition de fleurs séchées',
					),
				),
				'offers' => array(
					array( 'slug' => 'bouquet-semaine', 'title' => 'Bouquet de saison — format généreux', 'excerpt' => 'Une composition florale à prix découverte.', 'kind' => 'commercial', 'original' => 36.00, 'price' => 29.90, 'quantity' => 8 ),
				),
			),
			'epicerie' => array(
				'title'       => 'Épicerie & produits locaux',
				'shop_name'   => 'Le Comptoir des Saveurs',
				'eyebrow'     => 'ÉPICERIE · PRODUCTEURS · TERROIR',
				'headline'    => 'Les bons produits, les bonnes rencontres.',
				'lead'        => 'Une sélection gourmande de produits du quotidien, de spécialités et de producteurs.',
				'description' => 'Une épicerie de proximité qui met en avant les produits de saison, les producteurs et les découvertes gourmandes.',
				'promise'     => array(
					'Des produits choisis pour leur goût et leur provenance.',
					'Des arrivages de saison et des conseils pour les cuisiner.',
					'Des spécialités à découvrir au fil des rayons.',
				),
				'accent'      => '#476044',
				'soft'        => '#edf2e8',
				'icon'        => '🧺',
				'image'       => 'https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&w=1400&q=85',
				'categories'  => array( 'Fruits & légumes', 'Épicerie salée', 'Épicerie sucrée' ),
				'products'    => array(
					array(
						'slug' => 'tomates-anciennes', 'title' => 'Tomates anciennes', 'category' => 'Fruits & légumes',
						'excerpt' => 'Un assortiment de variétés colorées, idéal en salade.',
						'content' => 'Des tomates de saison sélectionnées pour leur maturité. Les variétés évoluent selon la production.',
						'price' => 5.90, 'unit' => 'kg', 'origin' => 'Producteurs régionaux selon saison', 'weight' => 'Vente au poids', 'ingredients' => 'Tomates', 'allergens' => '',
						'image' => 'https://images.unsplash.com/photo-1546094096-0df4bcaaa337?auto=format&fit=crop&w=1400&q=85', 'image_alt' => 'Tomates colorées sur un étal',
					),
					array(
						'slug' => 'huile-olive-vierge', 'title' => 'Huile d’olive extra vierge', 'category' => 'Épicerie salée',
						'excerpt' => 'Une huile fruitée pour assaisonner et cuisiner.',
						'content' => 'Une huile d’olive de caractère, à utiliser en assaisonnement ou en finition.',
						'price' => 14.50, 'unit' => 'unit', 'origin' => 'Méditerranée', 'brand' => 'Sélection du Comptoir', 'volume' => '75 cl', 'ingredients' => 'Huile d’olive extra vierge',
						'image' => 'https://images.unsplash.com/photo-1474979266404-7eaacbcd87c5?auto=format&fit=crop&w=1400&q=85', 'image_alt' => 'Bouteille d’huile d’olive',
					),
					array(
						'slug' => 'miel-fleurs-local', 'title' => 'Miel de fleurs local', 'category' => 'Épicerie sucrée',
						'excerpt' => 'Un miel doux à savourer sur une tartine ou dans une infusion.',
						'content' => 'Un miel issu d’une récolte de fleurs variées. La texture et la couleur évoluent selon la saison.',
						'price' => 9.90, 'unit' => 'unit', 'origin' => 'Apiculteur local', 'brand' => 'Les Ruchers du Terroir', 'weight' => 'Pot de 250 g', 'ingredients' => 'Miel toutes fleurs',
						'image' => 'https://images.unsplash.com/photo-1587049352851-8d4e89133924?auto=format&fit=crop&w=1400&q=85', 'image_alt' => 'Pot de miel',
					),
					array(
						'slug' => 'pates-artisanales', 'title' => 'Pâtes artisanales', 'category' => 'Épicerie salée',
						'excerpt' => 'Des pâtes de qualité pour les repas simples et généreux.',
						'content' => 'Une sélection de pâtes sèches à accompagner de sauces maison ou de légumes de saison.',
						'price' => 4.20, 'unit' => 'unit', 'origin' => 'Fabrication artisanale', 'brand' => 'Le Moulin Gourmand', 'weight' => 'Sachet de 500 g', 'ingredients' => 'Semoule de blé dur, eau', 'allergens' => 'Gluten',
						'image' => 'https://images.unsplash.com/photo-1551462147-ff29053bfc14?auto=format&fit=crop&w=1400&q=85', 'image_alt' => 'Pâtes sèches artisanales',
					),
				),
				'offers' => array(
					array( 'slug' => 'panier-producteurs', 'title' => 'Panier découverte des producteurs', 'excerpt' => 'Un assortiment de produits sélectionnés pour la semaine.', 'kind' => 'commercial', 'original' => 24.90, 'price' => 21.90, 'quantity' => 10 ),
				),
			),
			'mode' => array(
				'title'       => 'Boutique de mode',
				'shop_name'   => 'L’Allure du Quartier',
				'eyebrow'     => 'MODE · ACCESSOIRES · CONSEIL',
				'headline'    => 'Des pièces choisies pour votre style.',
				'lead'        => 'Vêtements, accessoires et belles matières à découvrir en boutique, avec des conseils personnalisés.',
				'description' => 'Une boutique de prêt-à-porter qui compose des silhouettes faciles à porter et sélectionne des matières agréables.',
				'promise'     => array(
					'Des collections sélectionnées avec attention.',
					'Des conseils de coupe, de taille et d’association.',
					'Des pièces et accessoires pour compléter votre vestiaire.',
				),
				'accent'      => '#343b4f',
				'soft'        => '#eceef4',
				'icon'        => '🧥',
				'image'       => 'https://images.unsplash.com/photo-1483985988355-763728e1935b?auto=format&fit=crop&w=1400&q=85',
				'categories'  => array( 'Vêtements', 'Accessoires', 'Sacs & petite maroquinerie' ),
				'products'    => array(
					array(
						'slug' => 'chemise-lin', 'title' => 'Chemise en lin', 'category' => 'Vêtements',
						'excerpt' => 'Une coupe facile à porter dans une matière naturelle et respirante.',
						'content' => 'Une pièce polyvalente à porter seule ou en superposition. Disponible en plusieurs tailles selon les stocks de la boutique.',
						'price' => 59.90, 'unit' => 'unit', 'brand' => 'Atelier du Quartier', 'material' => '100 % lin', 'size' => 'Du 36 au 44', 'colors' => 'Écru, bleu et sauge',
						'image' => 'https://images.unsplash.com/photo-1596755094514-f87e34085b2c?auto=format&fit=crop&w=1400&q=85', 'image_alt' => 'Chemise en lin',
					),
					array(
						'slug' => 'veste-legere', 'title' => 'Veste légère de mi-saison', 'category' => 'Vêtements',
						'excerpt' => 'Une veste structurée pour accompagner les tenues du quotidien.',
						'content' => 'Une coupe confortable et facile à associer. Demandez conseil en boutique pour choisir votre taille.',
						'price' => 89.90, 'unit' => 'unit', 'brand' => 'Maison Urbaine', 'material' => 'Coton mélangé', 'size' => 'Du 36 au 44', 'colors' => 'Marine et beige',
						'image' => 'https://images.unsplash.com/photo-1591047139829-d91aecb6caea?auto=format&fit=crop&w=1400&q=85', 'image_alt' => 'Veste de mi-saison',
					),
					array(
						'slug' => 'sac-cuir-camel', 'title' => 'Sac camel au format quotidien', 'category' => 'Sacs & petite maroquinerie',
						'excerpt' => 'Un sac pratique avec une silhouette intemporelle.',
						'content' => 'Un format pensé pour accompagner les déplacements du quotidien. Les finitions sont à découvrir en boutique.',
						'price' => 74.90, 'unit' => 'unit', 'brand' => 'Ligne Essentielle', 'material' => 'Cuir', 'size' => 'Format moyen', 'colors' => 'Camel',
						'image' => 'https://images.unsplash.com/photo-1584917865442-de89df76afd3?auto=format&fit=crop&w=1400&q=85', 'image_alt' => 'Sac à main camel',
					),
					array(
						'slug' => 'echarpe-laine', 'title' => 'Écharpe douce en laine', 'category' => 'Accessoires',
						'excerpt' => 'Un accessoire chaud et doux pour compléter une tenue.',
						'content' => 'Une écharpe facile à porter, proposée dans des coloris intemporels.',
						'price' => 39.90, 'unit' => 'unit', 'brand' => 'Ligne Essentielle', 'material' => 'Laine mélangée', 'size' => '180 × 35 cm', 'colors' => 'Gris, camel et écru',
						'image' => 'https://images.unsplash.com/photo-1457545195570-67f207084966?auto=format&fit=crop&w=1400&q=85', 'image_alt' => 'Écharpe en laine',
					),
				),
				'offers' => array(
					array( 'slug' => 'selection-look', 'title' => 'Sélection look de saison', 'excerpt' => 'Une remise découverte sur une sélection de pièces.', 'kind' => 'commercial', 'original' => 110.00, 'price' => 89.00, 'quantity' => 6 ),
				),
			),
			'decoration' => array(
				'title'       => 'Décoration & maison',
				'shop_name'   => 'L’Intérieur Singulier',
				'eyebrow'     => 'DÉCORATION · MAISON · ART DE VIVRE',
				'headline'    => 'Des objets choisis pour rendre votre intérieur unique.',
				'lead'        => 'Objets décoratifs, matières naturelles et idées cadeaux pour donner du caractère à votre maison.',
				'description' => 'Une boutique de décoration et d’art de vivre qui sélectionne objets, luminaires et accessoires pour la maison.',
				'promise'     => array(
					'Des objets décoratifs choisis pour leur matière et leur finition.',
					'Des idées pour harmoniser couleurs, textures et volumes.',
					'Des conseils pour trouver le détail qui change une pièce.',
				),
				'accent'      => '#62513f',
				'soft'        => '#f0ebe4',
				'icon'        => '🪴',
				'image'       => 'https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=1400&q=85',
				'categories'  => array( 'Objets décoratifs', 'Luminaires', 'Textiles & art de la table' ),
				'products'    => array(
					array(
						'slug' => 'vase-ceramique', 'title' => 'Vase en céramique', 'category' => 'Objets décoratifs',
						'excerpt' => 'Une pièce décorative aux lignes sobres, à poser seule ou avec quelques tiges.',
						'content' => 'Un vase décoratif qui apporte une touche artisanale à une étagère ou une table. Chaque finition peut présenter de légères variations.',
						'price' => 34.90, 'unit' => 'unit', 'origin' => 'Atelier partenaire', 'brand' => 'Maison Matière', 'material' => 'Céramique', 'size' => 'Hauteur 24 cm',
						'image' => 'https://images.unsplash.com/photo-1578500494198-246f612d3b3d?auto=format&fit=crop&w=1400&q=85', 'image_alt' => 'Vase en céramique',
					),
					array(
						'slug' => 'lampe-ambiance', 'title' => 'Lampe d’ambiance', 'category' => 'Luminaires',
						'excerpt' => 'Une lumière douce pour créer une atmosphère chaleureuse.',
						'content' => 'Une lampe décorative qui trouve sa place sur une console, une table de chevet ou un bureau.',
						'price' => 89.90, 'unit' => 'unit', 'origin' => 'Sélection de créateurs', 'brand' => 'Lumière Douce', 'material' => 'Métal et verre', 'size' => 'Hauteur 38 cm',
						'image' => 'https://images.unsplash.com/photo-1507473885765-e6ed057f782c?auto=format&fit=crop&w=1400&q=85', 'image_alt' => 'Lampe de décoration',
					),
					array(
						'slug' => 'coussin-lin-lave', 'title' => 'Coussin en lin lavé', 'category' => 'Textiles & art de la table',
						'excerpt' => 'Une texture souple pour réchauffer canapé ou fauteuil.',
						'content' => 'Un coussin au toucher naturel, facile à associer à des matières bois, laine ou céramique.',
						'price' => 29.90, 'unit' => 'unit', 'brand' => 'Maison Matière', 'material' => 'Lin lavé', 'size' => '45 × 45 cm', 'colors' => 'Sable, argile et olive',
						'image' => 'https://images.unsplash.com/photo-1584100936595-c0654b55a2e2?auto=format&fit=crop&w=1400&q=85', 'image_alt' => 'Coussin décoratif en lin',
					),
					array(
						'slug' => 'plateau-chene', 'title' => 'Plateau en chêne', 'category' => 'Textiles & art de la table',
						'excerpt' => 'Un plateau en bois pour les petits-déjeuners et les moments partagés.',
						'content' => 'Une pièce utile et décorative en bois, à utiliser pour servir ou mettre en scène quelques objets.',
						'price' => 42.00, 'unit' => 'unit', 'origin' => 'Bois issu de filières européennes', 'brand' => 'Atelier du Bois', 'material' => 'Chêne', 'size' => '40 × 25 cm',
						'image' => 'https://images.unsplash.com/photo-1603199506016-b9a594b593c0?auto=format&fit=crop&w=1400&q=85', 'image_alt' => 'Plateau en bois',
					),
				),
				'offers' => array(
					array( 'slug' => 'duo-vase-bougie', 'title' => 'Duo vase et bougie', 'excerpt' => 'Un duo cadeau pour créer une ambiance douce à la maison.', 'kind' => 'commercial', 'original' => 54.00, 'price' => 44.00, 'quantity' => 5 ),
				),
			),
		);
	}

	/**
	 * Enregistre le sous-menu.
	 *
	 * @return void
	 */
	public function register_menu() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			return;
		}

		add_submenu_page(
			'localcommerce-manager',
			__( 'Démonstrations par métier', 'localcommerce-manager' ),
			__( 'Démonstrations', 'localcommerce-manager' ),
			'manage_localcommerce',
			'localcommerce-demos',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Affiche la bibliothèque des démonstrations.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			wp_die( esc_html__( 'Vous ne pouvez pas gérer les démonstrations.', 'localcommerce-manager' ) );
		}

		$demos = $this->get_demo_definitions();
		$installed = $this->get_managed_posts();
		$counts = array(
			'pages'    => 0,
			'products' => 0,
			'offers'   => 0,
		);
		foreach ( $installed as $post ) {
			if ( 'page' === $post->post_type ) {
				++$counts['pages'];
			} elseif ( 'lc_product' === $post->post_type ) {
				++$counts['products'];
			} elseif ( 'lc_offer' === $post->post_type ) {
				++$counts['offers'];
			}
		}

		?>
		<div class="wrap lc-admin lc-demo-library">
			<header class="lc-page-header">
				<div>
					<p class="lc-eyebrow"><?php esc_html_e( 'BIBLIOTHÈQUE DE SITES EXEMPLES', 'localcommerce-manager' ); ?></p>
					<h1><?php esc_html_e( 'Démonstrations LocalCommerce', 'localcommerce-manager' ); ?></h1>
					<p><?php esc_html_e( 'Six vitrines préremplies pour découvrir LocalCommerce dans des situations concrètes : pages d’accueil, catégories, produits, prix au bon format et offres adaptées à chaque métier.', 'localcommerce-manager' ); ?></p>
				</div>
			</header>

			<div class="lc-demo-library__presentation-link">
				<a class="button button-primary button-hero" href="<?php echo esc_url( LocalCommerce_Presentation::instance()->get_presentation_url() ); ?>" target="_blank" rel="noopener noreferrer">
					<span class="dashicons dashicons-controls-play" aria-hidden="true"></span>
					<?php esc_html_e( 'Lancer la présentation commerciale', 'localcommerce-manager' ); ?>
				</a>
				<p><?php esc_html_e( 'Ouvre les six vitrines dans une interface sans administration, avec navigation et plein écran.', 'localcommerce-manager' ); ?></p>
			</div>

			<?php if ( isset( $_GET['installed'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['installed'] ) ) ) : ?>
				<div class="notice notice-success is-dismissible"><p>
					<?php
					printf(
						/* translators: 1: pages, 2: products, 3: offers, 4: already present. */
						esc_html__( 'Démonstrations installées. Pages : %1$d · Produits : %2$d · Offres : %3$d · Éléments déjà présents et conservés : %4$d.', 'localcommerce-manager' ),
						isset( $_GET['pages'] ) ? absint( $_GET['pages'] ) : 0,
						isset( $_GET['products'] ) ? absint( $_GET['products'] ) : 0,
						isset( $_GET['offers'] ) ? absint( $_GET['offers'] ) : 0,
						isset( $_GET['skipped'] ) ? absint( $_GET['skipped'] ) : 0
					);
					?>
				</p></div>
			<?php elseif ( isset( $_GET['deleted'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['deleted'] ) ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Les contenus de démonstration créés par LocalCommerce ont été supprimés. Les autres pages, produits, offres et catégories n’ont pas été touchés.', 'localcommerce-manager' ); ?></p></div>
			<?php endif; ?>

			<section class="lc-demo-library__summary">
				<div>
					<strong><?php echo esc_html( number_format_i18n( $counts['pages'] ) ); ?></strong>
					<span><?php esc_html_e( 'pages exemples', 'localcommerce-manager' ); ?></span>
				</div>
				<div>
					<strong><?php echo esc_html( number_format_i18n( $counts['products'] ) ); ?></strong>
					<span><?php esc_html_e( 'produits exemples', 'localcommerce-manager' ); ?></span>
				</div>
				<div>
					<strong><?php echo esc_html( number_format_i18n( $counts['offers'] ) ); ?></strong>
					<span><?php esc_html_e( 'offres exemples', 'localcommerce-manager' ); ?></span>
				</div>
			</section>

			<div class="lc-demo-library__notice">
				<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
				<p><strong><?php esc_html_e( 'À utiliser sur un site de test ou de démonstration.', 'localcommerce-manager' ); ?></strong>
				<?php esc_html_e( 'Les produits, offres et pages importés sont publiés et visibles des visiteurs. Ils ne modifient pas le profil de votre établissement. L’import est idempotent : les éléments déjà présents ne sont pas dupliqués. Le nettoyage ne supprime que les contenus marqués comme créés par cette bibliothèque.', 'localcommerce-manager' ); ?></p>
			</div>

			<div class="lc-demo-library__actions">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="lc_install_demos">
					<?php wp_nonce_field( 'lc_install_demos' ); ?>
					<button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Installer les six démonstrations', 'localcommerce-manager' ); ?></button>
				</form>
				<?php if ( ! empty( $installed ) ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return window.confirm('<?php echo esc_js( __( 'Supprimer définitivement les pages, produits et offres créés par la bibliothèque de démonstrations ?', 'localcommerce-manager' ) ); ?>');">
						<input type="hidden" name="action" value="lc_delete_demos">
						<?php wp_nonce_field( 'lc_delete_demos' ); ?>
						<button type="submit" class="button button-secondary"><?php esc_html_e( 'Supprimer les contenus de démonstration', 'localcommerce-manager' ); ?></button>
					</form>
				<?php endif; ?>
			</div>

			<div class="lc-demo-library__grid">
				<?php foreach ( $demos as $key => $demo ) : ?>
					<?php
					$page = $this->find_managed_post( 'page', 'page-' . $key );
					$product_count = $this->count_managed_posts( 'lc_product', $key );
					$offer_count = $this->count_managed_posts( 'lc_offer', $key );
					?>
					<article class="lc-demo-card" style="--lc-demo-accent:<?php echo esc_attr( $demo['accent'] ); ?>;--lc-demo-soft:<?php echo esc_attr( $demo['soft'] ); ?>">
						<div class="lc-demo-card__cover">
							<span class="lc-demo-card__icon" aria-hidden="true"><?php echo esc_html( $demo['icon'] ); ?></span>
							<span class="lc-demo-card__eyebrow"><?php echo esc_html( $demo['eyebrow'] ); ?></span>
							<h2><?php echo esc_html( $demo['shop_name'] ); ?></h2>
						</div>
						<div class="lc-demo-card__body">
							<p><?php echo esc_html( $demo['lead'] ); ?></p>
							<ul>
								<li><?php echo esc_html( count( $demo['products'] ) . ' ' . __( 'produits d’exemple', 'localcommerce-manager' ) ); ?></li>
								<li><?php echo esc_html( count( $demo['categories'] ) . ' ' . __( 'catégories', 'localcommerce-manager' ) ); ?></li>
								<li><?php echo esc_html( count( $demo['offers'] ) . ' ' . __( 'offre', 'localcommerce-manager' ) ); ?></li>
							</ul>
							<?php if ( $page ) : ?>
								<div class="lc-demo-card__status"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><?php esc_html_e( 'Démonstration installée', 'localcommerce-manager' ); ?></div>
								<div class="lc-demo-card__links">
									<a class="button button-primary" href="<?php echo esc_url( get_permalink( $page ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Voir la démo', 'localcommerce-manager' ); ?></a>
									<a class="button" href="<?php echo esc_url( get_edit_post_link( $page->ID ) ); ?>"><?php esc_html_e( 'Modifier', 'localcommerce-manager' ); ?></a>
								</div>
							<?php else : ?>
								<p class="lc-demo-card__status lc-demo-card__status--pending"><?php esc_html_e( 'Prête à installer', 'localcommerce-manager' ); ?></p>
							<?php endif; ?>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
			<p class="description"><?php esc_html_e( 'Les images sont illustratives et chargées depuis Unsplash. Remplacez-les par vos propres photos avant toute utilisation commerciale.', 'localcommerce-manager' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Traite l'import des six démonstrations.
	 *
	 * @return void
	 */
	public function handle_install() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			wp_die( esc_html__( 'Action non autorisée.', 'localcommerce-manager' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'lc_install_demos' );

		$result = $this->install_all_demos();

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'     => 'localcommerce-demos',
					'installed'=> '1',
					'pages'    => $result['pages'],
					'products' => $result['products'],
					'offers'   => $result['offers'],
					'skipped'  => $result['skipped'],
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Traite le nettoyage des contenus de démonstration.
	 *
	 * @return void
	 */
	public function handle_delete() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			wp_die( esc_html__( 'Action non autorisée.', 'localcommerce-manager' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'lc_delete_demos' );

		$this->delete_all_demos();

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'localcommerce-demos',
					'deleted' => '1',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Installe les six jeux de données sans créer de doublons.
	 *
	 * @return array
	 */
	public function install_all_demos() {
		$counts = array(
			'pages'    => 0,
			'products' => 0,
			'offers'   => 0,
			'skipped'  => 0,
		);

		foreach ( $this->get_demo_definitions() as $key => $demo ) {
			$parent_id = $this->ensure_demo_term( $key, 'catalogue' . '-' . $key, 'Démo — ' . $demo['title'], 0 );
			$category_ids = array();
			foreach ( $demo['categories'] as $category_name ) {
				$category_slug = sanitize_title( 'demo-' . $key . '-' . $category_name );
				$category_ids[ $category_name ] = $this->ensure_demo_term( $key, $category_slug, $category_name, $parent_id );
			}

			foreach ( $demo['products'] as $product ) {
				$record_key = 'product-' . $key . '-' . $product['slug'];
				if ( $this->find_managed_post_by_record_key( $record_key ) ) {
					++$counts['skipped'];
					continue;
				}

				$product_id = wp_insert_post(
					array(
						'post_type'    => 'lc_product',
						'post_status'  => 'publish',
						'post_title'   => $product['title'],
						'post_name'    => 'demo-' . $key . '-' . $product['slug'],
						'post_excerpt' => $product['excerpt'],
						'post_content' => $product['content'],
						'post_author'  => get_current_user_id(),
					),
					true
				);
				if ( is_wp_error( $product_id ) ) {
					continue;
				}

				$this->mark_managed_post( $product_id, $key, $record_key );
				wp_set_object_terms( $product_id, array( $category_ids[ $product['category'] ] ), 'lc_product_category' );
				update_post_meta( $product_id, '_lc_product_price', (float) $product['price'] );
				update_post_meta( $product_id, '_lc_product_price_mode', 'show' );
				update_post_meta( $product_id, '_lc_product_price_unit', $product['unit'] );
				update_post_meta( $product_id, '_lc_demo_image', esc_url_raw( $product['image'], array( 'https' ) ) );
				update_post_meta( $product_id, '_lc_demo_image_alt', sanitize_text_field( $product['image_alt'] ) );

				$attribute_keys = array( 'origin', 'piece', 'race', 'maturation', 'flour', 'allergens', 'weight', 'ingredients', 'variety', 'colors', 'season', 'brand', 'material', 'size', 'volume' );
				foreach ( $attribute_keys as $attribute_key ) {
					if ( isset( $product[ $attribute_key ] ) && '' !== $product[ $attribute_key ] ) {
						update_post_meta( $product_id, '_lc_attr_' . $attribute_key, sanitize_text_field( $product[ $attribute_key ] ) );
					}
				}
				++$counts['products'];
			}

			foreach ( $demo['offers'] as $offer ) {
				$record_key = 'offer-' . $key . '-' . $offer['slug'];
				if ( $this->find_managed_post_by_record_key( $record_key ) ) {
					++$counts['skipped'];
					continue;
				}

				$offer_id = wp_insert_post(
					array(
						'post_type'    => 'lc_offer',
						'post_status'  => 'publish',
						'post_title'   => $offer['title'],
						'post_name'    => 'demo-' . $key . '-' . $offer['slug'],
						'post_excerpt' => $offer['excerpt'],
						'post_content' => $offer['excerpt'],
						'post_author'  => get_current_user_id(),
					),
					true
				);
				if ( is_wp_error( $offer_id ) ) {
					continue;
				}

				$this->mark_managed_post( $offer_id, $key, $record_key );
				update_post_meta( $offer_id, '_lc_offer_kind', $offer['kind'] );
				update_post_meta( $offer_id, '_lc_price_original', (float) $offer['original'] );
				update_post_meta( $offer_id, '_lc_price_offer', (float) $offer['price'] );
				update_post_meta( $offer_id, '_lc_quantity_available', absint( $offer['quantity'] ) );
				update_post_meta( $offer_id, '_lc_demo_image', esc_url_raw( $demo['image'], array( 'https' ) ) );
				update_post_meta( $offer_id, '_lc_demo_image_alt', sanitize_text_field( $demo['title'] ) );
				update_post_meta( $offer_id, '_lc_available_from', current_datetime()->modify( '-1 day' )->format( 'Y-m-d\TH:i' ) );
				update_post_meta( $offer_id, '_lc_available_until', current_datetime()->modify( '+21 days' )->format( 'Y-m-d\TH:i' ) );
				++$counts['offers'];
			}

			$page_record_key = 'page-' . $key;
			if ( $this->find_managed_post_by_record_key( $page_record_key ) ) {
				++$counts['skipped'];
				continue;
			}

			$page_id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => 'Démo — ' . $demo['title'],
					'post_name'    => 'demo-' . $key,
					'post_content' => $this->build_demo_page_content( $key, $demo ),
					'post_author'  => get_current_user_id(),
				),
				true
			);
			if ( is_wp_error( $page_id ) ) {
				continue;
			}
			$this->mark_managed_post( $page_id, $key, $page_record_key );
			++$counts['pages'];
		}

		return $counts;
	}

	/**
	 * Construit la page d'accueil dédiée à une démonstration.
	 *
	 * @param string $key  Identifiant métier.
	 * @param array  $demo Configuration métier.
	 * @return string
	 */
	public function build_demo_page_content( $key, $demo ) {
		$accent = esc_attr( $demo['accent'] );
		$icon   = esc_html( $demo['icon'] );
		$eyebrow = esc_html( $demo['eyebrow'] );
		$headline = esc_html( $demo['headline'] );
		$lead = esc_html( $demo['lead'] );
		$shop_name = esc_html( $demo['shop_name'] );
		$hero_style = esc_attr( "background-color:" . $accent . ";--lc-demo-image:url('" . esc_url( $demo['image'] ) . "')" );
		$promise_blocks = '';
		foreach ( $demo['promise'] as $index => $promise ) {
			$promise_blocks .= '<!-- wp:paragraph {"className":"lc-demo-promise__item"} --><p class="lc-demo-promise__item"><span aria-hidden="true">' . esc_html( array( '01', '02', '03' )[ $index ] ) . '</span> ' . esc_html( $promise ) . '</p><!-- /wp:paragraph -->';
		}

		$content  = '<!-- wp:group {"align":"full","className":"lc-demo-hero","style":{"color":{"background":"' . $accent . '"}},"layout":{"type":"constrained"}} -->';
		$content .= '<div class="wp-block-group alignfull lc-demo-hero" style="' . $hero_style . '">';
		$content .= '<!-- wp:paragraph {"className":"lc-demo-hero__eyebrow"} --><p class="lc-demo-hero__eyebrow">' . $icon . ' &nbsp; ' . $eyebrow . ' · EXEMPLE À PERSONNALISER</p><!-- /wp:paragraph -->';
		$content .= '<!-- wp:heading {"level":1,"className":"lc-demo-hero__title"} --><h1 class="wp-block-heading lc-demo-hero__title">' . $headline . '</h1><!-- /wp:heading -->';
		$content .= '<!-- wp:paragraph {"className":"lc-demo-hero__lead"} --><p class="lc-demo-hero__lead">' . $lead . '</p><!-- /wp:paragraph -->';
		$content .= '<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button {"className":"lc-demo-hero__button"} --><div class="wp-block-button lc-demo-hero__button"><a class="wp-block-button__link wp-element-button" href="#selection">' . esc_html__( 'Découvrir la sélection', 'localcommerce-manager' ) . ' →</a></div><!-- /wp:button --><!-- wp:button {"className":"is-style-outline lc-demo-hero__button-secondary"} --><div class="wp-block-button is-style-outline lc-demo-hero__button-secondary"><a class="wp-block-button__link wp-element-button" href="#contact">' . esc_html__( 'Nous contacter', 'localcommerce-manager' ) . '</a></div><!-- /wp:button --></div><!-- /wp:buttons>';
		$content .= '<p class="lc-demo-hero__shop-name">' . $shop_name . '</p>';
		$content .= '</div><!-- /wp:group -->';

		$content .= '<!-- wp:group {"className":"lc-demo-promise","layout":{"type":"constrained"}} --><div class="wp-block-group lc-demo-promise">';
		$content .= '<!-- wp:paragraph {"className":"lc-demo-section-kicker"} --><p class="lc-demo-section-kicker">' . esc_html__( 'L’ESPRIT DE LA MAISON', 'localcommerce-manager' ) . '</p><!-- /wp:paragraph -->';
		$content .= '<!-- wp:heading {"level":2} --><h2 class="wp-block-heading">' . esc_html__( 'Une boutique, des attentions qui font la différence.', 'localcommerce-manager' ) . '</h2><!-- /wp:heading -->';
		$content .= $promise_blocks;
		$content .= '</div><!-- /wp:group -->';

		$content .= '<!-- wp:group {"anchor":"selection","className":"lc-demo-products","layout":{"type":"constrained"}} --><div id="selection" class="wp-block-group lc-demo-products">';
		$content .= '<!-- wp:paragraph {"className":"lc-demo-section-kicker"} --><p class="lc-demo-section-kicker">' . esc_html__( 'LA SÉLECTION', 'localcommerce-manager' ) . '</p><!-- /wp:paragraph -->';
		$content .= '<!-- wp:heading {"level":2} --><h2 class="wp-block-heading">' . esc_html__( 'Quelques produits à découvrir', 'localcommerce-manager' ) . '</h2><!-- /wp:heading -->';
		$content .= '<!-- wp:localcommerce/featured-products {"limit":6,"columns":3,"showSearch":false,"showCategoryFilter":false,"showSort":false,"demoKey":"' . esc_attr( $key ) . '"} /-->';
		$content .= '</div><!-- /wp:group -->';

		$content .= '<!-- wp:group {"className":"lc-demo-offers","layout":{"type":"constrained"}} --><div class="wp-block-group lc-demo-offers">';
		$content .= '<!-- wp:paragraph {"className":"lc-demo-section-kicker"} --><p class="lc-demo-section-kicker">' . esc_html__( 'LE BON MOMENT', 'localcommerce-manager' ) . '</p><!-- /wp:paragraph -->';
		$content .= '<!-- wp:heading {"level":2} --><h2 class="wp-block-heading">' . esc_html__( 'Les offres de la boutique', 'localcommerce-manager' ) . '</h2><!-- /wp:heading -->';
		$content .= '<!-- wp:localcommerce/offers-grid {"limit":3,"offerKind":"all","demoKey":"' . esc_attr( $key ) . '"} /-->';
		$content .= '</div><!-- /wp:group -->';

		$content .= '<!-- wp:group {"anchor":"contact","className":"lc-demo-contact","layout":{"type":"constrained"}} --><div id="contact" class="wp-block-group lc-demo-contact">';
		$content .= '<!-- wp:heading {"level":2} --><h2 class="wp-block-heading">' . esc_html__( 'Une question ou un conseil ?', 'localcommerce-manager' ) . '</h2><!-- /wp:heading -->';
		$content .= '<!-- wp:paragraph --><p>' . sprintf( esc_html__( 'L’équipe de %s est à votre écoute. Ce formulaire de démonstration utilise les coordonnées configurées dans Mon établissement.', 'localcommerce-manager' ), $shop_name ) . '</p><!-- /wp:paragraph -->';
		$content .= '<!-- wp:localcommerce/contact-form /-->';
		$content .= '</div><!-- /wp:group -->';

		return $content;
	}

	/**
	 * Crée ou retrouve une catégorie appartenant à la bibliothèque de démos.
	 *
	 * @param string $demo_key Identifiant métier.
	 * @param string $slug     Slug du terme.
	 * @param string $name     Libellé.
	 * @param int    $parent   Parent.
	 * @return int
	 */
	private function ensure_demo_term( $demo_key, $slug, $name, $parent ) {
		$term = get_term_by( 'slug', $slug, 'lc_product_category' );
		if ( $term && ! is_wp_error( $term ) ) {
			return (int) $term->term_id;
		}

		$created = wp_insert_term(
			$name,
			'lc_product_category',
			array(
				'slug'   => $slug,
				'parent' => absint( $parent ),
			)
		);
		if ( is_wp_error( $created ) ) {
			if ( 'term_exists' === $created->get_error_code() ) {
				return absint( $created->get_error_data() );
			}
			return 0;
		}

		update_term_meta( $created['term_id'], '_lc_demo_managed', '1' );
		update_term_meta( $created['term_id'], '_lc_demo_key', $demo_key );

		return absint( $created['term_id'] );
	}

	/**
	 * Marque un contenu comme appartenant à la bibliothèque.
	 *
	 * @param int    $post_id   Identifiant de post.
	 * @param string $demo_key Métier.
	 * @param string $record   Clé stable.
	 * @return void
	 */
	private function mark_managed_post( $post_id, $demo_key, $record ) {
		update_post_meta( $post_id, '_lc_demo_managed', '1' );
		update_post_meta( $post_id, '_lc_demo_key', sanitize_key( $demo_key ) );
		update_post_meta( $post_id, '_lc_demo_record_key', sanitize_key( $record ) );
	}

	/**
	 * Retrouve un contenu de démonstration par sa clé stable.
	 *
	 * @param string $record Clé stable.
	 * @return WP_Post|null
	 */
	private function find_managed_post_by_record_key( $record ) {
		$posts = get_posts(
			array(
				'post_type'      => array( 'page', 'lc_product', 'lc_offer' ),
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => 1,
				'fields'         => 'all',
				'meta_query'     => array(
					array(
						'key'   => '_lc_demo_managed',
						'value' => '1',
					),
					array(
						'key'   => '_lc_demo_record_key',
						'value' => $record,
					),
				),
			)
		);

		return ! empty( $posts ) ? $posts[0] : null;
	}

	/**
	 * Retrouve la page de démonstration d'un métier.
	 *
	 * @param string $demo_key Métier.
	 * @return WP_Post|null
	 */
	private function find_managed_post( $post_type, $record ) {
		$posts = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => 1,
				'meta_query'     => array(
					array( 'key' => '_lc_demo_managed', 'value' => '1' ),
					array( 'key' => '_lc_demo_record_key', 'value' => $record ),
				),
			)
		);

		return ! empty( $posts ) ? $posts[0] : null;
	}

	/**
	 * Compte les contenus de démonstration d'un métier.
	 *
	 * @param string $post_type Type de contenu.
	 * @param string $demo_key Métier.
	 * @return int
	 */
	private function count_managed_posts( $post_type, $demo_key ) {
		$ids = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_query'     => array(
					array( 'key' => '_lc_demo_managed', 'value' => '1' ),
					array( 'key' => '_lc_demo_key', 'value' => $demo_key ),
				),
			)
		);

		return count( $ids );
	}

	/**
	 * Retourne tous les posts gérés par la bibliothèque.
	 *
	 * @return WP_Post[]
	 */
	private function get_managed_posts() {
		return get_posts(
			array(
				'post_type'      => array( 'page', 'lc_product', 'lc_offer' ),
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => -1,
				'meta_query'     => array(
					array( 'key' => '_lc_demo_managed', 'value' => '1' ),
				),
			)
		);
	}

	/**
	 * Supprime uniquement les contenus et catégories créés par les démonstrations.
	 *
	 * @return array
	 */
	public function delete_all_demos() {
		$deleted = 0;
		foreach ( $this->get_managed_posts() as $post ) {
			if ( wp_delete_post( $post->ID, true ) ) {
				++$deleted;
			}
		}

		$terms = get_terms(
			array(
				'taxonomy'   => 'lc_product_category',
				'hide_empty' => false,
				'meta_query' => array(
					array( 'key' => '_lc_demo_managed', 'value' => '1' ),
				),
			)
		);
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				if ( 0 === (int) $term->count ) {
					wp_delete_term( $term->term_id, 'lc_product_category' );
				}
			}
		}

		return array( 'deleted' => $deleted );
	}
}
