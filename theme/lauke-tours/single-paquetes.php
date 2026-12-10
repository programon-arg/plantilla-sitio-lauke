<?php
/** Ficha de paquete (Figma "Paquetes 02"; reemplaza la plantilla Elementor #5125). Datos: lauke_get_package_detail(). */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$pkg = lauke_get_package_detail( get_post() );
	?>
	<div class="tour-page package-page">
		<div class="wrap">
			<?php lauke_pattern( 'tour/header', $pkg ); ?>
			<div class="tour-layout">
				<div class="tour-layout__gallery"><?php lauke_pattern( 'tour/gallery', $pkg ); ?></div>
				<div class="tour-layout__booking"><?php lauke_pattern( 'package/consult-panel', $pkg['consult'] ); ?></div>
				<div class="tour-layout__facts"><?php lauke_pattern( 'tour/facts', $pkg ); ?></div>
				<div class="tour-layout__content"><?php lauke_pattern( 'package/content', $pkg ); ?></div>
			</div>
		</div>
		<?php if ( $pkg['related'] ) : ?>
			<section class="section tour-related" aria-labelledby="pkg-related-title">
				<div class="wrap">
					<?php // Carrusel con flechas (revisión del cliente #1, P7), como la flota de Traslados. ?>
					<div class="section-head-row">
						<?php lauke_primitive( 'section-heading', array( 'id' => 'pkg-related-title', 'title' => __( 'Otros paquetes que te pueden interesar.', 'lauke-tours' ), 'align' => 'start' ) ); // copy actual ?>
						<?php lauke_primitive( 'carousel-controls', array( 'track' => 'otros-paquetes', 'label' => __( 'paquetes', 'lauke-tours' ) ) ); ?>
					</div>
					<ul class="carousel" id="otros-paquetes" tabindex="0" aria-label="<?php esc_attr_e( 'Otros paquetes', 'lauke-tours' ); ?>">
						<?php foreach ( $pkg['related'] as $card ) : ?><li class="carousel__item"><?php lauke_primitive( 'package-card', $card ); ?></li><?php endforeach; ?>
					</ul>
				</div>
			</section>
		<?php endif; ?>
		<?php lauke_pattern( 'tour/gallery-dialog', $pkg ); ?>
		<?php lauke_pattern( 'tour/content-lightbox', array( 'title' => $pkg['title'] ) ); ?>
	</div>
	<?php
endwhile;
get_footer();
