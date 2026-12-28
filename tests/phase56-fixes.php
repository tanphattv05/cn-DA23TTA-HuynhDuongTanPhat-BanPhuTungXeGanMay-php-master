<?php
// Phase 56: fixes from the project review. Admin asset versions, session cookie flags, .htaccess headers and blocks,
// old product image removed after a replace, footer "Liên hệ", Hãng / Dòng xe messages, no empty main.js.
// CLI only; isolated copy and temporary database, never the live data.
if (PHP_SAPI !== 'cli' || !in_array('--isolated', $argv, true)) {
    exit("Run: php tests/phase56-fixes.php --isolated\n");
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
function request($path, $data = null, array $headers = []) {
    global $port, $project, $cookie;
    $ch = curl_init('http://127.0.0.1:' . $port . '/' . $project . '/scr/' . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_HTTPHEADER => $headers,
        CURLOPT_COOKIEFILE => $cookie, CURLOPT_COOKIEJAR => $cookie, CURLOPT_TIMEOUT => 15]);
    if ($data !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    $raw = curl_exec($ch);
    if ($raw === false) throw new RuntimeException(curl_error($ch));
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    return [$status, substr($raw, $headerSize), substr($raw, 0, $headerSize)];
}
// A request with its own cookie (no jar), for the session cookie checks.
function bare($path, string $cookieHeader = ''): string {
    global $port, $project;
    $ch = curl_init('http://127.0.0.1:' . $port . '/' . $project . '/scr/' . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_NOBODY => false, CURLOPT_TIMEOUT => 15]);
    if ($cookieHeader !== '') curl_setopt($ch, CURLOPT_COOKIE, $cookieHeader);
    $raw = (string) curl_exec($ch);
    $size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    return substr($raw, 0, $size);
}
try {
    // ---- A. Static checks (Apache rules are not run by the PHP test server).
    $rules = file_get_contents($root . '/.htaccess');
    preg_match('/RedirectMatch 403 "([^"]+)"/', $rules, $m);
    $pattern = '~' . str_replace('~', '\~', $m[1] ?? 'missing') . '~';
    check(preg_match($pattern, '/' . $project . '/progress-report/BAO CAO.doc') && preg_match($pattern, '/' . $project . '/progress-report/')
        && preg_match($pattern, '/' . $project . '/docs/x') && !preg_match($pattern, '/' . $project . '/scr/pages/products.php'),
        '.htaccess: progress-report blocked with docs/tests..., website pages not blocked');
    check(preg_match('~<FilesMatch "\(\?i\)\\\\\.md\$">\s*Require all denied\s*</FilesMatch>~', $rules) === 1, '.htaccess: every .md file (README.md and other notes) denied');
    check(preg_match('~<IfModule mod_headers\.c>\s*Header always set X-Frame-Options "SAMEORIGIN"\s*Header always set X-Content-Type-Options "nosniff"\s*Header unset X-Powered-By\s*Header always unset X-Powered-By\s*</IfModule>~', $rules) === 1,
        '.htaccess: X-Frame-Options SAMEORIGIN, nosniff, X-Powered-By removed (inside IfModule mod_headers.c)');
    check(str_contains($rules, 'ErrorDocument 404 /' . $project . '/scr/errors/404.html'), '.htaccess: Vietnamese error pages kept');
    $footer = file_get_contents($root . '/scr/frontend/includes/storefront/footer.php');
    check(!str_contains($footer, 'main.js') && is_file($root . '/scr/assets/js/main.js'), 'Footer no longer loads the empty main.js (file kept for other references)');
    check(!str_contains($footer, '/' . $project . '/') && substr_count($footer, '<?= $baseUrl ?>/assets/') === 3, 'Footer uses $baseUrl, no hard-coded project path');
    check(!str_contains($footer, 'ghi chú đơn hàng') && str_contains($footer, '"Nhắn tin với cửa hàng"'), 'Footer: support text points to the "Nhắn tin với cửa hàng" button');
    check(!preg_match('/https?:\/\/(?!www\.google\.com\/maps)/', $footer . file_get_contents($root . '/scr/backend/Core/StoreInfo.php')) && !str_contains($footer, '<iframe'),
        'Footer: no CDN, no iframe (only the Google Maps search link)');
    $store = file_get_contents($root . '/scr/backend/config/store.php');
    // The owner fills in the real details here (phase 57 note), so accept either real values or the [ĐIỀN ...] placeholders.
    $storeOk = true;
    foreach (['STORE_NAME', 'STORE_ADDRESS', 'STORE_PHONE', 'STORE_EMAIL', 'STORE_HOURS'] as $constant) {
        $storeOk = $storeOk && substr_count($store, 'const ' . $constant . ' = ') === 1 && preg_match("/const $constant = '[^'\\r\\n]+';/u", $store) === 1;
    }
    check($storeOk && !preg_match('/define\(|mysqli_|\$_(GET|POST|REQUEST)/', $store),
        'backend/config/store.php: the single place with the 5 store details (real values or [ĐIỀN ...] placeholders), nothing else');
    $bootstrap = file_get_contents($root . '/scr/backend/bootstrap.php');
    check(str_contains($bootstrap, "session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/'])")
        && str_contains($bootstrap, "ini_set('session.use_strict_mode', '1')"), 'bootstrap.php sets the session cookie flags and strict mode');

    // ---- Isolated copy + temporary database.
    $live->query("CREATE DATABASE `$testName` CHARACTER SET utf8mb4");
    $created = true;
    $db = new mysqli($host, $username, $password, $testName);
    $db->set_charset('utf8mb4');
    $db->query('SET FOREIGN_KEY_CHECKS=0');
    foreach ($live->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetch_all() as [$table]) {
        $schema = $live->query('SHOW CREATE TABLE `' . $table . '`')->fetch_row()[1];
        $db->query(preg_replace('/AUTO_INCREMENT=\d+/', 'AUTO_INCREMENT=1', $schema));
    }
    $db->query('SET FOREIGN_KEY_CHECKS=1');
    $db->query("INSERT INTO nguoi_dung (id,fullname,email,password,role) VALUES (1,'Admin','admin@test.invalid','unused','admin')");
    $db->query("INSERT INTO danh_muc (id,name) VALUES (1,'Danh mục')");
    $db->query("INSERT INTO san_pham (id,category_id,name,price,image,brand,stock,description) VALUES
        (1,1,'SP riêng',1000,'cu-rieng.png','H',5,''),(2,1,'SP chung A',1000,'chung.png','H',5,''),
        (3,1,'SP chung B',1000,'chung.png','H',5,''),(4,1,'SP đường dẫn lạ',1000,'../ngoai-thu-muc.txt','H',5,''),
        (5,1,'SP giữ ảnh',1000,'giu-anh.png','H',5,'')");
    $db->query("INSERT INTO hang_xe (id,name) VALUES (1,'Honda')");
    $db->query("INSERT INTO dong_xe (id,brand_id,name) VALUES (1,1,'Lead')");

    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/scr', FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root . '/scr') + 1));
        // CSS/JS (and Chart.js for the dashboard) so the ?v= hashes are computed from real files.
        $isAsset = preg_match('~\Aassets/(css|js|vendor/chartjs)/~', $relative) === 1;
        if ($file->getExtension() !== 'php' && !$isAsset) continue;
        $target = $app . '/' . $relative;
        if (!is_dir(dirname($target))) mkdir(dirname($target), 0777, true);
        copy($file->getPathname(), $target);
    }
    $images = $app . '/assets/images/products';
    mkdir($images, 0777, true);
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR4nGNgYGD4DwABBAEAwS2OUAAAAABJRU5ErkJggg==');
    foreach (['cu-rieng.png', 'chung.png', 'giu-anh.png'] as $name) file_put_contents($images . '/' . $name, $png);
    file_put_contents($app . '/assets/images/ngoai-thu-muc.txt', 'không được xóa');
    file_put_contents($app . '/backend/config/database.php', "<?php if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; } mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); \$conn = new mysqli("
        . var_export($host, true) . ',' . var_export($username, true) . ',' . var_export($password, true) . ',' . var_export($testName, true) . "); \$conn->set_charset('utf8mb4');");
    // Real-looking contact details (with HTML and quotes) in the copy only, to check the links and the escaping.
    file_put_contents($app . '/backend/config/store.php', "<?php if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }\n"
        . "const STORE_NAME = 'Moto <b>Parts</b>';\nconst STORE_ADDRESS = '12 \"Lê Lợi\", Q.1 & <TP HCM>';\n"
        . "const STORE_PHONE = '0909 123 456';\nconst STORE_EMAIL = 'lienhe@motoparts.test';\nconst STORE_HOURS = 'Thứ 2 – Chủ nhật: 7:30 – 20:00';\n");
    file_put_contents($app . '/test-session.php', '<?php session_start(); $_SESSION["user"] = ["id" => (int) $_GET["id"]];');
    $cookie = $temp . '/cookies.txt';
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
    fclose($socket);
    $server = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $temp],
        [0 => ['pipe','r'], 1 => ['file',$temp . '/server.log','a'], 2 => ['file',$temp . '/server.log','a']], $pipes);
    fclose($pipes[0]);
    for ($attempt = 0; $attempt < 40; $attempt++) { $probe = @fsockopen('127.0.0.1', $port); if ($probe) { fclose($probe); break; } usleep(100000); }

    // ---- B. Session cookie: HttpOnly + SameSite=Lax; strict mode refuses an ID the server did not create.
    $headers = bare('pages/login.php');
    check(preg_match('/^Set-Cookie: PHPSESSID=[^;\r\n]+; path=\/; HttpOnly; SameSite=Lax\r?$/mi', $headers) === 1, 'Session cookie has HttpOnly and SameSite=Lax');
    $headers = bare('pages/login.php', 'PHPSESSID=kethutudattenphienabc123');
    check(preg_match('/^Set-Cookie: PHPSESSID=([^;\r\n]+)/mi', $headers, $sid) === 1 && $sid[1] !== 'kethutudattenphienabc123',
        'Strict mode: a session ID chosen by the client is replaced by a new one');

    // ---- C. Footer "Liên hệ": escaped values, tel: / mailto: / Google Maps links (new tab, noopener noreferrer).
    $home = request('index.php')[1];
    $address = '12 "Lê Lợi", Q.1 & <TP HCM>';
    $mapUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($address);
    check(str_contains($home, '<h2>Liên hệ</h2>') && str_contains($home, 'Moto &lt;b&gt;Parts&lt;/b&gt;') && !str_contains($home, 'Moto <b>Parts</b>')
        && str_contains($home, '12 &quot;Lê Lợi&quot;, Q.1 &amp; &lt;TP HCM&gt;'), 'Footer: name and address escaped');
    check(str_contains($home, '<a href="' . htmlspecialchars($mapUrl, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener noreferrer" title="Xem bản đồ">12 &quot;Lê Lợi&quot;, Q.1 &amp; &lt;TP HCM&gt;<span class="visually-hidden"> (xem bản đồ, mở tab mới)</span></a>'),
        'Footer: the address itself opens Google Maps search with the urlencoded address in a new tab');
    check(!str_contains($home, 'bi-map') && !preg_match('/>\\s*Xem bản đồ/u', $home),
        'Footer: no separate "Xem bản đồ" line under the address');
    check(str_contains($home, '<a href="tel:0909123456">0909 123 456</a>') && str_contains($home, '<a href="mailto:lienhe@motoparts.test">lienhe@motoparts.test</a>'),
        'Footer: phone as tel: link, email as mailto: link');
    foreach (['bi-geo-alt', 'bi-telephone', 'bi-envelope', 'bi-clock'] as $icon) $icons[] = str_contains($home, 'class="bi ' . $icon . '"');
    check(!in_array(false, $icons, true) && str_contains($home, 'Thứ 2 – Chủ nhật: 7:30 – 20:00'), 'Footer: local Bootstrap Icons and opening hours');
    check(!str_contains($home, 'assets/js/main.js') && str_contains($home, 'src="/' . $project . '/scr/assets/vendor/bootstrap-5.3.3/js/bootstrap.bundle.min.js"'),
        'Home page: no main.js, Bootstrap bundle still loaded from $baseUrl');
    require_once $root . '/scr/backend/Core/StoreInfo.php';
    check(\MotoParts\App\Core\StoreInfo::placeholder('[ĐIỀN SỐ ĐIỆN THOẠI]') && !\MotoParts\App\Core\StoreInfo::placeholder('0909 123 456'),
        'Placeholder values ([ĐIỀN ...]) are recognised (shown as text, no broken tel:/mailto:/map link)');

    // ---- D. Admin pages: asset versions are the real file hashes, no hash_file warning.
    request('test-session.php?id=1');
    [$status, $html] = request('admin/index.php');
    $versions = [];
    foreach (['css/date-input.css', 'css/form-controls.css', 'css/admin-buttons.css', 'js/date-input.js', 'js/form-validation-vi.js'] as $asset) {
        $versions[] = str_contains($html, '/assets/' . $asset . '?v=' . hash_file('sha256', $root . '/scr/assets/' . $asset) . '"');
    }
    check($status === 200 && !in_array(false, $versions, true), 'Admin header/footer: ?v= is the SHA-256 of each CSS/JS file (5 files)');
    preg_match('/name="csrf_token" value="([^"]+)"/', request('admin/vehicles.php')[1], $match);
    $token = $match[1];

    // ---- E. Hãng / Dòng xe messages: green on success, red on errors.
    $vehicle = static fn(array $fields) => request('admin/save-vehicle.php', http_build_query($fields + ['csrf_token' => $token, 'return' => []]));
    $flash = static function (string $type) { $html = request('admin/vehicles.php?type=' . $type)[1]; return preg_match('/<div class="alert alert-(\w+)" role="(\w+)">([^<]*)<\/div>/', $html, $m) ? [$m[1], $m[2], $m[3]] : null; };
    $vehicle(['type' => 'brands', 'id' => '', 'operation' => 'save', 'value' => 'Yamaha']);
    check($flash('brands') === ['success', 'status', 'Đã thêm hãng xe &quot;Yamaha&quot;.'], 'Add brand: green "Đã thêm hãng xe "Yamaha"."');
    $yamaha = (int) $db->query("SELECT id FROM hang_xe WHERE name='Yamaha'")->fetch_row()[0];
    $vehicle(['type' => 'brands', 'id' => (string) $yamaha, 'operation' => 'save', 'value' => 'Yamaha VN']);
    check($flash('brands') === ['success', 'status', 'Đã cập nhật hãng xe &quot;Yamaha VN&quot;.'], 'Edit brand: green "Đã cập nhật hãng xe …"');
    $vehicle(['type' => 'models', 'id' => '', 'operation' => 'save', 'value' => 'Vision', 'parent' => '1']);
    check($flash('models') === ['success', 'status', 'Đã thêm dòng xe &quot;Vision&quot;.'], 'Add model: green "Đã thêm dòng xe …"');
    $vehicle(['type' => 'models', 'id' => '1', 'operation' => 'save', 'value' => 'Vision', 'parent' => '1']);
    check($flash('models') === ['danger', 'alert', 'Tên đã tồn tại trong phạm vi này.'], 'Duplicate model name: red error');
    // Phase 59: delete is rejected (red), "Ẩn" works for brands too (green).
    $noDelete = 'Không được xóa hãng xe hoặc dòng xe. Hãy bấm &quot;Ẩn&quot; để không hiển thị ở trang bán hàng.';
    $vehicle(['type' => 'brands', 'id' => '1', 'operation' => 'delete']);
    check($flash('brands') === ['danger', 'alert', $noDelete]
        && (int) $db->query('SELECT COUNT(*) FROM hang_xe WHERE id=1')->fetch_row()[0] === 1, 'Delete a brand: red error, brand kept');
    $vehicle(['type' => 'brands', 'id' => (string) $yamaha, 'operation' => 'hide']);
    check($flash('brands') === ['success', 'status', 'Đã ẩn hãng xe &quot;Yamaha VN&quot;.'], 'Hide brand: green "Đã ẩn hãng xe "Yamaha VN"."');
    $vision = (int) $db->query("SELECT id FROM dong_xe WHERE name='Vision'")->fetch_row()[0];
    $vehicle(['type' => 'models', 'id' => (string) $vision, 'operation' => 'delete']);
    check($flash('models') === ['danger', 'alert', $noDelete]
        && (int) $db->query('SELECT COUNT(*) FROM dong_xe WHERE id=' . $vision)->fetch_row()[0] === 1, 'Delete a model: red error, model kept');
    $vehicle(['type' => 'models', 'id' => '1', 'operation' => 'hide']);
    check($flash('models') === ['success', 'status', 'Đã ẩn dòng xe &quot;Lead&quot;.'], 'Hide model: green');
    request('admin/save-vehicle.php', http_build_query(['type' => 'models', 'id' => '1', 'operation' => 'show', 'csrf_token' => 'sai']));
    check($flash('models') === ['danger', 'alert', 'Phiên gửi biểu mẫu không hợp lệ.'], 'Bad CSRF: red error');

    // ---- F. Product image replaced: the old file goes only after a successful save, only when unused.
    $save = static function (int $id, ?string $csrf = null, bool $withImage = true) use ($token, $temp, $png) {
        $fields = ['id' => (string) $id, 'name' => 'SP ' . $id, 'category_id' => '1', 'price' => '1000', 'brand' => 'H', 'stock' => '5',
            'description' => '', 'csrf_token' => $csrf ?? $token];
        if ($withImage) { file_put_contents($temp . '/upload.png', $png); $fields['image'] = new CURLFile($temp . '/upload.png', 'image/png', 'moi.png'); }
        return request('admin/save-product.php', $fields);
    };
    $image = static fn(int $id): string => (string) $db->query("SELECT image FROM san_pham WHERE id=$id")->fetch_row()[0];
    $files = static fn(): array => array_values(array_diff(scandir($images), ['.', '..']));
    $save(1);
    $new1 = $image(1);
    check(preg_match('/\A[0-9a-f]{48}\.png\z/', $new1) && is_file($images . '/' . $new1) && !is_file($images . '/cu-rieng.png'),
        'Replace image of product 1: new random file saved, the old file (used by nobody) deleted');
    $save(2);
    check($image(2) !== 'chung.png' && is_file($images . '/chung.png') && $image(3) === 'chung.png', 'Old image still used by another product: file kept');
    $before = $files();
    $save(3, 'sai');
    check($image(3) === 'chung.png' && is_file($images . '/chung.png') && $files() === $before, 'Save failed (bad CSRF): old image kept, no new file left');
    $save(5, null, false);
    check($image(5) === 'giu-anh.png' && is_file($images . '/giu-anh.png'), 'Save without a new image: old image kept');
    $save(4);
    check($image(4) !== '../ngoai-thu-muc.txt' && is_file($app . '/assets/images/ngoai-thu-muc.txt'), 'Odd image value with a path: nothing outside the product folder is deleted');

    // ---- G. No PHP warning in the test server log (hash_file, undefined variables...).
    $log = (string) @file_get_contents($temp . '/server.log');
    check(!preg_match('/hash_file|Warning|Notice|Fatal|Deprecated/i', $log), 'Server log: no PHP warning/notice/fatal');

    echo "Completed $checks phase 56 checks. Live database untouched.\n";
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
