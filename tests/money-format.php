<?php
// CLI only (phase 35): the shared money format. No database, no server.
// Run: D:/xampp/php/php.exe tests/money-format.php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$root = dirname(__DIR__);
chdir($root); // tests/catalog-price-range.cjs reads scr/ relative to the project root
define('MOTOPARTS_MVC_ENTRY', true);
require $root . '/scr/backend/Core/Money.php';
use MotoParts\App\Core\Money;
$checks = 0;
function check(bool $condition, string $label): void {
    global $checks;
    if (!$condition) throw new RuntimeException('FAIL: ' . $label);
    $checks++;
    echo "PASS: $label\n";
}
$nbsp = "\u{00A0}"; $dong = "\u{20AB}";
// 1. PHP: one format everywhere — dot thousands, no decimals, no-break space, "₫".
$cases = [[0, '0'], [1000, '1.000'], [350000, '350.000'], [1234567, '1.234.567'], ['350000.00', '350.000'], [999.6, '1.000'],
    [-50000, '-50.000'], ['-50000.00', '-50.000'], [-0.4, '0'], ['0.00', '0'], ['12.50', '13'], [2.5, '3'], [-2.5, '-3'], ['9999999999.99', '10.000.000.000']];
foreach ($cases as [$amount, $digits]) {
    $text = Money::format($amount);
    check($text === $digits . $nbsp . $dong, 'Money::format(' . var_export($amount, true) . ') = "' . $digits . ' ₫" (U+00A0, U+20AB)');
}
$thrown = false;
try { Money::format('abc'); } catch (InvalidArgumentException $e) { $thrown = true; }
check($thrown, 'Money::format rejects a non-numeric amount');
// Phase 35.1: Money::parse reads an Admin price typed the Vietnamese way; whole đồng only.
foreach (['320.000'=>320000,'320,000'=>320000,'320 000'=>320000,'320 000'=>320000,'320000'=>320000,'320.000 ₫'=>320000,'320000đ'=>320000,'320.000 VNĐ'=>320000,'320000 vnd'=>320000,
    '320000.00'=>320000,'320000,00'=>320000,'1.250.000'=>1250000,'1,250,000'=>1250000,'1.250.000,00'=>1250000,'0'=>0,'0.00'=>0,'9.999.999.999'=>9999999999] as $typed=>$expected) {
    check(Money::parse((string) $typed) === $expected, 'Money::parse(' . json_encode((string) $typed, JSON_UNESCAPED_UNICODE) . ') = ' . $expected);
}
foreach (['320000.5','320000,50','32.00.000','3.20','12.34','1.250.000.00','1.25.000','-1','+1','abc','320k','','  ','99999999999','10.000.000.000'] as $typed) {
    check(Money::parse($typed) === null, 'Money::parse(' . json_encode($typed, JSON_UNESCAPED_UNICODE) . ') refused');
}
check(Money::input('320000.00') === '320.000' && Money::input('0.00') === '0' && Money::input('12.34') === '12.34' && Money::parse(Money::input('1250000.00')) === 1250000, 'Money::input shows "320.000" (read back by parse); a legacy decimal price stays as stored');
// 2. JavaScript (assets/js/money.js) gives exactly the same text for the same values.
$values = array_column($cases, 0);
// The runner and the values go through temporary files (no shell quoting of JSON).
$runner = tempnam(sys_get_temp_dir(), 'money') . '.cjs';
$input = tempnam(sys_get_temp_dir(), 'money');
file_put_contents($runner, 'const vm=require("vm"),fs=require("fs");const c=vm.createContext({Intl});vm.runInContext(fs.readFileSync(process.argv[2],"utf8"),c);'
    . 'process.stdout.write(JSON.stringify(JSON.parse(fs.readFileSync(process.argv[3],"utf8")).map(v=>c.MotoPartsMoney.format(v))));');
file_put_contents($input, json_encode($values));
try {
    $output = shell_exec('node ' . escapeshellarg($runner) . ' ' . escapeshellarg($root . '/scr/assets/js/money.js') . ' ' . escapeshellarg($input));
} finally { @unlink($runner); @unlink($input); @unlink(substr($runner, 0, -4)); }
$js = json_decode((string) $output, true);
check(is_array($js) && count($js) === count($cases), 'money.js runs in Node for ' . count($cases) . ' values');
foreach ($cases as $i => [$amount, $digits]) {
    check(($js[$i] ?? null) === Money::format($amount), 'money.js format(' . json_encode($amount) . ') === Money::format: "' . $digits . ' ₫"');
}
// Phase 48: money.js short() (chart axes) and integer() (counts) — same runner, other functions.
$shortCases = [[0, '0~₫'], [999, '999~₫'], [1000, '1~nghìn~₫'], [350000, '350~nghìn~₫'], [1250000, '1,3~tr~₫'], [1200000, '1,2~tr~₫'],
    [6000000, '6~tr~₫'], [-1200000, '-1,2~tr~₫'], [2500000000, '2,5~tỷ~₫'], [999999, '1~tr~₫'], [999950, '1~tr~₫'], [999940, '999,9~nghìn~₫'], ['3801000.00', '3,8~tr~₫']];
