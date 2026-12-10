// Contraste del texto blanco del hero contra la foto (peor caso: percentil 95 de luminancia detrás de cada bloque).
const puppeteer = require('../node_modules/puppeteer-core');
const fs = require('fs'); const { execSync } = require('child_process');
const BASE = process.argv[2] || 'http://lauke.local'; const S = process.env.S;
(async () => {
  const b = await puppeteer.launch({ executablePath: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: 'new' });
  for (const [w, h, m] of [[1440, 900, false], [1024, 768, false], [390, 844, true]]) {
    const p = await b.newPage(); await p.setViewport({ width: w, height: h, isMobile: m });
    await p.goto(BASE + '/?c=' + Date.now(), { waitUntil: 'networkidle2' });
    const boxes = await p.evaluate(() => { const r = (s) => { const e = document.querySelector(s).getBoundingClientRect(); return [Math.round(e.left), Math.round(e.top + scrollY), Math.round(e.width), Math.round(e.height)]; }; return { h1: r('.home-hero h1'), lead: r('.home-hero__lead'), eyebrow: r('.home-hero__eyebrow') }; });
    await p.addStyleTag({ content: '.home-hero__content{visibility:hidden}' });
    await p.screenshot({ path: `${S}/hc-${w}.png`, fullPage: true });
    const out = execSync(`php -r '$im=imagecreatefrompng("${S}/hc-${w}.png"); $res=[]; foreach(json_decode($argv[1],true) as $k=>[$x,$y,$bw,$bh]){ $L=[]; for($j=$y;$j<$y+$bh;$j+=2)for($i=$x;$i<$x+$bw;$i+=2){$c=imagecolorat($im,$i,$j); $f=fn($v)=>($v/=255)<=0.03928?$v/12.92:pow(($v+0.055)/1.055,2.4); $L[]=0.2126*$f(($c>>16)&255)+0.7152*$f(($c>>8)&255)+0.0722*$f($c&255);} sort($L); $p95=$L[(int)(count($L)*0.95)]; $res[]=sprintf("%s %.1f:1",$k,1.05/($p95+0.05)); } echo implode(" · ",$res);' '${JSON.stringify(boxes)}'`).toString();
    console.log(`${w}px: ${out}`); await p.close();
  }
  await b.close();
})();
