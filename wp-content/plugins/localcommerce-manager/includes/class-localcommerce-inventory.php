<?php
/**
 * Inventaires physiques et rapprochement des quantités de stock.
 *
 * @package LocalCommerce_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gestion des sessions d'inventaire physique.
 */
final class LocalCommerce_Inventory {

	/**
	 * Instance unique.
	 *
	 * @var LocalCommerce_Inventory|null
	 */
	private static $instance = null;

	/**
	 * Retourne l'instance du module.
	 *
	 * @return LocalCommerce_Inventory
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
		add_action( 'init', array( $this, 'register_post_type' ), 26 );
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ), 46 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_comparison_assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_alert_assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_inventory_list_assets' ) );
		add_action( 'admin_post_lc_create_inventory', array( $this, 'handle_create' ) );
		add_action( 'admin_post_lc_save_inventory_count', array( $this, 'handle_save_count' ) );
		add_action( 'admin_post_lc_refresh_inventory_line', array( $this, 'handle_refresh_line' ) );
		add_action( 'admin_post_lc_finalize_inventory', array( $this, 'handle_finalize' ) );
		add_action( 'admin_post_lc_cancel_inventory', array( $this, 'handle_cancel' ) );
		add_action( 'admin_post_lc_export_inventory_csv', array( $this, 'export_inventory_csv' ) );
		add_action( 'admin_post_lc_export_inventories_csv', array( $this, 'export_inventories_csv' ) );
		add_action( 'admin_post_lc_save_inventory_alert_settings', array( $this, 'handle_save_alert_settings' ) );
	}


	/**
	 * Charge le script de visualisation uniquement sur l'écran des inventaires.
	 *
	 * @param string $hook_suffix Identifiant de l'écran WordPress.
	 * @return void
	 */
	public function enqueue_comparison_assets( $hook_suffix ) {
		if ( false === strpos( $hook_suffix, 'localcommerce-inventories' ) || ! current_user_can( 'manage_localcommerce' ) ) {
			return;
		}

		$script_path = LOCALCOMMERCE_MANAGER_PATH . 'assets/js/inventory-comparison.js';
		$version     = LOCALCOMMERCE_MANAGER_VERSION;
		if ( file_exists( $script_path ) ) {
			$version .= '.' . (string) filemtime( $script_path );
		}
		wp_enqueue_script(
			'localcommerce-inventory-comparison',
			LOCALCOMMERCE_MANAGER_URL . 'assets/js/inventory-comparison.js',
			array(),
			$version,
			true
		);
	}

	/**
	 * Charge la recherche des alertes uniquement sur leur écran d'administration.
	 *
	 * @param string $hook_suffix Identifiant de l'écran WordPress.
	 * @return void
	 */
	public function enqueue_alert_assets( $hook_suffix ) {
		if ( false === strpos( $hook_suffix, 'localcommerce-inventory-alerts' ) || ! current_user_can( 'manage_localcommerce' ) ) {
			return;
		}

		$script_path = LOCALCOMMERCE_MANAGER_PATH . 'assets/js/inventory-alerts.js';
		$version     = LOCALCOMMERCE_MANAGER_VERSION;
		if ( file_exists( $script_path ) ) {
			$version .= '.' . (string) filemtime( $script_path );
		}
		wp_enqueue_script(
			'localcommerce-inventory-alerts',
			LOCALCOMMERCE_MANAGER_URL . 'assets/js/inventory-alerts.js',
			array(),
			$version,
			true
		);
	}

	/**
	 * Charge les filtres locaux uniquement sur la page des inventaires.
	 *
	 * @param string $hook_suffix Identifiant de l'écran courant.
	 * @return void
	 */
	public function enqueue_inventory_list_assets( $hook_suffix ) {
		if ( false === strpos( $hook_suffix, 'localcommerce-inventories' ) || ! current_user_can( 'manage_localcommerce' ) ) {
			return;
		}
		$script_path = LOCALCOMMERCE_MANAGER_PATH . 'assets/js/stock-inventory-ui.js';
		$version     = LOCALCOMMERCE_MANAGER_VERSION;
		if ( file_exists( $script_path ) ) {
			$version .= '.' . (string) filemtime( $script_path );
		}
		wp_enqueue_script( 'localcommerce-stock-inventory-ui', LOCALCOMMERCE_MANAGER_URL . 'assets/js/stock-inventory-ui.js', array(), $version, true );
	}

