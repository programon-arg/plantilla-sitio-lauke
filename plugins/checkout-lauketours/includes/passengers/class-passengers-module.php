<?php

if (!defined('ABSPATH')) {
    exit;
}

class Checkout_LaukeTours_Passengers
{
    const ORDER_UI_LANG_META = '_checkout_lauketours_ui_lang';
    const ORDER_ITEM_PASSENGER_LINE_KEY_META = '_lauke_passenger_line_key';
    const ORDER_ITEM_SKIP_PASSENGERS_META = '_lauke_skip_passengers';

    /**
     * Indica si se deben pedir datos de pasajeros para una línea del carrito.
     *
     * @param array $cart_item
     * @return bool
     */
    public static function should_collect_passengers_for_cart_item(array $cart_item)
    {
        if (!empty($cart_item['yith_ext_skip_passengers']) || !empty($cart_item['yith_ext_tour_cross_sell'])) {
            return false;
        }

        $product_id = isset($cart_item['product_id']) ? (int) $cart_item['product_id'] : 0;
        if ($product_id && class_exists('YITH_Extensions_Booking_Utils') && YITH_Extensions_Booking_Utils::is_service_booking_product($product_id)) {
            return false;
        }

        return true;
    }

    /**
     * ¿El ítem es una gift card de YITH?
     *
     * @param WC_Order_Item_Product $item
     * @return bool
     */
    public static function is_gift_card_item($item)
    {
        $product = is_callable(array($item, 'get_product')) ? $item->get_product() : null;

        return $product && 'gift-card' === $product->get_type();
    }

    /**
     * ¿Todas las gift cards del pedido se entregan impresas? (sin email de destinatario: YITH se las manda a quien
     * compra, con el PDF).
     *
     * @param WC_Order|null $order
     * @return bool
     */
    public static function gift_cards_are_print($order)
    {
        if (!self::is_gift_card_only_order($order)) {
            return false;
        }
        foreach ($order->get_items() as $item) {
            if (array_filter(array_map('trim', (array) $item->get_meta('_ywgc_recipients')))) {
                return false;
            }
        }

        return true;
    }

