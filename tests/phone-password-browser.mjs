// Phase 39 browser checks: Edge with an English UI (--lang=en-US). The password boxes of register, the phone and
// password boxes of profile ("Đổi mật khẩu"), and the phone boxes of address book and checkout give Vietnamese
// messages (register has no phone box since phase 44.3); a phone typed or pasted with
// spaces, dots or "+84" becomes the 10-digit form. Run by: php tests/phone-password.php --isolated --browser.
// Optional MOTOPARTS_P39_SHOTS=<dir> saves the report screenshots (the browser's message is shown in a caption
// added by the test, because the native bubble is browser UI and not part of a page screenshot).
import {spawn} from 'node:child_process';
import {mkdtemp, readFile, writeFile, rm, mkdir} from 'node:fs/promises';
import {tmpdir} from 'node:os';
import {join} from 'node:path';
const base = process.env.MOTOPARTS_UI_BASE_URL; if (!base || !base.startsWith('http://127.0.0.1:')) throw Error('Use isolated PHP test runner');
const shots = process.env.MOTOPARTS_P39_SHOTS || '';
if (shots) await mkdir(shots, {recursive: true});
const profile = await mkdtemp(join(tmpdir(), 'motoparts-p39-'));
const edge = spawn('C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', ['--headless=new', '--remote-debugging-port=0', '--remote-debugging-address=127.0.0.1', '--no-first-run', '--lang=en-US', '--hide-scrollbars', `--user-data-dir=${profile}`, 'about:blank'], {stdio: 'ignore', windowsHide: true});
const delay = ms => new Promise(resolve => setTimeout(resolve, ms));
let ws, count = 0;
const check = (ok, label) => { if (!ok) throw Error('FAIL: ' + label); count++; console.log('PASS: ' + label); };
const PHONE = 'Số điện thoại phải gồm đúng 10 chữ số và bắt đầu bằng số 0, ví dụ: 0912345678.';
const LENGTH = 'Mật khẩu phải từ 6 đến 64 ký tự.';
const CONFIRM = 'Mật khẩu xác nhận không khớp.';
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
  await send('Network.enable'); await send('Network.setUserAgentOverride', {userAgent: (await send('Browser.getVersion')).userAgent, acceptLanguage: 'en-US'});
  await send('Emulation.setDeviceMetricsOverride', {width: 1280, height: 1000, deviceScaleFactor: 1, mobile: false});
  const go = async (path, user) => {
    await send('Page.navigate', {url: base + 'p39-session.php?id=' + user}); await delay(250);
    await send('Page.navigate', {url: base + path});
    for (let n = 0; n < 300; n++) { if (await evaluate("document.readyState==='complete' && !!window.MotoPartsFormMessages")) return; await delay(100); }
    throw Error('Page or form script not ready: ' + path);
  };
  const english = await evaluate(`(()=>{const i=document.createElement('input');i.type='number';i.min='1';i.value='0';document.body.append(i);i.checkValidity();const m=i.validationMessage;i.remove();return navigator.language+'|'+m;})()`).catch(() => '');
  // Type text key by key (as a person would), then read the box.
  const type = async (selector, text) => {
    await evaluate(`(()=>{const e=document.querySelector(${JSON.stringify(selector)});e.value='';e.focus();e.dispatchEvent(new Event('input',{bubbles:true}));return 1;})()`);
    for (const ch of text) await send('Input.insertText', {text: ch});
    await delay(60);
    return evaluate(`document.querySelector(${JSON.stringify(selector)}).value`);
  };
  // Paste text through a real paste event (clipboard data), then read the box.
  const paste = (selector, text) => evaluate(`(()=>{const e=document.querySelector(${JSON.stringify(selector)});e.value='';e.focus();const d=new DataTransfer();d.setData('text/plain',${JSON.stringify(text)});
    e.dispatchEvent(new ClipboardEvent('paste',{clipboardData:d,bubbles:true,cancelable:true}));return e.value;})()`);
  // The browser's message for one box of a form (after the form's own check).
  const messageOf = (selector) => evaluate(`(()=>{const e=document.querySelector(${JSON.stringify(selector)});e.form.checkValidity();return {valid:e.validity.valid,message:e.validationMessage,before:e.validity.customError};})()`);
  const caption = async (selector, name) => {
    if (!shots) return;
    await evaluate(`(()=>{const e=document.querySelector(${JSON.stringify(selector)});e.scrollIntoView({block:'center'});const r=e.getBoundingClientRect();const c=document.createElement('div');
      c.textContent='Thông báo của trình duyệt (validationMessage): '+e.validationMessage;
      c.style.cssText='position:absolute;z-index:99999;left:'+(r.left+scrollX)+'px;top:'+(r.bottom+scrollY+6)+'px;max-width:520px;padding:8px 12px;background:#fff8d6;color:#202328;border:2px solid #c62032;border-radius:8px;font:600 14px/1.4 system-ui;box-shadow:0 4px 14px #0003';
      document.body.append(c);e.style.outline='3px solid #c62032';return 1;})()`);
    const s = await send('Page.captureScreenshot', {format: 'png'});
    await writeFile(join(shots, name + '.png'), Buffer.from(s.data, 'base64'));
  };
  const set = (pairs) => evaluate(`(()=>{for(const [s,v] of Object.entries(${JSON.stringify(pairs)})){const e=document.querySelector(s);e.value=v;e.dispatchEvent(new Event('input',{bubbles:true}));}return 1;})()`);

  // Register (guest).
  await go('pages/register.php', 0);
  check(english.startsWith('en-US|') && /greater than or equal/i.test(english), 'Browser language is English: ' + english);
  // Phase 44.3: register asks no phone.
  check(await evaluate("!document.querySelector('#phone, [name=phone], #phone-help') && !document.querySelector('main').innerText.includes('Số điện thoại')"), 'Register: no phone box, label or hint (phase 44.3)');
  await set({'#fullname': 'Nguyễn Văn Bình', '#email': 'binh@vidu.vn'});
  await type('#password', '12345');
  let r;
  r = await messageOf('#password');
  check(!r.valid && r.message === LENGTH, `Register password 5 characters: "${r.message}"`);
  await type('#password', 'matkhau1'); await type('#password_confirm', 'matkhau2');
  r = await messageOf('#password_confirm');
  check(!r.valid && r.message === CONFIRM, `Register different confirmation: "${r.message}"`);
  await type('#password_confirm', 'matkhau1');
  check(await evaluate("document.querySelector('form:has(#password_confirm)').checkValidity()"), 'Register: corrected form is valid');
  check(await evaluate("document.querySelector('#password').maxLength===64 && document.querySelector('#password-help').textContent.trim()==='Mật khẩu từ 6 đến 64 ký tự.'"),
    'Register: hint "Mật khẩu từ 6 đến 64 ký tự." under the password box');

  // Profile (customer 2): phone, then "Đổi mật khẩu".
  await go('pages/profile.php', 2);
  check(await type('#phone', '0912 345 678') === '0912345678' && await type('#phone', '0912.345.678') === '0912345678' && await type('#phone', '+84912345678') === '0912345678',
    'Profile: typing "0912 345 678", "0912.345.678" or "+84912345678" gives 0912345678 (maxlength 10 kept)');
  check(await paste('#phone', '+84 912 345 678') === '0912345678' && await paste('#phone', '0912-345-678') === '0912345678', 'Profile: pasting "+84 912 345 678" or "0912-345-678" gives 0912345678');
  check(await evaluate("document.querySelector('#phone-help').textContent.trim()==='Nhập 10 chữ số, ví dụ: 0912345678.'"), 'Profile: hint "Nhập 10 chữ số, ví dụ: 0912345678." under the phone box');
  await type('#phone', '091234567');
  r = await messageOf('#phone');
  check(!r.valid && r.message === PHONE, `Profile phone 9 digits: "${r.message}"`);
  await type('#phone', '0912345678');
  await type('#new_password', 'abc');
  r = await messageOf('#new_password');
  check(!r.valid && r.message === LENGTH, `Profile new password 3 characters: "${r.message}"`);
  await type('#new_password', 'mậtkhẩu9'); await type('#password_confirm', 'mậtkhẩu8');
  r = await messageOf('#password_confirm');
  check(!r.valid && r.message === CONFIRM, `Profile different confirmation: "${r.message}"`);
  await type('#new_password', 'abc');
  await messageOf('#new_password');
  await caption('#new_password', 'ho-so-doi-mat-khau');
  check(await evaluate("!document.querySelector('#current_password').minLength || document.querySelector('#current_password').minLength<0"), 'Profile: the current password box has no length rule');

  // Address book (customer 3) and checkout (customer 3, one product in the cart).
  await go('pages/addresses.php', 3);
  await set({'#fullname': 'Người nhận', '#address': '5 Hai Bà Trưng'});
  await type('#phone', '091234567');
  r = await messageOf('#phone');
  check(!r.valid && r.message === PHONE, `Address book phone 9 digits: "${r.message}"`);
  await caption('#phone', 'so-dia-chi-so-dien-thoai');
  check(await paste('#phone', '+84 912 345 678') === '0912345678' && (await messageOf('#phone')).valid, 'Address book: pasted "+84 912 345 678" → 0912345678, valid');
  await go('pages/checkout.php', 3);
  await set({'#fullname': 'Người nhận', '#address': '5 Hai Bà Trưng'});
  await type('#phone', '091234567');
  r = await messageOf('#phone');
  check(!r.valid && r.message === PHONE, `Checkout phone 9 digits: "${r.message}"`);
  await caption('#phone', 'thanh-toan-so-dien-thoai');
  check(await type('#phone', '0912 345 678') === '0912345678' && (await messageOf('#phone')).valid, 'Checkout: typed "0912 345 678" → 0912345678, valid');
  check(problems.length === 0, 'No console error or exception: ' + JSON.stringify(problems));
  console.log(`Completed ${count} phone and password browser checks`);
} finally {
  try { ws?.close(); } catch {}
  edge.kill();
  await delay(300);
  await rm(profile, {recursive: true, force: true}).catch(() => {});
}
