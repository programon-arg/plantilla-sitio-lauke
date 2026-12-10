<?php
/**
 * Adaptador Contacto (/contacto/, Figma "Contacto") y formularios de consulta (plugin lauke-consultas).
 * Decisiones 2026-10-07 (CONTENT-MODEL › Contacto): "Agendar una llamada" abre WhatsApp, sin "Seguínos en
 * redes" (no está en Figma), consultas registradas en el admin.
 */

defined( 'ABSPATH' ) || exit;

// /contacto/ (página Elementor #22375) se dibuja con la plantilla del theme.
add_filter( 'lauke_migrated_pages', function ( array $pages ): array {
	$pages['contacto'] = 'page-contacto.php';
	return $pages;
} );

/**
 * Formulario de consulta listo para el pattern `form/consult-form`, o null sin el plugin (el theme cae a
 * WhatsApp). En la marca blanca se guarda desde qué hotel llegó la consulta.
 */
function lauke_get_consult_form( string $id, array $context = array() ): ?array {
	if ( ! function_exists( 'lauke_consultas_form' ) ) {
		return null;
	}
	$hotel = function_exists( 'lauke_current_hotel' ) ? lauke_current_hotel() : null;
	$form  = lauke_consultas_form( $id, $context + array( 'origen' => $hotel ? sprintf( /* translators: %s: hotel */ __( 'Marca blanca: %s', 'lauke-tours' ), $hotel->name() ) : '' ) );
	if ( $form ) {
		$form['note']     = __( 'Al enviar aceptás que te contactemos para responder esta consulta.', 'lauke-tours' );
		$form['whatsapp'] = lauke_whatsapp_url();
	}
	return $form;
}

function lauke_get_contact_page(): array {
	$g  = lauke_get_globals();
	$wa = $g['whatsapp'];

	$items = array_values( array_filter( array(
		array( 'icon' => 'mail', 'label' => __( 'Email de reservas', 'lauke-tours' ), 'value' => $g['email_bookings'], 'url' => $g['email_bookings'] ? 'mailto:' . $g['email_bookings'] : '' ),
		array( 'icon' => 'mail', 'label' => __( 'Email de administración', 'lauke-tours' ), 'value' => $g['email_admin'], 'url' => $g['email_admin'] ? 'mailto:' . $g['email_admin'] : '' ),
		array( 'icon' => 'phone', 'label' => __( 'Teléfono / WhatsApp', 'lauke-tours' ), 'value' => $wa['display'], 'url' => $wa['url'], 'external' => true ),
		array( 'icon' => 'pin', 'label' => __( 'Visitanos', 'lauke-tours' ), 'value' => $g['location'], 'url' => $g['location_url'], 'external' => true ),
	), static fn( $i ) => '' !== $i['value'] ) );

	// "Agendar una llamada": WhatsApp con un mensaje propio (decisión 1); sin número → /contacto/.
	$call_url = $wa['url'] ? $wa['url'] . '?text=' . rawurlencode( __( '¡Hola! Quiero coordinar una llamada.', 'lauke-tours' ) ) : $g['contact_url'];

	return lauke_page_overrides( 'contacto', array(
		// Textos de Figma "Contacto".
		'intro'  => array(
			'eyebrow' => __( 'Escribinos', 'lauke-tours' ),
			'title'   => __( 'Contanos cómo podemos ayudarte', 'lauke-tours' ),
			'lead'    => __( 'Completá el formulario y te responderemos a la brevedad.', 'lauke-tours' ),
		),
		'form'   => lauke_get_consult_form( 'contacto' ),
		'direct' => array(
			'eyebrow' => __( 'Contacto directo', 'lauke-tours' ),
			'title'   => __( 'También podés escribirnos', 'lauke-tours' ),
			'items'   => $items,
			'note'    => array(
				'title' => __( 'Atención personalizada', 'lauke-tours' ),
				'text'  => sprintf( /* translators: %s: destino */ __( 'Te responde un equipo que conoce %s y puede ayudarte a planificar cada etapa.', 'lauke-tours' ), lauke_destino() ),
			),
		),
		'help'   => array(
			'eyebrow' => __( 'Hablemos de tu viaje', 'lauke-tours' ),
			'title'   => __( 'Estamos para ayudarte', 'lauke-tours' ),
			'text'    => sprintf( /* translators: %s: destino */ __( 'Contanos qué querés vivir en %s. Nuestro equipo local te responde con información clara y una propuesta pensada para vos.', 'lauke-tours' ), lauke_destino() ),
		),
		'call'   => array(
			'image_id' => lauke_site_image( 'contacto' ),
			'eyebrow'  => __( 'Una charla, sin vueltas', 'lauke-tours' ),
			'title'    => __( '¿Preferís hablar?', 'lauke-tours' ),
			'text'     => __( 'Coordiná una llamada con una persona de nuestro equipo y resolvé tus dudas antes de viajar.', 'lauke-tours' ),
			'label'    => __( 'Agendar una llamada', 'lauke-tours' ),
			'url'      => $call_url,
		),
	) );
}

/** Bloque "Sumate a nuestra Newsletter" (Figma Home y Blog). Proveedor a definir: se guarda en Consultas. */
function lauke_get_newsletter(): array {
	return array(
		'title' => __( 'Sumate a nuestra Newsletter', 'lauke-tours' ),
		'text'  => __( '¡Te enviaremos novedades, descuentos, viajes y mucho más!', 'lauke-tours' ),
		'form'  => function_exists( 'lauke_consultas_form' ) ? lauke_consultas_form( 'newsletter' ) : null,
	);
}
