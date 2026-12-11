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
 * Charge la feuille de style publique du thème bloc.
 *
 * Le fichier style.css contient les styles du catalogue et des blocs LocalCommerce.
 * Le versionnement par date de modification évite de conserver un ancien CSS en cache.
 *
 * @return void
 */
function localcommerce_theme_enqueue_styles() {
	$style_path = get_stylesheet_directory() . '/style.css';
	$version    = file_exists( $style_path ) ? (string) filemtime( $style_path ) : wp_get_theme()->get( 'Version' );

	wp_enqueue_style(
		'localcommerce-theme-style',
		get_stylesheet_uri(),
		array(),
		$version
	);
}
add_action( 'wp_enqueue_scripts', 'localcommerce_theme_enqueue_styles' );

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


/**
 * Affiche des métadonnées SEO de base et les données structurées du commerce.
 *
 * Les plugins SEO spécialisés restent prioritaires pour éviter les doublons.
 *
 * @return void
 */
function localcommerce_theme_render_seo_metadata() {
	if ( is_admin() || is_feed() ) {
		return;
	}

	$profile = get_option( 'localcommerce_business_profile', array() );
	$profile = is_array( $profile ) ? $profile : array();

	$business_name = isset( $profile['name'] ) && is_string( $profile['name'] )
		? sanitize_text_field( $profile['name'] )
		: '';
	$description = '';

	if ( is_singular() ) {
		$queried_post = get_queried_object();
		if ( $queried_post instanceof WP_Post && has_excerpt( $queried_post ) ) {
			$description = get_the_excerpt( $queried_post );
		}
	}

	if ( '' === trim( $description ) && isset( $profile['description'] ) && is_string( $profile['description'] ) ) {
		$description = $profile['description'];
	}

	if ( '' === trim( $description ) ) {
		$description = get_bloginfo( 'description' );
	}

	$description = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $description ) ) );
	$description = wp_html_excerpt( $description, 160, '…' );
	$title       = wp_get_document_title();
	$canonical   = is_singular() ? get_permalink() : home_url( '/' );
	$canonical   = $canonical ? $canonical : home_url( '/' );

	$featured_image = '';
	if ( is_singular() && has_post_thumbnail( get_queried_object_id() ) ) {
		$featured_image = get_the_post_thumbnail_url( get_queried_object_id(), 'full' );
	}

	if ( '' === $featured_image ) {
		$logo_id = absint( get_theme_mod( 'custom_logo' ) );
		if ( $logo_id ) {
			$featured_image = wp_get_attachment_image_url( $logo_id, 'full' );
		}
	}

	$seo_plugin_active = defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' );

	if ( ! $seo_plugin_active ) {
		if ( '' !== $description ) {
			echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
		}

		echo '<meta property="og:type" content="' . esc_attr( is_singular( 'post' ) ? 'article' : 'website' ) . '">' . "\n";
		echo '<meta property="og:site_name" content="' . esc_attr( $business_name ? $business_name : get_bloginfo( 'name' ) ) . '">' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
		if ( '' !== $description ) {
			echo '<meta property="og:description" content="' . esc_attr( $description ) . '">' . "\n";
		}
		echo '<meta property="og:url" content="' . esc_url( $canonical ) . '">' . "\n";

		if ( $featured_image ) {
			echo '<meta property="og:image" content="' . esc_url( $featured_image ) . '">' . "\n";
			echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
		} else {
			echo '<meta name="twitter:card" content="summary">' . "\n";
		}
		echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '">' . "\n";
		if ( '' !== $description ) {
			echo '<meta name="twitter:description" content="' . esc_attr( $description ) . '">' . "\n";
		}
	}

	// Do not duplicate organization markup emitted by a dedicated SEO plugin.
	if ( $seo_plugin_active || '' === $business_name ) {
		return;
	}

	$business_schema = array(
		'@context' => 'https://schema.org',
		'@type'    => 'LocalBusiness',
		'@id'      => home_url( '/' ) . '#local-business',
		'name'     => $business_name,
		'url'      => home_url( '/' ),
	);

	if ( '' !== $description ) {
		$business_schema['description'] = $description;
	}

	if ( ! empty( $profile['phone'] ) && is_string( $profile['phone'] ) ) {
		$business_schema['telephone'] = sanitize_text_field( $profile['phone'] );
	}

	if ( ! empty( $profile['email'] ) && is_string( $profile['email'] ) && is_email( $profile['email'] ) ) {
		$business_schema['email'] = sanitize_email( $profile['email'] );
	}

	if ( ! empty( $profile['address'] ) && is_string( $profile['address'] ) ) {
		$business_schema['address'] = array(
			'@type'         => 'PostalAddress',
			'streetAddress' => sanitize_textarea_field( str_replace( array( "\r\n", "\n" ), ', ', $profile['address'] ) ),
		);
	}

	$same_as = array();
	foreach ( array( 'facebook_url', 'instagram_url', 'tiktok_url', 'google_business_url' ) as $social_key ) {
		if ( ! empty( $profile[ $social_key ] ) && is_string( $profile[ $social_key ] ) && wp_http_validate_url( $profile[ $social_key ] ) ) {
			$same_as[] = esc_url_raw( $profile[ $social_key ] );
		}
	}

	if ( $same_as ) {
		$business_schema['sameAs'] = array_values( array_unique( $same_as ) );
	}

	if ( $featured_image ) {
		$business_schema['image'] = esc_url_raw( $featured_image );
	}

	echo '<script type="application/ld+json">' . wp_json_encode(
		$business_schema,
		JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
	) . '</script>' . "\n";
}
add_action( 'wp_head', 'localcommerce_theme_render_seo_metadata', 2 );
