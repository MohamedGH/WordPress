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

$limit       = isset( $attributes['limit'] ) ? absint( $attributes['limit'] ) : 12;
$limit       = max( 1, min( 48, $limit ) );
$columns     = isset( $attributes['columns'] ) ? absint( $attributes['columns'] ) : 3;
$columns     = max( 2, min( 4, $columns ) );
$show_search = ! isset( $attributes['showSearch'] ) || (bool) $attributes['showSearch'];
$show_cats   = ! isset( $attributes['showCategoryFilter'] ) || (bool) $attributes['showCategoryFilter'];
$show_sort   = ! isset( $attributes['showSort'] ) || (bool) $attributes['showSort'];
$demo_key    = isset( $attributes['demoKey'] ) && is_string( $attributes['demoKey'] ) ? sanitize_key( $attributes['demoKey'] ) : '';

$search_term = isset( $_GET['lc_catalog_search'] ) && is_string( $_GET['lc_catalog_search'] )
	? sanitize_text_field( wp_unslash( $_GET['lc_catalog_search'] ) )
	: '';
$category_id = isset( $_GET['lc_catalog_category'] ) ? absint( $_GET['lc_catalog_category'] ) : 0;
$order       = isset( $_GET['lc_catalog_order'] ) && is_string( $_GET['lc_catalog_order'] )
	? sanitize_key( wp_unslash( $_GET['lc_catalog_order'] ) )
	: 'newest';
$allowed_orders = array( 'newest', 'oldest', 'name_asc', 'name_desc' );
if ( ! in_array( $order, $allowed_orders, true ) ) {
	$order = 'newest';
}
$current_page = isset( $_GET['lc_catalog_page'] ) ? max( 1, absint( $_GET['lc_catalog_page'] ) ) : 1;

$archive_url = is_post_type_archive( 'lc_product' )
	? get_post_type_archive_link( 'lc_product' )
	: get_permalink( get_queried_object_id() );
if ( ! $archive_url ) {
	$archive_url = get_post_type_archive_link( 'lc_product' );
}
if ( ! $archive_url ) {
	$archive_url = home_url( '/' );
}
$archive_url = remove_query_arg(
	array( 'lc_catalog_search', 'lc_catalog_category', 'lc_catalog_order', 'lc_catalog_page' ),
	$archive_url
);

$query_args = array(
	'post_type'              => 'lc_product',
	'post_status'            => 'publish',
	'posts_per_page'         => $limit,
	'paged'                  => $current_page,
	'no_found_rows'          => false,
	'ignore_sticky_posts'    => true,
	'update_post_meta_cache' => true,
	'orderby'                => 'date',
	'order'                  => 'DESC',
);

if ( '' !== $search_term ) {
	$query_args['s'] = $search_term;
}

if ( '' !== $demo_key ) {
	$query_args['meta_query'] = array(
		array(
			'key'     => '_lc_demo_key',
			'value'   => $demo_key,
			'compare' => '=',
		),
	);
}

if ( $category_id > 0 ) {
	$query_args['tax_query'] = array(
		array(
			'taxonomy' => 'lc_product_category',
			'field'    => 'term_id',
			'terms'    => $category_id,
		),
	);
}

switch ( $order ) {
	case 'oldest':
		$query_args['order'] = 'ASC';
		break;
	case 'name_asc':
		$query_args['orderby'] = 'title';
		$query_args['order']   = 'ASC';
		break;
	case 'name_desc':
		$query_args['orderby'] = 'title';
		$query_args['order']   = 'DESC';
		break;
}

$products = new WP_Query( $query_args );

$categories = get_terms(
	array(
		'taxonomy'   => 'lc_product_category',
		'hide_empty' => true,
		'orderby'    => 'name',
		'order'      => 'ASC',
	)
);
if ( is_wp_error( $categories ) ) {
	$categories = array();
}

$has_filters = '' !== $search_term || 0 < $category_id || 'newest' !== $order;
$wrapper_style = '--lc-product-columns:' . $columns . ';';
$search_input_id = wp_unique_id( 'lc-catalog-search-' );
$category_input_id = wp_unique_id( 'lc-catalog-category-' );
$order_input_id = wp_unique_id( 'lc-catalog-order-' );

