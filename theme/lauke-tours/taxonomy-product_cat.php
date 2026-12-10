<?php
/** /categoria/{slug}/ — catálogo de una categoría de tours (reemplaza las plantillas Elementor de archivo). */
defined( 'ABSPATH' ) || exit;
get_header();
lauke_pattern( 'catalog/page', lauke_get_catalog( get_queried_object() ) );
get_footer();
