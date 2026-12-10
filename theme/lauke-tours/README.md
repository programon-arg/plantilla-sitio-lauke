# Lauke Tours — theme

Theme propio, server-rendered, que reemplaza Elementor + Crocoblock. Spec y reglas:
`migration-harness/` (DEV-HANDOFF, ARQUITECTURA-DESTINO, CONTENT-MODEL) y `CLAUDE.md` raíz.

**Estado: v0.1.0 — esqueleto. NO activado.** El sitio sigue con `hello-elementor`.

## Estructura

```
style.css / functions.php      cabecera + bootstrap
tokens/_tokens.css             design tokens (handoff §4) — única fuente de valores
assets/css/fonts.css           Plus Jakarta Sans self-host (OFL, subset latin)
assets/css/base.css            reset, tipografía, .wrap, foco, primitives CSS (button, links, sr-only)
assets/css/layout.css          topbar, header, nav mobile, footer, page shell
assets/js/nav.js               menú mobile (aria-expanded, Escape, scroll lock, foco)
inc/setup.php                  supports (woocommerce, custom-logo, title-tag), menús
inc/enqueue.php                assets (versión por mtime)
inc/template-helpers.php       lauke_pattern() / lauke_primitive() / lauke_icon()
inc/data/globals.php           adaptador Global settings (admin › Ajustes del sitio, opción `lauke_ajustes`)
inc/compat/elementor-transition.php   convivencia con Elementor Pro (borrar al desinstalarlo)
components/primitives/         button, icon-sprite
components/patterns/           site-header, site-footer
header.php / footer.php / index.php / 404.php
```

> Los partials viven en `components/` y no en `patterns/` porque WordPress reserva
> `/patterns` del theme para block patterns (auto-registro con header obligatorio).

## Convivencia con Elementor (transición)

Con este theme activo y Elementor Pro todavía instalado:
- Theme Builder **no** reemplaza header/footer ni single/archive (registramos las ubicaciones
  sin `overwrite` y quitamos su `template_include`).
- El kit global (`elementor-kit-N`) solo queda en `<body>` de páginas cuyo contenido sigue
  hecho con Elementor; ahí el contenido se ve como hoy, dentro del chrome nuevo.

## Configuración pendiente al activar
- Activar el plugin `lauke-woo-compat` (emails al cliente multi-idioma que vivían en hello-elementor).
- Activar el plugin `lauke-hoteles` y **desactivar el snippet #6** "Hotel Context Header & Checkout" (Code
  Snippets) en el mismo paso: con este theme el snippet ya no hace falta (sus reglas CSS/JS son para
  Elementor). En local ya está así (2026-10-07).
- Activar el plugin `lauke-consultas` (formularios de Contacto y de /hoteles/). Con el theme anterior no se usa.

- **Menús** (Apariencia › Menús): asignar `primary`, `mobile`, `footer-1..3` y `footer-sites`.
  El título de cada columna del footer es el nombre del menú. Según Figma hay que crear:
  "Tu próxima experiencia", "Conocé Mendoza", "Estamos para ayudarte" (columnas) y los chips
  de destinos (Bariloche, Ushuaia, Iguazú, Calafate Tours, Hoteles en Mendoza, Empresas).
  Un ítem padre con URL `#` se muestra como botón desplegable ("Tours ▾").
  El adaptador quita el HTML de los títulos (los menús "+ Iconos" traen `<i class="fa-…">`).
