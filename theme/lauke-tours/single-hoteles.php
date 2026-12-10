<?php
/**
 * Página de hotel (reemplaza la plantilla Elementor "Vista de Hotel" #19681).
 * - Con landing de marca blanca activa: landing para huéspedes (lauke_get_hotel_landing()).
 * - Sin landing: ficha simple del directorio (lauke_get_hotel_detail()).
 */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$hotel = function_exists( 'lauke_hotel' ) ? lauke_hotel( get_the_ID() ) : null;
	if ( $hotel ) {
		lauke_pattern( 'hotel/landing', lauke_get_hotel_landing( $hotel ) );
		continue;
	}
	$h = lauke_get_hotel_detail( get_post() );
	?>
	<div class="tour-page package-page hotel-page">
		<div class="wrap">
			<?php lauke_pattern( 'tour/header', $h ); ?>
			<div class="tour-layout">
				<div class="tour-layout__gallery"><?php lauke_pattern( 'tour/gallery', $h ); ?></div>
				<div class="tour-layout__booking"><?php lauke_pattern( 'package/consult-panel', $h['consult'] ); ?></div>
				<?php if ( $h['facts'] ) : ?><div class="tour-layout__facts"><?php lauke_pattern( 'tour/facts', $h ); ?></div><?php endif; ?>
				<?php if ( $h['description'] ) : ?>
					<div class="tour-layout__content">
						<section class="tour-section" aria-labelledby="hotel-about-title">
							<div class="tour-section__head"><h2 id="hotel-about-title"><?php esc_html_e( 'Sobre el hotel', 'lauke-tours' ); ?></h2></div>
							<div class="prose"><?php echo $h['description']; // phpcs:ignore WordPress.Security.EscapeOutput -- the_content ?></div>
						</section>
					</div>
				<?php endif; ?>
			</div>
		</div>
		<?php lauke_pattern( 'tour/gallery-dialog', $h ); ?>
	</div>
	<?php
endwhile;
get_footer();
