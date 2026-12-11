<?php
/**
 * Commandes fournisseurs et réceptions partielles liées au stock.
 *
 * @package LocalCommerce_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cycle d'approvisionnement des produits.
 */
final class LocalCommerce_Purchase_Orders {

	/**
	 * Instance unique.
	 *
	 * @var LocalCommerce_Purchase_Orders|null
	 */
	private static $instance = null;

	/**
	 * Retourne l'instance du module.
	 *
	 * @return LocalCommerce_Purchase_Orders
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Enregistre le module.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'init', array( $this, 'register_post_type' ), 25 );
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ), 45 );
		add_action( 'admin_post_lc_create_purchase_order', array( $this, 'handle_create' ) );
		add_action( 'admin_post_lc_send_purchase_order', array( $this, 'handle_send' ) );
		add_action( 'admin_post_lc_receive_purchase_order_item', array( $this, 'handle_receive' ) );
		add_action( 'admin_post_lc_cancel_purchase_order', array( $this, 'handle_cancel' ) );
	}

	/**
	 * Enregistre le journal privé des commandes.
	 *
	 * @return void
	 */
	public function register_post_type() {
		register_post_type(
			'lc_purchase_order',
			array(
				'labels' => array(
					'name'          => __( 'Commandes fournisseurs', 'localcommerce-manager' ),
					'singular_name' => __( 'Commande fournisseur', 'localcommerce-manager' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => false,
				'show_in_rest'        => false,
				'supports'            => array( 'title', 'author' ),
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
			)
		);
	}

	/**
	 * Ajoute l'écran d'approvisionnement.
	 *
	 * @return void
	 */
	public function register_admin_menu() {
		add_submenu_page(
			'localcommerce-manager',
			__( 'Commandes fournisseurs', 'localcommerce-manager' ),
			__( 'Approvisionnement', 'localcommerce-manager' ),
			'manage_localcommerce',
			'localcommerce-purchase-orders',
			array( $this, 'render_admin_page' )
		);
	}

	/**
	 * Retourne les statuts de commande.
	 *
	 * @return array
	 */
	public function get_status_labels() {
		return array(
			'draft'             => __( 'Brouillon', 'localcommerce-manager' ),
			'sent'              => __( 'Envoyée', 'localcommerce-manager' ),
			'partially_received'=> __( 'Partiellement reçue', 'localcommerce-manager' ),
			'received'          => __( 'Entièrement reçue', 'localcommerce-manager' ),
			'cancelled'         => __( 'Annulée', 'localcommerce-manager' ),
		);
	}

	/**
	 * Valide et prépare les lignes d'une commande.
	 *
	 * @param array $raw_items Lignes reçues du formulaire.
	 * @return array|WP_Error
	 */
	private function prepare_items( $raw_items ) {
		if ( ! is_array( $raw_items ) ) {
			return new WP_Error( 'po_items_required', __( 'Ajoutez au moins un produit à la commande.', 'localcommerce-manager' ) );
		}

		$items       = array();
		$seen        = array();
		$total       = 0.0;

		foreach ( $raw_items as $raw_item ) {
			if ( ! is_array( $raw_item ) ) {
				continue;
			}

			$product_raw  = isset( $raw_item['product_id'] ) ? trim( (string) $raw_item['product_id'] ) : '';
			$quantity_raw = isset( $raw_item['quantity'] ) ? trim( (string) $raw_item['quantity'] ) : '';
			$cost_raw     = isset( $raw_item['unit_cost'] ) ? str_replace( ',', '.', trim( (string) $raw_item['unit_cost'] ) ) : '';

			if ( '' === $product_raw && '' === $quantity_raw && '' === $cost_raw ) {
				continue;
			}

			if ( ! preg_match( '/^[1-9][0-9]{0,9}$/D', $product_raw ) || ! preg_match( '/^[1-9][0-9]{0,6}$/D', $quantity_raw ) ) {
				return new WP_Error( 'po_invalid_line', __( 'Chaque ligne doit contenir un produit et une quantité entière supérieure à zéro.', 'localcommerce-manager' ) );
			}
			$product_id = (int) $product_raw;
			if ( 1000000 < (int) $quantity_raw || 50 <= count( $items ) ) {
				return new WP_Error( 'po_invalid_line', __( 'Une commande est limitée à 50 produits et à 1 000 000 unités par ligne.', 'localcommerce-manager' ) );
			}

			if ( isset( $seen[ $product_id ] ) ) {
				return new WP_Error( 'po_duplicate_product', __( 'Un produit ne peut apparaître qu’une seule fois dans une même commande.', 'localcommerce-manager' ) );
			}

			$product = get_post( $product_id );
			if ( ! $product || 'lc_product' !== $product->post_type || 'trash' === $product->post_status || ! current_user_can( 'edit_post', $product_id ) ) {
				return new WP_Error( 'po_invalid_product', __( 'Un produit sélectionné n’est plus disponible ou ne peut pas être modifié.', 'localcommerce-manager' ) );
			}

			if ( '' === $cost_raw || ! is_numeric( $cost_raw ) || ! is_finite( (float) $cost_raw ) || (float) $cost_raw < 0 || (float) $cost_raw > 1000000 ) {
				return new WP_Error( 'po_invalid_cost', __( 'Le prix d’achat doit être un montant positif ou nul.', 'localcommerce-manager' ) );
			}

			$quantity  = (int) $quantity_raw;
			$unit_cost = number_format( (float) $cost_raw, 2, '.', '' );
			$line_total = round( $quantity * (float) $unit_cost, 2 );

			if ( ! is_finite( $line_total ) || $line_total > 1000000000 ) {
				return new WP_Error( 'po_total_too_large', __( 'Le montant total de la commande est trop élevé.', 'localcommerce-manager' ) );
			}

			$items[] = array(
				'product_id'       => $product_id,
				'product_name'     => sanitize_text_field( get_the_title( $product ) ),
				'quantity'         => $quantity,
				'received_quantity'=> 0,
				'unit_cost'        => $unit_cost,
				'line_total'       => number_format( $line_total, 2, '.', '' ),
			);
			$seen[ $product_id ] = true;
			$total += $line_total;
		}

		if ( ! $items ) {
			return new WP_Error( 'po_items_required', __( 'Ajoutez au moins un produit à la commande.', 'localcommerce-manager' ) );
		}

		return array(
			'items' => $items,
			'total' => number_format( $total, 2, '.', '' ),
		);
	}

	/**
	 * Crée une commande fournisseur en brouillon.
	 *
	 * @param array $data Données du fournisseur et des lignes.
	 * @return int|WP_Error
	 */
	public function create_purchase_order( $data ) {
		if ( ! current_user_can( 'manage_localcommerce' ) || ! is_array( $data ) ) {
			return new WP_Error( 'po_forbidden', __( 'Vous ne pouvez pas créer de commande fournisseur.', 'localcommerce-manager' ) );
		}

		$supplier = isset( $data['supplier_name'] ) ? sanitize_text_field( $data['supplier_name'] ) : '';
		$email    = isset( $data['supplier_email'] ) ? sanitize_email( $data['supplier_email'] ) : '';
		$phone    = isset( $data['supplier_phone'] ) ? sanitize_text_field( $data['supplier_phone'] ) : '';
		$delivery = isset( $data['expected_delivery'] ) ? sanitize_text_field( $data['expected_delivery'] ) : '';
		$note     = isset( $data['note'] ) ? sanitize_textarea_field( $data['note'] ) : '';

		if ( '' === $supplier || 150 < strlen( $supplier ) ) {
			return new WP_Error( 'po_invalid_supplier', __( 'Indiquez le nom du fournisseur (150 caractères maximum).', 'localcommerce-manager' ) );
		}
		if ( '' !== $email && ! is_email( $email ) ) {
			return new WP_Error( 'po_invalid_email', __( 'L’adresse e-mail du fournisseur est invalide.', 'localcommerce-manager' ) );
		}
		if ( '' !== $delivery ) {
			$date = DateTime::createFromFormat( '!Y-m-d', $delivery );
			if ( ! $date || $date->format( 'Y-m-d' ) !== $delivery ) {
				return new WP_Error( 'po_invalid_delivery_date', __( 'La date de livraison prévue est invalide.', 'localcommerce-manager' ) );
			}
		}

		$prepared = $this->prepare_items( isset( $data['items'] ) ? $data['items'] : array() );
		if ( is_wp_error( $prepared ) ) {
			return $prepared;
		}

		$order_id = wp_insert_post(
			array(
				'post_type'   => 'lc_purchase_order',
				'post_status' => 'private',
				'post_title'  => sprintf( __( 'Commande fournisseur — %s', 'localcommerce-manager' ), $supplier ),
				'post_author' => get_current_user_id(),
			),
			true
		);

		if ( is_wp_error( $order_id ) || ! $order_id ) {
			return new WP_Error( 'po_create_failed', __( 'La commande fournisseur n’a pas pu être créée.', 'localcommerce-manager' ) );
		}

		update_post_meta( $order_id, '_lc_po_supplier_name', $supplier );
		update_post_meta( $order_id, '_lc_po_supplier_email', $email );
		update_post_meta( $order_id, '_lc_po_supplier_phone', $phone );
		update_post_meta( $order_id, '_lc_po_expected_delivery', $delivery );
		update_post_meta( $order_id, '_lc_po_note', $note );
		update_post_meta( $order_id, '_lc_po_items', $prepared['items'] );
		update_post_meta( $order_id, '_lc_po_total', $prepared['total'] );
		update_post_meta( $order_id, '_lc_po_status', 'draft' );
		update_post_meta( $order_id, '_lc_po_created_at', current_time( 'mysql' ) );

		return absint( $order_id );
	}

	/**
	 * Passe une commande brouillon au statut envoyée.
	 *
	 * @param int $order_id Commande.
	 * @return true|WP_Error
	 */
	public function mark_order_sent( $order_id ) {
		$order_id = absint( $order_id );
		$order = get_post( $order_id );
		if ( ! current_user_can( 'manage_localcommerce' ) || ! $order || 'lc_purchase_order' !== $order->post_type ) {
			return new WP_Error( 'po_forbidden', __( 'Commande fournisseur introuvable ou accès refusé.', 'localcommerce-manager' ) );
		}

		$lock = $this->acquire_order_lock( $order_id );
		if ( false === $lock ) {
			return new WP_Error( 'po_receipt_busy', __( 'Une opération est déjà en cours pour cette commande. Réessayez.', 'localcommerce-manager' ) );
		}
		try {
			if ( 'draft' !== get_post_meta( $order_id, '_lc_po_status', true ) ) {
				return new WP_Error( 'po_invalid_status', __( 'Seul un brouillon peut être marqué comme envoyé.', 'localcommerce-manager' ) );
			}
			update_post_meta( $order_id, '_lc_po_status', 'sent' );
			update_post_meta( $order_id, '_lc_po_sent_at', current_time( 'mysql' ) );
			return true;
		} finally {
			$this->release_order_lock( $lock );
		}
	}

	/**
	 * Acquiert un verrou atomique pour les réceptions d'une commande.
	 *
	 * @param int $order_id Identifiant.
	 * @return array|false
	 */
	private function acquire_order_lock( $order_id ) {
		global $wpdb;

		$option_name = '_lc_po_receipt_lock_' . absint( $order_id );
		$lock_value  = time() . '|' . wp_generate_uuid4();
		if ( add_option( $option_name, $lock_value, '', false ) ) {
			return array( 'option_name' => $option_name, 'lock_value' => $lock_value );
		}

		$existing = get_option( $option_name, false );
		if ( is_string( $existing ) ) {
			$parts = explode( '|', $existing, 2 );
			$created = isset( $parts[0] ) && ctype_digit( $parts[0] ) ? (int) $parts[0] : 0;
			if ( 0 >= $created || time() - $created >= 180 ) {
				$deleted = $wpdb->delete(
					$wpdb->options,
					array( 'option_name' => $option_name, 'option_value' => $existing ),
					array( '%s', '%s' )
				);
				if ( 1 === (int) $deleted ) {
					wp_cache_delete( $option_name, 'options' );
					if ( add_option( $option_name, $lock_value, '', false ) ) {
						return array( 'option_name' => $option_name, 'lock_value' => $lock_value );
					}
				}
			}
		}
		return false;
	}

	/**
	 * Libère le verrou de réception détenu par cette requête.
	 *
	 * @param array $lock Verrou.
	 * @return void
	 */
	private function release_order_lock( $lock ) {
		global $wpdb;
		if ( empty( $lock['option_name'] ) || empty( $lock['lock_value'] ) ) {
			return;
		}
		$deleted = $wpdb->delete(
			$wpdb->options,
			array( 'option_name' => $lock['option_name'], 'option_value' => $lock['lock_value'] ),
			array( '%s', '%s' )
		);
		if ( 1 === (int) $deleted ) {
			wp_cache_delete( $lock['option_name'], 'options' );
		}
	}

	/**
	 * Enregistre la réception partielle ou complète d'une ligne.
	 *
	 * Le verrou de commande empêche qu'une même quantité restante soit reçue deux fois.
	 *
	 * @param int $order_id Commande.
	 * @param int $product_id Produit.
	 * @param mixed $quantity_raw Quantité effectivement reçue.
	 * @return array|WP_Error
	 */
	public function receive_order_item( $order_id, $product_id, $quantity_raw, $request_id = '' ) {
		$order_id  = absint( $order_id );
		$product_id = absint( $product_id );
		$quantity_text = trim( (string) $quantity_raw );
		$request_id = sanitize_key( (string) $request_id );
		if ( '' === $request_id ) {
			$request_id = wp_generate_uuid4();
		}

		if ( ! current_user_can( 'manage_localcommerce' ) || ! preg_match( '/^[1-9][0-9]{0,6}$/D', $quantity_text ) ) {
			return new WP_Error( 'po_invalid_receipt', __( 'Indiquez une quantité reçue entière supérieure à zéro.', 'localcommerce-manager' ) );
		}

		$order = get_post( $order_id );
		if ( ! $order || 'lc_purchase_order' !== $order->post_type ) {
			return new WP_Error( 'po_not_found', __( 'Commande fournisseur introuvable.', 'localcommerce-manager' ) );
		}

		$lock = $this->acquire_order_lock( $order_id );
		if ( false === $lock ) {
			return new WP_Error( 'po_receipt_busy', __( 'Une réception de cette commande est déjà en cours. Réessayez.', 'localcommerce-manager' ) );
		}

		try {
			$status = get_post_meta( $order_id, '_lc_po_status', true );
			if ( ! in_array( $status, array( 'sent', 'partially_received' ), true ) ) {
				return new WP_Error( 'po_invalid_status', __( 'Seule une commande envoyée et non terminée peut être réceptionnée.', 'localcommerce-manager' ) );
			}

			$items = get_post_meta( $order_id, '_lc_po_items', true );
			if ( ! is_array( $items ) ) {
				return new WP_Error( 'po_invalid_items', __( 'Les lignes de cette commande sont illisibles.', 'localcommerce-manager' ) );
			}

			$receipts = get_post_meta( $order_id, '_lc_po_receipts', true );
			$receipts = is_array( $receipts ) ? $receipts : array();
			foreach ( $receipts as $existing_receipt ) {
				if ( isset( $existing_receipt['request_id'] ) && hash_equals( (string) $existing_receipt['request_id'], $request_id ) ) {
					return new WP_Error( 'po_duplicate_receipt', __( 'Cette réception a déjà été enregistrée.', 'localcommerce-manager' ) );
				}
			}

			$item_index = null;
			foreach ( $items as $index => $item ) {
				if ( isset( $item['product_id'] ) && absint( $item['product_id'] ) === $product_id ) {
					$item_index = $index;
					break;
				}
			}
			if ( null === $item_index ) {
				return new WP_Error( 'po_product_not_found', __( 'Ce produit ne fait pas partie de cette commande.', 'localcommerce-manager' ) );
			}

			$item      = $items[ $item_index ];
			$ordered   = isset( $item['quantity'] ) ? absint( $item['quantity'] ) : 0;
			$received  = isset( $item['received_quantity'] ) ? absint( $item['received_quantity'] ) : 0;
			$quantity  = (int) $quantity_text;
			$remaining = $ordered - $received;
			if ( 0 >= $remaining || $quantity > $remaining ) {
				return new WP_Error( 'po_receipt_exceeds_order', __( 'La quantité reçue dépasse la quantité encore attendue.', 'localcommerce-manager' ) );
			}

			$product = get_post( $product_id );
			if ( ! $product || 'lc_product' !== $product->post_type || ! current_user_can( 'edit_post', $product_id ) ) {
				return new WP_Error( 'po_product_not_editable', __( 'Le produit de cette ligne ne peut plus être modifié.', 'localcommerce-manager' ) );
			}

			$tracked   = (bool) get_post_meta( $product_id, '_lc_stock_tracked', true );
			$threshold = absint( get_post_meta( $product_id, '_lc_stock_alert_threshold', true ) );
			$mode      = $tracked ? 'stock_in' : 'enable';
			$reference = sprintf( 'LC-%06d', $order_id );
			$reason    = sprintf(
				/* translators: 1: supplier order reference, 2: supplier name. */
				__( 'Réception commande fournisseur %1$s — %2$s', 'localcommerce-manager' ),
				$reference,
				(string) get_post_meta( $order_id, '_lc_po_supplier_name', true )
			);
			$stock_result = LocalCommerce_Stock::instance()->apply_stock_operation(
				$product_id,
				$mode,
				$quantity,
				$threshold,
				$reason
			);
			if ( is_wp_error( $stock_result ) ) {
				return $stock_result;
			}

			$items[ $item_index ]['received_quantity'] = $received + $quantity;
			update_post_meta( $order_id, '_lc_po_items', $items );

			$receipts[] = array(
				'request_id' => $request_id,
				'product_id' => $product_id,
				'product_name' => isset( $item['product_name'] ) ? sanitize_text_field( $item['product_name'] ) : get_the_title( $product ),
				'quantity'   => $quantity,
				'received_at'=> current_time( 'mysql' ),
				'user_id'    => get_current_user_id(),
			);
			update_post_meta( $order_id, '_lc_po_receipts', $receipts );

			$complete = true;
			foreach ( $items as $line ) {
				if ( absint( $line['received_quantity'] ) < absint( $line['quantity'] ) ) {
					$complete = false;
					break;
				}
			}
			$new_status = $complete ? 'received' : 'partially_received';
			update_post_meta( $order_id, '_lc_po_status', $new_status );
			if ( $complete ) {
				update_post_meta( $order_id, '_lc_po_received_at', current_time( 'mysql' ) );
			}

			return array(
				'status'            => $new_status,
				'received_quantity' => $items[ $item_index ]['received_quantity'],
				'remaining'         => $ordered - $items[ $item_index ]['received_quantity'],
			);
		} finally {
			$this->release_order_lock( $lock );
		}
	}

	/**
	 * Annule un brouillon ou une commande envoyée sans réception.
	 *
	 * @param int $order_id Commande.
	 * @return true|WP_Error
	 */
	public function cancel_order( $order_id ) {
		$order_id = absint( $order_id );
		$order = get_post( $order_id );
		if ( ! current_user_can( 'manage_localcommerce' ) || ! $order || 'lc_purchase_order' !== $order->post_type ) {
			return new WP_Error( 'po_forbidden', __( 'Commande fournisseur introuvable ou accès refusé.', 'localcommerce-manager' ) );
		}

		$lock = $this->acquire_order_lock( $order_id );
		if ( false === $lock ) {
			return new WP_Error( 'po_receipt_busy', __( 'Une opération est déjà en cours pour cette commande. Réessayez.', 'localcommerce-manager' ) );
		}
		try {
			$status = get_post_meta( $order_id, '_lc_po_status', true );
			if ( ! in_array( $status, array( 'draft', 'sent' ), true ) ) {
				return new WP_Error( 'po_cannot_cancel', __( 'Une commande déjà réceptionnée ne peut pas être annulée ici.', 'localcommerce-manager' ) );
			}
			update_post_meta( $order_id, '_lc_po_status', 'cancelled' );
			update_post_meta( $order_id, '_lc_po_cancelled_at', current_time( 'mysql' ) );
			return true;
		} finally {
			$this->release_order_lock( $lock );
		}
	}

	/**
	 * Traite la création depuis le formulaire.
	 *
	 * @return void
	 */
	public function handle_create() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			wp_die( esc_html__( 'Vous ne pouvez pas créer de commande fournisseur.', 'localcommerce-manager' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'lc_create_purchase_order', 'lc_purchase_order_nonce' );
		$raw_items = array();
		$product_ids = isset( $_POST['product_id'] ) && is_array( $_POST['product_id'] ) ? wp_unslash( $_POST['product_id'] ) : array();
		$quantities  = isset( $_POST['quantity'] ) && is_array( $_POST['quantity'] ) ? wp_unslash( $_POST['quantity'] ) : array();
		$unit_costs  = isset( $_POST['unit_cost'] ) && is_array( $_POST['unit_cost'] ) ? wp_unslash( $_POST['unit_cost'] ) : array();
		foreach ( $product_ids as $index => $product_id ) {
			$raw_items[] = array(
				'product_id' => $product_id,
				'quantity'   => isset( $quantities[ $index ] ) ? $quantities[ $index ] : '',
				'unit_cost'  => isset( $unit_costs[ $index ] ) ? $unit_costs[ $index ] : '',
			);
		}
		$result = $this->create_purchase_order(
			array(
				'supplier_name'     => isset( $_POST['supplier_name'] ) ? wp_unslash( $_POST['supplier_name'] ) : '',
				'supplier_email'    => isset( $_POST['supplier_email'] ) ? wp_unslash( $_POST['supplier_email'] ) : '',
				'supplier_phone'    => isset( $_POST['supplier_phone'] ) ? wp_unslash( $_POST['supplier_phone'] ) : '',
				'expected_delivery' => isset( $_POST['expected_delivery'] ) ? wp_unslash( $_POST['expected_delivery'] ) : '',
				'note'              => isset( $_POST['note'] ) ? wp_unslash( $_POST['note'] ) : '',
				'items'             => $raw_items,
			)
		);
		if ( is_wp_error( $result ) ) {
			$this->redirect_admin( 'error', 0, $result->get_error_code() );
		}
		$this->redirect_admin( 'created', $result );
	}

	/**
	 * Traite le passage d'une commande à l'état envoyée.
	 *
	 * @return void
	 */
	public function handle_send() {
		$order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
		check_admin_referer( 'lc_send_purchase_order_' . $order_id );
		$result = $this->mark_order_sent( $order_id );
		$this->redirect_admin( is_wp_error( $result ) ? 'error' : 'sent', $order_id, is_wp_error( $result ) ? $result->get_error_code() : '' );
	}

	/**
	 * Traite la réception d'une ligne.
	 *
	 * @return void
	 */
	public function handle_receive() {
		$order_id   = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
		$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$quantity   = isset( $_POST['receive_quantity'] ) ? wp_unslash( $_POST['receive_quantity'] ) : '';
		$request_id = isset( $_POST['receipt_request_id'] ) ? sanitize_text_field( wp_unslash( $_POST['receipt_request_id'] ) ) : '';
		check_admin_referer( 'lc_receive_purchase_order_' . $order_id . '_' . $product_id );
		$result = $this->receive_order_item( $order_id, $product_id, $quantity, $request_id );
		$this->redirect_admin( is_wp_error( $result ) ? 'error' : 'received', $order_id, is_wp_error( $result ) ? $result->get_error_code() : '' );
	}

	/**
	 * Traite l'annulation d'une commande.
	 *
	 * @return void
	 */
	public function handle_cancel() {
		$order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
		check_admin_referer( 'lc_cancel_purchase_order_' . $order_id );
		$result = $this->cancel_order( $order_id );
		$this->redirect_admin( is_wp_error( $result ) ? 'error' : 'cancelled', $order_id, is_wp_error( $result ) ? $result->get_error_code() : '' );
	}

	/**
	 * Redirige vers l'écran de commandes.
	 *
	 * @param string $notice Code de retour.
	 * @param int    $order_id Commande concernée.
	 * @param string $error_code Erreur métier.
	 * @return void
	 */
	private function redirect_admin( $notice, $order_id = 0, $error_code = '' ) {
		$args = array( 'page' => 'localcommerce-purchase-orders', 'po_notice' => sanitize_key( $notice ) );
		if ( $order_id ) {
			$args['order_id'] = absint( $order_id );
		}
		if ( $error_code ) {
			$args['po_error'] = sanitize_key( $error_code );
		}
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Récupère les produits modifiables du catalogue.
	 *
	 * @return WP_Post[]
	 */
	private function get_products() {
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
	 * Affiche une notification de retour.
	 *
	 * @return void
	 */
	private function render_notice() {
		$notice = isset( $_GET['po_notice'] ) && is_string( $_GET['po_notice'] ) ? sanitize_key( wp_unslash( $_GET['po_notice'] ) ) : '';
		$error  = isset( $_GET['po_error'] ) && is_string( $_GET['po_error'] ) ? sanitize_key( wp_unslash( $_GET['po_error'] ) ) : '';
		$messages = array(
			'created'   => array( 'success', __( 'La commande fournisseur a été créée en brouillon.', 'localcommerce-manager' ) ),
			'sent'      => array( 'success', __( 'La commande fournisseur est marquée comme envoyée.', 'localcommerce-manager' ) ),
			'received'  => array( 'success', __( 'La réception a été enregistrée et le stock actualisé.', 'localcommerce-manager' ) ),
			'cancelled' => array( 'success', __( 'La commande fournisseur a été annulée.', 'localcommerce-manager' ) ),
		);
		if ( isset( $messages[ $notice ] ) ) {
			printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $messages[ $notice ][0] ), esc_html( $messages[ $notice ][1] ) );
			return;
		}
		if ( 'error' === $notice ) {
			$error_messages = array(
				'po_items_required' => __( 'Ajoutez au moins un produit à la commande.', 'localcommerce-manager' ),
				'po_invalid_line' => __( 'Vérifiez les produits et les quantités de chaque ligne.', 'localcommerce-manager' ),
				'po_duplicate_product' => __( 'Un produit ne peut être présent qu’une fois dans une commande.', 'localcommerce-manager' ),
				'po_invalid_product' => __( 'Un des produits sélectionnés est indisponible.', 'localcommerce-manager' ),
				'po_invalid_cost' => __( 'Un prix d’achat est invalide.', 'localcommerce-manager' ),
				'po_invalid_supplier' => __( 'Le nom du fournisseur est obligatoire.', 'localcommerce-manager' ),
				'po_invalid_email' => __( 'L’adresse e-mail du fournisseur est invalide.', 'localcommerce-manager' ),
				'po_invalid_delivery_date' => __( 'La date de livraison prévue est invalide.', 'localcommerce-manager' ),
				'po_invalid_receipt' => __( 'La quantité reçue doit être un entier supérieur à zéro.', 'localcommerce-manager' ),
				'po_receipt_exceeds_order' => __( 'La quantité dépasse le reste à recevoir.', 'localcommerce-manager' ),
				'po_receipt_busy' => __( 'Une réception est déjà en cours pour cette commande.', 'localcommerce-manager' ),
				'po_duplicate_receipt' => __( 'Cette réception a déjà été enregistrée ; le stock n’a pas été modifié une seconde fois.', 'localcommerce-manager' ),
				'stock_not_tracked' => __( 'Le suivi du stock n’a pas pu être activé pour ce produit.', 'localcommerce-manager' ),
				'stock_busy' => __( 'Une opération de stock est en cours. Réessayez.', 'localcommerce-manager' ),
				'stock_overflow' => __( 'Le stock dépasserait la limite autorisée.', 'localcommerce-manager' ),
			);
			$message = isset( $error_messages[ $error ] ) ? $error_messages[ $error ] : __( 'L’opération n’a pas pu être effectuée. Vérifiez la commande et réessayez.', 'localcommerce-manager' );
			printf( '<div class="notice notice-error is-dismissible"><p>%s</p></div>', esc_html( $message ) );
		}
	}

	/**
	 * Affiche l'écran d'approvisionnement.
	 *
	 * @return void
	 */
	public function render_admin_page() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			wp_die( esc_html__( 'Vous ne disposez pas des droits nécessaires.', 'localcommerce-manager' ) );
		}

		$products = $this->get_products();
		$orders = get_posts(
			array(
				'post_type'              => 'lc_purchase_order',
				'post_status'            => 'private',
				'posts_per_page'         => 50,
				'orderby'                => 'date',
				'order'                  => 'DESC',
				'update_post_meta_cache' => true,
				'update_post_term_cache' => false,
			)
		);
		$status_labels = $this->get_status_labels();
		?>
		<div class="wrap lc-admin lc-purchase-orders">
			<header class="lc-page-header lc-po-header">
				<div>
					<p class="lc-eyebrow"><?php esc_html_e( 'ACHATS ET RÉAPPROVISIONNEMENT', 'localcommerce-manager' ); ?></p>
					<h1><?php esc_html_e( 'Commandes fournisseurs', 'localcommerce-manager' ); ?></h1>
					<p><?php esc_html_e( 'Préparez vos achats, suivez les quantités attendues et mettez à jour le stock à chaque réception.', 'localcommerce-manager' ); ?></p>
				</div>
				<a class="button button-primary" href="#lc-po-create"><?php esc_html_e( 'Nouvelle commande', 'localcommerce-manager' ); ?></a>
			</header>

			<?php $this->render_notice(); ?>

			<section class="lc-po-list" aria-labelledby="lc-po-list-title">
				<div class="lc-dashboard-section__heading">
					<h2 id="lc-po-list-title"><?php esc_html_e( 'Suivi des commandes', 'localcommerce-manager' ); ?></h2>
					<p><?php esc_html_e( 'Les réceptions partielles sont conservées et chaque quantité reçue crée un mouvement de stock.', 'localcommerce-manager' ); ?></p>
				</div>
				<?php if ( $orders ) : ?>
					<div class="lc-po-orders">
						<?php foreach ( $orders as $order ) : ?>
							<?php
							$order_id = absint( $order->ID );
							$reference = sprintf( 'LC-%06d', $order_id );
							$supplier = (string) get_post_meta( $order_id, '_lc_po_supplier_name', true );
							$email = (string) get_post_meta( $order_id, '_lc_po_supplier_email', true );
							$phone = (string) get_post_meta( $order_id, '_lc_po_supplier_phone', true );
							$delivery = (string) get_post_meta( $order_id, '_lc_po_expected_delivery', true );
							$note = (string) get_post_meta( $order_id, '_lc_po_note', true );
							$status = get_post_meta( $order_id, '_lc_po_status', true );
							$status = isset( $status_labels[ $status ] ) ? $status : 'draft';
							$items = get_post_meta( $order_id, '_lc_po_items', true );
							$items = is_array( $items ) ? $items : array();
							$total = (float) get_post_meta( $order_id, '_lc_po_total', true );
							$receipts = get_post_meta( $order_id, '_lc_po_receipts', true );
							$receipts = is_array( $receipts ) ? $receipts : array();
							?>
							<article class="lc-po-order" id="lc-po-order-<?php echo esc_attr( (string) $order_id ); ?>">
								<header class="lc-po-order__header">
									<div>
										<p class="lc-po-order__reference"><?php echo esc_html( $reference ); ?></p>
										<h3><?php echo esc_html( $supplier ); ?></h3>
										<p class="lc-po-order__contact">
											<?php if ( $email ) : ?><a href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a><?php endif; ?>
											<?php if ( $email && $phone ) : ?> · <?php endif; ?>
											<?php if ( $phone ) : ?><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ); ?>"><?php echo esc_html( $phone ); ?></a><?php endif; ?>
										</p>
									</div>
									<div class="lc-po-order__meta">
										<span class="lc-po-status lc-po-status--<?php echo esc_attr( $status ); ?>"><?php echo esc_html( $status_labels[ $status ] ); ?></span>
										<strong><?php echo esc_html( number_format_i18n( $total, 2 ) ); ?> €</strong>
										<?php if ( $delivery ) : ?><small><?php esc_html_e( 'Livraison prévue :', 'localcommerce-manager' ); ?> <?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $delivery ) ) ); ?></small><?php endif; ?>
									</div>
								</header>

								<div class="lc-po-order__lines">
									<?php foreach ( $items as $item ) : ?>
										<?php
										$product_id = absint( $item['product_id'] );
										$ordered = absint( $item['quantity'] );
										$received = absint( $item['received_quantity'] );
										$remaining = max( 0, $ordered - $received );
										?>
										<div class="lc-po-line-summary">
											<div class="lc-po-line-summary__details">
												<strong><?php echo esc_html( $item['product_name'] ); ?></strong>
												<span><?php echo esc_html( sprintf( __( '%1$s commandées · %2$s reçues · %3$s restantes', 'localcommerce-manager' ), number_format_i18n( $ordered ), number_format_i18n( $received ), number_format_i18n( $remaining ) ) ); ?></span>
												<small><?php echo esc_html( number_format_i18n( (float) $item['unit_cost'], 2 ) ); ?> € / unité</small>
											</div>
											<?php if ( in_array( $status, array( 'sent', 'partially_received' ), true ) && $remaining > 0 ) : ?>
												<form class="lc-po-receive-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
													<input type="hidden" name="action" value="lc_receive_purchase_order_item">
													<input type="hidden" name="order_id" value="<?php echo esc_attr( (string) $order_id ); ?>">
													<input type="hidden" name="product_id" value="<?php echo esc_attr( (string) $product_id ); ?>">
									<input type="hidden" name="receipt_request_id" value="<?php echo esc_attr( wp_generate_uuid4() ); ?>">
													<?php wp_nonce_field( 'lc_receive_purchase_order_' . $order_id . '_' . $product_id ); ?>
													<label>
														<span><?php esc_html_e( 'Quantité reçue', 'localcommerce-manager' ); ?></span>
														<input type="number" name="receive_quantity" min="1" max="<?php echo esc_attr( (string) $remaining ); ?>" step="1" value="<?php echo esc_attr( (string) $remaining ); ?>" required>
													</label>
													<button type="submit" class="button button-primary"><?php esc_html_e( 'Enregistrer la réception', 'localcommerce-manager' ); ?></button>
												</form>
											<?php endif; ?>
										</div>
									<?php endforeach; ?>
								</div>

								<?php if ( $note ) : ?><p class="lc-po-order__note"><?php echo esc_html( $note ); ?></p><?php endif; ?>

								<?php if ( $receipts ) : ?>
									<details class="lc-po-receipts">
										<summary><?php echo esc_html( sprintf( _n( '%s réception enregistrée', '%s réceptions enregistrées', count( $receipts ), 'localcommerce-manager' ), number_format_i18n( count( $receipts ) ) ) ); ?></summary>
										<ul>
											<?php foreach ( $receipts as $receipt ) : ?>
												<li><?php echo esc_html( sprintf( __( '%1$s — %2$s unité(s) — %3$s', 'localcommerce-manager' ), isset( $receipt['product_name'] ) ? $receipt['product_name'] : '', isset( $receipt['quantity'] ) ? number_format_i18n( absint( $receipt['quantity'] ) ) : '0', isset( $receipt['received_at'] ) ? $receipt['received_at'] : '' ) ); ?></li>
											<?php endforeach; ?>
										</ul>
									</details>
								<?php endif; ?>

								<footer class="lc-po-order__actions">
									<?php if ( 'draft' === $status ) : ?>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
											<input type="hidden" name="action" value="lc_send_purchase_order">
											<input type="hidden" name="order_id" value="<?php echo esc_attr( (string) $order_id ); ?>">
											<?php wp_nonce_field( 'lc_send_purchase_order_' . $order_id ); ?>
											<button type="submit" class="button button-primary"><?php esc_html_e( 'Marquer comme envoyée', 'localcommerce-manager' ); ?></button>
										</form>
									<?php endif; ?>
									<?php if ( in_array( $status, array( 'draft', 'sent' ), true ) ) : ?>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Annuler cette commande fournisseur ?', 'localcommerce-manager' ) ); ?>');">
											<input type="hidden" name="action" value="lc_cancel_purchase_order">
											<input type="hidden" name="order_id" value="<?php echo esc_attr( (string) $order_id ); ?>">
											<?php wp_nonce_field( 'lc_cancel_purchase_order_' . $order_id ); ?>
											<button type="submit" class="button"><?php esc_html_e( 'Annuler la commande', 'localcommerce-manager' ); ?></button>
										</form>
									<?php endif; ?>
								</footer>
							</article>
						<?php endforeach; ?>
					</div>
				<?php else : ?>
					<div class="lc-empty-state">
						<span class="dashicons dashicons-clipboard" aria-hidden="true"></span>
						<h3><?php esc_html_e( 'Aucune commande fournisseur', 'localcommerce-manager' ); ?></h3>
						<p><?php esc_html_e( 'Créez une commande pour préparer un réapprovisionnement et suivre les livraisons.', 'localcommerce-manager' ); ?></p>
						<a class="button button-primary" href="#lc-po-create"><?php esc_html_e( 'Créer la première commande', 'localcommerce-manager' ); ?></a>
					</div>
				<?php endif; ?>
			</section>

			<section class="lc-form-card lc-po-create" id="lc-po-create" aria-labelledby="lc-po-create-title">
				<h2 id="lc-po-create-title"><?php esc_html_e( 'Nouvelle commande fournisseur', 'localcommerce-manager' ); ?></h2>
				<p><?php esc_html_e( 'Les commandes sont enregistrées en brouillon. Marquez-les comme envoyées lorsque vous les transmettez au fournisseur.', 'localcommerce-manager' ); ?></p>
				<?php if ( $products ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="lc_create_purchase_order">
						<?php wp_nonce_field( 'lc_create_purchase_order', 'lc_purchase_order_nonce' ); ?>
						<div class="lc-po-supplier-grid">
							<p><label for="lc-po-supplier"><?php esc_html_e( 'Fournisseur', 'localcommerce-manager' ); ?></label><input id="lc-po-supplier" name="supplier_name" type="text" maxlength="150" required></p>
							<p><label for="lc-po-email"><?php esc_html_e( 'E-mail du fournisseur', 'localcommerce-manager' ); ?></label><input id="lc-po-email" name="supplier_email" type="email" maxlength="190"></p>
							<p><label for="lc-po-phone"><?php esc_html_e( 'Téléphone', 'localcommerce-manager' ); ?></label><input id="lc-po-phone" name="supplier_phone" type="tel" maxlength="60"></p>
							<p><label for="lc-po-delivery"><?php esc_html_e( 'Livraison prévue', 'localcommerce-manager' ); ?></label><input id="lc-po-delivery" name="expected_delivery" type="date"></p>
							<p class="lc-po-supplier-grid__wide"><label for="lc-po-note"><?php esc_html_e( 'Note ou référence fournisseur', 'localcommerce-manager' ); ?></label><textarea id="lc-po-note" name="note" rows="2" maxlength="1000"></textarea></p>
						</div>
						<h3><?php esc_html_e( 'Produits commandés', 'localcommerce-manager' ); ?></h3>
						<div class="lc-po-lines" id="lc-po-lines">
							<div class="lc-po-create-line">
								<p><label><?php esc_html_e( 'Produit', 'localcommerce-manager' ); ?>
									<select name="product_id[]" required>
										<option value=""><?php esc_html_e( 'Choisir un produit', 'localcommerce-manager' ); ?></option>
										<?php foreach ( $products as $product ) : ?>
											<option value="<?php echo esc_attr( (string) $product->ID ); ?>"><?php echo esc_html( get_the_title( $product ) ); ?></option>
										<?php endforeach; ?>
									</select>
								</label></p>
								<p><label><?php esc_html_e( 'Quantité', 'localcommerce-manager' ); ?><input type="number" name="quantity[]" min="1" max="1000000" step="1" value="1" required></label></p>
								<p><label><?php esc_html_e( 'Prix d’achat unitaire (€)', 'localcommerce-manager' ); ?><input type="number" name="unit_cost[]" min="0" max="1000000" step="0.01" value="0.00" required></label></p>
							</div>
						</div>
						<template id="lc-po-line-template">
							<div class="lc-po-create-line">
								<p><label><?php esc_html_e( 'Produit', 'localcommerce-manager' ); ?>
									<select name="product_id[]" required>
										<option value=""><?php esc_html_e( 'Choisir un produit', 'localcommerce-manager' ); ?></option>
										<?php foreach ( $products as $product ) : ?>
											<option value="<?php echo esc_attr( (string) $product->ID ); ?>"><?php echo esc_html( get_the_title( $product ) ); ?></option>
										<?php endforeach; ?>
									</select>
								</label></p>
								<p><label><?php esc_html_e( 'Quantité', 'localcommerce-manager' ); ?><input type="number" name="quantity[]" min="1" max="1000000" step="1" value="1" required></label></p>
								<p><label><?php esc_html_e( 'Prix d’achat unitaire (€)', 'localcommerce-manager' ); ?><input type="number" name="unit_cost[]" min="0" max="1000000" step="0.01" value="0.00" required></label></p>
								<button type="button" class="button lc-po-remove-line"><?php esc_html_e( 'Retirer cette ligne', 'localcommerce-manager' ); ?></button>
							</div>
						</template>
						<div class="lc-po-create-actions">
							<button type="button" class="button" id="lc-po-add-line"><?php esc_html_e( 'Ajouter un produit', 'localcommerce-manager' ); ?></button>
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Créer la commande', 'localcommerce-manager' ); ?></button>
						</div>
					</form>
				<?php else : ?>
					<div class="lc-empty-state">
						<h3><?php esc_html_e( 'Ajoutez d’abord un produit au catalogue', 'localcommerce-manager' ); ?></h3>
						<p><?php esc_html_e( 'Une commande fournisseur doit être liée à au moins un produit existant pour mettre à jour le stock à la réception.', 'localcommerce-manager' ); ?></p>
						<a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=lc_product' ) ); ?>"><?php esc_html_e( 'Ajouter un produit', 'localcommerce-manager' ); ?></a>
					</div>
				<?php endif; ?>
			</section>
		</div>
		<script>
		(function () {
			var container = document.getElementById('lc-po-lines');
			var template = document.getElementById('lc-po-line-template');
			var addButton = document.getElementById('lc-po-add-line');
			if (!container || !template || !addButton) return;

			addButton.addEventListener('click', function () {
				var fragment = template.content.cloneNode(true);
				container.appendChild(fragment);
			});

			container.addEventListener('click', function (event) {
				var removeButton = event.target.closest('.lc-po-remove-line');
				if (!removeButton) return;
				var lines = container.querySelectorAll('.lc-po-create-line');
				if (lines.length > 1) removeButton.closest('.lc-po-create-line').remove();
			});
		}());
		</script>
		<?php
	}
}
