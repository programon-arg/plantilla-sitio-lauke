<?php
/**
 * Resumen "Tu viaje a Mendoza" en el checkout. Override de woocommerce/templates/checkout/review-order.php (@version 5.2.0 base).
 * Woo lo reemplaza por AJAX (fragmento `.woocommerce-checkout-review-order-table`): la raíz conserva esa clase.
 * Se mantienen los hooks del template original (los usan pasarelas, cupones y restricciones de pago).
 */
defined( 'ABSPATH' ) || exit;
$summary = lauke_trip_summary_from_cart();
foreach ( WC()->cart->get_fees() as $fee ) {
	$summary['discounts'][] = array( 'label' => $fee->name, 'amount' => wp_strip_all_tags( wc_price( $fee->total ) ) );
}
?>
<div class="woocommerce-checkout-review-order-table checkout-summary">
	<?php do_action( 'woocommerce_review_order_before_cart_contents' ); ?>
	<?php lauke_pattern( 'checkout/summary', $summary + array( 'heading_level' => 2 ) ); ?>
	<?php do_action( 'woocommerce_review_order_after_cart_contents' ); ?>
	<?php do_action( 'woocommerce_review_order_before_order_total' ); ?>
	<?php do_action( 'woocommerce_review_order_after_order_total' ); ?>
	<p class="checkout-summary__back"><a class="text-link" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php $summary['gift_only'] ? esc_html_e( 'Volver a tu compra', 'lauke-tours' ) : esc_html_e( 'Volver a tu experiencia', 'lauke-tours' ); ?></a></p>
</div>
