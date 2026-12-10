<?php
/**
 * Pattern: listado del blog (Figma "Blog Index"): encabezado, buscador (texto + categoría), grilla de
 * notas y paginación. Sin newsletter (decisión 2026-10-07). $args: lauke_get_blog_archive().
 */
defined( 'ABSPATH' ) || exit;
$f = $args['filters'];
?>
<div class="wrap blog">
	<?php lauke_primitive( 'breadcrumb', array( 'items' => $args['breadcrumb'] ) ); ?>
	<header class="catalog__head">
		<p class="eyebrow"><?php echo esc_html( $args['eyebrow'] ); ?></p>
		<h1 class="catalog__title"><?php echo esc_html( $args['title'] ); ?></h1>
		<?php if ( $args['lead'] ) : ?><p class="lead"><?php echo esc_html( $args['lead'] ); ?></p><?php endif; ?>
	</header>

	<?php if ( $args['featured'] ) : // Carrusel editorial (revisión del cliente #1, B1): flechas e indicadores, sin rotación automática. ?>
		<section class="blog-hero" aria-roledescription="<?php esc_attr_e( 'carrusel', 'lauke-tours' ); ?>" aria-label="<?php esc_attr_e( 'Notas destacadas', 'lauke-tours' ); ?>" data-hero-slider>
			<div class="blog-hero__track" id="blog-hero-track" tabindex="0">
				<?php foreach ( $args['featured'] as $i => $card ) : ?>
					<article class="blog-hero__slide" aria-roledescription="<?php esc_attr_e( 'diapositiva', 'lauke-tours' ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: 1: número, 2: total */ __( '%1$d de %2$d', 'lauke-tours' ), $i + 1, count( $args['featured'] ) ) ); ?>">
						<?php echo $card['image_id'] ? wp_get_attachment_image( $card['image_id'], 'full', false, array( 'alt' => '', 'class' => 'blog-hero__media', 'loading' => 0 === $i ? 'eager' : 'lazy', 'fetchpriority' => 0 === $i ? 'high' : 'auto', 'sizes' => '(max-width: 1344px) 100vw, 1280px' ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<div class="blog-hero__content">
							<p class="blog-hero__tag"><?php echo esc_html( $card['category'] ); ?></p>
							<h2 class="blog-hero__title"><?php echo esc_html( $card['title'] ); ?></h2>
							<?php if ( $card['excerpt'] ) : ?><p class="blog-hero__excerpt"><?php echo esc_html( $card['excerpt'] ); ?></p><?php endif; ?>
							<a class="button button--primary" href="<?php echo esc_url( $card['url'] ); ?>"><span><?php esc_html_e( 'Leer nota', 'lauke-tours' ); ?><span class="sr-only">: <?php echo esc_html( $card['title'] ); ?></span></span><?php echo lauke_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
			<button type="button" class="icon-button blog-hero__step blog-hero__step--prev" data-hero-prev aria-controls="blog-hero-track"><?php echo lauke_icon( 'chevron-left', __( 'Nota anterior', 'lauke-tours' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			<button type="button" class="icon-button blog-hero__step blog-hero__step--next" data-hero-next aria-controls="blog-hero-track"><?php echo lauke_icon( 'chevron-right', __( 'Nota siguiente', 'lauke-tours' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			<div class="blog-hero__dots">
				<?php foreach ( $args['featured'] as $i => $card ) : ?>
					<button type="button" class="blog-hero__dot" data-hero-dot="<?php echo (int) $i; ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: título */ __( 'Ver la nota: %s', 'lauke-tours' ), $card['title'] ) ); ?>"<?php echo 0 === $i ? ' aria-current="true"' : ''; ?>></button>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>

	<form class="catalog-search catalog-search--blog" role="search" action="<?php echo esc_url( $f['action'] ); ?>" method="get" aria-label="<?php esc_attr_e( 'Buscar en el blog', 'lauke-tours' ); ?>">
		<div class="catalog-search__field catalog-search__field--q">
			<label for="blog-q"><?php esc_html_e( '¿Qué te gustaría vivir?', 'lauke-tours' ); ?></label>
			<input id="blog-q" type="search" name="q" value="<?php echo esc_attr( $f['q'] ); ?>" placeholder="<?php esc_attr_e( 'Buscá bodegas, rafting, montaña…', 'lauke-tours' ); ?>">
		</div>
		<div class="catalog-search__field">
			<label for="blog-cat"><?php esc_html_e( 'Categoría', 'lauke-tours' ); ?></label>
			<span class="select-wrap select-wrap--block">
			<select id="blog-cat" name="categoria">
				<option value=""><?php esc_html_e( 'Todas las notas', 'lauke-tours' ); ?></option>
				<?php foreach ( $f['categories'] as $slug => $label ) : ?>
					<option value="<?php echo esc_attr( $slug ); ?>"<?php selected( $f['categoria'], $slug ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php echo lauke_icon( 'chevron', '', 'select-wrap__icon' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</span>
		</div>
		<?php lauke_primitive( 'button', array( 'label' => __( 'Buscar', 'lauke-tours' ), 'type' => 'submit', 'attrs' => array( 'class' => 'catalog-search__submit' ) ) ); ?>
	</form>

	<div class="catalog-bar">
		<p class="catalog-bar__count" role="status">
			<?php
			/* translators: %d: cantidad de notas */
			echo esc_html( sprintf( _n( '%d nota para leer', '%d notas para leer', $args['total'], 'lauke-tours' ), $args['total'] ) );
			?>
		</p>
		<?php if ( $f['active'] ) : ?>
			<a class="text-link catalog-bar__clear" href="<?php echo esc_url( $f['clear_url'] ); ?>"><?php esc_html_e( 'Ver todas las notas', 'lauke-tours' ); ?> <?php echo lauke_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
		<?php endif; ?>
	</div>

	<?php if ( $args['cards'] ) : ?>
		<h2 class="sr-only"><?php esc_html_e( 'Notas', 'lauke-tours' ); ?></h2>
		<ul class="card-grid card-grid--3 blog__grid">
			<?php foreach ( $args['cards'] as $card ) : ?>
				<li><?php lauke_primitive( 'post-card', $card ); ?></li>
			<?php endforeach; ?>
		</ul>
		<?php lauke_pattern( 'catalog/pagination', $args['pagination'] ); ?>
	<?php else : ?>
		<div class="catalog-empty">
			<h2><?php esc_html_e( 'No encontramos notas con esa búsqueda.', 'lauke-tours' ); ?></h2>
			<p><?php esc_html_e( 'Probá con otras palabras o mirá todas las notas.', 'lauke-tours' ); ?></p>
			<?php lauke_primitive( 'button', array( 'label' => __( 'Ver todas las notas', 'lauke-tours' ), 'url' => $f['clear_url'] ) ); ?>
		</div>
	<?php endif; ?>
</div>
