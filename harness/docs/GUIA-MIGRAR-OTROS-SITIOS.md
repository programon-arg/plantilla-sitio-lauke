# Guía para migrar otros sitios de la empresa (de Elementor + Crocoblock a theme propio)

> Para el equipo de desarrollo que va a migrar los demás sitios de Lauke (Bariloche Tours, Ushuaia Tours, Hoteles,
> Salta, Iguazú, etc.) con el mismo método que usamos en Mendoza Tours. Sirve para trabajar a mano o con Claude Code.
>
> Este documento resume **cómo** se hizo y **qué se reusa**. El detalle de Mendoza Tours está en los demás documentos
> de `migration-harness/` (se citan en cada paso). `REUSABILIDAD.md` explica la idea de fondo: el método y las
> herramientas viajan entre sitios; el diseño, las rutas y el mapeo de datos son de cada sitio.
>
> **La mayoría de los demás sitios son institucionales (sin tienda online).** El trabajo principal es reemplazar
> Elementor y JetEngine por el theme y los plugins propios; las fases y bloques de compra (checkout, YITH, voucher) solo
> aplican si el sitio vende. El theme funciona sin WooCommerce y, si un sitio empieza a vender, se activa la tienda y
> el theme prende esas partes solo (ver el README de la plantilla, "Sitios institucionales").
>
> **Premisa para los demás sitios: no hay diseño nuevo.** Cada sitio replica las secciones y el contenido que tiene hoy,
> pero armado con los **bloques del theme de Mendoza Tours** (sección 3, "Catálogo de bloques"). La referencia de cada
> página es el sitio actual; la referencia visual es el theme de Mendoza.

---

## 1. Qué se logró en Mendoza Tours (para tener la referencia)

- **Sin page builder:** el sitio se dibuja con un theme propio (`wp-content/themes/lauke-tours/`). Elementor, Elementor
  Pro, JetEngine, Jet Elements y JetSmartFilters quedan desactivados sin romper nada.
- **Mismo backend:** WooCommerce, YITH Booking, TranslatePress, Yoast y los plugins propios siguen siendo el motor. El
  theme solo reemplaza la presentación.
- **Sin pérdida de contenido ni de URL:** las 201 URL del sitemap anterior quedaron iguales, con 301 o retiradas con
  motivo (`cliente-test/seo-inventario-urls.csv`). El equipo SEO del cliente revisó la migración y dio el visto bueno
  para lanzar.
- **Rendimiento:** de ~2200 a ~810 consultas a la base en el home; JS del catálogo de 474 a 70 KB.
- **Accesibilidad AA** en todas las pantallas, verificada con scripts.

## 2. Qué hay que tener antes de empezar un sitio

| Insumo | Para qué | Quién lo da |
|---|---|---|
| El sitio actual (copia y capturas de cada tipo de página) | Es la referencia de qué secciones y qué contenido lleva cada página | Cliente / equipo |
| El theme de Mendoza Tours y su catálogo de bloques | Es la referencia visual: cada sección se arma con un bloque existente | Equipo |
| Logo y datos de marca del sitio (nombre, contactos, redes, legales) | Se cargan como datos; los colores y tipografías son los de Mendoza | Cliente |
| Acceso a producción (admin + SSH o copia completa de base y archivos) | Armar la copia local y relevar | Cliente / hosting |
| Dominio real de producción | Comparar contra producción. En Mendoza se confundió con lauketours.com: **verificarlo el día 1** | Cliente |
| Staging (subdominio con SSH) | Revisión del cliente | Equipo |
| Responsable de contenido y de SEO del cliente | Decisiones de contenido, auditoría SEO | Cliente |
| Lista de integraciones vivas (pagos, AFIP, Mailchimp, SMTP, CRM) | Saber qué no se puede tocar ni disparar desde local/staging | Cliente |

## 3. Catálogo de bloques

Los bloques están en `wp-content/themes/lauke-tours/components/` (`patterns/` = secciones, `primitives/` = piezas
chicas). Cada uno recibe un array de datos; ninguno lee la base directamente. La columna "Verlo" es la ruta en el sitio
de Mendoza Tours (staging o producción) donde se ve funcionando. Para un sitio nuevo, se busca en esta tabla el tipo de
sección que tiene hoy y se usa ese bloque.

### Estructura (todas las páginas)

