// Text fits its box in every language (TH-B22), in a real panel (checks.yml, job panel-smoke, with and without
// Simplify): the add-on's English texts are replaced by the longest translation of every key
// (tests/lib/longest-lang.php, once per word and once per whole text), and a real browser opens the theme cards, a
// card's menu, every tab of the editor from top to bottom, Use for… and My theme, at five window widths. No text of
// the add-on may stick out of its box: a tile, a button, a tab, a tag or a cell of a row (tests/lib/text-out.cjs).
// Shortening with "…" is fine. Writes a screenshot of every screen with a finding to --out. The last line says
// "All steps passed" or lists the failures.
// node tests/panel/text-fit.cjs --base http://127.0.0.1:8001 --out result --texts word
const fs = require('fs'), path = require('path');
const { chromium } = require('playwright');
const { textOut } = require('../lib/text-out.cjs');
const arg = (n, d) => { const i = process.argv.indexOf('--' + n); return i > 0 ? process.argv[i + 1] : d; };
const base = arg('base', 'http://127.0.0.1:8001'), out = arg('out', 'result'), texts = arg('texts', 'word');
const EMAIL = arg('email', 'browser-themes@example.com'), PASSWORD = arg('password', 'BrowserThemes123!'); // created by checks.yml
// The effect tiles are as narrow as 110 px between these widths: each width lays the editor out differently.
const WIDTHS = [1440, 1280, 1100, 768, 390];
fs.mkdirSync(out, { recursive: true });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const failures = new Map();
let page, stand, screens = 0;

const settle = async (ms = 600) => { await page.waitForLoadState('networkidle', { timeout: 8000 }).catch(() => {}); await sleep(ms); };
const goto = async (url) => { await page.goto(base + url, { waitUntil: 'domcontentloaded' }); await settle(); };
// The add-on's own texts: its page, and a menu Filament opens for it.
const check = async (screen) => {
  screens++;
  const found = [];
  for (const root of ['form.st', 'form.st-mine', '.fi-dropdown-panel:not([style*="display: none"])']) found.push(...await page.evaluate(textOut, { root }).catch(() => []));
  if (!found.length) return;
  await page.screenshot({ path: path.join(out, `text-fit-${texts}-${stand}-${screen}.png`) }).catch(() => {});
  for (const f of found) {
    const key = `${stand}|${f.box}|${f.text}`;
    if (failures.has(key)) failures.get(key).more++;
    else failures.set(key, { more: 0, line: `${stand} ${screen}: "${f.text}" sticks ${f.px}px ${f.side === 'x' ? 'sideways' : 'up or down'} out of ${f.box} (${f.boxW}px wide${f.hidden ? ', cut off there' : ''})` });
  }
};
// The box that scrolls around the editor (with Simplify: the Admin page's card), one screen further; false at its end.
const scrollOn = () => page.evaluate(() => {
  let el = document.querySelector('form.st');
  while (el && el !== document.documentElement && !(el.scrollHeight > el.clientHeight + 1 && /auto|scroll/.test(getComputedStyle(el).overflowY))) el = el.parentElement;
  el = el || document.scrollingElement;
  const before = el.scrollTop; el.scrollTop += el.clientHeight * 0.8;
  return el.scrollTop > before + 2;
});

async function run() {
  await goto('/admin/simplify-themes'); await check('overview');
  if (await page.locator('.st-detail .st-card-dots').first().click().then(() => true).catch(() => false)) { await sleep(400); await check('card-menu'); await page.keyboard.press('Escape'); }
  if (await page.locator('.st-detail .st-usefor').first().click().then(() => true).catch(() => false)) { await sleep(400); await check('home-use-for'); await page.keyboard.press('Escape'); }
  // New theme: every step of the wizard; the draft it made stays behind as a card with its tag.
  if (await page.locator('.st-new-card').first().click().then(() => true).catch(() => false)) {
    await page.locator('.st-wizard:not([hidden]) .st-wiz-foot').waitFor({ timeout: 10000 }).catch(() => {});
    await settle(300);
    await page.locator('[data-wiz="template"]').click().catch(() => {}); await sleep(300); await check('wizard1');
    for (const step of [2, 3]) { await page.locator('.st-wiz-next').click().catch(() => {}); await sleep(300); await check('wizard' + step); }
    await goto('/admin/simplify-themes'); await check('overview-draft');
  }
  await page.locator('.st-card:not([data-draft]) .st-card-open').first().click();
  await settle(300);
  await page.locator('.st-detail .st-open').click();
  await page.locator('.st-editor:not([hidden])').waitFor({ timeout: 10000 }).catch(() => {});
  await settle(300);
  const tabs = await page.locator('.st-tab').count();
  for (let i = 0; i < tabs; i++) {
    await page.locator('.st-tab').nth(i).click().catch(() => {}); await sleep(500); await check(`tab${i + 1}`);
    for (let part = 2; part < 10 && await scrollOn(); part++) { await sleep(250); await check(`tab${i + 1}-part${part}`); }
  }
  if (await page.locator('.fi-header .fi-dropdown-trigger').first().click().then(() => true).catch(() => false)) { await sleep(400); await check('use-for'); await page.keyboard.press('Escape'); }
  await goto('/my-theme'); await check('my-theme');
}

(async () => {
  const browser = await chromium.launch({ args: ['--no-sandbox'] });
  const context = await browser.newContext({ viewport: { width: WIDTHS[0], height: 900 }, colorScheme: 'dark', deviceScaleFactor: 1 });
  page = await context.newPage();
  try {
    await goto('/login');
    await page.fill('#form\\.login', EMAIL); await page.fill('#form\\.password', PASSWORD);
    await page.locator('button[type=submit]').first().click();
    await page.waitForURL((u) => !u.pathname.includes('/login'), { timeout: 30000 }).catch(() => {});
    if (page.url().includes('/login')) throw new Error('login failed');
    for (const width of WIDTHS) { stand = 'w' + width; await page.setViewportSize({ width, height: width <= 600 ? 844 : 900 }); await run(); }
  } catch (e) { failures.set('stopped', { more: 0, line: `${stand || 'login'}: the round stopped: ${String(e.message).slice(0, 300)}` }); }
  await browser.close();
  console.log(`${screens} screens with the longest ${texts} of every text`);
  if (failures.size) { console.log('FAIL text sticks out of its box:\n  ' + [...failures.values()].map((f) => f.line + (f.more ? ` (and on ${f.more} more screens)` : '')).join('\n  ')); process.exit(1); }
  console.log('All steps passed');
})();
