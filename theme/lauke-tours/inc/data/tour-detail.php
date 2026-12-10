<?php
/**
 * Adaptador Tour → ficha de tour (handoff §7.3; CONTENT-MODEL › Ficha de tour + Decisiones tomadas).
 * Única capa que lee meta / Woo / YITH para la ficha; los patterns reciben este array.
 */

defined( 'ABSPATH' ) || exit;

/** Estrellas generales de Lauke en Google para la ficha: siempre 5, con la cantidad de opiniones y el enlace. */
function lauke_google_badge(): array {
	$ajustes = (array) get_option( 'lauke_ajustes', array() );
	$google  = function_exists( 'lauke_get_google_reviews' ) ? lauke_get_google_reviews() : array( 'count' => '' );
	$total   = (int) preg_replace( '/\D/', '', (string) ( $google['count'] ?: ( $ajustes['google_opiniones'] ?? '' ) ) );
	return array(
		'stars' => 5,
		/* translators: %s: cantidad redondeada, ej. 900 */
		'text'  => $total >= 100 ? sprintf( __( '+%s opiniones en Google', 'lauke-tours' ), number_format_i18n( floor( $total / 100 ) * 100 ) ) : __( 'Opiniones en Google', 'lauke-tours' ),
		'url'   => esc_url_raw( (string) ( $ajustes['google_url'] ?? '' ) ),
		'logo'  => 'google', // "G" junto al texto (pedido 2026-10-28)
	);
}

/** Imágenes de la ficha: destacada + galería Jet (URLs separadas por coma), sin repetidos. */
function lauke_tour_images( WC_Product $product ): array {
	$ids = array();
	if ( $product->get_image_id() ) {
		$ids[] = (int) $product->get_image_id();
	}
	foreach ( lauke_gallery_ids( get_post_meta( $product->get_id(), 'galeria', true ) ) as $id ) {
		if ( ! in_array( $id, $ids, true ) ) {
			$ids[] = $id;
		}
	}
	return $ids;
}

