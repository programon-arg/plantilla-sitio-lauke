<?php
/**
 * Plugin Name: Checkout LaukeTours
 * Description: Personalización del checkout y funcionalidades adicionales.
 * Version: 1.0
 * Author: Renzo Viscio
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) {
    return;
}

define('CHECKOUT_LAUKETOURS_VERSION', '1.0');
define('CHECKOUT_LAUKETOURS_PLUGIN_FILE', __FILE__);
define('CHECKOUT_LAUKETOURS_PLUGIN_DIR', plugin_dir_path(__FILE__));

require_once CHECKOUT_LAUKETOURS_PLUGIN_DIR . 'includes/checkout-fields/class-checkout-fields.php';
require_once CHECKOUT_LAUKETOURS_PLUGIN_DIR . 'includes/admin/class-checkout-admin.php';
require_once CHECKOUT_LAUKETOURS_PLUGIN_DIR . 'includes/passengers/class-passengers-module.php';
require_once CHECKOUT_LAUKETOURS_PLUGIN_DIR . 'includes/passengers/class-passengers-post-payment.php';
require_once CHECKOUT_LAUKETOURS_PLUGIN_DIR . 'includes/emails/class-checkout-email-config.php';
require_once CHECKOUT_LAUKETOURS_PLUGIN_DIR . 'includes/emails/class-checkout-emails.php';
require_once CHECKOUT_LAUKETOURS_PLUGIN_DIR . 'includes/scripts/class-checkout-scripts.php';
require_once CHECKOUT_LAUKETOURS_PLUGIN_DIR . 'includes/texts/class-checkout-texts.php';
require_once CHECKOUT_LAUKETOURS_PLUGIN_DIR . 'includes/payment-texts/class-checkout-payment-gateway-texts.php';

final class Checkout_LaukeTours
{
    /**
     * Inicializa todos los módulos del plugin.
     *
     * @return void
     */
    public static function init()
    {
        Checkout_LaukeTours_Fields::init();
        Checkout_LaukeTours_Admin::init();
        Checkout_LaukeTours_Passengers::init();
        Checkout_LaukeTours_Emails::init();
        Checkout_LaukeTours_Scripts::init();
        Checkout_LaukeTours_Texts::init();
        Checkout_LaukeTours_Payment_Gateway_Texts::init();
    }
}

Checkout_LaukeTours::init();
