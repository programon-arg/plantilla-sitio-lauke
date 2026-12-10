<?php
/** /ubicaciones/{slug}/ — catálogo de tours de una zona. */
defined( 'ABSPATH' ) || exit;
get_header();
lauke_pattern( 'catalog/page', lauke_get_catalog( get_queried_object() ) );
get_footer();
