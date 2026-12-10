# Sitio temporal de revisión (staging)

Este documento explica cómo se arma y se mantiene una copia liviana del sitio local para que el equipo lo revise. El sitio local no se modifica, y el deploy a producción es un proceso aparte.

## Datos del staging de este sitio (completar)

- **URL:** `https://STAGING-DEL-SITIO` (hosting del equipo). Siempre en `noindex`, sin emails salvo los permitidos y sin pagos reales.
- **Acceso con contraseña (opcional):** bloque `Auth*` / `Require valid-user` en `.htaccess`.
- **Admin de WordPress:** usuario `revision` (lo crea `install-staging.sh`). Las contraseñas no se guardan en el repo.
- **SSH:** `ssh -i ~/.ssh/CLAVE -p PUERTO USUARIO@HOST`. La clave privada vive solo en la máquina de desarrollo.

> En Mendoza Tours el staging estuvo en SiteGround. Ojo: SiteGround puede mostrar un control antibots a herramientas
> automáticas y deja WP-Cron apagado sin cron del servidor (ver la guía, "Problemas que ya resolvimos").

## Qué tiene y qué no

| | |
|---|---|
| **Sí** | Código actual (theme, plugins propios y de terceros activos), contenido (tours, paquetes, bodegas, hoteles, blog, páginas, menús, traducciones), imágenes de 2026 |
| **Desde producción** | Imágenes de años anteriores y miniaturas de Elementor: `uploads/.htaccess` redirige al dominio de producción (`DOMINIO-DE-PRODUCCION` en `uploads.htaccess`) (solo lectura) |
| **No** | Pedidos, reservas, clientes, consultas, envíos de formularios, gift cards emitidas, notas, logs, revisiones, backups |
| **Sin credenciales** | Pagos (Mercado Pago, Fiserv, PayPal, Elapagos, Nave, MODO), SMTP, Mailchimp, AFIP, Site Kit, Akismet y tokens de SiteGround/LiteSpeed |
| **Plugins desactivados** | Backups (All-in-One, Duplicator), phpMyAdmin, AFIP (2), Mailchimp, WP Mail SMTP, Site Kit, scripts de header (GTM), 2FA, Smush, Akismet, actualizadores, importador de tours y Nave |

La guardia (`lauke-staging-guard.php`, mu-plugin) se activa solo con `LAUKE_STAGING` en `wp-config.php`. Con la guardia activa:
- no se envía ningún email, salvo a las direcciones de `LAUKE_STAGING_MAIL_ALLOW` en `wp-config.php` (hoy etsoweb@gmail.com, para probar "Mis reservas"). A cualquier otro email, "Mis reservas" le muestra el código en pantalla;
- se bloquea todo pedido HTTP externo;
- "Mis reservas" tiene una cuenta de prueba: `LAUKE_MR_DEMO` en `wp-config.php` (`test@test.com:123456`). Entra siempre con ese código y no manda emails. Tiene dos reservas: una pagada con voucher y otra con el pago pendiente; las reservas de prueba se crean a mano en el staging con ese email y no se migran. **Para producción:** no subir este mu-plugin ni definir `LAUKE_MR_DEMO`;
- el único medio de pago es "a gestionar con agente";
- AFIP no factura;
- el sitio queda en `noindex`;
- no hay actualizaciones automáticas;
- el admin muestra un aviso.

## Actualizar el temporal con cambios nuevos

```bash
# 1. En la Mac (unos 5 minutos). No toca el sitio local. Usa el MySQL cuyo siteurl es lauke.local
#    (hay otros sitios de Local en la máquina; SITE_HOST=… o SOCK=… para forzarlo).
bash migration-harness/staging/build-staging.sh

# 2. Subir el paquete (unos 400 MB)
cd ../staging-build
rsync -az --progress -e "ssh -i ~/.ssh/CLAVE -p PUERTO" \
  lauke-staging-files.tar.gz lauke-staging.sql.gz install-staging.sh \
  USUARIO@HOST:staging-pkg/

# 3. Instalar en el servidor: reemplaza todo el temporal y conserva wp-config.php y .htaccess
ssh -i ~/.ssh/CLAVE -p PUERTO USUARIO@HOST \
  'cd ~/www/STAGING-DEL-SITIO/public_html && bash ~/staging-pkg/install-staging.sh https://STAGING-DEL-SITIO ~/staging-pkg/lauke-staging-files.tar.gz ~/staging-pkg/lauke-staging.sql.gz'
```

El paso 3 imprime una contraseña nueva para el usuario `revision`.

Prueba de humo después de instalar: `STAGING_PASS=… node migration-harness/verify/smoke/staging.js`.

⚠ Todo lo que el equipo cargue o cambie en el temporal (contenido, ajustes, compras de prueba) se pierde al actualizarlo, y nunca pasa a producción. Los cambios de contenido van en el sitio local o en producción.

## Archivos

- `build-staging.sh`: arma el paquete. Pasos: copia la base a `lauke_staging`, aplica `clean-db.sql` y `clean-options.php`, la exporta y borra la base temporal. Después junta los archivos y los comprime.
- `install-staging.sh`: instala el paquete en el servidor con WP-CLI.
- `lauke-staging-guard.php`: mu-plugin de protección del temporal.
- `uploads.htaccess`: regla que trae las imágenes viejas desde producción.

**Imágenes de las páginas principales (2026-10-15):** para que el equipo vea la velocidad real, las imágenes que usan el
home y las páginas principales (941 archivos, todos los tamaños) se copiaron al temporal con
`rsync --ignore-existing --files-from=<lista>`; antes redirigían a producción (un salto extra por imagen). Al rearmar
el temporal con `build-staging.sh` se pierden: volver a copiarlas (la lista sale del HTML de esas páginas).
