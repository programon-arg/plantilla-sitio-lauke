<?php
/**
 * Pattern: resumen "Tu viaje a Mendoza" (Figma "Reservar"). $args: lauke_trip_summary_from_cart|order()
 * + opcionales: heading_level (2|3), editable (bool: enlaces Cambiar/Quitar en el carrito), show_lines (bool, default
 *   true: en el carrito las líneas ya se ven a la izquierda y el resumen solo muestra los totales).
 * Precios: HTML de Woo (moneda activa), ya escapado por Woo.
 */
defined( 'ABSPATH' ) || exit;
$tag      = 'h' . (int) ( $args['heading_level'] ?? 2 );
$editable = ! empty( $args['editable'] );
?>
<section class="trip-summary" aria-labelledby="trip-summary-title">
	<<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput ?> id="trip-summary-title" class="trip-summary__title"><?php echo esc_html( ! empty( $args['gift_only'] ) ? __( 'Tu compra', 'lauke-tours' ) : sprintf( /* translators: %s: destino */ __( 'Tu viaje a %s', 'lauke-tours' ), lauke_destino() ) ); ?></<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<?php if ( $args['show_lines'] ?? true ) : ?>
	<ul class="trip-summary__lines">
		<?php foreach ( $args['lines'] as $line ) : ?>
			<li class="trip-line">
				<div class="trip-line__media">
					<?php echo $line['image_id'] ? wp_get_attachment_image( $line['image_id'], 'thumbnail', false, array( 'alt' => '', 'loading' => 'lazy' ) ) : '<span class="media-missing" aria-hidden="true"></span>'; // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</div>
				<div class="trip-line__body">
					<p class="trip-line__title"><?php echo esc_html( $line['title'] ); ?></p>
					<p class="trip-line__meta"><?php echo esc_html( implode( ' · ', array_filter( array( $line['date'], $line['people'], $line['recipient'] ?? '' ) ) ) ); ?></p>
					<?php if ( $line['services'] ) : ?>
						<p class="trip-line__meta"><?php echo esc_html( sprintf( /* translators: %s: servicios */ __( 'Incluye: %s', 'lauke-tours' ), implode( ', ', $line['services'] ) ) ); ?></p>
					<?php endif; ?>
					<p class="trip-line__price"><?php echo wp_kses_post( $line['total'] ); ?></p>
					<?php if ( $editable ) : ?>
						<p class="trip-line__actions">
							<?php if ( $line['edit_url'] ) : ?>
								<a class="text-link" href="<?php echo esc_url( $line['edit_url'] ); ?>"><?php esc_html_e( 'Cambiar fecha o viajeros', 'lauke-tours' ); ?><span class="sr-only"> — <?php echo esc_html( $line['title'] ); ?></span></a>
							<?php endif; ?>
							<a class="text-link trip-line__remove" href="<?php echo esc_url( $line['remove_url'] ); ?>"><?php esc_html_e( 'Quitar', 'lauke-tours' ); ?><span class="sr-only"> <?php echo esc_html( $line['title'] ); ?></span></a>
						</p>
					<?php endif; ?>
				</div>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php endif; ?>
	<dl class="trip-summary__totals<?php echo ( $args['show_lines'] ?? true ) ? '' : ' trip-summary__totals--alone'; ?>">
		<?php foreach ( $args['discounts'] as $d ) : ?>
			<div class="trip-summary__row">
				<dt><?php echo esc_html( $d['label'] ); ?><?php if ( $editable && ! empty( $d['remove_url'] ) ) : ?> <a class="text-link trip-summary__remove" href="<?php echo esc_url( $d['remove_url'] ); ?>"><?php esc_html_e( 'Quitar', 'lauke-tours' ); ?><span class="sr-only"> <?php echo esc_html( $d['label'] ); ?></span></a><?php endif; ?></dt>
				<dd><?php echo esc_html( $d['amount'] ); ?></dd>
			</div>
		<?php endforeach; ?>
		<div class="trip-summary__row trip-summary__row--total">
			<dt><?php esc_html_e( 'Total', 'lauke-tours' ); ?></dt>
			<dd><?php echo wp_kses_post( $args['total'] ); ?></dd>
		</div>
	</dl>
</section>
