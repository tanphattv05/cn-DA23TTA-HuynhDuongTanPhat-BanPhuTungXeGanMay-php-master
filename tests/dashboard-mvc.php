<?php
if (PHP_SAPI !== 'cli' || !isset($app, $db, $testName) || !preg_match('/\Amotoparts_test_[a-f0-9]+\z/', $testName)) exit("Run isolated harness.\n");
$dashboardStart = $checks;
$originalCookie = $cookie;
$paths = ['backend/Models/Dashboard.php', 'backend/Controllers/Admin/DashboardController.php', 'frontend/Views/admin/dashboard/index.php'];
foreach (['admin', 'anonymous', 'customer'] as $actor) {
    $cookie = $actor === 'anonymous' ? $temp . '/anonymous-dashboard.txt' : $originalCookie;
    if ($actor !== 'anonymous') request('test-session.php?id=' . ($actor === 'admin' ? 1 : 2));
    foreach ($paths as $path) {
        [$status, $body] = request($path);
        check($status === 403 && $body === '', 'Dashboard internal file denied to ' . $actor . ': ' . $path);
    }
    [$status, , $headers] = request('admin/index.php');
    check($actor === 'admin' ? $status === 200 : ($actor === 'customer' ? $status === 403 : ($status === 302 && str_contains($headers, '/scr/pages/login.php'))), 'Dashboard authorization: ' . $actor);
}
$cookie = $originalCookie;
request('test-session.php?id=1');
function dashboard_cards(string $html): array {
    $values = [];
    foreach (customer_test_dom($html)->query('//div[contains(@class,"col-md-4")]//div[contains(@class,"card-body")]/h2') as $node) $values[] = trim($node->textContent);
    return $values;
}
$baseCounts = [];
foreach (['SELECT COUNT(*) FROM san_pham', 'SELECT COUNT(*) FROM danh_muc', "SELECT COUNT(*) FROM nguoi_dung WHERE role='customer'"] as $sql) {
    $baseCounts[] = (string) $db->query($sql)->fetch_row()[0];
}
// This final suite uses only the disposable test database; no real orders are touched.
check($db->query('SELECT DATABASE()')->fetch_row()[0] === $testName, 'Dashboard fixture connection is isolated');
$db->query('DELETE FROM chi_tiet_don_hang');
$db->query('DELETE FROM don_hang');
[$status, $html] = request('admin/index.php');
check($status === 200 && dashboard_cards($html) === array_merge($baseCounts, ['0','0','0 ₫']), 'Empty orders: all counters and zero revenue');
check(str_contains($html, 'Chưa có đơn hàng.') && !str_contains($html, 'order-detail.php?id='), 'Empty dashboard has message and no order links');
check(!str_contains($html, 'Sản phẩm cần nhập thêm') && !str_contains($html, 'Không có sản phẩm hết hàng hoặc sắp hết.') && str_contains($html, 'Sản phẩm hết hàng') && str_contains($html, 'Sản phẩm sắp hết (1–'), 'Dashboard has the two stock counters but no restock table');
fixture_order(null, 'cancelled', '999.00');
fixture_order(2, 'pending', '888.00');
$html = request('admin/index.php')[1];
check(dashboard_cards($html) === array_merge($baseCounts, ['2','1','0 ₫']), 'Pending and cancelled never contribute to revenue');
$db->query('DELETE FROM chi_tiet_don_hang');
$db->query('DELETE FROM don_hang');
$states = ['pending','confirmed','shipping','completed','cancelled'];
$labels = ['Chờ xác nhận','Đã xác nhận','Đang giao hàng','Đã hoàn thành','Đã hủy'];
$classes = ['bg-warning text-dark','bg-primary','bg-info text-dark','bg-success','bg-danger'];
$ids = [];
for ($i = 0; $i < 15; $i++) {
    $ids[] = fixture_order($i % 2 ? 2 : null, $states[$i % 5], (string)(100 * ($i + 1)));
}
// Dates deliberately oppose ID order.
$db->query("UPDATE don_hang SET created_at=DATE_SUB('2025-01-31 12:00:00', INTERVAL id DAY)");
$beforeOrders = $db->query('SELECT id,status,total FROM don_hang ORDER BY id')->fetch_all(MYSQLI_ASSOC);
$beforeStock = order_test_stock();
[$status, $html] = request('admin/index.php');
check($status === 200 && dashboard_cards($html) === array_merge($baseCounts, ['15','3','2.700 ₫']), 'Mixed states: counts and completed-only revenue are exact');
// Phase 36: revenue labels dd/mm/yyyy, mm/yyyy, yyyy; date boxes dd/mm/yyyy (default: this month up to today).
$periodLabels=static function(string $query): array { $labels=[]; foreach(customer_test_dom(request('admin/index.php?'.$query)[1])->query('//section[@aria-labelledby="revenue-title"]//tbody/tr/td[1]') as $td)$labels[]=trim($td->textContent); return $labels; };
$expectedLabels=static function(string $format) use ($db): array { return array_column($db->query("SELECT DATE_FORMAT(created_at,'".$format."') label, MIN(created_at) first FROM don_hang WHERE status='completed' AND created_at>='2020-01-01 00:00:00' AND created_at<='2025-12-31 23:59:59' GROUP BY label ORDER BY first")->fetch_all(MYSQLI_ASSOC),'label'); };
$dayLabels=$periodLabels('from=01/01/2020&to=31/12/2025&period=day');
check($dayLabels && $dayLabels===$expectedLabels('%d/%m/%Y'), 'Revenue by day labelled dd/mm/yyyy: '.implode(', ',$dayLabels));
check($periodLabels('from=01/01/2020&to=31/12/2025&period=month')===$expectedLabels('%m/%Y') && $periodLabels('from=2020-01-01&to=2025-12-31&period=year')===$expectedLabels('%Y'), 'Revenue by month mm/yyyy and by year yyyy (old yyyy-mm-dd link accepted)');
$dashboardDom=customer_test_dom(request('admin/index.php')[1]);
$today=new DateTimeImmutable('now',new DateTimeZone('Asia/Ho_Chi_Minh'));
check($dashboardDom->query('//input[@id="revenue-from"]')->item(0)?->getAttribute('value')===$today->format('01/m/Y') && $dashboardDom->query('//input[@id="revenue-to"]')->item(0)?->getAttribute('value')===$today->format('d/m/Y')
    && $dashboardDom->query('//input[@id="revenue-from" and @type="text" and @placeholder="dd/mm/yyyy"]')->length===1 && $dashboardDom->query('//input[@type="date" and not(@data-date-native)]')->length===0, 'Revenue date boxes default to this month up to today (Vietnam time), shown as dd/mm/yyyy');
