<?php
/** /categoria-del-blog/{slug}/ — notas de una categoría (mismo listado que /blog/). */
defined( 'ABSPATH' ) || exit;
get_header();
lauke_pattern( 'blog/archive', lauke_get_blog_archive() );
echo '<div class="wrap newsletter-wrap">';
lauke_pattern( 'form/newsletter', lauke_get_newsletter() ); // Figma "Blog Index": antes del pie
echo '</div>';
get_footer();
