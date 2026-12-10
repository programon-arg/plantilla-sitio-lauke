<?php
/**
 * /thank-you/order-received/{id}/ — pasos 4 "Viajeros" y 5 "Listo" (woocommerce/checkout/thankyou.php).
 * Reemplaza la página Elementor #8616 y conserva su URL (Elementor Pro la usa como "pedido recibido").
 * ⚠ Al desactivar Elementor Pro, Woo vuelve a /checkout/order-received/: redirigir /thank-you/ (README).
 */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="wrap checkout-flow"><?php echo do_shortcode( '[woocommerce_checkout]' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
<?php
get_footer();
