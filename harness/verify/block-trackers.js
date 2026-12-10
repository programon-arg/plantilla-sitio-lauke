// Bloquea analytics/píxeles en pruebas automatizadas (no ensuciar métricas reales). Uso: await require('./block-trackers.js')(page)
const BLOCK = /(google-analytics|googletagmanager|doubleclick|googleadservices|google\.com\/(ccm|rmkt|pagead)|analytics\.google|facebook\.(com|net)|connect\.facebook|clarity\.ms|hotjar|tiktok|mc\.yandex|bing\.com\/(bat|action))/;
module.exports = async (page) => {
  await page.setRequestInterception(true);
  page.on('request', (r) => (BLOCK.test(r.url()) ? r.abort() : r.continue()));
};
