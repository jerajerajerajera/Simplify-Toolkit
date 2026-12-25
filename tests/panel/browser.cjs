// Browser check of Toolkit's pages inside Simplify (checks.yml, job browser): a real browser logs in to a seeded panel
// (Simplify's audit seed) and opens a server's Settings page on a computer (1440 and 1100 wide) and a phone (390), and
// checks what the HTTP smoke cannot see:
// - the title and subtitle stand in one row with the buttons (ADDONS.md, "Page head"), not under an empty bar; in
//   Simplify's one page style (html.ps-page, V73) that is so on a phone, and on a computer a server page shows no title:
//   there the buttons stand on the line of the parts (General, Game, Software …);
// - nothing makes the page scroll sideways (P-7);
// - the server icon's buttons stand under a label, not as a loose icon;
// - on a phone, the quick commands of a Minecraft console sit just above the command line, clear of the console's
//   title row;
// - on every screen, nothing of the Settings page or the Plugins page sticks out of the screen (TK-B6, TK-B7: on a
//   phone the Install buttons and the Minecraft fields did, in a box that is cut off instead of scrolled, so "nothing
//   scrolls sideways" does not see it);
// - in Settings › Plugins › Toolkit, an egg's player count chosen in its Edit window shows "Changes made",
//   and Simplify's Save stores it (TK-B11: Apply alone left no change to save, so the choice was lost);
// - every item in the Settings page's list of sections brings its section to the top, and an address with
//   #settings-… opens at that section (TK-B27: the sections had no anchor, so the items did nothing).
// Writes a screenshot per screen to --out. The last line says "All steps passed" or lists the failures.
// node tests/panel/browser.cjs --base http://127.0.0.1:8001 --urls panel/urls.json --out result
const fs = require('fs'), path = require('path');
const { chromium } = require('playwright');
const arg = (n, d) => { const i = process.argv.indexOf('--' + n); return i > 0 ? process.argv[i + 1] : d; };
const base = arg('base', 'http://127.0.0.1:8001'), out = arg('out', 'result');
const urls = JSON.parse(fs.readFileSync(arg('urls'), 'utf8'));
const EMAIL = 'demo@example.com', PASSWORD = 'DemoPassword123!'; // the audit's seed.php
const SERVER = 'Survival SMP', OTHER = 'Creative Builds';
fs.mkdirSync(out, { recursive: true });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const failures = [];
let page, stand;
let backErrors = null; // while the back step runs: the errors of Simplify's own lists, see quickCommands()

const say = (step, ok, detail) => {
  console.log(`${ok ? 'PASS' : 'FAIL'} ${stand} ${step}${detail ? ' ' + JSON.stringify(detail) : ''}`);
  if (!ok) failures.push(`${stand} ${step}`);
};
const settle = async (ms = 800) => { await page.waitForLoadState('networkidle', { timeout: 12000 }).catch(() => {}); await sleep(ms); };
const goto = async (url) => { await page.goto(url.startsWith('http') ? url : base + url, { waitUntil: 'domcontentloaded' }); await settle(); };

async function login() {
  await goto('/login');
  await page.fill('#form\\.login', EMAIL);
  await page.fill('#form\\.password', PASSWORD);
  await page.click('button[type="submit"]');
  await page.waitForURL((u) => !u.pathname.includes('/login'), { timeout: 30000 }).catch(() => {});
  await settle();
  if (page.url().includes('/login')) throw new Error('login failed');
}

