<?php
/**
 * 404 (handoff §7.9 y Figma "404"): tarjeta cálida centrada, solo para rutas desconocidas.
 */
defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="wrap page-shell">
	<section class="not-found" aria-labelledby="not-found-title">
		<p class="eyebrow"><?php echo esc_html( sprintf( /* translators: %s: destino */ __( 'Descubrí %s', 'lauke-tours' ), lauke_destino() ) ); ?></p>
		<h1 id="not-found-title" class="not-found__title"><?php esc_html_e( 'Este camino todavía no está disponible', 'lauke-tours' ); ?></h1>
		<p class="lead"><?php echo esc_html( sprintf( /* translators: %s: destino */ __( 'Volvé a explorar las experiencias de %s.', 'lauke-tours' ), lauke_destino() ) ); ?></p>
		<?php
		lauke_primitive( 'button', array(
			'label'   => __( 'Ver tours', 'lauke-tours' ),
			'url'     => home_url( '/todos/' ),
			'variant' => 'outline',
		) );
		?>
	</section>
</div>
<?php
get_footer();
