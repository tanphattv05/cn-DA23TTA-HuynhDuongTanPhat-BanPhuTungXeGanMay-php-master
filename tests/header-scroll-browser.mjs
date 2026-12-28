// Phase 44 browser checks (Edge headless) at 1440 and 390 on the catalog (24 products, 12 per page; 1440×700 and 390×844 so the page scrolls more than 1000px): the header shows at the top,
// hides after scrolling down 1000px, comes back after 20px up (also in 1px steps, like a light drag); a 3px wobble
// changes nothing; it stays while "Sản phẩm" / "Tài khoản" (1440) or ☰ (390) is open; Tab into a hidden header shows
// it; reduced motion has no slide; anchors stop below it; the chat box stays clickable above it; Admin has none of it;
// no sideways overflow; no console error. Run by: php tests/header-scroll.php --isolated --browser.
// Optional MOTOPARTS_P44_SHOTS=<dir> saves the report pictures (header hidden while scrolling, back after scrolling up).
import {spawn} from 'node:child_process';
import {mkdtemp, readFile, writeFile, rm, mkdir} from 'node:fs/promises';
import {tmpdir} from 'node:os';
import {join} from 'node:path';
const base = process.env.MOTOPARTS_UI_BASE_URL; if (!base || !base.startsWith('http://127.0.0.1:')) throw Error('Use isolated PHP test runner');
const shots = process.env.MOTOPARTS_P44_SHOTS || '';
if (shots) await mkdir(shots, {recursive: true});
const profile = await mkdtemp(join(tmpdir(), 'motoparts-p44-'));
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
  const go = async (path, user) => {
    await send('Page.navigate', {url: base + 'p44-session.php?id=' + user}); await delay(250);
    await send('Page.navigate', {url: base + path});
    for (let n = 0; n < 300; n++) { if (await evaluate(`document.readyState==='complete'`)) break; await delay(100); }
    await delay(300);
  };
  // Scrolls without the smooth animation, one jump; then waits for the frame and the 200ms slide.
  const scrollTo = async y => { await evaluate(`scrollTo({top:${y},behavior:'instant'}),1`); await delay(450); };
  const scrollSteps = async (by, steps) => { for (let i = 0; i < steps; i++) { await evaluate(`scrollBy({top:${by},behavior:'instant'}),1`); await delay(30); } await delay(450); };
  const state = () => evaluate(`(()=>{const h=document.querySelector('.storefront-header'),r=h.getBoundingClientRect();
    return {top:Math.round(r.top),bottom:Math.round(r.bottom),hidden:h.classList.contains('is-hidden'),y:Math.round(scrollY),
      fits:document.documentElement.scrollWidth<=document.documentElement.clientWidth};})()`);
  const shown = s => s.top === 0 && !s.hidden;
  const gone = s => s.bottom <= 0 && s.hidden;
  const key = async (keyName, code, keyCode, shift = false) => {
    for (const type of ['keyDown', 'keyUp']) await send('Input.dispatchKeyEvent', {type, key: keyName, code, windowsVirtualKeyCode: keyCode, modifiers: shift ? 8 : 0});
    await delay(80);
  };
  // Closes any open menu the way a mouse user would (click on the page), and leaves no focus in the header.
  const reset = async () => {
    await evaluate(`(()=>{document.querySelectorAll('.storefront-header .dropdown-menu.show').forEach(m=>bootstrap.Dropdown.getOrCreateInstance(m.previousElementSibling).hide());
      const c=document.querySelector('#mainNavbar.show');if(c)bootstrap.Collapse.getOrCreateInstance(c).hide();document.activeElement?.blur();return 1;})()`);
    await delay(450); await scrollTo(0);
  };
  const shot = async name => { if (!shots) return; const r = await send('Page.captureScreenshot', {format: 'png'}); await writeFile(join(shots, name + '.png'), Buffer.from(r.data, 'base64')); };

  for (const width of [1440, 390]) {
    const narrow = width === 390;
    await send('Emulation.setDeviceMetricsOverride', {width, height: narrow ? 844 : 700, deviceScaleFactor: 1, mobile: false});
    await send('Emulation.setEmulatedMedia', {features: [{name: 'prefers-reduced-motion', value: 'no-preference'}]});
    await go('pages/products.php', 2);
    const tall = await evaluate('document.documentElement.scrollHeight - innerHeight');
    const far = Math.min(1600, tall - 10); // further down than 1000px, inside the page
    const start = await state();
    const header = await evaluate(`(()=>{const h=document.querySelector('.storefront-header'),c=getComputedStyle(h);return {position:c.position,z:c.zIndex,duration:c.transitionDuration,
      pad:getComputedStyle(document.documentElement).scrollPaddingTop,height:h.offsetHeight};})()`);
    check(tall > 1100 && shown(start) && start.fits && header.position === 'sticky' && header.z === '1020' && header.duration === '0.2s' && header.pad === header.height + 'px',
      `${width}: at the top the header shows; sticky, z-index 1020, 0.2s slide, scroll-padding-top = header height; no overflow: ${JSON.stringify({tall, ...start, ...header})}`);
    // Near the top (less than the header height) it never hides.
    await scrollTo(Math.floor(header.height / 2));
    check(shown(await state()), `${width}: scrolled less than the header height: still shown`);
    await scrollTo(1000);
    const down = await state();
    check(gone(down) && down.fits, `${width}: scrolled down 1000px: hidden (bottom ${down.bottom} ≤ 0); no overflow`);
    await shot(`header-an-${width}`);
    await scrollSteps(3, 1); await scrollSteps(-3, 1);
    check(gone(await state()), `${width}: hidden, then 3px down and 3px up: still hidden`);
    await scrollSteps(-20, 1);
    const up = await state();
    check(shown(up), `${width}: scrolled up 20px: shown again (top ${up.top})`);
    await shot(`header-hien-${width}`);
    await scrollSteps(3, 1); await scrollSteps(-3, 1);
    check(shown(await state()), `${width}: shown, then 3px down and 3px up: still shown`);
    await scrollTo(far); check(gone(await state()), `${width}: hidden again at ${far}`);
    await scrollSteps(-1, 12);
    check(shown(await state()), `${width}: a light drag up in 1px steps (12px in all) shows it`);

    // Menus open: scrolling down does not hide the header.
    const menus = narrow ? [['☰', '.navbar-toggler']] : [['Sản phẩm', '#navbar-products-toggle'], ['Tài khoản', '#customer-account-toggle']];
    for (const [label, selector] of menus) {
      await reset();
      await evaluate(`document.querySelector(${JSON.stringify(selector)}).click(),1`); await delay(500);
      const open = await evaluate(`document.querySelector(${JSON.stringify(selector)}).getAttribute('aria-expanded')==='true'`);
      await evaluate('document.activeElement?.blur(),1');
      await scrollTo(1000);
      const s = await state();
      check(open && shown(s) && s.y >= 900 && s.fits, `${width}: menu "${label}" open, scrolled down to ${s.y}: the header stays`);
      if (narrow) {
        const inner = await evaluate(`(()=>{const c=document.querySelector('#mainNavbar'),r=c.getBoundingClientRect();return {bottom:r.bottom,scroll:getComputedStyle(c).overflowY};})()`);
        check(inner.bottom <= 844 + 1 && inner.scroll === 'auto', `${width}: the open ☰ menu fits the screen and scrolls inside itself (bottom ${Math.round(inner.bottom)})`);
      }
    }
    await reset();

    // Keyboard: hidden header, Tab from the skip link onto the logo shows it at once.
    // Tab starts from the skip link (just before the header), as when the keyboard user arrives from the top.
    await scrollTo(1000);
    await evaluate(`document.querySelector('.skip-link').focus({preventScroll:true}),1`); await delay(300);
    check(gone(await state()), `${width}: hidden before Tab (focus on the skip link, outside the header)`);
    await key('Tab', 'Tab', 9); await delay(400);
    const tabbed = await evaluate(`document.querySelector('.storefront-header').contains(document.activeElement)`);
    const afterTab = await state();
    check(tabbed && shown(afterTab), `${width}: Tab into the hidden header: focus on its first link and the header is shown (top ${afterTab.top})`);
    await scrollTo(far);
    check(shown(await state()), `${width}: keyboard focus inside the header: scrolling down does not hide it`);
    await reset();
    // Typing in the search box (focused by mouse) keeps it too.
    if (!narrow) {
      await evaluate(`document.querySelector('#navbar-search-q').focus({preventScroll:true}),1`);
      await scrollTo(1000);
      check(shown(await state()), `${width}: search box being typed in: scrolling down does not hide the header`);
      await reset();
    }

    // Skip link: the content starts below the header after "Bỏ qua điều hướng, tới nội dung".
    await scrollTo(far); await scrollSteps(-20, 1);
    await evaluate(`document.querySelector('.skip-link').focus(),1`); await key('Enter', 'Enter', 13); await delay(100);
    // The jump is a smooth scroll (Bootstrap sets scroll-behavior:smooth): measure only once the page has stopped
    // moving (same scrollY over 3 frames, at most 3 s); a fixed wait could catch it 2–3px short on a slow machine.
    await evaluate(`new Promise(r=>{let last=-1,same=0;const end=performance.now()+3000;const tick=()=>{const y=scrollY;same=y===last?same+1:0;last=y;
      if(same>=3||performance.now()>end)r(true);else requestAnimationFrame(tick);};requestAnimationFrame(tick);})`); await delay(100);
    const skip = await evaluate(`(()=>{const h=document.querySelector('.storefront-header').getBoundingClientRect(),m=document.querySelector('#main-content').getBoundingClientRect();return {main:Math.round(m.top),header:Math.round(h.bottom),hash:location.hash};})()`);
    check(skip.hash === '#main-content' && skip.main >= skip.header - 1, `${width}: skip link: the content starts below the header (content ${skip.main}px, header bottom ${skip.header}px)`);
    await reset();

    // Chat box: clickable and above the header.
    await scrollTo(far); await scrollSteps(-20, 1);
    const chat = await evaluate(`(()=>{const l=document.querySelector('.chat-launcher'),r=l.getBoundingClientRect(),e=document.elementFromPoint(r.left+r.width/2,r.top+r.height/2);return {x:r.left+r.width/2,y:r.top+r.height/2,hit:l.contains(e)};})()`);
    for (const type of ['mouseMoved', 'mousePressed', 'mouseReleased']) await send('Input.dispatchMouseEvent', {type, x: chat.x, y: chat.y, button: 'left', clickCount: 1});
    await delay(600);
    const panel = await evaluate(`(()=>{const p=document.querySelector('.chat-panel');if(!p||p.hidden)return null;const r=p.getBoundingClientRect(),h=document.querySelector('.storefront-header').getBoundingClientRect();
      const top=Math.max(r.top+4,h.top+4),e=document.elementFromPoint(r.left+r.width/2,top);return {over:p.contains(e),overlaps:r.top<h.bottom};})()`);
    check(chat.hit && panel && panel.over, `${width}: the chat button is clickable; its panel is above the header${panel?.overlaps ? ' where they overlap' : ''}`);
    await evaluate(`(()=>{const c=document.querySelector('.chat-panel [data-chat-close], .chat-panel .btn-close');c?c.click():document.querySelector('.chat-launcher').click();return 1;})()`);
    await delay(300); await reset();

    // Reduced motion: shown/hidden at once.
    await send('Emulation.setEmulatedMedia', {features: [{name: 'prefers-reduced-motion', value: 'reduce'}]});
    await go('pages/products.php', 2);
    const reduced = await evaluate(`getComputedStyle(document.querySelector('.storefront-header')).transitionDuration`);
    await evaluate(`scrollTo({top:1000,behavior:'instant'}),1`); await delay(120);
    check(reduced === '0s' && gone(await state()), `${width}: prefers-reduced-motion: transition-duration ${reduced}, hidden at once`);
    await send('Emulation.setEmulatedMedia', {features: [{name: 'prefers-reduced-motion', value: 'no-preference'}]});
  }

  // Admin: no sticky storefront header, no scroll script.
  await send('Emulation.setDeviceMetricsOverride', {width: 1440, height: 900, deviceScaleFactor: 1, mobile: false});
  await go('admin/index.php', 1);
  const admin = await evaluate(`(()=>{scrollTo({top:600,behavior:'instant'});return {header:!!document.querySelector('.storefront-header'),script:!!document.querySelector('script[src*="navbar-scroll"]'),
    hidden:document.querySelectorAll('.is-hidden').length,pad:getComputedStyle(document.documentElement).scrollPaddingTop};})()`);
  check(!admin.header && !admin.script && admin.hidden === 0 && admin.pad === 'auto', 'Admin: no storefront header, no navbar-scroll.js, no scroll-padding: unchanged');
  check(problems.length === 0, 'No console error or exception: ' + JSON.stringify(problems));
  console.log(`Completed ${count} header scroll browser checks`);
} finally {
  try { ws?.close(); } catch {}
  edge.kill();
  await delay(300);
  await rm(profile, {recursive: true, force: true}).catch(() => {});
}