// What the page shows, measured in the browser.
const measure = () => page.evaluate(() => {
  const box = (el) => { if (!el) return null; const r = el.getBoundingClientRect(); return { top: Math.round(r.top), bottom: Math.round(r.bottom), left: Math.round(r.left), right: Math.round(r.right) }; };
  const name = (el) => el.tagName.toLowerCase() + (el.id ? '#' + el.id : '') + [...el.classList].slice(0, 4).map((c) => '.' + c).join('');
  const shown = (el) => !!el && el.getClientRects().length > 0 && getComputedStyle(el).visibility !== 'hidden';
  const form = document.querySelector('form.tk-settings');
  // The page style has the title in the page's own header; before it, it was the heading of Toolkit's section.
  const pageStyle = document.documentElement.classList.contains('ps-page');
  const pageTitle = document.querySelector('.fi-header .fi-header-heading');
  const title = pageStyle ? pageTitle : form && form.querySelector('.fi-section-header-heading');
  const parts = form && form.querySelector('.tk-settings-contents');
  // The words themselves (the heading is a block as wide as the card): the title and the subtitle under it.
  const words = (el) => { if (!el) return null; const range = document.createRange(); range.selectNodeContents(el); const r = range.getBoundingClientRect(); return { top: Math.round(r.top), bottom: Math.round(r.bottom), left: Math.round(r.left), right: Math.round(r.right) }; };
  const subtitle = form && form.querySelector('.fi-section-header-description');
  const actions = [...document.querySelectorAll('.fi-header-actions-ctn')].find(shown) || null;
  // Every box in the page's content that can scroll sideways and does, with what sticks out of it.
  const sideways = [];
  for (const el of [document.documentElement, ...document.querySelectorAll('.fi-main, .fi-main *')]) {
    const style = getComputedStyle(el);
    const scrolls = el === document.documentElement || ['auto', 'scroll'].includes(style.overflowX);
    if (!scrolls || el.scrollWidth <= el.clientWidth + 1 || el.closest('.tk-settings-contents, .tk-command, .fi-modal, .fi-dropdown-panel, .fi-ta-content')) continue;
    const edge = el.getBoundingClientRect().left + el.clientWidth;
    const out = [...el.querySelectorAll('*')].filter((child) => shown(child) && child.getBoundingClientRect().right > edge + 1).slice(-3).map((child) => ({ el: name(child), right: Math.round(child.getBoundingClientRect().right), edge: Math.round(edge) }));
    sideways.push({ el: name(el), scrollWidth: el.scrollWidth, clientWidth: el.clientWidth, out });
  }
  // The server icon's upload button (Pelican's UploadIcon) and the label of the field it stands in.
  const upload = [...document.querySelectorAll('form.tk-settings button')].find((b) => shown(b) && /icon/i.test((b.getAttribute('x-tooltip') || '') + (b.getAttribute('aria-label') || '') + (b.getAttribute('title') || '')));
  const field = upload && upload.closest('.tk-settings-icon-field');
  return { pageStyle, titleShown: shown(title), partsBox: box(parts), title: title ? title.textContent.trim() : null, titleBox: words(title), subtitleBox: words(subtitle), actionsBox: box(actions), sideways, upload: !!upload, iconLabel: field ? (field.querySelector('.tk-settings-icon-label')?.textContent.trim() || '') : null };
});

// What is cut off on the right of the page's content: wider than the content card or the screen, and not inside a box
// that scrolls sideways. "Nothing scrolls sideways" does not see such a part, because a cut-off box does not scroll.
const outside = () => page.evaluate(() => {
  const shown = (el) => el.getClientRects().length > 0 && getComputedStyle(el).visibility !== 'hidden';
  const main = document.querySelector('.fi-main');
  const edge = Math.min(main ? main.getBoundingClientRect().right : window.innerWidth, window.innerWidth);
  const scrolls = (el) => { for (let up = el.parentElement; up && up !== main; up = up.parentElement) { if (['auto', 'scroll'].includes(getComputedStyle(up).overflowX)) return true; } return false; };
  return [...document.querySelectorAll('.fi-main .fi-section, .fi-main button, .fi-main input, .fi-main select')]
    .filter((el) => shown(el) && !el.closest('.fi-modal, .fi-dropdown-panel') && el.getBoundingClientRect().right > edge + 1 && !scrolls(el))
    .slice(0, 5).map((el) => ({ el: el.tagName.toLowerCase() + [...el.classList].slice(0, 2).map((c) => '.' + c).join(''), text: (el.innerText || '').trim().slice(0, 20), right: Math.round(el.getBoundingClientRect().right), edge: Math.round(edge) }));
});

