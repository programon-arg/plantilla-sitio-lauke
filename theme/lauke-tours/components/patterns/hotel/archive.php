<?php
/** Pattern: directorio de hoteles (Figma "Hoteles"). $args: lauke_get_hotel_archive(). */
defined( 'ABSPATH' ) || exit;
?>
<div class="wrap packages hotels">
	<?php lauke_primitive( 'breadcrumb', array( 'items' => $args['breadcrumb'] ) ); ?>
	<header class="catalog__head">
		<p class="eyebrow"><?php echo esc_html( $args['eyebrow'] ); ?></p>
		<h1 class="catalog__title"><?php echo esc_html( $args['title'] ); ?></h1>
		<p class="lead"><?php echo esc_html( $args['lead'] ); ?></p>
	</header>

	<?php if ( $args['cards'] ) : ?>
		<h2 class="sr-only"><?php esc_html_e( 'Hoteles', 'lauke-tours' ); ?></h2>
		<ul class="card-grid card-grid--4 hotels__grid">
			<?php foreach ( $args['cards'] as $card ) : ?>
				<li><?php lauke_primitive( 'hotel-card', $card ); ?></li>
			<?php endforeach; ?>
		</ul>
	<?php else : ?>
		<div class="catalog-empty">
			<h2><?php esc_html_e( 'Todavía no hay hoteles publicados.', 'lauke-tours' ); ?></h2>
		</div>
	<?php endif; ?>

	<?php lauke_pattern( 'form/inquiry-panel', $args['inquiry'] ); ?>
</div>
