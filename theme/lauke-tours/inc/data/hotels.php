<?php
/**
 * Adaptador Hotel (CPT `hoteles`) → tarjeta, listado (/hoteles/, Figma "Hoteles"), ficha simple (prototipo) y
 * landing de marca blanca (recrea la plantilla Elementor #19681; sin Figma, decisión 2026-10-07).
 * Marca y contexto del hotel: plugin lauke-hoteles (`lauke_hotel_context()`); acá solo se normaliza.
 * Ver PLAN-HOTELES-MARCA-BLANCA.md y CONTENT-MODEL.md › Hotel.
 */

defined( 'ABSPATH' ) || exit;

/** Hotel de marca blanca de la navegación actual, o null (sin plugin → siempre null). */
function lauke_current_hotel(): ?Lauke_Hotel {
	return function_exists( 'lauke_hotel_context' ) ? lauke_hotel_context() : null;
}

/** "Seguir explorando" (carrito, pedido recibido): en la marca blanca vuelve a la landing del hotel, que tiene sus tours. */
function lauke_explore_url(): string {
	$hotel = lauke_current_hotel();
	return $hotel ? $hotel->permalink() : home_url( '/todos/' );
}

/** Enlace a una página del recorrido (Mis reservas) que conserva la marca blanca aunque la compra ya haya cerrado el contexto. */
function lauke_hotel_url( string $url ): string {
	$hotel = lauke_current_hotel();
	return $hotel ? add_query_arg( 'hotel_id', $hotel->id(), $url ) : $url;
}

// Mis reservas es parte del recorrido del huésped: no sale de la marca blanca (plugin lauke-hoteles).
add_filter( 'lauke_hotel_context_keeps', static fn( bool $keeps ): bool => $keeps || ( function_exists( 'lauke_is_my_bookings' ) && lauke_is_my_bookings() ) );

/**
 * Marca para cabecera/pie en contexto de hotel, o null.
 * @return array{id:int,name:string,url:string,logo_id:int}|null
 */
function lauke_get_hotel_brand(): ?array {
	$hotel = lauke_current_hotel();
	return $hotel ? array(
		'id'      => $hotel->id(),
		'name'    => $hotel->name(),
		'url'     => $hotel->permalink(),
		'logo_id' => $hotel->logo_id(),
	) : null;
}

/** En contexto de hotel, WhatsApp sale con "¡Hola! Les escribo desde {hotel}." (como el snippet #6). */
add_filter( 'lauke_globals', function ( array $g ): array {
	$hotel = lauke_current_hotel();
	if ( $hotel ) {
		$g['whatsapp']['message'] = $hotel->whatsapp_message();
	}
	return $g;
} );
// Ídem el botón flotante de Joinchat (el snippet #6 lo reescribía por JS). Corre en `wp`, antes de pintar.
add_filter( 'joinchat_settings', function ( array $settings ): array {
	$hotel = lauke_current_hotel();
	if ( $hotel ) {
		$settings['message_send'] = $hotel->whatsapp_message();
	}
	return $settings;
} );

/**
 * Paleta del hotel sobre los tokens de marca (PLAN-HOTELES §6): los componentes ya consumen
 * --color-brand-primary/--color-brand-hover; --color-on-brand es el texto sobre ese color (sin hotel no
 * se define y cada componente usa su valor de siempre, --color-text-primary).
 */
add_action( 'wp_head', function () {
	$hotel   = lauke_current_hotel();
	$palette = $hotel ? $hotel->palette() : array();
	if ( ! $palette ) {
		return;
	}
	printf(
		"<style id=\"lauke-hotel-palette\">:root{--color-brand-primary:%s;--color-brand-hover:%s;--color-on-brand:%s;--color-brand-on-dark:%s}</style>\n",
		esc_html( $palette['primary'] ),
		esc_html( $palette['hover'] ),
		esc_html( $palette['on_primary'] ),
		esc_html( $palette['on_dark'] ?? $palette['primary'] )
	);
}, 20 );

