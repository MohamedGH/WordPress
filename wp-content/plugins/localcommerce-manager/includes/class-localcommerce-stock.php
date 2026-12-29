<?php
/**
 * Gestion interne des stocks et historique des mouvements.
 *
 * @package LocalCommerce_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gestion des quantités et alertes de stock par produit.
 */
final class LocalCommerce_Stock {

	/**
	 * Instance unique.
	 *
	 * @var LocalCommerce_Stock|null
	 */
	private static $instance = null;

	/**
	 * Retourne l'instance du module.
	 *
	 * @return LocalCommerce_Stock
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Enregistre les hooks du module.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'init', array( $this, 'register_stock_post_type' ), 20 );
		add_action( 'init', array( $this, 'register_product_meta' ), 20 );
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ), 40 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'admin_post_lc_update_stock', array( $this, 'handle_stock_update' ) );
		add_action( 'admin_post_lc_export_stock_movements_csv', array( $this, 'export_stock_movements_csv' ) );
	}

	/**
	 * Enregistre le journal privé des mouvements.
	 *
	 * @return void
	 */
	/**
	 * Charge les filtres locaux uniquement sur l'écran Stock.
	 *
	 * @param string $hook_suffix Identifiant de l'écran courant.
	 * @return void
	 */
	public function enqueue_admin_assets( $hook_suffix ) {
		if ( false === strpos( $hook_suffix, 'localcommerce-stock' ) || ! current_user_can( 'manage_localcommerce' ) ) {
			return;
		}
		$script_path = LOCALCOMMERCE_MANAGER_PATH . 'assets/js/stock-inventory-ui.js';
		$version     = LOCALCOMMERCE_MANAGER_VERSION;
		if ( file_exists( $script_path ) ) {
			$version .= '.' . (string) filemtime( $script_path );
		}
		wp_enqueue_script( 'localcommerce-stock-inventory-ui', LOCALCOMMERCE_MANAGER_URL . 'assets/js/stock-inventory-ui.js', array(), $version, true );
	}

	public function register_stock_post_type() {
		register_post_type(
			'lc_stock_movement',
			array(
				'labels'          => array(
					'name'          => __( 'Mouvements de stock', 'localcommerce-manager' ),
					'singular_name' => __( 'Mouvement de stock', 'localcommerce-manager' ),
				),
				'public'          => false,
				'publicly_queryable' => false,
				'exclude_from_search' => true,
				'show_ui'         => false,
				'show_in_rest'    => false,
				'supports'        => array( 'title', 'author' ),
				'capability_type' => array( 'lc_stock_movement', 'lc_stock_movements' ),
				'map_meta_cap'    => true,
			)
		);

		// Le rôle commerçant peut consulter l'historique privé depuis son tableau de bord.
		$merchant = get_role( 'lc_merchant' );
		if ( $merchant && ! $merchant->has_cap( 'read_private_lc_stock_movements' ) ) {
			$merchant->add_cap( 'read_private_lc_stock_movements' );
		}
	}

	/**
	 * Enregistre les métadonnées internes du stock sur les produits.
	 *
	 * @return void
	 */
	public function register_product_meta() {
		$auth_callback = array( $this, 'authorize_product_stock_meta' );

		register_post_meta(
			'lc_product',
			'_lc_stock_tracked',
			array(
				'type'              => 'boolean',
				'single'            => true,
				'default'           => false,
				'show_in_rest'      => false,
				'auth_callback'     => $auth_callback,
				'sanitize_callback' => 'rest_sanitize_boolean',
			)
		);

		foreach ( array( '_lc_stock_quantity', '_lc_stock_alert_threshold' ) as $meta_key ) {
			register_post_meta(
				'lc_product',
				$meta_key,
				array(
					'type'              => 'integer',
					'single'            => true,
					'default'           => 0,
					'show_in_rest'      => false,
					'auth_callback'     => $auth_callback,
					'sanitize_callback' => 'absint',
				)
			);
		}
	}

	/**
	 * Autorise la modification du stock uniquement par les personnes pouvant modifier le produit.
	 *
	 * @param bool   $allowed Autorisation initiale.
	 * @param string $meta_key Clé de métadonnée.
	 * @param int    $post_id Identifiant du produit.
	 * @return bool
	 */
	public function authorize_product_stock_meta( $allowed, $meta_key, $post_id ) {
		unset( $meta_key );
		return current_user_can( 'edit_post', $post_id );
	}

	/**
	 * Ajoute le menu Stock au tableau d'administration.
	 *
	 * @return void
	 */
	public function register_admin_menu() {
		add_submenu_page(
			'localcommerce-manager',
			__( 'Stock et mouvements', 'localcommerce-manager' ),
			__( 'Stock', 'localcommerce-manager' ),
			'manage_localcommerce',
			'localcommerce-stock',
			array( $this, 'render_admin_page' )
		);
	}

	/**
	 * Classe le niveau de stock.
	 *
	 * @param bool $tracked Suivi activé.
	 * @param int  $quantity Quantité courante.
	 * @param int  $threshold Seuil bas.
	 * @return string
	 */
	public function get_stock_status( $tracked, $quantity, $threshold ) {
		if ( ! $tracked ) {
			return 'untracked';
		}

		if ( 0 >= (int) $quantity ) {
			return 'out';
		}

		if ( 0 < (int) $threshold && (int) $quantity <= (int) $threshold ) {
			return 'low';
		}

		return 'ok';
	}

	/**
	 * Retourne les produits que l'utilisateur courant peut modifier.
	 *
	 * @return WP_Post[]
	 */
	private function get_editable_products() {
		return get_posts(
			array(
				'post_type'              => 'lc_product',
				'post_status'            => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page'         => -1,
				'orderby'                => 'title',
				'order'                  => 'ASC',
				'perm'                   => 'editable',
				'update_post_meta_cache' => true,
				'update_post_term_cache' => false,
			)
		);
	}