$badRevenue=request('admin/index.php?from=31/02/2025&to=31/01/2025')[1];
check(str_contains($badRevenue,'Từ ngày không hợp lệ, nhập theo dạng dd/mm/yyyy.'), 'Revenue filter: invalid date message');
$dashboardScan=static function(string $html): bool {
    $doc=new DOMDocument();@$doc->loadHTML('<?xml encoding="UTF-8">'.$html);
    foreach(iterator_to_array($doc->getElementsByTagName('script')) as $node)$node->parentNode->removeChild($node);
    $text=$doc->textContent;
    if(preg_match('/\b\d{4}-\d{2}-\d{2}\b|\b\d{4}\/\d{2}\/\d{2}\b/',$text))return false;
    preg_match_all('/\b(\d{2})\/(\d{2})\/(\d{4})\b/',$text,$m,PREG_SET_ORDER);
    foreach($m as $d)if((int)$d[2]>12||(int)$d[1]>31)return false;
    $xp=new DOMXPath($doc);
    return $xp->query('//input[@type="date" and not(@data-date-native)]')->length===0;
};
foreach (['admin/index.php','admin/index.php?from=01/01/2020&to=31/12/2025&period=day','admin/customers.php','admin/customer-detail.php?id=2'] as $datePage) check($dashboardScan(request($datePage)[1]), 'Admin dates only as dd/mm/yyyy (HH:mm): '.$datePage);
// Phase 35: Admin pages show money only as "2.700 ₫" (no-break space): no VNĐ/VND/đ, no ",00"/".00", no plain space.
foreach (['admin/index.php','admin/orders.php','admin/order-detail.php?id='.$ids[0],'admin/products.php','admin/customers.php'] as $moneyPage) {
    [$moneyStatus,$moneyHtml]=request($moneyPage);
    check($moneyStatus===200 && preg_match('/\d\x{00A0}₫/u',$moneyHtml) && !preg_match('/VNĐ|VND|\d\s*đ(?!\p{L})|\d,\d{2}\s*₫|\d\.\d{2}\s*₫|,000\b|\d ₫/u',$moneyHtml),'Admin money format on '.$moneyPage);
}
$dom = customer_test_dom($html);
$links = [];
foreach ($dom->query('//tbody/tr/td/a[starts-with(@href,"order-detail.php")]') as $node) $links[] = $node->getAttribute('href');
$expectedIds = array_slice(array_reverse($ids), 0, 10);
check($links === array_map(fn($id) => 'order-detail.php?id=' . $id, $expectedIds), 'Exactly ten recent orders by ID descending, correct detail links');
foreach ($dom->query('//tbody/tr[td/a[starts-with(@href,"order-detail.php")]]') as $index => $row) {
    $stateIndex = (14 - $index) % 5;
    $badge = $dom->query('.//span', $row)->item(0);
    check(trim($badge->textContent) === $labels[$stateIndex] && $badge->getAttribute('class') === 'badge ' . $classes[$stateIndex], 'Recent order status label and color: row ' . $index);
}
check(str_contains($html, 'Recipient &lt;script&gt;test&lt;/script&gt;') && !str_contains($html, '<script>test</script>'), 'Dashboard escapes recipient HTML');
check(substr_count($html, 'class="nav-link active"') === 1 && preg_match('~href="[^"]+/admin/index.php"\s+class="nav-link active"~', $html), 'Only dashboard sidebar is active');
check($beforeOrders === $db->query('SELECT id,status,total FROM don_hang ORDER BY id')->fetch_all(MYSQLI_ASSOC) && $beforeStock === order_test_stock(), 'Dashboard read does not change orders or stock');
check(request('admin/' . $links[0])[0] === 200, 'Recent order link opens Admin detail');
$modelSource = file_get_contents($app . '/backend/Models/Dashboard.php');
check(!preg_match('/\b(INSERT|UPDATE|DELETE|REPLACE|ALTER|DROP)\b|password|\$_(GET|POST|SESSION)/', $modelSource), 'Dashboard model is read-only without request or password access');
check(!preg_match('/\b(SELECT|mysqli)\b/', file_get_contents($app . '/backend/Controllers/Admin/DashboardController.php')), 'Dashboard controller contains no SQL');
check(!preg_match('/\b(SELECT|mysqli)\b|\$_(GET|POST|SESSION)/', file_get_contents($app . '/frontend/Views/admin/dashboard/index.php')), 'Dashboard view contains no SQL or request handling');
check(str_contains(file_get_contents($app . '/admin/index.php'), 'DashboardController') && strlen(file_get_contents($app . '/admin/index.php')) < 250, 'Legacy dashboard URL is thin entry');
// Simulate query failure only in the disposable database, restore immediately.
$db->query('RENAME TABLE don_hang TO dashboard_orders_unavailable');
try {
    [$status, $html] = request('admin/index.php');
    check($status === 503 && str_contains($html, 'Không thể tải tổng quan') && str_contains($html, 'app-sidebar') && !str_contains($html, $testName), 'DB failure uses layout and generic message');
} finally {
    $db->query('RENAME TABLE dashboard_orders_unavailable TO don_hang');
}
echo 'Dashboard checks completed: ' . ($checks - $dashboardStart) . PHP_EOL;
