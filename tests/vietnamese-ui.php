<?php
// CLI only (phase 37): every text a user sees or hears is Vietnamese. Builds an isolated copy (all tables from
// the live schema, fixture rows, temporary scr copy, PHP built-in server); never writes to the live database.
// Run: php tests/vietnamese-ui.php --isolated [--browser]
if (PHP_SAPI !== 'cli' || !in_array('--isolated', $argv, true)) {
    exit("Run: php tests/vietnamese-ui.php --isolated [--browser]\n");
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
// --audit prints every failure and goes on (used to list what to translate); normal runs stop at the first.
function check($condition, $label) {
    global $checks, $argv;
    if (!$condition && in_array('--audit', $argv, true)) { echo "FAIL: $label
"; return; }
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
// English words that must not reach a user (phase 37 list), matched as whole words, case-insensitively.
const FORBIDDEN = ['admin','dashboard','top','completed','pending','confirmed','shipping','cancelled','cod','chat','login','logout','sign','register',
    'cart','checkout','order','search','submit','cancel','close','ok','yes','no','next','previous','prev','page','menu','home','profile','account',
    'settings','upload','file','choose','error','invalid','please','must','required','success','warning','not found','forbidden','server','online',
    'hotline','sale','banner','avatar','view','edit','delete','save','back','more','all','filter','reset','total','price','status','date'];
function forbidden_words(string $text): array {
    $found = [];
    global $argv;
    foreach (FORBIDDEN as $word) if (preg_match('/(?<![\p{L}\p{N}])' . preg_quote($word, '/') . '(?![\p{L}\p{N}])/iu', $text, $m, PREG_OFFSET_CAPTURE)) {
        $found[] = $word;
        if (in_array('--audit', $argv, true)) echo '    [' . $word . '] …' . preg_replace('/\s+/u', ' ', substr($text, max(0, $m[0][1] - 50), 110)) . "…
";
    }
    return $found;
}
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
    // Fixture rows (Vietnamese and brand names, like the real shop).
    $db->query("INSERT INTO danh_muc (id,name,description) VALUES (1,'Bugi','Bugi đánh lửa'),(2,'Nhớt xe','Dầu nhớt động cơ'),(3,'Lốp xe','Lốp và săm')");
    $db->query("INSERT INTO nguoi_dung (id,fullname,email,password,phone,role) VALUES (1,'Quản trị viên','quantri@vidu.vn','unused','0900000001','admin'),(2,'Nguyễn Văn An','an@vidu.vn','unused','0901234567','customer')");
    $db->query("INSERT INTO san_pham (id,category_id,name,price,image,brand,stock,description) VALUES
        (1,1,'Bugi NGK Iridium',150000,'',  'NGK',8,'Bugi bạch kim cho xe tay ga'),(2,2,'Nhớt Motul 3100',120000,'','Motul',3,'Nhớt tổng hợp'),
        (3,3,'Lốp Michelin City',450000,'','Michelin',0,'Lốp không săm'),(4,1,'Bugi Denso U22',90000,'','Denso',20,'Bugi thường')");
    $db->query("INSERT INTO hang_xe (id,name) VALUES (1,'Honda'),(2,'Yamaha')");
    $db->query("INSERT INTO dong_xe (id,brand_id,name) VALUES (1,1,'Vision'),(2,1,'Lead'),(3,2,'Exciter')");
    $db->query("INSERT INTO xe_tuong_thich (product_id,vehicle_model_id) VALUES (1,1),(1,2),(2,3),(4,1)");
    foreach ([['completed','2026-11-10 09:30:00'],['pending','2026-11-21 22:05:00'],['confirmed','2026-11-19 08:00:00'],['shipping','2026-11-20 10:00:00'],['cancelled','2026-11-18 11:00:00']] as $i => [$status, $date]) {
        $db->query("INSERT INTO don_hang (id,user_id,fullname,phone,address,note,total,status,created_at) VALUES (" . ($i + 1) . ",2,'Nguyễn Văn An','0901234567','12 Lê Lợi, Quận 1','Giao giờ hành chính',300000,'$status','$date')");
        $db->query("INSERT INTO chi_tiet_don_hang (order_id,product_id,quantity,price) VALUES (" . ($i + 1) . ",1,2,150000)");
    }
    $db->query("INSERT INTO yeu_thich (user_id,product_id) VALUES (2,1)");
    $db->query("INSERT INTO danh_gia_san_pham (user_id,product_id,rating,comment) VALUES (2,1,5,'Bugi tốt, xe chạy êm.')");
    $db->query("INSERT INTO dia_chi_giao_hang (user_id,fullname,phone,address,is_default) VALUES (2,'Nguyễn Văn An','0901234567','12 Lê Lợi, Quận 1',1)");
    $db->query("INSERT INTO cuoc_tro_chuyen (id,user_id,last_message_at) VALUES (1,2,'2026-11-21 22:10:00')");
    $db->query("INSERT INTO tin_nhan (conversation_id,sender_role,sender_id,body,created_at) VALUES (1,'customer',2,'Shop ơi, bugi có hợp xe Vision không?','2026-11-21 21:58:00'),(1,'admin',1,'Dạ có ạ.','2026-11-21 22:05:00')");
    // Temporary copy of the whole scr (PHP, assets, vendor) with the test database.
    mkdir($app, 0777, true);
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/scr', FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) as $item) {
        $target = $app . '/' . substr($item->getPathname(), strlen($root . '/scr') + 1);
        if ($item->isDir()) { if (!is_dir($target)) mkdir($target, 0777, true); continue; }
        if (str_contains($item->getPathname(), DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'products' . DIRECTORY_SEPARATOR)) continue;
        if (!is_dir(dirname($target))) mkdir(dirname($target), 0777, true);
        copy($item->getPathname(), $target);
    }
    @mkdir($app . '/assets/images/products', 0777, true);
    file_put_contents($app . '/backend/config/database.php', "<?php if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; } mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); \$conn = new mysqli("
        . var_export($host, true) . ',' . var_export($username, true) . ',' . var_export($password, true) . ',' . var_export($testName, true) . "); \$conn->set_charset('utf8mb4');");
    // Session fixture (temporary copy only): ?id=1 Admin, ?id=2 customer with a cart, ?id=0 guest.
    file_put_contents($app . '/vi-session.php', '<?php session_start(); $id = (int) ($_GET["id"] ?? 0); $_SESSION = $id ? ["user" => ["id" => $id], "cart_owner" => $id, "cart" => [1 => 2, 2 => 1], "checkout_items" => [1 => 2, 2 => 1], "checkout_source" => "cart"] : []; if (isset($_GET["done"])) { $_SESSION["completed_order_id"] = 2; $_SESSION["completed_order_user_id"] = 2; } echo "ok";');
    $cookie = $temp . '/cookies.txt';
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
    fclose($socket);
    $server = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $temp], [0 => ['pipe', 'r'], 1 => ['file', $temp . '/server.log', 'a'], 2 => ['file', $temp . '/server.log', 'a']], $pipes);
    if (!is_resource($server)) throw new RuntimeException('Cannot start isolated PHP server.');
    fclose($pipes[0]);
    for ($attempt = 0; $attempt < 40; $attempt++) { $probe = @fsockopen('127.0.0.1', $port); if ($probe) { fclose($probe); break; } usleep(100000); }

    // Database values are data, not interface text: they are removed before the word check.
    $data = [];
    foreach (array_column($db->query('SHOW TABLES')->fetch_all(), 0) as $table) {
        foreach ($db->query("SELECT * FROM `$table`")->fetch_all(MYSQLI_ASSOC) as $row) foreach ($row as $value) {
            // Enum codes stored in the database (completed, pending, admin…) are not shown as data: keep them checked.
            if (is_string($value) && mb_strlen($value) > 1 && !is_numeric($value) && !preg_match('/\A[a-z_]+\z/', $value)) $data[$value] = true;
        }
    }
    $data = array_keys($data); usort($data, static fn($a, $b) => mb_strlen($b) <=> mb_strlen($a));
    $exceptions = ['MotoParts', 'Email', 'email'];
    $clean = static function (string $text) use ($data, $exceptions): string {
        return str_replace(array_merge($data, $exceptions), ' ', $text);
    };
    // Visible / audible text of a page: body text (no script/style), <title>, button values, placeholder, title,
    // aria-label, alt, and the lang of <html>.
    $visible = static function (string $html): array {
        $doc = new DOMDocument(); @$doc->loadHTML('<?xml encoding="UTF-8">' . $html); $xp = new DOMXPath($doc);
        foreach (iterator_to_array($xp->query('//script|//style|//noscript|//template')) as $node) $node->parentNode->removeChild($node);
        $parts = [$xp->query('//body')->item(0)?->textContent ?? '', $xp->query('//title')->item(0)?->textContent ?? ''];
        foreach ($xp->query('//*[@placeholder or @title or @aria-label or @alt]') as $node) foreach (['placeholder', 'title', 'aria-label', 'alt'] as $attribute) if ($node->hasAttribute($attribute)) $parts[] = $node->getAttribute($attribute);
        foreach ($xp->query('//input[@type="submit" or @type="button" or @type="reset"]/@value|//button/@value') as $value) if (!preg_match('/\A[a-z_]+\z/', $value->value)) $parts[] = $value->value;
        return [implode("\n", $parts), $xp->query('/html')->item(0)?->getAttribute('lang')];
    };
    $violations = [];
    $scan = static function (string $label, string $path, string $session) use (&$violations, $visible, $clean): array {
        request('vi-session.php?' . $session);
        [$status, $body, $headers] = request($path);
        if (stripos($headers, 'application/json') !== false) {
            $strings = []; $json = json_decode($body, true) ?: []; array_walk_recursive($json, static function ($v, $k) use (&$strings) { if (is_string($v) && !in_array($k, ['body', 'name', 'time'], true) && !preg_match('/\A[a-z_]+\z/', $v)) $strings[] = $v; });
            $text = implode("\n", $strings); $lang = 'vi';
        } else {
            [$text, $lang] = $visible($body);
        }
        $words = forbidden_words($clean($text));
        if ($words) $violations[$label] = $words;
        return [$status, $lang, $words];
    };
    $pages = [
        // Guest.
        ['Trang chủ (khách)', 'index.php', 'id=0'], ['Sản phẩm (khách)', 'pages/products.php', 'id=0'], ['Sản phẩm lọc xe', 'pages/products.php?vehicle_brand=1&vehicle_model=1', 'id=0'],
        ['Sản phẩm tìm 0 kết quả', 'pages/products.php?q=zzzz', 'id=0'], ['Sản phẩm bộ lọc sai', 'pages/products.php?category=abc&min_price=x', 'id=0'],
        ['Chi tiết sản phẩm (khách)', 'pages/product-detail.php?id=1', 'id=0'], ['Chi tiết hết hàng', 'pages/product-detail.php?id=3', 'id=0'], ['Chi tiết không tồn tại', 'pages/product-detail.php?id=999', 'id=0'],
        ['Đăng nhập', 'pages/login.php', 'id=0'], ['Đăng ký', 'pages/register.php', 'id=0'],
        ['Chat JSON (khách)', 'pages/chat.php?after_id=0', 'id=0'],
        // Customer.
        ['Trang chủ (khách hàng)', 'index.php', 'id=2'], ['Chi tiết sản phẩm (khách hàng)', 'pages/product-detail.php?id=1', 'id=2'], ['Giỏ hàng', 'pages/cart.php', 'id=2'],
        ['Thanh toán', 'pages/checkout.php', 'id=2'], ['Đặt hàng thành công', 'pages/order-success.php', 'id=2&done=1'], ['Đơn hàng của tôi', 'pages/my-orders.php', 'id=2'],
        ['Chi tiết đơn (khách hàng)', 'pages/order-detail.php?id=1', 'id=2'], ['Chi tiết đơn không phải của mình', 'pages/order-detail.php?id=999', 'id=2'], ['Yêu thích', 'pages/favorites.php', 'id=2'],
        ['Hồ sơ', 'pages/profile.php', 'id=2'], ['Sổ địa chỉ', 'pages/addresses.php', 'id=2'], ['Chat JSON (khách hàng)', 'pages/chat.php?after_id=0', 'id=2'], ['Chat JSON tham số sai', 'pages/chat.php?after_id=x', 'id=2'],
        ['Trang quản trị khi là khách hàng', 'admin/index.php', 'id=2'],
        // Admin.
        ['Quản trị — tổng quan', 'admin/index.php', 'id=1'], ['Quản trị — tổng quan theo tháng', 'admin/index.php?from=01/01/2026&to=30/11/2026&period=month', 'id=1'],
        ['Quản trị — tổng quan bộ lọc sai', 'admin/index.php?from=31/02/2026', 'id=1'], ['Quản trị — đơn hàng', 'admin/orders.php', 'id=1'],
        ['Quản trị — đơn hàng bộ lọc sai', 'admin/orders.php?from=abc', 'id=1'], ['Quản trị — chi tiết đơn', 'admin/order-detail.php?id=2', 'id=1'],
        ['Quản trị — sản phẩm', 'admin/products.php', 'id=1'], ['Quản trị — thêm sản phẩm', 'admin/product-form.php', 'id=1'], ['Quản trị — sửa sản phẩm', 'admin/product-form.php?id=1', 'id=1'],
        ['Quản trị — danh mục', 'admin/categories.php', 'id=1'], ['Quản trị — thêm danh mục', 'admin/category-form.php', 'id=1'], ['Quản trị — sửa danh mục', 'admin/category-form.php?id=1', 'id=1'],
        ['Quản trị — khách hàng', 'admin/customers.php', 'id=1'], ['Quản trị — chi tiết khách hàng', 'admin/customer-detail.php?id=2', 'id=1'],
        ['Quản trị — tin nhắn', 'admin/messages.php', 'id=1'], ['Quản trị — hội thoại', 'admin/messages.php?id=1', 'id=1'], ['Quản trị — tin nhắn JSON', 'admin/chat-messages.php?id=1&after_id=0', 'id=1'],
        ['Quản trị — hãng/dòng xe', 'admin/vehicles.php', 'id=1'], ['Quản trị — dòng xe', 'admin/vehicles.php?type=models', 'id=1'], ['Quản trị — sửa hãng xe', 'admin/vehicles.php?type=brands&id=1', 'id=1'], ['Quản trị — sửa dòng xe', 'admin/vehicles.php?type=models&id=1', 'id=1'],
        ['Giỏ hàng khi là quản trị', 'pages/cart.php', 'id=1'], ['Chat JSON khi là quản trị', 'pages/chat.php?after_id=0', 'id=1'],
    ];
    foreach ($pages as [$label, $path, $session]) {
        [$status, $lang, $words] = $scan($label, $path, $session);
        check($lang === 'vi' && !$words, $label . ' (' . $path . ', HTTP ' . $status . '): lang="vi", no English word' . ($words ? ' — found: ' . implode(', ', $words) : ''));
    }
    // POST error messages (JSON and redirects) are Vietnamese too.
    request('vi-session.php?id=2');
    [$status, $body] = request('pages/chat.php', ['action' => 'send', 'body' => 'Xin chào']);
    $words = forbidden_words(implode(' ', (array) (json_decode($body, true) ?: [])));
    check(!$words, 'Chat POST without a valid token: Vietnamese error (HTTP ' . $status . ')' . ($words ? ' — found: ' . implode(', ', $words) : ''));
    // Text that scripts put into the page: string literals of the site's JavaScript that read as words.
    $jsWords = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/scr', FilesystemIterator::SKIP_DOTS)) as $file) {
        $path = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
        if ($file->getExtension() !== 'js' || preg_match('~/(vendor|adminlte)/~', $path)) continue;
        // Comments are not shown to users: drop whole-line and block comments before reading the literals.
        $source = preg_replace(['~/\*.*?\*/~s', '~^\s*//.*$~m'], '', file_get_contents($file->getPathname()));
        preg_match_all('/([\'"`])((?:\\\\.|(?!\1).)*)\1/u', $source, $m);
        foreach ($m[2] as $literal) {
            // Skip selectors, markup, regexes, paths and CSS class lists.
            if (!preg_match('/\s/u', $literal) || preg_match('/[#\[\]{}=<>()$\\\\]|^\s*[.\/]/', $literal) || preg_match('/\A[a-z0-9\- ]+\z/', $literal)) continue;
            if ($w = forbidden_words($literal)) $jsWords[] = $path . ': "' . $literal . '" (' . implode(', ', $w) . ')';
        }
    }
    check(!$jsWords, 'JavaScript text shown to users is Vietnamese' . ($jsWords ? ': ' . implode('; ', $jsWords) : ''));
    // Vietnamese error pages for Apache (ErrorDocument in the project .htaccess), the form script in both
    // layouts, and lang="vi" on every <html> of the code.
    $htaccess = file_get_contents($root . '/.htaccess');
    foreach (['403' => 'Không có quyền truy cập', '404' => 'Không tìm thấy trang', '500' => 'Hệ thống đang gặp sự cố'] as $code => $title) {
        $page = @file_get_contents($root . '/scr/errors/' . $code . '.html');
        [$text, $lang] = $page ? $visible($page) : ['', null];
        check($page && $lang === 'vi' && str_contains($page, '<title>' . $title . ' - MotoParts</title>') && !forbidden_words($clean($text))
            && str_contains($htaccess, 'ErrorDocument ' . $code . ' /' . $project . '/scr/errors/' . $code . '.html'), "Error page $code in Vietnamese and declared as ErrorDocument");
    }
    check(str_contains($htaccess, 'RedirectMatch 403') && str_contains($htaccess, 'Options -Indexes'), 'Existing .htaccess protections kept');
    check(str_contains(file_get_contents($root . '/scr/frontend/includes/storefront/footer.php'), 'assets/js/form-validation-vi.js') && str_contains(file_get_contents($root . '/scr/frontend/includes/admin/footer.php'), 'assets/js/form-validation-vi.js'), 'form-validation-vi.js loaded by the storefront and Admin layouts');
    $noLang = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/scr', FilesystemIterator::SKIP_DOTS)) as $file) {
        $path = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
        if (preg_match('~/(vendor|adminlte)/~', $path) || !preg_match('/\.(php|html)$/', $path)) continue;
        if (preg_match_all('/<html\b[^>]*>/i', file_get_contents($file->getPathname()), $tags)) foreach ($tags[0] as $tag) if (!str_contains($tag, 'lang="vi"')) $noLang[] = $path;
    }
    check($noLang === [], 'Every <html> in scr has lang="vi": ' . implode(', ', $noLang));
    if ($violations) { echo "VIOLATIONS\n"; foreach ($violations as $label => $words) echo "  $label: " . implode(', ', $words) . "\n"; }
    if (in_array('--browser', $argv, true)) {
        putenv('MOTOPARTS_UI_BASE_URL=http://127.0.0.1:' . $port . '/' . $project . '/scr/');
        passthru('node ' . escapeshellarg($root . '/tests/vietnamese-ui-browser.mjs'), $exit);
        check($exit === 0, 'Browser checks (English browser language)');
    }
    echo "Completed $checks Vietnamese interface checks. Live database untouched.\n";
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
