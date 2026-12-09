<?php
/**
 * Appel à l'action de contact contextualisé au produit consulté.
 *
 * @var array $attributes Attributs du bloc.
 * @package LocalCommerce_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$product_id = get_queried_object_id();
if ( ! $product_id || 'lc_product' !== get_post_type( $product_id ) ) {
	$product_id = get_the_ID();
}
if ( ! $product_id || 'lc_product' !== get_post_type( $product_id ) ) {
	return;
}

$product_title = get_the_title( $product_id );
$profile = wp_parse_args(
	get_option( 'localcommerce_business_profile', array() ),
	array(
		'name'     => '',
		'phone'    => '',
		'email'    => '',
		'whatsapp' => '',
	)
);
$business_name = is_string( $profile['name'] ) && '' !== $profile['name']
	? sanitize_text_field( $profile['name'] )
	: get_bloginfo( 'name' );

$contact_page = get_page_by_path( 'contact', OBJECT, 'page' );
$contact_url = $contact_page && 'publish' === $contact_page->post_status
	? get_permalink( $contact_page )
	: '';
if ( $contact_url ) {
	$contact_url = add_query_arg( 'lc_product', $product_id, $contact_url );
}

$phone = is_string( $profile['phone'] ) ? trim( $profile['phone'] ) : '';
$phone_uri = preg_replace( '/[^0-9+]/', '', $phone );
$email = is_string( $profile['email'] ) && is_email( $profile['email'] ) ? $profile['email'] : '';
$whatsapp_number = is_string( $profile['whatsapp'] ) ? preg_replace( '/[^0-9]/', '', $profile['whatsapp'] ) : '';
$whatsapp_url = '';
if ( '' !== $whatsapp_number ) {
	$whatsapp_message = sprintf( __( 'Bonjour, je souhaite obtenir des informations sur : %s', 'localcommerce-manager' ), $product_title );
	$whatsapp_url = 'https://wa.me/' . $whatsapp_number . '?text=' . rawurlencode( $whatsapp_message );
}

?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'localcommerce-product-contact' ) ); ?> aria-labelledby="localcommerce-product-contact-title">
	<div class="localcommerce-product-contact__copy">
		<p class="localcommerce-product-contact__eyebrow"><?php esc_html_e( 'Un renseignement ?', 'localcommerce-manager' ); ?></p>
		<h2 id="localcommerce-product-contact-title"><?php esc_html_e( 'Parlons de ce produit', 'localcommerce-manager' ); ?></h2>
		<p>
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: product title, 2: business name. */
					__( 'Une question sur « %1$s » ? L’équipe de %2$s est à votre écoute.', 'localcommerce-manager' ),
					$product_title,
					$business_name
				)
			);
			?>
		</p>
	</div>
	<div class="localcommerce-product-contact__actions">
		<?php if ( $contact_url ) : ?>
			<a class="localcommerce-product-contact__button localcommerce-product-contact__button--primary" href="<?php echo esc_url( $contact_url ); ?>">
				<?php esc_html_e( 'Poser une question', 'localcommerce-manager' ); ?>
				<span aria-hidden="true">→</span>
			</a>
		<?php endif; ?>
		<?php if ( '' !== $phone_uri ) : ?>
			<a class="localcommerce-product-contact__button" href="<?php echo esc_url( 'tel:' . $phone_uri ); ?>">
				<?php esc_html_e( 'Appeler', 'localcommerce-manager' ); ?>
			</a>
		<?php endif; ?>
		<?php if ( '' !== $email ) : ?>
			<a class="localcommerce-product-contact__button" href="<?php echo esc_url( 'mailto:' . $email . '?subject=' . rawurlencode( sprintf( __( 'Question à propos de : %s', 'localcommerce-manager' ), $product_title ) ) ); ?>">
				<?php esc_html_e( 'Envoyer un e-mail', 'localcommerce-manager' ); ?>
			</a>
		<?php endif; ?>
		<?php if ( '' !== $whatsapp_url ) : ?>
			<a class="localcommerce-product-contact__button" href="<?php echo esc_url( $whatsapp_url ); ?>" target="_blank" rel="noopener noreferrer">
				<?php esc_html_e( 'WhatsApp', 'localcommerce-manager' ); ?>
				<span class="screen-reader-text"><?php esc_html_e( '(ouvre un nouvel onglet)', 'localcommerce-manager' ); ?></span>
			</a>
		<?php endif; ?>
	</div>
</section>
