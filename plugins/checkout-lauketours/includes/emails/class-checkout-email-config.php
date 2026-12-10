<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Opciones y textos por defecto para los emails de confirmación (Lauke Tours & Actividades).
 * Se puede sobrescribir con get_option('checkout_lauketours_*').
 */
class Checkout_LaukeTours_Email_Config
{
    const OPT_PREFIX = 'checkout_lauketours_';

    /** Contenido de bloque: texto con saltos de línea (se muestra con nl2br o lista simple). */
    const BLOCK_MODE_PLAIN = 'plain';

    /** Contenido de bloque: HTML permitido (wp_kses). */
    const BLOCK_MODE_HTML = 'html';

    /** Bloque de imagen (medioteca). */
    const BLOCK_KIND_IMAGE = 'image';

    /** Bloque de texto plano (alias de modo). */
    const BLOCK_KIND_PLAIN = 'plain';

    /** Bloque HTML (alias de modo). */
    const BLOCK_KIND_HTML = 'html';

    /** Marcador opcional en el contenido: se reemplaza por teléfonos de guardia según el pedido. */
    const PLACEHOLDER_EMERGENCIAS_PEDIDO = '{emergencias_pedido}';

    /** Clave de meta en producto para IDs de productos upsell (array o string separado por comas). */
    const PRODUCT_UPSELL_META = '_lauke_upsell_product_ids';

    /** Clave de meta en producto para teléfono de guardia (día del tour). */
    const PRODUCT_GUARD_PHONE_META = '_lauke_guard_phone';

    /** Máximo de productos a mostrar en upsell en el email. */
    const UPSELL_MAX = 3;

    /** Ancho máximo del cuerpo del email WooCommerce (px). */
    const EMAIL_MAX_WIDTH = 600;

    /** Bloque en el cuerpo habitual (después de datos del pedido y pasajeros). */
    const BLOCK_POSITION_BODY = 'body';

    /** Bloque en lugar del logo global de WooCommerce (encabezado del email). */
    const BLOCK_POSITION_LOGO = 'logo';

    /** Bloque antes del resumen del pedido (intro / tabla de ítems). */
    const BLOCK_POSITION_HEADER = 'header';

    /** Bloque separador (después del resumen del pedido). */
    const BLOCK_POSITION_SEPARATOR = 'separator';

    /** Bloque al final (antes del pie de WooCommerce). */
    const BLOCK_POSITION_FOOTER = 'footer';

    /** Idiomas para contenido configurable del email (alineado con TranslatePress / checkout). */
    const EMAIL_LANG_CODES = array('es', 'en', 'pt');

    /**
     * Slugs de idioma soportados para bloques de email.
     *
     * @return string[]
     */
    public static function get_email_language_codes()
    {
        return self::EMAIL_LANG_CODES;
    }

    /**
     * Etiquetas para el selector en admin.
     *
     * @return array<string, string>
     */
    public static function get_email_language_labels()
    {
        return array(
            'es' => 'Español (por defecto)',
            'en' => 'English',
            'pt' => 'Português',
        );
    }

    /**
     * Ubicaciones del bloque dentro del template del email.
     *
     * @return array<string, string>
     */
    public static function get_block_position_labels()
    {
        return array(
            self::BLOCK_POSITION_LOGO      => __('Encabezado (reemplaza logo)', 'checkout-lauketours'),
            self::BLOCK_POSITION_HEADER      => __('Antes del resumen del pedido', 'checkout-lauketours'),
            self::BLOCK_POSITION_BODY        => __('Contenido (después de pasajeros y datos)', 'checkout-lauketours'),
            self::BLOCK_POSITION_SEPARATOR   => __('Separador (después del resumen del pedido)', 'checkout-lauketours'),
            self::BLOCK_POSITION_FOOTER      => __('Final del contenido (antes de dirección de facturación)', 'checkout-lauketours'),
        );
    }

    /**
     * @return string[]
     */
    public static function get_block_position_codes()
    {
        return array(
            self::BLOCK_POSITION_LOGO,
            self::BLOCK_POSITION_HEADER,
            self::BLOCK_POSITION_BODY,
            self::BLOCK_POSITION_SEPARATOR,
            self::BLOCK_POSITION_FOOTER,
        );
    }

