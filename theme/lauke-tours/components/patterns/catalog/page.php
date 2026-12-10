<?php
/**
 * Pattern: catálogo de tours (Figma "Catálogo 02"). $args: lauke_get_catalog().
 * Orden: encabezado, etiquetas de experiencias, resultados (contador, grilla, paginación), contenido SEO de la
 * categoría (decisión 1: debajo de la grilla), "Viví Mendoza a tu manera".
 */
defined( 'ABSPATH' ) || exit;

$f = $args['filters'];
$v = $f['values'];
?>
<div class="catalog">
	<div class="wrap">
		<?php lauke_primitive( 'breadcrumb', array( 'items' => $args['breadcrumb'] ) ); ?>
		<header class="catalog__head">
			<p class="eyebrow"><?php echo esc_html( $args['eyebrow'] ); ?></p>
			<h1 class="catalog__title"><?php echo esc_html( $args['title'] ); ?></h1>
			<?php if ( $args['lead'] ) : ?><p class="lead"><?php echo esc_html( $args['lead'] ); ?></p><?php endif; ?>
		</header>

		<?php // Etiquetas de experiencias en lugar del buscador con categoría y zona (revisión del cliente #1, H15). ?>
		<nav class="catalog-tags" aria-label="<?php esc_attr_e( 'Tipos de experiencia', 'lauke-tours' ); ?>" data-chip-sheet data-chip-overflow>
			<ul class="catalog-tags__list">
				<?php foreach ( $args['tags'] as $tag ) : ?>
					<li><a class="catalog-tags__item" href="<?php echo esc_url( $tag['url'] ); ?>"<?php echo $tag['current'] ? ' aria-current="page"' : ''; ?>><?php echo lauke_icon( $tag['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( $tag['label'] ); ?></span></a></li>
				<?php endforeach; ?>
				<?php // Computadora: una sola línea; las que no entran se ocultan y este botón abre la hoja con todas (como en el home, 2026-11-16). ?>
				<li class="catalog-tags__more-item" hidden><button type="button" class="catalog-tags__item catalog-tags__more" data-sheet-open="catalog-tags-sheet" aria-haspopup="dialog"><?php echo lauke_icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Ver todas las categorías', 'lauke-tours' ); ?></span></button></li>
			</ul>
			<?php lauke_primitive( 'chip-sheet', array( 'id' => 'catalog-tags-sheet', 'title' => __( 'Tipo de experiencia', 'lauke-tours' ), 'items' => $args['tags'] ) ); // celular: hoja con todas ?>
		</nav>


		<?php
		// Celular (2026-11-04): una fila "Filtros (n)" + Ordenar; Filtros abre una hoja con Tipo de experiencia y Zona, y
		// debajo se ven los filtros activos para quitarlos (patrón GetYourGuide/Airbnb). Con JS (clase has-dialog); sin JS
		// y en compu se ven los controles de siempre.
		$active_tag  = current( array_filter( $args['tags'], static fn( $t ) => $t['current'] && $t !== $args['tags'][0] ) );
		$active_zone = $args['zones'] ? current( array_filter( $args['zones'], static fn( $z ) => $z['current'] && $z !== $args['zones'][0] ) ) : false;
		$active_n    = (int) (bool) $active_tag + (int) (bool) $active_zone;
		?>
		<div class="catalog-mobile">
			<div class="catalog-mobile__row">
				<button type="button" class="catalog-mobile__filters" data-sheet-open="catalog-filters-sheet" aria-haspopup="dialog">
					<?php echo lauke_icon( 'sliders' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<span><?php esc_html_e( 'Filtros', 'lauke-tours' ); ?></span>
					<?php if ( $active_n ) : ?><span class="catalog-mobile__badge"><span class="sr-only">(<?php echo esc_html( sprintf( /* translators: %d: filtros activos */ _n( '%d activo', '%d activos', $active_n, 'lauke-tours' ), $active_n ) ); ?>)</span><span aria-hidden="true"><?php echo (int) $active_n; ?></span></span><?php endif; ?>
				</button>
				<div class="catalog-mobile__sort"><?php lauke_primitive( 'field-menu', array( 'label' => __( 'Ordenar', 'lauke-tours' ), 'items' => $args['sort'], 'rel' => 'nofollow', 'icon' => 'sort' ) ); ?></div>
			</div>
			<?php if ( $active_n ) : ?>
				<ul class="catalog-mobile__active" aria-label="<?php esc_attr_e( 'Filtros activos', 'lauke-tours' ); ?>">
					<?php foreach ( array( array( $active_tag, $args['tags'][0]['url'] ), array( $active_zone, $active_zone ? $args['zones'][0]['url'] : '' ) ) as [ $item, $remove ] ) : ?>
						<?php if ( $item ) : ?>
							<li><a class="catalog-mobile__chip" href="<?php echo esc_url( $remove ); ?>"><span><?php echo esc_html( $item['label'] ); ?></span><?php echo lauke_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="sr-only"> — <?php esc_html_e( 'quitar filtro', 'lauke-tours' ); ?></span></a></li>
						<?php endif; ?>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<dialog class="sheet" id="catalog-filters-sheet" aria-labelledby="catalog-filters-title">
				<div class="sheet__head">
					<h2 id="catalog-filters-title" class="sheet__title"><?php esc_html_e( 'Filtros', 'lauke-tours' ); ?></h2>
					<button type="button" class="icon-button" data-sheet-close><?php echo lauke_icon( 'close', __( 'Cerrar', 'lauke-tours' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
				</div>
				<?php
				$groups = array( array( __( 'Tipo de experiencia', 'lauke-tours' ), $args['tags'] ) );
				if ( $args['zones'] ) {
					$groups[] = array( __( 'Zona', 'lauke-tours' ), $args['zones'] );
				}
				foreach ( $groups as [ $title, $items ] ) :
					?>
					<h3 class="sheet__group"><?php echo esc_html( $title ); ?></h3>
					<ul class="sheet__list">
						<?php foreach ( $items as $item ) : ?>
							<li><a class="sheet__item" href="<?php echo esc_url( $item['url'] ); ?>"<?php echo $item['current'] ? ' aria-current="true"' : ''; ?>>
								<?php echo ! empty( $item['icon'] ) ? lauke_icon( $item['icon'], '', 'sheet__icon' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<span><?php echo esc_html( $item['label'] ); ?></span>
								<?php if ( ! empty( $item['count'] ) ) : ?><span class="sheet__count"><?php echo esc_html( sprintf( /* translators: %d: tours */ _n( '%d tour', '%d tours', $item['count'], 'lauke-tours' ), $item['count'] ) ); ?></span><?php endif; ?>
								<span class="sheet__radio" aria-hidden="true"></span>
							</a></li>
						<?php endforeach; ?>
					</ul>
				<?php endforeach; ?>
			</dialog>
		</div>

		<div class="catalog-bar">
			<?php if ( $args['zones'] ) : // Zona: solo zonas con tours para la experiencia elegida (2026-11-02), con la cantidad. ?>
				<div class="catalog-bar__zone"><?php lauke_primitive( 'field-menu', array( 'label' => __( 'Zona', 'lauke-tours' ), 'items' => $args['zones'] ) ); ?></div>
			<?php endif; ?>
			<p class="catalog-bar__count" role="status">
				<?php
				/* translators: %d: cantidad de tours */
				echo esc_html( sprintf( _n( '%d experiencia para descubrir', '%d experiencias para descubrir', $args['total'], 'lauke-tours' ), $args['total'] ) );
				?>
			</p>
			<?php if ( $f['active'] ) : ?>
				<a class="text-link catalog-bar__clear" href="<?php echo esc_url( $f['clear_url'] ); ?>"><?php esc_html_e( 'Limpiar filtros', 'lauke-tours' ); ?> <?php echo lauke_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			<?php endif; ?>
			<?php // Ordenar a la derecha: zona y cantidad juntas a la izquierda (la cantidad depende del filtro; 2026-11-04). ?>
			<div class="catalog-bar__sort"><?php lauke_primitive( 'field-menu', array( 'label' => __( 'Ordenar', 'lauke-tours' ), 'items' => $args['sort'], 'rel' => 'nofollow' ) ); ?></div>
		</div>

		<?php if ( $args['cards'] ) : ?>
			<h2 class="sr-only"><?php esc_html_e( 'Resultados', 'lauke-tours' ); ?></h2>
			<ul class="card-grid card-grid--4 catalog__grid">
				<?php foreach ( $args['cards'] as $card ) : ?>
					<li><?php lauke_primitive( 'tour-card', $card ); ?></li>
				<?php endforeach; ?>
			</ul>
			<?php lauke_pattern( 'catalog/pagination', $args['pagination'] ); ?>
		<?php else : ?>
			<div class="catalog-empty">
				<h2><?php esc_html_e( 'No encontramos ese plan.', 'lauke-tours' ); ?></h2>
				<p><?php esc_html_e( 'Probá con otra categoría o consultanos por un viaje a medida.', 'lauke-tours' ); ?></p>
				<?php lauke_primitive( 'button', array( 'label' => __( 'Ver todos los tours', 'lauke-tours' ), 'url' => $args['all_url'] ) ); ?>
			</div>
		<?php endif; ?>
	</div>

	<?php lauke_pattern( 'catalog/seo', $args['seo'] ); ?>
	<?php
	// Aventura: sus actividades como accesos directos (auditoría SEO 2026-11-10), arriba de "Viví Mendoza a tu manera".
	lauke_pattern( 'catalog/explore', array( 'items' => $args['activities'] ?? array(), 'id' => 'catalog-activities-title', 'eyebrow' => __( 'Turismo aventura', 'lauke-tours' ), 'title' => __( 'Explorá por actividad', 'lauke-tours' ), 'columns' => 3 ) );
	?>
	<?php lauke_pattern( 'catalog/explore', array( 'items' => $args['explore'] ) ); ?>
</div>
