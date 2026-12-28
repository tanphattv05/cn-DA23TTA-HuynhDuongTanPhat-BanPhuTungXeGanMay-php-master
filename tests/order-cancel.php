<?php
// Phase 55: customer cancels a pending order (+ Admin cancel uses the same cancel + restock).
// CLI only. Works on the temporary database phutung_test (mysqldump of phutung_xemay), dropped at the end;
// the live database is only read by mysqldump.
if (PHP_SAPI !== 'cli' || !in_array('--isolated', $argv, true)) {
    exit("Run: php tests/order-cancel.php --isolated\n");
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$root = dirname(__DIR__);
define('MOTOPARTS_MVC_ENTRY', true); require $root . '/scr/backend/config/database.php';
$live = $conn;
$liveName = $live->query('SELECT DATABASE()')->fetch_row()[0];
$testName = 'phutung_test';
$temp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'motoparts_p55_' . bin2hex(random_bytes(6));
$project = 'cn-DA23TTA-HuynhDuongTanPhat-BanPhuTungXeGanMay-php-master';
$app = $temp . '/' . $project . '/scr';
$server = null;
$created = false;
$checks = 0;
function order_code_text(int $id): string { return 'DH' . str_pad((string) $id, 6, '0', STR_PAD_LEFT); }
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
function location(array $response): ?string {
    return preg_match('/^Location: ([^\r\n]*)/mi', $response[2], $m) ? $m[1] : null;
}
try {
    if ($live->query("SHOW DATABASES LIKE '$testName'")->num_rows) throw new RuntimeException("$testName already exists; drop it first (never dropped here unless this run created it).");
    $liveCounts = static fn() => $live->query('SELECT (SELECT COUNT(*) FROM don_hang),(SELECT COALESCE(SUM(stock),0) FROM san_pham),(SELECT COUNT(*) FROM chi_tiet_don_hang)')->fetch_row();
    $liveBefore = $liveCounts();
    $live->query("CREATE DATABASE `$testName` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
    $created = true;
    // mysqldump phutung_xemay -> phutung_test
    $bin = 'D:/xampp/mysql/bin/';
    $auth = '-h' . escapeshellarg($host) . ' -u' . escapeshellarg($username) . ($password !== '' ? ' -p' . escapeshellarg($password) : '');
    $dump = $temp . '/dump.sql';
    mkdir($temp, 0777, true);
    exec($bin . 'mysqldump.exe ' . $auth . ' --default-character-set=utf8mb4 --single-transaction ' . escapeshellarg($liveName) . ' > ' . escapeshellarg($dump), $out, $exit);
    check($exit === 0 && filesize($dump) > 0, 'mysqldump ' . $liveName . ' to a file');
    exec($bin . 'mysql.exe ' . $auth . ' --default-character-set=utf8mb4 ' . $testName . ' < ' . escapeshellarg($dump), $out, $exit);
    check($exit === 0, 'Imported into ' . $testName);
    $db = new mysqli($host, $username, $password, $testName);
    $db->set_charset('utf8mb4');
    check((int) $db->query('SELECT COUNT(*) FROM san_pham')->fetch_row()[0] === (int) $live->query('SELECT COUNT(*) FROM san_pham')->fetch_row()[0], 'phutung_test has the same products as the live DB');

    // Fixture (only in phutung_test): customers A and B, admin, two products, orders in every status.
    $db->query("INSERT INTO nguoi_dung (fullname,email,password,role) VALUES ('Khách A','p55-a@test.invalid','x','customer'),('Khách B','p55-b@test.invalid','x','customer'),('Quản trị','p55-admin@test.invalid','x','admin')");
    $userA = (int) $db->insert_id; $userB = $userA + 1; $adminId = $userA + 2;
    $category = (int) $db->query('SELECT id FROM danh_muc ORDER BY id LIMIT 1')->fetch_row()[0];
    $db->query("INSERT INTO san_pham (category_id,name,price,stock) VALUES ($category,'P55 Bugi thử',50000,10),($category,'P55 Nhớt thử',120000,4)");
    $p1 = (int) $db->insert_id; $p2 = $p1 + 1;
    $order = static function (int $user, string $status, array $lines) use ($db): int {
        $total = 0; foreach ($lines as [, $q, $price]) $total += $q * $price;
        $db->query("INSERT INTO don_hang (user_id,fullname,phone,address,total,status) VALUES ($user,'Người nhận','0901234567','Địa chỉ thử',$total,'$status')");
        $id = (int) $db->insert_id;
        foreach ($lines as [$product, $q, $price]) $db->query("INSERT INTO chi_tiet_don_hang (order_id,product_id,quantity,price) VALUES ($id,$product,$q,$price)");
        return $id;
    };
    $pendingA = $order($userA, 'pending', [[$p1, 2, 50000], [$p2, 3, 120000]]);
    $pendingA2 = $order($userA, 'pending', [[$p1, 1, 50000]]);
    $confirmedA = $order($userA, 'confirmed', [[$p1, 1, 50000]]);
    $shippingA = $order($userA, 'shipping', [[$p2, 1, 120000]]);
    $completedA = $order($userA, 'completed', [[$p1, 1, 50000]]);
    $pendingB = $order($userB, 'pending', [[$p1, 4, 50000]]);
    $adminConfirmed = $order($userB, 'confirmed', [[$p2, 2, 120000]]);
    $stock = static fn(int $id) => (int) $db->query("SELECT stock FROM san_pham WHERE id=$id")->fetch_row()[0];
    $statusOf = static fn(int $id) => $db->query("SELECT status FROM don_hang WHERE id=$id")->fetch_row()[0];

    // Copy of the app pointed at phutung_test.
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/scr', FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if ($file->getExtension() !== 'php') continue;
        $target = $app . '/' . substr($file->getPathname(), strlen($root . '/scr') + 1);
        if (!is_dir(dirname($target))) mkdir(dirname($target), 0777, true);
        copy($file->getPathname(), $target);
    }
    file_put_contents($app . '/backend/config/database.php', "<?php if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; } mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); \$conn = new mysqli("
        . var_export($host, true) . ',' . var_export($username, true) . ',' . var_export($password, true) . ",'$testName'); \$conn->set_charset('utf8mb4');");
    file_put_contents($app . '/test-session.php', '<?php session_start(); $_SESSION["user"] = ["id" => (int) $_GET["id"]];');
    $cookie = $temp . '/cookies.txt';
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
    fclose($socket);
    $server = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $temp],
        [0 => ['pipe','r'], 1 => ['file',$temp . '/server.log','a'], 2 => ['file',$temp . '/server.log','a']], $pipes);
    fclose($pipes[0]);
    for ($attempt = 0; $attempt < 40; $attempt++) { $probe = @fsockopen('127.0.0.1', $port); if ($probe) { fclose($probe); break; } usleep(100000); }
    $base = '/' . $project . '/scr';

    // ---- A. Giao diện ----
    check(location(request('actions/cancel_order.php', ['order_id' => (string) $pendingA])) === $base . '/pages/login.php', 'Guest: cancel redirects to login');
    request('test-session.php?id=' . $userA);
    $html = request('pages/order-detail.php?id=' . $pendingA)[1];
    preg_match('/name="csrf_token" value="([^"]+)"/', $html, $m); $token = $m[1] ?? '';
    check($token !== '' && str_contains($html, 'data-bs-target="#huy-don-' . $pendingA . '"') && str_contains($html, 'btn btn-outline-danger btn-sm order-cancel-button'),
        'Pending order detail: red outline "Hủy đơn hàng" button opens the modal');
    check(str_contains($html, '<div class="modal fade" id="huy-don-' . $pendingA . '"') && str_contains($html, 'Bạn chắc chắn muốn hủy đơn ' . order_code_text($pendingA) . '?')
        && preg_match('/<form method="post" action="\.\.\/actions\/cancel_order\.php"[^>]*>\s*<input type="hidden" name="csrf_token" value="[0-9a-f]{64}">\s*<input type="hidden" name="order_id" value="' . $pendingA . '">/', $html),
        'Bootstrap modal "Bạn chắc chắn muốn hủy đơn DH…?" with a POST form + CSRF');
    check(!preg_match('/confirm\(|alert\(|cancel_order\.php\?/', $html), 'No browser confirm()/alert() and no GET cancel link');
    foreach ([$confirmedA => 'confirmed', $shippingA => 'shipping'] as $id => $label) {
        $page = request('pages/order-detail.php?id=' . $id)[1];
        check(!str_contains($page, 'order-cancel-button') && !str_contains($page, 'modal fade') && str_contains($page, 'Đơn đã được cửa hàng xác nhận, vui lòng nhắn tin với cửa hàng nếu cần hủy.'), 'No button, shows the note: ' . $label);
    }
    $page = request('pages/order-detail.php?id=' . $completedA)[1];
    check(!str_contains($page, 'order-cancel-button') && !str_contains($page, 'order-cancel-note'), 'Completed: no button, no note');
    $list = request('pages/my-orders.php')[1];
    check(substr_count($list, 'order-cancel-button') === 2 && substr_count($list, '<div class="modal fade"') === 2 && substr_count($list, 'order-cancel-note') === 2,
        '"Đơn hàng của tôi": 2 cancel buttons + 2 modals (pending), 2 notes (confirmed, shipping)');

    // ---- B. Chặn ----
    $cancel = static fn(int $id, ?string $csrf) => request('actions/cancel_order.php', array_filter(['order_id' => (string) $id, 'csrf_token' => $csrf], static fn($v) => $v !== null));
    $s1 = $stock($p1); $s2 = $stock($p2);
    check(request('actions/cancel_order.php')[0] === 405, 'GET cancel_order.php: 405');
    $r = $cancel($pendingA, null);
    check(location($r) === $base . '/pages/order-detail.php?id=' . $pendingA && $statusOf($pendingA) === 'pending' && str_contains(request('pages/order-detail.php?id=' . $pendingA)[1], 'Phiên gửi biểu mẫu không hợp lệ.'), 'Missing CSRF: blocked, message shown');
    $cancel($pendingA, str_repeat('0', 64));
    check($statusOf($pendingA) === 'pending' && $stock($p1) === $s1, 'Wrong CSRF: blocked');
    $r = $cancel($pendingB, $token);
    check(location($r) === $base . '/pages/my-orders.php' && $statusOf($pendingB) === 'pending' && $stock($p1) === $s1
        && str_contains(request('pages/my-orders.php')[1], 'Không tìm thấy đơn hàng.'), "Another customer's order: blocked (reported as not found)");
    foreach ([$confirmedA, $shippingA, $completedA] as $id) {
        $before = $statusOf($id);
        $r = $cancel($id, $token);
        check($statusOf($id) === $before && $stock($p1) === $s1 && $stock($p2) === $s2
            && str_contains(request('pages/order-detail.php?id=' . $id)[1], 'Đơn đã được xác nhận, không thể hủy.'), 'Order "' . $before . '": blocked with "Đơn đã được xác nhận, không thể hủy."');
    }
    $r = $cancel(999999999, $token);
    check(location($r) === $base . '/pages/my-orders.php', 'Missing order: back to the list');

    // Dashboard "Đơn theo trạng thái" (default date range includes today): cancelled count before the cancels.
    $dashCancelled = static function () use ($adminId, $userA): int { request('test-session.php?id=' . $adminId); $html = request('admin/index.php')[1]; request('test-session.php?id=' . $userA);
        return preg_match('/>Đã hủy<\/span><\/td><td>(\d+)<\/td>/u', $html, $m) ? (int) $m[1] : 0; };
    $dashBefore = $dashCancelled();

    // ---- C. Khách hủy đơn pending ----
    $r = $cancel($pendingA, $token);
    check($r[0] === 303 && location($r) === $base . '/pages/order-detail.php?id=' . $pendingA, 'Cancel: 303 back to the order page');
    check($statusOf($pendingA) === 'cancelled' && $stock($p1) === $s1 + 2 && $stock($p2) === $s2 + 3, 'Status cancelled; stock +2 and +3');
    $page = request('pages/order-detail.php?id=' . $pendingA)[1];
    check(str_contains($page, 'Đã hủy đơn hàng ' . order_code_text($pendingA) . '.') && preg_match('/class="badge bg-danger fs-6">\s*Đã hủy\s*</', $page) && !str_contains($page, 'order-cancel-button'), 'Flash "Đã hủy đơn hàng DH…", badge "Đã hủy", no button');
    check(!str_contains(request('pages/order-detail.php?id=' . $pendingA)[1], 'Đã hủy đơn hàng DH'), 'Flash shown once');
    $r = $cancel($pendingA, $token);
    check($statusOf($pendingA) === 'cancelled' && $stock($p1) === $s1 + 2 && $stock($p2) === $s2 + 3
        && str_contains(request('pages/order-detail.php?id=' . $pendingA)[1], 'đã được hủy trước đó'), 'Cancel again: blocked, stock not added twice');

    // ---- D. Lỗi giữa chừng: ROLLBACK ----
    $s1 = $stock($p1);
    $db->query("CREATE TRIGGER p55_fail BEFORE UPDATE ON don_hang FOR EACH ROW BEGIN IF NEW.id = $pendingA2 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'p55 private failure'; END IF; END");
    $cancel($pendingA2, $token);
    $page = request('pages/order-detail.php?id=' . $pendingA2)[1];
    check($statusOf($pendingA2) === 'pending' && $stock($p1) === $s1 && str_contains($page, 'Không thể hủy đơn hàng lúc này.') && !str_contains($page, 'p55 private'), 'Failure after restock: ROLLBACK (stock unchanged), safe message');
    $db->query('DROP TRIGGER p55_fail');

    // ---- E. Quản trị: hủy dùng chung hàm hủy + hoàn kho ----
    request('test-session.php?id=' . $adminId);
    check(request('actions/cancel_order.php', ['order_id' => (string) $pendingA2, 'csrf_token' => $token])[0] === 403, 'Admin cannot use the customer cancel');
    preg_match('/name="csrf_token" value="([^"]+)"/', request('admin/order-detail.php?id=' . $adminConfirmed)[1], $m); $adminToken = $m[1];
    $s2 = $stock($p2);
    request('admin/update-order.php', ['order_id' => (string) $adminConfirmed, 'status' => 'cancelled', 'csrf_token' => $adminToken, 'return_to' => 'detail']);
    check($statusOf($adminConfirmed) === 'cancelled' && $stock($p2) === $s2 + 2, 'Admin cancels a confirmed order: stock +2');
    request('admin/update-order.php', ['order_id' => (string) $adminConfirmed, 'status' => 'cancelled', 'csrf_token' => $adminToken, 'return_to' => 'detail']);
    check($stock($p2) === $s2 + 2 && str_contains(request('admin/order-detail.php?id=' . $adminConfirmed)[1], 'Không được chuyển đơn hàng sang trạng thái này.'), 'Admin cancels again: blocked, stock not added twice');
    $s1 = $stock($p1);
    request('admin/update-order.php', ['order_id' => (string) $pendingB, 'status' => 'cancelled', 'csrf_token' => $adminToken, 'return_to' => 'detail']);
    check($statusOf($pendingB) === 'cancelled' && $stock($p1) === $s1 + 4, 'Admin cancels a pending order: stock +4');
    $orders = request('admin/orders.php?status=cancelled')[1];
    check(str_contains($orders, order_code_text($pendingA)) && str_contains($orders, order_code_text($adminConfirmed)), 'Admin order list (filter "Đã hủy") shows the customer-cancelled order');
    $dashAfter = $dashCancelled();
    check($dashAfter === $dashBefore + 3, 'Dashboard "Đơn theo trạng thái": "Đã hủy" ' . $dashBefore . ' -> ' . $dashAfter . ' (3 cancels, read from the DB)');

    check($liveCounts() === $liveBefore, 'Live database unchanged (orders, total stock, order lines)');
    echo "Completed $checks order-cancel checks. Live database untouched.\n";
} finally {
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
    if ($created) { $live->query("DROP DATABASE `$testName`"); echo "Dropped $testName.\n"; }
    $resolved = realpath($temp);
    if ($resolved && dirname($resolved) === realpath(sys_get_temp_dir()) && str_starts_with(basename($resolved), 'motoparts_p55_')) {
        $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($resolved, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($items as $item) { $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname()); }
        rmdir($resolved);
    }
}
