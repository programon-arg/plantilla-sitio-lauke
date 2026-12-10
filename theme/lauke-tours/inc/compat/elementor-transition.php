<?php
/**
 * Compatibilidad de TRANSICIÓN con Elementor Pro (borrar cuando se desinstale Elementor).
 *
 * Mientras Elementor Pro siga activo, su Theme Builder reemplaza header/footer
 * (vía get_header/get_footer) y las plantillas single/archive (vía template_include).
 * Con este theme activo, el render es 100% nuestro:
 *  1. Registramos las ubicaciones core sin `overwrite` → Elementor no engancha get_header/get_footer.
 *  2. Quitamos su filtro template_include → no sustituye nuestras plantillas.
 *
 * El contenido de páginas armadas con el editor de Elementor (the_content) sigue renderizando
 * hasta migrar cada pantalla; eso es esperado durante la migración.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'elementor/theme/register_locations', function ( $locations_manager ) {
	foreach ( array( 'header', 'footer', 'single', 'archive' ) as $location ) {
		$locations_manager->register_core_location( $location, array( 'overwrite' => false ) );
	}
}, 1 );

add_action( 'wp', function () {
	if ( ! class_exists( '\ElementorPro\Modules\ThemeBuilder\Module' ) ) {
		return;
	}
	$locations_manager = \ElementorPro\Modules\ThemeBuilder\Module::instance()->get_locations_manager();
	remove_filter( 'template_include', array( $locations_manager, 'template_include' ), 11 );
} );

/**
 * El kit global de Elementor (`.elementor-kit-N a { color }`, tipografías, etc.) pisa la base
 * del theme. Solo lo dejamos en el <body> de páginas cuyo contenido sigue armado con Elementor.
 */
add_filter( 'body_class', function ( array $classes ) {
	if ( lauke_is_built_with_elementor() ) {
		return $classes;
	}
	// Elementor agrega "elementor-page elementor-page-N" como un único string: se separa antes de filtrar.
	$split = preg_split( '/\s+/', implode( ' ', $classes ), -1, PREG_SPLIT_NO_EMPTY );
	return array_values( array_filter( $split, function ( $class ) {
		return ! preg_match( '/^elementor-(kit-\d+|page|page-\d+)$/', $class );
	} ) );
}, 20 );

function lauke_is_built_with_elementor(): bool {
	// front-page.php arma su propio home y las páginas migradas usan su plantilla: su contenido Elementor no se usa.
	if ( ! is_singular() || is_front_page() || ! class_exists( '\Elementor\Plugin' ) ) {
		return false;
	}
	foreach ( array_keys( lauke_migrated_pages() ) as $slug ) {
		if ( is_page( $slug ) ) {
			return false;
		}
	}
	$document = \Elementor\Plugin::$instance->documents->get( get_queried_object_id() );
	return $document && $document->is_built_with_elementor();
}

/**
 * En páginas que renderiza el theme (no armadas con Elementor), Elementor igual encola el CSS del kit
 * global (#5042: su CSS custom trae `a { color: #FFAC29 }` sin acotar → enlaces naranjas, contraste
 * 1.87:1) y el de las plantillas de header/footer/single que ya no se usan. Se quitan; se conservan
 * solo los popups, que siguen apareciendo mientras Elementor esté activo (README ⚠).
 */
add_action( 'wp_print_styles', 'lauke_dequeue_unused_elementor_css', 1 );
add_action( 'wp_print_footer_scripts', 'lauke_dequeue_unused_elementor_css', 1 );
function lauke_dequeue_unused_elementor_css(): void {
	if ( is_admin() || lauke_is_built_with_elementor() ) {
		return;
	}
	foreach ( (array) wp_styles()->queue as $handle ) {
		if ( preg_match( '/^elementor-post-(\d+)$/', $handle, $m ) && 'popup' !== get_post_meta( (int) $m[1], '_elementor_template_type', true ) ) {
			wp_dequeue_style( $handle );
		}
	}
}

/**
 * Páginas ya migradas al theme: aunque tengan asignada una plantilla de página de Elementor
 * (p.ej. "elementor_header_footer"), se renderizan con la plantilla del theme. slug => archivo.
 */
function lauke_migrated_pages(): array {
	return (array) apply_filters( 'lauke_migrated_pages', array( 'todos' => 'page-todos.php' ) );
}

add_filter( 'template_include', function ( string $template ): string {
	foreach ( lauke_migrated_pages() as $slug => $file ) {
		if ( is_page( $slug ) && ( $ours = locate_template( $file ) ) ) {
			return $ours;
		}
	}
	return $template;
}, 999 );

/**
 * Popups de Elementor Pro que el theme ya reemplaza: no se imprimen con este theme activo (sin tocar sus
 * condiciones en Elementor, que siguen valiendo para el theme anterior). 21729 "Selector de divisas" → selector de
 * idioma y moneda del header; 5075 "Sidemenu" → menú mobile del theme; 16459 "Botón Flotante Empresas" → enlace
 * "Empresas" de la barra superior (editable en Ajustes del sitio). Los demás popups (contenido) siguen.
 */
add_filter( 'elementor/theme/get_location_templates/template_id', function ( $template_id, $location = '' ) {
	return 'popup' === $location && in_array( (int) $template_id, lauke_replaced_popups(), true ) ? 0 : $template_id;
}, 10, 2 );

// Los popups que se agregan por un enlace en otra plantilla (no por condiciones) no pasan por el filtro de arriba:
// se sacan de la cola justo antes de imprimirla.
add_action( 'elementor/theme/before_do_popup', static function ( $locations_manager ) {
	foreach ( lauke_replaced_popups() as $id ) {
		$locations_manager->skip_doc_in_location( 'popup', $id );
	}
} );

function lauke_replaced_popups(): array {
	// 14917 "Medios de pago": lo enlazaban las plantillas de ficha de Elementor; el theme tiene su popup (booking.php).
	// Se imprimía igual en las fichas, sin estilos, debajo del pie (2026-11-03).
	return (array) apply_filters( 'lauke_replaced_popups', (array) lauke_site( 'popups_elementor_reemplazados', array() ) );
}

/**
 * Páginas del theme sin nada de Elementor (p. ej. hoteles, donde no queda ningún popup): algún plugin igual encola
 * `elementor-frontend`, pero Elementor solo agrega su configuración (elementorFrontendConfig) cuando dibuja algo →
 * error de JS en consola. Si al imprimir los scripts falta la configuración, no se carga ese script.
 */
add_action( 'wp_print_footer_scripts', 'lauke_drop_unconfigured_elementor_frontend', 1 );
function lauke_drop_unconfigured_elementor_frontend(): void {
	$scripts = wp_scripts();
	if ( is_admin() || ! wp_script_is( 'elementor-frontend', 'enqueued' ) || wp_script_is( 'elementor-frontend', 'done' ) ) {
		return;
	}
	$before = (array) $scripts->get_data( 'elementor-frontend', 'before' );
	if ( ! preg_grep( '/elementorFrontendConfig/', array_map( 'strval', $before ) ) ) {
		wp_dequeue_script( 'elementor-frontend' );
		// Lo que depende de él tampoco puede correr sin la configuración.
		foreach ( (array) $scripts->queue as $handle ) {
			if ( in_array( 'elementor-frontend', (array) ( $scripts->registered[ $handle ]->deps ?? array() ), true ) ) {
				wp_dequeue_script( $handle );
			}
		}
	}
}
