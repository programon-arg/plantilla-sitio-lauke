<?php
/**
 * Voucher de la reserva en PDF (pedido del usuario, 2026-10-14).
 *
 * - Se descarga desde el paso "Listo" del checkout y desde los emails al cliente, solo con el pago acreditado
 *   (lauke_order_payment_state() === 'paid').
 * - Enlace: ?lauke_voucher={pedido}&key={order_key}. La clave del pedido es la misma que protege "pedido recibido":
 *   funciona sin cuenta (compras como invitado).
 * - PDF con Dompdf, la librería que ya trae YITH Booking (sin plugins nuevos). Sin YITH no hay voucher.
 * - Plantilla: components/patterns/voucher/document.php (HTML + CSS simple, el que entiende Dompdf).
 */

defined( 'ABSPATH' ) || exit;

const LAUKE_VOUCHER_PARAM = 'lauke_voucher';

function lauke_voucher_dompdf_autoload(): string {
	$file = WP_PLUGIN_DIR . '/yith-woocommerce-booking-premium/lib/dompdf/autoload.inc.php';
	return (string) apply_filters( 'lauke_voucher_dompdf_autoload', file_exists( $file ) ? $file : '' );
}

function lauke_voucher_available( WC_Order $order ): bool {
	return '' !== lauke_voucher_dompdf_autoload() && 'paid' === lauke_order_payment_state( $order );
}

function lauke_voucher_url( WC_Order $order ): string {
	return add_query_arg( array( LAUKE_VOUCHER_PARAM => $order->get_id(), 'key' => $order->get_order_key() ), home_url( '/' ) );
}

