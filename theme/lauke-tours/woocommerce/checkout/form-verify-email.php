<?php
/**
 * Verificación de email para ver "pedido recibido" de una compra como invitado (Woo la pide pasados 10 min o en otro
 * navegador). Override de woocommerce/templates/checkout/form-verify-email.php (versión 7.8.0): mismo formulario y nonce,
 * con el estilo de Mis reservas. El enlace "acceder" de Woo iba a Mi cuenta, que no existe: va a Mis reservas.
 *
 * @var string $verify_url
 * @var bool   $failed_submission
 */
defined( 'ABSPATH' ) || exit;
?>
<div class="wrap page-shell my-bookings verify-email">
	<header class="page-heading">
		<h1><?php esc_html_e( 'Confirmá tu email.', 'lauke-tours' ); ?></h1>
		<p class="lead"><?php esc_html_e( 'Para proteger los datos de tu reserva, ingresá el email con el que la hiciste.', 'lauke-tours' ); ?></p>
	</header>
	<div class="my-bookings__access">
		<?php if ( $failed_submission ) : ?>
			<div class="form-errors" role="alert"><p><?php esc_html_e( 'Ese email no coincide con el de la reserva. Revisalo y volvé a intentar.', 'lauke-tours' ); ?></p></div>
		<?php endif; ?>
		<form name="checkout" method="post" class="woocommerce-verify-email my-bookings__form" action="<?php echo esc_url( $verify_url ); ?>">
			<?php wp_nonce_field( 'wc_verify_email', 'check_submission' ); ?>
			<p class="form-field">
				<label for="email"><?php esc_html_e( 'Email de la reserva', 'lauke-tours' ); ?></label>
				<input type="email" name="email" id="email" required autocomplete="email" inputmode="email"<?php echo $failed_submission ? ' aria-invalid="true"' : ''; ?>>
			</p>
			<button type="submit" class="button button--primary" name="verify" value="1"><?php esc_html_e( 'Ver mi reserva', 'lauke-tours' ); ?><?php echo lauke_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			<?php if ( function_exists( 'lauke_my_bookings_url' ) ) : ?>
				<p class="my-bookings__alt"><?php esc_html_e( '¿Querés ver todas tus reservas?', 'lauke-tours' ); ?> <a href="<?php echo esc_url( lauke_hotel_url( lauke_my_bookings_url() ) ); ?>"><?php esc_html_e( 'Entrá a Mis reservas', 'lauke-tours' ); ?></a></p>
			<?php endif; ?>
		</form>
	</div>
</div>
