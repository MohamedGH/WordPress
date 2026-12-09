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
		add_action( 'init', array( $this, 'register_product_meta' ), 30 );
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_offer_editor_assets' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_product_editor_assets' ) );
		add_action( 'woocommerce_single_product_summary', array( $this, 'render_product_attributes' ), 25 );
		add_filter( 'the_content', array( $this, 'append_local_product_attributes' ), 20 );
		add_filter( 'the_content', array( $this, 'append_offer_details' ), 25 );
	}

	/**
	 * Enregistre les contenus métier indépendants du thème.
	 *
	 * @return void
	 */
	public function register_content_types() {
		$product_labels = array(
			'name'                  => __( 'Produits', 'localcommerce-manager' ),
			'singular_name'         => __( 'Produit', 'localcommerce-manager' ),
			'add_new_item'          => __( 'Ajouter un produit', 'localcommerce-manager' ),
			'edit_item'             => __( 'Modifier le produit', 'localcommerce-manager' ),
			'new_item'              => __( 'Nouveau produit', 'localcommerce-manager' ),
			'view_item'             => __( 'Voir le produit', 'localcommerce-manager' ),
			'search_items'          => __( 'Rechercher des produits', 'localcommerce-manager' ),
			'not_found'             => __( 'Aucun produit trouvé', 'localcommerce-manager' ),
			'not_found_in_trash'    => __( 'Aucun produit dans la corbeille', 'localcommerce-manager' ),
			'all_items'             => __( 'Tous les produits', 'localcommerce-manager' ),
			'menu_name'             => __( 'Produits', 'localcommerce-manager' ),
		);

		register_post_type(
			'lc_product',
			array(
				'labels'              => $product_labels,
				'public'              => true,
				'show_in_rest'        => true,
				'rest_base'           => 'local-products',
				'menu_icon'           => 'dashicons-products',
				'supports'            => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'author', 'custom-fields' ),
				'has_archive'         => true,
				'rewrite'             => array( 'slug' => 'produits' ),
				'publicly_queryable'  => true,
				'capability_type'     => array( 'lc_product', 'lc_products' ),
				'map_meta_cap'        => true,
				'capabilities'        => array(
					'edit_post'              => 'edit_lc_product',
					'read_post'              => 'read_lc_product',
					'delete_post'            => 'delete_lc_product',
					'edit_posts'             => 'edit_lc_products',
					'edit_others_posts'      => 'edit_others_lc_products',
					'publish_posts'          => 'publish_lc_products',
					'read_private_posts'     => 'read_private_lc_products',
					'delete_posts'           => 'delete_lc_products',
					'delete_private_posts'   => 'delete_private_lc_products',
					'delete_published_posts' => 'delete_published_lc_products',
					'delete_others_posts'    => 'delete_others_lc_products',
					'edit_private_posts'     => 'edit_private_lc_products',
					'edit_published_posts'   => 'edit_published_lc_products',
					'create_posts'           => 'edit_lc_products',
				),
			)
		);

		register_taxonomy(
			'lc_product_category',
			array( 'lc_product' ),
			array(
				'labels' => array(
					'name'          => __( 'Catégories de produits', 'localcommerce-manager' ),
					'singular_name' => __( 'Catégorie de produits', 'localcommerce-manager' ),
					'search_items'  => __( 'Rechercher des catégories', 'localcommerce-manager' ),
					'all_items'     => __( 'Toutes les catégories', 'localcommerce-manager' ),
					'edit_item'     => __( 'Modifier la catégorie', 'localcommerce-manager' ),
					'add_new_item'  => __( 'Ajouter une catégorie', 'localcommerce-manager' ),
					'menu_name'     => __( 'Catégories', 'localcommerce-manager' ),
				),
				'public'            => true,
				'hierarchical'      => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'capabilities'      => array(
					'manage_terms' => 'manage_lc_product_categories',
					'edit_terms'   => 'manage_lc_product_categories',
					'delete_terms' => 'manage_lc_product_categories',
					'assign_terms' => 'assign_lc_product_categories',
				),
				'rewrite'           => array( 'slug' => 'categorie-produit' ),
			)
		);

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
			'lc_inquiry',
			array(
				'labels' => array(
					'name'          => __( 'Demandes clients', 'localcommerce-manager' ),
					'singular_name' => __( 'Demande client', 'localcommerce-manager' ),
				),
				'public'          => false,
				'show_ui'         => false,
				'show_in_menu'    => false,
				'show_in_rest'    => false,
				'supports'        => array( 'title', 'editor', 'author' ),
				'capability_type' => array( 'lc_inquiry', 'lc_inquiries' ),
				'map_meta_cap'    => true,
				'capabilities'    => array(
					'edit_post'              => 'edit_lc_inquiry',
					'read_post'              => 'read_lc_inquiry',
					'delete_post'            => 'delete_lc_inquiry',
					'edit_posts'             => 'edit_lc_inquiries',
					'edit_others_posts'      => 'edit_others_lc_inquiries',
					'publish_posts'          => 'publish_lc_inquiries',
					'read_private_posts'     => 'read_private_lc_inquiries',
					'delete_posts'           => 'delete_lc_inquiries',
					'delete_private_posts'   => 'delete_private_lc_inquiries',
					'delete_published_posts' => 'delete_published_lc_inquiries',
					'delete_others_posts'    => 'delete_others_lc_inquiries',
					'create_posts'           => 'edit_lc_inquiries',
				),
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
			'localcommerce-product-attributes-editor'   => 'blocks/product-attributes/index.js',
			'localcommerce-contact-form-editor'          => 'blocks/contact-form/index.js',
			'localcommerce-reservation-form-editor'       => 'blocks/reservation-form/index.js',
			'localcommerce-product-detail-editor'         => 'blocks/product-detail/index.js',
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

		$gallery_viewer_path = LOCALCOMMERCE_MANAGER_PATH . 'blocks/product-gallery/viewer.js';
		if ( file_exists( $gallery_viewer_path ) ) {
			wp_register_script(
				'localcommerce-product-gallery-viewer',
				LOCALCOMMERCE_MANAGER_URL . 'blocks/product-gallery/viewer.js',
				array(),
				(string) filemtime( $gallery_viewer_path ),
				true
			);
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

		$reservation_form_path = LOCALCOMMERCE_MANAGER_PATH . 'blocks/reservation-form';

		if ( function_exists( 'register_block_type' ) && file_exists( $reservation_form_path . '/block.json' ) ) {
			register_block_type(
				$reservation_form_path,
				array(
					'editor_script' => 'localcommerce-reservation-form-editor',
				)
			);
		}

		$contact_form_path = LOCALCOMMERCE_MANAGER_PATH . 'blocks/contact-form';

		if ( function_exists( 'register_block_type' ) && file_exists( $contact_form_path . '/block.json' ) ) {
			register_block_type(
				$contact_form_path,
				array(
					'editor_script' => 'localcommerce-contact-form-editor',
				)
			);
		}

		$product_detail_blocks = array(
			'product-gallery'   => 'localcommerce/product-gallery',
			'product-overview'  => 'localcommerce/product-overview',
			'related-products'  => 'localcommerce/related-products',
			'product-contact'   => 'localcommerce/product-contact',
		);

		foreach ( $product_detail_blocks as $directory => $block_name ) {
			$block_path = LOCALCOMMERCE_MANAGER_PATH . 'blocks/' . $directory;
			if ( function_exists( 'register_block_type' ) && file_exists( $block_path . '/block.json' ) ) {
				register_block_type(
					$block_path,
					array(
						'editor_script' => 'localcommerce-product-detail-editor',
					)
				);
			}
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
	 * Déclare les champs métiers associés aux produits WooCommerce.
	 *
	 * @return void
	 */
	public function register_product_meta() {
		$post_types = array( 'lc_product' );

		if ( post_type_exists( 'product' ) ) {
			$post_types[] = 'product';
			add_post_type_support( 'product', 'custom-fields' );
		}

		$product_fields = array(
			'_lc_product_price' => array(
				'type'              => 'number',
				'default'           => 0,
				'sanitize_callback' => function ( $value ) {
					return max( 0, (float) $value );
				},
			),
			'_lc_product_price_mode' => array(
				'type'              => 'string',
				'default'           => 'show',
				'sanitize_callback' => function ( $value ) {
					$value = sanitize_key( $value );
					return in_array( $value, array( 'show', 'hide' ), true ) ? $value : 'show';
				},
			),
			'_lc_product_price_unit' => array(
				'type'              => 'string',
				'default'           => 'unit',
				'sanitize_callback' => function ( $value ) {
					$value = sanitize_key( $value );
					return in_array( $value, array( 'unit', 'kg', '100g', 'l', 'm', 'hour', 'package' ), true ) ? $value : 'unit';
				},
			),
			'_lc_attr_origin'      => array( 'type' => 'string', 'default' => '' ),
			'_lc_attr_piece'       => array( 'type' => 'string', 'default' => '' ),
			'_lc_attr_race'        => array( 'type' => 'string', 'default' => '' ),
			'_lc_attr_maturation'  => array( 'type' => 'string', 'default' => '' ),
			'_lc_attr_flour'       => array( 'type' => 'string', 'default' => '' ),
			'_lc_attr_allergens'   => array( 'type' => 'string', 'default' => '' ),
			'_lc_attr_weight'      => array( 'type' => 'string', 'default' => '' ),
			'_lc_attr_ingredients' => array( 'type' => 'string', 'default' => '' ),
			'_lc_attr_variety'     => array( 'type' => 'string', 'default' => '' ),
			'_lc_attr_colors'      => array( 'type' => 'string', 'default' => '' ),
			'_lc_attr_season'      => array( 'type' => 'string', 'default' => '' ),
			'_lc_attr_brand'       => array( 'type' => 'string', 'default' => '' ),
			'_lc_attr_material'    => array( 'type' => 'string', 'default' => '' ),
			'_lc_attr_size'        => array( 'type' => 'string', 'default' => '' ),
			'_lc_attr_volume'      => array( 'type' => 'string', 'default' => '' ),
		);

		$can_edit_product = function ( $allowed, $meta_key, $post_id ) {
			return current_user_can( 'edit_post', $post_id );
		};

		$gallery_schema = array(
			'type'  => 'array',
			'items' => array( 'type' => 'integer' ),
		);

		foreach ( $post_types as $post_type ) {
			register_post_meta(
				$post_type,
				'_lc_product_gallery',
				array(
					'type'              => 'array',
					'single'            => true,
					'default'           => array(),
					'show_in_rest'      => array( 'schema' => $gallery_schema ),
					'auth_callback'     => $can_edit_product,
					'sanitize_callback' => function ( $value ) {
						if ( ! is_array( $value ) ) {
							return array();
						}

						$attachment_ids = array();
						foreach ( $value as $attachment_id ) {
							$attachment_id = absint( $attachment_id );
							if ( $attachment_id && wp_attachment_is_image( $attachment_id ) ) {
								$attachment_ids[] = $attachment_id;
							}
							if ( count( $attachment_ids ) >= 12 ) {
								break;
							}
						}

						return array_values( array_unique( $attachment_ids ) );
					},
				)
			);
		}

		foreach ( $post_types as $post_type ) {
			foreach ( $product_fields as $meta_key => $args ) {
				if ( 'string' === $args['type'] ) {
					$args['sanitize_callback'] = 'sanitize_text_field';
				}

				register_post_meta(
					$post_type,
					$meta_key,
					array_merge(
						$args,
						array(
							'single'        => true,
							'show_in_rest'  => true,
							'auth_callback' => $can_edit_product,
						)
					)
				);
			}
		}
	}

	/**
	 * Charge le panneau de champs métier dans l'éditeur d'un produit.
	 *
	 * @return void
	 */
	public function enqueue_product_editor_assets() {
		if ( ! function_exists( 'get_current_screen' ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->post_type, array( 'lc_product', 'product' ), true ) ) {
			return;
		}

		$profile  = get_option( 'localcommerce_business_profile', array() );
		$activity = isset( $profile['activity'] ) ? sanitize_key( $profile['activity'] ) : 'autre';

		wp_localize_script(
			'localcommerce-product-attributes-editor',
			'LocalCommerceProductAttributes',
			array(
				'activity'  => $activity,
				'postType'  => $screen->post_type,
			)
		);
		wp_enqueue_script( 'localcommerce-product-attributes-editor' );
	}

	/**
	 * Affiche les attributs métier sur la fiche produit publique.
	 *
	 * @return void
	 */
	public function render_product_attributes() {
		$product_id = get_the_ID();
		if ( ! $product_id || 'product' !== get_post_type( $product_id ) ) {
			return;
		}

		echo $this->get_product_details_markup( $product_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup is escaped in the helper.
	}

	/**
	 * Ajoute les attributs métier au contenu d'une fiche produit LocalCommerce.
	 *
	 * @param string $content Contenu initial.
	 * @return string
	 */
	public function append_local_product_attributes( $content ) {
		if ( ! is_singular( 'lc_product' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$template = function_exists( 'get_block_template' )
			? get_block_template( get_stylesheet() . '//single-lc_product', 'wp_template' )
			: null;
		if ( $template && isset( $template->content ) && has_block( 'localcommerce/product-overview', $template->content ) ) {
			return $content;
		}

		return $content . $this->get_product_details_markup( get_the_ID() );
	}

	/**
	 * Construit les informations métier sécurisées d'un produit.
	 *
	 * @param int $product_id Identifiant du produit.
	 * @return string
	 */
	public function get_product_details_markup( $product_id ) {
		$fields = array(
			'_lc_attr_origin'      => __( 'Origine / provenance', 'localcommerce-manager' ),
			'_lc_attr_piece'       => __( 'Morceau / pièce', 'localcommerce-manager' ),
			'_lc_attr_race'        => __( 'Race', 'localcommerce-manager' ),
			'_lc_attr_maturation'  => __( 'Maturation', 'localcommerce-manager' ),
			'_lc_attr_flour'       => __( 'Farine / céréales', 'localcommerce-manager' ),
			'_lc_attr_allergens'   => __( 'Allergènes', 'localcommerce-manager' ),
			'_lc_attr_weight'      => __( 'Poids / format', 'localcommerce-manager' ),
			'_lc_attr_ingredients' => __( 'Ingrédients / composition', 'localcommerce-manager' ),
			'_lc_attr_variety'     => __( 'Variété', 'localcommerce-manager' ),
			'_lc_attr_colors'      => __( 'Couleurs', 'localcommerce-manager' ),
			'_lc_attr_season'      => __( 'Saison', 'localcommerce-manager' ),
			'_lc_attr_brand'       => __( 'Marque', 'localcommerce-manager' ),
			'_lc_attr_material'    => __( 'Matière / matériau', 'localcommerce-manager' ),
			'_lc_attr_size'        => __( 'Taille / dimensions', 'localcommerce-manager' ),
			'_lc_attr_volume'      => __( 'Contenance', 'localcommerce-manager' ),
		);

		$values = array();
		foreach ( $fields as $meta_key => $label ) {
			$value = get_post_meta( $product_id, $meta_key, true );
			if ( is_string( $value ) && '' !== trim( $value ) ) {
				$values[ $label ] = $value;
			}
		}

		$price_mode = get_post_meta( $product_id, '_lc_product_price_mode', true );
		$price      = max( 0, (float) get_post_meta( $product_id, '_lc_product_price', true ) );
		$price_unit = get_post_meta( $product_id, '_lc_product_price_unit', true );
		$price_units = array(
			'unit'    => __( 'à la pièce', 'localcommerce-manager' ),
			'kg'      => __( 'au kg', 'localcommerce-manager' ),
			'100g'    => __( 'aux 100 g', 'localcommerce-manager' ),
			'l'       => __( 'au litre', 'localcommerce-manager' ),
			'm'       => __( 'au mètre', 'localcommerce-manager' ),
			'hour'    => __( 'à l’heure', 'localcommerce-manager' ),
			'package' => __( 'au forfait', 'localcommerce-manager' ),
		);
		if ( ! isset( $price_units[ $price_unit ] ) ) {
			$price_unit = 'unit';
		}

		$markup = '<section class="localcommerce-product-price" aria-label="' . esc_attr__( 'Prix du produit', 'localcommerce-manager' ) . '">';
		if ( 'hide' === $price_mode || 0 >= $price ) {
			$markup .= '<span class="localcommerce-product-price__label">' . esc_html__( 'Tarif', 'localcommerce-manager' ) . '</span>';
			$markup .= '<strong class="localcommerce-product-price__on-request">' . esc_html__( 'Prix sur demande', 'localcommerce-manager' ) . '</strong>';
		} else {
			$markup .= '<span class="localcommerce-product-price__label">' . esc_html__( 'Prix', 'localcommerce-manager' ) . '</span>';
			$markup .= '<strong class="localcommerce-product-price__amount">' . esc_html( number_format_i18n( $price, 2 ) ) . '&nbsp;€</strong>';
			$markup .= '<span class="localcommerce-product-price__unit">' . esc_html( $price_units[ $price_unit ] ) . '</span>';
		}
		$markup .= '</section>';

		if ( empty( $values ) ) {
			return $markup;
		}

		$markup .= '<section class="localcommerce-product-attributes" aria-labelledby="localcommerce-product-attributes-title">';
		$markup .= '<h2 id="localcommerce-product-attributes-title">' . esc_html__( 'Caractéristiques du produit', 'localcommerce-manager' ) . '</h2>';
		$markup .= '<dl class="localcommerce-product-attributes__grid">';

		foreach ( $values as $label => $value ) {
			$markup .= '<div class="localcommerce-product-attributes__row">';
			$markup .= '<dt>' . esc_html( $label ) . '</dt>';
			$markup .= '<dd>' . esc_html( $value ) . '</dd>';
			$markup .= '</div>';
		}

		$markup .= '</dl></section>';

		return $markup;
	}

	/**
	 * Ajoute les informations commerciales à la fiche publique d'une offre.
	 *
	 * @param string $content Contenu initial.
	 * @return string
	 */
	public function append_offer_details( $content ) {
		if ( ! is_singular( 'lc_offer' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		return $content . $this->get_offer_details_markup( get_the_ID() );
	}

	/**
	 * Construit les informations d'une offre et son état de disponibilité.
	 *
	 * @param int $offer_id Identifiant de l'offre.
	 * @return string
	 */
	private function get_offer_details_markup( $offer_id ) {
		$kind            = get_post_meta( $offer_id, '_lc_offer_kind', true );
		$kind            = in_array( $kind, array( 'commercial', 'anti_waste' ), true ) ? $kind : 'commercial';
		$original_price  = max( 0, (float) get_post_meta( $offer_id, '_lc_price_original', true ) );
		$offer_price     = max( 0, (float) get_post_meta( $offer_id, '_lc_price_offer', true ) );
		$quantity        = absint( get_post_meta( $offer_id, '_lc_quantity_available', true ) );
		$available_from  = get_post_meta( $offer_id, '_lc_available_from', true );
		$available_until = get_post_meta( $offer_id, '_lc_available_until', true );
		$now             = current_datetime()->format( 'Y-m-d\TH:i' );

		$is_available = 0 < $quantity
			&& ( ! is_string( $available_from ) || '' === $available_from || $available_from <= $now )
			&& ( ! is_string( $available_until ) || '' === $available_until || $available_until >= $now );

		$kind_label = 'anti_waste' === $kind
			? __( 'Offre anti-gaspillage', 'localcommerce-manager' )
			: __( 'Promotion commerciale', 'localcommerce-manager' );
		$status_label = $is_available
			? __( 'Offre disponible', 'localcommerce-manager' )
			: __( 'Offre indisponible ou terminée', 'localcommerce-manager' );
		$status_class = $is_available ? 'is-available' : 'is-unavailable';

		$markup  = '<section class="localcommerce-offer-details" aria-label="' . esc_attr__( 'Détails de l’offre', 'localcommerce-manager' ) . '">';
		$markup .= '<p class="localcommerce-offer-details__kind">' . esc_html( $kind_label ) . '</p>';
		$markup .= '<p class="localcommerce-offer-details__status ' . esc_attr( $status_class ) . '"><strong>' . esc_html( $status_label ) . '</strong></p>';
		$markup .= '<div class="localcommerce-offer-details__prices">';

		if ( $original_price > 0 && $original_price > $offer_price ) {
			$markup .= '<del>' . esc_html( number_format_i18n( $original_price, 2 ) ) . ' €</del>';
		}

		$markup .= '<strong>' . esc_html( number_format_i18n( $offer_price, 2 ) ) . ' €</strong>';
		$markup .= '</div>';

		if ( $is_available ) {
			$markup .= '<p class="localcommerce-offer-details__quantity">';
			$markup .= esc_html(
				sprintf(
					_n( '%s exemplaire disponible', '%s exemplaires disponibles', $quantity, 'localcommerce-manager' ),
					number_format_i18n( $quantity )
				)
			);
			$markup .= '</p>';
		} else {
			$markup .= '<p class="localcommerce-offer-details__quantity">' . esc_html__( 'La quantité disponible est épuisée ou la période de validité est terminée.', 'localcommerce-manager' ) . '</p>';
		}

		$date_fields = array(
			'_lc_available_from'  => __( 'Début de disponibilité', 'localcommerce-manager' ),
			'_lc_available_until' => __( 'Fin de disponibilité', 'localcommerce-manager' ),
		);

		foreach ( $date_fields as $meta_key => $label ) {
			$raw_date = get_post_meta( $offer_id, $meta_key, true );
			if ( ! is_string( $raw_date ) || '' === $raw_date ) {
				continue;
			}

			$date   = DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', $raw_date, wp_timezone() );
			$errors = DateTimeImmutable::getLastErrors();
			if ( ! $date || ( is_array( $errors ) && ( $errors['warning_count'] > 0 || $errors['error_count'] > 0 ) ) ) {
				continue;
			}

			$markup .= '<p class="localcommerce-offer-details__date"><span>' . esc_html( $label ) . ' :</span> ';
			$markup .= '<time datetime="' . esc_attr( $date->format( DATE_ATOM ) ) . '">' . esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $date->getTimestamp() ) ) . '</time></p>';
		}

		$markup .= '</section>';

		return $markup;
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
