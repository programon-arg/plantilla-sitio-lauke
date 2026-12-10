<?php
/**
 * Paso 1 "Tu experiencia" (Figma "Reservar 02"). Override de woocommerce/templates/cart/cart.php (@version 10.1.0 base).
 * Fecha y viajeros no se editan acá: "Cambiar" lleva a la ficha (decisión 2026-10-07, CHECKOUT.md).
 * Los cupones y las bajas los procesa WC_Form_Handler (POST/GET a esta página), no este template.
 * Sin información repetida (pedido 2026-10-15): cada tour aparece una vez (foto, fecha, viajeros, precio, Cambiar/
 * Quitar); el resumen de la derecha solo lleva descuentos, total, cupón y "Continuar". En celular, "Continuar" va en una
 * barra fija con el total (checkout.css).
 */
defined( 'ABSPATH' ) || exit;

$summary = lauke_trip_summary_from_cart();

do_action( 'woocommerce_before_cart' );
?>
<?php lauke_pattern( 'checkout/steps', lauke_checkout_steps( 'experience', $summary['gift_only'] ) ); ?>
<div class="checkout-grid">
	<div class="checkout-main">
		<header class="checkout-head">
			<?php if ( $summary['gift_only'] ) : // solo gift cards: no hay fecha ni viajeros ?>
				<h1 class="checkout-head__title"><?php esc_html_e( 'Revisá tu compra.', 'lauke-tours' ); ?></h1>
				<p class="lead"><?php esc_html_e( 'Monto y destinatario en un mismo lugar.', 'lauke-tours' ); ?></p>
			<?php else : ?>
				<h1 class="checkout-head__title"><?php esc_html_e( 'Revisá tu experiencia.', 'lauke-tours' ); ?></h1>
				<p class="lead"><?php esc_html_e( 'Fecha, viajeros y precio en un mismo lugar.', 'lauke-tours' ); ?></p>
			<?php endif; ?>
		</header>

		<?php do_action( 'woocommerce_before_cart_table' ); ?>
		<ul class="cart-lines">
			<?php foreach ( $summary['lines'] as $line ) : ?>
				<li class="cart-line">
					<a class="cart-line__media" href="<?php echo esc_url( $line['url'] ); ?>" tabindex="-1" aria-hidden="true">
						<?php echo $line['image_id'] ? wp_get_attachment_image( $line['image_id'], 'medium', false, array( 'alt' => '', 'loading' => 'lazy' ) ) : '<span class="media-missing"></span>'; // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</a>
					<div class="cart-line__body">
					<h2 class="cart-line__title"><a href="<?php echo esc_url( $line['url'] ); ?>"><?php echo esc_html( $line['title'] ); ?></a></h2>
					<p class="cart-line__meta">
						<?php if ( $line['date'] ) : ?><span class="sr-only"><?php esc_html_e( 'Fecha:', 'lauke-tours' ); ?> </span><?php echo esc_html( $line['date'] ); ?><?php endif; ?>
						<?php if ( $line['date'] && $line['people'] ) : ?><span aria-hidden="true"> · </span><?php endif; ?>
						<?php if ( $line['people'] ) : ?><span class="sr-only"><?php esc_html_e( 'Viajeros:', 'lauke-tours' ); ?> </span><?php echo esc_html( $line['people'] ); ?><?php endif; ?>
						<?php echo esc_html( $line['recipient'] ); ?>
					</p>
					<?php if ( $line['services'] ) : ?>
						<p class="cart-line__meta"><?php echo esc_html( sprintf( /* translators: %s: servicios */ __( 'Incluye: %s', 'lauke-tours' ), implode( ', ', $line['services'] ) ) ); ?></p>
					<?php endif; ?>
					<p class="cart-line__actions">
						<?php if ( $line['edit_url'] ) : // la gift card no tiene fecha ni viajeros ?>
							<a class="text-link" href="<?php echo esc_url( $line['edit_url'] ); ?>"><?php esc_html_e( 'Cambiar fecha o viajeros', 'lauke-tours' ); ?><span class="sr-only"> — <?php echo esc_html( $line['title'] ); ?></span></a>
						<?php endif; ?>
						<a class="text-link cart-line__remove" href="<?php echo esc_url( $line['remove_url'] ); ?>"><?php esc_html_e( 'Quitar', 'lauke-tours' ); ?><span class="sr-only"> <?php echo esc_html( $line['title'] ); ?></span></a>
					</p>
					</div>
					<p class="cart-line__price"><span class="sr-only"><?php esc_html_e( 'Precio:', 'lauke-tours' ); ?> </span><?php echo wp_kses_post( $line['total'] ); ?></p>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php do_action( 'woocommerce_after_cart_table' ); ?>

		<div class="checkout-actions">
			<a class="text-link" href="<?php echo esc_url( lauke_explore_url() ); ?>"><?php esc_html_e( 'Seguir sumando tours', 'lauke-tours' ); ?> <?php echo lauke_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
		</div>
	</div>

	<aside class="checkout-aside">
		<?php // El tour ya está a la izquierda: el resumen solo lleva descuentos y total (sin repetir la línea). ?>
		<?php lauke_pattern( 'checkout/summary', $summary + array( 'heading_level' => 2, 'editable' => true, 'show_lines' => false ) ); ?>
		<?php if ( wc_coupons_enabled() ) : ?>
			<form class="coupon-form" action="<?php echo esc_url( wc_get_cart_url() ); ?>" method="post">
				<label for="coupon_code" class="sr-only"><?php esc_html_e( 'Cupón de descuento', 'lauke-tours' ); ?></label>
				<input type="text" name="coupon_code" id="coupon_code" value="" placeholder="<?php esc_attr_e( 'Agregar cupón de descuento', 'lauke-tours' ); ?>" autocomplete="off">
				<button type="submit" class="button button--primary button--small" name="apply_coupon" value="1"><?php esc_html_e( 'Activar', 'lauke-tours' ); ?></button>
				<?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>
			</form>
		<?php endif; ?>
		<?php // Computadora: "Continuar" junto al total (en celular va en la barra fija). ?>
		<?php lauke_primitive( 'button', array( 'label' => __( 'Continuar', 'lauke-tours' ), 'url' => wc_get_checkout_url(), 'attrs' => array( 'class' => 'button--block cart-aside__cta' ) ) ); ?>
	</aside>
</div>
<?php // Celular (≤960px): barra fija con el total y "Continuar", como "Reservar Ahora" en la ficha. Ver checkout.css. ?>
<div class="cart-bar">
	<p class="cart-bar__total"><span><?php esc_html_e( 'Total', 'lauke-tours' ); ?></span> <strong><?php echo wp_kses_post( $summary['total'] ); ?></strong></p>
	<?php lauke_primitive( 'button', array( 'label' => __( 'Continuar', 'lauke-tours' ), 'url' => wc_get_checkout_url(), 'attrs' => array( 'class' => 'cart-bar__button' ) ) ); ?>
</div>
<?php do_action( 'woocommerce_after_cart' ); ?>