    /**
     * @param string $position
     * @return string
     */
    public static function sanitize_block_position($position)
    {
        $position = sanitize_key((string) $position);
        if (!in_array($position, self::get_block_position_codes(), true)) {
            return self::BLOCK_POSITION_BODY;
        }

        return $position;
    }

    /**
     * @param string $width
     * @return string Ancho CSS (vacío = ancho completo del contenedor, máx. 600px).
     */
    public static function sanitize_block_image_width($width)
    {
        $width = trim((string) $width);
        if ($width === '' || $width === '100%') {
            return '';
        }
        if (preg_match('/^\d+(%|px)?$/i', $width)) {
            return strtolower($width);
        }

        return '';
    }

    /**
     * Un bloque vacío para el editor (repetidor).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function get_default_editor_block_row()
    {
        return array(
            array(
                'title'    => '',
                'content'  => '',
                'kind'     => self::BLOCK_KIND_PLAIN,
                'position' => self::BLOCK_POSITION_BODY,
            ),
        );
    }

    /**
     * @param array<int|string, mixed> $blocks
     * @return bool
     */
    public static function email_blocks_list_is_empty($blocks)
    {
        if (!is_array($blocks) || empty($blocks)) {
            return true;
        }
        foreach ($blocks as $b) {
            if (!is_array($b)) {
                continue;
            }
            if (!self::email_block_is_effectively_empty($b)) {
                return false;
            }
        }
        return true;
    }

    /**
     * @param array<string, mixed> $block
     * @return bool
     */
    public static function email_block_is_effectively_empty($block)
    {
        $kind = isset($block['kind']) ? sanitize_key((string) $block['kind']) : '';
        if ($kind === '' && isset($block['mode'])) {
            $kind = ($block['mode'] === self::BLOCK_MODE_HTML) ? self::BLOCK_KIND_HTML : self::BLOCK_KIND_PLAIN;
        }
        if ($kind === self::BLOCK_KIND_IMAGE) {
            $src = self::get_block_image_src($block);
            $title = isset($block['title']) ? trim((string) $block['title']) : '';
            return $src === '' && $title === '';
        }
        $title   = isset($block['title']) ? trim((string) $block['title']) : '';
        $content = isset($block['content']) ? trim((string) $block['content']) : '';

        return $title === '' && $content === '';
    }

    /**
     * Sanitiza el POST `lauke_email_blocks` (por idioma o formato plano heredado).
     *
     * @param array<string, mixed> $raw
     * @return array<string, array<int, array<string, mixed>>>
     */
    public static function sanitize_lauke_email_blocks_post($raw)
    {
        if (!is_array($raw)) {
            $raw = array();
        }
        $codes = self::get_email_language_codes();
        if (!empty($raw) && !array_key_exists('es', $raw)) {
            $legacy = self::sanitize_email_blocks_for_storage($raw);
            $out    = array();
            foreach ($codes as $i => $lg) {
                $out[$lg] = $i === 0 ? $legacy : array();
            }

            return $out;
        }
        $out = array();
        foreach ($codes as $lg) {
            $slice = isset($raw[$lg]) && is_array($raw[$lg]) ? $raw[$lg] : array();
            $out[$lg] = self::sanitize_email_blocks_for_storage($slice);
        }

        return $out;
    }

