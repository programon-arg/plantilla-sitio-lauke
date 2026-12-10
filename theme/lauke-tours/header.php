<?php
/**
 * Cabecera del documento. El <title>, meta SEO, canonical y OG los emite Yoast vía wp_head.
 */
defined( 'ABSPATH' ) || exit;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php lauke_primitive( 'icon-sprite' ); ?>
<a class="skip-link" href="#main"><?php esc_html_e( 'Ir al contenido', 'lauke-tours' ); ?></a>
<?php
// Pasos 3 a 5 de la reserva: cabecera reducida, sin navegación (handoff §6.1, Figma "Reservar 04–06").
// Marca blanca: con un hotel activo, cabecera con su logo en todo el recorrido (PLAN-HOTELES-MARCA-BLANCA).
$lauke_header = lauke_get_header_data();
lauke_pattern( $lauke_header['hotel'] ? 'site-header-hotel' : ( $lauke_header['focused'] ? 'site-header-checkout' : 'site-header' ), $lauke_header );
// Sin pestaña flotante "Empresas": el enlace está en la barra superior de todo el sitio (revisión cliente #1, 2026-10-26).
?>
<main id="main" tabindex="-1">
