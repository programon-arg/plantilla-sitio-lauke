<?php
/**
 * Primitive: TourCard (handoff §6.3). La card completa es un único enlace.
 * $args: array de lauke_get_tour_card().
 */
defined( 'ABSPATH' ) || exit;
$t = $args;
?>
<article class="tour-card">
	<div class="tour-card__media">
		<?php
		$sizes  = '(max-width: 700px) 100vw, (max-width: 1150px) 50vw, 25vw';
		$images = array_values( array_filter( (array) ( $t['images'] ?? array() ) ) );
		?>
		<?php if ( count( $images ) > 1 ) : ?>
			<?php
			// Fotos deslizables (revisión cliente #1, H17): con el dedo, la rueda horizontal o las flechas (media.js). Son un
			// agregado visual: para teclado y lector de pantalla la tarjeta sigue siendo un solo enlace (el título), así
			// que fotos, flechas y "Ver las N fotos" quedan fuera del orden de tabulación y ocultas al lector.
			?>
			<ul class="tour-card__photos" data-card-photos aria-hidden="true">
				<?php $last_html = ''; ?>
				<?php foreach ( $images as $i => $img ) : ?>
					<?php
					$html = wp_get_attachment_image( $img, 'medium_large', false, array( 'alt' => '', 'loading' => 'lazy', 'sizes' => $sizes ) );
					// De la 2.ª foto en adelante, sin src: se cargan al interactuar con la tarjeta (media.js). Si no, el
					// navegador bajaba las 4 de cada tarjeta visible (44 imágenes al abrir /todos/ en vez de 12).
					if ( $i > 0 ) {
						$html = str_replace( array( ' src=', ' srcset=' ), array( ' data-src=', ' data-srcset=' ), $html );
					}
					?>
					<li><a href="<?php echo esc_url( $t['url'] ); ?>" tabindex="-1"><?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput ?></a></li>
					<?php $last_html = $html; ?>
				<?php endforeach; ?>
				<li class="tour-card__all">
					<a href="<?php echo esc_url( $t['url'] ); ?>" tabindex="-1"><?php // a la ficha, sin abrir la galería (pedido 2026-10-28) ?>
						<?php // Fondo: la última foto, desenfocada. Mismo archivo y tamaño que la diapositiva anterior: sale de la caché. ?>
						<?php echo $last_html; // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<?php echo lauke_icon( 'images' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<span><?php /* translators: %d: cantidad de fotos */ echo esc_html( sprintf( _n( 'Ver la foto', 'Ver las %d fotos', (int) $t['images_total'], 'lauke-tours' ), (int) $t['images_total'] ) ); ?></span>
					</a>
				</li>
			</ul>
			<button type="button" class="tour-card__step tour-card__step--prev" data-card-step="-1" tabindex="-1" aria-hidden="true"><?php echo lauke_icon( 'chevron-left' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			<button type="button" class="tour-card__step tour-card__step--next" data-card-step="1" tabindex="-1" aria-hidden="true"><?php echo lauke_icon( 'chevron-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			<span class="tour-card__dots" aria-hidden="true"><?php echo str_repeat( '<i></i>', count( $images ) + 1 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
		<?php else : ?>
			<?php
			echo $t['image_id'] // phpcs:ignore WordPress.Security.EscapeOutput
				? wp_get_attachment_image( $t['image_id'], 'medium_large', false, array( 'alt' => '', 'loading' => 'lazy', 'sizes' => $sizes ) )
				: '<span class="media-missing" aria-hidden="true"></span>';
			?>
		<?php endif; ?>
		<?php if ( $t['badge'] ) : ?><span class="tour-card__badge"><?php echo esc_html( $t['badge'] ); ?></span><?php endif; ?>
	</div>
	<div class="tour-card__body">
		<?php if ( $t['location'] || $t['duration'] || ! empty( $t['type'] ) ) : ?>
			<p class="tour-card__meta">
				<?php if ( $t['location'] ) : ?><span><?php echo lauke_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $t['location'] ); ?></span><?php endif; ?>
				<?php if ( $t['duration'] ) : ?><span><?php echo lauke_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $t['duration'] ); ?></span><?php endif; ?>
				<?php if ( ! empty( $t['type'] ) ) : ?><span><?php echo lauke_icon( 'users' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $t['type'] ); ?></span><?php endif; ?>
			</p>
		<?php endif; ?>
		<h3 class="tour-card__title"><a class="card-link" href="<?php echo esc_url( $t['url'] ); ?>"><?php echo esc_html( $t['title'] ); ?></a></h3>
		<div class="tour-card__foot">
			<p class="tour-card__price">
				<span class="tour-card__price-label"><?php echo esc_html( $t['price_label'] ); ?></span>
				<strong><?php echo esc_html( $t['price'] ?: __( 'Consultar precio', 'lauke-tours' ) ); ?></strong>
			</p>
			<span class="tour-card__go" aria-hidden="true"><?php echo lauke_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
		</div>
	</div>
</article>
