# Harness de verificación de paridad

Red de seguridad de la migración Elementor → custom theme. Captura el sitio **actual**
como *golden master* y, cuando el theme nuevo exista, compara ambos para **revisar qué
cambió y atrapar regresiones** (overflow horizontal, errores de consola, H1 duplicados,
layout roto por breakpoint).

> El diff **no es un gate ciego**: la migración cambia el diseño a propósito, así que
> un % alto de píxeles distintos es esperable. Lo que sí son regresiones a corregir son
> las banderas de calidad: `overflow-x`, errores de consola, `H1≠1`, capturas faltantes.

## Requisitos

- Node 18+ y Google Chrome instalado (se usa el Chrome del sistema vía `puppeteer-core`).
- `npm install` dentro de esta carpeta (ya hecho).
- Ruta de Chrome por defecto: macOS. Sobreescribir con `CHROME_PATH=...` si hace falta.

## Uso

```bash
# 1) Golden master del sitio ACTUAL (con Elementor activo). Hacerlo ANTES de migrar.
node cli.js capture old

# 2) Baseline del theme NUEVO (cuando exista; mismo sitio u otra base).
node cli.js capture new --base http://lauke.local

# 3) Comparar y generar reporte navegable.
node cli.js diff old new
#    -> abrir diffs/old__vs__new/report.html
```

Opciones:
- `--base URL` — base del sitio (default `http://lauke.local`, o env `BASE_URL`).
- `--only a,b` — capturar solo algunas rutas (labels de `routes.js`).

## Qué captura

Por cada ruta (`routes.js`) y cada breakpoint (320/390/768/1024/1280/1440, los del
criterio de aceptación del handoff §15):

- Screenshot a **página completa** (con lazy-load forzado y animaciones congeladas).
- **Señales de calidad:** overflow horizontal, errores de consola, cantidad de H1, title.
- El **HTML renderizado** (una vez, en el ancho mayor) para referencia/diff estructural.

Salida:
```
baselines/<label>/  *.png, *.html, manifest.json
diffs/<old>__vs__<new>/  *.png (diff), report.html, report.json
```

## Rutas verificadas

Definidas en `routes.js`, mapeadas a URLs reales del sitio actual: home, catálogo
(categoría), detalle de tour, hotel (marca blanca), contacto, carrito y checkout.
Ampliar la lista a medida que se migran más pantallas del inventario del handoff (§7).

## Cómo encaja en el flujo de migración

Es el paso 1 ("golden master") y el paso 4 ("verificar paridad") del flujo descrito en
el `CLAUDE.md` raíz. Para preview del theme nuevo mientras Elementor sigue activo, se
agregará un switch de theme por request (pendiente); por ahora el baseline `new` se toma
cuando el theme nuevo esté activo en un entorno.

## Notas

- `baselines/` y `diffs/` y `node_modules/` no deberían versionarse (agregar a
  `.gitignore`): son artefactos regenerables y pesados.
- Carrito y checkout se capturan en estado vacío; para estados con producto se puede
  extender con un paso de "seed" de sesión (pendiente, cuando se verifique el flujo de compra).