add_filter( 'body_class', function ( array $classes ): array {
	if ( lauke_current_hotel() ) {
		$classes[] = 'has-hotel-context';
	}
	return $classes;
} );

/** Página del hotel (landing o ficha) y listado: también pasan por este adaptador. */
function lauke_is_hotel_page(): bool {
	return is_singular( 'hoteles' ) || is_post_type_archive( 'hoteles' );
}

/** Imágenes del hotel: destacada + galería (`[{id,url}]`), sin repetir. */
function lauke_hotel_images( int $id ): array {
	$images = array();
	if ( get_post_thumbnail_id( $id ) ) {
		$images[] = (int) get_post_thumbnail_id( $id );
	}
	foreach ( lauke_gallery_ids( get_post_meta( $id, 'galeria', true ) ) as $img ) {
		if ( ! in_array( $img, $images, true ) ) {
			$images[] = $img;
		}
	}
	return $images;
}

/** Banner `{id,url}` → ID de adjunto (0 si no hay). */
function lauke_hotel_media_id( $value ): int {
	$id = is_array( $value ) ? (int) ( $value['id'] ?? 0 ) : ( is_numeric( $value ) ? (int) $value : 0 );
	return $id && wp_attachment_is_image( $id ) ? $id : 0;
}

/**
 * HotelCard (handoff §6.3; Figma "Hoteles": foto, nombre, ubicación y flecha).
 * Ubicación: "Mendoza, Argentina" como en Figma (la meta `ciudad` es la dirección completa: va en la ficha).
 * @return array{id:int,title:string,url:string,image_id:int,location:string,stars:int,site_url:string}|null
 */
function lauke_get_hotel_card( $post ): ?array {
	$post = get_post( $post );
	if ( ! $post || 'hoteles' !== $post->post_type || 'publish' !== $post->post_status ) {
		return null;
	}
	return array(
		'id'       => $post->ID,
		'title'    => html_entity_decode( get_the_title( $post ) ),
		'url'      => get_permalink( $post ),
		'image_id' => lauke_hotel_images( $post->ID )[0] ?? 0,
		'location' => sprintf( /* translators: %s: destino */ __( '%s, Argentina', 'lauke-tours' ), lauke_destino() ),
		// Categoría del hotel (meta `rating`, 1 a 5; revisión cliente #1, H7) y su página en hoteles.lauketours.com (H9).
		'stars'    => max( 0, min( 5, (int) get_post_meta( $post->ID, 'rating', true ) ) ),
		'site_url' => esc_url_raw( trim( (string) get_post_meta( $post->ID, 'url', true ) ) ),
	);
}

/** /hoteles/ (Figma "Hoteles"). Orden de Figma = más nuevos primero. */
function lauke_get_hotel_archive(): array {
	$posts = get_posts( array(
		'post_type'   => 'hoteles',
		'post_status' => 'publish',
		'numberposts' => -1,
		'orderby'     => 'date',
		'order'       => 'DESC',
	) );
	return array(
		'breadcrumb' => array(
			array( 'label' => __( 'Inicio', 'lauke-tours' ), 'url' => home_url( '/' ) ),
			array( 'label' => __( 'Hoteles', 'lauke-tours' ), 'url' => '' ),
		),
		'eyebrow'    => sprintf( /* translators: %s: destino */ __( 'Descubrí %s', 'lauke-tours' ), lauke_destino() ),
		'title'      => sprintf( /* translators: %s: destino */ __( 'Tu lugar en %s.', 'lauke-tours' ), lauke_destino() ),
		'lead'       => __( 'Elegí dónde querés descansar entre una experiencia y la próxima.', 'lauke-tours' ),
		'cards'      => array_values( array_filter( array_map( 'lauke_get_hotel_card', $posts ) ) ),
		// Figma: formulario "Encontrá tu alojamiento ideal" (plugin lauke-consultas, etapa Contacto).
		'inquiry'    => array(
			'eyebrow' => __( 'Armemos tu próximo viaje', 'lauke-tours' ),
			'title'   => __( 'Encontrá tu alojamiento ideal', 'lauke-tours' ),
			'text'    => sprintf( /* translators: %s: destino */ __( 'Contanos qué tenés en mente. Te ayudamos a encontrar tu experiencia en %s.', 'lauke-tours' ), lauke_destino() ),
			'form'    => lauke_get_consult_form( 'alojamiento' ),
		),
	);
}

