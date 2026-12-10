<?php
/**
 * Pattern: "Viví Mendoza a tu manera" (Figma "Catálogo 02", decisión 3). $args['items']: [{title,url,image_id}].
 * Opcionales (mismo bloque para las actividades de Aventura): id, eyebrow, title, columns (3|4).
 */
defined( 'ABSPATH' ) || exit;
if ( empty( $args['items'] ) ) {
	return;
}
?>
<?php
$id      = $args['id'] ?? 'catalog-explore-title';
$columns = 3 === (int) ( $args['columns'] ?? 4 ) ? 3 : 4;
?>
<section class="section section--warm catalog-explore" aria-labelledby="<?php echo esc_attr( $id ); ?>">
	<div class="wrap">
		<?php lauke_primitive( 'section-heading', array( 'id' => $id, 'eyebrow' => $args['eyebrow'] ?? __( 'Conocé más', 'lauke-tours' ), 'title' => $args['title'] ?? sprintf( /* translators: %s: destino */ __( 'Viví %s a tu manera', 'lauke-tours' ), lauke_destino() ) ) ); ?>
		<ul class="card-grid card-grid--<?php echo esc_attr( (string) $columns ); ?>">
			<?php foreach ( $args['items'] as $item ) : ?>
				<li class="explore-card">
					<div class="explore-card__media">
						<?php
						// La tarjeta es 4:3 y la foto la cubre (cover): una panorámica se ve más ancha que la tarjeta. `sizes` con
						// ese ancho real; si no, el navegador baja una versión chica y la estira (como en las categorías del inicio).
						$meta  = $item['image_id'] ? wp_get_attachment_metadata( $item['image_id'] ) : array();
						$scale = ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ? max( 1, ( $meta['width'] / $meta['height'] ) / ( 4 / 3 ) ) : 1;
						$sizes = sprintf( '(max-width: 700px) %dvw, %dvw', round( 100 * $scale ), round( ( 3 === $columns ? 33 : 25 ) * $scale ) );
						add_filter( 'wp_img_tag_add_auto_sizes', '__return_false' );
						echo $item['image_id'] ? wp_get_attachment_image( $item['image_id'], 'large', false, array( 'alt' => '', 'loading' => 'lazy', 'sizes' => $sizes ) ) : '<span class="media-missing" aria-hidden="true"></span>'; // phpcs:ignore WordPress.Security.EscapeOutput
						remove_filter( 'wp_img_tag_add_auto_sizes', '__return_false' );
						?>
					</div>
					<a class="card-link explore-card__link" href="<?php echo esc_url( $item['url'] ); ?>"><span><?php echo esc_html( $item['title'] ); ?></span><?php echo lauke_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