async function run(browser, viewport) {
  stand = viewport.name;
  const context = await browser.newContext({ viewport: { width: viewport.width, height: viewport.height }, colorScheme: 'dark', deviceScaleFactor: 1 });
  page = await context.newPage();
  page.on('pageerror', (e) => {
    const message = String(e.message).slice(0, 200);
    if (backErrors && CORE_LISTS.test(message)) return void backErrors.push(message);
    say('page error', false, { message });
  });
  await login();
  const entry = (urls.server[SERVER] || []).find((e) => e.class === 'Simplify\\Toolkit\\Filament\\Server\\Pages\\ServerSettings');
  say('the seed has the Settings page of a Minecraft server', !!entry, { server: SERVER });
  if (!entry) return context.close();
  await goto(entry.url);
  await page.screenshot({ path: path.join(out, `${stand}-settings.png`) }).catch(() => {});
  // A small copy in the log as well, to look at without downloading the artifact.
  const small = await page.screenshot({ type: 'jpeg', quality: 45 }).catch(() => null);
  if (small) console.log(`SHOT ${stand} ${small.toString('base64')}`);
  const m = await measure();
  console.log(`INFO ${stand} ${JSON.stringify(m)}`);
  const sameRow = (a, b) => !!a && !!b && b.bottom > b.top && a.bottom > a.top && a.top < b.bottom && b.top < a.bottom;
  if (m.pageStyle && viewport.width > 600) {
    say('a server page shows no title on a computer', !m.titleShown, { title: m.titleBox });
    say('the buttons stand on the line of the parts', sameRow(m.partsBox, m.actionsBox), { parts: m.partsBox, buttons: m.actionsBox });
  } else say('the title stands in one row with the buttons', m.titleShown && sameRow(m.titleBox, m.actionsBox), { title: m.titleBox, buttons: m.actionsBox });
  const clear = (text) => !text || text.right <= m.actionsBox.left || text.bottom <= m.actionsBox.top || text.top >= m.actionsBox.bottom;
  if (m.titleBox && m.actionsBox) say('the buttons do not cover the title or subtitle', clear(m.titleBox) && clear(m.subtitleBox), { title: m.titleBox, subtitle: m.subtitleBox, buttons: m.actionsBox });
  say('nothing scrolls sideways', m.sideways.length === 0, m.sideways.slice(0, 3));
  const cut = await outside();
  say('nothing of the Settings page sticks out of the screen', cut.length === 0, cut);
  say('the server icon has a label', !m.upload || !!m.iconLabel, { label: m.iconLabel });
  await sectionList(entry.url);
  await pluginsPage();
  if (stand === 'phone390') await quickCommands();
  if (stand === 'd1440') await playerCounts();
  await context.close();
}

// Settings shows one part at a time: each item of the list shows its part, and only that part (TK-B27, five parts).
// An address with #settings-… opens the part of that section, at that section.
async function sectionList(url) {
  const parts = await page.$$eval('.tk-settings-contents a', (as) => as.map((a) => a.dataset.tkPartLink));
  say('the Settings page lists its parts', parts.length >= 3, { parts });
  const wrong = [];
  for (const part of [...parts.slice(1), parts[0]]) {
    const link = page.locator(`.tk-settings-contents a[data-tk-part-link="${part}"]`);
    await link.scrollIntoViewIfNeeded().catch(() => {});
    await link.click();
    await sleep(500);
    const shown = await page.$$eval('.tk-settings-body [data-tk-section]', (els) => els.filter((el) => el.offsetParent !== null).map((el) => el.dataset.tkPart));
    const marked = await link.evaluate((a) => a.classList.contains('is-open'));
    if (shown.length === 0 || shown.some((p) => p !== part) || !marked) wrong.push({ part, shown, marked });
  }
  say('every item of the list shows its part and only that part', wrong.length === 0, wrong);
  const sections = await page.$$eval('.tk-settings-body [data-tk-section]', (els) => els.map((el) => ({ id: el.dataset.tkSection, part: el.dataset.tkPart })));
  const last = sections[sections.length - 1];
  if (last) {
    // A new page load, as Minecraft's old address and Simplify's links do: first another page.
    await goto('/');
    await goto(`${url}#${last.id}`);
    await sleep(900);
    const box = await page.evaluate((id) => {
      const el = document.querySelector(`[data-tk-section="${id}"]`);
      if (!el || el.offsetParent === null) return null;
      const r = el.getBoundingClientRect();
      return { top: Math.round(r.top), height: innerHeight };
    }, last.id);
    say('an address with #settings-… opens the part of that section, at that section', !!box && box.top > -2 && box.top < box.height - 40, { last, box });
  }
}