	/**
	 * Crée un mouvement privé avant de modifier le stock du produit.
	 *
	 * @param int    $product_id Identifiant du produit.
	 * @param string $type Type de mouvement.
	 * @param int    $quantity Quantité concernée.
	 * @param int    $delta Variation signée.
	 * @param int    $before Stock avant.
	 * @param int    $after Stock après.
	 * @param string $reason Motif.
	 * @return int|false
	 */
	private function create_stock_movement( $product_id, $type, $quantity, $delta, $before, $after, $reason, $threshold_before = 0, $threshold_after = 0 ) {
		$product = get_post( $product_id );
		if ( ! $product || 'lc_product' !== $product->post_type ) {
			return false;
		}

		$type_labels = array(
			'opening'       => __( 'Stock initial', 'localcommerce-manager' ),
			'stock_in'      => __( 'Entrée de stock', 'localcommerce-manager' ),
			'stock_out'     => __( 'Sortie de stock', 'localcommerce-manager' ),
			'loss'          => __( 'Perte déclarée', 'localcommerce-manager' ),
			'loss_reversal' => __( 'Annulation de perte', 'localcommerce-manager' ),
			'sale' => __( 'Vente enregistrée', 'localcommerce-manager' ),
			'sale_reversal' => __( 'Annulation de vente', 'localcommerce-manager' ),
			'reservation' => __( 'Réservation confirmée', 'localcommerce-manager' ),
			'reservation_reversal' => __( 'Annulation de réservation', 'localcommerce-manager' ),
			'adjustment'    => __( 'Ajustement de stock', 'localcommerce-manager' ),
			'threshold'     => __( 'Modification du seuil', 'localcommerce-manager' ),
		);

		$movement_id = wp_insert_post(
			array(
				'post_type'   => 'lc_stock_movement',
				'post_status' => 'private',
				'post_title'  => sprintf(
					/* translators: 1: movement type, 2: product title. */
					__( '%1$s — %2$s', 'localcommerce-manager' ),
					isset( $type_labels[ $type ] ) ? $type_labels[ $type ] : __( 'Mouvement', 'localcommerce-manager' ),
					get_the_title( $product )
				),
				'post_author' => get_current_user_id(),
			),
			true
		);

		if ( is_wp_error( $movement_id ) || ! $movement_id ) {
			return false;
		}

		update_post_meta( $movement_id, '_lc_stock_movement_product_id', absint( $product_id ) );
		update_post_meta( $movement_id, '_lc_stock_movement_type', sanitize_key( $type ) );
		update_post_meta( $movement_id, '_lc_stock_movement_quantity', absint( $quantity ) );
		update_post_meta( $movement_id, '_lc_stock_movement_delta', (int) $delta );
		update_post_meta( $movement_id, '_lc_stock_movement_before', absint( $before ) );
		update_post_meta( $movement_id, '_lc_stock_movement_after', absint( $after ) );
		update_post_meta( $movement_id, '_lc_stock_movement_threshold_before', absint( $threshold_before ) );
		update_post_meta( $movement_id, '_lc_stock_movement_threshold_after', absint( $threshold_after ) );
		update_post_meta( $movement_id, '_lc_stock_movement_reason', sanitize_textarea_field( $reason ) );
		update_post_meta( $movement_id, '_lc_stock_movement_date', current_time( 'mysql' ) );
		update_post_meta( $movement_id, '_lc_stock_movement_author', get_current_user_id() );

		return absint( $movement_id );
	}

	/**
	 * Valide un entier non négatif fourni par le formulaire.
	 *
	 * @param mixed $value Valeur brute.
	 * @param int   $max Valeur maximale.
	 * @return int|false
	 */
	private function parse_non_negative_integer( $value, $max = 1000000 ) {
		if ( ! is_string( $value ) && ! is_int( $value ) ) {
			return false;
		}

		$value = (string) $value;
		if ( ! preg_match( '/^(0|[1-9][0-9]{0,6})$/', $value ) ) {
			return false;
		}

		$number = (int) $value;
		return $number <= $max ? $number : false;
	}


	/**
	 * Applique une opération de stock et enregistre son historique.
	 *
	 * Cette méthode ne redirige pas : elle peut être testée indépendamment du formulaire.
	 *
	 * @param int    $product_id Identifiant du produit.
	 * @param string $mode       enable, stock_in, stock_out, loss, loss_reversal, adjustment ou threshold.
	 * @param mixed  $quantity_raw Quantité brute ou nouveau stock.
	 * @param mixed  $threshold_raw Seuil d'alerte.
	 * @param string $reason Motif du mouvement.
	 * @return array|WP_Error
	 */
	public function apply_stock_operation( $product_id, $mode, $quantity_raw, $threshold_raw, $reason = '' ) {
		$product_id = absint( $product_id );
		$product = get_post( $product_id );

		if ( ! current_user_can( 'manage_localcommerce' ) || ! $product || 'lc_product' !== $product->post_type || ! current_user_can( 'edit_post', $product_id ) ) {
			return new WP_Error( 'stock_forbidden', __( 'Vous ne pouvez pas modifier le stock de ce produit.', 'localcommerce-manager' ) );
		}

		$lock = $this->acquire_product_stock_lock( $product_id );
		if ( false === $lock ) {
			return new WP_Error( 'stock_busy', __( 'Une autre opération modifie actuellement le stock de ce produit. Réessayez dans quelques instants.', 'localcommerce-manager' ) );
		}

		try {
			return $this->apply_stock_operation_locked( $product_id, $mode, $quantity_raw, $threshold_raw, $reason );
		} finally {
			$this->release_product_stock_lock( $lock );
		}
	}

