// Phase 42 browser checks (Edge headless): clicking the photo or the name of an order line opens the product page;
// the name is bold, not underlined, brand red on hover; keyboard focus shows an outline; the deleted product has no
// link; the Admin name opens the product form. Run by: php tests/order-product-links.php --isolated --browser.
// Optional MOTOPARTS_P42_SHOTS=<dir> saves the report screenshots (customer and Admin order detail).
import {spawn} from 'node:child_process';
import {mkdtemp, readFile, writeFile, rm, mkdir} from 'node:fs/promises';
import {tmpdir} from 'node:os';
import {join} from 'node:path';
const base = process.env.MOTOPARTS_UI_BASE_URL; if (!base || !base.startsWith('http://127.0.0.1:')) throw Error('Use isolated PHP test runner');
const shots = process.env.MOTOPARTS_P42_SHOTS || '';
if (shots) await mkdir(shots, {recursive: true});
const profile = await mkdtemp(join(tmpdir(), 'motoparts-p42-'));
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
  await send('Emulation.setDeviceMetricsOverride', {width: 1280, height: 900, deviceScaleFactor: 1, mobile: false});
  const ready = async test => { for (let n = 0; n < 300; n++) { if (await evaluate(`document.readyState==='complete' && (${test})`)) return; await delay(100); } throw Error('Timeout: ' + test); };
  const go = async (path, user) => {
    await send('Page.navigate', {url: base + 'p42-session.php?id=' + user}); await delay(250);
    await send('Page.navigate', {url: base + path}); await ready(`location.href===${JSON.stringify(base + path)}`);
  };
  const point = selector => evaluate(`(()=>{const r=document.querySelector(${JSON.stringify(selector)}).getBoundingClientRect();return {x:r.left+r.width/2,y:r.top+r.height/2};})()`);
  const click = async selector => { const p = await point(selector); for (const type of ['mouseMoved', 'mousePressed', 'mouseReleased']) await send('Input.dispatchMouseEvent', {type, x: p.x, y: p.y, button: 'left', clickCount: 1}); };
  const shot = async name => { if (!shots) return; const r = await send('Page.captureScreenshot', {format: 'png'}); await writeFile(join(shots, name + '.png'), Buffer.from(r.data, 'base64')); };

  await go('pages/order-detail.php?id=1', 2);
  const look = await evaluate(`(()=>{const a=document.querySelector('.order-line a.order-line-name'),c=getComputedStyle(a),i=document.querySelector('.order-line a.order-line-image-link');
    return {weight:c.fontWeight,line:c.textDecorationLine,color:c.color,cursor:getComputedStyle(i).cursor,orphanLinks:document.querySelectorAll('.order-line')[2].querySelectorAll('a').length};})()`);
  check(Number(look.weight) >= 700 && look.line === 'none' && look.cursor === 'pointer' && look.orphanLinks === 0, `Customer: name bold, not underlined; photo with a pointer; deleted product without a link: ${JSON.stringify(look)}`);
  const p = await point('.order-line a.order-line-name');
  await send('Input.dispatchMouseEvent', {type: 'mouseMoved', x: p.x, y: p.y}); await delay(200);
  const hover = await evaluate(`(()=>{const c=getComputedStyle(document.querySelector('.order-line a.order-line-name'));return c.color+';'+c.textDecorationLine;})()`);
  const q = await point('.order-line a.order-line-image-link');
  await send('Input.dispatchMouseEvent', {type: 'mouseMoved', x: q.x, y: q.y}); await delay(250);
  const border = await evaluate(`getComputedStyle(document.querySelector('.order-line a.order-line-image-link img')).borderTopColor`);
  check(hover === 'rgb(163, 21, 38);none' && border === 'rgb(213, 217, 222)', `Customer: hover makes the name brand red (no underline) and gives the photo a light border: ${hover} / ${border}`);
  await send('Input.dispatchMouseEvent', {type: 'mouseMoved', x: 2, y: 2}); await delay(150);
  await evaluate("document.querySelector('#navbar-search-q').focus(); true");
  let focused = false;
  for (let n = 0; n < 40 && !focused; n++) {
    await send('Input.dispatchKeyEvent', {type: 'keyDown', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9}); await send('Input.dispatchKeyEvent', {type: 'keyUp', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9});
    focused = await evaluate("document.activeElement.matches('.order-line a.order-line-image-link')");
  }
  const outline = await evaluate("(()=>{const c=getComputedStyle(document.activeElement);return document.activeElement.matches(':focus-visible') && c.outlineStyle!=='none' && parseFloat(c.outlineWidth)>=2;})()");
  check(focused && outline, 'Customer: Tab reaches the photo link with a visible focus outline');
  await shot('chi-tiet-don-khach');
  await click('.order-line a.order-line-name');
  await ready(`location.href===${JSON.stringify(base + 'pages/product-detail.php?id=1')} && !!document.querySelector('h1')`);
  check((await evaluate("document.querySelector('h1').textContent")).includes('Bugi NGK <b>Iridium</b>'), 'Customer: clicking the name opens product-detail.php?id=1');
  await go('pages/order-detail.php?id=1', 2);
  await click('.order-line:nth-of-type(2) a.order-line-image-link, .order-line ~ .order-line a.order-line-image-link');
  await ready(`location.href===${JSON.stringify(base + 'pages/product-detail.php?id=2')} && !!document.querySelector('h1')`);
  check((await evaluate("document.querySelector('h1').textContent")).includes('Nhớt Motul 3100 (tên mới)'), 'Customer: clicking the photo of the renamed product opens product-detail.php?id=2');

  await go('admin/order-detail.php?id=1', 1);
  check(await evaluate("[...document.querySelectorAll('main table tbody tr')].map(r=>r.querySelectorAll('td:nth-child(2) a').length).join(',')==='1,1,0'"), 'Admin: two product names are links, the deleted product is not');
  await evaluate("document.querySelector('main table').scrollIntoView({block:'center',behavior:'instant'}); true"); await delay(150); // instant: a smooth scroll still moving would make the click below miss
  await shot('chi-tiet-don-quan-tri');
  await click('main table tbody tr:nth-child(2) td:nth-child(2) a');
  await ready(`location.href===${JSON.stringify(base + 'admin/product-form.php?id=2')} && !!document.querySelector('#name')`);
  check(await evaluate("document.querySelector('#name').value") === 'Nhớt Motul 3100 (tên mới)', 'Admin: clicking the name opens product-form.php?id=2');
  check(problems.length === 0, 'No console error or exception: ' + JSON.stringify(problems));
  console.log(`Completed ${count} order product link browser checks`);
} finally {
  try { ws?.close(); } catch {}
  edge.kill();
  await delay(300);
  await rm(profile, {recursive: true, force: true}).catch(() => {});
}
