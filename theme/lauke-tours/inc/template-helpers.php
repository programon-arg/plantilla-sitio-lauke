<?php
/**
 * Helpers de render: cargan primitives/patterns pasándoles datos ya normalizados.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renderiza un primitive o pattern con sus args.
 * Los partials reciben $args (array) y NO consultan Woo/YITH/meta.
 *
 * @param string $layer 'primitives' | 'patterns'
 */
function lauke_render( string $layer, string $name, array $args = array() ): void {
	get_template_part( 'components/' . $layer . '/' . $name, null, $args );
}

function lauke_pattern( string $name, array $args = array() ): void {
	lauke_render( 'patterns', $name, $args );
}

function lauke_primitive( string $name, array $args = array() ): void {
	lauke_render( 'primitives', $name, $args );
}

/** Icono del sprite (components/primitives/icon-sprite.php). Decorativo salvo que se pase $label. */
function lauke_icon( string $id, string $label = '', string $class = '' ): string {
	$a11y = '' === $label ? ' aria-hidden="true" focusable="false"' : ' role="img" aria-label="' . esc_attr( $label ) . '"';
	$cls  = '' === $class ? '' : ' class="' . esc_attr( $class ) . '"';
	return '<svg' . $cls . $a11y . '><use href="#icon-' . esc_attr( $id ) . '"/></svg>';
}

/**
 * srcset WebP de una imagen del theme (assets/img/…): busca `{nombre}-640.webp` y `{nombre}-1280.webp` junto al JPG
 * original y devuelve "url 640w, url 1280w" con el ancho real de cada archivo. Sin variantes, '' (queda el JPG).
 * Las variantes se generan aparte (Pillow/cwebp) al agregar una foto nueva.
 */
function lauke_theme_img_srcset( string $url ): string {
	if ( ! str_starts_with( $url, LAUKE_THEME_URI ) ) {
		return '';
	}
	$rel  = substr( $url, strlen( LAUKE_THEME_URI ) );
	$base = preg_replace( '/\.(jpe?g|png)$/i', '', $rel );
	$out  = array();
	foreach ( array( 640, 1280 ) as $w ) {
		$file = LAUKE_THEME_DIR . $base . '-' . $w . '.webp';
		$size = file_exists( $file ) ? wp_getimagesize( $file ) : false;
		if ( $size ) {
			$out[] = LAUKE_THEME_URI . $base . '-' . $w . '.webp ' . (int) $size[0] . 'w';
		}
	}
	return implode( ', ', $out );
}
