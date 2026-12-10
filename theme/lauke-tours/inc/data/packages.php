<?php
/**
 * Adaptador Paquete (CPT `paquetes`) → tarjeta, listado y ficha.
 * Handoff §7.4 · Figma "Paquetes 01/02" · CONTENT-MODEL › Decisiones tomadas › Paquetes.
 */

defined( 'ABSPATH' ) || exit;

/** Texto de campos heredados de Jet: sin los íconos <i> viejos ni otras etiquetas (solo para mostrar). */
function lauke_plain( $value ): string {
	return trim( preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( (string) $value ) ) ) );
}

/**
 * HTML enriquecido heredado de Jet, listo para mostrar: sin íconos Font Awesome vacíos (la fuente ya no se
 * carga; limpieza de contenido pendiente, CONTENT-MODEL), con párrafos y shortcodes ([gallery]) procesados.
 * No modifica los datos.
 */
function lauke_rich_text( $html ): string {
	$html = preg_replace( '#<i\b[^>]*class="[^"]*\bfa[srlb]?\b[^"]*"[^>]*>\s*</i>#i', '', (string) $html );
	// Enlaces de [gallery] a imágenes sin alt: nombre accesible (sin cambiar a dónde llevan).
	$label = static function ( $link, $id ) {
		if ( ! preg_match( '/aria-label=/', $link ) && ! preg_match( '/alt="[^"]+"/', $link ) ) {
			$link = preg_replace( '/<a /', '<a aria-label="' . esc_attr( sprintf( /* translators: %s: título de la imagen */ __( 'Ampliar imagen: %s', 'lauke-tours' ), get_the_title( $id ) ) ) . '" ', $link, 1 );
		}
		return $link;
	};
	add_filter( 'wp_get_attachment_link', $label, 20, 2 );
	$out = do_shortcode( wpautop( wp_kses_post( $html ) ) );
	remove_filter( 'wp_get_attachment_link', $label, 20 );
	return lauke_image_links( $out );
}

/** "3 días | 2 Noches" → "3 días · 2 Noches" (el diseño lo muestra como antetítulo). */
function lauke_package_days( int $id ): string {
	return lauke_plain( str_replace( '|', '·', (string) get_post_meta( $id, 'dias', true ) ) );
}

/** @return array{id:int,title:string,url:string,image_id:int,days:string,attribute:string}|null */
function lauke_get_package_card( $post ): ?array {
	$post = get_post( $post );
	if ( ! $post || 'paquetes' !== $post->post_type || 'publish' !== $post->post_status ) {
		return null;
	}
	return array(
		'id'        => $post->ID,
		'title'     => html_entity_decode( get_the_title( $post ) ),
		'url'       => get_permalink( $post ),
		// Sin imagen destacada → primera de la galería (p.ej. #18483).
		'image_id'  => (int) get_post_thumbnail_id( $post ) ?: ( lauke_gallery_ids( get_post_meta( $post->ID, 'galeria', true ) )[0] ?? 0 ),
		'days'      => lauke_package_days( $post->ID ),
		'attribute' => lauke_plain( get_post_meta( $post->ID, 'atributo', true ) ),
	);
}

/** Paquetes publicados en el orden del listado actual (Jet: fecha descendente). */
function lauke_get_package_cards( array $exclude = array(), int $limit = -1 ): array {
	$posts = get_posts( array(
		'post_type'   => 'paquetes',
		'post_status' => 'publish',
		'numberposts' => $limit,
		'exclude'     => $exclude,
		'orderby'     => 'date',
		'order'       => 'DESC',
	) );
	return array_values( array_filter( array_map( 'lauke_get_package_card', $posts ) ) );
}

