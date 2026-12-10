<?php
/**
 * Rendu public du formulaire de contact LocalCommerce.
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

$status = isset( $_GET['lc_inquiry_status'] ) && is_string( $_GET['lc_inquiry_status'] )
	? sanitize_key( wp_unslash( $_GET['lc_inquiry_status'] ) )
	: '';

$privacy_url = get_privacy_policy_url();
$form_id    = wp_unique_id( 'lc-inquiry-' );

$context_product_id = isset( $_GET['lc_product'] ) ? absint( $_GET['lc_product'] ) : 0;
$context_product    = $context_product_id ? get_post( $context_product_id ) : null;
if ( ! $context_product || 'lc_product' !== $context_product->post_type || 'publish' !== $context_product->post_status ) {
	$context_product_id = 0;
	$context_product    = null;
}
$context_product_title = $context_product ? get_the_title( $context_product ) : '';
$context_subject        = $context_product
	? sprintf( __( 'Question à propos de : %s', 'localcommerce-manager' ), $context_product_title )
	: '';

?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'localcommerce-contact-form' ) ); ?>>
	<?php if ( 'sent' === $status ) : ?>
		<div class="localcommerce-contact-form__notice localcommerce-contact-form__notice--success" role="status">
			<?php esc_html_e( 'Merci. Votre demande a bien été transmise au commerce.', 'localcommerce-manager' ); ?>
		</div>
	<?php elseif ( 'rate_limited' === $status ) : ?>
		<div class="localcommerce-contact-form__notice localcommerce-contact-form__notice--error" role="alert">
			<?php esc_html_e( 'Trop de demandes ont été envoyées depuis cette connexion. Veuillez patienter quelques minutes avant de réessayer.', 'localcommerce-manager' ); ?>
		</div>
	<?php elseif ( 'invalid' === $status || 'error' === $status ) : ?>
		<div class="localcommerce-contact-form__notice localcommerce-contact-form__notice--error" role="alert">
			<?php esc_html_e( 'Votre demande n’a pas pu être enregistrée. Vérifiez les champs et réessayez.', 'localcommerce-manager' ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $context_product ) : ?>
		<div class="localcommerce-contact-form__product-context" role="status">
			<span class="localcommerce-contact-form__product-context-label"><?php esc_html_e( 'Votre demande concerne', 'localcommerce-manager' ); ?></span>
			<strong><?php echo esc_html( $context_product_title ); ?></strong>
		</div>
	<?php endif; ?>

	<form class="localcommerce-contact-form__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="lc_submit_inquiry">
		<?php wp_nonce_field( 'lc_submit_inquiry', 'lc_inquiry_nonce' ); ?>
		<?php if ( $context_product ) : ?>
			<input type="hidden" name="lc_inquiry[product_id]" value="<?php echo esc_attr( $context_product_id ); ?>">
		<?php endif; ?>

		<div class="localcommerce-contact-form__field">
			<label for="<?php echo esc_attr( $form_id . '-name' ); ?>"><?php esc_html_e( 'Votre nom', 'localcommerce-manager' ); ?></label>
			<input id="<?php echo esc_attr( $form_id . '-name' ); ?>" name="lc_inquiry[name]" type="text" maxlength="100" autocomplete="name" required>
		</div>

		<div class="localcommerce-contact-form__field">
			<label for="<?php echo esc_attr( $form_id . '-email' ); ?>"><?php esc_html_e( 'Adresse e-mail', 'localcommerce-manager' ); ?></label>
			<input id="<?php echo esc_attr( $form_id . '-email' ); ?>" name="lc_inquiry[email]" type="email" maxlength="190" autocomplete="email">
		</div>

		<div class="localcommerce-contact-form__field">
			<label for="<?php echo esc_attr( $form_id . '-phone' ); ?>"><?php esc_html_e( 'Téléphone', 'localcommerce-manager' ); ?></label>
			<input id="<?php echo esc_attr( $form_id . '-phone' ); ?>" name="lc_inquiry[phone]" type="tel" maxlength="60" autocomplete="tel">
			<p class="localcommerce-contact-form__hint"><?php esc_html_e( 'Indiquez au moins une adresse e-mail ou un numéro de téléphone.', 'localcommerce-manager' ); ?></p>
		</div>

		<div class="localcommerce-contact-form__field">
			<label for="<?php echo esc_attr( $form_id . '-subject' ); ?>"><?php esc_html_e( 'Objet de votre demande', 'localcommerce-manager' ); ?></label>
			<input id="<?php echo esc_attr( $form_id . '-subject' ); ?>" name="lc_inquiry[subject]" type="text" maxlength="160" value="<?php echo esc_attr( $context_subject ); ?>">
		</div>

		<div class="localcommerce-contact-form__field">
			<label for="<?php echo esc_attr( $form_id . '-message' ); ?>"><?php esc_html_e( 'Votre message', 'localcommerce-manager' ); ?></label>
			<textarea id="<?php echo esc_attr( $form_id . '-message' ); ?>" name="lc_inquiry[message]" rows="6" maxlength="5000" required></textarea>
		</div>

		<div class="localcommerce-contact-form__honeypot" aria-hidden="true">
			<label for="<?php echo esc_attr( $form_id . '-website' ); ?>"><?php esc_html_e( 'Ne pas remplir ce champ', 'localcommerce-manager' ); ?></label>
			<input id="<?php echo esc_attr( $form_id . '-website' ); ?>" name="lc_inquiry[website]" type="text" tabindex="-1" autocomplete="off">
		</div>

		<?php if ( $privacy_url ) : ?>
			<p class="localcommerce-contact-form__privacy">
				<?php
				printf(
					/* translators: %s: privacy policy URL. */
					esc_html__( 'Vos informations servent uniquement à répondre à votre demande. Consultez notre %s.', 'localcommerce-manager' ),
					'<a href="' . esc_url( $privacy_url ) . '">' . esc_html__( 'politique de confidentialité', 'localcommerce-manager' ) . '</a>'
				);
				?>
			</p>
		<?php else : ?>
			<p class="localcommerce-contact-form__privacy">
				<?php esc_html_e( 'Vos informations servent uniquement à répondre à votre demande. Le responsable du site doit publier une politique de confidentialité.', 'localcommerce-manager' ); ?>
			</p>
		<?php endif; ?>

		<button class="localcommerce-contact-form__submit" type="submit">
			<?php esc_html_e( 'Envoyer ma demande', 'localcommerce-manager' ); ?>
		</button>
	</form>
</div>
