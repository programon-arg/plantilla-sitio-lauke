<?php
/**
 * Primitive: flechas de un carrusel (Figma: flota de Traslados, "¿Qué ofrecemos?"). $args: track (id de la lista),
 * label (qué se desplaza). Sin JS la lista se desplaza igual (scroll horizontal con snap); carousel.js activa las
 * flechas y las deshabilita en los extremos.
 * Con `slider` (promociones del home, pedido de Kevin 2026-11-18) son las flechas del slider infinito: avanzan de a
 * una pieza y dan la vuelta, nunca se deshabilitan; `prev_label` y `next_label` dan su nombre.
 */
defined( 'ABSPATH' ) || exit;
$slider = ! empty( $args['slider'] );
/* translators: %s: qué se desplaza (ej. vehículos) */
$prev_label = $args['prev_label'] ?? sprintf( __( 'Ver %s anteriores', 'lauke-tours' ), $args['label'] );
/* translators: %s: qué se desplaza */
$next_label = $args['next_label'] ?? sprintf( __( 'Ver %s siguientes', 'lauke-tours' ), $args['label'] );
?>
<div class="carousel-controls" <?php echo $slider ? 'data-slider-controls' : 'data-carousel-controls'; ?>="<?php echo esc_attr( $args['track'] ); ?>" hidden>
	<button type="button" class="icon-button icon-button--framed carousel-controls__btn" data-carousel-prev aria-controls="<?php echo esc_attr( $args['track'] ); ?>">
		<?php echo lauke_icon( 'chevron-left', $prev_label ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</button>
	<button type="button" class="icon-button icon-button--framed carousel-controls__btn" data-carousel-next aria-controls="<?php echo esc_attr( $args['track'] ); ?>">
		<?php echo lauke_icon( 'chevron-right', $next_label ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</button>
</div>