- **Logo**: header usa `custom_logo` (hoy adjunto #9580); footer usa la versión naranja/blanca
  (#10093). Sellos, medios de pago, redes, Maps y legajo salen del footer Elementor actual (#5137).

## ⚠ Pendientes sin diseño/fuente (no inventar)

- Clima de Mendoza en la topbar (handoff §11.10: integración a definir).
- Panel desplegable del nav: Figma muestra "Tours ▾" pero no el panel abierto; hay una versión
  mínima con tokens (accesible: disclosure + Escape + click afuera). Validar con diseño.
- Destino del ícono de asesor (headset) del header: hoy va a `/contacto/`.
- Footer: URLs de los chips Iguazú, Calafate y Empresas (no están en el sitio actual); páginas de
  columnas que quizás no existen (Inspirate, Guía de Mendoza, Mis reservas demo, Explorá destinos).
- Medios de pago: Figma muestra logos sueltos; se usa la imagen compuesta actual (#19492).
- Legajo EVT N° 17883: no está en Figma pero el footer actual lo muestra (dato regulatorio de
  agencia de viajes) → se mantiene en la línea inferior. Confirmar ubicación con diseño.
- Foco sobre el footer oscuro: `color.focus` no llega a 3:1 sobre `color.text.primary`; en el
  footer el anillo usa `color.surface.base`. Superficies elevadas del footer (chips/sellos) se
  derivan con `color-mix` de tokens existentes.
- Estilos de Woo: siguen los default hasta reconstruir carrito/checkout (checkout CLÁSICO obligatorio).
- Contraste del naranja de marca como texto: `color.brand.primary` (#FF9D18) sobre blanco
  no llega a AA (~2:1). Por eso el eyebrow sobre fondo claro usa `color.text.secondary` y
  el hover del nav es un subrayado naranja (no texto naranja). Sobre fondo oscuro el naranja
  sí da AA. Consultar con diseño si se quiere un tono de texto de marca en el design system.

## Home (`front-page.php`), completo según Figma (2026-10-14)

Secciones en el orden de Figma: hero, beneficios, categorías, promociones, tours con filtros, paquetes, hoteles, servicios, reseñas, blog, preguntas frecuentes, CTA y otros destinos. Datos en `inc/data/home.php`; plantillas en `components/patterns/home/`.

**Fuentes de cada sección**
- **Promociones:** CPT `promociones`.
  - Campos: imagen de computadora (destacada), imagen de celular, enlace, texto alternativo y orden.
  - Se cargaron las 9 piezas del slider de Elementor del home anterior.
  - Sin autoplay (WCAG 2.2.2).
- **Tours:**
  - Filtros Destacados / Vinos y sabores / Aventura / Montaña: enlaces a la categoría sin JS, filtro en el lugar con `home.js`.
  - "Destacados" = los marcados en Woo y, si no llegan a 8, los más vendidos (hoy hay uno solo marcado). Cada filtro muestra los 8 más vendidos de la categoría, con subcategorías.
- **Paquetes:** 3, con `lauke_get_package_cards()`.
- **Hoteles:** los 4 primeros por orden.
- **Servicios:** autos, aeropuerto (Traslados con `?recorrido=aeropuerto`) y viaje a medida.
- **Reseñas:** CPT `resenas`, en el idioma de la página. La puntuación, la cantidad de opiniones y el enlace a Google salen de Ajustes del sitio › Home: se actualizan a mano, sin integración con Google.
- **Preguntas frecuentes:** Ajustes del sitio › Home. Son las 7 del home anterior, que son las mismas de Figma, con schema `FAQPage`.
- **Otros destinos:** fijos en el adaptador (filtro `lauke_home_destinations`). ⚠ Calafate e Iguazú van sin enlace hasta confirmar su sitio.
- **Fotos de servicios y destinos:** de Figma, en `assets/img/home/` (recursos de diseño que viajan con el theme).

**No se muestra:** la newsletter, hasta definir el proveedor.

Las tarjetas PackageCard y HotelCard y el carrusel pasaron a `components.css`, porque ahora las usa también el home.
- Filtros de tours (Destacados / Vinos / Aventura / Montaña) y ubicación en la TourCard.
- Categorías de Figma "Gastronomía" y "Experiencias privadas" no tienen equivalente con tours
  publicados; se muestran Vinos, Aconcagua, Aventura, Experiencias y Traslados.
- Popups de Elementor Pro mientras Elementor esté activo:
  - Con este theme no se imprimen los que el theme reemplaza: #21729 "Selector de divisas", #5075 "Sidemenu" y #16459 "Botón Flotante Empresas" (`lauke_replaced_popups`, en elementor-transition.php).
  - #12898 "Promo Vendimia" (home) está en borrador desde 2025: no se muestra y no se reemplaza (decisión 2026-10-13).
  - En las páginas donde no queda nada de Elementor (por ejemplo hoteles), no se carga `elementor-frontend` si falta su configuración. Lo encola otro plugin, y sin esa configuración daba un error de JS (`lauke_drop_unconfigured_elementor_frontend`).

## Ficha de tour (`single-product.php`) — 2026-10-03

- Datos: `inc/data/tour-detail.php` (`lauke_get_tour_detail()`), mapeo y decisiones en
  CONTENT-MODEL › Ficha de tour. Patterns en `components/patterns/tour/`, estilos `assets/css/tour.css`,
  comportamiento `assets/js/tour.js` (galería/visor con video, "Ver más", nav de secciones, compartir,
  modal "Sumá otra experiencia" antes de agregar al carrito).
- Reserva: formulario de **YITH** tal cual (lógica, personas por tipo, servicios/adicionales, totales);
  el theme solo lo viste. Probado: fecha → personas → total → modal → carrito.
- En la ficha no se cargan las hojas de Woo (pisaban `.button`); avisos de Woo con estilo propio.
- Elementor: en páginas que renderiza el theme ya no se carga el CSS del kit global (#5042, su
  `a { color: #FFAC29 }` rompía contraste) ni el de plantillas viejas; solo el de popups.
- Verificado en Luigi Bosca / Alta Montaña / Cosecha (privado, grupal, solo consulta): sin overflow
  a 320–1440, SEO idéntico al actual (title, description, canonical, OG, JSON-LD, 1 H1), axe sin
  violaciones en la ficha, teclado en visor (Enter/flechas/Escape + retorno de foco).
- Decidido (2026-10-05): sin copys "Antes de navegar" ni rótulos de pasos; el panel de YITH
  (adultos/menores/infantes, servicios) prevalece sobre el diseño; tours con categoría interna
  (`reservas`, `descuento-especial`) no muestran categoría.

## Catálogo (`page-todos.php`, `taxonomy-product_cat.php`, `taxonomy-ubicaciones.php`) — 2026-10-06

- Datos: `inc/data/catalog.php` (`lauke_get_catalog()`); patterns `components/patterns/catalog/`;
  estilos `assets/css/catalog.css`; `assets/js/catalog.js` (buscador → URL de la categoría elegida;
  ordenar al cambiar). Sin JS todo funciona por GET.
- Filtros por GET (`q`, `categoria`, `zona`, `orden`, `pagina`): se conservan al volver de una ficha.
  Mismo conjunto de tours que el `/todos/` actual (85; sin categorías internas ni ocultos).
- "Menor precio": índice de precios por persona en transient (1 h; se borra al guardar un producto).
  Precio 0 en YITH = "Consultar precio" (como la web actual).
- Contenido SEO de cada categoría: term meta (`titulo`, `bajada`, `imagen`, `contenido`, `preguntas`),
  migrado con `migration-harness/scripts/importar-contenido-categorias-elementor.php`. Subcategorías
  sin contenido propio heredan texto y FAQ del padre (como hacía la plantilla de Aventura).
  `/ubicaciones/san-rafael|malargue/` usan el contenido de la categoría de igual slug (compartían plantilla).
- `/todos/` tiene la plantilla de página "Elementor ancho completo": `lauke_migrated_pages()` (compat)
  fuerza la plantilla del theme en páginas migradas.
- Tarjeta de tour: ubicación + duración; etiqueta = `tag` (temporada) o categoría.
- Verificado: sin overflow 320–1440; SEO idéntico (title, description, canonical, OG, JSON-LD) en
  `/todos/`, `/categoria/vinos/`, `/categoria/aventura/` (H1 de `/todos/` se mantiene "Tours en Mendoza");
  axe sin violaciones; guardar categorías sin cambios deja el contenido idéntico.
- ⚠ PENDIENTE (cliente): fotos de "Hoteles" y "Alquiler de auto" en "Viví Mendoza a tu manera" (hoy
  placeholder). Se cargan con el filtro `lauke_catalog_explore` (o pasar los IDs de imagen).
- ⚠ "Descuento especial" (`/categoria/descuento-especial/`) sigue con su plantilla Elementor hasta la
  etapa de marca blanca de hoteles (no se migró su contenido).

## Paquetes (`archive-paquetes.php`, `single-paquetes.php`) — 2026-10-06

- Datos: `inc/data/packages.php`; primitive `package-card`; patterns `package/*`; reusa los patterns de la
  ficha de tour (encabezado, galería/visor, datos clave) y `tour.css`; propio en `package.css`.
- Consulta por WhatsApp (panel "Cotización personalizada" y bloque al pie del listado), sin formulario.
- Listado: los 8 publicados (el actual mostraba 6 por un límite por defecto de Jet), H1 "Paquetes".
- `lauke_rich_text()`: muestra HTML heredado de Jet sin íconos Font Awesome vacíos, con `[gallery]`
  procesado y nombre accesible en imágenes enlazadas sin alt. No modifica datos.
- Verificado: SEO idéntico (listado y ficha), sin overflow 320–1440 en los 8, axe sin violaciones.
- ⚠ El plugin "Tiled Gallery Carousel" emite avisos PHP ("Array to string conversion", línea 261) con
  algunas imágenes de galerías: pasa igual en la ficha vieja; solo se ven en local (display_errors).
- ⚠ Contenido: "Mendoza express" tiene repetido "Tener efectivo disponible para gastos adicionales."

## Bodegas (`archive-bodegas.php`, `taxonomy-ubicaciones-bodegas.php`, `single-bodegas.php`) — 2026-10-06

Sin pantalla en Figma: composición del prototipo con componentes existentes (CONTENT-MODEL › Decisiones ›
Bodegas). Adaptador `inc/data/wineries.php`; listado y zona comparten `patterns/winery/archive.php`.
- Tarjeta = primitive `tour-card` (zona, "Desde $" de `precio-desde`). Destacadas primero.
- Ficha = layout de paquete: galería + panel "Elegí tu visita" (WhatsApp de Ajustes del sitio), datos clave,
  "Qué esperar en tu visita" (`descripcion`), tours vinculados (bloques YITH del contenido, solo publicados)
  y "También podría gustarte".
- `package/consult-panel` acepta eyebrow/text/points/note opcionales (Paquetes sin cambios).
- Arreglo compartido: galería con una sola foto en mobile (≤700px) quedaba con una fila de 452px.
- ⚠ Contenido a cargar por el cliente: descripciones (Sin Fin tiene Lorem ipsum), galerías, tipos de
  visita reales, precios. Mapa: pendiente de decisión.

## Carrito, checkout y pedido recibido — 2026-10-07

Flujo de Figma "Reservar" con viajeros después del pago. Todo en `migration-harness/CHECKOUT.md`
(decisiones, contrato con Woo/plugins, verificación, preguntas abiertas).
- Plantillas: `page-carrito.php`, `page-checkout.php`, `page-thank-you.php` + `woocommerce/cart/*`,
  `woocommerce/checkout/*` (estructura de Woo intacta; `#order_review` se reparte con `display: contents`).
- Declara `add_theme_support( 'checkout-lauketours-post-payment' )`: activa el modo post-pago del plugin
  `checkout-lauketours` (ver su `CAMBIOS.md`).
- Pasos 3–5 con cabecera/pie reducidos (`site-header-checkout`, `site-footer-checkout`).
- ⚠ Al desactivar Elementor Pro, "pedido recibido" vuelve a `/checkout/order-received/`: redirigir `/thank-you/…`.
- Marca blanca de hoteles: resuelta en la etapa de Hoteles (abajo); el checkout toma la paleta por tokens.

## Hoteles y marca blanca (`archive-hoteles.php`, `single-hoteles.php`) — 2026-10-07

Plan: `PLAN-HOTELES-MARCA-BLANCA.md`. Contexto y marca del hotel: plugin `lauke-hoteles`
(`lauke_hotel_context()`); el theme declara `add_theme_support( 'lauke-hotel-context' )` y dibuja.
Adaptador `inc/data/hotels.php`.
- **Directorio `/hoteles/`** (Figma "Hoteles"): primitive `hotel-card` (foto, nombre, "Mendoza, Argentina",
  flecha), grilla de 4, y el bloque "Encontrá tu alojamiento ideal" por WhatsApp (el formulario de Figma
  se conecta en la etapa de Contacto).
- **Ficha simple** (hotel sin landing; prototipo): galería, dirección, "Consultá por tu estadía" (WhatsApp
  con el nombre del hotel en el mensaje) y "Ver habitaciones" (meta `url`, motor externo).
- **Landing de marca blanca** (hotel con "Landing de marca blanca" = Sí): sin Figma, recrea la plantilla
  Elementor #19681 con componentes del theme: nombre + compartir, banner desktop/mobile, "Viajá mejor,
  pagá menos" con los 3 beneficios y "Actividades disponibles" (`tours-relacionados`, tarjetas de tour
  con `?hotel_id`).
- **Contexto de hotel** (todo el recorrido hasta el pedido recibido): `site-header-hotel` (logo del hotel →
  landing, WhatsApp "Les escribo desde {hotel}", carrito), pie reducido, paleta del hotel sobre
  `--color-brand-primary/-hover` + `--color-on-brand` (texto sobre el color, con contraste AA calculado por
  el plugin). En la ficha de tour: sin breadcrumb, y relacionados/"Sumá otra experiencia" con tours del
  hotel. Joinchat también sale con el mensaje del hotel. Popups de Elementor ocultos (transición).
- `--color-on-brand` no es un token nuevo: es un valor de contexto que solo existe con hotel activo; los
  componentes con fondo de marca lo usan con `var(--color-on-brand, var(--color-text-primary))`.
- Arreglo compartido: galería de ficha en mobile: la foto principal se superponía a la fila siguiente
  (alto fijo de 240px en una fila de 120px). Afectaba tours, paquetes y bodegas.
- `tour/header` acepta `share_label`/`copy_label` y `tour/facts` acepta `facts_label` (bodega y hotel ya no
  dicen "tour" en los lectores de pantalla).

## Blog (`archive-blog.php`, `taxonomy-categoria-del-blog.php`, `single-blog.php`) — 2026-10-07

Figma "Blog Index" y "Blog post"; decisiones en CONTENT-MODEL. Adaptador `inc/data/blog.php`.
- **Listado** (`/blog/` y `/categoria-del-blog/{slug}/`): primitive `post-card` (la misma del home), 15 por
  página, buscador del catálogo con texto (`q`) + categoría (sin JS).
  - Solo categoría → redirige a la URL de la categoría.
  - Los filtros van en la consulta principal: la paginación y los 404 son los de WordPress.
- **Nota:** antetítulo con la categoría (enlace), H1, foto, fecha "lunes 01 Abr 2024", contenido del editor de bloques (`.blog-prose`) y panel lateral "Te acompañamos" (Explorar Tours + WhatsApp).
  - Debajo: caja "Lauke Mendoza Tours", compartir (el de la ficha) y "Blogs relacionados".
- Los separadores (`wp:spacer`) del contenido no se muestran: el ritmo lo da `.prose`.
- `catalog/pagination` acepta `label`. Golden master del blog: `baselines/old/blog*__1440.png`, renderizado con hello-elementor por CLI (el listado viejo carga las notas por AJAX: sale vacío).

## Contacto (`page-contacto.php`) y formularios de consulta — 2026-10-08

Figma "Contacto". El formulario lo procesa el plugin `lauke-consultas` (ver su README). Adaptador: `inc/data/contact.php`.
- **Contacto directo:** emails, WhatsApp y dirección salen de Ajustes del sitio.
- **"Agendar una llamada":** abre WhatsApp con "¡Hola! Quiero coordinar una llamada." (decisión 1).
- **Foto de "¿Preferís hablar?":** se exportó de Figma y está en la biblioteca de medios (#22943).
- **"Seguínos en redes":** no está en Figma, así que no se migró.
- **Pattern `form/consult-form`:** formulario genérico.
  - Label visible, error debajo del campo y resumen de errores con enlaces.
  - Funciona sin JS. `forms.js` lleva el foco al resumen o al mensaje de éxito y evita el doble envío.
- **Pattern `form/inquiry-panel`:** el bloque "Encontrá tu alojamiento ideal" de `/hoteles/`. Sin el plugin, vuelve al bloque de WhatsApp.
- **Estilos de campos:** `.form-field`, `.form-grid` y `.form-errors` pasaron de checkout.css a components.css, compartidos con el paso Viajeros.
- Popup de Elementor "Seleccionar idioma y moneda": ya no se imprime con este theme (2026-10-13; ver Selector de idioma y moneda).

## Selector de idioma y moneda (header) — 2026-10-13

Figma "Nav". El selector es solo la interfaz: traduce TranslatePress (URLs `/en/` y `/pt/`, sin cambios) y cambia la moneda YITH Multi Currency.
- **Datos y cambio de moneda:** adaptador `inc/data/switchers.php`.
  - Idiomas: la URL de la página actual en cada idioma, con la API de TranslatePress.
  - Monedas: las habilitadas en YITH.
  - El cambio de moneda va por enlace (`?lauke_moneda=USD`) y usa `change_currency()` de YITH, la misma función que su widget por AJAX: guarda cookie y sesión y redirige sin el parámetro. Funciona sin JS.
- **Pattern `header-switchers`:**
  - Desktop: "🇦🇷 ES ⌄" y "ARS ⌄".
  - ≤700 px: un solo "ES · ARS ⌄" con los dos grupos.
  - Usa `<details>`; `nav.js` cierra con clic afuera y con Escape (devuelve el foco).
  - `data-no-translation`: TranslatePress no traduce los nombres de idiomas ni de monedas.
- **Dónde aparece:** en la cabecera completa y en la de marca blanca. No en los pasos del checkout, para que nadie cambie la moneda a mitad del pago.
- **Celulares angostos (≤600 px):** logo, selector y espaciado más compactos para que entre todo a 320 px.
- **Prueba de humo:** `node verify/smoke/switchers.js`.
- **⚠ Traducción:** los textos nuevos del theme no tienen traducción en TranslatePress. Se traducen al final, con todas las páginas listas (decisión 2026-10-13).

## Traslados y Quiénes somos (`page-traslados.php`, `page-quienes-somos.php`) — 2026-10-13

Figma "Traslados Privados" y "Quiénes somos". Adaptador: `inc/data/institutional.php`. Patterns: `institutional/transfers` e `institutional/about`. Estilos: `assets/css/institutional.css`.
- **Equipo y flota:** salen de los CPT `equipo` y `flota` (admin › Equipo / Flota, con orden por el campo "Orden").
- **Formulario de cotización:** es el `traslado` de `lauke-consultas`. Admite campos de un tercio (`third`) y hora (`time`), y valores iniciales por contexto (`defaults`).
- **Carrusel genérico:** primitive `carousel-controls` + `assets/js/carousel.js`. La lista se recorre con scroll y snap; las flechas desplazan una "página" y se deshabilitan en los extremos. Sin JS, la lista se sigue recorriendo con scroll.
- **Íconos nuevos en el sprite:** `plane`, `tag`, `user`.
- `.icon-button--framed` pasó de tour.css a components.css.
- **Foto del cierre de Traslados:** se exportó de Figma (#22962).
- **Golden master:** las páginas Elementor se renderizaron con `verify/render-old.php` y se guardaron en `baselines/old/{traslados,quienes-somos}__1440.png`.
- **Prueba de humo:** `node verify/smoke/institutional.js`.

## Pasada de fidelidad (2026-10-08)

Comparación de todas las pantallas construidas contra Figma y auditoría del CSS contra el design system. Lo corregido, lo que necesita decisión de diseño y la deuda técnica están en `migration-harness/FIDELIDAD.md`. Para repetirla: `verify/fidelity-capture.js` y los pares en `verify/fidelity/pairs/`.

## Ajustes del sitio (Global settings)

WhatsApp (número, teléfono visible, mensaje inicial), emails, dirección y mapa, logo del pie, legajo EVT y
redes se editan en admin › **Ajustes del sitio** (plugin `lauke-content-model`, motor `programon-content`).
Se guardan en la opción `lauke_ajustes`; los valores que el sitio usaba se cargaron como iniciales.
`lauke_get_globals()` los lee; un campo vacío no se muestra. `lauke_whatsapp_url()` arma el enlace de
consulta con el mensaje inicial (sin número → página de contacto). El botón de arrepentimiento sin email
cae a /contacto/.

**Enlace "Empresas"** (reemplaza el popup #16459): en la barra superior de todo el sitio, junto a "Hablá con un
experto local" (revisión del cliente #1, 2026-10-26; antes era una pestaña flotante solo en el home, ya eliminada).
Texto y enlace en Ajustes del sitio › Botón "Empresas" (iniciales: "Empresas", https://lauketours.com/); enlace
vacío = no se muestra.

Campos nuevos en una página de ajustes toman su valor inicial una vez, aunque la opción ya exista
(`Programon_Content_Options::seed`); un campo vaciado en el admin queda vacío.

⚠ El plugin **Joinchat** (botón flotante de WhatsApp) tiene su propio número y mensaje (+542615886994, sin
el 9). A definir con el cliente si se mantiene y si toma el número de estos ajustes.

## Traducciones (inglés y portugués), 2026-10-14

Los textos del theme y de los plugins propios se traducen con archivos `.po/.mo`, no en la base de datos. Así viajan con el código al temporal y a producción.
- **Theme:** `languages/{en_US,pt_BR}.{po,mo}` y la plantilla `languages/lauke-tours.pot`.
- **Plugins:** `lauke-consultas/languages/` y `lauke-hoteles/languages/` (`{dominio}-{locale}`).
- **Carga:**
  - el theme: `load_theme_textdomain` en `inc/setup.php`;
  - los plugins: `load_plugin_textdomain` en `init`.
  - TranslatePress cambia el locale en `/en/` y `/pt/`, y WordPress toma estos archivos.
- **No se traducen** los textos que solo ve el equipo: admin, emails internos a reservas y nombres de ubicación de menús.
- **Al agregar textos nuevos:**
  1. `wp i18n make-pot . languages/lauke-tours.pot --domain=lauke-tours`
  2. `wp i18n update-po languages/lauke-tours.pot languages/`
  3. Traducir los `msgstr` vacíos.
  4. `wp i18n make-mo languages/`
- **Contenido de la base** (menús, flota, roles del equipo, tipos de persona de YITH): se tradujo en TranslatePress (`wp_trp_dictionary_*`, status 2). ⚠ En el lanzamiento, esas filas hay que llevarlas a producción o cargarlas en el editor de TranslatePress. Son 22 textos (lista en `migration-harness/CONSULTAS-CLIENTE.md`).
- **Contenido heredado sin traducir** (también en producción): itinerarios y textos de tours, paquetes, notas del blog, reseñas y textos alternativos de imágenes. Lo carga el cliente en TranslatePress.

## Voucher de la reserva (PDF), 2026-10-14

Lo arman `inc/data/voucher.php` (datos, descarga y enlace en emails) y `components/patterns/voucher/document.php` (plantilla). Ejemplos en `migration-harness/ejemplos/`.

- **Cuándo:** solo con el pago acreditado (`lauke_order_payment_state() === 'paid'`).
  - Pasarelas online (tarjeta, PayPal, Pix…): pedido en Procesando o Completado.
  - Pago a gestionar con agente, transferencia y efectivo MP: recién cuando el equipo pasa el pedido a **Completado**.
  - Antes de eso, el paso "Listo" avisa que va a estar disponible al acreditarse el pago.
- **Dónde:**
  - botón "Descargar voucher (PDF)" en el paso "Listo";
  - enlace "Descargá el voucher de tu reserva (PDF)" en los emails al cliente con el pago acreditado (`woocommerce_email_after_order_table`).
  - Es un enlace, no un adjunto. No hay "Mi cuenta": la compra es como invitado.
- **Acceso:** `/?lauke_voucher={pedido}&key={order_key}`. La clave del pedido es el permiso, igual que en "pedido recibido". Con una clave incorrecta da 404; sin pago, redirige a "pedido recibido".
- **No se guarda:** se genera en cada descarga con los datos actuales del pedido. Si cambian los viajeros, el voucher sale actualizado. El enlace vale mientras exista el pedido.
- **Idioma:** el de la URL (`/en/`, `/pt/`). El contenido de la base (nombre del tour, política, medio de pago) sale como está cargado.
- **PDF:** Dompdf de YITH Booking (`lib/dompdf`). Se envía fuera de los buffers porque TranslatePress cortaba el archivo en `/en/` y `/pt/`.

## Mis reservas (`/mis-reservas/`), 2026-10-14

Acceso sin cuenta: la persona pone su email y recibe un código de 6 dígitos más un enlace de entrada directa. Ve todas sus reservas con ese email, con su estado, los viajeros (completar o revisar) y el voucher.
- **Archivos:**
  - `inc/data/my-bookings.php`: ruta propia (sin página en la base), envío y verificación por admin-post, cookies firmadas, datos;
  - `mis-reservas.php` y `components/patterns/account/my-bookings.php`: plantilla;
  - CSS en `checkout.css`.
- **Seguridad:**
  - código y enlace guardados como HMAC en un transient de 15 min, con 5 intentos;
  - un envío por minuto por email y 5 pedidos cada 15 min por conexión;
  - la respuesta es igual haya o no reservas;
  - sesión de 24 h en una cookie HttpOnly firmada;
  - el enlace es de un solo uso;
  - la página es `noindex`.
- **Idioma:** el email sale en el idioma de la página desde donde se pidió.
- **Verificación de Woo:** Woo pide el email para ver "pedido recibido" de un invitado pasados 10 min o en otro navegador.
  - Con la sesión de Mis reservas no se pide (filtro `woocommerce_order_email_verification_required`).
  - El formulario de verificación tiene el estilo de Mis reservas (`woocommerce/checkout/form-verify-email.php`), y su enlace va a Mis reservas, no a Mi cuenta, que no existe.
- **Accesos:** desde el paso "Listo" ("Ver todas mis reservas"). ⚠ Para sumarlo al pie hay que agregar el ítem al menú (contenido).
- **Temporal:** los emails solo salen a `LAUKE_STAGING_MAIL_ALLOW`. A cualquier otro email, el código se muestra en pantalla (filtro `lauke_mis_reservas_show_code` del guard).

## Ajustes 2026-10-15

- **Alquiler de autos** (`/alquiler-de-autos/`, ex Elementor #5150): `page-alquiler-de-autos.php` + pattern
  `institutional/car-rental` + `lauke_get_car_rental_page()` (inc/data/institutional.php). Sin diseño en Figma: encabezado,
  motor de BookingCars en iframe (URL filtrable `lauke_car_rental_engine_url`), fila de beneficios y FAQ con schema; el
  contenido es el de la página anterior. La fila `.benefits` pasó a components.css.
- **Agregar al carrito** lleva directo al carrito y sin el aviso de Woo (inc/compat/woocommerce.php). El modal "Sumá otra
  experiencia" no se muestra en celular (≤700px).
- **Reseñas de Google:** `lauke_get_google_reviews()` (inc/data/home.php) lee los datos del plugin "Widgets for Google
  Reviews" (Trustindex, gratis: hasta 10 reseñas, descarga desde el admin). Con el plugin conectado, el home muestra esas
  reseñas (4–5 estrellas con texto) y su puntuación/cantidad; sin conectar, el CPT `resenas` y Ajustes del sitio.
- "Viví Mendoza a tu manera" (catálogo): fotos de Hoteles (19002) y Alquiler de autos (12245) de la biblioteca.
- Pestaña "Empresas": solo en el inicio.
- **Imágenes livianas (2026-10-15):** fotos del theme (assets/img/home) con variantes `-640.webp` / `-1280.webp` y
  `lauke_theme_img_srcset()`; al agregar una foto nueva, generar sus variantes. GIF animados de las promos: si junto al
  GIF hay un `.mp4` (y `-poster.jpg`), se muestra el video (`lauke_gif_video()`). El banner de hoteles bajó de 4,4 MB a
  357 KB. ⚠ El .mp4 y el póster están en uploads/2025/06: hay que subirlos a producción.
