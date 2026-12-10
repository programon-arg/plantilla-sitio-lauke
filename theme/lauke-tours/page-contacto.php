<?php
/** /contacto/ (reemplaza la página Elementor #22375). Figma "Contacto". Datos: lauke_get_contact_page(). */
defined( 'ABSPATH' ) || exit;
get_header();
lauke_pattern( 'contact/page', lauke_get_contact_page() );
get_footer();
