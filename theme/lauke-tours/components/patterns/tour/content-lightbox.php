<?php
/**
 * Pattern: visor para las fotos enlazadas dentro del texto (galerías [gallery] e imágenes del itinerario de
 * paquetes, descripción de bodegas). Mismo diseño que el visor de la galería (tour/gallery-dialog); tour.js arma
 * las fotos a partir de los enlaces `a[data-lightbox]` de la página. Si no hay ninguno, no se usa.
 */
defined( 'ABSPATH' ) || exit;
?>
<dialog class="gallery-dialog" aria-labelledby="lightbox-title" data-lightbox-dialog>
	<div class="gallery-dialog__bar">
		<h2 id="lightbox-title" class="gallery-dialog__title"><?php echo esc_html( $args['title'] ?? __( 'Fotos', 'lauke-tours' ) ); ?></h2>
		<p class="gallery-dialog__count" aria-live="polite"><span data-lightbox-index>1</span> / <span data-lightbox-total>1</span></p>
		<button type="button" class="icon-button" data-lightbox-close><?php echo lauke_icon( 'close', __( 'Cerrar galería', 'lauke-tours' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
	</div>
	<div class="gallery-dialog__stage">
		<button type="button" class="icon-button gallery-dialog__nav" data-lightbox-prev><?php echo lauke_icon( 'chevron-left', __( 'Foto anterior', 'lauke-tours' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		<ul class="gallery-dialog__slides"><li class="gallery-dialog__slide"><img data-lightbox-img alt=""></li></ul>
		<button type="button" class="icon-button gallery-dialog__nav" data-lightbox-next><?php echo lauke_icon( 'chevron-right', __( 'Foto siguiente', 'lauke-tours' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
	</div>
</dialog>
