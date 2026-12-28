<?php
// CLI only (phase 39): one phone rule (10 digits starting with 0, Core\Phone) and one new-password rule (6–64
// characters, at most 72 bytes, Core\Password) for every form. Builds an isolated copy (all tables from the live
// schema, fixture rows, temporary scr copy, PHP built-in server); never writes to the live database.
// Run: php tests/phone-password.php --isolated [--browser]
if (PHP_SAPI !== 'cli' || !in_array('--isolated', $argv, true)) {
    exit("Run: php tests/phone-password.php --isolated [--browser]\n");
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$root = dirname(__DIR__);
define('MOTOPARTS_MVC_ENTRY', true); require $root . '/scr/backend/config/database.php';
require $root . '/scr/backend/Core/Phone.php'; require $root . '/scr/backend/Core/Password.php';
use MotoParts\App\Core\Password;
use MotoParts\App\Core\Phone;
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
function token(string $page, string $field = 'csrf_token'): string {
    $node = dom(request($page)[1])->query('//main//form//input[@name="' . $field . '"]')->item(0);
    return $node ? $node->getAttribute('value') : '';
}
// The alert shown after a redirect (register, profile, address book, checkout), as plain text.
function alert(string $page): string {
    $node = dom(request($page)[1])->query('//main//*[@role="alert" or contains(@class,"alert")]')->item(0);
    return $node ? trim(preg_replace('/[ \t\r\n]+/', ' ', $node->textContent)) : '';
}
function session(int $id): void { request('p39-session.php?id=' . $id); }
try {
    // ---- Shared rules (no server).
    $phones = ['0912345678' => '0912345678', '0912 345 678' => '0912345678', '0912.345.678' => '0912345678', '0912-345-678' => '0912345678',
        '+84912345678' => '0912345678', '84912345678' => '0912345678', '091234567' => null, '09123456789' => null, '1912345678' => null, 'abc' => null, '' => null];
    foreach ($phones as $input => $expected) check(Phone::normalize((string) $input) === $expected, 'Phone::normalize(' . json_encode((string) $input) . ') = ' . json_encode($expected));
    // The browser helper (form-validation-vi.js) gives the same saved form for the valid inputs and never a valid number for the others.
    $runner = tempnam(sys_get_temp_dir(), 'phone') . '.cjs'; $input = tempnam(sys_get_temp_dir(), 'phone');
    file_put_contents($runner, 'const vm=require("vm"),fs=require("fs");const c=vm.createContext({Intl});vm.runInContext(fs.readFileSync(process.argv[2],"utf8"),c);'
        . 'process.stdout.write(JSON.stringify(JSON.parse(fs.readFileSync(process.argv[3],"utf8")).map(v=>c.MotoPartsFormMessages.phone(v))));');
    file_put_contents($input, json_encode(array_map('strval', array_keys($phones))));
    try { $js = json_decode((string) shell_exec('node ' . escapeshellarg($runner) . ' ' . escapeshellarg($root . '/scr/assets/js/form-validation-vi.js') . ' ' . escapeshellarg($input)), true); }
    finally { @unlink($runner); @unlink($input); @unlink(substr($runner, 0, -4)); }
    $same = is_array($js) && count($js) === count($phones);
    foreach (array_values($phones) as $i => $expected) $same = $same && ($expected !== null ? $js[$i] === $expected : !preg_match('/\A0[0-9]{9}\z/', (string) $js[$i]));
    check($same, 'Browser phone helper matches Phone::normalize: ' . json_encode($js, JSON_UNESCAPED_UNICODE));
    $passwords = [['abcde', Password::LENGTH_MESSAGE], ['abcdef', null], [str_repeat('a', 64), null], [str_repeat('a', 65), Password::LENGTH_MESSAGE],
        [str_repeat('ộ', 30), Password::BYTES_MESSAGE], ['mậtkhẩu1', null], ["abc\0def", Password::INVALID_MESSAGE]];
    foreach ($passwords as [$sample, $message]) {
        try { $result = Password::validateNew($sample, $sample) === $sample ? null : 'changed'; } catch (DomainException $e) { $result = $e->getMessage(); }
        check($result === $message, 'Password::validateNew ' . mb_strlen($sample) . ' ký tự / ' . strlen($sample) . ' byte → ' . ($message ?? 'nhận'));
    }
    try { Password::validateNew('abcdef', 'abcdeg'); $result = null; } catch (DomainException $e) { $result = $e->getMessage(); }
    check($result === 'Mật khẩu xác nhận không khớp.', 'Password::validateNew: different confirmation → "Mật khẩu xác nhận không khớp."');
    check(Phone::MESSAGE === 'Số điện thoại phải gồm đúng 10 chữ số và bắt đầu bằng số 0, ví dụ: 0912345678.' && Phone::HINT === 'Nhập 10 chữ số, ví dụ: 0912345678.'
        && Password::LENGTH_MESSAGE === 'Mật khẩu phải từ 6 đến 64 ký tự.' && Password::HINT === 'Mật khẩu từ 6 đến 64 ký tự.'
        && Password::BYTES_MESSAGE === 'Mật khẩu quá dài, vui lòng dùng ít ký tự có dấu hơn hoặc rút ngắn mật khẩu.', 'Vietnamese messages and hints as specified');
    // Every form calls the shared rules; no old 9–11 digit rule or byte wording left in the code.
    $source = static fn(string $path): string => file_get_contents($root . '/scr/' . $path);
    check(!str_contains($source('backend/Services/AuthService.php'), 'Phone::') && str_contains($source('backend/Controllers/Storefront/ProfileController.php'), 'Phone::normalize(')
        && str_contains($source('backend/Controllers/Storefront/AddressController.php'), 'Phone::normalize(') && str_contains($source('backend/Controllers/Storefront/CheckoutController.php'), 'Phone::normalize(')
        && str_contains($source('backend/Services/AuthService.php'), 'Password::validateNew(') && str_contains($source('backend/Controllers/Storefront/ProfileController.php'), 'Password::validateNew('),
        'Profile, address book and checkout call Core\Phone (register asks no phone since phase 44.3); register and "Đổi mật khẩu" call Core\Password');
    $old = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/scr', FilesystemIterator::SKIP_DOTS)) as $file) {
        $path = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
        if (preg_match('~/(vendor|adminlte)/~', $path) || !preg_match('/\.(php|js)$/', $path)) continue;
        if (preg_match('/\{9,11\}|9 đến 11|6 đến 72 byte|theo quy tắc đăng ký hiện tại|không trùng khớp/u', file_get_contents($file->getPathname()))) $old[] = $path;
    }
    check(!$old, 'No old phone rule (9–11 digits) or byte / "theo quy tắc đăng ký hiện tại" wording left in scr: ' . implode(', ', $old));

    // ---- Isolated copy.
    $live->query("CREATE DATABASE `$testName` CHARACTER SET utf8mb4");
    $created = true;
    $db = new mysqli($host, $username, $password, $testName);
    $db->set_charset('utf8mb4');
    $db->query('SET FOREIGN_KEY_CHECKS=0');
    foreach (array_column($live->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetch_all(), 0) as $table) {
        $db->query(preg_replace('/AUTO_INCREMENT=\d+/', '', $live->query("SHOW CREATE TABLE `$table`")->fetch_row()[1]));
    }
    $db->query('SET FOREIGN_KEY_CHECKS=1');
    $db->query("INSERT INTO danh_muc (id,name,description) VALUES (1,'Bugi','Bugi đánh lửa')");
    $db->query("INSERT INTO san_pham (id,category_id,name,price,image,brand,stock,description) VALUES (1,1,'Bugi NGK Iridium',150000,'','NGK',50,'Bugi')");
    // Accounts made before phase 39: a 3-character password, a 70-character one (allowed then: ≤ 72 bytes) and
    // a stored phone of 11 digits. They still sign in and their data is shown as it is.
    $insert = $db->prepare('INSERT INTO nguoi_dung (id,fullname,email,password,phone,role) VALUES (?,?,?,?,?,?)');
    $oldLong = str_repeat('Ab1', 23) . 'xyz!';
    foreach ([[1, 'Quản trị viên', 'quantri@vidu.vn', 'Admin-secret1', '0900000001', 'admin'], [2, 'Khách cũ', 'khachcu@vidu.vn', 'abc', '09012345678', 'customer'],
        [3, 'Khách mật khẩu dài', 'khachdai@vidu.vn', $oldLong, '0900000003', 'customer']] as [$id, $name, $email, $secret, $phone, $role]) {
        $hash = password_hash($secret, PASSWORD_DEFAULT);
        $insert->bind_param('isssss', $id, $name, $email, $hash, $phone, $role); $insert->execute();
    }
    $db->query("INSERT INTO dia_chi_giao_hang (id,user_id,fullname,phone,address,is_default) VALUES (1,2,'Người nhận cũ','090123456','12 Lê Lợi, Quận 1',1)");
    $db->query("INSERT INTO don_hang (id,user_id,fullname,phone,address,note,total,status,created_at) VALUES (1,2,'Đơn cũ','090123456','12 Lê Lợi','',150000,'pending','2026-11-10 09:00:00')");
    $db->query("INSERT INTO chi_tiet_don_hang (order_id,product_id,quantity,price) VALUES (1,1,1,150000)");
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
    // Session fixture (temporary copy only): ?id=N signs in user N with one product in the cart; ?id=0 is a guest.
    file_put_contents($app . '/p39-session.php', '<?php session_start(); $id = (int) ($_GET["id"] ?? 0); $_SESSION = $id ? ["user" => ["id" => $id], "cart_owner" => $id, "cart" => [1 => 1], "checkout_items" => [1 => 1], "checkout_source" => "cart"] : []; echo "ok";');
    $cookie = $temp . '/cookies.txt';
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
    fclose($socket);
    $server = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $temp], [0 => ['pipe', 'r'], 1 => ['file', $temp . '/server.log', 'a'], 2 => ['file', $temp . '/server.log', 'a']], $pipes);
    if (!is_resource($server)) throw new RuntimeException('Cannot start isolated PHP server.');
    fclose($pipes[0]);
    for ($attempt = 0; $attempt < 40; $attempt++) { $probe = @fsockopen('127.0.0.1', $port); if ($probe) { fclose($probe); break; } usleep(100000); }
    $count = static fn(string $sql): int => (int) $db->query($sql)->fetch_row()[0];

    // ---- Form markup: phone boxes and new-password boxes.
    $phoneBox = static function (DOMXPath $x): bool {
        $input = $x->query('//main//input[@name="phone"]')->item(0);
        $help = $input ? $x->query('//*[@id="' . $input->getAttribute('aria-describedby') . '"]')->item(0) : null;
        return $input && $input->getAttribute('type') === 'tel' && $input->getAttribute('inputmode') === 'numeric' && $input->getAttribute('maxlength') === '10'
            && $input->getAttribute('pattern') === '0[0-9]{9}' && $input->hasAttribute('data-phone') && $input->getAttribute('data-error-pattern') === Phone::MESSAGE
            && $help && trim($help->textContent) === Phone::HINT;
    };
    $passwordBox = static fn(DOMXPath $x, string $name): bool => ($i = $x->query('//main//input[@name="' . $name . '"]')->item(0))
        && $i->getAttribute('type') === 'password' && $i->getAttribute('minlength') === '6' && $i->getAttribute('maxlength') === '64' && $i->getAttribute('data-error-length') === Password::LENGTH_MESSAGE;
    $noByte = static fn(string $html): bool => !preg_match('/\bbyte\b/iu', strip_tags($html)) && !str_contains($html, 'theo quy tắc đăng ký hiện tại');
    session(0);
    $html = request('pages/register.php')[1]; $x = dom($html);
    check($x->query('//main//input[@name="phone"]')->length === 0 && $x->query('//*[@id="phone-help"]')->length === 0 && !str_contains($html, 'Số điện thoại'),
        'Register: no phone box, label or hint (phase 44.3); the phone box stays in profile, address book and checkout');
    check($passwordBox($x, 'password') && $passwordBox($x, 'password_confirm') && trim($x->query('//*[@id="password-help"]')->item(0)?->textContent ?? '') === Password::HINT
        && $x->query('//input[@name="password_confirm" and @data-match="password" and @data-error-match="' . Password::CONFIRM_MESSAGE . '"]')->length === 1 && $noByte($html),
        'Register: password boxes minlength 6 / maxlength 64, hint "' . Password::HINT . '", confirmation checked; no "byte" wording');
    $login = dom(request('pages/login.php')[1])->query('//main//input[@name="password"]')->item(0);
    check($login && !$login->hasAttribute('minlength') && !$login->hasAttribute('maxlength'), 'Login: no length rule on the password (older passwords still sign in)');
    session(2);
    $html = request('pages/profile.php')[1]; $x = dom($html);
    $current = $x->query('//main//input[@name="current_password"]')->item(0);
    check($phoneBox($x) && $x->query('//main//input[@name="phone" and @value="09012345678"]')->length === 1, 'Profile: same phone box; the older stored number (11 digits) is shown as it is');
    check($passwordBox($x, 'new_password') && $passwordBox($x, 'password_confirm') && trim($x->query('//*[@id="new-password-help"]')->item(0)?->textContent ?? '') === Password::HINT
        && $current && !$current->hasAttribute('minlength') && !$current->hasAttribute('maxlength') && $noByte($html),
        'Profile "Đổi mật khẩu": new password boxes 6–64 with the hint, no rule on the current password, no "byte" / "theo quy tắc đăng ký hiện tại"');
    $html = request('pages/addresses.php')[1];
    check($phoneBox(dom($html)) && str_contains($html, '090123456'), 'Address book: same phone box; an older address with 9 digits is still listed');
    $html = request('pages/checkout.php')[1];
    check($phoneBox(dom($html)) && str_contains($html, '090123456'), 'Checkout: same phone box; the older saved address is still offered');

    // ---- Register.
    session(0);
    $register = static function (array $values) {
        session(0); // a guest registers (a signed-in visitor is sent away from the register page)
        $base = ['fullname' => 'Khách mới', 'email' => 'moi' . bin2hex(random_bytes(3)) . '@vidu.vn', 'password' => 'matkhau1', 'password_confirm' => 'matkhau1'];
        $data = array_replace($base, $values);
        if (!array_key_exists('password_confirm', $values) && array_key_exists('password', $values)) $data['password_confirm'] = $values['password'];
        [$status, , $headers] = request('actions/register.php', $data + ['csrf_token' => token('pages/register.php')]);
        return [$status, $headers, $data['email']];
    };
    // Phase 44.3: register asks no phone. Without one the account is created with phone NULL; a phone posted anyway
    // (valid or not) is ignored, never stored and never refused.
    $phoneOf = static fn(string $email): array => $db->query("SELECT phone FROM nguoi_dung WHERE email='$email'")->fetch_row() ?? ['missing'];
    [$status, $headers, $email] = $register([]);
    check($status === 303 && str_contains($headers, 'pages/login.php') && $phoneOf($email) === [null], 'Register without a phone creates the account with phone NULL');
    $noPhone = $email;
    foreach (['091234567' => '9 chữ số', '09123456789' => '11 chữ số', '1912345678' => 'không bắt đầu bằng 0', '0912.345.678' => 'hợp lệ', '+84 912 345 678' => 'dạng +84'] as $phone => $label) {
        [$status, $headers, $email] = $register(['phone' => $phone]);
        check($status === 303 && str_contains($headers, 'pages/login.php') && $phoneOf($email) === [null], "Register ignores a posted phone $phone ($label): account created, phone NULL");
    }
    foreach ([['abcde', Password::LENGTH_MESSAGE, '5 ký tự'], [str_repeat('a', 65), Password::LENGTH_MESSAGE, '65 ký tự'], [str_repeat('ộ', 30), Password::BYTES_MESSAGE, '30 ký tự "ộ" (90 byte)']] as [$secret, $message, $label]) {
        $before = $count('SELECT COUNT(*) FROM nguoi_dung');
        [$status] = $register(['password' => $secret]);
        check($status === 303 && $count('SELECT COUNT(*) FROM nguoi_dung') === $before && alert('pages/register.php') === $message, "Register refuses a password of $label: \"$message\"");
    }
    $before = $count('SELECT COUNT(*) FROM nguoi_dung');
    [$status] = $register(['password' => 'matkhau1', 'password_confirm' => 'matkhau2']);
    check($status === 303 && $count('SELECT COUNT(*) FROM nguoi_dung') === $before && alert('pages/register.php') === Password::CONFIRM_MESSAGE, 'Register: different confirmation → "' . Password::CONFIRM_MESSAGE . '"');
    $signIn = static function (string $email, string $secret): bool {
        session(0);
        request('actions/login.php', ['email' => $email, 'password' => $secret, 'csrf_token' => token('pages/login.php')]);
        $state = json_decode(request('p39-state.php')[1], true);
        return ($state['email'] ?? '') === $email;
    };
    file_put_contents($app . '/p39-state.php', '<?php session_start(); echo json_encode(["email" => $_SESSION["user"]["email"] ?? null]);');
    foreach ([['abcdef', '6 ký tự'], [str_repeat('b', 64), '64 ký tự'], ['mậtkhẩu1', '"mậtkhẩu1" (có dấu)']] as [$secret, $label]) {
        [$status, $headers, $email] = $register(['password' => $secret]);
        check($status === 303 && str_contains($headers, 'pages/login.php') && $signIn($email, $secret), "Register accepts a password of $label and the account signs in with it");
    }
    // An account made without a phone signs in; profile shows an empty phone box, checkout opens with an empty phone.
    $noPhoneId = (int) $db->query("SELECT id FROM nguoi_dung WHERE email='$noPhone'")->fetch_row()[0];
    $signedIn = $signIn($noPhone, 'matkhau1');
    session($noPhoneId);
    [$profileStatus, $profileHtml] = request('pages/profile.php');
    [$checkoutStatus, $checkoutHtml] = request('pages/checkout.php');
    check($signedIn && $profileStatus === 200 && dom($profileHtml)->query('//main//input[@name="phone" and @value=""]')->length === 1
        && $checkoutStatus === 200 && dom($checkoutHtml)->query('//main//input[@name="phone" and @value=""]')->length === 1,
        'An account without a phone signs in; profile and checkout open with an empty phone box to fill in');
    check($signIn('khachcu@vidu.vn', 'abc') && $signIn('khachdai@vidu.vn', $oldLong) && !$signIn('khachcu@vidu.vn', 'abd'),
        'Older accounts outside the new rule (3 characters; 70 characters) still sign in; a wrong password still fails');

    // ---- Profile (customer 2, phone stored with 11 digits, password "abc").
    session(2);
    $profile = static fn(array $values) => request('actions/profile.php', $values + ['csrf_token' => token('pages/profile.php')]);
    foreach (['091234567', '09123456789'] as $phone) {
        $profile(['operation' => 'profile', 'fullname' => 'Khách cũ', 'email' => 'khachcu@vidu.vn', 'phone' => $phone]);
        check(alert('pages/profile.php') === Phone::MESSAGE && $db->query('SELECT phone FROM nguoi_dung WHERE id=2')->fetch_row()[0] === '09012345678', "Profile refuses phone $phone; the stored number is unchanged");
    }
    $profile(['operation' => 'profile', 'fullname' => 'Khách cũ', 'email' => 'khachcu@vidu.vn', 'phone' => '+84912345678']);
    check(alert('pages/profile.php') === 'Cập nhật hồ sơ thành công.' && $db->query('SELECT phone FROM nguoi_dung WHERE id=2')->fetch_row()[0] === '0912345678', 'Profile: "+84912345678" saved as 0912345678 (the user had to fix the old number to save)');
    $hash = static fn(): string => $db->query('SELECT password FROM nguoi_dung WHERE id=2')->fetch_row()[0];
    foreach ([['abcde', Password::LENGTH_MESSAGE], [str_repeat('a', 65), Password::LENGTH_MESSAGE], [str_repeat('ộ', 30), Password::BYTES_MESSAGE]] as [$secret, $message]) {
        $profile(['operation' => 'password', 'current_password' => 'abc', 'new_password' => $secret, 'password_confirm' => $secret]);
        check(alert('pages/profile.php') === $message && password_verify('abc', $hash()), 'Profile "Đổi mật khẩu" refuses ' . mb_strlen($secret) . ' ký tự / ' . strlen($secret) . " byte: \"$message\"");
    }
    $profile(['operation' => 'password', 'current_password' => 'abc', 'new_password' => 'mậtkhẩu2', 'password_confirm' => 'mậtkhẩu3']);
    check(alert('pages/profile.php') === Password::CONFIRM_MESSAGE && password_verify('abc', $hash()), 'Profile "Đổi mật khẩu": different confirmation → "' . Password::CONFIRM_MESSAGE . '"');
    $profile(['operation' => 'password', 'current_password' => 'abc', 'new_password' => 'mậtkhẩu2', 'password_confirm' => 'mậtkhẩu2']);
    check(alert('pages/profile.php') === 'Đổi mật khẩu thành công.' && password_verify('mậtkhẩu2', $hash()) && $signIn('khachcu@vidu.vn', 'mậtkhẩu2'),
        'Profile "Đổi mật khẩu" from the old 3-character password to "mậtkhẩu2" (accented); the account signs in with it');

    // ---- Address book (customer 3).
    session(3);
    $address = static fn(string $phone) => request('actions/addresses.php', ['operation' => 'save', 'id' => '', 'fullname' => 'Người nhận', 'phone' => $phone, 'address' => '5 Hai Bà Trưng', 'csrf_token' => token('pages/addresses.php')]);
    foreach (['091234567', '09123456789'] as $phone) {
        $address($phone);
        check(alert('pages/addresses.php') === Phone::MESSAGE && $count('SELECT COUNT(*) FROM dia_chi_giao_hang WHERE user_id=3') === 0, "Address book refuses phone $phone");
    }
    $address('0912-345-678');
    $saved = $db->query('SELECT phone FROM dia_chi_giao_hang WHERE user_id=3')->fetch_all();
    check(count($saved) === 1 && $saved[0][0] === '0912345678' && alert('pages/addresses.php') === 'Đã cập nhật sổ địa chỉ.', 'Address book: "0912-345-678" saved as 0912345678');

    // ---- Checkout (customer 3, one product in the cart).
    $checkout = static function (string $phone) {
        session(3);
        $x = dom(request('pages/checkout.php')[1]);
        $field = static fn($name) => $x->query('//input[@name="' . $name . '"]')->item(0)?->getAttribute('value') ?? '';
        return request('actions/checkout.php', ['fullname' => 'Người nhận', 'phone' => $phone, 'address' => '5 Hai Bà Trưng', 'note' => '', 'csrf_token' => $field('csrf_token'), 'submit_token' => $field('submit_token')]);
    };
    foreach (['091234567', '09123456789'] as $phone) {
        $before = $count('SELECT COUNT(*) FROM don_hang');
        $checkout($phone);
        check($count('SELECT COUNT(*) FROM don_hang') === $before && str_contains(request('pages/checkout.php')[1], Phone::MESSAGE), "Checkout refuses phone $phone; no order");
    }
    $before = $count('SELECT COUNT(*) FROM don_hang');
    [$status, , $headers] = $checkout('+84912345678');
    check($status === 303 && $count('SELECT COUNT(*) FROM don_hang') === $before + 1 && $db->query('SELECT phone FROM don_hang ORDER BY id DESC LIMIT 1')->fetch_row()[0] === '0912345678', 'Checkout: "+84912345678" → order saved with 0912345678');

    // ---- Older data: shown as it is; the Admin order search by phone (phase 35.2) still finds it.
    session(1);
    $orders = dom(request('admin/orders.php?q=090123456')[1]);
    check($orders->query('//main//a[contains(@href,"order-detail.php?id=1")]')->length === 1 && str_contains(request('admin/order-detail.php?id=1')[1], '090123456'),
        'Admin order search by an older 9-digit phone still finds the order; its detail shows the number as it is');

    if (in_array('--browser', $argv, true)) {
        putenv('MOTOPARTS_UI_BASE_URL=http://127.0.0.1:' . $port . '/' . $project . '/scr/');
        passthru('node ' . escapeshellarg($root . '/tests/phone-password-browser.mjs'), $exit);
        check($exit === 0, 'Browser checks (English browser language)');
    }
    echo "Completed $checks phone and password checks. Live database untouched.\n";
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
