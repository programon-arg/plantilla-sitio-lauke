<?php
/**
 * SEO del theme sobre Yoast (revisión 2026-11-03). Yoast sigue a cargo de títulos, descripciones, canónicas y sitemap;
 * acá se corrige lo que Yoast no sabe de las plantillas propias:
 * - Catálogo: con filtros (?etiqueta, ?zona, ?orden, ?q, ?categoria) no se indexa (noindex,follow): son combinaciones
 *   del mismo listado, sin título ni texto propios. Paginado (?pagina=N): canónica a sí mismo y "Página N" en el título.
 * - Pasos de compra y páginas personales (checkout, gracias, Mis reservas, opinar): noindex.
 * - Copias "– Descuento Especial" de un tour (flujo de hoteles): canónica al tour original y fuera del sitemap.
 * - Meta description de respaldo cuando Yoast no tiene una cargada.
 * - BreadcrumbList (JSON-LD) con las mismas migas que se ven en pantalla.
 */

defined( 'ABSPATH' ) || exit;

/** Filtros del catálogo presentes en la URL. */
function lauke_seo_catalog_facets(): bool {
	foreach ( array( 'q', 'categoria', 'zona', 'etiqueta', 'orden' ) as $k ) {
		if ( ! empty( $_GET[ $k ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return true;
		}
	}
	return false;
}

/** Página del listado (?pagina=N), 1 si no hay. */
function lauke_seo_page_number(): int {
	return max( 1, absint( $_GET['pagina'] ?? 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification
}

/** Pasos de compra y páginas personales: no se indexan. */
function lauke_seo_is_private_page(): bool {
	return ( function_exists( 'is_checkout' ) && ( is_checkout() || is_cart() || is_account_page() ) )
		|| is_page( 'thank-you' )
		|| ( function_exists( 'lauke_is_my_bookings' ) && lauke_is_my_bookings() )
		|| ( function_exists( 'lauke_is_review_page' ) && lauke_is_review_page() );
}

/** Tour original de una copia "– Descuento Especial" (mismo título sin el sufijo), o 0. */
function lauke_seo_discount_original( int $id ): int {
	$title = html_entity_decode( get_the_title( $id ) );
	if ( ! preg_match( '/^(.*?)\s*[–-]?\s*Descuento Especial$/u', $title, $m ) || '' === trim( $m[1], " –-\t" ) ) {
		return 0;
	}
	$found = get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'title' => trim( $m[1], " –-\t" ), 'fields' => 'ids', 'numberposts' => 1, 'post__not_in' => array( $id ) ) );
	return (int) ( $found[0] ?? 0 );
}

/** IDs de las copias con original (para sacarlas del sitemap). En caché un día; se rehace al guardar un producto. */
function lauke_seo_discount_copies(): array {
	$ids = get_transient( 'lauke_seo_discount_copies' );
	if ( is_array( $ids ) ) {
		return $ids;
	}
	$ids = array();
	foreach ( get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'numberposts' => -1, 's' => 'Descuento Especial', 'fields' => 'ids' ) ) as $id ) {
		if ( lauke_seo_discount_original( (int) $id ) ) {
			$ids[] = (int) $id;
		}
	}
	set_transient( 'lauke_seo_discount_copies', $ids, DAY_IN_SECONDS );
	return $ids;
}
add_action( 'save_post_product', static fn() => delete_transient( 'lauke_seo_discount_copies' ) );

add_filter( 'wpseo_robots', static function ( $robots ) {
	if ( lauke_seo_is_private_page() || ( function_exists( 'lauke_is_catalog' ) && lauke_is_catalog() && lauke_seo_catalog_facets() ) ) {
		return 'noindex, follow';
	}
	return $robots;
} );

add_filter( 'wpseo_canonical', static function ( $canonical ) {
	if ( function_exists( 'is_product' ) && is_product() && ( $original = lauke_seo_discount_original( get_queried_object_id() ) ) ) {
		return get_permalink( $original );
	}
	if ( $canonical && lauke_seo_page_number() > 1 && ! lauke_seo_catalog_facets() ) {
		return add_query_arg( 'pagina', lauke_seo_page_number(), $canonical );
	}
	return $canonical;
} );
add_filter( 'wpseo_opengraph_url', static fn( $url ) => $url && lauke_seo_page_number() > 1 ? add_query_arg( 'pagina', lauke_seo_page_number(), $url ) : $url );

add_filter( 'wpseo_title', static function ( $title ) {
	$n = lauke_seo_page_number();
	/* translators: %d: número de página del listado */
	return $n > 1 && $title ? $title . ' – ' . sprintf( __( 'Página %d', 'lauke-tours' ), $n ) : $title;
}, 20 );

