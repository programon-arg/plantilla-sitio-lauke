<?php
/**
 * Adaptadores del chrome global: header (topbar + nav) y footer.
 * Los patterns site-header / site-footer reciben estos arrays; no leen menús ni opciones.
 *
 * Referencia visual: Figma › Nav (66:15206) y footer del Home (62:5275) — PNG en
 * migration-harness/design/figma/{nav,home,mobile-home}.png.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ítems de un menú por ubicación, normalizados a árbol de 2 niveles.
 * Quita el HTML de los títulos (los menús "+ Iconos" actuales traen <i class="fa-…">).
 *
 * @return array<int, array{title:string,url:string,current:bool,target:string,children:array}>
 */
function lauke_get_menu_tree( string $location ): array {
	$locations = get_nav_menu_locations();
	if ( empty( $locations[ $location ] ) ) {
		return array();
	}
	$items = wp_get_nav_menu_items( $locations[ $location ] );
	if ( ! $items ) {
		return array();
	}
	_wp_menu_item_classes_by_context( $items ); // marca current-menu-item / ancestros.

	$by_id = array();
	foreach ( $items as $item ) {
		$by_id[ $item->ID ] = array(
			'title'    => trim( wp_strip_all_tags( $item->title ) ),
			'url'      => (string) $item->url,
			'current'  => (bool) array_intersect( array( 'current-menu-item', 'current-menu-ancestor', 'current-menu-parent' ), (array) $item->classes ),
			'target'   => (string) $item->target,
			'parent'   => (int) $item->menu_item_parent,
			'children' => array(),
		);
	}
	$tree = array();
	foreach ( $by_id as $id => &$node ) {
		if ( $node['parent'] && isset( $by_id[ $node['parent'] ] ) ) {
			$by_id[ $node['parent'] ]['children'][] = &$node;
		} else {
			$tree[] = &$node;
		}
	}
	unset( $node );
	return $tree;
}

/**
 * Medios de pago aceptados (pie y popup de la ficha; revisión del cliente #1, H14 y T3): tarjetas de Fiserv, Mercado
 * Pago, PayPal, Pix y billeteras. Logos en assets/img/payments (recortados de la imagen que usaba el sitio, más MP y
 * PayPal; WebP a 64px de alto, 2× lo que se muestra). Agregar o sacar un medio: esta lista.
 * @return array<int, array{title:string, items:array<int, array{label:string, src:string}>}>
 */
