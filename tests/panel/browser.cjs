// Browser check of the Themes page in a real panel (checks.yml, job panel-smoke on Pelican rc.4): logs in, opens
// admin › Themes (the theme cards and a card's ⋯), makes a theme, goes through Easy, every part of Advanced and Developer
// with the panel itself as the example, makes a change and saves it with Save, and opens the overview and My theme with a
// ready-made theme as the default. On a desktop (1440) and a phone (390), light and dark. Writes a screenshot per
// screen to --out. The last line says "All steps passed" or lists the failures.
// node tests/panel/browser.cjs --base http://127.0.0.1:8001 --out result [--core] [--workflows: only those steps]
const fs = require('fs'), path = require('path');
const { chromium } = require('playwright');
const arg = (n, d) => { const i = process.argv.indexOf('--' + n); return i > 0 ? process.argv[i + 1] : d; };
const base = arg('base', 'http://127.0.0.1:8001'), out = arg('out', 'result');
const core = process.argv.includes('--core');
const EMAIL = 'browser-themes@example.com', PASSWORD = 'BrowserThemes123!'; // created by checks.yml
// The parts of Advanced, per page of the panel. Own CSS is the Developer level.
const PARTS = core ? { overview: ['cards', 'offline', 'place'], server: ['console'], everywhere: ['colours', 'background', 'fonts', 'corners', 'buttons', 'depth'] } : { everywhere: ['colours', 'background', 'fonts'] };
fs.mkdirSync(out, { recursive: true });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const failures = [];
let page, stand;

const say = (step, ok, detail) => {
  console.log(`${ok ? 'PASS' : 'FAIL'} ${stand} ${step}${detail ? ' ' + JSON.stringify(detail) : ''}`);
  if (!ok) failures.push(`${stand} ${step}`);
};
const settle = async (ms = 600) => { await page.waitForLoadState('networkidle', { timeout: 12000 }).catch(() => {}); await sleep(ms); };
// A Save that changed this admin's look reloads the page itself; opening an address in that same moment waits for it.
const goto = async (url) => {
  const open = () => page.goto(base + url, { waitUntil: 'domcontentloaded' });
  await open().catch(async (e) => { if (!/interrupted by another navigation|ERR_ABORTED/.test(e.message)) throw e; await settle(); await open(); });
  await settle();
};
// Save is done: its message is there, also after the page came back in a new look (TH-B34).
const savedNow = async () => { const said = await page.locator('.fi-no-notification:has-text("Saved")').first().waitFor({ timeout: 15000 }).then(() => true).catch(() => false); await settle(300); return said; };
const shot = (name) => page.screenshot({ path: path.join(out, `${stand}-${name}.png`) }).catch(() => {});
const scrolls = () => page.evaluate(() => document.documentElement.scrollHeight - window.innerHeight);
// P-9: under the middle of a button lies the button itself, nothing on top of it.
const onTop = (locator) => locator.evaluate((el) => {
  const r = el.getBoundingClientRect();
  const hit = document.elementFromPoint(r.left + r.width / 2, r.top + r.height / 2);
  return !!hit && (hit === el || el.contains(hit));
}).catch(() => false);

// The box that scrolls around the editor (with Simplify: the Admin page's card), scrolled to its end.
const scrollEditorTo = (top) => page.evaluate((to) => {
  let el = document.querySelector('form.st');
  while (el && el !== document.documentElement && !(el.scrollHeight > el.clientHeight + 1 && /auto|scroll/.test(getComputedStyle(el).overflowY))) el = el.parentElement;
  if (el) el.scrollTop = to === null ? el.scrollHeight : to;
  return el ? el.className : null;
}, top);
const scrollEditorToEnd = () => scrollEditorTo(null);
// What paints right behind a piece of text: the first box around it with a colour or picture of its own.
const behind = (selector) => page.evaluate((sel) => {
  for (let el = document.querySelector(sel); el; el = el.parentElement) {
    const cs = getComputedStyle(el), a = cs.backgroundColor.match(/[\d.]+/g);
    if (cs.backgroundImage !== 'none' || (a && (a.length < 4 || +a[3] > .5))) return { tag: el.tagName, cls: String(el.className).slice(0, 60), bg: cs.backgroundColor, image: cs.backgroundImage !== 'none' };
  }
  return null;
}, selector).catch(() => null);
// The theme everyone sees.
const everyones = () => page.locator('.st-card:has(.st-tag.is-everyone)').first().getAttribute('data-theme-card');
// "All themes" in the title bar (an icon button in Pelican's own look): back to the home screen.
const backHome = async () => {
  if (!await pressHead('All themes', { timeout: 4000 }).then(() => true).catch(() => false)) await page.evaluate(() => window.Livewire.find(document.querySelector('form.st').closest('[wire\\:id]').getAttribute('wire:id')).call('back'));
  await page.locator('.st-overview:not([hidden])').waitFor({ timeout: 10000 }).catch(() => {});
};
// Edit on a card opens the theme (a ready-made one as a copy). It opens in Easy every time; the steps below work in
// Advanced unless they ask for another level.
const openTheme = async (name, level = 'advanced') => {
  name = name || await everyones();
  await page.locator(`.st-card[data-theme-card="${name}"] .st-open`).first().click();
  await page.locator('.st-editor:not([hidden])').waitFor({ timeout: 10000 }).catch(() => {});
  await settle(300);
  if (level) await toLevel(level);
};
const toLevel = async (level) => { await page.locator(`[data-level="${level}"]`).click().catch(() => {}); await sleep(200); };
const editor = async () => { await goto('/admin/simplify-themes'); await openTheme(); };
// A part of Advanced: the page it is on, then its row opened.
const openPart = async (part) => {
  const on = Object.keys(PARTS).find((key) => PARTS[key].includes(part));
  if (core && on !== 'everywhere') await page.locator(`[data-page="${on}"]`).click();
  const head = page.locator(`[data-fold="${part}"] .st-fold-head`);
  if (await head.getAttribute('aria-expanded') !== 'true') await head.click();
  await sleep(300);
};
// Use… › who, ticked or not, then "Use this theme": it holds at once.
const useDialog = async (who) => {
  await page.locator('.fi-modal-window input[type="checkbox"]').first().waitFor({ timeout: 10000 });
  await settle(300);
  for (const [label, on] of Object.entries(who)) await page.locator('.fi-modal-window').getByLabel(label, { exact: true }).setChecked(on);
  await page.locator('.fi-modal-window button[type="submit"]:visible').first().click();
  const said = await savedNow();
  await settle(500);
  return said;
};
const useCard = async (name, who) => { await page.locator(`.st-card[data-theme-card="${name}"] .st-use`).first().click(); return useDialog(who); };
// Simplify's one page style (V73) keeps only the main button in a phone's title bar: the others, and what the page's own
// menu holds, are in the sheet behind one ⋯.
const PAGE_MORE = '.fi-header .ps-page-more:visible', SHEET_ITEM = '.ps-row-sheet-menu .ps-menu-item';
const pressHead = async (word, options = {}) => {
  if (!await page.locator(PAGE_MORE).count() || await headButton(word).isVisible()) return headButton(word).click(options);
  await page.locator(PAGE_MORE).first().click(options);
  await page.locator(`${SHEET_ITEM}:has-text("${word}"):visible`).first().click(options);
};
const headButton = (word) => page.locator(`.fi-header button[title="${word}"], .fi-header button[aria-label="${word}"], .fi-header button:has-text("${word}")`).first();
// On a phone the settings and the panel take turns.
const see = async (panel) => { const b = page.locator(`[data-see="${panel ? 'panel' : 'settings'}"]`); if (await b.isVisible()) { await b.click(); await sleep(400); } };
const inFrame = (fn, arg) => page.locator('.st-live-frame').evaluate((el, [code, value]) => { const doc = el.contentDocument; return doc && doc.body ? new Function('doc', 'value', 'return (' + code + ')(doc, value)')(doc, value) : null; }, [fn.toString(), arg]).catch(() => null);
// The example with Simplify is the panel itself in a frame: loaded, with the open theme on it.
const framed = async (path = '') => { for (let i = 0; i < 40; i++) { if (await inFrame((doc, at) => !!doc.getElementById('simplify-themes-css') && doc.readyState === 'complete' && (!at || (at === '/' ? !doc.location.pathname.includes('/server/') : doc.location.pathname.includes(at))), path)) return true; await sleep(500); } return false; };
// What the example wears: the CSS of the options in the frame, or the drawn example's own style without Simplify.
const worn = async () => { await sleep(900); return core ? await inFrame((doc) => (doc.getElementById('simplify-themes') || {}).textContent || '') || '' : await page.locator('.st-pv').getAttribute('style') || ''; };
const stops = () => page.evaluate(() => [...document.querySelectorAll('.st-gstop')].map((el) => parseFloat(el.style.left)));

