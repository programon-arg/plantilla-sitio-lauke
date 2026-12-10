<?php
/**
 * Pattern: "Sumate a nuestra Newsletter" (Figma Home y Blog). $args: title, text, form (lauke_get_consult_form(
 * 'newsletter')). Proveedor a definir: las suscripciones quedan en Consultas (plugin lauke-consultas). Con JS se envía
 * sin recargar (forms.js, data-ajax: "Enviando…" en el botón y el resultado en el lugar); sin JS, envío normal.
 */
defined( 'ABSPATH' ) || exit;
$f = $args['form'] ?? null;
if ( ! $f ) {
	return;
}
$field = $f['fields'][0];
$err   = $field['error'] ?: $f['general'];
?>
<section class="newsletter" id="<?php echo esc_attr( $f['anchor'] ); ?>" aria-labelledby="newsletter-title" data-consult-form>
	<div class="newsletter__text">
		<h2 id="newsletter-title" class="newsletter__title"><?php echo esc_html( $args['title'] ); ?></h2>
		<p><?php echo esc_html( $args['text'] ); ?></p>
	</div>
	<?php if ( $f['sent'] ) : ?>
		<p class="newsletter__success" role="status" tabindex="-1" data-form-success><?php echo lauke_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $f['success'] ); ?></p>
	<?php else : ?>
		<form class="newsletter__form" action="<?php echo esc_url( $f['action'] ); ?>" method="post" novalidate data-ajax data-success="<?php echo esc_attr( $f['success'] ); ?>" data-error="<?php esc_attr_e( 'No pudimos enviar el formulario. Revisá tu conexión y volvé a intentar.', 'lauke-tours' ); ?>">
			<?php foreach ( $f['hidden'] as $name => $value ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
			<?php endforeach; ?>
			<div class="consult-form__trap" aria-hidden="true">
				<label for="<?php echo esc_attr( $f['anchor'] ); ?>-trap"><?php esc_html_e( 'No completar', 'lauke-tours' ); ?></label>
				<input type="text" id="<?php echo esc_attr( $f['anchor'] ); ?>-trap" name="<?php echo esc_attr( $f['honeypot'] ); ?>" tabindex="-1" autocomplete="off" value="">
			</div>
			<label class="sr-only" for="<?php echo esc_attr( $field['id'] ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
			<input class="newsletter__input" type="email" id="<?php echo esc_attr( $field['id'] ); ?>" name="<?php echo esc_attr( $field['name'] ); ?>" value="<?php echo esc_attr( $field['value'] ); ?>" placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>" autocomplete="email" required<?php echo $err ? ' aria-invalid="true" aria-describedby="' . esc_attr( $field['id'] ) . '-error"' : ''; ?>>
			<button class="button button--primary" type="submit" data-submit-once data-loading-label="<?php esc_attr_e( 'Enviando…', 'lauke-tours' ); ?>"><span data-button-label><?php echo esc_html( $f['submit'] ); ?></span><?php echo lauke_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			<?php if ( $err ) : ?>
				<p class="newsletter__error" id="<?php echo esc_attr( $field['id'] ); ?>-error" role="alert" tabindex="-1" data-form-errors><?php echo esc_html( $err ); ?></p>
			<?php endif; ?>
		</form>
	<?php endif; ?>
</section>
