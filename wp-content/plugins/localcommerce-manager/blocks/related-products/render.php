<?php
/**
 * Produits similaires au produit LocalCommerce consulté.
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

$term_ids = wp_get_object_terms( $product_id, 'lc_product_category', array( 'fields' => 'ids' ) );
$term_ids = is_wp_error( $term_ids ) ? array() : array_map( 'absint', $term_ids );

$query_args = array(
	'post_type'              => 'lc_product',
	'post_status'            => 'publish',
	'posts_per_page'         => 3,
	'post__not_in'           => array( absint( $product_id ) ),
	'orderby'                => 'date',
	'order'                  => 'DESC',
	'no_found_rows'          => true,
	'ignore_sticky_posts'    => true,
	'update_post_meta_cache' => true,
);

if ( ! empty( $term_ids ) ) {
	$query_args['tax_query'] = array(
		array(
			'taxonomy' => 'lc_product_category',
			'field'    => 'term_id',
			'terms'    => $term_ids,
		),
	);
}

$related_products = new WP_Query( $query_args );
if ( ! $related_products->have_posts() ) {
	return;
}

?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'localcommerce-related-products' ) ); ?> aria-labelledby="localcommerce-related-products-title">
	<div class="localcommerce-related-products__heading">
		<p class="localcommerce-related-products__eyebrow"><?php esc_html_e( 'À découvrir également', 'localcommerce-manager' ); ?></p>
		<h2 id="localcommerce-related-products-title"><?php esc_html_e( 'Vous aimerez aussi', 'localcommerce-manager' ); ?></h2>
	</div>
	<div class="localcommerce-related-products__grid">
		<?php while ( $related_products->have_posts() ) : ?>
			<?php
			$related_products->the_post();
			$related_id = get_the_ID();
			$price_mode = get_post_meta( $related_id, '_lc_product_price_mode', true );
			$price      = max( 0, (float) get_post_meta( $related_id, '_lc_product_price', true ) );
			$price_unit = get_post_meta( $related_id, '_lc_product_price_unit', true );
			$unit_labels = array(
				'unit'    => __( 'à la pièce', 'localcommerce-manager' ),
				'kg'      => __( 'au kg', 'localcommerce-manager' ),
				'100g'    => __( 'aux 100 g', 'localcommerce-manager' ),
				'l'       => __( 'au litre', 'localcommerce-manager' ),
				'm'       => __( 'au mètre', 'localcommerce-manager' ),
				'hour'    => __( 'à l’heure', 'localcommerce-manager' ),
				'package' => __( 'au forfait', 'localcommerce-manager' ),
			);
			$unit_label = isset( $unit_labels[ $price_unit ] ) ? $unit_labels[ $price_unit ] : $unit_labels['unit'];
			?>
			<article class="localcommerce-related-card">
				<a class="localcommerce-related-card__link" href="<?php echo esc_url( get_permalink( $related_id ) ); ?>">
					<div class="localcommerce-related-card__image">
						<?php if ( has_post_thumbnail( $related_id ) ) : ?>
							<?php echo get_the_post_thumbnail( $related_id, 'medium_large', array( 'loading' => 'lazy', 'decoding' => 'async' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress generates escaped image markup. ?>
						<?php elseif ( wp_http_validate_url( get_post_meta( $related_id, '_lc_demo_image', true ) ) && 'https' === wp_parse_url( get_post_meta( $related_id, '_lc_demo_image', true ), PHP_URL_SCHEME ) ) : ?>
							<img src="<?php echo esc_url( get_post_meta( $related_id, '_lc_demo_image', true ) ); ?>" alt="<?php echo esc_attr( get_post_meta( $related_id, '_lc_demo_image_alt', true ) ); ?>" loading="lazy" decoding="async" referrerpolicy="no-referrer">
						<?php else : ?>
							<span class="localcommerce-related-card__placeholder" aria-hidden="true">✦</span>
						<?php endif; ?>
					</div>
					<div class="localcommerce-related-card__content">
						<h3><?php echo esc_html( get_the_title( $related_id ) ); ?></h3>
						<?php if ( $price > 0 && 'hide' !== $price_mode ) : ?>
							<p class="localcommerce-related-card__price"><?php echo esc_html( number_format_i18n( $price, 2 ) ); ?>&nbsp;€ <span><?php echo esc_html( $unit_label ); ?></span></p>
						<?php else : ?>
							<p class="localcommerce-related-card__price localcommerce-related-card__price--request"><?php esc_html_e( 'Prix sur demande', 'localcommerce-manager' ); ?></p>
						<?php endif; ?>
						<span class="localcommerce-related-card__action"><?php esc_html_e( 'Découvrir', 'localcommerce-manager' ); ?> <span aria-hidden="true">→</span></span>
					</div>
				</a>
			</article>
		<?php endwhile; ?>
	</div>
</section>
<?php
wp_reset_postdata();
