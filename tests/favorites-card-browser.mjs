// Phase 41 browser checks (Edge headless): on the favorites page the cards of one row have the same height, whether
// the name takes 1 or 2 lines; long names stop at 2 lines; since phase 42.2 no cart button and no extra space at
// the bottom of the card; no sideways overflow; no console error. Run by: php tests/favorites-card.php --isolated --browser.
// Optional MOTOPARTS_P41_SHOTS=<dir> saves the report screenshots (desktop 1440 and mobile 390, full page).
import {spawn} from 'node:child_process';
import {mkdtemp, readFile, writeFile, rm, mkdir} from 'node:fs/promises';
import {tmpdir} from 'node:os';
import {join} from 'node:path';
const base = process.env.MOTOPARTS_UI_BASE_URL; if (!base || !base.startsWith('http://127.0.0.1:')) throw Error('Use isolated PHP test runner');
const shots = process.env.MOTOPARTS_P41_SHOTS || '';
if (shots) await mkdir(shots, {recursive: true});
const profile = await mkdtemp(join(tmpdir(), 'motoparts-p41-'));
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
  // Phase 42.2: no cart button on the card. Measured: card height per row, the space left under the last line
  // (stock) of the tallest card, the buttons inside the card (only the heart), names, heart position.
  const state = String.raw`(()=>{const cards=[...document.querySelectorAll('main .product-card')];
    return {fits:document.documentElement.scrollWidth<=document.documentElement.clientWidth,cards:cards.map(card=>{
      const body=card.querySelector('.card-body'),cs=getComputedStyle(body),stock=card.querySelector('.product-card-stock'),name=card.querySelector('.product-card-name-link'),heart=card.querySelector('.favorite-icon-button'),img=card.querySelector('.product-card-image');
      const c=card.getBoundingClientRect(),st=stock.getBoundingClientRect(),n=name.getBoundingClientRect(),h=heart.getBoundingClientRect(),i=img.getBoundingClientRect(),lh=parseFloat(getComputedStyle(name).lineHeight);
      return {name:name.title,cardTop:Math.round(c.top),cardBottom:c.bottom,cardRight:c.right,contentBottom:st.bottom,padding:parseFloat(cs.paddingBottom),
        buttons:card.querySelectorAll('button:not(.favorite-icon-button), form[action*="add_cart"]').length,stock:stock.textContent.trim(),lines:Math.round(n.height/lh),clamped:name.scrollHeight>name.clientHeight+1,
        heart:h.top>=i.top && h.right<=i.right+1 && h.left>i.left+i.width/2 && h.top<i.top+i.height/2,heartColor:getComputedStyle(heart.querySelector('i')).color};})};})()`;
  for (const [width, height] of [[1440, 1000], [390, 900]]) {
    await send('Emulation.setDeviceMetricsOverride', {width, height, deviceScaleFactor: 1, mobile: false});
    await send('Page.navigate', {url: base + 'p41-session.php?id=2'}); await delay(250);
    await send('Page.navigate', {url: base + 'pages/favorites.php'});
    for (let n = 0; n < 300; n++) { if (await evaluate("document.readyState==='complete' && document.querySelectorAll('main .product-card').length===6")) break; await delay(100); }
    // Lazy photos below the fold never load on their own: load them now (test page only), wait at most 5 s.
    await evaluate(`Promise.race([Promise.all([...document.images].map(i=>{i.loading='eager';return i.complete?1:new Promise(r=>{i.addEventListener('load',r);i.addEventListener('error',r);});})),
      new Promise(r=>setTimeout(r,5000))]).then(()=>document.fonts.ready).then(()=>true)`);
    const s = await evaluate(state);
    const rows = Object.values(s.cards.reduce((all, card) => { (all[card.cardTop] ||= []).push(card); return all; }, {}));
    const perRow = width === 1440 ? 4 : 1;
    check(s.cards.length === 6 && rows[0].length === perRow, `Favorites ${width}: ${rows.length} rows, ${perRow} cards in the first row`);
    check(rows.every(row => row.every(card => Math.abs(card.cardBottom - row[0].cardBottom) <= 1)),
      `Favorites ${width}: in every row the cards have the same height (±1px): ${JSON.stringify(rows.map(r => r.map(c => Math.round(c.cardBottom - c.cardTop))))}`);
    check(rows.every(row => Math.min(...row.map(card => card.cardBottom - card.contentBottom)) <= Math.max(...row.map(card => card.padding)) + 2) && s.cards.every(card => card.buttons === 0),
      `Favorites ${width}: no cart button; no extra space under the last line of the tallest card of each row`);
    const two = s.cards.find(card => card.name.startsWith('Bộ nhông')), long = s.cards.find(card => card.name.startsWith('Lốp xe')), short = s.cards.find(card => card.name === 'Bugi NGK');
    check(long.lines === 2 && long.clamped && s.cards.every(card => card.lines <= 2) && (width !== 1440 || (two.lines === 2 && short.lines === 1 && rows.some(row => row.includes(two) && row.includes(short)))),
      `Favorites ${width}: names stop at 2 lines ("…", full name in title); a 1-line and a 2-line name in the same row keep the same card height: ${JSON.stringify(s.cards.map(c => c.lines))}`);
    const sold = s.cards.find(card => card.name.includes('hết hàng'));
    check(sold.stock === 'Hết hàng' && s.cards.filter(card => card !== sold).every(card => card.stock.startsWith('Còn hàng:')),
      `Favorites ${width}: the sold-out card still says "Hết hàng" (stock line), the others "Còn hàng: N"`);
    check(s.cards.every(card => card.heart && card.heartColor === 'rgb(220, 53, 69)') && s.fits && s.cards.every(card => card.cardRight <= width),
      `Favorites ${width}: red heart at the top right of each photo; no sideways overflow`);
    if (shots) {
      const metrics = await send('Page.getLayoutMetrics');
      const r = await send('Page.captureScreenshot', {format: 'png', captureBeyondViewport: true, clip: {x: 0, y: 0, width, height: Math.min(metrics.cssContentSize.height, 5000), scale: 1}});
      await writeFile(join(shots, `yeu-thich-${width}.png`), Buffer.from(r.data, 'base64'));
    }
  }
  check(problems.length === 0, 'No console error or exception: ' + JSON.stringify(problems));
  console.log(`Completed ${count} favorites card browser checks`);
} finally {
  try { ws?.close(); } catch {}
  edge.kill();
  await delay(300);
  await rm(profile, {recursive: true, force: true}).catch(() => {});
}
