<?php
/** /traslados-privados/ (reemplaza la página Elementor #7768). Figma "Traslados Privados". Datos: lauke_get_transfers_page(). */
defined( 'ABSPATH' ) || exit;
get_header();
lauke_pattern( 'institutional/transfers', lauke_get_transfers_page() );
get_footer();
