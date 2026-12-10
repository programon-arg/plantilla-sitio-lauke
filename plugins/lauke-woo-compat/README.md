# Lauke Woo Compat

Lógica de negocio de WooCommerce que estaba en `themes/hello-elementor/` (functions.php y
`woocommerce/emails/`) y se perdía al activar `lauke-tours`. Relevado 2026-10-07.

| Qué | Origen | Estado |
|---|---|---|
| Símbolo `ARS$` / `USD$` (`woocommerce_currency_symbol`, prioridad 10) | functions.php:152 | **No portado**: YITH Multi Currency Switcher define el símbolo con prioridad 20 y lo pisaba (en el sitio se ve `$`) |
| Emails cliente "en espera" y "procesando" con `[trp_language]` | woocommerce/emails/*.php | Portado (copias sin cambios) |
| Conversión de "Totales" a USD (`woocommerce_get_item_data`) | functions.php:158 | **No portado**: depende de `WC_PPCP_USD_Converter`, que no existe en el sitio (código muerto) |
| Silenciar avisos de traducción (`gettext`, textdomains) | functions.php:124-149 | No portado (solo ocultaba avisos de debug) |

Con hello-elementor activo el plugin no hace nada (evita duplicar). Activarlo junto con el cambio de theme.
