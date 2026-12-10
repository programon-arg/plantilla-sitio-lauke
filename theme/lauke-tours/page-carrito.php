<?php
/** /carrito/ — paso 1 "Tu experiencia" (woocommerce/cart/cart.php). Reemplaza la página Elementor #5216. */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="wrap checkout-flow"><?php echo do_shortcode( '[woocommerce_cart]' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
<?php
get_footer();
