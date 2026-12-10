<?php
/**
 * SEGURIDAD DEL ENTORNO LOCAL (2026-10-07). Para probar compras sin efectos reales.
 *
 * Solo actúa si el sitio corre en el dominio local (LAUKE_LOCAL_HOST en wp-config.php, por defecto lauke.local); en
 * cualquier otro host no hace nada (si se copia a
 * producción por error, no cambia nada). Bloquea:
 *  - AFIP: no se emiten facturas (la config local apunta a producción con el CUIT real).
 *  - Emails: todos van a Mailpit de Local (http://localhost:10020), no al SMTP real.
 *  - HTTP saliente a AFIP y Mailchimp (sincronización de pedidos/clientes con la lista real).
 *  - Actualizaciones automáticas (núcleo, plugins, themes, traducciones): el código local no cambia solo
 *    (la del 2026-10-13 dejó el sitio unos segundos en mantenimiento).
 * Las pruebas automatizadas además bloquean analytics/píxeles en el navegador.
 */

defined( 'ABSPATH' ) || exit;

if ( ( defined( 'LAUKE_LOCAL_HOST' ) ? LAUKE_LOCAL_HOST : 'lauke.local' ) !== wp_parse_url( get_option( 'home' ), PHP_URL_HOST ) ) {
	return;
}

// AFIP: ni automático (cambio de estado) ni manual.
add_filter( 'wc_afip_automatic_processor_should_process_order', '__return_false', PHP_INT_MAX );
add_filter( 'wc_afip_should_process_order', '__return_false', PHP_INT_MAX );

// Emails → Mailpit. WP Mail SMTP lee estas constantes antes que sus ajustes guardados.
foreach ( array(
	'WPMS_ON'            => true,
	'WPMS_MAILER'        => 'smtp',
	'WPMS_SMTP_HOST'     => '127.0.0.1',
	'WPMS_SMTP_PORT'     => 10021,
	'WPMS_SSL'           => '',
	'WPMS_SMTP_AUTH'     => false,
	'WPMS_SMTP_AUTOTLS'  => false,
) as $name => $value ) {
	if ( ! defined( $name ) ) {
		define( $name, $value );
	}
}
// Refuerzo por si otro plugin cambia el transporte: último en configurar PHPMailer.
add_action( 'phpmailer_init', static function ( $mailer ) {
	$mailer->isSMTP();
	$mailer->Host       = '127.0.0.1';
	$mailer->Port       = 10021;
	$mailer->SMTPAuth   = false;
	$mailer->SMTPSecure = '';
	$mailer->SMTPAutoTLS = false;
}, PHP_INT_MAX );

// HTTP saliente a servicios con efectos reales.
add_filter( 'pre_http_request', static function ( $pre, $args, $url ) {
	$host = (string) wp_parse_url( $url, PHP_URL_HOST );
	foreach ( array( 'afip.gov.ar', 'afip.gob.ar', 'arca.gob.ar', 'api.mailchimp.com' ) as $blocked ) {
		if ( $host === $blocked || str_ends_with( $host, '.' . $blocked ) ) {
			return new WP_Error( 'lauke_local_blocked', 'Bloqueado en local: ' . $host );
		}
	}
	return $pre;
}, PHP_INT_MAX, 3 );

// Sin actualizaciones automáticas en local: el código que se compara y se despliega no cambia solo.
add_filter( 'automatic_updater_disabled', '__return_true', PHP_INT_MAX );
add_filter( 'auto_update_core', '__return_false', PHP_INT_MAX );
add_filter( 'auto_update_plugin', '__return_false', PHP_INT_MAX );
add_filter( 'auto_update_theme', '__return_false', PHP_INT_MAX );
add_filter( 'auto_update_translation', '__return_false', PHP_INT_MAX );