    /**
     * Bloques por idioma desde la base de datos (migra formato plano antiguo).
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    public static function get_email_blocks_by_lang()
    {
        $prefix = self::OPT_PREFIX;
        $raw    = get_option($prefix . 'email_blocks', false);
        if ($raw === false || !is_array($raw)) {
            return array(
                'es' => self::get_legacy_email_blocks(),
                'en' => array(),
                'pt' => array(),
            );
        }
        if (array_key_exists('es', $raw) && is_array($raw['es'])) {
            $out = array();
            foreach (self::get_email_language_codes() as $lg) {
                $slice = isset($raw[$lg]) && is_array($raw[$lg]) ? $raw[$lg] : array();
                $slice = self::maybe_migrate_old_block_shapes($slice);
                $out[$lg] = self::sanitize_email_blocks_for_storage($slice);
            }

            return self::maybe_merge_legacy_layout_images($out);
        }
        $flat = self::maybe_migrate_old_block_shapes($raw);

        return self::maybe_merge_legacy_layout_images(array(
            'es' => self::sanitize_email_blocks_for_storage($flat),
            'en' => array(),
            'pt' => array(),
        ));
    }

    /**
     * Migra la opción antigua `email_layout_images` a bloques tipo imagen en español.
     *
     * @param array<string, array<int, array<string, mixed>>> $by_lang
     * @return array<string, array<int, array<string, mixed>>>
     */
    private static function maybe_merge_legacy_layout_images($by_lang)
    {
        if (get_option(self::OPT_PREFIX . 'email_layout_images_merged', false)) {
            return $by_lang;
        }
        $raw = get_option(self::OPT_PREFIX . 'email_layout_images', null);
        if (!is_array($raw) || empty($raw)) {
            return $by_lang;
        }
        if (!isset($by_lang['es']) || !is_array($by_lang['es'])) {
            $by_lang['es'] = array();
        }
        foreach ($raw as $item) {
            if (!is_array($item)) {
                continue;
            }
            $image_id = isset($item['image_id']) ? absint($item['image_id']) : 0;
            if (!$image_id) {
                continue;
            }
            $by_lang['es'][] = array(
                'kind'      => self::BLOCK_KIND_IMAGE,
                'title'     => '',
                'position'  => self::sanitize_block_position(isset($item['position']) ? (string) $item['position'] : self::BLOCK_POSITION_SEPARATOR),
                'image_id'  => $image_id,
                'image_url' => (string) wp_get_attachment_url($image_id),
                'image_alt' => isset($item['image_alt']) ? sanitize_text_field((string) $item['image_alt']) : '',
                'caption'   => '',
                'link_url'  => isset($item['link_url']) ? esc_url_raw((string) $item['link_url']) : '',
                'width'     => self::sanitize_block_image_width(isset($item['width']) ? (string) $item['width'] : ''),
            );
        }
        $by_lang['es'] = self::sanitize_email_blocks_for_storage($by_lang['es']);
        update_option(self::OPT_PREFIX . 'email_layout_images_merged', true);
        delete_option(self::OPT_PREFIX . 'email_layout_images');

        return $by_lang;
    }

    /**
     * Bloques del email para un idioma concreto.
     *
     * @param string $lang es|en|pt
     * @return array<int, array<string, mixed>>
     */
    public static function get_email_blocks_for_lang($lang)
    {
        $codes = self::get_email_language_codes();
        if (!in_array($lang, $codes, true)) {
            $lang = 'es';
        }
        $by = self::get_email_blocks_by_lang();

        return isset($by[$lang]) ? $by[$lang] : array();
    }

    /**
     * Bloques según el idioma guardado en el pedido (fallback a español si vacío).
     *
     * @param WC_Order|null $order
     * @return array<int, array<string, mixed>>
     */
    public static function get_email_blocks_for_order($order)
    {
        $lang = 'es';
        if ($order && is_a($order, 'WC_Order')) {
            $lang = Checkout_LaukeTours_Passengers::get_order_saved_lang($order->get_id());
        }
        $blocks = self::get_email_blocks_for_lang($lang);
        if ($lang !== 'es' && self::email_blocks_list_is_empty($blocks)) {
            $blocks = self::get_email_blocks_for_lang('es');
        }

        if ($order && Checkout_LaukeTours_Passengers::is_gift_card_only_order($order)) {
            $blocks = self::gift_card_blocks($blocks, $lang, $order);
        }

        return $blocks;
    }

    /**
     * Fecha de envío programada de las gift cards por email del pedido (opción "send later" de YITH), o ''.
     *
     * @param WC_Order $order
     * @return string
     */
    private static function gift_card_send_date($order)
    {
        foreach ($order->get_items() as $item) {
            $date = (int) $item->get_meta('_ywgc_delivery_date');
            if ($date && array_filter(array_map('trim', (array) $item->get_meta('_ywgc_recipients')))) {
                $lang    = Checkout_LaukeTours_Passengers::get_order_saved_lang($order->get_id());
                $formats = array('es' => 'j \\d\\e F \\d\\e Y', 'en' => 'F j, Y', 'pt' => 'j \\d\\e F \\d\\e Y');

                return date_i18n(isset($formats[$lang]) ? $formats[$lang] : $formats['es'], $date);
            }
        }

        return '';
    }

