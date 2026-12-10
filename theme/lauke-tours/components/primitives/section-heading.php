<?php
/**
 * Primitive: encabezado de sección (eyebrow + H2 + bajada). $args: eyebrow, title, lead, align ('center'|'start'), id.
 * lead_html: bajada con enlaces (solo <a> y <strong>), en lugar de lead.
 */
defined( 'ABSPATH' ) || exit;
$align = ( $args['align'] ?? 'center' ) === 'start' ? 'start' : 'center';
?>
<div class="section-heading section-heading--<?php echo esc_attr( $align ); ?>">
	<?php if ( ! empty( $args['eyebrow'] ) ) : ?><p class="eyebrow"><?php echo esc_html( $args['eyebrow'] ); ?></p><?php endif; ?>
	<h2<?php echo ! empty( $args['id'] ) ? ' id="' . esc_attr( $args['id'] ) . '"' : ''; ?>><?php echo esc_html( $args['title'] ); ?></h2>
	<?php if ( ! empty( $args['lead_html'] ) ) : ?>
		<p class="lead"><?php echo wp_kses( $args['lead_html'], array( 'a' => array( 'href' => true ), 'strong' => array() ) ); ?></p>
	<?php elseif ( ! empty( $args['lead'] ) ) : ?>
		<p class="lead"><?php echo esc_html( $args['lead'] ); ?></p>
	<?php endif; ?>
</div>
