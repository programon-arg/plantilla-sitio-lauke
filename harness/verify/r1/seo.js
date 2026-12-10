// Auditoría SEO on-page (2026-11-03). Uso: node seo.js BASE [lista.txt con rutas]. Sin navegador: lee el HTML.
// Por página: estado, <title>, meta description, canonical, robots, H1, hreflang, html lang, OG, JSON-LD, imágenes
// (alt, width/height). Al final: títulos/descripciones duplicados y enlaces internos rotos o con redirección.
const fs = require('fs');
const BASE = process.argv[2] || 'http://lauke.local';
const list = process.argv[3] ? fs.readFileSync(process.argv[3], 'utf8').split('\n').map((s) => s.trim()).filter(Boolean) : ['/'];
const dec = (s) => (s || '').replace(/&amp;/g, '&').replace(/&#0?39;|&#8217;/g, "'").replace(/&quot;/g, '"').replace(/&#8211;/g, '–').replace(/&#8230;/g, '…').replace(/&nbsp;/g, ' ').replace(/&[a-z]+;/g, (m) => m);
const attr = (tag, name) => { const m = tag.match(new RegExp(`\\b${name}=(["'])([\\s\\S]*?)\\1`, 'i')); return m ? dec(m[2]) : null; };
(async () => {
  const rows = []; const links = new Map();
  for (const path of list) {
    const res = await fetch(BASE + path, { redirect: 'manual' });
    const html = res.status === 200 ? await res.text() : '';
    const head = (html.match(/<head[\s\S]*?<\/head>/i) || [''])[0];
    const metas = [...head.matchAll(/<meta\b[^>]*>/gi)].map((m) => m[0]);
    const meta = (k, v) => { const t = metas.find((x) => (attr(x, k) || '').toLowerCase() === v); return t ? attr(t, 'content') : null; };
    const linksHead = [...head.matchAll(/<link\b[^>]*>/gi)].map((m) => m[0]);
    const canon = linksHead.filter((l) => /rel=["']canonical/i.test(l)).map((l) => attr(l, 'href'));
    const hreflang = linksHead.filter((l) => /hreflang=/i.test(l)).map((l) => attr(l, 'hreflang'));
    const body = (html.match(/<body[\s\S]*<\/body>/i) || [''])[0].replace(/<script[\s\S]*?<\/script>/gi, '');
    const h1 = [...body.matchAll(/<h1\b[^>]*>([\s\S]*?)<\/h1>/gi)].map((m) => dec(m[1].replace(/<[^>]+>/g, '').replace(/\s+/g, ' ').trim()));
    const imgs = [...body.matchAll(/<img\b[^>]*>/gi)].map((m) => m[0]);
    const noAlt = imgs.filter((i) => attr(i, 'alt') === null).length;
    const noDims = imgs.filter((i) => !attr(i, 'width') || !attr(i, 'height')).length;
    const ld = [...html.matchAll(/<script[^>]*application\/ld\+json[^>]*>([\s\S]*?)<\/script>/gi)].map((m) => m[1]);
    const types = []; let ldErr = 0;
    for (const j of ld) { try { const o = JSON.parse(j); const walk = (x) => { if (Array.isArray(x)) x.forEach(walk); else if (x && typeof x === 'object') { if (x['@type']) types.push([].concat(x['@type']).join('+')); if (x['@graph']) walk(x['@graph']); } }; walk(o); } catch (e) { ldErr++; } }
    for (const m of body.matchAll(/<a\b[^>]*href=(["'])([^"'#]+)/gi)) { let h = m[2]; if (h.startsWith(BASE)) h = h.slice(BASE.length); if (h.startsWith('/') && !h.startsWith('//') && !/\/wp-(admin|login)|\?add-to-cart|\/feed\/|\.(jpe?g|png|webp|pdf)$/i.test(h)) { if (!links.has(h)) links.set(h, new Set()); links.get(h).add(path); } }
    rows.push({ path, st: res.status, loc: res.headers.get('location'), title: dec((head.match(/<title>([\s\S]*?)<\/title>/i) || [])[1] || '').trim(), desc: meta('name', 'description'), canon, robots: meta('name', 'robots'), h1, hreflang, lang: attr((html.match(/<html\b[^>]*>/i) || [''])[0], 'lang'), og: !!meta('property', 'og:title'), ogImg: !!meta('property', 'og:image'), types: [...new Set(types)], ldErr, imgs: imgs.length, noAlt, noDims });
  }
  fs.writeFileSync('/tmp/claude-501/seo/rows.json', JSON.stringify(rows, null, 1));
  // Enlaces internos
  const bad = [];
  for (const [h, from] of links) { const r = await fetch(BASE + h, { redirect: 'manual' }); if (r.status !== 200) bad.push({ h, st: r.status, loc: (r.headers.get('location') || '').replace(BASE, ''), from: [...from].slice(0, 3), n: from.size }); }
  fs.writeFileSync('/tmp/claude-501/seo/links.json', JSON.stringify(bad, null, 1));
  console.log(`páginas ${rows.length}, enlaces internos ${links.size}, enlaces no-200 ${bad.length}`);
})();
