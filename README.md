# Plantilla para migrar un sitio de Lauke (theme propio + herramientas)

Punto de partida limpio para migrar cada sitio de la empresa (Bariloche Tours, Ushuaia Tours, Hoteles, Salta, Iguazú…)
de Elementor + Crocoblock al theme propio, con el mismo método que Mendoza Tours y **sin datos de Mendoza**.

**Para arrancar con Claude Code:** `PROMPT-INICIAL.md` tiene el prompt para pegar y los de cada fase.

**Leer primero:** `harness/docs/GUIA-MIGRAR-OTROS-SITIOS.md`, que explica el método, el catálogo de bloques, las reglas y
los problemas ya resueltos.

## Qué hay adentro

```
theme/lauke-tours/          el theme con todos los bloques, sin datos de Mendoza
  site-config.php           ← LO PRIMERO QUE SE COMPLETA: destino, fotos, slugs, textos SEO, otros destinos
plugins/
  programon-content/        motor de modelo de contenido (genérico, no se toca)
  lauke-content-model/      configuración del modelo de contenido: EJEMPLO de Mendoza, adaptar
  lauke-consultas/          formularios de consulta (genérico)
  checkout-lauketours/      datos de viajeros, hospedaje, voucher, emails (genérico)
  lauke-adicionales-por-tour/  precio de adicionales por tour (genérico)
  lauke-woo-compat/         columna y edición rápida "Orden" del catálogo; emails de Woo con [trp_language] (genérico)
harness/
  docs/                     guía, arquitectura del theme, salida de JetEngine, checkout, accesibilidad
  plantillas/               CLAUDE.md, mapa de secciones, modelo de contenido, seguimiento, script de cambios
  staging/                  arma y protege el staging (guardia: sin emails, sin pagos, sin HTTP externo, noindex)
  verify/                   capturas, diff y controles (accesibilidad, flujo de compra, SEO, contraste, rendimiento)
```

## Cómo arrancar un sitio nuevo

1. **Copia local del sitio** en Local, desde producción. Verificar cuál es el dominio real de producción.
2. **Copiar la plantilla al sitio:**
   - `theme/lauke-tours` → `wp-content/themes/lauke-tours`
   - `plugins/*` → `wp-content/plugins/`
   - `harness/docs/*` y `harness/plantillas/*` → `migration-harness/` (y `plantillas/CLAUDE.md` a la raíz de `public/`)
   - `harness/staging` y `harness/verify` → `migration-harness/staging` y `migration-harness/verify`
   - `harness/staging/lauke-local-safety.php` → `wp-content/mu-plugins/` (bloquea AFIP, emails reales y Mailchimp en
     local; si el dominio local no es `lauke.local`, definir `LAUKE_LOCAL_HOST` en `wp-config.php`)
3. **Completar `CLAUDE.md`** (datos del sitio, socket de MySQL, dominio, staging).
4. **Relevamiento y mapa de secciones** (guía › Fase 0): cada sección del sitio actual → un bloque del catálogo.
5. **Modelo de contenido:** completar `CONTENT-MODEL.md` y adaptar `lauke-content-model` a los CPT y campos del sitio
   (mismas claves de meta que usa hoy JetEngine). Activar `programon-content` y el plugin de configuración.
6. **Completar `site-config.php`** del theme con las fotos, slugs y textos del sitio. Mientras falte lo básico, el admin
   muestra un aviso con lo que falta.
7. **Activar el theme en local**, armar los menús en las ubicaciones del theme (principal, pie 1 a 3, sitios hermanos) y
   construir página por página según el mapa (guía › Fases 3 a 5).
8. **Staging, revisión del cliente, SEO y lanzamiento:** guía › Fases 6 a 9.

## Sitios institucionales (sin tienda)

La mayoría de los sitios de la empresa no venden online. El theme funciona **sin WooCommerce** (verificado):

- **Sin tienda no aparecen:** carrito, selector de moneda, "Mis reservas", la sección de tours del home ni las pestañas.
  Las tarjetas de categorías de productos tampoco (no hay categorías de productos).
- **El botón principal de la portada** lleva a contacto, salvo que se configure otro en `site-config.php › home ›
  boton_hero`.
- **No instalar** WooCommerce, YITH Booking, YITH Gift Cards, `checkout-lauketours`, `lauke-adicionales-por-tour` ni
  `lauke-woo-compat`.
  Sí: `programon-content`, el plugin de configuración del modelo de contenido y `lauke-consultas` (formularios).
