<?php
/**
 * Primitive: HotelCard (handoff §6.3; Figma "Hoteles"): foto, nombre, estrellas y ubicación (sin la flecha de Figma, 2026-10-28).
 * La card completa es un único enlace. $args: lauke_get_hotel_card(). Enlace a otro dominio (sitio de hoteles):
 * misma pestaña, como el ítem "Hoteles" del menú.
 */
defined( 'ABSPATH' ) || exit;
$h = $args;
?>
<article class="hotel-card">
	<div class="hotel-card__media">
		<?php
		echo $h['image_id'] // phpcs:ignore WordPress.Security.EscapeOutput
			? wp_get_attachment_image( $h['image_id'], 'medium_large', false, array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '(max-width: 700px) 100vw, (max-width: 1150px) 50vw, 25vw' ) )
			: '<span class="media-missing" aria-hidden="true"></span>';
		?>
	</div>
	<h3 class="hotel-card__title"><a class="card-link" href="<?php echo esc_url( $h['url'] ); ?>"><?php echo esc_html( $h['title'] ); ?></a></h3>
	<?php if ( ! empty( $h['stars'] ) ) : ?>
		<p class="hotel-card__stars">
			<?php echo str_repeat( lauke_icon( 'star' ), (int) $h['stars'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<span class="sr-only"><?php echo esc_html( sprintf( /* translators: %d: categoría del hotel */ _n( '%d estrella', '%d estrellas', (int) $h['stars'], 'lauke-tours' ), (int) $h['stars'] ) ); ?></span>
		</p>
	<?php endif; ?>
	<?php if ( $h['location'] ) : // sin flecha (pedido 2026-10-28: no sumaba y parecía que faltaba algo) ?>
		<p class="hotel-card__meta"><span><?php echo esc_html( $h['location'] ); ?></span></p>
	<?php endif; ?>
</article>
