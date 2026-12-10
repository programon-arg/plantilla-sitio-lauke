# Plan — Salida de JetEngine (y JetSmartFilters / JetElements)

> **Estado: EN EVALUACIÓN (2026-10-03).** Todavía no está decidido si se saca JetEngine.
> No desactivar Jet ni ejecutar el corte hasta que el equipo lo confirme.
> En curso (aprobado): la **edición en el admin** pasa al plugin propio CPT por CPT, con Jet
> activo y reversible (`takeover_jet`). Hecho: Paquetes, Blog, Bodegas, Hoteles y **campos de tours**
> (productos). Ya no queda edición de contenido en Jet; quedan sus listados/filtros en páginas viejas.
> Lo que sí sigue igual: el theme nuevo no depende de Jet para renderizar (lee meta vía adaptadores).

Objetivo: dejar el sitio sin plugins Crocoblock **sin perder contenido, URLs, SEO ni la
posibilidad de editar en el admin**. Método pensado para repetirse en los otros sitios.

## Idea central

JetEngine hace 4 cosas distintas, y cada una se reemplaza por separado:

| Qué hace JetEngine hoy | Dónde vive el dato | Reemplazo |
|---|---|---|
| **Registra** CPTs y taxonomías | config en `wp_jet_post_types` / `wp_jet_taxonomies` | Plugin propio `lauke-content-model` con `register_post_type` / `register_taxonomy` **idénticos** (mismos slugs y rewrites) |
| **Guarda** campos (meta boxes) | `wp_postmeta` normal (no tablas propias) | Los datos **se quedan donde están**; solo cambia quién los registra/edita |
| **Edita** esos campos en el admin | UI de JetEngine | Herramienta de campos a elegir (ver Decisión 1) |
| **Muestra** (listings, dynamic tags, filtros) | Plantillas Elementor + JetSmartFilters | Patterns del theme + adaptadores `inc/data/*` (ya es el camino del theme) |

Lo clave: **el contenido no está "dentro" de JetEngine**. Está en posts, términos y postmeta
estándar de WordPress. Si al desactivar JetEngine alguien registra los mismos tipos con los
mismos slugs, los posts y URLs siguen existiendo.

## Inventario (relevado en local, 2026-10-03)

**CPTs** (todos públicos, con archivo, `with_front: false`):

| CPT | Posts | URL | Campos |
|---|---:|---|---|
| `paquetes` | 7 | `/paquetes/{slug}/` | precio, dias, atributo, subtitulo, galeria, itinerario, que-incluye/no-incluye, informacion-adicional, politicas-de-cancelacion |
| `blog` | 15 | `/blog/{slug}/` | fecha-de-publicacion, subtitulo, resumen-del-blog |
| `bodegas` | 9 | `/bodegas/{slug}/` | destacada, descripcion, destacados, precio-desde, galeria |
| `hoteles` | 11 | `/hoteles/{slug}/` | logo, hex, banner-desktop/mobile, galeria, url, rating, ciudad, tours-relacionados |

**Taxonomías:** `ubicaciones` (→ product, 9 términos), `categoria-del-blog` (→ blog, 7),
`ubicaciones-bodegas` (→ bodegas, 4), `categorias` (inactiva, sin objeto).

**Meta box sobre productos (tours)** — 22 campos: descripcion, reservable, precio, tag,
descuento-especial, tipo-de-tour, descripcion-corta, galeria, dias-de-salida, horario, duracion,
idioma, edades-permitidas, itinerario, itinerario-ampliado, que-incluye(-no)-el-tour,
por-que-reservar-este-tour, tips, preguntas-frecuentes, politicas-de-cancelacion, video.

**Front:** 10 listings (cards de tours, hoteles, bodegas, blog, paquetes, relacionados),
12 filtros de JetSmartFilters, widgets Jet* dentro de documentos Elementor.

**Formatos de datos a normalizar** (los adaptadores ya deben resolverlos):
- Galería de tours: URLs separadas por coma. Galería de hoteles: `[{id,url}]`.
- Checkbox (`dias-de-salida`, `idioma`): `{"Lunes":"true","Martes":"false",…}`.
- Repeater (`itinerario`, FAQ…): `{"item-0":{"campo":"…"}, …}`.
- Relación hotel→tours: `tours-relacionados` = array de IDs en meta (no hay tablas de relaciones).

