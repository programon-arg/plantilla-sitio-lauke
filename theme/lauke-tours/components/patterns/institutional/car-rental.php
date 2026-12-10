<?php
/**
 * Pattern: Alquiler de autos. Sin diseño propio en Figma: encabezado como el resto de las páginas institucionales,
 * el motor de BookingCars embebido, la fila de beneficios del home y el acordeón de preguntas (.faq, con schema
 * FAQPage). $args: lauke_get_car_rental_page().
 */
defined( 'ABSPATH' ) || exit;
$faq    = $args['faq'];
$schema = array(
	'@context'   => 'https://schema.org',
	'@type'      => 'FAQPage',
	'mainEntity' => array_map( static fn( $f ) => array(
		'@type'          => 'Question',
		'name'           => $f['question'],
		'acceptedAnswer' => array( '@type' => 'Answer', 'text' => trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( str_replace( '</', ' </', $f['answer'] ) ) ) ) ),
	), $faq['items'] ),
);
?>
<div class="car-rental">
	<section class="wrap car-rental__head" aria-labelledby="car-rental-title">
		<?php lauke_primitive( 'breadcrumb', array( 'items' => $args['breadcrumb'] ) ); ?>
		<h1 id="car-rental-title"><?php echo esc_html( $args['title'] ); ?></h1>
	</section>

	<?php // A todo el ancho y sin caja, como en el sitio actual (revisión cliente #1, A1). ?>
	<iframe class="car-rental__engine" src="<?php echo esc_url( $args['engine']['url'] ); ?>" title="<?php echo esc_attr( $args['engine']['title'] ); ?>" loading="lazy"></iframe>

	<?php lauke_pattern( 'home/benefits', array( 'items' => $args['benefits'] ) ); ?>

	<section class="section car-rental__faq" aria-labelledby="car-rental-faq-title">
		<div class="wrap">
			<h2 id="car-rental-faq-title"><?php echo esc_html( $faq['title'] ); ?></h2>
			<div class="faq">
				<?php foreach ( $faq['items'] as $item ) : ?>
					<details class="faq__item">
						<summary><span><?php echo esc_html( $item['question'] ); ?></span><?php echo lauke_icon( 'plus', '', 'faq__icon' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></summary>
						<div class="faq__answer prose"><?php echo wp_kses_post( $item['answer'] ); ?></div>
					</details>
				<?php endforeach; ?>
			</div>
		</div>
		<script type="application/ld+json"><?php echo wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
	</section>
</div>
