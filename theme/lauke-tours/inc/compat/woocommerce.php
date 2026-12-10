<?php
/**
 * Ajustes de WooCommerce para el flujo de reserva del theme (migration-harness/CHECKOUT.md).
 * Solo presentación: los datos y validaciones siguen en Woo y en el plugin checkout-lauketours.
 */

defined( 'ABSPATH' ) || exit;

// Carrito, checkout y pedido recibido se dibujan con las plantillas del theme (páginas armadas con Elementor).
add_filter( 'lauke_migrated_pages', static function ( array $pages ): array {
	return $pages + array(
		'carrito'   => 'page-carrito.php',
		'checkout'  => 'page-checkout.php',
		'thank-you' => 'page-thank-you.php', // URL de "pedido recibido" actual (Elementor Pro): se conserva.
	);
} );

add_action( 'init', static function () {
	// Cupón en el paso 1 (Figma), no en el checkout.
	remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 );
	// La tabla de detalle de Woo se reemplaza por el resumen "Tu viaje a Mendoza" (thankyou.php).
	remove_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', 10 );
	// El carrito vacío ya tiene su mensaje (cart/cart-empty.php).
	remove_action( 'woocommerce_cart_is_empty', 'wc_empty_cart_message', 10 );
} );

/**
 * Titular (paso 3): orden y etiquetas de Figma. Después de Addify Custom Fields (prioridad 100), que
 * reordena y renombra los campos según su configuración.
 */
add_filter( 'woocommerce_checkout_fields', static function ( array $fields ): array {
	$copy = array(
		'billing_first_name'       => array( __( 'Nombre', 'lauke-tours' ), 10, 'given-name' ),
		'billing_last_name'        => array( __( 'Apellido', 'lauke-tours' ), 20, 'family-name' ),
		'billing_document_type'    => array( __( 'Tipo de documento', 'lauke-tours' ), 28, 'off' ), // checkout-lauketours (2026-10-28)
		'crp_afip_document_number' => array( __( 'Número de documento', 'lauke-tours' ), 30, 'off' ),
		'billing_email'            => array( __( 'Email de contacto', 'lauke-tours' ), 40, 'email' ),
		'billing_phone'            => array( __( 'Teléfono', 'lauke-tours' ), 50, 'tel' ),
	);
	foreach ( $copy as $key => [ $label, $priority, $autocomplete ] ) {
		if ( isset( $fields['billing'][ $key ] ) ) {
			$fields['billing'][ $key ]['label']        = $label;
			$fields['billing'][ $key ]['priority']     = $priority;
			$fields['billing'][ $key ]['placeholder']  = '';
			$fields['billing'][ $key ]['autocomplete'] = $autocomplete;
			$fields['billing'][ $key ]['class']        = array( in_array( $key, array( 'billing_first_name', 'billing_last_name', 'billing_document_type', 'crp_afip_document_number' ), true ) ? 'form-row-half' : 'form-row-wide' );
		}
	}
	if ( isset( $fields['billing']['billing_document_type'] ) ) { // opciones traducidas (en /en/ y /pt/ las lee un extranjero)
		$fields['billing']['billing_document_type']['options'] = array(
			'dni'       => __( 'DNI (Argentina)', 'lauke-tours' ),
			'pasaporte' => __( 'Pasaporte', 'lauke-tours' ),
		);
		// En inglés y portugués casi siempre compra un extranjero: arranca en Pasaporte.
		$fields['billing']['billing_document_type']['default'] = str_starts_with( determine_locale(), 'es' ) ? 'dni' : 'pasaporte';
	}
	return $fields;
}, 1000 );

add_filter( 'woocommerce_order_button_text', static fn() => __( 'Confirmar y pagar', 'lauke-tours' ) );

// Texto del checkbox de términos. Elementor Pro (todavía activo) lo pisa con el de su widget de checkout ("He leído y
// acepto las condiciones" + enlace = "las condiciones términos y condiciones"; revisión cliente #1, T18). Prioridad 99
// para ganarle; `[terms]` lo reemplaza Woo por el enlace a la página de términos.
add_filter( 'woocommerce_get_terms_and_conditions_checkbox_text', static fn() => __( 'He leído y acepto los [terms]', 'lauke-tours' ), 99 );

/** Íconos de pasarelas con alt igual al título (p.ej. "Efectivo" de Mercado Pago): decorativos, el texto ya está. */
add_filter( 'woocommerce_gateway_icon', static function ( $icon, $id ) {
	$gateways = WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : array();
	$title    = isset( $gateways[ $id ] ) ? wp_strip_all_tags( $gateways[ $id ]->get_title() ) : '';
	return '' !== $title ? str_replace( 'alt="' . esc_attr( $title ) . '"', 'alt=""', (string) $icon ) : $icon;
}, 20, 2 );

/**
 * Errores del checkout: "Facturación Nombre es un campo requerido." → "Nombre es un campo requerido.". El checkout
 * tiene un solo bloque de datos (no hay envío), así que el prefijo "Facturación" de Woo no aporta y confunde.
 */
