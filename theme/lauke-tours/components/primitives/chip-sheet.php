<?php
/**
 * Primitive: chips en una hoja (celular). Pedido 2026-10-28: con 10 etiquetas, deslizar de costado era incómodo.
 * En celular, la fila de chips se reemplaza por un botón "Tipo de experiencia: Todas" que abre una hoja con todas las
 * opciones; en computadora no se ve. Sin JS el botón queda oculto por CSS y se ve la fila; con JS lo decide la clase `has-dialog` del <html> desde el primer pintado (assets/js/sheet.js solo agrega el comportamiento).
 * El contenedor de la fila lleva `data-chip-sheet` (el CSS oculta la fila en celular cuando el <html> tiene `has-dialog`).
 *
 * $args: id, title (título de la hoja y del botón), items[{label, url, icon?, current?, filter?, count?}]. `filter`: en el home
 * la opción no navega, activa la pestaña de igual `data-filter`.
 */
defined( 'ABSPATH' ) || exit;
$items   = $args['items'];
$current = current( array_filter( $items, static fn( $i ) => ! empty( $i['current'] ) ) ) ?: $items[0];
$id      = $args['id'];
?>
<button type="button" class="chip-sheet__toggle" data-sheet-open="<?php echo esc_attr( $id ); ?>" aria-haspopup="dialog">
	<span class="chip-sheet__prefix"><?php echo esc_html( $args['title'] ); ?>:</span>
	<strong data-sheet-current><?php echo esc_html( $current['label'] ); ?></strong>
	<?php echo lauke_icon( 'chevron', '', 'chip-sheet__chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
</button>
<dialog class="sheet" id="<?php echo esc_attr( $id ); ?>" aria-labelledby="<?php echo esc_attr( $id ); ?>-title">
	<div class="sheet__head">
		<h2 id="<?php echo esc_attr( $id ); ?>-title" class="sheet__title"><?php echo esc_html( $args['title'] ); ?></h2>
		<button type="button" class="icon-button" data-sheet-close><?php echo lauke_icon( 'close', __( 'Cerrar', 'lauke-tours' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
	</div>
	<ul class="sheet__list">
		<?php foreach ( $items as $item ) : ?>
			<li>
				<a class="sheet__item" href="<?php echo esc_url( $item['url'] ); ?>"<?php echo ! empty( $item['filter'] ) ? ' data-sheet-filter="' . esc_attr( $item['filter'] ) . '"' : ''; ?><?php echo ! empty( $item['current'] ) ? ' aria-current="true"' : ''; ?>>
					<?php echo ! empty( $item['icon'] ) ? lauke_icon( $item['icon'], '', 'sheet__icon' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<span><?php echo esc_html( $item['label'] ); ?></span>
					<?php if ( ! empty( $item['count'] ) ) : ?><span class="sheet__count"><?php echo esc_html( sprintf( /* translators: %d: tours */ _n( '%d tour', '%d tours', $item['count'], 'lauke-tours' ), $item['count'] ) ); ?></span><?php endif; ?>
					<span class="sheet__radio" aria-hidden="true"></span><?php // una sola opción: círculo tipo radio en cada fila (pedido 2026-11-02: la ✓ parecía de selección múltiple) ?>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</dialog>
