<?php
/** Al cliente: viajeros confirmados, con el detalle del pedido (incluye los viajeros vía woocommerce_email_after_order_table). */
defined('ABSPATH') || exit;
do_action('woocommerce_email_header', $email_heading, $email); ?>
<p><?php printf(esc_html__('Hola %s,', 'checkout-lauketours'), esc_html($order->get_billing_first_name())); ?></p>
<p><?php esc_html_e('Recibimos los datos de los viajeros. Tu experiencia está lista: te escribimos si necesitamos algo más antes del día del tour.', 'checkout-lauketours'); ?></p>
<?php
do_action('woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email);
do_action('woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email);
if ($additional_content) {
	echo wp_kses_post(wpautop(wptexturize($additional_content)));
}
do_action('woocommerce_email_footer', $email);