**Otros acoples:** módulos activos `data-stores`, `profile-builder`, `dynamic-visibility`,
`custom-content-types` (sin datos/uso detectado → confirmar); tablas `wp_jet_apartment_*` y
`wp_jet_bookings_meta` vacías (JetBooking viejo); code snippet #12 a revisar.

> Hallazgos que destraban el home: los **paquetes, hoteles y blog** tienen fuente real en estos
> CPTs (el home ya lee el CPT `blog`, 2026-10-03). La taxonomía
> `ubicaciones` resuelve el `location` de los tours que CONTENT-MODEL marcaba ⚠.

## Riesgos y limitaciones

⚠ = detectado en Lauke; el resto es típico y la fase 0 debe confirmarlo o descartarlo en cada sitio.

| # | Riesgo | Ejemplo | Mitigación / chequeo |
|---|---|---|---|
| 1 | **URLs y SEO**: CPT/taxonomía registrados con una diferencia mínima (slug, `with_front`, archivo, paginación) → 404 o URLs nuevas | ⚠ CPT `blog` convive con entradas nativas; `/paquetes/` y `/blog/` son archivos de CPT | Registro **generado** desde la config de Jet, no a mano; crawl de todo el sitemap antes/después |
| 2 | Idiomas: TranslatePress traduce URLs según el nombre del CPT | ⚠ `/en/`, `/pt/` | Incluir URLs traducidas en el crawl |
| 3 | Rank Math configura sitemap/SEO por nombre de CPT | ⚠ `pt_paquetes_sitemap`, etc. | Mismos nombres; comparar sitemap antes/después |
| 4 | URLs de JetSmartFilters indexadas | parámetros de filtro en Google | Relevar en Search Console; redirigir o `noindex` |
| 5 | **Formatos inconsistentes** del mismo tipo de campo | ⚠ galería tours = URLs CSV; galería hoteles = `[{id,url}]` | Adaptadores leen todas las variantes; auditoría de formatos sobre **todos** los posts |
| 6 | URLs absolutas guardadas en meta | ⚠ galerías con `lauke.local` / dominio de producción | Convertir a IDs de adjunto (con dry-run) |
| 7 | Checkbox/repeater/fechas en formato Jet | ⚠ `"Lunes":"true"`, `item-0`, `fecha-de-publicacion` | Normalizadores con tests |
| 8 | Campos huérfanos por renombres y defaults implícitos de Jet | — | Auditoría: meta sin campo definido y campos vacíos que hoy muestran default |
| 9 | **Dependencias ocultas** → error fatal al desactivar | ⚠ snippet #12; plugins propios: sin llamadas detectadas | Grep de `jet_engine`/`Jet_*` en código, snippets y DB |
| 10 | Widgets/dynamic tags Jet dentro de Elementor | ⚠ ~3.287 registros (con revisiones) | Cortar Jet junto con Elementor o después |
| 11 | Sistemas externos que leen estos datos (REST) | ⚠ ¿`hoteles.lauketours.com` consume este sitio? | Preguntar; mantener contrato REST si aplica |
| 12 | Comportamiento implícito de Jet en el admin: lógica condicional, columnas, filtros, validaciones | — | Exportar config completa de cada campo; revisar admin con el equipo del cliente |
| 13 | Módulos activos de uso dudoso | ⚠ `profile-builder`, `data-stores`, `dynamic-visibility` | Confirmar que no hay páginas de cuenta/favoritos en uso |
| 14 | Doble registro durante la coexistencia | gana el último que registra | Verificar `get_post_type_object()` idéntico con ambos activos |
| 15 | Reglas de URL y cachés tras el corte | 404 temporales, versiones viejas | Flush de rewrites + purga de page cache/object cache/CDN |
| 16 | **Rollback** imposible si se cambia el formato y se edita contenido | volver a Jet mostraría datos rotos | Mantener formato Jet hasta pasar el período de prueba |
| 17 | Rendimiento de filtros sobre postmeta | sin índice ni caché de Jet | Filtrar por taxonomías; cachear; medir con el catálogo real |
| 18 | **Otros sitios** con módulos que guardan datos en tablas propias | CCT (`jet_cct_*`), Relations (`jet_rel_*`), forms, Booking, Query Builder, mapas | Detectarlo en la fase 0 **antes de cotizar**: ahí hay migración de datos real |

