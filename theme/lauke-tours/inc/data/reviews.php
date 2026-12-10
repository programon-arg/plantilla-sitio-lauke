<?php
/**
 * Reseñas de quienes hicieron el tour (pedido del cliente, 2026-10-28).
 *
 * 1. En el pedido (admin), la caja "Enlaces para opinar" da un enlace por tour comprado; el equipo lo manda a mano.
 * 2. /opinar/?r=…: nombre, email (completados con el pedido), estrellas y opinión. El enlace va firmado (HMAC): no se
 *    puede inventar ni cambiar de tour, y sirve una sola vez por tour del pedido.
 * 3. Se guarda como reseña de WooCommerce del tour, pendiente ("Compra verificada"), y llega un aviso al email de
 *    reservas. Se aprueba o no desde Productos › Valoraciones; Woo calcula promedio y cantidad.
 * 4. La ficha del tour con reseñas aprobadas muestra esas y su promedio (en lugar de las generales y de Google).
 *
 * Sin respuestas públicas ni envío automático (decisión 2026-10-28). Se muestran reseñas de todos los idiomas.
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Woo: reseñas activas, pero solo por este circuito ---------- */

// Activa las reseñas de producto (pantalla Productos › Valoraciones, promedio y cantidad por tour) sin depender del ajuste.
add_filter( 'pre_option_woocommerce_enable_reviews', static fn() => 'yes' );
add_filter( 'pre_option_woocommerce_enable_review_rating', static fn() => 'yes' );
// El formulario nativo de comentarios queda cerrado en los tours: las reseñas entran solo con el enlace firmado.
add_filter( 'comments_open', static fn( $open, $post_id ) => 'product' === get_post_type( $post_id ) ? false : $open, 10, 2 );
// El aviso al equipo es el propio (lauke_review_notify): sin el de WordPress al "autor" del producto al aprobarla.
add_filter( 'notify_post_author', static fn( $notify, $comment_id ) => get_comment_meta( (int) $comment_id, 'lauke_review_item', true ) ? false : $notify, 10, 2 );
add_filter( 'notify_moderator', static fn( $notify, $comment_id ) => get_comment_meta( (int) $comment_id, 'lauke_review_item', true ) ? false : $notify, 10, 2 );

/* ---------- Ruta /opinar/ ---------- */

add_action( 'init', function () {
	add_rewrite_rule( '^opinar/?$', 'index.php?lauke_opinar=1', 'top' );
	if ( '1' !== get_option( 'lauke_review_rewrite' ) ) {
		flush_rewrite_rules( false );
		update_option( 'lauke_review_rewrite', '1' );
	}
} );
add_filter( 'query_vars', static fn( array $vars ): array => array_merge( $vars, array( 'lauke_opinar' ) ) );

function lauke_is_review_page(): bool {
	return '1' === (string) get_query_var( 'lauke_opinar' );
}

add_filter( 'template_include', static fn( string $t ): string => lauke_is_review_page() ? ( locate_template( 'opinar.php' ) ?: $t ) : $t, 1000 );
add_filter( 'wp_robots', static fn( array $r ): array => lauke_is_review_page() ? array( 'noindex' => true, 'nofollow' => true ) : $r );
add_filter( 'pre_get_document_title', static fn( $t ) => lauke_is_review_page() ? __( 'Contanos tu experiencia', 'lauke-tours' ) . ' | ' . get_bloginfo( 'name' ) : $t, 20 );
add_filter( 'wpseo_title', static fn( $t ) => lauke_is_review_page() ? __( 'Contanos tu experiencia', 'lauke-tours' ) . ' | ' . get_bloginfo( 'name' ) : $t );
add_filter( 'body_class', static fn( array $c ): array => lauke_is_review_page() ? array_merge( $c, array( 'review-page' ) ) : $c );

/* ---------- Enlace firmado: pedido + línea del pedido ---------- */

function lauke_review_token( int $order_id, int $item_id ): string {
	$payload = rtrim( strtr( base64_encode( $order_id . '|' . $item_id ), '+/', '-_' ), '=' );
	return $payload . '.' . substr( hash_hmac( 'sha256', 'lauke-review|' . $payload, wp_salt( 'auth' ) ), 0, 24 );
}

