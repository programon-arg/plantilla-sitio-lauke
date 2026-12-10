<?php
/**
 * Pattern: "Mis reservas" (prototipo: título, bajada y lista de reservas con "Ver reserva"). El acceso por código no
 * tiene diseño en Figma: usa los componentes de formulario existentes (form-field, form-errors, button).
 * $args: lauke_get_my_bookings_view().
 */
defined( 'ABSPATH' ) || exit;
$v = $args;
$leads = array(
	'email' => __( 'Ingresá el email con el que reservaste y te mandamos un código para ver tus reservas, completar los viajeros y descargar tus vouchers.', 'lauke-tours' ),
	'code'  => __( 'Si hay reservas con ese email, te enviamos un código de 6 dígitos. Revisá también la carpeta de spam.', 'lauke-tours' ),
	'list'  => __( 'Podés retomar los datos de tus viajeros y descargar tus vouchers desde acá.', 'lauke-tours' ),
);
?>
<div class="wrap page-shell my-bookings">
	<header class="page-heading">
		<h1><?php esc_html_e( 'Mis reservas.', 'lauke-tours' ); ?></h1>
		<p class="lead"><?php echo esc_html( $leads[ $v['step'] ] ); ?></p>
	</header>

	<?php if ( 'list' !== $v['step'] ) : ?>
		<div class="my-bookings__access">
			<?php if ( $v['error'] ) : ?>
				<div class="form-errors" id="mr-error" role="alert"><p><?php echo esc_html( $v['error'] ); ?></p></div>
			<?php endif; ?>
			<?php if ( $v['test_code'] ) : ?>
				<p class="my-bookings__test" role="status"><?php echo esc_html( sprintf( /* translators: %s: código */ __( 'Sitio de pruebas (sin emails): tu código es %s.', 'lauke-tours' ), $v['test_code'] ) ); ?></p>
			<?php endif; ?>

			<form class="my-bookings__form" action="<?php echo esc_url( $v['action'] ); ?>" method="post" novalidate>
				<?php if ( 'email' === $v['step'] ) : ?>
					<input type="hidden" name="action" value="lauke_mr_pedir">
					<p class="form-field">
						<label for="mr-email"><?php esc_html_e( 'Email de la reserva', 'lauke-tours' ); ?></label>
						<input id="mr-email" type="email" name="email" required autocomplete="email" inputmode="email" value="<?php echo esc_attr( $v['email'] ); ?>"<?php echo $v['error'] ? ' aria-invalid="true" aria-describedby="mr-error" autofocus' : ''; // con error: foco en el campo, que lee su mensaje ?>>
					</p>
					<div class="consult-form__trap" aria-hidden="true"><label for="mr-trap"><?php esc_html_e( 'No completar', 'lauke-tours' ); ?></label><input type="text" id="mr-trap" name="lc_website" tabindex="-1" autocomplete="off" value=""></div>
					<button class="button button--primary" type="submit" data-submit-once><?php esc_html_e( 'Enviarme el código', 'lauke-tours' ); ?><?php echo lauke_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
				<?php else : ?>
					<input type="hidden" name="action" value="lauke_mr_verificar">
					<p class="form-field">
						<label for="mr-code"><?php echo esc_html( sprintf( /* translators: %s: email */ __( 'Código enviado a %s', 'lauke-tours' ), $v['email'] ) ); ?></label>
						<input id="mr-code" class="my-bookings__code" type="text" name="codigo" required inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]*" maxlength="6" autofocus<?php echo $v['error'] ? ' aria-invalid="true" aria-describedby="mr-error"' : ''; ?>>
					</p>
					<button class="button button--primary" type="submit" data-submit-once><?php esc_html_e( 'Ver mis reservas', 'lauke-tours' ); ?><?php echo lauke_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
					<p class="my-bookings__alt"><a href="<?php echo esc_url( $v['restart'] ); ?>"><?php esc_html_e( 'Pedir otro código o usar otro email', 'lauke-tours' ); ?></a></p>
				<?php endif; ?>
			</form>
		</div>
	<?php else : ?>
		<div class="my-bookings__bar">
			<p><?php echo esc_html( sprintf( /* translators: %s: email */ __( 'Reservas de %s', 'lauke-tours' ), $v['email'] ) ); ?></p>
			<a href="<?php echo esc_url( $v['logout'] ); ?>"><?php esc_html_e( 'Salir', 'lauke-tours' ); ?></a>
		</div>

		<?php if ( ! $v['orders'] ) : ?>
			<div class="my-bookings__empty">
				<p><?php esc_html_e( 'No encontramos reservas con ese email.', 'lauke-tours' ); ?></p>
				<?php lauke_primitive( 'button', array( 'label' => __( 'Explorá experiencias', 'lauke-tours' ), 'url' => $v['tours_url'] ) ); ?>
			</div>
		<?php else : ?>
			<ol class="my-bookings__list">
				<?php foreach ( $v['orders'] as $o ) : ?>
					<li class="booking-card">
						<p class="eyebrow"><?php echo esc_html( sprintf( /* translators: 1: número, 2: fecha de compra */ __( 'Reserva #%1$s · %2$s', 'lauke-tours' ), $o['number'], $o['created'] ) ); ?></p>
						<?php foreach ( $o['lines'] as $line ) : ?>
							<h2 class="booking-card__title"><?php echo esc_html( $line['title'] ); ?></h2>
							<p class="booking-card__meta"><?php echo esc_html( implode( ' · ', array_filter( array( $line['date'], $line['people'] ) ) ) ); ?></p>
						<?php endforeach; ?>
						<ul class="order-done__chips booking-card__chips">
							<li class="chip chip--<?php echo esc_attr( $o['status_tone'] ); ?>"><?php echo esc_html( $o['status'] ); ?></li>
							<?php if ( $o['travelers'] ) : ?><li class="chip chip--<?php echo esc_attr( $o['travelers_tone'] ); ?>"><?php echo esc_html( $o['travelers'] ); ?></li><?php endif; ?>
						</ul>
						<div class="booking-card__actions">
							<?php lauke_primitive( 'button', array( 'label' => __( 'Ver reserva', 'lauke-tours' ), 'url' => $o['view_url'], 'variant' => 'outline' ) ); ?>
							<?php if ( $o['edit_url'] ) : ?>
								<a class="text-link" href="<?php echo esc_url( $o['edit_url'] ); ?>"><?php echo esc_html( $o['complete'] ? __( 'Revisar datos de los viajeros', 'lauke-tours' ) : __( 'Completar viajeros ahora', 'lauke-tours' ) ); ?></a>
							<?php endif; ?>
							<?php if ( $o['voucher'] ) : ?>
								<a class="text-link" href="<?php echo esc_url( $o['voucher'] ); ?>" download><?php esc_html_e( 'Descargar voucher (PDF)', 'lauke-tours' ); ?></a>
							<?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ol>
		<?php endif; ?>
	<?php endif; ?>

	<p class="my-bookings__help"><?php esc_html_e( '¿Necesitás ayuda con una reserva?', 'lauke-tours' ); ?> <a href="<?php echo esc_url( $v['whatsapp'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Escribinos por WhatsApp', 'lauke-tours' ); ?><span class="sr-only"> <?php esc_html_e( '(se abre en una pestaña nueva)', 'lauke-tours' ); ?></span></a></p>
</div>
