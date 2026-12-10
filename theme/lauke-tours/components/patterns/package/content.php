<?php
/**
 * Pattern: contenido de la ficha de paquete (Figma "Paquetes 02"): intro, paso a paso, incluye,
 * información útil, política de cancelación. Sin rótulos por paso ni chips (sin datos; mismo criterio que tours).
 * Barra de secciones como la ficha de tour (revisión cliente #1, P2): mismas clases, tour.js marca la actual. Sin
 * "Preguntas frecuentes": los paquetes no tienen preguntas cargadas.
 */
defined( 'ABSPATH' ) || exit;
$name = $args['title'];
$head = static function ( string $id, string $eyebrow, string $title ): void {
	printf( '<div class="tour-section__head"><p class="eyebrow">%s</p><h2 id="%s-title">%s</h2></div>', esc_html( $eyebrow ), esc_attr( $id ), esc_html( $title ) );
};
$sections = array_filter( array(
	'itinerario'  => $args['itinerary'] ? array( 'icon' => 'route', 'label' => __( 'Itinerario', 'lauke-tours' ) ) : null,
	'incluye'     => ( $args['included'] || $args['excluded'] ) ? array( 'icon' => 'shield-check', 'label' => __( 'Incluye', 'lauke-tours' ) ) : null,
	'informacion' => $args['info'] ? array( 'icon' => 'info', 'label' => __( 'Información', 'lauke-tours' ) ) : null,
	'politicas'   => '' !== trim( wp_strip_all_tags( $args['policies'] ) ) ? array( 'icon' => 'calendar-x', 'label' => __( 'Políticas de cancelación', 'lauke-tours' ) ) : null,
) );
?>
<?php if ( count( $sections ) > 1 ) : ?>
	<nav class="tour-nav" aria-label="<?php esc_attr_e( 'Contenido del paquete', 'lauke-tours' ); ?>">
		<ul>
			<?php foreach ( $sections as $sid => $sec ) : ?>
				<li><a href="#paquete-<?php echo esc_attr( $sid ); ?>"><?php echo lauke_icon( $sec['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $sec['label'] ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</nav>
<?php endif; ?>
<div class="tour-sections" data-more-label="<?php esc_attr_e( 'Ver más', 'lauke-tours' ); ?>" data-less-label="<?php esc_attr_e( 'Ver menos', 'lauke-tours' ); ?>">
	<?php if ( $args['intro']['title'] || '' !== trim( wp_strip_all_tags( $args['intro']['html'] ) ) ) : ?>
		<section class="tour-section" aria-labelledby="pkg-intro-title">
			<?php $head( 'pkg-intro', __( 'Una escapada completa', 'lauke-tours' ), $args['intro']['title'] ?: $name ); ?>
			<div class="prose package-intro"><?php echo wp_kses_post( $args['intro']['html'] ); ?></div>
		</section>
	<?php endif; ?>

	<?php if ( $args['itinerary'] ) : ?>
		<section id="paquete-itinerario" class="tour-section" aria-labelledby="pkg-itinerario-title">
			<?php $head( 'pkg-itinerario', __( 'Paso a paso', 'lauke-tours' ), sprintf( /* translators: %s: paquete */ __( 'Así se vive %s.', 'lauke-tours' ), $name ) ); ?>
			<?php
			// Itinerario compacto (revisión del cliente #1, P4–P6): número, título, datos clave del tour y un extracto; al
			// desplegar, el texto completo, los hoteles por categoría y las fotos en grilla (visor), sin salir de la página.
			?>
			<ol class="timeline itinerary">
				<?php foreach ( $args['itinerary'] as $i => $step ) : ?>
					<li class="timeline__step">
						<span class="timeline__n" aria-hidden="true"><?php echo esc_html( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
						<div class="itinerary__day">
							<?php if ( $step['long'] ) : ?>
								<details class="itinerary__details" data-accordion>
									<summary class="itinerary__summary">
										<span class="itinerary__head">
											<h3 class="timeline__text"><?php echo esc_html( $step['title'] ); ?></h3>
											<?php if ( $step['keyline'] ) : ?><span class="itinerary__key"><?php echo esc_html( $step['keyline'] ); ?></span><?php endif; ?>
											<?php if ( $step['excerpt'] ) : ?><span class="itinerary__excerpt"><?php echo esc_html( $step['excerpt'] ); ?></span><?php endif; ?>
											<span class="itinerary__more" aria-hidden="true"><span class="itinerary__more-open"><?php esc_html_e( 'Ver detalle', 'lauke-tours' ); ?></span><span class="itinerary__more-close"><?php esc_html_e( 'Ver menos', 'lauke-tours' ); ?></span><?php echo lauke_icon( 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
										</span>
										<?php if ( ! empty( $step['images'][0]['id'] ) ) : ?>
											<span class="itinerary__thumb" aria-hidden="true"><?php echo wp_get_attachment_image( $step['images'][0]['id'], 'thumbnail', false, array( 'alt' => '', 'loading' => 'lazy' ) ); ?></span>
										<?php endif; ?>
									</summary>
									<div class="itinerary__content">
										<?php if ( $step['facts'] ) : ?>
											<dl class="itinerary__facts">
												<?php foreach ( $step['facts'] as $label => $value ) : ?><div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $value ); ?></dd></div><?php endforeach; ?>
											</dl>
										<?php endif; ?>
										<?php if ( $step['html'] ) : ?><div class="prose timeline__detail"><?php echo $step['html']; // phpcs:ignore WordPress.Security.EscapeOutput -- kses en lauke_rich_text ?></div><?php endif; ?>
										<?php foreach ( $step['hotels'] as $group ) : ?>
											<div class="itinerary__hotels">
												<p class="itinerary__stars"><span role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: estrellas */ _n( '%d estrella', '%d estrellas', $group['stars'], 'lauke-tours' ), $group['stars'] ) ); ?>"><?php echo str_repeat( lauke_icon( 'star' ), $group['stars'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span></p>
												<ul class="itinerary__hotel-list"><?php foreach ( $group['names'] as $hotel ) : ?><li><?php echo esc_html( $hotel ); ?></li><?php endforeach; ?></ul>
											</div>
										<?php endforeach; ?>
										<?php if ( $step['images'] ) : ?>
											<ul class="itinerary__photos">
												<?php foreach ( $step['images'] as $img ) : ?>
													<li>
														<a href="<?php echo esc_url( $img['id'] ? wp_get_attachment_url( $img['id'] ) : $img['src'] ); ?>" data-lightbox aria-label="<?php echo esc_attr( sprintf( /* translators: %s: título del paso */ __( 'Ampliar imagen: %s', 'lauke-tours' ), $step['title'] ) ); ?>">
															<?php echo $img['id'] ? wp_get_attachment_image( $img['id'], 'medium_large', false, array( 'alt' => $img['alt'], 'loading' => 'lazy', 'sizes' => '(max-width: 700px) 50vw, 240px' ) ) : '<img src="' . esc_url( $img['src'] ) . '" alt="' . esc_attr( $img['alt'] ) . '" loading="lazy">'; // phpcs:ignore WordPress.Security.EscapeOutput ?>
														</a>
													</li>
												<?php endforeach; ?>
											</ul>
										<?php endif; ?>
									</div>
								</details>
							<?php else : ?>
								<h3 class="timeline__text"><?php echo esc_html( $step['title'] ); ?></h3>
								<?php if ( $step['keyline'] ) : ?><p class="itinerary__key"><?php echo esc_html( $step['keyline'] ); ?></p><?php endif; ?>
								<?php if ( $step['html'] ) : ?><div class="prose timeline__detail"><?php echo $step['html']; // phpcs:ignore WordPress.Security.EscapeOutput ?></div><?php endif; ?>
							<?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ol>
		</section>
	<?php endif; ?>

	<?php if ( $args['included'] || $args['excluded'] ) : ?>
		<section id="paquete-incluye" class="tour-section" aria-labelledby="pkg-incluye-title">
			<?php $head( 'pkg-incluye', __( 'Todo lo esencial', 'lauke-tours' ), __( 'Qué incluye el paquete.', 'lauke-tours' ) ); ?>
			<div class="inclusion-grid">
				<?php foreach ( array( 'included' => __( 'Incluido', 'lauke-tours' ), 'excluded' => __( 'No incluido', 'lauke-tours' ) ) as $key => $label ) : ?>
					<?php if ( $args[ $key ] ) : ?>
						<div class="inclusion inclusion--<?php echo 'included' === $key ? 'in' : 'out'; ?>">
							<h3><?php echo esc_html( $label ); ?></h3>
							<ul class="check-list<?php echo 'excluded' === $key ? ' check-list--out' : ''; ?>">
								<?php foreach ( $args[ $key ] as $item ) : ?>
									<li>
										<span class="check-list__mark" aria-hidden="true"><?php echo lauke_icon( 'included' === $key ? 'check' : 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
										<span><strong class="check-list__title"><?php echo esc_html( $item['title'] ); ?></strong><?php if ( '' !== trim( wp_strip_all_tags( $item['text'] ) ) ) : ?><span class="check-list__text"><?php echo esc_html( lauke_plain( $item['text'] ) ); ?></span><?php endif; ?></span>
									</li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $args['info'] ) : ?>
		<section id="paquete-informacion" class="tour-section" aria-labelledby="pkg-info-title">
			<?php $head( 'pkg-info', __( 'Antes de viajar', 'lauke-tours' ), __( 'Información útil.', 'lauke-tours' ) ); ?>
			<ul class="info-list" data-more="5">
				<?php foreach ( $args['info'] as $item ) : ?>
					<li><span class="check-list__mark" aria-hidden="true"><?php echo lauke_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php echo esc_html( $item ); ?></li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>

	<?php if ( '' !== trim( wp_strip_all_tags( $args['policies'] ) ) ) : ?>
		<section id="paquete-politicas" class="tour-section package-policy" aria-labelledby="pkg-politicas-title">
			<?php $head( 'pkg-politicas', __( 'Cambios de planes', 'lauke-tours' ), __( 'Política de cancelación.', 'lauke-tours' ) ); ?>
			<div class="prose policy-box"><?php echo lauke_rich_text( $args['policies'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		</section>
	<?php endif; ?>
</div>
