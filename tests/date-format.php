<?php
// CLI only (phase 36): the shared date format. No database, no server.
// Run: D:/xampp/php/php.exe tests/date-format.php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$root = dirname(__DIR__);
chdir($root);
define('MOTOPARTS_MVC_ENTRY', true);
require $root . '/scr/backend/bootstrap.php';
use MotoParts\App\Core\DateFormat;
$checks = 0;
function check(bool $condition, string $label): void {
    global $checks;
    if (!$condition) throw new RuntimeException('FAIL: ' . $label);
    $checks++;
    echo "PASS: $label\n";
}
// 1. Time zone of the display (bootstrap.php) — php.ini of XAMPP says Europe/Berlin.
check(date_default_timezone_get() === 'Asia/Ho_Chi_Minh' && DateFormat::TIMEZONE === 'Asia/Ho_Chi_Minh', 'bootstrap.php sets Asia/Ho_Chi_Minh');
check(DateFormat::today() === (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d') && DateFormat::today(true) === substr(DateFormat::today(), 0, 8) . '01', '"Today" and the first day of the month in Vietnam time');
// 2. Display: dd/mm/yyyy, dd/mm/yyyy HH:mm (24 h), mm/yyyy, yyyy.
foreach ([
    ['date', '2026-11-21 22:05:18', '21/11/2026'], ['date', '2026-01-02', '02/01/2026'], ['dateTime', '2026-11-21 22:05:18', '21/11/2026 22:05'],
    ['dateTime', '2026-01-02 03:04:05', '02/01/2026 03:04'], ['dateTime', '2026-12-31 00:00:00', '31/12/2026 00:00'], ['dateTime', '2026-11-21 13:07', '21/11/2026 13:07'],
    ['month', '2026-11', '11/2026'], ['month', '2026-11-21 08:00:00', '11/2026'], ['year', '2026', '2026'], ['year', '2026-11-21', '2026'],
    ['dateTime', '', '—'], ['dateTime', null, '—'], ['date', 'abc', '—'], ['date', '2026-02-31', '—'], ['month', '2026-13', '—'],
] as [$method, $value, $expected]) {
    check(DateFormat::$method($value) === $expected, "DateFormat::$method(" . var_export($value, true) . ") = $expected");
}
check(DateFormat::dateTime(new DateTimeImmutable('2026-11-21 22:05:00', new DateTimeZone('Asia/Ho_Chi_Minh'))) === '21/11/2026 22:05' && DateFormat::year() === (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y'), 'DateTime objects and the current year');
foreach ([['day', '2026-11-21', '21/11/2026'], ['month', '2026-11', '11/2026'], ['year', '2026', '2026']] as [$period, $value, $expected]) {
    check(DateFormat::period($period, $value) === $expected, "Revenue label ($period) $value → $expected");
}
// 3. Date boxes: dd/mm/yyyy (one or two digits) and yyyy-mm-dd from old links → Y-m-d; anything else → null.
foreach (['21/11/2026' => '2026-11-21', '1/2/2026' => '2026-02-01', '01/02/2026' => '2026-02-01', '2026-11-21' => '2026-11-21', ' 21/11/2026 ' => '2026-11-21', '29/02/2024' => '2024-02-29', '31/12/2026' => '2026-12-31'] as $typed => $expected) {
    check(DateFormat::parseInput($typed) === $expected, 'parseInput(' . json_encode($typed) . ') = ' . $expected);
}
foreach (['31/02/2026', '29/02/2025', '21-11-2026', '2026/11/21', '11/21/2026', '32/01/2026', '00/01/2026', '21/11/26', '2026-1-5', 'abc', '', '21/11/2026 OR 1=1', '21112026'] as $typed) {
    check(DateFormat::parseInput($typed) === null, 'parseInput(' . json_encode($typed) . ') refused');
}
check(DateFormat::input('2026-11-21') === '21/11/2026' && DateFormat::input('1/2/2026') === '01/02/2026' && DateFormat::input('bad') === 'bad', 'input(): Y-m-d → dd/mm/yyyy for the box and the links');
// 4. assets/js/date-input.js gives the same text (picker value ↔ box) and inserts the slashes.
$runner = tempnam(sys_get_temp_dir(), 'date') . '.cjs';
file_put_contents($runner, 'const vm=require("vm"),fs=require("fs");const c=vm.createContext({});vm.runInContext(fs.readFileSync(process.argv[2],"utf8"),c);const d=c.MotoPartsDate;'
    . 'process.stdout.write(JSON.stringify({fromIso:["2026-11-21","2024-02-29","bad"].map(d.fromIso),toIso:["21/11/2026","1/2/2026","31/02/2026","2026-11-21",""].map(d.toIso),'
    . 'mask:["2","21","211","2111","21112","21112026","211120261","21/11/2026","2a1b"].map(d.mask)}));');
try { $js = json_decode((string) shell_exec('node ' . escapeshellarg($runner) . ' ' . escapeshellarg($root . '/scr/assets/js/date-input.js')), true); }
finally { @unlink($runner); @unlink(substr($runner, 0, -4)); }
check(is_array($js), 'date-input.js runs in Node');
check(($js['fromIso'] ?? null) === [DateFormat::input('2026-11-21'), DateFormat::input('2024-02-29'), ''], 'JS fromIso = DateFormat::input: ' . json_encode($js['fromIso'] ?? null));
check(($js['toIso'] ?? null) === ['2026-11-21', '2026-02-01', '', '', ''] && DateFormat::parseInput('21/11/2026') === '2026-11-21' && DateFormat::parseInput('1/2/2026') === '2026-02-01', 'JS toIso = DateFormat::parseInput for dd/mm/yyyy (31/02 refused)');
check(($js['mask'] ?? null) === ['2', '21', '21/1', '21/11', '21/11/2', '21/11/2026', '21/11/2026', '21/11/2026', '21'], 'JS mask: "21112026" → "21/11/2026" as it is typed: ' . json_encode($js['mask'] ?? null));
// 5. Scan: dates are formatted only by DateFormat; no visible <input type="date"> left.
$files = [];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/scr', FilesystemIterator::SKIP_DOTS)) as $file) {
    $path = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
    if (preg_match('~/(vendor|adminlte)/~', $path) || !preg_match('/\.(php|js)$/', $path)) continue;
    $files[$path] = file_get_contents($file->getPathname());
}
$dateCalls = [];
foreach ($files as $path => $source) if ($path !== 'scr/backend/Core/DateFormat.php' && preg_match('/(?<![\w>:])(date|strtotime|date_create|strftime)\s*\(|new\s+\\\\?DateTime/', $source)) $dateCalls[] = $path;
check($dateCalls === [], 'PHP: date()/strtotime()/DateTime only in DateFormat: ' . implode(', ', $dateCalls));
$jsDates = [];
foreach ($files as $path => $source) if (str_ends_with($path, '.js') && preg_match('/toLocale(Date|Time)?String|Intl\.DateTimeFormat|getFullYear|getHours/', $source)) $jsDates[] = $path;
check($jsDates === [], 'JS: no browser-locale date formatting: ' . implode(', ', $jsDates));
$visibleDate = [];
foreach ($files as $path => $source) if (str_ends_with($path, '.php') && preg_match_all('/<input[^>]*type="date"[^>]*>/', $source, $m)) foreach ($m[0] as $tag) if (!str_contains($tag, 'data-date-native')) $visibleDate[] = $path;
check($visibleDate === [] && substr_count($files['scr/frontend/includes/admin/date-field.php'], 'type="date"') === 1, 'No visible <input type="date">; only the hidden picker helper in date-field.php: ' . implode(', ', $visibleDate));
$uses = 0; foreach ($files as $path => $source) if (str_starts_with($path, 'scr/frontend/') && str_contains($source, 'DateFormat::')) $uses++;
check($uses >= 10, "Views and layouts use DateFormat ($uses files)");
echo "Completed $checks date format checks. No database touched.\n";
