<?php
/**
 * "Mis reservas" con código por email (handoff §11.9 "Mis reservas y autenticación o magic link"; decisión 2026-10-14).
 *
 * Sin cuentas ni contraseñas (la compra es como invitado):
 * 1. /mis-reservas/: la persona pone su email.
 * 2. Si hay reservas con ese email, le llega un código de 6 dígitos y un botón que entra directo. La pantalla responde
 *    siempre lo mismo, haya o no reservas (no se puede averiguar qué emails compraron).
 * 3. Con el código (o el botón) queda una cookie firmada por 24 h y ve todas sus reservas: estado, viajeros, voucher.
 *
 * Seguridad: código y enlace guardados como HMAC en un transient de 15 min, 5 intentos, un envío por minuto por email,
 * 5 pedidos de código cada 15 min por conexión, cookies HttpOnly firmadas. Ruta propia (sin página en la base), noindex.
 */

defined( 'ABSPATH' ) || exit;

// El nombre lleva "wordpress_logged_in" a propósito: la CDN de producción (Cloudflare de Hostinger) ignora no-store y solo
// saltea la caché con esa cookie. Sin eso, la lista de reservas de un cliente podía quedar guardada en la URL pública. WP
// lee solo su cookie exacta (wordpress_logged_in_<hash>), así que no se confunde. (2026-11-18)
const LAUKE_MR_COOKIE   = 'lauke_mis_reservas_wordpress_logged_in';
const LAUKE_MR_PENDING  = 'lauke_mr_pendiente_wordpress_logged_in';
const LAUKE_MR_TTL      = 15 * MINUTE_IN_SECONDS;
const LAUKE_MR_SESSION  = DAY_IN_SECONDS;
const LAUKE_MR_TRIES    = 5;

/* ---------- Ruta /mis-reservas/ ---------- */

add_action( 'init', function () {
	add_rewrite_rule( '^mis-reservas/?$', 'index.php?lauke_mis_reservas=1', 'top' );
	if ( '1' !== get_option( 'lauke_mr_rewrite' ) ) {
		flush_rewrite_rules( false );
		update_option( 'lauke_mr_rewrite', '1' );
	}
} );
add_filter( 'query_vars', static fn( array $vars ): array => array_merge( $vars, array( 'lauke_mis_reservas' ) ) );

function lauke_is_my_bookings(): bool {
	return '1' === (string) get_query_var( 'lauke_mis_reservas' );
}

function lauke_my_bookings_url( array $args = array() ): string {
	return add_query_arg( $args, home_url( '/mis-reservas/' ) );
}

add_filter( 'template_include', static fn( string $t ): string => lauke_is_my_bookings() ? ( locate_template( 'mis-reservas.php' ) ?: $t ) : $t, 1000 );
add_filter( 'wp_robots', static fn( array $r ): array => lauke_is_my_bookings() ? array( 'noindex' => true, 'nofollow' => true ) : $r );
add_filter( 'pre_get_document_title', static fn( $t ) => lauke_is_my_bookings() ? __( 'Mis reservas', 'lauke-tours' ) . ' | ' . get_bloginfo( 'name' ) : $t, 20 );
add_filter( 'wpseo_title', static fn( $t ) => lauke_is_my_bookings() ? __( 'Mis reservas', 'lauke-tours' ) . ' | ' . get_bloginfo( 'name' ) : $t );
add_filter( 'body_class', static fn( array $c ): array => lauke_is_my_bookings() ? array_merge( $c, array( 'my-bookings-page' ) ) : $c );

/* ---------- Firmas, cookies y estado ---------- */

function lauke_mr_ref( string $email ): string {
	return substr( hash_hmac( 'sha256', strtolower( $email ), wp_salt( 'auth' ) ), 0, 24 );
}

function lauke_mr_sign( string $email, int $exp ): string {
	$payload = rtrim( strtr( base64_encode( strtolower( $email ) . '|' . $exp ), '+/', '-_' ), '=' );
	return $payload . '.' . hash_hmac( 'sha256', $payload, wp_salt( 'auth' ) );
}

