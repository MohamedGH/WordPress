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
$limit = max( 1, min( 12, $limit ) );

if ( ! function_exists( 'wc_get_products' ) ) {
	return;
}

$products = wc_get_products(
	array(
		'status'  => 'publish',
		'limit'   => $limit,
		'orderby' => 'date',
		'order'   => 'DESC',
	)
);

if ( empty( $products ) ) {
	return;
}

?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'localcommerce-featured-products' ) ); ?>>
	<div class="localcommerce-featured-products__grid">
		<?php foreach ( $products as $product ) : ?>
			<?php
			if ( ! $product instanceof WC_Product ) {
				continue;
			}
			?>
			<article class="localcommerce-product-card">
				<a class="localcommerce-product-card__link" href="<?php echo esc_url( $product->get_permalink() ); ?>">
					<?php echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail' ) ); ?>
					<h3 class="localcommerce-product-card__title"><?php echo esc_html( $product->get_name() ); ?></h3>
				</a>
				<?php if ( $product->get_price_html() ) : ?>
					<div class="localcommerce-product-card__price"><?php echo wp_kses_post( $product->get_price_html() ); ?></div>
				<?php endif; ?>
			</article>
		<?php endforeach; ?>
	</div>
</div>