add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', static fn( $ids ) => array_merge( (array) $ids, lauke_seo_discount_copies() ) );

/**
 * Meta description de respaldo: solo si Yoast no tiene una (28 páginas sin descripción en la revisión). Resumen,
 * texto propio del tour/término o el comienzo del contenido, recortado a ~155 caracteres.
 */
add_filter( 'wpseo_metadesc', static function ( $desc ) {
	if ( '' !== trim( (string) $desc ) || lauke_seo_is_private_page() ) {
		return $desc;
	}
	$text = '';
	if ( is_singular() ) {
		$post = get_queried_object();
		$text = $post->post_excerpt ?: (string) get_post_meta( $post->ID, 'descripcion', true ) ?: $post->post_content;
	} elseif ( is_tax() || is_category() ) {
		$term = get_queried_object();
		$text = term_description( $term ) ?: (string) get_term_meta( $term->term_id, 'bajada', true );
	}
	$text = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( strip_shortcodes( html_entity_decode( (string) $text ) ) ) ) );
	if ( '' === $text ) {
		return $desc;
	}
	return mb_strlen( $text ) > 155 ? rtrim( mb_substr( $text, 0, 152 ), " ,.;:–-" ) . '…' : $text;
} );

/**
 * BreadcrumbList con las migas que muestra la página (primitive breadcrumb). Ni Yoast (schema desactivado en el
 * sitio) ni el plugin de schema lo generaban. Se imprime en el pie con lo que la plantilla pasó al primitive.
 */
