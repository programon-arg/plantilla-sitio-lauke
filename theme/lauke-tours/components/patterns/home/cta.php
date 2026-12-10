<?php
/** Pattern: CTA final con fotografía. $args: eyebrow, title, image_id, primary, secondary. */
defined( 'ABSPATH' ) || exit;
?>
<section class="section section--warm" aria-labelledby="home-cta-title">
	<div class="wrap">
		<div class="cta-banner">
			<?php echo wp_get_attachment_image( $args['image_id'], 'full', false, array( 'alt' => '', 'loading' => 'lazy', 'class' => 'cta-banner__media', 'sizes' => '(max-width: 1344px) 100vw, 1280px' ) ); ?>
			<div class="cta-banner__content">
				<p class="eyebrow"><?php echo esc_html( $args['eyebrow'] ); ?></p>
				<h2 id="home-cta-title"><?php echo esc_html( $args['title'] ); ?></h2>
				<?php foreach ( $args['text'] ?? array() as $paragraph ) : // texto SEO "Descubre Mendoza" (auditoría SEO 2026-11-12) ?>
					<p class="cta-banner__text"><?php echo esc_html( $paragraph ); ?></p>
				<?php endforeach; ?>
				<div class="cta-banner__actions">
					<?php lauke_primitive( 'button', array( 'label' => $args['primary']['label'], 'url' => $args['primary']['url'] ) ); ?>
					<?php lauke_primitive( 'button', array( 'label' => $args['secondary']['label'], 'url' => $args['secondary']['url'], 'variant' => 'outline', 'attrs' => array( 'class' => 'button--on-dark', 'target' => '_blank', 'rel' => 'noopener' ) ) ); ?>
				</div>
			</div>
		</div>
	</div>
</section>
