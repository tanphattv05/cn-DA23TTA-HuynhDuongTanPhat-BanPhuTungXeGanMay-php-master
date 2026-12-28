// Admin "Tổng quan" charts (phase 48), drawn with the local Chart.js 4 copy (assets/vendor/chartjs).
// Data comes only from the <script type="application/json"> blocks the Controller prepared; nothing here builds HTML.
// Product names reach Chart.js as plain text (canvas labels and tooltips), never as markup.
// Colours come from the page's Bootstrap variables, so the charts follow the dark / light Admin theme and the status
// colours match the status badges of the orders page (bg-warning, bg-primary, ...). AdminLTE sets data-bs-theme on
// <html> during DOMContentLoaded (after deferred scripts run), so the charts are drawn after that event, with every
// colour in their configuration (Chart.js keeps resolved colours, so a theme change redraws them).
(() => {
    'use strict';
    if (typeof Chart === 'undefined' || typeof MotoPartsMoney === 'undefined') return;

    const css = name => getComputedStyle(document.documentElement).getPropertyValue(name).trim();
    const read = id => {
        const node = document.getElementById(id);
        if (!node) return null;
        try { return JSON.parse(node.textContent); } catch { return null; }
    };
    // Every money / count text comes from money.js (the one money format of the website, phase 35).
    const money = value => MotoPartsMoney.format(value);
    const shortMoney = value => MotoPartsMoney.short(value); // axis ticks, e.g. 1,2 tr
    const integer = {format: value => MotoPartsMoney.integer(value)};
    const cut = (text, max) => (text.length > max ? text.slice(0, max - 1) + '…' : text);
    const canvas = id => document.getElementById(id);
    // Current theme colours. Small canvas text uses the full body colour (the 75 % "secondary" colour is too faint).
    const palette = () => ({
        text: css('--bs-body-color') || '#dee2e6',
        grid: css('--bs-border-color') || '#495057',
        surface: css('--bs-body-bg') || '#212529',
        token: name => css('--bs-' + name) || '#6c757d'
    });

    let charts = [];
    function build() {
        const p = palette();
        Chart.defaults.color = p.text;
        Chart.defaults.borderColor = p.grid;
        Chart.defaults.plugins.colors.enabled = false; // no automatic palette: every colour is set below
        Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
        Chart.defaults.maintainAspectRatio = false;
        Chart.defaults.responsive = true;
        Chart.defaults.plugins.tooltip.titleColor = '#fff';
        Chart.defaults.plugins.tooltip.bodyColor = '#fff';
        Chart.defaults.plugins.tooltip.backgroundColor = 'rgba(17, 20, 24, 0.95)';

        // (a) Doanh thu theo kỳ: columns; period labels already formatted by PHP (dd/mm/yyyy, mm/yyyy or yyyy).
        const revenue = read('chart-data-revenue');
        if (revenue && canvas('chart-revenue')) {
            const chart = new Chart(canvas('chart-revenue'), {
                type: 'bar',
                data: {labels: revenue.labels, datasets: [{label: 'Doanh thu', data: revenue.revenue, backgroundColor: p.token('info'), borderRadius: 4, maxBarThickness: 56}]},
                options: {
                    plugins: {legend: {display: false}, tooltip: {callbacks: {
                        title: items => 'Kỳ: ' + items[0].label,
                        label: item => 'Doanh thu: ' + money(item.raw),
                        afterLabel: item => 'Đơn hoàn thành: ' + integer.format(revenue.orders[item.dataIndex])
                    }}},
                    scales: {
                        x: {ticks: {color: p.text, maxRotation: 45, autoSkip: true}, grid: {display: false}},
                        y: {beginAtZero: true, ticks: {color: p.text, callback: value => shortMoney(value)}, grid: {color: p.grid}}
                    }
                }
            });
            charts.push(chart);
        }

        // (b) 10 sản phẩm bán chạy nhất: horizontal bars by quantity; long names shortened on the axis only.
        const best = read('chart-data-best-selling');
        if (best && canvas('chart-best-selling')) {
            const chart = new Chart(canvas('chart-best-selling'), {
                type: 'bar',
                data: {labels: best.names, datasets: [{label: 'Đã bán', data: best.sold, backgroundColor: p.token('success'), borderRadius: 4, maxBarThickness: 28}]},
                options: {
                    indexAxis: 'y',
                    plugins: {legend: {display: false}, tooltip: {callbacks: {
                        title: items => best.names[items[0].dataIndex],
                        label: item => 'Đã bán: ' + integer.format(item.raw),
                        afterLabel: item => 'Doanh thu: ' + money(best.revenue[item.dataIndex])
                    }}},
                    scales: {
                        x: {beginAtZero: true, ticks: {color: p.text, precision: 0}, grid: {color: p.grid}},
                        y: {ticks: {color: p.text, autoSkip: false, callback(value) { return cut(String(this.getLabelForValue(value)), 22); }}, grid: {display: false}}
                    }
                }
            });
            charts.push(chart);
        }

        // (c) Đơn hàng theo trạng thái: doughnut, total in the middle.
        const status = read('chart-data-status');
        if (status && canvas('chart-status')) {
            const centreTotal = {
                id: 'centreTotal',
                afterDraw(chart) {
                    const {ctx, chartArea} = chart;
                    const x = (chartArea.left + chartArea.right) / 2, y = (chartArea.top + chartArea.bottom) / 2;
                    ctx.save();
                    ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillStyle = p.text;
                    ctx.font = '700 1.6rem ' + Chart.defaults.font.family;
                    ctx.fillText(integer.format(status.total), x, y - 10);
                    ctx.font = '400 0.9rem ' + Chart.defaults.font.family;
                    ctx.fillText('đơn hàng', x, y + 16);
                    ctx.restore();
                }
            };
            const chart = new Chart(canvas('chart-status'), {
                type: 'doughnut',
                data: {labels: status.labels, datasets: [{data: status.counts, backgroundColor: status.colors.map(p.token), borderColor: p.surface, borderWidth: 2}]},
                options: {
                    cutout: '62%',
                    plugins: {
                        legend: {position: 'bottom', labels: {color: p.text, boxWidth: 14, padding: 12}},
                        tooltip: {callbacks: {label: item => item.label + ': ' + integer.format(item.raw) + ' đơn'}}
                    }
                },
                plugins: [centreTotal]
            });
            charts.push(chart);
        }
    }

    // Theme changed while the page is open: draw again with the new colours.
    function redraw() {
        for (const chart of charts) chart.destroy();
        charts = [];
        build();
    }

    // First drawing after DOMContentLoaded; only then watch the theme, so the first drawing happens once.
    function start() {
        build();
        new MutationObserver(redraw).observe(document.documentElement, {attributes: true, attributeFilter: ['data-bs-theme']});
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, {once: true});
    else start();
})();