Lo más grave: 1–4 (SEO). Lo más traicionero: 9–11 (dependencias ocultas). Ambos se cubren con
verificación automática y sin cambiar el formato de los datos hasta pasar el período de prueba.

## Fases

### 0. Relevamiento automático *(reusable)*
Script `migration-harness/tools/jet-audit.php` que genera `jet-inventory.json`: CPTs, taxonomías,
meta boxes con tipos y config completa (condiciones, defaults), formatos reales de muestra,
listings, filtros, snippets que mencionan jet, cantidad de documentos Elementor con widgets Jet.
Además chequea los riesgos de la tabla: tablas `jet_cct_*` / `jet_rel_*` con datos, módulos
activos, meta huérfana, URLs absolutas en meta, llamadas a funciones Jet en código y snippets.
Es lo que se corre primero en cada sitio.

### 1. Registro propio del modelo de contenido
- Plugin `lauke-content-model` (plugin, **no theme**: el contenido no debe depender del theme).
- Generado a partir del inventario: mismos `slug`, `rewrite`, `has_archive`, `supports`,
  labels y taxonomías asociadas.
- Registra cada campo con `register_post_meta` (tipo + `show_in_rest`) para documentarlo.
- Convive con JetEngine durante la transición (si ambos registran el mismo CPT, gana el último:
  se registra con prioridad mayor y se verifica que no cambie nada).

### 2. Edición en el admin
Según la Decisión 1. Criterio: el equipo del cliente tiene que poder cargar un tour/hotel igual
que hoy. Si la herramienta elegida guarda distinto, se hace un **script de migración de meta
idempotente**, con dry-run, backup previo y reporte por post.

### 3. Front sin listings ni filtros Jet
Ya en curso con el theme: cada listing → pattern + adaptador. Los filtros del catálogo se
rehacen con `WP_Query` + parámetros GET (render en servidor, URLs compartibles, mejora
progresiva con JS, `aria-pressed` y `aria-live` según handoff). Requiere el contrato §11.1.

### 4. Corte (en staging primero)
1. Backup DB.
2. Desactivar (no borrar) JetEngine, JetSmartFilters, JetElements.
3. Verificación automática:
   - crawl de **todas** las URLs del sitemap de Rank Math → mismo status y canonical;
   - golden master visual;
   - editar y guardar un post de cada CPT y un tour en el admin;
   - checkout y YITH intactos.
4. Rollback = reactivar plugins (los datos no se tocaron).

### 5. Limpieza (2–4 semanas después, sin incidentes)
Borrar plugins, tablas `wp_jet_*`, opciones `jet_*`, posts `jet-engine` / `jet-smart-filters`.

## Decisiones a tomar

1. **Herramienta de campos en el admin** (la principal):
   - **(a) UI propia mínima en el plugin, leyendo el formato actual de Jet.** Sin migración de
     datos ni licencias. Hay que mantener un repeater propio.
   - **(b) ACF Pro.** Estándar conocido y reusable en todos los sitios, pero guarda los
     repeaters distinto → requiere migración de datos por sitio y licencia.
   - **(c) Meta Box / Carbon Fields.** Intermedio, con el mismo costo de migración que ACF.
2. ¿Los módulos `profile-builder` y `data-stores` se usan para algo de cara al usuario
   (favoritos, cuentas)? El relevamiento no encontró datos.
3. ¿El orden es "theme nuevo primero, JetEngine después" o en paralelo? Recomendado: paralelo
   para las fases 0–2 (no se ven) y corte de Jet **junto o después** del corte de Elementor,
   porque los listings Jet viven dentro de plantillas Elementor.

## Qué se reusa en otros sitios

