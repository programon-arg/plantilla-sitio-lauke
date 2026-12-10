<?php
/**
 * Pattern: página legal (revisión del cliente #1, L1–L2): encabezado, índice (si hay 3+ secciones) y texto con escala
 * tipográfica pareja. $args: lauke_get_legal_page().
 */
defined( 'ABSPATH' ) || exit;
?>
<div class="wrap legal">
	<?php lauke_primitive( 'breadcrumb', array( 'items' => $args['breadcrumb'] ) ); ?>
	<header class="legal__head">
		<p class="eyebrow"><?php echo esc_html( $args['eyebrow'] ); ?></p>
		<h1 class="legal__title"><?php echo esc_html( $args['title'] ); ?></h1>
		<p class="legal__updated"><?php echo esc_html( $args['updated'] ); ?></p>
	</header>
	<div class="legal__layout<?php echo $args['toc'] ? ' legal__layout--toc' : ''; ?>">
		<?php if ( $args['toc'] ) : ?>
			<nav class="legal__toc" aria-label="<?php esc_attr_e( 'En esta página', 'lauke-tours' ); ?>">
				<p class="legal__toc-title"><?php esc_html_e( 'En esta página', 'lauke-tours' ); ?></p>
				<ol>
					<?php foreach ( $args['toc'] as $item ) : ?><li><a href="#<?php echo esc_attr( $item['id'] ); ?>"><?php echo esc_html( $item['label'] ); ?></a></li><?php endforeach; ?>
				</ol>
			</nav>
		<?php endif; ?>
		<div class="prose legal__content"><?php echo $args['html']; // phpcs:ignore WordPress.Security.EscapeOutput -- kses en lauke_get_legal_page ?></div>
	</div>
</div>