| Sección del sitio actual | Bloque | Verlo |
|---|---|---|
| Barra superior + logo + menú + idioma/moneda + carrito | `patterns/site-header.php` (+ `header-switchers.php`) | cualquier página |
| Pie con columnas de enlaces, contacto, medios de pago, sitios hermanos y redes | `patterns/site-footer.php` | cualquier página |
| Cabecera y pie reducidos del proceso de compra | `site-header-checkout.php`, `site-footer-checkout.php` | /checkout/ |
| Cabecera de marca blanca (otra marca navegando el sitio) | `site-header-hotel.php` | landing de un hotel |
| Migas de pan (con BreadcrumbList para Google) | `primitives/breadcrumb.php` | cualquier página interna |

### Portadas y encabezados

| Sección del sitio actual | Bloque | Verlo |
|---|---|---|
| Portada grande con foto, título, texto y botones | `patterns/home/hero.php` | / |
| Encabezado de página interna con foto al costado, texto y botón | `institutional/custom-trip.php` (parte superior) | /tu-viaje-a-medida/ |
| Encabezado simple (migas + título + bajada) | `institutional/car-rental.php`, `institutional/payments.php` (parte superior) | /medios-de-pago/ |
| Encabezado de una ficha (migas, antetítulo, H1, datos, compartir) | `tour/header.php` | ficha de tour |

### Listados y navegación por categorías

| Sección del sitio actual | Bloque | Verlo |
|---|---|---|
| Tarjetas grandes de categorías con foto | `home/categories.php` | / ("¿Qué te gustaría vivir?") |
| Listado de productos con filtros por tipo, zona y orden | `catalog/page.php` (+ `primitives/field-menu.php`, `chip-sheet.php`) | /todos/ |
| Tours destacados con pestañas por tipo | `home/tours.php` | / |
| Accesos con foto a otras secciones o subcategorías | `catalog/explore.php` | /categoria/aventura/ |
| Directorio de alojamientos | `hotel/archive.php` | /hoteles/ |
| Listado del blog con buscador | `blog/archive.php` | /blog/ |
| Paginación "Ver más" | `catalog/pagination.php` | /todos/ |

### Tarjetas (piezas para listados)

| Tipo | Bloque |
|---|---|
| Tour / producto | `primitives/tour-card.php` |
| Paquete | `primitives/package-card.php` |
| Hotel | `primitives/hotel-card.php` |
| Nota del blog | `primitives/post-card.php` |
| Tour destacado dentro de una nota | `primitives/tour-banner.php` |

### Fichas

| Sección del sitio actual | Bloque | Verlo |
|---|---|---|
| Ficha de producto reservable: galería, panel de reserva, datos clave, contenido, preguntas, relacionados | `tour/*` (header, gallery, booking, facts, content, related, upsell-dialog) | ficha de tour |
| Ficha de paquete con paso a paso | `package/content.php` + `package/consult-panel.php` | /paquetes/… |
| Landing de un hotel o socio | `hotel/landing.php` | landing de hotel |
| Nota del blog | `blog/post.php` | /blog/… |
| Producto especial (gift card u otro con formulario propio) | `giftcard/page.php` | /tours/gift-cards/ |

### Contenido y SEO

| Sección del sitio actual | Bloque | Verlo |
|---|---|---|
| Texto largo + preguntas frecuentes debajo de un listado | `catalog/seo.php` | /categoria/vinos/ |
| Preguntas frecuentes con texto y botón al costado | `home/faq.php` | / |
| Página legal con índice | `institutional/legal.php` | /politicas-y-legales/ |
| Fila de beneficios o "por qué elegirnos" con íconos | `home/benefits.php` o la fila de `institutional/custom-trip.php` | / y /viajes-corporativos/ |
| Quiénes somos: misión, valores, equipo | `institutional/about.php` | /acerca-de-lauke/ |

### Conversión y contacto

| Sección del sitio actual | Bloque | Verlo |
|---|---|---|
| Cierre con foto y dos botones | `home/cta.php` | / (final) |
| Cierre oscuro con foto, título, texto y botón | parte inferior de `institutional/custom-trip.php` | /tu-viaje-a-medida/ |
| Formulario de consulta | `form/consult-form.php` (plugin `lauke-consultas`) | /contacto/ |
| Panel con formulario y texto | `form/inquiry-panel.php` | /hoteles/ |
| Consulta por WhatsApp | `package/consult-block.php`, `package/consult-panel.php` | ficha de paquete |
| Newsletter | `form/newsletter.php` | / |
| Página de contacto completa | `contact/page.php` | /contacto/ |

