<?php
// CLI only (phase 43): the browser tab icon. Every storefront, Admin and error page has the 4 icon links in <head>
// (?v= = file hash); each href and /scr/favicon.ico answer 200 with an image type; no page with a <head> lacks
// rel="icon"; .htaccess does not block the icons; the navbar gear logo is unchanged. Builds an isolated copy (all
// tables from the live schema, fixture rows, temporary scr copy, PHP built-in server) and makes read-only GET probes of
// static files on the local Apache; never writes to the live database.
// Run: php tests/favicon.php --isolated [--browser]
if (PHP_SAPI !== 'cli' || !in_array('--isolated', $argv, true)) {
    exit("Run: php tests/favicon.php --isolated [--browser]\n");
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
function fetch_url(string $url, ?string $cookie = null): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
    if ($cookie !== null) curl_setopt_array($ch, [CURLOPT_COOKIEFILE => $cookie, CURLOPT_COOKIEJAR => $cookie]);
    $body = curl_exec($ch);
    if ($body === false) throw new RuntimeException(curl_error($ch) . ' ' . $url);
    $result = [curl_getinfo($ch, CURLINFO_RESPONSE_CODE), (string) $body, strtolower((string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE))];
    curl_close($ch);
    return $result;
}
function request(string $path): array {
    global $port, $project, $cookie;
    return fetch_url('http://127.0.0.1:' . $port . '/' . $project . '/scr/' . $path, $cookie);
}
const BASE = '/cn-DA23TTA-HuynhDuongTanPhat-BanPhuTungXeGanMay-php-master/scr';
const ICON_DIR = BASE . '/assets/images/favicon/';
// rel, type, sizes, file: the 4 links every page must have, in this order.
const ICON_LINKS = [['icon', '', 'any', 'favicon.ico'], ['icon', 'image/png', '32x32', 'favicon-32.png'],
    ['icon', 'image/png', '16x16', 'favicon-16.png'], ['apple-touch-icon', '', '180x180', 'apple-touch-icon.png']];