async function pluginsPage() {
  const entry = (urls.server[SERVER] || []).find((e) => e.class === 'Simplify\\Toolkit\\Filament\\Server\\Pages\\Packages');
  say('the seed has the Plugins page of a Minecraft server', !!entry, { server: SERVER });
  if (!entry) return;
  await goto(entry.url);
  await sleep(2500); // the lists load after the page (wire:init)
  await page.screenshot({ path: path.join(out, `${stand}-plugins.png`) }).catch(() => {});
  const cut = await outside();
  say('nothing of the Plugins page sticks out of the screen', cut.length === 0, cut);
}

// The loop names of the lists (x-for) in Simplify's frame and server page; on the console page Toolkit has no list.
// Livewire puts such a list back as text on back and forward, and Alpine then reads its rows without their loop. That is
// Simplify's, not Toolkit's: in the back step these are counted and shown (INFO); any other error still fails.
const CORE_LISTS = /^(item|metric|group|order|step|color|t|badge|index|choice) is not defined$/;

async function quickCommandWorks(step) {
  const result = await page.evaluate(() => {
    const rows = document.querySelectorAll('#terminal > .tk-quick-commands');
    const input = document.getElementById('send-command');
    if (!rows.length || !input) return { rows: rows.length, input: !!input };
    input.value = '';
    rows[0].querySelector('button').click();
    const value = input.value;
    input.value = '';
    input.dispatchEvent(new Event('input', { bubbles: true }));
    return { rows: rows.length, input: true, value };
  });
  say(step, result.rows === 1 && !!result.value, { url: page.url(), ...result });
}

async function quickCommands() {
  await goto(urls.servers[SERVER]);
  await page.waitForSelector('#terminal > .tk-quick-commands', { timeout: 15000 }).catch(() => {});
  await sleep(500);
  await page.screenshot({ path: path.join(out, `${stand}-console.png`) }).catch(() => {});
  const small = await page.screenshot({ type: 'jpeg', quality: 45 }).catch(() => null);
  if (small) console.log(`SHOT ${stand}-console ${small.toString('base64')}`);
  const m = await page.evaluate(() => {
    const box = (el) => { if (!el) return null; const r = el.getBoundingClientRect(); return { top: Math.round(r.top), bottom: Math.round(r.bottom), left: Math.round(r.left), right: Math.round(r.right) }; };
    const input = document.getElementById('send-command');
    return {
      row: box(document.querySelector('#terminal > .tk-quick-commands')),
      title: box(document.querySelector('#terminal > .ps-console-title')),
      terminal: box(document.getElementById('terminal')),
      line: box(input && (input.closest('div:has(> #send-command)') || input)),
    };
  });
  console.log(`INFO ${stand} console ${JSON.stringify(m)}`);
  say('a Minecraft console has quick commands', !!m.row, m);
  if (!m.row) return;
  say('the quick commands keep clear of the console title', !m.title || m.row.top >= m.title.bottom, { row: m.row, title: m.title });
  await quickCommandWorks('a quick command goes into the command line');
  // TK-B34: Pelican 1.0.1 empties the console's box before it opens the console, also after back and forward. There the
  // page comes back as text, so the row must be there and its buttons must work again.
  backErrors = [];
  await page.evaluate((url) => window.Livewire.navigate(url), urls.servers[OTHER]);
  await page.waitForURL((u) => u.href.startsWith(new URL(urls.servers[OTHER], base).href), { timeout: 15000 }).catch(() => {});
  await settle();
  await page.goBack().catch(() => {});
  await page.waitForURL((u) => u.href.startsWith(new URL(urls.servers[SERVER], base).href), { timeout: 15000 }).catch(() => {});
  await settle(1500);
  await quickCommandWorks('a quick command still works after going back to the console');
  console.log(`INFO ${stand} ${backErrors.length} errors of Simplify's own lists after going back`);
  backErrors = null;
  say('the quick commands sit just above the command line', !!m.line && m.row.bottom <= m.line.top + 1 && m.line.top - m.row.bottom <= 2 && m.row.top >= m.terminal.top, { row: m.row, line: m.line });
}

