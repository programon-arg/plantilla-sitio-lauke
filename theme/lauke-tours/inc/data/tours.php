<?php
/**
 * Adaptador Tour → TourCard (CONTENT-MODEL.md › Tour; handoff §6.3).
 */

defined( 'ABSPATH' ) || exit;

/**
 * Categorías de uso interno: flujo de hoteles/descuentos, gift cards y una vacía. No se muestran como
 * categoría ni entran en el catálogo (el /todos/ actual tampoco las incluye).
 */
const LAUKE_INTERNAL_PRODUCT_CATS = array( 'reservas', 'descuento-especial', 'coupon', 'hoteles' );

/** Filas de un repeater Jet → lista de strings no vacíos del subcampo $sub. */
function lauke_repeater_list( $value, string $sub ): array {
	$out = array();
	foreach ( is_array( $value ) ? $value : array() as $row ) {
		$text = is_array( $row ) ? trim( (string) ( $row[ $sub ] ?? '' ) ) : '';
		if ( '' !== $text ) {
			$out[] = $text;
		}
	}
	return $out;
}

/** IDs de imagen de una galería Jet en cualquier formato: "url,url" | [{id,url}] | "1,2". */
function lauke_gallery_ids( $value ): array {
	$items = is_array( $value ) ? $value : array_filter( array_map( 'trim', explode( ',', (string) $value ) ) );
	// Rendimiento (2026-10-31): resolver URL por URL y validar cada adjunto eran ~3 consultas por foto (el home hacía
	// ~1.500 solo en galerías). Ahora: todas las URLs de la galería en una consulta y los adjuntos precargados juntos.
	$by_url = lauke_attachment_ids_by_url( array_filter( $items, static fn( $i ) => ! is_array( $i ) && ! is_numeric( $i ) ) );
	$ids   = array();
	$found = array();
	foreach ( $items as $item ) {
		$found[] = is_array( $item ) ? (int) ( $item['id'] ?? 0 ) : ( is_numeric( $item ) ? (int) $item : ( $by_url[ (string) $item ] ?? 0 ) );
	}
	_prime_post_caches( array_filter( $found ), false, true );
	foreach ( $found as $id ) {
		if ( $id && wp_attachment_is_image( $id ) && ! in_array( $id, $ids, true ) ) {
			$ids[] = $id;
		}
	}
	return $ids;
}

/**
 * URLs de adjuntos → IDs en una sola consulta (mismo criterio que attachment_url_to_postid(): ruta relativa a uploads
 * en `_wp_attached_file`). Las URLs de otro dominio o fuera de uploads siguen por attachment_url_to_postid().
 * @return array<string,int>
 */
function lauke_attachment_ids_by_url( array $urls ): array {
	static $memo = array();
	global $wpdb;
	$base  = preg_replace( '#^https?://#', '', wp_get_upload_dir()['baseurl'] ) . '/';
	$paths = array();
	$out   = array();
	foreach ( array_unique( array_map( 'strval', $urls ) ) as $url ) {
		if ( isset( $memo[ $url ] ) ) {
			$out[ $url ] = $memo[ $url ];
			continue;
		}
		$bare = preg_replace( '#^https?://#', '', $url );
		if ( str_starts_with( $bare, $base ) ) {
			$paths[ substr( $bare, strlen( $base ) ) ] = $url;
		} else {
			$out[ $url ] = $memo[ $url ] = (int) attachment_url_to_postid( $url );
		}
	}
	if ( $paths ) {
		$rows = $wpdb->get_results( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value IN ('" . implode( "','", array_map( 'esc_sql', array_keys( $paths ) ) ) . "')" ); // phpcs:ignore WordPress.DB
		$hit  = array();
		foreach ( $rows as $row ) {
			$hit[ $row->meta_value ] = $hit[ $row->meta_value ] ?? (int) $row->post_id;
		}
		foreach ( $paths as $path => $url ) {
			$out[ $url ] = $memo[ $url ] = (int) apply_filters( 'attachment_url_to_postid', $hit[ $path ] ?? 0, $url );
		}
	}
	return $out;
}

/** Opciones marcadas de un checkbox Jet ({"Lunes":"true",…}), en el orden guardado. */
function lauke_checked_options( $value ): array {
	return array_values( array_filter(
		array_keys( array_filter( is_array( $value ) ? $value : array(), static fn( $v ) => 'true' === $v || true === $v ) ),
		static fn( $k ) => '' !== (string) $k
	) );
}

/** Categoría pública del tour: la primera de nivel superior que no sea interna. */
function lauke_tour_public_category( int $id ): ?WP_Term {
	foreach ( get_the_terms( $id, 'product_cat' ) ?: array() as $term ) {
		if ( 0 === (int) $term->parent && ! in_array( $term->slug, LAUKE_INTERNAL_PRODUCT_CATS, true ) ) {
			return $term;
		}
	}
	return null;
}

/**
 * Ubicación (decisión 9): términos más específicos de `ubicaciones`; "Mendoza centro y alrededores"
 * se ignora si hay otra zona; solo raíz → la raíz; sin términos → ''.
 */
function lauke_tour_location( int $id ): string {
	$terms = get_the_terms( $id, 'ubicaciones' );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return '';
	}
	$parents = array_map( static fn( $t ) => (int) $t->parent, $terms );
	$leaves  = array_values( array_filter( $terms, static fn( $t ) => ! in_array( (int) $t->term_id, $parents, true ) ) );
	if ( count( $leaves ) > 1 ) {
		$zones  = array_values( array_filter( $leaves, static fn( $t ) => 'mendoza-centro-alrededores' !== $t->slug ) );
		$leaves = $zones ?: $leaves;
	}
	return implode( ' · ', array_map( static fn( $t ) => $t->name, $leaves ) );
}

