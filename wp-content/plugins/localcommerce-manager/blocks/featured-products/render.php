<?php
/**
 * Rendu public du bloc Produits du commerce.
 *
 * @var array    $attributes Attributs du bloc.
 * @var string   $content    Contenu sauvegardé.
 * @var WP_Block $block      Instance du bloc.
 *
 * @package LocalCommerce_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$limit = isset( $attributes['limit'] ) ? absint( $attributes['limit'] ) : 6;
$limit = max( 1, min( 24, $limit ) );

$products = new WP_Query(
	array(
		'post_type'              => 'lc_product',
		'post_status'            => 'publish',
		'posts_per_page'         => $limit,
		'orderby'                => 'date',
		'order'                  => 'DESC',
		'no_found_rows'          => true,
		'ignore_sticky_posts'    => true,
		'update_post_meta_cache' => true,
	)
);

?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'localcommerce-featured-products' ) ); ?>>
	<?php if ( ! $products->have_posts() ) : ?>
		<div class="localcommerce-featured-products__empty">
			<span class="localcommerce-featured-products__empty-mark" aria-hidden="true">✦</span>
			<p class="localcommerce-featured-products__empty-title"><?php esc_html_e( 'Notre sélection arrive bientôt', 'localcommerce-manager' ); ?></p>
			<p class="localcommerce-featured-products__empty-text"><?php esc_html_e( 'Les produits disponibles dans notre catalogue apparaîtront ici.', 'localcommerce-manager' ); ?></p>
		</div>
	<?php else : ?>
		<div class="localcommerce-featured-products__grid">
			<?php while ( $products->have_posts() ) : ?>
				<?php
				$products->the_post();
				$product_id = get_the_ID();
				$price_mode = get_post_meta( $product_id, '_lc_product_price_mode', true );
				$price      = (float) get_post_meta( $product_id, '_lc_product_price', true );
				$title      = get_the_title( $product_id );
				$excerpt    = wp_strip_all_tags( get_the_excerpt( $product_id ) );
				?>
				<article class="localcommerce-product-card">
					<a
						class="localcommerce-product-card__link"
						href="<?php echo esc_url( get_permalink( $product_id ) ); ?>"
						aria-label="<?php echo esc_attr( sprintf( __( 'Découvrir %s', 'localcommerce-manager' ), $title ) ); ?>"
					>
						<div class="localcommerce-product-card__image">
							<?php if ( has_post_thumbnail( $product_id ) ) : ?>
								<?php echo get_the_post_thumbnail( $product_id, 'large', array( 'loading' => 'lazy', 'decoding' => 'async' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress generates escaped image markup. ?>
							<?php else : ?>
								<span class="localcommerce-product-card__image-placeholder">
									<span class="localcommerce-product-card__image-placeholder-mark" aria-hidden="true">✦</span>
									<span><?php esc_html_e( 'Photo à venir', 'localcommerce-manager' ); ?></span>
								</span>
							<?php endif; ?>
						</div>

						<div class="localcommerce-product-card__content">
							<h3 class="localcommerce-product-card__title"><?php echo esc_html( $title ); ?></h3>

							<?php if ( $price > 0 && 'hide' !== $price_mode ) : ?>
								<p class="localcommerce-product-card__price"><?php echo esc_html( number_format_i18n( $price, 2 ) ); ?>&nbsp;€</p>
							<?php endif; ?>

							<?php if ( '' !== $excerpt ) : ?>
								<p class="localcommerce-product-card__excerpt"><?php echo esc_html( $excerpt ); ?></p>
							<?php endif; ?>

							<span class="localcommerce-product-card__action">
								<?php esc_html_e( 'Voir le produit', 'localcommerce-manager' ); ?>
								<span aria-hidden="true">→</span>
							</span>
						</div>
					</a>
				</article>
			<?php endwhile; ?>
			<?php wp_reset_postdata(); ?>
		</div>
	<?php endif; ?>
</div>
