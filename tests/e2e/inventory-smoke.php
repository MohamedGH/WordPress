<?php
/**
 * Tests fonctionnels du module d'inventaires physiques dans WordPress.
 */

wp_set_current_user( 1 );

$inventory_manager = LocalCommerce_Inventory::instance();
$stock_manager     = LocalCommerce_Stock::instance();
if ( ! post_type_exists( 'lc_inventory' ) || ! post_type_exists( 'lc_stock_alert' ) || ! has_action( 'admin_post_lc_create_inventory', array( $inventory_manager, 'handle_create' ) ) || ! has_action( 'admin_post_lc_finalize_inventory', array( $inventory_manager, 'handle_finalize' ) ) || ! has_action( 'admin_post_lc_export_inventories_csv', array( $inventory_manager, 'export_inventories_csv' ) ) || ! has_action( 'admin_post_lc_save_inventory_alert_settings', array( $inventory_manager, 'handle_save_alert_settings' ) ) ) {
	fwrite( STDERR, "Le module d'inventaires physiques ou ses actions ne sont pas enregistrés." . PHP_EOL );
	exit( 1 );
}

$inventory_category = wp_insert_term( 'LocalCommerce Inventory Smoke Category', 'lc_product_category' );
if ( is_wp_error( $inventory_category ) ) {
	fwrite( STDERR, "Impossible de créer la catégorie de test d'inventaire." . PHP_EOL );
	exit( 1 );
}

$inventory_product_id = wp_insert_post(
	array(
		'post_type'   => 'lc_product',
		'post_status' => 'publish',
		'post_title'  => 'LocalCommerce Inventory Smoke Product',
	),
	true
);
if ( is_wp_error( $inventory_product_id ) || ! $inventory_product_id ) {
	fwrite( STDERR, "Impossible de créer le produit de test d'inventaire." . PHP_EOL );
	exit( 1 );
}
wp_set_object_terms( $inventory_product_id, array( (int) $inventory_category['term_id'] ), 'lc_product_category' );
$inventory_opening = $stock_manager->apply_stock_operation( $inventory_product_id, 'enable', '5', '2', 'Stock initial du test inventaire' );
if ( is_wp_error( $inventory_opening ) || 5 !== (int) get_post_meta( $inventory_product_id, '_lc_stock_quantity', true ) ) {
	fwrite( STDERR, "Impossible de préparer le stock initial du test inventaire." . PHP_EOL );
	exit( 1 );
}

$inventory_id    = $inventory_manager->create_inventory( (int) $inventory_category['term_id'] );
$inventory_items = is_wp_error( $inventory_id ) ? array() : get_post_meta( $inventory_id, '_lc_inventory_items', true );
if ( is_wp_error( $inventory_id ) || ! is_array( $inventory_items ) || 1 !== count( $inventory_items ) || (int) $inventory_items[0]['product_id'] !== (int) $inventory_product_id || 5 !== (int) $inventory_items[0]['system_quantity'] ) {
	fwrite( STDERR, "La création de l'inventaire n'a pas figé correctement le stock de départ." . PHP_EOL );
	exit( 1 );
}

$invalid_count = $inventory_manager->save_counted_quantity( $inventory_id, $inventory_product_id, '-1' );
$inventory_items = get_post_meta( $inventory_id, '_lc_inventory_items', true );
if ( ! is_wp_error( $invalid_count ) || null !== $inventory_items[0]['counted_quantity'] ) {
	fwrite( STDERR, "Une quantité négative a été acceptée comme comptage." . PHP_EOL );
	exit( 1 );
}

