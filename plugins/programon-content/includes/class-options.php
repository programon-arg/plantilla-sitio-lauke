<?php
/**
 * Páginas de opciones (p.ej. "Ajustes del sitio": teléfono, mails, redes). Mismos tipos de campo y
 * misma garantía de "guardar sin cambios = sin cambios" que las cajas de posts y términos.
 *
 * Config: `options_pages[slug] = array(
 *   'option'     => 'mi_sitio_ajustes',          // un único registro en wp_options (array clave => valor)
 *   'page_title' => 'Ajustes del sitio',
 *   'menu_title' => 'Ajustes del sitio',        // opcional
 *   'capability' => 'manage_options',           // opcional
 *   'parent'     => '',                         // '' = menú propio; o p.ej. 'options-general.php'
 *   'icon'       => 'dashicons-admin-site-alt3', 'position' => 80,
 *   'sections'   => array( array( 'title' => 'Contacto', 'description' => '', 'fields' => array( ... ) ) ),
 * )`
 *
 * Los `default` de los campos se guardan como valor inicial la primera vez (si la opción no existe, o
 * si el campo es nuevo), así el sitio los lee de la base aunque nadie haya entrado a la página. Vaciar
 * un campo lo deja vacío.
 */

defined( 'ABSPATH' ) || exit;

final class Programon_Content_Options {

	private static array $hooks = array();

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'seed' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
	}

	private static function pages(): array {
		return Programon_Content_Config::get()['options_pages'];
	}

	private static function fields( array $page ): array {
		$fields = array();
		foreach ( (array) ( $page['sections'] ?? array() ) as $section ) {
			$fields = array_merge( $fields, (array) ( $section['fields'] ?? array() ) );
		}
		return $fields;
	}

	/**
	 * Valores iniciales: si la opción no existe, o para campos agregados después (clave ausente). Un campo
	 * vaciado en el admin se guarda como '' y no vuelve a tomar el valor inicial.
	 */
	public static function seed(): void {
		foreach ( self::pages() as $page ) {
			if ( empty( $page['option'] ) ) {
				continue;
			}
			$defaults = array();
			foreach ( self::fields( $page ) as $f ) {
				if ( isset( $f['default'] ) ) {
					$defaults[ $f['name'] ] = $f['default'];
				}
			}
			$current = get_option( $page['option'] );
			if ( false === $current ) {
				add_option( $page['option'], $defaults );
			} elseif ( is_array( $current ) && array_diff_key( $defaults, $current ) ) {
				update_option( $page['option'], $current + $defaults );
			}
		}
	}

	public static function menu(): void {
		foreach ( self::pages() as $slug => $page ) {
			$title = $page['page_title'] ?? $slug;
			$args  = array( $title, $page['menu_title'] ?? $title, $page['capability'] ?? 'manage_options', $slug, static fn() => self::render( $slug ) );
			$hook  = empty( $page['parent'] )
				? add_menu_page( ...array_merge( $args, array( $page['icon'] ?? 'dashicons-admin-generic', $page['position'] ?? null ) ) )
				: add_submenu_page( $page['parent'], ...$args );
			if ( $hook ) {
				self::$hooks[ $hook ] = $slug;
				add_action( 'load-' . $hook, static fn() => self::save( $slug ) );
			}
		}
	}

	public static function is_options_screen( string $hook ): bool {
		return isset( self::$hooks[ $hook ] );
	}

	public static function render( string $slug ): void {
		$page   = self::pages()[ $slug ];
		$values = (array) get_option( $page['option'], array() );
		echo '<div class="wrap programon-options">';
		printf( '<h1>%s</h1>', esc_html( $page['page_title'] ?? $slug ) );
		if ( isset( $_GET['programon-saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- solo muestra un aviso.
			printf( '<div class="notice notice-success is-dismissible"><p>%s</p></div>', esc_html__( 'Cambios guardados.', 'programon-content' ) );
		}
		echo '<form method="post" action="">';
		wp_nonce_field( 'programon_options_' . $slug, Programon_Content_Fields::NONCE );
		foreach ( (array) ( $page['sections'] ?? array() ) as $section ) {
			echo '<div class="pc-options-section">';
			printf( '<h2>%s</h2>', esc_html( $section['title'] ?? '' ) );
			if ( ! empty( $section['description'] ) ) {
				printf( '<p class="description">%s</p>', esc_html( $section['description'] ) );
			}
			echo '<div class="pc-fields">';
			foreach ( (array) ( $section['fields'] ?? array() ) as $f ) {
				Programon_Content_Fields::render_field( $f, $values[ $f['name'] ] ?? '' );
			}
			echo '</div></div>';
		}
		submit_button( __( 'Guardar cambios', 'programon-content' ) );
		echo '</form></div>';
	}

	public static function save( string $slug ): void {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! isset( $_POST[ Programon_Content_Fields::NONCE ] ) ) {
			return;
		}
		$page = self::pages()[ $slug ];
		check_admin_referer( 'programon_options_' . $slug, Programon_Content_Fields::NONCE );
		if ( ! current_user_can( $page['capability'] ?? 'manage_options' ) ) {
			wp_die( esc_html__( 'No tenés permiso para cambiar estos ajustes.', 'programon-content' ), 403 );
		}

		$values = (array) get_option( $page['option'], array() );
		Programon_Content_Fields::save_fields(
			self::fields( $page ),
			static fn( $key ) => $values[ $key ] ?? '',
			static function ( $key, $value ) use ( &$values ) {
				$values[ $key ] = $value;
			},
			static function ( $key ) use ( &$values ) {
				$values[ $key ] = ''; // vacío explícito: no vuelve el valor inicial
			}
		);
		update_option( $page['option'], $values ); // no escribe si no hubo cambios

		wp_safe_redirect( add_query_arg( 'programon-saved', '1', menu_page_url( $slug, false ) ) );
		exit;
	}
}
