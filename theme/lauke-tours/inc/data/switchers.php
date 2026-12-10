<?php
/**
 * Selector de idioma y moneda del header (Figma "Nav": "ES ⌄" con bandera y "ARS ⌄"; mobile: "ES · ARS ⌄").
 * Solo la interfaz: traduce TranslatePress (URLs /en/, /pt/) y cambia la moneda YITH Multi Currency Switcher,
 * como hasta ahora. Sin esos plugins el selector no se muestra.
 */

defined( 'ABSPATH' ) || exit;

const LAUKE_CURRENCY_PARAM = 'lauke_moneda';

/** Banderas de cada idioma (Figma muestra la argentina para ES). */
function lauke_language_flag( string $locale ): string {
	$flags = array( 'es_ES' => 'ar', 'es_AR' => 'ar', 'en_US' => 'us', 'pt_BR' => 'br' );
	return $flags[ $locale ] ?? '';
}

/**
 * Idiomas de TranslatePress con la URL de la página actual en cada uno.
 * @return array<int, array{code:string,label:string,name:string,url:string,current:bool,flag:string,hreflang:string}>
 */
function lauke_get_languages(): array {
	if ( ! class_exists( 'TRP_Translate_Press' ) ) {
		return array();
	}
	$trp      = TRP_Translate_Press::get_trp_instance();
	$settings = (array) get_option( 'trp_settings', array() );
	$locales  = (array) ( $settings['translation-languages'] ?? array() );
	if ( count( $locales ) < 2 ) {
		return array();
	}
	$converter = $trp->get_component( 'url_converter' );
	// URL actual según TranslatePress (home_url() ya trae el idioma en /en/ y /pt/: daría /en/en/…).
	$here    = method_exists( $converter, 'cur_page_url' ) ? $converter->cur_page_url() : home_url( add_query_arg( array() ) );
	$names     = $trp->get_component( 'languages' )->get_language_names( $locales, 'native_name' );
	global $TRP_LANGUAGE; // phpcs:ignore WordPress.NamingConventions.ValidVariableName -- global de TranslatePress
	$current = $TRP_LANGUAGE ?: ( $settings['default-language'] ?? '' );

	$out = array();
	foreach ( $locales as $locale ) {
		$slug  = (string) ( $settings['url-slugs'][ $locale ] ?? substr( $locale, 0, 2 ) );
		$out[] = array(
			'code'     => strtoupper( $slug ),
			'label'    => strtoupper( $slug ),
			'name'     => preg_replace( '/\s+do Brasil$/', '', (string) ( $names[ $locale ] ?? $locale ) ), // "Português"
			// Con la marca por defecto (#TRPLINKPROCESSED) TranslatePress no vuelve a convertir este enlace al
			// idioma de la página (si no, en /en/ el enlace a ES apuntaría a /en/).
			'url'      => (string) $converter->get_url_for_language( $locale, $here ),
			'current'  => $locale === $current,
			'flag'     => lauke_language_flag( $locale ),
			'hreflang' => str_replace( '_', '-', $locale ),
		);
	}
	return $out;
}

/**
 * Monedas habilitadas en YITH Multi Currency con el enlace que la elige.
 * @return array<int, array{code:string,name:string,url:string,current:bool}>
 */
function lauke_get_currencies(): array {
	if ( ! function_exists( 'yith_wcmcs_get_enabled_currency_list' ) || ! function_exists( 'yith_wcmcs_currency_handler' ) ) {
		return array();
	}
	$enabled = array_keys( (array) yith_wcmcs_get_enabled_currency_list() );
	if ( count( $enabled ) < 2 ) {
		return array();
	}
	$current = (string) yith_wcmcs_currency_handler()->get_client_currency_id();
	$names   = function_exists( 'get_woocommerce_currencies' ) ? get_woocommerce_currencies() : array();
	$here    = remove_query_arg( LAUKE_CURRENCY_PARAM );

	return array_map( static fn( string $code ): array => array(
		'code'    => $code,
		'name'    => (string) ( $names[ $code ] ?? $code ),
		'url'     => add_query_arg( LAUKE_CURRENCY_PARAM, $code, $here ),
		'current' => $code === $current,
	), $enabled );
}

/**
 * Cambio de moneda por enlace (?lauke_moneda=USD): usa la misma función de YITH que su widget por AJAX
 * (cookie + sesión) y vuelve a la página sin el parámetro. Funciona sin JavaScript.
 */
add_action( 'template_redirect', function () {
	// phpcs:ignore WordPress.Security.NonceVerification -- preferencia de visualización, sin efectos sensibles
	if ( empty( $_GET[ LAUKE_CURRENCY_PARAM ] ) || ! function_exists( 'yith_wcmcs_currency_handler' ) ) {
		return;
	}
	$code = strtoupper( sanitize_key( wp_unslash( $_GET[ LAUKE_CURRENCY_PARAM ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	yith_wcmcs_currency_handler()->change_currency( $code );
	wp_safe_redirect( remove_query_arg( LAUKE_CURRENCY_PARAM ), 302 );
	exit;
}, 1 );

/** Datos del selector para el header, o null si no hay ni idiomas ni monedas para elegir. */
function lauke_get_switchers(): ?array {
	$languages  = lauke_get_languages();
	$currencies = lauke_get_currencies();
	if ( ! $languages && ! $currencies ) {
		return null;
	}
	$pick = static fn( array $items ) => current( array_filter( $items, static fn( $i ) => $i['current'] ) ) ?: ( $items[0] ?? null );
	return array(
		'languages'  => $languages,
		'currencies' => $currencies,
		'language'   => $languages ? $pick( $languages ) : null,
		'currency'   => $currencies ? $pick( $currencies ) : null,
	);
}

/**
 * Precios con el código de moneda delante (Figma: "ARS $ 231.500"). Con el selector de moneda, "$" sola no distingue
 * pesos de dólares. Aplica al sitio y a los emails; no a las pantallas del admin. Formato: código, símbolo y espacio
 * ("USD $ 808", "BRL R$ 150"). Decisión 2026-10-13 (FIDELIDAD.md §5).
 */
add_filter( 'woocommerce_currency_symbol', function ( string $symbol, string $currency ): string {
	if ( ( is_admin() && ! wp_doing_ajax() ) || '' === $currency || str_starts_with( $symbol, $currency ) ) {
		return $symbol;
	}
	return $currency . ' ' . $symbol;
}, 999, 2 );
add_filter( 'woocommerce_price_format', function ( string $format ): string {
	return ( is_admin() && ! wp_doing_ajax() ) ? $format : '%1$s&nbsp;%2$s'; // símbolo a la izquierda con espacio, en todas las monedas
}, 999 );

/** Moneda activa (YITH Multi Currency si está; si no, la de WooCommerce). */
function lauke_active_currency(): string {
	if ( function_exists( 'yith_wcmcs_currency_handler' ) ) {
		$id = (string) yith_wcmcs_currency_handler()->get_client_currency_id();
		if ( '' !== $id ) {
			return strtoupper( $id );
		}
	}
	return function_exists( 'get_woocommerce_currency' ) ? (string) get_woocommerce_currency() : '';
}
