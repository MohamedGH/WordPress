<?php
/**
 * Bloc de présentation du prix et des caractéristiques d'un produit.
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

echo '<div ' . get_block_wrapper_attributes( array( 'class' => 'localcommerce-product-overview' ) ) . '>';
echo LocalCommerce_Manager::instance()->get_product_details_markup( $product_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The product markup helper escapes every dynamic value.
echo '</div>';
