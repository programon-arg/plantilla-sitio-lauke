<?php
/**
 * Adaptador de Global settings (handoff §10, CONTENT-MODEL.md › Editorial / globales).
 *
 * Fuente: admin › "Ajustes del sitio" (opción `lauke_ajustes`, plugin lauke-content-model). Un campo
 * vacío no se muestra. Filtrable con `lauke_globals`.
 */

defined( 'ABSPATH' ) || exit;

function lauke_get_globals(): array {
	static $globals = null;
	if ( null !== $globals ) {
		return $globals;
	}

	$o   = (array) get_option( 'lauke_ajustes', array() );
	$get = static fn( string $key ): string => trim( (string) ( $o[ $key ] ?? '' ) );
	$url = static fn( string $key ): string => esc_url_raw( $get( $key ) );

	$whatsapp = preg_replace( '/\D/', '', $get( 'whatsapp_numero' ) );

	$globals = apply_filters( 'lauke_globals', array(
		'site_name'     => get_bloginfo( 'name' ),
		'home_url'      => home_url( '/' ),
		'logo_id'       => (int) get_theme_mod( 'custom_logo' ),
		'whatsapp'      => array(
			'number'  => $whatsapp,
			'display' => $get( 'telefono_visible' ),
			'url'     => $whatsapp ? 'https://wa.me/' . $whatsapp : '',
			'message' => $get( 'whatsapp_mensaje' ),
		),
		'email_bookings'  => sanitize_email( $get( 'email_reservas' ) ),
		'email_admin'     => sanitize_email( $get( 'email_administracion' ) ),
		'location'        => wp_strip_all_tags( $get( 'direccion' ) ),
		'location_url'    => $url( 'mapa_url' ),
		'contact_url'     => home_url( '/contacto/' ),
		'logo_inverse_id' => (int) $get( 'logo_pie' ),
		'evt_legajo'      => wp_strip_all_tags( $get( 'legajo_evt' ) ),
		// Voucher (2026-11-04). Con valor por defecto por si el ajuste todavía no se guardó.
		'hours'           => wp_strip_all_tags( $get( 'horario_atencion' ) ) ?: __( 'Lunes a domingo de 07:30 a 20:00 hs.', 'lauke-tours' ),
		'emergency'       => array_values( array_filter( array_map( 'trim', explode( ',', $get( 'telefonos_emergencia' ) ?: '+54 9 261 2050528, +54 9 261 5267200' ) ) ) ),
		'company'         => wp_strip_all_tags( $get( 'razon_social' ) ) ?: 'Lauke SRL',
		'social'          => array(
			'instagram' => $url( 'instagram' ),
			'facebook'  => $url( 'facebook' ),
		),
		// Pestaña "Empresas": se muestra si hay texto y enlace.
		'business'       => array(
			'label' => wp_strip_all_tags( $get( 'empresas_texto' ) ),
			'url'   => $url( 'empresas_url' ),
		),
		'cart_url'       => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '',
	) );

	return $globals;
}

/**
 * Enlace de consulta por WhatsApp con el mensaje inicial de los ajustes. Sin número cargado → página
 * de contacto (los botones de consulta nunca quedan rotos).
 */
function lauke_whatsapp_url( bool $with_message = true ): string {
	$w = lauke_get_globals()['whatsapp'];
	if ( '' === $w['url'] ) {
		return lauke_get_globals()['contact_url'];
	}
	return $with_message && '' !== $w['message'] ? $w['url'] . '?text=' . rawurlencode( $w['message'] ) : $w['url'];
}

/** Cantidad de ítems del carrito (0 si Woo no está o no hay sesión). */
function lauke_get_cart_count(): int {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return 0;
	}
	return (int) WC()->cart->get_cart_contents_count();
}
