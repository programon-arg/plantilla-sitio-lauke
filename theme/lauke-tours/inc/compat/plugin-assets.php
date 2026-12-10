<?php
/**
 * Rendimiento (2026-10-31): cada plugin encola sus CSS/JS en todas las páginas aunque la página no los use (el
 * catálogo cargaba ~40 JS y ~50 CSS, incluido el formulario de reserva de YITH y los widgets de Elementor). Acá se
 * quitan donde no hacen falta, sin tocar los plugins. Si algo de un plugin deja de andar en una página, agregar la
 * página al contexto que corresponde (no borrar la regla entera).
 *
 * - Reserva (YITH Booking, Gift Cards, extensiones de Renzo, datepicker): ficha de producto, carrito/checkout, cuenta.
 * - Elementor / Jet: solo páginas cuyo contenido sigue armado con Elementor (lauke_is_built_with_elementor()). Los
 *   popups con condiciones ya los reemplaza el theme (elementor-transition.php), así que no queda ninguno que dibujar.
 * - Checkout (campos de Addify, reCAPTCHA, select2, medios de pago): carrito/checkout y cuenta.
 * - WP Go Maps: solo donde el contenido tiene el mapa.
 */

defined( 'ABSPATH' ) || exit;

/** Contextos de la página actual. */
function lauke_asset_context(): array {
	static $ctx = null;
	if ( null === $ctx ) {
		$account  = function_exists( 'is_account_page' ) && is_account_page();
		$checkout = lauke_is_checkout_flow() || $account || ( function_exists( 'lauke_is_my_bookings' ) && lauke_is_my_bookings() );
		$ctx      = array(
			'booking'   => ( function_exists( 'is_product' ) && is_product() ) || $checkout,
			'checkout'  => $checkout,
			'elementor' => lauke_is_built_with_elementor(),
			'map'       => is_singular() && str_contains( (string) get_post_field( 'post_content', get_queried_object_id() ), 'wpgmza' ),
		);
	}
	return $ctx;
}

/** Reglas: contexto que las necesita => [patrones de URL del archivo, handles]. */
function lauke_asset_rules(): array {
	return array(
		'booking'   => array(
			'src'     => array( '/plugins/yith-woocommerce-booking-premium/', '/plugins/yith-woocommerce-gift-cards-premium/', '/plugins/yith-extensions/' ),
			'handles' => array( 'jquery-ui-datepicker', 'jquery-ui-style', 'wc-jquery-tiptip', 'jquery-tiptip' ),
		),
		'elementor' => array(
			'src'     => array( '/plugins/elementor/', '/plugins/elementor-pro/', '/plugins/jet-elements/', '/plugins/jet-engine/', '/plugins/jet-smart-filters/', '/uploads/elementor/' ),
			'handles' => array( 'elementor-gf-local-montserrat', 'elementor-pro-custom-fonts', 'elementor-icons', 'e-animations' ),
		),
		'checkout'  => array(
			'src'     => array( '/plugins/addify-custom-fields-for-woocommerce/', '/plugins/woocommerce-elapagos/', '/plugins/woocommerce-paypal-payments/', 'google.com/recaptcha' ),
			'handles' => array( 'Google-reCaptcha-JS', 'select2', 'selectWoo' ),
		),
		'map'       => array(
			'src'     => array( '/plugins/wp-google-maps/', '/plugins/wp-google-maps-pro/' ),
			'handles' => array( 'wpgmza_data' ),
		),
	);
}

function lauke_trim_plugin_assets(): void {
	if ( is_admin() || wp_doing_ajax() || is_customize_preview() ) {
		return;
	}
	$ctx = lauke_asset_context();
	foreach ( array( wp_scripts(), wp_styles() ) as $deps ) {
		foreach ( lauke_asset_rules() as $need => $rule ) {
			if ( $ctx[ $need ] ) {
				continue;
			}
			foreach ( (array) $deps->queue as $handle ) {
				$src = (string) ( $deps->registered[ $handle ]->src ?? '' );
				$hit = in_array( $handle, $rule['handles'], true );
				foreach ( $rule['src'] as $pattern ) {
					$hit = $hit || ( '' !== $src && str_contains( $src, $pattern ) );
				}
				if ( $hit ) {
					$deps->dequeue( $handle );
				}
			}
		}
	}
}
// Antes de imprimir el <head> y otra vez antes del pie (hay plugins que encolan tarde).
add_action( 'wp_print_styles', 'lauke_trim_plugin_assets', 0 );
add_action( 'wp_print_scripts', 'lauke_trim_plugin_assets', 0 );
add_action( 'wp_print_footer_scripts', 'lauke_trim_plugin_assets', 0 );

/**
 * YITH Extensions imprime sus scripts directamente en el pie (~160 KB en línea en todas las páginas: etiquetas de
 * viajeros, desglose de precios, agregar al carrito por AJAX). Fuera del contexto de reserva no hay formulario.
 */
