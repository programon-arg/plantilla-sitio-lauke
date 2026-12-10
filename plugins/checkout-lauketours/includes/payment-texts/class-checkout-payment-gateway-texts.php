<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Textos de métodos offline (BACS, COD) por idioma, alineado con TranslatePress / checkout.
 * La activación y datos de cuenta siguen en WooCommerce → Ajustes → Pagos.
 */
class Checkout_LaukeTours_Payment_Gateway_Texts
{
    const OPTION_KEY = 'checkout_lauketours_payment_gateway_texts';

    /** Slug de la pestaña de textos offline (misma pantalla que Lauke Tours - Email). */
    const ADMIN_TAB_PAYMENTS = 'payments';

    /** @var WC_Order|null */
    private static $runtime_order_context = null;

    /**
     * @return void
     */
    public static function init()
    {
        add_action('woocommerce_review_order_before_payment', [__CLASS__, 'inject_offline_gateway_strings'], 5);
        add_action('woocommerce_checkout_process', [__CLASS__, 'inject_offline_gateway_strings'], 1);

        add_action('woocommerce_thankyou_bacs', [__CLASS__, 'inject_for_thankyou_gateway'], 1, 1);
        add_action('woocommerce_thankyou_cod', [__CLASS__, 'inject_for_thankyou_gateway'], 1, 1);

        add_action('woocommerce_email_before_order_table', [__CLASS__, 'capture_order_context'], 1, 4);
        add_action('woocommerce_email_before_order_table', [__CLASS__, 'inject_offline_gateway_strings'], 5, 4);
        add_action('woocommerce_email_after_order_table', [__CLASS__, 'clear_order_context'], 9999, 4);

        add_action('woocommerce_before_pay_order_form', [__CLASS__, 'set_pay_order_context'], 1, 1);
        add_action('woocommerce_before_pay_order_form', [__CLASS__, 'inject_offline_gateway_strings'], 5, 1);
        add_action('woocommerce_after_pay_order_form', [__CLASS__, 'clear_order_context'], 9999);

        add_action('admin_init', [__CLASS__, 'redirect_legacy_payment_admin_page']);
    }

    /**
     * Compatibilidad: menú antiguo checkout-lauketours-payment-texts.
     *
     * @return void
     */
    public static function redirect_legacy_payment_admin_page()
    {
        if (!is_admin() || !isset($_GET['page'])) {
            return;
        }
        $page = sanitize_key(wp_unslash($_GET['page']));
        if ($page !== 'checkout-lauketours-payment-texts') {
            return;
        }
        if (!current_user_can('manage_woocommerce')) {
            return;
        }
        $args = array(
            'page'     => 'checkout-lauketours-email',
            'lauke_tab' => self::ADMIN_TAB_PAYMENTS,
        );
        if (isset($_GET['lauke_payment_lang'])) {
            $args['lauke_payment_lang'] = sanitize_key(wp_unslash($_GET['lauke_payment_lang']));
        }
        wp_safe_redirect(add_query_arg($args, admin_url('admin.php')));
        exit;
    }

    /**
     * Guarda textos BACS/COD desde el formulario (misma pantalla que el email).
     *
     * @return void
     */
    public static function maybe_save_payment_texts_from_post()
    {
        if (!isset($_POST['checkout_lauketours_payment_texts_save']) || !current_user_can('manage_woocommerce')) {
            return;
        }
        if (!check_admin_referer('checkout_lauketours_payment_texts')) {
            return;
        }
        $posted = isset($_POST['lauke_payment_gateway_texts']) && is_array($_POST['lauke_payment_gateway_texts'])
            ? wp_unslash($_POST['lauke_payment_gateway_texts'])
            : array();
        update_option(self::OPTION_KEY, self::sanitize_stored_texts($posted));
        $redirect_lang = 'es';
        if (isset($_POST['lauke_payment_admin_active_lang'])) {
            $try_r = sanitize_key(wp_unslash($_POST['lauke_payment_admin_active_lang']));
            if (in_array($try_r, Checkout_LaukeTours_Email_Config::get_email_language_codes(), true)) {
                $redirect_lang = $try_r;
            }
        }
        wp_safe_redirect(
            add_query_arg(
                array(
                    'page'               => 'checkout-lauketours-email',
                    'lauke_tab'          => self::ADMIN_TAB_PAYMENTS,
                    'lauke_payment_lang' => $redirect_lang,
                    'settings-updated'   => 'true',
                ),
                admin_url('admin.php')
            )
        );
        exit;
    }

