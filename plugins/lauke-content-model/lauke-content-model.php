<?php
/**
 * Plugin Name: Lauke Content Model
 * Description: Modelo de contenido del sitio (CPTs, taxonomías y campos) para Programon Content. EJEMPLO tomado de Mendoza Tours: adaptarlo a cada sitio. Paquetes, Blog, Bodegas, Hoteles, Reseñas, campos de tours (productos) y Ajustes del sitio.
 * Version: 0.1.0
 * Requires Plugins: programon-content
 * Author: Programon
 */

defined( 'ABSPATH' ) || exit;

/*
 * Replica exacta de la config de JetEngine (wp_jet_post_types / wp_jet_taxonomies) relevada el 2026-10-03.
 * Mientras Jet esté activo, Jet registra el CPT (Programon no re-registra si ya existe);
 * `takeover_jet` hace que los campos los edite/guarde Programon en vez de Jet.
 */
add_filter( 'programon_content_config', static function ( array $config ): array {
	$text = static fn( string $name, string $label ) => array( 'name' => $name, 'label' => $label, 'type' => 'text' );

	$config['post_types']['paquetes'] = array(
		'takeover_jet' => true,
		'box_title'    => __( 'Datos del paquete', 'lauke-content-model' ),
		'register'     => array(
			'label'        => 'Paquetes',
			'labels'       => array( 'name' => 'Paquetes', 'singular_name' => 'Paquetes' ),
			'public'       => true,
			'show_in_rest' => true,
			'has_archive'  => true,
			'rewrite'      => array( 'slug' => 'paquetes', 'with_front' => false ),
			'menu_icon'    => 'dashicons-archive',
			'supports'     => array( 'title', 'editor', 'thumbnail', 'revisions' ),
		),
		'fields'       => array(
			$text( 'precio', 'Precio' ),
			$text( 'dias', 'Días' ),
			$text( 'atributo', 'Atributo destacado' ),
			$text( 'subtitulo', 'Subtítulo' ),
			array( 'name' => 'galeria', 'label' => 'Galería de imágenes', 'type' => 'gallery', 'format' => 'both' ),
			array(
				'name'   => 'itinerario',
				'label'  => 'Itinerario',
				'type'   => 'repeater',
				'fields' => array(
					array( 'name' => 'item', 'label' => 'Título del día / tramo', 'type' => 'text' ),
					array( 'name' => 'item-extended', 'label' => 'Detalle', 'type' => 'wysiwyg' ),
				),
			),
			array(
				'name'   => 'que-incluye-el-paquete',
				'label'  => 'Qué incluye el paquete',
				'type'   => 'repeater',
				'fields' => array( $text( 'item', 'Ítem' ), $text( 'item-description', 'Descripción' ) ),
			),
			array(
				'name'   => 'que-no-incluye-el-paquete',
				'label'  => 'Qué NO incluye el paquete',
				'type'   => 'repeater',
				'fields' => array( $text( 'item', 'Ítem' ), $text( 'item-description', 'Descripción' ) ),
			),
			array(
				'name'   => 'informacion-adicional',
				'label'  => 'Información adicional',
				'type'   => 'repeater',
				'fields' => array( $text( 'item', 'Ítem' ) ),
			),
			array( 'name' => 'politicas-de-cancelacion', 'label' => 'Políticas de cancelación', 'type' => 'wysiwyg' ),
		),
	);

	$config['post_types']['blog'] = array(
		'takeover_jet' => true,
		'box_title'    => __( 'Datos de la nota', 'lauke-content-model' ),
		'register'     => array(
			'label'        => 'Blog',
			'labels'       => array( 'name' => 'Blog', 'singular_name' => 'Blog' ),
			'public'       => true,
			'show_in_rest' => true,
			'has_archive'  => true,
			'rewrite'      => array( 'slug' => 'blog', 'with_front' => false ),
			'menu_icon'    => 'dashicons-welcome-write-blog',
			'supports'     => array( 'title', 'editor', 'thumbnail', 'revisions' ),
		),
		// Decisión 2026-10-03: sin `fecha-de-publicacion` (texto de Jet, vacío y sin uso; vale la fecha
		// del post). Subtítulo y resumen: vacíos hoy, pendientes de validar con el diseño nuevo.
		'fields'       => array(
			$text( 'subtitulo', 'Subtítulo' ),
			$text( 'resumen-del-blog', 'Resumen del blog' ),
		),
	);


	$config['post_types']['hoteles'] = array(
		'takeover_jet' => true,
		'box_title'    => __( 'Datos del hotel', 'lauke-content-model' ),
		'register'     => array(
			'label'        => 'Hoteles',
			'labels'       => array( 'name' => 'Hoteles', 'singular_name' => 'Hoteles' ),
			'public'       => true,
			'show_in_rest' => true,
			'has_archive'  => true,
			'rewrite'      => array( 'slug' => 'hoteles', 'with_front' => false ),
			'menu_icon'    => 'dashicons-building',
			'supports'     => array( 'title', 'editor', 'thumbnail', 'revisions' ),
		),
		'fields'       => array(
			// Marca blanca (decisión 2026-10-07, PLAN-HOTELES-MARCA-BLANCA): la landing se activa por hotel.
			array(
				'name'        => 'landing_activa',
				'label'       => 'Landing de marca blanca',
				'description' => 'Si es "Sí", la página del hotel es la landing para huéspedes (logo, colores y tours del hotel) y la reserva sigue con su marca hasta el pago. Si no, es una ficha simple del directorio de hoteles.',
				'type'        => 'select',
				'empty_label' => 'No',
				'options'     => array( 'yes' => 'Sí' ),
			),
			// Aviso de venta al hotel (2026-11-17): un email por reserva pagada desde la landing (theme, inc/data/hotels.php).
			array(
				'name'        => 'email_avisos',
				'label'       => 'Email para avisos de venta',
				'description' => 'Recibe un aviso por cada reserva pagada desde la landing (tour, fecha, viajeros y nombre del titular; sin precios ni datos de contacto). Varios: separados por coma. Vacío = no se envía.',
				'type'        => 'text',
			),
			array( 'name' => 'logo', 'label' => 'Logo', 'type' => 'media', 'format' => 'id' ),
			// Sin `default`: Jet sugería ff9d18, pero el snippet de marca blanca (Code Snippets #6) solo
			// aplica color si el hotel tiene `hex`; precargarlo cambiaría hoteles sin marca propia.
			// Se conserva la clave `hex` (la lee el snippet mientras siga el theme anterior).
			array(
				'name'        => 'hex',
				'label'       => 'Color principal',
				'description' => 'Botones y detalles de la landing y la reserva. Vacío (botón "Borrar") = colores de Lauke.',
				'type'        => 'color', // se guarda como Jet: 6 caracteres sin #
			),
			array(
				'name'        => 'color_acento',
				'label'       => 'Color de acento',
				'description' => 'Opcional: botones al pasar el mouse. Vacío = una variante del color principal.',
				'type'        => 'color',
			),
			array(
				'name'        => 'color_texto',
				'label'       => 'Color del texto sobre el color principal',
				'description' => 'Opcional: texto de los botones. Vacío = blanco o negro, el que se lea mejor. Si el color elegido no se lee bien (contraste AA), se usa el automático.',
				'type'        => 'color',
			),
			array( 'name' => 'banner-desktop', 'label' => 'Banner desktop', 'type' => 'media', 'format' => 'both' ),
			array( 'name' => 'banner-mobile', 'label' => 'Banner mobile', 'type' => 'media', 'format' => 'both' ),
			array( 'name' => 'galeria', 'label' => 'Galería', 'type' => 'gallery', 'format' => 'both' ),
			$text( 'url', 'URL de reserva' ),
			array( 'name' => 'rating', 'label' => 'Rating (estrellas)', 'type' => 'number', 'min' => 1, 'max' => 5 ),
			$text( 'ciudad', 'Dirección / ciudad' ),
			array( 'name' => 'tours-relacionados', 'label' => 'Tours relacionados', 'description' => 'En el orden en que se muestran. Arrastrá para reordenar.', 'type' => 'posts', 'post_type' => array( 'product' ) ),
		),
	);

	// Tours = productos de Woo. Réplica de la caja de Jet "Informacion - Tours" (meta-1), mismo orden,
	// + `servicio-de-recoleccion` (decisión 2026-10-03). Sin `descripcion`, `precio`, `descuento-especial`
	// ni `itinerario-ampliado` (decisión 2026-10-06: sin uso en el front; la descripción real es el
	// contenido del producto y el precio lo da YITH). Sus datos quedan en la DB.
	$config['post_types']['product'] = array(
		'takeover_jet' => true,
		'box_title'    => __( 'Información del tour', 'lauke-content-model' ),
		'fields'       => array(
			array( 'name' => 'reservable', 'label' => 'Reservable', 'description' => 'Si es "Sí", se reserva con el calendario de YITH; si no, la ficha muestra la consulta por WhatsApp.', 'type' => 'select', 'options' => array( 'yes' => 'Sí', 'no' => 'No' ) ),
			array( 'name' => 'tag', 'label' => 'Tag inferior', 'description' => 'Etiqueta que aparece en la imagen de la tarjeta del tour.', 'type' => 'text' ),
			array( 'name' => 'tipo-de-tour', 'label' => 'Tipo de tour', 'type' => 'select', 'options' => array( 'Grupal', 'Privado' ) ),
			array( 'name' => 'descripcion-corta', 'label' => 'Descripción corta', 'description' => 'Subtítulo de la ficha, debajo del título. Si está vacío, no se muestra.', 'type' => 'text' ),
			array( 'name' => 'galeria', 'label' => 'Galería', 'type' => 'gallery', 'format' => 'url' ),
			array( 'name' => 'dias-de-salida', 'label' => 'Días de salida', 'type' => 'checkboxes', 'options' => array( 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo', 'Todos los días' ) ),
			$text( 'horario', 'Horario' ),
			$text( 'duracion', 'Duración' ),
			array( 'name' => 'idioma', 'label' => 'Idiomas', 'type' => 'checkboxes', 'options' => array( 'Español', 'Inglés', 'Portugués' ) ),
			array(
				// Pick-up en el hotel (revisión del cliente #1, T4): se agrega "No incluye" (2026-10-26).
				'name'        => 'servicio-de-recoleccion',
				'label'       => 'Pick-up en el hotel',
				'description' => 'Se muestra en los datos clave de la ficha, con un ícono de auto. "Sin dato" = no se muestra.',
				'type'        => 'select',
				'empty_label' => 'Sin dato (no se muestra)',
				'options'     => array(
					'incluido'    => 'Incluye pick-up en el hotel',
					'no-incluido' => 'No incluye pick-up',
					'consultar'   => 'Pick-up disponible, consultar',
				),
			),
			$text( 'edades-permitidas', 'Edades permitidas' ),
			array( 'name' => 'itinerario', 'label' => 'Itinerario', 'type' => 'repeater', 'fields' => array( $text( 'itinerario', 'Paso' ) ) ),
			array( 'name' => 'que-incluye-el-tour', 'label' => '¿Qué incluye el tour?', 'type' => 'repeater', 'fields' => array( $text( 'incluido', 'Ítem' ) ) ),
			array( 'name' => 'que-incluye-no-el-tour', 'label' => '¿Qué NO incluye el tour?', 'type' => 'repeater', 'fields' => array( $text( 'no_incluido', 'Ítem' ) ) ),
			array( 'name' => 'por-que-reservar-este-tour', 'label' => '¿Por qué reservar este tour?', 'type' => 'repeater', 'fields' => array( $text( 'razon', 'Razón' ) ) ),
			array( 'name' => 'tips', 'label' => 'Información adicional (tips)', 'type' => 'repeater', 'fields' => array( $text( 'tips', 'Ítem' ) ) ),
			array(
				'name'   => 'preguntas-frecuentes',
				'label'  => 'Preguntas frecuentes',
				'type'   => 'repeater',
				'fields' => array( $text( 'pregunta', 'Pregunta' ), array( 'name' => 'respuesta', 'label' => 'Respuesta', 'type' => 'textarea' ) ),
			),
			array( 'name' => 'politicas-de-cancelacion', 'label' => 'Políticas de cancelación', 'type' => 'wysiwyg' ),
			array( 'name' => 'video_youtube', 'label' => 'Video de YouTube', 'description' => 'Pegá el enlace del video (youtube.com/watch?v=…, youtu.be/… o youtube.com/shorts/…). Se muestra en la galería de la ficha, en el primer recuadro de la derecha, y se abre al tocarlo. Si también hay un archivo de video, se usa este.', 'type' => 'text' ),
			array( 'name' => 'video', 'label' => 'Video (archivo)', 'description' => 'Archivo de video (.mp4). Se muestra en la galería de la ficha. Preferí el enlace de YouTube: carga más rápido.', 'type' => 'media', 'format' => 'url', 'library' => 'video' ),
		),
	);

	// Reseñas globales (decisión 2026-10-03): antes estaban cargadas a mano en el home de Elementor.
	// Sin páginas propias: se muestran en el home y en las fichas de tour.
	$config['post_types']['resenas'] = array(
		'box_title' => __( 'Reseña', 'lauke-content-model' ),
		'register'  => array(
			'label'              => 'Reseñas',
			'labels'             => array(
				'name'                  => 'Reseñas',
				'singular_name'         => 'Reseña',
				'add_new_item'          => 'Agregar reseña',
				'edit_item'             => 'Editar reseña',
				'featured_image'        => 'Foto de la persona',
				'set_featured_image'    => 'Elegir foto',
				'remove_featured_image' => 'Quitar foto',
			),
			'public'             => false,
			'publicly_queryable' => false,
			'show_ui'            => true,
			'show_in_rest'       => false,
			'menu_icon'          => 'dashicons-star-filled',
			'supports'           => array( 'title', 'thumbnail', 'page-attributes' ),
		),
		'fields'    => array(
			array( 'name' => 'texto', 'label' => 'Texto de la reseña', 'type' => 'textarea' ),
			array( 'name' => 'puntuacion', 'label' => 'Estrellas (1 a 5)', 'type' => 'number', 'min' => 1, 'max' => 5, 'default' => 5 ),
			array( 'name' => 'idioma', 'label' => 'Idioma', 'description' => 'Se muestra en la versión del sitio en ese idioma.', 'type' => 'select', 'options' => array( 'es' => 'Español', 'en' => 'Inglés', 'pt' => 'Portugués' ), 'default' => 'es' ),
		),
	);

	// Equipo (decisión 2026-10-13; handoff §10 TeamMember): antes armado a mano en Elementor (/acerca-de-lauke/).
	// Se muestra en "Quiénes somos" en el orden del campo "Orden"; un borrador no se muestra.
	$config['post_types']['equipo'] = array(
		'box_title' => __( 'Persona del equipo', 'lauke-content-model' ),
		'register'  => array(
			'label'              => 'Equipo',
			'labels'             => array(
				'name'                  => 'Equipo',
				'singular_name'         => 'Persona',
				'add_new_item'          => 'Agregar persona',
				'edit_item'             => 'Editar persona',
				'featured_image'        => 'Foto',
				'set_featured_image'    => 'Elegir foto',
				'remove_featured_image' => 'Quitar foto',
			),
			'public'             => false,
			'publicly_queryable' => false,
			'show_ui'            => true,
			'show_in_rest'       => false,
			'menu_icon'          => 'dashicons-groups',
			'supports'           => array( 'title', 'thumbnail', 'page-attributes' ),
		),
		'fields'    => array(
			array( 'name' => 'rol', 'label' => 'Rol', 'description' => 'Ej.: Ejecutiva de Reservas.', 'type' => 'text' ),
		),
	);

	// Flota de traslados (decisión 2026-10-13): antes un carrusel de JetElements en /traslados-privados/.
	$config['post_types']['flota'] = array(
		'box_title' => __( 'Vehículo', 'lauke-content-model' ),
		'register'  => array(
			'label'              => 'Flota',
			'labels'             => array(
				'name'                  => 'Flota',
				'singular_name'         => 'Vehículo',
				'add_new_item'          => 'Agregar vehículo',
				'edit_item'             => 'Editar vehículo',
				'featured_image'        => 'Foto (fondo transparente o claro)',
				'set_featured_image'    => 'Elegir foto',
				'remove_featured_image' => 'Quitar foto',
			),
			'public'             => false,
			'publicly_queryable' => false,
			'show_ui'            => true,
			'show_in_rest'       => false,
			'menu_icon'          => 'dashicons-car',
			'supports'           => array( 'title', 'thumbnail', 'page-attributes' ),
		),
		'fields'    => array(
			array( 'name' => 'tipo', 'label' => 'Tipo', 'description' => 'Se muestra arriba del nombre. Ej.: Auto, Van, Hasta 15 pasajeros.', 'type' => 'text' ),
			// Capacidad (revisión del cliente #1, TR5).
			array( 'name' => 'pasajeros', 'label' => 'Máximo de pasajeros', 'description' => 'Solo el número. Se muestra como "Hasta N pasajeros".', 'type' => 'text' ),
			array( 'name' => 'equipaje', 'label' => 'Equipaje', 'description' => 'Una línea por combinación. Ej.: Con equipaje: 3 pasajeros con 2 valijas medianas.', 'type' => 'textarea' ),
			// Comodidades (revisión del cliente #1, TR8): lista genérica; se marcan las de cada vehículo y se muestran como etiquetas.
			array( 'name' => 'comodidades', 'label' => 'Comodidades', 'description' => 'Se muestran como etiquetas en la tarjeta del vehículo.', 'type' => 'checkboxes', 'options' => array( 'Aire acondicionado', 'Calefacción', 'Wi-Fi', 'Cargadores USB', 'Asientos reclinables', 'Amplio espacio para equipaje', 'Silla para bebé (a pedido)', 'Agua de cortesía' ) ),
		),
	);

	// Slider de promociones del home (Figma: sección de piezas entre categorías y tours). Antes: widget "Slides" de
	// Elementor en el home (#18737), una versión desktop y otra mobile.
	$config['post_types']['promociones'] = array(
		'box_title' => __( 'Promoción', 'lauke-content-model' ),
		'register'  => array(
			'label'              => 'Promociones',
			'labels'             => array(
				'name'                  => 'Promociones',
				'singular_name'         => 'Promoción',
				'add_new_item'          => 'Agregar promoción',
				'edit_item'             => 'Editar promoción',
				'featured_image'        => 'Imagen para computadora (horizontal)',
				'set_featured_image'    => 'Elegir imagen',
				'remove_featured_image' => 'Quitar imagen',
			),
			'public'             => false,
			'publicly_queryable' => false,
			'show_ui'            => true,
			'show_in_rest'       => false,
			'menu_icon'          => 'dashicons-megaphone',
			'supports'           => array( 'title', 'thumbnail', 'page-attributes' ),
		),
		'fields'    => array(
			array( 'name' => 'imagen_mobile', 'label' => 'Imagen para celular (vertical)', 'description' => 'Si está vacía, en celular se usa la de computadora. Si solo hay imagen de celular, la promo no se muestra en computadora.', 'type' => 'media', 'format' => 'id' ),
			array( 'name' => 'enlace', 'label' => 'Enlace', 'description' => 'A dónde lleva la pieza (tour, categoría o WhatsApp). Vacío = sin enlace.', 'type' => 'text' ),
			array( 'name' => 'texto_alternativo', 'label' => 'Texto de la pieza', 'description' => 'Lo que dice la imagen, para lectores de pantalla y buscadores. Ej.: "Experiencia Clos de Chacras y Entre Cielos, de julio a septiembre, desde $190.700".', 'type' => 'text' ),
		),
	);

	$taxonomy = static fn( string $slug, string $name, string $object_type ) => array(
		'object_type' => array( $object_type ),
		'register'    => array(
			'labels'       => array( 'name' => $name ),
			'public'       => true,
			'show_in_rest' => true,
			'hierarchical' => false,
			'query_var'    => false, // Jet: query_var vacío → reglas con taxonomy=…&term=…
			'rewrite'      => array( 'slug' => $slug, 'with_front' => false ),
		),
	);
	// Contenido de cada categoría de tours (decisión 2026-10-06): antes vivía en las plantillas Elementor
	// de archivo de producto. Se muestra en el catálogo (título/bajada arriba; texto y FAQ debajo de la grilla).
	$config['taxonomies']['product_cat'] = array(
		'box_title' => __( 'Página de la categoría en el sitio', 'lauke-content-model' ),
		'fields'    => array(
			array( 'name' => 'titulo', 'label' => 'Título de la página', 'description' => 'H1 del catálogo de esta categoría (p.ej. "Tours de vinos en Mendoza"). Vacío = nombre de la categoría.', 'type' => 'text' ),
			array( 'name' => 'bajada', 'label' => 'Bajada', 'type' => 'text' ),
			array( 'name' => 'imagen', 'label' => 'Imagen', 'description' => 'Se usa en accesos a esta categoría (p.ej. "Viví Mendoza a tu manera").', 'type' => 'media', 'format' => 'id' ),
			array( 'name' => 'contenido', 'label' => 'Texto de la categoría', 'description' => 'Se muestra debajo de los tours. Podés usar subtítulos.', 'type' => 'wysiwyg' ),
			array(
				'name'   => 'preguntas',
				'label'  => 'Preguntas frecuentes',
				'type'   => 'repeater',
				'fields' => array( $text( 'pregunta', 'Pregunta' ), array( 'name' => 'respuesta', 'label' => 'Respuesta', 'type' => 'wysiwyg' ) ),
			),
		),
	);

	$config['taxonomies']['categoria-del-blog']  = $taxonomy( 'categoria-del-blog', 'Categoría del blog', 'blog' );
	// Zonas de los tours (2026-11-02): lo último que registraba JetEngine. Mismos argumentos que Jet (#2): jerárquica,
	// /ubicaciones/{zona}/ sin la jerarquía en la URL. Sin Jet, /ubicaciones/… daba 404 y los tours perdían la zona.
	$config['taxonomies']['ubicaciones'] = array(
		'object_type' => array( 'product' ),
		'register'    => array(
			'labels'            => array( 'name' => 'Ubicaciones', 'singular_name' => 'Ubicación' ),
			'public'            => true,
			'show_in_rest'      => true,
			'show_in_nav_menus' => true,
			'show_admin_column' => false,
			'hierarchical'      => true,
			'query_var'         => false, // Jet: query_var vacío → reglas con taxonomy=…&term=…
			'rewrite'           => array( 'slug' => 'ubicaciones', 'with_front' => false, 'hierarchical' => false ),
		),
	);

	// "Ajustes del sitio": datos de contacto y marca que usa todo el theme (antes fijos en el código).
	// Los `default` son los valores que el sitio usaba (handoff §13 y footer Elementor #5137); se guardan
	// una sola vez como valor inicial.
	$opt = static fn( string $name, string $label, string $default, string $description = '' ) => array_filter( array( 'name' => $name, 'label' => $label, 'type' => 'text', 'default' => $default, 'description' => $description ), static fn( $v ) => '' !== $v );
	$config['options_pages']['lauke-ajustes'] = array(
		'option'     => 'lauke_ajustes',
		'page_title' => __( 'Ajustes del sitio', 'lauke-content-model' ),
		'capability' => 'manage_options',
		'icon'       => 'dashicons-admin-site-alt3',
		'position'   => 81,
		'sections'   => array(
			array(
				'title'       => __( 'WhatsApp y teléfono', 'lauke-content-model' ),
				'description' => __( 'Los botones "Hablá con un experto local", "Consultar disponibilidad" y las consultas de tours y paquetes abren este WhatsApp.', 'lauke-content-model' ),
				'fields'      => array(
					$opt( 'whatsapp_numero', 'Número de WhatsApp', '', 'Solo números, con código de país y sin el +. Ej.: 5492615886994.' ),
					$opt( 'telefono_visible', 'Teléfono, como se muestra en el pie', '+54 9 261 588 6994' ),
					$opt( 'whatsapp_mensaje', 'Mensaje inicial de WhatsApp', '¡Hola! Les escribo desde la web.', 'Texto que aparece escrito al abrir la conversación desde una ficha o un paquete.' ),
				),
			),
			array(
				'title'  => __( 'Emails', 'lauke-content-model' ),
				'fields' => array(
					$opt( 'email_reservas', 'Email de reservas', 'reservas@lauketours.com', 'También recibe el "Botón de arrepentimiento".' ),
					$opt( 'email_administracion', 'Email de administración', 'administracion@lauketours.com' ),
					// Voucher (pedido del cliente 2026-11-04): bloque "Atención y contacto directo" y emergencias en destino.
					$opt( 'horario_atencion', 'Horario de atención', 'Lunes a domingo de 07:30 a 20:00 hs.' ),
					$opt( 'telefonos_emergencia', 'Teléfonos de emergencia en destino (24 hs)', '+54 9 261 2050528, +54 9 261 5267200', 'Separados por coma. Se muestran en el voucher, solo para pasajeros en destino.' ),
				),
			),
			array(
				'title'  => __( 'Dirección', 'lauke-content-model' ),
				'fields' => array(
					$opt( 'direccion', 'Dirección', '' ),
					$opt( 'mapa_url', 'Enlace al mapa', 'https://maps.app.goo.gl/yuWRZAYg96VnVwKW7', 'Enlace de Google Maps al que lleva la dirección.' ),
				),
			),
			array(
				'title'  => __( 'Quiénes somos', 'lauke-content-model' ),
				'fields' => array(
					// Foto al lado del texto inicial (revisión del cliente #1, S1): la del equipo u oficina. Vacía → foto de Mendoza.
					array( 'name' => 'quienes_somos_foto', 'label' => 'Foto del equipo u oficina', 'type' => 'media', 'format' => 'id', 'description' => 'Se muestra al lado del texto de "Quiénes somos". Si está vacía, se usa una foto de Mendoza.' ),
				),
			),
			array(
				'title'       => __( 'Pie del sitio y redes', 'lauke-content-model' ),
				'description' => __( 'Dejá un campo vacío para que no se muestre.', 'lauke-content-model' ),
				'fields'      => array(
					array( 'name' => 'logo_pie', 'label' => 'Logo del pie (versión para fondo oscuro)', 'type' => 'media', 'format' => 'id', 'default' => '10093', 'description' => 'Si está vacío se usa el logo principal (Apariencia › Personalizar).' ),
					$opt( 'razon_social', 'Razón social', 'Lauke SRL', 'Se muestra en el voucher.' ),
					$opt( 'legajo_evt', 'Legajo EVT N°', '17883' ),
					$opt( 'instagram', 'Instagram', 'https://www.instagram.com/lauke.tours/' ),
					$opt( 'facebook', 'Facebook', 'https://www.facebook.com/profile.php?id=100083604391080' ),
				),
			),
			array(
				'title'       => __( 'Home', 'lauke-content-model' ),
				'description' => __( 'Opiniones de Google (sección "Ya lo vivieron con nosotros") y preguntas frecuentes del home. Las reseñas se cargan en Reseñas.', 'lauke-content-model' ),
				'fields'      => array(
					// Foto del hero (2026-11-03: el cliente quiere probar otra). Vacía = la de siempre (Paisaje Mendoza).
					array( 'name' => 'home_hero_imagen', 'label' => 'Foto principal del home', 'description' => 'Horizontal, al menos 1920 px de ancho y liviana (WebP o JPG optimizado, idealmente menos de 400 KB). El texto va encima con un oscurecimiento. Vacía = la foto de siempre.', 'type' => 'media', 'format' => 'id' ),
					// Pestañas de tours del home por etiqueta (revisión del cliente #1, C1): "Nieve" solo en temporada.
					array( 'name' => 'home_pestana_nieve', 'label' => 'Pestaña "Nieve" en los tours del home', 'description' => 'Mostrarla en temporada de nieve. Las pestañas salen de las etiquetas de los tours (Productos › Etiquetas).', 'type' => 'select', 'options' => array( 'si' => 'Mostrar', 'no' => 'Ocultar' ), 'default' => 'si' ),
					$opt( 'google_puntuacion', 'Puntuación en Google', '4.8', 'Se actualiza a mano. Ej.: 4.8' ),
					$opt( 'google_opiniones', 'Cantidad de opiniones en Google', '955' ),
					$opt( 'google_url', 'Enlace a las opiniones en Google', '' ),
					array(
						'name'    => 'faq_home',
						'label'   => 'Preguntas frecuentes del home',
						'type'    => 'repeater',
						'fields'  => array( array( 'name' => 'pregunta', 'label' => 'Pregunta', 'type' => 'text' ), array( 'name' => 'respuesta', 'label' => 'Respuesta', 'type' => 'wysiwyg' ) ),
						// Sin valores por defecto: cada sitio carga sus preguntas (en Mendoza, las 7 del home anterior).
						'default' => array(),
					),
				),
			),
			array(
				'title'  => __( 'Medios de pago', 'lauke-content-model' ),
				'fields' => array(
					// Página /medios-de-pago/ (revisión del cliente #1, L3). Datos tal cual estaban en la página de Elementor.
					array( 'name' => 'transferencia_datos', 'label' => 'Datos para transferencia bancaria', 'type' => 'textarea', 'default' => "BBVA Cuenta Corriente en Pesos 237-035286/0\nCBU 0170237020000003528606\nCUIT 30-71637811-6", 'description' => 'Una línea por dato. Se muestran en la página Medios de pago.' ),
				),
			),
			array(
				'title'       => __( 'Botón "Empresas"', 'lauke-content-model' ),
				'description' => __( 'Enlace "Empresas" de la barra superior, en todas las páginas. Dejá el enlace vacío para no mostrarlo.', 'lauke-content-model' ),
				'fields'      => array(
					// Antes: popup Elementor #16459 "Botón Flotante Empresas".
					$opt( 'empresas_texto', 'Texto del botón', 'Empresas' ),
					$opt( 'empresas_url', 'Enlace', 'https://lauketours.com/' ),
				),
			),
		),
	);

	return $config;
} );

add_filter( 'enter_title_here', static function ( string $text, WP_Post $post ): string {
	return 'resenas' === $post->post_type ? __( 'Nombre de quien opina', 'lauke-content-model' ) : $text;
}, 10, 2 );

/*
 * Reglas al subir imágenes, para todo el sitio (pedido 2026-11-19). WordPress achica lo que pasa de 2560 px y Smush
 * comprime y sirve WebP, así que el peso casi no llega al visitante; el riesgo real son formatos que el navegador no
 * muestra (TIFF, BMP, HEIC…) y archivos enormes que tardan o se cortan al subir. Solo imágenes: PDF, videos, etc. no
 * se tocan. Máximo filtrable con `lauke_max_image_upload` (bytes).
 */
add_filter( 'wp_handle_upload_prefilter', static function ( array $file ): array {
	if ( ! empty( $file['error'] ) || empty( $file['tmp_name'] ) ) {
		return $file;
	}
	$ext   = strtolower( (string) pathinfo( (string) $file['name'], PATHINFO_EXTENSION ) );
	$check = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'] );
	$type  = (string) ( $check['type'] ?: ( $file['type'] ?? '' ) );
	if ( ! str_starts_with( $type, 'image/' ) && ! in_array( $ext, array( 'heic', 'heif', 'tif', 'tiff', 'bmp', 'avif', 'ico' ), true ) ) {
		return $file;
	}
	if ( ! in_array( $type, array( 'image/jpeg', 'image/png', 'image/webp', 'image/gif' ), true ) ) {
		/* translators: %s: extensión del archivo */
		$file['error'] = sprintf( __( 'El formato %s no se ve bien en la web. Exportá la imagen como JPG (o PNG / WebP) y volvé a subirla.', 'lauke-content-model' ), strtoupper( $ext ?: $type ) );
		return $file;
	}
	$max = (int) apply_filters( 'lauke_max_image_upload', 10 * MB_IN_BYTES );
	if ( (int) $file['size'] > $max ) {
		/* translators: 1: peso de la imagen, 2: peso máximo */
		$file['error'] = sprintf( __( 'La imagen pesa %1$s y el máximo es %2$s. Reducila o exportala de nuevo (por ejemplo, JPG con calidad 80) y volvé a subirla.', 'lauke-content-model' ), size_format( (int) $file['size'], 1 ), size_format( $max ) );
	}
	return $file;
} );

// Promociones: la imagen de computadora es la "Imagen destacada" de WordPress; misma recomendación y aviso que los campos.
add_filter( 'admin_post_thumbnail_html', static function ( string $html, int $post_id, $thumbnail_id ): string {
	if ( 'promociones' !== get_post_type( $post_id ) ) {
		return $html;
	}
	$html   .= '<p class="description">' . esc_html__( 'Recomendado: horizontal, 2000 × 700 px (o esa proporción, al menos 1600 px de ancho). JPG o WebP.', 'lauke-content-model' ) . '</p>';
	$warning = $thumbnail_id && class_exists( 'Programon_Content_Fields' ) ? Programon_Content_Fields::media_warning( (int) $thumbnail_id, 1600, 'landscape' ) : '';
	return $warning ? $html . '<p class="pc-media__warning" role="status">' . esc_html( $warning ) . '</p>' : $html;
}, 10, 3 );
