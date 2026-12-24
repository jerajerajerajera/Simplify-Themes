// Theme look check (release thread, one-off): screenshots of the same screens, for one theme, in dark and light,
// on a computer and a phone. node shots.cjs --base http://127.0.0.1:8001 --out dir
const { chromium } = require('playwright');
const fs = require('fs');
const arg = (n, d) => { const i = process.argv.indexOf('--' + n); return i > -1 ? process.argv[i + 1] : d; };
const base = arg('base', 'http://127.0.0.1:8001');
const out = arg('out', 'shots');
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const stands = { desk: { viewport: { width: 1440, height: 900 } }, phone: { viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, deviceScaleFactor: 1 } };
(async () => {
  fs.mkdirSync(out, { recursive: true });
  const browser = await chromium.launch();
  for (const [stand, opts] of Object.entries(stands)) {
    for (const mode of ['dark', 'light']) {
      const ctx = await browser.newContext({ ...opts, colorScheme: mode, reducedMotion: 'reduce' });
      await ctx.addInitScript((t) => { try { localStorage.setItem('pelicanSimplify.theme', t); localStorage.setItem('theme', t); } catch {} }, mode);
      const page = await ctx.newPage();
      const go = async (u) => { for (let i = 0; i < 3; i++) { try { await page.goto(u, { waitUntil: 'domcontentloaded', timeout: 45000 }); return; } catch (e) { if (i === 2) throw e; await sleep(2000); } } };
      await go(base + '/login');
      await page.fill('#form\\.login', 'demo@example.com'); await page.fill('#form\\.password', 'DemoPassword123!');
      await page.keyboard.press('Enter');
      await page.waitForURL((u) => !u.pathname.includes('/login'), { timeout: 30000 }).catch(() => {});
      await go(base + '/simplify'); await sleep(3000);
      const server = await page.evaluate(() => { const a = [...document.querySelectorAll('a[href*="/server/"]')].map((x) => x.getAttribute('href')); return a[0] || null; });
      const pages = [['overview', '/simplify'], ['server', server], ['account', '/profile'], ['admin-health', '/admin/health'], ['admin-servers', '/admin/servers'], ['admin-settings', '/admin/settings'], ['admin-users', '/admin/users'], ['admin-themes', '/admin/themes'], ['files', server && server + '/files'], ['settings', server && server + '/settings']];
      for (const [id, url] of pages) {
        if (!url) continue;
        try {
          await go(new URL(url, base).href);
          await page.waitForLoadState('networkidle', { timeout: 8000 }).catch(() => {});
          await page.addStyleTag({ content: '*,*::before,*::after{animation:none!important;transition:none!important;caret-color:transparent!important}' }).catch(() => {});
          await sleep(2500);
          for (let k = 0; k < 2; k++) { try { await page.screenshot({ path: `${out}/${stand}-${mode}-${id}.png`, timeout: 90000, animations: 'disabled', caret: 'hide' }); break; } catch (e) { if (k === 1) throw e; await page.reload({ waitUntil: 'domcontentloaded' }).catch(() => {}); await sleep(4000); } }
          console.log('shot', out, stand, mode, id, page.url());
        } catch (e) { console.log('failed', stand, mode, id, e.message.split('\n')[0]); }
      }
      await ctx.close();
      await sleep(13000); // Pelican: at most 5 logins a minute
    }
  }
  await browser.close();
})();