/** Ficha simple (hotel sin landing; prototipo /hoteles/:id/): foto/galería, dirección, consulta y habitaciones. */
function lauke_get_hotel_detail( WP_Post $post ): array {
	$id    = $post->ID;
	$title = html_entity_decode( get_the_title( $post ) );
	$rooms = esc_url_raw( trim( (string) get_post_meta( $id, 'url', true ) ) );
	$addr  = lauke_plain( get_post_meta( $id, 'ciudad', true ) );
	$g     = lauke_get_globals();
	// Mensaje de los ajustes + el hotel, para que el equipo sepa por cuál consultan.
	$msg   = trim( $g['whatsapp']['message'] . ' ' . sprintf( /* translators: %s: hotel */ __( 'Quiero consultar por %s.', 'lauke-tours' ), $title ) );
	$wa    = $g['whatsapp']['url'] ? $g['whatsapp']['url'] . '?text=' . rawurlencode( $msg ) : lauke_whatsapp_url();

	return array(
		'id'          => $id,
		'title'       => $title,
		'url'         => get_permalink( $post ),
		'breadcrumb'  => array(
			array( 'label' => __( 'Inicio', 'lauke-tours' ), 'url' => home_url( '/' ) ),
			array( 'label' => __( 'Hoteles', 'lauke-tours' ), 'url' => get_post_type_archive_link( 'hoteles' ) ),
			array( 'label' => $title, 'url' => '' ),
		),
		'eyebrow'     => sprintf( /* translators: %s: destino */ __( 'Hotel · %s', 'lauke-tours' ), lauke_destino() ),
		'subtitle'    => '',
		'meta'        => array(),
		'share_label' => __( 'Compartir este hotel', 'lauke-tours' ),
		'copy_label'  => __( 'Copiar enlace de este hotel', 'lauke-tours' ),
		'images'      => lauke_hotel_images( $id ),
		'video'       => null,
		'facts_label' => __( 'Datos del hotel', 'lauke-tours' ),
		'facts'       => '' !== $addr ? array( array( 'icon' => 'pin', 'label' => __( 'Dirección', 'lauke-tours' ), 'value' => $addr, 'wide' => true ) ) : array(),
		'description' => trim( wp_strip_all_tags( $post->post_content ) ) ? apply_filters( 'the_content', $post->post_content ) : '', // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
		'consult'     => array(
			'eyebrow'   => __( 'Tu estadía', 'lauke-tours' ),
			'title'     => __( 'Consultá por tu estadía', 'lauke-tours' ), // prototipo
			'text'      => __( 'Te ayudamos con fechas, tarifas y disponibilidad.', 'lauke-tours' ),
			'note'      => '',
			'url'       => $wa,
			'secondary' => $rooms ? array( 'label' => __( 'Ver habitaciones', 'lauke-tours' ), 'url' => $rooms ) : null,
		),
	);
}

/**
 * Tours de la landing (`tours-relacionados`), en el orden cargado; solo publicados. El enlace lleva ?hotel_id
 * para que la marca siga aunque la sesión no exista (otra pestaña, enlace compartido).
 */
