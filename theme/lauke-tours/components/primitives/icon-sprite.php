<?php
/**
 * Sprite SVG de iconos (estilo Material, trazo 1.6, caja 24 — handoff §4.4).
 * Se imprime una vez tras <body>. Uso: lauke_icon( 'arrow' ).
 * Paths tomados del prototipo (migration-harness/design/prototipo/index.html); plane, tag y user (Traslados,
 * Figma) dibujados con el mismo trazo.
 */
defined( 'ABSPATH' ) || exit;
?>
<svg class="icon-sprite" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><defs>
<symbol id="icon-arrow" viewBox="0 0 24 24"><path d="M4 12h15m-6-6 6 6-6 6"/></symbol>
<symbol id="icon-pin" viewBox="0 0 24 24"><path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2.5"/></symbol>
<symbol id="icon-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 1v2m0 18v2M1 12h2m18 0h2M4.2 4.2l1.4 1.4m12.8 12.8 1.4 1.4m0-15.6-1.4 1.4M5.6 18.4l-1.4 1.4"/></symbol>
<symbol id="icon-chat" viewBox="0 0 24 24"><path d="M21 11.5a9 9 0 0 1-9 9 10 10 0 0 1-4-.9L3 21l1.4-4.8A9 9 0 1 1 21 11.5Z"/><path d="M8 11h8m-8 4h5"/></symbol>
<symbol id="icon-wine" viewBox="0 0 24 24"><path d="M7 3h10l1 7c0 3-2 5-6 5s-6-2-6-5l1-7Zm5 12v6m-4 0h8M6.5 9h11"/></symbol>
<symbol id="icon-mountain" viewBox="0 0 24 24"><path d="m2 20 10-17 10 17H2Zm6-10 4 3 4-3"/></symbol>
<symbol id="icon-adventure" viewBox="0 0 24 24"><path d="m12 3 9 18H3L12 3Zm0 0v18m-4 0 4-8 4 8M3 3l3 3m12-3-3 3"/></symbol>
<symbol id="icon-food" viewBox="0 0 24 24"><path d="M4 3v6c0 3 6 3 6 0V3M7 3v18M19 3c-4 2-4 8-4 9h4m0-9v18"/></symbol>
<symbol id="icon-spark" viewBox="0 0 24 24"><path d="m12 2 3 7 7 3-7 3-3 7-3-7-7-3 7-3 3-7Z"/></symbol>
<symbol id="icon-car" viewBox="0 0 24 24"><path d="m4 9 2-5h12l2 5M3 9h18v9H3V9Zm2 9v3m14-3v3M6 13h2m8 0h2"/></symbol>
<symbol id="icon-check" viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></symbol>
<symbol id="icon-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 6v6l4 2"/></symbol>
<symbol id="icon-bag" viewBox="0 0 24 24"><path d="M5 7h14l1 14H4L5 7Zm3 0V6a4 4 0 0 1 8 0v1"/></symbol>
<symbol id="icon-chevron" viewBox="0 0 24 24"><path d="m7 10 5 5 5-5"/></symbol>
<symbol id="icon-mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 6.5 8.5 6.5 8.5-6.5"/></symbol>
<symbol id="icon-phone" viewBox="0 0 24 24"><path d="M5 3h4l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2Z"/></symbol>
<symbol id="icon-headset" viewBox="0 0 24 24"><path d="M4 14v-2a8 8 0 0 1 16 0v2"/><path d="M4 14h3v5H5a1 1 0 0 1-1-1v-4Zm16 0h-3v5h2a1 1 0 0 0 1-1v-4Zm-3 5c0 1.5-2 2-5 2"/></symbol>
<symbol id="icon-instagram" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".6"/></symbol>
<symbol id="icon-facebook" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M13.5 21v-7.5H16m-5 0h2.5V10a2 2 0 0 1 2-2H16"/></symbol>
<?php // Etiquetas de experiencias del catálogo (revisión del cliente #1, H15), con el mismo trazo. ?>
<symbol id="icon-rafting" viewBox="0 0 24 24"><path d="M2 19c1.7 0 1.7-1.2 3.3-1.2s1.7 1.2 3.4 1.2 1.6-1.2 3.3-1.2 1.7 1.2 3.3 1.2 1.7-1.2 3.4-1.2S20.3 19 22 19M4 12h16l-1.5 3h-13L4 12Zm6-9 5 13"/></symbol>
<symbol id="icon-bike" viewBox="0 0 24 24"><circle cx="5.5" cy="16" r="3.5"/><circle cx="18.5" cy="16" r="3.5"/><path d="M5.5 16 9 8.5h6.5L18.5 16M9 8.5l3.5 7.5H5.5m10-7.5L14 5h-2.5"/></symbol>
<symbol id="icon-hiking" viewBox="0 0 24 24"><circle cx="13" cy="4" r="1.8"/><path d="m9 21 2.5-7 3 3V21m-3.5-7 1-5 3 3.5h3M12 9l-3.5 2-1 3.5M18 9v12"/></symbol>
<symbol id="icon-horse" viewBox="0 0 24 24"><path d="m16 3-1.5 2.5C10 6 7 9.5 7 14v7h4v-4l2-1.5 2 1.5 3.5-1.5 1.5-3-2.5-4 .5-3.5L16 3Zm-.5 6.5h.01M11 7 9.5 4"/></symbol>
<symbol id="icon-snow" viewBox="0 0 24 24"><path d="M12 2v20M3.3 7l17.4 10M20.7 7 3.3 17M9 3.5l3 2.5 3-2.5M9 20.5 12 18l3 2.5M3.5 10.5 6.5 12l-3 1.5M20.5 10.5 17.5 12l3 1.5"/></symbol>
<symbol id="icon-spa" viewBox="0 0 24 24"><path d="M8 3c-1.2 1.5 1.2 2.5 0 4M12 3c-1.2 1.5 1.2 2.5 0 4M16 3c-1.2 1.5 1.2 2.5 0 4M3 11h18c0 5-4 9-9 9s-9-4-9-9Z"/></symbol>
<symbol id="icon-users" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.6a3.5 3.5 0 0 1 0 6.8M18 14a6.5 6.5 0 0 1 3.5 6"/></symbol>
<symbol id="icon-calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4m8-4v4"/></symbol>
<symbol id="icon-calendar-x" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4m8-4v4m-6 6 4 4m0-4-4 4"/></symbol>
<symbol id="icon-hourglass" viewBox="0 0 24 24"><path d="M6 3h12M6 21h12M7 3c0 5 10 6 10 9s-10 4-10 9M17 3c0 5-10 6-10 9s10 4 10 9"/></symbol>
<symbol id="icon-translate" viewBox="0 0 24 24"><path d="M3 5h10M8 3v2m3 0c-1 4-4 7-7 8m2-5c1 2 3 4 6 5m1 7 4-9 4 9m-6.6-3h5.2"/></symbol>
<symbol id="icon-van" viewBox="0 0 24 24"><path d="M2 7h12v9H2V7Zm12 3h4l4 3v3h-8v-6Z"/><circle cx="6" cy="17.5" r="1.8"/><circle cx="18" cy="17.5" r="1.8"/></symbol>
<symbol id="icon-bookmark" viewBox="0 0 24 24"><path d="M6 3h12v18l-6-4-6 4V3Z"/></symbol>
<symbol id="icon-share" viewBox="0 0 24 24"><circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="m8.2 10.8 7.6-4.5m-7.6 6.9 7.6 4.5"/></symbol>
<symbol id="icon-copy" viewBox="0 0 24 24"><rect x="8" y="8" width="12" height="13" rx="2"/><path d="M16 8V5a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h2"/></symbol>
<symbol id="icon-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
<symbol id="icon-sort" viewBox="0 0 24 24"><path d="M7 4v16M3.5 7.5 7 4l3.5 3.5M17 20V4M13.5 16.5 17 20l3.5-3.5"/></symbol>
<symbol id="icon-sliders" viewBox="0 0 24 24"><path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/></symbol>
<symbol id="icon-close" viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"/></symbol>
<symbol id="icon-play" viewBox="0 0 24 24"><path d="M8 5v14l11-7L8 5Z"/></symbol>
<?php // "G" de Google con sus colores (marca de la fuente de las opiniones; pedido 2026-10-28). ?>
<symbol id="icon-google" viewBox="0 0 24 24"><path stroke="none" fill="#4285F4" d="M23.5 12.27c0-.85-.08-1.67-.22-2.45H12v4.64h6.45a5.52 5.52 0 0 1-2.39 3.62v3h3.87c2.26-2.08 3.57-5.15 3.57-8.81Z"/><path stroke="none" fill="#34A853" d="M12 24c3.24 0 5.95-1.07 7.93-2.9l-3.87-3c-1.07.72-2.45 1.15-4.06 1.15-3.12 0-5.77-2.11-6.71-4.95h-4v3.1A12 12 0 0 0 12 24Z"/><path stroke="none" fill="#FBBC05" d="M5.29 14.3a7.2 7.2 0 0 1 0-4.6V6.6h-4a12 12 0 0 0 0 10.8l4-3.1Z"/><path stroke="none" fill="#EA4335" d="M12 4.75c1.76 0 3.34.6 4.58 1.8l3.43-3.43A11.97 11.97 0 0 0 12 0 12 12 0 0 0 1.29 6.6l4 3.1C6.23 6.86 8.88 4.75 12 4.75Z"/></symbol>
<symbol id="icon-star" viewBox="0 0 24 24"><path fill="currentColor" stroke="none" d="m12 2.8 2.8 6 6.5.7-4.9 4.4 1.4 6.4L12 17l-5.8 3.3 1.4-6.4-4.9-4.4 6.5-.7L12 2.8Z"/></symbol>
<symbol id="icon-info" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v6m0-9.5v.5"/></symbol>
<symbol id="icon-route" viewBox="0 0 24 24"><path d="M21 3 3 10.5l7.5 3L21 3Zm0 0-7.5 18-3-7.5"/></symbol>
<symbol id="icon-shield-check" viewBox="0 0 24 24"><path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6l-8-3Z"/><path d="m8.5 12 2.5 2.5 4.5-5"/></symbol>
<symbol id="icon-question" viewBox="0 0 24 24"><path d="M4 8V4h4m8 0h4v4m0 8v4h-4M8 20H4v-4"/><path d="M9.8 9.5a2.3 2.3 0 1 1 3.2 2.1c-.6.3-1 .8-1 1.4v.5m0 2.5v.2"/></symbol>
<symbol id="icon-images" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="9.5" r="1.8"/><path d="m3 17 5-5 4 4 3-3 6 6"/></symbol>
<symbol id="icon-chevron-left" viewBox="0 0 24 24"><path d="m15 6-6 6 6 6"/></symbol>
<symbol id="icon-chevron-right" viewBox="0 0 24 24"><path d="m9 6 6 6-6 6"/></symbol>
<symbol id="icon-plane" viewBox="0 0 24 24"><path d="M2.5 19h19M3.5 12.5l2.7 3.3c.4.5 1 .7 1.6.6l12.4-2.6a1.9 1.9 0 0 0-.8-3.7l-4.6 1L8.6 5.3 6.4 6l3.1 5.6-3.9.8-1.8-2-1.4.4 1.1 1.7Z"/></symbol>
<symbol id="icon-luggage" viewBox="0 0 24 24"><rect x="6" y="7" width="12" height="13" rx="2"/><path d="M9 7V4.5A1.5 1.5 0 0 1 10.5 3h3A1.5 1.5 0 0 1 15 4.5V7M10 11v5m4-5v5M8.5 20v1.5m7-1.5v1.5"/></symbol>
<symbol id="icon-card" viewBox="0 0 24 24"><rect x="3" y="5.5" width="18" height="13" rx="2"/><path d="M3 10h18M7 15h3"/></symbol>
<symbol id="icon-bed" viewBox="0 0 24 24"><path d="M3 18V6m0 7h18v5M3 10h7v3m0-3h7a4 4 0 0 1 4 4M3 18h18"/><circle cx="6.5" cy="9" r="1.5"/></symbol>
<symbol id="icon-tag" viewBox="0 0 24 24"><path d="M3 12.2V4h8.2l9.3 9.3-8.2 8.2L3 12.2Z"/><circle cx="7.5" cy="8.5" r="1.4"/></symbol>
<symbol id="icon-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></symbol>
</defs></svg>
