<?php
/**
 * Emails del flujo de viajeros post-pago (ver CAMBIOS.md). Aparecen en WooCommerce › Ajustes › Correos
 * electrónicos, donde se pueden editar asunto, encabezado y activar/desactivar.
 */

if (!defined('ABSPATH')) {
    exit;
}

abstract class Checkout_LaukeTours_Email_Passengers_Base extends WC_Email
{
    public function __construct()
    {
        $this->template_base = CHECKOUT_LAUKETOURS_PLUGIN_DIR . 'templates/';
        $this->placeholders  = array('{order_number}' => '', '{order_date}' => '');
        parent::__construct();
    }

    public function trigger($order_id)
    {
        $this->setup_locale();
        $order = wc_get_order($order_id);
        if ($order) {
            $this->object                         = $order;
            $this->placeholders['{order_number}'] = $order->get_order_number();
            $this->placeholders['{order_date}']   = wc_format_datetime($order->get_date_created());
            if ($this->customer_email) {
                $this->recipient = $order->get_billing_email();
            }
        }
        if ($this->is_enabled() && $this->get_recipient()) {
            $this->send($this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments());
        }
        $this->restore_locale();
    }

    /** Asunto y encabezado admiten shortcodes de TranslatePress ([trp_language]), como los emails del plugin. */
    public function get_subject()
    {
        return do_shortcode(parent::get_subject());
    }

    public function get_heading()
    {
        return do_shortcode(parent::get_heading());
    }

    protected function template_args($plain_text)
    {
        return array(
            'order'              => $this->object,
            'email_heading'      => $this->get_heading(),
            'additional_content' => do_shortcode($this->get_additional_content()),
            'sent_to_admin'      => !$this->customer_email,
            'plain_text'         => $plain_text,
            'email'              => $this,
            'completion_url'     => $this->object ? Checkout_LaukeTours_Passengers_Post_Payment::completion_url($this->object) : '',
        );
    }

    public function get_content_html()
    {
        return wc_get_template_html($this->template_html, $this->template_args(false), '', $this->template_base);
    }

    public function get_content_plain()
    {
        return wc_get_template_html($this->template_plain, $this->template_args(true), '', $this->template_base);
    }
}

class Checkout_LaukeTours_Email_Passengers_Reminder extends Checkout_LaukeTours_Email_Passengers_Base
{
    public function __construct()
    {
        $this->id             = 'customer_passengers_reminder';
        $this->customer_email = true;
        $this->title          = __('Recordatorio: datos de los viajeros', 'checkout-lauketours');
        $this->description    = __('Se envía a las 8 h de la reserva y, si siguen faltando, el día anterior al tour, cuando el cliente no completó los datos de los viajeros.', 'checkout-lauketours');
        $this->template_html  = 'emails/customer-passengers-reminder.php';
        $this->template_plain = 'emails/plain/customer-passengers-reminder.php';
        parent::__construct();
    }

    public function get_default_subject()
    {
        return __('Te falta un paso para tu reserva #{order_number}', 'checkout-lauketours');
    }

    public function get_default_heading()
    {
        return __('Completá los datos de los viajeros', 'checkout-lauketours');
    }
}

class Checkout_LaukeTours_Email_Passengers_Completed extends Checkout_LaukeTours_Email_Passengers_Base
{
    public function __construct()
    {
        $this->id             = 'customer_passengers_completed';
        $this->customer_email = true;
        $this->title          = __('Viajeros confirmados', 'checkout-lauketours');
        $this->description    = __('Se envía al cliente cuando completa los datos de los viajeros, con el resumen de la reserva.', 'checkout-lauketours');
        $this->template_html  = 'emails/customer-passengers-completed.php';
        $this->template_plain = 'emails/plain/customer-passengers-completed.php';
        parent::__construct();
    }

    public function get_default_subject()
    {
        return __('Recibimos los datos de los viajeros — reserva #{order_number}', 'checkout-lauketours');
    }

    public function get_default_heading()
    {
        return __('¡Viajeros confirmados!', 'checkout-lauketours');
    }
}

class Checkout_LaukeTours_Email_Admin_Passengers_Completed extends Checkout_LaukeTours_Email_Passengers_Base
{
    public function __construct()
    {
        $this->id             = 'admin_passengers_completed';
        $this->customer_email = false;
        $this->title          = __('Viajeros completados (aviso al equipo)', 'checkout-lauketours');
        $this->description    = __('Avisa al equipo cuando un cliente completa los datos de los viajeros.', 'checkout-lauketours');
        $this->template_html  = 'emails/admin-passengers-completed.php';
        $this->template_plain = 'emails/plain/admin-passengers-completed.php';
        parent::__construct();
        // Por defecto, los mismos destinatarios que "Nuevo pedido".
        $new_order       = get_option('woocommerce_new_order_settings', array());
        $this->recipient = $this->get_option('recipient', $new_order['recipient'] ?? get_option('admin_email'));
    }

    public function get_default_subject()
    {
        return __('[{site_title}] Viajeros completados — pedido #{order_number}', 'checkout-lauketours');
    }

    public function get_default_heading()
    {
        return __('Viajeros completados', 'checkout-lauketours');
    }

    public function init_form_fields()
    {
        parent::init_form_fields();
        $this->form_fields = array_merge(
            array(
                'recipient' => array(
                    'title'       => __('Destinatarios', 'checkout-lauketours'),
                    'type'        => 'text',
                    'description' => __('Separados por coma. Por defecto, los de "Nuevo pedido".', 'checkout-lauketours'),
                    'default'     => '',
                ),
            ),
            $this->form_fields
        );
    }
}
