<?php
/**
 * Adaptador del catálogo de tours (handoff §7.2 · Figma "Catálogo 02"; CONTENT-MODEL › Decisiones › Catálogo).
 * Rutas: /todos/ (página), /categoria/{slug}/ (product_cat), /ubicaciones/{slug}/ (ubicaciones).
 * Filtros por GET (q, categoria, zona, orden, pagina): server-side, se conservan al volver de una ficha.
 */

defined( 'ABSPATH' ) || exit;

const LAUKE_CATALOG_PER_PAGE = 12;

/** Categorías públicas de primer nivel (las que hoy lista /todos/). */
function lauke_catalog_top_categories(): array {
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => true ) );
	return is_wp_error( $terms ) ? array() : array_values( array_filter( $terms, static fn( $t ) => ! in_array( $t->slug, LAUKE_INTERNAL_PRODUCT_CATS, true ) ) );
}

/** Opciones del select "Categoría": públicas + sus hijas (indentadas). */
function lauke_catalog_category_options(): array {
	$options = array();
	foreach ( lauke_catalog_top_categories() as $top ) {
		$options[ $top->slug ] = $top->name;
		foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'parent' => $top->term_id, 'hide_empty' => true ) ) as $child ) {
			$options[ $child->slug ] = '— ' . $child->name;
		}
	}
	return $options;
}

/** Opciones del select "Zona": zonas de `ubicaciones` (hijas de la raíz) con tours. */
function lauke_catalog_zone_options(): array {
	$options = array();
	foreach ( get_terms( array( 'taxonomy' => 'ubicaciones', 'hide_empty' => true, 'orderby' => 'name' ) ) as $t ) {
		if ( (int) $t->parent ) {
			$options[ $t->slug ] = $t->name;
		}
	}
	return $options;
}

/** Etiquetas de tours con tours publicados (pestañas del home, filtro `?etiqueta=` del catálogo). */
function lauke_catalog_tag_options(): array {
	$options = array();
	foreach ( get_terms( array( 'taxonomy' => 'product_tag', 'hide_empty' => true ) ) as $t ) {
		$options[ $t->slug ] = $t->name;
	}
	return $options;
}

/**
 * Navegación por etiquetas del catálogo (revisión del cliente #1, H15): reemplaza al buscador con categoría y zona,
 * al estilo Viator / GetYourGuide. Atajos que siempre tienen resultados: solo etiquetas con tours publicados.
 */
/** Ícono de cada etiqueta (catálogo y hoja de opciones del home); las que cargue el cliente: 'spark'. */
function lauke_tag_icons(): array {
	return array(
		'bodegas-y-vinos' => 'wine',
		'montana'         => 'mountain',
		'rafting'         => 'rafting',
		'bicicleta'       => 'bike',
		'trekking'        => 'hiking',
		'cabalgatas'      => 'horse',
		'nieve'           => 'snow',
		'termas-y-relax'  => 'spa',
		'en-familia'      => 'users',
	);
}

function lauke_catalog_tag_nav( string $current, string $base = '', ?array $available = null, array $keep = array() ): array {
	// En un archivo (San Rafael, una categoría…) las etiquetas filtran DENTRO de ese archivo y solo se ofrecen las que
	// tienen tours ahí; "Todas" vuelve al archivo completo (pedido 2026-11-02: filtrar en San Rafael llevaba a /todos/).
	$icons = lauke_tag_icons();
	$all   = $base ?: home_url( '/todos/' );
	$tags  = lauke_catalog_tag_options();
	if ( null !== $available ) {
		$tags = array_intersect_key( $tags, array_flip( $available ) );
	}
	$all   = add_query_arg( $keep, $all ); // conserva la zona elegida en una categoría (?zona=)
	$items = array( array( 'label' => __( 'Todas', 'lauke-tours' ), 'url' => $all, 'icon' => 'spark', 'current' => '' === $current ) );
	// Mismo orden que las pestañas del home; las etiquetas nuevas que cargue el cliente, al final.
	foreach ( array_merge( array_intersect_key( $icons, $tags ), array_diff_key( $tags, $icons ) ) as $slug => $unused ) {
		$items[] = array(
			'label'   => $tags[ $slug ],
			'url'     => add_query_arg( 'etiqueta', $slug, $all ),
			'icon'    => $icons[ $slug ] ?? 'spark',
			'current' => $slug === $current,
		);
	}
	return $items;
}

