<?php
/** Pattern: contenido inspiracional (blog). $args: eyebrow, title, lead, all, items[{title,url,image_id,category}]. */
defined( 'ABSPATH' ) || exit;
if ( empty( $args['items'] ) ) {
	return;
}
?>
<section class="section" aria-labelledby="home-posts-title">
	<div class="wrap">
		<div class="section-head-row">
			<?php lauke_primitive( 'section-heading', $args + array( 'id' => 'home-posts-title', 'align' => 'start' ) ); ?>
			<?php lauke_primitive( 'button', array( 'label' => $args['all']['label'], 'url' => $args['all']['url'], 'variant' => 'outline', 'attrs' => array( 'class' => 'section-head-row__action' ) ) ); ?>
		</div>
		<ul class="card-grid card-grid--3">
			<?php foreach ( $args['items'] as $p ) : ?>
				<li>
					<?php lauke_primitive( 'post-card', $p ); ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="section-end section-end--mobile"><?php lauke_primitive( 'button', array( 'label' => $args['all']['label'], 'url' => $args['all']['url'], 'variant' => 'outline' ) ); ?></p>
	</div>
</section>