function lauke_review_url( int $order_id, int $item_id ): string {
	return add_query_arg( 'r', lauke_review_token( $order_id, $item_id ), home_url( '/opinar/' ) );
}

/**
 * Pedido, línea y tour de un enlace válido, o null.
 *
 * @return array{order:WC_Order,item:WC_Order_Item_Product,product_id:int}|null
 */
function lauke_review_read( string $token ): ?array {
	$parts = explode( '.', $token );
	if ( 2 !== count( $parts ) || ! hash_equals( substr( hash_hmac( 'sha256', 'lauke-review|' . $parts[0], wp_salt( 'auth' ) ), 0, 24 ), $parts[1] ) ) {
		return null;
	}
	$ids = explode( '|', (string) base64_decode( strtr( $parts[0], '-_', '+/' ) ) );
	if ( 2 !== count( $ids ) ) {
		return null;
	}
	$order = wc_get_order( (int) $ids[0] );
	$item  = $order ? $order->get_item( (int) $ids[1] ) : null;
	if ( ! $item instanceof WC_Order_Item_Product || ! $item->get_product_id() ) {
		return null;
	}
	return array( 'order' => $order, 'item' => $item, 'product_id' => (int) $item->get_product_id() );
}

/** Reseña ya enviada con ese enlace (cualquier estado menos papelera), o null. */
function lauke_review_existing( int $order_id, int $item_id ): ?WP_Comment {
	$found = get_comments( array(
		'type'       => 'review',
		'status'     => 'all',
		'number'     => 1,
		'meta_key'   => 'lauke_review_item', // phpcs:ignore WordPress.DB.SlowDBQuery
		'meta_value' => $order_id . ':' . $item_id, // phpcs:ignore WordPress.DB.SlowDBQuery
	) );
	return $found ? $found[0] : null;
}

/* ---------- Envío del formulario (POST a la misma URL; con error se vuelve a mostrar con lo escrito) ---------- */

$GLOBALS['lauke_review_post'] = null;

