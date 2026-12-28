<?php
// CLI only (phase 42.2): product cards without a cart button (catalog, home "Sản phẩm mới", favorites); in the cart
// and at checkout the photo and the name of each product open its page; the cart table has no inner vertical
// scroll. Builds an isolated copy (all tables from the live schema, fixture rows, temporary scr copy, PHP built-in
// server); never writes to the live database. Run: php tests/cart-links.php --isolated [--browser]
if (PHP_SAPI !== 'cli' || !in_array('--isolated', $argv, true)) {
    exit("Run: php tests/cart-links.php --isolated [--browser]\n");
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
const NAMES = [1 => 'Bugi NGK <b>Iridium</b> & "Xịn"', 2 => 'Nhớt Motul 3100', 3 => 'Lốp xe Michelin City Grip 2 kích thước 90/90-14 dùng cho xe tay ga Honda Vision', 4 => 'Ắc quy GS GTZ5S'];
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
    $db->query("INSERT INTO danh_muc (id,name,description) VALUES (1,'Bugi','Thử'),(2,'Nhớt xe','Thử')");
    $db->query("INSERT INTO nguoi_dung (id,fullname,email,password,phone,role) VALUES (1,'Quản trị viên','quantri@vidu.vn','unused','0900000001','admin'),(2,'Khách thử','khach@vidu.vn','unused','0900000002','customer')");
    $photos = array_slice(array_values(array_filter(scandir($root . '/scr/assets/images/products'), static fn($f) => preg_match('/\.(jpe?g|png|webp)$/i', $f))), 0, 4);
    $insert = $db->prepare('INSERT INTO san_pham (id,category_id,name,price,image,brand,stock,description,created_at) VALUES (?,?,?,?,?,?,?,?,?)');
    foreach (NAMES as $id => $name) {
        $category = $id % 2 + 1; $price = 95000 + $id * 37500; $image = $photos[$id - 1] ?? ''; $brand = 'Hãng ' . $id; $stock = $id === 4 ? 0 : 10;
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
    // Session fixture (temporary copy only): ?id=N signs user N in; &cart=1 puts products 1 (×2), 2 and 3 in the cart.
    file_put_contents($app . '/p422-session.php', '<?php session_start(); $id = (int) ($_GET["id"] ?? 0); $cart = isset($_GET["cart"]) ? [1 => 2, 2 => 1, 3 => 1] : []; $_SESSION = $id ? ["user" => ["id" => $id], "cart_owner" => $id, "cart" => $cart, "checkout_items" => $cart, "checkout_source" => "cart"] : ["cart" => []]; echo "ok";');
    file_put_contents($app . '/p422-cart.php', '<?php session_start(); echo json_encode($_SESSION["cart"] ?? []);');
    $cookie = $temp . '/cookies.txt';
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
    fclose($socket);
    $server = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $temp], [0 => ['pipe', 'r'], 1 => ['file', $temp . '/server.log', 'a'], 2 => ['file', $temp . '/server.log', 'a']], $pipes);
    if (!is_resource($server)) throw new RuntimeException('Cannot start isolated PHP server.');
    fclose($pipes[0]);
    for ($attempt = 0; $attempt < 40; $attempt++) { $probe = @fsockopen('127.0.0.1', $port); if ($probe) { fclose($probe); break; } usleep(100000); }
    $cart = static fn(): array => json_decode(request('p422-cart.php')[1], true) ?: [];

    // ---- A. Cards without a cart button on the three pages.
    request('p422-session.php?id=2');
    foreach ([['pages/products.php', 'h3', '', 4], ['index.php', 'h3', 'pages/', 4], ['pages/favorites.php', 'h2', '', 3]] as [$path, $heading, $pages, $expected]) {
        $html = request($path)[1]; $x = dom($html);
        $cards = $x->query(CARD); $ok = $cards->length === $expected; $bad = [];
        foreach ($cards as $card) {
            $name = $x->query('.//' . $heading . '/a[contains(@class,"product-card-name-link")]', $card)->item(0);
            preg_match('/id=(\d+)$/', $name?->getAttribute('href') ?? '', $m); $id = (int) ($m[1] ?? 0); $url = $pages . 'product-detail.php?id=' . $id;
            $cardOk = $name && $id > 0 && $name->getAttribute('aria-label') === 'Xem sản phẩm ' . NAMES[$id]
                && $x->query('.//a[contains(@class,"product-card-image-link") and @href="' . $url . '"]/img', $card)->length === 1
                && $x->query('.//div[contains(@class,"product-card-image")]//*[contains(@class,"favorite-icon-button")]', $card)->length === 1
                && $x->query('.//form[contains(@action,"add_cart")]', $card)->length === 0 && !str_contains(text($card), 'Thêm vào giỏ hàng')
                && $x->query('.//button[not(contains(@class,"favorite-icon-button"))]', $card)->length === 0
                && text($x->query('.//p[contains(@class,"product-card-stock")]', $card)->item(0)) === ($id === 4 ? 'Hết hàng' : 'Còn hàng: 10');
            if (!$cardOk) $bad[] = $id;
            $ok = $ok && $cardOk;
        }
        check($ok, "A: $path: $expected cards with photo and name links and the heart, no add_cart form and no \"Thêm vào giỏ hàng\"; sold out still says \"Hết hàng\"" . ($bad ? ' — wrong: ' . implode(',', $bad) : ''));
    }
    $partial = file_get_contents($root . '/scr/frontend/includes/storefront/product-card.php');
    $css = file_get_contents($root . '/scr/assets/css/style.css');
    $catalogController = file_get_contents($root . '/scr/backend/Controllers/Storefront/ProductController.php');
    check(!preg_match('/add_cart|csrf|Thêm vào giỏ hàng|product-card-actions|cardActions/', $partial) && !str_contains($css, 'product-card-cart')
        && !str_contains(file_get_contents($root . '/scr/backend/Controllers/Storefront/HomeController.php'), 'CartCsrf')
        && !str_contains($catalogController, "compact('csrfToken', 'products'") && !str_contains(file_get_contents($root . '/scr/frontend/Views/storefront/favorites/index.php'), 'csrf'),
        'A: no cart form, CSRF plumbing or CSS for the card button left (partial, controllers, view, style.css)');
    // The product page keeps both buttons, and they still work.
    $detail = dom(request('pages/product-detail.php?id=2')[1]);
    $form = []; foreach ($detail->query('//form[contains(@action,"add_cart.php")]//input') as $input) $form[$input->getAttribute('name')] = $input->getAttribute('value');
    $buttons = []; foreach ($detail->query('//form[contains(@action,"add_cart.php")]//button[@type="submit"]') as $b) $buttons[] = $b->getAttribute('value');
    [$status, , $headers] = request('actions/add_cart.php', array_replace($form, ['quantity' => '2', 'action' => 'add_to_cart']));
    check($buttons === ['add_to_cart', 'buy_now'] && $status === 303 && str_ends_with(location($headers), 'pages/cart.php') && ($cart()[2] ?? 0) === 2, 'A: product page "Thêm vào giỏ hàng" still adds to the cart');
    [$status, , $headers] = request('actions/add_cart.php', array_replace($form, ['quantity' => '1', 'action' => 'buy_now']));
    check($status === 303 && str_ends_with(location($headers), 'pages/checkout.php'), 'A: product page "Mua ngay" still goes to checkout');

    // ---- B. Cart and checkout: photo and name open the product page.
    request('p422-session.php?id=2&cart=1');
    [$status, $html] = request('pages/cart.php'); $x = dom($html);
    $rows = $x->query('//table[contains(@class,"cart-table")]/tbody/tr'); $ok = $rows->length === 3; $seen = [];
    foreach ($rows as $row) {
        $name = $x->query('.//strong/a[@class="order-line-name"]', $row)->item(0);
        preg_match('/id=(\d+)$/', $name?->getAttribute('href') ?? '', $m); $id = (int) ($m[1] ?? 0); $seen[] = $id;
        $ok = $ok && $name && $name->getAttribute('href') === 'product-detail.php?id=' . $id && $name->getAttribute('aria-label') === 'Xem sản phẩm ' . NAMES[$id] && text($name) === NAMES[$id]
            && ($image = $x->query('.//a[@class="order-line-image-link"]', $row)->item(0)) && $image->getAttribute('href') === 'product-detail.php?id=' . $id
            && $image->getAttribute('aria-label') === 'Xem sản phẩm ' . NAMES[$id] && $x->query('./img[contains(@class,"line-image")]', $image)->length === 1
            && $x->query('.//input[@name="quantities[' . $id . ']" and @data-cart-quantity and @data-id="' . $id . '"]', $row)->length === 1 && $x->query('.//form[contains(@action,"remove_cart")]', $row)->length === 1;
    }
    sort($seen);
    check($status === 200 && $ok && $seen === [1, 2, 3], 'B: cart rows: photo and name link to product-detail.php?id=…, aria-label "Xem sản phẩm <tên>"; quantity box and "Xóa" kept');
    check(str_contains($html, 'aria-label="Xem sản phẩm Bugi NGK &lt;b&gt;Iridium&lt;/b&gt; &amp; &quot;Xịn&quot;"') && !str_contains($html, '<b>Iridium</b>'), 'B: cart names escaped in the text and in aria-label');
    $token = $x->query('//form[@id="cart-checkout"]//input[@name="csrf_token"]')->item(0)?->getAttribute('value');
    [$status] = request('actions/update_cart.php', ['csrf_token' => $token, 'quantities' => [1 => 3, 2 => 1, 3 => 1]]);
    check($status === 303 && ($cart()[1] ?? 0) === 3, 'B: updating a quantity still works (product 1: 3)');
    [$status] = request('actions/remove_cart.php', ['csrf_token' => $token, 'id' => 3]);
    check($status === 303 && !isset($cart()[3]) && count($cart()) === 2, 'B: "Xóa" still removes the line');
    // Phase 62: checkout shows the lines ticked in the cart ("Tiến hành thanh toán" posts selected[]).
    request('actions/cart-checkout.php', ['csrf_token' => $token, 'selected' => ['1', '2']]);
    [$status, $checkout] = request('pages/checkout.php'); $cx = dom($checkout);
    $names = []; foreach ($cx->query('//div[contains(@class,"checkout-line")]//strong/a[@class="order-line-name"]') as $a) $names[] = [$a->getAttribute('href'), $a->getAttribute('aria-label'), text($a)];
    check($status === 200 && $names === [['product-detail.php?id=1', 'Xem sản phẩm ' . NAMES[1], NAMES[1]], ['product-detail.php?id=2', 'Xem sản phẩm ' . NAMES[2], NAMES[2]]],
        'B: checkout lines: the name links to product-detail.php?id=… (no photo there)');
    check(!preg_match('/\.table-responsive\s*\{[^}]*(max-height|overflow-y|height:)/', $css) && !preg_match('/\.cart-table[^{]*\{[^}]*(max-height|overflow-y)/', $css),
        'B: no height limit or vertical overflow on the cart table box in style.css');

    if (in_array('--browser', $argv, true)) {
        putenv('MOTOPARTS_UI_BASE_URL=http://127.0.0.1:' . $port . '/' . $project . '/scr/');
        passthru('node ' . escapeshellarg($root . '/tests/cart-links-browser.mjs'), $exit);
        check($exit === 0, 'Browser checks (cart links, no inner vertical scroll)');
    }
    echo "Completed $checks cart link checks. Live database untouched.\n";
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
