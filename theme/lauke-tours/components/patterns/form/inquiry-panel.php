<?php
/**
 * Pattern: panel de consulta con formulario (Figma "Hoteles": "Encontrá tu alojamiento ideal").
 * $args: eyebrow, title, text, form (lauke_get_consult_form()). Sin plugin de consultas → bloque de WhatsApp.
 */
defined( 'ABSPATH' ) || exit;
if ( empty( $args['form'] ) ) {
	lauke_pattern( 'package/consult-block', array(
		'eyebrow' => $args['eyebrow'],
		'title'   => $args['title'],
		'text'    => $args['text'],
		'label'   => __( 'Contáctate con un agente de Lauke', 'lauke-tours' ),
		'url'     => lauke_whatsapp_url(),
	) );
	return;
}
$title_id = $args['form']['anchor'] . '-title';
?>
<section class="inquiry-panel" aria-labelledby="<?php echo esc_attr( $title_id ); ?>">
	<div class="inquiry-panel__text">
		<p class="eyebrow"><?php echo esc_html( $args['eyebrow'] ); ?></p>
		<h2 id="<?php echo esc_attr( $title_id ); ?>"><?php echo esc_html( $args['title'] ); ?></h2>
		<p class="lead"><?php echo esc_html( $args['text'] ); ?></p>
	</div>
	<?php lauke_pattern( 'form/consult-form', $args['form'] ); ?>
</section>