$intCases = [[0, '0'], [7, '7'], [1000, '1.000'], [1234567, '1.234.567'], [-0.2, '0']];
$runner = tempnam(sys_get_temp_dir(), 'money') . '.cjs';
$input = tempnam(sys_get_temp_dir(), 'money');
file_put_contents($runner, 'const vm=require("vm"),fs=require("fs");const c=vm.createContext({Intl});vm.runInContext(fs.readFileSync(process.argv[2],"utf8"),c);'
    . 'const v=JSON.parse(fs.readFileSync(process.argv[3],"utf8"));process.stdout.write(JSON.stringify({short:v.short.map(x=>c.MotoPartsMoney.short(x)),integer:v.integer.map(x=>c.MotoPartsMoney.integer(x)),keys:Object.keys(c.MotoPartsMoney)}));');
file_put_contents($input, json_encode(['short' => array_column($shortCases, 0), 'integer' => array_column($intCases, 0)]));
try {
    $output = shell_exec('node ' . escapeshellarg($runner) . ' ' . escapeshellarg($root . '/scr/assets/js/money.js') . ' ' . escapeshellarg($input));
} finally { @unlink($runner); @unlink($input); @unlink(substr($runner, 0, -4)); }
$more = json_decode((string) $output, true);
check(is_array($more) && $more['keys'] === ['format', 'short', 'integer'], 'money.js exposes format, short, integer');
foreach ($shortCases as $i => [$amount, $expected]) {
    $expected = str_replace('~', "\u{a0}", $expected);
    check(($more['short'][$i] ?? null) === $expected, 'money.js short(' . json_encode($amount) . ') = "' . $expected . '" (no-break spaces)');
}
foreach ($intCases as $i => [$count, $expected]) check(($more['integer'][$i] ?? null) === $expected, 'money.js integer(' . json_encode($count) . ') = "' . $expected . '"');
// The price slider (assets/js/catalog-price-range.js) labels its values through money.js.
$slider = (string) shell_exec('node ' . escapeshellarg($root . '/tests/catalog-price-range.cjs') . ' 2>&1');
check(str_contains($slider, '14/14 slider checks PASS'), 'Price slider unit test (tests/catalog-price-range.cjs, label "200.000 ₫" from money.js): ' . trim($slider));
// 3. Scan: money is formatted only by Money::format (PHP) and money.js (JS); no other currency spellings.
$files = [];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/scr', FilesystemIterator::SKIP_DOTS)) as $file) {
    $path = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
    if (preg_match('~/(vendor|adminlte)/~', $path) || !preg_match('/\.(php|js)$/', $path)) continue;
    $files[$path] = file_get_contents($file->getPathname());
}
$numberFormat = [];
foreach ($files as $path => $source) if (preg_match_all('/number_format\s*\(/', $source) && !in_array($path, ['scr/backend/Core/Money.php', 'scr/frontend/Views/storefront/products/reviews.php'], true)) $numberFormat[] = $path;
check($numberFormat === [] && substr_count($files['scr/frontend/Views/storefront/products/reviews.php'], 'number_format(') === 1
    && str_contains($files['scr/frontend/Views/storefront/products/reviews.php'], "number_format((float)\$reviewState['average'],1"), 'PHP: number_format only in Money::format (and the review average, not money): ' . implode(', ', $numberFormat));
$jsFormat = [];
// form-validation-vi.js (phase 37) formats plain numbers in form messages ("1.000"), never prices: it may use
// Intl.NumberFormat but must not contain the ₫ symbol.
foreach ($files as $path => $source) if (str_ends_with($path, '.js') && $path !== 'scr/assets/js/money.js'
    && ($path === 'scr/assets/js/form-validation-vi.js' ? str_contains($source, '₫') : preg_match('/toLocaleString|Intl\.NumberFormat|[\'"]\s*₫|₫\s*[\'"]/u', $source))) $jsFormat[] = $path;
check($jsFormat === [], 'JS: prices formatted only by money.js: ' . implode(', ', $jsFormat));
$spellings = [];
// Money.php itself names "VNĐ"/"VND"/"đ" because Money::parse strips them from typed prices.
foreach ($files as $path => $source) if ($path !== 'scr/backend/Core/Money.php' && preg_match('/VNĐ|VND|\?>\s*đ\b|\d\s*đ\b|,00\s*₫|order_money/u', $source)) $spellings[] = $path;
check($spellings === [], 'No "VNĐ", "VND", "đ" after an amount, ",00 ₫" or the old order_money() in scr: ' . implode(', ', $spellings));
$views = 0;
foreach ($files as $path => $source) if (str_starts_with($path, 'scr/frontend/Views/') && str_contains($source, 'Money::format(')) $views++;
// Phase 38: the catalog card moved to the shared partial includes/storefront/product-card.php (also used by the home page).
// Phase 41: the favorites page shows its prices through the same partial, so 11 views call Money::format themselves.
// Phase 42.1: the partial has one card style, so one Money::format call.
check($views === 11 && substr_count($files['scr/frontend/includes/storefront/product-card.php'] ?? '', 'Money::format(') === 1
    && str_contains($files['scr/frontend/Views/storefront/favorites/index.php'], 'includes/storefront/product-card.php')
    && !str_contains($files['scr/frontend/Views/storefront/products/index.php'], 'number_format'),
    "Money::format used by the 11 views that show prices ($views) and the shared product card (one card style: catalog, home, favorites)");
echo "Completed $checks money format checks. No database touched.\n";
