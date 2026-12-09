<?php
/**
 * Galerie photos publique d'un produit LocalCommerce.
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

$image_ids = get_post_meta( $product_id, '_lc_product_gallery', true );
$image_ids = is_array( $image_ids ) ? array_map( 'absint', $image_ids ) : array();
$featured_id = absint( get_post_thumbnail_id( $product_id ) );
if ( $featured_id ) {
	array_unshift( $image_ids, $featured_id );
}
$image_ids = array_slice( array_values( array_unique( array_filter( $image_ids ) ) ), 0, 12 );

$images = array();
foreach ( $image_ids as $image_id ) {
	if ( ! wp_attachment_is_image( $image_id ) ) {
		continue;
	}
	$full_url = wp_get_attachment_image_url( $image_id, 'full' );
	if ( ! $full_url ) {
		continue;
	}
	$images[] = array(
		'id'       => $image_id,
		'url'      => $full_url,
		'alt'      => get_post_meta( $image_id, '_wp_attachment_image_alt', true ),
		'caption'  => wp_get_attachment_caption( $image_id ),
	);
}

$demo_image = get_post_meta( $product_id, '_lc_demo_image', true );
if (
	empty( $images )
	&& is_string( $demo_image )
	&& wp_http_validate_url( $demo_image )
	&& 'https' === wp_parse_url( $demo_image, PHP_URL_SCHEME )
) {
	$images[] = array(
		'id'      => 0,
		'url'     => esc_url_raw( $demo_image ),
		'alt'     => sanitize_text_field( get_post_meta( $product_id, '_lc_demo_image_alt', true ) ),
		'caption' => __( 'Photo illustrative de démonstration', 'localcommerce-manager' ),
	);
}

$gallery_label = sprintf(
	/* translators: %s: product name. */
	__( 'Photos de %s', 'localcommerce-manager' ),
	get_the_title( $product_id )
);

if ( empty( $images ) ) :
	?>
	<div <?php echo get_block_wrapper_attributes( array( 'class' => 'localcommerce-product-gallery localcommerce-product-gallery--empty' ) ); ?>>
		<div class="localcommerce-product-gallery__placeholder">
			<span class="localcommerce-product-gallery__placeholder-icon" aria-hidden="true">✦</span>
			<p><?php esc_html_e( 'Les photos de ce produit seront bientôt disponibles.', 'localcommerce-manager' ); ?></p>
		</div>
	</div>
	<?php
	return;
endif;

wp_enqueue_script( 'localcommerce-product-gallery-viewer' );
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'localcommerce-product-gallery' ) ); ?> aria-label="<?php echo esc_attr( $gallery_label ); ?>">
	<div class="localcommerce-product-gallery__grid<?php echo 1 === count( $images ) ? ' localcommerce-product-gallery__grid--single' : ''; ?>">
		<?php foreach ( $images as $index => $image ) : ?>
			<figure class="localcommerce-product-gallery__item<?php echo 0 === $index ? ' localcommerce-product-gallery__item--primary' : ''; ?>">
				<a
					class="localcommerce-product-gallery__link"
					href="<?php echo esc_url( $image['url'] ); ?>"
					data-lc-gallery-image
					aria-label="<?php echo esc_attr( sprintf( __( 'Agrandir la photo %1$d sur %2$d', 'localcommerce-manager' ), $index + 1, count( $images ) ) ); ?>"
				>
					<?php if ( $image['id'] ) : ?>
						<?php
						echo wp_get_attachment_image(
							$image['id'],
							0 === $index ? 'large' : 'medium_large',
							false,
							array(
								'class'    => 'localcommerce-product-gallery__image',
								'alt'      => $image['alt'],
								'loading'  => 0 === $index ? 'eager' : 'lazy',
								'decoding' => 'async',
							)
						); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress generates escaped attachment image markup.
						?>
					<?php else : ?>
						<img class="localcommerce-product-gallery__image" src="<?php echo esc_url( $image['url'] ); ?>" alt="<?php echo esc_attr( $image['alt'] ); ?>" loading="<?php echo 0 === $index ? 'eager' : 'lazy'; ?>" decoding="async" referrerpolicy="no-referrer">
					<?php endif; ?>
					<span class="localcommerce-product-gallery__zoom" aria-hidden="true">⌕</span>
				</a>
				<?php if ( '' !== $image['caption'] ) : ?>
					<figcaption class="localcommerce-product-gallery__caption"><?php echo esc_html( $image['caption'] ); ?></figcaption>
				<?php endif; ?>
			</figure>
		<?php endforeach; ?>
	</div>
	<?php if ( count( $images ) > 1 ) : ?>
		<p class="localcommerce-product-gallery__hint">
			<?php
			echo esc_html(
				sprintf(
					_n( '%s photo · Sélectionnez une image pour l’agrandir.', '%s photos · Sélectionnez une image pour l’agrandir.', count( $images ), 'localcommerce-manager' ),
					number_format_i18n( count( $images ) )
				)
			);
			?>
		</p>
	<?php endif; ?>
</section>
