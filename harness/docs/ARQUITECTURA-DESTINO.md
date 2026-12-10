# Arquitectura destino — Custom theme de WordPress

> A dónde migramos. El objetivo es un **custom theme de WordPress (PHP,
> server-rendered)** que reemplaza a Elementor + Crocoblock, consumiendo
> WooCommerce / YITH Booking / JetEngine como origen de datos.
> Fuente de verdad visual: `design/DEV-HANDOFF.md` (§14 recomienda la separación
> en capas que adoptamos abajo).

## Decisión de stack

- **Custom theme WP, render en servidor.** No headless. WooCommerce y YITH siguen
  siendo el motor; el theme reemplaza la capa de presentación de Elementor/Croco.
- **Sin dependencias de page builder.** El theme no requiere Elementor, JetEngine,
  JetElements ni JetSmartFilters para renderizar. (JetEngine puede quedar durante
  la transición sólo como almacén de meta hasta portar los campos; ver plan de migración.)
- **Sin build pesado obligatorio.** Preferir CSS y JS vanilla con tokens; si se usa
  un bundler, que sea mínimo y opcional. El prototipo de diseño es HTML/CSS/JS vanilla.

## Estructura del theme

```
wp-content/themes/lauke-tours/
  style.css                 # cabecera del theme + import de tokens
  functions.php             # bootstrap: carga capas, supports, enqueue
  theme.json                # (opcional) paleta/tipos para el editor
  tokens/
    _tokens.css             # design tokens del handoff §4 como custom properties
  assets/
    css/                    # base + patterns compilados/servidos
    js/                     # comportamiento (sliders, modal, accordion, stepper)
    fonts/                  # Plus Jakarta Sans (self-host)
  inc/
    setup.php               # theme supports, menús, image sizes
    enqueue.php             # estilos/scripts
    data/                   # adaptadores de contenido (Woo/YITH/JetEngine → arrays de componente)
      tour.php              #   get_tour_view_data( $product ) : array  (según CONTENT-MODEL.md)
      hotel.php
      package.php
      globals.php
    template-helpers.php    # helpers de render de patterns
    compat/                 # convivencia temporal con Elementor Pro (se borra al desinstalarlo)
  components/               # (no `patterns/`: WP reserva esa carpeta para block patterns)
    primitives/             # Button, Icon, Input, Select, Dialog, Accordion (partials)
    patterns/               # Header, Footer, Card*, Gallery, Filters, ReservationPanel, CheckoutSummary
  templates/  (o raíz)      # plantillas WP: front-page, archive, single, woocommerce/*
    front-page.php
    archive.php
    single-product.php      # detalle de tour (handoff §7.3)
    woocommerce/            # overrides de templates Woo (carrito, checkout, etc.)
```

## Capas (handoff §14) y su equivalente WP

| Capa handoff        | En el theme                                   |
|---------------------|-----------------------------------------------|
| `tokens`            | `tokens/_tokens.css` (custom properties)      |
| `primitives`        | `components/primitives/*.php` (partials sin lógica de datos) |
| `patterns`          | `components/patterns/*.php` (componen primitives) |
| `pages/routes`      | plantillas WP (`front-page`, `archive`, `single-*`, Woo templates) |
| `services`          | integraciones reales: Woo cart/checkout, YITH disponibilidad, pago, contacto, analytics |
| `content adapters`  | `inc/data/*.php` — traducen Woo/YITH/JetEngine → el array que consume cada pattern |

**Regla de oro del adaptador:** los `patterns` nunca leen meta cruda ni llaman a Woo/YITH
directamente. Reciben un array ya normalizado desde `inc/data/*` según `CONTENT-MODEL.md`.
Esto hace los componentes testeables y desacopla el diseño del backend.

## Design tokens (resumen; fuente completa: DEV-HANDOFF §4)

Implementar como custom properties globales en `tokens/_tokens.css`. Los componentes
consumen tokens **semánticos**, nunca valores sueltos.

- **Color:** `--color-text-primary:#231F20`, `--color-text-secondary:#66615B`,
  `--color-brand-primary:#FF9D18`, `--color-brand-hover:#F2AB43`,
  `--color-surface-base:#FFFFFF`, `--color-surface-warm:#FAF6F1`,
  `--color-border-default:#E6E1DB`, `--color-focus:#176D86`,
  `--color-success:#2F7D4A`, `--color-error:#B42318`,
  `--color-overlay-dark:rgba(20,16,13,.58)`.
- **Tipografía:** Plus Jakarta Sans (400/500/600/700/800), fallback `Arial, sans-serif`.
  Escala `type.display/h2/h3/cardTitle/bodyLarge/body/small/eyebrow` (ver tabla §4.2).
  Títulos sin punto final; ancho de línea 55–75 caracteres.
- **Espaciado:** escala `4 8 12 16 20 24 32 40 48 64 80 96`. `--layout-content-max:1280px`,
  gutter 32px desktop / 20px mobile.
- **Radios:** control 12–14, card 22, feature 24–29, pill 999.
- **Foco:** `3px solid #176D86`, offset `5px`. Táctil mínimo 44px.
- **Movimiento:** hover 160–220ms ease-out; card 280–550ms cubic-bezier(.16,1,.3,1);
  respetar `prefers-reduced-motion`.

## Breakpoints (handoff §5)

Desktop `≥1151px` (contenedor 1280) · Tablet `701–1150` · Mobile `≤700` · Mobile estrecho `≤600`.
`.wrap = min(1280px, 100% - 64px)` desktop; `100% - 40px` mobile. Sin overflow horizontal
a 320/390/768/1024/1280/1440.

## Reglas duras (lo que el theme NO hace)

- No depende de Elementor/Croco para renderizar ninguna vista.
- No introduce variantes nuevas de componentes que ya existen en el handoff (§ consistencia).
- No hardcodea contenido de demostración: consume datos reales vía adaptadores.
- No rompe SEO existente: emite `rank_math_*`, mantiene slugs y canonical.
- No maneja datos de pago sensibles directamente (usa el proveedor aprobado).
- Accesibilidad AA obligatoria (handoff §9): landmarks, foco visible, teclado, un H1 por página.

## Criterios de "hecho" por pantalla

Se toman tal cual del handoff §15 (aceptación) y §16 (Definition of Done). El harness
de verificación los convierte en checklist automático + manual (ver runbook).
