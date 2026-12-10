<?php
/** /hoteles/ — directorio de hoteles (Figma "Hoteles"). Datos: lauke_get_hotel_archive(). */
defined( 'ABSPATH' ) || exit;
get_header();
lauke_pattern( 'hotel/archive', lauke_get_hotel_archive() );
get_footer();