/** Email de una cookie firmada y vigente, o ''. */
function lauke_mr_read( string $cookie ): string {
	$raw = isset( $_COOKIE[ $cookie ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ $cookie ] ) ) : '';
	$parts = explode( '.', $raw );
	if ( 2 !== count( $parts ) || ! hash_equals( hash_hmac( 'sha256', $parts[0], wp_salt( 'auth' ) ), $parts[1] ) ) {
		return '';
	}
	list( $email, $exp ) = array_pad( explode( '|', (string) base64_decode( strtr( $parts[0], '-_', '+/' ) ) ), 2, '0' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
	return (int) $exp > time() && is_email( $email ) ? $email : '';
}

function lauke_mr_set_cookie( string $cookie, string $email, int $ttl ): void {
	$exp = time() + $ttl;
	setcookie( $cookie, '' === $email ? '' : lauke_mr_sign( $email, $exp ), array(
		'expires'  => '' === $email ? time() - HOUR_IN_SECONDS : $exp,
		'path'     => COOKIEPATH ?: '/',
		'secure'   => is_ssl(),
		'httponly' => true,
		'samesite' => 'Lax',
	) );
}

function lauke_mr_flash( string $key ): string {
	// phpcs:ignore WordPress.Security.NonceVerification -- solo elige el mensaje a mostrar
	return isset( $_GET[ $key ] ) ? sanitize_key( wp_unslash( $_GET[ $key ] ) ) : '';
}

/** Órdenes con ese email de facturación (las que tienen sentido para el cliente). */
function lauke_mr_orders( string $email, int $limit = 50 ): array {
	if ( ! function_exists( 'wc_get_orders' ) ) {
		return array();
	}
	return wc_get_orders( array(
		'billing_email' => $email,
		'status'        => array( 'processing', 'on-hold', 'completed', 'cancelled', 'refunded' ),
		'limit'         => $limit,
		'orderby'       => 'date',
		'order'         => 'DESC',
	) );
}

/**
 * Cuenta de prueba (solo el sitio de pruebas, vía filtro del guard): email y código fijos, sin emails, para que el
 * equipo recorra el flujo. En producción no hay filtro → no existe.
 * @return array{email:string,code:string}|null
 */
function lauke_mr_demo(): ?array {
	$d = apply_filters( 'lauke_mis_reservas_demo', null );
	return is_array( $d ) && is_email( $d['email'] ?? '' ) && preg_match( '/^\d{6}$/', (string) ( $d['code'] ?? '' ) )
		? array( 'email' => strtolower( $d['email'] ), 'code' => (string) $d['code'] )
		: null;
}

/* ---------- Envío del código ---------- */

function lauke_mr_send_code( string $email ): ?string {
	$ref   = lauke_mr_ref( $email );
	$state = get_transient( 'lauke_mr_' . $ref );
	if ( is_array( $state ) && time() - (int) $state['sent'] < MINUTE_IN_SECONDS ) {
		return null; // ya se mandó hace menos de un minuto
	}
	$code  = (string) wp_rand( 100000, 999999 );
	$token = wp_generate_password( 32, false );
	set_transient( 'lauke_mr_' . $ref, array(
		'email' => strtolower( $email ),
		'code'  => hash_hmac( 'sha256', $code, wp_salt( 'auth' ) ),
		'link'  => hash_hmac( 'sha256', $token, wp_salt( 'auth' ) ),
		'tries' => 0,
		'sent'  => time(),
	), LAUKE_MR_TTL );

	$link    = lauke_my_bookings_url( array( 'acceso' => $token, 'r' => $ref ) );
	$heading = __( 'Tu código para ver tus reservas', 'lauke-tours' );
	$body    = '<p>' . esc_html__( 'Usá este código en Mis reservas. Vence en 15 minutos.', 'lauke-tours' ) . '</p>'
		. '<p style="font-size:32px;font-weight:bold;letter-spacing:6px;margin:16px 0;">' . esc_html( $code ) . '</p>'
		. '<p>' . esc_html__( 'O entrá directo con este enlace:', 'lauke-tours' ) . ' <a href="' . esc_url( $link ) . '" style="font-weight:bold;color:#231F20;">' . esc_html__( 'Ver mis reservas', 'lauke-tours' ) . '</a></p>'
		. '<p style="color:#66615B;font-size:13px;">' . esc_html__( 'Si no pediste este código, ignorá este email: nadie puede ver tus reservas sin él.', 'lauke-tours' ) . '</p>';
	$message = function_exists( 'WC' ) ? WC()->mailer()->wrap_message( $heading, $body ) : $body;
	$sent    = function_exists( 'WC' )
		? WC()->mailer()->send( $email, $heading, $message )
		: wp_mail( $email, $heading, $message, array( 'Content-Type: text/html; charset=UTF-8' ) );

	/** Solo para el sitio de pruebas (sin emails): el código se muestra en pantalla. */
	return $sent && apply_filters( 'lauke_mis_reservas_show_code', false, $email ) ? $code : '';
}

