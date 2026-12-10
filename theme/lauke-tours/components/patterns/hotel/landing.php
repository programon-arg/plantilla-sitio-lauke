<?php
/**
 * Pattern: landing de marca blanca de un hotel. Recrea la plantilla Elementor "Vista de Hotel" (#19681):
 * nombre, banner, "Viajá mejor, pagá menos" con 3 beneficios, "Actividades disponibles" y compartir.
 * Sin Figma (decisión 2026-10-07): componentes del theme con la paleta del hotel. La cabecera con el logo del
 * hotel la pone header.php (contexto de hotel). $args: lauke_get_hotel_landing().
 */
defined( 'ABSPATH' ) || exit;
?>
<div class="hotel-landing">
	<div class="wrap">
		<?php
		lauke_pattern( 'tour/header', array(
			'breadcrumb'  => array(),
			'eyebrow'     => '',
			'title'       => $args['title'],
			'subtitle'    => '',
			'meta'        => array(),
			'url'         => $args['url'],
			'share_label' => __( 'Compartir esta página', 'lauke-tours' ),
			'copy_label'  => __( 'Copiar enlace de esta página', 'lauke-tours' ),
		) );
		?>

		<?php if ( $args['banner'] ) : ?>
			<?php
			$b       = $args['banner'];
			$main_id = $b['desktop'] ?: $b['mobile'];
			$alt     = (string) get_post_meta( $main_id, '_wp_attachment_image_alt', true );
			?>
			<picture class="hotel-landing__banner">
				<?php if ( $b['desktop'] && $b['mobile'] ) : ?>
					<source media="(max-width: 700px)" srcset="<?php echo esc_attr( (string) wp_get_attachment_image_srcset( $b['mobile'], 'large' ) ?: (string) wp_get_attachment_image_url( $b['mobile'], 'large' ) ); ?>" sizes="100vw">
				<?php endif; ?>
				<?php echo wp_get_attachment_image( $main_id, 'full', false, array( 'alt' => $alt, 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(max-width: 1344px) 100vw, 1280px' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</picture>
		<?php endif; ?>

		<section class="hotel-landing__benefits" aria-labelledby="hotel-benefits-title">
			<h2 id="hotel-benefits-title" class="hotel-landing__subtitle"><?php echo esc_html( $args['benefits']['title'] ); ?></h2>
			<ul class="hotel-benefits">
				<?php foreach ( $args['benefits']['items'] as $b ) : ?>
					<li class="hotel-benefit">
						<span class="hotel-benefit__icon"><?php echo lauke_icon( $b['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
						<div>
							<h3 class="hotel-benefit__title"><?php echo esc_html( $b['title'] ); ?></h3>
							<p><?php echo esc_html( $b['text'] ); ?></p>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>

		<section class="hotel-landing__tours" aria-labelledby="hotel-tours-title">
			<h2 id="hotel-tours-title" class="hotel-landing__subtitle"><?php echo esc_html( $args['tours_title'] ); ?></h2>
			<?php if ( $args['tours'] ) : ?>
				<ul class="card-grid card-grid--3">
					<?php foreach ( $args['tours'] as $card ) : ?><li><?php lauke_primitive( 'tour-card', $card ); ?></li><?php endforeach; ?>
				</ul>
			<?php else : ?>
				<div class="catalog-empty">
					<p><?php esc_html_e( 'Pronto vas a encontrar acá las experiencias para huéspedes. Mientras tanto, escribinos y te ayudamos a armar tu día.', 'lauke-tours' ); ?></p>
					<?php lauke_primitive( 'button', array( 'label' => __( 'Escribinos por WhatsApp', 'lauke-tours' ), 'url' => $args['whatsapp'], 'icon' => 'chat', 'attrs' => array( 'target' => '_blank', 'rel' => 'noopener' ) ) ); ?>
				</div>
			<?php endif; ?>
		</section>
	</div>
</div>
