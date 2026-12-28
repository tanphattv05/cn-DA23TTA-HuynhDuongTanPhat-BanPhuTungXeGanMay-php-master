// Phase 48 browser checks (Edge headless) for the Admin "Tổng quan" charts (local Chart.js 4).
// At 1440 and 390: the 3 charts are drawn and fit their boxes, no horizontal overflow; top 10 and status side by side on
// wide screens, stacked on phones; chart numbers = table numbers; axis money is shortened ("1,2 tr ₫"); tooltips show
// the full product name, sold quantity and revenue; the status colours equal the badge colours; a product name with
// markup never runs; changing "Nhóm theo" changes the axis labels; an empty range shows the sentence instead of charts.
// No console error. Run by: php tests/admin-dashboard-charts.php --isolated --browser.
// Optional MOTOPARTS_P48_SHOTS=<dir>: full-page pictures of the page at 1440 and 390 for the report.
import {spawn} from 'node:child_process';
import {mkdtemp, readFile, rm, mkdir, writeFile} from 'node:fs/promises';
import {tmpdir} from 'node:os';
import {join} from 'node:path';
const base = process.env.MOTOPARTS_UI_BASE_URL; if (!base || !base.startsWith('http://127.0.0.1:')) throw Error('Use isolated PHP test runner');
const shots = process.env.MOTOPARTS_P48_SHOTS || '';
const edgePath = 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
const delay = ms => new Promise(resolve => setTimeout(resolve, ms));
let count = 0;
const check = (ok, label) => { if (!ok) throw Error('FAIL: ' + label); count++; console.log('PASS: ' + label); };
const range = 'admin/index.php?from=01/01/2025&to=30/11/2026&period=';

const profile = await mkdtemp(join(tmpdir(), 'motoparts-p48-'));
const edge = spawn(edgePath, ['--headless=new', '--hide-scrollbars', '--remote-debugging-port=0', '--remote-debugging-address=127.0.0.1', '--no-first-run',
  '--no-default-browser-check', `--user-data-dir=${profile}`, 'about:blank'], {stdio: 'ignore', windowsHide: true});