	/**
	 * Applique un comptage physique sous verrou après comparaison avec le stock de départ.
	 *
	 * Si la quantité actuelle correspond déjà au comptage, l'opération est considérée
	 * comme terminée : cela permet de reprendre une clôture interrompue sans doublon.
	 *
	 * @param int    $product_id Identifiant du produit.
	 * @param mixed  $expected_quantity_raw Stock théorique au début du comptage.
	 * @param mixed  $counted_quantity_raw Quantité physique relevée.
	 * @param mixed  $threshold_raw Seuil d'alerte conservé.
	 * @param string $reason Motif de l'ajustement.
	 * @return array|WP_Error
	 */
	public function apply_inventory_count( $product_id, $expected_quantity_raw, $counted_quantity_raw, $threshold_raw, $reason = '' ) {
		$product_id = absint( $product_id );
		$product    = get_post( $product_id );
		if ( ! current_user_can( 'manage_localcommerce' ) || ! $product || 'lc_product' !== $product->post_type || ! current_user_can( 'edit_post', $product_id ) ) {
			return new WP_Error( 'stock_forbidden', __( 'Vous ne pouvez pas rapprocher le stock de ce produit.', 'localcommerce-manager' ) );
		}

		$expected  = $this->parse_non_negative_integer( $expected_quantity_raw );
		$counted   = $this->parse_non_negative_integer( $counted_quantity_raw );
		$threshold = $this->parse_non_negative_integer( $threshold_raw, 100000 );
		if ( false === $expected || false === $counted || false === $threshold ) {
			return new WP_Error( 'stock_inventory_invalid', __( 'Les quantités de cet inventaire sont invalides.', 'localcommerce-manager' ) );
		}

		$lock = $this->acquire_product_stock_lock( $product_id );
		if ( false === $lock ) {
			return new WP_Error( 'stock_busy', __( 'Une autre opération modifie actuellement le stock de ce produit. Réessayez.', 'localcommerce-manager' ) );
		}

		try {
			if ( ! get_post_meta( $product_id, '_lc_stock_tracked', true ) ) {
				return new WP_Error( 'stock_inventory_untracked', __( 'Le suivi du stock a été désactivé pour ce produit.', 'localcommerce-manager' ) );
			}

			$current = absint( get_post_meta( $product_id, '_lc_stock_quantity', true ) );
			if ( $current === $counted ) {
				return array(
					'movement_id'     => 0,
					'quantity'        => $current,
					'threshold'       => absint( get_post_meta( $product_id, '_lc_stock_alert_threshold', true ) ),
					'type'            => 'adjustment',
					'delta'           => 0,
					'unchanged'       => true,
					'already_applied' => $current !== $expected,
				);
			}

			if ( $current !== $expected ) {
				return new WP_Error( 'stock_inventory_conflict', __( 'Le stock a changé depuis le début du comptage. Actualisez la ligne et recomptez le produit.', 'localcommerce-manager' ) );
			}

			return $this->apply_stock_operation_locked( $product_id, 'adjustment', $counted, $threshold, $reason );
		} finally {
			$this->release_product_stock_lock( $lock );
		}
	}

	/**
	 * Acquiert un verrou atomique pour toutes les opérations d'un produit.
	 *
	 * add_option() s'appuie sur l'unicité de option_name dans wp_options. Un
	 * verrou périmé est supprimé par comparaison de sa valeur exacte afin de
	 * ne jamais effacer le verrou qu'une autre requête vient de renouveler.
	 *
	 * @param int $product_id Identifiant du produit.
	 * @return array|false
	 */
	private function acquire_product_stock_lock( $product_id ) {
		global $wpdb;

		$option_name = '_lc_stock_operation_lock_' . absint( $product_id );
		$lock_value  = time() . '|' . wp_generate_uuid4();

		if ( add_option( $option_name, $lock_value, '', false ) ) {
			return array(
				'option_name' => $option_name,
				'lock_value'  => $lock_value,
			);
		}

		$existing_value = get_option( $option_name, false );
		if ( is_string( $existing_value ) ) {
			$parts      = explode( '|', $existing_value, 2 );
			$created_at = isset( $parts[0] ) && ctype_digit( $parts[0] ) ? (int) $parts[0] : 0;

			if ( 0 >= $created_at || time() - $created_at >= 180 ) {
				$deleted = $wpdb->delete(
					$wpdb->options,
					array(
						'option_name'  => $option_name,
						'option_value' => $existing_value,
					),
					array( '%s', '%s' )
				);

				if ( 1 === (int) $deleted ) {
					wp_cache_delete( $option_name, 'options' );
					if ( add_option( $option_name, $lock_value, '', false ) ) {
						return array(
							'option_name' => $option_name,
							'lock_value'  => $lock_value,
						);
					}
				}
			}
		}

		return false;
	}

	/**
	 * Libère uniquement le verrou détenu par cette requête.
	 *
	 * @param array $lock Verrou acquis.
	 * @return void
	 */
	private function release_product_stock_lock( $lock ) {
		global $wpdb;

		if ( empty( $lock['option_name'] ) || empty( $lock['lock_value'] ) ) {
			return;
		}

		$deleted = $wpdb->delete(
			$wpdb->options,
			array(
				'option_name'  => $lock['option_name'],
				'option_value' => $lock['lock_value'],
			),
			array( '%s', '%s' )
		);

		if ( 1 === (int) $deleted ) {
			wp_cache_delete( $lock['option_name'], 'options' );
		}
	}

