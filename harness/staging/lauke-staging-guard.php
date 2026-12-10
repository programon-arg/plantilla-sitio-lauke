<?php
/**
 * Plugin Name: Lauke — Guardia del sitio temporal (staging)
 * Description: Para el sitio de revisión del equipo. Sin efectos reales: no manda emails, no llama a servicios
 *              externos (pagos, AFIP, Mailchimp, licencias, Google), solo ofrece el pago "a gestionar con agente",
 *              no se indexa y avisa en el admin que es una copia. Se activa SOLO si wp-config.php define
 *              `LAUKE_STAGING` en true: en cualquier otro sitio no hace nada.
 * Author: Programon
 *
 * Va en wp-content/mu-plugins/ del sitio temporal (lo instala migration-harness/staging/README.md).
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'LAUKE_STAGING' ) || true !== LAUKE_STAGING ) {
	return;
}

/* 1. Emails: ninguno sale, salvo los que van SOLO a direcciones de LAUKE_STAGING_MAIL_ALLOW (wp-config, separadas por
      coma; p. ej. el email del equipo para probar "Mis reservas"). Sin Cc/Bcc. Del resto se registra solo el asunto. */
function lauke_staging_mail_allow(): array {
	return defined( 'LAUKE_STAGING_MAIL_ALLOW' ) ? array_filter( array_map( 'trim', explode( ',', strtolower( (string) LAUKE_STAGING_MAIL_ALLOW ) ) ) ) : array();
}
add_filter( 'pre_wp_mail', static function ( $return, $atts ) {
	$allow   = lauke_staging_mail_allow();
	$to      = is_array( $atts['to'] ?? '' ) ? $atts['to'] : explode( ',', (string) ( $atts['to'] ?? '' ) );
	$to      = array_filter( array_map( static fn( $a ) => strtolower( trim( preg_replace( '/^.*<|>.*$/', '', (string) $a ) ) ), $to ) );
	$headers = strtolower( implode( "\n", (array) ( $atts['headers'] ?? array() ) ) );
	if ( $allow && $to && ! array_diff( $to, $allow ) && false === strpos( $headers, 'cc:' ) ) {
		return $return; // destinatarios permitidos: se envía
	}
	error_log( '[lauke-staging] email no enviado: ' . sanitize_text_field( (string) ( $atts['subject'] ?? '' ) ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
	return true; // para el sitio, "enviado": no rompe flujos (checkout, consultas)
}, PHP_INT_MAX, 2 );
// Remitente del dominio del temporal: el SPF de lauketours.com solo autoriza a Hostinger y Gmail descartaba o mandaba
// a spam lo que salía de SiteGround "desde" reservas@lauketours.com. El nombre visible no cambia.
$lauke_staging_from = static fn() => 'noreply@' . wp_parse_url( home_url(), PHP_URL_HOST );
add_filter( 'wp_mail_from', $lauke_staging_from, PHP_INT_MAX );
add_filter( 'woocommerce_email_from_address', $lauke_staging_from, PHP_INT_MAX );
// "Mis reservas", cuenta de prueba para el equipo: LAUKE_MR_DEMO = "email:código" en wp-config (sin emails).
add_filter( 'lauke_mis_reservas_demo', static function () {
	if ( ! defined( 'LAUKE_MR_DEMO' ) ) {
		return null;
	}
	list( $email, $code ) = array_pad( explode( ':', (string) LAUKE_MR_DEMO, 2 ), 2, '' );
	return array( 'email' => $email, 'code' => $code );
} );
// "Mis reservas": a quien no recibe emails en el temporal se le muestra el código en pantalla.
add_filter( 'lauke_mis_reservas_show_code', static fn( $show, $email ) => ! in_array( strtolower( (string) $email ), lauke_staging_mail_allow(), true ), 10, 2 );

/* 2. HTTP saliente: solo al propio sitio (loopback de cron/REST). Bloquea pagos, AFIP, Mailchimp, licencias,
      Google, actualizaciones, etc. */
add_filter( 'pre_http_request', static function ( $pre, $args, $url ) {
	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	$self = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	if ( '' === $host || $host === $self ) {
		return $pre;
	}
	return new WP_Error( 'lauke_staging_blocked', 'Sitio temporal: llamada externa bloqueada (' . $host . ').' );
}, PHP_INT_MAX, 3 );

/* 3. Pagos: solo "Pago a gestionar con agente" (no cobra nada). */
add_filter( 'woocommerce_available_payment_gateways', static function ( $gateways ) {
	return isset( $gateways['cod'] ) ? array( 'cod' => $gateways['cod'] ) : array();
}, PHP_INT_MAX );

/* 4. AFIP: nunca factura. */
add_filter( 'wc_afip_automatic_processor_should_process_order', '__return_false', PHP_INT_MAX );
add_filter( 'wc_afip_should_process_order', '__return_false', PHP_INT_MAX );

/* 5. Sin indexación ni actualizaciones automáticas. */
add_filter( 'pre_option_blog_public', static fn() => '0' );
add_action( 'send_headers', static function () {
	header( 'X-Robots-Tag: noindex, nofollow', true );
} );
add_filter( 'wp_robots', static fn( $robots ) => array( 'noindex' => true, 'nofollow' => true ) + $robots, PHP_INT_MAX );
add_filter( 'automatic_updater_disabled', '__return_true' );
add_filter( 'pre_site_transient_update_plugins', static fn() => (object) array( 'last_checked' => time(), 'response' => array(), 'no_update' => array() ) );
add_filter( 'pre_site_transient_update_themes', static fn() => (object) array( 'last_checked' => time(), 'response' => array() ) );
add_filter( 'pre_site_transient_update_core', static fn() => (object) array( 'last_checked' => time(), 'updates' => array(), 'version_checked' => get_bloginfo( 'version' ) ) );

/* 6. Aviso visible en el admin. */
add_action( 'admin_notices', static function () {
	echo '<div class="notice notice-warning"><p><strong>Sitio temporal de revisión.</strong> Copia sin datos de clientes: no envía emails, no cobra, no factura y no se conecta a servicios externos. Los cambios hechos acá no pasan a producción.</p></div>';
} );
add_action( 'admin_bar_menu', static function ( $bar ) {
	$bar->add_node( array( 'id' => 'lauke-staging', 'title' => 'TEMPORAL', 'meta' => array( 'title' => 'Sitio temporal de revisión' ) ) );
}, 1 );
