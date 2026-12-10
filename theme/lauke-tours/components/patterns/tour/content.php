<?php
/**
 * Pattern: contenido de la ficha. Orden y textos de Figma "Ficha": experiencia, incluye, paso a paso,
 * información adicional, políticas (pedido del cliente: debajo de información), FAQ, reseñas. Navegación sticky a las secciones presentes.
 *
 * Los bloques con `data-more="N"` muestran N elementos y un "Ver más" (lo arma tour.js; sin JS se ve todo).
 * Copys del diseño no aplicados (ver README ⚠): antetítulo "Antes de navegar" y rótulos por paso.
 */
defined( 'ABSPATH' ) || exit;

$sections = array_filter( array(
	'incluye'     => ( $args['included'] || $args['excluded'] ) ? array( 'icon' => 'shield-check', 'label' => __( 'Incluye', 'lauke-tours' ) ) : null,
	'itinerario'  => $args['itinerary'] ? array( 'icon' => 'route', 'label' => __( 'Itinerario', 'lauke-tours' ) ) : null,
	'informacion' => $args['info'] ? array( 'icon' => 'info', 'label' => __( 'Información', 'lauke-tours' ) ) : null,
	// Política de cancelación debajo de Información adicional (revisión cliente #1, T6).
	'politicas'   => '' !== trim( wp_strip_all_tags( $args['policies'] ) ) ? array( 'icon' => 'calendar-x', 'label' => __( 'Cancelación', 'lauke-tours' ) ) /* cortas: la fila entra entera en compu (2026-11-04); el título de la sección sigue completo */ : null,
	'preguntas'   => $args['faqs'] ? array( 'icon' => 'question', 'label' => __( 'Preguntas', 'lauke-tours' ) ) : null,
) );
$heading = static function ( string $id, string $eyebrow, string $title ): void {
	printf(
		'<div class="tour-section__head">%s<h2 id="%s-title">%s</h2></div>',
		'' !== $eyebrow ? '<p class="eyebrow">' . esc_html( $eyebrow ) . '</p>' : '',
		esc_attr( $id ),
		esc_html( $title )
	);
};
$more_label = esc_attr__( 'Ver más', 'lauke-tours' );
$less_label = esc_attr__( 'Ver menos', 'lauke-tours' );
?>
<?php if ( $sections ) : ?>
	<nav class="tour-nav" aria-label="<?php esc_attr_e( 'Contenido del tour', 'lauke-tours' ); ?>">
		<ul>
			<?php foreach ( $sections as $id => $s ) : ?>
				<li><a href="#tour-<?php echo esc_attr( $id ); ?>"><?php echo lauke_icon( $s['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $s['label'] ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</nav>
<?php endif; ?>

<div class="tour-sections" data-more-label="<?php echo $more_label; // phpcs:ignore WordPress.Security.EscapeOutput ?>" data-less-label="<?php echo $less_label; // phpcs:ignore WordPress.Security.EscapeOutput ?>">
	<?php if ( '' !== trim( wp_strip_all_tags( $args['description'] ) ) ) : ?>
		<section class="tour-section tour-intro" aria-labelledby="tour-experiencia-title">
			<h2 id="tour-experiencia-title" class="eyebrow"><?php esc_html_e( 'La experiencia', 'lauke-tours' ); ?></h2>
			<div class="prose"><?php echo wp_kses_post( $args['description'] ); ?></div>
		</section>
	<?php endif; ?>

	<?php if ( isset( $sections['incluye'] ) ) : ?>
		<section id="tour-incluye" class="tour-section" aria-labelledby="tour-incluye-title">
			<?php $heading( 'tour-incluye', __( 'Todo lo esencial', 'lauke-tours' ), __( 'Qué incluye la experiencia.', 'lauke-tours' ) ); ?>
			<div class="inclusion-grid">
				<?php if ( $args['included'] ) : ?>
					<div class="inclusion inclusion--in">
						<h3><?php esc_html_e( 'Incluido', 'lauke-tours' ); ?></h3>
						<ul class="check-list" data-more="5">
							<?php foreach ( $args['included'] as $item ) : ?>
								<li><span class="check-list__mark" aria-hidden="true"><?php echo lauke_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php echo esc_html( $item ); ?></li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>
				<?php if ( $args['excluded'] ) : ?>
					<div class="inclusion inclusion--out">
						<h3><?php esc_html_e( 'No incluido', 'lauke-tours' ); ?></h3>
						<ul class="check-list check-list--out" data-more="5">
							<?php foreach ( $args['excluded'] as $item ) : ?>
								<li><span class="check-list__mark" aria-hidden="true"><?php echo lauke_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php echo esc_html( $item ); ?></li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( isset( $sections['itinerario'] ) ) : ?>
		<section id="tour-itinerario" class="tour-section" aria-labelledby="tour-itinerario-title">
			<?php $heading( 'tour-itinerario', __( 'Paso a paso', 'lauke-tours' ), __( 'Así se vive la experiencia.', 'lauke-tours' ) ); ?>
			<ol class="timeline">
				<?php foreach ( $args['itinerary'] as $i => $step ) : ?>
					<li class="timeline__step">
						<span class="timeline__n" aria-hidden="true"><?php echo esc_html( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
						<p class="timeline__text"><?php echo esc_html( $step ); ?></p>
					</li>
				<?php endforeach; ?>
			</ol>
		</section>
	<?php endif; ?>

	<?php if ( isset( $sections['informacion'] ) ) : ?>
		<section id="tour-informacion" class="tour-section" aria-labelledby="tour-informacion-title">
			<?php $heading( 'tour-informacion', '', __( 'Información adicional.', 'lauke-tours' ) ); ?>
			<ul class="info-list" data-more="3">
				<?php foreach ( $args['info'] as $item ) : ?>
					<li><span class="check-list__mark" aria-hidden="true"><?php echo lauke_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php echo esc_html( $item ); ?></li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>

	<?php if ( isset( $sections['politicas'] ) ) : ?>
		<section id="tour-politicas" class="tour-section" aria-labelledby="tour-politicas-title">
			<?php $heading( 'tour-politicas', __( 'Cambios de planes', 'lauke-tours' ), __( 'Política de cancelación.', 'lauke-tours' ) ); ?>
			<div class="prose policy-box" data-collapse><?php echo wp_kses_post( wpautop( $args['policies'] ) ); ?></div>
		</section>
	<?php endif; ?>

	<?php if ( isset( $sections['preguntas'] ) ) : ?>
		<section id="tour-preguntas" class="tour-section" aria-labelledby="tour-preguntas-title">
			<?php $heading( 'tour-preguntas', __( 'Lo que querés saber', 'lauke-tours' ), __( 'Preguntas frecuentes.', 'lauke-tours' ) ); ?>
			<div class="faq">
				<?php foreach ( $args['faqs'] as $faq ) : ?>
					<details class="faq__item">
						<summary><span><?php echo esc_html( $faq['question'] ); ?></span><?php echo lauke_icon( 'plus', '', 'faq__icon' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></summary>
						<div class="faq__answer">
							<?php if ( ! empty( $faq['list'] ) ) : ?>
								<ul><?php foreach ( $faq['answer'] as $line ) : ?><li><?php echo esc_html( $line ); ?></li><?php endforeach; ?></ul>
							<?php else : ?>
								<?php foreach ( $faq['answer'] as $line ) : ?><p><?php echo esc_html( $line ); ?></p><?php endforeach; ?>
							<?php endif; ?>
						</div>
					</details>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $args['reviews'] ) : ?>
		<section id="tour-resenas" class="tour-section" aria-labelledby="tour-resenas-title">
			<?php $heading( 'tour-resenas', __( 'Reseñas', 'lauke-tours' ), $args['reviews_title'] ?? __( 'Lo que cuentan nuestros clientes', 'lauke-tours' ) ); ?>
			<?php if ( ! empty( $args['reviews_summary'] ) ) : // reseñas propias del tour: promedio y cantidad ?>
				<p class="review-summary"><?php echo lauke_icon( 'star' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $args['reviews_summary'] ); ?></p>
			<?php endif; ?>
			<ul class="review-list" data-more="3">
				<?php foreach ( $args['reviews'] as $r ) : ?>
					<li class="review">
						<p class="review__stars" role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: estrellas */ __( '%d de 5 estrellas', 'lauke-tours' ), $r['rating'] ) ); ?>">
							<?php echo str_repeat( lauke_icon( 'star' ), $r['rating'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						</p>
						<p class="review__text"><?php echo nl2br( esc_html( $r['text'] ) ); ?></p>
						<p class="review__author">
							<?php echo $r['image_id'] ? wp_get_attachment_image( $r['image_id'], 'thumbnail', false, array( 'alt' => '', 'class' => 'review__avatar', 'loading' => 'lazy' ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<span><?php echo esc_html( $r['name'] ); ?></span>
							<?php if ( ! empty( $r['date'] ) ) : // reseña de quien hizo el tour (enlace firmado del pedido) ?>
								<span class="review__meta"><?php echo esc_html( $r['date'] ); ?> · <?php esc_html_e( 'Compra verificada', 'lauke-tours' ); ?></span>
							<?php endif; ?>
						</p>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>

</div>
