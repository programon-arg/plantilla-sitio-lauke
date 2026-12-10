# Carrito y checkout — relevamiento y contrato (2026-10-07)

Estado: **construido en local 2026-10-07** (pasos 1, 3, 4 y 5; el 2 "Adicionales" espera definición de fuente). Pendiente: checkpoint de diseño y preguntas abajo.

## Cómo funciona hoy
- Carrito `/carrito/` (#5216) y checkout `/checkout/` (#5219): páginas Elementor con los widgets
  `woocommerce-cart` y `woocommerce-checkout-page` (checkout **clásico**, no Blocks). Gracias: página
  Elementor #8616 (`woocommerce-purchase-summary`). Carrito suma "Adquiere otros tours" (listing Jet 8962).
- Un solo formulario: titular (nombre, apellido, DNI, nacimiento, teléfono, email, hotel, nacionalidad,
  residencia) + **pasajeros antes del pago** (plugin `checkout-lauketours`) + medio de pago.
- Adicionales: servicios YITH elegidos en la ficha (precio por tour: `lauke-adicionales-por-tour`); llegan
  como datos de la línea (`dl.variation`), no hay paso de adicionales en el carrito. Cross-sells de
  `yith-extensions`: líneas aparte, sin pasajeros (`data-skip-passengers`).
- Pasarelas visibles (Conditional Payments filtra): Pago a gestionar con agente, Transferencia,
  Efectivo (Mercado Pago), PayPal, Tarjeta (Fiserv); Pix (Elapagos) según moneda.
- Cupones habilitados; compra como invitado; YITH Multi Currency fija ARS en checkout.
- Etiquetas y ocultamientos (filas YITH `variation-A`, `variation-De`, `variation-Totales`, subtotales)
  hoy viven en la configuración de los widgets Elementor: hay que reproducirlos en el theme.
- Snippet #6 "Hotel Context" (marca blanca) recolorea checkout con variables de Elementor → resuelto en
  la etapa de hoteles (plugin `lauke-hoteles` + tokens del theme; el pedido guarda `_lauke_hotel_id`).

## Contrato que el theme no puede romper
1. Checkout clásico: `form.checkout[name=checkout]`, `#customer_details` fuera de `#order_review`,
   `#payment`, `#place_order`, todos los `do_action` estándar (en especial
   `woocommerce_after_checkout_billing_form`, `woocommerce_review_order_before_payment`) y `wp_footer()`.
2. Resumen con `tr.cart_item` > `td.product-name` con `woocommerce_cart_item_name` (trae
   `data-cart-item-key`) y `wc_get_formatted_cart_item_data()` (`dl.variation dt/dd`) y el texto " × ".
   Sin esto el formulario de pasajeros no se arma y **el pedido pasa sin pasajeros** (falla silenciosa).
3. Campos del titular dentro de `.woocommerce-billing-fields__field-wrapper` con ids `#{campo}_field`.
4. `body.woocommerce-checkout`.

## Riesgos detectados (existentes, no causados por la migración)
- AFIP: `wc-afip-document_number_selector = adult_1_dni` no coincide con los nombres reales
  (`{cartItemKey}_adult_1_dni`) → probablemente `afip_document_number` no se guarda. Verificar con el
  equipo antes de tocar.

## Decisiones (2026-10-07, cliente + usuario)
- **Flujo como Figma**: 1 Tu experiencia (/carrito/) · 2 Adicionales · 3 Contacto y pago (/checkout/) ·
  4 Viajeros (después del pago) · 5 Listo.
- **Mejora del cliente**: al volver del pago, una card grande "pago confirmado" y que el próximo paso es
  completar los datos de los integrantes. Si el medio de pago no acredita al instante (agente,
  transferencia, efectivo): "Recibimos tu reserva", pago pendiente, y se piden igual los viajeros.
- **Adicionales**: solo los servicios cargados; si no hay, el paso se saltea. ⚠ Definir la fuente exacta
  (servicios YITH del tour vs. cross-sells) al construir el paso.
- **Paso 1**: fecha y viajeros no se editan en el carrito: "Cambiar" lleva a la ficha (YITH no permite
  modificar la reserva en el carrito).
- **Recordatorios**: email a las 8 h si faltan viajeros; si siguen faltando, otro 24 h antes del tour.
- **Titular (paso 3)**: nombre, apellido, email, teléfono y DNI. El hotel pasa al paso 4 como "Hospedaje o
  dirección de retiro". Se dejan de pedir nacionalidad, residencia y nacimiento del titular.
  (Confirmar con el contador que el DNI alcanza para facturar.)
- **Viajeros (paso 4)**: etiquetas de Figma; nombre y apellido siguen en dos campos (formato guardado
  actual); documento y nacimiento obligatorios; restricción alimentaria opcional.
- **Al completar viajeros**: email "Datos de los viajeros confirmados" al cliente con la lista + aviso a
  reservas@. El email al pagar indica que faltan los viajeros, con enlace.
- **Textos**: los cortos de Figma.
- **Plugin**: se edita `checkout-lauketours` con registro de cambios en `CAMBIOS.md` del plugin; el modo
  post-pago es reversible (ajuste para volver a pedir pasajeros en el checkout).

## Construido (2026-10-07, local)
- **Theme** (`lauke-tours`): `page-carrito.php`, `page-checkout.php`, `page-thank-you.php` (mantiene la URL
  `/thank-you/order-received/{id}/?key=` de Elementor Pro); overrides en `woocommerce/cart/` y
  `woocommerce/checkout/` (form-checkout, form-billing, review-order, payment, thankyou) con la estructura de Woo
  intacta; adaptador `inc/data/checkout.php`; patrones `checkout/{steps,summary,status,travelers}`; cabecera y pie
  reducidos en pasos 3–5; `assets/css/checkout.css`, `assets/js/checkout.js`; ajustes en `inc/compat/woocommerce.php`.
- **Plugin** `checkout-lauketours`: modo `post_payment` (ver su `CAMBIOS.md`), reversible.
- **Seguridad local** `mu-plugins/lauke-local-safety.php`: AFIP bloqueado, emails a Mailpit, Mailchimp/AFIP sin HTTP.
- Card del paso 4 según medio de pago: online acreditado → "¡Pago confirmado!"; agente/transferencia/efectivo →
  "Recibimos tu reserva" (pago pendiente). Filtro `lauke_offline_payment_methods`.

### Verificado
- Compra completa con "Pago a gestionar con agente": pedido → paso 4 (card + formulario) → validación (8 errores,
  foco en la lista) → "Soy quien hizo la reserva" → guardado con las claves históricas → paso 5.
- Emails en Mailpit: pago (con aviso "Falta un paso" + enlace), "Viajeros confirmados" (cliente) y "Viajeros
  completados" (equipo) con la lista; recordatorio enviado; recordatorios programados (8 h y día previo 9:00) y
  cancelados al completar.
- axe sin violaciones y sin desborde a 320 px en carrito, checkout, paso 4 y paso 5.
- Modo `checkout` del plugin: mismos hooks y campos que antes.

## Decisiones posteriores (2026-10-07)
- **Sin paso "Adicionales"**: los servicios se eligen en la ficha y no se editan en el carrito. Flujo:
  1 Tu experiencia · 2 Contacto y pago · 3 Viajeros · 4 Listo.
- **AFIP**: el cliente no usa la integración AFIP. Igual, el DNI del titular se guarda también en
  `afip_document_number` por si se usa.
- **Recordatorio de 8 h**: si cae entre las 22 y las 9 (hora del sitio), se envía a las 9:00. El segundo
  (día anterior al tour, 9:00) solo si queda ≥ 12 h después del primero.
- **"Notas del pedido" y casilla de Mailchimp**: se mantienen en el paso 2.

## Pendiente antes del lanzamiento
- Probar pagos rechazados/aprobados con Mercado Pago y Fiserv en sandbox (vuelta a "pedido recibido").
- Checkpoint de diseño del flujo.

## Consultar al cliente (equipo de reservas)

### "Pago a gestionar con agente" marca la reserva como pagada (QA 2026-10-13, heredado)
- **Qué pasa:** ese medio es el `cod` de Woo, que deja el pedido en **Procesando**. YITH Booking marca la reserva como **pagada** (`bk-paid`) cada vez que un pedido pasa a Procesando (`set_booking_as_paid`). Al cliente le mostramos "Pago pendiente de acreditación", pero en el admin la reserva figura pagada sin cobro.
- **Propuesta:** que `cod` deje el pedido **En espera**, como ya hace la Transferencia (`bacs`). Se hace con una línea: filtro `woocommerce_cod_process_payment_order_status`.
  - La reserva queda "sin pagar" y sigue ocupando el cupo.
  - Cuando el equipo confirma el cobro y pasa el pedido a Procesando, YITH la marca pagada sola.
- **Qué cambia para el equipo:**
  - Al cobrar, tienen que pasar el pedido a "Procesando" a mano.
  - El cliente recibe el email de "pedido en espera" en vez del de "en proceso". La plantilla ya existe con las ranuras Lauke; hay que revisar su texto.
- **Qué no cambia:**
  - AFIP: factura al pasar a Completado (`wc-afip-status_processing = wc-completed`).
  - Recordatorios de viajeros: ya contemplan pedidos en espera.
  - Página "pedido recibido": decide el estado de pago por medio de pago.
- **Pregunta:** ¿hoy trabajan así a propósito (la reserva "pagada" les sirve para algo), o aplicamos el cambio?

## Hecho en esta etapa
- Plugin `lauke-woo-compat`: emails al cliente "en espera"/"procesando" con `[trp_language]` que
  dependían de plantillas de hello-elementor (con lauke-tours salían con shortcodes crudos). Verificado:
  HTML idéntico al del theme viejo. Ver su README (lo no portado era código muerto).
