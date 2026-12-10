<?php
/**
 * Textos y fotos editables del home (2026-11-20) y de las páginas institucionales (pedido de Lauke, 2026-11-19: Cecilia quería cambiar la foto
 * del cierre de Traslados). Cada página conserva su diseño y su orden; en "Editar página" aparece un recuadro por
 * sección (motor: programon-content › `pages`) con sus textos y fotos.
 *
 * - Cada campo apunta a una ruta del array que arma el adaptador de la página (p.ej. `closing.image_id`): lo que cargue
 *   el cliente reemplaza ese valor; vacío = lo de hoy (textos traducidos con el .mo del theme, fotos elegidas).
 * - El texto de fondo de cada campo sale del mismo adaptador sin reemplazos: siempre muestra lo que hay en la web.
 * - No se editan estructura, íconos, cantidad de tarjetas ni destinos de los botones (salvo los que son contenido,
 *   como el enlace de Calendly o el email de contacto).
 * - Textos nuevos: en /en/ y /pt/ se ven en español hasta traducirlos en TranslatePress.
 */

defined( 'ABSPATH' ) || exit;

/** Esquema: slug de la página => adaptador y secciones con sus campos (ruta, etiqueta, tipo). */
function lauke_page_sections(): array {
	static $schema = null;
	if ( null !== $schema ) {
		return $schema;
	}
	$f     = static fn( string $path, string $label, string $type = 'text', array $extra = array() ): array => array( 'path' => $path, 'label' => $label, 'type' => $type ) + $extra;
	$h1    = 'Es el título principal de la página (H1): pesa en Google.';
	// Medida mínima recomendada por lugar (avisa si la foto es más chica o no es horizontal; no bloquea).
	$half  = array( 'min_width' => 1200, 'orientation' => 'landscape' ); // media pantalla (portadas, cierres a dos columnas)
	$full  = array( 'min_width' => 1400, 'orientation' => 'landscape' ); // ancho completo (se muestra hasta ~1216 px)
	$card  = array( 'min_width' => 800, 'orientation' => 'landscape' );  // tarjetas
	$cards = static function ( string $base, int $count, string $noun, bool $image = false, string $text = 'textarea', string $title_key = 'title', string $text_key = 'text' ) use ( $f, $card ): array {
		$out = array();
		for ( $i = 0; $i < $count; $i++ ) {
			$n     = $i + 1;
			$out[] = $f( "$base.$i.$title_key", "$noun $n: título" );
			$out[] = $f( "$base.$i.$text_key", "$noun $n: texto", $text );
			if ( $image ) {
				$out[] = $f( "$base.$i.image_id", "$noun $n: foto", 'media', $card );
			}
		}
		return $out;
	};

	$schema = array(
		'inicio'              => array(
			'adapter'  => 'lauke_get_home_data',
			'sections' => array(
				array( 'title' => 'Portada', 'fields' => array(
					$f( 'hero.eyebrow', 'Antetítulo', 'text', array( 'description' => 'Hoy se calcula solo con la cantidad de opiniones de Google ("+900 reviews en Google"). Si escribís algo, queda fijo.' ) ),
					$f( 'hero.title', 'Título', 'textarea', array( 'transform' => 'lines', 'description' => $h1 . ' Un renglón por línea (hoy son dos).' ) ),
					$f( 'hero.lead_html', 'Texto', 'wysiwyg', array( 'description' => 'Admite enlaces y negrita.' ) ),
					$f( 'hero.image_id', 'Foto', 'media', array( 'min_width' => 1920, 'orientation' => 'landscape', 'description' => 'Si se elige acá, reemplaza la de Ajustes del sitio › Home.' ) ),
					$f( 'hero.cta.label', 'Botón principal: texto' ),
					$f( 'hero.secondary.label', 'Botón secundario: texto' ),
				) ),
				array( 'title' => 'Beneficios (debajo de la portada)', 'fields' => $cards( 'benefits', 3, 'Beneficio', false, 'text' ) ),
				array( 'title' => '¿Qué te gustaría vivir? (categorías)', 'description' => 'Las tarjetas salen de las categorías de tours (foto: en cada categoría).', 'fields' => array(
					$f( 'categories.eyebrow', 'Antetítulo' ), $f( 'categories.title', 'Título' ), $f( 'categories.lead', 'Texto' ),
				) ),
				array( 'title' => 'Tours', 'description' => 'Los tours y su orden: campo "Orden" en Productos.', 'fields' => array(
					$f( 'tours.eyebrow', 'Antetítulo' ), $f( 'tours.title', 'Título' ), $f( 'tours.lead', 'Texto' ), $f( 'tours.all.label', 'Botón "Ver todos": texto' ),
				) ),
				array( 'title' => 'Promociones', 'description' => 'Las piezas se cargan en el menú Promociones.', 'fields' => array(
					$f( 'promos.eyebrow', 'Antetítulo' ), $f( 'promos.title', 'Título' ), $f( 'promos.lead', 'Texto' ),
				) ),
				array( 'title' => 'Paquetes', 'description' => 'Los paquetes se cargan en el menú Paquetes.', 'fields' => array(
					$f( 'packages.eyebrow', 'Antetítulo' ), $f( 'packages.title', 'Título' ),
					$f( 'packages.lead_html', 'Texto', 'wysiwyg', array( 'description' => 'Admite enlaces y negrita.' ) ), $f( 'packages.all.label', 'Botón: texto' ),
				) ),
				array( 'title' => 'Hoteles', 'description' => 'Los hoteles se cargan en el menú Hoteles.', 'fields' => array(
					$f( 'hotels.eyebrow', 'Antetítulo' ), $f( 'hotels.title', 'Título' ), $f( 'hotels.lead', 'Texto' ), $f( 'hotels.all.label', 'Botón: texto' ),
				) ),
				array( 'title' => 'Opiniones', 'description' => 'Las opiniones salen de Google (o del menú Reseñas).', 'fields' => array( $f( 'reviews.title', 'Título' ) ) ),
				array( 'title' => 'Preguntas frecuentes', 'description' => 'Las preguntas se editan en Ajustes del sitio › Home.', 'fields' => array(
					$f( 'faq.eyebrow', 'Antetítulo' ), $f( 'faq.title', 'Título' ), $f( 'faq.lead', 'Texto' ), $f( 'faq.cta.label', 'Botón: texto' ),
				) ),
				array( 'title' => 'Otros destinos', 'fields' => array(
					$f( 'destinations.eyebrow', 'Antetítulo' ), $f( 'destinations.title', 'Título' ), $f( 'destinations.lead', 'Texto' ),
				) ),
				array( 'title' => 'Blog', 'description' => 'Muestra las 3 notas más nuevas del blog.', 'fields' => array(
					$f( 'posts.eyebrow', 'Antetítulo' ), $f( 'posts.title', 'Título' ), $f( 'posts.lead', 'Texto' ), $f( 'posts.all.label', 'Botón: texto' ),
				) ),
				array( 'title' => 'Cierre (antes del pie)', 'fields' => array(
					$f( 'cta.eyebrow', 'Antetítulo' ), $f( 'cta.title', 'Título' ),
					$f( 'cta.text', 'Texto', 'textarea', array( 'transform' => 'paragraphs', 'description' => 'Un párrafo por bloque: separarlos con una línea en blanco.' ) ),
					$f( 'cta.image_id', 'Foto', 'media', $full ),
					$f( 'cta.primary.label', 'Botón principal: texto' ), $f( 'cta.secondary.label', 'Botón secundario: texto' ),
				) ),
			),
		),
		'traslados-privados'  => array(
			'adapter'  => 'lauke_get_transfers_page',
			'sections' => array(
				array( 'title' => 'Portada', 'fields' => array(
					$f( 'hero.eyebrow', 'Antetítulo' ),
					$f( 'hero.title', 'Título', 'text', array( 'description' => $h1 ) ),
					$f( 'hero.lead', 'Texto', 'textarea' ),
					$f( 'hero.image_id', 'Foto', 'media', $half ),
					$f( 'hero.badge.title', 'Recuadro sobre la foto: título' ),
					$f( 'hero.badge.text', 'Recuadro sobre la foto: texto' ),
					$f( 'hero.cta.label', 'Botón principal: texto' ),
				) ),
				array( 'title' => 'Beneficios (debajo de la portada)', 'fields' => $cards( 'features', 4, 'Beneficio' ) ),
				array( 'title' => '¿A dónde te llevamos? (recorridos)', 'description' => 'Cada tarjeta precarga el formulario de cotización con su origen o destino.', 'fields' => array_merge(
					array( $f( 'routes.eyebrow', 'Antetítulo' ), $f( 'routes.title', 'Título' ), $f( 'routes.lead', 'Texto', 'textarea' ) ),
					$cards( 'routes.items', 3, 'Recorrido', true )
				) ),
				array( 'title' => 'Cotización personalizada (formulario)', 'fields' => array(
					$f( 'quote.eyebrow', 'Antetítulo' ), $f( 'quote.title', 'Título' ), $f( 'quote.text', 'Texto', 'textarea' ),
				) ),
				array( 'title' => 'Flota', 'description' => 'Los vehículos se editan en el menú Flota.', 'fields' => array(
					$f( 'fleet.eyebrow', 'Antetítulo' ), $f( 'fleet.title', 'Título' ), $f( 'fleet.note', 'Nota debajo', 'textarea' ),
				) ),
				array( 'title' => 'Por qué elegir Lauke', 'fields' => array_merge(
					array( $f( 'reasons.eyebrow', 'Antetítulo' ), $f( 'reasons.title', 'Título' ) ),
					$cards( 'reasons.items', 6, 'Motivo' )
				) ),
				array( 'title' => 'Cierre (antes del pie)', 'fields' => array(
					$f( 'closing.eyebrow', 'Antetítulo' ), $f( 'closing.title', 'Título' ), $f( 'closing.text', 'Texto', 'textarea' ),
					$f( 'closing.image_id', 'Foto', 'media', $half ), $f( 'closing.cta.label', 'Botón: texto' ),
				) ),
			),
		),
		'acerca-de-lauke'     => array(
			'adapter'  => 'lauke_get_about_page',
			'sections' => array(
				array( 'title' => 'Portada', 'fields' => array(
					$f( 'eyebrow', 'Antetítulo' ),
					$f( 'title', 'Título', 'text', array( 'description' => $h1 ) ),
					$f( 'intro', 'Texto', 'textarea', array( 'transform' => 'paragraphs', 'description' => 'Un párrafo por bloque: separarlos con una línea en blanco.' ) ),
					$f( 'intro_image', 'Foto al lado del texto', 'media', array( 'description' => 'Si se elige acá, reemplaza la de Ajustes del sitio › Quiénes somos.' ) + $half ),
				) ),
				array( 'title' => 'Franja de foto', 'fields' => array( $f( 'culture.image_id', 'Foto', 'media', $full ), $f( 'culture.title', 'Frase' ) ) ),
				array( 'title' => 'Cultura, misión y visión', 'fields' => $cards( 'mission', 3, 'Tarjeta' ) ),
				array( 'title' => '¿Qué ofrecemos?', 'fields' => array_merge( array( $f( 'offers.title', 'Título' ) ), $cards( 'offers.items', 5, 'Servicio', false, 'text' ) ) ),
				array( 'title' => 'Nuestros valores', 'fields' => array_merge( array( $f( 'values.title', 'Título' ) ), $cards( 'values.items', 4, 'Valor' ) ) ),
				array( 'title' => 'Nuestro equipo', 'description' => 'Las personas se editan en el menú Equipo.', 'fields' => array( $f( 'team.eyebrow', 'Antetítulo' ), $f( 'team.title', 'Título' ) ) ),
				array( 'title' => 'Cierre (antes del pie)', 'fields' => array(
					$f( 'cta.eyebrow', 'Antetítulo' ), $f( 'cta.title', 'Título' ), $f( 'cta.image_id', 'Foto', 'media', $full ),
					$f( 'cta.primary.label', 'Botón principal: texto' ), $f( 'cta.secondary.label', 'Botón secundario: texto' ),
				) ),
			),
		),
		'alquiler-de-autos'   => array(
			'adapter'  => 'lauke_get_car_rental_page',
			'sections' => array(
				array( 'title' => 'Portada', 'fields' => array( $f( 'title', 'Título', 'text', array( 'description' => $h1 ) ) ) ),
				array( 'title' => 'Beneficios', 'fields' => $cards( 'benefits', 3, 'Beneficio' ) ),
				array( 'title' => 'Preguntas frecuentes', 'fields' => array_merge( array( $f( 'faq.title', 'Título' ) ), $cards( 'faq.items', 6, 'Pregunta', false, 'wysiwyg', 'question', 'answer' ) ) ),
			),
		),
		'tu-viaje-a-medida'   => array(
			'adapter'  => 'lauke_get_custom_trip_page',
			'sections' => array(
				array( 'title' => 'Portada', 'fields' => array(
					$f( 'hero.title', 'Título', 'text', array( 'description' => $h1 ) ),
					$f( 'hero.subtitle', 'Subtítulo' ),
					$f( 'hero.text', 'Texto', 'textarea' ),
					$f( 'hero.image_id', 'Foto', 'media', $half ),
					$f( 'hero.cta.label', 'Botón: texto', 'text', array( 'paths' => array( 'hero.cta.label', 'closing.cta.label' ), 'description' => 'Mismo botón en la portada y en el cierre.' ) ),
					$f( 'hero.cta.url', 'Botón: enlace para agendar (Calendly)', 'text', array( 'paths' => array( 'hero.cta.url', 'closing.cta.url' ), 'transform' => 'url' ) ),
				) ),
				array( 'title' => 'Características', 'fields' => $cards( 'features', 4, 'Característica' ) ),
				array( 'title' => 'Cierre (antes del pie)', 'fields' => array(
					$f( 'closing.title', 'Título' ), $f( 'closing.text', 'Texto', 'textarea' ), $f( 'closing.image_id', 'Foto', 'media', $half ),
				) ),
			),
		),
		'viajes-corporativos' => array(
			'adapter'  => 'lauke_get_corporate_page',
			'sections' => array(
				array( 'title' => 'Portada', 'fields' => array(
					$f( 'hero.title', 'Título', 'text', array( 'description' => $h1 ) ),
					$f( 'hero.subtitle', 'Subtítulo' ),
					$f( 'hero.text', 'Texto', 'textarea' ),
					$f( 'hero.image_id', 'Foto', 'media', $half ),
					$f( 'hero.cta.label', 'Email de contacto', 'text', array( 'paths' => array( 'hero.cta', 'closing.cta' ), 'transform' => 'email_cta', 'description' => 'Se usa en los botones de la portada y del cierre.' ) ),
				) ),
				array( 'title' => 'Características', 'fields' => $cards( 'features', 6, 'Característica' ) ),
				array( 'title' => 'Cierre (antes del pie)', 'fields' => array(
					$f( 'closing.title', 'Título' ), $f( 'closing.text', 'Texto', 'textarea' ),
					$f( 'closing.destinations', 'Destinos (línea debajo del texto)' ), $f( 'closing.image_id', 'Foto', 'media', $half ),
				) ),
			),
		),
		'contacto'            => array(
			'adapter'  => 'lauke_get_contact_page',
			'sections' => array(
				array( 'title' => 'Formulario', 'fields' => array(
					$f( 'intro.eyebrow', 'Antetítulo' ), $f( 'intro.title', 'Título', 'text', array( 'description' => $h1 ) ), $f( 'intro.lead', 'Texto', 'textarea' ),
				) ),
				array( 'title' => 'Contacto directo', 'description' => 'Emails, teléfono y dirección se editan en Ajustes del sitio.', 'fields' => array(
					$f( 'direct.eyebrow', 'Antetítulo' ), $f( 'direct.title', 'Título' ),
					$f( 'direct.note.title', 'Recuadro: título' ), $f( 'direct.note.text', 'Recuadro: texto', 'textarea' ),
				) ),
				array( 'title' => 'Estamos para ayudarte', 'fields' => array(
					$f( 'help.eyebrow', 'Antetítulo' ), $f( 'help.title', 'Título' ), $f( 'help.text', 'Texto', 'textarea' ),
				) ),
				array( 'title' => '¿Preferís hablar? (llamada)', 'fields' => array(
					$f( 'call.image_id', 'Foto', 'media', $half ), $f( 'call.eyebrow', 'Antetítulo' ), $f( 'call.title', 'Título' ),
					$f( 'call.text', 'Texto', 'textarea' ), $f( 'call.label', 'Botón: texto' ),
				) ),
			),
		),
	);
	foreach ( $schema as &$page ) {
		foreach ( $page['sections'] as &$section ) {
			foreach ( $section['fields'] as &$field ) {
				$field['name'] = 'pagina_' . str_replace( '.', '_', $field['path'] );
			}
		}
	}
	unset( $page, $section, $field );
	return $schema;
}

