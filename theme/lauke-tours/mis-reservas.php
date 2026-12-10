<?php
/** /mis-reservas/ (ruta propia, sin página en la base: inc/data/my-bookings.php). Prototipo "Mis reservas". */
defined( 'ABSPATH' ) || exit;
get_header();
lauke_pattern( 'account/my-bookings', lauke_get_my_bookings_view() );
get_footer();
