<?php
/**
 * Pasajeros DESPUÉS del pago (decisión 2026-10-07, ver CAMBIOS.md).
 *
 * El checkout pide solo el titular; al volver del pago (página "pedido recibido") se completan los datos
 * de los viajeros. Se guardan con las MISMAS claves de meta que el modo checkout
 * (`{línea}_{tipo}_{n}_{campo}` y `{línea}_{tipo}_quantity`), así emails, admin y exportaciones no cambian.
 *
 * Modo: opción `checkout_lauketours_passengers_timing` ('checkout' | 'post_payment'). Vacía = post_payment
 * solo si el theme declara `add_theme_support( 'checkout-lauketours-post-payment' )` (el theme dibuja el
 * formulario); si no, se comporta como siempre. Filtro: `checkout_lauketours_passengers_timing`.
 */

if (!defined('ABSPATH')) {
    exit;
}

class Checkout_LaukeTours_Passengers_Post_Payment
{
    const STATUS_META       = '_lauke_passengers_status';       // pending | complete
    const COMPLETED_AT_META = '_lauke_passengers_completed_at';
    const ACTION            = 'checkout_lauketours_save_passengers';
    const REMINDER_HOOK     = 'checkout_lauketours_passengers_reminder';
    const FLASH_PREFIX      = 'clt_pax_flash_';

    /** Campos por viajero: clave => obligatorio. Mismas claves que el modo checkout. */
    const FIELDS = array(
        'first_name'           => true,
        'last_name'            => true,
        'dni'                  => true,
        'birth_date'           => true,
        'dietary_restrictions' => false,
    );

    private static $enabled = null;

    public static function is_enabled()
    {
        if (null === self::$enabled) {
            $mode = (string) get_option('checkout_lauketours_passengers_timing', '');
            if ('' === $mode) {
                $mode = current_theme_supports('checkout-lauketours-post-payment') ? 'post_payment' : 'checkout';
            }
            self::$enabled = 'post_payment' === apply_filters('checkout_lauketours_passengers_timing', $mode);
        }
        return self::$enabled;
    }

    public static function init()
    {
        add_action('woocommerce_checkout_update_order_meta', [__CLASS__, 'on_checkout'], 20);
        add_action('admin_post_' . self::ACTION, [__CLASS__, 'handle_submit']);
        add_action('admin_post_nopriv_' . self::ACTION, [__CLASS__, 'handle_submit']);
        add_action('woocommerce_order_status_processing', [__CLASS__, 'schedule_reminders']);
        add_action('woocommerce_order_status_on-hold', [__CLASS__, 'schedule_reminders']);
        add_action('woocommerce_order_status_completed', [__CLASS__, 'schedule_reminders']);
        add_action(self::REMINDER_HOOK, [__CLASS__, 'send_reminder'], 10, 2);
        add_action('woocommerce_email_before_order_table', [__CLASS__, 'email_pending_notice'], 6, 4);
        add_filter('woocommerce_email_classes', [__CLASS__, 'register_emails']);
        add_action('woocommerce_admin_order_data_after_order_details', [__CLASS__, 'admin_status']);
    }

    /* ---------------------------------------------------------------- Datos */

    /** ¿El pedido tiene líneas que piden viajeros? */
    public static function order_needs_passengers(WC_Order $order)
    {
        return (bool) self::get_lines($order);
    }

    public static function is_complete(WC_Order $order)
    {
        return 'complete' === get_post_meta($order->get_id(), self::STATUS_META, true) || !self::order_needs_passengers($order);
    }

    /** Pedido en un estado en el que tiene sentido pedir viajeros (pago hecho o pendiente de acreditar). */
    public static function order_accepts_passengers(WC_Order $order)
    {
        return $order->has_status(array('processing', 'on-hold', 'completed'));
    }

    /**
     * Rango de edad (años, a la fecha del tour) de cada tipo de persona. Decisión del cliente 2026-10-28 (T23), con los
     * rangos que ya dicen los nombres de YITH. Para cambiarlos: filtro `checkout_lauketours_age_ranges`.
     */
    public static function age_ranges()
    {
        return (array) apply_filters('checkout_lauketours_age_ranges', array(
            'adult'  => array(18, null),
            'child'  => array(3, 17),
            'baby'   => array(0, 2),
            'senior' => array(65, null),
        ));
    }

