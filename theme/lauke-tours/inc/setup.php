<?php
/**
 * Theme supports y ubicaciones de menú.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', function () {
	// Textos del theme en inglés y portugués (languages/{locale}.mo; TranslatePress cambia el locale en /en/ y /pt/).
	load_theme_textdomain( 'lauke-tours', LAUKE_THEME_DIR . '/languages' );

	add_theme_support( 'title-tag' ); // Yoast controla el <title>.
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	add_theme_support( 'custom-logo', array( 'height' => 320, 'width' => 1024, 'flex-height' => true, 'flex-width' => true ) );
	add_theme_support( 'responsive-embeds' );

	// Woo: checkout CLÁSICO (no Blocks) — lo exige checkout-lauketours (pasajeros + AFIP).
	add_theme_support( 'woocommerce' );
	// El theme dibuja el paso "Viajeros" después del pago (plugin checkout-lauketours, CHECKOUT.md).
	add_theme_support( 'checkout-lauketours-post-payment' );
	// Marca blanca de hoteles: el theme dibuja la landing y aplica la marca del hotel (plugin lauke-hoteles).
	add_theme_support( 'lauke-hotel-context' );

	register_nav_menus( array(
		'primary'  => __( 'Principal (desktop)', 'lauke-tours' ),
		'mobile'   => __( 'Principal (mobile)', 'lauke-tours' ),
		'footer-1' => __( 'Footer · columna 1', 'lauke-tours' ),
		'footer-2' => __( 'Footer · columna 2', 'lauke-tours' ),
		'footer-3' => __( 'Footer · columna 3', 'lauke-tours' ),
		'footer-sites' => __( 'Footer · chips de destinos/sitios', 'lauke-tours' ),
	) );
} );

// Los estilos por defecto de Woo quedan activos hasta reconstruir carrito/checkout en el theme
// (handoff §7.8). Al migrar esas pantallas: add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' ).

// Títulos de archivo sin prefijo "Archivos:" / "Categoría:" (el H1 es el nombre del listado).
add_filter( 'get_the_archive_title_prefix', '__return_empty_string' );

/**
 * GIF: siempre el archivo original. Las versiones achicadas que genera WordPress pierden la animación y quedan en el
 * primer cuadro (la promo "Hoteles en Mendoza" se veía como un fondo vacío). Sin srcset y con la URL del original.
 */
add_filter( 'wp_calculate_image_srcset', static function ( $sources, $size, $src, $meta, $id ) {
	return 'image/gif' === get_post_mime_type( $id ) ? false : $sources;
}, 10, 5 );
add_filter( 'wp_get_attachment_image_src', static function ( $image, $id ) {
	if ( $image && 'image/gif' === get_post_mime_type( $id ) ) {
		$full = wp_get_attachment_url( $id );
		$meta = wp_get_attachment_metadata( $id );
		if ( $full ) {
			$image = array( $full, (int) ( $meta['width'] ?? $image[1] ), (int) ( $meta['height'] ?? $image[2] ), false );
		}
	}
	return $image;
}, 10, 2 );
