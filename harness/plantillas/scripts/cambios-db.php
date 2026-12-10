<?php
/**
 * Cambios de base de datos del sitio (PLANTILLA). Idempotente: se puede correr varias veces sin duplicar nada.
 * Se corre en local, en staging y, al lanzar, en producción (con backup antes):
 *   wp eval-file migration-harness/scripts/cambios-db.php
 * Cada bloque lleva la fecha del pedido y deja un renglón en el log. Ejemplos tomados de Mendoza Tours.
 */
defined( 'ABSPATH' ) || exit;
$log = static function ( string $msg ): void {
	echo $msg, "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
};
global $wpdb;

// --- Ejemplo 1: página nueva con su plantilla del theme (registrada en lauke_migrated_pages) y título para Google.
$page = get_page_by_path( 'viajes-corporativos' );
if ( ! $page ) {
	$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Gestión de viajes corporativos', 'post_name' => 'viajes-corporativos' ) );
	update_post_meta( $id, '_yoast_wpseo_metadesc', 'Descripción para Google.' );
	$page = get_post( $id );
	$log( "Página creada (#{$id})" );
}

// --- Ejemplo 2: ítem en un menú del pie (ubicación del theme), al final, si no está.
$menu_id = (int) ( get_nav_menu_locations()['footer-2'] ?? 0 );
if ( $menu_id && $page ) {
	$items = wp_get_nav_menu_items( $menu_id ) ?: array();
	if ( ! array_filter( $items, static fn( $i ) => (int) $i->object_id === (int) $page->ID ) ) {
		wp_update_nav_menu_item( $menu_id, 0, array(
			'menu-item-title'     => 'Viajes corporativos',
			'menu-item-type'      => 'post_type',
			'menu-item-object'    => 'page',
			'menu-item-object-id' => $page->ID,
			'menu-item-status'    => 'publish',
			'menu-item-position'  => count( $items ) + 1,
		) );
		$log( 'Menú: ítem agregado' );
	}
}

// --- Ejemplo 3: opción de un plugin, solo si todavía tiene el valor viejo (no pisa ediciones del admin).
if ( 'no' === get_option( 'ywgc_enable_send_later' ) ) {
	update_option( 'ywgc_enable_send_later', 'yes' );
	$log( 'YITH Gift Cards: fecha de envío activada' );
}

// --- Ejemplo 4: traducción de TranslatePress para un texto que viene de la base (menús, títulos). Status 2 = manual.
$trp = array( 'Viajes corporativos' => array( 'en_us' => 'Corporate travel', 'pt_br' => 'Viagens corporativas' ) );
if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->prefix . 'trp_original_strings' ) ) ) {
	foreach ( $trp as $original => $by_lang ) {
		$oid = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}trp_original_strings WHERE original = %s", $original ) );
		if ( ! $oid ) {
			$wpdb->insert( $wpdb->prefix . 'trp_original_strings', array( 'original' => $original ) );
			$oid = (int) $wpdb->insert_id;
		}
		foreach ( $by_lang as $lang => $text ) {
			$table = $wpdb->prefix . 'trp_dictionary_es_es_' . $lang;
			$row   = $wpdb->get_row( $wpdb->prepare( "SELECT id, translated FROM {$table} WHERE original = %s", $original ) );
			if ( $row && $row->translated ) {
				continue;
			}
			$row
				? $wpdb->update( $table, array( 'translated' => $text, 'status' => 2 ), array( 'id' => $row->id ) )
				: $wpdb->insert( $table, array( 'original' => $original, 'translated' => $text, 'status' => 2, 'block_type' => 0, 'original_id' => $oid ) );
			$log( "TranslatePress {$lang}: {$original} → {$text}" );
		}
	}
}