    /**
     * Compra solo de gift cards: el primer bloque de texto con título ("¿Qué sucede ahora?", que habla de disponibilidad
     * y pick up) pasa a explicar la gift card, y sale el bloque de emergencias del día del tour. Imágenes y "¿Necesitás
     * ayuda?" quedan igual.
     *
     * YITH manda la tarjeta al destinatario cuando el pedido se paga, con copia oculta a quien compra. Mismo criterio que
     * el theme (lauke_order_payment_state): "Procesando" = pagado, salvo "Pago a gestionar con agente", que pide
     * "Completado" (filtro `lauke_offline_payment_methods`, 2026-11-19).
     *
     * @param array    $blocks
     * @param string   $lang es|en|pt
     * @param WC_Order $order
     * @return array
     */
    private static function gift_card_blocks($blocks, $lang, $order)
    {
        $offline = in_array($order->get_payment_method(), (array) apply_filters('lauke_offline_payment_methods', array('cod')), true);
        $paid    = $order->has_status('completed') || (!$offline && $order->has_status('processing'));
        $sent    = array(
            'es' => "Ya le enviamos la gift card por email a quien se la regalaste, con su código. A vos te llega una copia.\nPuede usarla en cualquier tour, traslado o servicio de Lauke Tours.\nEs válida por 1 año desde la fecha de compra.",
            'en' => "We have already emailed the gift card, with its code, to the person you gave it to. You will receive a copy.\nIt can be used on any Lauke Tours tour, transfer or service.\nIt is valid for 1 year from the date of purchase.",
            'pt' => "Já enviamos o gift card por e-mail, com o código, para quem você presenteou. Você recebe uma cópia.\nEle pode ser usado em qualquer passeio, traslado ou serviço da Lauke Tours.\nÉ válido por 1 ano a partir da data da compra.",
        );
        $texts = array(
            'es' => array(
                'title'   => '¿Qué sucede ahora?',
                'content' => "Cuando se acredite el pago, la gift card le llega por email a quien se la regalaste, con su código. A vos te llega una copia.\nPuede usarla en cualquier tour, traslado o servicio de Lauke Tours.\nEs válida por 1 año desde la fecha de compra.",
            ),
            'en' => array(
                'title'   => 'What happens now?',
                'content' => "Once the payment is confirmed, the gift card is emailed to the person you gave it to, with its code. You will receive a copy.\nIt can be used on any Lauke Tours tour, transfer or service.\nIt is valid for 1 year from the date of purchase.",
            ),
            'pt' => array(
                'title'   => 'E agora, o que vai acontecer?',
                'content' => "Quando o pagamento for confirmado, o gift card chega por e-mail para quem você presenteou, com o código. Você recebe uma cópia.\nEle pode ser usado em qualquer passeio, traslado ou serviço da Lauke Tours.\nÉ válido por 1 ano a partir da data da compra.",
            ),
        );
        // Entrega impresa ("la recibo yo"): la tarjeta le llega a quien compra, en PDF.
        $print = array(
            'es' => array(
                'pending' => "Cuando se acredite el pago, te enviamos la gift card en PDF, con su código, lista para imprimir o entregar en persona.\nPuede usarse en cualquier tour, traslado o servicio de Lauke Tours.\nEs válida por 1 año desde la fecha de compra.",
                'paid'    => "Te enviamos la gift card en PDF en otro email, con su código, lista para imprimir o entregar en persona.\nPuede usarse en cualquier tour, traslado o servicio de Lauke Tours.\nEs válida por 1 año desde la fecha de compra.",
            ),
            'en' => array(
                'pending' => "Once the payment is confirmed, we will send you the gift card as a PDF, with its code, ready to print or hand over in person.\nIt can be used on any Lauke Tours tour, transfer or service.\nIt is valid for 1 year from the date of purchase.",
                'paid'    => "We have sent you the gift card as a PDF in a separate email, with its code, ready to print or hand over in person.\nIt can be used on any Lauke Tours tour, transfer or service.\nIt is valid for 1 year from the date of purchase.",
            ),
            'pt' => array(
                'pending' => "Quando o pagamento for confirmado, enviaremos o gift card em PDF, com o código, pronto para imprimir ou entregar pessoalmente.\nEle pode ser usado em qualquer passeio, traslado ou serviço da Lauke Tours.\nÉ válido por 1 ano a partir da data da compra.",
                'paid'    => "Enviamos o gift card em PDF em outro e-mail, com o código, pronto para imprimir ou entregar pessoalmente.\nEle pode ser usado em qualquer passeio, traslado ou serviço da Lauke Tours.\nÉ válido por 1 ano a partir da data da compra.",
            ),
        );
        $text     = isset($texts[$lang]) ? $texts[$lang] : $texts['es'];
        if (Checkout_LaukeTours_Passengers::gift_cards_are_print($order)) {
            $p               = isset($print[$lang]) ? $print[$lang] : $print['es'];
            $text['content'] = $paid ? $p['paid'] : $p['pending'];
        } elseif ($date = self::gift_card_send_date($order)) {
            // Fecha de envío elegida (opción "send later" de YITH): YITH la manda ese día.
            $later = array(
                'es' => "La gift card le llega por email a quien se la regalaste el %s, el día que elegiste, con su código. A vos te llega una copia.\nPuede usarla en cualquier tour, traslado o servicio de Lauke Tours.\nEs válida por 1 año desde la fecha de compra.",
                'en' => "The gift card will be emailed to the person you gave it to on %s, the day you chose, with its code. You will receive a copy.\nIt can be used on any Lauke Tours tour, transfer or service.\nIt is valid for 1 year from the date of purchase.",
                'pt' => "O gift card chega por e-mail para quem você presenteou em %s, o dia que você escolheu, com o código. Você recebe uma cópia.\nEle pode ser usado em qualquer passeio, traslado ou serviço da Lauke Tours.\nÉ válido por 1 ano a partir da data da compra.",
            );
            $text['content'] = sprintf(isset($later[$lang]) ? $later[$lang] : $later['es'], $date);
        } elseif ($paid) {
            $text['content'] = isset($sent[$lang]) ? $sent[$lang] : $sent['es'];
        }
        $replaced = false;
        $out      = array();
        foreach ($blocks as $block) {
            $is_plain = is_array($block) && (!isset($block['kind']) || self::BLOCK_KIND_PLAIN === $block['kind']);
            if ($is_plain && false !== strpos((string) ($block['content'] ?? ''), self::PLACEHOLDER_EMERGENCIAS_PEDIDO)) {
                continue;
            }
            if ($is_plain && !$replaced && '' !== trim((string) ($block['title'] ?? ''))) {
                $block['title']   = $text['title'];
                $block['content'] = $text['content'];
                $replaced         = true;
            }
            $out[] = $block;
        }

        return $out;
    }

