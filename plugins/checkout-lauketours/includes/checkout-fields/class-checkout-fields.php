<?php

if (!defined('ABSPATH')) {
    exit;
}

class Checkout_LaukeTours_Fields
{
    /**
     * Inicializa los hooks relacionados con los campos del checkout.
     *
     * @return void
     */
    public static function init()
    {
        add_filter('woocommerce_checkout_fields', [__CLASS__, 'custom_override_checkout_fields']);
        add_action('woocommerce_checkout_update_order_meta', [__CLASS__, 'save_custom_checkout_fields']);
        // Tipo de documento del titular (pedido del cliente, 2026-10-28: el extranjero no sabe qué es el DNI). Después
        // de Addify Custom Fields (prioridad 100), que descarta los campos que no tiene en su lista.
        add_filter('woocommerce_checkout_fields', [__CLASS__, 'add_document_type_field'], 999);
        add_action('woocommerce_after_checkout_validation', [__CLASS__, 'validate_document'], 10, 2);
        add_action('woocommerce_admin_order_data_after_billing_address', [__CLASS__, 'admin_document']);
        add_filter('woocommerce_cart_item_name', [__CLASS__, 'add_product_id_to_cart_item'], 10, 3);
    }

    /**
     * Personaliza los campos del checkout.
     *
     * @param array $fields Campos del checkout.
     * @return array
     */
    public static function custom_override_checkout_fields($fields)
    {
        // Campos a eliminar
        $remove_fields = array('billing_company', 'billing_address_1', 'billing_address_2', 'billing_city', 'billing_postcode', 'billing_state', 'billing_country');
        foreach ($remove_fields as $field) {
            unset($fields['billing'][$field]);
        }

        // Definir nuevos campos y orden
        $new_fields = array(
            'billing_first_name'           => array(
                'label'       => __('Nombre', 'woocommerce'),
                'placeholder' => __('Tu nombre', 'woocommerce'),
                'required'    => true,
                'class'       => array('form-row-first'),
                'priority'    => 10,
            ),
            'billing_last_name'            => array(
                'label'       => __('Apellido', 'woocommerce'),
                'placeholder' => __('Tus apellidos', 'woocommerce'),
                'required'    => true,
                'class'       => array('form-row-last'),
                'priority'    => 20,
            ),
            'billing_dni'                  => array(
                'label'       => __('DNI', 'woocommerce'),
                'placeholder' => __('Tu DNI', 'woocommerce'),
                'required'    => true,
                'class'       => array('form-row-wide'),
                'priority'    => 30,
            ),
            'billing_birth_date'           => array(
                'type'              => 'date',
                'hidden'            => true,
                'label'             => __('Fecha de Nacimiento', 'woocommerce'),
                'placeholder'       => __('DD/MM/AAAA', 'woocommerce'),
                'required'          => false,
                'class'             => array('form-row-wide none'),
                'priority'          => 40,
            ),
            'billing_phone'                => array(
                'label'       => __('Teléfono', 'woocommerce'),
                'placeholder' => __('Tu número de teléfono', 'woocommerce'),
                'required'    => true,
                'class'       => array('form-row-wide'),
                'priority'    => 50,
            ),
            'billing_email'                => array(
                'label'       => __('Correo electrónico', 'woocommerce'),
                'placeholder' => __('Tu correo electrónico', 'woocommerce'),
                'required'    => true,
                'class'       => array('form-row-wide'),
                'priority'    => 70,
            ),
            'billing_hotel'                => array(
                'label'       => __('Hotel - Alojamiento', 'woocommerce'),
                'placeholder' => __('Nombre del hotel donde te alojarás', 'woocommerce'),
                'required'    => false,
                'class'       => array('form-row-wide'),
                'priority'    => 80,
            ),
            'billing_nationality'          => array(
                'label'       => __('Nacionalidad', 'woocommerce'),
                'placeholder' => __('Tu nacionalidad', 'woocommerce'),
                'required'    => true,
                'class'       => array('form-row-wide'),
                'priority'    => 90,
            ),
            'billing_residence'            => array(
                'label'       => __('Lugar de Residencia', 'woocommerce'),
                'placeholder' => __('Tu lugar de residencia', 'woocommerce'),
                'required'    => true,
                'class'       => array('form-row-wide'),
                'priority'    => 100,
            ),
        );

        // Modo post-pago (CAMBIOS.md, 2026-10-07): el titular deja solo nombre, apellido, DNI, email y
        // teléfono. El hotel se pide en el paso "Viajeros"; nacionalidad, residencia y nacimiento ya no.
        if (class_exists('Checkout_LaukeTours_Passengers_Post_Payment') && Checkout_LaukeTours_Passengers_Post_Payment::is_enabled()) {
            unset($new_fields['billing_birth_date'], $new_fields['billing_hotel'], $new_fields['billing_nationality'], $new_fields['billing_residence']);
            $new_fields['billing_first_name']['placeholder'] = '';
            $new_fields['billing_last_name']['placeholder']  = '';
            // DNI con la clave que Addify Custom Fields permite para invitados/clientes (`billing_dni` no
            // está en su lista y se descarta). Se guarda en el pedido como `billing_dni` (post-pago).
            $new_fields['crp_afip_document_number'] = array_merge($new_fields['billing_dni'], array('placeholder' => '', 'priority' => 25, 'type' => 'text'));
            unset($new_fields['billing_dni']);
            $new_fields['billing_email']['label']            = __('Email de contacto', 'woocommerce');
            $new_fields['billing_email']['placeholder']      = '';
            $new_fields['billing_email']['priority']         = 30;
            $new_fields['billing_phone']['placeholder']      = '';
            $new_fields['billing_phone']['priority']         = 40;
            $new_fields['crp_afip_document_number']['class'] = array('form-row-wide');
            $new_fields['billing_email']['class']            = array('form-row-wide');
            $new_fields['billing_phone']['class']            = array('form-row-wide');
            unset($fields['billing']['billing_birth_date'], $fields['billing']['billing_hotel'], $fields['billing']['billing_nationality'], $fields['billing']['billing_residence']);
        }

        // Aplicar nuevos campos y modificaciones
        foreach ($new_fields as $key => $value) {
            if (isset($fields['billing'][$key])) {
                $fields['billing'][$key] = array_merge($fields['billing'][$key], $value);
            } else {
                $fields['billing'][$key] = $value;
            }
        }

        return $fields;
    }

