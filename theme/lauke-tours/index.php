<?php
/**
 * Fallback genérico. Cada pantalla del inventario (handoff §7) tendrá su plantilla
 * propia (front-page, archive-*, single-product, woocommerce/*) a medida que se migra.
 */
defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="wrap page-shell">
	<?php if ( is_singular() ) : ?>
		<?php while ( have_posts() ) : the_post(); ?>
			<article <?php post_class(); ?>>
				<header class="page-heading">
					<?php the_title( '<h1>', '</h1>' ); ?>
				</header>
				<div class="prose"><?php the_content(); ?></div>
			</article>
		<?php endwhile; ?>
	<?php else : ?>
		<header class="page-heading">
			<h1><?php echo esc_html( is_home() ? single_post_title( '', false ) : wp_strip_all_tags( get_the_archive_title() ) ); ?></h1>
		</header>
		<?php if ( have_posts() ) : ?>
			<ul class="prose">
				<?php while ( have_posts() ) : the_post(); ?>
					<li><a class="text-link" href="<?php the_permalink(); ?>"><?php the_title(); ?></a></li>
				<?php endwhile; ?>
			</ul>
			<?php the_posts_pagination(); ?>
		<?php else : ?>
			<p class="lead"><?php esc_html_e( 'Todavía no hay contenido para mostrar acá.', 'lauke-tours' ); ?></p>
		<?php endif; ?>
	<?php endif; ?>
</div>
<?php
get_footer();
