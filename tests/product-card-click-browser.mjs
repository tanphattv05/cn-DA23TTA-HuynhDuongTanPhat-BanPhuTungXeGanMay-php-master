// Phase 53 browser checks (Edge headless): real clicks (desktop 1440) and taps (phone 390, touch emulation) on the
// photo, price, brand, stock, category and an empty spot of a card open the product page; the heart only toggles the
// favorite and comes back to the same card; Tab to the name outlines the whole card, a mouse press does not; hover
// keeps the lift; no console error.
// Run by: php tests/product-card-click.php --isolated --browser. Optional MOTOPARTS_P53_SHOTS=<dir> saves screenshots.
import {spawn} from 'node:child_process';
import {mkdtemp, readFile, writeFile, rm, mkdir} from 'node:fs/promises';
import {tmpdir} from 'node:os';
import {join} from 'node:path';
const base = process.env.MOTOPARTS_UI_BASE_URL; if (!base || !base.startsWith('http://127.0.0.1:')) throw Error('Use isolated PHP test runner');
const shots = process.env.MOTOPARTS_P53_SHOTS || '';
if (shots) await mkdir(shots, {recursive: true});
const profile = await mkdtemp(join(tmpdir(), 'motoparts-p53-'));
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
  // During a navigation the page context can vanish: retry until the condition holds (max 15 s).
  const waitFor = async (test, label) => {
    for (let n = 0; n < 150; n++) { try { if (await evaluate(`document.readyState==='complete' && (${test})`)) return true; } catch {} await delay(100); }
    throw Error('Timeout: ' + label);
  };
  await send('Page.enable'); await send('Runtime.enable');
  const go = async (path, user, test) => {
    await send('Page.navigate', {url: base + 'p53-session.php?id=' + user}); await delay(250);
    await send('Page.navigate', {url: base + path});
    await waitFor(`location.href.endsWith(${JSON.stringify(path)}) && (${test})`, path);
    await evaluate(`Promise.race([Promise.all([...document.images].map(i=>{i.loading='eager';return i.complete?1:new Promise(r=>{i.addEventListener('load',r);i.addEventListener('error',r);});})),
      new Promise(r=>setTimeout(r,5000))]).then(()=>document.fonts.ready).then(()=>true)`);
  };
  const device = async mobile => {
    if (mobile) { await send('Emulation.setDeviceMetricsOverride', {width: 390, height: 844, deviceScaleFactor: 2, mobile: true}); await send('Emulation.setTouchEmulationEnabled', {enabled: true, maxTouchPoints: 5}); }
    else { await send('Emulation.setTouchEmulationEnabled', {enabled: false}); await send('Emulation.setDeviceMetricsOverride', {width: 1440, height: 1000, deviceScaleFactor: 1, mobile: false}); }
  };
  // Points (viewport coordinates) of the parts of card #san-pham-ID, after scrolling it to the middle of the screen.
  // "Khoảng trắng": the empty space right of the brand line. Each point says which element is on top there.
  const points = async cardId => evaluate(String.raw`(()=>{const card=document.getElementById('san-pham-${cardId}');card.scrollIntoView({block:'center',behavior:'instant'});
    const mid=e=>{const r=e.getBoundingClientRect();return {x:Math.round(r.left+r.width/2),y:Math.round(r.top+r.height/2)};};
    const meta=card.querySelector('.product-card-meta'),range=document.createRange();range.selectNodeContents(meta);const text=range.getBoundingClientRect(),c=card.getBoundingClientRect();
    const p={'ảnh':mid(card.querySelector('.card-img-top')),'giá':mid(card.querySelector('.card-body .text-danger')),'thương hiệu':mid(meta.querySelector('strong')),
      'tồn kho ("Còn hàng")':mid(card.querySelector('.product-card-stock')),'danh mục':mid(card.querySelector('.product-card-category')),
      'khoảng trắng':{x:Math.round((text.right+c.right)/2),y:Math.round(text.top+text.height/2)},'tim':mid(card.querySelector('.favorite-icon-button'))};
    const link=card.querySelector('.product-card-name-link'),heart=card.querySelector('.favorite-icon-button');
    for(const [k,v] of Object.entries(p)){const e=document.elementFromPoint(v.x,v.y);v.top=e===link?'name-link':(e&&heart.contains(e)?'heart':(e?e.tagName+'.'+e.className:'none'));v.inside=v.x>c.left&&v.x<c.right&&v.y>c.top&&v.y<c.bottom;}
    p.blank=p['khoảng trắng'].x>text.right+4;return p;})()`);
  const press = async ({x, y}, mobile) => {
    if (mobile) {
      await send('Input.dispatchTouchEvent', {type: 'touchStart', touchPoints: [{x, y}]});
      await send('Input.dispatchTouchEvent', {type: 'touchEnd', touchPoints: []});
      return;
    }
    await send('Input.dispatchMouseEvent', {type: 'mouseMoved', x, y});
    await send('Input.dispatchMouseEvent', {type: 'mousePressed', x, y, button: 'left', clickCount: 1});
    await send('Input.dispatchMouseEvent', {type: 'mouseReleased', x, y, button: 'left', clickCount: 1});
  };
  const pressed = cardId => `document.querySelector('#san-pham-${cardId} .favorite-icon-button')?.getAttribute('aria-pressed')`;

  for (const mobile of [false, true]) {
    const label = mobile ? 'Điện thoại 390 (chạm)' : 'Máy tính 1440 (chuột)';
    await device(mobile);
    // 1. Every part of card 5 is covered by the name link (stretched-link), the heart by the heart.
    await go('pages/products.php', 2, "!!document.getElementById('san-pham-5')");
    const p = await points(5);
    const parts = ['ảnh', 'giá', 'thương hiệu', 'tồn kho ("Còn hàng")', 'danh mục', 'khoảng trắng'];
    check(parts.every(k => p[k].top === 'name-link' && p[k].inside) && p.blank && p['tim'].top === 'heart',
      `${label}: ở ảnh, giá, thương hiệu, tồn kho, danh mục, khoảng trắng phần tử trên cùng là liên kết tên (stretched-link); ở tim là nút tim: ${JSON.stringify(Object.fromEntries(Object.entries(p).map(([k, v]) => [k, v.top])))}`);
    // 2. A real click / tap on each part opens the product page of that card.
    for (const part of parts) {
      await go('pages/products.php', 2, "!!document.getElementById('san-pham-5')");
      const point = (await points(5))[part];
      await press(point, mobile);
      await waitFor(`location.href.endsWith('pages/product-detail.php?id=5') && !!document.querySelector('.purchase-actions')`, part);
      check(true, `${label}: bấm vào ${part} → mở trang chi tiết sản phẩm 5`);
    }
    // 3. The heart only toggles: back to the same list and card, never the product page.
    const [path, card] = mobile ? ['index.php', 14] : ['pages/products.php?vehicle_brand=1&vehicle_model=1', 5];
    await go(path, 2, `!!document.getElementById('san-pham-${card}')`);
    const before = await evaluate(pressed(card));
    for (const expected of [before === 'true' ? 'false' : 'true', before]) {
      // A pause between the two heart taps: two quick taps at one spot would be a double tap, not two taps.
      await delay(800);
      await press((await points(card))['tim'], mobile);
      await waitFor(`location.hash==='#san-pham-${card}' && ${pressed(card)}===${JSON.stringify(expected)}`, 'heart ' + expected);
      // The page scrolls to #san-pham-N smoothly: measure once the scroll has ended.
      await delay(1500);
      const s = await evaluate(`(()=>{const r=document.getElementById('san-pham-${card}').getBoundingClientRect(),h=document.querySelector('.storefront-header')?.getBoundingClientRect().bottom||0;
        return {url:location.pathname+location.search+location.hash,top:Math.round(r.top),header:Math.round(h),scrollY:Math.round(scrollY),visible:r.top>=h-1&&r.top<innerHeight,detail:location.pathname.endsWith('product-detail.php')};})()`);
      check(!s.detail && s.url.endsWith(path.replace(/^pages\//, '') + '#san-pham-' + card) && s.visible,
        `${label}: bấm tim thẻ ${card} → ${expected === 'true' ? 'đã lưu' : 'đã bỏ'} yêu thích, ở lại ${s.url} (không mở chi tiết), thẻ hiện trong màn hình ${JSON.stringify({top:s.top,header:s.header,scrollY:s.scrollY})}`);
    }
    if (shots && mobile) { await go('pages/products.php', 2, "!!document.getElementById('san-pham-5')"); await evaluate(`scrollTo(0,0)`);
      await writeFile(join(shots, 'dien-thoai-390.png'), Buffer.from((await send('Page.captureScreenshot', {format: 'png'})).data, 'base64')); }
  }

  // 4. Desktop: cursor and hover lift; keyboard focus outlines the whole card; a mouse press does not.
  await device(false);
  await go('pages/products.php', 2, "!!document.getElementById('san-pham-5')");
  const p5 = await points(5);
  await send('Input.dispatchMouseEvent', {type: 'mouseMoved', x: p5['giá'].x, y: p5['giá'].y}); await delay(400);
  const hover = await evaluate(`(()=>{const c=document.getElementById('san-pham-5'),s=getComputedStyle(c);return {cursor:s.cursor,transform:s.transform,shadow:s.boxShadow};})()`);
  check(hover.cursor === 'pointer' && /matrix\(1, 0, 0, 1, 0, -4\)/.test(hover.transform) && hover.shadow !== 'none', `Máy tính: con trỏ bàn tay, rê chuột nhấc thẻ lên 4px và đổ bóng (như cũ): ${JSON.stringify(hover)}`);
  if (shots) { const c = await evaluate(`(()=>{const r=document.getElementById('san-pham-5').getBoundingClientRect();return {x:r.left+scrollX-24,y:r.top+scrollY-24,width:r.width+48,height:r.height+48};})()`);
    await writeFile(join(shots, 're-chuot.png'), Buffer.from((await send('Page.captureScreenshot', {format: 'png', captureBeyondViewport: true, clip: {...c, scale: 1}})).data, 'base64')); }
  await send('Input.dispatchMouseEvent', {type: 'mouseMoved', x: 5, y: 5});
  await send('Input.dispatchMouseEvent', {type: 'mousePressed', x: p5['giá'].x, y: p5['giá'].y, button: 'left', clickCount: 1});
  const mouseFocus = await evaluate(`(()=>{const c=document.getElementById('san-pham-5');return {active:document.activeElement?.className||'',outline:getComputedStyle(c).outlineStyle};})()`);
  check(mouseFocus.outline === 'none', `Máy tính: nhấn chuột vào thẻ không hiện viền focus của bàn phím: ${JSON.stringify(mouseFocus)}`);
  await send('Input.dispatchMouseEvent', {type: 'mouseReleased', x: p5['giá'].x, y: p5['giá'].y, button: 'left', clickCount: 1});
  await waitFor(`location.href.endsWith('product-detail.php?id=5')`, 'mouse release');
  await go('pages/products.php', 2, "!!document.getElementById('san-pham-14')");
  await evaluate(`(document.activeElement?.blur(), document.getElementById('san-pham-14').querySelector('.favorite-icon-button').focus(), document.activeElement.blur(), true)`);
  const tab = async () => { await send('Input.dispatchKeyEvent', {type: 'keyDown', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9}); await send('Input.dispatchKeyEvent', {type: 'keyUp', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9}); };
  const focusState = `(()=>{const a=document.activeElement,c=a.closest('.product-card'),s=c?getComputedStyle(c):null;return {name:a.classList.contains('product-card-name-link'),heart:a.classList.contains('favorite-icon-button'),
    card:c?.id||'',outline:s?s.outlineStyle+' '+s.outlineWidth+' '+s.outlineColor:'',others:[...document.querySelectorAll('.product-card')].filter(x=>x!==c&&getComputedStyle(x).outlineStyle!=='none').length};})()`;
  let state;
  for (let n = 0; n < 40; n++) { await tab(); state = await evaluate(focusState); if (state.name) break; }
  check(state.name && state.card === 'san-pham-14' && state.outline === 'solid 3px rgb(198, 32, 50)' && state.others === 0,
    `Bàn phím: Tab tới tên sản phẩm → cả thẻ có viền đỏ 3px rõ ràng, các thẻ khác không: ${JSON.stringify(state)}`);
  if (shots) { const c = await evaluate(`(()=>{const r=document.getElementById('san-pham-14').getBoundingClientRect();return {x:r.left+scrollX-24,y:r.top+scrollY-24,width:r.width+48,height:r.height+48};})()`);
    await writeFile(join(shots, 'ban-phim-focus.png'), Buffer.from((await send('Page.captureScreenshot', {format: 'png', captureBeyondViewport: true, clip: {...c, scale: 1}})).data, 'base64')); }
  await tab(); state = await evaluate(focusState);
  check(state.heart && state.card === 'san-pham-13' && state.outline.startsWith('none') && state.others === 0,
    `Bàn phím: Tab tiếp tới tim thẻ kế → tim có viền riêng, không thẻ nào có viền cả thẻ: ${JSON.stringify(state)}`);
  await evaluate(`(document.querySelector('#san-pham-14 .product-card-name-link').focus(), true)`);
  await send('Input.dispatchKeyEvent', {type: 'keyDown', key: 'Enter', code: 'Enter', windowsVirtualKeyCode: 13, text: '\r'});
  await send('Input.dispatchKeyEvent', {type: 'keyUp', key: 'Enter', code: 'Enter', windowsVirtualKeyCode: 13});
  await waitFor(`location.href.endsWith('product-detail.php?id=14')`, 'Enter');
  check(true, 'Bàn phím: Enter trên tên sản phẩm → mở trang chi tiết');
  check(problems.length === 0, 'Không có lỗi console hay exception: ' + JSON.stringify(problems));
  console.log(`Completed ${count} product card click browser checks`);
} finally {
  try { ws?.close(); } catch {}
  edge.kill();
  await delay(300);
  await rm(profile, {recursive: true, force: true}).catch(() => {});
}