update_option( 'localcommerce_inventory_alert_settings', array( 'enabled' => 1, 'threshold' => 2 ), false );
$count_saved = $inventory_manager->save_counted_quantity( $inventory_id, $inventory_product_id, '8' );
$first_alert_ids = get_posts(
	array(
		'post_type'      => 'lc_stock_alert',
		'post_status'    => 'private',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'meta_query'     => array(
			'relation' => 'AND',
			array( 'key' => '_lc_alert_inventory_id', 'value' => (int) $inventory_id ),
			array( 'key' => '_lc_alert_product_id', 'value' => (int) $inventory_product_id ),
			array( 'key' => '_lc_alert_status', 'value' => 'active' ),
		),
	)
);
if ( is_wp_error( $count_saved ) || 8 !== (int) $count_saved['counted_quantity'] || 1 !== count( $first_alert_ids ) || 3 !== (int) get_post_meta( $first_alert_ids[0], '_lc_alert_delta', true ) || 2 !== (int) get_post_meta( $first_alert_ids[0], '_lc_alert_threshold', true ) ) {
	fwrite( STDERR, "Un écart supérieur au seuil n'a pas déclenché une alerte active avec son seuil historisé." . PHP_EOL );
	exit( 1 );
}
if ( is_wp_error( $count_saved ) || 8 !== (int) $count_saved['counted_quantity'] ) {
	fwrite( STDERR, "L'enregistrement d'une quantité comptée a échoué." . PHP_EOL );
	exit( 1 );
}

$concurrent_in = $stock_manager->apply_stock_operation( $inventory_product_id, 'stock_in', '1', '2', 'Mouvement concurrent pendant le comptage' );
if ( is_wp_error( $concurrent_in ) || 6 !== (int) get_post_meta( $inventory_product_id, '_lc_stock_quantity', true ) ) {
	fwrite( STDERR, "Impossible de simuler le mouvement concurrent du test inventaire." . PHP_EOL );
	exit( 1 );
}
$conflicted_finalize = $inventory_manager->finalize_inventory( $inventory_id );
if ( ! is_wp_error( $conflicted_finalize ) || 'stock_inventory_conflict' !== $conflicted_finalize->get_error_code() || 6 !== (int) get_post_meta( $inventory_product_id, '_lc_stock_quantity', true ) ) {
	fwrite( STDERR, "La clôture n'a pas détecté le mouvement concurrent ou a écrasé le stock." . PHP_EOL );
	exit( 1 );
}

$refreshed_quantity = $inventory_manager->refresh_inventory_line( $inventory_id, $inventory_product_id );
$inventory_items    = get_post_meta( $inventory_id, '_lc_inventory_items', true );
if ( 'resolved' !== get_post_meta( $first_alert_ids[0], '_lc_alert_status', true ) ) {
	fwrite( STDERR, "L'alerte active n'a pas été résolue après l'actualisation du stock de référence." . PHP_EOL );
	exit( 1 );
}
if ( is_wp_error( $refreshed_quantity ) || 6 !== (int) $refreshed_quantity || 6 !== (int) $inventory_items[0]['system_quantity'] || null !== $inventory_items[0]['counted_quantity'] ) {
	fwrite( STDERR, "L'actualisation d'une ligne en conflit n'impose pas un nouveau comptage." . PHP_EOL );
	exit( 1 );
}

$zero_count = $inventory_manager->save_counted_quantity( $inventory_id, $inventory_product_id, '0' );
$second_alert_ids = get_posts(
	array(
		'post_type'      => 'lc_stock_alert',
		'post_status'    => 'private',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'meta_query'     => array(
			'relation' => 'AND',
			array( 'key' => '_lc_alert_inventory_id', 'value' => (int) $inventory_id ),
			array( 'key' => '_lc_alert_product_id', 'value' => (int) $inventory_product_id ),
			array( 'key' => '_lc_alert_status', 'value' => 'active' ),
		),
	)
);
if ( is_wp_error( $zero_count ) || 0 !== (int) $zero_count['counted_quantity'] || 1 !== count( $second_alert_ids ) || -6 !== (int) get_post_meta( $second_alert_ids[0], '_lc_alert_delta', true ) ) {
	fwrite( STDERR, "Un comptage physique égal à zéro doit être accepté." . PHP_EOL );
	exit( 1 );
}
$inventory_finalized = $inventory_manager->finalize_inventory( $inventory_id );
$inventory_items     = get_post_meta( $inventory_id, '_lc_inventory_items', true );
if ( is_wp_error( $inventory_finalized ) || 'completed' !== get_post_meta( $inventory_id, '_lc_inventory_status', true ) || 0 !== (int) get_post_meta( $inventory_product_id, '_lc_stock_quantity', true ) || empty( $inventory_items[0]['applied'] ) || -6 !== (int) $inventory_items[0]['delta'] ) {
	fwrite( STDERR, "La clôture n'a pas appliqué le bon écart au journal de stock." . PHP_EOL );
	exit( 1 );
}
if ( 'resolved' !== get_post_meta( $first_alert_ids[0], '_lc_alert_status', true ) || 'closed' !== get_post_meta( $second_alert_ids[0], '_lc_alert_status', true ) ) {
	fwrite( STDERR, "Le cycle de vie des alertes n'a pas conservé les états résolu et clôturé." . PHP_EOL );
	exit( 1 );
}
$alert_summary = $inventory_manager->get_variance_alert_summary();
if ( 0 !== (int) $alert_summary['active_count'] || 2 !== (int) $alert_summary['history_count'] || 2 !== (int) $alert_summary['threshold'] ) {
	fwrite( STDERR, "Les indicateurs des alertes de stock sont incohérents." . PHP_EOL );
	exit( 1 );
}