function lauke_array_get( array $data, string $path ) {
	foreach ( explode( '.', $path ) as $key ) {
		if ( ! is_array( $data ) || ! array_key_exists( $key, $data ) ) {
			return null;
		}
		$data = $data[ $key ];
	}
	return $data;
}

/** Asigna solo si la ruta existe (no crea estructura que la plantilla no espera). */
function lauke_array_set( array &$data, string $path, $value ): void {
	$ref  = &$data;
	$keys = explode( '.', $path );
	$last = array_pop( $keys );
	foreach ( $keys as $key ) {
		if ( ! is_array( $ref ) || ! array_key_exists( $key, $ref ) || ! is_array( $ref[ $key ] ) ) {
			return;
		}
		$ref = &$ref[ $key ];
	}
	if ( is_array( $ref ) && array_key_exists( $last, $ref ) ) {
		$ref[ $last ] = $value;
	}
}

/** Valor guardado en la página → valor para el adaptador, o null si no corresponde reemplazar. */
function lauke_page_field_value( array $field, $raw ) {
	if ( '' === $raw || null === $raw || array() === $raw ) {
		return null;
	}
	switch ( $field['transform'] ?? $field['type'] ) {
		case 'media':
			return wp_attachment_is_image( (int) $raw ) ? (int) $raw : null;
		case 'paragraphs':
			$parts = array_values( array_filter( array_map( 'trim', preg_split( '/\R\s*\R/', (string) $raw ) ) ) );
			return $parts ?: null;
		case 'lines':
			$lines = array_values( array_filter( array_map( 'trim', preg_split( '/\R/', (string) $raw ) ) ) );
			return $lines ?: null;
		case 'url':
			$url = esc_url_raw( trim( (string) $raw ) );
			return '' !== $url ? $url : null;
		case 'email_cta':
			$email = sanitize_email( (string) $raw );
			return is_email( $email ) ? array( 'label' => $email, 'url' => 'mailto:' . $email ) : null;
		default:
			return (string) $raw;
	}
}

