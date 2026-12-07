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

if ( ! $products->have_posts() ) {
	return;
}

?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'localcommerce-featured-products' ) ); ?>>
	<div class="localcommerce-featured-products__grid">
		<?php while ( $products->have_posts() ) : ?>
			<?php
			$products->the_post();
			$product_id = get_the_ID();
			$price_mode = get_post_meta( $product_id, '_lc_product_price_mode', true );
			$price      = (float) get_post_meta( $product_id, '_lc_product_price', true );
			?>
			<article class="localcommerce-product-card">
				<a class="localcommerce-product-card__link" href="<?php echo esc_url( get_permalink( $product_id ) ); ?>">
					<?php if ( has_post_thumbnail( $product_id ) ) : ?>
						<div class="localcommerce-product-card__image">
							<?php echo get_the_post_thumbnail( $product_id, 'medium' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress generates escaped image markup. ?>
						</div>
					<?php endif; ?>
					<h3 class="localcommerce-product-card__title"><?php echo esc_html( get_the_title( $product_id ) ); ?></h3>
				</a>
				<?php if ( $price > 0 && 'hide' !== $price_mode ) : ?>
					<div class="localcommerce-product-card__price"><?php echo esc_html( number_format_i18n( $price, 2 ) ); ?> €</div>
				<?php endif; ?>
				<?php if ( has_excerpt( $product_id ) ) : ?>
					<p class="localcommerce-product-card__excerpt"><?php echo esc_html( get_the_excerpt( $product_id ) ); ?></p>
				<?php endif; ?>
			</article>
		<?php endwhile; ?>
		<?php wp_reset_postdata(); ?>
	</div>
</div>
