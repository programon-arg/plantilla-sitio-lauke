<?php
/**
 * Pattern: encabezado de la ficha (breadcrumb, antetítulo, H1, meta, compartir). $args: lauke_get_tour_detail().
 * Opcionales: share_label, copy_label (fichas que no son de tour: bodega, hotel).
 */
defined( 'ABSPATH' ) || exit;
?>
<?php lauke_primitive( 'breadcrumb', array( 'items' => $args['breadcrumb'] ) ); ?>
<header class="tour-heading">
	<div class="tour-heading__text">
		<?php if ( $args['eyebrow'] ) : ?><p class="eyebrow"><?php echo esc_html( $args['eyebrow'] ); ?></p><?php endif; ?>
		<h1 class="tour-heading__title"><?php echo esc_html( $args['title'] ); ?></h1>
		<?php if ( $args['subtitle'] ) : ?><p class="lead tour-heading__lead"><?php echo esc_html( $args['subtitle'] ); ?></p><?php endif; ?>
		<?php if ( ! empty( $args['rating'] ) ) : $r = $args['rating']; ?>
			<p class="tour-rating">
				<?php if ( ! empty( $r['logo'] ) ) : ?><?php echo lauke_icon( $r['logo'], '', 'tour-rating__logo' ); // phpcs:ignore WordPress.Security.EscapeOutput -- decorativa: el texto ya dice "Google" ?><?php endif; ?>
				<span class="tour-rating__stars" role="img" aria-label="<?php echo esc_attr( $r['label'] ); ?>"><?php echo str_repeat( lauke_icon( 'star' ), (int) $r['stars'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				<?php if ( $r['url'] && str_starts_with( $r['url'], '#' ) ) : // reseñas propias: a la sección de la ficha ?>
					<a href="<?php echo esc_url( $r['url'] ); ?>"><?php echo esc_html( $r['text'] ); ?></a>
				<?php elseif ( $r['url'] ) : ?>
					<a href="<?php echo esc_url( $r['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $r['text'] ); ?><span class="sr-only"> <?php esc_html_e( '(se abre en una pestaña nueva)', 'lauke-tours' ); ?></span></a>
				<?php else : ?>
					<span><?php echo esc_html( $r['text'] ); ?></span>
				<?php endif; ?>
			</p>
		<?php endif; ?>
		<?php if ( $args['meta'] ) : ?>
			<ul class="tour-meta">
				<?php foreach ( $args['meta'] as $m ) : ?>
					<li><?php echo lauke_icon( $m['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $m['text'] ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
	<div class="tour-share" data-share data-title="<?php echo esc_attr( $args['title'] ); ?>" data-url="<?php echo esc_url( $args['url'] ); ?>">
		<button type="button" class="icon-button icon-button--framed" data-share-native hidden>
			<?php echo lauke_icon( 'share', $args['share_label'] ?? __( 'Compartir este tour', 'lauke-tours' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</button>
		<button type="button" class="icon-button icon-button--framed" data-share-copy>
			<?php echo lauke_icon( 'copy', $args['copy_label'] ?? __( 'Copiar enlace de este tour', 'lauke-tours' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</button>
		<span class="tour-share__status" role="status" aria-live="polite"></span>
	</div>
</header>
