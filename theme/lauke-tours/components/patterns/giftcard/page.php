<?php
/**
 * Pattern: gift card (/tours/gift-cards/). Sin Figma (aprobado 2026-11-05): estructura de la plantilla de producción
 * con piezas del theme — encabezado institucional, imagen de la tarjeta + formulario de YITH en el panel de reserva,
 * fila de beneficios y preguntas (acordeón .faq + FAQPage). $args: lauke_get_gift_card_page().
 * Lee el global $product (lo setea single-product.php) solo para delegar el formulario a Woo/YITH.
 */
defined( 'ABSPATH' ) || exit;
$faq    = $args['faq'];
$schema = array(
	'@context'   => 'https://schema.org',
	'@type'      => 'FAQPage',
	'mainEntity' => array_map( static fn( $f ) => array(
		'@type'          => 'Question',
		'name'           => $f['question'],
		'acceptedAnswer' => array( '@type' => 'Answer', 'text' => wp_strip_all_tags( $f['answer'] ) ),
	), $faq['items'] ),
);
?>
<div class="giftcard">
	<section class="wrap giftcard__head" aria-labelledby="giftcard-title">
		<?php
		woocommerce_output_all_notices();
		lauke_primitive( 'breadcrumb', array( 'items' => $args['breadcrumb'] ) );
		?>
		<h1 id="giftcard-title"><?php echo esc_html( $args['title'] ); ?></h1>
		<p class="lead"><?php echo esc_html( $args['lead'] ); ?></p>
	</section>

	<div class="wrap giftcard__grid">
		<?php if ( $args['image_id'] ) : ?>
			<figure class="giftcard__media">
				<?php echo wp_get_attachment_image( $args['image_id'], 'large', false, array( 'alt' => '', 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(max-width: 960px) 100vw, 640px' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</figure>
		<?php endif; ?>
		<section class="booking-panel giftcard__panel" aria-label="<?php esc_attr_e( 'Comprar gift card', 'lauke-tours' ); ?>">
			<?php woocommerce_template_single_add_to_cart(); ?>
		</section>
	</div>

	<section class="section section--warm giftcard__benefits" aria-labelledby="giftcard-benefits-title">
		<div class="wrap">
			<?php lauke_primitive( 'section-heading', array( 'title' => $args['benefits']['title'], 'id' => 'giftcard-benefits-title' ) ); ?>
			<ul class="benefits__list">
				<?php foreach ( $args['benefits']['items'] as $b ) : ?>
					<li class="benefit">
						<?php echo lauke_icon( $b['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<div><h3 class="benefit__title"><?php echo esc_html( $b['title'] ); ?></h3><p><?php echo esc_html( $b['text'] ); ?></p></div>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>

	<?php if ( $faq['items'] ) : ?>
		<section class="section giftcard__faq" aria-labelledby="giftcard-faq-title">
			<div class="wrap">
				<?php lauke_primitive( 'section-heading', array( 'title' => $faq['title'], 'id' => 'giftcard-faq-title' ) ); ?>
				<div class="faq">
					<?php foreach ( $faq['items'] as $item ) : ?>
						<details class="faq__item">
							<summary><span><?php echo esc_html( $item['question'] ); ?></span><?php echo lauke_icon( 'plus', '', 'faq__icon' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></summary>
							<div class="faq__answer prose"><?php echo wp_kses_post( wpautop( $item['answer'] ) ); ?></div>
						</details>
					<?php endforeach; ?>
				</div>
			</div>
			<script type="application/ld+json"><?php echo wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
		</section>
	<?php endif; ?>
</div>