    /**
     * Bloques del pedido filtrados por ubicación en el template.
     *
     * @param WC_Order|null $order
     * @param string        $position logo|header|body|separator|footer
     * @return array<int, array<string, mixed>>
     */
    public static function get_email_blocks_for_order_position($order, $position)
    {
        $position = self::sanitize_block_position($position);
        $blocks   = self::get_email_blocks_for_order($order);
        $out      = array();
        foreach ($blocks as $block) {
            if (!is_array($block)) {
                continue;
            }
            $block_pos = isset($block['position'])
                ? self::sanitize_block_position((string) $block['position'])
                : self::BLOCK_POSITION_BODY;
            if ($block_pos === $position) {
                $out[] = $block;
            }
        }

        return $out;
    }

    /**
     * Opciones por defecto del email.
     *
     * @return array
     */
    public static function get_defaults()
    {
        return array(
            'custom_css'  => '',
            'guard_phone' => '',
        );
    }

    /**
     * Obtiene una opción con valor por defecto.
     *
     * @param string $key Clave sin prefijo.
     * @return mixed
     */
    public static function get_option($key)
    {
        $defaults = self::get_defaults();
        $full_key = self::OPT_PREFIX . $key;
        $value    = get_option($full_key, null);
        if ($value !== null && $value !== '') {
            return $value;
        }
        return isset($defaults[$key]) ? $defaults[$key] : null;
    }

