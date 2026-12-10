<?php
/**
 * Pattern: card grande de estado al volver del pago (mejora del cliente, CHECKOUT.md).
 * $args: state ('paid'|'pending'), number, email, method, next (bool: próximo paso = viajeros), compact (bool: arriba
 * del formulario de viajeros: tarjeta y título más chicos, texto corto), payment_info (HTML de las instrucciones del
 * medio de pago: plegado en "Cómo sigue el pago").
 */
defined( 'ABSPATH' ) || exit;
$paid = 'paid' === $args['state'];
?>
<section class="status-card status-card--<?php echo esc_attr( $args['state'] ); ?><?php echo ! empty( $args['compact'] ) ? ' status-card--compact' : ''; ?>" aria-labelledby="status-card-title">
	<span class="status-card__icon" aria-hidden="true"><?php echo lauke_icon( $paid ? 'check' : 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
	<div class="status-card__body">
		<p class="eyebrow"><?php echo esc_html( sprintf( /* translators: %s: número de reserva */ __( 'Reserva #%s', 'lauke-tours' ), $args['number'] ) ); ?></p>
		<h1 id="status-card-title" class="status-card__title"><?php echo esc_html( $paid ? __( '¡Pago confirmado!', 'lauke-tours' ) : __( 'Recibimos tu reserva', 'lauke-tours' ) ); ?></h1>
		<p class="status-card__text">
			<?php
			echo esc_html(
				$paid
					? sprintf( /* translators: %s: email */ __( 'Te enviamos la confirmación a %s.', 'lauke-tours' ), $args['email'] )
					: ( ! empty( $args['compact'] )
						? sprintf( /* translators: %s: email */ __( 'El pago queda pendiente: te escribimos a %s para coordinarlo.', 'lauke-tours' ), $args['email'] )
						: sprintf( /* translators: 1: medio de pago, 2: email */ __( 'Elegiste %1$s: el pago queda pendiente y te escribimos a %2$s para coordinarlo.', 'lauke-tours' ), $args['method'], $args['email'] ) )
			);
			?>
		</p>
		<?php if ( ! empty( $args['payment_info'] ) ) : ?>
			<details class="status-card__more">
				<summary><?php esc_html_e( 'Cómo sigue el pago', 'lauke-tours' ); ?></summary>
				<div class="order-received__payment-info"><?php echo wp_kses_post( $args['payment_info'] ); ?></div>
			</details>
		<?php endif; ?>
		<?php if ( ! empty( $args['next'] ) ) : ?>
			<p class="status-card__next">
				<strong><?php esc_html_e( 'Próximo paso:', 'lauke-tours' ); ?></strong>
				<?php esc_html_e( 'confirmá los datos de las personas que van a vivir la experiencia.', 'lauke-tours' ); ?>
			</p>
		<?php endif; ?>
	</div>
</section>