add_action( 'wp_footer', function () {
	if ( lauke_asset_context()['booking'] || ! class_exists( 'YITH_Extensions_Booking_Frontend_Scripts' ) ) {
		return;
	}
	foreach ( array( 'print_frontend_labels_script' => 50, 'print_price_breakdown_script' => 50, 'print_ajax_add_to_cart_script' => 55 ) as $method => $prio ) {
		remove_action( 'wp_footer', array( 'YITH_Extensions_Booking_Frontend_Scripts', $method ), $prio );
	}
}, 0 );

/** Emojis de WordPress: script + imágenes de s.w.org para dibujar emojis que los navegadores ya muestran solos. */
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
add_action( 'wp_enqueue_scripts', function () {
	wp_dequeue_style( 'wp-emoji-styles' );
}, 100 );

/*
 * Smush Pro (activo en producción): su carga diferida cambia src/srcset de cada <img> y <source> por un marcador SVG de
 * 1×1 hasta que la imagen entra en pantalla. En el carrusel de promos del home eso dejaba un hueco gigante (las slides
 * fuera de pantalla tomaban la altura de la foto cuadrada de celular). El theme ya carga diferido con loading="lazy"
 * nativo y reserva el lugar con width/height: Smush no procesa imágenes. Su conversión a WebP sigue igual. (2026-11-18)
 */
add_filter( 'wp_smush_lazyload_image_tag_names', '__return_empty_array' );
// Las <source> de <picture> (fotos de computadora/celular) van por otro camino que no consulta el filtro anterior.
add_filter( 'smush_skip_image_from_lazy_load', '__return_true' );
add_filter( 'smush_skip_image_from_lazy_load', '__return_true' );

/*
 * Páginas personales: no se guardan en caché de página (WP Fastest Cache en producción lee DONOTCACHEPAGE). "Mis
 * reservas" muestra la lista del cliente en la misma URL según una cookie firmada, /opinar/ trae nombre y email del
 * pedido y el voucher es el PDF de una reserva. Además de nocache_headers(), que algunas cachés ignoran. (2026-11-18)
 */
add_action( 'template_redirect', static function () {
	$personal = ( function_exists( 'lauke_is_my_bookings' ) && lauke_is_my_bookings() )
		|| ( function_exists( 'lauke_is_review_page' ) && lauke_is_review_page() )
		|| isset( $_GET['lauke_voucher'] ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( $personal ) {
		defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true );
		nocache_headers();
	}
}, 0 );
/*
 * Caché de páginas: LiteSpeed Cache en producción desde 2026-11-18 (antes WP Fastest Cache). El plugin vacía solo la
 * página de lo que se edita; lo que no tiene página propia (promociones, reseñas, equipo, flota), los Ajustes del sitio,
 * los menús y los términos se ven en el home y en otras páginas, así que al cambiarlos se vacía toda la caché. LiteSpeed
 * avisa también a la CDN de Hostinger. El calendario de cada tour trae la disponibilidad en el HTML: cuando un pedido
 * cambia de estado se vacían las páginas de sus tours.
 */
function lauke_purge_page_cache(): void {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	do_action( 'litespeed_purge_all' );
	if ( function_exists( 'wpfc_clear_all_cache' ) ) {
		wpfc_clear_all_cache( true );
	}
}

add_action( 'save_post', static function ( int $post_id, WP_Post $post ): void {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || 'auto-draft' === $post->post_status ) {
		return;
	}
	if ( in_array( $post->post_type, array( 'promociones', 'resenas', 'equipo', 'flota', 'nav_menu_item' ), true ) ) {
		lauke_purge_page_cache();
	}
}, 20, 2 );
add_action( 'deleted_post', static function ( int $post_id, ?WP_Post $post = null ): void {
	if ( $post && in_array( $post->post_type, array( 'promociones', 'resenas', 'equipo', 'flota' ), true ) ) {
		lauke_purge_page_cache();
	}
}, 10, 2 );
add_action( 'update_option_lauke_ajustes', 'lauke_purge_page_cache' );
add_action( 'wp_update_nav_menu', 'lauke_purge_page_cache' );
foreach ( array( 'created_term', 'edited_term', 'delete_term' ) as $lauke_term_hook ) {
	add_action( $lauke_term_hook, static function ( $term_id, $tt_id = 0, $taxonomy = '' ): void {
		if ( is_string( $taxonomy ) && is_taxonomy_viewable( $taxonomy ) ) {
			lauke_purge_page_cache();
		}
	}, 10, 3 );
}
add_action( 'woocommerce_order_status_changed', static function ( int $order_id ): void {
	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		return;
	}
	foreach ( $order->get_items() as $item ) {
		$product_id = (int) $item->get_product_id();
		if ( $product_id ) {
			do_action( 'litespeed_purge_post', $product_id );
		}
	}
} );