async function login() {
  await goto('/login');
  await page.fill('#form\\.login', EMAIL); await page.fill('#form\\.password', PASSWORD);
  await page.click('button[type="submit"]');
  await page.waitForURL((u) => !u.pathname.includes('/login'), { timeout: 30000 }).catch(() => {});
  await settle();
  if (page.url().includes('/login')) throw new Error('login failed');
}

/** Whether a canvas has drawn something: any pixel that is not empty. */
async function drawn(selector) {
  return page.evaluate((sel) => {
    const c = document.querySelector(sel);
    if (!c || !c.width) return false;
    const d = c.getContext('2d').getImageData(0, 0, c.width, c.height).data;
    for (let i = 3; i < d.length; i += 16) if (d[i] > 0) return true;
    return false;
  }, selector).catch(() => false);
}

async function run(browser, viewport, scheme, saves) {
  stand = `${viewport.name}-${scheme}${core ? '' : '-pelican'}`;
  const phone = viewport.name === 'phone390';
  const context = await browser.newContext({ viewport, colorScheme: scheme, deviceScaleFactor: 1 });
  // Filament keeps light or dark in localStorage.
  await context.addInitScript((mode) => { try { localStorage.setItem('theme', mode); } catch (e) {} }, scheme);
  page = await context.newPage();
  page.on('pageerror', (e) => say('page error', false, { message: String(e.message).slice(0, 200) }));
  try {
    await login();
    await goto('/admin/simplify-themes');
    say('the Themes page opens', await page.locator('form.st').count() === 1, { url: page.url() });
    if (core && !phone) say('the page never scrolls (P-7)', await scrolls() <= 1, { overflow: await scrolls() });
    // Home: who sees which theme, the settings that hold for every theme, then the panel's own themes and the ready-made
    // ones, each card light and dark side by side, with who uses it, Use… and Edit.
    await page.waitForSelector('.st-card', { timeout: 10000 }).catch(() => {});
    const overview = await page.evaluate(() => {
      const cards = [...document.querySelectorAll('.st-card')];
      const halves = cards[0] ? [...cards[0].querySelectorAll('.st-card-half')].map((h) => Math.round(h.getBoundingClientRect().width)) : [];
      const built = [...document.querySelectorAll('.st-builtin .st-card')], own = [...document.querySelectorAll('.st-own .st-card')];
      const acts = (list) => [...new Set(list.map((c) => [...c.querySelectorAll('.st-card-acts > button')].map((b) => b.innerText.trim()).join('|')))];
      return { names: cards.map((c) => c.dataset.themeCard), built: built.map((c) => c.dataset.themeCard), own: own.map((c) => c.dataset.themeCard), acts: [acts(own), acts(built)], heads: [...document.querySelectorAll('.st-overview .st-sec h3')].map((h) => h.innerText.trim()), halves,
        everyone: document.querySelectorAll('.st-card .st-tag.is-everyone').length, slots: [...document.querySelectorAll('.st-slot')].map((el) => el.dataset.slot + ': ' + el.querySelector('b').innerText.trim()),
        editor: document.querySelector('.st-editor').getClientRects().length > 0, example: document.querySelector('.st-side').getClientRects().length > 0, frame: document.querySelector('.st-live-frame')?.src || '' };
    });
    say('home has In use now, Your themes and Ready-made themes', overview.heads.join('|') === 'In use now|Your themes|Ready-made themes' && overview.slots.length === 3 && overview.own.length >= 3, overview);
    say('Simplify, the standard look, is the first ready-made card', overview.built[0] === 'Simplify' && overview.built.includes('Slate'), { built: overview.built });
    say('every card has Use… and Edit, a ready-made one Edit a copy', overview.acts[0].join() === 'Use…|Edit' && overview.acts[1].join() === 'Use…|Edit a copy', { acts: overview.acts });
    say('home shows no editor and loads no example', !overview.editor && !overview.example && /^(about:blank)?$/.test(overview.frame), { editor: overview.editor, example: overview.example, frame: overview.frame });
    if (phone && core) {
      // TH-B20: on a phone the cards stand in the middle of the page's box, clear of its scroll bar on the right.
      // The room is the page's own in the one page style, so it is measured from the screen's edges there.
      const room = await page.evaluate(() => { const form = document.documentElement.classList.contains('ps-page') ? { left: 0, right: document.documentElement.clientWidth } : document.querySelector('form.st').getBoundingClientRect(), card = document.querySelector('.st-card').getBoundingClientRect(); return { left: Math.round(card.left - form.left), right: Math.round(form.right - card.right) }; });
      say('on a phone the theme cards are centred, with room for the scroll bar', Math.abs(room.left - room.right) <= 2 && room.right >= 12, room);
    }
    say('home shows every theme as a card', overview.names.length >= 6, overview);
    say('a card shows the theme in light and dark', overview.halves.length === 2 && overview.halves.every((w) => w > 40), overview);
    say('the cards say who uses them', overview.everyone === 1, overview);
    await shot('overview-themes');
    // ⋯ on a card: its words, on top of everything (z-index), and Delete held back while the theme is in use.
    const used = page.locator('.st-card:has(.st-tag.is-everyone)').first();
    await used.locator('.st-card-dots').click();
    const menu = used.locator('.st-menu');
    await menu.waitFor({ state: 'visible', timeout: 3000 }).catch(() => {});
    const items = await menu.locator('button').allInnerTexts().catch(() => []);
    await sleep(300);
    say('a card\'s ⋯ menu opens on top', await menu.isVisible() && await onTop(menu.locator('button').first()), { items });
    say('a theme in use cannot be deleted', await menu.locator('button:disabled:has-text("Delete")').count() === 1, { items });
    await shot('overview-card-menu');
    await page.keyboard.press('Escape');
    await page.mouse.click(5, 5);
    await sleep(200);
    // New theme: a name and what to start from, then straight into the editor. Nobody sees it until Use….
    if (saves) {
      const newName = `New ${stand}`.slice(0, 40);
      await page.locator('.st-new-card').click();
      await page.locator('.fi-modal-window .st-from-tile').first().waitFor({ timeout: 10000 }).catch(() => {});
      await settle(300);
      await shot('new-theme');
      await page.locator('.fi-modal-window input[type="text"]').fill(newName);
      await page.locator('.st-from-tile:has-text("Slate")').click();
      await page.locator('.fi-modal-window button[type="submit"]:visible').first().click();
      await page.locator('.st-editor:not([hidden])').waitFor({ timeout: 10000 }).catch(() => {});
      await settle(400);
      const made = await page.evaluate(() => ({ name: document.querySelector('#st-name')?.value, who: document.querySelector('.st-doc-who')?.innerText.trim(), cards: Alpine.$data(document.querySelector('form.st')).data.theme.cards, says: document.querySelector('.st-beyond')?.innerText || '' }));
      say('New theme opens in the editor under its name, from its start, and says nobody sees it', made.name === newName && made.cards === 'picture' && made.who === 'Nobody sees this theme yet.', made);
      say('Easy names what the theme has from the other levels', !core || /Server cards/.test(made.says), made);
      await shot('editor-new');
      await backHome();
      await page.locator(`.st-own .st-card[data-theme-card="${newName}"]`).first().waitFor({ timeout: 10000 }).catch(() => {});
      say('the new theme is one of Your themes', await page.locator(`.st-own .st-card[data-theme-card="${newName}"]`).count() === 1);
    }
    await openTheme(undefined, null);
    // Easy · Advanced · Developer: each says what is in it, and Easy is where a theme opens.
    const easy = await page.evaluate(() => { const seen = (el) => !!el && el.getClientRects().length > 0; return { level: document.querySelector('.st-levels [aria-pressed="true"]')?.dataset.level, page: seen(document.querySelector('.st-easy')), other: seen(document.querySelector('.st-advanced')), keep: document.querySelector('.st-level-keep').innerText.trim(),
      colours: document.querySelectorAll('.st-dot').length, steps: [...document.querySelectorAll('.st-easy h3')].map((h) => h.textContent.trim()), help: [...document.querySelectorAll('.st-levels button')].map((b) => b.querySelector('small').textContent.trim()) }; });
    say('a theme opens in Easy: colour, font, background' + (core ? ' and sizes' : ''), easy.level === 'easy' && easy.page && !easy.other && easy.colours === 9 && easy.steps.length === (core ? 4 : 3), easy);
    say('the levels say what is in them, and that switching keeps everything', easy.keep.includes('Switching keeps everything you set.') && easy.help.every((h) => h.length > 5) && (!phone || easy.keep.startsWith(easy.help[0])), easy);
    await shot('editor-easy');
    await toLevel('advanced');
    const named = await page.evaluate(() => document.querySelector('#st-name').getBoundingClientRect().bottom <= document.querySelector('.st-levels').getBoundingClientRect().top + 1);
    say('the name is above the levels', named);
    // On a phone the settings and the panel take turns, with one switch.
    if (phone) say('on a phone the settings come first, the panel after "See the panel"', await page.locator('.st-see').isVisible() && !(await page.locator('.st-live, .st-pv').first().isVisible()));
    // Advanced: the page switch says which page you see and change; every part is a row that says what it is set to.
    for (const [where, list] of Object.entries(PARTS)) {
      if (core && where !== 'everywhere') {
        await page.locator(`[data-page="${where}"]`).click();
        await sleep(300);
        const rows = await page.evaluate(() => [...document.querySelectorAll('.st-group-box')].filter((el) => el.getClientRects().length > 0).map((el) => el.dataset.group));
        say(`the page switch lists what only ${where} has, then what every page has`, rows.join() === `${where},everywhere`, { rows });
      }
      for (const part of list) {
        const head = page.locator(`[data-fold="${part}"] .st-fold-head`);
        await head.evaluate((el) => el.scrollIntoView({ block: 'center' }));
        say(`${part} is clickable and says what it is set to`, await onTop(head) && (part === 'colours' || (await head.locator('small').innerText()).trim() !== ''));
        await openPart(part);
        say(`${part} opens, and only that one`, await page.locator('.st-fold.is-open').count() === 1 && await page.locator(`[data-fold="${part}"] .st-fold-body`).isVisible());
        if (part === 'background') {
          // A background and its own settings first, the effect that lies over any of them last.
          const order = await page.evaluate(() => [...document.querySelectorAll('[data-fold="background"] h3')].filter((el) => el.offsetParent !== null).map((h) => h.innerText.trim()));
          say('Background ends with the effect, after the pictures', order.indexOf('Your pictures') > -1 && order.indexOf('Effect') === order.length - 1, { order });
        }
        if (part === 'offline') {
          // Jeroen 14-12: Standard (as it was) first and chosen, then Red and Own colour.
          const label = page.locator('.st-field', { hasText: 'Offline label' }).locator('button');
          say('the Offline label is Standard, or red or an own colour', await label.count() === 3 && (await label.first().textContent()).trim() === 'Standard');
        }
        if (part === 'place' && saves) {
          // Card layout: an own layout shows a sample card; a part is dragged with guide lines, hidden with its eye, and
          // kept from a side in half percents. Save (further on) puts it on the panel where the core has the part classes.
          await page.locator('.st-cl-mode-own').click();
          await page.locator('[data-cl-start="neon"]').click();
          await sleep(200);
          say('Own layout shows the sample card, Neon offline its large label', await page.locator('.st-cl-card').isVisible() && await page.locator('.st-cl-status.is-neon').isVisible());
          await page.locator('[data-cl-eye="dot"]').click();
          say('the eye hides a part', !(await page.locator('.st-cl-p[data-part="dot"]').isVisible()));
          await page.locator('[data-cl-eye="dot"]').click();
          // The clicks above scrolled the editor: bring the sample card back under the pointer first.
          await page.locator('.st-cl-card').evaluate((el) => el.scrollIntoView({ block: 'center' }));
          await sleep(200);
          const card = await page.locator('.st-cl-card').boundingBox(), title = await page.locator('.st-cl-p[data-part="title"]').boundingBox();
          await page.mouse.move(title.x + title.width / 2, title.y + title.height / 2);
          await page.mouse.down();
          await page.mouse.move(card.x + card.width / 2 + 3, card.y + card.height * .3, { steps: 6 });
          const guides = await page.locator('.st-cl-guide').count();
          await page.mouse.up();
          const place = await page.locator('.st-cl-p[data-part="title"]').getAttribute('style') || '';
          say('a dragged part catches the middle line and is kept in half percents', guides >= 1 && /left:\s*50%/.test(place) && await page.locator('.st-cl-guide').count() === 0, { guides, place });
        }
        await shot(`editor-${part}`);
      }
    }
    await scrollEditorTo(0);
    if (core) {
      // A click on a part of the panel opens the settings of that part, and does nothing else there.
      await page.locator('[data-page="overview"]').click();
      await see(true);
      say('the example is the panel itself', await framed('/'));
      const at = await inFrame((doc) => doc.location.pathname);
      const point = await inFrame((doc) => { const el = doc.querySelector('h1, h2, h3, .ps-heading'), b = [...doc.querySelectorAll('button, .ps-btn')].find((e) => { const r = e.getBoundingClientRect(); return r.width > 20 && r.top >= 0 && r.bottom < doc.defaultView.innerHeight && e.contains(doc.elementFromPoint(r.left + r.width / 2, r.top + r.height / 2)); }); b?.setAttribute('data-st-pick', '1'); return { button: !!b, heading: !!el }; });
      await page.frameLocator('.st-live-frame').locator('[data-st-pick]').first().click({ timeout: 8000 }).catch(() => {});
      await sleep(500);
      const after = await inFrame((doc) => doc.location.pathname);
      const hit = await page.evaluate(() => ({ open: document.querySelector('.st-fold.is-open')?.dataset.fold, seen: document.querySelector('.st-fold.is-open')?.getClientRects().length > 0 }));
      say('a click on a button in the example opens Buttons, and nothing happens in the panel', hit.open === 'buttons' && hit.seen && after === at, { point, hit, at, after });
      // Light and dark: the example's own switch, the panel around it stays as it is.
      const other = scheme === 'dark' ? 'light' : 'dark';
      await see(true);
      await page.locator(`.st-mode [data-mode="${other}"]`).click();
      await sleep(400);
      say('the example shows the other mode, the panel stays', await inFrame((doc) => doc.documentElement.classList.contains('dark')) === (other === 'dark') && await page.evaluate(() => document.documentElement.classList.contains('dark')) === (scheme === 'dark') && await page.evaluate(() => localStorage.getItem('theme')) === scheme);
      await shot('editor-example-' + other);
      await page.locator(`.st-mode [data-mode="${scheme}"]`).click();
      await page.locator('[data-page="server"]').click();
      // A panel without servers (checks.yml) has no server page to show: the example says so instead.
      if (await page.evaluate(() => !!Alpine.$data(document.querySelector('form.st')).liveUrls.server)) {
        say('the page switch changes the example with it', await framed('/server/'), { at: await inFrame((doc) => doc.location.pathname) });
      } else {
        await sleep(400);
        const empty = await page.evaluate(() => ({ frame: document.querySelector('.st-live-frame').getClientRects().length, says: document.querySelector('.st-live-box .st-empty')?.innerText || '' }));
        say('without a server the example says how to get its page', empty.frame === 0 && /Add a server/.test(empty.says), empty);
      }
      await shot('editor-example-server');
      await page.locator('[data-page="overview"]').click();
      await see(false);
    }
    // Developer: the theme's own CSS (Jeroen 14-12), with and without Simplify, and the CSS the options make, read only.
    await toLevel('developer');
    const field = page.locator('textarea.st-css');
    say('Developer has a code field you can type in', (await field.isVisible()) && (await field.isEditable()));
    // Jeroen 14-12: Developer shows what you type at once, in the panel itself, and keeps nothing until Save.
    // Pelican forbids every frame; Simplify allows the panel's own, so the example comes with Simplify.
    if (core) {
      const typed = await field.inputValue();
      const there = await (see(true).then(() => framed()));
      await see(false);
      await field.fill(typed + '\nbody { outline-color: rgb(1, 2, 3); }');
      await sleep(300);
      await see(true);
      const live = await inFrame((doc) => ({ colour: getComputedStyle(doc.body).outlineColor, options: (doc.getElementById('simplify-themes') || {}).textContent.length > 0, page: doc.location.pathname }));
      say('Developer shows the CSS you type at once in the panel itself', there && !!live && live.colour === 'rgb(1, 2, 3)' && live.options, { there, live });
      await shot('editor-developer-live');
      if (core) {
        // a click on a part of the panel gives its name and starts a rule for it.
        const names = await page.evaluate(() => Alpine.$data(document.querySelector('form.st')).hooks.blocks.flatMap((b) => [b.class, ...b.parts.map((p) => p.class)]).map((c) => c.replace(/^\./, '')));
        const target = await inFrame((doc, list) => {
          // A part that is in sight and on top in the frame, so the pointer really lands on it.
          const view = doc.defaultView;
          for (const name of list) for (const el of doc.querySelectorAll('.' + name)) {
            const box = el.getBoundingClientRect(), x = box.left + box.width / 2, y = box.top + box.height / 2;
            if (!box.width || !box.height || x < 0 || y < 0 || x > view.innerWidth || y > view.innerHeight) continue;
            const hit = doc.elementFromPoint(x, y);
            if (hit && (hit === el || el.contains(hit))) { el.setAttribute('data-st-pick', '1'); return name; }
          }
          return null;
        }, names);
        const beforePick = await field.inputValue();
        const clicked = target ? await page.frameLocator('.st-live-frame').locator('[data-st-pick]').first().click({ timeout: 8000 }).then(() => true).catch((error) => String(error.message).slice(0, 160)) : false;
        await sleep(300);
        const afterPick = await field.inputValue();
        say('a click in the example gives the name of that part', !!target && afterPick.length > beforePick.length && /\.[a-z][a-z0-9-]* \{\n {2}\n\}\n$/.test(afterPick), { target, clicked, added: afterPick.slice(beforePick.length) });
      }
      await see(false);
      await field.fill(typed);
      const wide = await page.evaluate(() => Math.round(document.querySelector('textarea.st-css').getBoundingClientRect().width / innerWidth * 100));
      say('with the live example the CSS field keeps its room', phone ? wide >= 80 : wide >= 25, { wide });
    } else say('without Simplify Developer says the live example needs it', await page.locator('.st-live-needs').isVisible() && await page.locator('.st-live-frame').count() === 0);
    await page.locator('.st-made-show').click();
    const made = await page.locator('.st-made-css').waitFor({ state: 'visible', timeout: 10000 }).then(() => page.locator('.st-made-css').textContent()).catch(() => '');
    say('Developer shows the CSS the options make', made.includes('--') && made.includes('{'), { made: made.slice(0, 120) });
    if (core) {
      // The names Simplify keeps stable (its add-on API 17), per page; a click writes a rule for that name.
      const before = await field.inputValue();
      await page.locator('.st-hooks-find').fill('part-status');
      await sleep(200);
      const row = page.locator('.st-hook[data-hook="ps-server-card"] .st-hook-row');
      const rows = await row.count();
      // In the middle of the screen, clear of the bar with Save at its foot.
      if (rows) { await row.first().evaluate((el) => el.scrollIntoView({ block: 'center' })); await row.first().click(); }
      say('Developer lists Simplify\'s names per page, and a click writes a rule for one', rows === 1 && (await field.inputValue()).includes('.ps-card-part-status {'), { rows });
      await field.fill(before);
      await page.locator('.st-hooks-find').fill('');
    }
    await shot('editor-developer');
    await toLevel('advanced');
    if (phone) {
      // TH-B19: the example has a height of its own, not a share of a box without one (0px in Safari).
      await see(true);
      const box = await page.evaluate(() => { const el = document.querySelector('.st-live-box, .st-pv'), r = el.getBoundingClientRect(); return { height: Math.round(r.height), settings: document.querySelector('.st-edit').getClientRects().length > 0 }; });
      say('"See the panel" shows the example in place of the settings', box.height >= 280 && !box.settings, box);
      await shot('editor-preview');
      await see(false);
    }
    const save = page.getByRole('button', { name: 'Save', exact: true }).first();
    say('Save is in the title bar and clickable', await save.count() === 1 && await onTop(save));
    if (saves) {
      // Nothing saves by itself (V57): a change shows "Changes made", Save keeps it, a reload shows it.
      const name = `Harbour ${Date.now() % 10000}`;
      await page.fill('#st-name', name);
      await sleep(400);
      say('a change shows "Changes made"', await page.locator(':text("Changes made"):visible').first().waitFor({ timeout: 5000 }).then(() => true).catch(() => false));
      const reach = await page.locator('.st-will-see').innerText().catch(() => '');
      say('before Save the page says who will see it', /^After Save, seen by: .*Everyone/.test(reach), { reach });
      await shot('editor-changed');
      await save.click();
      await savedNow();
      await editor();
      say('Save keeps the change', (await page.inputValue('#st-name').catch(() => '')) === name);
      if (core) {
        // Corners per part: a part follows Corners until its chain is opened; then it has its own value, in the
        // preview at once and on the panel after Save. Closing the chain links it again.
        await openPart('corners');
        const chain = page.locator('.st-part[data-part="btn"] .st-chain');
        say('every part starts linked to Corners', await page.locator('.st-chain[aria-pressed="true"]').count() === 5 && await onTop(chain));
        await chain.click();
        await page.locator('.st-part[data-part="btn"] input[type="range"]').fill('23');
        await openPart('buttons');
        await page.locator('[x-on\\:click="data.theme.btn_style = \'outline\'"]').click();
        const pv = await worn();
        say('the example shows an unlinked part\'s own corners and the button style at once', pv.includes('--ps-radius-btn:999px') && pv.includes('.ps-btn.is-primary{background:transparent'), { has: pv.includes('--ps-radius-btn') });
        say('the other parts keep following Corners', await page.locator('.st-chain[aria-pressed="true"]').count() === 4);
        await shot('editor-buttons-outline');
        await save.click();
        await savedNow();
        await editor();
        const panel = await page.evaluate(() => document.getElementById('simplify-themes')?.textContent || '');
        say('Save puts an own card layout on the panel, where Simplify has a class for every part', !panel.includes('ps-card-part-') || panel.includes('.ps-card-part-status.ps-card-part-status'), { has: panel.includes('ps-card-part-') });
        say('Save puts the part\'s corners and the button style on the panel', panel.includes('--ps-radius-btn:999px') && panel.includes('.ps-btn.is-primary{background:transparent'), { has: panel.includes('--ps-radius-btn') });
        // A button of the core itself: by the core's token where it has one (add-on API 13), by the add-on's own rule on an older core.
        const real = await page.evaluate(() => { const b = document.querySelector('.ps-btn:not(.is-sm)'); return b ? getComputedStyle(b).borderTopLeftRadius : null; });
        say('a button of the core gets the part\'s corners', real === null || parseFloat(real) >= 100, { real });
        await openPart('corners');
        await chain.click();
        await openPart('buttons');
        await page.locator('[x-on\\:click="data.theme.btn_style = \'solid\'"]').click();
        await sleep(200);
        say('closing the chain links the part again', await page.locator('.st-chain[aria-pressed="true"]').count() === 5);
        await save.click();
        await savedNow();
        await editor();
        say('a linked part writes nothing on the panel', !(await page.evaluate(() => document.getElementById('simplify-themes')?.textContent || '')).includes('--ps-radius-btn'));
      }
      // The moving background: picking an effect moves the live preview, counts as a change and reaches the panel after Save.
      await openPart('background');
      // The gradient editor: a click on the bar adds a colour, Repeat makes stripes, the preview and the panel follow.
      await page.locator('[data-bg="gradient"]').click();
      await sleep(300);
      const before = await page.locator('.st-gstop').count();
      const bar = await page.locator('.st-gbar').evaluate((el) => el.scrollIntoView({ block: 'center' })).then(() => page.locator('.st-gbar').boundingBox());
      if (bar) await page.mouse.click(bar.x + bar.width * .3, bar.y + bar.height / 2);
      await sleep(300);
      say('a click on the gradient bar adds a colour', await page.locator('.st-gstop').count() === before + 1, { before, after: await page.locator('.st-gstop').count() });
      // Light and dark each keep their own background: plain in the other mode leaves this one's gradient.
      const here = await page.locator('[data-bgmode][aria-pressed="true"]').getAttribute('data-bgmode');
      const there = here === 'dark' ? 'light' : 'dark';
      await page.locator(`[data-bgmode="${there}"]`).click();
      await page.locator('[data-bg="plain"]').click();
      await page.locator(`[data-bgmode="${here}"]`).click();
      await sleep(200);
      say('light and dark keep their own background', (await page.locator('[data-bg="gradient"]').getAttribute('aria-pressed')) === 'true');
      await page.locator(`[data-bgmode="${there}"]`).click();
      await page.locator('[data-bg="gradient"]').click();
      await page.locator(`[data-bgmode="${here}"]`).click();
      await sleep(200);
      // TH-B9: Repeat on and off again before anything else changed puts the colours back where they were.
      const placed = await stops();
      await page.locator('.st-repeat').click();
      await sleep(200);
      await page.locator('.st-repeat').click();
      await sleep(200);
      say('Repeat off puts the colours back', JSON.stringify(await stops()) === JSON.stringify(placed), { before: placed, after: await stops() });
      await page.locator('.st-repeat').click();
      await sleep(300);
      say('a repeating gradient reaches the example', (await worn()).includes('repeating-'));
      await shot('editor-gradient');
      await page.locator('.st-fxs .st-choice').nth(1).click();
      await sleep(800);
      say('an effect moves in the example', core ? !!(await inFrame((doc) => { const c = doc.getElementById('simplify-themes-fx'); if (!c || !c.width) return false; const d = c.getContext('2d').getImageData(0, 0, c.width, c.height).data; for (let i = 3; i < d.length; i += 16) if (d[i] > 0) return true; return false; })) : await drawn('.st-pv-fx'));
      say('an effect counts as a change', await page.locator(':text("Changes made"):visible').first().waitFor({ timeout: 5000 }).then(() => true).catch(() => false));
      await shot('editor-effect');
      await save.click();
      await savedNow();
      // TH-B13: uploading a picture keeps the editor where it was: same tab, and the change still to be saved.
      await settle();
      await page.evaluate(() => { window.stBefore = document.querySelector('form.st'); });
      const png = await page.screenshot({ clip: { x: 0, y: 0, width: 96, height: 64 } });
      await page.locator('.st-upload-image, [wire\\:click*="uploadImage"]').first().click();
      // FilePond builds its own file field once the modal is open; a file set before that is lost ("file is required").
      const field = page.locator('.fi-modal input.filepond--browser');
      await field.waitFor({ state: 'attached', timeout: 10000 }).catch(() => {});
      await sleep(300);
      await field.setInputFiles({ name: 'harbour.png', mimeType: 'image/png', buffer: png }).catch(() => {});
      // The first upload of a run takes 10 to 20 seconds on the CI's one PHP process; 20 was too tight.
      const uploaded = await page.locator('.fi-modal .filepond--item[data-filepond-item-state="processing-complete"]').waitFor({ timeout: 45000 }).then(() => true).catch(() => false);
      say('a picture reaches the upload field', uploaded, uploaded ? undefined : await page.evaluate(() => ({ modals: document.querySelectorAll('.fi-modal').length, fields: document.querySelectorAll('.fi-modal input.filepond--browser').length, items: [...document.querySelectorAll('.filepond--item')].map((el) => el.getAttribute('data-filepond-item-state')), status: [...document.querySelectorAll('.filepond--file-status-main')].map((el) => el.textContent.trim()) })));
      await page.locator('.fi-modal-footer-actions button[type="submit"]:visible, .fi-modal-footer-actions button:visible').first().click().catch(() => {});
      await field.waitFor({ state: 'detached', timeout: 10000 }).catch(() => {});
      await settle(1000);
      // Whatever happened, the modal does not stay over the page for the steps after this one.
      if (await field.count()) { await page.keyboard.press('Escape'); await sleep(400); }
      const after = await page.evaluate(() => ({ sameForm: window.stBefore === document.querySelector('form.st'), pictures: document.querySelectorAll('.st-file .st-thumb').length, coreDirty: window.SimplifyUnsaved?.dirty?.() }));
      say('a picture upload stays on Background', await page.locator('[data-fold="background"].is-open').count() === 1, after);
      say('a picture upload counts as a change', await page.locator(':text("Changes made"):visible').first().waitFor({ timeout: 5000 }).then(() => true).catch(() => false), after);
      // TH-B15: and it becomes the background of the mode being changed, here the panel's own mode.
      say('the uploaded picture is the background of the mode being changed', (await page.locator('[data-bg="image"]').getAttribute('aria-pressed')) === 'true', after);
      await shot('editor-picture');
    }
    // TH-B8: the ⋯ menu in the title bar says what each item does, not only an icon.
    const folded = await page.locator(PAGE_MORE).count() > 0;
    const more = folded ? page.locator(PAGE_MORE).first() : page.locator('.fi-header .fi-dropdown-trigger').last();
    const item = folded ? SHEET_ITEM : '.fi-dropdown-panel .fi-dropdown-list-item';
    if (await more.count()) {
      // After Save, Livewire draws the page again; open the menu once that has settled.
      await settle();
      await more.click();
      await page.locator(`${item}:visible`).first().waitFor({ state: 'visible', timeout: 3000 }).catch(() => {});
      const words = await page.evaluate((sel) => [...document.querySelectorAll(sel)].filter((el) => el.getClientRects().length > 0).map((el) => el.innerText.trim()), item);
      say('the ⋯ menu shows its words', words.length > 2 && words.every((w) => w.length > 1), { words, items: await page.locator(item).count() });
      // TH-B18: and each in full, none cut off with "…".
      const cut = await page.evaluate((sel) => [...document.querySelectorAll(sel)].filter((el) => el.getClientRects().length > 0)
        .flatMap((el) => [...el.querySelectorAll('*')].filter((c) => c.scrollWidth > c.clientWidth + 1 && getComputedStyle(c).textOverflow === 'ellipsis').map((c) => c.innerText.trim())), item);
      say('the ⋯ menu shows every item in full', cut.length === 0, { cut });
      await shot('editor-more');
      await page.keyboard.press('Escape');
      await sleep(200);
    } else say('the ⋯ menu shows its words', false, { error: 'no ⋯ menu' });
    if (core && !phone) {
      // With the saved gradient behind the panel (the default theme), the editor stays readable and in reach.
      await editor();
      await openPart('background');
      // TH-B6: the editor's text sits on the page's card, not straight on the gradient or picture.
      const under = await behind('[data-fold="background"] .st-sec h3');
      say('the editor sits on a card over a gradient', !!under && !['HTML', 'BODY'].includes(under.tag) && !under.image, { under });
      // TH-B7: the title bar over the card is the card's own colour, not a block of the page's plain background.
      const band = await behind('.fi-main .fi-header .fi-header-actions-ctn');
      say('the title bar has the card\'s colour', !!under && !!band && band.bg === under.bg, { band, card: under && under.bg });
      // TH-B14: the editor keeps the same inset from the card's edge as every other page, not 1px.
      const inset = await page.evaluate(() => { const card = document.querySelector('.fi-main-ctn'), h = [...document.querySelectorAll('.st-group-box h3')].find((el) => el.offsetParent !== null); return card && h ? Math.round(h.getBoundingClientRect().left - card.getBoundingClientRect().left) : -1; });
      say('the editor keeps an inset from the card\'s edge', inset >= 12, { inset });
      // TH-B6: scrolled to the end, the example and its page switch are still in sight under the title bar.
      await scrollEditorToEnd();
      await sleep(300);
      say('the example stays in sight when the editor scrolls', await onTop(page.locator('.st-side-head').first()));
      await shot('editor-scrolled');
      // TH-B17: a menu click keeps the moving background running: the same canvas, not a new one that starts over.
      await goto('/admin/simplify-themes');
      await page.evaluate(() => { window.fxBefore = document.getElementById('simplify-themes-fx'); });
      const link = page.locator('a[wire\\:navigate]:visible:not([href*="simplify-themes"])').first();
      const href = await link.getAttribute('href').catch(() => null);
      await link.click().catch(() => {});
      await settle(1000);
      const kept = await page.evaluate(() => ({ had: !!window.fxBefore, same: !!window.fxBefore && window.fxBefore === document.getElementById('simplify-themes-fx'), url: location.pathname }));
      say('a menu click keeps the moving background running', kept.had && kept.same && !kept.url.includes('simplify-themes'), { ...kept, href });
      // TH-S1: with Status page on, the public status page wears the default theme, light or dark as the device prefers.
      await goto('/admin/simplify-themes');
      const toggle = page.locator('input[x-model="data.status"]');
      if (await toggle.count() === 1) {
        if (!(await toggle.isChecked())) {
          await toggle.locator('xpath=..').click();
          await page.getByRole('button', { name: 'Save', exact: true }).first().click();
          await savedNow();
        }
        await goto('/status');
        await page.locator('#simplify-servers').waitFor({ timeout: 8000 }).catch(() => {});
        await sleep(1200);
        const sp = await page.evaluate(() => ({
          style: !!document.querySelector('style#simplify-themes'),
          card: getComputedStyle(document.documentElement).getPropertyValue('--simplify-embed-card').trim(),
          gradient: getComputedStyle(document.documentElement).backgroundImage.includes('gradient'),
          h1: getComputedStyle(document.querySelector('h1') || document.body).color,
        }));
        say('the status page wears the default theme', sp.style && sp.card !== '' && sp.gradient, sp);
        say('the effect moves behind the status page', await drawn('#simplify-themes-fx'));
        await shot('status-page');
      } else say('the Status page switch shows with the status page hook', false, { error: 'no switch' });
    }
    if (core && phone) {
      // The admin menu's group headings, its health bar and the bottom bar wear the theme's heading font.
      await goto('/admin/simplify-themes');
      await page.locator('.ps-tabbar .ps-tab.is-active').click().catch(() => {});
      await sleep(700);
      const fonts = await page.evaluate(() => {
        const f = (sel) => { const el = document.querySelector(sel); return el ? getComputedStyle(el).fontFamily : null; };
        return { heading: f('h1'), group: f('.ps-host-group-head'), health: f('.ps-host-health-bar'), tabbar: f('.ps-tabbar .ps-tab') };
      });
      say('menu groups, health bar and bottom bar wear the heading font', !!fonts.heading && fonts.group === fonts.heading && fonts.tabbar === fonts.heading && (fonts.health === null || fonts.health === fonts.heading), fonts);
      await shot('admin-menu');
    }
    if (core) {
      // TH-B29: over the default theme's gradient the Admin menu is a card like the page beside it on a computer:
      // the same fill, the same top and height, and the breadcrumb's icon inside the page's card, not on its edge.
      await goto('/admin');
      await sleep(900);
      const menu = await page.evaluate(() => {
        const box = (sel) => { const el = document.querySelector(sel); if (!el) return null; const r = el.getBoundingClientRect(), s = getComputedStyle(el); return { x: Math.round(r.x), y: Math.round(r.y), h: Math.round(r.height), fill: s.backgroundColor, edge: s.borderTopWidth, shadow: s.textShadow }; };
        return { side: box('.ps-admin-side > .ps-host-side'), card: box('.fi-layout > .fi-main-ctn'), icon: box('.ps-admin-crumb svg') };
      });
      if (phone) say('on a phone the Admin menu is not a card beside the page', !menu.side || menu.side.edge !== '1px' || menu.side.y !== menu.card?.y, menu);
      else {
        say('the Admin menu is a card like the page beside it', !!menu.side && !!menu.card && menu.side.fill === menu.card.fill && menu.side.fill !== 'rgba(0, 0, 0, 0)' && menu.side.edge === '1px' && menu.side.y === menu.card.y && menu.side.h === menu.card.h && menu.side.shadow === 'none', menu);
        say('the breadcrumb\'s icon sits inside the page\'s card', !!menu.icon && !!menu.card && menu.icon.x >= menu.card.x + 12, menu);
        await shot('admin-menu-card');
      }
    }
    // The ready-made default (checks.yml) on the pages everyone sees.
    await goto('/');
    say('the overview opens with the default theme', await page.locator('style#simplify-themes').count() === 1);
    await sleep(800);
    say('the effect moves behind the overview', await drawn('#simplify-themes-fx'));
    // TH-B11: Filament's greys (helper text, table rows, menus) stay greys in the theme's tint, not an accent blue.
    const grey = await page.evaluate(() => getComputedStyle(document.documentElement).getPropertyValue('--gray-400').trim());
    const chroma = parseFloat((grey.match(/^oklch\(\s*[\d.]+%?\s+([\d.]+)/) || [])[1]);
    say('the panel\'s greys stay grey', !(chroma > .085), { grey });
    // TH-B27: a piece of Simplify without a dark class of its own (the console's title row) follows the page, so its
    // text is never the light theme's dark ink on a dark card.
    const piece = await page.evaluate(() => {
      const el = Object.assign(document.createElement('div'), { className: 'ps-ui' });
      document.body.append(el);
      const ink = (node) => getComputedStyle(node).getPropertyValue('--ps-ink').trim();
      const out = { page: ink(document.documentElement), piece: ink(el) };
      el.remove();
      return out;
    });
    say('a piece without its own dark class takes the page\'s colours', piece.piece === piece.page, piece);
    // TH-B28: a page without the dashboard (the Create server popup is one) gets the theme's accent with text that
    // reads on it. Measured on a page of that kind made here: the same document, without the dashboard in it.
    const popup = await page.evaluate(async () => {
      const frame = Object.assign(document.createElement('iframe'), { style: 'position:fixed;width:10px;height:10px;opacity:0' });
      document.body.append(frame);
      const doc = frame.contentDocument, sheet = document.getElementById('simplify-themes');
      doc.documentElement.className = document.documentElement.className;
      doc.head.append(Object.assign(doc.createElement('style'), { textContent: sheet ? sheet.textContent : '' }));
      const s = frame.contentWindow.getComputedStyle(doc.documentElement), out = { accent: s.getPropertyValue('--ps-accent').trim(), on: s.getPropertyValue('--ps-on-accent').trim() };
      frame.remove();
      const lum = (hex) => { const [r, g, b] = [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255).map((v) => (v <= .03928 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4)); return .2126 * r + .7152 * g + .0722 * b; };
      if (/^#[0-9a-f]{6}$/i.test(out.accent) && /^#[0-9a-f]{6}$/i.test(out.on)) { const [a, b] = [lum(out.accent), lum(out.on)].sort((x, y) => y - x); out.contrast = Math.round((a + .05) / (b + .05) * 10) / 10; }
      return out;
    });
    // The better of dark and white text is never under 4.3:1, whatever the accent; white on Forest's green was 1.9:1.
    say('a page without the dashboard gets the accent with text that reads on it', popup.contrast >= 4.3, popup);
    say('the panel wears the saved gradient', await page.evaluate(() => getComputedStyle(document.documentElement).backgroundImage.includes('gradient')));
    // Behind everything: the middle of the page is never the effect's canvas, so every click still lands.
    say('the effect never covers what people click', await page.evaluate(() => document.elementFromPoint(innerWidth / 2, innerHeight / 2)?.id !== 'simplify-themes-fx'));
    await shot('overview');
    if (core && phone) {
      // TH-B41: over a gradient a page is a card on a phone too, with room between its edge and what is in it.
      for (const url of ['/profile', '/admin/settings', '/admin/users']) {
        await goto(url);
        const room = await page.evaluate(() => { const box = (el) => el.getBoundingClientRect(), card = box(document.querySelector('.fi-main-ctn')), crumb = document.querySelector('.ps-admin-crumb'), inside = [...document.querySelectorAll('.fi-main .fi-header, .fi-main .fi-input-wrp')].filter((el) => el.getClientRects().length > 0).map(box); return { left: Math.round(Math.min(...inside.map((r) => r.left), crumb ? box(crumb).left : 999) - card.left), right: Math.round(card.right - Math.max(...inside.map((r) => r.right))) }; });
        say(`${url} keeps room inside its card on a phone (TH-B41)`, room.left >= 10 && room.right >= 10, room);
      }
      await shot('page-card');
    }
    await goto('/my-theme');
    say('My theme opens', await page.locator('input[type="radio"]').count() >= 2);
    await shot('my-theme');
  } catch (e) {
    say('run', false, { message: String(e.message).slice(0, 300) });
    await shot('error');
  }
  await context.close();
}

// Screenshots for the Hub listing (artifact screens-simplify, hub-*.png): the real page at twice the pixels, on the
// ready-made default theme, before any step below changes it. Only with Simplify, the way the plugin works best.
async function hubShots(browser) {
  for (const [scheme, screens] of [['dark', ['home', 'easy']], ['light', ['colours']]]) {
    stand = `hub-${scheme}`;
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, colorScheme: scheme, deviceScaleFactor: 2 });
    await context.addInitScript((mode) => { try { localStorage.setItem('theme', mode); } catch (e) {} }, scheme);
    page = await context.newPage();
    try {
      await login();
      await goto('/admin/simplify-themes');
      for (const tab of screens) {
        if (tab !== 'home') {
          if (await page.locator('.st-editor[hidden]').count()) await openTheme(undefined, null);
          if (tab !== 'easy') { await toLevel('advanced'); await openPart(tab); }
          await framed();
        }
        await sleep(900);
        await page.screenshot({ path: path.join(out, `hub-${scheme}-${tab}.png`) });
      }
    } catch (e) {
      console.log(`NOTE hub screenshots ${scheme}: ${String(e.message).slice(0, 200)}`);
    }
    await context.close();
  }
}

