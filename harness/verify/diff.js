'use strict';

/**
 * Compara dos baselines (ej. old vs new) captura por captura y genera:
 *  - imágenes de diff en diffs/<old>__vs__<new>/
 *  - un reporte HTML navegable (report.html) con old | new | diff lado a lado
 *  - un report.json con las métricas y banderas de calidad.
 *
 * El diff NO es un gate ciego: la migración cambia el diseño a propósito. Sirve
 * para REVISAR qué cambió y para atrapar regresiones de layout/estados.
 *
 * Uso (vía cli.js):
 *   node cli.js diff <old> <new>
 */

const fs = require('fs');
const path = require('path');
const { PNG } = require('pngjs');
const pixelmatch = require('pixelmatch');
const cfg = require('./routes');

function loadManifest(label) {
  const p = path.join(__dirname, 'baselines', label, 'manifest.json');
  if (!fs.existsSync(p)) throw new Error(`No existe baseline "${label}" (${p}).`);
  return JSON.parse(fs.readFileSync(p, 'utf8'));
}

function readPNG(file) {
  return fs.existsSync(file) ? PNG.sync.read(fs.readFileSync(file)) : null;
}

/** Recorta o rellena dos PNG al mismo tamaño (las páginas tienen altos distintos). */
function normalizeSizes(a, b) {
  const width = Math.min(a.width, b.width);
  const height = Math.min(a.height, b.height);
  const crop = (src) => {
    const out = new PNG({ width, height });
    PNG.bitblt(src, out, 0, 0, width, height, 0, 0);
    return out;
  };
  return [crop(a), crop(b), width, height];
}

function diff({ oldLabel, newLabel }) {
  if (!oldLabel || !newLabel) throw new Error('Uso: diff <old> <new>');
  const mOld = loadManifest(oldLabel);
  const mNew = loadManifest(newLabel);

  const pair = `${oldLabel}__vs__${newLabel}`;
  const diffDir = path.join(__dirname, 'diffs', pair);
  fs.mkdirSync(diffDir, { recursive: true });

  const rows = [];
  const byLabel = Object.fromEntries(mNew.routes.map((r) => [r.label, r]));

  for (const rOld of mOld.routes) {
    const rNew = byLabel[rOld.label];
    for (const width of cfg.breakpoints) {
      const sOld = rOld.breakpoints[width] || {};
      const sNew = (rNew && rNew.breakpoints[width]) || {};
      const fileOld = path.join(__dirname, 'baselines', oldLabel, sOld.file || '');
      const fileNew = path.join(__dirname, 'baselines', newLabel, sNew.file || '');
      const pngOld = sOld.file ? readPNG(fileOld) : null;
      const pngNew = sNew.file ? readPNG(fileNew) : null;

      const row = {
        label: rOld.label,
        name: rOld.name,
        width,
        hasOld: !!pngOld,
        hasNew: !!pngNew,
        oldOverflow: !!sOld.hasHorizontalOverflow,
        newOverflow: !!sNew.hasHorizontalOverflow,
        newConsoleErrors: (sNew.consoleErrors || []).length,
        newH1: sNew.h1,
      };

      if (pngOld && pngNew) {
        const [a, b, w, h] = normalizeSizes(pngOld, pngNew);
        const out = new PNG({ width: w, height: h });
        const mismatch = pixelmatch(a.data, b.data, out.data, w, h, {
          threshold: cfg.pixelThreshold,
        });
        const diffFile = `${rOld.label}__${width}.png`;
        fs.writeFileSync(path.join(diffDir, diffFile), PNG.sync.write(out));
        row.diffFile = diffFile;
        row.mismatch = mismatch;
        row.ratio = +(mismatch / (w * h)).toFixed(4);
        row.status = row.ratio > cfg.mismatchFailRatio ? 'REVISAR' : 'ok';
      } else {
        row.status = 'FALTA';
      }
      rows.push(row);
    }
  }

  const report = { pair, oldLabel, newLabel, generatedAt: new Date().toISOString(), rows };
  fs.writeFileSync(path.join(diffDir, 'report.json'), JSON.stringify(report, null, 2));
  fs.writeFileSync(path.join(diffDir, 'report.html'), renderHTML(report, oldLabel, newLabel));

  // Resumen en consola.
  const revisar = rows.filter((r) => r.status === 'REVISAR').length;
  const falta = rows.filter((r) => r.status === 'FALTA').length;
  const overflowNew = rows.filter((r) => r.newOverflow).map((r) => `${r.label}@${r.width}`);
  console.log(`\n✓ Diff ${pair} generado en diffs/${pair}/report.html`);
  console.log(`  capturas: ${rows.length} · a revisar: ${revisar} · faltantes: ${falta}`);
  if (overflowNew.length) console.log(`  ⚠ overflow-x en NEW: ${overflowNew.join(', ')}`);
  return report;
}

