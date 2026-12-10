<?php
/**
 * Pattern: página de contacto (Figma "Contacto"): formulario + "Contacto directo" sobre fondo cálido, y
 * "Estamos para ayudarte" con la tarjeta "¿Preferís hablar?". $args: lauke_get_contact_page().
 */
defined( 'ABSPATH' ) || exit;
$d = $args['direct'];
$c = $args['call'];
?>
<div class="contact-page">
	<section class="contact-hero" aria-labelledby="contact-title">
		<div class="wrap contact-hero__grid">
			<div class="contact-hero__main">
				<p class="eyebrow"><?php echo esc_html( $args['intro']['eyebrow'] ); ?></p>
				<h1 id="contact-title" class="contact-hero__title"><?php echo esc_html( $args['intro']['title'] ); ?></h1>
				<p class="lead"><?php echo esc_html( $args['intro']['lead'] ); ?></p>
				<?php if ( $args['form'] ) : ?>
					<?php lauke_pattern( 'form/consult-form', $args['form'] + array( 'class' => 'consult-form--card' ) ); ?>
				<?php else : ?>
					<?php lauke_primitive( 'button', array( 'label' => __( 'Escribinos por WhatsApp', 'lauke-tours' ), 'url' => lauke_whatsapp_url(), 'icon' => 'chat', 'attrs' => array( 'target' => '_blank', 'rel' => 'noopener' ) ) ); ?>
				<?php endif; ?>
			</div>

			<aside class="contact-direct" aria-labelledby="contact-direct-title">
				<p class="eyebrow"><?php echo esc_html( $d['eyebrow'] ); ?></p>
				<h2 id="contact-direct-title" class="contact-direct__title"><?php echo esc_html( $d['title'] ); ?></h2>
				<ul class="contact-direct__list">
					<?php foreach ( $d['items'] as $item ) : ?>
						<li>
							<?php
							$tag   = $item['url'] ? 'a' : 'div';
							$attrs = $item['url'] ? ' href="' . esc_url( $item['url'] ) . '"' . ( ! empty( $item['external'] ) ? ' target="_blank" rel="noopener"' : '' ) : '';
							?>
							<<?php echo $tag . $attrs; // phpcs:ignore WordPress.Security.EscapeOutput -- etiqueta fija, atributos escapados ?> class="contact-direct__item">
								<span class="contact-direct__icon"><?php echo lauke_icon( $item['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
								<span>
									<span class="contact-direct__label"><?php echo esc_html( $item['label'] ); ?></span>
									<strong class="contact-direct__value"><?php echo esc_html( $item['value'] ); ?></strong>
									<?php if ( $item['url'] && ! empty( $item['external'] ) ) : ?><span class="sr-only"><?php esc_html_e( '(se abre en una pestaña nueva)', 'lauke-tours' ); ?></span><?php endif; ?>
								</span>
							</<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
						</li>
					<?php endforeach; ?>
				</ul>
				<div class="contact-direct__note">
					<span class="contact-direct__note-icon"><?php echo lauke_icon( 'headset' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<div>
						<p class="contact-direct__note-title"><?php echo esc_html( $d['note']['title'] ); ?></p>
						<p><?php echo esc_html( $d['note']['text'] ); ?></p>
					</div>
				</div>
			</aside>
		</div>
	</section>

	<section class="section contact-help" aria-labelledby="contact-help-title">
		<div class="wrap contact-help__grid">
			<div class="contact-help__text">
				<p class="eyebrow"><?php echo esc_html( $args['help']['eyebrow'] ); ?></p>
				<h2 id="contact-help-title"><?php echo esc_html( $args['help']['title'] ); ?></h2>
				<p class="lead"><?php echo esc_html( $args['help']['text'] ); ?></p>
			</div>
			<div class="contact-call">
				<?php echo $c['image_id'] ? wp_get_attachment_image( $c['image_id'], 'large', false, array( 'alt' => '', 'loading' => 'lazy', 'class' => 'contact-call__image', 'sizes' => '(max-width: 960px) 100vw, 640px' ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<span class="contact-call__overlay" aria-hidden="true"></span>
				<div class="contact-call__body">
					<span class="contact-call__icon"><?php echo lauke_icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<p class="eyebrow"><?php echo esc_html( $c['eyebrow'] ); ?></p>
					<h2 class="contact-call__title"><?php echo esc_html( $c['title'] ); ?></h2>
					<p><?php echo esc_html( $c['text'] ); ?></p>
					<a class="button button--outline contact-call__button" href="<?php echo esc_url( $c['url'] ); ?>" target="_blank" rel="noopener">
						<span><?php echo esc_html( $c['label'] ); ?></span><?php echo lauke_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<span class="sr-only"><?php esc_html_e( '(abre WhatsApp en una pestaña nueva)', 'lauke-tours' ); ?></span>
					</a>
				</div>
			</div>
		</div>
	</section>
</div>