/**
 * Aplica los campos de la página sobre el array del adaptador. Lo usa cada adaptador al final:
 * `return lauke_page_overrides( 'slug', array( … ) );`
 */
function lauke_page_overrides( string $slug, array $data ): array {
	if ( ! empty( $GLOBALS['lauke_page_raw'] ) ) {
		return $data; // texto de fondo del admin: lo de hoy, sin reemplazos
	}
	$schema = lauke_page_sections()[ $slug ] ?? null;
	$page   = $schema ? get_page_by_path( $slug ) : null;
	if ( ! $page ) {
		return $data;
	}
	foreach ( $schema['sections'] as $section ) {
		foreach ( $section['fields'] as $field ) {
			$value = lauke_page_field_value( $field, get_post_meta( $page->ID, $field['name'], true ) );
			if ( null === $value ) {
				continue;
			}
			foreach ( $field['paths'] ?? array( $field['path'] ) as $path ) {
				if ( 'email_cta' === ( $field['transform'] ?? '' ) ) {
					$current = lauke_array_get( $data, $path );
					lauke_array_set( $data, $path, array_merge( is_array( $current ) ? $current : array(), $value ) );
				} else {
					lauke_array_set( $data, $path, $value );
				}
			}
		}
	}
	return $data;
}

/** Lo que muestra hoy cada campo (sin reemplazos): texto de fondo / foto actual en el admin. */
function lauke_page_defaults( string $slug ): array {
	$schema = lauke_page_sections()[ $slug ] ?? null;
	if ( ! $schema || ! is_callable( $schema['adapter'] ) ) {
		return array();
	}
	$GLOBALS['lauke_page_raw'] = true;
	try {
		$data = (array) call_user_func( $schema['adapter'] );
	} finally {
		$GLOBALS['lauke_page_raw'] = false;
	}
	$out = array();
	foreach ( $schema['sections'] as $section ) {
		foreach ( $section['fields'] as $field ) {
			$value = lauke_array_get( $data, $field['path'] );
			$out[ $field['name'] ] = is_array( $value ) ? implode( 'lines' === ( $field['transform'] ?? '' ) ? "\n" : "\n\n", array_map( 'strval', $value ) ) : $value;
		}
	}
	return $out;
}

// Registro en el motor de contenido (programon-content): un recuadro por sección en "Editar página".
add_filter( 'programon_content_pages', static function ( array $pages ): array {
	foreach ( lauke_page_sections() as $slug => $page ) {
		$pages[ $slug ] = array(
			'notice'      => 'Esta página se arma con las secciones de abajo. Cada campo muestra de fondo lo que se ve hoy en la web: si lo dejás vacío, se mantiene. Los textos nuevos se ven en español en las versiones en inglés y portugués hasta traducirlos en TranslatePress (Traducir el sitio).',
			'hide_editor' => true,
			'defaults'    => static fn() => lauke_page_defaults( $slug ),
			'sections'    => array_map( static function ( array $section ): array {
				$section['fields'] = array_map( static fn( array $field ): array => array_intersect_key( $field, array_flip( array( 'name', 'label', 'type', 'description', 'min_width', 'orientation' ) ) ), $section['fields'] );
				return $section;
			}, $page['sections'] ),
		);
	}
	return $pages;
} );