### Confianza y otros destinos

| Sección del sitio actual | Bloque | Verlo |
|---|---|---|
| Opiniones (Google o propias) | `home/reviews.php` | / |
| Logos de medios de pago | `primitives/payment-logos.php`, `institutional/payments.php` | pie, /medios-de-pago/ |
| Otros destinos o sitios hermanos | `home/destinations.php` | / (final) |
| Promociones en slider | `home/promos.php` | / |
| Hoteles destacados | `home/hotels.php` | / |
| Paquetes destacados | `home/packages.php` | / |
| Notas del blog destacadas | `home/posts.php` | / |
| Servicios con foto (autos, aeropuerto, a medida) | `home/services.php` | (sin uso actual en Mendoza) |
| Servicio con recorridos, cotizador y flota | `institutional/transfers.php` | /traslados-privados/ |

### Compra y cuenta

| Sección | Bloque |
|---|---|
| Pasos del proceso de compra | `checkout/steps.php` |
| Resumen de la compra | `checkout/summary.php` |
| Datos de viajeros después del pago | `checkout/travelers.php` |
| Estado del pago | `checkout/status.php` |
| Voucher en PDF | `voucher/document.php` |
| Mis reservas y reseña de un tour | `account/my-bookings.php`, `account/review-form.php` |

**Página institucional genérica:** para páginas de contenido sin equivalente directo (servicios, propuestas para
empresas, landings), el modelo es `institutional/corporate.php`: encabezado con foto, fila de 3 a 6 beneficios y cierre
oscuro con botón. Se arma copiando ese pattern, su adaptador en `inc/data/institutional.php` y una plantilla
`page-{slug}.php` registrada en `lauke_migrated_pages`.

## 4. El método, fase por fase

Cada fase tiene un entregable. No pasar a la siguiente sin cerrar la anterior.

### Fase 0 · Relevamiento (antes de tocar nada)

1. **Copia local** del sitio (Local / Flywheel) desde producción.
2. **Huella del page builder:** contar plantillas de Theme Builder, popups, loops, CPT y campos de JetEngine, filtros
   de JetSmartFilters. En Mendoza: ~19 archives, 5 popups, 4 loops, CPT `hoteles`, `paquetes`, `bodegas`, `blog`.
   Ver `PLAN-SALIDA-JETENGINE.md` › "0. Relevamiento automático".
3. **Inventario de URL** desde los sitemaps de producción (todas las rutas, por tipo). Es la base del control SEO de
   la Fase 7: hacerlo ahora, no al final.
4. **Golden master:** capturas de cada tipo de página en 320/390/768/1024/1280/1440 con el sitio actual
   (`verify/` › `node cli.js capture old`). Rutas en `verify/routes.js`, que se reescribe por sitio.
5. **Flujos funcionales:** reservar, pagar, formularios, emails. Anotar cómo funcionan hoy (ver `CHECKOUT.md`).
6. **Mapa de secciones:** por cada tipo de página, listar sus secciones de arriba a abajo y asignarle a cada una un
   bloque del catálogo (sección 3). Las que no tienen equivalente se marcan **⚠ SIN BLOQUE** y se consultan antes de
   construir. Este mapa reemplaza al diseño: es lo que se revisa con el cliente antes de programar.

**Entregable:** relevamiento + inventario de URL + golden master + mapa de secciones aprobado.

### Fase 1 · Entorno de trabajo

- **Local:** sitio en Local; secretos (tokens de Figma, etc.) en `app/.env`, fuera de `public/`.
- **Staging con guardia:** `staging/` arma una copia liviana (`build-staging.sh` + `install-staging.sh`) y el
  mu-plugin `lauke-staging-guard.php` (se activa con `LAUKE_STAGING` en `wp-config.php`):
  - no manda emails salvo a una lista permitida;
  - bloquea todo pedido HTTP externo (pagos, AFIP, Mailchimp);
  - deja un solo medio de pago de prueba;
  - pone el sitio en noindex.
  Sin datos personales de clientes: la copia excluye pedidos, reservas y consultas.
