<?php
/**
 * Pattern: Quiénes somos (Figma "Quiénes somos" + revisión del cliente #1, S1): intro con foto, franja de foto, cultura /
 * misión / visión en tres tarjetas iguales, "¿Qué ofrecemos?" (5 servicios), valores, equipo y cierre con WhatsApp.
 * $args: lauke_get_about_page().
 */
defined( 'ABSPATH' ) || exit;
$c = $args['culture'];
?>
<div class="about">
	<div class="wrap about-intro-wrap">
		<?php lauke_primitive( 'breadcrumb', array( 'items' => $args['breadcrumb'] ) ); ?>
		<header class="about-head">
			<p class="eyebrow"><?php echo esc_html( $args['eyebrow'] ); ?></p>
			<h1 class="about-head__title"><?php echo esc_html( $args['title'] ); ?></h1>
		</header>
		<div class="about-intro<?php echo $args['intro_image'] ? ' about-intro--media' : ''; ?>">
			<div class="about-intro__text">
				<?php foreach ( $args['intro'] as $p ) : ?><p><?php echo esc_html( $p ); ?></p><?php endforeach; ?>
			</div>
			<?php if ( $args['intro_image'] ) : ?>
				<div class="about-intro__media"><?php echo wp_get_attachment_image( $args['intro_image'], 'large', false, array( 'loading' => 'eager', 'sizes' => '(max-width: 960px) 100vw, 640px' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<?php endif; ?>
		</div>
	</div>

	<?php // Franja de foto con la frase de la cultura (el texto va en las tarjetas de abajo; revisión cliente #1, S1). ?>
	<section class="about-culture" aria-labelledby="about-culture-title">
		<?php echo wp_get_attachment_image( $c['image_id'], 'full', false, array( 'alt' => '', 'loading' => 'lazy', 'class' => 'about-culture__image', 'sizes' => '100vw' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<span class="about-culture__overlay" aria-hidden="true"></span>
		<div class="about-culture__text">
			<h2 id="about-culture-title" class="about-culture__title"><?php echo esc_html( $c['title'] ); ?></h2>
		</div>
	</section>

	<div class="wrap">
		<div class="about-mission">
			<?php foreach ( $args['mission'] as $i => $m ) : ?>
				<section class="about-mission__card" aria-labelledby="about-mission-<?php echo (int) $i; ?>">
					<h2 id="about-mission-<?php echo (int) $i; ?>" class="about-mission__title"><?php echo esc_html( $m['title'] ); ?></h2>
					<p><?php echo esc_html( $m['text'] ); ?></p>
				</section>
			<?php endforeach; ?>
		</div>
	</div>

	<?php $o = $args['offers']; ?>
	<section class="section wrap" aria-labelledby="about-offers-title">
		<h2 id="about-offers-title" class="about-section-title"><?php echo esc_html( $o['title'] ); ?></h2>
		<?php // Cinco servicios en tarjetas compactas; en pantallas angostas se deslizan (sin rotación automática). ?>
		<ul class="offer-chips" aria-label="<?php esc_attr_e( 'Servicios', 'lauke-tours' ); ?>">
			<?php foreach ( $o['items'] as $it ) : ?>
				<li class="offer-chip">
					<span class="offer-chip__icon" aria-hidden="true"><?php echo lauke_icon( $it['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<h3 class="offer-chip__title"><a class="card-link" href="<?php echo esc_url( $it['url'] ); ?>"><?php echo esc_html( $it['title'] ); ?></a></h3>
					<p><?php echo esc_html( $it['text'] ); ?></p>
					<span class="offer-chip__go" aria-hidden="true"><?php echo lauke_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>

	<?php $v = $args['values']; ?>
	<section class="section wrap about-values" aria-labelledby="about-values-title">
		<h2 id="about-values-title" class="about-section-title"><?php echo esc_html( $v['title'] ); ?></h2>
		<ol class="values-grid">
			<?php foreach ( $v['items'] as $i => $it ) : ?>
				<li class="value-card">
					<span class="value-card__n" aria-hidden="true"><?php echo esc_html( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
					<div>
						<h3 class="value-card__title"><?php echo esc_html( $it['title'] ); ?></h3>
						<p><?php echo esc_html( $it['text'] ); ?></p>
					</div>
				</li>
			<?php endforeach; ?>
		</ol>
	</section>

	<?php $t = $args['team']; ?>
	<?php if ( $t['items'] ) : ?>
		<section class="section wrap" aria-labelledby="about-team-title">
			<?php lauke_primitive( 'section-heading', array( 'id' => 'about-team-title', 'eyebrow' => $t['eyebrow'], 'title' => $t['title'] ) ); ?>
			<ul class="card-grid card-grid--3 team-grid">
				<?php foreach ( $t['items'] as $person ) : ?>
					<li class="team-card">
						<div class="team-card__media">
							<?php
							// Handoff §6.3 TeamCard: texto alternativo descriptivo (el de la biblioteca o "Retrato de …").
							echo $person['image_id'] ? wp_get_attachment_image( $person['image_id'], 'medium_large', false, array( 'alt' => $person['alt'], 'loading' => 'lazy', 'sizes' => '(max-width: 700px) 100vw, 33vw' ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput
							?>
						</div>
						<div class="team-card__body">
							<h3 class="team-card__name"><?php echo esc_html( $person['name'] ); ?></h3>
							<?php if ( $person['role'] ) : ?><p><?php echo esc_html( $person['role'] ); ?></p><?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>
	<?php lauke_pattern( 'home/cta', $args['cta'] ); // "¿Listo para planificar tu viaje?" antes del pie (S1) ?>
</div>
