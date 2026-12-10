<?php
/**
 * Ficha de tour (producto Woo). Handoff §7.3 · Figma "Ficha" / "Ficha mobile".
 * Datos: lauke_get_tour_detail() (inc/data/tour-detail.php). El panel de reserva es el formulario de YITH.
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	global $product;
	$product = wc_get_product( get_the_ID() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride -- YITH/Woo leen el global.
	if ( ! $product ) {
		continue;
	}
	// Gift card (YITH): plantilla propia, como en producción; no es un tour (sin reseñas, salidas ni relacionados).
	if ( lauke_is_gift_card( $product ) ) {
		lauke_pattern( 'giftcard/page', lauke_get_gift_card_page( $product ) );
		if ( isset( WC()->structured_data ) ) {
			WC()->structured_data->generate_product_data( $product );
		}
		continue;
	}
	$tour = lauke_get_tour_detail( $product );
	?>
	<div class="tour-page">
		<div class="wrap">
			<?php
			woocommerce_output_all_notices();
			lauke_pattern( 'tour/header', $tour );
			?>
			<?php // Orden del DOM = orden mobile (Figma "Ficha mobile"): galería, reserva, datos, contenido. ?>
			<div class="tour-layout">
				<div class="tour-layout__gallery"><?php lauke_pattern( 'tour/gallery', $tour ); ?></div>
				<div class="tour-layout__booking"><?php lauke_pattern( 'tour/booking', $tour ); ?></div>
				<div class="tour-layout__facts"><?php lauke_pattern( 'tour/facts', $tour ); ?></div>
				<div class="tour-layout__content"><?php lauke_pattern( 'tour/content', $tour ); ?></div>
			</div>
		</div>
		<?php
		lauke_pattern( 'tour/related', $tour );
		lauke_pattern( 'tour/upsell-dialog', $tour );
		lauke_pattern( 'tour/gallery-dialog', $tour );
		?>
	</div>
	<?php
	// Datos estructurados de producto (los generaba el resumen estándar de Woo).
	if ( isset( WC()->structured_data ) ) {
		WC()->structured_data->generate_product_data( $product );
	}
endwhile;

get_footer();
