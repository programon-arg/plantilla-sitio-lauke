<?php
/** Pattern: tarjetas de servicios (Figma › Home: autos, aeropuerto, viaje a medida). $args: [{icon,title,text,url,image}]. */
defined( 'ABSPATH' ) || exit;
if ( empty( $args ) ) {
	return;
}
?>
<section class="section" aria-label="<?php esc_attr_e( 'Más servicios', 'lauke-tours' ); ?>">
	<div class="wrap">
		<ul class="card-grid card-grid--3 service-cards">
			<?php foreach ( $args as $s ) : ?>
				<li>
					<article class="service-card">
						<img class="service-card__media" src="<?php echo esc_url( $s['image'] ); ?>" srcset="<?php echo esc_attr( lauke_theme_img_srcset( $s['image'] ) ); ?>" sizes="(max-width: 700px) 85vw, 33vw" alt="" loading="lazy" width="1200" height="800">
						<span class="service-card__icon" aria-hidden="true"><?php echo lauke_icon( $s['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
						<div class="service-card__body">
							<h2 class="service-card__title"><a class="card-link" href="<?php echo esc_url( $s['url'] ); ?>"><?php echo esc_html( $s['title'] ); ?></a></h2>
							<p><?php echo esc_html( $s['text'] ); ?></p>
							<span class="service-card__more" aria-hidden="true"><?php esc_html_e( 'Conocé más', 'lauke-tours' ); ?> →</span>
						</div>
					</article>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
