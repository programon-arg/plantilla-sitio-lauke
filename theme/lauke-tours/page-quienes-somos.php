<?php
/** /acerca-de-lauke/ (reemplaza la página Elementor #5190). Figma "Quiénes somos". Datos: lauke_get_about_page(). */
defined( 'ABSPATH' ) || exit;
get_header();
lauke_pattern( 'institutional/about', lauke_get_about_page() );
get_footer();
