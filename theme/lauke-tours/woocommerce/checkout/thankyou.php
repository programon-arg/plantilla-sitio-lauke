<?php
/**
 * Pasos 4 "Viajeros" y 5 "Listo" (Figma "Reservar 05/06" + mejora del cliente: card grande de pago confirmado).
 * Override de woocommerce/templates/checkout/thankyou.php (@version 8.1.0 base). Se conservan los hooks
 * `woocommerce_thankyou_{método}` (datos de transferencia, textos de pago) y `woocommerce_thankyou` (píxeles, plugins);
 * la tabla de detalle de Woo se reemplaza por el resumen (ver inc/compat/woocommerce.php).
 */
defined( 'ABSPATH' ) || exit;
?>
<div class="woocommerce-order order-received">
	<?php if ( $order ) : ?>
		<?php do_action( 'woocommerce_before_thankyou', $order->get_id() ); ?>

		<?php if ( $order->has_status( 'failed' ) ) : ?>
			<div class="status-card status-card--failed" role="alert">
				<span class="status-card__icon" aria-hidden="true"><?php echo lauke_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				<div class="status-card__body">
					<h1 class="status-card__title"><?php esc_html_e( 'No pudimos procesar el pago.', 'lauke-tours' ); ?></h1>
					<p class="status-card__text"><?php esc_html_e( 'El banco o el medio de pago rechazó la operación. Tu reserva sigue guardada: podés intentar de nuevo o elegir otro medio.', 'lauke-tours' ); ?></p>
					<?php lauke_primitive( 'button', array( 'label' => __( 'Intentar de nuevo', 'lauke-tours' ), 'url' => $order->get_checkout_payment_url() ) ); ?>
				</div>
			</div>
		<?php else : ?>
			<?php $v = lauke_get_order_received_view( $order ); ?>
			<?php lauke_pattern( 'checkout/steps', $v['steps'] ); ?>

			<?php if ( 'travelers' === $v['view'] ) : ?>
				<?php
				// Instrucciones del medio de pago (solo con el pago pendiente): dentro de la tarjeta, plegadas, para que el
				// formulario de viajeros quede más arriba (pedido 2026-10-28).
				$payment_info = '';
				if ( 'paid' !== $v['state'] ) {
					ob_start();
					do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() );
					$payment_info = trim( (string) ob_get_clean() );
				}
				lauke_pattern( 'checkout/status', array( 'state' => $v['state'], 'number' => $v['number'], 'email' => $v['email'], 'method' => $v['method'], 'compact' => true, 'payment_info' => $payment_info ) );
				?>
				<div class="checkout-grid">
					<div class="checkout-main"><?php lauke_pattern( 'checkout/travelers', $v['form'] + array( 'later_url' => $v['later_url'] ) ); ?></div>
					<aside class="checkout-aside"><?php lauke_pattern( 'checkout/summary', $v['summary'] + array( 'heading_level' => 2 ) ); ?></aside>
				</div>
			<?php else : ?>
				<section class="order-done" aria-labelledby="order-done-title">
					<span class="order-done__icon" aria-hidden="true"><?php echo lauke_icon( ( $v['gift_only'] ? 'paid' === $v['state'] : $v['complete'] ) ? 'check' : 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<?php if ( $v['gift_only'] ) : // compra solo de gift cards: sin viajeros ni voucher ?>
						<p class="eyebrow"><?php echo esc_html( sprintf( /* translators: %s: número de pedido */ __( 'Compra #%s', 'lauke-tours' ), $v['number'] ) ); ?></p>
						<h1 id="order-done-title" class="order-done__title"><?php echo esc_html( 'paid' === $v['state'] ? __( '¡Gracias por tu compra!', 'lauke-tours' ) : __( 'Recibimos tu compra.', 'lauke-tours' ) ); ?></h1>
					<?php else : ?>
						<p class="eyebrow"><?php echo esc_html( sprintf( /* translators: %s: número de reserva */ __( 'Reserva #%s', 'lauke-tours' ), $v['number'] ) ); ?></p>
						<h1 id="order-done-title" class="order-done__title"><?php echo esc_html( $v['complete'] ? __( '¡Tu próxima experiencia está más cerca!', 'lauke-tours' ) : __( 'Tu reserva quedó registrada.', 'lauke-tours' ) ); ?></h1>
					<?php endif; ?>
					<p class="lead">
						<?php
						echo esc_html(
							$v['gift_only']
								? lauke_gift_thankyou_text( $v['state'], $v['gift_mode'], $v['email'], $v['gift_date'] )
								: ( $v['complete']
								? sprintf( /* translators: %s: email */ __( 'Te enviamos la confirmación a %s.', 'lauke-tours' ), $v['email'] )
								: sprintf( /* translators: %s: email */ __( 'Te enviamos un email a %s con el enlace para completar los datos de los viajeros cuando quieras.', 'lauke-tours' ), $v['email'] ) )
						);
						?>
					</p>
					<ul class="order-done__chips">
						<li class="chip <?php echo 'paid' === $v['state'] ? 'chip--ok' : 'chip--pending'; ?>"><?php echo esc_html( 'paid' === $v['state'] ? __( 'Pago aprobado', 'lauke-tours' ) : __( 'Pago pendiente de acreditación', 'lauke-tours' ) ); ?></li>
						<?php if ( ! $v['gift_only'] ) : ?><li class="chip <?php echo $v['complete'] ? 'chip--ok' : 'chip--pending'; ?>"><?php echo esc_html( $v['complete'] ? __( 'Viajeros completos', 'lauke-tours' ) : __( 'Viajeros pendientes', 'lauke-tours' ) ); ?></li><?php endif; ?>
					</ul>
					<?php // Instrucciones del medio de pago ("requiere confirmación… no se cobra hasta confirmar"): solo con el pago pendiente; con el pago acreditado contradecían "Pago aprobado". ?>
					<?php // Gift card con "Pago a gestionar con agente": ese texto habla de confirmar la disponibilidad del tour; no aplica. ?>
					<?php if ( 'paid' !== $v['state'] && ! ( $v['gift_only'] && 'cod' === $order->get_payment_method() ) ) : ?>
						<div class="order-received__payment-info"><?php do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() ); ?></div>
					<?php endif; ?>
					<div class="order-done__summary"><?php lauke_pattern( 'checkout/summary', $v['summary'] + array( 'heading_level' => 2 ) ); ?></div>
					<?php if ( $v['voucher'] ) : ?>
						<p class="order-done__voucher"><a class="button button--outline" href="<?php echo esc_url( $v['voucher'] ); ?>" download><?php echo lauke_icon( 'bookmark' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Descargar voucher (PDF)', 'lauke-tours' ); ?></a></p>
					<?php elseif ( 'paid' !== $v['state'] && ! $v['gift_only'] ) : ?>
						<p class="order-done__voucher order-done__voucher--note"><?php esc_html_e( 'El voucher de tu reserva va a estar disponible para descargar cuando se acredite el pago.', 'lauke-tours' ); ?></p>
					<?php endif; ?>
					<div class="order-done__actions">
						<?php if ( ! $v['complete'] && $v['form'] && $v['form']['accepting'] ) : ?>
							<?php lauke_primitive( 'button', array( 'label' => __( 'Completar viajeros ahora', 'lauke-tours' ), 'url' => $v['edit_url'] ) ); ?>
							<?php lauke_primitive( 'button', array( 'label' => __( 'Seguir descubriendo', 'lauke-tours' ), 'url' => $v['tours_url'], 'variant' => 'outline' ) ); ?>
						<?php else : ?>
							<?php lauke_primitive( 'button', array( 'label' => __( 'Seguir descubriendo', 'lauke-tours' ), 'url' => $v['tours_url'] ) ); ?>
							<?php if ( $v['form'] && $v['form']['accepting'] && $v['form']['lines'] ) : ?>
								<?php lauke_primitive( 'button', array( 'label' => __( 'Revisar datos de los viajeros', 'lauke-tours' ), 'url' => $v['edit_url'], 'variant' => 'outline' ) ); // Figma 06: secundario outline ?>
							<?php endif; ?>
						<?php endif; ?>
					</div>
					<?php if ( function_exists( 'lauke_my_bookings_url' ) ) : ?>
						<p class="order-done__more"><a class="text-link" href="<?php echo esc_url( lauke_hotel_url( lauke_my_bookings_url() ) ); ?>"><?php esc_html_e( 'Ver todas mis reservas', 'lauke-tours' ); ?></a></p>
					<?php endif; ?>
				</section>
			<?php endif; ?>
		<?php endif; ?>

		<?php do_action( 'woocommerce_thankyou', $order->get_id() ); ?>
	<?php else : ?>
		<?php wc_get_template( 'checkout/order-received.php', array( 'order' => false ) ); ?>
	<?php endif; ?>
</div>
