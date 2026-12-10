<?php

if (!defined('ABSPATH')) {
    exit;
}

class Checkout_LaukeTours_Emails
{
    /** @var bool */
    private static $header_replacement_active = false;

    /** @var WC_Order|null */
    private static $header_replacement_order = null;

    /**
     * Inicializa los hooks relacionados con emails.
     *
     * @return void
     */
    public static function init()
    {
        add_action('woocommerce_email_header', [__CLASS__, 'begin_email_header_buffer'], 9, 2);
        add_action('woocommerce_email_header', [__CLASS__, 'finish_email_header_buffer'], 11, 2);
        add_filter('pre_option_woocommerce_email_header_image', [__CLASS__, 'filter_wc_email_header_image_option']);

        // Solo hooks dentro del cuerpo del mail (evita romper tablas de header/footer de WooCommerce).
        add_action('woocommerce_email_before_order_table', [__CLASS__, 'render_email_blocks_before_order_table'], 5, 4);
        add_action('woocommerce_email_after_order_table', [__CLASS__, 'render_email_blocks_separator'], 5, 4);
        add_action('woocommerce_email_after_order_table', [__CLASS__, 'add_custom_fields_to_emails'], 10, 4);
        add_filter('woocommerce_email_from_name', [__CLASS__, 'filter_email_from_name'], 10, 2);
        add_filter('woocommerce_email_styles', [__CLASS__, 'filter_email_styles'], 20, 2);
        // Shortcodes de TranslatePress en asuntos (p. ej. [trp_language language="es_ES"]...[/trp_language]).
        add_filter('woocommerce_email_subject_customer_processing_order', [__CLASS__, 'process_email_subject_shortcodes'], 20, 2);
        add_filter('woocommerce_email_subject_customer_on_hold_order', [__CLASS__, 'process_email_subject_shortcodes'], 20, 2);
        // Compra solo de gift cards: asunto propio y sin las instrucciones de "Pago a gestionar con agente" (hablan del tour).
        add_filter('woocommerce_email_subject_customer_processing_order', [__CLASS__, 'gift_card_subject'], 30, 2);
        add_filter('woocommerce_email_subject_customer_on_hold_order', [__CLASS__, 'gift_card_subject'], 30, 2);
        add_filter('woocommerce_email_subject_customer_completed_order', [__CLASS__, 'gift_card_subject'], 30, 2);
        add_action('woocommerce_email_before_order_table', [__CLASS__, 'skip_cod_instructions_for_gift_cards'], 1, 4);
        add_filter('woocommerce_email_subject_new_order', [__CLASS__, 'gift_card_admin_subject'], 30, 2);
        add_filter('woocommerce_email_get_option', [__CLASS__, 'gift_card_intro_without_name'], 10, 4);
    }

    private static function get_target_email_ids()
    {
        return array('customer_completed_order', 'customer_processing_order', 'customer_on_hold_order');
    }

    /**
     * @param WC_Email|null $email
     * @return bool
     */
    private static function is_target_customer_email($email)
    {
        return $email && isset($email->id) && in_array($email->id, self::get_target_email_ids(), true);
    }

    /**
     * @param WC_Email|null $email
     * @return bool
     */
    private static function is_html_customer_email($email)
    {
        if (!$email || !self::is_target_customer_email($email)) {
            return false;
        }
        if (method_exists($email, 'is_plain_text') && $email->is_plain_text()) {
            return false;
        }

        return true;
    }

    /**
     * @param WC_Email|null $email
     * @return WC_Order|null
     */
    private static function get_email_order($email)
    {
        if (!$email || !isset($email->object) || !is_a($email->object, 'WC_Order')) {
            return null;
        }

        return $email->object;
    }

    /**
     * @param WC_Order|null $order
     * @return bool
     */
    private static function order_has_logo_blocks($order)
    {
        if (!$order) {
            return false;
        }
        $blocks = Checkout_LaukeTours_Email_Config::get_email_blocks_for_order_position(
            $order,
            Checkout_LaukeTours_Email_Config::BLOCK_POSITION_LOGO
        );

        return !empty($blocks);
    }

    /**
     * Oculta el logo global de WooCommerce mientras se renderiza un encabezado personalizado.
     *
     * @param mixed $pre
     * @return mixed
     */
    public static function filter_wc_email_header_image_option($pre)
    {
        if ($pre !== false || !self::$header_replacement_active) {
            return $pre;
        }

        return '';
    }

    /**
     * @param string   $email_heading
     * @param WC_Email $email
     */
    public static function begin_email_header_buffer($email_heading, $email)
    {
        if (!self::prepare_header_replacement_context($email)) {
            return;
        }
        ob_start();
    }

