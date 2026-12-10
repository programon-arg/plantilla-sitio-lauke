// Verificación revisión cliente #1: upsell (T9-T11), edición de carrito sin tipos de persona (T14), checkout (T12, T16, T18).
const puppeteer = require('../node_modules/puppeteer-core');
const BASE = process.argv[2] || 'http://lauke.local';
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const results = [];
const ok = (name, cond, extra = '') => { results.push(`${cond ? 'OK  ' : 'FAIL'} ${name}${extra ? ' — ' + extra : ''}`); };

async function pickDate(page) {
  return page.evaluate(async () => {
    const links = [...document.querySelectorAll('.ui-datepicker-calendar td:not(.ui-datepicker-unselectable) a')];
    links[Math.min(3, links.length - 1)]?.click();
    await new Promise((r) => setTimeout(r, 2500));
    // Mínimo de personas del tour (trekking: 2): sumar adultos hasta habilitar "Reservar".
    for (let i = 0; i < 3; i++) {
      const b = document.querySelector('.single_add_to_cart_button');
      if (!b.disabled && !b.classList.contains('yith-wcbk-not-allowed')) break;
      document.querySelector('.yith-wcbk-people-selector__toggle-handler')?.click();
      document.querySelector('#yith-wcbk-booking-persons-type-8642 .yith-wcbk-people-selector__field__plus')?.click();
      await new Promise((r) => setTimeout(r, 2500));
    }
    document.querySelector('.yith-wcbk-people-selector__close-handler')?.click();
    return links.length;
  });
}
async function cartCount(page) {
  return page.evaluate(() => document.querySelector('.cart-link__count')?.textContent.trim() || '0');
}

