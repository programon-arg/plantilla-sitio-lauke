#!/usr/bin/env node
'use strict';

/**
 * CLI del harness de verificación de paridad.
 *
 *   node cli.js capture <label> [--base URL] [--only home,tour-detalle]
 *   node cli.js diff <oldLabel> <newLabel>
 *
 * Flujo típico de migración:
 *   1) Con Elementor activo:   node cli.js capture old
 *   2) Con el theme nuevo:      node cli.js capture new --base http://lauke.local
 *   3) Comparar:                node cli.js diff old new
 *      -> abrir diffs/old__vs__new/report.html
 */

const { capture } = require('./capture');
const { diff } = require('./diff');

function parseFlags(args) {
  const flags = {};
  const pos = [];
  for (let i = 0; i < args.length; i++) {
    if (args[i].startsWith('--')) {
      const key = args[i].slice(2);
      const val = args[i + 1] && !args[i + 1].startsWith('--') ? args[++i] : true;
      flags[key] = val;
    } else pos.push(args[i]);
  }
  return { flags, pos };
}

async function main() {
  const [cmd, ...rest] = process.argv.slice(2);
  const { flags, pos } = parseFlags(rest);

  if (cmd === 'capture') {
    await capture({ label: pos[0], base: flags.base, only: flags.only });
  } else if (cmd === 'diff') {
    diff({ oldLabel: pos[0], newLabel: pos[1] });
  } else {
    console.log(`Harness de verificación — Lauke migración

Comandos:
  capture <label> [--base URL] [--only a,b]   Captura un baseline (screenshots + señales)
  diff <old> <new>                            Compara dos baselines y genera reporte HTML

Ejemplos:
  node cli.js capture old
  node cli.js capture new
  node cli.js diff old new`);
    process.exit(cmd ? 1 : 0);
  }
}

main().catch((e) => {
  console.error('ERROR:', e.message);
  process.exit(1);
});
