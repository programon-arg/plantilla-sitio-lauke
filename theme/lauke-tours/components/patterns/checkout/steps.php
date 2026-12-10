<?php
/** Pattern: indicador de pasos del flujo de reserva (Figma "Reservar"). $args: lauke_checkout_steps(). */
defined( 'ABSPATH' ) || exit;
?>
<nav class="checkout-steps" aria-label="<?php esc_attr_e( 'Pasos de la reserva', 'lauke-tours' ); ?>">
	<ol>
		<?php foreach ( $args as $step ) : ?>
			<li class="checkout-steps__step is-<?php echo esc_attr( $step['state'] ); ?>"<?php echo 'current' === $step['state'] ? ' aria-current="step"' : ''; ?>>
				<span class="checkout-steps__n" aria-hidden="true"><?php echo 'done' === $step['state'] ? lauke_icon( 'check' ) : esc_html( (string) $step['n'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				<?php if ( ! empty( $step['url'] ) ) : ?>
					<a class="checkout-steps__label checkout-steps__link" href="<?php echo esc_url( $step['url'] ); ?>"><?php echo esc_html( $step['label'] ); ?><span class="sr-only"> <?php esc_html_e( '(completado, volver a editar)', 'lauke-tours' ); ?></span></a>
				<?php else : ?>
					<span class="checkout-steps__label"><?php echo esc_html( $step['label'] ); ?><?php if ( 'done' === $step['state'] ) : ?><span class="sr-only"> <?php esc_html_e( '(completado)', 'lauke-tours' ); ?></span><?php endif; ?></span>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ol>
</nav>