add_filter( 'woocommerce_checkout_required_field_notice', function ( string $notice, string $label ): string {
	$prefix = trim( sprintf( _x( 'Billing %s', 'checkout-validation', 'woocommerce' ), '' ) );
	return '' !== $prefix ? str_replace( esc_html( $label ), esc_html( trim( preg_replace( '/^' . preg_quote( $prefix, '/' ) . '\s*/u', '', $label ) ) ), $notice ) : $notice;
}, 10, 2 );

/**
 * Emails al cliente con el pago acreditado: sin las instrucciones del medio de pago offline. Woo las imprime en todos
 * los emails ("Pago a gestionar con agente": "requiere confirmación manual… no se cobrará hasta confirmar"), y en el de
 * pedido completado contradecían el pago acreditado y el enlace al voucher. Se vuelven a enganchar después de cada email.
 */
add_action( 'woocommerce_email_before_order_table', function ( $order, $sent_to_admin ) {
	if ( $sent_to_admin || ! $order instanceof WC_Order || ! function_exists( 'lauke_order_payment_state' ) || 'paid' !== lauke_order_payment_state( $order ) ) {
		return;
	}
	$gateway = WC()->payment_gateways() ? ( WC()->payment_gateways()->payment_gateways()[ $order->get_payment_method() ] ?? null ) : null;
	if ( $gateway && has_action( 'woocommerce_email_before_order_table', array( $gateway, 'email_instructions' ) ) ) {
		remove_action( 'woocommerce_email_before_order_table', array( $gateway, 'email_instructions' ), 10 );
		add_action( 'woocommerce_email_after_order_table', static function () use ( $gateway ) {
			add_action( 'woocommerce_email_before_order_table', array( $gateway, 'email_instructions' ), 10, 3 );
		}, 9999 );
	}
}, 9, 2 );


/**
 * Agregar al carrito lleva directo al carrito (pedido 2026-10-15), sin el aviso "se ha añadido a tu carrito / Ver
 * carrito": arriba de la ficha molestaba y en el carrito no aporta. wc_add_notice() descarta los mensajes vacíos.
 */
/*
 * Sin precarga especulativa (WordPress precarga en Chrome los enlaces internos al apretarlos) para carrito, checkout y
 * Mis reservas: dependen de la sesión y una precarga vieja mostraba el carrito sin el último tour agregado hasta
 * recargar (revisión del cliente #1, 2026-10-25). Con y sin prefijo de idioma (/en/, /pt/).
 */
add_filter( 'wp_speculation_rules_href_exclude_paths', static function ( array $paths ): array {
	$urls = array( wc_get_cart_url(), wc_get_checkout_url() );
	if ( function_exists( 'lauke_my_bookings_url' ) ) {
		$urls[] = lauke_my_bookings_url();
	}
	foreach ( $urls as $url ) {
		$path = untrailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) );
		if ( '' !== $path ) {
			$paths[] = $path . '/*';
			$paths[] = '/*' . $path . '/*';
		}
	}
	return $paths;
} );

add_filter( 'woocommerce_add_to_cart_redirect', static fn() => wc_get_cart_url() );
add_filter( 'wc_add_to_cart_message_html', '__return_empty_string' );

/**
 * "Cambiar fecha o viajeros" del carrito: la ficha llega con ?reemplazar={clave del ítem}. Se pasa la clave en el
 * formulario y, cuando el nuevo ítem se agrega bien, se quita el anterior (no antes: si la persona se arrepiente, no
 * pierde lo que tenía en el carrito). Si Woo junta los dos en el mismo ítem (misma reserva), se deja la cantidad nueva.
 */
add_action( 'woocommerce_before_add_to_cart_button', static function () {
	$key = isset( $_GET['reemplazar'] ) ? sanitize_key( wp_unslash( $_GET['reemplazar'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$item = $key && WC()->cart ? WC()->cart->get_cart_item( $key ) : array();
	if ( $item && (int) $item['product_id'] === (int) get_the_ID() ) {
		echo '<input type="hidden" name="lauke_reemplazar" value="' . esc_attr( $key ) . '">';
	}
} );
add_action( 'woocommerce_add_to_cart', static function ( $new_key, $product_id, $quantity ) {
	$old = isset( $_POST['lauke_reemplazar'] ) ? sanitize_key( wp_unslash( $_POST['lauke_reemplazar'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( ! $old || ! WC()->cart || ! WC()->cart->get_cart_item( $old ) ) {
		return;
	}
	if ( $old === $new_key ) {
		WC()->cart->set_quantity( $new_key, (int) $quantity, false );
	} else {
		WC()->cart->remove_cart_item( $old );
	}
	unset( $_POST['lauke_reemplazar'] ); // una sola vez por envío
}, 10, 3 );

/** Aviso "… eliminado": la traducción de Woo deja comillas rectas con espacios (" Tour "); se usan comillas tipográficas. */
add_filter( 'woocommerce_cart_item_removed_title', static function ( $title, $cart_item ) {
	$product = $cart_item['data'] ?? null;
	return $product instanceof WC_Product ? '“' . $product->get_name() . '”' : $title;
}, 10, 2 );
