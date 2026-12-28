// Phase 44.1 browser checks (Edge headless), updated in phase 57 (brand strip restored), at 1440, 390 and 320: on every
// customer page the header starts with the brand strip (top 0, background #121418, one line, the navbar right under it),
// scroll-padding-top = the header height, the content starts below the header, no sideways overflow; the "Sản phẩm" and "Tài khoản" menus (1440), ☰ and "Sản phẩm" inside it (390) and the chat box
// still open; the header still hides on scrolling down and comes back on scrolling up; no console error.
// Run by: php tests/storefront-top.php --isolated --browser. Optional MOTOPARTS_P441_SHOTS=<dir> (and
// MOTOPARTS_P441_PREFIX, default "sau") saves the top of the home page at 1440 and 390 first, before any check, so the
// same run on the old code gives the "before" pictures.
import {spawn} from 'node:child_process';
import {mkdtemp, readFile, writeFile, rm, mkdir} from 'node:fs/promises';
import {tmpdir} from 'node:os';
import {join} from 'node:path';
const base = process.env.MOTOPARTS_UI_BASE_URL; if (!base || !base.startsWith('http://127.0.0.1:')) throw Error('Use isolated PHP test runner');
const pages = JSON.parse(process.env.MOTOPARTS_P441_PAGES || '[]');
const shots = process.env.MOTOPARTS_P441_SHOTS || '';
const prefix = process.env.MOTOPARTS_P441_PREFIX || 'sau';
if (shots) await mkdir(shots, {recursive: true});
const profile = await mkdtemp(join(tmpdir(), 'motoparts-p441-'));
const edge = spawn('C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', ['--headless=new', '--remote-debugging-port=0', '--remote-debugging-address=127.0.0.1', '--no-first-run', '--hide-scrollbars', `--user-data-dir=${profile}`, 'about:blank'], {stdio: 'ignore', windowsHide: true});
const delay = ms => new Promise(resolve => setTimeout(resolve, ms));
let ws, count = 0;
const check = (ok, label) => { if (!ok) throw Error('FAIL: ' + label); count++; console.log('PASS: ' + label); };
try {
  let port;
  for (let i = 0; i < 100; i++) { try { port = (await readFile(join(profile, 'DevToolsActivePort'), 'utf8')).split('\n')[0]; break; } catch { await delay(100); } }
  const target = await (await fetch(`http://127.0.0.1:${port}/json/new?about:blank`, {method: 'PUT'})).json();
  ws = new WebSocket(target.webSocketDebuggerUrl);
  await new Promise((resolve, reject) => { ws.onopen = resolve; ws.onerror = reject; });
  let id = 0; const pending = new Map(); const problems = [];
  ws.onmessage = event => { const m = JSON.parse(event.data);
    if (m.method === 'Runtime.exceptionThrown') problems.push('exception ' + (m.params.exceptionDetails.exception?.description || m.params.exceptionDetails.text));
    if (m.method === 'Runtime.consoleAPICalled' && m.params.type === 'error') problems.push('console.error ' + m.params.args.map(a => a.value).join(' '));
    if (pending.has(m.id)) { const p = pending.get(m.id); pending.delete(m.id); m.error ? p.reject(Error(m.error.message)) : p.resolve(m.result); } };
  const send = (method, params = {}) => new Promise((resolve, reject) => { const key = ++id; pending.set(key, {resolve, reject}); ws.send(JSON.stringify({id: key, method, params})); });
  const evaluate = async expression => { const r = await send('Runtime.evaluate', {expression, returnByValue: true, awaitPromise: true}); if (r.exceptionDetails) throw Error(r.exceptionDetails.text + ': ' + expression); return r.result.value; };
  await send('Page.enable'); await send('Runtime.enable');
  const size = width => send('Emulation.setDeviceMetricsOverride', {width, height: width <= 576 ? 844 : 700, deviceScaleFactor: 1, mobile: false});
  const go = async (path, user) => {
    await send('Page.navigate', {url: base + 'p441-session.php?id=' + user}); await delay(250);
    await send('Page.navigate', {url: base + path});
    for (let n = 0; n < 300; n++) { if (await evaluate(`document.readyState==='complete'`)) break; await delay(100); }
    await evaluate(`Promise.race([Promise.all([...document.images].map(i=>{i.loading='eager';return i.complete?1:new Promise(r=>{i.addEventListener('load',r);i.addEventListener('error',r);});})),
      new Promise(r=>setTimeout(r,5000))]).then(()=>document.fonts.ready).then(()=>true)`);
    await evaluate(`scrollTo({top:0,behavior:'instant'}),1`); await delay(200);
  };
  const click = async selector => {
    const p = await evaluate(`(()=>{const r=document.querySelector(${JSON.stringify(selector)}).getBoundingClientRect();return {x:r.left+r.width/2,y:r.top+r.height/2};})()`);
    for (const type of ['mouseMoved', 'mousePressed', 'mouseReleased']) await send('Input.dispatchMouseEvent', {type, x: p.x, y: p.y, button: 'left', clickCount: 1});
    await delay(500);
  };

  // Report pictures first (before any check), so they also come out on the old code.
  if (shots) for (const width of [1440, 390]) {
    await size(width); await go('index.php', 2);
    const r = await send('Page.captureScreenshot', {format: 'png'});
    await writeFile(join(shots, `${prefix}-dau-trang-${width}.png`), Buffer.from(r.data, 'base64'));
  }

  for (const width of [1440, 390, 320]) {
    await size(width);
    const bad = [];
    for (const [user, path] of pages) {
      await go(path, user);
      const s = await evaluate(`(()=>{const h=document.querySelector('header.storefront-header'),b=h&&h.querySelector('.brand-strip'),n=h&&h.querySelector('nav.navbar'),sp=b&&b.querySelector('span'),m=document.querySelector('main');
        const line=sp?parseFloat(getComputedStyle(sp).lineHeight)||sp.offsetHeight:0;
        return {header:h?Math.round(h.getBoundingClientRect().top):null,strip:b?Math.round(b.getBoundingClientRect().top):null,first:!!h&&h.children.length===2&&h.firstElementChild===b&&h.lastElementChild===n,
          nav:n&&b?Math.round(n.getBoundingClientRect().top-b.getBoundingClientRect().bottom):null,bg:b?getComputedStyle(b).backgroundColor:null,
          text:!!b&&b.textContent.replace(/[ \\n\\t\\r]+/g,' ').trim().startsWith('MOTO <PARTS> & CO Chăm xe mỗi ngày'),oneLine:!!sp&&sp.getClientRects().length===1&&sp.offsetHeight<=line*1.5&&b.offsetHeight<40,
          pad:getComputedStyle(document.documentElement).scrollPaddingTop===h.offsetHeight+'px',below:!!m&&Math.round(m.getBoundingClientRect().top)>=Math.round(h.getBoundingClientRect().bottom),
          fits:document.documentElement.scrollWidth<=document.documentElement.clientWidth};})()`);
      if (!(s.header === 0 && s.strip === 0 && s.first && s.nav === 0 && s.bg === 'rgb(18, 20, 24)' && s.text && s.oneLine && s.pad && s.below && s.fits)) bad.push(path + ' ' + JSON.stringify(s));
    }
    check(bad.length === 0, `${width}: ${pages.length} customer pages: brand strip on top (#121418, one line), navbar right under it; scroll-padding-top = header height; content below the header; no overflow` + (bad.length ? ' — ' + bad.join('; ') : ''));

    // Menus, chat and the hide-on-scroll header on the catalog.
    await go('pages/products.php', 2);
    const open = sel => evaluate(`(()=>{const m=document.querySelector(${JSON.stringify(sel)});if(!m)return false;const r=m.getBoundingClientRect();return m.classList.contains('show')&&r.height>0&&r.top>=0;})()`);
    if (width === 1440) {
      await click('#navbar-products-toggle');
      check(await open('#navbar-products-menu'), `${width}: "Sản phẩm" opens its menu below the navbar`);
      await click('main h1'); await delay(300);
      await click('#customer-account-toggle');
      check(await open('#customer-account-menu'), `${width}: "Tài khoản" opens its menu`);
      await click('main h1'); await delay(300);
    } else {
      await click('.navbar-toggler');
      check(await open('#mainNavbar'), `${width}: ☰ opens the collapsed menu`);
      await click('#navbar-products-toggle');
      check(await open('#navbar-products-menu'), `${width}: "Sản phẩm" opens inside the ☰ menu`);
      await evaluate(`(()=>{bootstrap.Collapse.getOrCreateInstance(document.querySelector('#mainNavbar')).hide();return 1;})()`); await delay(500);
    }
    await evaluate('document.activeElement?.blur(),1');
    const fits = await evaluate('document.documentElement.scrollWidth<=document.documentElement.clientWidth');
    await click('.chat-launcher');
    const chat = await evaluate(`(()=>{const p=document.querySelector('.chat-panel');return !!p&&!p.hidden&&p.getBoundingClientRect().height>0;})()`);
    check(chat && fits, `${width}: the chat box opens; no overflow after the menus`);
    await click('.chat-launcher');
    await evaluate('document.activeElement?.blur(),1');
    const header = `(()=>{const h=document.querySelector('.storefront-header').getBoundingClientRect();return {top:Math.round(h.top),bottom:Math.round(h.bottom)};})()`;
    await evaluate(`scrollTo({top:1000,behavior:'instant'}),1`); await delay(450);
    const down = await evaluate(header);
    await evaluate(`scrollBy({top:-20,behavior:'instant'}),1`); await delay(450);
    const up = await evaluate(header);
    // The strip and the navbar move together (one sticky header): hidden after scrolling down, back after 20px up.
    const stripTop = await evaluate(`Math.round(document.querySelector('.brand-strip').getBoundingClientRect().top)`);
    check(down.bottom <= 0 && up.top === 0 && stripTop === 0, `${width}: the header (strip + navbar) hides after scrolling down 1000px and comes back after 20px up`);
  }
  // Admin keeps its own layout.
  await size(1440); await go('admin/index.php', 1);
  check(await evaluate(`!document.querySelector('.storefront-header') && !!document.querySelector('.app-header')`), 'Admin: its own header, unchanged');
  check(problems.length === 0, 'No console error or exception: ' + JSON.stringify(problems));
  console.log(`Completed ${count} storefront top browser checks`);
} finally {
  try { ws?.close(); } catch {}
  edge.kill();
  await delay(300);
  await rm(profile, {recursive: true, force: true}).catch(() => {});
}
