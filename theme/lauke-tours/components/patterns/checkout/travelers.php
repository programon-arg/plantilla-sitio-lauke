<?php
/**
 * Pattern: paso "Viajeros" (Figma "Reservar 05"). $args: Checkout_LaukeTours_Passengers_Post_Payment::get_form_data()
 * + later_url. Los nombres de los campos los define el plugin (formato guardado del pedido).
 */
defined( 'ABSPATH' ) || exit;
$f      = $args;
$errors = array_column( $f['errors'], 'message', 'field' );
?>
<section class="travelers" id="viajeros" aria-labelledby="travelers-title" tabindex="-1">
	<h2 id="travelers-title" class="travelers__title"><?php esc_html_e( 'Ahora, quiénes lo van a vivir.', 'lauke-tours' ); ?></h2>
	<p class="lead"><?php esc_html_e( 'Podés completarlo ahora o más tarde desde el email que te enviamos.', 'lauke-tours' ); ?></p>

	<?php if ( $f['errors'] ) : ?>
		<div class="form-errors" id="errores" role="alert" tabindex="-1" data-form-errors>
			<p><strong><?php esc_html_e( 'Revisá estos datos:', 'lauke-tours' ); ?></strong></p>
			<ul>
				<?php foreach ( $f['errors'] as $e ) : ?>
					<li><a href="#<?php echo esc_attr( $e['field'] ); ?>"><?php echo esc_html( $e['message'] ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<form class="travelers__form" action="<?php echo esc_url( $f['action'] ); ?>" method="post" novalidate data-travelers-form
		data-buyer="<?php echo esc_attr( wp_json_encode( array( 'first_name' => $f['buyer']['first_name'], 'last_name' => $f['buyer']['last_name'], 'dni' => $f['buyer']['dni'] ) ) ); ?>">
		<?php foreach ( $f['hidden'] as $name => $value ) : ?>
			<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $value ); ?>">
		<?php endforeach; ?>

		<?php foreach ( $f['lines'] as $li => $line ) : ?>
			<fieldset class="travelers__tour">
				<legend class="travelers__tour-title">
					<?php echo esc_html( $line['name'] ); ?>
					<?php if ( $line['from'] ) : ?><span class="travelers__tour-date"><?php echo esc_html( lauke_booking_date( $line['from'] ) ); ?></span><?php endif; ?>
				</legend>
				<?php foreach ( $line['travelers'] as $t ) : ?>
					<div class="traveler-card">
						<div class="traveler-card__head">
							<h3 class="traveler-card__title"><?php echo esc_html( $t['title'] ); ?><?php if ( $t['type'] ) : ?> <span class="traveler-card__type">· <?php echo esc_html( $t['type'] ); ?></span><?php endif; ?></h3>
							<?php if ( $t['is_first'] ) : // en el viajero 1 de cada tour (pedido 2026-11-02: con 2 tours había que escribir todo otra vez) ?>
								<label class="check traveler-card__buyer"><input type="checkbox" data-is-buyer> <?php echo esc_html( $f['buyer']['label'] ); ?></label>
							<?php endif; ?>
						</div>
						<div class="form-grid">
							<?php foreach ( $t['fields'] as $key => $field ) : $err = $errors[ $field['name'] ] ?? ''; ?>
								<p class="form-field<?php echo in_array( $key, array( 'first_name', 'last_name', 'dni', 'birth_date' ), true ) ? ' form-field--half' : ''; ?><?php echo $err ? ' has-error' : ''; ?>">
									<label for="<?php echo esc_attr( $field['name'] ); ?>"><?php echo esc_html( $field['label'] ); ?><?php if ( $field['required'] ) : ?> <span class="required" aria-hidden="true">*</span><?php endif; ?></label>
									<input type="<?php echo esc_attr( $field['type'] ); ?>" id="<?php echo esc_attr( $field['name'] ); ?>" name="<?php echo esc_attr( $field['name'] ); ?>" value="<?php echo esc_attr( $field['value'] ); ?>"
										data-field="<?php echo esc_attr( $key ); ?>"
										<?php echo $field['required'] ? ' required aria-required="true"' : ''; ?>
										<?php echo 'birth_date' === $key ? ' max="' . esc_attr( wp_date( 'Y-m-d' ) ) . '"' : ''; ?>
										<?php echo in_array( $key, array( 'first_name', 'last_name' ), true ) ? ' autocomplete="off"' : ''; ?>
										<?php echo $err ? ' aria-invalid="true" aria-describedby="' . esc_attr( $field['name'] ) . '-error"' : ''; ?>>
									<?php if ( $err ) : ?><span class="form-field__error" id="<?php echo esc_attr( $field['name'] ); ?>-error"><?php echo esc_html( $err ); ?></span><?php endif; ?>
								</p>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</fieldset>
		<?php endforeach; ?>

		<?php
		// Hospedaje: siempre obligatorio, salvo "Todavía no tengo el hospedaje definido" (pedido del cliente 2026-11-04).
		// Con JS la casilla desactiva el campo; sin JS, valida el servidor.
		$h        = $f['hotel'];
		$h_err    = $errors[ $h['name'] ] ?? '';
		$pending  = ! empty( $h['pending'] );
		$describe = trim( $h['name'] . '-help' . ( $h_err ? ' ' . $h['name'] . '-error' : '' ) );
		?>
		<div class="form-field travelers__hotel<?php echo $h_err ? ' has-error' : ''; ?>" data-hotel-field>
			<label for="billing_hotel"><?php echo esc_html( $h['label'] ); ?> <span class="required" aria-hidden="true">*</span></label>
			<textarea id="billing_hotel" name="<?php echo esc_attr( $h['name'] ); ?>" rows="2" aria-describedby="<?php echo esc_attr( $describe ); ?>"<?php echo $pending ? ' disabled' : ' required aria-required="true"'; ?><?php echo $h_err ? ' aria-invalid="true"' : ''; ?>><?php echo esc_textarea( $h['value'] ); ?></textarea>
			<?php if ( $h_err ) : ?><span class="form-field__error" id="<?php echo esc_attr( $h['name'] ); ?>-error"><?php echo esc_html( $h_err ); ?></span><?php endif; ?>
			<span class="form-field__help" id="<?php echo esc_attr( $h['name'] ); ?>-help" data-help-default="<?php echo esc_attr( $h['help'] ); ?>" data-help-pending="<?php echo esc_attr( $h['pending_help'] ?? '' ); ?>"><?php echo esc_html( $pending ? ( $h['pending_help'] ?? '' ) : $h['help'] ); ?></span>
			<?php if ( ! empty( $h['pending_name'] ) ) : ?>
				<label class="check travelers__hotel-pending"><input type="checkbox" name="<?php echo esc_attr( $h['pending_name'] ); ?>" value="yes" data-hotel-pending<?php checked( $pending ); ?>> <?php echo esc_html( $h['pending_label'] ); ?></label>
			<?php endif; ?>
		</div>

		<div class="checkout-actions">
			<a class="text-link" href="<?php echo esc_url( $args['later_url'] ); ?>"><?php esc_html_e( 'Completar más tarde', 'lauke-tours' ); ?></a>
			<?php lauke_primitive( 'button', array( 'label' => __( 'Finalizar', 'lauke-tours' ), 'type' => 'submit', 'attrs' => array( 'data-submit-once' => '' ) ) ); ?>
		</div>
	</form>
</section>
