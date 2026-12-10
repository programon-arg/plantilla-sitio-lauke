<?php
/**
 * Adaptador de la gift card (producto Woo tipo `gift-card`, YITH Gift Cards; /tours/gift-cards/). Sin Figma: misma
 * estructura que la plantilla Elementor de producción (formulario, "La elección perfecta…" y preguntas), con piezas del
 * theme. Textos de producción pasados a voseo (aprobado 2026-11-05).
 */

defined( 'ABSPATH' ) || exit;

/** ¿El producto es una gift card de YITH? (va con su propia plantilla, no la de tour). */
function lauke_is_gift_card( $product ): bool {
	return $product instanceof WC_Product && 'gift-card' === $product->get_type();
}

function lauke_get_gift_card_page( WC_Product $product ): array {
	$min = (float) get_option( 'ywgc_minimal_amount_gift_card', 0 ); // monto libre mínimo (YITH › Ajustes generales), en pesos
	return apply_filters( 'lauke_gift_card_page', array(
		'breadcrumb' => array(
			array( 'label' => __( 'Inicio', 'lauke-tours' ), 'url' => home_url( '/' ) ),
			array( 'label' => __( 'Gift Card', 'lauke-tours' ), 'url' => '' ),
		),
		'title'      => __( 'Gift Card', 'lauke-tours' ),
		'lead'       => sprintf( /* translators: %s: destino */ __( 'El regalo perfecto para descubrir lo mejor de %s', 'lauke-tours' ), lauke_destino() ),
		'image_id'   => (int) $product->get_image_id(),
		'benefits'   => array(
			'title' => __( 'La elección perfecta para cualquier ocasión', 'lauke-tours' ),
			'items' => array(
				array( 'icon' => 'mail', 'title' => __( 'Regalo instantáneo', 'lauke-tours' ), 'text' => __( 'Compra fácil y rápida, perfecta tanto para planificar con anticipación como para resolver a último minuto. Recibila al instante y compartila fácilmente.', 'lauke-tours' ) ),
				array( 'icon' => 'route', 'title' => __( 'Libertad total', 'lauke-tours' ), 'text' => __( 'Sin restricciones. El destinatario puede elegir entre todos los tours, traslados y servicios disponibles.', 'lauke-tours' ) ),
				array( 'icon' => 'mountain', 'title' => __( 'Experiencias únicas', 'lauke-tours' ), 'text' => sprintf( /* translators: %s: destino */ __( 'Accedé a lo mejor de %s: tours locales, paisajes inolvidables y momentos especiales para recordar.', 'lauke-tours' ), lauke_destino() ) ),
			),
		),
		'faq'        => array(
			'title' => __( '¿Tenés preguntas?', 'lauke-tours' ),
			'items' => array_values( array_filter( array(
				array( 'question' => __( '¿Tengo que elegir una actividad en concreto?', 'lauke-tours' ), 'answer' => __( 'No, solo elegís el importe. El destinatario decide en qué experiencia usarlo.', 'lauke-tours' ) ),
				array( 'question' => __( '¿Cuál es la validez de la tarjeta de regalo?', 'lauke-tours' ), 'answer' => __( 'La tarjeta es válida por 1 año desde la fecha de compra.', 'lauke-tours' ) ),
				array(
					'question' => __( '¿Cuáles son los importes disponibles?', 'lauke-tours' ),
					'answer'   => __( 'No hay un valor fijo: vos decidís el monto de la tarjeta de regalo, según lo que necesites.', 'lauke-tours' )
						/* translators: %s: monto mínimo (ej. ARS 20.000) */
						. ( $min > 0 ? ' ' . sprintf( __( 'El monto mínimo es de %s.', 'lauke-tours' ), 'ARS ' . number_format_i18n( $min ) ) : '' ),
				),
			) ) ),
		),
	), $product );
}

/** Título de montos del formulario de YITH (opción del plugin: "Selecciona un importe") en voseo, como el resto del sitio. */
add_filter( 'option_ywgc_select_amount_title', static fn( $title ) => is_admin() ? $title : __( 'Elegí un importe', 'lauke-tours' ) );

/**
 * Entrega de la gift card (pedido del cliente 2026-11-06; formulario en woocommerce/yith-gift-cards/layouts/2.0/
 * gift-card-details.php). "La recibo yo": se descarta el email de destinatario y YITH le manda la tarjeta (con PDF) a
 * quien compra. "Por email": el email de quien la recibe es obligatorio. YITH lee $_REQUEST al armar el ítem.
 */
add_action( 'woocommerce_add_to_cart_handler_gift-card', static function () {
	// Corre antes del manejador de YITH (prioridad 10), que arma el ítem desde $_REQUEST y no pasa por
	// woocommerce_add_to_cart_validation.
	// phpcs:disable WordPress.Security.NonceVerification -- el formulario de Woo no lleva nonce; solo se ajustan datos propios del ítem
	if ( ! isset( $_POST['lauke_gc_delivery'] ) ) {
		return;
	}
	if ( 'print' === $_POST['lauke_gc_delivery'] ) {
		$_POST['ywgc-recipient-email']    = array( '' );
		$_REQUEST['ywgc-recipient-email'] = array( '' );
		return;
	}
	$emails = array_filter( array_map( 'trim', (array) wp_unslash( $_POST['ywgc-recipient-email'] ?? array() ) ) );
	// phpcs:enable
	if ( ! $emails ) {
		wc_add_notice( __( 'Ingresá el email de quien recibe la gift card, o elegí recibirla vos para imprimirla.', 'lauke-tours' ), 'error' );
		remove_all_actions( 'woocommerce_add_to_cart_handler_gift-card' ); // no se agrega al carrito
	}
}, 1 );

/** ¿La gift card se entrega impresa? (sin email de destinatario: YITH se la manda a quien compra). */
function lauke_gift_card_is_print( $recipients ): bool {
	return ! array_filter( array_map( 'trim', (array) $recipients ) );
}

/** Textos del calendario de "Fecha de envío" de YITH (vienen en inglés o en tú). */
add_filter( 'ywgc_today_selected_message', static fn() => __( 'Si no elegís otro día, se envía apenas se acredite el pago.', 'lauke-tours' ) );
add_filter( 'ywgc_timepicker_save_text', static fn() => __( 'Listo', 'lauke-tours' ) );
add_filter( 'ywgc_timepicker_set_time_text', static fn() => __( 'Hora de envío', 'lauke-tours' ) );
add_filter( 'ywgc_send_now_text_in_calendar', static fn() => __( 'Enviar apenas se pague', 'lauke-tours' ) );

/**
 * Hora del envío programado (opción "send later"). YITH guarda la fecha elegida como si la hora local fuera UTC
 * (00:00 del 11/11 → 00:00 UTC) y al programar el envío le suma el desfase de la zona horaria en vez de restarlo: en
 * Mendoza (UTC−3) quedaba 6 horas antes (18:00 del día anterior). Se corrige al valor correcto: hora local elegida.
 */
add_filter( 'ywgc_scheduled_gift_card_delivery_date_timestamp', static fn( $ts ) => (int) $ts - 2 * (int) wc_timezone_offset() );
