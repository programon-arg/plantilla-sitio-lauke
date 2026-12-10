<?php
/**
 * Customer on-hold order email (con ranuras Lauke Tours)
 *
 * Copiá este archivo a:
 *   wp-content/themes/TU-TEMA/woocommerce/emails/customer-on-hold-order.php
 *
 * Ranuras Lauke Tours:
 *   lauketours_email_after_header
 *   lauketours_email_after_intro
 *   lauketours_email_after_order_details
 *   lauketours_email_before_customer_details
 *   lauketours_email_before_footer
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates\Emails
 * @version 10.4.0
 */

use Automattic\WooCommerce\Utilities\FeaturesUtil;

defined( 'ABSPATH' ) || exit;

$email_improvements_enabled = class_exists( FeaturesUtil::class )
	&& FeaturesUtil::feature_is_enabled( 'email_improvements' );

/**
 * Procesa shortcodes en el encabezado del correo (TranslatePress, etc.).
 */
$email_heading = do_shortcode( $email_heading );

/*
 * @hooked WC_Emails::email_header() Output the email header
 */
do_action( 'woocommerce_email_header', $email_heading, $email );

if ( $email_improvements_enabled ) {
	echo '<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation"><tr><td class="lauketours-email-slot" style="padding:0;">';
}
do_action( 'lauketours_email_after_header', $order, $sent_to_admin, $plain_text, $email );
if ( $email_improvements_enabled ) {
	echo '</td></tr></table>';
}
?>

<?php echo $email_improvements_enabled ? '<div class="email-introduction">' : ''; ?>

<p>
<?php
if ( $order && is_a( $order, 'WC_Order' ) && $order->get_billing_first_name() ) {
	/* translators: %s: Customer first name */
	printf( esc_html__( 'Hi %s,', 'woocommerce' ), esc_html( $order->get_billing_first_name() ) );
} else {
	printf( esc_html__( 'Hi,', 'woocommerce' ) );
}
?>
</p>

<?php if ( $email_improvements_enabled ) : ?>

	<p><?php esc_html_e( 'We’ve received your order and it’s currently on hold until we can confirm your payment has been processed.', 'woocommerce' ); ?></p>
	<p><?php esc_html_e( 'Here’s a reminder of what you’ve ordered:', 'woocommerce' ); ?></p>

<?php else : ?>

	<p><?php esc_html_e( 'Thanks for your order. It’s on-hold until we confirm that payment has been received.', 'woocommerce' ); ?></p>

<?php endif; ?>

<?php echo $email_improvements_enabled ? '</div>' : ''; ?>

<?php
if ( $email_improvements_enabled ) {
	echo '<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation"><tr><td class="lauketours-email-slot" style="padding:0;">';
}
do_action( 'lauketours_email_after_intro', $order, $sent_to_admin, $plain_text, $email );
if ( $email_improvements_enabled ) {
	echo '</td></tr></table>';
}

/*
 * @hooked WC_Emails::order_details() Shows the order details table.
 * @hooked WC_Structured_Data::generate_order_data() Generates structured data.
 * @hooked WC_Structured_Data::output_structured_data() Outputs structured data.
 * @since 2.5.0
 */
do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );

if ( $email_improvements_enabled ) {
	echo '<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation"><tr><td class="lauketours-email-slot" style="padding:0;">';
}
do_action( 'lauketours_email_after_order_details', $order, $sent_to_admin, $plain_text, $email );
if ( $email_improvements_enabled ) {
	echo '</td></tr></table>';
}

/*
 * @hooked WC_Emails::order_meta() Shows order meta data.
 */
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email );

if ( $email_improvements_enabled ) {
	echo '<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation"><tr><td class="lauketours-email-slot" style="padding:0;">';
}
do_action( 'lauketours_email_before_customer_details', $order, $sent_to_admin, $plain_text, $email );
if ( $email_improvements_enabled ) {
	echo '</td></tr></table>';
}

/*
 * @hooked WC_Emails::customer_details() Shows customer details
 * @hooked WC_Emails::email_address() Shows email address
 */
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email );

/**
 * Contenido adicional — do_shortcode() para TranslatePress.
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

if ( $email_improvements_enabled ) {
	echo '<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation"><tr><td class="lauketours-email-slot" style="padding:0;">';
}
do_action( 'lauketours_email_before_footer', $order, $sent_to_admin, $plain_text, $email );
if ( $email_improvements_enabled ) {
	echo '</td></tr></table>';
}

/*
 * @hooked WC_Emails::email_footer() Output the email footer
 */
do_action( 'woocommerce_email_footer', $email );
