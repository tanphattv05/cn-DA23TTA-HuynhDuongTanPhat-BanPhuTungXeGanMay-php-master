// Phase 37 browser checks: Edge with an English UI (--lang=en-US, Accept-Language en-US). The browser's own
// form messages must come out in Vietnamese (assets/js/form-validation-vi.js); a corrected form is valid again.
// Run by: php tests/vietnamese-ui.php --isolated --browser (sets MOTOPARTS_UI_BASE_URL). Optional
// MOTOPARTS_VI_SHOTS=<dir> saves the report screenshots (the browser's message is shown in a caption added by
// the test, because the native bubble is browser UI and not part of a page screenshot).
import {spawn} from 'node:child_process';
import {mkdtemp, readFile, writeFile, rm, mkdir} from 'node:fs/promises';
import {tmpdir} from 'node:os';
import {join} from 'node:path';
const base = process.env.MOTOPARTS_UI_BASE_URL; if (!base || !base.startsWith('http://127.0.0.1:')) throw Error('Use isolated PHP test runner');
const shots = process.env.MOTOPARTS_VI_SHOTS || '';
if (shots) await mkdir(shots, {recursive: true});
const profile = await mkdtemp(join(tmpdir(), 'motoparts-vi-'));
const edge = spawn('C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', ['--headless=new', '--remote-debugging-port=0', '--remote-debugging-address=127.0.0.1', '--no-first-run', '--lang=en-US', `--user-data-dir=${profile}`, 'about:blank'], {stdio: 'ignore', windowsHide: true});
const delay = ms => new Promise(resolve => setTimeout(resolve, ms));
let ws, count = 0;
const check = (ok, label) => { if (!ok) throw Error(label); count++; console.log('PASS: ' + label); };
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
  await send('Page.enable'); await send('Runtime.enable'); await send('DOM.enable');
  await send('Network.enable'); await send('Network.setUserAgentOverride', {userAgent: (await send('Browser.getVersion')).userAgent, acceptLanguage: 'en-US'});
  await send('Emulation.setDeviceMetricsOverride', {width: 1440, height: 1000, deviceScaleFactor: 1, mobile: false});
  const go = async (path, user) => {
    await send('Page.navigate', {url: base + 'vi-session.php?id=' + user}); await delay(250);
    await send('Page.navigate', {url: base + path});
    for (let n = 0; n < 300; n++) { if (await evaluate("document.readyState==='complete' && !!window.MotoPartsFormMessages")) return; await delay(100); }
    throw Error('Page or form script not ready: ' + path);
  };
  // Set the values (JSON map selector → value), run the form's own check, return the first invalid field's
  // English default message (before) and its message after the Vietnamese script (after).
  const tryForm = (form, values) => evaluate(`(()=>{const f=document.querySelector(${JSON.stringify(form)});
    for(const [s,v] of Object.entries(${JSON.stringify(values)})){const e=f.querySelector(s)||document.querySelector(s);e.value=v;e.dispatchEvent(new Event('input',{bubbles:true}));}
    const bad=[...f.elements].find(e=>e.willValidate&&!e.checkValidity());
    for(const e of f.elements) if(e.willValidate) e.setCustomValidity('');
    const first=[...f.elements].find(e=>e.willValidate&&!e.validity.valid); const before=first?first.validationMessage:'';
    const valid=f.checkValidity(); const after=first?first.validationMessage:'';
    return {valid, field:first?(first.id||first.name):'', before, after, lang:navigator.language};})()`);
  const typeInto = async (selector, text) => {
    await evaluate(`(()=>{const e=document.querySelector(${JSON.stringify(selector)});e.value='';e.focus();return 1;})()`);
    await send('Input.insertText', {text}); await delay(80);
  };
  const caption = async (form, name) => {
    if (!shots) return;
    await evaluate(`(()=>{const f=document.querySelector(${JSON.stringify(form)});const e=[...f.elements].find(x=>x.willValidate&&!x.validity.valid);if(!e)return 0;
      e.scrollIntoView({block:'center'});const r=e.getBoundingClientRect();const c=document.createElement('div');c.id='vi-caption';
      c.textContent='Thông báo của trình duyệt (validationMessage): '+e.validationMessage;
      c.style.cssText='position:absolute;z-index:99999;left:'+(r.left+scrollX)+'px;top:'+(r.bottom+scrollY+6)+'px;max-width:520px;padding:8px 12px;background:#fff8d6;color:#202328;border:2px solid #c62032;border-radius:8px;font:600 14px/1.4 system-ui;box-shadow:0 4px 14px #0003';
      document.body.append(c);e.style.outline='3px solid #c62032';return 1;})()`);
    const s = await send('Page.captureScreenshot', {format: 'png'});
    await writeFile(join(shots, name + '.png'), Buffer.from(s.data, 'base64'));
  };
  const english = text => /please|value|must|fill|select|enter|match|characters|field|file/i.test(text);
  const vietnamese = text => !/\b(please|value|must|fill|select|enter|match|characters|field|choose|file)\b/i.test(text) && /[à-ỹ]/i.test(text);
  const expect = async (label, form, values, message, shot) => {
    const r = await tryForm(form, values);
    const ok = !r.valid && (message instanceof RegExp ? message.test(r.after) : r.after === message) && vietnamese(r.after);
    check(ok, `${label}: "${r.after}" (browser default: "${r.before}")`);
    if (shot) await caption(form, shot);
    return r;
  };
  const valid = async (label, form, values) => { const r = await tryForm(form, values); check(r.valid, `${label}: corrected form is valid`); };

  // Product detail (guest): quantity 0, over the stock, decimal, empty.
  await go('pages/product-detail.php?id=1', 0);
  const lang = await evaluate('navigator.language');
  const first = await tryForm('form[action*="add_cart"]', {'#quantity': '0'});
  check(lang === 'en-US' && english(first.before), `Browser runs in English (navigator.language=${lang}, default message "${first.before}")`);
  await expect('Chi tiết sản phẩm, số lượng 0', 'form[action*="add_cart"]', {'#quantity': '0'}, 'Số lượng phải lớn hơn hoặc bằng 1.', 'trinh-duyet-tieng-anh-so-luong-0');
  await expect('Chi tiết sản phẩm, số lượng vượt tồn kho', 'form[action*="add_cart"]', {'#quantity': '9'}, 'Số lượng phải nhỏ hơn hoặc bằng 8.');
  await expect('Chi tiết sản phẩm, số lượng 1,5', 'form[action*="add_cart"]', {'#quantity': '1.5'}, 'Số lượng phải là số nguyên.');
  await expect('Chi tiết sản phẩm, số lượng trống', 'form[action*="add_cart"]', {'#quantity': ''}, 'Vui lòng nhập số lượng.');
  await valid('Chi tiết sản phẩm, số lượng 2', 'form[action*="add_cart"]', {'#quantity': '2'});
  // Register (guest): empty form, wrong email, password too short (typed). No phone box since phase 44.3.
  await go('pages/register.php', 0);
  await expect('Đăng ký, để trống', 'form:has(#password_confirm)', {}, /^Vui lòng nhập (mật khẩu|họ và tên|email)/i, 'trinh-duyet-tieng-anh-dang-ky-trong');
  await expect('Đăng ký, email sai', 'form:has(#password_confirm)', {'#fullname': 'Nguyễn Văn Bình', '#email': 'abc', '#password': 'matkhau1', '#password_confirm': 'matkhau1'}, 'Email không hợp lệ, ví dụ: ten@email.com.', 'trinh-duyet-tieng-anh-email-sai');
  check(await evaluate("!document.querySelector('#phone, [name=phone]')"), 'Đăng ký: không còn ô số điện thoại (giai đoạn 44.3)');
  await evaluate("document.querySelector('#email').value='an@vidu.vn';1");
  await typeInto('#password', '123');
  // Phase 39: one wording for both password length limits.
  await expect('Đăng ký, mật khẩu quá ngắn', 'form:has(#password_confirm)', {}, 'Mật khẩu phải từ 6 đến 64 ký tự.');
  await typeInto('#password', 'matkhau1');
  await valid('Đăng ký, dữ liệu hợp lệ', 'form:has(#password_confirm)', {'#fullname': 'Nguyễn Văn Bình', '#email': 'binh@vidu.vn', '#password_confirm': 'matkhau1'});
  // Login (guest).
  await go('pages/login.php', 0);
  await expect('Đăng nhập, để trống', 'form:has(#password)', {}, /^Vui lòng nhập (mật khẩu|email)\.$/i);
  await expect('Đăng nhập, email sai', 'form:has(#password)', {'#email': 'an@', '#password': 'x'}, 'Email không hợp lệ, ví dụ: ten@email.com.');
  await valid('Đăng nhập, dữ liệu hợp lệ', 'form:has(#password)', {'#email': 'an@vidu.vn', '#password': 'matkhau1'});
  // Cart, checkout, profile, addresses (customer).
  await go('pages/cart.php', 2);
  await expect('Giỏ hàng, số lượng âm', '#cart-update', {'#cart-quantity-1': '-1'}, /^.+ phải lớn hơn hoặc bằng 0\.$/);
  await expect('Giỏ hàng, số lượng vượt tồn kho', '#cart-update', {'#cart-quantity-1': '99'}, /^.+ phải nhỏ hơn hoặc bằng 8\.$/);
  await valid('Giỏ hàng, số lượng 1', '#cart-update', {'#cart-quantity-1': '1'});
  await go('pages/checkout.php', 2);
  await expect('Thanh toán, địa chỉ trống', 'form:has(#address)', {'#address': ''}, /^Vui lòng nhập .+\.$/);
  await expect('Thanh toán, số điện thoại sai', 'form:has(#address)', {'#address': '12 Lê Lợi', '#phone': '091234567'}, 'Số điện thoại phải gồm đúng 10 chữ số và bắt đầu bằng số 0, ví dụ: 0912345678.');
  await valid('Thanh toán, dữ liệu hợp lệ', 'form:has(#address)', {'#fullname': 'Nguyễn Văn An', '#phone': '0901234567', '#address': '12 Lê Lợi'});
  await go('pages/profile.php', 2);
  const profileForm = await evaluate("(()=>{const f=[...document.querySelectorAll('main form')].find(f=>[...f.elements].some(e=>e.required));if(!f)return '';f.setAttribute('data-vi-test','profile');return 'form[data-vi-test=\"profile\"]';})()");
  check(profileForm !== '', 'Hồ sơ có form với ô bắt buộc');
  const profileField = await evaluate(`(()=>{const e=[...document.querySelector('form[data-vi-test="profile"]').elements].find(e=>e.required&&e.id);return '#'+e.id;})()`);
  await expect('Hồ sơ, ô bắt buộc để trống', profileForm, {[profileField]: ''}, /^Vui lòng nhập .+\.$/);
  await go('pages/addresses.php', 2);
  await expect('Sổ địa chỉ, địa chỉ trống', 'form:has(#address)', {'#address': ''}, /^Vui lòng nhập .+\.$/);
  // Admin forms: product (text, select, number, file), category, vehicle model.
  await go('admin/product-form.php', 1);
  await expect('Quản trị sản phẩm, tên trống', 'form[action*="save-product"]', {}, 'Vui lòng nhập tên sản phẩm.');
  await expect('Quản trị sản phẩm, chưa chọn danh mục', 'form[action*="save-product"]', {'#name': 'Bugi mới'}, 'Vui lòng chọn danh mục.');
  await expect('Quản trị sản phẩm, tồn kho âm', 'form[action*="save-product"]', {'#category_id': '1', '#price': '150.000', '#stock': '-1'}, 'Tồn kho phải lớn hơn hoặc bằng 0.');
  await expect('Quản trị sản phẩm, tồn kho số lẻ', 'form[action*="save-product"]', {'#stock': '1.5'}, 'Tồn kho phải là số nguyên.');
  await valid('Quản trị sản phẩm, dữ liệu hợp lệ', 'form[action*="save-product"]', {'#stock': '5'});
  const picker = await evaluate("(()=>{const b=document.querySelector('[data-file-input]');const i=b.querySelector('input[type=file]');return {button:b.querySelector('label').textContent.trim(),name:b.querySelector('[data-file-name]').textContent.trim(),hidden:getComputedStyle(i).opacity==='0',focusable:i.tabIndex>=0};})()");
  check(picker.button === 'Chọn tệp' && picker.name === 'Chưa chọn tệp' && picker.hidden && picker.focusable, 'Ô chọn tệp: nút "Chọn tệp", dòng "Chưa chọn tệp", ô gốc ẩn nhưng vẫn Tab tới được: ' + JSON.stringify(picker));
  if (shots) { await evaluate("document.querySelector('[data-file-input]').scrollIntoView({block:'center'});1"); const s = await send('Page.captureScreenshot', {format: 'png'}); await writeFile(join(shots, 'trinh-duyet-tieng-anh-o-chon-tep.png'), Buffer.from(s.data, 'base64')); }
  const doc = await send('DOM.getDocument', {depth: 1});
  const node = await send('DOM.querySelector', {nodeId: doc.root.nodeId, selector: '#image'});
  const png = join(profile, 'anh-san-pham.png');
  await writeFile(png, Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=', 'base64'));
  await send('DOM.setFileInputFiles', {nodeId: node.nodeId, files: [png]}); await delay(200);
  check(await evaluate("document.querySelector('[data-file-name]').textContent.trim()") === 'anh-san-pham.png', 'Ô chọn tệp hiện tên tệp đã chọn');
  await go('admin/category-form.php', 1);
  await expect('Quản trị danh mục, tên trống', 'form[action*="save-category"]', {}, /^Vui lòng nhập tên danh mục\.$/i);
  await valid('Quản trị danh mục, dữ liệu hợp lệ', 'form[action*="save-category"]', {'#name': 'Đèn xe'});
  await go('admin/vehicles.php?type=models', 1);
  await expect('Quản trị dòng xe, chưa chọn hãng', 'form[action*="save-vehicle"]', {'#vehicle-parent': ''}, /^Vui lòng chọn .+\.$/);
  // Admin dashboard in the English browser (screenshot only).
  if (shots) { await go('admin/index.php', 1); const s = await send('Page.captureScreenshot', {format: 'png', captureBeyondViewport: true, clip: {x: 0, y: 0, width: 1440, height: 1300, scale: 1}}); await writeFile(join(shots, 'trinh-duyet-tieng-anh-tong-quan.png'), Buffer.from(s.data, 'base64')); }
  // Live DOM after every script ran (AdminLTE adds screen-reader text at runtime): no English word left.
  const forbidden = ['admin','dashboard','top','completed','pending','confirmed','shipping','cancelled','cod','chat','login','logout','sign','register','cart','checkout','order','search','submit','cancel','close','ok','yes','no','next','previous','prev','page','menu','home','profile','account','settings','upload','file','choose','error','invalid','please','must','required','success','warning','not found','forbidden','server','online','hotline','sale','banner','avatar','view','edit','delete','save','back','more','all','filter','reset','total','price','status','date','skip','navigation','main','content'];
  const liveText = String.raw`(()=>{const parts=[document.title,document.body.textContent];document.querySelectorAll('[placeholder],[title],[aria-label],[alt]').forEach(e=>['placeholder','title','aria-label','alt'].forEach(a=>{if(e.hasAttribute(a))parts.push(e.getAttribute(a));}));
    document.querySelectorAll('script,style,noscript,template').forEach(e=>parts.push('\u0000'));const clone=document.body.cloneNode(true);clone.querySelectorAll('script,style,noscript,template').forEach(e=>e.remove());parts[1]=clone.textContent;
    return {text:parts.join('\n').replace(/MotoParts/g,' ').replace(/[\w.+-]+@[\w.-]+/g,' '),lang:document.documentElement.lang};})()`;
  for (const [path, user] of [['index.php',0],['pages/product-detail.php?id=1',0],['pages/register.php',0],['pages/login.php',0],['pages/cart.php',2],['pages/checkout.php',2],['pages/profile.php',2],['pages/addresses.php',2],['admin/index.php',1],['admin/orders.php',1],['admin/product-form.php',1],['admin/category-form.php',1],['admin/vehicles.php?type=models',1],['admin/messages.php?id=1',1],['admin/customers.php',1]]) {
    await go(path, user); await delay(200);
    const live = await evaluate(liveText);
    const found = forbidden.filter(w => new RegExp('(?<![\\p{L}\\p{N}])' + w + '(?![\\p{L}\\p{N}])', 'iu').test(live.text));
    check(live.lang === 'vi' && found.length === 0, `Live DOM ${path} (${user === 1 ? 'quản trị' : user === 2 ? 'khách hàng' : 'khách'}): lang="vi", no English word${found.length ? ' — found: ' + found.map(w => { const m = new RegExp('(?<![\\p{L}\\p{N}])' + w + '(?![\\p{L}\\p{N}])', 'iu').exec(live.text); return w + ' «' + live.text.slice(Math.max(0, m.index - 40), m.index + 40).replace(/\s+/g, ' ') + '»'; }).join('; ') : ''}`);
  }
  check(problems.length === 0, 'Không lỗi console / exception: ' + JSON.stringify(problems));
  console.log(`Completed ${count} Vietnamese browser checks.`);
} finally {
  if (ws?.readyState === WebSocket.OPEN) { ws.send(JSON.stringify({id: 999999, method: 'Browser.close'})); ws.close(); }
  edge.kill(); await delay(300); await rm(profile, {recursive: true, force: true}).catch(() => {});
}
