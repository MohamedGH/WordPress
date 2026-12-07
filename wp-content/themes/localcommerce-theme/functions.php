<?php
/**
 * Fonctions du thème LocalCommerce.
 *
 * @package LocalCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Initialise les fonctionnalités du thème.
 *
 * @return void
 */
function localcommerce_theme_setup() {
	load_theme_textdomain( 'localcommerce-theme', get_template_directory() . '/languages' );

	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'custom-logo', array(
		'height'      => 80,
		'width'       => 240,
		'flex-height' => true,
		'flex-width'  => true,
	) );
}
add_action( 'after_setup_theme', 'localcommerce_theme_setup' );

/**
 * Déclare la catégorie des compositions LocalCommerce.
 *
 * @return void
 */
function localcommerce_register_pattern_category() {
	if ( function_exists( 'register_block_pattern_category' ) ) {
		register_block_pattern_category(
			'localcommerce',
			array(
				'label' => __( 'LocalCommerce', 'localcommerce-theme' ),
			)
		);
	}
}
add_action( 'init', 'localcommerce_register_pattern_category' );
