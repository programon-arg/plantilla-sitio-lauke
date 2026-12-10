<?php
/**
 * Pattern: cabecera de marca blanca (contexto de hotel, plugin lauke-hoteles). Reemplaza al menú de Lauke
 * mientras el huésped navega desde la landing de su hotel (como el snippet #6): logo del hotel (vuelve a la
 * landing), ayuda por WhatsApp (con el hotel en el mensaje) y carrito. $args: lauke_get_header_data().
 * En los pasos 3 a 5 de la reserva el carrito no se muestra (cabecera reducida).
 */
defined( 'ABSPATH' ) || exit;
$g     = $args['globals'];
$hotel = $args['hotel'];
?>
<header class="site-header site-header--checkout site-header--hotel">
	<div class="wrap site-header__inner">
		<a class="site-brand site-brand--hotel" href="<?php echo esc_url( $hotel['url'] ); ?>">
			<?php
			/* translators: %s: hotel */
			$label = sprintf( __( '%s, volver a la página del hotel', 'lauke-tours' ), $hotel['name'] );
			echo $hotel['logo_id'] // phpcs:ignore WordPress.Security.EscapeOutput
				? wp_get_attachment_image( $hotel['logo_id'], 'medium', false, array( 'alt' => $label, 'loading' => 'eager' ) )
				: '<span class="site-brand__text">' . esc_html( $hotel['name'] ) . '<span class="sr-only">' . esc_html__( ', volver a la página del hotel', 'lauke-tours' ) . '</span></span>';
			?>
		</a>
		<div class="site-header__tools">
			<?php
			// Huéspedes de otros países: idioma y moneda también en la marca blanca (no en los pasos del checkout).
			if ( empty( $args['focused'] ) && ! empty( $args['switchers'] ) ) {
				lauke_pattern( 'header-switchers', $args['switchers'] );
			}
			?>
			<?php if ( $g['whatsapp']['url'] ) : ?>
				<a class="topbar__expert" href="<?php echo esc_url( lauke_whatsapp_url() ); ?>" target="_blank" rel="noopener">
					<span class="topbar__expert-text"><?php esc_html_e( 'Hablá con un experto local', 'lauke-tours' ); ?></span>
					<?php echo lauke_icon( 'arrow', '', 'topbar__expert-arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php echo lauke_icon( 'chat', '', 'topbar__expert-chat' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<span class="sr-only"><?php esc_html_e( '(abre WhatsApp en una pestaña nueva)', 'lauke-tours' ); ?></span>
				</a>
			<?php endif; ?>
			<?php if ( empty( $args['focused'] ) && $g['cart_url'] ) : ?>
				<a class="icon-button cart-link" href="<?php echo esc_url( $g['cart_url'] ); ?>">
					<?php echo lauke_icon( 'bag' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<span class="sr-only">
						<?php
						/* translators: %d cantidad de ítems */
						echo esc_html( sprintf( _n( 'Carrito, %d ítem', 'Carrito, %d ítems', (int) $args['cart_count'], 'lauke-tours' ), (int) $args['cart_count'] ) );
						?>
					</span>
					<?php if ( $args['cart_count'] > 0 ) : ?>
						<span class="cart-link__count" aria-hidden="true"><?php echo esc_html( (string) $args['cart_count'] ); ?></span>
					<?php endif; ?>
				</a>
			<?php endif; ?>
		</div>
	</div>
</header>
