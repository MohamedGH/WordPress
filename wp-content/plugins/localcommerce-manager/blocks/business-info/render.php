<?php
/**
 * Rendu public du bloc Informations du commerce.
 *
 * @var array $attributes Attributs du bloc.
 *
 * @package LocalCommerce_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$profile = wp_parse_args(
	get_option( 'localcommerce_business_profile', array() ),
	array(
		'name'     => '',
		'phone'    => '',
		'email'    => '',
		'address'  => '',
		'whatsapp' => '',
		'hours'             => '',
		'description'      => '',
		'facebook_url'     => '',
		'instagram_url'    => '',
		'tiktok_url'       => '',
		'google_business_url' => '',
	)
);

$items = array();

if ( ! empty( $attributes['showPhone'] ) && '' !== $profile['phone'] ) {
	$phone_uri = preg_replace( '/[^0-9+]/', '', $profile['phone'] );
	$items[]   = sprintf(
		'<li class="localcommerce-business-info__item"><span class="localcommerce-business-info__label">%1$s</span> <a href="tel:%2$s">%3$s</a></li>',
		esc_html__( 'Téléphone', 'localcommerce-manager' ),
		esc_attr( $phone_uri ),
		esc_html( $profile['phone'] )
	);
}

if ( ! empty( $attributes['showEmail'] ) && is_email( $profile['email'] ) ) {
	$items[] = sprintf(
		'<li class="localcommerce-business-info__item"><span class="localcommerce-business-info__label">%1$s</span> <a href="mailto:%2$s">%2$s</a></li>',
		esc_html__( 'E-mail', 'localcommerce-manager' ),
		esc_attr( $profile['email'] )
	);
}

if ( ! empty( $attributes['showAddress'] ) && '' !== $profile['address'] ) {
	$items[] = sprintf(
		'<li class="localcommerce-business-info__item"><span class="localcommerce-business-info__label">%1$s</span> <span>%2$s</span></li>',
		esc_html__( 'Adresse', 'localcommerce-manager' ),
		nl2br( esc_html( $profile['address'] ) )
	);
}

if ( ! empty( $attributes['showHours'] ) && '' !== $profile['hours'] ) {
	$items[] = sprintf(
		'<li class="localcommerce-business-info__item"><span class="localcommerce-business-info__label">%1$s</span> <span>%2$s</span></li>',
		esc_html__( 'Horaires', 'localcommerce-manager' ),
		nl2br( esc_html( $profile['hours'] ) )
	);
}

if ( ! empty( $attributes['showWhatsapp'] ) && '' !== $profile['whatsapp'] ) {
	$whatsapp_number = preg_replace( '/[^0-9]/', '', $profile['whatsapp'] );

	if ( '' !== $whatsapp_number ) {
		$items[] = sprintf(
			'<li class="localcommerce-business-info__item"><a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a></li>',
			esc_url( 'https://wa.me/' . $whatsapp_number ),
			esc_html__( 'Contacter sur WhatsApp', 'localcommerce-manager' )
		);
	}
}


$social_links = array(
	'Facebook' => $profile['facebook_url'],
	'Instagram' => $profile['instagram_url'],
	'TikTok' => $profile['tiktok_url'],
	'Google Business Profile' => $profile['google_business_url'],
);

foreach ( $social_links as $social_label => $social_url ) {
	if ( is_string( $social_url ) && '' !== $social_url && wp_http_validate_url( $social_url ) ) {
		$items[] = sprintf(
			'<li class="localcommerce-business-info__item localcommerce-business-info__social"><a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a></li>',
			esc_url( $social_url ),
			esc_html( $social_label )
		);
	}
}

if ( empty( $items ) && empty( $profile['description'] ) ) {
	return;
}

?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'localcommerce-business-info' ) ); ?>>
	<?php if ( '' !== $profile['name'] ) : ?>
		<h2 class="localcommerce-business-info__title"><?php echo esc_html( $profile['name'] ); ?></h2>
	<?php endif; ?>
	<?php if ( ! empty( $profile['description'] ) ) : ?>
		<p class="localcommerce-business-info__description"><?php echo esc_html( $profile['description'] ); ?></p>
	<?php endif; ?>
	<?php if ( ! empty( $items ) ) : ?>
	<ul class="localcommerce-business-info__list">
		<?php echo implode( "\n", $items ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each list item is escaped when built above. ?>
	</ul>
	<?php endif; ?>
</section>
