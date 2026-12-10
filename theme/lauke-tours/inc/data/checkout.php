<?php
/**
 * Adaptadores del flujo de reserva (Figma "Reservar 02–07"; migration-harness/CHECKOUT.md).
 * 1 Tu experiencia (/carrito/) · 2 Contacto y pago (/checkout/) · 3 Viajeros y 4 Listo
 * (/thank-you/order-received/…, viajeros después del pago: plugin checkout-lauketours).
 * Sin paso "Adicionales" (decisión 2026-10-07): los servicios se eligen en la ficha y no se editan en el carrito.
 */

defined( 'ABSPATH' ) || exit;

/** Páginas del flujo: carrito, checkout y pedido recibido. */
function lauke_is_checkout_flow(): bool {
	return function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_page( 'thank-you' ) );
}

/** Pasos 3 a 5: cabecera y pie reducidos (handoff §6.1: "Checkout utiliza una cabecera reducida"). */
function lauke_is_focused_checkout(): bool {
	return function_exists( 'is_checkout' ) && ( is_checkout() || is_page( 'thank-you' ) ) && ! is_cart();
}

/**
 * ¿Son todas gift cards? (compra sin fecha ni viajeros: el flujo no pide viajeros ni da voucher; pedido 2026-11-05).
 * @param WC_Product[] $products
 */
function lauke_only_gift_cards( array $products ): bool {
	$products = array_filter( $products );
	return $products && count( $products ) === count( array_filter( $products, 'lauke_is_gift_card' ) );
}

function lauke_cart_is_gift_only(): bool {
	return function_exists( 'WC' ) && WC()->cart && lauke_only_gift_cards( array_column( WC()->cart->get_cart(), 'data' ) );
}

function lauke_order_is_gift_only( WC_Order $order ): bool {
	return lauke_only_gift_cards( array_map( static fn( $i ) => $i instanceof WC_Order_Item_Product ? $i->get_product() : null, array_values( $order->get_items() ) ) );
}

/**
 * "Para: Ana · ana@mail.com" (destinatario de una gift card, del carrito o del pedido). Sin email de destinatario la
 * tarjeta se entrega impresa (le llega a quien compra en PDF): "Para: Ana · Te la enviamos a vos para imprimir".
 */
function lauke_gift_recipient( $name, $emails, $send_date = 0 ): string {
	$name   = trim( is_array( $name ) ? implode( ', ', array_filter( $name ) ) : (string) $name );
	$emails = trim( is_array( $emails ) ? implode( ', ', array_filter( $emails ) ) : (string) $emails );
	$print  = '' === $emails ? __( 'Te la enviamos a vos para imprimir', 'lauke-tours' ) : '';
	/* translators: %s: nombre del destinatario */
	$who = $name ? sprintf( __( 'Para: %s', 'lauke-tours' ), $name ) : '';
	// Fecha de envío elegida (opción "send later" de YITH): solo con envío por email.
	/* translators: %s: fecha (ej. 11 de noviembre de 2026) */
	$when = $emails && (int) $send_date ? sprintf( __( 'Se envía el %s', 'lauke-tours' ), lauke_booking_date( (int) $send_date ) ) : '';
	return implode( ' · ', array_filter( array( $who, $emails, $print, $when ) ) );
}

/** Fecha de envío programada de las gift cards por email del pedido ("11 de noviembre de 2026"), o ''. */
function lauke_order_gift_send_date( WC_Order $order ): string {
	foreach ( $order->get_items() as $item ) {
		$date = $item instanceof WC_Order_Item_Product ? (int) $item->get_meta( '_ywgc_delivery_date' ) : 0;
		if ( $date && ! lauke_gift_card_is_print( $item->get_meta( '_ywgc_recipients' ) ) ) {
			return lauke_booking_date( $date );
		}
	}
	return '';
}

/**
 * Entrega de las gift cards de una lista de destinatarios (emails por ítem): 'email', 'print' o 'mixed'.
 * @param array $recipient_lists
 */
