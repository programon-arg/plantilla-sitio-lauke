<?php
/**
 * Registro de CPTs y taxonomías. Si el tipo ya existe (p.ej. JetEngine sigue activo) NO se
 * re-registra: durante la convivencia manda el registro existente; al desactivar Jet toma este.
 */

defined( 'ABSPATH' ) || exit;

final class Programon_Content_Registry {

	public static function init(): void {
		// Prioridad alta: después de JetEngine (init 10) para detectar si ya registró.
		add_action( 'init', array( __CLASS__, 'register' ), 99 );
	}

	public static function register(): void {
		$config = Programon_Content_Config::get();

		foreach ( $config['post_types'] as $slug => $def ) {
			if ( ! empty( $def['register'] ) && ! post_type_exists( $slug ) ) {
				register_post_type( $slug, $def['register'] );
			}
		}
		foreach ( $config['taxonomies'] as $slug => $def ) {
			if ( ! empty( $def['register'] ) && ! taxonomy_exists( $slug ) ) {
				register_taxonomy( $slug, (array) ( $def['object_type'] ?? array() ), $def['register'] );
			}
		}
	}
}
