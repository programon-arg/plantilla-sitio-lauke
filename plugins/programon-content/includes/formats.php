<?php
/**
 * Formatos de almacenamiento compatibles con JetEngine (para no migrar datos).
 *
 * - repeater:   array( 'item-0' => array( sub => valor ), 'item-1' => ... )
 * - checkboxes: array( 'Opción' => 'true'|'false', ... )
 * - gallery:    'both' → array( array( 'id' => 1, 'url' => '…' ) ) | 'url' → "url1,url2" | 'id' → "1,2"
 * - media:      'id' → "1" | 'both' → array( 'id' => 1, 'url' => '…' ) | 'url' → "…"
 * - posts:      array( "12", "34" ) (IDs como string, en orden)
 * - color:      "8a0c58" (hex sin #, como el campo de texto de Jet; `hash` => true para guardar con #)
 */

defined( 'ABSPATH' ) || exit;

/** Lee una galería en cualquier formato Jet y devuelve IDs de adjunto. */
function programon_gallery_ids( $value ): array {
	if ( empty( $value ) ) {
		return array();
	}
	if ( is_string( $value ) ) {
		$value = array_map( 'trim', explode( ',', $value ) );
	}
	$ids = array();
	foreach ( (array) $value as $item ) {
		if ( is_array( $item ) ) {
			$id = (int) ( $item['id'] ?? 0 ) ?: attachment_url_to_postid( (string) ( $item['url'] ?? '' ) );
		} elseif ( is_numeric( $item ) ) {
			$id = (int) $item;
		} else {
			$id = attachment_url_to_postid( (string) $item );
		}
		if ( $id ) {
			$ids[] = $id;
		}
	}
	return $ids;
}

/** Serializa IDs de galería en el formato Jet indicado. */
function programon_gallery_store( array $ids, string $format ) {
	$ids = array_values( array_filter( array_map( 'intval', $ids ) ) );
	if ( ! $ids ) {
		return '';
	}
	switch ( $format ) {
		case 'id':
			return implode( ',', $ids );
		case 'url':
			return implode( ',', array_map( 'wp_get_attachment_url', $ids ) );
		default: // both
			return array_map( static fn( $id ) => array( 'id' => $id, 'url' => wp_get_attachment_url( $id ) ), $ids );
	}
}

/** Repeater Jet → lista de filas (sin las claves item-N). */
function programon_repeater_rows( $value ): array {
	return is_array( $value ) ? array_values( array_filter( $value, 'is_array' ) ) : array();
}

/** Checkboxes Jet → lista de opciones marcadas. */
function programon_checkboxes_checked( $value ): array {
	if ( ! is_array( $value ) ) {
		return array();
	}
	return array_map( 'strval', array_keys( array_filter( $value, static fn( $v ) => true === $v || 'true' === $v ) ) );
}

/**
 * ¿Dos valores son equivalentes salvo normalizaciones del editor? (TinyMCE agrega ';' final en
 * style="", cambia espacios entre tags y quita saltos al final). Si lo son, se conserva el original
 * para que guardar sin tocar no altere los datos.
 */
function programon_equivalent( string $a, string $b ): bool {
	$norm = static function ( string $s ): string {
		$s = str_replace( "\r\n", "\n", $s );
		// style="a:b;c: d" ≡ style="a: b; c: d;" → declaraciones recortadas y unidas igual.
		$s = preg_replace_callback( '/style="([^"]*)"/', static function ( $m ) {
			$decl = array_filter( array_map( static fn( $d ) => preg_replace( '/\s*:\s*/', ':', trim( $d ) ), explode( ';', $m[1] ) ) );
			return 'style="' . implode( ';', $decl ) . '"';
		}, $s );
		// <img src="…" class="…"> ≡ <img class="…" src="…"> (TinyMCE reordena atributos).
		$s = preg_replace_callback( '/<([a-z][a-z0-9]*)(\s[^<>]*?)(\/?)>/i', static function ( $m ) {
			preg_match_all( '/([\w:-]+)(?:\s*=\s*"([^"]*)")?/', $m[2], $attrs, PREG_SET_ORDER );
			$list = array_map( static fn( $at ) => $at[1] . ( isset( $at[2] ) ? '="' . $at[2] . '"' : '' ), $attrs );
			sort( $list );
			return '<' . strtolower( $m[1] ) . ( $list ? ' ' . implode( ' ', $list ) : '' ) . ( $m[3] ? ' /' : '' ) . '>';
		}, $s );
		$s = preg_replace( '/>\s+</', '><', $s );
		return trim( preg_replace( '/[ \t]+/', ' ', $s ) );
	};
	return $a === $b || $norm( $a ) === $norm( $b );
}

/** Lee una imagen única (media de Jet) en cualquier formato y devuelve el ID de adjunto (0 si no hay). */
function programon_media_id( $value ): int {
	if ( is_array( $value ) ) {
		return (int) ( $value['id'] ?? 0 ) ?: attachment_url_to_postid( (string) ( $value['url'] ?? '' ) );
	}
	if ( is_numeric( $value ) ) {
		return (int) $value;
	}
	return $value ? attachment_url_to_postid( (string) $value ) : 0;
}

/** Serializa una imagen única en el formato Jet indicado. */
function programon_media_store( int $id, string $format, string $library = 'image' ) {
	if ( $id <= 0 || ! wp_attachment_is( $library, $id ) ) {
		return '';
	}
	switch ( $format ) {
		case 'both':
			return array( 'id' => $id, 'url' => wp_get_attachment_url( $id ) );
		case 'url':
			return wp_get_attachment_url( $id );
		default: // id
			return (string) $id;
	}
}

/** Hex de 3 o 6 dígitos, con o sin #, a 6 dígitos en minúscula sin #. '' si no es válido. */
function programon_color_normalize( $value ): string {
	$hex = strtolower( ltrim( trim( is_scalar( $value ) ? (string) $value : '' ), '#' ) );
	if ( preg_match( '/^[0-9a-f]{3}$/', $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	return preg_match( '/^[0-9a-f]{6}$/', $hex ) ? $hex : '';
}
