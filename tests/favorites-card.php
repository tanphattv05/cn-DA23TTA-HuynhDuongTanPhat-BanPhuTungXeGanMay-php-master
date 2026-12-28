<?php
// CLI only (phase 41): the favorites page uses the catalog card (shared partial): photo and name link to the product,
// red heart to remove; no cart button since phase 42.2 (added on the product page). Builds an isolated
// copy (all tables from the live schema, fixture rows, temporary scr copy, PHP built-in server); never writes to the
// live database. Run: php tests/favorites-card.php --isolated [--browser]
if (PHP_SAPI !== 'cli' || !in_array('--isolated', $argv, true)) {
    exit("Run: php tests/favorites-card.php --isolated [--browser]\n");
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
const CARD = '//main//div[contains(concat(" ",@class," ")," product-card ")]';
// Product names: short, two lines on a card, longer than two lines (cut with "…"), sold out.
const NAMES = [1 => 'Bugi NGK', 2 => 'Bộ nhông sên dĩa DID cho xe Honda Wave Alpha', 3 => 'Lốp xe Michelin City Grip 2 kích thước 90/90-14 dùng cho xe tay ga Honda Vision và Honda Lead đời mới',
    4 => 'Ắc quy GS GTZ5S (hết hàng)', 5 => 'Nhớt Motul 3100', 6 => 'Má phanh Elig cho xe số'];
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
    $db->query("INSERT INTO danh_muc (id,name,description) VALUES (1,'Phụ tùng','Thử')");
    $db->query("INSERT INTO nguoi_dung (id,fullname,email,password,phone,role) VALUES (1,'Quản trị viên','quantri@vidu.vn','unused','0900000001','admin'),(2,'Khách thử','khach@vidu.vn','unused','0900000002','customer')");
    // Shop photos copied into the temporary copy only, so the screenshots show real cards.
    $photos = array_slice(array_values(array_filter(scandir($root . '/scr/assets/images/products'), static fn($f) => preg_match('/\.(jpe?g|png|webp)$/i', $f))), 0, 6);
    $insert = $db->prepare('INSERT INTO san_pham (id,category_id,name,price,image,brand,stock,description) VALUES (?,1,?,?,?,?,?,?)');
    foreach (NAMES as $id => $name) {
        $price = 95000 + $id * 37500; $image = $photos[$id - 1] ?? ''; $brand = 'Hãng ' . $id; $stock = $id === 4 ? 0 : $id + 2; $description = 'Mô tả';
        $insert->bind_param('isdssis', $id, $name, $price, $image, $brand, $stock, $description); $insert->execute();
    }
    foreach (NAMES as $id => $name) $db->query("INSERT INTO yeu_thich (user_id,product_id) VALUES (2,$id)");
    mkdir($app, 0777, true);
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/scr', FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) as $item) {
        $target = $app . '/' . substr($item->getPathname(), strlen($root . '/scr') + 1);
        if ($item->isDir()) { if (!is_dir($target)) mkdir($target, 0777, true); continue; }
        if (str_contains($item->getPathname(), DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'products' . DIRECTORY_SEPARATOR) && !in_array($item->getFilename(), $photos, true)) continue;
        if (!is_dir(dirname($target))) mkdir(dirname($target), 0777, true);
        copy($item->getPathname(), $target);
    }
    @mkdir($app . '/assets/images/products', 0777, true);
    file_put_contents($app . '/backend/config/database.php', "<?php if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; } mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); \$conn = new mysqli("
        . var_export($host, true) . ',' . var_export($username, true) . ',' . var_export($password, true) . ',' . var_export($testName, true) . "); \$conn->set_charset('utf8mb4');");
    // Session fixture (temporary copy only): ?id=2 signs the customer in (empty cart); ?id=0 is a guest.
    file_put_contents($app . '/p41-session.php', '<?php session_start(); $id = (int) ($_GET["id"] ?? 0); $_SESSION = $id ? ["user" => ["id" => $id], "cart_owner" => $id, "cart" => []] : []; echo "ok";');
    $cookie = $temp . '/cookies.txt';
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
    fclose($socket);
    $server = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $temp], [0 => ['pipe', 'r'], 1 => ['file', $temp . '/server.log', 'a'], 2 => ['file', $temp . '/server.log', 'a']], $pipes);
    if (!is_resource($server)) throw new RuntimeException('Cannot start isolated PHP server.');
    fclose($pipes[0]);
    for ($attempt = 0; $attempt < 40; $attempt++) { $probe = @fsockopen('127.0.0.1', $port); if ($probe) { fclose($probe); break; } usleep(100000); }

    request('p41-session.php?id=2');
    [$status, $html] = request('pages/favorites.php');
    $x = dom($html);
    $cards = $x->query(CARD);
    $order = array_reverse(array_keys(NAMES)); // newest favorite first
    check($status === 200 && $cards->length === 6, 'Favorites page: 6 cards');
    $cardsOk = true; $problems = [];
    foreach ($cards as $index => $card) {
        $id = $order[$index]; $name = NAMES[$id]; $inStock = $id !== 4; $url = 'product-detail.php?id=' . $id;
        $stock = (int) $db->query("SELECT stock FROM san_pham WHERE id=$id")->fetch_row()[0];
        $price = number_format((float) $db->query("SELECT price FROM san_pham WHERE id=$id")->fetch_row()[0], 0, ',', '.') . "\u{00A0}₫";
        $submits = $x->query('.//button[@type="submit"]', $card);
        $heart = $x->query('.//div[contains(@class,"product-card-image")]//form[@action="../actions/toggle_favorite.php"]//button[@type="submit"]', $card)->item(0);
        $ok = $x->query('.//a[contains(@class,"product-card-image-link") and @href="' . $url . '"]/img[@alt="' . $name . '"]', $card)->length === 1
            && $x->query('.//h2//a[contains(@class,"product-card-name-link") and @href="' . $url . '" and @title="' . $name . '"]', $card)->length === 1
            && text($x->query('.//a[contains(@class,"product-card-name-link")]', $card)->item(0)) === $name
            && text($x->query('.//p[contains(@class,"text-danger")]', $card)->item(0)) === $price
            && text($x->query('.//p[contains(@class,"product-card-stock")]', $card)->item(0)) === ($inStock ? 'Còn hàng: ' . $stock : 'Hết hàng')
            && $heart && $heart->getAttribute('aria-label') === 'Bỏ yêu thích' && $heart->getAttribute('title') === 'Bỏ yêu thích' && $heart->getAttribute('aria-pressed') === 'true'
            && text($heart) === '' && $x->query('./i[contains(@class,"bi-heart-fill") and contains(@class,"text-danger") and @aria-hidden="true"]', $heart)->length === 1
            && $x->query('ancestor::form//input[@name="operation" and @value="remove"]', $heart)->length === 1 && $x->query('ancestor::form//input[@name="source" and @value="favorites"]', $heart)->length === 1
            // Phase 42.2: the heart is the only button; no add_cart form, no "Thêm vào giỏ hàng", no disabled "Hết hàng" button.
            && $submits->length === 1 && $x->query('.//button', $card)->length === 1 && $x->query('.//form[contains(@action,"add_cart")]', $card)->length === 0
            && !str_contains(text($card), 'Thêm vào giỏ hàng') && $x->query('.//div[contains(@class,"product-card-actions")]', $card)->length === 0
            && $x->query('ancestor::div[1][contains(@class,"col-xl-3") and contains(@class,"col-lg-4") and contains(@class,"col-sm-6")]', $card)->length === 1;
        if (!$ok) $problems[] = $id;
        $cardsOk = $cardsOk && $ok;
    }
    check($cardsOk, 'Each card: photo and name link to product-detail.php?id=…, full name in title, price "123.456 ₫", "Còn hàng: N" / "Hết hàng", one red heart "Bỏ yêu thích" (POST remove), no cart button; 4/3/2/1 columns'
        . ($problems ? ' — wrong: ' . implode(',', $problems) : ''));
    $visible = text($x->query('//main')->item(0));
    check(!str_contains($html, 'Xem chi tiết') && !str_contains($visible, 'Bỏ yêu thích') && $x->query('//main//button[normalize-space(.)="Bỏ yêu thích"]')->length === 0,
        'No "Xem chi tiết" and no "Bỏ yêu thích" text button left');
    $catalog = dom(request('pages/products.php')[1]);
    // Phase 42.1: one card style for the catalog, the home page and favorites (names are h3 in the catalog, h2 here).
    check($catalog->query(CARD . '//a[normalize-space(.)="Xem chi tiết"]')->length === 0 && $catalog->query(CARD . '//h3/a[contains(@class,"product-card-name-link") and starts-with(@href,"product-detail.php?id=")]')->length === 6
        && $catalog->query(CARD . '//form[contains(@action,"add_cart")]')->length === 0 && $catalog->query(CARD . '//p[contains(@class,"product-card-stock")]//span[.="Hết hàng"]')->length === 1
        && $x->query(CARD . '//small[contains(@class,"product-card-category")]')->length === 6 && $x->query(CARD . '//p[contains(@class,"product-card-meta") and starts-with(normalize-space(.),"Thương hiệu:")]')->length === 6,
        'The catalog card is the same card (name link, no cart button, "Hết hàng" in the stock line); favorites cards show category and brand too');
    $css = file_get_contents($root . '/scr/assets/css/style.css');
    check(preg_match('/\.product-card-name-link \{[^}]*-webkit-line-clamp:2;[^}]*overflow:hidden/', $css) && !str_contains($css, 'product-card-cart'),
        'Name at most 2 lines (line-clamp); no CSS left for the removed card button');
    $view = file_get_contents($root . '/scr/frontend/Views/storefront/favorites/index.php');
    check(str_contains($view, "includes/storefront/product-card.php") && str_contains($view, "\$cardHeading = 'h2'") && !preg_match('/add_cart|Xem chi tiết|btn-dark|cardMode/', $view),
        'Favorites view reuses the shared card partial; its old card markup is gone');

    // Heart: removes the favorite (POST + CSRF as before), back on the page with a Vietnamese message.
    $form = static function (DOMXPath $x, int $id, string $action): array {
        $data = [];
        foreach ($x->query('//form[@action="../actions/' . $action . '.php"][.//input[@name="product_id" and @value="' . $id . '"]]//input') as $input) $data[$input->getAttribute('name')] = $input->getAttribute('value');
        return $data;
    };
    $remove = $form($x, 5, 'toggle_favorite');
    [$status] = request('actions/toggle_favorite.php', array_replace($remove, ['csrf_token' => 'sai']));
    check($status === 403 && (int) $db->query('SELECT COUNT(*) FROM yeu_thich WHERE user_id=2 AND product_id=5')->fetch_row()[0] === 1, 'Heart with a wrong CSRF token: refused (403), favorite kept');
    [$status, , $headers] = request('actions/toggle_favorite.php', $remove);
    [, $after] = request('pages/favorites.php'); $ax = dom($after);
    check($status === 303 && str_contains($headers, '/pages/favorites.php') && (int) $db->query('SELECT COUNT(*) FROM yeu_thich WHERE user_id=2 AND product_id=5')->fetch_row()[0] === 0
        && $ax->query(CARD)->length === 5 && text($ax->query('//main//*[@role="status"]')->item(0)) === 'Đã bỏ sản phẩm yêu thích.', 'Heart removes the favorite: back on the page, card gone, "Đã bỏ sản phẩm yêu thích."');
    // Phase 42.2: no cart form on the favorites page; the name link leads to the product page, which still adds to the cart.
    $detailForm = []; foreach (dom(request('pages/product-detail.php?id=2')[1])->query('//form[contains(@action,"add_cart.php")]//input') as $input) $detailForm[$input->getAttribute('name')] = $input->getAttribute('value');
    [$status, , $headers] = request('actions/add_cart.php', array_replace($detailForm, ['quantity' => '1', 'action' => 'add_to_cart']));
    check($ax->query('//form[contains(@action,"add_cart")]')->length === 0 && $status === 303 && str_contains($headers, 'cart.php') && str_contains(request('pages/cart.php')[1], NAMES[2]),
        'No cart form on the favorites page; the product page reached from a card still adds the product to the cart');
    $db->query('INSERT INTO yeu_thich (user_id,product_id) VALUES (2,5)');

    if (in_array('--browser', $argv, true)) {
        putenv('MOTOPARTS_UI_BASE_URL=http://127.0.0.1:' . $port . '/' . $project . '/scr/');
        passthru('node ' . escapeshellarg($root . '/tests/favorites-card-browser.mjs'), $exit);
        check($exit === 0, 'Browser checks (row alignment at 1440 and 390)');
    }
    // Empty list: the existing message with "Khám phá sản phẩm" (last: the test favorites are deleted).
    $db->query('DELETE FROM yeu_thich WHERE user_id=2');
    request('p41-session.php?id=2');
    $ex = dom(request('pages/favorites.php')[1]);
    check(str_contains(text($ex->query('//main//div[contains(@class,"empty-state")]')->item(0)), 'Bạn chưa có sản phẩm yêu thích.')
        && $ex->query('//main//div[contains(@class,"empty-state")]//a[@href="products.php" and normalize-space(.)="Khám phá sản phẩm"]')->length === 1, 'Empty list: "Bạn chưa có sản phẩm yêu thích." with "Khám phá sản phẩm"');
    echo "Completed $checks favorites card checks. Live database untouched.\n";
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
