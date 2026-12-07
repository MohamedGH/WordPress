<?php
/**
 * Noyau du plugin LocalCommerce Manager.
 *
 * @package LocalCommerce_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Initialise les fonctionnalités métier.
 */
final class LocalCommerce_Manager {

	/**
	 * Instance unique.
	 *
	 * @var LocalCommerce_Manager|null
	 */
	private static $instance = null;

	/**
	 * Retourne l'instance du plugin.
	 *
	 * @return LocalCommerce_Manager
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Enregistre les hooks du plugin.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'init', array( $this, 'register_content_types' ) );
		add_action( 'init', array( $this, 'register_editor_assets' ), 5 );
		add_action( 'init', array( $this, 'register_blocks' ) );
	}

	/**
	 * Enregistre les contenus métier indépendants du thème.
	 *
	 * @return void
	 */
	public function register_content_types() {
		$labels = array(
			'name'                  => __( 'Offres', 'localcommerce-manager' ),
			'singular_name'         => __( 'Offre', 'localcommerce-manager' ),
			'add_new_item'          => __( 'Ajouter une offre', 'localcommerce-manager' ),
			'edit_item'             => __( 'Modifier l’offre', 'localcommerce-manager' ),
			'new_item'              => __( 'Nouvelle offre', 'localcommerce-manager' ),
			'view_item'             => __( 'Voir l’offre', 'localcommerce-manager' ),
			'search_items'          => __( 'Rechercher des offres', 'localcommerce-manager' ),
			'not_found'             => __( 'Aucune offre trouvée', 'localcommerce-manager' ),
			'not_found_in_trash'    => __( 'Aucune offre dans la corbeille', 'localcommerce-manager' ),
			'all_items'             => __( 'Toutes les offres', 'localcommerce-manager' ),
			'menu_name'             => __( 'Offres', 'localcommerce-manager' ),
		);

		register_post_type(
			'lc_offer',
			array(
				'labels'             => $labels,
				'public'             => true,
				'show_in_rest'       => true,
				'menu_icon'          => 'dashicons-tag',
				'supports'           => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
				'has_archive'        => true,
				'rewrite'            => array( 'slug' => 'offres' ),
				'publicly_queryable' => true,
			)
		);

		register_taxonomy(
			'lc_offer_type',
			array( 'lc_offer' ),
			array(
				'labels'            => array(
					'name'          => __( 'Types d’offres', 'localcommerce-manager' ),
					'singular_name' => __( 'Type d’offre', 'localcommerce-manager' ),
				),
				'public'            => true,
				'hierarchical'      => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array( 'slug' => 'type-offre' ),
			)
		);
	}

	/**
	 * Enregistre le script de l'éditeur du bloc catalogue.
	 *
	 * @return void
	 */
	public function register_editor_assets() {
		$script_path = LOCALCOMMERCE_MANAGER_PATH . 'blocks/featured-products/index.js';

		if ( ! file_exists( $script_path ) ) {
			return;
		}

		wp_register_script(
			'localcommerce-featured-products-editor',
			LOCALCOMMERCE_MANAGER_URL . 'blocks/featured-products/index.js',
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n' ),
			(string) filemtime( $script_path ),
			true
		);

		wp_set_script_translations(
			'localcommerce-featured-products-editor',
			'localcommerce-manager'
		);
	}

	/**
	 * Enregistre les blocs Gutenberg du plugin.
	 *
	 * @return void
	 */
	public function register_blocks() {
		$block_path = LOCALCOMMERCE_MANAGER_PATH . 'blocks/featured-products';

		if ( function_exists( 'register_block_type' ) && file_exists( $block_path . '/block.json' ) ) {
			register_block_type(
				$block_path,
				array(
					'editor_script' => 'localcommerce-featured-products-editor',
				)
			);
		}
	}
}