if ( ! is_wp_error( $inventory_manager->finalize_inventory( $inventory_id ) ) ) {
	fwrite( STDERR, "Un inventaire clôturé a pu être appliqué une seconde fois." . PHP_EOL );
	exit( 1 );
}

if ( ! has_action( 'admin_post_lc_export_inventory_csv', array( $inventory_manager, 'export_inventory_csv' ) ) ) {
	fwrite( STDERR, "L'action d'export CSV des inventaires n'est pas enregistrée." . PHP_EOL );
	exit( 1 );
}
$export_rows_method = new ReflectionMethod( 'LocalCommerce_Inventory', 'get_inventory_export_rows' );
$export_rows_method->setAccessible( true );
$export_rows = $export_rows_method->invoke( $inventory_manager, $inventory_id );
if ( is_wp_error( $export_rows ) || 1 !== count( $export_rows ) ) {
	fwrite( STDERR, "L'export CSV ne retourne pas une ligne pour le produit inventorié." . PHP_EOL );
	exit( 1 );
}
$export_row = $export_rows[0];
if ( 'LC-INV-' . sprintf( '%06d', $inventory_id ) !== $export_row[0] || 'Clôturé' !== $export_row[1] || 'LocalCommerce Inventory Smoke Product' !== $export_row[3] || '6' !== (string) $export_row[4] || '0' !== (string) $export_row[5] || '-6' !== (string) $export_row[6] || '' === $export_row[7] || '' === $export_row[9] || '' === $export_row[11] || 'Rapproché' !== $export_row[12] || (int) $inventory_product_id !== (int) $export_row[13] ) {
	fwrite( STDERR, "L'export CSV ne conserve pas les stocks, l'écart signé ou les dates de rapprochement." . PHP_EOL );
	exit( 1 );
}

$unsafe_inventory_items = get_post_meta( $inventory_id, '_lc_inventory_items', true );
$unsafe_inventory_items[0]['product_name'] = '=HYPERLINK("https://example.test","formule")';
update_post_meta( $inventory_id, '_lc_inventory_items', $unsafe_inventory_items );
$unsafe_export_rows = $export_rows_method->invoke( $inventory_manager, $inventory_id );
if ( is_wp_error( $unsafe_export_rows ) || "'=HYPERLINK" !== substr( $unsafe_export_rows[0][3], 0, 11 ) || '-6' !== (string) $unsafe_export_rows[0][6] ) {
	fwrite( STDERR, "L'export CSV n'a pas neutralisé la formule ou a transformé l'écart négatif en texte." . PHP_EOL );
	exit( 1 );
}


$comparison_stock_in = $stock_manager->apply_stock_operation( $inventory_product_id, 'stock_in', '4', '2', 'Entrée pour comparaison historique' );
if ( is_wp_error( $comparison_stock_in ) || 4 !== (int) get_post_meta( $inventory_product_id, '_lc_stock_quantity', true ) ) {
	fwrite( STDERR, "Impossible de préparer le second relevé historique." . PHP_EOL );
	exit( 1 );
}
$comparison_inventory_id = $inventory_manager->create_inventory( (int) $inventory_category['term_id'] );
if ( is_wp_error( $comparison_inventory_id ) ) {
	fwrite( STDERR, "Impossible de créer le second inventaire de comparaison." . PHP_EOL );
	exit( 1 );
}
$comparison_count = $inventory_manager->save_counted_quantity( $comparison_inventory_id, $inventory_product_id, '6' );
$comparison_finalized = is_wp_error( $comparison_count ) ? $comparison_count : $inventory_manager->finalize_inventory( $comparison_inventory_id );
if ( is_wp_error( $comparison_finalized ) || 6 !== (int) get_post_meta( $inventory_product_id, '_lc_stock_quantity', true ) ) {
	fwrite( STDERR, "Le second inventaire de comparaison ne s'est pas clôturé correctement." . PHP_EOL );
	exit( 1 );
}

