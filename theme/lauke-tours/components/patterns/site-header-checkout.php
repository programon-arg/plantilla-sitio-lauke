<?php
/**
 * Pattern: cabecera reducida de los pasos 3 a 5 de la reserva (Figma "Reservar 04–06"; handoff §6.1).
 * Sin navegación: logo (vuelve al inicio) y ayuda por WhatsApp. $args: lauke_get_header_data().
 */
defined( 'ABSPATH' ) || exit;
$g = $args['globals'];
?>
<header class="site-header site-header--checkout">
	<div class="wrap site-header__inner">
		<a class="site-brand" href="<?php echo esc_url( $g['home_url'] ); ?>" rel="home">
			<?php
			echo $g['logo_id'] // phpcs:ignore WordPress.Security.EscapeOutput
				? wp_get_attachment_image( $g['logo_id'], 'medium', false, array( 'alt' => sprintf( /* translators: %s nombre del sitio */ __( '%s, inicio', 'lauke-tours' ), $g['site_name'] ), 'loading' => 'eager' ) )
				: '<span class="site-brand__text">' . esc_html( $g['site_name'] ) . '</span>';
			?>
		</a>
		<?php if ( $g['whatsapp']['url'] ) : ?>
			<a class="topbar__expert" href="<?php echo esc_url( $g['whatsapp']['url'] ); ?>" target="_blank" rel="noopener">
				<?php esc_html_e( 'Hablá con un experto local', 'lauke-tours' ); ?>
				<?php echo lauke_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<span class="sr-only"><?php esc_html_e( '(abre WhatsApp en una pestaña nueva)', 'lauke-tours' ); ?></span>
			</a>
		<?php endif; ?>
	</div>
</header>
