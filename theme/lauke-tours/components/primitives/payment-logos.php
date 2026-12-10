<?php
/**
 * Primitive: logos de medios de pago en fichas (pie y popup de la ficha). $args: groups (lauke_payment_methods()),
 * heading (h2|h3|''): con título por grupo o una sola lista; size ('sm' en el pie);
 * variant ('marquee' en el panel de reserva).
 */
defined( 'ABSPATH' ) || exit;
$heading = $args['heading'] ?? '';
$size    = $args['size'] ?? '';
$variant = $args['variant'] ?? '';

if ( 'marquee' === $variant ) :
	$items = array();
	foreach ( $args['groups'] as $group ) {
		$items = array_merge( $items, $group['items'] );
	}
	?>
	<div class="payment-logos payment-logos--marquee" data-marquee data-marquee-speed="26">
		<ul class="payment-logos__list marquee" data-marquee-track tabindex="0" aria-label="<?php esc_attr_e( 'Medios de pago aceptados', 'lauke-tours' ); ?>">
			<?php foreach ( $items as $method ) : ?>
				<li class="payment-logos__item"><img src="<?php echo esc_url( $method['src'] ); ?>"<?php echo ! empty( $method['size'][0] ) ? ' width="' . (int) $method['size'][0] . '" height="' . (int) $method['size'][1] . '"' : ''; ?> alt="<?php echo esc_attr( $method['label'] ); ?>" loading="lazy" decoding="async"></li>
			<?php endforeach; ?>
		</ul>
	</div>
	<?php
	return;
endif;
?>
<div class="payment-logos<?php echo $size ? ' payment-logos--' . esc_attr( $size ) : ''; ?>">
	<?php foreach ( $args['groups'] as $g ) : ?>
		<?php if ( $heading ) : ?><<?php echo esc_html( $heading ); ?> class="payment-logos__title"><?php echo esc_html( $g['title'] ); ?></<?php echo esc_html( $heading ); ?>><?php endif; ?>
		<ul class="payment-logos__list"<?php echo $heading ? '' : ' aria-label="' . esc_attr( $g['title'] ) . '"'; ?>>
			<?php foreach ( $g['items'] as $m ) : ?>
				<li class="payment-logos__item"><img src="<?php echo esc_url( $m['src'] ); ?>"<?php echo ! empty( $m['size'][0] ) ? ' width="' . (int) $m['size'][0] . '" height="' . (int) $m['size'][1] . '"' : ''; ?> alt="<?php echo esc_attr( $m['label'] ); ?>" loading="lazy" decoding="async"></li>
			<?php endforeach; ?>
		</ul>
	<?php endforeach; ?>
</div>