/** "Privado" / "Grupal" traducibles (la meta guarda el valor en español); otro valor, tal cual. */
function lauke_tour_type_label( string $value ): string {
	$value = trim( $value );
	return array(
		'Privado' => __( 'Privado', 'lauke-tours' ),
		'Grupal'  => __( 'Grupal', 'lauke-tours' ),
	)[ $value ] ?? $value;
}

/**
 * @return array{id:int,title:string,url:string,image_id:int,images:int[],images_total:int,category:string,badge:string,location:string,duration:string,type:string,price:string,price_label:string}|null
 */
function lauke_get_tour_card( $product ): ?array {
	$product = $product instanceof WC_Product ? $product : wc_get_product( $product );
	if ( ! $product || 'publish' !== $product->get_status() ) {
		return null;
	}
	$id       = $product->get_id();
	$category = lauke_tour_public_category( $id );
	$tag      = trim( (string) get_post_meta( $id, 'tag', true ) );

	// Precio "desde": get_price_html() ya da el costo por persona en YITH Booking
	// (block_cost), mientras que _price es el total por la cantidad mínima de personas.
	// Sin el texto oculto para lectores de pantalla que Woo agrega a los rangos ("Rango de precios: desde…"): al
	// pasar a texto plano quedaba visible pegado al precio (gift cards).
	$price = trim( html_entity_decode( wp_strip_all_tags( preg_replace( '#<span class="screen-reader-text">.*?</span>#s', '', $product->get_price_html() ) ) ) );
	if ( '' === trim( preg_replace( '/[^1-9]/', '', $price ) ) ) {
		$price = ''; // "$ 0" (YITH sin costo cargado) = "Consultar precio", como la web actual.
	}

	$images = lauke_tour_images( $product );

	return array(
		'id'          => $id,
		'title'       => html_entity_decode( $product->get_name() ),
		'url'         => get_permalink( $id ),
		'image_id'    => (int) $product->get_image_id(),
		// Fotos deslizables en la tarjeta (revisión cliente #1, H17): hasta 4 y el total para "Ver las N fotos".
		'images'       => array_slice( $images, 0, 4 ),
		'images_total' => count( $images ),
		'category'    => $category ? $category->name : '',
		// Etiqueta sobre la foto (decisión catálogo 2): temporada (`tag`) si está cargada; si no, la categoría.
		'badge'       => '' !== $tag ? $tag : ( $category ? $category->name : '' ),
		'location'    => lauke_tour_location( $id ),
		'duration'    => (string) get_post_meta( $id, 'duracion', true ),
		// Privado / Grupal junto a la duración (revisión cliente #1, H18). Meta `tipo-de-tour`: cargada en 97 de 119 tours.
		'type'        => lauke_tour_type_label( (string) get_post_meta( $id, 'tipo-de-tour', true ) ),
		'price'       => $price,
		// Tarjetas: solo "Desde" (revisión cliente #1, H16). La ficha conserva "Desde · por persona" (tour-detail.php).
		'price_label' => '' !== $price ? __( 'Desde', 'lauke-tours' ) : __( 'Armemos tu experiencia', 'lauke-tours' ),
	);
}
