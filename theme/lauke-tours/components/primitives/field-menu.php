<?php
/**
 * Primitive: campo desplegable (Zona y Ordenar del catálogo; 2026-11-04: los dos iguales, con los estilos del theme,
 * en vez de un select nativo y un popup). Misma pieza que el selector de idioma/moneda: <details> (funciona sin JS;
 * nav.js cierra al hacer clic afuera y con Escape). Las opciones son enlaces.
 * $args: label (p. ej. "Zona"), items[{label, url, current, count?}], rel? ('nofollow'), icon? (versión compacta:
 * ícono + label a la vista, el valor elegido solo para lectores de pantalla; se ve marcado al abrir la lista).
 */
defined( 'ABSPATH' ) || exit;
$items   = $args['items'];
$current = current( array_filter( $items, static fn( $i ) => ! empty( $i['current'] ) ) ) ?: $items[0];
$rel     = ! empty( $args['rel'] ) ? ' rel="' . esc_attr( $args['rel'] ) . '"' : '';
?>
<details class="switcher field-menu" data-switcher>
	<summary class="field-menu__toggle">
		<?php if ( ! empty( $args['icon'] ) ) : // compacto (celular): ícono + label; el valor elegido, solo para lectores de pantalla ?>
			<?php echo lauke_icon( $args['icon'], '', 'field-menu__icon' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<span class="field-menu__label"><?php echo esc_html( $args['label'] ); ?></span>
			<strong class="sr-only">: <?php echo esc_html( $current['label'] ); ?></strong>
		<?php else : ?>
			<span class="field-menu__label"><?php echo esc_html( $args['label'] ); ?>:</span>
			<strong class="field-menu__value"><?php echo esc_html( $current['label'] ); ?></strong>
		<?php endif; ?>
		<?php echo lauke_icon( 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</summary>
	<div class="switcher__menu field-menu__menu">
		<ul>
			<?php foreach ( $items as $item ) : ?>
				<li><a class="switcher__option field-menu__option" href="<?php echo esc_url( $item['url'] ); ?>"<?php echo $rel; // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo ! empty( $item['current'] ) ? ' aria-current="true"' : ''; ?>>
					<span><?php echo esc_html( $item['label'] ); ?></span>
					<?php if ( ! empty( $item['count'] ) ) : ?><small><span class="sr-only">, </span><?php echo esc_html( sprintf( /* translators: %d: tours */ _n( '%d tour', '%d tours', $item['count'], 'lauke-tours' ), $item['count'] ) ); ?></small><?php endif; ?>
				</a></li>
			<?php endforeach; ?>
		</ul>
	</div>
</details>