- **Harness de verificación:** `verify/` (Node + puppeteer-core con el Chrome del sistema).
- **`CLAUDE.md` del sitio:** copiar el de Mendoza y reemplazar la sección "Estado actual del proyecto" y los datos del
  entorno (socket de MySQL, dominio). Las reglas duras se mantienen.

### Fase 2 · Modelo de contenido

- **Mapeo diseño ↔ backend** en un `CONTENT-MODEL.md` del sitio: cada campo que pide el diseño, de dónde sale (Woo,
  YITH, meta de JetEngine, opción). Lo que no tiene fuente se marca **⚠ A DEFINIR** y se consulta. No se inventa.
- **Salir de JetEngine sin perder datos:** el plugin genérico `programon-content` registra CPT, taxonomías y campos
  con **las mismas claves de meta** que usaba JetEngine, así el contenido existente sigue funcionando. Cada sitio
  tiene un plugin chico de configuración (en Mendoza: `lauke-content-model`) que le pasa su modelo por el filtro
  `programon_content_config`. Si JetEngine sigue activo, manda su registro; al desactivarlo toma el nuestro sin cambios.
- **Ajustes del sitio** (textos globales, teléfonos, horarios, foto del home) como opciones editables en el admin,
  no en el código.

**Entregable:** `CONTENT-MODEL.md` completo y plugin de configuración del sitio.

### Fase 3 · Theme

Estructura y capas en `ARQUITECTURA-DESTINO.md`. Resumen:

```
tokens/        design tokens del handoff (custom properties). NO se modifican ni se re-extraen de Figma
components/
  primitives/  piezas sin datos (botón, ícono, breadcrumb, chip-sheet, field-menu…)
  patterns/    secciones que combinan primitives (header, footer, ficha, catálogo, checkout…)
inc/data/      adaptadores: Woo/YITH/meta → arrays normalizados. Los patterns NUNCA leen meta cruda
inc/compat/    convivencia y SEO: transición Elementor, assets de plugins, Yoast, Woo
*.php          plantillas WP (front-page, single-product, taxonomy-*, page-*)
woocommerce/   overrides de Woo y de YITH (carrito, checkout, gift card)
```

Sin diseño nuevo, el trabajo es **componer**: cada plantilla junta bloques existentes según el mapa de secciones, y
cada bloque recibe los datos del sitio desde un adaptador de `inc/data/`. Los tokens y los estilos son los de Mendoza;
lo que cambia por sitio es el logo, los textos, las fotos y los datos.

Orden recomendado: **una página tipo primero** (la ficha de producto o el catálogo) hasta cerrarla de punta a punta, y
recién después el resto. Si una sección no encaja en ningún bloque: primero intentar con dos bloques combinados o con
un bloque con otros datos (así se armaron Tu viaje a medida, Viajes corporativos y la gift card). Si no alcanza,
consultar antes de crear uno nuevo; si se crea, se suma al catálogo.

Piezas de `inc/compat/` que se reusan casi tal cual:

- **`elementor-transition.php`:** permite migrar página por página con Elementor todavía activo
  (`lauke_migrated_pages`: slug → plantilla del theme) y evita que popups de Elementor se dibujen sin estilos.
- **`plugin-assets.php`:** saca CSS/JS de plugins de las páginas donde no se usan (reservas, Elementor, checkout).
  Es lo que más bajó el peso del sitio.
- **`seo.php`:** filtros de Yoast: noindex en facetas, canonical de paginados, noindex en páginas privadas, copias con
  canonical a la original, descripción de respaldo, BreadcrumbList, exclusiones del sitemap, imagen para compartir
  (WhatsApp/redes) generada de la foto del hero.

### Fase 4 · Integraciones y funcionalidad

- **Checkout:** no romper el contrato de Woo/YITH (ver `CHECKOUT.md`). Datos de pasajeros, hospedaje y voucher en
  `checkout-lauketours`; adicionales por tour en `lauke-adicionales-por-tour`.
- **Formularios:** `lauke-consultas` reemplaza los formularios de Elementor (validación, antispam, email, registro en
  el admin). El theme dibuja; el plugin procesa.
- **Emails:** revisar cada email transaccional por tipo de producto. Ejemplo de Mendoza: la gift card necesitó asunto,
  textos y flujo propios (sin "viajeros", "voucher" ni "pick up").