    /**
     * Contenido de la pestaña de textos por idioma (transferencia / COD).
     *
     * @return void
     */
    public static function render_payments_tab()
    {
        if (!current_user_can('manage_woocommerce')) {
            return;
        }

        $active = 'es';
        if (isset($_GET['lauke_payment_lang'])) {
            $try = sanitize_key(wp_unslash($_GET['lauke_payment_lang']));
            if (in_array($try, Checkout_LaukeTours_Email_Config::get_email_language_codes(), true)) {
                $active = $try;
            }
        }

        $data   = self::get_stored_texts();
        $labels = Checkout_LaukeTours_Email_Config::get_email_language_labels();
        $wc_payments_url = admin_url('admin.php?page=wc-settings&tab=checkout');
        ?>
        <h2><?php esc_html_e('Textos por idioma: transferencia y contra reembolso', 'checkout-lauketours'); ?></h2>
        <p>
            <a class="button" href="<?php echo esc_url($wc_payments_url); ?>"><?php esc_html_e('Ir a métodos de pago (WooCommerce)', 'checkout-lauketours'); ?></a>
        </p>
        <form method="post" action="">
            <?php wp_nonce_field('checkout_lauketours_payment_texts'); ?>
            <input type="hidden" name="lauke_payment_admin_active_lang" id="lauke-payment-admin-active-lang" value="<?php echo esc_attr($active); ?>">
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php esc_html_e('Idioma', 'checkout-lauketours'); ?></th>
                    <td>
                        <select id="lauke-payment-lang-selector" style="min-width:220px;">
                            <?php
                            foreach (Checkout_LaukeTours_Email_Config::get_email_language_codes() as $code) {
                                echo '<option value="' . esc_attr($code) . '"' . selected($active, $code, false) . '>'
                                    . esc_html(isset($labels[$code]) ? $labels[$code] : $code) . '</option>';
                            }
                            ?>
                        </select>
                        <button type="button" class="button" id="lauke-payment-lang-apply" style="margin-left:8px;"><?php esc_html_e('Aplicar', 'checkout-lauketours'); ?></button>
                        <p class="description"><?php esc_html_e('Misma lógica que el email de confirmación: en checkout y emails se usa el idioma del pedido cuando existe.', 'checkout-lauketours'); ?></p>
                    </td>
                </tr>
            </table>

            <?php foreach (Checkout_LaukeTours_Email_Config::get_email_language_codes() as $lang_code) : ?>
                <?php
                $panel_style = ($lang_code === $active) ? '' : 'display:none;';
                $bacs = isset($data[$lang_code]['bacs']) ? $data[$lang_code]['bacs'] : array('title' => '', 'description' => '', 'instructions' => '');
                $cod  = isset($data[$lang_code]['cod']) ? $data[$lang_code]['cod'] : array('title' => '', 'description' => '', 'instructions' => '');
                ?>
                <div class="lauke-payment-lang-panel" data-lauke-lang="<?php echo esc_attr($lang_code); ?>" style="<?php echo esc_attr($panel_style); ?>">
                    <h3><?php esc_html_e('Transferencia bancaria (BACS)', 'checkout-lauketours'); ?></h3>
                    <?php self::render_gateway_fields($lang_code, 'bacs', $bacs); ?>
                    <h3><?php esc_html_e('Contra reembolso (COD)', 'checkout-lauketours'); ?></h3>
                    <?php self::render_gateway_fields($lang_code, 'cod', $cod); ?>
                </div>
            <?php endforeach; ?>

            <p class="submit">
                <button type="submit" name="checkout_lauketours_payment_texts_save" class="button button-primary"><?php esc_html_e('Guardar cambios', 'checkout-lauketours'); ?></button>
            </p>
        </form>
        <script>
        (function() {
            var sel = document.getElementById('lauke-payment-lang-selector');
            var btn = document.getElementById('lauke-payment-lang-apply');
            var hidden = document.getElementById('lauke-payment-admin-active-lang');
            if (!sel || !btn) return;
            btn.addEventListener('click', function() {
                var code = sel.value || 'es';
                if (hidden) hidden.value = code;
                window.location.href = '<?php echo esc_js(admin_url('admin.php')); ?>?page=checkout-lauketours-email&lauke_tab=<?php echo esc_js(self::ADMIN_TAB_PAYMENTS); ?>&lauke_payment_lang=' + encodeURIComponent(code);
            });
        })();
        </script>
        <?php
    }

