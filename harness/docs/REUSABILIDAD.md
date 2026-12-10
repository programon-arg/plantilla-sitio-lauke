# Reusabilidad — qué viaja a otros sitios y qué es de Lauke

> Este harness no es "migrá todo a este diseño". Es el **método y la maquinaria** para
> migrar un sitio WordPress de Elementor/Crocoblock a un custom theme propio. El diseño,
> las rutas y el mapeo de datos son de **cada sitio**; el procedimiento y las herramientas
> son lo que se repite.
>
> Regla general: lo que es **correctness universal** (no overflow, no errores de consola,
> accesibilidad, un H1 por página, estados completos) se trata como regla dura en cualquier
> sitio. Lo que es **parecerse a este diseño en particular** nunca es una regla del harness:
> es contenido de `design/`, que cada sitio reemplaza por el suyo.

## Portable tal cual (el motor)

No depende del diseño de Lauke. Se copia a otro sitio sin tocar la lógica.

- **`verify/capture.js`, `verify/diff.js`, `verify/cli.js`** — agnósticos: capturan
  cualquier URL, en cualquier breakpoint, y comparan dos baselines. El diff **no es un
  gate ciego**: mide diferencia visual para *revisar*, no para aprobar/rechazar, porque
  un rediseño cambia píxeles a propósito. Lo único que si falla es gate duro son las
  señales de corrección: overflow horizontal, errores de consola, `H1≠1`.
- **El flujo de 5 pasos** del `CLAUDE.md` (golden master → datos → construir → verificar
  → checkpoint humano) — es un procedimiento, no un contenido.
- **La separación en capas** de `ARQUITECTURA-DESTINO.md`
  (`tokens / primitives / patterns / pages / services / content-adapters`) — es una forma
  de organizar cualquier custom theme de WP que reemplaza a un page builder, independiente
  de qué diseño o qué plugins de reservas tenga el sitio.
- **La técnica de `CONTENT-MODEL.md`**: mapear el modelo de contenido del diseño contra
  el backend real, marcando con ⚠ lo que no tiene fuente todavía. Esa disciplina viaja;
  la tabla concreta (Tour/Hotel/Paquete de Lauke) no.

## Por-sitio (los insumos)

Se reemplazan enteros cuando se migra otro sitio de la empresa.

- **`design/`** — el handoff de diseño, el prototipo, los enlaces de Figma/Vercel. Cada
  sitio trae el suyo. Nada de acá se reutiliza entre sitios.
- **`verify/routes.js`** — el manifiesto de rutas apunta a URLs reales de ESTE sitio.
  Se reescribe por completo por sitio (el inventario de páginas sale del handoff de cada uno).
- **`verify/baselines/` y `verify/diffs/`** — capturas y reportes; se regeneran por sitio
  (ya están en `.gitignore`, son artefactos, no código).
- **El contenido de `CONTENT-MODEL.md`** — qué CPT/meta/plugin corresponde a cada campo
  del diseño es específico del backend de cada sitio (acá: Woo + YITH + JetEngine).
- **Los tokens y componentes concretos** de `ARQUITECTURA-DESTINO.md` (colores, tipografía,
  radios) — vienen del design system de cada sitio, no de Lauke.
- **Las reglas de "estado actual del proyecto"** del `CLAUDE.md` (plugins propios activos,
  qué se descartó, el socket de este Local) — son contexto de este proyecto puntual.

> **Actualización (2026-11-16):** el método ya se validó completo en Mendoza Tours. La guía para migrar los demás
> sitios está en `GUIA-MIGRAR-OTROS-SITIOS.md`.

## Qué falta para que esto sea un starter de verdad

Hoy todo vive junto en `migration-harness/`, pensado para Lauke primero. Extraer la capa
portable a una plantilla separada (ej. `wp-elementor-migration-harness/`) es prematuro
hasta validar el método en un caso real completo:

1. Terminar la rebanada de prueba en Lauke (una página migrada punta a punta: golden
   master → theme nuevo → diff → checkpoint).
2. Recién ahí, separar: mover `verify/*.js` + el esqueleto de `CLAUDE.md`/`ARQUITECTURA-DESTINO`
   (sin el contenido de Lauke) a un repo/carpeta plantilla.
3. Cada sitio nuevo clona la plantilla y completa `design/`, `routes.js` y `CONTENT-MODEL.md`
   con sus propios insumos.

Hacerlo antes sería adivinar qué generaliza sin haber probado el método una vez completo.
