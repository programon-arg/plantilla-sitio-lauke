<?php
/**
 * Pattern: Topbar + header + navegación (handoff §6.1; Figma › Nav 66:15206).
 *
 * $args (inc/data/chrome.php › lauke_get_header_data()):
 *   globals, weather (array{label}|null), nav, nav_mobile (árbol de menú), cart_count.
 *
 * ⚠ Pendientes (README): fuente del clima, diseño del panel desplegable y destino del ícono de asesor.
 */
defined( 'ABSPATH' ) || exit;

$g          = $args['globals'];
$weather    = $args['weather'] ?? null;
$nav        = $args['nav'] ?? array();
$nav_mobile = $args['nav_mobile'] ?? array();
$cart_count = (int) ( $args['cart_count'] ?? 0 );

/** Link de menú con aria-current y target. */
$menu_link = static function ( array $item, string $class = '' ): string {
	return sprintf(
		'<a%s href="%s"%s%s>%s</a>',
		$class ? ' class="' . esc_attr( $class ) . '"' : '',
		esc_url( $item['url'] ),
		$item['current'] ? ' aria-current="page"' : '',
		'_blank' === $item['target'] ? ' target="_blank" rel="noopener"' : '',
		esc_html( $item['title'] )
	);
};
$is_placeholder = static fn( array $item ): bool => '' === $item['url'] || '#' === $item['url'];
?>
<div class="topbar" role="region" aria-label="<?php esc_attr_e( 'Clima y contacto rápido', 'lauke-tours' ); ?>">
	<div class="wrap topbar__inner">
		<?php // "Empresas" a la izquierda; "Mis reservas" en su lugar, para que se llegue desde todo el sitio (2026-10-28). ?>
		<?php if ( ! empty( $g['business']['label'] ) && ! empty( $g['business']['url'] ) ) : ?>
			<a class="topbar__business" href="<?php echo esc_url( $g['business']['url'] ); ?>"><?php echo esc_html( $g['business']['label'] ); ?></a>
		<?php endif; ?>
		<?php if ( ! empty( $weather['label'] ) ) : ?>
			<p class="topbar__weather">
				<?php echo lauke_icon( 'sun' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php echo esc_html( $weather['label'] ); ?>
			</p>
		<?php endif; ?>
		<?php if ( lauke_has_shop() && function_exists( 'lauke_my_bookings_url' ) ) : // sin tienda no hay reservas ?>
		<a class="topbar__link" href="<?php echo esc_url( lauke_my_bookings_url() ); ?>"><?php echo lauke_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Mis reservas', 'lauke-tours' ); ?></a>
		<?php endif; ?>
<?php if ( $g['whatsapp']['url'] ) : ?>
		<a class="topbar__expert" href="<?php echo esc_url( $g['whatsapp']['url'] ); ?>" target="_blank" rel="noopener">
			<?php esc_html_e( 'Hablá con un experto local', 'lauke-tours' ); ?>
			<?php echo lauke_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<span class="sr-only"><?php esc_html_e( '(abre WhatsApp en una pestaña nueva)', 'lauke-tours' ); ?></span>
		</a>
		<?php endif; ?>
	</div>
</div>

<header class="site-header">
	<div class="wrap site-header__inner">
		<a class="site-brand" href="<?php echo esc_url( $g['home_url'] ); ?>" rel="home">
			<?php
			if ( $g['logo_id'] ) {
				echo wp_get_attachment_image( $g['logo_id'], 'medium', false, array(
					'alt'           => sprintf( /* translators: %s nombre del sitio */ __( '%s, inicio', 'lauke-tours' ), $g['site_name'] ),
					'fetchpriority' => 'high',
					'loading'       => 'eager',
				) );
			} else {
				echo '<span class="site-brand__text">' . esc_html( $g['site_name'] ) . '</span>';
			}
			?>
		</a>

		<?php if ( $nav ) : ?>
			<nav class="primary-nav" aria-label="<?php esc_attr_e( 'Principal', 'lauke-tours' ); ?>">
				<ul>
					<?php foreach ( $nav as $i => $item ) : ?>
						<?php if ( $item['children'] ) : $sub_id = 'nav-sub-' . $i; ?>
							<li class="primary-nav__item has-children">
								<?php if ( $is_placeholder( $item ) ) : ?>
									<button class="primary-nav__toggle" type="button" aria-expanded="false" aria-controls="<?php echo esc_attr( $sub_id ); ?>" data-submenu-toggle>
										<?php echo esc_html( $item['title'] ); ?>
										<?php echo lauke_icon( 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
									</button>
								<?php else : ?>
									<?php echo $menu_link( $item ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
									<button class="primary-nav__toggle primary-nav__toggle--icon" type="button" aria-expanded="false" aria-controls="<?php echo esc_attr( $sub_id ); ?>" data-submenu-toggle>
										<?php echo lauke_icon( 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
										<span class="sr-only"><?php echo esc_html( sprintf( /* translators: %s ítem */ __( 'Submenú de %s', 'lauke-tours' ), $item['title'] ) ); ?></span>
									</button>
								<?php endif; ?>
								<ul class="primary-nav__sub" id="<?php echo esc_attr( $sub_id ); ?>" hidden>
									<?php foreach ( $item['children'] as $child ) : ?>
										<li><?php echo $menu_link( $child ); // phpcs:ignore WordPress.Security.EscapeOutput ?></li>
									<?php endforeach; ?>
								</ul>
							</li>
						<?php else : ?>
							<li class="primary-nav__item"><?php echo $menu_link( $item ); // phpcs:ignore WordPress.Security.EscapeOutput ?></li>
						<?php endif; ?>
					<?php endforeach; ?>
				</ul>
			</nav>
		<?php endif; ?>

		<div class="header-actions">
			<?php
			// Selector de idioma (TranslatePress) y moneda (YITH Multi Currency), Figma "Nav".
			if ( ! empty( $args['switchers'] ) ) {
				lauke_pattern( 'header-switchers', $args['switchers'] );
			}
			do_action( 'lauke_header_switchers' );
			?>
			<a class="icon-button header-actions__support" href="<?php echo esc_url( $g['contact_url'] ); ?>">
				<?php echo lauke_icon( 'headset' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<span class="sr-only"><?php esc_html_e( 'Contactar un asesor', 'lauke-tours' ); ?></span>
			</a>

			<?php if ( $g['cart_url'] ) : ?>
				<a class="icon-button cart-link" href="<?php echo esc_url( $g['cart_url'] ); ?>">
					<?php echo lauke_icon( 'bag' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<span class="sr-only">
						<?php
						/* translators: %d cantidad de ítems */
						echo esc_html( sprintf( _n( 'Carrito, %d ítem', 'Carrito, %d ítems', $cart_count, 'lauke-tours' ), $cart_count ) );
						?>
					</span>
					<?php if ( $cart_count > 0 ) : ?>
						<span class="cart-link__count" aria-hidden="true"><?php echo esc_html( (string) $cart_count ); ?></span>
					<?php endif; ?>
				</a>
			<?php endif; ?>

			<?php if ( $nav_mobile ) : ?>
				<button class="icon-button menu-toggle" type="button" data-menu-toggle
					aria-expanded="false" aria-controls="mobile-nav"
					aria-label="<?php esc_attr_e( 'Abrir menú', 'lauke-tours' ); ?>"
					data-label-open="<?php esc_attr_e( 'Abrir menú', 'lauke-tours' ); ?>"
					data-label-close="<?php esc_attr_e( 'Cerrar menú', 'lauke-tours' ); ?>">
					<span class="menu-toggle__bar"></span><span class="menu-toggle__bar"></span>
				</button>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( $nav_mobile ) : ?>
		<nav id="mobile-nav" class="mobile-nav" aria-label="<?php esc_attr_e( 'Navegación móvil', 'lauke-tours' ); ?>" hidden>
			<div class="wrap">
				<ul>
					<?php foreach ( $nav_mobile as $mi => $item ) : ?>
						<li>
							<?php if ( $item['children'] ) : // Desplegable (pedido 2026-11-02: con Tours abierto el menú era muy largo). Sin JS queda abierto.
								$msub_id = 'mobile-sub-' . $mi;
								$chevron = lauke_icon( 'chevron', '', 'mobile-nav__chevron' );
								?>
								<?php if ( $is_placeholder( $item ) ) : ?>
									<button class="mobile-nav__group mobile-nav__toggle" type="button" aria-expanded="true" aria-controls="<?php echo esc_attr( $msub_id ); ?>" data-mobile-sub>
										<?php echo esc_html( $item['title'] ); ?><?php echo $chevron; // phpcs:ignore WordPress.Security.EscapeOutput ?>
									</button>
								<?php else : ?>
									<div class="mobile-nav__row">
										<?php echo $menu_link( $item ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
										<button class="mobile-nav__toggle mobile-nav__toggle--icon" type="button" aria-expanded="true" aria-controls="<?php echo esc_attr( $msub_id ); ?>" data-mobile-sub>
											<?php echo $chevron; // phpcs:ignore WordPress.Security.EscapeOutput ?>
											<span class="sr-only"><?php echo esc_html( sprintf( /* translators: %s ítem */ __( 'Submenú de %s', 'lauke-tours' ), $item['title'] ) ); ?></span>
										</button>
									</div>
								<?php endif; ?>
							<?php else : ?>
								<?php echo $menu_link( $item ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<?php endif; ?>
							<?php if ( $item['children'] ) : ?>
								<ul class="mobile-nav__sub" id="<?php echo esc_attr( $msub_id ); ?>">
									<?php foreach ( $item['children'] as $child ) : ?>
										<li><?php echo $menu_link( $child ); // phpcs:ignore WordPress.Security.EscapeOutput ?></li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
				<?php // En mobile el ícono de asesor del header no se muestra: el contacto va al pie del menú. ?>
				<p class="mobile-nav__cta"><?php lauke_primitive( 'button', array( 'label' => __( 'Contactar un asesor', 'lauke-tours' ), 'url' => $g['contact_url'], 'variant' => 'outline' ) ); ?></p>
			</div>
		</nav>
	<?php endif; ?>
</header>
