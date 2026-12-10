<?php
/**
 * Primitive: tarjeta de nota del blog (Figma "Blog Index" y home): foto, antetítulo, título (máx. 2 líneas) y
 * "Leer artículo" siempre al pie de la tarjeta.
 * La card completa es un único enlace. $args: title, url, image_id, category.
 */
defined( 'ABSPATH' ) || exit;
$p = $args;
?>
<article class="post-card">
	<div class="post-card__media">
		<?php
		echo $p['image_id'] // phpcs:ignore WordPress.Security.EscapeOutput
			? wp_get_attachment_image( $p['image_id'], 'medium_large', false, array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '(max-width: 700px) 100vw, 33vw' ) )
			: '<span class="media-missing" aria-hidden="true"></span>';
		?>
	</div>
	<?php if ( $p['category'] ) : ?><p class="eyebrow"><?php echo esc_html( $p['category'] ); ?></p><?php endif; ?>
	<h3 class="post-card__title"><a class="card-link" href="<?php echo esc_url( $p['url'] ); ?>"><?php echo esc_html( $p['title'] ); ?></a></h3>
	<span class="post-card__more" aria-hidden="true"><?php esc_html_e( 'Leer artículo', 'lauke-tours' ); ?> <?php echo lauke_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
</article>
