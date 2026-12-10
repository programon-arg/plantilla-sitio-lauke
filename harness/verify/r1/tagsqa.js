// QA de categorías/etiquetas (pedido 2026-11-02): home (cada pestaña, celular) y catálogo (/todos/ + archivos), celular y compu.
const puppeteer = require('../node_modules/puppeteer-core');
const BASE = process.argv[2] || 'http://lauke.local';
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const fails = []; const ok = (n, c, x = '') => { console.log(`${c ? 'OK  ' : 'FAIL'} ${n}${x ? ' — ' + x : ''}`); if (!c) fails.push(n); };
(async () => {
  const b = await puppeteer.launch({ executablePath: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: 'new' });
  const p = await b.newPage(); const errs = []; p.on('pageerror', (e) => { if (!/randomUUID/.test(e.message)) errs.push(e.message); });
  await p.emulate(puppeteer.KnownDevices['iPhone 13']);
  // SiteGround (pruebas) puede pasar primero por su control antibots, que redirige: esperar la página real.
  for (let i = 0; i < 6; i++) { try { await p.goto(BASE + '/', { waitUntil: 'networkidle2', timeout: 90000 }); await sleep(3000); if (await p.evaluate(() => !!document.querySelector('[data-tour-filter]'))) break; } catch (e) { await sleep(3000); } }
  const n = await p.evaluate(() => document.querySelectorAll('dialog.sheet .sheet__item').length);
  for (let i = 0; i < n; i++) {
    const t = await p.$('[data-tour-filter] .chip-sheet__toggle'); await t.tap(); await sleep(400);
    const it = (await p.$$('dialog.sheet[open] .sheet__item'))[i]; const label = await it.evaluate((e) => e.textContent.trim()); await it.tap(); await sleep(600);
    const r = await p.evaluate(() => { const lis = [...document.querySelectorAll('.home-tours__grid > li')].filter((l) => l.getBoundingClientRect().height > 0); return { vis: lis.length, cur: document.querySelector('[data-tour-filter] [data-sheet-current]').textContent.trim(), url: location.pathname }; });
    ok(`home celular: ${label}`, r.vis >= 1 && r.vis <= 4 && r.cur === label && r.url === '/', JSON.stringify(r));
  }
  const pages = [['/todos/', 'Tours en Mendoza'], ['/categoria/aventura/', ''], ['/categoria/vinos/', ''], ['/ubicaciones/san-rafael/', ''], ['/categoria/malargue/', '']];
  for (const [vp, w] of [['celular', 390], ['compu', 1280]]) {
    if (w === 1280) await p.setViewport({ width: 1280, height: 900 }); // sin cambiar el user agent: en pruebas, SiteGround lo toma como visitante nuevo y vuelve a verificar
    for (const [path] of pages) {
      const res = await p.goto(BASE + path, { waitUntil: 'networkidle2' });
      if (res.status() !== 200) { ok(`${vp} ${path} carga`, false, String(res.status())); continue; }
      const info = await p.evaluate(() => ({ links: [...document.querySelectorAll('.catalog-tags__list a, .catalog-tags a.catalog-tags__chip')].map((a) => ({ t: a.textContent.trim(), h: a.getAttribute('href'), c: a.getAttribute('aria-current') })), count: document.querySelectorAll('.tour-card').length }));
      const sheetLinks = await p.evaluate(() => [...document.querySelectorAll('#catalog-tags-sheet .sheet__item')].map((a) => a.getAttribute('href')));
      const base = new URL(BASE + path).pathname;
      const todas = sheetLinks[0] && new URL(sheetLinks[0], BASE).pathname;
      ok(`${vp} ${path}: "Todas" queda en la página`, todas === base, todas);
      // probar cada etiqueta ofrecida: queda en la misma ruta y tiene resultados
      for (const h of sheetLinks.slice(1)) {
        await p.goto(new URL(h, BASE).href, { waitUntil: 'networkidle2' });
        const r = await p.evaluate(() => ({ path: location.pathname, cards: document.querySelectorAll('.tour-card').length, cur: document.querySelector('#catalog-tags-sheet [aria-current]')?.textContent.trim() }));
        ok(`${vp} ${path} + ${new URL(h, BASE).searchParams.get('etiqueta')}`, r.path === base && r.cards > 0 && !!r.cur, JSON.stringify(r));
        if (w === 1280) break; // en compu alcanza con una
      }
    }
  }
  // Zonas: en cada página y con una experiencia elegida, cada zona ofrecida lleva a resultados, con la misma cantidad
  // que muestra la opción, y conserva la experiencia.
  await p.setViewport({ width: 1280, height: 900 }); // sin cambiar el user agent: en pruebas, SiteGround lo toma como visitante nuevo y vuelve a verificar
  for (const start of ['/todos/', '/todos/?etiqueta=montana', '/ubicaciones/san-rafael/', '/ubicaciones/san-rafael/?etiqueta=bodegas-y-vinos', '/categoria/aventura/', '/categoria/vinos/?etiqueta=bodegas-y-vinos']) {
    await p.goto(BASE + start, { waitUntil: 'networkidle2' });
    const zones = await p.evaluate(() => [...document.querySelectorAll('.catalog-bar__zone .field-menu__option')].map((a) => ({ h: a.getAttribute('href'), n: parseInt((a.querySelector('small')?.textContent || '0').replace(/\D+/g, ''), 10) || 0, t: a.querySelector('span').textContent.trim() })));
    const tag = new URL(BASE + start).searchParams.get('etiqueta');
    ok(`zonas en ${start}`, zones.length >= 2, zones.map((z) => z.t + ':' + z.n).join(', '));
    for (const z of zones) {
      await p.goto(new URL(z.h, BASE).href, { waitUntil: 'networkidle2' });
      const r = await p.evaluate(() => ({ total: parseInt(document.querySelector('.catalog-bar__count').textContent, 10), cur: document.querySelector('.catalog-bar__zone .field-menu__value')?.textContent.trim(), tag: new URLSearchParams(location.search).get('etiqueta') }));
      ok(`  ${start} → ${z.t}`, r.total > 0 && (!z.n || r.total === z.n) && (r.tag || null) === tag && (!z.n || r.cur === z.t), JSON.stringify(r));
    }
  }
  ok('sin errores de JS', !errs.length, errs.join(' | '));
  console.log(fails.length ? `FALLAS: ${fails.length}` : 'TODO OK');
  await b.close();
})();
