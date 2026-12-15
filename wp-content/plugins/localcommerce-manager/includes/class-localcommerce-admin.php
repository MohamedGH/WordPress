<?php
/**
 * Interface d'administration simplifiée LocalCommerce.
 *
 * @package LocalCommerce_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tableau de bord et écrans commerçant.
 */
final class LocalCommerce_Admin {

	/**
	 * Instance unique.
	 *
	 * @var LocalCommerce_Admin|null
	 */
	private static $instance = null;

	/**
	 * Métiers disponibles.
	 *
	 * @return array
	 */
	private function get_business_types() {
		return array(
			'boucherie'    => __( 'Boucherie / charcuterie', 'localcommerce-manager' ),
			'boulangerie'  => __( 'Boulangerie / pâtisserie', 'localcommerce-manager' ),
			'fleuriste'    => __( 'Fleuriste', 'localcommerce-manager' ),
			'epicerie'     => __( 'Épicerie / alimentation', 'localcommerce-manager' ),
			'mode'         => __( 'Mode / prêt-à-porter', 'localcommerce-manager' ),
			'decoration'   => __( 'Décoration / maison', 'localcommerce-manager' ),
			'beaute'       => __( 'Beauté / coiffure', 'localcommerce-manager' ),
			'artisanat'    => __( 'Artisanat / création', 'localcommerce-manager' ),
			'services'     => __( 'Services de proximité', 'localcommerce-manager' ),
			'autre'        => __( 'Autre commerce', 'localcommerce-manager' ),
		);
	}

	/**
	 * Récupère l'instance.
	 *
	 * @return LocalCommerce_Admin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Enregistre les hooks d'administration.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'register_menu' ), 9 );
		add_action( 'admin_menu', array( $this, 'simplify_merchant_menu' ), 999 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_lc_save_business_profile', array( $this, 'save_business_profile' ) );
		add_action( 'admin_post_lc_create_page_from_pattern', array( $this, 'create_page_from_pattern' ) );
		add_action( 'admin_post_lc_save_loss', array( $this, 'save_loss' ) );
		add_action( 'admin_post_lc_delete_loss', array( $this, 'delete_loss' ) );
		add_action( 'admin_post_lc_run_setup', array( $this, 'run_setup' ) );
		add_action( 'admin_post_lc_submit_inquiry', array( $this, 'submit_public_inquiry' ) );
		add_action( 'admin_post_nopriv_lc_submit_inquiry', array( $this, 'submit_public_inquiry' ) );
		add_action( 'admin_post_lc_submit_reservation', array( $this, 'submit_public_reservation' ) );
		add_action( 'admin_post_nopriv_lc_submit_reservation', array( $this, 'submit_public_reservation' ) );
		add_action( 'admin_post_lc_delete_inquiry', array( $this, 'delete_inquiry' ) );
		add_action( 'admin_post_lc_update_inquiry_status', array( $this, 'update_inquiry_status' ) );
		add_action( 'admin_post_lc_save_inquiry_activity', array( $this, 'save_inquiry_activity' ) );
		add_action( 'admin_post_lc_export_catalog_csv', array( $this, 'export_catalog_csv' ) );
		add_action( 'admin_bar_menu', array( $this, 'simplify_admin_bar' ), 999 );
		add_filter( 'login_redirect', array( $this, 'merchant_login_redirect' ), 10, 3 );
		add_action( 'transition_post_status', array( $this, 'set_generated_homepage' ), 10, 3 );
	}


	/**
	 * Dirige le commerçant vers son espace dédié après connexion.
	 *
	 * @param string           $redirect_to           URL de redirection par défaut.
	 * @param string           $requested_redirect_to URL demandée.
	 * @param WP_User|WP_Error $user                  Utilisateur authentifié.
	 * @return string
	 */
	public function merchant_login_redirect( $redirect_to, $requested_redirect_to, $user ) {
		if ( is_wp_error( $user ) || ! ( $user instanceof WP_User ) ) {
			return $redirect_to;
		}

		if ( user_can( $user, 'manage_localcommerce' ) && ! user_can( $user, 'manage_options' ) ) {
			return admin_url( 'admin.php?page=localcommerce-manager' );
		}

		return $redirect_to;
	}

