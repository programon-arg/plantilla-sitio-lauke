<?php
/**
 * Pattern: Traslados (Figma "Traslados Privados"): hero, características, recorridos, cotización (formulario de
 * lauke-consultas), flota (carrusel), por qué elegir Lauke y cierre. $args: lauke_get_transfers_page().
 */
defined( 'ABSPATH' ) || exit;
$h = $args['hero'];
?>
<div class="transfers">
	<section class="wrap transfers-hero" aria-labelledby="transfers-title">
		<?php lauke_primitive( 'breadcrumb', array( 'items' => $args['breadcrumb'] ) ); ?>
		<div class="transfers-hero__grid">
			<div class="transfers-hero__text">
				<p class="eyebrow"><?php echo esc_html( $h['eyebrow'] ); ?></p>
				<h1 id="transfers-title" class="transfers-hero__title"><?php echo esc_html( $h['title'] ); ?></h1>
				<p class="lead"><?php echo esc_html( $h['lead'] ); ?></p>
				<div class="transfers-hero__actions">
					<?php lauke_primitive( 'button', array( 'label' => $h['cta']['label'], 'url' => $h['cta']['url'] ) ); ?>
					<a class="text-link" href="<?php echo esc_url( $h['whatsapp']['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $h['whatsapp']['label'] ); ?> <?php echo lauke_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="sr-only"> <?php esc_html_e( '(abre WhatsApp en una pestaña nueva)', 'lauke-tours' ); ?></span></a>
				</div>
			</div>
			<figure class="transfers-hero__media">
				<?php echo wp_get_attachment_image( $h['image_id'], 'large', false, array( 'alt' => '', 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(max-width: 960px) 100vw, 640px' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<figcaption class="transfers-hero__badge">
					<span class="icon-badge"><?php echo lauke_icon( 'plane' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<span><strong><?php echo esc_html( $h['badge']['title'] ); ?></strong><small><?php echo esc_html( $h['badge']['text'] ); ?></small></span>
				</figcaption>
			</figure>
		</div>
		<ul class="transfers-features" aria-label="<?php esc_attr_e( 'Características del servicio', 'lauke-tours' ); ?>">
			<?php foreach ( $args['features'] as $f ) : ?>
				<li class="transfers-feature">
					<span class="icon-badge"><?php echo lauke_icon( $f['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<span><strong><?php echo esc_html( $f['title'] ); ?></strong><small><?php echo esc_html( $f['text'] ); ?></small></span>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>

	<?php $r = $args['routes']; ?>
	<section class="section wrap" aria-labelledby="transfers-routes-title">
		<div class="section-heading section-heading--start">
			<p class="eyebrow"><?php echo esc_html( $r['eyebrow'] ); ?></p>
			<h2 id="transfers-routes-title"><?php echo esc_html( $r['title'] ); ?></h2>
			<p class="lead"><?php echo esc_html( $r['lead'] ); ?></p>
		</div>
		<ul class="card-grid card-grid--3">
			<?php foreach ( $r['items'] as $item ) : ?>
				<li>
					<article class="route-card">
						<div class="route-card__media">
							<?php echo wp_get_attachment_image( $item['image_id'], 'medium_large', false, array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '(max-width: 700px) 100vw, 33vw' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<span class="route-card__badge"><?php esc_html_e( 'Traslado', 'lauke-tours' ); ?></span>
						</div>
						<div class="route-card__body">
							<p class="eyebrow"><?php esc_html_e( 'Servicio privado', 'lauke-tours' ); ?></p>
							<h3 class="route-card__title"><?php echo esc_html( $item['title'] ); ?></h3>
							<p class="route-card__text"><?php echo esc_html( $item['text'] ); ?></p>
							<a class="card-link route-card__link" href="<?php echo esc_url( $item['url'] ); ?>">
								<span><?php esc_html_e( 'Solicitar cotización', 'lauke-tours' ); ?><span class="sr-only"> — <?php echo esc_html( $item['title'] ); ?></span></span>
								<?php echo lauke_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							</a>
						</div>
					</article>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>

	<?php $q = $args['quote']; ?>
	<section class="transfers-quote" aria-labelledby="transfers-quote-title">
		<div class="wrap transfers-quote__grid">
			<div class="transfers-quote__text">
				<p class="eyebrow"><?php echo esc_html( $q['eyebrow'] ); ?></p>
				<h2 id="transfers-quote-title" class="transfers-quote__title"><?php echo esc_html( $q['title'] ); ?></h2>
				<p class="lead"><?php echo esc_html( $q['text'] ); ?></p>
				<ul class="check-points">
					<?php foreach ( $q['points'] as $point ) : ?><li><?php echo lauke_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $point ); ?></li><?php endforeach; ?>
				</ul>
			</div>
			<?php if ( $q['form'] ) : ?>
				<?php lauke_pattern( 'form/consult-form', $q['form'] + array( 'class' => 'consult-form--card' ) ); ?>
			<?php else : ?>
				<div><?php lauke_primitive( 'button', array( 'label' => $h['whatsapp']['label'], 'url' => $h['whatsapp']['url'], 'icon' => 'chat', 'attrs' => array( 'target' => '_blank', 'rel' => 'noopener' ) ) ); ?></div>
			<?php endif; ?>
		</div>
	</section>

	<?php $fl = $args['fleet']; ?>
	<?php if ( $fl['items'] ) : ?>
		<section class="section wrap" aria-labelledby="transfers-fleet-title">
			<div class="section-head-row">
				<div class="section-heading section-heading--start">
					<p class="eyebrow"><?php echo esc_html( $fl['eyebrow'] ); ?></p>
					<h2 id="transfers-fleet-title"><?php echo esc_html( $fl['title'] ); ?></h2>
				</div>
				<?php lauke_primitive( 'carousel-controls', array( 'track' => 'flota', 'label' => __( 'vehículos', 'lauke-tours' ) ) ); ?>
			</div>
			<ul class="carousel" id="flota" tabindex="0" aria-label="<?php esc_attr_e( 'Flota', 'lauke-tours' ); ?>">
				<?php foreach ( $fl['items'] as $i => $v ) : ?>
					<li class="carousel__item">
						<article class="fleet-card">
							<div class="fleet-card__media">
								<span class="fleet-card__n" aria-hidden="true"><?php echo esc_html( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
								<?php echo $v['image_id'] ? wp_get_attachment_image( $v['image_id'], 'medium_large', false, array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '(max-width: 700px) 85vw, 33vw' ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
							</div>
							<div class="fleet-card__body">
								<?php if ( $v['type'] ) : ?><p class="eyebrow"><?php echo esc_html( $v['type'] ); ?></p><?php endif; ?>
								<h3 class="fleet-card__name"><?php echo esc_html( $v['name'] ); ?></h3>
								<?php if ( $v['max'] || $v['luggage'] ) : ?>
									<ul class="fleet-card__specs">
										<?php if ( $v['max'] ) : ?>
											<li><?php echo lauke_icon( 'users' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><strong><?php echo esc_html( sprintf( /* translators: %d: pasajeros */ _n( 'Hasta %d pasajero', 'Hasta %d pasajeros', $v['max'], 'lauke-tours' ), $v['max'] ) ); ?></strong></li>
										<?php endif; ?>
										<?php foreach ( $v['luggage'] as $line ) : ?>
											<li><?php echo lauke_icon( 'luggage' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( $line ); ?></span></li>
										<?php endforeach; ?>
									</ul>
								<?php endif; ?>
								<?php if ( $v['amenities'] ) : ?>
									<ul class="fleet-card__amenities" aria-label="<?php esc_attr_e( 'Comodidades', 'lauke-tours' ); ?>">
										<?php foreach ( $v['amenities'] as $a ) : ?><li><?php echo esc_html( $a ); ?></li><?php endforeach; ?>
									</ul>
								<?php endif; ?>
								<?php // Cotizar este vehículo (TR7): al formulario de abajo con el vehículo elegido. ?>
								<a class="text-link fleet-card__quote" href="<?php echo esc_url( add_query_arg( 'vehiculo', $v['id'], get_permalink() ) . '#consulta-traslado' ); ?>"><?php esc_html_e( 'Cotizar este vehículo', 'lauke-tours' ); ?><span class="sr-only">: <?php echo esc_html( $v['label'] ); ?></span> <?php echo lauke_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
							</div>
						</article>
					</li>
				<?php endforeach; ?>
			</ul>
			<p class="small transfers-note"><?php echo esc_html( $fl['note'] ); ?></p>
		</section>
	<?php endif; ?>

	<?php $re = $args['reasons']; ?>
	<section class="section wrap" aria-labelledby="transfers-reasons-title">
		<?php lauke_primitive( 'section-heading', array( 'id' => 'transfers-reasons-title', 'eyebrow' => $re['eyebrow'], 'title' => $re['title'] ) ); ?>
		<ul class="card-grid card-grid--3 reason-grid">
			<?php foreach ( $re['items'] as $it ) : ?>
				<li class="reason-card">
					<span class="icon-badge icon-badge--light"><?php echo lauke_icon( $it['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<h3 class="reason-card__title"><?php echo esc_html( $it['title'] ); ?></h3>
					<p><?php echo esc_html( $it['text'] ); ?></p>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>

	<?php $c = $args['closing']; ?>
	<section class="wrap transfers-closing-wrap" aria-labelledby="transfers-closing-title">
		<div class="transfers-closing">
			<div class="transfers-closing__media"><?php echo wp_get_attachment_image( $c['image_id'], 'large', false, array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '(max-width: 960px) 100vw, 680px' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<div class="transfers-closing__text">
				<p class="eyebrow"><?php echo esc_html( $c['eyebrow'] ); ?></p>
				<h2 id="transfers-closing-title" class="transfers-closing__title"><?php echo esc_html( $c['title'] ); ?></h2>
				<p><?php echo esc_html( $c['text'] ); ?></p>
				<?php lauke_primitive( 'button', array( 'label' => $c['cta']['label'], 'url' => $c['cta']['url'] ) ); ?>
			</div>
		</div>
	</section>
</div>
