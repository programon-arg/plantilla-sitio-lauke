<?php
/** Pattern: datos clave de la ficha (decisión 10). $args['facts']: [{icon,label,value,wide?}]; opcional facts_label. */
defined( 'ABSPATH' ) || exit;
if ( ! $args['facts'] ) {
	return;
}
?>
<ul class="tour-facts" aria-label="<?php echo esc_attr( $args['facts_label'] ?? __( 'Datos del tour', 'lauke-tours' ) ); ?>">
	<?php foreach ( $args['facts'] as $f ) : ?>
		<li class="tour-facts__item<?php echo ! empty( $f['wide'] ) ? ' tour-facts__item--wide' : ''; ?>">
			<?php echo lauke_icon( $f['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<span>
				<span class="tour-facts__label"><?php echo esc_html( $f['label'] ); ?><span class="sr-only">:</span></span>
				<strong class="tour-facts__value"><?php echo esc_html( $f['value'] ); ?></strong>
			</span>
		</li>
	<?php endforeach; ?>
</ul>
