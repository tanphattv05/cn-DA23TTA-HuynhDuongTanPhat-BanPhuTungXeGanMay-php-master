<?php
// CLI only (phase 60): the order code shown to customers and Admin, "DH" + ID padded to 6 digits.
// Display only: database, IDs and URLs unchanged. No database, no server.
// Run: D:/xampp/php/php.exe tests/order-code.php --isolated
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$root = dirname(__DIR__);
define('MOTOPARTS_MVC_ENTRY', true);
require $root . '/scr/backend/Core/OrderCode.php';
use MotoParts\App\Core\OrderCode;
$checks = 0;
function check(bool $condition, string $label): void {
    global $checks;
    if (!$condition) { fwrite(STDERR, "FAIL: $label\n"); exit(1); }
    $checks++;
    echo "PASS: $label\n";
}

// format(): DH + 6 digits; longer IDs keep all digits.
foreach ([1 => 'DH000001', 82 => 'DH000082', 999999 => 'DH999999', 1234567 => 'DH1234567'] as $id => $expected) {
    check(OrderCode::format($id) === $expected, "format($id) = $expected");
}

// parse(): typed codes → ID; the old "#82" still works.
$valid = ['DH000082' => 82, 'dh82' => 82, 'DH 82' => 82, 'Dh000082' => 82, '#82' => 82, ' DH000082 ' => 82,
    'DH1234567' => 1234567, 'DH2147483647' => 2147483647];
foreach ($valid as $typed => $id) {
    check(OrderCode::parse($typed) === $id, "parse(\"$typed\") = $id");
}
foreach (['', 'DH', 'DHabc', '82x', '82', 'DH82x', 'DH-82', 'HD82', '#', 'DH000000', 'DH2147483648', 'DH99999999999999999999', 'DH８２'] as $typed) {
    check(OrderCode::parse($typed) === null, "parse(\"$typed\") = null");
}
foreach ([1, 82, 999999, 1234567] as $id) {
    check(OrderCode::parse(OrderCode::format($id)) === $id, "parse(format($id)) = $id");
}

// Source: every order number shown in scr/ uses OrderCode (no "#<id>" left for orders).
$files = [
    'frontend/Views/storefront/orders/index.php', 'frontend/Views/storefront/orders/detail.php',
    'frontend/Views/storefront/checkout/success.php', 'frontend/includes/storefront/order-cancel.php',
    'frontend/Views/admin/orders/index.php', 'frontend/Views/admin/orders/detail.php',
    'frontend/Views/admin/dashboard/index.php', 'frontend/Views/admin/customers/detail.php',
    'backend/Controllers/Admin/OrderController.php', 'backend/Controllers/Storefront/OrderController.php',
    'backend/Services/OrderCancelService.php', 'backend/Models/Order.php',
];
foreach ($files as $file) {
    $source = (string) file_get_contents($root . '/scr/' . $file);
    check(str_contains($source, 'OrderCode::'), "$file uses OrderCode");
}
$left = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/scr', FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $item) {
    $path = str_replace('\\', '/', $item->getPathname());
    if (!preg_match('/\.(php|js)\z/', $path) || str_contains($path, '/vendor/')) continue;
    foreach (file($path) as $n => $line) {
        // "#<?= …order…" or "'#' . $order…/$orderId/$id" next to "đơn"; customer and product numbers are not orders.
        if (preg_match('/#<\?=[^>]*\$(order\[\'id\'\]|orderId\b|cancelId\b)|đơn[^\'"]*#\'? ?\.|\'#\' ?\. ?\$order(Id\b|\[\'id\'\])/iu', $line)) {
            $left[] = substr($path, strlen($root) + 1) . ':' . ($n + 1);
        }
    }
}
check($left === [], 'No order number shown as "#<id>" in scr/' . ($left ? ': ' . implode(', ', $left) : ''));
$cancel = (string) file_get_contents($root . '/scr/frontend/includes/storefront/order-cancel.php');
check(str_contains($cancel, 'data-bs-target="#<?= $cancelModal ?>"'), 'Modal target "#huy-don-…" (an HTML id, not an order code) unchanged');
$customer = (string) file_get_contents($root . '/scr/frontend/Views/admin/customers/detail.php');
check(str_contains($customer, 'Thông tin khách hàng <?= htmlspecialchars(\\MotoParts\\App\\Core\\RecordCode::customer('), 'Customer heading uses the customer code KH000xxx (RecordCode), not the order code');

echo "Completed $checks order code checks. No database touched.\n";