function lauke_get_package_archive(): array {
	return array(
		'breadcrumb' => array(
			array( 'label' => __( 'Inicio', 'lauke-tours' ), 'url' => home_url( '/' ) ),
			array( 'label' => __( 'Paquetes', 'lauke-tours' ), 'url' => '' ),
		),
		'eyebrow'    => sprintf( /* translators: %s: destino */ __( 'Descubrí %s', 'lauke-tours' ), lauke_destino() ),
		// Precedente /todos/: H1 actual (SEO) y la frase del diseño como bajada.
		'title'      => __( 'Paquetes', 'lauke-tours' ),
		'lead'       => sprintf( /* translators: %s: destino */ __( 'Un viaje, muchas experiencias. Paquetes pensados para disfrutar %s a tu ritmo.', 'lauke-tours' ), lauke_destino() ),
		'cards'      => lauke_get_package_cards(),
		// Figma "Paquetes 01": formulario "Armá tu viaje a medida" (lauke-consultas, form `viaje`). Sin el plugin: el
		// bloque de WhatsApp del sitio anterior ("Consulta por los paquetes").
		'inquiry'    => array(
			'eyebrow' => __( 'Armemos tu próximo viaje', 'lauke-tours' ),
			'title'   => __( 'Armá tu viaje a medida', 'lauke-tours' ),
			'text'    => sprintf( /* translators: %s: destino */ __( 'Contanos qué tenés en mente. Te ayudamos a encontrar tu experiencia en %s.', 'lauke-tours' ), lauke_destino() ),
			'form'    => function_exists( 'lauke_get_consult_form' ) ? lauke_get_consult_form( 'viaje' ) : null,
		),
		'consult'    => array(
			// Copys del bloque actual "Consulta por los Paquetes".
			'eyebrow' => __( 'Armemos tu próximo viaje', 'lauke-tours' ),
			'title'   => __( 'Consulta por los paquetes', 'lauke-tours' ),
			'text'    => sprintf( /* translators: %s: destino */ __( 'Te respondemos a la brevedad y te ayudamos a que tu experiencia en %s sea increíble.', 'lauke-tours' ), lauke_destino() ),
			'label'   => __( 'Contáctate con un agente de Lauke', 'lauke-tours' ),
			'url'     => lauke_whatsapp_url(),
		),
	);
}