    /**
     * @return array<string, array<string, array<string, string>>>
     */
    public static function get_stored_texts()
    {
        $raw = get_option(self::OPTION_KEY, null);
        if (!is_array($raw)) {
            return self::get_default_structure();
        }

        return self::sanitize_stored_texts($raw);
    }

    /**
     * @param array<string, mixed> $raw
     * @return array<string, array<string, array<string, string>>>
     */
    public static function sanitize_stored_texts($raw)
    {
        $out = self::get_default_structure();
        foreach (Checkout_LaukeTours_Email_Config::get_email_language_codes() as $lang) {
            if (!isset($raw[$lang]) || !is_array($raw[$lang])) {
                continue;
            }
            foreach (array('bacs', 'cod') as $gid) {
                if (!isset($raw[$lang][$gid]) || !is_array($raw[$lang][$gid])) {
                    continue;
                }
                $g = $raw[$lang][$gid];
                $out[$lang][$gid] = array(
                    'title'        => isset($g['title']) ? sanitize_text_field((string) $g['title']) : '',
                    'description'  => isset($g['description']) ? sanitize_textarea_field((string) $g['description']) : '',
                    'instructions' => isset($g['instructions']) ? sanitize_textarea_field((string) $g['instructions']) : '',
                );
            }
        }

        return $out;
    }

    /**
     * @return array<string, array<string, array<string, string>>>
     */
    private static function get_default_structure()
    {
        $g = array(
            'bacs' => array('title' => '', 'description' => '', 'instructions' => ''),
            'cod'  => array('title' => '', 'description' => '', 'instructions' => ''),
        );
        $out = array();
        foreach (Checkout_LaukeTours_Email_Config::get_email_language_codes() as $lang) {
            $out[$lang] = $g;
        }

        return $out;
    }

    /**
     * @param WC_Order $order
     * @return void
     */
    public static function capture_order_context($order)
    {
        if ($order && is_a($order, 'WC_Order')) {
            self::$runtime_order_context = $order;
        }
    }

    /**
     * @param int $order_id
     * @return void
     */
    public static function inject_for_thankyou_gateway($order_id)
    {
        $order = wc_get_order(absint($order_id));
        self::$runtime_order_context = ($order && is_a($order, 'WC_Order')) ? $order : null;
        self::inject_offline_gateway_strings();
    }

    /**
     * @param WC_Order $order
     * @return void
     */
    public static function set_pay_order_context($order)
    {
        if ($order && is_a($order, 'WC_Order')) {
            self::$runtime_order_context = $order;
        }
    }

    /**
     * @param mixed ...$unused Argumentos de distintos hooks (email, thankyou, etc.).
     * @return void
     */
    public static function clear_order_context(...$unused)
    {
        self::$runtime_order_context = null;
    }

    /**
     * @return string es|en|pt
     */
    private static function resolve_active_lang()
    {
        $order = self::$runtime_order_context;
        if ($order && is_a($order, 'WC_Order')) {
            $lang = Checkout_LaukeTours_Passengers::get_order_saved_lang($order->get_id());
            if (in_array($lang, Checkout_LaukeTours_Email_Config::get_email_language_codes(), true)) {
                return $lang;
            }
        }

        return Checkout_LaukeTours_Passengers::get_checkout_ui_language();
    }

