// Accesibilidad (axe, WCAG 2.2 AA) y desborde horizontal de las páginas tocadas en la revisión del cliente #1.
const puppeteer = require('../node_modules/puppeteer-core');
const fs = require('fs');
const AXE = fs.readFileSync(require.resolve('../node_modules/axe-core/axe.min.js'), 'utf8');
const BASE = process.argv[2] || 'http://lauke.local';
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const PAGES = process.env.ONLY_STATES ? [] : [
  '/', '/todos/', '/todos/?pagina=2', '/todos/?etiqueta=montana', '/en/todos/?etiqueta=cabalgatas', '/categoria/clasicos/', '/categoria/nieve/', '/tours/trekking-cerro-cabras/', '/tours/alta-montana/?hotel_id=19011',
  '/traslados-privados/', '/alquiler-de-autos/', '/blog/', '/blog/restaurantes-michelin-en-mendoza/', '/hoteles/', '/paquetes/',
  '/en/', '/en/traslados-privados/', '/pt/', '/contacto/', '/pt/todos/', '/paquetes/mendoza-san-rafael-en-5-dias/', '/en/paquetes/', '/acerca-de-lauke/', '/politicas-y-legales/', '/terminos-y-condiciones/', '/politica-de-privacidad/', '/medios-de-pago/', '/en/blog/', '/tours/gift-cards/', '/pt/tours/gift-cards/', '/viajes-corporativos/', '/en/viajes-corporativos/',
];
const WIDTHS = [320, 390, 768, 1024, 1280, 1440];
// Estados abiertos: [url, ancho, js]
const STATES = [
  ['/tours/trekking-cerro-cabras/', 1280, 'popup medios de pago', `document.querySelector('[data-dialog-open=medios-de-pago]').click(); await new Promise(r=>setTimeout(r,500));`],
  ['/paquetes/mendoza-san-rafael-en-5-dias/', 390, 'día del itinerario abierto (celular)', `const d=document.querySelectorAll('.itinerary details')[2]; d.open=true; await new Promise(r=>setTimeout(r,500));`],
  ['/blog/', 1280, 'carrusel del blog en la 2.ª nota', `document.querySelector('[data-hero-next]').click(); await new Promise(r=>setTimeout(r,900));`],
  ['/todos/', 1280, 'aviso de moneda visible', `const n=document.querySelector('[data-currency-notice]'); n.hidden=false; n.querySelector('[role=status]').textContent=n.dataset.text; await new Promise(r=>setTimeout(r,300));`],
  ['/todos/', 390, 'aviso de moneda visible (celular)', `const n=document.querySelector('[data-currency-notice]'); n.hidden=false; n.querySelector('[role=status]').textContent=n.dataset.text; await new Promise(r=>setTimeout(r,300));`],
  ['/todos/', 1280, 'tarjeta en la última foto', `const c=document.querySelector('.tour-card:has([data-card-photos])'); c.dispatchEvent(new PointerEvent('pointerover',{bubbles:true})); const l=c.querySelector('[data-card-photos]'); l.scrollTo({left:l.scrollWidth,behavior:'instant'}); await new Promise(r=>setTimeout(r,800));`],
  ['/todos/', 1280, 'header escondido al bajar', `window.scrollTo({top:1500,behavior:'instant'}); await new Promise(r=>setTimeout(r,200)); window.scrollTo({top:2000,behavior:'instant'}); await new Promise(r=>setTimeout(r,600));`],
  ['/tours/trekking-cerro-cabras/', 1280, 'selector de viajeros abierto', `const l=[...document.querySelectorAll('.ui-datepicker-calendar td:not(.ui-datepicker-unselectable) a')]; l[3]?.click(); await new Promise(r=>setTimeout(r,2500)); document.querySelector('.yith-wcbk-people-selector__toggle-handler')?.click(); await new Promise(r=>setTimeout(r,500));`],
  ['/tours/trekking-cerro-cabras/', 1280, 'modal upsell abierto', `document.querySelector('[data-upsell-dialog]').showModal(); await new Promise(r=>setTimeout(r,500));`],
  ['/tours/trekking-cerro-cabras/', 390, 'selector de viajeros abierto (celular)', `const l=[...document.querySelectorAll('.ui-datepicker-calendar td:not(.ui-datepicker-unselectable) a')]; l[3]?.click(); await new Promise(r=>setTimeout(r,2500)); document.querySelector('.yith-wcbk-people-selector__toggle-handler')?.click(); await new Promise(r=>setTimeout(r,500));`],
];

async function axe(page) {
  await page.addScriptTag({ content: AXE });
  return page.evaluate(async () => {
    const r = await window.axe.run(document, { runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] }, resultTypes: ['violations'] });
    return r.violations
      // Fuera del theme: widget de Joinchat y el iframe de BookingCars (otro dominio).
      .map((v) => ({ id: v.id, nodes: v.nodes.map((n) => n.target.join(' ')).filter((t) => !/joinchat|car-rental__engine/.test(t)) }))
      .filter((v) => v.nodes.length);
  });
}

(async () => {
  const browser = await puppeteer.launch({ executablePath: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: 'new', args: ['--no-sandbox', '--ignore-certificate-errors'] });
  const page = await browser.newPage();
  await page.setRequestInterception(true);
  page.on('request', (r) => (/google|facebook|doubleclick|clarity|hotjar|tiktok/.test(r.url()) && !r.url().includes('fonts.g') ? r.abort() : r.continue()));
  const out = [];
  let errs = [];
  page.on('pageerror', (e) => { if (!/randomUUID/.test(e.message)) errs.push(e.message); });
  for (const p of PAGES) {
    for (const w of WIDTHS) {
      await page.setViewport({ width: w, height: 900 });
      errs = [];
      const res = await page.goto(BASE + p, { waitUntil: 'networkidle2', timeout: 60000 });
      await sleep(500);
      const over = await page.evaluate(() => {
        const W = document.documentElement.clientWidth;
        if (document.documentElement.scrollWidth <= W) return null;
        const bad = [...document.querySelectorAll('body *')].filter((e) => { const r = e.getBoundingClientRect(); return r.right > W + 1 && getComputedStyle(e).position !== 'fixed' && !e.closest('.marquee, .carousel, [data-slider], .tour-nav, .catalog-chips'); }).slice(0, 3).map((e) => e.className || e.tagName);
        return { sw: document.documentElement.scrollWidth, bad };
      });
      const status = res.status();
      let v = [];
      if (w === 390 || w === 1280) v = await axe(page);
      if (status >= 400 || over || v.length || errs.length) out.push(`FAIL ${p} @${w} status=${status} ${over ? 'overflow=' + JSON.stringify(over) : ''} ${v.length ? 'axe=' + JSON.stringify(v) : ''} ${errs.length ? 'js=' + errs.join('|') : ''}`);
    }
    process.stdout.write('.');
  }
  for (const [p, w, label, js] of STATES) {
    await page.setViewport({ width: w, height: 900 });
    await page.goto(BASE + p, { waitUntil: 'networkidle2' });
    await sleep(500);
    await page.evaluate(`(async()=>{${js}})()`);
    const v = await axe(page);
    const over = await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth);
    out.push(`${v.length || over ? 'FAIL' : 'OK  '} estado: ${label} @${w} ${v.length ? JSON.stringify(v) : ''} ${over ? 'overflow' : ''}`);
  }
  console.log('\n' + (out.filter((l) => l.startsWith('FAIL')).length ? '' : 'OK   páginas: sin desbordes ni violaciones\n') + out.join('\n'));
  await browser.close();
})();
