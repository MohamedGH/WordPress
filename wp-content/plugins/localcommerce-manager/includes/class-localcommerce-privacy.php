<?php
/**
 * Intégration des demandes clients avec les outils de confidentialité WordPress.
 *
 * @package LocalCommerce_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Exporte et efface les demandes associées à une adresse e-mail.
 */
final class LocalCommerce_Privacy {

	/**
	 * Instance unique.
	 *
	 * @var LocalCommerce_Privacy|null
	 */
	private static $instance = null;

	/**
	 * Retourne l'instance du service.
	 *
	 * @return LocalCommerce_Privacy
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Enregistre les intégrations de confidentialité WordPress.
	 *
	 * @return void
	 */
	public function init() {
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'register_eraser' ) );
	}

	/**
	 * Déclare l'exportateur des demandes clients.
	 *
	 * @param array $exporters Exportateurs existants.
	 * @return array
	 */
	public function register_exporter( $exporters ) {
		$exporters['localcommerce-inquiries'] = array(
			'exporter_friendly_name' => __( 'Demandes clients LocalCommerce', 'localcommerce-manager' ),
			'callback'               => array( $this, 'export_personal_data' ),
		);

		return $exporters;
	}

	/**
	 * Déclare l'effaceur des demandes clients.
	 *
	 * @param array $erasers Effaceurs existants.
	 * @return array
	 */
	public function register_eraser( $erasers ) {
		$erasers['localcommerce-inquiries'] = array(
			'eraser_friendly_name' => __( 'Demandes clients LocalCommerce', 'localcommerce-manager' ),
			'callback'              => array( $this, 'erase_personal_data' ),
		);

		return $erasers;
	}

	/**
	 * Recherche les demandes associées à une adresse e-mail.
	 *
	 * @param string $email  Adresse e-mail.
	 * @param int    $limit  Nombre maximal de résultats.
	 * @param int    $offset Décalage.
	 * @return WP_Post[]
	 */
	private function find_inquiries( $email, $limit, $offset = 0 ) {
		$email = strtolower( sanitize_email( $email ) );

		if ( ! is_email( $email ) ) {
			return array();
		}

		return get_posts(
			array(
				'post_type'              => 'lc_inquiry',
				'post_status'            => array( 'private', 'trash' ),
				'posts_per_page'         => absint( $limit ),
				'offset'                 => absint( $offset ),
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'meta_query'             => array(
					array(
						'key'     => '_lc_inquiry_email',
						'value'   => $email,
						'compare' => '=',
					),
				),
				'no_found_rows'          => true,
				'update_post_meta_cache' => true,
				'update_post_term_cache' => false,
			)
		);
	}

	/**
	 * Construit l'export des demandes personnelles.
	 *
	 * @param string $email_address Adresse e-mail recherchée.
	 * @param int    $page          Page d'export.
	 * @return array
	 */
	public function export_personal_data( $email_address, $page = 1 ) {
		$page      = max( 1, absint( $page ) );
		$inquiries = $this->find_inquiries( $email_address, 100, ( $page - 1 ) * 100 );
		$export    = array();

		$status_labels = array(
			'new'         => __( 'Nouvelle', 'localcommerce-manager' ),
			'in_progress' => __( 'En cours', 'localcommerce-manager' ),
			'confirmed'   => __( 'Confirmée', 'localcommerce-manager' ),
			'declined'    => __( 'Refusée', 'localcommerce-manager' ),
			'closed'      => __( 'Traitée', 'localcommerce-manager' ),
		);

		foreach ( $inquiries as $inquiry ) {
			$notes       = get_post_meta( $inquiry->ID, '_lc_inquiry_notes', true );
			$notes       = is_array( $notes ) ? $notes : array();
			$note_export = array();

			foreach ( $notes as $note ) {
				if ( ! is_array( $note ) || empty( $note['content'] ) || ! is_string( $note['content'] ) ) {
					continue;
				}

				$author        = isset( $note['author_name'] ) && is_string( $note['author_name'] ) ? $note['author_name'] : '';
				$date          = isset( $note['created_at'] ) && is_string( $note['created_at'] ) ? $note['created_at'] : '';
				$note_export[] = trim( $date . ' ' . $author . ': ' . $note['content'] );
			}

			$status = get_post_meta( $inquiry->ID, '_lc_inquiry_status', true );
			$status = isset( $status_labels[ $status ] ) ? $status_labels[ $status ] : $status;

			$export[] = array(
				'group_id'    => 'localcommerce-inquiries',
				'group_label' => __( 'Demandes envoyées au commerce', 'localcommerce-manager' ),
				'item_id'     => 'localcommerce-inquiry-' . absint( $inquiry->ID ),
				'data'        => array(
					array( 'name' => __( 'Date de réception', 'localcommerce-manager' ), 'value' => $inquiry->post_date ),
					array( 'name' => __( 'Nom', 'localcommerce-manager' ), 'value' => (string) get_post_meta( $inquiry->ID, '_lc_inquiry_name', true ) ),
					array( 'name' => __( 'Adresse e-mail', 'localcommerce-manager' ), 'value' => (string) get_post_meta( $inquiry->ID, '_lc_inquiry_email', true ) ),
					array( 'name' => __( 'Téléphone', 'localcommerce-manager' ), 'value' => (string) get_post_meta( $inquiry->ID, '_lc_inquiry_phone', true ) ),
					array( 'name' => __( 'Objet', 'localcommerce-manager' ), 'value' => (string) get_post_meta( $inquiry->ID, '_lc_inquiry_subject', true ) ),
					array( 'name' => __( 'Produit concerné', 'localcommerce-manager' ), 'value' => (string) get_post_meta( $inquiry->ID, '_lc_inquiry_product_name', true ) ),
					array( 'name' => __( 'Message', 'localcommerce-manager' ), 'value' => (string) $inquiry->post_content ),
					array( 'name' => __( 'Statut de traitement', 'localcommerce-manager' ), 'value' => (string) $status ),
					array( 'name' => __( 'Type de demande', 'localcommerce-manager' ), 'value' => (string) get_post_meta( $inquiry->ID, '_lc_inquiry_type', true ) ),
					array( 'name' => __( 'Produit demandé pour réservation', 'localcommerce-manager' ), 'value' => (string) get_post_meta( $inquiry->ID, '_lc_reservation_product_name', true ) ),
					array( 'name' => __( 'Quantité demandée', 'localcommerce-manager' ), 'value' => (string) get_post_meta( $inquiry->ID, '_lc_reservation_quantity', true ) ),
					array( 'name' => __( 'Date de réservation souhaitée', 'localcommerce-manager' ), 'value' => (string) get_post_meta( $inquiry->ID, '_lc_reservation_date', true ) ),
					array( 'name' => __( 'Heure de réservation souhaitée', 'localcommerce-manager' ), 'value' => (string) get_post_meta( $inquiry->ID, '_lc_reservation_time', true ) ),
					array( 'name' => __( 'Date de prochaine relance', 'localcommerce-manager' ), 'value' => (string) get_post_meta( $inquiry->ID, '_lc_inquiry_follow_up', true ) ),
					array( 'name' => __( 'Notes internes associées', 'localcommerce-manager' ), 'value' => implode( "\n", $note_export ) ),
				),
			);
		}

		return array(
			'data' => $export,
			'done' => count( $inquiries ) < 100,
		);
	}

	/**
	 * Efface définitivement les demandes associées à une adresse e-mail.
	 *
	 * @param string $email_address Adresse e-mail recherchée.
	 * @param int    $page          Page d'effacement.
	 * @return array
	 */
	public function erase_personal_data( $email_address, $page = 1 ) {
		unset( $page ); // Les éléments sont supprimés depuis le début de la liste à chaque lot.
		$inquiries = $this->find_inquiries( $email_address, 100 );
		$removed   = 0;
		$retained  = 0;

		foreach ( $inquiries as $inquiry ) {
			if ( wp_delete_post( $inquiry->ID, true ) ) {
				++$removed;
			} else {
				++$retained;
			}
		}

		$messages = array();
		if ( $retained > 0 ) {
			$messages[] = __( 'Certaines demandes n’ont pas pu être supprimées. Un administrateur doit vérifier leurs permissions ou leur état.', 'localcommerce-manager' );
		}

		return array(
			'items_removed'  => $removed,
			'items_retained' => $retained,
			'messages'       => $messages,
			'done'           => count( $inquiries ) < 100 || 0 === $removed,
		);
	}
}
