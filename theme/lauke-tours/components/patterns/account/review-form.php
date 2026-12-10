<?php
/**
 * Pattern: "Contanos tu experiencia" (/opinar/, reseña de quien hizo el tour). Sin diseño en Figma: usa los componentes
 * de formulario y la tarjeta de Mis reservas. Estrellas: radios accesibles (fieldset + legend) con forma de estrella.
 * $args: lauke_get_review_view().
 */
defined( 'ABSPATH' ) || exit;
$v      = $args;
$errors = $v['errors'];
$val    = $v['values'];
$err    = static fn( string $k ) => isset( $errors[ $k ] ) ? ' aria-invalid="true" aria-describedby="rv-' . $k . '-error"' : '';
$msg    = static function ( string $k ) use ( $errors ) {
	if ( isset( $errors[ $k ] ) ) {
		echo '<span class="form-field__error" id="rv-' . esc_attr( $k ) . '-error">' . esc_html( $errors[ $k ] ) . '</span>';
	}
};
?>
<div class="wrap page-shell my-bookings review-page">
	<header class="page-heading">
		<h1>
			<?php
			if ( 'done' === $v['step'] ) {
				esc_html_e( '¡Gracias por contarnos!', 'lauke-tours' );
			} elseif ( 'form' === $v['step'] ) {
				esc_html_e( 'Contanos tu experiencia.', 'lauke-tours' );
			} else {
				esc_html_e( 'Este enlace no es válido.', 'lauke-tours' );
			}
			?>
		</h1>
		<p class="lead">
			<?php
			if ( 'done' === $v['step'] ) {
				esc_html_e( 'Recibimos tu opinión. La vamos a publicar en la página del tour después de revisarla.', 'lauke-tours' );
			} elseif ( 'form' === $v['step'] ) {
				echo esc_html( sprintf( /* translators: %s: destino */ __( 'Tu opinión ayuda a otros viajeros a elegir su próxima experiencia en %s.', 'lauke-tours' ), lauke_destino() ) );
			} else {
				esc_html_e( 'Revisá que hayas abierto el enlace completo que te mandamos. Si sigue sin funcionar, escribinos y te mandamos otro.', 'lauke-tours' );
			}
			?>
		</p>
	</header>

	<?php if ( $v['tour'] ) : $t = $v['tour']; ?>
		<div class="review-page__tour">
			<?php echo $t['image_id'] ? wp_get_attachment_image( $t['image_id'], 'medium', false, array( 'alt' => '', 'class' => 'review-page__tour-img' ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<p><span class="eyebrow"><?php esc_html_e( 'Tu experiencia', 'lauke-tours' ); ?></span><strong><?php echo esc_html( $t['title'] ); ?></strong></p>
		</div>
	<?php endif; ?>

	<?php if ( 'form' === $v['step'] ) : ?>
		<div class="my-bookings__access review-page__form">
			<?php if ( $errors ) : ?>
				<div class="form-errors" id="rv-errors" role="alert" tabindex="-1">
					<p><?php esc_html_e( 'Revisá estos datos:', 'lauke-tours' ); ?></p>
					<ul><?php foreach ( $errors as $k => $e ) : ?><li><a href="#rv-<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $e ); ?></a></li><?php endforeach; ?></ul>
				</div>
			<?php endif; ?>
			<form class="my-bookings__form" action="<?php echo esc_url( $v['action'] ); ?>" method="post" novalidate>
				<fieldset class="stars-input" id="rv-estrellas"<?php echo isset( $errors['estrellas'] ) ? ' aria-describedby="rv-estrellas-error"' : ''; ?>>
					<legend><?php esc_html_e( '¿Cómo la calificás?', 'lauke-tours' ); ?></legend>
					<div class="stars-input__options">
						<?php for ( $i = 1; $i <= 5; $i++ ) : ?>
							<label class="stars-input__star">
								<input type="radio" name="estrellas" value="<?php echo (int) $i; ?>" required<?php checked( (int) $val['rating'], $i ); ?>>
								<?php echo lauke_icon( 'star' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<span class="sr-only"><?php echo esc_html( sprintf( /* translators: %d: estrellas */ _n( '%d estrella', '%d estrellas', $i, 'lauke-tours' ), $i ) ); ?></span>
							</label>
						<?php endfor; ?>
					</div>
					<?php $msg( 'estrellas' ); ?>
				</fieldset>
				<p class="form-field">
					<label for="rv-opinion"><?php esc_html_e( 'Tu opinión', 'lauke-tours' ); ?></label>
					<textarea id="rv-opinion" name="opinion" rows="6" required maxlength="3000"<?php echo $err( 'opinion' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_textarea( $val['text'] ); ?></textarea>
					<?php $msg( 'opinion' ); ?>
				</p>
				<p class="form-field">
					<label for="rv-nombre"><?php esc_html_e( 'Nombre', 'lauke-tours' ); ?></label>
					<input id="rv-nombre" type="text" name="nombre" required autocomplete="name" value="<?php echo esc_attr( $val['name'] ); ?>"<?php echo $err( 'nombre' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
					<span class="form-field__hint"><?php esc_html_e( 'Se publica tal cual lo escribas.', 'lauke-tours' ); ?></span>
					<?php $msg( 'nombre' ); ?>
				</p>
				<p class="form-field">
					<label for="rv-email"><?php esc_html_e( 'Email', 'lauke-tours' ); ?></label>
					<input id="rv-email" type="email" name="email" required autocomplete="email" inputmode="email" value="<?php echo esc_attr( $val['email'] ); ?>"<?php echo $err( 'email' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
					<span class="form-field__hint"><?php esc_html_e( 'No se publica.', 'lauke-tours' ); ?></span>
					<?php $msg( 'email' ); ?>
				</p>
				<div class="consult-form__trap" aria-hidden="true"><label for="rv-trap"><?php esc_html_e( 'No completar', 'lauke-tours' ); ?></label><input type="text" id="rv-trap" name="lc_website" tabindex="-1" autocomplete="off" value=""></div>
				<button class="button button--primary" type="submit" data-submit-once><?php esc_html_e( 'Enviar opinión', 'lauke-tours' ); ?><?php echo lauke_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			</form>
		</div>
	<?php elseif ( 'done' === $v['step'] ) : ?>
		<?php lauke_primitive( 'button', array( 'label' => __( 'Explorá más experiencias', 'lauke-tours' ), 'url' => $v['tours_url'] ) ); ?>
	<?php else : ?>
		<?php lauke_primitive( 'button', array( 'label' => __( 'Escribinos por WhatsApp', 'lauke-tours' ), 'url' => $v['whatsapp'], 'icon' => 'chat', 'attrs' => array( 'target' => '_blank', 'rel' => 'noopener' ) ) ); ?>
	<?php endif; ?>
</div>