// Slate, the built-in theme after a beta tester's overview: used for everyone, then the overview with five
// servers that have their own pictures (the test panel has none: cards in the core's own markup, art drawn here). At
// twice the pixels (belzebub58-*.png); afterwards the theme everyone had before comes back.
const SERVERS = [
  ['Enshrouded', 'running', '0 / 2', '130.9%', '2.4 GB', ['#0b1a3d', '#2f5fae', '#e39a4b'], '#c9dcff'],
  ['Palworld', 'offline', '', '0.0%', '0 MB', ['#103a6b', '#4d9be0', '#bfe3ff'], '#ffffff'],
  ['RuneScape Dragonwilds', 'starting', '–', '0.4%', '26 MB', ['#2b0d08', '#a3321f', '#f5a640'], '#ffd38a'],
  ['Soulmask', 'offline', '', '0.0%', '0 MB', ['#123a4a', '#3f8c7a', '#d9c27a'], '#fff2c2'],
  ['V Rising', 'offline', '', '0.0%', '0 MB', ['#070b1f', '#2a2160', '#9b1c3a'], '#e8f0ff'],
];
const art = ([a, b, c], glow, i) => 'data:image/svg+xml,' + encodeURIComponent(`<svg xmlns="http://www.w3.org/2000/svg" width="800" height="450" viewBox="0 0 800 450"><defs><linearGradient id="s" x2="0" y2="1"><stop offset="0" stop-color="${a}"/><stop offset=".6" stop-color="${b}"/><stop offset="1" stop-color="${c}"/></linearGradient><radialGradient id="g"><stop offset="0" stop-color="${glow}" stop-opacity=".9"/><stop offset="1" stop-color="${glow}" stop-opacity="0"/></radialGradient></defs><rect width="800" height="450" fill="url(#s)"/><circle cx="${560 - i * 70}" cy="120" r="140" fill="url(#g)"/><circle cx="${560 - i * 70}" cy="120" r="38" fill="${glow}" opacity=".85"/><path d="M0 330 L120 220 L210 290 L330 170 L450 300 L560 210 L680 280 L800 200 V450 H0Z" fill="${a}" opacity=".75"/><path d="M0 390 L90 330 L200 370 L310 300 L430 380 L540 320 L660 370 L800 330 V450 H0Z" fill="#05070c" opacity=".85"/></svg>`);
async function belzebubShots(browser) {
  for (const scheme of ['dark', 'light']) {
    stand = `belzebub58-${scheme}`;
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, colorScheme: scheme, deviceScaleFactor: 2 });
    await context.addInitScript((mode) => { try { localStorage.setItem('theme', mode); } catch (e) {} }, scheme);
    page = await context.newPage();
    page.on('pageerror', (e) => say('page error', false, { message: String(e.message).slice(0, 200) }));
    try {
      await login();
      await goto('/admin/simplify-themes');
      const before = await everyones();
      say('Slate can be used as it is', await useCard('Slate', { Everyone: true }));
      await goto('/');
      const cards = await page.evaluate(([servers, pictures]) => {
        const grid = document.querySelector('.ps-server-grid');
        if (!grid) return { error: 'no server grid' };
        document.querySelectorAll('.ps-empty').forEach((el) => { el.style.display = 'none'; });
        const metric = (name, value) => `<div class="ps-card-mini-metric"><span class="ps-card-usage-label"><span class="ps-card-metric-name"><span>${name}</span></span><strong>${value}</strong></span><svg class="ps-card-graph" viewBox="0 0 100 30" preserveAspectRatio="none"><path class="ps-card-graph-axis" d="M0 28.5H100"/></svg></div>`;
        // As the core draws a card: icon top left, status top right, the player count at the bottom (playerCount()).
        grid.insertAdjacentHTML('beforeend', servers.map(([name, status, players, cpu, ram], i) => `<div class="ps-server-entry st-test-entry"><article class="ps-server-card"><span class="ps-offline-artwork" style="${status === 'offline' ? '' : 'display: none;'}"><svg></svg></span><img class="ps-card-background" src="${pictures[i]}" alt="" style="${status === 'offline' ? 'display: none;' : ''}"><button class="ps-server-open"><div class="ps-card-head"><span class="ps-card-icons"><span class="ps-card-icon"><svg></svg></span></span></div><div class="ps-card-title"><div class="ps-card-title-row"><h3>${name}</h3></div></div><div class="ps-card-usage">${metric('CPU', cpu)}${metric('RAM', ram)}</div><div class="ps-card-badges ps-identity-badges"><span class="ps-badge ps-status ${status}"><i></i><span>${status[0].toUpperCase() + status.slice(1)}</span></span></div><div class="ps-card-bottom"><span style="${players ? '' : 'display: none;'}">${players}</span></div></button></article></div>`).join(''));
        const [on, off] = [grid.querySelector('.st-test-entry .ps-server-card'), [...grid.querySelectorAll('.st-test-entry')][1].querySelector('.ps-server-card')];
        const look = (c) => { const img = c.querySelector('.ps-card-background'), cs = getComputedStyle(img); return { shown: cs.display !== 'none', opacity: cs.opacity, filter: cs.filter, fill: Math.round(img.getBoundingClientRect().width / c.getBoundingClientRect().width * 100), glass: getComputedStyle(c.querySelector('.ps-card-mini-metric')).backdropFilter, artwork: getComputedStyle(c.querySelector('.ps-offline-artwork')).display }; };
        const count = on.querySelector('.ps-card-bottom > span'), cr = on.getBoundingClientRect(), pr = count.getBoundingClientRect();
        const players = { left: Math.round(pr.left - cr.left), top: Math.round(pr.top - cr.top), icon: getComputedStyle(on.querySelector('.ps-card-icons')).visibility };
        const h3 = on.querySelector('.ps-card-title-row h3');
        return { on: look(on), off: look(off), players, title: { clip: getComputedStyle(h3).clipPath, fits: h3.scrollWidth <= h3.clientWidth + 1, text: h3.textContent }, bg: getComputedStyle(document.body).backgroundColor };
      }, [SERVERS, SERVERS.map((sv, i) => art(sv[5], sv[6], i))]);
      say('Slate: a picture fills its server card, sharp', !!cards.on && cards.on.shown && cards.on.opacity === '1' && cards.on.filter === 'none' && cards.on.fill >= 98 && cards.on.glass.includes('blur'), cards);
      say('Slate: an offline server keeps its picture, greyed', !!cards.off && cards.off.shown && cards.off.filter.includes('grayscale') && cards.off.artwork === 'none', cards.off);
      say('Slate: the player count sits top left, where the icon was', !!cards.players && cards.players.left < 30 && cards.players.top < 30 && cards.players.icon === 'hidden', cards.players);
      say('Slate: no name on the card, the banner shows it (still there for screen readers, at full width: TH-B38)', !!cards.title && cards.title.clip === 'inset(50%)' && cards.title.fits && cards.title.text === 'Enshrouded', cards.title);
      await sleep(800);
      await page.screenshot({ path: path.join(out, `belzebub58-${scheme}.png`) });
      await goto('/admin/simplify-themes');
      await useCard(before, { Everyone: true });
    } catch (e) {
      say('run', false, { message: String(e.message).slice(0, 300) });
    }
    await context.close();
  }
}