function lauke_gift_delivery_mode( array $recipient_lists ): string {
	$modes = array_unique( array_map( static fn( $r ) => lauke_gift_card_is_print( $r ) ? 'print' : 'email', $recipient_lists ) );
	return 1 === count( $modes ) ? (string) reset( $modes ) : 'mixed';
}

function lauke_cart_gift_delivery(): string {
	$lists = array();
	foreach ( WC()->cart ? WC()->cart->get_cart() : array() as $item ) {
		if ( lauke_is_gift_card( $item['data'] ?? null ) ) {
			$lists[] = $item['ywgc_recipients'] ?? array();
		}
	}
	return lauke_gift_delivery_mode( $lists );
}

function lauke_order_gift_delivery( WC_Order $order ): string {
	$lists = array();
	foreach ( $order->get_items() as $item ) {
		if ( $item instanceof WC_Order_Item_Product && lauke_is_gift_card( $item->get_product() ) ) {
			$lists[] = $item->get_meta( '_ywgc_recipients' );
		}
	}
	return lauke_gift_delivery_mode( $lists );
}

/**
 * Indicador de pasos. $current: 'experience' | 'contact' | 'travelers' | 'done'. $gift_only: compra solo de gift cards
 * (sin el paso "Viajeros"); null = según el carrito.
 * @return array<int, array{n:int,label:string,state:string}>
 */
function lauke_checkout_steps( string $current, ?bool $gift_only = null ): array {
	$gift_only = $gift_only ?? lauke_cart_is_gift_only();
	$steps     = array(
		'experience' => $gift_only ? __( 'Tu compra', 'lauke-tours' ) : __( 'Tu experiencia', 'lauke-tours' ),
		'contact'    => __( 'Contacto y pago', 'lauke-tours' ),
		'travelers'  => __( 'Viajeros', 'lauke-tours' ),
		'done'       => __( 'Listo', 'lauke-tours' ),
	);
	if ( $gift_only ) {
		unset( $steps['travelers'] );
	}
	$keys  = array_keys( $steps );
	$index = array_search( $current, $keys, true );
	$out   = array();
	foreach ( $keys as $i => $key ) {
		$out[] = array(
			'n'     => $i + 1,
			'label' => $steps[ $key ],
			'state' => $i < $index ? 'done' : ( $i === $index ? 'current' : 'todo' ),
			// Volver al paso anterior (revisión cliente #1, T12): solo de "Contacto y pago" al carrito. Desde "Viajeros" el
			// pedido ya existe y no hay vuelta atrás.
			'url'   => 'experience' === $key && 'contact' === $current ? wc_get_cart_url() : '',
		);
	}
	return $out;
}

/** "12 de octubre de 2026" desde el `from` de YITH (hora local guardada como timestamp). */
function lauke_booking_date( $from ): string {
	// Mismo formato traducible que el voucher (en: "November 10, 2026"; antes quedaba "10 de November de 2026").
	return $from ? date_i18n( _x( 'j \\d\\e F \\d\\e Y', 'fecha del voucher (formato PHP)', 'lauke-tours' ), (int) $from ) : '';
}

/**
 * Detalle de personas de una reserva YITH: "2 adultos" o "2 adultos · 1 menor". Siempre por tipo, también cuando hay
 * uno solo (antes decía "2 personas" y el cliente lo marcó como inconsistente; revisión #1, T13), con singular y
 * plural correctos (antes "1 Adultos"). Sin tipos de persona en el tour: "N personas".
 * @param array $person_types [type_id => cantidad]
 */
function lauke_booking_people( array $person_types, int $persons = 0 ): string {
	$parts = array();
	$total = 0;
	foreach ( $person_types as $type_id => $qty ) {
		$qty = (int) $qty;
		if ( $qty > 0 ) {
			$parts[] = lauke_person_type_count( (int) $type_id, $qty );
			$total  += $qty;
		}
	}
	if ( $parts ) {
		return implode( ' · ', $parts );
	}
	$total = $persons;
	/* translators: %d: cantidad de personas */
	return $total ? sprintf( _n( '%d persona', '%d personas', $total, 'lauke-tours' ), $total ) : '';
}

