<?php
/** Nota del blog (reemplaza la plantilla Elementor "Vista del blog" #6237). Datos: lauke_get_blog_post(). */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	lauke_pattern( 'blog/post', lauke_get_blog_post( get_post() ) );
endwhile;
get_footer();