/**
 * Navegación por zona (pedido 2026-11-02): junto a las experiencias, solo zonas con tours para la experiencia elegida
 * y con la cantidad. En /todos/ y en las páginas de zona, cada zona lleva a su página (/ubicaciones/{zona}/) y "Todas"
 * a /todos/, conservando la experiencia; en una categoría, filtra dentro de ella (?zona=). Con una sola zona posible
 * (p. ej. la categoría Malargüe) no se muestra: elegirla no cambia nada.
 * @return array<int,array{label:string,url:string,icon:string,current:bool,count:int}>
 */
function lauke_catalog_zone_nav( ?WP_Term $context, array $p, array $counts ): array {
	$current = $p['zona'] ?: ( $context && 'ubicaciones' === $context->taxonomy && $context->parent ? $context->slug : '' );
	$in_cat  = $context && 'product_cat' === $context->taxonomy;
	$keep    = array_filter( array( 'etiqueta' => $p['etiqueta'] ) );
	if ( count( $counts ) < 2 && '' === $current ) {
		return array();
	}
	$items = array( array(
		'label'   => __( 'Todas las zonas', 'lauke-tours' ),
		'url'     => add_query_arg( $keep, $in_cat ? get_term_link( $context ) : home_url( '/todos/' ) ),
		'icon'    => '',
		'current' => '' === $current,
		'count'   => 0,
	) );
	foreach ( lauke_catalog_zone_options() as $slug => $name ) {
		if ( ! isset( $counts[ $slug ] ) ) {
			continue;
		}
		$term    = get_term_by( 'slug', $slug, 'ubicaciones' );
		$items[] = array(
			'label'   => $name,
			'url'     => $in_cat ? add_query_arg( $keep + array( 'zona' => $slug ), get_term_link( $context ) ) : add_query_arg( $keep, get_term_link( $term ) ),
			'icon'    => '',
			'current' => $slug === $current,
			'count'   => $counts[ $slug ],
		);
	}
	return $items;
}

/**
 * Precio por persona numérico de cada tour (lo que muestra la tarjeta), para ordenar por precio.
 * Calcularlo implica a YITH (~1s para todos): índice en transient, se rehace cada hora o al guardar un producto.
 */
function lauke_catalog_price_index(): array {
	$index = get_transient( 'lauke_tour_price_index' );
	if ( is_array( $index ) ) {
		return $index;
	}
	$index = array();
	foreach ( get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) {
		$product = wc_get_product( $id );
		$text    = $product ? html_entity_decode( wp_strip_all_tags( $product->get_price_html() ) ) : '';
		$digits  = preg_replace( '/\D/', '', preg_replace( '/[.,]\d{1,2}$/', '', trim( $text ) ) );
		$index[ $id ] = '' !== $digits && (int) $digits > 0 ? (int) $digits : null; // 0 = consultar.
	}
	set_transient( 'lauke_tour_price_index', $index, HOUR_IN_SECONDS );
	return $index;
}
add_action( 'save_post_product', static fn() => delete_transient( 'lauke_tour_price_index' ) );

/**
 * Orden "Recomendados" (pedido de Kevin, 2026-11-18; también en el home, 2026-11-19): primero los que el equipo elige
 * ("Orden" del tour: 1, 2, 3…; 0 = automático), después el resto en el orden en que llegan (más nuevo primero en el
 * catálogo; destacados y más vendidos en el home) y "Consultar precio" al final.
 */
