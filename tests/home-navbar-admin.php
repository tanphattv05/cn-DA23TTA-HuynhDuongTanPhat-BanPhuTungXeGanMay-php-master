<?php
// CLI only (phase 38, navbar 38.2): home page products and cards, text navbar, Admin buttons. Builds an isolated copy (all
// tables from the live schema, fixture rows, temporary scr copy, PHP built-in server); never writes to the
// live database. Run: php tests/home-navbar-admin.php --isolated [--browser]
if (PHP_SAPI !== 'cli' || !in_array('--isolated', $argv, true)) {
    exit("Run: php tests/home-navbar-admin.php --isolated [--browser]\n");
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
function dom(string $html): DOMXPath {
    $doc = new DOMDocument(); @$doc->loadHTML('<?xml encoding="UTF-8">' . $html);
    return new DOMXPath($doc);
}
// ASCII whitespace only: the no-break space inside a price ("123.456 ₫") is kept.
function text(?DOMNode $node): string { return $node ? trim(preg_replace('/[ \t\r\n]+/', ' ', $node->textContent), " \t\r\n") : ''; }
// Long customer name with markup: shown whole (no "…") and escaped in the account menu.
const CUSTOMER_NAME = 'Nguyễn Thị Minh Khai <b>Bình</b> Phường Võ Thị Sáu';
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
    $db->query("INSERT INTO danh_muc (id,name,description) VALUES (1,'Bugi','Bugi đánh lửa'),(2,'Nhớt xe','Dầu nhớt'),(3,'Lốp xe','Lốp và săm')");
    $insertUser = $db->prepare('INSERT INTO nguoi_dung (id,fullname,email,password,phone,role) VALUES (?,?,?,?,?,?)');
    foreach ([[1, 'Quản trị viên', 'quantri@vidu.vn', 'admin'], [2, CUSTOMER_NAME, 'khach@vidu.vn', 'customer']] as [$id, $name, $email, $role]) {
        $unused = 'unused'; $phone = '090000000' . $id;
        $insertUser->bind_param('isssss', $id, $name, $email, $unused, $phone, $role); $insertUser->execute();
    }
    // 10 products, created over 10 days; 9 and 10 share a time (newest order breaks the tie by id). 7 is sold out.
    for ($i = 1; $i <= 10; $i++) {
        $day = min($i, 9);
        $db->query("INSERT INTO san_pham (id,category_id,name,price,image,brand,stock,description,created_at) VALUES ($i," . (($i % 3) + 1) . ",'Phụ tùng thử số $i',"
            . (100000 + $i * 12500) . ",'','Hãng $i'," . ($i === 7 ? 0 : 5) . ",'Mô tả','2026-11-" . sprintf('%02d', $day) . " 08:00:00')");
    }
    $db->query("INSERT INTO hang_xe (id,name) VALUES (1,'Honda'),(2,'Yamaha')");
    $db->query("INSERT INTO dong_xe (id,brand_id,name) VALUES (1,1,'Vision'),(2,2,'Exciter')");
    $db->query("INSERT INTO xe_tuong_thich (product_id,vehicle_model_id) VALUES (1,1),(2,2)");
    foreach ([[1, 'pending'], [2, 'completed']] as [$id, $status]) {
        $db->query("INSERT INTO don_hang (id,user_id,fullname,phone,address,note,total,status,created_at) VALUES ($id,2,'Khách thử','0901234567','12 Lê Lợi','',300000,'$status','2026-11-1$id 09:00:00')");
        $db->query("INSERT INTO chi_tiet_don_hang (order_id,product_id,quantity,price) VALUES ($id,1,2,150000)");
    }
    $db->query("INSERT INTO cuoc_tro_chuyen (id,user_id,last_message_at) VALUES (1,2,'2026-11-21 22:10:00')");
    $db->query("INSERT INTO tin_nhan (conversation_id,sender_role,sender_id,body,created_at) VALUES (1,'customer',2,'Shop ơi, còn bugi không?','2026-11-21 21:58:00')");
    // Temporary copy of the whole scr with the test database.
    mkdir($app, 0777, true);
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/scr', FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) as $item) {
        $target = $app . '/' . substr($item->getPathname(), strlen($root . '/scr') + 1);
        if ($item->isDir()) { if (!is_dir($target)) mkdir($target, 0777, true); continue; }
        if (str_contains($item->getPathname(), DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'products' . DIRECTORY_SEPARATOR)) continue;
        if (!is_dir(dirname($target))) mkdir(dirname($target), 0777, true);
        copy($item->getPathname(), $target);
    }
    @mkdir($app . '/assets/images/products', 0777, true);
    // Ten existing shop photos (copied into the temporary copy only) so the cards look real in the screenshots.
    $photos = array_slice(array_values(array_filter(scandir($root . '/scr/assets/images/products'), static fn($f) => preg_match('/\.(jpe?g|png|webp)$/i', $f))), 0, 10);
    foreach ($photos as $photo) copy($root . '/scr/assets/images/products/' . $photo, $app . '/assets/images/products/' . $photo);
    $setPhotos = static function () use ($db, $photos): void {
        $statement = $db->prepare('UPDATE san_pham SET image=? WHERE id=?');
        foreach ($photos as $index => $photo) { $productId = $index + 1; $statement->bind_param('si', $photo, $productId); $statement->execute(); }
    };
    $setPhotos();
    $config = "<?php if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; } mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); \$conn = new mysqli("
        . var_export($host, true) . ',' . var_export($username, true) . ',' . var_export($password, true) . ',' . var_export($testName, true) . "); \$conn->set_charset('utf8mb4');";
    file_put_contents($app . '/backend/config/database.php', $config);
    // Session fixture (temporary copy only): ?id=1 Admin, ?id=2 customer with 3 items in the cart, ?id=0 guest.
    file_put_contents($app . '/p38-session.php', '<?php session_start(); $users = [1 => ["id" => 1, "fullname" => "Quản trị viên", "email" => "quantri@vidu.vn", "role" => "admin"], 2 => ["id" => 2, "fullname" => '
        . var_export(CUSTOMER_NAME, true) . ', "email" => "khach@vidu.vn", "role" => "customer"]]; $id = (int) ($_GET["id"] ?? 0); $_SESSION = isset($users[$id]) ? ["user" => $users[$id], "cart_owner" => $id, "cart" => [1 => 2, 2 => 1]] : []; echo "ok";');
    $cookie = $temp . '/cookies.txt';
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
    fclose($socket);
    $server = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $temp], [0 => ['pipe', 'r'], 1 => ['file', $temp . '/server.log', 'a'], 2 => ['file', $temp . '/server.log', 'a']], $pipes);
    if (!is_resource($server)) throw new RuntimeException('Cannot start isolated PHP server.');
    fclose($pipes[0]);
    for ($attempt = 0; $attempt < 40; $attempt++) { $probe = @fsockopen('127.0.0.1', $port); if ($probe) { fclose($probe); break; } usleep(100000); }
    $css = file_get_contents($root . '/scr/assets/css/style.css');

    // ---- A. Home page: the three cards are not links any more.
    request('p38-session.php?id=0');
    [$status, $home] = request('index.php');
    $x = dom($home);
    $teasers = $x->query('//section[contains(@class,"home-categories")]//article[contains(@class,"category-teaser")]');
    $titles = []; foreach ($teasers as $teaser) $titles[] = text($x->query('.//h3', $teaser)->item(0));
    check($status === 200 && $titles === ['Bảo dưỡng định kỳ', 'Vận hành ổn định', 'An tâm di chuyển'], 'A: the three cards keep their titles');
    $kept = true; foreach ($teasers as $teaser) $kept = $kept && $x->query('.//i[contains(@class,"bi-") and @aria-hidden="true"]', $teaser)->length === 1 && text($x->query('.//p', $teaser)->item(0)) !== '';
    check($kept && $x->query('//section[contains(@class,"home-categories")]//*[contains(@class,"category-teaser")]//a')->length === 0
        && $x->query('//*[contains(@class,"category-teaser")]/ancestor::a')->length === 0, 'A: each card keeps icon and description, contains no <a> and is not inside a link');
    check(!str_contains($home, 'Xem danh sách phụ tùng') && !str_contains(file_get_contents($root . '/scr/frontend/Views/storefront/home/index.php'), 'Xem danh sách phụ tùng'), 'A: "Xem danh sách phụ tùng" gone from the page and the view');
    check(!preg_match('/\.category-teaser[^{]*(?:\ba\b|:hover|cursor)/', $css), 'A: no link, hover or pointer CSS left for the cards');
    // Phase 44.2: the "Khám phá sản phẩm" link next to the cards' heading is gone; the eyebrow and heading stay.
    check(text($x->query('//section[contains(@class,"home-categories")]//h2[@id="explore-title"]')->item(0)) === 'Sẵn sàng cho chặng đường mới'
        && text($x->query('//section[contains(@class,"home-categories")]//p[contains(@class,"eyebrow")]')->item(0)) === 'CHĂM SÓC XE TỪ NHỮNG ĐIỀU NHỎ'
        && $x->query('//section[contains(@class,"home-categories")]//a')->length === 0 && !str_contains($home, 'Khám phá sản phẩm'),
        'A: "Sẵn sàng cho chặng đường mới" keeps eyebrow and heading, no "Khám phá sản phẩm" link (phase 44.2)');

    // ---- B. "Sản phẩm mới": 8 newest products with the catalog card.
    $expected = $db->query('SELECT p.id, p.name, p.price, p.stock, c.name AS category FROM san_pham p JOIN danh_muc c ON c.id=p.category_id ORDER BY p.created_at DESC, p.id DESC LIMIT 8')->fetch_all(MYSQLI_ASSOC);
    $section = $x->query('//section[@id="new-products"]')->item(0);
    $cards = $section ? $x->query('.//div[contains(concat(" ",@class," ")," product-card ")]', $section) : new ArrayIterator([]);
    $ids = []; foreach ($cards as $card) { preg_match('/id=(\d+)/', $x->query('.//a[contains(@class,"product-card-name-link")]', $card)->item(0)?->getAttribute('href') ?? '', $m); $ids[] = (int) ($m[1] ?? 0); }
    check($section && count($ids) === 8 && $ids === array_map('intval', array_column($expected, 'id')) && $ids[0] === 10 && $ids[1] === 9,
        'B: exactly 8 cards, newest first (created_at, then id: 10 before 9): ' . implode(',', $ids));
    $heading = $x->query('//section[@id="new-products"]//h2[@id="new-products-title"]')->item(0);
    $more = $x->query('//section[@id="new-products"]//a[contains(@class,"section-more-link")]')->item(0);
    check(text($heading) === 'Sản phẩm mới' && $section->getAttribute('aria-labelledby') === 'new-products-title' && text($more) === 'Xem tất cả sản phẩm→'
        && $more->getAttribute('href') === '/' . $project . '/scr/pages/products.php' && $x->query('.//span[@aria-hidden="true" and .="→"]', $more)->length === 1, 'B: heading "Sản phẩm mới" and "Xem tất cả sản phẩm →" to products.php');
    check(preg_match('/\.section-more-link\s*\{[^}]*text-decoration:none/', $css) && preg_match('/\.section-more-link:hover[^{]*\{[^}]*text-decoration:none/', $css), 'B: "Xem tất cả sản phẩm →" not underlined, also on hover (phase 32.2 style)');
    $sectionTop = strpos($home, 'id="new-products"');
    check($sectionTop > strpos($home, 'class="home-hero"') && $sectionTop < strpos($home, 'class="benefits-section"') && $sectionTop < strpos($home, 'home-categories'), 'B: section placed right after the hero, before the cards');
    $cardOk = true; $i = 0;
    foreach ($cards as $card) {
        $row = $expected[$i++];
        $price = number_format((float) $row['price'], 0, ',', '.') . "\u{00A0}₫";
        // Phase 42.1: one card style everywhere: photo and name link to the product (no "Xem chi tiết").
        // Phase 42.2: no cart button on the card (added on the product page); sold out still says "Hết hàng".
        $link = $x->query('.//h3[contains(@class,"card-title")]/a[contains(@class,"product-card-name-link")]', $card)->item(0);
        $url = 'pages/product-detail.php?id=' . $row['id'];
        $soldOut = (int) $row['stock'] <= 0;
        $cardOk = $cardOk && text($link) === $row['name'] && $link->getAttribute('href') === $url && $link->getAttribute('aria-label') === 'Xem sản phẩm ' . $row['name']
            && $x->query('.//a[contains(@class,"product-card-image-link") and @href="' . $url . '"]/img', $card)->length === 1
            && text($x->query('.//p[contains(@class,"text-danger")]', $card)->item(0)) === $price
            && text($x->query('.//small[contains(@class,"product-card-category")]', $card)->item(0)) === $row['category']
            && $x->query('.//img[@alt]', $card)->item(0)?->getAttribute('alt') === $row['name']
            && str_starts_with($x->query('.//img', $card)->item(0)?->getAttribute('src') ?? '', 'assets/images/products/')
            && !str_contains(text($card), 'Xem chi tiết')
            && $x->query('.//form[contains(@action,"add_cart")]', $card)->length === 0 && !str_contains(text($card), 'Thêm vào giỏ hàng')
            && $x->query('.//button[not(contains(@class,"favorite-icon-button"))]', $card)->length === 0
            && ($x->query('.//p[contains(@class,"product-card-stock")]//span[.="Hết hàng"]', $card)->length === ($soldOut ? 1 : 0))
            && $x->query('ancestor::div[1][contains(@class,"col-xl-3") and contains(@class,"col-lg-4") and contains(@class,"col-sm-6")]', $card)->length === 1;
    }
    check($cardOk, 'B: each card shows category, name, price "123.456 ₫", photo and name linking to its detail page, "Hết hàng" when sold out; no cart button and no "Xem chi tiết"; 4/3/2 columns');
    [$detailStatus, $detail] = request('pages/product-detail.php?id=' . $ids[0]);
    check($detailStatus === 200 && str_contains($detail, 'Phụ tùng thử số 10'), 'B: the card link opens the right detail page');
    check($x->query('//section[@id="new-products"]//a[contains(@class,"favorite-icon-button") and @href="pages/login.php"]')->length === 8, 'B: guest heart links to pages/login.php (relative to the home page)');
    request('p38-session.php?id=2');
    $cx = dom(request('index.php')[1]);
    $forms = $cx->query('//section[@id="new-products"]//form[@action="actions/toggle_favorite.php" and @method="post"]');
    check($forms->length === 8 && $cx->query('//section[@id="new-products"]//form[@action="actions/toggle_favorite.php"]//input[@name="csrf_token" and string-length(@value)>0]')->length === 8, 'B: customer heart posts to actions/toggle_favorite.php with CSRF (same favorite button)');
    // The catalog keeps the same card (shared partial), still with its own relative links.
    $catalog = request('pages/products.php')[1]; $px = dom($catalog);
    check($px->query('//div[contains(concat(" ",@class," ")," product-card ")]')->length === 10 && $px->query('//div[contains(concat(" ",@class," ")," product-card ")]//a[contains(@class,"product-card-name-link") and starts-with(@href,"product-detail.php?id=")]')->length === 10
        && $px->query('//form[@action="../actions/toggle_favorite.php"]')->length === 10 && $px->query('//form[contains(@action,"add_cart")]')->length === 0
        && $px->query('//div[contains(concat(" ",@class," ")," product-card ")]//p[contains(@class,"product-card-stock")]//span[.="Hết hàng"]')->length === 1,
        'B: catalog uses the same card with links relative to pages/ (product-detail.php, ../actions/)');
    $view = file_get_contents($root . '/scr/frontend/Views/storefront/home/index.php');
    $model = file_get_contents($root . '/scr/backend/Models/StorefrontProduct.php');
    check(str_contains($view, "includes/storefront/product-card.php") && str_contains(file_get_contents($root . '/scr/frontend/Views/storefront/products/index.php'), "includes/storefront/product-card.php")
        && !preg_match('/mysqli_|\bSELECT\b|\$_POST|\$_GET/', $view), 'B: home and catalog include the shared card partial; the home view has no SQL or request input');
    check(preg_match("/function newest\(int \\\$limit\): array\s*\{\s*return \\\$this->rows\('SELECT[^;]*LIMIT \?', 'i'/s", $model) === 1
        && str_contains(file_get_contents($root . '/scr/backend/Controllers/Storefront/HomeController.php'), '->newest(self::NEW_PRODUCTS)'), 'B: one prepared query (LIMIT ?) through the Model, called by HomeController');
    // A database error only replaces the section: the rest of the home page still renders.
    file_put_contents($app . '/backend/config/database.php', str_replace(var_export($testName, true), var_export($testName . '_missing', true), $config));
    [$status, $broken] = request('index.php'); $bx = dom($broken);
    file_put_contents($app . '/backend/config/database.php', $config);
    check($status === 200 && $bx->query('//section[@id="new-products"]//div[contains(concat(" ",@class," ")," product-card ")]')->length === 0
        && str_contains(text($bx->query('//section[@id="new-products"]')->item(0)), 'Không thể tải sản phẩm mới. Vui lòng thử lại sau.')
        && $bx->query('//section[contains(@class,"home-hero")]')->length === 1 && $bx->query('//article[contains(@class,"category-teaser")]')->length === 3
        && $bx->query('//footer')->length === 1 && $bx->query('//nav[@aria-label="Điều hướng chính"]')->length === 1, 'B: database error → HTTP 200, message in the section, hero, cards, navbar and footer still shown');

    // ---- C. Navbar (phase 38.2: text items again, like phase 32.2; layout is checked in the browser).
    // Small icons stay before "Giỏ hàng", "Đơn hàng của tôi" and "Tài khoản" as before phase 38.
    $icons = ['Giỏ hàng' => 'cart3', 'Đơn hàng của tôi' => 'receipt', 'Tài khoản' => 'person'];
    $roles = ['guest' => [0, ['Trang chủ', 'Sản phẩm', 'Giỏ hàng', 'Đăng nhập', 'Đăng ký']], 'customer' => [2, ['Trang chủ', 'Sản phẩm', 'Giỏ hàng', 'Đơn hàng của tôi', 'Tài khoản']],
        'admin' => [1, ['Trang chủ', 'Sản phẩm', 'Giỏ hàng', 'Quản trị', 'Đơn hàng của tôi', 'Tài khoản']]];
    foreach ($roles as $role => [$session, $labels]) {
        request('p38-session.php?id=' . $session);
        $nx = dom(request('index.php')[1]);
        $nav = '//nav[@aria-label="Điều hướng chính"]//div[contains(@class,"navbar-nav")]';
        $found = []; $textOk = true;
        foreach ($nx->query($nav . '/*[contains(@class,"nav-link")] | ' . $nav . '/div/*[contains(@class,"nav-link")]') as $item) {
            $label = preg_replace('/ \d+$/', '', text($item)); $found[] = $label;
            $iconOk = isset($icons[$label]) ? $nx->query('./i[@class="bi bi-' . $icons[$label] . '" and @aria-hidden="true"]', $item)->length === 1 : $nx->query('.//i', $item)->length === 0;
            $textOk = $textOk && $iconOk && !$item->hasAttribute('aria-label') && !$item->hasAttribute('title') && !preg_match('/\bnav-(?:icon|text)\b/', $item->getAttribute('class'));
        }
        check($found === $labels && $textOk, "C: $role navbar text items in order: " . implode(' · ', $found) . ' (small icon only before Giỏ hàng / Đơn hàng của tôi / Tài khoản)');
        check($nx->query('//nav//*[contains(@class,"nav-icon") or contains(@class,"nav-text") or contains(@class,"nav-greeting") or contains(@class,"navbar-icons")]')->length === 0
            && $nx->query('//nav//form[@method="post"][not(ancestor::ul[@id="customer-account-menu"])]')->length === 0, "C: $role: no icon-only markup, no loose greeting or logout on the bar");
        $menu = $nx->query('//ul[@id="customer-account-menu"]')->item(0);
        if ($role === 'guest') { check($menu === null && $nx->query('//nav//a[contains(@href,"admin/index.php")]')->length === 0, 'C: guest: "Đăng nhập" and "Đăng ký" text links, no account menu, no "Quản trị"'); continue; }
        $entries = []; foreach ($nx->query('./li', $menu) as $li) $entries[] = $nx->query('.//hr', $li)->length ? '—' : text($li);
        $name = $role === 'admin' ? 'Quản trị viên' : CUSTOMER_NAME;
        check(text($nx->query('//button[@id="customer-account-toggle" and contains(@class,"dropdown-toggle")]')->item(0)) === 'Tài khoản'
            && $entries === array_merge(['Xin chào, ' . $name], $role === 'customer' ? ['Hồ sơ', 'Sổ địa chỉ', 'Yêu thích'] : [], ['—', 'Đăng xuất'])
            && $nx->query('.//form[@method="post" and contains(@action,"/actions/logout.php")]//input[@name="auth_csrf_token" and string-length(@value)>0]', $menu)->length === 1,
            "C: $role \"Tài khoản ▾\" menu: " . implode(' | ', $entries));
        check($nx->query('//nav//a[contains(@href,"admin/index.php") and normalize-space(.)="Quản trị"]')->length === ($role === 'admin' ? 1 : 0), "C: \"Quản trị\" only for an Admin account ($role)");
    }
    $raw = request('p38-session.php?id=2') ? request('index.php')[1] : '';
    check(str_contains($raw, 'Xin chào, <strong>Nguyễn Thị Minh Khai &lt;b&gt;Bình&lt;/b&gt; Phường Võ Thị Sáu</strong>'), 'C: the full name is escaped in the account menu');
    check(text(dom($raw)->query('//nav//a[contains(@href,"/pages/cart.php")]/span[contains(@class,"badge") and @aria-label="Số lượng trong giỏ"]')->item(0)) === '3', 'C: cart badge "3" after "Giỏ hàng" (as before)');
    $navbar = file_get_contents($root . '/scr/frontend/includes/storefront/navbar.php');
    check(str_contains($navbar, "'account' => ['profile.php', 'addresses.php', 'favorites.php']") && !str_contains($navbar, "'favorites' =>"), 'C: profile, address book and favorites pages mark "Tài khoản"');
    check(str_contains($navbar, 'data-nav-home') && str_contains($navbar, 'assets/js/navbar-home.js') && preg_match("/behavior: reduced \? 'auto' : 'smooth'/", file_get_contents($root . '/scr/assets/js/navbar-home.js')),
        'C: "Trang chủ" script kept (part B: smooth scroll on the home page, none with reduced motion)');
    check(!preg_match('/nav-icon|nav-text|nav-badge|navbar-icons|nav-greeting|1399\.98px|min-width:1400px/', $css) && preg_match('/\.navbar \.nav-link \{[^}]*white-space:nowrap/', $css),
        'C: icon-only CSS removed; text items never wrap (white-space:nowrap)');

    // ---- D. Admin buttons: shared classes from one Admin stylesheet.
    $adminViews = []; $oldClasses = []; $unknown = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/scr/frontend/Views/admin', FilesystemIterator::SKIP_DOTS)) as $file) {
        $source = file_get_contents($file->getPathname()); $adminViews[] = $file->getFilename();
        if (preg_match('/(?<![\w-])btn-(?:primary|dark|secondary|outline-[a-z]+|light|info|warning|success|danger)\b/', $source)) $oldClasses[] = $file->getFilename();
        preg_match_all('/class="(btn\b[^"]*)"/', $source, $m);
        foreach ($m[1] as $class) if (!preg_match('/\badmin-btn-(?:primary|secondary|danger)\b/', $class)) $unknown[] = $file->getFilename() . ': ' . $class;
    }
    check(!$oldClasses && !$unknown, 'D: every Admin view button uses .admin-btn-primary / -secondary / -danger (no btn-dark, btn-outline-…): ' . implode(', ', array_merge($oldClasses, $unknown)));
    $adminCss = file_get_contents($root . '/scr/assets/css/admin-buttons.css');
    $header = file_get_contents($root . '/scr/frontend/includes/admin/header.php');
    check(str_contains($header, 'assets/css/admin-buttons.css?v=') && !str_contains($header, 'Xem trang bán hàng') && !preg_match('~<a class="btn[^"]*" href="<\?= \$baseUrl \?>/"~', $header)
        && preg_match('~<a href="<\?= \$baseUrl \?>/"\s+class="nav-link">\s*<p>Trang bán hàng</p>~', $header)
        && preg_match('/\[data-bs-theme="dark"\]\s*\{[^}]*--admin-btn-secondary-border:\s*#adb5bd/', $adminCss) && preg_match('/min-height:\s*40px/', $adminCss) && preg_match('/btn-sm[^{]*\{[^}]*min-height:\s*36px/s', $adminCss),
        'D: one Admin stylesheet (light/dark colours, 40px form / 36px table buttons), loaded by the Admin header; no "Xem trang bán hàng" button in the top bar (phase 44.4), the sidebar keeps "Trang bán hàng"');
    $orders = file_get_contents($root . '/scr/frontend/Views/admin/orders/index.php');
    check(str_contains($orders, '<button class="btn admin-btn-primary" type="submit">Lưu</button>') && str_contains($orders, '<button class="btn admin-btn-primary" type="submit">Lọc</button>')
        && str_contains($orders, 'class="btn admin-btn-secondary" href="orders.php">Xóa bộ lọc</a>') && str_contains($orders, 'class="btn btn-sm admin-btn-secondary mt-1"')
        && str_contains($orders, '<span class="text-muted">Đã kết thúc</span>') && str_contains($orders, "confirm('Xác nhận thay đổi trạng thái đơn hàng?')"), 'D: orders page: "Lưu" and "Lọc" primary, "Xem chi tiết" and "Xóa bộ lọc" secondary, "Đã kết thúc" stays text, confirmation kept');
    // Phase 59: the vehicles page has no "Xóa" (danger) button any more; "Ẩn"/"Hiện" are secondary buttons.
    check(!str_contains(file_get_contents($root . '/scr/frontend/Views/admin/vehicles/index.php'), "confirm('Xóa bản ghi này?") && !str_contains(file_get_contents($root . '/scr/frontend/Views/admin/vehicles/index.php'), 'admin-btn-danger')
        && str_contains(file_get_contents($root . '/scr/frontend/Views/admin/vehicles/index.php'), '<button class="btn btn-sm admin-btn-secondary" name="operation" value="<?= $hidden?\'show\':\'hide\' ?>">'),
        'D: vehicles page: no "Xóa" danger button (phase 59), "Ẩn"/"Hiện" secondary');
    foreach (['admin/index.php', 'admin/orders.php', 'admin/order-detail.php?id=1', 'admin/products.php', 'admin/product-form.php', 'admin/categories.php', 'admin/category-form.php',
        'admin/customers.php', 'admin/customer-detail.php?id=2', 'admin/messages.php?id=1', 'admin/vehicles.php', 'admin/vehicles.php?type=models'] as $path) {
        request('p38-session.php?id=1');
        [$status, $page] = request($path); $ax = dom($page);
        $buttons = $ax->query('//main//*[contains(concat(" ",@class," ")," btn ")]'); $bad = [];
        foreach ($buttons as $button) if (!preg_match('/\badmin-btn-(?:primary|secondary|danger)\b/', $button->getAttribute('class')) && !str_contains($button->getAttribute('class'), 'btn-close')) $bad[] = text($button);
        check($status === 200 && $buttons->length > 0 && !$bad && str_contains($page, 'admin-buttons.css'), "D: $path: " . $buttons->length . ' buttons, all with the shared classes' . ($bad ? ' — not: ' . implode(', ', $bad) : ''));
    }

    // ---- B. Empty catalog → "Chưa có sản phẩm." (last: the test database loses its products).
    $db->query('DELETE FROM chi_tiet_don_hang'); $db->query('DELETE FROM san_pham');
    request('p38-session.php?id=0');
    $ex = dom(request('index.php')[1]);
    check($ex->query('//section[@id="new-products"]//div[contains(concat(" ",@class," ")," product-card ")]')->length === 0 && text($ex->query('//section[@id="new-products"]//div[contains(@class,"empty-state")]')->item(0)) === 'Chưa có sản phẩm.',
        'B: no product → the section shows "Chưa có sản phẩm."');
    // Products again for the browser checks.
    for ($i = 1; $i <= 10; $i++) $db->query("INSERT INTO san_pham (id,category_id,name,price,image,brand,stock,description,created_at) VALUES ($i,1,'Phụ tùng thử số $i'," . (100000 + $i * 12500) . ",'','Hãng $i',5,'Mô tả','2026-11-" . sprintf('%02d', min($i, 9)) . " 08:00:00')");
    $setPhotos();
    $db->query("INSERT INTO xe_tuong_thich (product_id,vehicle_model_id) VALUES (1,1),(2,2)");
    $db->query("INSERT INTO chi_tiet_don_hang (order_id,product_id,quantity,price) VALUES (1,1,2,150000),(2,1,2,150000)");
    if (in_array('--browser', $argv, true)) {
        putenv('MOTOPARTS_UI_BASE_URL=http://127.0.0.1:' . $port . '/' . $project . '/scr/');
        putenv('MOTOPARTS_P38_NAME=' . CUSTOMER_NAME);
        passthru('node ' . escapeshellarg($root . '/tests/home-navbar-admin-browser.mjs'), $exit);
        check($exit === 0, 'Browser checks (home scroll, icon navbar, Admin button contrast)');
    }
    echo "Completed $checks home, navbar and Admin button checks. Live database untouched.\n";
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