function lauke_hotel_tour_cards( Lauke_Hotel $hotel, array $exclude = array(), int $limit = -1, bool $priced_only = false ): array {
	$cards = array();
	foreach ( (array) get_post_meta( $hotel->id(), 'tours-relacionados', true ) as $product_id ) {
		$card = in_array( (int) $product_id, $exclude, true ) ? null : lauke_get_tour_card( (int) $product_id );
		if ( ! $card || isset( $cards[ $card['id'] ] ) || ( $priced_only && '' === $card['price'] ) ) {
			continue;
		}
		$card['url']          = add_query_arg( 'hotel_id', $hotel->id(), $card['url'] );
		$cards[ $card['id'] ] = $card;
		if ( $limit > 0 && count( $cards ) >= $limit ) {
			break;
		}
	}
	return array_values( $cards );
}

/** Landing de marca blanca (recrea la plantilla Elementor "Vista de Hotel" #19681). */
function lauke_get_hotel_landing( Lauke_Hotel $hotel ): array {
	$id     = $hotel->id();
	$banner = array(
		'desktop' => lauke_hotel_media_id( get_post_meta( $id, 'banner-desktop', true ) ),
		'mobile'  => lauke_hotel_media_id( get_post_meta( $id, 'banner-mobile', true ) ),
	);

	return array(
		'id'       => $id,
		'title'    => $hotel->name(),
		'url'      => $hotel->permalink(),
		'banner'   => $banner['desktop'] || $banner['mobile'] ? $banner : null,
		// Textos de la plantilla actual.
		'benefits' => array(
			'title' => __( 'Viajá mejor, pagá menos', 'lauke-tours' ),
			'items' => array(
				array( 'icon' => 'star', 'title' => __( 'Beneficios exclusivos para huéspedes', 'lauke-tours' ), 'text' => __( 'Accedé a precios especiales solo por alojarte en este hotel', 'lauke-tours' ) ),
				array( 'icon' => 'bag', 'title' => __( 'Pagá menos en tus experiencias', 'lauke-tours' ), 'text' => __( 'Descuentos reales en tours, traslados y actividades seleccionadas.', 'lauke-tours' ) ),
				array( 'icon' => 'shield-check', 'title' => __( 'Precios no disponibles online', 'lauke-tours' ), 'text' => __( 'Tarifas negociadas directamente con el hotel. Mejor precio garantizado.', 'lauke-tours' ) ),
			),
		),
		'tours_title' => __( 'Actividades disponibles', 'lauke-tours' ),
		'tours'       => lauke_hotel_tour_cards( $hotel ),
		'whatsapp'    => lauke_whatsapp_url(),
	);
}

/**
 * Ficha de tour dentro de la marca blanca: sin breadcrumb hacia el catálogo de Lauke (como el snippet #6), y
 * "También podría gustarte" / "Sumá otra experiencia" con los tours del hotel (precios para huéspedes) en
 * lugar de los del catálogo.
 */
add_filter( 'lauke_tour_detail', function ( array $detail ): array {
	$hotel = lauke_current_hotel();
	if ( $hotel ) {
		$detail['breadcrumb'] = array();
		$detail['related']    = lauke_hotel_tour_cards( $hotel, array( $detail['id'] ), 3 );
		$detail['upsell']     = $detail['booking']['bookable'] ? lauke_hotel_tour_cards( $hotel, array( $detail['id'] ), 3, true ) : array();
		$detail['explore_url'] = $hotel->permalink();
		// Los enlaces internos de la descripción (SEO) llevan al catálogo de Lauke: en la marca blanca queda el texto.
		$detail['description'] = preg_replace( '#<a\s[^>]*href=["\']' . preg_quote( home_url(), '#' ) . '[^>]*>(.*?)</a>#is', '$1', $detail['description'] );
	}
	return $detail;
} );

/**
 * Hotel desde el que se vendió un pedido (meta `_lauke_hotel_id`, plugin lauke-hoteles), aunque hoy ya no tenga la
 * landing activa. Co-branding después de la compra (opción B, 2026-11-17): Lauke sigue siendo quien emite y opera
 * (remitente, voucher, contactos, legales) y el hotel se ve en el email y en el voucher.
 */
