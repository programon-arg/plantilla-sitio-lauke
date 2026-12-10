<?php
/**
 * Pattern: "Ya lo vivieron con nosotros." (Figma › Home). $args: title, rating, count, url (opiniones en Google),
 * items[{name,text,stars}] (Google vía plugin o CPT `resenas`). Figma: fila a todo el ancho, sin flechas; carousel.js
 * la hace infinita y arrastrable; desde el 2026-10-28 también se mueve sola, lento (pedido del equipo), y se frena con el
 * mouse encima o el foco adentro; no se mueve con "reducir movimiento" ni en pantallas táctiles. Puntuación y cantidad: Ajustes del sitio (sin integración con Google).
 */
defined( 'ABSPATH' ) || exit;
if ( empty( $args['items'] ) ) {
	return;
}
$stars = static function ( float $n ): string {
	$out = '';
	for ( $i = 1; $i <= 5; $i++ ) {
		$out .= '<span class="review-stars__star' . ( $n >= $i ? ' is-full' : ( $n >= $i - .5 ? ' is-half' : '' ) ) . '">★</span>';
	}
	return '<span class="review-stars" aria-hidden="true">' . $out . '</span>';
};
?>
<section class="section section--warm home-reviews" aria-labelledby="home-reviews-title" data-marquee data-marquee-speed="24">
	<div class="wrap">
		<div class="home-reviews__head">
			<?php echo wp_get_attachment_image( (int) apply_filters( 'lauke_google_logo_id', lauke_site_image( 'logo_google' ) ), 'medium', false, array( 'class' => 'home-reviews__google', 'alt' => 'Google', 'loading' => 'lazy' ) ); // Google-Logo.png (home anterior) ?>
			<h2 id="home-reviews-title"><?php echo esc_html( $args['title'] ); ?></h2>
			<?php if ( $args['rating'] ) : ?>
				<p class="home-reviews__score">
					<strong><?php echo esc_html( $args['rating'] ); ?></strong>
					<?php echo $stars( (float) str_replace( ',', '.', $args['rating'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php
					/* translators: 1: puntuación, 2: cantidad de opiniones */
					$label = $args['count'] ? sprintf( __( '%1$s de 5 en Google, %2$s opiniones', 'lauke-tours' ), $args['rating'], $args['count'] ) : '';
					$text  = $args['count'] ? sprintf( /* translators: %s: cantidad */ __( '%s opiniones', 'lauke-tours' ), $args['count'] ) : '';
					?>
					<?php if ( $text ) : ?>
						<?php if ( $args['url'] ) : ?>
							<a href="<?php echo esc_url( $args['url'] ); ?>" target="_blank" rel="noopener"><span aria-hidden="true"><?php echo esc_html( $text ); ?></span><span class="sr-only"><?php echo esc_html( $label ); ?> <?php esc_html_e( '(se abre en una pestaña nueva)', 'lauke-tours' ); ?></span></a>
						<?php else : ?>
							<span aria-hidden="true"><?php echo esc_html( $text ); ?></span><span class="sr-only"><?php echo esc_html( $label ); ?></span>
						<?php endif; ?>
					<?php endif; ?>
				</p>
			<?php endif; ?>
		</div>
	</div>
	<ul class="marquee home-reviews__track" data-marquee-track tabindex="0" aria-label="<?php esc_attr_e( 'Reseñas', 'lauke-tours' ); ?>">
		<?php foreach ( $args['items'] as $r ) : ?>
			<li class="marquee__item home-reviews__item">
				<figure class="review-card">
					<?php echo $stars( $r['stars'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<span class="sr-only"><?php /* translators: %s: estrellas */ echo esc_html( sprintf( __( '%s de 5 estrellas', 'lauke-tours' ), $r['stars'] ) ); ?></span>
					<blockquote class="review-card__text"><p><?php echo esc_html( $r['text'] ); ?></p></blockquote>
					<figcaption class="review-card__author"><span class="review-card__avatar" aria-hidden="true"><?php echo esc_html( mb_strtoupper( mb_substr( $r['name'], 0, 1 ) ) ); ?></span><?php echo esc_html( $r['name'] ); ?></figcaption>
				</figure>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php if ( $args['url'] ) : // ficha de Google (Ajustes del sitio › Home) ?>
		<p class="wrap home-reviews__all"><a href="<?php echo esc_url( $args['url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Ver todas las opiniones en Google', 'lauke-tours' ); ?><span class="sr-only"> <?php esc_html_e( '(se abre en una pestaña nueva)', 'lauke-tours' ); ?></span></a></p>
	<?php endif; ?>
</section>
