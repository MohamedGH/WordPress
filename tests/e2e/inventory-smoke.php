<?php
/**
 * Tests fonctionnels du module d'inventaires physiques dans WordPress.
 */

wp_set_current_user( 1 );

$inventory_manager = LocalCommerce_Inventory::instance();
$stock_manager     = LocalCommerce_Stock::instance();
if ( ! post_type_exists( 'lc_inventory' ) || ! has_action( 'admin_post_lc_create_inventory', array( $inventory_manager, 'handle_create' ) ) || ! has_action( 'admin_post_lc_finalize_inventory', array( $inventory_manager, 'handle_finalize' ) ) ) {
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

$count_saved = $inventory_manager->save_counted_quantity( $inventory_id, $inventory_product_id, '8' );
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
if ( is_wp_error( $refreshed_quantity ) || 6 !== (int) $refreshed_quantity || 6 !== (int) $inventory_items[0]['system_quantity'] || null !== $inventory_items[0]['counted_quantity'] ) {
	fwrite( STDERR, "L'actualisation d'une ligne en conflit n'impose pas un nouveau comptage." . PHP_EOL );
	exit( 1 );
}

$zero_count = $inventory_manager->save_counted_quantity( $inventory_id, $inventory_product_id, '0' );
if ( is_wp_error( $zero_count ) || 0 !== (int) $zero_count['counted_quantity'] ) {
	fwrite( STDERR, "Un comptage physique égal à zéro doit être accepté." . PHP_EOL );
	exit( 1 );
}
$inventory_finalized = $inventory_manager->finalize_inventory( $inventory_id );
$inventory_items     = get_post_meta( $inventory_id, '_lc_inventory_items', true );
if ( is_wp_error( $inventory_finalized ) || 'completed' !== get_post_meta( $inventory_id, '_lc_inventory_status', true ) || 0 !== (int) get_post_meta( $inventory_product_id, '_lc_stock_quantity', true ) || empty( $inventory_items[0]['applied'] ) || -6 !== (int) $inventory_items[0]['delta'] ) {
	fwrite( STDERR, "La clôture n'a pas appliqué le bon écart au journal de stock." . PHP_EOL );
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
if ( 'LC-INV-' . sprintf( '%06d', $inventory_id ) !== $export_row[0] || 'Clôturé' !== $export_row[1] || 'LocalCommerce Inventory Smoke Product' !== $export_row[3] || '6' !== (string) $export_row[4] || '0' !== (string) $export_row[5] || '-6' !== (string) $export_row[6] || '' === $export_row[7] || '' === $export_row[9] || '' === $export_row[11] || 'Rapproché' !== $export_row[12] ) {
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

wp_delete_post( $inventory_id, true );
wp_delete_post( $cancel_inventory_id, true );
wp_delete_post( $inventory_product_id, true );
wp_delete_term( (int) $inventory_category['term_id'], 'lc_product_category' );
echo "LocalCommerce inventory smoke test: OK" . PHP_EOL;