    /**
     * IDs de productos upsell para un producto (tour). Máximo UPSELL_MAX.
     * Si el ID corresponde a una variación, se usa el producto padre (ahí está la meta).
     *
     * @param int $product_id ID del producto o variación.
     * @return int[]
     */
    public static function get_upsell_ids_for_product($product_id)
    {
        $product = wc_get_product($product_id);
        if ($product && $product->get_parent_id()) {
            $product_id = $product->get_parent_id();
        }
        $raw = get_post_meta($product_id, self::PRODUCT_UPSELL_META, true);
        if (is_string($raw)) {
            $raw = array_map('absint', array_filter(explode(',', $raw)));
        }
        if (!is_array($raw)) {
            return array();
        }
        return array_slice(array_map('absint', $raw), 0, self::UPSELL_MAX);
    }

    /**
     * Teléfono de guardia para un producto (tour). Si no tiene, devuelve el global.
     * Si el ID es de una variación, se usa el producto padre.
     *
     * @param int $product_id
     * @return string
     */
    public static function get_guard_phone_for_product($product_id)
    {
        $product = wc_get_product($product_id);
        if ($product && $product->get_parent_id()) {
            $product_id = $product->get_parent_id();
        }
        $phone = get_post_meta($product_id, self::PRODUCT_GUARD_PHONE_META, true);
        if (is_string($phone) && trim($phone) !== '') {
            return trim($phone);
        }
        return (string) self::get_option('guard_phone');
    }

    /**
     * Teléfonos de guardia por tour para un pedido. Clave: nombre del producto, valor: teléfono.
     *
     * @param WC_Order $order
     * @return array [ 'Nombre del tour' => '+54...', ... ]
     */
    public static function get_guard_phones_for_order($order)
    {
        $by_tour = array();
        foreach ($order->get_items() as $item) {
            $product_id   = $item->get_product_id();
            $product_name = $item->get_name();
            $phone        = self::get_guard_phone_for_product($product_id);
            if ($phone !== '') {
                $by_tour[$product_name] = $phone;
            }
        }
        return $by_tour;
    }

    /**
     * IDs de productos upsell para un pedido (todos los tours del pedido, sin duplicados, hasta UPSELL_MAX).
     *
     * @param WC_Order $order
     * @return int[]
     */
    public static function get_upsell_ids_for_order($order)
    {
        $ids = array();
        foreach ($order->get_items() as $item) {
            $pid = $item->get_product_id();
            foreach (self::get_upsell_ids_for_product($pid) as $uid) {
                if ($uid && !in_array($uid, $ids, true)) {
                    $ids[] = $uid;
                    if (count($ids) >= self::UPSELL_MAX) {
                        return $ids;
                    }
                }
            }
        }
        return $ids;
    }

    /**
     * Bloques del email de confirmación en español (compatibilidad; preferir get_email_blocks_for_lang / get_email_blocks_for_order).
     *
     * @return array<int, array{title: string, content: string, mode: string}>
     */
    public static function get_email_blocks()
    {
        return self::get_email_blocks_for_lang('es');
    }

