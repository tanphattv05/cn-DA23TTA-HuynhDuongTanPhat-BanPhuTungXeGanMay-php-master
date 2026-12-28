<?php
// CLI only (phase 44.1, updated in phase 57): the dark brand strip ("MOTOPARTS" + "Chăm xe mỗi ngày…"), removed in
// phase 44.1, is back on every customer page exactly as before, above the navbar inside the sticky header; the name comes
// from backend/config/store.php. Menus, the chat box and the hide-on-scroll header still work. Admin is unchanged. Builds an isolated copy (all tables from the live schema, fixture rows, temporary scr copy, PHP built-in
// server); never writes to the live database. Run: php tests/storefront-top.php --isolated [--browser]
if (PHP_SAPI !== 'cli' || !in_array('--isolated', $argv, true)) {
    exit("Run: php tests/storefront-top.php --isolated [--browser]\n");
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
function request(string $path): array {
    global $port, $project, $cookie;
    $ch = curl_init('http://127.0.0.1:' . $port . '/' . $project . '/scr/' . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => $cookie, CURLOPT_COOKIEJAR => $cookie, CURLOPT_TIMEOUT => 15]);
    $body = curl_exec($ch);
    if ($body === false) throw new RuntimeException(curl_error($ch));
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    return [$status, (string) $body];
}
const SLOGAN = 'Chăm xe mỗi ngày';
// Rendered strip: the store name of the temporary copy's config ("Moto <Parts> & Co") escaped and upper-cased.
const STRIP_TEXT = 'MOTO &lt;PARTS&gt; &amp; CO <span>Chăm xe mỗi ngày. Vững vàng mọi hành trình.</span>';
// [session user, path]: the customer pages of the report (guest pages first, then a signed-in customer).
const PAGES = [[0, 'index.php'], [0, 'pages/products.php'], [0, 'pages/product-detail.php?id=1'], [0, 'pages/login.php'], [0, 'pages/register.php'],
    [2, 'pages/cart.php'], [2, 'pages/checkout.php'], [2, 'pages/profile.php'], [2, 'pages/addresses.php'], [2, 'pages/favorites.php'], [2, 'pages/my-orders.php']];
