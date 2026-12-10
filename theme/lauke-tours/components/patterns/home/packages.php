<?php
/** Pattern: "Más tiempo para disfrutar." (Figma › Home). $args: eyebrow, title, lead, all, items[PackageCard]. */
defined( 'ABSPATH' ) || exit;
if ( empty( $args['items'] ) ) {
	return;
}
?>
<section class="section" aria-labelledby="home-packages-title">
	<div class="wrap">
		<?php lauke_primitive( 'section-heading', $args + array( 'id' => 'home-packages-title' ) ); ?>
		<ul class="card-grid card-grid--3">
			<?php foreach ( $args['items'] as $p ) : ?>
				<li><?php lauke_primitive( 'package-card', $p ); ?></li>
			<?php endforeach; ?>
		</ul>
		<p class="section-end"><?php lauke_primitive( 'button', array( 'label' => $args['all']['label'], 'url' => $args['all']['url'], 'variant' => 'outline' ) ); ?></p>
	</div>
</section>
