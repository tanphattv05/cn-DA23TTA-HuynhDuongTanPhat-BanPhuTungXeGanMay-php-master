<?php
// CLI only (phase 61): display codes for customers (KH), products (SP), categories (DM), vehicle brands (HX) and
// models (DX), same style as the order code DH000082. Display only: database, IDs and URLs unchanged.
// No database, no server. Run: D:/xampp/php/php.exe tests/record-code.php --isolated
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$root = dirname(__DIR__);
define('MOTOPARTS_MVC_ENTRY', true);
require $root . '/scr/backend/Core/RecordCode.php';
use MotoParts\App\Core\RecordCode;
$checks = 0;
function check(bool $condition, string $label): void {
    global $checks;
    if (!$condition) { fwrite(STDERR, "FAIL: $label\n"); exit(1); }
    $checks++;
    echo "PASS: $label\n";
}

// format(): prefix + 6 digits; longer IDs keep all digits.
check(RecordCode::customer(3) === 'KH000003', 'customer(3) = KH000003');
check(RecordCode::product(12) === 'SP000012', 'product(12) = SP000012');
check(RecordCode::category(1) === 'DM000001', 'category(1) = DM000001');
check(RecordCode::brand(4) === 'HX000004', 'brand(4) = HX000004');
check(RecordCode::model(27) === 'DX000027', 'model(27) = DX000027');
check(RecordCode::product(999999) === 'SP999999' && RecordCode::customer(1234567) === 'KH1234567', 'IDs of 6+ digits are not cut');
try { RecordCode::format('XX', 1); $bad = false; } catch (InvalidArgumentException $e) { $bad = true; }
check($bad, 'Unknown prefix rejected');

// parse(): only the requested prefix; case and spaces ignored.
foreach (['KH000003' => 3, 'kh3' => 3, 'KH 3' => 3, ' Kh000003 ' => 3, 'KH2147483647' => 2147483647] as $typed => $id) {
    check(RecordCode::parse(RecordCode::CUSTOMER, $typed) === $id, "parse(KH, \"$typed\") = $id");
}
foreach (['', 'KH', 'KHabc', '3', '3x', 'KH3x', 'KH-3', 'SP000003', 'DH000003', '#3', 'KH000000', 'KH2147483648'] as $typed) {
    check(RecordCode::parse(RecordCode::CUSTOMER, $typed) === null, "parse(KH, \"$typed\") = null");
}
check(RecordCode::parse('XX', 'XX1') === null, 'parse with an unknown prefix = null');
foreach ([[RecordCode::PRODUCT, 'product'], [RecordCode::CATEGORY, 'category'], [RecordCode::BRAND, 'brand'], [RecordCode::MODEL, 'model'], [RecordCode::CUSTOMER, 'customer']] as [$prefix, $method]) {
    check(RecordCode::parse($prefix, RecordCode::$method(82)) === 82, "parse($prefix, $method(82)) = 82");
}

// Source: each screen that shows a record number uses RecordCode, escaped.
$uses = [
    'frontend/Views/admin/customers/index.php' => "RecordCode::customer((int) \$customer['id'])",
    'frontend/Views/admin/customers/detail.php' => "Thông tin khách hàng <?= htmlspecialchars(\\MotoParts\\App\\Core\\RecordCode::customer((int) \$customer['id'])",
    'frontend/Views/admin/orders/detail.php' => "Khách hàng <?= htmlspecialchars(\\MotoParts\\App\\Core\\RecordCode::customer((int) \$order['customer_id'])",
    'frontend/Views/admin/categories/index.php' => "RecordCode::category((int) \$category['id'])",
    'frontend/Views/admin/vehicles/index.php' => "\$kind==='brands' ? \\MotoParts\\App\\Core\\RecordCode::brand((int)\$row['id']) : \\MotoParts\\App\\Core\\RecordCode::model((int)\$row['id'])",
    'frontend/Views/admin/dashboard/index.php' => "'Sản phẩm ' . \\MotoParts\\App\\Core\\RecordCode::product(",
    'backend/Controllers/Admin/DashboardController.php' => "'Sản phẩm ' . \\MotoParts\\App\\Core\\RecordCode::product(",
    'backend/Models/Customer.php' => 'RecordCode::parse(RecordCode::CUSTOMER, $keyword)',
    'frontend/Views/admin/products/index.php' => "RecordCode::product((int) \$product['id'])",
    'backend/Models/Product.php' => 'RecordCode::parse(RecordCode::PRODUCT, $keyword)',
];
foreach ($uses as $file => $needle) {
    check(str_contains((string) file_get_contents($root . '/scr/' . $file), $needle), "$file uses RecordCode");
}
check(str_contains((string) file_get_contents($root . '/scr/frontend/Views/admin/orders/detail.php'), "'Sản phẩm không còn trong hệ thống (' . \\MotoParts\\App\\Core\\RecordCode::product("),
    'Missing product in an order: "Sản phẩm không còn trong hệ thống (SP000xxx)"');

// Scan scr/: no record number shown as "#<id>" or as a bare number in a table cell any more.
$left = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/scr', FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $item) {
    $path = str_replace('\\', '/', $item->getPathname());
    if (!preg_match('/\.(php|js)\z/', $path) || str_contains($path, '/vendor/')) continue;
    foreach (file($path) as $n => $line) {
        $line = str_replace('data-bs-target="#<?= $cancelModal ?>"', '', $line); // an HTML id, not a code
        if (preg_match('/#<\?=|\(#\' ?\.|[a-zà-ỹ] #\' ?\.|<td><\?= ?\(int\) ?\$[a-z]+\[\'(id|customer_id|product_id)\'\] ?\?><\/td>/iu', $line)) {
            $left[] = substr($path, strlen($root) + 1) . ':' . ($n + 1);
        }
    }
}
check($left === [], 'No "#<id>" or bare ID cell left in scr/' . ($left ? ': ' . implode(', ', $left) : ''));

echo "Completed $checks record code checks. No database touched.\n";
