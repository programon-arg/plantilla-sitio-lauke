<?php
/**
 * Pattern: contenido de la categoría debajo de la grilla (decisión catálogo 1): texto + preguntas frecuentes.
 * Migrado desde las plantillas Elementor (scripts/importar-contenido-categorias-elementor.php).
 */
defined( 'ABSPATH' ) || exit;
$has_text = '' !== trim( wp_strip_all_tags( $args['content'] ) );
if ( ! $has_text && ! $args['faqs'] ) {
	return;
}
?>
<section class="section catalog-seo" aria-label="<?php echo esc_attr( $args['title'] ); ?>">
	<div class="wrap catalog-seo__inner">
		<?php if ( $has_text ) : ?>
			<div class="prose catalog-seo__text"><?php echo wp_kses_post( wpautop( $args['content'] ) ); ?></div>
		<?php endif; ?>
		<?php if ( $args['faqs'] ) : ?>
			<div class="catalog-seo__faq">
				<h2><?php esc_html_e( 'Respondemos tus preguntas', 'lauke-tours' ); // título actual de la sección ?></h2>
				<div class="faq">
					<?php foreach ( $args['faqs'] as $faq ) : ?>
						<details class="faq__item">
							<summary><span><?php echo esc_html( $faq['question'] ); ?></span><?php echo lauke_icon( 'plus', '', 'faq__icon' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></summary>
							<div class="faq__answer prose"><?php echo wp_kses_post( wpautop( $faq['answer'] ) ); ?></div>
						</details>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endif; ?>
	</div>
</section>
