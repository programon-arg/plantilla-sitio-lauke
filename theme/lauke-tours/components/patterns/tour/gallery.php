<?php
/**
 * Pattern: galería de la ficha (1 grande + 4). Con video (archivo o YouTube), el video ocupa el primer recuadro de la
 * derecha (pedido 2026-11-19; antes, el último) con el ícono de play. Cada recuadro abre el visor (tour/gallery-dialog)
 * en esa posición; el visor sigue el mismo orden.
 */
defined( 'ABSPATH' ) || exit;

$images = $args['images'];
$video  = $args['video'] ?? null;
// Orden: foto principal, video, resto de las fotos (mismo orden que el visor).
$items = array_map( static fn( $img ) => array( 'image' => $img ), $images );
if ( $video ) {
	array_splice( $items, min( 1, count( $items ) ), 0, array( array( 'video' => $video ) ) );
}
$total = count( $items );
if ( ! $total ) {
	echo '<div class="tour-gallery tour-gallery--empty"><span class="media-missing" aria-hidden="true"></span></div>';
	return;
}
$photo = 0;
?>
<div class="tour-gallery<?php echo $video ? ' tour-gallery--video' : ''; ?>" data-count="<?php echo (int) min( $total, 5 ); ?>">
	<?php foreach ( array_slice( $items, 0, 5 ) as $i => $item ) : ?>
		<?php if ( isset( $item['video'] ) ) : ?>
			<button type="button" class="tour-gallery__item tour-gallery__item--video" data-gallery-open="<?php echo (int) $i; ?>">
				<?php if ( 'youtube' === ( $video['type'] ?? '' ) ) : ?>
					<img src="<?php echo esc_url( $video['thumb'] ); ?>" alt="" loading="lazy" decoding="async" data-fallback="<?php echo esc_url( $video['thumb_sd'] ); ?>" onerror="if(this.dataset.fallback&&this.src!==this.dataset.fallback){this.src=this.dataset.fallback}">
				<?php else : ?>
					<video src="<?php echo esc_url( $video['url'] ); ?>#t=0.5" preload="metadata" muted playsinline aria-hidden="true" tabindex="-1"></video>
				<?php endif; ?>
				<span class="tour-gallery__play"><?php echo lauke_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				<span class="sr-only"><?php echo esc_html( sprintf( /* translators: %s: tour */ __( 'Ver video de %s', 'lauke-tours' ), $args['title'] ) ); ?></span>
			</button>
		<?php else : ?>
			<button type="button" class="tour-gallery__item" data-gallery-open="<?php echo (int) $i; ?>">
				<?php
				echo wp_get_attachment_image( $item['image'], 0 === $i ? 'large' : 'medium_large', false, array( // phpcs:ignore WordPress.Security.EscapeOutput
					'alt'     => '',
					'loading' => 0 === $i ? 'eager' : 'lazy',
					'sizes'   => 0 === $i ? '(max-width: 1150px) 100vw, 40vw' : '(max-width: 1150px) 50vw, 20vw',
				) );
				?>
				<span class="sr-only">
					<?php
					/* translators: 1: número de foto, 2: total, 3: tour */
					echo esc_html( sprintf( __( 'Ver foto %1$d de %2$d de %3$s', 'lauke-tours' ), ++$photo, count( $images ), $args['title'] ) );
					?>
				</span>
			</button>
		<?php endif; ?>
	<?php endforeach; ?>
	<?php if ( $total > 1 ) : ?>
		<button type="button" class="button button--outline tour-gallery__all" data-gallery-open="0">
			<?php echo lauke_icon( 'images' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<span><?php esc_html_e( 'Ver todas las fotos', 'lauke-tours' ); ?></span>
		</button>
	<?php endif; ?>
</div>
