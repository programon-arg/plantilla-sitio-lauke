<?php

if (!defined('ABSPATH')) {
    exit;
}

class Checkout_LaukeTours_Texts
{
    /**
     * Inicializa los hooks relacionados con cambios de textos.
     *
     * @return void
     */
    public static function init()
    {
        add_filter('woocommerce_checkout_fields', [__CLASS__, 'custom_checkout_text_changes'], 9999);
        add_filter('woocommerce_gateway_title', [__CLASS__, 'filter_payment_gateway_title'], 10, 2);
        add_action('woocommerce_after_checkout_billing_form', [__CLASS__, 'add_custom_text_after_hotel_field']);
        add_action('wp_footer', [__CLASS__, 'ensure_checkout_changes']);
    }

    /**
     * Título visible del método de pago PosNet / First Data en checkout.
     *
     * @param string $title Título configurado en el gateway.
     * @param string $id    ID del gateway.
     * @return string
     */
    public static function filter_payment_gateway_title($title, $id)
    {
        if ($id === 'spyr_firstdata_gateway') {
            return 'Tarjeta de Crédito o Débito';
        }

        return $title;
    }

    /**
     * Cambiar textos del checkout.
     *
     * @param array $fields Campos del checkout.
     * @return array
     */
    public static function custom_checkout_text_changes($fields)
    {
        // Cambiar "Nombre"
        //$fields['billing']['billing_first_name']['label'] = '¿Quién es el titular de la reserva?';

        // Cambiar "Dirección de correo electrónico"
        //$fields['billing']['billing_email']['label'] = '¿A qué correo electrónico debemos enviar el voucher de reserva?';

        return $fields;
    }

    /**
     * Agregar texto después del campo "Hotel - Alojamiento".
     *
     * @return void
     */
    public static function add_custom_text_after_hotel_field()
    {
        // Modo post-pago: el hotel (y este texto) van en el paso "Viajeros".
        if (class_exists('Checkout_LaukeTours_Passengers_Post_Payment') && Checkout_LaukeTours_Passengers_Post_Payment::is_enabled()) {
            return;
        }
        $custom_text = '<p class="form-row form-row-wide" id="custom_text_after_hotel">La búsqueda se realiza en el radio céntrico de la ciudad. Si está alojado fuera del mismo, nos comunicamos con usted para definir el punto de encuentro. Si alguno de los pasajeros no se encuentra hospedado en el mismo lugar que el titular de la reserva, indicarlo.</p>';
        echo $custom_text;
    }

    /**
     * Asegurar que los cambios se apliquen correctamente.
     *
     * @return void
     */
    public static function ensure_checkout_changes()
    {
        if (is_checkout()) {
        ?>
            <script type="text/javascript">
                jQuery(function($) {
                    // Cambiar la etiqueta del campo de nombre
                    //$('label[for="billing_first_name"]').text('¿Quién es el titular de la reserva?');

                    // Cambiar la etiqueta del campo de correo electrónico
                    //$('label[for="billing_email"]').text('¿A qué correo electrónico debemos enviar el voucher de reserva?');

                    // Mover el texto personalizado después del campo "Hotel - Alojamiento"
                    function moveCustomText() {
                        var $hotelField = $('#billing_hotel_field');
                        var $customText = $('#custom_text_after_hotel');
                        if ($hotelField.length && $customText.length) {
                            $hotelField.after($customText);
                        }
                    }

                    // Ejecutar la función inicialmente y cada 500ms por un corto período
                    moveCustomText();
                    var interval = setInterval(moveCustomText, 500);
                    setTimeout(function() {
                        clearInterval(interval);
                    }, 5000);
                });
            </script>
        <?php
        }
    }
}