function lauke_order_hotel( WC_Order $order ): ?Lauke_Hotel {
	return class_exists( 'Lauke_Hotel_Context' ) ? Lauke_Hotel_Context::hotel_for_order( $order ) : null;
}

// Email de compra al cliente: franja con el logo del hotel al principio del contenido (antes de los bloques del plugin
// checkout-lauketours, prioridad 5). Solo emails del pedido al cliente; el admin ya ve el hotel en el pedido.
add_action( 'woocommerce_email_before_order_table', function ( $order, $sent_to_admin, $plain_text, $email = null ) {
	$ids = array( 'customer_processing_order', 'customer_on_hold_order', 'customer_completed_order' );
	if ( $sent_to_admin || ! $order instanceof WC_Order || ! $email || ! in_array( $email->id, $ids, true ) ) {
		return;
	}
	$hotel = lauke_order_hotel( $order );
	if ( ! $hotel ) {
		return;
	}
	/* translators: %s: hotel */
	$text = __( 'Reservaste a través de %s. Lauke Tours organiza tu experiencia y te acompaña durante todo el viaje: ante cualquier consulta, escribinos a nosotros.', 'lauke-tours' );
	if ( $plain_text ) {
		echo "\n" . esc_html( sprintf( $text, $hotel->name() ) ) . "\n\n";
		return;
	}
	$logo = $hotel->logo_id() ? wp_get_attachment_image_url( $hotel->logo_id(), 'medium' ) : '';
	echo '<table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" style="margin:0 0 24px;border:1px solid #E6E1DB;border-radius:8px;background:#FAF6F1;"><tr>';
	if ( $logo ) {
		printf( '<td width="120" style="padding:16px 0 16px 20px;vertical-align:middle;"><img src="%s" alt="%s" width="120" style="display:block;border:0;width:120px;max-width:120px;height:auto;"></td>', esc_url( $logo ), esc_attr( $hotel->name() ) );
	}
	printf( '<td style="padding:16px 20px;vertical-align:middle;font-size:14px;line-height:150%%;color:#231F20;">%s</td>', wp_kses( sprintf( esc_html( $text ), '<strong>' . esc_html( $hotel->name() ) . '</strong>' ), array( 'strong' => array() ) ) );
	echo '</tr></table>';
}, 4, 4 );

/**
 * Aviso de venta al hotel (2026-11-17): cuando se acredita el pago de un pedido vendido desde su landing, un email a
 * `email_avisos` del hotel. Una sola vez por pedido (`_lauke_hotel_notified`), con nota en el pedido. Lleva reserva,
 * tours, fechas, horarios, viajeros y nombre del titular; sin precios ni datos de contacto (decisión 2026-11-17). En
 * español siempre: es un aviso interno para la recepción, aunque el huésped haya comprado en otro idioma.
 */
function lauke_hotel_sale_recipients( Lauke_Hotel $hotel ): array {
	$raw = (string) get_post_meta( $hotel->id(), 'email_avisos', true );
	return array_values( array_filter( array_map( 'sanitize_email', preg_split( '/[\s,;]+/', $raw ) ), 'is_email' ) );
}

