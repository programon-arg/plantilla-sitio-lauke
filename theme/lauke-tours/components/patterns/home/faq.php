<?php
/**
 * Pattern: "Planificá tu viaje con tranquilidad." (Figma › Home). $args: eyebrow, title, lead, cta, items[{question,
 * answer}] (Ajustes del sitio › Home). Mismo acordeón que el catálogo (.faq) + schema FAQPage (rich results, como el
 * home anterior).
 */
defined( 'ABSPATH' ) || exit;
if ( empty( $args['items'] ) ) {
	return;
}
$schema = array(
	'@context'   => 'https://schema.org',
	'@type'      => 'FAQPage',
	'mainEntity' => array_map( static fn( $f ) => array(
		'@type'          => 'Question',
		'name'           => $f['question'],
		'acceptedAnswer' => array( '@type' => 'Answer', 'text' => wp_strip_all_tags( $f['answer'] ) ),
	), $args['items'] ),
);
?>
<section class="section home-faq" aria-labelledby="home-faq-title">
	<div class="wrap home-faq__grid">
		<div class="home-faq__intro">
			<?php lauke_primitive( 'section-heading', $args + array( 'id' => 'home-faq-title', 'align' => 'start' ) ); ?>
			<?php lauke_primitive( 'button', array( 'label' => $args['cta']['label'], 'url' => $args['cta']['url'], 'variant' => 'outline', 'attrs' => array( 'target' => '_blank', 'rel' => 'noopener' ) ) ); ?>
		</div>
		<div class="faq">
			<?php foreach ( $args['items'] as $faq ) : ?>
				<details class="faq__item">
					<summary><span><?php echo esc_html( $faq['question'] ); ?></span><?php echo lauke_icon( 'plus', '', 'faq__icon' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></summary>
					<div class="faq__answer prose"><?php echo wp_kses_post( wpautop( $faq['answer'] ) ); ?></div>
				</details>
			<?php endforeach; ?>
		</div>
	</div>
	<script type="application/ld+json"><?php echo wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
</section>