add_action( 'template_redirect', function () {
	if ( ! lauke_is_review_page() || 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- visitante sin sesión: lo autoriza el enlace firmado.
	$token = isset( $_GET['r'] ) ? sanitize_text_field( wp_unslash( $_GET['r'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$link  = lauke_review_read( $token );
	if ( ! $link || ! empty( $_POST['lc_website'] ) ) { // enlace inválido o campo trampa
		wp_safe_redirect( add_query_arg( 'r', rawurlencode( $token ), home_url( '/opinar/' ) ) );
		exit;
	}
	$values = array(
		'name'   => sanitize_text_field( wp_unslash( $_POST['nombre'] ?? '' ) ),
		'email'  => sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ),
		'rating' => (int) ( $_POST['estrellas'] ?? 0 ),
		'text'   => sanitize_textarea_field( wp_unslash( $_POST['opinion'] ?? '' ) ),
	);
	// phpcs:enable
	$errors = array();
	if ( '' === $values['name'] ) {
		$errors['nombre'] = __( 'Escribí tu nombre.', 'lauke-tours' );
	}
	if ( ! is_email( $values['email'] ) ) {
		$errors['email'] = __( 'Revisá el email.', 'lauke-tours' );
	}
	if ( $values['rating'] < 1 || $values['rating'] > 5 ) {
		$errors['estrellas'] = __( 'Elegí de 1 a 5 estrellas.', 'lauke-tours' );
	}
	if ( mb_strlen( $values['text'] ) < 10 ) {
		$errors['opinion'] = __( 'Contanos un poco más (al menos 10 caracteres).', 'lauke-tours' );
	}
	$values['text'] = mb_substr( $values['text'], 0, 3000 );

	$order_id = $link['order']->get_id();
	$item_id  = $link['item']->get_id();
	if ( ! $errors && ! lauke_review_existing( $order_id, $item_id ) ) {
		$comment_id = wp_insert_comment( array(
			'comment_post_ID'      => $link['product_id'],
			'comment_author'       => $values['name'],
			'comment_author_email' => $values['email'],
			'comment_content'      => $values['text'],
			'comment_type'         => 'review',
			'comment_approved'     => 0,
			'comment_author_IP'    => '',
			'comment_agent'        => '',
			'comment_meta'         => array(
				'rating'            => $values['rating'],
				'verified'          => 1,
				'lauke_review_item' => $order_id . ':' . $item_id,
				'lauke_review_lang' => substr( determine_locale(), 0, 2 ),
			),
		) );
		if ( $comment_id ) {
			lauke_review_notify( (int) $comment_id, $link );
		}
	}
	if ( ! $errors ) {
		wp_safe_redirect( add_query_arg( array( 'r' => rawurlencode( $token ), 'enviada' => '1' ), home_url( '/opinar/' ) ) );
		exit;
	}
	$GLOBALS['lauke_review_post'] = array( 'values' => $values, 'errors' => $errors );
} );

/** Aviso al equipo (email de reservas de Ajustes del sitio): quién opinó, qué tour, estrellas y texto, y cómo aprobarla. */
function lauke_review_notify( int $comment_id, array $link ): void {
	$ajustes = (array) get_option( 'lauke_ajustes', array() );
	$to      = sanitize_email( (string) ( $ajustes['email_reservas'] ?? '' ) ) ?: get_option( 'admin_email' );
	$comment = get_comment( $comment_id );
	$rating  = (int) get_comment_meta( $comment_id, 'rating', true );
	$tour    = get_the_title( $link['product_id'] );
	$switched = switch_to_locale( get_option( 'WPLANG' ) ?: 'es_ES' ); // el aviso, en el idioma del sitio (aunque opinen desde /en/)
	/* translators: 1: nombre, 2: estrellas, 3: tour */
	$subject = sprintf( __( 'Nueva reseña: %1$s (%2$d★) en %3$s', 'lauke-tours' ), $comment->comment_author, $rating, $tour );
	$body    = implode( "\n\n", array(
		/* translators: 1: nombre, 2: email, 3: número de pedido */
		sprintf( __( '%1$s (%2$s), de la reserva #%3$s, dejó una reseña.', 'lauke-tours' ), $comment->comment_author, $comment->comment_author_email, $link['order']->get_order_number() ),
		/* translators: 1: tour, 2: estrellas */
		sprintf( __( 'Tour: %1$s · %2$d de 5 estrellas', 'lauke-tours' ), $tour, $rating ),
		$comment->comment_content,
		__( 'No se publica hasta que la aprueben. Para aprobarla:', 'lauke-tours' ) . "\n" . admin_url( 'comment.php?action=approve&c=' . $comment_id ),
		__( 'Todas las reseñas pendientes:', 'lauke-tours' ) . "\n" . admin_url( 'edit.php?post_type=product&page=product-reviews&comment_status=moderated' ),
	) );
	wp_mail( $to, $subject, $body );
	if ( $switched ) {
		restore_previous_locale();
	}
}

/* ---------- Datos de la página ---------- */

function lauke_get_review_view(): array {
	$token = isset( $_GET['r'] ) ? sanitize_text_field( wp_unslash( $_GET['r'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$link  = '' !== $token ? lauke_review_read( $token ) : null;
	$view  = array(
		'step'      => 'invalid',
		'action'    => add_query_arg( 'r', rawurlencode( $token ), home_url( '/opinar/' ) ),
		'tour'      => null,
		'values'    => array( 'name' => '', 'email' => '', 'rating' => 0, 'text' => '' ),
		'errors'    => array(),
		'whatsapp'  => lauke_whatsapp_url(),
		'tours_url' => home_url( '/todos/' ),
	);
	if ( ! $link ) {
		return $view;
	}
	$view['tour'] = function_exists( 'lauke_get_tour_card' ) ? lauke_get_tour_card( $link['product_id'] ) : null;
	$existing     = lauke_review_existing( $link['order']->get_id(), $link['item']->get_id() );
	if ( $existing || isset( $_GET['enviada'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$view['step'] = 'done';
		return $view;
	}
	$view['step']   = 'form';
	$view['values'] = array(
		'name'   => trim( $link['order']->get_billing_first_name() . ' ' . $link['order']->get_billing_last_name() ),
		'email'  => $link['order']->get_billing_email(),
		'rating' => 0,
		'text'   => '',
	);
	if ( $GLOBALS['lauke_review_post'] ) {
		$view['values'] = $GLOBALS['lauke_review_post']['values'];
		$view['errors'] = $GLOBALS['lauke_review_post']['errors'];
	}
	return $view;
}

/* ---------- Ficha del tour: reseñas propias aprobadas ---------- */

/**
 * Reseñas aprobadas del tour (todos los idiomas, más nuevas primero) y su promedio.
 *
 * @return array{average:float,count:int,items:array<int,array{name:string,text:string,rating:int,image_id:int,date:string}>}
 */
function lauke_get_tour_reviews( int $product_id ): array {
	$comments = get_comments( array(
		'post_id' => $product_id,
		'type'    => 'review',
		'status'  => 'approve',
		'orderby' => 'comment_date_gmt',
		'order'   => 'DESC',
	) );
	$items = array();
	foreach ( $comments as $c ) {
		$rating = (int) get_comment_meta( $c->comment_ID, 'rating', true );
		if ( $rating < 1 ) {
			continue;
		}
		$items[] = array(
			'name'     => $c->comment_author,
			'text'     => $c->comment_content,
			'rating'   => min( 5, $rating ),
			'image_id' => 0,
			'date'     => date_i18n( 'F Y', strtotime( $c->comment_date ) ),
		);
	}
	$count = count( $items );
	return array(
		'average' => $count ? round( array_sum( array_column( $items, 'rating' ) ) / $count, 1 ) : 0.0,
		'count'   => $count,
		'items'   => $items,
	);
}

/* ---------- Admin: enlaces en el pedido ---------- */

add_action( 'add_meta_boxes', function () {
	$screens = array( 'shop_order' );
	if ( function_exists( 'wc_get_page_screen_id' ) ) {
		$screens[] = wc_get_page_screen_id( 'shop-order' );
	}
	foreach ( array_unique( $screens ) as $screen ) {
		add_meta_box( 'lauke-review-links', __( 'Enlaces para opinar', 'lauke-tours' ), 'lauke_review_metabox', $screen, 'side', 'default' );
	}
} );

/** @param WP_Post|WC_Order $object */
function lauke_review_metabox( $object ): void {
	$order = $object instanceof WC_Order ? $object : wc_get_order( $object->ID );
	if ( ! $order ) {
		return;
	}
	echo '<p class="description">' . esc_html__( 'Un enlace por tour: copialo y mandáselo a quien hizo la reserva. Cada uno sirve para una sola opinión.', 'lauke-tours' ) . '</p>';
	foreach ( $order->get_items() as $item_id => $item ) {
		if ( ! $item instanceof WC_Order_Item_Product || ! $item->get_product_id() ) {
			continue;
		}
		$existing = lauke_review_existing( $order->get_id(), (int) $item_id );
		$field    = 'lauke-review-' . (int) $item_id;
		echo '<p style="margin:12px 0 4px"><strong>' . esc_html( $item->get_name() ) . '</strong></p>';
		if ( $existing ) {
			$state = '1' === $existing->comment_approved ? __( 'Opinó (publicada)', 'lauke-tours' ) : ( 'spam' === $existing->comment_approved ? __( 'Opinó (spam)', 'lauke-tours' ) : __( 'Opinó (pendiente de aprobación)', 'lauke-tours' ) );
			echo '<p style="margin:0">' . esc_html( $state ) . ' · <a href="' . esc_url( admin_url( 'comment.php?action=editcomment&c=' . $existing->comment_ID ) ) . '">' . esc_html__( 'Ver reseña', 'lauke-tours' ) . '</a></p>';
			continue;
		}
		printf(
			'<input type="text" id="%1$s" class="widefat" readonly value="%2$s" onfocus="this.select()"><button type="button" class="button" style="margin-top:4px" onclick="navigator.clipboard.writeText(document.getElementById(\'%1$s\').value);this.textContent=\'%3$s\'">%4$s</button>',
			esc_attr( $field ),
			esc_url( lauke_review_url( $order->get_id(), (int) $item_id ) ),
			esc_js( __( 'Copiado', 'lauke-tours' ) ),
			esc_html__( 'Copiar enlace', 'lauke-tours' )
		);
	}
}
