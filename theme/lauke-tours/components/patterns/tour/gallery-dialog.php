<?php
/**
 * Pattern: visor de imágenes (+ video en la segunda posición, igual que la galería) de la ficha. Modal accesible
 * (handoff §6.7). El video de YouTube se carga recién al mostrarlo (tour.js pone el src y lo saca al salir: se detiene).
 */
defined( 'ABSPATH' ) || exit;

$images = $args['images'];
$video  = $args['video'] ?? null;
$items  = array_map( static fn( $img ) => array( 'image' => $img ), $images );
if ( $video ) {
	array_splice( $items, min( 1, count( $items ) ), 0, array( array( 'video' => $video ) ) );
}
$total = count( $items );
if ( ! $total ) {
	return;
}
?>
<dialog class="gallery-dialog" aria-labelledby="gallery-dialog-title" data-gallery-dialog>
	<div class="gallery-dialog__bar">
		<h2 id="gallery-dialog-title" class="gallery-dialog__title"><?php echo esc_html( $args['title'] ); ?></h2>
		<p class="gallery-dialog__count" aria-live="polite"><span data-gallery-index>1</span> / <?php echo (int) $total; ?></p>
		<button type="button" class="icon-button" data-gallery-close><?php echo lauke_icon( 'close', __( 'Cerrar galería', 'lauke-tours' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
	</div>
	<div class="gallery-dialog__stage">
		<button type="button" class="icon-button gallery-dialog__nav" data-gallery-prev><?php echo lauke_icon( 'chevron-left', __( 'Foto anterior', 'lauke-tours' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		<ul class="gallery-dialog__slides">
			<?php foreach ( $items as $item ) : ?>
				<li class="gallery-dialog__slide" data-gallery-slide hidden>
					<?php if ( isset( $item['video'] ) && 'youtube' === ( $video['type'] ?? '' ) ) : ?>
						<div class="gallery-dialog__video">
							<iframe data-src="<?php echo esc_url( $video['embed'] ); ?>" title="<?php echo esc_attr( sprintf( /* translators: %s: tour */ __( 'Video de %s', 'lauke-tours' ), $args['title'] ) ); ?>" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
						</div>
					<?php elseif ( isset( $item['video'] ) ) : ?>
						<video controls preload="none" playsinline<?php echo ! empty( $video['width'] ) && ! empty( $video['height'] ) ? ' width="' . (int) $video['width'] . '" height="' . (int) $video['height'] . '"' : ''; ?>>
							<source src="<?php echo esc_url( $video['url'] ); ?>" type="<?php echo esc_attr( $video['mime'] ?? 'video/mp4' ); ?>">
						</video>
					<?php else : ?>
						<?php
						echo wp_get_attachment_image( $item['image'], 'full', false, array( // phpcs:ignore WordPress.Security.EscapeOutput
							'alt'     => (string) get_post_meta( $item['image'], '_wp_attachment_image_alt', true ),
							'loading' => 'lazy',
							'sizes'   => '100vw',
						) );
						?>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<button type="button" class="icon-button gallery-dialog__nav" data-gallery-next><?php echo lauke_icon( 'chevron-right', __( 'Foto siguiente', 'lauke-tours' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
	</div>
</dialog>
