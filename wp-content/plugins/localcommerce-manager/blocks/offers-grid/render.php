<?php
/**
 * Rendu public du bloc Offres du commerce.
 *
 * @var array $attributes Attributs du bloc.
 *
 * @package LocalCommerce_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$limit      = isset( $attributes['limit'] ) ? absint( $attributes['limit'] ) : 6;
$limit      = max( 1, min( 12, $limit ) );
$offer_kind = isset( $attributes['offerKind'] ) ? sanitize_key( $attributes['offerKind'] ) : 'all';
$demo_key   = isset( $attributes['demoKey'] ) && is_string( $attributes['demoKey'] ) ? sanitize_key( $attributes['demoKey'] ) : '';

if ( ! in_array( $offer_kind, array( 'all', 'commercial', 'anti_waste' ), true ) ) {
	$offer_kind = 'all';
}

$offer_query = array(
	'post_type'              => 'lc_offer',
	'post_status'            => 'publish',
	'posts_per_page'         => 60,
	'orderby'                => 'date',
	'order'                  => 'DESC',
	'no_found_rows'          => true,
	'update_post_meta_cache' => true,
);
if ( '' !== $demo_key ) {
	$offer_query['meta_query'] = array(
		array(
			'key'     => '_lc_demo_key',
			'value'   => $demo_key,
			'compare' => '=',
		),
	);
}
$offers = get_posts( $offer_query );

$now           = current_datetime()->format( 'Y-m-d\TH:i' );
$visible_offers = array();

foreach ( $offers as $offer ) {
	$kind      = get_post_meta( $offer->ID, '_lc_offer_kind', true );
	$quantity  = absint( get_post_meta( $offer->ID, '_lc_quantity_available', true ) );
	$from      = sanitize_text_field( get_post_meta( $offer->ID, '_lc_available_from', true ) );
	$until     = sanitize_text_field( get_post_meta( $offer->ID, '_lc_available_until', true ) );
	$price     = (float) get_post_meta( $offer->ID, '_lc_price_offer', true );

	if ( 'all' !== $offer_kind && $offer_kind !== $kind ) {
		continue;
	}

	if ( 0 >= $quantity ) {
		continue;
	}

	if ( '' !== $from && $from > $now ) {
		continue;
	}

	if ( '' !== $until && $until < $now ) {
		continue;
	}

	if ( $price < 0 ) {
		continue;
	}

	$visible_offers[] = $offer;

	if ( count( $visible_offers ) >= $limit ) {
		break;
	}
}

if ( empty( $visible_offers ) ) {
	return;
}

?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'localcommerce-offers-grid' ) ); ?>>
	<div class="localcommerce-offers-grid__items">
		<?php foreach ( $visible_offers as $offer ) : ?>
			<?php
			$kind          = get_post_meta( $offer->ID, '_lc_offer_kind', true );
			$original_price = (float) get_post_meta( $offer->ID, '_lc_price_original', true );
			$offer_price    = (float) get_post_meta( $offer->ID, '_lc_price_offer', true );
			$quantity       = absint( get_post_meta( $offer->ID, '_lc_quantity_available', true ) );
			?>
			<article class="localcommerce-offer-card">
				<a class="localcommerce-offer-card__link" href="<?php echo esc_url( get_permalink( $offer ) ); ?>">
					<?php if ( has_post_thumbnail( $offer->ID ) ) : ?>
						<div class="localcommerce-offer-card__image"><?php echo get_the_post_thumbnail( $offer->ID, 'medium' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress generates the escaped image markup. ?></div>
					<?php elseif ( wp_http_validate_url( get_post_meta( $offer->ID, '_lc_demo_image', true ) ) && 'https' === wp_parse_url( get_post_meta( $offer->ID, '_lc_demo_image', true ), PHP_URL_SCHEME ) ) : ?>
						<div class="localcommerce-offer-card__image"><img src="<?php echo esc_url( get_post_meta( $offer->ID, '_lc_demo_image', true ) ); ?>" alt="<?php echo esc_attr( get_post_meta( $offer->ID, '_lc_demo_image_alt', true ) ); ?>" loading="lazy" decoding="async" referrerpolicy="no-referrer"></div>
					<?php endif; ?>
					<?php if ( 'anti_waste' === $kind ) : ?>
						<span class="localcommerce-offer-card__badge"><?php esc_html_e( 'Anti-gaspillage', 'localcommerce-manager' ); ?></span>
					<?php else : ?>
						<span class="localcommerce-offer-card__badge"><?php esc_html_e( 'Promotion', 'localcommerce-manager' ); ?></span>
					<?php endif; ?>
					<h3 class="localcommerce-offer-card__title"><?php echo esc_html( get_the_title( $offer ) ); ?></h3>
				</a>
				<div class="localcommerce-offer-card__prices">
					<?php if ( $original_price > 0 && $original_price > $offer_price ) : ?>
						<del><?php echo esc_html( number_format_i18n( $original_price, 2 ) ); ?> €</del>
					<?php endif; ?>
					<strong><?php echo esc_html( number_format_i18n( $offer_price, 2 ) ); ?> €</strong>
				</div>
				<p class="localcommerce-offer-card__availability">
					<?php
					echo esc_html(
						sprintf(
							_n( '%s disponible', '%s disponibles', $quantity, 'localcommerce-manager' ),
							number_format_i18n( $quantity )
						)
					);
					?>
				</p>
				<?php if ( has_excerpt( $offer ) ) : ?>
					<p><?php echo esc_html( get_the_excerpt( $offer ) ); ?></p>
				<?php endif; ?>
			</article>
		<?php endforeach; ?>
	</div>
</div>