/** "1 adulto", "3 menores"… Tipos de persona de YITH por su nombre (sin la edad entre paréntesis). */
function lauke_person_type_count( int $type_id, int $qty ): string {
	$name = strtolower( remove_accents( trim( preg_replace( '/\s*\(.*\)\s*/', '', get_the_title( $type_id ) ) ) ) );
	/* translators: %d: cantidad */
	$labels = array(
		'adultos'   => _n( '%d adulto', '%d adultos', $qty, 'lauke-tours' ),
		'menores'   => _n( '%d menor', '%d menores', $qty, 'lauke-tours' ),
		'infantes'  => _n( '%d infante', '%d infantes', $qty, 'lauke-tours' ),
		'bebes'     => _n( '%d bebé', '%d bebés', $qty, 'lauke-tours' ),
		'jubilados' => _n( '%d jubilado', '%d jubilados', $qty, 'lauke-tours' ),
	);
	return isset( $labels[ $name ] )
		? sprintf( $labels[ $name ], $qty )
		: $qty . ' ' . trim( preg_replace( '/\s*\(.*\)\s*/', '', get_the_title( $type_id ) ) );
}

/** Servicios YITH elegidos en la ficha (adicionales de la reserva): nombres. */
function lauke_booking_services( array $data ): array {
	$names = array();
	foreach ( (array) ( $data['booking_services'] ?? array() ) as $id ) {
		$term = get_term( (int) $id, 'yith_booking_service' );
		if ( $term && ! is_wp_error( $term ) ) {
			$names[] = $term->name;
		}
	}
	return $names;
}

/** Ficha con la reserva del ítem precargada y la marca para reemplazarlo (ver lauke_trip_line()). */
function lauke_cart_edit_url( WC_Product $product, array $booking, string $key ): string {
	$args = array( 'reemplazar' => $key, 'from' => (int) ( $booking['from'] ?? 0 ) );
	$types = array_filter( (array) ( $booking['person_types'] ?? array() ) );
	foreach ( $types as $type_id => $qty ) {
		$args[ 'person_type_' . (int) $type_id ] = (int) $qty;
	}
	// Tours sin tipos de persona: YITH precarga la cantidad con `persons`. Sin esto volvía al mínimo y, si el tour
	// pide más, "Reservar" fallaba (revisión cliente #1, T14).
	if ( ! $types && ! empty( $booking['persons'] ) ) {
		$args['persons'] = (int) $booking['persons'];
	}
	return add_query_arg( array_filter( $args ), get_permalink( $product->get_id() ) );
}

/**
 * Línea del resumen "Tu viaje a Mendoza".
 * @return array{key:string,title:string,url:string,image_id:int,date:string,people:string,services:array,total:string,edit_url:string,remove_url:string}
 */
function lauke_trip_line( WC_Product $product, array $booking, string $total, string $key = '', string $remove_url = '' ): array {
	return array(
		'key'        => $key,
		'title'      => html_entity_decode( $product->get_name() ),
		'url'        => get_permalink( $product->get_id() ),
		'image_id'   => (int) $product->get_image_id(),
		'date'       => lauke_booking_date( $booking['from'] ?? 0 ),
		'people'     => lauke_booking_people( (array) ( $booking['person_types'] ?? array() ), (int) ( $booking['persons'] ?? 0 ) ),
		'services'   => lauke_booking_services( $booking ),
		'total'      => $total,
		// Paso 1 (decisión 2): fecha y viajeros se cambian desde la ficha. Desde el carrito la ficha abre con la fecha y los
		// viajeros elegidos (`from` y `person_type_{id}`, los lee YITH) y el ítem marcado: al volver a agregarlo reemplaza
		// al anterior (inc/compat/woocommerce.php).
		// Gift card: no tiene fecha ni viajeros que cambiar (sin enlace).
		'edit_url'   => lauke_is_gift_card( $product ) ? '' : ( $key ? lauke_cart_edit_url( $product, $booking, $key ) : get_permalink( $product->get_id() ) ),
		'remove_url' => $remove_url,
	);
}