    /** Edad en años cumplidos al día del tour (sin fecha de tour: hoy). */
    public static function age_at(DateTime $birth, $tour_ts)
    {
        // YITH guarda la fecha del tour como hora local en un timestamp "UTC": se toma la fecha tal cual, sin convertir zona.
        $ref = $tour_ts ? new DateTime(gmdate('Y-m-d', (int) $tour_ts)) : new DateTime(current_time('Y-m-d'));
        return (int) $birth->diff($ref)->y;
    }

    /** ¿La edad entra en el rango del tipo? Tipos sin rango definido: no se valida. */
    public static function age_fits($slug, DateTime $birth, $tour_ts)
    {
        $ranges = self::age_ranges();
        if (!isset($ranges[$slug])) {
            return true;
        }
        list($min, $max) = $ranges[$slug];
        $age = self::age_at($birth, $tour_ts);
        return (null === $min || $age >= $min) && (null === $max || $age <= $max);
    }

    /** Cambios contra lo guardado: "Tour · Viajero 2 (Menores) · Documento: 123 → 456". */
    public static function diff(WC_Order $order, array $values, array $labels)
    {
        $order_id = $order->get_id();
        $changes  = array();
        $names    = array();
        foreach (self::get_lines($order) as $line) {
            $n = 0;
            foreach ($line['types'] as $type) {
                for ($i = 1; $i <= $type['qty']; $i++) {
                    $n++;
                    foreach (self::FIELDS as $field => $required) {
                        $names[$line['prefix'] . '_' . $type['slug'] . '_' . $i . '_' . $field] = sprintf('%s · %s (%s) · %s', $line['name'], sprintf($labels['traveler'], $n), $type['label'], $labels[$field]);
                    }
                }
            }
        }
        $names['billing_hotel'] = $labels['hotel_required_label'];
        foreach ($values as $name => $new) {
            if ('billing_hotel_pending' === $name) {
                continue; // el cambio ya se ve en el hospedaje ("A definir")
            }
            $old = (string) get_post_meta($order_id, $name, true);
            if ($old !== (string) $new) {
                $changes[] = sprintf('%s: %s → %s', $names[$name] ?? $name, '' === $old ? '—' : $old, '' === $new ? '—' : $new);
            }
        }
        return $changes;
    }

    /** Email al equipo (destinatario del aviso de "nuevo pedido" de Woo, hoy reservas@) con los cambios. */
    public static function notify_team_change(WC_Order $order, array $changes)
    {
        $emails = WC()->mailer()->get_emails();
        $to     = isset($emails['WC_Email_New_Order']) ? $emails['WC_Email_New_Order']->get_recipient() : get_option('admin_email');
        $to     = (string) apply_filters('checkout_lauketours_team_email', $to, $order);
        if (!$to) {
            return;
        }
        /* translators: %s: número de pedido */
        $subject = sprintf(__('Cambio de viajeros en la reserva #%s', 'checkout-lauketours'), $order->get_order_number());
        $body    = sprintf(__('El cliente cambió datos de los viajeros de la reserva #%s.', 'checkout-lauketours'), $order->get_order_number()) . "\n\n"
            . implode("\n", $changes) . "\n\n"
            . __('Ver el pedido:', 'checkout-lauketours') . ' ' . $order->get_edit_order_url() . "\n";
        wp_mail($to, $subject, $body);
    }

