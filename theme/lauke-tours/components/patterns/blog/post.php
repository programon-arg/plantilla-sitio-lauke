<?php
/**
 * Pattern: nota del blog (Figma "Blog post"): antetítulo, H1, foto, fecha, contenido con panel lateral
 * "Te acompañamos", caja "Lauke Mendoza Tours", compartir y "Blogs relacionados". $args: lauke_get_blog_post().
 */
defined( 'ABSPATH' ) || exit;
$a = $args['aside'];
?>
<article class="wrap blog-post">
	<?php lauke_primitive( 'breadcrumb', array( 'items' => $args['breadcrumb'] ) ); ?>
	<header class="blog-post__head">
		<p class="eyebrow">
			<?php if ( $args['category_url'] ) : ?>
				<a href="<?php echo esc_url( $args['category_url'] ); ?>"><?php echo esc_html( $args['eyebrow'] ); ?></a>
			<?php else : ?>
				<?php echo esc_html( $args['eyebrow'] ); ?>
			<?php endif; ?>
		</p>
		<h1 class="blog-post__title"><?php echo esc_html( $args['title'] ); ?></h1>
		<?php if ( $args['subtitle'] ) : ?><p class="lead"><?php echo esc_html( $args['subtitle'] ); ?></p><?php endif; ?>
		<?php // Fecha y tiempo de lectura junto al título, centrados (B2; antes la fecha iba sola arriba del texto). ?>
		<p class="blog-post__meta">
			<time datetime="<?php echo esc_attr( $args['date']['iso'] ); ?>"><?php echo esc_html( $args['date']['label'] ); ?></time>
			<span aria-hidden="true">·</span>
			<span><?php echo esc_html( sprintf( /* translators: %d: minutos */ _n( '%d minuto de lectura', '%d minutos de lectura', $args['reading'], 'lauke-tours' ), $args['reading'] ) ); ?></span>
		</p>
	</header>

	<?php if ( $args['image_id'] ) : ?>
		<figure class="blog-post__cover">
			<?php echo wp_get_attachment_image( $args['image_id'], 'full', false, array( 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(max-width: 1344px) 100vw, 1280px' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</figure>
	<?php endif; ?>

	<div class="blog-post__layout">
		<div class="blog-post__main">
			<div class="prose blog-prose"><?php echo $args['content']; // phpcs:ignore WordPress.Security.EscapeOutput -- the_content ?></div>

			<section class="blog-author" aria-labelledby="blog-author-title">
				<h2 id="blog-author-title" class="blog-author__name"><?php echo esc_html( $args['author']['name'] ); ?></h2>
				<p><?php echo esc_html( $args['author']['bio'] ); ?></p>
			</section>

			<div class="blog-post__share">
				<p class="blog-post__share-label"><?php esc_html_e( 'Compartir en:', 'lauke-tours' ); ?></p>
				<div class="tour-share" data-share data-title="<?php echo esc_attr( $args['title'] ); ?>" data-url="<?php echo esc_url( $args['url'] ); ?>">
					<button type="button" class="icon-button icon-button--framed" data-share-native hidden><?php echo lauke_icon( 'share', __( 'Compartir esta nota', 'lauke-tours' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
					<button type="button" class="icon-button icon-button--framed" data-share-copy><?php echo lauke_icon( 'copy', __( 'Copiar enlace de esta nota', 'lauke-tours' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
					<span class="tour-share__status" role="status" aria-live="polite"></span>
				</div>
			</div>
		</div>

		<aside class="blog-aside" aria-labelledby="blog-aside-title">
			<p class="eyebrow"><?php echo esc_html( $a['eyebrow'] ); ?></p>
			<h2 id="blog-aside-title" class="blog-aside__title"><?php echo esc_html( $a['title'] ); ?></h2>
			<p class="blog-aside__text"><?php echo esc_html( $a['text'] ); ?></p>
			<?php lauke_primitive( 'button', array( 'label' => $a['tours']['label'], 'url' => $a['tours']['url'] ) ); ?>
			<a class="text-link blog-aside__wa" href="<?php echo esc_url( $a['whatsapp']['url'] ); ?>" target="_blank" rel="noopener">
				<?php echo esc_html( $a['whatsapp']['label'] ); ?> <?php echo lauke_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<span class="sr-only"><?php esc_html_e( '(abre WhatsApp en una pestaña nueva)', 'lauke-tours' ); ?></span>
			</a>
		</aside>
	</div>

	<?php if ( $args['related'] ) : ?>
		<section class="blog-related" aria-labelledby="blog-related-title">
			<h2 id="blog-related-title" class="blog-related__title"><?php esc_html_e( 'Blogs relacionados', 'lauke-tours' ); // copy actual y de Figma ?></h2>
			<?php // Grilla de tarjetas con foto, categoría y título, como el índice del blog (revisión cliente #1, B6). ?>
			<ul class="card-grid card-grid--3 blog-related__list">
				<?php foreach ( $args['related'] as $r ) : ?>
					<li><?php lauke_primitive( 'post-card', $r ); ?></li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>
</article>
<?php lauke_pattern( 'tour/content-lightbox', array( 'title' => $args['title'] ) ); // visor de las fotos de la nota ?>