/** Ficha de paquete. */
function lauke_get_package_detail( WP_Post $post ): array {
	$id   = $post->ID;
	$meta = static fn( string $key ) => get_post_meta( $id, $key, true );

	$images = array();
	if ( get_post_thumbnail_id( $post ) ) {
		$images[] = (int) get_post_thumbnail_id( $post );
	}
	foreach ( lauke_gallery_ids( $meta( 'galeria' ) ) as $img ) {
		if ( ! in_array( $img, $images, true ) ) {
			$images[] = $img;
		}
	}

	$rows = static function ( $value, string $title_key, string $text_key = '' ): array {
		$out = array();
		foreach ( is_array( $value ) ? $value : array() as $row ) {
			$title = lauke_plain( $row[ $title_key ] ?? '' );
			$text  = $text_key ? trim( (string) ( $row[ $text_key ] ?? '' ) ) : '';
			if ( '' !== $title || '' !== trim( wp_strip_all_tags( $text ) ) ) {
				$out[] = array( 'title' => $title, 'text' => $text );
			}
		}
		return $out;
	};

	$title = html_entity_decode( get_the_title( $post ) );
	$facts = array_values( array_filter( array(
		array( 'icon' => 'calendar', 'label' => __( 'Duración', 'lauke-tours' ), 'value' => lauke_package_days( $id ) ),
		array( 'icon' => 'bag', 'label' => __( 'Incluye', 'lauke-tours' ), 'value' => lauke_plain( $meta( 'atributo' ) ) ),
	), static fn( $f ) => '' !== $f['value'] ) );

	return array(
		'id'         => $id,
		'title'      => $title,
		'url'        => get_permalink( $post ),
		'breadcrumb' => array(
			array( 'label' => __( 'Inicio', 'lauke-tours' ), 'url' => home_url( '/' ) ),
			array( 'label' => __( 'Paquetes', 'lauke-tours' ), 'url' => get_post_type_archive_link( 'paquetes' ) ),
			array( 'label' => $title, 'url' => '' ),
		),
		'eyebrow'    => __( 'Paquete', 'lauke-tours' ),
		'subtitle'   => '',
		'meta'       => array(),
		'images'     => $images,
		'video'      => null,
		'facts'      => $facts,
		'intro'      => array(
			'title' => lauke_plain( $meta( 'subtitulo' ) ),
			'html'  => apply_filters( 'the_content', $post->post_content ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
		),
		// Itinerario compacto (revisión cliente #1, P4–P6): cada día con extracto, fotos aparte y hoteles por categoría.
		'itinerary'  => array_map( 'lauke_package_day', $rows( $meta( 'itinerario' ), 'item', 'item-extended' ) ),
		'included'   => $rows( $meta( 'que-incluye-el-paquete' ), 'item', 'item-description' ),
		'excluded'   => $rows( $meta( 'que-no-incluye-el-paquete' ), 'item', 'item-description' ),
		'info'       => array_column( $rows( $meta( 'informacion-adicional' ), 'item' ), 'title' ),
		'policies'   => (string) $meta( 'politicas-de-cancelacion' ),
		'consult'    => array(
			'title' => sprintf( /* translators: %s: paquete */ __( 'Armemos tu %s.', 'lauke-tours' ), $title ),
			'url'   => lauke_whatsapp_url(),
		),
		'related'    => lauke_get_package_cards( array( $id ) ), // todos: van en carrusel (P7)
	);
}

/**
 * Día del itinerario de un paquete (revisión del cliente #1, P4–P6), a partir de {title, text} (HTML del editor):
 * - images: las fotos insertadas en el texto, aparte (van en una grilla dentro del día, con visor).
 * - html: el texto sin esas fotos ni la lista de hoteles por categoría.
 * - excerpt: primeras palabras, para la vista compacta.
 * - hotels: [{stars, names[]}] si el texto trae líneas "N estrellas: hotel, hotel…" (si no, queda en el texto).
 * - keyline / facts: datos del tour del día ("Privado · 7 hs aprox. · Español…" y el resto).
 */
function lauke_package_day( array $step ): array {
	$text   = (string) ( $step['text'] ?? '' );
	$images = array();
	$text   = preg_replace_callback( '#(?:<a\b[^>]*>\s*)?(<img\b[^>]*>)(?:\s*</a>)?#i', static function ( $m ) use ( &$images ) {
		if ( preg_match( '/src="([^"]+)"/', $m[1], $src ) ) {
			// El editor marca la imagen con wp-image-ID; si no, se busca por la URL sin el sufijo de tamaño.
			$id       = preg_match( '/wp-image-(\d+)/', $m[1], $wp ) ? (int) $wp[1] : attachment_url_to_postid( preg_replace( '/-\d+x\d+(?=\.\w+$)/', '', $src[1] ) );
			$alt      = preg_match( '/alt="([^"]*)"/', $m[1], $a ) ? html_entity_decode( $a[1] ) : '';
			$images[] = array( 'id' => (int) $id, 'src' => $src[1], 'alt' => $alt );
		}
		return '';
	}, $text );
	// Datos del tour del día, cargados como bloques "Etiqueta<br>Valor" (Tipo de tour, Duración, Idiomas…): se sacan del
	// texto. Tipo · Duración · Idiomas van en la línea de la vista compacta (P4); el resto, dentro del desplegable.
	$facts = array();
	$known = array( 'Tipo de tour', 'Días de salida', 'Horarios', 'Horario', 'Idiomas', 'Duración' );
	$text  = preg_replace_callback( '#<div>\s*(?:<i\b[^>]*>\s*</i>)?\s*([^<]{2,40}?)\s*<br\s*/?>\s*(.*?)</div>#is', static function ( $m ) use ( &$facts, $known ) {
		$label = trim( html_entity_decode( $m[1] ) );
		if ( ! in_array( $label, $known, true ) ) {
			return $m[0];
		}
		$facts[ $label ] = lauke_plain( $m[2] );
		return '';
	}, $text );
	$hotels = array();
	$text   = preg_replace_callback( '#<li\b[^>]*>(?:(?!</li>).)*?(\d)\s*estrellas?\s*:\s*((?:(?!</li>).)*)</li>#is', static function ( $m ) use ( &$hotels ) {
		$names = array_values( array_filter( array_map( static fn( $n ) => trim( $n, " .\t\n\r" ), explode( ',', lauke_plain( $m[2] ) ) ) ) );
		if ( $names ) {
			$hotels[] = array( 'stars' => (int) $m[1], 'names' => $names );
		}
		return '';
	}, $text );
	// Restos vacíos de lo que se sacó (párrafos, figuras, listas).
	$text  = preg_replace( '#<(p|figure|ul|li|span|div)\b[^>]*>(\s|&nbsp;|\xc2\xa0)*</\1>#iu', '', preg_replace( '#<(p|figure|ul|li|span|div)\b[^>]*>(\s|&nbsp;|\xc2\xa0)*</\1>#iu', '', $text ) );
	$plain = lauke_plain( $text );
	usort( $hotels, static fn( $a, $b ) => $a['stars'] <=> $b['stars'] );
	return array(
		'title'   => (string) ( $step['title'] ?? '' ),
		'html'    => '' !== $plain ? lauke_rich_text( $text ) : '',
		'excerpt' => wp_trim_words( $plain, 22, '…' ),
		'keyline' => implode( ' · ', array_filter( array( $facts['Tipo de tour'] ?? '', $facts['Duración'] ?? '', $facts['Idiomas'] ?? '' ) ) ),
		'facts'   => array_diff_key( $facts, array_flip( array( 'Tipo de tour', 'Duración', 'Idiomas' ) ) ),
		'long'    => count( preg_split( '/\s+/u', $plain, -1, PREG_SPLIT_NO_EMPTY ) ) > 22 || $images || $hotels, // hay algo más que ver al desplegar
		'images'  => $images,
		'hotels'  => $hotels,
	);
}

/**
 * Fotos enlazadas dentro de un HTML de contenido (galerías [gallery], bloques de imagen con enlace, imágenes
 * insertadas a mano): las que apuntan al archivo en uploads se abren en el visor de la ficha/nota (tour.js, pattern
 * tour/content-lightbox) y no en el archivo suelto; las que no tienen alt reciben un nombre accesible. Sin JS siguen
 * yendo a la imagen. Lo usan paquetes, bodegas (lauke_rich_text) y las notas del blog.
 */
function lauke_image_links( string $html ): string {
	// Enlaces vacíos heredados del editor (solo espacios): invisibles y sin nombre para el lector de pantalla. Se
	// descartan al mostrar (el contenido guardado no cambia).
	$html = preg_replace( '#<a\b[^>]*>(?:\s|&nbsp;|&\#160;|\x{00A0})*</a>#iu', ' ', $html );
	// Enlaces a la imagen en uploads (los de [gallery] y los insertados a mano): se abren en el visor de la ficha
	// (tour.js, pattern tour/content-lightbox), no en el archivo suelto. Sin JS siguen yendo a la imagen.
	$html = preg_replace( '#<a\b(?![^>]*data-lightbox)([^>]*\bhref="[^"]+\.(?:jpe?g|png|webp|gif)(?:\?[^"]*)?")([^>]*)>(?=\s*<img\b)#i', '<a data-lightbox$1$2>', $html );
	// Imágenes enlazadas insertadas a mano (<a><img alt=""></a>): mismo nombre accesible.
	return preg_replace_callback( '#<a\b(?![^>]*aria-label)([^>]*)>(\s*<img\b[^>]*>\s*)</a>#i', static function ( $m ) {
		if ( preg_match( '/alt="[^"]+"/', $m[2] ) ) {
			return $m[0];
		}
		$title = preg_match( '/wp-image-(\d+)/', $m[2], $id ) ? get_the_title( (int) $id[1] ) : '';
		if ( str_contains( $m[1], 'data-lightbox' ) ) { // abre la foto
			$name = $title ? sprintf( /* translators: %s: título de la imagen */ __( 'Ampliar imagen: %s', 'lauke-tours' ), $title ) : __( 'Ampliar imagen', 'lauke-tours' );
		} else { // enlaza a otra página (ej. un banner a una categoría): el nombre de la imagen, sin "Ampliar"
			$name = $title ?: __( 'Ver más', 'lauke-tours' );
		}
		return '<a aria-label="' . esc_attr( $name ) . '"' . $m[1] . '>' . $m[2] . '</a>';
	}, $html );
}