// The workflows of someone new to the page (23-12): Use… gives a theme to people at once, a theme opens at its top
// (TH-B33), what a button changes shows "Changes made" (TH-B31), a picture in Easy counts for light and dark (TH-B35),
// the levels keep what the others set, Save puts the new look on in one go (TH-B34), and leaving asks first.
async function workflows(browser, viewport) {
  stand = `workflows-${viewport.name}${core ? '' : '-pelican'}`;
  const phone = viewport.name === 'phone390';
  const context = await browser.newContext({ viewport, colorScheme: 'dark', deviceScaleFactor: 1 });
  page = await context.newPage();
  page.on('pageerror', (e) => say('page error', false, { message: String(e.message).slice(0, 200) }));
  const bar = () => page.locator('.s-unsaved-text:visible, .st-unsaved b:visible').first().waitFor({ timeout: 4000 }).then(() => true).catch(() => false);
  // Long enough for the server's answer: that is what took the bar away.
  const barStays = async () => { await settle(1000); return bar(); };
  const barButton = (word) => page.locator(`.s-unsaved-btn:text-is("${word}"):visible, .st-unsaved .st-btn:text-is("${word}"):visible`).first();
  // Discard drops the changes and stays in the theme; the next step starts from home.
  const discard = async () => {
    const name = await page.locator('#st-name').inputValue();
    await barButton('Discard').click();
    await page.waitForEvent('load', { timeout: 15000 }).catch(() => {});
    await settle(500);
    const now = await page.evaluate(() => ({ open: document.querySelector('.st-editor').getClientRects().length > 0, name: document.querySelector('#st-name').value }));
    say('Discard stays in the theme, without the changes', now.open && now.name === name && !(await state((s) => s.changed())), now);
    await goto('/admin/simplify-themes');
  };
  const state = (fn) => page.evaluate((code) => new Function('s', 'return (' + code + ')(s)')(Alpine.$data(document.querySelector('form.st'))), fn.toString());
  const inSight = (selector) => page.evaluate((sel) => { const r = document.querySelector(sel).getBoundingClientRect(); return r.top >= 0 && r.bottom <= innerHeight; }, selector);
  const headerMenu = async (word) => {
    if (await page.locator(PAGE_MORE).count()) await pressHead(word);
    else {
      await page.locator('.fi-header .fi-dropdown-trigger').last().click();
      await page.locator(`.fi-dropdown-panel .fi-dropdown-list-item:has-text("${word}"):visible`).first().click();
    }
    await settle(400);
  };
  try {
    await login();
    await goto('/admin/simplify-themes');
    const everyone = await everyones();
    if (phone) {
      // TH-B37: every theme has its buttons on its own card, so nothing to open is out of sight.
      say('on a phone every card has its own buttons (TH-B37)', await page.evaluate(() => [...document.querySelectorAll('.st-card')].every((c) => { const card = c.getBoundingClientRect(), b = c.querySelector('.st-open').getBoundingClientRect(); return b.height >= 30 && b.left >= card.left && b.right <= card.right && b.bottom <= card.bottom; })));
      return;
    }
    // Use… on a card: who sees it, at once, and the page wears it.
    say('Use… › Only me says it is saved', await useCard('Forest', { 'Only me': true }));
    const mine = await page.evaluate(() => ({ slot: document.querySelector('[data-slot="you"] b').innerText.trim(), tags: document.querySelector('[data-theme-card="Forest"]').innerText, styles: document.querySelectorAll('style#simplify-themes').length, everyone: document.querySelector('[data-slot="everyone"] b').innerText.trim() }));
    say('Use… › Only me holds at once, for nobody else', mine.slot === 'Forest' && /You/i.test(mine.tags) && mine.styles === 1 && mine.everyone === everyone, mine);
    await useCard('Forest', { 'Only me': false });
    // A theme from the end of the list opens at its top; Edit a copy leaves the ready-made theme alone.
    await openTheme('Slate', null);
    const copy = await page.locator('#st-name').inputValue();
    say('Edit a copy opens a copy, at its top (TH-B33)', copy !== 'Slate' && copy.includes('Slate') && await state((s) => s.scroller().scrollTop) === 0 && await inSight('.st-levels'), { copy });
    await headerMenu('Delete');
    await page.locator('.fi-modal-window button:has-text("Delete"), .fi-modal-window button:has-text("Confirm")').last().click();
    await page.locator('.st-overview:not([hidden])').waitFor({ timeout: 10000 }).catch(() => {});
    await settle(300);
    say('Delete in the editor goes back home', await page.locator(`.st-card[data-theme-card="${copy}"]`).count() === 0 && await page.locator('.st-overview').isVisible());
    await openTheme('Paper', null);
    await page.locator('[data-easy-colour="#db2777"]').click();
    say('a colour in Easy shows Changes made', await barStays());
    say('and says that nobody uses the theme', /Nobody uses this theme/.test(await page.locator('.st-will-see').innerText()));
    // Leaving asks: Cancel stays with the change, Discard leaves without it.
    const ask = page.locator('.s-unsaved-ask:visible, dialog[open], [role="dialog"]:visible, [role="alertdialog"]:visible, .fi-modal-window:visible').first();
    await pressHead('All themes');
    say('All themes with changes asks first', await ask.waitFor({ timeout: 5000 }).then(() => true).catch(() => false));
    await shot('leave');
    await ask.locator('button:has-text("Discard")').first().click();
    await page.locator('.st-overview:not([hidden])').waitFor({ timeout: 15000 }).catch(() => {});
    await settle(500);
    say('Discard goes home without the change', await page.locator('.st-overview').isVisible() && await page.locator('.st-card[data-theme-card="Paper"]').count() === 1);
    await openTheme('Paper', null);
    say('the discarded colour is gone', await state((s) => s.data.theme.light.accent) !== '#db2777');
    // The levels keep what the others set, and Easy names it with a way in.
    await state((s) => s.change(() => { s.data.theme.css = '.mine { color: red; }'; s.data.theme.mono = 'ibm-plex-mono'; s.data.theme.btn_style = 'soft'; }));
    await settle(500);
    const more = await page.evaluate(() => ({ says: document.querySelector('.st-beyond').innerText, badges: [...document.querySelectorAll('.st-levels em')].filter((e) => e.getClientRects().length).map((e) => e.innerText.trim()) }));
    say('Easy names the settings of the other levels, and the levels count them', /Custom CSS: Lines: 1/.test(more.says) && (!core || /Buttons:.*Soft/.test(more.says)) && more.badges.includes('Lines: 1'), more);
    if (core) {
      await page.locator('.st-beyond button', { hasText: 'Buttons' }).click();
      await sleep(400);
      say('a name there opens that part in Advanced', await page.locator('[data-fold="buttons"].is-open').isVisible());
      await toLevel('easy');
    }
    await page.locator('.st-beyond-css').click();
    await page.locator('textarea.st-css').waitFor({ state: 'visible', timeout: 5000 }).catch(() => {});
    say('and the CSS opens Developer', await page.locator('textarea.st-css').isVisible() && await page.locator('textarea.st-css').inputValue() === '.mine { color: red; }');
    await discard();
    await openTheme('Paper', null);
    await headerMenu('Reset');
    say('Reset shows Changes made (TH-B31)', await barStays());
    await discard();
    // A picture in Easy: light and dark, and room for another one.
    await openTheme('Paper', null);
    await state((s) => s.uploaded({ image: 987, dark: false, offline: false }));
    await sleep(600);
    const picture = await state((s) => ({ light: [s.data.theme.bg, s.data.theme.image], dark: [s.data.theme.bg_dark, s.data.theme.image_dark], now: s.easyBgNow() }));
    say('a picture in Easy is for light and dark (TH-B35)', picture.now === 'image' && picture.light.join() === 'image,987' && picture.dark.join() === 'image,987' && await page.locator('.st-easy-upload').isVisible(), picture);
    await discard();
    // Save on a theme of nobody says so, with Use… as the way on.
    await openTheme('Paper');
    await openPart('fonts');
    const wasRadius = await state((s) => s.data.theme.radius);
    await state((s) => s.change(() => { s.data.theme.radius = s.data.theme.radius === 9 ? 10 : 9; }));
    await barStays();
    await barButton('Save').click();
    say('Save on a theme of nobody says that nobody sees it yet', await savedNow() && await page.locator('.fi-no-notification:has-text("Nobody sees this theme yet")').count() > 0);
    await shot('saved-unused');
    // Use… there, with one more change: people get what you see, and the page comes back in it, where you were (TH-B34).
    await state((s) => s.change(() => { s.data.theme.radius = 12; }));
    await barStays();
    await page.locator('.fi-no-notification button:has-text("Use…")').first().click();
    let asked = false;
    const onDialog = (d) => { asked = true; d.accept().catch(() => {}); };
    page.on('dialog', onDialog);
    say('Use… in the editor says it is saved', await useDialog({ Everyone: true }));
    page.off('dialog', onDialog);
    const kept = await page.evaluate(() => ({ name: document.querySelector('#st-name').value, open: document.querySelector('.st-editor').getClientRects().length > 0, level: document.querySelector('.st-levels [aria-pressed="true"]')?.dataset.level, part: document.querySelector('.st-fold.is-open')?.dataset.fold, styles: document.querySelectorAll('style#simplify-themes').length, radius: Alpine.$data(document.querySelector('form.st')).data.theme.radius }));
    const wears = await page.evaluate(() => document.querySelector('style#simplify-themes')?.textContent.includes(Alpine.$data(document.querySelector('form.st')).data.theme.light.accent));
    say('Use… puts the look on the panel and keeps the editor where it was (TH-B34)', kept.open && kept.name === 'Paper' && kept.level === 'advanced' && kept.part === 'fonts' && kept.styles === 1 && kept.radius === 12 && wears && !asked, { ...kept, wears, asked });
    await page.evaluate((to) => { Alpine.$data(document.querySelector('form.st')).data.theme.radius = to; }, wasRadius);
    await barStays();
    await page.evaluate(() => { window.stBefore = true; });
    await barButton('Save').click();
    const came = await page.waitForFunction(() => !window.stBefore && document.readyState === 'complete', null, { timeout: 20000 }).then(() => true).catch(() => false);
    say('Save says so after the page came back', came && await savedNow(), { came });
    await goto('/admin/simplify-themes');
    await useCard(everyone, { Everyone: true });
  } catch (e) {
    await shot('error');
    say('run', false, { message: (String(e.stack).match(/browser\.cjs:\d+/g) || []).join() + ' ' + String(e.message).slice(0, 300) });
  } finally {
    await context.close();
  }
}

(async () => {
  const browser = await chromium.launch();
  await workflows(browser, { name: 'd1440', width: 1440, height: 900 });
  await workflows(browser, { name: 'phone390', width: 390, height: 844 });
  if (process.argv.includes('--workflows')) {
    await browser.close();
    console.log(failures.length ? `Failed: ${failures.join(', ')}` : 'All steps passed');
    process.exit(failures.length ? 1 : 0);
  }
  if (core) await hubShots(browser);
  if (core) await belzebubShots(browser);
  let first = true;
  for (const viewport of [{ name: 'd1440', width: 1440, height: 900 }, { name: 'phone390', width: 390, height: 844 }]) {
    for (const scheme of ['dark', 'light']) {
      await run(browser, viewport, scheme, first);
      first = false;
    }
  }
  await browser.close();
  console.log(failures.length ? `Failed: ${failures.join(', ')}` : 'All steps passed');
  process.exit(failures.length ? 1 : 0);
})();
