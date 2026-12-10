<?php
/** Pattern: descubrimiento por categorías. $args: eyebrow, title, lead, items[{title,url,image_id}]. */
defined( 'ABSPATH' ) || exit;
if ( empty( $args['items'] ) ) {
	return;
}
?>
<section class="section" aria-labelledby="home-cats-title">
	<div class="wrap">
		<?php lauke_primitive( 'section-heading', $args + array( 'id' => 'home-cats-title' ) ); ?>
		<ul class="category-grid" data-reveal-stagger>
			<?php $last_index = count( $args['items'] ) - 1; ?>
			<?php foreach ( $args['items'] as $index => $c ) : ?>
				<li class="category-card">
					<?php
					// La tarjeta es vertical y la foto horizontal la cubre (cover): se ve tan ancha como alto × proporción.
					// `sizes` con ese ancho real; con "16vw" el navegador bajaba la versión de 300 px y la estiraba (pixelada).
					$meta   = $c['image_id'] ? wp_get_attachment_metadata( $c['image_id'] ) : array();
					$ratio  = ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ? max( 0.8, $meta['width'] / $meta['height'] ) : 1.5;
					$sizes  = sprintf( '(max-width: 700px) %dpx, %dpx', round( 240 * $ratio ), round( 300 * $ratio ) ); // alto de la tarjeta: ~200-240 px en celular, ~292 en compu
					if ( $index === $last_index ) { // la última puede ir a todo el ancho en tablet y celular (fila incompleta)
						$sizes = sprintf( '(max-width: 1150px) 100vw, %dpx', round( 300 * $ratio ) );
					}
					// Sin el "auto" que WordPress antepone a las imágenes diferidas (haría que el navegador use el ancho de
					// la tarjeta e ignore el ancho real de arriba).
					add_filter( 'wp_img_tag_add_auto_sizes', '__return_false' );
					echo $c['image_id'] // phpcs:ignore WordPress.Security.EscapeOutput
						? wp_get_attachment_image( $c['image_id'], 'large', false, array( 'alt' => '', 'loading' => 'lazy', 'sizes' => $sizes ) )
						: '<span class="media-missing" aria-hidden="true"></span>';
					remove_filter( 'wp_img_tag_add_auto_sizes', '__return_false' );
					?>
					<a class="card-link category-card__link" href="<?php echo esc_url( $c['url'] ); ?>">
						<span><?php echo esc_html( $c['title'] ); ?></span>
						<?php echo lauke_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