$cancel_inventory_id = $inventory_manager->create_inventory( (int) $inventory_category['term_id'] );
if ( is_wp_error( $cancel_inventory_id ) ) {
	fwrite( STDERR, "Impossible de créer le second inventaire de test." . PHP_EOL );
	exit( 1 );
}
$cancel_result = $inventory_manager->cancel_inventory( $cancel_inventory_id );
if ( is_wp_error( $cancel_result ) || true !== $cancel_result || 'cancelled' !== get_post_meta( $cancel_inventory_id, '_lc_inventory_status', true ) ) {
	fwrite( STDERR, "L'annulation d'un inventaire sans ajustement a échoué." . PHP_EOL );
	exit( 1 );
}



$comparison_method = new ReflectionMethod( 'LocalCommerce_Inventory', 'get_inventory_comparison_data' );
$comparison_method->setAccessible( true );
$comparison_products = $comparison_method->invoke( $inventory_manager );
$comparison_product = null;
foreach ( $comparison_products as $candidate ) {
	if ( (int) $candidate['product_id'] === (int) $inventory_product_id ) {
		$comparison_product = $candidate;
		break;
	}
}
if ( ! is_array( $comparison_product ) || 3 !== count( $comparison_product['sessions'] ) ) {
	fwrite( STDERR, "Le comparateur ne regroupe pas les deux sessions du même produit." . PHP_EOL );
	exit( 1 );
}
$first_comparison = $comparison_product['sessions'][0];
$second_comparison = $comparison_product['sessions'][1];
if ( (int) $first_comparison['inventory_id'] !== (int) $inventory_id || 6 !== (int) $first_comparison['system_quantity'] || 0 !== (int) $first_comparison['counted_quantity'] || -6 !== (int) $first_comparison['delta'] || (int) $second_comparison['inventory_id'] !== (int) $comparison_inventory_id || 4 !== (int) $second_comparison['system_quantity'] || 6 !== (int) $second_comparison['counted_quantity'] || 2 !== (int) $second_comparison['delta'] || (int) $comparison_product['sessions'][2]['inventory_id'] !== (int) $cancel_inventory_id || null !== $comparison_product['sessions'][2]['counted_quantity'] || null !== $comparison_product['sessions'][2]['delta'] ) {
	fwrite( STDERR, "Les séries du comparateur ne conservent pas les stocks théoriques, comptés ou écarts signés." . PHP_EOL );
	exit( 1 );
}

$export_ids_method = new ReflectionMethod( 'LocalCommerce_Inventory', 'get_inventory_ids_for_export' );
$export_ids_method->setAccessible( true );
$inventory_created_date = substr( get_post( $inventory_id )->post_date, 0, 10 );
$all_export_ids = $export_ids_method->invoke( $inventory_manager, '', '', 'all' );
$completed_export_ids = $export_ids_method->invoke( $inventory_manager, $inventory_created_date, $inventory_created_date, 'completed' );
$cancelled_export_ids = $export_ids_method->invoke( $inventory_manager, $inventory_created_date, $inventory_created_date, 'cancelled' );
$future_export_date = current_datetime()->modify( '+1 day' )->format( 'Y-m-d' );
$future_export_ids = $export_ids_method->invoke( $inventory_manager, $future_export_date, $future_export_date, 'all' );
if ( is_wp_error( $all_export_ids ) || ! in_array( (int) $inventory_id, $all_export_ids, true ) || ! in_array( (int) $cancel_inventory_id, $all_export_ids, true ) || 3 !== count( $all_export_ids ) ) {
	fwrite( STDERR, "L'export global ne regroupe pas tout l'historique des inventaires." . PHP_EOL );
	exit( 1 );
}
if ( is_wp_error( $completed_export_ids ) || array( (int) $inventory_id, (int) $comparison_inventory_id ) !== $completed_export_ids || is_wp_error( $cancelled_export_ids ) || array( (int) $cancel_inventory_id ) !== $cancelled_export_ids ) {
	fwrite( STDERR, "Les filtres de statut ou les bornes de période de l'export global sont incorrects." . PHP_EOL );
	exit( 1 );
}
if ( is_wp_error( $future_export_ids ) || ! empty( $future_export_ids ) ) {
	fwrite( STDERR, "Le filtre de date de l'export global inclut des inventaires hors période." . PHP_EOL );
	exit( 1 );
}
if ( ! is_wp_error( $export_ids_method->invoke( $inventory_manager, $future_export_date, $inventory_created_date, 'all' ) ) ) {
	fwrite( STDERR, "L'export global accepte une période dont la date de début dépasse la date de fin." . PHP_EOL );
	exit( 1 );
}

