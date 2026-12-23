// Browser check of the Themes page in a real panel (checks.yml, job panel-smoke on Pelican rc.4): logs in, opens
// admin › Themes (the theme cards and a card's ⋯), opens the default theme, clicks every tab, makes a change and saves
// it with Save, and opens the overview and My theme with a ready-made theme as the default. On a desktop (1440) and a phone (390), light and dark. Writes a screenshot per
// screen to --out. The last line says "All steps passed" or lists the failures.
// node tests/panel/browser.cjs --base http://127.0.0.1:8001 --out result [--core] [--workflows: only those steps]
const fs = require('fs'), path = require('path');
const { chromium } = require('playwright');
const arg = (n, d) => { const i = process.argv.indexOf('--' + n); return i > 0 ? process.argv[i + 1] : d; };
const base = arg('base', 'http://127.0.0.1:8001'), out = arg('out', 'result');
const core = process.argv.includes('--core');
const EMAIL = 'browser-themes@example.com', PASSWORD = 'BrowserThemes123!'; // created by checks.yml
// The tabs of Advanced. Own CSS is the Developer level.
const TABS = core ? ['colours', 'background', 'fonts', 'shapes', 'cards'] : ['colours', 'background', 'fonts'];
fs.mkdirSync(out, { recursive: true });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const failures = [];
let page, stand;

