<?php
/**
 * Adaptador del Home (handoff §7.1; Figma › Home 62:5275). Todas las secciones de Figma salvo la newsletter
 * (sin proveedor definido). Copys de Figma; datos reales de Woo, CPT (promociones, paquetes, hoteles, reseñas) y
 * Ajustes del sitio (opiniones de Google, preguntas frecuentes). Fotos de servicios y destinos: de Figma, en
 * assets/img/home/ (recursos de diseño, viajan con el theme).
 */

defined( 'ABSPATH' ) || exit;

function lauke_get_home_data(): array {
	$g = lauke_get_globals();
	// Texto de fondo del admin (page-content.php): solo los textos; las tarjetas no hacen falta y agotan la memoria.
	$light = ! empty( $GLOBALS['lauke_page_raw'] );

	// Categorías del bloque "¿Qué te gustaría vivir?" (orden de Figma, slugs reales de product_cat).
	$categories = array();
	foreach ( $light ? array() : apply_filters( 'lauke_home_category_slugs', (array) lauke_site( 'home.categorias', array() ) ) as $slug ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		if ( ! $term ) {
			continue;
		}
		$image_id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
		if ( ! $image_id ) {
			// ⚠ La categoría no tiene imagen en Woo: se usa la del primer tour publicado con foto.
			$ids = wc_get_products( array( 'category' => array( $slug ), 'limit' => 1, 'return' => 'ids', 'status' => 'publish' ) );
			if ( ! $ids ) {
				// wc_get_products deja afuera los tours de reserva de YITH (tipo de producto propio): se buscan con get_posts.
				$ids = get_posts( array( 'post_type' => 'product', 'numberposts' => 1, 'fields' => 'ids', 'meta_query' => array( array( 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ) ), 'tax_query' => array( array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => $slug ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			}
			if ( ! $ids ) {
				continue; // sin tours publicados → no se muestra.
			}
			$image_id = (int) get_post_thumbnail_id( $ids[0] );
		}
		$categories[] = array( 'title' => $term->name, 'url' => get_term_link( $term ), 'image_id' => $image_id );
	}
	$transfers = lauke_site( 'home.pagina_traslados' ) ? get_page_by_path( (string) lauke_site( 'home.pagina_traslados' ) ) : null;
	if ( $transfers ) {
		$categories[] = array( 'title' => __( 'Traslados', 'lauke-tours' ), 'url' => get_permalink( $transfers ), 'image_id' => lauke_site_image( 'home_traslados' ) );
	}
	// Tarjeta "Hoteles": lleva al sitio de hoteles de la empresa (site-config.php › hoteles_url).
	if ( lauke_site( 'hoteles_url' ) ) {
		$categories[] = array( 'title' => __( 'Hoteles', 'lauke-tours' ), 'url' => (string) apply_filters( 'lauke_hotels_site_url', lauke_site( 'hoteles_url' ) ), 'image_id' => lauke_site_image( 'home_hoteles' ) );
	}

	// Tours con pestañas. Revisión del cliente #1 (C1): "Todas" + etiquetas de tours en el orden del cliente; "Nieve" se
	// prende/apaga en Ajustes del sitio › Home. "Todas" = los destacados de Woo y, si no llegan a 8, los más vendidos.
	// Cada etiqueta: los 8 más vendidos que la tienen; sin tours, no hay pestaña.
	// Más vendidos primero. Se ordena en PHP: con orderby=popularity Woo deja afuera los tours sin ventas registradas.
	// Con subcategorías (Vinos tiene casi todos sus tours en Maipú, Luján, Valle de Uco): wc_get_products no las incluye.
	$popular = static function ( array $args ): array {
		$tax = array( array( 'taxonomy' => 'product_visibility', 'field' => 'slug', 'terms' => array( 'exclude-from-catalog' ), 'operator' => 'NOT IN' ) );
		if ( ! empty( $args['tag'] ) ) {
			$tax[] = array( 'taxonomy' => 'product_tag', 'field' => 'slug', 'terms' => $args['tag'] );
		}
		// Posts completos (no solo IDs): título y meta quedan precargados en 2 consultas en vez de 2 por tour.
		$posts = get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'numberposts' => -1, 'tax_query' => $tax, 'post__not_in' => $args['exclude'] ?? array(), 'update_post_term_cache' => false ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		// Las copias "– Descuento Especial" llevan las etiquetas del original: en el home saldría el mismo tour dos veces.
		$posts = array_filter( $posts, static fn( $p ) => ! preg_match( '/Descuento Especial$/u', html_entity_decode( $p->post_title ) ) );
		usort( $posts, static fn( $a, $b ) => (int) get_post_meta( $b->ID, 'total_sales', true ) <=> (int) get_post_meta( $a->ID, 'total_sales', true ) );
		return wp_list_pluck( $posts, 'ID' );
	};
	// Orden como el catálogo: primero "Orden" 1, 2, 3…, "Consultar precio" al final (lauke_sort_recommended); después 8.
	$top8     = static fn( array $ids ): array => array_slice( lauke_sort_recommended( $ids ), 0, 8 );
	// Sitio sin tienda: sin tours (la sección no se muestra si no hay tarjetas).
	$featured = lauke_has_shop() ? array_slice( wc_get_featured_product_ids(), 0, 8 ) : array();
	$groups   = array( 'destacados' => ! $light && lauke_has_shop() ? $top8( array_merge( $featured, $popular( array( 'exclude' => $featured ) ) ) ) : array() );
	$filters  = array( array( 'key' => 'destacados', 'label' => __( 'Todas', 'lauke-tours' ), 'url' => home_url( '/todos/' ), 'icon' => 'spark' ) );
	$order    = (array) lauke_site( 'home.pestanas', array() );
	$ajustes  = (array) get_option( 'lauke_ajustes', array() );
	$snow     = 'no' !== ( $ajustes['home_pestana_nieve'] ?? 'si' );
	foreach ( ! $light && lauke_has_shop() ? apply_filters( 'lauke_home_tour_filters', $order ) : array() as $slug ) {
		$term = get_term_by( 'slug', $slug, 'product_tag' );
		if ( ! $term || ( 'nieve' === $slug && ! $snow ) ) {
			continue;
		}
		$ids = $top8( $popular( array( 'tag' => $slug ) ) );
		if ( $ids ) {
			$groups[ $slug ] = $ids;
			$filters[]       = array( 'key' => $slug, 'label' => $term->name, 'url' => add_query_arg( 'etiqueta', $slug, home_url( '/todos/' ) ), 'icon' => lauke_tag_icons()[ $slug ] ?? 'spark' );
		}
	}
	$tours = array();
	_prime_post_caches( array_unique( array_merge( ...array_values( $groups ) ) ), true, true ); // tours, términos y meta de todas las tarjetas juntos
	foreach ( $groups as $key => $ids ) {
		foreach ( $ids as $id ) {
			if ( ! isset( $tours[ $id ] ) && ( $card = lauke_get_tour_card( $id ) ) ) {
				$tours[ $id ] = $card + array( 'groups' => array() );
			}
			if ( isset( $tours[ $id ] ) ) {
				$tours[ $id ]['groups'][] = $key;
			}
		}
	}
	$tours = array_values( $tours );

	// Promociones (CPT `promociones`, orden manual). Imagen de computadora (destacada) y de celular.
	$promos = array_values( array_filter( array_map( static function ( WP_Post $p ): ?array {
		$desktop = (int) get_post_thumbnail_id( $p );
		$mobile  = (int) get_post_meta( $p->ID, 'imagen_mobile', true );
		if ( ! $desktop && ! $mobile ) {
			return null;
		}
		$link = trim( (string) get_post_meta( $p->ID, 'enlace', true ) );
		return array(
			'desktop' => $desktop,
			'mobile'  => $mobile ?: $desktop,
			'video'   => lauke_gif_video( $mobile ?: $desktop ),
			'url'     => '' === $link ? '' : ( str_starts_with( $link, '/' ) ? home_url( $link ) : esc_url_raw( $link ) ),
			'alt'     => trim( (string) get_post_meta( $p->ID, 'texto_alternativo', true ) ) ?: get_the_title( $p ),
		);
	}, $light ? array() : get_posts( array( 'post_type' => 'promociones', 'numberposts' => 12, 'orderby' => 'menu_order', 'order' => 'ASC' ) ) ) ) );

	// Reseñas (CPT `resenas`) en el idioma de la página; si no hay, todas.
	$lang    = substr( determine_locale(), 0, 2 );
	$reviews = array();
	foreach ( get_posts( array( 'post_type' => 'resenas', 'numberposts' => 20, 'orderby' => 'menu_order date', 'order' => 'ASC' ) ) as $r ) {
		$reviews[] = array(
			'name'  => get_the_title( $r ),
			'text'  => wp_strip_all_tags( (string) get_post_meta( $r->ID, 'texto', true ) ),
			'stars' => max( 0, min( 5, (float) get_post_meta( $r->ID, 'puntuacion', true ) ) ),
			'lang'  => (string) get_post_meta( $r->ID, 'idioma', true ),
		);
	}
	$in_lang = array_values( array_filter( $reviews, static fn( $r ) => $r['lang'] === $lang ) );
	$reviews = $in_lang ?: $reviews;
	$google  = lauke_get_google_reviews();
	if ( $google['items'] ) {
		$reviews = $google['items']; // con el plugin conectado, las de Google reemplazan al CPT
	}

	$ajustes = (array) get_option( 'lauke_ajustes', array() );
	$faqs    = array();
	foreach ( (array) ( $ajustes['faq_home'] ?? array() ) as $row ) {
		if ( is_array( $row ) && '' !== trim( (string) ( $row['pregunta'] ?? '' ) ) ) {
			$faqs[] = array( 'question' => trim( $row['pregunta'] ), 'answer' => (string) ( $row['respuesta'] ?? '' ) );
		}
	}

	$img = static fn( string $file ): string => LAUKE_THEME_URI . '/assets/img/home/' . $file;
	$page_url = static fn( string $slug, string $fallback ): string => ( $pg = get_page_by_path( $slug ) ) ? (string) get_permalink( $pg ) : home_url( $fallback );

	// Notas del CPT `blog` (las entradas nativas no son el blog del sitio). Categoría: taxonomía `categoria-del-blog`.
	$posts = array_map( static function ( WP_Post $p ): array {
		$terms = get_the_terms( $p, 'categoria-del-blog' );
		return array(
			'title'    => get_the_title( $p ),
			'url'      => get_permalink( $p ),
			'image_id' => (int) get_post_thumbnail_id( $p ),
			'category' => is_array( $terms ) ? $terms[0]->name : '',
		);
	}, get_posts( array( 'post_type' => 'blog', 'numberposts' => 3, 'post_status' => 'publish' ) ) );

	$reviews_total = (int) preg_replace( '/\D/', '', (string) ( $google['count'] ?: ( $ajustes['google_opiniones'] ?? '' ) ) );

	return lauke_page_overrides( 'inicio', array(
		'hero' => array(
			// Cantidad de opiniones de Google redondeada a la centena (964 → "+900"); sin dato, el texto fijo de antes.
			'eyebrow'   => $reviews_total >= 100
				/* translators: %s: cantidad de opiniones redondeada, ej. 900 */
				? sprintf( __( '+%s reviews en Google', 'lauke-tours' ), number_format_i18n( floor( $reviews_total / 100 ) * 100 ) )
				: __( '+900 reviews en Google', 'lauke-tours' ),
			// H1 del home anterior (SEO: keyword "excursiones"; decisión 2026-10-13). Figma: "Conocé Mendoza. / Vivila con nosotros."
			// En 2 líneas (pedido 2026-10-15): la segunda, "emocionantes excursiones".
			'title'     => array(
				/* translators: H1 del home, primera línea (sigue con "emocionantes excursiones") */
				sprintf( /* translators: %s: destino */ __( 'Conoce %s con nuestras', 'lauke-tours' ), lauke_destino() ),
				/* translators: H1 del home, segunda línea */
				__( 'emocionantes excursiones', 'lauke-tours' ),
			),
			// Bajada del H1. Si el sitio anterior tenía texto SEO debajo del H1, va en site-config.php › textos_seo › hero
			// (con enlaces) y reemplaza a esta frase: los textos SEO van en su sección original (auditoría SEO de Mendoza).
			'lead'      => __( 'Elegí tu experiencia. Te acompañamos.', 'lauke-tours' ),
			'lead_html' => (string) lauke_site( 'textos_seo.hero', '' ),
			// Ajustes del sitio › Home › Foto principal; sin elegir, site-config.php › imagenes › home_hero.
			'image_id'  => (int) ( $ajustes['home_hero_imagen'] ?? 0 ) ?: lauke_site_image( 'home_hero' ),
			// Botón principal: site-config.php › home › boton_hero; sin configurar, al catálogo (con tienda) o a contacto.
			'cta'       => (array) lauke_site( 'home.boton_hero', array() ) ?: ( lauke_has_shop()
				? array( 'label' => __( 'Encontrá tu próximo tour', 'lauke-tours' ), 'url' => home_url( '/todos/' ) )
				: array( 'label' => __( 'Contactanos', 'lauke-tours' ), 'url' => home_url( '/contacto/' ) ) ),
			'secondary' => array( 'label' => __( 'Contactar un asesor', 'lauke-tours' ), 'url' => $g['whatsapp']['url'] ),
		),
		'benefits' => array(
			array( 'icon' => 'pin', 'title' => __( 'Somos locales', 'lauke-tours' ), 'text' => __( 'Conocemos el destino y sabemos qué sugerirte.', 'lauke-tours' ) ),
			array( 'icon' => 'sun', 'title' => __( 'Experiencias inolvidables', 'lauke-tours' ), 'text' => __( 'Diseñamos tu estadía para que sea especial.', 'lauke-tours' ) ),
			array( 'icon' => 'chat', 'title' => __( 'Atención personalizada', 'lauke-tours' ), 'text' => __( 'Reservá online o contá con nuestra ayuda.', 'lauke-tours' ) ),
		),
		'categories' => array(
			'eyebrow' => sprintf( /* translators: %s: destino */ __( '%s, a tu manera', 'lauke-tours' ), lauke_destino() ),
			'title'   => __( '¿Qué te gustaría vivir?', 'lauke-tours' ),
			'lead'    => __( 'Vos elegís el plan. Nosotros conocemos el camino.', 'lauke-tours' ),
			'items'   => $categories,
		),
		'tours' => array(
			'eyebrow' => __( 'Salí a descubrir', 'lauke-tours' ),
			'title'   => __( 'Tu próximo recuerdo empieza acá.', 'lauke-tours' ),
			'lead'    => sprintf( /* translators: %s: destino */ __( 'Tours de temporada en %s, elegidos por quienes la conocemos.', 'lauke-tours' ), lauke_destino() ),
			'all'     => array( 'label' => __( 'Ver todos los tours', 'lauke-tours' ), 'url' => home_url( '/todos/' ) ),
			'items'   => $tours,
			'filters' => count( $filters ) > 1 ? $filters : array(),
		),
		// Debajo de la grilla de tours, con título y bajada (revisión del cliente #1, H5).
		'promos' => array(
			'eyebrow' => __( 'Promociones', 'lauke-tours' ),
			'title'   => __( 'Promos del momento.', 'lauke-tours' ),
			'lead'    => __( 'Descuentos y propuestas especiales para esta temporada.', 'lauke-tours' ),
			'items'   => $promos,
		),
		'packages' => array(
			// Antetítulo: el título que tenía la sección en el sitio anterior (el H2 sigue el del theme). Bajada: su texto SEO
			// desde site-config.php › textos_seo › paquetes (con enlaces); sin texto, la frase del theme.
			'eyebrow'   => (string) lauke_site( 'textos_seo.paquetes_antetitulo', '' ) ?: __( 'Paquetes', 'lauke-tours' ),
			'title'     => __( 'Más tiempo para disfrutar.', 'lauke-tours' ),
			'lead'      => __( 'Combiná excursiones y traslados en un mismo viaje.', 'lauke-tours' ),
			'lead_html' => (string) lauke_site( 'textos_seo.paquetes', '' ),
			'all'     => array( 'label' => __( 'Ver paquetes', 'lauke-tours' ), 'url' => get_post_type_archive_link( 'paquetes' ) ?: home_url( '/paquetes/' ) ),
			'items'   => ! $light && function_exists( 'lauke_get_package_cards' ) ? lauke_get_package_cards( array(), 3 ) : array(),
		),
		'hotels' => array(
			'eyebrow' => sprintf( /* translators: %s: destino */ __( 'Hoteles en %s', 'lauke-tours' ), lauke_destino() ),
			'title'   => __( 'Encontrá tu lugar.', 'lauke-tours' ),
			'lead'    => __( 'Hoteles para hacer de tu estadía una experiencia especial.', 'lauke-tours' ),
			// Revisión cliente #1: "Ver alojamientos" va a la home del sitio de hoteles (H10); todos los hoteles en carrusel
			// con flechas (H8) y cada tarjeta a su página en ese sitio (H9), sin pasar por la ficha de este.
			'all'     => array( 'label' => __( 'Ver alojamientos', 'lauke-tours' ), 'url' => (string) apply_filters( 'lauke_hotels_site_url', (string) lauke_site( 'hoteles_url' ) ) ),
			// Sin "Mendoza, Argentina" en las cards: la sección ya dice que son hoteles en Mendoza (pedido 2026-10-15).
			'items'   => ! $light && function_exists( 'lauke_get_hotel_card' ) ? array_map(
				static fn( $h ) => array( 'location' => '', 'url' => $h['site_url'] ?: $h['url'] ) + $h,
				array_values( array_filter( array_map( 'lauke_get_hotel_card', get_posts( array( 'post_type' => 'hoteles', 'numberposts' => -1, 'orderby' => 'menu_order', 'order' => 'ASC' ) ) ) ) )
			) : array(),
		),
		'reviews' => array(
			'title'  => __( 'Ya lo vivieron con nosotros.', 'lauke-tours' ),
			'rating' => $google['rating'] ?: trim( (string) ( $ajustes['google_puntuacion'] ?? '' ) ),
			'count'  => $google['count'] ?: trim( (string) ( $ajustes['google_opiniones'] ?? '' ) ),
			'url'    => esc_url_raw( (string) ( $ajustes['google_url'] ?? '' ) ),
			'items'  => $reviews,
		),
		'faq' => array(
			'eyebrow' => __( 'Lo que querés saber', 'lauke-tours' ),
			'title'   => __( 'Planificá tu viaje con tranquilidad.', 'lauke-tours' ),
			'lead'    => __( 'Y si te queda alguna duda, estamos acá.', 'lauke-tours' ),
			'cta'     => array( 'label' => __( 'Hablá con nosotros', 'lauke-tours' ), 'url' => lauke_whatsapp_url() ),
			'items'   => $faqs,
		),
		'destinations' => array(
			'eyebrow' => __( 'Lauke en Argentina', 'lauke-tours' ),
			'title'   => __( 'Otros destinos para seguir viajando.', 'lauke-tours' ),
			'lead'    => __( 'La misma atención local en otros destinos de Argentina y en nuestros hoteles.', 'lauke-tours' ), // antes "también en la Patagonia": ya no es solo Patagonia (C14)
			// Sitios hermanos de la empresa (sin el propio): site-config.php › otros_destinos. `image`: archivo de
			// assets/img/home/ (con sus versiones -640/-1280.webp) o URL.
			'items'   => apply_filters( 'lauke_home_destinations', array_map( static fn( $d ) => array(
				'name'  => $d['name'],
				'site'  => $d['site'],
				'url'   => $d['url'],
				'image' => str_contains( (string) $d['image'], '/' ) ? $d['image'] : $img( (string) $d['image'] ),
			), (array) lauke_site( 'otros_destinos', array() ) ) ),
		),
		'posts' => array(
			'eyebrow' => __( 'Antes de venir', 'lauke-tours' ),
			'title'   => sprintf( /* translators: %s: destino */ __( '%s empieza a sorprenderte.', 'lauke-tours' ), lauke_destino() ),
			'lead'    => __( 'Ideas y consejos para planear tu próxima visita.', 'lauke-tours' ),
			'all'     => array( 'label' => sprintf( /* translators: %s: destino */ __( 'Descubrí más de %s', 'lauke-tours' ), lauke_destino() ), 'url' => get_post_type_archive_link( 'blog' ) ?: home_url( '/blog/' ) ),
			'items'   => $posts,
		),
		'cta' => array(
			// Antetítulo y párrafos: los del sitio anterior si tenía texto SEO en esta zona (site-config.php › textos_seo).
			'eyebrow'   => (string) lauke_site( 'textos_seo.cierre_antetitulo', '' ) ?: sprintf( /* translators: %s: destino */ __( 'Nos vemos en %s', 'lauke-tours' ), lauke_destino() ),
			'title'     => __( 'El próximo recuerdo puede empezar hoy.', 'lauke-tours' ),
			'text'      => (array) lauke_site( 'textos_seo.cierre', array() ),
			'image_id'  => lauke_site_image( 'home_cierre' ),
			'primary'   => array( 'label' => __( 'Encontrá tu experiencia', 'lauke-tours' ), 'url' => home_url( '/todos/' ) ),
			'secondary' => array( 'label' => __( 'Hablá con un especialista', 'lauke-tours' ), 'url' => $g['whatsapp']['url'] ),
		),
	) );
}

/**
 * Reseñas de Google vía el plugin "Widgets for Google Reviews" (Trustindex, wp-reviews-plugin-for-google): el plugin
 * las descarga a su tabla y a la opción `trustindex-google-page-details`; el theme no usa su widget, solo los datos,
 * y las muestra con las tarjetas propias. Solo 4 y 5 estrellas con al menos 15 caracteres de texto, las más nuevas primero. Sin el plugin o sin
 * conectar devuelve vacío y el home sigue con el CPT `resenas` y la puntuación de Ajustes del sitio.
 *
 * @return array{rating:string,count:string,items:array}
 */
function lauke_get_google_reviews(): array {
	$out = array( 'rating' => '', 'count' => '', 'items' => array() );
	if ( ! class_exists( 'TrustindexPlugin_google' ) ) {
		return $out;
	}
	$details = get_option( 'trustindex-google-page-details' );
	if ( is_array( $details ) && ! empty( $details['rating_number'] ) ) {
		$out['rating'] = number_format_i18n( (float) $details['rating_score'], 1 );
		$out['count']  = number_format_i18n( (int) $details['rating_number'] );
	}
	global $wpdb;
	$table = $wpdb->prefix . 'trustindex_google_reviews';
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
		return $out;
	}
	$rows = $wpdb->get_results( "SELECT user, text, rating FROM {$table} WHERE hidden = 0 AND rating >= 4 AND text <> '' ORDER BY date DESC LIMIT 20" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	foreach ( (array) $rows as $r ) {
		if ( mb_strlen( trim( wp_strip_all_tags( (string) $r->text ) ) ) < 15 ) {
			continue; // mínimo 15 caracteres (decisión 2026-10-15)
		}
		$out['items'][] = array(
			'name'  => (string) $r->user,
			'text'  => wp_strip_all_tags( (string) $r->text ),
			'stars' => max( 0, min( 5, (float) $r->rating ) ),
			'lang'  => '',
		);
	}
	return $out;
}

/**
 * Versión en video de un GIF animado: si junto al GIF hay un `.mp4` con el mismo nombre (y opcionalmente
 * `{nombre}-poster.jpg`), se usa el video: misma animación, unas 10 veces más liviano (el banner de hoteles: 4,4 MB en
 * GIF, 357 KB en MP4). Sin el archivo, null y se muestra el GIF. Los .mp4 se generan aparte (ffmpeg) y se suben a
 * uploads; ⚠ en producción hay que subirlos también.
 *
 * @return array{mp4:string,poster:string}|null
 */
function lauke_gif_video( int $id ): ?array {
	if ( ! $id || 'image/gif' !== get_post_mime_type( $id ) ) {
		return null;
	}
	$file = (string) get_attached_file( $id );
	$url  = (string) wp_get_attachment_url( $id );
	$mp4  = preg_replace( '/\.gif$/i', '.mp4', $file );
	if ( ! $file || ! file_exists( $mp4 ) ) {
		return null;
	}
	$poster = preg_replace( '/\.gif$/i', '-poster.jpg', $file );
	return array(
		'mp4'    => preg_replace( '/\.gif$/i', '.mp4', $url ),
		'poster' => file_exists( $poster ) ? preg_replace( '/\.gif$/i', '-poster.jpg', $url ) : '',
	);
}
