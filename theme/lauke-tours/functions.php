<?php
/**
 * Bootstrap del theme Lauke Tours.
 *
 * Capas (handoff §14): tokens → primitives → patterns → plantillas WP.
 * Los datos llegan siempre normalizados desde inc/data/* (content adapters).
 */

defined( 'ABSPATH' ) || exit;

define( 'LAUKE_THEME_VERSION', '0.1.0' );
define( 'LAUKE_THEME_DIR', get_template_directory() );
define( 'LAUKE_THEME_URI', get_template_directory_uri() );

require LAUKE_THEME_DIR . '/inc/site.php';
require LAUKE_THEME_DIR . '/inc/setup.php';
require LAUKE_THEME_DIR . '/inc/enqueue.php';
require LAUKE_THEME_DIR . '/inc/template-helpers.php';
require LAUKE_THEME_DIR . '/inc/data/globals.php';
require LAUKE_THEME_DIR . '/inc/data/chrome.php';
require LAUKE_THEME_DIR . '/inc/data/tours.php';
require LAUKE_THEME_DIR . '/inc/data/home.php';
require LAUKE_THEME_DIR . '/inc/data/tour-detail.php';
require LAUKE_THEME_DIR . '/inc/data/gift-card.php';
require LAUKE_THEME_DIR . '/inc/data/catalog.php';
require LAUKE_THEME_DIR . '/inc/data/packages.php';
require LAUKE_THEME_DIR . '/inc/data/hotels.php';
require LAUKE_THEME_DIR . '/inc/data/blog.php';
require LAUKE_THEME_DIR . '/inc/data/contact.php';
require LAUKE_THEME_DIR . '/inc/data/institutional.php';
require LAUKE_THEME_DIR . '/inc/data/page-content.php';
require LAUKE_THEME_DIR . '/inc/data/switchers.php';
require LAUKE_THEME_DIR . '/inc/data/checkout.php';
require LAUKE_THEME_DIR . '/inc/data/voucher.php';
require LAUKE_THEME_DIR . '/inc/data/my-bookings.php';
require LAUKE_THEME_DIR . '/inc/data/reviews.php';
require LAUKE_THEME_DIR . '/inc/compat/elementor-transition.php';
if ( lauke_has_shop() ) {
	require LAUKE_THEME_DIR . '/inc/compat/woocommerce.php'; // sin tienda no hay nada que adaptar
}
require LAUKE_THEME_DIR . '/inc/compat/plugin-assets.php';
require LAUKE_THEME_DIR . '/inc/compat/seo.php';