	/**
	 * Exécute une opération après acquisition du verrou produit.
	 *
	 * @param int    $product_id Identifiant du produit.
	 * @param string $mode       Type d'opération.
	 * @param mixed  $quantity_raw Quantité brute.
	 * @param mixed  $threshold_raw Seuil d'alerte.
	 * @param string $reason Motif.
	 * @return array|WP_Error
	 */
	private function apply_stock_operation_locked( $product_id, $mode, $quantity_raw, $threshold_raw, $reason = '' ) {
		$product_id = absint( $product_id );
		$product    = get_post( $product_id );

		if ( ! current_user_can( 'manage_localcommerce' ) || ! $product || 'lc_product' !== $product->post_type || ! current_user_can( 'edit_post', $product_id ) ) {
			return new WP_Error( 'stock_forbidden', __( 'Vous ne pouvez pas modifier le stock de ce produit.', 'localcommerce-manager' ) );
		}

		$mode      = sanitize_key( $mode );
		$threshold = $this->parse_non_negative_integer( $threshold_raw, 100000 );

		if ( false === $threshold ) {
			return new WP_Error( 'stock_invalid_threshold', __( 'Le seuil d’alerte est invalide.', 'localcommerce-manager' ) );
		}

		$tracked         = (bool) get_post_meta( $product_id, '_lc_stock_tracked', true );
		$before          = absint( get_post_meta( $product_id, '_lc_stock_quantity', true ) );
		$threshold_before = absint( get_post_meta( $product_id, '_lc_stock_alert_threshold', true ) );
		$after           = $before;
		$delta           = 0;
		$movement_type   = '';
		$movement_quantity = 0;

		if ( 'threshold' !== $mode ) {
			$quantity = $this->parse_non_negative_integer( $quantity_raw );
			if ( false === $quantity ) {
				return new WP_Error( 'stock_invalid_quantity', __( 'La quantité indiquée est invalide.', 'localcommerce-manager' ) );
			}
		} else {
			$quantity = 0;
		}

		if ( ! $tracked ) {
			if ( 'enable' !== $mode ) {
				return new WP_Error( 'stock_not_tracked', __( 'Activez le suivi avant d’enregistrer un mouvement.', 'localcommerce-manager' ) );
			}

			$after            = $quantity;
			$delta            = $after;
			$movement_quantity = $after;
			$movement_type    = 'opening';
		} else {
			switch ( $mode ) {
				case 'stock_in':
					if ( 0 >= $quantity ) {
						return new WP_Error( 'stock_invalid_quantity', __( 'Une entrée doit être supérieure à zéro.', 'localcommerce-manager' ) );
					}
					$after = $before + $quantity;
					if ( 1000000 < $after ) {
						return new WP_Error( 'stock_overflow', __( 'Le stock ne peut pas dépasser 1 000 000 unités.', 'localcommerce-manager' ) );
					}
					$delta             = $quantity;
					$movement_quantity = $quantity;
					$movement_type     = 'stock_in';
					break;

				case 'stock_out':
					if ( 0 >= $quantity ) {
						return new WP_Error( 'stock_invalid_quantity', __( 'Une sortie doit être supérieure à zéro.', 'localcommerce-manager' ) );
					}
					if ( $quantity > $before ) {
						return new WP_Error( 'stock_shortage', __( 'La sortie demandée dépasse le stock disponible.', 'localcommerce-manager' ) );
					}
					$after             = $before - $quantity;
					$delta             = -$quantity;
					$movement_quantity = $quantity;
					$movement_type     = 'stock_out';
					break;

				case 'loss':
				case 'sale':
				case 'reservation':
					if ( 0 >= $quantity ) {
						return new WP_Error( 'stock_invalid_quantity', __( 'La quantité doit être supérieure à zéro.', 'localcommerce-manager' ) );
					}
					if ( $quantity > $before ) {
						return new WP_Error( 'stock_shortage', __( 'La quantité demandée dépasse le stock disponible.', 'localcommerce-manager' ) );
					}
					$after             = $before - $quantity;
					$delta             = -$quantity;
					$movement_quantity = $quantity;
					$movement_type     = $mode;
					break;

				case 'loss_reversal':
				case 'sale_reversal':
				case 'reservation_reversal':
					if ( 0 >= $quantity ) {
						return new WP_Error( 'stock_invalid_quantity', __( 'La quantité réintégrée doit être supérieure à zéro.', 'localcommerce-manager' ) );
					}
					$after = $before + $quantity;
					if ( 1000000 < $after ) {
						return new WP_Error( 'stock_overflow', __( 'Le stock ne peut pas dépasser 1 000 000 unités.', 'localcommerce-manager' ) );
					}
					$delta             = $quantity;
					$movement_quantity = $quantity;
					$movement_type     = $mode;
					break;

				case 'adjustment':
					$after             = $quantity;
					$delta             = $after - $before;
					$movement_quantity = abs( $delta );
					$movement_type     = 'adjustment';
					break;

				case 'threshold':
					$movement_type = 'threshold';
					$reason = '' === trim( $reason )
						? sprintf(
							/* translators: 1: old threshold, 2: new threshold. */
							__( 'Seuil d’alerte modifié : %1$s → %2$s.', 'localcommerce-manager' ),
							number_format_i18n( $threshold_before ),
							number_format_i18n( $threshold )
						)
						: $reason;
					break;

				default:
					return new WP_Error( 'stock_invalid_operation', __( 'Type de mouvement inconnu.', 'localcommerce-manager' ) );
			}
		}

		$reason = is_string( $reason ) ? sanitize_textarea_field( $reason ) : '';
		$reason = function_exists( 'mb_substr' ) ? mb_substr( $reason, 0, 500 ) : substr( $reason, 0, 500 );

		$movement_id = $this->create_stock_movement(
			$product_id,
			$movement_type,
			$movement_quantity,
			$delta,
			$before,
			$after,
			$reason,
			$threshold_before,
			$threshold
		);

		if ( false === $movement_id ) {
			return new WP_Error( 'stock_movement_failed', __( 'Le mouvement n’a pas pu être enregistré.', 'localcommerce-manager' ) );
		}

		if ( 'threshold' !== $mode ) {
			update_post_meta( $product_id, '_lc_stock_tracked', true );
			update_post_meta( $product_id, '_lc_stock_quantity', $after );
		}

		update_post_meta( $product_id, '_lc_stock_alert_threshold', $threshold );
		update_post_meta( $product_id, '_lc_stock_updated_at', current_time( 'mysql' ) );

		return array(
			'movement_id' => absint( $movement_id ),
			'quantity'    => absint( $after ),
			'threshold'   => absint( $threshold ),
			'type'        => $movement_type,
			'delta'       => (int) $delta,
		);
	}

	/**
	 * Redirige vers l'écran de stock avec une notification.
	 *
	 * @param string $status Statut.
	 * @return void
	 */
	private function redirect_stock_page( $status ) {
		wp_safe_redirect(
			add_query_arg(
				'stock_status',
				sanitize_key( $status ),
				admin_url( 'admin.php?page=localcommerce-stock' )
			)
		);
		exit;
	}

