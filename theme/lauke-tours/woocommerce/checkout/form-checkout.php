<?php
/**
 * Paso 3 "Contacto y pago" (Figma "Reservar 04"). Override de woocommerce/templates/checkout/form-checkout.php (@version 9.4.0 base).
 * Estructura de Woo intacta (form.checkout, #customer_details, #order_review con resumen + #payment):
 * #order_review se reparte con CSS (display: contents) para que el resumen quede a la derecha y el pago debajo
 * de los datos, sin cambiar el DOM del que dependen checkout.js y las pasarelas.
 */
defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_checkout_form', $checkout );

if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
	echo esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'You must be logged in to checkout.', 'woocommerce' ) ) );
	return;
}
?>
<form name="checkout" method="post" class="checkout woocommerce-checkout checkout-grid checkout-grid--form" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data" aria-label="<?php echo esc_attr__( 'Checkout', 'woocommerce' ); ?>">
	<div class="checkout-grid__steps"><?php lauke_pattern( 'checkout/steps', lauke_checkout_steps( 'contact' ) ); ?></div>

	<header class="checkout-head checkout-grid__head">
		<?php if ( lauke_cart_is_gift_only() ) : // solo gift cards: no hay viajeros que completar después ?>
			<h1 class="checkout-head__title"><?php esc_html_e( '¿A nombre de quién hacemos la compra?', 'lauke-tours' ); ?></h1>
			<?php $lauke_gift_mode = lauke_cart_gift_delivery(); ?>
			<p class="lead">
				<?php
				if ( 'print' === $lauke_gift_mode ) {
					esc_html_e( 'Te enviamos la confirmación y la gift card en PDF a este contacto, lista para imprimir.', 'lauke-tours' );
				} elseif ( 'mixed' === $lauke_gift_mode ) {
					esc_html_e( 'Te enviamos la confirmación a este contacto. Las gift cards por email le llegan a quien las recibe; las que elegiste imprimir, a vos en PDF.', 'lauke-tours' );
				} else {
					esc_html_e( 'Te enviamos la confirmación a este contacto; la gift card le llega por email a quien se la regalás.', 'lauke-tours' );
				}
				?>
			</p>
		<?php else : ?>
			<h1 class="checkout-head__title"><?php esc_html_e( '¿A nombre de quién reservamos?', 'lauke-tours' ); ?></h1>
			<p class="lead"><?php esc_html_e( 'Primero el contacto de la reserva. Después completás los datos de cada viajero.', 'lauke-tours' ); ?></p>
		<?php endif; ?>
	</header>

	<?php if ( $checkout->get_checkout_fields() ) : ?>
		<?php do_action( 'woocommerce_checkout_before_customer_details' ); ?>
		<div class="col2-set checkout-grid__details" id="customer_details">
			<?php do_action( 'woocommerce_checkout_billing' ); ?>
			<?php do_action( 'woocommerce_checkout_shipping' ); ?>
		</div>
		<?php do_action( 'woocommerce_checkout_after_customer_details' ); ?>
	<?php endif; ?>

	<?php do_action( 'woocommerce_checkout_before_order_review_heading' ); ?>
	<?php do_action( 'woocommerce_checkout_before_order_review' ); ?>
	<div id="order_review" class="woocommerce-checkout-review-order">
		<?php do_action( 'woocommerce_checkout_order_review' ); ?>
	</div>
	<?php do_action( 'woocommerce_checkout_after_order_review' ); ?>
</form>
<?php do_action( 'woocommerce_after_checkout_form', $checkout ); ?>
