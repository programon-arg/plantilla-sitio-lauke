<?php
/** Pattern: "Otras experiencias que pueden interesarte" (decisión 14). $args['related']: tarjetas. */
defined( 'ABSPATH' ) || exit;
if ( empty( $args['related'] ) ) {
	return;
}
?>
<section class="section tour-related" aria-labelledby="tour-related-title">
	<div class="wrap">
		<?php lauke_primitive( 'section-heading', array( 'id' => 'tour-related-title', 'title' => __( 'Otras experiencias que pueden interesarte.', 'lauke-tours' ) ) ); ?>
		<ul class="card-grid card-grid--3">
			<?php foreach ( $args['related'] as $card ) : ?>
				<li><?php lauke_primitive( 'tour-card', $card ); ?></li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
