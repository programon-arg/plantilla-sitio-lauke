<?php
// Limpia credenciales y desactiva plugins con efectos externos en la base lauke_staging (no toca la base local).
$db = new mysqli( 'localhost', 'root', 'root', 'lauke_staging', 0, $argv[1] );
$db->set_charset( 'utf8mb4' );
$get = function ( $name ) use ( $db ) { $r = $db->query( "SELECT option_value FROM wp_options WHERE option_name='" . $db->real_escape_string( $name ) . "'" )->fetch_row(); return $r ? $r[0] : null; };
$set = function ( $name, $value ) use ( $db ) { $st = $db->prepare( 'UPDATE wp_options SET option_value=? WHERE option_name=?' ); $st->bind_param( 'ss', $value, $name ); $st->execute(); };
$secret = '/(key|secret|token|pass|client|access|private|public|merchant|store|shared|cert|cuit|api|user(name)?|sandbox_|webhook|signature|account|id_comercio|comercio)/i';

// 1) Medios de pago: todos desactivados menos "Pago a gestionar con agente" (cod), y campos sensibles vacíos.
$res = $db->query( "SELECT option_name FROM wp_options WHERE option_name LIKE 'woocommerce\\_%\\_settings'" );
while ( $row = $res->fetch_row() ) {
	$name = $row[0]; $val = @unserialize( $get( $name ) );
	if ( ! is_array( $val ) || ! array_key_exists( 'enabled', $val ) ) continue;
	$is_gateway = preg_match( '/^woocommerce_(bacs|cheque|cod|elapagos|ppcp-.*|spyr_firstdata_gateway|woo-mercado-pago-.*|nave.*|wanderlust.*|paypal|stripe.*)_settings$/', $name );
	if ( ! $is_gateway ) continue;
	$changed = array();
	if ( 'woocommerce_cod_settings' !== $name && 'yes' === $val['enabled'] ) { $val['enabled'] = 'no'; $changed[] = 'enabled=no'; }
	foreach ( $val as $k => $v ) {
		if ( is_string( $v ) && '' !== $v && preg_match( $secret, $k ) && ! preg_match( '/(title|description|label|enabled|text|instructions)$/', $k ) ) { $val[ $k ] = ''; $changed[] = $k; }
	}
	if ( $changed ) { $set( $name, serialize( $val ) ); echo "pago  $name: " . implode( ', ', $changed ) . "\n"; }
}

// 2) Opciones con credenciales o conexiones externas: se borran.
$patterns = array( 'wp_mail_smtp%', 'mailchimp-woocommerce%', 'mailchimp_woocommerce%', 'googlesitekit%', 'wordpress_api_key', 'wpmudev%', 'wdp_un_%', 'duplicator_pro%', 'duplicator_%', 'ai1wm%', 'woocommerce-ppcp%', 'woocommerce_ppcp%', '_mp\\_%', 'mercadopago%', '%_mp_access_token%', '%_mp_public_key%', 'wc_afip%', 'afip%', 'crp_afip%', 'crplugins%', 'woocommerce_afip%', 'integracion_afip%', 'nave%', 'wanderlust%', 'wc_nave%', 'wp_2fa%', 'wsal%', 'smush-%api%', 'wp-smush-%key%' );
foreach ( $patterns as $p ) {
	$q = $db->query( "SELECT option_name FROM wp_options WHERE option_name LIKE '" . $db->real_escape_string( $p ) . "'" );
	$names = array_map( fn( $r ) => $r[0], $q->fetch_all() );
	if ( $names ) { $db->query( "DELETE FROM wp_options WHERE option_name LIKE '" . $db->real_escape_string( $p ) . "'" ); echo 'borrado ' . count( $names ) . " × $p (" . implode( ', ', array_slice( $names, 0, 4 ) ) . ( count( $names ) > 4 ? ', …' : '' ) . ")\n"; }
}
// Cualquier otra opción que tenga certificado/clave privada embebida.
$q = $db->query( "SELECT option_name FROM wp_options WHERE option_value LIKE '%BEGIN CERTIFICATE%' OR option_value LIKE '%PRIVATE KEY%'" );
foreach ( $q->fetch_all() as $r ) { $db->query( "DELETE FROM wp_options WHERE option_name='" . $db->real_escape_string( $r[0] ) . "'" ); echo "borrado (certificado) {$r[0]}\n"; }

