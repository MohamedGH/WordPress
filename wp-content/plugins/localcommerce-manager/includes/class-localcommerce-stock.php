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
		add_action( 'admin_post_lc_update_stock', array( $this, 'handle_stock_update' ) );
	}

	/**
	 * Enregistre le journal privé des mouvements.
	 *
	 * @return void
	 */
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
		add_menu_page(
			__( 'Stock et mouvements', 'localcommerce-manager' ),
			__( 'Stock', 'localcommerce-manager' ),
			'manage_localcommerce',
			'localcommerce-stock',
			array( $this, 'render_admin_page' ),
			'dashicons-archive',
			57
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
	private function create_stock_movement( $product_id, $type, $quantity, $delta, $before, $after, $reason ) {
		$product = get_post( $product_id );
		if ( ! $product || 'lc_product' !== $product->post_type ) {
			return false;
		}

		$type_labels = array(
			'opening'    => __( 'Stock initial', 'localcommerce-manager' ),
			'stock_in'   => __( 'Entrée de stock', 'localcommerce-manager' ),
			'stock_out'  => __( 'Sortie de stock', 'localcommerce-manager' ),
			'adjustment' => __( 'Ajustement de stock', 'localcommerce-manager' ),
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

		$product = get_post( $product_id );
		if ( ! $product || 'lc_product' !== $product->post_type || ! current_user_can( 'edit_post', $product_id ) ) {
			wp_die( esc_html__( 'Produit introuvable ou non autorisé.', 'localcommerce-manager' ), '', array( 'response' => 404 ) );
		}

		$mode = isset( $_POST['stock_mode'] ) && is_string( $_POST['stock_mode'] )
			? sanitize_key( wp_unslash( $_POST['stock_mode'] ) )
			: '';
		$quantity_raw = isset( $_POST['quantity'] ) && is_scalar( $_POST['quantity'] )
			? wp_unslash( $_POST['quantity'] )
			: null;
		$threshold_raw = isset( $_POST['threshold'] ) && is_scalar( $_POST['threshold'] )
			? wp_unslash( $_POST['threshold'] )
			: null;
		$reason = isset( $_POST['reason'] ) && is_string( $_POST['reason'] )
			? sanitize_textarea_field( wp_unslash( $_POST['reason'] ) )
			: '';
		$reason = function_exists( 'mb_substr' ) ? mb_substr( $reason, 0, 500 ) : substr( $reason, 0, 500 );

		$quantity  = $this->parse_non_negative_integer( $quantity_raw );
		$threshold = $this->parse_non_negative_integer( $threshold_raw, 100000 );

		if ( false === $threshold ) {
			$this->redirect_stock_page( 'invalid' );
		}

		$tracked = (bool) get_post_meta( $product_id, '_lc_stock_tracked', true );
		$before  = absint( get_post_meta( $product_id, '_lc_stock_quantity', true ) );
		$after   = $before;
		$delta   = 0;
		$movement_type = '';

		if ( ! $tracked ) {
			if ( 'enable' !== $mode || false === $quantity ) {
				$this->redirect_stock_page( 'invalid' );
			}

			$after        = $quantity;
			$delta        = $after;
			$movement_type = 'opening';
		} else {
			if ( false === $quantity ) {
				$this->redirect_stock_page( 'invalid' );
			}

			switch ( $mode ) {
				case 'stock_in':
					if ( 0 >= $quantity ) {
						$this->redirect_stock_page( 'invalid' );
					}
					$after         = $before + $quantity;
					$delta         = $quantity;
					$movement_type = 'stock_in';
					break;

				case 'stock_out':
					if ( 0 >= $quantity || $quantity > $before ) {
						$this->redirect_stock_page( 'invalid' );
					}
					$after         = $before - $quantity;
					$delta         = -$quantity;
					$movement_type = 'stock_out';
					break;

				case 'adjustment':
					$after         = $quantity;
					$delta         = $after - $before;
					$movement_type = 'adjustment';
					break;

				case 'threshold':
					update_post_meta( $product_id, '_lc_stock_alert_threshold', $threshold );
					update_post_meta( $product_id, '_lc_stock_updated_at', current_time( 'mysql' ) );
					$this->redirect_stock_page( 'updated' );
					break;

				default:
					$this->redirect_stock_page( 'invalid' );
			}
		}

		$movement_id = $this->create_stock_movement( $product_id, $movement_type, abs( $delta ), $delta, $before, $after, $reason );
		if ( false === $movement_id ) {
			$this->redirect_stock_page( 'error' );
		}

		update_post_meta( $product_id, '_lc_stock_tracked', true );
		update_post_meta( $product_id, '_lc_stock_quantity', $after );
		update_post_meta( $product_id, '_lc_stock_alert_threshold', $threshold );
		update_post_meta( $product_id, '_lc_stock_updated_at', current_time( 'mysql' ) );

		$this->redirect_stock_page( 'updated' );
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
		<div class="wrap">
			<h1><?php esc_html_e( 'Stock et mouvements', 'localcommerce-manager' ); ?></h1>

			<?php if ( isset( $_GET['stock_status'] ) && 'updated' === sanitize_key( wp_unslash( $_GET['stock_status'] ) ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Le stock a été mis à jour et le mouvement enregistré.', 'localcommerce-manager' ); ?></p></div>
			<?php elseif ( isset( $_GET['stock_status'] ) && 'invalid' === sanitize_key( wp_unslash( $_GET['stock_status'] ) ) ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'La quantité ou le seuil indiqué est invalide. Une sortie ne peut pas dépasser le stock disponible.', 'localcommerce-manager' ); ?></p></div>
			<?php elseif ( isset( $_GET['stock_status'] ) && 'error' === sanitize_key( wp_unslash( $_GET['stock_status'] ) ) ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'Le mouvement n’a pas pu être enregistré. Le stock du produit n’a pas été modifié.', 'localcommerce-manager' ); ?></p></div>
			<?php endif; ?>

			<div class="lc-stock-summary" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin:18px 0;">
				<div class="postbox" style="padding:14px;margin:0;">
					<strong><?php esc_html_e( 'Produits suivis', 'localcommerce-manager' ); ?></strong>
					<p class="lc-stock-summary__number"><?php echo esc_html( number_format_i18n( $tracked_count ) ); ?></p>
				</div>
				<div class="postbox" style="padding:14px;margin:0;">
					<strong><?php esc_html_e( 'Stock bas', 'localcommerce-manager' ); ?></strong>
					<p class="lc-stock-summary__number"><?php echo esc_html( number_format_i18n( $low_count ) ); ?></p>
				</div>
				<div class="postbox" style="padding:14px;margin:0;">
					<strong><?php esc_html_e( 'Ruptures', 'localcommerce-manager' ); ?></strong>
					<p class="lc-stock-summary__number"><?php echo esc_html( number_format_i18n( $out_count ) ); ?></p>
				</div>
				<div class="postbox" style="padding:14px;margin:0;">
					<strong><?php esc_html_e( 'Non suivis', 'localcommerce-manager' ); ?></strong>
					<p class="lc-stock-summary__number"><?php echo esc_html( number_format_i18n( $untracked_count ) ); ?></p>
				</div>
			</div>

			<p class="description"><?php esc_html_e( 'Le stock est un suivi interne. Il n’est pas publié sur le site et ne bloque pas automatiquement les commandes ou les demandes de réservation.', 'localcommerce-manager' ); ?></p>

			<table class="widefat striped">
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
						<tr>
							<td>
								<strong><a href="<?php echo esc_url( get_edit_post_link( $product->ID ) ); ?>"><?php echo esc_html( get_the_title( $product ) ); ?></a></strong>
								<br><small><?php echo esc_html( $product->post_status ); ?></small>
							</td>
							<td>
								<?php if ( 'out' === $status ) : ?>
									<span class="dashicons dashicons-warning" aria-hidden="true"></span>
								<?php elseif ( 'low' === $status ) : ?>
									<span class="dashicons dashicons-flag" aria-hidden="true"></span>
								<?php endif; ?>
								<?php echo esc_html( $status_labels[ $status ] ); ?>
							</td>
							<td><?php echo $tracked ? esc_html( number_format_i18n( $quantity ) ) : '—'; ?></td>
							<td><?php echo $tracked ? esc_html( number_format_i18n( $threshold ) ) : '—'; ?></td>
							<td>
								<details>
									<summary><?php echo $tracked ? esc_html__( 'Modifier le stock', 'localcommerce-manager' ) : esc_html__( 'Activer le suivi', 'localcommerce-manager' ); ?></summary>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="min-width:220px;padding:10px 0;">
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

			<h2><?php esc_html_e( 'Historique des mouvements récents', 'localcommerce-manager' ); ?></h2>
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Date', 'localcommerce-manager' ); ?></th>
						<th><?php esc_html_e( 'Produit', 'localcommerce-manager' ); ?></th>
						<th><?php esc_html_e( 'Mouvement', 'localcommerce-manager' ); ?></th>
						<th><?php esc_html_e( 'Variation', 'localcommerce-manager' ); ?></th>
						<th><?php esc_html_e( 'Avant → après', 'localcommerce-manager' ); ?></th>
						<th><?php esc_html_e( 'Auteur', 'localcommerce-manager' ); ?></th>
						<th><?php esc_html_e( 'Commentaire', 'localcommerce-manager' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( ! $movements ) : ?>
						<tr><td colspan="7"><?php esc_html_e( 'Aucun mouvement enregistré.', 'localcommerce-manager' ); ?></td></tr>
					<?php endif; ?>
					<?php foreach ( $movements as $movement ) : ?>
						<?php
						$product_id = absint( get_post_meta( $movement->ID, '_lc_stock_movement_product_id', true ) );
						$product    = get_post( $product_id );
						$type       = get_post_meta( $movement->ID, '_lc_stock_movement_type', true );
						$types      = array(
							'opening'    => __( 'Stock initial', 'localcommerce-manager' ),
							'stock_in'   => __( 'Entrée', 'localcommerce-manager' ),
							'stock_out'  => __( 'Sortie', 'localcommerce-manager' ),
							'adjustment' => __( 'Ajustement', 'localcommerce-manager' ),
						);
						$delta      = (int) get_post_meta( $movement->ID, '_lc_stock_movement_delta', true );
						$before     = absint( get_post_meta( $movement->ID, '_lc_stock_movement_before', true ) );
						$after      = absint( get_post_meta( $movement->ID, '_lc_stock_movement_after', true ) );
						$author_id  = absint( get_post_meta( $movement->ID, '_lc_stock_movement_author', true ) );
						$author     = $author_id ? get_userdata( $author_id ) : false;
						$date       = get_post_meta( $movement->ID, '_lc_stock_movement_date', true );
						?>
						<tr>
							<td><?php echo esc_html( is_string( $date ) && '' !== $date ? $date : $movement->post_date ); ?></td>
							<td><?php echo $product ? esc_html( get_the_title( $product ) ) : esc_html__( 'Produit supprimé', 'localcommerce-manager' ); ?></td>
							<td><?php echo esc_html( isset( $types[ $type ] ) ? $types[ $type ] : $type ); ?></td>
							<td><?php echo esc_html( 0 < $delta ? '+' . number_format_i18n( $delta ) : number_format_i18n( $delta ) ); ?></td>
							<td><?php echo esc_html( number_format_i18n( $before ) . ' → ' . number_format_i18n( $after ) ); ?></td>
							<td><?php echo $author ? esc_html( $author->display_name ) : '—'; ?></td>
							<td><?php echo esc_html( (string) get_post_meta( $movement->ID, '_lc_stock_movement_reason', true ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}