(async () => {
  let browser;
  try {
  browser = await puppeteer.launch({ executablePath: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: 'new', args: ['--no-sandbox', '--ignore-certificate-errors'] });
  const page = await browser.newPage();
  await page.setRequestInterception(true);
  page.on('request', (r) => (/google|facebook|doubleclick|clarity|hotjar|tiktok/.test(r.url()) && !r.url().includes('fonts.g') ? r.abort() : r.continue()));
  const errors = [];
  page.on('pageerror', (e) => { if (!/randomUUID/.test(e.message)) errors.push(e.message); });
  page.on('console', (m) => { if (m.type() === 'error' && !/crypto|favicon|ERR_FAILED|net::|randomUUID/.test(m.text())) errors.push('console: ' + m.text()); });

  // ---- 1. Upsell en computadora: agrega antes de abrir el modal ----
  await page.setViewport({ width: 1280, height: 900 });
  const tour = `${BASE}/tours/trekking-cerro-cabras/`;
  await page.goto(tour, { waitUntil: 'networkidle2' });
  const before = await cartCount(page);
  await pickDate(page);
  await page.evaluate(() => document.querySelector('.single_add_to_cart_button').click());
  await page.waitForSelector('[data-upsell-dialog][open]', { timeout: 15000 }).catch(() => null);
  const modalOpen = await page.$('[data-upsell-dialog][open]');
  ok('Upsell: el modal se abre', !!modalOpen);
  ok('Upsell: sigue en la ficha (no navegó)', page.url() === tour, page.url());
  const after = await cartCount(page);
  ok('Upsell: el contador del carrito sube antes de elegir', +after === +before + 1, `${before} → ${after}`);
  const info = await page.evaluate(() => {
    const d = document.querySelector('[data-upsell-dialog]');
    return {
      cards: d.querySelectorAll('.tour-card').length,
      arrows: d.querySelectorAll('.tour-card__go').length,
      explore: d.querySelector('.upsell-dialog__actions a.text-link')?.getAttribute('href'),
      cont: d.querySelector('[data-upsell-continue]')?.getAttribute('href'),
      focus: document.activeElement?.hasAttribute('data-upsell-continue'),
      fits: d.scrollHeight <= d.clientHeight + 1 || getComputedStyle(d).overflowY === 'auto',
    };
  });
  ok('Upsell: tarjetas estándar con flecha naranja (T11)', info.cards === 3 && info.arrows === 3, JSON.stringify(info));
  ok('Upsell: "Seguir explorando" va a /todos/ (T9)', /\/todos\/$/.test(info.explore || ''), info.explore);
  ok('Upsell: foco en "Continuar"', info.focus);
  // Tocar una tarjeta del modal: la reserva ya está en el carrito (T10)
  const cardHref = await page.evaluate(() => document.querySelector('[data-upsell-dialog] .tour-card .card-link').href);
  await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle2' }), page.evaluate(() => document.querySelector('[data-upsell-dialog] .tour-card .card-link').click())]);
  ok('Upsell: la tarjeta lleva al otro tour', page.url() === cardHref, page.url());
  ok('Upsell: la reserva quedó guardada al ir a otro tour (T10)', +(await cartCount(page)) === +after, await cartCount(page));

  // ---- 2. Carrito: la línea existe ----
  await page.goto(`${BASE}/carrito/`, { waitUntil: 'networkidle2' }).catch(() => {});
  if (!/carrito|cart/.test(page.url())) await page.goto(`${BASE}/cart/`, { waitUntil: 'networkidle2' });
  const lines = await page.evaluate(() => [...document.querySelectorAll('.cart-line, .trip-line, [class*="cart-item"]')].length);
  ok('Carrito: tiene la reserva del upsell', lines >= 1, `líneas=${lines}`);

  // ---- 3. Carrito: texto de personas (T13) y "Cambiar fecha o viajeros" en computadora (T14, como lo probó el cliente) ----
  const people = await page.evaluate(() => [...document.querySelectorAll('.trip-line__meta, [class*="meta"]')].map((e) => e.textContent.replace(/\s+/g, ' ').trim()).find((t) => /\d{4} ·/.test(t)) || '');
  ok('Carrito: personas por tipo, sin "personas" ni "1 Adultos" (T13)', /\d+ adultos?/.test(people) && !/personas|1 Adultos/.test(people), people);
  const edit = await page.evaluate(() => [...document.querySelectorAll('a')].find((a) => /reemplazar=/.test(a.href))?.href || '');
  ok('Carrito: enlace de edición con fecha y viajeros', /from=/.test(edit) && /person_type_8642=/.test(edit), edit);
  if (edit) {
    await page.goto(edit, { waitUntil: 'networkidle2' });
    await sleep(2500);
    const countBefore = await cartCount(page);
    const pre = await page.evaluate(() => document.querySelector('[name="person_types[8642]"]')?.value);
    ok('Edición: la ficha abre con los adultos elegidos', pre === new URL(edit).searchParams.get('person_type_8642'), pre);
    // Sumar un adulto
    await page.evaluate(() => { document.querySelector('.yith-wcbk-people-selector__toggle-handler')?.click(); });
    await sleep(400);
    await page.evaluate(() => document.querySelector('#yith-wcbk-booking-persons-type-8642 .yith-wcbk-people-selector__field__plus')?.click());
    await sleep(3000);
    const btn = await page.evaluate(() => { const b = document.querySelector('.single_add_to_cart_button'); return { disabled: b.disabled || b.classList.contains('disabled'), text: b.textContent.trim() }; });
    ok('Edición: "Reservar" habilitado', !btn.disabled, JSON.stringify(btn));
    await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle2', timeout: 20000 }).catch(() => null), page.evaluate(() => document.querySelector('.single_add_to_cart_button').click())]);
    const modal = await page.$('[data-upsell-dialog][open]');
    const countAfter = await cartCount(page);
    ok('Edición: sin modal, reemplaza (no duplica) y vuelve al carrito', !modal && /carrito|cart/.test(page.url()) && countAfter === countBefore, `${countBefore} → ${countAfter} ${page.url()}`);
    const people2 = await page.evaluate(() => [...document.querySelectorAll('[class*="meta"]')].map((e) => e.textContent.replace(/\s+/g, ' ').trim()).find((t) => /\d{4} ·/.test(t)) || '');
    ok('Edición: el carrito muestra el cambio', /\d+ adultos/.test(people2), people2);
  }

  // ---- 3b. Celular: agregar va directo al carrito, sin modal ----
  await page.setViewport({ width: 390, height: 844 });
  await page.goto(tour, { waitUntil: 'networkidle2' });
  await pickDate(page);
  await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle2', timeout: 20000 }).catch(() => null), page.evaluate(() => document.querySelector('.single_add_to_cart_button').click())]);
  ok('Celular: agregar va directo al carrito, sin modal', /carrito|cart/.test(page.url()), page.url());

  // ---- 4. Checkout (T12, T16, T18) ----
  await page.setViewport({ width: 1280, height: 900 });
  const checkoutUrl = await page.evaluate(() => [...document.querySelectorAll('a')].find((a) => /finalizar-compra|checkout/.test(a.href))?.href);
  await page.goto(checkoutUrl, { waitUntil: 'networkidle2' });
  await sleep(2500);
  const co = await page.evaluate(() => ({
    terms: document.querySelector('.woocommerce-terms-and-conditions-checkbox-text')?.textContent.replace(/\s+/g, ' ').trim(),
    back: document.querySelector('.checkout-steps__link')?.getAttribute('href'),
  }));
  ok('Checkout: texto de términos corregido (T18)', co.terms === 'He leído y acepto los términos y condiciones', co.terms);
  ok('Checkout: "Tu experiencia" vuelve al carrito (T12)', /carrito|cart/.test(co.back || ''), co.back);
  await page.evaluate(() => document.querySelector('.woocommerce-terms-and-conditions-link')?.click());
  await sleep(900);
  const exp = await page.evaluate(() => ({ aria: document.querySelector('.woocommerce-terms-and-conditions-link')?.getAttribute('aria-expanded'), shown: getComputedStyle(document.querySelector('.woocommerce-terms-and-conditions') || document.body).display }));
  ok('Checkout: términos se despliegan y anuncian (T16)', exp.aria === 'true' && exp.shown !== 'none', JSON.stringify(exp));

  // ---- Teléfono con prefijo en el checkout (T17) ----
  const phone = await page.evaluate(async () => {
    const vis = document.querySelector('#billing_phone');
    if (!vis) return { error: 'sin #billing_phone' };
    const wrap = vis.closest('.phone-field');
    vis.value = '261 588 6994';
    vis.dispatchEvent(new Event('input', { bubbles: true }));
    const data = new URLSearchParams(window.jQuery ? window.jQuery('form.checkout').serialize() : new FormData(document.querySelector('form.checkout')));
    return { wrapped: !!wrap, label: wrap?.querySelector('.phone-field__code select')?.value, sent: data.get('billing_phone') };
  });
  ok('Checkout: teléfono con selector de país y envío con prefijo (T17)', phone.wrapped && phone.sent === '+54 261 588 6994', JSON.stringify(phone));

  // ---- Limpieza: vaciar el carrito ----
  await page.goto(`${BASE}/carrito/`, { waitUntil: 'networkidle2' });
  for (let i = 0; i < 6; i++) {
    const rm = await page.evaluate(() => document.querySelector('.cart-line__remove, a.remove')?.href);
    if (!rm) break;
    await page.goto(rm, { waitUntil: 'networkidle2' });
  }
  ok('Limpieza: carrito vacío', (await cartCount(page)) === '0', await cartCount(page));
  ok('Sin errores de JS', errors.length === 0, errors.slice(0, 3).join(' | '));
  } catch (e) { results.push('ERROR ' + e.message.split('\n')[0]); }
  console.log(results.join('\n'));
  await browser?.close();
})();
