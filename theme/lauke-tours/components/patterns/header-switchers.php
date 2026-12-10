<?php
/**
 * Pattern: selector de idioma y moneda (Figma "Nav"). Desktop: "🇦🇷 ES ⌄" y "ARS ⌄"; mobile: un solo "ES · ARS ⌄".
 * $args: lauke_get_switchers(). Disclosure con <details> (funciona sin JS; nav.js cierra al hacer clic afuera y con
 * Escape). `data-no-translation`: TranslatePress no traduce los nombres de idiomas ni las monedas.
 */
defined( 'ABSPATH' ) || exit;
$langs = $args['languages'];
$curs  = $args['currencies'];
$lang  = $args['language'];
$cur   = $args['currency'];

$flag = static function ( string $code ): string {
	// Banderas simplificadas (imágenes decorativas; el idioma se nombra en texto).
	$svg = array(
		'ar' => '<rect width="21" height="15" fill="#74ACDF"/><rect y="5" width="21" height="5" fill="#fff"/><circle cx="10.5" cy="7.5" r="1.6" fill="#F6B40E"/>',
		'us' => '<rect width="21" height="15" fill="#fff"/><path d="M0 0h21v1.2H0zm0 2.3h21v1.2H0zm0 2.3h21v1.2H0zm0 2.3h21v1.2H0zm0 2.3h21v1.2H0zm0 2.3h21v1.2H0zm0 2.3h21V15H0z" fill="#B22234"/><rect width="9" height="8.1" fill="#3C3B6E"/>',
		'br' => '<rect width="21" height="15" fill="#009C3B"/><path d="M10.5 2 19 7.5 10.5 13 2 7.5z" fill="#FFDF00"/><circle cx="10.5" cy="7.5" r="2.9" fill="#002776"/>',
	);
	return isset( $svg[ $code ] ) ? '<svg class="switcher__flag" viewBox="0 0 21 15" aria-hidden="true" focusable="false">' . $svg[ $code ] . '</svg>' : '';
};
$lang_list = static function () use ( $langs, $flag ) {
	foreach ( $langs as $l ) {
		printf(
			'<li><a class="switcher__option" href="%1$s" hreflang="%2$s" lang="%2$s"%3$s>%4$s<span>%5$s</span></a></li>',
			esc_url( $l['url'] ),
			esc_attr( $l['hreflang'] ),
			$l['current'] ? ' aria-current="true"' : '',
			$flag( $l['flag'] ), // phpcs:ignore WordPress.Security.EscapeOutput -- SVG fijo
			esc_html( $l['name'] )
		);
	}
};
$cur_list = static function () use ( $curs ) {
	foreach ( $curs as $c ) {
		printf(
			'<li><a class="switcher__option" href="%1$s" rel="nofollow"%2$s><strong>%3$s</strong><span>%4$s</span></a></li>',
			esc_url( $c['url'] ),
			$c['current'] ? ' aria-current="true"' : '',
			esc_html( $c['code'] ),
			esc_html( $c['name'] )
		);
	}
};
?>
<div class="switchers" data-no-translation>
	<?php if ( $langs ) : ?>
		<details class="switcher switcher--lang" data-switcher>
			<summary class="switcher__toggle">
				<span class="sr-only"><?php esc_html_e( 'Idioma:', 'lauke-tours' ); ?> <?php echo esc_html( $lang['name'] ); ?>. <?php esc_html_e( 'Cambiar idioma', 'lauke-tours' ); ?></span>
				<span aria-hidden="true"><?php echo $flag( $lang['flag'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $lang['label'] ); ?></span>
				<?php echo lauke_icon( 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</summary>
			<ul class="switcher__menu"><?php $lang_list(); ?></ul>
		</details>
	<?php endif; ?>
	<?php if ( $curs ) : ?>
		<details class="switcher switcher--currency" data-switcher>
			<summary class="switcher__toggle">
				<span class="sr-only"><?php esc_html_e( 'Moneda:', 'lauke-tours' ); ?> <?php echo esc_html( $cur['name'] ); ?>. <?php esc_html_e( 'Cambiar moneda', 'lauke-tours' ); ?></span>
				<span aria-hidden="true"><?php echo esc_html( $cur['code'] ); ?></span>
				<?php echo lauke_icon( 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</summary>
			<ul class="switcher__menu"><?php $cur_list(); ?></ul>
		</details>
	<?php endif; ?>
	<details class="switcher switcher--combined" data-switcher>
		<summary class="switcher__toggle">
			<span class="sr-only"><?php esc_html_e( 'Idioma y moneda:', 'lauke-tours' ); ?> <?php echo esc_html( trim( ( $lang['name'] ?? '' ) . ', ' . ( $cur['code'] ?? '' ), ', ' ) ); ?>. <?php esc_html_e( 'Cambiar', 'lauke-tours' ); ?></span>
			<span aria-hidden="true"><?php echo esc_html( implode( ' · ', array_filter( array( $lang['label'] ?? '', $cur['code'] ?? '' ) ) ) ); ?></span>
			<?php echo lauke_icon( 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</summary>
		<div class="switcher__menu switcher__panel">
			<?php if ( $langs ) : ?><p class="switcher__group"><?php esc_html_e( 'Idioma', 'lauke-tours' ); ?></p><ul><?php $lang_list(); ?></ul><?php endif; ?>
			<?php if ( $curs ) : ?><p class="switcher__group"><?php esc_html_e( 'Moneda', 'lauke-tours' ); ?></p><ul><?php $cur_list(); ?></ul><?php endif; ?>
		</div>
	</details>
	<?php if ( $curs && $cur ) : ?>
		<?php
		// Aviso de moneda al cambiar de idioma (pedido del cliente, revisión #1, H3): nav.js lo muestra en la página que
		// sigue a elegir un idioma. El texto se copia al <p role="status"> recién al mostrarlo, para que se anuncie.
		/* translators: %s: moneda, ej. "Peso argentino (ARS)" */
		$notice = sprintf( __( 'Estás viendo los precios en %s.', 'lauke-tours' ), $cur['name'] . ' (' . $cur['code'] . ')' );
		?>
		<div class="currency-notice" data-currency-notice data-text="<?php echo esc_attr( $notice ); ?>" hidden>
			<p class="currency-notice__text" role="status"></p>
			<div class="currency-notice__actions">
				<button type="button" class="text-link" data-currency-notice-change><?php esc_html_e( 'Cambiar moneda', 'lauke-tours' ); ?></button>
				<button type="button" class="icon-button currency-notice__close" data-currency-notice-close><?php echo lauke_icon( 'close', __( 'Cerrar aviso', 'lauke-tours' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			</div>
		</div>
	<?php endif; ?>
</div>
