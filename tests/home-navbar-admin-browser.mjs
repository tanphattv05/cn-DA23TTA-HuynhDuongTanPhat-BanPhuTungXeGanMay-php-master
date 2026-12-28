// Phase 38 browser checks (Edge headless): "Trang chủ" scrolls the home page back to the top without a reload,
// the text navbar (phase 38.2) at 1440/1200 (one row) and 390 (stacked), the account menu, and the
// Admin buttons (contrast, size, spacing) in AdminLTE's dark and light colour modes.
// Run by: php tests/home-navbar-admin.php --isolated --browser (sets MOTOPARTS_UI_BASE_URL). Optional
// MOTOPARTS_P38_SHOTS=<dir> saves the report screenshots; the Admin "before" shots put the old button classes
// back in the page (in the browser only) and switch off admin-buttons.css.
import {spawn} from 'node:child_process';
import {mkdtemp, readFile, writeFile, rm, mkdir} from 'node:fs/promises';
import {tmpdir} from 'node:os';
import {join} from 'node:path';
const base = process.env.MOTOPARTS_UI_BASE_URL; if (!base || !base.startsWith('http://127.0.0.1:')) throw Error('Use isolated PHP test runner');
const customerName = process.env.MOTOPARTS_P38_NAME || '';
const shots = process.env.MOTOPARTS_P38_SHOTS || '';
if (shots) await mkdir(shots, {recursive: true});
const profile = await mkdtemp(join(tmpdir(), 'motoparts-p38-'));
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
  let id = 0; const pending = new Map(); const problems = []; let documents = 0;
  ws.onmessage = event => { const m = JSON.parse(event.data);
    if (m.method === 'Runtime.exceptionThrown') problems.push('exception ' + (m.params.exceptionDetails.exception?.description || m.params.exceptionDetails.text));
    if (m.method === 'Runtime.consoleAPICalled' && m.params.type === 'error') problems.push('console.error ' + m.params.args.map(a => a.value).join(' '));
    if (m.method === 'Network.requestWillBeSent' && m.params.type === 'Document') documents++;
    if (pending.has(m.id)) { const p = pending.get(m.id); pending.delete(m.id); m.error ? p.reject(Error(m.error.message)) : p.resolve(m.result); } };
  const send = (method, params = {}) => new Promise((resolve, reject) => { const key = ++id; pending.set(key, {resolve, reject}); ws.send(JSON.stringify({id: key, method, params})); });
  const evaluate = async expression => { const r = await send('Runtime.evaluate', {expression, returnByValue: true, awaitPromise: true}); if (r.exceptionDetails) throw Error(r.exceptionDetails.text + ': ' + expression); return r.result.value; };
  await send('Page.enable'); await send('Runtime.enable'); await send('Network.enable');
  const size = (width, height = 1000) => send('Emulation.setDeviceMetricsOverride', {width, height, deviceScaleFactor: 1, mobile: false});
  const media = features => send('Emulation.setEmulatedMedia', {features});
  const wait = async (condition, label) => { for (let n = 0; n < 300; n++) { if (await evaluate(condition)) return; await delay(100); } throw Error('Timeout: ' + label); };
  const go = async (path, user) => {
    await send('Page.navigate', {url: base + 'p38-session.php?id=' + user}); await wait("document.body && document.body.textContent.trim()==='ok'", 'session');
    await send('Page.navigate', {url: base + path});
    await wait(`location.href===${JSON.stringify(base + path)} && document.readyState==='complete' && !!window.bootstrap`, path);
    await evaluate('document.fonts.ready.then(()=>true)');
  };
  const shot = async (name, full = false) => {
    if (!shots) return;
    const metrics = await send('Page.getLayoutMetrics');
    const clip = full ? {x: 0, y: 0, width: metrics.cssLayoutViewport.clientWidth, height: Math.min(metrics.cssContentSize.height, 4000), scale: 1} : undefined;
    const r = await send('Page.captureScreenshot', clip ? {format: 'png', captureBeyondViewport: true, clip} : {format: 'png'});
    await writeFile(join(shots, name + '.png'), Buffer.from(r.data, 'base64'));
  };
  const tab = async () => { await send('Input.dispatchKeyEvent', {type: 'keyDown', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9}); await send('Input.dispatchKeyEvent', {type: 'keyUp', key: 'Tab', code: 'Tab', windowsVirtualKeyCode: 9}); };
  const colour = String.raw`const rgba=c=>{const m=c.match(/[\d.]+/g)||[0,0,0,0];return [+m[0],+m[1],+m[2],m.length>3?+m[3]:1];};
    const lum=c=>{const a=rgba(c).slice(0,3).map(v=>v/255).map(v=>v<=.04045?v/12.92:((v+.055)/1.055)**2.4);return a[0]*.2126+a[1]*.7152+a[2]*.0722;};
    const ratio=(a,b)=>{const x=lum(a),y=lum(b);return (Math.max(x,y)+.05)/(Math.min(x,y)+.05);};
    const under=e=>{for(let p=e.parentElement;p;p=p.parentElement){const c=getComputedStyle(p).backgroundColor;if(rgba(c)[3]>0.5)return c;}return getComputedStyle(document.body).backgroundColor;};`;

  // ---- B. "Trang chủ" on the home page: smooth scroll to the top, no reload; elsewhere a normal link.
  await size(1440);
  await go('index.php', 0);
  check(await evaluate('document.querySelectorAll("#new-products .product-card").length===8 && document.documentElement.scrollHeight>2200'), 'Home: 8 product cards, page long enough to scroll');
  await shot('trang-chu-san-pham-moi', true);
  await evaluate('window.__p38=1; scrollTo({top:1800,behavior:"instant"}); true'); await delay(200);
  documents = 0;
  const startY = await evaluate('scrollY');
  await evaluate('document.querySelector("[data-nav-home]").click(); true');
  const during = []; for (let n = 0; n < 6; n++) { await delay(40); during.push(await evaluate('scrollY')); }
  await wait('scrollY===0', 'smooth scroll to top');
  check(startY >= 1000 && during.some(y => y > 0 && y < startY) && await evaluate('window.__p38===1 && location.pathname.endsWith("/scr/index.php")') && documents === 0,
    `Home "Trang chủ": smooth scroll ${startY} → ${during.join(' → ')} → 0, same page (no document request)`);
  await media([{name: 'prefers-reduced-motion', value: 'reduce'}]);
  await evaluate('scrollTo({top:1800,behavior:"instant"}); true'); await delay(150);
  await evaluate('document.querySelector("[data-nav-home]").click(); true'); await delay(30);
  check(await evaluate('scrollY===0 && window.__p38===1') && documents === 0, 'Home "Trang chủ" with reduced motion: at the top at once, no reload');
  await media([]);
  await go('pages/products.php', 0);
  await evaluate('scrollTo({top:600,behavior:"instant"}); true'); await delay(100);
  documents = 0;
  await evaluate('document.querySelector("[data-nav-home]").click(); true');
  await wait(`location.href===${JSON.stringify(base)} && document.readyState==='complete'`, 'home from products');
  check(documents === 1 && await evaluate('scrollY===0 && !!document.querySelector("#new-products") && document.querySelector("[data-nav-home]").getAttribute("aria-current")==="page"'), 'From products.php "Trang chủ" opens the home page at the top');

  // ---- C. Navbar (phase 38.2): text items again, one row at 1200/1440 for every account, never cut with "…".
  const navState = `(()=>{const items=[...document.querySelectorAll('#mainNavbar .navbar-nav > .nav-link, #mainNavbar .navbar-nav > div > .nav-link')];
    const r=e=>e.getBoundingClientRect();const c=r(document.querySelector('.navbar>.container')),f=r(document.querySelector('#navbar-search'));
    return {items:items.map(e=>{const b=r(e),st=getComputedStyle(e);return {label:e.textContent.replace(/\\s+/g,' ').trim().replace(/ \\d+$/,''),
      w:b.width,h:b.height,top:b.top,left:b.left,right:b.right,ellipsis:st.textOverflow==='ellipsis',cut:e.scrollWidth>e.clientWidth+1,wrap:st.whiteSpace};}),
      header:r(document.querySelector('header')).height,container:{left:c.left,right:c.right},search:{w:f.width,right:f.right,top:f.top},fits:document.documentElement.scrollWidth<=innerWidth,
      greeting:document.querySelectorAll('.nav-greeting, .navbar-text').length,
      current:[...document.querySelectorAll('header [aria-current="page"]')].map(e=>e.textContent.replace(/\\s+/g,' ').trim())};})()`;
  const roles = {guest: [0, ['Trang chủ', 'Sản phẩm', 'Giỏ hàng', 'Đăng nhập', 'Đăng ký']], customer: [2, ['Trang chủ', 'Sản phẩm', 'Giỏ hàng', 'Đơn hàng của tôi', 'Tài khoản']],
    admin: [1, ['Trang chủ', 'Sản phẩm', 'Giỏ hàng', 'Quản trị', 'Đơn hàng của tôi', 'Tài khoản']]};
  for (const width of [1440, 1200]) {
    await size(width);
    for (const [role, [user, labels]] of Object.entries(roles)) {
      await go('index.php', user);
      const s = await evaluate(navState);
      const row = s.items.every(i => Math.abs(i.top - s.items[0].top) < 2 && i.h < 50) && s.items.every((i, n) => n === 0 || i.left >= s.items[n - 1].right - 0.5);
      check(JSON.stringify(s.items.map(i => i.label)) === JSON.stringify(labels) && s.items.every(i => !i.ellipsis && !i.cut && i.wrap === 'nowrap')
        && row && Math.abs(s.search.top - s.items[0].top) < 20 && s.search.right <= s.items[0].left && s.items.at(-1).right <= s.container.right + 1 && s.fits && !s.greeting && s.header < 190
        && JSON.stringify(s.current) === '["Trang chủ"]',
        `Navbar ${role} ${width}: text items ${labels.join(' · ')} on one row with the search (${Math.round(s.search.w)}px), no "…", no overflow, "Trang chủ" current`);
      if (width === 1440 && role !== 'customer') await shot('navbar-' + role + '-1440');
      if (width === 1200 && role === 'admin') await shot('navbar-admin-1200');
      await evaluate('document.querySelector("#navbar-search-q").focus(); true'); await tab();
      const outlines = await evaluate(`[...document.querySelectorAll('#mainNavbar .navbar-nav > .nav-link, #mainNavbar .navbar-nav > div > .nav-link')].map(e=>{e.focus();return e.matches(':focus-visible') && getComputedStyle(e).outlineStyle!=='none' && parseFloat(getComputedStyle(e).outlineWidth)>=2;})`);
      check(outlines.length === labels.length && outlines.every(Boolean), `Navbar ${role} ${width}: keyboard focus shows an outline on every item`);
      await evaluate('document.activeElement.blur(); true');
      if (role === 'guest') continue;
      await evaluate('document.querySelector("#customer-account-toggle").click(); true'); await delay(300);
      const menu = await evaluate(`(()=>{const m=document.querySelector('#customer-account-menu'),g=m.querySelector('.account-greeting'),r=m.getBoundingClientRect(),c=getComputedStyle(g);
        const out=[...m.querySelectorAll('button.dropdown-item')].find(b=>b.textContent.trim()==='Đăng xuất');
        return {shown:m.classList.contains('show') && r.height>0,text:g.textContent.replace(/\\s+/g,' ').trim(),whole:g.scrollWidth<=g.clientWidth && c.textOverflow!=='ellipsis' && c.whiteSpace!=='nowrap',
          inside:r.left>=0 && r.right<=innerWidth,logout:!!out && out.getBoundingClientRect().height>0,entries:[...m.querySelectorAll('a.dropdown-item')].map(a=>a.textContent.trim())};})()`);
      const name = role === 'admin' ? 'Quản trị viên' : customerName;
      check(menu.shown && menu.text === 'Xin chào, ' + name && menu.whole && menu.inside && menu.logout
        && JSON.stringify(menu.entries) === JSON.stringify(role === 'customer' ? ['Hồ sơ', 'Sổ địa chỉ', 'Yêu thích'] : []),
        `Navbar ${role} ${width}: "Tài khoản ▾" opens inside the window, "Xin chào, <full name>" not cut, links ${menu.entries.join(' / ') || '(none)'}, "Đăng xuất"`);
      if (width === 1440 && role === 'customer') { await evaluate('document.activeElement.blur(); true'); await shot('navbar-tai-khoan-mo-1440'); }
    }
  }
  // Current page: exactly one item, grey tab with the red bar (phase 32.2 rule).
  await size(1440);
  for (const [path, user, label] of [['pages/products.php', 0, 'Sản phẩm'], ['pages/login.php', 0, 'Đăng nhập'], ['pages/register.php', 0, 'Đăng ký'], ['pages/cart.php', 2, 'Giỏ hàng 3'],
    ['pages/my-orders.php', 2, 'Đơn hàng của tôi'], ['pages/profile.php', 2, 'Tài khoản'], ['pages/addresses.php', 2, 'Tài khoản'], ['pages/favorites.php', 2, 'Tài khoản']]) {
    await go(path, user);
    const st = await evaluate(`(()=>{const c=[...document.querySelectorAll('header [aria-current="page"]')];const s=c[0]&&getComputedStyle(c[0]);
      return {labels:c.map(e=>e.textContent.replace(/\\s+/g,' ').trim()),bg:s&&s.backgroundColor,bar:s&&s.boxShadow};})()`);
    check(JSON.stringify(st.labels) === JSON.stringify([label]) && st.bg === 'rgb(52, 56, 63)' && /inset/.test(st.bar), `Navbar current page ${path}: only "${label}" (grey tab, red bar)`);
  }
  // Collapsed menu at 390: a vertical list as before, no sideways overflow; the account menu is a list inside.
  await size(390, 900);
  for (const [role, [user, labels]] of Object.entries(roles)) {
    await go('index.php', user);
    await evaluate('document.querySelector(".navbar-toggler").click(); true');
    await wait('document.querySelector("#mainNavbar").classList.contains("show") && !document.querySelector("#mainNavbar").classList.contains("collapsing")', 'menu open');
    const s = await evaluate(navState);
    check(JSON.stringify(s.items.map(i => i.label)) === JSON.stringify(labels) && s.items.every(i => i.right <= 390 && !i.cut) && s.items.every((i, n) => n === 0 || i.top >= s.items[n - 1].top + 30) && s.fits,
      `Navbar ${role} 390: text items stacked, no sideways overflow`);
    if (role !== 'guest') {
      await evaluate('document.querySelector("#customer-account-toggle").click(); true'); await delay(300);
      const list = await evaluate(`(()=>{const m=document.querySelector('#customer-account-menu'),r=m.getBoundingClientRect(),n=document.querySelector('#mainNavbar').getBoundingClientRect();
        return {shown:m.classList.contains('show'),position:getComputedStyle(m).position,inside:r.left>=n.left-1 && r.right<=n.right+1,greeting:m.querySelector('.account-greeting').getBoundingClientRect().height>0,fits:document.documentElement.scrollWidth<=innerWidth};})()`);
      check(list.shown && list.position === 'static' && list.inside && list.greeting && list.fits, `Navbar ${role} 390: account menu shown as a list inside the collapsed menu`);
      if (role === 'customer') await shot('navbar-mobile-390', true);
    }
  }

  // ---- D. Admin buttons: contrast, size, spacing in the dark and light colour modes.
  await size(1440);
  const adminPages = ['admin/index.php', 'admin/orders.php', 'admin/order-detail.php?id=1', 'admin/products.php', 'admin/product-form.php', 'admin/product-form.php?id=1',
    'admin/categories.php', 'admin/category-form.php', 'admin/customers.php', 'admin/customer-detail.php?id=2', 'admin/messages.php?id=1', 'admin/vehicles.php', 'admin/vehicles.php?type=models'];
  const buttonState = `(()=>{${colour}
    const all=[...document.querySelectorAll('.app-header .btn, main .btn')].filter(b=>!b.disabled && !b.classList.contains('disabled') && b.getClientRects().length && getComputedStyle(b).visibility!=='hidden');
    const list=all.map(b=>{const c=getComputedStyle(b),r=b.getBoundingClientRect(),bg=rgba(c.backgroundColor)[3]>0.5?c.backgroundColor:under(b),solid=rgba(c.backgroundColor)[3]>0.5;
      return {text:(b.textContent.trim()||b.getAttribute('aria-label')),cls:b.className,solid,text_ratio:ratio(c.color,bg),border_ratio:solid?99:ratio(c.borderTopColor,under(b)),border:parseFloat(c.borderTopWidth),
        h:r.height,size:parseFloat(c.fontSize),sm:b.classList.contains('btn-sm'),top:r.top,left:r.left,right:r.right,parent:b.parentElement,opacity:+c.opacity};});
    const gaps=[];list.forEach((a,i)=>list.forEach((b,j)=>{if(i<j && Math.abs(a.top-b.top)<3 && (a.parent===b.parent || a.parent.parentElement===b.parent.parentElement) && !a.parent.classList.contains('input-group') && !b.parent.classList.contains('input-group')){const g=b.left>=a.right?b.left-a.right:a.left-b.right;if(g>=0&&g<40)gaps.push(Math.round(g));}}));
    return {theme:document.documentElement.getAttribute('data-bs-theme'),buttons:list.map(({parent,...b})=>b),gaps};})()`;
  for (const scheme of ['dark', 'light']) {
    await media([{name: 'prefers-color-scheme', value: scheme}]);
    for (const path of adminPages) {
      await go(path, 1);
      await delay(150);
      const s = await evaluate(buttonState);
      const weak = s.buttons.filter(b => b.text_ratio < 4.5 || b.border_ratio < 4.5 || b.border < 1 || b.h < (b.sm ? 36 : 40) - 0.5 || b.size < 14 || b.opacity < 1);
      check(s.theme === scheme && s.buttons.length > 0 && !weak.length && s.gaps.every(g => g >= 8),
        `Admin ${scheme} ${path}: ${s.buttons.length} buttons, text and border ≥ 4.5:1, ≥36/40px, ≥14px, ≥8px apart` + (weak.length ? ' — weak: ' + JSON.stringify(weak) : '') + (s.gaps.some(g => g < 8) ? ' gaps ' + s.gaps : ''));
      if (path === 'admin/orders.php') {
        const o = await evaluate(`(()=>{const save=[...document.querySelectorAll('form[action="update-order.php"] button')][0],sel=save.parentElement.querySelector('select'),
          f=[...document.querySelectorAll('main form .btn')],filter=f.find(b=>b.textContent.trim()==='Lọc'),clear=f.find(b=>b.textContent.trim()==='Xóa bộ lọc'),
          detail=[...document.querySelectorAll('main a.btn')].find(b=>b.textContent.trim()==='Xem chi tiết'),done=[...document.querySelectorAll('main td span')].find(s=>s.textContent.trim()==='Đã kết thúc'),c=e=>getComputedStyle(e);
          return {save:c(save).backgroundColor,saveColor:c(save).color,same:Math.abs(save.getBoundingClientRect().height-sel.getBoundingClientRect().height)<1,filter:c(filter).backgroundColor,
            clear:[c(clear).backgroundColor,c(clear).borderTopWidth].join(';'),detail:[c(detail).backgroundColor,c(detail).borderTopWidth].join(';'),done:!!done && !done.classList.contains('btn') && !done.closest('.btn')};})()`);
        check(o.save === 'rgb(198, 32, 50)' && o.saveColor === 'rgb(255, 255, 255)' && o.same && o.filter === 'rgb(198, 32, 50)' && o.clear === 'rgba(0, 0, 0, 0);1px' && o.detail === 'rgba(0, 0, 0, 0);1px' && o.done,
          `Admin ${scheme} orders: "Lưu" solid red as tall as "Chọn trạng thái", "Lọc" solid, "Xóa bộ lọc" and "Xem chi tiết" outlined, "Đã kết thúc" text: ${JSON.stringify(o)}`);
        // Phase 44.5: "Lọc" and "Xóa bộ lọc" sit level with the filter boxes, not pushed down by the search hint.
        const a = await evaluate(`(()=>{const t=s=>Math.round(document.querySelector(s).getBoundingClientRect().top),f=[...document.querySelectorAll('form[action="orders.php"] .btn')];
          return {q:t('#q'),status:t('#filter-status'),filter:Math.round(f[0].getBoundingClientRect().top),clear:Math.round(f[1].getBoundingClientRect().top),hint:Math.round(document.querySelector('#search-help').getBoundingClientRect().top)};})()`);
        check(Math.abs(a.filter - a.q) <= 1 && a.clear === a.filter && a.status === a.q && a.filter < a.hint,
          `Admin ${scheme} orders 1440: "Lọc" and "Xóa bộ lọc" level with the filter boxes (top ${a.filter} vs ${a.q}), above the search hint: ${JSON.stringify(a)}`);
      }
      if (scheme === 'dark' && (path === 'admin/orders.php' || path === 'admin/product-form.php?id=1')) {
        const name = path === 'admin/orders.php' ? 'quan-tri-don-hang' : 'quan-tri-form-san-pham';
        await shot(name + '-sau', path !== 'admin/orders.php');
        // "Before": the classes used until phase 37, in this page only; admin-buttons.css switched off.
        await evaluate(`(()=>{document.querySelector('link[href*="admin-buttons.css"]').disabled=true;
          const back={'Lọc':'btn btn-dark','Lưu':'btn btn-dark','Lưu sản phẩm':'btn btn-primary','Xóa bộ lọc':'btn btn-outline-secondary','Quay lại':'btn btn-outline-secondary','Chọn tệp':'btn btn-outline-secondary file-picker-button','Xem chi tiết':'btn btn-sm btn-outline-primary mt-1'};
          document.querySelectorAll('main .btn').forEach(b=>{const k=b.textContent.trim();if(back[k])b.className=back[k];else if(b.matches('[data-date-button]'))b.className='btn btn-outline-secondary';});
          const site=document.querySelector('.app-header a.btn');if(site)site.className='nav-link';
          document.querySelectorAll('.admin-actions').forEach(d=>d.replaceWith(...d.childNodes));return true;})()`);
        await delay(100);
        // The same measurement finds the weak buttons of the old look (it is not always true).
        const old = await evaluate(buttonState.replace("main .btn')]", "main .btn')].filter(b=>!b.closest('.input-group'))"));
        const oldWeak = old.buttons.filter(b => b.text_ratio < 4.5 || b.border_ratio < 4.5 || b.h < (b.sm ? 36 : 40) - 0.5);
        check(oldWeak.length > 0, `Admin dark ${path} before phase 38 (old classes, measured the same way): ${oldWeak.length} weak buttons: ${oldWeak.map(b => b.text).join(', ')}`);
        await shot(name + '-truoc', path !== 'admin/orders.php');
      }
    }
  }
  // The Admin signs in on the shared storefront login page: its button is solid red with white text.
  await media([{name: 'prefers-color-scheme', value: 'dark'}]);
  await go('pages/login.php', 0);
  const login = await evaluate(`(()=>{${colour}const b=document.querySelector('main form button[type=submit]'),c=getComputedStyle(b),r=b.getBoundingClientRect();
    return {text:b.textContent.trim(),ratio:ratio(c.color,c.backgroundColor),solid:rgba(c.backgroundColor)[3]===1,h:r.height,size:parseFloat(c.fontSize)};})()`);
  check(login.text === 'Đăng nhập' && login.solid && login.ratio >= 4.5 && login.h >= 40 && login.size >= 14, `Login page (also for the Admin): "Đăng nhập" solid, ${login.ratio.toFixed(2)}:1, ${Math.round(login.h)}px`);
  await media([]);
  check(problems.length === 0, 'No console error or exception: ' + JSON.stringify(problems));
  console.log(`Completed ${count} home, navbar and Admin button browser checks`);
} finally {
  try { ws?.close(); } catch {}
  edge.kill();
  await delay(300);
  await rm(profile, {recursive: true, force: true}).catch(() => {});
}
