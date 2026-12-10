<?php
/**
 * Primitive: breadcrumb. $args['items']: [{label,url}] (el último sin url = página actual).
 * En la marca blanca de hoteles no se muestra: "Inicio" lleva al home de Lauke y saca del contexto del hotel.
 */
defined( 'ABSPATH' ) || exit;
if ( empty( $args['items'] ) || ( function_exists( 'lauke_current_hotel' ) && lauke_current_hotel() ) ) {
	return;
}
lauke_seo_breadcrumb_schema( $args['items'] ); // JSON-LD BreadcrumbList con estas mismas migas (inc/compat/seo.php)
?>
<nav class="breadcrumb" aria-label="<?php esc_attr_e( 'Ruta de navegación', 'lauke-tours' ); ?>">
	<ol>
		<?php foreach ( $args['items'] as $crumb ) : ?>
			<li>
				<?php if ( $crumb['url'] ) : ?>
					<a href="<?php echo esc_url( $crumb['url'] ); ?>"><?php echo esc_html( $crumb['label'] ); ?></a>
				<?php else : ?>
					<span aria-current="page"><?php echo esc_html( $crumb['label'] ); ?></span>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ol>
</nav>
