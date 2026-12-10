// Exécuté par WP-CLI dans la base WordPress temporaire de la CI.
wp_set_current_user( 1 );

$old_product = get_page_by_path( 'localcommerce-e2e-product', OBJECT, 'lc_product' );
if ( $old_product ) {
	wp_delete_post( $old_product->ID, true );
}
$old_contact_page = get_page_by_path( 'lc-e2e-contact', OBJECT, 'page' );
if ( $old_contact_page ) {
	wp_delete_post( $old_contact_page->ID, true );
}

$product_id = wp_insert_post(
	array(
		'post_type'    => 'lc_product',
		'post_status'  => 'publish',
		'post_title'   => 'Produit E2E LocalCommerce',
		'post_name'    => 'localcommerce-e2e-product',
		'post_content' => 'Produit de démonstration automatisée.',
		'post_author'  => 1,
	),
	true
);
if ( is_wp_error( $product_id ) ) {
	throw new RuntimeException( 'Création du produit E2E impossible : ' . $product_id->get_error_message() );
}
update_post_meta( $product_id, '_lc_product_price', 3.50 );
update_post_meta( $product_id, '_lc_product_price_mode', 'fixed' );
update_post_meta( $product_id, '_lc_attr_origin', 'Test automatisé' );

$stock_manager = LocalCommerce_Stock::instance();
$opening = $stock_manager->apply_stock_operation( $product_id, 'enable', '5', '2', 'Stock initial E2E' );
if ( is_wp_error( $opening ) ) {
	throw new RuntimeException( 'Initialisation du stock E2E impossible : ' . $opening->get_error_message() );
}

$inquiry_id = wp_insert_post(
	array(
		'post_type'    => 'lc_inquiry',
		'post_status'  => 'private',
		'post_title'   => 'LocalCommerce E2E seeded request',
		'post_content' => 'Demande de départ pour les tests navigateur.',
		'post_author'  => 0,
	),
	true
);
if ( is_wp_error( $inquiry_id ) ) {
	throw new RuntimeException( 'Création de la demande E2E impossible : ' . $inquiry_id->get_error_message() );
}
update_post_meta( $inquiry_id, '_lc_inquiry_name', 'Demande de préparation E2E' );
update_post_meta( $inquiry_id, '_lc_inquiry_email', 'seeded-request@example.test' );
update_post_meta( $inquiry_id, '_lc_inquiry_subject', 'Demande de départ' );
update_post_meta( $inquiry_id, '_lc_inquiry_status', 'new' );

$contact_page_id = wp_insert_post(
	array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => 'Contact E2E LocalCommerce',
		'post_name'    => 'lc-e2e-contact',
		'post_content' => '<!-- wp:localcommerce/contact-form /-->',
		'post_author'  => 1,
	),
	true
);
if ( is_wp_error( $contact_page_id ) ) {
	throw new RuntimeException( 'Création de la page contact E2E impossible : ' . $contact_page_id->get_error_message() );
}

$profile = get_option( 'localcommerce_business_profile', array() );
$profile = is_array( $profile ) ? $profile : array();
$profile['name']  = 'LocalCommerce QA';
$profile['email'] = 'localcommerce-e2e@example.test';
update_option( 'localcommerce_business_profile', $profile, false );

echo wp_json_encode(
	array(
		'product_id'      => (int) $product_id,
		'inquiry_id'      => (int) $inquiry_id,
		'contact_page_id' => (int) $contact_page_id,
	)
);
