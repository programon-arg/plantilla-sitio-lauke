<?php

if (!defined('ABSPATH')) {
    exit;
}

class Checkout_LaukeTours_Scripts
{
    /**
     * Inicializa los hooks relacionados con scripts JavaScript.
     *
     * @return void
     */
    public static function init()
    {
        add_action('wp_footer', [__CLASS__, 'custom_checkout_script']);
    }

    /**
     * Script jQuery para modificar el checkout.
     *
     * @return void
     */
    public static function custom_checkout_script()
    {
        // En modo post-pago los campos los define PHP (no se inyectan DNI/hotel/nacionalidad por JS).
        if (class_exists('Checkout_LaukeTours_Passengers_Post_Payment') && Checkout_LaukeTours_Passengers_Post_Payment::is_enabled()) {
            return;
        }
        if (is_checkout()) {
        ?>
            <script type="text/javascript">
                jQuery(document).ready(function($) {
                    if ($('body').hasClass('woocommerce-checkout')) {

                        var wrapper = $('.woocommerce-billing-fields__field-wrapper');

                        // Definir el orden deseado
                        var fieldOrder = [
                            'billing_first_name_field',
                            'billing_last_name_field',
                            'billing_document_type_field', // Tipo de documento (DNI / Pasaporte)
                            'crp_afip_document_number_field', // DNI
                            'billing_birth_date_field',
                            'billing_phone_field',
                            'billing_email_field',
                            'billing_dietary_restrictions_field',
                            'billing_hotel_field',
                            'billing_nationality_field',
                            'billing_residence_field'
                        ];

                        // Reordenar los campos existentes
                        $.each(fieldOrder, function(index, fieldId) {
                            var field = $('#' + fieldId);
                            if (field.length) {
                                wrapper.append(field);
                            }
                        });

                        // Ajustar etiquetas y placeholders
                        if ($('#crp_afip_document_number_field').length === 0) {
                            wrapper.append('<p class="form-row form-row-wide" id="crp_afip_document_number_field"><label for="billing_dni">DNI <abbr class="required" title="obligatorio">*</abbr></label><span class="woocommerce-input-wrapper"><input type="text" class="input-text " name="crp_afip_document_number" id="crp_afip_document_number" placeholder="Ingresa tu DNI" required></span></p>');
                        }

                        // Crear campos faltantes
                        if ($('#billing_birth_date_field').length === 0) {
                            wrapper.append('<p class="form-row form-row-wide" id="billing_birth_date_field"><label for="billing_birth_date">Fecha de Nacimiento <abbr class="required" title="obligatorio">*</abbr></label><span class="woocommerce-input-wrapper"><input type="date" class="input-text " name="billing_birth_date" id="billing_birth_date" required></span></p>');
                        }
                        if ($('#billing_hotel_field').length === 0) {
                            wrapper.append('<p class="form-row form-row-wide" id="billing_hotel_field"><label for="billing_hotel">Hotel - Alojamiento <abbr class="required" title="obligatorio">*</abbr></label><span class="woocommerce-input-wrapper"><textarea style="min-height: 100px;" type="text" class="input-text " name="billing_hotel" id="billing_hotel" placeholder="Nombre del hotel donde te alojarás"></textarea></span></p>');
                        }

                        if ($('#billing_nationality_field').length === 0) {
                            wrapper.append('<p class="form-row form-row-wide" id="billing_nationality_field"><label for="billing_nationality">Nacionalidad <abbr class="required" title="obligatorio">*</abbr></label><span class="woocommerce-input-wrapper"><input type="text" class="input-text " name="billing_nationality" id="billing_nationality" required></span></p>');
                        }

                        if ($('#billing_residence_field').length === 0) {
                            wrapper.append('<p class="form-row form-row-wide" id="billing_residence_field"><label for="billing_residence">Lugar de Residencia <abbr class="required" title="obligatorio">*</abbr></label><span class="woocommerce-input-wrapper"><input type="text" class="input-text " name="billing_residence" id="billing_residence" required></span></p>');
                        }

                        // Reordenar nuevamente después de crear los campos faltantes
                        $.each(fieldOrder, function(index, fieldId) {
                            var field = $('#' + fieldId);
                            if (field.length) {
                                wrapper.append(field);
                            }
                        });

                    }
                });
            </script>
        <?php
        }
    }
}

