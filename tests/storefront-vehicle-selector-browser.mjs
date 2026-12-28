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
  const keyCodes={Escape:27,Enter:13,Tab:9,ArrowRight:39,ArrowLeft:37,ArrowDown:40,ArrowUp:38};
  const press=async key=>{const extra=key==='Enter'?{text:'\r'}:{};await send('Input.dispatchKeyEvent',{type:'keyDown',key,code:key,windowsVirtualKeyCode:keyCodes[key],...extra});await send('Input.dispatchKeyEvent',{type:'keyUp',key,code:key,windowsVirtualKeyCode:keyCodes[key]});await delay(60);};
  // Console errors, uncaught exceptions, failed responses and any request leaving the test server (CDN).
  const problems=[];const httpErrors=[];const menuAssets=new Set();const origin=new URL(base).origin;
  const onMessage=ws.onmessage;
  ws.onmessage=event=>{const m=JSON.parse(event.data);
    if(m.method==='Runtime.exceptionThrown')problems.push('exception '+(m.params.exceptionDetails.exception?.description||m.params.exceptionDetails.text));
    if(m.method==='Runtime.consoleAPICalled'&&m.params.type==='error')problems.push('console.error '+m.params.args.map(a=>a.value).join(' '));
    if(m.method==='Network.responseReceived'){const u=m.params.response.url;if(m.params.response.status>=400)httpErrors.push(m.params.response.status+' '+u.replace(origin,''));else if(/\/assets\/(css\/style\.css|js\/navbar-menu\.js|vendor\/bootstrap-5\.3\.3\/(css|js)\/|vendor\/bootstrap-icons-1\.11\.3\/font\/bootstrap-icons\.min\.css)/.test(u))menuAssets.add(u.replace(/\?.*$/,'').replace(/^.*\/assets\//,''));}
    if(m.method==='Network.requestWillBeSent'&&!m.params.request.url.startsWith(origin)&&!/^(data|about|blob):/.test(m.params.request.url))problems.push('external '+m.params.request.url);
    onMessage(event);};
  await send('Runtime.enable');await send('Network.enable');
  // Phase 32 menu: brand tabs over a grid of models (4 columns >= 1200px since phase 38, 2 on phones); part type chips on the catalog.
  const M='document.querySelector("#navbar-products-menu")';
  const shown=selector=>`[...document.querySelectorAll(${JSON.stringify(selector)})].filter(e=>e.checkVisibility({visibilityProperty:true}))`;
  const texts=selector=>`${shown(selector)}.map(e=>e.textContent.replace(/\\s+/g," ").trim()).join("|")`;
  const tab=`document.querySelector('#navbar-products-menu [role="tab"][aria-selected="true"]').textContent.trim()`;
  const models=texts('#navbar-products-menu [role="tabpanel"] .pm-model');
  const fits=`(()=>{const m=${M},r=m.getBoundingClientRect();return r.left>=0 && r.right<=innerWidth+0.5 && document.documentElement.scrollWidth<=innerWidth && ${shown('#navbar-products-menu .pm-model, #navbar-products-menu .pm-all-link')}.every(e=>{const b=e.getBoundingClientRect();return b.left>=r.left-0.5 && b.right<=r.right+0.5;});})()`;
  const focused=label=>`document.activeElement.closest("#navbar-products-menu")!==null && document.activeElement.textContent.replace(/\\s+/g," ").trim()===${JSON.stringify(label)}`;
  const chips=texts('#category-chips .category-chip');
  // Phase 32.1: the heading names the filtered vehicle; no "Đang lọc theo xe" bar.
  const heading=`[document.querySelector("h1").textContent.trim(),document.title,!document.querySelector("#vehicle-active") && !document.body.textContent.includes("Đang lọc theo xe")].join("|")`;
  const currentChip=texts('#category-chips .category-chip[aria-current="true"]');
  // One row of chips that scrolls sideways instead of wrapping; the page itself never scrolls sideways.
  const chipRow=`(()=>{const c=${shown('#category-chips .category-chip')};return c.length>1 && c.every(e=>Math.abs(e.offsetTop-c[0].offsetTop)<1) && getComputedStyle(document.querySelector("#category-chips ul")).overflowX==="auto" && document.documentElement.scrollWidth<=innerWidth;})()`;
  const center=async selector=>evaluate(`(()=>{const r=document.querySelector(${JSON.stringify(selector)}).getBoundingClientRect();return {x:r.left+r.width/2,y:r.top+r.height/2};})()`);
  const hover=async selector=>{const p=await center(selector);await send('Input.dispatchMouseEvent',{type:'mouseMoved',x:p.x,y:p.y});await delay(200);};
  const openMenu=async narrow=>{
    await waitFor('document.readyState==="complete" && !!window.bootstrap');
    if (narrow) {
      await evaluate('document.querySelector("button[data-bs-target=\\"#mainNavbar\\"]").click()');
      await waitFor('document.querySelector("#mainNavbar").classList.contains("show") && !document.querySelector("#mainNavbar").classList.contains("collapsing")');
    }
    await evaluate('document.querySelector("#navbar-products-toggle").click()');
    await waitFor(`${M}.classList.contains("show")`);
    await delay(250);
  };
  const clickTab=name=>evaluate(`[...document.querySelectorAll('#navbar-products-menu [role="tab"]')].find(t=>t.textContent.trim()===${JSON.stringify(name)}).click(),1`);
  await send('Emulation.setEmulatedMedia',{features:[{name:'prefers-reduced-motion',value:'reduce'}]});
  for(const width of [390,768,1200,1440]) {
    const narrow=width<1200; // phase 38: the navbar expands from xl (1200px)
    await send('Emulation.setDeviceMetricsOverride',{width,height:960,deviceScaleFactor:1,mobile:false});
    await send('Page.navigate',{url:base+'pages/products.php'});
    await waitFor('document.readyState==="complete" && !!document.querySelector("#catalog-results")');
    // Phase 26.1: no "Tìm phụ tùng theo xe" box on the catalog; phase 32: chips of every part type with products.
    check(await evaluate('!document.querySelector("#vehicle-selector, #vehicle-form, #vehicle-brand, #vehicle-model, #vehicle-category") && !document.body.textContent.includes("Tìm phụ tùng theo xe") && ![...document.scripts].some(s=>s.src.includes("vehicle-selector.js")) && document.documentElement.scrollWidth<=innerWidth') && await evaluate(heading)==="SẢN PHẨM PHỤ TÙNG XE GẮN MÁY|MotoParts - Phụ tùng xe gắn máy|true" && !(await evaluate('!!document.querySelector("#vehicle-filter-clear")')),`Catalog without vehicle selector box, default heading ${width}`);
    check(await evaluate(`${chips}==="Tất cả|<b>Phanh</b>|Other|Test category" && ${currentChip}==="Tất cả" && ${chipRow}`),`Catalog chips without a vehicle: every part type with products, one scrollable row ${width}`);
    await openMenu(narrow);
    check(await evaluate(`document.querySelector("#navbar-products-toggle").getAttribute("aria-expanded")==="true" && ${texts('#navbar-products-menu [role="tab"]')}==="<script>alert(1)</script>|Brand A|Brand B|Empty" && ${tab}==="<script>alert(1)</script>" && ${models}==="M&M" && !/Hãng xe|Dòng xe|Loại phụ tùng|\\d+\\s*sản phẩm/.test(${M}.textContent) && ${fits}`),`Menu opens: brand tabs, first one selected with its models; no step bar, no counts; inside the viewport ${width}`);
    // "Xem tất cả sản phẩm →": never underlined (normal and hover), normal weight, red; arrow 4px after the text, moves on hover.
    const allLink=`(()=>{const a=document.querySelector("#category-all-products"),r=document.createRange();r.selectNodeContents(a.firstChild);const c=getComputedStyle(a),arrow=a.querySelector(".pm-all-arrow");
      return {line:c.textDecorationLine, arrowLine:getComputedStyle(arrow).textDecorationLine, weight:c.fontWeight, color:c.color, size:c.fontSize, model:getComputedStyle(document.querySelector("#navbar-products-menu .pm-model")).fontSize,
        gap:Math.round(arrow.getBoundingClientRect().left-r.getBoundingClientRect().right), transform:getComputedStyle(arrow).transform, href:a.getAttribute("href")};})()`;
    // On the unfiltered catalog the link is the current entry (is-active, dark red); measure the plain state without it.
    const current=await evaluate(allLink);
    await evaluate('document.querySelector("#category-all-products").classList.remove("is-active"),1');
    const normal=await evaluate(allLink);
    await hover('#category-all-products');
    const hovered=await evaluate(allLink);
    await send('Input.dispatchMouseEvent',{type:'mouseMoved',x:2,y:2});await delay(100);
    await evaluate('document.querySelector("#category-all-products").classList.add("is-active"),1');
    check(normal.line==='none' && normal.arrowLine==='none' && hovered.line==='none' && hovered.arrowLine==='none' && normal.weight==='400' && normal.size===normal.model && normal.color==='rgb(198, 32, 50)'
      && hovered.color==='rgb(163, 21, 38)' && current.color===hovered.color && current.line==='none' && normal.transform==='none' && hovered.transform!=='none' && normal.gap>=3 && normal.gap<=5 && normal.href.endsWith('/pages/products.php'),`"Xem tất cả sản phẩm →" not underlined (normal and hover), normal weight, arrow 4px away and shifted on hover ${width}: ${JSON.stringify([normal,hovered])}`);
    await clickTab('Brand A');
    const columns=width===390?2:width>=1200?4:null;
    check(await evaluate(`location.search==="" && ${tab}==="Brand A" && ${models}==="Model A|Model A2" && document.querySelectorAll('#navbar-products-menu [role="tabpanel"]:not([hidden])').length===1 && ${fits}
      && ${columns===null?'true':`getComputedStyle(document.querySelector("#pm-panel-1 .pm-grid")).gridTemplateColumns.split(" ").length===${columns}`}
      && ${shown('#navbar-products-menu [role="tab"], #navbar-products-menu .pm-model')}.every(e=>e.getBoundingClientRect().height>=${narrow?44:40})`),`Click a tab: its models${columns?` in ${columns} columns`:''}, page not left, targets large enough ${width}`);
    // Keyboard: ←/→ change the tab (focus follows), Tab goes into the grid.
    await evaluate('document.querySelector("#pm-tab-1").focus(),1');
    await press('ArrowRight');
    check(await evaluate(`${focused('Brand B')} && ${tab}==="Brand B" && ${models}==="Model B" && getComputedStyle(document.activeElement).outlineStyle!=="none"`),`→ selects and focuses the next tab ${width}`);
    await press('ArrowLeft');await press('ArrowLeft');
    check(await evaluate(`${focused('<script>alert(1)</script>')} && ${tab}==="<script>alert(1)</script>" && ${models}==="M&M"`),`← twice goes back two tabs ${width}`);
    await press('ArrowLeft');
    check(await evaluate(`${focused('Empty')} && ${tab}==="Empty" && ${models}===""`),`← on the first tab wraps to the last ${width}`);
    await press('ArrowRight');await press('ArrowRight');await press('Tab');
    check(await evaluate(`${tab}==="Brand A" && ${focused('Model A')}`),`Tab moves from the selected tab into its model grid ${width}`);
    // Esc closes and returns focus to "Sản phẩm"; reopening starts again from the initial tab.
    await press('Escape');
    await waitFor(`!${M}.classList.contains("show")`);
    check(await evaluate('document.activeElement===document.querySelector("#navbar-products-toggle") && document.activeElement.getAttribute("aria-expanded")==="false"'),`Esc closes the menu and returns focus to "Sản phẩm" ${width}`);
    await press('Enter');
    await waitFor(`${M}.classList.contains("show")`);
    check(await evaluate(`location.pathname.endsWith("/pages/products.php") && !location.search && ${tab}==="<script>alert(1)</script>"`),`Enter reopens without leaving the page, back to the first tab ${width}`);
    // Click outside closes.
    await evaluate('document.querySelector("#catalog-results").click()');await delay(200);
    check(await evaluate(`!${M}.classList.contains("show") && document.querySelector("#navbar-products-toggle").getAttribute("aria-expanded")==="false"`),`Click outside closes the menu ${width}`);
    // Following a model link: brand + model.
    await openMenu(narrow && !(await evaluate('document.querySelector("#mainNavbar").classList.contains("show")')));
    await clickTab('Brand A');
    await evaluate('document.querySelector("#pm-panel-1 a[href$=\\"vehicle_model=1\\"]").click()');
    await waitFor('new URL(location.href).searchParams.has("vehicle_model") && document.readyState==="complete" && !!document.querySelector("#catalog-results")');
    check(await evaluate('(()=>{const q=new URL(location.href).searchParams;return q.get("vehicle_brand")==="1" && q.get("vehicle_model")==="1" && document.querySelector("#catalog-results").dataset.total==="14";})()') && await evaluate(heading)==="Phụ tùng cho Brand A Model A|Phụ tùng cho Brand A Model A | MotoParts|true",`Model link opens brand + model, heading and title name the vehicle ${width}`);
    // On the filtered catalog: the brand tab opens, only the filtered model is current; hover looks different.
    await openMenu(narrow);
    await hover('#pm-panel-1 a[href$="vehicle_model=5"]');
    check(await evaluate(`${tab}==="Brand A" && ${texts('#navbar-products-menu .is-current')}==="Model A" && document.querySelectorAll('#navbar-products-menu [aria-current]').length===1
      && (()=>{const a=getComputedStyle(document.querySelector('#pm-panel-1 .is-current')),b=getComputedStyle(document.querySelector('#pm-panel-1 a[href$="vehicle_model=5"]'));return a.borderColor!==b.borderColor && a.backgroundColor!==b.backgroundColor;})() && ${fits}`),`Filtered catalog: brand tab open, only the filtered model current, hover styled differently ${width}`);
    await evaluate('document.querySelector("#catalog-results").click()');await delay(200);
    check(await evaluate(`${chips}==="Tất cả|Other|Test category" && ${currentChip}==="Tất cả" && ${chipRow}`),`Chips for the vehicle: only part types with compatible products ${width}`);
    await evaluate(`${shown('#category-chips .category-chip')}.find(a=>a.textContent.trim()==="Other").click()`);
    await waitFor('new URL(location.href).searchParams.get("category")==="2" && document.readyState==="complete" && !!document.querySelector("#catalog-results")');
    check(await evaluate(`(()=>{const q=new URL(location.href).searchParams;return q.get("vehicle_brand")==="1" && q.get("vehicle_model")==="1" && document.querySelector("#catalog-results").dataset.total==="7";})() && ${heading}.startsWith("Phụ tùng cho Brand A Model A|") && ${currentChip}==="Other" && document.querySelector('#catalog-filters input[name="category"]').value==="2"`),`Chip "Other" keeps the vehicle, filters by part type (7 products), form in sync ${width}`);
    // Phase 32.6: no "× Bỏ lọc xe" link; the description is plain text naming the vehicle.
    check(await evaluate('!document.querySelector("#vehicle-filter-clear") && !document.body.textContent.includes("Bỏ lọc xe") && document.querySelector("#catalog-description").children.length===0 && document.querySelector("#catalog-description").textContent.trim()==="Các phụ tùng lắp được cho xe Brand A Model A"'),`No "× Bỏ lọc xe" link, description names the vehicle ${width}`);
    // Without the vehicle (same filters otherwise): every part type with products, "Other" still current.
    await send('Page.navigate',{url:base+'pages/products.php?category=2'});
    await waitFor('!new URL(location.href).searchParams.has("vehicle_brand") && document.readyState==="complete" && !!document.querySelector("#catalog-results")');
    check(await evaluate(`(()=>{const q=new URL(location.href).searchParams;return q.get("category")==="2" && !q.has("vehicle_model") && document.querySelector("#catalog-results").dataset.total==="8";})() && ${heading}==="SẢN PHẨM PHỤ TÙNG XE GẮN MÁY|MotoParts - Phụ tùng xe gắn máy|true" && ${currentChip}==="Other" && ${chips}.split("|").length===4 && ${chipRow}`),`Category without a vehicle: default heading, the category chip kept ${width}`);
  }
  check(problems.length===0,'No console error or exception, no request outside the test server (no CDN): '+JSON.stringify(problems));
  check(menuAssets.size===5 && !httpErrors.some(e=>/style\.css|navbar-menu\.js|\/vendor\//.test(e)),'Menu CSS/JS and local Bootstrap/Icons loaded: '+[...menuAssets].sort().join(', '));
  // Other 404s come from the isolated copy (fixture products have no image file, browser favicon).
  if(httpErrors.length)console.log('INFO other HTTP errors in the isolated copy: '+JSON.stringify([...new Set(httpErrors)]));
  console.log(`Completed ${count} focused browser checks.`);
} finally {
  if(ws?.readyState===WebSocket.OPEN) {ws.send(JSON.stringify({id:999999,method:'Browser.close'}));ws.close();}
  edge.kill();
}