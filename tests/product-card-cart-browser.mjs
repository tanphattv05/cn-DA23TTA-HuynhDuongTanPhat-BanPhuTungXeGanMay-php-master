// Phase 42.1 browser checks (Edge headless): on the catalog, the home page "Sản phẩm mới" and favorites the cards of
// one row have the same height; since phase 42.2 they have no cart button and no extra space at the bottom;
// no sideways overflow at 1440 and 390; the product page has no "Quay lại sản phẩm"; no console error.
// Run by: php tests/product-card-cart.php --isolated --browser. Optional MOTOPARTS_P421_SHOTS=<dir> saves the report
// screenshots (purchase block desktop + mobile, catalog, home "Sản phẩm mới", favorites).
import {spawn} from 'node:child_process';
import {mkdtemp, readFile, writeFile, rm, mkdir} from 'node:fs/promises';
import {tmpdir} from 'node:os';
import {join} from 'node:path';
const base = process.env.MOTOPARTS_UI_BASE_URL; if (!base || !base.startsWith('http://127.0.0.1:')) throw Error('Use isolated PHP test runner');
const shots = process.env.MOTOPARTS_P421_SHOTS || '';
if (shots) await mkdir(shots, {recursive: true});
const profile = await mkdtemp(join(tmpdir(), 'motoparts-p421-'));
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
  const go = async (path, user, test) => {
    await send('Page.navigate', {url: base + 'p421-session.php?id=' + user}); await delay(250);
    await send('Page.navigate', {url: base + path});
    for (let n = 0; n < 300; n++) { if (await evaluate(`document.readyState==='complete' && (${test})`)) break; await delay(100); }
    // Lazy photos below the fold never load on their own: load them now (test page only), wait at most 5 s.
    await evaluate(`Promise.race([Promise.all([...document.images].map(i=>{i.loading='eager';return i.complete?1:new Promise(r=>{i.addEventListener('load',r);i.addEventListener('error',r);});})),
      new Promise(r=>setTimeout(r,5000))]).then(()=>document.fonts.ready).then(()=>true)`);
  };
  const shot = async (name, clipSelector) => {
    if (!shots) return;
    let params = {format: 'png'};
    if (clipSelector) {
      const c = await evaluate(`(()=>{const e=document.querySelector(${JSON.stringify(clipSelector)});const r=e.getBoundingClientRect();return {x:Math.max(0,r.left+scrollX-16),y:Math.max(0,r.top+scrollY-16),width:Math.min(innerWidth,r.width+32),height:r.height+32};})()`);
      params = {format: 'png', captureBeyondViewport: true, clip: {...c, scale: 1}};
    }
    const r = await send('Page.captureScreenshot', params);
    await writeFile(join(shots, name + '.png'), Buffer.from(r.data, 'base64'));
  };
  // Phase 42.2: the cards have no cart button; measured: card height per row, the space under the last line (stock)
  // of the tallest card, buttons other than the heart, names, overflow.
  const rowsState = scope => String.raw`(()=>{const cards=[...document.querySelectorAll(${JSON.stringify(scope)} + ' .product-card')];
    return {fits:document.documentElement.scrollWidth<=document.documentElement.clientWidth,cards:cards.map(card=>{const body=card.querySelector('.card-body'),c=card.getBoundingClientRect(),
      n=card.querySelector('.product-card-name-link'),lh=parseFloat(getComputedStyle(n).lineHeight);
      return {top:Math.round(c.top),bottom:c.bottom,right:c.right,space:c.bottom-card.querySelector('.product-card-stock').getBoundingClientRect().bottom,padding:parseFloat(getComputedStyle(body).paddingBottom),
        buttons:card.querySelectorAll('button:not(.favorite-icon-button), form[action*="add_cart"]').length,lines:Math.round(n.getBoundingClientRect().height/lh),xem:card.textContent.includes('Xem chi tiết')};})};})()`;
  for (const [label, path, user, scope, shotName] of [['Sản phẩm', 'pages/products.php', 0, 'main', 'trang-san-pham'], ['Trang chủ', 'index.php', 0, '#new-products', 'trang-chu-san-pham-moi'], ['Yêu thích', 'pages/favorites.php', 2, 'main', 'trang-yeu-thich']]) {
    for (const width of [1440, 390]) {
      await send('Emulation.setDeviceMetricsOverride', {width, height: 1000, deviceScaleFactor: 1, mobile: false});
      await go(path, user, `document.querySelectorAll(${JSON.stringify(scope + ' .product-card')}).length>0`);
      const s = await evaluate(rowsState(scope));
      const rows = Object.values(s.cards.reduce((all, card) => { (all[card.top] ||= []).push(card); return all; }, {}));
      check(rows.every(row => row.every(card => Math.abs(card.bottom - row[0].bottom) <= 1)) && (width !== 1440 || rows[0].length > 1)
        && rows.every(row => Math.min(...row.map(card => card.space)) <= Math.max(...row.map(card => card.padding)) + 2),
        `${label} ${width}: in every row the cards have the same height (±1px) and no extra space under the last line of the tallest card`);
      check(s.cards.every(card => card.buttons === 0 && card.lines <= 2 && !card.xem && card.right <= width) && s.fits,
        `${label} ${width}: no cart button on the cards, names ≤2 lines, no "Xem chi tiết", no sideways overflow`);
      if (width === 1440) await shot(shotName, scope === 'main' ? null : scope);
    }
  }
  // Product page: purchase block without "Quay lại sản phẩm", desktop and mobile.
  for (const width of [1440, 390]) {
    await send('Emulation.setDeviceMetricsOverride', {width, height: 1000, deviceScaleFactor: 1, mobile: false});
    await go('pages/product-detail.php?id=1', 2, "!!document.querySelector('.purchase-actions')");
    const st = await evaluate(`(()=>{const copy=document.querySelector('.product-copy'),k=copy.getBoundingClientRect(),b=[...document.querySelectorAll('.purchase-actions .btn')].map(e=>e.getBoundingClientRect().bottom);
      return {back:!!document.querySelector('a.back-link') || copy.textContent.includes('Quay lại sản phẩm'),space:Math.round(k.bottom-Math.max(...b)),fits:document.documentElement.scrollWidth<=document.documentElement.clientWidth};})()`);
    check(!st.back && st.space >= 16 && st.space <= 56 && st.fits, `Product page ${width}: no "Quay lại sản phẩm"; ${st.space}px under the buttons; no overflow`);
    await shot('khoi-mua-hang-' + width, '.product-copy');
  }
  check(problems.length === 0, 'No console error or exception: ' + JSON.stringify(problems));
  console.log(`Completed ${count} product card browser checks`);
} finally {
  try { ws?.close(); } catch {}
  edge.kill();
  await delay(300);
  await rm(profile, {recursive: true, force: true}).catch(() => {});
}
