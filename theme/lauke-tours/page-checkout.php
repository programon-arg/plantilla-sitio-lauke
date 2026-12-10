<?php
/** /checkout/ — paso 3 "Contacto y pago" (woocommerce/checkout/form-checkout.php). Reemplaza la página Elementor #5219. */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="wrap checkout-flow"><?php echo do_shortcode( '[woocommerce_checkout]' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
<?php
get_footer();
