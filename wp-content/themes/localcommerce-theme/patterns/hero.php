<?php
/**
 * Title: Bannière de présentation
 * Slug: localcommerce-theme/hero
 * Categories: localcommerce, featured
 * Description: Bannière d'accueil avec titre, texte et bouton d'action.
 * Viewport width: 1200
 * Inserter: true
 *
 * @package LocalCommerce
 */

?>
<!-- wp:group {"align":"wide","backgroundColor":"muted","layout":{"type":"constrained"},"style":{"spacing":{"padding":{"top":"64px","right":"32px","bottom":"64px","left":"32px"},"blockGap":"20px"},"border":{"radius":"12px"}}} -->
<div class="wp-block-group alignwide has-muted-background-color has-background" style="border-radius:12px">
	<!-- wp:heading {"level":1,"fontSize":"x-large"} -->
	<h1 class="wp-block-heading has-x-large-font-size">Bienvenue dans notre commerce</h1>
	<!-- /wp:heading -->
	<!-- wp:paragraph {"fontSize":"large"} -->
	<p class="has-large-font-size">Mettez en avant votre savoir-faire et donnez envie de découvrir votre boutique.</p>
	<!-- /wp:paragraph -->
	<!-- wp:buttons -->
	<div class="wp-block-buttons">
		<!-- wp:button -->
		<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/contact/">Nous contacter</a></div>
		<!-- /wp:button -->
	</div>
	<!-- /wp:buttons -->
</div>
<!-- /wp:group -->
