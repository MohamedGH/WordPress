<?php
/**
 * Plugin Name:       LocalCommerce Manager
 * Plugin URI:        https://github.com/MohamedGH/WordPress
 * Description:       Fonctionnalités métier et blocs Gutenberg pour les commerces indépendants.
 * Version:           0.1.0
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

define( 'LOCALCOMMERCE_MANAGER_VERSION', '0.1.0' );
define( 'LOCALCOMMERCE_MANAGER_FILE', __FILE__ );
define( 'LOCALCOMMERCE_MANAGER_PATH', plugin_dir_path( __FILE__ ) );
define( 'LOCALCOMMERCE_MANAGER_URL', plugin_dir_url( __FILE__ ) );

require_once LOCALCOMMERCE_MANAGER_PATH . 'includes/class-localcommerce-manager.php';

/**
 * Démarre le plugin.
 *
 * @return void
 */
function localcommerce_manager_init() {
	LocalCommerce_Manager::instance()->init();
}
add_action( 'plugins_loaded', 'localcommerce_manager_init' );

/**
 * Active les types de contenu avant de rafraîchir les permaliens.
 *
 * @return void
 */
function localcommerce_manager_activate() {
	LocalCommerce_Manager::instance()->register_content_types();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'localcommerce_manager_activate' );

/**
 * Nettoie les règles de réécriture à la désactivation.
 *
 * @return void
 */
function localcommerce_manager_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'localcommerce_manager_deactivate' );
