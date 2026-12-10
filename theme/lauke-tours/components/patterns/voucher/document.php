<?php
/**
 * Pattern: voucher de la reserva (PDF con Dompdf). $args: lauke_get_voucher_data().
 * Dompdf no entiende variables CSS ni grid/flex: colores = valores de tokens/_tokens.css escritos a mano
 * (text-primary #231F20, text-secondary #66615B, brand-primary #FF9D18, surface-warm #FAF6F1, border-default #E6E1DB)
 * y maquetación con tablas.
 */
defined( 'ABSPATH' ) || exit;
$v = $args;
?>
<!doctype html>
<html lang="<?php echo esc_attr( get_bloginfo( 'language' ) ); ?>">
<head>
<meta charset="utf-8">
<style>
	@page { margin: 28px 32px; }
	body { font-family: "DejaVu Sans", sans-serif; font-size: 10.5px; line-height: 1.45; color: #231F20; }
	h1 { font-size: 20px; margin: 0 0 2px; }
	h2 { font-size: 13px; margin: 0 0 6px; }
	p { margin: 0 0 4px; }
	.muted { color: #66615B; }
	.eyebrow { font-size: 8.5px; letter-spacing: 1px; text-transform: uppercase; color: #66615B; font-weight: bold; margin-bottom: 3px; }
	.bar { border-top: 4px solid #FF9D18; }
	table { width: 100%; border-collapse: collapse; }
	td { vertical-align: top; }
	.head td { padding: 14px 0 12px; }
	.logo { height: 30px; }
	.cobrand { width: auto; }
	.cobrand td { vertical-align: middle; }
	.cobrand__hotel { padding-left: 14px; border-left: 1px solid #E6E1DB; }
	.cobrand td:first-child { padding-right: 14px; }
	.logo--hotel { height: 60px; } /* los logos de hotel suelen ser cuadrados o redondos: más alto para pesar igual que el de Lauke */
	.facts { margin: 8px 0 10px; border-top: 1px solid #E6E1DB; border-bottom: 1px solid #E6E1DB; }
	.facts td { padding: 7px 8px 7px 0; }
	.facts .eyebrow { margin-bottom: 1px; }
	.facts strong { font-size: 11px; }
	.list { margin: 0 0 8px; padding-left: 12px; }
	.list li { margin: 0 0 2px; }
	.subhead { font-size: 9px; font-weight: bold; text-transform: uppercase; letter-spacing: .8px; margin: 6px 0 3px; color: #231F20; }
	.cols td { width: 33.33%; padding-right: 14px; }
	.cols td:last-child { padding-right: 0; }
	.cols p { margin: 0 0 2px; }
	.alert { background: #FAF6F1; border-left: 3px solid #FF9D18; padding: 6px 8px; }
	.brand { font-size: 18px; font-weight: bold; color: #FF9D18; }
	.box { background: #FAF6F1; border-radius: 8px; padding: 10px 12px; }
	.card { border: 1px solid #E6E1DB; border-radius: 8px; padding: 12px 14px; margin-top: 12px; page-break-inside: avoid; } /* cada tour entero en una página */
	.footer { page-break-inside: avoid; }
	.people td { padding: 3px 0; border-bottom: 1px solid #E6E1DB; }
	.people tr:last-child td { border-bottom: 0; }
	.total { font-size: 14px; font-weight: bold; }
	.small { font-size: 8.5px; }
	.footer { margin-top: 16px; padding-top: 10px; border-top: 1px solid #E6E1DB; font-size: 9px; line-height: 1.5; }
</style>
</head>
<body>
	<div class="bar"></div>
	<table class="head">
		<tr>
			<td>
				<?php if ( $v['hotel'] ) : // co-branding: Lauke emite y opera, el hotel acompaña (opción B, 2026-11-17) ?>
					<table class="cobrand">
						<tr>
							<td><?php if ( $v['logo'] ) : ?><img class="logo" src="<?php echo esc_attr( $v['logo'] ); ?>" alt="<?php echo esc_attr( $v['site'] ); ?>"><?php else : ?><span class="brand"><?php echo esc_html( $v['site'] ); ?></span><?php endif; ?></td>
							<td class="cobrand__hotel"><?php if ( $v['hotel_logo'] ) : ?><img class="logo logo--hotel" src="<?php echo esc_attr( $v['hotel_logo'] ); ?>" alt="<?php echo esc_attr( $v['hotel'] ); ?>"><?php else : ?><strong><?php echo esc_html( $v['hotel'] ); ?></strong><?php endif; ?></td>
						</tr>
					</table>
					<p class="muted small" style="margin-top:6px;"><?php echo esc_html( sprintf( /* translators: %s: hotel */ __( 'Reservado a través de %s', 'lauke-tours' ), $v['hotel'] ) ); ?></p>
				<?php elseif ( $v['logo'] ) : ?>
					<img class="logo" src="<?php echo esc_attr( $v['logo'] ); ?>" alt="<?php echo esc_attr( $v['site'] ); ?>">
				<?php else : ?>
					<span class="brand"><?php echo esc_html( $v['site'] ); ?></span>
				<?php endif; ?>
			</td>
			<td style="text-align:right;">
				<p class="eyebrow"><?php esc_html_e( 'Voucher de reserva', 'lauke-tours' ); ?></p>
				<h1><?php echo esc_html( sprintf( /* translators: %s: número de reserva */ __( 'Reserva #%s', 'lauke-tours' ), $v['number'] ) ); ?></h1>
				<p class="muted"><?php echo esc_html( sprintf( /* translators: %s: fecha */ __( 'Emitido el %s', 'lauke-tours' ), $v['issued'] ) ); ?></p>
			</td>
		</tr>
	</table>

	<div class="box">
		<table>
			<tr>
				<td style="width:55%;">
					<p class="eyebrow"><?php esc_html_e( 'Titular de la reserva', 'lauke-tours' ); ?></p>
					<p><strong><?php echo esc_html( $v['holder']['name'] ); ?></strong><?php echo $v['holder']['dni'] ? ' · ' . esc_html( sprintf( /* translators: %s: documento */ __( 'DNI %s', 'lauke-tours' ), $v['holder']['dni'] ) ) : ''; ?></p>
					<p class="muted"><?php echo esc_html( implode( ' · ', array_filter( array( $v['holder']['email'], $v['holder']['phone'] ) ) ) ); ?></p>
				</td>
				<td>
					<?php if ( $v['pickup'] ) : ?>
						<p class="eyebrow"><?php esc_html_e( 'Alojamiento', 'lauke-tours' ); ?></p>
						<p><?php echo esc_html( $v['pickup'] ); ?></p>
					<?php endif; ?>
				</td>
			</tr>
		</table>
	</div>

	<?php foreach ( $v['lines'] as $line ) : ?>
		<div class="card">
			<p class="eyebrow"><?php esc_html_e( 'Experiencia', 'lauke-tours' ); ?></p>
			<h2><?php echo esc_html( $line['title'] ); ?></h2>
			<?php
			// Datos clave en una franja (como Civitatis): solo los que el tour tiene cargados.
			$facts = array_filter(
				array(
					__( 'Fecha', 'lauke-tours' )    => $line['date'],
					__( 'Horario', 'lauke-tours' )  => $line['schedule'],
					__( 'Duración', 'lauke-tours' ) => $line['duration'],
					__( 'Viajeros', 'lauke-tours' ) => $line['people'],
					__( 'Idiomas', 'lauke-tours' )  => $line['languages'],
				)
			);
			?>
			<?php if ( $facts ) : ?>
				<table class="facts">
					<tr>
						<?php foreach ( $facts as $label => $value ) : ?>
							<td><p class="eyebrow"><?php echo esc_html( $label ); ?></p><strong><?php echo esc_html( $value ); ?></strong></td>
						<?php endforeach; ?>
					</tr>
				</table>
			<?php endif; ?>
			<table>
				<tr>
					<td style="width:55%; padding-right:14px;">
						<?php if ( $line['itinerary'] ) : ?>
							<p class="subhead"><?php esc_html_e( 'Recorrido', 'lauke-tours' ); ?></p>
							<p><?php echo esc_html( implode( ' · ', $line['itinerary'] ) ); ?></p>
						<?php endif; ?>
						<?php $incl = array_merge( $line['includes'], (array) $line['services'] ); ?>
						<?php if ( $incl ) : ?>
							<p class="subhead"><?php esc_html_e( 'Incluye', 'lauke-tours' ); ?></p>
							<ul class="list">
								<?php foreach ( $incl as $inc ) : ?><li><?php echo esc_html( $inc ); ?></li><?php endforeach; ?>
							</ul>
						<?php endif; ?>
						<?php if ( $line['excludes'] ) : ?>
							<p class="subhead"><?php esc_html_e( 'No incluye', 'lauke-tours' ); ?></p>
							<ul class="list">
								<?php foreach ( $line['excludes'] as $exc ) : ?><li><?php echo esc_html( $exc ); ?></li><?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</td>
					<td>
						<?php if ( $line['travelers'] ) : ?>
							<p class="subhead"><?php esc_html_e( 'Viajeros', 'lauke-tours' ); ?></p>
							<table class="people">
								<?php foreach ( $line['travelers'] as $t ) : ?>
									<tr>
										<td><?php echo esc_html( $t['name'] ?: __( 'A completar', 'lauke-tours' ) ); ?><?php echo $t['type'] ? ' <span class="muted small">(' . esc_html( $t['type'] ) . ')</span>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
										<td style="text-align:right;" class="muted"><?php echo $t['dni'] ? esc_html( sprintf( /* translators: %s: documento */ __( 'DNI %s', 'lauke-tours' ), $t['dni'] ) ) : ''; ?></td>
									</tr>
								<?php endforeach; ?>
							</table>
						<?php endif; ?>
						<?php if ( $line['tips'] ) : ?>
							<p class="subhead"><?php esc_html_e( 'A tener en cuenta', 'lauke-tours' ); ?></p>
							<ul class="list">
								<?php foreach ( $line['tips'] as $tip ) : ?><li><?php echo esc_html( $tip ); ?></li><?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</td>
				</tr>
			</table>
			<?php if ( $line['policies'] ) : ?>
				<p class="small muted" style="margin-top:6px;"><strong><?php esc_html_e( 'Política de cancelación:', 'lauke-tours' ); ?></strong> <?php echo esc_html( preg_replace( '/\s+/', ' ', $line['policies'] ) ); ?></p>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>

	<table style="margin-top:12px;">
		<tr>
			<td class="muted"><?php echo esc_html( sprintf( /* translators: %s: medio de pago */ __( 'Medio de pago: %s', 'lauke-tours' ), $v['method'] ) ); ?></td>
			<td style="text-align:right;" class="total"><?php echo esc_html( __( 'Total', 'lauke-tours' ) . ' ' . $v['total'] ); ?></td>
		</tr>
	</table>

	<?php if ( ! $v['complete'] ) : ?>
		<div class="box" style="margin-top:12px;">
			<p><strong><?php esc_html_e( 'Faltan datos de viajeros.', 'lauke-tours' ); ?></strong> <?php esc_html_e( 'Completalos antes del viaje desde el enlace que te enviamos por email.', 'lauke-tours' ); ?></p>
		</div>
	<?php endif; ?>

	<?php $c = $v['contact']; ?>
	<div class="footer">
		<?php // Pie en 3 columnas (pedido del cliente 2026-11-04, estilo Civitatis/RateHawk): contacto · emergencias · indicaciones y datos legales. ?>
		<table class="cols">
			<tr>
				<td>
					<p class="subhead"><?php esc_html_e( 'Atención y contacto directo', 'lauke-tours' ); ?></p>
					<?php if ( $c['hours'] ) : ?><p><?php echo esc_html( $c['hours'] ); ?></p><?php endif; ?>
					<?php if ( $c['whatsapp'] ) : ?><p><?php echo esc_html( sprintf( /* translators: %s: teléfono */ __( 'WhatsApp / Tel: %s', 'lauke-tours' ), $c['whatsapp'] ) ); ?></p><?php endif; ?>
					<?php if ( $c['email'] ) : ?><p><?php echo esc_html( sprintf( /* translators: %s: email */ __( 'Reservas: %s', 'lauke-tours' ), $c['email'] ) ); ?></p><?php endif; ?>
					<?php if ( $c['email_adm'] ) : ?><p><?php echo esc_html( sprintf( /* translators: %s: email */ __( 'Administración: %s', 'lauke-tours' ), $c['email_adm'] ) ); ?></p><?php endif; ?>
					<?php if ( $c['location'] ) : ?><p><?php echo esc_html( sprintf( /* translators: %s: dirección */ __( 'Punto de atención: %s', 'lauke-tours' ), $c['location'] ) ); ?></p><?php endif; ?>
				</td>
				<td>
					<?php if ( $c['emergency'] ) : ?>
						<div class="alert">
							<p class="subhead" style="margin-top:0;"><?php esc_html_e( 'Emergencias en destino (24 hs)', 'lauke-tours' ); ?></p>
							<?php foreach ( $c['emergency'] as $phone ) : ?><p><strong><?php echo esc_html( $phone ); ?></strong></p><?php endforeach; ?>
							<p class="muted"><?php esc_html_e( 'Solo para pasajeros en destino. Atención rápida.', 'lauke-tours' ); ?></p>
						</div>
					<?php endif; ?>
				</td>
				<td>
					<p class="subhead"><?php esc_html_e( 'Indicaciones al pasajero', 'lauke-tours' ); ?></p>
					<p><?php esc_html_e( 'Presentá este voucher (impreso o en tu celular) al inicio de la actividad.', 'lauke-tours' ); ?></p>
					<p><?php esc_html_e( 'Te recomendamos presentarte con 15 minutos de anticipación.', 'lauke-tours' ); ?></p>
					<p class="subhead"><?php esc_html_e( 'Información legal', 'lauke-tours' ); ?></p>
					<p><?php echo esc_html( 'Lauke Tours · ' . $v['company'] ); // marca comercial (pedido del cliente), no el nombre del sitio ?></p>
					<?php if ( $v['legal'] ) : ?><p><?php echo esc_html( $v['legal'] ); ?></p><?php endif; ?>
				</td>
			</tr>
		</table>
	</div>
</body>
</html>
