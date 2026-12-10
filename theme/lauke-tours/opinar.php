<?php
/** /opinar/?r=… (ruta propia, sin página en la base: inc/data/reviews.php). Reseña de quien hizo el tour. */
defined( 'ABSPATH' ) || exit;
get_header();
lauke_pattern( 'account/review-form', lauke_get_review_view() );
get_footer();
