// Optional browser smoke test for the chat widget and Admin inbox (Node 22+, installed Edge).
// Started by: php tests/storefront-admin-chat.php --isolated --chat-browser (isolated server only).
import {spawn} from 'node:child_process';
import {mkdtemp, readFile, rm} from 'node:fs/promises';
import {tmpdir} from 'node:os';
import {join} from 'node:path';

const base = process.env.MOTOPARTS_CHAT_BASE_URL;
const customerId = process.env.MOTOPARTS_CHAT_CUSTOMER;
const conversationId = process.env.MOTOPARTS_CHAT_CONVERSATION;
if (!base || !customerId || !conversationId || !/^http:\/\/127\.0\.0\.1:\d+\//.test(base)) throw Error('Run through storefront-admin-chat.php --chat-browser');
const profile = await mkdtemp(join(tmpdir(), 'motoparts-chat-browser-'));
const edge = spawn('C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', [
  '--headless=new', '--remote-debugging-port=0', '--remote-debugging-address=127.0.0.1',
  '--no-first-run', `--user-data-dir=${profile}`, 'about:blank'
], {stdio: 'ignore', windowsHide: true});
const delay = ms => new Promise(resolve => setTimeout(resolve, ms));
let ws, count = 0;
const check = (ok, label) => { if (!ok) throw Error('FAIL: ' + label); count++; console.log('PASS: browser ' + label); };

// Minimal cookie-aware client for the "other side" of the conversation.
function client() {
  let cookie = '';
  return async (path, body) => {
    const response = await fetch(base + path, {method: body ? 'POST' : 'GET', redirect: 'manual',
      headers: {Accept: 'application/json', ...(cookie ? {Cookie: cookie} : {}), ...(body ? {'Content-Type': 'application/x-www-form-urlencoded'} : {})},
      body: body ? new URLSearchParams(body) : undefined});
    const set = response.headers.getSetCookie ? response.headers.getSetCookie() : [];
    for (const line of set) { const pair = line.split(';')[0]; if (pair.startsWith('PHPSESSID=')) cookie = pair; }
    return {status: response.status, text: await response.text()};
  };
}

try {
  let port;
  for (let i = 0; i < 100; i++) { try { port = (await readFile(join(profile, 'DevToolsActivePort'), 'utf8')).split('\n')[0]; break; } catch { await delay(100); } }
  if (!port) throw Error('Edge debugging port unavailable');
  const target = await (await fetch(`http://127.0.0.1:${port}/json/new?about:blank`, {method: 'PUT'})).json();
  ws = new WebSocket(target.webSocketDebuggerUrl);
  await new Promise((resolve, reject) => { ws.onopen = resolve; ws.onerror = reject; });
  let id = 0; const pending = new Map();
  ws.onmessage = event => { const m = JSON.parse(event.data); if (pending.has(m.id)) { const p = pending.get(m.id); pending.delete(m.id); clearTimeout(p.timer); m.error ? p.reject(Error(m.error.message)) : p.resolve(m.result); } };
  const send = (method, params = {}) => new Promise((resolve, reject) => { const key = ++id; const timer = setTimeout(() => { pending.delete(key); reject(Error('CDP timeout ' + method)); }, 15000); pending.set(key, {resolve, reject, timer}); ws.send(JSON.stringify({id: key, method, params})); });
  const evaluate = async expression => { const r = await send('Runtime.evaluate', {expression, returnByValue: true, awaitPromise: true}); if (r.exceptionDetails) throw Error(r.exceptionDetails.text + ': ' + expression); return r.result.value; };
  const waitFor = async (expression, ms = 12000) => { for (let i = 0; i < ms / 100; i++) { if (await evaluate(expression)) return true; await delay(100); } return false; };
  const open = async path => { await send('Page.navigate', {url: base + path}); return waitFor('document.readyState === "complete"'); };
  await send('Page.enable');
  await send('Emulation.setFocusEmulationEnabled', {enabled: true});
  await send('Emulation.setDeviceMetricsOverride', {width: 1280, height: 900, deviceScaleFactor: 1, mobile: false});

  // ---- Customer widget.
  await open(`chat-session.php?id=${customerId}&role=customer`);
  check(await open(''), 'customer home loaded');
  check(await waitFor('!document.getElementById("chat-badge").hidden && document.getElementById("chat-badge").textContent === "1"'), 'unread badge shows store message before opening');
  const launcher = await evaluate('(()=>{const r=document.getElementById("chat-launcher").getBoundingClientRect();return {right:innerWidth-r.right,bottom:innerHeight-r.bottom,w:r.width};})()');
  check(launcher.right >= 0 && launcher.right <= 40 && launcher.bottom >= 0 && launcher.bottom <= 40, 'launcher floats at bottom right');
  check(await evaluate('document.getElementById("chat-panel").hidden && document.getElementById("chat-launcher").getAttribute("aria-expanded")==="false"'), 'panel closed initially');
  await evaluate('document.getElementById("chat-launcher").click()');
  check(await waitFor('!document.getElementById("chat-panel").hidden && document.querySelectorAll("#chat-messages li").length === 1'), 'opening shows conversation');
  check(await evaluate('document.querySelector("#chat-messages .chat-bubble").textContent.includes("<img src=x") && !document.querySelector("#chat-messages img") && window.__chatXss === undefined'), 'stored XSS rendered as text only');
  check(await evaluate('document.querySelector("#chat-messages .chat-meta").textContent.startsWith("Cửa hàng")'), 'store message labelled Cửa hàng');
  check(await waitFor('document.getElementById("chat-badge").hidden'), 'opening marks messages read (badge hidden)');
  check(await evaluate('fetch("pages/chat.php?after_id=0",{credentials:"same-origin"}).then(r=>r.json()).then(d=>d.unread===0)'), 'server unread is 0 after opening');
  check(await evaluate('document.activeElement === document.getElementById("chat-body")'), 'focus moves to message box');
  await evaluate('(()=>{const t=document.getElementById("chat-body");t.value="Xin chào <b>shop</b>";t.dispatchEvent(new KeyboardEvent("keydown",{key:"Enter",bubbles:true,cancelable:true}));})()');
  check(await waitFor('document.querySelectorAll("#chat-messages li.mine").length === 1 && document.getElementById("chat-body").value === ""'), 'Enter sends message and clears box');
  check(await evaluate('document.querySelector("#chat-messages li.mine .chat-bubble").textContent === "Xin chào <b>shop</b>" && !document.querySelector("#chat-messages b")'), 'own message rendered as text');
  await evaluate('document.getElementById("chat-body").value="   "; document.getElementById("chat-form").requestSubmit()');
  check(await waitFor('document.getElementById("chat-status").textContent.includes("Vui lòng nhập")'), 'empty message blocked client side');

  // Store replies from a separate Admin session; the open widget must pick it up by polling.
  const admin = client();
  await admin(`chat-session.php?id=1&role=admin`);
  const inbox = await admin(`admin/messages.php?id=${conversationId}`);
  const token = (inbox.text.match(/id="admin-chat-form"[\s\S]*?name="csrf_token" value="([^"]+)"/) || [])[1];
  check(inbox.status === 200 && inbox.text.includes('Xin chào &lt;b&gt;shop&lt;/b&gt;') && token, 'Admin sees customer message');
  const reply = await admin('admin/save-message.php', {csrf_token: token, conversation_id: conversationId, operation: 'send', body: 'Shop đã nhận <i>tin</i>'});
  check(reply.status === 201, 'Admin reply accepted');
  check(await waitFor('Array.from(document.querySelectorAll("#chat-messages .chat-bubble")).some(e=>e.textContent==="Shop đã nhận <i>tin</i>")', 10000), 'open widget receives reply by polling');
  await evaluate('document.getElementById("chat-panel").dispatchEvent(new KeyboardEvent("keydown",{key:"Escape",bubbles:true}))');
  check(await evaluate('document.getElementById("chat-panel").hidden && document.activeElement === document.getElementById("chat-launcher")'), 'Escape closes panel and restores focus');

  // ---- Mobile layout.
  await send('Emulation.setDeviceMetricsOverride', {width: 390, height: 844, deviceScaleFactor: 1, mobile: true});
  await open('pages/products.php');
  await evaluate('document.getElementById("chat-launcher").click()');
  check(await waitFor('!document.getElementById("chat-panel").hidden'), 'mobile panel opens');
  const panel = await evaluate('(()=>{const r=document.getElementById("chat-panel").getBoundingClientRect();return {w:r.width,h:r.height,l:r.left,t:r.top};})()');
  check(panel.w >= 370 && panel.h >= 600 && panel.l >= 0 && panel.t >= 0, 'mobile panel nearly full screen');
  check(await evaluate('document.documentElement.scrollWidth <= document.documentElement.clientWidth'), 'mobile no horizontal overflow');

  // ---- Admin inbox UI.
  await send('Emulation.setDeviceMetricsOverride', {width: 1280, height: 900, deviceScaleFactor: 1, mobile: false});
  await open('chat-session.php?id=1&role=admin');
  check(await open(`admin/messages.php?id=${conversationId}`), 'Admin inbox loaded');
  check(await waitFor('document.querySelectorAll("#admin-chat-messages li").length === 3'), 'Admin thread shows history');
  const customer = client();
  await customer(`chat-session.php?id=${customerId}&role=customer`);
  const home = await customer('');
  const ctoken = (home.text.match(/id="chat-form"[\s\S]*?name="csrf_token" value="([^"]+)"/) || [])[1];
  const sent = await customer('actions/chat.php', {csrf_token: ctoken, operation: 'send', body: '<img src=x onerror="window.__chatXss=1">Hỏi thêm'});
  check(sent.status === 201, 'customer sends follow-up from another session');
  check(await waitFor('document.querySelectorAll("#admin-chat-messages li").length === 4', 10000), 'Admin thread receives message by polling');
  check(await evaluate('!document.querySelector("#admin-chat-messages img") && window.__chatXss === undefined'), 'Admin renders customer HTML as text');
  check(await waitFor('document.getElementById("admin-chat-badge").hidden'), 'Admin viewing conversation clears sidebar badge');
  await evaluate('(()=>{const t=document.getElementById("admin-chat-body");t.value="Trả lời từ Admin";t.dispatchEvent(new KeyboardEvent("keydown",{key:"Enter",bubbles:true,cancelable:true}));})()');
  // Seeded store message + polled reply + this UI reply are all the store's own messages.
  check(await waitFor('document.querySelectorAll("#admin-chat-messages li.mine").length === 3 && document.getElementById("admin-chat-body").value === ""'), 'Admin reply via UI');
  console.log(`Completed ${count} chat browser checks.`);
} finally {
  try { ws?.close(); } catch {}
  edge.kill();
  await delay(500);
  await rm(profile, {recursive: true, force: true}).catch(() => {});
}
