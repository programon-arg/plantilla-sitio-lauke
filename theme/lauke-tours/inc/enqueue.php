<?php
/**
 * Estilos y scripts. Sin build: CSS/JS vanilla servidos tal cual.
 */

defined( 'ABSPATH' ) || exit;

/** Versión por mtime para cache-busting en desarrollo. */
function lauke_asset_version( string $rel ): string {
	$path = LAUKE_THEME_DIR . '/' . $rel;
	return file_exists( $path ) ? (string) filemtime( $path ) : LAUKE_THEME_VERSION;
}

add_action( 'wp_enqueue_scripts', function () {
	$styles = array(
		'lauke-tokens' => 'tokens/_tokens.css',
		'lauke-fonts'  => 'assets/css/fonts.css',
		'lauke-base'   => 'assets/css/base.css',
		'lauke-layout' => 'assets/css/layout.css',
		'lauke-components' => 'assets/css/components.css',
	);
	if ( is_front_page() ) {
		$styles['lauke-home'] = 'assets/css/home.css';
	}
	if ( function_exists( 'is_product' ) && is_product() ) {
		$styles['lauke-tour'] = 'assets/css/tour.css';
	}
	if ( lauke_is_catalog() || is_post_type_archive( array( 'paquetes', 'bodegas' ) ) || is_tax( 'ubicaciones-bodegas' ) ) {
		$styles['lauke-catalog'] = 'assets/css/catalog.css';
	}
	if ( is_singular( array( 'paquetes', 'bodegas' ) ) ) {
		$styles['lauke-tour'] = 'assets/css/tour.css';
	}
	// Paquetes y bodegas comparten ficha (galería + panel de consulta) y listado con bloque de consulta.
	if ( is_singular( array( 'paquetes', 'bodegas' ) ) || is_post_type_archive( array( 'paquetes', 'bodegas' ) ) || is_tax( 'ubicaciones-bodegas' ) ) {
		$styles['lauke-package'] = 'assets/css/package.css';
	}
	if ( lauke_is_checkout_flow() || ( function_exists( 'lauke_is_my_bookings' ) && lauke_is_my_bookings() ) || ( function_exists( 'lauke_is_review_page' ) && lauke_is_review_page() ) ) { // + /opinar/ (mismos componentes)
		$styles['lauke-checkout'] = 'assets/css/checkout.css'; // Mis reservas reusa chips y tarjetas del checkout
	}
	// Hoteles: directorio (estilos de listado), ficha simple (estilos de ficha) y landing (tarjetas de tour).
	if ( is_post_type_archive( 'hoteles' ) ) {
		$styles['lauke-catalog'] = 'assets/css/catalog.css';
		$styles['lauke-package'] = 'assets/css/package.css';
	}
	if ( is_singular( 'hoteles' ) ) {
		$styles['lauke-catalog'] = 'assets/css/catalog.css';
		$styles['lauke-tour']    = 'assets/css/tour.css';
		$styles['lauke-package'] = 'assets/css/package.css';
	}
	// Blog: listado con el buscador del catálogo; la nota usa el bloque de compartir de la ficha (tour.css).
	if ( is_post_type_archive( 'blog' ) || is_tax( 'categoria-del-blog' ) ) {
		$styles['lauke-catalog'] = 'assets/css/catalog.css';
		$styles['lauke-blog']    = 'assets/css/blog.css';
	}
	if ( is_singular( 'blog' ) ) {
		$styles['lauke-tour'] = 'assets/css/tour.css';
		$styles['lauke-blog'] = 'assets/css/blog.css';
	}
	// Páginas institucionales: Traslados, Quiénes somos, legales y Medios de pago.
	if ( is_page( array( 'traslados-privados', 'acerca-de-lauke', 'politicas-y-legales', 'terminos-y-condiciones', 'politica-de-privacidad', 'medios-de-pago', 'tu-viaje-a-medida', 'viajes-corporativos' ) ) ) {
		$styles['lauke-institutional'] = 'assets/css/institutional.css';
	}
	// Formularios de consulta (plugin lauke-consultas): Contacto, directorio de hoteles y Traslados.
	if ( lauke_has_consult_form() ) {
		$styles['lauke-contact'] = 'assets/css/contact.css';
	}
	// La cabecera de marca blanca acompaña todo el recorrido del huésped.
	if ( lauke_is_hotel_page() || lauke_current_hotel() ) {
		$styles['lauke-hotel'] = 'assets/css/hotel.css';
	}
	$deps = array();
	foreach ( $styles as $handle => $rel ) {
		wp_enqueue_style( $handle, LAUKE_THEME_URI . '/' . $rel, $deps, lauke_asset_version( $rel ) );
		$deps = array( $handle );
	}

	if ( ( function_exists( 'is_product' ) && is_product() ) || is_singular( array( 'paquetes', 'bodegas', 'hoteles', 'blog' ) ) ) {
		wp_enqueue_script( 'lauke-tour', LAUKE_THEME_URI . '/assets/js/tour.js', array(), lauke_asset_version( 'assets/js/tour.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
	if ( lauke_is_checkout_flow() ) {
		wp_enqueue_script( 'lauke-checkout', LAUKE_THEME_URI . '/assets/js/checkout.js', array(), lauke_asset_version( 'assets/js/checkout.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
	if ( lauke_is_catalog() ) {
		wp_enqueue_script( 'lauke-catalog', LAUKE_THEME_URI . '/assets/js/catalog.js', array(), lauke_asset_version( 'assets/js/catalog.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_enqueue_script( 'lauke-sheet', LAUKE_THEME_URI . '/assets/js/sheet.js', array(), lauke_asset_version( 'assets/js/sheet.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) ); // hoja de etiquetas en celular
	}
	if ( is_front_page() ) {
		wp_enqueue_script( 'lauke-home', LAUKE_THEME_URI . '/assets/js/home.js', array(), lauke_asset_version( 'assets/js/home.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_enqueue_script( 'lauke-sheet', LAUKE_THEME_URI . '/assets/js/sheet.js', array(), lauke_asset_version( 'assets/js/sheet.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) ); // hoja de pestañas en celular
	}
	if ( is_front_page() || ( function_exists( 'is_product' ) && is_product() ) || is_page( array( 'traslados-privados', 'acerca-de-lauke' ) ) || is_singular( 'paquetes' ) || is_post_type_archive( 'blog' ) ) { // + marquee de medios de pago, otros paquetes (P7) y portada del blog (B1)
		wp_enqueue_script( 'lauke-carousel', LAUKE_THEME_URI . '/assets/js/carousel.js', array(), lauke_asset_version( 'assets/js/carousel.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
	// forms.js también donde está la newsletter (home y blog).
	if ( lauke_has_consult_form() || is_front_page() || is_post_type_archive( 'blog' ) || is_tax( 'categoria-del-blog' ) ) {
		wp_enqueue_script( 'lauke-forms', LAUKE_THEME_URI . '/assets/js/forms.js', array(), lauke_asset_version( 'assets/js/forms.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
	wp_enqueue_script( 'lauke-nav', LAUKE_THEME_URI . '/assets/js/nav.js', array(), lauke_asset_version( 'assets/js/nav.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_enqueue_script( 'lauke-media', LAUKE_THEME_URI . '/assets/js/media.js', array(), lauke_asset_version( 'assets/js/media.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) ); // fade-in de imágenes lazy
	wp_enqueue_script( 'lauke-accordion', LAUKE_THEME_URI . '/assets/js/accordion.js', array(), lauke_asset_version( 'assets/js/accordion.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) ); // acordeones .faq__item (home, catálogo, fichas, alquiler)
	// Selector de país en los teléfonos (checkout, consultas). No hace nada si la página no tiene <input type="tel">.
	wp_enqueue_script( 'lauke-phone', LAUKE_THEME_URI . '/assets/js/phone.js', array(), lauke_asset_version( 'assets/js/phone.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_add_inline_script( 'lauke-phone', 'window.laukePhone = ' . wp_json_encode( array(
		'label'    => __( 'Código de país', 'lauke-tours' ),
		'frequent' => __( 'Frecuentes', 'lauke-tours' ),
		'all'      => __( 'Todos los países', 'lauke-tours' ),
		'hintAR'   => __( 'Incluí el código de área sin el 0. Ej.: 11 para Buenos Aires.', 'lauke-tours' ),
	) ) . ';', 'before' );
} );

// Preload del peso más usado en el primer render (evita FOUT en hero/títulos).
add_action( 'wp_head', function () {
	printf(
		'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
		esc_url( LAUKE_THEME_URI . '/assets/fonts/plus-jakarta-sans-800.woff2' )
	);
}, 1 );

// Marca temprana (antes del primer pintado) para lo que JS reemplaza en celular: así la hoja de chips
// (primitives/chip-sheet.php) se ve desde el inicio en vez de mostrar la fila y cambiar al cargar sheet.js.
add_action( 'wp_head', function () {
	echo "<script>if(window.HTMLDialogElement)document.documentElement.classList.add('has-dialog');</script>\n";
}, 0 );

/**
 * En la ficha de tour el theme estiliza todo (incluido el form de YITH): sin las hojas de Woo,
 * que pisan `.button` (`.woocommerce button.button`). Carrito, checkout y pedido recibido: idem (checkout.css).
 */
add_filter( 'woocommerce_enqueue_styles', function ( $styles ) {
	return ( function_exists( 'is_product' ) && is_product() ) || lauke_is_catalog() || lauke_is_checkout_flow() ? array() : $styles;
} );

/** Páginas del catálogo de tours: /todos/, /categoria/…/, /ubicaciones/…/. */
function lauke_is_catalog(): bool {
	return is_page( 'todos' ) || is_tax( array( 'product_cat', 'ubicaciones' ) );
}

/** Páginas con formulario de consulta: /contacto/, /hoteles/ y /traslados-privados/. */
function lauke_has_consult_form(): bool {
	return is_page( array( 'contacto', 'traslados-privados' ) ) || is_post_type_archive( array( 'hoteles', 'paquetes' ) );
}

/** Hoja de avisos de Woo de Elementor (borde verde, ícono): los avisos los estiliza el theme (components.css). */
add_action( 'wp_enqueue_scripts', static function () {
	wp_dequeue_style( 'e-woocommerce-notices' );
}, 100 );