$alert_cancel_product_id = wp_insert_post(
	array(
		'post_type'   => 'lc_product',
		'post_status' => 'publish',
		'post_title'  => 'LocalCommerce Inventory Alert Cancellation Product',
	),
	true
);
if ( is_wp_error( $alert_cancel_product_id ) || ! $alert_cancel_product_id ) {
	fwrite( STDERR, "Impossible de créer le produit de test d'annulation d'alerte." . PHP_EOL );
	exit( 1 );
}
wp_set_object_terms( $alert_cancel_product_id, array( (int) $inventory_category['term_id'] ), 'lc_product_category' );
$alert_cancel_opening = $stock_manager->apply_stock_operation( $alert_cancel_product_id, 'enable', '5', '2', 'Stock initial du test d’annulation d’alerte' );
if ( is_wp_error( $alert_cancel_opening ) ) {
	fwrite( STDERR, "Impossible de préparer le produit de test d'annulation d'alerte." . PHP_EOL );
	exit( 1 );
}
$alert_cancel_inventory_id = $inventory_manager->create_inventory( (int) $inventory_category['term_id'] );
if ( is_wp_error( $alert_cancel_inventory_id ) ) {
	fwrite( STDERR, "Impossible de créer l'inventaire de test d'annulation d'alerte." . PHP_EOL );
	exit( 1 );
}
$alert_cancel_count = $inventory_manager->save_counted_quantity( $alert_cancel_inventory_id, $alert_cancel_product_id, '0' );
$cancel_alert_ids = get_posts(
	array(
		'post_type'      => 'lc_stock_alert',
		'post_status'    => 'private',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'meta_query'     => array(
			'relation' => 'AND',
			array( 'key' => '_lc_alert_inventory_id', 'value' => (int) $alert_cancel_inventory_id ),
			array( 'key' => '_lc_alert_product_id', 'value' => (int) $alert_cancel_product_id ),
			array( 'key' => '_lc_alert_status', 'value' => 'active' ),
		),
	)
);
$alert_cancelled = is_wp_error( $alert_cancel_count ) ? $alert_cancel_count : $inventory_manager->cancel_inventory( $alert_cancel_inventory_id );
if ( is_wp_error( $alert_cancelled ) || 1 !== count( $cancel_alert_ids ) || 'cancelled' !== get_post_meta( $cancel_alert_ids[0], '_lc_alert_status', true ) ) {
	fwrite( STDERR, "L'annulation de l'inventaire n'a pas historisé l'annulation de son alerte." . PHP_EOL );
	exit( 1 );
}
$alert_summary = $inventory_manager->get_variance_alert_summary();
if ( 0 !== (int) $alert_summary['active_count'] || 3 !== (int) $alert_summary['history_count'] ) {
	fwrite( STDERR, "L'indicateur d'historique ne compte pas l'alerte annulée." . PHP_EOL );
	exit( 1 );
}


wp_delete_post( $first_alert_ids[0], true );
wp_delete_post( $second_alert_ids[0], true );
wp_delete_post( $cancel_alert_ids[0], true );
wp_delete_post( $alert_cancel_product_id, true );
wp_delete_post( $inventory_id, true );
wp_delete_post( $cancel_inventory_id, true );
wp_delete_post( $alert_cancel_inventory_id, true );
wp_delete_post( $comparison_inventory_id, true );
wp_delete_post( $inventory_product_id, true );
wp_delete_term( (int) $inventory_category['term_id'], 'lc_product_category' );
echo "LocalCommerce inventory smoke test: OK" . PHP_EOL;