- **Idiomas (TranslatePress):** dos fuentes de traducción.
  - Textos del theme: `languages/*.po` → `.mo`. En Mendoza el `.mo` se compila en el servidor con
    `wp i18n make-mo` y se trae a local.
  - Textos de la base (menús, títulos, contenido): diccionario de TranslatePress. Los cambios van en los scripts de la
    Fase 6, para que lleguen a producción.

### Fase 5 · Verificación (cada pantalla, antes de mostrarla)

Checklist del handoff (§15 y §16), automatizado con `verify/r1/`:

| Script | Qué controla |
|---|---|
| `r1-a11y.js` | axe + desbordes en 6 anchos, estados abiertos (modales, menús) |
| `r1-flow.js` | reserva, edición del carrito, checkout |
| `tagsqa.js` | catálogo: filtros, etiquetas, hojas en celular |
| `pie.js` | nada se dibuja debajo del pie (restos de Elementor) |
| `seo.js` | enlaces internos rotos, canonical, descripciones, BreadcrumbList |
| `herocontrast.js` | contraste de texto sobre fotos (peor caso, percentil 95) |
| `perf.js`, `imgs.js` | consultas, peso, imágenes sin dimensiones o mal servidas |
| `diff.js` | diferencias visuales contra el golden master: **guía de revisión, no aprobación automática** (el diseño cambia a propósito) |

Gate duro en cualquier sitio: sin desbordes horizontales, sin errores de consola, un solo H1, AA (contraste, foco,
teclado). Además, **paridad de secciones**: cada sección del mapa está en la página nueva con el mismo contenido
(textos, enlaces, fotos) que el sitio actual. Después, **revisión humana** antes de dar la pantalla por terminada.

### Fase 6 · Revisión del cliente

- Subir al staging y llevar un **documento de seguimiento** (en Mendoza: `cliente-test/REVISION-1-SEGUIMIENTO.md`)
  con cada pedido, qué se hizo y dónde.
- **Todo cambio de base de datos va en un script idempotente** (`cliente-test/scripts/r1-*.php`): menús, páginas
  nuevas, renombres de categorías, opciones de plugins, traducciones. Se corre en local y en staging, y el mismo
  script se corre en producción al lanzar. Nunca editar a mano en un solo entorno.
- Propuestas que dependen del cliente (por ejemplo, qué tours tienen pick up): CSV de propuesta + script con modo
  `aplicar` que solo se corre cuando el cliente aprueba.

### Fase 7 · Preservación SEO

1. Inventario de URL de producción (Fase 0) clasificado: **igual / cambia con 301 / se retira con motivo**.
2. Redirecciones 301 para todo lo que cambia o se retira, al contenido más cercano (no todo al home).
3. Comparar contra producción: H1, párrafos de texto SEO, preguntas frecuentes y enlaces internos de cada categoría y
   ficha (en Mendoza: 20 categorías y 95 fichas, por script).
4. Los textos SEO del sitio anterior van **en su sección original**, no juntos al final (lo pidió el equipo SEO).
5. Los enlaces dentro del texto se tienen que **ver como enlaces**: en Mendoza, texto oscuro con subrayado de color
   de marca, solo en bloques editoriales, nunca en menús ni botones.
6. Responder la auditoría del equipo SEO con el inventario y el estado de cada punto.

### Fase 8 · Lanzamiento

El lanzamiento **no migra contenido**: se activa el theme sobre la base de producción. Checklist (en Mendoza está en la
memoria del proyecto y en `REVISION-1-SEGUIMIENTO.md`):

1. Backup completo de producción.
2. Subir el theme y los plugins propios.
3. Correr los scripts de cambios (`r1-*.php`) en el orden documentado.
4. Subir imágenes nuevas (hero, fotos nuevas) a la biblioteca.
5. Activar el theme.
6. Desactivar Elementor, Elementor Pro y Jet\*.
7. `wp rewrite flush`.
8. Verificar caché, WebP y que **el cron de WordPress corra** (lo necesitan envíos programados y tareas de Woo).
9. Controles del día: rutas que solo existen en producción, una compra de prueba, emails, formularios, sitemap.

### Fase 9 · Después del lanzamiento

Monitorear 2 a 4 semanas (Search Console, errores 404, pedidos). Recién después borrar los plugins desactivados y los
datos de JetEngine que ya no se usan (`PLAN-SALIDA-JETENGINE.md` › Fase 5).

## 5. Qué se copia de Mendoza Tours a un sitio nuevo

