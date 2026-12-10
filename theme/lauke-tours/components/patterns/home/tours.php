<?php
/**
 * Pattern: tours con filtros (Figma › Home: Destacados / Vinos y sabores / Aventura / Montaña). $args: eyebrow, title,
 * lead, all{label,url}, items[TourCard + groups], filters[{key,label,url}]. Sin JS los filtros son enlaces a la
 * categoría y se ven los destacados; con JS (home.js) filtran en el lugar.
 */
defined( 'ABSPATH' ) || exit;
if ( empty( $args['items'] ) ) {
	return;
}
?>
<section class="section section--warm" aria-labelledby="home-tours-title" data-tour-filter>
	<div class="wrap">
		<div class="section-head-row">
			<?php lauke_primitive( 'section-heading', $args + array( 'id' => 'home-tours-title', 'align' => 'start' ) ); ?>
			<?php lauke_primitive( 'button', array( 'label' => $args['all']['label'], 'url' => $args['all']['url'], 'variant' => 'outline', 'attrs' => array( 'class' => 'section-head-row__action' ) ) ); ?>
		</div>
		<?php if ( ! empty( $args['filters'] ) ) : ?>
			<div class="tour-filter-wrap" data-chip-sheet data-chip-overflow>
				<div class="tour-filter" role="group" aria-label="<?php esc_attr_e( 'Filtrar tours', 'lauke-tours' ); ?>">
					<?php foreach ( $args['filters'] as $i => $f ) : ?>
						<a class="tour-filter__item" href="<?php echo esc_url( $f['url'] ); ?>" data-filter="<?php echo esc_attr( $f['key'] ); ?>"<?php echo 0 === $i ? ' aria-current="true"' : ''; ?>><?php echo esc_html( $f['label'] ); ?></a>
					<?php endforeach; ?>
					<?php // Computadora: si no entran en una línea, las que sobran se ocultan y este botón abre la hoja con todas (pedido 2026-11-16). ?>
					<button type="button" class="tour-filter__item tour-filter__more" data-sheet-open="home-tours-sheet" aria-haspopup="dialog" hidden><?php echo lauke_icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Ver todas las categorías', 'lauke-tours' ); ?></button>
				</div>
				<?php
				// Celular: hoja con todas las pestañas (pedido 2026-10-28: deslizar 10 de costado era incómodo).
				lauke_primitive( 'chip-sheet', array(
					'id'    => 'home-tours-sheet',
					'title' => __( 'Tipo de experiencia', 'lauke-tours' ),
					'items' => array_map( static fn( $f, $i ) => array( 'label' => $f['label'], 'url' => $f['url'], 'icon' => $f['icon'] ?? '', 'filter' => $f['key'], 'current' => 0 === $i ), $args['filters'], array_keys( $args['filters'] ) ),
				) );
				?>
			</div>
		<?php endif; ?>
		<ul class="card-grid card-grid--4 home-tours__grid" aria-live="polite">
			<?php $shown = 0; ?>
			<?php foreach ( $args['items'] as $tour ) : $visible = in_array( 'destacados', $tour['groups'] ?? array( 'destacados' ), true ); ?>
				<?php // data-mobile-extra: del 5.º visible en adelante (en celular se muestran 4; home.js lo recalcula al filtrar). ?>
				<li data-groups="<?php echo esc_attr( implode( ' ', $tour['groups'] ?? array( 'destacados' ) ) ); ?>"<?php echo $visible ? ( ++$shown > 4 ? ' data-mobile-extra' : '' ) : ' hidden'; ?>><?php lauke_primitive( 'tour-card', $tour ); ?></li>
			<?php endforeach; ?>
		</ul>
		<p class="section-end section-end--mobile"><?php lauke_primitive( 'button', array( 'label' => $args['all']['label'], 'url' => $args['all']['url'], 'variant' => 'outline' ) ); ?></p>
	</div>
</section>
