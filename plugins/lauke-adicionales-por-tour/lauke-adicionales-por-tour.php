<?php
/**
 * Plugin Name:       Lauke — Adicionales por tour
 * Plugin URI:        https://programon.co
 * Description:        Permite que cada "Servicio" (adicional) de YITH Booking tenga un precio propio por tour/producto, sin modificar el plugin de YITH. Solo usa filtros públicos.
 * Version:           1.0.0
 * Author:            Programon
 * Author URI:        https://programon.co
 * License:           GPL-2.0-or-later
 * Text Domain:       lauke-adicionales
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  yith-booking-for-woocommerce
 *
 * ── Qué hace ──────────────────────────────────────────────────────────────
 * Los "Servicios" de YITH Booking tienen un único precio global. Este plugin
 * permite que cada tour (producto booking) le asigne a un servicio un precio
 * distinto, sin tocar el core de YITH.
 *
 * ── Cómo funciona ─────────────────────────────────────────────────────────
 * - Modelo: meta de producto `_lauke_service_price_overrides` = array( term_id => precio ).
 * - Admin: pestaña "Adicionales (precios)" en Datos del producto (solo productos "booking").
 * - Front:
 *     · Precio MOSTRADO por servicio  -> filtro yith_wcbk_booking_service_get_pricing_html_price
 *     · Precio del adicional INLINE    -> filtro yith_wcbk_booking_form_service_info_layout
 *     · COSTO cobrado (línea services) -> filtro yith_wcbk_booking_product_calculated_price_totals
 *
 * No forkea YITH: solo usa filtros públicos. Si YITH no está activo, el plugin
 * no hace nada (salvo avisar en el admin).
 *
 * @package Lauke_Adicionales_Por_Tour
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LAUKE_ADICIONALES_VERSION', '1.0.0' );

/**
 * Precio de servicio (adicional) por producto para YITH Booking.
 *
 * Toda la lógica de cálculo espeja la de YITH (multiplicar por persona / por
 * bloque / cantidad) pero sustituye el precio base por el override del producto
 * cuando existe.
 */
final class Lauke_Adicionales_Por_Tour {

	const META_KEY    = '_lauke_service_price_overrides';
	const SERVICE_TAX = 'yith_booking_service';

	/**
	 * Registra hooks.
	 *
	 * Los filtros se registran SIEMPRE, sin condicionar a que YITH ya esté
	 * cargado: `yith_wcbk_get_service()` se define más tarde que `plugins_loaded`,
	 * y estos filtros solo se disparan cuando YITH los aplica (o sea, cuando YITH
	 * ya está activo). Condicionarlos acá haría que nunca se enganchen.
	 * La comprobación de dependencia se usa solo para el aviso en el admin.
	 */
	public static function init() {
		add_action( 'admin_notices', array( __CLASS__, 'maybe_dependency_notice' ) );

		// --- Front ---
		add_filter( 'yith_wcbk_booking_service_get_pricing_html_price', array( __CLASS__, 'filter_displayed_price' ), 20, 3 );
		add_filter( 'yith_wcbk_booking_product_calculated_price_totals', array( __CLASS__, 'filter_service_costs' ), 20, 4 );

		// Mostrar el precio del adicional INLINE (al lado del nombre), no solo en el tooltip.
		add_filter( 'yith_wcbk_booking_form_service_info_layout', array( __CLASS__, 'force_inline_layout' ), 20, 2 );

		// --- Admin: pestaña en Datos del producto ---
		add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'add_product_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'render_product_panel' ) );
		add_action( 'woocommerce_process_product_meta', array( __CLASS__, 'save_product_panel' ) );
	}

	/* ===================== Dependencia ===================== */

	/** ¿YITH Booking está cargado? */
	public static function yith_active() {
		return function_exists( 'yith_wcbk_get_service' );
	}