?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'localcommerce-featured-products', 'style' => $wrapper_style ) ); ?>>
	<?php if ( $show_search || ( $show_cats && ! empty( $categories ) ) || $show_sort ) : ?>
		<form class="localcommerce-catalogue-toolbar" method="get" action="<?php echo esc_url( $archive_url ); ?>">
			<?php if ( $show_search ) : ?>
				<div class="localcommerce-catalogue-toolbar__field localcommerce-catalogue-toolbar__field--search">
					<label for="<?php echo esc_attr( $search_input_id ); ?>"><?php esc_html_e( 'Rechercher un produit', 'localcommerce-manager' ); ?></label>
					<input
						id="<?php echo esc_attr( $search_input_id ); ?>"
						type="search"
						name="lc_catalog_search"
						value="<?php echo esc_attr( $search_term ); ?>"
						placeholder="<?php esc_attr_e( 'Nom, description…', 'localcommerce-manager' ); ?>"
						autocomplete="off"
					/>
				</div>
			<?php endif; ?>

			<?php if ( $show_cats && ! empty( $categories ) ) : ?>
				<div class="localcommerce-catalogue-toolbar__field">
					<label for="<?php echo esc_attr( $category_input_id ); ?>"><?php esc_html_e( 'Catégorie', 'localcommerce-manager' ); ?></label>
					<select name="lc_catalog_category" id="<?php echo esc_attr( $category_input_id ); ?>">
						<option value="0"><?php esc_html_e( 'Toutes les catégories', 'localcommerce-manager' ); ?></option>
						<?php foreach ( $categories as $category ) : ?>
							<option value="<?php echo esc_attr( $category->term_id ); ?>" <?php selected( $category_id, (int) $category->term_id ); ?>>
								<?php echo esc_html( $category->name ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
			<?php endif; ?>

			<?php if ( $show_sort ) : ?>
				<div class="localcommerce-catalogue-toolbar__field">
					<label for="<?php echo esc_attr( $order_input_id ); ?>"><?php esc_html_e( 'Trier par', 'localcommerce-manager' ); ?></label>
					<select name="lc_catalog_order" id="<?php echo esc_attr( $order_input_id ); ?>">
						<option value="newest" <?php selected( $order, 'newest' ); ?>><?php esc_html_e( 'Plus récents', 'localcommerce-manager' ); ?></option>
						<option value="oldest" <?php selected( $order, 'oldest' ); ?>><?php esc_html_e( 'Plus anciens', 'localcommerce-manager' ); ?></option>
						<option value="name_asc" <?php selected( $order, 'name_asc' ); ?>><?php esc_html_e( 'Nom : A à Z', 'localcommerce-manager' ); ?></option>
						<option value="name_desc" <?php selected( $order, 'name_desc' ); ?>><?php esc_html_e( 'Nom : Z à A', 'localcommerce-manager' ); ?></option>
					</select>
				</div>
			<?php endif; ?>

			<div class="localcommerce-catalogue-toolbar__actions">
				<button class="localcommerce-catalogue-toolbar__submit" type="submit"><?php esc_html_e( 'Afficher', 'localcommerce-manager' ); ?></button>
				<?php if ( $has_filters ) : ?>
					<a class="localcommerce-catalogue-toolbar__reset" href="<?php echo esc_url( $archive_url ); ?>"><?php esc_html_e( 'Réinitialiser', 'localcommerce-manager' ); ?></a>
				<?php endif; ?>
			</div>
		</form>
	<?php endif; ?>

	<div class="localcommerce-catalogue-toolbar__summary" aria-live="polite">
		<strong>
			<?php
			echo esc_html(
				sprintf(
					_n( '%s produit', '%s produits', (int) $products->found_posts, 'localcommerce-manager' ),
					number_format_i18n( (int) $products->found_posts )
				)
			);
			?>
		</strong>
		<?php if ( $products->max_num_pages > 1 ) : ?>
			<span><?php echo esc_html( sprintf( __( 'Page %1$s sur %2$s', 'localcommerce-manager' ), number_format_i18n( $current_page ), number_format_i18n( $products->max_num_pages ) ) ); ?></span>
		<?php endif; ?>
	</div>

	<?php if ( $products->have_posts() ) : ?>
		<div class="localcommerce-featured-products__grid">
			<?php while ( $products->have_posts() ) : ?>
				<?php
				$products->the_post();
				$product_id = get_the_ID();
				$price_mode = get_post_meta( $product_id, '_lc_product_price_mode', true );
				$price      = (float) get_post_meta( $product_id, '_lc_product_price', true );
				$price_unit = get_post_meta( $product_id, '_lc_product_price_unit', true );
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
				$title      = get_the_title( $product_id );
				$excerpt    = wp_strip_all_tags( get_the_excerpt( $product_id ) );
				$product_terms = get_the_terms( $product_id, 'lc_product_category' );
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
							<?php elseif ( wp_http_validate_url( get_post_meta( $product_id, '_lc_demo_image', true ) ) && 'https' === wp_parse_url( get_post_meta( $product_id, '_lc_demo_image', true ), PHP_URL_SCHEME ) ) : ?>
								<img src="<?php echo esc_url( get_post_meta( $product_id, '_lc_demo_image', true ) ); ?>" alt="<?php echo esc_attr( get_post_meta( $product_id, '_lc_demo_image_alt', true ) ); ?>" loading="lazy" decoding="async" referrerpolicy="no-referrer">
							<?php else : ?>
								<span class="localcommerce-product-card__image-placeholder">
									<span class="localcommerce-product-card__image-placeholder-mark" aria-hidden="true">✦</span>
									<span><?php esc_html_e( 'Photo à venir', 'localcommerce-manager' ); ?></span>
								</span>
							<?php endif; ?>
						</div>

						<div class="localcommerce-product-card__content">
							<?php if ( is_array( $product_terms ) && ! empty( $product_terms ) ) : ?>
								<div class="localcommerce-product-card__categories">
									<?php foreach ( array_slice( $product_terms, 0, 2 ) as $product_term ) : ?>
										<span class="localcommerce-product-card__category"><?php echo esc_html( $product_term->name ); ?></span>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>

							<h3 class="localcommerce-product-card__title"><?php echo esc_html( $title ); ?></h3>

							<?php if ( $price > 0 && 'hide' !== $price_mode ) : ?>
								<p class="localcommerce-product-card__price"><?php echo esc_html( number_format_i18n( $price, 2 ) ); ?>&nbsp;€ <span class="localcommerce-product-card__price-unit"><?php echo esc_html( $unit_label ); ?></span></p>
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
		</div>
		<?php
		$pagination_args = array();
		if ( '' !== $search_term ) {
			$pagination_args['lc_catalog_search'] = $search_term;
		}
		if ( $category_id > 0 ) {
			$pagination_args['lc_catalog_category'] = $category_id;
		}
		if ( 'newest' !== $order ) {
			$pagination_args['lc_catalog_order'] = $order;
		}

		$pagination = paginate_links(
			array(
				'base'      => esc_url_raw( add_query_arg( 'lc_catalog_page', '%#%', $archive_url ) ),
				'format'    => '',
				'current'   => $current_page,
				'total'     => (int) $products->max_num_pages,
				'type'      => 'list',
				'prev_text' => __( '← Précédent', 'localcommerce-manager' ),
				'next_text' => __( 'Suivant →', 'localcommerce-manager' ),
				'add_args'  => $pagination_args,
			)
		);
		if ( $pagination ) :
			?>
			<nav class="localcommerce-catalogue-pagination" aria-label="<?php esc_attr_e( 'Navigation des pages du catalogue', 'localcommerce-manager' ); ?>">
				<?php echo wp_kses_post( $pagination ); ?>
			</nav>
		<?php endif; ?>
	<?php else : ?>
		<div class="localcommerce-catalogue-no-results">
			<h3><?php esc_html_e( 'Aucun produit trouvé', 'localcommerce-manager' ); ?></h3>
			<p>
				<?php
				echo esc_html(
					$has_filters
						? __( 'Aucun produit ne correspond à ces critères. Modifiez la recherche ou réinitialisez les filtres.', 'localcommerce-manager' )
						: __( 'Le catalogue sera bientôt disponible. Revenez prochainement découvrir nos produits.', 'localcommerce-manager' )
				);
				?>
			</p>
			<?php if ( $has_filters ) : ?>
				<a class="localcommerce-catalogue-toolbar__reset" href="<?php echo esc_url( $archive_url ); ?>"><?php esc_html_e( 'Voir tous les produits', 'localcommerce-manager' ); ?></a>
			<?php endif; ?>
		</div>
	<?php endif; ?>
	<?php wp_reset_postdata(); ?>
</div>
