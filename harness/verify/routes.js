'use strict';

/**
 * Manifiesto de rutas y configuración del harness de verificación.
 *
 * Las rutas son PATHS relativos: el mismo manifiesto sirve para el sitio viejo
 * (Elementor) y el nuevo (custom theme), cambiando solo la base URL.
 *
 * Breakpoints: los del criterio de aceptación del handoff (§15) —
 * "sin overflow horizontal a 320, 390, 768, 1024, 1280 y 1440".
 */

module.exports = {
  // Base por defecto del sitio actual (Local). Se puede sobreescribir por CLI (--base) o env BASE_URL.
  defaultBase: process.env.BASE_URL || 'http://lauke.local',

  // Anchos a capturar (px). Alto se ajusta a página completa.
  breakpoints: [320, 390, 768, 1024, 1280, 1440],

  // Rutas del inventario (handoff §7) mapeadas a URLs reales del sitio actual.
  // label -> { path, nombre legible, nota }
  routes: [
    { label: 'home',            path: '/',                                                  name: 'Home' },
    { label: 'categoria-vinos', path: '/categoria/vinos/',                                  name: 'Catálogo / categoría' },
    { label: 'todos',           path: '/todos/',                                            name: 'Catálogo / todos los tours' },
    { label: 'categoria-aventura', path: '/categoria/aventura/',                            name: 'Catálogo / categoría con subcategorías' },
    { label: 'tour-detalle',    path: '/tours/bodega-luigi-bosca-experiencia-fuegos/',      name: 'Detalle de tour (privado, reservable)' },
    { label: 'tour-grupal',     path: '/tours/el-camino-de-alta-montana/',                  name: 'Detalle de tour (grupal, reservable)' },
    { label: 'tour-consulta',   path: '/tours/cosecha-en-bodega-santa-julia/',              name: 'Detalle de tour (no reservable: consulta)' },
    { label: 'paquetes',        path: '/paquetes/',                                         name: 'Paquetes / listado' },
    { label: 'paquete-detalle', path: '/paquetes/mendoza-express/',                         name: 'Paquete / ficha' },
    { label: 'bodegas',         path: '/bodegas/',                                          name: 'Bodegas / listado' },
    { label: 'bodega-detalle',  path: '/bodegas/bodega-sin-fin/',                           name: 'Bodega / ficha (con descripción y galería)' },
    { label: 'bodega-simple',   path: '/bodegas/bodega-norton/',                            name: 'Bodega / ficha (solo datos básicos)' },
    { label: 'bodegas-zona',    path: '/ubicaciones-bodegas/maipu/',                        name: 'Bodegas / zona' },
    { label: 'hoteles',         path: '/hoteles/',                                          name: 'Hoteles / directorio' },
    { label: 'hotel',           path: '/hoteles/villa-mansa-wine-hotel-spa/',               name: 'Hotel (marca blanca, piloto)' },
    { label: 'hotel-ficha',     path: '/hoteles/sheraton-mendoza-hotel/',                   name: 'Hotel (ficha simple, sin landing)' },
    { label: 'blog',            path: '/blog/',                                             name: 'Blog / listado' },
    { label: 'blog-categoria',  path: '/categoria-del-blog/recorridos-increibles-en-mendoza/', name: 'Blog / categoría' },
    { label: 'blog-nota',       path: '/blog/ruta-del-vino-en-mendoza-como-armar-tu-propio-circuito/', name: 'Blog / nota' },
    { label: 'traslados',       path: '/traslados-privados/',                               name: 'Traslados' },
    { label: 'quienes-somos',   path: '/acerca-de-lauke/',                                  name: 'Quiénes somos' },
    { label: 'contacto',        path: '/contacto/',                                         name: 'Contacto' },
    { label: 'carrito',         path: '/carrito/',                                          name: 'Carrito (estado vacío)' },
    { label: 'checkout',        path: '/checkout/',                                         name: 'Checkout (estado vacío)' },
  ],

  // Umbral de diferencia por pixel para pixelmatch (0-1). Más bajo = más estricto.
  pixelThreshold: 0.1,

  // Proporción de píxeles distintos a partir de la cual una captura se marca FAIL.
  // (La migración cambia el diseño a propósito; el diff es una guía de revisión, no un gate ciego.)
  mismatchFailRatio: 0.15,
};
