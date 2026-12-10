<?php
/**
 * Pattern: Gestión de viajes corporativos (/viajes-corporativos/). Sin Figma (pedido 2026-11-16, contenido del PDF del
 * cliente): mismas piezas que Tu viaje a medida y Traslados — hero con foto, fila de beneficios y cierre oscuro con
 * foto. $args: lauke_get_corporate_page().
 */
defined( 'ABSPATH' ) || exit;
$h       = $args['hero'];
$c       = $args['closing'];
$contact = static function ( array $cta ): void {
	lauke_primitive( 'button', array( 'label' => $cta['label'], 'url' => $cta['url'], 'icon' => 'mail' ) );
};
?>
<div class="transfers custom-trip corporate">
	<section class="wrap transfers-hero" aria-labelledby="corporate-title">
		<?php lauke_primitive( 'breadcrumb', array( 'items' => $args['breadcrumb'] ) ); ?>
		<div class="transfers-hero__grid">
			<div class="transfers-hero__text">
				<h1 id="corporate-title" class="transfers-hero__title"><?php echo esc_html( $h['title'] ); ?></h1>
				<p class="lead custom-trip__subtitle"><?php echo esc_html( $h['subtitle'] ); ?></p>
				<p class="custom-trip__text"><?php echo esc_html( $h['text'] ); ?></p>
				<div class="transfers-hero__actions"><?php $contact( $h['cta'] ); ?></div>
			</div>
			<figure class="transfers-hero__media">
				<?php echo wp_get_attachment_image( $h['image_id'], 'large', false, array( 'alt' => '', 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(max-width: 960px) 100vw, 640px' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</figure>
		</div>
		<h2 class="sr-only"><?php esc_html_e( 'Qué ofrecemos a las empresas', 'lauke-tours' ); ?></h2>
		<ul class="transfers-features transfers-features--3">
			<?php foreach ( $args['features'] as $f ) : ?>
				<li class="transfers-feature">
					<span class="icon-badge"><?php echo lauke_icon( $f['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<span><strong><?php echo esc_html( $f['title'] ); ?></strong><small><?php echo esc_html( $f['text'] ); ?></small></span>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>

	<section class="wrap transfers-closing-wrap custom-trip__closing" aria-labelledby="corporate-closing-title">
		<div class="transfers-closing">
			<div class="transfers-closing__media"><?php echo wp_get_attachment_image( $c['image_id'], 'large', false, array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '(max-width: 960px) 100vw, 680px' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<div class="transfers-closing__text">
				<h2 id="corporate-closing-title" class="transfers-closing__title"><?php echo esc_html( $c['title'] ); ?></h2>
				<p><?php echo esc_html( $c['text'] ); ?></p>
				<p class="corporate__destinations"><?php echo esc_html( $c['destinations'] ); ?></p>
				<?php $contact( $c['cta'] ); ?>
			</div>
		</div>
	</section>
</div>
