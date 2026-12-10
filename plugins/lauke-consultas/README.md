# Lauke Consultas

Este plugin procesa los formularios de consulta del sitio. El theme (`lauke-tours`) los dibuja; el plugin define los campos y procesa el envío.

Reemplaza al formulario de Elementor de `/contacto/` (página #22375). Ese formulario mandaba un email a reservas@lauketours.com y guardaba el envío en "Elementor › Envíos".

## Formularios

| ID | Dónde | Campos | Asunto del email |
|---|---|---|---|
| `contacto` | /contacto/ | Nombre y apellido, correo, teléfono, "¿Sobre qué querés conversar?" (opciones del prototipo), mensaje | "Nueva consulta desde Contacto: {tema} ({nombre})" |
| `alojamiento` | /hoteles/ ("Encontrá tu alojamiento ideal", Figma) | Nombre y apellido, email, fecha estimada (opcional), personas, "¿Qué te gustaría hacer?" | "Consulta de alojamiento ({nombre})" |
| `viaje` | /paquetes/ ("Armá tu viaje a medida", Figma) | Igual que `alojamiento` | "Consulta de viaje a medida ({nombre})" |
| `newsletter` | Home y blog ("Sumate a nuestra Newsletter", Figma) | Email | Sin email al equipo (`notify` false): queda en Consultas, sin duplicados por email (`unique`). ⚠ Proveedor a definir: conectar con el hook `lauke_consultas_submitted`. |
| `traslado` | /traslados-privados/ ("Contanos tu recorrido", Figma) | Origen, destino, fecha, horario (opcional), pasajeros (1 a 19), nombre, email, teléfono, "¿Necesitás algo más?" (opcional). Figma no pide contacto: se agregó. | "Cotización de traslado ({nombre})" |

Para agregar un formulario o cambiar campos se usa el filtro `lauke_consultas_forms`.

El theme pide el formulario con `lauke_consultas_form( $id, array( 'origen' => '…' ) )`. Recibe los campos con su valor y su error, el estado del envío y los campos ocultos. El parámetro `origen` lo usa la marca blanca de hoteles: "Marca blanca: {hotel}". `defaults` precarga valores (Traslados: el origen o destino del recorrido elegido).

## Envío

1. El formulario se envía por POST a `admin-post.php?action=lauke_consulta`.
2. El plugin valida los datos. Si hay errores, vuelve a la misma página con `?consulta=error&cf={id}&ct={token}#consulta-{id}`. Los valores y los errores viajan en un transient de 10 minutos, no en la URL.
3. Si los datos son válidos, el plugin:
   - registra la consulta en el admin;
   - manda un email a la dirección "Email de reservas" de Ajustes del sitio, o al email del administrador si ese campo está vacío. El destinatario se puede cambiar con el filtro `lauke_consultas_recipient`;
   - pone "Responder a" con la dirección de quien escribió;
   - vuelve con `?consulta=enviada`.

El hook `lauke_consultas_submitted` queda disponible para integraciones como un CRM.

## Antispam (sin captcha)

- **Campo trampa oculto:** si viene completo, el envío se descarta en silencio y se responde como si hubiera salido bien.
- **Tiempo mínimo:** el formulario tiene que haber estado en pantalla al menos 3 segundos. Se controla con una marca de tiempo firmada con HMAC.
  - Si el envío llega antes, se pide reenviar y se conserva lo escrito. Puede ser una persona que usa autocompletar.
  - Después de un error, el reenvío conserva la marca original.
- **Límite por IP:** 5 envíos válidos cada 10 minutos. La IP se guarda como hash.
- **Sin nonce, a propósito:** los formularios son para visitantes sin sesión. Un nonce vencido en una página cacheada rompería el envío, y no hay ninguna acción sensible que proteger.

## Admin

En el menú **Consultas** hay un tipo de contenido privado, `lauke_consulta`:
- solo lectura: no se crean ni se editan a mano;
- columnas: email, página y aviso por email ("No se pudo enviar" si falló `wp_mail`);
- el detalle muestra todos los campos y un botón "Responder por email".

Los envíos viejos de Elementor no se migran: son 3 y siguen en "Elementor › Envíos" mientras Elementor esté instalado.

## En local

El mu-plugin `lauke-local-safety.php` manda los emails a Mailpit (http://localhost:10020).
