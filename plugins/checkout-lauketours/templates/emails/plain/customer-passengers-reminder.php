<?php
defined('ABSPATH') || exit;
echo "= " . wp_strip_all_tags($email_heading) . " =\n\n";
printf(esc_html__('Hola %s,', 'checkout-lauketours'), esc_html($order->get_billing_first_name()));
echo "\n\n" . esc_html__('Tu reserva está registrada. Para confirmarla con los prestadores necesitamos los datos de las personas que van a vivir la experiencia: nombre, documento y fecha de nacimiento.', 'checkout-lauketours') . "\n\n";
foreach (Checkout_LaukeTours_Passengers_Post_Payment::get_lines($order) as $line) {
	echo '- ' . $line['name'] . ($line['from'] ? ' — ' . date_i18n(get_option('date_format'), $line['from']) : '') . "\n";
}
echo "\n" . esc_html__('Completar datos de los viajeros', 'checkout-lauketours') . ': ' . esc_url_raw($completion_url) . "\n\n";
if ($additional_content) {
	echo esc_html(wp_strip_all_tags(wptexturize($additional_content))) . "\n\n";
}
echo wp_kses_post(apply_filters('woocommerce_email_footer_text', get_option('woocommerce_email_footer_text')));