// 3) Plugins con efectos externos o de backup/administración: desactivados en la copia (sus archivos no se suben).
$off = array( 'all-in-one-wp-migration-unlimited-extension/all-in-one-wp-migration-unlimited-extension.php', 'all-in-one-wp-migration/all-in-one-wp-migration.php', 'duplicator-pro/duplicator-pro.php', 'wp-phpmyadmin-extension/index.php', 'wpmudev-updates/update-notifications.php', 'google-site-kit/google-site-kit.php', 'header-and-footer-scripts/shfs.php', 'integracion-afip/woocommerce-afip.php', 'crplugins-mendozatours-afip/mendozatours-afip.php', 'mailchimp-for-woocommerce/mailchimp-woocommerce.php', 'wp-mail-smtp-pro/wp_mail_smtp.php', 'wp-2fa/wp-2fa.php', 'woo-update-manager/woo-update-manager.php', 'akismet/akismet.php', 'wp-smush-pro/wp-smush.php', 'tours-to-products-importer/tours-to-products-importer.php', 'wanderlust-nave/wanderlust-nave.php' );
$active = unserialize( $get( 'active_plugins' ) );
$new = array_values( array_diff( $active, $off ) );
$set( 'active_plugins', serialize( $new ) );
echo 'plugins activos: ' . count( $active ) . ' → ' . count( $new ) . "\n";
file_put_contents( $argv[2] ?? ( __DIR__ . '/staging-active-plugins.txt' ), implode( "\n", $new ) );
// Sin indexación (además del guard) y sin el aviso de "sitio movido" de algunos plugins.
$set( 'blog_public', '0' );

// 4) Credenciales y conexiones restantes (MODO, PayPal, LiteSpeed, SiteGround, Mailchimp, etc.).
foreach ( array( 'modo%', 'ppcp-%', 'litespeed.conf.api_key', 'litespeed.conf.qc-token', 'siteground%', 'sg_%token%', 'mc-mailchimp%', 'feedwordpress_secret_key', 'nua_api_key', 'content_control_debug_log_token' ) as $p ) {
	$n = $db->query( "SELECT COUNT(*) FROM wp_options WHERE option_name LIKE '" . $db->real_escape_string( $p ) . "'" )->fetch_row()[0];
	if ( $n ) { $db->query( "DELETE FROM wp_options WHERE option_name LIKE '" . $db->real_escape_string( $p ) . "'" ); echo "borrado $n × $p\n"; }
}
$secret = '/(key|secret|token|pass|client|access|private|public|merchant|store|shared|cert|api|user(name)?|webhook|signature|account|email|identity)/i';
foreach ( array( 'woocommerce_fiserv-gateway-generic_settings', 'woocommerce_paypal_settings', 'woocommerce_woo-mercado-pago-basic_settings', 'woocommerce_woo-mercado-pago-credits_settings', 'woocommerce_woo-mercado-pago-custom_settings', 'woocommerce_nave_gateway_settings' ) as $name ) {
	$r = $db->query( "SELECT option_value FROM wp_options WHERE option_name='$name'" )->fetch_row(); if ( ! $r ) continue;
	$v = @unserialize( $r[0] ); if ( ! is_array( $v ) ) continue; $ch = array();
	if ( isset( $v['enabled'] ) && 'yes' === $v['enabled'] ) { $v['enabled'] = 'no'; $ch[] = 'enabled=no'; }
	foreach ( $v as $k => $x ) { if ( is_string( $x ) && '' !== $x && preg_match( $secret, $k ) && ! preg_match( '/(title|description|label|enabled|text|instructions)$/', $k ) ) { $v[ $k ] = ''; $ch[] = $k; } }
	$s = serialize( $v ); $st = $db->prepare( 'UPDATE wp_options SET option_value=? WHERE option_name=?' ); $st->bind_param( 'ss', $s, $name ); $st->execute();
	echo "pago $name: " . ( $ch ? implode( ', ', $ch ) : 'sin cambios' ) . "\n";
}