- `jet-audit.php` (relevamiento) y el generador del plugin de registro desde el inventario.
- Librería de normalizadores de formatos Jet (galería CSV / `{id,url}`, checkbox map, repeater
  `item-N`) para los adaptadores `inc/data/*`.
- El checklist de corte de la fase 4 (crawl de sitemap + edición en admin + rollback).

Lo específico de cada sitio: el inventario resultante, el mapeo a diseño (CONTENT-MODEL) y la
decisión de herramienta de campos, si un sitio la necesita distinta.

## Piloto: editor propio con Paquetes (2026-10-03, local)

Plugins: `wp-content/plugins/programon-content` (motor genérico) + `lauke-content-model`
(config de Lauke, solo `paquetes`). Backup previo: `app/backups/local-antes-piloto-paquetes-*.sql`.

| Prueba | Resultado |
|---|---|
| La caja propia reemplaza a la de Jet en Paquetes (editor de bloques) | ✅ sin errores JS |
| Guardar sin cambios, los 7 paquetes publicados | ✅ meta **idéntica byte a byte** (tras normalizar artefactos del editor) |
| Editar: fila nueva de itinerario con texto enriquecido + subirla, quitar fila, quitar imagen | ✅ exactamente esos 3 cambios, formato Jet |
| La ficha vieja Elementor + Jet lee los datos editados con el plugin propio | ✅ (convivencia y rollback sin migración) |
| Sitio simulado **sin JetEngine**: el plugin registra `paquetes` | ✅ mismas URLs y reglas de URL equivalentes |

Hallazgos del piloto:
- El editor de bloques expone el editor clásico como `wp.oldEditor` y sus settings cargan al final
  → los editores dentro de filas se inicializan en `load`.
- TinyMCE re-serializa HTML aunque no se toque (`;` en estilos, `\r\n`, saltos finales) → se
  compara por equivalencia y se conserva el original.
- Datos con HTML heredado: íconos `<i class="fa-…">` dentro de títulos del itinerario y estilos
  inline de copy/paste. Se conservan; limpiarlos es una tarea de contenido aparte.

No probado aún: agregar imágenes con el selector de medios (interacción manual), crear un paquete
desde cero, tipos select/checkboxes/number (Paquetes no los usa; sí los tours).

## Blog y Bodegas (2026-10-03, local)

Config en `lauke-content-model` (CPTs `blog`, `bodegas` + taxonomías `categoria-del-blog`,
`ubicaciones-bodegas`). Backup previo: `app/backups/local-antes-blog-bodegas-*.sql`.

| Prueba | Resultado |
|---|---|
| Guardar sin cambios: 15 notas + 9 bodegas | ✅ meta **idéntica byte a byte** en los 24 |
| La caja de Jet ya no aparece en esos tipos | ✅ |
| Editar bodega: destacada Sí→No, texto enriquecido, ítem nuevo y reordenado, quitar imagen; subtítulo en una nota | ✅ guardado en formato Jet (`yes`/`no`, `item-N`, galería como URLs con coma) |
| Elementor + Jet leen lo editado | ✅ ficha de bodega, nota del blog y listado `/bodegas/` (tarjetas de destacadas) |
| Sitio simulado **sin JetEngine** | ✅ mismos registros; reglas de URL idénticas (cambia solo el orden entre grupos con prefijos distintos, sin efecto) |

Cambios al motor (`programon-content`), reusables:
- Opciones con valor guardado distinto de la etiqueta (`'yes' => 'Sí'`), para select y checkboxes.
- `default` para posts que nunca tuvieron el campo (equivale al `is_checked` de Jet).
- Galería: si las imágenes y el orden no cambian se conserva el valor original tal cual.
- Taxonomías: replicar `query_var` de Jet (vacío → `false`) para que las reglas de URL coincidan.

Hallazgos:
- Los 3 campos del blog (fecha, subtítulo, resumen) están **vacíos en las 15 notas**: el blog
  vive del título, contenido, imagen y categoría. Para el diseño nuevo, confirmar si se usan.