    /**
     * Convierte bloques guardados con el formato antiguo (type bullets, whatsapp, etc.) al formato simple.
     *
     * @param array $blocks
     * @return array
     */
    private static function maybe_migrate_old_block_shapes($blocks)
    {
        if (empty($blocks) || !isset($blocks[0]) || !is_array($blocks[0])) {
            return $blocks;
        }
        $first = $blocks[0];
        if (!isset($first['type'])) {
            if (isset($first['kind'])) {
                return $blocks;
            }
            if (isset($first['mode'])) {
                return $blocks;
            }
        }

        $out = array();
        foreach ($blocks as $b) {
            if (!is_array($b)) {
                continue;
            }
            $type = isset($b['type']) ? sanitize_key($b['type']) : '';
            switch ($type) {
                case 'bullets':
                    $title = isset($b['title']) ? (string) $b['title'] : '';
                    $lines = isset($b['lines']) ? (string) $b['lines'] : '';
                    $lines = array_filter(array_map('trim', explode("\n", $lines)));
                    if (empty($lines)) {
                        break;
                    }
                    $lis = '';
                    foreach ($lines as $ln) {
                        $lis .= '<li style="margin-bottom: 6px;">' . esc_html($ln) . '</li>';
                    }
                    $html = '<ul style="margin: 0 0 20px; padding-left: 20px;">' . $lis . '</ul>';
                    $out[] = array(
                        'title'   => $title,
                        'content' => $html,
                        'kind'    => self::BLOCK_KIND_HTML,
                    );
                    break;
                case 'whatsapp':
                    $title     = isset($b['title']) ? (string) $b['title'] : '';
                    $body_text = isset($b['body_text']) ? (string) $b['body_text'] : '';
                    $number    = isset($b['number']) ? (string) $b['number'] : '';
                    $hours     = isset($b['hours']) ? (string) $b['hours'] : '';
                    $parts     = array();
                    if ($number !== '') {
                        $wa_link = 'https://wa.me/' . preg_replace('/[^0-9]/', '', $number);
                        $parts[] = esc_html($body_text) . ' <a href="' . esc_url($wa_link) . '" style="color: #25D366;">' . esc_html($number) . '</a>';
                    }
                    if ($hours !== '') {
                        $parts[] = 'Horario de atención: ' . esc_html($hours);
                    }
                    $out[] = array(
                        'title'   => $title,
                        'content' => '<p style="margin: 0 0 10px;">' . implode('<br>', $parts) . '</p>',
                        'kind'    => self::BLOCK_KIND_HTML,
                    );
                    break;
                case 'emergency_order':
                    $out[] = array(
                        'title'   => '',
                        'content' => self::PLACEHOLDER_EMERGENCIAS_PEDIDO,
                        'kind'    => self::BLOCK_KIND_PLAIN,
                    );
                    break;
                case 'paragraph':
                    $out[] = array(
                        'title'   => isset($b['title']) ? (string) $b['title'] : '',
                        'content' => isset($b['content']) ? (string) $b['content'] : '',
                        'kind'    => self::BLOCK_KIND_PLAIN,
                    );
                    break;
                case 'html':
                    $out[] = array(
                        'title'   => '',
                        'content' => isset($b['content']) ? (string) $b['content'] : '',
                        'kind'    => self::BLOCK_KIND_HTML,
                    );
                    break;
                default:
                    break;
            }
        }
        return !empty($out) ? $out : $blocks;
    }

    /**
     * Primera instalación o sin `email_blocks`: arma bloques desde opciones legacy en BD.
     *
     * @return array<int, array{title: string, content: string, mode: string}>
     */
    public static function get_legacy_email_blocks()
    {
        $defaults = self::get_defaults();
        $what     = get_option(self::OPT_PREFIX . 'what_now_lines', null);
        if (is_string($what) && $what !== '') {
            $lines_str = $what;
        } elseif (is_array($what) && !empty($what)) {
            $lines_str = implode("\n", $what);
        } else {
            $lines_str = implode("\n", array(
                'Nuestro equipo validará disponibilidad final.',
                'Te enviaremos el voucher oficial en las próximas 24 horas.',
                '24 hs antes del tour recibirás el horario exacto de pick up.',
            ));
        }

        $vh = (int) get_option(self::OPT_PREFIX . 'voucher_hours', 24);
        if ($vh <= 0) {
            $vh = 24;
        }
        $lines_str = str_replace('{voucher_hours}', (string) $vh, $lines_str);

        $head   = (string) (get_option(self::OPT_PREFIX . 'contact_heading', null) ?: '¿Necesitás ayuda?');
        $wa_txt = (string) (get_option(self::OPT_PREFIX . 'contact_whatsapp', null) ?: 'Nuestro equipo está disponible por WhatsApp');
        $wa_num = (string) get_option(self::OPT_PREFIX . 'whatsapp_number', '');
        $hours  = (string) get_option(self::OPT_PREFIX . 'whatsapp_hours', '');

        $contact_plain = '';
        if ($wa_num !== '') {
            $contact_plain .= $wa_txt . ' ' . $wa_num . "\n";
        }
        if ($hours !== '') {
            $contact_plain .= 'Horario de atención: ' . $hours . "\n";
        }

        return array(
            array(
                'title'   => '¿Qué sucede ahora?',
                'content' => $lines_str,
                'kind'    => self::BLOCK_KIND_PLAIN,
            ),
            array(
                'title'   => $head,
                'content' => trim($contact_plain),
                'kind'    => self::BLOCK_KIND_PLAIN,
            ),
            array(
                'title'   => '',
                'content' => self::PLACEHOLDER_EMERGENCIAS_PEDIDO,
                'kind'    => self::BLOCK_KIND_PLAIN,
            ),
        );
    }

