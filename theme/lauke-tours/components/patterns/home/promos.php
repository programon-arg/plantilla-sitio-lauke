<?php
/**
 * Pattern: slider de promociones (Figma › Home; desde la revisión del cliente #1 va debajo de la grilla de tours, con
 * título). $args: eyebrow, title, lead, items[{desktop, mobile, url, alt}] del CPT `promociones`. Imagen de computadora y de celular con <picture>. Infinito (después de la última
 * vuelve a la primera) y sin autoplay (WCAG 2.2.2): se avanza con los puntos de Figma, deslizando o con el teclado.
 * En computadora, además, flechas a los costados (pedido de Kevin 2026-11-18; mismo botón que el carrusel de hoteles).
 * carousel.js arma los puntos y el bucle; sin JS es una lista con scroll horizontal.
 */
defined( 'ABSPATH' ) || exit;
if ( empty( $args['items'] ) ) {
	return;
}
?>
<section class="section section--tight home-promos" aria-labelledby="home-promos-title">
	<div class="wrap">
		<?php lauke_primitive( 'section-heading', $args + array( 'id' => 'home-promos-title', 'align' => 'start' ) ); ?>
		<div class="home-promos__frame">
		<ul class="carousel home-promos__track" id="home-promos" data-slider tabindex="0" aria-label="<?php esc_attr_e( 'Promociones', 'lauke-tours' ); ?>">
			<?php foreach ( $args['items'] as $i => $promo ) : ?>
				<li class="carousel__item home-promos__item<?php echo $promo['desktop'] ? '' : ' home-promos__item--mobile-only'; ?>">
					<?php
					$desktop = $promo['desktop'] ? wp_get_attachment_image_src( $promo['desktop'], 'full' ) : false;
					$img     = wp_get_attachment_image( $promo['mobile'], 'large', false, array( 'alt' => $promo['alt'], 'loading' => $i ? 'lazy' : 'eager', 'class' => 'home-promos__img' ) );
					// Computadora: srcset con los tamaños generados (no solo el original de 2000px); la pieza ocupa el ancho del contenedor.
					$set     = $desktop ? ( wp_get_attachment_image_srcset( $promo['desktop'], 'full' ) ?: esc_url( $desktop[0] ) ) : '';
					$picture = '<picture>' . ( $desktop ? '<source media="(min-width: 701px)" srcset="' . esc_attr( $set ) . '" sizes="(min-width: 1360px) 1280px, 94vw" width="' . (int) $desktop[1] . '" height="' . (int) $desktop[2] . '">' : '' ) . $img . '</picture>';
					// GIF animado de celular con versión en video (lauke_gif_video()): video en vez del GIF. Sin autoplay en el
					// HTML: carousel.js lo reproduce mientras se ve (y nunca con "reducir movimiento"); antes, el póster.
					if ( $promo['video'] ) {
						$meta  = wp_get_attachment_metadata( $promo['mobile'] );
						// Nombre accesible en el contenedor (role="img" no está permitido en <video>); el video, decorativo.
						$video = '<span class="home-promos__video-wrap" role="img" aria-label="' . esc_attr( $promo['alt'] ) . '"><video class="home-promos__img home-promos__video" muted loop playsinline preload="none" data-promo-video aria-hidden="true"'
							. ( $promo['video']['poster'] ? ' poster="' . esc_url( $promo['video']['poster'] ) . '"' : '' )
							. ' width="' . (int) ( $meta['width'] ?? 0 ) . '" height="' . (int) ( $meta['height'] ?? 0 ) . '">'
							. '<source src="' . esc_url( $promo['video']['mp4'] ) . '" type="video/mp4"></video></span>';
						$picture = $desktop ? '<span class="home-promos__desktop">' . $picture . '</span><span class="home-promos__mobile">' . $video . '</span>' : $video;
					}
					echo $promo['url'] ? '<a class="home-promos__link" href="' . esc_url( $promo['url'] ) . '"' . ( str_contains( $promo['url'], 'wa.me' ) || ! str_contains( $promo['url'], (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ? ' target="_blank" rel="noopener"' : '' ) . '>' . $picture . '</a>' : $picture; // phpcs:ignore WordPress.Security.EscapeOutput
					?>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php lauke_primitive( 'carousel-controls', array( 'track' => 'home-promos', 'slider' => true, 'prev_label' => __( 'Promoción anterior', 'lauke-tours' ), 'next_label' => __( 'Promoción siguiente', 'lauke-tours' ) ) ); ?>
		</div>
		<?php /* translators: %d: número de promoción */ ?>
		<div class="slider-dots" data-slider-dots="home-promos" data-label="<?php esc_attr_e( 'Ver la promoción %d', 'lauke-tours' ); ?>" role="group" aria-label="<?php esc_attr_e( 'Elegir promoción', 'lauke-tours' ); ?>" hidden></div>
	</div>
</section>
