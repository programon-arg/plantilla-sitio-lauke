# [NOMBRE DEL SITIO] — Migración a theme propio

> PLANTILLA: copiar a la raíz de `public/` del sitio y completar lo que está entre corchetes.

Este repo es un WordPress + WooCommerce ([Nombre del sitio] / Lauke). Está en curso una **migración: sacar Elementor +
Crocoblock y reconstruir la presentación con el theme `lauke-tours`** (el mismo de Mendoza Tours), consumiendo Woo /
YITH Booking / [JetEngine u otros] como backend.

**No hay diseño nuevo:** cada página replica las secciones y el contenido del sitio actual, armadas con los bloques del
theme. La referencia de cada página es el sitio actual + el mapa de secciones; la referencia visual es el theme.

## Fuentes de verdad (leer antes de construir cualquier pantalla)

1. `migration-harness/GUIA-MIGRAR-OTROS-SITIOS.md` — el método, el catálogo de bloques, las reglas y los problemas ya
   resueltos. **Empezar por acá.**
2. `migration-harness/MAPA-DE-SECCIONES.md` — qué secciones lleva cada página y con qué bloque se arma.
3. `migration-harness/CONTENT-MODEL.md` — de dónde sale cada dato (Woo, YITH, meta, opciones).
4. `wp-content/themes/lauke-tours/site-config.php` — configuración del sitio (destino, fotos, slugs, textos SEO).
5. `migration-harness/ARQUITECTURA-DESTINO.md` — capas del theme.
6. `migration-harness/SEGUIMIENTO.md` — pedidos del cliente y qué se hizo.

## Reglas duras

- **No inventar.** Si un dato no tiene fuente o una sección no tiene bloque, documentarlo y consultar.
- **No crear bloques nuevos sin consultar.** Toda sección se arma con el catálogo de bloques; si no encaja, se combinan
  bloques o se reusa uno con otros datos. Lo mismo para botones o controles que no estén en el sitio actual ni en el theme.
- **Los tokens del theme no se modifican.** Colores derivados con `color-mix()` a partir de los tokens.
- **No page builder.** El theme no depende de Elementor/JetEngine/Jet* para renderizar.
- **Adaptadores, no meta cruda.** Los patterns reciben arrays desde `inc/data/*`; nunca leen meta ni llaman a Woo/YITH.
- **No romper lo que anda:** SEO (Yoast, slugs, canonical), checkout de Woo, disponibilidad de YITH, plugins propios.
- **Accesibilidad AA** siempre. Si un pedido no la cumple, proponer una alternativa que sí.
- **Decisiones de contenido** (qué se retira, a dónde redirige, qué va en el home): consultar con una recomendación.
- **No tocar producción ni integraciones vivas** sin coordinar. Sin datos personales de clientes en local o staging.
  Emails de prueba solo a [email del equipo]. Borrar pedidos, reservas y emails de prueba al terminar.
- **Cambios de base de datos en scripts idempotentes** (`migration-harness/scripts/cambios-db.php`), nunca a mano en un
  solo entorno. El script de lanzamiento lleva también la meta de términos (categorías: foto, títulos, textos).
- **Nunca simular plugins desactivados filtrando `active_plugins`** sin bloquear la escritura (un plugin guardó la lista
  filtrada y WooCommerce quedó desactivado de verdad).
- **Después del lanzamiento, el contenido es del cliente:** producción es la única fuente de verdad. A producción solo
  va código, archivo por archivo y comprobando antes que el archivo de producción sea el esperado; nunca contenido desde
  local o staging. Datos faltantes: completar solo campos vacíos. Antes de trabajar en local, copia fresca de producción.
- **Caché en Hostinger:** LiteSpeed Cache (no WP Fastest Cache). Su CDN ignora `no-store` y no recibe el vaciado del
  plugin: páginas personales con cookies que contengan `wordpress_logged_in`; ver `GUIA-MIGRAR-OTROS-SITIOS.md`.

## Flujo por página

1. **Sitio actual:** capturas y secciones de la página (golden master) ANTES de tocar nada.
2. **Mapa de secciones:** cada sección → un bloque del catálogo. Lo que no encaja, se consulta.
3. **Datos:** adaptador en `inc/data/*` según `CONTENT-MODEL.md`; fotos y slugs en `site-config.php`.
4. **Construir:** la plantilla WP compone los bloques del mapa.
5. **Verificar:** sin desbordes (320 a 1440), sin errores de consola, un H1, AA, paridad de secciones con el sitio actual.
6. **Revisión humana** antes de dar la página por terminada.

## Estado actual del proyecto

- [Plugins propios activos, qué se descartó, decisiones del cliente.]
- **Dominio de producción:** [dominio real — verificarlo el día 1].
- **Staging:** [URL].

## Entorno

WordPress corre en Local (Flywheel). Socket de MySQL de ESTE sitio:

```
SOCK="[ruta al mysqld.sock de este sitio]"
php -d mysqli.default_socket="$SOCK" -d memory_limit=1024M -r 'require "wp-load.php"; ...'
```

Secretos locales en `../.env` (fuera de `public/`). Nunca imprimir su valor.
