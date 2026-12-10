<?php
/** Recordatorio: faltan los datos de los viajeros. Variables: $order, $email_heading, $completion_url, $additional_content, $email. */
defined('ABSPATH') || exit;
do_action('woocommerce_email_header', $email_heading, $email); ?>
<p><?php printf(esc_html__('Hola %s,', 'checkout-lauketours'), esc_html($order->get_billing_first_name())); ?></p>
<p><?php esc_html_e('Tu reserva está registrada. Para confirmarla con los prestadores necesitamos los datos de las personas que van a vivir la experiencia: nombre, documento y fecha de nacimiento.', 'checkout-lauketours'); ?></p>
<ul>
<?php foreach (Checkout_LaukeTours_Passengers_Post_Payment::get_lines($order) as $line) : ?>
	<li><strong><?php echo esc_html($line['name']); ?></strong><?php echo $line['from'] ? ' — ' . esc_html(date_i18n(get_option('date_format'), $line['from'])) : ''; ?></li>
<?php endforeach; ?>
</ul>
<p style="margin:24px 0;"><a href="<?php echo esc_url($completion_url); ?>" style="display:inline-block;padding:12px 22px;border-radius:999px;background:#ff9d18;color:#231f20;font-weight:bold;text-decoration:none;"><?php esc_html_e('Completar datos de los viajeros', 'checkout-lauketours'); ?></a></p>
<p><?php esc_html_e('Te lleva menos de dos minutos.', 'checkout-lauketours'); ?></p>
<?php
if ($additional_content) {
	echo wp_kses_post(wpautop(wptexturize($additional_content)));
}
do_action('woocommerce_email_footer', $email);
