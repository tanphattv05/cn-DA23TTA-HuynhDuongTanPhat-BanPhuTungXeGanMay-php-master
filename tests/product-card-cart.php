<?php
// CLI only (phase 42.1): one product card for the catalog, the home page "Sản phẩm mới" and favorites; since phase
// 42.2 without a cart button (products are added on the product page, unchanged); the product page has no
// "Quay lại sản phẩm" link any more. Builds an isolated copy (all tables from the live schema, fixture rows, temporary
// scr copy, PHP built-in server); never writes to the live database. Run: php tests/product-card-cart.php --isolated [--browser]
if (PHP_SAPI !== 'cli' || !in_array('--isolated', $argv, true)) {
    exit("Run: php tests/product-card-cart.php --isolated [--browser]\n");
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
function text(?DOMNode $node): string { return $node ? trim(preg_replace('/[ \t\r\n]+/', ' ', $node->textContent), " \t\r\n") : ''; }
function location(string $headers): string { return preg_match('/^Location:\s*(\S+)/mi', $headers, $m) ? $m[1] : ''; }
const CARD = '//main//div[contains(concat(" ",@class," ")," product-card ")]';
const NAMES = [1 => 'Bugi NGK Iridium', 2 => 'Bộ nhông sên dĩa DID cho xe Honda Wave Alpha', 3 => 'Lốp xe Michelin City Grip 2 kích thước 90/90-14 dùng cho xe tay ga Honda Vision và Honda Lead đời mới',
    4 => 'Ắc quy GS GTZ5S', 5 => 'Nhớt Motul 3100', 6 => 'Má phanh Elig', 7 => 'Lọc gió Honda', 8 => 'Đèn LED M5'];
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
    $db->query("INSERT INTO danh_muc (id,name,description) VALUES (1,'Bugi','Thử'),(2,'Phụ tùng truyền động','Thử')");
    $db->query("INSERT INTO nguoi_dung (id,fullname,email,password,phone,role) VALUES (1,'Quản trị viên','quantri@vidu.vn','unused','0900000001','admin'),(2,'Khách thử','khach@vidu.vn','unused','0900000002','customer')");
    $photos = array_slice(array_values(array_filter(scandir($root . '/scr/assets/images/products'), static fn($f) => preg_match('/\.(jpe?g|png|webp)$/i', $f))), 0, 8);
    $insert = $db->prepare('INSERT INTO san_pham (id,category_id,name,price,image,brand,stock,description,created_at) VALUES (?,?,?,?,?,?,?,?,?)');
    foreach (NAMES as $id => $name) {
        $category = $id % 2 + 1; $price = 95000 + $id * 37500; $image = $photos[$id - 1] ?? ''; $brand = 'Hãng ' . $id; $stock = $id === 4 ? 0 : $id + 2;
        $description = 'Mô tả'; $createdAt = sprintf('2026-11-%02d 08:00:00', $id);
        $insert->bind_param('iisdssiss', $id, $category, $name, $price, $image, $brand, $stock, $description, $createdAt); $insert->execute();
    }
    foreach ([1, 3, 4] as $id) $db->query("INSERT INTO yeu_thich (user_id,product_id) VALUES (2,$id)");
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
    // Session fixture (temporary copy only): ?id=N signs user N in with an empty cart; ?id=0 is a guest.
    file_put_contents($app . '/p421-session.php', '<?php session_start(); $id = (int) ($_GET["id"] ?? 0); $_SESSION = $id ? ["user" => ["id" => $id], "cart_owner" => $id, "cart" => []] : ["cart" => []]; echo "ok";');
    file_put_contents($app . '/p421-cart.php', '<?php session_start(); echo json_encode($_SESSION["cart"] ?? []);');
    $cookie = $temp . '/cookies.txt';
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
    fclose($socket);
    $server = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $temp], [0 => ['pipe', 'r'], 1 => ['file', $temp . '/server.log', 'a'], 2 => ['file', $temp . '/server.log', 'a']], $pipes);
    if (!is_resource($server)) throw new RuntimeException('Cannot start isolated PHP server.');
    fclose($pipes[0]);
    for ($attempt = 0; $attempt < 40; $attempt++) { $probe = @fsockopen('127.0.0.1', $port); if ($probe) { fclose($probe); break; } usleep(100000); }
    $cart = static fn(): array => json_decode(request('p421-cart.php')[1], true) ?: [];

    // ---- A. Product page: no "Quay lại sản phẩm".
    request('p421-session.php?id=2');
    $detail = request('pages/product-detail.php?id=1')[1]; $dx = dom($detail);
    check(!str_contains($detail, 'Quay lại sản phẩm') && $dx->query('//div[contains(@class,"product-copy")]//a[@href="products.php"]')->length === 0
        && $dx->query('//div[contains(@class,"purchase-actions")]//button')->length === 2 && !preg_match('/\.back-link/', file_get_contents($root . '/scr/assets/css/style.css')),
        'A: product page without "Quay lại sản phẩm" (no link to products.php in the purchase block, no .back-link CSS); both buttons kept');

    // ---- B. The same card on the three pages (phase 42.2: no cart button on the card).
    foreach ([['pages/products.php', 'h3', '', 8], ['index.php', 'h3', 'pages/', 8], ['pages/favorites.php', 'h2', '', 3]] as [$path, $heading, $pages, $expected]) {
        $html = request($path)[1]; $x = dom($html);
        $cards = $x->query(CARD); $ok = $cards->length === $expected; $bad = [];
        foreach ($cards as $card) {
            $name = $x->query('.//' . $heading . '[contains(@class,"card-title")]/a[contains(@class,"product-card-name-link")]', $card)->item(0);
            preg_match('/id=(\d+)$/', $name?->getAttribute('href') ?? '', $m); $id = (int) ($m[1] ?? 0); $url = $pages . 'product-detail.php?id=' . $id;
            $soldOut = $id === 4;
            $cardOk = $name && $id > 0 && $name->getAttribute('href') === $url && $name->getAttribute('title') === NAMES[$id] && $name->getAttribute('aria-label') === 'Xem sản phẩm ' . NAMES[$id]
                && $x->query('.//a[contains(@class,"product-card-image-link") and @href="' . $url . '"]/img', $card)->length === 1
                && $x->query('.//div[contains(@class,"product-card-image")]//*[contains(@class,"favorite-icon-button")]', $card)->length === 1
                && text($x->query('.//small[contains(@class,"product-card-category")]', $card)->item(0)) !== ''
                && text($x->query('.//p[contains(@class,"product-card-meta")]', $card)->item(0)) === 'Thương hiệu: Hãng ' . $id
                && text($x->query('.//p[contains(@class,"product-card-stock")]', $card)->item(0)) === ($soldOut ? 'Hết hàng' : 'Còn hàng: ' . ($id + 2))
                && !str_contains(text($card), 'Xem chi tiết') && !str_contains(text($card), 'Thêm vào giỏ hàng')
                && $x->query('.//form[contains(@action,"add_cart")]', $card)->length === 0 && $x->query('.//button[not(contains(@class,"favorite-icon-button"))]', $card)->length === 0;
            if (!$cardOk) $bad[] = $id;
            $ok = $ok && $cardOk;
        }
        check($ok && !str_contains($html, 'Xem chi tiết'), "B: $path: $expected cards of the one style (photo + name link, heart, category, name, price, brand, stock), no cart button, no \"Xem chi tiết\""
            . ($bad ? ' — wrong: ' . implode(',', $bad) : ''));
    }
    $partial = file_get_contents($root . '/scr/frontend/includes/storefront/product-card.php');
    check(!str_contains($partial, 'cardMode') && !str_contains($partial, 'Xem chi tiết') && !str_contains($partial, 'btn-dark') && !str_contains($partial, 'add_cart') && substr_count($partial, 'Money::format(') === 1,
        'B: product-card.php has one card style (no mode branch, no "Xem chi tiết", no cart form)');

    // ---- B. Adding to the cart happens on the product page reached from a card (phase 42.2).
    $detailForm = static function (int $id): array {
        $data = [];
        foreach (dom(request('pages/product-detail.php?id=' . $id)[1])->query('//form[contains(@action,"add_cart.php")]//input') as $input) $data[$input->getAttribute('name')] = $input->getAttribute('value');
        return array_replace($data, ['quantity' => '1', 'action' => 'add_to_cart']);
    };
    foreach ([['pages/products.php', 5, ''], ['index.php', 7, 'pages/']] as [$path, $id, $pages]) {
        request('p421-session.php?id=2');
        $link = dom(request($path)[1])->query(CARD . '//a[contains(@class,"product-card-name-link") and @href="' . $pages . 'product-detail.php?id=' . $id . '"]')->length;
        [$status, , $headers] = request('actions/add_cart.php', $detailForm($id));
        check($link === 1 && $status === 303 && str_ends_with(location($headers), 'pages/cart.php') && ($cart()[$id] ?? 0) === 1 && str_contains(request('pages/cart.php')[1], NAMES[$id]),
            "B: customer opens product $id from a card on $path and adds it on the product page → the cart has it (1 item)");
    }
    request('p421-session.php?id=2');
    [$status] = request('actions/add_cart.php', array_replace($detailForm(6), ['csrf_token' => str_repeat('0', 64)]));
    check(($cart()[6] ?? 0) === 0 && str_contains(request('pages/cart.php')[1], 'Phiên gửi biểu mẫu không hợp lệ'), 'B: a wrong CSRF token is refused (nothing added, the usual message)');
    // Guest and Admin: the product page button keeps its answers (login page / refused); nothing added.
    foreach ([0 => ['khách chưa đăng nhập', 302, '/pages/login.php'], 1 => ['quản trị', 403, '']] as $user => [$who, $code, $target]) {
        request('p421-session.php?id=' . $user);
        [$status, , $headers] = request('actions/add_cart.php', $detailForm(5));
        check($status === $code && ($target === '' ? location($headers) === '' : str_ends_with(location($headers), $target)) && $cart() === [],
            "B: $who: the product page button answers HTTP $code" . ($target ? " → $target" : '') . ', nothing added');
    }

    if (in_array('--browser', $argv, true)) {
        putenv('MOTOPARTS_UI_BASE_URL=http://127.0.0.1:' . $port . '/' . $project . '/scr/');
        passthru('node ' . escapeshellarg($root . '/tests/product-card-cart-browser.mjs'), $exit);
        check($exit === 0, 'Browser checks (row alignment, no overflow)');
    }
    echo "Completed $checks product card checks. Live database untouched.\n";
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
