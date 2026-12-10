# Lauke — Adicionales por tour

Le da a cada **Servicio (adicional) de YITH Booking** un **precio propio por tour**,
sin modificar el plugin de YITH. Solo usa filtros públicos de YITH.

## Problema que resuelve

En YITH, un "Servicio" (ej. *Traslado*, *Guía privado*) tiene **un único precio global**.
El cliente necesita que el mismo adicional cueste distinto según el tour. Este plugin
permite **pisar ese precio global por producto**, dejando YITH intacto.

## Cómo se usa

1. Asigná el Servicio al producto en la pestaña **Servicios** de YITH (como siempre).
2. Abrí la pestaña **"Adicionales (precios)"** en Datos del producto.
3. Cargá el precio de ese adicional **para ese tour**. Vacío = usa el precio global de YITH.

El precio correcto se muestra en el formulario de reserva (inline, junto al adicional)
y es el que se cobra. Respeta multi-moneda y los multiplicadores de YITH
(por persona / por bloque / por cantidad).

## Cómo funciona (técnico)

- **Modelo:** meta de producto `_lauke_service_price_overrides` = `array( term_id => precio )`.
- **Front:**
  - Precio mostrado → filtro `yith_wcbk_booking_service_get_pricing_html_price`
  - Layout inline → filtro `yith_wcbk_booking_form_service_info_layout`
  - Costo cobrado (línea `services`) → filtro `yith_wcbk_booking_product_calculated_price_totals`
- **Admin:** pestaña vía `woocommerce_product_data_tabs` / `_panels` / `_process_product_meta`.

No forkea YITH. Si YITH no está activo, el plugin no engancha nada (avisa en el admin).

## Dependencias

- WooCommerce
- YITH WooCommerce Booking (Premium)

## Estado

- **1.0.0** — Primera versión empaquetada (promovida desde el spike en `mu-plugins`).
  Lógica verificada de punta a punta: cálculo, orden real, multi-moneda, multiplicadores.

## Notas de mantenimiento

- Si YITH cambia la firma de esos filtros en una major, revisar `filter_service_costs`
  (es la que espeja la lógica de cálculo de YITH).
- No dejar activo a la vez este plugin y el viejo `mu-plugin`
  `lauke-service-price-per-product.php`: registran los mismos filtros.
