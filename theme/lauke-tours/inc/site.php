<?php
/**
 * Lectura de la configuración del sitio (site-config.php en la raíz del theme). Ver ese archivo.
 */
defined( 'ABSPATH' ) || exit;

/**
 * ¿El sitio tiene tienda (WooCommerce activo)? La mayoría de los sitios de la empresa son institucionales: sin tienda, el
 * theme no carga lo que depende de WooCommerce (fichas, carrito, checkout, voucher, gift card) y las secciones de
 * productos no se muestran. Si más adelante se activa WooCommerce, todo eso se prende solo.
 */
function lauke_has_shop(): bool {
	return class_exists( 'WooCommerce' );
}

/** Valor de configuración: lauke_site( 'destino' ), lauke_site( 'home.categorias' ). */
function lauke_site( string $key, $fallback = null ) {
	static $config = null;
	if ( null === $config ) {
		$config = (array) apply_filters( 'lauke_site_config', (array) require LAUKE_THEME_DIR . '/site-config.php' );
	}
	$value = $config;
	foreach ( explode( '.', $key ) as $part ) {
		if ( ! is_array( $value ) || ! array_key_exists( $part, $value ) ) {
			return $fallback;
		}
		$value = $value[ $part ];
	}
	return $value;
}

/** ID de una foto configurada en `imagenes`, solo si existe en la biblioteca de este sitio (si no, 0). */
function lauke_site_image( string $name ): int {
	$id = (int) lauke_site( 'imagenes.' . $name, 0 );
	return $id && wp_attachment_is_image( $id ) ? $id : 0;
}

/** Nombre del destino para los textos ("Tours en %s"). Sin configurar, el nombre del sitio. */
function lauke_destino(): string {
	return (string) ( lauke_site( 'destino' ) ?: get_bloginfo( 'name' ) );
}

/** Aviso en el admin mientras falte completar lo básico de site-config.php. */
add_action( 'admin_notices', static function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$missing = array();
	if ( ! lauke_site( 'destino' ) ) {
		$missing[] = 'destino';
	}
	if ( ! lauke_site( 'home.categorias' ) ) {
		$missing[] = 'home › categorias';
	}
	if ( ! lauke_site( 'home.pestanas' ) ) {
		$missing[] = 'home › pestanas';
	}
	if ( ! array_filter( (array) lauke_site( 'imagenes', array() ) ) ) {
		$missing[] = 'imagenes';
	}
	if ( $missing ) {
		printf( '<div class="notice notice-warning"><p><strong>Theme:</strong> falta completar <code>site-config.php</code>: %s.</p></div>', esc_html( implode( ', ', $missing ) ) );
	}
} );
