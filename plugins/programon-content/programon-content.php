<?php
/**
 * Plugin Name: Programon Content
 * Description: Motor genérico de modelo de contenido: registra CPTs/taxonomías y edita campos en el admin. La configuración de cada sitio llega por el filtro `programon_content_config` (ver README).
 * Version: 0.1.0
 * Requires PHP: 8.0
 * Author: Programon
 * Text Domain: programon-content
 */

defined( 'ABSPATH' ) || exit;

define( 'PROGRAMON_CONTENT_VERSION', '0.1.0' );
define( 'PROGRAMON_CONTENT_DIR', __DIR__ );
define( 'PROGRAMON_CONTENT_URL', plugin_dir_url( __FILE__ ) );

require __DIR__ . '/includes/formats.php';
require __DIR__ . '/includes/class-config.php';
require __DIR__ . '/includes/class-registry.php';
require __DIR__ . '/includes/class-fields.php';
require __DIR__ . '/includes/class-options.php';
require __DIR__ . '/includes/compat-jetengine.php';

add_action( 'plugins_loaded', static function () {
	Programon_Content_Registry::init();
	Programon_Content_Fields::init();
	Programon_Content_Options::init();
	Programon_Content_Compat_JetEngine::init();
}, 20 );