// TK-B11: Edit an egg's player count in Settings › Plugins › Toolkit, Apply, then Simplify's own Save; after a reload the
// choice is still there. Switches between Off and Automatic, so it never needs a port.
async function playerCounts() {
  const settings = (urls.admin || []).find((e) => e.class === 'Simplify\\Core\\Filament\\Admin\\Pages\\Settings');
  say('the seed has Simplify settings', !!settings);
  if (!settings) return;
  const url = settings.url + (settings.url.includes('?') ? '&' : '?') + 'tab=addons&addon=simplify-toolkit';
  const SEL = '[data-simplify-unsaved*="eggCounts"]';
  const counts = () => page.evaluate((sel) => {
    const el = document.querySelector(sel)?.closest('[wire\\:id]');
    return el && window.Livewire ? JSON.parse(JSON.stringify(window.Livewire.find(el.getAttribute('wire:id')).get('eggCounts'))) : null;
  }, SEL);
  await goto(url);
  await page.waitForSelector(SEL + ' .tk-counts-edit button', { timeout: 15000 }).catch(() => {});
  const before = await counts();
  // Player counts is folded on the settings (V72): open it first.
  const fold = page.locator('.fi-section.fi-collapsed').filter({ has: page.locator('.tk-counts') }).first();
  if (await fold.count()) await fold.locator('.fi-section-header').first().click();
  await settle(300);
  const row = page.locator(SEL + ' .tk-counts tbody tr').filter({ has: page.locator('.tk-counts-edit button') }).first();
  const name = ((await row.locator('.tk-counts-name').textContent().catch(() => '')) || '').trim();
  say('Toolkit\'s player counts have an egg to edit', !!before && !!name, { name });
  if (!before || !name) return;
  await row.locator('.tk-counts-edit button').click();
  const modal = page.locator('.fi-modal-window:visible').last();
  await modal.waitFor({ timeout: 10000 }).catch(() => {});
  await settle(300);
  // The protocol through Livewire, as the window's select sets it (a native or a Filament select alike).
  const want = await page.evaluate(async (sel) => {
    const wire = window.Livewire.find(document.querySelector(sel).closest('[wire\\:id]').getAttribute('wire:id'));
    const next = wire.get('mountedActions.0.data.protocol') === 'off' ? 'automatic' : 'off';
    await wire.set('mountedActions.0.data.protocol', next);
    return next;
  }, SEL).catch((e) => say('the Edit window has a protocol', false, { error: String(e.message).slice(0, 200) }));
  if (!want) return;
  await settle(300);
  await modal.locator('.fi-modal-footer button[type="submit"], .fi-modal-footer-actions button').first().click();
  await settle(1200);
  await page.screenshot({ path: path.join(out, `${stand}-player-counts.png`) }).catch(() => {});
  const bar = await page.evaluate(() => { const b = document.querySelector('.s-unsaved'); return !!b && !b.hidden && b.getClientRects().length > 0; });
  say('Apply in the Edit window shows "Changes made"', bar, { egg: name, protocol: want });
  if (bar) {
    await page.click('.s-unsaved .s-unsaved-btn.is-primary');
    await settle(1500);
  }
  await goto(url);
  await page.waitForSelector(SEL, { timeout: 15000 }).catch(() => {});
  const after = await counts();
  const changed = Object.keys(after || {}).filter((key) => (after[key]?.protocol) !== (before[key]?.protocol));
  say('Simplify\'s Save stores the egg\'s player count', changed.length === 1 && after[changed[0]].protocol === want, { egg: name, want, changed });
}

(async () => {
  const browser = await chromium.launch();
  try {
    for (const viewport of [{ name: 'd1440', width: 1440, height: 900 }, { name: 'd1100', width: 1100, height: 640 }, { name: 'phone390', width: 390, height: 844 }]) {
      await run(browser, viewport).catch((e) => say('run', false, { error: String(e.message).slice(0, 300) }));
    }
  } finally {
    await browser.close();
  }
  console.log(failures.length ? `FAIL ${failures.length}: ${failures.join(', ')}` : 'All steps passed');
})();
