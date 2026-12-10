<?php
/** Al equipo: el cliente completó los viajeros (detalle del pedido + viajeros). */
defined('ABSPATH') || exit;
do_action('woocommerce_email_header', $email_heading, $email); ?>
<p><?php printf(esc_html__('%1$s completó los datos de los viajeros del pedido #%2$s.', 'checkout-lauketours'), esc_html($order->get_formatted_billing_full_name()), esc_html($order->get_order_number())); ?></p>
<?php
do_action('woocommerce_email_order_details', $order, true, $plain_text, $email);
do_action('woocommerce_email_order_meta', $order, true, $plain_text, $email);
do_action('woocommerce_email_customer_details', $order, true, $plain_text, $email);
do_action('woocommerce_email_footer', $email);
