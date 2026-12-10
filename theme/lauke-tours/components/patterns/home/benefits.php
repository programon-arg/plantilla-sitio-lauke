<?php
/** Pattern: fila de beneficios (ReasonCard simple). $args: items[{icon,title,text}]. */
defined( 'ABSPATH' ) || exit;
?>
<section class="benefits" aria-label="<?php esc_attr_e( 'Por qué viajar con nosotros', 'lauke-tours' ); ?>">
	<ul class="wrap benefits__list">
		<?php foreach ( $args['items'] as $b ) : ?>
			<li class="benefit">
				<?php echo lauke_icon( $b['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<div><h2 class="benefit__title"><?php echo esc_html( $b['title'] ); ?></h2><p><?php echo esc_html( $b['text'] ); ?></p></div>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
