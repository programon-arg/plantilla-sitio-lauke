<?php
/** Pattern: bloque de consulta por WhatsApp (decisión paquetes 1). $args: eyebrow, title, text, label, url. */
defined( 'ABSPATH' ) || exit;
?>
<section class="consult-block" aria-labelledby="consult-title">
	<div>
		<p class="eyebrow"><?php echo esc_html( $args['eyebrow'] ); ?></p>
		<h2 id="consult-title"><?php echo esc_html( $args['title'] ); ?></h2>
		<p class="lead"><?php echo esc_html( $args['text'] ); ?></p>
	</div>
	<?php lauke_primitive( 'button', array( 'label' => $args['label'], 'url' => $args['url'], 'icon' => 'chat', 'attrs' => array( 'target' => '_blank', 'rel' => 'noopener' ) ) ); ?>
</section>
