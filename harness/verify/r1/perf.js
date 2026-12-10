// Rendimiento por página: TTFB, LCP, requests y bytes por tipo, imágenes (formato, peso, sobredimensionadas).
const puppeteer = require('../node_modules/puppeteer-core');
const BASE = process.argv[2] || 'http://lauke.local';
const PAGES = (process.argv[3] || '/,/todos/,/paquetes/,/blog/,/hoteles/').split(',');
(async () => {
  const b = await puppeteer.launch({ executablePath: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: 'new' });
  for (const vp of [{ n: 'mobile', width: 390, height: 844, isMobile: true, deviceScaleFactor: 2 }, { n: 'desktop', width: 1440, height: 900 }]) {
    for (const path of PAGES) {
      const p = await b.newPage(); await p.setViewport(vp);
      const cdp = await p.target().createCDPSession(); await cdp.send('Network.enable'); await cdp.send('Network.setCacheDisabled', { cacheDisabled: true });
      const reqs = {}; 
      cdp.on('Network.responseReceived', e => { reqs[e.requestId] = { url: e.response.url, type: e.type, mime: e.response.mimeType, bytes: 0 }; });
      cdp.on('Network.loadingFinished', e => { if (reqs[e.requestId]) reqs[e.requestId].bytes = e.encodedDataLength; });
      await p.evaluateOnNewDocument(() => { window.__lcp = 0; new PerformanceObserver(l => { for (const e of l.getEntries()) window.__lcp = e.startTime; }).observe({ type: 'largest-contentful-paint', buffered: true }); });
      await p.goto(BASE + path, { waitUntil: 'networkidle2', timeout: 90000 });
      await p.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 800) { scrollTo(0, y); await new Promise(r => setTimeout(r, 120)); } });
      await new Promise(r => setTimeout(r, 1500));
      const m = await p.evaluate(() => { const n = performance.getEntriesByType('navigation')[0]; return { ttfb: Math.round(n.responseStart), dcl: Math.round(n.domContentLoadedEventEnd), lcp: Math.round(window.__lcp),
        imgs: [...document.images].filter(i => i.currentSrc && i.naturalWidth).map(i => ({ src: i.currentSrc, nat: i.naturalWidth, shown: Math.round(i.getBoundingClientRect().width * devicePixelRatio), lazy: i.loading, above: i.getBoundingClientRect().top < innerHeight })) }; });
      const by = {}; let tot = 0;
      for (const r of Object.values(reqs)) { const k = r.type; by[k] = by[k] || { n: 0, kb: 0 }; by[k].n++; by[k].kb += r.bytes / 1024; tot += r.bytes; }
      const imgReqs = Object.values(reqs).filter(r => r.type === 'Image');
      const fmt = {}; imgReqs.forEach(r => { const f = r.mime.replace('image/', ''); fmt[f] = (fmt[f] || 0) + 1; });
      const heavy = imgReqs.filter(r => r.bytes > 150 * 1024).map(r => `${Math.round(r.bytes / 1024)}KB ${r.mime} ${r.url.replace(BASE, '')}`);
      const over = m.imgs.filter(i => i.nat > i.shown * 1.6 && i.shown > 0).map(i => `${i.nat}px→${i.shown}px ${i.src.replace(BASE, '')}`);
      const aboveLazy = m.imgs.filter(i => i.above && i.lazy === 'lazy').length;
      console.log(`\n[${vp.n}] ${path} TTFB ${m.ttfb}ms LCP ${m.lcp}ms DCL ${m.dcl}ms · ${Object.keys(reqs).length} req · ${Math.round(tot / 1024)}KB`);
      console.log('  ', Object.entries(by).map(([k, v]) => `${k} ${v.n}/${Math.round(v.kb)}KB`).join(' · '));
      console.log('   formatos:', JSON.stringify(fmt), 'lazy arriba del pliegue:', aboveLazy);
      if (heavy.length) console.log('   >150KB:', heavy.slice(0, 8).join('\n           '));
      if (over.length) console.log(`   sobredimensionadas (${over.length}):`, over.slice(0, 5).join('\n           '));
      await p.close();
    }
  }
  await b.close();
})();
