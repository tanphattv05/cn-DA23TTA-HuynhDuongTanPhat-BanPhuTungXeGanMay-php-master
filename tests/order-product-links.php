<?php
// CLI only (phase 42): on the order detail pages a product still in the shop is a link (customer: photo and name
// to product-detail.php; Admin: name to product-form.php); a deleted product has no link. Builds an isolated copy
// (all tables from the live schema, fixture rows, temporary scr copy, PHP built-in server); never writes to the
// live database. Run: php tests/order-product-links.php --isolated [--browser]
if (PHP_SAPI !== 'cli' || !in_array('--isolated', $argv, true)) {
    exit("Run: php tests/order-product-links.php --isolated [--browser]\n");
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$root = dirname(__DIR__);
define('MOTOPARTS_MVC_ENTRY', true); require $root . '/scr/backend/config/database.php';
$live = $conn;
$testName = 'motoparts_test_' . bin2hex(random_bytes(6));
$temp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $testName;
$project = 'cn-DA23TTA-HuynhDuongTanPhat-BanPhuTungXeGanMay-php-master';
$app = $temp . '/' . $project . '/scr';
$server = null;
$created = false;
$checks = 0;
function check($condition, $label) {
    global $checks;
    if (!$condition) throw new RuntimeException('FAIL: ' . $label);
    $checks++;
    echo "PASS: $label\n";
}
function request($path, $data = null) {
    global $port, $project, $cookie;
    $ch = curl_init('http://127.0.0.1:' . $port . '/' . $project . '/scr/' . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true,
        CURLOPT_COOKIEFILE => $cookie, CURLOPT_COOKIEJAR => $cookie, CURLOPT_TIMEOUT => 15]);
    if ($data !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    $raw = curl_exec($ch);
    if ($raw === false) throw new RuntimeException(curl_error($ch));
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    return [$status, substr($raw, $headerSize), substr($raw, 0, $headerSize)];
}
function dom(string $html): DOMXPath { $doc = new DOMDocument(); @$doc->loadHTML('<?xml encoding="UTF-8">' . $html); return new DOMXPath($doc); }
// ASCII whitespace only: the no-break space inside a price ("123.456 ₫") is kept.
function text(?DOMNode $node): string { return $node ? trim(preg_replace('/[ \t\r\n]+/', ' ', $node->textContent), " \t\r\n") : ''; }
const SPECIAL = 'Bugi NGK <b>Iridium</b> & "Xịn"';
const RENAMED = 'Nhớt Motul 3100 (tên mới)';
try {
    $live->query("CREATE DATABASE `$testName` CHARACTER SET utf8mb4");
    $created = true;
    $db = new mysqli($host, $username, $password, $testName);
    $db->set_charset('utf8mb4');
    $db->query('SET FOREIGN_KEY_CHECKS=0');
    foreach (array_column($live->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetch_all(), 0) as $table) {
        $db->query(preg_replace('/AUTO_INCREMENT=\d+/', '', $live->query("SHOW CREATE TABLE `$table`")->fetch_row()[1]));
    }
    $db->query('SET FOREIGN_KEY_CHECKS=1');
    $photos = array_slice(array_values(array_filter(scandir($root . '/scr/assets/images/products'), static fn($f) => preg_match('/\.(jpe?g|png|webp)$/i', $f))), 0, 3);
    $db->query("INSERT INTO danh_muc (id,name,description) VALUES (1,'Phụ tùng','Thử')");
    $db->query("INSERT INTO nguoi_dung (id,fullname,email,password,phone,role) VALUES (1,'Quản trị viên','quantri@vidu.vn','unused','0900000001','admin'),(2,'Khách thử','khach@vidu.vn','unused','0900000002','customer'),(3,'Khách khác','khac@vidu.vn','unused','0900000003','customer')");
    $insert = $db->prepare('INSERT INTO san_pham (id,category_id,name,price,image,brand,stock,description) VALUES (?,1,?,?,?,?,5,?)');
    foreach ([[1, SPECIAL, 150000, $photos[0] ?? ''], [2, 'Nhớt Motul 3100', 120000, $photos[1] ?? ''], [3, 'Lốp xe của khách khác', 450000, $photos[2] ?? '']] as [$id, $name, $price, $image]) {
        $brand = 'Hãng'; $description = 'Mô tả';
        $insert->bind_param('isdsss', $id, $name, $price, $image, $brand, $description); $insert->execute();
    }
    $db->query("INSERT INTO don_hang (id,user_id,fullname,phone,address,note,total,status,created_at) VALUES (1,2,'Khách thử','0900000002','12 Lê Lợi','',470000,'completed','2026-11-10 09:00:00'),(2,3,'Khách khác','0900000003','5 Hai Bà Trưng','',450000,'pending','2026-11-11 09:00:00')");
    $db->query("INSERT INTO chi_tiet_don_hang (order_id,product_id,quantity,price) VALUES (1,1,2,150000),(1,2,1,120000),(2,3,1,450000)");
    // A product deleted from the shop (legacy orphan line; only in the test database, schema unchanged).
    $db->query('SET FOREIGN_KEY_CHECKS=0');
    $db->query('INSERT INTO chi_tiet_don_hang (order_id,product_id,quantity,price) VALUES (1,999999,1,50000)');
    $db->query('SET FOREIGN_KEY_CHECKS=1');
    // Renamed and repriced after the purchase: the line keeps the saved price.
    $db->query("UPDATE san_pham SET name='" . $db->real_escape_string(RENAMED) . "', price=200000 WHERE id=2");
    mkdir($app, 0777, true);
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/scr', FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) as $item) {
        $target = $app . '/' . substr($item->getPathname(), strlen($root . '/scr') + 1);
        if ($item->isDir()) { if (!is_dir($target)) mkdir($target, 0777, true); continue; }
        if (str_contains($item->getPathname(), DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'products' . DIRECTORY_SEPARATOR) && !in_array($item->getFilename(), $photos, true)) continue;
        if (!is_dir(dirname($target))) mkdir(dirname($target), 0777, true);
        copy($item->getPathname(), $target);
    }
    file_put_contents($app . '/backend/config/database.php', "<?php if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; } mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); \$conn = new mysqli("
        . var_export($host, true) . ',' . var_export($username, true) . ',' . var_export($password, true) . ',' . var_export($testName, true) . "); \$conn->set_charset('utf8mb4');");
    // Session fixture (temporary copy only): ?id=N signs user N in; ?id=0 is a guest.
    file_put_contents($app . '/p42-session.php', '<?php session_start(); $id = (int) ($_GET["id"] ?? 0); $_SESSION = $id ? ["user" => ["id" => $id], "cart_owner" => $id, "cart" => []] : []; echo "ok";');
    $cookie = $temp . '/cookies.txt';
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
    fclose($socket);
    $server = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $temp], [0 => ['pipe', 'r'], 1 => ['file', $temp . '/server.log', 'a'], 2 => ['file', $temp . '/server.log', 'a']], $pipes);
    if (!is_resource($server)) throw new RuntimeException('Cannot start isolated PHP server.');
    fclose($pipes[0]);
    for ($attempt = 0; $attempt < 40; $attempt++) { $probe = @fsockopen('127.0.0.1', $port); if ($probe) { fclose($probe); break; } usleep(100000); }

    // ---- Customer order detail.
    request('p42-session.php?id=2');
    [$status, $html] = request('pages/order-detail.php?id=1');
    $x = dom($html);
    $lines = $x->query('//main//div[contains(@class,"order-line")]');
    check($status === 200 && $lines->length === 3, 'Customer order #1: 3 product lines');
    $line = static fn(int $index) => $lines->item($index);
    $links = static function (DOMNode $row) use ($x): array { $all = []; foreach ($x->query('.//a', $row) as $a) $all[] = [$a->getAttribute('class'), $a->getAttribute('href'), $a->getAttribute('aria-label')]; return $all; };
    $first = $line(0);
    check($links($first) === [['order-line-image-link', 'product-detail.php?id=1', 'Xem sản phẩm ' . SPECIAL], ['order-line-name', 'product-detail.php?id=1', 'Xem sản phẩm ' . SPECIAL]]
        && text($x->query('.//a[@class="order-line-name"]', $first)->item(0)) === SPECIAL && $x->query('.//a[@class="order-line-name"]/parent::strong', $first)->length === 1
        && $x->query('.//a[@class="order-line-image-link"]/img[contains(@class,"line-image")]', $first)->length === 1,
        'Line 1: photo and name link to product-detail.php?id=1 with aria-label "Xem sản phẩm <tên>"; name still bold');
    check(str_contains($html, 'aria-label="Xem sản phẩm Bugi NGK &lt;b&gt;Iridium&lt;/b&gt; &amp; &quot;Xịn&quot;"') && str_contains($html, '>Bugi NGK &lt;b&gt;Iridium&lt;/b&gt; &amp; &quot;Xịn&quot;</a>')
        && !str_contains($html, '<b>Iridium</b>'), 'Special characters escaped in the name and in aria-label');
    $second = $line(1);
    check($x->query('.//a[@href="product-detail.php?id=2"]', $second)->length === 2 && text($x->query('.//a[@class="order-line-name"]', $second)->item(0)) === RENAMED
        && str_contains(text($second), "120.000\u{00A0}₫ × 1") && !str_contains(text($second), '200.000'),
        'Product renamed and repriced after purchase: link still to id 2, saved price 120.000 ₫ (name from the shop, as before)');
    $orphan = $line(2);
    check($x->query('.//a', $orphan)->length === 0 && text($x->query('.//strong', $orphan)->item(0)) === 'Sản phẩm không còn tồn tại'
        && str_contains(text($orphan), "50.000\u{00A0}₫ × 1") && $x->query('.//img', $orphan)->length === 0, 'Deleted product: no link, "Sản phẩm không còn tồn tại" and the saved price');
    [$status, $page] = request('pages/product-detail.php?id=1');
    check($status === 200 && str_contains($page, 'Bugi NGK &lt;b&gt;Iridium&lt;/b&gt;'), 'The link target opens the right product page');
    // IDOR kept: another customer's order is not shown, not even its product names.
    [$status, $other] = request('pages/order-detail.php?id=2');
    check($status === 404 && !str_contains($other, 'Lốp xe của khách khác') && !str_contains($other, 'product-detail.php?id=3'), "Another customer's order: 404, no product shown");
    // The order list shows no product names or photos: nothing to link there.
    $list = request('pages/my-orders.php')[1];
    check(!str_contains($list, 'Nhớt Motul') && !str_contains($list, 'Iridium') && !str_contains($list, 'product-detail.php'), 'Order list (my-orders.php) shows no product name or photo, so it has no product link');

    // ---- Admin order detail.
    request('p42-session.php?id=1');
    [$status, $admin] = request('admin/order-detail.php?id=1');
    $ax = dom($admin);
    $rows = $ax->query('//main//table/tbody/tr');
    $names = []; foreach ($rows as $row) { $a = $ax->query('./td[2]/a', $row)->item(0); $names[] = $a ? [$a->getAttribute('href'), text($a)] : [null, text($ax->query('./td[2]', $row)->item(0))]; }
    check($status === 200 && $names === [['product-form.php?id=1', SPECIAL], ['product-form.php?id=2', RENAMED], [null, 'Sản phẩm không còn trong hệ thống (SP999999)']],
        'Admin: names link to product-form.php?id=…; the deleted product keeps its text without a link');
    check(str_contains($admin, 'aria-label="Sửa sản phẩm Bugi NGK &lt;b&gt;Iridium&lt;/b&gt; &amp; &quot;Xịn&quot;"') && !str_contains($admin, '<b>Iridium</b>')
        && str_contains(text($rows->item(1)), "120.000\u{00A0}₫"), 'Admin: names escaped; saved price kept');

    // ---- MVC: the flag comes from the existing query (LEFT JOIN), no query per line; views do not query.
    $storefrontModel = file_get_contents($root . '/scr/backend/Models/StorefrontOrder.php');
    $adminModel = file_get_contents($root . '/scr/backend/Models/Order.php');
    $controller = file_get_contents($root . '/scr/backend/Controllers/Storefront/OrderController.php');
    // Phase 59: in the shop a hidden product (or one in a hidden category) also counts as gone, so no link.
    check(preg_match('/function items\(int \$id, int \$userId\).*?\(p\.id IS NOT NULL AND p\.is_hidden = 0 AND pc\.is_hidden = 0\) AS product_exists.*?LEFT JOIN san_pham p ON p\.id = od\.product_id.*?LEFT JOIN danh_muc pc ON pc\.id = p\.category_id/s', $storefrontModel)
        && preg_match('/function items\(int \$id\).*?p\.id IS NOT NULL AS product_exists.*?LEFT JOIN san_pham p ON p\.id = od\.product_id/s', $adminModel)
        && substr_count($controller, '->items(') === 1 && !preg_match('/foreach \(\$orderDetails[^}]*->(find|exists|query|prepare)\(/s', $controller),
        'product_exists comes from the existing LEFT JOIN queries; no extra query per line');
    foreach (['storefront/orders/detail.php', 'admin/orders/detail.php'] as $view) {
        check(!preg_match('/mysqli_|\bSELECT\b|->query\(|->prepare\(/', file_get_contents($root . '/scr/frontend/Views/' . $view)), "View $view has no database access");
    }

    if (in_array('--browser', $argv, true)) {
        putenv('MOTOPARTS_UI_BASE_URL=http://127.0.0.1:' . $port . '/' . $project . '/scr/');
        passthru('node ' . escapeshellarg($root . '/tests/order-product-links-browser.mjs'), $exit);
        check($exit === 0, 'Browser checks (clicks, hover, focus)');
    }
    echo "Completed $checks order product link checks. Live database untouched.\n";
} finally {
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
    if ($created) $live->query("DROP DATABASE `$testName`");
    $resolved = realpath($temp);
    $tempRoot = realpath(sys_get_temp_dir());
    if ($resolved && dirname($resolved) === $tempRoot && basename($resolved) === $testName) {
        $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($resolved, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($items as $item) { $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname()); }
        rmdir($resolved);
    }
}
