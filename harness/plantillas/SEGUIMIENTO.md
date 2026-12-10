# Seguimiento — [Nombre del sitio]

> PLANTILLA. Un renglón por pedido o decisión: fecha, qué se pidió, qué se hizo, dónde (archivos/scripts) y en qué
> entornos está (local / staging / producción). Lo que haya que hacer al lanzar, también acá.

## Pedidos y cambios

- AAAA-MM-DD · [Pedido] — [qué se hizo]. [Archivos o script]. [Local / staging].

## Para el lanzamiento

- [ ] Backup completo de producción.
- [ ] Subir theme y plugins propios.
- [ ] Correr `scripts/cambios-db.php` (con backup antes).
- [ ] Subir imágenes nuevas y completar `site-config.php` con los IDs de producción.
- [ ] Activar el theme; desactivar Elementor y Jet*; `wp rewrite flush`.
- [ ] Verificar caché, WebP y que el cron de WordPress corra.
- [ ] Controles del día: rutas, compra de prueba, emails, formularios, sitemap.