	/** Aviso en el admin si falta YITH. */
	public static function maybe_dependency_notice() {
		if ( self::yith_active() || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p><strong>Lauke — Adicionales por tour</strong>: requiere <em>YITH WooCommerce Booking</em> activo. Sin él, el plugin no hace nada.</p></div>';
	}

	/* ===================== Helpers ===================== */

	public static function get_overrides( $product_id ) {
		$raw = get_post_meta( $product_id, self::META_KEY, true );
		if ( ! is_array( $raw ) ) {
			return array();
		}
		$out = array();
		foreach ( $raw as $sid => $price ) {
			if ( '' !== $price && null !== $price ) {
				$out[ absint( $sid ) ] = floatval( $price );
			}
		}
		return $out;
	}

	public static function get_override_price( $product_id, $service_id ) {
		$overrides = self::get_overrides( $product_id );
		return array_key_exists( absint( $service_id ), $overrides ) ? $overrides[ absint( $service_id ) ] : null;
	}

	/** Servicios (términos) asignados a un producto. */
	private static function get_product_service_ids( $product_id ) {
		$terms = get_the_terms( $product_id, self::SERVICE_TAX );
		if ( false === $terms || is_wp_error( $terms ) ) {
			return array();
		}
		return wp_list_pluck( $terms, 'term_id' );
	}

	/* ===================== Front ===================== */

	/**
	 * Fuerza que el precio del adicional se muestre inline (al lado del nombre),
	 * en vez de solo dentro del tooltip.
	 */
	public static function force_inline_layout( $layout, $product ) {
		return 'inline';
	}

	/**
	 * Precio mostrado por servicio en el formulario (por producto).
	 * YITH aplica la conversión de moneda DESPUÉS de este filtro (yith_wcbk_get_price_to_display),
	 * por eso devolvemos el precio "crudo": se convierte igual que el precio global.
	 */
	public static function filter_displayed_price( $price, $service, $product ) {
		if ( ! $product || ! is_object( $service ) || ! method_exists( $service, 'get_id' ) ) {
			return $price;
		}
		$override = self::get_override_price( $product->get_id(), $service->get_id() );
		return null === $override ? $price : $override;
	}

	/**
	 * Recalcula la línea "services" usando el precio por producto.
	 * Espeja la lógica de YITH (opcional, multiplicar por persona / por bloque, cantidad)
	 * pero sustituye el precio base por el override del producto cuando existe.
	 *
	 * Nota: se aplica tanto en la versión numérica (formatted=false, usada para cobrar)
	 * como en la formateada (formatted=true, usada para el desglose del front).
	 * YITH formatea después usando el 'value' crudo, así que en ambos casos seteamos el value real.
	 */
	public static function filter_service_costs( $totals, $args, $formatted, $product ) {
		if ( ! $product || ! method_exists( $product, 'has_services' ) || ! $product->has_services() ) {
			return $totals;
		}
		$overrides = self::get_overrides( $product->get_id() );
		if ( empty( $overrides ) ) {
			return $totals;
		}

		$people_number      = $args['persons'] ?? 1;
		$duration           = $args['duration'] ?? 1;
		$people_types       = $args['person_types'] ?? array( array( 'id' => 0, 'number' => $people_number ) );
		$selected           = array_map( 'absint', $args['booking_services'] ?? array() );
		$service_quantities = $args['booking_service_quantities'] ?? array();

		if ( $people_number <= 0 ) {
			return $totals;
		}

		$price = 0.0;
		foreach ( $product->get_service_ids() as $service_id ) {
			$service = yith_wcbk_get_service( $service_id );
			if ( ! $service ) {
				continue;
			}
			if ( $service->is_optional() && ! in_array( (int) $service_id, $selected, true ) ) {
				continue;
			}

			$override = array_key_exists( absint( $service_id ), $overrides ) ? $overrides[ absint( $service_id ) ] : null;

			$service_cost_total = 0.0;
			if ( $service->is_multiply_per_persons() ) {
				foreach ( $people_types as $person_type ) {
					$pt_id     = absint( $person_type['id'] );
					$pt_number = absint( $person_type['number'] );
					$base      = null === $override ? (float) $service->get_price( $pt_id ) : (float) $override;
					if ( $service->is_multiply_per_blocks() ) {
						$base *= $duration;
					}
					$base               *= $pt_number;
					$service_cost_total += $base;
				}
			} else {
				$base = null === $override ? (float) $service->get_price() : (float) $override;
				if ( $service->is_multiply_per_blocks() ) {
					$base *= $duration;
				}
				$service_cost_total = $base;
			}

			if ( $service->is_quantity_enabled() ) {
				$qty                = $service->validate_quantity( $service_quantities[ $service->get_id() ] ?? 0 );
				$service_cost_total = $service_cost_total * $qty;
			}

			$price += (float) $service_cost_total;
		}

		if ( $price ) {
			$totals['services'] = array(
				'label' => __( 'Services', 'yith-booking-for-woocommerce' ),
				'value' => $price,
			);
		} elseif ( isset( $totals['services'] ) ) {
			unset( $totals['services'] );
		}

		return $totals;
	}

	/* ===================== Admin ===================== */

	public static function add_product_tab( $tabs ) {
		$tabs['lauke_service_prices'] = array(
			'label'    => __( 'Adicionales (precios)', 'lauke-adicionales' ),
			'target'   => 'lauke_service_prices_data',
			'class'    => array( 'show_if_booking' ),
			'priority' => 90,
		);
		return $tabs;
	}

	public static function render_product_panel() {
		if ( ! function_exists( 'woocommerce_wp_text_input' ) && function_exists( 'WC' ) ) {
			require_once WC()->plugin_path() . '/includes/admin/wc-meta-box-functions.php';
		}

		global $post;
		$product_id  = $post ? $post->ID : 0;
		$service_ids = $product_id ? self::get_product_service_ids( $product_id ) : array();
		$overrides   = self::get_overrides( $product_id );
		$symbol      = get_woocommerce_currency_symbol();

		echo '<div id="lauke_service_prices_data" class="panel woocommerce_options_panel">';
		echo '<div class="options_group">';
		echo '<p class="form-field"><strong>' . esc_html__( 'Precio de cada adicional para ESTE tour', 'lauke-adicionales' ) . '</strong><br><span class="description">' .
			esc_html__( 'Dejá el campo vacío para usar el precio global del servicio. El adicional debe estar asignado al producto en la pestaña de Servicios de YITH.', 'lauke-adicionales' ) .
			'</span></p>';

		if ( empty( $service_ids ) ) {
			echo '<p class="form-field"><em>' . esc_html__( 'Este producto no tiene servicios/adicionales asignados todavía (asignalos en la pestaña de Servicios de YITH Booking).', 'lauke-adicionales' ) . '</em></p>';
		} else {
			foreach ( $service_ids as $sid ) {
				$service = function_exists( 'yith_wcbk_get_service' ) ? yith_wcbk_get_service( $sid ) : null;
				$name    = $service ? $service->get_name() : ( 'Servicio #' . $sid );
				$global  = $service ? (float) $service->get_price() : 0;
				$value   = array_key_exists( absint( $sid ), $overrides ) ? $overrides[ absint( $sid ) ] : '';

				woocommerce_wp_text_input(
					array(
						'id'                => '_lauke_service_price[' . absint( $sid ) . ']',
						'name'              => '_lauke_service_price[' . absint( $sid ) . ']',
						'label'             => sprintf( '%s (%s)', esc_html( $name ), $symbol ),
						'value'             => '' === $value ? '' : (string) $value,
						'placeholder'       => sprintf( __( 'Global: %s', 'lauke-adicionales' ), $global ),
						'desc_tip'          => true,
						'description'       => sprintf( __( 'Precio global del servicio: %1$s%2$s. Vacío = usar el global.', 'lauke-adicionales' ), $symbol, $global ),
						'type'              => 'number',
						'custom_attributes' => array( 'step' => 'any', 'min' => '0' ),
						'data_type'         => 'price',
					)
				);
			}
		}

		echo '</div></div>';
	}

	public static function save_product_panel( $post_id ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce ya verifica el nonce del producto.
		if ( ! isset( $_POST['_lauke_service_price'] ) || ! is_array( $_POST['_lauke_service_price'] ) ) {
			// nada que guardar; no borramos overrides existentes si la pestaña no vino (ej. quick edit).
			return;
		}
		$input     = wp_unslash( $_POST['_lauke_service_price'] );
		$overrides = array();
		foreach ( $input as $sid => $price ) {
			$price = trim( (string) $price );
			if ( '' === $price ) {
				continue; // vacío = sin override (usa global).
			}
			$overrides[ absint( $sid ) ] = (float) wc_format_decimal( $price );
		}
		// phpcs:enable

		if ( empty( $overrides ) ) {
			delete_post_meta( $post_id, self::META_KEY );
		} else {
			update_post_meta( $post_id, self::META_KEY, $overrides );
		}
	}
}

add_action( 'plugins_loaded', array( 'Lauke_Adicionales_Por_Tour', 'init' ) );