/* ---------- Acciones (POST a admin-post, sin JS) ---------- */

/** Vuelve a /mis-reservas/ en el idioma de la página de origen (TranslatePress). */
function lauke_mr_back( array $args = array() ): string {
	$ref  = wp_get_raw_referer();
	$base = $ref && wp_validate_redirect( $ref, '' ) ? strtok( $ref, '?#' ) : lauke_my_bookings_url();
	return add_query_arg( $args, $base );
}

function lauke_mr_ip_ok(): bool {
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key = 'lauke_mr_ip_' . substr( hash_hmac( 'sha256', $ip, wp_salt() ), 0, 20 );
	$n   = (int) get_transient( $key );
	if ( $n >= 5 ) {
		return false;
	}
	set_transient( $key, $n + 1, LAUKE_MR_TTL );
	return true;
}

$lauke_mr_request = function () {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- visitante sin sesión (ver nota del archivo)
	if ( ! empty( $_POST['lc_website'] ) ) { // campo trampa
		wp_safe_redirect( lauke_mr_back( array( 'paso' => 'codigo' ) ) );
		exit;
	}
	$email = isset( $_POST['email'] ) ? trim( (string) wp_unslash( $_POST['email'] ) ) : '';
	// phpcs:enable
	if ( ! is_email( $email ) || sanitize_email( $email ) !== $email ) {
		wp_safe_redirect( lauke_mr_back( array( 'mr_error' => 'email' ) ) );
		exit;
	}
	if ( ! lauke_mr_ip_ok() ) {
		wp_safe_redirect( lauke_mr_back( array( 'mr_error' => 'limite' ) ) );
		exit;
	}
	$demo = lauke_mr_demo();
	if ( $demo && strtolower( $email ) === $demo['email'] ) {
		lauke_mr_set_cookie( LAUKE_MR_PENDING, $email, LAUKE_MR_TTL );
		wp_safe_redirect( lauke_mr_back( array( 'paso' => 'codigo' ) ) );
		exit;
	}
	$shown = null;
	// El email sale en el idioma de la página desde donde se pidió (admin-post no pasa por /en/ ni /pt/).
	$path    = (string) wp_parse_url( (string) wp_get_raw_referer(), PHP_URL_PATH );
	$locales = array( 'en' => 'en_US', 'pt' => 'pt_BR' );
	if ( preg_match( '#^/(en|pt)/#', $path, $m ) ) {
		switch_to_locale( $locales[ $m[1] ] );
	}
	if ( lauke_mr_orders( $email, 1 ) ) {
		$shown = lauke_mr_send_code( $email );
	}
	lauke_mr_set_cookie( LAUKE_MR_PENDING, $email, LAUKE_MR_TTL );
	wp_safe_redirect( lauke_mr_back( array_filter( array( 'paso' => 'codigo', 'prueba' => $shown ?: '' ) ) ) );
	exit;
};
add_action( 'admin_post_nopriv_lauke_mr_pedir', $lauke_mr_request );
add_action( 'admin_post_lauke_mr_pedir', $lauke_mr_request );