    /** ¿Algún tour del pedido incluye pick-up en el hotel? (campo del tour "Pick-up en el hotel" = Incluye). */
    public static function order_needs_pickup(WC_Order $order)
    {
        foreach (self::get_lines($order) as $line) {
            if ('incluido' === get_post_meta((int) $line['product_id'], 'servicio-de-recoleccion', true)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Líneas del pedido con viajeros: prefijo de campos, nombre, fecha y tipos de persona con cantidad.
     *
     * @return array<int, array{prefix:string, item_id:int, product_id:int, name:string, from:int, types:array}>
     */
    public static function get_lines(WC_Order $order)
    {
        $lines = array();
        foreach ($order->get_items() as $item_id => $item) {
            if (!$item instanceof WC_Order_Item_Product || !Checkout_LaukeTours_Passengers::should_collect_passengers_for_order_item($item)) {
                continue;
            }
            $data  = $item->get_meta('yith_booking_data');
            $types = array();
            foreach ((array) ($data['person_types'] ?? array()) as $type_id => $qty) {
                $qty = (int) $qty;
                if ($qty < 1) {
                    continue;
                }
                $title = get_the_title((int) $type_id);
                $slug  = Checkout_LaukeTours_Passengers::map_person_type_to_slug($title);
                if (isset($types[$slug])) {
                    $types[$slug]['qty'] += $qty;
                } else {
                    $types[$slug] = array('slug' => $slug, 'label' => $title, 'qty' => $qty);
                }
            }
            if (!$types && !empty($data['persons'])) {
                $types['adult'] = array('slug' => 'adult', 'label' => __('Personas', 'checkout-lauketours'), 'qty' => (int) $data['persons']);
            }
            if (!$types) {
                continue; // sin cantidad de personas no hay a quién pedirle datos
            }
            $lines[] = array(
                'prefix'     => Checkout_LaukeTours_Passengers::get_passenger_field_prefix_for_order_item($item),
                'item_id'    => (int) $item_id,
                'product_id' => (int) $item->get_product_id(),
                'name'       => $item->get_name(),
                'from'       => (int) ($data['from'] ?? 0),
                'types'      => array_values($types),
            );
        }
        return $lines;
    }

    /** Campo de hospedaje del paso de viajeros (siempre obligatorio salvo "todavía no lo tengo definido"). */
    private static function hotel_field(WC_Order $order, array $labels, $flash)
    {
        $order_id = $order->get_id();
        $pending  = is_array($flash) && isset($flash['values'])
            ? 'yes' === ($flash['values']['billing_hotel_pending'] ?? '')
            : 'yes' === get_post_meta($order_id, 'billing_hotel_pending', true);
        $value    = isset($flash['values']['billing_hotel']) ? (string) $flash['values']['billing_hotel'] : (string) get_post_meta($order_id, 'billing_hotel', true);
        $pickup   = self::order_needs_pickup($order);
        return array(
            'name'          => 'billing_hotel',
            'required'      => true,
            'label'         => $pickup ? $labels['hotel_required_label'] : $labels['hotel_any_label'],
            'help'          => $pickup ? $labels['hotel_help'] : $labels['hotel_help_general'],
            'value'         => $pending ? '' : $value,
            'pending'       => $pending,
            'pending_name'  => 'billing_hotel_pending',
            'pending_label' => $labels['hotel_pending'],
            'pending_help'  => $labels['hotel_pending_help'],
        );
    }

    /** Etiquetas del formulario (es/en/pt, como el resto del plugin). */
    public static function labels($lang = null)
    {
        $lang = $lang ?: Checkout_LaukeTours_Passengers::get_checkout_ui_language();
        // Destino del sitio (site-config.php del theme); sin el theme, el nombre del sitio.
        $dest = function_exists('lauke_destino') ? lauke_destino() : get_bloginfo('name');
        $maps = array(
            'es' => array(
                'first_name' => 'Nombre', 'last_name' => 'Apellido', 'dni' => 'Documento', 'birth_date' => 'Fecha de nacimiento',
                'dietary_restrictions' => 'Preferencias o restricciones alimentarias (opcional)',
                'traveler' => 'Viajero %d', 'hotel' => 'Hospedaje o dirección de búsqueda (si corresponde)', 'hotel_required_label' => 'Hospedaje o dirección de búsqueda',
                'hotel_missing' => 'Completá el hospedaje o la dirección de búsqueda: este tour incluye pick-up en el hotel.',
                'hotel_help' => 'La búsqueda se realiza en el radio céntrico de la ciudad. Si está alojado fuera del mismo, nos comunicamos con usted para definir el punto de encuentro. Si alguno de los pasajeros no se encuentra hospedado en el mismo lugar que el titular de la reserva, indicarlo.',
                'required' => 'Completá %1$s del viajero %2$d de %3$s.', 'invalid_date' => 'La fecha de nacimiento del viajero %1$d de %2$s no es válida.',
                'age_mismatch' => 'Viajero %1$d de %2$s: según la fecha de nacimiento va a tener %3$d años el día del tour, y su lugar es para %4$s. Si cambió quién viaja, escribinos por WhatsApp y lo ajustamos.', 'saved' => 'Datos de los viajeros confirmados.', 'is_buyer' => 'Soy quien hizo la reserva',
                // Hospedaje siempre obligatorio, con la opción "todavía no lo tengo" (pedido del cliente 2026-11-04).
                'hotel_any_label' => 'Hospedaje o dirección en ' . $dest, 'hotel_pending' => 'Todavía no tengo el hospedaje definido', 'hotel_pending_value' => 'A definir',
                'hotel_missing_any' => 'Completá dónde te vas a alojar en ' . $dest . ' o marcá que todavía no lo tenés definido.',
                'hotel_help_general' => 'Nos ayuda a coordinar el día de la experiencia. Si alguno de los pasajeros se aloja en otro lugar, indicalo.',
                'hotel_pending_help' => 'Te escribimos antes de la experiencia para confirmarlo. También podés completarlo más adelante desde el enlace del email.',
            ),
            'en' => array(
                'first_name' => 'First name', 'last_name' => 'Last name', 'dni' => 'ID / Passport', 'birth_date' => 'Date of birth',
                'dietary_restrictions' => 'Dietary preferences or restrictions (optional)',
                'traveler' => 'Traveler %d', 'hotel' => 'Accommodation or pick-up address (if applicable)', 'hotel_required_label' => 'Accommodation or pick-up address',
                'hotel_missing' => 'Please fill in your accommodation or pick-up address: this tour includes hotel pick-up.',
                'hotel_help' => 'Pick-up is within the city centre area. If you are staying outside it, we will contact you to agree on a meeting point. If any traveler is not staying at the same place as the booking holder, please let us know.',
                'required' => 'Please fill in %1$s for traveler %2$d of %3$s.', 'invalid_date' => 'The date of birth of traveler %1$d of %2$s is not valid.',
                'age_mismatch' => 'Traveler %1$d of %2$s: according to the date of birth they will be %3$d on the day of the tour, and their place is for %4$s. If who is traveling changed, message us on WhatsApp and we will adjust it.', 'saved' => 'Traveler details confirmed.', 'is_buyer' => 'I made the booking',
                'hotel_any_label' => 'Accommodation or address in ' . $dest, 'hotel_pending' => "I don't have my accommodation yet", 'hotel_pending_value' => 'To be confirmed',
                'hotel_missing_any' => "Please tell us where you will be staying in " . $dest . ", or check that you don't have it yet.",
                'hotel_help_general' => 'It helps us coordinate the day of the experience. If any traveler is staying somewhere else, please let us know.',
                'hotel_pending_help' => 'We will contact you before the experience to confirm it. You can also fill it in later from the link in the email.',
            ),
            'pt' => array(
                'first_name' => 'Nome', 'last_name' => 'Sobrenome', 'dni' => 'Documento', 'birth_date' => 'Data de nascimento',
                'dietary_restrictions' => 'Preferências ou restrições alimentares (opcional)',
                'traveler' => 'Viajante %d', 'hotel' => 'Hospedagem ou endereço de busca (se aplicável)', 'hotel_required_label' => 'Hospedagem ou endereço de busca',
                'hotel_missing' => 'Preencha a hospedagem ou o endereço de busca: este passeio inclui busca no hotel.',
                'hotel_help' => 'A busca é feita na região central da cidade. Se estiver hospedado fora dela, entraremos em contato para definir o ponto de encontro. Se algum passageiro não estiver hospedado no mesmo lugar que o titular da reserva, informe.',
                'required' => 'Preencha %1$s do viajante %2$d de %3$s.', 'invalid_date' => 'A data de nascimento do viajante %1$d de %2$s não é válida.',
                'age_mismatch' => 'Viajante %1$d de %2$s: pela data de nascimento terá %3$d anos no dia do passeio, e a vaga é para %4$s. Se mudou quem viaja, fale conosco pelo WhatsApp e ajustamos.', 'saved' => 'Dados dos viajantes confirmados.', 'is_buyer' => 'Fui eu que fiz a reserva',
                'hotel_any_label' => 'Hospedagem ou endereço em ' . $dest, 'hotel_pending' => 'Ainda não tenho a hospedagem definida', 'hotel_pending_value' => 'A definir',
                'hotel_missing_any' => 'Informe onde vai se hospedar em ' . $dest . ' ou marque que ainda não tem definido.',
                'hotel_help_general' => 'Nos ajuda a coordenar o dia da experiência. Se algum passageiro se hospedar em outro lugar, informe.',
                'hotel_pending_help' => 'Entraremos em contato antes da experiência para confirmar. Você também pode preencher depois pelo link do e-mail.',
            ),
        );
        return $maps[$lang] ?? $maps['es'];
    }

    /**
     * Todo lo que el theme necesita para dibujar el paso "Viajeros" (sin HTML).
     * Nombres de inputs = los del modo checkout; el form se envía a admin-post.php.
     */
    public static function get_form_data(WC_Order $order)
    {
        $order_id = $order->get_id();
        $flash    = self::read_flash($order_id);
        $labels   = self::labels(Checkout_LaukeTours_Passengers::get_order_saved_lang($order_id));
        $lines    = array();

        foreach (self::get_lines($order) as $line) {
            $travelers = array();
            $n         = 0;
            foreach ($line['types'] as $type) {
                for ($i = 1; $i <= $type['qty']; $i++) {
                    $n++;
                    $fields = array();
                    foreach (self::FIELDS as $field => $required) {
                        $name           = $line['prefix'] . '_' . $type['slug'] . '_' . $i . '_' . $field;
                        $fields[$field] = array(
                            'name'     => $name,
                            'label'    => $labels[$field],
                            'required' => $required,
                            'type'     => 'birth_date' === $field ? 'date' : 'text',
                            'value'    => isset($flash['values'][$name]) ? (string) $flash['values'][$name] : (string) get_post_meta($order_id, $name, true),
                        );
                    }
                    $travelers[] = array(
                        'title'     => sprintf($labels['traveler'], $n),
                        'type'      => count($line['types']) > 1 ? $type['label'] : '',
                        'is_first'  => 1 === $n,
                        'fields'    => $fields,
                    );
                }
            }
            $lines[] = array(
                'name'      => $line['name'],
                'from'      => $line['from'],
                'travelers' => $travelers,
            );
        }

        return array(
            'action'    => admin_url('admin-post.php'),
            'hidden'    => array(
                'action'   => self::ACTION,
                'order_id' => $order_id,
                'key'      => $order->get_order_key(),
                '_wpnonce' => wp_create_nonce(self::ACTION . '_' . $order_id),
            ),
            'lines'     => $lines,
            // Siempre obligatorio, con la opción "todavía no lo tengo definido" (pedido del cliente 2026-11-04; antes, solo
            // con pick-up). La ayuda explica la búsqueda en el hotel si algún tour la incluye.
            'hotel'     => self::hotel_field($order, $labels, $flash),
            'buyer'     => array(
                'label'      => $labels['is_buyer'],
                'first_name' => $order->get_billing_first_name(),
                'last_name'  => $order->get_billing_last_name(),
                'dni'        => (string) get_post_meta($order_id, 'billing_dni', true),
            ),
            'errors'    => $flash['errors'] ?? array(),
            'complete'  => self::is_complete($order),
            'accepting' => self::order_accepts_passengers($order),
        );
    }

    /* ---------------------------------------------------------------- Checkout */

    /** Al crear el pedido: idioma, cantidades por tipo (las usan emails/admin) y estado "pendiente". */
    public static function on_checkout($order_id)
    {
        $order = wc_get_order($order_id);
        if (!$order) {
            return;
        }
        update_post_meta($order_id, Checkout_LaukeTours_Passengers::ORDER_UI_LANG_META, Checkout_LaukeTours_Passengers::get_checkout_ui_language());
        // DNI del titular (campo `crp_afip_document_number`, ver Checkout_LaukeTours_Fields).
        if (!empty($_POST['crp_afip_document_number'])) { // phpcs:ignore WordPress.Security.NonceVerification -- checkout de Woo ya verificado
            $dni = sanitize_text_field(wp_unslash($_POST['crp_afip_document_number']));
            update_post_meta($order_id, 'billing_dni', $dni);
            // Si se usa la integración AFIP, factura con el DNI del titular (decisión 2026-10-07). Hoy no se usa.
            update_post_meta($order_id, 'afip_document_number', $dni);
        }
        $lines = self::get_lines($order);
        foreach ($lines as $line) {
            foreach ($line['types'] as $type) {
                update_post_meta($order_id, $line['prefix'] . '_' . $type['slug'] . '_quantity', $type['qty']);
            }
        }
        update_post_meta($order_id, self::STATUS_META, $lines ? 'pending' : 'complete');
    }

    /* ---------------------------------------------------------------- Envío del formulario */

    public static function handle_submit()
    {
        $order_id = isset($_POST['order_id']) ? absint($_POST['order_id']) : 0;
        $order    = $order_id ? wc_get_order($order_id) : null;
        $key      = isset($_POST['key']) ? sanitize_text_field(wp_unslash($_POST['key'])) : '';

        if (!$order || !hash_equals($order->get_order_key(), $key) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'] ?? '')), self::ACTION . '_' . $order_id)) {
            wp_die(esc_html__('El enlace no es válido o venció. Volvé a abrirlo desde el email de tu reserva.', 'checkout-lauketours'), 403);
        }
        if (!self::order_accepts_passengers($order)) {
            wp_safe_redirect($order->get_checkout_order_received_url());
            exit;
        }

        $labels = self::labels(Checkout_LaukeTours_Passengers::get_order_saved_lang($order_id));
        $values = array();
        $errors = array();

        foreach (self::get_lines($order) as $line) {
            $n = 0;
            foreach ($line['types'] as $type) {
                for ($i = 1; $i <= $type['qty']; $i++) {
                    $n++;
                    foreach (self::FIELDS as $field => $required) {
                        $name  = $line['prefix'] . '_' . $type['slug'] . '_' . $i . '_' . $field;
                        $value = isset($_POST[$name]) ? trim(sanitize_text_field(wp_unslash($_POST[$name]))) : '';
                        $values[$name] = $value;
                        if ($required && '' === $value) {
                            $errors[] = array('field' => $name, 'message' => sprintf($labels['required'], mb_strtolower($labels[$field]), $n, $line['name']));
                        } elseif ('birth_date' === $field && '' !== $value) {
                            $d = DateTime::createFromFormat('Y-m-d', $value);
                            if (!$d || $d->format('Y-m-d') !== $value || $d > new DateTime('today')) {
                                $errors[] = array('field' => $name, 'message' => sprintf($labels['invalid_date'], $n, $line['name']));
                            } elseif (!self::age_fits($type['slug'], $d, (int) $line['from'])) {
                                // Edad a la fecha del tour contra el tipo de persona pagado (decisión del cliente 2026-10-28, T23).
                                $errors[] = array('field' => $name, 'message' => sprintf($labels['age_mismatch'], $n, $line['name'], self::age_at($d, (int) $line['from']), $type['label']));
                            }
                        }
                    }
                }
            }
        }
        // Hospedaje siempre obligatorio; con "todavía no lo tengo definido" se guarda "A definir" (así se ve en el admin, los
        // emails y el voucher) y la marca billing_hotel_pending para volver a tildar la casilla al editar.
        $pending                         = !empty($_POST['billing_hotel_pending']);
        $values['billing_hotel']         = $pending ? $labels['hotel_pending_value'] : (isset($_POST['billing_hotel']) ? trim(sanitize_textarea_field(wp_unslash($_POST['billing_hotel']))) : '');
        $values['billing_hotel_pending'] = $pending ? 'yes' : '';
        if ('' === $values['billing_hotel']) {
            $errors[] = array('field' => 'billing_hotel', 'message' => $labels['hotel_missing_any']);
        }

        if ($errors) {
            set_transient(self::FLASH_PREFIX . $order_id, array('values' => $values, 'errors' => $errors), 10 * MINUTE_IN_SECONDS);
            wp_safe_redirect(add_query_arg('viajeros', 'error', $order->get_checkout_order_received_url()) . '#errores');
            exit;
        }

        $changes = self::diff($order, $values, $labels);

        foreach ($values as $name => $value) {
            if ('' === $value) {
                delete_post_meta($order_id, $name);
            } else {
                update_post_meta($order_id, $name, $value);
            }
        }

        $first_time = 'complete' !== get_post_meta($order_id, self::STATUS_META, true);
        update_post_meta($order_id, self::STATUS_META, 'complete');
        update_post_meta($order_id, self::COMPLETED_AT_META, time());
        if ($first_time) {
            $order->add_order_note(__('El cliente completó los datos de los viajeros.', 'checkout-lauketours'));
        } elseif ($changes) {
            // Cambio de datos ya completos: nota privada con el detalle y aviso al equipo (T23).
            $order->add_order_note(__('El cliente cambió datos de los viajeros:', 'checkout-lauketours') . "\n" . implode("\n", $changes));
            self::notify_team_change($order, $changes);
        }
        self::unschedule_reminders($order_id);

        if ($first_time) {
            $mailer = WC()->mailer()->get_emails();
            foreach (array('Checkout_LaukeTours_Email_Passengers_Completed', 'Checkout_LaukeTours_Email_Admin_Passengers_Completed') as $class) {
                if (isset($mailer[$class])) {
                    $mailer[$class]->trigger($order_id);
                }
            }
        }

        wp_safe_redirect(add_query_arg('viajeros', 'ok', $order->get_checkout_order_received_url()));
        exit;
    }

    private static function read_flash($order_id)
    {
        if (!isset($_GET['viajeros']) || 'error' !== $_GET['viajeros']) { // phpcs:ignore WordPress.Security.NonceVerification
            return array();
        }
        $flash = get_transient(self::FLASH_PREFIX . $order_id);
        delete_transient(self::FLASH_PREFIX . $order_id);
        return is_array($flash) ? $flash : array();
    }

    /* ---------------------------------------------------------------- Recordatorios */

    /**
     * 1º a las 8 h (si cae de noche, 9:00); 2º el día anterior al tour a las 9:00 (hora del sitio) si sigue incompleto.
     * Las fechas de YITH son "hora local guardada como timestamp": se pasan a UTC con el offset del sitio.
     */
    public static function schedule_reminders($order_id)
    {
        $order = wc_get_order($order_id);
        if (!$order || self::is_complete($order) || !function_exists('as_schedule_single_action')) {
            return;
        }
        $args_first = array('order_id' => (int) $order_id, 'which' => 'first');
        if (!as_has_scheduled_action(self::REMINDER_HOOK, $args_first, 'checkout-lauketours') && !get_post_meta($order_id, '_lauke_passengers_reminder_first', true)) {
            as_schedule_single_action(self::first_reminder_time(), self::REMINDER_HOOK, $args_first, 'checkout-lauketours');
        }

        $froms = array_filter(array_column(self::get_lines($order), 'from'));
        if (!$froms) {
            return;
        }
        $local_day_start = strtotime(gmdate('Y-m-d 00:00:00', min($froms)));
        $second          = $local_day_start - DAY_IN_SECONDS + 9 * HOUR_IN_SECONDS - (int) round((float) get_option('gmt_offset') * HOUR_IN_SECONDS);
        $args_second     = array('order_id' => (int) $order_id, 'which' => 'second');
        // Solo si queda al menos 12 h después del primero (evita dos emails seguidos con el tour al día siguiente).
        if ($second > self::first_reminder_time() + 12 * HOUR_IN_SECONDS && !as_has_scheduled_action(self::REMINDER_HOOK, $args_second, 'checkout-lauketours')) {
            as_schedule_single_action($second, self::REMINDER_HOOK, $args_second, 'checkout-lauketours');
        }
    }

    /** 8 h después; si cae entre las 22 y las 9 (hora del sitio), a las 9:00 siguientes (decisión 2026-10-07). */
    public static function first_reminder_time()
    {
        $at   = new DateTimeImmutable('@' . (time() + 8 * HOUR_IN_SECONDS));
        $at   = $at->setTimezone(wp_timezone());
        $hour = (int) $at->format('G');
        if ($hour >= 22 || $hour < 9) {
            $at = ($hour >= 22 ? $at->modify('+1 day') : $at)->setTime(9, 0);
        }
        return $at->getTimestamp();
    }

    public static function unschedule_reminders($order_id)
    {
        if (function_exists('as_unschedule_all_actions')) {
            foreach (array('first', 'second') as $which) {
                as_unschedule_all_actions(self::REMINDER_HOOK, array('order_id' => (int) $order_id, 'which' => $which), 'checkout-lauketours');
            }
        }
    }

    public static function send_reminder($order_id, $which = 'first')
    {
        $order = wc_get_order($order_id);
        if (!$order || self::is_complete($order) || !self::order_accepts_passengers($order)) {
            return;
        }
        $mailer = WC()->mailer()->get_emails();
        if (isset($mailer['Checkout_LaukeTours_Email_Passengers_Reminder'])) {
            $mailer['Checkout_LaukeTours_Email_Passengers_Reminder']->trigger($order_id);
            update_post_meta($order_id, '_lauke_passengers_reminder_' . ('second' === $which ? 'second' : 'first'), time());
            $order->add_order_note('second' === $which ? __('Recordatorio de viajeros enviado (día anterior al tour).', 'checkout-lauketours') : __('Recordatorio de viajeros enviado (8 h).', 'checkout-lauketours'));
        }
    }

    /* ---------------------------------------------------------------- Emails */

    public static function register_emails($emails)
    {
        require_once CHECKOUT_LAUKETOURS_PLUGIN_DIR . 'includes/emails/class-email-passengers.php';
        $emails['Checkout_LaukeTours_Email_Passengers_Reminder']        = new Checkout_LaukeTours_Email_Passengers_Reminder();
        $emails['Checkout_LaukeTours_Email_Passengers_Completed']       = new Checkout_LaukeTours_Email_Passengers_Completed();
        $emails['Checkout_LaukeTours_Email_Admin_Passengers_Completed'] = new Checkout_LaukeTours_Email_Admin_Passengers_Completed();
        return $emails;
    }

    public static function completion_url(WC_Order $order)
    {
        return $order->get_checkout_order_received_url() . '#viajeros';
    }

    /** En los emails al cliente del pago (procesando / en espera): aviso de que faltan los viajeros. */
    public static function email_pending_notice($order, $sent_to_admin, $plain_text, $email)
    {
        if ($sent_to_admin || !$email || !in_array($email->id, array('customer_processing_order', 'customer_on_hold_order'), true) || self::is_complete($order)) {
            return;
        }
        $lang = Checkout_LaukeTours_Passengers::get_order_saved_lang($order->get_id());
        $copy = array(
            'es' => array('Falta un paso: completá los datos de los viajeros.', 'Los necesitamos para confirmar la experiencia con los prestadores.', 'Completar datos de los viajeros'),
            'en' => array('One more step: complete the traveler details.', 'We need them to confirm the experience with our providers.', 'Complete traveler details'),
            'pt' => array('Falta um passo: preencha os dados dos viajantes.', 'Precisamos deles para confirmar a experiência com os prestadores.', 'Preencher dados dos viajantes'),
        );
        $c   = $copy[$lang] ?? $copy['es'];
        $url = self::completion_url($order);
        if ($plain_text) {
            echo "\n" . $c[0] . "\n" . $c[1] . "\n" . $url . "\n\n";
            return;
        }
        printf(
            '<div style="margin:0 0 24px;padding:16px 20px;border:1px solid #f4d9a9;border-radius:8px;background:#fff8ec;"><p style="margin:0 0 4px;font-weight:bold;">%1$s</p><p style="margin:0 0 12px;">%2$s</p><a href="%3$s" style="display:inline-block;padding:10px 18px;border-radius:999px;background:#ff9d18;color:#231f20;font-weight:bold;text-decoration:none;">%4$s</a></div>',
            esc_html($c[0]),
            esc_html($c[1]),
            esc_url($url),
            esc_html($c[2])
        );
    }

    /* ---------------------------------------------------------------- Admin */

    public static function admin_status($order)
    {
        if (!$order instanceof WC_Order || !self::order_needs_passengers($order)) {
            return;
        }
        $complete = self::is_complete($order);
        $at       = (int) get_post_meta($order->get_id(), self::COMPLETED_AT_META, true);
        printf(
            '<p class="form-field form-field-wide"><strong>%1$s</strong> <span style="display:inline-block;padding:2px 8px;border-radius:999px;background:%2$s;">%3$s</span></p>',
            esc_html__('Datos de viajeros:', 'checkout-lauketours'),
            $complete ? '#e5f4ea' : '#fdecc8',
            esc_html($complete ? ($at ? sprintf(__('Completos (%s)', 'checkout-lauketours'), wp_date('d/m/Y H:i', $at)) : __('Completos', 'checkout-lauketours')) : __('Pendientes', 'checkout-lauketours'))
        );
    }
}
