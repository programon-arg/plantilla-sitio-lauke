<?php
/**
 * Override de YITH Booking: templates/single-product/add-to-cart/booking-form/meta.php.
 * En un tour, "Salida" (check-out de YITH) es la hora de partida y "Llegada" (check-in) la de vuelta: primero la
 * salida (revisión cliente #1, T7). Mismo marcado que el original, solo cambia el orden.
 *
 * @var WC_Product_Booking $product
 */

defined( 'ABSPATH' ) || exit;

$checkin  = $product->get_check_in();
$checkout = $product->get_check_out();
?>
<?php if ( ! ! $checkin || ! ! $checkout ) : ?>
	<div class="yith-booking-meta">
		<?php if ( ! ! $checkout ) : ?>
			<div class="yith-booking-checkout">
				<span class="yith-booking-meta__label"><?php echo esc_html( yith_wcbk_get_label( 'check-out' ) ); ?></span>
				<span class="yith-booking-meta__value"><?php echo esc_html( $checkout ); ?></span>
			</div>
		<?php endif; ?>

		<?php if ( ! ! $checkin ) : ?>
			<div class="yith-booking-checkin">
				<span class="yith-booking-meta__label"><?php echo esc_html( yith_wcbk_get_label( 'check-in' ) ); ?></span>
				<span class="yith-booking-meta__value"><?php echo esc_html( $checkin ); ?></span>
			</div>
		<?php endif; ?>
	</div>
<?php endif; ?>
