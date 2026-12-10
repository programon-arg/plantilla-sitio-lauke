<?php
/** Pattern: pie reducido de los pasos 3 a 5 de la reserva. $args: lauke_get_footer_data(). */
defined( 'ABSPATH' ) || exit;
$g = $args['globals'];
?>
<footer class="site-footer site-footer--checkout">
	<div class="wrap footer-bottom">
		<span>&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> Lauke Tours · <?php echo esc_html( lauke_destino() ); ?>, Argentina<?php echo $args['legal'] ? ' · ' . esc_html( $args['legal'] ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
		<?php if ( $g['email_bookings'] ) : ?>
			<a href="<?php echo esc_url( 'mailto:' . $g['email_bookings'] ); ?>"><?php echo esc_html( $g['email_bookings'] ); ?></a>
		<?php endif; ?>
	</div>
</footer>