- La "fecha de publicación" de Jet es un campo de **texto**, no fecha. **Decisión (2026-10-03): se
  quita** del editor; vale la fecha del post. Ver CONTENT-MODEL › Decisiones tomadas.
- Los atributos destacados de una bodega se ven en las tarjetas del listado de bodegas
  **destacadas**, no en la ficha (Jet tenía la condición "solo si es destacada" mal configurada,
  sin operador; se reemplazó por la nota "Máximo 3").
- Guardar un post sin revisiones crea su primera revisión (comportamiento normal de WordPress). Las
  generadas por las pruebas se borraron.
- La ficha de la bodega "Bodega Sin Fin" dispara un error JS de Elementor en el editor
  (`elementorFrontendConfig`); viene de Elementor, no del plugin propio.

## Hoteles (2026-10-03, local)

Config en `lauke-content-model` (CPT `hoteles`, 9 campos). Backup previo: `app/backups/local-antes-hoteles-*.sql`.

| Prueba | Resultado |
|---|---|
| Guardar sin cambios, los 11 hoteles | ✅ meta **idéntica byte a byte** |
| Editar Villa Mansa: logo, quitar banner mobile, color, rating; tours relacionados: reordenar, quitar, agregar con el buscador | ✅ formato Jet (logo = ID; banners = `{id,url}`; relacionados = IDs como texto, en orden) |
| Landing vieja (Elementor + snippet de marca blanca) lee lo editado | ✅ logo nuevo, banner quitado, tour agregado/quitado, color aplicado |
| Sitio simulado **sin JetEngine** | ✅ mismo registro y reglas de URL idénticas (23) |

Cambios al motor, reusables: tipos **`media`** (imagen única; formatos `id` / `both` / `url`) y
**`posts`** (relación ordenada con otros posts: lista arrastrable + buscador; acepta IDs que ya
estaban aunque el post haya dejado de existir, para no perder datos), y atributos
`min`/`max`/`maxlength`/`placeholder` en campos simples.