const say = (step, ok, detail) => {
  console.log(`${ok ? 'PASS' : 'FAIL'} ${stand} ${step}${detail ? ' ' + JSON.stringify(detail) : ''}`);
  if (!ok) failures.push(`${stand} ${step}`);
};
const settle = async (ms = 600) => { await page.waitForLoadState('networkidle', { timeout: 12000 }).catch(() => {}); await sleep(ms); };
const goto = async (url) => { await page.goto(base + url, { waitUntil: 'domcontentloaded' }); await settle(); };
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
// A click on a theme card selects it: the live preview and its buttons are for that theme. Without a name, the one
// everyone sees.
const selectTheme = async (name) => {
  name = name || await page.locator('.st-card:has(.st-tag.is-everyone)').first().getAttribute('data-theme-card');
  await page.locator(`.st-card[data-theme-card="${name}"] .st-card-open`).first().click();
  await page.locator(`.st-detail[data-detail="${name}"]`).waitFor({ timeout: 10000 }).catch(() => {});
  await settle(200);
  return name;
};
// "All themes" in the title bar (an icon button in Pelican's own look): back to the home screen.
const backHome = async () => {
  const button = page.locator('.fi-header button[title="All themes"], .fi-header button[aria-label="All themes"], .fi-header button:has-text("All themes")').first();
  if (!await button.click({ timeout: 4000 }).then(() => true).catch(() => false)) await page.evaluate(() => window.Livewire.find(document.querySelector('form.st').closest('[wire\\:id]').getAttribute('wire:id')).call('back'));
  await page.locator('.st-overview:not([hidden])').waitFor({ timeout: 10000 }).catch(() => {});
};
// Open on the selected theme opens it in the editor.
// A theme opens in Easy every time; the steps below work in Advanced (the tabs) unless they ask for another level.
const openTheme = async (name, level = 'advanced') => {
  await selectTheme(name);
  await page.locator('.st-detail .st-open').click();
  await page.locator('.st-editor:not([hidden])').waitFor({ timeout: 10000 }).catch(() => {});
  await settle(300);
  if (level) await toLevel(level);
};
const toLevel = async (level) => { await page.locator(`[data-level="${level}"]`).click().catch(() => {}); await sleep(200); };
const editor = async () => { await goto('/admin/simplify-themes'); await openTheme(); };
// Use for… › Me, Admins or Everyone on an opened theme, then Save: like every change it waits for Save (TH-B26).
const useFor = async (who) => {
  await page.locator('.fi-header .fi-dropdown-trigger').first().click();
  await page.locator(`.fi-dropdown-panel .fi-dropdown-list-item:has-text("${who}")`).first().click();
  await settle(300);
  await page.locator('.fi-header').getByRole('button', { name: 'Save', exact: true }).first().click();
  await savedNow();
  await settle(300);
};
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
    // The overview: a card per theme (Simplify and Slate among them), light and dark side by side, who uses it,
    // and the theme this admin sees outlined.
    await page.waitForSelector('.st-card', { timeout: 10000 }).catch(() => {});
    const overview = await page.evaluate(() => {
      const cards = [...document.querySelectorAll('.st-card')];
      const halves = cards[0] ? [...cards[0].querySelectorAll('.st-card-half')].map((h) => Math.round(h.getBoundingClientRect().width)) : [];
      const built = [...document.querySelectorAll('.st-builtin .st-card')].map((c) => c.dataset.themeCard), own = [...document.querySelectorAll('.st-own .st-card')].map((c) => c.dataset.themeCard);
      const heads = [...document.querySelectorAll('.st-overview .st-sec h3')].map((h) => h.innerText.trim());
      const side = document.querySelector('.st-side').getBoundingClientRect(), pv = document.querySelector('.st-pv').getBoundingClientRect();
      return { names: cards.map((c) => c.dataset.themeCard), built, own, heads, halves, mine: document.querySelectorAll('.st-card[data-mine]').length, everyone: document.querySelectorAll('.st-card .st-tag.is-everyone').length, notInUse: document.body.innerText.includes('Not in use'),
        slots: [...document.querySelectorAll('.st-slot')].map((el) => el.dataset.slot + ': ' + el.querySelector('b').innerText.trim()), selected: [...document.querySelectorAll('.st-card.is-selected')].map((c) => c.dataset.themeCard),
        detail: document.querySelector('.st-detail')?.dataset.detail || null, preview: side.width > 200 && pv.height > 80, editor: !document.querySelector('.st-editor').hidden };
    });
    say('Simplify, the standard look, is the first built-in card', overview.built[0] === 'Simplify' && overview.built.includes('Slate'), { built: overview.built });
    // The home screen: what is in use now, then the panel's own themes and the built-in ones, with the selected
    // theme and its live preview in sight.
    say('the home screen has In use now, Your themes and Built in', overview.heads.slice(0, 3).join('|') === 'In use now|Your themes|Built in' && overview.slots.length === 3 && overview.own.length >= 3, overview);
    say('one theme is selected, with its live preview, and nothing is opened', overview.selected.length === 1 && overview.detail === overview.selected[0] && overview.preview && !overview.editor, overview);
    const pick = overview.own.find((n) => n !== overview.detail) || overview.own[0];
    await selectTheme(pick);
    const picked = await page.evaluate(() => ({ detail: document.querySelector('.st-detail')?.dataset.detail, selected: [...document.querySelectorAll('.st-card.is-selected')].map((c) => c.dataset.themeCard), editor: !document.querySelector('.st-editor').hidden, accent: getComputedStyle(document.querySelector('.st-pv')).getPropertyValue('--pv-accent').trim(), acts: [...document.querySelectorAll('.st-detail-acts > button, .st-detail-acts > .st-pop > button')].map((b) => (b.innerText.trim() || b.getAttribute('aria-label'))) }));
    say('a click on a card selects it without opening it', picked.detail === pick && picked.selected.join() === pick && !picked.editor && /^#/.test(picked.accent), { pick, ...picked });
    say('the selected theme offers Open, Use for…, Duplicate and ⋯', ['Open', 'Use for…', 'Duplicate', 'More'].every((w) => picked.acts.includes(w)), picked);
    if (phone && core) {
      // TH-B20: on a phone the cards stand in the middle of the page's box, clear of its scroll bar on the right.
      const room = await page.evaluate(() => { const form = document.querySelector('form.st').getBoundingClientRect(), card = document.querySelector('.st-card').getBoundingClientRect(); return { left: Math.round(card.left - form.left), right: Math.round(form.right - card.right) }; });
      say('on a phone the theme cards are centred, with room for the scroll bar', Math.abs(room.left - room.right) <= 2 && room.right >= 12, room);
    }
    say('the overview shows every theme as a card', overview.names.length >= 6 && overview.names.includes('Simplify') && overview.names.includes('Slate') && !overview.notInUse, overview);
    say('a card shows the theme in light and dark', overview.halves.length === 2 && overview.halves.every((w) => w > 40), overview);
    say('the cards say who uses them, and outline mine', overview.mine === 1 && overview.everyone === 1, overview);
    await shot('overview-themes');
    // ⋯ on a card: its words, on top of everything (z-index), and Delete held back while the theme is in use.
    await selectTheme();
    const dots = page.locator('.st-detail .st-card-dots').first();
    await dots.click();
    const menu = page.locator('.st-detail .st-card-more .st-menu').first();
    await menu.waitFor({ state: 'visible', timeout: 3000 }).catch(() => {});
    const items = await menu.locator('button').allInnerTexts().catch(() => []);
    say('the selected theme\'s ⋯ menu opens on top', await menu.isVisible() && await onTop(menu.locator('button').first()), { items });
    say('a theme in use cannot be deleted', await menu.locator('button:disabled:has-text("Delete")').count() === 1, { items });
    await shot('overview-card-menu');
    await page.keyboard.press('Escape');
    await page.mouse.click(5, 5);
    await sleep(200);
    // New theme: a draft right away, and the wizard in the whole content box (no popup). Leaving keeps the draft;
    // Continue picks it up; a template, the basics and a name make it a theme, opened in the editor.
    if (saves) {
      const wizName = `Wizard ${stand}`.slice(0, 40);
      await page.locator('.st-new-card').click();
      await page.locator('.st-wizard:not([hidden]) .st-wiz-foot').waitFor({ timeout: 10000 }).catch(() => {});
      await settle(300);
      const wiz = await page.evaluate(() => { const w = document.querySelector('.st-wizard'), split = document.querySelector('.st-split').getBoundingClientRect(), box = w.getBoundingClientRect();
        return { open: !w.hidden, home: !document.querySelector('.st-overview').hidden, modal: !!document.querySelector('.fi-modal-window:not([style*="display: none"])'), wide: Math.round(box.width), split: Math.round(split.width), step: w.querySelector('.st-wiz-steps span')?.innerText, skip: !!w.querySelector('.st-skip') && w.querySelector('.st-skip').getBoundingClientRect().height > 0, save: [...document.querySelectorAll('.fi-header button')].some((b) => /Save/.test(b.innerText) && b.getClientRects().length > 0) }; });
      say('New theme opens the wizard in the content box, not a popup', wiz.open && !wiz.home && !wiz.modal && wiz.wide >= Math.min(wiz.split, 300) - 40 && wiz.step === '1 / 3' && wiz.skip && !wiz.save, wiz);
      await shot('wizard-start');
      await backHome();
      await page.locator('.st-card[data-draft]').first().waitFor({ timeout: 10000 }).catch(() => {});
      await settle(300);
      const draft = await page.evaluate(() => { const card = document.querySelector('.st-card[data-draft]'); return { card: !!card, tag: card?.querySelector('.st-tag.is-draft')?.innerText.trim(), detail: document.querySelector('.st-detail .st-open')?.innerText.trim(), use: !!document.querySelector('.st-detail .st-usefor') }; });
      say('leaving the wizard keeps the theme as a draft, with Continue and no Use for…', draft.card && draft.tag === 'Draft' && draft.detail === 'Continue' && !draft.use, draft);
      await shot('home-draft');
      await page.locator('.st-detail .st-open').click();
      await page.locator('.st-wizard:not([hidden]) [data-wiz="template"]').waitFor({ timeout: 10000 }).catch(() => {});
      await settle(300);
      await page.locator('[data-wiz="template"]').click();
      await page.locator('.st-tpl[data-template="Slate"] .st-card-open').click();
      await page.locator('.st-tpl[data-template="Slate"].is-selected').waitFor({ timeout: 10000 }).catch(() => {});
      await settle(300);
      const fromTpl = await page.evaluate(() => getComputedStyle(document.querySelector('.st-pv')).getPropertyValue('--pv-accent').trim());
      await page.locator('.st-wiz-next').click();
      await sleep(200);
      await page.locator('.st-wiz-accent input[type=text]').fill('#00aa55');
      await page.locator('.st-wiz-accent input[type=text]').dispatchEvent('change');
      await sleep(200);
      const look = await page.evaluate(() => ({ accent: getComputedStyle(document.querySelector('.st-pv')).getPropertyValue('--pv-accent').trim(), unsaved: !!document.querySelector('.s-unsaved:not([hidden])') || [...document.querySelectorAll('.st-unsaved')].some((el) => el.getClientRects().length > 0), step: document.querySelector('.st-wiz-steps span')?.innerText }));
      say('the wizard\'s preview follows the template and the accent, without "Changes made"', /^#/.test(fromTpl) && fromTpl !== '#00aa55' && (scheme === 'light' ? look.accent === '#00aa55' : look.accent !== fromTpl) && !look.unsaved && look.step === '2 / 3', { fromTpl, ...look });
      await shot('wizard-look');
      await page.locator('.st-wiz-next').click();
      await sleep(200);
      await page.locator('#st-wiz-name').fill(wizName);
      await page.locator('.st-wiz-create').click();
      await page.locator('.st-editor:not([hidden])').waitFor({ timeout: 10000 }).catch(() => {});
      await settle(400);
      const made = await page.evaluate(() => ({ name: document.querySelector('#st-name')?.value, wizard: !document.querySelector('.st-wizard').hidden, who: document.querySelector('.st-doc-who')?.innerText.replace(/\s+/g, ' ').trim(), accent: getComputedStyle(document.querySelector('.st-pv')).getPropertyValue('--pv-accent').trim() }));
      say('Create theme opens the new theme in the editor, with whose it is and who uses it', made.name === wizName && !made.wizard && /Your theme/i.test(made.who || '') && /Not used/i.test(made.who || '') && (scheme !== 'light' || made.accent === '#00aa55'), made);
      await shot('editor-after-wizard');
      await backHome();
      await page.locator(`.st-card[data-theme-card="${wizName}"]`).first().waitFor({ timeout: 10000 }).catch(() => {});
      await settle(300);
      say('the new theme is one of Your themes, no longer a draft', await page.locator(`.st-own .st-card[data-theme-card="${wizName}"]:not([data-draft])`).count() === 1 && await page.locator('.st-card[data-draft]').count() === 0);
    }
    await openTheme(undefined, null);
    // Easy · Advanced · Developer: a theme opens in Easy, one page with a look, a colour, a font, a background and the sizes.
    const easy = await page.evaluate(() => ({ level: document.querySelector('.st-levels [aria-pressed="true"]')?.dataset.level, page: !!document.querySelector('.st-easy')?.offsetParent, tabs: !!document.querySelector('.st-tabs')?.offsetParent,
      looks: document.querySelectorAll('.st-look').length, colours: document.querySelectorAll('.st-dot').length, steps: [...document.querySelectorAll('.st-easy h3')].map((h) => h.textContent.trim()) }));
    say('a theme opens in Easy: a look, a colour, a font and a background, no tabs', easy.level === 'easy' && easy.page && !easy.tabs && easy.looks >= 1 && easy.colours === 9 && easy.steps.length >= 4, easy);
    await shot('editor-easy');
    await toLevel('advanced');
    // TH-B3: Advanced opens on Colours, the tab most people come for.
    say('Advanced opens on the Colours tab', (await page.locator('.st-tab').nth(TABS.indexOf('colours')).getAttribute('aria-selected').catch(() => null)) === 'true');
    // The name belongs to the whole theme: one field above the tabs, no tab of its own.
    const named = await page.evaluate(() => { const field = document.querySelector('#st-name'), bar = document.querySelector('.st-bar'); return { above: !!field && !!bar && field.getBoundingClientRect().bottom <= bar.getBoundingClientRect().top + 1, tabs: [...document.querySelectorAll('.st-tab')].map((t) => t.innerText.trim()) }; });
    say('the name is above the tabs, not a tab', named.above && !named.tabs.includes('Name') && named.tabs[0] === 'Colours', named);
    say('a theme of your own has no locked notice', await page.locator('.st-locked').count() === 0 && await page.locator('fieldset.st-edit[disabled]').count() === 0);
    // Use for… in the title bar: Me, Admins and Everyone.
    await page.locator('.fi-header .fi-dropdown-trigger').first().click().catch(() => {});
    await page.locator('.fi-dropdown-list-item').first().waitFor({ state: 'visible', timeout: 3000 }).catch(() => {});
    const uses = await page.evaluate(() => [...document.querySelectorAll('.fi-dropdown-panel .fi-dropdown-list-item')].filter((el) => el.getClientRects().length > 0).map((el) => el.innerText.trim()));
    say('Use for… offers me, admins and everyone', ['Me', 'Admins', 'Everyone'].every((w) => uses.includes(w)), { uses });
    await shot('editor-use-for');
    await page.keyboard.press('Escape');
    await sleep(200);
    // TH-B2: on a phone the preview is a sheet that stays out of sight until Live preview opens it.
    if (phone) say('the preview sheet is hidden until opened', !(await page.locator('.st-side').isVisible()));
    for (const tab of TABS) {
      const button = page.locator('.st-tab').nth(TABS.indexOf(tab));
      await button.scrollIntoViewIfNeeded().catch(() => {});
      say(`tab ${tab} is clickable`, await onTop(button));
      await button.click();
      await sleep(300);
      say(`tab ${tab} opens`, (await button.getAttribute('aria-selected')) === 'true');
      if (tab === 'background') {
        // A background and its own settings first, the effect that lies over any of them last.
        const order = await page.evaluate(() => [...document.querySelectorAll('.st-edit section')].find((el) => el.offsetParent !== null) ? [...[...document.querySelectorAll('.st-edit section')].find((el) => el.offsetParent !== null).querySelectorAll('h3')].map((h) => h.innerText.trim()) : []);
        say('Background ends with the effect, after the pictures', order.indexOf('Effect') > order.indexOf('Your pictures') && order.indexOf('Your pictures') > -1 && order.indexOf('Effect') === order.length - 1, { order });
      }
      if (tab === 'cards') {
        say('Offline servers offers Coloured picture', await page.locator('button', { hasText: 'Coloured picture' }).count() > 0 || !(await page.locator('.st-field', { hasText: 'Offline servers' }).first().isVisible().catch(() => false)));
        // Jeroen 14-12: Standard (as it was) first and chosen, then Red and Own colour.
        const label = page.locator('.st-field', { hasText: 'Offline label' }).locator('button');
        say('the Offline label is Standard, or red or an own colour', await label.count() === 3 && (await label.first().textContent()).trim() === 'Standard');
        if (saves) {
          // Card layout: an own layout shows a sample card; a part is dragged with guide lines, hidden with its eye, and
          // kept from a side in half percents. Save (further on) puts it on the panel where the core has the part classes.
          await page.locator('.st-cl-mode-own').click();
          await page.locator('[data-cl-start="neon"]').click();
          await sleep(200);
          say('Own layout shows the sample card, Neon offline its large label', await page.locator('.st-cl-card').isVisible() && await page.locator('.st-cl-status.is-neon').isVisible());
          await page.locator('[data-cl-eye="dot"]').click();
          say('the eye hides a part', !(await page.locator('.st-cl-p[data-part="dot"]').isVisible()));
          await page.locator('[data-cl-eye="dot"]').click();
          if (!phone) {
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
          await shot('editor-card-layout');
          // Back to the top, so the next tab is checked where a person finds it.
          await scrollEditorTo(0);
          await sleep(200);
        }
      }
      await shot(`editor-${tab}`);
    }
    // Developer: the theme's own CSS (Jeroen 14-12), with and without Simplify, and the CSS the options make, read only.
    await toLevel('developer');
    const field = page.locator('textarea.st-css');
    say('Developer has a code field you can type in', (await field.isVisible()) && (await field.isEditable()) && !(await page.locator('.st-tabs').isVisible()));
    // Jeroen 14-12: Developer shows what you type at once, in the panel itself, and keeps nothing until Save.
    // Pelican forbids every frame; Simplify allows the panel's own, so the example comes with Simplify.
    if (core) {
      const typed = await field.inputValue();
      const inFrame = (fn, arg) => page.locator('.st-live-frame').evaluate((el, [code, value]) => { const doc = el.contentDocument; return doc && doc.body ? new Function('doc', 'value', 'return (' + code + ')(doc, value)')(doc, value) : null; }, [fn.toString(), arg]).catch(() => null);
      let framed = false;
      for (let i = 0; i < 40 && !framed; i++) { framed = await inFrame((doc) => !!doc.getElementById('simplify-themes-css') && doc.readyState === 'complete'); if (!framed) await sleep(500); }
      if (phone) { await page.locator('.st-peek').click(); await sleep(400); }
      await field.fill(typed + '\nbody { outline-color: rgb(1, 2, 3); }');
      await sleep(300);
      const live = await inFrame((doc) => ({ colour: getComputedStyle(doc.body).outlineColor, options: (doc.getElementById('simplify-themes') || {}).textContent.length > 0, page: doc.location.pathname }));
      say('Developer shows the CSS you type at once in the panel itself', framed && !!live && live.colour === 'rgb(1, 2, 3)' && live.options, { framed, live });
      await shot('editor-developer-live');
      if (core) {
        // Pick in the example: a click on a part of the panel gives its name and starts a rule for it.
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
        await page.locator('.st-live-pick').click();
        const beforePick = await field.inputValue();
        const clicked = target ? await page.frameLocator('.st-live-frame').locator('[data-st-pick]').first().click({ timeout: 8000 }).then(() => true).catch((error) => String(error.message).slice(0, 160)) : false;
        await sleep(300);
        const afterPick = await field.inputValue();
        say('Pick in the example gives the name of the part you click', !!target && afterPick.length > beforePick.length && /\.[a-z][a-z0-9-]* \{\n {2}\n\}\n$/.test(afterPick) && (await page.locator('.st-live-pick').getAttribute('aria-pressed')) === 'false', { target, clicked, added: afterPick.slice(beforePick.length) });
      }
      if (phone) { await page.locator('.st-close').click(); await sleep(300); }
      await field.fill(typed);
      // On a phone the example is the sheet: the editor keeps the whole width.
      const wide = await page.evaluate(() => Math.round(document.querySelector('textarea.st-css').getBoundingClientRect().width / innerWidth * 100));
      say('with the live example the CSS field keeps its room', phone ? wide >= 80 : wide >= 25, { wide });
    } else say('without Simplify Developer says the live example needs it', await page.locator('.st-live-needs').isVisible() && await page.locator('.st-live-frame').count() === 0);
    await page.locator('.st-made-show').click();
    const made = await page.locator('.st-made-css').waitFor({ state: 'visible', timeout: 10000 }).then(() => page.locator('.st-made-css').textContent()).catch(() => '');
    say('Developer shows the CSS the options make', made.includes('--') && made.includes('{'), { made: made.slice(0, 120) });
    if (core) {
      // The names Simplify keeps stable (its add-on API 17), per page; a click writes a rule for that name.
      const before = await field.inputValue();
      await page.locator('[data-hooks-page="overview"]').click();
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
      await page.locator('.st-peek').click();
      await sleep(400);
      say('the preview opens as a sheet', await page.locator('.st-side.is-open').count() === 1);
      // TH-B19: the sheet shows the preview itself, not only its title. Safari gives a share (flex-basis 0) of a sheet
      // without a fixed height 0px, so the preview takes its own height there.
      const pv = await page.evaluate(() => { const el = document.querySelector('.st-pv'); const box = el.getBoundingClientRect(); return { height: Math.round(box.height), basis: getComputedStyle(el).flexBasis, bottom: Math.round(box.bottom), window: innerHeight }; });
      say('the open sheet shows the preview, at its own height', pv.height >= 150 && pv.basis === 'auto' && pv.bottom <= pv.window, pv);
      const peek = await page.evaluate(() => { const el = document.querySelector('.st-peek'); const text = el.querySelector('span'); return { width: Math.round(el.getBoundingClientRect().width), text: text ? getComputedStyle(text).display : null, label: el.getAttribute('aria-label') }; });
      say('on a phone Live preview is an icon with a name for screen readers', peek.text === 'none' && peek.width <= 48 && !!peek.label, peek);
      await shot('editor-preview');
      await page.locator('.st-close').click();
      await sleep(300);
    }
    const save = page.getByRole('button', { name: 'Save', exact: true }).first();
    say('Save is in the title bar and clickable', await save.count() === 1 && await onTop(save));
    if (saves) {
      // Nothing saves by itself (V57): a change shows "Changes made", Save keeps it, a reload shows it.
      const name = `Harbour ${Date.now() % 10000}`;
      await page.fill('#st-name', name);
      await sleep(400);
      say('a change shows "Changes made"', await page.locator(':text("Changes made"):visible').first().waitFor({ timeout: 5000 }).then(() => true).catch(() => false));
      await shot('editor-changed');
      await save.click();
      await savedNow();
      await editor();
      say('Save keeps the change', (await page.inputValue('#st-name').catch(() => '')) === name);
      if (core) {
        // Corners per part: a part follows Corners until its chain is opened; then it has its own value, in the
        // preview at once and on the panel after Save. Closing the chain links it again.
        await page.locator('.st-tab').nth(TABS.indexOf('shapes')).click();
        await sleep(300);
        const chain = page.locator('.st-part[data-part="btn"] .st-chain');
        say('every part starts linked to Corners', await page.locator('.st-chain[aria-pressed="true"]').count() === 5 && await onTop(chain));
        say('on Shapes the preview shows the parts', await page.locator('.st-pv-parts').isVisible().catch(() => false));
        await chain.click();
        await page.locator('.st-part[data-part="btn"] input[type="range"]').fill('23');
        await page.locator('[x-on\\:click="data.theme.btn_style = \'outline\'"]').click();
        await sleep(300);
        const pv = await page.locator('.st-pv').getAttribute('style') || '';
        say('an unlinked part gets its own corners in the preview', pv.includes('--pv-r-btn: 999px') && (await page.locator('.st-pv').getAttribute('data-btn')) === 'outline', { pv: pv.slice(0, 160) });
        say('the other parts keep following Corners', await page.locator('.st-chain[aria-pressed="true"]').count() === 4);
        await shot('editor-shapes');
        await save.click();
        await savedNow();
        await editor();
        const panel = await page.evaluate(() => document.getElementById('simplify-themes')?.textContent || '');
        say('Save puts an own card layout on the panel, where Simplify has a class for every part', !panel.includes('ps-card-part-') || panel.includes('.ps-card-part-status.ps-card-part-status'), { has: panel.includes('ps-card-part-') });
        say('Save puts the part\'s corners and the button style on the panel', panel.includes('--ps-radius-btn:999px') && panel.includes('.ps-btn.is-primary{background:transparent'), { has: panel.includes('--ps-radius-btn') });
        // A button of the core itself: by the core's token where it has one (add-on API 13), by the add-on's own rule on an older core.
        const real = await page.evaluate(() => { const b = document.querySelector('.ps-btn:not(.is-sm)'); return b ? getComputedStyle(b).borderTopLeftRadius : null; });
        say('a button of the core gets the part\'s corners', real === null || parseFloat(real) >= 100, { real });
        await page.locator('.st-tab').nth(TABS.indexOf('shapes')).click();
        await sleep(300);
        await chain.click();
        await page.locator('[x-on\\:click="data.theme.btn_style = \'solid\'"]').click();
        await sleep(200);
        say('closing the chain links the part again', await page.locator('.st-chain[aria-pressed="true"]').count() === 5);
        await save.click();
        await savedNow();
        await editor();
        say('a linked part writes nothing on the panel', !(await page.evaluate(() => document.getElementById('simplify-themes')?.textContent || '')).includes('--ps-radius-btn'));
      }
      // The moving background: picking an effect moves the live preview, counts as a change and reaches the panel after Save.
      await page.locator('.st-tab').nth(TABS.indexOf('background')).click();
      // The gradient editor: a click on the bar adds a colour, Repeat makes stripes, the preview and the panel follow.
      await page.locator('[data-bg="gradient"]').click();
      await sleep(300);
      const before = await page.locator('.st-gstop').count();
      const bar = await page.locator('.st-gbar').boundingBox();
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
      say('a repeating gradient reaches the preview', (await page.locator('.st-pv').getAttribute('style') || '').includes('repeating-'));
      await shot('editor-gradient');
      await page.locator('.st-fxs .st-choice').nth(1).click();
      await sleep(800);
      say('an effect moves in the live preview', await drawn('.st-pv-fx'));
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
      say('a picture upload stays on the Background tab', (await page.locator('.st-tab').nth(TABS.indexOf('background')).getAttribute('aria-selected')) === 'true', after);
      say('a picture upload counts as a change', await page.locator(':text("Changes made"):visible').first().waitFor({ timeout: 5000 }).then(() => true).catch(() => false), after);
      // TH-B15: and it becomes the background of the mode being changed, here the panel's own mode.
      say('the uploaded picture is the background of the mode being changed', (await page.locator('[data-bg="image"]').getAttribute('aria-pressed')) === 'true', after);
      await shot('editor-picture');
    }
    // TH-B8: the ⋯ menu in the title bar says what each item does, not only an icon.
    const more = page.locator('.fi-header .fi-dropdown-trigger').last();
    if (await more.count()) {
      // After Save, Livewire draws the page again; open the menu once that has settled.
      await settle();
      await more.click();
      await page.locator('.fi-dropdown-list-item').first().waitFor({ state: 'visible', timeout: 3000 }).catch(() => {});
      const words = await page.evaluate(() => [...document.querySelectorAll('.fi-dropdown-panel .fi-dropdown-list-item')].filter((el) => el.getClientRects().length > 0).map((el) => el.innerText.trim()));
      say('the ⋯ menu shows its words', words.length > 2 && words.every((w) => w.length > 1), { words, items: await page.locator('.fi-dropdown-list-item').count() });
      // TH-B18: and each in full, none cut off with "…".
      const cut = await page.evaluate(() => [...document.querySelectorAll('.fi-dropdown-panel .fi-dropdown-list-item')].filter((el) => el.getClientRects().length > 0)
        .flatMap((el) => [...el.querySelectorAll('*')].filter((c) => c.scrollWidth > c.clientWidth + 1 && getComputedStyle(c).textOverflow === 'ellipsis').map((c) => c.innerText.trim())));
      say('the ⋯ menu shows every item in full', cut.length === 0, { cut });
      await shot('editor-more');
      await page.keyboard.press('Escape');
      await sleep(200);
    } else say('the ⋯ menu shows its words', false, { error: 'no ⋯ menu' });
    if (core && !phone) {
      // With the saved gradient behind the panel (the default theme), the editor stays readable and in reach.
      await editor();
      await page.locator('.st-tab').nth(TABS.indexOf('background')).click();
      await sleep(300);
      // TH-B6: the editor's text sits on the page's card, not straight on the gradient or picture.
      const under = await behind('.st-edit .st-sec h3');
      say('the editor sits on a card over a gradient', !!under && !['HTML', 'BODY'].includes(under.tag) && !under.image, { under });
      // TH-B7: the title bar over the card is the card's own colour, not a block of the page's plain background.
      const band = await behind('.fi-main .fi-header .fi-header-actions-ctn');
      say('the title bar has the card\'s colour', !!under && !!band && band.bg === under.bg, { band, card: under && under.bg });
      // TH-B14: the editor keeps the same inset from the card's edge as every other page, not 1px.
      const inset = await page.evaluate(() => { const card = document.querySelector('.fi-main-ctn'), h = [...document.querySelectorAll('.st-sec h3')].find((el) => el.offsetParent !== null); return card && h ? Math.round(h.getBoundingClientRect().left - card.getBoundingClientRect().left) : -1; });
      say('the editor keeps an inset from the card\'s edge', inset >= 12, { inset });
      // TH-B6: scrolled to the end, the tabs and the preview are still in sight under the title bar.
      await scrollEditorToEnd();
      await sleep(300);
      say('the tabs stay in sight when the editor scrolls', await onTop(page.locator('.st-tab').first()));
      say('the preview stays in sight when the editor scrolls', await onTop(page.locator('.st-side-head').first()));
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
  for (const [scheme, tabs] of [['dark', ['overview', 'background']], ['light', ['colours']]]) {
    stand = `hub-${scheme}`;
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, colorScheme: scheme, deviceScaleFactor: 2 });
    await context.addInitScript((mode) => { try { localStorage.setItem('theme', mode); } catch (e) {} }, scheme);
    page = await context.newPage();
    try {
      await login();
      await goto('/admin/simplify-themes');
      for (const tab of tabs) {
        if (tab !== 'overview') {
          if (await page.locator('.st-editor[hidden]').count()) await openTheme();
          await page.locator('.st-tab').nth(TABS.indexOf(tab)).click();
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
      const before = await page.locator('.st-card:has(.st-tag.is-everyone)').first().getAttribute('data-theme-card');
      await openTheme('Slate');
      say('a built-in theme opens read-only', await page.locator('fieldset.st-edit[disabled]').count() === 1);
      // TH-B23: a theme that cannot be changed says so above the editor, with Duplicate as the way out, and its
      // controls look locked instead of live.
      const locked = await page.evaluate(() => { const note = document.querySelector('.st-locked'), copy = note && note.querySelector('.st-locked-copy'), part = document.querySelector('.st-edit section:not([style*="display: none"])'); return { note: !!note && note.getBoundingClientRect().height > 0, text: note ? note.innerText.trim().slice(0, 60) : '', copy: !!copy && !copy.disabled, pale: part ? Number(getComputedStyle(part).opacity) : 1 }; });
      say('a built-in theme says it cannot be changed and offers Duplicate', locked.note && locked.text.startsWith('Built in') && locked.copy && locked.pale < 1, locked);
      const said = await page.evaluate(() => (document.body.innerText.match(/Built in: use it as it is/g) || []).length);
      say('the built-in notice is the only place that says it', said === 1, said);
      await page.screenshot({ path: path.join(out, 'd1440-dark-editor-built-in.png') }).catch(() => {});
      await useFor('Everyone');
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
        const h3 = on.querySelector('.ps-card-title-row h3').getBoundingClientRect();
        return { on: look(on), off: look(off), players, title: { width: Math.round(h3.width), height: Math.round(h3.height), text: on.querySelector('h3').textContent }, bg: getComputedStyle(document.body).backgroundColor };
      }, [SERVERS, SERVERS.map((sv, i) => art(sv[5], sv[6], i))]);
      say('Slate: a picture fills its server card, sharp', !!cards.on && cards.on.shown && cards.on.opacity === '1' && cards.on.filter === 'none' && cards.on.fill >= 98 && cards.on.glass.includes('blur'), cards);
      say('Slate: an offline server keeps its picture, greyed', !!cards.off && cards.off.shown && cards.off.filter.includes('grayscale') && cards.off.artwork === 'none', cards.off);
      say('Slate: the player count sits top left, where the icon was', !!cards.players && cards.players.left < 30 && cards.players.top < 30 && cards.players.icon === 'hidden', cards.players);
      say('Slate: no name on the card, the banner shows it (still there for screen readers)', !!cards.title && cards.title.width <= 1 && cards.title.height <= 1 && cards.title.text === 'Enshrouded', cards.title);
      await sleep(800);
      await page.screenshot({ path: path.join(out, `belzebub58-${scheme}.png`) });
      await goto('/admin/simplify-themes');
      await openTheme(before);
      await useFor('Everyone');
    } catch (e) {
      say('run', false, { message: String(e.message).slice(0, 300) });
    }
    await context.close();
  }
}

// The workflows of someone new to the page (23-12): what a button changes shows "Changes made" (TH-B31), a look leaves what
// Easy says stays (TH-B32), a theme opens at its top (TH-B33), Save puts the new look on in one go (TH-B34), a picture in
// Easy counts for light and dark (TH-B35), and on a phone a selected theme shows its buttons (TH-B37).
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
  const discard = async () => { await barButton('Discard').click().catch(() => {}); await settle(500); };
  const state = (fn) => page.evaluate((code) => new Function('s', 'return (' + code + ')(s)')(Alpine.$data(document.querySelector('form.st'))), fn.toString());
  const inSight = (selector) => page.evaluate((sel) => { const r = document.querySelector(sel).getBoundingClientRect(); return r.top >= 0 && r.bottom <= innerHeight; }, selector);
  const headerMenu = async (index, word) => {
    await page.locator('.fi-header .fi-dropdown-trigger').nth(index).click();
    await page.locator(`.fi-dropdown-panel .fi-dropdown-list-item:has-text("${word}"):visible`).first().click();
  };
  try {
    await login();
    await goto('/admin/simplify-themes');
    const everyone = await page.locator('.st-card:has(.st-tag.is-everyone)').first().getAttribute('data-theme-card');
    await selectTheme('Paper');
    if (phone) say('a selected theme shows its buttons (TH-B37)', await inSight('.st-open'));
    await page.locator('.st-usefor').click();
    await page.locator('[data-use="everyone"]').click();
    say('Use for… on the home screen shows Changes made (TH-B31)', await barStays() && await page.locator('[data-use="everyone"]').getAttribute('aria-pressed') === 'true');
    await discard();
    if (phone) return;
    await openTheme('Slate', null);
    say('a theme from the bottom of the list opens at its top (TH-B33)', await state((s) => s.scroller().scrollTop) === 0 && await inSight('.st-locked'));
    await goto('/admin/simplify-themes');
    await openTheme('Paper', null);
    await page.locator('[data-look="Ocean night"]').click();
    say('Pick a look shows Changes made (TH-B31)', await barStays());
    await discard();
    await openTheme('Paper', null);
    await state((s) => { s.data.theme.css = '.mine { color: red; }'; s.data.theme.radius_card = 3; });
    await page.locator('[data-look="Ocean night"]').click();
    await settle(500);
    const look = await state((s) => ({ css: s.data.theme.css, corner: s.data.theme.radius_card, note: s.easyMore(), name: s.data.name }));
    say('a look leaves own CSS and own corners (TH-B32)', look.css === '.mine { color: red; }' && look.corner === 3 && look.note && look.name === 'Paper', look);
    await discard();
    await openTheme('Paper', null);
    await headerMenu(1, 'Reset');
    say('Reset shows Changes made (TH-B31)', await barStays());
    await discard();
    // A picture in Easy: light and dark, and room for another one.
    await openTheme('Paper', null);
    await state((s) => s.uploaded({ image: 987, dark: false, offline: false }));
    await sleep(600);
    const picture = await state((s) => ({ light: [s.data.theme.bg, s.data.theme.image], dark: [s.data.theme.bg_dark, s.data.theme.image_dark], now: s.easyBgNow() }));
    say('a picture in Easy is for light and dark (TH-B35)', picture.now === 'image' && picture.light.join() === 'image,987' && picture.dark.join() === 'image,987' && await page.locator('.st-easy-upload').isVisible(), picture);
    await discard();
    // Another look for this admin: Save, and the panel wears it, with the editor where it was.
    await openTheme('Paper');
    await page.locator('.st-tab').nth(TABS.indexOf('fonts')).click();
    await headerMenu(0, 'Everyone');
    say('Use for… in the editor shows Changes made (TH-B31)', await barStays());
    await Promise.all([page.waitForEvent('load', { timeout: 15000 }).catch(() => {}), barButton('Save').click()]);
    say('Save says so after the page came back', await savedNow());
    const kept = await page.evaluate(() => ({ name: document.querySelector('#st-name').value, open: !document.querySelector('.st-editor').hidden, level: document.querySelector('.st-levels [aria-pressed="true"]')?.dataset.level, tab: [...document.querySelectorAll('.st-tab')].findIndex((t) => t.getAttribute('aria-selected') === 'true'), styles: document.querySelectorAll('style#simplify-themes').length }));
    const worn = await page.evaluate(() => document.querySelector('style#simplify-themes')?.textContent.includes(Alpine.$data(document.querySelector('form.st')).data.theme.light.accent));
    say('Save puts the new look on the panel and keeps the editor where it was (TH-B34)', kept.open && kept.name === 'Paper' && kept.level === 'advanced' && kept.tab === TABS.indexOf('fonts') && kept.styles === 1 && worn, { ...kept, worn });
    await goto('/admin/simplify-themes');
    await openTheme(everyone, null);
    await useFor('Everyone');
  } catch (e) {
    say('run', false, { message: String(e.message).slice(0, 300) });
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
