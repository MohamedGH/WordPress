<?php
/**
 * Journal des ventes manuelles et synchronisation avec les stocks LocalCommerce.
 * Ce module n'encaisse aucun paiement et ne remplace pas une caisse.
 *
 * @package LocalCommerce_Manager
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class LocalCommerce_Sales {
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function init() {
		add_action( 'init', array( $this, 'register_sale_post_type' ), 20 );
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ), 40 );
		add_action( 'admin_post_lc_save_sale', array( $this, 'handle_save_sale' ) );
		add_action( 'admin_post_lc_cancel_sale', array( $this, 'handle_cancel_sale' ) );
		add_action( 'admin_post_lc_export_sales_csv', array( $this, 'export_sales_csv' ) );
	}

	public function register_sale_post_type() {
		register_post_type(
			'lc_sale',
			array(
				'labels' => array(
					'name' => __( 'Ventes', 'localcommerce-manager' ),
					'singular_name' => __( 'Vente', 'localcommerce-manager' ),
				),
				'public' => false,
				'publicly_queryable' => false,
				'exclude_from_search' => true,
				'show_ui' => false,
				'show_in_rest' => false,
				'supports' => array( 'title', 'author' ),
			)
		);
	}

	public function register_admin_menu() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			return;
		}
		add_submenu_page(
			'localcommerce-manager',
			__( 'Ventes et chiffre d’affaires', 'localcommerce-manager' ),
			__( 'Ventes', 'localcommerce-manager' ),
			'manage_localcommerce',
			'localcommerce-sales',
			array( $this, 'render_sales_page' )
		);
	}

	private function payment_methods() {
		return array(
			'cash' => __( 'Espèces', 'localcommerce-manager' ),
			'card' => __( 'Carte bancaire', 'localcommerce-manager' ),
			'transfer' => __( 'Virement', 'localcommerce-manager' ),
			'other' => __( 'Autre', 'localcommerce-manager' ),
		);
	}

	private function stock_status_labels() {
		return array(
			'deducted' => __( 'Retiré du stock', 'localcommerce-manager' ),
			'untracked' => __( 'Stock non suivi', 'localcommerce-manager' ),
			'insufficient' => __( 'Stock insuffisant', 'localcommerce-manager' ),
			'failed' => __( 'Retrait non effectué', 'localcommerce-manager' ),
		);
	}

	private function period_bounds( $period ) {
		$now = current_datetime();
		$start = '';
		$end = '';
		switch ( $period ) {
			case 'month':
				$start = $now->format( 'Y-m-01' );
				$end = $now->format( 'Y-m-t' );
				break;
			case 'previous_month':
				$previous = $now->modify( 'first day of previous month' );
				$start = $previous->format( 'Y-m-01' );
				$end = $previous->format( 'Y-m-t' );
				break;
			case 'year':
				$start = $now->format( 'Y-01-01' );
				$end = $now->format( 'Y-12-31' );
				break;
		}
		return array( $start, $end );
	}

	private function sales_query_args( $period ) {
		$args = array(
			'post_type' => 'lc_sale',
			'post_status' => 'private',
			'posts_per_page' => -1,
			'orderby' => 'date',
			'order' => 'DESC',
			'update_post_meta_cache' => true,
			'update_post_term_cache' => false,
		);
		list( $start, $end ) = $this->period_bounds( $period );
		if ( $start && $end ) {
			$args['meta_query'] = array(
				array(
					'key' => '_lc_sale_date',
					'value' => array( $start, $end ),
					'compare' => 'BETWEEN',
					'type' => 'DATE',
				),
			);
		}
		return $args;
	}

	/**
	 * Acquiert un verrou atomique pour une opération de vente.
	 *
	 * @param string $key Clé logique.
	 * @param int    $ttl Durée avant récupération d'un verrou abandonné.
	 * @return array|false
	 */
	private function acquire_sale_lock( $key, $ttl = 180 ) {
		global $wpdb;

		$option_name = '_lc_sales_lock_' . sanitize_key( $key );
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

			if ( 0 >= $created_at || time() - $created_at >= absint( $ttl ) ) {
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
	 * Libère uniquement le verrou détenu par la requête courante.
	 *
	 * @param array $lock Verrou acquis.
	 * @return void
	 */
	private function release_sale_lock( $lock ) {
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
	 * Enregistre une vente sans accepter de total envoyé par le navigateur.
	 * Le même identifiant de formulaire ne peut créer qu'une vente.
	 */
	public function record_sale( $product_id, $quantity_raw, $unit_price_raw, $sale_date, $payment_method, $note, $request_id ) {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			return new WP_Error( 'sale_forbidden', __( 'Vous ne pouvez pas enregistrer de vente.', 'localcommerce-manager' ) );
		}
		$product_id = absint( $product_id );
		$product = get_post( $product_id );
		if ( ! $product || 'lc_product' !== $product->post_type || ! current_user_can( 'edit_post', $product_id ) ) {
			return new WP_Error( 'sale_invalid_product', __( 'Sélectionnez un produit du catalogue que vous pouvez modifier.', 'localcommerce-manager' ) );
		}
		if ( ! is_string( $quantity_raw ) && ! is_int( $quantity_raw ) ) {
			return new WP_Error( 'sale_invalid_quantity', __( 'La quantité doit être un entier positif.', 'localcommerce-manager' ) );
		}
		$quantity_raw = (string) $quantity_raw;
		if ( ! preg_match( '/^[1-9][0-9]{0,6}$/', $quantity_raw ) || 1000000 < (int) $quantity_raw ) {
			return new WP_Error( 'sale_invalid_quantity', __( 'La quantité doit être comprise entre 1 et 1 000 000.', 'localcommerce-manager' ) );
		}
		$quantity = (int) $quantity_raw;

		if ( ! is_string( $unit_price_raw ) && ! is_int( $unit_price_raw ) && ! is_float( $unit_price_raw ) ) {
			return new WP_Error( 'sale_invalid_price', __( 'Le prix unitaire est invalide.', 'localcommerce-manager' ) );
		}
		$price_string = str_replace( ',', '.', (string) $unit_price_raw );
		if ( ! preg_match( '/^(?:0|[1-9][0-9]{0,6})(?:\.[0-9]{1,2})?$/', $price_string ) ) {
			return new WP_Error( 'sale_invalid_price', __( 'Le prix doit avoir deux décimales au maximum.', 'localcommerce-manager' ) );
		}
		$unit_price = round( (float) $price_string, 2 );
		if ( ! is_finite( $unit_price ) || 1000000 < $unit_price ) {
			return new WP_Error( 'sale_invalid_price', __( 'Le prix dépasse la limite autorisée.', 'localcommerce-manager' ) );
		}

		if ( ! is_string( $sale_date ) ) {
			return new WP_Error( 'sale_invalid_date', __( 'La date de vente est invalide.', 'localcommerce-manager' ) );
		}
		$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $sale_date, wp_timezone() );
		$date_errors = DateTimeImmutable::getLastErrors();
		if ( ! $date || ( is_array( $date_errors ) && ( $date_errors['warning_count'] || $date_errors['error_count'] ) ) || $date->format( 'Y-m-d' ) !== $sale_date ) {
			return new WP_Error( 'sale_invalid_date', __( 'La date de vente doit être une date valide.', 'localcommerce-manager' ) );
		}
		$payments = $this->payment_methods();
		$payment_method = sanitize_key( $payment_method );
		if ( ! isset( $payments[ $payment_method ] ) ) {
			return new WP_Error( 'sale_invalid_payment', __( 'Le mode de règlement est invalide.', 'localcommerce-manager' ) );
		}
		$request_id = strtolower( sanitize_text_field( $request_id ) );
		if ( ! preg_match( '/^[a-f0-9-]{36}$/', $request_id ) ) {
			return new WP_Error( 'sale_invalid_request', __( 'Le formulaire a expiré. Rechargez la page et réessayez.', 'localcommerce-manager' ) );
		}
		$note = is_string( $note ) ? sanitize_textarea_field( $note ) : '';
		$note = function_exists( 'mb_substr' ) ? mb_substr( $note, 0, 500 ) : substr( $note, 0, 500 );

		$lock = $this->acquire_sale_lock( 'request_' . md5( $request_id ), 180 );
		if ( false === $lock ) {
			return new WP_Error( 'sale_request_busy', __( 'Cette vente est déjà en cours d’enregistrement.', 'localcommerce-manager' ) );
		}

		try {
			// La recherche du doublon doit se faire sous le verrou. Deux requêtes
			// simultanées peuvent toutes deux ne rien trouver avant l'acquisition.
			$existing = get_posts(
				array(
					'post_type'      => 'lc_sale',
					'post_status'    => 'private',
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'meta_key'       => '_lc_sale_request_id',
					'meta_value'     => $request_id,
					'no_found_rows'  => true,
				)
			);
			if ( $existing ) {
				$existing_id = absint( $existing[0] );
				return array(
					'sale_id'      => $existing_id,
					'stock_status' => (string) get_post_meta( $existing_id, '_lc_sale_stock_status', true ),
					'duplicate'    => true,
				);
			}

			$sale_id = wp_insert_post(
				array(
					'post_type'   => 'lc_sale',
					'post_status' => 'private',
					'post_title'  => sprintf( __( 'Vente — %1$s — %2$s', 'localcommerce-manager' ), get_the_title( $product ), $sale_date ),
					'post_author' => get_current_user_id(),
				),
				true
			);
			if ( is_wp_error( $sale_id ) || ! $sale_id ) {
				return is_wp_error( $sale_id ) ? $sale_id : new WP_Error( 'sale_save_failed', __( 'La vente n’a pas pu être enregistrée.', 'localcommerce-manager' ) );
			}

			update_post_meta( $sale_id, '_lc_sale_request_id', $request_id );
			update_post_meta( $sale_id, '_lc_sale_product_id', $product_id );
			update_post_meta( $sale_id, '_lc_sale_product_name', sanitize_text_field( get_the_title( $product ) ) );
			update_post_meta( $sale_id, '_lc_sale_quantity', $quantity );
			update_post_meta( $sale_id, '_lc_sale_unit_price', number_format( $unit_price, 2, '.', '' ) );
			update_post_meta( $sale_id, '_lc_sale_total', number_format( round( $quantity * $unit_price, 2 ), 2, '.', '' ) );
			update_post_meta( $sale_id, '_lc_sale_date', $sale_date );
			update_post_meta( $sale_id, '_lc_sale_payment_method', $payment_method );
			update_post_meta( $sale_id, '_lc_sale_note', $note );
			update_post_meta( $sale_id, '_lc_sale_status', 'active' );

			$threshold = absint( get_post_meta( $product_id, '_lc_stock_alert_threshold', true ) );
			$result    = LocalCommerce_Stock::instance()->apply_stock_operation(
				$product_id,
				'sale',
				(string) $quantity,
				(string) $threshold,
				sprintf( __( 'Vente enregistrée #%d', 'localcommerce-manager' ), $sale_id )
			);
			if ( is_wp_error( $result ) ) {
				$error        = $result->get_error_code();
				$stock_status = 'stock_not_tracked' === $error ? 'untracked' : ( 'stock_shortage' === $error ? 'insufficient' : 'failed' );
			} else {
				$stock_status = 'deducted';
				update_post_meta( $sale_id, '_lc_sale_stock_movement_id', absint( $result['movement_id'] ) );
			}
			update_post_meta( $sale_id, '_lc_sale_stock_status', $stock_status );

			return array(
				'sale_id'      => absint( $sale_id ),
				'stock_status' => $stock_status,
				'duplicate'    => false,
			);
		} finally {
			$this->release_sale_lock( $lock );
		}
	}
	public function cancel_sale_record( $sale_id ) {
		$sale_id = absint( $sale_id );
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			return new WP_Error( 'sale_forbidden', __( 'Vous ne pouvez pas annuler cette vente.', 'localcommerce-manager' ) );
		}

		$lock = $this->acquire_sale_lock( 'cancel_' . $sale_id, 180 );
		if ( false === $lock ) {
			return new WP_Error( 'sale_cancel_busy', __( 'Cette vente est déjà en cours d’annulation.', 'localcommerce-manager' ) );
		}

		try {
			$sale = get_post( $sale_id );
			if ( ! $sale || 'lc_sale' !== $sale->post_type || 'private' !== $sale->post_status ) {
				return new WP_Error( 'sale_not_found', __( 'Vente introuvable.', 'localcommerce-manager' ) );
			}
			if ( 'cancelled' === get_post_meta( $sale_id, '_lc_sale_status', true ) ) {
				return true;
			}

			if ( 'deducted' === get_post_meta( $sale_id, '_lc_sale_stock_status', true ) ) {
				$product_id  = absint( get_post_meta( $sale_id, '_lc_sale_product_id', true ) );
				$movement_id = absint( get_post_meta( $sale_id, '_lc_sale_stock_movement_id', true ) );
				$movement    = get_post( $movement_id );
				$quantity    = absint( get_post_meta( $sale_id, '_lc_sale_quantity', true ) );

				if (
					! $product_id
					|| ! $movement
					|| 'lc_stock_movement' !== $movement->post_type
					|| 'sale' !== get_post_meta( $movement_id, '_lc_stock_movement_type', true )
					|| $product_id !== absint( get_post_meta( $movement_id, '_lc_stock_movement_product_id', true ) )
					|| 0 >= $quantity
					|| $quantity !== absint( get_post_meta( $movement_id, '_lc_stock_movement_quantity', true ) )
					|| -$quantity !== (int) get_post_meta( $movement_id, '_lc_stock_movement_delta', true )
				) {
					return new WP_Error( 'sale_stock_history_missing', __( 'Le mouvement de stock d’origine est introuvable ou incohérent. La vente reste active.', 'localcommerce-manager' ) );
				}

				$threshold = absint( get_post_meta( $product_id, '_lc_stock_alert_threshold', true ) );
				$result    = LocalCommerce_Stock::instance()->apply_stock_operation(
					$product_id,
					'sale_reversal',
					(string) $quantity,
					(string) $threshold,
					sprintf( __( 'Annulation de la vente #%d', 'localcommerce-manager' ), $sale_id )
				);
				if ( is_wp_error( $result ) ) {
					return new WP_Error( 'sale_stock_reversal_failed', $result->get_error_message() );
				}
				update_post_meta( $sale_id, '_lc_sale_stock_reversal_movement_id', absint( $result['movement_id'] ) );
			}

			update_post_meta( $sale_id, '_lc_sale_status', 'cancelled' );
			update_post_meta( $sale_id, '_lc_sale_cancelled_at', current_time( 'mysql' ) );
			update_post_meta( $sale_id, '_lc_sale_cancelled_by', get_current_user_id() );
			return true;
		} finally {
			$this->release_sale_lock( $lock );
		}
	}

	public function handle_save_sale() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			wp_die( esc_html__( 'Action non autorisée.', 'localcommerce-manager' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'lc_save_sale', 'lc_sale_nonce' );
		$product_id = isset( $_POST['product_id'] ) && is_scalar( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$quantity = isset( $_POST['quantity'] ) && is_scalar( $_POST['quantity'] ) ? wp_unslash( $_POST['quantity'] ) : null;
		$price = isset( $_POST['unit_price'] ) && is_scalar( $_POST['unit_price'] ) ? wp_unslash( $_POST['unit_price'] ) : null;
		$date = isset( $_POST['sale_date'] ) && is_string( $_POST['sale_date'] ) ? sanitize_text_field( wp_unslash( $_POST['sale_date'] ) ) : '';
		$payment = isset( $_POST['payment_method'] ) && is_string( $_POST['payment_method'] ) ? sanitize_key( wp_unslash( $_POST['payment_method'] ) ) : '';
		$note = isset( $_POST['note'] ) && is_string( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '';
		$request_id = isset( $_POST['sale_request_id'] ) && is_string( $_POST['sale_request_id'] ) ? sanitize_text_field( wp_unslash( $_POST['sale_request_id'] ) ) : '';
		$result = $this->record_sale( $product_id, $quantity, $price, $date, $payment, $note, $request_id );
		if ( is_wp_error( $result ) ) {
			$status = 'sale_request_busy' === $result->get_error_code() ? 'busy' : 'invalid';
			wp_safe_redirect( add_query_arg( array( 'page' => 'localcommerce-sales', 'sale_status' => $status ), admin_url( 'admin.php' ) ) );
			exit;
		}
		wp_safe_redirect(
			add_query_arg(
				array(
					'page' => 'localcommerce-sales',
					'sale_status' => 'saved',
					'stock_status' => sanitize_key( $result['stock_status'] ),
					'duplicate' => $result['duplicate'] ? '1' : '0',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	public function handle_cancel_sale() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			wp_die( esc_html__( 'Action non autorisée.', 'localcommerce-manager' ), '', array( 'response' => 403 ) );
		}
		$sale_id = isset( $_GET['sale_id'] ) ? absint( $_GET['sale_id'] ) : 0;
		check_admin_referer( 'lc_cancel_sale_' . $sale_id );
		$result = $this->cancel_sale_record( $sale_id );
		wp_safe_redirect(
			add_query_arg(
				array(
					'page' => 'localcommerce-sales',
					'sale_cancelled' => is_wp_error( $result ) ? '0' : '1',
					'cancel_error' => is_wp_error( $result ) ? '1' : '0',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	private function sanitize_csv_cell( $value ) {
		if ( ! is_scalar( $value ) && null !== $value ) {
			return '';
		}
		$value = (string) $value;
		if ( preg_match( '/^[\x00-\x20]*[=+\-@]/u', $value ) ) {
			$value = "'" . $value;
		}
		return $value;
	}

	private function sale_export_row( $sale ) {
		if ( ! $sale instanceof WP_Post || 'lc_sale' !== $sale->post_type || 'cancelled' === get_post_meta( $sale->ID, '_lc_sale_status', true ) ) {
			return array();
		}
		$payments = $this->payment_methods();
		$payment = get_post_meta( $sale->ID, '_lc_sale_payment_method', true );
		$author = get_userdata( absint( $sale->post_author ) );
		$row = array(
			absint( $sale->ID ),
			(string) get_post_meta( $sale->ID, '_lc_sale_date', true ),
			(string) get_post_meta( $sale->ID, '_lc_sale_product_name', true ),
			absint( get_post_meta( $sale->ID, '_lc_sale_quantity', true ) ),
			(string) get_post_meta( $sale->ID, '_lc_sale_unit_price', true ),
			(string) get_post_meta( $sale->ID, '_lc_sale_total', true ),
			isset( $payments[ $payment ] ) ? $payments[ $payment ] : $payment,
			(string) get_post_meta( $sale->ID, '_lc_sale_stock_status', true ),
			$author ? $author->display_name : '',
			(string) get_post_meta( $sale->ID, '_lc_sale_note', true ),
		);
		return array_map( array( $this, 'sanitize_csv_cell' ), $row );
	}

	public function export_sales_csv() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			wp_die( esc_html__( 'Vous ne pouvez pas exporter les ventes.', 'localcommerce-manager' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'lc_export_sales_csv' );
		$period = isset( $_GET['period'] ) && is_string( $_GET['period'] ) ? sanitize_key( wp_unslash( $_GET['period'] ) ) : 'all';
		if ( ! in_array( $period, array( 'all', 'month', 'previous_month', 'year' ), true ) ) {
			$period = 'all';
		}
		if ( headers_sent() ) {
			wp_die( esc_html__( 'Le téléchargement CSV ne peut pas commencer car des données ont déjà été envoyées.', 'localcommerce-manager' ) );
		}
		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="localcommerce-ventes-' . current_datetime()->format( 'Y-m-d-His' ) . '.csv"' );
		header( 'X-Content-Type-Options: nosniff' );
		$output = fopen( 'php://output', 'w' );
		if ( false === $output ) {
			wp_die( esc_html__( 'Impossible de générer le fichier CSV.', 'localcommerce-manager' ) );
		}
		fwrite( $output, "\xEF\xBB\xBF" );
		fputcsv( $output, array( 'ID', 'Date', 'Produit', 'Quantité', 'Prix unitaire', 'Total', 'Règlement déclaré', 'État du stock', 'Auteur', 'Commentaire' ), ';', '"', '' );
		$args = $this->sales_query_args( $period );
		$args['posts_per_page'] = 200;
		$args['paged'] = 1;
		$args['no_found_rows'] = false;
		$query = new WP_Query( $args );
		while ( $query->have_posts() ) {
			foreach ( $query->posts as $sale ) {
				$row = $this->sale_export_row( $sale );
				if ( $row ) {
					fputcsv( $output, $row, ';', '"', '' );
				}
			}
			$max_pages = absint( $query->max_num_pages );
			++$args['paged'];
			if ( $args['paged'] > $max_pages ) {
				break;
			}
			$query = new WP_Query( $args );
		}
		wp_reset_postdata();
		fclose( $output );
		exit;
	}

	public function render_sales_page() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			wp_die( esc_html__( 'Vous ne pouvez pas consulter les ventes.', 'localcommerce-manager' ), '', array( 'response' => 403 ) );
		}
		$period = isset( $_GET['period'] ) && is_string( $_GET['period'] ) ? sanitize_key( wp_unslash( $_GET['period'] ) ) : 'all';
		if ( ! in_array( $period, array( 'all', 'month', 'previous_month', 'year' ), true ) ) {
			$period = 'all';
		}
		$products = get_posts(
			array(
				'post_type' => 'lc_product',
				'post_status' => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => -1,
				'orderby' => 'title',
				'order' => 'ASC',
				'perm' => 'editable',
				'update_post_meta_cache' => true,
				'update_post_term_cache' => false,
			)
		);
		$sales = get_posts( $this->sales_query_args( $period ) );
		$total_revenue = 0;
		$total_quantity = 0;
		$active_count = 0;
		foreach ( $sales as $sale ) {
			if ( 'cancelled' === get_post_meta( $sale->ID, '_lc_sale_status', true ) ) {
				continue;
			}
			++$active_count;
			$total_revenue += (float) get_post_meta( $sale->ID, '_lc_sale_total', true );
			$total_quantity += absint( get_post_meta( $sale->ID, '_lc_sale_quantity', true ) );
		}
		$payments = $this->payment_methods();
		$stock_labels = $this->stock_status_labels();
		$export_url = wp_nonce_url(
			add_query_arg( array( 'action' => 'lc_export_sales_csv', 'period' => $period ), admin_url( 'admin-post.php' ) ),
			'lc_export_sales_csv'
		);
		?>
		<div class="wrap lc-admin lc-sales-admin">
			<header class="lc-page-header">
				<div>
					<p class="lc-eyebrow"><?php esc_html_e( 'PILOTAGE DU COMMERCE', 'localcommerce-manager' ); ?></p>
					<h1><?php esc_html_e( 'Ventes et chiffre d’affaires', 'localcommerce-manager' ); ?></h1>
					<p><?php esc_html_e( 'Enregistrez les ventes réalisées en magasin. Si le suivi du produit est activé, le stock est diminué et le mouvement est historisé.', 'localcommerce-manager' ); ?></p>
				</div>
				<div class="lc-page-header__actions"><a class="button button-primary" href="<?php echo esc_url( $export_url ); ?>"><?php esc_html_e( 'Exporter les ventes CSV', 'localcommerce-manager' ); ?></a></div>
			</header>

			<?php if ( isset( $_GET['sale_status'] ) && is_string( $_GET['sale_status'] ) && 'saved' === sanitize_key( wp_unslash( $_GET['sale_status'] ) ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'La vente a été enregistrée.', 'localcommerce-manager' ); ?></p></div>
				<?php $stock_status = isset( $_GET['stock_status'] ) && is_string( $_GET['stock_status'] ) ? sanitize_key( wp_unslash( $_GET['stock_status'] ) ) : ''; ?>
				<?php if ( 'deducted' === $stock_status ) : ?><div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'La quantité vendue a été retirée du stock.', 'localcommerce-manager' ); ?></p></div>
				<?php elseif ( 'insufficient' === $stock_status ) : ?><div class="notice notice-warning is-dismissible"><p><?php esc_html_e( 'La vente est enregistrée, mais le stock était insuffisant : aucune quantité n’a été retirée.', 'localcommerce-manager' ); ?></p></div>
				<?php elseif ( 'untracked' === $stock_status ) : ?><div class="notice notice-info is-dismissible"><p><?php esc_html_e( 'La vente est enregistrée, mais le suivi du stock n’est pas activé.', 'localcommerce-manager' ); ?></p></div>
				<?php elseif ( 'failed' === $stock_status ) : ?><div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'La vente est enregistrée, mais le mouvement de stock a échoué.', 'localcommerce-manager' ); ?></p></div><?php endif; ?>
				<?php if ( isset( $_GET['duplicate'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['duplicate'] ) ) ) : ?><div class="notice notice-info is-dismissible"><p><?php esc_html_e( 'Cette requête avait déjà été traitée : aucune deuxième vente ni déduction supplémentaire n’a été créée.', 'localcommerce-manager' ); ?></p></div><?php endif; ?>
			<?php elseif ( isset( $_GET['sale_status'] ) && is_string( $_GET['sale_status'] ) && 'invalid' === sanitize_key( wp_unslash( $_GET['sale_status'] ) ) ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'Vente non enregistrée : vérifiez le produit, la date, la quantité, le prix et le règlement.', 'localcommerce-manager' ); ?></p></div>
			<?php elseif ( isset( $_GET['sale_status'] ) && is_string( $_GET['sale_status'] ) && 'busy' === sanitize_key( wp_unslash( $_GET['sale_status'] ) ) ) : ?>
				<div class="notice notice-warning is-dismissible"><p><?php esc_html_e( 'Cette vente est déjà en cours d’enregistrement. Rechargez la page si nécessaire.', 'localcommerce-manager' ); ?></p></div>
			<?php endif; ?>
			<?php if ( isset( $_GET['sale_cancelled'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['sale_cancelled'] ) ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'La vente a été annulée et conservée dans l’historique. Le stock a été réintégré si un mouvement avait été appliqué.', 'localcommerce-manager' ); ?></p></div>
			<?php elseif ( isset( $_GET['cancel_error'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['cancel_error'] ) ) ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'La vente n’a pas pu être annulée. Vérifiez son mouvement de stock et réessayez.', 'localcommerce-manager' ); ?></p></div>
			<?php endif; ?>

			<form class="lc-loss-filter" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
				<input type="hidden" name="page" value="localcommerce-sales">
				<label for="lc-sales-period"><?php esc_html_e( 'Période à analyser', 'localcommerce-manager' ); ?></label>
				<select id="lc-sales-period" name="period">
					<option value="all" <?php selected( $period, 'all' ); ?>><?php esc_html_e( 'Toute la période', 'localcommerce-manager' ); ?></option>
					<option value="month" <?php selected( $period, 'month' ); ?>><?php esc_html_e( 'Mois en cours', 'localcommerce-manager' ); ?></option>
					<option value="previous_month" <?php selected( $period, 'previous_month' ); ?>><?php esc_html_e( 'Mois précédent', 'localcommerce-manager' ); ?></option>
					<option value="year" <?php selected( $period, 'year' ); ?>><?php esc_html_e( 'Année en cours', 'localcommerce-manager' ); ?></option>
				</select>
				<button class="button" type="submit"><?php esc_html_e( 'Appliquer', 'localcommerce-manager' ); ?></button>
			</form>

			<div class="lc-stats">
				<div class="lc-stat"><span><?php esc_html_e( 'Chiffre d’affaires déclaré', 'localcommerce-manager' ); ?></span><strong><?php echo esc_html( number_format_i18n( $total_revenue, 2 ) ); ?> €</strong></div>
				<div class="lc-stat"><span><?php esc_html_e( 'Quantités vendues', 'localcommerce-manager' ); ?></span><strong><?php echo esc_html( number_format_i18n( $total_quantity ) ); ?></strong></div>
				<div class="lc-stat"><span><?php esc_html_e( 'Ventes actives', 'localcommerce-manager' ); ?></span><strong><?php echo esc_html( number_format_i18n( $active_count ) ); ?></strong></div>
			</div>

			<section class="lc-form-card lc-loss-form-card lc-sale-form-card">
				<h2><?php esc_html_e( 'Enregistrer une vente', 'localcommerce-manager' ); ?></h2>
				<p><?php esc_html_e( 'Saisissez une vente effectuée en magasin. Ce journal ne traite pas les paiements et ne remplace pas une caisse.', 'localcommerce-manager' ); ?></p>
				<?php if ( $products ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="lc_save_sale">
						<?php wp_nonce_field( 'lc_save_sale', 'lc_sale_nonce' ); ?>
						<input type="hidden" name="sale_request_id" value="<?php echo esc_attr( wp_generate_uuid4() ); ?>">
						<div class="lc-form-grid">
							<p><label for="lc-sale-product"><?php esc_html_e( 'Produit', 'localcommerce-manager' ); ?></label>
								<select class="regular-text" id="lc-sale-product" name="product_id" required>
									<?php foreach ( $products as $product ) : ?>
										<option value="<?php echo esc_attr( (string) $product->ID ); ?>" data-price="<?php echo esc_attr( number_format( max( 0, (float) get_post_meta( $product->ID, '_lc_product_price', true ) ), 2, '.', '' ) ); ?>"><?php echo esc_html( get_the_title( $product ) ); ?></option>
									<?php endforeach; ?>
								</select>
							</p>
							<p><label for="lc-sale-quantity"><?php esc_html_e( 'Quantité vendue', 'localcommerce-manager' ); ?></label><input id="lc-sale-quantity" name="quantity" type="number" min="1" max="1000000" step="1" value="1" required></p>
							<p><label for="lc-sale-unit-price"><?php esc_html_e( 'Prix unitaire encaissé (€)', 'localcommerce-manager' ); ?></label><input id="lc-sale-unit-price" name="unit_price" type="number" min="0" max="1000000" step="0.01" value="<?php echo esc_attr( isset( $products[0] ) ? number_format( max( 0, (float) get_post_meta( $products[0]->ID, '_lc_product_price', true ) ), 2, '.', '' ) : '0.00' ); ?>" required></p>
							<p><label for="lc-sale-date"><?php esc_html_e( 'Date de vente', 'localcommerce-manager' ); ?></label><input id="lc-sale-date" name="sale_date" type="date" value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" required></p>
							<p><label for="lc-sale-payment"><?php esc_html_e( 'Règlement déclaré', 'localcommerce-manager' ); ?></label>
								<select id="lc-sale-payment" name="payment_method">
									<?php foreach ( $payments as $method => $label ) : ?><option value="<?php echo esc_attr( $method ); ?>"><?php echo esc_html( $label ); ?></option><?php endforeach; ?>
								</select>
							</p>
							<p><label for="lc-sale-note"><?php esc_html_e( 'Commentaire (facultatif)', 'localcommerce-manager' ); ?></label><textarea id="lc-sale-note" name="note" rows="2" maxlength="500"></textarea></p>
						</div>
						<div class="lc-sale-estimate" role="status" aria-live="polite" aria-atomic="true">
							<span><?php esc_html_e( 'Montant total estimé', 'localcommerce-manager' ); ?></span>
							<strong id="lc-sale-estimated-total"><?php echo esc_html( number_format_i18n( isset( $products[0] ) ? max( 0, (float) get_post_meta( $products[0]->ID, '_lc_product_price', true ) ) : 0, 2 ) ); ?> €</strong>
							<small><?php esc_html_e( 'Calcul indicatif : quantité × prix unitaire. Vous pouvez ajuster le prix avant l’enregistrement.', 'localcommerce-manager' ); ?></small>
						</div>
						<?php submit_button( __( 'Enregistrer la vente', 'localcommerce-manager' ) ); ?>
					</form>
					<script>
					(function () {
						var product = document.getElementById('lc-sale-product');
						var quantity = document.getElementById('lc-sale-quantity');
						var price = document.getElementById('lc-sale-unit-price');
						var estimate = document.getElementById('lc-sale-estimated-total');
						if (!product || !quantity || !price || !estimate) return;

						var currency = new Intl.NumberFormat('fr-FR', {
							style: 'currency',
							currency: 'EUR'
						});

						function updateEstimate() {
							var quantityValue = Number(quantity.value);
							var priceValue = Number(price.value);
							var total = quantityValue * priceValue;

							if (!Number.isFinite(total) || quantityValue < 0 || priceValue < 0) {
								estimate.textContent = '—';
								return;
							}

							estimate.textContent = currency.format(total);
						}

						product.addEventListener('change', function () {
							var option = product.options[product.selectedIndex];
							if (option && option.dataset.price !== undefined) {
								price.value = option.dataset.price;
							}
							updateEstimate();
						});
						quantity.addEventListener('input', updateEstimate);
						price.addEventListener('input', updateEstimate);
						updateEstimate();
					}());
					</script>
				<?php else : ?>
					<div class="lc-empty-state">
						<span class="dashicons dashicons-products" aria-hidden="true"></span>
						<h3><?php esc_html_e( 'Votre catalogue est encore vide', 'localcommerce-manager' ); ?></h3>
						<p><?php esc_html_e( 'Ajoutez un premier produit pour pouvoir enregistrer vos ventes.', 'localcommerce-manager' ); ?></p>
						<?php if ( current_user_can( 'edit_lc_products' ) ) : ?>
							<a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=lc_product' ) ); ?>"><?php esc_html_e( 'Ajouter un produit', 'localcommerce-manager' ); ?></a>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</section>

			<section class="lc-loss-history">
				<h2><?php esc_html_e( 'Historique des ventes', 'localcommerce-manager' ); ?></h2>
				<div class="lc-table-wrap">
					<table class="widefat striped lc-sales-table">
						<thead><tr>
							<th><?php esc_html_e( 'Date', 'localcommerce-manager' ); ?></th>
							<th><?php esc_html_e( 'Produit', 'localcommerce-manager' ); ?></th>
							<th><?php esc_html_e( 'Quantité', 'localcommerce-manager' ); ?></th>
							<th><?php esc_html_e( 'Prix unitaire', 'localcommerce-manager' ); ?></th>
							<th><?php esc_html_e( 'Total', 'localcommerce-manager' ); ?></th>
							<th><?php esc_html_e( 'Règlement', 'localcommerce-manager' ); ?></th>
							<th><?php esc_html_e( 'Stock', 'localcommerce-manager' ); ?></th>
							<th><?php esc_html_e( 'État', 'localcommerce-manager' ); ?></th>
							<th><?php esc_html_e( 'Action', 'localcommerce-manager' ); ?></th>
						</tr></thead>
						<tbody>
						<?php if ( $sales ) : foreach ( $sales as $sale ) : ?>
							<?php
							$sale_status = get_post_meta( $sale->ID, '_lc_sale_status', true );
							$payment = get_post_meta( $sale->ID, '_lc_sale_payment_method', true );
							$stock_status = get_post_meta( $sale->ID, '_lc_sale_stock_status', true );
							$cancel_url = wp_nonce_url( add_query_arg( array( 'action' => 'lc_cancel_sale', 'sale_id' => $sale->ID ), admin_url( 'admin-post.php' ) ), 'lc_cancel_sale_' . $sale->ID );
							?>
							<tr>
								<td data-label="<?php esc_attr_e( 'Date', 'localcommerce-manager' ); ?>"><?php echo esc_html( get_post_meta( $sale->ID, '_lc_sale_date', true ) ); ?></td>
								<td data-label="<?php esc_attr_e( 'Produit', 'localcommerce-manager' ); ?>"><?php echo esc_html( (string) get_post_meta( $sale->ID, '_lc_sale_product_name', true ) ); ?></td>
								<td data-label="<?php esc_attr_e( 'Quantité', 'localcommerce-manager' ); ?>"><?php echo esc_html( number_format_i18n( absint( get_post_meta( $sale->ID, '_lc_sale_quantity', true ) ) ) ); ?></td>
								<td data-label="<?php esc_attr_e( 'Prix unitaire', 'localcommerce-manager' ); ?>"><?php echo esc_html( number_format_i18n( (float) get_post_meta( $sale->ID, '_lc_sale_unit_price', true ), 2 ) ); ?> €</td>
								<td data-label="<?php esc_attr_e( 'Total', 'localcommerce-manager' ); ?>"><?php echo esc_html( number_format_i18n( (float) get_post_meta( $sale->ID, '_lc_sale_total', true ), 2 ) ); ?> €</td>
								<td data-label="<?php esc_attr_e( 'Règlement', 'localcommerce-manager' ); ?>"><?php echo esc_html( isset( $payments[ $payment ] ) ? $payments[ $payment ] : $payment ); ?></td>
								<td data-label="<?php esc_attr_e( 'Stock', 'localcommerce-manager' ); ?>"><?php echo esc_html( isset( $stock_labels[ $stock_status ] ) ? $stock_labels[ $stock_status ] : $stock_labels['untracked'] ); ?></td>
								<td data-label="<?php esc_attr_e( 'État', 'localcommerce-manager' ); ?>"><?php echo 'cancelled' === $sale_status ? esc_html__( 'Annulée', 'localcommerce-manager' ) : esc_html__( 'Active', 'localcommerce-manager' ); ?></td>
								<td data-label="<?php esc_attr_e( 'Action', 'localcommerce-manager' ); ?>"><?php if ( 'cancelled' !== $sale_status ) : ?><a class="lc-delete-link" href="<?php echo esc_url( $cancel_url ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Annuler cette vente et réintégrer le stock si un mouvement a été créé ?', 'localcommerce-manager' ) ); ?>');"><?php esc_html_e( 'Annuler', 'localcommerce-manager' ); ?></a><?php else : ?>—<?php endif; ?></td>
							</tr>
						<?php endforeach; else : ?>
							<tr><td colspan="9"><?php esc_html_e( 'Aucune vente enregistrée pour cette période.', 'localcommerce-manager' ); ?></td></tr>
						<?php endif; ?>
						</tbody>
					</table>
				</div>
				<p class="description"><?php esc_html_e( 'Les ventes annulées restent visibles pour conserver une trace, mais ne sont pas incluses dans les indicateurs et les exports. Les montants sont des déclarations internes et ne constituent pas une comptabilité.', 'localcommerce-manager' ); ?></p>
				<p class="description"><?php esc_html_e( 'Le journal enregistre les règlements déclarés : il ne déclenche ni encaissement, ni remboursement, ni ticket de caisse.', 'localcommerce-manager' ); ?></p>
			</section>
		</div>
		<?php
	}
}
