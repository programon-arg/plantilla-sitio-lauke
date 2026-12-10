<?php
/**
 * Pattern: "Otros destinos para seguir viajando." (Figma › Home: fila de tarjetas a todo el ancho, sin flechas).
 * $args: eyebrow, title, lead, items[{name,site,url,image}].
 * Marquee continuo e infinito (carousel.js duplica las tarjetas): se mueve solo, se puede deslizar, scrollear o
 * arrastrar, y se frena con el mouse encima o con el foco. Con "reducir movimiento" no se mueve solo. Sin JS es una
 * fila con scroll horizontal.
 */
defined( 'ABSPATH' ) || exit;
if ( empty( $args['items'] ) ) {
	return;
}
?>
<section class="section section--warm home-destinations" aria-labelledby="home-destinations-title" data-marquee>
	<div class="wrap">
		<?php lauke_primitive( 'section-heading', $args + array( 'id' => 'home-destinations-title' ) ); ?>
	</div>
	<ul class="marquee" data-marquee-track tabindex="0" aria-label="<?php esc_attr_e( 'Otros destinos', 'lauke-tours' ); ?>">
		<?php foreach ( $args['items'] as $d ) : ?>
			<li class="marquee__item">
				<article class="destination-card">
					<img class="destination-card__media" src="<?php echo esc_url( $d['image'] ); ?>" srcset="<?php echo esc_attr( lauke_theme_img_srcset( $d['image'] ) ); ?>" sizes="(max-width: 700px) 80vw, 44vw" alt="" loading="lazy" width="1200" height="800">
					<div class="destination-card__body">
						<h3 class="destination-card__title">
							<?php if ( $d['url'] ) : ?>
								<a class="card-link" href="<?php echo esc_url( $d['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $d['name'] ); ?><span class="sr-only"> (<?php esc_html_e( 'se abre en una pestaña nueva', 'lauke-tours' ); ?>)</span></a>
							<?php else : ?>
								<?php echo esc_html( $d['name'] ); ?>
							<?php endif; ?>
						</h3>
						<?php if ( $d['url'] ) : ?>
							<span class="destination-card__more" aria-hidden="true"><?php /* translators: %s: sitio */ echo esc_html( sprintf( __( 'Conocé %s', 'lauke-tours' ), $d['site'] ) ); ?> →</span>
						<?php endif; ?>
					</div>
				</article>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
