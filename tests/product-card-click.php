<?php
// CLI only (phase 53): a click anywhere on a product card opens the product page. The name link is a Bootstrap
// .stretched-link (no <a> around the card); the heart is above it (z-index 2) and only toggles the favorite: it comes
// back to the same list (catalog with the same filters and page, home page) at the same card (#san-pham-N), never to
// the product page. Builds an isolated copy (all tables from the live schema, fixture rows, temporary scr copy,
// PHP built-in server); never writes to the live database.
// Run: php tests/product-card-click.php --isolated [--browser]
if (PHP_SAPI !== 'cli' || !in_array('--isolated', $argv, true)) {
    exit("Run: php tests/product-card-click.php --isolated [--browser]\n");
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$root = dirname(__DIR__);
define('MOTOPARTS_MVC_ENTRY', true); require $root . '/scr/backend/config/database.php';
$live = $conn;
$testName = 'motoparts_test_' . bin2hex(random_bytes(6));
$temp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $testName;
$project = 'cn-DA23TTA-HuynhDuongTanPhat-BanPhuTungXeGanMay-php-master';
$app = $temp . '/' . $project . '/scr';
$base = '/' . $project . '/scr';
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
    if ($data !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, is_string($data) ? $data : http_build_query($data));
    $raw = curl_exec($ch);
    if ($raw === false) throw new RuntimeException(curl_error($ch));
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    return [$status, substr($raw, $headerSize), substr($raw, 0, $headerSize)];
}
function dom(string $html): DOMXPath { $doc = new DOMDocument(); @$doc->loadHTML('<?xml encoding="UTF-8">' . $html); return new DOMXPath($doc); }
function location(string $headers): string { return preg_match('/^Location:\s*(\S+)/mi', $headers, $m) ? $m[1] : ''; }
const CARD = '//main//div[contains(concat(" ",@class," ")," product-card ")]';
// 14 products: page 1 of the catalog shows 12 (newest first: 14…3), page 2 shows 2 and 1.
const NAMES = [1 => 'Bugi NGK Iridium', 2 => 'Bộ nhông sên dĩa DID', 3 => 'Lốp xe Michelin City Grip', 4 => 'Ắc quy GS GTZ5S',
    5 => 'Nhớt Motul 3100', 6 => 'Má phanh Elig', 7 => 'Lọc gió Honda', 8 => 'Đèn LED M5', 9 => 'Gương chiếu hậu', 10 => 'Bugi Denso',
    11 => 'Dây curoa Bando', 12 => 'Phuộc sau YSS', 13 => 'Còi Denso', 14 => 'Khóa đĩa chống trộm'];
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
    $photos = array_slice(array_values(array_filter(scandir($root . '/scr/assets/images/products'), static fn($f) => preg_match('/\.(jpe?g|png|webp)$/i', $f))), 0, 14);
    $insert = $db->prepare('INSERT INTO san_pham (id,category_id,name,price,image,brand,stock,description,created_at) VALUES (?,?,?,?,?,?,?,?,?)');
    foreach (NAMES as $id => $name) {
        $category = $id % 2 + 1; $price = 95000 + $id * 37500; $image = $photos[($id - 1) % max(1, count($photos))] ?? ''; $brand = 'Hãng ' . $id; $stock = $id === 4 ? 0 : $id + 2;
        $description = 'Mô tả'; $createdAt = sprintf('2026-11-%02d 08:00:00', $id);
        $insert->bind_param('iisdssiss', $id, $category, $name, $price, $image, $brand, $stock, $description, $createdAt); $insert->execute();
    }
    $db->query("INSERT INTO hang_xe (id,name) VALUES (1,'Honda')");
    $db->query("INSERT INTO dong_xe (id,brand_id,name) VALUES (1,1,'Wave Alpha')");
    foreach ([1, 2, 3, 5] as $id) $db->query("INSERT INTO xe_tuong_thich (product_id,vehicle_model_id) VALUES ($id,1)");
    foreach ([1, 3] as $id) $db->query("INSERT INTO yeu_thich (user_id,product_id) VALUES (2,$id)");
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
    // Session fixture (temporary copy only): ?id=2 signs the customer in, ?id=0 is a guest.
    file_put_contents($app . '/p53-session.php', '<?php session_start(); $id = (int) ($_GET["id"] ?? 0); $_SESSION = $id ? ["user" => ["id" => $id, "role" => $id === 1 ? "admin" : "customer"], "cart_owner" => $id, "cart" => []] : ["cart" => []]; echo "ok";');
    file_put_contents($app . '/p53-flash.php', '<?php session_start(); echo json_encode($_SESSION["favorite_flash"] ?? null);');
    $cookie = $temp . '/cookies.txt';
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
    fclose($socket);
    $server = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $temp], [0 => ['pipe', 'r'], 1 => ['file', $temp . '/server.log', 'a'], 2 => ['file', $temp . '/server.log', 'a']], $pipes);
    if (!is_resource($server)) throw new RuntimeException('Cannot start isolated PHP server.');
    fclose($pipes[0]);
    for ($attempt = 0; $attempt < 40; $attempt++) { $probe = @fsockopen('127.0.0.1', $port); if ($probe) { fclose($probe); break; } usleep(100000); }
    $saved = static fn(int $id): bool => (int) $db->query("SELECT COUNT(*) FROM yeu_thich WHERE user_id=2 AND product_id=$id")->fetch_row()[0] === 1;
    // The heart form of card $id on a page, as the browser would post it.
    $heart = static function (DOMXPath $x, int $id): array {
        $data = [];
        foreach ($x->query('//div[@id="san-pham-' . $id . '"]//form[contains(@action,"toggle_favorite.php")]//input') as $input) $data[$input->getAttribute('name')] = $input->getAttribute('value');
        return $data;
    };

    // ---- A. Every list of cards: the name link is the stretched link; no <a> around the card; heart outside links.
    request('p53-session.php?id=2');
    $lists = [
        ['Sản phẩm (trang 1)', 'pages/products.php', '', 12, 'catalog', ''],
        ['Sản phẩm (trang 2)', 'pages/products.php?page=2', '', 2, 'catalog', 'page=2'],
        ['Tìm kiếm "Denso"', 'pages/products.php?q=Denso', '', 2, 'catalog', 'q=Denso'],
        ['Tra cứu theo dòng xe', 'pages/products.php?vehicle_brand=1&vehicle_model=1', '', 4, 'catalog', 'vehicle_brand=1&vehicle_model=1'],
        ['Tra cứu theo hãng + sắp xếp', 'pages/products.php?vehicle_brand=1&sort=price_asc', '', 4, 'catalog', 'sort=price_asc&vehicle_brand=1'],
        ['Trang chủ "Sản phẩm mới"', 'index.php', 'pages/', 8, 'home', null],
        ['Yêu thích', 'pages/favorites.php', '', 2, 'favorites', null],
    ];
    foreach ($lists as [$label, $path, $pages, $expected, $source, $query]) {
        [$status, $html] = request($path); $x = dom($html);
        $cards = $x->query(CARD); $bad = [];
        foreach ($cards as $card) {
            $id = (int) substr($card->getAttribute('id'), strlen('san-pham-'));
            $url = $pages . 'product-detail.php?id=' . $id;
            $stretched = $x->query('.//a[contains(concat(" ",@class," ")," stretched-link ")]', $card);
            $form = $x->query('.//div[contains(@class,"product-card-favorite")]//form[contains(@action,"toggle_favorite.php")]', $card)->item(0);
            $ok = $id > 0 && isset(NAMES[$id]) && $stretched->length === 1
                && str_contains(' ' . $stretched->item(0)->getAttribute('class') . ' ', ' product-card-name-link ')
                && $stretched->item(0)->getAttribute('href') === $url && $stretched->item(0)->textContent === NAMES[$id]
                && $x->query('ancestor::a', $card)->length === 0 && $x->query('.//a//a | .//a//button | .//a//form | .//a//input', $card)->length === 0
                && $x->query('.//div[contains(@class,"product-card-favorite")]//button[contains(@class,"favorite-icon-button")]', $card)->length === 1
                && $form && $x->query('.//input[@name="source" and @value="' . $source . '"]', $form)->length === 1
                && ($query === null ? $x->query('.//input[@name="return_query"]', $form)->length === 0
                    : ($query === '' ? $x->query('.//input[@name="return_query"]', $form)->length === 0 : $x->query('.//input[@name="return_query" and @value="' . $query . '"]', $form)->length === 1));
            if (!$ok) $bad[] = $id;
        }
        check($status === 200 && $cards->length === $expected && !$bad,
            "A: $label: $expected thẻ; tên sản phẩm là liên kết .stretched-link duy nhất (tới chi tiết), không có <a> bọc thẻ, tim nằm ngoài liên kết, form tim gửi source=$source"
            . ($query ? " + return_query=$query" : '') . ($bad ? ' — sai: ' . implode(',', $bad) : ''));
    }
    $detail = dom(request('pages/product-detail.php?id=5')[1]);
    check($detail->query('//form[contains(@action,"toggle_favorite.php")]//input[@name="source" and @value="product"]')->length === 1
        && $detail->query('//form[contains(@action,"toggle_favorite.php")]//input[@name="return_query"]')->length === 0,
        'A: trang chi tiết: nút yêu thích vẫn gửi source=product (không đổi)');
    request('p53-session.php?id=0');
    $guest = dom(request('pages/products.php')[1]);
    check($guest->query(CARD . '//div[contains(@class,"product-card-favorite")]/a[contains(@class,"favorite-icon-button") and @href="login.php"]')->length === 12
        && $guest->query(CARD . '//a[contains(@class,"stretched-link")]')->length === 12,
        'A: khách chưa đăng nhập: tim là liên kết tới login.php nằm trên lớp stretched-link; mỗi thẻ vẫn một stretched-link');

    // ---- B. The heart only toggles the favorite and comes back to the same list at the same card.
    request('p53-session.php?id=2');
    $cases = [
        ['Sản phẩm trang 2, thẻ 2', 'pages/products.php?page=2', 2, $base . '/pages/products.php?page=2#san-pham-2'],
        ['Tìm kiếm "Denso", thẻ 10', 'pages/products.php?q=Denso', 10, $base . '/pages/products.php?q=Denso#san-pham-10'],
        ['Tra cứu dòng xe, thẻ 5', 'pages/products.php?vehicle_brand=1&vehicle_model=1', 5, $base . '/pages/products.php?vehicle_brand=1&vehicle_model=1#san-pham-5'],
        ['Trang chủ, thẻ 14', 'index.php', 14, $base . '/index.php#san-pham-14'],
    ];
    foreach ($cases as [$label, $path, $id, $expected]) {
        $before = $saved($id);
        [$status, , $headers] = request('actions/toggle_favorite.php', $heart(dom(request($path)[1]), $id));
        $after = $saved($id);
        $back = dom(request($path)[1]);
        $pressed = $back->query('//div[@id="san-pham-' . $id . '"]//button[contains(@class,"favorite-icon-button") and @aria-pressed="' . ($after ? 'true' : 'false') . '"]')->length === 1;
        check($status === 303 && location($headers) === $expected && $after !== $before && $pressed && json_decode(request('p53-flash.php')[1]) === null,
            "B: $label: bấm tim → " . ($after ? 'đã lưu' : 'đã bỏ') . ", quay lại $expected (không mở chi tiết), tim đổi trạng thái, không để lại thông báo");
        [$status, , $headers] = request('actions/toggle_favorite.php', $heart($back, $id));
        check($status === 303 && location($headers) === $expected && $saved($id) === $before, "B: $label: bấm tim lần nữa → trở lại trạng thái ban đầu, vẫn quay lại đúng thẻ");
    }
    // Unchanged destinations: the favorites page and the product page (with the message there).
    [$status, , $headers] = request('actions/toggle_favorite.php', $heart(dom(request('pages/favorites.php')[1]), 3));
    check($status === 303 && location($headers) === $base . '/pages/favorites.php' && !$saved(3) && str_contains(request('pages/favorites.php')[1], 'Đã bỏ sản phẩm yêu thích.'),
        'B: trang Yêu thích: bỏ tim → về favorites.php kèm thông báo (như cũ)');
    $detail = dom(request('pages/product-detail.php?id=5')[1]);
    $form = []; foreach ($detail->query('//form[contains(@action,"toggle_favorite.php")]//input') as $input) $form[$input->getAttribute('name')] = $input->getAttribute('value');
    [$status, , $headers] = request('actions/toggle_favorite.php', $form);
    check($status === 303 && location($headers) === $base . '/pages/product-detail.php?id=5' && $saved(5) && str_contains(request('pages/product-detail.php?id=5')[1], 'Đã lưu sản phẩm yêu thích.'),
        'B: trang chi tiết: bấm Yêu thích → về chính trang chi tiết kèm thông báo (như cũ)');

    // ---- C. Only code-owned destinations: the posted query is rebuilt from the catalog keys, nothing else.
    $token = $heart(dom(request('pages/products.php')[1]), 6)['csrf_token'];
    $post = static fn(array $extra): string => http_build_query(['csrf_token' => $token, 'product_id' => '6', 'operation' => 'add'] + $extra);
    $evil = [
        [['source' => 'catalog', 'return_query' => "q=a&next=https://evil.invalid&page=2&sort=x\r\nSet-Cookie: a=1"], $base . '/pages/products.php?q=a&sort=x%0D%0ASet-Cookie%3A%20a%3D1&page=2#san-pham-6'],
        [['source' => 'catalog', 'return_query' => '//evil.invalid/x'], $base . '/pages/products.php#san-pham-6'],
        [['source' => 'catalog', 'return_query' => 'page[]=2&q[x]=1'], $base . '/pages/products.php#san-pham-6'],
        [['source' => 'catalog', 'return_query' => ['q' => 'a']], $base . '/pages/products.php#san-pham-6'],
        [['source' => 'home', 'return_query' => 'q=a'], $base . '/index.php#san-pham-6'],
        [['source' => 'https://evil.invalid'], $base . '/pages/favorites.php'],
        [['source' => ['catalog']], $base . '/pages/favorites.php'],
    ];
    foreach ($evil as $n => [$extra, $expected]) {
        [$status, , $headers] = request('actions/toggle_favorite.php', $post($extra));
        check($status === 303 && location($headers) === $expected && !str_contains($headers, 'evil') && substr_count($headers, 'Set-Cookie: a=1') === 0,
            'C: điểm quay lại chỉ do code quyết định (#' . ($n + 1) . '): ' . $expected);
    }
    $db->query('DELETE FROM yeu_thich WHERE product_id=6');

    // ---- D. If saving fails, the product page shows the message (instead of a silent heart).
    $form = $heart(dom(request('pages/products.php')[1]), 7);
    $db->query('RENAME TABLE yeu_thich TO yeu_thich_tam');
    try { [$status, , $headers] = request('actions/toggle_favorite.php', $form); $page = request('pages/product-detail.php?id=7')[1]; }
    finally { $db->query('RENAME TABLE yeu_thich_tam TO yeu_thich'); }
    check($status === 303 && location($headers) === $base . '/pages/product-detail.php?id=7' && str_contains($page, 'Tính năng yêu thích chưa sẵn sàng') && !$saved(7),
        'D: lưu yêu thích lỗi → về trang chi tiết với thông báo "Tính năng yêu thích chưa sẵn sàng…" (không im lặng)');

    // ---- E. CSS (local style.css): card cursor and position, heart above the stretched link, keyboard focus ring.
    $css = file_get_contents($root . '/scr/assets/css/style.css');
    $partial = file_get_contents($root . '/scr/frontend/includes/storefront/product-card.php');
    check(str_contains($css, '.storefront-body .product-card { position:relative; cursor:pointer; }')
        && str_contains($css, '.storefront-body .product-card-favorite { position:absolute; top:10px; right:10px; z-index:2; }')
        && preg_match('/@supports selector\(:has\(\*\)\) \{\s*\.storefront-body \.product-card:focus-within:has\(\.product-card-name-link:focus-visible\) \{ outline:3px solid var\(--mp-red\);/', $css)
        && str_contains($css, '.storefront-body .product-card:hover { transform:translateY(-4px); box-shadow:0 16px 30px #20232814; }')
        && substr_count($partial, 'stretched-link') >= 1 && !preg_match('/<a\b[^>]*>\s*<div class="card/', $partial) && !preg_match('/https?:\/\//', $partial),
        'E: style.css: thẻ position:relative + cursor:pointer, tim z-index:2, viền focus khi tab vào tên (:focus-within), giữ hiệu ứng nhấc lên khi hover; partial không bọc thẻ trong <a>');

    if (in_array('--browser', $argv, true)) {
        putenv('MOTOPARTS_UI_BASE_URL=http://127.0.0.1:' . $port . '/' . $project . '/scr/');
        passthru('node ' . escapeshellarg($root . '/tests/product-card-click-browser.mjs'), $exit);
        check($exit === 0, 'Kiểm tra trên trình duyệt (bấm vào ảnh, giá, thương hiệu, tồn kho, khoảng trắng; bấm tim; bàn phím; điện thoại)');
    }
    echo "Completed $checks product card click checks. Live database untouched.\n";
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
