<?php
// Phase 54: after an admin action (hide / show, save, delete, add) the redirect returns to the list page
// being viewed (type, q, parent, page). CLI only; isolated copy and temporary database, never the live data.
if (PHP_SAPI !== 'cli' || !in_array('--isolated', $argv, true)) {
    exit("Run: php tests/admin-return-state.php --isolated\n");
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$root = dirname(__DIR__);
define('MOTOPARTS_MVC_ENTRY', true); require $root . '/scr/backend/config/database.php';
$live = $conn;
$testName = 'motoparts_test_' . bin2hex(random_bytes(6));
$temp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $testName;
$project = 'cn-DA23TTA-HuynhDuongTanPhat-BanPhuTungXeGanMay-php-master';
$app = $temp . '/' . $project . '/scr';
$admin = '/' . $project . '/scr/admin/';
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
        CURLOPT_COOKIEFILE => $cookie, CURLOPT_COOKIEJAR => $cookie, CURLOPT_TIMEOUT => 10]);
    if ($data !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    $raw = curl_exec($ch);
    if ($raw === false) throw new RuntimeException(curl_error($ch));
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    return [$status, substr($raw, $headerSize), substr($raw, 0, $headerSize)];
}
// The Location header of a POST, or null.
function location(array $response): ?string {
    return preg_match('/^Location: ([^\r\n]*)/mi', $response[2], $m) ? $m[1] : null;
}
try {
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
    // 12 categories, 12 products, 1 brand with 12 models: 10 rows per page, so every list has page 2.
    for ($i = 1; $i <= 12; $i++) {
        $db->query("INSERT INTO danh_muc (id,name) VALUES ($i,'Danh mục $i')");
        $db->query("INSERT INTO san_pham (id,category_id,name,price,image,brand,stock,description) VALUES ($i,1,'SP $i',1000,'','Hãng',5,'')");
    }
    $db->query("INSERT INTO hang_xe (id,name) VALUES (1,'Honda'),(2,'Yamaha')");
    for ($i = 1; $i <= 12; $i++) $db->query("INSERT INTO dong_xe (id,brand_id,name) VALUES ($i,1,'Dòng $i')");

    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/scr', FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if ($file->getExtension() !== 'php') continue;
        $relative = substr($file->getPathname(), strlen($root . '/scr') + 1);
        $target = $app . '/' . $relative;
        if (!is_dir(dirname($target))) mkdir(dirname($target), 0777, true);
        copy($file->getPathname(), $target);
    }
    mkdir($app . '/assets/images/products', 0777, true);
    file_put_contents($app . '/backend/config/database.php', "<?php if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; } mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); \$conn = new mysqli("
        . var_export($host, true) . ',' . var_export($username, true) . ',' . var_export($password, true) . ',' . var_export($testName, true) . "); \$conn->set_charset('utf8mb4');");
    file_put_contents($app . '/test-session.php', '<?php session_start(); $_SESSION["user"] = ["id" => (int) $_GET["id"]];');
    $cookie = $temp . '/cookies.txt';
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
    fclose($socket);
    $server = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $temp],
        [0 => ['pipe','r'], 1 => ['file',$temp . '/server.log','a'], 2 => ['file',$temp . '/server.log','a']], $pipes);
    fclose($pipes[0]);
    for ($attempt = 0; $attempt < 40; $attempt++) { $probe = @fsockopen('127.0.0.1', $port); if ($probe) { fclose($probe); break; } usleep(100000); }
    request('test-session.php?id=1');
    preg_match('/name="csrf_token" value="([^"]+)"/', request('admin/vehicles.php')[1], $match);
    $token = $match[1];

    // ---- A. Hãng / Dòng xe ----
    $html = request('admin/vehicles.php?type=models&q=&parent=1&page=2')[1];
    check(str_contains($html, 'Dòng 2') && !str_contains($html, '>Dòng 12<'), 'Models page 2 lists the oldest rows');
    check(substr_count($html, '<input type="hidden" name="return[page]" value="2">') === 1 + 2 * 1
        && substr_count($html, '<input type="hidden" name="return[parent]" value="1">') === 3,
        'Every POST form (save + hide per row; phase 59: no delete form) carries return[parent] and return[page]');
    check(str_contains($html, 'href="vehicles.php?type=models&amp;parent=1&amp;page=2&amp;id=2"'), '"Sửa" link keeps parent and page');
    check(str_contains($html, 'href="vehicles.php?type=models&amp;parent=1&amp;page=2">Thêm mới</a>'), '"Thêm mới" link keeps parent and page');
    $vehicle = static fn(array $fields, array $return) => request('admin/save-vehicle.php', $fields + ['csrf_token' => $token, 'return' => $return]);
    $state = ['q' => '', 'parent' => '0', 'page' => '2'];
    $r = $vehicle(['type' => 'models', 'id' => '2', 'operation' => 'hide'], $state);
    check($r[0] === 303 && location($r) === $admin . 'vehicles.php?type=models&page=2', 'Hide on page 2 (q empty, parent 0) returns to page 2: ' . location($r));
    $html = request('admin/vehicles.php?type=models&page=2')[1];
    check(str_contains($html, 'Đã ẩn dòng xe &quot;Dòng 2&quot;.') && str_contains($html, 'Đang ẩn'), 'Flash "Đã ẩn" shown on page 2 after the redirect');
    $r = $vehicle(['type' => 'models', 'id' => '2', 'operation' => 'show'], $state);
    check(location($r) === $admin . 'vehicles.php?type=models&page=2' && str_contains(request('admin/vehicles.php?type=models&page=2')[1], 'Đã hiện lại dòng xe &quot;Dòng 2&quot;.'), 'Show returns to page 2 with flash "Đã hiện lại"');
    $r = $vehicle(['type' => 'models', 'id' => '1', 'operation' => 'save', 'value' => 'Dòng 1 sửa', 'parent' => '1'], ['parent' => '1', 'page' => '2']);
    check(location($r) === $admin . 'vehicles.php?type=models&parent=1&page=2', 'Edit + save on page 2 with brand filter returns there');
    $html = request('admin/vehicles.php?type=models&parent=1&page=2')[1];
    check(str_contains($html, 'alert alert-success') && str_contains($html, 'Đã cập nhật dòng xe &quot;Dòng 1 sửa&quot;.'), 'Flash "Đã cập nhật" (green) shown, new name on page 2');
    $r = $vehicle(['type' => 'models', 'id' => '', 'operation' => 'save', 'value' => 'Dòng 2', 'parent' => '1'], ['q' => 'Dòng', 'page' => '2']);
    check(location($r) === $admin . 'vehicles.php?type=models&q=D%C3%B2ng&page=2'
        && str_contains(request('admin/vehicles.php?type=models&q=D%C3%B2ng&page=2')[1], 'Tên đã tồn tại trong phạm vi này.'), 'Add with an error: back to the same search + page with the error flash');
    $r = request('admin/save-vehicle.php', ['type' => 'models', 'id' => '2', 'operation' => 'hide', 'csrf_token' => 'sai', 'return' => ['page' => '2']]);
    check(location($r) === $admin . 'vehicles.php?type=models&page=2' && str_contains(request('admin/vehicles.php?type=models&page=2')[1], 'Phiên gửi biểu mẫu không hợp lệ.'), 'Bad CSRF: nothing saved, error flash on page 2');
    // Phase 59: Admin never deletes; a "delete" POST is rejected and returns to the same page with a red flash.
    $r = $vehicle(['type' => 'models', 'id' => '1', 'operation' => 'delete'], ['page' => '2']);
    check(location($r) === $admin . 'vehicles.php?type=models&page=2', 'Rejected delete stays on page 2');
    $html = request('admin/vehicles.php?type=models&page=2')[1];
    check(str_contains($html, 'alert alert-danger') && str_contains($html, 'Không được xóa hãng xe hoặc dòng xe.'), 'Rejected delete: red flash "Không được xóa…" shown');
    $r = $vehicle(['type' => 'brands', 'id' => '2', 'operation' => 'hide'], ['page' => '9']);
    check(location($r) === $admin . 'vehicles.php?type=brands', 'Brand hide with a page past the end falls back to page 1 (last page with rows)');
    check($db->query('SELECT COUNT(*) FROM dong_xe')->fetch_row()[0] === '12' && $db->query('SELECT COUNT(*) FROM hang_xe')->fetch_row()[0] === '2', 'Nothing deleted: 12 models, 2 brands');
    $r = $vehicle(['type' => 'brands', 'id' => '', 'operation' => 'save', 'value' => 'Suzuki'], ['q' => 'u', 'parent' => '1', 'page' => '1']);
    check(location($r) === $admin . 'vehicles.php?type=brands&q=u', 'Brands: keeps q, drops parent (models only) and page 1');

    // ---- B. Chỉ dựng URL từ allowlist, không redirect ra ngoài ----
    $bad = [
        'return is a URL string' => 'http://evil.example/',
        'page //evil' => ['page' => '//evil.example'],
        'page negative' => ['page' => '-2'],
        'page too large' => ['page' => '99999999999'],
        'page array' => ['page' => ['2']],
        'parent text' => ['parent' => 'abc'],
        'unknown keys' => ['next' => 'http://evil.example/', 'type' => 'products'],
        'q with CR/LF' => ['q' => "a\r\nLocation: http://evil.example/"],
    ];
    foreach ($bad as $label => $return) {
        $r = request('admin/save-vehicle.php', ['type' => 'models', 'id' => '3', 'operation' => 'hide', 'csrf_token' => $token, 'return' => $return]);
        check(location($r) === $admin . 'vehicles.php?type=models', 'Rejected return state (' . $label . '): ' . location($r));
    }
    $r = $vehicle(['type' => 'models', 'id' => '3', 'operation' => 'show'], ['q' => str_repeat('x', 300) . '&type=brands#']);
    check(location($r) === $admin . 'vehicles.php?type=models&q=' . str_repeat('x', 100), 'q cut to 100 characters and encoded');
    $r = $vehicle(['type' => 'models', 'id' => '3', 'operation' => 'show'], ['q' => 'a&type=brands']);
    check(location($r) === $admin . 'vehicles.php?type=models&q=a%26type%3Dbrands', 'q is encoded by http_build_query (no raw concatenation)');

    // ---- C. Sản phẩm ----
    $html = request('admin/products.php?q=SP&page=2')[1];
    check(str_contains($html, 'href="product-form.php?id=2&amp;return%5Bq%5D=SP&amp;return%5Bpage%5D=2">Sửa</a>'), 'Products: "Sửa" link carries q and page');
    check(str_contains($html, 'href="product-form.php?return%5Bq%5D=SP&amp;return%5Bpage%5D=2">Thêm sản phẩm</a>'), 'Products: "Thêm sản phẩm" link carries q and page');
    $html = request('admin/product-form.php?id=2&return%5Bq%5D=SP&return%5Bpage%5D=2')[1];
    check(str_contains($html, '<input type="hidden" name="return[q]" value="SP"><input type="hidden" name="return[page]" value="2">')
        && str_contains($html, 'href="products.php?q=SP&amp;page=2">Quay lại</a>'), 'Product form: hidden return state and "Quay lại" to the same page');
    $product = ['id' => '2', 'name' => 'SP 2 sửa', 'category_id' => '1', 'price' => '2000', 'brand' => 'Hãng', 'stock' => '3', 'description' => '', 'csrf_token' => $token];
    $r = request('admin/save-product.php', $product + ['return' => ['q' => 'SP', 'page' => '2']]);
    check($r[0] === 303 && location($r) === $admin . 'products.php?q=SP&page=2', 'Product save returns to products.php?q=SP&page=2');
    check(str_contains(request('admin/products.php?q=SP&page=2')[1], 'Đã cập nhật sản phẩm.'), 'Product flash shown on page 2');
    $r = request('admin/save-product.php', array_replace($product, ['name' => '']) + ['return' => ['q' => 'SP', 'page' => '2']]);
    check(location($r) === $admin . 'product-form.php?id=2&return%5Bq%5D=SP&return%5Bpage%5D=2', 'Product validation error keeps the return state on the form');
    $r = request('admin/save-product.php', $product + ['return' => ['page' => '9', 'category' => '1']]);
    check(location($r) === $admin . 'products.php?category=1&page=2', 'Product page past the end falls back to the last page');
    $r = request('admin/save-product.php', $product + ['return' => 'https://evil.example/']);
    check(location($r) === $admin . 'products.php', 'Product: a URL as return state is ignored');

    // ---- D. Danh mục ----
    $html = request('admin/categories.php?q=Danh&page=2')[1];
    check(str_contains($html, 'href="category-form.php?id=2&amp;return%5Bq%5D=Danh&amp;return%5Bpage%5D=2">Sửa</a>'), 'Categories: "Sửa" link carries q and page');
    $html = request('admin/category-form.php?id=2&return%5Bq%5D=Danh&return%5Bpage%5D=2')[1];
    check(str_contains($html, 'name="return[page]" value="2"') && str_contains($html, 'href="categories.php?q=Danh&amp;page=2">Quay lại</a>'), 'Category form: hidden return state and "Quay lại"');
    $r = request('admin/save-category.php', ['id' => '2', 'name' => 'Danh mục 2 sửa', 'description' => '', 'csrf_token' => $token, 'return' => ['q' => 'Danh', 'page' => '2']]);
    check(location($r) === $admin . 'categories.php?q=Danh&page=2' && str_contains(request('admin/categories.php?q=Danh&page=2')[1], 'Đã cập nhật danh mục.'), 'Category save returns to the same page with flash');
    $r = request('admin/save-category.php', ['id' => '2', 'name' => 'Danh mục 3', 'description' => '', 'csrf_token' => $token, 'return' => ['q' => 'Danh', 'page' => '2']]);
    check(location($r) === $admin . 'category-form.php?id=2&return%5Bq%5D=Danh&return%5Bpage%5D=2', 'Category duplicate name: form keeps the return state');
    $r = request('admin/save-category.php', ['id' => '', 'name' => 'Danh mục mới', 'description' => '', 'csrf_token' => $token, 'return' => ['page' => '2']]);
    check(location($r) === $admin . 'categories.php?page=2', 'Add category returns to page 2');

    echo "Completed $checks return-state checks. Live database untouched.\n";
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