- **Bloques que se usan en un sitio institucional:** estructura (header, pie, migas), portadas, beneficios, Quiénes
  somos, página institucional genérica (`institutional/corporate.php`), preguntas frecuentes, formularios de consulta,
  blog, otros destinos, opiniones, cierres con foto. Ver el catálogo de bloques en la guía.
- **Si en el futuro el sitio vende:** se activan WooCommerce y los plugins de reservas, y el theme prende solo las
  fichas, el carrito, el checkout y las secciones de tours. Para entonces, seguir las fases de checkout de la guía.

## Qué hay que adaptar sí o sí

- **`site-config.php`:** todo, empezando por `destino`. Las fotos se dejan en 0 hasta tenerlas: el bloque se ve sin
  foto y no se rompe. Entre corchetes figura lo que tenía Mendoza, como referencia.
- **`assets/img/share/default.jpg`:** imagen por defecto para compartir (WhatsApp/redes), 1200×630. Hoy es una foto de
  Mendoza: reemplazarla. Si se elige la foto del hero en Ajustes del sitio, se genera sola a partir de esa.
- **Traslados (`inc/data/institutional.php` › `lauke_get_transfers_page`):** los recorridos (bodegas, Santiago de
  Chile), las fotos y la flota son de Mendoza. Reescribir si el sitio tiene traslados; si no, no crear la página.
- **Quiénes somos, Tu viaje a medida, Viajes corporativos:** los textos son de la empresa (valen para todos los sitios),
  pero revisarlos. Las fotos van en `site-config.php`.
- **Traducciones (`languages/*.po`):** los textos que nombran el destino cambiaron (ahora llevan `%s`), así que sus
  traducciones al inglés y al portugués quedaron sin coincidencia y hay que cargarlas de nuevo.
- **`harness/verify/routes.js` y las URL de `verify/r1/*.js`:** son las de Mendoza, como ejemplo; reescribirlas con las
  del sitio.
- **`lauke-content-model`:** quedó sin bodegas y sin valores por defecto de Mendoza (WhatsApp, dirección, preguntas
  del home); revisar los CPT que correspondan al sitio.

## Qué se sacó respecto de Mendoza Tours

- Todas las fotos fijas por ID (home, catálogo, institucionales, contacto, sellos del pie, logo de Google): ahora salen de `site-config.php`.
- Categorías, etiquetas y subcategorías de Mendoza (home, catálogo): ahora en `site-config.php`.
- Textos SEO del home de Mendoza: ahora en `site-config.php › textos_seo`, vacíos por defecto.
- Módulo de bodegas (retirado en Mendoza con 301), retiro de la Guía Mendoza y la redirección de Grupales a Clásicos
  (ahora genérica: `categorias_renombradas`).
- Datos del servidor de staging de Mendoza (host, usuarios, ruta de la clave).

## Cómo se verificó (2026-11-16)

**Sin WooCommerce** (sitio institucional simulado, sin escribir en la base): las páginas institucionales, el blog, el
contacto, las legales y el home en dos idiomas responden sin errores ni avisos de PHP. El encabezado queda sin carrito
ni moneda, y el botón de la portada lleva a contacto. **Con WooCommerce:** catálogo, ficha, gift card, carrito y
paquetes siguen respondiendo igual.


Se instaló este theme en la copia local de Mendoza Tours, se recorrieron 26 páginas (home en 3 idiomas, catálogo,
fichas, paquetes, hoteles, blog, institucionales, carrito, 404) y se volvió al theme original:

- **Con `site-config.php` vacío** (como un sitio recién arrancado): todas las páginas responden, sin ningún aviso de
  PHP. El destino toma el nombre del sitio, y las tarjetas sin configurar no aparecen.
- **Con la configuración de Mendoza cargada:** el home, Vinos, Aventura y la redirección de Grupales quedaron iguales
  al sitio actual. Única diferencia buscada: "Cenas en Bodegas" aparece (la plantilla encuentra los tours de YITH en
  todas las categorías).

## Textos y fotos editables del home y las páginas institucionales

`theme/lauke-tours/inc/data/page-content.php` define, por slug de página, qué textos y fotos se editan desde "Editar
página" (un recuadro por sección; vacío = lo que muestra el theme). Ajustar los slugs a los de cada sitio (el home de
Mendoza es la página `inicio`; si la portada de otro sitio se llama distinto, cambiar esa clave) y sacar las páginas
que el sitio no tenga.
