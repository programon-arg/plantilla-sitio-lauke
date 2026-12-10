// Imágenes de una página: formato, peso, tamaño descargado vs mostrado, loading/fetchpriority.
const puppeteer = require('../node_modules/puppeteer-core');
const [BASE, PATH = '/', W = '390'] = process.argv.slice(2);
(async () => {
  const b = await puppeteer.launch({ executablePath: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: 'new' });
  const p = await b.newPage(); await p.setViewport({ width: +W, height: 844, deviceScaleFactor: +W < 800 ? 2 : 1, isMobile: +W < 800 });
  const sizes = {}; p.on('response', async r => { if (r.request().resourceType() === 'image') { try { sizes[r.url()] = (await r.buffer()).length; } catch (e) {} } });
  await p.goto(BASE + PATH, { waitUntil: 'networkidle2', timeout: 90000 });
  await p.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 700) { scrollTo(0, y); await new Promise(r => setTimeout(r, 150)); } });
  await new Promise(r => setTimeout(r, 1500));
  const imgs = await p.evaluate(() => [...document.images].filter(i => i.currentSrc && i.complete && i.naturalWidth).map(i => { const r = i.getBoundingClientRect(); return { src: i.currentSrc, nat: i.naturalWidth, shown: Math.round(r.width * devicePixelRatio), loading: i.loading, fp: i.fetchPriority, sizes: i.sizes, cls: i.className.slice(0, 30) }; }));
  const seen = new Set();
  for (const i of imgs) { if (seen.has(i.src)) continue; seen.add(i.src); const kb = Math.round((sizes[i.src] || 0) / 1024); const ext = (i.src.split('?')[0].match(/\.(\w+)$/) || [])[1];
    const flag = [i.nat > i.shown * 1.5 && i.shown > 40 ? 'GRANDE' : '', ext && !/webp|avif|svg/.test(ext) ? ext.toUpperCase() : ''].filter(Boolean).join(' ');
    if (flag || kb > 100) console.log(`${String(kb).padStart(4)}KB ${i.nat}→${i.shown}px ${flag} [${i.cls}] ${i.src.replace(BASE, '')}`); }
  await b.close();
})();