$iconFile = static fn(string $file): string => $root . '/scr/assets/images/favicon/' . $file;
$icoType = static fn(string $type): bool => in_array(strtok($type, ';'), ['image/x-icon', 'image/vnd.microsoft.icon'], true);
// The icon links of one HTML page, as [rel, type, sizes, href]; only <link> elements inside <head> count.
function icon_links(string $html): array {
    $doc = new DOMDocument(); @$doc->loadHTML('<?xml encoding="UTF-8">' . $html);
    $links = [];
    foreach ((new DOMXPath($doc))->query('//head/link[contains(concat(" ",@rel," ")," icon ") or @rel="apple-touch-icon"]') as $link) {
        $links[] = [$link->getAttribute('rel'), $link->getAttribute('type'), $link->getAttribute('sizes'), $link->getAttribute('href')];
    }
    return $links;
}
// True when the page has exactly the 4 icon links with the right sizes and ?v= equal to the current file hash.
function icons_ok(array $links): bool {
    global $root;
    if (count($links) !== count(ICON_LINKS)) return false;
    foreach (ICON_LINKS as $i => [$rel, $type, $sizes, $file]) {
        $expected = ICON_DIR . $file . '?v=' . hash_file('sha256', $root . '/scr/assets/images/favicon/' . $file);
        if ($links[$i] !== [$rel, $type, $sizes, $expected]) return false;
    }
    return true;
}
try {
    // ---- A. Files, layouts, scan (no server).
    $sizes = [];
    foreach (['favicon-16.png' => 16, 'favicon-32.png' => 32, 'favicon-48.png' => 48, 'favicon-192.png' => 192, 'favicon-512.png' => 512, 'apple-touch-icon.png' => 180] as $file => $size) {
        $info = @getimagesize($iconFile($file)); $sizes[$file] = $info && $info[0] === $size && $info[1] === $size && $info['mime'] === 'image/png';
    }
    $ico = (string) @file_get_contents($iconFile('favicon.ico'));
    $icoHeader = strlen($ico) >= 6 ? unpack('vreserved/vtype/vcount', substr($ico, 0, 6)) : [];
    $icoSizes = [];
    for ($i = 0; $i < ($icoHeader['count'] ?? 0); $i++) $icoSizes[] = ord($ico[6 + 16 * $i]) ?: 256;
    check(!in_array(false, $sizes, true) && is_file($iconFile('logo-motoparts.png')) && ($icoHeader['type'] ?? 0) === 1 && array_intersect([16, 32], $icoSizes) === [16, 32],
        'A: the 8 icon files exist; PNG sizes 16/32/48/192/512 and apple-touch 180; favicon.ico holds 16 and 32 (' . implode(',', $icoSizes) . ')');
    check(is_file($root . '/scr/favicon.ico') && hash_file('sha256', $root . '/scr/favicon.ico') === hash_file('sha256', $iconFile('favicon.ico')) && !is_file($root . '/favicon.ico'),
        'A: scr/favicon.ico is a copy of favicon/favicon.ico; no favicon outside scr/');
    $partial = file_get_contents($root . '/scr/frontend/includes/favicon.php');
    $layouts = [];
    foreach (['storefront', 'admin'] as $layout) {
        $header = file_get_contents($root . "/scr/frontend/includes/$layout/header.php");
        $head = substr($header, (int) strpos($header, '<head>'), (int) strpos($header, '</head>') - (int) strpos($header, '<head>'));
        $layouts[$layout] = substr_count($head, "require dirname(__DIR__) . '/favicon.php';") === 1;
    }
    check(str_starts_with($partial, "<?php\nif (!defined('MOTOPARTS_MVC_ENTRY'))") && str_contains($partial, 'Authenticate::BASE_URL') && str_contains($partial, "hash_file('sha256'")
        && !preg_match('/mysqli_|\$_(POST|GET)/', $partial) && $layouts === ['storefront' => true, 'admin' => true],
        'A: the shared partial is guarded, builds the URL from BASE_URL and ?v= from the file hash; both layouts include it inside <head>');
    // Scan: every file under scr/ (except vendor) that writes a <head> must have rel="icon" or include the partial.
    $withHead = []; $missing = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/scr', FilesystemIterator::SKIP_DOTS)) as $item) {
        $path = str_replace('\\', '/', substr($item->getPathname(), strlen($root) + 1));
        if (str_starts_with($path, 'scr/assets/vendor/') || !preg_match('/\.(php|html?)$/i', $path)) continue;
        $text = file_get_contents($item->getPathname());
        if (!preg_match('/<head[\s>]/i', $text)) continue;
        $withHead[] = $path;
        if (!str_contains($text, 'rel="icon"') && !str_contains($text, "/favicon.php'")) $missing[] = $path;
    }
    sort($withHead);
    check($missing === [] && $withHead === ['scr/errors/403.html', 'scr/errors/404.html', 'scr/errors/500.html', 'scr/frontend/includes/admin/header.php', 'scr/frontend/includes/storefront/header.php'],
        'A: scan: every file with a <head> has the icon links (' . implode(', ', $withHead) . ')' . ($missing ? ' — missing: ' . implode(', ', $missing) : ''));
    $errorsOk = [];
    foreach ([403, 404, 500] as $code) $errorsOk[] = icons_ok(icon_links(file_get_contents($root . "/scr/errors/$code.html")));
    check($errorsOk === [true, true, true], 'A: static error pages 403/404/500: the 4 icon links, ?v= equals the current file hash');
    // .htaccess: the root RedirectMatch hides docs/tests/... only; no rule under scr/ covers the favicon folder or .ico.
    $rootRules = file_get_contents($root . '/.htaccess');
    preg_match('/RedirectMatch 403 "([^"]+)"/', $rootRules, $m);
    $pattern = '~' . str_replace('~', '\~', $m[1] ?? 'missing') . '~';
    $blocked = array_filter(['/' . $project . '/scr/favicon.ico', ICON_DIR . 'favicon.ico', ICON_DIR . 'favicon-32.png'], static fn($p) => preg_match($pattern, $p));
    $scrRules = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/scr', FilesystemIterator::SKIP_DOTS)) as $item) {
        if ($item->getFilename() === '.htaccess') $scrRules[] = str_replace('\\', '/', substr($item->getPathname(), strlen($root) + 1));
    }
    sort($scrRules);
    $scrIco = array_filter($scrRules, static fn($f) => preg_match('/\bico\b|favicon/i', file_get_contents($root . '/' . $f)));
    check(isset($m[1]) && $blocked === [] && $scrRules === ['scr/assets/images/products/.htaccess', 'scr/backend/.htaccess', 'scr/frontend/.htaccess'] && $scrIco === [],
        'A: .htaccess does not block the favicon folder or .ico (rules only in images/products, backend, frontend)');
    $navbar = file_get_contents($root . '/scr/frontend/includes/storefront/navbar.php');
    check(str_contains($navbar, '<i class="bi bi-gear-wide-connected brand-icon" aria-hidden="true"></i> Moto<span class="brand-accent">Parts</span>') && !str_contains($navbar, 'favicon') && !str_contains($navbar, 'logo-motoparts'),
        'A: the navbar gear logo is unchanged (no favicon image in the navbar)');

    // ---- B. Isolated server: every page has the 4 links; each href answers 200 with an image type.
    $live->query("CREATE DATABASE `$testName` CHARACTER SET utf8mb4");
    $created = true;
    $db = new mysqli($host, $username, $password, $testName);
    $db->set_charset('utf8mb4');
    $db->query('SET FOREIGN_KEY_CHECKS=0');
    foreach (array_column($live->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetch_all(), 0) as $table) {
        $db->query(preg_replace('/AUTO_INCREMENT=\d+/', '', $live->query("SHOW CREATE TABLE `$table`")->fetch_row()[1]));
    }
    $db->query('SET FOREIGN_KEY_CHECKS=1');
    $db->query("INSERT INTO danh_muc (id,name,description) VALUES (1,'Bugi','Thử')");
    $db->query("INSERT INTO nguoi_dung (id,fullname,email,password,phone,role) VALUES (1,'Quản trị viên','quantri@vidu.vn','unused','0900000001','admin'),(2,'Khách thử','khach@vidu.vn','unused','0900000002','customer')");
    $db->query("INSERT INTO san_pham (id,category_id,name,price,image,brand,stock,description,created_at) VALUES (1,1,'Bugi thử',95000,'','Hãng thử',10,'Mô tả','2026-11-01 08:00:00')");
    mkdir($app, 0777, true);
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/scr', FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) as $item) {
        $target = $app . '/' . substr($item->getPathname(), strlen($root . '/scr') + 1);
        if ($item->isDir()) { if (!is_dir($target)) mkdir($target, 0777, true); continue; }
        if (str_contains($item->getPathname(), DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'products' . DIRECTORY_SEPARATOR)) continue;
        copy($item->getPathname(), $target);
    }
    file_put_contents($app . '/backend/config/database.php', "<?php if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; } mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); \$conn = new mysqli("
        . var_export($host, true) . ',' . var_export($username, true) . ',' . var_export($password, true) . ',' . var_export($testName, true) . "); \$conn->set_charset('utf8mb4');");
    // Session fixture (temporary copy only): ?id=N signs user N in, with product 1 in the cart.
    file_put_contents($app . '/p43-session.php', '<?php session_start(); $id = (int) ($_GET["id"] ?? 0); $_SESSION = $id ? ["user" => ["id" => $id], "cart_owner" => $id, "cart" => [1 => 1], "checkout_items" => [1 => 1], "checkout_source" => "cart"] : []; echo "ok";');
    $cookie = $temp . '/cookies.txt';
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
    fclose($socket);
    $server = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $temp], [0 => ['pipe', 'r'], 1 => ['file', $temp . '/server.log', 'a'], 2 => ['file', $temp . '/server.log', 'a']], $pipes);
    if (!is_resource($server)) throw new RuntimeException('Cannot start isolated PHP server.');
    fclose($pipes[0]);
    for ($attempt = 0; $attempt < 40; $attempt++) { $probe = @fsockopen('127.0.0.1', $port); if ($probe) { fclose($probe); break; } usleep(100000); }

    // [session, path, expected status]: guest, customer and Admin pages, the PHP 403/404 pages and the static error pages.
    $pages = [
        [0, 'index.php', 200], [0, 'pages/products.php', 200], [0, 'pages/product-detail.php?id=1', 200], [0, 'pages/login.php', 200], [0, 'pages/register.php', 200],
        [0, 'pages/product-detail.php?id=999999', 404],
        [2, 'pages/cart.php', 200], [2, 'pages/checkout.php', 200], [2, 'pages/favorites.php', 200], [2, 'pages/my-orders.php', 200], [2, 'pages/profile.php', 200],
        [2, 'pages/addresses.php', 200], [2, 'admin/index.php', 403],
        [1, 'admin/index.php', 200], [1, 'admin/products.php', 200], [1, 'admin/product-form.php', 200], [1, 'admin/product-form.php?id=1', 200],
        [1, 'admin/categories.php', 200], [1, 'admin/category-form.php', 200], [1, 'admin/customers.php', 200], [1, 'admin/customer-detail.php?id=2', 200],
        [1, 'admin/orders.php', 200], [1, 'admin/messages.php', 200], [1, 'admin/vehicles.php', 200],
        [0, 'errors/403.html', 200], [0, 'errors/404.html', 200], [0, 'errors/500.html', 200],
    ];
    $session = null; $hrefs = [];
    foreach ($pages as [$user, $path, $expected]) {
        if ($user !== $session) { request('p43-session.php?id=' . $user); $session = $user; }
        [$status, $html] = request($path);
        $links = icon_links($html);
        foreach ($links as $link) $hrefs[$link[3]] = true;
        check($status === $expected && icons_ok($links), "B: $path (" . ['khách', 'quản trị', 'khách hàng'][$user] . ", HTTP $status): the 4 icon links with ?v= = file hash");
    }
    $types = [];
    foreach (array_keys($hrefs) as $href) {
        [$status, $body, $type] = fetch_url('http://127.0.0.1:' . $port . $href);
        $file = basename((string) parse_url($href, PHP_URL_PATH));
        $types[] = $status === 200 && $body === file_get_contents($iconFile($file)) && (str_ends_with($file, '.ico') ? $icoType($type) : strtok($type, ';') === 'image/png');
    }
    check(count($hrefs) === 4 && !in_array(false, $types, true), 'B: the 4 icon hrefs answer 200 with the file and image/x-icon (or image/vnd.microsoft.icon) / image/png');
    [$status, $body, $type] = request('favicon.ico');
    check($status === 200 && $icoType($type) && $body === $ico, "B: /scr/favicon.ico answers 200 ($type)");

    // ---- C. Local Apache, read-only GET of static files and of an unknown URL (Apache's Vietnamese 404 page).
    $apache = 'http://localhost/' . $project . '/scr/';
    $apacheOk = [];
    foreach (['favicon.ico' => 'ico', 'assets/images/favicon/favicon.ico' => 'ico', 'assets/images/favicon/favicon-32.png' => 'png', 'assets/images/favicon/favicon-16.png' => 'png', 'assets/images/favicon/apple-touch-icon.png' => 'png'] as $path => $kind) {
        [$status, , $type] = fetch_url($apache . $path);
        $apacheOk[$path] = $status === 200 && ($kind === 'ico' ? $icoType($type) : strtok($type, ';') === 'image/png');
    }
    check(!in_array(false, $apacheOk, true), 'C: Apache serves /scr/favicon.ico and the favicon folder files with 200 and an image type');
    [$status] = fetch_url($apache . 'assets/images/favicon/');
    [$missingStatus, $missingPage] = fetch_url($apache . 'khong-co-trang-nay-' . bin2hex(random_bytes(4)) . '.html');
    check($status === 403 && $missingStatus === 404 && icons_ok(icon_links($missingPage)), 'C: Apache: no listing of the favicon folder (403); its 404 page has the 4 icon links');

    if (in_array('--browser', $argv, true)) {
        putenv('MOTOPARTS_UI_BASE_URL=http://127.0.0.1:' . $port . '/' . $project . '/scr/');
        passthru('node ' . escapeshellarg($root . '/tests/favicon-browser.mjs'), $exit);
        check($exit === 0, 'Browser checks (tab icon)');
    }
    echo "Completed $checks favicon checks. Live database untouched.\n";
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