> **Plantilla lista (2026-11-16):** todo lo de esta sección ya está separado y sin datos de Mendoza en
> `Local Sites/plantilla-sitio-lauke/` (theme con `site-config.php`, plugins, harness y plantillas de documentos). Su
> `README.md` explica cómo copiarla a un sitio nuevo. La tabla de abajo queda como referencia de qué es cada pieza.

| Pieza | Dónde está | Qué se adapta |
|---|---|---|
| Motor de contenido | `plugins/programon-content` | Nada (genérico) |
| Configuración del modelo | `plugins/lauke-content-model` | Se reescribe con los CPT y campos del sitio |
| Checkout, consultas, adicionales | `plugins/checkout-lauketours`, `lauke-consultas`, `lauke-adicionales-por-tour` | Textos, emails y reglas propias |
| Theme base | `themes/lauke-tours` | Se clona y se renombra. Tokens, estilos y bloques iguales; cambian logo, adaptadores (`inc/data/`) y plantillas compuestas según el mapa de secciones; `inc/compat/*` casi igual |
| Staging y guardia | `migration-harness/staging/` | Dominio, credenciales, lista de emails permitidos |
| Verificación | `migration-harness/verify/` + `verify/r1/` | `routes.js` y las URL de cada script |
| Plantilla de reglas | `CLAUDE.md` (raíz) | "Estado actual del proyecto" y entorno |
| Patrón de scripts de cambios | `cliente-test/scripts/r1-db.php` | Contenido; el patrón (idempotente, con `$log`) se mantiene |

Como los sitios no tienen diseño propio, los bloques se reusan tal cual: lo que cambia por sitio son los datos (textos,
fotos, menús, contactos), el logo y qué bloques lleva cada página. Si más adelante un sitio trae diseño propio, se
mantiene la estructura y se reemplazan tokens y estilos.

## 6. Reglas de trabajo (valen para cualquier sitio)

- **No inventar:** sin diseño o sin fuente de datos, se documenta y se consulta.
- **No crear bloques nuevos sin consultar.** Toda sección se arma con el catálogo; si no encaja, se combina o se
  consulta. Lo mismo para botones o controles que no estén en el sitio actual ni en el theme.
- **Los tokens del design system no se modifican.** Colores derivados (grises, overlays) con `color-mix()` a partir
  de los tokens.
- **Decisiones de contenido** (qué se retira, a dónde redirige, qué categoría va en el home): consultar con una
  recomendación.
- **Accesibilidad AA siempre.** Si un pedido del cliente no la cumple (por ejemplo, texto naranja sobre blanco),
  proponer una alternativa que sí.
- **No tocar producción ni integraciones vivas** sin coordinar. Nada de datos personales de clientes en local o
  staging. Emails de prueba solo a direcciones del equipo.
- **Borrar lo que se crea para probar** (pedidos, reservas, gift cards, emails de Mailpit) al terminar cada prueba.
- **Verificar antes de afirmar:** probar con datos reales (dos emails distintos, una compra completa, el cron) antes
  de decir que algo funciona de cierta forma.

## 7. Problemas que ya resolvimos (para no volver a perder tiempo)

