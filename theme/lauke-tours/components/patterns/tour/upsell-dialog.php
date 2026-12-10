<?php
/**
 * Pattern: modal "Sumá otra experiencia a Mendoza" (handoff §6.7, Figma "Ficha" variante con modal).
 * Se abre después de agregar el tour al carrito (tour.js lo envía en segundo plano), así ninguna salida del modal
 * pierde la reserva (revisión cliente #1, T10). Sin JS no aparece: el formulario se envía normal y va al carrito.
 */
defined( 'ABSPATH' ) || exit;
if ( empty( $args['upsell'] ) ) {
	return;
}
?>
<dialog class="upsell-dialog" aria-labelledby="upsell-title" data-upsell-dialog>
	<button type="button" class="icon-button upsell-dialog__close" data-upsell-close><?php echo lauke_icon( 'close', __( 'Cerrar recomendaciones', 'lauke-tours' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
	<p class="eyebrow"><?php esc_html_e( 'Tu viaje puede seguir creciendo', 'lauke-tours' ); ?></p>
	<h2 id="upsell-title"><?php echo esc_html( sprintf( /* translators: %s: destino */ __( 'Sumá otra experiencia a %s.', 'lauke-tours' ), lauke_destino() ) ); ?></h2>
	<p class="lead">
		<?php
		/* translators: %s: tour */
		echo esc_html( sprintf( __( '%s ya está en tu reserva. Si querés, aprovechá el mismo viaje para descubrir algo más.', 'lauke-tours' ), $args['title'] ) );
		?>
	</p>
	<ul class="upsell-grid">
		<?php foreach ( $args['upsell'] as $t ) : ?>
			<li><?php lauke_primitive( 'tour-card', $t ); // misma tarjeta que el resto del sitio (T11) ?></li>
		<?php endforeach; ?>
	</ul>
	<div class="upsell-dialog__actions">
		<a class="text-link" href="<?php echo esc_url( $args['explore_url'] ?? home_url( '/todos/' ) ); ?>"><?php esc_html_e( 'Seguir explorando', 'lauke-tours' ); ?></a>
		<?php lauke_primitive( 'button', array( 'label' => __( 'Continuar con la reserva', 'lauke-tours' ), 'url' => wc_get_cart_url(), 'attrs' => array( 'data-upsell-continue' => '' ) ) ); ?>
	</div>
</dialog>