    /**
     * Sanitiza bloques desde POST o almacenamiento.
     *
     * @param array $blocks
     * @return array<int, array{title: string, content: string, mode: string}>
     */
    public static function sanitize_email_blocks_for_storage($blocks)
    {
        if (!is_array($blocks)) {
            return array();
        }
        $out = array();
        foreach ($blocks as $b) {
            if (!is_array($b)) {
                continue;
            }
            $kind = isset($b['kind']) ? sanitize_key((string) $b['kind']) : '';
            if ($kind === '' && isset($b['mode'])) {
                $kind = ($b['mode'] === self::BLOCK_MODE_HTML) ? self::BLOCK_KIND_HTML : self::BLOCK_KIND_PLAIN;
            }
            if (!in_array($kind, array(self::BLOCK_KIND_PLAIN, self::BLOCK_KIND_HTML, self::BLOCK_KIND_IMAGE), true)) {
                $kind = self::BLOCK_KIND_PLAIN;
            }

            $title    = isset($b['title']) ? sanitize_text_field($b['title']) : '';
            $position = self::sanitize_block_position(isset($b['position']) ? (string) $b['position'] : self::BLOCK_POSITION_BODY);

            if ($kind === self::BLOCK_KIND_IMAGE) {
                $image_id = isset($b['image_id']) ? absint($b['image_id']) : 0;
                $image_url = isset($b['image_url']) ? esc_url_raw((string) $b['image_url']) : '';
                if ($image_id && $image_url === '') {
                    $image_url = self::get_block_image_src(array('kind' => self::BLOCK_KIND_IMAGE, 'image_id' => $image_id));
                }
                $out[] = array(
                    'kind'      => self::BLOCK_KIND_IMAGE,
                    'title'     => $title,
                    'position'  => $position,
                    'image_id'  => $image_id,
                    'image_url' => $image_url,
                    'image_alt' => isset($b['image_alt']) ? sanitize_text_field($b['image_alt']) : '',
                    'caption'   => isset($b['caption']) ? sanitize_textarea_field(wp_unslash((string) $b['caption'])) : '',
                    'link_url'  => isset($b['link_url']) ? esc_url_raw((string) $b['link_url']) : '',
                    'width'     => self::sanitize_block_image_width(isset($b['width']) ? (string) $b['width'] : ''),
                );
                continue;
            }

            if ($kind === self::BLOCK_KIND_HTML) {
                $content = isset($b['content']) ? wp_kses_post(wp_unslash((string) $b['content'])) : '';
            } else {
                $content = isset($b['content']) ? sanitize_textarea_field(wp_unslash((string) $b['content'])) : '';
            }
            $out[] = array(
                'title'    => $title,
                'content'  => $content,
                'kind'     => $kind,
                'position' => $position,
            );
        }
        return $out;
    }

    /**
     * URL final para un bloque imagen (adjunto o URL guardada).
     *
     * @param array<string, mixed> $block
     * @return string
     */
    public static function get_block_image_src($block)
    {
        if (!is_array($block) || (isset($block['kind']) ? $block['kind'] : '') !== self::BLOCK_KIND_IMAGE) {
            return '';
        }
        $id = isset($block['image_id']) ? absint($block['image_id']) : 0;
        if ($id) {
            $max   = (int) self::EMAIL_MAX_WIDTH;
            $sizes = array($max, 0);
            $u     = wp_get_attachment_image_url($id, $sizes);
            if (!is_string($u) || $u === '') {
                $u = wp_get_attachment_image_url($id, 'large');
            }
            if (!is_string($u) || $u === '') {
                $u = wp_get_attachment_url($id);
            }
            if (is_string($u) && $u !== '') {
                return $u;
            }
        }
        $url = isset($block['image_url']) ? trim((string) $block['image_url']) : '';
        return $url !== '' ? esc_url_raw($url) : '';
    }

    /**
     * Etiqueta para líneas de emergencia (legacy option o por defecto).
     *
     * @return string
     */
    public static function get_emergency_label_for_placeholder()
    {
        $l = get_option(self::OPT_PREFIX . 'emergency_label', null);
        if (is_string($l) && trim($l) !== '') {
            return trim($l);
        }
        return 'Emergencias el día del tour';
    }
}
