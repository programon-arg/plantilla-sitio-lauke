<?php
/** Carrito vacío. Override de woocommerce/templates/cart/cart-empty.php. */
defined( 'ABSPATH' ) || exit;
do_action( 'woocommerce_cart_is_empty' );
?>
<div class="catalog-empty checkout-empty">
	<h1><?php esc_html_e( 'Tu carrito está vacío.', 'lauke-tours' ); ?></h1>
	<p><?php echo esc_html( sprintf( /* translators: %s: destino */ __( 'Elegí una experiencia y armá tu viaje a %s.', 'lauke-tours' ), lauke_destino() ) ); ?></p>
	<?php lauke_primitive( 'button', array( 'label' => __( 'Ver todos los tours', 'lauke-tours' ), 'url' => lauke_explore_url() ) ); ?>
</div>
