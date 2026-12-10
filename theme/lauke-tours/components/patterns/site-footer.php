<?php
/**
 * Pattern: Footer (Figma › Home 62:5275, bloque inferior; mobile 264:4999).
 *
 * $args (inc/data/chrome.php › lauke_get_footer_data()):
 *   globals, contacts, columns[{title,items}], payments, badges, sites, social, legal.
 */
defined( 'ABSPATH' ) || exit;

$g = $args['globals'];

// Externo = otro dominio. Por dominio y no por home_url(): en /en/ y /pt/ home_url() trae el idioma y los enlaces
// propios cargados a mano en el menú se abrían en otra pestaña.
$ext = static fn( string $url ): string => preg_match( '#^https?://#', $url ) && strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) !== strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) )
	? ' target="_blank" rel="noopener"' : '';
?>
<footer class="site-footer">
	<div class="wrap">
		<div class="footer-grid">
			<div class="footer-brand">
				<a class="footer-brand__logo" href="<?php echo esc_url( $g['home_url'] ); ?>">
					<?php
					$logo = $g['logo_inverse_id'] ?: $g['logo_id'];
					echo $logo // phpcs:ignore WordPress.Security.EscapeOutput
						? wp_get_attachment_image( $logo, 'medium', false, array( 'alt' => sprintf( /* translators: %s nombre del sitio */ __( '%s, inicio', 'lauke-tours' ), $g['site_name'] ), 'loading' => 'lazy' ) )
						: '<strong>' . esc_html( $g['site_name'] ) . '</strong>';
					?>
				</a>
				<ul class="footer-contacts">
					<?php foreach ( $args['contacts'] as $c ) : ?>
						<li>
							<?php if ( $c['url'] ) : ?>
								<a href="<?php echo esc_url( $c['url'] ); ?>"<?php echo ! empty( $c['external'] ) ? ' target="_blank" rel="noopener"' : ''; ?>>
									<?php echo lauke_icon( $c['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
									<?php echo esc_html( $c['label'] ); ?>
								</a>
							<?php else : ?>
								<span><?php echo lauke_icon( $c['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $c['label'] ); ?></span>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>

			<?php foreach ( $args['columns'] as $col ) : ?>
				<nav class="footer-col" aria-label="<?php echo esc_attr( $col['title'] ); ?>">
					<h2 class="footer-col__title"><?php echo esc_html( $col['title'] ); ?></h2>
					<ul>
						<?php foreach ( $col['items'] as $item ) : ?>
							<li><a href="<?php echo esc_url( $item['url'] ); ?>"<?php echo $ext( $item['url'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html( $item['title'] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</nav>
			<?php endforeach; ?>

			<?php $p = $args['payments']; ?>
			<div class="footer-col footer-payments">
				<h2 class="footer-col__title"><?php echo esc_html( $p['title'] ); ?></h2>
				<?php lauke_primitive( 'payment-logos', array( 'groups' => $p['groups'], 'size' => 'sm' ) ); ?>
				<ul>
					<li><a href="<?php echo esc_url( $p['all_url'] ); ?>"><?php esc_html_e( 'Ver todos', 'lauke-tours' ); ?></a></li>
					<li><a href="<?php echo esc_url( $p['regret_url'] ); ?>"><?php esc_html_e( 'Botón de arrepentimiento', 'lauke-tours' ); ?></a></li>
				</ul>
			</div>
		</div>

		<?php if ( $args['badges'] ) : ?>
			<ul class="footer-badges" aria-label="<?php esc_attr_e( 'Asociaciones', 'lauke-tours' ); ?>">
				<?php foreach ( $args['badges'] as $b ) : ?>
					<li class="footer-badges__item">
						<?php
						$img = wp_get_attachment_image( $b['image_id'], 'medium', false, array( 'alt' => $b['label'], 'loading' => 'lazy' ) );
						echo $b['url'] // phpcs:ignore WordPress.Security.EscapeOutput
							? '<a href="' . esc_url( $b['url'] ) . '" target="_blank" rel="noopener">' . $img . '</a>'
							: $img;
						?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<div class="footer-row">
			<?php if ( $args['sites'] ) : ?>
				<ul class="footer-sites" aria-label="<?php esc_attr_e( 'Otros destinos', 'lauke-tours' ); ?>">
					<?php foreach ( $args['sites'] as $s ) : ?>
						<li><a class="footer-chip" href="<?php echo esc_url( $s['url'] ); ?>"<?php echo $ext( $s['url'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo lauke_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $s['title'] ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<?php if ( $args['social'] ) : ?>
				<ul class="footer-social">
					<?php foreach ( $args['social'] as $id => $s ) : ?>
						<li>
							<a class="footer-social__link" href="<?php echo esc_url( $s['url'] ); ?>" target="_blank" rel="noopener">
								<?php echo lauke_icon( $id ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<span class="sr-only"><?php echo esc_html( $s['label'] ); ?></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>

		<div class="footer-bottom">
			<span>&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> Lauke Tours · <?php echo esc_html( lauke_destino() ); ?>, Argentina<?php echo $args['legal'] ? ' · ' . esc_html( $args['legal'] ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			<?php if ( lauke_site( 'pie_credito' ) ) : ?>
				<span class="footer-credit"><?php /* translators: %s: enlace a programon */ printf( esc_html__( 'Hecho por %s', 'lauke-tours' ), '<a href="https://programon.co" target="_blank" rel="noopener">programon</a>' ); ?></span>
			<?php endif; ?>
		</div>
	</div>
</footer>