/** ID de un video de YouTube a partir de su enlace (watch?v=, youtu.be/, shorts/, embed/, live/), o ''. */
function lauke_youtube_id( string $url ): string {
	return preg_match( '~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/|live/|v/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m ) ? $m[1] : '';
}

/**
 * Video de la ficha: enlace de YouTube (meta `video_youtube`, pedido 2026-11-19) o archivo (meta `video`, URL de un
 * adjunto). Con los dos, YouTube. array{type: youtube|file, url, …} o null.
 */
function lauke_tour_video( int $id ): ?array {
	$yt = lauke_youtube_id( trim( (string) get_post_meta( $id, 'video_youtube', true ) ) );
	if ( '' !== $yt ) {
		return array(
			'type'     => 'youtube',
			'id'       => $yt,
			'url'      => 'https://www.youtube.com/watch?v=' . $yt,
			// Sin cookies de YouTube hasta que se reproduce; se carga recién al abrir el visor (tour.js).
			'embed'    => 'https://www.youtube-nocookie.com/embed/' . $yt . '?autoplay=1&rel=0&playsinline=1',
			'thumb'    => 'https://i.ytimg.com/vi/' . $yt . '/maxresdefault.jpg',
			'thumb_sd' => 'https://i.ytimg.com/vi/' . $yt . '/hqdefault.jpg', // si el video no tiene la versión HD
		);
	}
	$url = trim( (string) get_post_meta( $id, 'video', true ) );
	if ( '' === $url ) {
		return null;
	}
	$att  = attachment_url_to_postid( $url );
	$meta = $att ? wp_get_attachment_metadata( $att ) : array();
	return array(
		'type'   => 'file',
		'url'    => $att ? (string) wp_get_attachment_url( $att ) : $url,
		'mime'   => $att ? (string) get_post_mime_type( $att ) : 'video/mp4',
		// Medida real: el visor la reserva antes de cargar el video (si no, arranca en 300 × 150 y salta al dar play).
		'width'  => (int) ( $meta['width'] ?? 0 ),
		'height' => (int) ( $meta['height'] ?? 0 ),
	);
}

/**
 * Tours sugeridos (decisión 14): misma categoría pública, publicados, con datos de tour.
 *
 * @return array<int,array> tarjetas de lauke_get_tour_card()
 */
function lauke_tour_related( WC_Product $product, int $limit = 3, bool $priced_only = false ): array {
	$cat = lauke_tour_public_category( $product->get_id() );
	if ( ! $cat ) {
		return array();
	}
	$ids   = get_posts( array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => 24,
		'fields'         => 'ids',
		'post__not_in'   => array( $product->get_id() ),
		'tax_query'      => array( array( 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => $cat->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		'meta_query'     => array( array( 'key' => 'galeria', 'value' => '', 'compare' => '!=' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		'orderby'        => 'menu_order title',
		'order'          => 'ASC',
	) );
	$cards = array();
	foreach ( $ids as $id ) {
		$product_obj = wc_get_product( $id );
		if ( ! $product_obj || ! $product_obj->is_visible() ) {
			continue;
		}
		$card = lauke_get_tour_card( $product_obj );
		if ( $card && ( ! $priced_only || '' !== $card['price'] ) ) {
			$cards[] = $card;
		}
		if ( count( $cards ) >= $limit ) {
			break;
		}
	}
	return $cards;
}

/**
 * Reseñas globales (CPT `resenas`, decisión 12) del idioma actual.
 *
 * @return array<int,array{name:string,text:string,rating:int,image_id:int}>
 */
function lauke_get_reviews( string $lang = 'es' ): array {
	$posts = get_posts( array(
		'post_type'   => 'resenas',
		'post_status' => 'publish',
		'numberposts' => 12,
		'orderby'     => 'menu_order',
		'order'       => 'ASC',
		'meta_key'    => 'idioma', // phpcs:ignore WordPress.DB.SlowDBQuery
		'meta_value'  => $lang, // phpcs:ignore WordPress.DB.SlowDBQuery
	) );
	return array_map( static fn( WP_Post $p ) => array(
		'name'     => get_the_title( $p ),
		'text'     => (string) get_post_meta( $p->ID, 'texto', true ),
		'rating'   => max( 1, min( 5, (int) get_post_meta( $p->ID, 'puntuacion', true ) ?: 5 ) ),
		'image_id' => (int) get_post_thumbnail_id( $p ),
	), $posts );
}

/** Ficha completa. */
function lauke_get_tour_detail( WC_Product $product ): array {
	$id       = $product->get_id();
	$meta     = static fn( string $key ) => get_post_meta( $id, $key, true );
	$text     = static fn( string $key ) => trim( (string) get_post_meta( $id, $key, true ) );
	$category = lauke_tour_public_category( $id );
	$own      = function_exists( 'lauke_get_tour_reviews' ) ? lauke_get_tour_reviews( $id ) : array( 'count' => 0 );
	$location = lauke_tour_location( $id );
	$langs    = lauke_checked_options( $meta( 'idioma' ) );
	$days     = lauke_checked_options( $meta( 'dias-de-salida' ) );
	if ( in_array( 'Todos los días', $days, true ) ) {
		$days = array( 'Todos los días' );
	}
	$card = lauke_get_tour_card( $product ) ?? array( 'price' => '', 'price_label' => '' );

	// Datos clave (decisión 10).
	// Pick-up en el hotel (revisión del cliente #1, T4): incluido / no incluido / a consultar. Sin dato, no se muestra.
	$pickup = array(
		'incluido'    => __( 'Incluido', 'lauke-tours' ),
		'no-incluido' => __( 'No incluido', 'lauke-tours' ),
		'consultar'   => __( 'Disponible, consultar', 'lauke-tours' ),
	)[ $text( 'servicio-de-recoleccion' ) ] ?? '';
	$facts = array_values( array_filter( array(
		array( 'icon' => 'users', 'label' => __( 'Tipo de tour', 'lauke-tours' ), 'value' => lauke_tour_type_label( $text( 'tipo-de-tour' ) ) ),
		array( 'icon' => 'calendar', 'label' => __( 'Salidas', 'lauke-tours' ), 'value' => implode( ', ', $days ) ),
		array( 'icon' => 'clock', 'label' => __( 'Horario', 'lauke-tours' ), 'value' => $text( 'horario' ) ),
		array( 'icon' => 'hourglass', 'label' => __( 'Duración', 'lauke-tours' ), 'value' => $text( 'duracion' ) ),
		array( 'icon' => 'translate', 'label' => __( 'Idiomas', 'lauke-tours' ), 'value' => implode( ', ', $langs ) ),
		array( 'icon' => 'car', 'label' => __( 'Pick-up en el hotel', 'lauke-tours' ), 'value' => $pickup ),
	), static fn( $f ) => '' !== $f['value'] ) );

	// FAQ: preguntas del tour + "¿Por qué reservar?" (decisión 11) + edades (diseño).
	$faqs = array();
	foreach ( is_array( $meta( 'preguntas-frecuentes' ) ) ? $meta( 'preguntas-frecuentes' ) : array() as $row ) {
		$q = trim( (string) ( $row['pregunta'] ?? '' ) );
		$a = trim( (string) ( $row['respuesta'] ?? '' ) );
		if ( '' !== $q && '' !== $a ) {
			$faqs[] = array( 'question' => $q, 'answer' => array( $a ) );
		}
	}
	$reasons = lauke_repeater_list( $meta( 'por-que-reservar-este-tour' ), 'razon' );
	if ( $reasons ) {
		$faqs[] = array( 'question' => __( '¿Por qué reservar este tour?', 'lauke-tours' ), 'answer' => $reasons, 'list' => true );
	}
	if ( '' !== $text( 'edades-permitidas' ) ) {
		$faqs[] = array( 'question' => __( '¿Qué edades pueden participar?', 'lauke-tours' ), 'answer' => array( $text( 'edades-permitidas' ) ) );
	}

	$bookable = 'no' !== $text( 'reservable' ) && $product->is_purchasable();
	$g        = lauke_get_globals();

	// Filtro `lauke_tour_detail`: la marca blanca de hoteles quita el breadcrumb (inc/data/hotels.php).
	return apply_filters( 'lauke_tour_detail', array(
		'id'          => $id,
		'title'       => html_entity_decode( $product->get_name() ),
		'url'         => get_permalink( $id ),
		'breadcrumb'  => array(
			array( 'label' => __( 'Inicio', 'lauke-tours' ), 'url' => home_url( '/' ) ),
			array( 'label' => html_entity_decode( $product->get_name() ), 'url' => '' ),
		),
		'subtitle'    => $text( 'descripcion-corta' ), // decisión 8: solo si está cargada.
		'eyebrow'     => $location ? sprintf( /* translators: %s: ubicación */ __( 'Experiencia · %s', 'lauke-tours' ), $location ) : __( 'Experiencia', 'lauke-tours' ),
		// Junto al título: estrellas generales de Lauke en Google, siempre 5 (decisión del cliente 2026-10-28, T1), en
		// lugar de la ubicación (sigue en las tarjetas y en los datos clave). Con reseñas propias aprobadas: su promedio.
		'rating'      => $own['count'] ? array(
			'stars' => (int) round( $own['average'] ),
			/* translators: 1: promedio, ej. 4,8; 2: cantidad */
			'text'  => sprintf( _n( '%1$s · %2$d opinión', '%1$s · %2$d opiniones', $own['count'], 'lauke-tours' ), number_format_i18n( $own['average'], 1 ), $own['count'] ),
			'url'   => '#tour-resenas',
			/* translators: %s: promedio */
			'label' => sprintf( __( '%s de 5 estrellas', 'lauke-tours' ), number_format_i18n( $own['average'], 1 ) ),
		) : lauke_google_badge() + array( 'label' => __( 'Lauke en Google: 5 de 5 estrellas', 'lauke-tours' ) ),
		'meta'        => array_values( array_filter( array(
			array( 'icon' => 'bookmark', 'text' => $category ? $category->name : '' ),
			array( 'icon' => 'chat', 'text' => implode( ', ', $langs ) ),
		), static fn( $m ) => '' !== $m['text'] ) ),
		'images'      => lauke_tour_images( $product ),
		'video'       => lauke_tour_video( $id ),
		'facts'       => $facts,
		'description' => apply_filters( 'the_content', get_post_field( 'post_content', $id ) ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
		'included'    => lauke_repeater_list( $meta( 'que-incluye-el-tour' ), 'incluido' ),
		'excluded'    => lauke_repeater_list( $meta( 'que-incluye-no-el-tour' ), 'no_incluido' ),
		'itinerary'   => lauke_repeater_list( $meta( 'itinerario' ), 'itinerario' ),
		'info'        => lauke_repeater_list( $meta( 'tips' ), 'tips' ),
		'faqs'        => $faqs,
		'policies'    => (string) $meta( 'politicas-de-cancelacion' ),
		// Reseñas de quienes hicieron este tour (inc/data/reviews.php); sin aprobadas, las generales.
		'reviews'     => $own['count'] ? $own['items'] : lauke_get_reviews( 'es' ),
		'reviews_title' => $own['count'] ? __( 'Lo que cuentan quienes hicieron este tour', 'lauke-tours' ) : __( 'Lo que cuentan nuestros clientes', 'lauke-tours' ),
		'reviews_summary' => $own['count']
			/* translators: 1: promedio, 2: cantidad */
			? sprintf( _n( '%1$s de 5 · %2$d opinión', '%1$s de 5 · %2$d opiniones', $own['count'], 'lauke-tours' ), number_format_i18n( $own['average'], 1 ), $own['count'] )
			: '',
		'booking'     => array(
			'bookable'    => $bookable,
			'price'       => $card['price'],
			// En la ficha sí se aclara "por persona": es donde se decide la compra (H16; las tarjetas dicen solo "Desde").
			'price_label' => '' !== $card['price'] ? __( 'Desde · por persona', 'lauke-tours' ) : $card['price_label'],
			'whatsapp'    => lauke_whatsapp_url(), // Ajustes del sitio (decisión paquetes 1: consultas por WhatsApp).
			'payment_methods' => lauke_payment_methods(),
		),
		'related'     => lauke_tour_related( $product, 3 ),
		'upsell'      => $bookable ? lauke_tour_related( $product, 3, true ) : array(),
		'explore_url' => home_url( '/todos/' ), // "Seguir explorando" del modal (revisión cliente #1, T9)
	) );
}
