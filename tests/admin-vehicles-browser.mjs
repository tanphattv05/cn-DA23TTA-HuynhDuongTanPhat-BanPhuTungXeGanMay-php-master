// Phase 47 browser checks (Edge headless): hiding / showing a vehicle model.
// Admin → Hãng / Dòng xe → Dòng xe: hidden row has the "Đang ẩn" label and a dimmed name; "Ẩn" / "Hiện" sit
// after "Sửa" (phase 59: no "Xóa" button) and work by a real click; the Admin product form marks the hidden model "(đang ẩn)"; the storefront
// "Sản phẩm" menu leaves the hidden model out. No horizontal overflow at 1440 and 390, no console error, no browser dialog.
// Run by: php tests/admin-vehicles.php --isolated --browser (it creates the fixture and checks the database afterwards).
// Optional MOTOPARTS_P47_SHOTS=<dir>: saves pictures for the report.
import {spawn} from 'node:child_process';
import {mkdtemp, readFile, rm, mkdir, writeFile} from 'node:fs/promises';
import {tmpdir} from 'node:os';
import {join} from 'node:path';
const base = process.env.MOTOPARTS_UI_BASE_URL; if (!base || !base.startsWith('http://127.0.0.1:')) throw Error('Use isolated PHP test runner');
const hiddenId = process.env.MOTOPARTS_P47_HIDDEN, visibleId = process.env.MOTOPARTS_P47_VISIBLE, productId = process.env.MOTOPARTS_P47_PRODUCT;
if (![hiddenId, visibleId, productId].every(v => /^\d+$/.test(v || ''))) throw Error('Missing fixture ids');
const shots = process.env.MOTOPARTS_P47_SHOTS || '';
const edgePath = 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
const delay = ms => new Promise(resolve => setTimeout(resolve, ms));
let count = 0;
const check = (ok, label) => { if (!ok) throw Error('FAIL: ' + label); count++; console.log('PASS: ' + label); };

const profile = await mkdtemp(join(tmpdir(), 'motoparts-p47-'));
const edge = spawn(edgePath, ['--headless=new', '--hide-scrollbars', '--remote-debugging-port=0', '--remote-debugging-address=127.0.0.1', '--no-first-run',
  '--no-default-browser-check', `--user-data-dir=${profile}`, 'about:blank'], {stdio: 'ignore', windowsHide: true});
