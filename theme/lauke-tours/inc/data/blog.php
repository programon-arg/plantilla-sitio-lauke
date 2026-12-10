<?php
/**
 * Adaptador Blog (CPT `blog`, taxonomía `categoria-del-blog`) → tarjeta, listado (/blog/,
 * /categoria-del-blog/{slug}/; Figma "Blog Index") y nota (Figma "Blog post").
 * Decisiones 2026-10-07 (CONTENT-MODEL › Blog): buscador + categoría (sin Zona: no hay dato), antetítulo =
 * categoría real o "Inspiración", sin newsletter por ahora, H1 actual del listado.
 */

defined( 'ABSPATH' ) || exit;

const LAUKE_BLOG_PER_PAGE = 15; // Figma: 5 filas de 3.

/** Primera categoría de la nota, o null (3 notas no tienen). */
function lauke_blog_category( int $id ): ?WP_Term {
	$terms = get_the_terms( $id, 'categoria-del-blog' );
	return $terms && ! is_wp_error( $terms ) ? $terms[0] : null;
}

/**
 * Bajada de la nota: `resumen-del-blog` si está cargado (hoy vacío en las 15); si no, el comienzo del
 * contenido (como en "Blogs relacionados" de Figma).
 */
function lauke_blog_excerpt( WP_Post $post, int $words = 18 ): string {
	$summary = lauke_plain( get_post_meta( $post->ID, 'resumen-del-blog', true ) );
	if ( '' !== $summary ) {
		return $summary;
	}
	return wp_trim_words( wp_strip_all_tags( strip_shortcodes( excerpt_remove_blocks( $post->post_content ) ) ), $words, '…' );
}

/** "lunes 01 Abr 2024" (formato de la web actual y de Figma). */
function lauke_blog_date( WP_Post $post ): array {
	return array(
		'iso'   => get_the_date( 'Y-m-d', $post ),
		'label' => get_the_date( 'l d M Y', $post ),
	);
}

/** @return array{id:int,title:string,url:string,image_id:int,category:string,excerpt:string,date:array}|null */
function lauke_get_blog_card( $post ): ?array {
	$post = get_post( $post );
	if ( ! $post || 'blog' !== $post->post_type || 'publish' !== $post->post_status ) {
		return null;
	}
	$cat = lauke_blog_category( $post->ID );
	return array(
		'id'       => $post->ID,
		'title'    => html_entity_decode( get_the_title( $post ) ),
		'url'      => get_permalink( $post ),
		'image_id' => (int) get_post_thumbnail_id( $post ),
		'category' => $cat ? $cat->name : __( 'Inspiración', 'lauke-tours' ),
		'excerpt'  => lauke_blog_excerpt( $post ),
		'date'     => lauke_blog_date( $post ),
	);
}

/** Valores del buscador del listado (GET `q`, `categoria`). */
function lauke_blog_filters(): array {
	// phpcs:disable WordPress.Security.NonceVerification -- filtros de navegación
	$q   = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
	$cat = isset( $_GET['categoria'] ) ? sanitize_title( wp_unslash( $_GET['categoria'] ) ) : '';
	// phpcs:enable
	if ( '' === $cat && is_tax( 'categoria-del-blog' ) ) {
		$cat = get_queried_object()->slug;
	}
	return array( 'q' => $q, 'categoria' => $cat );
}

/** Notas del carrusel de la portada del blog (revisión del cliente #1, B1): las 4 más recientes. */
function lauke_blog_featured_ids(): array {
	static $ids = null;
	if ( null === $ids ) {
		$ids = get_posts( array( 'post_type' => 'blog', 'post_status' => 'publish', 'numberposts' => 4, 'fields' => 'ids', 'orderby' => 'date', 'order' => 'DESC' ) );
	}
	return array_map( 'intval', $ids );
}

/** ¿Portada del blog sin filtros? (ahí va el carrusel y esas notas no se repiten en la grilla). */
function lauke_blog_is_front(): bool {
	$f = lauke_blog_filters();
	return is_post_type_archive( 'blog' ) && ! is_tax() && '' === $f['q'] && '' === $f['categoria'];
}

/**
 * Consulta principal del listado: 15 por página, más nuevas primero, y los filtros del buscador.
 * Se aplica a la consulta principal para que la paginación (/blog/page/2/) y los 404 sean los de WordPress.
 */
