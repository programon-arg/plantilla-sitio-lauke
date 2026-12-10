<?php
/**
 * Primitive: banner a un tour dentro de una nota del blog ([tour id="…"]; revisión del cliente #1, B5).
 * $args: lauke_get_tour_card(). Toda la tarjeta es un solo enlace (el título).
 */
defined( 'ABSPATH' ) || exit;
$t = $args;
?>
<aside class="tour-banner" aria-label="<?php esc_attr_e( 'Tour recomendado', 'lauke-tours' ); ?>">
	<div class="tour-banner__media">
		<?php echo $t['image_id'] ? wp_get_attachment_image( $t['image_id'], 'medium_large', false, array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '(max-width: 700px) 100vw, 240px' ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</div>
	<div class="tour-banner__body">
		<p class="tour-banner__eyebrow"><?php esc_html_e( 'Viví esta experiencia', 'lauke-tours' ); ?></p>
		<p class="tour-banner__title"><a class="card-link" href="<?php echo esc_url( $t['url'] ); ?>"><?php echo esc_html( $t['title'] ); ?></a></p>
		<p class="tour-banner__meta"><?php echo esc_html( implode( ' · ', array_filter( array( $t['location'], $t['duration'], $t['type'] ?? '' ) ) ) ); ?></p>
		<p class="tour-banner__price"><?php echo $t['price'] ? esc_html( $t['price_label'] . ' ' . $t['price'] ) : esc_html__( 'Consultar precio', 'lauke-tours' ); ?></p>
	</div>
	<span class="tour-banner__go" aria-hidden="true"><?php esc_html_e( 'Ver tour', 'lauke-tours' ); ?> <?php echo lauke_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
</aside>