    /**
     * @param string   $email_heading
     * @param WC_Email $email
     */
    public static function finish_email_header_buffer($email_heading, $email)
    {
        if (!self::$header_replacement_active) {
            return;
        }

        $html = ob_get_clean();
        if (!is_string($html)) {
            self::reset_header_replacement_context();
            return;
        }

        echo self::inject_logo_blocks_into_header_html($html, $email);
        self::reset_header_replacement_context();
    }

    /**
     * @param WC_Email|null $email
     * @return bool
     */
    private static function prepare_header_replacement_context($email)
    {
        self::reset_header_replacement_context();
        if (!self::is_html_customer_email($email)) {
            return false;
        }
        $order = self::get_email_order($email);
        if (!$order || !self::order_has_logo_blocks($order)) {
            return false;
        }

        self::$header_replacement_active = true;
        self::$header_replacement_order  = $order;

        return true;
    }

    /**
     * @return void
     */
    private static function reset_header_replacement_context()
    {
        self::$header_replacement_active = false;
        self::$header_replacement_order  = null;
    }

    /**
     * Inserta bloques de encabezado en el contenedor del logo de WooCommerce.
     *
     * @param string   $html
     * @param WC_Email $email
     * @return string
     */
    private static function inject_logo_blocks_into_header_html($html, $email)
    {
        $order = self::$header_replacement_order;
        if (!$order) {
            return $html;
        }

        $blocks_html = self::get_email_blocks_html_at_position(
            $order,
            Checkout_LaukeTours_Email_Config::BLOCK_POSITION_LOGO,
            false
        );
        if ($blocks_html === '') {
            return $html;
        }

        $patterns = array(
            '/(<td[^>]*\bid=["\']template_header_image["\'][^>]*>)(.*?)(<\/td>)/is',
            '/(<div[^>]*\bid=["\']template_header_image["\'][^>]*>)(.*?)(<\/div>)/is',
        );
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $html)) {
                return (string) preg_replace($pattern, '$1' . $blocks_html . '$3', $html, 1);
            }
        }

        return $blocks_html . $html;
    }

    /**
     * @param WC_Order|null $order
     * @param string        $position
     * @param bool          $plain_text
     * @return string
     */
    private static function get_email_blocks_html_at_position($order, $position, $plain_text)
    {
        ob_start();
        self::render_email_blocks_at_position($order, $position, $plain_text);
        $html = ob_get_clean();

        return is_string($html) ? $html : '';
    }

    /**
     * Bloques "encabezado" al inicio del contenido (antes del resumen del pedido).
     *
     * @param WC_Order $order
     * @param bool     $sent_to_admin
     * @param bool     $plain_text
     * @param WC_Email $email
     */
    public static function render_email_blocks_before_order_table($order, $sent_to_admin, $plain_text, $email)
    {
        if ($sent_to_admin || !self::is_target_customer_email($email)) {
            return;
        }
        self::render_email_blocks_at_position(
            $order,
            Checkout_LaukeTours_Email_Config::BLOCK_POSITION_HEADER,
            (bool) $plain_text
        );
    }

    /**
     * Bloques separador tras la tabla del pedido.
     *
     * @param WC_Order $order
     * @param bool     $sent_to_admin
     * @param bool     $plain_text
     * @param WC_Email $email
     */
    public static function render_email_blocks_separator($order, $sent_to_admin, $plain_text, $email)
    {
        if ($sent_to_admin || !self::is_target_customer_email($email)) {
            return;
        }
        self::render_email_blocks_at_position(
            $order,
            Checkout_LaukeTours_Email_Config::BLOCK_POSITION_SEPARATOR,
            (bool) $plain_text
        );
    }

    /**
     * @param WC_Order|null $order
     * @param string        $position
     * @param bool          $plain_text
     */
    private static function render_email_blocks_at_position($order, $position, $plain_text)
    {
        $blocks = Checkout_LaukeTours_Email_Config::get_email_blocks_for_order_position($order, $position);
        if (empty($blocks)) {
            return;
        }
        foreach ($blocks as $block) {
            self::render_email_body_block($block, $order, $plain_text, $position);
        }
    }

    /**
     * Procesa shortcodes de TranslatePress en el asunto del email (WooCommerce).
     *
     * Permite usar, por ejemplo:
     * [trp_language language="es_ES"]Texto[/trp_language]
     * [trp_language language="en_US"]Text[/trp_language]
     * [trp_language language="pt_BR"]Texto[/trp_language]
     *
     * @param string   $subject
     * @param WC_Order $order
     * @return string
     */
    public static function process_email_subject_shortcodes($subject, $order)
    {
        return do_shortcode($subject);
    }

    /**
     * Asunto de los emails al cliente cuando el pedido es solo de gift cards (el general habla de vivir la experiencia
     * o de la reserva).
     *
     * @param string        $subject
     * @param WC_Order|null $order
     * @return string
     */
    public static function gift_card_subject($subject, $order)
    {
        if (!Checkout_LaukeTours_Passengers::is_gift_card_only_order($order)) {
            return $subject;
        }
        $lang     = Checkout_LaukeTours_Passengers::get_order_saved_lang($order->get_id());
        $subjects = array(
            'es' => 'Recibimos tu compra de gift card',
            'en' => 'We received your gift card purchase',
            'pt' => 'Recebemos sua compra de gift card',
        );

        return isset($subjects[$lang]) ? $subjects[$lang] : $subjects['es'];
    }

    /**
     * Email de YITH con la gift card ("¡Hola {recipient_name}!"): el nombre del destinatario no es obligatorio; sin
     * nombre queda "¡Hola!" en vez de "¡Hola !".
     *
     * @param mixed    $value
     * @param WC_Email $email
     * @param mixed    $raw
     * @param string   $key
     * @return mixed
     */
    public static function gift_card_intro_without_name($value, $email, $raw, $key)
    {
        if ('introductory_text' !== $key || !is_string($value) || !isset($email->id) || 'ywgc-email-send-gift-card' !== $email->id) {
            return $value;
        }
        $gift_card = isset($email->object) ? $email->object : null;
        $name      = isset($gift_card->recipient_name) ? trim((string) $gift_card->recipient_name) : '';

        // Entrega impresa ("la recibo yo", pedido del cliente 2026-11-06): sin email de destinatario YITH le manda la
        // tarjeta a quien compra. El texto general ("¡Hola…! Te regalaron…") le habla a quien la recibe; acá va otro.
        $order = isset($gift_card->order_id) ? wc_get_order($gift_card->order_id) : null;
        // Destinatario guardado (en las copias ocultas YITH cambia `recipient` en memoria por el email de la copia).
        $saved = !empty($gift_card->ID) ? (string) get_post_meta($gift_card->ID, '_ywgc_recipient', true) : '';
        $saved = '' !== $saved ? $saved : (string) ($gift_card->recipient ?? '');
        if ($order && '' !== $saved && $saved === $order->get_billing_email()) {
            $value = "¡Gracias por tu compra!\n\nTe enviamos la Gift Card para {recipient_name} en PDF (adjunto), lista para imprimir o entregar en persona.\n\nSe puede usar en cualquier tour, traslado o servicio: con el botón de abajo o ingresando el código al pagar en nuestra web.\n\nSaludos,\nLauke " . (function_exists('lauke_destino') ? lauke_destino() : get_bloginfo('name')) . " Tours";
            return '' === $name ? str_replace(' para {recipient_name}', '', $value) : $value;
        }

        return '' === $name ? str_replace(' {recipient_name}', '', $value) : $value;
    }

    /**
     * Aviso interno de pedido nuevo: que se distinga una gift card de una reserva.
     *
     * @param string        $subject
     * @param WC_Order|null $order
     * @return string
     */
    public static function gift_card_admin_subject($subject, $order)
    {
        if (!Checkout_LaukeTours_Passengers::is_gift_card_only_order($order)) {
            return $subject;
        }

        return sprintf('[%s] Nueva compra de gift card #%s', wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES), $order->get_order_number());
    }

    /**
     * Las instrucciones de "Pago a gestionar con agente" (COD) piden confirmar la disponibilidad del tour: no aplican a
     * una compra solo de gift cards. Se quitan para este email y se restauran al terminar la tabla.
     *
     * @param WC_Order $order
     * @param bool     $sent_to_admin
     * @param bool     $plain_text
     * @param WC_Email $email
     */
    public static function skip_cod_instructions_for_gift_cards($order, $sent_to_admin, $plain_text, $email)
    {
        if ('cod' !== $order->get_payment_method() || !Checkout_LaukeTours_Passengers::is_gift_card_only_order($order)) {
            return;
        }
        $gateways = WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : array();
        if (empty($gateways['cod'])) {
            return;
        }
        $cod      = $gateways['cod'];
        $priority = has_action('woocommerce_email_before_order_table', array($cod, 'email_instructions'));
        if (false === $priority) {
            return;
        }
        remove_action('woocommerce_email_before_order_table', array($cod, 'email_instructions'), $priority);
        add_action('woocommerce_email_after_order_table', static function () use ($cod, $priority) {
            add_action('woocommerce_email_before_order_table', array($cod, 'email_instructions'), $priority, 3);
        }, 1);
    }

    /**
     * Nombre del remitente en emails al cliente (Lauke Tours & Actividades).
     *
     * @param string   $from_name
     * @param WC_Email $email
     * @return string
     */
    public static function filter_email_from_name($from_name, $email)
    {
        if ($email && isset($email->id) && in_array($email->id, self::get_target_email_ids(), true)) {
            return 'Lauke Tours & Actividades';
        }
        return $from_name;
    }

    public static function filter_email_styles($css, $email)
    {
        if (!$email || !isset($email->id) || !in_array($email->id, self::get_target_email_ids(), true)) {
            return $css;
        }

        $custom_css = Checkout_LaukeTours_Email_Config::get_option('custom_css');
        if (!is_string($custom_css) || trim($custom_css) === '') {
            return $css;
        }

        return $css . "\n/* LaukeTours custom CSS */\n" . wp_strip_all_tags($custom_css) . "\n";
    }

    /**
     * Separa el nombre base del label personalizado.
     *
     * @param string $full_label El label completo (puede incluir "Nombre (label)").
     * @return array Array con 'name' y 'label'.
     */
    private static function split_label_and_name($full_label)
    {
        // Buscar el patrón "Nombre (label)"
        if (preg_match('/^(.+?)\s*\(([^)]+)\)$/', $full_label, $matches)) {
            return array(
                'name' => trim($matches[1]),
                'label' => trim($matches[2]),
            );
        }
        
        // Si no hay label, devolver solo el nombre
        return array(
            'name' => $full_label,
            'label' => '',
        );
    }

    /**
     * Convierte un nombre de plural a singular.
     *
     * @param string $name El nombre en plural.
     * @return string El nombre en singular.
     */
    private static function singularize_name($name)
    {
        $name = trim($name);
        
        // Si termina en 'es' (como "Menores", "Bebés"), quitar 'es'
        if (preg_match('/^(.*)es$/i', $name, $matches)) {
            return $matches[1];
        }
        
        // Si termina en 's' pero no en 'es', quitar solo la 's'
        if (preg_match('/^(.*)s$/i', $name, $matches)) {
            // Verificar que no sea una palabra que termine en 's' naturalmente
            $base = $matches[1];
            // Si la base tiene al menos 2 caracteres, es probable que sea un plural
            if (mb_strlen($base) >= 2) {
                return $base;
            }
        }
        
        // Si no se puede singularizar, devolver el nombre original
        return $name;
    }

    /**
     * Añade campos personalizados al correo electrónico de confirmación.
     *
     * @param WC_Order $order Objeto del pedido.
     * @param bool     $sent_to_admin Si el email se envió al admin.
     * @param bool     $plain_text Si el email es texto plano.
     * @param WC_Email $email Objeto del email.
     * @return void
     */
    public static function add_custom_fields_to_emails($order, $sent_to_admin, $plain_text, $email)
    {
        $order_id               = $order->get_id();
        $order_lang             = Checkout_LaukeTours_Passengers::get_order_saved_lang($order_id);
        $custom_fields          = Checkout_LaukeTours_Passengers::get_email_customer_meta_labels_for_order($order_id);
        $email_sections         = Checkout_LaukeTours_Passengers::get_email_section_strings_for_order($order_id);
        $passenger_field_labels = Checkout_LaukeTours_Passengers::get_passenger_field_labels_for_order($order_id);

        // Mostrar información adicional del cliente
        if ($plain_text) {
            foreach ($custom_fields as $field => $label) {
                $value = get_post_meta($order_id, $field, true);
                if ($value) {
                    echo $label . ': ' . $value . "\n";
                }
            }
        } else {
            echo '<h2>' . esc_html($email_sections['additional_info']) . '</h2>';
            echo '<table cellspacing="0" cellpadding="6" style="width: 100%; border: 1px solid #eee; margin-bottom: 15px;">';
            foreach ($custom_fields as $field => $label) {
                $value = get_post_meta($order_id, $field, true);
                if ($value) {
                    echo '<tr><th>' . esc_html($label) . ':</th><td>' . esc_html($value) . '</td></tr>';
                }
            }
            echo '</table>';
        }

        // Mostrar información de pasajeros por tour
        $type_label_map = Checkout_LaukeTours_Passengers::get_type_labels_for_order($order_id);

        foreach ($order->get_items() as $item_id => $item) {
            if (!Checkout_LaukeTours_Passengers::should_collect_passengers_for_order_item($item)) {
                continue;
            }

            $product_id = $item->get_product_id();
            $field_prefix = Checkout_LaukeTours_Passengers::get_passenger_field_prefix_for_order_item($item);
            $product_name = $item->get_name(); // Nombre del producto (tour)

            // Obtener los labels personalizados desde yith-extensions si están disponibles
            $traveler_labels = array();
            $person_type_id_to_slug_map = array();
            $person_type_id_to_base_title = array(); // Guardar el título base sin labels
            
            if (class_exists('YITH_Extensions_Booking_Labels_Handler')) {
                $traveler_labels = YITH_Extensions_Booking_Labels_Handler::get_traveler_labels($product_id);
                
                // Obtener los tipos de persona del producto para mapear IDs a slugs
                if (method_exists('YITH_Extensions_Booking_Labels_Handler', 'get_product_person_types')) {
                    $product_person_types = YITH_Extensions_Booking_Labels_Handler::get_product_person_types($product_id);
                    
                    // Crear un mapeo de person_type_id a slug basado en el nombre base del tipo
                    foreach ($product_person_types as $type_id => $type_data) {
                        // Obtener el título base directamente desde el post (sin labels aplicados)
                        $person_type_post = get_post($type_id);
                        $type_name_base = $person_type_post ? $person_type_post->post_title : $type_data['title'];
                        
                        // Remover el label si ya está incluido en el título (formato: "Título (label)")
                        if (preg_match('/^(.+?)\s*\([^)]+\)$/', $type_name_base, $matches)) {
                            $type_name_base = trim($matches[1]);
                        }
                        
                        // Guardar el título base
                        $person_type_id_to_base_title[$type_id] = $type_name_base;
                        
                        // Usar la función de mapeo del módulo de pasajeros para obtener el slug
                        $slug = Checkout_LaukeTours_Passengers::map_person_type_to_slug($type_name_base);
                        $person_type_id_to_slug_map[$type_id] = $slug;
                    }
                }
            }

            // Detectar dinámicamente todos los tipos de pasajero desde los metadatos del pedido
            $passenger_types = array(); // Guardará: 'base_name' (singular sin label) y 'full_label' (plural con label)
            $all_meta = get_post_meta($order->get_id());
            
            foreach ($all_meta as $meta_key => $meta_value) {
                // Buscar campos de cantidad de pasajeros (formato: product_id_type_quantity)
                if (preg_match('/^' . preg_quote($field_prefix, '/') . '_([a-z0-9-]+)_quantity$/', $meta_key, $matches)) {
                    $type = $matches[1];
                    $num_passengers = intval($meta_value[0] ?? 0);
                    
                    if ($num_passengers > 0 && !isset($passenger_types[$type])) {
                        // Buscar el person_type_id que corresponde a este slug
                        $person_type_id = null;
                        $base_title = null;
                        foreach ($person_type_id_to_slug_map as $pt_id => $pt_slug) {
                            if ($pt_slug === $type) {
                                $person_type_id = $pt_id;
                                // Obtener el título base sin labels
                                $base_title = isset($person_type_id_to_base_title[$pt_id]) 
                                    ? $person_type_id_to_base_title[$pt_id] 
                                    : null;
                                break;
                            }
                        }
                        
                        // Priorizar etiqueta según idioma del pedido (slug); el título del CPT suele estar solo en español.
                        if (isset($type_label_map[$type]) && is_string($type_label_map[$type]) && $type_label_map[$type] !== '') {
                            $base_name_raw = $type_label_map[$type];
                        } elseif ($base_title) {
                            $base_name_raw = $base_title;
                        } else {
                            $base_name_raw = ucfirst(str_replace('-', ' ', $type));
                        }
                        
                        // Convertir a singular para pasajeros individuales
                        $base_name_singular = self::singularize_name($base_name_raw);
                        
                        // Crear el label completo para el encabezado (plural con label)
                        // Primero pluralizar el nombre base
                        $base_name_plural = Checkout_LaukeTours_Passengers::pluralize_passenger_type_label($base_name_raw, $order_lang);
                        $full_label = $base_name_plural;
                        if ($person_type_id && isset($traveler_labels[$person_type_id])) {
                            $label_to_add = $traveler_labels[$person_type_id];
                            // Verificar que el label no esté ya incluido
                            if (strpos($full_label, '(' . $label_to_add . ')') === false) {
                                $full_label = $full_label . ' (' . $label_to_add . ')';
                            }
                        }
                        
                        // Guardar ambos: nombre base (singular) y label completo (para encabezado)
                        $passenger_types[$type] = array(
                            'base_name' => $base_name_singular, // Para pasajeros individuales (singular, sin label)
                            'full_label' => $full_label, // Para encabezado (plural con label)
                        );
                    }
                }
            }

            // Si no se encontraron tipos, usar los tipos por defecto (solo como respaldo)
            if (empty($passenger_types)) {
                // Convertir el mapeo al formato esperado
                foreach ($type_label_map as $type => $label) {
                    $base_name_singular = self::singularize_name($label);
                    $base_name_plural = Checkout_LaukeTours_Passengers::pluralize_passenger_type_label($label, $order_lang);
                    $passenger_types[$type] = array(
                        'base_name' => $base_name_singular,
                        'full_label' => $base_name_plural,
                    );
                }
            }

            if ($plain_text) {
                echo "\n" . $email_sections['tour_plain'] . ': ' . $product_name . "\n";

                foreach ($passenger_types as $type => $type_data) {
                    $num_passengers = get_post_meta($order_id, $field_prefix . '_' . $type . '_quantity', true);
                    if ($num_passengers) {
                        // Para el encabezado: pluralizar el label completo
                        $label_parts = self::split_label_and_name($type_data['full_label']);
                        $plural_name = Checkout_LaukeTours_Passengers::pluralize_passenger_type_label($label_parts['name'], $order_lang);
                        $plural_label = $plural_name . ($label_parts['label'] ? ' (' . $label_parts['label'] . ')' : '');
                        
                        echo $plural_label . ' (' . $num_passengers . '):' . "\n";

                        // Para cada pasajero individual: usar nombre base singular sin label
                        for ($i = 1; $i <= $num_passengers; $i++) {
                            echo $type_data['base_name'] . ' ' . $i . ":\n";
                            foreach ($passenger_field_labels as $field => $label) {
                                $field_key = $field_prefix . '_' . $type . '_' . $i . '_' . $field;
                                $value = get_post_meta($order_id, $field_key, true);
                                if ($value) {
                                    echo $label . ': ' . $value . "\n";
                                }
                            }
                            echo "\n";
                        }
                    }
                }
            } else {
                echo '<h3>' . esc_html($email_sections['product_heading']) . ': ' . esc_html($product_name) . '</h3>';
                echo '<table cellspacing="0" cellpadding="6" style="width: 100%; border: 1px solid #eee; margin-bottom: 15px;">';

                foreach ($passenger_types as $type => $type_data) {
                    $num_passengers = get_post_meta($order_id, $field_prefix . '_' . $type . '_quantity', true);
                    if ($num_passengers) {
                        // Para el encabezado: pluralizar el label completo
                        $label_parts = self::split_label_and_name($type_data['full_label']);
                        $plural_name = Checkout_LaukeTours_Passengers::pluralize_passenger_type_label($label_parts['name'], $order_lang);
                        $plural_label = $plural_name . ($label_parts['label'] ? ' (' . $label_parts['label'] . ')' : '');
                        
                        echo '<tr><th colspan="2">' . esc_html($plural_label) . ' (' . $num_passengers . '):</th></tr>';

                        // Para cada pasajero individual: usar nombre base singular sin label
                        for ($i = 1; $i <= $num_passengers; $i++) {
                            echo '<tr><td colspan="2"><strong>' . esc_html($type_data['base_name']) . ' ' . $i . '</strong></td></tr>';
                            foreach ($passenger_field_labels as $field => $label) {
                                $field_key = $field_prefix . '_' . $type . '_' . $i . '_' . $field;
                                $value = get_post_meta($order_id, $field_key, true);
                                if ($value) {
                                    echo '<tr><th>' . esc_html($label) . ':</th><td>' . esc_html($value) . '</td></tr>';
                                }
                            }
                        }
                    }
                }

                echo '</table>';
            }
        }

        $email_id = isset($email->id) ? $email->id : '';
        if (!$sent_to_admin && $order && is_a($order, 'WC_Order') && in_array($email_id, self::get_target_email_ids(), true)) {
            self::render_email_body_blocks($order, $plain_text);
            self::render_email_blocks_at_position($order, Checkout_LaukeTours_Email_Config::BLOCK_POSITION_FOOTER, $plain_text);
            self::render_upsell_block($order, $plain_text);
        }
    }

    /**
     * Bloques configurables del email (mismo estilo que antes: h2, listas, párrafo).
     *
     * @param WC_Order $order
     * @param bool     $plain_text
     * @return void
     */
    private static function render_email_body_blocks($order, $plain_text)
    {
        self::render_email_blocks_at_position(
            $order,
            Checkout_LaukeTours_Email_Config::BLOCK_POSITION_BODY,
            $plain_text
        );
    }

    /**
     * @param array<string, mixed> $block
     * @param WC_Order             $order
     * @param bool                 $plain_text
     * @param string               $position
     */
    private static function render_email_body_block($block, $order, $plain_text, $position = '')
    {
        if ($position === '') {
            $position = isset($block['position'])
                ? Checkout_LaukeTours_Email_Config::sanitize_block_position((string) $block['position'])
                : Checkout_LaukeTours_Email_Config::BLOCK_POSITION_BODY;
        }
        $kind = isset($block['kind']) ? (string) $block['kind'] : '';
        if ($kind === '' && isset($block['mode'])) {
            $kind = ($block['mode'] === Checkout_LaukeTours_Email_Config::BLOCK_MODE_HTML)
                ? Checkout_LaukeTours_Email_Config::BLOCK_KIND_HTML
                : Checkout_LaukeTours_Email_Config::BLOCK_KIND_PLAIN;
        }
        if ($kind === '') {
            $kind = Checkout_LaukeTours_Email_Config::BLOCK_KIND_PLAIN;
        }

        if ($kind === Checkout_LaukeTours_Email_Config::BLOCK_KIND_IMAGE) {
            self::render_email_image_block($block, $plain_text, $position);
            return;
        }

        $title   = isset($block['title']) ? (string) $block['title'] : '';
        $content = isset($block['content']) ? (string) $block['content'] : '';
        $is_html = ($kind === Checkout_LaukeTours_Email_Config::BLOCK_KIND_HTML);

        if ($content === '' && $title === '') {
            return;
        }

        if ($plain_text) {
            if ($title !== '') {
                echo "\n" . $title . "\n";
            }
            if ($content !== '') {
                $content = self::replace_emergencias_placeholder($content, $order, true);
                if ($is_html) {
                    echo wp_strip_all_tags($content) . "\n\n";
                } else {
                    $content = self::strip_plain_lite_markup_for_plain_email($content);
                    echo $content . "\n\n";
                }
            }
            return;
        }

        if ($title !== '') {
            echo '<h2 style="margin: 24px 0 12px;">' . esc_html($title) . '</h2>';
        }
        if ($content === '') {
            return;
        }

        if ($is_html) {
            $content = self::replace_emergencias_placeholder($content, $order, false);
            echo wp_kses_post($content);
            return;
        }

        $content = self::apply_plain_lite_markup_to_html($content);
        $content = self::replace_emergencias_placeholder($content, $order, false);
        echo self::render_plain_block_wrapped_html($content);
    }

    /**
     * Bloque imagen (medioteca).
     *
     * @param array<string, mixed> $block
     * @param bool                 $plain_text
     * @param string               $position
     */
    private static function render_email_image_block($block, $plain_text, $position = '')
    {
        if ($position === '') {
            $position = isset($block['position'])
                ? Checkout_LaukeTours_Email_Config::sanitize_block_position((string) $block['position'])
                : Checkout_LaukeTours_Email_Config::BLOCK_POSITION_BODY;
        }
        $src = Checkout_LaukeTours_Email_Config::get_block_image_src($block);
        if ($src === '') {
            return;
        }

        $title   = isset($block['title']) ? (string) $block['title'] : '';
        $alt     = isset($block['image_alt']) ? (string) $block['image_alt'] : '';
        $caption = isset($block['caption']) ? (string) $block['caption'] : '';
        $link    = isset($block['link_url']) ? trim((string) $block['link_url']) : '';

        if ($plain_text) {
            if ($title !== '') {
                echo "\n" . $title . "\n";
            }
            echo $src . "\n";
            if ($caption !== '') {
                echo $caption . "\n";
            }
            echo "\n";
            return;
        }

        if ($title !== '') {
            echo '<h2 style="margin: 24px 0 12px;">' . esc_html($title) . '</h2>';
        }

        $img_html = self::build_email_image_tag($block);
        $cell     = $link !== ''
            ? '<a href="' . esc_url($link) . '" style="color:#ffd99d;font-weight:normal;display:inline-block;text-decoration:none;border:0;">' . $img_html . '</a>'
            : $img_html;
        $caption_cell = $caption !== ''
            ? '<p style="margin:8px 0 0;font-size:13px;line-height:140%;color:#636363;text-align:center;">' . esc_html($caption) . '</p>'
            : '';

        $is_logo = ($position === Checkout_LaukeTours_Email_Config::BLOCK_POSITION_LOGO);
        if ($is_logo) {
            $wrapper = '<p style="margin-bottom:0;text-align:center;margin-top:0;" align="center">' . $cell . $caption_cell . '</p>';
            echo $wrapper;
            return;
        }

        echo '<table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" style="margin:0 0 16px;"><tr><td align="center" style="padding:0;">';
        echo $cell . $caption_cell;
        echo '</td></tr></table>';
    }

    /**
     * Etiqueta img con límites fijos para clientes de correo (evita desbordes).
     *
     * @param array<string, mixed> $block
     * @return string
     */
    private static function build_email_image_tag($block)
    {
        $src = Checkout_LaukeTours_Email_Config::get_block_image_src($block);
        $alt = isset($block['image_alt']) ? (string) $block['image_alt'] : '';
        $max = (int) Checkout_LaukeTours_Email_Config::EMAIL_MAX_WIDTH;
        $px  = $max;

        $width_raw = isset($block['width']) ? trim((string) $block['width']) : '';
        if ($width_raw !== '' && preg_match('/^(\d+)px$/i', $width_raw, $m)) {
            $px = min($max, max(1, (int) $m[1]));
        }

        $style = 'border:0;display:block;height:auto;margin:0 auto;max-width:' . $px . 'px;width:100%;';

        return '<img src="' . esc_url($src) . '" alt="' . esc_attr($alt) . '" width="' . (int) $px . '" style="' . esc_attr($style) . '" />';
    }

    /**
     * Negritas `**texto**` y enlaces `[etiqueta](https://...)` en bloque texto (sin modo HTML).
     * Reserva bytes nulos internos; no afecta el marcador de emergencias (se aplica después).
     *
     * @param string $text
     * @return string HTML seguro mezclado con texto escapado.
     */
    private static function apply_plain_lite_markup_to_html($text)
    {
        $text = (string) $text;
        if ($text === '') {
            return '';
        }
        $protected = array();
        $n         = 0;
        $token     = static function ($html) use (&$protected, &$n) {
            $k                = "\0PLTM" . $n++ . "\0";
            $protected[$k] = $html;
            return $k;
        };
        // Enlaces tipo Markdown primero (así el texto del enlace puede llevar ** sin romper el par exterior).
        $text = preg_replace_callback(
            '/\[([^\]]+)\]\(\s*(https?:\/\/[^\s)]+)\s*\)/u',
            static function ($m) use ($token) {
                $url = trim($m[2]);
                return $token(
                    '<a href="' . esc_url($url) . '" style="color:#1a1a1a;text-decoration:underline;">'
                    . esc_html($m[1]) . '</a>'
                );
            },
            $text
        );
        // Negritas **texto** (no anidar otro ** dentro).
        $text = preg_replace_callback(
            '/\*\*(.+?)\*\*/s',
            static function ($m) use ($token) {
                return $token('<strong>' . esc_html($m[1]) . '</strong>');
            },
            $text
        );
        $text = esc_html($text);
        foreach ($protected as $k => $html) {
            $text = str_replace($k, $html, $text);
        }

        return $text;
    }

    /**
     * Envuelve contenido de bloque texto ya procesado (lite markup + marcador emergencias).
     *
     * @param string $content
     * @return string
     */
    private static function render_plain_block_wrapped_html($content)
    {
        if (preg_match('/<[a-z][\s\S]*>/i', $content)) {
            return '<div style="margin: 0 0 16px;">' . wp_kses_post($content) . '</div>';
        }

        return '<div style="margin: 0 0 16px;">' . nl2br($content, false) . '</div>';
    }

    /**
     * Versión correo en texto plano: quita marcado ** y [](url) legible.
     *
     * @param string $text
     * @return string
     */
    private static function strip_plain_lite_markup_for_plain_email($text)
    {
        $text = preg_replace('/\*\*(.+?)\*\*/s', '$1', (string) $text);
        $text = preg_replace('/\[([^\]]+)\]\(\s*(https?:\/\/[^\s)]+)\s*\)/u', '$1 ($2)', $text);

        return $text;
    }

    /**
     * Reemplaza {emergencias_pedido} por teléfonos según el pedido.
     *
     * @param string   $content
     * @param WC_Order $order
     * @param bool     $plain_text_email
     * @return string
     */
    private static function replace_emergencias_placeholder($content, $order, $plain_text_email)
    {
        $ph = Checkout_LaukeTours_Email_Config::PLACEHOLDER_EMERGENCIAS_PEDIDO;
        if (strpos($content, $ph) === false) {
            return $content;
        }
        if (!$order || !is_a($order, 'WC_Order')) {
            return str_replace($ph, '', $content);
        }
        $label     = Checkout_LaukeTours_Email_Config::get_emergency_label_for_placeholder();
        $guard_map = Checkout_LaukeTours_Email_Config::get_guard_phones_for_order($order);
        if (empty($guard_map)) {
            return str_replace($ph, '', $content);
        }
        if ($plain_text_email) {
            $lines = array();
            foreach ($guard_map as $tour_name => $phone) {
                $lines[] = $label . ' (' . $tour_name . '): ' . $phone;
            }
            $rep = implode("\n", $lines);
            return str_replace($ph, $rep, $content);
        }
        $parts = '';
        $first = true;
        foreach ($guard_map as $tour_name => $phone) {
            if (!$first) {
                $parts .= '<br>';
            }
            $first = false;
            $parts .= '<strong>' . esc_html($label) . ' (' . esc_html($tour_name) . '):</strong> ' . esc_html($phone);
        }
        $html = '<p style="margin: 0 0 10px;">' . $parts . '</p>';
        return str_replace($ph, $html, $content);
    }

    /**
     * Bloque de productos complementarios (upsell) en el email de confirmación.
     *
     * @param WC_Order $order
     * @param bool     $plain_text
     * @return void
     */
    private static function render_upsell_block($order, $plain_text)
    {
        $ids = Checkout_LaukeTours_Email_Config::get_upsell_ids_for_order($order);
        if (empty($ids)) {
            return;
        }
        $products = array();
        foreach ($ids as $id) {
            $p = wc_get_product($id);
            if ($p && $p->is_visible()) {
                $products[] = $p;
            }
        }
        if (empty($products)) {
            return;
        }
        if ($plain_text) {
            echo "\n¿Sumamos algo más?\n";
            foreach ($products as $p) {
                echo '- ' . $p->get_name() . ': ' . $p->get_permalink() . "\n";
            }
            echo "\n";
        } else {
            echo '<h2 style="margin: 24px 0 12px;">¿Sumamos algo más?</h2>';
            echo '<p style="margin: 0 0 12px;">Productos que podrían interesarte:</p>';
            echo '<ul style="margin: 0 0 20px; padding-left: 20px; list-style: none;">';
            foreach ($products as $p) {
                $url = $p->get_permalink();
                echo '<li style="margin-bottom: 8px;"><a href="' . esc_url($url) . '" style="color: #1a1a1a;">' . esc_html($p->get_name()) . '</a></li>';
            }
            echo '</ul>';
        }
    }
}

