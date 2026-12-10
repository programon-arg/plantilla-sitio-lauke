<?php
/**
 * Home `/` (handoff §7.1). Versión simple: secciones con datos reales; el resto ⚠ en README.
 * El contenido Elementor de la página "Inicio" (#18737) no se usa; Rank Math sigue dando el SEO.
 */
defined( 'ABSPATH' ) || exit;

get_header();
$home = lauke_get_home_data();

lauke_pattern( 'home/hero', $home['hero'] );
lauke_pattern( 'home/benefits', array( 'items' => $home['benefits'] ) );
lauke_pattern( 'home/categories', $home['categories'] );
lauke_pattern( 'home/tours', $home['tours'] );
lauke_pattern( 'home/promos', $home['promos'] ); // debajo de la grilla de tours (revisión del cliente #1, H5)
lauke_pattern( 'home/packages', $home['packages'] );
lauke_pattern( 'home/hotels', $home['hotels'] );
// Sin el bloque de servicios (autos / aeropuerto / a medida): lo pidió el cliente (revisión #1, H11).
lauke_pattern( 'home/reviews', $home['reviews'] );
lauke_pattern( 'home/posts', $home['posts'] );
echo '<div class="wrap newsletter-wrap">';
lauke_pattern( 'form/newsletter', lauke_get_newsletter() ); // Figma Home: entre el blog y las preguntas frecuentes
echo '</div>';
lauke_pattern( 'home/faq', $home['faq'] );
lauke_pattern( 'home/cta', $home['cta'] );
lauke_pattern( 'home/destinations', $home['destinations'] );

get_footer();
