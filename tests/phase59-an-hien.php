<?php
// Phase 59: Admin only hides, never deletes. "Ẩn" / "Hiện" for products and categories (brands and models are in
// admin-vehicles.php). A hidden product, or any product of a hidden category, is gone from the shop: catalog,
// search, home, detail page (404), cart, checkout, favorites; old orders keep the name without a link.
// CLI only; isolated copy and temporary database (schema copied from the live database), never the live data.
if (PHP_SAPI !== 'cli' || !in_array('--isolated', $argv, true)) {
    exit("Run: php tests/phase59-an-hien.php --isolated\n");
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$root = dirname(__DIR__);
define('MOTOPARTS_MVC_ENTRY', true); require $root . '/scr/backend/config/database.php';
$live = $conn;
$testName = 'motoparts_test_' . bin2hex(random_bytes(6));
$temp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $testName;
$project = basename($root);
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
    if ($data !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($data) ? http_build_query($data) : $data);
    $raw = curl_exec($ch);
    if ($raw === false) throw new RuntimeException(curl_error($ch));
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    return [$status, substr($raw, $headerSize), substr($raw, 0, $headerSize)];
}
function location(array $response): string {
    return preg_match('/^Location: (.+?)\r?$/mi', $response[2], $m) ? $m[1] : '';
}
try {
    // ---- A. Static checks.
    foreach (['hide-product.php' => 'ProductController', 'hide-category.php' => 'CategoryController'] as $file => $controller) {
        $body = file_get_contents($root . '/scr/admin/' . $file);
        check(strlen($body) < 400 && str_contains($body, "require_once __DIR__ . '/../backend/bootstrap.php';")
            && str_contains($body, '(new \\MotoParts\\App\\Controllers\\Admin\\' . $controller . '())->visibility();')
            && !preg_match('/\$_(POST|GET)|mysqli|SELECT|UPDATE/i', $body), "admin/$file: thin entrypoint (< 400 bytes, bootstrap + controller only)");
    }
    $backend = '';
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/scr/backend', FilesystemIterator::SKIP_DOTS)) as $file) {
        if ($file->getExtension() === 'php') $backend .= file_get_contents($file->getPathname());
    }
    check(!preg_match('/DELETE\s+FROM\s+(`?san_pham`?|`?danh_muc`?|`?hang_xe`?|`?dong_xe`?|\$table)\b/i', $backend),
        'Backend has no DELETE for products, categories, brands or models');
    $views = file_get_contents($root . '/scr/frontend/Views/admin/products/index.php') . file_get_contents($root . '/scr/frontend/Views/admin/categories/index.php')
        . file_get_contents($root . '/scr/frontend/Views/admin/vehicles/index.php');
    check(!str_contains($views, '>Xóa<') && !str_contains($views, 'value="delete"') && !str_contains($views, 'admin-btn-danger'), 'Admin product / category / vehicle lists: no "Xóa" button');
    $schema = file_get_contents($root . '/database/database-schema.sql');
    foreach (['danh_muc', 'san_pham', 'hang_xe', 'dong_xe'] as $table) {
        check(preg_match('/CREATE TABLE `' . $table . '` \([^;]*`is_hidden` tinyint\(1\) NOT NULL DEFAULT 0,/s', $schema) === 1, "database-schema.sql: $table.is_hidden");
    }
    // The live database already has the four columns (read-only information_schema query; tests copy its schema).
    $liveHidden = $live->query("SELECT TABLE_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = 'is_hidden' ORDER BY TABLE_NAME")->fetch_all();
    check(array_column($liveHidden, 0) === ['danh_muc', 'dong_xe', 'hang_xe', 'san_pham'], 'Live database: is_hidden on danh_muc, dong_xe, hang_xe, san_pham');
    $checkout = file_get_contents($root . '/scr/backend/Models/Checkout.php');
    check(str_contains($checkout, 'p.is_hidden = 0') && str_contains($checkout, 'AND EXISTS (SELECT 1 FROM danh_muc c WHERE c.id = p.category_id AND c.is_hidden = 0) FOR UPDATE'),
        'Checkout locks only the product row and refuses a hidden product / category');

    // ---- Admin pagination "1 2 3 .. 110 →": 3 pages around the current one, first/last, "..", arrows.
    if (!function_exists('product_escape')) {
        function product_escape($value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
    }
    $renderPagination = static function (int $page, int $pages) use ($root): string {
        $path = 'products.php'; $query = ['q' => 'Lốp', 'category' => ''];
        ob_start();
        require $root . '/scr/frontend/includes/admin/pagination.php';
        return (string) ob_get_clean();
    };
    $paginationTokens = static function (string $html): string {
        preg_match_all('/<a class="page-link"[^>]*>\s*([^<]+?)\s*<\/a>|<span>(\.\.)<\/span>/u', $html, $m, PREG_SET_ORDER);
        return implode(' ', array_map(static fn ($x) => html_entity_decode($x[2] ?? '' ?: $x[1], ENT_QUOTES, 'UTF-8'), $m));
    };
    foreach ([[1, 110, '1 2 3 .. 110 →'], [2, 110, '← 1 2 3 .. 110 →'], [3, 110, '← 1 2 3 4 .. 110 →'], [9, 13, '← 1 .. 8 9 10 .. 13 →'],
              [55, 110, '← 1 .. 54 55 56 .. 110 →'], [110, 110, '← 1 .. 108 109 110'], [109, 110, '← 1 .. 108 109 110 →'],
              [1, 2, '1 2 →'], [2, 3, '← 1 2 3 →'], [999, 13, '← 1 .. 11 12 13']] as [$page, $pages, $expected]) {
        $html = $renderPagination($page, $pages);
        check($paginationTokens($html) === $expected, "Admin pagination page $page/$pages: $expected");
    }
    $html = $renderPagination(1, 110);
    check(str_contains($html, 'class="pagination admin-pagination') && substr_count($html, 'aria-current="page"') === 1
        && str_contains($html, 'href="products.php?q=L%E1%BB%91p&amp;category=&amp;page=110"') && str_contains($html, 'aria-label="Trang sau"'),
        'Admin pagination: one current page, filters kept in links, arrow labelled');
    $css = file_get_contents($root . '/scr/assets/css/admin-buttons.css');
    check(str_contains($css, '.pagination.admin-pagination') && str_contains($css, '--bs-pagination-active-bg: var(--admin-btn-red)'), 'Admin pagination CSS: separate boxes, red current page');
    $views = '';
    foreach (['products', 'categories', 'vehicles'] as $view) $views .= file_get_contents($root . "/scr/frontend/Views/admin/$view/index.php");
    check(substr_count($views, "/includes/admin/pagination.php'") === 3 && !str_contains($views, '<ul class="pagination'), 'Products / categories / vehicles use the shared admin pagination');

    // ---- Isolated copy + temporary database (live schema, already with the is_hidden columns).
    $live->query("CREATE DATABASE `$testName` CHARACTER SET utf8mb4");
    $created = true;
    $db = new mysqli($host, $username, $password, $testName);
    $db->set_charset('utf8mb4');
    $db->query('SET FOREIGN_KEY_CHECKS=0');
    foreach ($live->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetch_all() as [$table]) {
        $db->query(preg_replace('/AUTO_INCREMENT=\d+/', 'AUTO_INCREMENT=1', $live->query('SHOW CREATE TABLE `' . $table . '`')->fetch_row()[1]));
    }
    $db->query('SET FOREIGN_KEY_CHECKS=1');
    $db->query("INSERT INTO nguoi_dung (id,fullname,email,password,role) VALUES (1,'Admin','admin@test.invalid','unused','admin'),(2,'Khách','khach@test.invalid','unused','customer')");
    $db->query("INSERT INTO danh_muc (id,name) VALUES (1,'Lốp xe'),(2,'Nhớt xe')");
    $db->query("INSERT INTO san_pham (id,category_id,name,price,image,brand,stock,description) VALUES
        (1,1,'Lốp Ẩn Thử',100000,'','IRC',5,''),(2,1,'Lốp Còn Hiện',120000,'','IRC',5,''),(3,2,'Nhớt Còn Hiện',90000,'','Motul',5,'')");
    $db->query("INSERT INTO yeu_thich (user_id,product_id) VALUES (2,1),(2,2)");
    $db->query("INSERT INTO don_hang (id,user_id,fullname,phone,address,total,status) VALUES (1,2,'Khách','0900000000','Địa chỉ',100000,'completed')");
    $db->query("INSERT INTO chi_tiet_don_hang (order_id,product_id,quantity,price) VALUES (1,1,1,100000)");
    $countRows = static fn() => [(int) $db->query('SELECT COUNT(*) FROM san_pham')->fetch_row()[0], (int) $db->query('SELECT COUNT(*) FROM danh_muc')->fetch_row()[0]];
    $hiddenOf = static fn($table, $id) => (int) $db->query("SELECT is_hidden FROM $table WHERE id=" . (int) $id)->fetch_row()[0];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/scr', FilesystemIterator::SKIP_DOTS)) as $file) {
        $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root . '/scr') + 1));
        if ($file->getExtension() !== 'php' && !preg_match('~\Aassets/(css|js|vendor/chartjs)/~', $relative)) continue;
        $target = $app . '/' . $relative;
        if (!is_dir(dirname($target))) mkdir(dirname($target), 0777, true);
        copy($file->getPathname(), $target);
    }
    file_put_contents($app . '/backend/config/database.php', "<?php if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; } mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); \$conn = new mysqli("
        . var_export($host, true) . ',' . var_export($username, true) . ',' . var_export($password, true) . ',' . var_export($testName, true) . "); \$conn->set_charset('utf8mb4');");
    // Test-only session seeder (in the copy): user id (also cart owner, so the cart is kept), and optionally a cart "id:qty,id:qty".
    file_put_contents($app . '/test-session.php', '<?php session_start(); if (isset($_GET["id"])) { $_SESSION["user"] = ["id" => (int) $_GET["id"]]; $_SESSION["cart_owner"] = (int) $_GET["id"]; } else unset($_SESSION["user"]);'
        . ' if (isset($_GET["cart"])) { $_SESSION["cart"] = []; foreach (explode(",", $_GET["cart"]) as $pair) { [$k, $v] = explode(":", $pair); $_SESSION["cart"][(int) $k] = (int) $v; } }');
    $cookie = $temp . '/cookies.txt';
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
    fclose($socket);
    $server = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $temp],
        [0 => ['pipe','r'], 1 => ['file',$temp . '/server.log','a'], 2 => ['file',$temp . '/server.log','a']], $pipes);
    fclose($pipes[0]);
    for ($attempt = 0; $attempt < 40; $attempt++) { $probe = @fsockopen('127.0.0.1', $port); if ($probe) { fclose($probe); break; } usleep(100000); }
    $admin = '/' . $project . '/scr/admin/';

    // ---- B. Access: POST only, Admin only, CSRF.
    check(request('admin/hide-product.php', ['id' => '1', 'operation' => 'hide'])[0] === 302 && request('admin/hide-category.php', ['id' => '1', 'operation' => 'hide'])[0] === 302, 'Guest: redirected to login');
    request('test-session.php?id=2');
    check(request('admin/hide-product.php', ['id' => '1', 'operation' => 'hide'])[0] === 403 && request('admin/hide-category.php', ['id' => '1', 'operation' => 'hide'])[0] === 403, 'Customer: 403');
    request('test-session.php?id=1');
    check(request('admin/hide-product.php')[0] === 405 && request('admin/hide-category.php')[0] === 405, 'GET: 405 (POST only)');
    $html = request('admin/products.php')[1];
    check(preg_match('/name="csrf_token" value="([0-9a-f]{64})"/', $html, $match) === 1, 'Product list carries the Admin CSRF token');
    $token = $match[1];
    check(substr_count($html, 'action="hide-product.php"') === 3 && substr_count($html, '>Ẩn</button>') === 3 && !str_contains($html, 'Đang ẩn'), 'Product list: one "Ẩn" form per row, none hidden yet');
    request('admin/hide-product.php', ['id' => '1', 'operation' => 'hide', 'csrf_token' => 'sai']);
    check($hiddenOf('san_pham', 1) === 0 && str_contains(request('admin/products.php')[1], 'Phiên gửi biểu mẫu không hợp lệ.'), 'Bad CSRF: nothing hidden, red message');
    request('admin/hide-product.php', ['id' => '1', 'operation' => 'delete', 'csrf_token' => $token]);
    check($countRows() === [3, 2] && str_contains(request('admin/products.php')[1], 'Thao tác không hợp lệ.'), 'Operation "delete": rejected, nothing deleted');
    request('admin/hide-product.php', ['id' => '999999', 'operation' => 'hide', 'csrf_token' => $token]);
    check(str_contains(request('admin/products.php')[1], 'Sản phẩm không tồn tại.'), 'Missing product: "Sản phẩm không tồn tại."');

    // ---- C. Hide one product.
    $r = request('admin/hide-product.php', ['id' => '1', 'operation' => 'hide', 'csrf_token' => $token, 'return' => ['q' => 'Lốp', 'page' => '1']]);
    check($r[0] === 303 && location($r) === $admin . 'products.php?q=L%E1%BB%91p' && $hiddenOf('san_pham', 1) === 1, 'Hide product: is_hidden = 1, back to the same search');
    $html = request('admin/products.php?q=L%E1%BB%91p')[1];
    check(str_contains($html, 'Đã ẩn sản phẩm &quot;Lốp Ẩn Thử&quot;.') && str_contains($html, '<span class="badge text-bg-secondary">Đang ẩn</span>')
        && substr_count($html, '>Hiện</button>') === 1 && $countRows() === [3, 2], 'Admin list: green message, "Đang ẩn" label, "Hiện" button; product still in Admin');
    check(!str_contains(request('pages/products.php')[1], 'Lốp Ẩn Thử') && str_contains(request('pages/products.php')[1], 'Lốp Còn Hiện'), 'Catalog: hidden product gone, others kept');
    check(!str_contains(request('pages/products.php?q=' . urlencode('Lốp Ẩn'))[1], 'Lốp Ẩn Thử'), 'Search: hidden product not found');
    check(!str_contains(request('index.php')[1], 'Lốp Ẩn Thử'), 'Home "Sản phẩm mới": hidden product gone');
    check(request('pages/product-detail.php?id=1')[0] === 404 && request('pages/product-detail.php?id=2')[0] === 200, 'Detail page of a hidden product: 404');
    request('test-session.php?id=2&cart=1:1,2:1');
    $cart = request('pages/cart.php')[1];
    check(!str_contains($cart, 'Lốp Ẩn Thử') && str_contains($cart, 'Lốp Còn Hiện') && str_contains($cart, 'sản phẩm không còn hoặc hết hàng đã được loại bỏ'), 'Cart: hidden product dropped with the notice');
    preg_match('/name="csrf_token" value="([0-9a-f]{64})"/', request('pages/product-detail.php?id=2')[1], $cartMatch);
    request('actions/add_cart.php', ['product_id' => '1', 'quantity' => '1', 'csrf_token' => $cartMatch[1] ?? '']);
    check(str_contains(request('pages/cart.php')[1], 'Sản phẩm không còn tồn tại.'), 'Add a hidden product to the cart: "Sản phẩm không còn tồn tại."');
    $favorites = request('pages/favorites.php')[1];
    check(!str_contains($favorites, 'Lốp Ẩn Thử') && str_contains($favorites, 'Lốp Còn Hiện'), 'Favorites: hidden product not listed');
    check(request('actions/toggle_favorite.php', ['product_id' => '1', 'operation' => 'add', 'csrf_token' => $cartMatch[1] ?? ''])[0] === 404, 'Save a hidden product as favorite: 404 like a missing one');
    $order = request('pages/order-detail.php?id=1')[1];
    check(str_contains($order, 'Lốp Ẩn Thử') && !str_contains($order, 'product-detail.php?id=1'), 'Old order: hidden product keeps its name, no link');
    request('test-session.php?id=1');
    request('admin/hide-product.php', ['id' => '1', 'operation' => 'show', 'csrf_token' => $token]);
    check($hiddenOf('san_pham', 1) === 0 && str_contains(request('admin/products.php')[1], 'Đã hiện lại sản phẩm &quot;Lốp Ẩn Thử&quot;.')
        && str_contains(request('pages/products.php')[1], 'Lốp Ẩn Thử') && request('pages/product-detail.php?id=1')[0] === 200, 'Show product: back in the shop and on its detail page');

    // ---- D. Hide a category: the category and all its products leave the shop.
    $html = request('admin/categories.php')[1];
    check(substr_count($html, 'action="hide-category.php"') === 2 && !str_contains($html, '>Xóa<'), 'Category list: one "Ẩn" form per row, no "Xóa"');
    $r = request('admin/hide-category.php', ['id' => '1', 'operation' => 'hide', 'csrf_token' => $token, 'return' => ['page' => '9']]);
    check($r[0] === 303 && location($r) === $admin . 'categories.php' && $hiddenOf('danh_muc', 1) === 1 && $hiddenOf('san_pham', 1) === 0 && $hiddenOf('san_pham', 2) === 0,
        'Hide category: danh_muc.is_hidden = 1, products untouched; page past the end falls back to page 1');
    $html = request('admin/categories.php')[1];
    check(str_contains($html, 'Đã ẩn danh mục &quot;Lốp xe&quot;.') && str_contains($html, 'Đang ẩn') && substr_count($html, '>Hiện</button>') === 1, 'Category list: message, "Đang ẩn" label, "Hiện" button');
    $catalog = request('pages/products.php')[1];
    check(!str_contains($catalog, 'Lốp Ẩn Thử') && !str_contains($catalog, 'Lốp Còn Hiện') && str_contains($catalog, 'Nhớt Còn Hiện') && !str_contains($catalog, '>Lốp xe<'),
        'Catalog: products and chip of the hidden category gone, other category kept');
    check(str_contains(request('pages/products.php?category=1')[1], 'Danh mục không hợp lệ hoặc không còn tồn tại.'), 'Direct link to the hidden category: same as a missing one');
    check(request('pages/product-detail.php?id=2')[0] === 404 && request('pages/product-detail.php?id=3')[0] === 200, 'Detail page of a product in a hidden category: 404');
    $adminProducts = request('admin/products.php')[1];
    check(substr_count($adminProducts, 'Danh mục đang ẩn') === 2 && str_contains($adminProducts, 'Lốp Còn Hiện'), 'Admin products: still listed, marked "Danh mục đang ẩn"');
    check(str_contains(request('admin/product-form.php?id=2')[1], 'Lốp xe (đang ẩn)</option>'), 'Admin product form: hidden category marked "(đang ẩn)"');
    request('admin/hide-category.php', ['id' => '1', 'operation' => 'show', 'csrf_token' => $token]);
    check($hiddenOf('danh_muc', 1) === 0 && str_contains(request('admin/categories.php')[1], 'Đã hiện lại danh mục &quot;Lốp xe&quot;.')
        && str_contains(request('pages/products.php')[1], 'Lốp Còn Hiện'), 'Show category: its products are back in the shop');
    check($countRows() === [3, 2], 'Nothing deleted: 3 products, 2 categories');

    // ---- Ảnh sản phẩm: bấm vào ảnh mở modal ảnh lớn (Bootstrap, không cần JS riêng, không kính lúp).
    $detailView = (string) file_get_contents($root . '/scr/frontend/Views/storefront/products/detail.php');
    check(str_contains($detailView, '<button type="button" class="product-zoom" data-bs-toggle="modal" data-bs-target="#product-zoom-modal"')
        && str_contains($detailView, 'aria-label="Xem ảnh lớn: ') && str_contains($detailView, 'id="product-zoom-modal"')
        && str_contains($detailView, 'aria-label="Đóng"'), 'Product photo: clicking it opens the large photo modal');
    check(substr_count($detailView, "htmlspecialchars(\$product['image_url'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')") === 2
        && !str_contains($detailView, 'product-zoom-lens') && !str_contains($detailView, 'Phóng to') && !str_contains($detailView, 'product-zoom.js')
        && !is_file($root . '/scr/assets/js/product-zoom.js'), 'Product photo: both images escaped, no magnifier lens, button or script');
    $noImage = request('pages/product-detail.php?id=3')[1];
    check(!str_contains($noImage, 'data-product-zoom') && !str_contains($noImage, 'product-zoom-modal'), 'Product without an image: no large photo modal');

    // ---- E. No PHP warning in the test server log.
    $log = (string) @file_get_contents($temp . '/server.log');
    check(!preg_match('/Warning|Notice|Fatal|Deprecated/i', $log), 'Server log: no PHP warning/notice/fatal');

    echo "Completed $checks phase 59 hide/show checks. Live database untouched.\n";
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