	/**
	 * Enregistre le journal privé des inventaires.
	 *
	 * @return void
	 */
	public function register_post_type() {
		register_post_type(
			'lc_inventory',
			array(
				'labels' => array(
					'name'          => __( 'Inventaires', 'localcommerce-manager' ),
					'singular_name' => __( 'Inventaire', 'localcommerce-manager' ),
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

		register_post_type(
			'lc_stock_alert',
			array(
				'labels' => array(
					'name'          => __( 'Alertes d’écart de stock', 'localcommerce-manager' ),
					'singular_name' => __( 'Alerte d’écart de stock', 'localcommerce-manager' ),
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
	 * Ajoute l'écran des inventaires.
	 *
	 * @return void
	 */
	public function register_admin_menu() {
		add_submenu_page(
			'localcommerce-manager',
			__( 'Inventaires physiques', 'localcommerce-manager' ),
			__( 'Inventaires', 'localcommerce-manager' ),
			'manage_localcommerce',
			'localcommerce-inventories',
			array( $this, 'render_admin_page' )
		);
		add_submenu_page(
			'localcommerce-manager',
			__( 'Alertes d’écart de stock', 'localcommerce-manager' ),
			__( 'Alertes de stock', 'localcommerce-manager' ),
			'manage_localcommerce',
			'localcommerce-inventory-alerts',
			array( $this, 'render_alerts_page' )
		);
	}

	/**
	 * Acquiert un verrou atomique pour une session d'inventaire.
	 *
	 * @param int $inventory_id Identifiant de la session.
	 * @return array|false
	 */
	private function acquire_lock( $inventory_id ) {
		global $wpdb;

		$option_name = '_lc_inventory_lock_' . absint( $inventory_id );
		$lock_value  = time() . '|' . wp_generate_uuid4();

		if ( add_option( $option_name, $lock_value, '', false ) ) {
			return array(
				'option_name' => $option_name,
				'lock_value'  => $lock_value,
			);
		}

		$existing = get_option( $option_name, false );
		if ( is_string( $existing ) ) {
			$parts      = explode( '|', $existing, 2 );
			$created_at = isset( $parts[0] ) && ctype_digit( $parts[0] ) ? (int) $parts[0] : 0;
			if ( 0 >= $created_at || time() - $created_at >= 180 ) {
				$deleted = $wpdb->delete(
					$wpdb->options,
					array(
						'option_name'  => $option_name,
						'option_value' => $existing,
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
	private function release_lock( $lock ) {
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
	 * Paramètres globaux des alertes d'écart d'inventaire.
	 *
	 * @return array
	 */
	private function get_variance_alert_settings() {
		$saved = get_option( 'localcommerce_inventory_alert_settings', array() );
		$saved = is_array( $saved ) ? $saved : array();

		return array(
			'enabled'   => ! array_key_exists( 'enabled', $saved ) || ! empty( $saved['enabled'] ),
			'threshold' => isset( $saved['threshold'] ) ? min( 1000000, absint( $saved['threshold'] ) ) : 5,
		);
	}

	/**
	 * Indicateurs des alertes d'écart.
	 *
	 * @return array
	 */
	public function get_variance_alert_summary() {
		$active_query = new WP_Query(
			array(
				'post_type'              => 'lc_stock_alert',
				'post_status'            => 'private',
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'meta_query'             => array(
					array(
						'key'   => '_lc_alert_status',
						'value' => 'active',
					),
				),
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);
		$counts   = wp_count_posts( 'lc_stock_alert' );
		$settings = $this->get_variance_alert_settings();

		return array(
			'active_count'  => (int) $active_query->found_posts,
			'history_count' => isset( $counts->private ) ? (int) $counts->private : 0,
			'threshold'     => $settings['threshold'],
			'enabled'       => $settings['enabled'],
		);
	}

	/**
	 * Récupère les alertes stock les plus récentes.
	 *
	 * @param string $status Statut à filtrer.
	 * @param int    $limit Nombre maximal de lignes.
	 * @return array
	 */
	private function get_variance_alert_records( $status = 'all', $limit = 100 ) {
		$args = array(
			'post_type'              => 'lc_stock_alert',
			'post_status'            => 'private',
			'posts_per_page'         => max( 1, min( 500, absint( $limit ) ) ),
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'update_post_meta_cache' => true,
			'update_post_term_cache' => false,
		);
		if ( in_array( $status, array( 'active', 'resolved', 'closed', 'cancelled' ), true ) ) {
			$args['meta_query'] = array(
				array(
					'key'   => '_lc_alert_status',
					'value' => $status,
				),
			);
		}

		return get_posts( $args );
	}

	/**
	 * Recherche une alerte encore active pour une ligne d'inventaire.
	 *
	 * @param int $inventory_id Inventaire.
	 * @param int $product_id Produit.
	 * @return int
	 */
	private function find_active_variance_alert( $inventory_id, $product_id ) {
		$ids = get_posts(
			array(
				'post_type'              => 'lc_stock_alert',
				'post_status'            => 'private',
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'meta_query'             => array(
					'relation' => 'AND',
					array(
						'key'   => '_lc_alert_inventory_id',
						'value' => absint( $inventory_id ),
					),
					array(
						'key'   => '_lc_alert_product_id',
						'value' => absint( $product_id ),
					),
					array(
						'key'   => '_lc_alert_status',
						'value' => 'active',
					),
				),
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		return $ids ? absint( $ids[0] ) : 0;
	}

	/**
	 * Ajoute un événement historisé à une alerte.
	 *
	 * @param int    $alert_id Alerte.
	 * @param string $type Type d'événement.
	 * @param string $reason Motif facultatif.
	 * @return void
	 */
	private function append_variance_alert_event( $alert_id, $type, $reason = '' ) {
		$history = get_post_meta( $alert_id, '_lc_alert_history', true );
		$history = is_array( $history ) ? $history : array();
		$history[] = array(
			'type'             => sanitize_key( $type ),
			'at'               => current_time( 'mysql' ),
			'user_id'          => get_current_user_id(),
			'system_quantity'  => (int) get_post_meta( $alert_id, '_lc_alert_system_quantity', true ),
			'counted_quantity' => (int) get_post_meta( $alert_id, '_lc_alert_counted_quantity', true ),
			'delta'            => (int) get_post_meta( $alert_id, '_lc_alert_delta', true ),
			'threshold'        => (int) get_post_meta( $alert_id, '_lc_alert_threshold', true ),
			'reason'           => sanitize_text_field( $reason ),
		);
		update_post_meta( $alert_id, '_lc_alert_history', $history );
	}

	/**
	 * Change le statut d'une alerte active sans effacer son historique.
	 *
	 * @param int    $alert_id Alerte.
	 * @param string $status Nouveau statut.
	 * @param string $reason Motif.
	 * @return void
	 */
	private function finish_variance_alert( $alert_id, $status, $reason ) {
		if ( ! $alert_id || ! in_array( $status, array( 'resolved', 'closed', 'cancelled' ), true ) ) {
			return;
		}
		if ( 'active' !== get_post_meta( $alert_id, '_lc_alert_status', true ) ) {
			return;
		}
		update_post_meta( $alert_id, '_lc_alert_status', $status );
		update_post_meta( $alert_id, '_lc_alert_finished_at', current_time( 'mysql' ) );
		update_post_meta( $alert_id, '_lc_alert_finished_by', get_current_user_id() );
		$this->append_variance_alert_event( $alert_id, $status, $reason );
	}

	/**
	 * Ferme les alertes actives d'un inventaire annulé.
	 *
	 * @param int    $inventory_id Inventaire.
	 * @param string $status Statut final.
	 * @param string $reason Motif.
	 * @return void
	 */
	private function finish_inventory_variance_alerts( $inventory_id, $status, $reason ) {
		$alert_ids = get_posts(
			array(
				'post_type'              => 'lc_stock_alert',
				'post_status'            => 'private',
				'posts_per_page'         => -1,
				'fields'                 => 'ids',
				'meta_query'             => array(
					'relation' => 'AND',
					array(
						'key'   => '_lc_alert_inventory_id',
						'value' => absint( $inventory_id ),
					),
					array(
						'key'   => '_lc_alert_status',
						'value' => 'active',
					),
				),
			)
		);
		foreach ( $alert_ids as $alert_id ) {
			$this->finish_variance_alert( absint( $alert_id ), $status, $reason );
		}
	}

	/**
	 * Crée, actualise ou résout l'alerte associée à un comptage.
	 *
	 * Le seuil est appliqué à la valeur absolue de l'écart : les manques et surplus
	 * sont donc détectés, avec une comparaison stricte (écart > seuil).
	 *
	 * @param int   $inventory_id Inventaire.
	 * @param array $item Ligne comptée.
	 * @return void
	 */
	private function sync_variance_alert( $inventory_id, $item ) {
		$product_id = isset( $item['product_id'] ) ? absint( $item['product_id'] ) : 0;
		if ( ! $product_id || ! array_key_exists( 'counted_quantity', $item ) || null === $item['counted_quantity'] ) {
			return;
		}

		$settings = $this->get_variance_alert_settings();
		if ( ! $settings['enabled'] ) {
			$this->finish_variance_alert(
				$this->find_active_variance_alert( $inventory_id, $product_id ),
				'resolved',
				__( 'Les alertes ont été désactivées dans les paramètres.', 'localcommerce-manager' )
			);
			return;
		}

		$threshold = $settings['threshold'];
		$system    = isset( $item['system_quantity'] ) ? absint( $item['system_quantity'] ) : 0;
		$counted   = absint( $item['counted_quantity'] );
		$delta     = $counted - $system;
		$alert_id  = $this->find_active_variance_alert( $inventory_id, $product_id );

		if ( abs( $delta ) <= $threshold ) {
			if ( $alert_id ) {
				$this->finish_variance_alert( $alert_id, 'resolved', __( 'Le nouvel écart est repassé sous le seuil configuré.', 'localcommerce-manager' ) );
			}
			return;
		}

		$is_new = false;
		if ( ! $alert_id ) {
			$alert_id = wp_insert_post(
				array(
					'post_type'   => 'lc_stock_alert',
					'post_status' => 'private',
					'post_title'  => sprintf(
						/* translators: 1: product name, 2: inventory reference. */
						__( 'Écart de stock — %1$s — LC-INV-%2$06d', 'localcommerce-manager' ),
						isset( $item['product_name'] ) ? sanitize_text_field( $item['product_name'] ) : __( 'Produit', 'localcommerce-manager' ),
						absint( $inventory_id )
					),
					'post_author' => get_current_user_id(),
				),
				true
			);
			if ( is_wp_error( $alert_id ) || ! $alert_id ) {
				return;
			}
			$is_new = true;
			update_post_meta( $alert_id, '_lc_alert_inventory_id', absint( $inventory_id ) );
			update_post_meta( $alert_id, '_lc_alert_product_id', $product_id );
			update_post_meta( $alert_id, '_lc_alert_product_name', isset( $item['product_name'] ) ? sanitize_text_field( $item['product_name'] ) : '' );
			update_post_meta( $alert_id, '_lc_alert_reference', sprintf( 'LC-INV-%06d', absint( $inventory_id ) ) );
			update_post_meta( $alert_id, '_lc_alert_detected_at', current_time( 'mysql' ) );
			update_post_meta( $alert_id, '_lc_alert_detected_by', get_current_user_id() );
			update_post_meta( $alert_id, '_lc_alert_status', 'active' );
		}

		$previous_delta = $is_new ? null : (int) get_post_meta( $alert_id, '_lc_alert_delta', true );
		$previous_count = $is_new ? null : (int) get_post_meta( $alert_id, '_lc_alert_counted_quantity', true );
		$previous_limit = $is_new ? null : (int) get_post_meta( $alert_id, '_lc_alert_threshold', true );
		update_post_meta( $alert_id, '_lc_alert_threshold', $threshold );
		update_post_meta( $alert_id, '_lc_alert_system_quantity', $system );
		update_post_meta( $alert_id, '_lc_alert_counted_quantity', $counted );
		update_post_meta( $alert_id, '_lc_alert_delta', $delta );
		update_post_meta( $alert_id, '_lc_alert_magnitude', abs( $delta ) );
		update_post_meta( $alert_id, '_lc_alert_last_seen_at', current_time( 'mysql' ) );

		if ( $is_new ) {
			$this->append_variance_alert_event( $alert_id, 'triggered', __( 'Écart supérieur au seuil configuré.', 'localcommerce-manager' ) );
		} elseif ( $previous_delta !== $delta || $previous_count !== $counted || $previous_limit !== $threshold ) {
			$this->append_variance_alert_event( $alert_id, 'updated', __( 'Comptage ou seuil actualisé pendant l’inventaire.', 'localcommerce-manager' ) );
		}
	}

	/**
	 * Enregistre le nouveau seuil global des alertes.
	 *
	 * @return void
	 */
	public function handle_save_alert_settings() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			wp_die( esc_html__( 'Vous ne pouvez pas modifier les alertes de stock.', 'localcommerce-manager' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'lc_save_inventory_alert_settings', 'lc_inventory_alert_nonce' );

		$raw_threshold = isset( $_POST['threshold'] ) && is_scalar( $_POST['threshold'] ) ? trim( (string) wp_unslash( $_POST['threshold'] ) ) : '';
		if ( ! preg_match( '/^(0|[1-9][0-9]{0,6})$/D', $raw_threshold ) || 1000000 < (int) $raw_threshold ) {
			wp_safe_redirect( add_query_arg( 'alert_notice', 'invalid', admin_url( 'admin.php?page=localcommerce-inventory-alerts' ) ) );
			exit;
		}

		update_option(
			'localcommerce_inventory_alert_settings',
			array(
				'enabled'   => isset( $_POST['enabled'] ) && '1' === (string) wp_unslash( $_POST['enabled'] ) ? 1 : 0,
				'threshold' => (int) $raw_threshold,
			),
			false
		);
		wp_safe_redirect( add_query_arg( 'alert_notice', 'saved', admin_url( 'admin.php?page=localcommerce-inventory-alerts' ) ) );
		exit;
	}

	/**
	 * Affiche la configuration et l'historique des alertes d'écart.
	 *
	 * @return void
	 */
	public function render_alerts_page() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			wp_die( esc_html__( 'Vous ne disposez pas des droits nécessaires.', 'localcommerce-manager' ) );
		}

		$settings = $this->get_variance_alert_settings();
		$summary  = $this->get_variance_alert_summary();
		$filter   = isset( $_GET['status'] ) && is_string( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';
		if ( ! in_array( $filter, array( 'all', 'active', 'resolved', 'closed', 'cancelled' ), true ) ) {
			$filter = 'all';
		}
		$alerts = $this->get_variance_alert_records( $filter, 100 );
		$notice = isset( $_GET['alert_notice'] ) && is_string( $_GET['alert_notice'] ) ? sanitize_key( wp_unslash( $_GET['alert_notice'] ) ) : '';
		$status_labels = array(
			'active'    => __( 'À traiter', 'localcommerce-manager' ),
			'resolved'  => __( 'Résolue', 'localcommerce-manager' ),
			'closed'    => __( 'Clôturée', 'localcommerce-manager' ),
			'cancelled' => __( 'Annulée', 'localcommerce-manager' ),
		);
		$event_labels = array(
			'triggered' => __( 'Alerte déclenchée', 'localcommerce-manager' ),
			'updated'   => __( 'Alerte actualisée', 'localcommerce-manager' ),
			'resolved'  => __( 'Écart repassé sous le seuil', 'localcommerce-manager' ),
			'closed'    => __( 'Inventaire clôturé', 'localcommerce-manager' ),
			'cancelled' => __( 'Inventaire annulé', 'localcommerce-manager' ),
		);
		?>
		<div class="wrap lc-admin lc-inventory-alerts" data-inventory-alert-page>
			<header class="lc-page-header lc-inventory-alerts__header">
				<div class="lc-inventory-alerts__header-copy">
					<p class="lc-eyebrow"><?php esc_html_e( 'SURVEILLANCE DU STOCK', 'localcommerce-manager' ); ?></p>
					<h1><?php esc_html_e( 'Alertes d’écart de stock', 'localcommerce-manager' ); ?></h1>
					<p><?php esc_html_e( 'Repérez rapidement les manques et surplus importants détectés pendant vos inventaires.', 'localcommerce-manager' ); ?></p>
				</div>
				<div class="lc-inventory-alerts__header-actions">
					<span class="lc-inventory-alerts__monitor-state <?php echo $settings['enabled'] ? 'is-enabled' : 'is-disabled'; ?>">
						<span aria-hidden="true"></span>
						<?php echo $settings['enabled'] ? esc_html__( 'Surveillance activée', 'localcommerce-manager' ) : esc_html__( 'Surveillance désactivée', 'localcommerce-manager' ); ?>
					</span>
					<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=localcommerce-inventories' ) ); ?>">
						<span class="dashicons dashicons-clipboard" aria-hidden="true"></span>
						<?php esc_html_e( 'Voir les inventaires', 'localcommerce-manager' ); ?>
					</a>
				</div>
			</header>

			<?php if ( 'saved' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Les paramètres des alertes ont été enregistrés.', 'localcommerce-manager' ); ?></p></div>
			<?php elseif ( 'invalid' === $notice ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'Le seuil doit être un entier compris entre 0 et 1 000 000.', 'localcommerce-manager' ); ?></p></div>
			<?php endif; ?>

			<section class="lc-inventory-alerts__summary" aria-label="<?php esc_attr_e( 'Indicateurs des alertes', 'localcommerce-manager' ); ?>">
				<a class="lc-inventory-alert-kpi lc-inventory-alert-kpi--active" href="<?php echo esc_url( add_query_arg( array( 'page' => 'localcommerce-inventory-alerts', 'status' => 'active' ), admin_url( 'admin.php' ) ) ); ?>">
					<span class="lc-inventory-alert-kpi__icon dashicons dashicons-warning" aria-hidden="true"></span>
					<span class="lc-inventory-alert-kpi__content">
						<span><?php esc_html_e( 'Alertes à traiter', 'localcommerce-manager' ); ?></span>
						<strong data-alert-active-count><?php echo esc_html( number_format_i18n( $summary['active_count'] ) ); ?></strong>
						<small><?php esc_html_e( 'Écarts encore au-dessus du seuil', 'localcommerce-manager' ); ?></small>
					</span>
					<span class="dashicons dashicons-arrow-right-alt2 lc-inventory-alert-kpi__arrow" aria-hidden="true"></span>
				</a>
				<div class="lc-inventory-alert-kpi">
					<span class="lc-inventory-alert-kpi__icon dashicons dashicons-backup" aria-hidden="true"></span>
					<span class="lc-inventory-alert-kpi__content">
						<span><?php esc_html_e( 'Alertes historisées', 'localcommerce-manager' ); ?></span>
						<strong data-alert-history-count><?php echo esc_html( number_format_i18n( $summary['history_count'] ) ); ?></strong>
						<small><?php esc_html_e( 'Déclenchements conservés', 'localcommerce-manager' ); ?></small>
					</span>
				</div>
				<div class="lc-inventory-alert-kpi">
					<span class="lc-inventory-alert-kpi__icon dashicons dashicons-filter" aria-hidden="true"></span>
					<span class="lc-inventory-alert-kpi__content">
						<span><?php esc_html_e( 'Seuil de déclenchement', 'localcommerce-manager' ); ?></span>
						<strong><?php echo esc_html( number_format_i18n( $summary['threshold'] ) ); ?><small class="lc-inventory-alert-kpi__unit"><?php esc_html_e( 'unités', 'localcommerce-manager' ); ?></small></strong>
						<small><?php esc_html_e( 'Même règle pour les manques et surplus', 'localcommerce-manager' ); ?></small>
					</span>
				</div>
			</section>

			<section class="lc-form-card lc-inventory-alerts__settings" aria-labelledby="lc-inventory-alerts-settings-title">
				<div class="lc-inventory-alerts__section-heading">
					<div>
						<p class="lc-eyebrow"><?php esc_html_e( 'RÈGLES DE DÉTECTION', 'localcommerce-manager' ); ?></p>
						<h2 id="lc-inventory-alerts-settings-title"><?php esc_html_e( 'Configurer les alertes', 'localcommerce-manager' ); ?></h2>
						<p><?php esc_html_e( 'Choisissez l’écart à partir duquel une vérification devient nécessaire.', 'localcommerce-manager' ); ?></p>
					</div>
					<span class="lc-inventory-alerts__settings-tag"><?php esc_html_e( 'Paramètre global', 'localcommerce-manager' ); ?></span>
				</div>
				<form class="lc-inventory-alerts__settings-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="lc_save_inventory_alert_settings">
					<?php wp_nonce_field( 'lc_save_inventory_alert_settings', 'lc_inventory_alert_nonce' ); ?>
					<label class="lc-alert-switch" for="lc-inventory-alert-enabled">
						<input id="lc-inventory-alert-enabled" type="checkbox" name="enabled" value="1" <?php checked( $settings['enabled'] ); ?>>
						<span class="lc-alert-switch__track" aria-hidden="true"><span></span></span>
						<span class="lc-alert-switch__copy">
							<strong><?php esc_html_e( 'Activer la surveillance', 'localcommerce-manager' ); ?></strong>
							<small><?php esc_html_e( 'Évaluer chaque quantité enregistrée pendant un inventaire.', 'localcommerce-manager' ); ?></small>
						</span>
					</label>
					<label class="lc-alert-threshold" for="lc-inventory-alert-threshold">
						<span class="lc-alert-threshold__label"><?php esc_html_e( 'Déclencher au-delà de', 'localcommerce-manager' ); ?></span>
						<span class="lc-alert-threshold__input">
							<input id="lc-inventory-alert-threshold" type="number" name="threshold" min="0" max="1000000" step="1" value="<?php echo esc_attr( (string) $settings['threshold'] ); ?>" required>
							<span><?php esc_html_e( 'unités', 'localcommerce-manager' ); ?></span>
						</span>
						<small><?php esc_html_e( 'Exemple : un seuil de 5 signale un écart de 6 unités ou plus. 0 signale tout écart non nul.', 'localcommerce-manager' ); ?></small>
					</label>
					<div class="lc-inventory-alerts__settings-actions">
						<p class="description"><?php esc_html_e( 'Les alertes déjà créées et leurs événements restent dans l’historique si vous changez le seuil ou désactivez la surveillance.', 'localcommerce-manager' ); ?></p>
						<button type="submit" class="button button-primary">
							<span class="dashicons dashicons-saved" aria-hidden="true"></span>
							<?php esc_html_e( 'Enregistrer les règles', 'localcommerce-manager' ); ?>
						</button>
					</div>
				</form>
			</section>

			<section class="lc-form-card lc-inventory-alerts__history" aria-labelledby="lc-inventory-alerts-history-title">
				<div class="lc-inventory-alerts__section-heading lc-inventory-alerts__history-heading">
					<div>
						<p class="lc-eyebrow"><?php esc_html_e( 'SUIVI ET TRAÇABILITÉ', 'localcommerce-manager' ); ?></p>
						<h2 id="lc-inventory-alerts-history-title"><?php esc_html_e( 'Historique des alertes', 'localcommerce-manager' ); ?></h2>
						<p><?php esc_html_e( 'Retrouvez le produit concerné, l’écart mesuré et chaque changement de statut.', 'localcommerce-manager' ); ?></p>
					</div>
					<span class="lc-inventory-alerts__history-total"><?php echo esc_html( sprintf( _n( '%s alerte enregistrée', '%s alertes enregistrées', $summary['history_count'], 'localcommerce-manager' ), number_format_i18n( $summary['history_count'] ) ) ); ?></span>
				</div>

				<div class="lc-inventory-alerts__toolbar">
					<form class="lc-inventory-alerts__filter" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
						<input type="hidden" name="page" value="localcommerce-inventory-alerts">
						<label for="lc-inventory-alert-status"><?php esc_html_e( 'Statut', 'localcommerce-manager' ); ?></label>
						<select id="lc-inventory-alert-status" name="status">
							<option value="all" <?php selected( 'all', $filter ); ?>><?php esc_html_e( 'Toutes les alertes', 'localcommerce-manager' ); ?></option>
							<option value="active" <?php selected( 'active', $filter ); ?>><?php esc_html_e( 'À traiter', 'localcommerce-manager' ); ?></option>
							<option value="resolved" <?php selected( 'resolved', $filter ); ?>><?php esc_html_e( 'Résolues', 'localcommerce-manager' ); ?></option>
							<option value="closed" <?php selected( 'closed', $filter ); ?>><?php esc_html_e( 'Clôturées', 'localcommerce-manager' ); ?></option>
							<option value="cancelled" <?php selected( 'cancelled', $filter ); ?>><?php esc_html_e( 'Annulées', 'localcommerce-manager' ); ?></option>
						</select>
						<button type="submit" class="button"><?php esc_html_e( 'Appliquer', 'localcommerce-manager' ); ?></button>
					</form>
					<label class="lc-inventory-alerts__search" for="lc-inventory-alert-search">
						<span class="screen-reader-text"><?php esc_html_e( 'Rechercher une alerte', 'localcommerce-manager' ); ?></span>
						<span class="dashicons dashicons-search" aria-hidden="true"></span>
						<input id="lc-inventory-alert-search" type="search" data-alert-search placeholder="<?php esc_attr_e( 'Produit, référence ou identifiant…', 'localcommerce-manager' ); ?>">
					</label>
				</div>
				<p class="lc-inventory-alerts__results" data-alert-search-status role="status" aria-live="polite">
					<?php echo esc_html( sprintf( _n( '%s alerte affichée', '%s alertes affichées', count( $alerts ), 'localcommerce-manager' ), number_format_i18n( count( $alerts ) ) ) ); ?>
				</p>

				<?php if ( $alerts ) : ?>
					<div class="lc-inventory-alert-list" data-alert-list>
						<?php foreach ( $alerts as $alert ) : ?>
							<?php
							$alert_id         = absint( $alert->ID );
							$alert_status     = (string) get_post_meta( $alert_id, '_lc_alert_status', true );
							$alert_delta      = (int) get_post_meta( $alert_id, '_lc_alert_delta', true );
							$alert_history    = get_post_meta( $alert_id, '_lc_alert_history', true );
							$alert_history    = is_array( $alert_history ) ? $alert_history : array();
							$inventory_id     = absint( get_post_meta( $alert_id, '_lc_alert_inventory_id', true ) );
							$product_id       = absint( get_post_meta( $alert_id, '_lc_alert_product_id', true ) );
							$product_name     = (string) get_post_meta( $alert_id, '_lc_alert_product_name', true );
							$reference        = (string) get_post_meta( $alert_id, '_lc_alert_reference', true );
							$system_quantity  = (int) get_post_meta( $alert_id, '_lc_alert_system_quantity', true );
							$counted_quantity = (int) get_post_meta( $alert_id, '_lc_alert_counted_quantity', true );
							$threshold        = (int) get_post_meta( $alert_id, '_lc_alert_threshold', true );
							$detected_at      = (string) get_post_meta( $alert_id, '_lc_alert_detected_at', true );
							$delta_label      = ( $alert_delta > 0 ? '+' : '' ) . number_format_i18n( $alert_delta );
							$delta_kind       = $alert_delta < 0 ? 'shortage' : 'surplus';
							$inventory_url    = add_query_arg( 'page', 'localcommerce-inventories', admin_url( 'admin.php' ) ) . '#lc-inventory-' . $inventory_id;
							$search_value     = strtolower( remove_accents( $product_name . ' ' . $reference . ' ' . $product_id ) );
							$status_label     = isset( $status_labels[ $alert_status ] ) ? $status_labels[ $alert_status ] : __( 'Inconnu', 'localcommerce-manager' );
							?>
							<article class="lc-inventory-alert-card lc-inventory-alert-card--<?php echo esc_attr( $alert_status ); ?>" data-alert-card data-alert-status="<?php echo esc_attr( $alert_status ); ?>" data-alert-search="<?php echo esc_attr( $search_value ); ?>">
								<header class="lc-inventory-alert-card__header">
									<div class="lc-inventory-alert-card__identity">
										<span class="lc-inventory-alert-card__product-id"><?php echo esc_html( sprintf( __( 'Produit #%s', 'localcommerce-manager' ), $product_id ) ); ?></span>
										<h3><?php echo esc_html( $product_name ); ?></h3>
										<p><?php esc_html_e( 'Inventaire', 'localcommerce-manager' ); ?> <strong><?php echo esc_html( $reference ); ?></strong><span aria-hidden="true"> · </span><?php esc_html_e( 'Détectée le', 'localcommerce-manager' ); ?> <?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $detected_at ) ); ?></p>
									</div>
									<div class="lc-inventory-alert-card__actions">
										<span class="lc-inventory-alert-status lc-inventory-alert-status--<?php echo esc_attr( $alert_status ); ?>"><?php echo esc_html( $status_label ); ?></span>
										<a class="button" href="<?php echo esc_url( $inventory_url ); ?>"><?php esc_html_e( 'Voir l’inventaire', 'localcommerce-manager' ); ?></a>
									</div>
								</header>

								<div class="lc-inventory-alert-card__metrics">
									<div><span><?php esc_html_e( 'Stock théorique', 'localcommerce-manager' ); ?></span><strong><?php echo esc_html( number_format_i18n( $system_quantity ) ); ?></strong></div>
									<div><span><?php esc_html_e( 'Quantité comptée', 'localcommerce-manager' ); ?></span><strong><?php echo esc_html( number_format_i18n( $counted_quantity ) ); ?></strong></div>
									<div class="lc-inventory-alert-card__variance lc-inventory-alert-card__variance--<?php echo esc_attr( $delta_kind ); ?>">
										<span><?php esc_html_e( 'Écart constaté', 'localcommerce-manager' ); ?></span>
										<strong><?php echo esc_html( $delta_label ); ?> <small><?php esc_html_e( 'unités', 'localcommerce-manager' ); ?></small></strong>
										<small><?php echo esc_html( 'shortage' === $delta_kind ? __( 'Manque', 'localcommerce-manager' ) : __( 'Surplus', 'localcommerce-manager' ) ); ?></small>
									</div>
									<div><span><?php esc_html_e( 'Seuil appliqué', 'localcommerce-manager' ); ?></span><strong><?php echo esc_html( number_format_i18n( $threshold ) ); ?> <small><?php esc_html_e( 'unités', 'localcommerce-manager' ); ?></small></strong></div>
								</div>

								<footer class="lc-inventory-alert-card__footer">
									<details class="lc-inventory-alerts__events">
										<summary>
											<span class="dashicons dashicons-clock" aria-hidden="true"></span>
											<?php echo esc_html( sprintf( _n( 'Voir %s événement', 'Voir les %s événements', count( $alert_history ), 'localcommerce-manager' ), number_format_i18n( count( $alert_history ) ) ) ); ?>
										</summary>
										<ol>
											<?php foreach ( $alert_history as $event ) : ?>
												<?php
												$event_type = isset( $event['type'] ) ? sanitize_key( $event['type'] ) : '';
												$event_delta = isset( $event['delta'] ) ? (int) $event['delta'] : 0;
												$event_delta_label = ( $event_delta > 0 ? '+' : '' ) . number_format_i18n( $event_delta );
												?>
												<li>
													<strong><?php echo esc_html( isset( $event_labels[ $event_type ] ) ? $event_labels[ $event_type ] : __( 'Mise à jour', 'localcommerce-manager' ) ); ?></strong>
													<small><?php echo esc_html( isset( $event['at'] ) ? mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $event['at'] ) : '' ); ?></small>
													<span><?php echo esc_html( sprintf( __( 'Théorique : %1$s · compté : %2$s · écart : %3$s · seuil : %4$s', 'localcommerce-manager' ), number_format_i18n( isset( $event['system_quantity'] ) ? (int) $event['system_quantity'] : 0 ), number_format_i18n( isset( $event['counted_quantity'] ) ? (int) $event['counted_quantity'] : 0 ), $event_delta_label, number_format_i18n( isset( $event['threshold'] ) ? (int) $event['threshold'] : 0 ) ) ); ?></span>
													<?php if ( ! empty( $event['reason'] ) ) : ?><span><?php echo esc_html( $event['reason'] ); ?></span><?php endif; ?>
												</li>
											<?php endforeach; ?>
										</ol>
									</details>
									<small><?php esc_html_e( 'Historique conservé', 'localcommerce-manager' ); ?></small>
								</footer>
							</article>
						<?php endforeach; ?>
					</div>
					<div class="lc-empty-state lc-inventory-alerts__no-results" data-alert-no-results hidden>
						<p><?php esc_html_e( 'Aucune alerte ne correspond à cette recherche. Essayez un autre nom ou une autre référence.', 'localcommerce-manager' ); ?></p>
					</div>
				<?php else : ?>
					<div class="lc-empty-state lc-inventory-alerts__empty">
						<p><?php esc_html_e( 'Aucune alerte ne correspond à ce filtre. Les alertes apparaîtront ici lorsqu’un comptage dépassera le seuil configuré.', 'localcommerce-manager' ); ?></p>
					</div>
				<?php endif; ?>
				<p class="description lc-inventory-alerts__limit"><?php esc_html_e( 'Les 100 alertes les plus récentes sont affichées. Utilisez la recherche pour retrouver un produit, son identifiant ou une référence d’inventaire.', 'localcommerce-manager' ); ?></p>
			</section>
		</div>
		<?php
	}
	/**
	 * Crée un instantané des produits suivis, éventuellement limité à une catégorie.
	 *
	 * @param int $category_id Catégorie facultative.
	 * @return int|WP_Error
	 */
	public function create_inventory( $category_id = 0 ) {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			return new WP_Error( 'inventory_forbidden', __( 'Vous ne pouvez pas créer un inventaire.', 'localcommerce-manager' ) );
		}

		$category_id = absint( $category_id );
		if ( $category_id ) {
			if ( ! taxonomy_exists( 'lc_product_category' ) ) {
				return new WP_Error( 'inventory_invalid_category', __( 'La catégorie sélectionnée est invalide.', 'localcommerce-manager' ) );
			}
			$term = get_term( $category_id, 'lc_product_category' );
			if ( ! $term || is_wp_error( $term ) ) {
				return new WP_Error( 'inventory_invalid_category', __( 'La catégorie sélectionnée est invalide.', 'localcommerce-manager' ) );
			}
		}

		$query = array(
			'post_type'              => 'lc_product',
			'post_status'            => array( 'publish', 'draft', 'pending', 'private' ),
			'posts_per_page'         => 501,
			'orderby'                => 'title',
			'order'                  => 'ASC',
			'perm'                   => 'editable',
			'meta_query'             => array(
				array(
					'key'     => '_lc_stock_tracked',
					'value'   => '1',
					'compare' => '=',
				),
			),
			'update_post_meta_cache' => true,
			'update_post_term_cache' => false,
		);

		if ( $category_id ) {
			$query['tax_query'] = array(
				array(
					'taxonomy' => 'lc_product_category',
					'field'    => 'term_id',
					'terms'    => $category_id,
				),
			);
		}

		$products = get_posts( $query );
		if ( ! $products ) {
			return new WP_Error( 'inventory_no_products', __( 'Aucun produit avec suivi de stock actif ne correspond à ce périmètre.', 'localcommerce-manager' ) );
		}
		if ( 500 < count( $products ) ) {
			return new WP_Error( 'inventory_too_many_products', __( 'Un inventaire est limité à 500 produits. Choisissez une catégorie pour répartir le comptage.', 'localcommerce-manager' ) );
		}

		$items = array();
		foreach ( $products as $product ) {
			$product_id = absint( $product->ID );
			if ( ! current_user_can( 'edit_post', $product_id ) ) {
				continue;
			}

			$items[] = array(
				'product_id'       => $product_id,
				'product_name'     => sanitize_text_field( get_the_title( $product ) ),
				'system_quantity'  => absint( get_post_meta( $product_id, '_lc_stock_quantity', true ) ),
				'threshold'        => absint( get_post_meta( $product_id, '_lc_stock_alert_threshold', true ) ),
				'counted_quantity' => null,
				'applied'          => false,
			);
		}

		if ( ! $items ) {
			return new WP_Error( 'inventory_no_products', __( 'Aucun produit modifiable avec suivi de stock actif.', 'localcommerce-manager' ) );
		}

		$inventory_id = wp_insert_post(
			array(
				'post_type'   => 'lc_inventory',
				'post_status' => 'private',
				'post_title'  => sprintf(
					/* translators: %s: inventory creation date. */
					__( 'Inventaire du %s', 'localcommerce-manager' ),
					current_time( 'd/m/Y H:i' )
				),
				'post_author' => get_current_user_id(),
			),
			true
		);

		if ( is_wp_error( $inventory_id ) || ! $inventory_id ) {
			return new WP_Error( 'inventory_create_failed', __( 'La session d’inventaire n’a pas pu être créée.', 'localcommerce-manager' ) );
		}

		update_post_meta( $inventory_id, '_lc_inventory_category_id', $category_id );
		update_post_meta( $inventory_id, '_lc_inventory_items', $items );
		update_post_meta( $inventory_id, '_lc_inventory_status', 'open' );
		update_post_meta( $inventory_id, '_lc_inventory_created_at', current_time( 'mysql' ) );

		return absint( $inventory_id );
	}

	/**
	 * Enregistre une quantité comptée pour une ligne.
	 *
	 * @param int   $inventory_id Session.
	 * @param int   $product_id Produit.
	 * @param mixed $quantity_raw Quantité physique.
	 * @return array|WP_Error
	 */
	public function save_counted_quantity( $inventory_id, $product_id, $quantity_raw ) {
		$inventory_id = absint( $inventory_id );
		$product_id   = absint( $product_id );
		if ( ! current_user_can( 'manage_localcommerce' ) || ! is_scalar( $quantity_raw ) ) {
			return new WP_Error( 'inventory_forbidden', __( 'Vous ne pouvez pas modifier ce comptage.', 'localcommerce-manager' ) );
		}

		$quantity_text = trim( (string) $quantity_raw );
		if ( ! preg_match( '/^(0|[1-9][0-9]{0,6})$/D', $quantity_text ) || 1000000 < (int) $quantity_text ) {
			return new WP_Error( 'inventory_invalid_count', __( 'La quantité comptée doit être un entier compris entre 0 et 1 000 000.', 'localcommerce-manager' ) );
		}

		$inventory = get_post( $inventory_id );
		if ( ! $inventory || 'lc_inventory' !== $inventory->post_type ) {
			return new WP_Error( 'inventory_not_found', __( 'Session d’inventaire introuvable.', 'localcommerce-manager' ) );
		}

		$lock = $this->acquire_lock( $inventory_id );
		if ( false === $lock ) {
			return new WP_Error( 'inventory_busy', __( 'Une autre opération modifie cet inventaire. Réessayez.', 'localcommerce-manager' ) );
		}

		try {
			if ( 'open' !== get_post_meta( $inventory_id, '_lc_inventory_status', true ) ) {
				return new WP_Error( 'inventory_invalid_status', __( 'Cet inventaire n’est plus ouvert au comptage.', 'localcommerce-manager' ) );
			}

			$items = get_post_meta( $inventory_id, '_lc_inventory_items', true );
			if ( ! is_array( $items ) ) {
				return new WP_Error( 'inventory_invalid_items', __( 'Les lignes de cet inventaire sont illisibles.', 'localcommerce-manager' ) );
			}

			foreach ( $items as $index => $item ) {
				if ( ! isset( $item['product_id'] ) || absint( $item['product_id'] ) !== $product_id ) {
					continue;
				}
				if ( ! empty( $item['applied'] ) ) {
					return new WP_Error( 'inventory_line_applied', __( 'Cette ligne a déjà été rapprochée du stock et ne peut plus être modifiée.', 'localcommerce-manager' ) );
				}
				$product = get_post( $product_id );
				if ( ! $product || 'lc_product' !== $product->post_type || ! current_user_can( 'edit_post', $product_id ) || ! get_post_meta( $product_id, '_lc_stock_tracked', true ) ) {
					return new WP_Error( 'inventory_product_unavailable', __( 'Ce produit n’est plus disponible pour un inventaire.', 'localcommerce-manager' ) );
				}

				$items[ $index ]['counted_quantity'] = (int) $quantity_text;
				$items[ $index ]['counted_at']       = current_time( 'mysql' );
				$items[ $index ]['counted_by']       = get_current_user_id();
				unset( $items[ $index ]['last_error'] );
				update_post_meta( $inventory_id, '_lc_inventory_items', $items );
				$this->sync_variance_alert( $inventory_id, $items[ $index ] );

				return array(
					'product_id'       => $product_id,
					'counted_quantity' => (int) $quantity_text,
					'delta'            => (int) $quantity_text - absint( $items[ $index ]['system_quantity'] ),
				);
			}

			return new WP_Error( 'inventory_product_not_found', __( 'Ce produit ne fait pas partie de cet inventaire.', 'localcommerce-manager' ) );
		} finally {
			$this->release_lock( $lock );
		}
	}

	/**
	 * Actualise le stock de référence et impose un nouveau comptage physique.
	 *
	 * @param int $inventory_id Session.
	 * @param int $product_id Produit.
	 * @return int|WP_Error Nouveau stock de référence.
	 */
	public function refresh_inventory_line( $inventory_id, $product_id ) {
		$inventory_id = absint( $inventory_id );
		$product_id   = absint( $product_id );
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			return new WP_Error( 'inventory_forbidden', __( 'Vous ne pouvez pas actualiser cette ligne.', 'localcommerce-manager' ) );
		}

		$inventory = get_post( $inventory_id );
		if ( ! $inventory || 'lc_inventory' !== $inventory->post_type ) {
			return new WP_Error( 'inventory_not_found', __( 'Session d’inventaire introuvable.', 'localcommerce-manager' ) );
		}

		$lock = $this->acquire_lock( $inventory_id );
		if ( false === $lock ) {
			return new WP_Error( 'inventory_busy', __( 'Une autre opération modifie cet inventaire. Réessayez.', 'localcommerce-manager' ) );
		}

		try {
			if ( 'open' !== get_post_meta( $inventory_id, '_lc_inventory_status', true ) ) {
				return new WP_Error( 'inventory_invalid_status', __( 'Seul un inventaire ouvert peut être actualisé.', 'localcommerce-manager' ) );
			}

			$items = get_post_meta( $inventory_id, '_lc_inventory_items', true );
			if ( ! is_array( $items ) ) {
				return new WP_Error( 'inventory_invalid_items', __( 'Les lignes de cet inventaire sont illisibles.', 'localcommerce-manager' ) );
			}

			foreach ( $items as $index => $item ) {
				if ( ! isset( $item['product_id'] ) || absint( $item['product_id'] ) !== $product_id ) {
					continue;
				}
				if ( ! empty( $item['applied'] ) ) {
					return new WP_Error( 'inventory_line_applied', __( 'Cette ligne est déjà rapprochée du stock.', 'localcommerce-manager' ) );
				}
				$product = get_post( $product_id );
				if ( ! $product || 'lc_product' !== $product->post_type || ! current_user_can( 'edit_post', $product_id ) || ! get_post_meta( $product_id, '_lc_stock_tracked', true ) ) {
					return new WP_Error( 'inventory_product_unavailable', __( 'Ce produit n’est plus disponible pour un inventaire.', 'localcommerce-manager' ) );
				}

				$current_quantity = absint( get_post_meta( $product_id, '_lc_stock_quantity', true ) );
				$items[ $index ]['system_quantity']  = $current_quantity;
				$items[ $index ]['threshold']        = absint( get_post_meta( $product_id, '_lc_stock_alert_threshold', true ) );
				$items[ $index ]['counted_quantity'] = null;
				unset( $items[ $index ]['counted_at'], $items[ $index ]['counted_by'], $items[ $index ]['last_error'] );
				update_post_meta( $inventory_id, '_lc_inventory_items', $items );
				$this->finish_variance_alert( $this->find_active_variance_alert( $inventory_id, $product_id ), 'resolved', __( 'Le stock de référence a été actualisé ; un nouveau comptage est requis.', 'localcommerce-manager' ) );

				return $current_quantity;
			}

			return new WP_Error( 'inventory_product_not_found', __( 'Ce produit ne fait pas partie de cet inventaire.', 'localcommerce-manager' ) );
		} finally {
			$this->release_lock( $lock );
		}
	}

	/**
	 * Clôture le comptage et rapproche les écarts avec le journal de stock.
	 *
	 * Les lignes déjà rapprochées sont ignorées pour permettre une reprise sûre.
	 *
	 * @param int $inventory_id Session.
	 * @return array|WP_Error
	 */
	public function finalize_inventory( $inventory_id ) {
		$inventory_id = absint( $inventory_id );
		$inventory    = get_post( $inventory_id );
		if ( ! current_user_can( 'manage_localcommerce' ) || ! $inventory || 'lc_inventory' !== $inventory->post_type ) {
			return new WP_Error( 'inventory_forbidden', __( 'Inventaire introuvable ou accès refusé.', 'localcommerce-manager' ) );
		}

		$lock = $this->acquire_lock( $inventory_id );
		if ( false === $lock ) {
			return new WP_Error( 'inventory_busy', __( 'Une opération est déjà en cours pour cet inventaire. Réessayez.', 'localcommerce-manager' ) );
		}

		try {
			if ( 'open' !== get_post_meta( $inventory_id, '_lc_inventory_status', true ) ) {
				return new WP_Error( 'inventory_invalid_status', __( 'Cet inventaire n’est pas ouvert ou a déjà été clôturé.', 'localcommerce-manager' ) );
			}

			$items = get_post_meta( $inventory_id, '_lc_inventory_items', true );
			if ( ! is_array( $items ) || ! $items ) {
				return new WP_Error( 'inventory_invalid_items', __( 'Les lignes de cet inventaire sont illisibles.', 'localcommerce-manager' ) );
			}

			foreach ( $items as $item ) {
				if ( empty( $item['applied'] ) && ( ! array_key_exists( 'counted_quantity', $item ) || null === $item['counted_quantity'] ) ) {
					return new WP_Error( 'inventory_not_all_counted', __( 'Enregistrez le comptage de chaque produit avant de clôturer.', 'localcommerce-manager' ) );
				}
			}

			$adjusted_count  = 0;
			$unchanged_count = 0;
			foreach ( $items as $index => $item ) {
				if ( ! empty( $item['applied'] ) ) {
					continue;
				}

				$product_id   = isset( $item['product_id'] ) ? absint( $item['product_id'] ) : 0;
				$stock_result = LocalCommerce_Stock::instance()->apply_inventory_count(
					$product_id,
					isset( $item['system_quantity'] ) ? absint( $item['system_quantity'] ) : 0,
					(int) $item['counted_quantity'],
					isset( $item['threshold'] ) ? absint( $item['threshold'] ) : 0,
					sprintf(
						/* translators: %d: inventory ID. */
						__( 'Inventaire physique LC-INV-%06d', 'localcommerce-manager' ),
						$inventory_id
					)
				);

				if ( is_wp_error( $stock_result ) ) {
					$items[ $index ]['last_error'] = $stock_result->get_error_code();
					update_post_meta( $inventory_id, '_lc_inventory_items', $items );
					update_post_meta( $inventory_id, '_lc_inventory_last_error', $stock_result->get_error_code() );
					update_post_meta( $inventory_id, '_lc_inventory_error_product_id', $product_id );
					return $stock_result;
				}

				$items[ $index ]['applied']    = true;
				$items[ $index ]['applied_at'] = current_time( 'mysql' );
				$items[ $index ]['applied_by'] = get_current_user_id();
				$items[ $index ]['delta']      = (int) $item['counted_quantity'] - absint( $item['system_quantity'] );
				unset( $items[ $index ]['last_error'] );
				if ( ! empty( $stock_result['unchanged'] ) ) {
					++$unchanged_count;
				} else {
					++$adjusted_count;
				}
				update_post_meta( $inventory_id, '_lc_inventory_items', $items );
				$this->finish_variance_alert( $this->find_active_variance_alert( $inventory_id, $product_id ), 'closed', __( 'L’écart a été intégré au stock lors de la clôture de l’inventaire.', 'localcommerce-manager' ) );
			}

			update_post_meta( $inventory_id, '_lc_inventory_status', 'completed' );
			update_post_meta( $inventory_id, '_lc_inventory_completed_at', current_time( 'mysql' ) );
			update_post_meta( $inventory_id, '_lc_inventory_completed_by', get_current_user_id() );
			delete_post_meta( $inventory_id, '_lc_inventory_last_error' );
			delete_post_meta( $inventory_id, '_lc_inventory_error_product_id' );

			return array(
				'adjusted'  => $adjusted_count,
				'unchanged' => $unchanged_count,
				'lines'     => count( $items ),
			);
		} finally {
			$this->release_lock( $lock );
		}
	}

	/**
	 * Annule un inventaire qui n'a encore appliqué aucun écart.
	 *
	 * @param int $inventory_id Session.
	 * @return true|WP_Error
	 */
	public function cancel_inventory( $inventory_id ) {
		$inventory_id = absint( $inventory_id );
		$inventory    = get_post( $inventory_id );
		if ( ! current_user_can( 'manage_localcommerce' ) || ! $inventory || 'lc_inventory' !== $inventory->post_type ) {
			return new WP_Error( 'inventory_forbidden', __( 'Inventaire introuvable ou accès refusé.', 'localcommerce-manager' ) );
		}

		$lock = $this->acquire_lock( $inventory_id );
		if ( false === $lock ) {
			return new WP_Error( 'inventory_busy', __( 'Une opération est déjà en cours pour cet inventaire. Réessayez.', 'localcommerce-manager' ) );
		}

		try {
			if ( 'open' !== get_post_meta( $inventory_id, '_lc_inventory_status', true ) ) {
				return new WP_Error( 'inventory_invalid_status', __( 'Seul un inventaire ouvert peut être annulé.', 'localcommerce-manager' ) );
			}
			$items = get_post_meta( $inventory_id, '_lc_inventory_items', true );
			if ( is_array( $items ) ) {
				foreach ( $items as $item ) {
					if ( ! empty( $item['applied'] ) ) {
						return new WP_Error( 'inventory_already_applied', __( 'Cet inventaire contient déjà des ajustements. Il ne peut plus être annulé.', 'localcommerce-manager' ) );
					}
				}
			}
			update_post_meta( $inventory_id, '_lc_inventory_status', 'cancelled' );
			update_post_meta( $inventory_id, '_lc_inventory_cancelled_at', current_time( 'mysql' ) );
			$this->finish_inventory_variance_alerts( $inventory_id, 'cancelled', __( 'L’inventaire a été annulé avant rapprochement.', 'localcommerce-manager' ) );
			return true;
		} finally {
			$this->release_lock( $lock );
		}
	}

	/**
	 * Traite la création d'un inventaire.
	 *
	 * @return void
	 */
	public function handle_create() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			wp_die( esc_html__( 'Vous ne pouvez pas créer un inventaire.', 'localcommerce-manager' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'lc_create_inventory', 'lc_inventory_nonce' );
		$category_id = isset( $_POST['category_id'] ) && is_scalar( $_POST['category_id'] ) ? absint( wp_unslash( $_POST['category_id'] ) ) : 0;
		$result = $this->create_inventory( $category_id );
		$this->redirect_admin( is_wp_error( $result ) ? 'error' : 'created', is_wp_error( $result ) ? 0 : $result, is_wp_error( $result ) ? $result->get_error_code() : '' );
	}

	/**
	 * Traite l'enregistrement d'une quantité comptée.
	 *
	 * @return void
	 */
	public function handle_save_count() {
		$inventory_id = isset( $_POST['inventory_id'] ) && is_scalar( $_POST['inventory_id'] ) ? absint( $_POST['inventory_id'] ) : 0;
		$product_id   = isset( $_POST['product_id'] ) && is_scalar( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$quantity     = isset( $_POST['counted_quantity'] ) && is_scalar( $_POST['counted_quantity'] ) ? wp_unslash( $_POST['counted_quantity'] ) : '';
		check_admin_referer( 'lc_save_inventory_count_' . $inventory_id . '_' . $product_id );
		$result = $this->save_counted_quantity( $inventory_id, $product_id, $quantity );
		$this->redirect_admin( is_wp_error( $result ) ? 'error' : 'count_saved', $inventory_id, is_wp_error( $result ) ? $result->get_error_code() : '' );
	}

	/**
	 * Actualise le stock de référence d'une ligne.
	 *
	 * @return void
	 */
	public function handle_refresh_line() {
		$inventory_id = isset( $_POST['inventory_id'] ) && is_scalar( $_POST['inventory_id'] ) ? absint( $_POST['inventory_id'] ) : 0;
		$product_id   = isset( $_POST['product_id'] ) && is_scalar( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		check_admin_referer( 'lc_refresh_inventory_line_' . $inventory_id . '_' . $product_id );
		$result = $this->refresh_inventory_line( $inventory_id, $product_id );
		$this->redirect_admin( is_wp_error( $result ) ? 'error' : 'line_refreshed', $inventory_id, is_wp_error( $result ) ? $result->get_error_code() : '' );
	}

	/**
	 * Traite la clôture d'un inventaire.
	 *
	 * @return void
	 */
	public function handle_finalize() {
		$inventory_id = isset( $_POST['inventory_id'] ) && is_scalar( $_POST['inventory_id'] ) ? absint( $_POST['inventory_id'] ) : 0;
		check_admin_referer( 'lc_finalize_inventory_' . $inventory_id );
		$result = $this->finalize_inventory( $inventory_id );
		$this->redirect_admin( is_wp_error( $result ) ? 'error' : 'completed', $inventory_id, is_wp_error( $result ) ? $result->get_error_code() : '' );
	}

	/**
	 * Traite l'annulation d'un inventaire.
	 *
	 * @return void
	 */
	public function handle_cancel() {
		$inventory_id = isset( $_POST['inventory_id'] ) && is_scalar( $_POST['inventory_id'] ) ? absint( $_POST['inventory_id'] ) : 0;
		check_admin_referer( 'lc_cancel_inventory_' . $inventory_id );
		$result = $this->cancel_inventory( $inventory_id );
		$this->redirect_admin( is_wp_error( $result ) ? 'error' : 'cancelled', $inventory_id, is_wp_error( $result ) ? $result->get_error_code() : '' );
	}

	/**
	 * Redirige vers l'écran des inventaires.
	 *
	 * @param string $notice Code de retour.
	 * @param int    $inventory_id Session concernée.
	 * @param string $error_code Erreur métier.
	 * @return void
	 */
	private function redirect_admin( $notice, $inventory_id = 0, $error_code = '' ) {
		$args = array(
			'page'             => 'localcommerce-inventories',
			'inventory_notice' => sanitize_key( $notice ),
		);
		if ( $inventory_id ) {
			$args['inventory_id'] = absint( $inventory_id );
		}
		if ( $error_code ) {
			$args['inventory_error'] = sanitize_key( $error_code );
		}
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Neutralise les cellules textuelles susceptibles d'être exécutées comme formules.
	 *
	 * Les valeurs numériques négatives restent numériques afin de conserver les écarts signés.
	 *
	 * @param mixed $value Valeur CSV.
	 * @return string
	 */
	private function sanitize_csv_cell( $value ) {
		if ( ! is_scalar( $value ) && null !== $value ) {
			return '';
		}

		$value = (string) $value;
		if ( ! is_numeric( $value ) && preg_match( '/^[\x00-\x20]*[=+\-@]/u', $value ) ) {
			$value = "'" . $value;
		}

		return $value;
	}

	/**
	 * Construit les lignes CSV d'une session d'inventaire.
	 *
	 * @param int $inventory_id Identifiant de l'inventaire.
	 * @return array|WP_Error
	 */
	private function get_inventory_export_rows( $inventory_id ) {
		$inventory_id = absint( $inventory_id );
		$inventory    = get_post( $inventory_id );
		if ( ! $inventory || 'lc_inventory' !== $inventory->post_type ) {
			return new WP_Error( 'inventory_not_found', __( 'Inventaire introuvable.', 'localcommerce-manager' ) );
		}

		$items = get_post_meta( $inventory_id, '_lc_inventory_items', true );
		if ( ! is_array( $items ) ) {
			return new WP_Error( 'inventory_invalid_items', __( 'Les lignes de cet inventaire sont illisibles.', 'localcommerce-manager' ) );
		}

		$status_labels = array(
			'open'      => __( 'En cours', 'localcommerce-manager' ),
			'completed' => __( 'Clôturé', 'localcommerce-manager' ),
			'cancelled' => __( 'Annulé', 'localcommerce-manager' ),
		);
		$status        = (string) get_post_meta( $inventory_id, '_lc_inventory_status', true );
		$status_label  = isset( $status_labels[ $status ] ) ? $status_labels[ $status ] : __( 'Inconnu', 'localcommerce-manager' );
		$reference     = sprintf( 'LC-INV-%06d', $inventory_id );
		$created_at    = (string) get_post_meta( $inventory_id, '_lc_inventory_created_at', true );
		$completed_at  = (string) get_post_meta( $inventory_id, '_lc_inventory_completed_at', true );
		if ( '' === $created_at ) {
			$created_at = (string) $inventory->post_date;
		}

		$rows = array();
		foreach ( $items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$product_id       = isset( $item['product_id'] ) ? absint( $item['product_id'] ) : 0;
			$product_name     = isset( $item['product_name'] ) ? (string) $item['product_name'] : '';
			$system_quantity  = isset( $item['system_quantity'] ) ? absint( $item['system_quantity'] ) : 0;
			$counted          = array_key_exists( 'counted_quantity', $item ) && null !== $item['counted_quantity'];
			$counted_quantity = $counted ? absint( $item['counted_quantity'] ) : '';
			$applied          = ! empty( $item['applied'] );
			$delta            = $counted ? ( $counted_quantity - $system_quantity ) : '';
			if ( $applied && isset( $item['delta'] ) ) {
				$delta = (int) $item['delta'];
			}

			$product = $product_id ? get_post( $product_id ) : null;
			if ( $applied ) {
				$line_status = __( 'Rapproché', 'localcommerce-manager' );
			} elseif ( ! $product || 'lc_product' !== $product->post_type || ! get_post_meta( $product_id, '_lc_stock_tracked', true ) ) {
				$line_status = __( 'Produit indisponible', 'localcommerce-manager' );
			} elseif ( absint( get_post_meta( $product_id, '_lc_stock_quantity', true ) ) !== $system_quantity ) {
				$line_status = __( 'À recompter (stock modifié)', 'localcommerce-manager' );
			} elseif ( ! $counted ) {
				$line_status = __( 'À compter', 'localcommerce-manager' );
			} else {
				$line_status = __( 'À rapprocher', 'localcommerce-manager' );
			}

			$counted_user = ! empty( $item['counted_by'] ) ? get_userdata( absint( $item['counted_by'] ) ) : false;
			$applied_user = ! empty( $item['applied_by'] ) ? get_userdata( absint( $item['applied_by'] ) ) : false;
			$row = array(
				$reference,
				$status_label,
				$created_at,
				$product_name,
				$system_quantity,
				$counted_quantity,
				$delta,
				isset( $item['counted_at'] ) ? (string) $item['counted_at'] : '',
				$counted_user ? $counted_user->display_name : '',
				isset( $item['applied_at'] ) ? (string) $item['applied_at'] : '',
				$applied_user ? $applied_user->display_name : '',
				$completed_at,
				$line_status,
			);

			$row[]   = $product_id;
			$rows[] = array_map( array( $this, 'sanitize_csv_cell' ), $row );
		}

		return $rows;
	}

	/**
	 * Exporte une session d'inventaire en CSV UTF-8.
	 *
	 * @return void
	 */
	public function export_inventory_csv() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			wp_die( esc_html__( 'Vous ne pouvez pas exporter cet inventaire.', 'localcommerce-manager' ), '', array( 'response' => 403 ) );
		}

		$inventory_id = isset( $_GET['inventory_id'] ) && is_scalar( $_GET['inventory_id'] )
			? absint( wp_unslash( $_GET['inventory_id'] ) )
			: 0;
		check_admin_referer( 'lc_export_inventory_csv_' . $inventory_id );

		$rows = $this->get_inventory_export_rows( $inventory_id );
		if ( is_wp_error( $rows ) ) {
			wp_die( esc_html( $rows->get_error_message() ), '', array( 'response' => 404 ) );
		}
		if ( headers_sent() ) {
			wp_die( esc_html__( 'Le téléchargement CSV ne peut pas commencer car des données ont déjà été envoyées.', 'localcommerce-manager' ) );
		}

		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="localcommerce-inventaire-' . absint( $inventory_id ) . '-' . current_datetime()->format( 'Y-m-d-His' ) . '.csv"' );
		header( 'X-Content-Type-Options: nosniff' );

		$output = fopen( 'php://output', 'w' );
		if ( false === $output ) {
			wp_die( esc_html__( 'Impossible de générer le fichier CSV.', 'localcommerce-manager' ) );
		}

		fwrite( $output, "\xEF\xBB\xBF" );
		fputcsv(
			$output,
			array(
				'Référence inventaire',
				'Statut inventaire',
				'Début de l’inventaire',
				'Produit',
				'Stock initial',
				'Quantité comptée',
				'Écart',
				'Date du comptage',
				'Compté par',
				'Date de rapprochement',
				'Rapproché par',
				'Date de clôture',
				'État de la ligne',
				'Identifiant produit',
			),
			';',
			'"',
			''
		);

		foreach ( $rows as $row ) {
			fputcsv( $output, $row, ';', '"', '' );
		}

		fclose( $output );
		exit;
	}


	/**
	 * Valide un filtre de date transmis à l'export global.
	 *
	 * @param string $key Nom du paramètre GET.
	 * @return string|WP_Error
	 */
	private function get_inventory_export_date_filter( $key ) {
		if ( ! isset( $_GET[ $key ] ) || ! is_scalar( $_GET[ $key ] ) ) {
			return '';
		}

		$value = sanitize_text_field( wp_unslash( $_GET[ $key ] ) );
		if ( '' === $value ) {
			return '';
		}

		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/D', $value ) ) {
			return new WP_Error( 'inventory_export_invalid_date', __( 'Le format des dates doit être AAAA-MM-JJ.', 'localcommerce-manager' ) );
		}

		$date_parts = array_map( 'absint', explode( '-', $value ) );
		if ( ! wp_checkdate( $date_parts[1], $date_parts[2], $date_parts[0], $value ) ) {
			return new WP_Error( 'inventory_export_invalid_date', __( 'Une date sélectionnée est invalide.', 'localcommerce-manager' ) );
		}

		return $value;
	}

	/**
	 * Retourne tous les identifiants d'inventaire correspondant aux filtres.
	 *
	 * La requête est indépendante des 30 sessions affichées dans l'administration.
	 *
	 * @param string $date_from Date de début inclusive (AAAA-MM-JJ).
	 * @param string $date_to Date de fin inclusive (AAAA-MM-JJ).
	 * @param string $status Statut ou "all".
	 * @return int[]|WP_Error
	 */
	private function get_inventory_ids_for_export( $date_from = '', $date_to = '', $status = 'all' ) {
		$allowed_statuses = array( 'all', 'open', 'completed', 'cancelled' );
		if ( ! in_array( $status, $allowed_statuses, true ) ) {
			return new WP_Error( 'inventory_export_invalid_status', __( 'Le statut sélectionné est invalide.', 'localcommerce-manager' ) );
		}
		if ( '' !== $date_from && '' !== $date_to && $date_from > $date_to ) {
			return new WP_Error( 'inventory_export_invalid_period', __( 'La date de début doit précéder ou être égale à la date de fin.', 'localcommerce-manager' ) );
		}

		$args = array(
			'post_type'              => 'lc_inventory',
			'post_status'            => 'private',
			'posts_per_page'         => -1,
			'fields'                 => 'ids',
			'orderby'                => array( 'date' => 'ASC', 'ID' => 'ASC' ),
			'order'                  => 'ASC',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		);

		if ( '' !== $date_from || '' !== $date_to ) {
			$date_query = array( 'inclusive' => true );
			if ( '' !== $date_from ) {
				$date_query['after'] = $date_from;
			}
			if ( '' !== $date_to ) {
				$date_query['before'] = $date_to;
			}
			$args['date_query'] = array( $date_query );
		}

		if ( 'all' !== $status ) {
			$args['meta_query'] = array(
				array(
					'key'     => '_lc_inventory_status',
					'value'   => $status,
					'compare' => '=',
				),
			);
		}

		$inventory_ids = get_posts( $args );
		return array_map( 'absint', $inventory_ids );
	}

	/**
	 * Exporte l'ensemble des inventaires en un seul CSV chronologique.
	 *
	 * @return void
	 */
	public function export_inventories_csv() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			wp_die( esc_html__( 'Vous ne pouvez pas exporter les inventaires.', 'localcommerce-manager' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'lc_export_inventories_csv' );

		$date_from = $this->get_inventory_export_date_filter( 'date_from' );
		$date_to   = $this->get_inventory_export_date_filter( 'date_to' );
		if ( is_wp_error( $date_from ) || is_wp_error( $date_to ) ) {
			$error = is_wp_error( $date_from ) ? $date_from : $date_to;
			wp_die( esc_html( $error->get_error_message() ), '', array( 'response' => 400 ) );
		}

		$status = isset( $_GET['status'] ) && is_scalar( $_GET['status'] )
			? sanitize_key( wp_unslash( $_GET['status'] ) )
			: 'all';
		if ( ! in_array( $status, array( 'all', 'open', 'completed', 'cancelled' ), true ) ) {
			wp_die( esc_html__( 'Le statut sélectionné est invalide.', 'localcommerce-manager' ), '', array( 'response' => 400 ) );
		}

		$inventory_ids = $this->get_inventory_ids_for_export( $date_from, $date_to, $status );
		if ( is_wp_error( $inventory_ids ) ) {
			wp_die( esc_html( $inventory_ids->get_error_message() ), '', array( 'response' => 400 ) );
		}
		if ( headers_sent() ) {
			wp_die( esc_html__( 'Le téléchargement CSV ne peut pas commencer car des données ont déjà été envoyées.', 'localcommerce-manager' ) );
		}

		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="localcommerce-inventaires-globaux-' . current_datetime()->format( 'Y-m-d-His' ) . '.csv"' );
		header( 'X-Content-Type-Options: nosniff' );

		$output = fopen( 'php://output', 'w' );
		if ( false === $output ) {
			wp_die( esc_html__( 'Impossible de générer le fichier CSV.', 'localcommerce-manager' ) );
		}

		fwrite( $output, "\xEF\xBB\xBF" );
		fputcsv(
			$output,
			array(
				'Référence inventaire',
				'Statut inventaire',
				'Début de l’inventaire',
				'Produit',
				'Stock initial',
				'Quantité comptée',
				'Écart',
				'Date du comptage',
				'Compté par',
				'Date de rapprochement',
				'Rapproché par',
				'Date de clôture',
				'État de la ligne',
				'Identifiant produit',
			),
			';',
			'"',
			''
		);

		foreach ( $inventory_ids as $inventory_id ) {
			$rows = $this->get_inventory_export_rows( $inventory_id );
			if ( is_wp_error( $rows ) ) {
				$inventory  = get_post( $inventory_id );
				$created_at = $inventory ? (string) $inventory->post_date : '';
				$error_row  = array(
					sprintf( 'LC-INV-%06d', $inventory_id ),
					__( 'Données illisibles', 'localcommerce-manager' ),
					$created_at,
					'',
					'',
					'',
					'',
					'',
					'',
					'',
					'',
					'',
					__( 'Lignes illisibles', 'localcommerce-manager' ),
					'',
				);
				fputcsv( $output, array_map( array( $this, 'sanitize_csv_cell' ), $error_row ), ';', '"', '' );
				continue;
			}

			foreach ( $rows as $row ) {
				fputcsv( $output, $row, ';', '"', '' );
			}
		}

		fclose( $output );
		exit;
	}


	/**
	 * Construit les séries historiques par produit pour le comparateur.
	 *
	 * @return array
	 */
	private function get_inventory_comparison_data() {
		$inventories = get_posts(
			array(
				'post_type'              => 'lc_inventory',
				'post_status'            => 'private',
				'posts_per_page'         => -1,
				'orderby'                => 'date',
				'order'                  => 'ASC',
				'no_found_rows'          => true,
				'update_post_meta_cache' => true,
				'update_post_term_cache' => false,
			)
		);
		$status_labels = array(
			'open'      => __( 'En cours', 'localcommerce-manager' ),
			'completed' => __( 'Clôturé', 'localcommerce-manager' ),
			'cancelled' => __( 'Annulé', 'localcommerce-manager' ),
		);
		$products = array();

		foreach ( $inventories as $inventory ) {
			$inventory_id = absint( $inventory->ID );
			$items = get_post_meta( $inventory_id, '_lc_inventory_items', true );
			if ( ! is_array( $items ) ) {
				continue;
			}
			$status = (string) get_post_meta( $inventory_id, '_lc_inventory_status', true );
			$status_label = isset( $status_labels[ $status ] ) ? $status_labels[ $status ] : __( 'Inconnu', 'localcommerce-manager' );
			$created_at = (string) get_post_meta( $inventory_id, '_lc_inventory_created_at', true );
			if ( '' === $created_at ) {
				$created_at = (string) $inventory->post_date;
			}

			foreach ( $items as $item ) {
				if ( ! is_array( $item ) || empty( $item['product_id'] ) ) {
					continue;
				}
				$product_id = absint( $item['product_id'] );
				$product_name = isset( $item['product_name'] ) ? sanitize_text_field( $item['product_name'] ) : '';
				if ( ! $product_id || '' === $product_name ) {
					continue;
				}
				if ( ! isset( $products[ $product_id ] ) ) {
					$products[ $product_id ] = array(
						'product_id'   => $product_id,
						'product_name' => $product_name,
						'sessions'    => array(),
					);
				} else {
					$products[ $product_id ]['product_name'] = $product_name;
				}

				$has_count = array_key_exists( 'counted_quantity', $item ) && null !== $item['counted_quantity'];
				$system_quantity = isset( $item['system_quantity'] ) ? absint( $item['system_quantity'] ) : 0;
				$counted_quantity = $has_count ? absint( $item['counted_quantity'] ) : null;
				$delta = $has_count ? $counted_quantity - $system_quantity : null;
				if ( ! empty( $item['applied'] ) && isset( $item['delta'] ) ) {
					$delta = (int) $item['delta'];
				}
				$line_status = ! empty( $item['applied'] )
					? __( 'Rapproché', 'localcommerce-manager' )
					: ( $has_count ? __( 'Compté, non rapproché', 'localcommerce-manager' ) : __( 'À compter', 'localcommerce-manager' ) );

				$products[ $product_id ]['sessions'][] = array(
					'inventory_id'     => $inventory_id,
					'reference'        => sprintf( 'LC-INV-%06d', $inventory_id ),
					'date'             => $created_at,
					'status'           => $status,
					'status_label'     => $status_label,
					'line_status'      => $line_status,
					'system_quantity'  => $system_quantity,
					'counted_quantity' => $counted_quantity,
					'delta'            => $delta,
				);
			}
		}

		$products = array_values( $products );
		foreach ( $products as &$product ) {
			usort(
				$product['sessions'],
				static function ( $left, $right ) {
					$order = strcmp( $left['date'], $right['date'] );
					return 0 !== $order ? $order : ( $left['inventory_id'] <=> $right['inventory_id'] );
				}
			);
		}
		unset( $product );
		usort(
			$products,
			static function ( $left, $right ) {
				$order = strcasecmp( $left['product_name'], $right['product_name'] );
				return 0 !== $order ? $order : ( $left['product_id'] <=> $right['product_id'] );
			}
		);
		return $products;
	}

	/**
	 * Affiche une notification de retour.
	 *
	 * @return void
	 */
	private function render_notice() {
		$notice = isset( $_GET['inventory_notice'] ) && is_string( $_GET['inventory_notice'] ) ? sanitize_key( wp_unslash( $_GET['inventory_notice'] ) ) : '';
		$error  = isset( $_GET['inventory_error'] ) && is_string( $_GET['inventory_error'] ) ? sanitize_key( wp_unslash( $_GET['inventory_error'] ) ) : '';
		$messages = array(
			'created'        => array( 'success', __( 'Inventaire créé. Les quantités de départ sont enregistrées ; vous pouvez commencer le comptage.', 'localcommerce-manager' ) ),
			'count_saved'    => array( 'success', __( 'Quantité comptée enregistrée.', 'localcommerce-manager' ) ),
			'line_refreshed' => array( 'success', __( 'Stock de référence actualisé. Recomptez ce produit avant de clôturer.', 'localcommerce-manager' ) ),
			'completed'      => array( 'success', __( 'Inventaire clôturé. Les écarts ont été intégrés au journal de stock.', 'localcommerce-manager' ) ),
			'cancelled'      => array( 'success', __( 'Inventaire annulé sans modifier le stock.', 'localcommerce-manager' ) ),
		);
		if ( isset( $messages[ $notice ] ) ) {
			printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $messages[ $notice ][0] ), esc_html( $messages[ $notice ][1] ) );
			return;
		}
		if ( 'error' !== $notice ) {
			return;
		}

		$error_messages = array(
			'inventory_no_products'       => __( 'Aucun produit avec suivi de stock actif ne correspond à ce périmètre.', 'localcommerce-manager' ),
			'inventory_too_many_products' => __( 'La limite de 500 produits est atteinte. Répartissez le comptage par catégorie.', 'localcommerce-manager' ),
			'inventory_invalid_category'  => __( 'La catégorie sélectionnée est invalide.', 'localcommerce-manager' ),
			'inventory_invalid_count'     => __( 'La quantité doit être un entier compris entre 0 et 1 000 000.', 'localcommerce-manager' ),
			'inventory_not_all_counted'   => __( 'Tous les produits doivent être comptés avant la clôture.', 'localcommerce-manager' ),
			'inventory_busy'              => __( 'Une autre opération est en cours sur cet inventaire. Réessayez.', 'localcommerce-manager' ),
			'inventory_invalid_status'    => __( 'Cet inventaire n’est plus ouvert.', 'localcommerce-manager' ),
			'inventory_line_applied'      => __( 'Cette ligne a déjà été rapprochée du stock.', 'localcommerce-manager' ),
			'inventory_already_applied'   => __( 'Un inventaire ayant déjà appliqué des écarts ne peut pas être annulé.', 'localcommerce-manager' ),
			'inventory_product_unavailable' => __( 'Un produit de cet inventaire n’est plus disponible ou modifiable.', 'localcommerce-manager' ),
			'stock_inventory_conflict'    => __( 'Le stock a changé depuis le début du comptage. Actualisez cette ligne et recomptez le produit avant de relancer la clôture.', 'localcommerce-manager' ),
			'stock_inventory_untracked'   => __( 'Le suivi de stock de ce produit a été désactivé. Vérifiez le produit avant de continuer.', 'localcommerce-manager' ),
			'stock_busy'                  => __( 'Une opération de stock est en cours. Réessayez.', 'localcommerce-manager' ),
			'stock_movement_failed'       => __( 'Le mouvement de stock n’a pas pu être enregistré.', 'localcommerce-manager' ),
			'stock_forbidden'             => __( 'Vous ne disposez plus des droits nécessaires sur un produit de cet inventaire.', 'localcommerce-manager' ),
		);
		$message = isset( $error_messages[ $error ] ) ? $error_messages[ $error ] : __( 'L’opération n’a pas pu être effectuée. Vérifiez le comptage et réessayez.', 'localcommerce-manager' );
		printf( '<div class="notice notice-error is-dismissible"><p>%s</p></div>', esc_html( $message ) );
	}

	/**
	 * Affiche l'écran des inventaires physiques.
	 *
	 * @return void
	 */
	public function render_admin_page() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			wp_die( esc_html__( 'Vous ne disposez pas des droits nécessaires.', 'localcommerce-manager' ) );
		}

		$comparison_data = $this->get_inventory_comparison_data();
		$comparison_data_json = wp_json_encode( $comparison_data, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT );
		if ( ! is_string( $comparison_data_json ) ) {
			$comparison_data_json = '[]';
		}

		$inventories = get_posts(
			array(
				'post_type'              => 'lc_inventory',
				'post_status'            => 'private',
				'posts_per_page'         => 30,
				'orderby'                => 'date',
				'order'                  => 'DESC',
				'update_post_meta_cache' => true,
				'update_post_term_cache' => false,
			)
		);
		$categories = taxonomy_exists( 'lc_product_category' ) ? get_terms(
			array(
				'taxonomy'   => 'lc_product_category',
				'hide_empty' => false,
			)
		) : array();
		if ( is_wp_error( $categories ) ) {
			$categories = array();
		}
		$status_labels = array(
			'open'      => __( 'En cours', 'localcommerce-manager' ),
			'completed' => __( 'Clôturé', 'localcommerce-manager' ),
			'cancelled' => __( 'Annulé', 'localcommerce-manager' ),
		);
		$alert_settings = $this->get_variance_alert_settings();
		$alert_summary  = $this->get_variance_alert_summary();
		$inventory_status_counts = array( 'open' => 0, 'completed' => 0, 'cancelled' => 0 );
		foreach ( $inventories as $inventory_record ) {
			$inventory_record_status = sanitize_key( get_post_meta( $inventory_record->ID, '_lc_inventory_status', true ) );
			if ( isset( $inventory_status_counts[ $inventory_record_status ] ) ) {
				++$inventory_status_counts[ $inventory_record_status ];
			}
		}
		?>
		<div class="wrap lc-admin lc-inventories">
			<header class="lc-page-header lc-inventory-header">
				<div>
					<p class="lc-eyebrow"><?php esc_html_e( 'CONTRÔLE ET FIABILITÉ DU STOCK', 'localcommerce-manager' ); ?></p>
					<h1><?php esc_html_e( 'Inventaires physiques', 'localcommerce-manager' ); ?></h1>
					<p><?php esc_html_e( 'Comparez les quantités réellement présentes aux stocks théoriques, puis enregistrez les écarts avec leur historique.', 'localcommerce-manager' ); ?></p>
				</div>
				<a class="button button-primary" href="#lc-inventory-create"><?php esc_html_e( 'Démarrer un inventaire', 'localcommerce-manager' ); ?></a>
			</header>

			<?php $this->render_notice(); ?>

			<section class="lc-inventory-overview" aria-label="<?php esc_attr_e( 'Synthèse des inventaires', 'localcommerce-manager' ); ?>">
				<button type="button" class="lc-inventory-kpi" data-inventory-filter-button="open" aria-pressed="false">
					<span><?php esc_html_e( 'En cours', 'localcommerce-manager' ); ?></span>
					<strong><?php echo esc_html( number_format_i18n( $inventory_status_counts['open'] ) ); ?></strong>
					<small><?php esc_html_e( 'Reprendre un comptage', 'localcommerce-manager' ); ?></small>
				</button>
				<button type="button" class="lc-inventory-kpi" data-inventory-filter-button="completed" aria-pressed="false">
					<span><?php esc_html_e( 'Clôturés', 'localcommerce-manager' ); ?></span>
					<strong><?php echo esc_html( number_format_i18n( $inventory_status_counts['completed'] ) ); ?></strong>
					<small><?php esc_html_e( 'Consulter les rapprochements', 'localcommerce-manager' ); ?></small>
				</button>
				<button type="button" class="lc-inventory-kpi" data-inventory-filter-button="cancelled" aria-pressed="false">
					<span><?php esc_html_e( 'Annulés', 'localcommerce-manager' ); ?></span>
					<strong><?php echo esc_html( number_format_i18n( $inventory_status_counts['cancelled'] ) ); ?></strong>
					<small><?php esc_html_e( 'Consulter l’historique', 'localcommerce-manager' ); ?></small>
				</button>
				<a class="lc-inventory-kpi lc-inventory-kpi--alerts" href="<?php echo esc_url( admin_url( 'admin.php?page=localcommerce-inventory-alerts' ) ); ?>">
					<span><?php esc_html_e( 'Alertes à traiter', 'localcommerce-manager' ); ?></span>
					<strong><?php echo esc_html( number_format_i18n( $alert_summary['active_count'] ) ); ?></strong>
					<small><?php esc_html_e( 'Seuil actif : ', 'localcommerce-manager' ); ?><?php echo esc_html( number_format_i18n( $alert_summary['threshold'] ) ); ?> <?php esc_html_e( 'unité(s) · Voir les alertes', 'localcommerce-manager' ); ?></small>
				</a>
			</section>


			<section class="lc-form-card lc-inventory-export-all" aria-labelledby="lc-inventory-export-all-title">
				<h2 id="lc-inventory-export-all-title"><?php esc_html_e( 'Exporter l’historique consolidé', 'localcommerce-manager' ); ?></h2>
				<p><?php esc_html_e( 'Regroupez les lignes de plusieurs inventaires dans un seul CSV chronologique. Les mêmes produits conservent leur identifiant pour faciliter les comparaisons entre périodes.', 'localcommerce-manager' ); ?></p>
				<form method="get" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="lc_export_inventories_csv">
					<?php wp_nonce_field( 'lc_export_inventories_csv' ); ?>
					<div class="lc-inventory-export-filters">
						<p>
							<label for="lc-inventory-export-from"><?php esc_html_e( 'Du', 'localcommerce-manager' ); ?></label>
							<input id="lc-inventory-export-from" type="date" name="date_from" value="">
						</p>
						<p>
							<label for="lc-inventory-export-to"><?php esc_html_e( 'Au', 'localcommerce-manager' ); ?></label>
							<input id="lc-inventory-export-to" type="date" name="date_to" value="">
						</p>
						<p>
							<label for="lc-inventory-export-status"><?php esc_html_e( 'Statut', 'localcommerce-manager' ); ?></label>
							<select id="lc-inventory-export-status" name="status">
								<option value="all"><?php esc_html_e( 'Tous les inventaires', 'localcommerce-manager' ); ?></option>
								<option value="open"><?php esc_html_e( 'En cours', 'localcommerce-manager' ); ?></option>
								<option value="completed"><?php esc_html_e( 'Clôturés', 'localcommerce-manager' ); ?></option>
								<option value="cancelled"><?php esc_html_e( 'Annulés', 'localcommerce-manager' ); ?></option>
							</select>
						</p>
					</div>
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Exporter l’historique CSV', 'localcommerce-manager' ); ?></button>
				</form>
			</section>


			<section class="lc-form-card lc-inventory-comparison" data-lc-inventory-comparison data-today="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" aria-labelledby="lc-inventory-comparison-title">
				<div class="lc-inventory-comparison__heading">
					<p class="lc-eyebrow"><?php esc_html_e( 'ANALYSE HISTORIQUE', 'localcommerce-manager' ); ?></p>
					<h2 id="lc-inventory-comparison-title"><?php esc_html_e( 'Comparer les stocks par produit', 'localcommerce-manager' ); ?></h2>
					<p><?php esc_html_e( 'Comparez les stocks théoriques et comptés de plusieurs sessions, puis suivez les écarts individuels et cumulés.', 'localcommerce-manager' ); ?></p>
				</div>
				<?php if ( $comparison_data ) : ?>
					<div class="lc-inventory-comparison__product-filter">
						<label for="lc-inventory-comparison-product"><?php esc_html_e( 'Produit à comparer', 'localcommerce-manager' ); ?></label>
						<select id="lc-inventory-comparison-product" data-comparison-product>
							<?php foreach ( $comparison_data as $comparison_product ) : ?>
								<option value="<?php echo esc_attr( (string) $comparison_product['product_id'] ); ?>"><?php echo esc_html( $comparison_product['product_name'] ); ?> · #<?php echo esc_html( (string) $comparison_product['product_id'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
<div class="lc-inventory-comparison__period" aria-label="<?php esc_attr_e( 'Filtrer les inventaires par période', 'localcommerce-manager' ); ?>">
  <div class="lc-inventory-comparison__period-heading">
    <h3><?php esc_html_e( 'Période des inventaires', 'localcommerce-manager' ); ?></h3>
    <p class="description" data-comparison-period-status aria-live="polite"></p>
  </div>
  <div class="lc-inventory-comparison__period-presets" role="group" aria-label="<?php esc_attr_e( 'Raccourcis de période', 'localcommerce-manager' ); ?>">
    <button type="button" class="button" data-period-preset="7d" aria-pressed="false"><?php esc_html_e( '7 jours', 'localcommerce-manager' ); ?></button>
    <button type="button" class="button" data-period-preset="30d" aria-pressed="false"><?php esc_html_e( '30 jours', 'localcommerce-manager' ); ?></button>
    <button type="button" class="button" data-period-preset="90d" aria-pressed="false"><?php esc_html_e( '90 jours', 'localcommerce-manager' ); ?></button>
    <button type="button" class="button" data-period-preset="6m" aria-pressed="false"><?php esc_html_e( '6 mois', 'localcommerce-manager' ); ?></button>
    <button type="button" class="button" data-period-preset="12m" aria-pressed="false"><?php esc_html_e( '12 mois', 'localcommerce-manager' ); ?></button>
    <button type="button" class="button" data-period-preset="all" aria-pressed="true"><?php esc_html_e( 'Tout l’historique', 'localcommerce-manager' ); ?></button>
  </div>
  <div class="lc-inventory-comparison__period-custom">
    <label for="lc-inventory-comparison-from"><?php esc_html_e( 'Du', 'localcommerce-manager' ); ?>
      <input id="lc-inventory-comparison-from" type="date" data-period-from>
    </label>
    <label for="lc-inventory-comparison-to"><?php esc_html_e( 'Au', 'localcommerce-manager' ); ?>
      <input id="lc-inventory-comparison-to" type="date" data-period-to>
    </label>
    <button type="button" class="button button-primary" data-period-apply><?php esc_html_e( 'Appliquer la période', 'localcommerce-manager' ); ?></button>
  </div>
</div>
<div class="lc-inventory-comparison__status-filter">
  <label for="lc-inventory-comparison-status"><?php esc_html_e( 'Statut des inventaires', 'localcommerce-manager' ); ?></label>
  <select id="lc-inventory-comparison-status" data-comparison-status>
    <option value="all"><?php esc_html_e( 'Tous les statuts', 'localcommerce-manager' ); ?></option>
    <option value="open"><?php esc_html_e( 'En cours', 'localcommerce-manager' ); ?></option>
    <option value="completed"><?php esc_html_e( 'Clôturés', 'localcommerce-manager' ); ?></option>
    <option value="cancelled"><?php esc_html_e( 'Annulés', 'localcommerce-manager' ); ?></option>
  </select>
</div>
					<div class="lc-inventory-comparison__picker">
						<div class="lc-inventory-comparison__picker-heading">
							<div><h3><?php esc_html_e( 'Sessions à comparer', 'localcommerce-manager' ); ?></h3><p class="description"><?php esc_html_e( 'Les huit sessions les plus récentes sont présélectionnées. Ajustez la sélection selon la période souhaitée.', 'localcommerce-manager' ); ?></p></div>
							<div class="lc-inventory-comparison__picker-actions">
								<button type="button" class="button" data-comparison-select-all><?php esc_html_e( 'Tout sélectionner', 'localcommerce-manager' ); ?></button>
								<button type="button" class="button" data-comparison-select-none><?php esc_html_e( 'Tout désélectionner', 'localcommerce-manager' ); ?></button>
								<button type="button" class="button button-primary" data-comparison-export disabled><?php esc_html_e( 'Exporter la comparaison CSV', 'localcommerce-manager' ); ?></button>
							</div>
						</div>
						<div class="lc-inventory-comparison__session-options" data-comparison-sessions role="group" aria-label="<?php esc_attr_e( 'Sessions à comparer', 'localcommerce-manager' ); ?>"></div>
						<p class="description" data-comparison-selection-count aria-live="polite"></p>
					</div>
					<div class="lc-inventory-comparison__summary" aria-live="polite">
						<div class="lc-inventory-comparison__metric"><span><?php esc_html_e( 'Sessions sélectionnées', 'localcommerce-manager' ); ?></span><strong data-metric-sessions>0</strong></div>
						<div class="lc-inventory-comparison__metric"><span><?php esc_html_e( 'Évolution des comptages', 'localcommerce-manager' ); ?></span><strong data-metric-evolution>—</strong><small data-metric-evolution-change></small></div>
						<div class="lc-inventory-comparison__metric"><span><?php esc_html_e( 'Écart cumulé constaté', 'localcommerce-manager' ); ?></span><strong data-metric-cumulative>—</strong><small><?php esc_html_e( 'Somme des écarts des sessions sélectionnées', 'localcommerce-manager' ); ?></small></div>
					</div>
					<div class="lc-inventory-comparison__charts">
						<article class="lc-inventory-comparison__chart-card">
							<h3><?php esc_html_e( 'Évolution des quantités', 'localcommerce-manager' ); ?></h3>
							<p class="description"><?php esc_html_e( 'Stock théorique au lancement et quantité réellement comptée.', 'localcommerce-manager' ); ?></p>
							<div class="lc-inventory-comparison__chart" data-chart-stock></div>
							<div class="lc-inventory-comparison__legend"><span><i class="is-theoretical" aria-hidden="true"></i><?php esc_html_e( 'Stock théorique', 'localcommerce-manager' ); ?></span><span><i class="is-counted" aria-hidden="true"></i><?php esc_html_e( 'Quantité comptée', 'localcommerce-manager' ); ?></span></div>
						</article>
						<article class="lc-inventory-comparison__chart-card">
							<h3><?php esc_html_e( 'Écarts par session et cumul', 'localcommerce-manager' ); ?></h3>
							<p class="description"><?php esc_html_e( 'Barres : écart constaté. Courbe : somme progressive des écarts.', 'localcommerce-manager' ); ?></p>
							<div class="lc-inventory-comparison__chart" data-chart-delta></div>
							<div class="lc-inventory-comparison__legend"><span><i class="is-positive" aria-hidden="true"></i><?php esc_html_e( 'Écart positif', 'localcommerce-manager' ); ?></span><span><i class="is-negative" aria-hidden="true"></i><?php esc_html_e( 'Écart négatif', 'localcommerce-manager' ); ?></span><span><i class="is-cumulative" aria-hidden="true"></i><?php esc_html_e( 'Écart cumulé', 'localcommerce-manager' ); ?></span></div>
						</article>
					</div>
					<div class="lc-table-wrap lc-inventory-comparison__table-wrap">
						<table class="widefat striped lc-inventory-comparison__table" data-comparison-table>
							<thead><tr><th><?php esc_html_e( 'Date', 'localcommerce-manager' ); ?></th><th><?php esc_html_e( 'Inventaire', 'localcommerce-manager' ); ?></th><th><?php esc_html_e( 'Statut', 'localcommerce-manager' ); ?></th><th><?php esc_html_e( 'Stock théorique', 'localcommerce-manager' ); ?></th><th><?php esc_html_e( 'Quantité comptée', 'localcommerce-manager' ); ?></th><th><?php esc_html_e( 'Écart', 'localcommerce-manager' ); ?></th><th><?php esc_html_e( 'Écart cumulé', 'localcommerce-manager' ); ?></th></tr></thead>
							<tbody></tbody>
						</table>
					</div>
					<p class="description lc-inventory-comparison__method-note"><?php esc_html_e( 'Le cumul additionne les écarts observés dans les sessions choisies. Il ne reconstitue pas le stock courant et ne remplace pas le journal des ventes ou des mouvements intervenus entre deux inventaires.', 'localcommerce-manager' ); ?></p>
					<p class="lc-empty-state lc-inventory-comparison__empty" data-comparison-empty hidden><?php esc_html_e( 'Sélectionnez au moins une session pour afficher les résultats.', 'localcommerce-manager' ); ?></p>
				<?php else : ?>
					<div class="lc-empty-state"><span class="dashicons dashicons-chart-line" aria-hidden="true"></span><h3><?php esc_html_e( 'Historique insuffisant', 'localcommerce-manager' ); ?></h3><p><?php esc_html_e( 'Le comparateur sera disponible dès qu’un inventaire contiendra des produits suivis.', 'localcommerce-manager' ); ?></p></div>
				<?php endif; ?>
				<script type="application/json" id="lc-inventory-comparison-data"><?php
					// JSON_HEX_* prevents HTML/script termination in this non-executable data block.
					echo $comparison_data_json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				?></script>
			</section>

			<section class="lc-inventory-list" id="lc-inventory-list" aria-labelledby="lc-inventory-list-title">
				<div class="lc-dashboard-section__heading">
					<div>
						<h2 id="lc-inventory-list-title"><?php esc_html_e( 'Comptages et historique', 'localcommerce-manager' ); ?></h2>
						<p><?php esc_html_e( 'Les quantités de départ sont figées au lancement. Les mouvements intervenus pendant le comptage sont détectés avant tout ajustement.', 'localcommerce-manager' ); ?></p>
					</div>
					<a class="button" href="#lc-inventory-create"><?php esc_html_e( 'Nouvel inventaire', 'localcommerce-manager' ); ?></a>
				</div>

				<?php if ( $inventories ) : ?>
					<div class="lc-inventory-list-toolbar">
						<label class="lc-inventory-list-search" for="lc-inventory-search">
							<span class="dashicons dashicons-search" aria-hidden="true"></span>
							<span class="screen-reader-text"><?php esc_html_e( 'Rechercher un inventaire', 'localcommerce-manager' ); ?></span>
							<input id="lc-inventory-search" type="search" data-inventory-search placeholder="<?php esc_attr_e( 'Rechercher une référence ou un produit…', 'localcommerce-manager' ); ?>" autocomplete="off">
						</label>
						<label class="lc-inventory-list-status" for="lc-inventory-status-filter">
							<span><?php esc_html_e( 'Statut', 'localcommerce-manager' ); ?></span>
							<select id="lc-inventory-status-filter" data-inventory-status-filter>
								<option value="all"><?php esc_html_e( 'Tous les statuts', 'localcommerce-manager' ); ?></option>
								<option value="open"><?php esc_html_e( 'En cours', 'localcommerce-manager' ); ?></option>
								<option value="completed"><?php esc_html_e( 'Clôturés', 'localcommerce-manager' ); ?></option>
								<option value="cancelled"><?php esc_html_e( 'Annulés', 'localcommerce-manager' ); ?></option>
							</select>
						</label>
						<p class="lc-inventory-list-results" data-inventory-results aria-live="polite"></p>
					</div>
					<div class="lc-inventory-cards">
						<?php foreach ( $inventories as $inventory ) : ?>
							<?php
							$inventory_id = absint( $inventory->ID );
							$items = get_post_meta( $inventory_id, '_lc_inventory_items', true );
							$items = is_array( $items ) ? $items : array();
							$status = get_post_meta( $inventory_id, '_lc_inventory_status', true );
							$status_label = isset( $status_labels[ $status ] ) ? $status_labels[ $status ] : __( 'Inconnu', 'localcommerce-manager' );
							$counted_count = 0;
							$applied_count = 0;
							$has_drift = false;
							foreach ( $items as $line ) {
								if ( array_key_exists( 'counted_quantity', $line ) && null !== $line['counted_quantity'] ) {
									++$counted_count;
								}
								if ( ! empty( $line['applied'] ) ) {
									++$applied_count;
									continue;
								}
								$product_id = isset( $line['product_id'] ) ? absint( $line['product_id'] ) : 0;
								$current = $product_id && get_post( $product_id ) ? absint( get_post_meta( $product_id, '_lc_stock_quantity', true ) ) : null;
								if ( null === $current || $current !== absint( $line['system_quantity'] ) ) {
									$has_drift = true;
								}
							}
							$total_lines = count( $items );
							$progress = $total_lines ? (int) round( 100 * $counted_count / $total_lines ) : 0;
							$export_url = wp_nonce_url(
								add_query_arg(
									array(
										'action'       => 'lc_export_inventory_csv',
										'inventory_id' => $inventory_id,
									),
									admin_url( 'admin-post.php' )
								),
								'lc_export_inventory_csv_' . $inventory_id
							);
							?>
							<article class="lc-inventory-card" id="lc-inventory-<?php echo esc_attr( (string) $inventory_id ); ?>" data-inventory-card data-inventory-status="<?php echo esc_attr( $status ); ?>">
								<header class="lc-inventory-card__header">
									<div>
										<p class="lc-inventory-card__reference"><?php echo esc_html( sprintf( 'LC-INV-%06d', $inventory_id ) ); ?></p>
										<h3><?php echo esc_html( get_the_title( $inventory ) ); ?></h3>
										<p class="description"><?php echo esc_html( get_the_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $inventory ) ); ?> · <?php echo esc_html( sprintf( _n( '%s produit', '%s produits', $total_lines, 'localcommerce-manager' ), number_format_i18n( $total_lines ) ) ); ?></p>
									</div>
									<span class="lc-inventory-status lc-inventory-status--<?php echo esc_attr( $status ); ?>"><?php echo esc_html( $status_label ); ?></span>
								</header>

								<div class="lc-inventory-progress" role="progressbar" aria-label="<?php esc_attr_e( 'Progression du comptage', 'localcommerce-manager' ); ?>" aria-valuemin="0" aria-valuemax="<?php echo esc_attr( (string) $total_lines ); ?>" aria-valuenow="<?php echo esc_attr( (string) $counted_count ); ?>">
									<span style="width: <?php echo esc_attr( (string) $progress ); ?>%"></span>
								</div>
								<p class="lc-inventory-progress__label"><?php echo esc_html( sprintf( __( '%1$s / %2$s produits comptés · %3$s rapprochés', 'localcommerce-manager' ), number_format_i18n( $counted_count ), number_format_i18n( $total_lines ), number_format_i18n( $applied_count ) ) ); ?></p>

								<div class="lc-inventory-lines">
									<?php foreach ( $items as $line ) : ?>
										<?php
										$product_id = isset( $line['product_id'] ) ? absint( $line['product_id'] ) : 0;
										$product_name = isset( $line['product_name'] ) ? (string) $line['product_name'] : '';
										$system_quantity = isset( $line['system_quantity'] ) ? absint( $line['system_quantity'] ) : 0;
										$counted_quantity = array_key_exists( 'counted_quantity', $line ) && null !== $line['counted_quantity'] ? absint( $line['counted_quantity'] ) : null;
										$applied = ! empty( $line['applied'] );
										$product_exists = $product_id && get_post( $product_id );
										$current_quantity = $product_exists ? absint( get_post_meta( $product_id, '_lc_stock_quantity', true ) ) : null;
										$line_drift = ! $applied && ( null === $current_quantity || $current_quantity !== $system_quantity );
										$line_delta = null !== $counted_quantity ? $counted_quantity - $system_quantity : null;
										?>
										<div class="lc-inventory-line<?php echo $line_drift ? ' is-conflict' : ''; ?><?php echo $applied ? ' is-applied' : ''; ?>">
											<div class="lc-inventory-line__details">
												<strong><?php echo esc_html( $product_name ); ?></strong>
												<p><?php esc_html_e( 'Stock au lancement :', 'localcommerce-manager' ); ?> <?php echo esc_html( number_format_i18n( $system_quantity ) ); ?><?php if ( null !== $current_quantity ) : ?> · <?php esc_html_e( 'Stock actuel :', 'localcommerce-manager' ); ?> <?php echo esc_html( number_format_i18n( $current_quantity ) ); ?><?php endif; ?></p>
												<?php if ( ! $product_exists ) : ?>
													<p class="lc-inventory-warning"><?php esc_html_e( 'Ce produit a été supprimé ou n’est plus accessible. Vérifiez le catalogue avant de continuer.', 'localcommerce-manager' ); ?></p>
												<?php elseif ( $line_drift ) : ?>
													<p class="lc-inventory-warning"><?php esc_html_e( 'Le stock a changé depuis le lancement. Actualisez la référence puis recomptez ce produit.', 'localcommerce-manager' ); ?></p>
												<?php elseif ( $applied ) : ?>
													<p class="lc-inventory-success"><?php echo esc_html( sprintf( __( 'Compté : %1$s · Écart appliqué : %2$s', 'localcommerce-manager' ), number_format_i18n( $counted_quantity ), ( $line_delta > 0 ? '+' : '' ) . number_format_i18n( $line_delta ) ) ); ?></p>
												<?php elseif ( null !== $counted_quantity ) : ?>
													<p class="lc-inventory-counted"><?php echo esc_html( sprintf( __( 'Comptage enregistré : %s · Écart à appliquer : %s', 'localcommerce-manager' ), number_format_i18n( $counted_quantity ), ( $line_delta > 0 ? '+' : '' ) . number_format_i18n( $line_delta ) ) ); ?></p>
												<?php endif; ?>
												<?php if ( $alert_settings['enabled'] && null !== $line_delta && abs( $line_delta ) > $alert_settings['threshold'] ) : ?>
													<p class="lc-inventory-alert"><?php echo esc_html( sprintf( __( 'Alerte d’écart : %1$s unité(s), au-dessus du seuil de %2$s.', 'localcommerce-manager' ), ( $line_delta > 0 ? '+' : '' ) . number_format_i18n( $line_delta ), number_format_i18n( $alert_settings['threshold'] ) ) ); ?></p>
												<?php endif; ?>
											</div>

											<?php if ( 'open' === $status && ! $applied && $product_exists && ! $line_drift ) : ?>
												<form class="lc-inventory-count-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
													<input type="hidden" name="action" value="lc_save_inventory_count">
													<input type="hidden" name="inventory_id" value="<?php echo esc_attr( (string) $inventory_id ); ?>">
													<input type="hidden" name="product_id" value="<?php echo esc_attr( (string) $product_id ); ?>">
													<?php wp_nonce_field( 'lc_save_inventory_count_' . $inventory_id . '_' . $product_id ); ?>
													<label for="lc-inventory-count-<?php echo esc_attr( $inventory_id . '-' . $product_id ); ?>"><?php esc_html_e( 'Quantité réellement présente', 'localcommerce-manager' ); ?></label>
													<input id="lc-inventory-count-<?php echo esc_attr( $inventory_id . '-' . $product_id ); ?>" type="number" name="counted_quantity" min="0" max="1000000" step="1" value="<?php echo null !== $counted_quantity ? esc_attr( (string) $counted_quantity ) : ''; ?>" required>
													<button type="submit" class="button"><?php esc_html_e( 'Enregistrer', 'localcommerce-manager' ); ?></button>
												</form>
											<?php elseif ( 'open' === $status && ! $applied && $line_drift && $product_exists ) : ?>
												<form class="lc-inventory-refresh-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
													<input type="hidden" name="action" value="lc_refresh_inventory_line">
													<input type="hidden" name="inventory_id" value="<?php echo esc_attr( (string) $inventory_id ); ?>">
													<input type="hidden" name="product_id" value="<?php echo esc_attr( (string) $product_id ); ?>">
													<?php wp_nonce_field( 'lc_refresh_inventory_line_' . $inventory_id . '_' . $product_id ); ?>
													<button type="submit" class="button"><?php esc_html_e( 'Actualiser et recompter', 'localcommerce-manager' ); ?></button>
												</form>
											<?php endif; ?>
										</div>
									<?php endforeach; ?>
								</div>

								<footer class="lc-inventory-card__footer">
									<a class="button lc-inventory-export" href="<?php echo esc_url( $export_url ); ?>"><?php esc_html_e( 'Exporter le CSV', 'localcommerce-manager' ); ?></a>

									<?php if ( 'open' === $status ) : ?>
										<?php if ( $counted_count === $total_lines && $total_lines > 0 && ! $has_drift ) : ?>
											<form class="lc-inventory-finalize-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
												<input type="hidden" name="action" value="lc_finalize_inventory">
												<input type="hidden" name="inventory_id" value="<?php echo esc_attr( (string) $inventory_id ); ?>">
												<?php wp_nonce_field( 'lc_finalize_inventory_' . $inventory_id ); ?>
												<button type="submit" class="button button-primary"><?php esc_html_e( 'Clôturer et appliquer les écarts', 'localcommerce-manager' ); ?></button>
											</form>
										<?php elseif ( $has_drift ) : ?>
											<p class="lc-inventory-warning"><?php esc_html_e( 'Actualisez les lignes signalées et recomptez-les avant de clôturer.', 'localcommerce-manager' ); ?></p>
										<?php else : ?>
											<p><?php echo esc_html( sprintf( __( 'Il reste %s produit(s) à compter avant la clôture.', 'localcommerce-manager' ), number_format_i18n( max( 0, $total_lines - $counted_count ) ) ) ); ?></p>
										<?php endif; ?>
										<?php if ( 0 === $applied_count ) : ?>
											<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Annuler cet inventaire sans modifier le stock ?', 'localcommerce-manager' ) ); ?>');">
												<input type="hidden" name="action" value="lc_cancel_inventory">
												<input type="hidden" name="inventory_id" value="<?php echo esc_attr( (string) $inventory_id ); ?>">
												<?php wp_nonce_field( 'lc_cancel_inventory_' . $inventory_id ); ?>
												<button type="submit" class="button"><?php esc_html_e( 'Annuler cet inventaire', 'localcommerce-manager' ); ?></button>
											</form>
										<?php else : ?>
											<p class="description"><?php esc_html_e( 'Certaines lignes ont déjà été rapprochées. Terminez les lignes restantes pour conserver une trace complète.', 'localcommerce-manager' ); ?></p>
										<?php endif; ?>
									<?php elseif ( 'completed' === $status ) : ?>
										<p class="lc-inventory-success"><?php esc_html_e( 'Inventaire clôturé ; les ajustements figurent dans les mouvements de stock.', 'localcommerce-manager' ); ?></p>
									<?php else : ?>
										<p class="description"><?php esc_html_e( 'Inventaire annulé. Aucun ajustement n’a été appliqué.', 'localcommerce-manager' ); ?></p>
									<?php endif; ?>
								</footer>
							</article>
						<?php endforeach; ?>
					</div>
					<p class="lc-empty-state lc-inventory-list-empty" data-inventory-empty hidden><?php esc_html_e( 'Aucun inventaire ne correspond à cette recherche. Modifiez le texte ou le statut.', 'localcommerce-manager' ); ?></p>
				<?php else : ?>
					<div class="lc-empty-state">
						<span class="dashicons dashicons-clipboard" aria-hidden="true"></span>
						<h3><?php esc_html_e( 'Aucun inventaire enregistré', 'localcommerce-manager' ); ?></h3>
						<p><?php esc_html_e( 'Démarrez un inventaire pour comparer votre stock théorique aux quantités réellement disponibles.', 'localcommerce-manager' ); ?></p>
					</div>
				<?php endif; ?>
			</section>

			<section class="lc-form-card lc-inventory-create" id="lc-inventory-create" aria-labelledby="lc-inventory-create-title">
				<h2 id="lc-inventory-create-title"><?php esc_html_e( 'Démarrer un nouvel inventaire', 'localcommerce-manager' ); ?></h2>
				<p><?php esc_html_e( 'L’instantané inclut les produits dont le suivi de stock est actif. Vous pouvez compter tout le catalogue ou limiter l’opération à une catégorie.', 'localcommerce-manager' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="lc_create_inventory">
					<?php wp_nonce_field( 'lc_create_inventory', 'lc_inventory_nonce' ); ?>
					<p>
						<label for="lc-inventory-category"><?php esc_html_e( 'Périmètre du comptage', 'localcommerce-manager' ); ?></label>
						<select id="lc-inventory-category" name="category_id">
							<option value="0"><?php esc_html_e( 'Tous les produits suivis', 'localcommerce-manager' ); ?></option>
							<?php foreach ( $categories as $category ) : ?>
								<option value="<?php echo esc_attr( (string) $category->term_id ); ?>"><?php echo esc_html( $category->name ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Créer l’inventaire', 'localcommerce-manager' ); ?></button>
				</form>
			</section>
		</div>
		<?php
	}
}
