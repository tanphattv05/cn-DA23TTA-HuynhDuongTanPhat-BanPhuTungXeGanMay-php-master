<?php
// CLI only (phase 44): the storefront header sticks to the top, hides while scrolling down and comes back on scrolling
// up (navbar-scroll.js); it stays while a menu is open or the keyboard is in it; Admin is untouched. Builds an isolated
// copy (all tables from the live schema, fixture rows, temporary scr copy, PHP built-in server); never writes to the
// live database. Run: php tests/header-scroll.php --isolated [--browser]
if (PHP_SAPI !== 'cli' || !in_array('--isolated', $argv, true)) {
    exit("Run: php tests/header-scroll.php --isolated [--browser]\n");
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
const SCRIPT = '/cn-DA23TTA-HuynhDuongTanPhat-BanPhuTungXeGanMay-php-master/scr/assets/js/navbar-scroll.js?v=';
try {
    // ---- A. Code: one shared script, loaded by the storefront layout only; CSS for sticky + slide.
    $js = file_get_contents($root . '/scr/assets/js/navbar-scroll.js');
    $css = file_get_contents($root . '/scr/assets/css/style.css');
    $footer = file_get_contents($root . '/scr/frontend/includes/storefront/footer.php');
    $admin = implode('', array_map('file_get_contents', glob($root . '/scr/frontend/includes/admin/*.php')));
    check(substr_count($footer, "/assets/js/navbar-scroll.js?v=<?= hash_file('sha256', dirname(__DIR__, 3) . '/assets/js/navbar-scroll.js') ?>\" defer></script>") === 1
        && !str_contains($admin, 'navbar-scroll') && !str_contains(file_get_contents($root . '/scr/frontend/includes/storefront/header.php'), 'navbar-scroll'),
        'A: navbar-scroll.js is loaded once, defer, with ?v=file hash, by the storefront footer only (not by Admin)');
    check(str_contains($js, "{passive: true}") && str_contains($js, 'requestAnimationFrame(update)') && str_contains($js, 'const STEP = 8;')
        && !preg_match('/https?:|import |jQuery|\$\(/', $js), 'A: passive scroll listener, one update per animation frame, 8px step; no library or remote code');
    check(str_contains($css, '.storefront-body .storefront-header { position:sticky; top:0; z-index:1020; transition:transform .2s ease; }')
        && str_contains($css, '.storefront-body .storefront-header.is-hidden { transform:translateY(-100%); }')
        && str_contains($css, 'html { scroll-padding-top:var(--mp-header-h, 0px); }')
        && preg_match('/\.chat-widget \{ position:fixed;[^}]*z-index:1040;/', $css)
        && str_contains($css, '@media (prefers-reduced-motion:reduce) { .storefront-body .storefront-header { transition:none; } }'),
        'A: style.css: sticky header (z-index 1020, under the chat box 1040), slide class, scroll-padding-top; no slide with reduced motion');
    check(!str_contains(file_get_contents($root . '/scr/admin/assets/adminlte/css/adminlte.css'), 'navbar-scroll') && !preg_match('/is-hidden/', $admin),
        'A: Admin layout and CSS untouched by the scroll behaviour');

    // ---- B. Isolated pages: the storefront pages carry the script, Admin does not.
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
    mkdir($app, 0777, true);
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/scr', FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) as $item) {
        $target = $app . '/' . substr($item->getPathname(), strlen($root . '/scr') + 1);
        if ($item->isDir()) { if (!is_dir($target)) mkdir($target, 0777, true); continue; }
        if (str_contains($item->getPathname(), DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'products' . DIRECTORY_SEPARATOR) && !in_array($item->getFilename(), $photos, true)) continue;
        copy($item->getPathname(), $target);
    }
    file_put_contents($app . '/backend/config/database.php', "<?php if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; } mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); \$conn = new mysqli("
        . var_export($host, true) . ',' . var_export($username, true) . ',' . var_export($password, true) . ',' . var_export($testName, true) . "); \$conn->set_charset('utf8mb4');");
    // Session fixture (temporary copy only): ?id=N signs user N in.
    file_put_contents($app . '/p44-session.php', '<?php session_start(); $id = (int) ($_GET["id"] ?? 0); $_SESSION = $id ? ["user" => ["id" => $id], "cart_owner" => $id, "cart" => []] : []; echo "ok";');
    $cookie = $temp . '/cookies.txt';
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
    fclose($socket);
    $server = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $temp], [0 => ['pipe', 'r'], 1 => ['file', $temp . '/server.log', 'a'], 2 => ['file', $temp . '/server.log', 'a']], $pipes);
    if (!is_resource($server)) throw new RuntimeException('Cannot start isolated PHP server.');
    fclose($pipes[0]);
    for ($attempt = 0; $attempt < 40; $attempt++) { $probe = @fsockopen('127.0.0.1', $port); if ($probe) { fclose($probe); break; } usleep(100000); }

    $hash = hash_file('sha256', $root . '/scr/assets/js/navbar-scroll.js');
    foreach ([[0, 'index.php'], [0, 'pages/products.php'], [0, 'pages/product-detail.php?id=1'], [0, 'pages/login.php'], [2, 'pages/cart.php'], [2, 'pages/favorites.php']] as [$user, $path]) {
        request('p44-session.php?id=' . $user);
        [$status, $html] = request($path);
        check($status === 200 && substr_count($html, SCRIPT . $hash . '"') === 1 && substr_count($html, '<header class="storefront-header">') === 1, "B: $path: one storefront header and navbar-scroll.js (current hash)");
    }
    request('p44-session.php?id=1');
    [$status, $html] = request('admin/index.php');
    check($status === 200 && !str_contains($html, 'navbar-scroll') && !str_contains($html, 'storefront-header'), 'B: admin/index.php: no navbar-scroll.js, no storefront header');

    if (in_array('--browser', $argv, true)) {
        putenv('MOTOPARTS_UI_BASE_URL=http://127.0.0.1:' . $port . '/' . $project . '/scr/');
        passthru('node ' . escapeshellarg($root . '/tests/header-scroll-browser.mjs'), $exit);
        check($exit === 0, 'Browser checks (header hides on scroll down, shows on scroll up)');
    }
    echo "Completed $checks header scroll checks. Live database untouched.\n";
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
