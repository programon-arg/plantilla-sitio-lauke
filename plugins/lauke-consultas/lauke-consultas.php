<?php
/**
 * Plugin Name: Lauke Consultas
 * Description: Formularios de consulta del sitio (Contacto y alojamiento): validación, antispam, email al equipo y registro en el admin. Reemplaza al formulario de Elementor de /contacto/. El theme dibuja los formularios; este plugin define campos y procesa envíos.
 * Version: 1.0.0
 * Author: Programon
 * Requires PHP: 7.4
 * Text Domain: lauke-consultas
 */

defined( 'ABSPATH' ) || exit;

require __DIR__ . '/includes/class-forms.php';
require __DIR__ . '/includes/class-submissions.php';

add_action( 'init', static fn() => load_plugin_textdomain( 'lauke-consultas', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' ), 0 );
add_action( 'init', array( 'Lauke_Consultas_Submissions', 'register' ) );
add_action( 'admin_post_nopriv_' . Lauke_Consultas_Forms::ACTION, array( 'Lauke_Consultas_Forms', 'handle' ) );
add_action( 'admin_post_' . Lauke_Consultas_Forms::ACTION, array( 'Lauke_Consultas_Forms', 'handle' ) );

/**
 * API para el theme: formulario listo para dibujar (campos con valor y error, estado de envío).
 * @return array|null null si el formulario no existe.
 */
function lauke_consultas_form( string $id, array $context = array() ): ?array {
	return Lauke_Consultas_Forms::view( $id, $context );
}
