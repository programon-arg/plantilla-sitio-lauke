<?php
/**
 * Configuración del sitio (filtro `programon_content_config`), normalizada y cacheada.
 *
 * Forma:
 * array(
 *   'post_types' => array(
 *     'paquetes' => array(
 *       'register'     => array( ...args de register_post_type... ), // opcional
 *       'takeover_jet' => true,   // desactiva la caja de JetEngine para este tipo
 *       'box_title'    => 'Datos del paquete',
 *       'fields'       => array( array( 'name' => 'precio', 'label' => 'Precio', 'type' => 'text' ), ... ),
 *     ),
 *   ),
 *   'taxonomies' => array( 'slug' => array( 'object_type' => array(...), 'register' => array(...) ) ),
 *   'options_pages' => array( 'slug' => array( 'option' => '…', 'sections' => array(...) ) ), // ver class-options.php
 *   // Secciones editables de páginas puntuales (por slug): un recuadro por sección en "Editar página". También por el
 *   // filtro `programon_content_pages` (para registrarlas desde el theme).
 *   'pages' => array(
 *     'traslados-privados' => array(
 *       'sections' => array( array( 'title' => 'Portada', 'fields' => array( array( 'name' => '…', 'type' => 'text' ) ) ) ),
 *       'defaults' => callable( WP_Post ): array,  // opcional: nombre => valor actual (texto de fondo / foto actual)
 *       'notice'   => 'Texto de ayuda arriba del primer recuadro', // opcional
 *       'hide_editor' => true, // opcional: la plantilla no usa el contenido; la pantalla muestra solo las secciones
 *     ),
 *   ),
 * )
 */

defined( 'ABSPATH' ) || exit;

final class Programon_Content_Config {
	private static ?array $config = null;

	public static function get(): array {
		if ( null === self::$config ) {
			$config       = (array) apply_filters( 'programon_content_config', array() );
			self::$config = array(
				'post_types' => (array) ( $config['post_types'] ?? array() ),
				'taxonomies'    => (array) ( $config['taxonomies'] ?? array() ),
				'options_pages' => (array) ( $config['options_pages'] ?? array() ),
				'pages'         => (array) ( $config['pages'] ?? array() ),
			);
		}
		return self::$config;
	}

	public static function post_type( string $post_type ): ?array {
		return self::get()['post_types'][ $post_type ] ?? null;
	}

	/**
	 * Páginas con secciones editables. Filtro propio y perezoso (`programon_content_pages`): la configuración general se
	 * lee en plugins_loaded, antes que el theme; las páginas se piden recién en el admin o al guardar.
	 */
	public static function pages(): array {
		static $pages = null;
		if ( null === $pages && did_action( 'after_setup_theme' ) ) {
			$pages = (array) apply_filters( 'programon_content_pages', self::get()['pages'] );
		}
		return $pages ?? self::get()['pages'];
	}

	/** Secciones editables de una página (por slug), o null. */
	public static function page( ?WP_Post $post ): ?array {
		return $post && 'page' === $post->post_type ? ( self::pages()[ $post->post_name ] ?? null ) : null;
	}

	/** Todos los campos de las secciones de una página. */
	public static function page_fields( array $def ): array {
		$fields = array();
		foreach ( (array) ( $def['sections'] ?? array() ) as $section ) {
			$fields = array_merge( $fields, (array) ( $section['fields'] ?? array() ) );
		}
		return $fields;
	}

	/** Tipos de campo soportados. */
	public static function field_types(): array {
		return array( 'text', 'number', 'textarea', 'wysiwyg', 'select', 'checkboxes', 'gallery', 'media', 'posts', 'color', 'repeater' );
	}
}