function lauke_hotel_sale_notify( WC_Order $order ): bool {
	$hotel = lauke_order_hotel( $order );
	if ( ! $hotel || $order->get_meta( '_lauke_hotel_notified' ) || 'paid' !== lauke_order_payment_state( $order ) ) {
		return false;
	}
	$to = lauke_hotel_sale_recipients( $hotel );
	if ( ! $to || ! function_exists( 'WC' ) ) {
		return false;
	}

	$switched = switch_to_locale( (string) get_option( 'WPLANG' ) ?: 'es_ES' );
	$rows     = array( array( 'Reserva', '#' . $order->get_order_number() ), array( 'Titular', trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ) ) );
	$tours    = '';
	foreach ( $order->get_items() as $item ) {
		$product = $item instanceof WC_Order_Item_Product ? $item->get_product() : null;
		if ( ! $product || lauke_is_gift_card( $product ) ) {
			continue;
		}
		$line   = lauke_trip_line( $product, (array) $item->get_meta( 'yith_booking_data' ), '' );
		$hour   = trim( (string) get_post_meta( $product->get_parent_id() ?: $product->get_id(), 'horario', true ) );
		$detail = array_filter( array( 'Fecha' => $line['date'], 'Horario' => $hour, 'Viajeros' => $line['people'] ) );
		$tours .= '<h3 style="margin:24px 0 8px;">' . esc_html( $line['title'] ) . '</h3><table cellspacing="0" cellpadding="6" border="0" style="width:100%;border-collapse:collapse;">';
		foreach ( $detail as $label => $value ) {
			$tours .= '<tr><th style="text-align:left;width:120px;border-bottom:1px solid #E6E1DB;">' . esc_html( $label ) . '</th><td style="border-bottom:1px solid #E6E1DB;">' . esc_html( $value ) . '</td></tr>';
		}
		$tours .= '</table>';
	}
	if ( $switched ) {
		restore_previous_locale();
	}
	if ( '' === $tours ) {
		return false; // sin tours (p. ej. solo gift card): nada que avisar
	}

	$g    = lauke_get_globals();
	$head = '<table cellspacing="0" cellpadding="6" border="0" style="width:100%;border-collapse:collapse;">';
	foreach ( $rows as list( $label, $value ) ) {
		$head .= '<tr><th style="text-align:left;width:120px;border-bottom:1px solid #E6E1DB;">' . esc_html( $label ) . '</th><td style="border-bottom:1px solid #E6E1DB;">' . esc_html( $value ) . '</td></tr>';
	}
	$head   .= '</table>';
	$contact = implode( ' · ', array_filter( array( $g['email_bookings'], $g['whatsapp']['display'] ? 'WhatsApp ' . $g['whatsapp']['display'] : '' ) ) );
	$body    = '<p>Hola, equipo de ' . esc_html( $hotel->name() ) . ':</p>'
		. '<p>Un huésped reservó una experiencia desde la página del hotel. Lauke Tours se ocupa de la organización y del contacto con el huésped; este aviso es para que estén al tanto.</p>'
		. $head . $tours
		. ( $contact ? '<p style="margin-top:24px;">Ante cualquier consulta sobre esta reserva: ' . esc_html( $contact ) . '.</p>' : '' );
	$subject = sprintf( 'Nueva reserva de un huésped de %1$s (#%2$s)', $hotel->name(), $order->get_order_number() );
	$mailer  = WC()->mailer();
	// Encabezado: el logo de Lauke (el del voucher) en lugar del banner "Estás a un paso de Mendoza" de los emails al
	// cliente, que le habla al turista.
	$logo    = static fn() => LAUKE_THEME_URI . '/assets/img/voucher/lauke-tours-actividades.png';
	add_filter( 'pre_option_woocommerce_email_header_image', $logo );
	$message = $mailer->wrap_message( 'Nueva reserva de un huésped', $body );
	remove_filter( 'pre_option_woocommerce_email_header_image', $logo );
	$sent    = $mailer->send( implode( ',', $to ), $subject, $message, array( 'Content-Type: text/html; charset=UTF-8' ) );

	if ( $sent ) {
		$order->update_meta_data( '_lauke_hotel_notified', time() );
		$order->save_meta_data();
	}
	$order->add_order_note( $sent ? sprintf( 'Aviso de venta enviado a %1$s (%2$s).', $hotel->name(), implode( ', ', $to ) ) : sprintf( 'No se pudo enviar el aviso de venta a %s.', $hotel->name() ) );
	return (bool) $sent;
}

// Pago acreditado: tarjeta → "En proceso"; pago con agente / transferencia → "Completado" (lauke_order_payment_state).
add_action( 'woocommerce_order_status_changed', static function ( $order_id, $from, $to, $order ) {
	if ( $order instanceof WC_Order ) {
		lauke_hotel_sale_notify( $order );
	}
}, 20, 4 );

