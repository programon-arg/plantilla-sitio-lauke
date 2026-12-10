<?php
/** /todos/ — catálogo completo de tours (reemplaza la página Elementor #5170). */
defined( 'ABSPATH' ) || exit;
get_header();
// Avisos de Woo al llegar desde el botón del email de la gift card ("Código de tarjeta regalo aplicado…").
if ( function_exists( 'wc_notice_count' ) && wc_notice_count() ) {
	echo '<div class="wrap catalog-notices">';
	woocommerce_output_all_notices();
	echo '</div>';
}
lauke_pattern( 'catalog/page', lauke_get_catalog() );
get_footer();
