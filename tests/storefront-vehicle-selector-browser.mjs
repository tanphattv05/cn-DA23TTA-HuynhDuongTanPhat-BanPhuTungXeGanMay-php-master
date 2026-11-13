// Optional read-only visual smoke test. Node 22+ and installed Edge; no npm packages.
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
  const choose=async (key,value)=>evaluate(`(()=>{const e=document.getElementById('vehicle-${key}');e.value='${value}';e.dispatchEvent(new Event('change'));return true;})()`);
  for(const width of [390,768,1440]) {
    await send('Emulation.setDeviceMetricsOverride',{width,height:960,deviceScaleFactor:1,mobile:false});
    await send('Page.navigate',{url:base+'pages/products.php'});
    await waitFor('!!document.querySelector("#vehicle-brand") && !document.querySelector("#vehicle-brand").disabled');
    check(await evaluate('document.querySelector("#vehicle-model").disabled && document.querySelector("#vehicle-year").disabled'),`Initial dependent selects disabled ${width}`);
    await choose('brand','1'); await waitFor('!document.querySelector("#vehicle-model").disabled');
    check(await evaluate('document.querySelector("#vehicle-model").options.length===2 && document.querySelector("#vehicle-model").options[1].value==="1"'),`Brand models ${width}`);
    await choose('model','1'); await waitFor('!document.querySelector("#vehicle-year").disabled');
    await choose('year','2'); await waitFor('!document.querySelector("#vehicle-status").textContent');
    await evaluate('document.querySelector("#vehicle-search").click()');
    await waitFor('document.querySelector("#vehicle-year")?.value==="2" && new URL(location.href).searchParams.get("vehicle_year")==="2"');
    check(await evaluate('new URL(location.href).searchParams.get("vehicle_year")==="2"'),`URL selection ${width}`);
    await send('Page.reload'); await waitFor('document.querySelector("#vehicle-year")?.value==="2"');
    check(true,`Restore URL ${width}`);
    await choose('model','');
    check(await evaluate('document.querySelector("#vehicle-year").disabled && document.querySelector("#vehicle-year").value===""'),`Model change clears year ${width}`);
    await waitFor('!document.querySelector("#vehicle-status").textContent');
    await choose('brand','2');
    check(await evaluate('document.querySelector("#vehicle-model").value==="" && document.querySelector("#vehicle-year").disabled'),`Brand change clears descendants ${width}`);
    await waitFor('document.querySelector("#vehicle-model").options[1]?.value==="2"');
    check(await evaluate('document.documentElement.scrollWidth<=innerWidth && [...document.querySelectorAll("#vehicle-selector select")].every(e=>{const r=e.getBoundingClientRect();return r.left>=0&&r.right<=innerWidth;})'),`No overflow ${width}`);
    check(await evaluate(`(()=>{const a=document.querySelector('#vehicle-brand').getBoundingClientRect(),b=document.querySelector('#vehicle-model').getBoundingClientRect();return ${width}<768 ? b.top>a.top : Math.abs(a.top-b.top)<2;})()`),`Responsive layout ${width}`);
    await evaluate('document.querySelector("#vehicle-clear").click()');
    await waitFor('!document.querySelector("#vehicle-brand").disabled && !document.querySelector("#vehicle-status").textContent');
    check(await evaluate('!new URL(location.href).searchParams.has("vehicle_brand") && document.querySelector("#vehicle-model").disabled'),`Clear selection ${width}`);
  }
  console.log(`Completed ${count} focused browser checks.`);
} finally {
  if(ws?.readyState===WebSocket.OPEN) {ws.send(JSON.stringify({id:999999,method:'Browser.close'}));ws.close();}
  edge.kill();
}