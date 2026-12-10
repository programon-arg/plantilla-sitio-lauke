<?php
/** Páginas legales (Políticas y legales, Términos y condiciones, Privacidad), antes Elementor. Datos: lauke_get_legal_page(). */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	lauke_pattern( 'institutional/legal', lauke_get_legal_page( get_post() ) );
endwhile;
get_footer();
