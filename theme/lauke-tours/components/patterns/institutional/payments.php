<?php
/** Pattern: Medios de pago (revisión del cliente #1, L3). $args: lauke_get_payments_page(). */
defined( 'ABSPATH' ) || exit;
?>
<div class="wrap payments-page">
	<?php lauke_primitive( 'breadcrumb', array( 'items' => $args['breadcrumb'] ) ); ?>
	<header class="legal__head">
		<p class="eyebrow"><?php echo esc_html( $args['eyebrow'] ); ?></p>
		<h1 class="legal__title"><?php echo esc_html( $args['title'] ); ?></h1>
		<p class="lead"><?php echo esc_html( $args['lead'] ); ?></p>
	</header>

	<section class="payments-page__logos" aria-labelledby="payments-logos-title">
		<h2 id="payments-logos-title" class="sr-only"><?php esc_html_e( 'Medios aceptados', 'lauke-tours' ); ?></h2>
		<?php lauke_primitive( 'payment-logos', array( 'groups' => $args['groups'], 'heading' => 'h3' ) ); ?>
		<p class="small payments-page__note"><?php echo esc_html( $args['note'] ); ?></p>
	</section>

	<ul class="payments-page__extras">
		<?php foreach ( $args['extras'] as $x ) : ?>
			<li class="payments-extra">
				<span class="payments-extra__icon" aria-hidden="true"><?php echo lauke_icon( $x['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				<h2 class="payments-extra__title"><?php echo esc_html( $x['title'] ); ?></h2>
				<?php foreach ( $x['lines'] as $line ) : ?><p><?php echo esc_html( $line ); ?></p><?php endforeach; ?>
			</li>
		<?php endforeach; ?>
	</ul>

	<p class="payments-page__help"><?php esc_html_e( '¿Dudas con el pago?', 'lauke-tours' ); ?> <a class="text-link" href="<?php echo esc_url( $args['whatsapp'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Escribinos por WhatsApp', 'lauke-tours' ); ?><span class="sr-only"> <?php esc_html_e( '(se abre en una pestaña nueva)', 'lauke-tours' ); ?></span></a></p>
</div>
