<?php
/**
 * Pattern: panel "Cotización personalizada" (Figma "Paquetes 02"), con consulta por WhatsApp (decisión 1).
 * $args: title, url; opcionales (los usa la ficha de bodega): eyebrow, text, points (bool), note;
 * secondary {label,url} (ficha de hotel: enlace externo, se abre en otra pestaña).
 */
defined( 'ABSPATH' ) || exit;
$args = wp_parse_args( $args, array(
	'eyebrow' => __( 'Cotización personalizada', 'lauke-tours' ),
	'text'    => __( 'Las opciones de hotel y la tarifa dependen de la fecha y la cantidad de personas.', 'lauke-tours' ),
	'points'  => true,
	'note'      => __( 'Sin compromiso. Te ayudamos a elegir la mejor opción.', 'lauke-tours' ),
	'secondary' => null,
) );
?>
<aside class="booking-panel consult-panel" aria-labelledby="consult-panel-title">
	<p class="eyebrow"><?php echo esc_html( $args['eyebrow'] ); ?></p>
	<h2 id="consult-panel-title" class="consult-panel__title"><?php echo esc_html( $args['title'] ); ?></h2>
	<?php if ( $args['text'] ) : ?><p class="consult-panel__text"><?php echo esc_html( $args['text'] ); ?></p><?php endif; ?>
	<?php if ( $args['points'] ) : ?>
		<ul class="consult-panel__points">
			<li><?php echo lauke_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Respuesta a la brevedad', 'lauke-tours' ); ?></li>
			<li><?php echo lauke_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Asesoramiento local', 'lauke-tours' ); ?></li>
		</ul>
	<?php endif; ?>
	<?php lauke_primitive( 'button', array( 'label' => __( 'Consultar disponibilidad', 'lauke-tours' ), 'url' => $args['url'], 'attrs' => array( 'class' => 'button--block', 'target' => '_blank', 'rel' => 'noopener' ) ) ); ?>
	<?php if ( $args['secondary'] ) : ?>
		<a class="button button--outline button--block" href="<?php echo esc_url( $args['secondary']['url'] ); ?>" target="_blank" rel="noopener">
			<span><?php echo esc_html( $args['secondary']['label'] ); ?></span><?php echo lauke_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<span class="sr-only"><?php esc_html_e( '(se abre en una pestaña nueva)', 'lauke-tours' ); ?></span>
		</a>
	<?php endif; ?>
	<?php if ( $args['note'] ) : ?><p class="small consult-panel__note"><?php echo esc_html( $args['note'] ); ?></p><?php endif; ?>
</aside>
