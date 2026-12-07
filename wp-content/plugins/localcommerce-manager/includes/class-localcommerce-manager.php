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
		add_action( 'init', array( $this, 'register_offer_meta' ), 20 );
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_offer_editor_assets' ) );
	}

	/**
	 * Enregistre les contenus métier indépendants du thème.
	 *
	 * @return void
	 */
	public function register_content_types() {
		$labels = array(
			'name'               => __( 'Offres', 'localcommerce-manager' ),
			'singular_name'      => __( 'Offre', 'localcommerce-manager' ),
			'add_new_item'       => __( 'Ajouter une offre', 'localcommerce-manager' ),
			'edit_item'          => __( 'Modifier l’offre', 'localcommerce-manager' ),
			'new_item'           => __( 'Nouvelle offre', 'localcommerce-manager' ),
			'view_item'          => __( 'Voir l’offre', 'localcommerce-manager' ),
			'search_items'       => __( 'Rechercher des offres', 'localcommerce-manager' ),
			'not_found'          => __( 'Aucune offre trouvée', 'localcommerce-manager' ),
			'not_found_in_trash' => __( 'Aucune offre dans la corbeille', 'localcommerce-manager' ),
			'all_items'          => __( 'Toutes les offres', 'localcommerce-manager' ),
			'menu_name'          => __( 'Offres', 'localcommerce-manager' ),
		);

		register_post_type(
			'lc_offer',
			array(
				'labels'              => $labels,
				'public'              => true,
				'show_in_rest'        => true,
				'menu_icon'           => 'dashicons-tag',
				'supports'            => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'author', 'custom-fields' ),
				'has_archive'         => true,
				'rewrite'             => array( 'slug' => 'offres' ),
				'publicly_queryable'  => true,
				'capability_type'     => array( 'lc_offer', 'lc_offers' ),
				'map_meta_cap'        => true,
				'capabilities'        => array(
					'edit_post'              => 'edit_lc_offer',
					'read_post'              => 'read_lc_offer',
					'delete_post'            => 'delete_lc_offer',
					'edit_posts'             => 'edit_lc_offers',
					'edit_others_posts'      => 'edit_others_lc_offers',
					'publish_posts'          => 'publish_lc_offers',
					'read_private_posts'     => 'read_private_lc_offers',
					'delete_posts'           => 'delete_lc_offers',
					'delete_private_posts'   => 'delete_private_lc_offers',
					'delete_published_posts' => 'delete_published_lc_offers',
					'delete_others_posts'    => 'delete_others_lc_offers',
					'edit_private_posts'     => 'edit_private_lc_offers',
					'edit_published_posts'   => 'edit_published_lc_offers',
					'create_posts'           => 'edit_lc_offers',
				),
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
				'capabilities'      => array(
					'manage_terms' => 'edit_lc_offers',
					'edit_terms'   => 'edit_lc_offers',
					'delete_terms' => 'edit_lc_offers',
					'assign_terms' => 'edit_lc_offers',
				),
				'rewrite'           => array( 'slug' => 'type-offre' ),
			)
		);

		register_post_type(
			'lc_loss',
			array(
				'labels' => array(
					'name'          => __( 'Pertes', 'localcommerce-manager' ),
					'singular_name' => __( 'Perte', 'localcommerce-manager' ),
				),
				'public'          => false,
				'show_ui'         => false,
				'show_in_menu'    => false,
				'show_in_rest'    => false,
				'supports'        => array( 'title', 'author' ),
				'capability_type' => array( 'lc_loss', 'lc_losses' ),
				'map_meta_cap'    => true,
				'capabilities'    => array(
					'edit_post'              => 'edit_lc_loss',
					'read_post'              => 'read_lc_loss',
					'delete_post'            => 'delete_lc_loss',
					'edit_posts'             => 'edit_lc_losses',
					'edit_others_posts'      => 'edit_others_lc_losses',
					'publish_posts'          => 'publish_lc_losses',
					'read_private_posts'     => 'read_private_lc_losses',
					'delete_posts'           => 'delete_lc_losses',
					'delete_private_posts'   => 'delete_private_lc_losses',
					'delete_published_posts' => 'delete_published_lc_losses',
					'delete_others_posts'    => 'delete_others_lc_losses',
					'create_posts'           => 'edit_lc_losses',
				),
			)
		);
	}

	/**
	 * Enregistre le script de l'éditeur du bloc catalogue.
	 *
	 * @return void
	 */
	public function register_editor_assets() {
		$scripts = array(
			'localcommerce-featured-products-editor' => 'blocks/featured-products/index.js',
			'localcommerce-business-info-editor'     => 'blocks/business-info/index.js',
			'localcommerce-offer-details-editor'     => 'blocks/offer-details/index.js',
			'localcommerce-offers-grid-editor'         => 'blocks/offers-grid/index.js',
		);

		foreach ( $scripts as $handle => $relative_path ) {
			$script_path = LOCALCOMMERCE_MANAGER_PATH . $relative_path;

			if ( ! file_exists( $script_path ) ) {
				continue;
			}

			wp_register_script(
				$handle,
				LOCALCOMMERCE_MANAGER_URL . $relative_path,
				array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n', 'wp-plugins', 'wp-edit-post', 'wp-core-data', 'wp-data' ),
				(string) filemtime( $script_path ),
				true
			);

			wp_set_script_translations( $handle, 'localcommerce-manager' );
		}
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

		$business_info_path = LOCALCOMMERCE_MANAGER_PATH . 'blocks/business-info';

		if ( function_exists( 'register_block_type' ) && file_exists( $business_info_path . '/block.json' ) ) {
			register_block_type(
				$business_info_path,
				array(
					'editor_script' => 'localcommerce-business-info-editor',
				)
			);
		}

		$offers_grid_path = LOCALCOMMERCE_MANAGER_PATH . 'blocks/offers-grid';

		if ( function_exists( 'register_block_type' ) && file_exists( $offers_grid_path . '/block.json' ) ) {
			register_block_type(
				$offers_grid_path,
				array(
					'editor_script' => 'localcommerce-offers-grid-editor',
				)
			);
		}
	}

	/**
	 * Déclare les métadonnées structurées des offres.
	 *
	 * @return void
	 */
	public function register_offer_meta() {
		$can_edit_offer = function ( $allowed, $meta_key, $post_id ) {
			return current_user_can( 'edit_post', $post_id );
		};

		$meta_fields = array(
			'_lc_offer_kind' => array(
				'type'              => 'string',
				'default'           => 'commercial',
				'sanitize_callback' => function ( $value ) {
					$value = sanitize_key( $value );
					return in_array( $value, array( 'commercial', 'anti_waste' ), true ) ? $value : 'commercial';
				},
			),
			'_lc_price_original' => array(
				'type'              => 'number',
				'default'           => 0,
				'sanitize_callback' => function ( $value ) {
					return max( 0, (float) $value );
				},
			),
			'_lc_price_offer' => array(
				'type'              => 'number',
				'default'           => 0,
				'sanitize_callback' => function ( $value ) {
					return max( 0, (float) $value );
				},
			),
			'_lc_quantity_available' => array(
				'type'              => 'integer',
				'default'           => 0,
				'sanitize_callback' => function ( $value ) {
					return absint( $value );
				},
			),
			'_lc_available_from' => array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'_lc_available_until' => array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			),
		);

		foreach ( $meta_fields as $meta_key => $args ) {
			register_post_meta(
				'lc_offer',
				$meta_key,
				array_merge(
					$args,
					array(
						'single'        => true,
						'show_in_rest'  => true,
						'auth_callback' => $can_edit_offer,
					)
				)
			);
		}
	}

	/**
	 * Charge les champs complémentaires uniquement dans l'éditeur d'une offre.
	 *
	 * @return void
	 */
	public function enqueue_offer_editor_assets() {
		if ( ! function_exists( 'get_current_screen' ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || 'lc_offer' !== $screen->post_type ) {
			return;
		}

		wp_enqueue_script( 'localcommerce-offer-details-editor' );
	}

}