Hallazgos:
- `hex` era texto en Jet; ahora se edita con el **selector de color de WordPress** (tipo `color` del
  motor: paleta + código + "Borrar") y se sigue guardando igual (6 caracteres sin #). Jet usaba texto. Jet sugería `ff9d18` por defecto, pero
  **no se precarga**: el snippet de marca blanca solo pinta el hotel si tiene `hex`, y 10 de 11 no
  lo tienen (usan los colores de Lauke). Ver PLAN-HOTELES-MARCA-BLANCA (paleta).
- Hay dos productos llamados "El camino de Alta Montaña" (#19828 y #10019); el buscador muestra el
  ID para distinguirlos.

## Tours (productos) + Reseñas (2026-10-03, local)

Caja "Información del tour" en `lauke-content-model` (22 campos de Jet + `servicio-de-recoleccion`).
Backup previo: `app/backups/local-antes-tours-*.sql` (completo).

| Prueba | Resultado |
|---|---|
| Guardar sin cambios los **153 productos** (publicados, privados y borradores; editor clásico) | ✅ meta **idéntica byte a byte** en los 153 |
| Editar: recolección, día de salida, paso nuevo, políticas | ✅ formato Jet; la ficha vieja y la nueva lo muestran |
| Paquetes y Bodegas re-verificados tras los ajustes del motor | ✅ idénticos (el paquete #18483 tiene 4 imágenes nuevas en la galería: edición manual posterior al piloto, no se tocó) |

Lo que apareció recién con el volumen (ajustes al motor, reusables):
- La caja nativa **"Campos personalizados"** de WordPress reescribía los campos (con `\r\n`): los
  campos que maneja el plugin quedan protegidos (no aparecen ni se guardan desde esa caja).
- TinyMCE quita los `<p>` al enviar; Jet los guardaba → se restituyen con `wpautop` (exacto).
- TinyMCE reordena atributos (`<img class src>`): la comparación de equivalencia los ordena.
- Textos cortos con `style` en `<i>/<span>` (íconos del itinerario de paquetes): se permite `style`.
- Casillas: no se agregan opciones nunca guardadas; "todo desmarcado" se conserva como Jet.
- Repetidores con filas vacías (Jet guardaba una fila vacía): sin cambios reales, se conservan.
- Al guardar, YITH Gift Cards escribe `selected_images_categories` en la gift card: es de ese plugin.

**Reseñas:** CPT propio `resenas` (texto, estrellas, idioma, foto) con las 10 reseñas del home de
Elementor, copiadas con `migration-harness/scripts/importar-resenas-elementor.php` (simulación por
defecto, idempotente, reusable en otros sitios).

## Catálogo sin JetEngine / JetSmartFilters (2026-10-06, local)

`/todos/`, `/categoria/…/` y `/ubicaciones/…/` ya los renderiza el theme (búsqueda, categoría, zona,
orden, paginación) sin listings ni filtros Jet ni loop de Elementor. El filtro JSF que usaban esas
páginas (#10862 "Search Tours") queda sin uso en ellas; los demás filtros JSF (blog, bodegas,
idioma, destacado…) siguen en páginas viejas. Contenido de las plantillas de categoría migrado a term meta.

## Traslados y Quiénes somos sin Jet ni Elementor en el front (2026-10-13, local)

Los dibuja el theme. Quedan sin uso:
- el carrusel de JetElements de la flota;
- las páginas Elementor #7768 y #5190, que se pueden archivar al limpiar.

Equipo y flota pasaron a los CPT `equipo` y `flota`.

## Blog sin Jet en el front (2026-10-07, local)

El theme renderiza `/blog/`, `/categoria-del-blog/…/` y las notas. Quedan sin uso en el front:
- los filtros JSF del blog (buscador y select de categoría de la plantilla #5135);
- el listing #6316, en el listado y en "Blogs relacionados";
- las plantillas Elementor #5135 y #6237.

## Paquetes sin Jet en el front (2026-10-06, local)

`/paquetes/` y las fichas ya no usan el listing Jet #5424 ni las plantillas Elementor #5125/#5128.

## Bodegas sin Jet en el front (2026-10-06, local)

`/bodegas/`, `/ubicaciones-bodegas/…/` y las fichas ya no usan el listing Jet #17247 ("Card Bodegas"), las
plantillas Elementor #17238 (listado), #17900/#17915/#17916/#17917 (zonas) y #17421 (ficha), ni el
shortcode de WP Go Maps. Theme: `archive-bodegas.php`, `taxonomy-ubicaciones-bodegas.php`,
`single-bodegas.php`, adaptador `inc/data/wineries.php`. Verificado: SEO idéntico (listado, zona y 2
fichas), axe sin violaciones y sin desborde a 320px en las 9 fichas y 4 zonas.

## Prueba sin Elementor / sin Jet (2026-11-02, local)

Simulado por request (filtro de `active_plugins`, sin desactivar nada):
- **Sin Elementor ni Jet Elements (JetEngine activo):** bodegas (listado, fichas, zonas), catálogo y `/ubicaciones/…/` se ven igual (mismo texto y fotos).
- **Sin Elementor ni Jet (incluido JetEngine):** se pierde la taxonomía `ubicaciones`, que todavía registra JetEngine → `/ubicaciones/san-rafael/` (y demás zonas) da 404, las tarjetas pierden la zona y el filtro de Zona del catálogo queda vacío. Es lo único que depende de Jet (los demás CPT/taxonomías que desaparecen son internos de Elementor/Jet).
- ✅ Resuelto (2026-11-02): `ubicaciones` pasa a `lauke-content-model` (jerárquica, `product`, mismos argumentos que Jet #2; con Jet activo manda el registro de Jet). Simulado sin Jet: mismas 10 reglas de URL (solo cambia `query_var` "" → false, como en blog/bodegas) y las 33 páginas de la revisión de accesibilidad + bodegas, zonas y Malargüe con el mismo texto, fotos y sin errores (`verify/r1/sinjet.js`, necesita el mu-plugin temporal de simulación).
- 2026-11-02: plugins Jet desactivados en local y pruebas (Elementor sigue: lo necesita la sección Guía Mendoza). Para producción: desactivar los 3 plugins Jet después de subir `lauke-content-model` y activar el theme; luego `wp rewrite flush`.