/** Resumen desde el carrito. Precios ya formateados (HTML de Woo, con la moneda activa). */
function lauke_trip_summary_from_cart(): array {
	$cart  = WC()->cart;
	$lines = array();
	foreach ( $cart->get_cart() as $key => $item ) {
		$product = $item['data'] ?? null;
		if ( ! $product instanceof WC_Product ) {
			continue;
		}
		$line = lauke_trip_line(
			$product,
			(array) ( $item['yith_booking_data'] ?? array() ),
			$cart->get_product_subtotal( $product, $item['quantity'] ),
			$key,
			wc_get_cart_remove_url( $key )
		);
		$line['recipient'] = lauke_is_gift_card( $product ) ? lauke_gift_recipient( $item['ywgc_recipient_name'] ?? '', $item['ywgc_recipients'] ?? '', $item['ywgc_delivery_date'] ?? 0 ) : '';
		$lines[]           = $line;
	}
	$discounts = array();
	foreach ( $cart->get_coupons() as $code => $coupon ) {
		$discounts[] = array(
			/* translators: %s: código de cupón */
			'label'      => sprintf( __( 'Cupón %s', 'lauke-tours' ), strtoupper( (string) $code ) ),
			'amount'     => '−' . wp_strip_all_tags( wc_price( $cart->get_coupon_discount_amount( $code, $cart->display_cart_ex_tax ) ) ),
			'remove_url' => add_query_arg( 'remove_coupon', rawurlencode( (string) $code ), wc_get_cart_url() ),
		);
	}
	return array(
		'lines'     => $lines,
		'discounts' => $discounts,
		'total'     => $cart->get_total(),
		'gift_only' => lauke_cart_is_gift_only(),
	);
}

/** Resumen desde un pedido (pasos 4 y 5). */
function lauke_trip_summary_from_order( WC_Order $order ): array {
	$lines = array();
	foreach ( $order->get_items() as $item ) {
		$product = $item instanceof WC_Order_Item_Product ? $item->get_product() : null;
		if ( ! $product ) {
			continue;
		}
		$line              = lauke_trip_line( $product, (array) $item->get_meta( 'yith_booking_data' ), $order->get_formatted_line_subtotal( $item ) );
		$line['recipient'] = lauke_is_gift_card( $product ) ? lauke_gift_recipient( $item->get_meta( '_ywgc_recipient_name' ), $item->get_meta( '_ywgc_recipients' ), $item->get_meta( '_ywgc_delivery_date' ) ) : '';
		$lines[]           = $line;
	}
	$discounts = array();
	foreach ( $order->get_coupon_codes() as $code ) {
		$discounts[] = array(
			/* translators: %s: código de cupón */
			'label'  => sprintf( __( 'Cupón %s', 'lauke-tours' ), strtoupper( $code ) ),
			'amount' => '',
		);
	}
	return array(
		'lines'     => $lines,
		'discounts' => $order->get_total_discount() > 0 ? array( array( 'label' => __( 'Descuento', 'lauke-tours' ), 'amount' => '−' . wp_strip_all_tags( wc_price( $order->get_total_discount(), array( 'currency' => $order->get_currency() ) ) ) ) ) : array(),
		'total'     => $order->get_formatted_order_total(),
		'gift_only' => lauke_order_is_gift_only( $order ),
	);
}

/**
 * Pasos 4/5 (pedido recibido). Estado del pago para la card grande (mejora del cliente, CHECKOUT.md):
 * - paid: pedido en "Procesando" o "Completado". Tarjeta, PayPal y Pix pasan solos a "Procesando" al acreditarse;
 *   la transferencia entra "En espera" y el equipo la pasa a "Procesando" al confirmar el pago; el efectivo de Mercado
 *   Pago lo pasa Mercado Pago al pagarse (2026-11-19: mismo criterio para todos; antes la transferencia y el efectivo
 *   pedían "Completado", que el equipo casi no usa y que además dispara la factura automática de AFIP).
 * - pending: lo demás. Excepción: "Pago a gestionar con agente" (cod) entra en "Procesando" sin cobro, así que pide
 *   "Completado". Filtro: `lauke_offline_payment_methods`.
 */