| Problema | Solución |
|---|---|
| `wc_get_products()` no devuelve los tours de YITH Booking (tipo de producto propio) | `get_posts()` con `tax_query` sobre `product_cat` |
| WordPress agrega `sizes="auto"` a imágenes diferidas e ignora el `sizes` propio (fotos pixeladas) | Filtro `wp_img_tag_add_auto_sizes` en `false` alrededor de la llamada; calcular `sizes` según la proporción real |
| Fotos panorámicas en tarjetas verticales se ven pixeladas | `sizes` = alto de la tarjeta × proporción de la foto |
| Popups de Elementor se dibujan sin estilos debajo del pie | `elementor/theme/before_do_popup` + saltear el documento (`elementor-transition.php`) |
| Al desactivar Elementor se rompen páginas armadas con él | Reconstruirlas en el theme o retirarlas con 301 **antes** de desactivarlo |
| YITH Gift Cards agrega al carrito con su propio manejador y saltea `woocommerce_add_to_cart_validation` | Validar en `woocommerce_add_to_cart_handler_gift-card` con prioridad 1 |
| YITH programa los envíos con fecha ("send later") 6 h antes en UTC−3 | Filtro `ywgc_scheduled_gift_card_delivery_date_timestamp`: restar dos veces el desfase |
| El botón del email de gift card apunta a una página borrada (`?page_id`) | Revisar `ywgc_redirected_page` |
| SiteGround muestra un control antibots a herramientas automáticas desde la IP de la oficina | Perfil de Chrome persistente que pasa el control una vez; o probar en local |
| El staging no corre WP-Cron (`DISABLE_WP_CRON` sin cron del servidor) | Disparar a mano lo programado; en producción verificar el cron antes de lanzar |
| WhatsApp no muestra la miniatura | Una sola `og:image` (Yoast agregaba otra), que no sea el logo blanco; en Mendoza se genera de 1200×630 a partir de la foto del hero |
| Overflow de una fila de chips en dos líneas | Una línea + "Ver todas" que abre la misma hoja que en celular (`sheet.js`, `data-chip-overflow`) |
| Contraste de texto sobre fotos | Doble capa de overlay del lado del texto; medir con `herocontrast.js` |
| Los enlaces del contenido se veían como texto | Estilo solo para `a:not([class])` dentro de contenedores editoriales |
| Para simular un sitio sin WooCommerce se filtró `option_active_plugins` y un plugin guardó esa lista filtrada: WooCommerce quedó desactivado de verdad | Nunca simular desactivaciones sin bloquear la escritura: `pre_update_option_active_plugins` devolviendo el valor viejo, y comparar la lista antes y después |
| Datos del staging desactualizados respecto de producción | Al comparar, revisar la fecha de modificación en producción: lo editado después de la copia está al lanzar |
| La CDN de Hostinger (Cloudflare) guarda el HTML aunque la página mande `no-store`: una página personal ("Mis reservas" por cookie) podía quedar en caché para todos | Probar con `?t=<azar>` dos veces (MISS → HIT = guarda). Solo saltea con cookies que contengan `wordpress_logged_in` o las del carrito de Woo: las cookies de sesión propias llevan ese texto en el nombre. Además `DONOTCACHEPAGE` y exclusiones de la caché del plugin (WP Fastest Cache) |
| En Hostinger, el vaciado de LiteSpeed Cache no llega a su CDN, y la CDN ignora `s-maxage`/`no-store`: guarda el HTML por horas y los cambios del admin no se ven | LiteSpeed Cache (no WP Fastest Cache) y vaciar todo al guardar contenido sin página propia (promociones, reseñas, ajustes, menús). Para la CDN: vaciado por la API de Hostinger (`…/websites/{dominio}/cdn/purge`) o no usar la CDN de Hostinger para HTML |
| Después del lanzamiento, las categorías no tenían foto, título, bajada, texto ni preguntas: el script de lanzamiento copiaba contenido de entradas pero no la meta de términos | El script de lanzamiento lleva también la meta de términos (solo si en destino está vacía). Después del lanzamiento, comparar local y producción contando valores por campo (entradas y términos) |
| Smush (lazy load) cambia `src` por `data-src` y el carrusel mide alto cero en la primera carga | `wp_smush_lazyload_image_tag_names` vacío + `smush_skip_image_from_lazy_load` (las `<source>` de `<picture>` van por ese otro camino) |

## 8. Cómo arrancar un sitio nuevo con Claude Code

1. Crear la copia local del sitio y copiar la plantilla (`plantilla-sitio-lauke/`, ver su README). Si no está a mano, copiar `migration-harness/` (sin `cliente-test/`, `verify/baselines/` ni
   `verify/diffs/`) y el `CLAUDE.md`.
2. Reescribir en `CLAUDE.md` la sección "Estado actual del proyecto" y la de entorno (socket, dominio de producción,
   staging).
3. Reescribir `verify/routes.js` con las páginas del sitio. `design/` queda con el handoff de Mendoza como referencia
   del design system (no hay Figma propio).
4. Pedirle a Claude Code, en este orden:
   - "Hacé el relevamiento de la Fase 0 de `GUIA-MIGRAR-OTROS-SITIOS.md`, incluido el mapa de secciones con los
     bloques del catálogo";
   - "Armá el `CONTENT-MODEL.md` y marcá lo que falta";
   - "Construí la página tipo X componiendo los bloques del mapa y verificala con la Fase 5";
   - y así con cada pantalla.
5. Mantener el documento de seguimiento y los scripts de cambios desde el primer pedido del cliente.