let ws;
try {
  let port;
  for (let i = 0; i < 100; i++) { try { port = (await readFile(join(profile, 'DevToolsActivePort'), 'utf8')).split('\n')[0]; break; } catch { await delay(100); } }
  const target = await (await fetch(`http://127.0.0.1:${port}/json/new?about:blank`, {method: 'PUT'})).json();
  ws = new WebSocket(target.webSocketDebuggerUrl);
  await new Promise((resolve, reject) => { ws.onopen = resolve; ws.onerror = reject; });
  let id = 0; const pending = new Map(); const problems = []; const dialogs = [];
  const send = (method, params = {}) => new Promise((resolve, reject) => { const key = ++id; pending.set(key, {resolve, reject}); ws.send(JSON.stringify({id: key, method, params})); });
  ws.onmessage = event => { const m = JSON.parse(event.data);
    if (m.method === 'Runtime.exceptionThrown') problems.push('exception ' + (m.params.exceptionDetails.exception?.description || m.params.exceptionDetails.text));
    if (m.method === 'Runtime.consoleAPICalled' && m.params.type === 'error') problems.push('console.error ' + m.params.args.map(a => a.value).join(' '));
    if (m.method === 'Log.entryAdded' && m.params.entry.level === 'error') problems.push('log ' + m.params.entry.text + ' ' + (m.params.entry.url || ''));
    if (m.method === 'Page.javascriptDialogOpening') { dialogs.push(m.params.message); send('Page.handleJavaScriptDialog', {accept: false}); }
    if (pending.has(m.id)) { const p = pending.get(m.id); pending.delete(m.id); m.error ? p.reject(Error(m.error.message)) : p.resolve(m.result); } };
  const evaluate = async expression => { const r = await send('Runtime.evaluate', {expression, returnByValue: true, awaitPromise: true}); if (r.exceptionDetails) throw Error(r.exceptionDetails.text + ': ' + expression); return r.result.value; };
  const waitFor = async (expression, ms = 4000) => { for (let n = 0; n < ms / 50; n++) { if (await evaluate(expression)) return true; await delay(50); } return false; };
  const go = async path => { await send('Page.navigate', {url: base + path}); await waitFor(`document.readyState==='complete'`, 15000); await delay(200); };
  const size = async (width, height) => send('Emulation.setDeviceMetricsOverride', {width, height, deviceScaleFactor: 1, mobile: width < 600});
  const shot = async name => { if (!shots) return; await mkdir(shots, {recursive: true});
    await writeFile(join(shots, name), Buffer.from((await send('Page.captureScreenshot', {format: 'png'})).data, 'base64')); };
  const noOverflow = `document.documentElement.scrollWidth<=window.innerWidth && document.body.scrollWidth<=window.innerWidth`;
  const row = model => `[...document.querySelectorAll('tbody tr')].find(tr=>tr.cells[0]&&tr.cells[0].textContent.trim()==='${model}')`;
  const buttons = model => `[...${row(model)}.cells[3].querySelectorAll('a,button')]`;
  const labels = model => `${buttons(model)}.map(b=>b.textContent.trim()).join('|')`;
  const alertText = `(document.querySelector('.alert')||{textContent:''}).textContent.trim()`;
  await send('Page.enable'); await send('Runtime.enable'); await send('Log.enable');

  await go('p47-session.php?id=1');
  for (const [width, height] of [[1440, 900], [390, 844]]) {
    await size(width, height);
    await go('admin/vehicles.php?type=models');
    check(await evaluate(noOverflow), `${width}: models page has no horizontal overflow`);
    check(await evaluate(`${labels(hiddenId)}==='Sửa|Hiện' && ${labels(visibleId)}==='Sửa|Ẩn'`), `${width}: buttons "Sửa", "Ẩn"/"Hiện" in that order, no "Xóa"`);
    check(await evaluate(`(()=>{const tr=${row(hiddenId)},b=tr.querySelector('.badge'),r=b&&b.getBoundingClientRect();return !!b&&b.textContent.trim()==='Đang ẩn'&&r.width>0&&r.height>0&&getComputedStyle(b).visibility==='visible';})()`),
      `${width}: hidden row shows the "Đang ẩn" label`);
    check(await evaluate(`(()=>{const h=${row(hiddenId)}.cells[1].querySelector('.text-body-secondary'),v=${row(visibleId)}.cells[1];return !!h&&getComputedStyle(h).color!==getComputedStyle(v).color;})()`),
      `${width}: hidden model name is dimmed (different colour from a visible name)`);
    check(await evaluate(`(()=>{const c=${row(hiddenId)}.closest('.table-responsive'),r=c.getBoundingClientRect();return r.left>=0&&r.right<=innerWidth;})()`), `${width}: table box stays inside the page width`);
    if (width === 1440) check(await evaluate(`(()=>{const t=${buttons(hiddenId)}.map(b=>Math.round(b.getBoundingClientRect().top));return t.every(v=>v===t[0]);})()`), '1440: the three buttons sit on one line');
    await evaluate(`${row(hiddenId)}.scrollIntoView({block:'center',behavior:'instant'})`);
    await shot(`47-dong-xe-${width}.png`);
  }

  await size(1440, 900);
  await go('admin/vehicles.php?type=models');
  await evaluate(`${buttons(visibleId)}.find(b=>b.textContent.trim()==='Ẩn').click()`);
  check(await waitFor(`document.readyState==='complete' && ${alertText}==='Đã ẩn dòng xe "Wave Thử".'`, 15000), 'Click "Ẩn": message "Đã ẩn dòng xe "Wave Thử"."');
  check(await evaluate(`${labels(visibleId)}==='Sửa|Hiện' && !!${row(visibleId)}.querySelector('.badge')`), 'After "Ẩn": the row shows "Đang ẩn" and a "Hiện" button');
  await evaluate(`${buttons(visibleId)}.find(b=>b.textContent.trim()==='Hiện').click()`);
  check(await waitFor(`document.readyState==='complete' && ${alertText}==='Đã hiện lại dòng xe "Wave Thử".'`, 15000), 'Click "Hiện": message "Đã hiện lại dòng xe "Wave Thử"."');
  check(await evaluate(`${labels(visibleId)}==='Sửa|Ẩn' && !${row(visibleId)}.querySelector('.badge')`), 'After "Hiện": back to "Ẩn", no "Đang ẩn" label');

  for (const [width, height] of [[1440, 900], [390, 844]]) {
    await size(width, height);
    await go(`admin/product-form.php?id=${productId}`);
    const label = `[...document.querySelectorAll('input.compatibility-model')].find(i=>i.value==='${hiddenId}')`;
    check(await evaluate(`(()=>{const i=${label};if(!i)return false;i.closest('details').open=true;const l=i.closest('label');return i.checked&&l.textContent.replace(/\\s+/g,' ').trim().endsWith('(đang ẩn)');})()`),
      `${width}: product form lists the hidden model, ticked, marked "(đang ẩn)"`);
    check(await evaluate(noOverflow), `${width}: product form has no horizontal overflow`);
    if (width === 390) { await evaluate(`${label}.scrollIntoView({block:'center',behavior:'instant'})`); await shot('47-form-san-pham-390.png'); }
    await go('pages/products.php');
    check(await evaluate(`!document.body.innerHTML.includes('Vision Thử') && [...document.querySelectorAll('a.pm-model')].some(a=>a.textContent.trim()==='Wave Thử')`),
      `${width}: storefront menu has "Wave Thử", not the hidden "Vision Thử"`);
    check(await evaluate(noOverflow), `${width}: storefront products page has no horizontal overflow`);
  }
  check(dialogs.length === 0, 'No browser confirm()/alert() dialog for "Ẩn"/"Hiện": ' + JSON.stringify(dialogs));
  check(problems.length === 0, 'No console error or exception: ' + JSON.stringify(problems));
} finally {
  try { ws?.close(); } catch {}
  edge.kill(); await delay(500);
  await rm(profile, {recursive: true, force: true}).catch(() => {});
}
console.log(`Completed ${count} vehicle hide browser checks`);