    /** Tipos de documento del titular: clave guardada en el pedido => etiqueta. */
    public static function document_types()
    {
        return array(
            'dni'       => __('DNI (Argentina)', 'checkout-lauketours'),
            'pasaporte' => __('Pasaporte', 'checkout-lauketours'),
        );
    }

    /**
     * Selector "Tipo de documento" antes del número (`crp_afip_document_number`, el que lee la integración con ARCA).
     * Se guarda en el pedido como `_billing_document_type` (Woo guarda solo los campos `billing_*` sin setter propio).
     */
    public static function add_document_type_field($fields)
    {
        if (!isset($fields['billing']['crp_afip_document_number'])) {
            return $fields;
        }
        $fields['billing']['billing_document_type'] = array(
            'type'     => 'select',
            'label'    => __('Tipo de documento', 'checkout-lauketours'),
            'required' => true,
            'options'  => self::document_types(),
            'default'  => 'dni',
            'class'    => array('form-row-wide'),
            'priority' => (int) ($fields['billing']['crp_afip_document_number']['priority'] ?? 25) - 1,
        );
        $fields['billing']['crp_afip_document_number']['label'] = __('Número de documento', 'checkout-lauketours');
        return $fields;
    }

    /** DNI: solo números (puntos y espacios se aceptan y se quitan). El pasaporte puede tener letras. */
    public static function validate_document($data, $errors)
    {
        $type   = isset($_POST['billing_document_type']) ? sanitize_key(wp_unslash($_POST['billing_document_type'])) : 'dni'; // phpcs:ignore WordPress.Security.NonceVerification -- checkout de Woo ya verificado
        $number = isset($_POST['crp_afip_document_number']) ? sanitize_text_field(wp_unslash($_POST['crp_afip_document_number'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification
        if ('dni' === $type && '' !== $number && !preg_match('/^[\d.\s]+$/', $number)) {
            $errors->add('billing_document', __('El DNI tiene que tener solo números. Si sos extranjero, elegí "Pasaporte" en Tipo de documento.', 'checkout-lauketours'), array('id' => 'crp_afip_document_number'));
        }
    }

    /** En el pedido (admin): tipo y número de documento del titular, debajo de la facturación. */
    public static function admin_document($order)
    {
        $type   = (string) $order->get_meta('_billing_document_type');
        $number = (string) $order->get_meta('afip_document_number');
        if ('' === $type && '' === $number) {
            return;
        }
        $types = self::document_types();
        printf('<p><strong>%s:</strong> %s %s</p>', esc_html__('Documento', 'checkout-lauketours'), esc_html($types[$type] ?? __('DNI', 'checkout-lauketours')), esc_html($number));
    }

    /**
     * Guarda los campos personalizados del checkout.
     *
     * @param int $order_id ID del pedido.
     * @return void
     */
    public static function save_custom_checkout_fields($order_id)
    {
        $custom_fields = array('billing_dni', 'billing_birth_date', 'billing_dietary_restrictions', 'billing_hotel', 'billing_nationality', 'billing_residence');

        foreach ($custom_fields as $field) {
            if (!empty($_POST[$field])) {
                update_post_meta($order_id, $field, sanitize_text_field($_POST[$field]));
            }
        }
    }

    /**
     * Agrega el ID del producto al nombre del item del carrito.
     *
     * @param string $product_name Nombre del producto.
     * @param array  $cart_item Item del carrito.
     * @param string $cart_item_key Clave del item del carrito.
     * @return string
     */
    public static function add_product_id_to_cart_item($product_name, $cart_item, $cart_item_key)
    {
        $product_id = $cart_item['product_id'];
        $attrs      = 'data-product-id="' . esc_attr($product_id) . '" data-cart-item-key="' . esc_attr($cart_item_key) . '"';

        if (class_exists('Checkout_LaukeTours_Passengers') && !Checkout_LaukeTours_Passengers::should_collect_passengers_for_cart_item($cart_item)) {
            $attrs .= ' data-skip-passengers="1"';
        }

        return '<span ' . $attrs . '>' . $product_name . '</span>';
    }
}

