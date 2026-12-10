// Nada debajo del pie (2026-11-03: un popup de Elementor sin estilos se imprimía debajo del footer en las fichas).
// Uso: node pie.js [BASE] — páginas de r1-a11y.js + fichas, Guía, carrito. En pruebas usar con -r sgprofile.js.
const puppeteer = require('../node_modules/puppeteer-core');
const BASE = process.argv[2] || 'http://lauke.local';
const src = require('fs').readFileSync(__dirname + '/r1-a11y.js', 'utf8');
const pages = [...new Set(eval('[' + src.match(/\? \[\] : \[([\s\S]*?)\];/)[1] + ']').concat(['/tours/bodega-luigi-bosca-experiencia-fuegos/', '/tours/experiencia-uco/', '/paquetes/mendoza-san-rafael-en-5-dias/', '/hoteles/park-hyatt-mendoza/', '/guia-mendoza/', '/tu-viaje-a-medida/', '/mis-reservas/', '/carrito/']))];
(async () => {
  const b = await puppeteer.launch({ executablePath: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: 'new' });
  const p = await b.newPage(); await p.setViewport({ width: 1280, height: 900 }); let bad = 0;
  for (const u of pages) {
    await p.goto(BASE + u, { waitUntil: 'networkidle2', timeout: 90000 });
    const r = await p.evaluate(() => {
      const f = [...document.querySelectorAll('footer')].pop(); if (!f) return { sinPie: true };
      const bottom = f.getBoundingClientRect().bottom + scrollY;
      const below = [...document.body.querySelectorAll('body > *:not(script):not(style):not(link):not(template)')].filter((e) => { const r = e.getBoundingClientRect(); return r.height > 20 && r.top + scrollY >= bottom - 1 && getComputedStyle(e).position !== 'fixed'; }).map((e) => e.tagName + '.' + [...e.classList].slice(0, 2).join('.') + ' ' + Math.round(e.getBoundingClientRect().height) + 'px');
      return { below, popups: document.querySelectorAll('[data-elementor-type="popup"]').length };
    });
    if (r.sinPie || r.below.length || r.popups) { bad++; console.log('FAIL', u, JSON.stringify(r)); }
  }
  console.log(bad ? `FALLAS: ${bad}` : `OK   ${pages.length} páginas sin nada debajo del pie`);
  await b.close();
})();
