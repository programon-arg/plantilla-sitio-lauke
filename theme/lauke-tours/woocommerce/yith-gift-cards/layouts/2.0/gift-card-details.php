<?php
/**
 * Gift Card product add to cart
 *
 * Override del theme (base: YITH Gift Cards Premium, layouts/2.0/gift-card-details.php). Cambio: elegir la entrega
 * (pedido del cliente 2026-11-06). "Por email": el email de quien la recibe es obligatorio. "La recibo yo": sin email
 * de destinatario; YITH le manda la tarjeta a quien compra, con el PDF para imprimir. Validación en
 * inc/data/gift-card.php; comportamiento en assets/js/tour.js.
 *
 * @author YITH
 * @package YITH\GiftCards\Templates
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $product;

$is_gift_this_product = ! ( $product instanceof WC_Product_Gift_Card );

?>
<?php $lauke_delivery = isset( $_POST['lauke_gc_delivery'] ) && 'print' === $_POST['lauke_gc_delivery'] ? 'print' : 'email'; // phpcs:ignore WordPress.Security.NonceVerification -- solo repone la elección tras un error ?>
<fieldset class="giftcard-delivery" data-gift-delivery>
	<legend class="ywgc_delivery_info_title"><?php esc_html_e( '¿Cómo la querés entregar?', 'lauke-tours' ); ?></legend>
	<label class="giftcard-delivery__option">
		<input type="radio" name="lauke_gc_delivery" value="email" <?php checked( 'email', $lauke_delivery ); ?>>
		<span><strong><?php esc_html_e( 'Por email a quien la recibe', 'lauke-tours' ); ?></strong><small><?php esc_html_e( 'Le llega con su código apenas se acredita el pago.', 'lauke-tours' ); ?></small></span>
	</label>
	<label class="giftcard-delivery__option">
		<input type="radio" name="lauke_gc_delivery" value="print" <?php checked( 'print', $lauke_delivery ); ?>>
		<span><strong><?php esc_html_e( 'La recibo yo para imprimirla', 'lauke-tours' ); ?></strong><small><?php esc_html_e( 'Te la enviamos a vos en PDF, para imprimirla o darla en persona cuando quieras.', 'lauke-tours' ); ?></small></span>
	</label>
</fieldset>
<div class="gift-card-content-editor step-content clearfix">
	<div class="ywgc-single-recipient">
		<div class="ywgc-recipient-name ywgc-label-above-input clearfix">
			<?php
			/**
			 * APPLY_FILTERS: ywgc_recipient_name_label
			 *
			 * Filter the recipient "Name:" label in the gift card form in the product page.
			 *
			 * @param string the label text
			 *
			 * @return string
			 */
			?>
			<label for="ywgc-recipient-name"><?php esc_html_e( 'Nombre de quien la recibe', 'lauke-tours' ); ?></label>
			<input type="text" id="ywgc-recipient-name" name="ywgc-recipient-name[]" <?php echo ( $mandatory_recipient && ! $is_gift_this_product ) ? 'required' : ''; ?> class="yith_wc_gift_card_input_recipient_details">
		</div>
		<div class="ywgc-recipient-email ywgc-label-above-input clearfix" data-gift-email<?php echo 'print' === $lauke_delivery ? ' hidden' : ''; ?>>
			<?php
			/**
			 * APPLY_FILTERS: ywgc_recipient_email_label
			 *
			 * Filter the "Email:" label in the gift card form in the product page.
			 *
			 * @param string the label text
			 *
			 * @return string
			 */
			?>
			<label for="ywgc-recipient-email"><?php esc_html_e( 'Email de quien la recibe', 'lauke-tours' ); ?></label>
			<input type="email" id="ywgc-recipient-email" name="ywgc-recipient-email[]" autocomplete="off" <?php echo 'print' === $lauke_delivery ? '' : 'required'; ?> class="ywgc-recipient yith_wc_gift_card_input_recipient_details"/>
		</div>
	</div>

	<?php if ( $allow_multiple_recipients ) : ?>
		<a href="#" class="add-recipient" id="add_recipient"><?php echo esc_html_x( '+ add another recipient', 'Link to add another recipient in the gift card product page', 'yith-woocommerce-gift-cards' ); ?></a>
	<?php endif; ?>

	<div class="ywgc-message ywgc-label-above-input clearfix">
		<?php
		/**
		 * APPLY_FILTERS: ywgc_edit_message_label
		 *
		 * Filter the "Message:" label in the gift card form in the product page.
		 *
		 * @param string the label text
		 *
		 * @return string
		 */
		?>
		<label for="ywgc-edit-message"><?php echo esc_html( apply_filters( 'ywgc_edit_message_label', _x( 'Message', 'Message to the recipient input title in the gift card product page', 'yith-woocommerce-gift-cards' ) ) ); ?></label>
		<textarea id="ywgc-edit-message" name="ywgc-edit-message" rows="5"></textarea>
	</div>
	<div class="ywgc-send-and-delivery-container">
		<?php if ( $allow_send_later ) : ?>
			<div class="ywgc-postdated ywgc-label-above-input" data-gift-email-only<?php echo 'print' === $lauke_delivery ? ' hidden' : ''; ?>>
				<?php
				/**
				 * APPLY_FILTERS: ywgc_delivery_date_label
				 *
				 * Filter the "Delivery date:" label in the gift card form in the product page.
				 *
				 * @param string the label text
				 *
				 * @return string
				 */
				/**
				 * APPLY_FILTERS: ywgc_choose_delivery_date_placeholder
				 *
				 * Filter the "Delivery date" field placeholder in the gift card form in the product page.
				 *
				 * @param string the placeholder
				 *
				 * @return string
				 */
				$date_format           = get_option( 'ywgc_plugin_date_format_option', 'yy-mm-dd' );
				$search_format         = array( 'MM', 'yy', 'mm', 'dd' );
				$replace               = array( 'M', 'Y', 'm', 'd' );
				$date_format_formatted = str_replace( $search_format, $replace, $date_format );
				$current_date          = gmdate( $date_format_formatted );

				?>
				<?php // Fecha de envío (opción "send later" de YITH, activada 2026-11-06): vacía = apenas se acredita el pago. ?>
				<label for="ywgc-delivery-date"><?php esc_html_e( 'Fecha de envío (opcional)', 'lauke-tours' ); ?></label>
				<input type="text" id="ywgc-delivery-date" name="ywgc-delivery-date" placeholder="<?php esc_attr_e( 'Apenas se acredite el pago', 'lauke-tours' ); ?>" class="datepicker" autocomplete="off" aria-describedby="ywgc-delivery-date-help">
				<small id="ywgc-delivery-date-help" class="giftcard__help"><?php esc_html_e( 'Elegí un día si querés que le llegue en una fecha especial, como un cumpleaños.', 'lauke-tours' ); ?></small>
			</div>
		<?php endif; ?>

		<?php if ( 'yes' === get_option( 'ywgc_ask_sender_name', 'yes' ) ) : ?>
			<div class="ywgc-sender-name ywgc-label-above-input clearfix">
				<?php
				/**
				 * APPLY_FILTERS: ywgc_sender_name_label
				 *
				 * Filter the sender "Name:" label in the gift card form in the product page.
				 *
				 * @param string the label text
				 *
				 * @return string
				 */
				?>
				<label for="ywgc-sender-name"><?php echo esc_html( apply_filters( 'ywgc_sender_name_label', _x( 'Your name', 'Sender name input title in the gift card product page', 'yith-woocommerce-gift-cards' ) ) ); ?></label>
				<input type="text" name="ywgc-sender-name" id="ywgc-sender-name" value="<?php echo esc_attr( apply_filters( 'ywgc_sender_name_value', '' ) ); ?>">
			</div>
		<?php endif; ?>
	</div>

	<?php
	$notify_delivered_email_settings = get_option( 'woocommerce_ywgc-email-delivered-gift-card_settings' );

	if ( isset( $notify_delivered_email_settings['enabled'] ) && 'yes' === $notify_delivered_email_settings['enabled'] && isset( $notify_delivered_email_settings['ywgc_delivery_notify_customer_checkbox'] ) && 'yes' === $notify_delivered_email_settings['ywgc_delivery_notify_customer_checkbox'] ) :
		?>
		<div class="ywgc-delivery-notification-checkbox-container">
			<input type="checkbox" id="ywgc-delivery-notification-checkbox" name="ywgc-delivery-notification-checkbox">
			<?php
			/**
			 * APPLY_FILTERS: ywgc_edit_delivery_notification_label
			 *
			 * Filter the delivery notification option text.
			 *
			 * @param string the option text
			 *
			 * @return string
			 */
			?>
			<label for="ywgc-delivery-notification-checkbox"><?php echo esc_html( apply_filters( 'ywgc_edit_delivery_notification_label', _x( 'Check to receive an email when the gift card has been sent to the recipient', 'Checkbox in the gift card product page', 'yith-woocommerce-gift-cards' ) ) ); ?></label>
		</div>
	<?php endif; ?>

	<?php do_action( 'ywgc_gift_card_details_end' ); ?>
</div>
