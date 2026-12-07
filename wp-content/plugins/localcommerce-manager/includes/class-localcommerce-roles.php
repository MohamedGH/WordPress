<?php
/**
 * Gestion des rôles et capacités LocalCommerce.
 *
 * @package LocalCommerce_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Installe les capacités minimales du commerçant.
 */
final class LocalCommerce_Roles {

	/**
	 * Version du schéma des rôles.
	 *
	 * @var string
	 */
	const VERSION = '1.5.0';

	/**
	 * Installe ou met à jour les rôles.
	 *
	 * @return void
	 */
	public static function install() {
		$merchant_capabilities = array(
			'read'                         => true,
			'upload_files'                 => true,
			'manage_localcommerce'         => true,
			'edit_lc_inquiry'               => true,
			'read_lc_inquiry'               => true,
			'delete_lc_inquiry'             => true,
			'edit_lc_inquiries'             => true,
			'edit_others_lc_inquiries'      => true,
			'publish_lc_inquiries'          => true,
			'read_private_lc_inquiries'     => true,
			'delete_lc_inquiries'           => true,
			'delete_others_lc_inquiries'    => true,
			'delete_private_lc_inquiries'   => true,
			'delete_published_lc_inquiries' => true,
			'edit_lc_product'              => true,
			'read_lc_product'              => true,
			'delete_lc_product'            => true,
			'edit_lc_products'             => true,
			'edit_others_lc_products'      => true,
			'publish_lc_products'          => true,
			'read_private_lc_products'     => true,
			'delete_lc_products'           => true,
			'delete_others_lc_products'    => true,
			'delete_private_lc_products'   => true,
			'delete_published_lc_products' => true,
			'edit_private_lc_products'     => true,
			'edit_published_lc_products'   => true,
			'manage_lc_product_categories' => true,
			'assign_lc_product_categories' => true,
			'edit_lc_loss'                 => true,
			'read_lc_loss'                 => true,
			'delete_lc_loss'               => true,
			'edit_lc_losses'               => true,
			'edit_others_lc_losses'        => true,
			'publish_lc_losses'            => true,
			'read_private_lc_losses'       => true,
			'delete_lc_losses'             => true,
			'delete_others_lc_losses'     => true,
			'delete_private_lc_losses'    => true,
			'delete_published_lc_losses'  => true,
			'edit_pages'                   => true,
			'edit_others_pages'            => true,
			'edit_published_pages'         => true,
			'publish_pages'                => true,
			'delete_pages'                 => true,
			'delete_others_pages'          => true,
			'delete_published_pages'       => true,
			'edit_lc_offers'               => true,
			'edit_published_lc_offers'     => true,
			'edit_others_lc_offers'        => true,
			'publish_lc_offers'            => true,
			'delete_lc_offers'             => true,
			'delete_others_lc_offers'      => true,
			'delete_published_lc_offers'   => true,
			'read_private_lc_offers'       => true,
			'read_lc_offer'                => true,
			'edit_products'                => true,
			'edit_published_products'     => true,
			'edit_others_products'         => true,
			'publish_products'             => true,
			'delete_products'              => true,
			'delete_others_products'       => true,
			'delete_published_products'    => true,
			'read_private_products'        => true,
			'read_product'                 => true,
			'edit_product'                 => true,
			'delete_product'               => true,
			'assign_product_terms'         => true,
			'edit_product_terms'           => true,
			'delete_product_terms'         => true,
			'manage_product_terms'          => true,
		);

		add_role(
			'lc_merchant',
			__( 'Commerçant', 'localcommerce-manager' ),
			$merchant_capabilities
		);

		$merchant_role = get_role( 'lc_merchant' );
		if ( $merchant_role ) {
			foreach ( $merchant_capabilities as $capability => $grant ) {
				if ( $grant ) {
					$merchant_role->add_cap( $capability );
				}
			}
		}

		$administrator_role = get_role( 'administrator' );
		if ( $administrator_role ) {
			$administrator_capabilities = array_keys( $merchant_capabilities );
			$administrator_capabilities[] = 'edit_others_lc_offers';
			$administrator_capabilities[] = 'delete_others_lc_offers';
			$administrator_capabilities[] = 'read_private_lc_offers';
			$administrator_capabilities[] = 'edit_others_products';
			$administrator_capabilities[] = 'delete_others_products';
			$administrator_capabilities[] = 'read_private_products';

			foreach ( array_unique( $administrator_capabilities ) as $capability ) {
				$administrator_role->add_cap( $capability );
			}
		}

		update_option( 'localcommerce_roles_version', self::VERSION, false );
	}
}
