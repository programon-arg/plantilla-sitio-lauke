<?php
/**
 * CONFIGURACIÓN DEL SITIO — lo único del theme que cambia de un sitio de la empresa a otro (además de los textos y de
 * qué bloques lleva cada página). Se lee con lauke_site( 'clave' ) y se puede sobrescribir con el filtro
 * `lauke_site_config`.
 *
 * Fotos: IDs de la biblioteca de medios DE ESTE SITIO. En 0, el bloque se ve sin foto (fondo neutro) y no se rompe.
 * Entre corchetes, el valor que tuvo Mendoza Tours, solo como referencia de qué foto va en cada lugar.
 * Slugs: los de las categorías, etiquetas y páginas de ESTE sitio.
 */
defined( 'ABSPATH' ) || exit;

return array(
	// Nombre del destino: se usa en textos como "Tours en %s", "Tu viaje a %s", "Hoteles en %s". [Mendoza]
	'destino'        => '',

	// URL del sitio de hoteles de la empresa (tarjeta "Hoteles" del home y "Ver alojamientos"). '' = sin tarjeta.
	'hoteles_url'    => 'https://hoteles.lauketours.com/',

	'imagenes'       => array(
		'home_hero'              => 0, // foto principal del home si no se eligió en Ajustes del sitio › Home [5035]
		'home_cierre'            => 0, // foto del cierre "El próximo recuerdo…" del home [5049]
		'home_traslados'         => 0, // tarjeta "Traslados" de "¿Qué te gustaría vivir?" [14210]
		'home_hoteles'           => 0, // tarjeta "Hoteles" de "¿Qué te gustaría vivir?" [19025]
		'catalogo_hoteles'       => 0, // tarjeta "Hoteles" de "Viví el destino a tu manera" (pie del catálogo) [19002]
		'catalogo_autos'         => 0, // tarjeta "Alquiler de auto" del mismo bloque [12245]
		'contacto'               => 0, // foto de la página de contacto [22943]
		'traslados_hero'         => 0, // portada de Traslados [7881]
		'traslados_recorrido_1'  => 0, // recorridos de Traslados [7881, 4771, 7882]
		'traslados_recorrido_2'  => 0,
		'traslados_recorrido_3'  => 0,
		'traslados_cierre'       => 0, // cierre oscuro de Traslados y de Tu viaje a medida [22962]
		'quienes_somos_intro'    => 0, // foto de la intro de Quiénes somos si no se eligió en Ajustes del sitio [19400]
		'quienes_somos_franja'   => 0, // franja de foto de Quiénes somos [19397]
		'viaje_a_medida'         => 0, // portada de Tu viaje a medida [foto de yoga frente a la cordillera / 14244]
		'corporativo'            => 0, // portada de Viajes corporativos [9954]
		'corporativo_cierre'     => 0, // cierre de Viajes corporativos [19000]
		'logo_google'            => 0, // logo de Google en "Ya lo vivieron con nosotros" [9296]
	),

	// Sellos del pie (asociaciones, cámaras): image_id de la biblioteca + nombre + enlace ('' = sin enlace).
	// [Mendoza: AMAVYT 7766 http://amavyt.org.ar/, AAVYTUBA 11726 https://aavytuba.org/, Elegí Argentina 21364]
	'pie_sellos'     => array(
		// array( 'image_id' => 0, 'label' => 'AMAVYT', 'url' => 'http://amavyt.org.ar/' ),
	),

	// Crédito "Hecho por programon" al pie. false si el cliente no quiere menciones de proveedores (Mendoza Tours lo pidió
	// sacar por política de marca, 2026-11-18).
	'pie_credito'    => true,

	'home'           => array(
		// Tarjetas de "¿Qué te gustaría vivir?" (slugs de product_cat, en orden). Después van Traslados y Hoteles.
		// [vinos, aconcagua, aventura, cenas-en-bodegas, experiencias, clasicos]
		'categorias'      => array(),
		// Botón principal de la portada: array( 'label' => '…', 'url' => 'https://…' ). Vacío = catálogo (con tienda) o
		// contacto (sin tienda). [Encontrá tu próximo tour → /todos/]
		'boton_hero'      => array(),
		// Página de traslados (tarjeta "Traslados"). '' = sin tarjeta. [traslados-privados]
		'pagina_traslados' => 'traslados-privados',
		// Pestañas de tours del home (slugs de la taxonomía de etiquetas de tours, en orden). "Todas" va siempre primero.
		// [bodegas-y-vinos, montana, rafting, bicicleta, trekking, cabalgatas, nieve, termas-y-relax, en-familia]
		'pestanas'        => array(),
	),

	// Pie del catálogo, bloque "Viví {destino} a tu manera": tarjetas a una URL o a una categoría.
	// [Hoteles → /hoteles/, Alquiler de auto → /alquiler-de-autos/, Tours de vino → vinos, Tours de aventura → aventura]
	'catalogo_explorar' => array(
		array( 'titulo' => 'Hoteles', 'url' => '/hoteles/', 'imagen' => 'catalogo_hoteles' ),
		array( 'titulo' => 'Alquiler de auto', 'url' => '/alquiler-de-autos/', 'imagen' => 'catalogo_autos' ),
		// array( 'titulo' => 'Tours de vino', 'categoria' => 'vinos' ),
	),

	// Categorías renombradas: slug viejo => slug nuevo (la URL vieja redirige con 301). [grupales => clasicos]
	'categorias_renombradas' => array(),

	// Pie de cada categoría: tarjetas de subcategorías en lugar del bloque fijo (respuesta a la auditoría SEO de Mendoza).
	// 'reemplazar' = las tarjetas reemplazan el bloque "Viví el destino a tu manera" (se suma Hoteles al final);
	// 'aparte' = bloque propio arriba ("Explorá por actividad"). Título vacío = el nombre de la subcategoría. Ejemplo:
	// 'vinos' => array( 'modo' => 'reemplazar', 'hijos' => array( 'vinos-maipu' => 'Maipú', 'vinos-valle-de-uco' => 'Valle de Uco' ) ),
	// [vinos => reemplazar: vinos-lujan-de-cuyo, vinos-maipu, vinos-valle-de-uco; aventura => aparte: 6 actividades]
	'subcategorias'  => array(),

	// Textos SEO del sitio anterior que hay que conservar en el home, cada uno en su sección (HTML: solo <a> y <strong>).
	// Vacíos, el home usa las frases del theme. [Mendoza: "Ofrecemos el servicio de preparar tu experiencia perfecta…",
	// "Lauke Tours es la mejor agencia de excursiones…" y los dos párrafos de "Descubre Mendoza"]
	'textos_seo'     => array(
		'hero'                => '',      // reemplaza la bajada del H1
		'paquetes_antetitulo' => '',      // título de la sección en el sitio anterior [Servicios y paquetes personalizados en Mendoza]
		'paquetes'            => '',      // bajada de "Más tiempo para disfrutar."
		'cierre_antetitulo'   => '',      // [Descubre Mendoza]
		'cierre'              => array(), // párrafos debajo de "El próximo recuerdo puede empezar hoy."
	),

	// "Otros destinos para seguir viajando." del home: los demás sitios de la empresa (sin este). `image`: archivo de
	// assets/img/home/ (están Bariloche, Ushuaia, Iguazú, Hoteles y Calafate; falta una foto de Mendoza) o URL.
	'otros_destinos' => array(
		// array( 'name' => 'Mendoza', 'site' => 'Mendoza Tours', 'url' => 'https://mendozatours.com.ar/', 'image' => 'destino-mendoza.jpg' ),
		array( 'name' => 'Bariloche', 'site' => 'Bariloche Tours', 'url' => 'https://barilochetours.com.ar/', 'image' => 'destino-bariloche.jpg' ),
		array( 'name' => 'Ushuaia', 'site' => 'Ushuaia Tours', 'url' => 'https://ushuaiatours.com.ar/', 'image' => 'destino-ushuaia.jpg' ),
		array( 'name' => 'Iguazú', 'site' => 'Iguazú Tours', 'url' => 'https://iguazutours.com.ar/', 'image' => 'destino-iguazu.jpg' ),
		array( 'name' => 'Hoteles', 'site' => 'Hoteles Lauke', 'url' => 'https://hoteles.lauketours.com/', 'image' => 'destino-hoteles.jpg' ),
	),

	// Popups de Elementor que el theme reemplaza y no se deben dibujar (solo mientras Elementor siga activo).
	// [21729, 5075, 16459, 14917]
	'popups_elementor_reemplazados' => array(),
);