let ws;
try {
  let port;
  for (let i = 0; i < 100; i++) { try { port = (await readFile(join(profile, 'DevToolsActivePort'), 'utf8')).split('\n')[0]; break; } catch { await delay(100); } }
  const target = await (await fetch(`http://127.0.0.1:${port}/json/new?about:blank`, {method: 'PUT'})).json();
  ws = new WebSocket(target.webSocketDebuggerUrl);
  await new Promise((resolve, reject) => { ws.onopen = resolve; ws.onerror = reject; });
  let id = 0; const pending = new Map(); const problems = []; const dialogs = [];
  const send = (method, params = {}) => new Promise((resolve, reject) => { const key = ++id; pending.set(key, {resolve, reject}); ws.send(JSON.stringify({id: key, method, params})); });
  ws.onmessage = event => { const m = JSON.parse(event.data);
    if (m.method === 'Runtime.exceptionThrown') problems.push('exception ' + (m.params.exceptionDetails.exception?.description || m.params.exceptionDetails.text));
    if (m.method === 'Runtime.consoleAPICalled' && (m.params.type === 'error' || m.params.type === 'warning')) problems.push('console.' + m.params.type + ' ' + m.params.args.map(a => a.value).join(' '));
    if (m.method === 'Log.entryAdded' && m.params.entry.level === 'error') problems.push('log ' + m.params.entry.text + ' ' + (m.params.entry.url || ''));
    if (m.method === 'Page.javascriptDialogOpening') { dialogs.push(m.params.message); send('Page.handleJavaScriptDialog', {accept: false}); }
    if (pending.has(m.id)) { const p = pending.get(m.id); pending.delete(m.id); m.error ? p.reject(Error(m.error.message)) : p.resolve(m.result); } };
  const evaluate = async expression => { const r = await send('Runtime.evaluate', {expression, returnByValue: true, awaitPromise: true}); if (r.exceptionDetails) throw Error(r.exceptionDetails.text + ': ' + expression); return r.result.value; };
  const waitFor = async (expression, ms = 6000) => { for (let n = 0; n < ms / 50; n++) { if (await evaluate(expression)) return true; await delay(50); } return false; };
  const ready = `document.readyState==='complete' && typeof Chart!=='undefined' && ['chart-revenue','chart-best-selling','chart-status'].every(id=>!document.getElementById(id)||Chart.getChart(id))`;
  const go = async path => { await send('Page.navigate', {url: base + path}); await waitFor(ready, 15000); await delay(400); };
  const size = async (width, height) => send('Emulation.setDeviceMetricsOverride', {width, height, deviceScaleFactor: 1, mobile: width < 600});
  const noOverflow = `document.documentElement.scrollWidth<=window.innerWidth && document.body.scrollWidth<=window.innerWidth`;
  const shot = async name => {
    if (!shots) return; await mkdir(shots, {recursive: true});
    await delay(1500); // let the chart animations finish before the picture
    const {contentSize} = await send('Page.getLayoutMetrics');
    const data = (await send('Page.captureScreenshot', {format: 'png', captureBeyondViewport: true, clip: {x: 0, y: 0, width: Math.ceil(contentSize.width), height: Math.min(Math.ceil(contentSize.height), 4000), scale: 1}})).data;
    await writeFile(join(shots, name), Buffer.from(data, 'base64'));
  };
  // Contrast of the colours Chart.js draws text with, against the card background (transparency blended in).
  const contrastOf = `(()=>{const probe=document.createElement('span');document.querySelector('section[aria-labelledby="status-chart-title"]').append(probe);
      const rgba=v=>{probe.style.color='';probe.style.color=v;return getComputedStyle(probe).color.match(/[\\d.]+/g).map(Number);};
      const bgNode=document.querySelector('section[aria-labelledby="status-chart-title"]');const bg=rgba(getComputedStyle(bgNode).backgroundColor);
      const lum=c=>{const [r,g,b]=c.slice(0,3).map(v=>{v/=255;return v<=0.03928?v/12.92:Math.pow((v+0.055)/1.055,2.4);});return 0.2126*r+0.7152*g+0.0722*b;};
      const blend=c=>{const a=c.length>3?c[3]:1;return [0,1,2].map(i=>c[i]*a+bg[i]*(1-a));};
      const ratio=c=>{const l1=lum(blend(c)),l2=lum(bg);return (Math.max(l1,l2)+0.05)/(Math.min(l1,l2)+0.05);};
      const colours={ticks:Chart.getChart('chart-revenue').options.scales.y.ticks.color,legend:Chart.getChart('chart-status').options.plugins.legend.labels.color,defaults:Chart.defaults.color};
      const out=Object.fromEntries(Object.entries(colours).map(([k,v])=>[k,Math.round(ratio(rgba(v))*10)/10]));probe.remove();return out;})()`;
  // Cells of the "Xem bảng số liệu" table of one section.
  const table = title => `[...document.querySelector('section[aria-labelledby="${title}"] details tbody').rows].map(r=>[...r.cells].map(c=>c.textContent.trim()))`;
  await send('Page.enable'); await send('Runtime.enable'); await send('Log.enable');
  await go('p48-session.php?id=1');

  for (const [width, height] of [[1440, 900], [390, 844]]) {
    await size(width, height);
    await go(range + 'month');
    check(await evaluate(`['chart-revenue','chart-best-selling','chart-status'].every(id=>{const c=Chart.getChart(id),b=document.getElementById(id).getBoundingClientRect(),p=document.getElementById(id).parentElement.getBoundingClientRect();return c&&b.width>100&&b.height>100&&b.right<=p.right+1&&b.width<=p.width+1;})`),
      `${width}: the 3 charts are drawn and fit their boxes`);
    check(await evaluate(noOverflow), `${width}: no horizontal overflow`);
    const boxes = await evaluate(`['best-selling-title','status-chart-title'].map(t=>{const r=document.querySelector('section[aria-labelledby="'+t+'"]').getBoundingClientRect();return [Math.round(r.top),Math.round(r.left),Math.round(r.width)];})`);
    const revenueBox = await evaluate(`(()=>{const r=document.querySelector('section[aria-labelledby="revenue-title"]').getBoundingClientRect(),m=document.querySelector('main .container-fluid, main').getBoundingClientRect();return [Math.round(r.width),Math.round(m.width)];})()`);
    if (width === 1440) check(boxes[0][0] === boxes[1][0] && boxes[1][1] > boxes[0][1] && revenueBox[0] > boxes[0][2] * 1.8, '1440: revenue chart full width; top 10 and status side by side');
    else check(boxes[1][0] > boxes[0][0] && boxes[0][1] === boxes[1][1] && Math.abs(boxes[0][2] - boxes[1][2]) <= 1, '390: top 10 and status stacked, same width');
    // Canvas text (axes, legend, centre total) must stand out from the card: contrast ≥ 4.5 (WCAG AA), computed
    // from the colours Chart.js really uses, after blending any transparency on the card background.
    const contrast = await evaluate(contrastOf);
    check(Object.values(contrast).every(r => r >= 4.5), `${width}: chart text readable on the card (contrast ${JSON.stringify(contrast)} ≥ 4.5)`);
    if (width === 1440) {
      // Theme switch while the page is open (AdminLTE follows the system setting): charts are recoloured.
      for (const theme of ['light', 'dark']) {
        await evaluate(`document.documentElement.setAttribute('data-bs-theme','${theme}')`); await delay(300);
        const c = await evaluate(contrastOf);
        check(Object.values(c).every(r => r >= 4.5) && await evaluate(`['chart-revenue','chart-best-selling','chart-status'].every(id=>Chart.getChart(id))`), `1440 ${theme} theme: charts redrawn, text readable (contrast ${JSON.stringify(c)})`);
      }
    }
    await shot(`48-tong-quan-${width}.png`);
  }

  await size(1440, 900);
  await go(range + 'month');
  // Revenue: chart data = table; y axis shortened money; tooltip has period, revenue, completed orders.
  const revenue = await evaluate(`(()=>{const c=Chart.getChart('chart-revenue');return {labels:c.data.labels,data:c.data.datasets[0].data,ticks:c.scales.y.ticks.map(t=>t.label),
    tip:[c.options.plugins.tooltip.callbacks.title([{label:c.data.labels[0],dataIndex:0}]),c.options.plugins.tooltip.callbacks.label({raw:c.data.datasets[0].data[0],dataIndex:0}),c.options.plugins.tooltip.callbacks.afterLabel({dataIndex:0})],
    table:${table('revenue-title')},money:c.data.datasets[0].data.map(v=>MotoPartsMoney.format(v))};})()`);
  check(revenue.labels.length > 12 && revenue.labels.every((l, i) => l === revenue.table[i][0] && revenue.money[i] === revenue.table[i][2]) && revenue.labels.every(l => /^\d{2}\/\d{4}$/.test(l)),
    `Revenue chart: ${revenue.labels.length} periods (mm/yyyy), amounts = table "${revenue.table[0][2]}"`);
  check(revenue.ticks.some(t => /\u00a0tr\u00a0₫$/.test(t)) && revenue.ticks.every(t => /(₫)$/.test(t)), 'Revenue axis: shortened money (' + revenue.ticks.slice(-2).join(', ') + ')');
  check(revenue.tip[0] === 'Kỳ: ' + revenue.table[0][0] && revenue.tip[1] === 'Doanh thu: ' + revenue.table[0][2] && revenue.tip[2] === 'Đơn hoàn thành: ' + revenue.table[0][1],
    'Revenue tooltip: ' + revenue.tip.join(' / '));
  // Top 10: data = table; long name cut on the axis, full in the tooltip; markup never runs.
  const best = await evaluate(`(()=>{const c=Chart.getChart('chart-best-selling');const cb=c.options.plugins.tooltip.callbacks;return {labels:c.data.labels,sold:c.data.datasets[0].data,
    ticks:c.scales.y.ticks.map(t=>t.label),axis:c.options.indexAxis,tips:c.data.labels.map((l,i)=>[cb.title([{dataIndex:i}]),cb.label({raw:c.data.datasets[0].data[i],dataIndex:i}),cb.afterLabel({dataIndex:i})]),
    table:${table('best-selling-title')}};})()`);
  check(best.axis === 'y' && best.labels.length === 10 && best.labels.every((l, i) => l === best.table[i][1] && String(best.sold[i]) === best.table[i][2]), 'Top 10: horizontal bars, names and quantities = table');
  const longIndex = best.labels.findIndex(l => l.startsWith('<img'));
  check(longIndex >= 0 && best.ticks[longIndex].length <= 22 && best.ticks[longIndex].endsWith('…') && best.tips[longIndex][0] === best.labels[longIndex],
    `Top 10: long name cut on the axis ("${best.ticks[longIndex]}"), full name in the tooltip`);
  check(best.tips.every((t, i) => t[1] === 'Đã bán: ' + best.table[i][2] && t[2] === 'Doanh thu: ' + best.table[i][3]), 'Top 10 tooltip: "Đã bán" and "Doanh thu" = table');
  check(await evaluate(`window.__p48xss===undefined && !document.querySelector('img[src="x"]') && !document.querySelector('main script:not([src]):not([type="application/json"])')`),
    'Product name with <img onerror> / <script>: shown as text only, never runs');
  // Status: data = table, Vietnamese labels, badge colours, total in the middle.
  const status = await evaluate(`(()=>{const c=Chart.getChart('chart-status');const css=n=>getComputedStyle(document.documentElement).getPropertyValue(n).trim();
    const badges=[...document.querySelectorAll('section[aria-labelledby="status-chart-title"] details tbody .badge')].map(b=>getComputedStyle(b).backgroundColor);
    const probe=document.createElement('span');document.body.append(probe);const rgb=v=>{probe.style.color=v;const r=getComputedStyle(probe).color;return r;};
    const out={type:c.config.type,labels:c.data.labels,data:c.data.datasets[0].data,colors:c.getDatasetMeta(0).data.map(e=>rgb(e.options.backgroundColor)),badges,table:${table('status-chart-title')},
      total:document.querySelector('section[aria-labelledby="status-chart-title"] tfoot th:last-child').textContent.trim(),legend:c.legend.legendItems.map(i=>i.text)};probe.remove();return out;})()`);
  check(status.type === 'doughnut' && status.labels.join('|') === 'Chờ xác nhận|Đã xác nhận|Đang giao hàng|Đã hoàn thành|Đã hủy' && status.legend.join('|') === status.labels.join('|'),
    'Status chart: doughnut, legend in Vietnamese');
  check(status.labels.every((l, i) => l === status.table[i][0] && String(status.data[i]) === status.table[i][1]) && String(status.data.reduce((a, b) => a + b, 0)) === status.total,
    `Status chart: counts = table, total ${status.total}`);
  check(status.colors.every((c, i) => c === status.badges[i]), 'Status colours = the status badge colours (' + status.colors.join(', ') + ')');
  // Colours really drawn (resolved on the bar elements), not only the ones written in the data.
  const bars = await evaluate(`(()=>{const probe=document.createElement('span');document.body.append(probe);const rgb=v=>{probe.style.color=v;return getComputedStyle(probe).color;};
    const css=n=>getComputedStyle(document.documentElement).getPropertyValue(n).trim();
    const drawn=id=>[...new Set(Chart.getChart(id).getDatasetMeta(0).data.map(e=>rgb(e.options.backgroundColor)))];
    const out={revenue:drawn('chart-revenue'),best:drawn('chart-best-selling'),info:rgb(css('--bs-info')),success:rgb(css('--bs-success'))};probe.remove();return out;})()`);
  check(bars.revenue.length === 1 && bars.revenue[0] === bars.info && bars.best.length === 1 && bars.best[0] === bars.success,
    `Bars drawn in the theme colours: revenue ${bars.revenue[0]} (info), top 10 ${bars.best[0]} (success)`);
  // The total is drawn in the middle of the ring (pixels there differ from the plain card background).
  check(await evaluate(`(()=>{const c=Chart.getChart('chart-status'),a=c.chartArea,ctx=c.ctx,r=window.devicePixelRatio||1;const cx=(a.left+a.right)/2*r,cy=(a.top+a.bottom)/2*r;
    const px=ctx.getImageData(cx-30,cy-24,60,24).data;let ink=0;for(let i=3;i<px.length;i+=4)if(px[i]>0)ink++;return ink>40;})()`), 'Status chart: total written in the middle of the ring');

  // Grouping changes the revenue axis labels.
  for (const [period, pattern, label] of [['day', /^\d{2}\/\d{2}\/\d{4}$/, 'dd/mm/yyyy'], ['year', /^\d{4}$/, 'yyyy'], ['month', /^\d{2}\/\d{4}$/, 'mm/yyyy']]) {
    await go(range + period);
    const labels = await evaluate(`Chart.getChart('chart-revenue').data.labels`);
    check(labels.length > 0 && labels.every(l => pattern.test(l)) && await evaluate(`Chart.getChart('chart-revenue').data.labels.join('|')===${table('revenue-title')}.map(r=>r[0]).join('|')`),
      `"Nhóm theo" ${period}: ${labels.length} labels ${label} (${labels.slice(0, 2).join(', ')}…)`);
  }
  // Empty range: sentence, no chart, no error.
  for (const [width, height] of [[1440, 900], [390, 844]]) {
    await size(width, height);
    await go('admin/index.php?from=01/01/2020&to=31/12/2020&period=day');
    check(await evaluate(`document.querySelectorAll('.dashboard-chart-empty').length===3 && [...document.querySelectorAll('.dashboard-chart-empty')].every(p=>p.textContent.trim()==='Chưa có dữ liệu trong khoảng thời gian này.') && !document.querySelector('canvas') && ${noOverflow}`),
      `${width}: empty range: "Chưa có dữ liệu trong khoảng thời gian này." ×3, no chart, no overflow`);
  }
  check(dialogs.length === 0, 'No browser dialog: ' + JSON.stringify(dialogs));
  check(problems.length === 0, 'No console error, warning or exception: ' + JSON.stringify(problems));
} finally {
  try { ws?.close(); } catch {}
  edge.kill(); await delay(500);
  await rm(profile, {recursive: true, force: true}).catch(() => {});
}
console.log(`Completed ${count} dashboard chart browser checks`);
