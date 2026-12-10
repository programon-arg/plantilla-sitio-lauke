<?php
/**
 * Adaptadores de páginas institucionales: Traslados (/traslados-privados/, Figma "Traslados Privados") y
 * Quiénes somos (/acerca-de-lauke/, Figma "Quiénes somos"). Textos de Figma; equipo y flota desde el admin
 * (CPT `equipo` y `flota`, lauke-content-model). Decisiones 2026-10-13: CONTENT-MODEL › Institucionales.
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'lauke_migrated_pages', function ( array $pages ): array {
	$pages['traslados-privados'] = 'page-traslados.php';
	$pages['acerca-de-lauke']    = 'page-quienes-somos.php';
	return $pages;
} );

/** Publicados de un CPT simple (equipo, flota) en el orden del campo "Orden". */
function lauke_ordered_posts( string $type ): array {
	return get_posts( array(
		'post_type'   => $type,
		'post_status' => 'publish',
		'numberposts' => -1,
		'orderby'     => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
	) );
}

/** Flota: [{name,type,image_id}]. */
function lauke_get_fleet(): array {
	return array_map( static fn( WP_Post $p ): array => array(
		'id'       => $p->ID,
		'name'     => html_entity_decode( get_the_title( $p ) ),
		// Nombre para el formulario de cotización: nombre + tipo (hay dos "Mercedes Benz Sprinter").
		'label'    => trim( html_entity_decode( get_the_title( $p ) ) . ( lauke_plain( get_post_meta( $p->ID, 'tipo', true ) ) ? ' · ' . lauke_plain( get_post_meta( $p->ID, 'tipo', true ) ) : '' ) ),
		// Comodidades marcadas en el admin (TR8), traducibles.
		'amenities' => array_map( 'lauke_fleet_amenity_label', lauke_checked_options( get_post_meta( $p->ID, 'comodidades', true ) ) ),
		'type'     => lauke_plain( get_post_meta( $p->ID, 'tipo', true ) ),
		'image_id' => (int) get_post_thumbnail_id( $p ),
		// Capacidad (revisión cliente #1, TR5): máximo de pasajeros y una línea por combinación de equipaje.
		'max'      => absint( get_post_meta( $p->ID, 'pasajeros', true ) ),
		'luggage'  => array_values( array_filter( array_map( 'lauke_plain', preg_split( '/\R/', (string) get_post_meta( $p->ID, 'equipaje', true ) ) ) ) ),
	), lauke_ordered_posts( 'flota' ) );
}

/** Equipo: [{name,role,image_id,alt}]. */
function lauke_get_team(): array {
	return array_map( static function ( WP_Post $p ): array {
		$name  = html_entity_decode( get_the_title( $p ) );
		$image = (int) get_post_thumbnail_id( $p );
		$alt   = $image ? trim( (string) get_post_meta( $image, '_wp_attachment_image_alt', true ) ) : '';
		return array(
			'name'     => $name,
			'role'     => lauke_plain( get_post_meta( $p->ID, 'rol', true ) ),
			'image_id' => $image,
			/* translators: %s: nombre */
			'alt'      => '' !== $alt ? $alt : sprintf( __( 'Retrato de %s', 'lauke-tours' ), $name ),
		);
	}, lauke_ordered_posts( 'equipo' ) );
}

/** Comodidad de un vehículo (se guarda en español) en el idioma de la página. */
function lauke_fleet_amenity_label( string $value ): string {
	return array(
		'Aire acondicionado'           => __( 'Aire acondicionado', 'lauke-tours' ),
		'Calefacción'                  => __( 'Calefacción', 'lauke-tours' ),
		'Wi-Fi'                        => __( 'Wi-Fi', 'lauke-tours' ),
		'Cargadores USB'               => __( 'Cargadores USB', 'lauke-tours' ),
		'Asientos reclinables'         => __( 'Asientos reclinables', 'lauke-tours' ),
		'Amplio espacio para equipaje' => __( 'Amplio espacio para equipaje', 'lauke-tours' ),
		'Silla para bebé (a pedido)'   => __( 'Silla para bebé (a pedido)', 'lauke-tours' ),
		'Agua de cortesía'             => __( 'Agua de cortesía', 'lauke-tours' ),
	)[ $value ] ?? $value;
}

/*
 * Formulario de traslados: campo opcional "Vehículo" con la flota (TR7). Las tarjetas de la flota llegan con
 * ?vehiculo=ID y lo dejan elegido. Sin elegir, el equipo recomienda.
 */
add_filter( 'lauke_consultas_forms', static function ( array $defs ): array {
	if ( empty( $defs['traslado']['fields'] ) || ! post_type_exists( 'flota' ) ) {
		return $defs;
	}
	$options = array_column( lauke_get_fleet(), 'label' );
	if ( ! $options ) {
		return $defs;
	}
	$field  = array( 'vehiculo' => array( 'label' => __( 'Vehículo', 'lauke-tours' ), 'type' => 'select', 'required' => false, 'empty' => __( 'Que me recomienden', 'lauke-tours' ), 'options' => $options ) );
	$fields = $defs['traslado']['fields'];
	$at     = array_search( 'nombre', array_keys( $fields ), true );
	$defs['traslado']['fields'] = false === $at ? $fields + $field : array_slice( $fields, 0, $at, true ) + $field + array_slice( $fields, $at, null, true );
	return $defs;
} );

