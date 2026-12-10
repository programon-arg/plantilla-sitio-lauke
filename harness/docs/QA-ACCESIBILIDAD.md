# Pasada de accesibilidad y responsive (2026-10-19)

Método (reutilizable): axe-core (WCAG 2.2 A/AA) con puppeteer sobre todas las páginas publicadas, desbordes
horizontales a 320/390/768/1024/1280/1440, recorrido con Tab (foco visible), tamaño de objetivos (2.5.8), axe
best-practice, recorridos de teclado (skip link, menú mobile, selector, visor, filtros, carruseles, acordeones),
formularios (etiquetas, errores asociados y foco) y el flujo de compra completo (ficha → carrito → datos y pago →
viajeros → listo) con una orden de prueba que después se borra. Scripts: scratchpad de la sesión (qa-a11y/).

Resultado: 215 páginas (tours, paquetes, hoteles, bodegas, notas, categorías, páginas), en celular y computadora,
más el recorrido de marca blanca (?hotel_id) y el flujo de compra: **0 violaciones WCAG y 0 desbordes** en el theme.

Corregido en esta pasada:
- Calendario de reservas: día elegido con texto oscuro sobre naranja (YITH lo ponía blanco, 2:1); días no
  disponibles legibles y con aria-disabled (YITH redibuja: MutationObserver en tour.js).
- Selector de viajeros deshabilitado hasta elegir fecha: aria-disabled (yith-extensions).
- Notas del blog: fotos con enlace → visor + nombre accesible; enlaces vacíos del editor descartados al mostrar;
  imágenes con ancho fijo del editor ya no desbordan (lauke_image_links, blog.css).
- Marca blanca: color del hotel como texto sobre fondos oscuros con variante aclarada a 4.5:1 (palette on_dark).
- Mis reservas: error asociado al campo (aria-describedby) y foco en el campo.
- Pestaña Empresas dentro de una región (nav); video de la promo con nombre accesible válido; foco visible en el
  buscador embebido de Alquiler de autos.
- Gift cards: override de la plantilla de monto (div en vez de button con un input adentro), campo con nombre,
  sin desborde, monto elegido legible; precio sin el texto oculto de Woo duplicado.

Fuera del theme (pendiente, ver CONSULTAS-CLIENTE.md): 7 páginas todavía en Elementor (Guía de Mendoza ×2,
Tu viaje a medida, legales ×3, Medios de pago); orden de títulos del contenido de algunas notas (salta de H1 a H3);
`/tours/` da 404 (también en producción) y una redirección apunta ahí.
