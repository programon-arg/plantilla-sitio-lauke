'use strict';

/**
 * Captura un "golden master": screenshots a página completa en cada breakpoint,
 * el HTML renderizado, y señales de calidad (overflow horizontal, errores de
 * consola, cantidad de H1, title) para cada ruta del manifiesto.
 *
 * Uso (vía cli.js):
 *   node cli.js capture <label> [--base http://lauke.local] [--only home,tour-detalle]
 *
 * Los resultados van a baselines/<label>/.
 */

const fs = require('fs');
const path = require('path');
const puppeteer = require('puppeteer-core');
const cfg = require('./routes');

const CHROME =
  process.env.CHROME_PATH ||
  '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

// CSS que congela animaciones/transiciones para capturas deterministas.
const FREEZE_CSS = `*,*::before,*::after{
  transition:none!important;animation:none!important;
  scroll-behavior:auto!important;caret-color:transparent!important}`;

async function stabilize(page) {
  // Forzar reduced motion y lazy-load: scrollear hasta el fondo y volver.
  await page.evaluate(async () => {
    await new Promise((resolve) => {
      let y = 0;
      const step = () => {
        window.scrollBy(0, window.innerHeight);
        y += window.innerHeight;
        if (y < document.body.scrollHeight && y < 40000) {
          setTimeout(step, 60);
        } else {
          window.scrollTo(0, 0);
          setTimeout(resolve, 150);
        }
      };
      step();
    });
  });
  await sleep(250);
}

async function captureRoute(browser, base, route, label, outDir) {
  const url = base.replace(/\/$/, '') + route.path;
  const result = { label: route.label, name: route.name, url, breakpoints: {} };

  for (const width of cfg.breakpoints) {
    const page = await browser.newPage();
    const consoleErrors = [];
    page.on('console', (m) => m.type() === 'error' && consoleErrors.push(m.text()));
    page.on('pageerror', (e) => consoleErrors.push('pageerror: ' + e.message));
    await page.emulateMediaFeatures([
      { name: 'prefers-reduced-motion', value: 'reduce' },
    ]);
    await page.setViewport({ width, height: 1000, deviceScaleFactor: 1 });

    let signals = { ok: false };
    try {
      await page.goto(url, { waitUntil: 'networkidle2', timeout: 60000 });
      await page.addStyleTag({ content: FREEZE_CSS });
      await stabilize(page);

      signals = await page.evaluate(() => ({
        ok: true,
        title: document.title,
        h1: document.querySelectorAll('h1').length,
        hasHorizontalOverflow:
          document.documentElement.scrollWidth > window.innerWidth + 1,
        scrollWidth: document.documentElement.scrollWidth,
        innerWidth: window.innerWidth,
      }));

      const file = `${route.label}__${width}.png`;
      await page.screenshot({ path: path.join(outDir, file), fullPage: true });
      signals.file = file;

      // Guardar HTML renderizado una sola vez (en el ancho mayor).
      if (width === cfg.breakpoints[cfg.breakpoints.length - 1]) {
        const html = await page.content();
        fs.writeFileSync(path.join(outDir, `${route.label}.html`), html);
      }
    } catch (e) {
      signals.error = e.message;
    }
    signals.consoleErrors = consoleErrors;
    result.breakpoints[width] = signals;

    const flags = [];
    if (signals.hasHorizontalOverflow) flags.push('OVERFLOW-X');
    if (signals.h1 !== 1) flags.push(`H1=${signals.h1}`);
    if (consoleErrors.length) flags.push(`${consoleErrors.length} console-err`);
    if (signals.error) flags.push('ERROR');
    console.log(
      `  ${route.label.padEnd(16)} ${String(width).padStart(4)}px  ` +
        (signals.ok ? '✓' : '✗') +
        (flags.length ? '  ⚠ ' + flags.join(', ') : '')
    );
    await page.close();
  }
  return result;
}

async function capture({ label, base, only }) {
  if (!label) throw new Error('Falta <label> (ej: old, new).');
  base = base || cfg.defaultBase;
  const outDir = path.join(__dirname, 'baselines', label);
  fs.mkdirSync(outDir, { recursive: true });

  let routes = cfg.routes;
  if (only) {
    const set = new Set(only.split(',').map((s) => s.trim()));
    routes = routes.filter((r) => set.has(r.label));
  }

  console.log(`\nCapturando baseline "${label}" desde ${base}`);
  console.log(`Rutas: ${routes.map((r) => r.label).join(', ')}`);
  console.log(`Breakpoints: ${cfg.breakpoints.join(', ')}\n`);

  const browser = await puppeteer.launch({
    executablePath: CHROME,
    headless: 'new',
    args: ['--no-sandbox', '--hide-scrollbars'],
  });

  const manifest = { label, base, capturedAt: new Date().toISOString(), routes: [] };
  for (const route of routes) {
    const r = await captureRoute(browser, base, route, label, outDir);
    manifest.routes.push(r);
  }
  await browser.close();

  // Con --only se combina con el manifiesto existente: las demás rutas del baseline se conservan.
  const manifestPath = path.join(outDir, 'manifest.json');
  if (only && fs.existsSync(manifestPath)) {
    const prev = JSON.parse(fs.readFileSync(manifestPath, 'utf8'));
    const fresh = new Set(manifest.routes.map((r) => r.label));
    manifest.routes = [...(prev.routes || []).filter((r) => !fresh.has(r.label)), ...manifest.routes];
  }
  fs.writeFileSync(manifestPath, JSON.stringify(manifest, null, 2));
  console.log(`\n✓ Baseline "${label}" guardado en baselines/${label}/`);

  // Resumen de banderas de calidad.
  const overflow = [];
  manifest.routes.forEach((r) =>
    Object.entries(r.breakpoints).forEach(([w, s]) => {
      if (s.hasHorizontalOverflow) overflow.push(`${r.label}@${w}`);
    })
  );
  if (overflow.length) {
    console.log(`\n⚠ Overflow horizontal en: ${overflow.join(', ')}`);
  }
  return manifest;
}

module.exports = { capture };