function lauke_payment_methods(): array {
	$img   = static fn( string $file ): string => LAUKE_THEME_URI . '/assets/img/payments/' . $file;
	// Ancho y alto reales del archivo: el navegador reserva el lugar antes de cargar (sin saltos; revisión SEO 2026-11-03).
	$size  = static function ( string $file ): array {
		$path = LAUKE_THEME_DIR . '/assets/img/payments/' . $file;
		if ( str_ends_with( $file, '.svg' ) ) {
			preg_match( '/viewBox="[\d.\s-]*?([\d.]+)\s+([\d.]+)"/', (string) file_get_contents( $path, false, null, 0, 2048 ), $m ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			return $m ? array( (int) round( (float) $m[1] ), (int) round( (float) $m[2] ) ) : array( 0, 0 );
		}
		$info = @getimagesize( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return $info ? array( $info[0], $info[1] ) : array( 0, 0 );
	};
	$group = static fn( string $title, array $items ): array => array(
		'title' => $title,
		'items' => array_map( static fn( $label, $file ) => array( 'label' => $label, 'src' => $img( $file ), 'size' => $size( $file ) ), array_keys( $items ), $items ),
	);
	return array(
		$group( __( 'Tarjetas de crédito y débito', 'lauke-tours' ), array(
			'Visa'             => 'visa.webp',
			'Mastercard'       => 'mastercard.webp',
			'Maestro'          => 'maestro.webp',
			'American Express' => 'amex.webp',
			'Cabal'            => 'cabal.webp',
			'Discover'         => 'discover.webp',
			'Diners Club'      => 'diners.webp',
			'UnionPay'         => 'unionpay.webp',
		) ),
		$group( __( 'Billeteras y otros medios', 'lauke-tours' ), array(
			'Mercado Pago'  => 'mercado-pago.svg',
			'PayPal'        => 'paypal.svg',
			'MODO'          => 'modo.webp',
			'Cuenta DNI'    => 'cuentadni.webp',
			'Google Pay'    => 'googlepay.webp',
			'Apple Pay'     => 'applepay.webp',
			'Google Wallet' => 'googlewallet.webp',
			'Pix'           => 'pix.webp',
		) ),
	);
}

/**
 * Datos para transferencia bancaria (Ajustes del sitio › Medios de pago), un renglón por línea. Por defecto, los de la
 * página anterior. Los usan la página de medios de pago y el popup de la ficha.
 */
function lauke_bank_transfer_lines(): array {
	$ajustes = (array) get_option( 'lauke_ajustes', array() );
	return array_values( array_filter( array_map( 'trim', preg_split( '/\R/', (string) ( $ajustes['transferencia_datos'] ?? "BBVA Cuenta Corriente en Pesos 237-035286/0\nCBU 0170237020000003528606\nCUIT 30-71637811-6" ) ) ) ) );
}

/** Nombre del menú asignado a una ubicación (título de columna en el footer). */
function lauke_get_menu_name( string $location ): string {
	$locations = get_nav_menu_locations();
	$menu      = empty( $locations[ $location ] ) ? null : wp_get_nav_menu_object( $locations[ $location ] );
	return $menu ? $menu->name : '';
}

function lauke_get_header_data(): array {
	$g = lauke_get_globals();
	return array(
		'globals'    => $g,
		// ⚠ A DEFINIR (handoff §11.10): integración del clima. Sin fuente → no se muestra.
		// Forma esperada: array( 'label' => 'Mendoza · 18° · Parcialmente nublado' ).
		'weather'    => apply_filters( 'lauke_header_weather', null ),
		'nav'        => lauke_get_menu_tree( 'primary' ),
		'nav_mobile' => lauke_get_menu_tree( has_nav_menu( 'mobile' ) ? 'mobile' : 'primary' ),
		'cart_count' => lauke_get_cart_count(),
		// Marca blanca (plugin lauke-hoteles): con hotel activo, header.php usa site-header-hotel.
		'hotel'      => lauke_get_hotel_brand(),
		'focused'    => lauke_is_focused_checkout(),
		// Idioma (TranslatePress) y moneda (YITH Multi Currency): inc/data/switchers.php.
		'switchers'  => lauke_get_switchers(),
	);
}

function lauke_get_footer_data(): array {
	$g = lauke_get_globals();

	$columns = array();
	foreach ( array( 'footer-1', 'footer-2', 'footer-3' ) as $loc ) {
		$items = lauke_get_menu_tree( $loc );
		if ( $items ) {
			$columns[] = array( 'title' => lauke_get_menu_name( $loc ), 'items' => $items );
		}
	}

	$regret_body = "Solicito la revocación de la aceptación del producto comprado o del servicio contratado, en los términos de los Artículos 34 de la Ley N° 24.240 y 1.110 del Código Civil y Comercial de la Nación.\n\nSolicitamos brinde información de su compra para realizar la revocación.\n\nNumero de Orden:\nDatos Cliente (Nombre y Apellido):\nDNI:\nForma de Pago:\n";

	return apply_filters( 'lauke_footer_data', array(
		'globals'  => $g,
		// Campo vacío en "Ajustes del sitio" → no se muestra.
		'contacts' => array_values( array_filter( array(
			array( 'icon' => 'mail', 'label' => $g['email_bookings'], 'url' => 'mailto:' . $g['email_bookings'] ),
			array( 'icon' => 'mail', 'label' => $g['email_admin'], 'url' => 'mailto:' . $g['email_admin'] ),
			array( 'icon' => 'pin', 'label' => $g['location'], 'url' => $g['location_url'], 'external' => '' !== $g['location_url'] ),
			array( 'icon' => 'phone', 'label' => $g['whatsapp']['display'], 'url' => $g['whatsapp']['number'] ? 'tel:+' . $g['whatsapp']['number'] : '' ),
		), static fn( $c ) => '' !== $c['label'] ) ),
		'columns'  => $columns,
		'payments' => array(
			'title'       => __( 'Medios de pago', 'lauke-tours' ),
			// Logos sueltos en fichas, como Figma y el ejemplo de Viator del cliente (revisión #1, H14). Antes: imagen compuesta.
			'groups'      => lauke_payment_methods(),
			'all_url'     => home_url( '/medios-de-pago/' ),
			// Sin email de reservas cargado → página de contacto (el botón es obligatorio, no se oculta).
			'regret_url'  => $g['email_bookings'] ? 'mailto:' . $g['email_bookings'] . '?subject=' . rawurlencode( 'Revocación de Compra' ) . '&body=' . rawurlencode( $regret_body ) : $g['contact_url'],
		),
		// Sellos (asociaciones, cámaras): site-config.php › pie_sellos.
		'badges'   => array_values( array_filter( (array) lauke_site( 'pie_sellos', array() ), static fn( $b ) => ! empty( $b['image_id'] ) && wp_attachment_is_image( (int) $b['image_id'] ) ) ),
		// Chips de sitios/destinos hermanos: ubicación de menú 'footer-sites'.
		'sites'    => lauke_get_menu_tree( 'footer-sites' ),
		'social'   => array_filter( array(
			'instagram' => array( 'label' => 'Instagram', 'url' => $g['social']['instagram'] ?? '' ),
			'facebook'  => array( 'label' => 'Facebook', 'url' => $g['social']['facebook'] ?? '' ),
		), static fn( $s ) => '' !== $s['url'] ),
		'legal'    => '' !== $g['evt_legajo'] ? sprintf( /* translators: %s número de legajo */ __( 'EVT Legajo N° %s', 'lauke-tours' ), $g['evt_legajo'] ) : '',
	) );
}
