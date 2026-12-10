<?php
defined('ABSPATH') || exit;
echo "= " . wp_strip_all_tags($email_heading) . " =\n\n";
printf(esc_html__('Hola %s,', 'checkout-lauketours'), esc_html($order->get_billing_first_name()));
echo "\n\n" . esc_html__('Recibimos los datos de los viajeros. Tu experiencia está lista: te escribimos si necesitamos algo más antes del día del tour.', 'checkout-lauketours') . "\n\n";
do_action('woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email);
do_action('woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email);
if ($additional_content) {
	echo esc_html(wp_strip_all_tags(wptexturize($additional_content))) . "\n\n";
}
echo wp_kses_post(apply_filters('woocommerce_email_footer_text', get_option('woocommerce_email_footer_text')));
