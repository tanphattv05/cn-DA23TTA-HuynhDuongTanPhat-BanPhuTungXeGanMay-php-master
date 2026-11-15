// Optional read-only visual smoke test (catalog vehicle filter via the "Sản phẩm" menu). Node 22+ and installed Edge; no npm packages.
import {spawn} from 'node:child_process';
import {mkdtemp,readFile,writeFile} from 'node:fs/promises';
import {tmpdir} from 'node:os';
import {join} from 'node:path';
const base=process.env.MOTOPARTS_UI_BASE_URL; if (!base || !base.startsWith('http://127.0.0.1:')) throw Error('Use isolated PHP test runner');
const profile=await mkdtemp(join(tmpdir(),'motoparts-ui-browser-'));
const edge=spawn('C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',[
  '--headless=new','--remote-debugging-port=0','--remote-debugging-address=127.0.0.1',
  '--no-first-run',`--user-data-dir=${profile}`,'about:blank'
],{stdio:'ignore',windowsHide:true});
const delay=ms=>new Promise(resolve=>setTimeout(resolve,ms));
let ws; let count=0;
const diagnose=process.argv.includes('--diagnose');
const check=(ok,label)=>{if(!ok){if(diagnose){console.log('DIAGNOSTIC FAIL: '+label);return;}throw Error(label);}count++;console.log('PASS: '+label);};
try {
  let port;
  for(let i=0;i<100;i++){try{port=(await readFile(join(profile,'DevToolsActivePort'),'utf8')).split('\n')[0];break;}catch{await delay(100);}}
  if(!port)throw Error('Edge debugging port unavailable');
  const target=await (await fetch(`http://127.0.0.1:${port}/json/new?about:blank`,{method:'PUT'})).json();
  ws=new WebSocket(target.webSocketDebuggerUrl);
  await new Promise((resolve,reject)=>{ws.onopen=resolve;ws.onerror=reject;});
  let id=0; const pending=new Map();
  ws.onmessage=event=>{const message=JSON.parse(event.data);if(pending.has(message.id)){const p=pending.get(message.id);pending.delete(message.id);clearTimeout(p.timer);message.error?p.reject(Error(message.error.message)):p.resolve(message.result);}};
  const send=(method,params={})=>new Promise((resolve,reject)=>{const key=++id;const timer=setTimeout(()=>{pending.delete(key);reject(Error('CDP timeout '+method));},15000);pending.set(key,{resolve,reject,timer});ws.send(JSON.stringify({id:key,method,params}));});
  const evaluate=async expression=>{const r=await send('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true});if(r.exceptionDetails)throw Error(r.exceptionDetails.text+': '+expression);return r.result.value;};
  await send('Page.enable');
  await send('Emulation.setFocusEmulationEnabled',{enabled:true});
  const waitFor=async expression=>{for(let i=0;i<100;i++){if(await evaluate(expression))return;await delay(100);}throw Error('Timeout: '+expression);};
  const keyCodes={Escape:27,Enter:13,ArrowRight:39,ArrowLeft:37,ArrowDown:40,ArrowUp:38};
  const press=async key=>{const extra=key==='Enter'?{text:'\r'}:{};await send('Input.dispatchKeyEvent',{type:'keyDown',key,code:key,windowsVirtualKeyCode:keyCodes[key],...extra});await send('Input.dispatchKeyEvent',{type:'keyUp',key,code:key,windowsVirtualKeyCode:keyCodes[key]});};
  // Each open nested level stays inside the viewport and, on desktop, beside (not over) its parent level.
  const panelsFit=desktop=>`(()=>{const open=[...document.querySelectorAll("#navbar-products-menu .navbar-submenu-menu.show")];return open.length>0 && document.documentElement.scrollWidth<=innerWidth && open.every(p=>{const r=p.getBoundingClientRect(),q=p.parentElement.closest(".navbar-submenu-menu, .navbar-products-menu").getBoundingClientRect();return r.left>=0 && r.right<=innerWidth+0.5 && r.width>0 && (${desktop} ? (r.left>=q.right-1 || r.right<=q.left+1) : (r.left>=q.left-0.5 && r.right<=q.right+0.5 && r.top>=p.previousElementSibling.getBoundingClientRect().bottom-1));});})()`;
  const openMenu=async desktop=>{
    await waitFor('document.readyState==="complete" && !!window.bootstrap');
    if (!desktop) {
      await evaluate('document.querySelector("button[data-bs-target=\\"#mainNavbar\\"]").click()');
      await waitFor('document.querySelector("#mainNavbar").classList.contains("show") && !document.querySelector("#mainNavbar").classList.contains("collapsing")');
    }
    await evaluate('document.querySelector("#navbar-products-toggle").click()');
    await waitFor('document.querySelector("#navbar-products-menu").classList.contains("show")');
  };
  for(const width of [390,768,1440]) {
    const desktop=width>=1400;
    await send('Emulation.setDeviceMetricsOverride',{width,height:960,deviceScaleFactor:1,mobile:false});
    await send('Page.navigate',{url:base+'pages/products.php'});
    await waitFor('document.readyState==="complete" && !!document.querySelector("#catalog-results")');
    // Phase 26.1: no "Tìm phụ tùng theo xe" box on the catalog.
    check(await evaluate('!document.querySelector("#vehicle-selector, #vehicle-form, #vehicle-brand, #vehicle-model, #vehicle-category") && !document.body.textContent.includes("Tìm phụ tùng theo xe") && ![...document.scripts].some(s=>s.src.includes("vehicle-selector.js")) && !document.querySelector("#vehicle-active") && document.documentElement.scrollWidth<=innerWidth'),`Catalog without vehicle selector box ${width}`);
    // "Sản phẩm" menu (collapsed navbar below 1400px): levels, keyboard, hover.
    await openMenu(desktop);
    check(await evaluate(`(()=>{const m=document.querySelector("#navbar-products-menu"),r=m.getBoundingClientRect(),s=getComputedStyle(m);return (${desktop} ? s.overflowY==="visible" : s.overflowY==="auto" && parseFloat(s.maxHeight)>0) && r.left>=0 && r.right<=innerWidth+0.5 && document.documentElement.scrollWidth<=innerWidth && document.querySelector("#navbar-products-toggle").getAttribute("aria-expanded")==="true" && [...m.querySelectorAll(":scope > li > .dropdown-item")].map(e=>e.textContent.trim()).join("|")==="Tất cả sản phẩm|Theo hãng xe|Theo loại phụ tùng" && !m.querySelector(".navbar-submenu-menu.show");})()`),`Products menu opens with three entries, no horizontal overflow ${width}`);
    // Keyboard: → / Enter open a level and focus its first item, ↓ skips dividers, Esc/← close one level.
    await evaluate('(()=>{document.querySelector("#navbar-sub-vehicles-toggle").focus();return true;})()');
    await press('ArrowRight');
    await waitFor('document.querySelector("#navbar-sub-vehicles").classList.contains("show")');
    check(await evaluate('document.activeElement===document.querySelector("#navbar-sub-brand-4-toggle") && document.querySelector("#navbar-sub-categories-toggle").getAttribute("aria-expanded")==="false"'),`→ opens "Theo hãng xe", focuses first brand ${width}`);
    await press('ArrowDown'); await press('Enter');
    await waitFor('document.querySelector("#navbar-sub-brand-1").classList.contains("show")');
    check(await evaluate('document.activeElement.textContent.trim().startsWith("Tất cả phụ tùng Brand A")'),`Enter opens brand level and focuses "Tất cả phụ tùng" ${width}`);
    await press('ArrowDown'); await press('ArrowRight');
    await waitFor('document.querySelector("#navbar-sub-model-1").classList.contains("show")');
    check(await evaluate('document.activeElement.textContent.trim().startsWith("Tất cả phụ tùng Model A") && ["navbar-sub-vehicles-toggle","navbar-sub-brand-1-toggle","navbar-sub-model-1-toggle"].every(id=>document.getElementById(id).getAttribute("aria-expanded")==="true")'),`Arrow keys reach Hãng → Dòng → loại phụ tùng ${width}`);
    check(await evaluate(panelsFit(desktop)),`Open levels Hãng → Dòng → loại phụ tùng fit ${desktop?'side by side':'below each other'} ${width}`);
    check(await evaluate('[...document.querySelectorAll("#navbar-sub-model-1 a")].map(a=>a.textContent.replace(/\\s+/g," ").trim()).join("|")==="Tất cả phụ tùng Model A (14)|Other (7)|Test category (7)"'),`Model level lists categories with counts ${width}`);
    await press('Escape');
    await waitFor('!document.querySelector("#navbar-sub-model-1").classList.contains("show")');
    check(await evaluate('document.activeElement===document.querySelector("#navbar-sub-model-1-toggle") && document.querySelector("#navbar-products-menu").classList.contains("show") && document.querySelector("#navbar-sub-brand-1").classList.contains("show")'),`Esc closes only the current level, focus returns to its item ${width}`);
    await press('ArrowLeft');
    await waitFor('!document.querySelector("#navbar-sub-brand-1").classList.contains("show")');
    check(await evaluate('document.activeElement===document.querySelector("#navbar-sub-brand-1-toggle") && document.querySelector("#navbar-sub-brand-1-toggle").getAttribute("aria-expanded")==="false"'),`← closes the level and returns to the brand ${width}`);
    await press('Escape'); await waitFor('!document.querySelector("#navbar-sub-vehicles").classList.contains("show")');
    await press('Escape');
    await waitFor('!document.querySelector("#navbar-products-menu").classList.contains("show")');
    check(await evaluate('document.activeElement===document.querySelector("#navbar-products-toggle") && document.querySelector("#navbar-products-toggle").getAttribute("aria-expanded")==="false" && !document.querySelector("#navbar-products-menu .navbar-submenu-menu.show")'),`Esc on the first level closes the menu and returns focus ${width}`);
    await press('Enter');
    await waitFor('document.querySelector("#navbar-products-menu").classList.contains("show")');
    check(await evaluate('location.pathname.endsWith("/pages/products.php") && !location.search'),`Enter opens dropdown without leaving page ${width}`);
    if (desktop) {
      const box=await evaluate('(()=>{const r=document.querySelector("#navbar-sub-vehicles-toggle").getBoundingClientRect();return {x:r.left+r.width/2,y:r.top+r.height/2};})()');
      await send('Input.dispatchMouseEvent',{type:'mouseMoved',x:box.x,y:box.y});
      await waitFor('document.querySelector("#navbar-sub-vehicles").classList.contains("show")');
      check(await evaluate(panelsFit(true)),`Hover opens "Theo hãng xe" beside the menu ${width}`);
    }
    // Filtering through the menu: Theo hãng xe → Brand A → Model A → Other (7) opens the filtered catalog.
    for (const id of ['navbar-sub-vehicles','navbar-sub-brand-1','navbar-sub-model-1']) {
      await evaluate(`(()=>{const t=document.getElementById("${id}-toggle");if(t.getAttribute("aria-expanded")!=="true")t.click();return true;})()`);
      await waitFor(`document.getElementById("${id}").classList.contains("show")`);
    }
    await evaluate('[...document.querySelectorAll("#navbar-sub-model-1 a")].find(a=>a.textContent.trim().startsWith("Other")).click()');
    await waitFor('new URL(location.href).searchParams.get("category")==="2" && document.readyState==="complete" && !!document.querySelector("#catalog-results")');
    check(await evaluate('(()=>{const q=new URL(location.href).searchParams;return q.get("vehicle_brand")==="1" && q.get("vehicle_model")==="1" && q.get("category")==="2" && !q.has("vehicle_year");})()'),`Menu link opens brand + model + category URL ${width}`);
    check(await evaluate('document.querySelector("#catalog-results").dataset.total==="7" && document.querySelector("#vehicle-active strong")?.textContent.trim()==="Brand A / Model A" && document.querySelector("#category-all-vehicle")?.textContent.includes("(14)") && !document.querySelector("#vehicle-selector")'),`Filtered catalog shows results and "Đang lọc theo xe" bar ${width}`);
    // "Theo loại phụ tùng" with the vehicle: counts, spacing, dimmed empty categories, scroll.
    await openMenu(desktop);
    await evaluate('document.querySelector("#navbar-sub-categories-toggle").click()');
    await waitFor('document.querySelector("#navbar-sub-categories").classList.contains("show")');
    check(await evaluate(panelsFit(desktop)) && await evaluate(`(()=>{const p=document.querySelector("#navbar-sub-categories"),s=getComputedStyle(p);return document.querySelector("#navbar-sub-categories-toggle").getAttribute("aria-expanded")==="true" && (${desktop} ? s.overflowY==="auto" && parseFloat(s.maxHeight)>0 : true);})()`),`"Theo loại phụ tùng" opens ${desktop?'beside':'below'}, fits, scrollable ${width}`);
    check(await evaluate('(()=>{const items=[...document.querySelectorAll("#navbar-sub-categories .dropdown-item")].filter(e=>e.querySelector(".navbar-category-count"));return items.length===5 && items.every(e=>{const t=e.firstChild,n=t.textContent.trimEnd().length,range=document.createRange();range.setStart(t,0);range.setEnd(t,n);const a=range.getBoundingClientRect(),b=e.querySelector(".navbar-category-count").getBoundingClientRect();return b.left-a.right>=2 || b.top>a.top+2;});})()'),`Visible space between category name and count ${width}`);
    check(await evaluate('[...document.querySelectorAll("#navbar-products-menu .navbar-category-empty")].every(e=>e.tagName==="SPAN" && e.getAttribute("aria-disabled")==="true" && getComputedStyle(e).pointerEvents==="none" && e.tabIndex<0)'),`Empty categories dimmed and not interactive ${width}`);
    await evaluate('(()=>{document.querySelector("#navbar-products-toggle").focus();return true;})()');
    await press('Escape');
    await waitFor('!document.querySelector("#navbar-products-menu").classList.contains("show")');
    // "Bỏ lọc xe": back to the category without the vehicle.
    await evaluate('document.querySelector("#vehicle-filter-clear").click()');
    await waitFor('!new URL(location.href).searchParams.has("vehicle_brand") && document.readyState==="complete" && !!document.querySelector("#catalog-results")');
    check(await evaluate('(()=>{const q=new URL(location.href).searchParams;return q.get("category")==="2" && !q.has("vehicle_model") && !document.querySelector("#vehicle-active") && document.querySelector("#catalog-results").dataset.total==="8" && document.documentElement.scrollWidth<=innerWidth;})()'),`"Bỏ lọc xe" removes the vehicle, keeps the category ${width}`);
  }
  console.log(`Completed ${count} focused browser checks.`);
} finally {
  if(ws?.readyState===WebSocket.OPEN) {ws.send(JSON.stringify({id:999999,method:'Browser.close'}));ws.close();}
  edge.kill();
}