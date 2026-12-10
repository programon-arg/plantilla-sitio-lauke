<?php
/**
 * Pattern: formulario de consulta (plugin lauke-consultas). $args: lauke_get_consult_form() + opcionales
 * `class`. Sin JS funciona igual (POST → redirect); forms.js solo lleva el foco al resumen de errores o al
 * mensaje de éxito y evita el doble envío.
 * Handoff §6.4: label visible, error debajo del campo y resumen de errores con enlaces.
 */
defined( 'ABSPATH' ) || exit;
$f = $args;
?>
<div class="consult-form <?php echo esc_attr( $f['class'] ?? '' ); ?>" id="<?php echo esc_attr( $f['anchor'] ); ?>" data-consult-form>
	<?php if ( $f['sent'] ) : ?>
		<div class="consult-form__success" role="status" tabindex="-1" data-form-success>
			<span class="consult-form__success-icon"><?php echo lauke_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			<div>
				<p class="consult-form__success-title"><?php echo esc_html( $f['success'] ); ?></p>
				<p class="small"><?php esc_html_e( 'Si es urgente, también podés escribirnos por WhatsApp.', 'lauke-tours' ); ?>
					<a href="<?php echo esc_url( $f['whatsapp'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Abrir WhatsApp', 'lauke-tours' ); ?><span class="sr-only"> <?php esc_html_e( '(se abre en una pestaña nueva)', 'lauke-tours' ); ?></span></a>
				</p>
			</div>
		</div>
	<?php else : ?>
		<form class="consult-form__form" action="<?php echo esc_url( $f['action'] ); ?>" method="post" novalidate>
			<?php if ( $f['errors'] ) : ?>
				<div class="form-errors" role="alert" tabindex="-1" data-form-errors aria-labelledby="<?php echo esc_attr( $f['anchor'] ); ?>-errors-title">
					<p id="<?php echo esc_attr( $f['anchor'] ); ?>-errors-title"><strong><?php esc_html_e( 'Revisá estos datos para poder enviar la consulta:', 'lauke-tours' ); ?></strong></p>
					<ul>
						<?php if ( $f['general'] ) : ?><li><?php echo esc_html( $f['general'] ); ?></li><?php endif; ?>
						<?php foreach ( $f['fields'] as $field ) : ?>
							<?php if ( $field['error'] ) : ?><li><a href="#<?php echo esc_attr( $field['id'] ); ?>"><?php echo esc_html( $field['label'] . ': ' . $field['error'] ); ?></a></li><?php endif; ?>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>

			<div class="form-grid">
				<?php foreach ( $f['fields'] as $field ) : ?>
					<?php
					$describedby = $field['error'] ? $field['id'] . '-error' : '';
					$common      = sprintf(
						'id="%1$s" name="%2$s"%3$s%4$s%5$s',
						esc_attr( $field['id'] ),
						esc_attr( $field['name'] ),
						$field['required'] ? ' required aria-required="true"' : '',
						$field['error'] ? ' aria-invalid="true" aria-describedby="' . esc_attr( $describedby ) . '"' : '',
						$field['autocomplete'] ? ' autocomplete="' . esc_attr( $field['autocomplete'] ) . '"' : ''
					);
					?>
					<?php $cls = 'form-field' . ( $field['wide'] ? '' : ( ! empty( $field['third'] ) ? ' form-field--third' : ' form-field--half' ) ) . ( $field['error'] ? ' has-error' : '' ); ?>
					<?php if ( 'radio' === $field['type'] ) : // Opciones (ej. preferencia de contacto): grupo con título, anunciado como tal. ?>
						<div class="<?php echo esc_attr( $cls ); ?>">
							<fieldset class="form-radios" id="<?php echo esc_attr( $field['id'] ); ?>"<?php echo $field['error'] ? ' aria-describedby="' . esc_attr( $describedby ) . '"' : ''; ?>>
								<legend><?php echo esc_html( $field['label'] ); ?></legend>
								<?php foreach ( $field['options'] as $i => $opt ) : ?>
									<label class="form-radio"><input type="radio" name="<?php echo esc_attr( $field['name'] ); ?>" value="<?php echo esc_attr( $opt ); ?>"<?php checked( $field['value'], $opt ); ?><?php echo $field['required'] && 0 === $i ? ' required' : ''; ?>> <?php echo esc_html( $opt ); ?></label>
								<?php endforeach; ?>
							</fieldset>
							<?php if ( $field['error'] ) : ?><span class="form-field__error" id="<?php echo esc_attr( $describedby ); ?>"><?php echo esc_html( $field['error'] ); ?></span><?php endif; ?>
						</div>
						<?php continue; ?>
					<?php endif; ?>
					<p class="<?php echo esc_attr( $cls ); ?>">
						<label for="<?php echo esc_attr( $field['id'] ); ?>"><?php echo esc_html( $field['label'] ); ?><?php if ( ! $field['required'] ) : ?> <span class="form-field__optional"><?php esc_html_e( '(opcional)', 'lauke-tours' ); ?></span><?php endif; ?></label>
						<?php if ( 'textarea' === $field['type'] ) : ?>
							<textarea <?php echo $common; // phpcs:ignore WordPress.Security.EscapeOutput -- armado arriba ?> rows="5"<?php echo $field['maxlength'] ? ' maxlength="' . (int) $field['maxlength'] . '"' : ''; ?><?php echo $field['placeholder'] ? ' placeholder="' . esc_attr( $field['placeholder'] ) . '"' : ''; ?>><?php echo esc_textarea( $field['value'] ); ?></textarea>
						<?php elseif ( 'select' === $field['type'] ) : ?>
							<span class="select-wrap select-wrap--block">
							<select <?php echo $common; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
								<option value=""><?php echo esc_html( $field['empty'] ); ?></option>
								<?php foreach ( $field['options'] as $opt ) : ?>
									<option value="<?php echo esc_attr( $opt ); ?>"<?php selected( $field['value'], $opt ); ?>><?php echo esc_html( $opt ); ?></option>
								<?php endforeach; ?>
							</select>
							<?php echo lauke_icon( 'chevron', '', 'select-wrap__icon' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							</span>
						<?php else : ?>
							<input type="<?php echo esc_attr( $field['type'] ); ?>" <?php echo $common; // phpcs:ignore WordPress.Security.EscapeOutput ?> value="<?php echo esc_attr( $field['value'] ); ?>"<?php echo $field['placeholder'] ? ' placeholder="' . esc_attr( $field['placeholder'] ) . '"' : ''; ?><?php echo '' !== $field['min'] ? ' min="' . esc_attr( $field['min'] ) . '"' : ''; ?><?php echo ! empty( $field['after'] ) ? ' data-after="' . esc_attr( $field['after'] ) . '"' : ''; ?><?php echo $field['max'] ? ' max="' . esc_attr( $field['max'] ) . '"' : ''; ?><?php echo $field['maxlength'] ? ' maxlength="' . (int) $field['maxlength'] . '"' : ''; ?><?php echo 'number' === $field['type'] ? ' inputmode="numeric"' : ''; ?>>
						<?php endif; ?>
						<?php if ( $field['error'] ) : ?><span class="form-field__error" id="<?php echo esc_attr( $describedby ); ?>"><?php echo esc_html( $field['error'] ); ?></span><?php endif; ?>
					</p>
				<?php endforeach; ?>
			</div>

			<?php foreach ( $f['hidden'] as $name => $value ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
			<?php endforeach; ?>
			<?php // Trampa para bots: fuera de pantalla, sin foco ni lector de pantalla. ?>
			<div class="consult-form__trap" aria-hidden="true">
				<label for="<?php echo esc_attr( $f['anchor'] ); ?>-trap"><?php esc_html_e( 'No completar', 'lauke-tours' ); ?></label>
				<input type="text" id="<?php echo esc_attr( $f['anchor'] ); ?>-trap" name="<?php echo esc_attr( $f['honeypot'] ); ?>" tabindex="-1" autocomplete="off" value="">
			</div>

			<div class="consult-form__footer">
				<?php if ( ! empty( $f['note'] ) ) : ?><p class="consult-form__note"><?php echo esc_html( $f['note'] ); ?></p><?php endif; ?>
				<?php lauke_primitive( 'button', array( 'label' => $f['submit'], 'type' => 'submit', 'attrs' => array( 'data-submit-once' => '' ) ) ); ?>
			</div>
		</form>
	<?php endif; ?>
</div>