add_action( 'pre_get_posts', function ( WP_Query $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! ( $query->is_post_type_archive( 'blog' ) || $query->is_tax( 'categoria-del-blog' ) ) ) {
		return;
	}
	$query->set( 'posts_per_page', LAUKE_BLOG_PER_PAGE );
	$query->set( 'orderby', 'date' );
	$query->set( 'order', 'DESC' );
	$f = lauke_blog_filters();
	if ( '' !== $f['q'] ) {
		$query->set( 's', $f['q'] );
	}
	if ( $query->is_post_type_archive( 'blog' ) && '' === $f['q'] && '' === $f['categoria'] ) {
		$query->set( 'post__not_in', lauke_blog_featured_ids() ); // ya están en el carrusel de arriba (B1)
	}
	if ( '' !== $f['categoria'] && $query->is_post_type_archive( 'blog' ) && term_exists( $f['categoria'], 'categoria-del-blog' ) ) {
		$query->set( 'tax_query', array( array( 'taxonomy' => 'categoria-del-blog', 'field' => 'slug', 'terms' => $f['categoria'] ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}
} );

/** Solo categoría (sin texto) → URL de la categoría (/categoria-del-blog/{slug}/), que es la indexable. */
add_action( 'template_redirect', function () {
	if ( ! is_post_type_archive( 'blog' ) ) {
		return;
	}
	$f = lauke_blog_filters();
	if ( '' === $f['q'] && '' !== $f['categoria'] ) {
		$term = get_term_by( 'slug', $f['categoria'], 'categoria-del-blog' );
		if ( $term ) {
			wp_safe_redirect( get_term_link( $term ) );
			exit;
		}
	}
} );

/** /blog/ y /categoria-del-blog/{slug}/. */
function lauke_get_blog_archive(): array {
	global $wp_query;
	$term    = is_tax( 'categoria-del-blog' ) ? get_queried_object() : null;
	$f       = lauke_blog_filters();
	$all_url = get_post_type_archive_link( 'blog' );

	$crumbs = array( array( 'label' => __( 'Inicio', 'lauke-tours' ), 'url' => home_url( '/' ) ) );
	$crumbs[] = array( 'label' => __( 'Blog', 'lauke-tours' ), 'url' => $term ? $all_url : '' );
	if ( $term ) {
		$crumbs[] = array( 'label' => $term->name, 'url' => '' );
	}

	// Categorías con notas publicadas (4 de 7 hoy).
	$categories = array();
	foreach ( get_terms( array( 'taxonomy' => 'categoria-del-blog', 'hide_empty' => true, 'orderby' => 'name' ) ) as $t ) {
		$categories[ $t->slug ] = $t->name;
	}

	// Carrusel editorial de la portada (B1): solo en /blog/ sin filtros y en la primera página.
	$featured = lauke_blog_is_front() && max( 1, (int) get_query_var( 'paged' ) ) === 1 ? array_values( array_filter( array_map( 'lauke_get_blog_card', lauke_blog_featured_ids() ) ) ) : array();
	foreach ( $featured as &$card ) {
		$card['excerpt'] = lauke_blog_excerpt( get_post( $card['id'] ), 26 );
	}
	unset( $card );

	$base = $term ? get_term_link( $term ) : $all_url;
	$keep = array_filter( array( 'q' => $f['q'], 'categoria' => $term ? '' : $f['categoria'] ) );

	return array(
		'breadcrumb' => $crumbs,
		'eyebrow'    => sprintf( /* translators: %s: destino */ __( 'Descubrí %s', 'lauke-tours' ), lauke_destino() ),
		// H1 actual (SEO, mismo criterio que /todos/ y bodegas); la frase de Figma va como bajada.
		'title'      => $term ? $term->name : sprintf( /* translators: %s: destino */ __( 'Explorá %s con Lauke', 'lauke-tours' ), lauke_destino() ),
		'lead'       => $term ? wp_strip_all_tags( term_description( $term ) ) : sprintf( /* translators: %s: destino */ __( '%s, para seguir descubriendo.', 'lauke-tours' ), lauke_destino() ),
		'filters'    => array(
			'action'     => $all_url,
			'q'          => $f['q'],
			'categoria'  => $f['categoria'],
			'categories' => $categories,
			'active'     => '' !== $f['q'] || null !== $term || '' !== $f['categoria'],
			'clear_url'  => $all_url,
		),
		'featured'   => $featured,
		'cards'      => array_values( array_filter( array_map( 'lauke_get_blog_card', $wp_query->posts ) ) ),
		'total'      => (int) $wp_query->found_posts + count( $featured ),
		'pagination' => array(
			'current' => max( 1, (int) get_query_var( 'paged' ) ),
			'pages'   => (int) $wp_query->max_num_pages,
			'url'     => static fn( int $n ) => add_query_arg( $keep, $n > 1 ? trailingslashit( $base ) . user_trailingslashit( 'page/' . $n, 'paged' ) : $base ),
			'label'   => __( 'Páginas del blog', 'lauke-tours' ),
		),
	);
}

/** Nota del blog. */
function lauke_get_blog_post( WP_Post $post ): array {
	$cat     = lauke_blog_category( $post->ID );
	$title   = html_entity_decode( get_the_title( $post ) );
	$related = array();
	foreach ( get_posts( array( 'post_type' => 'blog', 'post_status' => 'publish', 'numberposts' => 3, 'exclude' => array( $post->ID ) ) ) as $p ) {
		$related[] = lauke_get_blog_card( $p );
	}

	return array(
		'id'         => $post->ID,
		'title'      => $title,
		'url'        => get_permalink( $post ),
		'breadcrumb' => array(
			array( 'label' => __( 'Inicio', 'lauke-tours' ), 'url' => home_url( '/' ) ),
			array( 'label' => __( 'Blog', 'lauke-tours' ), 'url' => get_post_type_archive_link( 'blog' ) ),
			array( 'label' => $title, 'url' => '' ),
		),
		'eyebrow'    => $cat ? $cat->name : sprintf( /* translators: %s: destino */ __( 'Conocé %s', 'lauke-tours' ), lauke_destino() ),
		'category_url' => $cat ? get_term_link( $cat ) : '',
		'subtitle'   => lauke_plain( get_post_meta( $post->ID, 'subtitulo', true ) ), // vacío hoy; la plantilla Elementor lo mostraba
		'date'       => lauke_blog_date( $post ),
		'image_id'   => (int) get_post_thumbnail_id( $post ),
		// Fotos con enlace al archivo: visor + nombre accesible (lauke_image_links, inc/data/packages.php).
		'content'    => lauke_image_links( (string) apply_filters( 'the_content', $post->post_content ) ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
		// Caja de autor de la plantilla actual (Elementor #6237, widget "author-box").
		'author'     => array(
			'name' => sprintf( 'Lauke %s Tours', lauke_destino() ),
			'bio'  => sprintf( /* translators: %s: destino */ __( 'Desde Lauke desarrollamos experiencias turísticas personalizadas en %s, con un enfoque centrado en la calidad del servicio, la innovación y la atención a los detalles. Nos especializamos en diseñar tours a medida, combinando enoturismo, aventura y paisajes únicos, adaptándonos a las necesidades de cada viajero o empresa.', 'lauke-tours' ), lauke_destino() ),
		),
		// Panel lateral (Figma "Blog post").
		'aside'      => array(
			'eyebrow'  => __( 'Gente de acá', 'lauke-tours' ),
			'title'    => __( 'Te acompañamos.', 'lauke-tours' ),
			'text'     => sprintf( /* translators: %s: destino */ __( 'Descubrí %s con el asesoramiento de quienes la conocemos.', 'lauke-tours' ), lauke_destino() ),
			'tours'    => array( 'label' => __( 'Explorar Tours', 'lauke-tours' ), 'url' => home_url( '/todos/' ) ),
			'whatsapp' => array( 'label' => __( 'Hablar por WhatsApp', 'lauke-tours' ), 'url' => lauke_whatsapp_url() ),
		),
		'related'    => array_values( array_filter( $related ) ),
		// Tiempo de lectura para el encabezado (revisión del cliente #1, B2): ~200 palabras por minuto.
		'reading'    => max( 1, (int) ceil( count( preg_split( '/\s+/u', trim( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ) ), -1, PREG_SPLIT_NO_EMPTY ) ) / 200 ) ),
	);
}

/*
 * Elementos editoriales de las notas (revisión del cliente #1, B5), para usar desde el editor de bloques:
 * - Estilos de bloque "Tip local" (Grupo) y "Cita destacada" (Cita).
 * - Código corto [tour id="123"] o [tour slug="…"]: banner a un tour mencionado en la nota.
 */
add_action( 'init', static function () {
	if ( function_exists( 'register_block_style' ) ) {
		register_block_style( 'core/group', array( 'name' => 'tip-local', 'label' => __( 'Tip local', 'lauke-tours' ) ) );
		register_block_style( 'core/quote', array( 'name' => 'destacada', 'label' => __( 'Cita destacada', 'lauke-tours' ) ) );
	}
	add_shortcode( 'tour', static function ( $atts ): string {
		$atts = shortcode_atts( array( 'id' => 0, 'slug' => '' ), $atts, 'tour' );
		$id   = (int) $atts['id'];
		if ( ! $id && $atts['slug'] ) {
			$post = get_page_by_path( sanitize_title( $atts['slug'] ), OBJECT, 'product' );
			$id   = $post ? $post->ID : 0;
		}
		$card = $id && function_exists( 'lauke_get_tour_card' ) ? lauke_get_tour_card( $id ) : null;
		if ( ! $card ) {
			return '';
		}
		ob_start();
		lauke_primitive( 'tour-banner', $card );
		return (string) ob_get_clean();
	} );
} );
