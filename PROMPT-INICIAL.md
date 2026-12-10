# Prompt inicial para migrar un sitio con Claude Code

Para quien arranca la migración de un sitio de la empresa. Antes de usarlo:

1. Tener la **copia local del sitio** funcionando en Local (desde producción).
2. Abrir Claude Code en la carpeta `app/public` de esa copia.
3. Tener a mano esta carpeta (`plantilla-sitio-lauke/`) y completar los datos entre corchetes del prompt de abajo.

El primer prompt **no escribe código**: arma el relevamiento y el mapa de secciones para revisar antes de construir.
Después se sigue fase por fase con los prompts cortos del final.

---

## Prompt 1 · Arranque y relevamiento

Copiar, completar y pegar:

```
Vamos a migrar este sitio de WordPress de Elementor/JetEngine a nuestro theme propio, con el mismo método que usamos
en Mendoza Tours. Toda la documentación está en "/Users/[usuario]/Local Sites/plantilla-sitio-lauke/".

Datos del sitio:
- Nombre: [Bariloche Tours]
- Dominio de producción: [https://barilochetours.com.ar] (verificá que sea el real antes de comparar nada)
- Socket de MySQL de este Local: [ruta al mysqld.sock]
- Staging: [URL o "todavía no hay"]
- ¿Vende online? [No, es institucional / Sí: WooCommerce + YITH]
- Email del equipo para pruebas: [email]
- Destino (para los textos): [Bariloche]

Antes de hacer nada:
1. Leé el README.md de la plantilla y harness/docs/GUIA-MIGRAR-OTROS-SITIOS.md completos.
2. Copiá la plantilla a este sitio como dice el README (theme, plugins que correspondan según si vende o no,
   harness a migration-harness/, CLAUDE.md a la raíz) y completá el CLAUDE.md con los datos de arriba.
   No actives el theme todavía.

Después hacé la Fase 0 de la guía y entregame, sin escribir código del theme:
- Inventario de URL desde los sitemaps de producción (por tipo).
- Qué usa hoy de Elementor y JetEngine: plantillas, popups, CPT, campos, filtros.
- Plugins activos y cuáles son integraciones vivas que no se pueden disparar desde local (pagos, AFIP, mailing, SMTP).
- El MAPA-DE-SECCIONES.md: por cada tipo de página, sus secciones de arriba a abajo con el bloque del catálogo que
  la reemplaza. Marcá con ⚠ las que no encajan en ningún bloque y proponé cómo resolverlas.
- Un primer CONTENT-MODEL.md con lo que no tiene fuente marcado como ⚠ A DEFINIR.
- La lista de valores para site-config.php (fotos, slugs, textos SEO, otros destinos) que vas a necesitar.

Reglas: no inventes datos ni bloques nuevos, no toques producción ni integraciones vivas, no uses datos personales de
clientes, y consultame toda decisión de contenido con una recomendación. Si algo no está claro, preguntá.
```

---

## Prompts por fase (después de revisar el relevamiento)

**Fase 1 · Entorno**
```
Armá el entorno según la Fase 1 de la guía: mu-plugin de seguridad local, plugin de configuración del modelo de
contenido adaptado a los CPT y campos de este sitio (mismas claves de meta que JetEngine), y site-config.php con los
valores que ya tengamos. Dejá el theme listo para activar en local y decime qué falta.
```

**Fase 3 a 5 · Construir una página**
```
Construí la página [Home] según el MAPA-DE-SECCIONES.md, componiendo bloques existentes. Verificala con la Fase 5 de
la guía (sin desbordes de 320 a 1440, sin errores de consola, un H1, AA, paridad de secciones con el sitio actual) y
mostrame capturas en computadora y celular. Si una sección no encaja en ningún bloque, consultame antes de crear uno.
```

**Fase 6 · Revisión del cliente**
```
Te paso los ajustes que pidió el cliente: [pedidos]. Hacelos, registrá cada uno en SEGUIMIENTO.md y, si alguno
cambia la base de datos, ponelo en el script de cambios (idempotente) y corrélo en local y en staging.
```

**Fase 7 · SEO**
```
Hacé la Fase 7 de la guía: inventario de URL de producción clasificado (igual / 301 / se retira con motivo), las
redirecciones que falten, y la comparación de H1, textos SEO y enlaces internos contra producción. Los textos SEO del
sitio anterior van en su sección original. Entregame el CSV del inventario y un resumen.
```

**Fase 8 · Lanzamiento**
```
Armá el checklist de lanzamiento de la Fase 8 con todo lo que quedó anotado en SEGUIMIENTO.md (scripts a correr,
imágenes a subir, IDs de producción para site-config.php, plugins a desactivar) y revisá que el cron de WordPress
corra en el servidor. No ejecutes nada en producción: preparalo para hacerlo juntos.
```

---

## Para tener en cuenta

- Si el sitio **no vende**, ignorar todo lo de checkout, YITH, voucher y gift cards. Si empieza a vender más adelante,
  se activa WooCommerce y el theme prende esas partes solo.
- Claude Code tiene que **probar antes de afirmar**: una compra completa, dos emails distintos, el cron. Si dice que
  algo funciona, pedirle cómo lo verificó.
- **Nunca simular desactivar plugins sin candado:** en Mendoza un plugin guardó la lista filtrada y desactivó WooCommerce
  de verdad (ver la guía, "Problemas que ya resolvimos").
