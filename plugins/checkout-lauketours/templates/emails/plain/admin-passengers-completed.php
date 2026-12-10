<?php
defined('ABSPATH') || exit;
echo "= " . wp_strip_all_tags($email_heading) . " =\n\n";
printf(esc_html__('%1$s completó los datos de los viajeros del pedido #%2$s.', 'checkout-lauketours'), esc_html($order->get_formatted_billing_full_name()), esc_html($order->get_order_number()));
echo "\n\n";
do_action('woocommerce_email_order_details', $order, true, $plain_text, $email);
do_action('woocommerce_email_order_meta', $order, true, $plain_text, $email);
do_action('woocommerce_email_customer_details', $order, true, $plain_text, $email);
