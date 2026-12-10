# Programon Content

Motor genérico (reusable entre sitios) para reemplazar el registro y la edición de contenido de
JetEngine. **El código es el mismo en todos los sitios; cada sitio aporta solo su configuración**
con el filtro `programon_content_config` (ver `includes/class-config.php`). En Lauke la
configuración vive en el plugin `lauke-content-model`.

## Qué hace
- Registra CPTs y taxonomías **solo si no existen** (mientras Jet esté activo, manda Jet; al
  desactivarlo, toma este registro con los mismos slugs/URLs).
- Caja de campos en el editor (clásico y de bloques). Tipos: text, number, textarea, wysiwyg,
  select, checkboxes, gallery, media (imagen única), posts (relación ordenada), color (selector de WP; sin # por defecto), repeater
  (subcampos text/number/textarea/select/wysiwyg). Campos simples aceptan min/max/maxlength/placeholder.
  `options` acepta lista simple o `valor => etiqueta`; `default` aplica solo a posts que nunca
  tuvieron el campo.
- Guarda **en el formato de JetEngine** (repeater `item-N`, galería `[{id,url}]`/CSV, checkboxes
  `"true"/"false"`): no hay migración de datos y el rollback a Jet es directo.
- `takeover_jet`: la caja de Jet deja de mostrarse y guardarse para ese tipo (si no, Jet borra al
  guardar los campos que no vienen en su formulario).

## Garantía de "no tocar lo que no tocaste"
Guardar sin cambios deja la meta idéntica byte a byte: se ignoran las normalizaciones del editor
(saltos `\r\n`, espacios finales, `;` y espacios en `style=""`) y los vacíos que ya estaban vacíos.

## Limitaciones conocidas (v0.1.0)
- No hay constructor de campos en el admin: los campos se agregan en la config (código).
- Reordenar imágenes de la galería es con mouse (arrastrar); filas del repeater: botones Subir/Bajar.
- No hay lógica condicional entre campos ni validaciones de requerido.
- No expone los campos en la REST API (Jet tampoco lo hacía para estos campos).

## Garantía "guardar sin cambios = sin cambios"

Verificada en ~200 posts de Lauke (paquetes, blog, bodegas, hoteles, 153 productos). Mecanismos:
- Vacío que ya estaba vacío no se toca; filas vacías heredadas se conservan si no hubo cambios.
- Valor equivalente al guardado → se conserva el original (`programon_equivalent`: `\r\n`, espacios entre
  etiquetas, declaraciones `style`, orden de atributos). Galería/imagen/relación: mismos IDs → original.
- wysiwyg: se restituyen los `<p>` que TinyMCE quita (`wpautop`), como los guardaba Jet.
- Los campos de la caja quedan **protegidos** (`is_protected_meta`): la caja nativa "Campos
  personalizados" no los muestra ni los reescribe.

## Campos de términos

`taxonomies[slug]['fields']` (+ `box_title`) agrega los campos a la pantalla "Editar término" y los
guarda como term meta con las mismas reglas (mismos tipos y garantía de "sin cambios = sin cambios").

## Páginas de opciones

`options_pages[slug]` crea una pantalla de admin (menú propio o submenú con `parent`) con secciones de
campos, guardados juntos en un registro de `wp_options` (`option`). Mismos tipos y misma garantía de
"sin cambios = sin cambios" (`update_option` no escribe si nada cambió). Los `default` se guardan una
sola vez como valor inicial si la opción no existe; vaciar un campo lo deja vacío (no vuelve el inicial).
Ver `includes/class-options.php`.

## Secciones editables de páginas (`pages`)

Para páginas cuya plantilla arma el contenido (no usa el editor): un recuadro por sección en "Editar página", solo en
las páginas configuradas (por slug). Se registran con `'pages'` en la configuración o con el filtro
`programon_content_pages` (se lee recién en el admin, así un theme puede registrarlas).

- `sections`: `[ [ 'title', 'description'?, 'fields' => [ campos como los de post_types ] ] ]`.
- `defaults`: callable que devuelve nombre de campo => valor actual: se muestra como texto de fondo (texto) o como
  "se mantiene la actual" con miniatura (imagen). Nada de eso se guarda.
- `notice`: ayuda arriba del primer recuadro. `hide_editor`: pantalla clásica sin el editor de contenido (el contenido
  existente no se toca).
- Guardado igual que el resto: solo campos presentes; vacío borra la meta (vuelve lo de antes).

## Calidad de imágenes en campos `media`

Opcional por campo: `'min_width' => 1600` (px) y `'orientation' => 'landscape' | 'square'`. Muestra debajo
"Recomendado: …" y **avisa sin bloquear** si la foto elegida es más chica o no tiene la orientación pedida: al elegirla
(admin.js) y al reabrir la pantalla (`Programon_Content_Fields::media_warning()`, reutilizable p.ej. para la imagen
destacada).