function lauke_seo_breadcrumb_schema( array $items ): void {
	$list = array();
	foreach ( array_values( $items ) as $i => $item ) {
		$list[] = array_filter( array(
			'@type'    => 'ListItem',
			'position' => $i + 1,
			'name'     => wp_strip_all_tags( (string) $item['label'] ),
			'item'     => $item['url'] ?: null, // la última (página actual) va sin URL
		) );
	}
	if ( count( $list ) < 2 ) {
		return;
	}
	$GLOBALS['lauke_seo_breadcrumb'] = array( '@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list );
}
add_action( 'wp_footer', static function () {
	if ( empty( $GLOBALS['lauke_seo_breadcrumb'] ) ) {
		return;
	}
	echo '<script type="application/ld+json">' . wp_json_encode( $GLOBALS['lauke_seo_breadcrumb'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
}, 20 );

/**
 * Taxonomías y categorías que no son páginas para buscadores: servicios de YITH Booking (opciones internas del
 * formulario de reserva; aparecían en el sitemap) y las categorías internas de productos (flujo de hoteles, gift cards).
 */
add_filter( 'wpseo_sitemap_exclude_taxonomy', static fn( $exclude, $tax ) => 'yith_booking_service' === $tax ? true : $exclude, 10, 2 );
add_filter( 'wpseo_exclude_from_sitemap_by_term_ids', static function ( $ids ) {
	foreach ( LAUKE_INTERNAL_PRODUCT_CATS as $slug ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		if ( $term ) {
			$ids[] = $term->term_id;
		}
	}
	return $ids;
} );
add_filter( 'wpseo_robots', static function ( $robots ) {
	if ( is_tax( 'yith_booking_service' ) || is_tax( 'product_cat', LAUKE_INTERNAL_PRODUCT_CATS ) ) {
		return 'noindex, follow';
	}
	return $robots;
}, 20 );

/** Páginas de compra y la página "Tienda" (vacía; el catálogo es /todos/): fuera del sitemap. */
add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', static function ( $ids ) {
	foreach ( array( 'thank-you', 'carrito', 'checkout', 'tienda', 'mi-cuenta' ) as $slug ) {
		$page = get_page_by_path( $slug );
		if ( $page ) {
			$ids[] = $page->ID;
		}
	}
	return $ids;
} );

/** "Tienda": página sin contenido (WooCommerce no la usa como tienda) → 301 al catálogo. */
add_action( 'template_redirect', static function () {
	if ( ! is_admin() && is_page( 'tienda' ) ) {
		wp_safe_redirect( home_url( '/todos/' ), 301 );
		exit;
	}
}, 5 );

/** Archivo genérico de productos de WooCommerce (/shop/, "Productos archivo"): el catálogo es /todos/ → 301. */
add_action( 'template_redirect', static function () {
	if ( ! is_admin() && function_exists( 'is_shop' ) && is_post_type_archive( 'product' ) && ! is_search() ) {
		wp_safe_redirect( home_url( '/todos/' ), 301 );
		exit;
	}
}, 5 );

/**
 * Imagen al compartir (WhatsApp, Facebook, X). Sin imagen elegida, Yoast tomaba la primera del contenido (en el home,
 * el logo blanco de Google Reviews: en la vista previa se veía vacía) o la imagen por defecto (logo naranja y blanco,
 * casi invisible). Se agrega primero una foto: en categorías/zonas la de la categoría o su primer tour; en el resto,
 * la del hero del home en JPG 1200×630 (assets/img/share/default.jpg: reemplazar por una foto del destino; WhatsApp no siempre muestra WebP).
 * Las páginas con imagen propia (foto destacada o la elegida en Yoast) no cambian.
 */
/**
 * Imagen por defecto al compartir: la foto del hero del home (Ajustes del sitio › Home) en JPG 1200×630, generada una
 * vez en uploads/lauke-share/ cuando se elige otra foto. Sin foto elegida (o si falla), la fija del theme.
 */
function lauke_seo_default_share_image(): array {
	$fixed = array( 'url' => LAUKE_THEME_URI . '/assets/img/share/default.jpg', 'width' => 1200, 'height' => 630, 'type' => 'image/jpeg' );
	$hero  = (int) ( ( (array) get_option( 'lauke_ajustes', array() ) )['home_hero_imagen'] ?? 0 ) ?: lauke_site_image( 'home_hero' );
	$file  = $hero ? get_attached_file( $hero ) : '';
	if ( ! $file || ! file_exists( $file ) ) {
		return $fixed;
	}
	$up   = wp_get_upload_dir();
	$name = 'lauke-share/hero-' . $hero . '-' . filemtime( $file ) . '.jpg';
	if ( ! file_exists( $up['basedir'] . '/' . $name ) ) {
		$editor = wp_get_image_editor( $file );
		if ( is_wp_error( $editor ) || is_wp_error( $editor->resize( 1200, 630, true ) ) ) {
			return $fixed;
		}
		$editor->set_quality( 82 );
		wp_mkdir_p( $up['basedir'] . '/lauke-share' );
		if ( is_wp_error( $editor->save( $up['basedir'] . '/' . $name, 'image/jpeg' ) ) ) {
			return $fixed;
		}
	}
	return array( 'url' => $up['baseurl'] . '/' . $name, 'width' => 1200, 'height' => 630, 'type' => 'image/jpeg' );
}

function lauke_seo_share_image(): array {
	$default = lauke_seo_default_share_image();
	if ( is_front_page() ) {
		return $default;
	}
	if ( is_singular() ) {
		$id = get_queried_object_id();
		if ( has_post_thumbnail( $id ) || get_post_meta( $id, '_yoast_wpseo_opengraph-image', true ) ) {
			return array();
		}
		// Paquetes y hoteles sin foto destacada: la primera horizontal de su galería.
		foreach ( function_exists( 'lauke_gallery_ids' ) ? lauke_gallery_ids( get_post_meta( $id, 'galeria', true ) ) : array() as $image ) {
			$src = wp_get_attachment_image_src( $image, 'large' );
			if ( $src && $src[1] > $src[2] ) {
				return array( 'url' => $src[0], 'width' => $src[1], 'height' => $src[2], 'type' => get_post_mime_type( $image ) );
			}
		}
		return $default;
	}
	if ( is_tax( array( 'product_cat', 'ubicaciones' ) ) ) {
		$term  = get_queried_object();
		$image = (int) get_term_meta( $term->term_id, 'imagen', true ) ?: (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
		if ( ! $image ) {
			$first = get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids', 'tax_query' => array( array( 'taxonomy' => $term->taxonomy, 'terms' => $term->term_id ) ), 'meta_key' => '_thumbnail_id' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			$image = $first ? (int) get_post_thumbnail_id( $first[0] ) : 0;
		}
		$src = $image ? wp_get_attachment_image_src( $image, 'large' ) : false;
		if ( $src && $src[1] > $src[2] ) { // solo horizontales: una vertical se ve recortada en la vista previa
			return array( 'url' => $src[0], 'width' => $src[1], 'height' => $src[2], 'type' => get_post_mime_type( $image ) );
		}
	}
	return $default;
}
// Una sola imagen: después de la nuestra Yoast agregaba la primera del contenido, y WhatsApp a veces elegía esa
// (en el home, el logo de Google con estrellas sobre blanco; probado 2026-11-03).
add_filter( 'wpseo_frontend_presentation', static function ( $presentation ) {
	if ( lauke_seo_share_image() && is_array( $presentation->open_graph_images ) && count( $presentation->open_graph_images ) > 1 ) {
		$presentation->open_graph_images = array_slice( $presentation->open_graph_images, 0, 1, true );
	}
	return $presentation;
} );

add_filter( 'wpseo_add_opengraph_images', static function ( $images ) {
	$image = lauke_seo_share_image();
	if ( $image && is_object( $images ) && method_exists( $images, 'add_image' ) ) {
		$images->add_image( $image );
	}
	return $images;
} );
