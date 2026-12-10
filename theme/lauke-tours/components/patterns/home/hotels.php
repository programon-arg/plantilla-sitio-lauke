<?php
/** Pattern: "Encontrá tu lugar." (Figma › Home). $args: eyebrow, title, lead, all, items[HotelCard]. */
defined( 'ABSPATH' ) || exit;
if ( empty( $args['items'] ) ) {
	return;
}
?>
<section class="section section--warm" aria-labelledby="home-hotels-title">
	<div class="wrap">
		<?php lauke_primitive( 'section-heading', $args + array( 'id' => 'home-hotels-title' ) ); ?>
		<?php // Carrusel con flechas a los costados (revisión cliente #1, H8). Sin JS se recorre con scroll. ?>
		<div class="home-hotels__rail">
			<ul class="carousel carousel--4" id="home-hoteles" tabindex="0" aria-label="<?php esc_attr_e( 'Hoteles', 'lauke-tours' ); ?>">
				<?php foreach ( $args['items'] as $h ) : ?>
					<li class="carousel__item"><?php lauke_primitive( 'hotel-card', $h ); ?></li>
				<?php endforeach; ?>
			</ul>
			<?php lauke_primitive( 'carousel-controls', array( 'track' => 'home-hoteles', 'label' => __( 'hoteles', 'lauke-tours' ) ) ); ?>
		</div>
		<p class="section-end"><?php lauke_primitive( 'button', array( 'label' => $args['all']['label'], 'url' => $args['all']['url'], 'variant' => 'outline' ) ); ?></p>
	</div>
</section>
