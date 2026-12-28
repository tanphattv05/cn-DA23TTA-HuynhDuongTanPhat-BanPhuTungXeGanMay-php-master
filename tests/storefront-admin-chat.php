<?php
// CLI only. Copies PHP/assets and table schemas into a random database; never writes to the live database.
if (PHP_SAPI !== 'cli' || !in_array('--isolated', $argv, true)) {
    exit("Run: php tests/storefront-admin-chat.php --isolated\n");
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
// Each actor keeps its own cookie jar; $actor selects it.
function request($path, $data = null, bool $json = false) {
    global $port, $project, $temp, $actor;
    $jar = $temp . '/cookie-' . $actor . '.txt';
    $ch = curl_init('http://127.0.0.1:' . $port . '/' . $project . '/scr/' . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true,
        CURLOPT_COOKIEFILE => $jar, CURLOPT_COOKIEJAR => $jar, CURLOPT_TIMEOUT => 15]);
    if ($json) curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);
    if ($data !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($data) ? http_build_query($data) : $data);
    $raw = curl_exec($ch);
    if ($raw === false) throw new RuntimeException(curl_error($ch));
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    return [$status, substr($raw, $headerSize), substr($raw, 0, $headerSize)];
}
function api($path, $data = null): array {
    [$status, $body, $headers] = request($path, $data, true);
    return [$status, json_decode($body, true), $headers, $body];
}
function as_user(string $name, int $id): void {
    global $actor;
    $actor = $name;
    request('chat-session.php?id=' . $id . '&role=' . (str_starts_with($name, 'admin') ? 'admin' : 'customer'));
}
try {
    $live->query("CREATE DATABASE `$testName` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
    $created = true;
    $db = new mysqli($host, $username, $password, $testName);
    $db->set_charset('utf8mb4');
    // Copy every existing table structure except the chat tables (tested before/after migration).
    // Phase 56: the chat tables are cuoc_tro_chuyen / tin_nhan since the phase 51 rename.
    $tables = array_column($live->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetch_all(), 0);
    $pending = array_values(array_filter($tables, static fn($t) => !in_array($t, ['cuoc_tro_chuyen', 'tin_nhan'], true)));
    $db->query('SET FOREIGN_KEY_CHECKS=0');
    foreach ($pending as $table) {
        $schema = $live->query('SHOW CREATE TABLE `' . $table . '`')->fetch_row()[1];
        $db->query(preg_replace('/AUTO_INCREMENT=\d+/', 'AUTO_INCREMENT=1', $schema));
    }
    $db->query('SET FOREIGN_KEY_CHECKS=1');
    $db->query("INSERT INTO nguoi_dung (id,fullname,email,password,phone,role) VALUES
        (1,'Admin Secret Name','admin@test.invalid','unused','0900000001','admin'),
        (2,'Khách <b>A</b>','alpha@test.invalid','unused','0900000002','customer'),
        (3,'Customer Beta','beta@test.invalid','unused','0900000003','customer'),
        (4,'Second Admin Hidden','admin2@test.invalid','unused','0900000004','admin')");
    mkdir($app, 0777, true);
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/scr', FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root . '/scr') + 1));
        if (str_starts_with($relative, 'assets/images/products/') || str_contains($relative, 'adminlte')) continue;
        if (!in_array($file->getExtension(), ['php', 'js', 'css'], true)) continue;
        $target = $app . '/' . $relative;
        if (!is_dir(dirname($target))) mkdir(dirname($target), 0777, true);
        copy($file->getPathname(), $target);
    }
    if (!is_dir($app . '/assets/images/products')) mkdir($app . '/assets/images/products', 0777, true);
    $config = "<?php if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; } mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); \$conn = new mysqli("
        . var_export($host, true) . ',' . var_export($username, true) . ',' . var_export($password, true)
        . ',' . var_export($testName, true) . "); \$conn->set_charset('utf8mb4');";
    file_put_contents($app . '/backend/config/database.php', $config);
    // Fixture exists only in the temporary copy; mirrors what login stores.
    file_put_contents($app . '/chat-session.php', '<?php session_start(); $id=(int)$_GET["id"]; $_SESSION=[]; if ($id) { $_SESSION["user"]=["id"=>$id,"role"=>$_GET["role"]??"customer"]; $_SESSION["cart_owner"]=$id; }');
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $address = stream_socket_get_name($socket, false);
    $port = (int) substr(strrchr($address, ':'), 1);
    fclose($socket);
    $server = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $temp],
        [0 => ['pipe','r'], 1 => ['file',$temp . '/server.log','a'], 2 => ['file',$temp . '/server.log','a']], $pipes);
    if (!is_resource($server)) throw new RuntimeException('Cannot start isolated PHP server.');
    fclose($pipes[0]);
    for ($attempt = 0; $attempt < 40; $attempt++) {
        $probe = @fsockopen('127.0.0.1', $port);
        if ($probe) { fclose($probe); break; }
        usleep(100000);
    }
    $chatToken = static function (string $html): string {
        preg_match('/id="chat-form"[\s\S]*?name="csrf_token" value="([^"]+)"/', $html, $m);
        return $m[1] ?? '';
    };
    $adminToken = static function (string $html): string {
        preg_match('/id="admin-chat-form"[\s\S]*?name="csrf_token" value="([^"]+)"/', $html, $m);
        return $m[1] ?? '';
    };
    $count = static fn(string $table): int => (int) $db->query('SELECT COUNT(*) FROM ' . $table)->fetch_row()[0];

    // ---- Before migration: site works, chat reports unavailable.
    as_user('alpha', 2);
    [$status, $home] = request('index.php');
    check($status === 200 && str_contains($home, 'data-chat-state="customer"') && str_contains($home, 'assets/js/chat-widget.js'), 'Before migration: storefront renders with customer widget');
    $alphaToken = $chatToken($home);
    check(strlen($alphaToken) === 64, 'Widget form carries the existing auth CSRF token');
    [$status, $json] = api('pages/chat.php');
    check($status === 503 && ($json['unavailable'] ?? false) === true && str_contains($json['error'], 'Chức năng nhắn tin chưa khả dụng'), 'Before migration: messages endpoint 503 friendly');
    [$status, $json] = api('actions/chat.php', ['csrf_token' => $alphaToken, 'operation' => 'send', 'body' => 'Hello']);
    check($status === 503 && ($json['unavailable'] ?? false) === true, 'Before migration: send endpoint 503 friendly');
    as_user('admin', 1);
    [$status, $html] = request('admin/messages.php');
    check($status === 503 && str_contains($html, 'Chức năng nhắn tin chưa khả dụng') && str_contains($html, 'app-sidebar'), 'Before migration: Admin inbox 503 with layout');
    [$status, $html] = request('admin/index.php');
    check($status === 200 && str_contains($html, 'admin/messages.php') && preg_match('/id="admin-chat-badge"[^>]*hidden/', $html), 'Before migration: dashboard works, sidebar link without badge');
    $log = file_get_contents($temp . '/server.log');
    check(!str_contains($log, 'Fatal'), 'Before migration: no fatal errors logged');

    // ---- Migration creates exactly two empty tables.
    $tablesBefore = (int) $db->query('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()')->fetch_row()[0];
    // Add the two tables exactly as database/database-schema.sql defines them (migration files removed after phase 59).
    require_once $root . '/tests/fixtures/schema-table.php';
    $chatMigration = schema_table_sql($root, 'cuoc_tro_chuyen') . "\n" . schema_table_sql($root, 'tin_nhan');
    $db->multi_query($chatMigration);
    do { if ($r = $db->store_result()) $r->free(); } while ($db->more_results() && $db->next_result());
    $tablesAfter = (int) $db->query('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()')->fetch_row()[0];
    check($tablesAfter === $tablesBefore + 2 && $count('cuoc_tro_chuyen') === 0 && $count('tin_nhan') === 0, 'Migration adds two empty chat tables only');

    // ---- Permissions.
    $actor = 'guest'; request('chat-session.php?id=0');
    [$status, $html] = request('index.php');
    check($status === 200 && str_contains($html, 'data-chat-state="guest"') && str_contains($html, 'Đăng nhập để nhắn tin với cửa hàng') && !str_contains($html, 'chat-widget.js'), 'Guest sees login prompt, no chat script');
    [$status, $json, $headers] = api('pages/chat.php');
    check($status === 401 && ($json['login'] ?? false) === true && stripos($headers, 'application/json') !== false, 'Guest messages endpoint 401 JSON');
    check(api('actions/chat.php', ['operation' => 'send', 'body' => 'x'])[0] === 401, 'Guest send endpoint 401');
    foreach (['admin/messages.php', 'admin/chat-messages.php?id=1', 'admin/save-message.php'] as $path) {
        [$status, , $headers] = request($path, str_contains($path, 'save') ? ['operation' => 'send'] : null);
        check($status === 302 && preg_match('~Location: [^\r\n]*/pages/login\.php~i', $headers), 'Guest redirected to login: ' . $path);
    }
    as_user('admin', 1);
    [$status, $html] = request('index.php');
    check($status === 200 && !str_contains($html, 'id="chat-widget"'), 'Admin sees no storefront widget');
    check(api('pages/chat.php')[0] === 403 && api('actions/chat.php', ['operation' => 'send', 'body' => 'x'])[0] === 403, 'Admin denied storefront chat endpoints');
    as_user('alpha', 2);
    foreach (['admin/messages.php', 'admin/chat-messages.php?id=1', 'admin/save-message.php'] as $path) {
        check(request($path, str_contains($path, 'save') ? ['operation' => 'send', 'conversation_id' => '1', 'body' => 'x'] : null)[0] === 403, 'Customer denied Admin endpoint: ' . $path);
    }
    check(api('actions/chat.php')[0] === 405 && api('pages/chat.php', ['x' => 1])[0] === 405, 'Wrong HTTP methods rejected');
    [, , $headers] = api('pages/chat.php');
    check(stripos($headers, 'Cache-Control: no-store') !== false && stripos($headers, 'X-Content-Type-Options: nosniff') !== false, 'JSON responses no-store and nosniff');

    // ---- CSRF and validation (no rows written).
    $alphaToken = $chatToken(request('index.php')[1]);
    foreach ([['csrf_token' => 'bad'], ['csrf_token' => null], ['csrf_token' => ['x']]] as $bad) {
        $payload = array_replace(['csrf_token' => $alphaToken, 'operation' => 'send', 'body' => 'CSRF probe'], $bad);
        if ($bad['csrf_token'] === null) unset($payload['csrf_token']);
        check(api('actions/chat.php', $payload)[0] === 403 && $count('tin_nhan') === 0, 'CSRF rejects ' . json_encode($bad));
    }
    foreach (['empty' => '', 'spaces' => " \n\t ", 'too long' => str_repeat('á', 1001), 'bad utf8' => "abc\xff", 'control only' => "\x01\x02"] as $label => $body) {
        [$status, $json] = api('actions/chat.php', ['csrf_token' => $alphaToken, 'operation' => 'send', 'body' => $body]);
        check($status === 422 && is_string($json['error'] ?? null) && $count('tin_nhan') === 0, 'Invalid message rejected: ' . $label);
    }
    check(api('actions/chat.php', ['csrf_token' => $alphaToken, 'operation' => 'send', 'body' => ['x']])[0] === 422 && $count('tin_nhan') === 0, 'Array body rejected');
    check(api('actions/chat.php', ['csrf_token' => $alphaToken, 'operation' => 'drop'])[0] === 400, 'Unknown operation rejected');

    // ---- Sending: ownership from session, one conversation per customer.
    [$status, $json] = api('actions/chat.php', ['csrf_token' => $alphaToken, 'operation' => 'send', 'body' => str_repeat('á', 1000), 'user_id' => '3', 'conversation_id' => '99']);
    check($status === 201 && $json['message']['mine'] === true && $json['message']['name'] === 'Bạn' && mb_strlen($json['message']['body']) === 1000, 'Exactly 1000 characters accepted');
    $alphaConversation = (int) $db->query('SELECT id FROM cuoc_tro_chuyen WHERE user_id=2')->fetch_row()[0];
    check($count('cuoc_tro_chuyen') === 1 && (int) $db->query('SELECT user_id FROM cuoc_tro_chuyen')->fetch_row()[0] === 2, 'Posted user/conversation IDs ignored; session owner used');
    $xss = "  <script>alert(1)</script><img src=x onerror=alert(2)>\r\nDòng 2  ";
    [$status, $json] = api('actions/chat.php', ['csrf_token' => $alphaToken, 'operation' => 'send', 'body' => $xss]);
    $xssId = (int) $json['message']['id'];
    check($status === 201 && $json['message']['body'] === "<script>alert(1)</script><img src=x onerror=alert(2)>\nDòng 2", 'Body trimmed, newlines normalized, stored as plain text');
    api('actions/chat.php', ['csrf_token' => $alphaToken, 'operation' => 'send', 'body' => 'Câu hỏi thứ ba']);
    check($count('cuoc_tro_chuyen') === 1 && (int) $db->query("SELECT COUNT(*) FROM tin_nhan WHERE conversation_id=$alphaConversation AND sender_role='customer' AND sender_id=2")->fetch_row()[0] === 3, 'Single conversation keeps all customer messages');

    // ---- Polling after_id.
    [$status, $json] = api('pages/chat.php?after_id=0');
    $ids = array_column($json['messages'], 'id');
    check($status === 200 && count($ids) === 3 && $ids === array_values(array_unique($ids)) && $ids === array_map('intval', $ids) && $ids[0] < $ids[2], 'after_id=0 returns history oldest first');
    check(api('pages/chat.php?after_id=' . $ids[0])[1]['messages'] === array_slice($json['messages'], 1), 'after_id returns only newer messages');
    check(api('pages/chat.php?after_id=' . end($ids))[1]['messages'] === [], 'after_id at newest returns nothing');
    foreach (['abc', '-1', '1.5', '01', '2147483648'] as $bad) check(api('pages/chat.php?after_id=' . rawurlencode($bad))[0] === 400, 'Invalid after_id rejected: ' . $bad);
    check(api('pages/chat.php?after_id[]=1')[0] === 400, 'Array after_id rejected');

    // ---- IDOR between two customers.
    as_user('beta', 3);
    $betaToken = $chatToken(request('index.php')[1]);
    [$status, $json, , $raw] = api('pages/chat.php?after_id=0&user_id=2&conversation_id=' . $alphaConversation);
    check($status === 200 && $json['messages'] === [] && !str_contains($raw, 'Câu hỏi thứ ba'), 'Customer B cannot read customer A conversation');
    api('actions/chat.php', ['csrf_token' => $betaToken, 'operation' => 'read', 'up_to' => '2147483647', 'conversation_id' => $alphaConversation]);
    check((int) $db->query("SELECT customer_last_read_id FROM cuoc_tro_chuyen WHERE id=$alphaConversation")->fetch_row()[0] === 0, 'Customer B read cannot touch customer A pointers');
    check(api('actions/chat.php', ['csrf_token' => $alphaToken, 'operation' => 'send', 'body' => 'Token of A'])[0] === 403, 'CSRF token is bound to its own session');

    // ---- Rate limit 10/minute per customer.
    for ($i = 1; $i <= 10; $i++) api('actions/chat.php', ['csrf_token' => $betaToken, 'operation' => 'send', 'body' => 'Beta ' . $i]);
    [$status, $json, $headers] = api('actions/chat.php', ['csrf_token' => $betaToken, 'operation' => 'send', 'body' => 'Beta 11']);
    $betaConversation = (int) $db->query('SELECT id FROM cuoc_tro_chuyen WHERE user_id=3')->fetch_row()[0];
    $betaCount = static fn(): int => (int) $db->query("SELECT COUNT(*) FROM tin_nhan WHERE conversation_id=$betaConversation")->fetch_row()[0];
    check($status === 429 && stripos($headers, 'Retry-After: 60') !== false && $betaCount() === 10, 'Eleventh message within a minute rejected (429)');
    $db->query("UPDATE tin_nhan SET created_at = NOW() - INTERVAL 2 MINUTE WHERE conversation_id=$betaConversation");
    check(api('actions/chat.php', ['csrf_token' => $betaToken, 'operation' => 'send', 'body' => 'Beta later'])[0] === 201 && $betaCount() === 11, 'Rate limit window expires');

    // ---- Admin side: badge, list, escaping, unread counts.
    as_user('admin', 1);
    [$status, $html] = request('admin/index.php');
    check(preg_match('/id="admin-chat-badge"[^>]*>2</', $html) === 1, 'Sidebar badge counts two conversations with unread messages');
    [$status, $html] = request('admin/messages.php');
    check($status === 200 && substr_count($html, 'data-conversation=') === 2 && str_contains($html, 'Khách &lt;b&gt;A&lt;/b&gt;') && !str_contains($html, 'Khách <b>A</b>'), 'Inbox lists conversations with escaped names');
    check(str_contains($html, 'Beta later') && strpos($html, 'Customer Beta') < strpos($html, 'Khách &lt;b&gt;A'), 'Inbox ordered by latest message with preview');
    [$status, $html] = request('admin/messages.php?id=' . $alphaConversation);
    $token = $adminToken($html);
    check($status === 200 && str_contains($html, '&lt;script&gt;alert(1)&lt;/script&gt;&lt;img src=x onerror=alert(2)&gt;') && !str_contains($html, '<script>alert(1)') && !str_contains($html, '<img src=x'), 'Stored XSS escaped in Admin conversation');
    check(strlen($token) === 64 && str_contains($html, 'data-last-id="') && str_contains($html, 'customer-detail.php?id=2'), 'Conversation view has Admin CSRF, polling state and customer link');
    check((int) $db->query("SELECT admin_last_read_id FROM cuoc_tro_chuyen WHERE id=$alphaConversation")->fetch_row()[0] === 0, 'GET conversation view does not write read state');
    foreach (['?id=999999', '?id=abc', '?id=0'] as $query) check(request('admin/messages.php' . $query)[0] === 404, 'Unknown conversation 404: ' . $query);
    [$status, $html] = request('admin/messages.php?q=' . rawurlencode('beta@test'));
    check(substr_count($html, 'data-conversation=') === 1 && str_contains($html, 'Customer Beta'), 'Inbox search by email');
    check(substr_count(request('admin/messages.php?q=%25')[1], 'data-conversation=') === 0, 'Search wildcard treated literally');

    // ---- Admin reply.
    check(api('admin/save-message.php', ['csrf_token' => 'bad', 'conversation_id' => $alphaConversation, 'operation' => 'send', 'body' => 'x'])[0] === 403, 'Admin CSRF enforced');
    $before = $count('tin_nhan');
    [$status, $json] = api('admin/save-message.php', ['csrf_token' => $token, 'conversation_id' => '999999', 'operation' => 'send', 'body' => 'Nobody']);
    check($status === 404 && $count('tin_nhan') === $before && $count('cuoc_tro_chuyen') === 2, 'Admin cannot start a new conversation');
    check(api('admin/save-message.php', ['csrf_token' => $token, 'conversation_id' => 'abc', 'operation' => 'send', 'body' => 'x'])[0] === 400, 'Admin invalid conversation ID 400');
    check(api('admin/save-message.php', ['csrf_token' => $token, 'conversation_id' => $alphaConversation, 'operation' => 'send', 'body' => '   '])[0] === 422, 'Admin empty reply rejected');
    check(request('admin/save-message.php')[0] === 405 && api('admin/chat-messages.php?id=' . $alphaConversation, ['x' => 1])[0] === 405, 'Admin wrong methods rejected');
    [$status, $json] = api('admin/save-message.php', ['csrf_token' => $token, 'conversation_id' => $alphaConversation, 'operation' => 'send', 'body' => 'Shop reply <b>1</b>']);
    $replyId = (int) $json['message']['id'];
    check($status === 201 && $json['message']['name'] === 'Cửa hàng' && $json['message']['mine'] === true && $json['unread_conversations'] === 1, 'Admin reply saved; replying marks conversation read');
    check((int) $db->query("SELECT sender_id FROM tin_nhan WHERE id=$replyId")->fetch_row()[0] === 1, 'Reply sender is the authenticated Admin');
    [$status, $json] = api('admin/chat-messages.php?id=' . $alphaConversation . '&after_id=' . $xssId);
    check($status === 200 && array_column($json['messages'], 'body') === ['Câu hỏi thứ ba', 'Shop reply <b>1</b>'] && $json['messages'][0]['name'] === 'Khách <b>A</b>', 'Admin polling returns only newer messages');
    check(api('admin/chat-messages.php?id=999999')[0] === 404 && api('admin/chat-messages.php?id=' . $alphaConversation . '&after_id=x')[0] === 400, 'Admin polling validates parameters');
    [$status, , $headers] = request('admin/save-message.php', ['csrf_token' => $token, 'conversation_id' => $alphaConversation, 'operation' => 'send', 'body' => 'Form reply']);
    check($status === 303 && str_contains($headers, 'admin/messages.php?id=' . $alphaConversation) && str_contains(request('admin/messages.php?id=' . $alphaConversation)[1], 'Đã gửi trả lời.'), 'Non-JS reply uses PRG and flash');

    // ---- Customer unread and mark read.
    as_user('alpha', 2);
    $alphaToken = $chatToken(request('index.php')[1]);
    [$status, $json, , $raw] = api('pages/chat.php?after_id=0');
    $last = end($json['messages']);
    check($json['unread'] === 2 && $last['name'] === 'Cửa hàng' && $last['mine'] === false && !str_contains($raw, 'Admin Secret Name'), 'Customer unread counts store replies; Admin name hidden');
    [$status, $json] = api('actions/chat.php', ['csrf_token' => $alphaToken, 'operation' => 'read', 'up_to' => (string) $replyId]);
    check($status === 200 && $json['unread'] === 1, 'Mark read only up to the displayed message');
    api('actions/chat.php', ['csrf_token' => $alphaToken, 'operation' => 'read', 'up_to' => '2147483647']);
    $maxId = (int) $db->query("SELECT MAX(id) FROM tin_nhan WHERE conversation_id=$alphaConversation")->fetch_row()[0];
    check((int) $db->query("SELECT customer_last_read_id FROM cuoc_tro_chuyen WHERE id=$alphaConversation")->fetch_row()[0] === $maxId && api('pages/chat.php?after_id=0')[1]['unread'] === 0, 'Read pointer capped at newest message; unread 0');
    check(api('actions/chat.php', ['csrf_token' => $alphaToken, 'operation' => 'read', 'up_to' => '-1'])[0] === 400, 'Invalid up_to rejected');
    api('actions/chat.php', ['csrf_token' => $alphaToken, 'operation' => 'send', 'body' => 'Cảm ơn shop']);

    // ---- Admin mark read and second admin; rate limit 30/minute per Admin.
    as_user('admin', 1);
    check(preg_match('/id="admin-chat-badge"[^>]*>2</', request('admin/index.php')[1]) === 1, 'New customer message raises Admin badge again');
    $token = $adminToken(request('admin/messages.php?id=' . $betaConversation)[1]);
    [$status, $json] = api('admin/save-message.php', ['csrf_token' => $token, 'conversation_id' => $betaConversation, 'operation' => 'read', 'up_to' => '2147483647']);
    check($status === 200 && $json['unread_conversations'] === 1, 'Admin mark read lowers badge');
    check(api('admin/save-message.php', ['csrf_token' => $token, 'conversation_id' => '999999', 'operation' => 'read', 'up_to' => '1'])[0] === 404 && $count('cuoc_tro_chuyen') === 2, 'Admin mark read on unknown conversation 404');
    as_user('admin2', 4);
    $token2 = $adminToken(request('admin/messages.php?id=' . $betaConversation)[1]);
    for ($i = 1; $i <= 30; $i++) api('admin/save-message.php', ['csrf_token' => $token2, 'conversation_id' => $i % 2 ? $betaConversation : $alphaConversation, 'operation' => 'send', 'body' => 'Bulk ' . $i]);
    [$status, , $headers] = api('admin/save-message.php', ['csrf_token' => $token2, 'conversation_id' => $betaConversation, 'operation' => 'send', 'body' => 'Bulk 31']);
    check($status === 429 && (int) $db->query('SELECT COUNT(*) FROM tin_nhan WHERE sender_id=4')->fetch_row()[0] === 30, 'Admin 31st reply within a minute rejected (429)');
    $db->query("UPDATE tin_nhan SET created_at = NOW() - INTERVAL 2 MINUTE WHERE sender_id=4");
    check(api('admin/save-message.php', ['csrf_token' => $token2, 'conversation_id' => $betaConversation, 'operation' => 'send', 'body' => 'After window'])[0] === 201, 'Admin rate limit window expires');

    // ---- Pagination of the inbox (20 per page).
    $db->query("INSERT INTO nguoi_dung(fullname,email,password,role) SELECT CONCAT('Paged ',seq), CONCAT('paged',seq,'@test.invalid'),'unused','customer' FROM (SELECT 1 seq UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9 UNION SELECT 10 UNION SELECT 11 UNION SELECT 12 UNION SELECT 13 UNION SELECT 14 UNION SELECT 15 UNION SELECT 16 UNION SELECT 17 UNION SELECT 18 UNION SELECT 19) s");
    $db->query("INSERT INTO cuoc_tro_chuyen(user_id,last_message_at) SELECT id, NOW() - INTERVAL 1 DAY FROM nguoi_dung WHERE email LIKE 'paged%'");
    $db->query("INSERT INTO tin_nhan(conversation_id,sender_role,sender_id,body) SELECT c.id,'customer',c.user_id,'Paged hello' FROM cuoc_tro_chuyen c JOIN nguoi_dung u ON u.id=c.user_id WHERE u.email LIKE 'paged%'");
    as_user('admin', 1);
    [$status, $html] = request('admin/messages.php');
    check(substr_count($html, 'data-conversation=') === 20 && str_contains($html, '21 cuộc trò chuyện — Trang 1/2') && str_contains($html, 'messages.php?page=2'), 'Inbox paginates 20 per page');
    check(substr_count(request('admin/messages.php?page=2')[1], 'data-conversation=') === 1 && substr_count(request('admin/messages.php?page=99')[1], 'data-conversation=') === 1, 'Inbox page 2 and out-of-range page clamp');

    // ---- Deletion rules.
    $db->query('DELETE FROM nguoi_dung WHERE id=4');
    check((int) $db->query('SELECT COUNT(*) FROM tin_nhan WHERE sender_id IS NULL AND sender_role="admin"')->fetch_row()[0] === 31, 'Deleted Admin keeps replies (sender_id SET NULL)');
    as_user('beta', 3);
    [, $json, , $raw] = api('pages/chat.php?after_id=0');
    check(end($json['messages'])['name'] === 'Cửa hàng' && !str_contains($raw, 'Second Admin Hidden'), 'Orphaned store replies still shown as Cửa hàng');
    $db->query('DELETE FROM nguoi_dung WHERE id=3');
    check((int) $db->query("SELECT COUNT(*) FROM tin_nhan WHERE conversation_id=$betaConversation")->fetch_row()[0] === 0 && !$db->query('SELECT id FROM cuoc_tro_chuyen WHERE user_id=3')->fetch_row(), 'Deleting customer cascades conversation and messages');

    // ---- Optional real-browser smoke test (Edge headless) against this isolated server.
    if (in_array('--chat-browser', $argv, true)) {
        $db->query("INSERT INTO nguoi_dung(fullname,email,password,role) VALUES ('Browser Customer','browser@test.invalid','unused','customer')");
        $browserCustomer = (int) $db->insert_id;
        $db->query('INSERT INTO cuoc_tro_chuyen(user_id,last_message_at) VALUES (' . $browserCustomer . ',NOW())');
        $browserConversation = (int) $db->insert_id;
        $db->query("INSERT INTO tin_nhan(conversation_id,sender_role,sender_id,body) VALUES ($browserConversation,'admin',1,'<img src=x onerror=\"window.__chatXss=1\">Chào bạn')");
        // Everything else counts as read so the sidebar badge reflects only the browser flow.
        $db->query('UPDATE cuoc_tro_chuyen c SET admin_last_read_id=(SELECT COALESCE(MAX(m.id),0) FROM tin_nhan m WHERE m.conversation_id=c.id)');
        $environment = getenv();
        $environment['MOTOPARTS_CHAT_BASE_URL'] = 'http://127.0.0.1:' . $port . '/' . $project . '/scr/';
        $environment['MOTOPARTS_CHAT_CUSTOMER'] = (string) $browserCustomer;
        $environment['MOTOPARTS_CHAT_CONVERSATION'] = (string) $browserConversation;
        $process = proc_open(['node', __DIR__ . '/storefront-admin-chat-browser.mjs'], [0 => ['pipe', 'r'], 1 => STDOUT, 2 => STDERR], $pipes, $root, $environment);
        check(is_resource($process), 'Chat browser started');
        fclose($pipes[0]);
        check(proc_close($process) === 0, 'Chat browser passed');
        check((int) $db->query("SELECT COUNT(*) FROM tin_nhan WHERE conversation_id=$browserConversation")->fetch_row()[0] === 5, 'Browser flow stored exactly five messages');
    }

    // ---- Architecture boundaries.
    foreach (['pages/chat.php', 'actions/chat.php', 'admin/messages.php', 'admin/chat-messages.php', 'admin/save-message.php'] as $entry) {
        $source = file_get_contents($root . '/scr/' . $entry);
        check(strlen($source) < 400 && str_contains($source, 'backend/bootstrap.php') && !preg_match('/SELECT |mysqli_|\$_POST/', $source), 'Thin entry: ' . $entry);
    }
    foreach (['frontend/includes/storefront/chat-widget.php', 'frontend/Views/admin/messages/index.php'] as $view) {
        check(!preg_match('/mysqli_|\b(?:SELECT .+ FROM|INSERT INTO|UPDATE .+ SET)\b|\$_POST/', file_get_contents($root . '/scr/' . $view)), 'View has no SQL/POST: ' . $view);
    }
    foreach (['backend/Controllers/Storefront/ChatController.php', 'backend/Controllers/Admin/MessageController.php', 'backend/Services/ChatService.php'] as $file) {
        check(!preg_match('/\b(SELECT|INSERT|UPDATE|DELETE)\b/', file_get_contents($root . '/scr/' . $file)), 'No SQL outside Model: ' . basename($file));
    }
    check(!preg_match('/\$_(GET|POST|SESSION)/', file_get_contents($root . '/scr/backend/Models/Chat.php')), 'Chat model has no request/session access');
    foreach (['assets/js/chat-widget.js', 'assets/js/admin-chat.js'] as $js) {
        $source = file_get_contents($root . '/scr/' . $js);
        check(!preg_match('/innerHTML|outerHTML|insertAdjacentHTML|document\.write|eval\(/', $source) && str_contains($source, 'textContent') && str_contains($source, 'visibilitychange'), 'JS renders with textContent and pauses when hidden: ' . $js);
        check(request($js)[0] === 200, 'JS served: ' . $js);
    }
    foreach (['backend/Models/Chat.php', 'backend/Controllers/Storefront/ChatController.php', 'frontend/includes/storefront/chat-widget.php', 'frontend/Views/admin/messages/index.php'] as $internal) {
        check(request($internal)[0] === 403, 'Internal file guarded: ' . $internal);
    }
    check(!str_contains(file_get_contents($temp . '/server.log'), 'Fatal'), 'No fatal errors logged');
    echo "Completed $checks chat checks. Live database untouched.\n";
} finally {
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
    if ($created) $live->query("DROP DATABASE `$testName`");
    // Only remove the random temporary directory created by this process.
    $resolved = realpath($temp);
    $tempRoot = realpath(sys_get_temp_dir());
    if ($resolved && dirname($resolved) === $tempRoot && basename($resolved) === $testName) {
        $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($resolved, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($items as $item) { $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname()); }
        rmdir($resolved);
    }
}
