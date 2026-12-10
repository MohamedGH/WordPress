<?php
/**
 * Rendu public du formulaire de demande de réservation LocalCommerce.
 *
 * @package LocalCommerce_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$status = isset( $_GET['lc_reservation_status'] ) && is_string( $_GET['lc_reservation_status'] )
	? sanitize_key( wp_unslash( $_GET['lc_reservation_status'] ) )
	: '';

$form_id     = wp_unique_id( 'lc-reservation-' );
$privacy_url = get_privacy_policy_url();
$today       = current_datetime()->format( 'Y-m-d' );
$products    = get_posts(
	array(
		'post_type'      => 'lc_product',
		'post_status'    => 'publish',
		'posts_per_page' => 100,
		'orderby'        => 'title',
		'order'          => 'ASC',
	)
);

?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'localcommerce-reservation-form' ) ); ?>>
	<?php if ( 'sent' === $status ) : ?>
		<div class="localcommerce-contact-form__notice localcommerce-contact-form__notice--success" role="status">
			<?php esc_html_e( 'Votre demande a bien été transmise. Le commerce doit maintenant confirmer la disponibilité du produit et du créneau.', 'localcommerce-manager' ); ?>
		</div>
	<?php elseif ( 'rate_limited' === $status ) : ?>
		<div class="localcommerce-contact-form__notice localcommerce-contact-form__notice--error" role="alert">
			<?php esc_html_e( 'Trop de demandes ont été envoyées depuis cette connexion. Veuillez patienter quelques minutes avant de réessayer.', 'localcommerce-manager' ); ?>
		</div>
	<?php elseif ( 'invalid' === $status || 'error' === $status ) : ?>
		<div class="localcommerce-contact-form__notice localcommerce-contact-form__notice--error" role="alert">
			<?php esc_html_e( 'Votre demande n’a pas pu être enregistrée. Vérifiez vos coordonnées, le produit et le créneau souhaité.', 'localcommerce-manager' ); ?>
		</div>
	<?php endif; ?>

	<form class="localcommerce-contact-form__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="lc_submit_reservation">
		<?php wp_nonce_field( 'lc_submit_reservation', 'lc_reservation_nonce' ); ?>

		<div class="localcommerce-contact-form__field">
			<label for="<?php echo esc_attr( $form_id . '-name' ); ?>"><?php esc_html_e( 'Votre nom', 'localcommerce-manager' ); ?></label>
			<input id="<?php echo esc_attr( $form_id . '-name' ); ?>" name="lc_reservation[name]" type="text" maxlength="100" autocomplete="name" required>
		</div>
		<div class="localcommerce-contact-form__field">
			<label for="<?php echo esc_attr( $form_id . '-email' ); ?>"><?php esc_html_e( 'Adresse e-mail', 'localcommerce-manager' ); ?></label>
			<input id="<?php echo esc_attr( $form_id . '-email' ); ?>" name="lc_reservation[email]" type="email" maxlength="190" autocomplete="email">
		</div>
		<div class="localcommerce-contact-form__field">
			<label for="<?php echo esc_attr( $form_id . '-phone' ); ?>"><?php esc_html_e( 'Téléphone', 'localcommerce-manager' ); ?></label>
			<input id="<?php echo esc_attr( $form_id . '-phone' ); ?>" name="lc_reservation[phone]" type="tel" maxlength="60" autocomplete="tel">
			<p class="localcommerce-contact-form__hint"><?php esc_html_e( 'Indiquez au moins une adresse e-mail ou un numéro de téléphone.', 'localcommerce-manager' ); ?></p>
		</div>

		<?php if ( $products ) : ?>
			<div class="localcommerce-contact-form__field">
				<label for="<?php echo esc_attr( $form_id . '-product' ); ?>"><?php esc_html_e( 'Produit souhaité', 'localcommerce-manager' ); ?></label>
				<select id="<?php echo esc_attr( $form_id . '-product' ); ?>" name="lc_reservation[product_id]">
					<option value="0"><?php esc_html_e( 'Autre produit / demande libre', 'localcommerce-manager' ); ?></option>
					<?php foreach ( $products as $product ) : ?>
						<option value="<?php echo esc_attr( (string) $product->ID ); ?>"><?php echo esc_html( get_the_title( $product ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		<?php endif; ?>

		<div class="localcommerce-contact-form__field">
			<label for="<?php echo esc_attr( $form_id . '-quantity' ); ?>"><?php esc_html_e( 'Quantité souhaitée', 'localcommerce-manager' ); ?></label>
			<input id="<?php echo esc_attr( $form_id . '-quantity' ); ?>" name="lc_reservation[quantity]" type="number" min="1" max="99" step="1" value="1" required>
		</div>
		<div class="localcommerce-contact-form__field">
			<label for="<?php echo esc_attr( $form_id . '-date' ); ?>"><?php esc_html_e( 'Date souhaitée', 'localcommerce-manager' ); ?></label>
			<input id="<?php echo esc_attr( $form_id . '-date' ); ?>" name="lc_reservation[reservation_date]" type="date" min="<?php echo esc_attr( $today ); ?>" required>
		</div>
		<div class="localcommerce-contact-form__field">
			<label for="<?php echo esc_attr( $form_id . '-time' ); ?>"><?php esc_html_e( 'Heure souhaitée', 'localcommerce-manager' ); ?></label>
			<input id="<?php echo esc_attr( $form_id . '-time' ); ?>" name="lc_reservation[reservation_time]" type="time" step="900" required>
		</div>
		<div class="localcommerce-contact-form__field">
			<label for="<?php echo esc_attr( $form_id . '-message' ); ?>"><?php esc_html_e( 'Précisions complémentaires', 'localcommerce-manager' ); ?></label>
			<textarea id="<?php echo esc_attr( $form_id . '-message' ); ?>" name="lc_reservation[message]" rows="4" maxlength="1000"></textarea>
		</div>

		<div class="localcommerce-contact-form__honeypot" aria-hidden="true">
			<label for="<?php echo esc_attr( $form_id . '-website' ); ?>"><?php esc_html_e( 'Ne pas remplir ce champ', 'localcommerce-manager' ); ?></label>
			<input id="<?php echo esc_attr( $form_id . '-website' ); ?>" name="lc_reservation[website]" type="text" tabindex="-1" autocomplete="off">
		</div>

		<p class="localcommerce-contact-form__privacy">
			<?php esc_html_e( 'Cette démarche est une demande et non une réservation confirmée. Le commerce vous contactera pour confirmer la disponibilité du produit et du créneau. Aucun stock n’est bloqué automatiquement.', 'localcommerce-manager' ); ?>
			<?php if ( $privacy_url ) : ?>
				<?php
				printf(
					/* translators: %s: privacy policy URL. */
					esc_html__( ' Consultez notre %s.', 'localcommerce-manager' ),
					'<a href="' . esc_url( $privacy_url ) . '">' . esc_html__( 'politique de confidentialité', 'localcommerce-manager' ) . '</a>'
				);
				?>
			<?php else : ?>
				<?php esc_html_e( 'Le responsable du site doit publier une politique de confidentialité.', 'localcommerce-manager' ); ?>
			<?php endif; ?>
		</p>
		<button class="localcommerce-contact-form__submit" type="submit"><?php esc_html_e( 'Envoyer ma demande', 'localcommerce-manager' ); ?></button>
	</form>
</div>