/** /traslados-privados/ */
function lauke_get_transfers_page(): array {
	$form_url = static fn( string $route ): string => add_query_arg( 'recorrido', $route, get_permalink() ) . '#consulta-traslado';

	// Cada recorrido llega al formulario con su origen/destino precargado (?recorrido=).
	$routes = array(
		'aeropuerto' => array(
			'title'    => __( 'Aeropuerto y ciudad', 'lauke-tours' ),
			'text'     => sprintf( /* translators: %s: destino */ __( 'Traslados desde y hacia el aeropuerto de %s, coordinados con tu horario de llegada o partida.', 'lauke-tours' ), lauke_destino() ),
			'image_id' => lauke_site_image( 'traslados_recorrido_1' ),
			'defaults' => array( 'origen' => sprintf( /* translators: %s: destino */ __( 'Aeropuerto de %s', 'lauke-tours' ), lauke_destino() ) ),
		),
		'bodegas'    => array(
			'title'    => __( 'Bodegas de Mendoza', 'lauke-tours' ),
			'text'     => __( 'Transporte privado para visitar las mejores bodegas de la región con comodidad y sin preocuparte por el camino.', 'lauke-tours' ),
			'image_id' => lauke_site_image( 'traslados_recorrido_2' ),
			'defaults' => array( 'destino' => __( 'Bodegas de Mendoza', 'lauke-tours' ) ),
		),
		'santiago'   => array(
			'title'    => __( 'Mendoza · Santiago', 'lauke-tours' ),
			'text'     => __( 'Traslados privados entre Mendoza y Santiago de Chile, adaptados a las necesidades de cada viaje.', 'lauke-tours' ),
			'image_id' => lauke_site_image( 'traslados_recorrido_3' ),
			'defaults' => array( 'destino' => __( 'Santiago de Chile', 'lauke-tours' ) ),
		),
	);
	// phpcs:ignore WordPress.Security.NonceVerification -- solo precarga del formulario
	$picked   = isset( $_GET['recorrido'] ) ? sanitize_key( wp_unslash( $_GET['recorrido'] ) ) : '';
	$defaults = $routes[ $picked ]['defaults'] ?? array();
	// "Cotizar este vehículo" (TR7): ?vehiculo=ID deja elegido ese vehículo en el formulario.
	$vehicle = isset( $_GET['vehiculo'] ) ? absint( $_GET['vehiculo'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	foreach ( $vehicle ? lauke_get_fleet() : array() as $v ) {
		if ( $v['id'] === $vehicle ) {
			$defaults['vehiculo'] = $v['label'];
		}
	}

	$form = lauke_get_consult_form( 'traslado', array( 'defaults' => $defaults ) ); // con el origen de la marca blanca
	if ( $form ) {
		$form['note'] = __( 'La cotización y el vehículo quedan sujetos a disponibilidad.', 'lauke-tours' );
	}

	return lauke_page_overrides( 'traslados-privados', array(
		'breadcrumb' => array(
			array( 'label' => __( 'Inicio', 'lauke-tours' ), 'url' => home_url( '/' ) ),
			array( 'label' => __( 'Traslados privados', 'lauke-tours' ), 'url' => '' ),
		),
		'hero'       => array(
			'eyebrow'  => __( 'Tu viaje empieza en el camino', 'lauke-tours' ),
			'title'    => sprintf( /* translators: %s: destino */ __( 'Traslados privados en %s', 'lauke-tours' ), lauke_destino() ), // = H1 actual
			'lead'     => __( 'Desde el aeropuerto, por la ciudad, entre bodegas o hasta Santiago de Chile. Coordinamos cada recorrido para que viajes con seguridad, puntualidad y confort.', 'lauke-tours' ),
			'image_id' => lauke_site_image( 'traslados_hero' ),
			'badge'    => array( 'title' => sprintf( /* translators: %s: destino */ __( 'Te esperamos en %s', 'lauke-tours' ), lauke_destino() ), 'text' => __( 'Un servicio coordinado de principio a fin.', 'lauke-tours' ) ),
			'cta'      => array( 'label' => __( 'Cotizar mi traslado', 'lauke-tours' ), 'url' => '#consulta-traslado' ),
			'whatsapp' => array( 'label' => __( 'Hablar por WhatsApp', 'lauke-tours' ), 'url' => lauke_whatsapp_url() ),
		),
		// Textos e íconos de la revisión del cliente #1 (TR1).
		'features'   => array(
			array( 'icon' => 'headset', 'title' => __( 'Soporte local 24/7', 'lauke-tours' ), 'text' => __( 'Dos oficinas físicas en Mendoza y asistencia permanente en tu viaje.', 'lauke-tours' ) ),
			array( 'icon' => 'van', 'title' => __( 'Flota propia para todo grupo', 'lauke-tours' ), 'text' => __( 'Unidades modernas desde parejas hasta delegaciones y grupos grandes.', 'lauke-tours' ) ),
			array( 'icon' => 'translate', 'title' => __( 'Choferes bilingües', 'lauke-tours' ), 'text' => __( 'Conductores de turismo profesionales (español, inglés, portugués).', 'lauke-tours' ) ),
			array( 'icon' => 'route', 'title' => __( 'Traslados 100% a medida', 'lauke-tours' ), 'text' => __( 'Recorridos personalizados por ciudad, bodegas, alta montaña o Chile.', 'lauke-tours' ) ),
		),
		'routes'     => array(
			'eyebrow' => __( 'Elegí tu recorrido', 'lauke-tours' ),
			'title'   => __( '¿A dónde te llevamos?', 'lauke-tours' ),
			'lead'    => __( 'Servicios flexibles para resolver cada etapa de tu viaje.', 'lauke-tours' ),
			'items'   => array_map( static fn( $key, $r ) => $r + array( 'url' => $form_url( $key ) ), array_keys( $routes ), $routes ),
		),
		'quote'      => array(
			'eyebrow' => __( 'Cotización personalizada', 'lauke-tours' ),
			'title'   => __( 'Contanos tu recorrido', 'lauke-tours' ),
			'text'    => __( 'Completá los datos principales y nuestro equipo te ayuda a elegir el vehículo y la opción más conveniente.', 'lauke-tours' ),
			'points'  => array( __( 'Respuesta a la brevedad', 'lauke-tours' ), __( 'Asesoramiento de un equipo local', 'lauke-tours' ), __( 'Sin compromiso', 'lauke-tours' ) ),
			'form'    => $form,
		),
		'fleet'      => array(
			'eyebrow' => __( 'Viajá con comodidad', 'lauke-tours' ),
			'title'   => __( 'Conocé nuestra flota', 'lauke-tours' ),
			'items'   => lauke_get_fleet(),
			'note'    => __( 'La reserva garantiza un vehículo de la categoría correspondiente, sujeto a disponibilidad de la agencia.', 'lauke-tours' ),
		),
		'reasons'    => array(
			'eyebrow' => __( 'Viajá tranquilo', 'lauke-tours' ),
			'title'   => __( 'Por qué elegir Lauke', 'lauke-tours' ),
			'items'   => array(
				array( 'icon' => 'user', 'title' => __( 'Atención personalizada', 'lauke-tours' ), 'text' => __( 'Adaptamos el servicio a las necesidades específicas de cada viaje.', 'lauke-tours' ) ),
				array( 'icon' => 'clock', 'title' => __( 'Puntualidad garantizada', 'lauke-tours' ), 'text' => __( 'Coordinamos horarios precisos para que llegues a destino a tiempo.', 'lauke-tours' ) ),
				array( 'icon' => 'van', 'title' => __( 'Comodidad asegurada', 'lauke-tours' ), 'text' => __( 'Viajá sin preocupaciones en vehículos modernos.', 'lauke-tours' ) ),
				array( 'icon' => 'shield-check', 'title' => __( 'Conductores profesionales', 'lauke-tours' ), 'text' => __( 'Un equipo preparado para ofrecer seguridad y confianza en cada trayecto.', 'lauke-tours' ) ),
				array( 'icon' => 'headset', 'title' => __( 'Asistencia integral', 'lauke-tours' ), 'text' => __( 'Estamos disponibles para acompañarte antes y durante el traslado.', 'lauke-tours' ) ),
				array( 'icon' => 'tag', 'title' => __( 'Precio competitivo', 'lauke-tours' ), 'text' => __( 'Tarifas claras con una buena relación entre servicio y valor.', 'lauke-tours' ) ),
			),
		),
		'closing'    => array(
			'image_id' => lauke_site_image( 'traslados_cierre' ),
			'eyebrow'  => __( 'Nos ocupamos del camino', 'lauke-tours' ),
			'title'    => __( 'Tu traslado, resuelto antes de llegar', 'lauke-tours' ),
			'text'     => __( 'Decinos cuándo y a dónde viajás. Nosotros coordinamos el resto.', 'lauke-tours' ),
			'cta'      => array( 'label' => __( 'Cotizar traslado', 'lauke-tours' ), 'url' => '#consulta-traslado' ),
		),
	) );
}

/** /acerca-de-lauke/ — textos de la página actual (iguales a Figma). */
function lauke_get_about_page(): array {
	$cat = static fn( string $slug ): string => ( $t = get_term_by( 'slug', $slug, 'product_cat' ) ) ? (string) get_term_link( $t ) : '';
	$page = static fn( string $slug ): string => ( $p = get_page_by_path( $slug ) ) ? (string) get_permalink( $p ) : '';

	return lauke_page_overrides( 'acerca-de-lauke', array(
		'breadcrumb' => array(
			array( 'label' => __( 'Inicio', 'lauke-tours' ), 'url' => home_url( '/' ) ),
			array( 'label' => __( 'Quiénes somos', 'lauke-tours' ), 'url' => '' ),
		),
		'eyebrow'    => __( 'Acerca de Lauke', 'lauke-tours' ),
		'title'      => __( 'Quiénes somos', 'lauke-tours' ),
		'intro'      => array(
			__( 'Somos Lauke Tours, una empresa nacida en Mendoza con una idea clara: hacer que viajar sea simple, inspirador y auténtico.', 'lauke-tours' ),
			__( 'Diseñamos experiencias que conectan a las personas con los paisajes, sabores y culturas de cada destino. Lo hacemos con pasión, compromiso y una mirada local que valora los pequeños detalles.', 'lauke-tours' ),
			__( 'Hoy estamos en Mendoza, Bariloche y Ushuaia, y seguimos creciendo con una convicción: cada viaje puede ser inolvidable si se lo vive con cercanía y confianza. Por eso, pensamos cada servicio para que vos solo tengas que disfrutar.', 'lauke-tours' ),
		),
		// Foto al lado del texto (revisión del cliente #1, S1): la del equipo u oficina, de Ajustes del sitio › Quiénes somos.
		// Mientras no la carguen, una foto de Mendoza (bodega al atardecer) para que no quede el hueco.
		'intro_image' => (int) apply_filters( 'lauke_about_intro_image', (int) ( ( (array) get_option( 'lauke_ajustes', array() ) )['quienes_somos_foto'] ?? 0 ) ?: lauke_site_image( 'quienes_somos_intro' ) ),
		// Franja de foto (antes el velero; el cliente pidió cordillera o viñedos) con la frase de la cultura.
		'culture'    => array(
			'image_id' => lauke_site_image( 'quienes_somos_franja' ),
			'title'    => __( 'Una mirada local, para vivir cada destino', 'lauke-tours' ),
		),
		// Cultura, misión y visión como tres tarjetas iguales (S1).
		'mission'    => array(
			array( 'title' => __( 'Nuestra cultura', 'lauke-tours' ), 'text' => __( 'Somos un equipo joven, curioso y apasionado por el turismo. Creemos que viajar transforma, y trabajamos para que cada experiencia deje una huella positiva. Nos mueve el deseo de compartir lo que amamos de cada destino, con cercanía y atención real a las personas.', 'lauke-tours' ) ),
			array( 'title' => __( 'Nuestra misión', 'lauke-tours' ), 'text' => __( 'Brindar experiencias turísticas enfocadas en las necesidades de los clientes, destacándonos en el conocimiento del destino, nuestra rapidez de respuesta y asesoramiento confiable.', 'lauke-tours' ) ),
			array( 'title' => __( 'Nuestra visión', 'lauke-tours' ), 'text' => __( 'Consolidarnos como empresa de turismo en los principales destinos de Argentina.', 'lauke-tours' ) ),
		),
		// Los 5 servicios, una línea cada uno (S1). Sin rotación automática: exigiría un botón de pausa (WCAG 2.2.2).
		'offers'     => array(
			'title' => __( '¿Qué ofrecemos?', 'lauke-tours' ),
			'items' => array(
				array( 'icon' => 'adventure', 'title' => __( 'Tours', 'lauke-tours' ), 'text' => sprintf( /* translators: %s: destino */ __( 'Vino, aventura y montaña en toda %s.', 'lauke-tours' ), lauke_destino() ), 'url' => home_url( '/todos/' ) ),
				array( 'icon' => 'route', 'title' => __( 'Paquetes', 'lauke-tours' ), 'text' => __( 'Viajes completos con alojamiento, tours y traslados.', 'lauke-tours' ), 'url' => (string) get_post_type_archive_link( 'paquetes' ) ),
				array( 'icon' => 'bed', 'title' => __( 'Hoteles', 'lauke-tours' ), 'text' => __( 'Alojamientos elegidos para cada estilo de viaje.', 'lauke-tours' ), 'url' => (string) apply_filters( 'lauke_hotels_site_url', 'https://hoteles.lauketours.com/' ) ),
				array( 'icon' => 'van', 'title' => __( 'Traslados', 'lauke-tours' ), 'text' => __( 'Del aeropuerto a tu hotel, a bodegas o a Chile.', 'lauke-tours' ), 'url' => $page( 'traslados-privados' ) ),
				array( 'icon' => 'car', 'title' => __( 'Alquiler de autos', 'lauke-tours' ), 'text' => __( 'Las principales rentadoras, para recorrer a tu ritmo.', 'lauke-tours' ), 'url' => $page( 'alquiler-de-autos' ) ),
			),
		),
		'values'     => array(
			'title' => __( 'Nuestros valores', 'lauke-tours' ),
			'items' => array(
				array( 'title' => __( 'Simpleza', 'lauke-tours' ), 'text' => __( 'En Lauke hacemos que lo simple sea un valor. Nos esforzamos por ordenar lo que es complejo, para que todo fluya con claridad: desde cómo se reserva una excursión hasta cómo nos comunicamos entre nosotros. Apostamos a procesos ágiles, respuestas claras y decisiones prácticas, que nos permitan enfocarnos en lo que importa: crear experiencias memorables sin enredos. La simpleza está en cómo trabajamos cada día, en cómo resolvemos y en cómo acompañamos al turista.', 'lauke-tours' ) ),
				array( 'title' => __( 'Colaboración', 'lauke-tours' ), 'text' => __( 'En Lauke, colaborar no es solo una forma de trabajar, es una forma de ser. Nos gusta ayudarnos, compartir lo que sabemos y estar disponibles para el otro. Valoramos el compañerismo, la escucha activa y la comunicación abierta. Sabemos que los mejores resultados surgen cuando trabajamos en equipo, en un ambiente de respeto, buena energía y ganas de crecer juntos. La colaboración se vive todos los días, en los pequeños gestos y en los grandes desafíos.', 'lauke-tours' ) ),
				array( 'title' => __( 'Confiabilidad', 'lauke-tours' ), 'text' => __( 'La confianza se gana con hechos, y en Lauke nos tomamos eso muy en serio. Cumplimos lo que prometemos, respondemos con claridad y actuamos con responsabilidad en cada paso. Conocemos en profundidad los destinos que ofrecemos porque creemos que solo se puede recomendar lo que se conoce. Preferimos decir “no” antes que arriesgar la experiencia de un cliente. Para los turistas, los compañeros y nuestros aliados, ser parte de Lauke es saber que pueden contar con nosotros.', 'lauke-tours' ) ),
				array( 'title' => __( 'Vocación de servicio', 'lauke-tours' ), 'text' => __( 'Nos gusta servir. En Lauke disfrutamos acompañar a cada turista con calidez, atención y compromiso real. Estamos siempre atentos para escuchar, anticiparnos y resolver lo que haga falta. Nuestra actitud de servicio no es solo hacia quienes nos visitan, también está presente en cómo nos relacionamos internamente: nos cuidamos, nos ayudamos y estamos disponibles para el otro. Respondemos de forma ágil, inmediata y confiable, porque sabemos que cada detalle cuenta en la construcción de una experiencia inolvidable.', 'lauke-tours' ) ),
			),
		),
		'team'       => array(
			'eyebrow' => __( 'Las personas detrás de cada viaje', 'lauke-tours' ),
			'title'   => __( 'Nuestro equipo', 'lauke-tours' ),
			'items'   => lauke_get_team(),
		),
		// Cierre antes del pie (S1): mismo bloque que el home.
		'cta'        => array(
			'eyebrow'   => __( '¿Listo para planificar tu viaje?', 'lauke-tours' ),
			'title'     => __( 'Hablá con un experto local.', 'lauke-tours' ),
			'image_id'  => lauke_site_image( 'traslados_cierre' ),
			'primary'   => array( 'label' => __( 'Encontrá tu experiencia', 'lauke-tours' ), 'url' => home_url( '/todos/' ) ),
			'secondary' => array( 'label' => __( 'Escribinos por WhatsApp', 'lauke-tours' ), 'url' => lauke_whatsapp_url() ),
		),
	) );
}

/**
 * /alquiler-de-autos/ (reemplaza la página Elementor #5150; sin diseño en Figma: se arma con piezas existentes).
 * Contenido de la página anterior tal cual: motor de reservas de BookingCars (iframe), 3 beneficios y preguntas
 * frecuentes. URL del motor filtrable por si cambia.
 */
add_filter( 'lauke_migrated_pages', function ( array $pages ): array {
	$pages['alquiler-de-autos'] = 'page-alquiler-de-autos.php';
	return $pages;
} );

function lauke_get_car_rental_page(): array {
	return lauke_page_overrides( 'alquiler-de-autos', array(
		'breadcrumb' => array(
			array( 'label' => __( 'Inicio', 'lauke-tours' ), 'url' => home_url( '/' ) ),
			array( 'label' => __( 'Alquiler de autos', 'lauke-tours' ), 'url' => '' ),
		),
		'title'      => __( 'Alquiler de autos', 'lauke-tours' ),
		'engine'     => array(
			'url'   => (string) apply_filters( 'lauke_car_rental_engine_url', 'https://mendozatours.bookingcars.com' ),
			'title' => __( 'Buscador de alquiler de autos', 'lauke-tours' ),
		),
		'benefits'   => array(
			array( 'icon' => 'calendar-x', 'title' => __( 'Reservas adaptables', 'lauke-tours' ), 'text' => __( 'Nuestras reservas pueden ser modificadas o canceladas sin costo adicional hasta 48 horas antes de la recogida.', 'lauke-tours' ) ),
			array( 'icon' => 'tag', 'title' => __( 'Transparencia en los precios', 'lauke-tours' ), 'text' => __( 'Conoces exactamente lo que estás pagando, sin cargos sorpresa.', 'lauke-tours' ) ),
			array( 'icon' => 'shield-check', 'title' => __( 'Igualamos el precio', 'lauke-tours' ), 'text' => __( '¿Encontraste la misma oferta a un precio más económico? Nosotros igualamos esa tarifa.', 'lauke-tours' ) ),
		),
		'faq'        => array(
			'title' => __( 'Preguntas frecuentes', 'lauke-tours' ),
			'items' => array(
				array( 'question' => __( '¿Cuáles son los requisitos para alquilar un auto?', 'lauke-tours' ), 'answer' => __( '<ul><li>Ser mayor de 25 años.</li><li>Presentar DNI o pasaporte.</li><li>Tener licencia de conducir física vigente.</li><li>Poseer una tarjeta de crédito a nombre del conductor, con límite para el depósito de garantía. Tené en cuenta que si vas a viajar al exterior, tu tarjeta debe ser Internacional.</li></ul><p>Importante: Lleva impreso el voucher de la reserva. No serán aceptadas las tarjetas de crédito de terceros o no emitidas por instituciones bancarias.</p>', 'lauke-tours' ) ),
				array( 'question' => __( '¿Cuál es la edad mínima para poder alquilar un auto?', 'lauke-tours' ), 'answer' => __( '<p>La edad mínima para alquiler una auto es 21 años. La mayoría de las compañías de alquiler de vehículos exigen que el conductor sea mayor de 25 años. Si el conductor tiene entre 21 y 24 años de edad, es posible que tenga que abonar una tasa adicional. Comunicate con nosotros para averiguar cuáles son las compañías que no cobran este adicional.</p>', 'lauke-tours' ) ),
				array( 'question' => __( '¿Puedo alquilar un auto sin tener tarjeta de crédito?', 'lauke-tours' ), 'answer' => __( '<p>Al recoger el vehículo en la compañía de alquiler es obligatorio presentar una tarjeta de crédito, a nombre del titular de la reserva, que sea válida, emitida por una institución bancaria y con un límite disponible suficiente para el depósito de garantía.</p><p><strong>ATENCIÓN:</strong> Si el titular de la reserva no tiene una tarjeta de crédito a su nombre, la compañía de alquiler no le entregará el vehículo y perderá la reserva.</p>', 'lauke-tours' ) ),
				array( 'question' => __( '¿Es necesario el permiso de conducir internacional para alquilar un auto?', 'lauke-tours' ), 'answer' => __( '<p>La nueva Licencia Nacional de Conducir que salió en marzo de 2017 te permite manejar por los 149 países suscriptos a la convención de Ginebra de 1949. De todas maneras, recomendamos presentar licencia internacional para destinos donde utilicen otro alfabeto, como por ejemplo China o Arabia y también en aquellos donde las reglas de manejo sean diferentes, como Reino Unido o Hong Kong.</p>', 'lauke-tours' ) ),
				array( 'question' => __( '¿Qué documentos debo presentar para recoger mi vehículo?', 'lauke-tours' ), 'answer' => __( '<ul><li>Voucher impreso.</li><li>Licencia de conducir física vigente.</li><li>Pasaporte o DNI.</li><li>Tarjeta de crédito internacional a nombre del titular de la reserva y con límite disponible para el depósito de garantía.</li></ul>', 'lauke-tours' ) ),
				array( 'question' => __( '¿Puede conducir otra persona que no sea yo?', 'lauke-tours' ), 'answer' => __( '<p>Solo si contratas la opción de “Conductor Adicional”. De lo contrario, el único habilitado para conducir es el titular de la reserva.</p><p>Atención: muchas de nuestras tarifas incluyen un conductor adicional gratis!</p>', 'lauke-tours' ) ),
			),
		),
	) );
}


/*
 * Páginas legales (Políticas y legales, Términos y condiciones, Privacidad; revisión del cliente #1, L1–L2) y
 * Medios de pago (L3): antes en Elementor. Las legales toman el texto de la página (el que publicaba Elementor, editable
 * en WordPress), limpio y con una escala tipográfica pareja; con 3 o más secciones, un índice.
 */
add_filter( 'lauke_migrated_pages', static function ( array $pages ): array {
	foreach ( array( 'politicas-y-legales', 'terminos-y-condiciones', 'politica-de-privacidad' ) as $slug ) {
		$pages[ $slug ] = 'page-legal.php';
	}
	$pages['medios-de-pago'] = 'page-medios-de-pago.php';
	return $pages;
} );

/** Contenido de una página legal: HTML limpio, índice y última actualización. */
function lauke_get_legal_page( WP_Post $post ): array {
	$html = (string) $post->post_content;
	$html = preg_replace( '#<(style|script)\b[^>]*>.*?</\1>#is', '', $html );
	$html = preg_replace( '#<h1\b([^>]*)>(.*?)</h1>#is', '<h2>$2</h2>', $html ); // un solo H1: el título de la página
	$html = wp_kses( $html, array(
		'h2' => array(), 'h3' => array(), 'h4' => array(), 'p' => array(), 'br' => array(), 'ul' => array(), 'ol' => array(), 'li' => array(),
		'strong' => array(), 'b' => array(), 'em' => array(), 'i' => array(), 'a' => array( 'href' => true ), 'blockquote' => array(),
		'table' => array(), 'thead' => array(), 'tbody' => array(), 'tr' => array(), 'th' => array(), 'td' => array(),
	) );
	$html = preg_replace( '#<(p|li|h2|h3|h4|strong|b|em|i)>(\s|&nbsp;|\xc2\xa0)*</\1>#u', '', $html );
	$html = preg_replace( "/\n{3,}/", "\n\n", trim( $html ) );
	$html = wpautop( $html );
	// Índice: anclas en los H2.
	$toc = array();
	$html = preg_replace_callback( '#<h2>(.*?)</h2>#is', static function ( $m ) use ( &$toc ) {
		$text  = trim( wp_strip_all_tags( $m[1] ) );
		$id    = sanitize_title( $text ) ?: 'seccion-' . ( count( $toc ) + 1 );
		$toc[] = array( 'id' => $id, 'label' => $text );
		return '<h2 id="' . esc_attr( $id ) . '">' . $m[1] . '</h2>';
	}, $html );
	return array(
		'breadcrumb' => array(
			array( 'label' => __( 'Inicio', 'lauke-tours' ), 'url' => home_url( '/' ) ),
			array( 'label' => html_entity_decode( get_the_title( $post ) ), 'url' => '' ),
		),
		'eyebrow'    => __( 'Información legal', 'lauke-tours' ),
		'title'      => html_entity_decode( get_the_title( $post ) ),
		/* translators: %s: fecha */
		'updated'    => sprintf( __( 'Última actualización: %s', 'lauke-tours' ), date_i18n( _x( 'j \\d\\e F \\d\\e Y', 'fecha del voucher (formato PHP)', 'lauke-tours' ), strtotime( $post->post_modified ) ) ),
		'toc'        => count( $toc ) >= 3 ? $toc : array(),
		'html'       => $html,
	);
}

/** /medios-de-pago/ (L3): logos por grupo, transferencia y Prex, con los textos de la página anterior. */
function lauke_get_payments_page(): array {
	$bank = lauke_bank_transfer_lines();
	return array(
		'breadcrumb' => array(
			array( 'label' => __( 'Inicio', 'lauke-tours' ), 'url' => home_url( '/' ) ),
			array( 'label' => __( 'Medios de pago', 'lauke-tours' ), 'url' => '' ),
		),
		'eyebrow'    => __( 'Pagá como prefieras', 'lauke-tours' ),
		'title'      => __( 'Medios de pago', 'lauke-tours' ),
		'lead'       => __( 'Monitoreamos todos los pagos, brindando seguridad absoluta.', 'lauke-tours' ),
		'note'       => __( 'Los medios disponibles al pagar dependen de la moneda que elijas en el sitio.', 'lauke-tours' ),
		'groups'     => lauke_payment_methods(),
		'extras'     => array_values( array_filter( array(
			array( 'icon' => 'card', 'title' => __( 'Dinero disponible en Mercado Pago', 'lauke-tours' ), 'lines' => array( __( 'Pagá con el saldo de tu cuenta de Mercado Pago.', 'lauke-tours' ) ) ),
			$bank ? array( 'icon' => 'shield-check', 'title' => __( 'Transferencia bancaria', 'lauke-tours' ), 'lines' => $bank, 'copy' => true ) : null,
			array( 'icon' => 'phone', 'title' => 'Prex', 'lines' => array( __( 'Transferí Prex a Prex o con tu CVU de forma simple y rápida.', 'lauke-tours' ) ) ),
		) ) ),
		'whatsapp'   => lauke_whatsapp_url(),
	);
}

/**
 * /tu-viaje-a-medida/ (handoff §7.9; reemplaza la página Elementor #16349, lo último que necesitaba Elementor). Sin
 * pantalla en Figma: textos y fotos de la página actual, con la composición de Traslados (hero + 4 características +
 * cierre). "Agenda una reunión" abre el Calendly del equipo, como hoy.
 */
add_filter( 'lauke_migrated_pages', function ( array $pages ): array {
	$pages['tu-viaje-a-medida'] = 'page-tu-viaje-a-medida.php';
	return $pages;
} );

function lauke_get_custom_trip_page(): array {
	$meeting = array(
		'label' => __( 'Agenda una reunión', 'lauke-tours' ),
		'url'   => 'https://calendly.com/kllanos-lauketours/30min',
	);
	return lauke_page_overrides( 'tu-viaje-a-medida', array(
		'breadcrumb' => array(
			array( 'label' => __( 'Inicio', 'lauke-tours' ), 'url' => home_url( '/' ) ),
			array( 'label' => __( 'Tu viaje a medida', 'lauke-tours' ), 'url' => '' ),
		),
		'hero'       => array(
			'title'    => __( 'Tu viaje a medida', 'lauke-tours' ),
			'subtitle' => __( 'Soñado por vos, planificado por expertos', 'lauke-tours' ),
			'text'     => sprintf( /* translators: %s: destino */ __( 'En Lauke Tours diseñamos tu viaje combinando respuesta rápida, conocimiento local y propuestas a medida. Te ayudamos a descubrir lo mejor de %s, adaptando cada experiencia a tus gustos, tiempos y presupuesto. Con nuestro equipo, cada detalle está pensado para que disfrutes sin estrés y con la tranquilidad de contar con expertos que viven y aman este destino.', 'lauke-tours' ), lauke_destino() ),
			'image_id' => lauke_site_image( 'viaje_a_medida' ),
			'cta'      => $meeting,
		),
		'features'   => array(
			array( 'icon' => 'headset', 'title' => __( 'Atención rápida y cercana', 'lauke-tours' ), 'text' => __( 'Resolvemos tus consultas con agilidad y acompañamiento constante.', 'lauke-tours' ) ),
			array( 'icon' => 'pin', 'title' => __( 'Conocimiento local experto', 'lauke-tours' ), 'text' => sprintf( /* translators: %s: destino */ __( 'Te guiamos con recomendaciones auténticas de quienes viven en %s.', 'lauke-tours' ), lauke_destino() ) ),
			array( 'icon' => 'route', 'title' => __( 'Experiencias a tu medida', 'lauke-tours' ), 'text' => __( 'Diseñamos propuestas adaptadas a tus intereses, tiempos y presupuesto.', 'lauke-tours' ) ),
			array( 'icon' => 'shield-check', 'title' => __( 'Viaje sin estrés', 'lauke-tours' ), 'text' => __( 'Nos ocupamos de cada detalle para que solo disfrutes.', 'lauke-tours' ) ),
		),
		'closing'    => array(
			'image_id' => lauke_site_image( 'traslados_cierre' ),
			'title'    => __( 'Tu viaje, a otro nivel', 'lauke-tours' ),
			'text'     => sprintf( /* translators: %s: destino */ __( 'Descubrí %s con propuestas únicas, pensadas para vos en cada detalle.', 'lauke-tours' ), lauke_destino() ),
			'cta'      => $meeting,
		),
	) );
}

/**
 * Gestión de viajes corporativos (/viajes-corporativos/): textos del PDF del cliente "Gestión de viajes corporativos"
 * (2026-11-16), sin diseño propio. Fotos de la biblioteca: ejecutivo manejando hacia la cordillera (#9954) y Sheraton
 * Mendoza de noche (#19000). Contacto: el email de reservas del PDF.
 */
add_filter( 'lauke_migrated_pages', static function ( array $pages ): array {
	$pages['viajes-corporativos'] = 'page-viajes-corporativos.php';
	return $pages;
} );

function lauke_get_corporate_page(): array {
	$email = 'reservas@lauketours.com';
	$cta   = array( 'label' => $email, 'url' => 'mailto:' . $email );
	return lauke_page_overrides( 'viajes-corporativos', array(
		'breadcrumb' => array(
			array( 'label' => __( 'Inicio', 'lauke-tours' ), 'url' => home_url( '/' ) ),
			array( 'label' => __( 'Viajes corporativos', 'lauke-tours' ), 'url' => '' ),
		),
		'hero'       => array(
			'title'    => __( 'Gestión de viajes corporativos', 'lauke-tours' ),
			'subtitle' => __( 'Soluciones personalizadas para empresas, con respuesta ágil y conocimiento local', 'lauke-tours' ),
			'text'     => __( 'En Lauke Tours entendemos que en el mundo corporativo, el tiempo y la confianza son fundamentales. Por eso ofrecemos un servicio ágil y personalizado, con respuesta inmediata ante cualquier requerimiento.', 'lauke-tours' ),
			'image_id' => lauke_site_image( 'corporativo' ),
			'cta'      => $cta,
		),
		'features'   => array(
			array( 'icon' => 'route', 'title' => __( 'Agilidad en la coordinación', 'lauke-tours' ), 'text' => __( 'Centralizamos la gestión de reservas, traslados y eventos, reduciendo tiempos operativos y simplificando procesos para su equipo.', 'lauke-tours' ) ),
			array( 'icon' => 'shield-check', 'title' => __( 'Confiabilidad y seguridad', 'lauke-tours' ), 'text' => __( 'Ofrecemos asesoramiento transparente y soluciones confiables, asegurando que cada viaje o servicio corporativo se desarrolle sin contratiempos.', 'lauke-tours' ) ),
			array( 'icon' => 'sliders', 'title' => __( 'Flexibilidad y soluciones a medida', 'lauke-tours' ), 'text' => __( 'Nos adaptamos a las necesidades de cada empresa, creando experiencias y servicios personalizados que garantizan la mejor experiencia para sus colaboradores y clientes.', 'lauke-tours' ) ),
			array( 'icon' => 'headset', 'title' => __( 'Respuesta inmediata y atención personalizada', 'lauke-tours' ), 'text' => __( 'Contamos con un equipo disponible para atender cualquier requerimiento de forma ágil y directa, garantizando soluciones rápidas en todo momento.', 'lauke-tours' ) ),
			array( 'icon' => 'luggage', 'title' => __( 'Gestión integral de logística en destino', 'lauke-tours' ), 'text' => __( 'Coordinación de alojamiento, alimentación y transporte local para proyectos de larga duración o en locaciones remotas.', 'lauke-tours' ) ),
			array( 'icon' => 'clock', 'title' => __( 'Asistencia 24/7, los 365 días del año', 'lauke-tours' ), 'text' => __( 'Disponibilidad total para atender urgencias, cambios o consultas, las 24 horas del día y los 365 días del año. Porque sabemos que los viajes corporativos no tienen horarios.', 'lauke-tours' ) ),
		),
		'closing'    => array(
			'image_id'     => lauke_site_image( 'corporativo_cierre' ),
			'title'        => __( 'Por qué elegir a Lauke Tours para gestionar sus reservas corporativas', 'lauke-tours' ),
			'text'         => __( 'Nuestra misión es hacer que cada viaje corporativo sea simple y efectivo, ofreciendo experiencias adaptadas a las necesidades de cada cliente, con conocimiento local, rapidez en la gestión y un asesoramiento siempre confiable.', 'lauke-tours' ),
			'destinations' => __( 'Mendoza · Ushuaia · Bariloche · Salta · Iguazú', 'lauke-tours' ),
			'cta'          => $cta,
		),
	) );
}
