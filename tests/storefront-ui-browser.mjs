// Optional read-only visual smoke test. Node 22+ and installed Edge; no npm packages.
import {spawn} from 'node:child_process';
import {mkdtemp,readFile,writeFile} from 'node:fs/promises';
import {tmpdir} from 'node:os';
import {join} from 'node:path';
const base=process.env.MOTOPARTS_UI_BASE_URL || 'http://localhost/cn-DA23TTA-HuynhDuongTanPhat-BanPhuTungXeGanMay-php-master/scr/';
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
  for(const width of [390,768,1440]) {
    await send('Emulation.setDeviceMetricsOverride',{width,height:960,deviceScaleFactor:1,mobile:false});
    for(const path of ['', 'pages/products.php','pages/product-detail.php?id=1','pages/cart.php','pages/login.php','pages/register.php']) {
      await send('Page.navigate',{url:base+path});
      let ready=false;
      for(let i=0;i<300;i++) {if(await evaluate('document.readyState === "complete" && !!document.querySelector(".storefront-body")')){ready=true;break;}await delay(100);}
      check(ready,`Loaded ${width} ${path||'home'}`);
      await evaluate('document.fonts.ready.then(()=>true)');
      if(process.argv.includes('--stale-css')) {
        // Controlled reproduction of the pre-phase16 stylesheet; browser DOM only.
        await evaluate(`document.querySelector('link[href*="assets/css/style.css"]').sheet.disabled=true;`);
        await evaluate('(()=>{const e=document.createElement("style");e.textContent="body { background-color: #f8f9fa; } .navbar-brand { letter-spacing: 0.5px; } .card-img-top { background-color: #fff; }";document.head.append(e);})()');
      }
      const styles=await evaluate(`(() => {
        const q=s=>document.querySelector(s), rect=e=>{const r=e.getBoundingClientRect();return {top:r.top,bottom:r.bottom,height:r.height};};
        const bg=e=>getComputedStyle(e).backgroundColor,color=e=>getComputedStyle(e).color;
        return {body:q('body').className,ink:getComputedStyle(q('body')).getPropertyValue('--mp-ink').trim(),skip:rect(q('.skip-link')),skipDisplay:getComputedStyle(q('.skip-link')).display,header:rect(q('header')),main:rect(q('main')),navBg:bg(q('.navbar')),headerBg:bg(q('header')),stripBg:q('.brand-strip')?bg(q('.brand-strip')):null,navColor:color(q('.nav-link')),footerBg:bg(q('footer')),footerColor:color(q('footer')),css:q('link[href*="assets/css/style.css"]').href,links:[...document.querySelectorAll('link[rel="stylesheet"]')].map(e=>e.href)};
      })()`);
      console.log('COMPUTED '+JSON.stringify({width,path,...styles}));
      check(styles.body.split(' ').includes('storefront-body') && styles.ink==='#202328',`Body namespace/variables ${width} ${path}`);
      check(styles.skip.bottom<=0 && styles.skipDisplay!=='none',`Skip offscreen ${width} ${path}`);
      await evaluate('document.querySelector(".skip-link").focus()');
      await delay(100);
      check(await evaluate('(()=>{const e=document.querySelector(".skip-link"),r=e.getBoundingClientRect();return r.top>=0 && r.bottom<=innerHeight && Number(getComputedStyle(e).zIndex)>=1000 && document.activeElement===e;})()'),`Skip visible on focus ${width} ${path}`);
      await evaluate('document.querySelector(".skip-link").blur();scrollTo(0,0)');
      check(styles.navBg==='rgb(29, 32, 37)' && styles.headerBg==='rgb(29, 32, 37)' && styles.stripBg==='rgb(18, 20, 24)',`Opaque navbar/header, brand strip #121418 above it (restored in phase 57) ${width} ${path}`);
      const luminance=c=>{const a=c.match(/[\d.]+/g).slice(0,3).map(Number).map(v=>v/255).map(v=>v<=.04045?v/12.92:((v+.055)/1.055)**2.4);return a[0]*.2126+a[1]*.7152+a[2]*.0722;};
      const contrast=(a,b)=>{const x=luminance(a),y=luminance(b);return (Math.max(x,y)+.05)/(Math.min(x,y)+.05);};
      check(contrast(styles.navColor,styles.headerBg)>=4.5,`Navbar contrast ${width} ${path}`);
      check(styles.header.top===0 && styles.header.height>=80 && styles.header.height<=(width<1200?250:190) && Math.abs(styles.main.top-styles.header.bottom)<=1,`Header/main geometry ${width} ${path}`);
      check(styles.footerBg==='rgb(29, 32, 37)' && contrast(styles.footerColor,styles.footerBg)>=4.5,`Footer contrast ${width} ${path}`);
      const cssResponse=await fetch(styles.css);
      check(cssResponse.status===200 && /^text\/css(?:;|$)/i.test(cssResponse.headers.get('content-type')||''),`CSS HTTP/MIME ${width} ${path}`);
      check(await cssResponse.text()===await readFile(new URL('../scr/assets/css/style.css',import.meta.url),'utf8'),`CSS matches source ${width} ${path}`);
      check(styles.links.findIndex(s=>s.includes('bootstrap.min.css'))<styles.links.indexOf(styles.css),`CSS order ${width} ${path}`);
      check(await evaluate('getComputedStyle(document.querySelector(".navbar")).display === "flex"'),`Bootstrap loaded ${width} ${path}`);
      check(await evaluate('document.documentElement.scrollWidth <= document.documentElement.clientWidth'),`No page overflow ${width} ${path}`);
      check(await evaluate('Array.from(document.querySelectorAll("a.btn-danger,a.btn-dark")).every(button=>getComputedStyle(button).color === "rgb(255, 255, 255)")'),`Readable solid button links ${width} ${path}`);
      if(width!==768) {
        const metrics=await send('Page.getLayoutMetrics');
        const shot=await send('Page.captureScreenshot',{format:'png',captureBeyondViewport:true,clip:{x:0,y:0,width,height:metrics.cssContentSize.height,scale:1}});
        await writeFile(join(profile,`${path?path.split('/').pop().split('.')[0]:'home'}-${width}.png`),Buffer.from(shot.data,'base64'));
      }
      if(width===390) {
        await evaluate('document.querySelector(".navbar-toggler").click()'); await delay(500);
        check(await evaluate('document.querySelector(".navbar-toggler").getAttribute("aria-expanded")==="true" && document.querySelector("#mainNavbar").classList.contains("show")'),`Menu opens ${path}`);
        await evaluate('document.querySelector(".navbar-toggler").click()'); await delay(500);
        check(await evaluate('document.querySelector(".navbar-toggler").getAttribute("aria-expanded")==="false" && !document.querySelector("#mainNavbar").classList.contains("show")'),`Menu closes ${path}`);
      }
    }
  }
  // Real GET navigation through the catalog, without submitting any write form.
  for(const width of [390,768,1440]) {
    await send('Emulation.setDeviceMetricsOverride',{width,height:960,deviceScaleFactor:1,mobile:false});
    const navigate=async path=>{const url=base+path;await send('Page.navigate',{url});for(let n=0;n<300;n++){if(await evaluate(`location.href === ${JSON.stringify(url)} && document.readyState === 'complete' && !!document.querySelector('#catalog-filters')`))return;await delay(100);}throw Error('Catalog navigation timeout');};
    await navigate('pages/products.php');
    check(await evaluate('(()=>{const f=document.querySelector("#catalog-filters");return f.method==="get" && !f.querySelector("[name=page]") && [...f.querySelectorAll("input:not([type=hidden]),select")].every(e=>e.id && document.querySelector(`label[for="${e.id}"]`));})()'),`Catalog GET labels ${width}`);
    const q=process.env.MOTOPARTS_CATALOG_QUERY || await evaluate('document.querySelector(".product-card .card-title")?.textContent.trim().slice(0,60) || ""');
    await navigate('pages/products.php?'+new URLSearchParams({q,sort:'price_asc',page:'999999999'}));
    check(await evaluate(`document.querySelector('[name="q"]').value === ${JSON.stringify(q)} && document.querySelector('[name="sort"]').value === 'price_asc'`),`Catalog URL state ${width}`);
    check(await evaluate('Number(document.querySelector("#catalog-results").dataset.total)>0 && [...document.querySelectorAll(".product-card .card-title")].every(e=>e.textContent.toLowerCase().includes(document.querySelector("[name=q]").value.toLowerCase()))'),`Catalog matching results ${width}`);
    check(await evaluate('(()=>{const r=document.querySelector("#catalog-results");return r.dataset.page===r.dataset.pages && (Number(r.dataset.pages)<=1 || document.querySelectorAll(".catalog-pagination [aria-current=page]").length===1);})()'),`Catalog clamp/pagination aria ${width}`);
    if(process.env.MOTOPARTS_CATALOG_QUERY) check(await evaluate('Number(document.querySelector("#catalog-results").dataset.pages)>1 && document.querySelectorAll(".product-card").length===5'),`Catalog isolated last page ${width}`);
    check(await evaluate('document.documentElement.scrollWidth<=document.documentElement.clientWidth'),`Catalog filtered no overflow ${width}`);
    if(process.env.MOTOPARTS_CATALOG_QUERY) {
      const combined={q,min_price:'0',max_price:'9999999999',stock:'all',sort:'price_asc'};
      await navigate('pages/products.php?'+new URLSearchParams(combined));
      for(const page of [1,2,3]) {
        check(await evaluate(`Number(document.querySelector('#catalog-results').dataset.page)===${page} && document.querySelectorAll('.product-card').length===${page===3?5:12}`),`Catalog clicked page ${page} ${width}`);
        check(await evaluate(`(()=>{const u=new URL(location.href);return Object.entries(${JSON.stringify(combined)}).every(([k,v])=>(u.searchParams.get(k)??(k==="stock"?"all":null))===v);})()`),`Catalog clicked filters ${page} ${width}`);
        check(await evaluate('(()=>{const f=document.querySelector("#catalog-filters").getBoundingClientRect();return document.documentElement.scrollWidth<=innerWidth && [...document.querySelectorAll(".product-card,.catalog-pagination")].every(e=>{const r=e.getBoundingClientRect();return r.left>=0 && r.right<=innerWidth+1 && r.top>=f.bottom && getComputedStyle(e).display!=="none";});})()'),`Catalog geometry page ${page} ${width}`);
        if(page<3) {
          const target=await evaluate(`(()=>{const a=[...document.querySelectorAll('.catalog-pagination a')].find(a=>a.textContent.trim()===String(${page+1}));const u=a.href;a.click();return u;})()`);
          for(let n=0;n<300;n++){if(await evaluate(`location.href===${JSON.stringify(target)} && document.readyState==='complete' && Number(document.querySelector('#catalog-results')?.dataset.page)===${page+1}`))break;await delay(100);}
        }
      }
      // Since the filter panel redesign the keyword lives in the navbar search; the panel holds sort + price.
      if(!(await evaluate('document.querySelector("#catalog-filter-panel").classList.contains("show")'))) {
        await evaluate('document.querySelector(".catalog-filter-toggle").click()');
        for(let n=0;n<50;n++){if(await evaluate('document.querySelector("#catalog-filter-panel").classList.contains("show") && !document.querySelector("#catalog-filter-panel").classList.contains("collapsing")'))break;await delay(100);}
      }
      await evaluate('document.querySelector("#catalog-sort").focus()');
      check(await evaluate('document.activeElement.id==="catalog-sort" && getComputedStyle(document.activeElement).boxShadow!=="none"'),`Catalog keyboard focus ${width}`);
      await send('Input.dispatchKeyEvent',{type:'keyDown',key:'Tab',code:'Tab',windowsVirtualKeyCode:9});
      await send('Input.dispatchKeyEvent',{type:'keyUp',key:'Tab',code:'Tab',windowsVirtualKeyCode:9});
      check(await evaluate('document.activeElement!==document.querySelector("#catalog-sort") && !!document.activeElement.closest("#catalog-filters")'),`Catalog keyboard Tab order ${width}`);
    }
    await navigate('pages/products.php?q=NoSuchCatalog17DefinitelyAbsent');
    check(await evaluate('document.querySelector(".empty-state")!==null && document.querySelector("#catalog-results").dataset.total === "0"'),`Catalog empty results ${width}`);
    const cleared=await evaluate('document.querySelector("#catalog-filters a").getAttribute("href")');
    check(cleared==='products.php',`Catalog clear URL ${width}`);
    await navigate('pages/'+cleared);
    check(await evaluate('document.querySelector("[name=q]").value === "" && location.search === ""'),`Catalog clear navigation ${width}`);
    check(await evaluate(`document.querySelector('link[href*="assets/css/style.css"]').href.includes('?v=')`),`Catalog CSS version retained ${width}`);
  }
  const navStart=count;
  for(const width of [320,390,430,768,1440]) {
    const widthStart=count;
    await send('Emulation.setDeviceMetricsOverride',{width,height:960,deviceScaleFactor:1,mobile:false});
    const go=async path=>{
      const url=base+path;await send('Page.navigate',{url});
      for(let n=0;n<300;n++){if(await evaluate(`location.href===${JSON.stringify(url)} && document.readyState==='complete' && !!document.querySelector('#navbar-search')`))return;await delay(100);}
      throw Error('Navbar navigation timeout');
    };
    await go('pages/products.php');
    const geometry=async()=>await evaluate(`(()=>{
      const rect=s=>document.querySelector(s).getBoundingClientRect(), f=rect('#navbar-search'), b=rect('.navbar-brand'), m=rect('#mainNavbar'), c=rect('.navbar>.container');
      return document.documentElement.scrollWidth<=innerWidth && f.height>=40 && f.height<=55 &&
        (innerWidth>=1200 ? b.right<=f.left && f.right<=m.left && Math.abs(b.top-f.top)<15 && f.width>=360 && f.width<=520 && rect('header').height<190
        : f.top>=b.bottom && Math.abs(f.width-(c.width-24))<2 && getComputedStyle(document.querySelector('.navbar-toggler')).display!=='none');
    })()`);
    check(await geometry(),`Navbar layout/no overflow ${width}`);
    if(width<1200) {
      await evaluate('document.querySelector(".navbar-toggler").click()');await delay(400);
      check(await evaluate('document.querySelector("#mainNavbar").classList.contains("show") && document.documentElement.scrollWidth<=innerWidth'),`Navbar menu open ${width}`);
      await evaluate('document.querySelector(".navbar-toggler").click()');await delay(400);
      check(await evaluate('!document.querySelector("#mainNavbar").classList.contains("show")'),`Navbar menu closed ${width}`);
    }
    await evaluate('document.querySelector("#navbar-search-q").focus()');
    check(await evaluate('document.activeElement.id==="navbar-search-q" && getComputedStyle(document.querySelector("#navbar-search")).boxShadow!=="none"'),`Navbar input focus ${width}`);
    await send('Input.dispatchKeyEvent',{type:'keyDown',key:'Tab',code:'Tab',windowsVirtualKeyCode:9});
    await send('Input.dispatchKeyEvent',{type:'keyUp',key:'Tab',code:'Tab',windowsVirtualKeyCode:9});
    check(await evaluate('document.activeElement.matches("#navbar-search button") && parseFloat(getComputedStyle(document.activeElement).outlineWidth)>=3'),`Navbar button keyboard focus ${width}`);
    const q=process.env.MOTOPARTS_CATALOG_QUERY || await evaluate('document.querySelector(".product-card .card-title")?.textContent.trim() || "NoSuchNavbar171"');
    let result;
    for(const mode of ['enter','button']) {
      await go('pages/products.php?stock=in_stock&sort=price_desc&page=2');
      await evaluate(`document.querySelector('#navbar-search-q').value=${JSON.stringify(q)};document.querySelector('#navbar-search-q').focus()`);
      if(mode==='enter') {
        await send('Input.dispatchKeyEvent',{type:'keyDown',key:'Enter',code:'Enter',windowsVirtualKeyCode:13,text:'\r'});
        await send('Input.dispatchKeyEvent',{type:'keyUp',key:'Enter',code:'Enter',windowsVirtualKeyCode:13});
      } else await evaluate('document.querySelector("#navbar-search button").click()');
      let ready=false;
      for(let n=0;n<300;n++){if(await evaluate(`document.readyState==='complete' && location.search===${JSON.stringify('?'+new URLSearchParams({q}))} && document.querySelector('#catalog-filters [name=q]')?.value===${JSON.stringify(q)} && document.querySelector('#navbar-search-q')?.value===${JSON.stringify(q)}`)){ready=true;break;}await delay(100);}
      check(ready && await evaluate('Number(document.querySelector("#catalog-results").dataset.total)>0'),`Navbar ${mode} submits only q ${width}`);
      const ids=await evaluate('[...document.querySelectorAll(".product-card a")].map(a=>a.href).join("|")');
      if(mode==='enter')result=ids;else check(ids===result,`Navbar Enter/button same results ${width}`);
    }
    check(await evaluate(`document.querySelector('link[href*="assets/css/style.css"]').href.includes('?v=')`),`Navbar CSS version ${width}`);
    if(width===390||width===1440) {
      await evaluate('document.activeElement.blur();scrollTo(0,0)');
      const shot=await send('Page.captureScreenshot',{format:'png'});
      await writeFile(join(profile,`navbar-search-${width}.png`),Buffer.from(shot.data,'base64'));
    }
    if(process.env.MOTOPARTS_NAVBAR_FIXTURE) {
      for(const role of ['customer','admin']) {
        await go('ui-fixture.php?view=home/index&member='+role);
        check(await geometry(),`Navbar authenticated geometry ${role} ${width}`);
        check(await evaluate('document.querySelector(".navbar .badge").textContent.trim()==="3" && !!document.querySelector(".navbar form[method=post] input[name=auth_csrf_token]")'),`Navbar authenticated badge/token ${role} ${width}`);
      }
    }
    console.log(`Navbar viewport ${width}: ${count-widthStart} checks`);
  }
  // Navbar current page (phase 32.4) on the fixture pages written by storefront-ui.php (real header/navbar,
  // file named like the real page). Exactly one top-level item is marked: grey tab + red bar, aria-current="page";
  // every other item has no background, border, bar or underline; all items share size and spacing.
  const navPages=[['index.php','','Trang chủ'],['products.php','','Sản phẩm'],['product-detail.php','','Sản phẩm'],['cart.php','customer','Giỏ hàng'],['checkout.php','customer','Giỏ hàng'],
    ['favorites.php','customer','Tài khoản'],['my-orders.php','customer','Đơn hàng của tôi'],['order-detail.php','customer','Đơn hàng của tôi'],['profile.php','customer','Tài khoản'],
    ['addresses.php','customer','Tài khoản'],['login.php','','Đăng nhập'],['register.php','','Đăng ký']];
  const navState=`(()=>{const nav=document.querySelector('#mainNavbar .navbar-nav');
    const items=[...nav.querySelectorAll(':scope > .nav-link, :scope > div > .nav-link, :scope > form > .nav-link')];
    const st=e=>{const c=getComputedStyle(e);return {bg:c.backgroundColor,bw:c.borderTopWidth,sh:c.boxShadow,td:c.textDecorationLine,box:c.fontSize+'/'+c.paddingLeft+'/'+c.paddingTop};};
    const cur=items.filter(e=>e.getAttribute('aria-current')==='page');
    return {count:cur.length,label:cur[0]?.textContent.replace(/\s+/g,' ').trim(),cur:cur[0]?st(cur[0]):null,others:items.filter(e=>!cur.includes(e)).map(st),
      boxes:[...new Set(items.map(e=>st(e).box))].length,all:document.querySelectorAll('header [aria-current="page"]').length,fits:document.documentElement.scrollWidth<=innerWidth};})()`;
  const plainItem=o=>o.bg==='rgba(0, 0, 0, 0)' && o.bw==='0px' && o.sh==='none' && o.td==='none';
  const markedItem=o=>o && o.bg==='rgb(52, 56, 63)' && o.bw==='0px' && /inset/.test(o.sh) && o.td==='none';
  const openNav=async width=>{if(width<1200){await evaluate('document.querySelector(".navbar-toggler").click()');await delay(450);}};
  const tabFocus=async()=>{await send('Input.dispatchKeyEvent',{type:'keyDown',key:'Tab',code:'Tab',windowsVirtualKeyCode:9});await send('Input.dispatchKeyEvent',{type:'keyUp',key:'Tab',code:'Tab',windowsVirtualKeyCode:9});};
  for(const width of [390,768,1440]) {
    await send('Emulation.setDeviceMetricsOverride',{width,height:960,deviceScaleFactor:1,mobile:false});
    for(const [file,member,label] of navPages) {
      const url=base+'navfix/'+file+(member?'?member='+member:'');
      await send('Page.navigate',{url});
      for(let n=0;n<300;n++){if(await evaluate(`location.href===${JSON.stringify(url)} && document.readyState==='complete' && !!document.querySelector('#nav-fixture')`))break;await delay(100);}
      await openNav(width);
      const state=await evaluate(navState);
      check(state.count===1 && state.all===1 && state.label===label && markedItem(state.cur) && state.others.length>=3 && state.others.every(plainItem) && state.boxes===1 && state.fits,
        `Navbar current page ${file}${member?' ('+member+')':''}: only "${label}" marked, other items plain, same size, no overflow ${width}: ${JSON.stringify(state)}`);
    }
    // Hover, focus and an open "Sản phẩm" menu (not on a product page) only light the text; Tab focus keeps an outline.
    const url=base+'navfix/my-orders.php?member=customer';
    await send('Page.navigate',{url});
    for(let n=0;n<300;n++){if(await evaluate(`location.href===${JSON.stringify(url)} && document.readyState==='complete' && !!document.querySelector('#nav-fixture') && !!window.bootstrap`))break;await delay(100);}
    await openNav(width);
    const look=sel=>evaluate(`(()=>{const c=getComputedStyle(document.querySelector(${JSON.stringify(sel)}));return [c.backgroundColor,c.boxShadow,c.textDecorationLine,c.color].join(';');})()`);
    const cart='#mainNavbar a[href$="/pages/cart.php"]';
    const before=await look(cart);
    const p=await evaluate(`(()=>{const r=document.querySelector(${JSON.stringify(cart)}).getBoundingClientRect();return {x:r.left+r.width/2,y:r.top+r.height/2};})()`);
    await send('Input.dispatchMouseEvent',{type:'mouseMoved',x:p.x,y:p.y});await delay(150);
    const hovered=await look(cart);
    await send('Input.dispatchMouseEvent',{type:'mouseMoved',x:1,y:1});await delay(50);
    await evaluate('document.querySelector("#navbar-products-toggle").click(),1');await delay(300);
    const opened=await look('#navbar-products-toggle');
    const openedState=await evaluate('document.querySelector("#navbar-products-toggle").classList.contains("show") && !document.querySelector("#navbar-products-toggle").hasAttribute("aria-current")');
    await send('Input.dispatchKeyEvent',{type:'keyDown',key:'Escape',code:'Escape',windowsVirtualKeyCode:27});await send('Input.dispatchKeyEvent',{type:'keyUp',key:'Escape',code:'Escape',windowsVirtualKeyCode:27});await delay(200);
    await evaluate('document.querySelector("#navbar-search-q").focus(),1');await tabFocus();
    const outlines=await evaluate(`[...document.querySelectorAll('#mainNavbar .navbar-nav > .nav-link, #mainNavbar .navbar-nav > div > .nav-link')].map(e=>{e.focus();return e.matches(':focus-visible') && getComputedStyle(e).outlineStyle!=='none' && parseFloat(getComputedStyle(e).outlineWidth)>=2;})`);
    check(before.startsWith('rgba(0, 0, 0, 0);none;none;') && hovered.startsWith('rgba(0, 0, 0, 0);none;none;') && hovered.endsWith('rgb(255, 255, 255)') && before!==hovered
      && openedState && opened==='rgba(0, 0, 0, 0);none;none;rgb(255, 255, 255)' && outlines.length>=5 && outlines.every(Boolean),
      `Navbar hover/open menu only light the text, keyboard focus keeps an outline ${width}: ${JSON.stringify({before,hovered,opened,outlines})}`);
  }
  // Phase 34: "Thêm vào giỏ hàng" (outline) left, "Mua ngay" (brand red) right, same form, same size; stacked
  // ("Thêm vào giỏ hàng" on top) only below 360px. Real detail view via ui-fixture (in stock / sold out).
  const pageErrors=[];const previousHandler=ws.onmessage;
  ws.onmessage=event=>{const m=JSON.parse(event.data);
    if(m.method==='Runtime.exceptionThrown')pageErrors.push(m.params.exceptionDetails.text);
    if(m.method==='Runtime.consoleAPICalled'&&m.params.type==='error')pageErrors.push('console.error '+m.params.args.map(a=>a.value).join(' '));
    previousHandler(event);};
  await send('Runtime.enable');
  // Phase 42.1: the "← Quay lại sản phẩm" link under the buttons is gone; the purchase box ends right after the buttons.
  const buttonsState=`(()=>{const add=document.querySelector('.purchase-actions .purchase-add'),buy=document.querySelector('.purchase-actions .purchase-buy'),copy=document.querySelector('.product-copy');
    const r=e=>e.getBoundingClientRect(),c=e=>getComputedStyle(e);const a=r(add),b=r(buy),k=r(copy);
    return {sameForm:add.form!==null && add.form===buy.form && add.compareDocumentPosition(buy)===Node.DOCUMENT_POSITION_FOLLOWING,
      side:a.right<=b.left+0.5 && Math.abs(a.top-b.top)<1, stacked:a.bottom<=b.top+0.5 && Math.abs(a.left-b.left)<1,
      sameSize:Math.abs(a.height-b.height)<1 && Math.abs(a.width-b.width)<1 && a.height>=44, inside:a.left>=0 && b.right<=innerWidth, fits:document.documentElement.scrollWidth<=innerWidth,
      buy:[c(buy).backgroundColor,c(buy).color].join(';'), add:[c(add).backgroundColor,c(add).color,c(add).borderTopColor].join(';'), icon:!!add.querySelector('.bi-cart-plus'),
      back:!document.querySelector('a.back-link') && !copy.querySelector('a[href$="products.php"]') && !copy.textContent.includes('Quay lại sản phẩm')
        && k.bottom-Math.max(a.bottom,b.bottom)>=16 && k.bottom-Math.max(a.bottom,b.bottom)<=56,
      disabled:[add.disabled,buy.disabled].join(',')};})()`;
  for(const width of [320,390,1440]) {
    await send('Emulation.setDeviceMetricsOverride',{width,height:960,deviceScaleFactor:1,mobile:false});
    const url=base+'ui-fixture.php?view=products/detail&member=customer';
    await send('Page.navigate',{url});
    for(let n=0;n<300;n++){if(await evaluate(`location.href===${JSON.stringify(url)} && document.readyState==='complete' && !!document.querySelector('.purchase-actions')`))break;await delay(100);}
    const st=await evaluate(buttonsState);
    check(st.sameForm && (width<360?st.stacked:st.side) && st.sameSize && st.inside && st.fits && st.icon && st.back && st.disabled==='false,false'
      && st.buy==='rgb(198, 32, 50);rgb(255, 255, 255)' && st.add==='rgb(255, 255, 255);rgb(198, 32, 50);rgb(198, 32, 50)',
      `Detail buttons: "Thêm vào giỏ hàng" ${width<360?'above':'left of'} "Mua ngay", same form and size, brand colours, no back link, balanced space below ${width}: ${JSON.stringify(st)}`);
    await evaluate('document.querySelector("#quantity").focus(),1');await tabFocus();
    const first=await evaluate('document.activeElement.classList.contains("purchase-add")');await tabFocus();
    const second=await evaluate('document.activeElement.classList.contains("purchase-buy") && getComputedStyle(document.activeElement).outlineStyle!=="none"');
    check(first && second,`Detail Tab order: quantity → "Thêm vào giỏ hàng" → "Mua ngay" ${width}`);
    const soldOut=base+'ui-fixture.php?view=products/detail&out=1';
    await send('Page.navigate',{url:soldOut});
    for(let n=0;n<300;n++){if(await evaluate(`location.href===${JSON.stringify(soldOut)} && document.readyState==='complete' && !!document.querySelector('.purchase-actions')`))break;await delay(100);}
    const out=await evaluate(buttonsState);
    check(out.disabled==='true,true' && (width<360?out.stacked:out.side) && out.sameSize && out.fits,`Detail sold out: both buttons disabled, same layout ${width}`);
  }
  check(pageErrors.length===0,'Detail pages without console error or exception: '+JSON.stringify(pageErrors));
  ws.onmessage=previousHandler;
  console.log(`Navbar browser checks: ${count-navStart}`);
  if(process.env.MOTOPARTS_FAVORITES_FIXTURE) {
    for(const width of [390,768,1440]) {
      const start=count;
      await send('Emulation.setDeviceMetricsOverride',{width,height:960,deviceScaleFactor:1,mobile:false});
      await send('Page.navigate',{url:base+'favorite-session.php'});
      const waitPage=async path=>{
        for(let n=0;n<300;n++){if(await evaluate(`document.readyState==='complete' && location.pathname.endsWith(${JSON.stringify(path)}) && !!document.querySelector('main .product-card, main .product-copy')`))return;await delay(100);}
        throw Error('Favorites navigation timeout');
      };
      await waitPage('pages/favorites.php');
      check(await evaluate('document.querySelector("h1").textContent==="Sản phẩm yêu thích" && !!document.querySelector("button[aria-pressed=true]")'),`Favorites saved list ${width}`);
      check(await evaluate('document.documentElement.scrollWidth<=innerWidth && [...document.querySelectorAll(".product-card")].every(e=>{const r=e.getBoundingClientRect();return r.width>200 && r.right<=innerWidth && getComputedStyle(e).display!=="none";})'),`Favorites geometry ${width}`);
      const detail=await evaluate('document.querySelector(".product-card a").href');
      await send('Page.navigate',{url:detail});await waitPage('pages/product-detail.php');
      await evaluate('document.querySelector(".favorite-control button").focus()');
      check(await evaluate('parseFloat(getComputedStyle(document.activeElement).outlineWidth)>=3'),`Favorites focus ${width}`);
      await evaluate('document.querySelector(".favorite-control button").click()');
      let removed=false;
      for(let n=0;n<300;n++){removed=await evaluate('document.readyState==="complete" && !!document.querySelector(".favorite-control button[aria-pressed=false]")');if(removed)break;await delay(100);}
      check(removed,`Favorites remove POST ${width}`);
      await evaluate('document.querySelector(".favorite-control button").click()');
      let saved=false;
      for(let n=0;n<300;n++){saved=await evaluate('document.readyState==="complete" && !!document.querySelector(".favorite-control button[aria-pressed=true]")');if(saved)break;await delay(100);}
      check(saved,`Favorites add POST ${width}`);
      await send('Page.navigate',{url:base+'pages/favorites.php'});await waitPage('pages/favorites.php');
      // Phase 38: "Yêu thích" is in the "Tài khoản" menu, so its page marks the "Tài khoản" icon (one item).
      check(await evaluate('document.querySelectorAll("nav [aria-current=page]").length===1 && document.querySelector("nav [aria-current=page]").id==="customer-account-toggle" && document.querySelector("#customer-account-menu a[aria-current=true]").href.endsWith("/favorites.php")'),`Favorites active nav ${width}`);
      const shot=await send('Page.captureScreenshot',{format:'png'});
      await writeFile(join(profile,`favorites-${width}.png`),Buffer.from(shot.data,'base64'));
      console.log(`Favorites viewport ${width}: ${count-start} checks`);
    }
  }
  if(process.env.MOTOPARTS_REVIEWS_FIXTURE) {
    for(const width of [390,768,1440]) {
      const start=count;
      await send('Emulation.setDeviceMetricsOverride',{width,height:960,deviceScaleFactor:1,mobile:false});
      await send('Page.navigate',{url:base+'review-session.php'});
      const waitReview=async expression=>{
        for(let n=0;n<300;n++){if(await evaluate(`document.readyState==='complete' && (${expression})`))return true;await delay(100);}
        return false;
      };
      check(await waitReview('!!document.querySelector("#review-form")'),`Reviews buyer form ${width}`);
      check(await evaluate('document.documentElement.scrollWidth<=innerWidth && getComputedStyle(document.querySelector("#review-form")).display!=="none" && document.querySelector("#review-form").getBoundingClientRect().width>200'),`Reviews responsive geometry ${width}`);
      check(await evaluate('!!document.querySelector("label[for=review-rating]") && !!document.querySelector("label[for=review-comment]")'),`Reviews labels ${width}`);
      await evaluate('document.querySelector("#review-comment").focus()');
      check(await evaluate('getComputedStyle(document.activeElement).boxShadow!=="none" || parseFloat(getComputedStyle(document.activeElement).outlineWidth)>=3'),`Reviews focus ${width}`);
      for(const mode of ['Create','Edit']) {
        const comment=mode+' browser review '+width;
        await evaluate(`document.querySelector('#review-rating').value='4';document.querySelector('#review-comment').value=${JSON.stringify(comment)};document.querySelector('#review-form button').click()`);
        check(await waitReview(`!!document.querySelector('#review-delete') && [...document.querySelectorAll('.review-item')].some(e=>e.textContent.includes(${JSON.stringify(comment)}))`),`Reviews ${mode} POST ${width}`);
      }
      await evaluate('document.querySelector("#review-delete button").click()');
      check(await waitReview('!!document.querySelector("#review-form") && !document.querySelector("#review-delete") && Number(document.querySelector(".review-summary").dataset.total)===12'),`Reviews delete POST ${width}`);
      await evaluate('document.querySelector("#product-reviews nav a").click()');
      check(await waitReview('new URL(location.href).searchParams.get("review_page")==="2" && document.querySelectorAll(".review-item").length===2'),`Reviews page two ${width}`);
      check(await evaluate('document.documentElement.scrollWidth<=innerWidth'),`Reviews pagination overflow ${width}`);
      await evaluate('document.querySelector("#product-reviews").scrollIntoView()');
      const shot=await send('Page.captureScreenshot',{format:'png'});
      await writeFile(join(profile,`reviews-${width}.png`),Buffer.from(shot.data,'base64'));
      console.log(`Reviews viewport ${width}: ${count-start} checks`);
    }
  }
  // Phase 36: Admin date boxes dd/mm/yyyy (orders filter) at 1440 and 390, signed in as the fixture Admin.
  const dateErrors=[];const dateHandler=ws.onmessage;
  ws.onmessage=event=>{const m=JSON.parse(event.data);
    if(m.method==='Runtime.exceptionThrown')dateErrors.push(m.params.exceptionDetails.text);
    if(m.method==='Runtime.consoleAPICalled'&&m.params.type==='error')dateErrors.push('console.error '+m.params.args.map(a=>a.value).join(' '));
    dateHandler(event);};
  await send('Runtime.enable');
  const typeText=async text=>{for(const ch of text){await send('Input.dispatchKeyEvent',{type:'keyDown',key:ch,text:ch});await send('Input.dispatchKeyEvent',{type:'keyUp',key:ch});}await delay(80);};
  for(const width of [1440,390]) {
    await send('Emulation.setDeviceMetricsOverride',{width,height:960,deviceScaleFactor:1,mobile:false});
    await send('Page.navigate',{url:base+'test-session.php?id=1'});await delay(300);
    await send('Page.navigate',{url:base+'admin/orders.php'});
    for(let n=0;n<300;n++){if(await evaluate("document.readyState==='complete' && !!document.querySelector('#from[data-date-text]')"))break;await delay(100);}
    await evaluate('document.querySelector("#from").focus(),1');await typeText('21112026');
    const typed=await evaluate('[document.querySelector("#from").value, document.querySelector("#from").selectionStart]');
    check(typed[0]==='21/11/2026' && typed[1]===10,`Typing "21112026" gives "21/11/2026", caret at the end ${width}: ${JSON.stringify(typed)}`);
    await evaluate('document.querySelector("#to").focus(),1');await typeText('2411');
    await evaluate('(()=>{const t=document.querySelector("#to");t.setSelectionRange(5,5);return 1;})()');await typeText('2026');
    check(await evaluate('document.querySelector("#to").value')==='24/11/2026',`Typing on in two steps keeps the slashes ${width}`);
    const picker=await evaluate(`(()=>{const f=document.querySelector('#from').closest('[data-date-field]'),b=f.querySelector('[data-date-button]'),n=f.querySelector('[data-date-native]'),r=b.getBoundingClientRect();
      return {supported:typeof n.showPicker==='function',visible:!b.hidden&&r.width>=44&&r.height>0,label:b.getAttribute('aria-label'),icon:!!b.querySelector('.bi-calendar3'),nativeHidden:getComputedStyle(n).opacity==='0'&&n.getBoundingClientRect().width<=1,x:r.left+r.width/2,y:r.top+r.height/2};})()`);
    check(picker.supported && picker.visible && picker.label==='Chọn ngày' && picker.icon && picker.nativeHidden,`Calendar button shown (showPicker supported), 44px, icon, native input invisible ${width}: ${JSON.stringify(picker)}`);
    await send('Input.dispatchMouseEvent',{type:'mousePressed',x:picker.x,y:picker.y,button:'left',clickCount:1});
    await send('Input.dispatchMouseEvent',{type:'mouseReleased',x:picker.x,y:picker.y,button:'left',clickCount:1});await delay(300);
    await send('Input.dispatchKeyEvent',{type:'keyDown',key:'Escape',code:'Escape',windowsVirtualKeyCode:27});await send('Input.dispatchKeyEvent',{type:'keyUp',key:'Escape',code:'Escape',windowsVirtualKeyCode:27});await delay(150);
    // The picker UI is the browser's own; choosing a day sets the native value and fires "change".
    await evaluate('(()=>{const n=document.querySelector("#from").closest("[data-date-field]").querySelector("[data-date-native]");n.value="2026-11-19";n.dispatchEvent(new Event("change"));return 1;})()');
    check(await evaluate('document.querySelector("#from").value')==='19/11/2026',`Day chosen in the picker is written back as dd/mm/yyyy ${width}`);
    await evaluate('document.querySelector("#from").form.submit(),1');
    for(let n=0;n<300;n++){if(await evaluate("document.readyState==='complete' && location.search.includes('from=')"))break;await delay(100);}
    // The date boxes and their buttons stay inside the screen (the order table scrolls in its own frame).
    const after=await evaluate('({search:location.search,from:document.querySelector("#from").value,to:document.querySelector("#to").value,fits:[...document.querySelectorAll("[data-date-field] input[data-date-text], [data-date-field] [data-date-button]")].every(e=>{const r=e.getBoundingClientRect();return r.left>=0&&r.right<=innerWidth;}),error:!!document.querySelector(".alert-danger")})');
    check(after.search.includes('from=19%2F11%2F2026') && after.search.includes('to=24%2F11%2F2026') && after.from==='19/11/2026' && after.to==='24/11/2026' && !after.error && after.fits,`Filter submitted as dd/mm/yyyy, boxes keep it, date boxes inside the screen ${width}: ${JSON.stringify(after)}`);
  }
  check(dateErrors.length===0,'Date boxes without console error or exception: '+JSON.stringify(dateErrors));
  ws.onmessage=dateHandler;
  await send('Network.clearBrowserCookies');
  console.log(`Completed ${count} browser checks. Screenshots and isolated profile: ${profile}`);
} finally {
  if(ws?.readyState===WebSocket.OPEN) {ws.send(JSON.stringify({id:999999,method:'Browser.close'}));ws.close();}
  // The headless process/profile belong only to this test; no real browser profile.
  edge.kill();
}
