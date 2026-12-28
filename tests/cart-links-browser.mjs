// Phase 42.2 browser checks (Edge headless): the cart table box has no inner vertical scroll (1440) and at 390 only
// scrolls sideways inside itself without widening the page; clicking a photo or name in the cart, or a name at
// checkout, opens the product page; the product cards have no cart button; no console error.
// Run by: php tests/cart-links.php --isolated --browser. Optional MOTOPARTS_P422_SHOTS=<dir> saves the report
// screenshots (cards on the catalog and favorites, the cart at 1440 and 390).
import {spawn} from 'node:child_process';
import {mkdtemp, readFile, writeFile, rm, mkdir} from 'node:fs/promises';
import {tmpdir} from 'node:os';
import {join} from 'node:path';
const base = process.env.MOTOPARTS_UI_BASE_URL; if (!base || !base.startsWith('http://127.0.0.1:')) throw Error('Use isolated PHP test runner');
const shots = process.env.MOTOPARTS_P422_SHOTS || '';
if (shots) await mkdir(shots, {recursive: true});
const profile = await mkdtemp(join(tmpdir(), 'motoparts-p422-'));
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
  const size = (width, height = 1000) => send('Emulation.setDeviceMetricsOverride', {width, height, deviceScaleFactor: 1, mobile: false});
  const ready = async test => { for (let n = 0; n < 300; n++) { if (await evaluate(`document.readyState==='complete' && (${test})`)) return; await delay(100); } throw Error('Timeout: ' + test); };
  const go = async (session, path, test) => {
    await send('Page.navigate', {url: base + 'p422-session.php?' + session}); await delay(250);
    await send('Page.navigate', {url: base + path}); await ready(test);
    await evaluate(`Promise.race([Promise.all([...document.images].map(i=>{i.loading='eager';return i.complete?1:new Promise(r=>{i.addEventListener('load',r);i.addEventListener('error',r);});})),
      new Promise(r=>setTimeout(r,5000))]).then(()=>document.fonts.ready).then(()=>true)`);
  };
  const point = selector => evaluate(`(()=>{const e=document.querySelector(${JSON.stringify(selector)});e.scrollIntoView({block:'center',behavior:'instant'});const r=e.getBoundingClientRect();return {x:r.left+r.width/2,y:r.top+r.height/2};})()`);
  const click = async selector => { const p = await point(selector); await delay(100); for (const type of ['mouseMoved', 'mousePressed', 'mouseReleased']) await send('Input.dispatchMouseEvent', {type, x: p.x, y: p.y, button: 'left', clickCount: 1}); };
  const shot = async (name, full) => {
    if (!shots) return;
    const metrics = await send('Page.getLayoutMetrics');
    const params = full ? {format: 'png', captureBeyondViewport: true, clip: {x: 0, y: 0, width: metrics.cssLayoutViewport.clientWidth, height: Math.min(metrics.cssContentSize.height, 4000), scale: 1}} : {format: 'png'};
    await evaluate('scrollTo(0,0); true');
    const r = await send('Page.captureScreenshot', params);
    await writeFile(join(shots, name + '.png'), Buffer.from(r.data, 'base64'));
  };

  // Cards: no cart button on the catalog and on favorites (with a sold-out card).
  await size(1440);
  for (const [path, name] of [['pages/products.php', 'the-trang-san-pham'], ['pages/favorites.php', 'the-trang-yeu-thich']]) {
    await go('id=2', path, "document.querySelectorAll('main .product-card').length>0");
    const s = await evaluate(`(()=>{const cards=[...document.querySelectorAll('main .product-card')];const rows={};cards.forEach(c=>{const t=Math.round(c.getBoundingClientRect().top);(rows[t]||=[]).push(c.getBoundingClientRect().height);});
      return {buttons:cards.reduce((n,c)=>n+c.querySelectorAll('button:not(.favorite-icon-button), form[action*="add_cart"]').length,0),soldOut:cards.some(c=>c.textContent.includes('Hết hàng')),
        sameHeight:Object.values(rows).every(r=>r.every(h=>Math.abs(h-r[0])<=1)),gap:Math.max(...cards.map(c=>{const b=c.querySelector('.card-body'),last=c.querySelector('.product-card-stock');return Math.round(b.getBoundingClientRect().bottom-last.getBoundingClientRect().bottom);})),
        fits:document.documentElement.scrollWidth<=document.documentElement.clientWidth};})()`);
    check(s.buttons === 0 && s.soldOut && s.sameHeight && s.fits, `${path} 1440: cards without a cart button, sold-out card still says "Hết hàng", cards of a row the same height, no overflow`);
    await shot(name);
  }
  // Cart: no inner vertical scroll at 1440; at 390 only sideways inside the box, the page itself does not overflow.
  for (const width of [1440, 390]) {
    await size(width, 1000);
    await go('id=2&cart=1', 'pages/cart.php', "!!document.querySelector('.cart-table')");
    // Sideways scroll inside the box is allowed on a narrow screen; the page itself must not overflow.
    const box = await evaluate(`(()=>{const b=document.querySelector('.table-responsive'),c=getComputedStyle(b);
      return {scrollHeight:b.scrollHeight,clientHeight:b.clientHeight,scrollWidth:b.scrollWidth,clientWidth:b.clientWidth,maxHeight:c.maxHeight,page:document.documentElement.scrollWidth<=document.documentElement.clientWidth};})()`);
    check(box.scrollHeight <= box.clientHeight && box.maxHeight === 'none' && box.page && (width !== 1440 || box.scrollWidth <= box.clientWidth),
      `Cart ${width}: table box without an inner vertical scroll (scrollHeight ${box.scrollHeight} ≤ clientHeight ${box.clientHeight})${width === 390 ? ', sideways scroll only inside the box (' + box.scrollWidth + '/' + box.clientWidth + ')' : ''}; the page does not overflow`);
    await shot('gio-hang-' + width, true);
  }
  // Cart links open the product page; quantity and "Xóa" are kept (checked over HTTP by cart-links.php).
  await size(1440);
  await go('id=2&cart=1', 'pages/cart.php', "!!document.querySelector('.cart-table')");
  const style = await evaluate(`(()=>{const a=document.querySelector('.cart-table a.order-line-name'),c=getComputedStyle(a);return {weight:Number(c.fontWeight),line:c.textDecorationLine,cursor:getComputedStyle(document.querySelector('.cart-table a.order-line-image-link')).cursor};})()`);
  check(style.weight >= 700 && style.line === 'none' && style.cursor === 'pointer', `Cart: name bold and not underlined, photo with a pointer: ${JSON.stringify(style)}`);
  const firstHref = await evaluate("document.querySelector('.cart-table a.order-line-name').href");
  await click('.cart-table a.order-line-name');
  await ready(`location.href===${JSON.stringify(firstHref)} && !!document.querySelector('.purchase-actions, .product-copy')`);
  check(firstHref.includes('/pages/product-detail.php?id='), 'Cart: clicking the name opens its product page: ' + firstHref.split('/pages/')[1]);
  await go('id=2&cart=1', 'pages/cart.php', "!!document.querySelector('.cart-table')");
  const imageHref = await evaluate("[...document.querySelectorAll('.cart-table a.order-line-image-link')].at(-1).href");
  await click('.cart-table tbody tr:last-child a.order-line-image-link');
  await ready(`location.href===${JSON.stringify(imageHref)} && !!document.querySelector('.product-copy')`);
  check(imageHref.includes('/pages/product-detail.php?id='), 'Cart: clicking a photo opens its product page: ' + imageHref.split('/pages/')[1]);
  await go('id=2&cart=1', 'pages/checkout.php', "!!document.querySelector('.checkout-line a.order-line-name')");
  const checkoutHref = await evaluate("document.querySelector('.checkout-line a.order-line-name').href");
  await click('.checkout-line a.order-line-name');
  await ready(`location.href===${JSON.stringify(checkoutHref)} && !!document.querySelector('.product-copy')`);
  check(checkoutHref.includes('/pages/product-detail.php?id='), 'Checkout: clicking a name opens its product page');
  // Phase 62.2: the quantity box saves itself; there is no "Cập nhật giỏ hàng" button.
  await go('id=2&cart=1', 'pages/cart.php', "!!document.querySelector('[data-cart-quantity]') && !!window.MotoPartsMoney");
  check(await evaluate("![...document.querySelectorAll('button')].some(b=>b.textContent.includes('Cập nhật giỏ hàng'))"), 'Cart: no "Cập nhật giỏ hàng" button');
  await click('#cart-select-1');
  const typeQuantity = async (value) => {
    await evaluate(`(()=>{const i=document.getElementById('cart-quantity-1');i.scrollIntoView({block:'center'});i.focus();i.select();return true;})()`);
    await send('Input.insertText', {text: value});
    await send('Input.dispatchKeyEvent', {type: 'keyDown', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9});
    await send('Input.dispatchKeyEvent', {type: 'keyUp', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9});
  };
  const line = () => evaluate(`(()=>{const i=document.getElementById('cart-quantity-1');return {value:i.value,saved:i.dataset.saved,price:Number(i.dataset.price),max:Number(i.max),
    subtotal:document.querySelector('[data-cart-subtotal="1"]').textContent.trim(),total:document.querySelector('[data-cart-total]').textContent.trim(),
    disabled:document.querySelector('[data-cart-checkout]').disabled,error:document.getElementById('cart-quantity-error-1').textContent.trim(),
    badge:document.querySelector('.navbar a[href$="/pages/cart.php"] .badge')?.textContent.trim()};})()`);
  const before = await line();
  check(before.value === '2' && before.total === await evaluate(`MotoPartsMoney.format(${before.price * 2})`) && before.badge === '4', `Cart: line 1 starts at 2, ticked total ${before.total}, badge 4`);
  await typeQuantity('1');
  const busy = await line();
  check(busy.disabled, '"Tiến hành thanh toán" is disabled while the new quantity is being saved');
  await ready("document.getElementById('cart-quantity-1').dataset.saved==='1' && !document.querySelector('[data-cart-checkout]').disabled");
  const after = await line();
  const oneText = await evaluate(`MotoPartsMoney.format(${after.price})`);
  check(after.value === '1' && after.subtotal === oneText && after.total === oneText && after.badge === '3' && after.error === '',
    `2 -> 1: "Thành tiền" ${after.subtotal} and "Tổng cộng" ${after.total} change at once, navbar badge 3`);
  await send('Page.navigate', {url: base + 'pages/cart.php'}); await ready("!!document.getElementById('cart-quantity-1')");
  check(await evaluate("document.getElementById('cart-quantity-1').value") === '1' && JSON.parse(await evaluate("fetch('../p422-cart.php').then(r=>r.text())"))['1'] === 1, 'Reloading the cart still shows 1 (saved in the session cart)');
  check(await evaluate("document.querySelectorAll('[data-cart-select]:checked').length") === 0, 'After the reload nothing is ticked (phase 62.1); tick line 1 again');
  await click('#cart-select-1');
  await typeQuantity('0');
  await ready("document.getElementById('cart-quantity-error-1').textContent.trim()!==''");
  const zero = await line();
  check(zero.value === '1' && zero.error === 'Số lượng phải là số nguyên từ 1 trở lên.', 'Quantity 0: not saved, the box goes back to 1 with a small error under it');
  await typeQuantity(String(before.max + 5));
  await ready(`document.getElementById('cart-quantity-1').dataset.saved==='${before.max}'`);
  const over = await line();
  check(over.value === String(before.max) && over.error === `Chỉ còn ${before.max} sản phẩm`, `Over the stock: saved as ${before.max} with "Chỉ còn ${before.max} sản phẩm"`);
  await typeQuantity('1');
  await ready("document.getElementById('cart-quantity-1').dataset.saved==='1' && !document.querySelector('[data-cart-checkout]').disabled");
  await click('[data-cart-checkout]');
  await ready("location.pathname.endsWith('/pages/checkout.php') && !!document.querySelector('.checkout-line')");
  const lines = await evaluate("[...document.querySelectorAll('.checkout-line')].map(l=>l.textContent.replace(/\\s+/g,' ').trim())");
  check(lines.length === 1 && lines[0].includes('Số lượng: 1') && lines[0].includes(oneText.replace(/\s+/g, ' ')), 'Checkout of the ticked line uses quantity 1: ' + JSON.stringify(lines));
  check(problems.length === 0, 'No console error or exception: ' + JSON.stringify(problems));
  console.log(`Completed ${count} cart link browser checks`);
} finally {
  try { ws?.close(); } catch {}
  edge.kill();
  await delay(300);
  await rm(profile, {recursive: true, force: true}).catch(() => {});
}
