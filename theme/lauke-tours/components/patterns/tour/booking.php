<?php
/**
 * Pattern: panel "Reservá tu lugar". Reservables: formulario de YITH Booking (se conserva su lógica:
 * fecha, personas por tipo, servicios/adicionales, totales); el theme solo lo viste.
 * No reservables (decisión 13): consulta por WhatsApp, como la ficha actual.
 * Lee el global $product (lo setea single-product.php) solo para delegar el form a Woo/YITH.
 */
defined( 'ABSPATH' ) || exit;

$b = $args['booking'];
?>
<aside class="booking-panel" id="reservar" tabindex="-1" aria-labelledby="booking-title" data-people-add="<?php /* translators: %s: tipo de persona (ej. Adultos) */ esc_attr_e( 'Sumar: %s', 'lauke-tours' ); ?>" data-people-remove="<?php /* translators: %s: tipo de persona */ esc_attr_e( 'Restar: %s', 'lauke-tours' ); ?>" data-people-label="<?php esc_attr_e( 'Viajeros', 'lauke-tours' ); ?>">
	<h2 id="booking-title" class="eyebrow"><?php $b['bookable'] ? esc_html_e( 'Reservá tu lugar', 'lauke-tours' ) : esc_html_e( 'Consulta por el tour', 'lauke-tours' ); // copy de la ficha actual ?></h2>
	<p class="booking-panel__price">
		<span class="booking-panel__price-label"><?php echo esc_html( $b['price_label'] ); ?></span>
		<strong><?php echo esc_html( $b['price'] ?: __( 'Consultar precio', 'lauke-tours' ) ); ?></strong>
	</p>
	<?php
	// Garantía del precio más bajo (revisión del cliente #1, T2): abre el popup de abajo. Visible con JS.
	// Oculta "por ahora" (pedido 2026-11-02): se vuelve a mostrar con el filtro `lauke_show_price_guarantee`.
	$guarantee = $b['bookable'] && apply_filters( 'lauke_show_price_guarantee', false );
	?>
	<?php if ( $guarantee ) : ?>
		<button type="button" class="guarantee-chip" data-dialog-open="garantia-precio" aria-haspopup="dialog" hidden><?php echo lauke_icon( 'tag' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Garantía del precio más bajo', 'lauke-tours' ); ?></button>
	<?php endif; ?>

	<?php if ( $b['bookable'] ) : ?>
		<div class="booking-panel__form" data-booking-form>
			<?php woocommerce_template_single_add_to_cart(); ?>
		</div>
		<p class="booking-panel__note small"><?php esc_html_e( 'Las salidas están sujetas a disponibilidad y condiciones climáticas.', 'lauke-tours' ); ?></p>
		<?php // Logos en movimiento; el enlace abre el detalle completo en un popup (revisión del cliente #1, T3). ?>
		<div class="booking-panel__payments">
			<?php lauke_primitive( 'payment-logos', array( 'groups' => $b['payment_methods'], 'variant' => 'marquee' ) ); ?>
			<button type="button" class="booking-panel__payments-link" data-dialog-open="medios-de-pago" aria-haspopup="dialog" hidden><?php esc_html_e( 'Ver todos los medios de pago', 'lauke-tours' ); ?></button>
		</div>
	<?php else : ?>
		<p class="booking-panel__consult"><?php echo esc_html( sprintf( /* translators: %s: destino */ __( 'Te respondemos a la brevedad y te ayudamos a que tu experiencia en %s sea increíble.', 'lauke-tours' ), lauke_destino() ) ); ?></p>
		<?php
		lauke_primitive( 'button', array(
			'label' => __( 'Contáctate con un agente de Lauke', 'lauke-tours' ), // copy del botón actual
			'url'   => $b['whatsapp'],
			'icon'  => 'chat',
			'attrs' => array( 'class' => 'button--block', 'target' => '_blank', 'rel' => 'noopener' ),
		) );
		?>
	<?php endif; ?>
</aside>
<?php // Mobile (Figma "Ficha mobile scroll"): barra fija que lleva al panel mientras el panel no está a la vista. ?>
<div class="booking-bar" data-booking-bar>
	<?php if ( $b['price'] ) : // precio a la vista sin bajar hasta el formulario (pedido 2026-10-15) ?>
		<p class="booking-bar__price"><span><?php echo esc_html( $b['price_label'] ); ?></span> <strong><?php echo esc_html( $b['price'] ); ?></strong></p>
	<?php endif; ?>
	<a class="button button--primary booking-bar__button" href="#reservar">
		<span><?php $b['bookable'] ? esc_html_e( 'Reservar Ahora', 'lauke-tours' ) : esc_html_e( 'Consultar', 'lauke-tours' ); ?></span><?php echo lauke_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</a>
</div>
<?php if ( $b['bookable'] ) : ?>
	<?php if ( $guarantee ) : ?>
	<?php
	// ⚠ TEXTO PROVISORIO (2026-10-26): lo redactamos para que el cliente lo vea; tiene que validarlo, porque es un
	// compromiso comercial (condiciones y plazos).
	?>
	<dialog class="info-dialog" id="garantia-precio" aria-labelledby="garantia-precio-title">
		<button type="button" class="icon-button info-dialog__close" data-dialog-close><?php echo lauke_icon( 'close', __( 'Cerrar', 'lauke-tours' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		<span class="info-dialog__icon" aria-hidden="true"><?php echo lauke_icon( 'tag' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
		<h2 id="garantia-precio-title"><?php esc_html_e( 'Garantía del precio más bajo', 'lauke-tours' ); ?></h2>
		<p class="lead"><?php esc_html_e( 'Si después de reservar encontrás esta misma experiencia más barata en otro sitio, te devolvemos la diferencia.', 'lauke-tours' ); ?></p>
		<h3><?php esc_html_e( 'Cómo funciona', 'lauke-tours' ); ?></h3>
		<ol class="info-dialog__steps">
			<li><?php esc_html_e( 'Escribinos hasta 24 horas antes de la experiencia.', 'lauke-tours' ); ?></li>
			<li><?php esc_html_e( 'Mandanos el enlace donde viste el precio más bajo.', 'lauke-tours' ); ?></li>
			<li><?php esc_html_e( 'Lo revisamos y, si corresponde, te reintegramos la diferencia por el mismo medio de pago.', 'lauke-tours' ); ?></li>
		</ol>
		<p class="small info-dialog__terms"><?php esc_html_e( 'Aplica a la misma experiencia, en la misma fecha, para la misma cantidad de personas y con los mismos servicios incluidos, con un precio final visible y disponible para reservar. No incluye promociones con código, tarifas para socios ni grupos cerrados.', 'lauke-tours' ); ?></p>
		<?php
		lauke_primitive( 'button', array(
			'label' => __( 'Consultanos por WhatsApp', 'lauke-tours' ),
			'url'   => $b['whatsapp'],
			'icon'  => 'chat',
			'variant' => 'outline',
			'attrs' => array( 'target' => '_blank', 'rel' => 'noopener' ),
		) );
		?>
	</dialog>
	<?php endif; ?>
<?php endif; ?>
<?php if ( $b['bookable'] ) : ?>
	<dialog class="info-dialog info-dialog--wide" id="medios-de-pago" aria-labelledby="medios-de-pago-title">
		<button type="button" class="icon-button info-dialog__close" data-dialog-close><?php echo lauke_icon( 'close', __( 'Cerrar', 'lauke-tours' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		<h2 id="medios-de-pago-title"><?php esc_html_e( 'Medios de pago', 'lauke-tours' ); ?></h2>
		<p class="small info-dialog__terms"><?php esc_html_e( 'Pagás de forma segura al confirmar la reserva. Los medios disponibles dependen de la moneda que elijas.', 'lauke-tours' ); ?></p>
		<?php lauke_primitive( 'payment-logos', array( 'groups' => $b['payment_methods'], 'heading' => 'h3' ) ); ?>
		<?php // Transferencia: no tiene logo; alcanza con indicar que se acepta (pedido 2026-10-28). ?>
		<p class="info-dialog__transfer"><?php echo lauke_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'También aceptamos transferencia bancaria.', 'lauke-tours' ); ?></p>
	</dialog>
<?php endif; ?>
