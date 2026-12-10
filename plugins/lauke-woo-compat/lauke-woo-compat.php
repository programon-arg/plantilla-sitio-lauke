<?php
/**
 * Plugin Name: Lauke Woo Compat
 * Description: Lógica de WooCommerce que vivía en el theme hello-elementor y no debe depender del theme: plantillas de emails al cliente con textos multi-idioma (TranslatePress). Ver README.
 * Version: 0.1.0
 * Requires Plugins: woocommerce
 * Author: Programon
 */

defined( 'ABSPATH' ) || exit;

/*
 * Mientras hello-elementor siga activo (producción), su functions.php y sus plantillas ya hacen esto:
 * no se duplica. Con cualquier otro theme (lauke-tours) toma el relevo este plugin.
 */
if ( 'hello-elementor' === get_template() ) {
	return;
}

/*
 * Emails "Pedido en espera" y "Procesando" (copias sin cambios de hello-elementor/woocommerce/emails/):
 * procesan los shortcodes [trp_language] del encabezado, saludo y contenido adicional configurados en
 * WooCommerce › Ajustes › Correos electrónicos. Sin esto los emails muestran los shortcodes en crudo.
 * Si el theme activo trae su propia copia, manda la del theme.
 */
add_filter( 'woocommerce_locate_template', static function ( $template, $template_name ) {
	$ours = __DIR__ . '/templates/' . $template_name;
	if ( in_array( $template_name, array( 'emails/customer-on-hold-order.php', 'emails/customer-processing-order.php' ), true )
		&& ! str_starts_with( wp_normalize_path( $template ), wp_normalize_path( get_stylesheet_directory() ) )
		&& file_exists( $ours ) ) {
		return $ours;
	}
	return $template;
}, 10, 2 );

/*
 * Orden del catálogo en el listado de productos (pedido de Kevin, 2026-11-18). El theme ordena "Recomendados" con
 * "Orden del menú" (menu_order): 1, 2, 3… primero; 0 = automático. Columna "Orden" (ordenable) y el mismo campo en la
 * edición rápida, para no entrar a cada tour.
 */
add_filter( 'manage_edit-product_columns', static function ( array $columns ): array {
	$out = array();
	foreach ( $columns as $key => $label ) {
		$out[ $key ] = $label;
		if ( 'name' === $key ) {
			$out['lauke_orden'] = __( 'Orden', 'lauke-woo-compat' );
		}
	}
	return $out + array( 'lauke_orden' => __( 'Orden', 'lauke-woo-compat' ) );
}, 20 );

add_action( 'manage_product_posts_custom_column', static function ( string $column, int $post_id ): void {
	if ( 'lauke_orden' !== $column ) {
		return;
	}
	$order = (int) get_post_field( 'menu_order', $post_id );
	printf( '<span class="lauke-orden" data-orden="%1$d">%2$s</span>', $order, $order ? esc_html( (string) $order ) : '<span aria-hidden="true">—</span><span class="screen-reader-text">' . esc_html__( 'Automático', 'lauke-woo-compat' ) . '</span>' );
}, 10, 2 );

add_filter( 'manage_edit-product_sortable_columns', static fn( array $columns ): array => $columns + array( 'lauke_orden' => 'menu_order' ) );

add_action( 'admin_head-edit.php', static function (): void {
	if ( 'product' === ( get_current_screen()->post_type ?? '' ) ) {
		echo '<style>.column-lauke_orden{width:4.5em;text-align:center}</style>';
	}
} );

add_action( 'quick_edit_custom_box', static function ( string $column, string $post_type ): void {
	if ( 'lauke_orden' !== $column || 'product' !== $post_type ) {
		return;
	}
	?>
	<fieldset class="inline-edit-col-left lauke-orden-quick">
		<div class="inline-edit-col">
			<label>
				<span class="title"><?php esc_html_e( 'Orden', 'lauke-woo-compat' ); ?></span>
				<span class="input-text-wrap"><input type="number" name="lauke_menu_order" min="0" step="1" value="" style="width:6em"></span>
			</label>
			<p class="description" style="clear:both;margin:4px 0 0"><?php esc_html_e( 'Posición en "Recomendados": 1 = primero. 0 = automático.', 'lauke-woo-compat' ); ?></p>
		</div>
	</fieldset>
	<?php
}, 10, 2 );

add_action( 'admin_footer-edit.php', static function (): void {
	if ( 'product' !== ( get_current_screen()->post_type ?? '' ) ) {
		return;
	}
	?>
	<script>
	jQuery( function ( $ ) {
		if ( typeof inlineEditPost === 'undefined' ) { return; }
		var edit = inlineEditPost.edit;
		inlineEditPost.edit = function ( id ) {
			edit.apply( this, arguments );
			var postId = typeof id === 'object' ? parseInt( this.getId( id ), 10 ) : id;
			var value = $( '#post-' + postId + ' .lauke-orden' ).data( 'orden' ) || 0;
			$( '#edit-' + postId + ' input[name="lauke_menu_order"]' ).val( value );
		};
	} );
	</script>
	<?php
} );

// Guardado desde la edición rápida (WordPress ya verificó el nonce de inline-save y el permiso de edición).
add_action( 'save_post_product', static function ( int $post_id ): void {
	if ( ! wp_doing_ajax() || ! isset( $_POST['lauke_menu_order'], $_POST['_inline_edit'] ) || ! current_user_can( 'edit_post', $post_id ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_inline_edit'] ) ), 'inlineeditnonce' ) ) {
		return;
	}
	$order = max( 0, (int) $_POST['lauke_menu_order'] );
	if ( (int) get_post_field( 'menu_order', $post_id ) !== $order ) {
		global $wpdb;
		$wpdb->update( $wpdb->posts, array( 'menu_order' => $order ), array( 'ID' => $post_id ) ); // sin wp_update_post: evita volver a disparar save_post
		clean_post_cache( $post_id );
		do_action( 'litespeed_purge_all' ); // el orden cambia /todos/ y las categorías
	}
} );