function lauke_sort_recommended( array $ids ): array {
	global $wpdb;
	$ids = array_values( array_unique( array_map( 'intval', $ids ) ) );
	if ( ! $ids ) {
		return array();
	}
	$prices = lauke_catalog_price_index();
	$manual = array_map( 'intval', wp_list_pluck( $wpdb->get_results( "SELECT ID, menu_order FROM {$wpdb->posts} WHERE ID IN (" . implode( ',', $ids ) . ')', OBJECT_K ), 'menu_order' ) ); // phpcs:ignore WordPress.DB
	$rank   = array_flip( $ids );
	usort( $ids, static function ( $a, $b ) use ( $prices, $manual, $rank ) {
		$ma = $manual[ $a ] ?? 0;
		$mb = $manual[ $b ] ?? 0;
		$ga = $ma > 0 ? 0 : ( null === ( $prices[ $a ] ?? null ) ? 2 : 1 );
		$gb = $mb > 0 ? 0 : ( null === ( $prices[ $b ] ?? null ) ? 2 : 1 );
		return array( $ga, 0 === $ga ? $ma : 0, $rank[ $a ] ) <=> array( $gb, 0 === $gb ? $mb : 0, $rank[ $b ] );
	} );
	return $ids;
}

/** Lee y valida los filtros del request. */
function lauke_catalog_params(): array {
	$get   = static fn( string $k ) => isset( $_GET[ $k ] ) ? sanitize_text_field( wp_unslash( $_GET[ $k ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- filtros públicos de lectura.
	$cats  = lauke_catalog_category_options();
	$zones = lauke_catalog_zone_options();
	$tags  = lauke_catalog_tag_options();
	$sort  = $get( 'orden' );
	return array(
		'q'         => mb_substr( $get( 'q' ), 0, 80 ),
		'categoria' => isset( $cats[ $get( 'categoria' ) ] ) ? $get( 'categoria' ) : '',
		'zona'      => isset( $zones[ $get( 'zona' ) ] ) ? $get( 'zona' ) : '',
		'etiqueta'  => isset( $tags[ $get( 'etiqueta' ) ] ) ? $get( 'etiqueta' ) : '',
		'orden'     => in_array( $sort, array( 'precio', 'nombre' ), true ) ? $sort : 'recomendados',
		'pagina'    => max( 1, absint( $get( 'pagina' ) ) ),
	);
}

/** Campo de una categoría con herencia del padre (las subcategorías de Aventura usaban la plantilla del padre). */
function lauke_catalog_term_field( ?WP_Term $term, string $key, bool $inherit = false ) {
	if ( ! $term ) {
		return '';
	}
	$value = get_term_meta( $term->term_id, $key, true );
	if ( ( '' === $value || array() === $value ) && $inherit && $term->parent ) {
		$value = get_term_meta( $term->parent, $key, true );
	}
	return $value;
}

/**
 * Datos del catálogo.
 *
 * @param WP_Term|null $context Término del archivo actual (product_cat o ubicaciones) o null para /todos/.
 */
function lauke_get_catalog( ?WP_Term $context = null ): array {
	$p        = lauke_catalog_params();
	$all_url  = home_url( '/todos/' );
	$base_url = $context ? get_term_link( $context ) : $all_url;

	// Categoría de contenido: la del archivo; en /ubicaciones/{slug}/, la product_cat de igual slug
	// (San Rafael y Malargüe compartían plantilla entre ambas taxonomías).
	$content_term = null;
	if ( $context && 'product_cat' === $context->taxonomy ) {
		$content_term = $context;
	} elseif ( $context && 'ubicaciones' === $context->taxonomy ) {
		$content_term = get_term_by( 'slug', $context->slug, 'product_cat' ) ?: null;
	}

	// Consulta.
	$tax = array( 'relation' => 'AND' );
	if ( $p['categoria'] ) {
		$tax[] = array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => $p['categoria'] );
	} elseif ( $context && 'product_cat' === $context->taxonomy ) {
		$tax[] = array( 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => $context->term_id );
	} else {
		$tax[] = array( 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => wp_list_pluck( lauke_catalog_top_categories(), 'term_id' ) );
	}
	if ( $p['zona'] ) {
		$tax['zone'] = array( 'taxonomy' => 'ubicaciones', 'field' => 'slug', 'terms' => $p['zona'] );
	} elseif ( $context && 'ubicaciones' === $context->taxonomy ) {
		$tax['zone'] = array( 'taxonomy' => 'ubicaciones', 'field' => 'term_id', 'terms' => $context->term_id );
	}
	if ( $p['etiqueta'] ) {
		$tax['tag'] = array( 'taxonomy' => 'product_tag', 'field' => 'slug', 'terms' => $p['etiqueta'] );
	}
	$tax[] = array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => array( 'descuento-especial' ), 'operator' => 'NOT IN' );
	$tax[] = array( 'taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => array( 'exclude-from-catalog' ), 'operator' => 'NOT IN' );

	$query = array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'tax_query'      => $tax, // phpcs:ignore WordPress.DB.SlowDBQuery
		'orderby'        => 'nombre' === $p['orden'] ? 'title' : 'date',
		'order'          => 'nombre' === $p['orden'] ? 'ASC' : 'DESC',
		'no_found_rows'  => true,
	);
	if ( '' !== $p['q'] ) {
		$query['s'] = $p['q'];
	}
	$ids = get_posts( $query );

	// Opciones que siempre tienen resultados (el cliente no quiere listas vacías): las etiquetas presentes con la zona
	// actual, y las zonas presentes con la etiqueta actual (pedido 2026-11-02: filtro de zona sin resultados vacíos).
	$ids_without = static function ( string $key ) use ( $tax, $query, $ids ): array {
		if ( ! isset( $tax[ $key ] ) ) {
			return $ids;
		}
		unset( $tax[ $key ] );
		return get_posts( array_merge( $query, array( 'tax_query' => $tax ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	};
	$tag_ids      = $ids_without( 'tag' );
	$context_tags = $tag_ids ? wp_get_object_terms( $tag_ids, 'product_tag', array( 'fields' => 'slugs' ) ) : array();
	$zone_counts  = array();
	$zone_ids     = $ids_without( 'zone' );
	foreach ( $zone_ids ? wp_get_object_terms( $zone_ids, 'ubicaciones', array( 'fields' => 'all_with_object_id' ) ) : array() as $t ) {
		if ( (int) $t->parent ) { // solo zonas (la raíz "Mendoza" = todas)
			$zone_counts[ $t->slug ] = ( $zone_counts[ $t->slug ] ?? 0 ) + 1;
		}
	}

	if ( 'precio' === $p['orden'] ) {
		$prices = lauke_catalog_price_index();
		usort( $ids, static function ( $a, $b ) use ( $prices ) {
			$pa = $prices[ $a ] ?? null;
			$pb = $prices[ $b ] ?? null;
			if ( null === $pa || null === $pb ) {
				return null === $pa ? ( null === $pb ? 0 : 1 ) : -1; // "Consultar precio" al final.
			}
			return $pa <=> $pb;
		} );
	} elseif ( 'recomendados' === $p['orden'] ) {
		$ids = lauke_sort_recommended( $ids );
	}

	$total = count( $ids );
	$pages = max( 1, (int) ceil( $total / LAUKE_CATALOG_PER_PAGE ) );
	$page  = min( $p['pagina'], $pages );
	$page_ids = array_slice( $ids, ( $page - 1 ) * LAUKE_CATALOG_PER_PAGE, LAUKE_CATALOG_PER_PAGE );
	_prime_post_caches( $page_ids, true, true ); // tours, términos y meta de la página juntos (rendimiento)
	$cards = array_values( array_filter( array_map( 'lauke_get_tour_card', $page_ids ) ) );

	// Encabezado.
	if ( $content_term ) {
		$title = lauke_catalog_term_field( $content_term, 'titulo' ) ?: $context->name;
		$lead  = (string) lauke_catalog_term_field( $content_term, 'bajada' );
	} elseif ( $context ) {
		$title = $context->name;
		$lead  = '';
	} elseif ( $p['etiqueta'] ) {
		// Desde las pestañas del home ("Ver todos" o sin JS): el nombre de la etiqueta como título.
		$title = lauke_catalog_tag_options()[ $p['etiqueta'] ];
		$lead  = sprintf( /* translators: %s: destino */ __( 'Encontrá tu próxima experiencia. Elegí cómo querés vivir %s.', 'lauke-tours' ), lauke_destino() );
	} else {
		// Decisión 2026-10-06: H1 actual (SEO) y la frase del diseño como bajada.
		$title = sprintf( /* translators: %s: destino */ __( 'Tours en %s', 'lauke-tours' ), lauke_destino() );
		$lead  = sprintf( /* translators: %s: destino */ __( 'Encontrá tu próxima experiencia. Elegí cómo querés vivir %s.', 'lauke-tours' ), lauke_destino() );
	}

	$crumbs = array( array( 'label' => __( 'Inicio', 'lauke-tours' ), 'url' => home_url( '/' ) ) );
	if ( $context ) {
		$crumbs[] = array( 'label' => __( 'Tours', 'lauke-tours' ), 'url' => $all_url );
		foreach ( array_reverse( get_ancestors( $context->term_id, $context->taxonomy, 'taxonomy' ) ) as $ancestor ) {
			$a        = get_term( $ancestor, $context->taxonomy );
			$crumbs[] = array( 'label' => $a->name, 'url' => get_term_link( $a ) );
		}
		$crumbs[] = array( 'label' => $context->name, 'url' => '' );
	} else {
		$crumbs[] = array( 'label' => __( 'Tours', 'lauke-tours' ), 'url' => '' );
	}

	// URL de cada página conservando los filtros.
	$filters  = array_filter( array( 'q' => $p['q'], 'categoria' => $p['categoria'], 'zona' => $p['zona'], 'etiqueta' => $p['etiqueta'], 'orden' => 'recomendados' === $p['orden'] ? '' : $p['orden'] ) );
	$page_url = static fn( int $n ) => add_query_arg( $filters + ( $n > 1 ? array( 'pagina' => $n ) : array() ), $base_url );

	// "Viví {destino} a tu manera" (pie del catálogo): tarjetas de site-config.php › catalogo_explorar. Cada una lleva a
	// una URL del sitio o a una categoría; la foto, de `imagenes` o de la categoría.
	$cat_img = static function ( string $slug ): int {
		$t = get_term_by( 'slug', $slug, 'product_cat' );
		return $t ? (int) get_term_meta( $t->term_id, 'imagen', true ) : 0;
	};
	$explore = array();
	foreach ( (array) lauke_site( 'catalogo_explorar', array() ) as $item ) {
		$cat = ! empty( $item['categoria'] ) ? get_term_by( 'slug', $item['categoria'], 'product_cat' ) : null;
		if ( ! empty( $item['categoria'] ) && ! $cat ) {
			continue;
		}
		$explore[] = array(
			'title'    => $item['titulo'],
			'url'      => $cat ? get_term_link( $cat ) : home_url( $item['url'] ?? '/' ),
			'image_id' => ! empty( $item['imagen'] ) ? lauke_site_image( $item['imagen'] ) : ( $cat ? $cat_img( $item['categoria'] ) : 0 ),
		);
	}
	$explore = apply_filters( 'lauke_catalog_explore', $explore );

	// Accesos directos a subcategorías (auditoría SEO de Mendoza: enlaces HTML a cada subcategoría, no solo filtros).
	// site-config.php › subcategorias: 'reemplazar' = las tarjetas reemplazan el bloque de arriba (+ su primera tarjeta);
	// 'aparte' = bloque propio "Explorá por actividad".
	$subcat_card = static function ( string $slug, string $title = '' ) use ( $cat_img ): ?array {
		$t = get_term_by( 'slug', $slug, 'product_cat' );
		if ( ! $t || ! $t->count ) {
			return null;
		}
		$image_id = $cat_img( $slug );
		if ( ! $image_id ) { // sin imagen propia: la del tour más vendido de la subcategoría que tenga foto
			// get_posts y no wc_get_products: este último deja afuera los tours de reserva de YITH (tipo de producto propio).
			$ids = get_posts( array(
				'post_type'   => 'product',
				'numberposts' => 10,
				'fields'      => 'ids',
				'meta_key'    => 'total_sales', // phpcs:ignore WordPress.DB.SlowDBQuery -- 10 tours, una vez por página
				'orderby'     => 'meta_value_num',
				'tax_query'   => array( array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => $slug ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			) );
			foreach ( $ids as $id ) {
				$image_id = (int) get_post_thumbnail_id( $id );
				if ( $image_id ) {
					break;
				}
			}
		}
		return array( 'title' => $title ?: $t->name, 'url' => get_term_link( $t ), 'image_id' => $image_id );
	};
	$activities = array();
	$subcats    = $content_term && ! is_tax( 'ubicaciones' ) ? ( lauke_site( 'subcategorias', array() )[ $content_term->slug ] ?? null ) : null;
	if ( $subcats ) {
		$cards = array_values( array_filter( array_map( $subcat_card, array_keys( $subcats['hijos'] ), array_values( $subcats['hijos'] ) ) ) );
		if ( 'aparte' === ( $subcats['modo'] ?? '' ) ) {
			$activities = $cards;
		} else {
			$explore = array_values( array_filter( array_merge( $cards, array( $explore[0] ?? null ) ) ) );
		}
	}

	$faqs = array();
	foreach ( (array) lauke_catalog_term_field( $content_term, 'preguntas', true ) as $row ) {
		if ( is_array( $row ) && '' !== trim( (string) ( $row['pregunta'] ?? '' ) ) ) {
			$faqs[] = array( 'question' => trim( $row['pregunta'] ), 'answer' => (string) ( $row['respuesta'] ?? '' ) );
		}
	}

	return array(
		'breadcrumb' => $crumbs,
		'eyebrow'    => sprintf( /* translators: %s: destino */ __( 'Descubrí %s', 'lauke-tours' ), lauke_destino() ),
		'title'      => $title,
		'lead'       => $lead,
		'tags'       => lauke_catalog_tag_nav( $p['etiqueta'], $context ? $base_url : '', $context_tags, array_filter( array( 'zona' => $p['zona'] ) ) ),
		'zones'      => lauke_catalog_zone_nav( $context, $p, $zone_counts ),
		// Ordenar (2026-11-04): enlaces con los filtros actuales, para el mismo desplegable que Zona (antes, un select nativo).
		'sort'       => array_map( static fn( $key, $label ) => array(
			'label'   => $label,
			'url'     => add_query_arg( array_filter( array( 'q' => $p['q'], 'categoria' => $p['categoria'], 'zona' => $p['zona'], 'etiqueta' => $p['etiqueta'], 'orden' => 'recomendados' === $key ? '' : $key ) ), $base_url ),
			'current' => $key === $p['orden'],
		), array( 'recomendados', 'precio', 'nombre' ), array( __( 'Recomendados', 'lauke-tours' ), __( 'Menor precio', 'lauke-tours' ), __( 'Nombre', 'lauke-tours' ) ) ),
		'filters'    => array(
			'action'     => $all_url,
			'values'     => $p + array( 'categoria_default' => ( $context && 'product_cat' === $context->taxonomy ) ? $context->slug : '', 'zona_default' => ( $context && 'ubicaciones' === $context->taxonomy ) ? $context->slug : '' ),
			'categories' => lauke_catalog_category_options(),
			'zones'      => lauke_catalog_zone_options(),
			'clear_url'  => $base_url,
			'active'     => (bool) ( $p['q'] || $p['categoria'] || $p['zona'] || 'recomendados' !== $p['orden'] ),
		),
		'total'      => $total,
		'cards'      => $cards,
		'pagination' => array( 'current' => $page, 'pages' => $pages, 'url' => $page_url ),
		'all_url'    => $all_url,
		'seo'        => array(
			'title'   => $content_term ? ( lauke_catalog_term_field( $content_term, 'titulo' ) ?: $content_term->name ) : '',
			'content' => (string) lauke_catalog_term_field( $content_term, 'contenido', true ),
			'faqs'    => $faqs,
		),
		'explore'    => $explore,
		'activities' => $activities,
	);
}

/**
 * Ruta pedida relativa al sitio: sin la carpeta base cuando WordPress no está en la raíz del dominio (por ejemplo un
 * ensayo en una subcarpeta). En la raíz queda igual.
 */
function lauke_site_relative( string $path ): string {
	$base = rtrim( (string) wp_parse_url( (string) get_option( 'home' ), PHP_URL_PATH ), '/' );
	return '' !== $base && 0 === strpos( $path, $base . '/' ) ? substr( $path, strlen( $base ) ) : $path;
}

/**
 * Categorías renombradas (site-config.php › categorias_renombradas, slug viejo => slug nuevo): la URL vieja redirige con
 * 301, con prefijo de idioma, paginación y parámetros. Antes que WordPress resuelva la consulta (si no, sería un 404).
 * En Mendoza: grupales => clasicos.
 */
add_action( 'parse_request', static function () {
	$renames = (array) lauke_site( 'categorias_renombradas', array() );
	if ( ! $renames || is_admin() ) {
		return;
	}
	$uri  = lauke_site_relative( (string) ( $_SERVER['REQUEST_URI'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$olds = implode( '|', array_map( static fn( $o ) => preg_quote( (string) $o, '#' ), array_keys( $renames ) ) );
	if ( ! preg_match( '#^(/(?:en|pt))?/categoria/(' . $olds . ')(/.*)?$#', (string) strtok( $uri, '?' ), $m ) ) {
		return;
	}
	$query = (string) wp_parse_url( $uri, PHP_URL_QUERY );
	wp_safe_redirect( home_url( '/categoria/' . $renames[ $m[2] ] . ( ( $m[3] ?? '' ) ?: '/' ) . ( $query ? '?' . $query : '' ) ), 301 );
	exit; // home_url() ya lleva el prefijo del idioma (TranslatePress).
}, 0 );

/**
 * Subcategorías con la URL "plana" (/categoria/vinos-maipu/ en vez de /categoria/vinos/vinos-maipu/): WordPress las
 * muestra igual, duplicadas. Durante años una redirección mandaba la jerárquica a la plana, así que Google conoce las
 * planas; ahora la canónica y el sitemap son la jerárquica (revisión SEO 2026-11-03) → 301 a ella.
 */
add_action( 'template_redirect', static function () {
	if ( is_admin() || ! is_tax( 'product_cat' ) ) {
		return;
	}
	$term = get_queried_object();
	$path = lauke_site_relative( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( ! $term->parent || ! preg_match( '#^(?:/(?:en|pt))?/categoria/' . preg_quote( $term->slug, '#' ) . '/?$#', $path ) ) {
		return;
	}
	$query = (string) wp_parse_url( (string) $_SERVER['REQUEST_URI'], PHP_URL_QUERY ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$link  = lauke_site_relative( (string) wp_parse_url( get_term_link( $term ), PHP_URL_PATH ) );
	$link  = preg_replace( '#^/(?:en|pt)(?=/)#', '', $link ); // home_url() agrega el idioma
	wp_safe_redirect( home_url( $link ) . ( $query ? '?' . $query : '' ), 301 );
	exit;
}, 1 );

/**
 * Búsqueda nativa de WordPress (`/?s=…`, también `/search/…/`): el theme no tiene página de resultados generales
 * (salía "Archivos" con una lista mezclada). Se lleva al buscador del catálogo, que es lo que se busca en el sitio.
 * Las búsquedas del catálogo y del blog usan `?q=` y no pasan por acá.
 */
add_action( 'template_redirect', function () {
	if ( ! is_search() || is_admin() || is_feed() ) {
		return;
	}
	wp_safe_redirect( add_query_arg( 'q', rawurlencode( mb_substr( get_search_query( false ), 0, 80 ) ), home_url( '/todos/' ) ), 301 );
	exit;
} );
