// Phase 43 browser checks (Edge headless): on a storefront page, an Admin page and the static 404 page the <head> has
// the 4 icon links; each icon loads in the page (PNG at its stated size, ico as an image); Edge itself asks for the
// tab icon once (then from its cache) and never the default /favicon.ico; no console error. Run by: php tests/favicon.php --isolated --browser.
// Optional MOTOPARTS_P43_SHOTS=<dir>: also opens a normal (visible) Edge window with three tabs (home, Admin, 404) and
// saves a picture of its tab strip, for the report; headless Edge has no tab strip to capture.
import {spawn, execFileSync} from 'node:child_process';
import {mkdtemp, readFile, rm, mkdir} from 'node:fs/promises';
import {tmpdir} from 'node:os';
import {join} from 'node:path';
const base = process.env.MOTOPARTS_UI_BASE_URL; if (!base || !base.startsWith('http://127.0.0.1:')) throw Error('Use isolated PHP test runner');
const shots = process.env.MOTOPARTS_P43_SHOTS || '';
const edgePath = 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
const delay = ms => new Promise(resolve => setTimeout(resolve, ms));
let count = 0;
const check = (ok, label) => { if (!ok) throw Error('FAIL: ' + label); count++; console.log('PASS: ' + label); };

// Starts Edge with its own profile and returns a CDP session on a new tab.
async function openEdge(headless, extra = []) {
  const profile = await mkdtemp(join(tmpdir(), 'motoparts-p43-'));
  const args = [...(headless ? ['--headless=new', '--hide-scrollbars'] : []), '--remote-debugging-port=0', '--remote-debugging-address=127.0.0.1', '--no-first-run',
    '--no-default-browser-check', `--user-data-dir=${profile}`, ...extra, 'about:blank'];
  const edge = spawn(edgePath, args, {stdio: 'ignore', windowsHide: headless});
  let port;
  for (let i = 0; i < 100; i++) { try { port = (await readFile(join(profile, 'DevToolsActivePort'), 'utf8')).split('\n')[0]; break; } catch { await delay(100); } }
  const sessions = [];
  const tab = async () => {
    const target = await (await fetch(`http://127.0.0.1:${port}/json/new?about:blank`, {method: 'PUT'})).json();
    const ws = new WebSocket(target.webSocketDebuggerUrl);
    await new Promise((resolve, reject) => { ws.onopen = resolve; ws.onerror = reject; });
    let id = 0; const pending = new Map(); const problems = []; const requests = [];
    ws.onmessage = event => { const m = JSON.parse(event.data);
      if (m.method === 'Runtime.exceptionThrown') problems.push('exception ' + (m.params.exceptionDetails.exception?.description || m.params.exceptionDetails.text));
      if (m.method === 'Runtime.consoleAPICalled' && m.params.type === 'error') problems.push('console.error ' + m.params.args.map(a => a.value).join(' '));
      if (m.method === 'Network.requestWillBeSent') requests.push(m.params.request.url);
      if (pending.has(m.id)) { const p = pending.get(m.id); pending.delete(m.id); m.error ? p.reject(Error(m.error.message)) : p.resolve(m.result); } };
    const send = (method, params = {}) => new Promise((resolve, reject) => { const key = ++id; pending.set(key, {resolve, reject}); ws.send(JSON.stringify({id: key, method, params})); });
    const evaluate = async expression => { const r = await send('Runtime.evaluate', {expression, returnByValue: true, awaitPromise: true}); if (r.exceptionDetails) throw Error(r.exceptionDetails.text + ': ' + expression); return r.result.value; };
    await send('Page.enable'); await send('Runtime.enable'); await send('Network.enable');
    const go = async (path, session) => {
      if (session !== undefined) { await send('Page.navigate', {url: base + 'p43-session.php?id=' + session}); await delay(250); }
      requests.length = 0;
      await send('Page.navigate', {url: base + path});
      for (let n = 0; n < 300; n++) { if (await evaluate(`document.readyState==='complete'`)) break; await delay(100); }
      await delay(300);
    };
    const s = {ws, send, evaluate, go, problems, requests, target};
    sessions.push(s);
    return s;
  };
  const close = async () => {
    for (const s of sessions) { try { s.ws.close(); } catch {} }
    edge.kill(); await delay(500);
    await rm(profile, {recursive: true, force: true}).catch(() => {});
  };
  return {edge, tab, close, port};
}

