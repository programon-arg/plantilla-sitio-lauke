# Registro de cambios — Checkout LaukeTours

Cambios hechos por Programon sobre el plugin original (autor: Renzo Viscio). Copia previa:
`app/backups/checkout-lauketours-antes-postpago-20261007-1718.tgz`.

## 2026-10-07 — Viajeros después del pago (modo `post_payment`)

**Por qué:** nuevo flujo de reserva acordado con el cliente (Figma "Reservar" + mejora del cliente). El checkout
pide solo el titular; al volver del pago una card grande confirma el pago (o "reserva recibida" si el pago es
offline) y el próximo paso es completar los viajeros. Detalle de decisiones: `migration-harness/CHECKOUT.md`.

### Cómo se activa / desactiva (reversible)
- Opción `checkout_lauketours_passengers_timing`: `checkout` (comportamiento histórico) o `post_payment`.
- Vacía (por defecto): `post_payment` solo si el theme declara
  `add_theme_support( 'checkout-lauketours-post-payment' )` (lo hace `lauke-tours`, que dibuja el formulario).
  Con hello-elementor (producción hoy) todo sigue como antes.
- Filtro: `checkout_lauketours_passengers_timing`.
- Para volver al modo histórico con el theme nuevo: `update_option( 'checkout_lauketours_passengers_timing', 'checkout' )`.

### Archivos nuevos
- `includes/passengers/class-passengers-post-payment.php`: datos del formulario para el theme
  (`get_form_data()`), guardado (`admin-post.php?action=checkout_lauketours_save_passengers`, valida clave del
  pedido + nonce), estado `_lauke_passengers_status` (pending|complete), recordatorios y aviso en emails.
- `includes/emails/class-email-passengers.php` + `templates/emails/*`: tres emails nuevos, editables en
  WooCommerce › Ajustes › Correos electrónicos:
  - **Recordatorio: datos de los viajeros** (cliente): a las 8 h y, si siguen faltando, el día anterior al tour
    a las 9:00 (hora del sitio). Action Scheduler, grupo `checkout-lauketours`.
  - **Viajeros confirmados** (cliente): al completar, con el detalle del pedido y los viajeros.
  - **Viajeros completados** (equipo): mismos destinatarios que "Nuevo pedido" por defecto.
- `CAMBIOS.md` (este archivo).

### Archivos modificados
- `checkout-lauketours.php`: carga la clase nueva.
- `includes/passengers/class-passengers-module.php`: `init()` decide el modo en `init` (`register_mode_hooks`).
  En modo checkout registra exactamente los mismos hooks que antes.
- `includes/checkout-fields/class-checkout-fields.php`: en modo post-pago el titular queda en nombre, apellido,
  DNI, email y teléfono. El DNI usa la clave `crp_afip_document_number` (la única que permite Addify Custom
  Fields para invitados) y se guarda como `billing_dni`. El hotel pasa al paso "Viajeros"; nacionalidad,
  residencia y nacimiento del titular dejan de pedirse.
- `includes/scripts/class-checkout-scripts.php`: en modo post-pago no inyecta campos por JS.
- `includes/texts/class-checkout-texts.php`: en modo post-pago el texto de recogida va en el paso "Viajeros".

### Datos (sin migración)
Se guardan con las mismas claves que el modo checkout: `{línea}_{tipo}_{n}_{first_name|last_name|dni|birth_date|dietary_restrictions}`,
`{línea}_{tipo}_quantity` (ahora calculado en el servidor desde la reserva YITH), `billing_hotel`,
`_checkout_lauketours_ui_lang`. Emails, admin y exportaciones existentes los leen igual.
La restricción alimentaria pasa a ser opcional (Figma).

### Verificado (local, 2026-10-07)
Compra con "Pago a gestionar con agente" → pedido con viajeros pendientes → formulario (errores, autocompletar
titular) → guardado con las claves históricas → emails (aviso en el email de pago, confirmación al cliente,
aviso al equipo) → recordatorios programados/cancelados. Modo checkout sin cambios de comportamiento.

## 2026-10-07 — Ajustes acordados
- El DNI del titular también se guarda en `afip_document_number` (la integración AFIP no se usa hoy; si se
  activa, factura con ese DNI).
- Primer recordatorio: 8 h después; si cae entre las 22 y las 9 (hora del sitio), a las 9:00. El segundo solo
  se programa si queda al menos 12 h después del primero.
