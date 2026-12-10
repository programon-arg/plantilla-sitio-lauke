<?php

if (!defined('ABSPATH')) {
    exit;
}

class Checkout_LaukeTours_Admin
{
    /**
     * Inicializa los hooks relacionados con el admin.
     *
     * @return void
     */
    public static function init()
    {
        add_action('woocommerce_admin_order_data_after_billing_address', [__CLASS__, 'display_custom_fields_in_admin']);
        add_action('woocommerce_product_options_related', [__CLASS__, 'add_upsell_email_product_field']);
        add_action('woocommerce_process_product_meta', [__CLASS__, 'save_upsell_email_product_field'], 10, 1);
        add_action('admin_menu', [__CLASS__, 'register_email_settings_menu'], 99);
        add_action('admin_init', [__CLASS__, 'register_email_settings']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_email_settings_assets']);
    }

    public static function enqueue_email_settings_assets($hook_suffix)
    {
        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
        if ($page !== 'checkout-lauketours-email') {
            return;
        }
        $tab = isset($_GET['lauke_tab']) ? sanitize_key(wp_unslash($_GET['lauke_tab'])) : 'email';
        if ($tab !== 'email') {
            return;
        }
        wp_enqueue_media();
        wp_enqueue_script(
            'checkout-lauketours-email-block-image',
            plugins_url('assets/admin/email-block-image.js', CHECKOUT_LAUKETOURS_PLUGIN_FILE),
            array('jquery'),
            CHECKOUT_LAUKETOURS_VERSION,
            true
        );
        wp_enqueue_script(
            'checkout-lauketours-email-blocks',
            plugins_url('assets/admin/email-blocks-admin.js', CHECKOUT_LAUKETOURS_PLUGIN_FILE),
            array('jquery', 'checkout-lauketours-email-block-image'),
            CHECKOUT_LAUKETOURS_VERSION,
            true
        );
        wp_localize_script(
            'checkout-lauketours-email-blocks',
            'checkoutLaukeEmailAdmin',
            array(
                'pageUrl' => add_query_arg(
                    array(
                        'page'      => 'checkout-lauketours-email',
                        'lauke_tab' => 'email',
                    ),
                    admin_url('admin.php')
                ),
            )
        );
    }

    /**
     * Submenú bajo WooCommerce para configurar el email de confirmación (Lauke Tours).
     */
    public static function register_email_settings_menu()
    {
        add_submenu_page(
            'woocommerce',
            __('Lauke Tours - Email', 'checkout-lauketours'),
            __('Lauke Tours - Email', 'checkout-lauketours'),
            'manage_woocommerce',
            'checkout-lauketours-email',
            [__CLASS__, 'render_email_settings_page']
        );
    }

    /**
     * Registra y guarda las opciones del email.
     */
    public static function register_email_settings()
    {
        $prefix = Checkout_LaukeTours_Email_Config::OPT_PREFIX;
        $keys   = array(
            'email_blocks',
            'custom_css',
            'guard_phone',
        );
        foreach ($keys as $key) {
            register_setting('checkout_lauketours_email', $prefix . $key, array(
                'type'              => ($key === 'email_blocks') ? 'array' : 'string',
                'sanitize_callback' => function ($val) use ($key) {
                    if ($key === 'email_blocks') {
                        return is_array($val)
                            ? Checkout_LaukeTours_Email_Config::sanitize_lauke_email_blocks_post($val)
                            : Checkout_LaukeTours_Email_Config::sanitize_lauke_email_blocks_post(array());
                    }
                    if ($key === 'custom_css') {
                        return is_string($val) ? $val : '';
                    }
                    return is_string($val) ? sanitize_text_field($val) : '';
                },
            ));
        }
    }

    /**
     * Renderiza la página de configuración del email.
     */
    public static function render_email_settings_page()
    {
        if (!current_user_can('manage_woocommerce')) {
            return;
        }

        Checkout_LaukeTours_Payment_Gateway_Texts::maybe_save_payment_texts_from_post();

        $active_tab = 'email';
        if (isset($_GET['lauke_tab'])) {
            $try_tab = sanitize_key(wp_unslash($_GET['lauke_tab']));
            if ($try_tab === Checkout_LaukeTours_Payment_Gateway_Texts::ADMIN_TAB_PAYMENTS) {
                $active_tab = Checkout_LaukeTours_Payment_Gateway_Texts::ADMIN_TAB_PAYMENTS;
            }
        }

        $p    = Checkout_LaukeTours_Email_Config::OPT_PREFIX;
        $custom_css = get_option($p . 'custom_css', '');
        $guard  = get_option($p . 'guard_phone', '');
        $email_blocks_by_lang = Checkout_LaukeTours_Email_Config::get_email_blocks_by_lang();

        $active_email_lang = 'es';
        if (isset($_GET['lauke_email_lang'])) {
            $try = sanitize_key(wp_unslash($_GET['lauke_email_lang']));
            if (in_array($try, Checkout_LaukeTours_Email_Config::get_email_language_codes(), true)) {
                $active_email_lang = $try;
            }
        }

        if (isset($_POST['checkout_lauketours_save']) && check_admin_referer('checkout_lauketours_email')) {
            if (isset($_POST['lauke_email_blocks']) && is_array($_POST['lauke_email_blocks'])) {
                update_option(
                    $p . 'email_blocks',
                    Checkout_LaukeTours_Email_Config::sanitize_lauke_email_blocks_post(wp_unslash($_POST['lauke_email_blocks']))
                );
            }
            update_option($p . 'custom_css', isset($_POST[$p . 'custom_css']) ? wp_unslash($_POST[$p . 'custom_css']) : '');
            update_option($p . 'guard_phone', isset($_POST[$p . 'guard_phone']) ? sanitize_text_field($_POST[$p . 'guard_phone']) : '');
            $redirect_lang = 'es';
            if (isset($_POST['lauke_email_admin_active_lang'])) {
                $try_r = sanitize_key(wp_unslash($_POST['lauke_email_admin_active_lang']));
                if (in_array($try_r, Checkout_LaukeTours_Email_Config::get_email_language_codes(), true)) {
                    $redirect_lang = $try_r;
                }
            }
            wp_safe_redirect(
                add_query_arg(
                    array(
                        'page'             => 'checkout-lauketours-email',
                        'lauke_tab'        => 'email',
                        'lauke_email_lang' => $redirect_lang,
                        'settings-updated' => 'true',
                    ),
                    admin_url('admin.php')
                )
            );
            exit;
        }

        $tab_email_url    = add_query_arg(array('page' => 'checkout-lauketours-email', 'lauke_tab' => 'email'), admin_url('admin.php'));
        $tab_payments_url = add_query_arg(array('page' => 'checkout-lauketours-email', 'lauke_tab' => Checkout_LaukeTours_Payment_Gateway_Texts::ADMIN_TAB_PAYMENTS), admin_url('admin.php'));
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Lauke Tours - Email', 'checkout-lauketours'); ?></h1>
            <?php
            if (isset($_GET['settings-updated']) && $_GET['settings-updated'] === 'true') {
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Opciones guardadas.', 'checkout-lauketours') . '</p></div>';
            }
            ?>
            <h2 class="nav-tab-wrapper" style="margin-bottom:1em;">
                <a href="<?php echo esc_url($tab_email_url); ?>" class="nav-tab<?php echo $active_tab === 'email' ? ' nav-tab-active' : ''; ?>"><?php esc_html_e('Email de confirmación', 'checkout-lauketours'); ?></a>
                <a href="<?php echo esc_url($tab_payments_url); ?>" class="nav-tab<?php echo $active_tab === Checkout_LaukeTours_Payment_Gateway_Texts::ADMIN_TAB_PAYMENTS ? ' nav-tab-active' : ''; ?>"><?php esc_html_e('Transferencia y contra reembolso', 'checkout-lauketours'); ?></a>
            </h2>
        <?php
        if ($active_tab === Checkout_LaukeTours_Payment_Gateway_Texts::ADMIN_TAB_PAYMENTS) {
            Checkout_LaukeTours_Payment_Gateway_Texts::render_payments_tab();
            echo '</div>';
            return;
        }
        ?>
            <h2 class="title" style="margin-top:0;"><?php esc_html_e('Email de confirmación - Lauke Tours & Actividades', 'checkout-lauketours'); ?></h2>
            <form id="checkout-lauketours-email-form" method="post" action="">
                <?php wp_nonce_field('checkout_lauketours_email'); ?>
                <input type="hidden" name="lauke_email_admin_active_lang" id="lauke-email-admin-active-lang" value="<?php echo esc_attr($active_email_lang); ?>">
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php esc_html_e('Contenido del email (bloques)', 'checkout-lauketours'); ?></th>
                        <td>
                            <p class="description"><?php esc_html_e('Elegí el tipo de bloque: texto, HTML o imagen (biblioteca de medios). En cada bloque indicá la ubicación en el mail: encabezado, separador, contenido habitual o final. En texto podés usar **negritas** y enlaces [visible](https://url). Marcador opcional:', 'checkout-lauketours'); ?> <code><?php echo esc_html(Checkout_LaukeTours_Email_Config::PLACEHOLDER_EMERGENCIAS_PEDIDO); ?></code></p>
                            <p style="margin-bottom:12px;">
                                <label for="lauke-email-lang-selector"><strong><?php esc_html_e('Idioma del contenido', 'checkout-lauketours'); ?></strong></label><br>
                                <select id="lauke-email-lang-selector" style="min-width:220px;">
                                    <?php
                                    $labels = Checkout_LaukeTours_Email_Config::get_email_language_labels();
                                    foreach (Checkout_LaukeTours_Email_Config::get_email_language_codes() as $code) {
                                        echo '<option value="' . esc_attr($code) . '"' . selected($active_email_lang, $code, false) . '>' . esc_html(isset($labels[$code]) ? $labels[$code] : $code) . '</option>';
                                    }
                                    ?>
                                </select>
                                <button type="button" class="button" id="lauke-email-lang-apply" style="margin-left:8px;vertical-align:middle;"><?php esc_html_e('Aplicar', 'checkout-lauketours'); ?></button>
                                <span class="description" style="display:block;margin-top:6px;"><?php esc_html_e('Elegí el idioma y pulsá Aplicar para recargar la pantalla con los bloques de ese idioma. El cliente recibe el idioma según el checkout (TranslatePress). Si inglés o portugués están vacíos, se usa el contenido en español.', 'checkout-lauketours'); ?></span>
                            </p>
                            <div id="lauke-email-blocks-wrap">
                                <?php
                                foreach (Checkout_LaukeTours_Email_Config::get_email_language_codes() as $lang_code) {
                                    $rows = isset($email_blocks_by_lang[$lang_code]) ? $email_blocks_by_lang[$lang_code] : array();
                                    if (Checkout_LaukeTours_Email_Config::email_blocks_list_is_empty($rows)) {
                                        $rows = Checkout_LaukeTours_Email_Config::get_default_editor_block_row();
                                    }
                                    $panel_style = ($lang_code === $active_email_lang) ? '' : 'display:none;';
                                    ?>
                                    <div class="lauke-lang-blocks-panel" data-lauke-lang="<?php echo esc_attr($lang_code); ?>" style="<?php echo esc_attr($panel_style); ?>">
                                        <div class="lauke-email-blocks" data-lauke-lang="<?php echo esc_attr($lang_code); ?>">
                                            <?php
                                            foreach ($rows as $idx => $blk) {
                                                self::render_email_block_editor_row((int) $idx, $blk, $lang_code);
                                            }
                                            ?>
                                        </div>
                                        <p style="margin-top: 10px;">
                                            <button type="button" class="button lauke-email-block-add" data-lauke-lang="<?php echo esc_attr($lang_code); ?>"><?php esc_html_e('Añadir bloque', 'checkout-lauketours'); ?></button>
                                        </p>
                                    </div>
                                    <?php
                                }
                                ?>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('CSS personalizado (avanzado)', 'checkout-lauketours'); ?></th>
                        <td>
                            <textarea name="<?php echo esc_attr($p . 'custom_css'); ?>" rows="8" class="large-text code" placeholder="<?php esc_attr_e('Ej: #template_container h2 { color: #1a1a1a; }', 'checkout-lauketours'); ?>"><?php echo esc_textarea($custom_css); ?></textarea>
                            <p class="description"><?php esc_html_e('Se agrega al bloque de estilos del email de confirmación para clientes.', 'checkout-lauketours'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Teléfono de guardia (por defecto)', 'checkout-lauketours'); ?></th>
                        <td>
                            <input type="text" name="<?php echo esc_attr($p . 'guard_phone'); ?>" value="<?php echo esc_attr($guard); ?>" class="regular-text" placeholder="+54 9 ...">
                            <p class="description"><?php esc_html_e('Se usa cuando un tour no tiene número propio. Cada tour puede definir el suyo en Productos > Productos relacionados. Se usa también al expandir el marcador de emergencias en los bloques.', 'checkout-lauketours'); ?></p>
                        </td>
                    </tr>
                </table>
                <p class="submit"><button type="submit" name="checkout_lauketours_save" class="button button-primary"><?php esc_html_e('Guardar cambios', 'checkout-lauketours'); ?></button></p>
            </form>
            <p class="description"><?php esc_html_e('Los productos complementarios (upsell) del email se configuran en cada producto/tour, en la pestaña "Productos relacionados".', 'checkout-lauketours'); ?></p>
        </div>
        <?php
    }

    /**
     * Una fila del editor de bloques de email.
     *
     * @param int    $index
     * @param array  $block
     * @param string $lang es|en|pt
     */
    private static function render_email_block_editor_row($index, $block, $lang)
    {
        $lang = in_array($lang, Checkout_LaukeTours_Email_Config::get_email_language_codes(), true) ? $lang : 'es';
        $name = 'lauke_email_blocks[' . $lang . '][' . (int) $index . ']';
        $title   = isset($block['title']) ? (string) $block['title'] : '';
        $content = isset($block['content']) ? (string) $block['content'] : '';

        $kind = isset($block['kind']) ? sanitize_key((string) $block['kind']) : '';
        if ($kind === '' && isset($block['mode'])) {
            $kind = ($block['mode'] === Checkout_LaukeTours_Email_Config::BLOCK_MODE_HTML)
                ? Checkout_LaukeTours_Email_Config::BLOCK_KIND_HTML
                : Checkout_LaukeTours_Email_Config::BLOCK_KIND_PLAIN;
        }
        if (!in_array($kind, array(
            Checkout_LaukeTours_Email_Config::BLOCK_KIND_PLAIN,
            Checkout_LaukeTours_Email_Config::BLOCK_KIND_HTML,
            Checkout_LaukeTours_Email_Config::BLOCK_KIND_IMAGE,
        ), true)) {
            $kind = Checkout_LaukeTours_Email_Config::BLOCK_KIND_PLAIN;
        }

        $position = isset($block['position'])
            ? Checkout_LaukeTours_Email_Config::sanitize_block_position((string) $block['position'])
            : Checkout_LaukeTours_Email_Config::BLOCK_POSITION_BODY;
        $position_labels = Checkout_LaukeTours_Email_Config::get_block_position_labels();

        $image_id  = isset($block['image_id']) ? absint($block['image_id']) : 0;
        $image_url = isset($block['image_url']) ? (string) $block['image_url'] : '';
        $image_alt = isset($block['image_alt']) ? (string) $block['image_alt'] : '';
        $caption   = isset($block['caption']) ? (string) $block['caption'] : '';
        $link_url  = isset($block['link_url']) ? (string) $block['link_url'] : '';
        $width     = isset($block['width']) ? (string) $block['width'] : '';

        $preview_src = $image_url;
        if ($preview_src === '' && $image_id) {
            $preview_src = (string) wp_get_attachment_url($image_id);
        }
        $show_preview = ($preview_src !== '');
        ?>
        <div class="lauke-email-block postbox" style="margin-bottom: 12px; padding: 12px; max-width: 720px;">
            <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:8px;">
                <button type="button" class="button lauke-block-move-up"><?php esc_html_e('Subir', 'checkout-lauketours'); ?></button>
                <button type="button" class="button lauke-block-move-down"><?php esc_html_e('Bajar', 'checkout-lauketours'); ?></button>
                <button type="button" class="button link-delete lauke-block-remove"><?php esc_html_e('Quitar', 'checkout-lauketours'); ?></button>
            </div>
            <p>
                <label><strong><?php esc_html_e('Título (opcional)', 'checkout-lauketours'); ?></strong></label><br>
                <input type="text" class="large-text" name="<?php echo esc_attr($name . '[title]'); ?>" value="<?php echo esc_attr($title); ?>">
            </p>
            <p>
                <label><strong><?php esc_html_e('Tipo de bloque', 'checkout-lauketours'); ?></strong></label><br>
                <select class="lauke-block-kind" name="<?php echo esc_attr($name . '[kind]'); ?>">
                    <option value="<?php echo esc_attr(Checkout_LaukeTours_Email_Config::BLOCK_KIND_PLAIN); ?>" <?php selected($kind, Checkout_LaukeTours_Email_Config::BLOCK_KIND_PLAIN); ?>><?php esc_html_e('Texto (saltos de línea)', 'checkout-lauketours'); ?></option>
                    <option value="<?php echo esc_attr(Checkout_LaukeTours_Email_Config::BLOCK_KIND_HTML); ?>" <?php selected($kind, Checkout_LaukeTours_Email_Config::BLOCK_KIND_HTML); ?>><?php esc_html_e('HTML', 'checkout-lauketours'); ?></option>
                    <option value="<?php echo esc_attr(Checkout_LaukeTours_Email_Config::BLOCK_KIND_IMAGE); ?>" <?php selected($kind, Checkout_LaukeTours_Email_Config::BLOCK_KIND_IMAGE); ?>><?php esc_html_e('Imagen (biblioteca de medios)', 'checkout-lauketours'); ?></option>
                </select>
            </p>
            <p>
                <label><strong><?php esc_html_e('Ubicación en el email', 'checkout-lauketours'); ?></strong></label><br>
                <select name="<?php echo esc_attr($name . '[position]'); ?>">
                    <?php foreach ($position_labels as $code => $label) : ?>
                        <option value="<?php echo esc_attr($code); ?>" <?php selected($position, $code); ?>><?php echo esc_html($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </p>
            <div class="lauke-block-fields-text" style="<?php echo $kind === Checkout_LaukeTours_Email_Config::BLOCK_KIND_IMAGE ? 'display:none;' : ''; ?>">
                <p>
                    <label><strong><?php esc_html_e('Contenido', 'checkout-lauketours'); ?></strong></label><br>
                    <textarea class="large-text" rows="8" name="<?php echo esc_attr($name . '[content]'); ?>" placeholder="<?php esc_attr_e('Texto o HTML según el tipo elegido.', 'checkout-lauketours'); ?>"><?php echo esc_textarea($content); ?></textarea>
                </p>
            </div>
            <div class="lauke-block-fields-image" style="<?php echo $kind === Checkout_LaukeTours_Email_Config::BLOCK_KIND_IMAGE ? '' : 'display:none;'; ?>">
                <input type="hidden" name="<?php echo esc_attr($name . '[image_id]'); ?>" value="<?php echo esc_attr((string) $image_id); ?>">
                <p class="lauke-block-image-preview" style="margin: 0 0 10px; <?php echo $show_preview ? '' : 'display:none;'; ?>">
                    <img src="<?php echo $show_preview ? esc_url($preview_src) : ''; ?>" alt="" style="max-width: 320px; height: auto; border: 1px solid #ccd0d4; background: #fff;">
                </p>
                <p>
                    <button type="button" class="button lauke-block-image-select"><?php esc_html_e('Elegir en la biblioteca', 'checkout-lauketours'); ?></button>
                    <button type="button" class="button lauke-block-image-remove" style="<?php echo $show_preview ? '' : 'display:none;'; ?>"><?php esc_html_e('Quitar imagen', 'checkout-lauketours'); ?></button>
                </p>
                <p>
                    <label><?php esc_html_e('Texto alternativo (alt)', 'checkout-lauketours'); ?></label><br>
                    <input type="text" class="large-text" name="<?php echo esc_attr($name . '[image_alt]'); ?>" value="<?php echo esc_attr($image_alt); ?>">
                </p>
                <p class="lauke-block-fields-width">
                    <label><?php esc_html_e('Ancho máximo (opcional)', 'checkout-lauketours'); ?></label><br>
                    <input type="text" class="small-text" name="<?php echo esc_attr($name . '[width]'); ?>" value="<?php echo esc_attr($width); ?>" placeholder="<?php esc_attr_e('240px', 'checkout-lauketours'); ?>">
                    <span class="description"><?php printf(
                        /* translators: %d: max email width in pixels */
                        esc_html__('Vacío = ancho completo (máx. %dpx).', 'checkout-lauketours'),
                        (int) Checkout_LaukeTours_Email_Config::EMAIL_MAX_WIDTH
                    ); ?></span>
                </p>
                <p>
                    <label><?php esc_html_e('Pie de foto (opcional)', 'checkout-lauketours'); ?></label><br>
                    <textarea class="large-text" rows="2" name="<?php echo esc_attr($name . '[caption]'); ?>"><?php echo esc_textarea($caption); ?></textarea>
                </p>
                <p>
                    <label><?php esc_html_e('Enlace al hacer clic (opcional)', 'checkout-lauketours'); ?></label><br>
                    <input type="url" class="large-text" name="<?php echo esc_attr($name . '[link_url]'); ?>" value="<?php echo esc_attr($link_url); ?>" placeholder="https://">
                </p>
            </div>
        </div>
        <?php
    }

    /**
     * Campo en el producto para configurar productos complementarios en el email de confirmación (máx. 3).
     * Select con búsqueda AJAX de productos (autosugerencias).
     */
    public static function add_upsell_email_product_field()
    {
        global $post;
        if (!$post) {
            return;
        }
        $key   = Checkout_LaukeTours_Email_Config::PRODUCT_UPSELL_META;
        $value = get_post_meta($post->ID, $key, true);
        if (!is_array($value)) {
            $value = is_string($value) ? array_filter(array_map('absint', explode(',', $value))) : array();
        }
        $value = array_slice($value, 0, Checkout_LaukeTours_Email_Config::UPSELL_MAX);

        echo '<div class="options_group">';
        echo '<p class="form-field ' . esc_attr($key) . '_field">';
        echo '<label for="' . esc_attr($key) . '">' . esc_html__('Productos complementarios (email confirmación)', 'checkout-lauketours') . '</label>';
        echo '<select class="wc-product-search" name="' . esc_attr($key) . '[]" id="' . esc_attr($key) . '" multiple="multiple" data-placeholder="' . esc_attr__('Buscar productos…', 'checkout-lauketours') . '" data-action="woocommerce_json_search_products_and_variations" data-limit="100" style="width: 100%;">';
        foreach ($value as $product_id) {
            $product_id = absint($product_id);
            if (!$product_id) {
                continue;
            }
            $product = wc_get_product($product_id);
            if ($product) {
                echo '<option value="' . esc_attr($product_id) . '" selected="selected">' . esc_html(wp_strip_all_tags($product->get_formatted_name())) . '</option>';
            }
        }
        echo '</select>';
        echo '<span class="description">' . esc_html__('Se muestran en el email de confirmación como sugerencias (máx. 3).', 'checkout-lauketours') . '</span>';
        echo '</p>';

        $guard_key = Checkout_LaukeTours_Email_Config::PRODUCT_GUARD_PHONE_META;
        $guard_val = get_post_meta($post->ID, $guard_key, true);
        echo '<p class="form-field ' . esc_attr($guard_key) . '_field">';
        echo '<label for="' . esc_attr($guard_key) . '">' . esc_html__('Teléfono de guardia (día del tour)', 'checkout-lauketours') . '</label>';
        echo '<input type="text" class="short" name="' . esc_attr($guard_key) . '" id="' . esc_attr($guard_key) . '" value="' . esc_attr($guard_val) . '" placeholder="+54 9 261...">';
        echo '<span class="description">' . esc_html__('Número para emergencias el día de esta experiencia. Si está vacío, se usa el teléfono global (Lauke Tours - Email).', 'checkout-lauketours') . '</span>';
        echo '</p>';
        echo '</div>';
    }

    /**
     * Guarda el campo de productos upsell para el email.
     *
     * @param int $product_id
     */
    public static function save_upsell_email_product_field($product_id)
    {
        $key = Checkout_LaukeTours_Email_Config::PRODUCT_UPSELL_META;
        if (isset($_POST[$key]) && is_array($_POST[$key])) {
            $ids = array_slice(array_map('absint', array_filter($_POST[$key])), 0, Checkout_LaukeTours_Email_Config::UPSELL_MAX);
            update_post_meta($product_id, $key, $ids);
        }
        $guard_key = Checkout_LaukeTours_Email_Config::PRODUCT_GUARD_PHONE_META;
        if (isset($_POST[$guard_key])) {
            update_post_meta($product_id, $guard_key, sanitize_text_field($_POST[$guard_key]));
        }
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
     * Muestra los campos personalizados en el admin del pedido.
     *
     * @param WC_Order $order Objeto del pedido.
     * @return void
     */
    public static function display_custom_fields_in_admin($order)
    {
        // Mostrar campos generales personalizados del cliente
        $custom_fields = array(
            'billing_dni'                  => 'DNI',
            'billing_birth_date'           => 'Fecha de Nacimiento',
            'billing_dietary_restrictions' => 'Restricción alimentaria',
            'billing_hotel'                => 'Hotel - Alojamiento',
            'billing_nationality'          => 'Nacionalidad',
            'billing_residence'            => 'Lugar de Residencia',
        );

        echo '<h3>Información del cliente</h3>';
        foreach ($custom_fields as $field => $label) {
            $value = get_post_meta($order->get_id(), $field, true);
            if ($value) {
                echo '<p><strong>' . esc_html($label) . ':</strong> ' . esc_html($value) . '</p>';
            }
        }

        // Mostrar información de pasajeros por producto
        echo '<h3>Detalles de los tours y pasajeros</h3>';
        
        $order_lang      = Checkout_LaukeTours_Passengers::get_order_saved_lang($order->get_id());
        $type_label_map = Checkout_LaukeTours_Passengers::get_type_labels_for_order($order->get_id());

        foreach ($order->get_items() as $item_id => $item) {
            if (!Checkout_LaukeTours_Passengers::should_collect_passengers_for_order_item($item)) {
                continue;
            }

            $product_id = $item->get_product_id();
            $field_prefix = Checkout_LaukeTours_Passengers::get_passenger_field_prefix_for_order_item($item);
            $product_name = $item->get_name(); // Nombre del producto (tour)

            echo '<h4 style="margin-top: 20px;">Producto: ' . esc_html($product_name) . '</h4>';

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

            foreach ($passenger_types as $type => $type_data) {
                $num_passengers = get_post_meta($order->get_id(), $field_prefix . '_' . $type . '_quantity', true);

                if ($num_passengers && $num_passengers > 0) {
                    // Para el encabezado: pluralizar el label completo
                    $label_parts = self::split_label_and_name($type_data['full_label']);
                    $plural_name = Checkout_LaukeTours_Passengers::pluralize_passenger_type_label($label_parts['name'], $order_lang);
                    $plural_label = $plural_name . ($label_parts['label'] ? ' (' . $label_parts['label'] . ')' : '');
                    
                    echo '<p><strong>' . esc_html($plural_label) . ' (' . $num_passengers . '):</strong></p>';

                    // Mostrar los datos de cada pasajero
                    // Para cada pasajero individual: usar nombre base singular sin label
                    for ($i = 1; $i <= $num_passengers; $i++) {
                        echo '<div style="margin-left: 20px; margin-bottom: 10px;">';
                        echo '<h5>' . esc_html($type_data['base_name']) . ' ' . $i . '</h5>';

                        $fields = array(
                            'first_name'           => 'Nombre',
                            'last_name'            => 'Apellido',
                            'dni'                  => '(DNI/Pasaporte/Otros)',
                            'birth_date'           => 'Fecha de Nacimiento',
                            'dietary_restrictions' => 'Restricción Alimentaria',
                        );

                        foreach ($fields as $field => $label) {
                            $field_key = $field_prefix . '_' . $type . '_' . $i . '_' . $field;
                            $value = get_post_meta($order->get_id(), $field_key, true);

                            if (!empty($value)) {
                                echo '<p><strong>' . esc_html($label) . ':</strong> ' . esc_html($value) . '</p>';
                            } else {
                                echo '<p><strong>' . esc_html($label) . ':</strong> No proporcionado</p>';
                            }
                        }

                        echo '</div>'; // Fin del contenedor del pasajero
                    }
                } else {
                    $label_parts = self::split_label_and_name($type_data['full_label']);
                    $plural_name = Checkout_LaukeTours_Passengers::pluralize_passenger_type_label($label_parts['name'], $order_lang);
                    $plural_label = $plural_name . ($label_parts['label'] ? ' (' . $label_parts['label'] . ')' : '');
                    echo '<p>No se encontraron ' . esc_html($plural_label) . ' para este tour.</p>';
                }
            }
        }
    }
}

