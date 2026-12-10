<?php
/**
 * Customer processing order email
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/emails/customer-processing-order.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates\Emails
 * @version 10.4.0
 */

use Automattic\WooCommerce\Utilities\FeaturesUtil;

defined( 'ABSPATH' ) || exit;

$email_improvements_enabled = FeaturesUtil::feature_is_enabled( 'email_improvements' );

/**
 * Procesa shortcodes en el encabezado del correo.
 */
$email_heading = do_shortcode( $email_heading );

/*
 * @hooked WC_Emails::email_header() Output the email header
 */
do_action( 'woocommerce_email_header', $email_heading, $email ); ?>

<?php echo $email_improvements_enabled ? '<div class="email-introduction">' : ''; ?>

<p>
<?php
if ( ! empty( $order->get_billing_first_name() ) ) {
	printf(
		wp_kses_post(
			do_shortcode(
				'[trp_language language="es_ES"]Hola %s,[/trp_language][trp_language language="en_US"]Hi %s,[/trp_language][trp_language language="pt_BR"]Olá %s,[/trp_language]'
			)
		),
		esc_html( $order->get_billing_first_name() ),
		esc_html( $order->get_billing_first_name() ),
		esc_html( $order->get_billing_first_name() )
	);
} else {
	echo wp_kses_post(
		do_shortcode(
			'[trp_language language="es_ES"]Hola,[/trp_language][trp_language language="en_US"]Hi,[/trp_language][trp_language language="pt_BR"]Olá,[/trp_language]'
		)
	);
}
?>
</p>

<?php if ( $email_improvements_enabled ) : ?>

	<p>
		<?php
		echo wp_kses_post(
			do_shortcode(
				'[trp_language language="es_ES"]Recibimos tu pedido y ya lo estamos procesando.[/trp_language][trp_language language="en_US"]We’ve received your order, and it is now being processed.[/trp_language][trp_language language="pt_BR"]Recebemos seu pedido e ele já está sendo processado.[/trp_language]'
			)
		);
		?>
	</p>

	<p>
		<?php
		echo wp_kses_post(
			do_shortcode(
				'[trp_language language="es_ES"]Este es un resumen de lo que pediste:[/trp_language][trp_language language="en_US"]Here’s a reminder of what you’ve ordered:[/trp_language][trp_language language="pt_BR"]Aqui está um resumo do que você pediu:[/trp_language]'
			)
		);
		?>
	</p>

<?php else : ?>

	<p>
		<?php
		printf(
			wp_kses_post(
				do_shortcode(
					'[trp_language language="es_ES"]Recibimos tu pedido #%s y ya lo estamos procesando.[/trp_language][trp_language language="en_US"]We’ve received your order #%s, and it is now being processed.[/trp_language][trp_language language="pt_BR"]Recebemos seu pedido #%s e ele já está sendo processado.[/trp_language]'
				)
			),
			esc_html( $order->get_order_number() ),
			esc_html( $order->get_order_number() ),
			esc_html( $order->get_order_number() )
		);
		?>
	</p>

<?php endif; ?>

<?php echo $email_improvements_enabled ? '</div>' : ''; ?>

<?php

/*
 * @hooked WC_Emails::order_details() Shows the order details table.
 * @hooked WC_Structured_Data::generate_order_data() Generates structured data.
 * @hooked WC_Structured_Data::output_structured_data() Outputs structured data.
 * @since 2.5.0
 */
do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );

/*
 * @hooked WC_Emails::order_meta() Shows order meta data.
 */
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email );

/*
 * @hooked WC_Emails::customer_details() Shows customer details.
 * @hooked WC_Emails::email_address() Shows email address.
 */
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email );

/**
 * Show user-defined additional content - this is set in each email's settings.
 *
 * Se procesa do_shortcode() para permitir shortcodes de TranslatePress
 * dentro del campo "Contenido adicional".
 */
if ( $additional_content ) {
	echo $email_improvements_enabled ? '<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation"><tr><td class="email-additional-content">' : '';

	echo wp_kses_post(
		wpautop(
			wptexturize(
				do_shortcode( $additional_content )
			)
		)
	);

	echo $email_improvements_enabled ? '</td></tr></table>' : '';
}

/*
 * @hooked WC_Emails::email_footer() Output the email footer
 */
do_action( 'woocommerce_email_footer', $email );