const headless = await openEdge(true);
try {
  const page = await headless.tab();
  await page.send('Emulation.setDeviceMetricsOverride', {width: 1440, height: 900, deviceScaleFactor: 1, mobile: false});
  // Reads the icon links of <head> and loads each one inside the page.
  const iconState = String.raw`(async()=>{const links=[...document.head.querySelectorAll('link[rel~="icon"],link[rel="apple-touch-icon"]')];
    const load=href=>new Promise(r=>{const i=new Image();i.onload=()=>r({w:i.naturalWidth,h:i.naturalHeight});i.onerror=()=>r(null);i.src=href;});
    const out=[];for(const l of links){const res=await fetch(l.href);out.push({rel:l.rel,sizes:l.getAttribute('sizes'),type:l.type,ok:res.ok,ctype:res.headers.get('content-type'),img:await load(l.href)});}
    return out;})()`;
  const pageLoads = [];
  for (const [label, path, session] of [['Trang chủ', 'index.php', 0], ['Quản trị', 'admin/index.php', 1], ['Trang lỗi 404', 'errors/404.html', 0]]) {
    await page.go(path, session);
    const before = [...page.requests]; // only what the page load itself asked for, before the checks fetch the icons
    const icons = await page.evaluate(iconState);
    const sized = icons.filter(i => /^\d+x\d+$/.test(i.sizes || ''));
    check(icons.length === 4 && icons.map(i => i.rel).join() === 'icon,icon,icon,apple-touch-icon' && icons.every(i => i.ok && i.img)
      && sized.every(i => i.img.w === Number(i.sizes.split('x')[0]) && i.img.h === Number(i.sizes.split('x')[1]))
      && /^image\/(x-icon|vnd\.microsoft\.icon)/.test(icons[0].ctype) && icons.slice(1).every(i => i.ctype.startsWith('image/png')),
      `${label}: 4 icon links in <head>; each loads (ico; PNG 32×32, 16×16, apple-touch 180×180): ${JSON.stringify(icons.map(i => [i.sizes, i.ctype, i.img && i.img.w]))}`);
    pageLoads.push(...before);
  }
  // Edge keeps tab icons in its own cache, so only the first page of the fresh profile has to ask for it.
  const asked = pageLoads.filter(u => u.includes('/assets/images/favicon/'));
  check(asked.length > 0 && !pageLoads.some(u => /\/favicon\.ico(\?|$)/.test(u) && !u.includes('/assets/images/favicon/')),
    `Edge asks for the tab icon from the favicon folder (${asked.length} request(s), cached afterwards), never the default /favicon.ico`);
  check(page.problems.length === 0, 'No console error or exception: ' + JSON.stringify(page.problems));
} finally {
  await headless.close();
}

// Report picture only: a visible Edge window, three tabs, the tab strip captured from the screen.
if (shots) {
  await mkdir(shots, {recursive: true});
  const visible = await openEdge(false, ['--window-position=40,40', '--window-size=1100,520', '--force-device-scale-factor=1']);
  try {
    const first = await visible.tab();
    await first.go('index.php', 1);
    const second = await visible.tab(); await second.go('admin/index.php');
    const third = await visible.tab(); await third.go('errors/404.html');
    await first.send('Page.bringToFront'); await delay(1500);
    // Closes the initial about:blank tab so only the three pages show.
    const list = await (await fetch(`http://127.0.0.1:${visible.port}/json/list`)).json();
    for (const t of list.filter(t => t.type === 'page' && t.url === 'about:blank')) await fetch(`http://127.0.0.1:${visible.port}/json/close/${t.id}`);
    await delay(1500);
    const script = `Add-Type -AssemblyName System.Drawing; Add-Type @'
using System; using System.Runtime.InteropServices;
public static class W { [DllImport("user32.dll")] public static extern bool SetProcessDPIAware();
  [DllImport("user32.dll")] public static extern bool SetForegroundWindow(IntPtr h);
  [DllImport("user32.dll")] public static extern bool GetWindowRect(IntPtr h, out R r);
  public struct R { public int L, T, Rt, B; } }
'@
[W]::SetProcessDPIAware() | Out-Null
$p = Get-Process -Id ${visible.edge.pid}; $h = $p.MainWindowHandle
if ($h -eq [IntPtr]::Zero) { throw 'no window' }
[W]::SetForegroundWindow($h) | Out-Null; Start-Sleep -Milliseconds 900
$r = New-Object W+R; [W]::GetWindowRect($h, [ref]$r) | Out-Null
$w = $r.Rt - $r.L - 16; $height = 92
$b = New-Object System.Drawing.Bitmap $w, $height; $g = [System.Drawing.Graphics]::FromImage($b)
$g.CopyFromScreen($r.L + 8, $r.T, 0, 0, $b.Size); $b.Save('${join(shots, 'tab-trinh-duyet.png')}'); $g.Dispose(); $b.Dispose()
"$w x $height"`;
    console.log('Tab strip picture: ' + execFileSync('powershell.exe', ['-NoProfile', '-Command', script], {encoding: 'utf8'}).trim());
  } finally {
    await visible.close();
  }
}
console.log(`Completed ${count} favicon browser checks`);