    /**
     * @param string $gateway_id bacs|cod
     * @param string $field      title|description|instructions
     * @param string $fallback
     * @return string
     */
    private static function pick_text($gateway_id, $field, $fallback)
    {
        if (!in_array($gateway_id, array('bacs', 'cod'), true)) {
            return $fallback;
        }
        if (!in_array($field, array('title', 'description', 'instructions'), true)) {
            return $fallback;
        }

        $lang = self::resolve_active_lang();
        $all   = self::get_stored_texts();
        $value = isset($all[$lang][$gateway_id][$field]) ? trim((string) $all[$lang][$gateway_id][$field]) : '';
        if ($value === '' && $lang !== 'es') {
            $value = isset($all['es'][$gateway_id][$field]) ? trim((string) $all['es'][$gateway_id][$field]) : '';
        }
        if ($value === '') {
            return $fallback;
        }

        return $value;
    }

    /**
     * Valores guardados en WooCommerce (opción cruda, sin filtros de este plugin).
     *
     * @param string $gateway_id bacs|cod
     * @param string $field      title|description|instructions
     * @return string
     */
    private static function get_base_gateway_field($gateway_id, $field)
    {
        if (!in_array($gateway_id, array('bacs', 'cod'), true) || !in_array($field, array('title', 'description', 'instructions'), true)) {
            return '';
        }
        $opt_key  = ($gateway_id === 'bacs') ? 'woocommerce_bacs_settings' : 'woocommerce_cod_settings';
        $settings = get_option($opt_key, array());
        if (!is_array($settings)) {
            return '';
        }

        return isset($settings[$field]) ? (string) $settings[$field] : '';
    }

    /**
     * Aplica textos por idioma sobre las instancias BACS/COD (Woo lee propiedades en thankyou y emails).
     *
     * @return void
     */
    public static function inject_offline_gateway_strings()
    {
        if (!function_exists('WC') || !WC()->payment_gateways()) {
            return;
        }
        $gateways = WC()->payment_gateways()->payment_gateways();
        if (!is_array($gateways)) {
            return;
        }
        foreach (array('bacs', 'cod') as $gid) {
            if (!isset($gateways[$gid])) {
                continue;
            }
            $g = $gateways[$gid];
            foreach (array('title', 'description', 'instructions') as $field) {
                $base = self::get_base_gateway_field($gid, $field);
                $g->{$field} = self::pick_text($gid, $field, $base);
            }
        }
    }

    /**
     * @param string               $lang
     * @param string               $gateway_id bacs|cod
     * @param array<string, string> $vals
     * @return void
     */
    private static function render_gateway_fields($lang, $gateway_id, $vals)
    {
        $base = 'lauke_payment_gateway_texts[' . $lang . '][' . $gateway_id . ']';
        $t = isset($vals['title']) ? $vals['title'] : '';
        $d = isset($vals['description']) ? $vals['description'] : '';
        $i = isset($vals['instructions']) ? $vals['instructions'] : '';
        ?>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label><?php esc_html_e('Título', 'checkout-lauketours'); ?></label></th>
                <td><input type="text" class="large-text" name="<?php echo esc_attr($base . '[title]'); ?>" value="<?php echo esc_attr($t); ?>"></td>
            </tr>
            <tr>
                <th scope="row"><label><?php esc_html_e('Descripción', 'checkout-lauketours'); ?></label></th>
                <td><textarea class="large-text" rows="3" name="<?php echo esc_attr($base . '[description]'); ?>"><?php echo esc_textarea($d); ?></textarea></td>
            </tr>
            <tr>
                <th scope="row"><label><?php esc_html_e('Instrucciones', 'checkout-lauketours'); ?></label></th>
                <td>
                    <textarea class="large-text" rows="12" name="<?php echo esc_attr($base . '[instructions]'); ?>"><?php echo esc_textarea($i); ?></textarea>
                    <p class="description"><?php esc_html_e('Checkout, página de gracias y correos que muestren instrucciones del método.', 'checkout-lauketours'); ?></p>
                </td>
            </tr>
        </table>
        <?php
    }
}