function lauke_order_payment_state( WC_Order $order ): string {
	$offline = (array) apply_filters( 'lauke_offline_payment_methods', array( 'cod' ) );
	if ( in_array( $order->get_payment_method(), $offline, true ) ) {
		return $order->has_status( 'completed' ) ? 'paid' : 'pending';
	}
	return $order->has_status( array( 'processing', 'completed' ) ) ? 'paid' : 'pending';
}

function lauke_get_order_received_view( WC_Order $order ): array {
	$pp        = class_exists( 'Checkout_LaukeTours_Passengers_Post_Payment' ) && Checkout_LaukeTours_Passengers_Post_Payment::is_enabled();
	$form      = $pp ? Checkout_LaukeTours_Passengers_Post_Payment::get_form_data( $order ) : null;
	$state     = lauke_order_payment_state( $order );
	$requested = isset( $_GET['viajeros'] ) ? sanitize_key( wp_unslash( $_GET['viajeros'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- solo elige la vista

	$gift_only       = lauke_order_is_gift_only( $order );
	$needs_travelers = ! $gift_only && $form && $form['lines'] && $form['accepting'] && ( ! $form['complete'] || 'editar' === $requested || 'error' === $requested );
	$view            = $needs_travelers && 'luego' !== $requested ? 'travelers' : 'done';

	return array(
		'view'       => $view,
		'gift_only'  => $gift_only,
		'gift_mode'  => $gift_only ? lauke_order_gift_delivery( $order ) : '',
		'gift_date'  => $gift_only ? lauke_order_gift_send_date( $order ) : '',
		'state'      => $state,
		'later'      => 'luego' === $requested && $form && ! $form['complete'],
		'complete'   => $gift_only || ! $form ? true : $form['complete'],
		'number'     => $order->get_order_number(),
		'email'      => $order->get_billing_email(),
		'method'     => $order->get_payment_method_title(),
		'summary'    => lauke_trip_summary_from_order( $order ),
		'form'       => $form,
		'later_url'  => add_query_arg( 'viajeros', 'luego', $order->get_checkout_order_received_url() ),
		'edit_url'   => add_query_arg( 'viajeros', 'editar', $order->get_checkout_order_received_url() ) . '#viajeros',
		'steps'      => lauke_checkout_steps( 'travelers' === $view ? 'travelers' : 'done', $gift_only ),
		'tours_url'  => lauke_explore_url(),
		'voucher'    => ! $gift_only && function_exists( 'lauke_voucher_available' ) && lauke_voucher_available( $order ) ? lauke_voucher_url( $order ) : '',
	);
}

/** Bajada de "¡Gracias por tu compra!" / "Recibimos tu compra." según el pago y la entrega de la gift card. */
function lauke_gift_thankyou_text( string $state, string $mode, string $email, string $send_date = '' ): string {
	if ( $send_date && 'email' === $mode ) {
		/* translators: 1: email, 2: fecha */
		return sprintf( __( 'Te enviamos la confirmación a %1$s. La gift card le llega por email a quien se la regalaste el %2$s, el día que elegiste.', 'lauke-tours' ), $email, $send_date );
	}
	if ( 'paid' === $state ) {
		if ( 'print' === $mode ) {
			/* translators: %s: email */
			return sprintf( __( 'Te enviamos la confirmación y la gift card en PDF a %s, lista para imprimir.', 'lauke-tours' ), $email );
		}
		/* translators: %s: email */
		return sprintf( __( 'Te enviamos la confirmación a %s. La gift card le llega por email a quien se la regalaste.', 'lauke-tours' ), $email );
	}
	if ( 'print' === $mode ) {
		/* translators: %s: email */
		return sprintf( __( 'Te escribimos a %s para coordinar el pago. Cuando se acredite, te enviamos la gift card en PDF para imprimir.', 'lauke-tours' ), $email );
	}
	/* translators: %s: email */
	return sprintf( __( 'Te escribimos a %s para coordinar el pago. Cuando se acredite, la gift card le llega por email a quien se la regalaste.', 'lauke-tours' ), $email );
}