try {
    // ---- A. Code: the strip markup only in navbar.php, its CSS only in style.css (vendor excluded).
    $left = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/scr', FilesystemIterator::SKIP_DOTS)) as $item) {
        $path = str_replace('\\', '/', substr($item->getPathname(), strlen($root) + 1));
        if (str_starts_with($path, 'scr/assets/vendor/') || !preg_match('/\.(php|html?|css|js)$/i', $path)) continue;
        $text = file_get_contents($item->getPathname());
        if (str_contains($text, SLOGAN) || str_contains($text, 'brand-strip') || str_contains($text, 'Vững vàng mọi hành trình')) $left[] = $path;
    }
    sort($left);
    check($left === ['scr/assets/css/style.css', 'scr/frontend/includes/storefront/navbar.php'], 'A: the strip (class, slogan) is only in navbar.php and style.css' . ' — found in: ' . implode(', ', $left));
    $css = file_get_contents($root . '/scr/assets/css/style.css');
    check(str_contains($css, '.storefront-body .brand-strip { background:#121418; border-bottom:1px solid #34383f; font-size:.7rem; letter-spacing:.12em; padding:.55rem 0; }')
        && str_contains($css, '.storefront-body .brand-strip .container { display:flex; justify-content:space-between; gap:1rem; }')
        && str_contains($css, '.storefront-body .brand-strip span { color:#c2c6cd; letter-spacing:0; }')
        && str_contains($css, '.storefront-body .brand-strip span { max-width:65%; text-align:right; }')
        && str_contains($css, '@media (max-width:575.98px) { .storefront-body .brand-strip .container { white-space:nowrap; } .storefront-body .brand-strip span { overflow:hidden; text-overflow:ellipsis; min-width:0; } }'),
        'A: style.css has the strip rules as before phase 44.1, plus one line on phones (≤ 576px)');
    $navbar = file_get_contents($root . '/scr/frontend/includes/storefront/navbar.php');
    $stripLine = '<div class="brand-strip"><div class="container"><?= htmlspecialchars(mb_strtoupper((string) ($storeContact[\'name\'] ?? \'MotoParts\'), \'UTF-8\'), ENT_QUOTES, \'UTF-8\') ?> <span>Chăm xe mỗi ngày. Vững vàng mọi hành trình.</span></div></div>';
    $headerAt = strpos($navbar, '<header class="storefront-header">');
    $stripAt = strpos($navbar, $stripLine);
    check($headerAt !== false && $stripAt !== false && $stripAt > $headerAt && substr_count($navbar, 'class="brand-strip"') === 1
        && preg_match('~\A\s*<nav class="navbar navbar-expand-xl"~', substr($navbar, $stripAt + strlen($stripLine))) === 1
        && !preg_match('~<(?!\?php|div class="brand-strip")~', trim(substr($navbar, $headerAt + 34, $stripAt - $headerAt - 34)))
        && str_contains($navbar, '<i class="bi bi-gear-wide-connected brand-icon" aria-hidden="true"></i> Moto<span class="brand-accent">Parts</span>')
        && str_contains($navbar, 'id="navbar-search"') && str_contains($navbar, 'id="navbar-products-toggle"') && str_contains($navbar, 'id="customer-account-toggle"'),
        'A: the header starts with the strip (escaped store name from the config), then the navbar; logo, search, "Sản phẩm" and "Tài khoản" kept');

    // ---- B. Isolated pages.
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
    $photos = array_slice(array_values(array_filter(scandir($root . '/scr/assets/images/products'), static fn($f) => preg_match('/\.(jpe?g|png|webp)$/i', $f))), 0, 6);
    $insert = $db->prepare('INSERT INTO san_pham (id,category_id,name,price,image,brand,stock,description,created_at) VALUES (?,?,?,?,?,?,?,?,?)');
    for ($id = 1; $id <= 24; $id++) {
        $category = $id % 2 + 1; $name = 'Phụ tùng thử số ' . $id; $price = 50000 + $id * 1000; $image = $photos ? $photos[($id - 1) % count($photos)] : ''; $brand = 'Hãng thử'; $stock = 10; $description = 'Mô tả';
        $createdAt = sprintf('2026-11-%02d 08:00:00', $id);
        $insert->bind_param('iisdssiss', $id, $category, $name, $price, $image, $brand, $stock, $description, $createdAt); $insert->execute();
    }
    $db->query('INSERT INTO yeu_thich (user_id,product_id) VALUES (2,1),(2,2)');
    mkdir($app, 0777, true);
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/scr', FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) as $item) {
        $target = $app . '/' . substr($item->getPathname(), strlen($root . '/scr') + 1);
        if ($item->isDir()) { if (!is_dir($target)) mkdir($target, 0777, true); continue; }
        if (str_contains($item->getPathname(), DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'products' . DIRECTORY_SEPARATOR) && !in_array($item->getFilename(), $photos, true)) continue;
        copy($item->getPathname(), $target);
    }
    file_put_contents($app . '/backend/config/database.php', "<?php if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; } mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); \$conn = new mysqli("
        . var_export($host, true) . ',' . var_export($username, true) . ',' . var_export($password, true) . ',' . var_export($testName, true) . "); \$conn->set_charset('utf8mb4');");
    // Phase 57: a store name with HTML characters (temporary copy only), to check that the strip escapes it.
    $storeConfig = file_get_contents($app . '/backend/config/store.php');
    file_put_contents($app . '/backend/config/store.php', preg_replace("/const STORE_NAME = '[^']*';/", "const STORE_NAME = 'Moto <Parts> & Co';", $storeConfig, 1, $replaced));
    if ($replaced !== 1) throw new RuntimeException('STORE_NAME not found in the copied store.php');
    // Session fixture (temporary copy only): ?id=N signs user N in, with product 1 in the cart (checkout needs one).
    file_put_contents($app . '/p441-session.php', '<?php session_start(); $id = (int) ($_GET["id"] ?? 0); $_SESSION = $id ? ["user" => ["id" => $id], "cart_owner" => $id, "cart" => [1 => 1], "checkout_items" => [1 => 1], "checkout_source" => "cart"] : []; echo "ok";');
    $cookie = $temp . '/cookies.txt';
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
    fclose($socket);
    $server = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $temp], [0 => ['pipe', 'r'], 1 => ['file', $temp . '/server.log', 'a'], 2 => ['file', $temp . '/server.log', 'a']], $pipes);
    if (!is_resource($server)) throw new RuntimeException('Cannot start isolated PHP server.');
    fclose($pipes[0]);
    for ($attempt = 0; $attempt < 40; $attempt++) { $probe = @fsockopen('127.0.0.1', $port); if ($probe) { fclose($probe); break; } usleep(100000); }

    foreach (PAGES as [$user, $path]) {
        request('p441-session.php?id=' . $user);
        [$status, $html] = request($path);
        check($status === 200 && substr_count($html, 'class="brand-strip"') === 1
            && preg_match('~<header class="storefront-header">\s*<div class="brand-strip"><div class="container">' . preg_quote(STRIP_TEXT, '~') . '</div></div>\s*<nav class="navbar~u', $html) === 1,
            "B: $path (" . ($user ? 'khách hàng' : 'khách') . "): brand strip as before phase 44.1, then the navbar");
    }
    request('p441-session.php?id=1');
    [$status, $html] = request('admin/index.php');
    check($status === 200 && str_contains($html, 'app-header') && !str_contains($html, 'storefront-header'), 'B: admin/index.php still renders its own header (Admin unchanged)');

    if (in_array('--browser', $argv, true)) {
        putenv('MOTOPARTS_UI_BASE_URL=http://127.0.0.1:' . $port . '/' . $project . '/scr/');
        putenv('MOTOPARTS_P441_PAGES=' . json_encode(PAGES));
        passthru('node ' . escapeshellarg($root . '/tests/storefront-top-browser.mjs'), $exit);
        check($exit === 0, 'Browser checks (strip above the navbar, one line on phones, menus, chat, hide on scroll)');
    }
    echo "Completed $checks storefront top checks. Live database untouched.\n";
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