    /**
     * ¿El pedido tiene solo gift cards? (compra sin tours: emails y pantallas sin viajeros, voucher ni pick up).
     *
     * @param WC_Order|null $order
     * @return bool
     */
    public static function is_gift_card_only_order($order)
    {
        if (!$order || !is_a($order, 'WC_Order')) {
            return false;
        }
        $items = $order->get_items();
        if (!$items) {
            return false;
        }
        foreach ($items as $item) {
            if (!self::is_gift_card_item($item)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Indica si se deben mostrar pasajeros para un ítem de pedido.
     *
     * @param WC_Order_Item_Product $item
     * @return bool
     */
    public static function should_collect_passengers_for_order_item($item)
    {
        if ($item->get_meta(self::ORDER_ITEM_SKIP_PASSENGERS_META) === 'yes') {
            return false;
        }

        // Gift card (YITH): no es un tour, no hay pasajeros (2026-11-05).
        if (self::is_gift_card_item($item)) {
            return false;
        }

        $product_id = (int) $item->get_product_id();
        if ($product_id && class_exists('YITH_Extensions_Booking_Utils') && YITH_Extensions_Booking_Utils::is_service_booking_product($product_id)) {
            return false;
        }

        return true;
    }

    /**
     * Prefijo de campos de pasajero guardados en el pedido (cart item key o product_id en pedidos legacy).
     *
     * @param WC_Order_Item_Product $item
     * @return string
     */
    public static function get_passenger_field_prefix_for_order_item($item)
    {
        $line_key = $item->get_meta(self::ORDER_ITEM_PASSENGER_LINE_KEY_META);
        if (is_string($line_key) && $line_key !== '') {
            return $line_key;
        }

        return (string) $item->get_product_id();
    }

    /**
     * Fragmento de regex para el prefijo de campos de pasajero (product_id numérico o cart item key).
     *
     * @return string
     */
    private static function get_passenger_field_prefix_regex_fragment()
    {
        return '(?:\d+|[a-f0-9]{32})';
    }

    /**
     * Obtiene los tipos de pasajero por defecto (solo como respaldo).
     *
     * @return array Array asociativo con slugs como claves y nombres como valores.
     */
    private static function get_default_passenger_types()
    {
        $lang   = self::get_passenger_ui_language();
        $labels = self::get_type_labels_for_language($lang);

        return array(
            'adult' => $labels['adult'],
            'child' => $labels['child'],
            'baby'  => $labels['baby'],
        );
    }

    /**
     * Idioma de la UI de pasajeros en checkout (es|en|pt).
     * Prioriza prefijos de URL de TranslatePress (/en/, /pt/), luego TRP y locale.
     *
     * @return string
     */
    private static function get_passenger_ui_language()
    {
        $uri = isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '';
        if (preg_match('#/(en|pt)(/|$|\?|&)#i', $uri, $m)) {
            return strtolower($m[1]);
        }
        if (function_exists('trp_get_current_language')) {
            $raw = trp_get_current_language();
            if (is_string($raw) && $raw !== '') {
                $lang = strtolower(substr($raw, 0, 2));
                if (in_array($lang, array('es', 'en', 'pt'), true)) {
                    return $lang;
                }
            }
        }
        $loc = get_locale();
        if (is_string($loc) && strlen($loc) >= 2) {
            $try = strtolower(substr($loc, 0, 2));
            if (in_array($try, array('es', 'en', 'pt'), true)) {
                return $try;
            }
        }

        return 'es';
    }

    /**
     * Etiquetas de tipo (slug) según idioma para checkout y validación.
     *
     * @param string $lang es|en|pt
     * @return array<string, string>
     */
    private static function get_type_labels_for_language($lang)
    {
        $maps = array(
            'es' => array(
                'adult'  => 'Adulto',
                'child'  => 'Niño',
                'baby'   => 'Bebé',
                'senior' => 'Jubilado',
                'menor'  => 'Menor',
                'person' => 'Persona',
            ),
            'en' => array(
                'adult'  => 'Adult',
                'child'  => 'Child',
                'baby'   => 'Baby',
                'senior' => 'Senior',
                'menor'  => 'Minor',
                'person' => 'Person',
            ),
            'pt' => array(
                'adult'  => 'Adulto',
                'child'  => 'Criança',
                'baby'   => 'Bebê',
                'senior' => 'Idoso',
                'menor'  => 'Menor',
                'person' => 'Pessoa',
            ),
        );

        return isset($maps[$lang]) ? $maps[$lang] : $maps['es'];
    }

    /**
     * Etiquetas de campos de pasajero para mensajes de validación.
     *
     * @param string $lang es|en|pt
     * @return array<string, string>
     */
    private static function get_field_labels_for_language($lang)
    {
        $maps = array(
            'es' => array(
                'first_name'           => 'Nombre',
                'last_name'            => 'Apellido',
                'dni'                  => 'DNI',
                'birth_date'           => 'Fecha de nacimiento',
                'dietary_restrictions' => 'Restricción alimentaria',
            ),
            'en' => array(
                'first_name'           => 'First name',
                'last_name'            => 'Last name',
                'dni'                  => 'ID / Passport',
                'birth_date'           => 'Date of birth',
                'dietary_restrictions' => 'Dietary restriction',
            ),
            'pt' => array(
                'first_name'           => 'Nome',
                'last_name'            => 'Sobrenome',
                'dni'                  => 'Documento',
                'birth_date'           => 'Data de nascimento',
                'dietary_restrictions' => 'Restrição alimentar',
            ),
        );

        return isset($maps[$lang]) ? $maps[$lang] : $maps['es'];
    }

    /**
     * Etiquetas de metadatos de facturación en emails (bloque cliente).
     *
     * @param string $lang es|en|pt
     * @return array<string, string>
     */
    private static function get_email_billing_extra_labels($lang)
    {
        $maps = array(
            'es' => array(
                'billing_dni'                  => 'DNI',
                'billing_birth_date'           => 'Fecha de Nacimiento',
                'billing_dietary_restrictions' => 'Restricción alimenticia',
                'billing_hotel'                => 'Hotel - Alojamiento',
                'billing_nationality'          => 'Nacionalidad',
                'billing_residence'            => 'Lugar de Residencia',
            ),
            'en' => array(
                'billing_dni'                  => 'ID / Passport',
                'billing_birth_date'           => 'Date of birth',
                'billing_dietary_restrictions' => 'Dietary restriction',
                'billing_hotel'                => 'Hotel',
                'billing_nationality'          => 'Nationality',
                'billing_residence'            => 'Place of residence',
            ),
            'pt' => array(
                'billing_dni'                  => 'Documento',
                'billing_birth_date'           => 'Data de nascimento',
                'billing_dietary_restrictions' => 'Restrição alimentar',
                'billing_hotel'                => 'Hotel',
                'billing_nationality'          => 'Nacionalidade',
                'billing_residence'            => 'Local de residência',
            ),
        );

        return isset($maps[$lang]) ? $maps[$lang] : $maps['es'];
    }

    /**
     * Títulos cortos para secciones del email.
     *
     * @param string $lang es|en|pt
     * @return array<string, string>
     */
    private static function get_email_section_strings($lang)
    {
        $maps = array(
            'es' => array(
                'additional_info' => 'Información adicional',
                'tour_plain'      => 'Tour',
                'product_heading' => 'Producto',
            ),
            'en' => array(
                'additional_info' => 'Additional information',
                'tour_plain'      => 'Tour',
                'product_heading' => 'Product',
            ),
            'pt' => array(
                'additional_info' => 'Informações adicionais',
                'tour_plain'      => 'Tour',
                'product_heading' => 'Produto',
            ),
        );

        return isset($maps[$lang]) ? $maps[$lang] : $maps['es'];
    }

    /**
     * Idioma de la UI en checkout (es|en|pt). Expuesto para otros módulos (textos de pagos, etc.).
     *
     * @return string
     */
    public static function get_checkout_ui_language()
    {
        return self::get_passenger_ui_language();
    }

    /**
     * Idioma guardado en el pedido al finalizar checkout (es|en|pt).
     *
     * @param int $order_id ID del pedido.
     * @return string
     */
    public static function get_order_saved_lang($order_id)
    {
        $v = get_post_meta((int) $order_id, self::ORDER_UI_LANG_META, true);
        if (is_string($v) && in_array($v, array('es', 'en', 'pt'), true)) {
            return $v;
        }

        return 'es';
    }

    /**
     * Mapeo slug de tipo de persona → etiqueta para un pedido.
     *
     * @param int $order_id ID del pedido.
     * @return array<string, string>
     */
    public static function get_type_labels_for_order($order_id)
    {
        return self::get_type_labels_for_language(self::get_order_saved_lang($order_id));
    }

    /**
     * Plural de etiqueta de tipo de pasajero (singular de get_type_labels_for_language).
     *
     * @param string $singular Etiqueta en singular (p. ej. Adult, Adulto).
     * @param string $lang     es|en|pt
     * @return string
     */
    public static function pluralize_passenger_type_label($singular, $lang)
    {
        $singular = trim((string) $singular);
        if ($singular === '') {
            return '';
        }
        if (!in_array($lang, array('es', 'en', 'pt'), true)) {
            $lang = 'es';
        }
        if (preg_match('/[sés]$/iu', $singular)) {
            return $singular;
        }
        $map = array(
            'en' => array(
                'Adult'  => 'Adults',
                'Child'  => 'Children',
                'Baby'   => 'Babies',
                'Senior' => 'Seniors',
                'Minor'  => 'Minors',
                'Person' => 'People',
            ),
            'es' => array(
                'Adulto'   => 'Adultos',
                'Niño'     => 'Niños',
                'Bebé'     => 'Bebés',
                'Jubilado' => 'Jubilados',
                'Menor'    => 'Menores',
                'Persona'  => 'Personas',
            ),
            'pt' => array(
                'Adulto'   => 'Adultos',
                'Criança'  => 'Crianças',
                'Bebê'     => 'Bebês',
                'Idoso'    => 'Idosos',
                'Menor'    => 'Menores',
                'Pessoa'   => 'Pessoas',
            ),
        );
        if (isset($map[$lang][$singular])) {
            return $map[$lang][$singular];
        }

        return $singular . 's';
    }

    /**
     * Etiquetas de campos de cada pasajero en emails.
     *
     * @param int $order_id ID del pedido.
     * @return array<string, string>
     */
    public static function get_passenger_field_labels_for_order($order_id)
    {
        return self::get_field_labels_for_language(self::get_order_saved_lang($order_id));
    }

    /**
     * Etiquetas del bloque de metadatos de cliente en emails.
     *
     * @param int $order_id ID del pedido.
     * @return array<string, string>
     */
    public static function get_email_customer_meta_labels_for_order($order_id)
    {
        return self::get_email_billing_extra_labels(self::get_order_saved_lang($order_id));
    }

    /**
     * Títulos de sección para emails según idioma del pedido.
     *
     * @param int $order_id ID del pedido.
     * @return array<string, string>
     */
    public static function get_email_section_strings_for_order($order_id)
    {
        return self::get_email_section_strings(self::get_order_saved_lang($order_id));
    }

    /**
     * Nombres de rol en títulos de formulario (p. ej. "Detalles del pasajero 2").
     *
     * @param string $lang es|en|pt
     * @return array<string, string>
     */
    private static function get_role_labels_for_language($lang)
    {
        $maps = array(
            'es' => array(
                'adult'  => 'pasajero',
                'child'  => 'niño',
                'baby'   => 'bebé',
                'senior' => 'jubilado',
                'menor'  => 'menor',
                'person' => 'persona',
            ),
            'en' => array(
                'adult'  => 'passenger',
                'child'  => 'child',
                'baby'   => 'baby',
                'senior' => 'senior',
                'menor'  => 'minor',
                'person' => 'person',
            ),
            'pt' => array(
                'adult'  => 'passageiro',
                'child'  => 'criança',
                'baby'   => 'bebê',
                'senior' => 'idoso',
                'menor'  => 'menor',
                'person' => 'pessoa',
            ),
        );

        return isset($maps[$lang]) ? $maps[$lang] : $maps['es'];
    }

    /**
     * Cadenas para el script inline del checkout.
     *
     * @return array<string, mixed>
     */
    private static function get_passenger_js_i18n()
    {
        $lang = self::get_passenger_ui_language();
        $l    = self::get_role_labels_for_language($lang);

        $strings = array(
            'es' => array(
                'detailsFirstPassenger' => 'Detalles del pasajero 1',
                'detailsForPassenger'   => 'Detalles del {type} {index}',
                'labelFirstName'        => 'Nombre',
                'labelLastName'         => 'Apellido',
                'labelDni'              => '(DNI/Pasaporte/Otros)',
                'labelBirthDate'        => 'Fecha de Nacimiento',
                'labelDietary'          => 'Restricción Alimentaria (especificar)',
                'requiredTitle'         => 'obligatorio',
                'autofillBilling'       => 'Autocompletar con datos de facturación',
                'passengersHeading'     => 'Completá los datos de los pasajeros',
                'passengersFor'         => 'Pasajeros para: {name}',
                'passengersForDate'     => 'Pasajeros para: {name} ({date})',
                'accordionAria'         => 'Desplegar u ocultar datos de pasajeros: {tour}',
            ),
            'en' => array(
                'detailsFirstPassenger' => 'Passenger 1 details',
                'detailsForPassenger'   => 'Details for {type} {index}',
                'labelFirstName'        => 'First name',
                'labelLastName'         => 'Last name',
                'labelDni'              => '(ID / Passport / Other)',
                'labelBirthDate'        => 'Date of birth',
                'labelDietary'          => 'Dietary restriction (specify)',
                'requiredTitle'         => 'required',
                'autofillBilling'       => 'Autofill with billing details',
                'passengersHeading'     => 'Complete passenger details',
                'passengersFor'         => 'Passengers for: {name}',
                'passengersForDate'     => 'Passengers for: {name} ({date})',
                'accordionAria'         => 'Show or hide passenger details: {tour}',
            ),
            'pt' => array(
                'detailsFirstPassenger' => 'Detalhes do passageiro 1',
                'detailsForPassenger'   => 'Detalhes do {type} {index}',
                'labelFirstName'        => 'Nome',
                'labelLastName'         => 'Sobrenome',
                'labelDni'              => '(Documento / Passaporte / Outro)',
                'labelBirthDate'        => 'Data de nascimento',
                'labelDietary'          => 'Restrição alimentar (especificar)',
                'requiredTitle'         => 'obrigatório',
                'autofillBilling'       => 'Preencher com os dados de faturação',
                'passengersHeading'     => 'Preencha os dados dos passageiros',
                'passengersFor'         => 'Passageiros para: {name}',
                'passengersForDate'     => 'Passageiros para: {name} ({date})',
                'accordionAria'         => 'Mostrar ou ocultar dados dos passageiros: {tour}',
            ),
        );

        return array(
            'lang'           => $lang,
            'slugLabels'     => $l,
            'synonymsToSlug' => self::get_type_name_to_slug_mapping(),
            'strings'        => isset($strings[$lang]) ? $strings[$lang] : $strings['es'],
        );
    }

    /**
     * Obtiene el mapeo de nombres de tipos a slugs.
     *
     * @return array Array asociativo con nombres normalizados como claves y slugs como valores.
     */
    private static function get_type_name_to_slug_mapping()
    {
        return array(
            'adulto' => 'adult',
            'adultos' => 'adult',
            'niño' => 'child',
            'niños' => 'child',
            'menor' => 'child',
            'menores' => 'child',
            'bebé' => 'baby',
            'bebés' => 'baby',
            'bebe' => 'baby',
            'bebes' => 'baby',
            'jubilado' => 'senior',
            'jubilados' => 'senior',
            'adult' => 'adult',
            'adults' => 'adult',
            'child' => 'child',
            'children' => 'child',
            'kid' => 'child',
            'kids' => 'child',
            'baby' => 'baby',
            'babies' => 'baby',
            'infant' => 'baby',
            'infants' => 'baby',
            'toddler' => 'baby',
            'toddlers' => 'baby',
            'senior' => 'senior',
            'seniors' => 'senior',
            'elder' => 'senior',
            'elders' => 'senior',
            'pensioner' => 'senior',
            'pensioners' => 'senior',
            'criança' => 'child',
            'crianca' => 'child',
            'crianças' => 'child',
            'criancas' => 'child',
            'bebê' => 'baby',
            'bebês' => 'baby',
            'idoso' => 'senior',
            'idosos' => 'senior',
        );
    }

    /**
     * Obtiene el mapeo de slugs a nombres para mostrar.
     *
     * @return array Array asociativo con slugs como claves y nombres como valores.
     */
    public static function get_type_slug_to_label_mapping()
    {
        return array(
            'adult' => 'Adulto',
            'child' => 'Niño',
            'baby'  => 'Bebé',
            'senior' => 'Jubilado',
            'menor' => 'Menor',
        );
    }

    /**
     * Inicializa los hooks relacionados con pasajeros.
     *
     * @return void
     */
    public static function init()
    {
        add_action('woocommerce_checkout_create_order_line_item', [__CLASS__, 'store_passenger_line_key_on_order_item'], 10, 4);
        // El modo (pasajeros en el checkout o después del pago) depende del theme: se decide en `init`.
        add_action('init', [__CLASS__, 'register_mode_hooks'], 5);
    }

    /**
     * Modo checkout (histórico): formulario de pasajeros dentro del checkout.
     * Modo post_payment: ver Checkout_LaukeTours_Passengers_Post_Payment y CAMBIOS.md.
     *
     * @return void
     */
    public static function register_mode_hooks()
    {
        if (Checkout_LaukeTours_Passengers_Post_Payment::is_enabled()) {
            Checkout_LaukeTours_Passengers_Post_Payment::init();
            return;
        }
        add_action('woocommerce_after_checkout_billing_form', [__CLASS__, 'add_passenger_quantity_fields']);
        add_action('woocommerce_checkout_process', [__CLASS__, 'validate_additional_passenger_fields']);
        add_action('woocommerce_checkout_update_order_meta', [__CLASS__, 'save_additional_passenger_fields']);
        add_action('wp_footer', [__CLASS__, 'add_passenger_quantity_script']);
    }

    /**
     * Guarda la clave de línea del carrito en el ítem del pedido para leer pasajeros por reserva.
     *
     * @param WC_Order_Item_Product $item
     * @param string               $cart_item_key
     * @param array                $values
     * @param WC_Order             $order
     * @return void
     */
    public static function store_passenger_line_key_on_order_item($item, $cart_item_key, $values, $order)
    {
        unset($order);

        $item->add_meta_data(self::ORDER_ITEM_PASSENGER_LINE_KEY_META, $cart_item_key, true);

        if (!self::should_collect_passengers_for_cart_item($values)) {
            $item->add_meta_data(self::ORDER_ITEM_SKIP_PASSENGERS_META, 'yes', true);
        }
    }

    /**
     * Calcula la cantidad de pasajeros para cada producto.
     *
     * @return void
     */
    /**
     * Mapea el nombre de un tipo de persona a su slug.
     *
     * @param string $person_type_name Nombre del tipo de persona.
     * @return string Slug del tipo de persona.
     */
    public static function map_person_type_to_slug($person_type_name)
    {
        $normalized = mb_strtolower(trim($person_type_name));
        $mapping = self::get_type_name_to_slug_mapping();
        
        // Buscar coincidencia exacta
        if (isset($mapping[$normalized])) {
            return $mapping[$normalized];
        }
        
        // Buscar coincidencia parcial (para casos como "Menores (hasta 16 años)")
        foreach ($mapping as $key => $slug) {
            if (strpos($normalized, $key) !== false) {
                return $slug;
            }
        }
        
        // Si no hay coincidencia, generar un slug desde el nombre
        $slug = sanitize_title($normalized);
        // Limpiar el slug para que sea más legible
        $slug = preg_replace('/[^a-z0-9-]/', '', $slug);
        return $slug ?: 'person';
    }

    public static function add_passenger_quantity_fields()
    {
        foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item) {
            if (!self::should_collect_passengers_for_cart_item($cart_item)) {
                continue;
            }

            $field_prefix = $cart_item_key;
            $product_id = $cart_item['product_id'];
            
            // Obtener tipos de persona desde el carrito
            $person_types = [];
            if (!empty($cart_item['yith_booking_data']['person_types']) && is_array($cart_item['yith_booking_data']['person_types'])) {
                foreach ($cart_item['yith_booking_data']['person_types'] as $type_id => $quantity) {
                    if ($quantity > 0) {
                        $person_type_post = get_post($type_id);
                        if ($person_type_post) {
                            $type_name = $person_type_post->post_title;
                            $type_slug = self::map_person_type_to_slug($type_name);
                            $person_types[$type_slug] = [
                                'name' => $type_name,
                                'quantity' => $quantity,
                            ];
                        }
                    }
                }
            }
            
            // Si no hay tipos desde booking, usar los tipos por defecto (solo como respaldo)
            if (empty($person_types)) {
                $default_types = self::get_default_passenger_types();
                foreach ($default_types as $slug => $name) {
                    $person_types[$slug] = ['name' => $name, 'quantity' => 0];
                }
            }

            // Generar campos ocultos para cada tipo de persona
            foreach ($person_types as $type_slug => $type_data) {
                echo '<input type="hidden" id="' . esc_attr($field_prefix . '_' . $type_slug . '_quantity') . '" name="' . esc_attr($field_prefix . '_' . $type_slug . '_quantity') . '" value="0">';
            }

            // Generar script dinámico para calcular cantidades
            $type_slugs = array_keys($person_types);
            $selectors = array_map(function($slug) use ($field_prefix) {
                return '#fields_container_' . $field_prefix . '_' . $slug;
            }, $type_slugs);
            $line_key_json = wp_json_encode($field_prefix);
            $first_slug = !empty($type_slugs) ? $type_slugs[0] : '';
            
            echo '<script>
                jQuery(document).ready(function($) {
                    function calculateQuantities(lineKey) {
                        var typeSlugs = ' . wp_json_encode($type_slugs) . ';
                        typeSlugs.forEach(function(typeSlug) {
                            let groups = $("#fields_container_" + lineKey + "_" + typeSlug + " div[id$=\'_fields\']");
                            let count = groups.length;
                            $("#" + lineKey + "_" + typeSlug + "_quantity").val(count);
                        });
                    }

                    let lineKey = ' . $line_key_json . ';
                    let interval = setInterval(function() {
                        if ($("#fields_container_" + lineKey + "_' . esc_js($first_slug) . '").length > 0) {
                            calculateQuantities(lineKey);
                            clearInterval(interval);
                        }
                    }, 100);

                    $("' . implode(', ', $selectors) . '").on("change", "div[id$=\'_fields\']", function() {
                        calculateQuantities(lineKey);
                    });
                });
            </script>';
        }
    }

    /**
     * Valida los campos adicionales de pasajeros.
     *
     * @return void
     */
    public static function validate_additional_passenger_fields()
    {
        $ui_lang             = self::get_passenger_ui_language();
        $fieldTranslations   = self::get_field_labels_for_language($ui_lang);
        $type_translations   = self::get_type_labels_for_language($ui_lang);

        // Validación de campos generales
        $fields = array(
            'billing_hotel'       => __('Hotel - Alojamiento', 'woocommerce'),
            'billing_nationality' => __('Nacionalidad', 'woocommerce'),
            'billing_residence'   => __('Lugar de Residencia', 'woocommerce'),
        );

        foreach ($fields as $field => $label) {
            if (empty($_POST[$field])) {
                wc_add_notice(sprintf(__('Por favor complete el campo %1$s.', 'woocommerce'), $label), 'error');
            }
        }

        // Crear un mapa de índices para los `productKey`
        $productIndexMap = [];
        $currentIndex = 1;

        $prefix_pattern = self::get_passenger_field_prefix_regex_fragment();

        foreach ($_POST as $key => $value) {
            if (preg_match('/^(' . $prefix_pattern . ')_([a-z0-9-]+)_(\d+)_(.+)$/', $key, $matches)) {
                $productKey = $matches[1];

                if (!isset($productIndexMap[$productKey])) {
                    $productIndexMap[$productKey] = $currentIndex++;
                }
            }
        }

        foreach ($_POST as $key => $value) {
            if (preg_match('/^(' . $prefix_pattern . ')_([a-z0-9-]+)_(\d+)_(.+)$/', $key, $matches)) {
                $productKey = $matches[1];
                $type       = $matches[2]; // Tipo de pasajero (puede ser adult, child, baby, senior, menor, etc.)
                $index      = $matches[3]; // Índice del pasajero
                $fieldName  = $matches[4]; // Nombre del campo (first_name, last_name, dni, etc.)

                $translatedField = isset($fieldTranslations[$fieldName]) ? $fieldTranslations[$fieldName] : $fieldName;

                $translatedType = isset($type_translations[$type]) ? $type_translations[$type] : ucfirst(str_replace('-', ' ', $type));

                // Obtener el índice del tour
                $tourIndex = isset($productIndexMap[$productKey]) ? $productIndexMap[$productKey] : $productKey;

                // Validar que los campos requeridos estén completos
                if (empty($value)) {
                    wc_add_notice(
                        sprintf(
                            __('Por favor complete el campo %s para el %s %d del Tour %d.', 'woocommerce'),
                            $translatedField,
                            $translatedType,
                            $index,
                            $tourIndex
                        ),
                        'error'
                    );
                }
            }
        }
    }

    /**
     * Guarda los campos adicionales de pasajeros.
     *
     * @param int $order_id ID del pedido.
     * @return void
     */
    public static function save_additional_passenger_fields($order_id)
    {
        update_post_meta((int) $order_id, self::ORDER_UI_LANG_META, self::get_passenger_ui_language());

        foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item) {
            $field_prefix = $cart_item_key;

            if (!is_string($field_prefix) || $field_prefix === '' || !self::should_collect_passengers_for_cart_item($cart_item)) {
                continue;
            }

            $passenger_types = [];
            foreach ($_POST as $key => $value) {
                if (preg_match('/^' . preg_quote($field_prefix, '/') . '_([a-z0-9-]+)_quantity$/', $key, $matches)) {
                    $passenger_types[] = $matches[1];
                }
            }

            if (empty($passenger_types)) {
                $passenger_types = array_keys(self::get_default_passenger_types());
            }

            foreach ($passenger_types as $type) {
                $field_key = $field_prefix . '_' . $type . '_quantity';
                $num_passengers = isset($_POST[$field_key]) ? intval($_POST[$field_key]) : 0;

                if ($num_passengers === 0) {
                    foreach ($_POST as $key => $value) {
                        if (preg_match('/^' . preg_quote($field_prefix, '/') . '_' . preg_quote($type, '/') . '_\d+_first_name$/', $key)) {
                            $num_passengers++;
                        }
                    }
                }

                update_post_meta($order_id, $field_key, $num_passengers);

                for ($i = 1; $i <= $num_passengers; $i++) {
                    $fields = array('first_name', 'last_name', 'dni', 'birth_date', 'dietary_restrictions');
                    foreach ($fields as $field) {
                        $field_name = $field_prefix . '_' . $type . '_' . $i . '_' . $field;
                        if (!empty($_POST[$field_name])) {
                            $value = sanitize_text_field($_POST[$field_name]);
                            update_post_meta($order_id, $field_name, $value);
                        }
                    }
                }
            }
        }
    }

    /**
     * Agrega el script JavaScript para manejar los campos de pasajeros.
     *
     * @return void
     */
    public static function add_passenger_quantity_script()
    {
        if (is_checkout()) {
            $pass_i18n = wp_json_encode(self::get_passenger_js_i18n(), JSON_UNESCAPED_UNICODE);
        ?>
            <script type="text/javascript">window.checkoutLaukeToursPassengersI18n=<?php echo $pass_i18n; ?>;</script>
            <script type="text/javascript">
                jQuery(function($) {
                    var T = window.checkoutLaukeToursPassengersI18n || {};
                    var S = T.strings || {};
                    var syn = T.synonymsToSlug || {};
                    var names = T.slugLabels || {};

                    function labelForSlug(slug) {
                        return names[slug] || names.person || slug;
                    }

                    function normalizeForLabelMatch(str) {
                        var lower = str.toLowerCase();
                        try {
                            return lower.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
                        } catch (e) {
                            return lower;
                        }
                    }

                    function mapPersonTypeName(typeName) {
                        var normalized = typeName.toLowerCase().trim();
                        var nfd = normalizeForLabelMatch(normalized);
                        if (syn[normalized]) {
                            var slug0 = syn[normalized];
                            return { slug: slug0, name: labelForSlug(slug0) };
                        }
                        for (var key in syn) {
                            if (!Object.prototype.hasOwnProperty.call(syn, key)) {
                                continue;
                            }
                            if (normalized.indexOf(key) !== -1 || nfd.indexOf(normalizeForLabelMatch(key)) !== -1) {
                                var slug1 = syn[key];
                                return { slug: slug1, name: labelForSlug(slug1) };
                            }
                        }
                        var slug = normalized.replace(/[^a-z0-9]/g, '-').replace(/-+/g, '-').replace(/^-|-$/g, '');
                        return { slug: slug || 'person', name: typeName };
                    }

                    function formatDetailsTitle(typeDisplayName, index) {
                        return (S.detailsForPassenger || '').replace('{type}', typeDisplayName).replace('{index}', String(index));
                    }

                    function updatePassengerFields(type, productKey, quantity) {
                        var fieldsContainer = $('#fields_container_' + productKey + '_' + type);
                        fieldsContainer.empty();

                        if (quantity <= 0) {
                            return;
                        }

                        var typeDisplayName = names[type] || labelForSlug(type) || type;
                        var req = S.requiredTitle || '';
                        var lf = S.labelFirstName || '';
                        var ll = S.labelLastName || '';
                        var ld = S.labelDni || '';
                        var lb = S.labelBirthDate || '';
                        var ldi = S.labelDietary || '';
                        var df = S.detailsFirstPassenger || '';
                        var aut = S.autofillBilling || '';

                        if (type === 'adult' && quantity > 0) {
                            var firstName = $('#billing_first_name').val() || '';
                            var lastName = $('#billing_last_name').val() || '';
                            var dni = $('#crp_afip_document_number').val() || '';

                            var fieldHtml = `
                <div id="${productKey}_${type}_1_fields">
                    <h4>${df}</h4>
                    <p class="form-row form-row-first">
                        <label for="${productKey}_${type}_1_first_name">${lf} <abbr class="required" title="${req}">*</abbr></label>
                        <input type="text" value="${firstName}" class="input-text" name="${productKey}_${type}_1_first_name" id="${productKey}_${type}_1_first_name" />
                    </p>
                    <p class="form-row form-row-last">
                        <label for="${productKey}_${type}_1_last_name">${ll} <abbr class="required" title="${req}">*</abbr></label>
                        <input type="text" value="${lastName}" class="input-text" name="${productKey}_${type}_1_last_name" id="${productKey}_${type}_1_last_name" />
                    </p>
                    <p class="form-row form-row-first">
                        <label for="${productKey}_${type}_1_dni">${ld} <abbr class="required" title="${req}">*</abbr></label>
                        <input type="text" class="input-text" name="${productKey}_${type}_1_dni" id="${productKey}_${type}_1_dni" />
                    </p>
                    <p class="form-row form-row-last">
                        <label for="${productKey}_${type}_1_birth_date">${lb} <abbr class="required" title="${req}">*</abbr></label>
                        <input type="date" class="input-text" name="${productKey}_${type}_1_birth_date" id="${productKey}_${type}_1_birth_date" />
                    </p>
                    <p class="form-row form-row-wide">
                        <label for="${productKey}_${type}_1_dietary_restrictions">${ldi} <abbr class="required" title="${req}">*</abbr></label>
                        <input type="text" class="input-text" name="${productKey}_${type}_1_dietary_restrictions" id="${productKey}_${type}_1_dietary_restrictions" />
                    </p>
                                    <button type="button" class="autofill-billing" data-target="${productKey}_${type}_1">${aut}</button>

                </div>`;
                            fieldsContainer.append(fieldHtml);

                            for (var i = 2; i <= quantity; i++) {
                                generatePassengerFieldHtml(fieldsContainer, type, productKey, i, typeDisplayName);
                            }
                        } else {
                            for (var i = 1; i <= quantity; i++) {
                                generatePassengerFieldHtml(fieldsContainer, type, productKey, i, typeDisplayName);
                            }
                        }
                    }

                    jQuery(document).on('click', '.autofill-billing', function() {
                        var target = $(this).data('target');
                        var billingFirstName = $('#billing_first_name').val();
                        var billingLastName = $('#billing_last_name').val();
                        var dni = $('#crp_afip_document_number').val();
                        var billingBirthDate = $('#billing_birth_date').val();

                        $('#' + target + '_first_name').val(billingFirstName);
                        $('#' + target + '_last_name').val(billingLastName);
                        $('#' + target + '_dni').val(dni);
                        $('#' + target + '_birth_date').val(billingBirthDate);
                    });

                    function generatePassengerFieldHtml(container, type, productKey, index, typeDisplayName) {
                        var displayName = typeDisplayName || names[type] || type;
                        var h4 = formatDetailsTitle(displayName, index);
                        var req = S.requiredTitle || '';
                        var lf = S.labelFirstName || '';
                        var ll = S.labelLastName || '';
                        var ld = S.labelDni || '';
                        var lb = S.labelBirthDate || '';
                        var ldi = S.labelDietary || '';
                        var fieldHtml = '<div id="' + productKey + '_' + type + '_' + index + '_fields" style="margin-top: 20px;">' +
                            '<h4>' + h4 + '</h4>' +
                            '<p class="form-row form-row-first"><label for="' + productKey + '_' + type + '_' + index + '_first_name">' + lf + ' <abbr class="required" title="' + req + '">*</abbr></label>' +
                            '<input type="text" class="input-text" name="' + productKey + '_' + type + '_' + index + '_first_name" id="' + productKey + '_' + type + '_' + index + '_first_name" /></p>' +
                            '<p class="form-row form-row-last"><label for="' + productKey + '_' + type + '_' + index + '_last_name">' + ll + ' <abbr class="required" title="' + req + '">*</abbr></label>' +
                            '<input type="text" class="input-text" name="' + productKey + '_' + type + '_' + index + '_last_name" id="' + productKey + '_' + type + '_' + index + '_last_name" /></p>' +
                            '<p class="form-row form-row-first"><label for="' + productKey + '_' + type + '_' + index + '_dni">' + ld + ' <abbr class="required" title="' + req + '">*</abbr></label>' +
                            '<input type="text" class="input-text" name="' + productKey + '_' + type + '_' + index + '_dni" id="' + productKey + '_' + type + '_' + index + '_dni" /></p>' +
                            '<p class="form-row form-row-last"><label for="' + productKey + '_' + type + '_' + index + '_birth_date">' + lb + ' <abbr class="required" title="' + req + '">*</abbr></label>' +
                            '<input type="date" class="input-text" name="' + productKey + '_' + type + '_' + index + '_birth_date" id="' + productKey + '_' + type + '_' + index + '_birth_date" /></p>' +
                            '<p class="form-row form-row-wide"><label for="' + productKey + '_' + type + '_' + index + '_dietary_restrictions">' + ldi + ' <abbr class="required" title="' + req + '">*</abbr></label>' +
                            '<input type="text" class="input-text" name="' + productKey + '_' + type + '_' + index + '_dietary_restrictions" id="' + productKey + '_' + type + '_' + index + '_dietary_restrictions" /></p>' +
                            '</div>';
                        container.append(fieldHtml);
                    }

                    function isNonPersonVariationLabel(label) {
                        if (!label) {
                            return true;
                        }
                        var trimmed = label.trim();
                        var t = trimmed.toLowerCase();
                        var a = normalizeForLabelMatch(trimmed);
                        var shortLabel = a.replace(/[^a-z0-9]/g, '');
                        if (shortLabel === 'de' || shortLabel === 'ate' || shortLabel === 'to' || shortLabel === 'from' || shortLabel === 'until' || shortLabel === 'a') {
                            return true;
                        }
                        if (t.indexOf('de:') !== -1 || t.indexOf('a:') !== -1) {
                            return true;
                        }
                        if (a.indexOf('duracion') !== -1 || a.indexOf('duration') !== -1
                            || t.indexOf('duración') !== -1 || t.indexOf('duração') !== -1) {
                            return true;
                        }
                        if (t.indexOf('precio') !== -1 || a.indexOf('preco') !== -1 || t.indexOf('preço') !== -1) {
                            return true;
                        }
                        if (t.indexOf('total') !== -1) {
                            return true;
                        }
                        if (a.indexOf('from:') !== -1 || a.indexOf('to:') !== -1 || a.indexOf('ate:') !== -1) {
                            return true;
                        }
                        return false;
                    }

                    function getCartItemsData() {
                        var cartItems = [];
                        var counter = 1;

                        $('.cart_item').each(function() {
                            var $line = $(this);
                            var $meta = $line.find('[data-cart-item-key]').first();
                            if ($meta.length && String($meta.data('skip-passengers')) === '1') {
                                return;
                            }

                            var productKey = $meta.data('cart-item-key')
                                || $line.find('[data-product-id]').data('product-id');
                            var productName = $line.find('.product-name').text().trim();
                            
                            // Detectar dinámicamente todos los tipos de persona desde las variaciones
                            var quantities = {};
                            var typeMap = {}; // Mapeo de slugs a nombres originales
                            
                            $(this).find('.variation dt').each(function() {
                                var $dt = $(this);
                                var rawDt = $dt.text().trim();
                                var typeName = rawDt.replace(':', '').trim();
                                
                                if (isNonPersonVariationLabel(rawDt) || isNonPersonVariationLabel(typeName)) {
                                    return;
                                }
                                
                                var quantity = parseInt($dt.next('dd').text().trim()) || 0;
                                
                                if (quantity > 0) {
                                    var mapped = mapPersonTypeName(typeName);
                                    var slug = mapped.slug;
                                    
                                    // Si ya existe este slug, sumar las cantidades (por si hay duplicados)
                                    if (quantities[slug]) {
                                        quantities[slug] += quantity;
                                    } else {
                                        quantities[slug] = quantity;
                                        typeMap[slug] = mapped.name;
                                    }
                                }
                            });

                            cartItems.push({
                                key: productKey,
                                name: productName,
                                quantities: quantities,
                                typeMap: typeMap
                            });
                        });
                        return cartItems;
                    }

                    function bindTwoInputs(input1, input2) {
                        $(input1).keyup(function() {
                            $(input2).val($(this).val());
                        });
                        $(input2).keyup(function() {
                            $(input1).val($(this).val());
                        });
                    }

                    var $passengersRoot = $(
                        '<div id="lauke-passengers-checkout-wrap" class="lauke-passengers-checkout">' +
                        '<div id="passenger_header" class="lauke-passengers-checkout__heading">' +
                        '<h3 class="lauke-passengers-checkout__title">' + (S.passengersHeading || '') + '</h3>' +
                        '</div></div>'
                    );
                    $('#customer_details').after($passengersRoot);

                    var cartItems = getCartItemsData();

                    if (!cartItems.length) {
                        $passengersRoot.remove();
                        return;
                    }

                    cartItems.forEach(function(item) {
                        // Limpia el texto de item.name para extraer solo el nombre y la fecha
                        let cleanedName = item.name.replace(/\s+/g, ' ').trim(); // Reemplaza múltiples espacios y elimina saltos de línea
                        let shortName = cleanedName.split(" × ")[0].trim(); // Toma solo la parte antes de "×"

                        // De … Até:/Ate: (PT) | De … A: (ES, A mayúscula para no casar "a:" dentro de "Para:", "Data:", etc.) | From … To:
                        let tourDateMatch = cleanedName.match(/De:\s*(.+?)\s+Até\s*:/i)
                            || cleanedName.match(/De:\s*(.+?)\s+Ate\s*:/i)
                            || cleanedName.match(/De:\s*(.+?)\s+A\s*:/)
                            || cleanedName.match(/From:\s*(.+?)\s+(?:To|Until)\s*:/i);
                        let tourDate = (tourDateMatch && tourDateMatch[1]) ? tourDateMatch[1].trim() : '';

                        let displayText = tourDate
                            ? (S.passengersForDate || '').replace('{name}', shortName).replace('{date}', tourDate)
                            : (S.passengersFor || '').replace('{name}', shortName);

                        var ariaTour = (S.accordionAria || '').replace('{tour}', displayText);
                        var chevronSvg = '<span class="accordion-header__chevron" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" focusable="false" xmlns="http://www.w3.org/2000/svg"><path fill="currentColor" d="M7.41 8.59 12 13.17l4.59-4.58L18 10l-6 6-6-6 1.41-1.41z"/></svg></span>';

                        var container = $(
                            '<div id="passenger_fields_' + item.key + '" class="accordion-container">' +
                            '<button type="button" class="accordion-header" aria-expanded="false">' +
                            chevronSvg +
                            '<span class="accordion-header__text">' + displayText + '</span>' +
                            '</button>' +
                            '<div class="accordion-content" hidden>' +
                            '</div>' +
                            '</div>'
                        );
                        container.find('.accordion-header').attr('aria-label', ariaTour);

                        $passengersRoot.append(container);

                        // Los contenedores de los campos se añaden dinámicamente dentro del contenido del acordeón
                        var contentContainer = container.find('.accordion-content');
                        
                        // Crear contenedores y actualizar campos para cada tipo de pasajero detectado
                        for (var typeSlug in item.quantities) {
                            if (item.quantities.hasOwnProperty(typeSlug) && item.quantities[typeSlug] > 0) {
                                // Crear contenedor para este tipo de pasajero
                                $('<div id="fields_container_' + item.key + '_' + typeSlug + '"></div>').appendTo(contentContainer);
                                
                                // Actualizar el nombre para mostrar si está disponible
                                if (item.typeMap && item.typeMap[typeSlug]) {
                                    names[typeSlug] = item.typeMap[typeSlug];
                                }
                                
                                // Actualizar los campos dinámicos para este tipo de pasajero
                                updatePassengerFields(typeSlug, item.key, item.quantities[typeSlug]);
                            }
                        }
                    });

                    function setAccordionOpen($header, $content, open) {
                        $header.toggleClass('active', open);
                        $header.attr('aria-expanded', open ? 'true' : 'false');
                        if (open) {
                            $content.removeAttr('hidden').show();
                        } else {
                            $content.attr('hidden', 'hidden').hide();
                        }
                    }

                    $passengersRoot.on('click', '.accordion-header', function() {
                        var $header = $(this);
                        var $content = $header.next('.accordion-content');
                        var willOpen = !$header.hasClass('active');
                        if (willOpen) {
                            $header.addClass('active');
                            $header.attr('aria-expanded', 'true');
                            $content.removeAttr('hidden').slideDown(200);
                        } else {
                            $header.removeClass('active');
                            $header.attr('aria-expanded', 'false');
                            $content.slideUp(200, function() {
                                $content.attr('hidden', 'hidden');
                            });
                        }
                    });

                    $passengersRoot.on('keydown', '.accordion-header', function(e) {
                        if (e.key === 'Enter' || e.key === ' ') {
                            e.preventDefault();
                            $(this).trigger('click');
                        }
                    });

                    var $accordions = $passengersRoot.find('.accordion-container');
                    if ($accordions.length) {
                        var $first = $accordions.first();
                        setAccordionOpen($first.find('.accordion-header'), $first.find('.accordion-content'), true);
                    }
                });
            </script>
            <style>
                .lauke-passengers-checkout {
                    font-family: "Gotham", "Gotham A", "Gotham B", "Gotham SSm A", "Gotham SSm B", "Gotham Rounded", sans-serif;
                    margin-top: 20px;
                    box-sizing: border-box;
                    display: flex;
                    flex-direction: column;
                    width: 100%;
                    max-width: 100%;
                    min-width: 0;
                }

                #lauke-passengers-checkout-wrap h3.lauke-passengers-checkout__title {
                    font-family: inherit;
                    font-size: 22px !important;
                    font-weight: 500;
                    margin: 0 0 16px;
                    line-height: 1.3;
                }

                .lauke-passengers-checkout .accordion-container {
                    margin-bottom: 16px;
                    border-radius: var(--sections-border-radius, 3px);
                    overflow: hidden;
                    width: 100%;
                    max-width: 100%;
                    min-width: 0;
                    box-sizing: border-box;
                    align-self: stretch;
                    box-shadow: 0px 0px 3px 0px rgba(0, 0, 0, 0.5);
                }

                .lauke-passengers-checkout .accordion-header {
                    display: flex;
                    align-items: center;
                    gap: 14px;
                    width: 100%;
                    margin: 0;
                    padding: 16px 18px;
                    box-sizing: border-box;
                    border: none;
                    background: transparent;
                    color: var(--forms-fields-normal-color, #3a4450);
                    font-family: inherit;
                    font-size: 17px;
                    font-weight: 500;
                    line-height: 1.35;
                    text-align: left;
                    cursor: pointer;
                    transition: color 0.15s ease;
                    -webkit-appearance: none;
                    appearance: none;
                    border-radius: 0;
                }

                .lauke-passengers-checkout .accordion-header:focus {
                    outline: none;
                }

                .lauke-passengers-checkout .accordion-header:focus-visible {
                    outline: 2px solid var(--forms-fields-focus-color, #69727d);
                    outline-offset: 2px;
                }

                .lauke-passengers-checkout .accordion-header:hover {
                    color: var(--forms-fields-focus-color, #1a1f24);
                }

                .lauke-passengers-checkout .accordion-header__chevron {
                    flex-shrink: 0;
                    display: inline-flex;
                    color: var(--e-global-color-kadence1, #333);
                    transition: transform 0.2s ease;
                }

                .lauke-passengers-checkout .accordion-header.active .accordion-header__chevron {
                    transform: rotate(180deg);
                }

                .lauke-passengers-checkout .accordion-header__text {
                    flex: 1;
                    min-width: 0;
                }

                .lauke-passengers-checkout .accordion-content {
                    display: none;
                    padding: 18px;
                    background-color: #fff;
                    width: 100%;
                    max-width: 100%;
                    box-sizing: border-box;
                    overflow: hidden;
                    border-radius: 0;
                }

                .lauke-passengers-checkout .accordion-content::after {
                    content: "";
                    display: table;
                    clear: both;
                }

                .lauke-passengers-checkout .accordion-content h4 {
                    font-family: inherit;
                    font-size: 15px;
                    font-weight: 500;
                    margin: 0 0 12px;
                    color: var(--forms-fields-normal-color, #3a4450);
                }

                .lauke-passengers-checkout .accordion-content .form-row label {
                    font-family: inherit;
                    font-size: 14px;
                    font-weight: 500;
                }

                .lauke-passengers-checkout .accordion-container .form-row .input-text,
                .lauke-passengers-checkout .accordion-container .form-row select,
                .lauke-passengers-checkout .accordion-container .form-row textarea {
                    font-family: inherit;
                    font-weight: 400;
                    letter-spacing: normal;
                    display: block;
                    box-sizing: border-box;
                    width: 100%;
                    margin: 0;
                    line-height: normal;
                    height: auto;
                    background-color: #f9fafa;
                    border: none;
                    border-radius: var(--forms-fields-border-radius, var(--wc-form-border-radius, 0));
                    color: var(--forms-fields-normal-color, #69727d);
                    font-size: 14px;
                    padding: var(--forms-fields-padding, 16px);
                }

                .lauke-passengers-checkout .accordion-container .form-row input[type="date"].input-text {
                    min-height: calc(2 * var(--forms-fields-padding, 16px) + 1.25em);
                }

                .lauke-passengers-checkout .autofill-billing {
                    font-family: inherit;
                    font-size: 13px;
                    font-weight: 500;
                    margin-top: 8px;
                    padding: 10px 18px;
                    cursor: pointer;
                    border-radius: 9999px;
                    border: none;
                    background: var(--e-global-color-kadence1, #333);
                    color: #fff;
                }

                .lauke-passengers-checkout .autofill-billing:hover {
                    filter: brightness(0.92);
                }

                .elementor-widget-woocommerce-checkout-page .woocommerce h3:not(.lauke-passengers-checkout__title) {
                    font-size: inherit;
                }
            </style>
        <?php
        }
    }
}

