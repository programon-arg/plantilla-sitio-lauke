<?php
/** Pattern: Hero del Home. $args: eyebrow, title[2], lead, image_id, cta, secondary. */
defined( 'ABSPATH' ) || exit;
?>
<section class="home-hero" aria-labelledby="home-hero-title">
	<div class="home-hero__media">
		<?php echo wp_get_attachment_image( $args['image_id'], 'full', false, array( 'alt' => '', 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(max-width: 700px) 200vw, 100vw' ) ); // celular: el hero es vertical y recorta los costados (cover), la foto se ve ~2 veces el ancho de pantalla ?>
	</div>
	<div class="home-hero__content">
		<p class="eyebrow home-hero__eyebrow"><?php echo esc_html( $args['eyebrow'] ); ?></p>
		<h1 id="home-hero-title">
			<?php $last = count( $args['title'] ) - 1; ?>
			<?php foreach ( $args['title'] as $i => $line ) : ?>
				<?php // Una frase en varias líneas: el punto (naranja, Figma) solo al final de la última. ?>
				<span class="home-hero__line"><?php echo esc_html( $line ); ?><?php if ( $i === $last ) : ?><span class="accent-dot" aria-hidden="true">.</span><?php endif; ?></span>
			<?php endforeach; ?>
		</h1>
		<?php if ( ! empty( $args['lead_html'] ) ) : // texto SEO con enlaces (auditoría SEO 2026-11-12) ?>
			<p class="home-hero__lead home-hero__lead--text"><?php echo wp_kses( $args['lead_html'], array( 'a' => array( 'href' => true ), 'strong' => array() ) ); ?></p>
		<?php else : ?>
			<p class="home-hero__lead"><?php echo esc_html( $args['lead'] ); ?></p>
		<?php endif; ?>
		<div class="home-hero__actions">
			<?php lauke_primitive( 'button', array( 'label' => $args['cta']['label'], 'url' => $args['cta']['url'] ) ); ?>
			<a class="text-link home-hero__secondary" href="<?php echo esc_url( $args['secondary']['url'] ); ?>" target="_blank" rel="noopener">
				<?php echo lauke_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php echo esc_html( $args['secondary']['label'] ); ?>
				<span class="sr-only"><?php esc_html_e( '(abre WhatsApp en una pestaña nueva)', 'lauke-tours' ); ?></span>
			</a>
		</div>
	</div>
</section>