function renderHTML(report, oldLabel, newLabel) {
  const rel = (sub, f) => `../../${sub}`; // report vive en diffs/<pair>/
  const cell = (sub, label, f) =>
    f
      ? `<a href="../../baselines/${label}/${f}" target="_blank"><img loading="lazy" src="../../baselines/${label}/${f}"></a>`
      : '<span class=na>—</span>';
  const rowsHTML = report.rows
    .map((r) => {
      const badges = [];
      if (r.newOverflow) badges.push('<b class=bad>overflow-x</b>');
      if (r.newConsoleErrors) badges.push(`<b class=bad>${r.newConsoleErrors} console</b>`);
      if (r.newH1 !== 1 && r.hasNew) badges.push(`<b class=warn>H1=${r.newH1}</b>`);
      const st =
        r.status === 'REVISAR' ? 'warn' : r.status === 'FALTA' ? 'bad' : 'ok';
      return `<tr>
        <td><b>${r.label}</b><br><small>${r.name}</small><br><code>${r.width}px</code></td>
        <td class=sc>${cell('baselines', oldLabel, r.hasOld ? r.label + '__' + r.width + '.png' : null)}</td>
        <td class=sc>${cell('baselines', newLabel, r.hasNew ? r.label + '__' + r.width + '.png' : null)}</td>
        <td class=sc>${r.diffFile ? `<img loading=lazy src="${r.diffFile}">` : '<span class=na>—</span>'}</td>
        <td class="st ${st}">${r.status}${r.ratio != null ? `<br><small>${(r.ratio * 100).toFixed(1)}% dif</small>` : ''}<br>${badges.join(' ')}</td>
      </tr>`;
    })
    .join('\n');

  return `<!doctype html><meta charset=utf-8>
<title>Paridad ${oldLabel} vs ${newLabel} — Lauke</title>
<style>
  body{font:14px/1.5 system-ui,sans-serif;margin:0;background:#141210;color:#eee}
  header{padding:18px 24px;border-bottom:1px solid #332b24;position:sticky;top:0;background:#141210;z-index:2}
  h1{font-size:18px;margin:0}small{color:#998}
  table{border-collapse:collapse;width:100%}
  td,th{border-bottom:1px solid #2a221c;padding:10px;vertical-align:top}
  thead th{position:sticky;top:57px;background:#1c1713;text-align:left;color:#cbb}
  .sc img{max-width:280px;width:100%;border:1px solid #2a221c;border-radius:4px;display:block}
  td.sc{width:290px}
  code{color:#f2ab43}.na{color:#665}
  .st{font-weight:700}.st.ok{color:#63be93}.st.warn{color:#dda94f}.st.bad{color:#e07a6a}
  b.bad{color:#e07a6a;font-weight:700}b.warn{color:#dda94f}
</style>
<header>
  <h1>Paridad de migración — <code>${oldLabel}</code> vs <code>${newLabel}</code></h1>
  <small>Generado ${report.generatedAt}. "REVISAR" = &gt;${(cfg.mismatchFailRatio * 100).toFixed(0)}% de píxeles distintos (esperable: el diseño cambia). Las banderas de overflow/console/H1 sí son regresiones a corregir.</small>
</header>
<table>
  <thead><tr><th>Ruta</th><th>Viejo (${oldLabel})</th><th>Nuevo (${newLabel})</th><th>Diff</th><th>Estado</th></tr></thead>
  <tbody>${rowsHTML}</tbody>
</table>`;
}

module.exports = { diff };
