<?php
/** /paquetes/ — listado de paquetes (Figma "Paquetes 01"; reemplaza la plantilla Elementor #5128). */
defined( 'ABSPATH' ) || exit;
get_header();
$data = lauke_get_package_archive();
?>
<div class="wrap packages">
	<?php lauke_primitive( 'breadcrumb', array( 'items' => $data['breadcrumb'] ) ); ?>
	<header class="catalog__head">
		<p class="eyebrow"><?php echo esc_html( $data['eyebrow'] ); ?></p>
		<h1 class="catalog__title"><?php echo esc_html( $data['title'] ); ?></h1>
		<p class="lead"><?php echo esc_html( $data['lead'] ); ?></p>
	</header>
	<?php if ( $data['cards'] ) : ?>
		<h2 class="sr-only"><?php esc_html_e( 'Paquetes disponibles', 'lauke-tours' ); ?></h2>
		<ul class="card-grid card-grid--3 packages__grid">
			<?php foreach ( $data['cards'] as $card ) : ?>
				<li><?php lauke_primitive( 'package-card', $card ); ?></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<?php
	if ( $data['inquiry']['form'] ) {
		lauke_pattern( 'form/inquiry-panel', $data['inquiry'] );
	} else {
		lauke_pattern( 'package/consult-block', $data['consult'] );
	}
	?>
</div>
<?php
get_footer();
