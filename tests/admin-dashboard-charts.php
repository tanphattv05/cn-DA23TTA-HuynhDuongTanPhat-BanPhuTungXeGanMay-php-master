<?php
// CLI only (phase 48): charts on the Admin "Tổng quan" page (local Chart.js 4).
// Revenue per period (bar), top 10 products (horizontal bar), orders per status (doughnut); each chart's numbers equal
// its "Xem bảng số liệu" table and direct SQL on the test database. Data reaches the browser only as JSON blocks
// (hex-escaped); the drawing script is a separate file; Chart.js is a local file loaded on this page only.
// Copies PHP sources and table schemas into a random test database; never writes to the live database.
// Run: php tests/admin-dashboard-charts.php --isolated [--browser]
if (PHP_SAPI !== 'cli' || !in_array('--isolated', $argv, true)) {
    exit("Run: php tests/admin-dashboard-charts.php --isolated [--browser]\n");
}
$browser = in_array('--browser', $argv, true);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$root = dirname(__DIR__);
define('MOTOPARTS_MVC_ENTRY', true);
require $root . '/scr/backend/bootstrap.php'; // autoload for the Dashboard model checks
require $root . '/scr/backend/config/database.php';
$live = $conn;
$testName = 'motoparts_test_' . bin2hex(random_bytes(6));
$temp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $testName;
$project = 'cn-DA23TTA-HuynhDuongTanPhat-BanPhuTungXeGanMay-php-master';
$app = $temp . '/' . $project . '/scr';
$server = null; $created = false; $checks = 0;
const CHART_JS_SHA384 = 'jb8JQMbMoBUzgWatfe6COACi2ljcDdZQ2OxczGA3bGNeWe+6DChMTBJemed7ZnvJ'; // chart.js@4.5.1 dist/chart.umd.min.js (npm tarball, integrity checked)
const XSS_NAME = '<img src=x onerror=window.__p48xss=1><script>window.__p48xss=1</script> Bugi NGK Iridium siêu bền cho xe tay ga đời mới';
const QUOTE_NAME = 'Nhớt "Motul" & Castrol \'Power1\'';
function check($condition, $label) {
    global $checks;
    if (!$condition) throw new RuntimeException('FAIL: ' . $label);
    $checks++;
    echo "PASS: $label\n";
}
function request($path) {
    global $port, $project, $cookie;
    $ch = curl_init('http://127.0.0.1:' . $port . '/' . $project . '/scr/' . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEFILE => $cookie, CURLOPT_COOKIEJAR => $cookie, CURLOPT_TIMEOUT => 15]);
    $raw = curl_exec($ch);
    if ($raw === false) throw new RuntimeException(curl_error($ch));
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE); $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    return [$status, substr($raw, $headerSize)];
}
function xpath(string $html): DOMXPath { $d = new DOMDocument(); @$d->loadHTML('<?xml encoding="utf-8"?>' . $html); return new DOMXPath($d); }
// JSON block of one chart, decoded; null when absent.
function chart_json(DOMXPath $x, string $id): ?array {
    $node = $x->query('//script[@type="application/json" and @id="' . $id . '"]')->item(0);
    return $node ? json_decode($node->textContent, true, 512, JSON_THROW_ON_ERROR) : null;
}
// Rows of the "Xem bảng số liệu" table inside the section, as trimmed cell texts.
function table_rows(DOMXPath $x, string $sectionTitleId): array {
    $rows = [];
    foreach ($x->query('//section[@aria-labelledby="' . $sectionTitleId . '"]//details//tbody/tr') as $tr) {
        $rows[] = array_map(static fn($td) => trim(preg_replace('/[ 	
]+/', ' ', $td->textContent), " 	
") /* keeps the no-break space of '350.000 ₫' */, iterator_to_array($x->query('./td', $tr)));
    }
    return $rows;
}
$money = static fn($value) => number_format(round((float) $value, 0, PHP_ROUND_HALF_UP), 0, ',', '.') . "\u{a0}₫";
try {
    $live->query("CREATE DATABASE `$testName` CHARACTER SET utf8mb4"); $created = true;
    $db = new mysqli($host, $username, $password, $testName); $db->set_charset('utf8mb4');
    $db->query('SET FOREIGN_KEY_CHECKS=0');
    foreach ($live->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetch_all() as [$table]) {
        $db->query(preg_replace('/AUTO_INCREMENT=\d+/', 'AUTO_INCREMENT=1', $live->query('SHOW CREATE TABLE `' . $table . '`')->fetch_row()[1]));
    }
    $db->query('SET FOREIGN_KEY_CHECKS=1');
    // ---- Fixture: 12 products (one with markup in its name), ~70 orders over 2025–2026 in every status.
    $db->query("INSERT INTO danh_muc (id,name,description) VALUES (1,'Phụ tùng','Thử')");
    $db->query("INSERT INTO nguoi_dung (id,fullname,email,password,phone,role) VALUES (1,'Quản trị viên','quantri@vidu.vn','unused','0900000001','admin'),(2,'Khách thử','khach@vidu.vn','unused','0900000002','customer')");
    $names = [1 => XSS_NAME, 2 => QUOTE_NAME];
    for ($i = 3; $i <= 12; $i++) $names[$i] = sprintf('Sản phẩm thử %02d', $i);
    $insertProduct = $db->prepare('INSERT INTO san_pham (id,category_id,name,price,stock) VALUES (?,1,?,?,50)');
    foreach ($names as $id => $name) { $price = 50000 + $id * 15000; $insertProduct->bind_param('isd', $id, $name, $price); $insertProduct->execute(); }
    mt_srand(48);
    $statuses = ['completed', 'completed', 'completed', 'pending', 'confirmed', 'shipping', 'cancelled', 'completed'];
    $insertOrder = $db->prepare("INSERT INTO don_hang (user_id,fullname,phone,address,total,status,created_at) VALUES (2,'Khách thử','0900000002','Địa chỉ thử',?,?,?)");
    $insertDetail = $db->prepare('INSERT INTO chi_tiet_don_hang (order_id,product_id,quantity,price) VALUES (?,?,?,?)');
    for ($n = 0; $n < 70; $n++) {
        $day = (new DateTimeImmutable('2025-01-03 09:15:00'))->modify('+' . ($n * 9 + mt_rand(0, 5)) . ' days')->modify('+' . mt_rand(0, 600) . ' minutes');
        $status = $statuses[$n % count($statuses)];
        $items = [];
        foreach ((array) array_rand($names, mt_rand(1, 3)) as $productId) $items[] = [$productId, mt_rand(1, 6), 50000 + $productId * 15000 + mt_rand(0, 9) * 1000];
        $total = array_sum(array_map(static fn($item) => $item[1] * $item[2], $items)) + 30000; // + shipping, stored total
        $when = $day->format('Y-m-d H:i:s');
        $insertOrder->bind_param('dss', $total, $status, $when); $insertOrder->execute();
        $orderId = $db->insert_id;
        foreach ($items as [$productId, $quantity, $price]) { $insertDetail->bind_param('iiid', $orderId, $productId, $quantity, $price); $insertDetail->execute(); }
    }
    // Two orders on the very edges of the range, to check the inclusive bounds.
    foreach ([['2025-01-01 00:00:00', 'completed'], ['2026-11-30 23:59:59', 'cancelled']] as [$when, $status]) { $total = 99000; $insertOrder->bind_param('dss', $total, $status, $when); $insertOrder->execute(); }

    // ---- Copy of the PHP application (+ assets for --browser) with its own database config.
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/scr', FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        $path = str_replace('\\', '/', $file->getPathname());
        if (str_contains($path, '/assets/images/products/')) continue;
        if (!$browser && $file->getExtension() !== 'php' && !str_contains($path, '/assets/js/') && !str_contains($path, '/vendor/chartjs/')) continue;
        $target = $app . '/' . substr($file->getPathname(), strlen($root . '/scr') + 1);
        if (!is_dir(dirname($target))) mkdir(dirname($target), 0777, true);
        copy($file->getPathname(), $target);
    }
    @mkdir($app . '/assets/images/products', 0777, true);
    file_put_contents($app . '/backend/config/database.php', "<?php if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; } mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); \$conn = new mysqli("
        . var_export($host, true) . ',' . var_export($username, true) . ',' . var_export($password, true) . ',' . var_export($testName, true) . "); \$conn->set_charset('utf8mb4');");
    // Sign-in fixture (temporary copy only); the empty icon stops Edge asking for /favicon.ico outside the app.
    file_put_contents($app . '/p48-session.php', '<?php session_start(); $_SESSION["user"] = ["id" => (int) $_GET["id"]]; ?><!doctype html><html lang="vi"><head><meta charset="utf-8"><link rel="icon" href="data:,"><title>Đăng nhập thử</title></head><body></body></html>');
    $cookie = $temp . '/cookies.txt';
    $socket = stream_socket_server('tcp://127.0.0.1:0'); $port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1); fclose($socket);
    $server = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $temp], [0 => ['pipe', 'r'], 1 => ['file', $temp . '/server.log', 'a'], 2 => ['file', $temp . '/server.log', 'a']], $pipes);
    if (!is_resource($server)) throw new RuntimeException('Cannot start isolated PHP server.');
    fclose($pipes[0]);
    for ($attempt = 0; $attempt < 40; $attempt++) { $probe = @fsockopen('127.0.0.1', $port); if ($probe) { fclose($probe); break; } usleep(100000); }

    // ---- A. Library: local Chart.js 4.5.1 with its licence.
    $chartFile = $root . '/scr/assets/vendor/chartjs/chart.umd.min.js';
    check(is_file($chartFile) && base64_encode(hash_file('sha384', $chartFile, true)) === CHART_JS_SHA384 && str_contains(file_get_contents($chartFile, false, null, 0, 120), 'Chart.js v4.5.1'),
        'A: scr/assets/vendor/chartjs/chart.umd.min.js is the official Chart.js v4.5.1 file (sha384)');
    check(str_contains((string) @file_get_contents($root . '/scr/assets/vendor/chartjs/LICENSE'), 'The MIT License (MIT)') && str_contains((string) @file_get_contents($root . '/scr/assets/vendor/chartjs/LICENSE'), 'Chart.js Contributors'),
        'A: the MIT LICENSE of Chart.js sits next to it');

    // ---- B. Access: Admin only.
    check(request('admin/index.php')[0] === 302, 'B: guest is sent to sign in (302)');
    request('p48-session.php?id=2'); check(request('admin/index.php')[0] === 403, 'B: customer is refused (403)');
    request('p48-session.php?id=1');

    // ---- C. Charts for a range with data, grouped by month.
    $from = '2025-01-01'; $to = '2026-11-30';
    [$status, $html] = request('admin/index.php?from=01/01/2025&to=30/11/2026&period=month');
    $x = xpath($html);
    check($status === 200 && $x->query('//canvas[@id="chart-revenue"]')->length === 1 && $x->query('//canvas[@id="chart-best-selling"]')->length === 1 && $x->query('//canvas[@id="chart-status"]')->length === 1,
        'C: the three charts are on the page (revenue, top 10, status)');
    $titles = array_map(static fn($n) => trim($n->textContent), iterator_to_array($x->query('//section//h2')));
    check(array_slice($titles, 0, 3) === ['Doanh thu theo kỳ', '10 sản phẩm bán chạy nhất', 'Đơn hàng theo trạng thái'], 'C: section titles in Vietnamese: ' . implode(' / ', array_slice($titles, 0, 3)));
    check($x->query('//form[@action="index.php"]//input[@name="from"]')->length === 1 && $x->query('//form[@action="index.php"]//input[@name="to"]')->length === 1
        && $x->query('//select[@name="period"]/option')->length === 3 && str_contains($html, '>Xem báo cáo</button>'), 'C: filter "Từ ngày", "Đến ngày", "Nhóm theo", "Xem báo cáo" kept');
    check($x->query('//details/summary[normalize-space()="Xem bảng số liệu"]')->length === 3, 'C: each chart has its "Xem bảng số liệu" table');
    check(!str_contains($html, 'Biểu đồ tương đối') && $x->query('//progress')->length === 0, 'C: old "Biểu đồ tương đối" column removed');
    // Revenue: JSON == SQL == table.
    $sql = $db->query("SELECT DATE_FORMAT(created_at,'%Y-%m') AS p, COUNT(*) AS c, SUM(total) AS r FROM don_hang WHERE status='completed' AND created_at>='$from 00:00:00' AND created_at<='$to 23:59:59' GROUP BY p ORDER BY p")->fetch_all(MYSQLI_ASSOC);
    $revenue = chart_json($x, 'chart-data-revenue');
    // json_encode writes 3801000.0 as 3801000: compare amounts as numbers.
    if ($revenue) $revenue['revenue'] = array_map('floatval', $revenue['revenue']);
    check($revenue && count($sql) > 12 && $revenue['labels'] === array_map(static fn($r) => substr($r['p'], 5, 2) . '/' . substr($r['p'], 0, 4), $sql)
        && $revenue['orders'] === array_map('intval', array_column($sql, 'c')) && $revenue['revenue'] === array_map(static fn($r) => round((float) $r['r'], 2), $sql),
        'C: revenue chart data = SQL per month (' . count($sql) . ' months, labels mm/yyyy)');
    $total = (float) $db->query("SELECT SUM(total) FROM don_hang WHERE status='completed' AND created_at>='$from 00:00:00' AND created_at<='$to 23:59:59'")->fetch_row()[0];
    check(abs(array_sum($revenue['revenue']) - $total) < 0.001 && str_contains($html, 'Tổng doanh thu: <strong>' . $money($total) . '</strong>'), 'C: revenue chart sum = SQL total = summary line (' . $money($total) . ')');
    check(table_rows($x, 'revenue-title') === array_map(static fn($l, $c, $r) => [$l, (string) $c, $money($r)], $revenue['labels'], $revenue['orders'], $revenue['revenue']), 'C: revenue chart = its table (period, orders, money)');
    // Top 10: JSON == SQL == table.
    $top = $db->query("SELECT od.product_id, p.name, SUM(od.quantity) AS sold, SUM(od.quantity*od.price) AS revenue FROM chi_tiet_don_hang od JOIN don_hang o ON o.id=od.order_id LEFT JOIN san_pham p ON p.id=od.product_id
        WHERE o.status='completed' AND o.created_at>='$from 00:00:00' AND o.created_at<='$to 23:59:59' GROUP BY od.product_id, p.name ORDER BY sold DESC, revenue DESC, od.product_id ASC LIMIT 10")->fetch_all(MYSQLI_ASSOC);
    $best = chart_json($x, 'chart-data-best-selling');
    if ($best) $best['revenue'] = array_map('floatval', $best['revenue']);
    check($best && count($top) === 10 && $best['names'] === array_column($top, 'name') && $best['sold'] === array_map('intval', array_column($top, 'sold'))
        && $best['revenue'] === array_map(static fn($r) => round((float) $r, 2), array_column($top, 'revenue')), 'C: top 10 chart data = SQL (names, sold, revenue)');
    check(table_rows($x, 'best-selling-title') === array_map(static fn($i) => [(string) ($i + 1), $best['names'][$i], (string) $best['sold'][$i], $money($best['revenue'][$i])], array_keys($best['names'])), 'C: top 10 chart = its table');
    // Status: JSON == SQL (every status, by order date) == table.
    $byStatus = array_column($db->query("SELECT status, COUNT(*) AS c FROM don_hang WHERE created_at>='$from 00:00:00' AND created_at<='$to 23:59:59' GROUP BY status")->fetch_all(MYSQLI_ASSOC), 'c', 'status');
    $statusData = chart_json($x, 'chart-data-status');
    check($statusData && $statusData['keys'] === ['pending', 'confirmed', 'shipping', 'completed', 'cancelled']
        && $statusData['labels'] === ['Chờ xác nhận', 'Đã xác nhận', 'Đang giao hàng', 'Đã hoàn thành', 'Đã hủy']
        && $statusData['counts'] === array_map(static fn($k) => (int) ($byStatus[$k] ?? 0), $statusData['keys']) && min($statusData['counts']) > 0,
        'C: status chart = SQL count per status, Vietnamese labels (' . implode(', ', $statusData['counts'] ?? []) . ')');
    check($statusData['total'] === array_sum($statusData['counts']) && $statusData['total'] === (int) $db->query("SELECT COUNT(*) FROM don_hang WHERE created_at>='$from 00:00:00' AND created_at<='$to 23:59:59'")->fetch_row()[0],
        'C: centre total = all orders in the range (' . $statusData['total'] . ', both edge days included)');
    check($statusData['colors'] === ['warning', 'primary', 'info', 'success', 'danger'], 'C: status colours = the badge colours of the orders page (bg-warning, bg-primary, bg-info, bg-success, bg-danger)');
    check(table_rows($x, 'status-chart-title') === array_map(static fn($l, $c) => [$l, (string) $c], $statusData['labels'], $statusData['counts'])
        && trim($x->query('//section[@aria-labelledby="status-chart-title"]//tfoot//th[2]')->item(0)->textContent) === (string) $statusData['total'], 'C: status chart = its table (with "Tổng")');
    $model = new \MotoParts\App\Models\Dashboard($db);
    check($model->statusCounts($from, $to) === array_combine($statusData['keys'], $statusData['counts']) && $model->statusCounts('2020-01-01', '2020-12-31') === array_fill_keys($statusData['keys'], 0),
        'C: Model statusCounts(): every status in label order, 0 when none (prepared statement)');

    // ---- D. Safety of the data path.
    check(!str_contains($html, '<script>window.__p48xss') && !str_contains($html, '<img src=x') && in_array(XSS_NAME, $best['names'], true) && in_array(QUOTE_NAME, $best['names'], true),
        'D: product names with markup / quotes reach the page only escaped, and decode back to the exact name');
    $blocks = []; foreach ($x->query('//script[@type="application/json"]') as $node) $blocks[] = $node->textContent;
    // Inside JSON strings a quote is \u0022 (JSON_HEX_QUOT); the only raw " left are the JSON syntax itself.
    $esc = static fn(string $hex) => chr(92) . 'u' . $hex; // builds the 6-character escape, e.g. \u003C
    check(count($blocks) === 3 && !array_filter($blocks, static fn($b) => preg_match('/[<>&\']/', $b)) && str_contains(implode('', $blocks), $esc('003C') . 'script' . $esc('003E')) && str_contains(implode('', $blocks), $esc('0022') . 'Motul' . $esc('0022')),
        'D: the 3 JSON blocks contain no raw <, >, & or apostrophe (hex escapes \u003C, \u0026, \u0027, \u0022 instead)');
    $inline = [];
    foreach ($x->query('//script') as $node) if (!$node->getAttribute('src') && $node->getAttribute('type') !== 'application/json') $inline[] = substr(trim($node->textContent), 0, 40);
    check(!$inline, 'D: no inline script that runs code on the page' . ($inline ? ': ' . implode(' | ', $inline) : ''));
    $view = file_get_contents($root . '/scr/frontend/Views/admin/dashboard/index.php');
    check(substr_count($view, 'JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT') === 3 && !preg_match('/\b(SELECT|mysqli)\b|\$_(GET|POST)/', $view), 'D: View: json_encode with the 4 HEX flags for each chart, no SQL');
    $js = file_get_contents($root . '/scr/assets/js/admin-dashboard-charts.js');
    check(!preg_match('/innerHTML|outerHTML|insertAdjacentHTML|document\.write|\beval\(|new Function/', $js) && str_contains($js, 'JSON.parse(node.textContent)'), 'D: chart script reads JSON with JSON.parse and never builds HTML');
    $scripts = []; foreach ($x->query('//script[@src]') as $node) $scripts[] = $node;
    $srcs = array_map(static fn($n) => $n->getAttribute('src'), $scripts);
    $chartTags = array_values(array_filter($scripts, static fn($n) => preg_match('~/assets/(js/money\.js|vendor/chartjs/chart\.umd\.min\.js|js/admin-dashboard-charts\.js)\?v=~', $n->getAttribute('src'))));
    check(count($chartTags) === 3 && !array_filter($chartTags, static fn($n) => !$n->hasAttribute('defer')) && preg_match('~/chartjs/chart\.umd\.min\.js.*admin-dashboard-charts\.js~s', implode(' ', $srcs))
        && !array_filter($srcs, static fn($s) => preg_match('~^(https?:)?//~', $s)), 'D: money.js, Chart.js, chart script loaded with defer, local, in that order; no CDN');
    foreach (['admin/orders.php', 'admin/products.php', 'admin/vehicles.php', 'admin/customers.php'] as $other) {
        $page = request($other)[1]; if (str_contains($page, 'chart.umd.min.js') || str_contains($page, 'admin-dashboard-charts.js')) { check(false, 'D: Chart.js only on Tổng quan, found on ' . $other); }
    }
    check(true, 'D: Chart.js and the chart script are not loaded on other Admin pages (orders, products, vehicles, customers)');

    // ---- E. Grouping by day / year changes the revenue labels.
    $labelsFor = static function (string $period) { return chart_json(xpath(request('admin/index.php?from=01/01/2025&to=30/11/2026&period=' . $period)[1]), 'chart-data-revenue')['labels']; };
    $dayLabels = $labelsFor('day'); $yearLabels = $labelsFor('year');
    $sqlDays = (int) $db->query("SELECT COUNT(DISTINCT DATE(created_at)) FROM don_hang WHERE status='completed' AND created_at>='$from 00:00:00' AND created_at<='$to 23:59:59'")->fetch_row()[0];
    check(count($dayLabels) === $sqlDays && !array_filter($dayLabels, static fn($l) => !preg_match('~^\d{2}/\d{2}/\d{4}$~', $l)) && $dayLabels[0] === '01/01/2025', 'E: "Ngày": labels dd/mm/yyyy (' . count($dayLabels) . ' days, first 01/01/2025)');
    check($yearLabels === ['2025', '2026'], 'E: "Năm": labels yyyy (2025, 2026)');
    check(!array_filter($revenue['labels'], static fn($l) => !preg_match('~^\d{2}/\d{4}$~', $l)), 'E: "Tháng": labels mm/yyyy');

    // ---- F. Empty range: the sentence instead of each chart.
    $emptyHtml = request('admin/index.php?from=01/01/2020&to=31/12/2020&period=day')[1]; $ex = xpath($emptyHtml);
    check(substr_count($emptyHtml, 'Chưa có dữ liệu trong khoảng thời gian này.') === 3 && $ex->query('//canvas')->length === 0 && $ex->query('//script[@type="application/json"]')->length === 0,
        'F: range without orders: "Chưa có dữ liệu trong khoảng thời gian này." for the 3 charts, no canvas, no data block');
    $bad = request('admin/index.php?from=31/12/2026&to=01/01/2025')[1];
    check(str_contains($bad, 'Từ ngày không được lớn hơn đến ngày.') && xpath($bad)->query('//canvas')->length === 0, 'F: invalid range: filter error, no chart');

    if ($browser) {
        putenv('MOTOPARTS_UI_BASE_URL=http://127.0.0.1:' . $port . '/' . $project . '/scr/');
        passthru('node ' . escapeshellarg($root . '/tests/admin-dashboard-charts-browser.mjs'), $exit);
        check($exit === 0, 'Browser checks (dashboard charts)');
    }
    echo "Completed $checks dashboard chart checks. Live database untouched.\n";
} finally {
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
    if ($created) $live->query("DROP DATABASE `$testName`");
    $resolved = realpath($temp); $tempRoot = realpath(sys_get_temp_dir());
    if ($resolved && dirname($resolved) === $tempRoot && basename($resolved) === $testName) {
        $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($resolved, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($items as $item) { $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname()); }
        rmdir($resolved);
    }
}
