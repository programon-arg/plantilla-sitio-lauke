<?php
/**
 * Convivencia con JetEngine: para los tipos con `takeover_jet`, la caja de Jet no se muestra
 * ni guarda (si no, Jet borraría al guardar los campos que no vienen en su formulario).
 * Sin `takeover_jet`, Jet sigue intacto.
 */

defined( 'ABSPATH' ) || exit;

final class Programon_Content_Compat_JetEngine {

	public static function init(): void {
		add_filter( 'cx_post_meta/args', array( __CLASS__, 'release_post_types' ) );
	}

	public static function release_post_types( array $args ): array {
		if ( empty( $args['page'] ) ) {
			return $args;
		}
		$pages = (array) $args['page'];
		$keep  = array_values( array_filter( $pages, static function ( $post_type ) {
			$def = Programon_Content_Config::post_type( (string) $post_type );
			return empty( $def['takeover_jet'] );
		} ) );
		if ( count( $keep ) !== count( $pages ) ) {
			// Tipo inexistente en vez de vacío: con 'page' vacío Cherry X usa 'post' por defecto.
			$args['page'] = $keep ?: array( '__programon_released__' );
		}
		return $args;
	}
}
