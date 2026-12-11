<?php
/**
 * Plugin Name:       LocalCommerce Manager
 * Plugin URI:        https://github.com/MohamedGH/WordPress
 * Description:       Tableau de bord commerçant, contenus métier et blocs Gutenberg pour commerces indépendants.
 * Version:           1.0.0
 * Requires at least: 6.6
 * Requires PHP:      8.1
 * Author:            LocalCommerce
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       localcommerce-manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LOCALCOMMERCE_MANAGER_VERSION', '1.0.0' );
define( 'LOCALCOMMERCE_MANAGER_FILE', __FILE__ );
define( 'LOCALCOMMERCE_MANAGER_PATH', plugin_dir_path( __FILE__ ) );
define( 'LOCALCOMMERCE_MANAGER_URL', plugin_dir_url( __FILE__ ) );

require_once LOCALCOMMERCE_MANAGER_PATH . 'includes/class-localcommerce-manager.php';
require_once LOCALCOMMERCE_MANAGER_PATH . 'includes/class-localcommerce-roles.php';
require_once LOCALCOMMERCE_MANAGER_PATH . 'includes/class-localcommerce-admin.php';
require_once LOCALCOMMERCE_MANAGER_PATH . 'includes/class-localcommerce-privacy.php';
require_once LOCALCOMMERCE_MANAGER_PATH . 'includes/class-localcommerce-stock.php';
require_once LOCALCOMMERCE_MANAGER_PATH . 'includes/class-localcommerce-sales.php';
require_once LOCALCOMMERCE_MANAGER_PATH . 'includes/class-localcommerce-demos.php';
require_once LOCALCOMMERCE_MANAGER_PATH . 'includes/class-localcommerce-presentation.php';
require_once LOCALCOMMERCE_MANAGER_PATH . 'includes/class-localcommerce-purchase-orders.php';
require_once LOCALCOMMERCE_MANAGER_PATH . 'includes/class-localcommerce-inventory.php';

/**
 * Démarre les services du plugin.
 *
 * @return void
 */
function localcommerce_manager_init() {
	if ( get_option( 'localcommerce_roles_version' ) !== LocalCommerce_Roles::VERSION ) {
		LocalCommerce_Roles::install();
	}

	LocalCommerce_Manager::instance()->init();
	LocalCommerce_Admin::instance()->init();
	LocalCommerce_Privacy::instance()->init();
	LocalCommerce_Stock::instance()->init();
	LocalCommerce_Sales::instance()->init();
	LocalCommerce_Demos::instance()->init();
	LocalCommerce_Presentation::instance()->init();
	LocalCommerce_Purchase_Orders::instance()->init();
	LocalCommerce_Inventory::instance()->init();
}
add_action( 'plugins_loaded', 'localcommerce_manager_init' );

/**
 * Active les contenus métier, les rôles et les règles de réécriture.
 *
 * @return void
 */
function localcommerce_manager_activate() {
	LocalCommerce_Roles::install();
	LocalCommerce_Manager::instance()->register_content_types();
	flush_rewrite_rules();
	update_option( 'localcommerce_manager_version', LOCALCOMMERCE_MANAGER_VERSION, false );
}
register_activation_hook( __FILE__, 'localcommerce_manager_activate' );


/**
 * Actualise les permaliens une seule fois après une mise à jour du plugin.
 *
 * @return void
 */
function localcommerce_manager_maybe_flush_rewrite_rules() {
	$stored_version = get_option( 'localcommerce_manager_version', '' );

	if ( LOCALCOMMERCE_MANAGER_VERSION === $stored_version ) {
		return;
	}

	flush_rewrite_rules();
	update_option( 'localcommerce_manager_version', LOCALCOMMERCE_MANAGER_VERSION, false );
}
add_action( 'init', 'localcommerce_manager_maybe_flush_rewrite_rules', 99 );

/**
 * Nettoie les règles de réécriture à la désactivation.
 *
 * @return void
 */
function localcommerce_manager_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'localcommerce_manager_deactivate' );