/** Imagen local PNG/JPG como data URI para Dompdf (sin pedidos HTTP), o ''. */
function lauke_voucher_image( string $file ): string {
	if ( '' === $file || ! is_readable( $file ) || ! preg_match( '/\.(png|jpe?g)$/i', $file ) ) {
		return '';
	}
	return 'data:image/' . ( preg_match( '/\.png$/i', $file ) ? 'png' : 'jpeg' ) . ';base64,' . base64_encode( (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
}

/** Datos normalizados del voucher. */
function lauke_get_voucher_data( WC_Order $order ): array {
	$g     = lauke_get_globals();
	$pp    = class_exists( 'Checkout_LaukeTours_Passengers_Post_Payment' ) ? Checkout_LaukeTours_Passengers_Post_Payment::get_form_data( $order ) : null;
	$hotel = function_exists( 'lauke_order_hotel' ) ? lauke_order_hotel( $order ) : null;

	// Viajeros por experiencia (plugin checkout-lauketours): nombre, apellido y documento.
	$travelers = array();
	foreach ( (array) ( $pp['lines'] ?? array() ) as $line ) {
		$people = array();
		foreach ( (array) $line['travelers'] as $t ) {
			$v = array();
			foreach ( (array) $t['fields'] as $f ) {
				$v[ preg_replace( '/^.*_(first_name|last_name|dni|birth_date)$/', '$1', $f['name'] ) ] = trim( (string) $f['value'] );
			}
			$name = trim( ( $v['first_name'] ?? '' ) . ' ' . ( $v['last_name'] ?? '' ) );
			$people[] = array( 'name' => $name, 'dni' => $v['dni'] ?? '', 'type' => (string) $t['type'] );
		}
		$travelers[ $line['name'] ] = $people;
	}

	$lines = array();
	foreach ( $order->get_items() as $item ) {
		$product = $item instanceof WC_Order_Item_Product ? $item->get_product() : null;
		if ( ! $product ) {
			continue;
		}
		$base     = lauke_trip_line( $product, (array) $item->get_meta( 'yith_booking_data' ), $order->get_formatted_line_subtotal( $item ) );
		$parent   = $product->get_parent_id() ?: $product->get_id();
		$meta     = static fn( string $key ) => get_post_meta( $parent, $key, true );
		$lines[]  = $base + array(
			'travelers' => $travelers[ $item->get_name() ] ?? $travelers[ $base['title'] ] ?? array(),
			'policies'  => wp_strip_all_tags( (string) $meta( 'politicas-de-cancelacion' ) ),
			// Detalle de la actividad (pedido del cliente 2026-11-04: "no solo el tour sino un detalle de las actividades"),
			// con los mismos datos de la ficha.
			'schedule'  => trim( (string) $meta( 'horario' ) ),
			'duration'  => trim( (string) $meta( 'duracion' ) ),
			'languages' => implode( ', ', lauke_checked_options( maybe_unserialize( $meta( 'idioma' ) ) ) ),
			'itinerary' => lauke_repeater_list( maybe_unserialize( $meta( 'itinerario' ) ), 'itinerario' ),
			'includes'  => lauke_repeater_list( maybe_unserialize( $meta( 'que-incluye-el-tour' ) ), 'incluido' ),
			'excludes'  => lauke_repeater_list( maybe_unserialize( $meta( 'que-incluye-no-el-tour' ) ), 'no_incluido' ),
			'tips'      => lauke_repeater_list( maybe_unserialize( $meta( 'tips' ) ), 'tips' ),
		);
	}

	// Logo "Lauke · Tours & actividades" (pedido del cliente 2026-11-04: versión horizontal a color, la que envió el cliente).
	$logo = LAUKE_THEME_DIR . '/assets/img/voucher/lauke-tours-actividades.png';

	return array(
		'number'    => $order->get_order_number(),
		'issued'    => wp_date( _x( 'j \\d\\e F \\d\\e Y', 'fecha del voucher (formato PHP)', 'lauke-tours' ) ),
		'holder'    => array(
			'name'  => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
			'dni'   => (string) $order->get_meta( 'billing_dni' ),
			'email' => $order->get_billing_email(),
			'phone' => $order->get_billing_phone(),
		),
		'pickup'    => (string) ( get_post_meta( $order->get_id(), 'billing_hotel', true ) ?: ( $pp['hotel']['value'] ?? '' ) ), // con "todavía no lo tengo": "A definir"
		'hotel'     => $hotel ? $hotel->name() : '',
		// Co-branding (opción B, 2026-11-17): logo del hotel junto al de Lauke. Dompdf solo con PNG/JPG.
		'hotel_logo' => $hotel ? lauke_voucher_image( (string) get_attached_file( $hotel->logo_id() ) ) : '',
		'lines'     => $lines,
		'total'     => wp_strip_all_tags( $order->get_formatted_order_total() ),
		'method'    => $order->get_payment_method_title(),
		'complete'  => $pp ? (bool) $pp['complete'] : true,
		'edit_url'  => add_query_arg( 'viajeros', 'editar', $order->get_checkout_order_received_url() ),
		'logo'      => lauke_voucher_image( $logo ),
		'site'      => $g['site_name'],
		'contact'   => array(
			'whatsapp'  => $g['whatsapp']['display'],
			'email'     => $g['email_bookings'],
			'email_adm' => $g['email_admin'],
			'hours'     => $g['hours'],
			'location'  => $g['location'],
			'emergency' => $g['emergency'],
		),
		'company'   => $g['company'],
		'legal'     => $g['evt_legajo'] ? sprintf( /* translators: %s: número de legajo */ __( 'EVT Legajo N° %s', 'lauke-tours' ), $g['evt_legajo'] ) : '',
	);
}

/** Descarga: valida pedido + clave y que el pago esté acreditado. */
add_action( 'template_redirect', function () {
	// phpcs:disable WordPress.Security.NonceVerification -- la clave del pedido es el permiso (como "pedido recibido")
	if ( empty( $_GET[ LAUKE_VOUCHER_PARAM ] ) ) {
		return;
	}
	$order = wc_get_order( absint( $_GET[ LAUKE_VOUCHER_PARAM ] ) );
	$key   = isset( $_GET['key'] ) ? wc_clean( wp_unslash( $_GET['key'] ) ) : '';
	// phpcs:enable
	if ( ! $order || ! hash_equals( $order->get_order_key(), (string) $key ) ) {
		wp_die( esc_html__( 'No encontramos esa reserva.', 'lauke-tours' ), '', array( 'response' => 404 ) );
	}
	if ( ! lauke_voucher_available( $order ) ) {
		wp_safe_redirect( $order->get_checkout_order_received_url() );
		exit;
	}

	require_once lauke_voucher_dompdf_autoload();
	ob_start();
	lauke_pattern( 'voucher/document', lauke_get_voucher_data( $order ) );
	$html = (string) ob_get_clean();

	$options = new \Dompdf\Options();
	$options->set( 'isRemoteEnabled', false );
	$options->set( 'defaultFont', 'DejaVu Sans' ); // acentos, ñ y portugués
	$options->set( 'tempDir', get_temp_dir() );
	$pdf = new \Dompdf\Dompdf( $options );
	$pdf->loadHtml( $html, 'UTF-8' );
	$pdf->setPaper( 'A4' );
	$pdf->render();

	$bytes = (string) $pdf->output();
	/* translators: %s: número de reserva (nombre del archivo) */
	$name = sanitize_file_name( sprintf( __( 'voucher-reserva-%s', 'lauke-tours' ), $order->get_order_number() ) ) . '.pdf';
	// Fuera de los buffers de salida: TranslatePress procesa el buffer de la página en /en/ y /pt/ y cortaba el PDF.
	while ( ob_get_level() ) {
		ob_end_clean();
	}
	nocache_headers();
	header( 'Content-Type: application/pdf' );
	header( 'Content-Disposition: attachment; filename="' . $name . '"' );
	header( 'Content-Length: ' . strlen( $bytes ) );
	echo $bytes; // phpcs:ignore WordPress.Security.EscapeOutput -- binario PDF
	exit;
}, 5 );

/** Emails al cliente con el pago acreditado: enlace al voucher debajo del detalle del pedido. */
add_action( 'woocommerce_email_after_order_table', function ( $order, $sent_to_admin, $plain_text ) {
	if ( $sent_to_admin || ! $order instanceof WC_Order || ! lauke_voucher_available( $order ) ) {
		return;
	}
	$url   = lauke_voucher_url( $order );
	$label = __( 'Descargá el voucher de tu reserva (PDF)', 'lauke-tours' );
	if ( $plain_text ) {
		echo "\n" . esc_html( $label ) . ': ' . esc_url_raw( $url ) . "\n";
		return;
	}
	printf( '<p style="margin:24px 0;"><a href="%s" style="font-weight:bold;">%s</a></p>', esc_url( $url ), esc_html( $label ) );
}, 20, 3 );