	/**
	 * Enregistre un stock initial, une entrée, une sortie ou un ajustement.
	 *
	 * @return void
	 */
	public function handle_stock_update() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			wp_die( esc_html__( 'Vous ne pouvez pas gérer les stocks.', 'localcommerce-manager' ), '', array( 'response' => 403 ) );
		}

		$product_id = isset( $_POST['product_id'] ) && is_scalar( $_POST['product_id'] )
			? absint( $_POST['product_id'] )
			: 0;
		check_admin_referer( 'lc_update_stock_' . $product_id );

		$mode = isset( $_POST['stock_mode'] ) && is_string( $_POST['stock_mode'] )
			? sanitize_key( wp_unslash( $_POST['stock_mode'] ) )
			: '';

		// Les annulations liées aux ventes, pertes et réservations sont réservées
		// à leurs workflows métier qui vérifient l'enregistrement d'origine.
		if ( ! in_array( $mode, array( 'enable', 'stock_in', 'stock_out', 'adjustment', 'threshold' ), true ) ) {
			$this->redirect_stock_page( 'invalid' );
		}

		$quantity_raw = isset( $_POST['quantity'] ) && is_scalar( $_POST['quantity'] )
			? wp_unslash( $_POST['quantity'] )
			: null;
		$threshold_raw = isset( $_POST['threshold'] ) && is_scalar( $_POST['threshold'] )
			? wp_unslash( $_POST['threshold'] )
			: null;
		$reason = isset( $_POST['reason'] ) && is_string( $_POST['reason'] )
			? sanitize_textarea_field( wp_unslash( $_POST['reason'] ) )
			: '';

		$result = $this->apply_stock_operation( $product_id, $mode, $quantity_raw, $threshold_raw, $reason );

		if ( is_wp_error( $result ) ) {
			$status = in_array(
				$result->get_error_code(),
				array( 'stock_invalid_threshold', 'stock_invalid_quantity', 'stock_not_tracked', 'stock_overflow', 'stock_shortage', 'stock_invalid_operation' ),
				true
			) ? 'invalid' : 'error';
			$this->redirect_stock_page( $status );
		}

		$this->redirect_stock_page( 'updated' );
	}



	/**
	 * Neutralise les cellules pouvant être interprétées comme des formules.
	 *
	 * @param mixed $value Valeur brute.
	 * @return string
	 */
	private function sanitize_stock_csv_cell( $value ) {
		if ( ! is_scalar( $value ) && null !== $value ) {
			return '';
		}

		$value = (string) $value;
		if ( preg_match( '/^[\x00-\x20]*[=+\-@]/u', $value ) ) {
			$value = "'" . $value;
		}

		return $value;
	}

	/**
	 * Construit une ligne CSV pour un mouvement de stock.
	 *
	 * @param WP_Post $movement Mouvement privé.
	 * @return array
	 */
	private function get_stock_export_row( $movement ) {
		if ( ! $movement instanceof WP_Post || 'lc_stock_movement' !== $movement->post_type ) {
			return array();
		}

		$product_id = absint( get_post_meta( $movement->ID, '_lc_stock_movement_product_id', true ) );
		$product    = get_post( $product_id );
		$type       = get_post_meta( $movement->ID, '_lc_stock_movement_type', true );
		$types      = array(
			'opening'       => __( 'Stock initial', 'localcommerce-manager' ),
			'stock_in'      => __( 'Entrée', 'localcommerce-manager' ),
			'stock_out'     => __( 'Sortie', 'localcommerce-manager' ),
			'loss'          => __( 'Perte déclarée', 'localcommerce-manager' ),
			'loss_reversal' => __( 'Annulation de perte', 'localcommerce-manager' ),
			'sale' => __( 'Vente enregistrée', 'localcommerce-manager' ),
			'sale_reversal' => __( 'Annulation de vente', 'localcommerce-manager' ),
			'reservation' => __( 'Réservation confirmée', 'localcommerce-manager' ),
			'reservation_reversal' => __( 'Annulation de réservation', 'localcommerce-manager' ),
			'adjustment'    => __( 'Ajustement', 'localcommerce-manager' ),
			'threshold'     => __( 'Modification du seuil', 'localcommerce-manager' ),
		);
		$author_id = absint( get_post_meta( $movement->ID, '_lc_stock_movement_author', true ) );
		$author    = $author_id ? get_userdata( $author_id ) : false;
		$date      = get_post_meta( $movement->ID, '_lc_stock_movement_date', true );

		$row = array(
			absint( $movement->ID ),
			is_string( $date ) && '' !== $date ? $date : $movement->post_date,
			$product ? get_the_title( $product ) : __( 'Produit supprimé', 'localcommerce-manager' ),
			isset( $types[ $type ] ) ? $types[ $type ] : $type,
			absint( get_post_meta( $movement->ID, '_lc_stock_movement_quantity', true ) ),
			(int) get_post_meta( $movement->ID, '_lc_stock_movement_delta', true ),
			absint( get_post_meta( $movement->ID, '_lc_stock_movement_before', true ) ),
			absint( get_post_meta( $movement->ID, '_lc_stock_movement_after', true ) ),
			absint( get_post_meta( $movement->ID, '_lc_stock_movement_threshold_before', true ) ),
			absint( get_post_meta( $movement->ID, '_lc_stock_movement_threshold_after', true ) ),
			get_post_meta( $movement->ID, '_lc_stock_movement_reason', true ),
			$author ? $author->display_name : '',
		);

		return array_map( array( $this, 'sanitize_stock_csv_cell' ), $row );
	}

	/**
	 * Exporte l'historique complet des mouvements au format CSV UTF-8.
	 *
	 * @return void
	 */
	public function export_stock_movements_csv() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			wp_die( esc_html__( 'Vous ne pouvez pas exporter les mouvements de stock.', 'localcommerce-manager' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'lc_export_stock_movements' );

		if ( headers_sent() ) {
			wp_die( esc_html__( 'Le téléchargement CSV ne peut pas commencer car des données ont déjà été envoyées.', 'localcommerce-manager' ) );
		}

		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="localcommerce-mouvements-stock-' . current_datetime()->format( 'Y-m-d-His' ) . '.csv"' );
		header( 'X-Content-Type-Options: nosniff' );

		$output = fopen( 'php://output', 'w' );
		if ( false === $output ) {
			wp_die( esc_html__( 'Impossible de générer le fichier CSV.', 'localcommerce-manager' ) );
		}

		fwrite( $output, "\xEF\xBB\xBF" );
		fputcsv(
			$output,
			array(
				'ID',
				'Date',
				'Produit',
				'Mouvement',
				'Quantité',
				'Variation',
				'Stock avant',
				'Stock après',
				'Seuil avant',
				'Seuil après',
				'Motif',
				'Auteur',
			),
			';',
			'"',
			''
		);

		$offset = 0;
		do {
			$movements = get_posts(
				array(
					'post_type'              => 'lc_stock_movement',
					'post_status'            => 'private',
					'posts_per_page'         => 200,
					'offset'                 => $offset,
					'orderby'                => 'ID',
					'order'                  => 'ASC',
					'update_post_meta_cache' => true,
					'update_post_term_cache' => false,
				)
			);

			foreach ( $movements as $movement ) {
				$row = $this->get_stock_export_row( $movement );
				if ( $row ) {
					fputcsv( $output, $row, ';', '"', '' );
				}
			}

			$offset += count( $movements );
		} while ( 200 === count( $movements ) );

		fclose( $output );
		exit;
	}

	/**
	 * Affiche le stock, les alertes et l'historique des mouvements.
	 *
	 * @return void
	 */
	public function render_admin_page() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			wp_die( esc_html__( 'Vous ne pouvez pas consulter les stocks.', 'localcommerce-manager' ), '', array( 'response' => 403 ) );
		}

		$products      = $this->get_editable_products();
		$tracked_count = 0;
		$low_count     = 0;
		$out_count     = 0;
		$untracked_count = 0;

		foreach ( $products as $product ) {
			$tracked  = (bool) get_post_meta( $product->ID, '_lc_stock_tracked', true );
			$quantity = absint( get_post_meta( $product->ID, '_lc_stock_quantity', true ) );
			$threshold = absint( get_post_meta( $product->ID, '_lc_stock_alert_threshold', true ) );
			$status = $this->get_stock_status( $tracked, $quantity, $threshold );

			if ( 'untracked' === $status ) {
				++$untracked_count;
			} else {
				++$tracked_count;
				if ( 'low' === $status ) {
					++$low_count;
				} elseif ( 'out' === $status ) {
					++$out_count;
				}
			}
		}

		$movements = get_posts(
			array(
				'post_type'              => 'lc_stock_movement',
				'post_status'            => 'private',
				'posts_per_page'         => 100,
				'orderby'                => 'date',
				'order'                  => 'DESC',
				'update_post_meta_cache' => true,
				'update_post_term_cache' => false,
			)
		);

		?>
		<div class="wrap lc-admin lc-stock-admin">
			<header class="lc-page-header lc-stock-page-header lc-stock-header">
				<div class="lc-stock-header__copy">
					<p class="lc-eyebrow"><?php esc_html_e( 'PILOTAGE DU COMMERCE', 'localcommerce-manager' ); ?></p>
					<h1><?php esc_html_e( 'Stock et mouvements', 'localcommerce-manager' ); ?></h1>
					<p><?php esc_html_e( 'Visualisez les disponibilités, repérez les produits à réapprovisionner et gardez une trace de chaque opération.', 'localcommerce-manager' ); ?></p>
					<nav class="lc-stock-header__links" aria-label="<?php esc_attr_e( 'Accès rapides au stock', 'localcommerce-manager' ); ?>">
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=localcommerce-inventories' ) ); ?>"><?php esc_html_e( 'Inventaires', 'localcommerce-manager' ); ?></a>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=localcommerce-inventory-alerts' ) ); ?>"><?php esc_html_e( 'Alertes de stock', 'localcommerce-manager' ); ?></a>
					</nav>
				</div>
				<?php
				$stock_export_url = wp_nonce_url(
					admin_url( 'admin-post.php?action=lc_export_stock_movements_csv' ),
					'lc_export_stock_movements'
				);
				?>
				<a class="button button-primary" href="<?php echo esc_url( $stock_export_url ); ?>"><?php esc_html_e( 'Exporter les mouvements CSV', 'localcommerce-manager' ); ?></a>
			</header>

			<?php if ( isset( $_GET['stock_status'] ) && 'updated' === sanitize_key( wp_unslash( $_GET['stock_status'] ) ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Le stock a été mis à jour et le mouvement enregistré.', 'localcommerce-manager' ); ?></p></div>
			<?php elseif ( isset( $_GET['stock_status'] ) && 'invalid' === sanitize_key( wp_unslash( $_GET['stock_status'] ) ) ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'La quantité ou le seuil indiqué est invalide. Une sortie ne peut pas dépasser le stock disponible.', 'localcommerce-manager' ); ?></p></div>
			<?php elseif ( isset( $_GET['stock_status'] ) && 'error' === sanitize_key( wp_unslash( $_GET['stock_status'] ) ) ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'Le mouvement n’a pas pu être enregistré. Le stock du produit n’a pas été modifié.', 'localcommerce-manager' ); ?></p></div>
			<?php endif; ?>

			<div class="lc-stock-summary lc-stock-summary--interactive" aria-label="<?php esc_attr_e( 'Synthèse du stock ; sélectionner un indicateur filtre la liste', 'localcommerce-manager' ); ?>">
				<button type="button" class="lc-stock-summary__card lc-stock-kpi" data-stock-filter-button="all" aria-pressed="true">
					<span><?php esc_html_e( 'Tous les produits', 'localcommerce-manager' ); ?></span>
					<strong class="lc-stock-summary__number"><?php echo esc_html( number_format_i18n( count( $products ) ) ); ?></strong>
					<small><?php esc_html_e( 'Afficher tout le catalogue', 'localcommerce-manager' ); ?></small>
				</button>
				<button type="button" class="lc-stock-summary__card lc-stock-kpi lc-stock-kpi--warning" data-stock-filter-button="low" aria-pressed="false">
					<span><?php esc_html_e( 'Stock bas', 'localcommerce-manager' ); ?></span>
					<strong class="lc-stock-summary__number"><?php echo esc_html( number_format_i18n( $low_count ) ); ?></strong>
					<small><?php esc_html_e( 'À réapprovisionner', 'localcommerce-manager' ); ?></small>
				</button>
				<button type="button" class="lc-stock-summary__card lc-stock-kpi lc-stock-kpi--danger" data-stock-filter-button="out" aria-pressed="false">
					<span><?php esc_html_e( 'Ruptures', 'localcommerce-manager' ); ?></span>
					<strong class="lc-stock-summary__number"><?php echo esc_html( number_format_i18n( $out_count ) ); ?></strong>
					<small><?php esc_html_e( 'Aucune unité disponible', 'localcommerce-manager' ); ?></small>
				</button>
				<button type="button" class="lc-stock-summary__card lc-stock-kpi" data-stock-filter-button="untracked" aria-pressed="false">
					<span><?php esc_html_e( 'Non suivis', 'localcommerce-manager' ); ?></span>
					<strong class="lc-stock-summary__number"><?php echo esc_html( number_format_i18n( $untracked_count ) ); ?></strong>
					<small><?php esc_html_e( 'Activer le suivi si nécessaire', 'localcommerce-manager' ); ?></small>
				</button>
			</div>
			<div class="lc-stock-toolbar" aria-label="<?php esc_attr_e( 'Rechercher et filtrer les produits', 'localcommerce-manager' ); ?>">
				<label class="lc-stock-search" for="lc-stock-search">
					<span class="dashicons dashicons-search" aria-hidden="true"></span>
					<span class="screen-reader-text"><?php esc_html_e( 'Rechercher un produit', 'localcommerce-manager' ); ?></span>
					<input id="lc-stock-search" type="search" data-stock-search placeholder="<?php esc_attr_e( 'Rechercher un produit ou un identifiant…', 'localcommerce-manager' ); ?>" autocomplete="off">
				</label>
				<label class="lc-stock-status-filter" for="lc-stock-status-filter">
					<span><?php esc_html_e( 'État', 'localcommerce-manager' ); ?></span>
					<select id="lc-stock-status-filter" data-stock-status-filter>
						<option value="all"><?php esc_html_e( 'Tous les états', 'localcommerce-manager' ); ?></option>
						<option value="ok"><?php esc_html_e( 'Disponible', 'localcommerce-manager' ); ?></option>
						<option value="low"><?php esc_html_e( 'Stock bas', 'localcommerce-manager' ); ?></option>
						<option value="out"><?php esc_html_e( 'Rupture', 'localcommerce-manager' ); ?></option>
						<option value="untracked"><?php esc_html_e( 'Non suivi', 'localcommerce-manager' ); ?></option>
					</select>
				</label>
				<p class="lc-stock-results" data-stock-product-results aria-live="polite"></p>
			</div>
			<h2 class="lc-stock-section-title"><?php esc_html_e( 'État des produits', 'localcommerce-manager' ); ?></h2>
			<p class="description lc-stock-section-description"><?php esc_html_e( 'Le stock est un suivi interne. Il n’est pas publié sur le site et ne bloque pas automatiquement les commandes ou les demandes de réservation.', 'localcommerce-manager' ); ?></p>

			<div class="lc-table-wrap">
			<table class="widefat striped lc-stock-products-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Produit', 'localcommerce-manager' ); ?></th>
						<th><?php esc_html_e( 'État', 'localcommerce-manager' ); ?></th>
						<th><?php esc_html_e( 'Stock actuel', 'localcommerce-manager' ); ?></th>
						<th><?php esc_html_e( 'Seuil d’alerte', 'localcommerce-manager' ); ?></th>
						<th><?php esc_html_e( 'Action', 'localcommerce-manager' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( ! $products ) : ?>
						<tr><td colspan="5"><?php esc_html_e( 'Aucun produit dans le catalogue.', 'localcommerce-manager' ); ?></td></tr>
					<?php endif; ?>
					<?php foreach ( $products as $product ) : ?>
						<?php
						$tracked   = (bool) get_post_meta( $product->ID, '_lc_stock_tracked', true );
						$quantity  = absint( get_post_meta( $product->ID, '_lc_stock_quantity', true ) );
						$threshold = absint( get_post_meta( $product->ID, '_lc_stock_alert_threshold', true ) );
						$status    = $this->get_stock_status( $tracked, $quantity, $threshold );
						$status_labels = array(
							'untracked' => __( 'Non suivi', 'localcommerce-manager' ),
							'out'       => __( 'Rupture', 'localcommerce-manager' ),
							'low'       => __( 'Stock bas', 'localcommerce-manager' ),
							'ok'        => __( 'Disponible', 'localcommerce-manager' ),
						);
						?>
						<tr data-stock-product-row data-stock-status="<?php echo esc_attr( $status ); ?>">
							<td data-label="<?php esc_attr_e( 'Produit', 'localcommerce-manager' ); ?>">
								<strong><a href="<?php echo esc_url( get_edit_post_link( $product->ID ) ); ?>"><?php echo esc_html( get_the_title( $product ) ); ?></a></strong>
								<br><small><?php echo esc_html( $product->post_status ); ?></small>
							</td>
							<td data-label="<?php esc_attr_e( 'État', 'localcommerce-manager' ); ?>">
								<?php if ( 'out' === $status ) : ?>
									<span class="dashicons dashicons-warning" aria-hidden="true"></span>
								<?php elseif ( 'low' === $status ) : ?>
									<span class="dashicons dashicons-flag" aria-hidden="true"></span>
								<?php endif; ?>
								<span class="lc-stock-status lc-stock-status--<?php echo esc_attr( $status ); ?>"><?php echo esc_html( $status_labels[ $status ] ); ?></span>
							</td>
							<td data-label="<?php esc_attr_e( 'Stock actuel', 'localcommerce-manager' ); ?>"><?php if ( $tracked ) : ?><strong class="lc-stock-quantity"><?php echo esc_html( number_format_i18n( $quantity ) ); ?></strong><?php else : ?>—<?php endif; ?></td>
							<td data-label="<?php esc_attr_e( 'Seuil d’alerte', 'localcommerce-manager' ); ?>"><?php echo $tracked ? esc_html( number_format_i18n( $threshold ) ) : '—'; ?></td>
							<td data-label="<?php esc_attr_e( 'Action', 'localcommerce-manager' ); ?>">
								<details>
									<summary><?php echo $tracked ? esc_html__( 'Modifier le stock', 'localcommerce-manager' ) : esc_html__( 'Activer le suivi', 'localcommerce-manager' ); ?></summary>
									<form class="lc-stock-operation-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
										<input type="hidden" name="action" value="lc_update_stock">
										<input type="hidden" name="product_id" value="<?php echo esc_attr( (string) $product->ID ); ?>">
										<?php wp_nonce_field( 'lc_update_stock_' . $product->ID ); ?>
										<?php if ( ! $tracked ) : ?>
											<input type="hidden" name="stock_mode" value="enable">
											<p>
												<label>
													<strong><?php esc_html_e( 'Stock de départ', 'localcommerce-manager' ); ?></strong>
													<input type="number" name="quantity" min="0" max="1000000" step="1" value="0" required>
												</label>
											</p>
										<?php else : ?>
											<p>
												<label>
													<strong><?php esc_html_e( 'Opération', 'localcommerce-manager' ); ?></strong>
													<select name="stock_mode">
														<option value="stock_in"><?php esc_html_e( 'Réception / entrée', 'localcommerce-manager' ); ?></option>
														<option value="stock_out"><?php esc_html_e( 'Vente / sortie', 'localcommerce-manager' ); ?></option>
														<option value="adjustment"><?php esc_html_e( 'Correction : nouveau stock', 'localcommerce-manager' ); ?></option>
														<option value="threshold"><?php esc_html_e( 'Modifier uniquement le seuil', 'localcommerce-manager' ); ?></option>
													</select>
												</label>
											</p>
											<p>
												<label>
													<strong><?php esc_html_e( 'Quantité ou nouveau stock', 'localcommerce-manager' ); ?></strong>
													<input type="number" name="quantity" min="0" max="1000000" step="1" value="1" required>
												</label>
											</p>
										<?php endif; ?>
										<p>
											<label>
												<strong><?php esc_html_e( 'Seuil d’alerte', 'localcommerce-manager' ); ?></strong>
												<input type="number" name="threshold" min="0" max="100000" step="1" value="<?php echo esc_attr( (string) ( $tracked ? $threshold : 3 ) ); ?>" required>
											</label>
										</p>
										<p>
											<label>
												<strong><?php esc_html_e( 'Motif / commentaire', 'localcommerce-manager' ); ?></strong>
												<textarea name="reason" rows="2" maxlength="500"></textarea>
											</label>
										</p>
										<button type="submit" class="button button-primary"><?php esc_html_e( 'Enregistrer', 'localcommerce-manager' ); ?></button>
									</form>
								</details>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			</div>
			<p class="lc-empty-state lc-stock-no-results" data-stock-product-empty hidden><?php esc_html_e( 'Aucun produit ne correspond à cette recherche. Modifiez le texte ou le filtre.', 'localcommerce-manager' ); ?></p>
			<section class="lc-stock-movements-section" aria-labelledby="lc-stock-movements-title">
				<div class="lc-stock-section-heading">
					<div>
						<h2 id="lc-stock-movements-title"><?php esc_html_e( 'Historique des mouvements récents', 'localcommerce-manager' ); ?></h2>
						<p><?php esc_html_e( 'Les 100 dernières opérations enregistrées, avec leur variation et leur auteur.', 'localcommerce-manager' ); ?></p>
					</div>
					<label class="lc-stock-search lc-stock-search--movement" for="lc-stock-movement-search">
						<span class="dashicons dashicons-search" aria-hidden="true"></span>
						<span class="screen-reader-text"><?php esc_html_e( 'Rechercher dans les mouvements', 'localcommerce-manager' ); ?></span>
						<input id="lc-stock-movement-search" type="search" data-stock-movement-search placeholder="<?php esc_attr_e( 'Filtrer les mouvements…', 'localcommerce-manager' ); ?>" autocomplete="off">
					</label>
				</div>
				<p class="lc-stock-results" data-stock-movement-results aria-live="polite"></p>
				<div class="lc-table-wrap">
			<table class="widefat striped lc-stock-movements-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Date', 'localcommerce-manager' ); ?></th>
						<th><?php esc_html_e( 'Produit', 'localcommerce-manager' ); ?></th>
						<th><?php esc_html_e( 'Mouvement', 'localcommerce-manager' ); ?></th>
						<th><?php esc_html_e( 'Variation', 'localcommerce-manager' ); ?></th>
						<th><?php esc_html_e( 'Avant → après', 'localcommerce-manager' ); ?></th>
						<th><?php esc_html_e( 'Seuil', 'localcommerce-manager' ); ?></th>
						<th><?php esc_html_e( 'Auteur', 'localcommerce-manager' ); ?></th>
						<th><?php esc_html_e( 'Commentaire', 'localcommerce-manager' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( ! $movements ) : ?>
						<tr><td colspan="8"><?php esc_html_e( 'Aucun mouvement enregistré.', 'localcommerce-manager' ); ?></td></tr>
					<?php endif; ?>
					<?php foreach ( $movements as $movement ) : ?>
						<?php
						$product_id = absint( get_post_meta( $movement->ID, '_lc_stock_movement_product_id', true ) );
						$product    = get_post( $product_id );
						$type       = get_post_meta( $movement->ID, '_lc_stock_movement_type', true );
						$types      = array(
							'opening'       => __( 'Stock initial', 'localcommerce-manager' ),
							'stock_in'      => __( 'Entrée', 'localcommerce-manager' ),
							'stock_out'     => __( 'Sortie', 'localcommerce-manager' ),
							'loss'          => __( 'Perte déclarée', 'localcommerce-manager' ),
							'loss_reversal' => __( 'Annulation de perte', 'localcommerce-manager' ),
							'sale' => __( 'Vente enregistrée', 'localcommerce-manager' ),
							'sale_reversal' => __( 'Annulation de vente', 'localcommerce-manager' ),
							'reservation' => __( 'Réservation confirmée', 'localcommerce-manager' ),
							'reservation_reversal' => __( 'Annulation de réservation', 'localcommerce-manager' ),
							'adjustment'    => __( 'Ajustement', 'localcommerce-manager' ),
							'threshold'     => __( 'Modification du seuil', 'localcommerce-manager' ),
						);
						$delta      = (int) get_post_meta( $movement->ID, '_lc_stock_movement_delta', true );
						$before     = absint( get_post_meta( $movement->ID, '_lc_stock_movement_before', true ) );
						$after      = absint( get_post_meta( $movement->ID, '_lc_stock_movement_after', true ) );
						$threshold_before = absint( get_post_meta( $movement->ID, '_lc_stock_movement_threshold_before', true ) );
						$threshold_after = absint( get_post_meta( $movement->ID, '_lc_stock_movement_threshold_after', true ) );
						$author_id  = absint( get_post_meta( $movement->ID, '_lc_stock_movement_author', true ) );
						$author     = $author_id ? get_userdata( $author_id ) : false;
						$date       = get_post_meta( $movement->ID, '_lc_stock_movement_date', true );
						?>
						<tr data-stock-movement-row>
							<td data-label="<?php esc_attr_e( 'Date', 'localcommerce-manager' ); ?>"><?php echo esc_html( is_string( $date ) && '' !== $date ? $date : $movement->post_date ); ?></td>
							<td data-label="<?php esc_attr_e( 'Produit', 'localcommerce-manager' ); ?>"><?php echo $product ? esc_html( get_the_title( $product ) ) : esc_html__( 'Produit supprimé', 'localcommerce-manager' ); ?></td>
							<td data-label="<?php esc_attr_e( 'Mouvement', 'localcommerce-manager' ); ?>"><?php echo esc_html( isset( $types[ $type ] ) ? $types[ $type ] : $type ); ?></td>
							<td data-label="<?php esc_attr_e( 'Variation', 'localcommerce-manager' ); ?>"><?php echo esc_html( 0 < $delta ? '+' . number_format_i18n( $delta ) : number_format_i18n( $delta ) ); ?></td>
							<td data-label="<?php esc_attr_e( 'Avant → après', 'localcommerce-manager' ); ?>"><?php echo esc_html( number_format_i18n( $before ) . ' → ' . number_format_i18n( $after ) ); ?></td>
							<td data-label="<?php esc_attr_e( 'Seuil', 'localcommerce-manager' ); ?>"><?php echo 'threshold' === $type ? esc_html( number_format_i18n( $threshold_before ) . ' → ' . number_format_i18n( $threshold_after ) ) : '—'; ?></td>
							<td data-label="<?php esc_attr_e( 'Auteur', 'localcommerce-manager' ); ?>"><?php echo $author ? esc_html( $author->display_name ) : '—'; ?></td>
							<td data-label="<?php esc_attr_e( 'Commentaire', 'localcommerce-manager' ); ?>"><?php echo esc_html( (string) get_post_meta( $movement->ID, '_lc_stock_movement_reason', true ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			</div>
			</section>
		</div>
		<?php
	}
}