	/**
	 * Enregistre le menu LocalCommerce.
	 *
	 * @return void
	 */
	public function register_menu() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			return;
		}

		add_menu_page(
			__( 'Mon commerce', 'localcommerce-manager' ),
			__( 'Mon commerce', 'localcommerce-manager' ),
			'manage_localcommerce',
			'localcommerce-manager',
			array( $this, 'render_dashboard' ),
			'dashicons-store',
			3
		);

		add_submenu_page(
			'localcommerce-manager',
			__( 'Tableau de bord', 'localcommerce-manager' ),
			__( 'Tableau de bord', 'localcommerce-manager' ),
			'manage_localcommerce',
			'localcommerce-manager',
			array( $this, 'render_dashboard' )
		);

		add_submenu_page(
			'localcommerce-manager',
			__( 'Assistant de démarrage', 'localcommerce-manager' ),
			__( 'Configurer le site', 'localcommerce-manager' ),
			'manage_localcommerce',
			'localcommerce-setup',
			array( $this, 'render_setup' )
		);

		add_submenu_page(
			'localcommerce-manager',
			__( 'Pages du site', 'localcommerce-manager' ),
			__( 'Pages du site', 'localcommerce-manager' ),
			'edit_pages',
			'localcommerce-pages',
			array( $this, 'render_pages' )
		);

		add_submenu_page(
			'localcommerce-manager',
			__( 'Créer une page avec un modèle', 'localcommerce-manager' ),
			__( 'Créer avec un modèle', 'localcommerce-manager' ),
			'edit_pages',
			'localcommerce-page-patterns',
			array( $this, 'render_page_patterns' )
		);

		add_submenu_page(
			'localcommerce-manager',
			__( 'Produits', 'localcommerce-manager' ),
			__( 'Produits', 'localcommerce-manager' ),
			'edit_lc_products',
			'localcommerce-products',
			array( $this, 'render_products' )
		);

		add_submenu_page(
			'localcommerce-manager',
			__( 'Offres et promotions', 'localcommerce-manager' ),
			__( 'Offres et promotions', 'localcommerce-manager' ),
			'edit_lc_offers',
			'localcommerce-offers',
			array( $this, 'render_offers' )
		);

		add_submenu_page(
			'localcommerce-manager',
			__( 'Demandes clients', 'localcommerce-manager' ),
			__( 'Demandes clients', 'localcommerce-manager' ),
			'manage_localcommerce',
			'localcommerce-inquiries',
			array( $this, 'render_inquiries' )
		);

		add_submenu_page(
			'localcommerce-manager',
			__( 'Suivi des pertes', 'localcommerce-manager' ),
			__( 'Suivi des pertes', 'localcommerce-manager' ),
			'manage_localcommerce',
			'localcommerce-losses',
			array( $this, 'render_losses' )
		);

		add_submenu_page(
			'localcommerce-manager',
			__( 'Médias', 'localcommerce-manager' ),
			__( 'Médias', 'localcommerce-manager' ),
			'upload_files',
			'localcommerce-media',
			array( $this, 'render_media' )
		);

		add_submenu_page(
			'localcommerce-manager',
			__( 'Informations du commerce', 'localcommerce-manager' ),
			__( 'Mon établissement', 'localcommerce-manager' ),
			'manage_localcommerce',
			'localcommerce-profile',
			array( $this, 'render_business_profile' )
		);
	}

	/**
	 * Retire les menus techniques au rôle commerçant.
	 *
	 * @return void
	 */
	public function simplify_merchant_menu() {
		if ( ! current_user_can( 'manage_localcommerce' ) || current_user_can( 'manage_options' ) ) {
			return;
		}

		$menus = array(
			'index.php',
			'edit.php',
			'edit.php?post_type=page',
			'upload.php',
			'edit-comments.php',
			'themes.php',
			'plugins.php',
			'users.php',
			'tools.php',
			'options-general.php',
			'edit.php?post_type=lc_offer',
			'edit.php?post_type=product',
			'edit.php?post_type=lc_product',
			'edit.php?post_type=lc_inquiry',
			'edit.php?post_type=lc_inquiry',
			'woocommerce',
		);

		foreach ( $menus as $menu ) {
			remove_menu_page( $menu );
		}
	}

	/**
	 * Nettoie la barre d'administration pour les commerçants.
	 *
	 * @param WP_Admin_Bar $admin_bar Barre d'administration.
	 * @return void
	 */
	public function simplify_admin_bar( $admin_bar ) {
		if ( ! current_user_can( 'manage_localcommerce' ) || current_user_can( 'manage_options' ) ) {
			return;
		}

		$admin_bar->remove_node( 'wp-logo' );
		$admin_bar->remove_node( 'comments' );
		$admin_bar->remove_node( 'new-content' );
	}

	/**
	 * Charge les styles uniquement sur les écrans LocalCommerce.
	 *
	 * @param string $hook_suffix Identifiant de l'écran.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( false === strpos( $hook_suffix, 'localcommerce' ) ) {
			return;
		}

		$admin_css_path    = LOCALCOMMERCE_MANAGER_PATH . 'assets/css/admin.css';
		$admin_css_version = LOCALCOMMERCE_MANAGER_VERSION;

		// Invalider le cache navigateur lorsque les styles sont mis à jour sans changer la version du plugin.
		if ( file_exists( $admin_css_path ) ) {
			$admin_css_version .= '.' . (string) filemtime( $admin_css_path );
		}

		wp_enqueue_style(
			'localcommerce-admin',
			LOCALCOMMERCE_MANAGER_URL . 'assets/css/admin.css',
			array(),
			$admin_css_version
		);
	}

	/**
	 * Affiche une carte d'action du tableau de bord.
	 *
	 * @param string $title Titre.
	 * @param string $description Description.
	 * @param string $url URL.
	 * @param string $label Libellé du lien.
	 * @param string $icon Icône Dashicons.
	 * @return void
	 */
	private function render_action_card( $title, $description, $url, $label, $icon = 'admin-generic' ) {
		?>
		<section class="lc-card lc-action-card">
			<div class="lc-action-card__icon" aria-hidden="true">
				<span class="dashicons dashicons-<?php echo esc_attr( $icon ); ?>"></span>
			</div>
			<div class="lc-action-card__content">
				<h3><?php echo esc_html( $title ); ?></h3>
				<p><?php echo esc_html( $description ); ?></p>
			</div>
			<a class="lc-action-card__link" href="<?php echo esc_url( $url ); ?>">
				<span><?php echo esc_html( $label ); ?></span>
				<span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
			</a>
		</section>
		<?php
	}

	/**
	 * Affiche le tableau de bord.
	 *
	 * @return void
	 */
	public function render_dashboard() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			wp_die( esc_html__( 'Vous ne disposez pas des droits nécessaires.', 'localcommerce-manager' ) );
		}

		$profile        = get_option( 'localcommerce_business_profile', array() );
		$business_name  = isset( $profile['name'] ) && $profile['name'] ? $profile['name'] : __( 'Votre commerce', 'localcommerce-manager' );
		$page_counts    = wp_count_posts( 'page' );
		$page_count     = isset( $page_counts->publish ) ? (int) $page_counts->publish : 0;
		$offer_counts   = wp_count_posts( 'lc_offer' );
		$offer_count    = isset( $offer_counts->publish ) ? (int) $offer_counts->publish : 0;
		$loss_counts    = wp_count_posts( 'lc_loss' );
		$loss_count     = isset( $loss_counts->private ) ? (int) $loss_counts->private : 0;
		$inquiry_counts = wp_count_posts( 'lc_inquiry' );
		$inquiry_count  = isset( $inquiry_counts->private ) ? (int) $inquiry_counts->private : 0;
		$product_counts = wp_count_posts( 'lc_product' );
		$product_count  = isset( $product_counts->publish ) ? (int) $product_counts->publish : 0;
		$variance_alerts = LocalCommerce_Inventory::instance()->get_variance_alert_summary();
		?>
		<div class="wrap lc-admin lc-dashboard">
			<header class="lc-page-header lc-dashboard-header">
				<div class="lc-dashboard-header__intro">
					<p class="lc-eyebrow"><?php esc_html_e( 'ESPACE COMMERÇANT', 'localcommerce-manager' ); ?></p>
					<h1><?php echo esc_html( sprintf( __( 'Bienvenue chez %s', 'localcommerce-manager' ), $business_name ) ); ?></h1>
					<p><?php esc_html_e( 'Retrouvez ici les actions essentielles pour gérer votre activité et faire vivre votre site.', 'localcommerce-manager' ); ?></p>
				</div>
				<div class="lc-dashboard-header__actions">
					<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=localcommerce-inquiries' ) ); ?>">
						<span class="dashicons dashicons-email-alt" aria-hidden="true"></span>
						<?php esc_html_e( 'Voir les demandes', 'localcommerce-manager' ); ?>
					</a>
					<a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener noreferrer">
						<span class="dashicons dashicons-external" aria-hidden="true"></span>
						<?php esc_html_e( 'Voir mon site', 'localcommerce-manager' ); ?>
					</a>
				</div>
			</header>

			<section class="lc-dashboard-overview" aria-labelledby="lc-dashboard-overview-title">
				<div class="lc-dashboard-section__heading">
					<h2 id="lc-dashboard-overview-title"><?php esc_html_e( 'Vue d’ensemble', 'localcommerce-manager' ); ?></h2>
					<p><?php esc_html_e( 'Les principaux contenus actuellement publiés ou enregistrés.', 'localcommerce-manager' ); ?></p>
				</div>
				<div class="lc-stats">
					<div class="lc-stat"><span><?php esc_html_e( 'Pages publiées', 'localcommerce-manager' ); ?></span><strong><?php echo esc_html( number_format_i18n( $page_count ) ); ?></strong></div>
					<div class="lc-stat"><span><?php esc_html_e( 'Produits publiés', 'localcommerce-manager' ); ?></span><strong><?php echo esc_html( number_format_i18n( $product_count ) ); ?></strong></div>
					<div class="lc-stat"><span><?php esc_html_e( 'Offres publiées', 'localcommerce-manager' ); ?></span><strong><?php echo esc_html( number_format_i18n( $offer_count ) ); ?></strong></div>
					<div class="lc-stat"><span><?php esc_html_e( 'Pertes déclarées', 'localcommerce-manager' ); ?></span><strong><?php echo esc_html( number_format_i18n( $loss_count ) ); ?></strong></div>
					<div class="lc-stat"><span><?php esc_html_e( 'Demandes clients', 'localcommerce-manager' ); ?></span><strong><?php echo esc_html( number_format_i18n( $inquiry_count ) ); ?></strong></div>
					<a class="lc-stat lc-stat--link" href="<?php echo esc_url( admin_url( 'admin.php?page=localcommerce-inventory-alerts' ) ); ?>" data-inventory-alert-active-count><span><?php esc_html_e( 'Alertes d’écart à traiter', 'localcommerce-manager' ); ?></span><strong><?php echo esc_html( number_format_i18n( $variance_alerts['active_count'] ) ); ?></strong></a>
				</div>
			</section>

			<section class="lc-dashboard-section" aria-labelledby="lc-dashboard-activity-title">
				<div class="lc-dashboard-section__heading">
					<h2 id="lc-dashboard-activity-title"><?php esc_html_e( 'Gérer mon activité', 'localcommerce-manager' ); ?></h2>
					<p><?php esc_html_e( 'Accédez directement aux outils utilisés au quotidien dans votre commerce.', 'localcommerce-manager' ); ?></p>
				</div>
				<div class="lc-card-grid">
					<?php
					$this->render_action_card(
						__( 'Produits', 'localcommerce-manager' ),
						__( 'Ajoutez vos produits, leurs photos, leurs prix et leurs caractéristiques.', 'localcommerce-manager' ),
						admin_url( 'admin.php?page=localcommerce-products' ),
						__( 'Gérer le catalogue', 'localcommerce-manager' ),
						'products'
					);
					$this->render_action_card(
						__( 'Offres et promotions', 'localcommerce-manager' ),
						__( 'Publiez vos promotions et vos offres anti-gaspillage.', 'localcommerce-manager' ),
						admin_url( 'admin.php?page=localcommerce-offers' ),
						__( 'Gérer les offres', 'localcommerce-manager' ),
						'tag'
					);
					$this->render_action_card(
						__( 'Demandes clients', 'localcommerce-manager' ),
						__( 'Consultez les messages et les demandes de réservation envoyés depuis votre site.', 'localcommerce-manager' ),
						admin_url( 'admin.php?page=localcommerce-inquiries' ),
						__( 'Traiter les demandes', 'localcommerce-manager' ),
						'email-alt'
					);
					$this->render_action_card(
						__( 'Stock', 'localcommerce-manager' ),
						__( 'Suivez les quantités, enregistrez les entrées et sorties et repérez les ruptures.', 'localcommerce-manager' ),
						admin_url( 'admin.php?page=localcommerce-stock' ),
						__( 'Gérer le stock', 'localcommerce-manager' ),
						'archive'
					);
					$this->render_action_card(
						__( 'Inventaires physiques', 'localcommerce-manager' ),
						__( 'Comptez les produits, identifiez les écarts et ajustez le stock avec un historique vérifiable.', 'localcommerce-manager' ),
						admin_url( 'admin.php?page=localcommerce-inventories' ),
						__( 'Réaliser un inventaire', 'localcommerce-manager' ),
						'clipboard'
					);
					$this->render_action_card(
						__( 'Alertes d’écart de stock', 'localcommerce-manager' ),
						__( 'Configurez un seuil de détection et consultez les alertes actives, résolues et clôturées.', 'localcommerce-manager' ),
						admin_url( 'admin.php?page=localcommerce-inventory-alerts' ),
						__( 'Gérer les alertes', 'localcommerce-manager' ),
						'warning'
					);
					$this->render_action_card(
						__( 'Approvisionnement', 'localcommerce-manager' ),
						__( 'Préparez vos commandes fournisseurs et enregistrez les livraisons, même partielles.', 'localcommerce-manager' ),
						admin_url( 'admin.php?page=localcommerce-purchase-orders' ),
						__( 'Gérer les commandes', 'localcommerce-manager' ),
						'clipboard'
					);
					$this->render_action_card(
						__( 'Ventes', 'localcommerce-manager' ),
						__( 'Enregistrez les ventes réalisées en magasin et consultez les totaux déclarés.', 'localcommerce-manager' ),
						admin_url( 'admin.php?page=localcommerce-sales' ),
						__( 'Suivre les ventes', 'localcommerce-manager' ),
						'cart'
					);
					$this->render_action_card(
						__( 'Pertes et invendus', 'localcommerce-manager' ),
						__( 'Déclarez les pertes, leur coût et les recettes récupérées.', 'localcommerce-manager' ),
						admin_url( 'admin.php?page=localcommerce-losses' ),
						__( 'Suivre les pertes', 'localcommerce-manager' ),
						'chart-bar'
					);
					?>
				</div>
			</section>

			<section class="lc-dashboard-section" aria-labelledby="lc-dashboard-site-title">
				<div class="lc-dashboard-section__heading">
					<h2 id="lc-dashboard-site-title"><?php esc_html_e( 'Créer et améliorer mon site', 'localcommerce-manager' ); ?></h2>
					<p><?php esc_html_e( 'Préparez vos pages, personnalisez votre vitrine et vérifiez le résultat publié.', 'localcommerce-manager' ); ?></p>
				</div>
				<div class="lc-card-grid">
					<?php
					$this->render_action_card(
						__( 'Configurer mon site', 'localcommerce-manager' ),
						__( 'Renseignez les informations de base et préparez les premières pages de votre site.', 'localcommerce-manager' ),
						admin_url( 'admin.php?page=localcommerce-setup' ),
						__( 'Ouvrir l’assistant', 'localcommerce-manager' ),
						'admin-tools'
					);
					$this->render_action_card(
						__( 'Pages du site', 'localcommerce-manager' ),
						__( 'Créez une page ou modifiez vos textes, images et sections avec Gutenberg.', 'localcommerce-manager' ),
						admin_url( 'admin.php?page=localcommerce-pages' ),
						__( 'Gérer les pages', 'localcommerce-manager' ),
						'admin-page'
					);
					$this->render_action_card(
						__( 'Modèles de pages', 'localcommerce-manager' ),
						__( 'Démarrez une page à partir d’une composition adaptée à votre activité.', 'localcommerce-manager' ),
						admin_url( 'admin.php?page=localcommerce-page-patterns' ),
						__( 'Choisir un modèle', 'localcommerce-manager' ),
						'layout'
					);
					$this->render_action_card(
						__( 'Démonstrations par métier', 'localcommerce-manager' ),
						__( 'Découvrez les six vitrines exemples et lancez la présentation commerciale.', 'localcommerce-manager' ),
						admin_url( 'admin.php?page=localcommerce-demos' ),
						__( 'Voir les démonstrations', 'localcommerce-manager' ),
						'welcome-view-site'
					);
					$this->render_action_card(
						__( 'Photos et documents', 'localcommerce-manager' ),
						__( 'Ajoutez et organisez les images utilisées sur votre site.', 'localcommerce-manager' ),
						admin_url( 'admin.php?page=localcommerce-media' ),
						__( 'Gérer les médias', 'localcommerce-manager' ),
						'images-alt2'
					);
					$this->render_action_card(
						__( 'Mon établissement', 'localcommerce-manager' ),
						__( 'Mettez à jour le nom, les coordonnées, les horaires et les réseaux sociaux.', 'localcommerce-manager' ),
						admin_url( 'admin.php?page=localcommerce-profile' ),
						__( 'Modifier le profil', 'localcommerce-manager' ),
						'store'
					);
					?>
				</div>
			</section>
		</div>
		<?php
	}

	/**
	 * Affiche la liste des pages du commerçant.
	 *
	 * @return void
	 */
	public function render_pages() {
		if ( ! current_user_can( 'edit_pages' ) ) {
			wp_die( esc_html__( 'Vous ne pouvez pas gérer les pages.', 'localcommerce-manager' ) );
		}

		$query_args = array(
			'post_type'      => 'page',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
			'posts_per_page' => 100,
			'orderby'        => 'modified',
			'order'          => 'DESC',
			'no_found_rows'  => true,
		);

		$pages = new WP_Query( $query_args );
		?>
		<div class="wrap lc-admin">
			<header class="lc-page-header">
				<div>
					<p class="lc-eyebrow"><?php esc_html_e( 'CONTENU DU SITE', 'localcommerce-manager' ); ?></p>
					<h1><?php esc_html_e( 'Pages du site', 'localcommerce-manager' ); ?></h1>
					<p><?php esc_html_e( 'Modifiez vos pages dans Gutenberg ou créez une nouvelle page à partir de zéro ou d’un modèle.', 'localcommerce-manager' ); ?></p>
				</div>
				<div class="lc-header-actions">
					<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=localcommerce-page-patterns' ) ); ?>"><?php esc_html_e( 'Partir d’un modèle', 'localcommerce-manager' ); ?></a>
					<a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=page' ) ); ?>"><?php esc_html_e( 'Créer une page vierge', 'localcommerce-manager' ); ?></a>
				</div>
			</header>

			<div class="lc-table-wrap">
				<table class="widefat striped lc-pages-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Titre', 'localcommerce-manager' ); ?></th>
							<th><?php esc_html_e( 'État', 'localcommerce-manager' ); ?></th>
							<th><?php esc_html_e( 'Dernière modification', 'localcommerce-manager' ); ?></th>
							<th><?php esc_html_e( 'Actions', 'localcommerce-manager' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( $pages->have_posts() ) : ?>
							<?php foreach ( $pages->posts as $page ) : ?>
								<tr>
									<td><strong><?php echo esc_html( get_the_title( $page ) ? get_the_title( $page ) : __( '(Sans titre)', 'localcommerce-manager' ) ); ?></strong></td>
									<td><?php echo esc_html( get_post_status_object( $page->post_status )->label ); ?></td>
									<td><?php echo esc_html( get_the_modified_date( get_option( 'date_format' ), $page ) ); ?></td>
									<td class="lc-row-actions">
										<?php if ( current_user_can( 'edit_post', $page->ID ) ) : ?>
											<a href="<?php echo esc_url( get_edit_post_link( $page->ID, '' ) ); ?>"><?php esc_html_e( 'Modifier', 'localcommerce-manager' ); ?></a>
										<?php endif; ?>
										<?php if ( 'publish' === $page->post_status ) : ?>
											<a href="<?php echo esc_url( get_permalink( $page ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Voir', 'localcommerce-manager' ); ?></a>
										<?php endif; ?>
										<?php if ( current_user_can( 'delete_post', $page->ID ) ) : ?>
											<a class="lc-delete-link" href="<?php echo esc_url( get_delete_post_link( $page->ID ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Envoyer cette page dans la corbeille ?', 'localcommerce-manager' ) ); ?>');"><?php esc_html_e( 'Mettre à la corbeille', 'localcommerce-manager' ); ?></a>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php else : ?>
							<tr><td colspan="4"><?php esc_html_e( 'Aucune page pour le moment. Créez votre première page.', 'localcommerce-manager' ); ?></td></tr>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
			<?php wp_reset_postdata(); ?>
		</div>
		<?php
	}


	/**
	 * Décrit les colonnes d'export du catalogue ou des offres.
	 *
	 * @param string $type Type d'export : products ou offers.
	 * @return array
	 */
	private function get_catalog_export_headers( $type ) {
		if ( 'losses' === $type ) {
			return array(
				'ID',
				'Date de perte',
				'Produit',
				'Motif',
				'Quantité perdue',
				'Coût unitaire EUR',
				'Coût total EUR',
				'Recettes récupérées EUR',
				'Déclaré le',
				'URL interne',
			);
		}

		if ( 'products' === $type ) {
			return array(
				'ID',
				'Nom',
				'Slug',
				'Statut',
				'Catégories',
				'Description courte',
				'Description',
				'Prix EUR',
				'Mode de prix',
				'Stock suivi',
				'Stock actuel',
				'Seuil alerte stock',
				'Origine / provenance',
				'Morceau / pièce',
				'Race',
				'Maturation',
				'Farine / céréales',
				'Allergènes',
				'Poids / format',
				'Ingrédients / composition',
				'Variété',
				'Couleurs',
				'Saison',
				'Marque',
				'Matière / matériau',
				'Taille / dimensions',
				'Contenance',
				'Image URL',
				'URL publique',
				'Créé le',
				'Modifié le',
			);
		}

		return array(
			'ID',
			'Nom',
			'Slug',
			'Statut',
			'Type d’offre',
			'Prix initial EUR',
			'Prix proposé EUR',
			'Quantité disponible',
			'Disponible à partir de',
			'Disponible jusqu’au',
			'Description courte',
			'Description',
			'Image URL',
			'URL publique',
			'Créé le',
			'Modifié le',
		);
	}

	/**
	 * Neutralise les cellules textuelles susceptibles d'être interprétées comme formules.
	 *
	 * @param mixed $value Valeur de cellule.
	 * @return string
	 */
	private function sanitize_catalog_csv_cell( $value ) {
		if ( ! is_scalar( $value ) && null !== $value ) {
			return '';
		}

		$value = (string) $value;

		// Évite l'exécution de formules Excel/LibreOffice lorsque le CSV est ouvert.
		if ( preg_match( '/^[\x00-\x20]*[=+\-@]/u', $value ) ) {
			$value = "'" . $value;
		}

		return $value;
	}

	/**
	 * Construit une ligne CSV pour un produit ou une offre.
	 *
	 * @param WP_Post $post Publication à exporter.
	 * @param string  $type Type d'export : products ou offers.
	 * @return array
	 */
	private function get_catalog_export_row( $post, $type ) {
		if ( ! $post instanceof WP_Post ) {
			return array();
		}

		if ( 'losses' === $type && 'cancelled' === get_post_meta( $post->ID, '_lc_loss_status', true ) ) {
			return array();
		}

		$base = array(
			absint( $post->ID ),
			$post->post_title,
			$post->post_name,
			$post->post_status,
		);

		if ( 'products' === $type ) {
			$terms = get_the_terms( $post->ID, 'lc_product_category' );
			$categories = array();

			if ( is_array( $terms ) ) {
				foreach ( $terms as $term ) {
					if ( $term instanceof WP_Term ) {
						$categories[] = $term->name;
					}
				}
			}

			$meta_keys = array(
				'_lc_attr_origin',
				'_lc_attr_piece',
				'_lc_attr_race',
				'_lc_attr_maturation',
				'_lc_attr_flour',
				'_lc_attr_allergens',
				'_lc_attr_weight',
				'_lc_attr_ingredients',
				'_lc_attr_variety',
				'_lc_attr_colors',
				'_lc_attr_season',
				'_lc_attr_brand',
				'_lc_attr_material',
				'_lc_attr_size',
				'_lc_attr_volume',
			);
			$attributes = array();
			foreach ( $meta_keys as $meta_key ) {
				$attributes[] = get_post_meta( $post->ID, $meta_key, true );
			}

			$price = max( 0, (float) get_post_meta( $post->ID, '_lc_product_price', true ) );
			$row   = array_merge(
				$base,
				array(
					implode( ' | ', $categories ),
					get_the_excerpt( $post ),
					wp_strip_all_tags( strip_shortcodes( $post->post_content ) ),
					number_format( $price, 2, '.', '' ),
					get_post_meta( $post->ID, '_lc_product_price_mode', true ),
					get_post_meta( $post->ID, '_lc_stock_tracked', true ) ? 'oui' : 'non',
					absint( get_post_meta( $post->ID, '_lc_stock_quantity', true ) ),
					absint( get_post_meta( $post->ID, '_lc_stock_alert_threshold', true ) ),
				),
				$attributes,
				array(
					get_the_post_thumbnail_url( $post, 'full' ),
					get_permalink( $post ),
					get_post_time( 'c', true, $post ),
					get_post_modified_time( 'c', true, $post ),
				)
			);

			return array_map( array( $this, 'sanitize_catalog_csv_cell' ), $row );
		}

		if ( 'losses' === $type ) {
			$quantity      = absint( get_post_meta( $post->ID, '_lc_loss_quantity', true ) );
			$unit_cost     = max( 0, (float) get_post_meta( $post->ID, '_lc_loss_unit_cost', true ) );
			$recovered     = max( 0, (float) get_post_meta( $post->ID, '_lc_loss_recovered_amount', true ) );
			$reason        = get_post_meta( $post->ID, '_lc_loss_reason', true );
			$reason_labels = $this->get_loss_reasons();
			$reason_label  = isset( $reason_labels[ $reason ] ) ? $reason_labels[ $reason ] : $reason_labels['other'];
			$loss_date     = get_post_meta( $post->ID, '_lc_loss_date', true );
			$product       = get_post_meta( $post->ID, '_lc_loss_product', true );
			$loss_date     = is_string( $loss_date ) ? $loss_date : '';

			$row = array_merge(
				$base,
				array(
					$loss_date,
					$product,
					$reason_label,
					$quantity,
					number_format( $unit_cost, 2, '.', '' ),
					number_format( $quantity * $unit_cost, 2, '.', '' ),
					number_format( $recovered, 2, '.', '' ),
					get_post_time( 'c', true, $post ),
					get_edit_post_link( $post->ID, 'raw' ),
				)
			);

			return array_map( array( $this, 'sanitize_catalog_csv_cell' ), $row );
		}

		if ( 'offers' === $type ) {
			$kind = get_post_meta( $post->ID, '_lc_offer_kind', true );
			$kind = in_array( $kind, array( 'commercial', 'anti_waste' ), true ) ? $kind : 'commercial';
			$original_price = max( 0, (float) get_post_meta( $post->ID, '_lc_price_original', true ) );
			$offer_price    = max( 0, (float) get_post_meta( $post->ID, '_lc_price_offer', true ) );

			$row = array_merge(
				$base,
				array(
					'anti_waste' === $kind ? 'anti_waste' : 'commercial',
					number_format( $original_price, 2, '.', '' ),
					number_format( $offer_price, 2, '.', '' ),
					absint( get_post_meta( $post->ID, '_lc_quantity_available', true ) ),
					get_post_meta( $post->ID, '_lc_available_from', true ),
					get_post_meta( $post->ID, '_lc_available_until', true ),
					get_the_excerpt( $post ),
					wp_strip_all_tags( strip_shortcodes( $post->post_content ) ),
					get_the_post_thumbnail_url( $post, 'full' ),
					get_permalink( $post ),
					get_post_time( 'c', true, $post ),
					get_post_modified_time( 'c', true, $post ),
				)
			);

			return array_map( array( $this, 'sanitize_catalog_csv_cell' ), $row );
		}

		return array();
	}

	/**
	 * Télécharge le catalogue produits ou les offres au format CSV UTF-8.
	 *
	 * @return void
	 */
	public function export_catalog_csv() {
		$type = isset( $_GET['type'] ) && is_string( $_GET['type'] )
			? sanitize_key( wp_unslash( $_GET['type'] ) )
			: '';

		$capability = 'products' === $type
			? 'edit_lc_products'
			: ( 'offers' === $type ? 'edit_lc_offers' : ( 'losses' === $type ? 'manage_localcommerce' : '' ) );

		if ( '' === $capability ) {
			wp_die( esc_html__( 'Type d’export invalide.', 'localcommerce-manager' ), '', array( 'response' => 400 ) );
		}

		if ( ! current_user_can( $capability ) ) {
			wp_die( esc_html__( 'Vous ne pouvez pas exporter ces données.', 'localcommerce-manager' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'lc_export_catalog_csv_' . $type );

		if ( headers_sent() ) {
			wp_die( esc_html__( 'Le téléchargement CSV ne peut pas commencer car des données ont déjà été envoyées.', 'localcommerce-manager' ) );
		}

		$post_type = 'products' === $type ? 'lc_product' : ( 'offers' === $type ? 'lc_offer' : 'lc_loss' );
		$filename  = sprintf(
			'localcommerce-%s-%s.csv',
			$type,
			current_datetime()->format( 'Y-m-d-His' )
		);

		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );
		header( 'X-Content-Type-Options: nosniff' );

		$output = fopen( 'php://output', 'w' );
		if ( false === $output ) {
			wp_die( esc_html__( 'Impossible de générer le fichier CSV.', 'localcommerce-manager' ) );
		}

		// BOM UTF-8 : meilleure compatibilité avec Excel sur les postes français.
		fwrite( $output, "\xEF\xBB\xBF" );
		fputcsv( $output, $this->get_catalog_export_headers( $type ), ';', '"', '' );

		$page      = 1;
		$max_pages = 1;
		do {
			$query_args = array(
				'post_type'              => $post_type,
				'post_status'            => 'losses' === $type ? 'private' : array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page'         => 200,
				'paged'                  => $page,
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'perm'                   => 'editable',
				'no_found_rows'          => false,
				'update_post_meta_cache' => true,
				'update_post_term_cache' => true,
			);

			if ( 'losses' === $type ) {
				$period = isset( $_GET['period'] ) && is_string( $_GET['period'] )
					? sanitize_key( wp_unslash( $_GET['period'] ) )
					: 'all';
				if ( ! in_array( $period, array( 'all', 'month', 'previous_month', 'year' ), true ) ) {
					$period = 'all';
				}

				$now = current_datetime();
				switch ( $period ) {
					case 'month':
						$period_start = $now->format( 'Y-m-01' );
						$period_end   = $now->format( 'Y-m-t' );
						break;
					case 'previous_month':
						$previous_month = $now->modify( 'first day of previous month' );
						$period_start   = $previous_month->format( 'Y-m-01' );
						$period_end     = $previous_month->format( 'Y-m-t' );
						break;
					case 'year':
						$period_start = $now->format( 'Y-01-01' );
						$period_end   = $now->format( 'Y-12-31' );
						break;
					default:
						$period_start = '';
						$period_end   = '';
						break;
				}

				if ( '' !== $period_start && '' !== $period_end ) {
					$query_args['meta_query'] = array(
						array(
							'key'     => '_lc_loss_date',
							'value'   => array( $period_start, $period_end ),
							'compare' => 'BETWEEN',
							'type'    => 'DATE',
						),
					);
				}
			}

			$query = new WP_Query( $query_args );

			foreach ( $query->posts as $post ) {
				$row = $this->get_catalog_export_row( $post, $type );
				if ( $row ) {
					fputcsv( $output, $row, ';', '"', '' );
				}
			}

			$max_pages = max( 1, absint( $query->max_num_pages ) );
			wp_reset_postdata();
			++$page;
		} while ( $page <= $max_pages );

		fclose( $output );
		exit;
	}

	/**
	 * Affiche les liens vers la gestion WooCommerce.
	 *
	 * @return void
	 */
	public function render_products() {
		if ( ! current_user_can( 'edit_lc_products' ) ) {
			wp_die( esc_html__( 'Vous ne pouvez pas gérer les produits.', 'localcommerce-manager' ) );
		}

		$export_url = wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'lc_export_catalog_csv',
					'type'   => 'products',
				),
				admin_url( 'admin-post.php' )
			),
			'lc_export_catalog_csv_products'
		);
		?>
		<div class="wrap lc-admin">
			<header class="lc-page-header">
				<div>
					<p class="lc-eyebrow"><?php esc_html_e( 'CATALOGUE', 'localcommerce-manager' ); ?></p>
					<h1><?php esc_html_e( 'Produits', 'localcommerce-manager' ); ?></h1>
					<p><?php esc_html_e( 'Présentez vos produits sans activer de panier ni de paiement en ligne. Le catalogue LocalCommerce est intégré à WordPress.', 'localcommerce-manager' ); ?></p>
				</div>
				<div class="lc-page-header__actions">
					<a class="button" href="<?php echo esc_url( $export_url ); ?>"><?php esc_html_e( 'Exporter le catalogue CSV', 'localcommerce-manager' ); ?></a>
					<a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=lc_product' ) ); ?>"><?php esc_html_e( 'Ajouter un produit', 'localcommerce-manager' ); ?></a>
				</div>
			</header>
			<div class="lc-card-grid">
				<?php
				$this->render_action_card(
					__( 'Tous les produits', 'localcommerce-manager' ),
					__( 'Consultez, recherchez et modifiez les produits de votre catalogue LocalCommerce.', 'localcommerce-manager' ),
					admin_url( 'edit.php?post_type=lc_product' ),
					__( 'Ouvrir le catalogue', 'localcommerce-manager' )
				);
				$this->render_action_card(
					__( 'Catégories de produits', 'localcommerce-manager' ),
					__( 'Organisez votre catalogue par familles, rayons ou types de prestations.', 'localcommerce-manager' ),
					admin_url( 'edit-tags.php?taxonomy=lc_product_category&post_type=lc_product' ),
					__( 'Gérer les catégories', 'localcommerce-manager' )
				);
				?>
			</div>
			<?php if ( class_exists( 'WooCommerce' ) ) : ?>
				<div class="lc-card-grid">
					<?php
					$this->render_action_card(
						__( 'Catalogue WooCommerce (optionnel)', 'localcommerce-manager' ),
						__( 'Accédez séparément aux produits WooCommerce si votre commerce utilise aussi une boutique avec panier et paiement.', 'localcommerce-manager' ),
						admin_url( 'edit.php?post_type=product' ),
						__( 'Ouvrir WooCommerce', 'localcommerce-manager' )
					);
					?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Affiche les liens de gestion des offres.
	 *
	 * @return void
	 */
	public function render_offers() {
		if ( ! current_user_can( 'edit_lc_offers' ) ) {
			wp_die( esc_html__( 'Vous ne pouvez pas gérer les offres.', 'localcommerce-manager' ) );
		}

		$export_url = wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'lc_export_catalog_csv',
					'type'   => 'offers',
				),
				admin_url( 'admin-post.php' )
			),
			'lc_export_catalog_csv_offers'
		);
		?>
		<div class="wrap lc-admin">
			<header class="lc-page-header">
				<div>
					<p class="lc-eyebrow"><?php esc_html_e( 'PROMOTIONS ET ANTI-GASPILLAGE', 'localcommerce-manager' ); ?></p>
					<h1><?php esc_html_e( 'Offres', 'localcommerce-manager' ); ?></h1>
					<p><?php esc_html_e( 'Publiez des offres temporaires et informez vos clients des disponibilités.', 'localcommerce-manager' ); ?></p>
				</div>
				<a class="button" href="<?php echo esc_url( $export_url ); ?>"><?php esc_html_e( 'Exporter les offres CSV', 'localcommerce-manager' ); ?></a>
			</header>
			<div class="lc-card-grid">
				<?php
				$this->render_action_card(
					__( 'Toutes les offres', 'localcommerce-manager' ),
					__( 'Consultez les offres déjà créées et modifiez leur contenu.', 'localcommerce-manager' ),
					admin_url( 'edit.php?post_type=lc_offer' ),
					__( 'Voir les offres', 'localcommerce-manager' )
				);
				$this->render_action_card(
					__( 'Créer une offre', 'localcommerce-manager' ),
					__( 'Créez une promotion commerciale ou une offre anti-gaspillage.', 'localcommerce-manager' ),
					admin_url( 'post-new.php?post_type=lc_offer' ),
					__( 'Créer une offre', 'localcommerce-manager' )
				);
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Affiche les accès à la médiathèque.
	 *
	 * @return void
	 */
	public function render_media() {
		if ( ! current_user_can( 'upload_files' ) ) {
			wp_die( esc_html__( 'Vous ne pouvez pas gérer les médias.', 'localcommerce-manager' ) );
		}
		?>
		<div class="wrap lc-admin">
			<header class="lc-page-header">
				<div>
					<p class="lc-eyebrow"><?php esc_html_e( 'IMAGES ET DOCUMENTS', 'localcommerce-manager' ); ?></p>
					<h1><?php esc_html_e( 'Médiathèque', 'localcommerce-manager' ); ?></h1>
					<p><?php esc_html_e( 'Ajoutez les photos de votre boutique et de vos produits. Vous pourrez ensuite les sélectionner dans l’éditeur de pages.', 'localcommerce-manager' ); ?></p>
				</div>
			</header>
			<div class="lc-card-grid">
				<?php
				$this->render_action_card(
					__( 'Bibliothèque de médias', 'localcommerce-manager' ),
					__( 'Parcourez, recherchez et organisez les fichiers déjà envoyés.', 'localcommerce-manager' ),
					admin_url( 'upload.php' ),
					__( 'Ouvrir la médiathèque', 'localcommerce-manager' )
				);
				$this->render_action_card(
					__( 'Ajouter des médias', 'localcommerce-manager' ),
					__( 'Téléversez de nouvelles images ou des documents.', 'localcommerce-manager' ),
					admin_url( 'media-new.php' ),
					__( 'Ajouter des fichiers', 'localcommerce-manager' )
				);
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Enregistre les informations publiques du commerce.
	 *
	 * @return void
	 */
	public function save_business_profile() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			wp_die( esc_html__( 'Action non autorisée.', 'localcommerce-manager' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'lc_save_business_profile', 'lc_business_nonce' );

		$submitted = isset( $_POST['business'] ) && is_array( $_POST['business'] ) ? wp_unslash( $_POST['business'] ) : array();
		$activity  = isset( $submitted['activity'] ) && is_string( $submitted['activity'] ) ? sanitize_key( $submitted['activity'] ) : 'autre';
		if ( ! array_key_exists( $activity, $this->get_business_types() ) ) {
			$activity = 'autre';
		}

		$profile = array(
			'name'     => isset( $submitted['name'] ) ? sanitize_text_field( $submitted['name'] ) : '',
			'activity' => $activity,
			'phone'    => isset( $submitted['phone'] ) ? sanitize_text_field( $submitted['phone'] ) : '',
			'email'    => isset( $submitted['email'] ) ? sanitize_email( $submitted['email'] ) : '',
			'address'  => isset( $submitted['address'] ) ? sanitize_textarea_field( $submitted['address'] ) : '',
			'whatsapp' => isset( $submitted['whatsapp'] ) ? sanitize_text_field( $submitted['whatsapp'] ) : '',
			'hours'    => isset( $submitted['hours'] ) && is_string( $submitted['hours'] ) ? sanitize_textarea_field( $submitted['hours'] ) : '',
			'description'        => isset( $submitted['description'] ) && is_string( $submitted['description'] ) ? sanitize_textarea_field( $submitted['description'] ) : '',
			'facebook_url'       => isset( $submitted['facebook_url'] ) && is_string( $submitted['facebook_url'] ) ? esc_url_raw( $submitted['facebook_url'], array( 'http', 'https' ) ) : '',
			'instagram_url'      => isset( $submitted['instagram_url'] ) && is_string( $submitted['instagram_url'] ) ? esc_url_raw( $submitted['instagram_url'], array( 'http', 'https' ) ) : '',
			'tiktok_url'         => isset( $submitted['tiktok_url'] ) && is_string( $submitted['tiktok_url'] ) ? esc_url_raw( $submitted['tiktok_url'], array( 'http', 'https' ) ) : '',
			'google_business_url'=> isset( $submitted['google_business_url'] ) && is_string( $submitted['google_business_url'] ) ? esc_url_raw( $submitted['google_business_url'], array( 'http', 'https' ) ) : '',
		);

		update_option( 'localcommerce_business_profile', $profile, false );
		update_option( 'blogdescription', $profile['description'] );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'localcommerce-profile',
					'updated' => '1',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Affiche les informations de l'établissement.
	 *
	 * @return void
	 */
	public function render_business_profile() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			wp_die( esc_html__( 'Vous ne pouvez pas modifier ces informations.', 'localcommerce-manager' ) );
		}

		$profile = wp_parse_args(
			get_option( 'localcommerce_business_profile', array() ),
			array(
				'name'     => '',
				'activity' => 'autre',
				'phone'    => '',
				'email'    => '',
				'address'  => '',
				'whatsapp' => '',
				'hours'                => '',
				'description'         => '',
				'facebook_url'        => '',
				'instagram_url'       => '',
				'tiktok_url'          => '',
				'google_business_url' => '',
			)
		);
		?>
		<div class="wrap lc-admin">
			<header class="lc-page-header">
				<div>
					<p class="lc-eyebrow"><?php esc_html_e( 'IDENTITÉ ET COORDONNÉES', 'localcommerce-manager' ); ?></p>
					<h1><?php esc_html_e( 'Mon établissement', 'localcommerce-manager' ); ?></h1>
					<p><?php esc_html_e( 'Ces informations pourront être réutilisées dans les blocs du site et les modèles de pages.', 'localcommerce-manager' ); ?></p>
				</div>
			</header>

			<?php if ( isset( $_GET['updated'] ) && is_string( $_GET['updated'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['updated'] ) ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Les informations du commerce ont été enregistrées.', 'localcommerce-manager' ); ?></p></div>
			<?php endif; ?>

			<form class="lc-form-card" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="lc_save_business_profile">
				<?php wp_nonce_field( 'lc_save_business_profile', 'lc_business_nonce' ); ?>

				<div class="lc-form-grid">
					<p>
						<label for="lc-business-name"><?php esc_html_e( 'Nom du commerce', 'localcommerce-manager' ); ?></label>
						<input class="regular-text" id="lc-business-name" name="business[name]" type="text" value="<?php echo esc_attr( $profile['name'] ); ?>" required>
					</p>
					<p>
						<label for="lc-business-activity"><?php esc_html_e( 'Activité', 'localcommerce-manager' ); ?></label>
						<select id="lc-business-activity" name="business[activity]">
							<?php foreach ( $this->get_business_types() as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $profile['activity'], $key ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
					<p>
						<label for="lc-business-phone"><?php esc_html_e( 'Téléphone', 'localcommerce-manager' ); ?></label>
						<input class="regular-text" id="lc-business-phone" name="business[phone]" type="tel" value="<?php echo esc_attr( $profile['phone'] ); ?>">
					</p>
					<p>
						<label for="lc-business-email"><?php esc_html_e( 'Adresse e-mail', 'localcommerce-manager' ); ?></label>
						<input class="regular-text" id="lc-business-email" name="business[email]" type="email" value="<?php echo esc_attr( $profile['email'] ); ?>">
					</p>
					<p class="lc-form-wide">
						<label for="lc-business-address"><?php esc_html_e( 'Adresse', 'localcommerce-manager' ); ?></label>
						<textarea class="large-text" rows="2" id="lc-business-address" name="business[address]"><?php echo esc_textarea( $profile['address'] ); ?></textarea>
					</p>
					<p>
						<label for="lc-business-whatsapp"><?php esc_html_e( 'WhatsApp (numéro international)', 'localcommerce-manager' ); ?></label>
						<input class="regular-text" id="lc-business-whatsapp" name="business[whatsapp]" type="tel" value="<?php echo esc_attr( $profile['whatsapp'] ); ?>" placeholder="+33600000000">
					</p>
					<p class="lc-form-wide">
						<label for="lc-business-hours"><?php esc_html_e( 'Horaires d’ouverture', 'localcommerce-manager' ); ?></label>
						<textarea class="large-text" rows="4" id="lc-business-hours" name="business[hours]"><?php echo esc_textarea( $profile['hours'] ); ?></textarea>
					</p>
					<p class="lc-form-wide">
						<label for="lc-business-description"><?php esc_html_e( 'Présentation du commerce', 'localcommerce-manager' ); ?></label>
						<textarea class="large-text" rows="3" maxlength="500" id="lc-business-description" name="business[description]"><?php echo esc_textarea( $profile['description'] ); ?></textarea>
						<span class="description"><?php esc_html_e( 'Une présentation courte et précise améliore les aperçus et aide les visiteurs à comprendre votre activité.', 'localcommerce-manager' ); ?></span>
					</p>
					<p>
						<label for="lc-business-facebook"><?php esc_html_e( 'Page Facebook', 'localcommerce-manager' ); ?></label>
						<input class="regular-text" id="lc-business-facebook" name="business[facebook_url]" type="url" value="<?php echo esc_attr( $profile['facebook_url'] ); ?>" placeholder="https://www.facebook.com/">
					</p>
					<p>
						<label for="lc-business-instagram"><?php esc_html_e( 'Compte Instagram', 'localcommerce-manager' ); ?></label>
						<input class="regular-text" id="lc-business-instagram" name="business[instagram_url]" type="url" value="<?php echo esc_attr( $profile['instagram_url'] ); ?>" placeholder="https://www.instagram.com/">
					</p>
					<p>
						<label for="lc-business-tiktok"><?php esc_html_e( 'Compte TikTok', 'localcommerce-manager' ); ?></label>
						<input class="regular-text" id="lc-business-tiktok" name="business[tiktok_url]" type="url" value="<?php echo esc_attr( $profile['tiktok_url'] ); ?>" placeholder="https://www.tiktok.com/">
					</p>
					<p class="lc-form-wide">
						<label for="lc-business-google"><?php esc_html_e( 'Fiche Google Business Profile', 'localcommerce-manager' ); ?></label>
						<input class="large-text" id="lc-business-google" name="business[google_business_url]" type="url" value="<?php echo esc_attr( $profile['google_business_url'] ); ?>" placeholder="https://maps.google.com/">
					</p>
				</div>

				<?php submit_button( __( 'Enregistrer les informations', 'localcommerce-manager' ) ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Présente les modèles métier disponibles pour créer une page.
	 *
	 * @return void
	 */
	public function render_page_patterns() {
		if ( ! current_user_can( 'edit_pages' ) ) {
			wp_die( esc_html__( 'Vous ne pouvez pas créer de pages.', 'localcommerce-manager' ) );
		}

		$patterns = array(
			'boucherie-home'   => array(
				'title'       => __( 'Accueil — Boucherie', 'localcommerce-manager' ),
				'description' => __( 'Présentation de la boucherie, sélection de viandes et contact.', 'localcommerce-manager' ),
			),
			'boulangerie-home' => array(
				'title'       => __( 'Accueil — Boulangerie', 'localcommerce-manager' ),
				'description' => __( 'Mise en avant du pain, des viennoiseries et du savoir-faire artisanal.', 'localcommerce-manager' ),
			),
			'fleuriste-home'   => array(
				'title'       => __( 'Accueil — Fleuriste', 'localcommerce-manager' ),
				'description' => __( 'Bouquets, compositions florales et créations de saison.', 'localcommerce-manager' ),
			),
			'epicerie-home'    => array(
				'title'       => __( 'Accueil — Épicerie', 'localcommerce-manager' ),
				'description' => __( 'Produits du quotidien, spécialités et producteurs locaux.', 'localcommerce-manager' ),
			),
			'mode-home'        => array(
				'title'       => __( 'Accueil — Mode', 'localcommerce-manager' ),
				'description' => __( 'Collections, nouveautés et présentation de la boutique.', 'localcommerce-manager' ),
			),
			'decoration-home'  => array(
				'title'       => __( 'Accueil — Décoration', 'localcommerce-manager' ),
				'description' => __( 'Objets, mobilier et idées pour la maison.', 'localcommerce-manager' ),
			),
		);
		$registry = class_exists( 'WP_Block_Patterns_Registry' ) ? WP_Block_Patterns_Registry::get_instance() : null;
		?>
		<div class="wrap lc-admin">
			<header class="lc-page-header">
				<div>
					<p class="lc-eyebrow"><?php esc_html_e( 'BIBLIOTHÈQUE DE MODÈLES', 'localcommerce-manager' ); ?></p>
					<h1><?php esc_html_e( 'Créer une page avec un modèle', 'localcommerce-manager' ); ?></h1>
					<p><?php esc_html_e( 'Choisissez une composition adaptée à votre activité. Le contenu sera copié dans une nouvelle page brouillon que vous pourrez ensuite modifier avec Gutenberg.', 'localcommerce-manager' ); ?></p>
				</div>
			</header>

			<?php if ( ! $registry ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'La bibliothèque de modèles WordPress est indisponible. Vérifiez que le thème LocalCommerce est actif.', 'localcommerce-manager' ); ?></p></div>
			<?php else : ?>
				<div class="lc-pattern-grid">
					<?php foreach ( $patterns as $slug => $details ) : ?>
						<?php $registered_pattern = $registry->get_registered( 'localcommerce-theme/' . $slug ); ?>
						<section class="lc-pattern-card">
							<div class="lc-pattern-card__preview" aria-hidden="true">
								<span class="dashicons dashicons-layout"></span>
								<strong><?php echo esc_html( $details['title'] ); ?></strong>
							</div>
							<div class="lc-pattern-card__body">
								<h2><?php echo esc_html( $details['title'] ); ?></h2>
								<p><?php echo esc_html( $details['description'] ); ?></p>
								<?php if ( is_array( $registered_pattern ) && ! empty( $registered_pattern['content'] ) ) : ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
										<input type="hidden" name="action" value="lc_create_page_from_pattern">
										<input type="hidden" name="pattern" value="<?php echo esc_attr( $slug ); ?>">
										<?php wp_nonce_field( 'lc_create_page_from_pattern' ); ?>
										<label class="screen-reader-text" for="lc-page-title-<?php echo esc_attr( $slug ); ?>"><?php esc_html_e( 'Titre de la nouvelle page', 'localcommerce-manager' ); ?></label>
										<input class="lc-pattern-title" id="lc-page-title-<?php echo esc_attr( $slug ); ?>" name="page_title" type="text" value="<?php echo esc_attr( $details['title'] ); ?>" required>
										<button class="button button-primary" type="submit"><?php esc_html_e( 'Créer cette page', 'localcommerce-manager' ); ?></button>
									</form>
								<?php else : ?>
									<p class="lc-pattern-unavailable"><?php esc_html_e( 'Ce modèle n’est pas enregistré. Vérifiez que le thème LocalCommerce est actif.', 'localcommerce-manager' ); ?></p>
								<?php endif; ?>
							</div>
						</section>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Crée un brouillon à partir d'un modèle Gutenberg autorisé.
	 *
	 * @return void
	 */
	public function create_page_from_pattern() {
		if ( ! current_user_can( 'edit_pages' ) ) {
			wp_die( esc_html__( 'Vous ne pouvez pas créer de pages.', 'localcommerce-manager' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'lc_create_page_from_pattern' );

		$allowed_patterns = array(
			'boucherie-home',
			'boulangerie-home',
			'fleuriste-home',
			'epicerie-home',
			'mode-home',
			'decoration-home',
		);
		$submitted_pattern = isset( $_POST['pattern'] ) && is_string( $_POST['pattern'] ) ? sanitize_key( wp_unslash( $_POST['pattern'] ) ) : '';

		if ( ! in_array( $submitted_pattern, $allowed_patterns, true ) ) {
			wp_die( esc_html__( 'Le modèle sélectionné n’est pas autorisé.', 'localcommerce-manager' ), '', array( 'response' => 400 ) );
		}

		$registry = class_exists( 'WP_Block_Patterns_Registry' ) ? WP_Block_Patterns_Registry::get_instance() : null;
		$pattern  = $registry ? $registry->get_registered( 'localcommerce-theme/' . $submitted_pattern ) : null;

		if ( ! is_array( $pattern ) || empty( $pattern['content'] ) || ! is_string( $pattern['content'] ) ) {
			wp_die( esc_html__( 'Le modèle demandé est introuvable. Vérifiez que le thème LocalCommerce est actif.', 'localcommerce-manager' ), '', array( 'response' => 404 ) );
		}

		$page_title = isset( $_POST['page_title'] ) && is_string( $_POST['page_title'] ) ? sanitize_text_field( wp_unslash( $_POST['page_title'] ) ) : '';
		if ( '' === $page_title ) {
			$page_title = __( 'Nouvelle page', 'localcommerce-manager' );
		}

		$page_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_title'   => $page_title,
				'post_content' => $pattern['content'],
				'post_author'  => get_current_user_id(),
			),
			true
		);

		if ( is_wp_error( $page_id ) ) {
			wp_die( esc_html( $page_id->get_error_message() ), '', array( 'response' => 500 ) );
		}

		$edit_url = add_query_arg(
			array(
				'post'   => absint( $page_id ),
				'action' => 'edit',
			),
			admin_url( 'post.php' )
		);

		wp_safe_redirect( $edit_url );
		exit;
	}



	/**
	 * Affiche l'assistant de première configuration du commerce.
	 *
	 * @return void
	 */
	public function render_setup() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			wp_die( esc_html__( 'Vous ne pouvez pas configurer le commerce.', 'localcommerce-manager' ) );
		}

		$profile = wp_parse_args(
			get_option( 'localcommerce_business_profile', array() ),
			array(
				'name'     => '',
				'activity' => 'autre',
				'phone'    => '',
				'email'    => '',
				'address'  => '',
				'whatsapp' => '',
				'hours'                => '',
				'description'         => '',
				'facebook_url'        => '',
				'instagram_url'       => '',
				'tiktok_url'          => '',
				'google_business_url' => '',
			)
		);
		?>
		<div class="wrap lc-admin">
			<header class="lc-page-header">
				<div>
					<p class="lc-eyebrow"><?php esc_html_e( 'MISE EN SERVICE', 'localcommerce-manager' ); ?></p>
					<h1><?php esc_html_e( 'Assistant de démarrage', 'localcommerce-manager' ); ?></h1>
					<p><?php esc_html_e( 'Renseignez votre établissement. LocalCommerce préparera un premier ensemble de pages brouillon, avec une composition adaptée à votre activité.', 'localcommerce-manager' ); ?></p>
				</div>
			</header>

			<?php if ( isset( $_GET['setup_done'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['setup_done'] ) ) ) : ?>
				<div class="notice notice-success is-dismissible">
					<p>
						<?php
						printf(
							/* translators: 1: number of created pages, 2: number of existing pages, 3: number of errors. */
							esc_html__( 'Configuration enregistrée. Pages créées : %1$d · Pages déjà présentes : %2$d · Erreurs : %3$d. Les nouvelles pages sont des brouillons à relire avant publication.', 'localcommerce-manager' ),
							isset( $_GET['created'] ) ? absint( $_GET['created'] ) : 0,
							isset( $_GET['skipped'] ) ? absint( $_GET['skipped'] ) : 0,
							isset( $_GET['failed'] ) ? absint( $_GET['failed'] ) : 0
						);
						?>
					</p>
				</div>
			<?php endif; ?>

			<form class="lc-form-card lc-setup-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="lc_run_setup">
				<?php wp_nonce_field( 'lc_run_setup' ); ?>

				<h2><?php esc_html_e( '1. Votre établissement', 'localcommerce-manager' ); ?></h2>
				<div class="lc-form-grid">
					<p>
						<label for="lc-setup-name"><?php esc_html_e( 'Nom du commerce', 'localcommerce-manager' ); ?></label>
						<input class="regular-text" id="lc-setup-name" name="business[name]" type="text" value="<?php echo esc_attr( $profile['name'] ); ?>" required>
					</p>
					<p>
						<label for="lc-setup-activity"><?php esc_html_e( 'Activité principale', 'localcommerce-manager' ); ?></label>
						<select id="lc-setup-activity" name="business[activity]">
							<?php foreach ( $this->get_business_types() as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $profile['activity'], $key ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
					<p>
						<label for="lc-setup-phone"><?php esc_html_e( 'Téléphone', 'localcommerce-manager' ); ?></label>
						<input class="regular-text" id="lc-setup-phone" name="business[phone]" type="tel" value="<?php echo esc_attr( $profile['phone'] ); ?>">
					</p>
					<p>
						<label for="lc-setup-email"><?php esc_html_e( 'Adresse e-mail', 'localcommerce-manager' ); ?></label>
						<input class="regular-text" id="lc-setup-email" name="business[email]" type="email" value="<?php echo esc_attr( $profile['email'] ); ?>">
					</p>
					<p class="lc-form-wide">
						<label for="lc-setup-address"><?php esc_html_e( 'Adresse', 'localcommerce-manager' ); ?></label>
						<textarea class="large-text" id="lc-setup-address" name="business[address]" rows="2"><?php echo esc_textarea( $profile['address'] ); ?></textarea>
					</p>
					<p>
						<label for="lc-setup-whatsapp"><?php esc_html_e( 'WhatsApp (numéro international)', 'localcommerce-manager' ); ?></label>
						<input class="regular-text" id="lc-setup-whatsapp" name="business[whatsapp]" type="tel" value="<?php echo esc_attr( $profile['whatsapp'] ); ?>" placeholder="+33600000000">
					</p>
					<p class="lc-form-wide">
						<label for="lc-setup-hours"><?php esc_html_e( 'Horaires d’ouverture', 'localcommerce-manager' ); ?></label>
						<textarea class="large-text" id="lc-setup-hours" name="business[hours]" rows="4"><?php echo esc_textarea( $profile['hours'] ); ?></textarea>
					</p>
					<p class="lc-form-wide">
						<label for="lc-setup-description"><?php esc_html_e( 'Présentation du commerce', 'localcommerce-manager' ); ?></label>
						<textarea class="large-text" id="lc-setup-description" name="business[description]" rows="3" maxlength="500"><?php echo esc_textarea( $profile['description'] ); ?></textarea>
					</p>
					<p>
						<label for="lc-setup-facebook"><?php esc_html_e( 'Page Facebook', 'localcommerce-manager' ); ?></label>
						<input class="regular-text" id="lc-setup-facebook" name="business[facebook_url]" type="url" value="<?php echo esc_attr( $profile['facebook_url'] ); ?>">
					</p>
					<p>
						<label for="lc-setup-instagram"><?php esc_html_e( 'Compte Instagram', 'localcommerce-manager' ); ?></label>
						<input class="regular-text" id="lc-setup-instagram" name="business[instagram_url]" type="url" value="<?php echo esc_attr( $profile['instagram_url'] ); ?>">
					</p>
					<p>
						<label for="lc-setup-tiktok"><?php esc_html_e( 'Compte TikTok', 'localcommerce-manager' ); ?></label>
						<input class="regular-text" id="lc-setup-tiktok" name="business[tiktok_url]" type="url" value="<?php echo esc_attr( $profile['tiktok_url'] ); ?>">
					</p>
					<p class="lc-form-wide">
						<label for="lc-setup-google"><?php esc_html_e( 'Fiche Google Business Profile', 'localcommerce-manager' ); ?></label>
						<input class="large-text" id="lc-setup-google" name="business[google_business_url]" type="url" value="<?php echo esc_attr( $profile['google_business_url'] ); ?>">
					</p>
				</div>

				<h2><?php esc_html_e( '2. Génération des premières pages', 'localcommerce-manager' ); ?></h2>
				<p><?php esc_html_e( 'Quatre pages seront proposées : Accueil, Nos produits, Offres et bons plans, Contact. Les pages existantes ne seront jamais écrasées. Les nouvelles pages seront créées en brouillon pour vous permettre de les personnaliser dans Gutenberg avant publication.', 'localcommerce-manager' ); ?></p>

				<?php submit_button( __( 'Enregistrer et préparer mon site', 'localcommerce-manager' ), 'primary', 'submit', true ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Enregistre le profil et génère les pages initiales en brouillon.
	 *
	 * @return void
	 */
	public function run_setup() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			wp_die( esc_html__( 'Action non autorisée.', 'localcommerce-manager' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'lc_run_setup' );

		$submitted = isset( $_POST['business'] ) && is_array( $_POST['business'] ) ? wp_unslash( $_POST['business'] ) : array();
		$name      = isset( $submitted['name'] ) ? sanitize_text_field( $submitted['name'] ) : '';
		$activity  = isset( $submitted['activity'] ) && is_string( $submitted['activity'] ) ? sanitize_key( $submitted['activity'] ) : 'autre';

		if ( '' === $name ) {
			wp_die( esc_html__( 'Le nom du commerce est obligatoire.', 'localcommerce-manager' ), '', array( 'response' => 400 ) );
		}

		if ( ! array_key_exists( $activity, $this->get_business_types() ) ) {
			$activity = 'autre';
		}

		$profile = array(
			'name'     => $name,
			'activity' => $activity,
			'phone'    => isset( $submitted['phone'] ) ? sanitize_text_field( $submitted['phone'] ) : '',
			'email'    => isset( $submitted['email'] ) ? sanitize_email( $submitted['email'] ) : '',
			'address'  => isset( $submitted['address'] ) ? sanitize_textarea_field( $submitted['address'] ) : '',
			'whatsapp' => isset( $submitted['whatsapp'] ) ? sanitize_text_field( $submitted['whatsapp'] ) : '',
			'hours'    => isset( $submitted['hours'] ) && is_string( $submitted['hours'] ) ? sanitize_textarea_field( $submitted['hours'] ) : '',
			'description'        => isset( $submitted['description'] ) && is_string( $submitted['description'] ) ? sanitize_textarea_field( $submitted['description'] ) : '',
			'facebook_url'       => isset( $submitted['facebook_url'] ) && is_string( $submitted['facebook_url'] ) ? esc_url_raw( $submitted['facebook_url'], array( 'http', 'https' ) ) : '',
			'instagram_url'      => isset( $submitted['instagram_url'] ) && is_string( $submitted['instagram_url'] ) ? esc_url_raw( $submitted['instagram_url'], array( 'http', 'https' ) ) : '',
			'tiktok_url'         => isset( $submitted['tiktok_url'] ) && is_string( $submitted['tiktok_url'] ) ? esc_url_raw( $submitted['tiktok_url'], array( 'http', 'https' ) ) : '',
			'google_business_url'=> isset( $submitted['google_business_url'] ) && is_string( $submitted['google_business_url'] ) ? esc_url_raw( $submitted['google_business_url'], array( 'http', 'https' ) ) : '',
		);

		update_option( 'localcommerce_business_profile', $profile, false );
		update_option( 'blogname', $name );
		update_option( 'blogdescription', $profile['description'] );

		$registry     = class_exists( 'WP_Block_Patterns_Registry' ) ? WP_Block_Patterns_Registry::get_instance() : null;
		$pattern_slug = 'localcommerce-theme/' . $activity . '-home';
		$pattern      = $registry ? $registry->get_registered( $pattern_slug ) : null;

		if ( ! is_array( $pattern ) || empty( $pattern['content'] ) ) {
			$pattern = $registry ? $registry->get_registered( 'localcommerce-theme/hero' ) : null;
		}

		$home_content = is_array( $pattern ) && isset( $pattern['content'] ) ? $pattern['content'] : '<!-- wp:heading --><h2>' . esc_html__( 'Bienvenue dans notre commerce', 'localcommerce-manager' ) . '</h2><!-- /wp:heading -->';

		$page_definitions = array(
			'accueil' => array(
				'title'   => __( 'Accueil', 'localcommerce-manager' ),
				'content' => $home_content,
			),
			'nos-produits' => array(
				'title'   => __( 'Nos produits', 'localcommerce-manager' ),
				'content' => '<!-- wp:heading --><h2>' . esc_html__( 'Découvrez nos produits', 'localcommerce-manager' ) . '</h2><!-- /wp:heading -->' . "
" . '<!-- wp:localcommerce/featured-products {"limit":12} /-->',
			),
			'offres-et-bons-plans' => array(
				'title'   => __( 'Offres et bons plans', 'localcommerce-manager' ),
				'content' => '<!-- wp:heading --><h2>' . esc_html__( 'Nos offres du moment', 'localcommerce-manager' ) . '</h2><!-- /wp:heading -->' . "
" . '<!-- wp:localcommerce/offers-grid {"limit":12,"offerKind":"all"} /-->',
			),
			'contact' => array(
				'title'   => __( 'Contact', 'localcommerce-manager' ),
				'content' => '<!-- wp:heading --><h2>' . esc_html__( 'Nous contacter', 'localcommerce-manager' ) . '</h2><!-- /wp:heading -->' . "
" . '<!-- wp:localcommerce/business-info /-->' . "
" . '<!-- wp:localcommerce/contact-form /-->',
			),
		);

		$created = 0;
		$skipped = 0;
		$failed  = 0;

		foreach ( $page_definitions as $slug => $definition ) {
			if ( get_page_by_path( $slug, OBJECT, 'page' ) ) {
				++$skipped;
				continue;
			}

			$page_id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'draft',
					'post_title'   => $definition['title'],
					'post_name'    => $slug,
					'post_content' => $definition['content'],
					'post_author'  => get_current_user_id(),
				),
				true
			);

			if ( is_wp_error( $page_id ) ) {
				++$failed;
				continue;
			}

			update_post_meta( $page_id, '_lc_created_by_localcommerce', '1' );
			if ( 'accueil' === $slug ) {
				update_post_meta( $page_id, '_lc_localcommerce_homepage', '1' );
			}
			++$created;
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'       => 'localcommerce-setup',
					'setup_done' => '1',
					'created'    => $created,
					'skipped'    => $skipped,
					'failed'     => $failed,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}


	/**
	 * Définit une page d'accueil générée comme page statique si le site n'en a pas déjà.
	 *
	 * @param string  $new_status Nouveau statut.
	 * @param string  $old_status Ancien statut.
	 * @param WP_Post $post       Page concernée.
	 * @return void
	 */
	public function set_generated_homepage( $new_status, $old_status, $post ) {
		if ( ! ( $post instanceof WP_Post ) || 'page' !== $post->post_type ) {
			return;
		}

		if ( 'publish' !== $new_status || 'publish' === $old_status ) {
			return;
		}

		if ( '1' !== get_post_meta( $post->ID, '_lc_localcommerce_homepage', true ) ) {
			return;
		}

		$current_front_page = absint( get_option( 'page_on_front' ) );
		$show_on_front      = get_option( 'show_on_front', 'posts' );

		if ( 'page' === $show_on_front && $current_front_page > 0 ) {
			return;
		}

		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $post->ID );
	}


	/**
	 * Redirige vers le formulaire après un envoi public.
	 *
	 * @param string $status Statut à afficher.
	 * @return void
	 */
	private function redirect_inquiry_form( $status ) {
		$referer = wp_get_referer();
		$target  = wp_validate_redirect( $referer, home_url( '/' ) );
		$target  = remove_query_arg( 'lc_inquiry_status', $target );

		wp_safe_redirect(
			add_query_arg(
				'lc_inquiry_status',
				sanitize_key( $status ),
				$target
			)
		);
		exit;
	}


	/**
	 * Redirige vers le formulaire de réservation avec son état de retour.
	 *
	 * @param string $status Statut à afficher.
	 * @return void
	 */
	private function redirect_reservation_form( $status ) {
		$referer = wp_get_referer();
		$target  = wp_validate_redirect( $referer, home_url( '/' ) );
		$target  = remove_query_arg( 'lc_reservation_status', $target );

		wp_safe_redirect(
			add_query_arg(
				'lc_reservation_status',
				sanitize_key( $status ),
				$target
			)
		);
		exit;
	}

	/**
	 * Nettoie un champ texte du formulaire sans accepter de valeur non scalaire.
	 *
	 * @param array  $submitted Données soumises.
	 * @param string $key       Nom du champ.
	 * @param string $callback  Fonction WordPress de nettoyage.
	 * @return string
	 */
	private function sanitize_inquiry_input( $submitted, $key, $callback ) {
		if ( ! isset( $submitted[ $key ] ) || ! is_string( $submitted[ $key ] ) ) {
			return '';
		}

		return call_user_func( $callback, $submitted[ $key ] );
	}

	/**
	 * Applique une limite de fréquence aux formulaires publics.
	 *
	 * L'adresse IP n'est jamais stockée en clair : la clé est un HMAC
	 * avec le sel WordPress et le compteur expire automatiquement.
	 *
	 * @param string $form_type Type de formulaire autorisé.
	 * @return bool Vrai lorsque la limite est atteinte.
	 */
	private function is_public_submission_rate_limited( $form_type ) {
		if ( ! in_array( $form_type, array( 'inquiry', 'reservation' ), true ) ) {
			return true;
		}

		$remote_address = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] )
			? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) )
			: '';

		/**
		 * Let the site resolve a client address only when its proxy/CDN trust chain is configured.
		 * Never read X-Forwarded-For directly here because visitors can spoof that header.
		 *
		 * @param string $remote_address Validated REMOTE_ADDR value.
		 */
		$remote_address = apply_filters( 'localcommerce_public_submission_source_ip', $remote_address );

		if ( ! is_string( $remote_address ) || ! filter_var( $remote_address, FILTER_VALIDATE_IP ) ) {
			$remote_address = 'unknown';
		}

		$signature = hash_hmac( 'sha256', $form_type . '|' . $remote_address, wp_salt( 'auth' ) );
		$key       = 'lc_public_submission_' . substr( $signature, 0, 40 );
		$lock      = $this->acquire_localcommerce_record_lock( 'public_submission_' . substr( $signature, 0, 40 ), 10 );

		// Refuser la requête si un autre processus met déjà à jour le compteur.
		if ( false === $lock ) {
			return true;
		}

		try {
			$state = get_transient( $key );
			$count = is_array( $state ) && isset( $state['count'] ) && is_numeric( $state['count'] )
				? max( 0, absint( $state['count'] ) )
				: 0;

			// Cinq soumissions par formulaire et par adresse source sur quinze minutes.
			if ( 5 <= $count ) {
				return true;
			}

			return ! set_transient( $key, array( 'count' => $count + 1 ), 15 * MINUTE_IN_SECONDS );
		} finally {
			$this->release_localcommerce_record_lock( $lock );
		}
	}

	/**
	 * Enregistre une demande envoyée depuis le formulaire public.
	 *
	 * @return void
	 */
	public function submit_public_inquiry() {
		$nonce = isset( $_POST['lc_inquiry_nonce'] ) && is_string( $_POST['lc_inquiry_nonce'] )
			? sanitize_text_field( wp_unslash( $_POST['lc_inquiry_nonce'] ) )
			: '';

		if ( '' === $nonce || ! wp_verify_nonce( $nonce, 'lc_submit_inquiry' ) ) {
			$this->redirect_inquiry_form( 'error' );
		}

		$submitted = isset( $_POST['lc_inquiry'] ) && is_array( $_POST['lc_inquiry'] )
			? wp_unslash( $_POST['lc_inquiry'] )
			: array();

		$honeypot = $this->sanitize_inquiry_input( $submitted, 'website', 'sanitize_text_field' );
		if ( '' !== $honeypot ) {
			// Les robots qui remplissent le champ piège reçoivent une confirmation neutre.
			$this->redirect_inquiry_form( 'sent' );
		}

		if ( $this->is_public_submission_rate_limited( 'inquiry' ) ) {
			header( 'Retry-After: 900' );
			$this->redirect_inquiry_form( 'rate_limited' );
		}

		$name    = $this->sanitize_inquiry_input( $submitted, 'name', 'sanitize_text_field' );
		$email   = strtolower( $this->sanitize_inquiry_input( $submitted, 'email', 'sanitize_email' ) );
		$phone   = $this->sanitize_inquiry_input( $submitted, 'phone', 'sanitize_text_field' );
		$subject   = $this->sanitize_inquiry_input( $submitted, 'subject', 'sanitize_text_field' );
		$message   = $this->sanitize_inquiry_input( $submitted, 'message', 'sanitize_textarea_field' );
		$product_id = isset( $submitted['product_id'] ) && is_scalar( $submitted['product_id'] ) ? absint( $submitted['product_id'] ) : 0;
		$product    = $product_id ? get_post( $product_id ) : null;
		if ( ! $product || 'lc_product' !== $product->post_type || 'publish' !== $product->post_status ) {
			$product_id = 0;
			$product    = null;
		}

		if ( function_exists( 'mb_substr' ) ) {
			$name    = mb_substr( $name, 0, 100 );
			$email   = mb_substr( $email, 0, 190 );
			$phone   = mb_substr( $phone, 0, 60 );
			$subject = mb_substr( $subject, 0, 160 );
			$message = mb_substr( $message, 0, 5000 );
		} else {
			$name    = substr( $name, 0, 100 );
			$email   = substr( $email, 0, 190 );
			$phone   = substr( $phone, 0, 60 );
			$subject = substr( $subject, 0, 160 );
			$message = substr( $message, 0, 5000 );
		}

		if ( '' === $name || '' === $message || ( '' === $email && '' === $phone ) || ( '' !== $email && ! is_email( $email ) ) ) {
			$this->redirect_inquiry_form( 'invalid' );
		}

		if ( '' === $subject ) {
			$subject = __( 'Demande depuis le site', 'localcommerce-manager' );
		}

		$post_id = wp_insert_post(
			array(
				'post_type'    => 'lc_inquiry',
				'post_status'  => 'private',
				'post_title'   => sprintf(
					/* translators: 1: sender name, 2: subject. */
					__( '%1$s — %2$s', 'localcommerce-manager' ),
					$name,
					$subject
				),
				'post_content' => $message,
				'post_author'  => 0,
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			$this->redirect_inquiry_form( 'error' );
		}

		update_post_meta( $post_id, '_lc_inquiry_name', $name );
		update_post_meta( $post_id, '_lc_inquiry_email', $email );
		update_post_meta( $post_id, '_lc_inquiry_phone', $phone );
		update_post_meta( $post_id, '_lc_inquiry_subject', $subject );
		update_post_meta( $post_id, '_lc_inquiry_status', 'new' );
		if ( $product ) {
			update_post_meta( $post_id, '_lc_inquiry_product_id', $product_id );
			update_post_meta( $post_id, '_lc_inquiry_product_name', sanitize_text_field( get_the_title( $product ) ) );
		}

		$profile   = get_option( 'localcommerce_business_profile', array() );
		$recipient = isset( $profile['email'] ) && is_email( $profile['email'] )
			? $profile['email']
			: get_option( 'admin_email' );
		$shop_name = isset( $profile['name'] ) && '' !== $profile['name']
			? sanitize_text_field( $profile['name'] )
			: get_bloginfo( 'name' );

		if ( is_email( $recipient ) ) {
			$mail_subject = sprintf(
				/* translators: %s: business name. */
				__( 'Nouvelle demande depuis le site de %s', 'localcommerce-manager' ),
				$shop_name
			);
			$mail_body = implode(
				"\n",
				array(
					__( 'Une nouvelle demande a été envoyée depuis votre site.', 'localcommerce-manager' ),
					'',
					__( 'Nom :', 'localcommerce-manager' ) . ' ' . $name,
					__( 'E-mail :', 'localcommerce-manager' ) . ' ' . ( '' !== $email ? $email : __( 'Non renseigné', 'localcommerce-manager' ) ),
					__( 'Téléphone :', 'localcommerce-manager' ) . ' ' . ( '' !== $phone ? $phone : __( 'Non renseigné', 'localcommerce-manager' ) ),
					__( 'Objet :', 'localcommerce-manager' ) . ' ' . $subject,
					$product ? __( 'Produit concerné :', 'localcommerce-manager' ) . ' ' . get_the_title( $product ) . ' — ' . get_permalink( $product ) : '',
					'',
					$message,
				)
			);

			$headers = array();
			if ( is_email( $email ) ) {
				$headers[] = 'Reply-To: ' . $email;
			}

			wp_mail( $recipient, $mail_subject, $mail_body, $headers );
		}

		$this->redirect_inquiry_form( 'sent' );
	}


	/**
	 * Enregistre une demande de réservation ou de retrait à confirmer par le commerce.
	 *
	 * @return void
	 */
	public function submit_public_reservation() {
		$nonce = isset( $_POST['lc_reservation_nonce'] ) && is_string( $_POST['lc_reservation_nonce'] )
			? sanitize_text_field( wp_unslash( $_POST['lc_reservation_nonce'] ) )
			: '';

		if ( '' === $nonce || ! wp_verify_nonce( $nonce, 'lc_submit_reservation' ) ) {
			$this->redirect_reservation_form( 'error' );
		}

		$submitted = isset( $_POST['lc_reservation'] ) && is_array( $_POST['lc_reservation'] )
			? wp_unslash( $_POST['lc_reservation'] )
			: array();

		$honeypot = $this->sanitize_inquiry_input( $submitted, 'website', 'sanitize_text_field' );
		if ( '' !== $honeypot ) {
			$this->redirect_reservation_form( 'sent' );
		}

		if ( $this->is_public_submission_rate_limited( 'reservation' ) ) {
			header( 'Retry-After: 900' );
			$this->redirect_reservation_form( 'rate_limited' );
		}

		$name             = $this->sanitize_inquiry_input( $submitted, 'name', 'sanitize_text_field' );
		$email            = strtolower( $this->sanitize_inquiry_input( $submitted, 'email', 'sanitize_email' ) );
		$phone            = $this->sanitize_inquiry_input( $submitted, 'phone', 'sanitize_text_field' );
		$reservation_date = $this->sanitize_inquiry_input( $submitted, 'reservation_date', 'sanitize_text_field' );
		$reservation_time = $this->sanitize_inquiry_input( $submitted, 'reservation_time', 'sanitize_text_field' );
		$message          = $this->sanitize_inquiry_input( $submitted, 'message', 'sanitize_textarea_field' );
		$quantity_value   = $this->sanitize_inquiry_input( $submitted, 'quantity', 'sanitize_text_field' );
		$quantity         = absint( $quantity_value );
		$product_id       = isset( $submitted['product_id'] ) && is_scalar( $submitted['product_id'] ) ? absint( $submitted['product_id'] ) : 0;

		if ( function_exists( 'mb_substr' ) ) {
			$name    = mb_substr( $name, 0, 100 );
			$email   = mb_substr( $email, 0, 190 );
			$phone   = mb_substr( $phone, 0, 60 );
			$message = mb_substr( $message, 0, 1000 );
		} else {
			$name    = substr( $name, 0, 100 );
			$email   = substr( $email, 0, 190 );
			$phone   = substr( $phone, 0, 60 );
			$message = substr( $message, 0, 1000 );
		}

		$date   = DateTimeImmutable::createFromFormat( '!Y-m-d', $reservation_date, wp_timezone() );
		$errors = DateTimeImmutable::getLastErrors();
		$date_is_valid = $date
			&& ( ! is_array( $errors ) || ( 0 === $errors['warning_count'] && 0 === $errors['error_count'] ) )
			&& $date->format( 'Y-m-d' ) === $reservation_date
			&& $reservation_date >= current_datetime()->format( 'Y-m-d' );
		$quantity_is_valid = preg_match( '/^[0-9]{1,2}$/', $quantity_value ) && 1 <= $quantity && 99 >= $quantity;

		if (
			'' === $name
			|| ( '' === $email && '' === $phone )
			|| ( '' !== $email && ! is_email( $email ) )
			|| ! $date_is_valid
			|| ! preg_match( '/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $reservation_time )
			|| ! $quantity_is_valid
		) {
			$this->redirect_reservation_form( 'invalid' );
		}

		$product_name = '';
		if ( $product_id > 0 ) {
			$product = get_post( $product_id );
			if ( ! $product || 'lc_product' !== $product->post_type || 'publish' !== $product->post_status ) {
				$this->redirect_reservation_form( 'invalid' );
			}
			$product_name = sanitize_text_field( get_the_title( $product ) );
		}

		$subject = __( 'Demande de réservation / retrait', 'localcommerce-manager' );
		if ( '' !== $product_name ) {
			$subject .= ' — ' . $product_name;
		}
		if ( '' === $message ) {
			$message = __( 'Le client souhaite être recontacté au sujet de cette demande de réservation ou de retrait.', 'localcommerce-manager' );
		}

		$post_id = wp_insert_post(
			array(
				'post_type'    => 'lc_inquiry',
				'post_status'  => 'private',
				'post_title'   => sprintf(
					/* translators: 1: customer name, 2: reservation subject. */
					__( '%1$s — %2$s', 'localcommerce-manager' ),
					$name,
					$subject
				),
				'post_content' => $message,
				'post_author'  => 0,
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			$this->redirect_reservation_form( 'error' );
		}

		update_post_meta( $post_id, '_lc_inquiry_type', 'reservation' );
		update_post_meta( $post_id, '_lc_inquiry_name', $name );
		update_post_meta( $post_id, '_lc_inquiry_email', $email );
		update_post_meta( $post_id, '_lc_inquiry_phone', $phone );
		update_post_meta( $post_id, '_lc_inquiry_subject', $subject );
		update_post_meta( $post_id, '_lc_inquiry_status', 'new' );
		update_post_meta( $post_id, '_lc_reservation_date', $reservation_date );
		update_post_meta( $post_id, '_lc_reservation_time', $reservation_time );
		update_post_meta( $post_id, '_lc_reservation_quantity', $quantity );
		update_post_meta( $post_id, '_lc_reservation_product_id', $product_id );
		update_post_meta( $post_id, '_lc_reservation_product_name', $product_name );

		$profile   = get_option( 'localcommerce_business_profile', array() );
		$recipient = isset( $profile['email'] ) && is_email( $profile['email'] )
			? $profile['email']
			: get_option( 'admin_email' );
		$shop_name = isset( $profile['name'] ) && '' !== $profile['name']
			? sanitize_text_field( $profile['name'] )
			: get_bloginfo( 'name' );

		if ( is_email( $recipient ) ) {
			$mail_subject = sprintf(
				/* translators: %s: business name. */
				__( 'Nouvelle demande de réservation à confirmer — %s', 'localcommerce-manager' ),
				$shop_name
			);
			$mail_body = implode(
				"\n",
				array(
					__( 'Une demande de réservation ou de retrait attend votre confirmation. Aucun créneau ni stock n’a été réservé automatiquement.', 'localcommerce-manager' ),
					'',
					__( 'Client :', 'localcommerce-manager' ) . ' ' . $name,
					__( 'E-mail :', 'localcommerce-manager' ) . ' ' . ( '' !== $email ? $email : __( 'Non renseigné', 'localcommerce-manager' ) ),
					__( 'Téléphone :', 'localcommerce-manager' ) . ' ' . ( '' !== $phone ? $phone : __( 'Non renseigné', 'localcommerce-manager' ) ),
					__( 'Produit :', 'localcommerce-manager' ) . ' ' . ( '' !== $product_name ? $product_name : __( 'Non précisé', 'localcommerce-manager' ) ),
					__( 'Quantité demandée :', 'localcommerce-manager' ) . ' ' . number_format_i18n( $quantity ),
					__( 'Date souhaitée :', 'localcommerce-manager' ) . ' ' . $reservation_date,
					__( 'Heure souhaitée :', 'localcommerce-manager' ) . ' ' . $reservation_time,
					'',
					$message,
				)
			);
			$headers = array();
			if ( is_email( $email ) ) {
				$headers[] = 'Reply-To: ' . $email;
			}
			wp_mail( $recipient, $mail_subject, $mail_body, $headers );
		}

		$this->redirect_reservation_form( 'sent' );
	}

	/**
	 * Met à jour le statut d'une demande client.
	 *
	 * @return void
	 */
	public function update_inquiry_status() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			wp_die( esc_html__( 'Action non autorisée.', 'localcommerce-manager' ), '', array( 'response' => 403 ) );
		}

		$inquiry_id = isset( $_POST['inquiry_id'] ) && is_scalar( $_POST['inquiry_id'] )
			? absint( $_POST['inquiry_id'] )
			: 0;
		check_admin_referer( 'lc_update_inquiry_status_' . $inquiry_id );

		$inquiry = get_post( $inquiry_id );
		if ( ! $inquiry || 'lc_inquiry' !== $inquiry->post_type || 'private' !== $inquiry->post_status ) {
			wp_die( esc_html__( 'Demande client introuvable.', 'localcommerce-manager' ), '', array( 'response' => 404 ) );
		}

		$status = isset( $_POST['inquiry_status'] ) && is_string( $_POST['inquiry_status'] )
			? sanitize_key( wp_unslash( $_POST['inquiry_status'] ) )
			: 'new';
		$allowed_statuses = array( 'new', 'in_progress', 'confirmed', 'declined', 'closed' );
		if ( ! in_array( $status, $allowed_statuses, true ) ) {
			$status = 'new';
		}

		$is_reservation = 'reservation' === get_post_meta( $inquiry_id, '_lc_inquiry_type', true );
		if ( ! $is_reservation && in_array( $status, array( 'confirmed', 'declined' ), true ) ) {
			$status = 'new';
		}

		$stock_sync  = 'not_applicable';
		$stock_error = false;

		if ( $is_reservation ) {
			// Toutes les transitions de réservation sont sérialisées avec les mouvements de stock.
			$stock_sync  = $this->synchronize_reservation_stock( $inquiry_id, '', $status );
			$stock_error = in_array( $stock_sync, array( 'insufficient', 'failed', 'release_failed', 'busy' ), true );
			$status      = (string) get_post_meta( $inquiry_id, '_lc_inquiry_status', true );
		} else {
			update_post_meta( $inquiry_id, '_lc_inquiry_status', $status );
		}

		$notification = 'not_applicable';
		if ( $is_reservation && ! $stock_error && in_array( $status, array( 'confirmed', 'declined' ), true ) ) {
			$notification = $this->send_reservation_status_notification( $inquiry_id, $status );
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'         => 'localcommerce-inquiries',
					'updated'      => '1',
					'notification' => $notification,
					'stock_sync'   => $stock_sync,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}


	/**
	 * Acquiert un verrou atomique pour une opération métier liée à un enregistrement.
	 *
	 * La suppression d'un verrou expiré compare sa valeur exacte afin de ne pas
	 * supprimer un verrou qu'une autre requête vient de renouveler.
	 *
	 * @param string $key Clé logique du verrou.
	 * @param int    $ttl Durée avant récupération d'un verrou abandonné.
	 * @return array|false
	 */
	private function acquire_localcommerce_record_lock( $key, $ttl = 180 ) {
		global $wpdb;

		$option_name = '_lc_record_lock_' . sanitize_key( $key );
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
	private function release_localcommerce_record_lock( $lock ) {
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
	 * Synchronise le stock et le statut d'une réservation sous un verrou unique.
	 *
	 * Le statut persisté est relu après acquisition du verrou : le statut reçu
	 * par le formulaire peut être périmé si deux requêtes arrivent ensemble.
	 *
	 * @param int    $inquiry_id Identifiant de la demande.
	 * @param string $from_status Statut précédemment affiché (non fiable).
	 * @param string $to_status Nouveau statut demandé.
	 * @return string État de synchronisation.
	 */
	public function synchronize_reservation_stock( $inquiry_id, $from_status, $to_status ) {
		unset( $from_status );
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			return 'forbidden';
		}

		$inquiry_id = absint( $inquiry_id );
		$inquiry    = get_post( $inquiry_id );
		if ( ! $inquiry || 'lc_inquiry' !== $inquiry->post_type || 'reservation' !== get_post_meta( $inquiry_id, '_lc_inquiry_type', true ) ) {
			return 'not_applicable';
		}

		$allowed_statuses = array( 'new', 'in_progress', 'confirmed', 'declined', 'closed' );
		if ( ! in_array( $to_status, $allowed_statuses, true ) ) {
			return 'invalid_status';
		}

		$lock = $this->acquire_localcommerce_record_lock( 'reservation_transition_' . $inquiry_id, 180 );
		if ( false === $lock ) {
			return 'busy';
		}

		try {
			$current_status = (string) get_post_meta( $inquiry_id, '_lc_inquiry_status', true );
			$stock_status   = (string) get_post_meta( $inquiry_id, '_lc_reservation_stock_status', true );

			if ( 'confirmed' === $to_status ) {
				if ( 'confirmed' === $current_status ) {
					return 'deducted' === $stock_status ? 'already_deducted' : ( '' !== $stock_status ? $stock_status : 'already_confirmed' );
				}

				// Récupère aussi le cas où l'ancien code a débité le stock avant
				// d'avoir pu enregistrer le nouveau statut de la demande.
				if ( 'deducted' === $stock_status ) {
					update_post_meta( $inquiry_id, '_lc_inquiry_status', 'confirmed' );
					return 'already_deducted';
				}

				$product_id = absint( get_post_meta( $inquiry_id, '_lc_reservation_product_id', true ) );
				$product    = $product_id ? get_post( $product_id ) : false;
				$quantity   = absint( get_post_meta( $inquiry_id, '_lc_reservation_quantity', true ) );

				if ( ! $product || 'lc_product' !== $product->post_type ) {
					update_post_meta( $inquiry_id, '_lc_reservation_stock_status', 'unlinked' );
					update_post_meta( $inquiry_id, '_lc_inquiry_status', 'confirmed' );
					return 'unlinked';
				}

				if ( 0 >= $quantity ) {
					update_post_meta( $inquiry_id, '_lc_reservation_stock_status', 'failed' );
					return 'failed';
				}

				$threshold = absint( get_post_meta( $product_id, '_lc_stock_alert_threshold', true ) );
				$result    = LocalCommerce_Stock::instance()->apply_stock_operation(
					$product_id,
					'reservation',
					(string) $quantity,
					(string) $threshold,
					sprintf( __( 'Réservation confirmée #%d', 'localcommerce-manager' ), $inquiry_id )
				);

				if ( is_wp_error( $result ) ) {
					$error        = $result->get_error_code();
					$stock_status = 'stock_not_tracked' === $error ? 'untracked' : ( 'stock_shortage' === $error ? 'insufficient' : 'failed' );
					update_post_meta( $inquiry_id, '_lc_reservation_stock_status', $stock_status );
					if ( 'untracked' === $stock_status ) {
						update_post_meta( $inquiry_id, '_lc_inquiry_status', 'confirmed' );
					}
					return $stock_status;
				}

				update_post_meta( $inquiry_id, '_lc_reservation_stock_movement_id', absint( $result['movement_id'] ) );
				update_post_meta( $inquiry_id, '_lc_reservation_stock_status', 'deducted' );
				update_post_meta( $inquiry_id, '_lc_inquiry_status', 'confirmed' );
				return 'deducted';
			}

			if ( 'declined' === $to_status ) {
				if ( 'deducted' === $stock_status ) {
					$product_id  = absint( get_post_meta( $inquiry_id, '_lc_reservation_product_id', true ) );
					$movement_id = absint( get_post_meta( $inquiry_id, '_lc_reservation_stock_movement_id', true ) );
					$movement    = get_post( $movement_id );

					$quantity = absint( get_post_meta( $inquiry_id, '_lc_reservation_quantity', true ) );
					if (
						! $product_id
						|| ! $movement
						|| 'lc_stock_movement' !== $movement->post_type
						|| 'reservation' !== get_post_meta( $movement_id, '_lc_stock_movement_type', true )
						|| $product_id !== absint( get_post_meta( $movement_id, '_lc_stock_movement_product_id', true ) )
						|| 0 >= $quantity
						|| $quantity !== absint( get_post_meta( $movement_id, '_lc_stock_movement_quantity', true ) )
						|| -$quantity !== (int) get_post_meta( $movement_id, '_lc_stock_movement_delta', true )
					) {
						update_post_meta( $inquiry_id, '_lc_reservation_stock_status', 'release_failed' );
						return 'release_failed';
					}

					$threshold = absint( get_post_meta( $product_id, '_lc_stock_alert_threshold', true ) );
					$result    = LocalCommerce_Stock::instance()->apply_stock_operation(
						$product_id,
						'reservation_reversal',
						(string) $quantity,
						(string) $threshold,
						sprintf( __( 'Annulation de la réservation #%d', 'localcommerce-manager' ), $inquiry_id )
					);

					if ( is_wp_error( $result ) ) {
						update_post_meta( $inquiry_id, '_lc_reservation_stock_status', 'release_failed' );
						return 'release_failed';
					}

					update_post_meta( $inquiry_id, '_lc_reservation_stock_reversal_movement_id', absint( $result['movement_id'] ) );
					update_post_meta( $inquiry_id, '_lc_reservation_stock_status', 'released' );
					update_post_meta( $inquiry_id, '_lc_inquiry_status', 'declined' );
					return 'released';
				}

				update_post_meta( $inquiry_id, '_lc_inquiry_status', 'declined' );
				return '' !== $stock_status ? $stock_status : 'not_applicable';
			}

			// Une réservation confirmée ne doit pas revenir à un état antérieur
			// sans passer par le refus qui réintègre explicitement son stock.
			if ( 'confirmed' === $current_status && in_array( $to_status, array( 'new', 'in_progress' ), true ) ) {
				return 'deducted' === $stock_status ? 'already_deducted' : ( '' !== $stock_status ? $stock_status : 'already_confirmed' );
			}

			update_post_meta( $inquiry_id, '_lc_inquiry_status', $to_status );
			return '' !== $stock_status ? $stock_status : 'not_applicable';
		} finally {
			$this->release_localcommerce_record_lock( $lock );
		}
	}

	/**
	 * Informe le client de la confirmation ou du refus de sa demande de réservation.
	 *
	 * @param int    $inquiry_id Identifiant de la demande.
	 * @param string $status     confirmed ou declined.
	 * @return string sent, already_sent, missing_email, failed ou not_applicable.
	 */
	private function send_reservation_status_notification( $inquiry_id, $status ) {
		$inquiry = get_post( $inquiry_id );

		if (
			! $inquiry
			|| 'lc_inquiry' !== $inquiry->post_type
			|| 'reservation' !== get_post_meta( $inquiry_id, '_lc_inquiry_type', true )
			|| ! in_array( $status, array( 'confirmed', 'declined' ), true )
		) {
			return 'not_applicable';
		}

		$previous_notification = get_post_meta( $inquiry_id, '_lc_reservation_notification_status', true );
		$previous_for_status   = get_post_meta( $inquiry_id, '_lc_reservation_notification_for_status', true );

		// Une confirmation déjà envoyée ne doit jamais être envoyée deux fois.
		if ( 'sent' === $previous_notification && $status === $previous_for_status ) {
			return 'already_sent';
		}

		$email = strtolower( sanitize_email( (string) get_post_meta( $inquiry_id, '_lc_inquiry_email', true ) ) );
		if ( ! is_email( $email ) ) {
			update_post_meta( $inquiry_id, '_lc_reservation_notification_status', 'missing_email' );
			update_post_meta( $inquiry_id, '_lc_reservation_notification_for_status', $status );
			return 'missing_email';
		}

		$profile = get_option( 'localcommerce_business_profile', array() );
		$profile = is_array( $profile ) ? $profile : array();
		$shop_name = isset( $profile['name'] ) && is_string( $profile['name'] ) && '' !== trim( $profile['name'] )
			? sanitize_text_field( $profile['name'] )
			: sanitize_text_field( get_bloginfo( 'name' ) );

		$customer_name = sanitize_text_field( (string) get_post_meta( $inquiry_id, '_lc_inquiry_name', true ) );
		$product_name  = sanitize_text_field( (string) get_post_meta( $inquiry_id, '_lc_reservation_product_name', true ) );
		$quantity      = absint( get_post_meta( $inquiry_id, '_lc_reservation_quantity', true ) );
		$date_raw      = get_post_meta( $inquiry_id, '_lc_reservation_date', true );
		$time_raw      = get_post_meta( $inquiry_id, '_lc_reservation_time', true );
		$date_label    = is_string( $date_raw ) && preg_match( '/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', $date_raw )
			? date_i18n( get_option( 'date_format' ), strtotime( $date_raw ) )
			: __( 'Non précisée', 'localcommerce-manager' );
		$time_label    = is_string( $time_raw ) && preg_match( '/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $time_raw )
			? $time_raw
			: __( 'Non précisée', 'localcommerce-manager' );

		if ( 'confirmed' === $status ) {
			$subject = sprintf(
				/* translators: %s: business name. */
				__( 'Votre demande est confirmée — %s', 'localcommerce-manager' ),
				$shop_name
			);
			$opening = __( 'Bonne nouvelle : le commerce a confirmé votre demande de réservation ou de retrait.', 'localcommerce-manager' );
		} else {
			$subject = sprintf(
				/* translators: %s: business name. */
				__( 'Mise à jour de votre demande — %s', 'localcommerce-manager' ),
				$shop_name
			);
			$opening = __( 'Le commerce ne peut malheureusement pas donner suite à votre demande de réservation ou de retrait.', 'localcommerce-manager' );
		}

		$body = implode(
			"\n",
			array(
				sprintf(
					/* translators: %s: customer name. */
					__( 'Bonjour %s,', 'localcommerce-manager' ),
					$customer_name ? $customer_name : __( 'Madame, Monsieur', 'localcommerce-manager' )
				),
				'',
				$opening,
				'',
				__( 'Récapitulatif de votre demande :', 'localcommerce-manager' ),
				__( 'Produit :', 'localcommerce-manager' ) . ' ' . ( $product_name ? $product_name : __( 'Demande libre', 'localcommerce-manager' ) ),
				__( 'Quantité :', 'localcommerce-manager' ) . ' ' . number_format_i18n( $quantity ),
				__( 'Date souhaitée :', 'localcommerce-manager' ) . ' ' . $date_label,
				__( 'Heure souhaitée :', 'localcommerce-manager' ) . ' ' . $time_label,
				'',
				sprintf(
					/* translators: %s: business name. */
					__( 'Cordialement, %s', 'localcommerce-manager' ),
					$shop_name
				),
			)
		);

		$sent = wp_mail( $email, $subject, $body );
		update_post_meta( $inquiry_id, '_lc_reservation_notification_status', $sent ? 'sent' : 'failed' );
		update_post_meta( $inquiry_id, '_lc_reservation_notification_for_status', $status );

		if ( $sent ) {
			update_post_meta( $inquiry_id, '_lc_reservation_notification_sent_at', current_time( 'mysql' ) );
			return 'sent';
		}

		return 'failed';
	}

	/**
	 * Ajoute une note interne et programme (ou efface) une date de relance.
	 *
	 * @return void
	 */
	public function save_inquiry_activity() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			wp_die( esc_html__( 'Action non autorisée.', 'localcommerce-manager' ), '', array( 'response' => 403 ) );
		}

		$inquiry_id = isset( $_POST['inquiry_id'] ) && is_scalar( $_POST['inquiry_id'] ) ? absint( $_POST['inquiry_id'] ) : 0;
		check_admin_referer( 'lc_save_inquiry_activity_' . $inquiry_id );

		$inquiry = get_post( $inquiry_id );
		if ( ! $inquiry || 'lc_inquiry' !== $inquiry->post_type || 'private' !== $inquiry->post_status ) {
			wp_die( esc_html__( 'Demande client introuvable.', 'localcommerce-manager' ), '', array( 'response' => 404 ) );
		}

		$note = isset( $_POST['inquiry_note'] ) && is_string( $_POST['inquiry_note'] )
			? sanitize_textarea_field( wp_unslash( $_POST['inquiry_note'] ) )
			: '';
		$note = function_exists( 'mb_substr' ) ? mb_substr( $note, 0, 2000 ) : substr( $note, 0, 2000 );

		$follow_up = isset( $_POST['inquiry_follow_up'] ) && is_string( $_POST['inquiry_follow_up'] )
			? sanitize_text_field( wp_unslash( $_POST['inquiry_follow_up'] ) )
			: '';

		if ( '' !== $follow_up ) {
			$date   = DateTimeImmutable::createFromFormat( '!Y-m-d', $follow_up, wp_timezone() );
			$errors = DateTimeImmutable::getLastErrors();

			if ( ! $date || ( is_array( $errors ) && ( $errors['warning_count'] > 0 || $errors['error_count'] > 0 ) ) || $date->format( 'Y-m-d' ) !== $follow_up ) {
				wp_die( esc_html__( 'La date de relance est invalide.', 'localcommerce-manager' ), '', array( 'response' => 400 ) );
			}
		}

		if ( '' !== $note ) {
			$notes = get_post_meta( $inquiry_id, '_lc_inquiry_notes', true );
			if ( ! is_array( $notes ) ) {
				$notes = array();
			}

			$user    = wp_get_current_user();
			$notes[] = array(
				'content'     => $note,
				'created_at'  => current_time( 'mysql' ),
				'author_id'   => get_current_user_id(),
				'author_name' => sanitize_text_field( $user->display_name ),
			);

			// Évite une croissance illimitée tout en conservant un historique récent utile.
			update_post_meta( $inquiry_id, '_lc_inquiry_notes', array_slice( $notes, -100 ) );
		}

		if ( '' === $follow_up ) {
			delete_post_meta( $inquiry_id, '_lc_inquiry_follow_up' );
		} else {
			update_post_meta( $inquiry_id, '_lc_inquiry_follow_up', $follow_up );
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'             => 'localcommerce-inquiries',
					'activity_updated' => '1',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Place une demande client dans la corbeille.
	 *
	 * @return void
	 */
	public function delete_inquiry() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			wp_die( esc_html__( 'Action non autorisée.', 'localcommerce-manager' ), '', array( 'response' => 403 ) );
		}

		$inquiry_id = isset( $_GET['inquiry_id'] ) ? absint( $_GET['inquiry_id'] ) : 0;
		check_admin_referer( 'lc_delete_inquiry_' . $inquiry_id );

		$inquiry = get_post( $inquiry_id );
		if ( ! $inquiry || 'lc_inquiry' !== $inquiry->post_type ) {
			wp_die( esc_html__( 'Demande client introuvable.', 'localcommerce-manager' ), '', array( 'response' => 404 ) );
		}

		wp_trash_post( $inquiry_id );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'localcommerce-inquiries',
					'deleted' => '1',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Affiche les demandes reçues depuis le formulaire public.
	 *
	 * @return void
	 */
	public function render_inquiries() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			wp_die( esc_html__( 'Vous ne pouvez pas consulter les demandes clients.', 'localcommerce-manager' ) );
		}

		$inquiries = get_posts(
			array(
				'post_type'      => 'lc_inquiry',
				'post_status'    => 'private',
				'posts_per_page' => 200,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
		?>
		<div class="wrap lc-admin">
			<header class="lc-page-header">
				<div>
					<p class="lc-eyebrow"><?php esc_html_e( 'RELATION CLIENT', 'localcommerce-manager' ); ?></p>
					<h1><?php esc_html_e( 'Demandes clients', 'localcommerce-manager' ); ?></h1>
					<p><?php esc_html_e( 'Les messages envoyés depuis le formulaire de contact de votre site sont enregistrés ici et transmis à l’adresse e-mail du commerce.', 'localcommerce-manager' ); ?></p>
				</div>
			</header>

			<?php if ( isset( $_GET['deleted'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['deleted'] ) ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'La demande a été envoyée dans la corbeille.', 'localcommerce-manager' ); ?></p></div>
			<?php endif; ?>
			<?php if ( isset( $_GET['updated'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['updated'] ) ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Le statut de la demande a été mis à jour.', 'localcommerce-manager' ); ?></p></div>
			<?php endif; ?>
			<?php
			$notification_notice = isset( $_GET['notification'] ) && is_string( $_GET['notification'] )
				? sanitize_key( wp_unslash( $_GET['notification'] ) )
				: '';
			?>
			<?php if ( 'sent' === $notification_notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Le message de confirmation ou de refus a été envoyé au client.', 'localcommerce-manager' ); ?></p></div>
			<?php elseif ( 'missing_email' === $notification_notice ) : ?>
				<div class="notice notice-warning is-dismissible"><p><?php esc_html_e( 'Le statut a été enregistré, mais aucune adresse e-mail valide n’est associée au client.', 'localcommerce-manager' ); ?></p></div>
			<?php elseif ( 'failed' === $notification_notice ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'Le statut a été enregistré, mais WordPress n’a pas pu envoyer l’e-mail. Vérifiez la configuration de messagerie.', 'localcommerce-manager' ); ?></p></div>
			<?php endif; ?>
			<?php $stock_notice = isset( $_GET['stock_sync'] ) && is_string( $_GET['stock_sync'] ) ? sanitize_key( wp_unslash( $_GET['stock_sync'] ) ) : ''; ?>
			<?php if ( 'insufficient' === $stock_notice ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'Réservation non confirmée : le stock disponible est insuffisant. Corrigez le stock ou la quantité demandée avant de réessayer.', 'localcommerce-manager' ); ?></p></div>
			<?php elseif ( 'release_failed' === $stock_notice ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'Le refus n’a pas été enregistré : le stock réservé n’a pas pu être réintégré.', 'localcommerce-manager' ); ?></p></div>
			<?php elseif ( 'failed' === $stock_notice || 'busy' === $stock_notice ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'Le statut n’a pas été modifié car la synchronisation du stock a échoué ou une autre opération est en cours.', 'localcommerce-manager' ); ?></p></div>
			<?php elseif ( 'deducted' === $stock_notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Réservation confirmée : la quantité demandée a été retirée du stock et historisée.', 'localcommerce-manager' ); ?></p></div>
			<?php elseif ( 'released' === $stock_notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Réservation refusée : la quantité précédemment réservée a été réintégrée au stock.', 'localcommerce-manager' ); ?></p></div>
			<?php elseif ( 'untracked' === $stock_notice ) : ?>
				<div class="notice notice-info is-dismissible"><p><?php esc_html_e( 'Le statut est enregistré, mais le stock de ce produit n’est pas suivi dans LocalCommerce.', 'localcommerce-manager' ); ?></p></div>
			<?php elseif ( 'unlinked' === $stock_notice ) : ?>
				<div class="notice notice-info is-dismissible"><p><?php esc_html_e( 'Le statut est enregistré sans mouvement de stock : cette demande n’est pas liée à un produit du catalogue.', 'localcommerce-manager' ); ?></p></div>
			<?php endif; ?>
			<?php if ( isset( $_GET['activity_updated'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['activity_updated'] ) ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Le suivi de la demande a été enregistré.', 'localcommerce-manager' ); ?></p></div>
			<?php endif; ?>

			<div class="lc-table-wrap">
				<table class="widefat striped lc-inquiries-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Date', 'localcommerce-manager' ); ?></th>
							<th><?php esc_html_e( 'Contact', 'localcommerce-manager' ); ?></th>
							<th><?php esc_html_e( 'Objet', 'localcommerce-manager' ); ?></th>
							<th><?php esc_html_e( 'Statut', 'localcommerce-manager' ); ?></th>
							<th><?php esc_html_e( 'Message', 'localcommerce-manager' ); ?></th>
							<th><?php esc_html_e( 'Action', 'localcommerce-manager' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( $inquiries ) : ?>
							<?php foreach ( $inquiries as $inquiry ) : ?>
								<?php
								$name       = get_post_meta( $inquiry->ID, '_lc_inquiry_name', true );
								$email      = get_post_meta( $inquiry->ID, '_lc_inquiry_email', true );
								$phone      = get_post_meta( $inquiry->ID, '_lc_inquiry_phone', true );
								$subject    = get_post_meta( $inquiry->ID, '_lc_inquiry_subject', true );
								$status     = get_post_meta( $inquiry->ID, '_lc_inquiry_status', true );
								$status     = in_array( $status, array( 'new', 'in_progress', 'confirmed', 'declined', 'closed' ), true ) ? $status : 'new';
				$request_type = get_post_meta( $inquiry->ID, '_lc_inquiry_type', true );
				$reservation_date = get_post_meta( $inquiry->ID, '_lc_reservation_date', true );
				$reservation_time = get_post_meta( $inquiry->ID, '_lc_reservation_time', true );
				$reservation_quantity = absint( get_post_meta( $inquiry->ID, '_lc_reservation_quantity', true ) );
				$reservation_product = get_post_meta( $inquiry->ID, '_lc_reservation_product_name', true );
				$reservation_stock_status = get_post_meta( $inquiry->ID, '_lc_reservation_stock_status', true );
				$inquiry_product_id = absint( get_post_meta( $inquiry->ID, '_lc_inquiry_product_id', true ) );
				$inquiry_product_name = get_post_meta( $inquiry->ID, '_lc_inquiry_product_name', true );
				$reservation_stock_labels = array(
					'deducted' => __( 'Quantité retirée du stock', 'localcommerce-manager' ),
					'released' => __( 'Stock réintégré après refus', 'localcommerce-manager' ),
					'untracked' => __( 'Produit non suivi en stock', 'localcommerce-manager' ),
					'unlinked' => __( 'Produit non lié au catalogue', 'localcommerce-manager' ),
					'insufficient' => __( 'Stock insuffisant : confirmation bloquée', 'localcommerce-manager' ),
					'failed' => __( 'Synchronisation du stock en échec', 'localcommerce-manager' ),
				);
				$notes      = get_post_meta( $inquiry->ID, '_lc_inquiry_notes', true );
				$notes      = is_array( $notes ) ? $notes : array();
				$follow_up  = get_post_meta( $inquiry->ID, '_lc_inquiry_follow_up', true );
				$follow_up  = is_string( $follow_up ) && preg_match( '/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', $follow_up ) ? $follow_up : '';
								$status_labels = 'reservation' === $request_type
									? array(
										'new'         => __( 'Nouvelle', 'localcommerce-manager' ),
										'in_progress' => __( 'En cours', 'localcommerce-manager' ),
										'confirmed'   => __( 'Confirmée', 'localcommerce-manager' ),
										'declined'    => __( 'Refusée', 'localcommerce-manager' ),
										'closed'      => __( 'Terminée', 'localcommerce-manager' ),
									)
									: array(
										'new'         => __( 'Nouvelle', 'localcommerce-manager' ),
										'in_progress' => __( 'En cours', 'localcommerce-manager' ),
										'closed'      => __( 'Traitée', 'localcommerce-manager' ),
									);
								$delete_url = wp_nonce_url(
									add_query_arg(
										array(
											'action'     => 'lc_delete_inquiry',
											'inquiry_id' => $inquiry->ID,
										),
										admin_url( 'admin-post.php' )
									),
									'lc_delete_inquiry_' . $inquiry->ID
								);
								?>
								<tr>
									<td data-label="<?php esc_attr_e( 'Date', 'localcommerce-manager' ); ?>"><?php echo esc_html( get_the_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $inquiry ) ); ?></td>
									<td data-label="<?php esc_attr_e( 'Contact', 'localcommerce-manager' ); ?>">
										<strong><?php echo esc_html( $name ); ?></strong>
										<?php if ( is_email( $email ) ) : ?>
											<br><a href="<?php echo esc_url( 'mailto:' . $email ); ?>"><?php echo esc_html( $email ); ?></a>
										<?php endif; ?>
										<?php if ( '' !== $phone ) : ?>
											<br><?php echo esc_html( $phone ); ?>
										<?php endif; ?>
									</td>
									<td data-label="<?php esc_attr_e( 'Objet', 'localcommerce-manager' ); ?>"><?php if ( 'reservation' === $request_type ) : ?>
												<p><strong class="lc-inquiry-type-badge"><?php esc_html_e( 'Réservation / retrait à confirmer', 'localcommerce-manager' ); ?></strong></p>
												<?php if ( is_string( $reservation_product ) && '' !== $reservation_product ) : ?>
													<p><?php esc_html_e( 'Produit :', 'localcommerce-manager' ); ?> <?php echo esc_html( $reservation_product ); ?></p>
												<?php endif; ?>
												<?php if ( is_string( $reservation_date ) && preg_match( '/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', $reservation_date ) && is_string( $reservation_time ) ) : ?>
													<p>
														<?php esc_html_e( 'Souhaité le :', 'localcommerce-manager' ); ?>
														<?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $reservation_date ) ) ); ?>
														<?php echo esc_html( $reservation_time ); ?>
													</p>
												<?php endif; ?>
												<p><?php esc_html_e( 'Quantité :', 'localcommerce-manager' ); ?> <?php echo esc_html( number_format_i18n( $reservation_quantity ) ); ?></p>
												<?php if ( isset( $reservation_stock_labels[ $reservation_stock_status ] ) ) : ?>
												<p class="description"><?php echo esc_html( $reservation_stock_labels[ $reservation_stock_status ] ); ?></p>
												<?php endif; ?>
											<?php endif; ?>
											<?php if ( is_string( $inquiry_product_name ) && '' !== $inquiry_product_name ) : ?>
												<p>
													<strong><?php esc_html_e( 'Produit concerné :', 'localcommerce-manager' ); ?></strong>
													<?php if ( $inquiry_product_id && 'publish' === get_post_status( $inquiry_product_id ) ) : ?>
														<a href="<?php echo esc_url( get_permalink( $inquiry_product_id ) ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $inquiry_product_name ); ?></a>
													<?php else : ?>
														<?php echo esc_html( $inquiry_product_name ); ?>
													<?php endif; ?>
												</p>
											<?php endif; ?>
											<?php echo esc_html( $subject ); ?></td>
									<td data-label="<?php esc_attr_e( 'Statut', 'localcommerce-manager' ); ?>">
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
											<input type="hidden" name="action" value="lc_update_inquiry_status">
											<input type="hidden" name="inquiry_id" value="<?php echo esc_attr( (string) $inquiry->ID ); ?>">
											<?php wp_nonce_field( 'lc_update_inquiry_status_' . $inquiry->ID ); ?>
											<select name="inquiry_status" aria-label="<?php esc_attr_e( 'Statut de la demande', 'localcommerce-manager' ); ?>">
												<?php foreach ( $status_labels as $status_value => $status_label ) : ?>
													<option value="<?php echo esc_attr( $status_value ); ?>" <?php selected( $status, $status_value ); ?>><?php echo esc_html( $status_label ); ?></option>
												<?php endforeach; ?>
											</select>
											<button type="submit" class="button button-small"><?php esc_html_e( 'Enregistrer', 'localcommerce-manager' ); ?></button>
										</form>
									</td>
									<td data-label="<?php esc_attr_e( 'Message et suivi', 'localcommerce-manager' ); ?>">
										<details>
											<summary><?php esc_html_e( 'Lire le message', 'localcommerce-manager' ); ?></summary>
											<div class="lc-inquiry-message"><?php echo wp_kses_post( wpautop( esc_html( $inquiry->post_content ) ) ); ?></div>
										</details>
										<?php if ( '' !== $follow_up ) : ?>
											<?php
											$today = current_time( 'Y-m-d' );
											if ( $follow_up < $today ) {
												$follow_up_label = __( 'Relance en retard', 'localcommerce-manager' );
												$follow_up_class = ' is-overdue';
											} elseif ( $follow_up === $today ) {
												$follow_up_label = __( 'À relancer aujourd’hui', 'localcommerce-manager' );
												$follow_up_class = ' is-due';
											} else {
												$follow_up_label = sprintf(
													/* translators: %s: next follow-up date. */
													__( 'À relancer le %s', 'localcommerce-manager' ),
													date_i18n( get_option( 'date_format' ), strtotime( $follow_up ) )
												);
												$follow_up_class = '';
											}
											?>
											<p class="lc-inquiry-follow-up__status<?php echo esc_attr( $follow_up_class ); ?>">
												<strong><?php echo esc_html( $follow_up_label ); ?></strong>
											</p>
										<?php endif; ?>
										<details class="lc-inquiry-notes">
											<summary>
												<?php
												printf(
													/* translators: %d: number of internal notes. */
													esc_html__( 'Notes internes (%d)', 'localcommerce-manager' ),
													count( $notes )
												);
												?>
											</summary>
											<?php if ( $notes ) : ?>
												<ol class="lc-inquiry-notes__list">
													<?php foreach ( $notes as $note_entry ) : ?>
														<?php
														if ( ! is_array( $note_entry ) || empty( $note_entry['content'] ) || ! is_string( $note_entry['content'] ) ) {
															continue;
														}
														$note_author = isset( $note_entry['author_name'] ) && is_string( $note_entry['author_name'] ) ? $note_entry['author_name'] : __( 'Équipe du commerce', 'localcommerce-manager' );
														$note_date   = isset( $note_entry['created_at'] ) && is_string( $note_entry['created_at'] ) ? $note_entry['created_at'] : '';
														?>
														<li>
															<p><?php echo esc_html( $note_entry['content'] ); ?></p>
															<small><?php echo esc_html( $note_author ); ?><?php echo $note_date ? ' · ' . esc_html( $note_date ) : ''; ?></small>
														</li>
													<?php endforeach; ?>
												</ol>
											<?php else : ?>
												<p class="description"><?php esc_html_e( 'Aucune note interne pour le moment.', 'localcommerce-manager' ); ?></p>
											<?php endif; ?>
										</details>
										<form class="lc-inquiry-activity-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
											<input type="hidden" name="action" value="lc_save_inquiry_activity">
											<input type="hidden" name="inquiry_id" value="<?php echo esc_attr( (string) $inquiry->ID ); ?>">
											<?php wp_nonce_field( 'lc_save_inquiry_activity_' . $inquiry->ID ); ?>
											<label>
												<span><?php esc_html_e( 'Ajouter une note interne', 'localcommerce-manager' ); ?></span>
												<textarea name="inquiry_note" rows="2" maxlength="2000"></textarea>
											</label>
											<label>
												<span><?php esc_html_e( 'Prochaine relance', 'localcommerce-manager' ); ?></span>
												<input type="date" name="inquiry_follow_up" value="<?php echo esc_attr( $follow_up ); ?>">
											</label>
											<button type="submit" class="button button-small"><?php esc_html_e( 'Enregistrer le suivi', 'localcommerce-manager' ); ?></button>
										</form>
									</td>
									<td data-label="<?php esc_attr_e( 'Action', 'localcommerce-manager' ); ?>"><a class="lc-delete-link" href="<?php echo esc_url( $delete_url ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Envoyer cette demande dans la corbeille ?', 'localcommerce-manager' ) ); ?>');"><?php esc_html_e( 'Supprimer', 'localcommerce-manager' ); ?></a></td>
								</tr>
							<?php endforeach; ?>
						<?php else : ?>
							<tr><td colspan="6"><?php esc_html_e( 'Aucune demande reçue pour le moment.', 'localcommerce-manager' ); ?></td></tr>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
			<p class="description"><?php esc_html_e( 'Les messages peuvent contenir des données personnelles. Supprimez les demandes lorsqu’elles ne sont plus nécessaires et indiquez cette collecte dans votre politique de confidentialité.', 'localcommerce-manager' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Motifs de pertes autorisés.
	 *
	 * @return array
	 */
	private function get_loss_reasons() {
		return array(
			'unsold'       => __( 'Invendu', 'localcommerce-manager' ),
			'expired'      => __( 'Date limite dépassée', 'localcommerce-manager' ),
			'damaged'      => __( 'Produit endommagé / cassé', 'localcommerce-manager' ),
			'deteriorated' => __( 'Détérioration', 'localcommerce-manager' ),
			'other'        => __( 'Autre motif', 'localcommerce-manager' ),
		);
	}

	/**
	 * Enregistre une déclaration de perte.
	 *
	 * @return void
	 */
	public function save_loss() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			wp_die( esc_html__( 'Action non autorisée.', 'localcommerce-manager' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'lc_save_loss' );

		$submitted = isset( $_POST['loss'] ) && is_array( $_POST['loss'] ) ? wp_unslash( $_POST['loss'] ) : array();
		$product   = isset( $submitted['product'] ) && is_string( $submitted['product'] ) ? sanitize_text_field( $submitted['product'] ) : '';
		$product_id = isset( $submitted['product_id'] ) && is_scalar( $submitted['product_id'] ) ? absint( $submitted['product_id'] ) : 0;
		$quantity  = isset( $submitted['quantity'] ) ? absint( $submitted['quantity'] ) : 0;
		$unit_cost_raw = isset( $submitted['unit_cost'] ) ? $submitted['unit_cost'] : null;
		$reason        = isset( $submitted['reason'] ) ? sanitize_key( $submitted['reason'] ) : 'other';
		$loss_date     = isset( $submitted['date'] ) ? sanitize_text_field( $submitted['date'] ) : current_time( 'Y-m-d' );
		$recovered_raw = isset( $submitted['recovered_amount'] ) ? $submitted['recovered_amount'] : '0';

		if ( ! is_numeric( $unit_cost_raw ) || ! is_numeric( $recovered_raw ) ) {
			wp_die( esc_html__( 'Les montants doivent être des nombres valides.', 'localcommerce-manager' ), '', array( 'response' => 400 ) );
		}

		$unit_cost = (float) $unit_cost_raw;
		$recovered = (float) $recovered_raw;

		if ( $product_id ) {
			$linked_product = get_post( $product_id );
			if ( ! $linked_product || 'lc_product' !== $linked_product->post_type || ! current_user_can( 'edit_post', $product_id ) ) {
				wp_die( esc_html__( 'Le produit sélectionné est introuvable ou ne peut pas être modifié.', 'localcommerce-manager' ), '', array( 'response' => 400 ) );
			}

			$product = get_the_title( $linked_product );
		}

		if ( '' === $product || 0 >= $quantity || 0 > $unit_cost || 0 > $recovered ) {
			wp_die( esc_html__( 'Veuillez sélectionner un produit du catalogue ou saisir un libellé, une quantité positive et des montants valides.', 'localcommerce-manager' ), '', array( 'response' => 400 ) );
		}

		if ( ! array_key_exists( $reason, $this->get_loss_reasons() ) ) {
			$reason = 'other';
		}

		$date_object = DateTime::createFromFormat( '!Y-m-d', $loss_date );
		if ( ! $date_object || $date_object->format( 'Y-m-d' ) !== $loss_date ) {
			wp_die( esc_html__( 'La date de la perte est invalide.', 'localcommerce-manager' ), '', array( 'response' => 400 ) );
		}

		$post_id = wp_insert_post(
			array(
				'post_type'   => 'lc_loss',
				'post_status' => 'private',
				'post_title'  => sprintf( '%1$s — %2$s', $product, $loss_date ),
				'post_author' => get_current_user_id(),
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			wp_die( esc_html( $post_id->get_error_message() ), '', array( 'response' => 500 ) );
		}

		update_post_meta( $post_id, '_lc_loss_product', $product );
		update_post_meta( $post_id, '_lc_loss_quantity', $quantity );
		update_post_meta( $post_id, '_lc_loss_unit_cost', round( $unit_cost, 2 ) );
		update_post_meta( $post_id, '_lc_loss_reason', $reason );
		update_post_meta( $post_id, '_lc_loss_date', $loss_date );
		update_post_meta( $post_id, '_lc_loss_recovered_amount', round( $recovered, 2 ) );
		update_post_meta( $post_id, '_lc_loss_status', 'active' );
		update_post_meta( $post_id, '_lc_loss_product_id', $product_id );

		$stock_sync_status = $product_id ? 'untracked' : 'unlinked';
		if ( $product_id ) {
			$threshold    = absint( get_post_meta( $product_id, '_lc_stock_alert_threshold', true ) );
			$stock_result = LocalCommerce_Stock::instance()->apply_stock_operation(
				$product_id,
				'loss',
				(string) $quantity,
				(string) $threshold,
				sprintf(
					/* translators: %d: loss record ID. */
					__( 'Perte déclarée #%d', 'localcommerce-manager' ),
					$post_id
				)
			);

			if ( is_wp_error( $stock_result ) ) {
				$stock_error = $stock_result->get_error_code();
				$stock_sync_status = 'stock_shortage' === $stock_error ? 'insufficient' : ( 'stock_not_tracked' === $stock_error ? 'untracked' : 'failed' );
			} else {
				$stock_sync_status = 'deducted';
				update_post_meta( $post_id, '_lc_loss_stock_movement_id', absint( $stock_result['movement_id'] ) );
			}
		}
		update_post_meta( $post_id, '_lc_loss_stock_status', $stock_sync_status );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'       => 'localcommerce-losses',
					'saved'      => '1',
					'stock_sync' => $stock_sync_status,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Annule une perte sans pouvoir réintégrer deux fois le même mouvement.
	 *
	 * @param int $loss_id Identifiant de la déclaration.
	 * @return true|WP_Error
	 */
	public function cancel_loss_record( $loss_id ) {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			return new WP_Error( 'loss_forbidden', __( 'Vous ne pouvez pas annuler cette perte.', 'localcommerce-manager' ) );
		}

		$loss_id = absint( $loss_id );
		$loss    = get_post( $loss_id );
		if ( ! $loss || 'lc_loss' !== $loss->post_type || 'private' !== $loss->post_status ) {
			return new WP_Error( 'loss_not_found', __( 'Déclaration de perte introuvable.', 'localcommerce-manager' ) );
		}

		$lock = $this->acquire_localcommerce_record_lock( 'loss_cancel_' . $loss_id, 180 );
		if ( false === $lock ) {
			return new WP_Error( 'loss_cancel_busy', __( 'Cette annulation est déjà en cours. Réessayez.', 'localcommerce-manager' ) );
		}

		try {
			// Relire l'état après le verrou : une autre requête a pu terminer
			// l'annulation entre le chargement initial et son acquisition.
			$loss = get_post( $loss_id );
			if ( ! $loss || 'lc_loss' !== $loss->post_type || 'private' !== $loss->post_status ) {
				return new WP_Error( 'loss_not_found', __( 'Déclaration de perte introuvable.', 'localcommerce-manager' ) );
			}
			if ( 'cancelled' === get_post_meta( $loss_id, '_lc_loss_status', true ) ) {
				return true;
			}

			$stock_status = get_post_meta( $loss_id, '_lc_loss_stock_status', true );
			if ( 'deducted' === $stock_status ) {
				$product_id  = absint( get_post_meta( $loss_id, '_lc_loss_product_id', true ) );
				$movement_id = absint( get_post_meta( $loss_id, '_lc_loss_stock_movement_id', true ) );
				$movement    = get_post( $movement_id );
				$quantity    = absint( get_post_meta( $loss_id, '_lc_loss_quantity', true ) );

				if (
					! $product_id
					|| ! $movement
					|| 'lc_stock_movement' !== $movement->post_type
					|| 'loss' !== get_post_meta( $movement_id, '_lc_stock_movement_type', true )
					|| $product_id !== absint( get_post_meta( $movement_id, '_lc_stock_movement_product_id', true ) )
					|| 0 >= $quantity
					|| $quantity !== absint( get_post_meta( $movement_id, '_lc_stock_movement_quantity', true ) )
					|| -$quantity !== (int) get_post_meta( $movement_id, '_lc_stock_movement_delta', true )
				) {
					return new WP_Error( 'loss_stock_history_missing', __( 'Le mouvement de stock d’origine est introuvable ou incohérent. La perte reste active.', 'localcommerce-manager' ) );
				}

				$threshold = absint( get_post_meta( $product_id, '_lc_stock_alert_threshold', true ) );
				$reversal  = LocalCommerce_Stock::instance()->apply_stock_operation(
					$product_id,
					'loss_reversal',
					(string) $quantity,
					(string) $threshold,
					sprintf(
						/* translators: %d: loss record ID. */
						__( 'Annulation de la perte #%d', 'localcommerce-manager' ),
						$loss_id
					)
				);

				if ( is_wp_error( $reversal ) ) {
					return new WP_Error( 'loss_stock_reversal_failed', $reversal->get_error_message() );
				}

				update_post_meta( $loss_id, '_lc_loss_stock_reversal_movement_id', absint( $reversal['movement_id'] ) );
			}

			update_post_meta( $loss_id, '_lc_loss_status', 'cancelled' );
			update_post_meta( $loss_id, '_lc_loss_cancelled_at', current_time( 'mysql' ) );
			update_post_meta( $loss_id, '_lc_loss_cancelled_by', get_current_user_id() );
			return true;
		} finally {
			$this->release_localcommerce_record_lock( $lock );
		}
	}

	/**
	 * Traite l'action administrative d'annulation d'une perte.
	 *
	 * @return void
	 */
	public function delete_loss() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			wp_die( esc_html__( 'Action non autorisée.', 'localcommerce-manager' ), '', array( 'response' => 403 ) );
		}

		$loss_id = isset( $_GET['loss_id'] ) ? absint( $_GET['loss_id'] ) : 0;
		check_admin_referer( 'lc_delete_loss_' . $loss_id );

		$result = $this->cancel_loss_record( $loss_id );
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'          => 'localcommerce-losses',
					'cancelled'     => is_wp_error( $result ) ? '0' : '1',
					'cancel_failed' => is_wp_error( $result ) ? '1' : '0',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Affiche le formulaire et le journal des pertes.
	 *
	 * @return void
	 */
	public function render_losses() {
		if ( ! current_user_can( 'manage_localcommerce' ) ) {
			wp_die( esc_html__( 'Vous ne pouvez pas accéder au suivi des pertes.', 'localcommerce-manager' ) );
		}

		$selected_period = isset( $_GET['period'] ) && is_string( $_GET['period'] ) ? sanitize_key( wp_unslash( $_GET['period'] ) ) : 'all';
		if ( ! in_array( $selected_period, array( 'all', 'month', 'previous_month', 'year' ), true ) ) {
			$selected_period = 'all';
		}

		$period_start = '';
		$period_end   = '';
		$now          = current_datetime();

		switch ( $selected_period ) {
			case 'month':
				$period_start = $now->format( 'Y-m-01' );
				$period_end   = $now->format( 'Y-m-t' );
				break;
			case 'previous_month':
				$previous_month = $now->modify( 'first day of previous month' );
				$period_start   = $previous_month->format( 'Y-m-01' );
				$period_end     = $previous_month->format( 'Y-m-t' );
				break;
			case 'year':
				$period_start = $now->format( 'Y-01-01' );
				$period_end   = $now->format( 'Y-12-31' );
				break;
		}

		$query_args = array(
			'post_type'      => 'lc_loss',
			'post_status'    => 'private',
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		if ( '' !== $period_start && '' !== $period_end ) {
			$query_args['meta_query'] = array(
				array(
					'key'     => '_lc_loss_date',
					'value'   => array( $period_start, $period_end ),
					'compare' => 'BETWEEN',
					'type'    => 'DATE',
				),
			);
		}

		$records = get_posts( $query_args );
		$catalog_products = get_posts(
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

		$total_loss      = 0;
		$total_recovered = 0;
		$total_quantity  = 0;
		$active_loss_count = 0;
		$reason_totals   = array_fill_keys( array_keys( $this->get_loss_reasons() ), 0 );
		$product_totals  = array();

		foreach ( $records as $record ) {
			if ( 'cancelled' === get_post_meta( $record->ID, '_lc_loss_status', true ) ) {
				continue;
			}

			++$active_loss_count;
			$product          = get_post_meta( $record->ID, '_lc_loss_product', true );
			$quantity         = absint( get_post_meta( $record->ID, '_lc_loss_quantity', true ) );
			$unit_cost        = (float) get_post_meta( $record->ID, '_lc_loss_unit_cost', true );
			$recovered_amount = (float) get_post_meta( $record->ID, '_lc_loss_recovered_amount', true );
			$reason           = get_post_meta( $record->ID, '_lc_loss_reason', true );
			$loss_value       = $quantity * $unit_cost;

			$total_loss      += $loss_value;
			$total_recovered += $recovered_amount;
			$total_quantity  += $quantity;

			if ( isset( $reason_totals[ $reason ] ) ) {
				$reason_totals[ $reason ] += $loss_value;
			}

			$product_key = '' !== $product ? $product : __( 'Produit non renseigné', 'localcommerce-manager' );
			if ( ! isset( $product_totals[ $product_key ] ) ) {
				$product_totals[ $product_key ] = 0;
			}
			$product_totals[ $product_key ] += $loss_value;
		}

		arsort( $product_totals );
		?>
		<div class="wrap lc-admin">
			<header class="lc-page-header">
				<div>
					<p class="lc-eyebrow"><?php esc_html_e( 'PILOTAGE DU COMMERCE', 'localcommerce-manager' ); ?></p>
					<h1><?php esc_html_e( 'Suivi des pertes', 'localcommerce-manager' ); ?></h1>
					<p><?php esc_html_e( 'Enregistrez les produits jetés ou détériorés pour comprendre leur coût et suivre les recettes récupérées grâce aux ventes remisées.', 'localcommerce-manager' ); ?></p>
				</div>
				<div class="lc-page-header__actions">
					<?php
					$loss_export_url = wp_nonce_url(
						add_query_arg(
							array(
								'action' => 'lc_export_catalog_csv',
								'type'   => 'losses',
								'period' => $selected_period,
							),
							admin_url( 'admin-post.php' )
						),
						'lc_export_catalog_csv_losses'
					);
					?>
					<a class="button button-primary" href="<?php echo esc_url( $loss_export_url ); ?>"><?php esc_html_e( 'Exporter les pertes CSV', 'localcommerce-manager' ); ?></a>
				</div>
			</header>

			<form class="lc-loss-filter" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
				<input type="hidden" name="page" value="localcommerce-losses">
				<label for="lc-loss-period"><?php esc_html_e( 'Période à analyser', 'localcommerce-manager' ); ?></label>
				<select id="lc-loss-period" name="period">
					<option value="all" <?php selected( $selected_period, 'all' ); ?>><?php esc_html_e( 'Toute la période', 'localcommerce-manager' ); ?></option>
					<option value="month" <?php selected( $selected_period, 'month' ); ?>><?php esc_html_e( 'Mois en cours', 'localcommerce-manager' ); ?></option>
					<option value="previous_month" <?php selected( $selected_period, 'previous_month' ); ?>><?php esc_html_e( 'Mois précédent', 'localcommerce-manager' ); ?></option>
					<option value="year" <?php selected( $selected_period, 'year' ); ?>><?php esc_html_e( 'Année en cours', 'localcommerce-manager' ); ?></option>
				</select>
				<button class="button" type="submit"><?php esc_html_e( 'Appliquer', 'localcommerce-manager' ); ?></button>
			</form>

			<?php if ( isset( $_GET['saved'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['saved'] ) ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'La déclaration de perte a été enregistrée.', 'localcommerce-manager' ); ?></p></div>
				<?php $stock_sync_status = isset( $_GET['stock_sync'] ) && is_string( $_GET['stock_sync'] ) ? sanitize_key( wp_unslash( $_GET['stock_sync'] ) ) : 'unlinked'; ?>
				<?php if ( 'deducted' === $stock_sync_status ) : ?>
					<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Le stock du produit lié a été diminué et le mouvement de perte figure dans l’historique.', 'localcommerce-manager' ); ?></p></div>
				<?php elseif ( 'insufficient' === $stock_sync_status ) : ?>
					<div class="notice notice-warning is-dismissible"><p><?php esc_html_e( 'La perte est enregistrée, mais le stock disponible était insuffisant : aucune quantité n’a été retirée. Vérifiez votre inventaire.', 'localcommerce-manager' ); ?></p></div>
				<?php elseif ( 'untracked' === $stock_sync_status ) : ?>
					<div class="notice notice-info is-dismissible"><p><?php esc_html_e( 'La perte est enregistrée, mais le suivi du stock n’est pas activé pour ce produit.', 'localcommerce-manager' ); ?></p></div>
				<?php elseif ( 'failed' === $stock_sync_status ) : ?>
					<div class="notice notice-warning is-dismissible"><p><?php esc_html_e( 'La perte est enregistrée, mais le mouvement de stock n’a pas pu être appliqué.', 'localcommerce-manager' ); ?></p></div>
				<?php endif; ?>
			<?php endif; ?>
			<?php if ( isset( $_GET['cancelled'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['cancelled'] ) ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'La déclaration a été annulée et conservée dans l’historique. Le stock a été réintégré lorsqu’une déduction automatique avait été faite.', 'localcommerce-manager' ); ?></p></div>
			<?php endif; ?>
			<?php if ( isset( $_GET['cancel_failed'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['cancel_failed'] ) ) ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'Impossible d’annuler cette déclaration : la réintégration du stock n’a pas pu être enregistrée. Corrigez le stock ou vérifiez le produit, puis réessayez.', 'localcommerce-manager' ); ?></p></div>
			<?php endif; ?>

			<div class="lc-stats">
				<div class="lc-stat"><span><?php esc_html_e( 'Valeur des pertes au coût d’achat', 'localcommerce-manager' ); ?></span><strong><?php echo esc_html( number_format_i18n( $total_loss, 2 ) ); ?> €</strong></div>
				<div class="lc-stat"><span><?php esc_html_e( 'Quantité perdue', 'localcommerce-manager' ); ?></span><strong><?php echo esc_html( number_format_i18n( $total_quantity ) ); ?></strong></div>
				<div class="lc-stat"><span><?php esc_html_e( 'Recettes récupérées déclarées', 'localcommerce-manager' ); ?></span><strong><?php echo esc_html( number_format_i18n( $total_recovered, 2 ) ); ?> €</strong></div>
				<div class="lc-stat"><span><?php esc_html_e( 'Déclarations analysées', 'localcommerce-manager' ); ?></span><strong><?php echo esc_html( number_format_i18n( $active_loss_count ) ); ?></strong></div>
			</div>

			<div class="lc-loss-breakdowns">
				<section class="lc-card">
					<h2><?php esc_html_e( 'Pertes par motif', 'localcommerce-manager' ); ?></h2>
					<ul class="lc-loss-breakdown-list">
						<?php foreach ( $this->get_loss_reasons() as $reason_key => $reason_label ) : ?>
							<li><span><?php echo esc_html( $reason_label ); ?></span><strong><?php echo esc_html( number_format_i18n( $reason_totals[ $reason_key ], 2 ) ); ?> €</strong></li>
						<?php endforeach; ?>
					</ul>
				</section>
				<section class="lc-card">
					<h2><?php esc_html_e( 'Produits les plus concernés', 'localcommerce-manager' ); ?></h2>
					<?php if ( $product_totals ) : ?>
						<ul class="lc-loss-breakdown-list">
							<?php foreach ( array_slice( $product_totals, 0, 5, true ) as $product_name => $product_loss ) : ?>
								<li><span><?php echo esc_html( $product_name ); ?></span><strong><?php echo esc_html( number_format_i18n( $product_loss, 2 ) ); ?> €</strong></li>
							<?php endforeach; ?>
						</ul>
					<?php else : ?>
						<p><?php esc_html_e( 'Aucune donnée pour cette période.', 'localcommerce-manager' ); ?></p>
					<?php endif; ?>
				</section>
			</div>

			<section class="lc-form-card lc-loss-form-card">
				<h2><?php esc_html_e( 'Enregistrer une perte', 'localcommerce-manager' ); ?></h2>
				<p><?php esc_html_e( 'La valeur de la perte est calculée à partir de la quantité déclarée et du coût unitaire renseigné.', 'localcommerce-manager' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="lc_save_loss">
					<?php wp_nonce_field( 'lc_save_loss' ); ?>
					<div class="lc-form-grid">
						<p>
							<label for="lc-loss-product-id"><?php esc_html_e( 'Lier à un produit du catalogue (facultatif)', 'localcommerce-manager' ); ?></label>
							<select class="regular-text" id="lc-loss-product-id" name="loss[product_id]">
								<option value=""><?php esc_html_e( 'Ne pas lier à un produit', 'localcommerce-manager' ); ?></option>
								<?php foreach ( $catalog_products as $catalog_product ) : ?>
									<option value="<?php echo esc_attr( (string) $catalog_product->ID ); ?>"><?php echo esc_html( get_the_title( $catalog_product ) ); ?></option>
								<?php endforeach; ?>
							</select>
							<span class="description"><?php esc_html_e( 'Si son stock est suivi, la quantité perdue sera automatiquement retirée.', 'localcommerce-manager' ); ?></span>
						</p>
						<p>
							<label for="lc-loss-product"><?php esc_html_e( 'Autre produit ou libellé libre', 'localcommerce-manager' ); ?></label>
							<input class="regular-text" id="lc-loss-product" name="loss[product]" type="text" placeholder="<?php echo esc_attr__( 'À utiliser si le produit n’est pas dans le catalogue', 'localcommerce-manager' ); ?>">
						</p>
						<p>
							<label for="lc-loss-date"><?php esc_html_e( 'Date de la perte', 'localcommerce-manager' ); ?></label>
							<input id="lc-loss-date" name="loss[date]" type="date" value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" required>
						</p>
						<p>
							<label for="lc-loss-quantity"><?php esc_html_e( 'Quantité perdue', 'localcommerce-manager' ); ?></label>
							<input id="lc-loss-quantity" name="loss[quantity]" type="number" min="1" step="1" value="1" required>
						</p>
						<p>
							<label for="lc-loss-unit-cost"><?php esc_html_e( 'Coût unitaire d’achat (€)', 'localcommerce-manager' ); ?></label>
							<input id="lc-loss-unit-cost" name="loss[unit_cost]" type="number" min="0" step="0.01" value="0" required>
						</p>
						<p>
							<label for="lc-loss-reason"><?php esc_html_e( 'Motif', 'localcommerce-manager' ); ?></label>
							<select id="lc-loss-reason" name="loss[reason]">
								<?php foreach ( $this->get_loss_reasons() as $key => $label ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</p>
						<p>
							<label for="lc-loss-recovered"><?php esc_html_e( 'Recettes récupérées grâce aux remises (€)', 'localcommerce-manager' ); ?></label>
							<input id="lc-loss-recovered" name="loss[recovered_amount]" type="number" min="0" step="0.01" value="0">
						</p>
					</div>
					<?php submit_button( __( 'Enregistrer cette perte', 'localcommerce-manager' ) ); ?>
				</form>
			</section>

			<section class="lc-loss-history">
				<h2><?php esc_html_e( 'Historique des déclarations', 'localcommerce-manager' ); ?></h2>
				<div class="lc-table-wrap">
					<table class="widefat striped">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Date', 'localcommerce-manager' ); ?></th>
								<th><?php esc_html_e( 'Produit', 'localcommerce-manager' ); ?></th>
								<th><?php esc_html_e( 'Motif', 'localcommerce-manager' ); ?></th>
								<th><?php esc_html_e( 'Quantité', 'localcommerce-manager' ); ?></th>
								<th><?php esc_html_e( 'Valeur de la perte', 'localcommerce-manager' ); ?></th>
								<th><?php esc_html_e( 'Recettes récupérées', 'localcommerce-manager' ); ?></th>
								<th><?php esc_html_e( 'Suivi du stock', 'localcommerce-manager' ); ?></th>
								<th><?php esc_html_e( 'État', 'localcommerce-manager' ); ?></th>
								<th><?php esc_html_e( 'Action', 'localcommerce-manager' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php if ( $records ) : ?>
								<?php foreach ( $records as $record ) : ?>
									<?php
									$product         = get_post_meta( $record->ID, '_lc_loss_product', true );
									$quantity        = absint( get_post_meta( $record->ID, '_lc_loss_quantity', true ) );
									$unit_cost       = (float) get_post_meta( $record->ID, '_lc_loss_unit_cost', true );
									$recovered       = (float) get_post_meta( $record->ID, '_lc_loss_recovered_amount', true );
									$reason          = get_post_meta( $record->ID, '_lc_loss_reason', true );
									$loss_date       = get_post_meta( $record->ID, '_lc_loss_date', true );
									$reason_labels   = $this->get_loss_reasons();
									$loss_status     = get_post_meta( $record->ID, '_lc_loss_status', true );
									$stock_status    = get_post_meta( $record->ID, '_lc_loss_stock_status', true );
									$stock_status_labels = array(
									'deducted'     => __( 'Déduit automatiquement', 'localcommerce-manager' ),
									'insufficient' => __( 'Stock insuffisant', 'localcommerce-manager' ),
									'untracked'    => __( 'Stock non suivi', 'localcommerce-manager' ),
									'unlinked'     => __( 'Non lié au catalogue', 'localcommerce-manager' ),
									'failed'       => __( 'Retrait non effectué', 'localcommerce-manager' ),
									);
									$delete_url      = wp_nonce_url(
										add_query_arg(
											array(
												'action'  => 'lc_delete_loss',
												'loss_id' => $record->ID,
											),
											admin_url( 'admin-post.php' )
										),
										'lc_delete_loss_' . $record->ID
									);
									?>
									<tr>
										<td><?php echo esc_html( $loss_date ); ?></td>
										<td><strong><?php echo esc_html( $product ); ?></strong></td>
										<td><?php echo esc_html( isset( $reason_labels[ $reason ] ) ? $reason_labels[ $reason ] : $reason_labels['other'] ); ?></td>
										<td><?php echo esc_html( number_format_i18n( $quantity ) ); ?></td>
										<td><?php echo esc_html( number_format_i18n( $quantity * $unit_cost, 2 ) ); ?> €</td>
										<td><?php echo esc_html( number_format_i18n( $recovered, 2 ) ); ?> €</td>
										<td><?php echo esc_html( isset( $stock_status_labels[ $stock_status ] ) ? $stock_status_labels[ $stock_status ] : $stock_status_labels['unlinked'] ); ?></td>
										<td><?php echo 'cancelled' === $loss_status ? esc_html__( 'Annulée', 'localcommerce-manager' ) : esc_html__( 'Active', 'localcommerce-manager' ); ?></td>
										<td>
										<?php if ( 'cancelled' !== $loss_status ) : ?>
										<a class="lc-delete-link" href="<?php echo esc_url( $delete_url ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Annuler cette déclaration ? Le stock sera réintégré si cette perte avait été automatiquement déduite.', 'localcommerce-manager' ) ); ?>');"><?php esc_html_e( 'Annuler', 'localcommerce-manager' ); ?></a>
										<?php else : ?>
										—
										<?php endif; ?>
										</td>
									</tr>
								<?php endforeach; ?>
							<?php else : ?>
								<tr><td colspan="9"><?php esc_html_e( 'Aucune perte enregistrée. Ajoutez une première déclaration ci-dessus.', 'localcommerce-manager' ); ?></td></tr>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
				<p class="description"><?php esc_html_e( 'Les déclarations annulées restent visibles pour conserver une trace, mais ne sont pas incluses dans les indicateurs ni dans les exports. Une annulation réintègre le stock lorsqu’une déduction automatique avait été enregistrée.', 'localcommerce-manager' ); ?></p>
				<p class="description"><?php esc_html_e( 'Les montants présentés sont des déclarations internes calculées à partir des informations saisies. Ils ne remplacent pas une comptabilité ni un inventaire physique.', 'localcommerce-manager' ); ?></p>
			</section>
		</div>
		<?php
	}

}
