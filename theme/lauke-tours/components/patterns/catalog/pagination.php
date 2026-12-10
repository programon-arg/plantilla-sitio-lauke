<?php
/**
 * Pattern: "Ver más" (catálogo y blog). Reemplaza la paginación numerada a pedido del cliente (revisión #1, H19).
 * $args: current, pages, url (callable n → URL); opcional label.
 *
 * El botón es un enlace a la página siguiente (/page/N/): sin JS, y para los buscadores, las páginas siguen
 * existiendo y enlazadas. Con JS (load-more.js) trae esa página y suma sus tarjetas a la grilla sin recargar.
 * Desde la página 2 en adelante (si se llega por un enlace) se ofrece volver a la primera.
 */
defined( 'ABSPATH' ) || exit;
if ( $args['pages'] < 2 ) {
	return;
}
$cur  = (int) $args['current'];
$last = (int) $args['pages'];
$url  = $args['url'];
if ( $cur < $last ) {
	wp_enqueue_script( 'lauke-load-more', LAUKE_THEME_URI . '/assets/js/load-more.js', array(), lauke_asset_version( 'assets/js/load-more.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
}
?>
<nav class="load-more" aria-label="<?php echo esc_attr( $args['label'] ?? __( 'Páginas del catálogo', 'lauke-tours' ) ); ?>" data-load-more data-added-label="<?php /* translators: %d: cantidad (queda %d en el texto) */ esc_attr_e( 'Se sumaron %d resultados más.', 'lauke-tours' ); ?>">
	<?php if ( $cur < $last ) : ?>
		<?php lauke_primitive( 'button', array( 'label' => __( 'Ver más', 'lauke-tours' ), 'url' => $url( $cur + 1 ), 'variant' => 'outline', 'icon' => 'plus', 'attrs' => array( 'data-load-more-link' => '', 'data-loading-label' => __( 'Cargando…', 'lauke-tours' ) ) ) ); ?>
	<?php endif; ?>
	<?php if ( $cur > 1 ) : ?>
		<a class="text-link load-more__first" href="<?php echo esc_url( $url( 1 ) ); ?>"><?php esc_html_e( 'Volver al principio', 'lauke-tours' ); ?></a>
	<?php endif; ?>
	<p class="sr-only" role="status" data-load-more-status></p>
</nav>