$lauke_mr_verify = function () {
	$email = lauke_mr_read( LAUKE_MR_PENDING );
	$code  = isset( $_POST['codigo'] ) ? preg_replace( '/\D/', '', (string) wp_unslash( $_POST['codigo'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( '' === $email ) {
		wp_safe_redirect( lauke_mr_back( array( 'mr_error' => 'vencido' ) ) );
		exit;
	}
	$demo = lauke_mr_demo();
	if ( $demo && $email === $demo['email'] ) {
		if ( ! hash_equals( $demo['code'], $code ) ) {
			wp_safe_redirect( lauke_mr_back( array( 'paso' => 'codigo', 'mr_error' => 'codigo' ) ) );
			exit;
		}
		lauke_mr_set_cookie( LAUKE_MR_PENDING, '', 0 );
		lauke_mr_set_cookie( LAUKE_MR_COOKIE, $email, LAUKE_MR_SESSION );
		wp_safe_redirect( lauke_mr_back() );
		exit;
	}
	$key   = 'lauke_mr_' . lauke_mr_ref( $email );
	$state = get_transient( $key );
	if ( ! is_array( $state ) || $state['tries'] >= LAUKE_MR_TRIES ) {
		delete_transient( $key );
		wp_safe_redirect( lauke_mr_back( array( 'paso' => 'codigo', 'mr_error' => 'vencido' ) ) );
		exit;
	}
	if ( ! hash_equals( $state['code'], hash_hmac( 'sha256', $code, wp_salt( 'auth' ) ) ) ) {
		$state['tries']++;
		set_transient( $key, $state, LAUKE_MR_TTL );
		wp_safe_redirect( lauke_mr_back( array( 'paso' => 'codigo', 'mr_error' => 'codigo' ) ) );
		exit;
	}
	delete_transient( $key );
	lauke_mr_set_cookie( LAUKE_MR_PENDING, '', 0 );
	lauke_mr_set_cookie( LAUKE_MR_COOKIE, $email, LAUKE_MR_SESSION );
	wp_safe_redirect( lauke_mr_back() );
	exit;
};
add_action( 'admin_post_nopriv_lauke_mr_verificar', $lauke_mr_verify );
add_action( 'admin_post_lauke_mr_verificar', $lauke_mr_verify );

/** Botón del email (?acceso=…&r=…) y salir (?salir=1). */
add_action( 'template_redirect', function () {
	if ( ! lauke_is_my_bookings() ) {
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	if ( isset( $_GET['salir'] ) ) {
		lauke_mr_set_cookie( LAUKE_MR_COOKIE, '', 0 );
		wp_safe_redirect( remove_query_arg( 'salir' ) );
		exit;
	}
	if ( isset( $_GET['acceso'], $_GET['r'] ) ) {
		$key   = 'lauke_mr_' . preg_replace( '/[^a-f0-9]/', '', (string) wp_unslash( $_GET['r'] ) );
		$state = get_transient( $key );
		$ok    = is_array( $state ) && hash_equals( $state['link'], hash_hmac( 'sha256', (string) wp_unslash( $_GET['acceso'] ), wp_salt( 'auth' ) ) );
		if ( $ok ) {
			delete_transient( $key );
			lauke_mr_set_cookie( LAUKE_MR_COOKIE, $state['email'], LAUKE_MR_SESSION );
		}
		wp_safe_redirect( remove_query_arg( array( 'acceso', 'r' ), $ok ? false : add_query_arg( 'mr_error', 'enlace' ) ) );
		exit;
	}
	// phpcs:enable
	nocache_headers();
} );

/* ---------- Datos para la plantilla ---------- */

function lauke_get_my_bookings_view(): array {
	$email = lauke_mr_read( LAUKE_MR_COOKIE );
	$step  = $email ? 'list' : ( 'codigo' === lauke_mr_flash( 'paso' ) && lauke_mr_read( LAUKE_MR_PENDING ) ? 'code' : 'email' );
	$error = lauke_mr_flash( 'mr_error' );
	$errors = array(
		'email'   => __( 'Revisá el email: parece incompleto.', 'lauke-tours' ),
		'limite'  => __( 'Pediste varios códigos seguidos. Esperá unos minutos y volvé a intentar.', 'lauke-tours' ),
		'codigo'  => __( 'El código no es correcto. Revisalo y volvé a intentar.', 'lauke-tours' ),
		'vencido' => __( 'El código venció o se usó demasiadas veces. Pedí uno nuevo.', 'lauke-tours' ),
		'enlace'  => __( 'El enlace venció o ya se usó. Pedí un código nuevo.', 'lauke-tours' ),
	);

	$orders = array();
	if ( 'list' === $step ) {
		foreach ( lauke_mr_orders( $email ) as $order ) {
			$pp       = class_exists( 'Checkout_LaukeTours_Passengers_Post_Payment' ) ? Checkout_LaukeTours_Passengers_Post_Payment::get_form_data( $order ) : null;
			$closed   = $order->has_status( array( 'cancelled', 'refunded' ) );
			$orders[] = array(
				'number'    => $order->get_order_number(),
				'created'   => wp_date( _x( 'j \d\e F \d\e Y', 'fecha del voucher (formato PHP)', 'lauke-tours' ), $order->get_date_created() ? $order->get_date_created()->getTimestamp() : time() ),
				'lines'     => lauke_trip_summary_from_order( $order )['lines'],
				'status'    => $closed ? __( 'Cancelada', 'lauke-tours' ) : ( 'paid' === lauke_order_payment_state( $order ) ? __( 'Pago aprobado', 'lauke-tours' ) : __( 'Pago pendiente de acreditación', 'lauke-tours' ) ),
				'status_tone'    => $closed ? 'off' : ( 'paid' === lauke_order_payment_state( $order ) ? 'ok' : 'pending' ),
				'travelers' => $closed || ! $pp || ! $pp['lines'] ? '' : ( $pp['complete'] ? __( 'Viajeros completos', 'lauke-tours' ) : __( 'Viajeros pendientes', 'lauke-tours' ) ),
				'travelers_tone' => $pp && $pp['complete'] ? 'ok' : 'pending',
				'view_url'  => $order->get_checkout_order_received_url(),
				'edit_url'  => ! $closed && $pp && $pp['lines'] && $pp['accepting'] ? add_query_arg( 'viajeros', 'editar', $order->get_checkout_order_received_url() ) . '#viajeros' : '',
				'complete'  => $pp ? (bool) $pp['complete'] : true,
				'voucher'   => ! $closed && function_exists( 'lauke_voucher_available' ) && lauke_voucher_available( $order ) ? lauke_voucher_url( $order ) : '',
			);
		}
	}

	return array(
		'step'      => $step,
		'email'     => $email ?: lauke_mr_read( LAUKE_MR_PENDING ),
		'error'     => $errors[ $error ] ?? '',
		'test_code' => preg_replace( '/\D/', '', lauke_mr_flash( 'prueba' ) ) ?: ( lauke_mr_demo() && 'code' === $step && lauke_mr_read( LAUKE_MR_PENDING ) === lauke_mr_demo()['email'] ? lauke_mr_demo()['code'] : '' ),
		'orders'    => $orders,
		'action'    => admin_url( 'admin-post.php' ),
		'restart'   => lauke_my_bookings_url(),
		'logout'    => lauke_my_bookings_url( array( 'salir' => 1 ) ),
		'tours_url' => home_url( '/todos/' ),
		'whatsapp'  => lauke_whatsapp_url(),
	);
}

/**
 * Woo pide verificar el email para ver "pedido recibido" de una compra como invitado (pasados 10 min o en otro
 * navegador). Quien entró a Mis reservas ya demostró ser dueño del email con el código: no se le vuelve a pedir.
 */
add_filter( 'woocommerce_order_email_verification_required', function ( $required, $order ) {
	$email = lauke_mr_read( LAUKE_MR_COOKIE );
	return $required && $email && $order instanceof WC_Order && strtolower( $order->get_billing_email() ) === $email ? false : $required;
}, 10, 2 );
