<?php
/** Primitive: PackageCard (handoff §6.3 · Figma "Paquetes 01"). Card completa = un enlace. $args: lauke_get_package_card(). */
defined( 'ABSPATH' ) || exit;
$p = $args;
?>
<article class="package-card">
	<div class="package-card__media">
		<?php
		echo $p['image_id'] // phpcs:ignore WordPress.Security.EscapeOutput
			? wp_get_attachment_image( $p['image_id'], 'medium_large', false, array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '(max-width: 700px) 100vw, 33vw' ) )
			: '<span class="media-missing" aria-hidden="true"></span>';
		?>
		<span class="tour-card__badge"><?php esc_html_e( 'Paquete', 'lauke-tours' ); ?></span>
	</div>
	<div class="package-card__body">
		<?php if ( $p['days'] ) : ?><p class="eyebrow"><?php echo esc_html( $p['days'] ); ?></p><?php endif; ?>
		<h3 class="package-card__title"><a class="card-link" href="<?php echo esc_url( $p['url'] ); ?>"><?php echo esc_html( $p['title'] ); ?></a></h3>
		<?php if ( $p['attribute'] ) : ?><p class="package-card__attr"><?php echo esc_html( $p['attribute'] ); ?></p><?php endif; ?>
		<p class="package-card__more" aria-hidden="true"><span><?php esc_html_e( 'Ver paquete', 'lauke-tours' ); ?></span><?php echo lauke_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
	</div>
</article>
